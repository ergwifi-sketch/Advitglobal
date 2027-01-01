<?php
/**
 * Focused tests for quick payment recording and billing updates on Student Accounts.
 *
 * Run standalone: php advit-education-management/tests/test-student-quick-payment.php
 *
 * @package Advit_EMS
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/../../' );
}

class WP_Error {
	private string $message;
	public function __construct( string $code = '', string $message = '' ) { $this->message = $message; }
	public function get_error_message(): string { return $this->message; }
}
class Advit_Test_Redirect extends RuntimeException {}
class Advit_Test_Die extends RuntimeException {
	public int $status;
	public function __construct( string $msg, int $status = 400 ) { parent::__construct( $msg ); $this->status = $status; }
}

class Advit_Payments {
	public const METHODS = array( 'cash' => 'Cash', 'bank_transfer' => 'Bank Transfer', 'qr_payment' => 'QR Payment' );
	public static array $calls = array();
	public static function add_payment( int $student_id, float $amount, string $method, string $note = '', string $date = '' ): int|WP_Error {
		if ( ! isset( self::METHODS[ $method ] ) ) {
			return new WP_Error( 'invalid_method', 'Invalid payment method.' );
		}
		self::$calls[] = compact( 'student_id', 'amount', 'method', 'note' );
		$GLOBALS['wpdb']->student->total_paid += $amount;
		return 701;
	}
}

class Advit_Test_WPDB {
	public string $prefix = 'wp_';
	public string $last_error = '';
	public object $student;
	public array $notifications = array();
	public function __construct() {
		$this->student = (object) array( 'id' => 11, 'user_id' => 42, 'total_fee' => 15000.0, 'total_paid' => 0.0, 'billing_mode' => 'paid' );
	}
	public function prepare( string $query, ...$args ): string { return vsprintf( str_replace( array( '%d', '%s', '%f' ), array( '%d', "'%s'", '%f' ), $query ), $args ); }
	public function get_row( string $query ) { return str_contains( $query, 'id = 11' ) && str_contains( $query, 'user_id = 42' ) ? $this->student : null; }
	public function insert( string $table, array $data, array $format = array() ): int { $this->notifications[] = $data; return 1; }
	public function update( string $table, array $data, array $where, array $f = array(), array $wf = array() ): int {
		foreach ( $data as $k => $v ) {
			$this->student->{$k} = $v;
		}
		return 1;
	}
}

$GLOBALS['wpdb'] = new Advit_Test_WPDB();
$GLOBALS['advit_test_audits'] = array();

function __( string $t, string $d = '' ): string { return $t; }
function esc_html__( string $t, string $d = '' ): string { return $t; }
function esc_html( string $t ): string { return htmlspecialchars( $t, ENT_QUOTES, 'UTF-8' ); }
function sanitize_key( string $v ): string { return strtolower( preg_replace( '/[^a-zA-Z0-9_-]/', '', $v ) ); }
function sanitize_text_field( string $v ): string { return trim( strip_tags( $v ) ); }
function absint( $v ): int { return abs( (int) $v ); }
function wp_unslash( $v ) { return $v; }
function is_wp_error( $v ): bool { return $v instanceof WP_Error; }
function current_user_can( string $cap ): bool { return true; }
function advit_user_can( string $mod, string $act ): bool { return true; }
function check_admin_referer( string $action ): bool { return true; }
function current_time( string $type ): string { return '2026-12-31 15:35:00'; }
function admin_url( string $path = '' ): string { return 'https://example.test/wp-admin/' . ltrim( $path, '/' ); }
function add_query_arg( $k, $v = '', string $u = '' ): string {
	if ( is_array( $k ) ) {
		$u = (string) $v;
		foreach ( $k as $ak => $av ) $u = add_query_arg( (string) $ak, (string) $av, $u );
		return $u;
	}
	return $u . ( str_contains( $u, '?' ) ? '&' : '?' ) . rawurlencode( (string) $k ) . '=' . rawurlencode( (string) $v );
}
function wp_safe_redirect( string $url ): void { throw new Advit_Test_Redirect( $url ); }
function wp_die( string $msg = '', string $t = '', array $a = array() ): void { throw new Advit_Test_Die( $msg, (int) ( $a['response'] ?? 500 ) ); }
function advit_audit( string $a, string $m, int $id = 0, array $d = array() ): void { $GLOBALS['advit_test_audits'][] = compact( 'a', 'm', 'id', 'd' ); }

require_once __DIR__ . '/../includes/class-advit-student-approvals.php';

$failures = array();

// 1. Quick cash payment records full amount via Advit_Payments::add_payment and notifies student.
$_POST = array(
	'user_id'        => '42',
	'student_id'     => '11',
	'amount'         => '15000',
	'payment_method' => 'cash',
	'note'           => 'Hand cash received',
);
try {
	Advit_Student_Approvals::handle_quick_record_payment();
	$failures[] = 'quick payment should redirect on success';
} catch ( Advit_Test_Redirect $e ) {
	if ( ! str_contains( $e->getMessage(), 'account_updated=payment_recorded' ) ) {
		$failures[] = 'quick payment redirect should confirm payment_recorded';
	}
}
if ( 1 !== count( Advit_Payments::$calls ) || 15000.0 !== Advit_Payments::$calls[0]['amount'] || 'cash' !== Advit_Payments::$calls[0]['method'] ) {
	$failures[] = 'quick payment should delegate to Advit_Payments::add_payment with real amount and method';
}
if ( 15000.0 !== (float) $GLOBALS['wpdb']->student->total_paid ) {
	$failures[] = 'student total_paid should equal full fee after payment';
}
if ( 1 !== count( $GLOBALS['wpdb']->notifications ) || 'payment_verified' !== $GLOBALS['wpdb']->notifications[0]['type'] ) {
	$failures[] = 'student should receive payment_verified notification';
}

// 2. Paid billing mode with zero fee must be rejected.
$_POST = array( 'user_id' => '42', 'student_id' => '11', 'billing_mode' => 'paid', 'total_fee' => '0' );
try {
	Advit_Student_Approvals::handle_update_student_billing();
	$failures[] = 'paid mode with zero fee should be rejected';
} catch ( Advit_Test_Die $e ) {
	if ( 400 !== $e->status ) $failures[] = 'expected HTTP 400 for zero paid fee';
}

// 3. Free billing mode updates cleanly and zeros fee.
$_POST = array( 'user_id' => '42', 'student_id' => '11', 'billing_mode' => 'free', 'total_fee' => '15000' );
try {
	Advit_Student_Approvals::handle_update_student_billing();
	$failures[] = 'free billing update should redirect';
} catch ( Advit_Test_Redirect $e ) {
	if ( ! str_contains( $e->getMessage(), 'account_updated=billing_saved' ) ) {
		$failures[] = 'billing update redirect should confirm billing_saved';
	}
}
if ( 'free' !== $GLOBALS['wpdb']->student->billing_mode || 0.0 !== (float) $GLOBALS['wpdb']->student->total_fee ) {
	$failures[] = 'free mode should persist and reset total_fee to 0';
}

if ( $failures ) {
	fwrite( STDERR, 'FAILED: ' . implode( '; ', $failures ) . PHP_EOL );
	exit( 1 );
}

echo "Student quick payment & billing checks passed." . PHP_EOL;
