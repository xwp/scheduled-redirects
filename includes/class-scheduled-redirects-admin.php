<?php
/**
 * Admin class for Scheduled Redirects
 *
 * Handles admin menu, page rendering, and form processing.
 *
 * @package Scheduled_Redirects
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

/**
 * Scheduled_Redirects_Admin class
 */
class Scheduled_Redirects_Admin {

	/**
	 * Page slug
	 *
	 * @var string
	 */
	const PAGE_SLUG = 'scheduled-redirects';

	/**
	 * Default number of redirects per page
	 *
	 * @var int
	 */
	const DEFAULT_PER_PAGE = 25;

	/**
	 * Initialize the admin class
	 */
	public static function init() {
		// Add admin menu.
		add_action( 'admin_menu', [ __CLASS__, 'add_admin_menu' ] );

		// Enqueue assets.
		add_action( 'admin_enqueue_scripts', [ __CLASS__, 'enqueue_assets' ] );

		// Handle form submission.
		add_action( 'admin_init', [ __CLASS__, 'handle_form_submission' ] );
	}

	/**
	 * Get the number of items per page (filterable)
	 *
	 * @return int Number of items per page
	 */
	public static function get_per_page() {
		/**
		 * Filter the number of redirects displayed per page
		 *
		 * @param int $per_page Number of items per page. Default 25.
		 */
		return (int) apply_filters( 'scheduled_redirects_per_page', self::DEFAULT_PER_PAGE );
	}

	/**
	 * Add admin menu item
	 */
	public static function add_admin_menu() {
		add_submenu_page(
			'tools.php',
			__( 'Scheduled Redirects', 'scheduled-redirects' ),
			__( 'Scheduled Redirects', 'scheduled-redirects' ),
			'manage_options',
			self::PAGE_SLUG,
			[ __CLASS__, 'render_admin_page' ]
		);
	}

	/**
	 * Enqueue admin assets
	 *
	 * @param string $hook Current admin page hook.
	 */
	public static function enqueue_assets( $hook ) {
		// Only load on our admin page.
		if ( 'tools_page_' . self::PAGE_SLUG !== $hook ) {
			return;
		}

		// Enqueue CSS.
		wp_enqueue_style(
			'scheduled-redirects-admin',
			SCHEDULED_REDIRECTS_URL . 'assets/css/admin.css',
			[],
			SCHEDULED_REDIRECTS_VERSION
		);

		// Enqueue vanilla JavaScript (no jQuery).
		wp_enqueue_script(
			'scheduled-redirects-admin',
			SCHEDULED_REDIRECTS_URL . 'assets/js/admin.js',
			[], // No dependencies.
			SCHEDULED_REDIRECTS_VERSION,
			true // Load in footer.
		);

		// Pass data to JavaScript (ajaxurl is globally available in admin).
		wp_localize_script(
			'scheduled-redirects-admin',
			'scheduledRedirects',
			[
				'nonce'     => wp_create_nonce( 'scheduled_redirects_ajax' ),
				'timezone'  => wp_timezone_string(),
				'gmtOffset' => get_option( 'gmt_offset' ),
				'i18n'      => [
					'scheduled'  => __( 'Scheduled', 'scheduled-redirects' ),
					'onSchedule' => __( 'On Schedule', 'scheduled-redirects' ),
					'expired'    => __( 'Expired', 'scheduled-redirects' ),
				],
			]
		);
	}

