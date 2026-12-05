<?php
/**
 * Focused tests for approval status badge labels and tones.
 *
 * Run standalone: php advit-education-management/tests/test-status-badges.php
 *
 * @package Advit_EMS
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/../../' );
}

function sanitize_key( string $key ): string {
	return strtolower( preg_replace( '/[^a-z0-9_\-]/', '', $key ) );
}

function __( string $text, string $domain = '' ): string {
	return $text;
}

function esc_attr( string $text ): string {
	return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' );
}

function esc_html( string $text ): string {
	return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' );
}

require_once __DIR__ . '/../includes/admin/class-advit-admin.php';

$approved = Advit_Admin::status_badge( 'approved' );
if ( false === strpos( $approved, 'Approved' ) || false === strpos( $approved, 'is-success' ) || false === strpos( $approved, '✓' ) ) {
	throw new RuntimeException( 'Approved status should have a success badge and check mark.' );
}

$rejected = Advit_Admin::status_badge( 'rejected' );
if ( false === strpos( $rejected, 'Rejected' ) || false === strpos( $rejected, 'is-danger' ) || false === strpos( $rejected, '×' ) ) {
	throw new RuntimeException( 'Rejected status should have a danger badge and cross mark.' );
}

$pending = Advit_Admin::status_badge( 'pending' );
if ( false === strpos( $pending, 'Pending' ) || false === strpos( $pending, 'is-pending' ) ) {
	throw new RuntimeException( 'Pending status should have a pending badge.' );
}

echo "Status badge tests passed.\n";
