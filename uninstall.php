<?php
/**
 * Uninstall routine. Data is removed only when the user opted in.
 *
 * @package JGXLead
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

if ( ! get_option( 'jgxlead_delete_data' ) ) {
	return;
}

global $wpdb;

$jgxlead_forms = get_posts(
	array(
		'post_type'      => 'jgxlead_form',
		'post_status'    => 'any',
		'posts_per_page' => -1,
		'fields'         => 'ids',
	)
);
foreach ( $jgxlead_forms as $jgxlead_form_id ) {
	wp_delete_post( $jgxlead_form_id, true );
}

// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange -- Dropping the plugin's own table.
$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . 'jgxlead_submissions' ) );

delete_option( 'jgxlead_delete_data' );
delete_option( 'jgxlead_db_version' );
wp_clear_scheduled_hook( 'jgxlead_send_webhook' );
