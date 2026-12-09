<?php
/**
 * Focused tests for package sharing, safe homepage headings and Google Maps URL normalization.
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

function esc_attr__( string $text, string $domain = '' ): string {
	return esc_attr( $text );
}

function esc_attr_e( string $text, string $domain = '' ): void {
	echo esc_attr( $text );
}

function esc_html_e( string $text, string $domain = '' ): void {
	echo esc_html( $text );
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

function advit_get_contact_settings(): array {
	return $GLOBALS['advit_test_contact'] ?? array();
}

function advit_get_brand_settings(): array {
	return $GLOBALS['advit_test_brand'] ?? array();
}

function is_home(): bool {
	return false;
}

function is_front_page(): bool {
	return false;
}

function is_page(): bool {
	return false;
}

function is_singular( string $post_type = '' ): bool {
	return (bool) ( $GLOBALS['advit_test_is_singular'] ?? false );
}

function get_queried_object_id(): int {
	return 1;
}

function get_page_by_path( string $page_path ): object|null {
	return 'pte-preparation' === $page_path ? (object) array( 'ID' => 2 ) : null;
}

function get_permalink( int $post_id = 0 ): string|false {
	return match ( $post_id ) {
		1 => 'https://example.test/blog/post/',
		2 => 'https://example.test/pte-preparation/',
		default => 'https://example.test/private-package/',
	};
}

function get_post_meta( int $post_id, string $key, bool $single = false ): mixed {
	return $GLOBALS['advit_test_post_meta'][ $post_id ][ $key ] ?? '';
}

function get_query_var( string $key, mixed $default = '' ): mixed {
	return $GLOBALS['advit_test_query_vars'][ $key ] ?? $default;
}

function get_post_type( int $post_id = 0 ): string|false {
	return 73 === $post_id ? 'advit_course_package' : false;
}

function get_post_status( int $post_id = 0 ): string|false {
	return 73 === $post_id ? (string) ( $GLOBALS['advit_test_package_status'] ?? 'publish' ) : false;
}

function get_the_title( int $post_id = 0 ): string {
	return 73 === $post_id ? 'PTE Package & Coaching' : '';
}

function get_the_excerpt( int $post_id = 0 ): string {
	return 73 === $post_id ? (string) ( $GLOBALS['advit_test_package_excerpt'] ?? '' ) : '';
}

function get_post_thumbnail_id( int $post_id = 0 ): int {
	if ( isset( $GLOBALS['advit_test_package_thumbnail_ids'][ $post_id ] ) ) {
		return (int) $GLOBALS['advit_test_package_thumbnail_ids'][ $post_id ];
	}
	return (int) ( $GLOBALS['advit_test_thumbnail_id'] ?? 0 );
}

function get_post_mime_type( int $post_id ): string {
	return (string) ( $GLOBALS['advit_test_attachment_mimes'][ $post_id ] ?? '' );
}

function wp_get_attachment_image_src( int $attachment_id, string $size ): array|false {
	return $GLOBALS['advit_test_attachment_images'][ $attachment_id ] ?? false;
}

function get_option( string $option, mixed $default = false ): mixed {
	return $GLOBALS['advit_test_options'][ $option ] ?? $default;
}

function add_query_arg( string $key, string $value, string $url ): string {
	$separator = false === strpos( $url, '?' ) ? '?' : '&';
	return $url . $separator . rawurlencode( $key ) . '=' . rawurlencode( $value );
}

require_once __DIR__ . '/../inc/template-tags.php';

$failures = array();
$timezone = new DateTimeZone( 'Asia/Kathmandu' );
$GLOBALS['advit_test_post_meta'] = array();
$GLOBALS['advit_test_post_meta'][73]['_advit_package_course'] = 'pte';
ob_start();
advit_theme_render_package_share_button( 73 );
$package_share_markup = (string) ob_get_clean();
if (
	! str_contains( $package_share_markup, 'data-share-url="https://example.test/pte-preparation/?advit_package_share=73#advit-package-73"' )
	|| ! str_contains( $package_share_markup, 'aria-label="Share this course package"' )
	|| ! str_contains( $package_share_markup, 'data-advit-package-share-dialog' )
	|| ! str_contains( $package_share_markup, 'data-package-share-copy' )
	|| ! str_contains( $package_share_markup, 'WhatsApp' )
	|| ! str_contains( $package_share_markup, 'Facebook' )
	|| ! str_contains( $package_share_markup, 'data-package-share-link' )
) {
	$failures[] = 'PTE package sharing should open copy and social-share options for the matching package card';
}
$GLOBALS['advit_test_post_meta'][73]['_advit_package_share_enabled'] = '0';
ob_start();
advit_theme_render_package_share_button( 73 );
$hidden_package_share_markup = (string) ob_get_clean();
if ( '' !== $hidden_package_share_markup ) {
	$failures[] = 'package sharing should be omitted when its visibility setting is disabled';
}
$GLOBALS['advit_test_query_vars']['advit_package_share'] = '73';
$GLOBALS['advit_test_post_meta'][73]['_advit_package_share_enabled'] = '1';
if ( 73 !== advit_theme_get_shared_package_id() ) {
	$failures[] = 'social metadata should resolve only a published, sharing-enabled course package';
}
$GLOBALS['advit_test_package_excerpt'] = 'Package-specific coaching details.';
$shared_package_metadata = advit_theme_get_shared_package_metadata();
if (
	'PTE Package & Coaching' !== $shared_package_metadata['title']
	|| 'Package-specific coaching details.' !== $shared_package_metadata['description']
) {
	$failures[] = 'share metadata should use the selected package title and excerpt';
}
$GLOBALS['advit_test_post_meta'][73]['_advit_package_share_enabled'] = '0';
if ( 0 !== advit_theme_get_shared_package_id() ) {
	$failures[] = 'social metadata should ignore packages whose sharing has been disabled';
}
if ( '' !== advit_theme_get_shared_package_metadata()['title'] ) {
	$failures[] = 'share metadata should not resolve a package whose sharing has been disabled';
}
$GLOBALS['advit_test_post_meta'][73]['_advit_package_share_enabled'] = '1';
$GLOBALS['advit_test_package_status'] = 'draft';
if ( 0 !== advit_theme_get_shared_package_id() ) {
	$failures[] = 'social metadata should ignore unpublished course packages';
}
$GLOBALS['advit_test_package_status'] = 'publish';
$GLOBALS['advit_test_query_vars'] = array();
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

$GLOBALS['advit_test_pages'] = array(
	'pte' => array(
		'class_start_enabled' => true,
		'class_start_at' => '2026-01-05T10:00',
		'class_start_repeat' => 'weekly',
		'class_start_title' => 'Weekly PTE Batch',
		'class_start_mode' => 'physical',
	),
	'ielts' => array(
		'class_start_enabled' => false,
		'class_start_at' => '',
	),
);
$weekly_class = advit_theme_get_next_class_schedule( new DateTimeImmutable( '2026-01-06T12:00:00', $timezone ) );
if (
	null === $weekly_class
	|| '2026-01-12T10:00' !== $weekly_class['start']->format( 'Y-m-d\TH:i' )
) {
	$failures[] = 'homepage countdown should advance a past weekly schedule to the next Monday';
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

$GLOBALS['advit_test_brand'] = array(
	'social_share_image_id' => 202,
	'logo_id' => 203,
);
$GLOBALS['advit_test_attachment_mimes'] = array(
	202 => 'image/png',
	203 => 'image/jpeg',
	204 => 'image/jpeg',
	301 => 'image/svg+xml',
);
$GLOBALS['advit_test_attachment_images'] = array(
	202 => array( 'https://example.test/share.png', 1200, 630, false ),
	203 => array( 'https://example.test/logo.jpg', 800, 400, false ),
	204 => array( 'https://example.test/package.jpg', 1200, 630, false ),
	301 => array( 'https://example.test/thumbnail.svg', 512, 512, false ),
);
$share_image = advit_theme_get_social_share_image();
if ( 'https://example.test/share.png' !== ( $share_image['url'] ?? '' ) || 1200 !== ( $share_image['width'] ?? 0 ) ) {
	$failures[] = 'social previews should use the configured share image and preserve its dimensions';
}
$GLOBALS['advit_test_is_singular'] = true;
$GLOBALS['advit_test_thumbnail_id'] = 301;
$share_image = advit_theme_get_social_share_image();
if ( 'https://example.test/share.png' !== ( $share_image['url'] ?? '' ) ) {
	$failures[] = 'social previews should skip unsupported image formats and use the configured fallback image';
}
$GLOBALS['advit_test_thumbnail_id'] = 203;
$share_image = advit_theme_get_social_share_image();
if ( 'https://example.test/logo.jpg' !== ( $share_image['url'] ?? '' ) ) {
	$failures[] = 'a post featured image should take priority over the default social image';
}
$GLOBALS['advit_test_query_vars']['advit_package_share'] = '73';
$GLOBALS['advit_test_post_meta'][73]['_advit_package_share_enabled'] = '1';
$GLOBALS['advit_test_package_thumbnail_ids'][73] = 204;
$share_image = advit_theme_get_social_share_image();
if ( 'https://example.test/package.jpg' !== ( $share_image['url'] ?? '' ) ) {
	$failures[] = 'package link previews should use the shared package card thumbnail before site-wide images';
}
$GLOBALS['advit_test_query_vars'] = array();

$GLOBALS['advit_test_contact'] = array(
	'package_whatsapp' => '+977 980-123-4567',
	'whatsapp_numbers' => array( '+977 981-111-2233' ),
);
$custom_card_whatsapp = advit_theme_get_custom_card_whatsapp_url( 'PTE Complete Practice Portal' );
if (
	! str_starts_with( $custom_card_whatsapp, 'https://wa.me/9779801234567?text=' )
	|| ! str_contains( $custom_card_whatsapp, 'PTE%20Complete%20Practice%20Portal' )
) {
	$failures[] = 'custom card booking should use the package WhatsApp number and include the card title';
}
$GLOBALS['advit_test_contact']['package_whatsapp'] = '';
$custom_card_fallback_whatsapp = advit_theme_get_custom_card_whatsapp_url( 'PTE Complete Practice Portal' );
if ( ! str_starts_with( $custom_card_fallback_whatsapp, 'https://wa.me/9779811112233?text=' ) ) {
	$failures[] = 'custom card booking should fall back to the first configured WhatsApp number';
}

$default_heading = array();
ob_start();
advit_theme_render_home_section_heading( $default_heading, '<script>alert(1)</script>', 'Course details', 'Welcome' );
$default_markup = (string) ob_get_clean();
if ( ! str_contains( $default_markup, 'advit-home-heading--banner' ) || ! str_contains( $default_markup, '<svg' ) ) {
	$failures[] = 'empty heading settings should render the default banner and cap icon';
}
ob_start();
advit_theme_render_home_section_heading( array(), '', 'A visible section description' );
$description_only_markup = (string) ob_get_clean();
if ( str_contains( $description_only_markup, '<h2' ) || ! str_contains( $description_only_markup, 'A visible section description' ) ) {
	$failures[] = 'hiding a section title should keep its description without an empty heading';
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
if ( ! str_contains( $custom_markup, '<span class="advit-home-heading-title">Study programs</span>' ) ) {
	$failures[] = 'the public section heading should display its saved custom title';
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

echo "[PASS] Package-share links, homepage headings, class countdowns, and map URLs render safely.\n";
