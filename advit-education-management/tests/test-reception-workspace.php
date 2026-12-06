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

	public function insert( string $table, array $data, ?array $formats = null ): int {
		$this->inserts[] = array( 'table' => $table, 'data' => $data );
		return 1;
	}
}

$GLOBALS['wpdb'] = new Advit_Test_Reception_Workspace_WPDB();
$GLOBALS['advit_test_hooks'] = array();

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

function get_users( array $args = array() ): array {
	if ( 'advit_receptionist' === ( $args['role'] ?? '' ) ) {
		return array( 21, 22 );
	}
	return array( 11, 12, 11 );
}

function absint( $value ): int {
	return abs( (int) $value );
}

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

if ( $failures ) {
	fwrite( STDERR, 'Failed: ' . implode( '; ', $failures ) . PHP_EOL );
	exit( 1 );
}

echo "Reception workspace checks passed." . PHP_EOL;
