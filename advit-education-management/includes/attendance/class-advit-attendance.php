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
	 *   batch_id, student_id, date_from (Y-m-d), date_to (Y-m-d),
	 *   status, per_page (default 50), page (default 1), orderby, order.
	 *
	 * @param array<string,mixed> $args Query arguments.
	 * @return array<int,object> Attendance row objects.
	 */
	public static function get_attendance( array $args = array() ): array {
		global $wpdb;

		$table = $wpdb->prefix . 'advit_attendance';

		$defaults = array(
			'batch_id'   => 0,
			'student_id' => 0,
			'date_from'  => '',
			'date_to'    => '',
			'status'     => '',
			'per_page'   => 50,
			'page'       => 1,
			'orderby'    => 'attendance_date',
			'order'      => 'DESC',
		);

		$args     = wp_parse_args( $args, $defaults );
		$where    = array( '1=1' );
		$params   = array();

		if ( ! empty( $args['batch_id'] ) ) {
			$where[]  = 'a.batch_id = %d';
			$params[] = absint( $args['batch_id'] );
		}
		if ( ! empty( $args['student_id'] ) ) {
			$where[]  = 'a.student_id = %d';
			$params[] = absint( $args['student_id'] );
		}
		if ( ! empty( $args['date_from'] ) ) {
			$where[]  = 'a.attendance_date >= %s';
			$params[] = sanitize_text_field( $args['date_from'] );
		}
		if ( ! empty( $args['date_to'] ) ) {
			$where[]  = 'a.attendance_date <= %s';
			$params[] = sanitize_text_field( $args['date_to'] );
		}
		if ( ! empty( $args['status'] ) && in_array( $args['status'], self::STATUSES, true ) ) {
			$where[]  = 'a.status = %s';
			$params[] = $args['status'];
		}

		$allowed_orderby = array( 'attendance_date', 'student_id', 'batch_id', 'status', 'created_at' );
		$orderby         = in_array( $args['orderby'], $allowed_orderby, true ) ? $args['orderby'] : 'attendance_date';
		$order           = strtoupper( $args['order'] ) === 'ASC' ? 'ASC' : 'DESC';
		$per_page        = max( 1, (int) $args['per_page'] );
		$offset          = ( max( 1, (int) $args['page'] ) - 1 ) * $per_page;

		$where_sql = implode( ' AND ', $where );

		$sql = "SELECT a.*, s.full_name AS student_name, b.name AS batch_name
			FROM {$table} a
			LEFT JOIN {$wpdb->prefix}advit_students s ON s.id = a.student_id
			LEFT JOIN {$wpdb->prefix}advit_batches b ON b.id = a.batch_id
			WHERE {$where_sql}
			ORDER BY a.{$orderby} {$order}
			LIMIT %d OFFSET %d";

		$params[] = $per_page;
		$params[] = $offset;

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		return $wpdb->get_results( $wpdb->prepare( $sql, $params ) );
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
			'present' => 'advit-status-present',
			'absent'  => 'advit-status-absent',
			'late'    => 'advit-status-late',
			'excused' => 'advit-status-excused',
		);
		return $map[ $status ] ?? 'advit-status-unknown';
	}
}
