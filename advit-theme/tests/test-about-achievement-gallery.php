<?php
/**
 * Focused tests for the About Us achievement gallery renderer.
 *
 * Run standalone: php advit-theme/tests/test-about-achievement-gallery.php
 *
 * @package Advit_Theme
 */

declare(strict_types=1);

define( 'ABSPATH', __DIR__ . DIRECTORY_SEPARATOR );

$GLOBALS['advit_test_about_page'] = array();
$GLOBALS['advit_test_media_mimes'] = array();

function advit_theme_get_page_data( string $page_key ): array {
	return 'about' === $page_key ? $GLOBALS['advit_test_about_page'] : array();
}

function esc_attr( string $value ): string {
	return htmlspecialchars( $value, ENT_QUOTES, 'UTF-8' );
}

function esc_html( string $value ): string {
	return htmlspecialchars( $value, ENT_QUOTES, 'UTF-8' );
}

function esc_url( string $value ): string {
	return htmlspecialchars( $value, ENT_QUOTES, 'UTF-8' );
}

function esc_html__( string $value, string $domain = 'default' ): string {
	return $value;
}

function esc_html_e( string $value, string $domain = 'default' ): void {
	echo esc_html( $value );
}

function esc_attr_e( string $value, string $domain = 'default' ): void {
	echo esc_attr( $value );
}

function __( string $value, string $domain = 'default' ): string {
	return $value;
}

function get_post_mime_type( int $attachment_id ): string {
	return $GLOBALS['advit_test_media_mimes'][ $attachment_id ] ?? '';
}

function wp_get_attachment_image_url( int $attachment_id, string $size = 'thumbnail' ): string|false {
	return 0 < $attachment_id && 'image/jpeg' === get_post_mime_type( $attachment_id ) ? 'https://example.test/uploads/gallery-photo.jpg' : false;
}

function wp_get_attachment_url( int $attachment_id ): string|false {
	return 0 < $attachment_id && in_array( get_post_mime_type( $attachment_id ), array( 'video/mp4', 'video/webm', 'video/ogg' ), true ) ? 'https://example.test/uploads/gallery-video.mp4' : false;
}

function plugins_url( string $path = '' ): string {
	return 'https://example.test/plugins/' . $path;
}

$advit_gallery_template = dirname( __DIR__ ) . '/template-parts/about-achievement-gallery.php';

$GLOBALS['advit_test_about_page'] = array(
	'achievement_gallery' => array(
		'enabled' => true,
		'title' => 'Achievements & Moments',
		'intro' => 'Learning and community highlights.',
		'layout' => 'grid',
		'columns' => 3,
		'card_style' => 'elevated',
		'items' => array(
			array( 'enabled' => true, 'title' => 'Workshop demo', 'description' => 'Replace this sample.', 'media_type' => 'image', 'image_id' => 0, 'video_id' => 0, 'demo_image' => 'demo-learning.jpg', 'is_demo' => true ),
			array( 'enabled' => false, 'title' => 'Hidden card', 'description' => 'Not public.', 'media_type' => 'image', 'image_id' => 0, 'video_id' => 0, 'demo_image' => 'none', 'is_demo' => false ),
		),
	),
);
ob_start();
require $advit_gallery_template;
$grid_output = ob_get_clean();

if ( ! str_contains( $grid_output, 'advit-achievement-grid' ) || ! str_contains( $grid_output, 'demo-learning.jpg' ) || ! str_contains( $grid_output, 'DEMO SAMPLE' ) || str_contains( $grid_output, 'Hidden card' ) ) {
	fwrite( STDERR, "[FAIL] Grid gallery renders demo media and omits hidden cards.\n" );
	exit( 1 );
}
echo "[PASS] Grid gallery renders demo media and omits hidden cards.\n";

$GLOBALS['advit_test_media_mimes'][7] = 'video/mp4';
$GLOBALS['advit_test_about_page']['achievement_gallery'] = array(
	'enabled' => true,
	'title' => 'Slider gallery',
	'intro' => '',
	'layout' => 'slider',
	'columns' => 2,
	'card_style' => 'bordered',
	'autoplay_enabled' => false,
	'items' => array(
		array( 'enabled' => true, 'title' => 'Video highlight', 'description' => 'Video sample.', 'media_type' => 'video', 'image_id' => 0, 'video_id' => 7, 'demo_image' => 'none', 'is_demo' => false ),
	),
);
ob_start();
require $advit_gallery_template;
$slider_output = ob_get_clean();

if ( ! str_contains( $slider_output, 'data-advit-carousel' ) || ! str_contains( $slider_output, '<video controls' ) || ! str_contains( $slider_output, 'data-advit-carousel-autoplay="0"' ) || ! str_contains( $slider_output, 'ADVIT MOMENT' ) ) {
	fwrite( STDERR, "[FAIL] Slider gallery renders supported video and respects autoplay setting.\n" );
	exit( 1 );
}
echo "[PASS] Slider gallery renders supported video and respects autoplay setting.\n";

$GLOBALS['advit_test_about_page']['achievement_gallery']['enabled'] = false;
ob_start();
require $advit_gallery_template;
$hidden_output = ob_get_clean();
if ( '' !== trim( $hidden_output ) ) {
	fwrite( STDERR, "[FAIL] Disabled gallery is not rendered.\n" );
	exit( 1 );
}
echo "[PASS] Disabled gallery is not rendered.\n";
