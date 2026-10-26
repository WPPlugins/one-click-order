<?php
/**
 * Shortcodes, including the ones from version 1.x.
 *
 * @package OneClickOrder
 */

namespace OneClickOrder;

defined( 'ABSPATH' ) || exit;

/**
 * Shortcodes.
 */
class Shortcodes {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_shortcode( 'one_click_order', array( __CLASS__, 'button' ) );
		add_shortcode( 'one_click_order_form', array( __CLASS__, 'form' ) );

		// Version 1.x names keep working.
		add_shortcode( 'oneclickorder_one_click_button', array( __CLASS__, 'button' ) );
		add_shortcode( 'oneclickorder_buy_button', array( __CLASS__, 'button' ) );
		add_shortcode( 'oneclickorder_buy_now_button', array( __CLASS__, 'button' ) );
		add_shortcode( 'oneclickorder_one_click_order', array( __CLASS__, 'legacy_order_page' ) );
	}

	/**
	 * [one_click_order product="123" text="Buy now"] — a Buy Now button that opens the form.
	 *
	 * @param array|string $atts Attributes.
	 * @return string
	 */
	public static function button( $atts ) {
		$atts    = shortcode_atts(
			array(
				'product' => 0,
				'text'    => '',
			),
			$atts,
			'one_click_order'
		);
		$product = self::product( $atts['product'] );
		if ( ! $product ) {
			return self::admin_hint( __( 'One Click Order: add a product ID, e.g. [one_click_order product="123"].', 'one-click-order' ) );
		}
		$args = array( 'context' => 'shortcode' );
		if ( '' !== trim( $atts['text'] ) ) {
			$args['text'] = sanitize_text_field( $atts['text'] );
		}
		return Frontend::button( $product, $args );
	}

	/**
	 * [one_click_order_form product="123"] — the order form shown on the page.
	 *
	 * @param array|string $atts Attributes.
	 * @return string
	 */
	public static function form( $atts ) {
		$atts    = shortcode_atts( array( 'product' => 0 ), $atts, 'one_click_order_form' );
		$product = self::product( $atts['product'] );
		if ( ! $product ) {
			return self::admin_hint( __( 'One Click Order: add a product ID, e.g. [one_click_order_form product="123"].', 'one-click-order' ) );
		}
		return self::render_form( $product, array() );
	}

	/**
	 * The 1.x "Order Now" page. Reads the product from the 1.x link parameters.
	 *
	 * @param array|string $atts Attributes.
	 * @return string
	 */
	public static function legacy_order_page( $atts ) {
		$atts = shortcode_atts( array( 'product' => 0 ), $atts, 'oneclickorder_one_click_order' );

		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Reading which product to show.
		if ( isset( $_GET['oneclickorder_success'] ) ) {
			return '<div class="oco-scope oco-page-message"><p>' . esc_html__( 'Thank you for your order!', 'one-click-order' ) . '</p><p><a href="' . esc_url( wc_get_page_permalink( 'shop' ) ) . '">' . esc_html__( 'Continue shopping', 'one-click-order' ) . '</a></p></div>';
		}

		$id      = isset( $_GET['oneclickorder_pid'] ) ? absint( $_GET['oneclickorder_pid'] ) : absint( $atts['product'] );
		$product = self::product( $id );
		if ( ! $product ) {
			return '<div class="oco-scope oco-page-message"><p>' . esc_html__( 'Please choose a product first.', 'one-click-order' ) . '</p><p><a href="' . esc_url( wc_get_page_permalink( 'shop' ) ) . '">' . esc_html__( 'Go to the shop', 'one-click-order' ) . '</a></p></div>';
		}

		$args = array(
			'qty' => isset( $_GET['oneclickorder_qty'] ) ? max( 1, absint( $_GET['oneclickorder_qty'] ) ) : 1,
		);
		foreach ( $_GET as $key => $value ) {
			if ( is_string( $key ) && 0 === strpos( $key, 'attribute_' ) && is_scalar( $value ) ) {
				$args['attributes'][ sanitize_title( $key ) ] = wc_clean( wp_unslash( $value ) );
			}
		}
		if ( isset( $_GET['oneclickorder_grouped'] ) ) {
			$group = json_decode( sanitize_text_field( wp_unslash( $_GET['oneclickorder_grouped'] ) ), true );
			if ( is_array( $group ) ) {
				$args['group'] = array_map( 'absint', $group );
			}
		}
		// phpcs:enable

		return self::render_form( $product, $args );
	}

	/**
	 * Renders a form on a page.
	 *
	 * @param \WC_Product $product Product.
	 * @param array       $args    Form arguments.
	 * @return string
	 */
	private static function render_form( $product, array $args ) {
		if ( ! Frontend::can_show_for( $product ) ) {
			return '<div class="oco-scope oco-page-message"><p>' . esc_html__( 'Sorry, this product cannot be ordered right now.', 'one-click-order' ) . '</p></div>';
		}
		Frontend::enqueue();
		$posted = Checkout_Form_Handler::posted_for( $product->get_id() );
		if ( $posted ) {
			$args['values'] = $posted['values'];
			$args['errors'] = $posted['errors'];
		}
		$args['mode']   = 'page';
		$args['action'] = '';
		return '<div class="oco-page">' . Form_Renderer::render( $product, $args ) . '</div>';
	}

	/**
	 * Finds the product from an ID or the current page.
	 *
	 * @param int|string $id Product ID.
	 * @return \WC_Product|null
	 */
	private static function product( $id ) {
		$id = absint( $id );
		if ( ! $id ) {
			global $product;
			if ( $product instanceof \WC_Product ) {
				return $product;
			}
			$id = get_the_ID();
			if ( ! $id || 'product' !== get_post_type( $id ) ) {
				return null;
			}
		}
		$found = wc_get_product( $id );
		if ( $found && $found->is_type( 'variation' ) ) {
			$found = wc_get_product( $found->get_parent_id() );
		}
		return $found ? $found : null;
	}

	/**
	 * A hint only shop managers see.
	 *
	 * @param string $text Hint.
	 * @return string
	 */
	private static function admin_hint( $text ) {
		return current_user_can( 'manage_woocommerce' ) ? '<p class="oco-admin-hint">' . esc_html( $text ) . '</p>' : '';
	}
}
