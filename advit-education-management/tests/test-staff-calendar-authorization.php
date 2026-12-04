<?php
/**
 * Verify that only Super Admin can schedule staff calendar events.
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

function wp_get_current_user(): Advit_Test_Staff_Calendar_User {
	return $GLOBALS['advit_test_staff_calendar_user'];
}

function esc_html__( string $text, string $domain = 'default' ): string {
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

if ( $failures ) {
	fwrite( STDERR, 'Failed: ' . implode( '; ', $failures ) . PHP_EOL );
	exit( 1 );
}

echo "[PASS] Staff calendar creation is restricted to Super Admin roles.\n";
