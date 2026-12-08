<?php
/**
 * Focused tests for the Reception student attendance report query.
 *
 * Run standalone: php advit-education-management/tests/test-attendance-report.php
 *
 * @package Advit_EMS
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/../../' );
}

class Advit_Test_Attendance_Report_User {
	public array $roles;

	public function __construct( array $roles ) {
		$this->roles = $roles;
	}
}

class Advit_Test_Attendance_Report_Database {
	public string $prefix = 'wp_';
	public string $last_error = '';
	public string $last_query = '';
	public array $last_arguments = array();
	public int $count = 12;

	public function prepare( string $query, ...$arguments ): string {
		$this->last_query = $query;
		$this->last_arguments = isset( $arguments[0] ) && is_array( $arguments[0] ) ? $arguments[0] : $arguments;
		return $query;
	}

	public function esc_like( string $value ): string {
		return addcslashes( $value, '_%\\' );
	}

	public function get_results( string $query ): array {
		$this->last_query = $query;
		if ( false !== strpos( $query, 'FROM wp_advit_batches' ) ) {
			return array( (object) array( 'id' => 8, 'name' => 'Batch A' ) );
		}
		if ( false !== strpos( $query, 'SELECT a.*' ) ) {
			return array(
				(object) array(
					'attendance_date' => '2026-10-12',
					'student_name' => 'Jane Student',
					'student_code' => 'ADV-008',
					'batch_name' => 'Batch A',
					'status' => 'present',
					'note' => 'On time',
					'created_at' => '2026-10-12 09:00:00',
				),
			);
		}
		return array();
	}

	public function get_var( string $query ): string {
		$this->last_query = $query;
		return (string) $this->count;
	}
}

class Advit_Test_Attendance_Report_Die extends RuntimeException {
	public int $response;

	public function __construct( string $message, int $response ) {
		parent::__construct( $message );
		$this->response = $response;
	}
}

$GLOBALS['wpdb'] = new Advit_Test_Attendance_Report_Database();
$GLOBALS['advit_test_attendance_report_user'] = new Advit_Test_Attendance_Report_User( array( 'advit_teacher' ) );

function wp_parse_args( $args, array $defaults = array() ): array {
	return array_merge( $defaults, (array) $args );
}

function absint( $value ): int {
	return abs( (int) $value );
}

function sanitize_text_field( string $value ): string {
	return trim( $value );
}

function sanitize_key( string $value ): string {
	return strtolower( preg_replace( '/[^a-z0-9_\-]/', '', $value ) );
}

function wp_get_current_user(): Advit_Test_Attendance_Report_User {
	return $GLOBALS['advit_test_attendance_report_user'];
}

function current_user_can( string $capability ): bool {
	return false;
}

function esc_html__( string $text, string $domain = 'default' ): string {
	return $text;
}

function wp_die( string $message, string $title = '', array $args = array() ): void {
	throw new Advit_Test_Attendance_Report_Die( $message, (int) ( $args['response'] ?? 500 ) );
}

function __( string $text, string $domain = 'default' ): string {
	return $text;
}

function esc_html( string $text ): string {
	return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' );
}

function esc_attr( string $text ): string {
	return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' );
}

function esc_url( string $url ): string {
	return $url;
}

function esc_html_e( string $text, string $domain = 'default' ): void {
	echo esc_html( $text );
}

function esc_attr_e( string $text, string $domain = 'default' ): void {
	echo esc_attr( $text );
}

function selected( $selected, $current = true, bool $echo = true ): string {
	$result = (string) $selected === (string) $current ? ' selected="selected"' : '';
	if ( $echo ) {
		echo $result;
	}
	return $result;
}

function wp_unslash( string $value ): string {
	return stripslashes( $value );
}

function remove_query_arg( $keys, string $url ): string {
	$keys = (array) $keys;
	$parts = parse_url( $url );
	parse_str( (string) ( $parts['query'] ?? '' ), $query );
	foreach ( $keys as $key ) {
		unset( $query[ $key ] );
	}
	$base = ( $parts['scheme'] ?? 'https' ) . '://' . ( $parts['host'] ?? 'example.test' ) . ( $parts['path'] ?? '/' );
	return $query ? $base . '?' . http_build_query( $query ) : $base;
}

function add_query_arg( array $args, string $url ): string {
	return $url . '?' . http_build_query( $args );
}

function get_permalink(): string {
	return 'https://example.test/role-dashboard/';
}

function home_url( string $path = '/' ): string {
	return 'https://example.test' . $path;
}

function number_format_i18n( int $number ): string {
	return number_format( $number );
}

function wp_timezone(): DateTimeZone {
	return new DateTimeZone( 'Asia/Kathmandu' );
}

require_once __DIR__ . '/../includes/attendance/class-advit-attendance.php';

$failures = array();
$filters = array(
	'batch_id'       => 8,
	'student_search' => 'Jane_100%',
	'date_from'      => '2026-10-01',
	'date_to'        => '2026-10-31',
	'status'         => 'late',
	'per_page'       => 25,
	'page'           => 2,
);
Advit_Attendance::get_attendance( $filters );
$query = $GLOBALS['wpdb']->last_query;
$arguments = $GLOBALS['wpdb']->last_arguments;
if (
	false === strpos( $query, 'a.batch_id = %d' )
	|| false === strpos( $query, '(s.full_name LIKE %s OR s.student_code LIKE %s)' )
	|| false === strpos( $query, 'a.attendance_date >= %s' )
	|| false === strpos( $query, 'a.attendance_date <= %s' )
	|| false === strpos( $query, 'a.status = %s' )
	|| false === strpos( $arguments[1] ?? '', 'Jane\\_100\\%' )
	|| (int) end( $arguments ) !== 25
) {
	$failures[] = 'attendance list query should apply batch, escaped student, date, status, and pagination filters';
}

if ( 12 !== Advit_Attendance::count_attendance( $filters ) ) {
	$failures[] = 'attendance report count should use the same filters as the records list';
}
$query = $GLOBALS['wpdb']->last_query;
$arguments = $GLOBALS['wpdb']->last_arguments;
if (
	false === strpos( $query, 'SELECT COUNT(*)' )
	|| false === strpos( $query, 's.student_code LIKE %s' )
	|| count( $arguments ) !== 6
	|| false !== strpos( $query, 'LIMIT %d' )
) {
	$failures[] = 'attendance count query should include shared filter clauses without pagination';
}

try {
	Advit_Attendance::render_reception_report();
	$failures[] = 'Teacher-only accounts must not access the Reception attendance report';
} catch ( Advit_Test_Attendance_Report_Die $error ) {
	if ( 403 !== $error->response ) {
		$failures[] = 'unauthorized report access should return HTTP 403';
	}
}

$GLOBALS['advit_test_attendance_report_user']->roles = array( 'advit_receptionist' );
$GLOBALS['wpdb']->count = 30;
$_GET = array(
	'attendance_batch' => '8',
	'attendance_student' => 'Jane',
	'attendance_from' => '2026-10-01',
	'attendance_to' => '2026-10-31',
	'attendance_status' => 'present',
	'attendance_page' => '1',
);
ob_start();
Advit_Attendance::render_reception_report();
$report = (string) ob_get_clean();
if (
	false === strpos( $report, 'Jane Student' )
	|| false === strpos( $report, 'Batch A' )
	|| false === strpos( $report, 'On time' )
	|| false === strpos( $report, 'attendance_page=2' )
	|| false === strpos( $report, 'Student class attendance' )
) {
	$failures[] = 'Reception report should render filtered attendance records and pagination';
}
if (
	false === strpos( $GLOBALS['wpdb']->last_query, 's.student_code LIKE %s' )
	|| false === strpos( $GLOBALS['wpdb']->last_query, 'a.status = %s' )
) {
	$failures[] = 'Reception filters should be applied to the report query';
}

if ( $failures ) {
	fwrite( STDERR, 'Failed: ' . implode( '; ', $failures ) . PHP_EOL );
	exit( 1 );
}

echo "Reception attendance report query and access checks passed." . PHP_EOL;
