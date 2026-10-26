<?php
/**
 * Shop front: the Buy Now button, the popup and the files they need.
 *
 * @package OneClickOrder
 */

namespace OneClickOrder;

defined( 'ABSPATH' ) || exit;

/**
 * Front-end output.
 */
class Frontend {

	/**
	 * Query argument that shows the form on the product page (also the no-JavaScript fallback).
	 */
	const QUERY_ARG = 'oneclickorder';

	/**
	 * Whether the popup frame should be printed in the footer.
	 *
	 * @var bool
	 */
	private static $needs_modal = false;

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_assets' ), 5 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'maybe_enqueue' ), 20 );
		add_action( 'template_redirect', array( __CLASS__, 'hook_product_page' ) );
		add_action( 'wp_footer', array( __CLASS__, 'print_modal' ), 5 );
	}

	/**
	 * Adds the button or inline form to single product pages.
	 */
	public static function hook_product_page() {
		if ( ! is_product() ) {
			return;
		}

		if ( self::form_on_page() ) {
			add_action( 'woocommerce_after_add_to_cart_form', array( __CLASS__, 'render_inline_form' ), 20 );
			return;
		}

		if ( ! Settings::value( 'button_enabled' ) ) {
			return;
		}

		$position = Settings::value( 'button_position', 'after_add_to_cart' );
		$hooks    = array(
			'before_add_to_cart' => array( 'woocommerce_before_add_to_cart_button', 5 ),
			'after_add_to_cart'  => array( 'woocommerce_after_add_to_cart_button', 5 ),
			'after_summary'      => array( 'woocommerce_single_product_summary', 35 ),
		);
		$hook     = isset( $hooks[ $position ] ) ? $hooks[ $position ] : $hooks['after_add_to_cart'];

		add_action( $hook[0], array( __CLASS__, 'render_product_page_button' ), $hook[1] );
	}

	/**
	 * Whether the form is shown on the product page itself (inline mode, or the no-JavaScript link).
	 *
	 * @return bool
	 */
	public static function form_on_page() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only decides what to show.
		$asked = isset( $_GET[ self::QUERY_ARG ] );
		return $asked || ( 'inline' === Settings::value( 'display_mode' ) && Settings::value( 'button_enabled' ) );
	}

	/**
	 * Button on the product page.
	 */
	public static function render_product_page_button() {
		global $product;
		if ( ! $product instanceof \WC_Product ) {
			return;
		}
		// The variation template fires the button hooks for each variable product; print once.
		static $done = array();
		if ( isset( $done[ $product->get_id() ] ) ) {
			return;
		}
		$done[ $product->get_id() ] = true;

		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in button().
		echo self::button( $product, array( 'context' => 'product' ) );
	}

	/**
	 * Inline form under the add-to-cart form.
	 */
	public static function render_inline_form() {
		global $product;
		if ( ! $product instanceof \WC_Product || ! self::can_show_for( $product ) ) {
			return;
		}
		self::enqueue();
		$posted = Checkout_Form_Handler::posted_for( $product->get_id() );

		$html = Form_Renderer::render(
			$product,
			array(
				'mode'   => 'inline',
				'values' => $posted ? $posted['values'] : array(),
				'errors' => $posted ? $posted['errors'] : null,
				'qty'    => $posted && isset( $posted['input']['qty'] ) ? (int) $posted['input']['qty'] : 1,
				'action' => get_permalink( $product->get_id() ) . '#oco-inline',
			)
		);
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Form_Renderer escapes its output.
		echo '<div class="oco-inline" id="oco-inline">' . $html . '</div>';
	}

	/**
	 * Whether a product can get a Buy Now button.
	 *
	 * @param \WC_Product $product Product.
	 * @return bool
	 */
	public static function can_show_for( $product ) {
		$ok = $product instanceof \WC_Product
			&& in_array( $product->get_type(), array( 'simple', 'variable', 'grouped' ), true )
			&& $product->is_in_stock()
			&& ( $product->is_type( array( 'variable', 'grouped' ) ) || $product->is_purchasable() )
			&& 'publish' === $product->get_status();

		/**
		 * Filters whether a product gets the Buy Now button and form.
		 *
		 * @param bool        $ok      Whether to show.
		 * @param \WC_Product $product Product.
		 */
		return (bool) apply_filters( 'oneclickorder_show_for_product', $ok, $product );
	}

	/**
	 * Buy Now button HTML.
	 *
	 * @param \WC_Product $product Product.
	 * @param array       $args    text, context ('product', 'shortcode', 'loop', 'sticky'), class.
	 * @return string
	 */
	public static function button( $product, array $args = array() ) {
		if ( ! self::can_show_for( $product ) ) {
			return '';
		}
		$args = wp_parse_args(
			$args,
			array(
				'text'    => Settings::text( 'button_text' ),
				'context' => 'product',
				'class'   => '',
			)
		);

		self::enqueue();
		self::$needs_modal = true;

		$classes = array( 'oco-buy-button', 'oco-buy-button--' . sanitize_html_class( $args['context'] ) );
		if ( $args['class'] ) {
			$classes[] = $args['class'];
		}

		/**
		 * Filters the Buy Now button classes.
		 *
		 * @param string[]    $classes Classes.
		 * @param \WC_Product $product Product.
		 * @param array       $args    Button arguments.
		 */
		$classes = apply_filters( 'oneclickorder_button_classes', $classes, $product, $args );

		$url = add_query_arg( self::QUERY_ARG, '1', get_permalink( $product->get_id() ) ) . '#oco-inline';

		$html = sprintf(
			'<a href="%1$s" class="%2$s" role="button" data-oco-open data-product-id="%3$d" data-context="%4$s" rel="nofollow">%5$s</a>',
			esc_url( $url ),
			esc_attr( implode( ' ', array_map( 'sanitize_html_class', $classes ) ) ),
			absint( $product->get_id() ),
			esc_attr( $args['context'] ),
			esc_html( $args['text'] )
		);

		/**
		 * Filters the Buy Now button HTML.
		 *
		 * @param string      $html    HTML.
		 * @param \WC_Product $product Product.
		 * @param array       $args    Button arguments.
		 */
		if ( in_array( $args['context'], array( 'product', 'shortcode' ), true ) && Settings::value( 'button_note_show' ) ) {
			$html .= '<p class="oco-buy__note">' . esc_html( Settings::text( 'button_note' ) ) . '</p>';
		}

		return apply_filters( 'oneclickorder_button_html', '<div class="oco-buy">' . $html . '</div>', $product, $args );
	}

	/**
	 * Registers scripts and styles.
	 */
	public static function register_assets() {
		if ( wp_style_is( 'oneclickorder', 'registered' ) ) {
			return;
		}
		wp_register_style( 'oneclickorder', ONECLICKORDER_URL . 'assets/css/frontend.css', array(), ONECLICKORDER_VERSION );
		wp_register_script( 'oneclickorder', ONECLICKORDER_URL . 'assets/js/frontend.js', array(), ONECLICKORDER_VERSION, array( 'in_footer' => true ) );

		wp_add_inline_script(
			'oneclickorder',
			'window.oneclickorder = ' . wp_json_encode(
				array(
					'ajax' => \WC_AJAX::get_endpoint( '%%endpoint%%' ),
					'mode' => Settings::value( 'display_mode', 'popup' ),
					'i18n' => array(
						'loading'  => __( 'Loading…', 'one-click-order' ),
						'placing'  => __( 'Placing your order…', 'one-click-order' ),
						'error'    => __( 'Something went wrong. Please check your connection and try again.', 'one-click-order' ),
						'choose'   => __( 'Choose…', 'one-click-order' ),
						'qty'      => __( 'Please choose a quantity for at least one product.', 'one-click-order' ),
						/* translators: %s: field name, e.g. "Phone". */
						'required' => __( '%s is required.', 'one-click-order' ),
						'placed'   => __( 'Order placed!', 'one-click-order' ),
						'email'    => __( 'Please check your email address.', 'one-click-order' ),
						'phone'    => __( 'Please check your phone number.', 'one-click-order' ),
					),
				)
			) . ';',
			'before'
		);

		$css = self::css_variables();
		if ( $css ) {
			wp_add_inline_style( 'oneclickorder', $css );
		}
	}

	/**
	 * Custom property overrides (colors from Pro).
	 *
	 * @return string CSS.
	 */
	private static function css_variables() {
		/**
		 * Filters CSS custom properties, e.g. array( '--oco-accent' => '#ff9f1c' ).
		 *
		 * @param array $vars Property => value.
		 */
		$vars = (array) apply_filters( 'oneclickorder_css_variables', array() );
		$out  = '';
		foreach ( $vars as $name => $value ) {
			if ( preg_match( '/^--oco-[a-z0-9-]+$/', $name ) && preg_match( '/^[#a-zA-Z0-9(),.%\s-]+$/', (string) $value ) ) {
				$out .= $name . ':' . $value . ';';
			}
		}
		return $out ? '.oco-scope,.oco-buy,.oco-modal,.oco-inline,.oco-form{' . $out . '}' : '';
	}

	/**
	 * Loads files on product pages that show the button, and on pages with our shortcodes.
	 */
	public static function maybe_enqueue() {
		$load = false;
		if ( is_product() ) {
			$product = wc_get_product( get_queried_object_id() );
			$load    = $product && self::can_show_for( $product ) && ( Settings::value( 'button_enabled' ) || self::form_on_page() );
		} elseif ( is_singular() ) {
			$post = get_post();
			if ( $post && preg_match( '/\[(one_click_order|oneclickorder_)/', $post->post_content ) ) {
				$load = true;
			}
		}

		/**
		 * Filters whether to load the front-end files on this page.
		 *
		 * @param bool $load Whether to load.
		 */
		if ( apply_filters( 'oneclickorder_load_assets', $load ) ) {
			self::enqueue();
		}
	}

	/**
	 * Enqueues the files (safe to call many times, also late from shortcodes).
	 */
	public static function enqueue() {
		if ( ! wp_script_is( 'oneclickorder', 'registered' ) ) {
			self::register_assets();
		}
		wp_enqueue_style( 'oneclickorder' );
		wp_enqueue_script( 'oneclickorder' );

		if ( ! did_action( 'oneclickorder_enqueue_assets' ) ) {
			/**
			 * Fires once when the front-end files are loaded on a page. Add-ons load theirs here.
			 */
			do_action( 'oneclickorder_enqueue_assets' );
		}
	}

	/**
	 * Asks for the popup frame to be printed.
	 */
	public static function need_modal() {
		self::$needs_modal = true;
	}

	/**
	 * Prints the empty popup frame once; the form is loaded into it when a button is clicked.
	 */
	public static function print_modal() {
		if ( ! self::$needs_modal || ! wp_script_is( 'oneclickorder', 'enqueued' ) ) {
			return;
		}
		?>
		<div class="oco-modal oco-scope" data-oco-modal hidden>
			<div class="oco-modal__backdrop" data-oco-close></div>
			<div class="oco-modal__dialog" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'Order form', 'one-click-order' ); ?>" tabindex="-1">
				<div class="oco-modal__content" data-oco-modal-content></div>
			</div>
		</div>
		<?php
	}
}
