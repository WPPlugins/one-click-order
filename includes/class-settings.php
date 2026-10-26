<?php
/**
 * Plugin settings: defaults, reading and cleaning.
 *
 * @package OneClickOrder
 */

namespace OneClickOrder;

defined( 'ABSPATH' ) || exit;

/**
 * Settings store.
 */
class Settings {

	/**
	 * Option name.
	 */
	const OPTION = 'oneclickorder_options';

	/**
	 * Cached settings for this request.
	 *
	 * @var array|null
	 */
	private static $cache = null;

	/**
	 * Default settings.
	 *
	 * Text settings default to '' so the translated default text is used.
	 *
	 * @return array
	 */
	public static function defaults() {
		$defaults = array(
			// Button.
			'button_enabled'   => true,
			'button_position'  => 'after_add_to_cart',
			'button_text'      => '',
			'button_note_show' => true,
			'button_note'      => '',
			'display_mode'     => 'popup',

			// Form.
			'form_title'       => '',
			'submit_text'      => '',
			'name_layout'      => 'full',
			'address_layout'   => 'full',
			'fields'           => Fields::defaults(),
			'form_note'        => '',

			// Payment and status.
			'cod_title'        => '',
			'cod_description'  => '',
			'order_status'     => 'processing',

			// After order.
			'thankyou_note'    => '',
			'whatsapp_number'  => '',
			'whatsapp_text'    => '',

			// Protection.
			'rate_limit'       => 5,

			// Misc.
			'delete_data'      => false,
		);

		/**
		 * Filters the default settings. Add-ons add their own keys here.
		 *
		 * @param array $defaults Defaults.
		 */
		return apply_filters( 'oneclickorder_settings_defaults', $defaults );
	}

	/**
	 * All settings merged over defaults.
	 *
	 * @return array
	 */
	public static function get() {
		if ( null === self::$cache ) {
			$saved    = get_option( self::OPTION, array() );
			$saved    = is_array( $saved ) ? $saved : array();
			$defaults = self::defaults();
			$merged   = array_merge( $defaults, $saved );

			// Merge per-field config so new fields get their defaults.
			$fields = array();
			foreach ( $defaults['fields'] as $key => $conf ) {
				$saved_conf     = isset( $saved['fields'][ $key ] ) && is_array( $saved['fields'][ $key ] ) ? $saved['fields'][ $key ] : array();
				$fields[ $key ] = array_merge( $conf, $saved_conf );
			}
			$merged['fields'] = $fields;

			self::$cache = $merged;
		}
		return self::$cache;
	}

	/**
	 * One setting.
	 *
	 * @param string $key     Key.
	 * @param mixed  $fallback Fallback.
	 * @return mixed
	 */
	public static function value( $key, $fallback = null ) {
		$all = self::get();
		return array_key_exists( $key, $all ) ? $all[ $key ] : $fallback;
	}

	/**
	 * Text setting with its translated default.
	 *
	 * @param string $key Key.
	 * @return string
	 */
	public static function text( $key ) {
		$value = trim( (string) self::value( $key, '' ) );
		if ( '' !== $value ) {
			return $value;
		}
		$defaults = self::default_texts();
		return isset( $defaults[ $key ] ) ? $defaults[ $key ] : '';
	}

	/**
	 * Translated default texts.
	 *
	 * @return array<string, string>
	 */
	public static function default_texts() {
		return apply_filters(
			'oneclickorder_default_texts',
			array(
				'button_text'     => __( 'Buy Now', 'one-click-order' ),
				'button_note'     => __( 'Cash on delivery available', 'one-click-order' ),
				'form_title'      => __( 'Your details', 'one-click-order' ),
				'submit_text'     => __( 'Place order', 'one-click-order' ),
				'cod_title'       => __( 'Cash on delivery', 'one-click-order' ),
				'cod_description' => __( 'Pay with cash when your order arrives.', 'one-click-order' ),
				'thankyou_note'   => __( 'Thank you! We will contact you soon to confirm your order.', 'one-click-order' ),
				/* translators: {order_number} is replaced with the order number. Keep it as is. */
				'whatsapp_text'   => __( 'Hi! I just placed order #{order_number}.', 'one-click-order' ),
			)
		);
	}

