<?php
/**
 * Boots the plugin.
 *
 * @package OneClickOrder
 */

namespace OneClickOrder;

defined( 'ABSPATH' ) || exit;

/**
 * Main plugin class. Loads every part once WooCommerce is ready.
 */
final class Plugin {

	/**
	 * Single instance.
	 *
	 * @var Plugin|null
	 */
	private static $instance = null;

	/**
	 * Returns the single instance, creating it on first call.
	 *
	 * @return Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Sets up hooks.
	 */
	private function __construct() {
		if ( ! class_exists( 'WooCommerce' ) || ! function_exists( 'WC' ) ) {
			add_action( 'admin_notices', array( $this, 'missing_woocommerce_notice' ) );
			return;
		}

		$this->includes();

		add_action( 'init', array( Migration::class, 'maybe_run' ), 1 );

		Frontend::init();
		Ajax::init();
		Checkout_Form_Handler::init();
		Thankyou::init();
		Shortcodes::init();
		Product_Settings::init();
		Blocks::init();

		if ( is_admin() ) {
			Admin::init();
		}

		/**
		 * Fires after One Click Order has loaded. Add-ons hook in here.
		 */
		do_action( 'oneclickorder_loaded' );
	}

	/**
	 * Loads class files.
	 */
	private function includes() {
		$files = array(
			'class-settings.php',
			'class-fields.php',
			'class-migration.php',
			'class-cart-sandbox.php',
			'class-order-request.php',
			'class-order-builder.php',
			'class-spam-guard.php',
			'class-form-renderer.php',
			'class-frontend.php',
			'class-ajax.php',
			'class-checkout-form-handler.php',
			'class-thankyou.php',
			'class-shortcodes.php',
			'class-product-settings.php',
			'class-blocks.php',
			'class-admin.php',
			'class-more-plugins.php',
		);
		foreach ( $files as $file ) {
			require_once ONECLICKORDER_DIR . 'includes/' . $file;
		}
	}

	/**
	 * Runs on plugin activation.
	 */
	public static function activate() {
		// Runs before the plugin has loaded its classes.
		require_once ONECLICKORDER_DIR . 'includes/class-settings.php';
		require_once ONECLICKORDER_DIR . 'includes/class-migration.php';

		if ( false === get_option( Settings::OPTION, false ) && false === get_option( 'oneclickorder_settings', false ) ) {
			// Fresh install: remember the version so no migration runs.
			update_option( 'oneclickorder_db_version', Migration::DB_VERSION, false );
		}
	}

	/**
	 * Shown when WooCommerce is missing.
	 */
	public function missing_woocommerce_notice() {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		echo '<div class="notice notice-error"><p>';
		echo esc_html__( 'One Click Order needs WooCommerce. Please install and activate WooCommerce.', 'one-click-order' );
		echo '</p></div>';
	}

	/**
	 * Whether the Pro add-on is active and licensed.
	 *
	 * @return bool
	 */
	public static function is_pro() {
		/**
		 * Filters whether Pro features are available.
		 *
		 * @param bool $is_pro Default false.
		 */
		return (bool) apply_filters( 'oneclickorder_is_pro', false );
	}

	/**
	 * Whether the Pro add-on is installed and active (licensed or not).
	 *
	 * @return bool
	 */
	public static function pro_installed() {
		return defined( 'ONECLICKORDER_PRO_VERSION' );
	}

	/**
	 * Link to the Pro page.
	 *
	 * @param string $source Where the link is shown, for stats.
	 * @return string
	 */
	public static function pro_url( $source = 'plugin' ) {
		return add_query_arg(
			array(
				'utm_source'   => 'plugin',
				'utm_medium'   => sanitize_key( $source ),
				'utm_campaign' => 'free',
			),
			'https://oneclickorderpro.com/one-click-order/#compare'
		);
	}
}
