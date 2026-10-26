<?php
/**
 * Moves settings from version 1.x to 2.x.
 *
 * @package OneClickOrder
 */

namespace OneClickOrder;

defined( 'ABSPATH' ) || exit;

/**
 * One-time upgrade routines.
 */
class Migration {

	/**
	 * Current data version.
	 */
	const DB_VERSION = 2;

	/**
	 * Runs pending upgrades.
	 */
	public static function maybe_run() {
		$version = (int) get_option( 'oneclickorder_db_version', 0 );
		if ( $version >= self::DB_VERSION ) {
			return;
		}
		if ( $version < 2 ) {
			self::from_v1();
		}
		update_option( 'oneclickorder_db_version', self::DB_VERSION, false );
		Settings::flush();
	}

	/**
	 * Maps 1.x settings to 2.x and removes 1.x data that slowed sites down.
	 */
	private static function from_v1() {
		$old = get_option( 'oneclickorder_settings', array() );

		if ( is_array( $old ) && $old && false === get_option( Settings::OPTION, false ) ) {
			$new = array();

			$placement              = isset( $old['button_placement'] ) ? $old['button_placement'] : 'none';
			$positions              = array(
				'woocommerce_before_add_to_cart_button' => 'before_add_to_cart',
				'woocommerce_after_add_to_cart_button'  => 'after_add_to_cart',
				'woocommerce_single_product_summary'    => 'after_add_to_cart',
			);
			$new['button_enabled']  = isset( $positions[ $placement ] );
			$new['button_position'] = isset( $positions[ $placement ] ) ? $positions[ $placement ] : 'after_add_to_cart';
			$new['button_text']     = isset( $old['buy_now_text'] ) && 'Buy Now' !== $old['buy_now_text'] ? $old['buy_now_text'] : '';
			$new['display_mode']    = 'popup';

			$new['name_layout']    = isset( $old['name_format'] ) && 'split' === $old['name_format'] ? 'split' : 'full';
			$new['address_layout'] = isset( $old['address_format'] ) && 'full' === $old['address_format'] ? 'full' : 'split';
			$new['form_note']      = isset( $old['admin_message'] ) ? $old['admin_message'] : '';

			$map           = array(
				'full_name'    => 'full_name',
				'first_name'   => 'first_name',
				'last_name'    => 'last_name',
				'phone'        => 'phone',
				'email'        => 'email',
				'country'      => 'country',
				'full_address' => 'address',
				'street'       => 'address_1',
				'apartment'    => 'address_2',
				'city'         => 'city',
				'state'        => 'state',
				'zip'          => 'postcode',
				'company'      => 'company',
				'order_notes'  => 'note',
			);
			$new['fields'] = array();
			foreach ( $map as $old_key => $new_key ) {
				$new['fields'][ $new_key ] = array(
					'enabled'  => ! empty( $old[ $old_key . '_enabled' ] ),
					'required' => ! empty( $old[ $old_key . '_required' ] ),
					'label'    => '',
				);
			}

			if ( ! empty( $old['enable_whatsapp_button'] ) && ! empty( $old['whatsapp_number'] ) ) {
				$new['whatsapp_number'] = $old['whatsapp_number'];
			}

			Settings::save( $new );
		}

		// 1.x kept every order in one autoloaded option, loaded on every page. The orders are in WooCommerce already.
		delete_option( 'oneclickorder_manual_orders_log' );
		delete_option( 'oneclickorder_order_count' );
		delete_option( 'oneclickorder_last_reset' );
		delete_option( 'oneclickorder_install_date' );
		delete_option( 'oneclickorder_start_date' );
	}
}
