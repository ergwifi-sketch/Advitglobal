<?php
/**
 * Focused tests for Student QR Payment thumbnail persistence and ON/OFF controls.
 *
 * Run standalone: php advit-education-management/tests/test-student-qr-settings.php
 *
 * @package Advit_EMS
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/../../' );
}

class Advit_Test_Redirect extends RuntimeException {}
class Advit_Test_Die extends RuntimeException {
	public int $status;
	public function __construct( string $msg, int $status = 400 ) {
		parent::__construct( $msg );
		$this->status = $status;
	}
}

$GLOBALS['advit_test_options'] = array();
$GLOBALS['advit_test_audits'] = array();
$GLOBALS['advit_test_attachments'] = array(
	55 => array( 'mime' => 'image/png', 'is_image' => true, 'url' => 'https://example.test/uploads/qr.png', 'thumb' => 'https://example.test/uploads/qr-300x300.png' ),
	66 => array( 'mime' => 'image/svg+xml', 'is_image' => true, 'url' => 'https://example.test/uploads/bad.svg', 'thumb' => 'https://example.test/uploads/bad.svg' ),
);

function __( string $text, string $domain = 'default' ): string { return $text; }
function esc_html__( string $text, string $domain = 'default' ): string { return $text; }
function esc_html( string $text ): string { return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' ); }
function sanitize_text_field( string $v ): string { return trim( strip_tags( $v ) ); }
function sanitize_textarea_field( string $v ): string { return trim( strip_tags( $v ) ); }
function esc_url_raw( string $url, array $protocols = array( 'http', 'https' ) ): string {
	$url = trim( $url );
	if ( '' === $url ) return '';
	$scheme = strtolower( (string) parse_url( $url, PHP_URL_SCHEME ) );
	return in_array( $scheme, $protocols, true ) ? $url : '';
}
function absint( $v ): int { return abs( (int) $v ); }
function wp_unslash( $v ) { return $v; }
function current_user_can( string $cap ): bool { return true; }
function check_admin_referer( string $action ): bool { return true; }
function get_option( string $key, $default = false ) { return $GLOBALS['advit_test_options'][ $key ] ?? $default; }
function update_option( string $key, $val, $autoload = null ): bool { $GLOBALS['advit_test_options'][ $key ] = $val; return true; }
function admin_url( string $path = '' ): string { return 'https://example.test/wp-admin/' . ltrim( $path, '/' ); }
function add_query_arg( string $k, string $v, string $u ): string { return $u . ( str_contains( $u, '?' ) ? '&' : '?' ) . rawurlencode( $k ) . '=' . rawurlencode( $v ); }
function wp_safe_redirect( string $url ): void { throw new Advit_Test_Redirect( $url ); }
function wp_die( string $msg = '', string $title = '', array $args = array() ): void { throw new Advit_Test_Die( $msg, (int) ( $args['response'] ?? 500 ) ); }
function get_post_mime_type( int $id ): string { return $GLOBALS['advit_test_attachments'][ $id ]['mime'] ?? ''; }
function wp_attachment_is_image( int $id ): bool { return ! empty( $GLOBALS['advit_test_attachments'][ $id ]['is_image'] ); }
function wp_get_attachment_url( int $id ) { return $GLOBALS['advit_test_attachments'][ $id ]['url'] ?? false; }
function wp_get_attachment_image_url( int $id, string $size = 'thumbnail' ) { return $GLOBALS['advit_test_attachments'][ $id ]['thumb'] ?? false; }
function advit_audit( string $action, string $module, int $id = 0, array $diff = array() ): void { $GLOBALS['advit_test_audits'][] = compact( 'action', 'module', 'id', 'diff' ); }

require_once __DIR__ . '/../includes/payments/class-advit-student-payments.php';

$failures = array();

// 1. Legacy option without granular toggles defaults them ON.
$GLOBALS['advit_test_options']['advit_student_payment_settings'] = array(
	'enabled'      => true,
	'qr_image_url' => 'https://example.test/legacy-qr.png',
);
$legacy = Advit_Student_Payments::get_settings_for_student();
if ( ! $legacy['enabled'] || ! $legacy['show_student_qr'] || ! $legacy['show_voucher_qr'] || ! $legacy['show_booking_qr'] ) {
	$failures[] = 'legacy QR settings should default per-area toggles to enabled';
}

// 2. Saving valid attachment ID resolves URL and persists toggles + thumbnail ID.
$_POST = array(
	'enabled'         => '1',
	'show_student_qr' => '1',
	'show_booking_qr' => '1',
	// show_voucher_qr intentionally omitted (OFF)
	'qr_image_id'     => '55',
	'qr_image_url'    => '',
	'account_name'    => 'ADVIT Global Education',
	'instructions'    => 'Scan and submit reference',
);
try {
	Advit_Student_Payments::handle_save_settings();
	$failures[] = 'handle_save_settings should redirect after save';
} catch ( Advit_Test_Redirect $e ) {
	if ( ! str_contains( $e->getMessage(), 'payment_reviewed=saved' ) ) {
		$failures[] = 'save redirect should confirm saved status';
	}
}
$saved = Advit_Student_Payments::get_settings_for_student();
if ( 55 !== $saved['qr_image_id'] || 'https://example.test/uploads/qr.png' !== $saved['qr_image_url'] ) {
	$failures[] = 'saving attachment ID should persist qr_image_id and auto-resolve qr_image_url';
}
if ( ! $saved['enabled'] || ! $saved['show_student_qr'] || $saved['show_voucher_qr'] || ! $saved['show_booking_qr'] ) {
	$failures[] = 'granular QR ON/OFF switches should persist independently';
}
$preview_method = new ReflectionMethod( Advit_Student_Payments::class, 'resolve_qr_preview_url' );
$preview_method->setAccessible( true );
if ( 'https://example.test/uploads/qr-300x300.png' !== $preview_method->invoke( null, $saved ) ) {
	$failures[] = 'preview helper should return saved attachment thumbnail URL';
}

// 3. SVG attachment ID must be rejected.
$_POST = array(
	'qr_image_id'  => '66',
	'qr_image_url' => '',
);
try {
	Advit_Student_Payments::handle_save_settings();
	$failures[] = 'SVG QR attachment must be rejected';
} catch ( Advit_Test_Die $e ) {
	if ( 400 !== $e->status ) {
		$failures[] = 'SVG rejection should return HTTP 400';
	}
}

// 4. Master OFF toggle persists properly.
$_POST = array(
	'qr_image_id'  => '55',
	'qr_image_url' => 'https://example.test/uploads/qr.png',
	'account_name' => 'ADVIT',
);
try {
	Advit_Student_Payments::handle_save_settings();
} catch ( Advit_Test_Redirect $e ) {}
$off = Advit_Student_Payments::get_settings_for_student();
if ( $off['enabled'] || $off['show_student_qr'] || $off['show_voucher_qr'] || $off['show_booking_qr'] ) {
	$failures[] = 'unchecked QR toggles must save as false';
}

if ( $failures ) {
	fwrite( STDERR, 'FAILED: ' . implode( '; ', $failures ) . PHP_EOL );
	exit( 1 );
}

echo "Student QR settings & thumbnail persistence checks passed." . PHP_EOL;
