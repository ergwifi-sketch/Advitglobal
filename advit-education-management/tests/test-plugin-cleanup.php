<?php
/**
 * Unit tests for safe removal of obsolete ADVIT plugin copies.
 *
 * Run standalone: php advit-education-management/tests/test-plugin-cleanup.php
 *
 * @package Advit_EMS
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/../../' );
}
define( 'ADVIT_EMS_VERSION', '1.8.9' );

$GLOBALS['advit_cleanup_admin'] = true;
$GLOBALS['advit_cleanup_can_delete'] = true;
$GLOBALS['advit_cleanup_plugins'] = array();
$GLOBALS['advit_cleanup_active'] = array();
$GLOBALS['advit_cleanup_deleted'] = array();

function is_admin(): bool {
	return $GLOBALS['advit_cleanup_admin'];
}
function current_user_can( string $capability ): bool {
	return 'delete_plugins' === $capability && $GLOBALS['advit_cleanup_can_delete'];
}
function get_plugins(): array {
	return $GLOBALS['advit_cleanup_plugins'];
}
function delete_plugins( array $plugins ): bool {
	$GLOBALS['advit_cleanup_deleted'] = $plugins;
	return true;
}
function get_option( string $name, mixed $default = false ): mixed {
	return 'active_plugins' === $name ? $GLOBALS['advit_cleanup_active'] : $default;
}
function is_multisite(): bool {
	return false;
}
function wp_strip_all_tags( string $value ): string {
	return strip_tags( $value );
}
function is_wp_error( mixed $value ): bool {
	return false;
}

require_once dirname( __DIR__ ) . '/includes/class-advit-plugin-cleanup.php';

$GLOBALS['advit_cleanup_plugins'] = array(
	'advit-core-old/advit-core.php' => array(
		'Name' => 'Advit Core',
		'Author' => 'ADVIT Global Education',
		'Version' => '1.8.6',
	),
	'advit-education-old/advit.php' => array(
		'Name' => 'ADVIT Education Management',
		'Author' => 'ADVIT Global Education',
		'Version' => '1.8.6',
	),
	'advit-core-active/advit-core.php' => array(
		'Name' => 'Advit Core',
		'Author' => 'ADVIT Global Education',
		'Version' => '1.8.8',
	),
	'advit-core-newer/advit-core.php' => array(
		'Name' => 'Advit Core',
		'Author' => 'ADVIT Global Education',
		'Version' => '1.9.0',
	),
	'other-plugin/main.php' => array(
		'Name' => 'Another Plugin',
		'Author' => 'ADVIT Global Education',
		'Version' => '1.0',
	),
	'third-party/advit.php' => array(
		'Name' => 'Advit Core',
		'Author' => 'Someone Else',
		'Version' => '1.0',
	),
);
$GLOBALS['advit_cleanup_active'] = array(
	'advit-core-active/advit-core.php',
);

Advit_Plugin_Cleanup::cleanup();
if (
	array( 'advit-core-old/advit-core.php', 'advit-education-old/advit.php' )
	!== $GLOBALS['advit_cleanup_deleted']
) {
	fwrite( STDERR, "[FAIL] Only inactive older ADVIT copies should be deleted.\n" );
	exit( 1 );
}
echo "[PASS] Only inactive older ADVIT plugin copies are selected for deletion.\n";

$GLOBALS['advit_cleanup_deleted'] = array();
$GLOBALS['advit_cleanup_can_delete'] = false;
Advit_Plugin_Cleanup::cleanup();
if ( ! empty( $GLOBALS['advit_cleanup_deleted'] ) ) {
	fwrite( STDERR, "[FAIL] Cleanup must respect the delete_plugins capability.\n" );
	exit( 1 );
}
echo "[PASS] Cleanup respects the delete_plugins capability.\n";
