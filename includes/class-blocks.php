<?php
/**
 * Editor blocks: "Buy Now Button" and "Quick Order Form".
 *
 * @package OneClickOrder
 */

namespace OneClickOrder;

defined( 'ABSPATH' ) || exit;

/**
 * Blocks.
 */
class Blocks {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
	}

	/**
	 * Registers both blocks.
	 */
	public static function register() {
		// The shop styles, so the editor preview looks like the real page.
		Frontend::register_assets();

		// One script for both blocks, so it loads once.
		$asset = require ONECLICKORDER_DIR . 'blocks/editor.asset.php';
		wp_register_script( 'oneclickorder-blocks', ONECLICKORDER_URL . 'blocks/editor.js', $asset['dependencies'], ONECLICKORDER_VERSION, array( 'in_footer' => true ) );
		wp_set_script_translations( 'oneclickorder-blocks', 'one-click-order', ONECLICKORDER_DIR . 'languages' );

		register_block_type(
			ONECLICKORDER_DIR . 'blocks/buy-button',
			array( 'render_callback' => array( __CLASS__, 'render_button' ) )
		);
		register_block_type(
			ONECLICKORDER_DIR . 'blocks/order-form',
			array( 'render_callback' => array( __CLASS__, 'render_form' ) )
		);
	}

	/**
	 * Front end of the button block.
	 *
	 * @param array $attributes Block attributes.
	 * @return string
	 */
	public static function render_button( $attributes ) {
		return Shortcodes::button(
			array(
				'product' => isset( $attributes['productId'] ) ? absint( $attributes['productId'] ) : 0,
				'text'    => isset( $attributes['text'] ) ? (string) $attributes['text'] : '',
			)
		);
	}

	/**
	 * Front end of the form block.
	 *
	 * @param array $attributes Block attributes.
	 * @return string
	 */
	public static function render_form( $attributes ) {
		return Shortcodes::form( array( 'product' => isset( $attributes['productId'] ) ? absint( $attributes['productId'] ) : 0 ) );
	}
}
