<?php
/**
 * @package One Click Order
 * @author PluginNest
 * @copyright Copyright (c) PluginNest
 * @license https://www.gnu.org/licenses/gpl-2.0.html GPL-2.0+
 */

if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

if (!function_exists('oneclickorder_render_all_features_page')) {
    function oneclickorder_render_all_features_page() {
        require_once plugin_dir_path(__FILE__) . 'plugin-meta.php';

        echo '<div class="wrap oneclickorder-features-wrapper">';
        echo '<h1 class="oneclickorder-table-heading">✨ ' . esc_html__('Everything Included in One Click Order', 'one-click-order') . '</h1>';

        echo '<ul class="oneclickorder-feature-list">';
        $features = [
            __('🛒 One-Click WooCommerce Ordering (No cart, no checkout — just one click!)', 'one-click-order'),
            __('💡 Super easy setup — just add a shortcode, no coding needed!', 'one-click-order'),
            __('⚡ Compatible with Elementor, Gutenberg, Classic Editor, and all builders', 'one-click-order'),
            __('🔌 100% works with all WooCommerce themes & plugins', 'one-click-order'),
            __('📱 Fully responsive design for mobile, tablet, and desktop', 'one-click-order'),
            __('📝 Add custom form fields (name, phone, address, etc.)', 'one-click-order'),
            __('➕ Built-in quantity picker', 'one-click-order'),
            __('🧾 Upload payment receipt (manual payment support)', 'one-click-order'),
            __('💳 Cash on Delivery & Manual Payment Options', 'one-click-order'),
            __('💬 Custom wallet & manual payment instructions', 'one-click-order'),
            __('🔐 Secure order submission with validation & nonce checks', 'one-click-order'),
            __('📦 WooCommerce order auto-sync', 'one-click-order'),
            __('📋 Manage all online orders in a dedicated panel', 'one-click-order'),
            __('🔍 Filter orders by status (Pending / Confirmed / Deleted)', 'one-click-order'),
            __('🔁 Change order status + view full status change logs', 'one-click-order'),
            __('📤 Export orders to CSV or PDF', 'one-click-order'),
            __('📊 Visual Analytics Dashboard for order insights', 'one-click-order'),
            __('📌 Sticky Buy Now Button with custom position options', 'one-click-order'),
            __('🚀 Floating Buy Now Button (mobile-friendly CTA)', 'one-click-order'),
            __('✨ Button animation effects for better visibility', 'one-click-order'),
            __('🎨 Custom Button Colors (text + background)', 'one-click-order'),
            __('🖍️ Form coloring customization', 'one-click-order'),
            __('💌 Thank You page styling options', 'one-click-order'),
            __('👩‍💻 Developer-friendly: Hooks and filters for full control', 'one-click-order'),
            __('⚙️ Lightweight, optimized for speed and performance', 'one-click-order'),
            __('🔔 One-click updates, always improving', 'one-click-order'),
            __('🆘 Priority support available (Pro)', 'one-click-order'),
            __('🧩 Seamlessly integrates with popular WooCommerce add-ons', 'one-click-order'),
        ];
        foreach ($features as $feature) {
            echo '<li><span class="feature-check">✅</span>' . esc_html($feature) . '</li>';
        }
        echo '</ul>';

        // Action buttons
        require_once plugin_dir_path(__FILE__) . 'plugin-meta.php';
        echo '<div class="oneclickorder-features-actions">';
        echo '<a href="' . esc_url(defined('ONECLICKORDER_PRO_URL') ? ONECLICKORDER_PRO_URL : '#') . '" class="upgrade-btn" target="_blank"><span class="upgrade-emoji">🚀</span> ' . esc_html__('Upgrade to Pro', 'one-click-order') . '</a>';
        echo '<a href="' . esc_url(admin_url('admin.php?page=oneclickorder-compare-plans')) . '" class="compare-btn"><span class="compare-emoji">📊</span> ' . esc_html__('Compare Plans', 'one-click-order') . '</a>';
        echo '</div>';

        echo '</div>';
    }
}
