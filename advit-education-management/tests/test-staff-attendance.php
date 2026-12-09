<?php
/**
 * Focused tests for staff attendance creation and correction permissions.
 *
 * Run standalone: php advit-education-management/tests/test-staff-attendance.php
 *
 * @package Advit_EMS
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/../../' );
}

class WP_User {
	public int $ID;
	public array $roles;

	public function __construct( int $id, array $roles ) {
		$this->ID = $id;
		$this->roles = $roles;
	}
}

class Advit_Test_Attendance_Database {
	public string $prefix = 'wp_';
	public string $last_error = '';
	public ?int $existing_id = null;
	public array $queries = array();

	public function prepare( string $query, ...$args ): string {
		return $query;
	}

	public function get_var( string $query ): ?int {
		return $this->existing_id;
	}

	public function query( string $query ): int {
		$this->queries[] = $query;
		return 1;
	}
}

class Advit_Test_Attendance_Die extends RuntimeException {
	public int $response;

	public function __construct( string $message, int $response ) {
		parent::__construct( $message );
		$this->response = $response;
	}
}

class Advit_Test_Attendance_Redirect extends RuntimeException {}

$GLOBALS['wpdb'] = new Advit_Test_Attendance_Database();
$GLOBALS['advit_test_attendance_user'] = new WP_User( 900, array( 'advit_receptionist' ) );
$GLOBALS['advit_test_attendance_staff'] = new WP_User( 101, array( 'advit_teacher' ) );
$GLOBALS['advit_test_attendance_audits'] = array();

function wp_get_current_user(): WP_User {
	return $GLOBALS['advit_test_attendance_user'];
}

function is_user_logged_in(): bool {
	return true;
}

function get_userdata( int $user_id ) {
	return 101 === $user_id ? $GLOBALS['advit_test_attendance_staff'] : false;
}

function absint( $value ): int {
	return abs( (int) $value );
}

function wp_unslash( string $value ): string {
	return $value;
}

function sanitize_text_field( string $value ): string {
	return trim( $value );
}

function sanitize_textarea_field( string $value ): string {
	return trim( $value );
}

function sanitize_key( string $value ): string {
	return strtolower( preg_replace( '/[^a-z0-9_\-]/', '', $value ) );
}

function mb_substr( string $value, int $start, ?int $length = null ): string {
	return null === $length ? substr( $value, $start ) : substr( $value, $start, $length );
}

function wp_timezone(): DateTimeZone {
	return new DateTimeZone( 'Asia/Kathmandu' );
}

function check_admin_referer( string $action ): void {}

function esc_html__( string $text, string $domain = 'default' ): string {
	return $text;
}

function wp_die( string $message, string $title = '', array $args = array() ): void {
	throw new Advit_Test_Attendance_Die( $message, (int) ( $args['response'] ?? 500 ) );
}

function current_time( string $type ): string {
	return '2026-12-06 09:00:00';
}

function get_current_user_id(): int {
	return 900;
}

function advit_audit( string $event, string $area, int $record_id, array $details = array() ): void {
	$GLOBALS['advit_test_attendance_audits'][] = array( $event, $record_id, $details );
}

function wp_get_referer(): string {
	return 'https://example.test/role-dashboard/';
}

function home_url( string $path = '/' ): string {
	return 'https://example.test' . $path;
}

function add_query_arg( array $args, string $url ): string {
	return $url . '?' . http_build_query( $args );
}

function wp_safe_redirect( string $url ): void {
	throw new Advit_Test_Attendance_Redirect( $url );
}

require_once __DIR__ . '/../includes/class-advit-staff-attendance.php';

$failures = array();
$month_range = new ReflectionMethod( 'Advit_Staff_Attendance', 'get_month_range' );
$month_range->setAccessible( true );
if ( array( '2024-02-01', '2024-02-29' ) !== $month_range->invoke( null, '2024-02' ) ) {
	$failures[] = 'Monthly report date range should include every day of leap February';
}
if ( array( '2026-04-01', '2026-04-30' ) !== $month_range->invoke( null, '2026-04' ) ) {
	$failures[] = "Monthly report date range should end on the selected month's final day";
}
if ( null !== $month_range->invoke( null, '2026-13' ) || null !== $month_range->invoke( null, '2026-2' ) ) {
	$failures[] = 'Monthly report should reject malformed month values';
}
$csv_safe_value = new ReflectionMethod( 'Advit_Staff_Attendance', 'csv_safe_value' );
$csv_safe_value->setAccessible( true );
if ( "'=SUM(A1:A2)" !== $csv_safe_value->invoke( null, '=SUM(A1:A2)' ) || 'Present' !== $csv_safe_value->invoke( null, 'Present' ) ) {
	$failures[] = 'Monthly CSV should neutralize spreadsheet formulas without changing ordinary values';
}

$_POST = array(
	'staff_user_id' => '101',
	'attendance_date' => '2026-12-06',
	'status' => 'present',
	'check_in' => '09:00',
	'check_out' => '',
	'note' => '',
);

$GLOBALS['wpdb']->existing_id = 55;
try {
	Advit_Staff_Attendance::handle_save();
	$failures[] = 'Reception unexpectedly overwrote an existing attendance record';
} catch ( Advit_Test_Attendance_Die $error ) {
	if ( 403 !== $error->response || false === strpos( $error->getMessage(), 'already saved' ) ) {
		$failures[] = 'Reception duplicate attendance should be rejected with a clear 403 response';
	}
}
if ( ! empty( $GLOBALS['wpdb']->queries ) ) {
	$failures[] = 'Reception duplicate attendance should not run an update query';
}

$GLOBALS['wpdb']->existing_id = null;
try {
	Advit_Staff_Attendance::handle_save();
	$failures[] = 'New Reception attendance should redirect after saving';
} catch ( Advit_Test_Attendance_Redirect $redirect ) {
	if ( false !== strpos( end( $GLOBALS['wpdb']->queries ), 'ON DUPLICATE KEY UPDATE' ) ) {
		$failures[] = 'Reception attendance inserts must not include an update clause';
	}
	if ( false === strpos( $redirect->getMessage(), 'advit_attendance_from=2026-12-06' ) || false === strpos( $redirect->getMessage(), '#advit-dashboard-attendance' ) ) {
		$failures[] = 'A saved attendance entry should return to its date with a visible status message';
	}
}

$GLOBALS['advit_test_attendance_user']->roles = array( 'advit_super_admin' );
$GLOBALS['wpdb']->existing_id = 55;
try {
	Advit_Staff_Attendance::handle_save();
	$failures[] = 'Super Admin attendance correction should redirect after updating';
} catch ( Advit_Test_Attendance_Redirect $redirect ) {
	if ( false === strpos( end( $GLOBALS['wpdb']->queries ), 'ON DUPLICATE KEY UPDATE' ) ) {
		$failures[] = 'Super Admin corrections should use the authorized update query';
	}
}

if ( $failures ) {
	fwrite( STDERR, 'Failed: ' . implode( '; ', $failures ) . PHP_EOL );
	exit( 1 );
}

echo "Staff attendance save and correction checks passed." . PHP_EOL;
