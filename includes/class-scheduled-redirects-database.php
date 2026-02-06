<?php
/**
 * Database operations for Scheduled Redirects
 *
 * @package Scheduled_Redirects
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

/**
 * Scheduled_Redirects_Database class
 */
class Scheduled_Redirects_Database {

	/**
	 * Table name (without prefix)
	 *
	 * @var string
	 */
	const TABLE_NAME = 'redirection_scheduled';

	/**
	 * Initialize the database class
	 */
	public static function init(): void {
		// Hook to check table exists on admin pages.
		add_action( 'admin_init', [ __CLASS__, 'maybe_create_table' ] );
	}

	/**
	 * Get the full table name with prefix
	 *
	 * @return string
	 */
	public static function get_table_name(): string {
		global $wpdb;
		return $wpdb->prefix . self::TABLE_NAME;
	}

	/**
	 * Create the scheduled redirects table
	 *
	 * @return bool True on success, false on failure
	 */
	public static function create_table(): bool {
		global $wpdb;

		$table_name      = self::get_table_name();
		$charset_collate = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE IF NOT EXISTS {$table_name} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			redirect_id int(11) unsigned NOT NULL,
			scheduled_start datetime DEFAULT NULL,
			scheduled_end datetime DEFAULT NULL,
			created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
			PRIMARY KEY (id),
			UNIQUE KEY redirect_id (redirect_id),
			KEY scheduled_start (scheduled_start),
			KEY scheduled_end (scheduled_end)
		) {$charset_collate};";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );

		// Check if table was created successfully.
		$table_exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table_name ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching

		if ( $table_exists === $table_name ) {
			update_option( 'scheduled_redirects_db_version', SCHEDULED_REDIRECTS_VERSION );
			return true;
		}

