<?php
/**
 * Builds the order form HTML.
 *
 * @package OneClickOrder
 */

namespace OneClickOrder;

defined( 'ABSPATH' ) || exit;

/**
 * Renders the form and its live parts (shipping choices and totals).
 */
class Form_Renderer {

	/**
	 * Counter for unique element IDs.
	 *
	 * @var int
	 */
	private static $count = 0;

	/**
	 * Renders the full form for a product.
	 *
	 * @param \WC_Product $product Product (simple, variable or grouped).
	 * @param array       $args    {
	 *     Optional.
	 *
	 *     @type string    $mode       'popup', 'inline' or 'page'.
	 *     @type int       $qty        Starting quantity.
	 *     @type array     $attributes Chosen variation attributes.
	 *     @type array     $group      Child ID => quantity for grouped products.
	 *     @type array     $values     Field values to show (after a failed no-JS submit).
	 *     @type \WP_Error $errors     Errors to show.
	 *     @type string    $action     Form action URL for no-JS submits.
	 * }
	 * @return string HTML.
	 */
	public static function render( \WC_Product $product, array $args = array() ) {
		return wc_get_template_html( 'form.php', self::template_args( $product, $args ), 'one-click-order/', ONECLICKORDER_DIR . 'templates/' );
	}

	/**
	 * Prints the order form (same arguments as render()).
	 *
	 * @param \WC_Product $product Product.
	 * @param array       $args    See render().
	 */
	public static function display( \WC_Product $product, array $args = array() ) {
		wc_get_template( 'form.php', self::template_args( $product, $args ), 'one-click-order/', ONECLICKORDER_DIR . 'templates/' );
	}

	/**
	 * Values the form template needs.
	 *
	 * @param \WC_Product $product Product.
	 * @param array       $args    See render().
	 * @return array
	 */
	private static function template_args( \WC_Product $product, array $args ) {
		$args = wp_parse_args(
			$args,
			array(
				'mode'       => 'popup',
				'qty'        => 1,
				'attributes' => array(),
				'group'      => array(),
				'values'     => array(),
				'errors'     => null,
				'action'     => '',
			)
		);

		$fields  = Fields::active();
		$values  = self::initial_values( $fields, (array) $args['values'] );
		$methods = Order_Builder::payment_methods();
		$payment = isset( $args['values']['payment_method'] ) && isset( $methods[ $args['values']['payment_method'] ] ) ? $args['values']['payment_method'] : (string) key( $methods );

		$attributes = (array) $args['attributes'];
		if ( $product->is_type( 'variable' ) && ! array_filter( $attributes ) ) {
			foreach ( $product->get_default_attributes() as $name => $value ) {
				$attributes[ wc_variation_attribute_name( $name ) ] = $value;
			}
		}
		$group = (array) $args['group'];
		if ( $product->is_type( 'grouped' ) && ! array_filter( $group ) ) {
			foreach ( $product->get_children() as $child_id ) {
				$child = wc_get_product( $child_id );
				if ( $child && $child->is_type( 'simple' ) && Order_Request::can_buy( $child ) ) {
					$group[ $child_id ] = 1;
					break;
				}
			}
		}

		$quote = Order_Builder::quote(
			array(
				'product_id' => $product->get_id(),
				'qty'        => max( 1, (int) $args['qty'] ),
				'attributes' => $attributes,
				'group'      => $group,
				'fields'     => $values,
			)
		);

		++self::$count;

		return array(
			'product'    => $product,
			'mode'       => $args['mode'],
			'form_id'    => 'oco-form-' . self::$count,
			'fields'     => $fields,
			'values'     => $values,
			'errors'     => $args['errors'] instanceof \WP_Error ? $args['errors'] : new \WP_Error(),
			'qty'        => max( 1, (int) $args['qty'] ),
			'attributes' => $attributes,
			'group'      => $group,
			'quote'      => $quote,
			'methods'    => $methods,
			'payment'    => $payment,
			'action'     => $args['action'],
			'token'      => Spam_Guard::make_token(),
			'title'      => Settings::text( 'form_title' ),
			'note'       => Settings::value( 'form_note', '' ),
			'submit'     => Settings::text( 'submit_text' ),
		);
	}

