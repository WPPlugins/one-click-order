<?php
/**
 * @package One Click Order
 * @author PluginNest
 * @copyright (c) PluginNest
 * @license https://www.gnu.org/licenses/gpl-2.0.html GPL-2.0+
 */

if ( ! defined( 'ABSPATH' ) ) exit;

// Load meta links/constants
require_once __DIR__ . '/plugin-meta.php';

function oneclickorder_render_settings_page() {
    $settings = get_option('oneclickorder_settings', []);

    // Field groups with conflicts and their options
    $conflict_groups = [
        'name' => [
            'label' => 'Name Field Display',
            'options' => [
                'full'  => ['label' => 'Full Name (single field)', 'fields' => ['full_name' => 'Full Name']],
                'split' => ['label' => 'First Name + Last Name (two fields)', 'fields' => [
                    'first_name' => 'First Name',
                    'last_name'  => 'Last Name'
                ]],
            ],
            'setting_key' => 'name_format',
            'default' => 'full'
        ],
        'address' => [
            'label' => 'Address Field Display',
            'options' => [
                'full' => [
                    'label'  => 'Full Address (single field)',
                    'fields' => ['full_address' => 'Full Address']
                ],
                'split' => [
                    'label'  => 'Street + Apartment/Suite (two fields)',
                    'fields' => [
                        'street'    => 'Street Address',
                        'apartment' => 'Apartment / Suite / Unit'
                    ]
                ],
            ],
            'setting_key' => 'address_format',
            'default' => 'split'
        ]
    ];

    // All non-conflicting Woo fields
    $other_fields = [
        'phone'    => 'Phone',
        'email'    => 'Email Address',
        'city'     => 'City',
        'state'    => 'State / Province',
        'company'  => 'Company Name',
        'zip'      => 'ZIP / Postal Code',
        'country'  => 'Country / Region',
        'order_notes' => 'Order Notes',
    ];
    ?>
    <div class="wrap oneclickorder-settings-wrapper">
        <h1 class="oneclickorder-table-heading">
            <span class="main-icon">🛠️</span>
            <?php echo esc_html__('One Click Order - Settings', 'one-click-order'); ?>
        </h1>

        <?php // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
        <?php if (isset($_GET['settings-updated']) && $_GET['settings-updated'] === 'true') : ?>
            <div class="notice notice-success is-dismissible"><p><?php echo esc_html__('✅ Settings have been saved successfully.', 'one-click-order'); ?></p></div>
        <?php endif; ?>

        <form method="post" action="options.php">
            <?php settings_fields('oneclickorder_settings_group'); ?>

            <!-- Conflict Groups (Radio, Enable, Required as header row) -->
<!-- Name Field Display -->
<div class="oneclickorder-settings-block online-payment-compact-row">
    <h2><?php echo esc_html__('Name Field Display', 'one-click-order'); ?></h2>
    <div class="oneclickorder-settings-group">
        <label style="margin-right: 28px;">
            <input type="radio" name="oneclickorder_settings[name_format]" value="full" <?php checked($settings['name_format'] ?? '', 'full'); ?>>
            <?php echo esc_html__('Full Name (single field)', 'one-click-order'); ?>
        </label>
        <label>
            <input type="radio" name="oneclickorder_settings[name_format]" value="split" <?php checked($settings['name_format'] ?? '', 'split'); ?>>
            <?php echo esc_html__('First Name + Last Name (two fields)', 'one-click-order'); ?>
        </label>
    </div>

    <div class="settings-field-row">
        <h4 style="visibility: hidden;">.</h4>
       
    </div>

    <div class="settings-field-row name-row-full">
        <h4><?php esc_html_e('Full Name', 'one-click-order'); ?></h4>
        <div class="checkbox-group">
            <label>
                <input type="checkbox" name="oneclickorder_settings[full_name_enabled]" value="1" <?php checked($settings['full_name_enabled'] ?? '', 1); ?>>
                <?php esc_html_e('Enable', 'one-click-order'); ?>
            </label>
            <label>
                <input type="checkbox" name="oneclickorder_settings[full_name_required]" value="1" <?php checked($settings['full_name_required'] ?? '', 1); ?>>
                <?php esc_html_e('Required', 'one-click-order'); ?>
            </label>
        </div>
    </div>

    <div class="settings-field-row name-row-split">
        <h4><?php esc_html_e('First Name', 'one-click-order'); ?></h4>
       <div class="checkbox-group checkbox-inline">
    <label>
        <input type="checkbox" name="oneclickorder_settings[first_name_enabled]" value="1" <?php checked($settings['first_name_enabled'] ?? '', 1); ?>>
        <?php esc_html_e('Enable', 'one-click-order'); ?>
    </label>
    <label>
        <input type="checkbox" name="oneclickorder_settings[first_name_required]" value="1" <?php checked($settings['first_name_required'] ?? '', 1); ?>>
        <?php esc_html_e('Required', 'one-click-order'); ?>
    </label>
</div>

    </div>

    <div class="settings-field-row name-row-split">
        <h4><?php esc_html_e('Last Name', 'one-click-order'); ?></h4>
        <div class="checkbox-group">
            <label>
                <input type="checkbox" name="oneclickorder_settings[last_name_enabled]" value="1" <?php checked($settings['last_name_enabled'] ?? '', 1); ?>>
                <?php esc_html_e('Enable', 'one-click-order'); ?>
            </label>
            <label>
                <input type="checkbox" name="oneclickorder_settings[last_name_required]" value="1" <?php checked($settings['last_name_required'] ?? '', 1); ?>>
                <?php esc_html_e('Required', 'one-click-order'); ?>
            </label>
        </div>
    </div>
</div>

<!-- Address Field Display -->
<div class="oneclickorder-settings-block online-payment-compact-row">
    <h2><?php echo esc_html__('Address Field Display', 'one-click-order'); ?></h2>
    <div class="oneclickorder-settings-group">
        <label style="margin-right: 28px;">
            <input type="radio" name="oneclickorder_settings[address_format]" value="full" <?php checked($settings['address_format'] ?? '', 'full'); ?>>
            <?php echo esc_html__('Full Address (single field)', 'one-click-order'); ?>
        </label>
        <label>
            <input type="radio" name="oneclickorder_settings[address_format]" value="split" <?php checked($settings['address_format'] ?? '', 'split'); ?>>
            <?php echo esc_html__('Street + Apartment/Suite (two fields)', 'one-click-order'); ?>
        </label>
    </div>




    <div class="settings-field-row address-row-full">
        <h4><?php esc_html_e('Full Address', 'one-click-order'); ?></h4>
        <div class="checkbox-group">
            <label>
                <input type="checkbox" name="oneclickorder_settings[full_address_enabled]" value="1" <?php checked($settings['full_address_enabled'] ?? '', 1); ?>>
                <?php esc_html_e('Enable', 'one-click-order'); ?>
            </label>
            <label>
                <input type="checkbox" name="oneclickorder_settings[full_address_required]" value="1" <?php checked($settings['full_address_required'] ?? '', 1); ?>>
                <?php esc_html_e('Required', 'one-click-order'); ?>
            </label>
        </div>
    </div>

    <div class="settings-field-row address-row-split">
        <h4><?php esc_html_e('Street Address', 'one-click-order'); ?></h4>
        <div class="checkbox-group">
            <label>
                <input type="checkbox" name="oneclickorder_settings[street_enabled]" value="1" <?php checked($settings['street_enabled'] ?? '', 1); ?>>
                <?php esc_html_e('Enable', 'one-click-order'); ?>
            </label>
            <label>
                <input type="checkbox" name="oneclickorder_settings[street_required]" value="1" <?php checked($settings['street_required'] ?? '', 1); ?>>
                <?php esc_html_e('Required', 'one-click-order'); ?>
            </label>
        </div>
    </div>

    <div class="settings-field-row address-row-split">
        <h4><?php esc_html_e('Apartment / Suite / Unit', 'one-click-order'); ?></h4>
        <div class="checkbox-group">
            <label>
                <input type="checkbox" name="oneclickorder_settings[apartment_enabled]" value="1" <?php checked($settings['apartment_enabled'] ?? '', 1); ?>>
                <?php esc_html_e('Enable', 'one-click-order'); ?>
            </label>
            <label>
                <input type="checkbox" name="oneclickorder_settings[apartment_required]" value="1" <?php checked($settings['apartment_required'] ?? '', 1); ?>>
                <?php esc_html_e('Required', 'one-click-order'); ?>
            </label>
        </div>
    </div>
</div>




            <!-- All other fields (vertical stack, as previous) -->
            <div class="oneclickorder-settings-block online-payment-compact-row">
                <h2><?php echo esc_html__('Other Order Form Fields', 'one-click-order'); ?></h2>
                <?php foreach ($other_fields as $field => $label): ?>
                    <div class="settings-field-row">
                        <h4><?php echo esc_html($label); ?></h4>
                        <div class="checkbox-group">
                            <label>
                                <input type="checkbox" name="oneclickorder_settings[<?php echo esc_attr($field); ?>_enabled]" value="1" <?php checked($settings[$field . '_enabled'] ?? '', 1); ?>>
                                <?php echo esc_html__('Enable', 'one-click-order'); ?>
                            </label>
                            <label>
                                <input type="checkbox" name="oneclickorder_settings[<?php echo esc_attr($field); ?>_required]" value="1" <?php checked($settings[$field . '_required'] ?? '', 1); ?>>
                                <?php echo esc_html__('Required', 'one-click-order'); ?>
                            </label>
                        </div>
                    </div>
                   
                <?php endforeach; ?>
            </div>

            <!-- Additional Info (Admin Only) -->
            <div class="oneclickorder-settings-block oneclickorder-admin-message-block">
                <h2><?php echo esc_html__('Additional Info (Admin Only)', 'one-click-order'); ?></h2>
                <p class="description"><?php echo esc_html__('Enter a message or special instructions for customers. This will appear as info text above the order form (not as a user input field).', 'one-click-order'); ?></p>
                <textarea name="oneclickorder_settings[admin_message]" rows="3" class="oneclickorder-admin-message-textarea"><?php echo esc_textarea($settings['admin_message'] ?? ''); ?></textarea>
            </div>
                   
            <!-- WhatsApp Button Settings -->
            <div class="oneclickorder-settings-block oneclickorder-whatsapp-settings-block">
                <h2><?php echo esc_html__('WhatsApp Button Settings', 'one-click-order'); ?></h2>
                <p class="description"><?php echo esc_html__('Enable a Contact on WhatsApp button on the thank you page, and enter the WhatsApp number (in international format, e.g., 923xxxxxxxxx).', 'one-click-order'); ?></p>
                <div class="oneclickorder-whatsapp-settings-fields">
                    <label>
                        <input type="checkbox" name="oneclickorder_settings[enable_whatsapp_button]" value="1" <?php checked($settings['enable_whatsapp_button'] ?? '', 1); ?>>
                        <?php echo esc_html__('Show WhatsApp Button', 'one-click-order'); ?>
                    </label>
                    <input type="text"
                        name="oneclickorder_settings[whatsapp_number]"
                        value="<?php echo esc_attr($settings['whatsapp_number'] ?? ''); ?>"
                        placeholder="<?php echo esc_attr__('WhatsApp Number (e.g., 923001234567)', 'one-click-order'); ?>"
                        class="oneclickorder-input-text"
                        style="max-width:260px;">
                </div>
            </div>
            <!-- Buy Now Button Settings -->
            <div class="oneclickorder-settings-block">
                <h2><?php echo esc_html__('Buy Now Button Settings', 'one-click-order'); ?></h2>
                <p>
                    <label>
                        <?php echo esc_html__('Custom Button Text:', 'one-click-order'); ?>
                        <input type="text" name="oneclickorder_settings[buy_now_text]" value="<?php echo esc_attr($settings['buy_now_text'] ?? 'Buy Now'); ?>" class="oneclickorder-input-text">
                    </label>
                </p>
                <hr>
                <h3><?php echo esc_html__('Product Page Button', 'one-click-order'); ?></h3>
                <p>
                    <label>
                        <?php echo esc_html__('Choose Placement:', 'one-click-order'); ?>
                        <select name="oneclickorder_settings[button_placement]" class="oneclickorder-input-text">
                            <option value="none" <?php selected($settings['button_placement'] ?? '', 'none'); ?>><?php echo esc_html__('Don\'t Show', 'one-click-order'); ?></option>
                            <option value="woocommerce_before_add_to_cart_button" <?php selected($settings['button_placement'] ?? '', 'woocommerce_before_add_to_cart_button'); ?>><?php echo esc_html__('Before Add to Cart Button', 'one-click-order'); ?></option>
                            <option value="woocommerce_after_add_to_cart_button" <?php selected($settings['button_placement'] ?? '', 'woocommerce_after_add_to_cart_button'); ?>><?php echo esc_html__('After Add to Cart Button', 'one-click-order'); ?></option>
                            <option value="woocommerce_single_product_summary" <?php selected($settings['button_placement'] ?? '', 'woocommerce_single_product_summary'); ?>><?php echo esc_html__('Inside Product Summary', 'one-click-order'); ?></option>
                        </select>
                    </label>
                </p>
            </div>

            <!-- Pro Features UI (locked) -->
            <div class="oneclickorder-settings-block oneclickorder-pro-features-block">
                <h2><?php echo esc_html__('Premium Features', 'one-click-order'); ?></h2>
                <?php
                $locked_features = [
                    ['Custom Button Colors', 'fa-palette'],
                    ['Order Form Coloring', 'fa-fill-drip'],
                    ['Thank You Page Coloring', 'fa-smile'],
                    ['Dedicated Online Orders Panel', 'fa-table'],
                    ['Upload Payment Receipt', 'fa-file-upload'],
                    ['Export Orders to CSV / PDF', 'fa-file-export'],
                    ['Filter Orders by Status', 'fa-filter'],
                    ['Smart Order Status Control + Activity Logs', 'fa-exchange-alt'],
                    ['Visual Analytics Dashboard', 'fa-chart-line'],
                    ['Cash on Delivery & Online Payment Options', 'fa-credit-card'],
                    ['Custom Wallet & Manual Payment Setup', 'fa-wallet'],
                    ['Sticky “Buy Now” Button with Positioning Options', 'fa-thumbtack'],
                    ['Floating Buy Button with Full Position Control', 'fa-location-arrow'],
                    ['Attention-Grabbing Button Animations', 'fa-magic'],
                ];
                foreach ($locked_features as $feature) : ?>
                    <div class="oneclickorder-pro-feature-row">
                        <span class="oneclickorder-pro-feature-label"><?php echo esc_html($feature[0]); ?></span>
                        <button type="button" class="oneclickorder-upgrade-modal-trigger pro-badge" data-feature="<?php echo esc_attr($feature[0]); ?>">
                            <?php echo esc_html__('Pro', 'one-click-order'); ?>
                        </button>
                    </div>
                <?php endforeach; ?>
            </div>

<div class="oneclickorder-settings-actions-row">
    <?php submit_button(__('Save Changes', 'one-click-order'), 'primary', 'submit', false); ?>
</div>
<div class="oneclickorder-settings-actions-row">
    <button type="button" class="oneclickorder-upgrade-modal-trigger button button-primary oneclickorder-upgrade-btn">
        <?php echo esc_html__('Upgrade to Pro', 'one-click-order'); ?>
    </button>
</div>


 </form>
    </div> <!-- End .oneclickorder-settings-wrapper -->

    <!-- Modal Markup (hidden, shown via JS on .oneclickorder-upgrade-modal-trigger click) -->
    <div id="oneclickorder-upgrade-modal" class="oneclickorder-modal">
        <div class="oneclickorder-modal-content">
            <span class="oneclickorder-modal-close">&times;</span>
            <h2><?php echo esc_html__('Unlock with Pro', 'one-click-order'); ?></h2>
            <p><?php echo esc_html__('This feature is available in the Pro plan. Upgrade to unlock:', 'one-click-order'); ?></p>
            <div class="oneclickorder-pro-actions">
                <a href="<?php echo esc_url(defined('ONECLICKORDER_PRO_URL') ? ONECLICKORDER_PRO_URL : '#'); ?>" class="button button-primary" target="_blank" rel="noopener"><?php echo esc_html__('Upgrade to Pro', 'one-click-order'); ?></a>
                <a href="<?php echo esc_url(admin_url('admin.php?page=oneclickorder-compare-plans')); ?>" class="button" target="_blank" rel="noopener"><?php echo esc_html__('Compare Plans', 'one-click-order'); ?></a>
            </div>
        </div>
    </div>
    <?php
}
?>
