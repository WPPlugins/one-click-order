<?php
/**
 * Reads and checks what the shopper sent.
 *
 * @package OneClickOrder
 */

namespace OneClickOrder;

defined( 'ABSPATH' ) || exit;

/**
 * One order request: product lines, customer details and choices. Every value is checked on the server.
 */
class Order_Request {

	/**
	 * Main product (simple, variable or grouped).
	 *
	 * @var \WC_Product|null
	 */
	public $product = null;

	/**
	 * Lines to buy. Each: product (WC_Product), product_id, variation_id, variation (array), quantity.
	 *
	 * @var array[]
	 */
	public $lines = array();

	/**
	 * Cleaned field values, keyed like Fields::definitions().
	 *
	 * @var array<string, string>
	 */
	public $fields = array();

	/**
	 * WooCommerce billing address (first_name, last_name, company, address_1, …, phone, email).
	 *
	 * @var array<string, string>
	 */
	public $address = array();

	/**
	 * Chosen variation attributes for a variable product (attribute_x => value). Values may be ''.
	 *
	 * @var array<string, string>
	 */
	public $attributes = array();

	/**
	 * True when a variable product still needs options chosen.
	 *
	 * @var bool
	 */
	public $needs_options = false;

	/**
	 * Chosen shipping rate ID, or ''.
	 *
	 * @var string
	 */
	public $shipping_method = '';

	/**
	 * Chosen payment option ID.
	 *
	 * @var string
	 */
	public $payment_method = 'cod';

	/**
	 * Raw input, for add-ons.
	 *
	 * @var array
	 */
	public $input = array();

	/**
	 * Problems found. Codes are field keys, or 'product', 'qty', 'general'.
	 *
	 * @var \WP_Error
	 */
	public $errors;

	/**
	 * Reads input.
	 *
	 * @param array  $input Raw `oco` input, already unslashed by the caller.
	 * @param string $mode  'quote' checks only the product and location; 'place' checks everything.
	 * @return Order_Request
	 */
	public static function from_input( array $input, $mode = 'place' ) {
		$request         = new self();
		$request->input  = $input;
		$request->errors = new \WP_Error();

		$request->read_product( $input );
		$request->read_fields( $input, 'place' === $mode );
		$request->read_choices( $input );

		/**
		 * Lets add-ons check the request and add errors.
		 *
		 * @param \WP_Error     $errors  Errors so far.
		 * @param Order_Request $request The request.
		 * @param string        $mode    'quote' or 'place'.
		 */
		do_action( 'oneclickorder_validate_request', $request->errors, $request, $mode );

		return $request;
	}

	/**
	 * Whether the request has no errors.
	 *
	 * @return bool
	 */
	public function is_valid() {
		return ! $this->errors->has_errors();
	}

	/**
	 * Total number of items.
	 *
	 * @return int
	 */
	public function item_count() {
		return (int) array_sum( wp_list_pluck( $this->lines, 'quantity' ) );
	}

	/**
	 * Whether a product may be bought by the current visitor.
	 *
	 * @param \WC_Product|false|null $product Product.
	 * @return bool
	 */
	public static function can_buy( $product ) {
		if ( ! $product instanceof \WC_Product || ! $product->exists() ) {
			return false;
		}
		if ( $product->is_type( 'external' ) ) {
			return false;
		}

		$parent = $product->is_type( 'variation' ) ? wc_get_product( $product->get_parent_id() ) : $product;
		if ( ! $parent instanceof \WC_Product ) {
			return false;
		}

		$status = $parent->get_status();
		if ( 'publish' !== $status && ! ( 'private' === $status && current_user_can( 'read_private_products' ) ) ) {
			return false;
		}
		if ( $product->is_type( 'variation' ) && 'publish' !== $product->get_status() ) {
			return false;
		}

		if ( $product->is_type( 'grouped' ) ) {
			return true;
		}
		return $product->is_purchasable() && $product->is_in_stock();
	}

