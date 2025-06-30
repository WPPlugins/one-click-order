<?php
/**
 * @package One Click Order
 * @author PluginNest
 * @copyright Copyright (c) PluginNest
 * @license https://www.gnu.org/licenses/gpl-2.0.html GPL-2.0+
 */

if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

// ✅ Renders the "Buy Now" button with product details passed via query string
function oneclickorder_render_buy_now_button($atts) {
    $settings = get_option('oneclickorder_settings', []);

    // ✅ Get current product ID from shortcode or current page context
    $product_id = isset($atts['product']) ? absint($atts['product']) : (
        get_the_ID() && get_post_type(get_the_ID()) === 'product' ? get_the_ID() : 0
    );

    // ✅ Validate product
    if (!$product_id) {
        return '<p class="oneclickorder-error">' . esc_html__('❌ No product context available.', 'one-click-order') . '</p>';
    }

    $product = wc_get_product($product_id);
    if (!$product || ! $product->exists() ) {
        return '<p class="oneclickorder-error">' . esc_html__('❌ Invalid or missing product.', 'one-click-order') . '</p>';
    }

    // ✅ Resolve "Order Now" page URL
    $order_page_url = '';
    $page_id = get_option('oneclickorder_order_page_id');
    if ($page_id && get_post_status($page_id) === 'publish') {
        $order_page_url = get_permalink($page_id);
    } else {
        $page = get_page_by_path('order-now');
        if ($page && $page->post_status === 'publish') {
            $order_page_url = get_permalink($page->ID);
            update_option('oneclickorder_order_page_id', $page->ID);
        }
    }

    if (empty($order_page_url)) {
        return '<p class="oneclickorder-error">' . esc_html__('❌ Order form page not found.', 'one-click-order') . '</p>';
    }

    // ✅ Prepare final URL (initial, JS will update with actual selection for variable/grouped)
    $url = add_query_arg([
        'oneclickorder_pid'   => $product_id,
        'oneclickorder_qty'   => 1,
    ], $order_page_url);

    // ✅ Custom button text
    $button_text = !empty($settings['buy_now_text']) ? esc_html($settings['buy_now_text']) : esc_html__('Buy Now', 'one-click-order');

    // ✅ Sticky and position class
    $classes = ['oneclickorder-buy-now-button'];
    if (!empty($settings['enable_sticky_button'])) {
        $position = sanitize_html_class($settings['sticky_position'] ?? 'bottom-right');
        $classes[] = 'oneclickorder-sticky-button';
        $classes[] = 'oneclickorder-' . $position;
    }

    // Add product-type as data-attribute for JS detection
    $product_type = $product->get_type();
    $data_attr = 'data-product_type="' . esc_attr($product_type) . '" data-product_id="' . esc_attr($product_id) . '"';

    // ✅ Output (NOTE: $data_attr is now inside the <a>!)
    return '<div class="oneclickorder-product-buy-now">
        <a href="' . esc_url($url) . '" id="oneclickorder-buy-now-btn" class="' . esc_attr(implode(' ', $classes)) . '" ' . $data_attr . '>' . $button_text . '</a>
    </div>';
}

// ✅ Register shortcodes
add_shortcode('oneclickorder_buy_now_button', 'oneclickorder_render_buy_now_button');
add_shortcode('oneclickorder_one_click_button', 'oneclickorder_render_buy_now_button');
?>
