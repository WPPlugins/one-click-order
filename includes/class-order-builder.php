<?php
/**
 * Works out totals and creates orders, using WooCommerce's own cart and checkout code.
 *
 * @package OneClickOrder
 */

namespace OneClickOrder;

defined( 'ABSPATH' ) || exit;

/**
 * Quote and place orders.
 */
class Order_Builder {

	/**
	 * Value stored in the order's "created via" field.
	 */
	const CREATED_VIA = 'one-click-order';

	/**
	 * Payment options shown on the form.
	 *
	 * Each option: title, description, type ('cod' in the free plugin; add-ons add more).
	 *
	 * @return array<string, array>
	 */
	public static function payment_methods() {
		$methods = array(
			'cod' => array(
				'title'       => Settings::text( 'cod_title' ),
				'description' => Settings::text( 'cod_description' ),
				'type'        => 'cod',
			),
		);

		/**
		 * Filters the payment options on the order form.
		 *
		 * @param array $methods ID => title, description, type.
		 */
		$methods = apply_filters( 'oneclickorder_payment_methods', $methods );

		return $methods ? $methods : array(
			'cod' => array(
				'title'       => Settings::text( 'cod_title' ),
				'description' => '',
				'type'        => 'cod',
			),
		);
	}

	/**
	 * Live totals for the form.
	 *
	 * @param array $input Unslashed `oco` input.
	 * @return array Response data for the browser.
	 */
	public static function quote( array $input ) {
		return Cart_Sandbox::run(
			static function ( \WC_Cart $cart, \WC_Customer $customer ) use ( $input ) {
				$request = Order_Request::from_input( $input, 'quote' );
				$states  = self::state_options( $request->address['country'] );

				if ( ! $request->product || $request->errors->get_error_message( 'product' ) ) {
					return array(
						'ok'      => false,
						'message' => $request->errors->get_error_message(),
						'states'  => $states,
					);
				}

				if ( ! $request->lines ) {
					return array(
						'ok'            => false,
						'needs_options' => $request->needs_options,
						'message'       => $request->errors->get_error_message(),
						'lines'         => array(),
						'states'        => $states,
					);
				}

				self::fill_cart( $cart, $customer, $request );

				$data           = self::totals( $cart );
				$data['ok']     = ! $request->errors->has_errors();
				$data['lines']  = self::lines( $cart );
				$data['states'] = $states;
				if ( $request->errors->has_errors() ) {
					$data['message'] = $request->errors->get_error_message();
				}

				/**
				 * Filters quote data sent to the browser.
				 *
				 * @param array         $data    Data.
				 * @param \WC_Cart      $cart    The temporary cart.
				 * @param Order_Request $request Request.
				 */
				return apply_filters( 'oneclickorder_quote_data', $data, $cart, $request );
			}
		);
	}

	/**
	 * Creates the order.
	 *
	 * @param array $input Unslashed `oco` input.
	 * @return array{ok: bool, redirect?: string, order_id?: int, errors?: array, message?: string}
	 */
	public static function place( array $input ) {
		return Cart_Sandbox::run(
			static function ( \WC_Cart $cart, \WC_Customer $customer ) use ( $input ) {
				$request = Order_Request::from_input( $input, 'place' );

				if ( ! $request->is_valid() ) {
					return self::error_result( $request->errors );
				}

				self::fill_cart( $cart, $customer, $request );

				if ( $cart->is_empty() ) {
					return self::error_result( new \WP_Error( 'product', __( 'Sorry, this product cannot be ordered right now.', 'one-click-order' ) ) );
				}

				$errors = new \WP_Error();
				if ( self::needs_shipping( $cart ) && ! self::has_chosen_rate() ) {
					$errors->add( 'shipping', __( 'Sorry, we do not deliver to this address. Please check your address or contact us.', 'one-click-order' ) );
				}
				$notices = wc_get_notices( 'error' );
				foreach ( $notices as $notice ) {
					$errors->add( 'general', wp_strip_all_tags( is_array( $notice ) ? $notice['notice'] : $notice ) );
				}

				/**
				 * Last checks before the order is created. Add errors to stop it.
				 *
				 * @param \WP_Error     $errors  Errors.
				 * @param \WC_Cart      $cart    The temporary cart, with totals.
				 * @param Order_Request $request Request.
				 */
				do_action( 'oneclickorder_before_create_order', $errors, $cart, $request );

				if ( $errors->has_errors() ) {
					return self::error_result( $errors );
				}

				$order = self::create_order( $cart, $request );
				if ( is_wp_error( $order ) ) {
					return self::error_result( $order );
				}

				$result = self::take_payment( $order, $request );

				self::update_customer( $order );

				return $result;
			}
		);
	}

