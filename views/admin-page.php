<?php
/**
 * Admin Page Template for Scheduled Redirects
 *
 * @package Scheduled_Redirects
 * @var array $redirects_data Data containing redirects with schedules
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

// Display success/error messages using wp_admin_notice() (WP 6.4+).
if ( isset( $_GET['saved'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$saved = absint( $_GET['saved'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( $saved > 0 ) {
		wp_admin_notice(
			sprintf(
				/* translators: %d: number of schedules saved */
				_n( '%d schedule saved successfully.', '%d schedules saved successfully.', $saved, 'scheduled-redirects' ),
				$saved
			),
			[
				'type'        => 'success',
				'dismissible' => true,
			]
		);
	}
}

if ( isset( $_GET['cleared'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$cleared = absint( $_GET['cleared'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( $cleared > 0 ) {
		wp_admin_notice(
			sprintf(
				/* translators: %d: number of schedules cleared */
				_n( '%d schedule cleared successfully.', '%d schedules cleared successfully.', $cleared, 'scheduled-redirects' ),
				$cleared
			),
			[
				'type'        => 'success',
				'dismissible' => true,
			]
		);
	}
}

if ( isset( $_GET['created'] ) && absint( $_GET['created'] ) > 0 ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	wp_admin_notice(
		__( 'Redirect created successfully!', 'scheduled-redirects' ),
		[
			'type'        => 'success',
			'dismissible' => true,
		]
	);
}

if ( isset( $_GET['error'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$error_key      = sanitize_text_field( wp_unslash( $_GET['error'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$error_messages = [
		'missing_fields' => __( 'Please fill in both Source URL and Target URL.', 'scheduled-redirects' ),
		'create_failed'  => __( 'Failed to create redirect. Please try again.', 'scheduled-redirects' ),
	];
	if ( isset( $error_messages[ $error_key ] ) ) {
		wp_admin_notice(
			$error_messages[ $error_key ],
			[
				'type'        => 'error',
				'dismissible' => true,
			]
		);
	}
}

if ( isset( $_GET['errors'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$errors_count = absint( $_GET['errors'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( $errors_count > 0 ) {
		wp_admin_notice(
			sprintf(
				/* translators: %d: number of errors */
				_n( '%d error occurred.', '%d errors occurred.', $errors_count, 'scheduled-redirects' ),
				$errors_count
			),
			[
				'type'        => 'error',
				'dismissible' => true,
			]
		);
	}

	// Display specific error messages.
	$transient_errors = get_transient( 'scheduled_redirects_errors' );
	if ( ! empty( $transient_errors ) ) {
		foreach ( $transient_errors as $transient_error ) {
			wp_admin_notice(
				$transient_error,
				[
					'type'        => 'error',
					'dismissible' => true,
				]
			);
		}
		delete_transient( 'scheduled_redirects_errors' );
	}
}
?>

<?php
$active_tab   = isset( $_GET['tab'] ) ? sanitize_text_field( wp_unslash( $_GET['tab'] ) ) : 'manage'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$tab_base_url = admin_url( 'tools.php?page=' . Scheduled_Redirects_Admin::PAGE_SLUG );
?>

<div class="wrap scheduled-redirects-admin">
	<h1><?php esc_html_e( 'Scheduled Redirects', 'scheduled-redirects' ); ?></h1>

	<!-- Main Navigation Tabs -->
	<nav class="nav-tab-wrapper">
		<a href="<?php echo esc_url( $tab_base_url ); ?>" class="nav-tab <?php echo 'manage' === $active_tab ? 'nav-tab-active' : ''; ?>">
			<?php esc_html_e( 'Manage Schedules', 'scheduled-redirects' ); ?>
		</a>
		<a href="<?php echo esc_url( add_query_arg( 'tab', 'create', $tab_base_url ) ); ?>" class="nav-tab <?php echo 'create' === $active_tab ? 'nav-tab-active' : ''; ?>">
			<?php esc_html_e( 'Create Redirect', 'scheduled-redirects' ); ?>
		</a>
	</nav>

	<?php if ( 'create' === $active_tab ) : ?>
	<!-- Create Tab Content -->
	<div class="tab-content tab-create">
		<p class="description">
			<?php esc_html_e( 'Create a new redirect with optional scheduling. If a start date is set in the future, the redirect will be disabled until then.', 'scheduled-redirects' ); ?>
		</p>

		<div class="scheduled-redirects-create-section">
			<form method="post" class="create-redirect-form">
				<?php wp_nonce_field( 'scheduled_redirects_create', 'scheduled_redirects_create_nonce' ); ?>
				<input type="hidden" name="scheduled_redirects_action" value="create_redirect" />

				<table class="form-table">
					<tr>
						<th scope="row">
							<label for="new-source-url"><?php esc_html_e( 'Source URL', 'scheduled-redirects' ); ?></label>
						</th>
						<td>
							<input
								type="text"
								id="new-source-url"
								name="new_source_url"
								class="regular-text code"
								placeholder="/old-page/"
								required
							/>
							<p class="description"><?php esc_html_e( 'The URL path to redirect from (e.g., /old-page/)', 'scheduled-redirects' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="new-target-url"><?php esc_html_e( 'Target URL', 'scheduled-redirects' ); ?></label>
						</th>
						<td>
							<input
								type="text"
								id="new-target-url"
								name="new_target_url"
								class="regular-text code"
								placeholder="/new-page/ or https://example.com/page/"
								required
							/>
							<p class="description"><?php esc_html_e( 'The URL to redirect to (relative or absolute)', 'scheduled-redirects' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label><?php esc_html_e( 'Redirect Type', 'scheduled-redirects' ); ?></label>
						</th>
						<td>
<select name="new_redirect_code" id="new-redirect-code">
							<option value="301"><?php esc_html_e( '301 - Permanent Redirect', 'scheduled-redirects' ); ?></option>
							<option value="302" selected><?php esc_html_e( '302 - Temporary Redirect', 'scheduled-redirects' ); ?></option>
								<option value="307"><?php esc_html_e( '307 - Temporary Redirect (Strict)', 'scheduled-redirects' ); ?></option>
								<option value="308"><?php esc_html_e( '308 - Permanent Redirect (Strict)', 'scheduled-redirects' ); ?></option>
							</select>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label><?php esc_html_e( 'Schedule', 'scheduled-redirects' ); ?></label>
						</th>
						<td>
							<div class="schedule-inputs">
								<div class="schedule-row">
									<label><?php esc_html_e( 'Start:', 'scheduled-redirects' ); ?></label>
									<input type="date" name="new_start_date" class="scheduled-date-input date-part" />
									<input type="time" name="new_start_time" class="scheduled-time-input time-part" value="00:00" />
								</div>
								<div class="schedule-row">
									<label><?php esc_html_e( 'End:', 'scheduled-redirects' ); ?></label>
									<input type="date" name="new_end_date" class="scheduled-date-input date-part" />
									<input type="time" name="new_end_time" class="scheduled-time-input time-part" value="23:59" />
								</div>
							</div>
							<p class="description"><?php esc_html_e( 'Leave empty for no schedule (redirect will be active immediately). If start date is in the future, redirect will be disabled until then.', 'scheduled-redirects' ); ?></p>
						</td>
					</tr>
				</table>

				<p class="submit">
					<input type="submit" class="button button-primary" value="<?php esc_attr_e( 'Create Redirect', 'scheduled-redirects' ); ?>" />
				</p>
			</form>
		</div>
	</div>

	<?php else : ?>
	<!-- Manage Tab Content -->
	<div class="tab-content tab-manage">
		<p class="description">
			<?php esc_html_e( 'Schedule activation and deactivation of Redirection Plugin redirects. Set start and end dates to automatically enable/disable redirects at specific times.', 'scheduled-redirects' ); ?>
		</p>

	<!-- Filter Tabs -->
		<?php
		$current_filter = isset( $_GET['filter'] ) ? sanitize_text_field( wp_unslash( $_GET['filter'] ) ) : 'scheduled'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$base_url       = admin_url( 'tools.php?page=' . Scheduled_Redirects_Admin::PAGE_SLUG );

		// Get counts for each filter.
		global $wpdb;
		$redirection_table = $wpdb->prefix . 'redirection_items';
		$scheduled_table   = Scheduled_Redirects_Database::get_table_name();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$counts = $wpdb->get_row(
			$wpdb->prepare(
				'SELECT
					COUNT(*) AS total_count,
					SUM(CASE WHEN s.redirect_id IS NOT NULL THEN 1 ELSE 0 END) AS scheduled_count,
					SUM(CASE WHEN r.status = %s THEN 1 ELSE 0 END) AS active_count,
					SUM(CASE WHEN r.status = %s THEN 1 ELSE 0 END) AS inactive_count
				FROM %i r
				LEFT JOIN %i s ON r.id = s.redirect_id
				WHERE r.status IN (%s, %s)',
				'enabled',
				'disabled',
				$redirection_table,
				$scheduled_table,
				'enabled',
				'disabled'
			)
		);

		$total_count     = (int) ( $counts->total_count ?? 0 );
		$scheduled_count = (int) ( $counts->scheduled_count ?? 0 );
		$active_count    = (int) ( $counts->active_count ?? 0 );
		$inactive_count  = (int) ( $counts->inactive_count ?? 0 );
		?>
	<!-- Filters and Search Container -->
	<div class="scheduled-redirects-filters-search">
		<ul class="subsubsub">
			<li>
				<a href="<?php echo esc_url( add_query_arg( 'filter', 'all', $base_url ) ); ?>" class="<?php echo 'all' === $current_filter ? 'current' : ''; ?>">
					<?php
					printf(
						/* translators: %s: count */
						esc_html__( 'All (%s)', 'scheduled-redirects' ),
						'<span class="count">' . esc_html( number_format_i18n( $total_count ) ) . '</span>'
					);
					?>
				</a> |
			</li>
			<li>
				<a href="<?php echo esc_url( add_query_arg( 'filter', 'scheduled', $base_url ) ); ?>" class="<?php echo 'scheduled' === $current_filter ? 'current' : ''; ?>">
					<?php
					printf(
						/* translators: %s: count */
						esc_html__( 'Scheduled (%s)', 'scheduled-redirects' ),
						'<span class="count">' . esc_html( number_format_i18n( $scheduled_count ) ) . '</span>'
					);
					?>
				</a> |
			</li>
			<li>
				<a href="<?php echo esc_url( add_query_arg( 'filter', 'active', $base_url ) ); ?>" class="<?php echo 'active' === $current_filter ? 'current' : ''; ?>">
					<?php
					printf(
						/* translators: %s: count */
						esc_html__( 'Active (%s)', 'scheduled-redirects' ),
						'<span class="count">' . esc_html( number_format_i18n( $active_count ) ) . '</span>'
					);
					?>
				</a> |
			</li>
			<li>
				<a href="<?php echo esc_url( add_query_arg( 'filter', 'inactive', $base_url ) ); ?>" class="<?php echo 'inactive' === $current_filter ? 'current' : ''; ?>">
					<?php
					printf(
						/* translators: %s: count */
						esc_html__( 'Inactive (%s)', 'scheduled-redirects' ),
						'<span class="count">' . esc_html( number_format_i18n( $inactive_count ) ) . '</span>'
					);
					?>
				</a>
			</li>
		</ul>

		<!-- Search Form -->
		<form method="get" class="scheduled-redirects-search">
			<input type="hidden" name="page" value="<?php echo esc_attr( Scheduled_Redirects_Admin::PAGE_SLUG ); ?>" />
			<?php if ( ! empty( $current_filter ) && 'all' !== $current_filter ) : ?>
				<input type="hidden" name="filter" value="<?php echo esc_attr( $current_filter ); ?>" />
			<?php endif; ?>
			<p class="search-box">
				<label class="screen-reader-text" for="redirect-search-input">
					<?php esc_html_e( 'Search redirects:', 'scheduled-redirects' ); ?>
				</label>
				<input type="search" id="redirect-search-input" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Search redirects...', 'scheduled-redirects' ); ?>" />
				<input type="submit" class="button" value="<?php esc_attr_e( 'Search', 'scheduled-redirects' ); ?>" />
			</p>
		</form>
	</div>

	<!-- Main Form -->
	<form method="post" id="scheduled-redirects-form" class="scheduled-redirects-form">
		<?php wp_nonce_field( 'scheduled_redirects_save', 'scheduled_redirects_nonce' ); ?>
		<input type="hidden" name="scheduled_redirects_action" value="save_schedules" />

		<table class="wp-list-table widefat fixed striped">
			<thead>
				<tr>
					<th scope="col" class="column-id"><?php esc_html_e( 'ID', 'scheduled-redirects' ); ?></th>
					<th scope="col" class="column-source"><?php esc_html_e( 'Source URL', 'scheduled-redirects' ); ?></th>
					<th scope="col" class="column-target"><?php esc_html_e( 'Target', 'scheduled-redirects' ); ?></th>
					<th scope="col" class="column-status"><?php esc_html_e( 'Status', 'scheduled-redirects' ); ?></th>
					<th scope="col" class="column-start"><?php esc_html_e( 'Scheduled Start', 'scheduled-redirects' ); ?></th>
					<th scope="col" class="column-end"><?php esc_html_e( 'Scheduled End', 'scheduled-redirects' ); ?></th>
					<th scope="col" class="column-actions"><?php esc_html_e( 'Actions', 'scheduled-redirects' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php if ( empty( $redirects_data['items'] ) ) : ?>
					<tr>
						<td colspan="7" class="no-items">
							<?php esc_html_e( 'No redirects found.', 'scheduled-redirects' ); ?>
						</td>
					</tr>
				<?php else : ?>
					<?php foreach ( $redirects_data['items'] as $item ) : ?>
						<?php
						$redirect        = $item['redirect'];
						$redirect_id     = $redirect->get_id();
						$scheduled_start = $item['scheduled_start'];
						$scheduled_end   = $item['scheduled_end'];

						// Convert MySQL datetime to separate date and time values using WordPress timezone.
						$timezone         = wp_timezone();
						$start_date_value = '';
						$start_time_value = '00:00';
						$end_date_value   = '';
						$end_time_value   = '23:59';

						if ( $scheduled_start ) {
							$start_date_obj = date_create( $scheduled_start, $timezone );
							if ( false !== $start_date_obj ) {
								$start_date_value = $start_date_obj->format( 'Y-m-d' );
								$start_time_value = $start_date_obj->format( 'H:i' );
							}
						}

						if ( $scheduled_end ) {
							$end_date_obj = date_create( $scheduled_end, $timezone );
							if ( false !== $end_date_obj ) {
								$end_date_value = $end_date_obj->format( 'Y-m-d' );
								$end_time_value = $end_date_obj->format( 'H:i' );
							}
						}

						// Get target URL.
						$target = '';
						if ( $redirect->match && method_exists( $redirect->match, 'get_data' ) ) {
							$match_data = $redirect->match->get_data();
							if ( is_array( $match_data ) && isset( $match_data['url'] ) ) {
								$target = $match_data['url'];
							}
						}
						?>
						<tr class="redirect-row" data-redirect-id="<?php echo esc_attr( $redirect_id ); ?>">
							<td class="column-id" data-label="<?php esc_attr_e( 'ID', 'scheduled-redirects' ); ?>">
								<strong><?php echo esc_html( $redirect_id ); ?></strong>
							</td>
							<td class="column-source" data-label="<?php esc_attr_e( 'Source', 'scheduled-redirects' ); ?>">
								<code><?php echo esc_html( $redirect->get_url() ); ?></code>
								<?php if ( $redirect->get_title() ) : ?>
									<br><span class="redirect-title"><?php echo esc_html( $redirect->get_title() ); ?></span>
								<?php endif; ?>
							</td>
							<td class="column-target" data-label="<?php esc_attr_e( 'Target', 'scheduled-redirects' ); ?>">
								<?php if ( $target ) : ?>
									<code><?php echo esc_html( $target ); ?></code>
								<?php else : ?>
									<span class="dashicons dashicons-minus"></span>
								<?php endif; ?>
							</td>
							<td class="column-status" data-label="<?php esc_attr_e( 'Status', 'scheduled-redirects' ); ?>">
								<?php echo Scheduled_Redirects_Admin::get_status_badge( $redirect, $scheduled_start, $scheduled_end ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							</td>
							<td class="column-start" data-label="<?php esc_attr_e( 'Start', 'scheduled-redirects' ); ?>">
								<div class="datetime-picker-wrapper">
									<input
										type="date"
										name="scheduled_start_date[<?php echo esc_attr( $redirect_id ); ?>]"
										value="<?php echo esc_attr( $start_date_value ); ?>"
										class="scheduled-date-input date-part"
										placeholder="YYYY-MM-DD"
										aria-label="<?php esc_attr_e( 'Scheduled start date', 'scheduled-redirects' ); ?>"
									/>
									<input
										type="time"
										name="scheduled_start_time[<?php echo esc_attr( $redirect_id ); ?>]"
										value="<?php echo esc_attr( $start_time_value ); ?>"
										class="scheduled-time-input time-part"
										aria-label="<?php esc_attr_e( 'Scheduled start time', 'scheduled-redirects' ); ?>"
									/>
								</div>
							</td>
							<td class="column-end" data-label="<?php esc_attr_e( 'End', 'scheduled-redirects' ); ?>">
								<div class="datetime-picker-wrapper">
									<input
										type="date"
										name="scheduled_end_date[<?php echo esc_attr( $redirect_id ); ?>]"
										value="<?php echo esc_attr( $end_date_value ); ?>"
										class="scheduled-date-input date-part"
										placeholder="YYYY-MM-DD"
										aria-label="<?php esc_attr_e( 'Scheduled end date', 'scheduled-redirects' ); ?>"
									/>
									<input
										type="time"
										name="scheduled_end_time[<?php echo esc_attr( $redirect_id ); ?>]"
										value="<?php echo esc_attr( $end_time_value ); ?>"
										class="scheduled-time-input time-part"
										aria-label="<?php esc_attr_e( 'Scheduled end time', 'scheduled-redirects' ); ?>"
									/>
								</div>
							</td>
							<td class="column-actions" data-label="<?php esc_attr_e( 'Actions', 'scheduled-redirects' ); ?>">
								<?php if ( $item['has_schedule'] ) : ?>
									<button
										type="submit"
										form="clear-schedule-form-<?php echo esc_attr( $redirect_id ); ?>"
										class="button button-small clear-schedule"
										data-redirect-id="<?php echo esc_attr( $redirect_id ); ?>"
										aria-label="<?php esc_attr_e( 'Clear schedule', 'scheduled-redirects' ); ?>"
									>
										<?php esc_html_e( 'Clear', 'scheduled-redirects' ); ?>
									</button>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
			</tbody>
		</table>

		<?php if ( ! empty( $redirects_data['items'] ) ) : ?>
			<div class="tablenav bottom">
				<div class="alignleft actions">
					<input type="submit" name="submit" id="submit" class="button button-primary" value="<?php esc_attr_e( 'Save Schedules', 'scheduled-redirects' ); ?>" />
				</div>

				<?php if ( $redirects_data['total_pages'] > 1 ) : ?>
					<div class="tablenav-pages">
						<?php
						$page_links = paginate_links(
							[
								'base'      => add_query_arg( 'paged', '%#%' ),
								'format'    => '',
								'prev_text' => __( '&laquo;', 'scheduled-redirects' ),
								'next_text' => __( '&raquo;', 'scheduled-redirects' ),
								'total'     => $redirects_data['total_pages'],
								'current'   => $redirects_data['current_page'],
							]
						);

						if ( $page_links ) {
							echo '<span class="displaying-num">' . sprintf(
								/* translators: %d: total number of redirects */
								esc_html( _n( '%d redirect', '%d redirects', $redirects_data['total'], 'scheduled-redirects' ) ),
								esc_html( number_format_i18n( $redirects_data['total'] ) )
							) . '</span>';
							echo '<span class="pagination-links">' . $page_links . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
						}
						?>
					</div>
				<?php endif; ?>

				<br class="clear" />
			</div>
		<?php endif; ?>
	</form>

		<?php
		// Add hidden forms for clear schedule buttons (outside main form to avoid nesting issues).
		foreach ( $redirects_data['items'] as $item ) :
			if ( $item['has_schedule'] ) :
				$clear_redirect_id = $item['redirect']->get_id();
				?>
			<form method="post" id="clear-schedule-form-<?php echo esc_attr( $clear_redirect_id ); ?>" style="display:none;">
				<?php wp_nonce_field( 'scheduled_redirects_save', 'scheduled_redirects_nonce' ); ?>
				<input type="hidden" name="scheduled_redirects_action" value="clear_schedule" />
				<input type="hidden" name="redirect_id" value="<?php echo esc_attr( $clear_redirect_id ); ?>" />
			</form>
				<?php
			endif;
	endforeach;
		?>

	</div><!-- .tab-manage -->
	<?php endif; ?>
</div>
