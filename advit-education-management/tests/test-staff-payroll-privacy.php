<?php
/**
 * Verify payroll handlers and dashboard rendering are restricted to Super Admin.
 *
 * Run standalone: php advit-education-management/tests/test-staff-payroll-privacy.php
 *
 * @package Advit_EMS
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/../../' );
}

class Advit_Test_User {
	public array $roles = array();
}

class Advit_Test_Die extends RuntimeException {
	public int $response;

	public function __construct( int $response ) {
		$this->response = $response;
	}
}

class Advit_Test_NonceReached extends RuntimeException {}

$GLOBALS['advit_test_user'] = new Advit_Test_User();

function wp_get_current_user(): Advit_Test_User {
	return $GLOBALS['advit_test_user'];
}

function is_user_logged_in(): bool {
	return true;
}

function esc_html__( string $text, string $domain = 'default' ): string {
	return $text;
}

function wp_die( string $message, string $title = '', array $args = array() ): void {
	throw new Advit_Test_Die( (int) ( $args['response'] ?? 500 ) );
}

function check_admin_referer( string $action, string $query_arg = '_wpnonce' ): void {
	throw new Advit_Test_NonceReached();
}

function add_action( string $hook, callable|array $callback ): void {}

require_once __DIR__ . '/../includes/class-advit-staff-payroll.php';

$failures = array();

foreach ( array( 'advit_receptionist', 'advit_finance_admin', 'advit_staff_admin', 'advit_admin', 'advit_teacher' ) as $role ) {
	$GLOBALS['advit_test_user']->roles = array( $role );
	try {
		Advit_Staff_Payroll::handle_save_salary();
		$failures[] = $role . ' was allowed to reach salary processing';
	} catch ( Advit_Test_Die $error ) {
		if ( 403 !== $error->response ) {
			$failures[] = $role . ' was not rejected with HTTP 403';
		}
	} catch ( Throwable $error ) {
		$failures[] = $role . ' reached payroll logic before authorization';
	}

	ob_start();
	Advit_Staff_Payroll::render_panel();
	$output = (string) ob_get_clean();
	if ( '' !== $output ) {
		$failures[] = $role . ' received payroll dashboard output';
	}
}

foreach ( array( 'advit_super_admin', 'administrator' ) as $role ) {
	$GLOBALS['advit_test_user']->roles = array( $role );
	try {
		Advit_Staff_Payroll::handle_save_salary();
		$failures[] = $role . ' did not proceed to nonce validation';
	} catch ( Advit_Test_NonceReached $expected ) {
	} catch ( Throwable $error ) {
		$failures[] = $role . ' was rejected before nonce validation';
	}
}

if ( $failures ) {
	fwrite( STDERR, 'Failed: ' . implode( '; ', $failures ) . PHP_EOL );
	exit( 1 );
}

echo "[PASS] Payroll data and handlers are restricted to Super Admin roles.\n";
