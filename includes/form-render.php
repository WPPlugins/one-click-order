<?php
/**
 * @package One Click Order
 * @author PluginNest
 * @copyright (c) PluginNest
 * @license https://www.gnu.org/licenses/gpl-2.0.html GPL-2.0+
 */

if (!defined('ABSPATH')) exit;

function oneclickorder_render_order_form($atts) {
    ob_start();

    $settings = get_option('oneclickorder_settings', []);
    $currency_symbol = get_woocommerce_currency_symbol();
    // Nonce check for POST
    if (isset($_POST['oneclickorder_submit'])) {
        $nonce = isset($_POST['oneclickorder_form_nonce']) ? sanitize_text_field(wp_unslash($_POST['oneclickorder_form_nonce'])) : '';
        if (!wp_verify_nonce($nonce, 'oneclickorder_form_action')) {
            return '<p style="color:red;">' . esc_html__('Security verification failed. Please refresh and try again.', 'one-click-order') . '</p>';
        }
    }

    // Nonce check for thank you page, etc.
    $needs_nonce = false;
    if (
        (isset($_GET['oneclickorder_success']) && sanitize_text_field(wp_unslash($_GET['oneclickorder_success'])) === '1')
        || isset($_GET['details'])
        || isset($_GET['order'])
    ) {
        $needs_nonce = true;
    }

    if ($needs_nonce) {
        $nonce_get = isset($_GET['oneclickorder_nonce']) ? sanitize_text_field(wp_unslash($_GET['oneclickorder_nonce'])) : '';
        if (!$nonce_get || !wp_verify_nonce($nonce_get, 'oneclickorder_frontend_action')) {
            return '<p style="color:red;">' . esc_html__('Security verification failed. Please refresh and try again.', 'one-click-order') . '</p>';
        }
    }

    // Product lookup logic
    $product_id = 0;
    if (!empty($_GET['oneclickorder_pid'])) {
        $product_id = absint(sanitize_text_field(wp_unslash($_GET['oneclickorder_pid'])));
    } elseif (!empty($atts['product'])) {
        $product_id = absint($atts['product']);
    } else {
        $current_post = get_post();
        if ($current_post && get_post_type($current_post) === 'product') {
            $product_id = $current_post->ID;
        }
    }

    $product = wc_get_product($product_id);

    if (!$product || !$product->exists()) {
        return '<p style="color:red;">' . esc_html__('❌ No product context available.', 'one-click-order') . '</p>';
    }

    // Detect quantity and which product to use for summary (variation or parent)
    $qty_default = 1;
    if (isset($_GET['oneclickorder_qty'])) {
        $qty_default = max(1, intval(sanitize_text_field(wp_unslash($_GET['oneclickorder_qty']))));
    }

    $variation_id = isset($_GET['oneclickorder_variation_id']) ? absint($_GET['oneclickorder_variation_id']) : 0;
    $variation = ($variation_id) ? wc_get_product($variation_id) : false;

    // Gather additional data for variable/grouped
    $variation_attrs = [];
    foreach ($_GET as $key => $value) {
        if (strpos($key, 'attribute_') === 0) {
            $variation_attrs[$key] = sanitize_text_field(wp_unslash($value));
        }
    }

    $grouped_data = [];
    if (isset($_GET['oneclickorder_grouped'])) {
        $grouped_raw = isset($_GET['oneclickorder_grouped']) ? sanitize_textarea_field(wp_unslash($_GET['oneclickorder_grouped'])) : '';
$grouped_data = json_decode($grouped_raw, true);

if (json_last_error() !== JSON_ERROR_NONE) {
    $grouped_data = [];
}
        if (!is_array($grouped_data)) $grouped_data = [];
    }

    // Thank You Page Logic (Show correct variable price and attributes)
    if (isset($_GET['oneclickorder_success']) && sanitize_text_field(wp_unslash($_GET['oneclickorder_success'])) === '1') {
        $shipping = 0;
        $tax = 0;
        $total = 0;

        $products_summary = [];
        $total_products_cost = 0;
        $order_id = !empty($_GET['order']) ? intval(sanitize_text_field(wp_unslash($_GET['order']))) : 0;

        // GROUPED PRODUCTS
        if (!empty($grouped_data)) {
            foreach ($grouped_data as $child_id => $child_qty) {
                $child = wc_get_product($child_id);
                if ($child && $child_qty > 0) {
                    $price = floatval($child->get_price());
                    $row_total = $price * $child_qty;
                    $products_summary[] = [
                        'title' => $child->get_name(),
                        'qty' => $child_qty,
                        'price' => $price,
                        'row_total' => $row_total,
                        'type' => $child->get_type()
                    ];
                    $total_products_cost += $row_total;
                }
            }
            $product_title = $product->get_name() . ' (Grouped)';
        }
        // VARIATION PRODUCTS (including variable)
        elseif ($variation && $variation->exists()) {
            $product_title = $variation->get_name();
            $product_price = floatval($variation->get_price());
            $qty = $qty_default;

            // Show attributes ONLY from variation object (always accurate)
            $variation_display_attrs = [];
            $variation_wc_attrs = $variation->get_attributes();

            foreach ($variation_wc_attrs as $attr_key => $attr_val) {
                $param_key = 'attribute_' . str_replace('pa_', '', $attr_key);
                $attr_label = wc_attribute_label($attr_key);
                $attr_val_final = isset($_GET[$param_key]) ? sanitize_text_field(wp_unslash($_GET[$param_key])) : $attr_val;
                $variation_display_attrs[$attr_label] = $attr_val_final;
            }

            $products_summary[] = [
                'title' => $product_title,
                'qty' => $qty,
                'price' => $product_price,
                'row_total' => $product_price * $qty,
                'type' => $variation->get_type(),
                'attributes' => $variation_display_attrs
            ];
            $total_products_cost += $product_price * $qty;
        }
        // SIMPLE AND OTHER PRODUCTS
        else {
            $product_title = $product->get_name();
            $product_price = floatval($product->get_price());
            $products_summary[] = [
                'title' => $product_title,
                'qty' => $qty_default,
                'price' => $product_price,
                'row_total' => $product_price * $qty_default,
                'type' => $product->get_type()
            ];
            $total_products_cost += $product_price * $qty_default;
        }

        // Shipping/tax from WC order if available (do not touch this logic)
        if ($order_id) {
            $order = wc_get_order($order_id);
            if ($order) {
                foreach ($order->get_shipping_methods() as $item) {
                    $shipping += $item->get_total();
                }
                $tax = $order->get_total_tax();
                $total = $order->get_total();
            }
        } else {
            $total = $total_products_cost;
        }

        // Output Thank You box
        echo '<div class="oneclickorder-thankyou-box">';
        echo '<div class="oneclickorder-check-icon animated"></div>';
        echo '<h2 class="oneclickorder-thankyou-heading">' . esc_html__('Thank you for your order!', 'one-click-order') . '</h2>';
        echo '<div class="oneclickorder-summary-wrapper">';

        // Product summary
        echo '<div class="oneclickorder-summary-box">';
        echo '<h3>' . esc_html__('🛍 Product Details', 'one-click-order') . '</h3>';
        // Order Number
        if ($order_id) {
            echo '<p><strong>' . esc_html__('Order No:', 'one-click-order') . '</strong> #' . esc_html($order_id) . '</p>';
        }
        foreach ($products_summary as $item) {
            echo '<p><strong>' . esc_html__('Product:', 'one-click-order') . '</strong> ' . esc_html($item['title']) . '</p>';

            // Show variable attributes if they exist and are non-empty
            if (!empty($item['attributes']) && is_array($item['attributes'])) {
                foreach ($item['attributes'] as $attr => $val) {
                    echo '<p style="margin-left:20px;"><em>' . esc_html($attr) . ': ' . esc_html($val) . '</em></p>';
                }
            }

            echo '<p><strong>' . esc_html__('Quantity:', 'one-click-order') . '</strong> ' . esc_html($item['qty']) . '</p>';
        }
        echo '</div>';

        // Billing summary
        echo '<div class="oneclickorder-summary-box">';
        echo '<h3>' . esc_html__('💵 Billing Summary', 'one-click-order') . '</h3>';
        // Show unit price (if single product/variation)
        if (count($products_summary) === 1) {
        echo '<p><strong>' . esc_html__('Unit Price:', 'one-click-order') . '</strong> ' . esc_html($currency_symbol . ' ' . number_format($products_summary[0]['price'])) . '</p>';
        }
        echo '<p><strong>' . esc_html__('Product Total:', 'one-click-order') . '</strong> ' . esc_html($currency_symbol . ' ' . number_format($total_products_cost)) . '</p>';
        echo '<p><strong>' . esc_html__('Shipping:', 'one-click-order') . '</strong> ' . esc_html($currency_symbol . ' ' . number_format($shipping)) . '</p>';
        echo '<p><strong>' . esc_html__('Tax:', 'one-click-order') . '</strong> ' . esc_html($currency_symbol . ' ' . number_format($tax)) . '</p>';
        echo '<p><strong>' . esc_html__('Total Payable:', 'one-click-order') . '</strong> <strong>' . esc_html($currency_symbol . ' ' . number_format($total)) . '</strong></p>';
        echo '</div>';

        // Customer Info
        echo '<div class="oneclickorder-summary-box">';
        echo '<h3>' . esc_html__('👤 Customer Info', 'one-click-order') . '</h3>';
        if (!empty($_GET['details'])) {
            $json = base64_decode(sanitize_text_field(wp_unslash($_GET['details'])));
            $fields = json_decode($json, true);
            if (is_array($fields)) {
                $all_fields = [
                    'full_name' => ['label' => esc_html__('Full Name', 'one-click-order')],
                    'first_name' => ['label' => esc_html__('First Name', 'one-click-order')],
                    'last_name' => ['label' => esc_html__('Last Name', 'one-click-order')],
                    'phone' => ['label' => esc_html__('Phone Number', 'one-click-order')],
                    'email' => ['label' => esc_html__('Email', 'one-click-order')],
                    'country' => ['label' => esc_html__('Country / Region', 'one-click-order')],
                    'city' => ['label' => esc_html__('City', 'one-click-order')],
                    'state' => ['label' => esc_html__('State / Province', 'one-click-order')],
                    'company' => ['label' => esc_html__('Company Name', 'one-click-order')],
                    'zip' => ['label' => esc_html__('ZIP / Postal Code', 'one-click-order')],
                    'order_notes' => ['label' => esc_html__('Order Notes', 'one-click-order')],
                    'full_address' => ['label' => esc_html__('Full Address', 'one-click-order')],
                    'street' => ['label' => esc_html__('Street Address', 'one-click-order')],
                    'apartment' => ['label' => esc_html__('Apartment / Suite / Unit', 'one-click-order')],
                ];
                foreach ($all_fields as $key => $field) {
                    if (isset($fields[$key]) && !empty($fields[$key])) {
                        echo '<p><strong>' . esc_html($field['label']) . ':</strong> ' . esc_html($fields[$key]) . '</p>';
                    }
                }
            }
        }
        echo '</div>';

        // Action buttons
        echo '<div class="oneclickorder-buttons-row">';
        echo '<a href="' . esc_url(wc_get_page_permalink('shop')) . '" class="oneclickorder-shop-button">' . esc_html__('Continue Shopping', 'one-click-order') . '</a>';

        if (!empty($settings['enable_whatsapp_button']) && !empty($settings['whatsapp_number'])) {
            $whatsapp_number = preg_replace('/[^0-9]/', '', $settings['whatsapp_number']);
            $whatsapp_url = 'https://wa.me/' . $whatsapp_number;
            echo '<a href="' . esc_url($whatsapp_url) . '" target="_blank" rel="noopener" class="oneclickorder-whatsapp-button">';
            echo esc_html__('Contact on WhatsApp', 'one-click-order');
            echo '</a>';
        }
        echo '</div>';
        echo '</div>'; // .oneclickorder-summary-wrapper
        echo '</div>'; // .oneclickorder-thankyou-box

        return ob_get_clean();
    }
    ?>

    <form method="post" class="oneclickorder-order-form">
        <?php wp_nonce_field('oneclickorder_form_action', 'oneclickorder_form_nonce'); ?>
        <input type="hidden" name="oneclickorder_product_id" value="<?php echo esc_attr($product_id); ?>">

        <?php
        // --- Key Fix: Output hidden fields for all variation/grouped/qty data inside form ---
        if (!empty($variation_attrs)) {
            foreach ($variation_attrs as $key => $val) {
                echo '<input type="hidden" name="' . esc_attr($key) . '" value="' . esc_attr($val) . '">';
            }
        }
        if ($variation_id) {
            echo '<input type="hidden" name="oneclickorder_variation_id" value="' . esc_attr($variation_id) . '">';
        }
        if ($qty_default) {
            echo '<input type="hidden" name="oneclickorder_qty" value="' . esc_attr($qty_default) . '">';
        }
        if (!empty($grouped_data)) {
            echo '<input type="hidden" name="oneclickorder_grouped" value="' . esc_attr(json_encode($grouped_data)) . '">';
        }
        ?>

        <h2 class="form-heading"><?php echo esc_html__('Customer Details', 'one-click-order'); ?></h2>

        <?php
        // Name fields block
        $name_format = $settings['name_format'] ?? 'full'; // 'full' or 'split'
        $all_fields = [
            'full_name' => ['label' => esc_html__('Full Name', 'one-click-order'), 'enabled' => !empty($settings['full_name_enabled']), 'required' => !empty($settings['full_name_required']), 'type' => 'text', 'group' => 'name'],
            'first_name' => ['label' => esc_html__('First Name', 'one-click-order'), 'enabled' => !empty($settings['first_name_enabled']), 'required' => !empty($settings['first_name_required']), 'type' => 'text', 'group' => 'name'],
            'last_name' => ['label' => esc_html__('Last Name', 'one-click-order'), 'enabled' => !empty($settings['last_name_enabled']), 'required' => !empty($settings['last_name_required']), 'type' => 'text', 'group' => 'name'],
            'phone' => ['label' => esc_html__('Phone Number', 'one-click-order'), 'enabled' => !empty($settings['phone_enabled']), 'required' => !empty($settings['phone_required']), 'type' => 'tel', 'pattern' => '^\+?[0-9\s\-().]{7,20}$', 'group' => 'contact'],
            'email' => ['label' => esc_html__('Email', 'one-click-order'), 'enabled' => !empty($settings['email_enabled']), 'required' => !empty($settings['email_required']), 'type' => 'email', 'group' => 'contact'],
            'country' => ['label' => esc_html__('Country / Region', 'one-click-order'), 'enabled' => !empty($settings['country_enabled']), 'required' => !empty($settings['country_required']), 'type' => 'text', 'group' => 'contact'],
            'city' => ['label' => esc_html__('City', 'one-click-order'), 'enabled' => !empty($settings['city_enabled']), 'required' => !empty($settings['city_required']), 'type' => 'text', 'group' => 'contact'],
            'state' => ['label' => esc_html__('State / Province', 'one-click-order'), 'enabled' => !empty($settings['state_enabled']), 'required' => !empty($settings['state_required']), 'type' => 'text', 'group' => 'contact'],
            'company' => ['label' => esc_html__('Company Name', 'one-click-order'), 'enabled' => !empty($settings['company_enabled']), 'required' => !empty($settings['company_required']), 'type' => 'text', 'group' => 'contact'],
            'zip' => ['label' => esc_html__('ZIP / Postal Code', 'one-click-order'), 'enabled' => !empty($settings['zip_enabled']), 'required' => !empty($settings['zip_required']), 'type' => 'text', 'group' => 'contact'],
            'order_notes' => ['label' => esc_html__('Order Notes', 'one-click-order'), 'enabled' => !empty($settings['order_notes_enabled']), 'required' => !empty($settings['order_notes_required']), 'type' => 'text', 'group' => 'contact'],
            'full_address' => ['label' => esc_html__('Full Address', 'one-click-order'), 'enabled' => !empty($settings['full_address_enabled']), 'required' => !empty($settings['full_address_required']), 'type' => 'text', 'group' => 'address'],
            'street' => ['label' => esc_html__('Street Address', 'one-click-order'), 'enabled' => !empty($settings['street_enabled']), 'required' => !empty($settings['street_required']), 'type' => 'text', 'group' => 'address'],
            'apartment' => ['label' => esc_html__('Apartment / Suite / Unit', 'one-click-order'), 'enabled' => !empty($settings['apartment_enabled']), 'required' => !empty($settings['apartment_required']), 'type' => 'text', 'group' => 'address'],
        ];
        if ($name_format === 'full' && $all_fields['full_name']['enabled']) {
            ?>
            <p>
                <input
                    type="text"
                    name="oneclickorder_full_name"
                    placeholder="<?php echo esc_attr($all_fields['full_name']['label']); ?>"
                    <?php if ($all_fields['full_name']['required']) echo ' required'; ?>
                >
            </p>
            <?php
        } elseif ($name_format === 'split') {
            if ($all_fields['first_name']['enabled']) { ?>
                <p>
                    <input
                        type="text"
                        name="oneclickorder_first_name"
                        placeholder="<?php echo esc_attr($all_fields['first_name']['label']); ?>"
                        <?php if ($all_fields['first_name']['required']) echo ' required'; ?>
                    >
                </p>
            <?php }
            if ($all_fields['last_name']['enabled']) { ?>
                <p>
                    <input
                        type="text"
                        name="oneclickorder_last_name"
                        placeholder="<?php echo esc_attr($all_fields['last_name']['label']); ?>"
                        <?php if ($all_fields['last_name']['required']) echo ' required'; ?>
                    >
                </p>
            <?php }
        }

        // Other fields
        foreach (['phone', 'email', 'country', 'city', 'state', 'company', 'zip', 'order_notes'] as $key) {
            if ($all_fields[$key]['enabled']) {
                $type = $all_fields[$key]['type'];
                $pattern = isset($all_fields[$key]['pattern']) ? ' pattern="' . esc_attr($all_fields[$key]['pattern']) . '"' : '';
                ?>
                <p>
                    <input
                        type="<?php echo esc_attr($type); ?>"
                        name="oneclickorder_<?php echo esc_attr($key); ?>"
                        placeholder="<?php echo esc_attr($all_fields[$key]['label']); ?>"
                        <?php if ($all_fields[$key]['required']) echo ' required'; ?>
                       <?php if (!empty($pattern)) echo esc_html($pattern); ?>
                    >
                </p>
                <?php
            }
        }

        // Address fields block
        $address_format = $settings['address_format'] ?? 'split'; // 'full' or 'split'
        if ($address_format === 'full' && $all_fields['full_address']['enabled']) { ?>
            <p>
                <input
                    type="text"
                    name="oneclickorder_full_address"
                    placeholder="<?php echo esc_attr($all_fields['full_address']['label']); ?>"
                    <?php if ($all_fields['full_address']['required']) echo ' required'; ?>
                >
            </p>
        <?php } elseif ($address_format === 'split') {
            if ($all_fields['street']['enabled']) { ?>
                <p>
                    <input
                        type="text"
                        name="oneclickorder_street"
                        placeholder="<?php echo esc_attr($all_fields['street']['label']); ?>"
                        <?php if ($all_fields['street']['required']) echo ' required'; ?>
                    >
                </p>
            <?php }
            if ($all_fields['apartment']['enabled']) { ?>
                <p>
                    <input
                        type="text"
                        name="oneclickorder_apartment"
                        placeholder="<?php echo esc_attr($all_fields['apartment']['label']); ?>"
                        <?php if ($all_fields['apartment']['required']) echo ' required'; ?>
                    >
                </p>
            <?php }
        } ?>

        <?php if (!empty($settings['admin_message'])) : ?>
            <hr class="oneclickorder-divider">
            <div class="oneclickorder-admin-message">
                <?php echo nl2br(esc_html($settings['admin_message'])); ?>
            </div>
        <?php endif; ?>

        <p class="full">
            <button type="submit" name="oneclickorder_submit">🛒 <?php echo esc_html__('Buy Now', 'one-click-order'); ?></button>
        </p>
    </form>
    <?php
    return ob_get_clean();
}
?>
