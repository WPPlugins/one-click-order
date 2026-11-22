<?php
/**
 * Browser requests: load the form, live totals, place the order.
 *
 * Uses WooCommerce's wc-ajax endpoints, which are fast and work on cached pages.
 *
 * @package OneClickOrder
 */

namespace OneClickOrder;

defined( 'ABSPATH' ) || exit;

/**
 * AJAX endpoints.
 */
class Ajax {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'wc_ajax_oneclickorder_form', array( __CLASS__, 'form' ) );
		add_action( 'wc_ajax_oneclickorder_session', array( __CLASS__, 'session' ) );
		add_action( 'wc_ajax_oneclickorder_quote', array( __CLASS__, 'quote' ) );
		add_action( 'wc_ajax_oneclickorder_place', array( __CLASS__, 'place' ) );
	}

	/**
	 * Unslashed `oco` input from the request.
	 *
	 * @return array
	 */
	private static function input() {
		// The nonce is checked per endpoint. Cleaned here (line breaks kept for the note field); Order_Request checks each value again.
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$input = isset( $_POST['oco'] ) && is_array( $_POST['oco'] ) ? map_deep( wp_unslash( $_POST['oco'] ), 'sanitize_textarea_field' ) : array();
		return $input;
	}

	/**
	 * Returns the form HTML for the popup, with a fresh token and nonce.
	 */
	public static function form() {
		$input   = self::input();
		$product = wc_get_product( isset( $input['product_id'] ) ? absint( $input['product_id'] ) : 0 );

		if ( $product && $product->is_type( 'variation' ) ) {
			$input['attributes'] = wc_get_product_variation_attributes( $product->get_id() );
			$product             = wc_get_product( $product->get_parent_id() );
		}

		if ( ! $product || ! Frontend::can_show_for( $product ) ) {
			wp_send_json(
				array(
					'ok'      => false,
					'message' => __( 'Sorry, this product cannot be ordered right now.', 'one-click-order' ),
				)
			);
		}

		$html = Form_Renderer::render(
			$product,
			array(
				'mode'       => 'popup',
				'qty'        => isset( $input['qty'] ) ? absint( $input['qty'] ) : 1,
				'attributes' => isset( $input['attributes'] ) && is_array( $input['attributes'] ) ? array_map( 'wc_clean', $input['attributes'] ) : array(),
				'group'      => isset( $input['group'] ) && is_array( $input['group'] ) ? array_map( 'absint', $input['group'] ) : array(),
				'action'     => add_query_arg( Frontend::QUERY_ARG, '1', get_permalink( $product->get_id() ) ),
			)
		);

		wp_send_json(
			array(
				'ok'   => true,
				'html' => $html,
			)
		);
	}

	/**
	 * A fresh nonce and form token (for forms printed in cached pages).
	 */
	public static function session() {
		wp_send_json(
			array(
				'ok'    => true,
				'nonce' => wp_create_nonce( 'oneclickorder-place' ),
				'token' => Spam_Guard::make_token(),
			)
		);
	}

	/**
	 * Live totals. Read-only, so no nonce.
	 */
	public static function quote() {
		$quote   = Order_Builder::quote( self::input() );
		$form_id = isset( $_POST['form_id'] ) ? sanitize_html_class( wp_unslash( $_POST['form_id'] ) ) : 'oco-form'; // phpcs:ignore WordPress.Security.NonceVerification.Missing

		$quote['html'] = array(
			'shipping' => isset( $quote['shipping'] ) ? Form_Renderer::shipping_html( $quote, $form_id ) : '',
			'totals'   => isset( $quote['total'] ) ? Form_Renderer::totals_html( $quote ) : '',
			'submit'   => Form_Renderer::submit_label( $quote, Settings::text( 'submit_text' ) ),
		);
		wp_send_json( $quote );
	}

	/**
	 * Places the order.
	 */
	public static function place() {
		$input = self::input();
		$nonce = isset( $_POST['_ocononce'] ) ? sanitize_text_field( wp_unslash( $_POST['_ocononce'] ) ) : '';

		if ( ! wp_verify_nonce( $nonce, 'oneclickorder-place' ) ) {
			wp_send_json(
				array(
					'ok'     => false,
					'errors' => array( 'refresh' => __( 'This form has expired. Please try again.', 'one-click-order' ) ),
				)
			);
		}

		wp_send_json( self::process( $input ) );
	}

	/**
	 * Shared by the AJAX and no-JavaScript paths: checks, places, remembers.
	 *
	 * @param array $input Unslashed `oco` input.
	 * @return array Result.
	 */
	public static function process( array $input ) {
		$previous = Spam_Guard::previous_result( $input );
		if ( $previous ) {
			return $previous;
		}

		$check = Spam_Guard::check( $input );
		if ( is_wp_error( $check ) ) {
			return array(
				'ok'      => false,
				'errors'  => array( $check->get_error_code() => $check->get_error_message() ),
				'message' => $check->get_error_message(),
			);
		}

		$result = Order_Builder::place( $input );
		if ( ! empty( $result['ok'] ) ) {
			Spam_Guard::remember( $input, $result );
		}
		return $result;
	}
}
