<?php
/**
 * Focused tests for copying public requests into the Reception tracker.
 *
 * Run standalone: php tests/test-reception-public-inquiry.php
 *
 * @package Advit_EMS
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/../' );
}
if ( ! defined( 'MINUTE_IN_SECONDS' ) ) {
	define( 'MINUTE_IN_SECONDS', 60 );
}

class WP_Error {
}

class Advit_Test_Reception_Public_Inquiry_WPDB {
	public string $prefix = 'wp_';
	public string $last_error = '';
	public int $insert_id = 0;
	public bool $fail_reception = false;
	public array $inserts = array();

	public function insert( string $table, array $data, ?array $formats = null ): int|false {
		if ( $this->fail_reception && 'wp_advit_reception_inquiries' === $table ) {
			$this->last_error = 'Test database error';
			return false;
		}

		$this->inserts[] = array( 'table' => $table, 'data' => $data );
		$this->insert_id = count( $this->inserts );
		return 1;
	}
}

$GLOBALS['wpdb'] = new Advit_Test_Reception_Public_Inquiry_WPDB();
$GLOBALS['advit_test_user_id'] = 0;

function __( string $text, string $domain = 'default' ): string {
	return $text;
}

if ( ! function_exists( 'mb_substr' ) ) {
	function mb_substr( string $value, int $start, ?int $length = null ): string {
		return null === $length ? substr( $value, $start ) : substr( $value, $start, $length );
	}
}

function sanitize_text_field( string $value ): string {
	return trim( strip_tags( $value ) );
}

function sanitize_textarea_field( string $value ): string {
	return trim( strip_tags( $value ) );
}

function sanitize_email( string $value ): string {
	return trim( $value );
}

function sanitize_key( string $value ): string {
	return strtolower( preg_replace( '/[^a-z0-9_\-]/', '', $value ) );
}

function current_time( string $type ): string {
	return 'Y-m-d' === $type ? '2026-12-03' : '2026-12-03 10:00:00';
}

function get_current_user_id(): int {
	return $GLOBALS['advit_test_user_id'];
}

function get_users( array $args = array() ): array {
	if ( 'advit_receptionist' === ( $args['role'] ?? '' ) ) {
		return array( 21, 21 );
	}
	return array( 11, 12, 11 );
}

function absint( $value ): int {
	return abs( (int) $value );
}

function advit_audit( string $action, string $module, int $record_id, array $details = array() ): void {
	$GLOBALS['advit_test_audit'][] = array( $action, $module, $record_id, $details );
}

function is_wp_error( $value ): bool {
	return $value instanceof WP_Error;
}

function is_email( string $value ): bool {
	return false !== filter_var( $value, FILTER_VALIDATE_EMAIL );
}

function get_transient( string $key ): int {
	return 0;
}

function set_transient( string $key, int $value, int $expiration ): bool {
	return true;
}

function wp_salt( string $scheme = 'auth' ): string {
	return 'test-salt';
}

require_once __DIR__ . '/../includes/class-advit-reception-workspace.php';
require_once __DIR__ . '/../includes/class-advit-reception-inquiries.php';
require_once __DIR__ . '/../includes/class-advit-inquiries.php';

$failures = array();
$saved = Advit_Reception_Inquiries::import_website_request(
	array(
		'inquiry_type' => 'admission',
		'full_name' => 'Website Visitor',
		'email' => 'visitor@example.test',
		'phone' => '+977 9800000000',
		'course_interest' => 'IELTS Academic',
		'target_country' => 'Australia',
		'preferred_mode' => 'Live Online',
		'message' => 'Please contact me about the next intake.',
		'source_page' => 'pte-preparation',
	)
);
$saved_inquiry = $GLOBALS['wpdb']->inserts[0]['data'] ?? array();
$notifications = array_slice( $GLOBALS['wpdb']->inserts, 1 );
$notification_recipients = array_column( array_column( $notifications, 'data' ), 'user_id' );
if (
	! $saved
	|| 'website' !== ( $saved_inquiry['source'] ?? '' )
	|| 'online' !== ( $saved_inquiry['class_mode'] ?? '' )
	|| 0 !== ( $saved_inquiry['created_by'] ?? -1 )
	|| false === strpos( (string) ( $saved_inquiry['remarks'] ?? '' ), 'Please contact me' )
	|| 3 !== count( $notifications )
	|| array( 11, 12, 21 ) !== $notification_recipients
	|| 'reception_inquiry' !== ( $notifications[0]['data']['type'] ?? '' )
	|| false === strpos( (string) ( $notifications[0]['data']['message'] ?? '' ), 'Website Visitor' )
) {
	$failures[] = 'A guest website request should create a Reception lead and notify Reception and each distinct Super Admin';
}

$GLOBALS['wpdb']->inserts = array();
$GLOBALS['wpdb']->fail_reception = true;
if ( Advit_Reception_Inquiries::import_website_request( array( 'full_name' => 'Database Failure' ) ) ) {
	$failures[] = 'A Reception database error must be reported as a failed import';
}
if ( $GLOBALS['wpdb']->inserts ) {
	$failures[] = 'Super Admins must not be notified when the Reception record was not saved';
}

$GLOBALS['wpdb']->fail_reception = false;
$GLOBALS['wpdb']->inserts = array();
$public_id = Advit_Inquiries::create(
	array(
		'inquiry_type' => 'inquiry',
		'full_name' => 'Public Form Visitor',
		'email' => 'public@example.test',
		'course_interest' => 'PTE Academic',
		'source_page' => 'pte-preparation',
	)
);
$public_record = $GLOBALS['wpdb']->inserts[0] ?? array();
$reception_record = $GLOBALS['wpdb']->inserts[1] ?? array();
if (
	! is_int( $public_id )
	|| 'wp_advit_inquiries' !== ( $public_record['table'] ?? '' )
	|| 'wp_advit_reception_inquiries' !== ( $reception_record['table'] ?? '' )
	|| 'Public Form Visitor' !== ( $reception_record['data']['full_name'] ?? '' )
	|| false === strpos( (string) ( $reception_record['data']['remarks'] ?? '' ), 'pte-preparation' )
	|| 5 !== count( $GLOBALS['wpdb']->inserts )
) {
	$failures[] = 'Saving a public web inquiry should also create its Reception record and notify Reception and Super Admins';
}

if ( $failures ) {
	fwrite( STDERR, 'Failed: ' . implode( '; ', $failures ) . PHP_EOL );
	exit( 1 );
}

echo "Reception public inquiry checks passed." . PHP_EOL;
