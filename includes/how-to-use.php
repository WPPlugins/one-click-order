<?php
/**
 * @package One Click Order
 * @author PluginNest
 * @copyright Copyright (c) PluginNest
 * @license https://www.gnu.org/licenses/gpl-2.0.html GPL-2.0+
 */

if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

function oneclickorder_render_how_to_use() {
    ?>
    <div class="wrap oneclickorder-howto-wrapper">
        <h1><?php echo esc_html__('📘 How to Use One Click Order', 'one-click-order'); ?></h1>
        <p class="oneclickorder-howto-intro"><?php echo esc_html__('You can use this plugin in 3 simple ways:', 'one-click-order'); ?></p>

        <ul class="oneclickorder-howto-list">
            <li>
                <strong><?php echo esc_html__('🔧 Method 1: Enable from Settings (Recommended)', 'one-click-order'); ?></strong>
                <?php echo esc_html__('Go to One Click Order → Settings.', 'one-click-order'); ?><br>
                <?php echo esc_html__('Enable the Buy Now button for WooCommerce product pages.', 'one-click-order'); ?><br>
                <?php echo esc_html__('Select the button position (before/after Add to Cart).', 'one-click-order'); ?><br>
                <?php echo esc_html__('You can also enable sticky button mode and set its screen position.', 'one-click-order'); ?>
            </li>
            <li>
                <strong><?php echo esc_html__('🔢 Method 2: Use Shortcodes (Auto-Detect Product)', 'one-click-order'); ?></strong>
                <?php echo esc_html__('Use', 'one-click-order'); ?>
                <code>[oneclickorder_one_click_button]</code>
                <?php echo esc_html__('to show a Buy Now button.', 'one-click-order'); ?><br>
                <?php echo esc_html__('Use', 'one-click-order'); ?>
                <code>[oneclickorder_one_click_order]</code>
                <?php echo esc_html__('to show the full order form.', 'one-click-order'); ?><br>
                <?php echo esc_html__('These shortcodes automatically detect the product if the page has a single product.', 'one-click-order'); ?>
            </li>
            <li>
                <strong><?php echo esc_html__('📝 Method 3: Set Product Manually in Shortcode', 'one-click-order'); ?></strong>
                <?php echo esc_html__('If there\'s no product on the page, manually define the product ID like this:', 'one-click-order'); ?><br>
                <code>[oneclickorder_one_click_button product="103"]</code><br>
                <?php echo esc_html__('👉 Find the product ID by going to Products → All Products and hovering over the title.', 'one-click-order'); ?>
            </li>
        </ul>

        <div class="oneclickorder-howto-footer">
            <div class="oneclickorder-order-box">
                <h3><?php echo esc_html__('📍 Where Do Orders Appear?', 'one-click-order'); ?></h3>
                <div class="oneclickorder-order-section">
                    <h4><?php echo esc_html__('💳 Online Payment Orders', 'one-click-order'); ?></h4>
                    <ul>
                        <li><?php echo esc_html__('One Click Order → Online Orders', 'one-click-order'); ?></li>
                        <li><?php echo esc_html__('WooCommerce → Orders', 'one-click-order'); ?></li>
                    </ul>
                </div>
                <div class="oneclickorder-order-section">
                    <h4><?php echo esc_html__('💵 Cash on Delivery Orders', 'one-click-order'); ?></h4>
                    <ul>
                        <li><?php echo esc_html__('WooCommerce → Orders', 'one-click-order'); ?></li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
    <?php
}
