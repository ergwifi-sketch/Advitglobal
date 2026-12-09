<?php
/**
 * Focused tests for Reception dashboard notifications and handlers.
 *
 * Run standalone: php tests/test-reception-workspace.php
 *
 * @package Advit_EMS
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/../' );
}

class Advit_Test_Reception_Workspace_WPDB {
	public string $prefix = 'wp_';
	public string $last_error = '';
	public array $inserts = array();
	public array $messages = array();
	public int $insert_id = 0;
	public int $latest_unread_thread = 0;
	private int $next_message_id = 501;

	public function prepare( string $query, ...$args ): string {
		return $query;
	}

	public function insert( string $table, array $data, ?array $formats = null ): int {
		$this->inserts[] = array( 'table' => $table, 'data' => $data );
		if ( 'wp_advit_reception_messages' === $table ) {
			$this->insert_id = $this->next_message_id++;
			$this->messages[ $this->insert_id ] = array_merge( array( 'id' => $this->insert_id ), $data );
		}
		return 1;
	}

	public function query( string $query ): int {
		return 1;
	}

	public function get_row( string $query ) {
		if ( false !== strpos( $query, 'sender_id, subject FROM wp_advit_reception_messages' ) ) {
			return (object) array( 'id' => 501, 'sender_id' => 99, 'subject' => 'Schedule update' );
		}
		return (object) array( 'total' => 0, 'new_this_month' => 0 );
	}

	public function get_var( string $query ) {
		if ( false !== strpos( $query, 'MAX(id)' ) ) {
			return 501;
		}
		if ( false !== strpos( $query, 'SELECT thread_id' ) ) {
			return $this->latest_unread_thread;
		}
		if ( false !== strpos( $query, 'advit_reception_messages' ) ) {
			return 1;
		}
		return 0;
	}

	public function update( string $table, array $data, array $where, ?array $formats = null, ?array $where_formats = null ): int {
		if ( 'wp_advit_reception_messages' === $table && isset( $this->messages[ $where['id'] ?? 0 ] ) ) {
			$this->messages[ $where['id'] ] = array_merge( $this->messages[ $where['id'] ], $data );
		}
		return 1;
	}
}

$GLOBALS['wpdb'] = new Advit_Test_Reception_Workspace_WPDB();
$GLOBALS['advit_test_hooks'] = array();
$GLOBALS['advit_test_user'] = (object) array( 'ID' => 99, 'roles' => array( 'advit_receptionist' ) );
$GLOBALS['advit_test_media_upload_options'] = array();

class WP_Error {
	private string $message;

	public function __construct( string $code = '', string $message = '' ) {
		$this->message = $message;
	}

	public function get_error_message(): string {
		return $this->message;
	}
}

function add_action( string $hook, callable $callback ): void {
	$GLOBALS['advit_test_hooks'][ $hook ] = $callback;
}

function __( string $text, string $domain = 'default' ): string {
	return $text;
}

function current_time( string $type ): string {
	return '2026-12-03 10:00:00';
}

function get_current_user_id(): int {
	return 99;
}

function is_user_logged_in(): bool {
	return true;
}

function wp_get_current_user() {
	return $GLOBALS['advit_test_user'];
}

function current_user_can( string $capability ): bool {
	return false;
}

function get_users( array $args = array() ): array {
	if ( 'advit_receptionist' === ( $args['role'] ?? '' ) ) {
		return array( 21, 22 );
	}
	return array( 11, 12, 11 );
}

function absint( $value ): int {
	return abs( (int) $value );
}

function check_admin_referer( string $action ): void {}

function check_ajax_referer( string $action, string $query_arg = '_ajax_nonce' ): void {}

function sanitize_text_field( string $value ): string {
	return trim( strip_tags( $value ) );
}

function sanitize_textarea_field( string $value ): string {
	return trim( strip_tags( $value ) );
}

function wp_unslash( $value ) {
	return is_string( $value ) ? stripslashes( $value ) : $value;
}

function wp_max_upload_size(): int {
	return 8 * 1024 * 1024;
}

function wp_check_filetype_and_ext( string $file, string $filename, array $mimes ): array {
	$extension = strtolower( pathinfo( $filename, PATHINFO_EXTENSION ) );
	$types = array(
		'png' => 'image/png',
		'mp4' => 'video/mp4',
		'txt' => 'text/plain',
		'pdf' => 'application/pdf',
		'doc' => 'application/msword',
		'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
		'xls' => 'application/vnd.ms-excel',
		'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
		'ppt' => 'application/vnd.ms-powerpoint',
		'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
	);
	return array( 'type' => $types[ $extension ] ?? '', 'ext' => $extension );
}

function media_handle_upload( string $file, int $post_id, array $post_data = array(), array $overrides = array() ): int {
	$GLOBALS['advit_test_media_upload_options'] = $overrides;
	return 700;
}

function is_wp_error( $thing ): bool {
	return $thing instanceof WP_Error;
}

function esc_html__( string $text, string $domain = 'default' ): string {
	return $text;
}

function wp_die( string $message, string $title = '', array $args = array() ): void {
	throw new RuntimeException( (string) ( $args['response'] ?? 500 ) . ':' . $message );
}

function home_url( string $path = '/' ): string {
	return 'https://example.test' . $path;
}

function get_page_by_path( string $slug ) {
	return false;
}

function wp_get_referer(): string {
	return 'https://example.test/role-dashboard/';
}

function wp_validate_redirect( string $location, string $fallback = '' ): string {
	return 0 === strpos( $location, 'https://example.test/' ) ? $location : $fallback;
}

function remove_query_arg( $keys, string $url ): string {
	return $url;
}

function add_query_arg( $args, string $url ): string {
	return $url . '?' . http_build_query( (array) $args );
}

function wp_safe_redirect( string $url ): void {
	throw new RuntimeException( 'redirect:' . $url );
}

function wp_send_json_success( array $response ): void {
	$GLOBALS['advit_test_live_response'] = $response;
	throw new RuntimeException( 'json-response' );
}

function advit_audit( string $action, string $module, int $object_id, array $metadata = array() ): void {}

function sanitize_key( string $value ): string {
	return strtolower( preg_replace( '/[^a-z0-9_\-]/', '', $value ) );
}

if ( ! function_exists( 'mb_substr' ) ) {
	function mb_substr( string $value, int $start, ?int $length = null ): string {
		return null === $length ? substr( $value, $start ) : substr( $value, $start, $length );
	}
}

require_once __DIR__ . '/../includes/class-advit-reception-workspace.php';
Advit_Reception_Workspace::init();

$failures = array();
$expected_hooks = array(
	'admin_post_advit_reception_daily_save',
	'admin_post_advit_reception_message_send',
	'admin_post_advit_reception_message_reply',
);
foreach ( $expected_hooks as $hook ) {
	if ( ! isset( $GLOBALS['advit_test_hooks'][ $hook ] ) ) {
		$failures[] = 'Reception workspace must register all dashboard form handlers';
		break;
	}
}

Advit_Reception_Workspace::notify_super_admins_new_inquiry( 'Asha Rai', 'IELTS' );
$notifications = $GLOBALS['wpdb']->inserts;
if (
	2 !== count( $notifications )
	|| 'wp_advit_notifications' !== $notifications[0]['table']
	|| array( 11, 12 ) !== array_column( array_column( $notifications, 'data' ), 'user_id' )
	|| 'reception_inquiry' !== $notifications[0]['data']['type']
	|| false === strpos( $notifications[0]['data']['link'], 'advit-dashboard-inquiries' )
	|| false === strpos( $notifications[0]['data']['message'], 'Asha Rai' )
	|| 0 !== (int) $notifications[0]['data']['is_read']
) {
	$failures[] = 'A new Reception inquiry should create one unread in-dashboard notification per distinct Super Admin';
}

Advit_Reception_Workspace::notify_super_admins_new_event_booking( 'Guest Student', 'IELTS mock test · 2026-12-10' );
Advit_Reception_Workspace::notify_super_admins_new_public_booking( 'Visitor Student', 'Official IELTS exam-date assistance · 2026-12-10 10:00' );
$booking_notifications = array_slice( $GLOBALS['wpdb']->inserts, 2 );
if (
	4 !== count( $booking_notifications )
	|| array( 11, 12, 11, 12 ) !== array_column( array_column( $booking_notifications, 'data' ), 'user_id' )
	|| 'event_booking' !== $booking_notifications[0]['data']['type']
	|| false === strpos( $booking_notifications[0]['data']['link'], 'advit-dashboard-event-bookings' )
	|| false === strpos( $booking_notifications[0]['data']['message'], 'Guest Student' )
	|| 'public_booking' !== $booking_notifications[2]['data']['type']
	|| false === strpos( $booking_notifications[2]['data']['link'], 'advit-dashboard-public-bookings' )
	|| false === strpos( $booking_notifications[2]['data']['message'], 'Visitor Student' )
) {
	$failures[] = 'New public and event booking requests should create unread Super Admin alerts that link to the correct dashboard sections';
}

Advit_Reception_Workspace::notify_super_admins_new_website_request( 'Website Visitor', 'PTE', 'inquiry', 'Home page' );
$website_request_notifications = array_slice( $GLOBALS['wpdb']->inserts, 6 );
if (
	4 !== count( $website_request_notifications )
	|| array( 11, 12, 21, 22 ) !== array_column( array_column( $website_request_notifications, 'data' ), 'user_id' )
	|| 'reception_inquiry' !== $website_request_notifications[0]['data']['type']
	|| false === strpos( $website_request_notifications[2]['data']['message'], 'Website Visitor' )
	|| false === strpos( $website_request_notifications[2]['data']['link'], 'advit-dashboard-inquiries' )
) {
	$failures[] = 'Public website requests should notify both Super Admin and Reception accounts';
}

$_POST = array(
	'subject' => 'Schedule update',
	'message' => 'Please confirm tomorrow’s class schedule.',
);
$_FILES = array(
	'attachment' => array(
		'name' => 'schedule.mp4',
		'type' => 'video/mp4',
		'tmp_name' => 'schedule.mp4',
		'error' => UPLOAD_ERR_OK,
		'size' => 1024,
	),
);
try {
	Advit_Reception_Workspace::handle_message_send();
	$failures[] = 'sending a Reception message should redirect to its saved conversation';
} catch ( RuntimeException $error ) {
	if ( 'redirect:https://example.test/role-dashboard/?advit_message_notice=sent&advit_message_thread=501#advit-dashboard-messages' !== $error->getMessage() ) {
		$failures[] = 'a saved message should return to its conversation history with a sent status';
	}
}
$sent_message = $GLOBALS['wpdb']->messages[501] ?? array();
if (
	501 !== (int) ( $sent_message['thread_id'] ?? 0 )
	|| 99 !== (int) ( $sent_message['sender_id'] ?? 0 )
	|| 0 !== (int) ( $sent_message['recipient_id'] ?? -1 )
	|| 'Please confirm tomorrow’s class schedule.' !== (string) ( $sent_message['message'] ?? '' )
	|| 700 !== (int) ( $sent_message['attachment_id'] ?? 0 )
	|| false !== ( $GLOBALS['advit_test_media_upload_options']['test_form'] ?? true )
	|| ! isset( $GLOBALS['advit_test_media_upload_options']['mimes']['mp4|m4v'] )
) {
	$failures[] = 'Reception messages and approved video attachments should be saved to a conversation without requiring upload_files';
}

$GLOBALS['advit_test_user']->roles = array( 'advit_super_admin' );
$_POST = array( 'thread_id' => '501', 'message' => '' );
$_FILES = array(
	'attachment' => array(
		'name' => 'admission-details.pdf',
		'type' => 'application/pdf',
		'tmp_name' => 'admission-details.pdf',
		'error' => UPLOAD_ERR_OK,
		'size' => 2048,
	),
);
try {
	Advit_Reception_Workspace::handle_message_reply();
	$failures[] = 'Super Admin document reply should redirect after sending';
} catch ( RuntimeException $error ) {
	if ( 'redirect:https://example.test/role-dashboard/?advit_message_notice=sent&advit_message_thread=501#advit-dashboard-messages' !== $error->getMessage() ) {
		$failures[] = 'Super Admin document reply should return to its saved conversation';
	}
}
$document_reply = $GLOBALS['wpdb']->messages[502] ?? array();
if (
	99 !== (int) ( $document_reply['sender_id'] ?? 0 )
	|| 700 !== (int) ( $document_reply['attachment_id'] ?? 0 )
	|| ! isset( $GLOBALS['advit_test_media_upload_options']['mimes']['pdf'] )
) {
	$failures[] = 'Super Admin should be able to send a PDF attachment without a message body';
}

$attachment_method = new ReflectionMethod( Advit_Reception_Workspace::class, 'handle_message_attachment' );
$attachment_method->setAccessible( true );
foreach (
	array(
		'doc' => 'application/msword',
		'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
		'xls' => 'application/vnd.ms-excel',
		'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
		'ppt' => 'application/vnd.ms-powerpoint',
		'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
	) as $extension => $mime
) {
	$_FILES['attachment']['name'] = 'document.' . $extension;
	$_FILES['attachment']['type'] = $mime;
	if ( 700 !== $attachment_method->invoke( null ) || ! isset( $GLOBALS['advit_test_media_upload_options']['mimes'][ $extension ] ) ) {
		$failures[] = 'Message uploads should allow Office file type .' . $extension;
	}
}
$_FILES['attachment']['name'] = 'program.exe';
if ( ! is_wp_error( $attachment_method->invoke( null ) ) ) {
	$failures[] = 'Message uploads should reject executable attachments';
}

$GLOBALS['wpdb']->latest_unread_thread = 501;
try {
	Advit_Reception_Workspace::handle_live_status();
	$failures[] = 'live message status should return its thread details';
} catch ( RuntimeException $error ) {
	if ( 'json-response' !== $error->getMessage() ) {
		$failures[] = 'live message status should return a JSON response';
	}
}
if (
	'501' !== (string) ( $GLOBALS['advit_test_live_response']['latest_message'] ?? '' )
	|| 501 !== (int) ( $GLOBALS['advit_test_live_response']['latest_unread_thread'] ?? 0 )
) {
	$failures[] = 'live updates should identify the latest unread conversation for the current recipient';
}

if ( $failures ) {
	fwrite( STDERR, 'Failed: ' . implode( '; ', $failures ) . PHP_EOL );
	exit( 1 );
}

echo "Reception workspace checks passed." . PHP_EOL;