	/**
	 * Starting values: what was posted, else the logged-in customer's saved details.
	 *
	 * @param array $fields Active fields.
	 * @param array $posted Posted values.
	 * @return array
	 */
	private static function initial_values( array $fields, array $posted ) {
		$values   = array();
		$customer = WC()->customer;
		$map      = array(
			'first_name' => 'billing_first_name',
			'last_name'  => 'billing_last_name',
			'phone'      => 'billing_phone',
			'email'      => 'billing_email',
			'country'    => 'billing_country',
			'address_1'  => 'billing_address_1',
			'address_2'  => 'billing_address_2',
			'city'       => 'billing_city',
			'state'      => 'billing_state',
			'postcode'   => 'billing_postcode',
			'company'    => 'billing_company',
		);

		foreach ( array_keys( $fields ) as $key ) {
			if ( isset( $posted[ $key ] ) && is_scalar( $posted[ $key ] ) ) {
				$values[ $key ] = (string) $posted[ $key ];
				continue;
			}
			$value = '';
			if ( $customer && is_user_logged_in() ) {
				if ( isset( $map[ $key ] ) && is_callable( array( $customer, 'get_' . $map[ $key ] ) ) ) {
					$value = (string) $customer->{'get_' . $map[ $key ]}();
				} elseif ( 'full_name' === $key ) {
					$value = trim( $customer->get_billing_first_name() . ' ' . $customer->get_billing_last_name() );
				} elseif ( 'address' === $key ) {
					$value = trim( $customer->get_billing_address_1() . ( $customer->get_billing_address_2() ? ', ' . $customer->get_billing_address_2() : '' ) );
				}
			}
			$values[ $key ] = $value;
		}

		if ( isset( $fields['country'] ) && empty( $values['country'] ) ) {
			$values['country'] = Fields::default_country();
		}
		return $values;
	}

	/**
	 * One customer field.
	 *
	 * @param string $form_id Form ID prefix.
	 * @param string $key     Field key.
	 * @param array  $field   Field definition with label and required.
	 * @param string $value   Current value.
	 * @param string $error   Error message, if any.
	 * @param string $country Current country (for the state field).
	 * @return string HTML.
	 */
	public static function field( $form_id, $key, array $field, $value, $error = '', $country = '' ) {
		$id       = $form_id . '-' . $key;
		$name     = 'oco[fields][' . $key . ']';
		$required = ! empty( $field['required'] );
		$attrs    = array(
			'id'           => $id,
			'name'         => $name,
			'autocomplete' => $field['autocomplete'],
		);
		if ( $required ) {
			$attrs['required']      = 'required';
			$attrs['aria-required'] = 'true';
		}
		if ( $error ) {
			$attrs['aria-invalid']     = 'true';
			$attrs['aria-describedby'] = $id . '-error';
		}

		$classes = array( 'oco-field', 'oco-field--' . $key, 'oco-field--' . $field['width'] );
		if ( $error ) {
			$classes[] = 'oco-field--error';
		}

		$label = '<label class="oco-field__label" for="' . esc_attr( $id ) . '">' . esc_html( $field['label'] );
		if ( ! $required ) {
			$label .= ' <span class="oco-field__optional">' . esc_html__( '(optional)', 'one-click-order' ) . '</span>';
		}
		$label .= '</label>';

		switch ( $field['type'] ) {
			case 'textarea':
				$attrs['rows'] = 'note' === $key ? 3 : 2;
				$control       = '<textarea' . self::attrs( $attrs ) . '>' . esc_textarea( $value ) . '</textarea>';
				break;

			case 'country':
				$options = '';
				foreach ( Fields::allowed_countries() as $code => $country_name ) {
					$options .= '<option value="' . esc_attr( $code ) . '"' . selected( $value, $code, false ) . '>' . esc_html( html_entity_decode( $country_name, ENT_QUOTES, 'UTF-8' ) ) . '</option>';
				}
				$attrs['data-oco-country'] = '1';
				$control                   = '<select' . self::attrs( $attrs ) . '>' . $options . '</select>';
				break;

			case 'state':
				$states                  = Fields::states( $country ? $country : Fields::default_country() );
				$attrs['data-oco-state'] = '1';
				if ( $states ) {
					$options = '<option value="">' . esc_html__( 'Choose…', 'one-click-order' ) . '</option>';
					foreach ( $states as $code => $state_name ) {
						$options .= '<option value="' . esc_attr( $code ) . '"' . selected( $value, $code, false ) . '>' . esc_html( html_entity_decode( $state_name, ENT_QUOTES, 'UTF-8' ) ) . '</option>';
					}
					$control = '<select' . self::attrs( $attrs ) . '>' . $options . '</select>';
				} else {
					$attrs['type']  = 'text';
					$attrs['value'] = $value;
					$control        = '<input' . self::attrs( $attrs ) . '>';
				}
				break;

			default:
				$attrs['type']  = $field['type'];
				$attrs['value'] = $value;
				if ( 'tel' === $field['type'] ) {
					$attrs['inputmode'] = 'tel';
				}
				$control = '<input' . self::attrs( $attrs ) . '>';
		}

		$html  = '<div class="' . esc_attr( implode( ' ', $classes ) ) . '" data-oco-field="' . esc_attr( $key ) . '">';
		$html .= $label . $control;
		$html .= '<p class="oco-field__error" id="' . esc_attr( $id . '-error' ) . '"' . ( $error ? '' : ' hidden' ) . '>' . esc_html( $error ) . '</p>';
		$html .= '</div>';

		return $html;
	}

