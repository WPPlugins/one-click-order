<?php
/**
 * @package One Click Order
 * @author PluginNest
 * @copyright Copyright (c) PluginNest
 * @license https://www.gnu.org/licenses/gpl-2.0.html GPL-2.0+
 */

if (!defined('ABSPATH')) exit;

function oneclickorder_render_report_issue_page() {
    if (
        isset($_POST['oneclickorder_submit_report']) &&
        isset($_POST['_wpnonce']) &&
        wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_wpnonce'])), 'oneclickorder_report_issue')
    ) {
        $name  = isset($_POST['oneclickorder_name'])  ? sanitize_text_field(wp_unslash($_POST['oneclickorder_name']))  : '';
        $email = isset($_POST['oneclickorder_email']) ? sanitize_email(wp_unslash($_POST['oneclickorder_email']))      : '';
        $note  = isset($_POST['oneclickorder_note'])  ? sanitize_textarea_field(wp_unslash($_POST['oneclickorder_note'])) : '';

        $to = get_option('oneclickorder_report_email', 'jodhpurtechnologiessmc@gmail.com');
        $subject = esc_html__('New Issue Report from One Click Order Plugin', 'one-click-order');

        $message  = esc_html__('Name:', 'one-click-order') . ' ' . $name . "\n";
        $message .= esc_html__('Email:', 'one-click-order') . ' ' . $email . "\n";
        $message .= esc_html__('Note:', 'one-click-order') . "\n" . $note . "\n";

        $from = is_email($email) ? $email : 'noreply@yourdomain.com';
        $headers = [
            'Content-Type: text/plain; charset=UTF-8',
            'From: ' . sanitize_email($from)
        ];

        $attachment = [];

        // ✅ File upload handling with full validation
        if (
            isset($_FILES['oneclickorder_screenshot']) &&
            isset($_FILES['oneclickorder_screenshot']['name']) &&
            isset($_FILES['oneclickorder_screenshot']['tmp_name'])
        ) {
            $tmp_name = sanitize_text_field( wp_unslash( $_FILES['oneclickorder_screenshot']['tmp_name'] ) );
 // don't sanitize paths

            if (!empty($tmp_name) && is_uploaded_file($tmp_name)) {
                require_once ABSPATH . 'wp-admin/includes/file.php';

                $_FILES['oneclickorder_screenshot']['name'] = sanitize_file_name(wp_unslash($_FILES['oneclickorder_screenshot']['name']));

                $uploaded_file = wp_handle_upload($_FILES['oneclickorder_screenshot'], ['test_form' => false]);

                if (!isset($uploaded_file['error']) && isset($uploaded_file['file'])) {
                    $attachment[] = $uploaded_file['file'];
                }
            }
        }

        $mail_sent = wp_mail($to, $subject, $message, $headers, $attachment);

        if ($mail_sent) {
            echo '<div class="updated"><p>' . esc_html__('✅ Report sent successfully!', 'one-click-order') . '</p></div>';
        } else {
            echo '<div class="error"><p>' . esc_html__('❌ Failed to send the report. Please try again or email us directly at jodhpurtechnologiessmc@gmail.com.', 'one-click-order') . '</p></div>';
        }
    }

    echo '<div class="wrap oneclickorder-report-wrapper">';
    echo '<h2>' . esc_html__('📩 Report an Issue', 'one-click-order') . '</h2>';
    echo '<form method="post" enctype="multipart/form-data">';
    echo '<table class="form-table">';

    echo '<tr>';
    echo '<th scope="row"><label for="oneclickorder_name">' . esc_html__('Your Name', 'one-click-order') . '</label></th>';
    echo '<td><input type="text" name="oneclickorder_name" id="oneclickorder_name" required></td>';
    echo '</tr>';

    echo '<tr>';
    echo '<th scope="row"><label for="oneclickorder_email">' . esc_html__('Your Email', 'one-click-order') . '</label></th>';
    echo '<td><input type="email" name="oneclickorder_email" id="oneclickorder_email" required></td>';
    echo '</tr>';

    echo '<tr>';
    echo '<th scope="row"><label for="oneclickorder_note">' . esc_html__('Note / Suggestion', 'one-click-order') . '</label></th>';
    echo '<td><textarea name="oneclickorder_note" id="oneclickorder_note" rows="6" required></textarea></td>';
    echo '</tr>';

    echo '<tr>';
    echo '<th scope="row"><label for="oneclickorder_screenshot">' . esc_html__('Upload Screenshot (optional)', 'one-click-order') . '</label></th>';
    echo '<td><input type="file" name="oneclickorder_screenshot" id="oneclickorder_screenshot" accept="image/*"></td>';
    echo '</tr>';
    echo '</table>';

    wp_nonce_field('oneclickorder_report_issue');

    echo '<p><input type="submit" name="oneclickorder_submit_report" value="' . esc_attr__('Send Report', 'one-click-order') . '" class="button button-primary"></p>';
    echo '</form>';

    echo '<div class="notice-box">';
    echo '<strong>' . esc_html__('📢 Note:', 'one-click-order') . '</strong> ';
    echo esc_html__('If you don’t get confirmation, your server may block email. Contact us directly at ', 'one-click-order');
    echo '<a href="mailto:' . esc_attr(ONECLICKORDER_SUPPORT_EMAIL) . '">' . esc_html(ONECLICKORDER_SUPPORT_EMAIL) . '</a>';
    echo '</div>';

    echo '</div>';
}
