<?php
/**
 * Focused tests for the public event-calendar booking gate.
 *
 * Run standalone: php advit-education-management/tests/test-event-booking-calendar.php
 *
 * @package Advit_EMS
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/../../' );
}

class WP_User {
	public int $ID = 17;
	public array $roles = array();
	public string $display_name = 'Test Student';
	public string $user_email = 'student@example.test';
}

class Advit_Test_WPDB {
	public string $prefix = 'wp_';
	public string $last_error = '';
	public array $events = array();

	public function prepare( string $query, $arguments = null ): string {
		return $query;
	}

	public function get_results( string $query ): array {
		return $this->events;
	}
}

$GLOBALS['advit_test_logged_in'] = false;
$GLOBALS['advit_test_user'] = new WP_User();
$GLOBALS['advit_test_user_meta'] = array();
$GLOBALS['advit_test_clock'] = new DateTimeImmutable( 'now', new DateTimeZone( 'Asia/Kathmandu' ) );
$test_event_date = $GLOBALS['advit_test_clock']->modify( '+7 days' );
$GLOBALS['wpdb'] = new Advit_Test_WPDB();
$GLOBALS['wpdb']->events = array(
	(object) array(
		'id' => 41,
		'event_type' => 'mock_test',
		'title' => 'December Mock Test',
		'description' => 'Timed practice test.',
		'event_date' => $test_event_date->format( 'Y-m-d' ),
		'start_time' => '10:00:00',
		'end_time' => '12:00:00',
		'fee' => '1500.00',
		'capacity' => 20,
		'reserved' => 2,
		'status' => 'published',
		'is_demo' => 0,
	),
);

function shortcode_atts( array $defaults, array $attributes, string $shortcode = '' ): array {
	return array_merge( $defaults, $attributes );
}

function sanitize_key( string $value ): string {
	return strtolower( preg_replace( '/[^a-zA-Z0-9_-]/', '', $value ) );
}

function wp_unslash( string $value ): string {
	return $value;
}

function absint( $value ): int {
	return abs( (int) $value );
}

function current_time( string $type ): string {
	return $GLOBALS['advit_test_clock']->format( $type );
}

function wp_timezone(): DateTimeZone {
	return new DateTimeZone( 'Asia/Kathmandu' );
}

function get_option( string $key ): string {
	return 'time_format' === $key ? 'g:i a' : 'F j, Y';
}

function wp_date( string $format, int $timestamp, ?DateTimeZone $timezone = null ): string {
	return ( new DateTimeImmutable( '@' . $timestamp ) )->setTimezone( $timezone ?: wp_timezone() )->format( $format );
}

function __( string $text, string $domain = 'default' ): string {
	return $text;
}

function esc_html__( string $text, string $domain = 'default' ): string {
	return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' );
}

function esc_attr__( string $text, string $domain = 'default' ): string {
	return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' );
}

function esc_html_e( string $text, string $domain = 'default' ): void {
	echo esc_html__( $text, $domain );
}

function esc_attr_e( string $text, string $domain = 'default' ): void {
	echo esc_attr__( $text, $domain );
}

function esc_html( string $text ): string {
	return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' );
}

function esc_attr( string $text ): string {
	return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' );
}

function esc_url( string $url ): string {
	return htmlspecialchars( $url, ENT_QUOTES, 'UTF-8' );
}

function is_front_page(): bool {
	return false;
}

function get_permalink(): string {
	return 'https://example.test/free-mock-tests/';
}

function home_url( string $path = '/' ): string {
	return 'https://example.test' . $path;
}

function remove_query_arg( $keys, string $url ): string {
	$parts = parse_url( $url );
	parse_str( $parts['query'] ?? '', $query );
	foreach ( (array) $keys as $key ) {
		unset( $query[ $key ] );
	}
	return ( $parts['scheme'] ?? 'https' ) . '://' . ( $parts['host'] ?? 'example.test' ) . ( $parts['path'] ?? '/' )
		. ( $query ? '?' . http_build_query( $query ) : '' )
		. ( isset( $parts['fragment'] ) ? '#' . $parts['fragment'] : '' );
}

function add_query_arg( $key, $value = null, ?string $url = null ): string {
	if ( is_array( $key ) ) {
		$arguments = $key;
		$url = (string) $value;
	} else {
		$arguments = array( (string) $key => $value );
	}
	$parts = parse_url( (string) $url );
	parse_str( $parts['query'] ?? '', $query );
	$query = array_merge( $query, $arguments );
	return ( $parts['scheme'] ?? 'https' ) . '://' . ( $parts['host'] ?? 'example.test' ) . ( $parts['path'] ?? '/' )
		. '?' . http_build_query( $query )
		. ( isset( $parts['fragment'] ) ? '#' . $parts['fragment'] : '' );
}

function is_user_logged_in(): bool {
	return $GLOBALS['advit_test_logged_in'];
}

function wp_get_current_user(): WP_User {
	return $GLOBALS['advit_test_user'];
}

function get_user_meta( int $user_id, string $key, bool $single = false ): string {
	return (string) ( $GLOBALS['advit_test_user_meta'][ $key ] ?? '' );
}

function wp_logout_url( string $redirect = '' ): string {
	return 'https://example.test/logout/?redirect_to=' . rawurlencode( $redirect );
}

function admin_url( string $path = '' ): string {
	return 'https://example.test/wp-admin/' . $path;
}

function wp_nonce_field( string $action, string $name ): void {
	echo '<input type="hidden" name="' . esc_attr( $name ) . '" value="test-nonce">';
}

function number_format_i18n( float $number, int $decimals = 0 ): string {
	return number_format( $number, $decimals, '.', ',' );
}

function wp_die( string $message, string $title = '', array $args = array() ): void {
	throw new RuntimeException( $message );
}

require_once __DIR__ . '/../includes/class-advit-event-bookings.php';

$failures = array();
$_GET = array(
	'event_month' => $test_event_date->format( 'n' ),
	'event_year' => $test_event_date->format( 'Y' ),
	'advit_event_id' => '41',
);
$guest_markup = Advit_Event_Bookings::render_calendar( array( 'type' => 'mock_test' ) );
if ( ! str_contains( $guest_markup, 'advit_event_id=41' ) || ! str_contains( $guest_markup, '#advit-event-card-41' ) ) {
	$failures[] = 'available calendar dates should link to their event request card';
}
if ( ! str_contains( $guest_markup, 'Create student account' ) || ! str_contains( $guest_markup, 'auth=register' ) || str_contains( $guest_markup, 'name="full_name"' ) ) {
	$failures[] = 'visitors should be asked to create an account instead of submitting anonymous identity fields';
}

$GLOBALS['advit_test_logged_in'] = true;
$GLOBALS['advit_test_user']->roles = array( 'advit_student' );
$GLOBALS['advit_test_user_meta']['advit_email_verified'] = '1';
$GLOBALS['advit_test_user_meta']['advit_portal_status'] = 'pending_verification';
$GLOBALS['advit_test_user_meta']['advit_phone'] = '+977 9800000000';
$student_markup = Advit_Event_Bookings::render_calendar( array( 'type' => 'mock_test' ) );
if ( ! str_contains( $student_markup, 'Booking as Test Student (student@example.test)' ) || ! str_contains( $student_markup, 'name="phone"' ) ) {
	$failures[] = 'verified students should see a booking form populated from their account';
}
if ( str_contains( $student_markup, 'name="full_name"' ) || str_contains( $student_markup, 'name="email"' ) ) {
	$failures[] = 'booking identity must not be supplied by editable form fields';
}

$GLOBALS['wpdb']->events[0]->is_demo = 1;
$demo_markup = Advit_Event_Bookings::render_calendar( array( 'type' => 'mock_test' ) );
if ( str_contains( $demo_markup, 'advit-event-calendar__day-link' ) || ! str_contains( $demo_markup, 'DEMO PREVIEW — NOT BOOKABLE' ) ) {
	$failures[] = 'demo previews should remain non-bookable and absent from clickable dates';
}

if ( $failures ) {
	fwrite( STDERR, 'Failed: ' . implode( '; ', $failures ) . PHP_EOL );
	exit( 1 );
}

echo "[PASS] Event calendar date selection and student-account gates behave as expected.\n";
