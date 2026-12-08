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

	public function add_role( string $role ): void {
		if ( ! in_array( $role, $this->roles, true ) ) {
			$this->roles[] = $role;
		}
	}
}

$GLOBALS['advit_test_user'] = null;
$GLOBALS['advit_test_mail'] = array();
$GLOBALS['advit_test_audit'] = array();
$GLOBALS['advit_test_current_user_id'] = 1;
$GLOBALS['advit_test_options'] = array();
$GLOBALS['advit_test_user_meta'] = array();
$GLOBALS['advit_test_users'] = array();
$GLOBALS['advit_test_throw_user_register'] = false;
$GLOBALS['advit_test_mail_throw_to'] = '';

function get_user_by( string $field, $value ): ?WP_User {
	$user_id = (int) $value;
	if ( 'id' === $field && $GLOBALS['advit_test_user'] instanceof WP_User && $GLOBALS['advit_test_user']->ID === $user_id ) {
		return $GLOBALS['advit_test_user'];
	}
	if ( 'id' === $field ) {
		return $GLOBALS['advit_test_users'][ $user_id ] ?? null;
	}
	$users = $GLOBALS['advit_test_users'];
	if ( $GLOBALS['advit_test_user'] instanceof WP_User ) {
		$users[ $GLOBALS['advit_test_user']->ID ] = $GLOBALS['advit_test_user'];
	}
	foreach ( $users as $user ) {
		if ( 'login' === $field && $user->user_login === $value ) {
			return $user;
		}
	}
	return null;
}

function get_user_meta( int $user_id, string $key, bool $single = false ): string {
	if ( 'advit_phone' === $key ) {
		return '9841000000';
	}
	return (string) ( $GLOBALS['advit_test_user_meta'][ $user_id ][ $key ] ?? '' );
}

function update_user_meta( int $user_id, string $key, string $value ): bool {
	$GLOBALS['advit_test_user_meta'][ $user_id ][ $key ] = $value;
	return true;
}

function delete_user_meta( int $user_id, string $key ): bool {
	unset( $GLOBALS['advit_test_user_meta'][ $user_id ][ $key ] );
	return true;
}

function email_exists( string $email ) {
	$users = $GLOBALS['advit_test_users'];
	if ( $GLOBALS['advit_test_user'] instanceof WP_User ) {
		$users[ $GLOBALS['advit_test_user']->ID ] = $GLOBALS['advit_test_user'];
	}
	foreach ( $users as $user ) {
		if ( strtolower( $user->user_email ) === strtolower( $email ) ) {
			return $user->ID;
		}
	}
	return false;
}

function wp_update_user( array $user_data ) {
	$user_id = (int) ( $user_data['ID'] ?? 0 );
	$user = get_user_by( 'id', $user_id );
	if ( ! $user instanceof WP_User ) {
		return false;
	}
	if ( isset( $user_data['user_email'] ) ) {
		$user->user_email = $user_data['user_email'];
	}
	return $user->ID;
}

function wp_insert_user( array $user_data ) {
	if ( email_exists( $user_data['user_email'] ) || username_exists( $user_data['user_login'] ) ) {
		return 0;
	}
	$user_id = empty( $GLOBALS['advit_test_users'] ) ? 200 : max( array_keys( $GLOBALS['advit_test_users'] ) ) + 1;
	$user = new WP_User( $user_id, $user_data['user_login'], $user_data['user_email'], $user_data['display_name'], array( $user_data['role'] ) );
	$GLOBALS['advit_test_users'][ $user_id ] = $user;
	foreach ( (array) ( $user_data['meta_input'] ?? array() ) as $key => $value ) {
		update_user_meta( $user_id, (string) $key, (string) $value );
	}
	if ( $GLOBALS['advit_test_throw_user_register'] ) {
		$GLOBALS['advit_test_throw_user_register'] = false;
		throw new RuntimeException( 'Simulated exception after the account was inserted.' );
	}
	Advit_Account_Management::notify_admin_on_user_creation( $user_id );
	return $user_id;
}

function username_exists( string $username ) {
	$users = $GLOBALS['advit_test_users'];
	if ( $GLOBALS['advit_test_user'] instanceof WP_User ) {
		$users[ $GLOBALS['advit_test_user']->ID ] = $GLOBALS['advit_test_user'];
	}
	foreach ( $users as $user ) {
		if ( $user->user_login === $username ) {
			return $user->ID;
		}
	}
	return false;
}