	/**
	 * Reads the product, variation or group quantities.
	 *
	 * @param array $input Input.
	 */
	private function read_product( array $input ) {
		$product_id = isset( $input['product_id'] ) ? absint( $input['product_id'] ) : 0;
		$product    = $product_id ? wc_get_product( $product_id ) : null;

		// A variation ID passed as the product: use its parent and pre-select the variation.
		if ( $product instanceof \WC_Product && $product->is_type( 'variation' ) ) {
			$variation = $product;
			$product   = wc_get_product( $variation->get_parent_id() );
			if ( empty( $input['attributes'] ) ) {
				$input['attributes'] = wc_get_product_variation_attributes( $variation->get_id() );
			}
		}

		if ( ! self::can_buy( $product ) && ! ( $product instanceof \WC_Product && $product->is_type( 'variable' ) && self::can_buy_parent( $product ) ) ) {
			$this->errors->add( 'product', __( 'Sorry, this product cannot be ordered right now.', 'one-click-order' ) );
			return;
		}

		$this->product = $product;

		if ( $product->is_type( 'grouped' ) ) {
			$this->read_group( $product, isset( $input['group'] ) && is_array( $input['group'] ) ? $input['group'] : array() );
			return;
		}

		$qty = isset( $input['qty'] ) ? wc_stock_amount( $input['qty'] ) : 1;

		if ( $product->is_type( 'variable' ) ) {
			$this->read_variation( $product, isset( $input['attributes'] ) && is_array( $input['attributes'] ) ? $input['attributes'] : array(), $qty );
			return;
		}

		$this->add_line( $product, $qty );
	}

	/**
	 * Variable parents are not "purchasable" themselves; check they are visible and have stock somewhere.
	 *
	 * @param \WC_Product $product Variable product.
	 * @return bool
	 */
	private static function can_buy_parent( $product ) {
		$status = $product->get_status();
		if ( 'publish' !== $status && ! ( 'private' === $status && current_user_can( 'read_private_products' ) ) ) {
			return false;
		}
		return $product->is_in_stock() && $product->get_children();
	}

	/**
	 * Picks the variation from the chosen options.
	 *
	 * @param \WC_Product $product    Variable product.
	 * @param array       $raw_attrs  attribute_x => value.
	 * @param float|int   $qty        Quantity.
	 */
	private function read_variation( $product, array $raw_attrs, $qty ) {
		$options = $product->get_variation_attributes();
		$chosen  = array();
		$missing = array();

		foreach ( $options as $attribute_name => $values ) {
			$key   = wc_variation_attribute_name( $attribute_name );
			$value = isset( $raw_attrs[ $key ] ) ? wc_clean( $raw_attrs[ $key ] ) : '';

			if ( '' !== $value && ! in_array( $value, array_map( 'strval', $values ), true ) ) {
				// Allow case-insensitive matches for custom attributes.
				$value = (string) current(
					array_filter(
						$values,
						static function ( $option ) use ( $value ) {
							return 0 === strcasecmp( (string) $option, $value );
						}
					)
				);
			}
			$chosen[ $key ] = $value;
			if ( '' === $value ) {
				$missing[] = wc_attribute_label( $attribute_name, $product );
			}
		}

		$this->attributes = $chosen;

		if ( $missing ) {
			$this->needs_options = true;
			$this->errors->add(
				'attributes',
				/* translators: %s: list of options, e.g. "Size, Color". */
				sprintf( __( 'Please choose: %s', 'one-click-order' ), implode( ', ', $missing ) )
			);
			return;
		}

		$data_store   = \WC_Data_Store::load( 'product' );
		$variation_id = (int) $data_store->find_matching_product_variation( $product, $chosen );
		$variation    = $variation_id ? wc_get_product( $variation_id ) : null;

		if ( ! $variation instanceof \WC_Product_Variation || $variation->get_parent_id() !== $product->get_id() ) {
			$this->needs_options = true;
			$this->errors->add( 'attributes', __( 'Sorry, this combination is not available. Please choose other options.', 'one-click-order' ) );
			return;
		}
		if ( ! self::can_buy( $variation ) ) {
			$this->errors->add( 'attributes', __( 'Sorry, this option is out of stock. Please choose other options.', 'one-click-order' ) );
			return;
		}

		// Fill "any" attributes of the variation with the chosen values.
		$variation_attrs = wc_get_product_variation_attributes( $variation_id );
		foreach ( $variation_attrs as $key => $value ) {
			if ( '' === $value && isset( $chosen[ $key ] ) ) {
				$variation_attrs[ $key ] = $chosen[ $key ];
			}
		}

		$this->add_line( $variation, $qty, $product->get_id(), $variation_id, $variation_attrs );
	}

