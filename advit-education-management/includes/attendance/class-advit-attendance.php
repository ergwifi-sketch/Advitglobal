<?php
/**
 * Attendance data layer for ADVIT EMS.
 *
 * @package Advit_EMS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles all attendance CRUD and reporting operations.
 */
class Advit_Attendance {

	/**
	 * Valid attendance statuses.
	 *
	 * @var array<string>
	 */
	public const STATUSES = array( 'present', 'absent', 'late', 'excused' );

	/**
	 * Valid course slugs.
	 *
	 * @var array<string>
	 */
	public const COURSES = array( 'ielts', 'pte', 'other' );

	// -------------------------------------------------------------------------
	// Core CRUD
	// -------------------------------------------------------------------------

	/**
	 * Mark attendance for all students in a batch on a given date.
	 *
	 * @param int    $batch_id  Batch ID.
	 * @param string $date      Date string (Y-m-d).
	 * @param array<int,string> $records  Map of student_id => status.
	 * @param string $note      Optional note applied to all records.
	 * @return int Number of rows inserted/updated.
	 */
	public static function mark_attendance( int $batch_id, string $date, array $records, string $note = '' ): int {
		global $wpdb;

		$table     = $wpdb->prefix . 'advit_attendance';
		$marker_id = get_current_user_id();
		$count     = 0;
		$date      = sanitize_text_field( $date );

		foreach ( $records as $student_id => $status ) {
			$student_id = absint( $student_id );
			$status     = in_array( $status, self::STATUSES, true ) ? $status : 'absent';

			// Try UPDATE first, INSERT on miss.
			$existing = $wpdb->get_var(
				$wpdb->prepare(
					"SELECT id FROM {$table} WHERE student_id = %d AND batch_id = %d AND attendance_date = %s",
					$student_id,
					$batch_id,
					$date
				)
			);
			if ( null === $existing && '' !== (string) $wpdb->last_error ) {
				error_log( 'ADVIT attendance lookup failed for student ID ' . $student_id . ': ' . $wpdb->last_error );
				continue;
			}

			if ( $existing ) {
				$saved = $wpdb->update(
					$table,
					array(
						'status'    => $status,
						'marked_by' => $marker_id,
						'note'      => sanitize_textarea_field( $note ),
					),
					array( 'id' => (int) $existing ),
					array( '%s', '%d', '%s' ),
					array( '%d' )
				);
				if ( false === $saved ) {
					error_log( 'ADVIT attendance update failed for record ID ' . (int) $existing . ': ' . $wpdb->last_error );
					continue;
				}
			} else {
				$saved = $wpdb->insert(
					$table,
					array(
						'student_id'      => $student_id,
						'batch_id'        => $batch_id,
						'attendance_date' => $date,
						'status'          => $status,
						'marked_by'       => $marker_id,
						'note'            => sanitize_textarea_field( $note ),
						'created_at'      => current_time( 'mysql' ),
					),
					array( '%d', '%d', '%s', '%s', '%d', '%s', '%s' )
				);
				if ( false === $saved ) {
					error_log( 'ADVIT attendance insert failed for student ID ' . $student_id . ': ' . $wpdb->last_error );
					continue;
				}
			}
			++$count;
		}

		return $count;
	}

