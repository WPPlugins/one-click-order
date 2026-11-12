<?php
/**
 * Plugin Name:          One Click Order
 * Plugin URI:           https://oneclickorderpro.com/one-click-order/
 * Description:          A Buy Now button that skips the cart. Shoppers fill one short form and a real WooCommerce order is created. Made for cash on delivery.
 * Version:              2.0.2
 * Requires at least:    6.5
 * Requires PHP:         7.4
 * Requires Plugins:     woocommerce
 * Author:               Plugin Nest
 * Author URI:           https://oneclickorderpro.com/
 * License:              GPL-2.0-or-later
 * License URI:          https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:          one-click-order
 * Domain Path:          /languages
 * WC requires at least: 8.5
 * WC tested up to:      11.2
 *
 * @package OneClickOrder
 */

defined( 'ABSPATH' ) || exit;

define( 'ONECLICKORDER_VERSION', '2.0.2' );
define( 'ONECLICKORDER_FILE', __FILE__ );
define( 'ONECLICKORDER_DIR', plugin_dir_path( __FILE__ ) );
define( 'ONECLICKORDER_URL', plugin_dir_url( __FILE__ ) );

require_once ONECLICKORDER_DIR . 'includes/class-plugin.php';

// Tell WooCommerce we work with its order tables (HPOS) and with the block cart and checkout.
add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', ONECLICKORDER_FILE, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', ONECLICKORDER_FILE, true );
		}
	}
);

register_activation_hook( __FILE__, array( 'OneClickOrder\Plugin', 'activate' ) );

add_action( 'plugins_loaded', array( 'OneClickOrder\Plugin', 'instance' ) );