	/**
	 * A quantity stepper.
	 *
	 * @param string $name  Input name.
	 * @param int    $value Value.
	 * @param int    $min   Minimum.
	 * @param int    $max   Maximum, or -1 for no limit.
	 * @param string $label Accessible label.
	 * @return string HTML.
	 */
	public static function stepper( $name, $value, $min, $max, $label ) {
		$max_attr = $max > 0 ? ' max="' . esc_attr( $max ) . '"' : '';
		return '<div class="oco-qty">'
			. '<button type="button" class="oco-qty__btn" data-oco-step="-1" aria-label="' . esc_attr__( 'Decrease quantity', 'one-click-order' ) . '">&minus;</button>'
			. '<input class="oco-qty__input" type="number" inputmode="numeric" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" min="' . esc_attr( $min ) . '"' . $max_attr . ' step="1" aria-label="' . esc_attr( $label ) . '">'
			. '<button type="button" class="oco-qty__btn" data-oco-step="1" aria-label="' . esc_attr__( 'Increase quantity', 'one-click-order' ) . '">+</button>'
			. '</div>';
	}

	/**
	 * Shipping choices (only shown when there is more than one, or none).
	 *
	 * @param array  $quote   Quote data.
	 * @param string $form_id Form ID prefix.
	 * @return string HTML.
	 */
	public static function shipping_html( array $quote, $form_id ) {
		if ( empty( $quote['shipping']['needed'] ) ) {
			return '';
		}
		$options = $quote['shipping']['options'];
		if ( ! $options ) {
			return '<p class="oco-shipping__none">' . esc_html( $quote['shipping']['message'] ) . '</p>';
		}
		if ( count( $options ) < 2 ) {
			return '<input type="hidden" name="oco[shipping_method]" value="' . esc_attr( $options[0]['id'] ) . '">';
		}

		$html = '<fieldset class="oco-section"><legend class="oco-section__title">' . esc_html__( 'Delivery', 'one-click-order' ) . '</legend><div class="oco-cards">';
		foreach ( $options as $i => $option ) {
			$id       = $form_id . '-ship-' . $i;
			$selected = $quote['shipping']['chosen'] === $option['id'];
			$parts    = self::split_rate_label( $option['label'] );
			$html    .= '<label class="oco-card oco-card--ship' . ( $selected ? ' is-selected' : '' ) . '" for="' . esc_attr( $id ) . '">'
				. '<input type="radio" id="' . esc_attr( $id ) . '" name="oco[shipping_method]" value="' . esc_attr( $option['id'] ) . '"' . checked( $selected, true, false ) . '>'
				. '<span class="oco-card__icon" aria-hidden="true"></span>'
				. '<span class="oco-card__body"><span class="oco-card__title">' . esc_html( $parts[0] ) . '</span></span>'
				. '<span class="oco-card__price">' . wp_kses_post( $parts[1] ) . '</span></label>';
		}
		return $html . '</div></fieldset>';
	}

	/**
	 * Splits "Standard shipping: $7.00" into the name and the price HTML ("Free" when there is no price).
	 *
	 * @param string $label Rate label HTML.
	 * @return array{0: string, 1: string}
	 */
	private static function split_rate_label( $label ) {
		$pos = strpos( $label, '<span class="woocommerce-Price-amount' );
		if ( false === $pos ) {
			return array( wp_strip_all_tags( $label ), esc_html__( 'Free', 'one-click-order' ) );
		}
		return array( rtrim( wp_strip_all_tags( substr( $label, 0, $pos ) ), ": \t" ), substr( $label, $pos ) );
	}

