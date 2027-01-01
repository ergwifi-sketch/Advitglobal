<?php
/**
 * Student class requests and staff approval workflow.
 *
 * @package Advit_EMS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Advit_Class_Enrollment {

	public static function init(): void {
		add_shortcode( 'advit_class_enrollment', array( __CLASS__, 'render_schedule_page' ) );
		add_action( 'admin_post_advit_request_class_session', array( __CLASS__, 'handle_request' ) );
		add_action( 'admin_post_advit_review_class_request', array( __CLASS__, 'handle_review' ) );
	}

	public static function batch_occupancy( int $batch_id, string $batch_name ): int {
		global $wpdb;
		$students_table = $wpdb->prefix . 'advit_students';
		$requests_table = $wpdb->prefix . 'advit_class_enrollment_requests';
		$student_count_result = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$students_table}
				WHERE batch_code = %s AND archived = 0 AND status = 'active'
				AND (remarks IS NULL OR remarks NOT LIKE %s)",
				$batch_name,
				'%DEMO DATA%'
			)
		);
		if ( '' !== $wpdb->last_error ) {
			error_log( 'ADVIT batch occupancy student query failed: ' . $wpdb->last_error );
			wp_die( esc_html__( 'The batch capacity could not be checked. Please try again or contact the site administrator.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		$unassigned_requests_result = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(DISTINCT r.student_id)
				FROM {$requests_table} r
				INNER JOIN {$students_table} s ON s.id = r.student_id
				WHERE r.batch_id = %d AND r.status IN ('pending', 'approved')
				AND s.archived = 0 AND s.status = 'active'
				AND (s.remarks IS NULL OR s.remarks NOT LIKE %s)
				AND COALESCE(s.batch_code, '') <> %s",
				$batch_id,
				'%DEMO DATA%',
				$batch_name
			)
		);
		if ( '' !== $wpdb->last_error ) {
			error_log( 'ADVIT batch occupancy request query failed: ' . $wpdb->last_error );
			wp_die( esc_html__( 'The batch capacity could not be checked. Please try again or contact the site administrator.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		return (int) $student_count_result + (int) $unassigned_requests_result;
	}

	public static function student_can_join_batch( string $current_batch, string $requested_batch ): bool {
		return '' === $current_batch || $current_batch === $requested_batch;
	}

	public static function render_schedule_page( array $attributes ): string {
		$mode = sanitize_key( $attributes['mode'] ?? '' );
		if ( ! in_array( $mode, array( 'classroom', 'online' ), true ) ) {
			return '';
		}

		if ( ! is_user_logged_in() ) {
			$login_page = get_page_by_path( 'student-login' );
			$login_url = add_query_arg( 'redirect_to', get_permalink(), $login_page ? get_permalink( $login_page ) : home_url( '/student-login/' ) );
			$register_url = add_query_arg(
				array(
					'auth' => 'register',
					'redirect_to' => get_permalink(),
				),
				$login_page ? get_permalink( $login_page ) : home_url( '/student-login/' )
			);
			ob_start();
			?>
			<section class="advit-section">
				<div class="advit-container advit-class-enrollment">
					<div class="advit-class-intro">
						<span class="advit-portal-eyebrow"><?php esc_html_e( 'ADVIT CLASS SCHEDULE', 'advit-ems' ); ?></span>
						<h2><?php echo esc_html( 'online' === $mode ? __( 'Join an Online Batch', 'advit-ems' ) : __( 'Join a Classroom Batch', 'advit-ems' ) ); ?></h2>
						<p><?php esc_html_e( 'Sign in to your approved student account to view available dates and request a place. ADVIT staff will review your request before confirming access.', 'advit-ems' ); ?></p>
						<?php self::render_public_schedule_preview( $mode ); ?>
						<a class="advit-btn advit-btn-primary" href="<?php echo esc_url( $login_url ); ?>"><?php esc_html_e( 'Sign in to continue', 'advit-ems' ); ?></a>
						<a class="advit-btn advit-btn-outline" href="<?php echo esc_url( $register_url ); ?>"><?php esc_html_e( 'Create a student account', 'advit-ems' ); ?></a>
					</div>
				</div>
			</section>
			<?php
			return (string) ob_get_clean();
		}

		$user = wp_get_current_user();
		$student = self::student_record( (int) $user->ID );
		ob_start();
		?>
		<section class="advit-section">
			<div class="advit-container advit-class-enrollment">
				<div class="advit-class-intro">
					<span class="advit-portal-eyebrow"><?php esc_html_e( 'ADVIT CLASS SCHEDULE', 'advit-ems' ); ?></span>
					<h2><?php echo esc_html( 'online' === $mode ? __( 'Join an Online Batch', 'advit-ems' ) : __( 'Join a Classroom Batch', 'advit-ems' ) ); ?></h2>
					<p><?php esc_html_e( 'Choose a highlighted class date to request a place. Your request must be approved by ADVIT staff before your place is confirmed.', 'advit-ems' ); ?></p>
					<?php self::render_public_schedule_preview( $mode ); ?>
				</div>
				<?php self::render_request_notice(); ?>
				<?php if ( ! $student ) : ?>
					<div class="advit-class-notice" role="status"><?php esc_html_e( 'Your student account must be approved and linked to an active student record before you can request a class. Please contact ADVIT reception if you need help.', 'advit-ems' ); ?></div>
				<?php else : ?>
					<?php self::render_batches( $mode, (int) $student->id ); ?>
				<?php endif; ?>
			</div>
		</section>
		<?php
		return (string) ob_get_clean();
	}

	private static function render_batches( string $mode, int $student_id ): void {
		global $wpdb;
		$today = current_time( 'Y-m-d' );
		$student_batch = (string) $wpdb->get_var(
			$wpdb->prepare( "SELECT batch_code FROM {$wpdb->prefix}advit_students WHERE id = %d LIMIT 1", $student_id )
		);
		$table = $wpdb->prefix . 'advit_batches';
		$request_table = $wpdb->prefix . 'advit_class_enrollment_requests';
		$batches = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT b.*,
					(SELECT COUNT(*) FROM {$wpdb->prefix}advit_students s WHERE s.batch_code = b.name AND s.archived = 0 AND s.status = 'active' AND (s.remarks IS NULL OR s.remarks NOT LIKE %s))
					+ (SELECT COUNT(DISTINCT r.student_id) FROM {$request_table} r
						INNER JOIN {$wpdb->prefix}advit_students s ON s.id = r.student_id
						WHERE r.batch_id = b.id AND r.status IN ('pending','approved')
						AND s.archived = 0 AND s.status = 'active'
						AND (s.remarks IS NULL OR s.remarks NOT LIKE %s)
						AND COALESCE(s.batch_code, '') <> b.name) AS request_count
				FROM {$table} b
				WHERE b.status = 'active' AND b.delivery_mode = %s AND b.end_date >= %s
				ORDER BY b.start_date ASC, b.start_time ASC, b.name ASC",
				'%DEMO DATA%',
				'%DEMO DATA%',
				$mode,
				$today
			)
		);
		if ( empty( $batches ) ) {
			?>
			<div class="advit-class-empty">
				<h2><?php esc_html_e( 'No upcoming batches are published yet', 'advit-ems' ); ?></h2>
				<p><?php esc_html_e( 'ADVIT will show available dates here after the administrator publishes a schedule.', 'advit-ems' ); ?></p>
			</div>
			<?php
			return;
		}

		foreach ( $batches as $batch ) {
			$request = $wpdb->get_row(
				$wpdb->prepare(
					"SELECT CASE WHEN r.status = 'approved' AND COALESCE(s.batch_code, '') <> b.name THEN 'cancelled' ELSE r.status END AS status,
						r.requested_start_date
					FROM {$request_table} r
					INNER JOIN {$wpdb->prefix}advit_students s ON s.id = r.student_id
					INNER JOIN {$wpdb->prefix}advit_batches b ON b.id = r.batch_id
					WHERE r.student_id = %d AND r.batch_id = %d LIMIT 1",
					$student_id,
					(int) $batch->id
				)
			);
			$seats_left = max( 0, (int) $batch->capacity - (int) $batch->request_count );
			$is_assigned_to_batch = $student_batch === (string) $batch->name;
			$request_closed = $request && in_array( $request->status, array( 'rejected', 'cancelled' ), true );
			$can_request = empty( $batch->is_demo ) && '' === $student_batch && ( ! $request || $request_closed ) && $seats_left > 0;
			?>
			<article class="advit-class-batch-card">
				<div class="advit-class-batch-heading">
					<div>
						<span class="advit-class-mode"><?php echo esc_html( 'online' === $mode ? __( 'LIVE ONLINE', 'advit-ems' ) : __( 'IN PERSON', 'advit-ems' ) ); ?></span>
						<h2><?php echo esc_html( (string) $batch->name ); ?></h2>
						<p><?php echo esc_html( self::course_label( (string) $batch->course_slug ) ); ?></p>
					</div>
					<?php if ( empty( $batch->is_demo ) ) : ?>
						<div class="advit-class-seat-count"><?php printf( esc_html__( '%d places left', 'advit-ems' ), $seats_left ); ?></div>
					<?php endif; ?>
				</div>
				<?php if ( ! empty( $batch->is_demo ) ) : ?>
					<div class="advit-class-notice"><?php esc_html_e( 'Sample schedule for design preview only. This class is not real and cannot be booked.', 'advit-ems' ); ?></div>
				<?php endif; ?>
				<div class="advit-class-details">
					<div><span><?php esc_html_e( 'Class days', 'advit-ems' ); ?></span><strong><?php echo esc_html( (string) $batch->class_days ); ?></strong></div>
					<div><span><?php esc_html_e( 'Time', 'advit-ems' ); ?></span><strong><?php echo esc_html( self::format_time( (string) $batch->start_time ) . ' – ' . self::format_time( (string) $batch->end_time ) ); ?></strong></div>
					<div><span><?php esc_html_e( 'Schedule dates', 'advit-ems' ); ?></span><strong><?php echo esc_html( self::format_date( (string) $batch->start_date ) . ' – ' . self::format_date( (string) $batch->end_date ) ); ?></strong></div>
					<?php $next_session = self::get_next_session( $batch ); ?>
					<?php if ( $next_session ) : ?>
						<div><span><?php esc_html_e( 'Next class', 'advit-ems' ); ?></span><strong><?php echo esc_html( wp_date( 'D, M j, Y · g:i A', $next_session['start']->getTimestamp(), wp_timezone() ) ); ?> <span class="advit-live-indicator<?php echo $next_session['live'] ? ' is-live' : ''; ?>" data-class-live-clock data-start="<?php echo esc_attr( (string) $next_session['start']->getTimestamp() ); ?>" data-end="<?php echo esc_attr( (string) $next_session['end']->getTimestamp() ); ?>" data-label-live="<?php esc_attr_e( 'LIVE NOW', 'advit-ems' ); ?>" data-label-upcoming="<?php esc_attr_e( 'Upcoming', 'advit-ems' ); ?>" data-label-ended="<?php esc_attr_e( 'Class ended', 'advit-ems' ); ?>"><?php echo esc_html( $next_session['live'] ? __( 'LIVE NOW', 'advit-ems' ) : __( 'Upcoming', 'advit-ems' ) ); ?></span></strong></div>
					<?php endif; ?>
					<?php if ( 'classroom' === $mode ) : ?>
						<div><span><?php esc_html_e( 'Location', 'advit-ems' ); ?></span><strong><?php echo esc_html( (string) $batch->location ); ?></strong></div>
					<?php else : ?>
						<div><span><?php esc_html_e( 'Meeting access', 'advit-ems' ); ?></span><strong><?php esc_html_e( 'Shared only after approval', 'advit-ems' ); ?></strong></div>
					<?php endif; ?>
				</div>
				<?php if ( $is_assigned_to_batch ) : ?>
					<div class="advit-class-notice" role="status"><?php esc_html_e( 'You are already assigned to this batch. The schedule and any online access are available in your Student Dashboard.', 'advit-ems' ); ?></div>
				<?php elseif ( '' !== $student_batch ) : ?>
					<div class="advit-class-notice"><?php esc_html_e( 'You are already assigned to another batch. Contact ADVIT staff to move you before this class request can be approved.', 'advit-ems' ); ?></div>
				<?php elseif ( $request && ! $request_closed ) : ?>
					<div class="advit-class-notice">
						<?php
						if ( 'approved' === $request->status ) {
							esc_html_e( 'Your request is approved. The confirmed schedule and access details are in your Student Dashboard.', 'advit-ems' );
						} else {
							esc_html_e( 'Your request is awaiting staff review. You will receive an email when it is reviewed.', 'advit-ems' );
						}
						?>
					</div>
				<?php elseif ( $seats_left < 1 ) : ?>
					<div class="advit-class-notice"><?php esc_html_e( 'This batch is currently full. Please check another schedule.', 'advit-ems' ); ?></div>
				<?php elseif ( $request && 'rejected' === $request->status ) : ?>
					<div class="advit-class-notice"><?php esc_html_e( 'Your previous request was not approved. You may choose another start date and submit a new request.', 'advit-ems' ); ?></div>
				<?php endif; ?>
				<?php self::render_calendar( $batch, $can_request ); ?>
				<?php if ( $can_request ) : ?>
					<form class="advit-class-request-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-class-request-form>
						<?php wp_nonce_field( 'advit_request_class_session_' . (int) $batch->id ); ?>
						<input type="hidden" name="action" value="advit_request_class_session">
						<input type="hidden" name="batch_id" value="<?php echo esc_attr( (string) $batch->id ); ?>">
						<input type="hidden" name="requested_start_date" value="">
						<input type="hidden" name="return_to" value="<?php echo esc_url( get_permalink() ); ?>">
						<p class="advit-class-selected-date" data-class-selected-date><?php esc_html_e( 'Select a highlighted class date to continue.', 'advit-ems' ); ?></p>
						<button class="advit-btn advit-btn-primary" type="submit" disabled><?php esc_html_e( 'Request to join batch', 'advit-ems' ); ?></button>
					</form>
				<?php endif; ?>
			</article>
			<?php
		}
	}

	public static function get_next_session( object $batch ): ?array {
		$start_time = substr( (string) ( $batch->start_time ?? '' ), 0, 5 );
		$end_time = substr( (string) ( $batch->end_time ?? '' ), 0, 5 );
		if ( ! preg_match( '/^(?:[01]\d|2[0-3]):[0-5]\d$/', $start_time ) || ! preg_match( '/^(?:[01]\d|2[0-3]):[0-5]\d$/', $end_time ) ) {
			return null;
		}
		$raw_days = array_filter( array_map( 'strtolower', array_map( 'trim', explode( ',', (string) ( $batch->class_days ?? '' ) ) ) ) );
		$daily = in_array( 'daily', $raw_days, true );
		$days = array_map( static fn( string $day ): string => substr( $day, 0, 3 ), $raw_days );
		$now = new DateTimeImmutable( 'now', wp_timezone() );
		$today = $now->setTime( 0, 0 );
		for ( $offset = 0; $offset <= 365; ++$offset ) {
			$date = $today->modify( '+' . $offset . ' days' );
			$date_string = $date->format( 'Y-m-d' );
			if ( ( ! empty( $batch->start_date ) && $date_string < (string) $batch->start_date ) || ( ! empty( $batch->end_date ) && $date_string > (string) $batch->end_date ) ) {
				continue;
			}
			if ( ! $daily && ! in_array( strtolower( $date->format( 'D' ) ), $days, true ) ) {
				continue;
			}
			$start = DateTimeImmutable::createFromFormat( '!Y-m-d H:i', $date_string . ' ' . $start_time, wp_timezone() );
			$end = DateTimeImmutable::createFromFormat( '!Y-m-d H:i', $date_string . ' ' . $end_time, wp_timezone() );
			if ( ! $start || ! $end || $end <= $start ) {
				continue;
			}
			if ( $start <= $now && $end >= $now ) {
				return array( 'start' => $start, 'end' => $end, 'live' => true );
			}
			if ( $start > $now ) {
				return array( 'start' => $start, 'end' => $end, 'live' => false );
			}
		}
		return null;
	}

	private static function render_public_schedule_preview( string $mode ): void {
		if ( 'online' !== $mode ) {
			return;
		}
		global $wpdb;
		$batches = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT name, course_slug, class_days, start_time, end_time, start_date, end_date FROM {$wpdb->prefix}advit_batches WHERE status='active' AND is_demo=0 AND delivery_mode='online' AND (end_date IS NULL OR end_date >= %s)",
				current_time( 'Y-m-d' )
			)
		);
		if ( null === $batches ) {
			error_log( 'ADVIT upcoming online schedule query failed: ' . $wpdb->last_error );
			wp_die( esc_html__( 'Upcoming online class dates could not be loaded.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		$sessions = array();
		foreach ( $batches as $batch ) {
			$session = self::get_next_session( $batch );
			if ( $session ) {
				$sessions[] = array( 'batch' => $batch, 'session' => $session );
			}
		}
		usort( $sessions, static function ( array $left, array $right ): int {
			return $left['session']['start'] <=> $right['session']['start'];
		} );
		?>
		<div class="advit-upcoming-online-schedule">
			<h3><?php esc_html_e( 'Upcoming online classes', 'advit-ems' ); ?></h3>
			<?php if ( empty( $sessions ) ) : ?>
				<p><?php esc_html_e( 'No upcoming online class dates are published yet.', 'advit-ems' ); ?></p>
			<?php else : ?>
				<ul>
					<?php foreach ( array_slice( $sessions, 0, 3 ) as $item ) : ?>
						<li>
							<strong><?php echo esc_html( (string) $item['batch']->name ); ?></strong>
							<span><?php echo esc_html( wp_date( 'D, M j, Y · g:i A', $item['session']['start']->getTimestamp(), wp_timezone() ) . ' ' . wp_timezone()->getName() ); ?></span>
							<span class="advit-live-indicator<?php echo $item['session']['live'] ? ' is-live' : ''; ?>" data-class-live-clock data-start="<?php echo esc_attr( (string) $item['session']['start']->getTimestamp() ); ?>" data-end="<?php echo esc_attr( (string) $item['session']['end']->getTimestamp() ); ?>" data-label-live="<?php esc_attr_e( 'LIVE NOW', 'advit-ems' ); ?>" data-label-upcoming="<?php esc_attr_e( 'Upcoming', 'advit-ems' ); ?>" data-label-ended="<?php esc_attr_e( 'Class ended', 'advit-ems' ); ?>"><?php echo esc_html( $item['session']['live'] ? __( 'LIVE NOW', 'advit-ems' ) : __( 'Upcoming', 'advit-ems' ) ); ?></span>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</div>
		<?php
	}

	private static function render_calendar( object $batch, bool $interactive ): void {
		$start = DateTimeImmutable::createFromFormat( '!Y-m-d', (string) $batch->start_date, wp_timezone() );
		$end = DateTimeImmutable::createFromFormat( '!Y-m-d', (string) $batch->end_date, wp_timezone() );
		$today = new DateTimeImmutable( current_time( 'Y-m-d' ), wp_timezone() );
		if ( ! $start || ! $end || $end < $start ) {
			echo '<p class="advit-class-notice">' . esc_html__( 'This batch calendar is being updated. Please check again soon.', 'advit-ems' ) . '</p>';
			return;
		}
		if ( (int) $start->diff( $end )->format( '%a' ) > 365 ) {
			echo '<p class="advit-class-notice">' . esc_html__( 'This batch schedule is longer than the supported calendar period. Please contact ADVIT.', 'advit-ems' ) . '</p>';
			return;
		}
		if ( $start < $today ) {
			$start = $today;
		}
		if ( $end < $start ) {
			echo '<p class="advit-class-notice">' . esc_html__( 'There are no future dates in this schedule.', 'advit-ems' ) . '</p>';
			return;
		}

		$day_names = array_map( static fn( string $day ): string => substr( strtolower( trim( $day ) ), 0, 3 ), explode( ',', (string) $batch->class_days ) );
		$daily = in_array( 'dai', $day_names, true );
		$calendar_start = $start->modify( 'first day of this month' );
		$first_month = $calendar_start->format( 'Y-m' );
		$months = array();
		$cursor = $calendar_start;
		while ( $cursor <= $end ) {
			$months[] = $cursor;
			$cursor = $cursor->modify( 'first day of next month' );
		}
		$id = 'advit-class-calendar-' . (int) $batch->id;
		wp_enqueue_script( 'advit-nepali-calendar', ADVIT_EMS_URL . 'assets/nepali-calendar.js', array(), ADVIT_EMS_VERSION, true );
		?>
		<div class="advit-class-calendar" data-class-calendar>
			<div class="advit-class-calendar-heading">
				<h3><?php esc_html_e( 'Choose a class date', 'advit-ems' ); ?></h3>
				<label for="<?php echo esc_attr( $id ); ?>"><?php esc_html_e( 'Month', 'advit-ems' ); ?>
					<select id="<?php echo esc_attr( $id ); ?>" data-class-calendar-select>
						<?php foreach ( $months as $month ) : ?>
							<option value="<?php echo esc_attr( $month->format( 'Y-m' ) ); ?>" data-calendar-month data-ad-label="<?php echo esc_attr( wp_date( 'F Y', $month->getTimestamp() ) ); ?>" <?php selected( $month->format( 'Y-m' ), $first_month ); ?>><?php echo esc_html( wp_date( 'F Y', $month->getTimestamp() ) ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
				<label class="advit-calendar-system"><?php esc_html_e( 'Calendar', 'advit-ems' ); ?>
					<select data-calendar-system>
						<option value="ad"><?php esc_html_e( 'AD (English)', 'advit-ems' ); ?></option>
						<option value="bs"><?php esc_html_e( 'BS (Nepali)', 'advit-ems' ); ?></option>
					</select>
				</label>
			</div>
			<?php foreach ( $months as $month ) : ?>
				<?php
				$month_key = $month->format( 'Y-m' );
				$month_first = $month->modify( 'first day of this month' );
				$days_in_month = (int) $month_first->format( 't' );
				$offset = (int) $month_first->format( 'N' ) - 1;
				$total_cells = (int) ( ceil( ( $offset + $days_in_month ) / 7 ) * 7 );
				?>
				<div class="advit-class-calendar-month" data-calendar-month="<?php echo esc_attr( $month_key ); ?>" <?php echo $month_key === $first_month ? '' : 'hidden'; ?>>
					<table aria-label="<?php echo esc_attr( wp_date( 'F Y', $month->getTimestamp() ) ); ?>" data-ad-label="<?php echo esc_attr( wp_date( 'F Y', $month->getTimestamp() ) ); ?>">
						<thead><tr><?php foreach ( array( 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun' ) as $weekday ) : ?><th scope="col"><?php echo esc_html( $weekday ); ?></th><?php endforeach; ?></tr></thead>
						<tbody>
						<?php for ( $cell = 0; $cell < $total_cells; $cell++ ) : ?>
							<?php if ( 0 === $cell % 7 ) : ?><tr><?php endif; ?>
							<?php
							$day_number = $cell - $offset + 1;
							$date = $day_number >= 1 && $day_number <= $days_in_month ? $month_first->setDate( (int) $month_first->format( 'Y' ), (int) $month_first->format( 'm' ), $day_number ) : null;
							$is_session = $date && $date >= $start && $date <= $end && ( $daily || in_array( strtolower( $date->format( 'D' ) ), $day_names, true ) );
							?>
							<td>
								<?php if ( $date && $is_session && $interactive ) : ?>
									<button type="button" class="advit-class-calendar-day is-available" data-class-session-date="<?php echo esc_attr( $date->format( 'Y-m-d' ) ); ?>" data-class-session-label="<?php echo esc_attr( wp_date( 'l, F j, Y', $date->getTimestamp() ) ); ?>" data-calendar-date="<?php echo esc_attr( $date->format( 'Y-m-d' ) ); ?>" data-calendar-day-number data-ad-number="<?php echo esc_attr( $date->format( 'j' ) ); ?>"><?php echo esc_html( $date->format( 'j' ) ); ?></button>
								<?php elseif ( $date ) : ?>
									<span class="advit-class-calendar-day<?php echo $is_session ? ' is-available' : ''; ?>" data-calendar-date="<?php echo esc_attr( $date->format( 'Y-m-d' ) ); ?>" data-calendar-day-number data-ad-number="<?php echo esc_attr( $date->format( 'j' ) ); ?>"><?php echo esc_html( $date->format( 'j' ) ); ?></span>
								<?php endif; ?>
							</td>
							<?php if ( 6 === $cell % 7 ) : ?></tr><?php endif; ?>
						<?php endfor; ?>
						</tbody>
					</table>
				</div>
			<?php endforeach; ?>
			<p class="advit-class-calendar-legend"><span aria-hidden="true"></span><?php esc_html_e( 'Highlighted dates are available class days.', 'advit-ems' ); ?></p>
		</div>
		<?php
	}

	public static function render_student_requests( int $student_id ): void {
		global $wpdb;
		$requests = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT CASE WHEN r.status = 'approved' AND COALESCE(s.batch_code, '') <> b.name THEN 'cancelled' ELSE r.status END AS status,
					r.requested_start_date, b.name, b.delivery_mode, b.class_days, b.start_time, b.end_time, b.location, b.join_url
				FROM {$wpdb->prefix}advit_class_enrollment_requests r
				INNER JOIN {$wpdb->prefix}advit_batches b ON b.id = r.batch_id
					INNER JOIN {$wpdb->prefix}advit_students s ON s.id = r.student_id
				WHERE r.student_id = %d
				ORDER BY r.created_at DESC",
				$student_id
			)
		);
		if ( empty( $requests ) ) {
			return;
		}
		?>
		<div class="advit-portal-card">
			<h2><?php esc_html_e( 'My class requests', 'advit-ems' ); ?></h2>
			<div class="advit-portal-table-wrap"><table class="advit-portal-table">
				<thead><tr><th><?php esc_html_e( 'Batch', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Requested start', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Status', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Schedule / approved access', 'advit-ems' ); ?></th></tr></thead>
				<tbody>
				<?php foreach ( $requests as $request ) : ?>
					<tr>
						<td><?php echo esc_html( (string) $request->name ); ?></td>
						<td><?php echo esc_html( self::format_date( (string) $request->requested_start_date ) ); ?></td>
						<td><?php echo Advit_Admin::status_badge( (string) $request->status ); ?></td>
						<td>
							<?php if ( 'approved' === $request->status ) : ?>
								<strong><?php echo esc_html( (string) $request->class_days . ' · ' . self::format_time( (string) $request->start_time ) . ' – ' . self::format_time( (string) $request->end_time ) ); ?></strong><br>
								<?php if ( 'online' === $request->delivery_mode && '' !== (string) $request->join_url ) : ?>
									<a href="<?php echo esc_url( (string) $request->join_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Join online class', 'advit-ems' ); ?></a>
								<?php elseif ( 'classroom' === $request->delivery_mode ) : ?>
									<?php echo esc_html( (string) $request->location ); ?>
								<?php else : ?>
									<?php esc_html_e( 'Contact ADVIT reception for access details.', 'advit-ems' ); ?>
								<?php endif; ?>
							<?php elseif ( 'cancelled' === $request->status ) : ?>
								<?php esc_html_e( 'This request was cancelled because your batch assignment changed.', 'advit-ems' ); ?>
							<?php elseif ( 'rejected' === $request->status ) : ?>
								<?php esc_html_e( 'This request was declined. You can choose another available batch or contact ADVIT.', 'advit-ems' ); ?>
							<?php else : ?>
								<?php esc_html_e( 'Available after staff approval', 'advit-ems' ); ?>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table></div>
		</div>
		<?php
	}

	public static function render_review_panel(): void {
		global $wpdb;
		if ( ! self::can_review() ) {
			return;
		}
		$notice = isset( $_GET['class_request'] ) && is_string( $_GET['class_request'] ) ? sanitize_key( wp_unslash( $_GET['class_request'] ) ) : '';
		$rows = $wpdb->get_results(
			"SELECT r.id, r.status, r.requested_start_date, r.created_at, s.full_name, s.email, s.batch_code AS current_batch,
				b.name AS batch_name, b.delivery_mode, b.class_days, b.start_time, b.end_time
			FROM {$wpdb->prefix}advit_class_enrollment_requests r
			INNER JOIN {$wpdb->prefix}advit_students s ON s.id = r.student_id
			INNER JOIN {$wpdb->prefix}advit_batches b ON b.id = r.batch_id
			ORDER BY CASE WHEN r.status = 'pending' THEN 0 ELSE 1 END, r.created_at DESC
			LIMIT 100"
		);
		?>
		<div class="advit-portal-card">
			<h2><?php esc_html_e( 'Class enrollment requests', 'advit-ems' ); ?></h2>
			<?php if ( 'reviewed' === $notice ) : ?><p class="advit-class-notice" role="status"><?php esc_html_e( 'The request was reviewed, the student was added to the batch, and the student was notified.', 'advit-ems' ); ?></p>
			<?php elseif ( 'review_email_failed' === $notice ) : ?><p class="advit-class-notice" role="alert"><?php esc_html_e( 'The request and batch assignment were saved, but the student notification email could not be sent. Check site mail settings and contact the student directly.', 'advit-ems' ); ?></p>
			<?php elseif ( 'student_batch_conflict' === $notice ) : ?><p class="advit-class-notice" role="alert"><?php esc_html_e( 'The student is already assigned to another batch. Move them from Batch roster first, then approve this request.', 'advit-ems' ); ?></p>
			<?php elseif ( 'batch_full' === $notice ) : ?><p class="advit-class-notice" role="alert"><?php esc_html_e( 'This batch is now over capacity. Free a place or increase its capacity before approving this request.', 'advit-ems' ); ?></p>
			<?php elseif ( 'student_unavailable' === $notice ) : ?><p class="advit-class-notice" role="alert"><?php esc_html_e( 'This student is no longer active. Update the student record before approving the request.', 'advit-ems' ); ?></p>
			<?php elseif ( 'batch_unavailable' === $notice ) : ?><p class="advit-class-notice" role="alert"><?php esc_html_e( 'This batch is no longer active. Reopen or replace the batch before approving the request.', 'advit-ems' ); ?></p><?php endif; ?>
			<?php if ( empty( $rows ) ) : ?>
				<p><?php esc_html_e( 'There are no class enrollment requests yet.', 'advit-ems' ); ?></p>
			<?php else : ?>
				<div class="advit-portal-table-wrap"><table class="advit-portal-table">
					<thead><tr><th><?php esc_html_e( 'Student', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Batch', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Requested start', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Schedule', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Mode', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Status / action', 'advit-ems' ); ?></th></tr></thead>
					<tbody>
					<?php foreach ( $rows as $row ) : ?>
						<tr>
							<td><strong><?php echo esc_html( (string) $row->full_name ); ?></strong><br><a href="mailto:<?php echo esc_attr( (string) $row->email ); ?>"><?php echo esc_html( (string) $row->email ); ?></a></td>
							<td><?php echo esc_html( (string) $row->batch_name ); ?><?php if ( '' !== (string) $row->current_batch && (string) $row->current_batch !== (string) $row->batch_name ) : ?><br><small><?php printf( esc_html__( 'Currently assigned to: %s', 'advit-ems' ), esc_html( (string) $row->current_batch ) ); ?></small><?php endif; ?></td>
							<td><?php echo esc_html( self::format_date( (string) $row->requested_start_date ) ); ?></td>
							<td><?php echo esc_html( (string) $row->class_days . ' · ' . self::format_time( (string) $row->start_time ) . ' – ' . self::format_time( (string) $row->end_time ) ); ?></td>
							<td><?php echo esc_html( ucfirst( (string) $row->delivery_mode ) ); ?></td>
							<td>
								<?php echo Advit_Admin::status_badge( (string) $row->status ); ?>
								<?php if ( 'pending' === $row->status ) : ?>
									<?php foreach ( array( 'approved' => __( 'Approve', 'advit-ems' ), 'rejected' => __( 'Decline', 'advit-ems' ) ) as $decision => $label ) : ?>
										<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="advit-class-review-form">
											<?php wp_nonce_field( 'advit_review_class_request_' . (int) $row->id ); ?>
											<input type="hidden" name="action" value="advit_review_class_request">
											<input type="hidden" name="request_id" value="<?php echo esc_attr( (string) $row->id ); ?>">
											<input type="hidden" name="decision" value="<?php echo esc_attr( $decision ); ?>">
											<input type="hidden" name="return_to" value="<?php echo esc_url( get_permalink() ); ?>">
											<button class="button" type="submit"><?php echo esc_html( $label ); ?></button>
										</form>
									<?php endforeach; ?>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table></div>
			<?php endif; ?>
		</div>
		<?php
	}

	public static function handle_request(): void {
		if ( ! is_user_logged_in() ) {
			wp_die( esc_html__( 'Sign in with an approved student account to request a class.', 'advit-ems' ), '', array( 'response' => 403 ) );
		}
		$batch_id = absint( $_POST['batch_id'] ?? 0 );
		check_admin_referer( 'advit_request_class_session_' . $batch_id );
		$user = wp_get_current_user();
		$student = self::student_record( (int) $user->ID );
		if ( ! $student || ( is_string( $student->remarks ) && false !== stripos( $student->remarks, 'DEMO DATA' ) ) ) {
			wp_die( esc_html__( 'An approved and linked student account is required to request a class.', 'advit-ems' ), '', array( 'response' => 403 ) );
		}

		global $wpdb;
		$batch = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$wpdb->prefix}advit_batches WHERE id = %d AND status = 'active' AND is_demo = 0 LIMIT 1",
				$batch_id
			)
		);
		$requested_date = sanitize_text_field( wp_unslash( $_POST['requested_start_date'] ?? '' ) );
		if ( ! $batch || ! self::valid_scheduled_date( $batch, $requested_date ) ) {
			self::redirect_request_notice( 'invalid_date', $batch ? (string) $batch->delivery_mode : 'classroom' );
		}
		if ( '' !== (string) $student->batch_code ) {
			self::redirect_request_notice( 'already_enrolled', (string) $batch->delivery_mode );
		}
		$request_table = $wpdb->prefix . 'advit_class_enrollment_requests';
		$now = current_time( 'mysql' );
		if ( false === $wpdb->query( 'START TRANSACTION' ) ) {
			wp_die( esc_html__( 'Unable to start your class request. Please try again.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		$locked_student = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT id, batch_code, status, archived, remarks FROM {$wpdb->prefix}advit_students WHERE id = %d FOR UPDATE",
				(int) $student->id
			)
		);
		if ( ! $locked_student || 'active' !== $locked_student->status || (int) $locked_student->archived !== 0 || ( is_string( $locked_student->remarks ) && false !== stripos( $locked_student->remarks, 'DEMO DATA' ) ) ) {
			$wpdb->query( 'ROLLBACK' );
			wp_die( esc_html__( 'Your student record is no longer active. Please contact ADVIT reception.', 'advit-ems' ), '', array( 'response' => 403 ) );
		}
		$batch = $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM {$wpdb->prefix}advit_batches WHERE id = %d AND status = 'active' AND is_demo = 0 FOR UPDATE", $batch_id )
		);
		if ( ! $batch || ! self::valid_scheduled_date( $batch, $requested_date ) ) {
			$wpdb->query( 'ROLLBACK' );
			self::redirect_request_notice( 'invalid_date', $batch ? (string) $batch->delivery_mode : 'classroom' );
		}
		if ( '' !== (string) $locked_student->batch_code ) {
			$wpdb->query( 'ROLLBACK' );
			self::redirect_request_notice( 'already_enrolled', (string) $batch->delivery_mode );
		}
		$existing = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT id, status FROM {$request_table} WHERE student_id = %d AND batch_id = %d FOR UPDATE",
				(int) $student->id,
				$batch_id
			)
		);
		if ( $existing && ! in_array( $existing->status, array( 'rejected', 'cancelled' ), true ) ) {
			$wpdb->query( 'ROLLBACK' );
			self::redirect_request_notice( 'already_requested', (string) $batch->delivery_mode );
		}
		if ( self::batch_occupancy( $batch_id, (string) $batch->name ) >= (int) $batch->capacity ) {
			$wpdb->query( 'ROLLBACK' );
			self::redirect_request_notice( 'batch_full', (string) $batch->delivery_mode );
		}
		if ( $existing ) {
			$saved = $wpdb->update(
				$request_table,
				array(
					'requested_start_date' => $requested_date,
					'status' => 'pending',
					'reviewed_by' => null,
					'reviewed_at' => null,
					'updated_at' => $now,
				),
				array( 'id' => (int) $existing->id )
			);
		} else {
			$saved = $wpdb->insert(
				$request_table,
				array(
					'student_id' => (int) $student->id,
					'batch_id' => $batch_id,
					'requested_start_date' => $requested_date,
					'status' => 'pending',
					'created_at' => $now,
					'updated_at' => $now,
				)
			);
		}
		if ( false === $saved ) {
			$db_error = $wpdb->last_error;
			$wpdb->query( 'ROLLBACK' );
			error_log( 'ADVIT class enrollment request failed: ' . $db_error );
			wp_die( esc_html__( 'We could not save your class request. Please try again or contact ADVIT.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		if ( false === $wpdb->query( 'COMMIT' ) ) {
			$wpdb->query( 'ROLLBACK' );
			wp_die( esc_html__( 'Your class request could not be completed. Please try again.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}

		$request_id = $existing ? (int) $existing->id : (int) $wpdb->insert_id;
		advit_audit( 'class_enrollment_requested', 'courses', $request_id, array( 'batch_id' => $batch_id, 'student_id' => (int) $student->id, 'requested_start_date' => $requested_date ) );
		$admin_email = Advit_Account_Management::admin_notification_email();
		$subject = sprintf( __( 'New ADVIT class request: %s', 'advit-ems' ), (string) $batch->name );
		$message = sprintf(
			"Student: %s\nEmail: %s\nBatch: %s\nMode: %s\nSchedule: %s, %s–%s\nRequested start date: %s\n\nReview this request in the ADVIT Reception or Admin dashboard.",
			(string) $student->full_name,
			(string) $student->email,
			(string) $batch->name,
			(string) $batch->delivery_mode,
			(string) $batch->class_days,
			substr( (string) $batch->start_time, 0, 5 ),
			substr( (string) $batch->end_time, 0, 5 ),
			$requested_date
		);
		$admin_sent = wp_mail( $admin_email, $subject, $message );
		$student_sent = wp_mail( $user->user_email, __( 'Your ADVIT class request was received', 'advit-ems' ), sprintf( "Hello %s,\n\nYour request to join %s from %s has been received and is awaiting staff approval.\nSchedule: %s, %s–%s.", (string) $student->full_name, (string) $batch->name, $requested_date, (string) $batch->class_days, substr( (string) $batch->start_time, 0, 5 ), substr( (string) $batch->end_time, 0, 5 ) ) );
		if ( ! $admin_sent || ! $student_sent ) {
			error_log( 'ADVIT class request email notification failed for request #' . $request_id );
		}
		self::redirect_request_notice( $admin_sent && $student_sent ? 'submitted' : 'email_failed', (string) $batch->delivery_mode );
	}

	public static function handle_review(): void {
		if ( ! self::can_review() ) {
			wp_die( esc_html__( 'You are not allowed to review class requests.', 'advit-ems' ), '', array( 'response' => 403 ) );
		}
		$request_id = absint( $_POST['request_id'] ?? 0 );
		check_admin_referer( 'advit_review_class_request_' . $request_id );
		$decision = sanitize_key( wp_unslash( $_POST['decision'] ?? '' ) );
		if ( ! in_array( $decision, array( 'approved', 'rejected' ), true ) ) {
			wp_die( esc_html__( 'Select a valid class request decision.', 'advit-ems' ), '', array( 'response' => 400 ) );
		}
		global $wpdb;
		$table = $wpdb->prefix . 'advit_class_enrollment_requests';
		$request = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT r.*, s.full_name, s.email, s.user_id, s.batch_code, s.status AS student_status, s.archived, s.remarks,
					b.name AS batch_name, b.delivery_mode, b.join_url, b.location, b.class_days, b.start_time, b.end_time,
					b.status AS batch_status, b.is_demo, b.capacity
				FROM {$table} r
				INNER JOIN {$wpdb->prefix}advit_students s ON s.id = r.student_id
				INNER JOIN {$wpdb->prefix}advit_batches b ON b.id = r.batch_id
				WHERE r.id = %d LIMIT 1",
				$request_id
			)
		);
		if ( ! $request || 'pending' !== $request->status ) {
			wp_die( esc_html__( 'This class request is no longer pending.', 'advit-ems' ), '', array( 'response' => 409 ) );
		}
		$now = current_time( 'mysql' );
		if ( 'approved' === $decision ) {
			if ( false === $wpdb->query( 'START TRANSACTION' ) ) {
				wp_die( esc_html__( 'Unable to start the class approval. Please try again.', 'advit-ems' ), '', array( 'response' => 500 ) );
			}
			$student = $wpdb->get_row(
				$wpdb->prepare(
					"SELECT id, batch_code, status, archived, remarks FROM {$wpdb->prefix}advit_students WHERE id = %d FOR UPDATE",
					(int) $request->student_id
				)
			);
			$batch = $wpdb->get_row(
				$wpdb->prepare(
					"SELECT id, name, status, is_demo, capacity FROM {$wpdb->prefix}advit_batches WHERE id = %d FOR UPDATE",
					(int) $request->batch_id
				)
			);
			$locked_request = $wpdb->get_row(
				$wpdb->prepare( "SELECT id, status FROM {$table} WHERE id = %d FOR UPDATE", $request_id )
			);
			if ( ! $batch || 'active' !== $batch->status || (int) $batch->is_demo !== 0 ) {
				$wpdb->query( 'ROLLBACK' );
				self::redirect_review_notice( 'batch_unavailable' );
			}
			if ( ! $locked_request || 'pending' !== $locked_request->status ) {
				$wpdb->query( 'ROLLBACK' );
				wp_die( esc_html__( 'This class request was already reviewed.', 'advit-ems' ), '', array( 'response' => 409 ) );
			}
			if ( ! $student || 'active' !== $student->status || (int) $student->archived !== 0 || ( is_string( $student->remarks ) && false !== stripos( $student->remarks, 'DEMO DATA' ) ) ) {
				$wpdb->query( 'ROLLBACK' );
				self::redirect_review_notice( 'student_unavailable' );
			}
			$current_batch = (string) $student->batch_code;
			if ( ! self::student_can_join_batch( $current_batch, (string) $batch->name ) ) {
				$wpdb->query( 'ROLLBACK' );
				self::redirect_review_notice( 'student_batch_conflict' );
			}
			if ( self::batch_occupancy( (int) $batch->id, (string) $batch->name ) > (int) $batch->capacity ) {
				$wpdb->query( 'ROLLBACK' );
				self::redirect_review_notice( 'batch_full' );
			}
			if ( '' === $current_batch ) {
				$assigned = $wpdb->query(
					$wpdb->prepare(
						"UPDATE {$wpdb->prefix}advit_students SET batch_code = %s, updated_at = %s
						WHERE id = %d AND COALESCE(batch_code, '') = %s",
						(string) $batch->name,
						$now,
						(int) $student->id,
						$current_batch
					)
				);
				if ( false === $assigned || 1 !== $assigned ) {
					$wpdb->query( 'ROLLBACK' );
					wp_die( esc_html__( 'The student could not be assigned to this batch. Please try again.', 'advit-ems' ), '', array( 'response' => 500 ) );
				}
			}
			$updated = $wpdb->update(
				$table,
				array(
					'status' => $decision,
					'reviewed_by' => get_current_user_id(),
					'reviewed_at' => $now,
					'updated_at' => $now,
				),
				array( 'id' => $request_id, 'status' => 'pending' )
			);
			if ( false === $updated || 1 !== $updated ) {
				$wpdb->query( 'ROLLBACK' );
				wp_die( esc_html__( 'Unable to approve the request and assign the student. Please try again.', 'advit-ems' ), '', array( 'response' => 500 ) );
			}
			if ( false === $wpdb->query( 'COMMIT' ) ) {
				$wpdb->query( 'ROLLBACK' );
				wp_die( esc_html__( 'The class approval could not be completed. Please try again.', 'advit-ems' ), '', array( 'response' => 500 ) );
			}
			if ( '' === $current_batch ) {
				advit_audit( 'student_batch_assigned', 'students', (int) $student->id, array( 'batch_code' => (string) $batch->name, 'source' => 'class_request_approval' ) );
			}
		} else {
			$updated = $wpdb->update(
				$table,
				array(
					'status' => $decision,
					'reviewed_by' => get_current_user_id(),
					'reviewed_at' => $now,
					'updated_at' => $now,
				),
				array( 'id' => $request_id, 'status' => 'pending' )
			);
			if ( false === $updated ) {
				wp_die( esc_html__( 'Unable to update the class request. Please try again.', 'advit-ems' ), '', array( 'response' => 500 ) );
			}
			if ( 0 === $updated ) {
				wp_die( esc_html__( 'This class request was already reviewed.', 'advit-ems' ), '', array( 'response' => 409 ) );
			}
		}
		advit_audit( 'class_enrollment_' . $decision, 'courses', $request_id, array( 'student_id' => (int) $request->student_id, 'batch_id' => (int) $request->batch_id ) );

		$student_message = sprintf(
			"Hello %s,\n\nYour request to join %s from %s was %s.\nSchedule: %s, %s–%s.",
			(string) $request->full_name,
			(string) $request->batch_name,
			(string) $request->requested_start_date,
			'approved' === $decision ? 'approved' : 'declined',
			(string) $request->class_days,
			substr( (string) $request->start_time, 0, 5 ),
			substr( (string) $request->end_time, 0, 5 )
		);
		if ( 'approved' === $decision ) {
			$student_message .= "\n\n";
			$student_message .= 'online' === $request->delivery_mode
				? 'Join the online class using this private link: ' . (string) $request->join_url
				: 'Classroom location: ' . (string) $request->location;
		}
		$email_sent = wp_mail( (string) $request->email, __( 'Update on your ADVIT class request', 'advit-ems' ), $student_message );
		if ( ! $email_sent ) {
			error_log( 'ADVIT class request decision email failed for request #' . $request_id );
		}
		self::redirect_review_notice( $email_sent ? 'reviewed' : 'review_email_failed' );
	}

	private static function redirect_review_notice( string $notice ): void {
		$return_to = isset( $_POST['return_to'] ) && is_string( $_POST['return_to'] ) ? wp_unslash( $_POST['return_to'] ) : '';
		$dashboard = get_page_by_path( 'role-dashboard' );
		$fallback = $dashboard ? get_permalink( $dashboard ) : home_url( '/' );
		$return_url = wp_validate_redirect( $return_to, $fallback );
		wp_safe_redirect( add_query_arg( 'class_request', $notice, $return_url ) );
		exit;
	}

	private static function render_request_notice(): void {
		$notice = isset( $_GET['class_request'] ) && is_string( $_GET['class_request'] ) ? sanitize_key( wp_unslash( $_GET['class_request'] ) ) : '';
		$messages = array(
			'submitted' => __( 'Your request was sent. ADVIT staff will review it and email you with an update.', 'advit-ems' ),
			'email_failed' => __( 'Your request was saved, but an email notification could not be sent. Please contact ADVIT reception if you do not hear back.', 'advit-ems' ),
			'already_requested' => __( 'You already have a pending or approved request for this batch.', 'advit-ems' ),
			'already_enrolled' => __( 'You are already assigned to a batch. Contact ADVIT staff if you need to change groups.', 'advit-ems' ),
			'batch_full' => __( 'This batch has reached its current capacity.', 'advit-ems' ),
			'invalid_date' => __( 'Choose one of the highlighted future class dates.', 'advit-ems' ),
			'reviewed' => __( 'The class request has been reviewed.', 'advit-ems' ),
		);
		if ( isset( $messages[ $notice ] ) ) {
			echo '<div class="advit-class-notice" role="status">' . esc_html( $messages[ $notice ] ) . '</div>';
		}
	}

	private static function student_record( int $user_id ): ?object {
		$user = get_user_by( 'id', $user_id );
		if ( ! $user || ! in_array( 'advit_student', (array) $user->roles, true ) || 'approved' !== (string) get_user_meta( $user_id, 'advit_portal_status', true ) || in_array( (string) get_user_meta( $user_id, 'advit_account_status', true ), array( 'suspended', 'closed' ), true ) ) {
			return null;
		}
		global $wpdb;
		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT id, full_name, email, batch_code, remarks FROM {$wpdb->prefix}advit_students WHERE user_id = %d AND archived = 0 AND status = 'active' LIMIT 1",
				$user_id
			)
		);
		return $row ?: null;
	}

	private static function valid_scheduled_date( object $batch, string $date_string ): bool {
		$date = DateTimeImmutable::createFromFormat( '!Y-m-d', $date_string, wp_timezone() );
		$start = DateTimeImmutable::createFromFormat( '!Y-m-d', (string) $batch->start_date, wp_timezone() );
		$end = DateTimeImmutable::createFromFormat( '!Y-m-d', (string) $batch->end_date, wp_timezone() );
		$schedule = Advit_Bookings::get_service_settings( 'online_class' );
		$today = new DateTimeImmutable( current_time( 'Y-m-d' ), wp_timezone() );
		$last_booking_day = $today->modify( '+' . (int) $schedule['horizon_days'] . ' days' );
		if ( empty( $schedule['enabled'] ) || ! $date || $date->format( 'Y-m-d' ) !== $date_string || ! $start || ! $end || $date < $start || $date > $end || $date < $today || $date > $last_booking_day ) {
			return false;
		}
		$days = array_map( static fn( string $day ): string => substr( strtolower( trim( $day ) ), 0, 3 ), explode( ',', (string) $batch->class_days ) );
		return in_array( 'dai', $days, true ) || in_array( strtolower( $date->format( 'D' ) ), $days, true );
	}

	private static function can_review(): bool {
		$user = wp_get_current_user();
		return current_user_can( 'manage_options' ) || ! empty( array_intersect( array( 'advit_super_admin', 'advit_admin', 'advit_receptionist' ), (array) $user->roles ) );
	}

	private static function redirect_request_notice( string $notice, string $mode ): void {
		$return_to = isset( $_POST['return_to'] ) && is_string( $_POST['return_to'] ) ? wp_unslash( $_POST['return_to'] ) : '';
		$slug = 'online' === $mode ? 'online-batches' : 'classroom-batches';
		$page = get_page_by_path( $slug );
		$fallback = $page ? get_permalink( $page ) : home_url( '/' . $slug . '/' );
		$return_url = wp_validate_redirect( $return_to, $fallback );
		wp_safe_redirect( add_query_arg( 'class_request', $notice, $return_url ) );
		exit;
	}

	private static function course_label( string $course ): string {
		$labels = class_exists( 'Advit_Students' )
			? Advit_Students::get_course_labels()
			: array(
				'ielts_academic' => __( 'IELTS Academic', 'advit-ems' ),
				'ielts_general'  => __( 'IELTS General', 'advit-ems' ),
				'pte_academic'   => __( 'PTE Academic', 'advit-ems' ),
				'pte_core'       => __( 'PTE Core', 'advit-ems' ),
				'pte'            => __( 'PTE Academic', 'advit-ems' ),
				'ielts'          => __( 'IELTS', 'advit-ems' ),
				'duolingo'       => __( 'Duolingo English Test', 'advit-ems' ),
				'other'          => __( 'Other coaching', 'advit-ems' ),
			);
		return $labels[ $course ] ?? __( 'Course', 'advit-ems' );
	}

	private static function format_time( string $time ): string {
		if ( '' === $time ) {
			return __( 'To be confirmed', 'advit-ems' );
		}
		$parsed = DateTimeImmutable::createFromFormat( '!H:i:s', $time, wp_timezone() );
		return $parsed ? $parsed->format( 'g:i A' ) : $time;
	}

	private static function format_date( string $date ): string {
		$parsed = DateTimeImmutable::createFromFormat( '!Y-m-d', $date, wp_timezone() );
		return $parsed ? wp_date( 'M j, Y', $parsed->getTimestamp() ) : $date;
	}
}
