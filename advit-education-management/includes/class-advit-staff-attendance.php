<?php
/**
 * Reception-managed staff attendance with Super Admin read access.
 *
 * @package Advit_EMS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Advit_Staff_Attendance {

	private const STAFF_ROLES = array( 'advit_staff_admin', 'advit_teacher', 'advit_admin', 'advit_finance_admin', 'advit_receptionist' );
	private const STATUSES = array( 'present', 'absent', 'late', 'leave' );

	public static function init(): void {
		add_action( 'admin_post_advit_staff_attendance_save', array( __CLASS__, 'handle_save' ) );
		add_action( 'admin_post_advit_staff_attendance_export_month', array( __CLASS__, 'handle_export_month' ) );
	}

	/**
	 * Render the Reception attendance form and administrator report.
	 *
	 * @return void
	 */
	public static function render_panel(): void {
		if ( ! self::can_view() ) {
			return;
		}

		global $wpdb;
		$today = current_time( 'Y-m-d' );
		$date_from = self::query_date( 'advit_attendance_from' ) ?: $today;
		$date_to = self::query_date( 'advit_attendance_to' ) ?: $today;
		$staff = self::get_staff();
		$records = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT a.*, u.display_name FROM {$wpdb->prefix}advit_staff_attendance a INNER JOIN {$wpdb->users} u ON u.ID = a.staff_user_id WHERE a.attendance_date BETWEEN %s AND %s ORDER BY a.attendance_date DESC, u.display_name ASC LIMIT 300",
				$date_from,
				$date_to
			)
		);
		if ( ! is_array( $records ) ) {
			wp_die( esc_html__( 'Staff attendance could not be loaded. Please refresh or contact the site administrator.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		$notice = isset( $_GET['advit_attendance_notice'] ) && is_string( $_GET['advit_attendance_notice'] ) ? sanitize_key( wp_unslash( $_GET['advit_attendance_notice'] ) ) : '';
		$form_date = 'saved' === $notice ? $date_from : $today;
		$status_labels = array(
			'present' => __( 'Present', 'advit-ems' ),
			'absent' => __( 'Absent', 'advit-ems' ),
			'late' => __( 'Late', 'advit-ems' ),
			'leave' => __( 'Leave', 'advit-ems' ),
		);
		$attendance_by_date = array();
		foreach ( $records as $record ) {
			$status = (string) $record->status;
			$attendance_by_date[ (string) $record->attendance_date ][] = array(
				'name' => (string) $record->display_name,
				'status' => $status,
			);
		}
		$report_month = isset( $_GET['advit_attendance_month'] ) && is_string( $_GET['advit_attendance_month'] )
			? sanitize_text_field( wp_unslash( $_GET['advit_attendance_month'] ) )
			: substr( $today, 0, 7 );
		if ( ! self::get_month_range( $report_month ) ) {
			$report_month = substr( $today, 0, 7 );
		}
		?>
		<section class="advit-portal-card advit-management-panel" id="advit-dashboard-attendance">
			<div class="advit-management-heading"><div><span class="advit-management-eyebrow"><?php esc_html_e( 'STAFF OPERATIONS', 'advit-ems' ); ?></span><h2><?php esc_html_e( 'Staff attendance', 'advit-ems' ); ?></h2></div><span class="advit-management-pill"><?php echo esc_html( sprintf( _n( '%d record', '%d records', count( $records ), 'advit-ems' ), count( $records ) ) ); ?></span></div>
			<p><?php esc_html_e( 'Reception can record each staff member once per date. Only Super Admin or a WordPress administrator can change a saved record. Super Admin can review attendance details by date.', 'advit-ems' ); ?></p>
			<?php if ( 'saved' === $notice ) : ?><div class="advit-management-notice is-success" role="status"><?php printf( esc_html__( 'Saved — attendance recorded for %s. The staff list for that date is shown below.', 'advit-ems' ), esc_html( wp_date( get_option( 'date_format' ), strtotime( $date_from ), wp_timezone() ) ) ); ?></div><?php endif; ?>

			<?php if ( self::can_edit() ) : ?>
				<details class="advit-management-form" open>
					<summary><?php echo self::can_override() ? esc_html__( 'Record or update attendance', 'advit-ems' ) : esc_html__( 'Record attendance once', 'advit-ems' ); ?></summary>
					<form class="advit-portal-form advit-management-grid" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<?php wp_nonce_field( 'advit_staff_attendance_save' ); ?><input type="hidden" name="action" value="advit_staff_attendance_save">
						<label><?php esc_html_e( 'Staff member', 'advit-ems' ); ?><select name="staff_user_id" required><option value=""><?php esc_html_e( 'Select staff', 'advit-ems' ); ?></option><?php foreach ( $staff as $employee ) : ?><option value="<?php echo esc_attr( (string) $employee->ID ); ?>"><?php echo esc_html( $employee->display_name ); ?></option><?php endforeach; ?></select></label>
						<label><?php esc_html_e( 'Attendance date', 'advit-ems' ); ?><input type="date" name="attendance_date" value="<?php echo esc_attr( $form_date ); ?>" required></label>
						<label><?php esc_html_e( 'Status', 'advit-ems' ); ?><select name="status" required><?php foreach ( $status_labels as $status => $label ) : ?><option value="<?php echo esc_attr( $status ); ?>"><?php echo esc_html( $label ); ?></option><?php endforeach; ?></select></label>
						<label><?php esc_html_e( 'Check-in (optional)', 'advit-ems' ); ?><input type="time" name="check_in"></label>
						<label><?php esc_html_e( 'Check-out (optional)', 'advit-ems' ); ?><input type="time" name="check_out"></label>
						<label class="advit-management-wide"><?php esc_html_e( 'Note (optional)', 'advit-ems' ); ?><textarea name="note" rows="2" maxlength="1000"></textarea></label>
						<div class="advit-management-actions advit-management-wide"><button class="advit-portal-button" type="submit"><?php esc_html_e( 'Save attendance', 'advit-ems' ); ?></button></div>
					</form>
				</details>
			<?php endif; ?>

			<form class="advit-portal-form advit-management-filter" method="get">
				<label><?php esc_html_e( 'From', 'advit-ems' ); ?><input type="date" name="advit_attendance_from" value="<?php echo esc_attr( $date_from ); ?>"></label>
				<label><?php esc_html_e( 'To', 'advit-ems' ); ?><input type="date" name="advit_attendance_to" value="<?php echo esc_attr( $date_to ); ?>"></label>
				<button class="advit-portal-button" type="submit"><?php esc_html_e( 'Filter dates', 'advit-ems' ); ?></button>
			</form>
			<form class="advit-portal-form advit-management-filter" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php wp_nonce_field( 'advit_staff_attendance_export_month' ); ?>
				<input type="hidden" name="action" value="advit_staff_attendance_export_month">
				<label><?php esc_html_e( 'Monthly staff attendance report', 'advit-ems' ); ?><input type="month" name="attendance_month" value="<?php echo esc_attr( $report_month ); ?>" required></label>
				<button class="advit-portal-button" type="submit"><?php esc_html_e( 'Download monthly CSV', 'advit-ems' ); ?></button>
			</form>
			<div class="advit-attendance-summary" aria-live="polite">
				<h3><?php esc_html_e( 'All staff attendance by date', 'advit-ems' ); ?></h3>
				<?php if ( empty( $attendance_by_date ) ) : ?>
					<p><?php esc_html_e( 'No staff attendance has been recorded in this date range yet.', 'advit-ems' ); ?></p>
				<?php else : ?>
					<?php foreach ( $attendance_by_date as $attendance_date => $attendees ) : ?>
						<div class="advit-attendance-summary-day">
							<strong><?php echo esc_html( wp_date( get_option( 'date_format' ), strtotime( $attendance_date ), wp_timezone() ) ); ?></strong>
							<ul>
								<?php foreach ( $attendees as $attendee ) : ?>
									<li><span><?php echo esc_html( $attendee['name'] ); ?></span><span class="advit-management-badge is-<?php echo esc_attr( $attendee['status'] ); ?>"><?php echo esc_html( $status_labels[ $attendee['status'] ] ?? $status_labels['absent'] ); ?></span></li>
								<?php endforeach; ?>
							</ul>
						</div>
					<?php endforeach; ?>
				<?php endif; ?>
			</div>
			<div class="advit-portal-table-wrap advit-management-table-wrap">
				<table class="advit-portal-table advit-management-table">
					<thead><tr><th><?php esc_html_e( 'Date', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Staff member', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Status', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Check-in', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Check-out', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Note', 'advit-ems' ); ?></th></tr></thead>
					<tbody>
						<?php if ( empty( $records ) ) : ?><tr><td colspan="6"><?php esc_html_e( 'No attendance records in this date range.', 'advit-ems' ); ?></td></tr><?php else : ?>
							<?php foreach ( $records as $record ) : ?>
								<tr><td><?php echo esc_html( wp_date( get_option( 'date_format' ), strtotime( $record->attendance_date ) ) ); ?></td><td><strong><?php echo esc_html( $record->display_name ); ?></strong></td><td><span class="advit-management-badge is-<?php echo esc_attr( $record->status ); ?>"><?php echo esc_html( $status_labels[ $record->status ] ?? $status_labels['absent'] ); ?></span></td><td><?php echo esc_html( $record->check_in ? substr( $record->check_in, 0, 5 ) : '—' ); ?></td><td><?php echo esc_html( $record->check_out ? substr( $record->check_out, 0, 5 ) : '—' ); ?></td><td><?php echo esc_html( $record->note ?: '—' ); ?></td></tr>
							<?php endforeach; ?>
						<?php endif; ?>
					</tbody>
				</table>
			</div>
		</section>
		<?php
	}

	/**
	 * Download every staff attendance record for a selected calendar month.
	 *
	 * @return void
	 */
	public static function handle_export_month(): void {
		if ( ! self::can_view() ) {
			wp_die( esc_html__( 'Forbidden', 'advit-ems' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'advit_staff_attendance_export_month' );

		$month = isset( $_POST['attendance_month'] ) && is_string( $_POST['attendance_month'] )
			? sanitize_text_field( wp_unslash( $_POST['attendance_month'] ) )
			: '';
		$date_range = self::get_month_range( $month );
		if ( ! $date_range ) {
			wp_die( esc_html__( 'Select a valid month for the attendance report.', 'advit-ems' ), '', array( 'response' => 400 ) );
		}

		global $wpdb;
		$wpdb->last_error = '';
		$records = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT a.attendance_date, u.display_name, a.status, a.check_in, a.check_out, a.note
				FROM {$wpdb->prefix}advit_staff_attendance a
				INNER JOIN {$wpdb->users} u ON u.ID = a.staff_user_id
				WHERE a.attendance_date BETWEEN %s AND %s
				ORDER BY a.attendance_date ASC, u.display_name ASC",
				$date_range[0],
				$date_range[1]
			)
		);
		if ( ! is_array( $records ) || '' !== (string) $wpdb->last_error ) {
			error_log( 'ADVIT monthly staff attendance export query failed: ' . $wpdb->last_error );
			wp_die( esc_html__( 'The monthly attendance report could not be generated. Please try again.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}

		$output = fopen( 'php://output', 'w' );
		if ( false === $output ) {
			error_log( 'ADVIT monthly staff attendance export could not open the output stream.' );
			wp_die( esc_html__( 'The monthly attendance report could not be downloaded. Please try again.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}

		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="advit-staff-attendance-' . $month . '.csv"' );
		header( 'X-Content-Type-Options: nosniff' );
		echo "\xEF\xBB\xBF";
		fputcsv( $output, array( 'Date', 'Staff member', 'Status', 'Check-in', 'Check-out', 'Note' ) );
		foreach ( $records as $record ) {
			fputcsv(
				$output,
				array(
					self::csv_safe_value( (string) $record->attendance_date ),
					self::csv_safe_value( (string) $record->display_name ),
					self::csv_safe_value( (string) $record->status ),
					self::csv_safe_value( (string) ( $record->check_in ?? '' ) ),
					self::csv_safe_value( (string) ( $record->check_out ?? '' ) ),
					self::csv_safe_value( (string) ( $record->note ?? '' ) ),
				)
			);
		}

		fclose( $output );
		exit;
	}

	/**
	 * Return the inclusive date range for a valid month.
	 *
	 * @param string $month Month in YYYY-MM format.
	 * @return array{0:string,1:string}|null
	 */
	private static function get_month_range( string $month ): ?array {
		if ( ! preg_match( '/^\d{4}-(0[1-9]|1[0-2])$/', $month ) ) {
			return null;
		}

		$first_day = DateTimeImmutable::createFromFormat( '!Y-m-d', $month . '-01', wp_timezone() );
		if ( ! $first_day instanceof DateTimeImmutable || $first_day->format( 'Y-m' ) !== $month ) {
			return null;
		}

		return array( $first_day->format( 'Y-m-d' ), $first_day->modify( 'last day of this month' )->format( 'Y-m-d' ) );
	}

	/**
	 * Neutralize spreadsheet formulas in text fields exported to CSV.
	 *
	 * @param string $value Cell value.
	 * @return string
	 */
	private static function csv_safe_value( string $value ): string {
		return preg_match( '/^[\s\x00-\x1F]*[=+\-@]/', $value ) ? "'" . $value : $value;
	}

	public static function handle_save(): void {
		if ( ! self::can_edit() ) {
			wp_die( esc_html__( 'Forbidden', 'advit-ems' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'advit_staff_attendance_save' );
		global $wpdb;
		$staff_user_id = isset( $_POST['staff_user_id'] ) ? absint( $_POST['staff_user_id'] ) : 0;
		$date = isset( $_POST['attendance_date'] ) && is_string( $_POST['attendance_date'] ) ? sanitize_text_field( wp_unslash( $_POST['attendance_date'] ) ) : '';
		$status = isset( $_POST['status'] ) && is_string( $_POST['status'] ) ? sanitize_key( wp_unslash( $_POST['status'] ) ) : '';
		$check_in = isset( $_POST['check_in'] ) && is_string( $_POST['check_in'] ) ? sanitize_text_field( wp_unslash( $_POST['check_in'] ) ) : '';
		$check_out = isset( $_POST['check_out'] ) && is_string( $_POST['check_out'] ) ? sanitize_text_field( wp_unslash( $_POST['check_out'] ) ) : '';
		$note = isset( $_POST['note'] ) && is_string( $_POST['note'] ) ? mb_substr( sanitize_textarea_field( wp_unslash( $_POST['note'] ) ), 0, 1000 ) : '';
		if ( ! self::valid_staff_user( $staff_user_id ) || ! self::valid_date( $date ) || ! in_array( $status, self::STATUSES, true ) || ! self::valid_time( $check_in ) || ! self::valid_time( $check_out ) ) {
			wp_die( esc_html__( 'Check the staff member, date, attendance status and time values, then try again.', 'advit-ems' ), '', array( 'response' => 400 ) );
		}
		$attendance_table = $wpdb->prefix . 'advit_staff_attendance';
		$existing_id = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT id FROM {$attendance_table} WHERE staff_user_id = %d AND attendance_date = %s",
				$staff_user_id,
				$date
			)
		);
		if ( '' !== $wpdb->last_error ) {
			error_log( 'ADVIT staff attendance duplicate check failed: ' . $wpdb->last_error );
			wp_die( esc_html__( 'Attendance could not be checked before saving. Please try again.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		if ( $existing_id && ! self::can_override() ) {
			wp_die( esc_html__( 'Attendance is already saved for this staff member and date. Only Super Admin or a WordPress administrator can change it.', 'advit-ems' ), '', array( 'response' => 403 ) );
		}
		$now = current_time( 'mysql' );
		$sql = "INSERT INTO {$attendance_table} (staff_user_id,attendance_date,status,check_in,check_out,note,marked_by,created_at,updated_at)
			VALUES (%d,%s,%s,NULLIF(%s,''),NULLIF(%s,''),%s,%d,%s,%s)
			" . ( self::can_override() ? 'ON DUPLICATE KEY UPDATE status = VALUES(status), check_in = VALUES(check_in), check_out = VALUES(check_out), note = VALUES(note), marked_by = VALUES(marked_by), updated_at = VALUES(updated_at)' : '' );
		$result = $wpdb->query( $wpdb->prepare( $sql, $staff_user_id, $date, $status, $check_in, $check_out, $note, get_current_user_id(), $now, $now ) );
		if ( false === $result ) {
			error_log( 'ADVIT staff attendance save failed: ' . $wpdb->last_error );
			wp_die( esc_html__( 'Attendance could not be saved. Please try again.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		advit_audit( 'staff_attendance_saved', 'attendance', $staff_user_id, array( 'date' => $date, 'status' => $status ) );
		$referer = wp_get_referer() ?: home_url( '/' );
		$redirect_url = add_query_arg(
			array(
				'advit_attendance_notice' => 'saved',
				'advit_attendance_from' => $date,
				'advit_attendance_to' => $date,
			),
			$referer
		);
		wp_safe_redirect( $redirect_url . '#advit-dashboard-attendance' );
		exit;
	}

	private static function get_staff(): array {
		return get_users(
			array(
				'role__in' => self::STAFF_ROLES,
				'number' => 300,
				'orderby' => 'display_name',
				'order' => 'ASC',
			)
		);
	}

	private static function valid_staff_user( int $user_id ): bool {
		$user = $user_id > 0 ? get_userdata( $user_id ) : false;
		return $user instanceof WP_User && ! empty( array_intersect( self::STAFF_ROLES, (array) $user->roles ) );
	}

	private static function valid_time( string $time ): bool {
		return '' === $time || (bool) preg_match( '/^(?:[01]\d|2[0-3]):[0-5]\d$/', $time );
	}

	private static function valid_date( string $date ): bool {
		$parsed = DateTimeImmutable::createFromFormat( '!Y-m-d', $date, wp_timezone() );
		return $parsed instanceof DateTimeImmutable && $parsed->format( 'Y-m-d' ) === $date;
	}

	private static function query_date( string $key ): string {
		$date = isset( $_GET[ $key ] ) && is_string( $_GET[ $key ] ) ? sanitize_text_field( wp_unslash( $_GET[ $key ] ) ) : '';
		return self::valid_date( $date ) ? $date : '';
	}

	private static function can_edit(): bool {
		return is_user_logged_in() && (
			in_array( 'advit_receptionist', (array) wp_get_current_user()->roles, true )
			|| self::can_override()
		);
	}

	private static function can_override(): bool {
		return is_user_logged_in()
			&& ! empty( array_intersect( array( 'advit_super_admin', 'administrator' ), (array) wp_get_current_user()->roles ) );
	}

	private static function can_view(): bool {
		return self::can_edit();
	}
}