		return false;
	}

	/**
	 * Maybe create table if it doesn't exist
	 */
	public static function maybe_create_table(): void {
		$db_version = get_option( 'scheduled_redirects_db_version' );
		if ( SCHEDULED_REDIRECTS_VERSION === $db_version ) {
			return;
		}
		self::create_table();
		update_option( 'scheduled_redirects_db_version', SCHEDULED_REDIRECTS_VERSION );
	}

	/**
	 * Save or update a schedule for a redirect
	 *
	 * @param int         $redirect_id    Redirect ID.
	 * @param string|null $scheduled_start Start datetime (Y-m-d H:i:s format or null).
	 * @param string|null $scheduled_end   End datetime (Y-m-d H:i:s format or null).
	 * @return bool|int Insert ID on insert, true on update, false on failure
	 */
	public static function save_schedule( int $redirect_id, ?string $scheduled_start, ?string $scheduled_end ): bool|int {
		global $wpdb;

		if ( $redirect_id <= 0 ) {
			return false;
		}

		// Sanitize dates.
		$scheduled_start = self::sanitize_datetime( $scheduled_start );
		$scheduled_end   = self::sanitize_datetime( $scheduled_end );

		// If both dates are null, delete the schedule instead.
		if ( is_null( $scheduled_start ) && is_null( $scheduled_end ) ) {
			return self::delete_schedule( $redirect_id );
		}

		$table_name = self::get_table_name();

		// Check if schedule exists.
		$exists = $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->prepare(
				'SELECT id FROM %i WHERE redirect_id = %d',
				$table_name,
				$redirect_id
			)
		);

		$data = [
			'redirect_id'     => $redirect_id,
			'scheduled_start' => $scheduled_start,
			'scheduled_end'   => $scheduled_end,
		];

		$format = [ '%d', '%s', '%s' ];

		if ( $exists ) {
			// Update existing schedule.
			$result = $wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
				$table_name,
				$data,
				[ 'redirect_id' => $redirect_id ],
				$format,
				[ '%d' ]
			);

			return false !== $result;
		} else {
			// Insert new schedule.
			$result = $wpdb->insert( $table_name, $data, $format ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery

			return false !== $result ? $wpdb->insert_id : false;
		}
	}

	/**
	 * Delete schedule for a specific redirect
	 *
	 * @param int $redirect_id Redirect ID.
	 * @return bool True on success, false on failure
	 */
	public static function delete_schedule( int $redirect_id ): bool {
		global $wpdb;

		if ( $redirect_id <= 0 ) {
			return false;
		}

		$table_name = self::get_table_name();

		$result = $wpdb->delete( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
			$table_name,
			[ 'redirect_id' => $redirect_id ],
			[ '%d' ]
		);

		return false !== $result;
	}

	/**
	 * Get all scheduled redirects
	 *
	 * @param int $limit  Limit number of results.
	 * @param int $offset Offset for pagination.
	 * @return array Array of schedule objects
	 */
	public static function get_all_scheduled( int $limit = 100, int $offset = 0 ): array {
		global $wpdb;

		$table_name = self::get_table_name();
		$limit      = max( 0, $limit );
		$offset     = max( 0, $offset );

		return $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->prepare(
				'SELECT * FROM %i ORDER BY created_at DESC LIMIT %d OFFSET %d',
				$table_name,
				$limit,
				$offset
			)
		);
	}

	/**
	 * Get upcoming scheduled activations/deactivations
	 *
	 * @param string $type Type of schedule: 'start', 'end', or 'both'.
	 * @param int    $limit Limit number of results.
	 * @return array Array of schedule objects
	 */
	public static function get_upcoming_schedules( string $type = 'both', int $limit = 50 ): array {
		global $wpdb;

		$table_name = self::get_table_name();
		$limit      = max( 0, $limit );
		$now        = current_time( 'mysql' );

		$where_clauses = [];

		if ( 'start' === $type || 'both' === $type ) {
			$where_clauses[] = $wpdb->prepare( 'scheduled_start > %s', $now );
		}

		if ( 'end' === $type || 'both' === $type ) {
			$where_clauses[] = $wpdb->prepare( 'scheduled_end > %s', $now );
		}

		if ( empty( $where_clauses ) ) {
			return [];
		}

		$where = implode( ' OR ', $where_clauses );

		// The $where variable contains already-prepared clauses from $wpdb->prepare() above.
		return $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$wpdb->prepare(
				"SELECT * FROM %i WHERE {$where} ORDER BY LEAST(COALESCE(scheduled_start, '9999-12-31'), COALESCE(scheduled_end, '9999-12-31')) ASC LIMIT %d", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $where contains prepared clauses.
				$table_name,
				$limit
			)
		);
	}

	/**
	 * Sanitize datetime string
	 *
	 * @param string|null $datetime Datetime string (assumed to be in site timezone).
	 * @return string|null Sanitized datetime in MySQL format (site timezone) or null
	 */
	private static function sanitize_datetime( ?string $datetime ): ?string {
		if ( empty( $datetime ) || 'null' === $datetime ) {
			return null;
		}

		$date = self::parse_datetime( $datetime );
		return $date ? $date->format( 'Y-m-d H:i:s' ) : null;
	}

	/**
	 * Parse a datetime string in the site timezone
	 *
	 * This is the canonical method for parsing datetime strings throughout the plugin.
	 * All datetime parsing should use this method to ensure consistent timezone handling.
	 *
	 * @param string|null $datetime Datetime string (Y-m-d H:i:s or similar format).
	 * @return DateTime|null DateTime object in site timezone or null on failure
	 */
	public static function parse_datetime( ?string $datetime ): ?\DateTime {
		if ( empty( $datetime ) || 'null' === $datetime ) {
			return null;
		}

		try {
			$date = date_create( $datetime, wp_timezone() );
			return ( false === $date ) ? null : $date;
		} catch ( Exception $e ) {
			return null;
		}
	}

	/**
	 * Parse a datetime string and return a Unix timestamp
	 *
	 * @param string|null $datetime Datetime string (Y-m-d H:i:s or similar format).
	 * @return int|null Unix timestamp or null on failure
	 */
	public static function parse_to_timestamp( ?string $datetime ): ?int {
		$date = self::parse_datetime( $datetime );
		return $date ? $date->getTimestamp() : null;
	}

	/**
	 * Delete all schedules (used on uninstall)
	 *
	 * @return bool True on success
	 */
	public static function delete_all_schedules(): bool {
		global $wpdb;

		$table_name = self::get_table_name();

		$result = $wpdb->query( $wpdb->prepare( 'TRUNCATE TABLE %i', $table_name ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching

		return false !== $result;
	}
}
