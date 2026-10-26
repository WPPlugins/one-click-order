<?php
/**
 * Per-product switch on the product edit screen.
 *
 * @package OneClickOrder
 */

namespace OneClickOrder;

defined( 'ABSPATH' ) || exit;

/**
 * "Hide Buy Now" checkbox for single products.
 */
class Product_Settings {

	/**
	 * Meta key.
	 */
	const META = '_oneclickorder_hide';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'woocommerce_product_options_general_product_data', array( __CLASS__, 'field' ) );
		add_action( 'woocommerce_admin_process_product_object', array( __CLASS__, 'save' ) );
		add_filter( 'oneclickorder_show_for_product', array( __CLASS__, 'respect' ), 5, 2 );
	}

	/**
	 * Checkbox in Product data → General.
	 */
	public static function field() {
		echo '<div class="options_group show_if_simple show_if_variable show_if_grouped">';
		woocommerce_wp_checkbox(
			array(
				'id'          => self::META,
				'label'       => __( 'One Click Order', 'one-click-order' ),
				'description' => __( 'Hide the Buy Now button and order form for this product', 'one-click-order' ),
			)
		);
		echo '</div>';
	}

	/**
	 * Saves the checkbox.
	 *
	 * @param \WC_Product $product Product being saved.
	 */
	public static function save( $product ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce checks the product form nonce before this hook.
		$hide = isset( $_POST[ self::META ] ) && 'yes' === sanitize_key( wp_unslash( $_POST[ self::META ] ) );
		if ( $hide ) {
			$product->update_meta_data( self::META, 'yes' );
		} else {
			$product->delete_meta_data( self::META );
		}
	}

	/**
	 * Hides the button for products that have the box ticked.
	 *
	 * @param bool        $ok      Whether to show.
	 * @param \WC_Product $product Product.
	 * @return bool
	 */
	public static function respect( $ok, $product ) {
		if ( $ok && $product instanceof \WC_Product ) {
			$id = $product->is_type( 'variation' ) ? $product->get_parent_id() : $product->get_id();
			if ( 'yes' === get_post_meta( $id, self::META, true ) ) {
				return false;
			}
		}
		return $ok;
	}
}
