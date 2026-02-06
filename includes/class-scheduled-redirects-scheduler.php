<?php
/**
 * Scheduler class for Scheduled Redirects
 *
 * Handles Action Scheduler integration for scheduled redirect activation/deactivation.
 *
 * @package Scheduled_Redirects
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

/**
 * Scheduled_Redirects_Scheduler class
 */
class Scheduled_Redirects_Scheduler {

	/**
	 * Action Scheduler group name
	 *
	 * @var string
	 */
	const AS_GROUP = 'scheduled-redirects';

	/**
	 * Action hook for scheduled enable
	 *
	 * @var string
	 */
	const HOOK_ENABLE = 'scheduled_redirects_enable';

	/**
	 * Action hook for scheduled disable
	 *
	 * @var string
	 */
	const HOOK_DISABLE = 'scheduled_redirects_disable';

	/**
	 * Initialize the scheduler
	 */
	public static function init() {
		// Register action hooks for scheduled events.
		add_action( self::HOOK_ENABLE, [ __CLASS__, 'enable_redirect_callback' ], 10, 1 );
		add_action( self::HOOK_DISABLE, [ __CLASS__, 'disable_redirect_callback' ], 10, 1 );

		// Hook into Redirection Plugin's delete action to clean up schedules.
		add_action( 'redirection_redirect_deleted', [ __CLASS__, 'on_redirect_deleted' ], 10, 1 );
	}

