<?php
if ( ! defined( 'ABSPATH' ) ) exit;
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

// Remove all plugin options/settings/data
delete_option('oneclickorder_settings');
delete_option('oneclickorder_order_count');
delete_option('oneclickorder_last_reset');
delete_option('oneclickorder_manual_orders_log');
delete_option('oneclickorder_order_page_id');
delete_option('oneclickorder_install_date');
delete_option('oneclickorder_start_date');
