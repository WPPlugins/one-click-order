<?php
/**
 * Admin settings screen.
 *
 * @package OneClickOrder
 */

namespace OneClickOrder;

defined( 'ABSPATH' ) || exit;

/**
 * Menu, settings page and saving.
 */
class Admin {

	/**
	 * Menu slug of the settings page.
	 */
	const SLUG = 'one-click-order';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_post_oneclickorder_save', array( __CLASS__, 'save' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( ONECLICKORDER_FILE ), array( __CLASS__, 'action_links' ) );
	}

	/**
	 * Capability needed to change settings.
	 *
	 * @return string
	 */
	public static function capability() {
		return apply_filters( 'oneclickorder_admin_capability', 'manage_woocommerce' );
	}

	/**
	 * Adds the menu.
	 */
	public static function menu() {
		add_menu_page(
			__( 'One Click Order', 'one-click-order' ),
			__( 'One Click Order', 'one-click-order' ),
			self::capability(),
			self::SLUG,
			array( __CLASS__, 'render' ),
			'dashicons-cart',
			56
		);
		add_submenu_page(
			self::SLUG,
			__( 'One Click Order settings', 'one-click-order' ),
			__( 'Settings', 'one-click-order' ),
			self::capability(),
			self::SLUG,
			array( __CLASS__, 'render' ),
			50
		);
	}

	/**
	 * Settings and Get Pro links on the Plugins screen.
	 *
	 * @param string[] $links Links.
	 * @return string[]
	 */
	public static function action_links( $links ) {
		$own = array( '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Settings', 'one-click-order' ) . '</a>' );
		if ( ! Plugin::pro_installed() ) {
			$own[] = '<a href="' . esc_url( Plugin::pro_url( 'plugins-list' ) ) . '" target="_blank" rel="noopener" style="font-weight:600">' . esc_html__( 'Get Pro', 'one-click-order' ) . '</a>';
		}
		return array_merge( $own, $links );
	}

	/**
	 * Settings page URL.
	 *
	 * @param string $tab Tab ID.
	 * @return string
	 */
	public static function url( $tab = '' ) {
		$url = admin_url( 'admin.php?page=' . self::SLUG );
		return $tab ? $url . '#' . $tab : $url;
	}

	/**
	 * Whether the current screen is one of ours.
	 *
	 * @return bool
	 */
	public static function is_our_screen() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		return $screen && ( false !== strpos( $screen->id, self::SLUG ) );
	}

	/**
	 * Loads admin files on our screens only.
	 */
	public static function assets() {
		if ( ! self::is_our_screen() ) {
			return;
		}
		wp_enqueue_style( 'oneclickorder', ONECLICKORDER_URL . 'assets/css/frontend.css', array(), ONECLICKORDER_VERSION );
		wp_enqueue_style( 'oneclickorder-admin', ONECLICKORDER_URL . 'assets/css/admin.css', array( 'oneclickorder' ), ONECLICKORDER_VERSION );
		add_thickbox(); // "More details" on the More plugins tab opens WordPress's own plugin window.
		if ( isset( $_GET['page'] ) && self::SLUG === $_GET['page'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only picks which files load.
			wp_enqueue_script( 'oneclickorder-admin-preview', ONECLICKORDER_URL . 'assets/js/admin-preview.js', array(), ONECLICKORDER_VERSION, array( 'in_footer' => true ) );
			wp_add_inline_script( 'oneclickorder-admin-preview', 'window.oneclickorderPreview = ' . wp_json_encode( self::preview_data() ) . ';', 'before' );
		}
		wp_enqueue_script( 'oneclickorder-admin', ONECLICKORDER_URL . 'assets/js/admin.js', array(), ONECLICKORDER_VERSION, array( 'in_footer' => true ) );
		wp_add_inline_script(
			'oneclickorder-admin',
			'window.oneclickorderAdmin = ' . wp_json_encode( array( 'unsaved' => __( 'You have unsaved changes.', 'one-click-order' ) ) ) . ';',
			'before'
		);
	}

	/**
	 * Tabs on the settings page.
	 *
	 * @return array<string, string> ID => label.
	 */
	public static function tabs() {
		$tabs = array(
			'button'     => __( 'Button', 'one-click-order' ),
			'form'       => __( 'Form', 'one-click-order' ),
			'payment'    => __( 'Payment', 'one-click-order' ),
			'after'      => __( 'After order', 'one-click-order' ),
			'protection' => __( 'Protection', 'one-click-order' ),
			'help'       => __( 'Help', 'one-click-order' ),
		);
		if ( ! Plugin::pro_installed() ) {
			$tabs['pro'] = __( 'Pro', 'one-click-order' );
		}

		/**
		 * Filters the settings tabs. Add-ons add their own.
		 *
		 * @param array $tabs ID => label.
		 */
		$tabs = apply_filters( 'oneclickorder_admin_tabs', $tabs );

		// Always last: our other free plugins.
		$tabs['more'] = __( 'More plugins', 'one-click-order' );
		return $tabs;
	}

	/**
	 * Saves the settings form.
	 */
	public static function save() {
		if ( ! current_user_can( self::capability() ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to change these settings.', 'one-click-order' ), 403 );
		}
		check_admin_referer( 'oneclickorder_save' );

		// Every setting is text, a number or a choice: clean it here (keeping line breaks), Settings::sanitize() checks each one again.
		$input = isset( $_POST['oneclickorder'] ) && is_array( $_POST['oneclickorder'] ) ? map_deep( wp_unslash( $_POST['oneclickorder'] ), 'sanitize_textarea_field' ) : array();
		Settings::save( $input );

		/**
		 * Runs after settings are saved.
		 */
		do_action( 'oneclickorder_settings_saved' );

		$tab = isset( $_POST['oneclickorder_tab'] ) ? sanitize_key( wp_unslash( $_POST['oneclickorder_tab'] ) ) : '';
		wp_safe_redirect( add_query_arg( 'updated', '1', admin_url( 'admin.php?page=' . self::SLUG ) ) . ( $tab ? '#' . $tab : '' ) );
		exit;
	}

	/**
	 * A product to preview the form on.
	 *
	 * @return string URL, or '' when the shop has no suitable product.
	 */
	private static function preview_url() {
		$product = self::preview_product();
		return $product ? get_permalink( $product->get_id() ) . '#oco-open' : '';
	}

	/**
	 * A product to show in previews.
	 *
	 * @return \WC_Product|null
	 */
	private static function preview_product() {
		static $found = false;
		if ( false !== $found ) {
			return $found;
		}
		$found = null;
		$ids   = wc_get_products(
			array(
				'status'       => 'publish',
				'limit'        => 10,
				'type'         => array( 'simple', 'variable' ),
				'stock_status' => 'instock',
				'return'       => 'ids',
			)
		);
		foreach ( $ids as $id ) {
			$product = wc_get_product( $id );
			if ( $product && Frontend::can_show_for( $product ) && $product->get_image_id() ) {
				$found = $product;
				break;
			}
			if ( ! $found && $product && Frontend::can_show_for( $product ) ) {
				$found = $product;
			}
		}
		return $found;
	}

	/**
	 * Renders the settings page.
	 */
	public static function render() {
		if ( ! current_user_can( self::capability() ) ) {
			return;
		}
		$s       = Settings::get();
		$tabs    = self::tabs();
		$preview = self::preview_url();
		?>
		<div class="wrap oco-admin">
			<h1 class="screen-reader-text"><?php esc_html_e( 'One Click Order settings', 'one-click-order' ); ?></h1>

			<header class="oco-admin__header">
				<div class="oco-admin__brand">
					<span class="oco-admin__logo" aria-hidden="true"></span>
					<div>
						<div class="oco-admin__title"><?php esc_html_e( 'One Click Order', 'one-click-order' ); ?></div>
						<div class="oco-admin__version">
							<?php
							/* translators: %s: version number. */
							echo esc_html( sprintf( __( 'Version %s', 'one-click-order' ), ONECLICKORDER_VERSION ) );
							if ( Plugin::is_pro() ) {
								echo ' · <span class="oco-admin__pro-badge">' . esc_html__( 'Pro', 'one-click-order' ) . '</span>';
							}
							?>
						</div>
					</div>
				</div>
				<div class="oco-admin__actions">
					<?php if ( $preview ) : ?>
						<a class="button" href="<?php echo esc_url( $preview ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Preview on a product', 'one-click-order' ); ?></a>
					<?php endif; ?>
					<?php if ( ! Plugin::pro_installed() ) : ?>
						<a class="button button-primary oco-admin__get-pro" href="<?php echo esc_url( Plugin::pro_url( 'settings-header' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Get Pro', 'one-click-order' ); ?></a>
					<?php endif; ?>
				</div>
			</header>

			<?php
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only.
			if ( isset( $_GET['updated'] ) ) :
				?>
				<div class="notice notice-success is-dismissible oco-admin__notice"><p><?php esc_html_e( 'Settings saved.', 'one-click-order' ); ?></p></div>
			<?php endif; ?>

			<?php
			/**
			 * Add-ons print notices here (license reminders…).
			 */
			do_action( 'oneclickorder_admin_notices' );
			?>

			<nav class="oco-tabs" role="tablist" aria-label="<?php esc_attr_e( 'Settings sections', 'one-click-order' ); ?>">
				<?php foreach ( $tabs as $id => $label ) : ?>
					<a href="#<?php echo esc_attr( $id ); ?>" class="oco-tabs__tab<?php echo 'pro' === $id ? ' oco-tabs__tab--pro' : ''; ?>" role="tab" id="oco-tab-<?php echo esc_attr( $id ); ?>" aria-controls="oco-panel-<?php echo esc_attr( $id ); ?>" data-oco-tab="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</nav>

			<div class="oco-admin__layout">
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="oco-admin__form" data-oco-settings>
				<?php // Pressing Enter in a field uses the first submit button in the form, so the first one must be Save. ?>
				<button type="submit" name="submit" value="save" class="oco-admin__enter-save" tabindex="-1" aria-hidden="true"></button>
				<input type="hidden" name="action" value="oneclickorder_save">
				<input type="hidden" name="oneclickorder_tab" value="" data-oco-current-tab>
				<?php wp_nonce_field( 'oneclickorder_save' ); ?>

				<?php foreach ( $tabs as $id => $label ) : ?>
					<section class="oco-panel" id="oco-panel-<?php echo esc_attr( $id ); ?>" role="tabpanel" aria-labelledby="oco-tab-<?php echo esc_attr( $id ); ?>" data-oco-panel="<?php echo esc_attr( $id ); ?>">
						<?php
						$method = 'tab_' . $id;
						if ( method_exists( __CLASS__, $method ) ) {
							self::$method( $s );
						}

						/**
						 * Prints the content of a tab (add-on tabs) or extra cards at the end of a tab.
						 *
						 * @param array $s Settings.
						 */
						do_action( 'oneclickorder_admin_tab_' . $id, $s );
						?>
					</section>
				<?php endforeach; ?>

				<div class="oco-savebar" data-oco-savebar>
					<?php submit_button( __( 'Save changes', 'one-click-order' ), 'primary large', 'submit', false ); ?>
				</div>
			</form>

			<aside class="oco-preview" data-oco-preview aria-label="<?php esc_attr_e( 'Live preview', 'one-click-order' ); ?>">
				<div class="oco-preview__bar">
					<span class="oco-preview__title"><?php esc_html_e( 'Live preview', 'one-click-order' ); ?></span>
					<div class="oco-preview__switch" role="tablist">
						<button type="button" data-oco-preview-mode="page"><?php esc_html_e( 'Button', 'one-click-order' ); ?></button>
						<button type="button" data-oco-preview-mode="form"><?php esc_html_e( 'Form', 'one-click-order' ); ?></button>
						<button type="button" data-oco-preview-mode="thanks"><?php esc_html_e( 'Thank you', 'one-click-order' ); ?></button>
					</div>
				</div>
				<div class="oco-preview__phone">
					<div class="oco-preview__screen oco-scope" data-oco-preview-screen></div>
				</div>
				<p class="oco-preview__hint"><?php esc_html_e( 'Updates as you type. Save to put it live.', 'one-click-order' ); ?></p>
			</aside>
			</div>
		</div>
		<?php
	}

	/**
	 * Data for the live preview script.
	 *
	 * @return array
	 */
	private static function preview_data() {
		$fields = array();
		foreach ( Fields::definitions() as $key => $def ) {
			$fields[ $key ] = array(
				'label' => $def['label'],
				'type'  => $def['type'],
				'group' => $def['group'],
				'width' => $def['width'],
			);
		}
		$product = self::preview_product();
		$price   = $product ? (float) wc_get_price_to_display( $product ) : 25.0;
		$plain   = static function ( $amount ) {
			return html_entity_decode( wp_strip_all_tags( wc_price( $amount ) ), ENT_QUOTES, 'UTF-8' );
		};
		$image   = $product && $product->get_image_id() ? wp_get_attachment_image_url( $product->get_image_id(), 'woocommerce_single' ) : '';
		return array(
			'productName'  => $product ? wp_strip_all_tags( $product->get_name() ) : '',
			'productImage' => $image ? $image : '',
			'fields'       => $fields,
			'multiCountry' => count( Fields::allowed_countries() ) > 1,
			'countryName'  => html_entity_decode( (string) ( WC()->countries->get_countries()[ WC()->countries->get_base_country() ] ?? WC()->countries->get_base_country() ), ENT_QUOTES, 'UTF-8' ),
			'texts'        => Settings::default_texts(),
			'price'        => $plain( $price ),
			'shipping'     => $plain( 5 ),
			'total'        => $plain( $price + 5 ),
			'image'        => $image ? $image : wc_placeholder_img_src( 'woocommerce_thumbnail' ),
			'i18n'         => array(
				'product'   => __( 'Your product', 'one-click-order' ),
				'addToCart' => __( 'Add to cart', 'one-click-order' ),
				'quantity'  => __( 'Quantity', 'one-click-order' ),
				'optional'  => __( '(optional)', 'one-click-order' ),
				'payment'   => __( 'Payment', 'one-click-order' ),
				'subtotal'  => __( 'Subtotal', 'one-click-order' ),
				'shippingL' => __( 'Shipping', 'one-click-order' ),
				'totalL'    => __( 'Total', 'one-click-order' ),
				'secure'    => __( 'Secure order', 'one-click-order' ),
				'online'    => __( 'Online payment', 'one-click-order' ),
				'received'  => __( 'Order received', 'one-click-order' ),
				'whatsapp'  => __( 'Chat with us on WhatsApp', 'one-click-order' ),
				'orderNo'   => __( 'Order number:', 'one-click-order' ),
				'details'   => __( 'Order details', 'one-click-order' ),
				'coupon'    => __( 'Coupon code', 'one-click-order' ),
			),
		);
	}

	// Tabs.

	/**
	 * Button tab.
	 *
	 * @param array $s Settings.
	 */
	private static function tab_button( array $s ) {
		self::card_start( __( 'Buy Now button', 'one-click-order' ), __( 'The button shoppers tap to order without the cart.', 'one-click-order' ) );
		self::toggle( 'button_enabled', __( 'Show on product pages', 'one-click-order' ), $s['button_enabled'], __( 'Shown on products that can be bought: simple, variable and grouped products that are in stock.', 'one-click-order' ) );
		self::text( 'button_text', __( 'Button text', 'one-click-order' ), $s['button_text'], Settings::default_texts()['button_text'] );
		self::toggle( 'button_note_show', __( 'Small note under the button', 'one-click-order' ), $s['button_note_show'], __( 'A short line that builds trust, with a green tick.', 'one-click-order' ) );
		self::text( 'button_note', __( 'Note text', 'one-click-order' ), $s['button_note'], Settings::default_texts()['button_note'] );
		self::choices(
			'display_mode',
			__( 'Open the order form', 'one-click-order' ),
			$s['display_mode'],
			array(
				'popup'  => array( __( 'In a popup', 'one-click-order' ), __( 'Recommended. The form opens over the product page.', 'one-click-order' ) ),
				'inline' => array( __( 'On the product page', 'one-click-order' ), __( 'The form is always shown under the product, without a button.', 'one-click-order' ) ),
			)
		);
		self::select(
			'button_position',
			__( 'Button position', 'one-click-order' ),
			$s['button_position'],
			array(
				'after_add_to_cart'  => __( 'Under the "Add to cart" button', 'one-click-order' ),
				'before_add_to_cart' => __( 'Above the "Add to cart" button', 'one-click-order' ),
				'after_summary'      => __( 'At the end of the product summary', 'one-click-order' ),
			),
			'',
			array( 'data-oco-show-when' => 'display_mode=popup' )
		);
		self::card_end();
	}

	/**
	 * Form tab.
	 *
	 * @param array $s Settings.
	 */
	private static function tab_form( array $s ) {
		self::card_start( __( 'Customer details', 'one-click-order' ), __( 'Ask only for what you need. Short forms get more orders.', 'one-click-order' ) );
		self::text( 'form_title', __( 'Heading', 'one-click-order' ), $s['form_title'], Settings::default_texts()['form_title'] );
		self::choices(
			'name_layout',
			__( 'Name', 'one-click-order' ),
			$s['name_layout'],
			array(
				'full'  => array( __( 'One field', 'one-click-order' ), __( 'Full name', 'one-click-order' ) ),
				'split' => array( __( 'Two fields', 'one-click-order' ), __( 'First name and last name', 'one-click-order' ) ),
			)
		);
		self::choices(
			'address_layout',
			__( 'Address', 'one-click-order' ),
			$s['address_layout'],
			array(
				'full'  => array( __( 'One box', 'one-click-order' ), __( 'Full address', 'one-click-order' ) ),
				'split' => array( __( 'Two fields', 'one-click-order' ), __( 'Street and apartment', 'one-click-order' ) ),
			)
		);
		self::fields_table( $s );
		self::card_end();

		self::card_start( __( 'Bottom of the form', 'one-click-order' ) );
		self::textarea( 'form_note', __( 'Note to customers', 'one-click-order' ), $s['form_note'], __( 'Optional. Shown above the total, e.g. "We call every customer to confirm the order."', 'one-click-order' ) );
		self::text( 'submit_text', __( 'Order button text', 'one-click-order' ), $s['submit_text'], Settings::default_texts()['submit_text'], __( 'The order total is added after it, e.g. "Place order · $25.00".', 'one-click-order' ) );
		self::card_end();
	}

	/**
	 * The field list.
	 *
	 * @param array $s Settings.
	 */
	private static function fields_table( array $s ) {
		$definitions = Fields::definitions();
		$multi       = count( Fields::allowed_countries() ) > 1;
		?>
		<div class="oco-row oco-row--stack">
			<div class="oco-row__label"><?php esc_html_e( 'Fields', 'one-click-order' ); ?></div>
			<div class="oco-row__control">
				<table class="oco-fields-table">
					<thead>
						<tr>
							<th scope="col"><?php esc_html_e( 'Field', 'one-click-order' ); ?></th>
							<th scope="col" class="oco-fields-table__check"><?php esc_html_e( 'Show', 'one-click-order' ); ?></th>
							<th scope="col" class="oco-fields-table__check"><?php esc_html_e( 'Required', 'one-click-order' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Label', 'one-click-order' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php
						foreach ( $definitions as $key => $def ) :
							$conf  = $s['fields'][ $key ];
							$group = $def['group'];
							$attrs = array();
							if ( 'name_full' === $group ) {
								$attrs['data-oco-show-when'] = 'name_layout=full';
							} elseif ( 'name_split' === $group ) {
								$attrs['data-oco-show-when'] = 'name_layout=split';
							} elseif ( 'address_full' === $group ) {
								$attrs['data-oco-show-when'] = 'address_layout=full';
							} elseif ( 'address_split' === $group ) {
								$attrs['data-oco-show-when'] = 'address_layout=split';
							}
							$base = 'oneclickorder[fields][' . $key . ']';
							?>
							<tr<?php self::print_attrs( $attrs ); ?>>
								<th scope="row">
									<?php echo esc_html( $def['label'] ); ?>
									<?php if ( 'country' === $key && ! $multi ) : ?>
										<span class="oco-muted"><?php esc_html_e( '(hidden: you sell to one country)', 'one-click-order' ); ?></span>
									<?php endif; ?>
								</th>
								<td class="oco-fields-table__check">
									<input type="checkbox" name="<?php echo esc_attr( $base . '[enabled]' ); ?>" value="1" <?php checked( $conf['enabled'] ); ?> data-oco-field-show aria-label="<?php echo esc_attr( sprintf( /* translators: %s: field name */ __( 'Show %s', 'one-click-order' ), $def['label'] ) ); ?>">
								</td>
								<td class="oco-fields-table__check">
									<input type="checkbox" name="<?php echo esc_attr( $base . '[required]' ); ?>" value="1" <?php checked( $conf['required'] ); ?> data-oco-field-required aria-label="<?php echo esc_attr( sprintf( /* translators: %s: field name */ __( '%s is required', 'one-click-order' ), $def['label'] ) ); ?>">
								</td>
								<td>
									<input type="text" class="regular-text" name="<?php echo esc_attr( $base . '[label]' ); ?>" value="<?php echo esc_attr( $conf['label'] ); ?>" placeholder="<?php echo esc_attr( $def['label'] ); ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: field name */ __( 'Label for %s', 'one-click-order' ), $def['label'] ) ); ?>">
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>
		<?php
	}

	/**
	 * Payment tab.
	 *
	 * @param array $s Settings.
	 */
	private static function tab_payment( array $s ) {
		self::card_start( __( 'Cash on delivery', 'one-click-order' ), __( 'Customers pay when the order arrives.', 'one-click-order' ) );
		self::text( 'cod_title', __( 'Name', 'one-click-order' ), $s['cod_title'], Settings::default_texts()['cod_title'] );
		self::text( 'cod_description', __( 'Short description', 'one-click-order' ), $s['cod_description'], Settings::default_texts()['cod_description'] );
		self::card_end();

		self::card_start( __( 'New orders', 'one-click-order' ) );
		self::choices(
			'order_status',
			__( 'Status of new orders', 'one-click-order' ),
			$s['order_status'],
			array(
				'processing' => array( __( 'Processing', 'one-click-order' ), __( 'Stock is reduced and the customer gets the "order received" email.', 'one-click-order' ) ),
				'on-hold'    => array( __( 'On hold', 'one-click-order' ), __( 'For shops that confirm by phone first. Change it to Processing when confirmed.', 'one-click-order' ) ),
			)
		);
		self::card_end();
	}

	/**
	 * After order tab.
	 *
	 * @param array $s Settings.
	 */
	private static function tab_after( array $s ) {
		self::card_start( __( 'Thank-you page', 'one-click-order' ), __( 'Customers see WooCommerce\'s order page with these additions.', 'one-click-order' ) );
		self::textarea( 'thankyou_note', __( 'Thank-you message', 'one-click-order' ), $s['thankyou_note'], '', Settings::default_texts()['thankyou_note'] );
		self::text( 'whatsapp_number', __( 'WhatsApp number', 'one-click-order' ), $s['whatsapp_number'], '923001234567', __( 'Optional. With country code, numbers only. Shows a "Chat with us on WhatsApp" button.', 'one-click-order' ) );
		self::text( 'whatsapp_text', __( 'WhatsApp message', 'one-click-order' ), $s['whatsapp_text'], Settings::default_texts()['whatsapp_text'], __( 'You can use {order_number}, {total} and {name}.', 'one-click-order' ) );
		self::card_end();

		self::card_start( __( 'Emails', 'one-click-order' ) );
		echo '<p class="oco-card__text">' . esc_html__( 'WooCommerce sends the order emails to you and your customer, the same as for normal checkout orders.', 'one-click-order' ) . ' <a href="' . esc_url( admin_url( 'admin.php?page=wc-settings&tab=email' ) ) . '">' . esc_html__( 'Change email settings', 'one-click-order' ) . '</a></p>';
		self::card_end();
	}

	/**
	 * Protection tab.
	 *
	 * @param array $s Settings.
	 */
	private static function tab_protection( array $s ) {
		self::card_start( __( 'Spam and fake orders', 'one-click-order' ), __( 'A hidden trap field and a form check stop most bots. These are always on.', 'one-click-order' ) );
		self::number( 'rate_limit', __( 'Orders per visitor per hour', 'one-click-order' ), $s['rate_limit'], 0, 100, __( 'Most orders one visitor can place in an hour. 0 means no limit. Shop managers are never limited.', 'one-click-order' ) );
		self::card_end();
	}

	/**
	 * Help tab.
	 *
	 * @param array $s Settings.
	 */
	private static function tab_help( array $s ) {
		self::card_start( __( 'How it works', 'one-click-order' ) );
		?>
		<ol class="oco-steps">
			<li><?php esc_html_e( 'A Buy Now button appears on your product pages.', 'one-click-order' ); ?></li>
			<li><?php esc_html_e( 'The shopper taps it, fills the short form and taps "Place order".', 'one-click-order' ); ?></li>
			<li>
				<?php esc_html_e( 'A normal WooCommerce order is created with shipping and tax. Find it in WooCommerce → Orders.', 'one-click-order' ); ?>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=wc-orders' ) ); ?>"><?php esc_html_e( 'Open orders', 'one-click-order' ); ?></a>
			</li>
		</ol>
		<?php
		self::card_end();

		self::card_start( __( 'Shortcodes', 'one-click-order' ), __( 'Use these to add the button or form anywhere, for example on a landing page.', 'one-click-order' ) );
		?>
		<table class="oco-shortcodes">
			<tr>
				<td><code>[one_click_order product="123"]</code></td>
				<td><?php esc_html_e( 'A Buy Now button for product 123.', 'one-click-order' ); ?></td>
			</tr>
			<tr>
				<td><code>[one_click_order product="123" text="Order now"]</code></td>
				<td><?php esc_html_e( 'The same, with your own button text.', 'one-click-order' ); ?></td>
			</tr>
			<tr>
				<td><code>[one_click_order_form product="123"]</code></td>
				<td><?php esc_html_e( 'The full order form on the page.', 'one-click-order' ); ?></td>
			</tr>
		</table>
		<p class="oco-card__text oco-muted"><?php esc_html_e( 'Find a product\'s ID in Products → All Products: hover over the product name. On a product page you can leave product="…" out.', 'one-click-order' ); ?></p>
		<?php
		self::card_end();

		self::card_start( __( 'Need help?', 'one-click-order' ) );
		echo '<p class="oco-card__text">';
		printf(
			/* translators: %s: support email link. */
			esc_html__( 'Email us at %s and we will reply as soon as we can.', 'one-click-order' ),
			'<a href="mailto:pluginnest1@gmail.com">pluginnest1@gmail.com</a>'
		);
		echo '</p><p class="oco-card__text"><a href="https://wordpress.org/support/plugin/one-click-order/reviews/#new-post" target="_blank" rel="noopener">' . esc_html__( 'Like the plugin? Please leave a review.', 'one-click-order' ) . '</a></p>';
		self::card_end();

		More_Plugins::hire_box();

		self::card_start( __( 'When deleting the plugin', 'one-click-order' ) );
		self::toggle( 'delete_data', __( 'Remove settings', 'one-click-order' ), $s['delete_data'], __( 'Delete One Click Order settings when the plugin is deleted. Your orders always stay in WooCommerce.', 'one-click-order' ) );
		self::card_end();
	}

	/**
	 * More plugins tab.
	 *
	 * @param array $s Settings.
	 */
	private static function tab_more( array $s ) {
		unset( $s );
		More_Plugins::render();
	}

	/**
	 * Pro tab (shown while Pro is not installed).
	 *
	 * @param array $s Settings.
	 */
	private static function tab_pro( array $s ) {
		unset( $s );
		$features = array(
			array( __( 'Online and wallet payments', 'one-click-order' ), __( 'Card and PayPal through your WooCommerce payment methods, plus bank transfer, JazzCash, Easypaisa or any wallet with your account details.', 'one-click-order' ) ),
			array( __( 'Payment receipt upload', 'one-click-order' ), __( 'Customers attach a photo of their transfer receipt. You see it next to the order.', 'one-click-order' ) ),
			array( __( 'Orders screen', 'one-click-order' ), __( 'All One Click orders in one place: filter by status and date, search, confirm or cancel in one tap, call or WhatsApp the customer.', 'one-click-order' ) ),
			array( __( 'Export', 'one-click-order' ), __( 'Download orders as a CSV file or print them / save as PDF.', 'one-click-order' ) ),
			array( __( 'Sales dashboard', 'one-click-order' ), __( 'Orders, revenue, cancel rate, best products and how many button taps become orders.', 'one-click-order' ) ),
			array( __( 'Your colors and style', 'one-click-order' ), __( 'Button and form colors, corner style and a soft attention animation.', 'one-click-order' ) ),
			array( __( 'Sticky Buy Now button', 'one-click-order' ), __( 'Stays on screen while shoppers scroll, at the bottom or in a corner.', 'one-click-order' ) ),
			array( __( 'Buttons on shop pages', 'one-click-order' ), __( 'Order straight from the shop and category pages.', 'one-click-order' ) ),
			array( __( 'Fake order protection', 'one-click-order' ), __( 'Limit orders from the same phone number and block numbers, emails or IP addresses.', 'one-click-order' ) ),
			array( __( 'Coupon field', 'one-click-order' ), __( 'Let customers use your WooCommerce coupons in the form.', 'one-click-order' ) ),
		);
		?>
		<div class="oco-card oco-pro">
			<div class="oco-pro__intro">
				<h2 class="oco-card__title"><?php esc_html_e( 'One Click Order Pro', 'one-click-order' ); ?></h2>
				<p class="oco-card__text"><?php esc_html_e( 'Everything in the free plugin, plus tools to take payments and manage orders faster.', 'one-click-order' ); ?></p>
			</div>
			<ul class="oco-pro__list">
				<?php foreach ( $features as $feature ) : ?>
					<li>
						<span class="oco-pro__name"><?php echo esc_html( $feature[0] ); ?></span>
						<span class="oco-pro__desc"><?php echo esc_html( $feature[1] ); ?></span>
					</li>
				<?php endforeach; ?>
			</ul>
			<p><a class="button button-primary button-hero" href="<?php echo esc_url( Plugin::pro_url( 'settings-pro-tab' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Get One Click Order Pro', 'one-click-order' ); ?></a></p>
		</div>
		<?php
	}

	// Building blocks (public so add-ons can use them).

	/**
	 * Opens a card.
	 *
	 * @param string $title Title.
	 * @param string $text  Optional intro.
	 * @param array  $attrs Extra attributes.
	 */
	public static function card_start( $title, $text = '', array $attrs = array() ) {
		echo '<div class="oco-card"';
		self::print_attrs( $attrs );
		echo '>';
		echo '<h2 class="oco-card__title">' . esc_html( $title ) . '</h2>';
		if ( $text ) {
			echo '<p class="oco-card__text">' . esc_html( $text ) . '</p>';
		}
	}

	/**
	 * Prints HTML attributes, each escaped at the echo.
	 *
	 * @param array $attrs name => value (null or false skips it).
	 */
	public static function print_attrs( array $attrs ) {
		foreach ( $attrs as $name => $value ) {
			if ( null === $value || false === $value ) {
				continue;
			}
			echo ' ' . esc_attr( $name ) . '="' . esc_attr( (string) $value ) . '"';
		}
	}

	/**
	 * Closes a card.
	 */
	public static function card_end() {
		echo '</div>';
	}

	/**
	 * Row wrapper start.
	 *
	 * @param string $key   Setting key.
	 * @param string $label Label.
	 * @param array  $attrs Row attributes.
	 * @param bool   $label_for Whether the label points at an input with the key's ID.
	 */
	private static function row_start( $key, $label, array $attrs = array(), $label_for = true ) {
		echo '<div class="oco-row"';
		self::print_attrs( $attrs );
		echo '>';
		if ( $label_for ) {
			echo '<label class="oco-row__label" for="' . esc_attr( 'oco-' . $key ) . '">' . esc_html( $label ) . '</label>';
		} else {
			echo '<div class="oco-row__label" id="' . esc_attr( 'oco-' . $key . '-label' ) . '">' . esc_html( $label ) . '</div>';
		}
		echo '<div class="oco-row__control">';
	}

	/**
	 * Row wrapper end with an optional description.
	 *
	 * @param string $desc Description.
	 */
	private static function row_end( $desc = '' ) {
		if ( $desc ) {
			echo '<p class="oco-row__desc">' . esc_html( $desc ) . '</p>';
		}
		echo '</div></div>';
	}

	/**
	 * On/off switch.
	 *
	 * @param string $key   Setting key.
	 * @param string $label Label.
	 * @param bool   $value Value.
	 * @param string $desc  Description.
	 * @param array  $attrs Row attributes.
	 */
	public static function toggle( $key, $label, $value, $desc = '', array $attrs = array() ) {
		self::row_start( $key, $label, $attrs );
		echo '<input type="hidden" name="' . esc_attr( 'oneclickorder[' . $key . ']' ) . '" value="0">';
		echo '<span class="oco-switch"><input type="checkbox" role="switch" id="' . esc_attr( 'oco-' . $key ) . '" name="' . esc_attr( 'oneclickorder[' . $key . ']' ) . '" value="1" ' . checked( (bool) $value, true, false ) . '><span class="oco-switch__track" aria-hidden="true"></span></span>';
		self::row_end( $desc );
	}

	/**
	 * Text input.
	 *
	 * @param string $key         Setting key.
	 * @param string $label       Label.
	 * @param string $value       Value.
	 * @param string $placeholder Placeholder (usually the default text).
	 * @param string $desc        Description.
	 * @param array  $attrs       Row attributes.
	 */
	public static function text( $key, $label, $value, $placeholder = '', $desc = '', array $attrs = array() ) {
		self::row_start( $key, $label, $attrs );
		echo '<input type="text" class="regular-text" id="' . esc_attr( 'oco-' . $key ) . '" name="' . esc_attr( 'oneclickorder[' . $key . ']' ) . '" value="' . esc_attr( (string) $value ) . '" placeholder="' . esc_attr( $placeholder ) . '">';
		self::row_end( $desc );
	}

	/**
	 * Number input.
	 *
	 * @param string $key   Setting key.
	 * @param string $label Label.
	 * @param int    $value Value.
	 * @param int    $min   Minimum.
	 * @param int    $max   Maximum.
	 * @param string $desc  Description.
	 * @param array  $attrs Row attributes.
	 */
	public static function number( $key, $label, $value, $min, $max, $desc = '', array $attrs = array() ) {
		self::row_start( $key, $label, $attrs );
		echo '<input type="number" class="small-text" id="' . esc_attr( 'oco-' . $key ) . '" name="' . esc_attr( 'oneclickorder[' . $key . ']' ) . '" value="' . esc_attr( (string) $value ) . '" min="' . esc_attr( (string) $min ) . '" max="' . esc_attr( (string) $max ) . '">';
		self::row_end( $desc );
	}

	/**
	 * Textarea.
	 *
	 * @param string $key         Setting key.
	 * @param string $label       Label.
	 * @param string $value       Value.
	 * @param string $desc        Description.
	 * @param string $placeholder Placeholder.
	 * @param array  $attrs       Row attributes.
	 */
	public static function textarea( $key, $label, $value, $desc = '', $placeholder = '', array $attrs = array() ) {
		self::row_start( $key, $label, $attrs );
		echo '<textarea class="large-text" rows="3" id="' . esc_attr( 'oco-' . $key ) . '" name="' . esc_attr( 'oneclickorder[' . $key . ']' ) . '" placeholder="' . esc_attr( $placeholder ) . '">' . esc_textarea( (string) $value ) . '</textarea>';
		self::row_end( $desc );
	}

	/**
	 * Dropdown.
	 *
	 * @param string $key     Setting key.
	 * @param string $label   Label.
	 * @param string $value   Value.
	 * @param array  $options Value => label.
	 * @param string $desc    Description.
	 * @param array  $attrs   Row attributes.
	 */
	public static function select( $key, $label, $value, array $options, $desc = '', array $attrs = array() ) {
		self::row_start( $key, $label, $attrs );
		echo '<select id="' . esc_attr( 'oco-' . $key ) . '" name="' . esc_attr( 'oneclickorder[' . $key . ']' ) . '">';
		foreach ( $options as $option => $text ) {
			echo '<option value="' . esc_attr( $option ) . '" ' . selected( (string) $value, (string) $option, false ) . '>' . esc_html( $text ) . '</option>';
		}
		echo '</select>';
		self::row_end( $desc );
	}

	/**
	 * Choice cards (radio buttons).
	 *
	 * @param string $key     Setting key.
	 * @param string $label   Label.
	 * @param string $value   Value.
	 * @param array  $options Value => array( title, description ).
	 * @param array  $attrs   Row attributes.
	 */
	public static function choices( $key, $label, $value, array $options, array $attrs = array() ) {
		self::row_start( $key, $label, $attrs, false );
		echo '<div class="oco-choices" role="radiogroup" aria-labelledby="' . esc_attr( 'oco-' . $key . '-label' ) . '">';
		foreach ( $options as $option => $texts ) {
			$id = 'oco-' . $key . '-' . $option;
			echo '<label class="oco-choices__item" for="' . esc_attr( $id ) . '">';
			echo '<input type="radio" id="' . esc_attr( $id ) . '" name="' . esc_attr( 'oneclickorder[' . $key . ']' ) . '" value="' . esc_attr( $option ) . '" ' . checked( (string) $value, (string) $option, false ) . ' data-oco-watch="' . esc_attr( $key ) . '">';
			echo '<span class="oco-choices__title">' . esc_html( $texts[0] ) . '</span>';
			if ( ! empty( $texts[1] ) ) {
				echo '<span class="oco-choices__desc">' . esc_html( $texts[1] ) . '</span>';
			}
			echo '</label>';
		}
		echo '</div>';
		self::row_end();
	}
}
