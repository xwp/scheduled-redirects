<?php
/**
 * PHPUnit bootstrap file for Scheduled Redirects.
 *
 * Loads the WordPress test environment and the plugin.
 *
 * @package Scheduled_Redirects
 * @subpackage Tests
 */

declare( strict_types=1 );

// Composer autoloader.
$autoloader = dirname( __DIR__ ) . '/vendor/autoload.php';
if ( file_exists( $autoloader ) ) {
	require_once $autoloader;
}

// Get the WordPress tests directory.
$wp_tests_dir = getenv( 'WP_TESTS_DIR' );

if ( ! $wp_tests_dir ) {
	// Try common locations.
	$possible_paths = [
		'/tmp/wordpress-tests-lib',
		'/var/www/html/wp-content/plugins/scheduled-redirects/vendor/wp-phpunit/wp-phpunit',
		dirname( __DIR__ ) . '/vendor/wp-phpunit/wp-phpunit',
	];

	foreach ( $possible_paths as $path ) {
		if ( file_exists( $path . '/includes/functions.php' ) ) {
			$wp_tests_dir = $path;
			break;
		}
	}
}

if ( ! $wp_tests_dir ) {
	throw new RuntimeException(
		'Could not find WordPress tests directory. Set the WP_TESTS_DIR environment variable.'
	);
}

// Give access to tests_add_filter() function.
require_once $wp_tests_dir . '/includes/functions.php';

/**
 * Manually load the plugin and its dependencies.
 *
 * @return void
 */
function scheduled_redirects_manually_load_plugin(): void {
	// Load Action Scheduler from Composer vendor.
	$action_scheduler_path = dirname( __DIR__ ) . '/vendor/woocommerce/action-scheduler/action-scheduler.php';
	if ( file_exists( $action_scheduler_path ) ) {
		require_once $action_scheduler_path;
	} else {
		throw new RuntimeException( 'Action Scheduler not found. Run: composer install' );
	}

	// Load Redirection plugin from wp-env.
	$redirection_path = '/var/www/html/wp-content/plugins/redirection/redirection.php';
	if ( file_exists( $redirection_path ) ) {
		require_once $redirection_path;
	} else {
		throw new RuntimeException( 'Redirection plugin not found. Ensure wp-env is running with Redirection plugin.' );
	}

	// Load the plugin.
	require dirname( __DIR__ ) . '/scheduled-redirects.php';
}

/**
 * Create Redirection database tables.
 * 
 * The Redirection plugin creates tables on activation, but PHPUnit doesn't trigger that.
 * We use Redirection's own installer instead of manually creating tables.
 */
function scheduled_redirects_create_redirection_tables(): void {
	// Manually load Redirection database classes.
	$redirection_base = '/var/www/html/wp-content/plugins/redirection';
	require_once $redirection_base . '/database/database-upgrader.php';
	require_once $redirection_base . '/database/schema/latest.php';
	
	// Use Redirection's built-in database installer.
	if ( class_exists( 'Red_Latest_Database' ) ) {
		$installer = new Red_Latest_Database();
		$installer->install();
	} else {
		throw new RuntimeException( 'Red_Latest_Database class not found after loading files.' );
	}
}

tests_add_filter( 'muplugins_loaded', 'scheduled_redirects_manually_load_plugin' );
tests_add_filter( 'muplugins_loaded', 'scheduled_redirects_create_redirection_tables' );

// Start up the WP testing environment.
require $wp_tests_dir . '/includes/bootstrap.php';
