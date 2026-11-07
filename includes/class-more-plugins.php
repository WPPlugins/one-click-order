<?php
/**
 * "More plugins" tab: our other free plugins, installed with WordPress's own installer.
 *
 * The list is built in: no requests to outside servers. When another Plugin Nest plugin goes
 * live on WordPress.org, add it here and in the same file of every other live plugin.
 *
 * @package OneClickOrder
 */

namespace OneClickOrder;

defined( 'ABSPATH' ) || exit;

/**
 * Lists our other plugins with Install / Activate / Active buttons.
 */
final class More_Plugins {

	/**
	 * This plugin's WordPress.org slug (never listed on its own page).
	 */
	const SELF = 'one-click-order';

	/**
	 * Our free plugins on WordPress.org, newest first.
	 *
	 * @return array<string, array{name: string, what: string, line: string, settings: string}> Slug => details.
	 */
	public static function plugins() {
		return array(
			'cartpin'         => array(
				'name'     => 'CartPin',
				'what'     => __( 'Sticky add to cart bar', 'one-click-order' ),
				'line'     => __( 'Keeps the Add to cart button on screen while shoppers scroll down a product page.', 'one-click-order' ),
				'settings' => 'admin.php?page=cartpin',
			),
			'one-click-order' => array(
				'name'     => 'One Click Order',
				'what'     => __( 'Buy Now button and quick order form', 'one-click-order' ),
				'line'     => __( 'Shoppers skip the cart and checkout: one short form, and you get a normal WooCommerce order. Made for cash on delivery.', 'one-click-order' ),
				'settings' => 'admin.php?page=one-click-order',
			),
		);
	}

	/**
	 * Plugin file of an installed plugin ("folder/file.php"), or '' when it is not installed.
	 *
	 * @param string $slug WordPress.org slug.
	 * @return string
	 */
	public static function installed_file( $slug ) {
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		foreach ( get_plugins() as $file => $data ) {
			// Folder name first; the text domain also finds a copy installed under another folder name.
			if ( 0 === strpos( $file, $slug . '/' ) || ( isset( $data['TextDomain'] ) && $slug === $data['TextDomain'] ) ) {
				return $file;
			}
		}
		return '';
	}

	/**
	 * Prints the tab.
	 */
	public static function render() {
		$plugins = self::plugins();
		unset( $plugins[ self::SELF ] );
		?>
		<div class="oco-card oco-more">
			<h2 class="oco-card__title"><?php esc_html_e( 'More plugins from Plugin Nest', 'one-click-order' ); ?></h2>
			<p class="oco-card__text"><?php esc_html_e( 'From the makers of One Click Order. Free on WordPress.org, and each one adds one useful thing to your shop.', 'one-click-order' ); ?></p>
			<ul class="oco-more__list">
				<?php foreach ( $plugins as $slug => $plugin ) : ?>
					<li class="oco-more__item" data-oco-more="<?php echo esc_attr( $slug ); ?>">
						<img class="oco-more__icon" src="<?php echo esc_url( ONECLICKORDER_URL . 'assets/img/more/' . $slug . '.png' ); ?>" width="64" height="64" alt="">
						<div class="oco-more__body">
							<h3 class="oco-more__name"><?php echo esc_html( $plugin['name'] ); ?></h3>
							<p class="oco-more__what"><?php echo esc_html( $plugin['what'] ); ?></p>
							<p class="oco-more__line"><?php echo esc_html( $plugin['line'] ); ?></p>
							<div class="oco-more__actions"><?php self::actions( $slug, $plugin ); ?></div>
						</div>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
		<?php
	}

	/**
	 * Buttons for one plugin: Install now / Activate / Active.
	 *
	 * @param string $slug   WordPress.org slug.
	 * @param array  $plugin Details.
	 */
	private static function actions( $slug, array $plugin ) {
		$file = self::installed_file( $slug );

		if ( $file && is_plugin_active( $file ) ) {
			echo '<span class="oco-more__state">' . esc_html__( 'Active', 'one-click-order' ) . '</span>';
			echo '<a class="button" href="' . esc_url( admin_url( $plugin['settings'] ) ) . '">' . esc_html__( 'Open settings', 'one-click-order' ) . '</a>';
			return;
		}

		if ( $file ) {
			if ( current_user_can( 'activate_plugin', $file ) ) {
				$url = wp_nonce_url(
					add_query_arg(
						array(
							'action' => 'activate',
							'plugin' => rawurlencode( $file ),
						),
						admin_url( 'plugins.php' )
					),
					'activate-plugin_' . $file
				);
				/* translators: %s: plugin name. */
				echo '<a class="button button-primary" href="' . esc_url( $url ) . '" aria-label="' . esc_attr( sprintf( __( 'Activate %s', 'one-click-order' ), $plugin['name'] ) ) . '">' . esc_html__( 'Activate', 'one-click-order' ) . '</a>';
			} else {
				echo '<span class="oco-more__state oco-more__state--off">' . esc_html__( 'Installed', 'one-click-order' ) . '</span>';
			}
			return;
		}

		if ( current_user_can( 'install_plugins' ) ) {
			$base    = is_multisite() ? 'network_admin_url' : 'admin_url';
			$install = wp_nonce_url(
				add_query_arg(
					array(
						'action' => 'install-plugin',
						'plugin' => $slug,
					),
					$base( 'update.php' )
				),
				'install-plugin_' . $slug
			);
			$details = add_query_arg(
				array(
					'tab'       => 'plugin-information',
					'plugin'    => $slug,
					'TB_iframe' => 'true',
					'width'     => 772,
					'height'    => 600,
				),
				$base( 'plugin-install.php' )
			);
			/* translators: %s: plugin name. */
			echo '<a class="button button-primary" href="' . esc_url( $install ) . '" aria-label="' . esc_attr( sprintf( __( 'Install %s now', 'one-click-order' ), $plugin['name'] ) ) . '">' . esc_html__( 'Install now', 'one-click-order' ) . '</a>';
			/* translators: %s: plugin name. */
			echo '<a class="thickbox open-plugin-details-modal oco-more__details" href="' . esc_url( $details ) . '" aria-label="' . esc_attr( sprintf( __( 'More details about %s', 'one-click-order' ), $plugin['name'] ) ) . '">' . esc_html__( 'More details', 'one-click-order' ) . '</a>';
			return;
		}

		echo '<a class="button" href="' . esc_url( 'https://wordpress.org/plugins/' . $slug . '/' ) . '" target="_blank" rel="noopener">' . esc_html__( 'See it on WordPress.org', 'one-click-order' ) . '</a>';
	}
}
