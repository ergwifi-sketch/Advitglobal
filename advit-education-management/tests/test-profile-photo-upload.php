<?php
/**
 * Focused tests for profile-photo upload size limits.
 *
 * Run standalone: php advit-education-management/tests/test-profile-photo-upload.php
 *
 * @package Advit_EMS
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	$GLOBALS['advit_test_wp_root'] = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'advit-profile-photo-test-' . uniqid( '', true ) . DIRECTORY_SEPARATOR;
	$include_directory = $GLOBALS['advit_test_wp_root'] . 'wp-admin' . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR;
	mkdir( $include_directory, 0777, true );
	foreach ( array( 'image.php', 'file.php', 'media.php' ) as $include_file ) {
		file_put_contents( $include_directory . $include_file, '<?php' . PHP_EOL );
	}
	define( 'ABSPATH', $GLOBALS['advit_test_wp_root'] );
	register_shutdown_function(
		static function (): void {
			$include_directory = $GLOBALS['advit_test_wp_root'] . 'wp-admin' . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR;
			foreach ( array( 'image.php', 'file.php', 'media.php' ) as $include_file ) {
				if ( is_file( $include_directory . $include_file ) ) {
					unlink( $include_directory . $include_file );
				}
			}
			if ( is_dir( $include_directory ) ) {
				rmdir( $include_directory );
			}
			$wp_admin_directory = dirname( $include_directory );
			if ( is_dir( $wp_admin_directory ) ) {
				rmdir( $wp_admin_directory );
			}
			if ( is_dir( $GLOBALS['advit_test_wp_root'] ) ) {
				rmdir( $GLOBALS['advit_test_wp_root'] );
			}
		}
	);
}
define( 'MB_IN_BYTES', 1024 * 1024 );
define( 'KB_IN_BYTES', 1024 );

$GLOBALS['advit_test_post_size'] = 8 * MB_IN_BYTES;
$GLOBALS['advit_test_nonce_ok'] = false;
$GLOBALS['advit_test_upload_options'] = array();
$GLOBALS['advit_test_pages'] = array();

class WP_User {
	public int $ID;
	public array $roles;
	public string $display_name;
	public string $user_email;

	public function __construct( array $user_data ) {
		$this->ID = (int) $user_data['ID'];
		$this->roles = (array) $user_data['roles'];
		$this->display_name = (string) $user_data['display_name'];
		$this->user_email = (string) $user_data['user_email'];
	}

	public function exists(): bool {
		return $this->ID > 0;
	}
}

$GLOBALS['advit_test_user'] = new WP_User( array( 'ID' => 42, 'roles' => array( 'advit_teacher' ), 'display_name' => 'Original Name', 'user_email' => 'teacher@example.test' ) );
$GLOBALS['advit_test_user_update'] = array();
$GLOBALS['advit_test_user_meta'] = array();

function is_user_logged_in(): bool {
	return true;
}

function wp_max_upload_size(): int {
	return 4 * MB_IN_BYTES;
}

function wp_convert_hr_to_bytes( string $value ): int {
	return (int) $GLOBALS['advit_test_post_size'];
}

function size_format( int $bytes ): string {
	return number_format( $bytes / MB_IN_BYTES, 2 ) . ' MB';
}

function esc_html__( string $text, string $domain = 'default' ): string {
	return $text;
}

function esc_html( string $text ): string {
	return $text;
}

function __( string $text, string $domain = 'default' ): string {
	return $text;
}

function check_admin_referer( string $action, string $query_arg = '_wpnonce' ): void {
	if ( empty( $GLOBALS['advit_test_nonce_ok'] ) ) {
		throw new RuntimeException( 'Nonce validation reached.' );
	}
}

function wp_get_current_user() {
	return $GLOBALS['advit_test_user'];
}

function wp_check_filetype_and_ext( string $file, string $filename, array $mimes ): array {
	return array( 'type' => 'image/png', 'ext' => 'png' );
}

function media_handle_upload( string $file, int $post_id, array $post_data, array $overrides ): int {
	$GLOBALS['advit_test_upload_options'] = $overrides;
	return 77;
}

function is_wp_error( $thing ): bool {
	return false;
}

function update_user_meta( int $user_id, string $key, $value ): bool {
	$GLOBALS['advit_test_user_meta'][ $key ] = $value;
	return true;
}

function sanitize_text_field( string $value ): string {
	return trim( strip_tags( $value ) );
}

function sanitize_textarea_field( string $value ): string {
	return trim( strip_tags( $value ) );
}

function wp_unslash( $value ) {
	return is_string( $value ) ? stripslashes( $value ) : $value;
}

function wp_update_user( array $userdata ): int {
	$GLOBALS['advit_test_user_update'] = $userdata;
	$GLOBALS['advit_test_user']->display_name = $userdata['display_name'];
	return (int) $userdata['ID'];
}

function advit_audit( string $action, string $module, int $object_id, array $metadata ): void {}

function get_page_by_path( string $slug ) {
	return $GLOBALS['advit_test_pages'][ $slug ] ?? false;
}

function wp_insert_post( array $postarr, bool $wp_error = false ): int {
	$postarr['ID'] = 501;
	$GLOBALS['advit_test_pages'][ $postarr['post_name'] ] = (object) $postarr;
	return 501;
}

function flush_rewrite_rules( bool $hard = true ): void {}

function has_shortcode( string $content, string $tag ): bool {
	return false !== strpos( $content, '[' . $tag . ']' );
}

function get_permalink( $post = 0 ): string {
	return home_url( '/' . $post->post_name . '/' );
}

function wp_get_referer(): string {
	return 'https://example.test/dashboard';
}

function home_url( string $path = '/' ): string {
	return 'https://example.test' . $path;
}

function remove_query_arg( string $key, string $url ): string {
	return $url;
}

function add_query_arg( string $key, string $value, string $url ): string {
	return $url . '?' . $key . '=' . $value;
}

function wp_safe_redirect( string $url ): void {
	throw new RuntimeException( 'redirect:' . $url );
}

function wp_die( string $message, string $title = '', array $args = array() ): void {
	throw new RuntimeException( (string) ( $args['response'] ?? 500 ) . ':' . $message );
}

require_once __DIR__ . '/../includes/class-advit-portals.php';

$failures = array();
$max_size_method = new ReflectionMethod( 'Advit_Portals', 'profile_photo_max_size' );
$max_size_method->setAccessible( true );

if ( 4 * MB_IN_BYTES !== $max_size_method->invoke( null ) ) {
	$failures[] = 'profile-photo size should respect the lower server upload limit';
}

$GLOBALS['advit_test_post_size'] = 3 * MB_IN_BYTES;
if ( 3 * MB_IN_BYTES - 64 * KB_IN_BYTES !== $max_size_method->invoke( null ) ) {
	$failures[] = 'profile-photo size should leave room for multipart request overhead';
}

$GLOBALS['advit_test_post_size'] = 8 * MB_IN_BYTES;
$_POST = array();
$_SERVER['CONTENT_LENGTH'] = '6000000';
try {
	Advit_Portals::handle_upload_profile_photo();
	$failures[] = 'oversized empty POST should redirect with an upload-size error';
} catch ( RuntimeException $error ) {
	if ( 'redirect:https://example.test/dashboard?advit_profile_photo=too_large' !== $error->getMessage() ) {
		$failures[] = 'oversized POST should return to the dashboard with a size-error status';
	}
}

$_POST = array( 'action' => 'advit_portal_upload_profile_photo' );
try {
	Advit_Portals::handle_upload_profile_photo();
	$failures[] = 'oversized partial POST should redirect before nonce validation';
} catch ( RuntimeException $error ) {
	if ( 'redirect:https://example.test/dashboard?advit_profile_photo=too_large' !== $error->getMessage() ) {
		$failures[] = 'oversized partial POST should not fail with an invalid-form error';
	}
}

$_POST = array( 'advit_profile_photo_nonce' => 'present' );
$_SERVER['CONTENT_LENGTH'] = '1000';
try {
	Advit_Portals::handle_upload_profile_photo();
	$failures[] = 'non-empty POST should continue through nonce validation';
} catch ( RuntimeException $error ) {
	if ( 'Nonce validation reached.' !== $error->getMessage() ) {
		$failures[] = 'non-empty POST should not be classified as oversized';
	}
}

$_POST = array( 'advit_profile_photo_nonce' => 'valid' );
$_FILES = array(
	'profile_photo' => array(
		'error' => UPLOAD_ERR_OK,
		'size' => 1000,
		'tmp_name' => 'profile.png',
		'name' => 'profile.png',
	),
);
$_SERVER['CONTENT_LENGTH'] = '1000';
$GLOBALS['advit_test_nonce_ok'] = true;
try {
	Advit_Portals::handle_upload_profile_photo();
	$failures[] = 'successful upload should redirect after saving';
} catch ( RuntimeException $error ) {
	if ( 'redirect:https://example.test/dashboard?advit_profile_photo=uploaded' !== $error->getMessage() ) {
		$failures[] = 'valid profile photo should be uploaded and saved';
	}
}
if ( 'image/jpeg' !== $GLOBALS['advit_test_upload_options']['mimes']['jpg|jpeg|jpe'] || false !== $GLOBALS['advit_test_upload_options']['test_form'] ) {
	$failures[] = 'media upload should retain the image allowlist and bypass only its mismatched default form-action check';
}

$_POST = array(
	'advit_profile_nonce' => 'valid',
	'full_name' => 'Updated Teacher',
	'phone' => '+977 9800000000',
	'address' => 'Kathmandu',
	'user_email' => 'changed@example.test',
);
try {
	Advit_Portals::handle_save_profile();
	$failures[] = 'saved profile should redirect to the profile section';
} catch ( RuntimeException $error ) {
	if ( 'redirect:https://example.test/role-dashboard/?advit_profile_status=updated#advit-dashboard-profile' !== $error->getMessage() ) {
		$failures[] = 'valid profile details should be saved and return to My Profile';
	}
}
if (
	'Updated Teacher' !== $GLOBALS['advit_test_user_update']['display_name']
	|| '+977 9800000000' !== $GLOBALS['advit_test_user_meta']['advit_phone']
	|| 'Kathmandu' !== $GLOBALS['advit_test_user_meta']['advit_address']
	|| isset( $GLOBALS['advit_test_user_update']['user_email'] )
) {
	$failures[] = 'profile saves should update name, phone, and address without changing email';
}

if ( $failures ) {
	fwrite( STDERR, 'Failed: ' . implode( ', ', $failures ) . PHP_EOL );
	exit( 1 );
}

echo "6 profile photo and dashboard profile checks passed." . PHP_EOL;
