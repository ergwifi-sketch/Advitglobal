<?php
/**
 * Admin-published demo and paid mock-test dates.
 *
 * @package Advit_EMS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Advit_Event_Bookings {

	private const TYPES = array( 'mock_test', 'demo_session' );
	private const EXAM_TYPES = array( 'general', 'pte_academic', 'ielts', 'duolingo' );

	public static function init(): void {
		add_shortcode( 'advit_event_calendar', array( __CLASS__, 'render_calendar' ) );
		add_action( 'admin_menu', array( __CLASS__, 'register_menu' ) );
		add_action( 'admin_post_nopriv_advit_submit_event_booking', array( __CLASS__, 'handle_submission' ) );
		add_action( 'admin_post_advit_submit_event_booking', array( __CLASS__, 'handle_submission' ) );
		add_action( 'admin_post_advit_save_booking_event', array( __CLASS__, 'handle_save_event' ) );
		add_action( 'admin_post_advit_review_event_booking', array( __CLASS__, 'handle_review' ) );
	}

	public static function render_calendar( array $atts = array() ): string {
		wp_enqueue_script( 'advit-nepali-calendar', ADVIT_EMS_URL . 'assets/nepali-calendar.js', array(), ADVIT_EMS_VERSION, true );
		wp_enqueue_script( 'advit-booking-form', ADVIT_EMS_URL . 'assets/booking.js', array( 'advit-nepali-calendar' ), ADVIT_EMS_VERSION, true );
		$atts = shortcode_atts( array( 'type' => '' ), $atts, 'advit_event_calendar' );
		$type = sanitize_key( (string) $atts['type'] );
		if ( '' !== $type && ! in_array( $type, self::TYPES, true ) ) {
			return '';
		}

		global $wpdb;
		$table = $wpdb->prefix . 'advit_booking_events';
		$today = current_time( 'Y-m-d' );
		$month = isset( $_GET['event_month'] ) && is_string( $_GET['event_month'] ) ? absint( wp_unslash( $_GET['event_month'] ) ) : (int) current_time( 'n' );
		$year = isset( $_GET['event_year'] ) && is_string( $_GET['event_year'] ) ? absint( wp_unslash( $_GET['event_year'] ) ) : (int) current_time( 'Y' );
		if ( $month < 1 || $month > 12 || $year < (int) current_time( 'Y' ) || $year > ( (int) current_time( 'Y' ) + 2 ) ) {
			$month = (int) current_time( 'n' );
			$year = (int) current_time( 'Y' );
		}
		$calendar_system = isset( $_GET['calendar_system'] ) && is_string( $_GET['calendar_system'] ) && 'bs' === sanitize_key( wp_unslash( $_GET['calendar_system'] ) ) ? 'bs' : 'ad';
		$first_day = new DateTimeImmutable( sprintf( '%04d-%02d-01', $year, $month ), wp_timezone() );
		$month_start = $first_day->format( 'Y-m-01' );
		$month_end = $first_day->modify( 'last day of this month' )->format( 'Y-m-d' );
		$exam_filter = isset( $_GET['event_exam'] ) && is_string( $_GET['event_exam'] ) ? sanitize_key( wp_unslash( $_GET['event_exam'] ) ) : 'all';
		$exam_filters = array(
			'all' => __( 'All tests and demo classes', 'advit-ems' ),
			'pte_academic' => __( 'PTE Academic mock test', 'advit-ems' ),
			'ielts' => __( 'IELTS mock test', 'advit-ems' ),
			'duolingo' => __( 'Duolingo English Test mock', 'advit-ems' ),
			'general' => __( 'Other mock tests', 'advit-ems' ),
			'demo' => __( 'Demo class', 'advit-ems' ),
		);
		if ( ! isset( $exam_filters[ $exam_filter ] ) || ( 'demo_session' === $type && ! in_array( $exam_filter, array( 'all', 'demo' ), true ) ) || ( 'mock_test' === $type && 'demo' === $exam_filter ) ) {
			$exam_filter = 'all';
		}
		$where_type = '' !== $type ? ' AND e.event_type = %s' : '';
		$event_args = array( $month_start, $month_end );
		if ( '' !== $type ) {
			$event_args[] = $type;
		}
		$event_query = "SELECT e.*, (SELECT COUNT(*) FROM {$wpdb->prefix}advit_event_bookings b WHERE b.event_id = e.id AND b.status IN ('pending','confirmed')) AS reserved
			FROM {$table} e
			WHERE e.status = 'published' AND e.event_date BETWEEN %s AND %s {$where_type}
			ORDER BY e.event_date ASC, e.start_time ASC";
		$events = $wpdb->get_results( $wpdb->prepare( $event_query, $event_args ) );
		if ( null === $events ) {
			error_log( 'ADVIT public event calendar query failed: ' . $wpdb->last_error );
			wp_die( esc_html__( 'The event calendar could not be loaded.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		$event_dates = array();
		foreach ( $events as $event ) {
			$event_dates[ $event->event_date ][] = $event;
		}
		$prev = $first_day->modify( '-1 month' );
		$next = $first_day->modify( '+1 month' );
		$return_url = remove_query_arg( array( 'advit_event_booking', 'advit_event_id', 'advit_event_type', 'event_date', 'event_exam' ), is_front_page() ? home_url( '/' ) : ( get_permalink() ?: home_url( '/' ) ) );
		$return_url = add_query_arg( array( 'event_month' => $month, 'event_year' => $year, 'calendar_system' => $calendar_system ), $return_url );
		$status = isset( $_GET['advit_event_booking'] ) && is_string( $_GET['advit_event_booking'] ) ? sanitize_key( wp_unslash( $_GET['advit_event_booking'] ) ) : '';
		$selected_event = isset( $_GET['advit_event_id'] ) && is_string( $_GET['advit_event_id'] ) ? absint( wp_unslash( $_GET['advit_event_id'] ) ) : 0;
		$selected_event_record = null;
		foreach ( $events as $event ) {
			if ( $selected_event === (int) $event->id ) {
				$selected_event_record = $event;
				break;
			}
		}
		$selected_event_is_free_demo = $selected_event_record
			&& 'demo_session' === (string) $selected_event_record->event_type
			&& 0.0 === (float) $selected_event_record->fee;
		$selected_date = isset( $_GET['event_date'] ) && is_string( $_GET['event_date'] ) ? sanitize_text_field( wp_unslash( $_GET['event_date'] ) ) : '';
		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $selected_date ) || ! checkdate( (int) substr( $selected_date, 5, 2 ), (int) substr( $selected_date, 8, 2 ), (int) substr( $selected_date, 0, 4 ) ) || substr( $selected_date, 0, 7 ) !== $first_day->format( 'Y-m' ) ) {
			$selected_date = '';
		}
		if ( '' !== $selected_date && ! isset( $event_dates[ $selected_date ] ) ) {
			$selected_date = '';
		}
		$status_type = isset( $_GET['advit_event_type'] ) && is_string( $_GET['advit_event_type'] ) ? sanitize_key( wp_unslash( $_GET['advit_event_type'] ) ) : '';
		$show_status = '' === $type || '' === $status_type || $status_type === $type;
		$calendar_heading_id = '' !== $type ? 'advit-event-calendar-title-' . $type : 'advit-event-calendar-title';
		$prev_url = add_query_arg( array( 'event_month' => $prev->format( 'n' ), 'event_year' => $prev->format( 'Y' ), 'event_exam' => $exam_filter, 'calendar_system' => $calendar_system ), $return_url );
		$next_url = add_query_arg( array( 'event_month' => $next->format( 'n' ), 'event_year' => $next->format( 'Y' ), 'event_exam' => $exam_filter, 'calendar_system' => $calendar_system ), $return_url );
		$visible_events = $events;
		$matching_events = array_values(
			array_filter(
				$visible_events,
				static function ( $event ) use ( $exam_filter, $selected_date ): bool {
					return ( '' === $selected_date || $selected_date === (string) $event->event_date )
						&& self::matches_exam_filter( $event, $exam_filter );
				}
			)
		);
		$filter_options = $exam_filters;
		if ( 'demo_session' === $type ) {
			$filter_options = array_intersect_key( $exam_filters, array_flip( array( 'all', 'demo' ) ) );
		} elseif ( 'mock_test' === $type ) {
			unset( $filter_options['demo'] );
		}
		$filter_action = remove_query_arg( array( 'event_date', 'event_exam', 'calendar_system' ), $return_url );
		ob_start();
		?>
		<section class="advit-event-calendar" aria-labelledby="<?php echo esc_attr( $calendar_heading_id ); ?>">
			<header class="advit-event-calendar__header">
				<div><p class="advit-event-calendar__eyebrow"><?php esc_html_e( 'ADVIT SCHEDULE', 'advit-ems' ); ?></p><h2 id="<?php echo esc_attr( $calendar_heading_id ); ?>" data-calendar-month-label data-ad-label="<?php echo esc_attr( $first_day->format( 'F Y' ) ); ?>"><?php echo esc_html( $first_day->format( 'F Y' ) ); ?></h2></div>
				<nav aria-label="<?php esc_attr_e( 'Calendar month navigation', 'advit-ems' ); ?>">
					<a class="advit-event-calendar__month-link" href="<?php echo esc_url( $prev_url ); ?>" aria-label="<?php esc_attr_e( 'Previous month', 'advit-ems' ); ?>">&larr;</a>
					<a class="advit-event-calendar__month-link" href="<?php echo esc_url( $next_url ); ?>" aria-label="<?php esc_attr_e( 'Next month', 'advit-ems' ); ?>">&rarr;</a>
				</nav>
			</header>
			<label class="advit-calendar-system"><?php esc_html_e( 'Calendar', 'advit-ems' ); ?>
				<select data-calendar-system>
					<option value="ad" <?php selected( 'ad', $calendar_system ); ?>><?php esc_html_e( 'AD (English)', 'advit-ems' ); ?></option>
					<option value="bs" <?php selected( 'bs', $calendar_system ); ?>><?php esc_html_e( 'BS (Nepali)', 'advit-ems' ); ?></option>
				</select>
			</label>
			<?php if ( $show_status && 'sent' === $status && $selected_event_is_free_demo ) : ?><div class="advit-alert advit-alert-success" role="status"><?php esc_html_e( 'Your free demo request was received. Staff will confirm availability; no payment is required.', 'advit-ems' ); ?></div>
			<?php elseif ( $show_status && 'sent' === $status ) : ?><div class="advit-alert advit-alert-success" role="status"><?php esc_html_e( 'Your request was received. Staff will confirm availability and contact you about payment; this is not a confirmed booking.', 'advit-ems' ); ?></div>
			<?php elseif ( $show_status && 'unavailable' === $status ) : ?><div class="advit-alert advit-alert-error" role="alert"><?php esc_html_e( 'That event is full or no longer available. Please choose another date.', 'advit-ems' ); ?></div>
			<?php elseif ( $show_status && 'error' === $status ) : ?><div class="advit-alert advit-alert-error" role="alert"><?php esc_html_e( 'The request could not be submitted. Check your details and try again.', 'advit-ems' ); ?></div>
			<?php elseif ( $show_status && 'notification_error' === $status ) : ?><div class="advit-alert advit-alert-error" role="alert"><?php esc_html_e( 'Your request was saved, but staff notification could not be confirmed. Please contact ADVIT to verify it.', 'advit-ems' ); ?></div>
			<?php elseif ( $show_status && 'account_required' === $status ) : ?><div class="advit-alert advit-alert-error" role="alert"><?php esc_html_e( 'You can request a place without an account. Enter your contact details below.', 'advit-ems' ); ?></div><?php endif; ?>
			<form class="advit-event-calendar__filter" method="get" action="<?php echo esc_url( $filter_action . '#advit-event-schedule-list' ); ?>" data-event-calendar-filter>
				<input type="hidden" name="event_month" value="<?php echo esc_attr( (string) $month ); ?>">
				<input type="hidden" name="event_year" value="<?php echo esc_attr( (string) $year ); ?>">
				<input type="hidden" name="calendar_system" value="<?php echo esc_attr( $calendar_system ); ?>">
				<label><?php esc_html_e( 'Show schedule for', 'advit-ems' ); ?>
					<select name="event_exam">
						<?php foreach ( $filter_options as $filter_value => $filter_label ) : ?>
							<option value="<?php echo esc_attr( $filter_value ); ?>" <?php selected( $exam_filter, $filter_value ); ?>><?php echo esc_html( $filter_label ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
				<button type="submit"><?php esc_html_e( 'Show dates', 'advit-ems' ); ?></button>
			</form>
			<div class="advit-event-calendar__grid" role="grid" aria-label="<?php echo esc_attr( $first_day->format( 'F Y' ) ); ?>" data-ad-start="<?php echo esc_attr( $first_day->format( 'Y-m-01' ) ); ?>" data-ad-end="<?php echo esc_attr( $first_day->modify( 'last day of this month' )->format( 'Y-m-d' ) ); ?>">
				<?php foreach ( array( __( 'Mon', 'advit-ems' ), __( 'Tue', 'advit-ems' ), __( 'Wed', 'advit-ems' ), __( 'Thu', 'advit-ems' ), __( 'Fri', 'advit-ems' ), __( 'Sat', 'advit-ems' ), __( 'Sun', 'advit-ems' ) ) as $weekday ) : ?><span class="advit-event-calendar__weekday" role="columnheader"><?php echo esc_html( $weekday ); ?></span><?php endforeach; ?>
				<?php
				$offset = ( (int) $first_day->format( 'N' ) ) - 1;
				for ( $blank = 0; $blank < $offset; $blank++ ) :
					?>
					<span class="advit-event-calendar__day is-empty" aria-hidden="true"></span>
				<?php endfor; ?>
				<?php for ( $day = 1; $day <= (int) $first_day->format( 't' ); $day++ ) : ?>
					<?php
					$date = $first_day->setDate( $year, $month, $day )->format( 'Y-m-d' );
					$day_events = $event_dates[ $date ] ?? array();
					$matching_day_events = array_values( array_filter( $day_events, static fn( $event ): bool => self::matches_exam_filter( $event, $exam_filter ) ) );
					$day_categories = array_values( array_unique( array_map( array( __CLASS__, 'calendar_event_tag' ), $matching_day_events ) ) );
					$day_filter_items = array_map(
						static function ( $event ): array {
							return array(
								'type' => (string) $event->event_type,
								'exam' => (string) $event->exam_type,
								'label' => self::calendar_event_tag( $event ),
							);
						},
						$day_events
					);
					$day_label = sprintf(
						__( '%1$d scheduled item(s) on %2$s: %3$s', 'advit-ems' ),
						count( $matching_day_events ),
						wp_date( 'F j, Y', strtotime( $date ), wp_timezone() ),
						implode( ', ', array_map( array( __CLASS__, 'event_category_label' ), $matching_day_events ) )
					);
					?>
					<span class="advit-event-calendar__day<?php echo ! empty( $matching_day_events ) ? ' has-event' : ''; ?><?php echo $date === $today ? ' is-today' : ''; ?><?php echo $date === $selected_date ? ' is-selected' : ''; ?>" role="gridcell" aria-label="<?php echo esc_attr( ! empty( $matching_day_events ) ? $day_label : wp_date( 'F j, Y', strtotime( $date ), wp_timezone() ) ); ?>" data-ad-aria-label="<?php echo esc_attr( ! empty( $matching_day_events ) ? $day_label : wp_date( 'F j, Y', strtotime( $date ), wp_timezone() ) ); ?>" data-calendar-date="<?php echo esc_attr( $date ); ?>" data-calendar-date-label="<?php echo esc_attr( wp_date( 'F j, Y', strtotime( $date ), wp_timezone() ) ); ?>" data-calendar-filter-items="<?php echo esc_attr( wp_json_encode( $day_filter_items ) ); ?>">
						<?php if ( ! empty( $day_events ) ) : ?>
							<span data-calendar-day-fallback data-calendar-day-number data-ad-number="<?php echo esc_attr( (string) $day ); ?>"<?php echo ! empty( $matching_day_events ) ? ' hidden style="display:none"' : ''; ?>><?php echo esc_html( (string) $day ); ?></span>
							<a class="advit-event-calendar__day-link" href="<?php echo esc_url( add_query_arg( array( 'event_date' => $date, 'event_exam' => $exam_filter ), $return_url ) . '#advit-event-schedule-list' ); ?>" aria-label="<?php echo esc_attr( sprintf( __( 'Show scheduled events for %s', 'advit-ems' ), wp_date( 'F j, Y', strtotime( $date ), wp_timezone() ) ) ); ?>" data-ad-aria-label="<?php echo esc_attr( sprintf( __( 'Show scheduled events for %s', 'advit-ems' ), wp_date( 'F j, Y', strtotime( $date ), wp_timezone() ) ) ); ?>"<?php echo empty( $matching_day_events ) ? ' hidden style="display:none"' : ''; ?>>
								<span class="advit-event-calendar__day-number" data-calendar-day-number data-ad-number="<?php echo esc_attr( (string) $day ); ?>"><?php echo esc_html( (string) $day ); ?></span>
								<span class="advit-event-calendar__day-tags" aria-hidden="true"><?php echo esc_html( implode( ' · ', array_slice( $day_categories, 0, 2 ) ) ); ?><?php echo count( $day_categories ) > 2 ? esc_html( sprintf( ' +%d', count( $day_categories ) - 2 ) ) : ''; ?></span>
								<span class="advit-event-calendar__dots" aria-hidden="true"><?php echo esc_html( (string) count( $matching_day_events ) ); ?></span>
							</a>
						<?php else : ?>
							<span data-calendar-day-fallback data-calendar-day-number data-ad-number="<?php echo esc_attr( (string) $day ); ?>"><?php echo esc_html( (string) $day ); ?></span>
						<?php endif; ?>
					</span>
				<?php endfor; ?>
			</div>
			<?php if ( ! empty( $events ) ) : ?>
				<label class="advit-event-calendar__timezone"><?php esc_html_e( 'Show event times in time zone', 'advit-ems' ); ?>
					<select data-event-timezone data-site-timezone="<?php echo esc_attr( wp_timezone()->getName() ); ?>">
						<?php foreach ( Advit_Bookings::get_timezone_options() as $timezone ) : ?>
							<option value="<?php echo esc_attr( $timezone ); ?>" <?php selected( Advit_Bookings::DEFAULT_TIMEZONE, $timezone ); ?>><?php echo esc_html( Advit_Bookings::get_timezone_label( $timezone ) ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
			<?php endif; ?>
			<div class="advit-event-calendar__list" id="advit-event-schedule-list" aria-live="polite">
				<div class="advit-event-calendar__list-heading">
				<h3 data-calendar-list-title data-default-title="<?php esc_attr_e( 'Scheduled dates this month', 'advit-ems' ); ?>"><?php if ( '' !== $selected_date ) : ?><?php esc_html_e( 'Events on', 'advit-ems' ); ?> <span data-calendar-date-label="<?php echo esc_attr( $selected_date ); ?>" data-ad-label="<?php echo esc_attr( wp_date( 'F j, Y', strtotime( $selected_date ), wp_timezone() ) ); ?>"><?php echo esc_html( wp_date( 'F j, Y', strtotime( $selected_date ), wp_timezone() ) ); ?></span><?php else : ?><?php esc_html_e( 'Scheduled dates this month', 'advit-ems' ); ?><?php endif; ?></h3>
					<a href="<?php echo esc_url( add_query_arg( 'event_exam', $exam_filter, $filter_action ) . '#advit-event-schedule-list' ); ?>" data-calendar-show-all<?php echo '' === $selected_date ? ' hidden style="display:none"' : ''; ?>><?php esc_html_e( 'Show all dates this month', 'advit-ems' ); ?></a>
				</div>
				<p data-calendar-empty<?php echo empty( $matching_events ) ? '' : ' hidden style="display:none"'; ?>><?php esc_html_e( 'No dates are available for this selection this month. Try another category or month.', 'advit-ems' ); ?></p>
				<?php foreach ( $visible_events as $event ) : ?>
					<?php
					$event_matches_filter = self::matches_exam_filter( $event, $exam_filter );
					$event_matches_date = '' === $selected_date || $selected_date === (string) $event->event_date;
					$remaining = max( 0, (int) $event->capacity - (int) $event->reserved );
					$demo_event = ! empty( $event->is_demo );
					$is_bookable = self::is_bookable( $event, $remaining );
					$event_return_url = add_query_arg( array( 'advit_event_type' => (string) $event->event_type, 'event_date' => (string) $event->event_date, 'event_exam' => $exam_filter ), $return_url );
					?>
						<article class="advit-event-card<?php echo $demo_event ? ' is-demo' : ''; ?>" id="advit-event-card-<?php echo esc_attr( (string) $event->id ); ?>" data-calendar-event-item data-event-type="<?php echo esc_attr( (string) $event->event_type ); ?>" data-event-exam="<?php echo esc_attr( (string) $event->exam_type ); ?>" data-event-date="<?php echo esc_attr( (string) $event->event_date ); ?>"<?php echo $event_matches_filter && $event_matches_date ? '' : ' hidden style="display:none"'; ?>>
							<div class="advit-event-card__date" data-calendar-date="<?php echo esc_attr( (string) $event->event_date ); ?>"><strong data-calendar-day-number><?php echo esc_html( wp_date( 'd', strtotime( $event->event_date ), wp_timezone() ) ); ?></strong><span data-calendar-month-short><?php echo esc_html( wp_date( 'M', strtotime( $event->event_date ), wp_timezone() ) ); ?></span></div>
							<div class="advit-event-card__content">
								<p class="advit-event-card__type"><?php echo esc_html( self::event_category_label( $event ) ); ?><?php if ( $demo_event ) : ?> <span><?php esc_html_e( 'DEMO PREVIEW — NOT BOOKABLE', 'advit-ems' ); ?></span><?php endif; ?></p>
								<h3><?php echo esc_html( $event->title ); ?></h3>
								<?php if ( '' !== (string) $event->description ) : ?><p><?php echo esc_html( $event->description ); ?></p><?php endif; ?>
								<ul><li><?php echo esc_html( wp_date( 'l', strtotime( $event->event_date ), wp_timezone() ) ); ?></li><li data-event-time data-event-start="<?php echo esc_attr( $event->event_date . 'T' . $event->start_time ); ?>" data-event-end="<?php echo esc_attr( $event->event_date . 'T' . $event->end_time ); ?>" data-site-timezone="<?php echo esc_attr( wp_timezone()->getName() ); ?>"><?php echo esc_html( Advit_Bookings::format_requested_clock( $event->event_date, substr( $event->start_time, 0, 5 ), Advit_Bookings::DEFAULT_TIMEZONE ) ); ?> – <?php echo esc_html( Advit_Bookings::format_requested_clock( $event->event_date, substr( $event->end_time, 0, 5 ), Advit_Bookings::DEFAULT_TIMEZONE ) ); ?></li><li><?php echo esc_html( self::format_fee( $event ) ); ?></li><li><?php echo esc_html( sprintf( __( '%d seats left', 'advit-ems' ), $remaining ) ); ?></li></ul>
								<?php if ( $is_bookable ) : ?>
									<details class="advit-event-card__booking"<?php echo $selected_event === (int) $event->id ? ' open' : ''; ?>>
										<summary><?php esc_html_e( 'Book Now', 'advit-ems' ); ?></summary>
										<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="advit-portal-form">
											<?php wp_nonce_field( 'advit_submit_event_booking_' . (int) $event->id, 'advit_event_booking_nonce' ); ?>
											<input type="hidden" name="action" value="advit_submit_event_booking"><input type="hidden" name="event_id" value="<?php echo esc_attr( (string) $event->id ); ?>"><input type="hidden" name="booking_return_url" value="<?php echo esc_url( $event_return_url ); ?>">
											<label><?php esc_html_e( 'Full name', 'advit-ems' ); ?><input name="full_name" type="text" maxlength="160" autocomplete="name" required></label>
											<label><?php esc_html_e( 'Email address', 'advit-ems' ); ?><input name="email" type="email" maxlength="160" autocomplete="email" required></label>
											<label><?php esc_html_e( 'Phone / WhatsApp', 'advit-ems' ); ?><input name="phone" type="tel" minlength="7" maxlength="40" pattern="[0-9+().\s-]{7,40}" title="<?php esc_attr_e( 'Enter a phone number with at least 7 digits.', 'advit-ems' ); ?>" autocomplete="tel" required></label>
											<label><?php esc_html_e( 'Note (optional)', 'advit-ems' ); ?><textarea name="message" rows="2" maxlength="500"></textarea></label>
											<input type="hidden" name="visitor_timezone" value="<?php echo esc_attr( Advit_Bookings::DEFAULT_TIMEZONE ); ?>" data-event-timezone-value>
											<button class="advit-btn advit-btn-primary" type="submit"><?php esc_html_e( 'Send booking request', 'advit-ems' ); ?></button>
										</form>
									</details>
								<?php else : ?><p class="advit-event-card__unavailable"><?php echo esc_html( $demo_event ? __( 'Example schedule only; contact ADVIT for real dates.', 'advit-ems' ) : __( 'Fully booked or unavailable.', 'advit-ems' ) ); ?></p><?php endif; ?>
							</div>
						</article>
				<?php endforeach; ?>
			</div>
			<p class="advit-event-calendar__notice"><?php esc_html_e( 'Submitting a request does not confirm your seat. ADVIT staff will verify availability. Paid mock-test payment instructions will be provided after confirmation; free demo classes do not require payment. No online payment is taken here.', 'advit-ems' ); ?></p>
		</section>
		<?php
		return (string) ob_get_clean();
	}

	public static function register_menu(): void {
		add_submenu_page( 'advit-ems', __( 'Event Schedule', 'advit-ems' ), __( 'Event Schedule', 'advit-ems' ), 'advit_ems_access', 'advit-event-schedule', array( __CLASS__, 'render_admin_page' ) );
	}

	public static function render_reception_panel(): void {
		$user = wp_get_current_user();
		if ( ! array_intersect( array( 'administrator', 'advit_super_admin', 'advit_receptionist' ), (array) $user->roles ) ) {
			return;
		}

		global $wpdb;
		$bookings_table = $wpdb->prefix . 'advit_event_bookings';
		$events_table = $wpdb->prefix . 'advit_booking_events';
		$bookings = $wpdb->get_results( "SELECT b.*, e.title, e.event_date, e.start_time, e.event_type, e.event_type_label, e.exam_type FROM {$bookings_table} b LEFT JOIN {$events_table} e ON e.id = b.event_id ORDER BY b.created_at DESC LIMIT 100" );
		if ( null === $bookings ) {
			error_log( 'ADVIT reception event bookings query failed: ' . $wpdb->last_error );
			wp_die( esc_html__( 'Student date booking requests could not be loaded.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}

		$today_start = current_time( 'Y-m-d' ) . ' 00:00:00';
		$today_count = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$bookings_table} WHERE created_at >= %s", $today_start ) );
		$pending_count = $wpdb->get_var( "SELECT COUNT(*) FROM {$bookings_table} WHERE status = 'pending'" );
		if ( null === $today_count || null === $pending_count ) {
			error_log( 'ADVIT reception event booking totals query failed: ' . $wpdb->last_error );
			wp_die( esc_html__( 'Student date booking totals could not be loaded.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		?>
		<section class="advit-portal-card" id="advit-dashboard-event-bookings">
		<h2><?php esc_html_e( 'Student date booking requests', 'advit-ems' ); ?></h2>
			<p><?php echo esc_html( sprintf( __( '%1$d requests today · %2$d awaiting review', 'advit-ems' ), (int) $today_count, (int) $pending_count ) ); ?></p>
			<?php if ( empty( $bookings ) ) : ?>
				<p><?php esc_html_e( 'No event date requests have been received yet.', 'advit-ems' ); ?></p>
			<?php else : ?>
				<div class="advit-portal-table-wrap">
					<table class="advit-portal-table">
						<thead><tr><th><?php esc_html_e( 'Student', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Event', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Date & time', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Fee / payment', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Status', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Note', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Payment review', 'advit-ems' ); ?></th></tr></thead>
						<tbody>
							<?php foreach ( $bookings as $booking ) : ?>
								<tr>
									<td><strong><?php echo esc_html( $booking->full_name ); ?></strong><br><a href="<?php echo esc_url( 'mailto:' . $booking->email ); ?>"><?php echo esc_html( $booking->email ); ?></a><?php if ( '' !== (string) $booking->phone ) : ?><br><a href="<?php echo esc_url( 'tel:' . preg_replace( '/[^0-9+]/', '', (string) $booking->phone ) ); ?>"><?php echo esc_html( $booking->phone ); ?></a><?php endif; ?></td>
									<td><?php echo esc_html( $booking->title ?: __( 'Event unavailable', 'advit-ems' ) ); ?><br><small><?php echo esc_html( self::event_category_label( $booking ) ); ?></small></td>
									<td><?php echo esc_html( $booking->event_date ? wp_date( get_option( 'date_format' ), strtotime( $booking->event_date ), wp_timezone() ) : '—' ); ?><?php if ( $booking->start_time ) : ?><br><?php echo esc_html( Advit_Bookings::format_requested_time( $booking->event_date, substr( (string) $booking->start_time, 0, 5 ), wp_timezone()->getName() ) ); ?><br><small><?php echo esc_html( sprintf( __( 'Visitor time: %s', 'advit-ems' ), Advit_Bookings::format_requested_time( $booking->event_date, substr( (string) $booking->start_time, 0, 5 ), Advit_Bookings::is_valid_timezone( (string) $booking->visitor_timezone ) ? (string) $booking->visitor_timezone : wp_timezone()->getName() ) ) ); ?></small><?php endif; ?></td>
									<td><?php echo esc_html( self::format_fee( (object) array( 'event_type' => $booking->event_type, 'fee' => $booking->amount_due ) ) ); ?><br><?php echo Advit_Admin::status_badge( (string) $booking->payment_status ); ?></td>
									<td><?php echo Advit_Admin::status_badge( (string) $booking->status ); ?></td>
									<td><?php echo '' !== (string) $booking->message ? esc_html( $booking->message ) : '—'; ?></td>
									<td><?php if ( '' !== (string) ( $booking->payment_reference ?? '' ) ) : ?><small><?php echo esc_html( sprintf( __( 'Reference: %s', 'advit-ems' ), (string) $booking->payment_reference ) ); ?></small><br><?php endif; ?><?php Advit_Booking_Payments::render_payment_controls( 'event', (int) $booking->id, (string) $booking->payment_status ); ?></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			<?php endif; ?>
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
		$events_table = $wpdb->prefix . 'advit_booking_events';
		$bookings_table = $wpdb->prefix . 'advit_event_bookings';
		$custom_event_types = self::get_custom_event_types();
		$event_type_options = array(
			'all' => __( 'All event types', 'advit-ems' ),
			'mock_test' => __( 'Paid mock test', 'advit-ems' ),
			'demo_session' => __( 'Demo class', 'advit-ems' ),
		);
		foreach ( $custom_event_types as $index => $custom_event_type ) {
			$event_type_options[ 'custom_' . $index ] = $custom_event_type;
		}
		$event_view = isset( $_GET['event_view'] ) && is_string( $_GET['event_view'] ) ? sanitize_key( wp_unslash( $_GET['event_view'] ) ) : 'upcoming';
		if ( ! in_array( $event_view, array( 'upcoming', 'past', 'all' ), true ) ) {
			$event_view = 'upcoming';
		}
		$event_type_filter = isset( $_GET['event_type_filter'] ) && is_string( $_GET['event_type_filter'] ) ? sanitize_key( wp_unslash( $_GET['event_type_filter'] ) ) : 'all';
		if ( ! isset( $event_type_options[ $event_type_filter ] ) ) {
			$event_type_filter = 'all';
		}
		$exam_filter = isset( $_GET['event_exam_filter'] ) && is_string( $_GET['event_exam_filter'] ) ? sanitize_key( wp_unslash( $_GET['event_exam_filter'] ) ) : 'all';
		if ( ! in_array( $exam_filter, array_merge( array( 'all' ), self::EXAM_TYPES ), true ) ) {
			$exam_filter = 'all';
		}
		$status_filter = isset( $_GET['event_status'] ) && is_string( $_GET['event_status'] ) ? sanitize_key( wp_unslash( $_GET['event_status'] ) ) : 'all';
		if ( ! in_array( $status_filter, array( 'all', 'published', 'draft' ), true ) ) {
			$status_filter = 'all';
		}
		$event_search = isset( $_GET['event_search'] ) && is_string( $_GET['event_search'] ) ? sanitize_text_field( wp_unslash( $_GET['event_search'] ) ) : '';
		$event_search = function_exists( 'mb_substr' ) ? mb_substr( $event_search, 0, 100, 'UTF-8' ) : substr( $event_search, 0, 100 );
		$date_from_filter = self::sanitize_admin_event_date_filter( 'event_from' );
		$date_to_filter = self::sanitize_admin_event_date_filter( 'event_to' );
		$date_from = $date_from_filter['date'];
		$date_to = $date_to_filter['date'];
		$invalid_date_filter = ! $date_from_filter['valid'] || ! $date_to_filter['valid'];
		$invalid_date_order = false;
		if ( '' !== $date_from && '' !== $date_to && $date_from > $date_to ) {
			$invalid_date_filter = true;
			$invalid_date_order = true;
		}
		$event_conditions = array();
		$event_query_args = array();
		if ( 'upcoming' === $event_view ) {
			$event_conditions[] = 'e.event_date >= %s';
			$event_query_args[] = current_time( 'Y-m-d' );
		} elseif ( 'past' === $event_view ) {
			$event_conditions[] = 'e.event_date < %s';
			$event_query_args[] = current_time( 'Y-m-d' );
		}
		if ( 'all' !== $event_type_filter ) {
			if ( 0 === strpos( $event_type_filter, 'custom_' ) ) {
				$custom_type_index = (int) substr( $event_type_filter, 7 );
				$event_conditions[] = 'e.event_type = %s AND e.event_type_label = %s';
				$event_query_args[] = 'mock_test';
				$event_query_args[] = $custom_event_types[ $custom_type_index ];
			} else {
				$event_conditions[] = 'e.event_type = %s';
				$event_query_args[] = $event_type_filter;
			}
		}
		if ( 'all' !== $exam_filter ) {
			$event_conditions[] = 'e.exam_type = %s';
			$event_query_args[] = $exam_filter;
		}
		if ( 'all' !== $status_filter ) {
			$event_conditions[] = 'e.status = %s';
			$event_query_args[] = $status_filter;
		}
		if ( '' !== $event_search ) {
			$search_like = '%' . $wpdb->esc_like( $event_search ) . '%';
			$event_conditions[] = '(e.title LIKE %s OR e.event_type_label LIKE %s)';
			$event_query_args[] = $search_like;
			$event_query_args[] = $search_like;
		}
		if ( '' !== $date_from && ! $invalid_date_order ) {
			$event_conditions[] = 'e.event_date >= %s';
			$event_query_args[] = $date_from;
		}
		if ( '' !== $date_to && ! $invalid_date_order ) {
			$event_conditions[] = 'e.event_date <= %s';
			$event_query_args[] = $date_to;
		}
		$event_where = empty( $event_conditions ) ? '' : ' WHERE ' . implode( ' AND ', $event_conditions );
		$count_query = "SELECT COUNT(*) FROM {$events_table} e{$event_where}";
		$count_query = empty( $event_query_args ) ? $count_query : $wpdb->prepare( $count_query, $event_query_args );
		$total_events = $wpdb->get_var( $count_query );
		if ( ! is_numeric( $total_events ) ) {
			error_log( 'ADVIT event schedule count query failed: ' . $wpdb->last_error );
			wp_die( esc_html__( 'The event schedule list could not be loaded.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		$total_events = absint( $total_events );
		$events_per_page = 20;
		$total_event_pages = max( 1, (int) ceil( $total_events / $events_per_page ) );
		$event_page = isset( $_GET['event_page'] ) && is_string( $_GET['event_page'] ) ? max( 1, absint( wp_unslash( $_GET['event_page'] ) ) ) : 1;
		$event_page = min( $event_page, $total_event_pages );
		$event_offset = ( $event_page - 1 ) * $events_per_page;
		$event_order = 'past' === $event_view ? 'DESC' : 'ASC';
		$events_query = "SELECT e.*, (SELECT COUNT(*) FROM {$bookings_table} b WHERE b.event_id=e.id AND b.status IN ('pending','confirmed')) AS reserved, (SELECT COUNT(*) FROM {$bookings_table} all_bookings WHERE all_bookings.event_id=e.id) AS booking_count FROM {$events_table} e{$event_where} ORDER BY e.event_date {$event_order}, e.start_time {$event_order}, e.id {$event_order} LIMIT %d OFFSET %d";
		$event_query_args[] = $events_per_page;
		$event_query_args[] = $event_offset;
		$events = $wpdb->get_results( $wpdb->prepare( $events_query, $event_query_args ) );
		if ( ! is_array( $events ) ) {
			error_log( 'ADVIT event schedule query failed: ' . $wpdb->last_error );
			wp_die( esc_html__( 'The event schedule list could not be loaded.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		$bookings = $wpdb->get_results( "SELECT b.*, e.title, e.event_date, e.start_time, e.event_type, e.event_type_label, e.exam_type FROM {$bookings_table} b LEFT JOIN {$events_table} e ON e.id=b.event_id ORDER BY b.created_at DESC LIMIT 200" );
		$editing_event_id = isset( $_GET['edit_event'] ) && is_string( $_GET['edit_event'] ) ? absint( wp_unslash( $_GET['edit_event'] ) ) : 0;
		$editing_event = $editing_event_id ? $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$events_table} WHERE id=%d AND is_demo=0", $editing_event_id ) ) : null;
		$selected_event_type = $editing_event ? (string) $editing_event->event_type : 'mock_test';
		if ( $editing_event && ! empty( $editing_event->event_type_label ) ) {
			$custom_type_index = array_search( (string) $editing_event->event_type_label, $custom_event_types, true );
			if ( false !== $custom_type_index ) {
				$selected_event_type = 'custom_' . $custom_type_index;
			} else {
				$selected_event_type = 'custom_new';
			}
		}
		$selected_exam_type = $editing_event ? (string) $editing_event->exam_type : 'pte_academic';
		if ( 'demo_session' === $selected_event_type || 0 === strpos( $selected_event_type, 'custom_' ) ) {
			$selected_exam_type = 'general';
		}
		$event_filter_args = array(
			'page' => 'advit-event-schedule',
			'event_view' => $event_view,
			'event_type_filter' => $event_type_filter,
			'event_exam_filter' => $exam_filter,
			'event_status' => $status_filter,
		);
		if ( '' !== $event_search ) {
			$event_filter_args['event_search'] = $event_search;
		}
		if ( '' !== $date_from ) {
			$event_filter_args['event_from'] = $date_from;
		}
		if ( '' !== $date_to ) {
			$event_filter_args['event_to'] = $date_to;
		}
		?>
		<div class="wrap advit-ems-wrap">
			<h1><?php esc_html_e( 'Event Schedule', 'advit-ems' ); ?></h1>
			<p><?php esc_html_e( 'Publish booking dates here. Free demo-class requests are confirmed by staff without payment; paid mock-test requests receive a QR payment link after approval.', 'advit-ems' ); ?></p>
			<h2><?php echo $editing_event ? esc_html__( 'Edit scheduled date', 'advit-ems' ) : esc_html__( 'Add a date', 'advit-ems' ); ?></h2>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="advit-ems-card">
				<?php wp_nonce_field( 'advit_save_booking_event' ); ?><input type="hidden" name="action" value="advit_save_booking_event"><input type="hidden" name="event_id" value="<?php echo esc_attr( (string) ( $editing_event ? $editing_event->id : 0 ) ); ?>">
				<table class="form-table"><tbody>
					<tr><th><label for="advit-event-type"><?php esc_html_e( 'Event type', 'advit-ems' ); ?></label></th><td>
						<select id="advit-event-type" name="event_type" required data-event-type-select>
							<option value="mock_test" <?php selected( $selected_event_type, 'mock_test' ); ?>><?php esc_html_e( 'Paid mock test', 'advit-ems' ); ?></option>
							<option value="demo_session" <?php selected( $selected_event_type, 'demo_session' ); ?>><?php esc_html_e( 'Demo class', 'advit-ems' ); ?></option>
							<?php foreach ( $custom_event_types as $index => $custom_event_type ) : ?>
								<option value="<?php echo esc_attr( 'custom_' . $index ); ?>" <?php selected( $selected_event_type, 'custom_' . $index ); ?>><?php echo esc_html( $custom_event_type ); ?></option>
							<?php endforeach; ?>
							<option value="custom_new" <?php selected( $selected_event_type, 'custom_new' ); ?>><?php esc_html_e( '+ Create a new event type', 'advit-ems' ); ?></option>
						</select>
						<div class="advit-event-type-new" data-new-event-type<?php echo 'custom_new' === $selected_event_type ? '' : ' hidden'; ?>>
							<label for="advit-new-event-type"><?php esc_html_e( 'New event type name', 'advit-ems' ); ?></label>
							<input id="advit-new-event-type" type="text" name="custom_event_type" maxlength="80" value="<?php echo esc_attr( $editing_event && 'custom_new' === $selected_event_type ? (string) $editing_event->event_type_label : '' ); ?>" <?php echo 'custom_new' === $selected_event_type ? 'required' : ''; ?>>
						</div>
						<p class="description"><?php esc_html_e( 'Custom types are saved for future schedules and use the paid booking flow. Choose Demo class for a demo session, which can be free.', 'advit-ems' ); ?></p>
					</td></tr>
					<tr data-test-category-row<?php echo ( 'demo_session' === $selected_event_type || 0 === strpos( $selected_event_type, 'custom_' ) ) ? ' hidden' : ''; ?>><th><label for="advit-event-exam-type"><?php esc_html_e( 'Test category', 'advit-ems' ); ?></label></th><td><select id="advit-event-exam-type" name="exam_type" required data-test-category><?php foreach ( self::EXAM_TYPES as $exam_type ) : ?><option value="<?php echo esc_attr( $exam_type ); ?>" <?php selected( $selected_exam_type, $exam_type ); ?>><?php echo esc_html( self::exam_type_label( $exam_type ) ); ?></option><?php endforeach; ?></select><p class="description"><?php esc_html_e( 'Choose a category for a paid mock test. Custom event types and demo classes do not use this category.', 'advit-ems' ); ?></p></td></tr>
					<tr><th><label for="advit-event-title"><?php esc_html_e( 'Title', 'advit-ems' ); ?></label></th><td><input id="advit-event-title" class="regular-text" name="title" maxlength="160" value="<?php echo esc_attr( $editing_event ? $editing_event->title : '' ); ?>" required></td></tr>
					<tr><th><label for="advit-event-description"><?php esc_html_e( 'Details', 'advit-ems' ); ?></label></th><td><textarea id="advit-event-description" name="description" rows="3" class="large-text" maxlength="1000"><?php echo esc_textarea( $editing_event ? $editing_event->description : '' ); ?></textarea></td></tr>
					<tr><th><label for="advit-event-date"><?php esc_html_e( 'Date(s)', 'advit-ems' ); ?></label></th><td>
						<div class="advit-event-date-fallback"><input id="advit-event-date" type="date" name="event_date" min="<?php echo esc_attr( current_time( 'Y-m-d' ) ); ?>" value="<?php echo esc_attr( $editing_event ? $editing_event->event_date : '' ); ?>" required></div>
						<div class="advit-admin-date-picker" data-event-date-picker data-min-date="<?php echo esc_attr( current_time( 'Y-m-d' ) ); ?>" data-initial-date="<?php echo esc_attr( $editing_event ? $editing_event->event_date : '' ); ?>" data-single-date="<?php echo $editing_event ? '1' : '0'; ?>" hidden>
							<div class="advit-admin-date-picker__toolbar">
								<button type="button" class="button" data-calendar-previous aria-label="<?php esc_attr_e( 'Previous month', 'advit-ems' ); ?>">‹</button>
								<strong data-calendar-month-label></strong>
								<button type="button" class="button" data-calendar-next aria-label="<?php esc_attr_e( 'Next month', 'advit-ems' ); ?>">›</button>
								<label for="advit-event-calendar-system"><?php esc_html_e( 'Calendar', 'advit-ems' ); ?></label>
								<select id="advit-event-calendar-system" data-calendar-system>
									<option value="ad"><?php esc_html_e( 'English (AD)', 'advit-ems' ); ?></option>
									<option value="bs"><?php esc_html_e( 'Nepali (BS)', 'advit-ems' ); ?></option>
								</select>
							</div>
							<div class="advit-admin-date-picker__grid" role="grid" aria-label="<?php esc_attr_e( 'Choose one or more dates', 'advit-ems' ); ?>" data-calendar-grid></div>
							<div class="advit-admin-date-picker__selection">
								<strong data-selection-heading><?php esc_html_e( 'Selected dates', 'advit-ems' ); ?></strong>
								<div data-selected-date-list><p class="description"><?php esc_html_e( 'No dates selected yet.', 'advit-ems' ); ?></p></div>
							</div>
						</div>
						<p class="description"><?php echo $editing_event ? esc_html__( 'Edit one scheduled date at a time.', 'advit-ems' ) : esc_html__( 'Select up to 100 dates to create matching schedules in one save. All selected dates use the same event details; use a separate save for a different title or event type.', 'advit-ems' ); ?></p>
					</td></tr>
					<tr><th><?php esc_html_e( 'Time', 'advit-ems' ); ?></th><td><input type="time" name="start_time" value="<?php echo esc_attr( $editing_event ? substr( $editing_event->start_time, 0, 5 ) : '' ); ?>" required> – <input type="time" name="end_time" value="<?php echo esc_attr( $editing_event ? substr( $editing_event->end_time, 0, 5 ) : '' ); ?>" required></td></tr>
					<tr><th><label for="advit-event-fee"><?php esc_html_e( 'Fee (NPR)', 'advit-ems' ); ?></label></th><td><input id="advit-event-fee" type="number" name="fee" min="0" step="0.01" value="<?php echo esc_attr( $editing_event ? (string) $editing_event->fee : '0' ); ?>" required><p class="description"><?php esc_html_e( 'Enter 0 for a free Demo class. Published mock tests and custom event types need a fee greater than zero.', 'advit-ems' ); ?></p></td></tr>
					<tr><th><label for="advit-event-capacity"><?php esc_html_e( 'Seat capacity', 'advit-ems' ); ?></label></th><td><input id="advit-event-capacity" type="number" name="capacity" min="1" max="500" value="<?php echo esc_attr( $editing_event ? (string) $editing_event->capacity : '20' ); ?>" required></td></tr>
					<tr><th><?php esc_html_e( 'Visibility', 'advit-ems' ); ?></th><td><label><input type="checkbox" name="published" value="1" <?php checked( $editing_event && 'published' === $editing_event->status ); ?>> <?php esc_html_e( 'Publish and allow booking requests', 'advit-ems' ); ?></label></td></tr>
				</tbody></table><?php submit_button( $editing_event ? __( 'Update event date', 'advit-ems' ) : __( 'Save event date', 'advit-ems' ) ); ?>
			</form>
			<h2><?php esc_html_e( 'Scheduled dates', 'advit-ems' ); ?></h2>
			<p><?php esc_html_e( 'Upcoming dates appear first. Use Past dates to find older schedules; booking history is kept.', 'advit-ems' ); ?></p>
			<?php if ( $invalid_date_filter ) : ?><div class="notice notice-error"><p><?php esc_html_e( 'Enter valid dates, and make sure the start date is not after the end date.', 'advit-ems' ); ?></p></div><?php endif; ?>
			<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" class="advit-event-schedule-filters">
				<input type="hidden" name="page" value="advit-event-schedule">
				<label><?php esc_html_e( 'Date view', 'advit-ems' ); ?>
					<select name="event_view">
						<option value="upcoming" <?php selected( $event_view, 'upcoming' ); ?>><?php esc_html_e( 'Upcoming', 'advit-ems' ); ?></option>
						<option value="past" <?php selected( $event_view, 'past' ); ?>><?php esc_html_e( 'Past', 'advit-ems' ); ?></option>
						<option value="all" <?php selected( $event_view, 'all' ); ?>><?php esc_html_e( 'All dates', 'advit-ems' ); ?></option>
					</select>
				</label>
				<label><?php esc_html_e( 'Event type', 'advit-ems' ); ?>
					<select name="event_type_filter">
						<?php foreach ( $event_type_options as $option_value => $option_label ) : ?>
							<option value="<?php echo esc_attr( $option_value ); ?>" <?php selected( $event_type_filter, $option_value ); ?>><?php echo esc_html( $option_label ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
				<label><?php esc_html_e( 'Test category', 'advit-ems' ); ?>
					<select name="event_exam_filter">
						<option value="all" <?php selected( $exam_filter, 'all' ); ?>><?php esc_html_e( 'All categories', 'advit-ems' ); ?></option>
						<?php foreach ( self::EXAM_TYPES as $exam_type ) : ?>
							<option value="<?php echo esc_attr( $exam_type ); ?>" <?php selected( $exam_filter, $exam_type ); ?>><?php echo esc_html( self::exam_type_label( $exam_type ) ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
				<label><?php esc_html_e( 'Status', 'advit-ems' ); ?>
					<select name="event_status">
						<option value="all" <?php selected( $status_filter, 'all' ); ?>><?php esc_html_e( 'All statuses', 'advit-ems' ); ?></option>
						<option value="published" <?php selected( $status_filter, 'published' ); ?>><?php esc_html_e( 'Published', 'advit-ems' ); ?></option>
						<option value="draft" <?php selected( $status_filter, 'draft' ); ?>><?php esc_html_e( 'Draft', 'advit-ems' ); ?></option>
					</select>
				</label>
				<label><?php esc_html_e( 'Search title or type', 'advit-ems' ); ?>
					<input type="search" name="event_search" value="<?php echo esc_attr( $event_search ); ?>" maxlength="100">
				</label>
				<label><?php esc_html_e( 'From', 'advit-ems' ); ?><input type="date" name="event_from" value="<?php echo esc_attr( $date_from ); ?>"></label>
				<label><?php esc_html_e( 'To', 'advit-ems' ); ?><input type="date" name="event_to" value="<?php echo esc_attr( $date_to ); ?>"></label>
				<button type="submit" class="button button-primary"><?php esc_html_e( 'Filter dates', 'advit-ems' ); ?></button>
				<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=advit-event-schedule' ) ); ?>"><?php esc_html_e( 'Reset', 'advit-ems' ); ?></a>
			</form>
			<table class="wp-list-table widefat fixed striped"><thead><tr><th><?php esc_html_e( 'Event', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Date / time', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Fee / seats', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Status', 'advit-ems' ); ?></th></tr></thead><tbody>
				<?php if ( empty( $events ) ) : ?><tr><td colspan="4"><?php esc_html_e( 'No scheduled dates match these filters.', 'advit-ems' ); ?></td></tr><?php endif; ?>
				<?php foreach ( $events as $event ) : ?>
					<?php $edit_url = add_query_arg( array_merge( $event_filter_args, array( 'edit_event' => (int) $event->id ) ), admin_url( 'admin.php' ) ); ?>
					<tr><td><strong><?php echo esc_html( $event->title ); ?></strong><br><?php echo esc_html( self::event_category_label( $event ) ); ?><?php if ( $event->is_demo ) : ?> — <?php esc_html_e( 'Demo preview only', 'advit-ems' ); ?><?php endif; ?></td><td><?php echo esc_html( $event->event_date . ' ' . substr( $event->start_time, 0, 5 ) . '–' . substr( $event->end_time, 0, 5 ) ); ?></td><td><?php echo esc_html( self::format_fee( $event ) ); ?><br><?php echo esc_html( sprintf( __( '%1$d / %2$d reserved', 'advit-ems' ), (int) $event->reserved, (int) $event->capacity ) ); ?></td><td><?php echo esc_html( ucfirst( $event->status ) ); ?><?php if ( ! $event->is_demo && 0 === (int) $event->booking_count ) : ?><br><a href="<?php echo esc_url( $edit_url ); ?>"><?php esc_html_e( 'Edit date', 'advit-ems' ); ?></a><?php endif; ?></td></tr>
				<?php endforeach; ?>
			</tbody></table>
			<?php if ( $total_events > 0 ) : ?>
				<?php
				$first_event_number = $event_offset + 1;
				$last_event_number = min( $event_offset + count( $events ), $total_events );
				$pagination_base = add_query_arg( 'event_page', '%#%', add_query_arg( $event_filter_args, admin_url( 'admin.php' ) ) );
				$event_pagination = paginate_links(
					array(
						'base' => $pagination_base,
						'format' => '',
						'current' => $event_page,
						'total' => $total_event_pages,
						'type' => 'list',
						'prev_text' => __( 'Previous', 'advit-ems' ),
						'next_text' => __( 'Next', 'advit-ems' ),
					)
				);
				?>
				<div class="tablenav">
					<div class="tablenav-pages">
						<span class="displaying-num"><?php echo esc_html( sprintf( __( 'Showing %1$s–%2$s of %3$s dates', 'advit-ems' ), number_format_i18n( $first_event_number ), number_format_i18n( $last_event_number ), number_format_i18n( $total_events ) ) ); ?></span>
						<?php if ( $event_pagination ) : ?><nav class="advit-event-schedule-pagination" aria-label="<?php esc_attr_e( 'Event schedule pages', 'advit-ems' ); ?>"><?php echo wp_kses_post( $event_pagination ); ?></nav><?php endif; ?>
					</div>
				</div>
			<?php endif; ?>
			<h2><?php esc_html_e( 'Booking requests and payments', 'advit-ems' ); ?></h2>
			<table class="wp-list-table widefat fixed striped"><thead><tr><th><?php esc_html_e( 'Applicant', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Event', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Amount / payment', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Review', 'advit-ems' ); ?></th></tr></thead><tbody>
				<?php if ( empty( $bookings ) ) : ?><tr><td colspan="4"><?php esc_html_e( 'No event booking requests.', 'advit-ems' ); ?></td></tr><?php endif; ?>
				<?php foreach ( $bookings as $booking ) : ?><tr><td><strong><?php echo esc_html( $booking->full_name ); ?></strong><br><?php echo esc_html( $booking->email ); ?><br><?php echo esc_html( $booking->phone ); ?></td>				<td><?php echo esc_html( $booking->title . ' — ' . Advit_Bookings::format_requested_time( $booking->event_date, substr( (string) $booking->start_time, 0, 5 ), wp_timezone()->getName() ) ); ?><br><small><?php echo esc_html( sprintf( __( 'Visitor time: %s', 'advit-ems' ), Advit_Bookings::format_requested_time( $booking->event_date, substr( (string) $booking->start_time, 0, 5 ), Advit_Bookings::is_valid_timezone( (string) $booking->visitor_timezone ) ? (string) $booking->visitor_timezone : wp_timezone()->getName() ) ) ); ?></small><br><small><?php echo esc_html( self::event_category_label( $booking ) ); ?></small><br><?php echo Advit_Admin::status_badge( (string) $booking->status ); ?></td><td><?php echo esc_html( self::format_fee( (object) array( 'event_type' => $booking->event_type, 'fee' => $booking->amount_due ) ) ); ?><br><?php echo Advit_Admin::status_badge( (string) $booking->payment_status ); ?></td><td>
					<?php if ( 'pending' === $booking->status ) : ?>
						<?php
						$review_actions = array(
							'confirm' => __( 'Approve & send payment link', 'advit-ems' ),
							'decline' => __( 'Decline', 'advit-ems' ),
						);
						if ( 'demo_session' === (string) $booking->event_type && (float) $booking->amount_due <= 0 ) {
							$review_actions = array(
								'confirm_free' => __( 'Confirm free demo', 'advit-ems' ),
								'decline' => __( 'Decline', 'advit-ems' ),
							);
						}
						?>
						<?php foreach ( $review_actions as $decision => $label ) : ?><form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline-block;margin:0 6px 6px 0"><?php wp_nonce_field( 'advit_review_event_booking_' . (int) $booking->id ); ?><input type="hidden" name="action" value="advit_review_event_booking"><input type="hidden" name="booking_id" value="<?php echo esc_attr( (string) $booking->id ); ?>"><input type="hidden" name="decision" value="<?php echo esc_attr( $decision ); ?>"><button class="button <?php echo 'confirm' === $decision || 'confirm_free' === $decision ? 'button-primary' : ''; ?>" type="submit"><?php echo esc_html( $label ); ?></button></form><?php endforeach; ?>
					<?php endif; ?>
					<?php Advit_Booking_Payments::render_payment_controls( 'event', (int) $booking->id, (string) $booking->payment_status ); ?>
					<?php Advit_Booking_Payments::render_management_controls( 'event', (int) $booking->id, (string) $booking->status ); ?>
				</td></tr><?php endforeach; ?>
			</tbody></table>
		</div>
		<?php
	}

	public static function handle_save_event(): void {
		if ( ! self::can_manage() ) {
			wp_die( esc_html__( 'Forbidden', 'advit-ems' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'advit_save_booking_event' );
		$requested_type = isset( $_POST['event_type'] ) && is_string( $_POST['event_type'] ) ? sanitize_key( wp_unslash( $_POST['event_type'] ) ) : '';
		$exam_type = isset( $_POST['exam_type'] ) ? sanitize_key( wp_unslash( $_POST['exam_type'] ) ) : 'general';
		$event_type_label = '';
		$new_event_type_label = '';
		$type = $requested_type;
		if ( 'demo_session' === $requested_type ) {
			$exam_type = 'general';
		} elseif ( 'custom_new' === $requested_type ) {
			$new_event_type_label = isset( $_POST['custom_event_type'] ) && is_string( $_POST['custom_event_type'] ) ? sanitize_text_field( wp_unslash( $_POST['custom_event_type'] ) ) : '';
			$type = 'mock_test';
			$exam_type = 'general';
			$event_type_label = $new_event_type_label;
		} elseif ( preg_match( '/^custom_(\d+)$/', $requested_type, $custom_type_match ) ) {
			$custom_event_types = self::get_custom_event_types();
			$custom_type_index = (int) $custom_type_match[1];
			if ( ! array_key_exists( $custom_type_index, $custom_event_types ) ) {
				wp_die( esc_html__( 'Choose a valid event type.', 'advit-ems' ), '', array( 'response' => 400 ) );
			}
			$type = 'mock_test';
			$exam_type = 'general';
			$event_type_label = $custom_event_types[ $custom_type_index ];
		}
		$title = isset( $_POST['title'] ) ? sanitize_text_field( wp_unslash( $_POST['title'] ) ) : '';
		$description = isset( $_POST['description'] ) ? sanitize_textarea_field( wp_unslash( $_POST['description'] ) ) : '';
		$single_date = isset( $_POST['event_date'] ) && is_string( $_POST['event_date'] ) ? sanitize_text_field( wp_unslash( $_POST['event_date'] ) ) : '';
		$start = isset( $_POST['start_time'] ) ? sanitize_text_field( wp_unslash( $_POST['start_time'] ) ) : '';
		$end = isset( $_POST['end_time'] ) ? sanitize_text_field( wp_unslash( $_POST['end_time'] ) ) : '';
		$raw_fee = $_POST['fee'] ?? null;
		$fee_is_numeric = is_scalar( $raw_fee ) && is_numeric( wp_unslash( $raw_fee ) );
		$fee = $fee_is_numeric ? round( (float) wp_unslash( $raw_fee ), 2 ) : -1.0;
		$capacity = isset( $_POST['capacity'] ) ? absint( wp_unslash( $_POST['capacity'] ) ) : 0;
		$published = isset( $_POST['published'] ) && '1' === wp_unslash( $_POST['published'] );
		$event_id = isset( $_POST['event_id'] ) ? absint( wp_unslash( $_POST['event_id'] ) ) : 0;
		if ( array_key_exists( 'event_dates', $_POST ) ) {
			$raw_dates = wp_unslash( $_POST['event_dates'] );
			if ( ! is_array( $raw_dates ) ) {
				wp_die( esc_html__( 'Choose valid event dates.', 'advit-ems' ), '', array( 'response' => 400 ) );
			}
		} else {
			$raw_dates = array( $single_date );
		}
		$dates = self::normalize_event_dates( $raw_dates, $event_id );
		$valid_time = (bool) preg_match( '/^(?:[01]\d|2[0-3]):[0-5]\d$/', $start ) && (bool) preg_match( '/^(?:[01]\d|2[0-3]):[0-5]\d$/', $end ) && $end > $start;
		$valid_custom_type = 'custom_new' !== $requested_type || ( '' !== $new_event_type_label && self::text_length( $new_event_type_label ) <= 80 && ! in_array( strtolower( $new_event_type_label ), array( 'paid mock test', 'demo class' ), true ) );
		$valid_fee = $fee_is_numeric && self::is_valid_event_fee( $type, $fee, $published );
		if ( ! in_array( $type, self::TYPES, true ) || ! in_array( $exam_type, self::EXAM_TYPES, true ) || '' === $title || strlen( $title ) > 160 || null === $dates || ! $valid_custom_type || ! $valid_time || ! $valid_fee || $capacity < 1 || $capacity > 500 ) {
			wp_die( esc_html__( 'Invalid event details. Demo classes can be free, but published mock tests and custom event types need a positive fee.', 'advit-ems' ), '', array( 'response' => 400 ) );
		}
		if ( '' !== $new_event_type_label ) {
			$event_type_label = self::register_custom_event_type( $new_event_type_label );
		}
		global $wpdb;
		$now = current_time( 'mysql' );
		$events_table = $wpdb->prefix . 'advit_booking_events';
		$event_data = array(
			'event_type' => $type,
			'event_type_label' => $event_type_label,
			'exam_type' => $exam_type,
			'title' => $title,
			'description' => $description,
			'event_date' => '',
			'start_time' => $start . ':00',
			'end_time' => $end . ':00',
			'fee' => number_format( $fee, 2, '.', '' ),
			'capacity' => $capacity,
			'status' => $published ? 'published' : 'draft',
			'updated_at' => $now,
		);
		if ( $event_id ) {
			$existing = $wpdb->get_row( $wpdb->prepare( "SELECT id, is_demo FROM {$events_table} WHERE id=%d", $event_id ) );
			$booking_count = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}advit_event_bookings WHERE event_id=%d", $event_id ) );
			if ( ! $existing || $existing->is_demo || $booking_count > 0 ) {
				wp_die( esc_html__( 'This event cannot be edited because it is a demo preview, has been removed, or already has booking requests. Create a new date to preserve booking records.', 'advit-ems' ), '', array( 'response' => 409 ) );
			}
			$event_data['event_date'] = $dates[0];
			$result = $wpdb->update( $events_table, $event_data, array( 'id' => $event_id ), array( '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%s' ), array( '%d' ) );
			if ( false === $result ) {
				error_log( 'ADVIT event schedule save failed: ' . $wpdb->last_error );
				wp_die( esc_html__( 'The event could not be saved. Check the server error log or contact the site administrator.', 'advit-ems' ), '', array( 'response' => 500 ) );
			}
			advit_audit( 'event_schedule_updated', 'bookings', $event_id, array( 'event_type' => $type, 'event_date' => $dates[0], 'status' => $published ? 'published' : 'draft' ) );
		} else {
			$event_data['is_demo'] = 0;
			$event_data['created_by'] = get_current_user_id();
			$event_data['created_at'] = $now;
			$created_event_ids = self::insert_event_batch( $event_data, $dates );
			if ( null === $created_event_ids ) {
				wp_die( esc_html__( 'The schedule batch could not be saved, so no dates were added. Check the server error log or contact the site administrator.', 'advit-ems' ), '', array( 'response' => 500 ) );
			}
			foreach ( $created_event_ids as $created_event ) {
				advit_audit( 'event_schedule_created', 'bookings', $created_event['id'], array( 'event_type' => $type, 'event_date' => $created_event['date'], 'status' => $published ? 'published' : 'draft' ) );
			}
		}
		wp_safe_redirect( admin_url( 'admin.php?page=advit-event-schedule&event_saved=1' ) );
		exit;
	}

	public static function handle_submission(): void {
		$event_id = isset( $_POST['event_id'] ) ? absint( wp_unslash( $_POST['event_id'] ) ) : 0;
		check_admin_referer( 'advit_submit_event_booking_' . $event_id, 'advit_event_booking_nonce' );
		$return_url = isset( $_POST['booking_return_url'] ) ? wp_validate_redirect( esc_url_raw( wp_unslash( $_POST['booking_return_url'] ) ), home_url( '/' ) ) : home_url( '/' );
		$name = isset( $_POST['full_name'] ) ? sanitize_text_field( wp_unslash( $_POST['full_name'] ) ) : '';
		$email = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
		$phone = isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '';
		$message = isset( $_POST['message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['message'] ) ) : '';
		$timezone = isset( $_POST['visitor_timezone'] ) && is_string( $_POST['visitor_timezone'] ) ? sanitize_text_field( wp_unslash( $_POST['visitor_timezone'] ) ) : '';
		if ( 0 === $event_id || '' === $name || strlen( $name ) > 160 || ! is_email( $email ) || ! preg_match( '/^[0-9+\s().-]{7,40}$/', $phone ) || strlen( $message ) > 500 || ! Advit_Bookings::is_valid_timezone( $timezone ) ) {
			self::redirect_public( $return_url, 'error', $event_id );
		}
		global $wpdb;
		$events_table = $wpdb->prefix . 'advit_booking_events';
		$bookings_table = $wpdb->prefix . 'advit_event_bookings';
		$wpdb->query( 'START TRANSACTION' );
		$event = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$events_table} WHERE id=%d FOR UPDATE", $event_id ) );
		if ( ! $event || ! self::is_open_event( $event ) ) {
			$wpdb->query( 'ROLLBACK' );
			self::redirect_public( $return_url, 'unavailable', $event_id );
		}
		$active_count = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$bookings_table} WHERE event_id=%d AND status IN ('pending','confirmed')", $event_id ) );
		$duplicate = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$bookings_table} WHERE event_id=%d AND email=%s", $event_id, $email ) );
		if ( $active_count >= (int) $event->capacity || $duplicate > 0 ) {
			$wpdb->query( 'ROLLBACK' );
			self::redirect_public( $return_url, 'unavailable', $event_id );
		}
		$now = current_time( 'mysql' );
		$inserted = $wpdb->insert(
			$bookings_table,
			array(
				'event_id' => $event_id,
				'user_id' => 0,
				'event_type' => $event->event_type,
				'exam_type' => $event->exam_type,
				'full_name' => $name,
				'email' => $email,
				'phone' => $phone,
				'message' => $message,
				'visitor_timezone' => $timezone,
				'amount_due' => number_format( (float) $event->fee, 2, '.', '' ),
				'status' => 'pending',
				'payment_status' => 'pending',
				'created_at' => $now,
				'updated_at' => $now,
			),
			array( '%d', '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s' )
		);
		if ( false === $inserted ) {
			error_log( 'ADVIT event booking insert failed: ' . $wpdb->last_error );
			$wpdb->query( 'ROLLBACK' );
			self::redirect_public( $return_url, 'error', $event_id );
		}
		$booking_id = (int) $wpdb->insert_id;
		$wpdb->query( 'COMMIT' );
		advit_audit( 'event_booking_request_submitted', 'bookings', $booking_id, array( 'event_id' => $event_id, 'event_type' => $event->event_type, 'exam_type' => $event->exam_type ) );
		$requested_event_time = Advit_Bookings::format_requested_time( $event->event_date, substr( $event->start_time, 0, 5 ), $timezone );
		$site_event_time = Advit_Bookings::format_requested_time( $event->event_date, substr( $event->start_time, 0, 5 ), wp_timezone()->getName() );
		$event_label = sprintf( '%s — %s (%s)', $event->title, $requested_event_time, $timezone );
		$dashboard_notified = Advit_Reception_Workspace::notify_super_admins_new_event_booking( $name, $event_label . ' (' . self::event_category_label( $event ) . ')' );
		$amount = self::format_fee( $event );
		$headers = array( 'Content-Type: text/plain; charset=UTF-8' );
		$review_instructions = 0.0 === (float) $event->fee ? 'Free demo request — confirm availability; no payment is required.' : 'Pending — review availability and approve to send the secure payment link.';
		$admin_message = sprintf( "New ADVIT event booking request\n\nName: %s\nEmail: %s\nPhone: %s\nEvent: %s\nADVIT schedule time: %s %s (%s)\nFee: %s\nMessage: %s\n\nStatus: %s", $name, $email, $phone, $event_label, $event->event_date, $site_event_time, wp_timezone()->getName(), $amount, $message, $review_instructions );
		$admin_recipients = array( Advit_Account_Management::admin_notification_email() );
		$admin_mail_sent = wp_mail( $admin_recipients, sprintf( __( 'ADVIT booking request: %s', 'advit-ems' ), $event_label ), $admin_message, $headers );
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
			if ( ! wp_mail( $reception_recipient, sprintf( __( 'New student booking request: %s', 'advit-ems' ), $event_label ), $admin_message, $headers ) ) {
				$reception_mail_sent = false;
			}
		}
		$student_mail_sent = wp_mail(
			$email,
			__( 'ADVIT received your booking request', 'advit-ems' ),
			sprintf( "Hello %s,\n\nWe received your request for %s.\nFee: %s\n\n%s", $name, $event_label, $amount, 0.0 === (float) $event->fee ? 'This is not confirmed yet. ADVIT staff will review availability and confirm your free demo; no payment is required.' : 'This is not a confirmed booking. ADVIT staff will review your request. If approved, you will receive a secure payment link by email. Your date is booked after payment is verified.' ),
			$headers
		);
		if ( ! $admin_mail_sent || ! $reception_mail_sent || ! $student_mail_sent || ! $dashboard_notified ) {
			advit_audit( 'event_booking_notification_failed', 'bookings', $booking_id, array( 'admin_mail_sent' => (bool) $admin_mail_sent, 'reception_mail_sent' => (bool) $reception_mail_sent, 'reception_recipient_count' => count( $reception_recipients ), 'student_mail_sent' => (bool) $student_mail_sent, 'dashboard_notified' => (bool) $dashboard_notified ) );
			self::redirect_public( $return_url, 'notification_error', $event_id );
		}
		self::redirect_public( $return_url, 'sent', $event_id );
	}

	public static function handle_review(): void {
		if ( ! self::can_manage() ) {
			wp_die( esc_html__( 'Forbidden', 'advit-ems' ), '', array( 'response' => 403 ) );
		}
		$id = isset( $_POST['booking_id'] ) ? absint( wp_unslash( $_POST['booking_id'] ) ) : 0;
		check_admin_referer( 'advit_review_event_booking_' . $id );
		$decision = isset( $_POST['decision'] ) ? sanitize_key( wp_unslash( $_POST['decision'] ) ) : '';
		if ( 0 === $id || ! in_array( $decision, array( 'confirm', 'confirm_free', 'decline' ), true ) ) {
			wp_die( esc_html__( 'Invalid booking action.', 'advit-ems' ), '', array( 'response' => 400 ) );
		}
		global $wpdb;
		$table = $wpdb->prefix . 'advit_event_bookings';
		$booking = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id=%d", $id ) );
		if ( ! $booking ) {
			wp_die( esc_html__( 'Booking not found or action not allowed.', 'advit-ems' ), '', array( 'response' => 404 ) );
		}
		if ( 'confirm_free' === $decision ) {
			if ( ! Advit_Booking_Payments::approve_free_event( $id ) ) {
				wp_die( esc_html__( 'Only a pending, zero-fee Demo class booking can be confirmed without payment.', 'advit-ems' ), '', array( 'response' => 409 ) );
			}
			wp_safe_redirect( admin_url( 'admin.php?page=advit-event-schedule&booking_reviewed=1' ) );
			exit;
		}
		if ( 'confirm' === $decision ) {
			if ( ! Advit_Booking_Payments::approve( 'event', $id ) ) {
				wp_die( esc_html__( 'This event needs a positive fee before it can be approved for payment.', 'advit-ems' ), '', array( 'response' => 409 ) );
			}
			wp_safe_redirect( admin_url( 'admin.php?page=advit-event-schedule&booking_reviewed=1' ) );
			exit;
		}
		$updated = $wpdb->update( $table, array( 'status' => 'declined', 'updated_at' => current_time( 'mysql' ) ), array( 'id' => $id, 'status' => 'pending' ) );
		if ( false === $updated || 0 === $updated ) {
			wp_die( esc_html__( 'The booking status could not be updated.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		advit_audit( 'event_booking_declined', 'bookings', $id, array( 'status' => 'declined' ) );
		wp_safe_redirect( admin_url( 'admin.php?page=advit-event-schedule&booking_reviewed=1' ) );
		exit;
	}

	private static function redirect_public( string $url, string $status, int $event_id ): void {
		$url = wp_validate_redirect( $url, home_url( '/' ) );
		parse_str( (string) parse_url( $url, PHP_URL_QUERY ), $query_args );
		$event_type = isset( $query_args['advit_event_type'] ) ? sanitize_key( (string) $query_args['advit_event_type'] ) : '';
		$heading_id = '' !== $event_type ? 'advit-event-calendar-title-' . $event_type : 'advit-event-calendar-title';
		wp_safe_redirect( add_query_arg( array( 'advit_event_booking' => $status, 'advit_event_id' => $event_id ), $url ) . '#' . $heading_id );
		exit;
	}

	private static function can_manage(): bool {
		return current_user_can( 'manage_options' ) || ( function_exists( 'advit_user_can' ) && advit_user_can( 'inquiries', 'edit' ) );
	}

	private static function sanitize_admin_event_date_filter( string $key ): array {
		if ( ! array_key_exists( $key, $_GET ) ) {
			return array( 'date' => '', 'valid' => true );
		}
		if ( ! is_string( $_GET[ $key ] ) ) {
			return array( 'date' => '', 'valid' => false );
		}
		$date = sanitize_text_field( wp_unslash( $_GET[ $key ] ) );
		if ( '' === $date ) {
			return array( 'date' => '', 'valid' => true );
		}
		$is_valid = (bool) preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date )
			&& checkdate( (int) substr( $date, 5, 2 ), (int) substr( $date, 8, 2 ), (int) substr( $date, 0, 4 ) );
		return array( 'date' => $is_valid ? $date : '', 'valid' => $is_valid );
	}

	private static function exam_type_label( string $exam_type ): string {
		$labels = array(
			'general' => __( 'General / other', 'advit-ems' ),
			'pte_academic' => __( 'PTE Academic', 'advit-ems' ),
			'ielts' => __( 'IELTS', 'advit-ems' ),
			'duolingo' => __( 'Duolingo English Test', 'advit-ems' ),
		);
		return $labels[ $exam_type ] ?? $labels['general'];
	}

	private static function get_custom_event_types(): array {
		$stored_types = get_option( 'advit_event_custom_types', array() );
		if ( ! is_array( $stored_types ) ) {
			return array();
		}

		$types = array();
		foreach ( $stored_types as $stored_type ) {
			if ( ! is_string( $stored_type ) ) {
				continue;
			}
			$label = sanitize_text_field( $stored_type );
			if ( '' === $label || self::text_length( $label ) > 80 || in_array( strtolower( $label ), array( 'paid mock test', 'demo class' ), true ) ) {
				continue;
			}
			$duplicate = false;
			foreach ( $types as $existing_type ) {
				if ( 0 === strcasecmp( $existing_type, $label ) ) {
					$duplicate = true;
					break;
				}
			}
			if ( ! $duplicate ) {
				$types[] = $label;
			}
		}
		return $types;
	}

	private static function insert_event_batch( array $event_data, array $dates ): ?array {
		global $wpdb;
		$events_table = $wpdb->prefix . 'advit_booking_events';
		if ( false === $wpdb->query( 'START TRANSACTION' ) ) {
			error_log( 'ADVIT event schedule transaction could not start: ' . $wpdb->last_error );
			return null;
		}

		$created_event_ids = array();
		foreach ( $dates as $date ) {
			$event_data['event_date'] = $date;
			$result = $wpdb->insert( $events_table, $event_data, array( '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%s', '%d', '%d', '%s' ) );
			if ( false === $result || 0 >= (int) $wpdb->insert_id ) {
				$insert_error = $wpdb->last_error;
				$wpdb->query( 'ROLLBACK' );
				error_log( 'ADVIT event schedule batch save failed and was rolled back: ' . $insert_error );
				return null;
			}
			$created_event_ids[] = array( 'id' => (int) $wpdb->insert_id, 'date' => $date );
		}

		if ( false === $wpdb->query( 'COMMIT' ) ) {
			$commit_error = $wpdb->last_error;
			$wpdb->query( 'ROLLBACK' );
			error_log( 'ADVIT event schedule batch commit failed: ' . $commit_error );
			return null;
		}
		return $created_event_ids;
	}

	private static function register_custom_event_type( string $label ): string {
		$types = self::get_custom_event_types();
		foreach ( $types as $existing_type ) {
			if ( 0 === strcasecmp( $existing_type, $label ) ) {
				return $existing_type;
			}
		}
		$types[] = $label;
		update_option( 'advit_event_custom_types', $types, false );
		if ( ! in_array( $label, self::get_custom_event_types(), true ) ) {
			wp_die( esc_html__( 'The custom event type could not be saved. Please try again or contact the site administrator.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		return $label;
	}

	private static function text_length( string $text ): int {
		if ( function_exists( 'mb_strlen' ) ) {
			return mb_strlen( $text, 'UTF-8' );
		}
		$character_count = preg_match_all( '/./us', $text, $characters );
		if ( false !== $character_count ) {
			return $character_count;
		}
		return strlen( $text );
	}

	private static function normalize_event_dates( array $raw_dates, int $event_id ): ?array {
		$dates = array();
		foreach ( $raw_dates as $raw_date ) {
			if ( ! is_string( $raw_date ) ) {
				return null;
			}
			$date = sanitize_text_field( $raw_date );
			if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) || ! checkdate( (int) substr( $date, 5, 2 ), (int) substr( $date, 8, 2 ), (int) substr( $date, 0, 4 ) ) || $date < current_time( 'Y-m-d' ) ) {
				return null;
			}
			if ( ! in_array( $date, $dates, true ) ) {
				$dates[] = $date;
			}
		}
		if ( empty( $dates ) || count( $dates ) > 100 || ( $event_id && 1 !== count( $dates ) ) ) {
			return null;
		}
		return $dates;
	}

	private static function matches_exam_filter( object $event, string $filter ): bool {
		if ( 'all' === $filter ) {
			return true;
		}
		if ( 'demo' === $filter ) {
			return 'demo_session' === (string) $event->event_type;
		}
		return 'mock_test' === (string) $event->event_type && $filter === (string) $event->exam_type;
	}

	private static function is_valid_event_fee( string $event_type, float $fee, bool $published ): bool {
		return is_finite( $fee ) && $fee >= 0 && ( ! $published || $fee > 0 || 'demo_session' === $event_type );
	}

	private static function event_category_label( object $event ): string {
		if ( ! empty( $event->event_type_label ) ) {
			return (string) $event->event_type_label;
		}
		if ( 'mock_test' !== $event->event_type ) {
			return __( 'Demo class', 'advit-ems' );
		}
		$exam_type = isset( $event->exam_type ) ? (string) $event->exam_type : 'general';
		if ( 'general' === $exam_type ) {
			return __( 'Paid mock test', 'advit-ems' );
		}
		return sprintf( __( '%s mock test', 'advit-ems' ), self::exam_type_label( $exam_type ) );
	}

	private static function calendar_event_tag( object $event ): string {
		if ( ! empty( $event->event_type_label ) ) {
			return (string) $event->event_type_label;
		}
		if ( 'mock_test' !== $event->event_type ) {
			return __( 'Demo', 'advit-ems' );
		}
		$labels = array(
			'general' => __( 'Other', 'advit-ems' ),
			'pte_academic' => __( 'PTE', 'advit-ems' ),
			'ielts' => __( 'IELTS', 'advit-ems' ),
			'duolingo' => __( 'Duolingo', 'advit-ems' ),
		);
		return $labels[ (string) ( $event->exam_type ?? 'general' ) ] ?? $labels['general'];
	}

	private static function is_bookable( object $event, int $remaining ): bool {
		return $remaining > 0 && self::is_open_event( $event );
	}

	public static function format_fee( object $event ): string {
		if ( 'demo_session' === (string) ( $event->event_type ?? '' ) && 0.0 === (float) ( $event->fee ?? 0 ) ) {
			return __( 'Free', 'advit-ems' );
		}
		return sprintf( __( 'NPR %s', 'advit-ems' ), number_format_i18n( (float) ( $event->fee ?? 0 ), 2 ) );
	}

	private static function is_open_event( object $event ): bool {
		$event_has_not_started = $event->event_date > current_time( 'Y-m-d' )
			|| ( $event->event_date === current_time( 'Y-m-d' ) && $event->start_time > current_time( 'H:i:s' ) );
		$schedule_key = 'mock_test' === $event->event_type ? 'mock_test' : 'demo_class';
		return 'published' === $event->status
			&& in_array( $event->event_type, self::TYPES, true )
			&& $event_has_not_started
			&& empty( $event->is_demo )
			&& ( ( 'demo_session' === $event->event_type && (float) $event->fee >= 0 ) || ( 'mock_test' === $event->event_type && (float) $event->fee > 0 ) )
			&& Advit_Bookings::is_service_event_allowed( $schedule_key, (string) $event->event_date, substr( (string) $event->start_time, 0, 5 ), substr( (string) $event->end_time, 0, 5 ) );
	}

}