function sanitize_text_field( string $value ): string {
	return trim( $value );
}

function sanitize_user( string $value, bool $strict = false ): string {
	return preg_replace( '/[^a-zA-Z0-9 _.-]/', '', $value );
}

function sanitize_email( string $value ): string {
	return filter_var( trim( $value ), FILTER_SANITIZE_EMAIL );
}

function validate_username( string $value ): bool {
	return '' !== $value;
}

function is_email( string $value ): bool {
	return false !== filter_var( $value, FILTER_VALIDATE_EMAIL );
}

function update_option( string $name, $value, $autoload = null ): bool {
	$GLOBALS['advit_test_options'][ $name ] = $value;
	return true;
}

function get_option( string $name, $default = false ) {
	return $GLOBALS['advit_test_options'][ $name ] ?? $default;
}

function is_multisite(): bool {
	return false;
}

function wp_mail( string $to, string $subject, string $message ): bool {
	if ( $GLOBALS['advit_test_mail_throw_to'] === $to ) {
		throw new RuntimeException( 'Simulated mail transport exception.' );
	}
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
if ( 'advitglobaleducation@gmail.com' !== Advit_Account_Management::admin_notification_email() ) {
	$failures[] = 'admin notifications should default to the configured ADVIT Gmail address';
}
update_option( 'advit_admin_notification_email', 'not-an-email' );
if ( 'advitglobaleducation@gmail.com' !== Advit_Account_Management::admin_notification_email() ) {
	$failures[] = 'invalid admin notification email settings should fall back to the default address';
}
update_option( 'advit_admin_notification_email', 'advidglobaleducation@gmail.com' );
if ( 'advitglobaleducation@gmail.com' !== Advit_Account_Management::admin_notification_email() ) {
	$failures[] = 'legacy misspelled admin notification email should be corrected';
}
update_option( 'advit_admin_notification_email', 'notifications@example.com' );
if ( 'notifications@example.com' !== Advit_Account_Management::admin_notification_email() ) {
	$failures[] = 'admin notification email should use the saved valid address';
}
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

$closed_student_email = 'closedstudent@example.com';
$closed_student_id = 105;
$GLOBALS['advit_test_user'] = new WP_User( $closed_student_id, 'closedstudent', $closed_student_email, 'Closed Student', array( 'advit_student' ) );
$GLOBALS['advit_test_user_meta'][ $closed_student_id ]['advit_account_status'] = 'closed';
$closed_student_method = new ReflectionMethod( 'Advit_Account_Management', 'closed_student_user_id' );
$closed_student_method->setAccessible( true );
if ( $closed_student_id !== $closed_student_method->invoke( null, $closed_student_email, $closed_student_id ) ) {
	$failures[] = 'a closed student should release the email for a separate managed account';
}
if ( 0 !== $closed_student_method->invoke( null, 'different@example.com', $closed_student_id ) ) {
	$failures[] = 'closed student email reuse must require the exact original email';
}
$GLOBALS['advit_test_user_meta'][ $closed_student_id ]['advit_account_status'] = 'active';
if ( 0 !== $closed_student_method->invoke( null, $closed_student_email, $closed_student_id ) ) {
	$failures[] = 'an active student email must not be released for another account';
}
$GLOBALS['advit_test_user_meta'][ $closed_student_id ]['advit_account_status'] = 'closed';
$archive_email_method = new ReflectionMethod( 'Advit_Account_Management', 'archive_closed_student_email' );
$archive_email_method->setAccessible( true );
if ( ! $archive_email_method->invoke( null, $closed_student_id, $closed_student_email ) ) {
	$failures[] = 'a closed student email should be archived before creating the separate account';
} elseif (
	$closed_student_email === $GLOBALS['advit_test_user']->user_email
	|| $closed_student_email !== get_user_meta( $closed_student_id, 'advit_archived_student_email', true )
) {
	$failures[] = 'archiving should free the login email while preserving the original student email';
}
$restore_email_method = new ReflectionMethod( 'Advit_Account_Management', 'restore_closed_student_email' );
$restore_email_method->setAccessible( true );
$restore_email_method->invoke( null, $closed_student_id, $closed_student_email );
if ( $closed_student_email !== $GLOBALS['advit_test_user']->user_email || '' !== get_user_meta( $closed_student_id, 'advit_archived_student_email', true ) ) {
	$failures[] = 'failed new-account creation should restore the closed student email';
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
		if ( 'notifications@example.com' !== $mail[0] || false === strpos( $mail[2], '9841000000' ) ) {
			$failures[] = 'admin notifications should go to the saved admin email and include the phone number';
			break;
		}
		if ( false !== strpos( strtolower( $mail[2] ), 'password:' ) || false !== strpos( strtolower( $mail[2] ), 'reset link:' ) ) {
			$failures[] = 'admin notifications must not disclose passwords or reset links';
			break;
		}
	}
}

