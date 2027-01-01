<?php
/**
 * Focused tests for student login resolution and Student Accounts Reactivate/Delete actions.
 *
 * Run standalone: php advit-education-management/tests/test-student-accounts-and-login.php
 *
 * @package Advit_EMS
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/../../' );
}
if ( ! defined( 'MINUTE_IN_SECONDS' ) ) {
	define( 'MINUTE_IN_SECONDS', 60 );
}

class WP_Error {
	private array $codes;
	private string $message;

	public function __construct( string $code = '', string $message = '' ) {
		$this->codes   = '' !== $code ? array( $code ) : array();
		$this->message = $message;
	}

	public function get_error_codes(): array {
		return $this->codes;
	}

	public function get_error_message(): string {
		return $this->message;
	}
}

class WP_User {
	public int $ID = 0;
	public string $user_login = '';
	public string $user_email = '';
	public string $display_name = '';
	public array $roles = array();

	public function __construct( int $id = 0, string $login = '', string $email = '', array $roles = array() ) {
		$this->ID           = $id;
		$this->user_login   = $login;
		$this->user_email   = $email;
		$this->display_name = $login;
		$this->roles        = $roles;
	}

	public function exists(): bool {
		return $this->ID > 0;
	}
}

class Advit_Test_Redirect extends RuntimeException {}
class Advit_Test_Die extends RuntimeException {
	public int $status;

	public function __construct( string $message, int $status = 400 ) {
		parent::__construct( $message );
		$this->status = $status;
	}
}

class Advit_Test_WPDB {
	public string $prefix = 'wp_';
	public string $last_error = '';
	public array $students = array();
	public array $queries = array();

	public function prepare( string $query, ...$args ): string {
		$this->queries[] = array( $query, $args );
		return vsprintf( str_replace( array( '%d', '%s', '%f' ), array( '%d', "'%s'", '%f' ), $query ), $args );
	}

	public function get_var( string $query ) {
		if ( preg_match( "/UPPER\(student_code\) = '([^']+)'/", $query, $m ) ) {
			foreach ( $this->students as $row ) {
				if ( 0 === (int) $row['archived'] && (int) $row['user_id'] > 0 && strtoupper( $row['student_code'] ) === $m[1] ) {
					return $row['user_id'];
				}
			}
		}
		return null;
	}

	public function get_results( string $query ): array {
		if ( preg_match( '/WHERE user_id = (\d+)/', $query, $m ) ) {
			$uid = (int) $m[1];
			$out = array();
			foreach ( $this->students as $row ) {
				if ( (int) $row['user_id'] === $uid ) {
					$out[] = (object) $row;
				}
			}
			return $out;
		}
		return array();
	}

	public function query( string $query ) {
		if ( str_starts_with( $query, 'UPDATE wp_advit_students SET archived = 1' ) && preg_match( '/WHERE user_id = (\d+)/', $query, $m ) ) {
			$uid   = (int) $m[1];
			$count = 0;
			foreach ( $this->students as &$row ) {
				if ( (int) $row['user_id'] === $uid ) {
					$row['archived'] = 1;
					$row['status']   = 'archived';
					$row['user_id']  = null;
					++$count;
				}
			}
			return $count;
		}
		return 0;
	}
}

$GLOBALS['wpdb'] = new Advit_Test_WPDB();
$GLOBALS['advit_test_users'] = array();
$GLOBALS['advit_test_meta'] = array();
$GLOBALS['advit_test_audits'] = array();
$GLOBALS['advit_test_deleted_users'] = array();
$GLOBALS['advit_test_current_user_id'] = 1;
$GLOBALS['advit_test_caps'] = array( 'advit_manage_staff' => true, 'manage_options' => true );

function __( string $text, string $domain = 'default' ): string {
	return $text;
}
function esc_html__( string $text, string $domain = 'default' ): string {
	return $text;
}
function esc_html( string $text ): string {
	return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' );
}
function sanitize_text_field( string $value ): string {
	return trim( strip_tags( $value ) );
}
function sanitize_key( string $value ): string {
	return strtolower( preg_replace( '/[^a-zA-Z0-9_-]/', '', $value ) );
}
function is_email( string $email ): bool {
	return false !== filter_var( $email, FILTER_VALIDATE_EMAIL );
}
function is_wp_error( $value ): bool {
	return $value instanceof WP_Error;
}
function absint( $value ): int {
	return abs( (int) $value );
}
function wp_unslash( $value ) {
	return $value;
}
function wp_timezone(): DateTimeZone {
	return new DateTimeZone( 'Asia/Kathmandu' );
}
function current_time( string $type ): string {
	return 'mysql' === $type ? '2026-12-31 15:20:00' : ( new DateTimeImmutable( 'now', wp_timezone() ) )->format( $type );
}
function current_user_can( string $cap ): bool {
	return ! empty( $GLOBALS['advit_test_caps'][ $cap ] );
}
function user_can( $user, string $cap ): bool {
	if ( ! ( $user instanceof WP_User ) ) {
		return false;
	}
	return in_array( 'administrator', $user->roles, true ) || in_array( 'advit_super_admin', $user->roles, true );
}
function get_current_user_id(): int {
	return (int) $GLOBALS['advit_test_current_user_id'];
}
function check_admin_referer( string $action, string $query_arg = '_wpnonce' ): bool {
	return true;
}
function admin_url( string $path = '' ): string {
	return 'https://example.test/wp-admin/' . ltrim( $path, '/' );
}
function home_url( string $path = '/' ): string {
	return 'https://example.test' . $path;
}
function add_query_arg( $key, $value = '', string $url = '' ): string {
	if ( is_array( $key ) ) {
		$url = (string) $value;
		foreach ( $key as $k => $v ) {
			$url = add_query_arg( (string) $k, (string) $v, $url );
		}
		return $url;
	}
	return $url . ( false === strpos( $url, '?' ) ? '?' : '&' ) . rawurlencode( (string) $key ) . '=' . rawurlencode( (string) $value );
}
function wp_validate_redirect( string $url, string $fallback = '' ): string {
	return str_starts_with( $url, 'https://example.test/' ) ? $url : $fallback;
}
function wp_parse_url( string $url, int $component = -1 ) {
	return parse_url( $url, $component );
}
function wp_safe_redirect( string $url ): void {
	throw new Advit_Test_Redirect( $url );
}
function wp_die( string $message = '', string $title = '', array $args = array() ): void {
	throw new Advit_Test_Die( $message, (int) ( $args['response'] ?? 500 ) );
}
function get_user_by( string $field, $value ) {
	foreach ( $GLOBALS['advit_test_users'] as $user ) {
		if ( 'id' === $field && $user->ID === (int) $value ) {
			return $user;
		}
		if ( 'login' === $field && $user->user_login === (string) $value ) {
			return $user;
		}
		if ( 'email' === $field && strtolower( $user->user_email ) === strtolower( (string) $value ) ) {
			return $user;
		}
	}
	return false;
}
function email_exists( string $email ) {
	$user = get_user_by( 'email', $email );
	return $user instanceof WP_User ? $user->ID : false;
}
function get_users( array $args = array() ): array {
	$out = array();
	foreach ( $GLOBALS['advit_test_users'] as $user ) {
		if ( isset( $args['role'] ) && ! in_array( $args['role'], $user->roles, true ) ) {
			continue;
		}
		if ( isset( $args['meta_key'], $args['meta_value'] ) ) {
			$val = (string) ( $GLOBALS['advit_test_meta'][ $user->ID ][ $args['meta_key'] ] ?? '' );
			if ( strtolower( $val ) !== strtolower( (string) $args['meta_value'] ) ) {
				continue;
			}
		}
		$out[] = $user;
	}
	return $out;
}
function get_user_meta( int $user_id, string $key, bool $single = false ) {
	return $GLOBALS['advit_test_meta'][ $user_id ][ $key ] ?? '';
}
function update_user_meta( int $user_id, string $key, $value ): bool {
	$GLOBALS['advit_test_meta'][ $user_id ][ $key ] = $value;
	return true;
}
function delete_user_meta( int $user_id, string $key ): bool {
	unset( $GLOBALS['advit_test_meta'][ $user_id ][ $key ] );
	return true;
}
function wp_update_user( array $userdata ) {
	$id = (int) ( $userdata['ID'] ?? 0 );
	if ( ! isset( $GLOBALS['advit_test_users'][ $id ] ) ) {
		return new WP_Error( 'missing', 'User not found' );
	}
	if ( isset( $userdata['user_email'] ) ) {
		$GLOBALS['advit_test_users'][ $id ]->user_email = (string) $userdata['user_email'];
	}
	return $id;
}
function wp_delete_user( int $user_id, ?int $reassign = null ): bool {
	if ( ! isset( $GLOBALS['advit_test_users'][ $user_id ] ) ) {
		return false;
	}
	unset( $GLOBALS['advit_test_users'][ $user_id ] );
	$GLOBALS['advit_test_deleted_users'][] = $user_id;
	return true;
}
function clean_user_cache( int $user_id ): void {}
function advit_audit( string $action, string $module, int $object_id = 0, array $diff = array() ): void {
	$GLOBALS['advit_test_audits'][] = compact( 'action', 'module', 'object_id', 'diff' );
}
function get_page_by_path( string $slug ): ?object {
	return null;
}
function wp_generate_uuid4(): string {
	return '00000000-0000-4000-8000-000000000001';
}
function set_transient( string $k, $v, int $e = 0 ): bool {
	return true;
}
function wp_authenticate_username_password( $user, string $username, string $password ) {
	$found = get_user_by( 'login', $username );
	if ( $found instanceof WP_User && 'validpass' === $password ) {
		return $found;
	}
	return new WP_Error( 'incorrect_password', 'Bad password' );
}

// Create minimal wp-admin/includes/user.php expectation without requiring core file when testing.
// Test requires class-advit-portals.php and class-advit-student-approvals.php.
require_once __DIR__ . '/../includes/class-advit-portals.php';
require_once __DIR__ . '/../includes/class-advit-student-approvals.php';

$failures = array();

$student = new WP_User( 42, 'aaditya_42', 'closed-student-42-abc@advit.invalid', array( 'advit_student' ) );
$GLOBALS['advit_test_users'][42] = $student;
$GLOBALS['advit_test_meta'][42] = array(
	'advit_student_code'           => 'ADV-2026-0003',
	'advit_portal_status'          => 'approved',
	'advit_account_status'         => 'closed',
	'advit_archived_student_email' => 'aadityadhakal2024@gmail.com',
);
$GLOBALS['wpdb']->students[] = array(
	'id'           => 3,
	'user_id'      => 42,
	'student_code' => 'ADV-2026-0003',
	'archived'     => 0,
	'status'       => 'active',
);

$admin = new WP_User( 1, 'admin', 'admin@example.test', array( 'administrator' ) );
$GLOBALS['advit_test_users'][1] = $admin;

// 1. Resolve student login by Student Code (case-insensitive) and table fallback.
if ( 'aaditya_42' !== Advit_Portals::resolve_login_username( 'ADV-2026-0003' ) ) {
	$failures[] = 'Student ID should resolve to linked student username';
}
if ( 'aaditya_42' !== Advit_Portals::resolve_login_username( 'adv-2026-0003' ) ) {
	$failures[] = 'Lowercase Student ID should resolve to linked student username';
}
if ( 'aadityadhakal2024@gmail.com' !== Advit_Portals::resolve_login_username( 'aadityadhakal2024@gmail.com' ) ) {
	$failures[] = 'Email should pass through unchanged';
}
$auth_user = Advit_Portals::resolve_student_code_login( null, 'ADV-2026-0003', 'validpass' );
if ( ! ( $auth_user instanceof WP_User ) || 42 !== $auth_user->ID ) {
	$failures[] = 'authenticate filter should sign in student by Student ID';
}

// 2. Student logging in through wp-login.php with student-dashboard redirect is allowed through.
$_SERVER['PHP_SELF']       = '/wp-login.php';
$_SERVER['REQUEST_METHOD'] = 'POST';
$_POST                     = array(
	'log'         => 'aaditya_42',
	'pwd'         => 'validpass',
	'redirect_to' => 'https://example.test/student-dashboard/',
);
if ( Advit_Portals::restrict_standard_login_to_role_portal( $student, 'aaditya_42', 'validpass' ) !== $student ) {
	$failures[] = 'Student login targeting /student-dashboard/ should not be redirected to wrong-portal notice';
}
unset( $_SERVER['PHP_SELF'], $_SERVER['REQUEST_METHOD'] );

// 3. Reactivating a closed student sets status active and restores archived email.
$_POST = array(
	'user_id'        => 42,
	'account_action' => 'reactivate',
);
try {
	Advit_Student_Approvals::handle_account_management();
	$failures[] = 'Reactivate should redirect after updating account';
} catch ( Advit_Test_Redirect $e ) {
	if ( false === strpos( $e->getMessage(), 'account_updated=active' ) ) {
		$failures[] = 'Reactivate redirect should confirm active status: ' . $e->getMessage();
	}
}
if ( 'active' !== get_user_meta( 42, 'advit_account_status', true ) ) {
	$failures[] = 'Closed student account status should become active on reactivate';
}
if ( 'aadityadhakal2024@gmail.com' !== $GLOBALS['advit_test_users'][42]->user_email ) {
	$failures[] = 'Archived student email should be restored when still free';
}

// 4. Reactivating a closed student keeps archived email when original email is taken by another user.
$other = new WP_User( 99, 'other_99', 'taken@example.test', array( 'advit_staff_admin' ) );
$GLOBALS['advit_test_users'][99] = $other;
$GLOBALS['advit_test_users'][42]->user_email = 'closed-student-42-xyz@advit.invalid';
$GLOBALS['advit_test_meta'][42]['advit_account_status'] = 'closed';
$GLOBALS['advit_test_meta'][42]['advit_archived_student_email'] = 'taken@example.test';
try {
	Advit_Student_Approvals::handle_account_management();
	$failures[] = 'Reactivate with taken email should redirect';
} catch ( Advit_Test_Redirect $e ) {
	if ( false === strpos( $e->getMessage(), 'email_kept=1' ) ) {
		$failures[] = 'Reactivate with taken email should include email_kept warning flag';
	}
}
if ( 'closed-student-42-xyz@advit.invalid' !== $GLOBALS['advit_test_users'][42]->user_email ) {
	$failures[] = 'Reactivate must not overwrite another user email';
}

// 5. can_delete_student_account protects admins and staff accounts.
if ( Advit_Student_Approvals::can_delete_student_account( $admin ) ) {
	$failures[] = 'Admin account must never be deletable from Student Accounts';
}
if ( Advit_Student_Approvals::can_delete_student_account( $other ) ) {
	$failures[] = 'Non-student account must never be deletable from Student Accounts';
}
if ( ! Advit_Student_Approvals::can_delete_student_account( $student ) ) {
	$failures[] = 'Student-only account should be deletable from Student Accounts';
}

// 6. Test Student ID table fallback when meta is empty.
$GLOBALS['advit_test_meta'][42]['advit_student_code'] = '';
if ( 'aaditya_42' !== Advit_Portals::resolve_login_username( 'ADV-2026-0003' ) ) {
	$failures[] = 'Student ID should fall back to advit_students table lookup';
}

// 7. Delete action archives linked student row without running wp-admin/includes/user.php if missing in standalone CLI.
if ( file_exists( ABSPATH . 'wp-admin/includes/user.php' ) ) {
	$_POST = array(
		'user_id'        => 42,
		'account_action' => 'delete',
	);
	try {
		Advit_Student_Approvals::handle_account_management();
		$failures[] = 'Delete should redirect after removing student account';
	} catch ( Advit_Test_Redirect $e ) {
		if ( false === strpos( $e->getMessage(), 'account_updated=deleted' ) ) {
			$failures[] = 'Delete redirect should confirm deleted status';
		}
	}
	if ( ! in_array( 42, $GLOBALS['advit_test_deleted_users'], true ) ) {
		$failures[] = 'Student WP user should be deleted';
	}
	if ( 1 !== (int) $GLOBALS['wpdb']->students[0]['archived'] || null !== $GLOBALS['wpdb']->students[0]['user_id'] ) {
		$failures[] = 'Linked student record should be archived and unlinked on delete';
	}
}

if ( $failures ) {
	fwrite( STDERR, 'FAILED:' . PHP_EOL . ' - ' . implode( PHP_EOL . ' - ', $failures ) . PHP_EOL );
	exit( 1 );
}

echo "Student login & account management checks passed." . PHP_EOL;