	/**
	 * Puts the request's lines into the temporary cart and works out totals.
	 *
	 * @param \WC_Cart      $cart     Temporary cart.
	 * @param \WC_Customer  $customer Customer copy.
	 * @param Order_Request $request  Request.
	 */
	private static function fill_cart( \WC_Cart $cart, \WC_Customer $customer, Order_Request $request ) {
		$a = $request->address;
		$customer->set_billing_location( $a['country'], $a['state'], $a['postcode'], $a['city'] );
		$customer->set_shipping_location( $a['country'], $a['state'], $a['postcode'], $a['city'] );
		$customer->set_calculated_shipping( true );
		if ( $a['email'] ) {
			$customer->set_billing_email( $a['email'] );
		}

		$contents = array();
		foreach ( $request->lines as $line ) {
			$key = $cart->generate_cart_id( $line['product_id'], $line['variation_id'], $line['variation'] );

			/** This filter is documented in WooCommerce: includes/class-wc-cart.php */
			// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce core hook.
			$contents[ $key ] = apply_filters(
				'woocommerce_add_cart_item',
				array(
					'key'          => $key,
					'product_id'   => $line['product_id'],
					'variation_id' => $line['variation_id'],
					'variation'    => $line['variation'],
					'quantity'     => $line['quantity'],
					'data'         => $line['product'],
					'data_hash'    => wc_get_cart_item_data_hash( $line['product'] ),
				),
				$key
			);
			// phpcs:enable
		}
		$cart->set_cart_contents( $contents );

		if ( $request->shipping_method && WC()->session ) {
			WC()->session->set( 'chosen_shipping_methods', array( 0 => $request->shipping_method ) );
		}

		/**
		 * Runs before totals are worked out. Add-ons apply coupons here.
		 *
		 * @param \WC_Cart      $cart    Temporary cart.
		 * @param Order_Request $request Request.
		 */
		do_action( 'oneclickorder_fill_cart', $cart, $request );

		$cart->calculate_totals();

		// WooCommerce resets the choice when the list of rates changes; pick it again if it is still offered.
		if ( $request->shipping_method && WC()->session && $cart->needs_shipping() ) {
			$chosen = (array) WC()->session->get( 'chosen_shipping_methods', array() );
			if ( ( isset( $chosen[0] ) ? $chosen[0] : '' ) !== $request->shipping_method && isset( self::rates()[ $request->shipping_method ] ) ) {
				WC()->session->set( 'chosen_shipping_methods', array( 0 => $request->shipping_method ) );
				$cart->calculate_totals();
			}
		}
	}

	/**
	 * Whether the order needs a delivery method.
	 *
	 * Shops that never set up shipping in WooCommerce (no method in any zone) still take orders, with no delivery
	 * charge, as they did with version 1. As soon as one method exists, WooCommerce's zones decide.
	 *
	 * @param \WC_Cart $cart Cart.
	 * @return bool
	 */
	private static function needs_shipping( \WC_Cart $cart ) {
		return $cart->needs_shipping() && self::shipping_configured();
	}

	/**
	 * Whether any shipping method is set up in any zone.
	 *
	 * @return bool
	 */
	public static function shipping_configured() {
		static $configured = null;
		if ( null === $configured ) {
			$configured = false;
			$zones      = \WC_Shipping_Zones::get_zones();
			$zones[]    = array( 'shipping_methods' => ( new \WC_Shipping_Zone( 0 ) )->get_shipping_methods( true ) );
			foreach ( $zones as $zone ) {
				foreach ( isset( $zone['shipping_methods'] ) ? $zone['shipping_methods'] : array() as $method ) {
					if ( 'yes' === $method->enabled ) {
						$configured = true;
						break 2;
					}
				}
			}
			$configured = (bool) apply_filters( 'oneclickorder_shipping_configured', $configured );
		}
		return $configured;
	}

