<?php
/**
 * Uninstall Scheduled Redirects
 *
 * Deletes all plugin data when the plugin is uninstalled.
 *
 * @package Scheduled_Redirects
 */

declare( strict_types=1 );

// If uninstall not called from WordPress, exit.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;

// Delete the scheduled redirects table.
$table_name = $wpdb->prefix . 'redirection_scheduled';

// Validate table exists before dropping.
$table_exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table_name ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
if ( $table_name === $table_exists ) {
	$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $table_name ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.DirectDatabaseQuery.SchemaChange
}

// Clear all scheduled actions (use null for args to match actions with any arguments).
if ( function_exists( 'as_unschedule_all_actions' ) ) {
	as_unschedule_all_actions( 'scheduled_redirects_enable', null, 'scheduled-redirects' );
	as_unschedule_all_actions( 'scheduled_redirects_disable', null, 'scheduled-redirects' );
}

// Delete any plugin options.
delete_option( 'scheduled_redirects_db_version' );
delete_option( 'scheduled_redirects_version' );
delete_option( 'scheduled_redirects_settings' );
delete_transient( 'scheduled_redirects_errors' );