	/**
	 * Schedule a redirect's activation and/or deactivation
	 *
	 * @param int         $redirect_id    Redirect ID.
	 * @param string|null $scheduled_start Start datetime (Y-m-d H:i:s format or null).
	 * @param string|null $scheduled_end   End datetime (Y-m-d H:i:s format or null).
	 * @return bool True on success, false on failure
	 */
	public static function schedule_redirect( $redirect_id, $scheduled_start, $scheduled_end ) {
		// Reject negative or non-numeric IDs before sanitization.
		if ( ! is_numeric( $redirect_id ) || $redirect_id < 1 ) {
			return false;
		}

		$redirect_id = absint( $redirect_id );
		if ( ! $redirect_id ) {
			return false;
		}

		// Check if Action Scheduler is available.
		if ( ! function_exists( 'as_schedule_single_action' ) ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( sprintf( 'Scheduled Redirects: Action Scheduler not available for redirect #%d', $redirect_id ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			}
			return false;
		}

		// Clear any existing schedules first.
		self::clear_schedule( $redirect_id );

		$success = true;
		$now_utc = time(); // UTC timestamp.

		// Schedule activation if start date is provided.
		if ( ! empty( $scheduled_start ) ) {
			$start_timestamp = Scheduled_Redirects_Database::parse_to_timestamp( $scheduled_start );

			if ( null === $start_timestamp ) {
				if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
					error_log( sprintf( 'Scheduled Redirects: Invalid date format for redirect #%d start: %s', $redirect_id, $scheduled_start ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
				}
				$success = false;
			} elseif ( $start_timestamp > $now_utc ) {
				$result = as_schedule_single_action(
					$start_timestamp,
					self::HOOK_ENABLE,
					[ $redirect_id ],
					self::AS_GROUP
				);

				if ( false === $result ) {
					$success = false;
					if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
						error_log( sprintf( 'Scheduled Redirects: Failed to schedule enable for redirect #%d', $redirect_id ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
					}
				}
			}
		}

		// Schedule deactivation if end date is provided.
		if ( ! empty( $scheduled_end ) ) {
			$end_timestamp = Scheduled_Redirects_Database::parse_to_timestamp( $scheduled_end );

			if ( null === $end_timestamp ) {
				if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
					error_log( sprintf( 'Scheduled Redirects: Invalid date format for redirect #%d end: %s', $redirect_id, $scheduled_end ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
				}
				$success = false;
			} elseif ( $end_timestamp > $now_utc ) {
				$result = as_schedule_single_action(
					$end_timestamp,
					self::HOOK_DISABLE,
					[ $redirect_id ],
					self::AS_GROUP
				);

				if ( false === $result ) {
					$success = false;
					if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
						error_log( sprintf( 'Scheduled Redirects: Failed to schedule disable for redirect #%d', $redirect_id ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
					}
				}
			}
		}

		return $success;
	}

	/**
	 * Clear all scheduled events for a redirect
	 *
	 * @param int $redirect_id Redirect ID.
	 * @return bool True on success
	 */
	public static function clear_schedule( $redirect_id ) {
		$redirect_id = absint( $redirect_id );
		if ( ! $redirect_id ) {
			return false;
		}

		// Check if Action Scheduler is available.
		if ( ! function_exists( 'as_unschedule_all_actions' ) ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( sprintf( 'Scheduled Redirects: Action Scheduler not available for clearing schedule of redirect #%d', $redirect_id ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			}
			return false;
		}

		// Unschedule enable events.
		as_unschedule_all_actions( self::HOOK_ENABLE, [ $redirect_id ], self::AS_GROUP );

		// Unschedule disable events.
		as_unschedule_all_actions( self::HOOK_DISABLE, [ $redirect_id ], self::AS_GROUP );

		return true;
	}

	/**
	 * Callback for scheduled enable event
	 *
	 * @param int $redirect_id Redirect ID.
	 */
	public static function enable_redirect_callback( $redirect_id ) {
		$redirect_id = absint( $redirect_id );
		if ( ! $redirect_id ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( 'Scheduled Redirects: Invalid redirect ID in enable callback' ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			}
			return;
		}

		// Get the redirect.
		$redirect = Red_Item::get_by_id( $redirect_id );
		if ( ! $redirect ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( sprintf( 'Scheduled Redirects: Redirect #%d not found', $redirect_id ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			}
			return;
		}

		// Enable the redirect.
		$redirect->enable();

		// Log the action.
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			error_log( // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
				sprintf(
					'Scheduled Redirects: Enabled redirect #%d (%s)',
					$redirect_id,
					$redirect->get_url()
				)
			);
		}

		// Fire action for extensibility.
		do_action( 'scheduled_redirects_enabled', $redirect_id, $redirect );
	}

	/**
	 * Callback for scheduled disable event
	 *
	 * @param int $redirect_id Redirect ID.
	 */
	public static function disable_redirect_callback( $redirect_id ) {
		$redirect_id = absint( $redirect_id );
		if ( ! $redirect_id ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( 'Scheduled Redirects: Invalid redirect ID in disable callback' ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			}
			return;
		}

		// Get the redirect.
		$redirect = Red_Item::get_by_id( $redirect_id );
		if ( ! $redirect ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( sprintf( 'Scheduled Redirects: Redirect #%d not found', $redirect_id ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			}
			return;
		}

		// Disable the redirect.
		$redirect->disable();

		// Log the action.
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			error_log( // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
				sprintf(
					'Scheduled Redirects: Disabled redirect #%d (%s)',
					$redirect_id,
					$redirect->get_url()
				)
			);
		}

		// Fire action for extensibility.
		do_action( 'scheduled_redirects_disabled', $redirect_id, $redirect );
	}

	/**
	 * Get next scheduled enable timestamp for a redirect
	 *
	 * @param int $redirect_id Redirect ID.
	 * @return int|false Timestamp or false if not scheduled
	 */
	public static function get_next_scheduled_enable( $redirect_id ) {
		$redirect_id = absint( $redirect_id );
		if ( ! $redirect_id ) {
			return false;
		}

		if ( ! function_exists( 'as_next_scheduled_action' ) ) {
			return false;
		}

		return as_next_scheduled_action( self::HOOK_ENABLE, [ $redirect_id ], self::AS_GROUP );
	}

	/**
	 * Get next scheduled disable timestamp for a redirect
	 *
	 * @param int $redirect_id Redirect ID.
	 * @return int|false Timestamp or false if not scheduled
	 */
	public static function get_next_scheduled_disable( $redirect_id ) {
		$redirect_id = absint( $redirect_id );
		if ( ! $redirect_id ) {
			return false;
		}

		if ( ! function_exists( 'as_next_scheduled_action' ) ) {
			return false;
		}

		return as_next_scheduled_action( self::HOOK_DISABLE, [ $redirect_id ], self::AS_GROUP );
	}

	/**
	 * Check if a redirect has any scheduled events
	 *
	 * @param int $redirect_id Redirect ID.
	 * @return bool True if scheduled, false otherwise
	 */
	public static function is_scheduled( $redirect_id ) {
		$enable_scheduled  = self::get_next_scheduled_enable( $redirect_id );
		$disable_scheduled = self::get_next_scheduled_disable( $redirect_id );

		return ( false !== $enable_scheduled || false !== $disable_scheduled );
	}

	/**
	 * Handle redirect deletion - clean up schedules
	 *
	 * @param object|int $redirect Redirect object or ID.
	 */
	public static function on_redirect_deleted( $redirect ) {
		$redirect_id = is_object( $redirect ) ? $redirect->get_id() : absint( $redirect );

		if ( $redirect_id ) {
			// Clear scheduled events.
			self::clear_schedule( $redirect_id );

			// Delete from database.
			Scheduled_Redirects_Database::delete_schedule( $redirect_id );

			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( sprintf( 'Scheduled Redirects: Cleaned up schedule for deleted redirect #%d', $redirect_id ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			}
		}
	}

	/**
	 * Clear all scheduled events (used on deactivation)
	 *
	 * @param int $batch_size Batch size for processing (default: 100).
	 * @return bool True on success
	 */
	public static function clear_all_schedules( $batch_size = 100 ) {
		$offset        = 0;
		$total_cleared = 0;

		// Process in batches to avoid memory issues.
		do {
			$schedules       = Scheduled_Redirects_Database::get_all_scheduled( $batch_size, $offset );
			$schedules_count = count( $schedules );

			foreach ( $schedules as $schedule ) {
				self::clear_schedule( $schedule->redirect_id );
				++$total_cleared;
			}

			$offset += $batch_size;

			// Check memory usage and break if getting too high.
			if ( function_exists( 'memory_get_usage' ) ) {
				$memory_usage = memory_get_usage( true );
				$memory_limit = wp_convert_hr_to_bytes( ini_get( 'memory_limit' ) );
				if ( $memory_usage > ( $memory_limit * 0.8 ) ) {
					if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
						error_log( sprintf( 'Scheduled Redirects: Memory limit approaching, stopping batch processing at %d cleared', $total_cleared ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
					}
					break;
				}
			}
		} while ( $schedules_count === $batch_size );

		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			error_log( sprintf( 'Scheduled Redirects: Cleared %d scheduled events', $total_cleared ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		}

		return true;
	}

	/**
	 * Get status of a redirect based on its schedule
	 *
	 * @param int    $redirect_id Redirect ID.
	 * @param object $schedule    Schedule object from database.
	 * @param bool   $is_enabled  Current enabled status of redirect.
	 * @return string Status: 'active', 'inactive', 'scheduled', 'expiring', 'expired'
	 */
	public static function get_schedule_status( $redirect_id, $schedule, $is_enabled ) {
		if ( ! $schedule ) {
			return $is_enabled ? 'active' : 'inactive';
		}

		$now        = current_time( 'timestamp' ); // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp.Requested
		$start_time = Scheduled_Redirects_Database::parse_to_timestamp( $schedule->scheduled_start );
		$end_time   = Scheduled_Redirects_Database::parse_to_timestamp( $schedule->scheduled_end );

		// Check if scheduled for future activation.
		if ( $start_time && $start_time > $now ) {
			return 'scheduled';
		}

		// Check if scheduled for future deactivation.
		if ( $end_time && $end_time > $now ) {
			return 'expiring';
		}

		// Check if already expired.
		if ( $end_time && $end_time <= $now ) {
			return 'expired';
		}

		// Default to current status.
		return $is_enabled ? 'active' : 'inactive';
	}
}
