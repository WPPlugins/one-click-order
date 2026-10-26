<?php
/**
 * The order form.
 *
 * Copy to yourtheme/one-click-order/form.php to change it. Keep the data-oco-* attributes and input names,
 * the script relies on them.
 *
 * @package OneClickOrder
 *
 * @var WC_Product $product    Product.
 * @var string     $mode       'popup', 'inline' or 'page'.
 * @var string     $form_id    Unique ID.
 * @var array      $fields     Active fields.
 * @var array      $values     Field values.
 * @var WP_Error   $errors     Errors.
 * @var int        $qty        Quantity.
 * @var array      $attributes Chosen variation attributes.
 * @var array      $group      Grouped quantities.
 * @var array      $quote      First totals.
 * @var array      $methods    Payment options.
 * @var string     $payment    Chosen payment option.
 * @var string     $action     No-JS form action.
 * @var string     $token      Form token.
 * @var string     $title      Fields heading.
 * @var string     $note       Note from the shop.
 * @var string     $submit     Submit button text.
 */

use OneClickOrder\Form_Renderer;

defined( 'ABSPATH' ) || exit;

$oneclickorder_line    = ! empty( $quote['lines'][0] ) ? $quote['lines'][0] : null;
$oneclickorder_image   = $oneclickorder_line && $oneclickorder_line['image'] ? $oneclickorder_line['image'] : (string) wp_get_attachment_image_url( $product->get_image_id(), 'woocommerce_thumbnail' );
$oneclickorder_general = $errors->get_error_message( 'general' ) ? $errors->get_error_message( 'general' ) : $errors->get_error_message( 'product' );
$oneclickorder_general = $oneclickorder_general ? $oneclickorder_general : $errors->get_error_message( 'shipping' );
$oneclickorder_sync    = 'inline' === $mode && is_product() && get_queried_object_id() === $product->get_id();
$oneclickorder_grouped = $product->is_type( 'grouped' );
$oneclickorder_blocked = empty( $quote['ok'] ) && ( ! empty( $quote['needs_options'] ) || empty( $quote['lines'] ) || empty( $quote['total'] ) );
?>
<form class="oco-form oco-form--<?php echo esc_attr( $mode ); ?>" id="<?php echo esc_attr( $form_id ); ?>" method="post" action="<?php echo esc_url( $action ); ?>" enctype="multipart/form-data" novalidate
	data-oco-form
	data-product-type="<?php echo esc_attr( $product->get_type() ); ?>"
	<?php echo $oneclickorder_sync ? 'data-oco-sync="page"' : ''; ?>>

	<?php if ( ! $oneclickorder_sync ) : ?>
		<header class="oco-head">
			<?php if ( ! $oneclickorder_grouped ) : ?>
				<img class="oco-head__image" data-oco-image src="<?php echo esc_url( $oneclickorder_image ? $oneclickorder_image : wc_placeholder_img_src( 'woocommerce_thumbnail' ) ); ?>" alt="" width="64" height="64">
			<?php endif; ?>
			<div class="oco-head__info">
				<h2 class="oco-head__title" id="<?php echo esc_attr( $form_id ); ?>-title"><?php echo esc_html( $product->get_name() ); ?></h2>
				<?php if ( ! $oneclickorder_grouped ) : ?>
					<div class="oco-head__price" data-oco-price><?php echo wp_kses_post( $oneclickorder_line ? $oneclickorder_line['price'] : $product->get_price_html() ); ?></div>
					<div class="oco-head__meta" data-oco-meta><?php echo $oneclickorder_line ? esc_html( $oneclickorder_line['meta'] ) : ''; ?></div>
				<?php endif; ?>
			</div>
			<?php if ( 'popup' === $mode ) : ?>
				<button type="button" class="oco-close" data-oco-close aria-label="<?php esc_attr_e( 'Close', 'one-click-order' ); ?>">
					<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6 6 18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
				</button>
			<?php endif; ?>
		</header>
	<?php endif; ?>

	<div class="oco-body">

		<?php if ( ! $oneclickorder_sync ) : ?>
			<?php if ( $oneclickorder_grouped ) : ?>
				<div class="oco-group">
					<?php
					foreach ( $product->get_children() as $oneclickorder_child_id ) :
						$oneclickorder_child = wc_get_product( $oneclickorder_child_id );
						if ( ! $oneclickorder_child || ! $oneclickorder_child->is_type( 'simple' ) || ! OneClickOrder\Order_Request::can_buy( $oneclickorder_child ) ) {
							continue;
						}
						$oneclickorder_child_qty = isset( $group[ $oneclickorder_child_id ] ) ? absint( $group[ $oneclickorder_child_id ] ) : 0;
						$oneclickorder_child_img = wp_get_attachment_image_url( $oneclickorder_child->get_image_id(), 'woocommerce_gallery_thumbnail' );
						?>
						<div class="oco-group__item">
							<img class="oco-group__image" src="<?php echo esc_url( $oneclickorder_child_img ? $oneclickorder_child_img : wc_placeholder_img_src( 'woocommerce_gallery_thumbnail' ) ); ?>" alt="" width="48" height="48">
							<div class="oco-group__info">
								<div class="oco-group__name"><?php echo esc_html( $oneclickorder_child->get_name() ); ?></div>
								<div class="oco-group__price"><?php echo wp_kses_post( $oneclickorder_child->get_price_html() ); ?></div>
							</div>
							<?php
							// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in Form_Renderer::stepper().
							echo Form_Renderer::stepper( 'oco[group][' . $oneclickorder_child_id . ']', $oneclickorder_child_qty, 0, $oneclickorder_child->get_max_purchase_quantity(), $oneclickorder_child->get_name() );
							?>
						</div>
					<?php endforeach; ?>
				</div>
			<?php else : ?>
				<?php
				if ( $product->is_type( 'variable' ) ) {
					// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in Form_Renderer::variation_choices().
					echo Form_Renderer::variation_choices( $product, $attributes, $form_id );
				}
				?>
				<?php if ( ! $product->is_sold_individually() ) : ?>
					<div class="oco-qty-row">
						<span class="oco-qty-row__label"><?php esc_html_e( 'Quantity', 'one-click-order' ); ?></span>
						<?php
						$oneclickorder_max = $oneclickorder_line ? (int) $oneclickorder_line['max'] : (int) $product->get_max_purchase_quantity();
						// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in Form_Renderer::stepper().
						echo Form_Renderer::stepper( 'oco[qty]', $qty, 1, $oneclickorder_max, __( 'Quantity', 'one-click-order' ) );
						?>
					</div>
				<?php else : ?>
					<input type="hidden" name="oco[qty]" value="1">
				<?php endif; ?>
			<?php endif; ?>
		<?php else : ?>
			<input type="hidden" name="oco[qty]" value="<?php echo esc_attr( $qty ); ?>" data-oco-synced>
		<?php endif; ?>

		<?php if ( $fields ) : ?>
			<fieldset class="oco-section oco-fields">
				<legend class="oco-section__title"><?php echo esc_html( $title ); ?></legend>
				<div class="oco-fields__grid">
					<?php
					$oneclickorder_country = isset( $values['country'] ) ? $values['country'] : '';
					foreach ( $fields as $oneclickorder_key => $oneclickorder_field ) {
						// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in Form_Renderer::field().
						echo Form_Renderer::field( $form_id, $oneclickorder_key, $oneclickorder_field, isset( $values[ $oneclickorder_key ] ) ? $values[ $oneclickorder_key ] : '', (string) $errors->get_error_message( $oneclickorder_key ), $oneclickorder_country );
					}
					?>
				</div>
			</fieldset>
		<?php endif; ?>

		<div class="oco-shipping" data-oco-shipping>
			<?php
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in Form_Renderer::shipping_html().
			echo Form_Renderer::shipping_html( $quote, $form_id );
			?>
		</div>

		<fieldset class="oco-section oco-payment">
			<legend class="oco-section__title"><?php esc_html_e( 'Payment', 'one-click-order' ); ?></legend>
			<div class="oco-cards">
				<?php
				$oneclickorder_single = count( $methods ) < 2;
				foreach ( $methods as $oneclickorder_method_id => $oneclickorder_method ) :
					$oneclickorder_pid  = $form_id . '-pay-' . sanitize_html_class( $oneclickorder_method_id );
					$oneclickorder_type = isset( $oneclickorder_method['type'] ) ? $oneclickorder_method['type'] : 'cod';
					?>
					<label class="oco-card oco-card--<?php echo esc_attr( $oneclickorder_type ); ?><?php echo $oneclickorder_single ? ' oco-card--single' : ''; ?><?php echo $oneclickorder_single || $payment === $oneclickorder_method_id ? ' is-selected' : ''; ?>" for="<?php echo esc_attr( $oneclickorder_pid ); ?>">
						<input type="radio" id="<?php echo esc_attr( $oneclickorder_pid ); ?>" name="oco[payment_method]" value="<?php echo esc_attr( $oneclickorder_method_id ); ?>" <?php checked( $oneclickorder_single || $payment === $oneclickorder_method_id ); ?>>
						<span class="oco-card__icon" aria-hidden="true"></span>
						<span class="oco-card__body">
							<span class="oco-card__title"><?php echo esc_html( $oneclickorder_method['title'] ); ?></span>
							<?php if ( ! empty( $oneclickorder_method['description'] ) ) : ?>
								<span class="oco-card__desc" data-oco-pay-detail="<?php echo esc_attr( $oneclickorder_method_id ); ?>"><?php echo wp_kses_post( nl2br( esc_html( $oneclickorder_method['description'] ) ) ); ?></span>
							<?php endif; ?>
						</span>
					</label>
				<?php endforeach; ?>
			</div>

			<?php
			/**
			 * Add-ons add parts after the payment choice (receipt upload, coupon field…).
			 *
			 * @param WC_Product $product Product.
			 * @param string     $form_id Form ID.
			 * @param array      $methods Payment options.
			 */
			do_action( 'oneclickorder_form_after_payment', $product, $form_id, $methods );
			?>
		</fieldset>

		<?php if ( '' !== trim( $note ) ) : ?>
			<div class="oco-note"><?php echo wp_kses_post( wpautop( esc_html( $note ) ) ); ?></div>
		<?php endif; ?>

		<div class="oco-summary" data-oco-totals aria-live="polite">
			<?php
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in Form_Renderer::totals_html().
			echo Form_Renderer::totals_html( $quote );
			?>
		</div>

		<div class="oco-hp" aria-hidden="true">
			<label><?php esc_html_e( 'Leave this empty', 'one-click-order' ); ?> <input type="text" name="oco[website]" value="" tabindex="-1" autocomplete="off"></label>
		</div>
		<input type="hidden" name="oco[product_id]" value="<?php echo esc_attr( $product->get_id() ); ?>">
		<input type="hidden" name="oco[token]" value="<?php echo esc_attr( $token ); ?>" data-oco-token>
		<input type="hidden" name="oneclickorder_place" value="1">
		<?php wp_nonce_field( 'oneclickorder-place', '_ocononce', false ); ?>
		<?php if ( class_exists( 'Automattic\WooCommerce\Internal\Orders\OrderAttributionController' ) ) : ?>
			<wc-order-attribution-inputs></wc-order-attribution-inputs>
		<?php endif; ?>

		<?php
		$oneclickorder_privacy = function_exists( 'wc_get_privacy_policy_text' ) ? wc_get_privacy_policy_text( 'checkout' ) : '';
		if ( $oneclickorder_privacy ) :
			?>
			<div class="oco-privacy"><?php echo wp_kses_post( wc_replace_policy_page_link_placeholders( $oneclickorder_privacy ) ); ?></div>
		<?php endif; ?>
	</div>

	<footer class="oco-foot">
		<div class="oco-message" data-oco-message role="alert" <?php echo $oneclickorder_general || ( empty( $quote['ok'] ) && ! empty( $quote['message'] ) ) ? '' : 'hidden'; ?>>
			<?php echo esc_html( $oneclickorder_general ? $oneclickorder_general : ( empty( $quote['ok'] ) && ! empty( $quote['message'] ) ? $quote['message'] : '' ) ); ?>
		</div>
		<button type="submit" class="oco-submit" data-oco-submit <?php disabled( $oneclickorder_blocked ); ?>>
			<span class="oco-submit__text" data-oco-submit-text><?php echo esc_html( Form_Renderer::submit_label( $quote, $submit ) ); ?></span>
		</button>
		<p class="oco-secure">
			<svg viewBox="0 0 24 24" width="13" height="13" aria-hidden="true" focusable="false"><path d="M7 10V7a5 5 0 0 1 10 0v3" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/><rect x="4.5" y="10" width="15" height="10.5" rx="2.5" fill="currentColor"/></svg>
			<?php esc_html_e( 'Secure order', 'one-click-order' ); ?>
		</p>
	</footer>
</form>
