<?php
/**
 * Focused tests for account-creation admin notifications.
 *
 * Run standalone: php advit-education-management/tests/test-account-management.php
 *
 * @package Advit_EMS
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/../../' );
}

class WP_User {
	public int $ID;
	public string $user_login;
	public string $user_email;
	public string $display_name;
	public array $roles;

	public function __construct( int $id, string $login, string $email, string $name, array $roles ) {
		$this->ID = $id;
		$this->user_login = $login;
		$this->user_email = $email;
		$this->display_name = $name;
		$this->roles = $roles;
	}

	public function set_role( string $role ): void {
		$this->roles = array( $role );
	}
}

$GLOBALS['advit_test_user'] = null;
$GLOBALS['advit_test_mail'] = array();
$GLOBALS['advit_test_audit'] = array();
$GLOBALS['advit_test_current_user_id'] = 1;
$GLOBALS['advit_test_options'] = array();

function get_user_by( string $field, int $user_id ): ?WP_User {
	return $GLOBALS['advit_test_user'];
}

function get_user_meta( int $user_id, string $key, bool $single = false ): string {
	return 'advit_phone' === $key ? '9841000000' : '';
}

function get_option( string $name, $default = false ) {
	return $GLOBALS['advit_test_options'][ $name ] ?? $default;
}

function is_multisite(): bool {
	return false;
}

function wp_mail( string $to, string $subject, string $message ): bool {
	$GLOBALS['advit_test_mail'][] = array( $to, $subject, $message );
	return true;
}

function __( string $text, string $domain = 'default' ): string {
	return $text;
}

function esc_html__( string $text, string $domain = 'default' ): string {
	return $text;
}

function current_user_can( string $capability ): bool {
	return 'advit_manage_staff' === $capability;
}

function get_current_user_id(): int {
	return (int) $GLOBALS['advit_test_current_user_id'];
}

function user_can( WP_User $user, string $capability ): bool {
	return false;
}

function get_role( string $role ) {
	return in_array( $role, array( 'advit_admin', 'advit_staff_admin', 'advit_teacher', 'advit_finance_admin', 'advit_receptionist' ), true ) ? new stdClass() : false;
}

function check_admin_referer( string $action ): void {}

function absint( $value ): int {
	return abs( (int) $value );
}

function sanitize_key( string $value ): string {
	return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( $value ) );
}

function wp_unslash( string $value ): string {
	return stripslashes( $value );
}

function admin_url( string $path = '' ): string {
	return 'https://example.test/wp-admin/' . ltrim( $path, '/' );
}

function add_query_arg( string $key, string $value, string $url ): string {
	return $url . ( false === strpos( $url, '?' ) ? '?' : '&' ) . $key . '=' . $value;
}

function wp_safe_redirect( string $url ): void {
	throw new RuntimeException( 'redirect:' . $url );
}

function wp_die( string $message, string $title = '', array $args = array() ): void {
	throw new RuntimeException( (string) ( $args['response'] ?? 500 ) . ':' . $message );
}

function get_password_reset_key( WP_User $user ): string {
	return 'single-use-reset-key';
}

function network_site_url( string $path, string $scheme = '' ): string {
	return 'https://example.test/' . ltrim( $path, '/' );
}

function get_bloginfo( string $show ): string {
	return 'ADVIT Global Education';
}

function is_wp_error( $value ): bool {
	return false;
}

function advit_audit( string $event, string $module, int $user_id, array $details = array() ): void {
	$GLOBALS['advit_test_audit'][] = array( $event, $module, $user_id, $details );
}

require_once __DIR__ . '/../includes/class-advit-account-management.php';

$failures = array();
$removed_account_email = 'removedstaff@example.com';
$removed_account_id = 104;
$GLOBALS['advit_test_user'] = new WP_User( $removed_account_id, 'removedstaff', $removed_account_email, 'Removed Staff', array() );
$GLOBALS['advit_test_options']['advit_removed_managed_account_ids'] = array(
	hash( 'sha256', $removed_account_email ) => $removed_account_id,
);
$reusable_account_method = new ReflectionMethod( 'Advit_Account_Management', 'reusable_removed_account_id' );
$reusable_account_method->setAccessible( true );
if ( $removed_account_id !== $reusable_account_method->invoke( null, $removed_account_email, $removed_account_id ) ) {
	$failures[] = 'an account removed by ADVIT should be reusable with its same email and account identity';
}
if ( 0 !== $reusable_account_method->invoke( null, 'other@example.com', $removed_account_id ) ) {
	$failures[] = 'a removed account must not permit reuse for a different email';
}
$GLOBALS['advit_test_user']->roles = array( 'advit_teacher' );
if ( 0 !== $reusable_account_method->invoke( null, $removed_account_email, $removed_account_id ) ) {
	$failures[] = 'an active managed account must not be reactivated as a duplicate';
}

foreach (
	array(
		new WP_User( 101, 'newstudent', 'student@example.com', 'New Student', array( 'advit_student' ) ),
		new WP_User( 102, 'newstaff', 'staff@example.com', 'New Staff', array( 'advit_staff_admin' ) ),
	) as $user
) {
	$GLOBALS['advit_test_user'] = $user;
	Advit_Account_Management::notify_admin_on_user_creation( $user->ID );
}

if ( 2 !== count( $GLOBALS['advit_test_mail'] ) ) {
	$failures[] = 'each student or staff account should trigger an admin notification';
} else {
	foreach ( $GLOBALS['advit_test_mail'] as $mail ) {
		if ( 'advitglobaleducation@gmail.com' !== $mail[0] || false === strpos( $mail[2], '9841000000' ) ) {
			$failures[] = 'admin notifications should go to the ADVIT mailbox and include the phone number';
			break;
		}
		if ( false !== strpos( strtolower( $mail[2] ), 'password:' ) || false !== strpos( strtolower( $mail[2] ), 'reset link:' ) ) {
			$failures[] = 'admin notifications must not disclose passwords or reset links';
			break;
		}
	}
}

$GLOBALS['advit_test_user'] = new WP_User( 103, 'existingstaff', 'existingstaff@example.com', 'Existing Staff', array( 'advit_teacher' ) );
$_POST = array(
	'user_id' => '103',
	'role' => 'advit_finance_admin',
);
try {
	Advit_Account_Management::handle_update_managed_account_role();
	$failures[] = 'successful role update should redirect to Accounts';
} catch ( RuntimeException $error ) {
	if ( 'redirect:https://example.test/wp-admin/admin.php?page=advit-staff-accounts&account_role=updated' !== $error->getMessage() ) {
		$failures[] = 'successful role updates should return to Accounts with confirmation';
	}
}
if ( array( 'advit_finance_admin' ) !== $GLOBALS['advit_test_user']->roles ) {
	$failures[] = 'role updates should replace the old portal role with the selected managed role';
}
if ( empty( $GLOBALS['advit_test_audit'] ) || 'managed_account_role_changed' !== end( $GLOBALS['advit_test_audit'] )[0] ) {
	$failures[] = 'role changes should be written to the audit log';
}

$_POST['role'] = 'administrator';
try {
	Advit_Account_Management::handle_update_managed_account_role();
	$failures[] = 'role updates should reject unlisted privileged roles';
} catch ( RuntimeException $error ) {
	if ( '403:This account role cannot be changed here.' !== $error->getMessage() ) {
		$failures[] = 'invalid role assignments should be explicitly rejected';
	}
}
if ( array( 'advit_finance_admin' ) !== $GLOBALS['advit_test_user']->roles ) {
	$failures[] = 'rejected role updates should leave the account role unchanged';
}

$GLOBALS['advit_test_current_user_id'] = 1;
$GLOBALS['advit_test_user'] = new WP_User( 104, 'staffreset', 'staff-owner@example.test', 'Staff Reset', array( 'advit_teacher' ) );
$_POST = array( 'user_id' => '104' );
try {
	Advit_Account_Management::handle_send_password_reset();
	$failures[] = 'password reset should redirect after processing';
} catch ( RuntimeException $error ) {
	if ( 'redirect:https://example.test/wp-admin/admin.php?page=advit-staff-accounts&password_reset=sent' !== $error->getMessage() ) {
		$failures[] = 'password reset should return to Accounts with confirmation';
	}
}
$last_mail = end( $GLOBALS['advit_test_mail'] );
if ( 'staff-owner@example.test' !== $last_mail[0] || false === strpos( $last_mail[2], 'single-use-reset-key' ) || false === strpos( $last_mail[2], 'login=staffreset' ) ) {
	$failures[] = 'password reset instructions should use the target account email and username';
}

$GLOBALS['advit_test_current_user_id'] = 103;
$GLOBALS['advit_test_user'] = new WP_User( 103, 'existingstaff', 'existingstaff@example.com', 'Existing Staff', array( 'advit_teacher' ) );
$_POST['role'] = 'advit_teacher';
try {
	Advit_Account_Management::handle_update_managed_account_role();
	$failures[] = 'users should not be able to change their own managed role';
} catch ( RuntimeException $error ) {
	if ( '403:This account role cannot be changed here.' !== $error->getMessage() ) {
		$failures[] = 'self role changes should be explicitly rejected';
	}
}

if ( $failures ) {
	fwrite( STDERR, 'Failed: ' . implode( ', ', $failures ) . PHP_EOL );
	exit( 1 );
}

echo "Account notification, password-reset, and role-change checks passed." . PHP_EOL;