	/**
	 * Saves settings after cleaning them.
	 *
	 * @param array $input Raw input (already unslashed).
	 * @return array Saved settings.
	 */
	public static function save( array $input ) {
		$clean = self::sanitize( $input );
		update_option( self::OPTION, $clean, true );
		self::$cache = null;
		return self::get();
	}

	/**
	 * Clears the request cache (after migration or saving).
	 */
	public static function flush() {
		self::$cache = null;
	}

	/**
	 * Cleans raw settings input. Unknown keys are dropped.
	 *
	 * @param array $input Raw input.
	 * @return array
	 */
	public static function sanitize( array $input ) {
		$defaults = self::defaults();
		$current  = self::get();
		$out      = array();

		$out['button_enabled']   = ! empty( $input['button_enabled'] );
		$out['button_position']  = self::pick( $input, 'button_position', array( 'before_add_to_cart', 'after_add_to_cart', 'after_summary' ), $defaults['button_position'] );
		$out['button_text']      = self::line( $input, 'button_text' );
		$out['button_note_show'] = ! empty( $input['button_note_show'] );
		$out['button_note']      = self::line( $input, 'button_note' );
		$out['display_mode']     = self::pick( $input, 'display_mode', array( 'popup', 'inline' ), $defaults['display_mode'] );

		$out['form_title']     = self::line( $input, 'form_title' );
		$out['submit_text']    = self::line( $input, 'submit_text' );
		$out['name_layout']    = self::pick( $input, 'name_layout', array( 'full', 'split' ), $defaults['name_layout'] );
		$out['address_layout'] = self::pick( $input, 'address_layout', array( 'full', 'split' ), $defaults['address_layout'] );
		$out['form_note']      = isset( $input['form_note'] ) ? sanitize_textarea_field( $input['form_note'] ) : '';

		$out['fields'] = array();
		foreach ( Fields::defaults() as $key => $conf ) {
			$raw                   = isset( $input['fields'][ $key ] ) && is_array( $input['fields'][ $key ] ) ? $input['fields'][ $key ] : array();
			$enabled               = ! empty( $raw['enabled'] );
			$out['fields'][ $key ] = array(
				'enabled'  => $enabled,
				'required' => $enabled && ! empty( $raw['required'] ),
				'label'    => isset( $raw['label'] ) ? sanitize_text_field( $raw['label'] ) : '',
			);
		}

		$out['cod_title']       = self::line( $input, 'cod_title' );
		$out['cod_description'] = isset( $input['cod_description'] ) ? sanitize_textarea_field( $input['cod_description'] ) : '';
		$out['order_status']    = self::pick( $input, 'order_status', array( 'processing', 'on-hold' ), $defaults['order_status'] );

		$out['thankyou_note']   = isset( $input['thankyou_note'] ) ? sanitize_textarea_field( $input['thankyou_note'] ) : '';
		$out['whatsapp_number'] = isset( $input['whatsapp_number'] ) ? preg_replace( '/\D+/', '', (string) $input['whatsapp_number'] ) : '';
		$out['whatsapp_text']   = self::line( $input, 'whatsapp_text' );

		$out['rate_limit'] = isset( $input['rate_limit'] ) ? min( 100, max( 0, absint( $input['rate_limit'] ) ) ) : $defaults['rate_limit'];

		$out['delete_data'] = ! empty( $input['delete_data'] );

		/**
		 * Filters cleaned settings. Add-ons clean their own keys here.
		 *
		 * @param array $out     Cleaned settings.
		 * @param array $input   Raw input.
		 * @param array $current Settings before saving.
		 */
		return apply_filters( 'oneclickorder_sanitize_settings', $out, $input, $current );
	}

	/**
	 * One line of text from input.
	 *
	 * @param array  $input Input.
	 * @param string $key   Key.
	 * @return string
	 */
	private static function line( array $input, $key ) {
		return isset( $input[ $key ] ) ? sanitize_text_field( $input[ $key ] ) : '';
	}

	/**
	 * One value from a fixed list.
	 *
	 * @param array  $input    Input.
	 * @param string $key      Key.
	 * @param array  $allowed  Allowed values.
	 * @param string $fallback Default.
	 * @return string
	 */
	private static function pick( array $input, $key, array $allowed, $fallback ) {
		$value = isset( $input[ $key ] ) ? (string) $input[ $key ] : '';
		return in_array( $value, $allowed, true ) ? $value : $fallback;
	}
}