	/**
	 * Reads quantities for a grouped product.
	 *
	 * @param \WC_Product $product Grouped product.
	 * @param array       $group   child ID => quantity.
	 */
	private function read_group( $product, array $group ) {
		$children = array_map( 'absint', $product->get_children() );
		foreach ( $group as $child_id => $qty ) {
			$child_id = absint( $child_id );
			$qty      = wc_stock_amount( $qty );
			if ( $qty <= 0 || ! in_array( $child_id, $children, true ) ) {
				continue;
			}
			$child = wc_get_product( $child_id );
			if ( ! $child || ! $child->is_type( 'simple' ) || ! self::can_buy( $child ) ) {
				$this->errors->add(
					'qty',
					/* translators: %s: product name. */
					sprintf( __( 'Sorry, "%s" cannot be ordered right now.', 'one-click-order' ), $child ? $child->get_name() : '#' . $child_id )
				);
				continue;
			}
			$this->add_line( $child, $qty );
		}

		if ( ! $this->lines && ! $this->errors->has_errors() ) {
			$this->errors->add( 'qty', __( 'Please choose a quantity for at least one product.', 'one-click-order' ) );
		}
	}

	/**
	 * Checks quantity limits and stock, then adds a line.
	 *
	 * @param \WC_Product $product      Product or variation that is bought.
	 * @param float|int   $qty          Quantity.
	 * @param int         $product_id   Parent ID for variations.
	 * @param int         $variation_id Variation ID.
	 * @param array       $variation    Variation attributes.
	 */
	private function add_line( $product, $qty, $product_id = 0, $variation_id = 0, array $variation = array() ) {
		$qty = max( 1, (int) $qty );

		if ( $product->is_sold_individually() ) {
			$qty = 1;
		}

		// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own quantity filters.
		$min = (int) apply_filters( 'woocommerce_quantity_input_min', $product->get_min_purchase_quantity(), $product );
		$max = (int) apply_filters( 'woocommerce_quantity_input_max', $product->get_max_purchase_quantity(), $product );
		// phpcs:enable
		$qty = max( $qty, max( 1, $min ) );

		if ( $max > 0 && $qty > $max ) {
			$this->errors->add(
				'qty',
				/* translators: 1: product name, 2: maximum quantity. */
				sprintf( __( 'You can order up to %2$s of "%1$s".', 'one-click-order' ), $product->get_name(), wc_format_stock_quantity_for_display( $max, $product ) )
			);
			$qty = $max;
		}

		if ( ! $product->has_enough_stock( $qty ) ) {
			$this->errors->add(
				'qty',
				/* translators: 1: product name, 2: quantity in stock. */
				sprintf( __( 'Only %2$s of "%1$s" left in stock.', 'one-click-order' ), $product->get_name(), wc_format_stock_quantity_for_display( $product->get_stock_quantity(), $product ) )
			);
			return;
		}

		$parent_id = $product_id ? $product_id : $product->get_id();

		/** This filter is documented in WooCommerce: includes/class-wc-form-handler.php */
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce core hook.
		$passed = apply_filters( 'woocommerce_add_to_cart_validation', true, $parent_id, $qty, $variation_id, $variation );
		if ( ! $passed ) {
			$notices = wc_get_notices( 'error' );
			wc_clear_notices();
			$message = $notices ? wp_strip_all_tags( is_array( $notices[0] ) ? $notices[0]['notice'] : $notices[0] ) : __( 'Sorry, this product cannot be ordered right now.', 'one-click-order' );
			$this->errors->add( 'product', $message );
			return;
		}

		$this->lines[] = array(
			'product'      => $product,
			'product_id'   => $parent_id,
			'variation_id' => $variation_id,
			'variation'    => $variation,
			'quantity'     => $qty,
		);
	}

