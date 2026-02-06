<?php
/**
 * Tests for Scheduled_Redirects_Database class.
 *
 * Tests database operations including schedule saving, retrieval, and datetime parsing.
 *
 * @package Scheduled_Redirects
 * @subpackage Tests
 */

declare( strict_types=1 );

/**
 * Test case for Scheduled_Redirects_Database class.
 */
class Scheduled_Redirects_Database_Test extends WP_UnitTestCase {

	/**
	 * Set up test fixtures.
	 *
	 * Creates the database table before each test.
	 *
	 * @return void
	 */
	public function set_up(): void {
		parent::set_up();
		Scheduled_Redirects_Database::create_table();
	}

	/**
	 * Tear down test fixtures.
	 *
	 * Cleans up database after each test.
	 *
	 * @return void
	 */
	public function tear_down(): void {
		global $wpdb;
		$table_name = Scheduled_Redirects_Database::get_table_name();
		$wpdb->query( "TRUNCATE TABLE {$table_name}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		parent::tear_down();
	}

	/**
	 * Test that the table is created successfully.
	 *
	 * @return void
	 */
	public function test_create_table(): void {
		global $wpdb;

		$table_name = Scheduled_Redirects_Database::get_table_name();
		$exists     = $wpdb->get_var(
			$wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table_name ) )
		);

