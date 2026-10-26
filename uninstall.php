<?php
/**
 * Runs when the plugin is deleted. Removes settings only when the shop asked for it.
 * Orders always stay in WooCommerce.
 *
 * @package OneClickOrder
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$oneclickorder_options = get_option( 'oneclickorder_options', array() );

if ( is_array( $oneclickorder_options ) && ! empty( $oneclickorder_options['delete_data'] ) ) {
	foreach ( array( 'oneclickorder_options', 'oneclickorder_settings', 'oneclickorder_db_version', 'oneclickorder_order_page_id' ) as $oneclickorder_option ) {
		delete_option( $oneclickorder_option );
	}

	global $wpdb;
	// Short-lived counters and form tokens.
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- One-off cleanup on uninstall.
	$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '\\_transient\\_oneclickorder\\_%' OR option_name LIKE '\\_transient\\_timeout\\_oneclickorder\\_%'" );
}
