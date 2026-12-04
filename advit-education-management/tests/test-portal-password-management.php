<?php
/**
 * Focused tests for portal self-service password changes.
 *
 * Run standalone: php advit-education-management/tests/test-portal-password-management.php
 *
 * @package Advit_EMS
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/../../' );
}

class WP_User {
	public int $ID = 33;
	public string $user_pass = '';
	public array $roles = array( 'advit_student' );
}

class Advit_Test_Redirect extends RuntimeException {
	public string $url;

	public function __construct( string $url ) {
		$this->url = $url;
	}
}

$GLOBALS['advit_test_user'] = new WP_User();
$GLOBALS['advit_test_user']->user_pass = hash( 'sha256', 'Old-password-2026' );
$GLOBALS['advit_test_password_updates'] = 0;
$GLOBALS['advit_test_auth_cookie'] = false;
$GLOBALS['advit_test_page_slug'] = '';

function is_user_logged_in(): bool {
	return true;
}

function wp_get_current_user(): WP_User {
	return $GLOBALS['advit_test_user'];
}

function wp_unslash( string $value ): string {
	return $value;
}

function check_admin_referer( string $action, string $query_arg = '_wpnonce' ): bool {
	return true;
}

function wp_check_password( string $password, string $hash, int $user_id ): bool {
	return hash_equals( $hash, hash( 'sha256', $password ) );
}

function wp_set_password( string $password, int $user_id ): void {
	$GLOBALS['advit_test_user']->user_pass = hash( 'sha256', $password );
	++$GLOBALS['advit_test_password_updates'];
}

function wp_set_current_user( int $user_id ): WP_User {
	return $GLOBALS['advit_test_user'];
}

function wp_set_auth_cookie( int $user_id, bool $remember = false, bool $secure = false ): void {
	$GLOBALS['advit_test_auth_cookie'] = $user_id === $GLOBALS['advit_test_user']->ID;
}

function is_ssl(): bool {
	return true;
}

function advit_audit( string $event, string $module, int $user_id, array $details = array() ): void {}

function get_page_by_path( string $slug ): object {
	$GLOBALS['advit_test_page_slug'] = $slug;
	return (object) array( 'slug' => $slug );
}

function get_permalink( object $page ): string {
	return 'https://example.test/' . $page->slug . '/';
}

function home_url( string $path = '/' ): string {
	return 'https://example.test' . $path;
}

function add_query_arg( string $key, string $value, string $url ): string {
	return $url . '?' . rawurlencode( $key ) . '=' . rawurlencode( $value );
}

function wp_safe_redirect( string $url ): void {
	throw new Advit_Test_Redirect( $url );
}

function wp_die( string $message, string $title = '', array $args = array() ): void {
	throw new RuntimeException( $message );
}

function esc_html__( string $text, string $domain = 'default' ): string {
	return $text;
}

require_once __DIR__ . '/../includes/class-advit-portals.php';

$failures = array();
$cases = array(
	array( 'wrong-password', 'New-password-2026', 'New-password-2026', 'incorrect' ),
	array( 'Old-password-2026', 'New-password-2026', 'Other-password-2026', 'mismatch' ),
	array( 'Old-password-2026', 'short', 'short', 'weak' ),
	array( 'Old-password-2026', 'Fresh-password-2026', 'Fresh-password-2026', 'success' ),
);

foreach ( $cases as $case ) {
	$_POST = array(
		'current_password' => $case[0],
		'new_password' => $case[1],
		'confirm_password' => $case[2],
	);
	try {
		Advit_Portals::handle_change_password();
		$failures[] = 'password change should redirect with a result';
	} catch ( Advit_Test_Redirect $redirect ) {
		if ( false === strpos( $redirect->url, 'advit_password_status=' . $case[3] ) ) {
			$failures[] = 'password change should report ' . $case[3];
		}
	}
}

if ( 1 !== $GLOBALS['advit_test_password_updates'] || ! $GLOBALS['advit_test_auth_cookie'] ) {
	$failures[] = 'only a successful password change should update the password and refresh the login';
}
if ( 'student-dashboard' !== $GLOBALS['advit_test_page_slug'] ) {
	$failures[] = 'students should return to their own dashboard after changing the password';
}

if ( $failures ) {
	fwrite( STDERR, 'Failed: ' . implode( ', ', $failures ) . PHP_EOL );
	exit( 1 );
}

echo "4 portal-password checks passed." . PHP_EOL;