	/**
	 * Option chips for a variable product (a dropdown when an option has many values).
	 *
	 * @param \WC_Product $product Variable product.
	 * @param array       $chosen  attribute_x => value.
	 * @param string      $form_id Form ID prefix.
	 * @return string HTML.
	 */
	public static function variation_choices( $product, array $chosen, $form_id ) {
		$html = '<div class="oco-options" data-oco-variations="' . esc_attr( (string) wp_json_encode( self::variation_map( $product ) ) ) . '">';
		foreach ( $product->get_variation_attributes() as $name => $options ) {
			$key     = wc_variation_attribute_name( $name );
			$label   = wc_attribute_label( $name, $product );
			$current = isset( $chosen[ $key ] ) ? (string) $chosen[ $key ] : '';
			$items   = array();
			if ( taxonomy_exists( $name ) ) {
				foreach ( wc_get_product_terms( $product->get_id(), $name, array( 'fields' => 'all' ) ) as $term ) {
					if ( in_array( $term->slug, $options, true ) ) {
						$items[ $term->slug ] = $term->name;
					}
				}
			} else {
				foreach ( $options as $option ) {
					$items[ (string) $option ] = (string) $option;
				}
			}
			$id    = $form_id . '-' . sanitize_html_class( $key );
			$html .= '<div class="oco-attr" data-oco-attr="' . esc_attr( $key ) . '">';

			if ( count( $items ) <= 12 ) {
				$html .= '<div class="oco-attr__label" id="' . esc_attr( $id ) . '-label">' . esc_html( $label ) . ' <span class="oco-attr__value" data-oco-attr-value>' . esc_html( isset( $items[ $current ] ) ? $items[ $current ] : '' ) . '</span></div>';
				$html .= '<div class="oco-chips" role="radiogroup" aria-labelledby="' . esc_attr( $id ) . '-label">';
				foreach ( $items as $value => $text ) {
					$html .= '<label class="oco-chip"><input type="radio" name="' . esc_attr( 'oco[attributes][' . $key . ']' ) . '" value="' . esc_attr( $value ) . '" data-label="' . esc_attr( $text ) . '"' . checked( $current, (string) $value, false ) . '><span>' . esc_html( $text ) . '</span></label>';
				}
				$html .= '</div>';
			} else {
				$html .= '<label class="oco-attr__label" for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label><div class="oco-field"><select id="' . esc_attr( $id ) . '" name="' . esc_attr( 'oco[attributes][' . $key . ']' ) . '"><option value="">' . esc_html__( 'Choose…', 'one-click-order' ) . '</option>';
				foreach ( $items as $value => $text ) {
					$html .= '<option value="' . esc_attr( $value ) . '"' . selected( $current, (string) $value, false ) . '>' . esc_html( $text ) . '</option>';
				}
				$html .= '</select></div>';
			}
			$html .= '</div>';
		}
		return $html . '</div>';
	}

	/**
	 * Option combinations that can be bought, so the form can grey out the rest.
	 *
	 * @param \WC_Product $product Variable product.
	 * @return array[] Each: attribute_x => value ('' means any).
	 */
	private static function variation_map( $product ) {
		$map = array();
		foreach ( array_slice( $product->get_children(), 0, 150 ) as $id ) {
			$variation = wc_get_product( $id );
			if ( $variation && 'publish' === $variation->get_status() && $variation->is_purchasable() && $variation->is_in_stock() ) {
				$map[] = $variation->get_variation_attributes();
			}
		}
		return $map;
	}

	/**
	 * Totals rows.
	 *
	 * @param array $quote Quote data.
	 * @return string HTML.
	 */
	public static function totals_html( array $quote ) {
		if ( empty( $quote['total'] ) ) {
			return '';
		}
		$rows = array(
			array( __( 'Subtotal', 'one-click-order' ), $quote['subtotal'], 'subtotal' ),
		);
		foreach ( $quote['coupons'] as $coupon ) {
			/* translators: %s: coupon code. */
			$rows[] = array( sprintf( __( 'Coupon: %s', 'one-click-order' ), $coupon['code'] ), $coupon['amount'], 'coupon' );
		}
		if ( ! empty( $quote['shipping']['needed'] ) && $quote['shipping']['options'] ) {
			$chosen = $quote['shipping']['chosen'];
			$label  = '';
			foreach ( $quote['shipping']['options'] as $option ) {
				if ( $option['id'] === $chosen ) {
					$label = $option['label'];
				}
			}
			$rows[] = array( __( 'Shipping', 'one-click-order' ), self::shipping_amount( $label ), 'shipping' );
		}
		foreach ( $quote['fees'] as $fee ) {
			$rows[] = array( $fee['label'], $fee['amount'], 'fee' );
		}
		foreach ( $quote['taxes'] as $tax ) {
			$rows[] = array( $tax['label'], $tax['amount'], 'tax' );
		}
		if ( ! empty( $quote['savings'] ) ) {
			$rows[] = array( __( 'You save', 'one-click-order' ), $quote['savings'], 'savings' );
		}

		$html = '<dl class="oco-totals__list">';
		foreach ( $rows as $row ) {
			$html .= '<div class="oco-totals__row oco-totals__row--' . esc_attr( $row[2] ) . '"><dt>' . esc_html( $row[0] ) . '</dt><dd>' . wp_kses_post( $row[1] ) . '</dd></div>';
		}
		$html .= '<div class="oco-totals__row oco-totals__row--total"><dt>' . esc_html__( 'Total', 'one-click-order' ) . '</dt><dd>' . wp_kses_post( $quote['total'] ) . '</dd></div>';
		return $html . '</dl>';
	}