		$this->assertEquals( $table_name, $exists, 'Database table should exist after creation' );
	}

	/**
	 * Data provider for datetime parsing tests.
	 *
	 * @return array<string, array{input: string|null, expect_valid: bool}> Test cases.
	 */
	public static function datetime_parsing_provider(): array {
		return [
			'valid datetime with time'    => [
				'input'        => '2024-01-15 14:30:00',
				'expect_valid' => true,
			],
			'valid date only'             => [
				'input'        => '2024-01-15',
				'expect_valid' => true,
			],
			'valid datetime ISO format'   => [
				'input'        => '2024-01-15T14:30:00',
				'expect_valid' => true,
			],
			'empty string'                => [
				'input'        => '',
				'expect_valid' => false,
			],
			'null value'                  => [
				'input'        => null,
				'expect_valid' => false,
			],
			'string null'                 => [
				'input'        => 'null',
				'expect_valid' => false,
			],
			'invalid format not-a-date'   => [
				'input'        => 'not-a-date',
				'expect_valid' => false,
			],
			'invalid format random chars' => [
				'input'        => 'abc123',
				'expect_valid' => false,
			],
		];
	}

	/**
	 * Test parse_datetime with various inputs.
	 *
	 * @dataProvider datetime_parsing_provider
	 *
	 * @param string|null $input        Input datetime string.
	 * @param bool        $expect_valid Whether to expect a valid result.
	 * @return void
	 */
	public function test_parse_datetime( ?string $input, bool $expect_valid ): void {
		$result = Scheduled_Redirects_Database::parse_datetime( $input );

		if ( $expect_valid ) {
			$this->assertInstanceOf(
				DateTime::class,
				$result,
				"Expected valid DateTime for input: {$input}"
			);
		} else {
			$this->assertNull(
				$result,
				"Expected null for invalid input: " . var_export( $input, true )
			);
		}
	}

	/**
	 * Data provider for parse_to_timestamp tests.
	 *
	 * @return array<string, array{input: string|null, expect_valid: bool}> Test cases.
	 */
	public static function timestamp_parsing_provider(): array {
		return [
			'valid datetime'  => [
				'input'        => '2024-01-15 14:30:00',
				'expect_valid' => true,
			],
			'valid date only' => [
				'input'        => '2024-06-01',
				'expect_valid' => true,
			],
			'empty string'    => [
				'input'        => '',
				'expect_valid' => false,
			],
			'null value'      => [
				'input'        => null,
				'expect_valid' => false,
			],
		];
	}

	/**
	 * Test parse_to_timestamp with various inputs.
	 *
	 * @dataProvider timestamp_parsing_provider
	 *
	 * @param string|null $input        Input datetime string.
	 * @param bool        $expect_valid Whether to expect a valid result.
	 * @return void
	 */
	public function test_parse_to_timestamp( ?string $input, bool $expect_valid ): void {
		$result = Scheduled_Redirects_Database::parse_to_timestamp( $input );

		if ( $expect_valid ) {
			$this->assertIsInt( $result, "Expected integer timestamp for input: {$input}" );
			$this->assertGreaterThan( 0, $result, 'Timestamp should be positive' );
		} else {
			$this->assertNull(
				$result,
				"Expected null for invalid input: " . var_export( $input, true )
			);
		}
	}

	/**
	 * Data provider for save_schedule tests.
	 *
	 * @return array<string, array{start: string|null, end: string|null, expect_success: bool, redirect_id: int}> Test cases.
	 */
	public static function save_schedule_provider(): array {
		return [
			'both dates set'       => [
				'start'          => '2024-01-15 10:00:00',
				'end'            => '2024-01-20 18:00:00',
				'expect_success' => true,
				'redirect_id'    => 123,
			],
			'start date only'      => [
				'start'          => '2024-01-15 10:00:00',
				'end'            => null,
				'expect_success' => true,
				'redirect_id'    => 124,
			],
			'end date only'        => [
				'start'          => null,
				'end'            => '2024-01-20 18:00:00',
				'expect_success' => true,
				'redirect_id'    => 125,
			],
			'both null - deletes'  => [
				'start'          => null,
				'end'            => null,
				'expect_success' => true,
				'redirect_id'    => 126,
			],
			'invalid redirect id'  => [
				'start'          => '2024-01-15 10:00:00',
				'end'            => null,
				'expect_success' => false,
				'redirect_id'    => 0,
			],
			'negative redirect id' => [
				'start'          => '2024-01-15 10:00:00',
				'end'            => null,
				'expect_success' => false,
				'redirect_id'    => -1,
			],
		];
	}

	/**
	 * Test save_schedule with various inputs.
	 *
	 * @dataProvider save_schedule_provider
	 *
	 * @param string|null $start          Scheduled start datetime.
	 * @param string|null $end            Scheduled end datetime.
	 * @param bool        $expect_success Whether to expect success.
	 * @param int         $redirect_id    Redirect ID to use.
	 * @return void
	 */
	public function test_save_schedule( ?string $start, ?string $end, bool $expect_success, int $redirect_id ): void {
		$result = Scheduled_Redirects_Database::save_schedule( $redirect_id, $start, $end );

		if ( $redirect_id <= 0 ) {
			$this->assertFalse( $result, 'Should return false for invalid redirect ID' );
		} elseif ( $expect_success ) {
			$this->assertNotFalse( $result, 'Should return truthy value on success' );
		}
	}

	/**
	 * Test that saving a schedule with new dates updates existing record.
	 *
	 * @return void
	 */
	public function test_save_schedule_updates_existing(): void {
		$redirect_id = 200;

		// Save initial schedule.
		$first_result = Scheduled_Redirects_Database::save_schedule(
			$redirect_id,
			'2024-01-15 10:00:00',
			'2024-01-20 18:00:00'
		);
		$this->assertNotFalse( $first_result, 'First save should succeed' );

		// Update the schedule.
		$second_result = Scheduled_Redirects_Database::save_schedule(
			$redirect_id,
			'2024-02-01 09:00:00',
			'2024-02-15 17:00:00'
		);
		$this->assertTrue( $second_result, 'Update should succeed' );

		// Verify only one record exists.
		global $wpdb;
		$table_name = Scheduled_Redirects_Database::get_table_name();
		$count      = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$table_name} WHERE redirect_id = %d", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$redirect_id
			)
		);

		$this->assertEquals( 1, $count, 'Should have exactly one record after update' );
	}

	/**
	 * Test delete_schedule removes the record.
	 *
	 * @return void
	 */
	public function test_delete_schedule(): void {
		$redirect_id = 300;

		// Save a schedule first.
		Scheduled_Redirects_Database::save_schedule(
			$redirect_id,
			'2024-01-15 10:00:00',
			null
		);

		// Delete it.
		$result = Scheduled_Redirects_Database::delete_schedule( $redirect_id );
		$this->assertTrue( $result, 'Delete should return true' );

		// Verify it's gone.
		global $wpdb;
		$table_name = Scheduled_Redirects_Database::get_table_name();
		$count      = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$table_name} WHERE redirect_id = %d", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$redirect_id
			)
		);

		$this->assertEquals( 0, $count, 'Record should be deleted' );
	}

	/**
	 * Test delete_schedule with invalid ID returns false.
	 *
	 * @return void
	 */
	public function test_delete_schedule_invalid_id(): void {
		$result = Scheduled_Redirects_Database::delete_schedule( 0 );
		$this->assertFalse( $result, 'Should return false for ID 0' );

		$result = Scheduled_Redirects_Database::delete_schedule( -5 );
		$this->assertFalse( $result, 'Should return false for negative ID' );
	}

	/**
	 * Test get_all_scheduled respects limit parameter.
	 *
	 * @return void
	 */
	public function test_get_all_scheduled_with_limit(): void {
		// Save 5 schedules.
		for ( $i = 1; $i <= 5; $i++ ) {
			Scheduled_Redirects_Database::save_schedule( 500 + $i, '2024-01-' . str_pad( (string) $i, 2, '0', STR_PAD_LEFT ) . ' 10:00:00', null );
		}

		$results = Scheduled_Redirects_Database::get_all_scheduled( 3 );

		$this->assertCount( 3, $results, 'Should respect limit parameter' );
	}

	/**
	 * Test get_all_scheduled respects offset parameter.
	 *
	 * @return void
	 */
	public function test_get_all_scheduled_with_offset(): void {
		// Save 5 schedules.
		for ( $i = 1; $i <= 5; $i++ ) {
			Scheduled_Redirects_Database::save_schedule( 600 + $i, '2024-01-' . str_pad( (string) $i, 2, '0', STR_PAD_LEFT ) . ' 10:00:00', null );
		}

		$results = Scheduled_Redirects_Database::get_all_scheduled( 100, 3 );

		$this->assertCount( 2, $results, 'Should return remaining records after offset' );
	}

	/**
	 * Test that saving with both null dates deletes the schedule.
	 *
	 * @return void
	 */
	public function test_save_both_null_deletes_schedule(): void {
		$redirect_id = 700;

		// Save a schedule first.
		Scheduled_Redirects_Database::save_schedule( $redirect_id, '2024-01-15 10:00:00', '2024-01-20 18:00:00' );

		// Verify it exists.
		$schedules = Scheduled_Redirects_Database::get_all_scheduled();
		$this->assertCount( 1, $schedules );

		// Save with both null - should delete.
		Scheduled_Redirects_Database::save_schedule( $redirect_id, null, null );

		// Verify it's deleted.
		$schedules = Scheduled_Redirects_Database::get_all_scheduled();
		$this->assertCount( 0, $schedules, 'Schedule should be deleted when both dates are null' );
	}
}
