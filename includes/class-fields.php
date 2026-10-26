<?php
/**
 * The customer fields the order form can show.
 *
 * @package OneClickOrder
 */

namespace OneClickOrder;

defined( 'ABSPATH' ) || exit;

/**
 * Field definitions and helpers.
 */
class Fields {

	/**
	 * All fields in display order.
	 *
	 * Keys: label (default), type, autocomplete, width (full|half), group (name|address|other).
	 *
	 * @return array<string, array>
	 */
	public static function definitions() {
		$fields = array(
			'full_name'  => array(
				'label'        => __( 'Full name', 'one-click-order' ),
				'type'         => 'text',
				'autocomplete' => 'name',
				'group'        => 'name_full',
			),
			'first_name' => array(
				'label'        => __( 'First name', 'one-click-order' ),
				'type'         => 'text',
				'autocomplete' => 'given-name',
				'width'        => 'half',
				'group'        => 'name_split',
			),
			'last_name'  => array(
				'label'        => __( 'Last name', 'one-click-order' ),
				'type'         => 'text',
				'autocomplete' => 'family-name',
				'width'        => 'half',
				'group'        => 'name_split',
			),
			'phone'      => array(
				'label'        => __( 'Phone', 'one-click-order' ),
				'type'         => 'tel',
				'autocomplete' => 'tel',
			),
			'email'      => array(
				'label'        => __( 'Email', 'one-click-order' ),
				'type'         => 'email',
				'autocomplete' => 'email',
			),
			'country'    => array(
				'label'        => __( 'Country / Region', 'one-click-order' ),
				'type'         => 'country',
				'autocomplete' => 'country',
			),
			'address'    => array(
				'label'        => __( 'Full address', 'one-click-order' ),
				'type'         => 'textarea',
				'autocomplete' => 'street-address',
				'group'        => 'address_full',
			),
			'address_1'  => array(
				'label'        => __( 'Street address', 'one-click-order' ),
				'type'         => 'text',
				'autocomplete' => 'address-line1',
				'group'        => 'address_split',
			),
			'address_2'  => array(
				'label'        => __( 'Apartment, suite, unit', 'one-click-order' ),
				'type'         => 'text',
				'autocomplete' => 'address-line2',
				'group'        => 'address_split',
			),
			'city'       => array(
				'label'        => __( 'Town / City', 'one-click-order' ),
				'type'         => 'text',
				'autocomplete' => 'address-level2',
				'width'        => 'half',
			),
			'state'      => array(
				'label'        => __( 'State / County', 'one-click-order' ),
				'type'         => 'state',
				'autocomplete' => 'address-level1',
				'width'        => 'half',
			),
			'postcode'   => array(
				'label'        => __( 'Postcode / ZIP', 'one-click-order' ),
				'type'         => 'text',
				'autocomplete' => 'postal-code',
				'width'        => 'half',
			),
			'company'    => array(
				'label'        => __( 'Company name', 'one-click-order' ),
				'type'         => 'text',
				'autocomplete' => 'organization',
				'width'        => 'half',
			),
			'note'       => array(
				'label'        => __( 'Order notes', 'one-click-order' ),
				'type'         => 'textarea',
				'autocomplete' => 'off',
			),
		);

		foreach ( $fields as $key => $field ) {
			$fields[ $key ] = wp_parse_args(
				$field,
				array(
					'width' => 'full',
					'group' => 'other',
				)
			);
		}

		/**
		 * Filters the field definitions.
		 *
		 * @param array $fields Field definitions.
		 */
		return apply_filters( 'oneclickorder_field_definitions', $fields );
	}

	/**
	 * Default on/off and required state for each field.
	 *
	 * @return array<string, array{enabled: bool, required: bool, label: string}>
	 */
	public static function defaults() {
		$on       = array( 'full_name', 'phone', 'address', 'city', 'email', 'note', 'first_name', 'last_name', 'address_1', 'address_2' );
		$required = array( 'full_name', 'phone', 'address', 'city', 'first_name', 'last_name', 'address_1' );
		$out      = array();
		foreach ( array_keys( self::definitions() ) as $key ) {
			$out[ $key ] = array(
				'enabled'  => in_array( $key, $on, true ),
				'required' => in_array( $key, $required, true ),
				'label'    => '',
			);
		}
		return $out;
	}

	/**
	 * Fields that are shown with the current settings, in order, with resolved labels.
	 *
	 * Country is only shown when the shop sells to more than one country.
	 *
	 * @return array<string, array> Field key => definition + enabled/required/label.
	 */
	public static function active() {
		$settings = Settings::get();
		$config   = $settings['fields'];
		$out      = array();

		foreach ( self::definitions() as $key => $def ) {
			$conf = isset( $config[ $key ] ) ? $config[ $key ] : array(
				'enabled'  => false,
				'required' => false,
				'label'    => '',
			);

			if ( 'name_full' === $def['group'] && 'full' !== $settings['name_layout'] ) {
				continue;
			}
			if ( 'name_split' === $def['group'] && 'split' !== $settings['name_layout'] ) {
				continue;
			}
			if ( 'address_full' === $def['group'] && 'full' !== $settings['address_layout'] ) {
				continue;
			}
			if ( 'address_split' === $def['group'] && 'split' !== $settings['address_layout'] ) {
				continue;
			}
			if ( empty( $conf['enabled'] ) ) {
				continue;
			}
			if ( 'country' === $key && count( self::allowed_countries() ) < 2 ) {
				continue;
			}

			$def['required'] = ! empty( $conf['required'] );
			$def['label']    = '' !== trim( (string) $conf['label'] ) ? $conf['label'] : $def['label'];
			$out[ $key ]     = $def;
		}

		/**
		 * Filters the fields shown on the order form.
		 *
		 * @param array $out      Active fields.
		 * @param array $settings Plugin settings.
		 */
		return self::pair_half_fields( apply_filters( 'oneclickorder_active_fields', $out, $settings ) );
	}

	/**
	 * Half-width fields sit side by side in pairs; one left without a partner gets the full width.
	 *
	 * @param array $fields Active fields in order.
	 * @return array
	 */
	public static function pair_half_fields( array $fields ) {
		$run = array();
		$fix = static function ( array $run ) use ( &$fields ) {
			if ( count( $run ) % 2 ) {
				$fields[ end( $run ) ]['width'] = 'full';
			}
		};
		foreach ( $fields as $key => $field ) {
			if ( 'half' === $field['width'] ) {
				$run[] = $key;
				continue;
			}
			$fix( $run );
			$run = array();
		}
		$fix( $run );
		return $fields;
	}

	/**
	 * Countries the shop sells to.
	 *
	 * @return array<string, string> Code => name.
	 */
	public static function allowed_countries() {
		$countries = WC()->countries->get_allowed_countries();
		return is_array( $countries ) ? $countries : array();
	}

	/**
	 * The country to use when the shopper has not picked one.
	 *
	 * @return string Country code.
	 */
	public static function default_country() {
		$allowed = self::allowed_countries();
		$country = '';

		if ( WC()->customer ) {
			$country = WC()->customer->get_billing_country();
		}
		if ( ! $country || ! isset( $allowed[ $country ] ) ) {
			$country = WC()->countries->get_base_country();
		}
		if ( ! isset( $allowed[ $country ] ) && $allowed ) {
			$country = (string) key( $allowed );
		}
		return $country;
	}

	/**
	 * States for a country, or an empty array when the country has none.
	 *
	 * @param string $country Country code.
	 * @return array<string, string>
	 */
	public static function states( $country ) {
		$states = WC()->countries->get_states( $country );
		return is_array( $states ) ? $states : array();
	}
}
