<?php
/**
 * Additions to WooCommerce's thank-you page for our orders.
 *
 * @package OneClickOrder
 */

namespace OneClickOrder;

defined( 'ABSPATH' ) || exit;

/**
 * Thank-you note and WhatsApp button.
 */
class Thankyou {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_filter( 'woocommerce_thankyou_order_received_text', array( __CLASS__, 'received_text' ), 20, 2 );
		add_action( 'woocommerce_thankyou', array( __CLASS__, 'whatsapp_button' ), 5 );
		add_action( 'template_redirect', array( __CLASS__, 'remember_cart' ), 1 );
		add_action( 'woocommerce_cart_emptied', array( __CLASS__, 'restore_cart' ), 20 );
	}

	/**
	 * The shopper's cart, kept while WooCommerce's thank-you page runs.
	 *
	 * @var array|null
	 */
	private static $saved_cart = null;

	/**
	 * WooCommerce's classic thank-you page empties the cart. A Buy Now order never came from the cart,
	 * so remember what is in it and put it back.
	 */
	public static function remember_cart() {
		if ( ! function_exists( 'is_order_received_page' ) || ! is_order_received_page() || ! WC()->cart || WC()->cart->is_empty() ) {
			return;
		}
		global $wp;
		$order = wc_get_order( absint( isset( $wp->query_vars['order-received'] ) ? $wp->query_vars['order-received'] : 0 ) );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Compared with the order key below.
		$key = isset( $_GET['key'] ) ? sanitize_text_field( wp_unslash( $_GET['key'] ) ) : '';
		if ( ! self::is_ours( $order ) || ! is_string( $key ) || ! hash_equals( $order->get_order_key(), $key ) ) {
			return;
		}
		self::$saved_cart = array(
			'contents' => WC()->cart->get_cart_contents(),
			'coupons'  => WC()->cart->get_applied_coupons(),
		);
	}

	/**
	 * Puts the remembered cart back right after WooCommerce empties it.
	 */
	public static function restore_cart() {
		if ( ! self::$saved_cart ) {
			return;
		}
		$saved            = self::$saved_cart;
		self::$saved_cart = null;
		WC()->cart->set_cart_contents( $saved['contents'] );
		WC()->cart->set_applied_coupons( $saved['coupons'] );
		WC()->cart->calculate_totals();
	}

	/**
	 * Whether an order came from this plugin.
	 *
	 * @param \WC_Order|mixed $order Order.
	 * @return bool
	 */
	public static function is_ours( $order ) {
		return $order instanceof \WC_Order && Order_Builder::CREATED_VIA === $order->get_created_via();
	}

	/**
	 * Replaces WooCommerce's "Thank you. Your order has been received." with the shop's note.
	 *
	 * @param string         $text  Text.
	 * @param \WC_Order|null $order Order.
	 * @return string
	 */
	public static function received_text( $text, $order = null ) {
		if ( ! self::is_ours( $order ) || $order->has_status( 'failed' ) ) {
			return $text;
		}
		/**
		 * Filters the thank-you message HTML for One Click Order orders.
		 *
		 * @param string    $html  Escaped message.
		 * @param \WC_Order $order Order.
		 */
		return apply_filters( 'oneclickorder_thankyou_note_html', esc_html( Settings::text( 'thankyou_note' ) ), $order );
	}

	/**
	 * WhatsApp button with the order number filled in.
	 *
	 * @param int $order_id Order ID.
	 */
	public static function whatsapp_button( $order_id ) {
		$order  = wc_get_order( $order_id );
		$number = (string) Settings::value( 'whatsapp_number', '' );
		if ( ! self::is_ours( $order ) || '' === $number ) {
			return;
		}

		$message = str_replace(
			array( '{order_number}', '{total}', '{name}' ),
			array( $order->get_order_number(), html_entity_decode( wp_strip_all_tags( $order->get_formatted_order_total() ), ENT_QUOTES, 'UTF-8' ), $order->get_billing_first_name() ),
			Settings::text( 'whatsapp_text' )
		);
		$url     = 'https://wa.me/' . rawurlencode( $number ) . '?text=' . rawurlencode( $message );

		wp_enqueue_style( 'oneclickorder', ONECLICKORDER_URL . 'assets/css/frontend.css', array(), ONECLICKORDER_VERSION );
		printf(
			'<p class="oco-thankyou-whatsapp oco-scope"><a class="oco-whatsapp" href="%1$s" target="_blank" rel="noopener noreferrer">%2$s</a></p>',
			esc_url( $url ),
			esc_html__( 'Chat with us on WhatsApp', 'one-click-order' )
		);
	}
}
