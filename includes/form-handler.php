<?php
/**
 * @package One Click Order
 * @author PluginNest
 * @copyright (c) PluginNest
 * @license https://www.gnu.org/licenses/gpl-2.0.html GPL-2.0+
 */

if (!defined('ABSPATH')) exit; // Exit if accessed directly
if (!function_exists('oneclickorder_handle_order_form_submission')) {
    function oneclickorder_handle_order_form_submission() {
        if (!isset($_POST['oneclickorder_submit'])) return;

        // NONCE check for POST submission
        if (
            !isset($_POST['oneclickorder_form_nonce']) ||
            !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['oneclickorder_form_nonce'])), 'oneclickorder_form_action')
        ) {
            wp_die(esc_html__('Security verification failed. Please refresh and try again.', 'one-click-order'));
        }

        $settings   = get_option('oneclickorder_settings', []);
        $product_id = isset($_POST['oneclickorder_product_id']) ? intval($_POST['oneclickorder_product_id']) : 0;

        // DYNAMIC: Quantity is taken from POST (sent by frontend/JS)
        if (isset($_GET['oneclickorder_qty'])) {
            $qty = max(1, intval($_GET['oneclickorder_qty']));
        } elseif (isset($_POST['oneclickorder_qty'])) {
            $qty = max(1, intval($_POST['oneclickorder_qty']));
        } else {
            $qty = 1;
        }

        $product = wc_get_product($product_id);
        if (!$product || !$product->exists()) return;

        $product_type = $product->get_type();
        $product_title = $product->get_name();

        // Field group logic from settings
        $name_format    = $settings['name_format'] ?? 'full';  // 'full' or 'split'
        $address_format = $settings['address_format'] ?? 'split'; // 'full' or 'split'

        // Extract all possible fields, default to empty if not enabled
        $full_name  = (!empty($settings['full_name_enabled']) && $name_format === 'full')
            ? (isset($_POST['oneclickorder_full_name']) ? sanitize_text_field(wp_unslash($_POST['oneclickorder_full_name'])) : '')
            : '';
        $first_name = (!empty($settings['first_name_enabled']) && $name_format === 'split')
            ? (isset($_POST['oneclickorder_first_name']) ? sanitize_text_field(wp_unslash($_POST['oneclickorder_first_name'])) : '')
            : '';
        $last_name = (!empty($settings['last_name_enabled']) && $name_format === 'split')
            ? (isset($_POST['oneclickorder_last_name']) ? sanitize_text_field(wp_unslash($_POST['oneclickorder_last_name'])) : '')
            : '';

        // Standard fields (phone, email, etc.)
        $phone        = !empty($settings['phone_enabled'])        ? (isset($_POST['oneclickorder_phone'])        ? sanitize_text_field(wp_unslash($_POST['oneclickorder_phone']))        : '') : '';
        $email        = !empty($settings['email_enabled'])        ? (isset($_POST['oneclickorder_email'])        ? sanitize_email(wp_unslash($_POST['oneclickorder_email']))             : '') : '';
        $country      = !empty($settings['country_enabled'])      ? (isset($_POST['oneclickorder_country'])      ? sanitize_text_field(wp_unslash($_POST['oneclickorder_country']))      : '') : '';
        $city         = !empty($settings['city_enabled'])         ? (isset($_POST['oneclickorder_city'])         ? sanitize_text_field(wp_unslash($_POST['oneclickorder_city']))         : '') : '';
        $state        = !empty($settings['state_enabled'])        ? (isset($_POST['oneclickorder_state'])        ? sanitize_text_field(wp_unslash($_POST['oneclickorder_state']))        : '') : '';
        $company      = !empty($settings['company_enabled'])      ? (isset($_POST['oneclickorder_company'])      ? sanitize_text_field(wp_unslash($_POST['oneclickorder_company']))      : '') : '';
        $zip          = !empty($settings['zip_enabled'])          ? (isset($_POST['oneclickorder_zip'])          ? sanitize_text_field(wp_unslash($_POST['oneclickorder_zip']))          : '') : '';
        $order_notes  = !empty($settings['order_notes_enabled'])  ? (isset($_POST['oneclickorder_order_notes'])  ? sanitize_textarea_field(wp_unslash($_POST['oneclickorder_order_notes'])) : '') : '';

        // Address fields
        $full_address = (!empty($settings['full_address_enabled']) && $address_format === 'full')
            ? (isset($_POST['oneclickorder_full_address']) ? sanitize_textarea_field(wp_unslash($_POST['oneclickorder_full_address'])) : '')
            : '';
        $street      = (!empty($settings['street_enabled']) && $address_format === 'split')
            ? (isset($_POST['oneclickorder_street']) ? sanitize_text_field(wp_unslash($_POST['oneclickorder_street'])) : '')
            : '';
        $apartment   = (!empty($settings['apartment_enabled']) && $address_format === 'split')
            ? (isset($_POST['oneclickorder_apartment']) ? sanitize_textarea_field(wp_unslash($_POST['oneclickorder_apartment'])) : '')
            : '';

        // Create clean_fields for logging/emails (match settings/labels order)
        $clean_fields = [
            'full_name'   => $full_name,
            'first_name'  => $first_name,
            'last_name'   => $last_name,
            'phone'       => $phone,
            'email'       => $email,
            'country'     => $country,
            'city'        => $city,
            'state'       => $state,
            'company'     => $company,
            'zip'         => $zip,
            'order_notes' => $order_notes,
            'full_address'=> $full_address,
            'street'      => $street,
            'apartment'   => $apartment
        ];

        // Build details string (for email/log)
        $details = '';
        foreach ($clean_fields as $field => $val) {
            if (!empty($val)) {
                $label = $settings[$field . '_label'] ?? ucwords(str_replace('_', ' ', $field));
                $details .= "{$label}: " . $val . "\n";
            }
        }

        // Map Woo address fields
        $address = [
            'first_name' => '',
            'last_name'  => '',
            'company'    => $company,
            'email'      => $email,
            'phone'      => $phone,
            'address_1'  => '',
            'address_2'  => '',
            'city'       => $city,
            'state'      => $state,
            'postcode'   => $zip,
            'country'    => $country ?: 'PK', // fallback
        ];

        // Name mapping (split or full)
        if ($name_format === 'full' && $full_name) {
            $parts = preg_split('/\s+/', trim($full_name), 2);
            $address['first_name'] = $parts[0] ?? '';
            $address['last_name']  = $parts[1] ?? '';
        } else {
            $address['first_name'] = $first_name;
            $address['last_name']  = $last_name;
        }

        // Address mapping (split or full)
        if ($address_format === 'full') {
            $address['address_1'] = $full_address;
            $address['address_2'] = '';
        } else {
            $address['address_1'] = $street;
            $address['address_2'] = $apartment;
        }

        // ------------- PRODUCT ADDITION LOGIC -------------
        $order = wc_create_order();
        $variation_id = isset($_POST['oneclickorder_variation_id']) ? intval($_POST['oneclickorder_variation_id']) : 0;
        $grouped_data = [];
        if (isset($_POST['oneclickorder_grouped'])) {
            $grouped_json = isset($_POST['oneclickorder_grouped'])
    ? sanitize_textarea_field(wp_unslash($_POST['oneclickorder_grouped']))
    : '';
            $grouped_data = json_decode($grouped_json, true);
            if (!is_array($grouped_data)) $grouped_data = [];
        }

        // Add correct product(s) based on type
        if ($product_type === 'variable' && $variation_id) {
            // Prepare variation attributes for order
            $variation_attributes = [];
            foreach ($_POST as $key => $val) {
                if (strpos($key, 'attribute_') === 0) {
                    $variation_attributes[$key] = sanitize_text_field(wp_unslash($val));
                }
            }
            $order->add_product(wc_get_product($variation_id), $qty, ['variation' => $variation_attributes]);
            $product_title = wc_get_product($variation_id)->get_name();
        }
        elseif ($product_type === 'grouped' && !empty($grouped_data)) {
            foreach ($grouped_data as $child_id => $child_qty) {
                $child = wc_get_product($child_id);
                if ($child && $child_qty > 0) {
                    $order->add_product($child, $child_qty);
                }
            }
            $product_title = $product->get_name() . ' (Grouped)';
        }
        else {
            // Simple or fallback
            $order->add_product($product, $qty);
        }

        $order->set_address($address, 'billing');

        // Shipping zone setup (billing as shipping)
        $destination = [
            'country'  => $address['country'] ?? 'PK',
            'state'    => $address['state'] ?? '',
            'postcode' => $address['postcode'] ?? '',
            'city'     => $address['city'] ?? '',
        ];
        $zone = WC_Shipping_Zones::get_zone_matching_package(['destination' => $destination]);
        $methods = $zone ? $zone->get_shipping_methods() : [];

        foreach ($methods as $method) {
            if ($method->enabled === 'yes' && $method->id === 'flat_rate') {
                $settings_method = $method->instance_settings;
                $shipping_cost = isset($settings_method['cost']) ? floatval($settings_method['cost']) : 0;
                $shipping_item = new WC_Order_Item_Shipping();
                $shipping_item->set_method_title($method->get_method_title());
                $shipping_item->set_method_id('flat_rate:' . $method->instance_id);
                $shipping_item->set_total($shipping_cost);
                $order->add_item($shipping_item);
                break;
            }
        }

        // Payment method and status
        $order->set_payment_method('cod');
        $order->update_status('processing');
        $order->calculate_totals();

        // Add order notes if enabled and provided
        if (!empty($settings['order_notes_enabled']) && !empty($order_notes)) {
            $order->add_order_note($order_notes);
        }

        // Manual order log (optional, admin-side log)
        $log = get_option('oneclickorder_manual_orders_log', []);
        if (!is_array($log)) $log = [];
        $log[] = [
            'time'         => current_time('mysql'),
            'data'         => $clean_fields,
            'product'      => $product_title,
            'woo_order_id' => $order->get_id()
        ];
        update_option('oneclickorder_manual_orders_log', $log);

        // Email notification (optional)
        $notify_email = sanitize_email($settings['notify_email'] ?? get_option('admin_email'));
        $subject = esc_html__('📥 New Order Submission', 'one-click-order');
        $body = "A new online order has been submitted:\n\n{$details}";
        $headers = [
            'Content-Type: text/plain; charset=UTF-8',
            'From: WooCommerce Orders <' . sanitize_email(get_option('admin_email')) . '>'
        ];
        wp_mail($notify_email, $subject, $body, $headers);

        // Redirect to thank you/order page with enabled fields only
        $order_page_id = get_option('oneclickorder_order_page_id');
        $redirect_url = $order_page_id ? get_permalink($order_page_id) : get_permalink(get_page_by_path('order-now'));

        $args = [
            'oneclickorder_success' => '1',
            'oneclickorder_pid'     => $product_id,
            'oneclickorder_qty'     => $qty,
            'order'                 => $order->get_id(),
            'details'               => base64_encode(json_encode($clean_fields)),
            'oneclickorder_nonce'   => wp_create_nonce('oneclickorder_frontend_action'),
        ];

        // Always pass the correct product_type and all selected variation attributes
if ($variation_id && $product_type === 'variable') {
    $args['oneclickorder_variation_id'] = $variation_id;
    $args['oneclickorder_product_type'] = 'variation';

    // Always pass ALL attribute_* fields present in $_POST (as hidden fields)
    foreach ($_POST as $key => $val) {
        if (strpos($key, 'attribute_') === 0 && !isset($args[$key])) {
            $args[$key] = sanitize_text_field(wp_unslash($val));
        }
    }
} else {
    $args['oneclickorder_product_type'] = $product_type;
}

        wp_redirect(esc_url_raw(add_query_arg($args, $redirect_url)));
        exit;
    }
}
