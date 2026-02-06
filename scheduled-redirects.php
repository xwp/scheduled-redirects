<?php
/**
 * Plugin Name: Scheduled Redirects
 * Plugin URI: https://xwp.co
 * Description: Schedule activation/deactivation of Redirection Plugin redirects with WPVIP cache purging.
 * Version: 1.0.0
 * Requires at least: 6.5
 * Requires PHP: 8.4
 * Requires Plugins: redirection
 * Author: XWP
 * Author URI: https://xwp.co
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: scheduled-redirects
 * Domain Path: /languages
 *
 * @package Scheduled_Redirects
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

// Load Composer autoloader for dependencies.
if ( file_exists( __DIR__ . '/vendor/autoload.php' ) ) {
	require_once __DIR__ . '/vendor/autoload.php';
}

// Load Action Scheduler if bundled via Composer.
if ( file_exists( __DIR__ . '/vendor/woocommerce/action-scheduler/action-scheduler.php' ) ) {
	require_once __DIR__ . '/vendor/woocommerce/action-scheduler/action-scheduler.php';
}

// Define plugin constants.
define( 'SCHEDULED_REDIRECTS_VERSION', '1.0.0' );
define( 'SCHEDULED_REDIRECTS_FILE', __FILE__ );
define( 'SCHEDULED_REDIRECTS_PATH', plugin_dir_path( __FILE__ ) );
define( 'SCHEDULED_REDIRECTS_URL', plugin_dir_url( __FILE__ ) );

/**
 * Check if required plugins are available.
 *
 * WordPress Plugin Dependencies (WP 6.5+) handles plugin-level dependencies,
 * but we still need to verify functionality is available (for bundled libraries).
 *
 * @return bool True if all dependencies are available, false otherwise.
 */
function scheduled_redirects_check_dependencies() {
	// WordPress Plugin Dependencies handles Redirection plugin requirement.
	// But we verify the class exists as a defensive check.
	if ( ! class_exists( 'Red_Item' ) ) {
		return false;
	}
	return true;
}

/**
 * Check for Action Scheduler availability.
 *
 * Action Scheduler is bundled via Composer. This function ensures it loaded correctly.
 *
 * @return bool True if Action Scheduler is available, false otherwise.
 */
function scheduled_redirects_check_action_scheduler() {
	// Check if Action Scheduler functions are available from Composer vendor.
	if ( function_exists( 'as_schedule_single_action' ) ) {
		return true;
	}

	// Try to load Action Scheduler if it's bundled with this plugin via Composer.
	$action_scheduler_path = SCHEDULED_REDIRECTS_PATH . 'vendor/woocommerce/action-scheduler/action-scheduler.php';
	if ( file_exists( $action_scheduler_path ) ) {
		require_once $action_scheduler_path;
		if ( function_exists( 'as_schedule_single_action' ) ) {
			return true;
		}
	}

	return false;
}

/**
 * Display persistent admin notice when Action Scheduler is missing.
 *
 * WordPress Plugin Dependencies handles plugin-level requirements, but this notice
 * appears if Action Scheduler functions aren't available (e.g., bundled version not loaded).
 */
function scheduled_redirects_missing_action_scheduler_notice() {
	// Only show to admins.
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	// Don't show on plugin install/activate pages (WP Plugin Dependencies handles that).
	$screen = get_current_screen();
	if ( $screen && in_array( $screen->base, [ 'plugins', 'plugin-install' ], true ) ) {
		return;
	}

	// Check if WP Plugin Dependencies is showing a notice (don't duplicate).
	if ( class_exists( 'WP_Plugin_Dependencies' ) && WP_Plugin_Dependencies::has_unmet_dependencies( plugin_basename( __FILE__ ) ) ) {
		// WP Plugin Dependencies will show its own notice, so we don't need to duplicate.
		return;
	}

	?>
	<div class="notice notice-error">
		<p>
			<strong><?php esc_html_e( 'Scheduled Redirects', 'scheduled-redirects' ); ?>:</strong>
			<?php esc_html_e( 'Action Scheduler is required for this plugin to function.', 'scheduled-redirects' ); ?>
			<?php
			printf(
				/* translators: %1$s: Action Scheduler plugin link, %2$s: Rank Math Pro link */
				esc_html__( 'Please install %1$s or ensure a plugin that bundles Action Scheduler (such as %2$s) is active.', 'scheduled-redirects' ),
				'<a href="https://wordpress.org/plugins/action-scheduler/" target="_blank">Action Scheduler</a>',
				'<a href="https://rankmath.com/" target="_blank">Rank Math Pro</a>'
			);
			?>
		</p>
		<p>
			<em><?php esc_html_e( 'Scheduled redirects will not work until Action Scheduler is available.', 'scheduled-redirects' ); ?></em>
		</p>
	</div>
	<?php
}

