<?php
/**
 * Removes the lookup table and options when the plugin is deleted.
 * Member posts are kept so content is never lost by accident.
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}smd_members" );
delete_option( 'smd_db_version' );
delete_transient( 'smd_distinct_city' );
delete_transient( 'smd_distinct_specialism' );
