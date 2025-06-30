<?php
/*
Plugin Name: One Click Order
Description: Fully configurable labels, styles, and field layouts—no coding required.
Version: 1.2
Author: PluginNest
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
Requires Plugins: woocommerce
*/

if (!defined('ABSPATH')) exit;

// ✅ Load includes
require_once plugin_dir_path(__FILE__) . 'includes/plugin-meta.php';
require_once plugin_dir_path(__FILE__) . 'includes/form-render.php';
require_once plugin_dir_path(__FILE__) . 'includes/form-handler.php';
require_once plugin_dir_path(__FILE__) . 'includes/form-button.php';
require_once plugin_dir_path(__FILE__) . 'includes/how-to-use.php';
require_once plugin_dir_path(__FILE__) . 'includes/settings-page.php';
require_once plugin_dir_path(__FILE__) . 'includes/compare-plans.php';
require_once plugin_dir_path(__FILE__) . 'includes/all-features.php';
require_once plugin_dir_path(__FILE__) . 'includes/report-issue.php';

// ✅ Load everything after WordPress is ready
add_action('plugins_loaded', 'oneclickorder_load_plugin_files');
function oneclickorder_load_plugin_files() {
    add_shortcode('oneclickorder_one_click_order', 'oneclickorder_render_order_form');
    add_shortcode('oneclickorder_one_click_button', 'oneclickorder_render_buy_now_button');
    add_shortcode('oneclickorder_buy_button', 'oneclickorder_render_buy_now_button');
    add_filter('the_content', 'do_shortcode', 11);
    add_filter('the_excerpt', 'do_shortcode');
    add_filter('woocommerce_short_description', 'do_shortcode');
}

// ✅ Admin menus and settings
add_action('admin_menu', 'oneclickorder_admin_menu');
add_action('admin_init', 'oneclickorder_register_settings');
add_action('init', 'oneclickorder_handle_order_form_submission');

// ✅ Admin Menu (no Usage & Quota submenu, no dynamic badge)
function oneclickorder_admin_menu() {
   add_menu_page(
    __('One Click Order', 'one-click-order'),
    __('One Click Order', 'one-click-order'),
    'manage_options',
    'one-click-order',
    'oneclickorder_settings_page',
    'dashicons-cart',
    56
);
add_submenu_page(
    'one-click-order',
    __('Settings', 'one-click-order'),
    __('Settings', 'one-click-order'),
    'manage_options',
    'one-click-order',
    'oneclickorder_settings_page'
);
add_submenu_page(
    'one-click-order',
    __('How to Use', 'one-click-order'),
    __('How to Use', 'one-click-order'),
    'manage_options',
    'oneclickorder-how-to-use',
    'oneclickorder_render_how_to_use_page'
);
add_submenu_page(
    'one-click-order',
    __('Compare Plans', 'one-click-order'),
    __('Compare Plans', 'one-click-order'),
    'manage_options',
    'oneclickorder-compare-plans',
    'oneclickorder_render_compare_plans_page'
);
add_submenu_page(
    'one-click-order',
    __('All Features', 'one-click-order'),
    __('All Features', 'one-click-order'),
    'manage_options',
    'oneclickorder-all-features',
    'oneclickorder_render_all_features_page'
);
add_submenu_page(
    'one-click-order',
    __('Report an Issue', 'one-click-order'),
    __('Report an Issue', 'one-click-order'),
    'manage_options',
    'oneclickorder-report-issue',
    'oneclickorder_render_report_issue_page'
);
}

// ✅ Register plugin settings
function oneclickorder_register_settings() {
    register_setting('oneclickorder_settings_group', 'oneclickorder_settings', 'oneclickorder_sanitize_settings');
}

// ✅ Sanitize input settings
function oneclickorder_sanitize_settings($input) {
    foreach ($input as $key => $value) {
        $input[$key] = is_array($value)
            ? array_map('sanitize_text_field', $value)
            : sanitize_text_field($value);
    }
    return $input;
}

// ✅ Settings Page Router
function oneclickorder_settings_page() {
    if (function_exists('oneclickorder_render_settings_page')) {
        oneclickorder_render_settings_page();
    }
}
function oneclickorder_manual_orders_page() {
    if (function_exists('oneclickorder_render_manual_orders')) {
        oneclickorder_render_manual_orders();
    }
}
function oneclickorder_render_how_to_use_page() {
    if (function_exists('oneclickorder_render_how_to_use')) {
        oneclickorder_render_how_to_use();
    }
}

// ✅ Enqueue frontend styles
function oneclickorder_enqueue_styles() {
    wp_enqueue_style('oneclickorder-style', plugin_dir_url(__FILE__) . 'assets/css/oneclickorder-style.css', [], '1.1');
}
add_action('wp_enqueue_scripts', 'oneclickorder_enqueue_styles');

