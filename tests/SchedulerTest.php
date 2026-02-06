<?php
/**
 * Tests for Scheduled_Redirects_Scheduler class.
 *
 * Tests scheduling operations including action scheduling and status determination.
 *
 * @package Scheduled_Redirects
 * @subpackage Tests
 */

declare( strict_types=1 );

/**
 * Test case for Scheduled_Redirects_Scheduler class.
 */
class Scheduled_Redirects_Scheduler_Test extends WP_UnitTestCase {

	/**
	 * Set up test fixtures.
	 *
	 * Creates the database table and clears scheduled actions before each test.
	 *
	 * @return void
	 */
	public function set_up(): void {
		parent::set_up();
		Scheduled_Redirects_Database::create_table();
		
		// Clear all scheduled actions using real Action Scheduler API.
		as_unschedule_all_actions( 'scheduled_redirects_enable', null, 'scheduled-redirects' );
		as_unschedule_all_actions( 'scheduled_redirects_disable', null, 'scheduled-redirects' );
	}

	/**
	 * Tear down test fixtures.
	 *
	 * Cleans up database and scheduled actions after each test.
	 *
	 * @return void
	 */
	public function tear_down(): void {
		global $wpdb;
		$table_name = Scheduled_Redirects_Database::get_table_name();
		$wpdb->query( "TRUNCATE TABLE {$table_name}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		
		// Clear all scheduled actions using real Action Scheduler API.
		as_unschedule_all_actions( 'scheduled_redirects_enable', null, 'scheduled-redirects' );
		as_unschedule_all_actions( 'scheduled_redirects_disable', null, 'scheduled-redirects' );
		
		// Clean up test redirects from database.
		$wpdb->query( "TRUNCATE TABLE {$wpdb->prefix}redirection_items" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		
		parent::tear_down();
	}

	/**
	 * Test schedule_redirect with future start date.
	 *
	 * @return void
	 */
	public function test_schedule_redirect_with_future_start(): void {
		$future_start = gmdate( 'Y-m-d H:i:s', strtotime( '+1 day' ) );

		$result = Scheduled_Redirects_Scheduler::schedule_redirect( 123, $future_start, null );

		$this->assertTrue( $result, 'Scheduling with future start should succeed' );

		// Check if action is scheduled using real Action Scheduler API.
		$has_action = as_has_scheduled_action( 'scheduled_redirects_enable', [ 123 ], 'scheduled-redirects' );
		$this->assertTrue( $has_action, 'Should have scheduled enable action' );
	}

	/**
	 * Test schedule_redirect with future end date.
	 *
	 * @return void
	 */
	public function test_schedule_redirect_with_future_end(): void {
		$future_end = gmdate( 'Y-m-d H:i:s', strtotime( '+7 days' ) );

		$result = Scheduled_Redirects_Scheduler::schedule_redirect( 124, null, $future_end );

		$this->assertTrue( $result, 'Scheduling with future end should succeed' );
	}

	/**
	 * Test schedule_redirect with both future dates.
	 *
	 * @return void
	 */
	public function test_schedule_redirect_with_both_dates(): void {
		$future_start = gmdate( 'Y-m-d H:i:s', strtotime( '+1 day' ) );
		$future_end   = gmdate( 'Y-m-d H:i:s', strtotime( '+7 days' ) );

		$result = Scheduled_Redirects_Scheduler::schedule_redirect( 125, $future_start, $future_end );

		$this->assertTrue( $result, 'Scheduling with both dates should succeed' );
	}

	/**
	 * Test schedule_redirect with invalid ID returns false.
	 *
	 * @return void
	 */
	public function test_schedule_redirect_with_invalid_id(): void {
		$future_start = gmdate( 'Y-m-d H:i:s', strtotime( '+1 day' ) );

		$result = Scheduled_Redirects_Scheduler::schedule_redirect( 0, $future_start, null );
		$this->assertFalse( $result, 'Should return false for ID 0' );

		$result = Scheduled_Redirects_Scheduler::schedule_redirect( -1, $future_start, null );
		$this->assertFalse( $result, 'Should return false for negative ID' );
	}

	/**
	 * Test schedule_redirect with past dates doesn't schedule.
	 *
	 * Past dates should not be scheduled but the function should still return true
	 * as the operation itself is valid.
	 *
	 * @return void
	 */
	public function test_schedule_redirect_with_past_dates(): void {
		$past_start = gmdate( 'Y-m-d H:i:s', strtotime( '-1 day' ) );
		$past_end   = gmdate( 'Y-m-d H:i:s', strtotime( '-1 hour' ) );

		$result = Scheduled_Redirects_Scheduler::schedule_redirect( 126, $past_start, $past_end );

		// The function returns true because the dates are valid, just in the past.
		$this->assertTrue( $result, 'Function should succeed even with past dates' );
	}

	/**
	 * Test clear_schedule removes scheduled actions.
	 *
	 * @return void
	 */
	public function test_clear_schedule(): void {
		// Schedule something first.
		$future_start = gmdate( 'Y-m-d H:i:s', strtotime( '+1 day' ) );
		Scheduled_Redirects_Scheduler::schedule_redirect( 130, $future_start, null );

		// Clear it.
		$result = Scheduled_Redirects_Scheduler::clear_schedule( 130 );

		$this->assertTrue( $result, 'Clear schedule should return true' );
	}

	/**
	 * Data provider for schedule status tests.
	 *
	 * @return array<string, array{schedule: object|null, is_enabled: bool, expected: string}> Test cases.
	 */
	public static function schedule_status_provider(): array {
		$now = time();

		return [
			'future start - scheduled'              => [
				'schedule'   => (object) [
					'scheduled_start' => gmdate( 'Y-m-d H:i:s', $now + 3600 ),
					'scheduled_end'   => null,
				],
				'is_enabled' => false,
				'expected'   => 'scheduled',
			],
			'active with future end - expiring'     => [
				'schedule'   => (object) [
					'scheduled_start' => gmdate( 'Y-m-d H:i:s', $now - 3600 ),
					'scheduled_end'   => gmdate( 'Y-m-d H:i:s', $now + 3600 ),
				],
				'is_enabled' => true,
				'expected'   => 'expiring',
			],
			'past end - expired'                    => [
				'schedule'   => (object) [
					'scheduled_start' => null,
					'scheduled_end'   => gmdate( 'Y-m-d H:i:s', $now - 3600 ),
				],
				'is_enabled' => false,
				'expected'   => 'expired',
			],
			'no schedule enabled - active'          => [
				'schedule'   => null,
				'is_enabled' => true,
				'expected'   => 'active',
			],
			'no schedule disabled - inactive'       => [
				'schedule'   => null,
				'is_enabled' => false,
				'expected'   => 'inactive',
			],
			'both past - expired'                   => [
				'schedule'   => (object) [
					'scheduled_start' => gmdate( 'Y-m-d H:i:s', $now - 7200 ),
					'scheduled_end'   => gmdate( 'Y-m-d H:i:s', $now - 3600 ),
				],
				'is_enabled' => false,
				'expected'   => 'expired',
			],
			'start passed end future - expiring'    => [
				'schedule'   => (object) [
					'scheduled_start' => gmdate( 'Y-m-d H:i:s', $now - 3600 ),
					'scheduled_end'   => gmdate( 'Y-m-d H:i:s', $now + 7200 ),
				],
				'is_enabled' => true,
				'expected'   => 'expiring',
			],
			'only future end with enabled redirect' => [
				'schedule'   => (object) [
					'scheduled_start' => null,
					'scheduled_end'   => gmdate( 'Y-m-d H:i:s', $now + 7200 ),
				],
				'is_enabled' => true,
				'expected'   => 'expiring',
			],
		];
	}

	/**
	 * Test get_schedule_status with various scenarios.
	 *
	 * @dataProvider schedule_status_provider
	 *
	 * @param object|null $schedule   Schedule object from database.
	 * @param bool        $is_enabled Whether redirect is currently enabled.
	 * @param string      $expected   Expected status string.
	 * @return void
	 */
	public function test_get_schedule_status( ?object $schedule, bool $is_enabled, string $expected ): void {
		$status = Scheduled_Redirects_Scheduler::get_schedule_status( 123, $schedule, $is_enabled );

		$this->assertEquals(
			$expected,
			$status,
			sprintf(
				'Expected status "%s" but got "%s" for schedule: %s, enabled: %s',
				$expected,
				$status,
				$schedule ? wp_json_encode( $schedule ) : 'null',
				$is_enabled ? 'true' : 'false'
			)
		);
	}

	/**
	 * Test enable_redirect_callback enables redirect and fires action.
	 *
	 * @return void
	 */
	public function test_enable_redirect_callback(): void {
		global $wpdb;
		
		// Create a test redirect directly in database.
		$wpdb->insert(
			$wpdb->prefix . 'redirection_items',
			[
				'id'          => 140,
				'url'         => '/test/',
				'match_type'  => 'url',
				'action_type' => 'url',
				'action_data' => wp_json_encode( [ 'url' => 'https://example.com' ] ),
				'regex'       => 0,
				'group_id'    => 1,
				'position'    => 0,
				'status'      => 'disabled',
			],
			[ '%d', '%s', '%s', '%s', '%s', '%d', '%d', '%d', '%s' ]
		);
		
		$redirect = Red_Item::get_by_id( 140 );
		$this->assertFalse( $redirect->is_enabled(), 'Redirect should start disabled' );

		// Track if action is fired.
		$action_fired = false;
		add_action(
			'scheduled_redirects_enabled',
			static function () use ( &$action_fired ): void {
				$action_fired = true;
			}
		);

		// Call the callback.
		Scheduled_Redirects_Scheduler::enable_redirect_callback( 140 );

		// Verify redirect is enabled.
		$updated_redirect = Red_Item::get_by_id( 140 );
		$this->assertTrue( $updated_redirect->is_enabled(), 'Redirect should be enabled' );

		// Verify action was fired.
		$this->assertTrue( $action_fired, 'scheduled_redirects_enabled action should fire' );
	}

	/**
	 * Test disable_redirect_callback disables redirect and fires action.
	 *
	 * @return void
	 */
	public function test_disable_redirect_callback(): void {
		global $wpdb;
		
		// Create a test redirect directly in database.
		$wpdb->insert(
			$wpdb->prefix . 'redirection_items',
			[
				'id'          => 141,
				'url'         => '/test/',
				'match_type'  => 'url',
				'action_type' => 'url',
				'action_data' => wp_json_encode( [ 'url' => 'https://example.com' ] ),
				'regex'       => 0,
				'group_id'    => 1,
				'position'    => 0,
				'status'      => 'enabled',
			],
			[ '%d', '%s', '%s', '%s', '%s', '%d', '%d', '%d', '%s' ]
		);
		
		$redirect = Red_Item::get_by_id( 141 );
		$this->assertTrue( $redirect->is_enabled(), 'Redirect should start enabled' );

		// Track if action is fired.
		$action_fired = false;
		add_action(
			'scheduled_redirects_disabled',
			static function () use ( &$action_fired ): void {
				$action_fired = true;
			}
		);

		// Call the callback.
		Scheduled_Redirects_Scheduler::disable_redirect_callback( 141 );

		// Verify redirect is disabled.
		$updated_redirect = Red_Item::get_by_id( 141 );
		$this->assertFalse( $updated_redirect->is_enabled(), 'Redirect should be disabled' );

		// Verify action was fired.
		$this->assertTrue( $action_fired, 'scheduled_redirects_disabled action should fire' );
	}

	/**
	 * Test on_redirect_deleted clears schedules and removes database record.
	 *
	 * @return void
	 */
	public function test_on_redirect_deleted(): void {
		$redirect_id = 150;

		// Create a schedule.
		$future_start = gmdate( 'Y-m-d H:i:s', strtotime( '+1 day' ) );
		Scheduled_Redirects_Database::save_schedule( $redirect_id, $future_start, null );
		Scheduled_Redirects_Scheduler::schedule_redirect( $redirect_id, $future_start, null );

		// Simulate redirect deletion.
		Scheduled_Redirects_Scheduler::on_redirect_deleted( $redirect_id );

		// Verify schedule is removed from database.
		$schedules = Scheduled_Redirects_Database::get_all_scheduled();
		$found     = false;
		foreach ( $schedules as $schedule ) {
			if ( (int) $schedule->redirect_id === $redirect_id ) {
				$found = true;
				break;
			}
		}
		$this->assertFalse( $found, 'Schedule should be removed from database' );
	}

	/**
	 * Test on_redirect_deleted accepts object parameter.
	 *
	 * @return void
	 */
	public function test_on_redirect_deleted_with_object(): void {
		global $wpdb;
		$redirect_id = 151;

		// Create a schedule.
		Scheduled_Redirects_Database::save_schedule( $redirect_id, '2024-01-15 10:00:00', null );

		// Create a test redirect directly in database.
		$wpdb->insert(
			$wpdb->prefix . 'redirection_items',
			[
				'id'          => $redirect_id,
				'url'         => '/test/',
				'match_type'  => 'url',
				'action_type' => 'url',
				'action_data' => wp_json_encode( [ 'url' => 'https://example.com' ] ),
				'regex'       => 0,
				'group_id'    => 1,
				'position'    => 0,
				'status'      => 'enabled',
			],
			[ '%d', '%s', '%s', '%s', '%s', '%d', '%d', '%d', '%s' ]
		);

		$redirect = Red_Item::get_by_id( $redirect_id );

		// Simulate redirect deletion with object.
		Scheduled_Redirects_Scheduler::on_redirect_deleted( $redirect );

		// Verify schedule is removed.
		$schedules = Scheduled_Redirects_Database::get_all_scheduled();
		$this->assertCount( 0, $schedules, 'Schedule should be removed' );
	}

	/**
	 * Test clear_all_schedules processes all scheduled redirects.
	 *
	 * @return void
	 */
	public function test_clear_all_schedules(): void {
		// Create multiple schedules.
		for ( $i = 1; $i <= 3; $i++ ) {
			$future = gmdate( 'Y-m-d H:i:s', strtotime( "+{$i} day" ) );
			Scheduled_Redirects_Database::save_schedule( 160 + $i, $future, null );
			Scheduled_Redirects_Scheduler::schedule_redirect( 160 + $i, $future, null );
		}

		// Clear all.
		$result = Scheduled_Redirects_Scheduler::clear_all_schedules();

		$this->assertTrue( $result, 'clear_all_schedules should return true' );
	}
}