	/**
	 * Retrieve attendance records with optional filters.
	 *
	 * Supported args:
	 *   batch_id, student_id, student_search, date_from (Y-m-d), date_to (Y-m-d),
	 *   status, per_page (default 50), page (default 1), orderby, order.
	 *
	 * @param array<string,mixed> $args Query arguments.
	 * @return array<int,object> Attendance row objects.
	 */
	public static function get_attendance( array $args = array() ): array {
		global $wpdb;

		$table = $wpdb->prefix . 'advit_attendance';

		$defaults = array(
			'batch_id'       => 0,
			'student_id'     => 0,
			'student_search' => '',
			'date_from'      => '',
			'date_to'        => '',
			'status'         => '',
			'per_page'       => 50,
			'page'           => 1,
			'orderby'        => 'attendance_date',
			'order'          => 'DESC',
		);

		$args = wp_parse_args( $args, $defaults );
		list( $where, $params ) = self::attendance_where( $args );

		$allowed_orderby = array( 'attendance_date', 'student_id', 'batch_id', 'status', 'created_at' );
		$orderby         = in_array( $args['orderby'], $allowed_orderby, true ) ? $args['orderby'] : 'attendance_date';
		$order           = strtoupper( $args['order'] ) === 'ASC' ? 'ASC' : 'DESC';
		$per_page        = max( 1, (int) $args['per_page'] );
		$offset          = ( max( 1, (int) $args['page'] ) - 1 ) * $per_page;

		$where_sql = implode( ' AND ', $where );

		$sql = "SELECT a.*, s.full_name AS student_name, s.student_code AS student_code, b.name AS batch_name
			FROM {$table} a
			LEFT JOIN {$wpdb->prefix}advit_students s ON s.id = a.student_id
			LEFT JOIN {$wpdb->prefix}advit_batches b ON b.id = a.batch_id
			WHERE {$where_sql}
			ORDER BY a.{$orderby} {$order}, a.id DESC
			LIMIT %d OFFSET %d";

		$params[] = $per_page;
		$params[] = $offset;

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$records = $wpdb->get_results( $wpdb->prepare( $sql, $params ) );
		if ( null === $records ) {
			error_log( 'ADVIT attendance report query failed: ' . $wpdb->last_error );
			return array();
		}

		return $records;
	}

	/**
	 * Count attendance records matching the supplied filters.
	 *
	 * @param array<string,mixed> $args Query arguments accepted by get_attendance().
	 * @return int
	 */
	public static function count_attendance( array $args = array() ): int {
		global $wpdb;

		$args = wp_parse_args(
			$args,
			array(
				'batch_id'       => 0,
				'student_id'     => 0,
				'student_search' => '',
				'date_from'      => '',
				'date_to'        => '',
				'status'         => '',
			)
		);
		list( $where, $params ) = self::attendance_where( $args );
		$sql = "SELECT COUNT(*) FROM {$wpdb->prefix}advit_attendance a
			LEFT JOIN {$wpdb->prefix}advit_students s ON s.id = a.student_id
			WHERE " . implode( ' AND ', $where );

		$query = $params ? $wpdb->prepare( $sql, $params ) : $sql;
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$count = $wpdb->get_var( $query );
		if ( null === $count ) {
			error_log( 'ADVIT attendance report count query failed: ' . $wpdb->last_error );
			return 0;
		}

		return absint( $count );
	}

