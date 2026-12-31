<?php
/**
 * Shared student and staff leave requests.
 *
 * @package Advit_EMS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Advit_Leave_Requests {

	public static function init(): void {
		add_action( 'admin_post_advit_leave_request_submit', array( __CLASS__, 'handle_submit' ) );
		add_action( 'admin_post_advit_leave_request_review', array( __CLASS__, 'handle_review' ) );
	}

	private static function is_student( WP_User $user ): bool {
		return in_array( 'advit_student', (array) $user->roles, true );
	}

	public static function render_panel(): void {
		if ( ! is_user_logged_in() ) {
			return;
		}

		$user = wp_get_current_user();
		$can_review = self::can_review( $user );
		$can_request = self::can_request( $user );
		if ( ! $can_request && ! $can_review ) {
			return;
		}
		global $wpdb;
		$table = $wpdb->prefix . 'advit_leave_requests';
		$status_notice = isset( $_GET['leave_notice'] ) ? sanitize_key( wp_unslash( $_GET['leave_notice'] ) ) : '';
		$today = current_time( 'Y-m-d' );
		$active_leave_count = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(DISTINCT user_id) FROM {$table} WHERE status = 'approved' AND start_date <= %s AND end_date >= %s",
				$today,
				$today
			)
		);

		if ( $can_review ) {
			$requests = $wpdb->get_results(
				"SELECT l.*, u.display_name
				 FROM {$table} l
				 INNER JOIN {$wpdb->users} u ON u.ID = l.user_id
				 ORDER BY l.start_date DESC, l.created_at DESC
				 LIMIT 300"
			);
		} else {
			$requests = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT l.*, u.display_name
					 FROM {$table} l
					 INNER JOIN {$wpdb->users} u ON u.ID = l.user_id
					 WHERE l.user_id = %d
					 ORDER BY l.start_date DESC, l.created_at DESC
					 LIMIT 100",
					$user->ID
				)
			);
		}
		?>
		<section class="advit-portal-card advit-management-panel" id="advit-dashboard-leaves">
			<div class="advit-management-heading">
				<div>
					<span class="advit-management-eyebrow"><?php esc_html_e( 'LEAVE MANAGEMENT', 'advit-ems' ); ?></span>
					<h2><?php esc_html_e( 'Leave calendar', 'advit-ems' ); ?></h2>
				</div>
			</div>
			<p><?php esc_html_e( 'Request leave with a start date and end date. Approved leave is visible to administrators in this shared leave calendar.', 'advit-ems' ); ?></p>
			<p><strong><?php echo esc_html( sprintf( __( '%d people are on leave today.', 'advit-ems' ), $active_leave_count ) ); ?></strong></p>
			<?php if ( '' !== $status_notice ) : ?>
				<div class="advit-management-notice is-success" role="status">
					<?php echo esc_html( 'saved' === $status_notice ? __( 'Leave request saved.', 'advit-ems' ) : __( 'Leave request updated.', 'advit-ems' ) ); ?>
				</div>
			<?php endif; ?>

			<?php 			if ( $can_request ) : ?>
				<details class="advit-management-form" open>
					<summary><?php esc_html_e( 'Request leave', 'advit-ems' ); ?></summary>
					<form class="advit-portal-form advit-management-grid" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<?php wp_nonce_field( 'advit_leave_request_submit' ); ?>
						<input type="hidden" name="action" value="advit_leave_request_submit">
						<label><?php esc_html_e( 'Start date', 'advit-ems' ); ?><input type="date" name="start_date" min="<?php echo esc_attr( current_time( 'Y-m-d' ) ); ?>" required></label>
						<label><?php esc_html_e( 'End date', 'advit-ems' ); ?><input type="date" name="end_date" min="<?php echo esc_attr( current_time( 'Y-m-d' ) ); ?>" required></label>
						<label><?php esc_html_e( 'Leave type', 'advit-ems' ); ?><select name="leave_type" required><?php foreach ( array( 'sick' => __( 'Sick', 'advit-ems' ), 'personal' => __( 'Personal', 'advit-ems' ), 'emergency' => __( 'Emergency', 'advit-ems' ), 'other' => __( 'Other', 'advit-ems' ) ) as $key => $label ) : ?><option value="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></option><?php endforeach; ?></select></label>
						<label class="advit-management-wide"><?php esc_html_e( 'Reason', 'advit-ems' ); ?><textarea name="reason" rows="3" maxlength="1000" required></textarea></label>
						<div class="advit-management-actions advit-management-wide"><button class="advit-portal-button" type="submit"><?php esc_html_e( 'Submit leave request', 'advit-ems' ); ?></button></div>
					</form>
				</details>
			<?php endif; ?>

			<div class="advit-portal-table-wrap advit-management-table-wrap">
				<table class="advit-portal-table advit-management-table">
					<thead><tr><th><?php esc_html_e( 'Name', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Leave', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Dates', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Duration', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Reason', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Status', 'advit-ems' ); ?></th><?php if ( $can_review ) : ?><th><?php esc_html_e( 'Review', 'advit-ems' ); ?></th><?php endif; ?></tr></thead>
					<tbody>
					<?php if ( empty( $requests ) ) : ?>
						<tr><td colspan="<?php echo esc_attr( $can_review ? '7' : '6' ); ?>"><?php esc_html_e( 'No leave requests have been recorded.', 'advit-ems' ); ?></td></tr>
					<?php else : ?>
						<?php foreach ( $requests as $request ) : ?>
							<tr>
								<td><?php echo esc_html( (string) $request->display_name ); ?></td>
								<td><?php echo esc_html( ucfirst( (string) $request->leave_type ) ); ?></td>
								<td><?php echo esc_html( (string) $request->start_date . ' to ' . (string) $request->end_date ); ?></td>
								<td><?php echo esc_html( self::duration( (string) $request->start_date, (string) $request->end_date ) ); ?></td>
								<td><?php echo esc_html( (string) $request->reason ); ?></td>
								<td><span class="advit-management-badge is-<?php echo esc_attr( (string) $request->status ); ?>"><?php echo esc_html( ucfirst( (string) $request->status ) ); ?></span></td>
								<?php if ( $can_review && 'pending' === (string) $request->status ) : ?>
									<td>
										<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline">
											<?php wp_nonce_field( 'advit_leave_request_review_' . (int) $request->id ); ?>
											<input type="hidden" name="action" value="advit_leave_request_review">
											<input type="hidden" name="request_id" value="<?php echo esc_attr( (string) $request->id ); ?>">
											<input type="hidden" name="decision" value="approved">
											<button class="advit-portal-button" type="submit"><?php esc_html_e( 'Approve', 'advit-ems' ); ?></button>
										</form>
										<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline">
											<?php wp_nonce_field( 'advit_leave_request_review_' . (int) $request->id ); ?>
											<input type="hidden" name="action" value="advit_leave_request_review">
											<input type="hidden" name="request_id" value="<?php echo esc_attr( (string) $request->id ); ?>">
											<input type="hidden" name="decision" value="rejected">
											<button class="advit-portal-button" type="submit"><?php esc_html_e( 'Reject', 'advit-ems' ); ?></button>
										</form>
									</td>
								<?php elseif ( $can_review ) : ?>
									<td>&mdash;</td>
								<?php endif; ?>
							</tr>
						<?php endforeach; ?>
					<?php endif; ?>
					</tbody>
				</table>
			</div>
		</section>
		<?php
	}

	public static function handle_submit(): void {
		if ( ! is_user_logged_in() ) {
			wp_die( esc_html__( 'Please sign in.', 'advit-ems' ), '', array( 'response' => 403 ) );
		}
		if ( ! self::can_request( wp_get_current_user() ) ) {
			wp_die( esc_html__( 'This account cannot submit leave requests.', 'advit-ems' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'advit_leave_request_submit' );
		$start = self::date_value( $_POST['start_date'] ?? '' );
		$end = self::date_value( $_POST['end_date'] ?? '' );
		if ( '' === $start || '' === $end || $end < $start ) {
			wp_die( esc_html__( 'Enter a valid start date and end date.', 'advit-ems' ), '', array( 'response' => 400 ) );
		}
		$type = sanitize_key( wp_unslash( $_POST['leave_type'] ?? '' ) );
		if ( ! in_array( $type, array( 'sick', 'personal', 'emergency', 'other' ), true ) ) {
			wp_die( esc_html__( 'Select a valid leave type.', 'advit-ems' ), '', array( 'response' => 400 ) );
		}
		$reason = sanitize_textarea_field( wp_unslash( $_POST['reason'] ?? '' ) );
		if ( '' === $reason ) {
			wp_die( esc_html__( 'Enter a reason for leave.', 'advit-ems' ), '', array( 'response' => 400 ) );
		}
		$user = wp_get_current_user();
		$is_student = self::is_student( $user );
		global $wpdb;
		$inserted = $wpdb->insert(
			$wpdb->prefix . 'advit_leave_requests',
			array(
				'user_id' => $user->ID,
				'leave_type' => $type,
				'start_date' => $start,
				'end_date' => $end,
				'reason' => $reason,
				'status' => $is_student ? 'approved' : 'pending',
				'created_at' => current_time( 'mysql' ),
				'updated_at' => current_time( 'mysql' ),
			),
			array( '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s' )
		);
		if ( false === $inserted ) {
			wp_die( esc_html__( 'Leave request could not be saved.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		if ( $is_student ) {
			self::notify_student_leave( (int) $user->ID, $start, $end, $type, $reason );
		}
		wp_safe_redirect( add_query_arg( 'leave_notice', 'saved', wp_get_referer() ?: home_url( '/' ) ) . '#advit-dashboard-leaves' );
		exit;
	}

	private static function notify_student_leave( int $student_user_id, string $start, string $end, string $type, string $reason ): void {
		global $wpdb;
		$student = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT id, full_name, batch_code FROM {$wpdb->prefix}advit_students WHERE user_id = %d AND archived = 0 LIMIT 1",
				$student_user_id
			)
	 );
		if ( ! $student ) {
			return;
		}
		$batch_code = (string) $student->batch_code;
		$recipients = array();
		if ( '' !== $batch_code ) {
			$batch = $wpdb->get_row( $wpdb->prepare( "SELECT teacher_id FROM {$wpdb->prefix}advit_batches WHERE name = %s LIMIT 1", $batch_code ) );
			if ( $batch && (int) $batch->teacher_id > 0 ) {
				$recipients[] = (int) $batch->teacher_id;
			}
		}
		$recipient_ids = $wpdb->get_col(
			"SELECT u.ID FROM {$wpdb->users} u INNER JOIN {$wpdb->usermeta} m ON m.user_id = u.ID
			 WHERE m.meta_key = '{$wpdb->prefix}capabilities' AND m.meta_value LIKE '%advit_receptionist%'"
		);
		if ( is_array( $recipient_ids ) ) {
			$recipients = array_merge( $recipients, array_map( 'absint', $recipient_ids ) );
		}
		$message = sprintf(
			__( '%1$s submitted an approved leave request (%2$s) from %3$s to %4$s. Reason: %5$s', 'advit-ems' ),
			(string) $student->full_name,
			$type,
			$start,
			$end,
			$reason
		);
		foreach ( array_unique( array_filter( $recipients ) ) as $recipient_id ) {
			$wpdb->insert(
				$wpdb->prefix . 'advit_notifications',
				array(
					'user_id' => $recipient_id,
					'title' => __( 'Student leave notice', 'advit-ems' ),
					'message' => wp_html_excerpt( $message, 500, '' ),
					'link' => 'role-dashboard/#advit-dashboard-leaves',
					'type' => 'leave',
					'is_read' => 0,
					'created_at' => current_time( 'mysql' ),
				),
				array( '%d', '%s', '%s', '%s', '%s', '%d', '%s' )
			);
		}
	}

	public static function handle_review(): void {
		$user = wp_get_current_user();
		if ( ! self::can_review( $user ) ) {
			wp_die( esc_html__( 'Forbidden', 'advit-ems' ), '', array( 'response' => 403 ) );
		}
		$request_id = absint( $_POST['request_id'] ?? 0 );
		check_admin_referer( 'advit_leave_request_review_' . $request_id );
		$decision = sanitize_key( wp_unslash( $_POST['decision'] ?? '' ) );
		if ( ! in_array( $decision, array( 'approved', 'rejected' ), true ) ) {
			wp_die( esc_html__( 'Invalid leave decision.', 'advit-ems' ), '', array( 'response' => 400 ) );
		}
		global $wpdb;
		$updated = $wpdb->update(
			$wpdb->prefix . 'advit_leave_requests',
			array( 'status' => $decision, 'reviewed_by' => $user->ID, 'reviewed_at' => current_time( 'mysql' ), 'updated_at' => current_time( 'mysql' ) ),
			array( 'id' => $request_id, 'status' => 'pending' ),
			array( '%s', '%d', '%s', '%s' ),
			array( '%d', '%s' )
		);
		if ( false === $updated || 0 === $updated ) {
			wp_die( esc_html__( 'Leave request could not be updated.', 'advit-ems' ), '', array( 'response' => 409 ) );
		}
		wp_safe_redirect( add_query_arg( 'leave_notice', 'updated', wp_get_referer() ?: home_url( '/' ) ) . '#advit-dashboard-leaves' );
		exit;
	}

	private static function can_review( WP_User $user ): bool {
		return in_array( 'administrator', (array) $user->roles, true )
			|| in_array( 'advit_super_admin', (array) $user->roles, true )
			|| in_array( 'advit_admin', (array) $user->roles, true )
			|| in_array( 'advit_finance_admin', (array) $user->roles, true );
	}

	private static function can_request( WP_User $user ): bool {
		return in_array( 'advit_student', (array) $user->roles, true )
			|| in_array( 'advit_staff_admin', (array) $user->roles, true )
			|| in_array( 'advit_teacher', (array) $user->roles, true )
			|| in_array( 'advit_receptionist', (array) $user->roles, true )
			|| in_array( 'advit_finance_admin', (array) $user->roles, true )
			|| in_array( 'advit_admin', (array) $user->roles, true )
			|| in_array( 'advit_super_admin', (array) $user->roles, true )
			|| in_array( 'administrator', (array) $user->roles, true );
	}

	private static function date_value( mixed $value ): string {
		$date = sanitize_text_field( wp_unslash( (string) $value ) );
		$parsed = DateTimeImmutable::createFromFormat( '!Y-m-d', $date );
		return $parsed && $parsed->format( 'Y-m-d' ) === $date ? $date : '';
	}

	private static function duration( string $start, string $end ): string {
		$from = DateTimeImmutable::createFromFormat( '!Y-m-d', $start );
		$to = DateTimeImmutable::createFromFormat( '!Y-m-d', $end );
		if ( ! $from || ! $to ) {
			return '';
		}
		$days = (int) $from->diff( $to )->days + 1;
		return sprintf( _n( '%d day', '%d days', $days, 'advit-ems' ), $days );
	}
}
