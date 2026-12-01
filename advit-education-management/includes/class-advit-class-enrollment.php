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
		$table = $wpdb->prefix . 'advit_batches';
		$request_table = $wpdb->prefix . 'advit_class_enrollment_requests';
		$batches = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT b.*,
					(SELECT COUNT(*) FROM {$request_table} r WHERE r.batch_id = b.id AND r.status IN ('pending','approved'))
					+ (SELECT COUNT(*) FROM {$wpdb->prefix}advit_students s WHERE s.batch_code = b.name AND s.archived = 0 AND s.status = 'active' AND (s.remarks IS NULL OR s.remarks NOT LIKE %s)) AS request_count
				FROM {$table} b
				WHERE b.status = 'active' AND b.delivery_mode = %s AND b.end_date >= %s
				ORDER BY b.start_date ASC, b.start_time ASC, b.name ASC",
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
					"SELECT status, requested_start_date FROM {$request_table} WHERE student_id = %d AND batch_id = %d LIMIT 1",
					$student_id,
					(int) $batch->id
				)
			);
			$seats_left = max( 0, (int) $batch->capacity - (int) $batch->request_count );
			$can_request = empty( $batch->is_demo ) && ( ! $request || 'rejected' === $request->status ) && $seats_left > 0;
			?>
			<article class="advit-class-batch-card">
				<div class="advit-class-batch-heading">
					<div>
						<span class="advit-class-mode"><?php echo esc_html( 'online' === $mode ? __( 'LIVE ONLINE', 'advit-ems' ) : __( 'IN PERSON', 'advit-ems' ) ); ?></span>
						<?php if ( ! empty( $batch->is_demo ) ) : ?><span class="advit-class-demo-label"><?php esc_html_e( 'DEMO PREVIEW', 'advit-ems' ); ?></span><?php endif; ?>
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
					<?php if ( 'classroom' === $mode ) : ?>
						<div><span><?php esc_html_e( 'Location', 'advit-ems' ); ?></span><strong><?php echo esc_html( (string) $batch->location ); ?></strong></div>
					<?php else : ?>
						<div><span><?php esc_html_e( 'Meeting access', 'advit-ems' ); ?></span><strong><?php esc_html_e( 'Shared only after approval', 'advit-ems' ); ?></strong></div>
					<?php endif; ?>
				</div>
				<?php if ( $request && 'rejected' !== $request->status ) : ?>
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
		?>
		<div class="advit-class-calendar" data-class-calendar>
			<div class="advit-class-calendar-heading">
				<h3><?php esc_html_e( 'Choose a class date', 'advit-ems' ); ?></h3>
				<label for="<?php echo esc_attr( $id ); ?>"><?php esc_html_e( 'Month', 'advit-ems' ); ?>
					<select id="<?php echo esc_attr( $id ); ?>" data-class-calendar-select>
						<?php foreach ( $months as $month ) : ?>
							<option value="<?php echo esc_attr( $month->format( 'Y-m' ) ); ?>" <?php selected( $month->format( 'Y-m' ), $first_month ); ?>><?php echo esc_html( wp_date( 'F Y', $month->getTimestamp() ) ); ?></option>
						<?php endforeach; ?>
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
					<table aria-label="<?php echo esc_attr( wp_date( 'F Y', $month->getTimestamp() ) ); ?>">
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
									<button type="button" class="advit-class-calendar-day is-available" data-class-session-date="<?php echo esc_attr( $date->format( 'Y-m-d' ) ); ?>" data-class-session-label="<?php echo esc_attr( wp_date( 'l, F j, Y', $date->getTimestamp() ) ); ?>"><?php echo esc_html( $date->format( 'j' ) ); ?></button>
								<?php elseif ( $date ) : ?>
									<span class="advit-class-calendar-day<?php echo $is_session ? ' is-available' : ''; ?>"><?php echo esc_html( $date->format( 'j' ) ); ?></span>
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
				"SELECT r.status, r.requested_start_date, b.name, b.delivery_mode, b.class_days, b.start_time, b.end_time, b.location, b.join_url
				FROM {$wpdb->prefix}advit_class_enrollment_requests r
				INNER JOIN {$wpdb->prefix}advit_batches b ON b.id = r.batch_id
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
						<td><?php echo esc_html( ucfirst( (string) $request->status ) ); ?></td>
						<td>
							<?php if ( 'approved' !== $request->status ) : ?>
								<?php esc_html_e( 'Available after staff approval', 'advit-ems' ); ?>
							<?php else : ?>
								<strong><?php echo esc_html( (string) $request->class_days . ' · ' . self::format_time( (string) $request->start_time ) . ' – ' . self::format_time( (string) $request->end_time ) ); ?></strong><br>
								<?php if ( 'online' === $request->delivery_mode && '' !== (string) $request->join_url ) : ?>
									<a href="<?php echo esc_url( (string) $request->join_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Join online class', 'advit-ems' ); ?></a>
								<?php elseif ( 'classroom' === $request->delivery_mode ) : ?>
									<?php echo esc_html( (string) $request->location ); ?>
								<?php else : ?>
									<?php esc_html_e( 'Contact ADVIT reception for access details.', 'advit-ems' ); ?>
								<?php endif; ?>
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
			"SELECT r.id, r.status, r.requested_start_date, r.created_at, s.full_name, s.email, b.name AS batch_name, b.delivery_mode, b.class_days, b.start_time, b.end_time
			FROM {$wpdb->prefix}advit_class_enrollment_requests r
			INNER JOIN {$wpdb->prefix}advit_students s ON s.id = r.student_id
			INNER JOIN {$wpdb->prefix}advit_batches b ON b.id = r.batch_id
			ORDER BY CASE WHEN r.status = 'pending' THEN 0 ELSE 1 END, r.created_at DESC
			LIMIT 100"
		);
		?>
		<div class="advit-portal-card">
			<h2><?php esc_html_e( 'Class enrollment requests', 'advit-ems' ); ?></h2>
			<?php if ( 'reviewed' === $notice ) : ?><p class="advit-class-notice" role="status"><?php esc_html_e( 'The class request was reviewed and the student was notified.', 'advit-ems' ); ?></p><?php elseif ( 'review_email_failed' === $notice ) : ?><p class="advit-class-notice" role="alert"><?php esc_html_e( 'The request decision was saved, but the student notification email could not be sent. Check the site mail configuration and contact the student directly.', 'advit-ems' ); ?></p><?php endif; ?>
			<?php if ( empty( $rows ) ) : ?>
				<p><?php esc_html_e( 'There are no class enrollment requests yet.', 'advit-ems' ); ?></p>
			<?php else : ?>
				<div class="advit-portal-table-wrap"><table class="advit-portal-table">
					<thead><tr><th><?php esc_html_e( 'Student', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Batch', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Requested start', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Schedule', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Mode', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Status / action', 'advit-ems' ); ?></th></tr></thead>
					<tbody>
					<?php foreach ( $rows as $row ) : ?>
						<tr>
							<td><strong><?php echo esc_html( (string) $row->full_name ); ?></strong><br><a href="mailto:<?php echo esc_attr( (string) $row->email ); ?>"><?php echo esc_html( (string) $row->email ); ?></a></td>
							<td><?php echo esc_html( (string) $row->batch_name ); ?></td>
							<td><?php echo esc_html( self::format_date( (string) $row->requested_start_date ) ); ?></td>
							<td><?php echo esc_html( (string) $row->class_days . ' · ' . self::format_time( (string) $row->start_time ) . ' – ' . self::format_time( (string) $row->end_time ) ); ?></td>
							<td><?php echo esc_html( ucfirst( (string) $row->delivery_mode ) ); ?></td>
							<td>
								<strong><?php echo esc_html( ucfirst( (string) $row->status ) ); ?></strong>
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
		if ( ! $student ) {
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
		$request_table = $wpdb->prefix . 'advit_class_enrollment_requests';
		$existing = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT id, status FROM {$request_table} WHERE student_id = %d AND batch_id = %d LIMIT 1",
				(int) $student->id,
				$batch_id
			)
		);
		if ( $existing && 'rejected' !== $existing->status ) {
			self::redirect_request_notice( 'already_requested', (string) $batch->delivery_mode );
		}
		$active_requests = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$request_table} WHERE batch_id = %d AND status IN ('pending','approved')",
				$batch_id
			)
		);
		$active_students = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$wpdb->prefix}advit_students WHERE batch_code = %s AND archived = 0 AND status = 'active' AND (remarks IS NULL OR remarks NOT LIKE %s)",
				(string) $batch->name,
				'%DEMO DATA%'
			)
		);
		$active_requests += $active_students;
		if ( $active_requests >= (int) $batch->capacity ) {
			self::redirect_request_notice( 'batch_full', (string) $batch->delivery_mode );
		}

		$now = current_time( 'mysql' );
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
			error_log( 'ADVIT class enrollment request failed: ' . $wpdb->last_error );
			wp_die( esc_html__( 'We could not save your class request. Please try again or contact ADVIT.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}

		$request_id = $existing ? (int) $existing->id : (int) $wpdb->insert_id;
		advit_audit( 'class_enrollment_requested', 'courses', $request_id, array( 'batch_id' => $batch_id, 'student_id' => (int) $student->id, 'requested_start_date' => $requested_date ) );
		$admin_email = class_exists( 'Advit_Account_Management' ) ? Advit_Account_Management::admin_notification_email() : get_option( 'admin_email' );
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
				"SELECT r.*, s.full_name, s.email, s.user_id, b.name AS batch_name, b.delivery_mode, b.join_url, b.location, b.class_days, b.start_time, b.end_time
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
		$updated = $wpdb->update(
			$table,
			array(
				'status' => $decision,
				'reviewed_by' => get_current_user_id(),
				'reviewed_at' => current_time( 'mysql' ),
				'updated_at' => current_time( 'mysql' ),
			),
			array( 'id' => $request_id, 'status' => 'pending' )
		);
		if ( false === $updated ) {
			wp_die( esc_html__( 'Unable to update the class request. Please try again.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		if ( 0 === $updated ) {
			wp_die( esc_html__( 'This class request was already reviewed.', 'advit-ems' ), '', array( 'response' => 409 ) );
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
		$return_to = isset( $_POST['return_to'] ) && is_string( $_POST['return_to'] ) ? wp_unslash( $_POST['return_to'] ) : '';
		$dashboard = get_page_by_path( 'role-dashboard' );
		$fallback = $dashboard ? get_permalink( $dashboard ) : home_url( '/' );
		$return_url = wp_validate_redirect( $return_to, $fallback );
		wp_safe_redirect( add_query_arg( 'class_request', $email_sent ? 'reviewed' : 'review_email_failed', $return_url ) );
		exit;
	}

	private static function render_request_notice(): void {
		$notice = isset( $_GET['class_request'] ) && is_string( $_GET['class_request'] ) ? sanitize_key( wp_unslash( $_GET['class_request'] ) ) : '';
		$messages = array(
			'submitted' => __( 'Your request was sent. ADVIT staff will review it and email you with an update.', 'advit-ems' ),
			'email_failed' => __( 'Your request was saved, but an email notification could not be sent. Please contact ADVIT reception if you do not hear back.', 'advit-ems' ),
			'already_requested' => __( 'You already have a pending or approved request for this batch.', 'advit-ems' ),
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
				"SELECT id, full_name, email FROM {$wpdb->prefix}advit_students WHERE user_id = %d AND archived = 0 AND status = 'active' LIMIT 1",
				$user_id
			)
		);
		return $row ?: null;
	}

	private static function valid_scheduled_date( object $batch, string $date_string ): bool {
		$date = DateTimeImmutable::createFromFormat( '!Y-m-d', $date_string, wp_timezone() );
		$start = DateTimeImmutable::createFromFormat( '!Y-m-d', (string) $batch->start_date, wp_timezone() );
		$end = DateTimeImmutable::createFromFormat( '!Y-m-d', (string) $batch->end_date, wp_timezone() );
		if ( ! $date || $date->format( 'Y-m-d' ) !== $date_string || ! $start || ! $end || $date < $start || $date > $end || $date->format( 'Y-m-d' ) < current_time( 'Y-m-d' ) ) {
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
		$labels = array(
			'pte' => __( 'PTE Academic', 'advit-ems' ),
			'ielts' => __( 'IELTS', 'advit-ems' ),
			'duolingo' => __( 'Duolingo English Test', 'advit-ems' ),
			'other' => __( 'Other coaching', 'advit-ems' ),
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