	/**
	 * Render the admin page
	 */
	public static function render_admin_page() {
		// Check user capabilities.
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'scheduled-redirects' ) );
		}

		// Check if Action Scheduler is available.
		if ( ! function_exists( 'as_schedule_single_action' ) ) {
			?>
			<div class="wrap">
				<h1><?php esc_html_e( 'Scheduled Redirects', 'scheduled-redirects' ); ?></h1>
				<div class="notice notice-error">
					<p>
						<strong><?php esc_html_e( 'Action Scheduler Required', 'scheduled-redirects' ); ?></strong>
					</p>
					<p>
						<?php esc_html_e( 'Scheduled Redirects requires Action Scheduler to function. Without it, you cannot schedule redirect activation or deactivation.', 'scheduled-redirects' ); ?>
					</p>
					<p>
						<?php
						printf(
							/* translators: %1$s: Action Scheduler link, %2$s: Rank Math Pro link */
							esc_html__( 'Please install %1$s or %2$s (which includes Action Scheduler) to use this plugin.', 'scheduled-redirects' ),
							'<a href="https://wordpress.org/plugins/action-scheduler/" target="_blank">Action Scheduler</a>',
							'<a href="https://rankmath.com/" target="_blank">Rank Math Pro</a>'
						);
						?>
					</p>
				</div>
			</div>
			<?php
			return;
		}

		// Get current page number.
		$paged = isset( $_GET['paged'] ) ? absint( $_GET['paged'] ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		// Get search query.
		$search = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		// Get filter (default to 'scheduled' to show scheduled redirects first).
		$filter = isset( $_GET['filter'] ) ? sanitize_text_field( wp_unslash( $_GET['filter'] ) ) : 'scheduled'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		// Get redirects with schedules.
		$redirects_data = self::get_redirects_with_schedules( $paged, $search, $filter );

		// Include the template.
		include SCHEDULED_REDIRECTS_PATH . 'views/admin-page.php';
	}

	/**
	 * Get redirects with their schedules
	 *
	 * @param int    $paged  Current page number.
	 * @param string $search Search query.
	 * @param string $filter Filter type: 'all', 'scheduled', 'active', 'inactive'.
	 * @return array Array with 'items', 'total', 'total_pages'
	 */
	private static function get_redirects_with_schedules( $paged = 1, $search = '', $filter = 'all' ) {
		global $wpdb;

		$per_page = self::get_per_page();
		$offset   = ( $paged - 1 ) * $per_page;

		// Build query to get redirects.
		$redirection_table = $wpdb->prefix . 'redirection_items';
		$scheduled_table   = Scheduled_Redirects_Database::get_table_name();

		$where      = [ "r.status IN ('enabled', 'disabled')" ];
		$where_args = [];

		// Add filter condition.
		if ( 'scheduled' === $filter ) {
			$where[] = '(s.scheduled_start IS NOT NULL OR s.scheduled_end IS NOT NULL)';
		} elseif ( 'active' === $filter ) {
			$where[] = "r.status = 'enabled'";
		} elseif ( 'inactive' === $filter ) {
			$where[] = "r.status = 'disabled'";
		}

		// Add search condition.
		if ( ! empty( $search ) ) {
			$where[]      = '(r.url LIKE %s OR r.action_data LIKE %s OR r.title LIKE %s)';
			$search_term  = '%' . $wpdb->esc_like( $search ) . '%';
			$where_args[] = $search_term;
			$where_args[] = $search_term;
			$where_args[] = $search_term;
		}

		$where_sql = implode( ' AND ', $where );

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching

		// Get total count for pagination.
		$count_query = "SELECT COUNT(*)
			FROM %i r
			LEFT JOIN %i s ON r.id = s.redirect_id
			WHERE {$where_sql}";
		$count_args  = array_merge( [ $redirection_table, $scheduled_table ], $where_args );
		$total       = (int) $wpdb->get_var( $wpdb->prepare( $count_query, $count_args ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared

		// Get paginated results.
		$results_query = "SELECT r.*, s.scheduled_start, s.scheduled_end, s.created_at as schedule_created_at
			FROM %i r
			LEFT JOIN %i s ON r.id = s.redirect_id
			WHERE {$where_sql}
			ORDER BY r.id DESC
			LIMIT %d OFFSET %d";
		$results_args  = array_merge( [ $redirection_table, $scheduled_table ], $where_args, [ $per_page, $offset ] );
		$results       = $wpdb->get_results( $wpdb->prepare( $results_query, $results_args ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared

		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching

		// Convert to Red_Item objects and add schedule info.
		$items = [];
		foreach ( $results as $row ) {
			/** @disregard P1009 Undefined type -- Red_Item is defined in the Redirection plugin. */
			$redirect = new Red_Item( $row );

			$items[] = [
				'redirect'        => $redirect,
				'scheduled_start' => $row->scheduled_start,
				'scheduled_end'   => $row->scheduled_end,
				'has_schedule'    => ! empty( $row->scheduled_start ) || ! empty( $row->scheduled_end ),
			];
		}

		return [
			'items'        => $items,
			'total'        => (int) $total,
			'total_pages'  => ceil( $total / $per_page ),
			'current_page' => $paged,
			'per_page'     => $per_page,
		];
	}

	/**
	 * Handle form submission
	 */
	public static function handle_form_submission() {
		// Check if this is our form submission.
		if ( ! isset( $_POST['scheduled_redirects_action'] ) ) {
			return;
		}

		// Check user capabilities.
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to perform this action.', 'scheduled-redirects' ) );
		}

		$action = sanitize_text_field( wp_unslash( $_POST['scheduled_redirects_action'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing

		// Handle create_redirect with its own nonce.
		if ( 'create_redirect' === $action ) {
			self::create_redirect();
			return;
		}

		// Verify nonce for other actions.
		if ( ! isset( $_POST['scheduled_redirects_nonce'] ) ||
			! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['scheduled_redirects_nonce'] ) ), 'scheduled_redirects_save' ) ) {
			wp_die( esc_html__( 'Security check failed', 'scheduled-redirects' ) );
		}

		switch ( $action ) {
			case 'save_schedules':
				self::save_schedules();
				break;

			case 'clear_schedule':
				self::clear_single_schedule();
				break;

			case 'bulk_clear':
				self::bulk_clear_schedules();
				break;
		}
	}

	/**
	 * Save schedules from form submission
	 */
	private static function save_schedules() {
		$saved_count = 0;
		$error_count = 0;
		$errors      = [];

		// Get scheduled dates and times. Nonce verified in handle_form_submission().
		$scheduled_start_dates = isset( $_POST['scheduled_start_date'] ) ? wp_unslash( $_POST['scheduled_start_date'] ) : []; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.Security.NonceVerification.Missing
		$scheduled_start_times = isset( $_POST['scheduled_start_time'] ) ? wp_unslash( $_POST['scheduled_start_time'] ) : []; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.Security.NonceVerification.Missing
		$scheduled_end_dates   = isset( $_POST['scheduled_end_date'] ) ? wp_unslash( $_POST['scheduled_end_date'] ) : []; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.Security.NonceVerification.Missing
		$scheduled_end_times   = isset( $_POST['scheduled_end_time'] ) ? wp_unslash( $_POST['scheduled_end_time'] ) : []; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.Security.NonceVerification.Missing

		// Process each redirect.
		foreach ( $scheduled_start_dates as $redirect_id => $start_date_value ) {
			$redirect_id = absint( $redirect_id );
			if ( ! $redirect_id ) {
				continue;
			}

			// Get time values (with defaults).
			$start_time_value = isset( $scheduled_start_times[ $redirect_id ] ) && ! empty( $scheduled_start_times[ $redirect_id ] ) ? $scheduled_start_times[ $redirect_id ] : '00:00';
			$end_date_value   = isset( $scheduled_end_dates[ $redirect_id ] ) ? $scheduled_end_dates[ $redirect_id ] : '';
			$end_time_value   = isset( $scheduled_end_times[ $redirect_id ] ) && ! empty( $scheduled_end_times[ $redirect_id ] ) ? $scheduled_end_times[ $redirect_id ] : '23:59';

			// Combine date and time into MySQL datetime.
			$start_date = self::combine_date_time_to_mysql( $start_date_value, $start_time_value );
			$end_date   = self::combine_date_time_to_mysql( $end_date_value, $end_time_value );

			// Validate dates.
			$validation = self::validate_dates( $start_date, $end_date, $redirect_id );
			if ( is_wp_error( $validation ) ) {
				$errors[] = $validation->get_error_message();
				++$error_count;
				continue;
			}

			// Save to database.
			$saved = Scheduled_Redirects_Database::save_schedule( $redirect_id, $start_date, $end_date );

			if ( $saved ) {
				// Schedule with Action Scheduler.
				Scheduled_Redirects_Scheduler::schedule_redirect( $redirect_id, $start_date, $end_date );

				// Update redirect status based on schedule.
				self::update_redirect_status_for_schedule( $redirect_id, $start_date, $end_date );

				++$saved_count;
			} else {
				++$error_count;
			}
		}

		// Redirect with success/error messages.
		$redirect_url = add_query_arg(
			[
				'page'   => self::PAGE_SLUG,
				'saved'  => $saved_count,
				'errors' => $error_count,
			],
			admin_url( 'tools.php' )
		);

		// Add error messages if any.
		if ( ! empty( $errors ) ) {
			set_transient( 'scheduled_redirects_errors', $errors, 30 );
		}

		wp_safe_redirect( $redirect_url );
		exit;
	}

	/**
	 * Clear a single schedule
	 */
	private static function clear_single_schedule() {
		$redirect_id = isset( $_POST['redirect_id'] ) ? absint( $_POST['redirect_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing

		if ( ! $redirect_id ) {
			wp_die( esc_html__( 'Invalid redirect ID', 'scheduled-redirects' ) );
		}

		// Clear from database.
		Scheduled_Redirects_Database::delete_schedule( $redirect_id );

		// Clear from Action Scheduler.
		Scheduled_Redirects_Scheduler::clear_schedule( $redirect_id );

		// Redirect back.
		$redirect_url = add_query_arg(
			[
				'page'    => self::PAGE_SLUG,
				'cleared' => 1,
			],
			admin_url( 'tools.php' )
		);

		wp_safe_redirect( $redirect_url );
		exit;
	}

	/**
	 * Bulk clear schedules
	 */
	private static function bulk_clear_schedules() {
		$redirect_ids = isset( $_POST['redirect_ids'] ) ? array_map( 'absint', (array) $_POST['redirect_ids'] ) : []; // phpcs:ignore WordPress.Security.NonceVerification.Missing

		$cleared_count = 0;

		foreach ( $redirect_ids as $redirect_id ) {
			if ( ! $redirect_id ) {
				continue;
			}

			// Clear from database.
			Scheduled_Redirects_Database::delete_schedule( $redirect_id );

			// Clear from Action Scheduler.
			Scheduled_Redirects_Scheduler::clear_schedule( $redirect_id );

			++$cleared_count;
		}

		// Redirect back.
		$redirect_url = add_query_arg(
			[
				'page'    => self::PAGE_SLUG,
				'cleared' => $cleared_count,
			],
			admin_url( 'tools.php' )
		);

		wp_safe_redirect( $redirect_url );
		exit;
	}

	/**
	 * Create a new redirect with schedule
	 */
	private static function create_redirect() {
		// Verify nonce.
		if ( ! isset( $_POST['scheduled_redirects_create_nonce'] ) ||
			! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['scheduled_redirects_create_nonce'] ) ), 'scheduled_redirects_create' ) ) {
			wp_die( esc_html__( 'Security check failed', 'scheduled-redirects' ) );
		}

		// Get form data.
		$source_url    = isset( $_POST['new_source_url'] ) ? sanitize_text_field( wp_unslash( $_POST['new_source_url'] ) ) : '';
		$target_url    = isset( $_POST['new_target_url'] ) ? esc_url_raw( wp_unslash( $_POST['new_target_url'] ) ) : '';
		$redirect_code = isset( $_POST['new_redirect_code'] ) ? absint( $_POST['new_redirect_code'] ) : 301;
		$start_date    = isset( $_POST['new_start_date'] ) ? sanitize_text_field( wp_unslash( $_POST['new_start_date'] ) ) : '';
		$start_time    = isset( $_POST['new_start_time'] ) ? sanitize_text_field( wp_unslash( $_POST['new_start_time'] ) ) : '00:00';
		$end_date      = isset( $_POST['new_end_date'] ) ? sanitize_text_field( wp_unslash( $_POST['new_end_date'] ) ) : '';
		$end_time      = isset( $_POST['new_end_time'] ) ? sanitize_text_field( wp_unslash( $_POST['new_end_time'] ) ) : '23:59';

		// Validate required fields.
		if ( empty( $source_url ) || empty( $target_url ) ) {
			wp_safe_redirect(
				add_query_arg(
					[
						'page'  => self::PAGE_SLUG,
						'error' => 'missing_fields',
					],
					admin_url( 'tools.php' )
				)
			);
			exit;
		}

		// Ensure source URL starts with /.
		if ( strpos( $source_url, '/' ) !== 0 && strpos( $source_url, 'http' ) !== 0 ) {
			$source_url = '/' . $source_url;
		}

		// Validate redirect code.
		$valid_codes = [ 301, 302, 307, 308 ];
		if ( ! in_array( $redirect_code, $valid_codes, true ) ) {
			$redirect_code = 301;
		}

		// Create the redirect using Redirection Plugin.
		$redirect_data = [
			'url'         => $source_url,
			'action_data' => [ 'url' => $target_url ],
			'action_type' => 'url',
			'action_code' => $redirect_code,
			'match_type'  => 'url',
			'group_id'    => self::get_default_group_id(),
			'enabled'     => true,
		];

		// Create the redirect.
		$redirect = Red_Item::create( $redirect_data );

		if ( is_wp_error( $redirect ) ) {
			wp_safe_redirect(
				add_query_arg(
					[
						'page'  => self::PAGE_SLUG,
						'error' => 'create_failed',
					],
					admin_url( 'tools.php' )
				)
			);
			exit;
		}

		$redirect_id = $redirect->get_id();

		// Convert dates to MySQL format.
		$scheduled_start = self::combine_date_time_to_mysql( $start_date, $start_time );
		$scheduled_end   = self::combine_date_time_to_mysql( $end_date, $end_time );

		// Save schedule if dates provided.
		if ( $scheduled_start || $scheduled_end ) {
			Scheduled_Redirects_Database::save_schedule( $redirect_id, $scheduled_start, $scheduled_end );
			Scheduled_Redirects_Scheduler::schedule_redirect( $redirect_id, $scheduled_start, $scheduled_end );
		}

		// Update redirect status based on schedule.
		self::update_redirect_status_for_schedule( $redirect_id, $scheduled_start, $scheduled_end );

		// Purge cache if redirect is enabled.
		if ( $redirect->is_enabled() ) {
			Scheduled_Redirects_Cache_Purger::purge_redirect_cache( $redirect_id, 'created' );
		}

		// Redirect with success message.
		wp_safe_redirect(
			add_query_arg(
				[
					'page'    => self::PAGE_SLUG,
					'created' => 1,
					'filter'  => 'scheduled',
				],
				admin_url( 'tools.php' )
			)
		);
		exit;
	}

	/**
	 * Get the default Redirection group ID
	 *
	 * @return int Group ID
	 */
	private static function get_default_group_id() {
		global $wpdb;

		// Try to get the default group from Redirection options.
		$options = get_option( 'redirection_options', [] );
		if ( ! empty( $options['last_group_id'] ) ) {
			return absint( $options['last_group_id'] );
		}

		// Fall back to first available group.
		$group_id = $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->prepare(
				"SELECT id FROM {$wpdb->prefix}redirection_groups WHERE status = %s ORDER BY id ASC LIMIT 1",
				'enabled'
			)
		);

		return $group_id ? absint( $group_id ) : 1;
	}

	/**
	 * Combine separate date and time inputs into MySQL datetime
	 *
	 * @param string $date_value Date value (Y-m-d) in site timezone.
	 * @param string $time_value Time value (H:i) in site timezone.
	 * @return string|null MySQL datetime (Y-m-d H:i:s) in site timezone or null
	 */
	private static function combine_date_time_to_mysql( $date_value, $time_value ) {
		if ( empty( $date_value ) ) {
			return null;
		}

		// Default time if not provided.
		if ( empty( $time_value ) ) {
			$time_value = '00:00';
		}

		// Combine date and time: 2024-01-15 14:30:00.
		$datetime_string = $date_value . ' ' . $time_value . ':00';

		$date = Scheduled_Redirects_Database::parse_datetime( $datetime_string );
		return $date ? $date->format( 'Y-m-d H:i:s' ) : null;
	}

	/**
	 * Validate scheduled dates
	 *
	 * @param string|null $start_date  Start date.
	 * @param string|null $end_date    End date.
	 * @param int         $redirect_id Redirect ID.
	 * @return true|WP_Error True if valid, WP_Error on failure
	 */
	private static function validate_dates( $start_date, $end_date, $redirect_id ) {
		// If both are null, that's OK (clearing schedule).
		if ( is_null( $start_date ) && is_null( $end_date ) ) {
			return true;
		}

		// Validate end date is after start date.
		if ( ! is_null( $start_date ) && ! is_null( $end_date ) ) {
			$start_timestamp = Scheduled_Redirects_Database::parse_to_timestamp( $start_date );
			$end_timestamp   = Scheduled_Redirects_Database::parse_to_timestamp( $end_date );

			if ( null === $start_timestamp ) {
				return new WP_Error(
					'invalid_date_format',
					sprintf(
						/* translators: %d: redirect ID */
						__( 'Invalid start date format for redirect #%d', 'scheduled-redirects' ),
						$redirect_id
					)
				);
			}

			if ( null === $end_timestamp ) {
				return new WP_Error(
					'invalid_date_format',
					sprintf(
						/* translators: %d: redirect ID */
						__( 'Invalid end date format for redirect #%d', 'scheduled-redirects' ),
						$redirect_id
					)
				);
			}

			if ( $end_timestamp <= $start_timestamp ) {
				return new WP_Error(
					'invalid_date_range',
					sprintf(
						/* translators: %d: redirect ID */
						__( 'End date must be after start date for redirect #%d', 'scheduled-redirects' ),
						$redirect_id
					)
				);
			}
		}

		return true;
	}

	/**
	 * Update redirect status based on schedule
	 *
	 * @param int         $redirect_id Redirect ID.
	 * @param string|null $start_date  Scheduled start date.
	 * @param string|null $end_date    Scheduled end date.
	 */
	private static function update_redirect_status_for_schedule( $redirect_id, $start_date, $end_date ) {
		$redirect = Red_Item::get_by_id( $redirect_id );
		if ( ! $redirect ) {
			return;
		}

		$now        = current_time( 'timestamp' ); // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp.Requested
		$is_enabled = $redirect->is_enabled();
		$start_time = Scheduled_Redirects_Database::parse_to_timestamp( $start_date );
		$end_time   = Scheduled_Redirects_Database::parse_to_timestamp( $end_date );

		// Determine what the status should be.
		$should_be_enabled = true;

		// If start date is in the future, disable now.
		if ( $start_time && $start_time > $now ) {
			$should_be_enabled = false;
		}

		// If end date is in the past, disable now.
		if ( $end_time && $end_time <= $now ) {
			$should_be_enabled = false;
		}

		// Update status if needed.
		if ( $should_be_enabled && ! $is_enabled ) {
			$redirect->enable();
		} elseif ( ! $should_be_enabled && $is_enabled ) {
			$redirect->disable();
		}
	}

	/**
	 * Get status badge HTML
	 *
	 * @param Red_Item    $redirect Redirect object.
	 * @param string|null $start    Scheduled start date.
	 * @param string|null $end      Scheduled end date.
	 * @return string HTML for status badge
	 */
	public static function get_status_badge( $redirect, $start, $end ) {
		$is_enabled = $redirect->is_enabled();
		$now        = current_time( 'timestamp' ); // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp.Requested
		$start_time = Scheduled_Redirects_Database::parse_to_timestamp( $start );
		$end_time   = Scheduled_Redirects_Database::parse_to_timestamp( $end );

		// Determine status.
		if ( $start_time && $start_time > $now ) {
			$status = 'scheduled';
			$label  = __( 'Scheduled', 'scheduled-redirects' );
		} elseif ( $end_time && $end_time > $now && ( ! $start_time || $start_time <= $now ) ) {
			$status = 'on-schedule';
			$label  = __( 'On Schedule', 'scheduled-redirects' );
		} elseif ( $end_time && $end_time <= $now ) {
			$status = 'expired';
			$label  = __( 'Expired', 'scheduled-redirects' );
		} elseif ( $is_enabled ) {
			$status = 'active';
			$label  = __( 'Active', 'scheduled-redirects' );
		} else {
			$status = 'inactive';
			$label  = __( 'Inactive', 'scheduled-redirects' );
		}

		return sprintf(
			'<span class="status-badge status-%1$s" data-status="%1$s"><span class="status-dot"></span>%2$s</span>',
			esc_attr( $status ),
			esc_html( $label )
		);
	}
}