// ✅ Enqueue admin assets only on plugin pages
add_action('admin_enqueue_scripts', 'oneclickorder_enqueue_admin_assets');
function oneclickorder_enqueue_admin_assets($hook) {
    // Load admin assets only on One Click Order plugin admin pages
    $allowed_hooks = [
        'toplevel_page_one-click-order',
        'one-click-order_page_oneclickorder-how-to-use',
        'one-click-order_page_oneclickorder-compare-plans',
        'one-click-order_page_oneclickorder-all-features',
        'one-click-order_page_oneclickorder-report-issue',
    ];

    if (!in_array($hook, $allowed_hooks, true)) {
        return;
    }

    wp_enqueue_style('oneclickorder-style-admin', plugin_dir_url(__FILE__) . 'assets/css/oneclickorder-style.css', [], '1.1');
    wp_enqueue_script('oneclickorder-admin-js', plugin_dir_url(__FILE__) . 'assets/js/oneclickorder-admin.js', ['jquery'], '1.1', true);
}

// ✅ Create Order Now page on activation
register_activation_hook(__FILE__, 'oneclickorder_create_order_form_page');
function oneclickorder_create_order_form_page() {
    $existing = get_page_by_path('order-now');
    if ($existing) {
        $post_id = $existing->ID;
        $current_content = get_post_field('post_content', $post_id);
        if (trim(wp_strip_all_tags($current_content)) !== '[oneclickorder_one_click_order]') {
            wp_update_post([
                'ID' => $post_id,
                'post_content' => '[oneclickorder_one_click_order]',
            ]);
        }
        update_option('oneclickorder_order_page_id', $post_id);
        return;
    }
    $page_data = array(
        'post_title'    => __('Order Now', 'one-click-order'),
        'post_name'     => 'order-now',
        'post_content'  => '[oneclickorder_one_click_order]',
        'post_status'   => 'publish',
        'post_type'     => 'page',
        'post_author'   => get_current_user_id()
    );

    $new_id = wp_insert_post($page_data);
    if ($new_id && !is_wp_error($new_id)) {
        update_option('oneclickorder_order_page_id', $new_id);
    }
}

// ✅ Hide title on order page
add_filter('the_title', 'oneclickorder_hide_order_now_title', 10, 2);
function oneclickorder_hide_order_now_title($title, $post_id) {
    $order_page_id = get_option('oneclickorder_order_page_id');
    if (is_page($order_page_id) && in_the_loop() && is_main_query()) {
        return '';
    }
    return $title;
}

// ✅ Hide header via body class
add_filter('body_class', function($classes) {
    if (is_page('order-now')) {
        $classes[] = 'oneclickorder-hide-header';
    }
    return $classes;
});

// ✅ Remove auto <p> from order content
add_filter('the_content', function($content) {
    $order_page_id = get_option('oneclickorder_order_page_id');
    if (is_page($order_page_id)) {
        remove_filter('the_content', 'wpautop');
    }
    return $content;
}, 0);

// ✅ Buy now button on WooCommerce product page (support ALL types)
add_action('template_redirect', function () {
    if (!function_exists('is_product') || !is_product()) return;
    $settings = get_option('oneclickorder_settings', []);
    $hook = $settings['button_placement'] ?? 'none';
    if ($hook && $hook !== 'none') {
        add_action($hook, 'oneclickorder_render_product_page_button', 15);
    }
});
function oneclickorder_render_product_page_button() {
    global $product;
    if (!$product || !$product->exists()) return;
    echo '<div class="oneclickorder-buy-now-product-wrapper">';
    echo do_shortcode('[oneclickorder_one_click_button product="' . esc_attr($product->get_id()) . '"]');
    echo '</div>';
}

// ✅ Enqueue frontend JS (always use your single file)
add_action('wp_enqueue_scripts', function() {
    wp_enqueue_script(
        'oneclickorder-frontend',
        plugin_dir_url(__FILE__) . 'assets/js/oneclickorder-form.js',
        [],
        '1.1',
        true
    );
});

// ✅ WooCommerce activation check
register_activation_hook(__FILE__, 'oneclickorder_activation_check_woocommerce');
function oneclickorder_activation_check_woocommerce() {
    // Check if WooCommerce is active
    if (!is_plugin_active('woocommerce/woocommerce.php')) {
        // Deactivate this plugin
        deactivate_plugins(plugin_basename(__FILE__));
        // Show admin error message
        wp_die(
            esc_html__('❌ One Click Order requires WooCommerce to be installed and active.', 'one-click-order'),
            esc_html__('Plugin Activation Error', 'one-click-order'),
            ['back_link' => true]
        );
    }
}

// ✅ Enqueue admin settings JS
add_action('admin_enqueue_scripts', 'oneclickorder_enqueue_settings_js');
function oneclickorder_enqueue_settings_js($hook) {
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    if (isset($_GET['page']) && $_GET['page'] === 'one-click-order') {
        wp_enqueue_script(
            'oneclickorder-settings-js',
            plugins_url('assets/js/oneclickorder-form.js', __FILE__),
            array('jquery'),
            '1.1',
            true
        );
    }
}
