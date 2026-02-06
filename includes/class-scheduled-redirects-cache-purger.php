<?php
/**
 * Cache Purger class for Scheduled Redirects
 *
 * Handles WPVIP cache purging and module flushing when redirects are enabled/disabled.
 *
 * @package Scheduled_Redirects
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

/**
 * Scheduled_Redirects_Cache_Purger class
 */
class Scheduled_Redirects_Cache_Purger {

	/**
	 * Initialize the cache purger
	 */
	public static function init() {
		// Hook into Redirection Plugin's enable/disable actions.
		add_action( 'redirection_redirect_enabled', [ __CLASS__, 'purge_on_enable' ] );
		add_action( 'redirection_redirect_disabled', [ __CLASS__, 'purge_on_disable' ] );
	}

	/**
	 * Purge cache when redirect is enabled
	 *
	 * @param int $redirect_id Redirect ID.
	 */
	public static function purge_on_enable( $redirect_id ) {
		self::purge_redirect_cache( $redirect_id, 'enabled' );
	}

	/**
	 * Purge cache when redirect is disabled
	 *
	 * @param int $redirect_id Redirect ID.
	 */
	public static function purge_on_disable( $redirect_id ) {
		self::purge_redirect_cache( $redirect_id, 'disabled' );
	}

	/**
	 * Purge cache for a specific redirect
	 *
	 * @param int    $redirect_id Redirect ID.
	 * @param string $action      Action performed ('enabled' or 'disabled').
	 */
	public static function purge_redirect_cache( $redirect_id, $action = '' ) {
		$redirect_id = absint( $redirect_id );
		if ( ! $redirect_id ) {
			return;
		}

		// Get the redirect.
		$redirect = Red_Item::get_by_id( $redirect_id );
		if ( ! $redirect ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( sprintf( 'Scheduled Redirects: Cannot purge cache - redirect #%d not found', $redirect_id ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			}
			return;
		}

		// Get the source URL.
		$source_url = $redirect->get_url();
		if ( empty( $source_url ) ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( sprintf( 'Scheduled Redirects: Cannot purge cache - redirect #%d has no URL', $redirect_id ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			}
			return;
		}

		// Build full URL.
		$full_url = home_url( $source_url );

		// Allow filtering of URLs to purge.
		$urls_to_purge = apply_filters( 'scheduled_redirects_purge_urls', [ $full_url ], $redirect_id, $redirect );

		// Purge WPVIP edge cache.
		self::purge_wpvip_cache( $urls_to_purge, $redirect_id );

		// Flush Redirection module (regenerates .htaccess for Apache module).
		self::flush_redirection_module( $redirect, $redirect_id );

		// Log the cache purge.
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			error_log( // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
				sprintf(
					'Scheduled Redirects: Purged cache for redirect #%d (%s) - action: %s',
					$redirect_id,
					$source_url,
					$action
				)
			);
		}

		// Fire action for extensibility.
		do_action( 'scheduled_redirects_cache_purged', $redirect_id, $redirect, $action, $urls_to_purge );
	}

	/**
	 * Purge WPVIP edge cache for URLs
	 *
	 * @param array $urls        Array of URLs to purge.
	 * @param int   $redirect_id Redirect ID (for logging).
	 */
	private static function purge_wpvip_cache( $urls, $redirect_id ) {
		if ( ! function_exists( 'wpcom_vip_purge_edge_cache_for_url' ) ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
					sprintf(
						'Scheduled Redirects: WPVIP cache purge function not available for redirect #%d',
						$redirect_id
					)
				);
			}
			return;
		}

		foreach ( $urls as $url ) {
			if ( ! empty( $url ) ) {
				wpcom_vip_purge_edge_cache_for_url( $url );
				if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
					error_log( // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
						sprintf(
							'Scheduled Redirects: Purged WPVIP cache for URL: %s',
							$url
						)
					);
				}
			}
		}
	}

	/**
	 * Flush Redirection Plugin module
	 *
	 * This regenerates .htaccess for Apache module or performs other module-specific flushes.
	 *
	 * @param Red_Item $redirect    Redirect object.
	 * @param int      $redirect_id Redirect ID (for logging).
	 */
	private static function flush_redirection_module( $redirect, $redirect_id ) {
		if ( ! class_exists( 'Red_Module' ) ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
					sprintf(
						'Scheduled Redirects: Red_Module class not found for redirect #%d',
						$redirect_id
					)
				);
			}
			return;
		}

		try {
			// Get the group ID and flush the module.
			$group_id = $redirect->get_group_id();
			if ( $group_id ) {
				Red_Module::flush( $group_id );
				if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
					error_log( // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
						sprintf(
							'Scheduled Redirects: Flushed Redirection module for group #%d (redirect #%d)',
							$group_id,
							$redirect_id
						)
					);
				}
			}
		} catch ( Exception $e ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
					sprintf(
						'Scheduled Redirects: Error flushing module for redirect #%d: %s',
						$redirect_id,
						$e->getMessage()
					)
				);
			}
		}
	}

	/**
	 * Purge cache for multiple redirects (bulk operation)
	 *
	 * @param array  $redirect_ids Array of redirect IDs.
	 * @param string $action       Action performed ('enabled' or 'disabled').
	 */
	public static function purge_bulk_cache( $redirect_ids, $action = '' ) {
		if ( ! is_array( $redirect_ids ) || empty( $redirect_ids ) ) {
			return;
		}

		foreach ( $redirect_ids as $redirect_id ) {
			self::purge_redirect_cache( $redirect_id, $action );
		}

		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			error_log( // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
				sprintf(
					'Scheduled Redirects: Bulk purged cache for %d redirects - action: %s',
					count( $redirect_ids ),
					$action
				)
			);
		}
	}

	/**
	 * Clear all WordPress object cache related to redirects
	 *
	 * @param int $redirect_id Redirect ID.
	 */
	public static function clear_object_cache( $redirect_id ) {
		// Clear any cached redirect data.
		wp_cache_delete( 'redirect_' . $redirect_id, 'redirection' );
		wp_cache_delete( 'redirects_all', 'redirection' );

		// Clear Redirection Plugin's internal cache if available.
		if ( class_exists( 'Redirect_Cache' ) && method_exists( 'Redirect_Cache', 'clear' ) ) {
			Redirect_Cache::clear();
		}
	}
}
