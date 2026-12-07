<?php
/**
 * Verify staff calendar permissions and student meeting-link notifications.
 *
 * Run standalone: php advit-education-management/tests/test-staff-calendar-authorization.php
 *
 * @package Advit_EMS
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/../../' );
}

class Advit_Test_Staff_Calendar_User {
	public array $roles = array();
}

class Advit_Test_Staff_Calendar_Die extends RuntimeException {
	public int $response;

	public function __construct( int $response ) {
		$this->response = $response;
	}
}

class Advit_Test_Staff_Calendar_Nonce extends RuntimeException {}

class Advit_Test_Staff_Calendar_WPDB {
	public string $prefix = 'wp_';
	public string $last_error = '';
	public array $notifications = array();

	public function prepare( string $query, ...$args ): string {
		return $query;
	}

	public function get_col( string $query ): array {
		return array( 13 );
	}

	public function insert( string $table, array $data, array $format = array() ): int {
		$this->notifications[] = array( 'table' => $table, 'data' => $data );
		return 1;
	}
}

class WP_User {
	public int $ID;
	public string $user_email;
	public array $roles;

	public function __construct( int $id, string $email, array $roles ) {
		$this->ID = $id;
		$this->user_email = $email;
		$this->roles = $roles;
	}
}

$GLOBALS['advit_test_staff_calendar_user'] = new Advit_Test_Staff_Calendar_User();
$GLOBALS['advit_test_staff_calendar_mail_users'] = array(
	11 => new WP_User( 11, 'teacher@example.test', array( 'advit_teacher' ) ),
	12 => new WP_User( 12, 'reception@example.test', array( 'advit_receptionist' ) ),
	13 => new WP_User( 13, 'student@example.test', array( 'advit_student' ) ),
);
$GLOBALS['advit_test_staff_calendar_sent_mail'] = array();
$GLOBALS['wpdb'] = new Advit_Test_Staff_Calendar_WPDB();

function wp_get_current_user(): Advit_Test_Staff_Calendar_User {
	return $GLOBALS['advit_test_staff_calendar_user'];
}

function esc_html__( string $text, string $domain = 'default' ): string {
	return $text;
}

function __( string $text, string $domain = 'default' ): string {
	return $text;
}

function wp_die( string $message, string $title = '', array $args = array() ): void {
	throw new Advit_Test_Staff_Calendar_Die( (int) ( $args['response'] ?? 500 ) );
}

function check_admin_referer( string $action, string $query_arg = '_wpnonce' ): void {
	throw new Advit_Test_Staff_Calendar_Nonce();
}

function get_userdata( int $user_id ): WP_User|false {
	return $GLOBALS['advit_test_staff_calendar_mail_users'][ $user_id ] ?? false;
}

function is_email( string $email ): string|false {
	return filter_var( $email, FILTER_VALIDATE_EMAIL );
}

function wp_mail( string $to, string $subject, string $message ): bool {
	$GLOBALS['advit_test_staff_calendar_sent_mail'][] = $to;
	return true;
}

function current_time( string $type ): string {
	return '2026-12-07 12:00:00';
}

function wp_html_excerpt( string $text, int $length, string $more ): string {
	return substr( $text, 0, $length );
}

function absint( $value ): int {
	return abs( (int) $value );
}

function add_action( string $hook, callable|array $callback ): void {}

require_once __DIR__ . '/../includes/class-advit-learning.php';

$failures = array();

foreach ( array( 'advit_admin', 'advit_finance_admin', 'advit_staff_admin', 'advit_teacher', 'advit_receptionist' ) as $role ) {
	$GLOBALS['advit_test_staff_calendar_user']->roles = array( $role );
	try {
		Advit_Learning::handle_add_staff_event();
		$failures[] = $role . ' unexpectedly reached staff calendar event creation';
	} catch ( Advit_Test_Staff_Calendar_Die $error ) {
		if ( 403 !== $error->response ) {
			$failures[] = $role . ' was not rejected with HTTP 403';
		}
	} catch ( Throwable $error ) {
		$failures[] = $role . ' reached calendar processing before authorization';
	}
}

foreach ( array( 'advit_super_admin', 'administrator' ) as $role ) {
	$GLOBALS['advit_test_staff_calendar_user']->roles = array( $role );
	try {
		Advit_Learning::handle_add_staff_event();
		$failures[] = $role . ' did not proceed to nonce validation';
	} catch ( Advit_Test_Staff_Calendar_Nonce $expected ) {
	} catch ( Throwable $error ) {
		$failures[] = $role . ' was rejected before nonce validation';
	}
}

$notify = new ReflectionMethod( Advit_Learning::class, 'notify_staff_event_users' );
$notify->setAccessible( true );
$mail_failures = $notify->invoke( null, array( 11, 12 ), 'Meeting update', 'Meeting details' );
if ( 0 !== $mail_failures || array( 'teacher@example.test', 'reception@example.test' ) !== $GLOBALS['advit_test_staff_calendar_sent_mail'] ) {
	$failures[] = 'selected staff did not each receive a calendar notification email';
}

$mail_failures = $notify->invoke( null, array( 11, 13 ), 'Meeting update', 'Meeting details' );
if ( 1 !== $mail_failures || array( 'teacher@example.test', 'reception@example.test', 'teacher@example.test' ) !== $GLOBALS['advit_test_staff_calendar_sent_mail'] ) {
	$failures[] = 'non-staff accounts were not excluded from calendar notification email';
}

if ( ! Advit_Learning::notify_batch_meeting_link( 'PTE Evening', 'New class meeting link', 'The meeting link for your class was updated.' ) ) {
	$failures[] = 'students in a batch should be notified about a new meeting link';
}
$meeting_notification = $GLOBALS['wpdb']->notifications[0] ?? array();
if (
	'wp_advit_notifications' !== ( $meeting_notification['table'] ?? '' )
	|| 13 !== ( $meeting_notification['data']['user_id'] ?? 0 )
	|| 'meeting_link' !== ( $meeting_notification['data']['type'] ?? '' )
	|| 'student-dashboard/#advit-dashboard-learning' !== ( $meeting_notification['data']['link'] ?? '' )
) {
	$failures[] = 'meeting-link notifications should go to the student dashboard learning calendar';
}

$notify_staff_dashboard = new ReflectionMethod( Advit_Learning::class, 'notify_staff_calendar_dashboard' );
$notify_staff_dashboard->setAccessible( true );
$notify_staff_dashboard->invoke( null, array( 11 ), 'Team meeting', 'Monday at 10:00 AM', 'meeting', 'https://meet.example.test/room' );
$staff_meeting_notification = $GLOBALS['wpdb']->notifications[1] ?? array();
if (
	'wp_advit_notifications' !== ( $staff_meeting_notification['table'] ?? '' )
	|| 11 !== ( $staff_meeting_notification['data']['user_id'] ?? 0 )
	|| 'staff_calendar' !== ( $staff_meeting_notification['data']['type'] ?? '' )
	|| 'role-dashboard/#advit-staff-calendar' !== ( $staff_meeting_notification['data']['link'] ?? '' )
) {
	$failures[] = 'staff meeting-link notifications should go to assigned staff calendars';
}

if ( $failures ) {
	fwrite( STDERR, 'Failed: ' . implode( '; ', $failures ) . PHP_EOL );
	exit( 1 );
}

echo "[PASS] Staff calendar permissions and student meeting-link dashboard notifications.\n";
