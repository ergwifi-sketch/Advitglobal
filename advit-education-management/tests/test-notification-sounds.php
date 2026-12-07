<?php
/**
 * Focused tests for notification sound configuration.
 *
 * Run standalone: php advit-education-management/tests/test-notification-sounds.php
 *
 * @package Advit_EMS
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/../../' );
}

$GLOBALS['advit_test_notification_options'] = array();
$GLOBALS['advit_test_audio_attachments'] = array();

function __( string $text, string $domain = 'default' ): string {
	return $text;
}

function sanitize_key( string $value ): string {
	return strtolower( preg_replace( '/[^a-zA-Z0-9_-]/', '', $value ) );
}

function absint( $value ): int {
	return abs( (int) $value );
}

function get_option( string $name, $default = false ) {
	return $GLOBALS['advit_test_notification_options'][ $name ] ?? $default;
}

function get_post( int $post_id ) {
	return $GLOBALS['advit_test_audio_attachments'][ $post_id ]['post'] ?? null;
}

function get_post_mime_type( int $post_id ) {
	return $GLOBALS['advit_test_audio_attachments'][ $post_id ]['mime'] ?? false;
}

function wp_get_attachment_url( int $post_id ) {
	return $GLOBALS['advit_test_audio_attachments'][ $post_id ]['url'] ?? false;
}

require_once __DIR__ . '/../includes/admin/class-advit-notification-sounds.php';

$failures = array();
$default = Advit_Notification_Sounds::frontend_config();
if ( ! $default['enabled'] || 'chime' !== $default['preset'] || '' !== $default['customUrl'] ) {
	$failures[] = 'notification sounds should default to enabled built-in chime without a custom URL';
}

$GLOBALS['advit_test_notification_options']['advit_notification_sound_settings'] = array(
	'enabled' => 0,
	'preset' => 'invalid-choice',
	'custom_audio_id' => 999,
);
$invalid = Advit_Notification_Sounds::frontend_config();
if ( $invalid['enabled'] || 'chime' !== $invalid['preset'] || '' !== $invalid['customUrl'] ) {
	$failures[] = 'invalid stored sound settings should safely fall back and respect sound-off';
}

$GLOBALS['advit_test_audio_attachments'][51] = array(
	'post' => (object) array( 'post_type' => 'attachment' ),
	'mime' => 'audio/mpeg',
	'url' => 'https://example.test/uploads/notification.mp3',
);
$GLOBALS['advit_test_notification_options']['advit_notification_sound_settings'] = array(
	'enabled' => 1,
	'preset' => 'bell',
	'custom_audio_id' => 51,
);
$custom = Advit_Notification_Sounds::frontend_config();
if ( ! $custom['enabled'] || 'bell' !== $custom['preset'] || 'https://example.test/uploads/notification.mp3' !== $custom['customUrl'] ) {
	$failures[] = 'valid uploaded audio should be included in the frontend notification configuration';
}

if ( $failures ) {
	fwrite( STDERR, implode( PHP_EOL, $failures ) . PHP_EOL );
	exit( 1 );
}

echo "Notification sound configuration checks passed.\n";