	/**
	 * Render the Reception report for student class attendance.
	 *
	 * @return void
	 */
	public static function render_reception_report(): void {
		$user  = wp_get_current_user();
		$roles = (array) $user->roles;
		if (
			! current_user_can( 'manage_options' )
			&& ! array_intersect( array( 'advit_receptionist', 'advit_super_admin' ), $roles )
		) {
			wp_die( esc_html__( 'You are not allowed to view student attendance reports.', 'advit-ems' ), '', array( 'response' => 403 ) );
		}

		global $wpdb;
		$wpdb->last_error = '';
		$batches = $wpdb->get_results( "SELECT id, name FROM {$wpdb->prefix}advit_batches WHERE is_demo = 0 ORDER BY name ASC" );
		if ( null === $batches || '' !== (string) $wpdb->last_error ) {
			error_log( 'ADVIT attendance report batch list query failed: ' . $wpdb->last_error );
			echo '<section class="advit-portal-card" id="advit-dashboard-student-attendance"><h2>' . esc_html__( 'Student class attendance', 'advit-ems' ) . '</h2><p role="alert">' . esc_html__( 'The attendance report could not be loaded. Please try again later.', 'advit-ems' ) . '</p></section>';
			return;
		}

		$raw_batch  = isset( $_GET['attendance_batch'] ) && is_scalar( $_GET['attendance_batch'] ) ? wp_unslash( (string) $_GET['attendance_batch'] ) : '';
		$raw_student = isset( $_GET['attendance_student'] ) && is_string( $_GET['attendance_student'] ) ? wp_unslash( $_GET['attendance_student'] ) : '';
		$raw_from   = isset( $_GET['attendance_from'] ) && is_string( $_GET['attendance_from'] ) ? wp_unslash( $_GET['attendance_from'] ) : '';
		$raw_to     = isset( $_GET['attendance_to'] ) && is_string( $_GET['attendance_to'] ) ? wp_unslash( $_GET['attendance_to'] ) : '';
		$raw_status = isset( $_GET['attendance_status'] ) && is_string( $_GET['attendance_status'] ) ? wp_unslash( $_GET['attendance_status'] ) : '';
		$raw_page   = isset( $_GET['attendance_page'] ) && is_scalar( $_GET['attendance_page'] ) ? wp_unslash( (string) $_GET['attendance_page'] ) : '1';
		$student_search = sanitize_text_field( $raw_student );
		$student_search = function_exists( 'mb_substr' ) ? mb_substr( $student_search, 0, 100 ) : substr( $student_search, 0, 100 );
		$filters = array(
			'batch_id'       => absint( $raw_batch ),
			'student_search' => $student_search,
			'date_from'      => sanitize_text_field( $raw_from ),
			'date_to'        => sanitize_text_field( $raw_to ),
			'status'         => sanitize_key( $raw_status ),
		);
		$page       = max( 1, absint( $raw_page ) );
		$errors     = array();
		$batch_ids  = array_map( static fn( object $batch ): int => (int) $batch->id, $batches );

		if ( '' !== $raw_batch && ! ctype_digit( $raw_batch ) ) {
			$errors[] = __( 'Choose a valid batch.', 'advit-ems' );
		}
		if ( $filters['batch_id'] && ! in_array( $filters['batch_id'], $batch_ids, true ) ) {
			$errors[] = __( 'Choose a valid batch.', 'advit-ems' );
		}
		foreach ( array( 'date_from', 'date_to' ) as $date_key ) {
			if ( '' !== $filters[ $date_key ] && ! self::is_valid_report_date( $filters[ $date_key ] ) ) {
				$errors[] = __( 'Enter valid dates using the YYYY-MM-DD format.', 'advit-ems' );
				break;
			}
		}
		if ( '' !== $filters['date_from'] && '' !== $filters['date_to'] && $filters['date_from'] > $filters['date_to'] ) {
			$errors[] = __( 'The start date must be on or before the end date.', 'advit-ems' );
		}
		if ( '' !== $filters['status'] && ! in_array( $filters['status'], self::STATUSES, true ) ) {
			$errors[] = __( 'Choose a valid attendance status.', 'advit-ems' );
		}

		$per_page = 25;
		$records   = array();
		$total     = 0;
		$failed    = false;
		if ( empty( $errors ) ) {
			$wpdb->last_error = '';
			$total = self::count_attendance( $filters );
			$failed = '' !== (string) $wpdb->last_error;
			if ( ! $failed ) {
				$total_pages = max( 1, (int) ceil( $total / $per_page ) );
				$page        = min( $page, $total_pages );
				$wpdb->last_error = '';
				$records = self::get_attendance(
					array_merge(
						$filters,
						array(
							'per_page' => $per_page,
							'page'     => $page,
						)
					)
				);
				$failed = '' !== (string) $wpdb->last_error;
			}
			if ( $failed ) {
				error_log( 'ADVIT Reception attendance report could not complete its query.' );
			}
		}

		$base_url   = remove_query_arg( 'attendance_page', get_permalink() ?: home_url( '/' ) );
		$total_pages = max( 1, (int) ceil( $total / $per_page ) );
		$filter_query_args = array(
			'attendance_batch'   => $filters['batch_id'],
			'attendance_student' => $filters['student_search'],
			'attendance_from'    => $filters['date_from'],
			'attendance_to'      => $filters['date_to'],
			'attendance_status'  => $filters['status'],
		);
		?>
		<section class="advit-portal-card" id="advit-dashboard-student-attendance">
			<h2><?php esc_html_e( 'Student class attendance', 'advit-ems' ); ?></h2>
			<p><?php esc_html_e( 'Review attendance marked by teachers. This report is separate from staff clock-in attendance.', 'advit-ems' ); ?></p>
			<form method="get" action="<?php echo esc_url( remove_query_arg( array( 'attendance_batch', 'attendance_student', 'attendance_from', 'attendance_to', 'attendance_status', 'attendance_page' ), get_permalink() ?: home_url( '/' ) ) ); ?>" class="advit-attendance-report-filters">
				<label><?php esc_html_e( 'Batch', 'advit-ems' ); ?>
					<select name="attendance_batch">
						<option value="0"><?php esc_html_e( 'All batches', 'advit-ems' ); ?></option>
						<?php foreach ( $batches as $batch ) : ?>
							<option value="<?php echo esc_attr( (string) $batch->id ); ?>" <?php selected( $filters['batch_id'], (int) $batch->id ); ?>><?php echo esc_html( $batch->name ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
				<label><?php esc_html_e( 'Student name or code', 'advit-ems' ); ?>
					<input type="search" name="attendance_student" value="<?php echo esc_attr( $filters['student_search'] ); ?>" maxlength="100">
				</label>
				<label><?php esc_html_e( 'From', 'advit-ems' ); ?>
					<input type="date" name="attendance_from" value="<?php echo esc_attr( $filters['date_from'] ); ?>">
				</label>
				<label><?php esc_html_e( 'To', 'advit-ems' ); ?>
					<input type="date" name="attendance_to" value="<?php echo esc_attr( $filters['date_to'] ); ?>">
				</label>
				<label><?php esc_html_e( 'Status', 'advit-ems' ); ?>
					<select name="attendance_status">
						<option value=""><?php esc_html_e( 'All statuses', 'advit-ems' ); ?></option>
						<?php foreach ( self::STATUSES as $status ) : ?>
							<option value="<?php echo esc_attr( $status ); ?>" <?php selected( $filters['status'], $status ); ?>><?php echo esc_html( self::status_label( $status ) ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
				<button class="advit-portal-button" type="submit"><?php esc_html_e( 'Filter records', 'advit-ems' ); ?></button>
			</form>
			<?php foreach ( $errors as $error ) : ?>
				<p class="advit-status-badge is-danger" role="alert"><?php echo esc_html( $error ); ?></p>
			<?php endforeach; ?>
			<?php if ( $failed ) : ?>
				<p role="alert"><?php esc_html_e( 'Attendance records could not be loaded. Please try again later.', 'advit-ems' ); ?></p>
			<?php elseif ( empty( $errors ) && empty( $records ) ) : ?>
				<p><?php esc_html_e( 'No student attendance records match these filters.', 'advit-ems' ); ?></p>
			<?php elseif ( empty( $errors ) ) : ?>
				<p><?php printf( esc_html__( '%1$s records · Page %2$s of %3$s', 'advit-ems' ), esc_html( number_format_i18n( $total ) ), esc_html( (string) $page ), esc_html( (string) $total_pages ) ); ?></p>
				<div class="advit-portal-table-wrap">
					<table class="advit-portal-table">
						<thead><tr><th><?php esc_html_e( 'Date', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Student', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Batch', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Status', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Note', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Recorded at', 'advit-ems' ); ?></th></tr></thead>
						<tbody>
						<?php foreach ( $records as $record ) : ?>
							<tr>
								<td><?php echo esc_html( $record->attendance_date ); ?></td>
								<td><?php echo esc_html( $record->student_name ?: __( 'Unknown student', 'advit-ems' ) ); ?><?php if ( ! empty( $record->student_code ) ) : ?><br><small><?php echo esc_html( $record->student_code ); ?></small><?php endif; ?></td>
								<td><?php echo esc_html( $record->batch_name ?: __( 'Unknown batch', 'advit-ems' ) ); ?></td>
								<td><span class="advit-status-badge <?php echo esc_attr( self::status_css_class( (string) $record->status ) ); ?>"><?php echo esc_html( self::status_label( (string) $record->status ) ); ?></span></td>
								<td><?php echo esc_html( $record->note ?? '' ); ?></td>
								<td><?php echo esc_html( $record->created_at ); ?></td>
							</tr>
						<?php endforeach; ?>
						</tbody>
					</table>
				</div>
				<?php if ( $total_pages > 1 ) : ?>
					<nav class="advit-attendance-report-pagination" aria-label="<?php esc_attr_e( 'Attendance report pages', 'advit-ems' ); ?>">
						<?php if ( $page > 1 ) : ?>
							<a class="advit-portal-button" href="<?php echo esc_url( add_query_arg( array_merge( $filter_query_args, array( 'attendance_page' => $page - 1 ) ), $base_url ) ); ?>"><?php esc_html_e( 'Previous', 'advit-ems' ); ?></a>
						<?php endif; ?>
						<?php if ( $page < $total_pages ) : ?>
							<a class="advit-portal-button" href="<?php echo esc_url( add_query_arg( array_merge( $filter_query_args, array( 'attendance_page' => $page + 1 ) ), $base_url ) ); ?>"><?php esc_html_e( 'Next', 'advit-ems' ); ?></a>
						<?php endif; ?>
					</nav>
				<?php endif; ?>
			<?php endif; ?>
		</section>
		<?php
	}

	/**
	 * Get attendance summary for a student in a given month/year.
	 *
	 * @param int $student_id Student ID.
	 * @param int $month      Month (1-12).
	 * @param int $year       4-digit year.
	 * @return array{total_days:int,present:int,absent:int,late:int,excused:int,percentage:float}
	 */
	public static function get_student_attendance_summary( int $student_id, int $month, int $year ): array {
		global $wpdb;

		$table      = $wpdb->prefix . 'advit_attendance';
		$date_from  = sprintf( '%04d-%02d-01', $year, $month );
		$date_to    = gmdate( 'Y-m-t', mktime( 0, 0, 0, $month, 1, $year ) );

		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT status, COUNT(*) AS cnt
				FROM {$table}
				WHERE student_id = %d
				  AND attendance_date BETWEEN %s AND %s
				GROUP BY status",
				$student_id,
				$date_from,
				$date_to
			)
		);

		$summary = array(
			'total_days' => 0,
			'present'    => 0,
			'absent'     => 0,
			'late'       => 0,
			'excused'    => 0,
			'percentage' => 0.0,
		);

		foreach ( $rows as $row ) {
			$summary[ $row->status ] = (int) $row->cnt;
			$summary['total_days']  += (int) $row->cnt;
		}

		if ( $summary['total_days'] > 0 ) {
			$summary['percentage'] = round(
				( $summary['present'] + $summary['late'] ) / $summary['total_days'] * 100,
				2
			);
		}

		return $summary;
	}

	/**
	 * Get all attendance records for a batch on a specific date.
	 *
	 * @param int    $batch_id Batch ID.
	 * @param string $date     Date (Y-m-d).
	 * @return array<int,object>|null
	 */
	public static function get_batch_attendance( int $batch_id, string $date ): ?array {
		global $wpdb;

		$table = $wpdb->prefix . 'advit_attendance';

		$records = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT a.*, s.full_name AS student_name, s.student_code
				FROM {$table} a
				INNER JOIN {$wpdb->prefix}advit_students s ON s.id = a.student_id
				WHERE a.batch_id = %d AND a.attendance_date = %s
				ORDER BY s.full_name ASC",
				$batch_id,
				sanitize_text_field( $date )
			)
		);
		if ( null === $records ) {
			error_log( 'ADVIT batch attendance query failed: ' . $wpdb->last_error );
		}
		return $records;
	}

	/**
	 * Update a single attendance record's status.
	 *
	 * @param int    $id     Record ID.
	 * @param string $status New status.
	 * @param string $note   Optional note.
	 * @return bool
	 */
	public static function update_attendance_record( int $id, string $status, string $note = '' ): bool {
		global $wpdb;

		if ( ! in_array( $status, self::STATUSES, true ) ) {
			return false;
		}

		$result = $wpdb->update(
			$wpdb->prefix . 'advit_attendance',
			array(
				'status'    => $status,
				'marked_by' => get_current_user_id(),
				'note'      => sanitize_textarea_field( $note ),
			),
			array( 'id' => $id ),
			array( '%s', '%d', '%s' ),
			array( '%d' )
		);

		return false !== $result;
	}

	/**
	 * Delete a single attendance record.
	 *
	 * @param int $id Record ID.
	 * @return bool
	 */
	public static function delete_attendance_record( int $id ): bool {
		global $wpdb;

		return (bool) $wpdb->delete(
			$wpdb->prefix . 'advit_attendance',
			array( 'id' => $id ),
			array( '%d' )
		);
	}

	// -------------------------------------------------------------------------
	// Reporting helpers
	// -------------------------------------------------------------------------

	/**
	 * Get month-wise attendance data for a student (for calendar view).
	 *
	 * Returns map of date => status.
	 *
	 * @param int $student_id Student ID.
	 * @param int $month      Month (1-12).
	 * @param int $year       4-digit year.
	 * @param int $batch_id   Optional batch filter.
	 * @return array<string,string>  date => status
	 */
	public static function get_student_monthly_calendar( int $student_id, int $month, int $year, int $batch_id = 0 ): array {
		global $wpdb;

		$table     = $wpdb->prefix . 'advit_attendance';
		$date_from = sprintf( '%04d-%02d-01', $year, $month );
		$date_to   = gmdate( 'Y-m-t', mktime( 0, 0, 0, $month, 1, $year ) );

		$sql    = "SELECT attendance_date, status FROM {$table}
			WHERE student_id = %d AND attendance_date BETWEEN %s AND %s";
		$params = array( $student_id, $date_from, $date_to );

		if ( $batch_id > 0 ) {
			$sql     .= ' AND batch_id = %d';
			$params[] = $batch_id;
		}

		$rows   = $wpdb->get_results( $wpdb->prepare( $sql, $params ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$result = array();

		foreach ( $rows as $row ) {
			$result[ $row->attendance_date ] = $row->status;
		}

		return $result;
	}

	/**
	 * Get overall attendance summary for every student in a batch.
	 *
	 * @param int    $batch_id  Batch ID.
	 * @param string $date_from Optional start date.
	 * @param string $date_to   Optional end date.
	 * @return array<int,array{student_id:int,student_name:string,total:int,present:int,absent:int,late:int,excused:int,percentage:float}>
	 */
	public static function get_batch_attendance_summary( int $batch_id, string $date_from = '', string $date_to = '' ): array {
		global $wpdb;

		$table  = $wpdb->prefix . 'advit_attendance';
		$where  = array( 'a.batch_id = %d' );
		$params = array( $batch_id );

		if ( $date_from ) {
			$where[]  = 'a.attendance_date >= %s';
			$params[] = $date_from;
		}
		if ( $date_to ) {
			$where[]  = 'a.attendance_date <= %s';
			$params[] = $date_to;
		}

		$where_sql = implode( ' AND ', $where );

		$sql = "SELECT
				a.student_id,
				s.full_name AS student_name,
				COUNT(*) AS total,
				SUM(a.status = 'present') AS present,
				SUM(a.status = 'absent')  AS absent,
				SUM(a.status = 'late')    AS late,
				SUM(a.status = 'excused') AS excused
			FROM {$table} a
			INNER JOIN {$wpdb->prefix}advit_students s ON s.id = a.student_id
			WHERE {$where_sql}
			GROUP BY a.student_id, s.full_name
			ORDER BY s.full_name ASC";

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$rows   = $wpdb->get_results( $wpdb->prepare( $sql, $params ) );
		$result = array();

		foreach ( $rows as $row ) {
			$total      = (int) $row->total;
			$present    = (int) $row->present;
			$late       = (int) $row->late;
			$percentage = $total > 0 ? round( ( $present + $late ) / $total * 100, 2 ) : 0.0;

			$result[] = array(
				'student_id'   => (int) $row->student_id,
				'student_name' => $row->student_name,
				'total'        => $total,
				'present'      => $present,
				'absent'       => (int) $row->absent,
				'late'         => $late,
				'excused'      => (int) $row->excused,
				'percentage'   => $percentage,
			);
		}

		return $result;
	}

	/**
	 * Export attendance records as a CSV string.
	 *
	 * @param array<string,mixed> $args Same args as get_attendance().
	 * @return string CSV content.
	 */
	public static function export_csv( array $args = array() ): string {
		$args['per_page'] = 9999;
		$args['page']     = 1;
		$records          = self::get_attendance( $args );

		$lines   = array();
		$lines[] = implode( ',', array( 'ID', 'Student', 'Batch', 'Date', 'Status', 'Note', 'Marked By', 'Created At' ) );

		foreach ( $records as $r ) {
			$marker    = get_userdata( (int) $r->marked_by );
			$marker_name = $marker ? $marker->display_name : '';

			$lines[] = implode(
				',',
				array_map(
					static fn( string $v ): string => '"' . str_replace( '"', '""', $v ) . '"',
					array(
						(string) $r->id,
						$r->student_name ?? '',
						$r->batch_name ?? '',
						$r->attendance_date,
						$r->status,
						$r->note ?? '',
						$marker_name,
						$r->created_at,
					)
				)
			);
		}

		return implode( "\n", $lines );
	}

	/**
	 * Get status label (translated).
	 *
	 * @param string $status Raw status.
	 * @return string
	 */
	public static function status_label( string $status ): string {
		$labels = array(
			'present' => __( 'Present', 'advit-ems' ),
			'absent'  => __( 'Absent', 'advit-ems' ),
			'late'    => __( 'Late', 'advit-ems' ),
			'excused' => __( 'Excused', 'advit-ems' ),
		);
		return $labels[ $status ] ?? ucfirst( $status );
	}

	/**
	 * Get CSS class for a status badge.
	 *
	 * @param string $status Raw status.
	 * @return string CSS class.
	 */
	public static function status_css_class( string $status ): string {
		$map = array(
			'present' => 'is-success',
			'absent'  => 'is-danger',
			'late'    => 'is-pending',
			'excused' => 'is-pending',
		);
		return $map[ $status ] ?? 'advit-status-unknown';
	}

	/**
	 * Build the shared WHERE clauses used by attendance list and count queries.
	 *
	 * @param array<string,mixed> $args Query arguments.
	 * @return array{0:array<int,string>,1:array<int,mixed>}
	 */
	private static function attendance_where( array $args ): array {
		global $wpdb;

		$where  = array( '1=1' );
		$params = array();
		if ( ! empty( $args['batch_id'] ) ) {
			$where[]  = 'a.batch_id = %d';
			$params[] = absint( $args['batch_id'] );
		}
		if ( ! empty( $args['student_id'] ) ) {
			$where[]  = 'a.student_id = %d';
			$params[] = absint( $args['student_id'] );
		}
		if ( ! empty( $args['student_search'] ) ) {
			$search   = '%' . $wpdb->esc_like( sanitize_text_field( (string) $args['student_search'] ) ) . '%';
			$where[]  = '(s.full_name LIKE %s OR s.student_code LIKE %s)';
			$params[] = $search;
			$params[] = $search;
		}
		if ( ! empty( $args['date_from'] ) ) {
			$where[]  = 'a.attendance_date >= %s';
			$params[] = sanitize_text_field( (string) $args['date_from'] );
		}
		if ( ! empty( $args['date_to'] ) ) {
			$where[]  = 'a.attendance_date <= %s';
			$params[] = sanitize_text_field( (string) $args['date_to'] );
		}
		if ( ! empty( $args['status'] ) && in_array( $args['status'], self::STATUSES, true ) ) {
			$where[]  = 'a.status = %s';
			$params[] = $args['status'];
		}

		return array( $where, $params );
	}

	private static function is_valid_report_date( string $date ): bool {
		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ) {
			return false;
		}

		$parsed = DateTimeImmutable::createFromFormat( '!Y-m-d', $date, wp_timezone() );
		return $parsed instanceof DateTimeImmutable && $parsed->format( 'Y-m-d' ) === $date;
	}
}
