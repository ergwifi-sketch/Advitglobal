<?php
/**
 * Public booking requests and staff-confirmed appointment slots.
 *
 * @package Advit_EMS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Advit_Bookings {

	private const SETTINGS_OPTION = 'advit_booking_settings';
	private const MAX_HORIZON_DAYS = 180;
	private const SERVICE_KEYS = array( 'pte_exam', 'ielts_exam', 'duolingo_exam', 'online_class', 'demo_class', 'mock_test' );
	private const EVENT_SERVICE_KEYS = array( 'demo_class', 'mock_test' );
	private const EXACT_DATE_SERVICE_KEYS = array( 'pte_exam', 'ielts_exam', 'duolingo_exam' );
	public const DEFAULT_TIMEZONE = 'Asia/Kathmandu';

	public static function init(): void {
		add_shortcode( 'advit_booking_request', array( __CLASS__, 'render_form' ) );
		add_action( 'admin_menu', array( __CLASS__, 'register_menu' ) );
		add_action( 'admin_post_nopriv_advit_submit_booking_request', array( __CLASS__, 'handle_submission' ) );
		add_action( 'admin_post_advit_submit_booking_request', array( __CLASS__, 'handle_submission' ) );
		add_action( 'admin_post_advit_save_booking_settings', array( __CLASS__, 'handle_save_settings' ) );
		add_action( 'admin_post_advit_review_booking_request', array( __CLASS__, 'handle_review' ) );
		add_action( 'admin_post_advit_export_frontdesk_bookings', array( __CLASS__, 'handle_export_frontdesk_bookings' ) );
	}

	public static function render_form( array $atts = array() ): string {
		$atts = shortcode_atts(
			array(
				'type' => '',
				'form_id' => '',
				'title' => '',
				'description' => '',
				'course' => '',
				'button_label' => '',
				'date_label' => '',
				'time_label' => '',
				'collapsible' => false,
			),
			$atts,
			'advit_booking_request'
		);
		$fixed_type = sanitize_key( (string) $atts['type'] );
		if ( ! in_array( $fixed_type, array( 'consultation', 'exam_booking', 'class_request', 'demo_session', 'mock_test' ), true ) ) {
			$fixed_type = '';
		}
		$form_id = sanitize_key( (string) $atts['form_id'] );
		$title = sanitize_text_field( (string) $atts['title'] );
		$description = sanitize_textarea_field( (string) $atts['description'] );
		$collapsible = in_array( $atts['collapsible'], array( true, 1, '1', 'true', 'yes' ), true );
		if ( in_array( $fixed_type, array( 'demo_session', 'mock_test' ), true ) && class_exists( 'Advit_Event_Bookings' ) ) {
			$calendar = Advit_Event_Bookings::render_calendar( array( 'type' => $fixed_type ) );
			if ( $collapsible ) {
				$default_heading = 'mock_test' === $fixed_type ? __( 'Choose an available mock-test date', 'advit-ems' ) : __( 'Choose an available demo-class date', 'advit-ems' );
				$heading = '' !== $title ? $title : $default_heading;
				$event_type = isset( $_GET['advit_event_type'] ) && is_string( $_GET['advit_event_type'] ) ? sanitize_key( wp_unslash( $_GET['advit_event_type'] ) ) : '';
				$open = $event_type === $fixed_type ? ' open' : '';
				return '<details class="advit-form-disclosure advit-form-disclosure--events"' . $open . '><summary><strong>' . esc_html( $heading ) . '</strong><span>' . esc_html( $description ) . '</span></summary>' . $calendar . '</details>';
			}
			return $calendar;
		}
		$course = sanitize_text_field( (string) $atts['course'] );
		$button_label = sanitize_text_field( (string) $atts['button_label'] );
		$date_label = sanitize_text_field( (string) $atts['date_label'] );
		$time_label = sanitize_text_field( (string) $atts['time_label'] );
		$schedule_key = self::schedule_key_for_form( $form_id, $fixed_type, $course );
		$settings = self::get_service_settings( $schedule_key );
		$status = isset( $_GET['advit_booking'] ) && is_string( $_GET['advit_booking'] ) ? sanitize_key( wp_unslash( $_GET['advit_booking'] ) ) : '';
		$status_form = isset( $_GET['advit_booking_form'] ) && is_string( $_GET['advit_booking_form'] ) ? sanitize_key( wp_unslash( $_GET['advit_booking_form'] ) ) : '';
		if ( '' !== $form_id && '' !== $status_form && $form_id !== $status_form ) {
			$status = '';
		}
		$today = new DateTimeImmutable( current_time( 'Y-m-d' ), wp_timezone() );
		$last_booking_day = $today->modify( '+' . (int) $settings['horizon_days'] . ' days' )->format( 'Y-m-d' );
		$booked_slots = empty( $settings['enabled'] ) ? array() : self::get_booked_slots( $today->format( 'Y-m-d' ), $last_booking_day, (int) $settings['slot_capacity'] );
		$return_url = is_front_page() ? home_url( '/' ) : ( get_permalink() ?: home_url( '/' ) );
		$return_url = remove_query_arg( array( 'advit_booking', 'advit_booking_form' ), $return_url );
		$form_heading = '' !== $title ? $title : __( 'Request an appointment or exam booking', 'advit-ems' );
		$form_description = '' !== $description ? $description : __( 'This is a request only. Your appointment or exam booking is not confirmed until ADVIT staff reviews and confirms it.', 'advit-ems' );
		$date_field_label = '' !== $date_label ? $date_label : __( 'Preferred date', 'advit-ems' );
		$time_field_label = '' !== $time_label ? $time_label : __( 'Preferred time', 'advit-ems' );
		ob_start();
		?>
		<?php if ( $collapsible ) : ?>
			<details class="advit-form-disclosure"<?php echo in_array( $status, array( 'sent', 'unavailable', 'error', 'notification_error' ), true ) && $form_id === $status_form ? ' open' : ''; ?>>
				<summary><strong><?php echo esc_html( $form_heading ); ?></strong><span><?php echo esc_html( $form_description ); ?></span></summary>
		<?php endif; ?>
		<div class="advit-form-card advit-booking-form">
			<?php if ( ! $collapsible ) : ?><h2><?php echo esc_html( $form_heading ); ?></h2><p><?php echo esc_html( $form_description ); ?></p><?php endif; ?>
			<?php if ( 'sent' === $status ) : ?>
				<div class="advit-alert advit-alert-success" role="status"><?php esc_html_e( 'Your request was sent. ADVIT will contact you after reviewing the requested slot.', 'advit-ems' ); ?></div>
			<?php elseif ( 'unavailable' === $status ) : ?>
				<div class="advit-alert advit-alert-error" role="alert"><?php esc_html_e( 'That time is unavailable or outside the booking schedule. Please choose another slot.', 'advit-ems' ); ?></div>
			<?php elseif ( 'error' === $status ) : ?>
				<div class="advit-alert advit-alert-error" role="alert"><?php esc_html_e( 'The request could not be submitted. Check the form and try again.', 'advit-ems' ); ?></div>
			<?php elseif ( 'notification_error' === $status ) : ?>
				<div class="advit-alert advit-alert-error" role="alert"><?php esc_html_e( 'Your request was saved, but staff notification could not be confirmed. Please contact ADVIT to verify it.', 'advit-ems' ); ?></div>
			<?php endif; ?>
			<?php if ( empty( $settings['enabled'] ) ) : ?>
				<p><?php esc_html_e( 'Online appointment requests are currently unavailable. Please contact ADVIT directly.', 'advit-ems' ); ?></p>
			<?php elseif ( null === $booked_slots ) : ?>
				<div class="advit-alert advit-alert-error" role="alert"><?php esc_html_e( 'The booking schedule could not be loaded. Please contact ADVIT to arrange a time.', 'advit-ems' ); ?></div>
			<?php else : ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="advit-portal-form" data-advit-booking-form data-weekdays="<?php echo esc_attr( implode( ',', $settings['weekdays'] ) ); ?>" data-booked-slots="<?php echo esc_attr( wp_json_encode( $booked_slots ) ); ?>">
					<?php wp_nonce_field( 'advit_submit_booking_request', 'advit_booking_nonce' ); ?>
					<input type="hidden" name="action" value="advit_submit_booking_request">
					<input type="hidden" name="booking_return_url" value="<?php echo esc_url( $return_url ); ?>">
					<?php if ( '' !== $form_id ) : ?><input type="hidden" name="booking_form_id" value="<?php echo esc_attr( $form_id ); ?>"><?php endif; ?>
					<label><?php esc_html_e( 'Full name', 'advit-ems' ); ?><input name="full_name" maxlength="160" autocomplete="name" required></label>
					<label><?php esc_html_e( 'Email address', 'advit-ems' ); ?><input name="email" type="email" maxlength="160" autocomplete="email" required></label>
					<label><?php esc_html_e( 'Phone / WhatsApp', 'advit-ems' ); ?><input name="phone" type="tel" minlength="7" maxlength="40" pattern="[0-9+().\s-]{7,40}" title="<?php esc_attr_e( 'Enter a phone number with at least 7 digits.', 'advit-ems' ); ?>" autocomplete="tel" required></label>
					<?php if ( '' !== $fixed_type ) : ?>
						<input type="hidden" name="booking_type" value="<?php echo esc_attr( $fixed_type ); ?>">
					<?php else : ?>
						<label><?php esc_html_e( 'Request type', 'advit-ems' ); ?>
							<select name="booking_type" required>
								<option value="consultation"><?php esc_html_e( 'Education consultation', 'advit-ems' ); ?></option>
								<option value="exam_booking"><?php esc_html_e( 'Official exam booking request (staff confirmation required)', 'advit-ems' ); ?></option>
								<option value="class_request"><?php esc_html_e( 'Class information request', 'advit-ems' ); ?></option>
							</select>
						</label>
					<?php endif; ?>
					<label><?php echo esc_html( 'exam_booking' === $fixed_type ? __( 'Exam / course', 'advit-ems' ) : __( 'Course / request', 'advit-ems' ) ); ?><input name="course" maxlength="100" value="<?php echo esc_attr( $course ); ?>" <?php echo 'exam_booking' === $fixed_type ? 'required' : ''; ?>></label>
					<div class="advit-booking-calendar" data-booking-calendar data-weekdays="<?php echo esc_attr( implode( ',', $settings['weekdays'] ) ); ?>" data-date-mode="<?php echo esc_attr( $settings['mode'] ); ?>" data-allowed-dates="<?php echo esc_attr( wp_json_encode( $settings['dates'] ) ); ?>" data-min-date="<?php echo esc_attr( $today->format( 'Y-m-d' ) ); ?>" data-max-date="<?php echo esc_attr( $last_booking_day ); ?>">
						<div class="advit-booking-calendar__heading"><strong><?php esc_html_e( 'Find your schedule', 'advit-ems' ); ?></strong>						<span><?php echo esc_html( sprintf( __( 'Green dates have an open slot; grey dates are unavailable. Dates use ADVIT schedule time (%s).', 'advit-ems' ), self::get_timezone_label( wp_timezone()->getName() ) ) ); ?></span></div>
						<div class="advit-booking-calendar__controls"><button type="button" data-calendar-previous aria-label="<?php esc_attr_e( 'Previous month', 'advit-ems' ); ?>">&larr;</button><strong data-calendar-month aria-live="polite"></strong><button type="button" data-calendar-next aria-label="<?php esc_attr_e( 'Next month', 'advit-ems' ); ?>">&rarr;</button></div>
						<label class="advit-calendar-system"><?php esc_html_e( 'Calendar', 'advit-ems' ); ?>
							<select data-calendar-system>
								<option value="ad"><?php esc_html_e( 'AD (English)', 'advit-ems' ); ?></option>
								<option value="bs"><?php esc_html_e( 'BS (Nepali)', 'advit-ems' ); ?></option>
							</select>
						</label>
						<div class="advit-booking-calendar__grid" data-calendar-grid role="group" aria-label="<?php esc_attr_e( 'Booking schedule calendar', 'advit-ems' ); ?>"></div>
					</div>
					<label><?php echo esc_html( $date_field_label ); ?><input name="visit_date" type="date" min="<?php echo esc_attr( $today->format( 'Y-m-d' ) ); ?>" max="<?php echo esc_attr( $last_booking_day ); ?>" required></label>
					<label><?php echo esc_html( $time_field_label ); ?>
						<select name="visit_time" required>
							<option value=""><?php esc_html_e( 'Choose a time', 'advit-ems' ); ?></option>
							<?php foreach ( self::get_slots( $settings ) as $slot ) : ?>
								<option value="<?php echo esc_attr( $slot ); ?>" data-slot-time="<?php echo esc_attr( $slot ); ?>"><?php echo esc_html( self::format_requested_clock( $today->format( 'Y-m-d' ), $slot, self::DEFAULT_TIMEZONE ) ); ?></option>
							<?php endforeach; ?>
						</select>
					</label>
					<label><?php esc_html_e( 'Show times in time zone', 'advit-ems' ); ?>
						<select name="visitor_timezone" data-booking-timezone data-site-timezone="<?php echo esc_attr( wp_timezone()->getName() ); ?>">
							<?php foreach ( self::get_timezone_options() as $timezone ) : ?>
								<option value="<?php echo esc_attr( $timezone ); ?>" <?php selected( self::DEFAULT_TIMEZONE, $timezone ); ?>><?php echo esc_html( self::get_timezone_label( $timezone ) ); ?></option>
							<?php endforeach; ?>
						</select>
					</label>
					<p class="description" data-booking-day-message><?php echo esc_html( 'specific_dates' === $settings['mode'] ? sprintf( __( 'Only the dates selected by ADVIT are available. Dates use %1$s; times are shown in your selected timezone. Staff will confirm the final slot.', 'advit-ems' ), wp_timezone()->getName() ) : sprintf( __( 'Available booking days: %1$s. The date follows ADVIT schedule time (%2$s); times are shown in your selected timezone. Staff will confirm the final slot.', 'advit-ems' ), self::weekday_labels( $settings['weekdays'] ), wp_timezone()->getName() ) ); ?></p>
					<button class="advit-btn advit-btn-primary" type="submit"><?php echo esc_html( '' !== $button_label ? $button_label : __( 'Send booking request', 'advit-ems' ) ); ?></button>
				</form>
				<?php
				wp_enqueue_script( 'advit-nepali-calendar', ADVIT_EMS_URL . 'assets/nepali-calendar.js', array(), ADVIT_EMS_VERSION, true );
				wp_enqueue_script( 'advit-booking-form', ADVIT_EMS_URL . 'assets/booking.js', array( 'advit-nepali-calendar' ), ADVIT_EMS_VERSION, true );
				?>
			<?php endif; ?>
		</div>
		<?php if ( $collapsible ) : ?></details><?php endif; ?>
		<?php
		return (string) ob_get_clean();
	}

	public static function render_reception_panel(): void {
		$user = wp_get_current_user();
		if ( ! array_intersect( array( 'administrator', 'advit_super_admin', 'advit_receptionist' ), (array) $user->roles ) ) {
			return;
		}

		global $wpdb;
		$table = $wpdb->prefix . 'advit_frontdesk_visits';
		$requests = $wpdb->get_results( "SELECT * FROM {$table} WHERE booking_source = 'public' ORDER BY created_at DESC LIMIT 100" );
		if ( null === $requests ) {
			error_log( 'ADVIT reception public booking query failed: ' . $wpdb->last_error );
			wp_die( esc_html__( 'Public booking requests could not be loaded.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		$pending_count = $wpdb->get_var( "SELECT COUNT(*) FROM {$table} WHERE booking_source = 'public' AND status = 'pending'" );
		if ( null === $pending_count ) {
			error_log( 'ADVIT reception public booking totals query failed: ' . $wpdb->last_error );
			wp_die( esc_html__( 'Public booking request totals could not be loaded.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		?>
		<section class="advit-portal-card" id="advit-dashboard-public-bookings">
			<h2><?php esc_html_e( 'Public appointment & exam-date requests', 'advit-ems' ); ?></h2>
			<p><?php echo esc_html( sprintf( __( '%d requests awaiting staff review', 'advit-ems' ), (int) $pending_count ) ); ?></p>
			<form class="advit-portal-form advit-management-filter no-print" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php wp_nonce_field( 'advit_export_frontdesk_bookings' ); ?>
				<input type="hidden" name="action" value="advit_export_frontdesk_bookings">
				<label><?php esc_html_e( 'From date', 'advit-ems' ); ?><input type="date" name="export_from"></label>
				<label><?php esc_html_e( 'To date', 'advit-ems' ); ?><input type="date" name="export_to"></label>
				<button class="advit-portal-button" type="submit"><?php esc_html_e( 'Export bookings CSV', 'advit-ems' ); ?></button>
			</form>
			<?php if ( empty( $requests ) ) : ?>
				<p><?php esc_html_e( 'No public appointment or exam-date requests have been received yet.', 'advit-ems' ); ?></p>
			<?php else : ?>
				<div class="advit-portal-table-wrap">
					<table class="advit-portal-table">
						<thead><tr><th><?php esc_html_e( 'Visitor / student', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Request', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Preferred appointment', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Fee / payment', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Status', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Action', 'advit-ems' ); ?></th></tr></thead>
						<tbody>
							<?php foreach ( $requests as $request ) : ?>
								<tr>
									<td><strong><?php echo esc_html( $request->full_name ); ?></strong><br><a href="<?php echo esc_url( 'mailto:' . $request->email ); ?>"><?php echo esc_html( $request->email ); ?></a><?php if ( '' !== (string) $request->phone ) : ?><br><a href="<?php echo esc_url( 'tel:' . preg_replace( '/[^0-9+]/', '', (string) $request->phone ) ); ?>"><?php echo esc_html( $request->phone ); ?></a><?php endif; ?></td>
									<td><?php echo esc_html( $request->purpose ); ?></td>
									<td><?php echo esc_html( wp_date( get_option( 'date_format' ), strtotime( $request->visit_date ), wp_timezone() ) ); ?><br><?php echo esc_html( self::format_requested_time( $request->visit_date, substr( (string) $request->visit_time, 0, 5 ), wp_timezone()->getName() ) ); ?><br><small><?php echo esc_html( sprintf( __( 'Visitor time: %s', 'advit-ems' ), self::format_requested_time( $request->visit_date, substr( (string) $request->visit_time, 0, 5 ), self::is_valid_timezone( (string) $request->visitor_timezone ) ? (string) $request->visitor_timezone : wp_timezone()->getName() ) ) ); ?></small></td>
									<td><?php echo esc_html( number_format_i18n( (float) $request->amount_due, 2 ) ); ?> NPR<br><?php echo Advit_Admin::status_badge( (string) $request->payment_status ); ?><?php if ( '' !== (string) $request->payment_reference ) : ?><br><small><?php echo esc_html( sprintf( __( 'Reference: %s', 'advit-ems' ), (string) $request->payment_reference ) ); ?></small><?php endif; ?><?php Advit_Booking_Payments::render_payment_controls( 'appointment', (int) $request->id, (string) $request->payment_status ); ?></td>
									<td><?php echo Advit_Admin::status_badge( (string) $request->status ); ?></td>
									<td><?php Advit_Booking_Payments::render_delete_control( 'appointment', (int) $request->id, (string) $request->status, (string) $request->payment_status ); ?></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			<?php endif; ?>
		</section>
		<?php
	}

	public static function register_menu(): void {
		add_submenu_page(
			'advit-ems',
			__( 'Booking Requests', 'advit-ems' ),
			__( 'Booking Requests', 'advit-ems' ),
			'advit_ems_access',
			'advit-booking-requests',
			array( __CLASS__, 'render_admin_page' )
		);
	}

	private static function render_admin_calendar( string $month ): void {
		global $wpdb;
		$timezone = wp_timezone();
		$month_start = DateTimeImmutable::createFromFormat( '!Y-m', $month, $timezone );
		if ( ! $month_start || $month_start->format( 'Y-m' ) !== $month ) {
			$month_start = new DateTimeImmutable( current_time( 'Y-m' ), $timezone );
		}
		$month_start = $month_start->modify( 'first day of this month' )->setTime( 0, 0 );
		$month_end = $month_start->modify( 'last day of this month' );
		$start_date = $month_start->format( 'Y-m-d' );
		$end_date = $month_end->format( 'Y-m-d' );
		$table = $wpdb->prefix . 'advit_frontdesk_visits';
		$appointments = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id, full_name, purpose, visit_date, visit_time, status, payment_status FROM {$table} WHERE booking_source = 'public' AND status IN ('pending','scheduled','arrived') AND visit_date BETWEEN %s AND %s ORDER BY visit_date ASC, visit_time ASC",
				$start_date,
				$end_date
			)
		);
		if ( null === $appointments ) {
			error_log( 'ADVIT booking calendar query failed: ' . $wpdb->last_error );
			wp_die( esc_html__( 'The appointment calendar could not be loaded.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}

		$appointments_by_date = array();
		$occupied_slots = array();
		$slot_counts = array();
		foreach ( $appointments as $appointment ) {
			$date = (string) $appointment->visit_date;
			$time = substr( (string) $appointment->visit_time, 0, 5 );
			$slot_key = $date . ' ' . $time;
			$appointments_by_date[ $date ][] = $appointment;
			$slot_counts[ $slot_key ] = ( $slot_counts[ $slot_key ] ?? 0 ) + 1;
			if ( in_array( (string) $appointment->status, array( 'scheduled', 'arrived' ), true ) ) {
				$occupied_slots[ $slot_key ] = true;
			}
		}

		$previous_month = $month_start->modify( '-1 month' )->format( 'Y-m' );
		$next_month = $month_start->modify( '+1 month' )->format( 'Y-m' );
		$previous_url = add_query_arg( array( 'page' => 'advit-booking-requests', 'calendar_month' => $previous_month ), admin_url( 'admin.php' ) );
		$next_url = add_query_arg( array( 'page' => 'advit-booking-requests', 'calendar_month' => $next_month ), admin_url( 'admin.php' ) );
		$leading_days = (int) $month_start->format( 'N' ) - 1;
		$cell_count = (int) ceil( ( $leading_days + (int) $month_start->format( 't' ) ) / 7 ) * 7;
		$weekday_labels = array( __( 'Monday', 'advit-ems' ), __( 'Tuesday', 'advit-ems' ), __( 'Wednesday', 'advit-ems' ), __( 'Thursday', 'advit-ems' ), __( 'Friday', 'advit-ems' ), __( 'Saturday', 'advit-ems' ), __( 'Sunday', 'advit-ems' ) );
		?>
		<section class="advit-ems-card" id="advit-booking-calendar">
			<h2><?php esc_html_e( 'Appointment availability calendar', 'advit-ems' ); ?></h2>
			<p><?php echo esc_html( sprintf( __( 'Review this calendar before approving a request. Dates and times use %1$s. Yellow dates have requests awaiting review; green entries are already occupying a slot. A red warning marks a requested time that conflicts with another active request or occupied slot.', 'advit-ems' ), $timezone->getName() ) ); ?></p>
			<p><a class="button" href="<?php echo esc_url( $previous_url ); ?>">&larr; <?php esc_html_e( 'Previous month', 'advit-ems' ); ?></a>
				<strong style="display:inline-block;margin:0 12px"><?php echo esc_html( wp_date( 'F Y', $month_start->getTimestamp(), $timezone ) ); ?></strong>
				<a class="button" href="<?php echo esc_url( $next_url ); ?>"><?php esc_html_e( 'Next month', 'advit-ems' ); ?> &rarr;</a></p>
			<div style="overflow-x:auto">
				<table class="widefat fixed striped" style="table-layout:fixed;min-width:900px">
					<thead><tr><?php foreach ( $weekday_labels as $weekday_label ) : ?><th scope="col"><?php echo esc_html( $weekday_label ); ?></th><?php endforeach; ?></tr></thead>
					<tbody>
						<?php for ( $cell = 0; $cell < $cell_count; $cell++ ) : ?>
							<?php if ( 0 === $cell % 7 ) : ?><tr><?php endif; ?>
							<?php
							$day_number = $cell - $leading_days + 1;
							$inside_month = $day_number >= 1 && $day_number <= (int) $month_start->format( 't' );
							if ( ! $inside_month ) :
								?>
								<td aria-hidden="true" style="height:100px;vertical-align:top"></td>
							<?php else : ?>
								<?php
								$day = $month_start->setDate( (int) $month_start->format( 'Y' ), (int) $month_start->format( 'm' ), $day_number );
								$day_date = $day->format( 'Y-m-d' );
								$day_appointments = $appointments_by_date[ $day_date ] ?? array();
								$has_pending = (bool) array_filter( $day_appointments, static function ( $appointment ): bool { return 'pending' === (string) $appointment->status; } );
								$has_booked = (bool) array_filter( $day_appointments, static function ( $appointment ): bool { return in_array( (string) $appointment->status, array( 'scheduled', 'arrived' ), true ); } );
								$background = $has_pending ? '#fff7ed' : ( $has_booked ? '#ecfdf3' : '' );
								?>
								<td style="height:100px;vertical-align:top;<?php echo $background ? 'background:' . esc_attr( $background ) . ';' : ''; ?>">
									<strong><?php echo esc_html( (string) $day_number ); ?></strong>
									<?php if ( ! empty( $day_appointments ) ) : ?>
										<ul style="margin:6px 0 0;padding-left:16px">
											<?php foreach ( $day_appointments as $appointment ) : ?>
												<?php
												$slot_key = $day_date . ' ' . substr( (string) $appointment->visit_time, 0, 5 );
												$slot_conflict = 'pending' === (string) $appointment->status && ( isset( $occupied_slots[ $slot_key ] ) || ( $slot_counts[ $slot_key ] ?? 0 ) > 1 );
												$request_url = add_query_arg( array( 'page' => 'advit-booking-requests', 'calendar_month' => $month ), admin_url( 'admin.php' ) ) . '#advit-booking-request-' . (int) $appointment->id;
												$status_label = 'pending' === (string) $appointment->status
													? __( 'Pending', 'advit-ems' )
													: ( 'arrived' === (string) $appointment->status
														? __( 'Arrived', 'advit-ems' )
														: ( 'paid' === (string) ( $appointment->payment_status ?? '' ) ? __( 'Booked / paid', 'advit-ems' ) : __( 'Approved / awaiting payment', 'advit-ems' ) ) );
												?>
												<li style="margin-bottom:5px">
													<a href="<?php echo esc_url( $request_url ); ?>"><?php echo esc_html( self::format_requested_clock( $day_date, substr( (string) $appointment->visit_time, 0, 5 ), $timezone->getName() ) . ' — ' . $appointment->full_name ); ?></a>
													<small><?php echo esc_html( $status_label ); ?></small>
													<?php if ( $slot_conflict ) : ?><br><strong style="color:#b32d2e"><?php esc_html_e( 'Same-time conflict', 'advit-ems' ); ?></strong><?php endif; ?>
												</li>
											<?php endforeach; ?>
										</ul>
									<?php endif; ?>
								</td>
							<?php endif; ?>
							<?php if ( 6 === $cell % 7 ) : ?></tr><?php endif; ?>
						<?php endfor; ?>
					</tbody>
				</table>
			</div>
		</section>
		<?php
	}

	public static function render_admin_page(): void {
		if ( ! self::can_manage() ) {
			wp_die( esc_html__( 'Forbidden', 'advit-ems' ), '', array( 'response' => 403 ) );
		}
		wp_enqueue_script( 'advit-nepali-calendar', ADVIT_EMS_URL . 'assets/nepali-calendar.js', array(), ADVIT_EMS_VERSION, true );
		wp_enqueue_script( 'advit-event-schedule-admin', ADVIT_EMS_URL . 'assets/admin-event-schedule.js', array( 'advit-nepali-calendar' ), ADVIT_EMS_VERSION, true );
		wp_localize_script(
			'advit-event-schedule-admin',
			'advitEventScheduleL10n',
			array(
				'weekdays' => array(
					__( 'Sun', 'advit-ems' ),
					__( 'Mon', 'advit-ems' ),
					__( 'Tue', 'advit-ems' ),
					__( 'Wed', 'advit-ems' ),
					__( 'Thu', 'advit-ems' ),
					__( 'Fri', 'advit-ems' ),
					__( 'Sat', 'advit-ems' ),
				),
				'noDates' => __( 'No dates selected yet.', 'advit-ems' ),
				'removeDate' => __( 'Remove %s', 'advit-ems' ),
				'selectDate' => __( 'Select %s', 'advit-ems' ),
				'selectedDate' => __( '%s selected. Select to remove.', 'advit-ems' ),
				'adMonths' => array(
					__( 'January', 'advit-ems' ),
					__( 'February', 'advit-ems' ),
					__( 'March', 'advit-ems' ),
					__( 'April', 'advit-ems' ),
					__( 'May', 'advit-ems' ),
					__( 'June', 'advit-ems' ),
					__( 'July', 'advit-ems' ),
					__( 'August', 'advit-ems' ),
					__( 'September', 'advit-ems' ),
					__( 'October', 'advit-ems' ),
					__( 'November', 'advit-ems' ),
					__( 'December', 'advit-ems' ),
				),
			)
		);
		global $wpdb;
		$requests = $wpdb->get_results(
			"SELECT * FROM {$wpdb->prefix}advit_frontdesk_visits WHERE booking_source = 'public' ORDER BY visit_date ASC, visit_time ASC LIMIT 200"
		);
		$calendar_month = isset( $_GET['calendar_month'] ) && is_string( $_GET['calendar_month'] ) ? sanitize_text_field( wp_unslash( $_GET['calendar_month'] ) ) : current_time( 'Y-m' );
		if ( ! preg_match( '/^\d{4}-(0[1-9]|1[0-2])$/', $calendar_month ) ) {
			$calendar_month = current_time( 'Y-m' );
		}
		$notice = isset( $_GET['booking_reviewed'] ) && is_string( $_GET['booking_reviewed'] ) ? sanitize_key( wp_unslash( $_GET['booking_reviewed'] ) ) : '';
		?>
		<div class="wrap advit-ems-wrap">
			<h1><?php esc_html_e( 'Booking Requests', 'advit-ems' ); ?></h1>
			<?php if ( in_array( $notice, array( 'saved', 'confirmed', 'rejected' ), true ) ) : ?><div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Booking settings or request status saved.', 'advit-ems' ); ?></p></div><?php endif; ?>
			<h2><?php esc_html_e( 'Separate booking schedules by service', 'advit-ems' ); ?></h2>
			<p><?php esc_html_e( 'Configure each homepage booking card separately. PTE, IELTS, and Duolingo can use weekly availability or an exact-date calendar; their booking window can be up to 180 days. Event dates and online batch dates must also be published in their schedule managers.', 'advit-ems' ); ?></p>
			<?php foreach ( self::service_schedule_labels() as $service_key => $service_label ) : ?>
				<?php $service_settings = self::get_service_settings( $service_key ); ?>
				<?php
				$booking_min_date = current_time( 'Y-m-d' );
				$booking_max_date = ( new DateTimeImmutable( $booking_min_date, wp_timezone() ) )->modify( '+' . (int) $service_settings['horizon_days'] . ' days' )->format( 'Y-m-d' );
				?>
				<section class="advit-ems-card">
					<h3><?php echo esc_html( $service_label ); ?></h3>
					<?php if ( in_array( $service_key, self::EVENT_SERVICE_KEYS, true ) ) : ?>
						<p><?php esc_html_e( 'The Event Schedule manager sets the actual date, start/end time, fee, and seats. These settings control which event dates are bookable and the allowed booking window.', 'advit-ems' ); ?></p>
					<?php elseif ( 'online_class' === $service_key ) : ?>
						<p><?php esc_html_e( 'These settings control the homepage class-request slots. Actual online batch dates, class days, and class times remain configured on each batch.', 'advit-ems' ); ?></p>
					<?php endif; ?>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<?php wp_nonce_field( 'advit_save_booking_settings_' . $service_key ); ?>
						<input type="hidden" name="action" value="advit_save_booking_settings">
						<input type="hidden" name="service_key" value="<?php echo esc_attr( $service_key ); ?>">
						<p><label><input type="checkbox" name="schedule[enabled]" value="1" <?php checked( ! empty( $service_settings['enabled'] ) ); ?>> <?php esc_html_e( 'Accept bookings for this service', 'advit-ems' ); ?></label></p>
						<?php if ( in_array( $service_key, self::EXACT_DATE_SERVICE_KEYS, true ) ) : ?>
							<fieldset class="advit-booking-date-mode"><legend><?php esc_html_e( 'Date availability', 'advit-ems' ); ?></legend>
								<label><input type="radio" name="schedule[mode]" value="weekly" data-booking-schedule-mode <?php checked( 'weekly' === $service_settings['mode'] ); ?>> <?php esc_html_e( 'Repeat on selected weekdays', 'advit-ems' ); ?></label>
								<label><input type="radio" name="schedule[mode]" value="specific_dates" data-booking-schedule-mode <?php checked( 'specific_dates' === $service_settings['mode'] ); ?>> <?php esc_html_e( 'Choose specific dates', 'advit-ems' ); ?></label>
							</fieldset>
							<div class="advit-booking-specific-dates" data-specific-date-panel<?php echo 'specific_dates' === $service_settings['mode'] ? '' : ' hidden'; ?>>
								<p class="description"><?php esc_html_e( 'Select up to 100 dates. Only these dates will be available for booking; the opening hours and slot length above apply to each date.', 'advit-ems' ); ?></p>
								<div class="advit-event-date-fallback" data-booking-date-fallback><label><?php esc_html_e( 'Add a date (calendar requires JavaScript)', 'advit-ems' ); ?><input type="date" name="schedule[dates][]" min="<?php echo esc_attr( $booking_min_date ); ?>" max="<?php echo esc_attr( $booking_max_date ); ?>"></label></div>
								<div class="advit-admin-date-picker" data-booking-date-picker data-min-date="<?php echo esc_attr( $booking_min_date ); ?>" data-max-date="<?php echo esc_attr( $booking_max_date ); ?>" data-selected-dates="<?php echo esc_attr( wp_json_encode( $service_settings['dates'] ) ); ?>">
									<div class="advit-admin-date-picker__toolbar">
										<button type="button" class="button" data-calendar-previous aria-label="<?php esc_attr_e( 'Previous month', 'advit-ems' ); ?>">‹</button>
										<strong data-calendar-month-label></strong>
										<button type="button" class="button" data-calendar-next aria-label="<?php esc_attr_e( 'Next month', 'advit-ems' ); ?>">›</button>
										<label><?php esc_html_e( 'Calendar', 'advit-ems' ); ?>
											<select data-calendar-system>
												<option value="ad"><?php esc_html_e( 'English (AD)', 'advit-ems' ); ?></option>
												<option value="bs"><?php esc_html_e( 'Nepali (BS)', 'advit-ems' ); ?></option>
											</select>
										</label>
									</div>
									<div class="advit-admin-date-picker__grid" role="grid" aria-label="<?php esc_attr_e( 'Choose one or more booking dates', 'advit-ems' ); ?>" data-calendar-grid></div>
									<div class="advit-admin-date-picker__selection">
										<strong><?php esc_html_e( 'Selected dates', 'advit-ems' ); ?></strong>
										<div data-selected-date-list>
											<?php if ( empty( $service_settings['dates'] ) ) : ?><p class="description"><?php esc_html_e( 'No dates selected yet.', 'advit-ems' ); ?></p><?php endif; ?>
											<?php foreach ( $service_settings['dates'] as $selected_date ) : ?><input type="hidden" name="schedule[dates][]" value="<?php echo esc_attr( $selected_date ); ?>"><?php endforeach; ?>
										</div>
									</div>
								</div>
							</div>
						<?php endif; ?>
						<fieldset data-weekly-days-fieldset><legend><?php esc_html_e( 'Available weekdays (used in weekly mode)', 'advit-ems' ); ?></legend>
							<?php foreach ( self::weekday_options() as $day => $day_label ) : ?>
								<label style="margin-right:12px"><input type="checkbox" name="schedule[weekdays][]" value="<?php echo esc_attr( (string) $day ); ?>" <?php checked( in_array( $day, $service_settings['weekdays'], true ) ); ?>> <?php echo esc_html( $day_label ); ?></label>
							<?php endforeach; ?>
						</fieldset>
						<p><label><?php esc_html_e( 'Opening time', 'advit-ems' ); ?> <input type="time" name="schedule[start_time]" value="<?php echo esc_attr( $service_settings['start_time'] ); ?>" required></label>
						<label><?php esc_html_e( 'Closing time', 'advit-ems' ); ?> <input type="time" name="schedule[end_time]" value="<?php echo esc_attr( $service_settings['end_time'] ); ?>" required></label></p>
						<p><label><?php esc_html_e( 'Slot length (minutes)', 'advit-ems' ); ?> <input type="number" name="schedule[slot_minutes]" min="15" max="120" step="15" value="<?php echo esc_attr( (string) $service_settings['slot_minutes'] ); ?>" required></label>
						<label><?php esc_html_e( 'Maximum students per time slot', 'advit-ems' ); ?> <input type="number" name="schedule[slot_capacity]" min="1" max="500" value="<?php echo esc_attr( (string) $service_settings['slot_capacity'] ); ?>" required></label>
						<label><?php esc_html_e( 'Booking horizon (days, maximum 180)', 'advit-ems' ); ?> <input type="number" name="schedule[horizon_days]" min="1" max="180" value="<?php echo esc_attr( (string) $service_settings['horizon_days'] ); ?>" required></label></p>
						<?php submit_button( sprintf( __( 'Save %s Schedule', 'advit-ems' ), $service_label ) ); ?>
					</form>
				</section>
			<?php endforeach; ?>
			<?php self::render_admin_calendar( $calendar_month ); ?>
			<h2><?php esc_html_e( 'Booking requests and payments', 'advit-ems' ); ?></h2>
			<p><?php esc_html_e( 'Set the fee when approving a request. The applicant receives a secure payment link; the appointment is confirmed after staff verifies payment.', 'advit-ems' ); ?></p>
			<?php if ( empty( $requests ) ) : ?>
				<p><?php esc_html_e( 'No pending booking requests.', 'advit-ems' ); ?></p>
			<?php else : ?>
				<table class="wp-list-table widefat fixed striped">
					<thead><tr><th><?php esc_html_e( 'Applicant', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Request', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Requested slot', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Fee / payment', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Review', 'advit-ems' ); ?></th></tr></thead>
					<tbody>
						<?php foreach ( $requests as $request ) : ?>
							<?php
							$request_month = substr( (string) $request->visit_date, 0, 7 );
							$calendar_url = add_query_arg( array( 'page' => 'advit-booking-requests', 'calendar_month' => $request_month ), admin_url( 'admin.php' ) ) . '#advit-booking-calendar';
							?>
							<tr id="advit-booking-request-<?php echo esc_attr( (string) $request->id ); ?>">
								<td><strong><?php echo esc_html( $request->full_name ); ?></strong><br><?php echo esc_html( $request->email ); ?><br><?php echo esc_html( $request->phone ); ?></td>
								<td><?php echo esc_html( $request->purpose ); ?></td>
								<td><?php echo esc_html( $request->visit_date . ' ' . self::format_requested_time( $request->visit_date, substr( (string) $request->visit_time, 0, 5 ), wp_timezone()->getName() ) ); ?><br><small><?php echo esc_html( sprintf( __( 'Visitor time: %s', 'advit-ems' ), self::format_requested_time( $request->visit_date, substr( (string) $request->visit_time, 0, 5 ), self::is_valid_timezone( (string) $request->visitor_timezone ) ? (string) $request->visitor_timezone : wp_timezone()->getName() ) ) ); ?></small><br><a href="<?php echo esc_url( $calendar_url ); ?>"><?php esc_html_e( 'View date in calendar', 'advit-ems' ); ?></a></td>
								<td><?php echo esc_html( number_format_i18n( (float) $request->amount_due, 2 ) ); ?> NPR<br><?php echo Advit_Admin::status_badge( (string) $request->payment_status ); ?><?php if ( '' !== (string) $request->payment_reference ) : ?><br><small><?php echo esc_html( sprintf( __( 'Reference: %s', 'advit-ems' ), (string) $request->payment_reference ) ); ?></small><?php endif; ?></td>
								<td>
									<?php echo Advit_Admin::status_badge( (string) $request->status ); ?>
									<?php if ( 'pending' === (string) $request->status ) : ?>
										<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline-block;margin:0 6px 6px 0">
											<?php wp_nonce_field( 'advit_review_booking_' . (int) $request->id ); ?>
											<input type="hidden" name="action" value="advit_review_booking_request"><input type="hidden" name="booking_id" value="<?php echo esc_attr( (string) $request->id ); ?>"><input type="hidden" name="decision" value="confirm">
											<label><?php esc_html_e( 'Fee (NPR)', 'advit-ems' ); ?><input type="number" name="amount_due" min="0.01" step="0.01" value="<?php echo esc_attr( (string) max( 0, (float) $request->amount_due ) ); ?>" required></label>
											<button type="submit" class="button button-primary"><?php esc_html_e( 'Approve & send payment link', 'advit-ems' ); ?></button>
										</form>
										<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline-block;margin:0 6px 6px 0">
											<?php wp_nonce_field( 'advit_review_booking_' . (int) $request->id ); ?><input type="hidden" name="action" value="advit_review_booking_request"><input type="hidden" name="booking_id" value="<?php echo esc_attr( (string) $request->id ); ?>"><input type="hidden" name="decision" value="reject">
											<button type="submit" class="button"><?php esc_html_e( 'Decline', 'advit-ems' ); ?></button>
										</form>
									<?php else : ?>
										<?php Advit_Booking_Payments::render_payment_controls( 'appointment', (int) $request->id, (string) $request->payment_status ); ?>
									<?php endif; ?>
									<?php Advit_Booking_Payments::render_management_controls( 'appointment', (int) $request->id, (string) $request->status ); ?>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</div>
		<?php
	}

	public static function handle_submission(): void {
		check_admin_referer( 'advit_submit_booking_request', 'advit_booking_nonce' );
		$form_id = sanitize_key( self::post_string( 'booking_form_id' ) );
		$return_url = self::post_string( 'booking_return_url' );
		$full_name = self::post_string( 'full_name' );
		$email = sanitize_email( self::post_string( 'email' ) );
		$phone = self::post_string( 'phone' );
		$type = sanitize_key( self::post_string( 'booking_type' ) );
		$course = self::post_string( 'course' );
		$schedule_key = self::schedule_key_for_form( $form_id, $type, $course );
		$settings = self::get_service_settings( $schedule_key );
		if ( empty( $settings['enabled'] ) ) {
			self::redirect_public( 'error', $form_id, $return_url );
		}
		$date = self::post_string( 'visit_date' );
		$time = self::post_string( 'visit_time' );
		$timezone = self::post_string( 'visitor_timezone' );
		if ( '' === $full_name || strlen( $full_name ) > 160 || ! is_email( $email ) || ! preg_match( '/^[0-9+\s().-]{7,40}$/', $phone ) || ! in_array( $type, array( 'consultation', 'exam_booking', 'class_request' ), true ) || ( 'exam_booking' === $type && '' === $course ) || strlen( $course ) > 100 || ! self::is_valid_timezone( $timezone ) || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) || ! checkdate( (int) substr( $date, 5, 2 ), (int) substr( $date, 8, 2 ), (int) substr( $date, 0, 4 ) ) || ! self::is_valid_slot( $date, $time, $settings ) ) {
			self::redirect_public( 'unavailable', $form_id, $return_url );
		}
		global $wpdb;
		$table = $wpdb->prefix . 'advit_frontdesk_visits';
		$wpdb->query( 'START TRANSACTION' );
		$conflict = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$table} WHERE visit_date = %s AND visit_time = %s AND status IN ('pending','scheduled','arrived')",
				$date,
				$time
			)
		);
		if ( $conflict >= (int) $settings['slot_capacity'] ) {
			$wpdb->query( 'ROLLBACK' );
			self::redirect_public( 'unavailable', $form_id, $return_url );
		}
		$type_labels = array(
			'exam_booking' => sprintf( __( 'Official %s exam-date assistance request', 'advit-ems' ), '' !== $course ? $course : __( 'test', 'advit-ems' ) ),
			'class_request' => __( 'Class information request', 'advit-ems' ),
			'consultation' => __( 'Education consultation', 'advit-ems' ),
		);
		$type_label = $type_labels[ $type ];
		$purpose = $type_label . ( '' !== $course ? ': ' . $course : '' );
		$inserted = $wpdb->insert(
			$table,
			array(
				'visit_date' => $date,
				'visit_time' => $time,
				'full_name' => $full_name,
				'email' => $email,
				'phone' => $phone,
				'purpose' => $purpose,
				'status' => 'pending',
				'created_by' => 0,
				'booking_source' => 'public',
				'visitor_timezone' => $timezone,
				'created_at' => current_time( 'mysql' ),
			),
			array( '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%s', '%s' )
		);
		if ( false === $inserted ) {
			$wpdb->query( 'ROLLBACK' );
			error_log( 'ADVIT public booking request could not be saved: ' . $wpdb->last_error );
			self::redirect_public( 'error', $form_id, $return_url );
		}
		$request_id = (int) $wpdb->insert_id;
		if ( false === $wpdb->query( 'COMMIT' ) ) {
			$wpdb->query( 'ROLLBACK' );
			error_log( 'ADVIT public booking transaction could not be committed.' );
			self::redirect_public( 'error', $form_id, $return_url );
		}
		$dashboard_notified = Advit_Reception_Workspace::notify_super_admins_new_public_booking( $full_name, sprintf( '%s · %s %s', $purpose, $date, $time ) );
		$admin_recipients = array( Advit_Account_Management::admin_notification_email() );
		$requested_local_time = self::format_requested_time( $date, $time, $timezone );
		$site_time = self::format_requested_time( $date, $time, wp_timezone()->getName() );
		$admin_message = sprintf( "New ADVIT booking request\n\nName: %s\nEmail: %s\nPhone: %s\nRequested visitor-local time: %s (%s)\nADVIT schedule date/time: %s %s (%s)\nRequest: %s\n\nStatus: Pending staff confirmation.", $full_name, $email, $phone, $requested_local_time, $timezone, $date, $site_time, wp_timezone()->getName(), $purpose );
		$admin_mail_sent = wp_mail( $admin_recipients, __( 'New ADVIT booking request', 'advit-ems' ), $admin_message );
		$reception_recipients = array();
		foreach ( get_users( array( 'role' => 'advit_receptionist', 'number' => 200 ) ) as $reception_user ) {
			$reception_email = sanitize_email( (string) $reception_user->user_email );
			if ( is_email( $reception_email ) ) {
				$reception_recipients[] = $reception_email;
			}
		}
		$reception_recipients = array_values( array_unique( $reception_recipients ) );
		$reception_mail_sent = ! empty( $reception_recipients );
		foreach ( $reception_recipients as $reception_recipient ) {
			if ( ! wp_mail( $reception_recipient, __( 'New exam-date assistance request', 'advit-ems' ), $admin_message ) ) {
				$reception_mail_sent = false;
			}
		}
		$student_mail_sent = wp_mail(
			$email,
			__( 'ADVIT received your appointment request', 'advit-ems' ),
			sprintf( "Hello %s,\n\nWe received your request for the ADVIT schedule date %s. Your local time is %s (%s).\nRequest: %s\n\nThis is not a confirmed appointment. ADVIT staff will contact you after reviewing the requested time.", $full_name, $date, $requested_local_time, $timezone, $purpose )
		);
		if ( ! $admin_mail_sent || ! $reception_mail_sent || ! $student_mail_sent || ! $dashboard_notified ) {
			error_log( 'ADVIT public booking notification failed for request ID ' . $request_id . '. Admin sent=' . ( $admin_mail_sent ? 'yes' : 'no' ) . '; Reception sent=' . ( $reception_mail_sent ? 'yes' : 'no' ) . '; requester sent=' . ( $student_mail_sent ? 'yes' : 'no' ) . '; Super Admin dashboard notified=' . ( $dashboard_notified ? 'yes' : 'no' ) . '.' );
			advit_audit( 'booking_request_notification_failed', 'bookings', $request_id, array( 'admin_mail_sent' => (bool) $admin_mail_sent, 'reception_mail_sent' => (bool) $reception_mail_sent, 'reception_recipient_count' => count( $reception_recipients ), 'requester_mail_sent' => (bool) $student_mail_sent, 'dashboard_notified' => (bool) $dashboard_notified ) );
			self::redirect_public( 'notification_error', $form_id, $return_url );
		}
		advit_audit( 'booking_request_submitted', 'bookings', $request_id, array( 'booking_date' => $date ) );
		self::redirect_public( 'sent', $form_id, $return_url );
	}

	public static function handle_save_settings(): void {
		if ( ! self::can_manage() ) {
			wp_die( esc_html__( 'Forbidden', 'advit-ems' ), '', array( 'response' => 403 ) );
		}
		$service_key = isset( $_POST['service_key'] ) && is_string( $_POST['service_key'] ) ? sanitize_key( wp_unslash( $_POST['service_key'] ) ) : '';
		if ( ! in_array( $service_key, self::SERVICE_KEYS, true ) ) {
			wp_die( esc_html__( 'Choose a valid booking service.', 'advit-ems' ), '', array( 'response' => 400 ) );
		}
		check_admin_referer( 'advit_save_booking_settings_' . $service_key );
		$schedule = isset( $_POST['schedule'] ) && is_array( $_POST['schedule'] ) ? wp_unslash( $_POST['schedule'] ) : array();
		$mode_raw = array_key_exists( 'mode', $schedule ) ? ( is_string( $schedule['mode'] ) ? sanitize_key( $schedule['mode'] ) : '' ) : 'weekly';
		$mode = $mode_raw;
		$mode_is_valid = in_array( $mode, array( 'weekly', 'specific_dates' ), true ) && ( 'weekly' === $mode || in_array( $service_key, self::EXACT_DATE_SERVICE_KEYS, true ) );
		$weekdays_raw = isset( $schedule['weekdays'] ) && is_array( $schedule['weekdays'] ) ? $schedule['weekdays'] : array();
		$weekdays = array_values( array_unique( array_filter( array_map( static function ( $day ): int { return is_scalar( $day ) ? absint( $day ) : -1; }, $weekdays_raw ), static function ( int $day ): bool { return $day >= 0 && $day <= 6; } ) ) );
		$start = isset( $schedule['start_time'] ) && is_string( $schedule['start_time'] ) ? sanitize_text_field( $schedule['start_time'] ) : '';
		$end = isset( $schedule['end_time'] ) && is_string( $schedule['end_time'] ) ? sanitize_text_field( $schedule['end_time'] ) : '';
		$slot_raw = isset( $schedule['slot_minutes'] ) && is_scalar( $schedule['slot_minutes'] ) ? (string) $schedule['slot_minutes'] : '';
		$capacity_raw = isset( $schedule['slot_capacity'] ) && is_scalar( $schedule['slot_capacity'] ) ? (string) $schedule['slot_capacity'] : '';
		$horizon_raw = isset( $schedule['horizon_days'] ) && is_scalar( $schedule['horizon_days'] ) ? (string) $schedule['horizon_days'] : '';
		$slot = ctype_digit( $slot_raw ) ? (int) $slot_raw : 0;
		$slot_capacity = ctype_digit( $capacity_raw ) ? (int) $capacity_raw : 0;
		$horizon = ctype_digit( $horizon_raw ) ? (int) $horizon_raw : 0;
		$dates_raw = isset( $schedule['dates'] ) && is_array( $schedule['dates'] ) ? $schedule['dates'] : array();
		$dates = $horizon >= 1 && $horizon <= self::MAX_HORIZON_DAYS ? self::normalize_schedule_dates( $dates_raw, $horizon, 'specific_dates' === $mode ) : null;
		$existing_settings = self::get_service_settings( $service_key );
		if ( empty( $weekdays ) && 'specific_dates' === $mode ) {
			$weekdays = $existing_settings['weekdays'];
		}
		if ( ! $mode_is_valid || ( 'weekly' === $mode && empty( $weekdays ) ) || ( 'specific_dates' === $mode && ( null === $dates || empty( $dates ) ) ) || ! self::valid_time( $start ) || ! self::valid_time( $end ) || self::minutes( $start ) >= self::minutes( $end ) || $slot < 15 || $slot > 120 || 0 !== $slot % 15 || $slot > self::minutes( $end ) - self::minutes( $start ) || $slot_capacity < 1 || $slot_capacity > 500 || $horizon < 1 || $horizon > self::MAX_HORIZON_DAYS ) {
			wp_die( esc_html__( 'Choose valid dates, weekdays, times, slot length, student capacity from 1 to 500, and a booking horizon from 1 to 180 days. Specific-date mode requires at least one future date.', 'advit-ems' ), '', array( 'response' => 400 ) );
		}
		$source = get_option( self::SETTINGS_OPTION, array() );
		$source = is_array( $source ) ? $source : array();
		$services = isset( $source['services'] ) && is_array( $source['services'] ) ? $source['services'] : array();
		$services[ $service_key ] = array(
			'enabled' => isset( $schedule['enabled'] ) && '1' === (string) $schedule['enabled'],
			'weekdays' => $weekdays,
			'mode' => $mode,
			'dates' => $dates,
			'start_time' => $start,
			'end_time' => $end,
			'slot_minutes' => $slot,
			'slot_capacity' => $slot_capacity,
			'horizon_days' => $horizon,
		);
		$source['services'] = $services;
		update_option( self::SETTINGS_OPTION, $source, false );
		wp_safe_redirect( add_query_arg( 'booking_reviewed', 'saved', admin_url( 'admin.php?page=advit-booking-requests' ) ) );
		exit;
	}

	public static function handle_export_frontdesk_bookings(): void {
		if ( ! self::can_manage() ) {
			wp_die( esc_html__( 'Forbidden', 'advit-ems' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'advit_export_frontdesk_bookings' );
		global $wpdb;
		$from = isset( $_POST['export_from'] ) && is_string( $_POST['export_from'] ) ? sanitize_text_field( wp_unslash( $_POST['export_from'] ) ) : '';
		$to = isset( $_POST['export_to'] ) && is_string( $_POST['export_to'] ) ? sanitize_text_field( $_POST['export_to'] ) : '';
		$valid_from = self::valid_date( $from );
		$valid_to = self::valid_date( $to );
		$where = '1 = 1';
		$params = array();
		if ( $valid_from ) {
			$where .= ' AND visit_date >= %s';
			$params[] = $from;
		}
		if ( $valid_to ) {
			$where .= ' AND visit_date <= %s';
			$params[] = $to;
		}
		$sql = "SELECT v.*, s.full_name AS student_name, s.student_code
			FROM {$wpdb->prefix}advit_frontdesk_visits v
			LEFT JOIN {$wpdb->prefix}advit_students s ON s.id = v.student_id
			WHERE {$where}
			ORDER BY v.visit_date DESC, v.visit_time DESC";
		$rows = $params ? $wpdb->get_results( $wpdb->prepare( $sql, $params ) ) : $wpdb->get_results( $sql );
		if ( ! is_array( $rows ) ) {
			wp_die( esc_html__( 'The booking export could not be prepared.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="advit-bookings-' . current_time( 'Y-m-d' ) . '.csv"' );
		header( 'X-Content-Type-Options: nosniff' );
		$output = fopen( 'php://output', 'w' );
		if ( false === $output ) {
			wp_die( esc_html__( 'The booking CSV could not be downloaded.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		echo "\xEF\xBB\xBF";
		fputcsv( $output, array( 'Date', 'Time', 'Source', 'Visitor', 'Phone', 'Email', 'Purpose', 'Status', 'Fee NPR', 'Payment status', 'Payment method', 'Payment reference', 'Linked student', 'Student code' ) );
		foreach ( $rows as $row ) {
			fputcsv( $output, array(
				$row->visit_date,
				substr( (string) $row->visit_time, 0, 5 ),
				$row->booking_source,
				$row->full_name,
				$row->phone,
				$row->email,
				$row->purpose,
				$row->status,
				$row->amount_due,
				$row->payment_status,
				$row->payment_method,
				$row->payment_reference,
				$row->student_name ?: '',
				$row->student_code ?: '',
			) );
		}
		fclose( $output );
		exit;
	}

	public static function handle_review(): void {
		if ( ! self::can_manage() ) {
			wp_die( esc_html__( 'Forbidden', 'advit-ems' ), '', array( 'response' => 403 ) );
		}
		$booking_id = absint( $_POST['booking_id'] ?? 0 );
		check_admin_referer( 'advit_review_booking_' . $booking_id );
		$decision = sanitize_key( self::post_string( 'decision' ) );
		if ( ! in_array( $decision, array( 'confirm', 'reject' ), true ) ) {
			wp_die( esc_html__( 'Invalid booking review decision.', 'advit-ems' ), '', array( 'response' => 400 ) );
		}
		global $wpdb;
		$table = $wpdb->prefix . 'advit_frontdesk_visits';
		$request = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d AND booking_source = 'public' AND status = 'pending' LIMIT 1", $booking_id ) );
		if ( ! $request ) {
			wp_die( esc_html__( 'This booking request is no longer pending review.', 'advit-ems' ), '', array( 'response' => 409 ) );
		}
		if ( 'confirm' === $decision ) {
			$conflict = (int) $wpdb->get_var(
				$wpdb->prepare(
					"SELECT COUNT(*) FROM {$table} WHERE id <> %d AND visit_date = %s AND visit_time = %s AND status IN ('pending','scheduled','arrived')",
					$booking_id,
					$request->visit_date,
					$request->visit_time
				)
			);
			if ( $conflict > 0 ) {
				wp_die( esc_html__( 'Another request or appointment already uses this time slot. Review the calendar and resolve the conflict before approving.', 'advit-ems' ), '', array( 'response' => 409 ) );
			}
			$schedule_key = self::schedule_key_from_purpose( (string) $request->purpose );
			if ( ! self::is_valid_slot( (string) $request->visit_date, substr( (string) $request->visit_time, 0, 5 ), self::get_service_settings( $schedule_key ) ) ) {
				wp_die( esc_html__( 'This requested slot is no longer within the service schedule. Update the schedule or ask the applicant to choose another time.', 'advit-ems' ), '', array( 'response' => 409 ) );
			}
			$raw_amount = $_POST['amount_due'] ?? '';
			$amount = is_scalar( $raw_amount ) && is_numeric( $raw_amount ) ? round( (float) $raw_amount, 2 ) : 0.0;
			if ( ! is_finite( $amount ) || $amount <= 0 ) {
				wp_die( esc_html__( 'Enter a booking fee greater than zero before approving this request.', 'advit-ems' ), '', array( 'response' => 400 ) );
			}
			if ( ! Advit_Booking_Payments::approve( 'appointment', $booking_id, $amount ) ) {
				wp_die( esc_html__( 'The booking could not be approved. Refresh and retry.', 'advit-ems' ), '', array( 'response' => 409 ) );
			}
			wp_safe_redirect( add_query_arg( 'booking_reviewed', 'confirmed', admin_url( 'admin.php?page=advit-booking-requests' ) ) );
			exit;
		}
		$new_status = 'cancelled';
		$updated = $wpdb->update(
			$table,
			array( 'status' => $new_status ),
			array( 'id' => $booking_id, 'status' => 'pending', 'booking_source' => 'public' ),
			array( '%s' ),
			array( '%d', '%s', '%s' )
		);
		if ( 1 !== $updated ) {
			wp_die( esc_html__( 'The booking status could not be updated. Refresh and retry.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		advit_audit( 'booking_request_' . $new_status, 'bookings', $booking_id, array( 'visit_date' => $request->visit_date ) );
		if ( is_email( (string) $request->email ) ) {
			$visitor_timezone = self::is_valid_timezone( (string) $request->visitor_timezone ) ? (string) $request->visitor_timezone : wp_timezone()->getName();
			$message = 'scheduled' === $new_status
				? sprintf( __( 'ADVIT confirmed your appointment. It is scheduled for %1$s (%2$s) in your timezone; the ADVIT schedule date is %3$s.', 'advit-ems' ), self::format_requested_time( $request->visit_date, substr( (string) $request->visit_time, 0, 5 ), $visitor_timezone ), $visitor_timezone, $request->visit_date )
				: __( 'ADVIT could not confirm the requested slot. Please contact us to choose another time.', 'advit-ems' );
			if ( ! wp_mail( (string) $request->email, __( 'ADVIT booking request update', 'advit-ems' ), $message ) ) {
				error_log( 'ADVIT booking status email could not be sent for request ID ' . $booking_id );
			}
		}
		wp_safe_redirect( add_query_arg( 'booking_reviewed', 'confirm' === $decision ? 'confirmed' : 'rejected', admin_url( 'admin.php?page=advit-booking-requests' ) ) );
		exit;
	}

	private static function get_settings( string $service_key = 'general' ): array {
		$stored = get_option( self::SETTINGS_OPTION, array() );
		$stored = is_array( $stored ) ? $stored : array();
		$legacy = $stored;
		unset( $legacy['services'] );
		$services = isset( $stored['services'] ) && is_array( $stored['services'] ) ? $stored['services'] : array();
		$service_specific = isset( $services[ $service_key ] ) && is_array( $services[ $service_key ] );
		$source = $service_specific ? $services[ $service_key ] : ( in_array( $service_key, self::EVENT_SERVICE_KEYS, true ) ? array() : $legacy );
		$event_defaults = in_array( $service_key, self::EVENT_SERVICE_KEYS, true );
		$default_weekdays = $event_defaults ? array( 0, 1, 2, 3, 4, 5, 6 ) : array( 1, 2, 3, 4, 5 );
		$weekdays = isset( $source['weekdays'] ) && is_array( $source['weekdays'] ) ? array_values( array_unique( array_filter( array_map( 'absint', $source['weekdays'] ), static function ( int $day ): bool { return $day >= 0 && $day <= 6; } ) ) ) : $default_weekdays;
		$default_start = $event_defaults ? '00:00' : '09:00';
		$default_end = $event_defaults ? '23:59' : '17:00';
		$start = isset( $source['start_time'] ) && self::valid_time( (string) $source['start_time'] ) ? (string) $source['start_time'] : $default_start;
		$end = isset( $source['end_time'] ) && self::valid_time( (string) $source['end_time'] ) ? (string) $source['end_time'] : $default_end;
		$slot = isset( $source['slot_minutes'] ) ? absint( $source['slot_minutes'] ) : 30;
		$slot_capacity = isset( $source['slot_capacity'] ) ? absint( $source['slot_capacity'] ) : 10;
		$slot_capacity = $slot_capacity >= 1 && $slot_capacity <= 500 ? $slot_capacity : 10;
		$horizon = isset( $source['horizon_days'] ) ? absint( $source['horizon_days'] ) : ( $event_defaults ? self::MAX_HORIZON_DAYS : 30 );
		$horizon = $horizon >= 1 && $horizon <= self::MAX_HORIZON_DAYS ? $horizon : ( $event_defaults ? self::MAX_HORIZON_DAYS : 30 );
		$mode = in_array( $service_key, self::EXACT_DATE_SERVICE_KEYS, true ) && isset( $source['mode'] ) && 'specific_dates' === $source['mode'] ? 'specific_dates' : 'weekly';
		$dates = self::normalize_schedule_dates( $source['dates'] ?? array(), $horizon, false );
		return array(
			'enabled' => array_key_exists( 'enabled', $source ) ? ! empty( $source['enabled'] ) : true,
			'weekdays' => empty( $weekdays ) ? $default_weekdays : $weekdays,
			'mode' => $mode,
			'dates' => null === $dates ? array() : $dates,
			'start_time' => $start,
			'end_time' => self::minutes( $start ) < self::minutes( $end ) ? $end : $default_end,
			'slot_minutes' => $slot >= 15 && $slot <= 120 && 0 === $slot % 15 ? $slot : ( $event_defaults ? 15 : 30 ),
			'slot_capacity' => $slot_capacity,
			'horizon_days' => $horizon,
		);
	}

	public static function get_service_settings( string $service_key ): array {
		return in_array( $service_key, self::SERVICE_KEYS, true ) ? self::get_settings( $service_key ) : self::get_settings();
	}

	public static function is_service_event_allowed( string $service_key, string $date, string $start_time, string $end_time ): bool {
		if ( ! in_array( $service_key, self::EVENT_SERVICE_KEYS, true ) ) {
			return false;
		}
		$settings = self::get_service_settings( $service_key );
		$timezone = wp_timezone();
		$selected = DateTimeImmutable::createFromFormat( '!Y-m-d', $date, $timezone );
		$start = DateTimeImmutable::createFromFormat( '!H:i', substr( $start_time, 0, 5 ), $timezone );
		$end = DateTimeImmutable::createFromFormat( '!H:i', substr( $end_time, 0, 5 ), $timezone );
		$today = new DateTimeImmutable( current_time( 'Y-m-d' ), $timezone );
		if (
			empty( $settings['enabled'] )
			|| ! $selected
			|| $selected->format( 'Y-m-d' ) !== $date
			|| $selected < $today
			|| $selected > $today->modify( '+' . (int) $settings['horizon_days'] . ' days' )
			|| ! in_array( (int) $selected->format( 'w' ), $settings['weekdays'], true )
			|| ! $start
			|| ! $end
		) {
			return false;
		}
		$start_minute = self::minutes( $start->format( 'H:i' ) );
		$end_minute = self::minutes( $end->format( 'H:i' ) );
		$opening_minute = self::minutes( $settings['start_time'] );
		return $start_minute >= $opening_minute
			&& $end_minute <= self::minutes( $settings['end_time'] )
			&& $end_minute > $start_minute;
	}

	private static function schedule_key_for_form( string $form_id, string $type, string $course ): string {
		$form_schedules = array(
			'pte-exam' => 'pte_exam',
			'ielts-exam' => 'ielts_exam',
			'duolingo-exam' => 'duolingo_exam',
			'pte-class' => 'online_class',
		);
		if ( isset( $form_schedules[ $form_id ] ) ) {
			return $form_schedules[ $form_id ];
		}
		if ( 'class_request' === $type ) {
			return 'online_class';
		}
		$course = strtolower( $course );
		if ( false !== strpos( $course, 'duolingo' ) ) {
			return 'duolingo_exam';
		}
		if ( false !== strpos( $course, 'ielts' ) ) {
			return 'ielts_exam';
		}
		if ( false !== strpos( $course, 'pte' ) ) {
			return 'pte_exam';
		}
		return 'general';
	}

	private static function schedule_key_from_purpose( string $purpose ): string {
		$purpose = strtolower( $purpose );
		if ( false !== strpos( $purpose, 'class information request' ) ) {
			return 'online_class';
		}
		if ( false !== strpos( $purpose, 'duolingo' ) ) {
			return 'duolingo_exam';
		}
		if ( false !== strpos( $purpose, 'ielts' ) ) {
			return 'ielts_exam';
		}
		if ( false !== strpos( $purpose, 'pte' ) ) {
			return 'pte_exam';
		}
		return 'general';
	}

	private static function service_schedule_labels(): array {
		return array(
			'pte_exam' => __( 'PTE date booking', 'advit-ems' ),
			'ielts_exam' => __( 'IELTS date booking', 'advit-ems' ),
			'duolingo_exam' => __( 'Duolingo date booking', 'advit-ems' ),
			'online_class' => __( 'Online class booking', 'advit-ems' ),
			'demo_class' => __( 'Demo class booking', 'advit-ems' ),
			'mock_test' => __( 'Practice mock-test booking', 'advit-ems' ),
		);
	}

	private static function get_slots( array $settings ): array {
		$slots = array();
		$start = self::minutes( $settings['start_time'] );
		$end = self::minutes( $settings['end_time'] );
		for ( $minute = $start; $minute + $settings['slot_minutes'] <= $end; $minute += $settings['slot_minutes'] ) {
			$slots[] = sprintf( '%02d:%02d', intdiv( $minute, 60 ), $minute % 60 );
		}
		return $slots;
	}

	private static function get_booked_slots( string $start_date, string $end_date, int $capacity = 10 ): ?array {
		static $availability = array();
		$capacity = max( 1, min( 500, $capacity ) );
		$range_key = $start_date . '|' . $end_date . '|' . $capacity;
		if ( array_key_exists( $range_key, $availability ) ) {
			return $availability[ $range_key ];
		}
		global $wpdb;
		$table = $wpdb->prefix . 'advit_frontdesk_visits';
		$bookings = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT visit_date, visit_time, COUNT(*) AS booking_count FROM {$table}
				WHERE status IN ('pending','scheduled','arrived') AND visit_date BETWEEN %s AND %s
				GROUP BY visit_date, visit_time HAVING COUNT(*) >= %d",
				$start_date,
				$end_date,
				$capacity
			)
		);
		if ( null === $bookings ) {
			error_log( 'ADVIT public booking availability query failed: ' . $wpdb->last_error );
			return null;
		}
		$availability[ $range_key ] = array_map(
			static function ( $booking ): array {
				return array(
					'date' => (string) $booking->visit_date,
					'time' => substr( (string) $booking->visit_time, 0, 5 ),
				);
			},
			$bookings
		);
		return $availability[ $range_key ];
	}

	/**
	 * Return valid timezone identifiers for the public booking selector.
	 *
	 * @return string[]
	 */
	public static function get_timezone_options(): array {
		static $timezones = null;
		if ( null === $timezones ) {
			$timezones = DateTimeZone::listIdentifiers();
			if ( ! in_array( self::DEFAULT_TIMEZONE, $timezones, true ) ) {
				$timezones[] = self::DEFAULT_TIMEZONE;
			}
			$site_timezone = wp_timezone()->getName();
			if ( ! in_array( $site_timezone, $timezones, true ) ) {
				$timezones[] = $site_timezone;
			}
			sort( $timezones );
			$timezones = array_values( array_unique( $timezones ) );
		}
		return $timezones;
	}

	public static function is_valid_timezone( string $timezone ): bool {
		return in_array( $timezone, self::get_timezone_options(), true );
	}

	public static function get_timezone_label( string $timezone ): string {
		static $labels = array();
		if ( isset( $labels[ $timezone ] ) ) {
			return $labels[ $timezone ];
		}
		if ( ! self::is_valid_timezone( $timezone ) ) {
			return $timezone;
		}
		$zone = new DateTimeZone( $timezone );
		$offset = $zone->getOffset( new DateTimeImmutable( 'now', $zone ) );
		$offset_label = sprintf( 'UTC%s%02d:%02d', $offset < 0 ? '-' : '+', intdiv( abs( $offset ), 3600 ), intdiv( abs( $offset ) % 3600, 60 ) );
		$labels[ $timezone ] = self::DEFAULT_TIMEZONE === $timezone
			? sprintf( 'Nepal (%s, %s)', $timezone, $offset_label )
			: sprintf( '%s (%s)', $timezone, $offset_label );
		return $labels[ $timezone ];
	}

	public static function format_requested_clock( string $date, string $time, string $timezone ): string {
		$appointment = DateTimeImmutable::createFromFormat( '!Y-m-d H:i', $date . ' ' . $time, wp_timezone() );
		if ( ! $appointment || ! self::is_valid_timezone( $timezone ) ) {
			return self::format_slot_time( $time );
		}
		$local_appointment = $appointment->setTimezone( new DateTimeZone( $timezone ) );
		return wp_date( 'g:i A', $local_appointment->getTimestamp(), new DateTimeZone( $timezone ) );
	}

	public static function format_requested_time( string $date, string $time, string $timezone ): string {
		$appointment = DateTimeImmutable::createFromFormat( '!Y-m-d H:i', $date . ' ' . $time, wp_timezone() );
		if ( ! $appointment || ! self::is_valid_timezone( $timezone ) ) {
			return $time;
		}
		$local_appointment = $appointment->setTimezone( new DateTimeZone( $timezone ) );
		return wp_date( 'D, M j, Y · g:i A T', $local_appointment->getTimestamp(), new DateTimeZone( $timezone ) );
	}

	private static function format_slot_time( string $time ): string {
		$slot = DateTimeImmutable::createFromFormat( '!H:i', $time, wp_timezone() );
		return $slot ? $slot->format( 'g:i A' ) : $time;
	}

	private static function is_valid_slot( string $date, string $time, array $settings ): bool {
		if ( ! in_array( $time, self::get_slots( $settings ), true ) ) {
			return false;
		}
		$timezone = wp_timezone();
		$selected = DateTimeImmutable::createFromFormat( '!Y-m-d', $date, $timezone );
		if ( ! $selected ) {
			return false;
		}
		$is_date_allowed = 'specific_dates' === ( $settings['mode'] ?? 'weekly' )
			? in_array( $date, $settings['dates'] ?? array(), true )
			: in_array( (int) $selected->format( 'w' ), $settings['weekdays'], true );
		if ( ! $is_date_allowed ) {
			return false;
		}
		$today = new DateTimeImmutable( current_time( 'Y-m-d' ), $timezone );
		$last_day = $today->modify( '+' . (int) $settings['horizon_days'] . ' days' );
		if ( $selected < $today || $selected > $last_day ) {
			return false;
		}
		if ( $selected->format( 'Y-m-d' ) === $today->format( 'Y-m-d' ) ) {
			$requested_slot = DateTimeImmutable::createFromFormat( '!Y-m-d H:i', $date . ' ' . $time, $timezone );
			return $requested_slot && $requested_slot > new DateTimeImmutable( 'now', $timezone );
		}
		return true;
	}

	private static function normalize_schedule_dates( $raw_dates, int $horizon, bool $strict = true ): ?array {
		if ( ! is_array( $raw_dates ) ) {
			return $strict ? null : array();
		}
		$today = current_time( 'Y-m-d' );
		$last_day = ( new DateTimeImmutable( $today, wp_timezone() ) )->modify( '+' . $horizon . ' days' )->format( 'Y-m-d' );
		$dates = array();
		foreach ( $raw_dates as $raw_date ) {
			if ( ! is_string( $raw_date ) ) {
				if ( $strict ) {
					return null;
				}
				continue;
			}
			$date = sanitize_text_field( $raw_date );
			if ( '' === $date ) {
				continue;
			}
			$valid_date = (bool) preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date )
				&& checkdate( (int) substr( $date, 5, 2 ), (int) substr( $date, 8, 2 ), (int) substr( $date, 0, 4 ) );
			if ( ! $valid_date || $date < $today || $date > $last_day ) {
				if ( $strict ) {
					return null;
				}
				continue;
			}
			if ( ! in_array( $date, $dates, true ) ) {
				$dates[] = $date;
			}
			if ( count( $dates ) > 100 ) {
				return $strict ? null : array_slice( $dates, 0, 100 );
			}
		}
		return $dates;
	}

	public static function is_available_reschedule_slot( string $date, string $time, int $booking_id ): bool {
		global $wpdb;
		$booking = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT purpose FROM {$wpdb->prefix}advit_frontdesk_visits WHERE id = %d AND booking_source = 'public'",
				$booking_id
			)
		);
		if ( ! $booking ) {
			if ( '' !== (string) $wpdb->last_error ) {
				error_log( 'ADVIT booking reschedule lookup failed: ' . $wpdb->last_error );
			}
			return false;
		}
		$service_key = self::schedule_key_from_purpose( (string) ( $booking->purpose ?? '' ) );
		$settings = self::get_service_settings( $service_key );
		if ( ! self::is_valid_slot( $date, $time, $settings ) ) {
			return false;
		}
		$conflicts = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$wpdb->prefix}advit_frontdesk_visits WHERE id <> %d AND visit_date = %s AND visit_time = %s AND status IN ('pending','scheduled','arrived')",
				$booking_id,
				$date,
				$time
			)
		);
		if ( null === $conflicts ) {
			error_log( 'ADVIT booking reschedule conflict check failed: ' . $wpdb->last_error );
			return false;
		}
		return 0 === (int) $conflicts;
	}

	private static function weekday_options(): array {
		return array(
			0 => __( 'Sunday', 'advit-ems' ),
			1 => __( 'Monday', 'advit-ems' ),
			2 => __( 'Tuesday', 'advit-ems' ),
			3 => __( 'Wednesday', 'advit-ems' ),
			4 => __( 'Thursday', 'advit-ems' ),
			5 => __( 'Friday', 'advit-ems' ),
			6 => __( 'Saturday', 'advit-ems' ),
		);
	}

	private static function weekday_labels( array $days ): string {
		$labels = self::weekday_options();
		return implode( ', ', array_map( static function ( int $day ) use ( $labels ): string { return $labels[ $day ]; }, $days ) );
	}

	private static function valid_time( string $time ): bool {
		return (bool) preg_match( '/^(?:[01]\d|2[0-3]):[0-5]\d$/', $time );
	}

	private static function minutes( string $time ): int {
		$parts = array_map( 'intval', explode( ':', $time ) );
		return ( $parts[0] * 60 ) + $parts[1];
	}

	private static function post_string( string $key ): string {
		$value = $_POST[ $key ] ?? '';
		return is_string( $value ) ? sanitize_text_field( wp_unslash( $value ) ) : '';
	}

	private static function valid_date( string $date ): bool {
		if ( '' === $date ) {
			return false;
		}
		$parsed = DateTimeImmutable::createFromFormat( '!Y-m-d', $date );
		return $parsed instanceof DateTimeImmutable && $parsed->format( 'Y-m-d' ) === $date;
	}

	private static function can_manage(): bool {
		return current_user_can( 'manage_options' ) || advit_user_can( 'inquiries', 'edit' );
	}

	private static function redirect_public( string $status, string $form_id = '', string $return_url = '' ): void {
		$page = get_page_by_path( 'book-consultation' );
		$fallback = $page ? get_permalink( $page ) : home_url( '/' );
		$destination = '' !== $return_url ? wp_validate_redirect( $return_url, $fallback ) : $fallback;
		$args = array( 'advit_booking' => $status );
		if ( '' !== $form_id ) {
			$args['advit_booking_form'] = $form_id;
		}
		wp_safe_redirect( add_query_arg( $args, $destination ) );
		exit;
	}
}
