<?php
/**
 * Places orders sent by a normal form post (when JavaScript is off or failed).
 *
 * @package OneClickOrder
 */

namespace OneClickOrder;

defined( 'ABSPATH' ) || exit;

/**
 * No-JavaScript form handler.
 */
class Checkout_Form_Handler {

	/**
	 * The failed submission on this request, to show its errors and values again.
	 *
	 * @var array|null
	 */
	private static $posted = null;

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'wp_loaded', array( __CLASS__, 'handle' ), 30 );
	}

	/**
	 * Handles the post.
	 */
	public static function handle() {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Nonce checked below.
		if ( empty( $_POST['oneclickorder_place'] ) || empty( $_POST['oco'] ) || ! is_array( $_POST['oco'] ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only skips AJAX requests, which have their own handler.
		if ( wp_doing_ajax() || ! empty( $_GET['wc-ajax'] ) ) {
			return;
		}

		// Cleaned here (line breaks kept for the note field); Order_Request checks each value again.
		$input = map_deep( wp_unslash( $_POST['oco'] ), 'sanitize_textarea_field' );
		$nonce = isset( $_POST['_ocononce'] ) ? sanitize_text_field( wp_unslash( $_POST['_ocononce'] ) ) : '';
		// phpcs:enable

		if ( wp_verify_nonce( $nonce, 'oneclickorder-place' ) ) {
			$result = Ajax::process( $input );
		} else {
			$result = array(
				'ok'     => false,
				'errors' => array( 'general' => __( 'This form has expired. Please try again.', 'one-click-order' ) ),
			);
		}

		if ( ! empty( $result['ok'] ) && ! empty( $result['redirect'] ) ) {
			wp_safe_redirect( $result['redirect'] );
			exit;
		}

		$errors = new \WP_Error();
		foreach ( isset( $result['errors'] ) ? (array) $result['errors'] : array() as $code => $message ) {
			$errors->add( 'refresh' === $code ? 'general' : $code, $message );
		}
		if ( ! $errors->has_errors() ) {
			$errors->add( 'general', __( 'Sorry, your order could not be placed. Please try again.', 'one-click-order' ) );
		}

		$values = isset( $input['fields'] ) && is_array( $input['fields'] ) ? array_map( 'sanitize_textarea_field', array_filter( $input['fields'], 'is_scalar' ) ) : array();
		if ( isset( $input['payment_method'] ) ) {
			$values['payment_method'] = sanitize_key( $input['payment_method'] );
		}

		self::$posted = array(
			'product_id' => isset( $input['product_id'] ) ? absint( $input['product_id'] ) : 0,
			'values'     => $values,
			'errors'     => $errors,
			'input'      => $input,
		);
	}

	/**
	 * The failed submission for a product, if there was one in this request.
	 *
	 * @param int $product_id Product ID.
	 * @return array|null
	 */
	public static function posted_for( $product_id ) {
		return self::$posted && (int) self::$posted['product_id'] === (int) $product_id ? self::$posted : null;
	}
}