	/**
	 * The amount part of a shipping label ("Standard shipping: $7.00" → "$7.00", "Free shipping" → "Free").
	 *
	 * @param string $label Rate label HTML.
	 * @return string HTML.
	 */
	private static function shipping_amount( $label ) {
		if ( false !== strpos( $label, 'woocommerce-Price-amount' ) ) {
			$pos = strpos( $label, '<span class="woocommerce-Price-amount' );
			return false !== $pos ? substr( $label, $pos ) : $label;
		}
		return esc_html__( 'Free', 'one-click-order' );
	}

	/**
	 * Submit button text with the total.
	 *
	 * @param array  $quote  Quote data.
	 * @param string $submit Button text.
	 * @return string Plain text.
	 */
	public static function submit_label( array $quote, $submit ) {
		if ( empty( $quote['total_plain'] ) ) {
			return $submit;
		}
		/* translators: 1: button text, e.g. "Place order", 2: order total. */
		return sprintf( _x( '%1$s · %2$s', 'submit button with total', 'one-click-order' ), $submit, $quote['total_plain'] );
	}

	/**
	 * HTML the form parts may contain, for wp_kses() at the echo: the post tags plus the form controls.
	 *
	 * @return array
	 */
	public static function allowed_html() {
		$common = array(
			'class'            => true,
			'id'               => true,
			'name'             => true,
			'value'            => true,
			'disabled'         => true,
			'required'         => true,
			'autocomplete'     => true,
			'aria-label'       => true,
			'aria-labelledby'  => true,
			'aria-describedby' => true,
			'aria-invalid'     => true,
			'aria-required'    => true,
			'data-*'           => true,
		);
		$tags   = array(
			'input'    => array_merge(
				$common,
				array(
					'type'        => true,
					'checked'     => true,
					'readonly'    => true,
					'placeholder' => true,
					'min'         => true,
					'max'         => true,
					'step'        => true,
					'inputmode'   => true,
					'maxlength'   => true,
					'pattern'     => true,
					'accept'      => true,
				)
			),
			'select'   => array_merge( $common, array( 'multiple' => true ) ),
			'option'   => array(
				'value'    => true,
				'selected' => true,
				'disabled' => true,
				'label'    => true,
			),
			'textarea' => array_merge(
				$common,
				array(
					'rows'        => true,
					'cols'        => true,
					'placeholder' => true,
					'maxlength'   => true,
				)
			),
			'button'   => array_merge( $common, array( 'type' => true ) ),
			'label'    => array(
				'class' => true,
				'id'    => true,
				'for'   => true,
			),
			'fieldset' => array(
				'class' => true,
				'id'    => true,
			),
			'legend'   => array(
				'class' => true,
				'id'    => true,
			),
		);
		$post   = wp_kses_allowed_html( 'post' );
		foreach ( $tags as $tag => $attrs ) {
			$post[ $tag ] = array_merge( isset( $post[ $tag ] ) ? $post[ $tag ] : array(), $attrs );
		}
		$extra = array(
			'hidden' => true,
			'data-*' => true,
		);
		foreach ( array( 'div', 'p', 'span' ) as $tag ) {
			$post[ $tag ] = array_merge( isset( $post[ $tag ] ) ? $post[ $tag ] : array(), $extra );
		}
		return $post;
	}

	/**
	 * Builds an HTML attribute string.
	 *
	 * @param array $attrs Attributes.
	 * @return string
	 */
	public static function attrs( array $attrs ) {
		$out = '';
		foreach ( $attrs as $name => $value ) {
			if ( null === $value || false === $value ) {
				continue;
			}
			$out .= ' ' . esc_attr( $name ) . '="' . esc_attr( (string) $value ) . '"';
		}
		return $out;
	}
}
