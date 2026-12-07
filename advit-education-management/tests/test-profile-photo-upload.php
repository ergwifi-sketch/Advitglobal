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
$GLOBALS['advit_test_upload_attachment_id'] = 77;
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
$GLOBALS['advit_test_post_meta'] = array();
$GLOBALS['advit_test_attachments'] = array(
	88 => array( 'post_type' => 'attachment', 'mime' => 'image/jpeg' ),
	89 => array( 'post_type' => 'attachment', 'mime' => 'image/svg+xml' ),
);
$GLOBALS['advit_test_deleted_attachments'] = array();

class Advit_Test_Profile_WPDB {
	public string $prefix = 'wp_';
	public string $last_error = '';
	public string $last_query = '';
	public array $updates = array();
	public string $student_address = '';
	public bool $fail_student_address_update = false;
	public int $student_photo = 0;
	public bool $fail_student_photo_update = false;
	public bool $student_phone_queried = false;

	public function prepare( string $query, ...$args ): string {
		return $query;
	}

	public function get_row( string $query ) {
		$this->last_query = $query;
		if ( false !== strpos( $query, 'SELECT id, phone' ) ) {
			$this->student_phone_queried = true;
		}
		if ( false !== strpos( $query, 'SELECT id, address' ) ) {
			return (object) array( 'id' => 12, 'address' => $this->student_address );
		}
		return (object) array( 'id' => 12, 'phone' => '9800000000' );
	}

	public function get_var( string $query ) {
		if ( false !== strpos( $query, 'SELECT profile_picture' ) ) {
			return $this->student_photo;
		}
		return 0;
	}

	public function update( string $table, array $data, array $where, array $formats = array(), array $where_formats = array() ): int {
		$this->updates[] = array( 'table' => $table, 'data' => $data, 'where' => $where );
		if ( isset( $data['profile_picture'] ) && $this->fail_student_photo_update ) {
			return 0;
		}
		if ( isset( $data['address'] ) && $this->fail_student_address_update ) {
			return 0;
		}
		if ( isset( $data['profile_picture'] ) ) {
			$this->student_photo = (int) $data['profile_picture'];
		}
		if ( isset( $data['address'] ) ) {
			$this->student_address = (string) $data['address'];
		}
		return 1;
	}
}

$GLOBALS['wpdb'] = new Advit_Test_Profile_WPDB();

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

function current_user_can( string $capability ): bool {
	return 'upload_files' === $capability;
}

function absint( $value ): int {
	return abs( (int) $value );
}

function wp_check_filetype_and_ext( string $file, string $filename, array $mimes ): array {
	return array( 'type' => 'image/png', 'ext' => 'png' );
}

function media_handle_upload( string $file, int $post_id, array $post_data, array $overrides ): int {
	$GLOBALS['advit_test_upload_options'] = $overrides;
	return (int) $GLOBALS['advit_test_upload_attachment_id'];
}

function is_wp_error( $thing ): bool {
	return false;
}

function get_post( int $post_id ) {
	$attachment = $GLOBALS['advit_test_attachments'][ $post_id ] ?? null;
	return $attachment ? (object) array( 'post_type' => $attachment['post_type'] ) : null;
}

function get_post_mime_type( int $post_id ): string {
	return (string) ( $GLOBALS['advit_test_attachments'][ $post_id ]['mime'] ?? '' );
}

function update_post_meta( int $post_id, string $key, $value ): bool {
	$GLOBALS['advit_test_post_meta'][ $post_id ][ $key ] = $value;
	return true;
}

function get_post_meta( int $post_id, string $key, bool $single = false ) {
	return $GLOBALS['advit_test_post_meta'][ $post_id ][ $key ] ?? '';
}

function wp_delete_attachment( int $post_id, bool $force_delete = false ): bool {
	$GLOBALS['advit_test_deleted_attachments'][] = $post_id;
	return true;
}