/**
 * Initialize the plugin.
 */
function scheduled_redirects_init() {
	// Check dependencies.
	if ( ! scheduled_redirects_check_dependencies() ) {
		return;
	}

	// Check Action Scheduler - show notice if missing but don't prevent initialization.
	$has_action_scheduler = scheduled_redirects_check_action_scheduler();
	if ( ! $has_action_scheduler ) {
		// Show persistent admin notice.
		add_action( 'admin_notices', 'scheduled_redirects_missing_action_scheduler_notice' );
		// Still initialize classes but they won't work without Action Scheduler.
		// This allows the UI to be visible so users can see what's needed.
	}

	// Include required files.
	require_once SCHEDULED_REDIRECTS_PATH . 'includes/class-scheduled-redirects-database.php';
	require_once SCHEDULED_REDIRECTS_PATH . 'includes/class-scheduled-redirects-scheduler.php';
	require_once SCHEDULED_REDIRECTS_PATH . 'includes/class-scheduled-redirects-cache-purger.php';
	require_once SCHEDULED_REDIRECTS_PATH . 'includes/class-scheduled-redirects-admin.php';

	// Initialize classes.
	Scheduled_Redirects_Database::init();
	Scheduled_Redirects_Scheduler::init();
	Scheduled_Redirects_Cache_Purger::init();
	Scheduled_Redirects_Admin::init();
}
add_action( 'plugins_loaded', 'scheduled_redirects_init' );

/**
 * Plugin activation hook.
 *
 * WordPress Plugin Dependencies (WP 6.5+) handles plugin-level dependency checks,
 * but we verify functionality is available as a final check (for bundled libraries).
 */
function scheduled_redirects_activate() {
	// WordPress Plugin Dependencies handles Redirection plugin requirement.
	// But verify the class exists as a defensive check.
	if ( ! class_exists( 'Red_Item' ) ) {
		wp_die(
			'<p><strong>Scheduled Redirects</strong> requires the Redirection plugin to be installed and activated.</p>',
			'Plugin Activation Error',
			[ 'back_link' => true ]
		);
	}

	// WordPress Plugin Dependencies handles action-scheduler plugin requirement.
	// But Action Scheduler can also be bundled (e.g., Rank Math Pro).
	// Check if functions are available regardless of how it's loaded.
	if ( ! scheduled_redirects_check_action_scheduler() ) {
		wp_die(
			'<p><strong>Scheduled Redirects</strong> requires Action Scheduler to function.</p>' .
			'<p>Please install <a href="https://wordpress.org/plugins/action-scheduler/" target="_blank">Action Scheduler</a> or ensure a plugin that bundles Action Scheduler (such as <a href="https://rankmath.com/" target="_blank">Rank Math Pro</a>) is active.</p>',
			'Plugin Activation Error',
			[ 'back_link' => true ]
		);
	}

	// Create database table.
	require_once SCHEDULED_REDIRECTS_PATH . 'includes/class-scheduled-redirects-database.php';
	Scheduled_Redirects_Database::create_table();
}
register_activation_hook( __FILE__, 'scheduled_redirects_activate' );

/**
 * Plugin deactivation hook.
 */
function scheduled_redirects_deactivate() {
	// Clear all scheduled events.
	if ( class_exists( 'Scheduled_Redirects_Scheduler' ) ) {
		Scheduled_Redirects_Scheduler::clear_all_schedules();
	}
}
register_deactivation_hook( __FILE__, 'scheduled_redirects_deactivate' );

// Uninstall functionality is in uninstall.php.