	/**
	 * Reads and checks the customer fields.
	 *
	 * @param array $input    Input.
	 * @param bool  $required Whether to enforce required fields and formats.
	 */
	private function read_fields( array $input, $required ) {
		$raw    = isset( $input['fields'] ) && is_array( $input['fields'] ) ? $input['fields'] : array();
		$active = Fields::active();
		$values = array();

		foreach ( $active as $key => $field ) {
			$value = isset( $raw[ $key ] ) && is_scalar( $raw[ $key ] ) ? (string) $raw[ $key ] : '';
			$value = 'textarea' === $field['type'] ? sanitize_textarea_field( $value ) : sanitize_text_field( $value );
			$value = mb_substr( trim( $value ), 0, 'note' === $key ? 1000 : 200 );

			if ( 'email' === $field['type'] ) {
				$value = sanitize_email( $value );
			}
			if ( 'tel' === $field['type'] ) {
				$value = wc_sanitize_phone_number( $value );
			}
			$values[ $key ] = $value;
		}

		// Country: from the form, or the shop default.
		$allowed = Fields::allowed_countries();
		if ( empty( $values['country'] ) || ! isset( $allowed[ $values['country'] ] ) ) {
			if ( ! empty( $values['country'] ) && $required ) {
				$this->errors->add( 'country', __( 'Please choose a country from the list.', 'one-click-order' ) );
			}
			$values['country'] = Fields::default_country();
		}

		// State: must be one of the country's states when it has a list.
		if ( ! empty( $values['state'] ) ) {
			$states = Fields::states( $values['country'] );
			if ( $states && ! isset( $states[ $values['state'] ] ) ) {
				$match = array_search( strtolower( $values['state'] ), array_map( 'strtolower', $states ), true );
				if ( false !== $match ) {
					$values['state'] = (string) $match;
				} elseif ( $required ) {
					$this->errors->add( 'state', __( 'Please choose a state from the list.', 'one-click-order' ) );
				}
			}
		}

		if ( ! empty( $values['postcode'] ) ) {
			$values['postcode'] = wc_format_postcode( $values['postcode'], $values['country'] );
		}

		$this->fields = $values;

		if ( $required ) {
			foreach ( $active as $key => $field ) {
				$value = isset( $values[ $key ] ) ? $values[ $key ] : '';
				if ( $field['required'] && '' === $value ) {
					$this->errors->add(
						$key,
						/* translators: %s: field name, e.g. "Phone". */
						sprintf( __( '%s is required.', 'one-click-order' ), wp_strip_all_tags( $field['label'] ) )
					);
					continue;
				}
				if ( '' === $value ) {
					continue;
				}
				if ( 'email' === $field['type'] && ! is_email( $value ) ) {
					$this->errors->add( $key, __( 'Please enter a valid email address.', 'one-click-order' ) );
				}
				if ( 'tel' === $field['type'] && ( ! \WC_Validation::is_phone( $value ) || strlen( preg_replace( '/\D/', '', $value ) ) < 6 ) ) {
					$this->errors->add( $key, __( 'Please enter a valid phone number.', 'one-click-order' ) );
				}
				if ( 'postcode' === $key && ! \WC_Validation::is_postcode( $value, $values['country'] ) ) {
					$this->errors->add( $key, __( 'Please enter a valid postcode / ZIP.', 'one-click-order' ) );
				}
			}
		}

		$this->address = $this->to_address( $values );
	}

	/**
	 * Maps form fields to a WooCommerce address.
	 *
	 * @param array $values Field values.
	 * @return array
	 */
	private function to_address( array $values ) {
		$get = static function ( $key ) use ( $values ) {
			return isset( $values[ $key ] ) ? $values[ $key ] : '';
		};

		$first = $get( 'first_name' );
		$last  = $get( 'last_name' );
		if ( '' !== $get( 'full_name' ) ) {
			$parts = preg_split( '/\s+/u', $get( 'full_name' ), 2 );
			$first = $parts[0];
			$last  = isset( $parts[1] ) ? $parts[1] : '';
		}

		$address_1 = $get( 'address_1' );
		$address_2 = $get( 'address_2' );
		if ( '' !== $get( 'address' ) ) {
			$address_1 = preg_replace( '/\s*\R+\s*/u', ', ', $get( 'address' ) );
			$address_2 = '';
		}

		return array(
			'first_name' => $first,
			'last_name'  => $last,
			'company'    => $get( 'company' ),
			'address_1'  => $address_1,
			'address_2'  => $address_2,
			'city'       => $get( 'city' ),
			'state'      => $get( 'state' ),
			'postcode'   => $get( 'postcode' ),
			'country'    => $get( 'country' ),
			'email'      => $get( 'email' ),
			'phone'      => $get( 'phone' ),
		);
	}

	/**
	 * Reads shipping and payment choices.
	 *
	 * @param array $input Input.
	 */
	private function read_choices( array $input ) {
		$this->shipping_method = isset( $input['shipping_method'] ) ? wc_clean( $input['shipping_method'] ) : '';

		$methods = Order_Builder::payment_methods();
		$chosen  = isset( $input['payment_method'] ) ? sanitize_key( $input['payment_method'] ) : '';
		if ( ! isset( $methods[ $chosen ] ) ) {
			$chosen = (string) key( $methods );
		}
		$this->payment_method = $chosen;
	}
}
