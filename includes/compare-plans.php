<?php
if (!defined('ABSPATH')) exit;

if (!function_exists('oneclickorder_render_compare_plans_page')) {
    function oneclickorder_render_compare_plans_page() {
        require_once plugin_dir_path(__FILE__) . 'plugin-meta.php';

        wp_enqueue_style(
            'oneclickorder-style',
            plugin_dir_url(__FILE__) . '../css/oneclickorder-style.css',
            [],
            defined('ONECLICKORDER_VERSION') ? ONECLICKORDER_VERSION : '1.0'
        );

        echo '<div class="wrap oneclickorder-compare-wrapper">';
        // Heading centered, icon clean
        echo '<div class="oneclickorder-table-heading">
                <span class="compare-icon" aria-hidden="true">📊</span>
                <span>' . esc_html__('Compare One Click Order Plans — Unlock More Power!', 'one-click-order') . '</span>
              </div>';

        // Table
        echo '<div class="oneclickorder-plan-table-wrapper"><table class="oneclickorder-plan-table">
            <thead>
                <tr>
                    <th class="feature-col">' . esc_html__('Feature', 'one-click-order') . '</th>
                    <th>' . esc_html__('Free', 'one-click-order') . '</th>
                    <th>' . esc_html__('Pro', 'one-click-order') . '</th>
                </tr>
            </thead>
            <tbody>
                <tr><td>Pricing</td><td>Free</td><td>$4/month, $36/year, $99/lifetime</td></tr>
                <tr><td>Monthly Order Limit</td><td>Unlimited</td><td>Unlimited</td></tr>
                <tr><td>One Click Order Flow (Skip Cart)</td><td><span class="oc-check">✔️</span></td><td><span class="oc-check">✔️</span></td></tr>
                <tr><td>Customizable Checkout Fields</td><td><span class="oc-check">✔️</span></td><td><span class="oc-check">✔️</span></td></tr>
                <tr><td>Quantity Picker</td><td><span class="oc-check">✔️</span></td><td><span class="oc-check">✔️</span></td></tr>
                <tr><td>Auto Sync with WooCommerce Orders</td><td><span class="oc-check">✔️</span></td><td><span class="oc-check">✔️</span></td></tr>
                <tr><td>WooCommerce Order Logs</td><td><span class="oc-check">✔️</span></td><td><span class="oc-check">✔️</span></td></tr>
                <tr><td>Buy Now Button Text Customization</td><td><span class="oc-check">✔️</span></td><td><span class="oc-check">✔️</span></td></tr>
                <tr><td>WhatsApp Button On Thank You Page</td><td><span class="oc-check">✔️</span></td><td><span class="oc-check">✔️</span></td></tr>
                <tr><td>Buy Now Button Position (Sticky, Inline)</td><td><span class="oc-cross">✗</span></td><td><span class="oc-check">✔️</span></td></tr>
                <tr><td>Order Status Change + Logs</td><td><span class="oc-cross">✗</span></td><td><span class="oc-check">✔️</span></td></tr>
                <tr><td>Manual Payment Support (Online / COD)</td><td><span class="oc-cross">✗</span></td><td><span class="oc-check">✔️</span></td></tr>
                <tr><td>Analytics Dashboard</td><td><span class="oc-cross">✗</span></td><td><span class="oc-check">✔️</span></td></tr>
                <tr><td>Export Online Orders to CSV / PDF</td><td><span class="oc-cross">✗</span></td><td><span class="oc-check">✔️</span></td></tr>
                <tr><td>Filter Orders by Status</td><td><span class="oc-cross">✗</span></td><td><span class="oc-check">✔️</span></td></tr>
                <tr><td>Buy Now Button Colors (Text + Background)</td><td><span class="oc-cross">✗</span></td><td><span class="oc-check">✔️</span></td></tr>
                <tr><td>Order Form Coloring</td><td><span class="oc-cross">✗</span></td><td><span class="oc-check">✔️</span></td></tr>
                <tr><td>Thank You Page Colors</td><td><span class="oc-cross">✗</span></td><td><span class="oc-check">✔️</span></td></tr>
                <tr><td>Sticky Buy Now Button</td><td><span class="oc-cross">✗</span></td><td><span class="oc-check">✔️</span></td></tr>
                <tr><td>Floating Buy Now Button</td><td><span class="oc-cross">✗</span></td><td><span class="oc-check">✔️</span></td></tr>
                <tr><td>Floating Button Position Control</td><td><span class="oc-cross">✗</span></td><td><span class="oc-check">✔️</span></td></tr>
                <tr><td>Button Animation Effects</td><td><span class="oc-cross">✗</span></td><td><span class="oc-check">✔️</span></td></tr>
            </tbody>
        </table></div>';

        // Upgrade to Pro Button - centered at bottom
        echo '<div class="oneclickorder-upgrade-buttons-bottom">
                <a href="' . esc_url(ONECLICKORDER_PRO_URL) . '" class="oneclickorder-upgrade-btn" target="_blank">
                    <span class="upgrade-emoji">🚀</span> ' . esc_html__('Upgrade to Pro', 'one-click-order') . '
                </a>
              </div>';

        echo '</div>';
    }
}
?>