function update_user_meta( int $user_id, string $key, $value ): bool {
	if ( isset( $GLOBALS['advit_test_user_meta'][ $key ] ) && $GLOBALS['advit_test_user_meta'][ $key ] === $value ) {
		return false;
	}
	$GLOBALS['advit_test_user_meta'][ $key ] = $value;
	return true;
}

function get_user_meta( int $user_id, string $key, bool $single = false ) {
	return $GLOBALS['advit_test_user_meta'][ $key ] ?? '';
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

function wp_update_post( array $postarr, bool $wp_error = false ): int {
	return (int) ( $postarr['ID'] ?? 0 );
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

function current_time( string $type ): string {
	return '2026-12-07 12:00:00';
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
	'advit_profile_photo_nonce' => 'valid',
	'profile_photo_id' => '88',
);
$_FILES = array( 'profile_photo' => array( 'error' => UPLOAD_ERR_NO_FILE ) );
try {
	Advit_Portals::handle_upload_profile_photo();
	$failures[] = 'Media Library selection should redirect after saving';
} catch ( RuntimeException $error ) {
	if ( 'redirect:https://example.test/dashboard?advit_profile_photo=uploaded' !== $error->getMessage() ) {
		$failures[] = 'an allowed Media Library image should be saved as the profile photo';
	}
}
if ( 88 !== (int) $GLOBALS['advit_test_user_meta']['advit_profile_photo_id'] || array( 77 ) !== $GLOBALS['advit_test_deleted_attachments'] ) {
	$failures[] = 'Media Library photo selection should persist and only remove the replaced owned upload';
}

$_POST['profile_photo_id'] = '89';
try {
	Advit_Portals::handle_upload_profile_photo();
	$failures[] = 'unsupported Media Library image should be rejected';
} catch ( RuntimeException $error ) {
	if ( '415:Choose an existing JPG, PNG, or WebP image from the Media Library.' !== $error->getMessage() ) {
		$failures[] = 'unsupported Media Library image should return a clear file-type error';
	}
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
	if ( 'redirect:https://example.test/role-dashboard/?advit_profile_status=phone_pending#advit-dashboard-profile' !== $error->getMessage() ) {
		$failures[] = 'phone changes should remain pending and return to My Profile';
	}
}
if (
	'Updated Teacher' !== $GLOBALS['advit_test_user_update']['display_name']
	|| 'Kathmandu' !== $GLOBALS['advit_test_user_meta']['advit_address']
	|| isset( $GLOBALS['advit_test_user_update']['user_email'] )
	|| '+977 9800000000' !== ( $GLOBALS['advit_test_user_meta']['advit_pending_phone'] ?? '' )
) {
	$failures[] = 'profile saves should update name and address immediately, while queueing phone changes for verification';
}

$_POST['full_name'] = 'Updated Teacher Again';
$_POST['address'] = 'Pokhara, Nepal';
try {
	Advit_Portals::handle_save_profile();
	$failures[] = 'editing a saved profile should redirect back to My Profile';
} catch ( RuntimeException $error ) {
	if ( 'redirect:https://example.test/role-dashboard/?advit_profile_status=phone_pending#advit-dashboard-profile' !== $error->getMessage() ) {
		$failures[] = 'editing an existing profile should complete and keep the pending-phone notice';
	}
}
if ( 'Pokhara, Nepal' !== $GLOBALS['advit_test_user_meta']['advit_address'] ) {
	$failures[] = 'a later profile edit should replace the previously saved address';
}

$GLOBALS['advit_test_user']->roles = array( 'advit_student' );
unset( $GLOBALS['advit_test_user_meta']['advit_pending_phone'] );
$_POST = array( 'advit_profile_photo_nonce' => 'valid' );
$_FILES = array(
	'profile_photo' => array(
		'error' => UPLOAD_ERR_OK,
		'size' => 1000,
		'tmp_name' => 'student-profile.png',
		'name' => 'student-profile.png',
	),
);
try {
	Advit_Portals::handle_upload_profile_photo();
	$failures[] = 'student photo upload should redirect after saving';
} catch ( RuntimeException $error ) {
	if ( 'redirect:https://example.test/dashboard?advit_profile_photo=uploaded' !== $error->getMessage() ) {
		$failures[] = 'student photo upload should save to the student record';
	}
}
$student_photo_saved = false;
foreach ( $GLOBALS['wpdb']->updates as $student_update ) {
	if ( isset( $student_update['data']['profile_picture'] ) && 77 === $student_update['data']['profile_picture'] ) {
		$student_photo_saved = true;
	}
}
if ( ! $student_photo_saved ) {
	$failures[] = 'student profile photo should update the dashboard student record';
}
if ( 77 !== $GLOBALS['wpdb']->student_photo ) {
	$failures[] = 'student photo upload should be verified against the saved student record';
}

$GLOBALS['wpdb']->fail_student_photo_update = true;
$GLOBALS['advit_test_upload_attachment_id'] = 78;
$_POST = array( 'advit_profile_photo_nonce' => 'valid' );
$_FILES = array(
	'profile_photo' => array(
		'error' => UPLOAD_ERR_OK,
		'size' => 1000,
		'tmp_name' => 'student-profile-retry.png',
		'name' => 'student-profile-retry.png',
	),
);
try {
	Advit_Portals::handle_upload_profile_photo();
	$failures[] = 'a student photo that fails database verification should not report success';
} catch ( RuntimeException $error ) {
	if ( '500:Your profile photo could not be saved to the student record. Please try again or contact the ADVIT office.' !== $error->getMessage() ) {
		$failures[] = 'a failed student photo update should return a clear save error';
	}
}
if ( 77 !== $GLOBALS['wpdb']->student_photo || ! in_array( 78, $GLOBALS['advit_test_deleted_attachments'], true ) ) {
	$failures[] = 'a failed student photo update should preserve the saved photo and remove the unsaved upload';
}
$GLOBALS['wpdb']->fail_student_photo_update = false;

$_POST = array(
	'advit_profile_nonce' => 'valid',
	'full_name' => 'Student Name',
	'phone' => '9800000000',
	'address' => 'Lalitpur',
);
try {
	Advit_Portals::handle_save_profile();
	$failures[] = 'student profile should redirect after saving';
} catch ( RuntimeException $error ) {
	if ( 'redirect:https://example.test/student-dashboard/?advit_profile_status=updated#advit-dashboard-profile' !== $error->getMessage() ) {
		$failures[] = 'an unchanged student phone should not trigger phone verification';
	}
}
$student_address_saved = false;
foreach ( $GLOBALS['wpdb']->updates as $student_update ) {
	if ( isset( $student_update['data']['address'] ) && 'Lalitpur' === $student_update['data']['address'] ) {
		$student_address_saved = true;
	}
}
if (
	'9800000000' !== $GLOBALS['advit_test_user_meta']['advit_phone']
	|| ! $student_address_saved
	|| 'Lalitpur' !== $GLOBALS['wpdb']->student_address
	|| ! $GLOBALS['wpdb']->student_phone_queried
) {
	$failures[] = 'student profile edits should update student-table data and compare the saved phone number';
}

$GLOBALS['wpdb']->fail_student_address_update = true;
$_POST['full_name'] = 'Student Name After Failed Save';
$_POST['address'] = 'Pokhara';
try {
	Advit_Portals::handle_save_profile();
	$failures[] = 'a student address that fails database verification should not report success';
} catch ( RuntimeException $error ) {
	if ( 'redirect:https://example.test/student-dashboard/?advit_profile_status=error#advit-dashboard-profile' !== $error->getMessage() ) {
		$failures[] = 'a failed student address update should return an explicit error status';
	}
}
if ( 'Lalitpur' !== $GLOBALS['wpdb']->student_address ) {
	$failures[] = 'a failed student address update should leave the previously saved address intact';
}

if ( $failures ) {
	fwrite( STDERR, 'Failed: ' . implode( ', ', $failures ) . PHP_EOL );
	exit( 1 );
}

echo "Profile photo and dashboard profile checks passed." . PHP_EOL;
