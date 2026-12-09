<?php
/**
 * Verify access boundaries for reception inquiries and staff attendance.
 *
 * Run standalone: php advit-education-management/tests/test-dashboard-management-authorization.php
 *
 * @package Advit_EMS
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/../../' );
}

class Advit_Test_Dashboard_User {
	public array $roles = array();
}

class Advit_Test_Dashboard_Die extends RuntimeException {
	public int $response;

	public function __construct( int $response ) {
		$this->response = $response;
	}
}

class Advit_Test_Dashboard_Nonce extends RuntimeException {}

$GLOBALS['advit_test_dashboard_user'] = new Advit_Test_Dashboard_User();

function wp_get_current_user(): Advit_Test_Dashboard_User {
	return $GLOBALS['advit_test_dashboard_user'];
}

function is_user_logged_in(): bool {
	return true;
}

function esc_html__( string $text, string $domain = 'default' ): string {
	return $text;
}

function wp_die( string $message, string $title = '', array $args = array() ): void {
	throw new Advit_Test_Dashboard_Die( (int) ( $args['response'] ?? 500 ) );
}

function check_admin_referer( string $action, string $query_arg = '_wpnonce' ): void {
	throw new Advit_Test_Dashboard_Nonce();
}

function add_action( string $hook, callable|array $callback ): void {}

require_once __DIR__ . '/../includes/class-advit-reception-inquiries.php';
require_once __DIR__ . '/../includes/class-advit-staff-attendance.php';

$failures = array();

foreach ( array( 'advit_receptionist', 'advit_super_admin', 'administrator' ) as $role ) {
	$GLOBALS['advit_test_dashboard_user']->roles = array( $role );
	try {
		Advit_Reception_Inquiries::handle_save();
		$failures[] = $role . ' did not proceed to inquiry nonce validation';
	} catch ( Advit_Test_Dashboard_Nonce $expected ) {
	} catch ( Throwable $error ) {
		$failures[] = $role . ' was rejected from inquiry management';
	}
}

$GLOBALS['advit_test_dashboard_user']->roles = array( 'advit_admin' );
try {
	Advit_Reception_Inquiries::handle_save();
	$failures[] = 'company admin unexpectedly received reception inquiry write access';
} catch ( Advit_Test_Dashboard_Die $error ) {
	if ( 403 !== $error->response ) {
		$failures[] = 'company admin inquiry write was not rejected with HTTP 403';
	}
}

$GLOBALS['advit_test_dashboard_user']->roles = array( 'advit_super_admin' );
try {
	Advit_Reception_Inquiries::handle_restore();
	$failures[] = 'Super Admin did not reach inquiry restore nonce validation';
} catch ( Advit_Test_Dashboard_Nonce $expected ) {
} catch ( Throwable $error ) {
	$failures[] = 'Super Admin was unexpectedly rejected from inquiry restore';
}

$GLOBALS['advit_test_dashboard_user']->roles = array( 'advit_receptionist' );
try {
	Advit_Reception_Inquiries::handle_restore();
	$failures[] = 'Reception unexpectedly received inquiry restore access';
} catch ( Advit_Test_Dashboard_Die $error ) {
	if ( 403 !== $error->response ) {
		$failures[] = 'Reception inquiry restore was not rejected with HTTP 403';
	}
}

foreach ( array( 'advit_receptionist', 'advit_super_admin', 'administrator' ) as $role ) {
	$GLOBALS['advit_test_dashboard_user']->roles = array( $role );
	try {
		Advit_Reception_Inquiries::handle_export_followups();
		$failures[] = $role . ' did not reach follow-up export nonce validation';
	} catch ( Advit_Test_Dashboard_Nonce $expected ) {
	} catch ( Throwable $error ) {
		$failures[] = $role . ' was unexpectedly rejected from follow-up export';
	}
}

foreach ( array( 'advit_admin', 'advit_teacher' ) as $role ) {
	$GLOBALS['advit_test_dashboard_user']->roles = array( $role );
	try {
		Advit_Reception_Inquiries::handle_export_followups();
		$failures[] = $role . ' unexpectedly received follow-up export access';
	} catch ( Advit_Test_Dashboard_Die $error ) {
		if ( 403 !== $error->response ) {
			$failures[] = $role . ' follow-up export was not rejected with HTTP 403';
		}
	}
}

$GLOBALS['advit_test_dashboard_user']->roles = array( 'advit_receptionist' );
try {
	Advit_Staff_Attendance::handle_save();
	$failures[] = 'Reception did not reach attendance nonce validation';
} catch ( Advit_Test_Dashboard_Nonce $expected ) {
} catch ( Throwable $error ) {
	$failures[] = 'Reception was unexpectedly rejected from attendance entry';
}

foreach ( array( 'advit_receptionist', 'advit_super_admin', 'administrator' ) as $role ) {
	$GLOBALS['advit_test_dashboard_user']->roles = array( $role );
	try {
		Advit_Staff_Attendance::handle_export_month();
		$failures[] = $role . ' did not reach monthly attendance export nonce validation';
	} catch ( Advit_Test_Dashboard_Nonce $expected ) {
	} catch ( Throwable $error ) {
		$failures[] = $role . ' was unexpectedly rejected from monthly attendance export';
	}
}

foreach ( array( 'advit_admin', 'advit_teacher' ) as $role ) {
	$GLOBALS['advit_test_dashboard_user']->roles = array( $role );
	try {
		Advit_Staff_Attendance::handle_export_month();
		$failures[] = $role . ' unexpectedly received monthly attendance export access';
	} catch ( Advit_Test_Dashboard_Die $error ) {
		if ( 403 !== $error->response ) {
			$failures[] = $role . ' monthly attendance export was not rejected with HTTP 403';
		}
	}
}

foreach ( array( 'advit_admin', 'advit_staff_admin', 'advit_teacher' ) as $role ) {
	$GLOBALS['advit_test_dashboard_user']->roles = array( $role );
	try {
		Advit_Staff_Attendance::handle_save();
		$failures[] = $role . ' unexpectedly received attendance write access';
	} catch ( Advit_Test_Dashboard_Die $error ) {
		if ( 403 !== $error->response ) {
			$failures[] = $role . ' attendance write was not rejected with HTTP 403';
		}
	}
}

foreach ( array( 'advit_super_admin', 'administrator' ) as $role ) {
	$GLOBALS['advit_test_dashboard_user']->roles = array( $role );
	try {
		Advit_Staff_Attendance::handle_save();
		$failures[] = $role . ' did not proceed to attendance nonce validation';
	} catch ( Advit_Test_Dashboard_Nonce $expected ) {
	} catch ( Throwable $error ) {
		$failures[] = $role . ' was rejected from attendance administration';
	}
}

if ( $failures ) {
	fwrite( STDERR, 'Failed: ' . implode( '; ', $failures ) . PHP_EOL );
	exit( 1 );
}

echo "[PASS] Reception, Super Admin, inquiry archive and attendance access boundaries are enforced.\n";
