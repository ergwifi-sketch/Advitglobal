<?php
/**
 * Focused tests for public event-calendar booking requests.
 *
 * Run standalone: php advit-education-management/tests/test-event-booking-calendar.php
 *
 * @package Advit_EMS
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/../../' );
}
if ( ! defined( 'ADVIT_EMS_URL' ) ) {
	define( 'ADVIT_EMS_URL', 'https://example.test/wp-content/plugins/advit-education-management/' );
}
if ( ! defined( 'ADVIT_EMS_VERSION' ) ) {
	define( 'ADVIT_EMS_VERSION', 'test' );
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
	public int $insert_id = 0;
	public array $events = array();
	public array $inserted_events = array();
	public ?object $reschedule_booking = null;
	public array $inserted_booking = array();
	public array $insert_formats = array();
	public string $inserted_table = '';
	public array $public_requests = array();
	public array $notifications = array();
	public array $transaction_queries = array();
	public string $last_query = '';

	public function prepare( string $query, $arguments = null ): string {
		return $query;
	}

	public function get_results( string $query ): array {
		$this->last_query = $query;
		if ( str_contains( $query, 'advit_frontdesk_visits' ) ) {
			return $this->public_requests;
		}
		if ( str_contains( $query, 'LEFT JOIN' ) && $this->inserted_booking ) {
			$booking = (object) $this->inserted_booking;
			$booking->id = $this->insert_id;
			$booking->title = $this->events[0]->title;
			$booking->event_date = $this->events[0]->event_date;
			$booking->start_time = $this->events[0]->start_time;
			return array( $booking );
		}
		return $this->events;
	}

	public function get_row( string $query ): ?object {
		if ( str_contains( $query, 'advit_frontdesk_visits' ) ) {
			return $this->reschedule_booking;
		}
		if ( str_contains( $query, 'advit_event_bookings' ) && $this->inserted_booking ) {
			$booking = (object) array_merge( $this->inserted_booking, array( 'id' => $this->insert_id ) );
			$booking->title = $this->events[0]->title;
			$booking->booking_date = $this->events[0]->event_date;
			$booking->booking_time = $this->events[0]->start_time;
			return $booking;
		}
		return $this->events[0] ?? null;
	}

	public function get_var( string $query ): int {
		if ( str_contains( $query, 'advit_frontdesk_visits' ) ) {
			return count( $this->public_requests );
		}
		if ( str_contains( $query, "status IN ('pending','confirmed')" ) || str_contains( $query, 'email=' ) ) {
			return 0;
		}
		return $this->inserted_booking ? 1 : 0;
	}

	public function query( string $query ): int {
		$this->transaction_queries[] = $query;
		return 1;
	}

	public function insert( string $table, array $data, array $format ): int {
		if ( 'wp_advit_notifications' === $table ) {
			$this->notifications[] = $data;
			return 1;
		}
		$this->inserted_table = $table;
		if ( 'wp_advit_booking_events' === $table ) {
			$this->inserted_events[] = $data;
			$this->insert_formats = $format;
			$this->insert_id = 500 + count( $this->inserted_events );
			return 1;
		}
		$this->inserted_booking = $data;
		$this->insert_formats = $format;
		$this->insert_id = 99;
		return 1;
	}

	public function update( string $table, array $data, array $where, array $format = array(), array $where_format = array() ): int {
		$this->inserted_booking = array_merge( $this->inserted_booking, $data );
		return 1;
	}
}

$GLOBALS['advit_test_logged_in'] = false;
$GLOBALS['advit_test_user'] = new WP_User();
$GLOBALS['advit_test_clock'] = new DateTimeImmutable( 'now', new DateTimeZone( 'Asia/Kathmandu' ) );
$GLOBALS['advit_test_booking_settings'] = array();
$GLOBALS['advit_test_options'] = array();
$test_event_date = $GLOBALS['advit_test_clock']->modify( '+7 days' );
$GLOBALS['wpdb'] = new Advit_Test_WPDB();
$GLOBALS['wpdb']->events = array(
	(object) array(
		'id' => 41,
		'event_type' => 'mock_test',
		'exam_type' => 'ielts',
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
	if ( 'mysql' === $type ) {
		return $GLOBALS['advit_test_clock']->format( 'Y-m-d H:i:s' );
	}
	return $GLOBALS['advit_test_clock']->format( $type );
}

function wp_timezone(): DateTimeZone {
	return new DateTimeZone( 'Asia/Kathmandu' );
}

function wp_enqueue_script( string $handle, string $src = '', array $dependencies = array(), $version = false, bool $in_footer = false ): void {
}

function wp_json_encode( $value ): string {
	return (string) json_encode( $value );
}

function selected( $selected, $current = true, bool $echo = true ): string {
	$result = (string) $selected === (string) $current ? 'selected="selected"' : '';
	if ( $echo ) {
		echo $result;
	}
	return $result;
}

function get_option( string $key, $default = false ) {
	if ( 'advit_booking_settings' === $key ) {
		return $GLOBALS['advit_test_booking_settings'];
	}
	if ( 'time_format' === $key ) {
		return 'g:i a';
	}
	if ( 'date_format' === $key ) {
		return 'F j, Y';
	}
	if ( 'admin_email' === $key ) {
		return 'admin@example.test';
	}
	if ( 'advit_admin_notification_email' === $key ) {
		return 'admin@example.test';
	}
	if ( array_key_exists( $key, $GLOBALS['advit_test_options'] ) ) {
		return $GLOBALS['advit_test_options'][ $key ];
	}
	return $default;
}

function update_option( string $key, $value, $autoload = null ): bool {
	if ( ( $GLOBALS['advit_test_options'][ $key ] ?? null ) === $value ) {
		return false;
	}
	$GLOBALS['advit_test_options'][ $key ] = $value;
	return true;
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

function esc_js( string $text ): string {
	return addslashes( $text );
}

function is_front_page(): bool {
	return false;
}

function get_permalink(): string {
	return 'https://example.test/free-mock-tests/';
}

function is_user_logged_in(): bool {
	return $GLOBALS['advit_test_logged_in'];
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

function wp_get_current_user(): WP_User {
	return $GLOBALS['advit_test_user'];
}

function current_user_can( string $capability ): bool {
	return 'manage_options' === $capability;
}

function admin_url( string $path = '' ): string {
	return 'https://example.test/wp-admin/' . $path;
}

function wp_nonce_field( string $action, string $name = '_wpnonce' ): void {
	echo '<input type="hidden" name="' . esc_attr( $name ) . '" value="test-nonce">';
}

function number_format_i18n( float $number, int $decimals = 0 ): string {
	return number_format( $number, $decimals, '.', ',' );
}

function wp_die( string $message, string $title = '', array $args = array() ): void {
	throw new RuntimeException( $message );
}

function sanitize_text_field( string $value ): string {
	return trim( strip_tags( $value ) );
}

function sanitize_email( string $value ): string {
	return trim( $value );
}

function sanitize_textarea_field( string $value ): string {
	return trim( strip_tags( $value ) );
}

function is_email( string $value ): bool {
	return false !== filter_var( $value, FILTER_VALIDATE_EMAIL );
}

function esc_url_raw( string $url ): string {
	return $url;
}

function wp_validate_redirect( string $url, string $fallback = '' ): string {
	return str_starts_with( $url, 'https://example.test/' ) ? $url : $fallback;
}

function check_admin_referer( string $action, string $query_arg = '_wpnonce' ): bool {
	return true;
}

function wp_safe_redirect( string $url ): void {
	$GLOBALS['advit_test_redirect'] = $url;
}

function get_users( array $args = array() ): array {
	if ( 'ID' === ( $args['fields'] ?? '' ) ) {
		return array( 11, 12, 11 );
	}
	return $GLOBALS['advit_test_reception_users'];
}

function wp_mail( $to, string $subject, string $message, array $headers = array() ): bool {
	$GLOBALS['advit_test_mails'][] = array(
		'to' => $to,
		'subject' => $subject,
	);
	return true;
}

if ( ! function_exists( 'mb_substr' ) ) {
	function mb_substr( string $value, int $start, ?int $length = null ): string {
		return null === $length ? substr( $value, $start ) : substr( $value, $start, $length );
	}
}

function advit_audit( string $action, string $object_type, int $object_id, array $details = array() ): void {
	$GLOBALS['advit_test_audit'][] = $action;
}

require_once __DIR__ . '/../includes/class-advit-account-management.php';
require_once __DIR__ . '/../includes/admin/class-advit-admin.php';
require_once __DIR__ . '/../includes/class-advit-event-bookings.php';
require_once __DIR__ . '/../includes/class-advit-bookings.php';
require_once __DIR__ . '/../includes/class-advit-booking-payments.php';
require_once __DIR__ . '/../includes/class-advit-reception-workspace.php';

$failures = array();
$GLOBALS['advit_test_booking_settings'] = array(
	'services' => array(
		'pte_exam' => array( 'enabled' => true, 'weekdays' => array( 1, 2 ), 'start_time' => '09:00', 'end_time' => '13:00', 'slot_minutes' => 30, 'horizon_days' => 180 ),
		'ielts_exam' => array( 'enabled' => false, 'weekdays' => array( 3 ), 'start_time' => '10:00', 'end_time' => '15:00', 'slot_minutes' => 60, 'horizon_days' => 45 ),
		'mock_test' => array( 'enabled' => true, 'weekdays' => array( 0, 1, 2, 3, 4, 5, 6 ), 'start_time' => '09:00', 'end_time' => '17:00', 'slot_minutes' => 15, 'horizon_days' => 180 ),
	),
);
$pte_settings = Advit_Bookings::get_service_settings( 'pte_exam' );
$ielts_settings = Advit_Bookings::get_service_settings( 'ielts_exam' );
if ( 180 !== $pte_settings['horizon_days'] || 45 !== $ielts_settings['horizon_days'] || ! $pte_settings['enabled'] || $ielts_settings['enabled'] ) {
	$failures[] = 'service booking settings should remain independent and respect the configured horizon';
}
$event_date_within_horizon = $GLOBALS['advit_test_clock']->modify( '+20 days' )->format( 'Y-m-d' );
if ( ! Advit_Bookings::is_service_event_allowed( 'mock_test', $event_date_within_horizon, '10:10', '11:25' ) || Advit_Bookings::is_service_event_allowed( 'mock_test', $GLOBALS['advit_test_clock']->modify( '+181 days' )->format( 'Y-m-d' ), '10:00', '11:00' ) ) {
	$failures[] = 'published mock-test dates should honor their own six-month horizon and operating window';
}
$GLOBALS['advit_test_booking_settings']['services']['pte_exam']['weekdays'] = array( (int) $GLOBALS['advit_test_clock']->modify( '+20 days' )->format( 'w' ) );
$GLOBALS['wpdb']->reschedule_booking = (object) array( 'purpose' => 'PTE date booking' );
if ( ! Advit_Bookings::is_available_reschedule_slot( $event_date_within_horizon, '09:00', 51 ) ) {
	$failures[] = 'rescheduled appointments should validate against the booking service schedule';
}
$GLOBALS['wpdb']->reschedule_booking->purpose = 'IELTS date booking';
if ( Advit_Bookings::is_available_reschedule_slot( $event_date_within_horizon, '09:00', 51 ) ) {
	$failures[] = 'rescheduling must not accept a date from another disabled service schedule';
}
$localized_slot = Advit_Bookings::format_requested_time( '2026-12-17', '15:00', 'America/Los_Angeles' );
if ( ! str_contains( $localized_slot, '1:15 AM PST' ) ) {
	$failures[] = 'ADVIT schedule slots should be converted to the visitor timezone with an AM/PM label';
}
if ( 'Nepal (Asia/Kathmandu, UTC+05:45)' !== Advit_Bookings::get_timezone_label( Advit_Bookings::DEFAULT_TIMEZONE ) ) {
	$failures[] = 'the Nepal timezone should be the clearly labeled default option';
}
$booked_date = $GLOBALS['advit_test_clock']->modify( '+2 days' )->format( 'Y-m-d' );
$GLOBALS['wpdb']->public_requests = array(
	(object) array(
		'visit_date' => $booked_date,
		'visit_time' => '09:00:00',
	),
);
$appointment_form = Advit_Bookings::render_form( array( 'type' => 'exam_booking' ) );
if ( ! str_contains( $appointment_form, 'name="visitor_timezone"' ) || ! str_contains( $appointment_form, 'selected="selected">Nepal (Asia/Kathmandu, UTC+05:45)' ) || ! str_contains( $appointment_form, 'data-slot-time="15:00">3:00 PM' ) || ! str_contains( $appointment_form, 'Find your schedule' ) || ! str_contains( $appointment_form, 'data-booking-calendar' ) || ! str_contains( $appointment_form, '&quot;time&quot;:&quot;09:00&quot;' ) ) {
	$failures[] = 'appointment booking forms should show an available-date calendar, timezone selection, and 12-hour slot labels';
}

$calendar_day = $test_event_date->format( 'Y-m-d' );
$GLOBALS['wpdb']->public_requests = array(
	(object) array( 'id' => 91, 'full_name' => 'Pending Applicant', 'purpose' => 'Consultation', 'visit_date' => $calendar_day, 'visit_time' => '09:00:00', 'status' => 'pending' ),
	(object) array( 'id' => 92, 'full_name' => 'Confirmed Applicant', 'purpose' => 'Consultation', 'visit_date' => $calendar_day, 'visit_time' => '09:00:00', 'status' => 'scheduled' ),
	(object) array( 'id' => 93, 'full_name' => 'Other Day Applicant', 'purpose' => 'Consultation', 'visit_date' => $test_event_date->modify( '+1 day' )->format( 'Y-m-d' ), 'visit_time' => '10:00:00', 'status' => 'scheduled' ),
);
$calendar_renderer = new ReflectionMethod( Advit_Bookings::class, 'render_admin_calendar' );
$calendar_renderer->setAccessible( true );
ob_start();
$calendar_renderer->invoke( null, substr( $calendar_day, 0, 7 ) );
$admin_calendar = (string) ob_get_clean();
if ( ! str_contains( $admin_calendar, 'Appointment availability calendar' ) || ! str_contains( $admin_calendar, 'Same-time conflict' ) || ! str_contains( $admin_calendar, '#advit-booking-request-91' ) || ! str_contains( $admin_calendar, 'background:#fff7ed' ) || ! str_contains( $admin_calendar, 'background:#ecfdf3' ) ) {
	$failures[] = 'the admin calendar should highlight pending dates, occupied dates, and same-time conflicts with links to requests';
}
if ( ! method_exists( Advit_Booking_Payments::class, 'render_management_controls' ) || ! method_exists( Advit_Booking_Payments::class, 'render_delete_control' ) || ! method_exists( Advit_Booking_Payments::class, 'handle_manage_booking' ) ) {
	$failures[] = 'booking management controls and handlers should be available as class methods';
}
$GLOBALS['wpdb']->public_requests = array(
	(object) array(
		'visit_date' => $booked_date,
		'visit_time' => '09:00:00',
	),
);
$pte_event = clone $GLOBALS['wpdb']->events[0];
$pte_event->id = 42;
$pte_event->exam_type = 'pte_academic';
$pte_event->title = 'PTE Academic Mock Test';
$pte_event->start_time = '13:00:00';
$pte_event->end_time = '15:00:00';
$GLOBALS['wpdb']->events[] = $pte_event;

$_GET = array(
	'event_month' => $test_event_date->format( 'n' ),
	'event_year' => $test_event_date->format( 'Y' ),
	'calendar_system' => 'bs',
	'advit_event_id' => '41',
	'event_date' => $test_event_date->format( 'Y-m-d' ),
);
$guest_markup = Advit_Event_Bookings::render_calendar( array( 'type' => 'mock_test' ) );
if ( ! str_contains( $guest_markup, 'event_date=' . $test_event_date->format( 'Y-m-d' ) ) || ! str_contains( $guest_markup, '#advit-event-schedule-list' ) || ! str_contains( $guest_markup, 'data-calendar-date-label="' . $test_event_date->format( 'Y-m-d' ) . '" data-ad-label="' . $test_event_date->format( 'F j, Y' ) . '">' ) || ! str_contains( $guest_markup, 'advit-event-card__booking" open' ) ) {
	$failures[] = 'selecting an event date should show all same-day events and open the requested booking form';
}
if ( ! str_contains( $guest_markup, 'data-calendar-system' ) || ! str_contains( $guest_markup, 'BS (Nepali)</option>' ) || ! str_contains( $guest_markup, 'calendar_system=bs' ) || ! str_contains( $guest_markup, 'data-ad-start="' . $test_event_date->format( 'Y-m-01' ) . '"' ) ) {
	$failures[] = 'public event calendars should offer and preserve the AD/BS display selection while retaining AD dates';
}
$filter_form_start = strpos( $guest_markup, '<form class="advit-event-calendar__filter"' );
$filter_form_end = false === $filter_form_start ? false : strpos( $guest_markup, '</form>', $filter_form_start );
$filter_form_markup = false === $filter_form_end ? '' : substr( $guest_markup, $filter_form_start, $filter_form_end - $filter_form_start );
if ( false === strpos( $filter_form_markup, '#advit-event-schedule-list' ) ) {
	$failures[] = 'the Show dates filter should take visitors directly to the filtered schedule list';
}
if ( ! str_contains( $guest_markup, '18 seats left' ) || ! str_contains( $guest_markup, 'NPR 1,500.00' ) || ! str_contains( $guest_markup, '>Book Now</summary>' ) || ! str_contains( $guest_markup, 'IELTS mock test' ) || ! str_contains( $guest_markup, 'data-event-timezone' ) || ! str_contains( $guest_markup, 'name="visitor_timezone"' ) || ! str_contains( $guest_markup, '10:00 AM' ) ) {
	$failures[] = 'selected dates should show test category, remaining seats, fee, and a Book Now option';
}
if ( ! str_contains( $guest_markup, 'PTE Academic Mock Test' ) || ! str_contains( $guest_markup, 'Show schedule for' ) || ! str_contains( $guest_markup, 'PTE Academic mock test' ) || ! str_contains( $guest_markup, 'IELTS' ) ) {
	$failures[] = 'the calendar should identify test types and list every test scheduled on a selected date';
}
$_GET['event_exam'] = 'pte_academic';
$filtered_markup = Advit_Event_Bookings::render_calendar( array( 'type' => 'mock_test' ) );
if ( str_contains( $GLOBALS['wpdb']->last_query, 'e.exam_type = %s' ) || ! str_contains( $filtered_markup, 'data-event-calendar-filter' ) || ! str_contains( $filtered_markup, 'data-calendar-filter-items=' ) || ! str_contains( $filtered_markup, 'data-event-exam="ielts"' ) || ! str_contains( $filtered_markup, 'selected="selected">PTE Academic mock test</option>' ) ) {
	$failures[] = 'the test-type filter should update calendar data in place without reloading filtered event records';
}
$_GET['event_exam'] = 'all';
$is_open_event = new ReflectionMethod( Advit_Event_Bookings::class, 'is_open_event' );
$is_open_event->setAccessible( true );
$demo_event = clone $GLOBALS['wpdb']->events[0];
$demo_event->event_type = 'demo_session';
$demo_event->fee = '0.00';
if ( ! $is_open_event->invoke( null, $demo_event ) ) {
	$failures[] = 'published demo sessions should be bookable without a fee';
}
$demo_event->fee = '500.00';
if ( ! $is_open_event->invoke( null, $demo_event ) ) {
	$failures[] = 'published demo sessions with a fee should retain the paid booking flow';
}
$mock_test_event = clone $demo_event;
$mock_test_event->event_type = 'mock_test';
$mock_test_event->fee = '0.00';
if ( $is_open_event->invoke( null, $mock_test_event ) ) {
	$failures[] = 'published mock tests should still require a positive fee';
}
$fee_validator = new ReflectionMethod( Advit_Event_Bookings::class, 'is_valid_event_fee' );
$fee_validator->setAccessible( true );
if ( ! $fee_validator->invoke( null, 'demo_session', 0.0, true ) || $fee_validator->invoke( null, 'mock_test', 0.0, true ) || $fee_validator->invoke( null, 'demo_session', -1.0, true ) ) {
	$failures[] = 'only published demo classes should allow a zero fee';
}
$demo_event->fee = '0.00';
if ( 'Free' !== Advit_Event_Bookings::format_fee( $demo_event ) || 'NPR 1,500.00' !== Advit_Event_Bookings::format_fee( (object) array( 'event_type' => 'mock_test', 'fee' => '1500.00' ) ) ) {
	$failures[] = 'free demo classes and paid event fees should be labelled correctly';
}
if ( ! str_contains( $guest_markup, 'name="full_name"' ) || ! str_contains( $guest_markup, 'name="email"' ) || ! str_contains( $guest_markup, 'name="phone"' ) || str_contains( $guest_markup, 'Create student account' ) ) {
	$failures[] = 'guests should be able to submit their contact details without registering';
}

$GLOBALS['advit_test_logged_in'] = true;
$GLOBALS['advit_test_user']->roles = array( 'advit_student' );
$student_markup = Advit_Event_Bookings::render_calendar( array( 'type' => 'mock_test' ) );
if ( ! str_contains( $student_markup, 'Book Now' ) || ! str_contains( $student_markup, 'name="full_name"' ) || ! str_contains( $student_markup, 'name="email"' ) ) {
	$failures[] = 'logged-in and guest visitors should both be able to book without an account gate';
}

$GLOBALS['wpdb']->events[0]->is_demo = 1;
$demo_markup = Advit_Event_Bookings::render_calendar( array( 'type' => 'mock_test' ) );
if ( ! str_contains( $demo_markup, 'advit-event-calendar__day-link' ) || ! str_contains( $demo_markup, 'DEMO PREVIEW — NOT BOOKABLE' ) ) {
	$failures[] = 'demo previews should remain non-bookable but their event date should still be selectable';
}
$practice_calendar = Advit_Bookings::render_form(
	array(
		'type' => 'mock_test',
		'form_id' => 'practice-test-dates',
		'title' => 'Book Practice Test Dates',
		'description' => 'See seats and fees.',
		'collapsible' => true,
	)
);
if ( ! str_contains( $practice_calendar, '<summary><strong>Book Practice Test Dates</strong>' ) || ! str_contains( $practice_calendar, 'advit-event-calendar-title-mock_test' ) ) {
	$failures[] = 'homepage mock-test booking cards should expand the categorized date calendar';
}

if ( $failures ) {
	fwrite( STDERR, 'Failed: ' . implode( '; ', $failures ) . PHP_EOL );
	exit( 1 );
}

$reception_user = new WP_User();
$reception_user->user_email = 'reception@example.test';
$GLOBALS['advit_test_reception_users'] = array( $reception_user );
$GLOBALS['advit_test_mails'] = array();
$GLOBALS['advit_test_audit'] = array();
$GLOBALS['advit_test_redirect'] = '';
$GLOBALS['wpdb']->events[0]->event_type = 'demo_session';
$GLOBALS['wpdb']->events[0]->fee = '0.00';
$GLOBALS['wpdb']->events[0]->is_demo = 0;
$free_demo_calendar = Advit_Event_Bookings::render_calendar( array( 'type' => 'demo_session' ) );
if ( ! str_contains( $free_demo_calendar, '>Free</li>' ) || ! str_contains( $free_demo_calendar, '>Book Now</summary>' ) ) {
	fwrite( STDERR, "Failed: a published free demo date should be displayed as free and bookable.\n" );
	exit( 1 );
}
$GLOBALS['wpdb']->inserted_booking = array(
	'event_id' => 41,
	'event_type' => 'demo_session',
	'full_name' => 'Free Demo Applicant',
	'email' => 'free-demo@example.test',
	'amount_due' => '0.00',
	'status' => 'pending',
	'payment_status' => 'pending',
);
$GLOBALS['wpdb']->insert_id = 99;
if ( ! Advit_Booking_Payments::approve_free_event( 99 ) || 'confirmed' !== ( $GLOBALS['wpdb']->inserted_booking['status'] ?? '' ) || 'not_required' !== ( $GLOBALS['wpdb']->inserted_booking['payment_status'] ?? '' ) || 'Your free ADVIT demo session is confirmed' !== ( $GLOBALS['advit_test_mails'][0]['subject'] ?? '' ) ) {
	fwrite( STDERR, "Failed: a free demo booking should confirm without payment and email the applicant.\n" );
	exit( 1 );
}
$GLOBALS['advit_test_mails'] = array();
$GLOBALS['wpdb']->events[0]->event_type = 'mock_test';
$GLOBALS['wpdb']->events[0]->fee = '1500.00';
$GLOBALS['wpdb']->public_requests = array(
	(object) array(
		'id' => 51,
		'visit_date' => $test_event_date->format( 'Y-m-d' ),
		'visit_time' => '11:30:00',
		'visitor_timezone' => 'America/Los_Angeles',
		'full_name' => 'Official Test Applicant',
		'email' => 'official@example.test',
		'phone' => '+977 9811111111',
		'purpose' => 'Official IELTS exam-date assistance request: IELTS',
		'status' => 'pending',
		'amount_due' => 0,
		'payment_status' => 'pending',
		'payment_reference' => '',
		'created_at' => current_time( 'mysql' ),
	),
);
$_POST = array(
	'event_id' => '41',
	'booking_return_url' => add_query_arg( array( 'event_month' => $test_event_date->format( 'n' ), 'event_year' => $test_event_date->format( 'Y' ) ), 'https://example.test/free-mock-tests/' ),
	'full_name' => 'Guest Student',
	'email' => 'guest@example.test',
	'phone' => '+977 9800000000',
	'message' => 'Please confirm my seat.',
	'visitor_timezone' => 'America/Los_Angeles',
);
$GLOBALS['wpdb']->events[0]->is_demo = 0;
register_shutdown_function(
	static function (): void {
		$booking = $GLOBALS['wpdb']->inserted_booking;
		$booking_table = $GLOBALS['wpdb']->inserted_table;
		$booking_formats = $GLOBALS['wpdb']->insert_formats;
		$mails = $GLOBALS['advit_test_mails'];
		$notifications = $GLOBALS['wpdb']->notifications;
		$redirect = $GLOBALS['advit_test_redirect'];
		$GLOBALS['advit_test_user']->roles = array( 'advit_receptionist' );
		ob_start();
		Advit_Event_Bookings::render_reception_panel();
		$reception_panel = (string) ob_get_clean();
		ob_start();
		Advit_Bookings::render_reception_panel();
		$public_booking_panel = (string) ob_get_clean();
		ob_start();
		Advit_Booking_Payments::render_delete_control( 'appointment', 51, 'scheduled', 'paid' );
		$paid_delete_control = (string) ob_get_clean();
		ob_start();
		Advit_Booking_Payments::render_delete_control( 'appointment', 51, 'pending', 'submitted' );
		$submitted_delete_control = (string) ob_get_clean();
		$date_normalizer = new ReflectionMethod( Advit_Event_Bookings::class, 'normalize_event_dates' );
		$date_normalizer->setAccessible( true );
		$first_batch_date = $GLOBALS['advit_test_clock']->modify( '+10 days' )->format( 'Y-m-d' );
		$second_batch_date = $GLOBALS['advit_test_clock']->modify( '+11 days' )->format( 'Y-m-d' );
		$normalized_dates = $date_normalizer->invoke( null, array( $first_batch_date, $second_batch_date, $first_batch_date ), 0 );
		$invalid_dates = $date_normalizer->invoke( null, array( '2026-02-30' ), 0 );
		$multi_date_edit = $date_normalizer->invoke( null, array( $first_batch_date, $second_batch_date ), 41 );
		$category_label = new ReflectionMethod( Advit_Event_Bookings::class, 'event_category_label' );
		$category_label->setAccessible( true );
		$custom_category = $category_label->invoke( null, (object) array( 'event_type' => 'mock_test', 'event_type_label' => 'IELTS Workshop', 'exam_type' => 'ielts' ) );
		$exam_filter_matcher = new ReflectionMethod( Advit_Event_Bookings::class, 'matches_exam_filter' );
		$exam_filter_matcher->setAccessible( true );
		$pte_filter_matches = $exam_filter_matcher->invoke( null, (object) array( 'event_type' => 'mock_test', 'exam_type' => 'pte_academic' ), 'pte_academic' );
		$wrong_exam_filter_matches = $exam_filter_matcher->invoke( null, (object) array( 'event_type' => 'mock_test', 'exam_type' => 'ielts' ), 'pte_academic' );
		$demo_filter_matches = $exam_filter_matcher->invoke( null, (object) array( 'event_type' => 'demo_session', 'exam_type' => 'general' ), 'demo' );
		$admin_date_filter = new ReflectionMethod( Advit_Event_Bookings::class, 'sanitize_admin_event_date_filter' );
		$admin_date_filter->setAccessible( true );
		$_GET['admin_event_date_filter'] = '2026-02-30';
		$invalid_admin_date_filter = $admin_date_filter->invoke( null, 'admin_event_date_filter' );
		$_GET['admin_event_date_filter'] = $first_batch_date;
		$valid_admin_date_filter = $admin_date_filter->invoke( null, 'admin_event_date_filter' );
		unset( $_GET['admin_event_date_filter'] );
		$type_registrar = new ReflectionMethod( Advit_Event_Bookings::class, 'register_custom_event_type' );
		$type_registrar->setAccessible( true );
		$registered_type = $type_registrar->invoke( null, 'IELTS Workshop' );
		$duplicate_type = $type_registrar->invoke( null, 'ielts workshop' );
		$type_reader = new ReflectionMethod( Advit_Event_Bookings::class, 'get_custom_event_types' );
		$type_reader->setAccessible( true );
		$custom_types = $type_reader->invoke( null );
		$text_length = new ReflectionMethod( Advit_Event_Bookings::class, 'text_length' );
		$text_length->setAccessible( true );
		$nepali_type_length = $text_length->invoke( null, str_repeat( 'अ', 40 ) );
		$schedule_date_normalizer = new ReflectionMethod( Advit_Bookings::class, 'normalize_schedule_dates' );
		$schedule_date_normalizer->setAccessible( true );
		$normalized_schedule_dates = $schedule_date_normalizer->invoke( null, array( $first_batch_date, $second_batch_date, $first_batch_date ), 30 );
		$invalid_schedule_dates = $schedule_date_normalizer->invoke( null, array( '2026-02-30' ), 30 );
		$expired_schedule_dates = $schedule_date_normalizer->invoke( null, array( $GLOBALS['advit_test_clock']->modify( '-1 day' )->format( 'Y-m-d' ) ), 30, false );
		$GLOBALS['advit_test_booking_settings'] = array(
			'services' => array(
				'pte_exam' => array(
					'enabled' => true,
					'weekdays' => array( 0, 1, 2, 3, 4, 5, 6 ),
					'mode' => 'specific_dates',
					'dates' => array( $first_batch_date ),
					'start_time' => '07:00',
					'end_time' => '08:00',
					'slot_minutes' => 30,
					'horizon_days' => 30,
				),
			),
		);
		$fixed_schedule = Advit_Bookings::get_service_settings( 'pte_exam' );
		$slot_validator = new ReflectionMethod( Advit_Bookings::class, 'is_valid_slot' );
		$slot_validator->setAccessible( true );
		$selected_date_slot = $slot_validator->invoke( null, $first_batch_date, '07:30', $fixed_schedule );
		$other_date_slot = $slot_validator->invoke( null, $second_batch_date, '07:30', $fixed_schedule );
		$batch_saver = new ReflectionMethod( Advit_Event_Bookings::class, 'insert_event_batch' );
		$batch_saver->setAccessible( true );
		$batch_ids = $batch_saver->invoke(
			null,
			array(
				'event_type' => 'mock_test',
				'event_type_label' => 'Workshop',
				'exam_type' => 'general',
				'title' => 'Bulk Test',
				'description' => '',
				'event_date' => '',
				'start_time' => '10:00:00',
				'end_time' => '11:00:00',
				'fee' => '100.00',
				'capacity' => 20,
				'status' => 'published',
				'updated_at' => current_time( 'mysql' ),
				'is_demo' => 0,
				'created_by' => 17,
				'created_at' => current_time( 'mysql' ),
			),
			array( $first_batch_date, $second_batch_date )
		);
		$batch_events = array_slice( $GLOBALS['wpdb']->inserted_events, -2 );
		$batch_queries = array_slice( $GLOBALS['wpdb']->transaction_queries, -2 );
		$batch_formats = $GLOBALS['wpdb']->insert_formats;
		$admin_notified = is_array( $mails[0]['to'] ?? null ) && in_array( 'admin@example.test', $mails[0]['to'], true );
		$reception_notified = 'reception@example.test' === ( $mails[1]['to'] ?? '' );
		$visitor_notified = 'guest@example.test' === ( $mails[2]['to'] ?? '' );
		$passed = 0 === (int) ( $booking['user_id'] ?? -1 )
			&& 'wp_advit_event_bookings' === $booking_table
			&& 'Guest Student' === ( $booking['full_name'] ?? '' )
			&& 'guest@example.test' === ( $booking['email'] ?? '' )
			&& 'America/Los_Angeles' === ( $booking['visitor_timezone'] ?? '' )
			&& count( $booking ) === count( $booking_formats )
			&& 'ielts' === ( $booking['exam_type'] ?? '' )
			&& '+977 9800000000' === ( $booking['phone'] ?? '' )
			&& '1500.00' === $booking['amount_due']
			&& 'pending' === ( $booking['status'] ?? '' )
			&& 3 === count( $mails )
			&& $admin_notified
			&& $reception_notified
			&& $visitor_notified
			&& 2 === count( $notifications )
			&& array( 11, 12 ) === array_column( $notifications, 'user_id' )
			&& 'event_booking' === ( $notifications[0]['type'] ?? '' )
			&& str_contains( $notifications[0]['link'] ?? '', 'advit-dashboard-event-bookings' )
			&& str_contains( $reception_panel, 'Guest Student' )
			&& str_contains( $reception_panel, 'December Mock Test' )
			&& str_contains( $reception_panel, 'IELTS mock test' )
			&& str_contains( $public_booking_panel, 'Official Test Applicant' )
			&& str_contains( $public_booking_panel, 'official@example.test' )
			&& str_contains( $public_booking_panel, '+977 9811111111' )
			&& str_contains( $public_booking_panel, 'Official IELTS exam-date assistance request' )
			&& str_contains( $public_booking_panel, 'name="decision" value="delete"' )
			&& str_contains( $public_booking_panel, 'Permanently delete this unpaid booking request?' )
			&& str_contains( $paid_delete_control, 'Cancel paid booking' )
			&& str_contains( $paid_delete_control, 'kept for payment audit' )
			&& '' === $submitted_delete_control
			&& array( $first_batch_date, $second_batch_date ) === $normalized_dates
			&& null === $invalid_dates
			&& null === $multi_date_edit
			&& 'IELTS Workshop' === $custom_category
			&& true === $pte_filter_matches
			&& false === $wrong_exam_filter_matches
			&& true === $demo_filter_matches
			&& array( 'date' => '', 'valid' => false ) === $invalid_admin_date_filter
			&& array( 'date' => $first_batch_date, 'valid' => true ) === $valid_admin_date_filter
			&& 'IELTS Workshop' === $registered_type
			&& 'IELTS Workshop' === $duplicate_type
			&& array( 'IELTS Workshop' ) === $custom_types
			&& 40 === $nepali_type_length
			&& array( $first_batch_date, $second_batch_date ) === $normalized_schedule_dates
			&& null === $invalid_schedule_dates
			&& array() === $expired_schedule_dates
			&& true === $selected_date_slot
			&& false === $other_date_slot
			&& 2 === count( $batch_ids )
			&& array( $first_batch_date, $second_batch_date ) === array_column( $batch_events, 'event_date' )
			&& count( $batch_events[0] ) === count( $batch_formats )
			&& array( 'START TRANSACTION', 'COMMIT' ) === $batch_queries
			&& str_contains( $redirect, 'advit_event_booking=sent' )
			&& str_contains( $redirect, 'event_month=' )
			&& str_contains( $redirect, 'event_year=' );
		if ( ! $passed ) {
			fwrite( STDERR, "Failed: guest booking details should reach Reception and Super Admin, and return to the selected month.\n" );
			exit( 1 );
		}
		echo "[PASS] Guest booking details appear on Reception and Super Admin dashboards; email alerts are sent.\n";
	}
);
Advit_Event_Bookings::handle_submission();