	/**
	 * Shipping rates for the first package of the temporary cart.
	 *
	 * @return \WC_Shipping_Rate[]
	 */
	private static function rates() {
		$packages = WC()->shipping()->get_packages();
		$first    = $packages ? reset( $packages ) : array();
		return isset( $first['rates'] ) && is_array( $first['rates'] ) ? $first['rates'] : array();
	}

	/**
	 * Whether every package has a chosen rate.
	 *
	 * @return bool
	 */
	private static function has_chosen_rate() {
		$packages = WC()->shipping()->get_packages();
		$chosen   = WC()->session ? (array) WC()->session->get( 'chosen_shipping_methods', array() ) : array();
		if ( ! $packages ) {
			return false;
		}
		foreach ( $packages as $key => $package ) {
			if ( empty( $chosen[ $key ] ) || empty( $package['rates'][ $chosen[ $key ] ] ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Totals as HTML strings, the way the store displays prices.
	 *
	 * @param \WC_Cart $cart Temporary cart with totals.
	 * @return array
	 */
	private static function totals( \WC_Cart $cart ) {
		$data = array(
			'subtotal' => $cart->get_cart_subtotal(),
			'shipping' => array(
				'needed'  => self::needs_shipping( $cart ),
				'options' => array(),
				'chosen'  => '',
				'message' => '',
			),
			'fees'     => array(),
			'coupons'  => array(),
			'taxes'    => array(),
		);

		if ( self::needs_shipping( $cart ) ) {
			$chosen = WC()->session ? (array) WC()->session->get( 'chosen_shipping_methods', array() ) : array();
			foreach ( self::rates() as $rate_id => $rate ) {
				$data['shipping']['options'][] = array(
					'id'    => (string) $rate_id,
					'label' => wp_kses_post( wc_cart_totals_shipping_method_label( $rate ) ),
				);
			}
			$data['shipping']['chosen'] = isset( $chosen[0] ) ? (string) $chosen[0] : '';
			if ( ! $data['shipping']['options'] ) {
				$data['shipping']['message'] = __( 'Sorry, we do not deliver to this address yet.', 'one-click-order' );
			}
		}

		foreach ( $cart->get_fees() as $fee ) {
			$amount         = $cart->display_prices_including_tax() ? $fee->total + $fee->tax : $fee->total;
			$data['fees'][] = array(
				'label'  => esc_html( $fee->name ),
				'amount' => wc_price( $amount ),
			);
		}

		foreach ( $cart->get_coupons() as $code => $coupon ) {
			$data['coupons'][] = array(
				'code'   => esc_html( wc_format_coupon_code( $code ) ),
				'amount' => '-' . wc_price( $cart->get_coupon_discount_amount( $code, ! $cart->display_prices_including_tax() ) ),
			);
		}

		if ( wc_tax_enabled() && ! $cart->display_prices_including_tax() ) {
			foreach ( $cart->get_tax_totals() as $tax ) {
				$data['taxes'][] = array(
					'label'  => esc_html( $tax->label ),
					'amount' => wp_kses_post( $tax->formatted_amount ),
				);
			}
		}

		// Money saved on sale items, shown as "You save" (coupons have their own line).
		$saved = 0.0;
		foreach ( $cart->get_cart_contents() as $item ) {
			$product = $item['data'];
			if ( $product->is_on_sale() && '' !== $product->get_regular_price() ) {
				$regular = wc_get_price_to_display(
					$product,
					array(
						'price' => $product->get_regular_price(),
						'qty'   => $item['quantity'],
					)
				);
				$saved  += max( 0, $regular - wc_get_price_to_display( $product, array( 'qty' => $item['quantity'] ) ) );
			}
		}
		$data['savings'] = $saved > 0.004 ? wc_price( $saved ) : '';

		ob_start();
		wc_cart_totals_order_total_html();
		$data['total']       = wp_kses_post( ob_get_clean() );
		$data['total_plain'] = html_entity_decode( wp_strip_all_tags( $cart->get_total() ), ENT_QUOTES, 'UTF-8' );

		return $data;
	}

	/**
	 * Line summaries for the form.
	 *
	 * @param \WC_Cart $cart Temporary cart.
	 * @return array
	 */
	private static function lines( \WC_Cart $cart ) {
		$lines = array();
		foreach ( $cart->get_cart_contents() as $item ) {
			$product = $item['data'];
			$lines[] = array(
				'id'    => (int) ( $item['variation_id'] ? $item['variation_id'] : $item['product_id'] ),
				'name'  => esc_html( $product->get_name() ),
				'meta'  => esc_html( self::line_meta( $item ) ),
				'qty'   => (int) $item['quantity'],
				'price' => wp_kses_post( $cart->get_product_price( $product ) ),
				'total' => wp_kses_post( $cart->get_product_subtotal( $product, $item['quantity'] ) ),
				'image' => esc_url( (string) wp_get_attachment_image_url( $product->get_image_id(), 'woocommerce_gallery_thumbnail' ) ),
				'max'   => (int) $product->get_max_purchase_quantity(),
			);
		}
		return $lines;
	}

	/**
	 * Chosen options of a cart line as plain text, e.g. "Medium, Black".
	 *
	 * @param array $item Cart item.
	 * @return string
	 */
	private static function line_meta( array $item ) {
		$parts = array();
		if ( $item['data'] instanceof \WC_Product_Variation ) {
			$parts[] = wc_get_formatted_variation( $item['data'], true, false, true );
			if ( ! empty( $item['variation'] ) ) {
				// "Any" attributes are not part of the variation itself.
				$any = array();
				foreach ( $item['data']->get_variation_attributes() as $key => $value ) {
					if ( '' === $value && ! empty( $item['variation'][ $key ] ) ) {
						$any[] = $item['variation'][ $key ];
					}
				}
				if ( $any ) {
					$parts[] = implode( ', ', array_map( 'wc_clean', $any ) );
				}
			}
		}
		$extra = trim( wp_strip_all_tags( wc_get_formatted_cart_item_data( $item, true ) ) );
		if ( '' !== $extra ) {
			$parts[] = preg_replace( '/\s*\R\s*/', ', ', $extra );
		}
		return trim( implode( ', ', array_filter( $parts ) ), ', ' );
	}

	/**
	 * State choices for a country, or null when it has none (a text box is shown).
	 *
	 * @param string $country Country code.
	 * @return array|null
	 */
	private static function state_options( $country ) {
		$states = Fields::states( $country );
		if ( ! $states ) {
			return null;
		}
		$out = array();
		foreach ( $states as $code => $name ) {
			$out[] = array(
				'value' => (string) $code,
				'label' => html_entity_decode( wp_strip_all_tags( $name ), ENT_QUOTES, 'UTF-8' ),
			);
		}
		return $out;
	}

	/**
	 * Creates the WooCommerce order from the temporary cart, like the normal checkout does.
	 *
	 * @param \WC_Cart      $cart    Temporary cart with totals.
	 * @param Order_Request $request Request.
	 * @return \WC_Order|\WP_Error
	 */
	private static function create_order( \WC_Cart $cart, Order_Request $request ) {
		$data = array(
			'payment_method' => 'cod',
			'order_comments' => isset( $request->fields['note'] ) ? $request->fields['note'] : '',
		);
		foreach ( $request->address as $key => $value ) {
			$data[ 'billing_' . $key ] = $value;
		}
		if ( $cart->needs_shipping() ) {
			foreach ( array( 'first_name', 'last_name', 'company', 'address_1', 'address_2', 'city', 'state', 'postcode', 'country', 'phone' ) as $key ) {
				$data[ 'shipping_' . $key ] = $request->address[ $key ];
			}
		}

		/**
		 * Filters the checkout data used to create the order.
		 *
		 * @param array         $data    Checkout data (billing_*, shipping_*, payment_method, order_comments).
		 * @param Order_Request $request Request.
		 */
		$data = apply_filters( 'oneclickorder_checkout_data', $data, $request );

		$order_id = WC()->checkout()->create_order( $data );
		if ( is_wp_error( $order_id ) ) {
			return $order_id;
		}

		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return new \WP_Error( 'general', __( 'Sorry, the order could not be saved. Please try again.', 'one-click-order' ) );
		}

		$methods = self::payment_methods();
		$method  = isset( $methods[ $request->payment_method ] ) ? $methods[ $request->payment_method ] : reset( $methods );

		$order->set_created_via( self::CREATED_VIA );
		$order->set_payment_method( 'cod' === $method['type'] ? 'cod' : $request->payment_method );
		$order->set_payment_method_title( wp_strip_all_tags( $method['title'] ) );
		$order->update_meta_data( '_oneclickorder_version', ONECLICKORDER_VERSION );
		$order->update_meta_data( '_oneclickorder_payment', $request->payment_method );
		// Last 10 digits of the phone, so "+92 300 1234567" and "0300-1234567" match when looking up repeat orders.
		$order->update_meta_data( '_oneclickorder_phone', self::phone_key( $order->get_billing_phone() ) );
		$order->save();

		/**
		 * Runs after the order is created, before payment is handled.
		 *
		 * @param \WC_Order     $order   Order.
		 * @param Order_Request $request Request.
		 */
		do_action( 'oneclickorder_order_created', $order, $request );

		/**
		 * Whether to fire WooCommerce's "checkout order processed" action, so analytics, email and CRM
		 * plugins see the order like a normal checkout order.
		 *
		 * @param bool $fire Default true.
		 */
		if ( apply_filters( 'oneclickorder_fire_checkout_processed', true ) ) {
			/** This action is documented in WooCommerce: includes/class-wc-checkout.php */
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce core hook.
			do_action( 'woocommerce_checkout_order_processed', $order->get_id(), $data, $order );
		}

		return $order;
	}

	/**
	 * A phone number reduced to its last 10 digits.
	 *
	 * @param string $phone Phone.
	 * @return string
	 */
	public static function phone_key( $phone ) {
		return substr( (string) preg_replace( '/\D+/', '', (string) $phone ), -10 );
	}

	/**
	 * Handles payment. Cash on delivery sets the status; add-ons handle other options.
	 *
	 * @param \WC_Order     $order   Order.
	 * @param Order_Request $request Request.
	 * @return array Result for the browser.
	 */
	private static function take_payment( \WC_Order $order, Order_Request $request ) {
		$result = array(
			'ok'       => true,
			'order_id' => $order->get_id(),
			'redirect' => $order->get_checkout_order_received_url(),
			'handled'  => false,
		);

		/**
		 * Lets add-ons take payment. Set 'handled' to true and change 'redirect' as needed.
		 *
		 * @param array         $result  Result.
		 * @param \WC_Order     $order   Order.
		 * @param Order_Request $request Request.
		 */
		$result = apply_filters( 'oneclickorder_process_payment', $result, $order, $request );

		if ( empty( $result['handled'] ) ) {
			$status = Settings::value( 'order_status', 'processing' );
			$order->update_status(
				$status,
				/* translators: %s: payment option name, e.g. "Cash on delivery". */
				sprintf( __( 'Order placed with One Click Order (%s).', 'one-click-order' ), $order->get_payment_method_title() )
			);
		}

		unset( $result['handled'] );

		/**
		 * Runs after an order is placed and its payment is handled.
		 *
		 * @param \WC_Order     $order   Order.
		 * @param Order_Request $request Request.
		 */
		do_action( 'oneclickorder_order_placed', $order, $request );

		return $result;
	}

	/**
	 * Saves the billing details to a logged-in customer's account, like checkout does.
	 *
	 * @param \WC_Order $order Order.
	 */
	private static function update_customer( \WC_Order $order ) {
		$user_id = $order->get_customer_id();
		if ( ! $user_id || ! apply_filters( 'oneclickorder_update_customer_data', true, $order ) ) {
			return;
		}
		try {
			$customer = new \WC_Customer( $user_id );
			foreach ( array( 'first_name', 'last_name', 'company', 'address_1', 'address_2', 'city', 'state', 'postcode', 'country', 'phone', 'email' ) as $key ) {
				$value = $order->{"get_billing_$key"}();
				if ( '' !== $value ) {
					$customer->{"set_billing_$key"}( $value );
				}
			}
			$customer->save();
		} catch ( \Exception $e ) {
			// Saving the address is a convenience; the order is already placed.
			unset( $e );
		}
	}

	/**
	 * Turns errors into a browser result.
	 *
	 * @param \WP_Error $errors Errors.
	 * @return array
	 */
	private static function error_result( \WP_Error $errors ) {
		$fields = array();
		foreach ( $errors->get_error_codes() as $code ) {
			$fields[ $code ] = $errors->get_error_message( $code );
		}
		return array(
			'ok'      => false,
			'errors'  => $fields,
			'message' => $errors->get_error_message(),
		);
	}
}