$_POST = array( 'notification_email' => 'saved@example.com' );
try {
	Advit_Account_Management::handle_save_notification_email();
	$failures[] = 'saving the admin notification address should redirect after updating';
} catch ( RuntimeException $redirect ) {
	if ( 'saved@example.com' !== Advit_Account_Management::admin_notification_email() || false === strpos( $redirect->getMessage(), 'notification_email=updated' ) ) {
		$failures[] = 'saving a valid admin notification address should update the shared setting';
	}
}

$_POST = array( 'notification_email' => 'not-an-email' );
try {
	Advit_Account_Management::handle_save_notification_email();
	$failures[] = 'an invalid admin notification address should redirect without saving';
} catch ( RuntimeException $redirect ) {
	if ( 'saved@example.com' !== Advit_Account_Management::admin_notification_email() || false === strpos( $redirect->getMessage(), 'notification_email=invalid' ) ) {
		$failures[] = 'invalid admin notification email should leave the saved address unchanged';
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
	if ( 'redirect:https://example.test/wp-admin/admin.php?page=advit-staff-accounts&account_role=updated&account_role_user_id=103' !== $error->getMessage() ) {
		$failures[] = 'successful role updates should return to Accounts with confirmation';
	}
}
if ( array( 'advit_finance_admin' ) !== $GLOBALS['advit_test_user']->roles ) {
	$failures[] = 'role updates should replace the old portal role with the selected managed role';
}
if ( empty( $GLOBALS['advit_test_audit'] ) || 'managed_account_role_changed' !== end( $GLOBALS['advit_test_audit'] )[0] ) {
	$failures[] = 'role changes should be written to the audit log';
}

$_POST['role'] = 'advit_staff_teacher';
try {
	Advit_Account_Management::handle_update_managed_account_role();
	$failures[] = 'assigning Staff + Teacher should redirect after updating';
} catch ( RuntimeException $error ) {
	if ( 'redirect:https://example.test/wp-admin/admin.php?page=advit-staff-accounts&account_role=updated&account_role_user_id=103' !== $error->getMessage() ) {
		$failures[] = 'dual-role updates should return to Accounts with confirmation';
	}
}
if ( array( 'advit_staff_admin', 'advit_teacher' ) !== $GLOBALS['advit_test_user']->roles ) {
	$failures[] = 'Staff + Teacher assignment should preserve both portal roles';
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
if ( array( 'advit_staff_admin', 'advit_teacher' ) !== $GLOBALS['advit_test_user']->roles ) {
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

$closed_student_user = new WP_User( 105, 'closedstudent', 'closedstudent@example.com', 'Closed Student', array( 'advit_student' ) );
$GLOBALS['advit_test_user'] = $closed_student_user;
$GLOBALS['advit_test_users'][ $closed_student_user->ID ] = $closed_student_user;
$GLOBALS['advit_test_user_meta'][ $closed_student_user->ID ]['advit_account_status'] = 'closed';
$_POST = array(
	'display_name' => 'Former Student Staff',
	'user_login'   => 'formerstudentstaff',
	'user_email'   => $closed_student_user->user_email,
	'phone'        => '9800000000',
	'user_pass'    => 'safe-password-123',
	'role'         => 'advit_teacher',
);
try {
	Advit_Account_Management::handle_create();
	$failures[] = 'closed student email reuse should redirect after creating a separate managed account';
} catch ( RuntimeException $error ) {
	if ( 'redirect:https://example.test/wp-admin/admin.php?page=advit-staff-accounts&account_created=sent' !== $error->getMessage() ) {
		$failures[] = 'closed student email reuse should complete account creation successfully';
	}
}
$new_managed_user_id = email_exists( 'closedstudent@example.com' );
$new_managed_user = $new_managed_user_id ? get_user_by( 'id', (int) $new_managed_user_id ) : null;
if (
	! $new_managed_user instanceof WP_User
	|| $new_managed_user->ID === $closed_student_user->ID
	|| array( 'advit_teacher' ) !== $new_managed_user->roles
	|| array( 'advit_student' ) !== $closed_student_user->roles
	|| 'closed' !== get_user_meta( $closed_student_user->ID, 'advit_account_status', true )
	|| 'closedstudent@example.com' !== get_user_meta( $closed_student_user->ID, 'advit_archived_student_email', true )
) {
	$failures[] = 'closed student history should remain separate while the new managed account owns the active email';
}

$_POST = array(
	'display_name' => 'Dual Workspace Staff',
	'user_login'   => 'dualworkspacestaff',
	'user_email'   => 'dual-workspace@example.com',
	'phone'        => '9800000003',
	'user_pass'    => 'safe-password-dual',
	'role'         => 'advit_staff_teacher',
);
try {
	Advit_Account_Management::handle_create();
	$failures[] = 'dual-role account creation should redirect after creating the account';
} catch ( RuntimeException $error ) {
	if ( 'redirect:https://example.test/wp-admin/admin.php?page=advit-staff-accounts&account_created=sent' !== $error->getMessage() ) {
		$failures[] = 'dual-role account creation should complete successfully';
	}
}
$dual_user_id = email_exists( 'dual-workspace@example.com' );
$dual_user = $dual_user_id ? get_user_by( 'id', (int) $dual_user_id ) : null;
if ( ! $dual_user instanceof WP_User || array( 'advit_staff_admin', 'advit_teacher' ) !== $dual_user->roles ) {
	$failures[] = 'new Staff + Teacher accounts should receive both portal roles';
}

$GLOBALS['advit_test_throw_user_register'] = true;
$_POST = array(
	'display_name' => 'Recovered Reception',
	'user_login'   => 'recoveredreception',
	'user_email'   => 'recovered-reception@example.com',
	'phone'        => '9800000001',
	'user_pass'    => 'safe-password-456',
	'role'         => 'advit_receptionist',
);
try {
	Advit_Account_Management::handle_create();
	$failures[] = 'account creation should redirect after recovering from a post-insert hook exception';
} catch ( RuntimeException $error ) {
	if ( 'redirect:https://example.test/wp-admin/admin.php?page=advit-staff-accounts&account_created=partial' !== $error->getMessage() ) {
		$failures[] = 'a recovered account should report a partial follow-up instead of a critical error';
	}
}
$recovered_user_id = username_exists( 'recoveredreception' );
$recovered_user = $recovered_user_id ? get_user_by( 'id', (int) $recovered_user_id ) : null;
if ( ! $recovered_user instanceof WP_User || array( 'advit_receptionist' ) !== $recovered_user->roles ) {
	$failures[] = 'a user inserted before a registration hook exception should be recovered and retained';
}

$GLOBALS['advit_test_mail_throw_to'] = Advit_Account_Management::admin_notification_email();
$_POST = array(
	'display_name' => 'Mail Exception Reception',
	'user_login'   => 'mailexceptionreception',
	'user_email'   => 'mail-exception-reception@example.com',
	'phone'        => '9800000002',
	'user_pass'    => 'safe-password-789',
	'role'         => 'advit_receptionist',
);
try {
	Advit_Account_Management::handle_create();
	$failures[] = 'account creation should redirect if the mail transport throws';
} catch ( RuntimeException $error ) {
	if ( 'redirect:https://example.test/wp-admin/admin.php?page=advit-staff-accounts&account_created=partial' !== $error->getMessage() ) {
		$failures[] = 'a mail transport exception should result in an explicit partial status, not a critical error';
	}
}
$GLOBALS['advit_test_mail_throw_to'] = '';
$mail_exception_user_id = username_exists( 'mailexceptionreception' );
if ( ! $mail_exception_user_id ) {
	$failures[] = 'a mail transport exception should not undo or interrupt user account creation';
}

if ( $failures ) {
	fwrite( STDERR, 'Failed: ' . implode( ', ', $failures ) . PHP_EOL );
	exit( 1 );
}

echo "Account notification, password-reset, role-change, and closed-student email-reuse checks passed." . PHP_EOL;
