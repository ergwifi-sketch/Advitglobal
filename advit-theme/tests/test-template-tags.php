<?php
/**
 * Focused tests for safe homepage headings and Google Maps URL normalization.
 *
 * Run standalone: php advit-theme/tests/test-template-tags.php
 *
 * @package Advit_Theme
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/../../' );
}

function esc_attr( string $value ): string {
	return htmlspecialchars( $value, ENT_QUOTES, 'UTF-8' );
}

function esc_html( string $value ): string {
	return htmlspecialchars( $value, ENT_QUOTES, 'UTF-8' );
}

function esc_url( string $url ): string {
	return filter_var( $url, FILTER_SANITIZE_URL ) ?: '';
}

function wp_strip_all_tags( string $text ): string {
	return strip_tags( $text );
}

function sanitize_hex_color( string $color ): ?string {
	return preg_match( '/^#[a-fA-F0-9]{6}$/', $color ) ? $color : null;
}

function __( string $text, string $domain = '' ): string {
	return $text;
}

function sanitize_key( string $key ): string {
	return strtolower( preg_replace( '/[^a-z0-9_\-]/', '', $key ) );
}

function advit_get_page_content( string $page_key ): array {
	return $GLOBALS['advit_test_pages'][ $page_key ] ?? array();
}

function add_query_arg( string $key, string $value, string $url ): string {
	$separator = false === strpos( $url, '?' ) ? '?' : '&';
	return $url . $separator . rawurlencode( $key ) . '=' . rawurlencode( $value );
}

require_once __DIR__ . '/../inc/template-tags.php';

$failures = array();
$timezone = new DateTimeZone( 'Asia/Kathmandu' );
$GLOBALS['advit_test_pages'] = array(
	'pte' => array(
		'class_start_enabled' => true,
		'class_start_at' => '2026-03-01T10:00',
		'class_start_title' => 'PTE Physical Batch',
		'class_start_mode' => 'physical',
	),
	'ielts' => array(
		'class_start_enabled' => true,
		'class_start_at' => '2026-02-01T08:30',
		'class_start_title' => 'IELTS Online Batch',
		'class_start_mode' => 'online',
	),
);
$upcoming_class = advit_theme_get_next_class_schedule( new DateTimeImmutable( '2026-01-01T00:00:00', $timezone ) );
if (
	! is_array( $upcoming_class )
	|| 'IELTS' !== $upcoming_class['course']
	|| 'IELTS Online Batch' !== $upcoming_class['title']
	|| 'Online class' !== $upcoming_class['mode']
	|| '2026-02-01T08:30' !== $upcoming_class['start']->format( 'Y-m-d\TH:i' )
) {
	$failures[] = 'homepage countdown should use the nearest enabled future course schedule and its class type';
}

$GLOBALS['advit_test_pages']['pte']['class_start_at'] = '2025-12-01T10:00';
$GLOBALS['advit_test_pages']['ielts']['class_start_at'] = 'not-a-date';
if ( null !== advit_theme_get_next_class_schedule( new DateTimeImmutable( '2026-01-01T00:00:00', $timezone ) ) ) {
	$failures[] = 'homepage countdown should ignore past and invalid class schedules';
}

$numbers = advit_theme_normalize_whatsapp_numbers( array( '+977 980-123-4567', '9779801234567', '', '  ' ) );
if ( array( '9779801234567' ) !== $numbers ) {
	$failures[] = 'WhatsApp numbers should normalize and deduplicate by international digits';
}

$chat_url = advit_theme_get_whatsapp_chat_url( '+977 980-123-4567', 'I need help' );
if ( 'https://wa.me/9779801234567?text=I%20need%20help' !== $chat_url ) {
	$failures[] = 'WhatsApp chat links should use the normalized number and encode the message';
}

if ( '' !== advit_theme_get_whatsapp_chat_url( 'not a phone number' ) ) {
	$failures[] = 'WhatsApp chat links should not be generated for numbers without digits';
}

$default_heading = array();
ob_start();
advit_theme_render_home_section_heading( $default_heading, '<script>alert(1)</script>', 'Course details', 'Welcome' );
$default_markup = (string) ob_get_clean();
if ( ! str_contains( $default_markup, 'advit-home-heading--banner' ) || ! str_contains( $default_markup, '<svg' ) ) {
	$failures[] = 'empty heading settings should render the default banner and cap icon';
}
if ( str_contains( $default_markup, '<script>' ) || ! str_contains( $default_markup, '&lt;script&gt;' ) ) {
	$failures[] = 'heading content should be escaped';
}
if ( ! str_contains( $default_markup, 'data-icon="graduation-cap"' ) || ! str_contains( $default_markup, 'advit-home-heading-title--3d' ) ) {
	$failures[] = 'default headings should keep the 3D title style and a safe default icon';
}

foreach ( array(
	'Our Teachers' => 'teacher',
	'PTE Exam-Date &amp; Class Requests' => 'computer',
	'PTE practice materials' => 'books',
) as $title => $icon ) {
	ob_start();
	advit_theme_render_home_section_heading( array( 'icon' => 'auto' ), $title );
	$auto_markup = (string) ob_get_clean();
	if ( ! str_contains( $auto_markup, 'data-icon="' . $icon . '"' ) ) {
		$failures[] = 'automatic section icon should match the heading "' . $title . '"';
	}
}

ob_start();
advit_theme_render_home_section_heading(
	array(
		'style' => 'outline',
		'icon' => 'none',
		'text_effect' => 'flat',
		'font_family' => 'classic-serif',
		'font_size' => 28,
		'height' => 80,
		'text_color' => '#123456',
		'background_start' => 'invalid',
	),
	'Study programs'
);
$custom_markup = (string) ob_get_clean();
if ( ! str_contains( $custom_markup, 'advit-home-heading--outline' ) || str_contains( $custom_markup, 'advit-home-heading-icon' ) ) {
	$failures[] = 'custom heading presets should support a title without an icon';
}
if ( ! str_contains( $custom_markup, '--advit-home-heading-font-size:28px' ) || ! str_contains( $custom_markup, '--advit-home-heading-bg-start:#071a37' ) ) {
	$failures[] = 'heading size should be bounded and invalid custom colors should use safe defaults';
}
if ( str_contains( $custom_markup, 'advit-home-heading-title--3d' ) ) {
	$failures[] = 'flat title effect should disable the 3D text styling';
}

$place_url = advit_theme_google_maps_embed_url( 'https://www.google.com/maps/place/Advit+Global/@27.7,85.3,15z', 'Sahkhamul, Kathmandu' );
if ( false === strpos( $place_url, 'output=embed' ) || false === strpos( $place_url, 'q=Advit%20Global' ) ) {
	$failures[] = 'Google Maps place links should be normalized into an embeddable location URL';
}

$embed_url = 'https://www.google.com/maps/embed?pb=example';
if ( $embed_url !== advit_theme_google_maps_embed_url( $embed_url, 'Sahkhamul, Kathmandu' ) ) {
	$failures[] = 'existing Google Maps embed URLs should remain intact';
}

$fallback = advit_theme_google_maps_embed_url( 'https://example.test/unsafe', 'Sahkhamul, Kathmandu' );
if ( false === strpos( $fallback, 'output=embed' ) || false === strpos( $fallback, 'Sahkhamul' ) ) {
	$failures[] = 'unsupported external map URLs should fall back to the configured office address';
}

if ( $failures ) {
	fwrite( STDERR, 'Failed: ' . implode( '; ', $failures ) . PHP_EOL );
	exit( 1 );
}

echo "[PASS] Homepage headings, class schedule countdown, and map URLs render safely.\n";
