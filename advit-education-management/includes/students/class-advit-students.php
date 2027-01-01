<?php
/**
 * Student CRUD and data-access layer for ADVIT EMS.
 *
 * All money values are stored as whole NPR (integer-safe decimals).
 * remaining_balance is always computed: total_fee - total_paid.
 * Student codes are auto-formatted ADV-YYYY-NNNN.
 *
 * @package Advit_EMS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Provides create, read, update, delete, export, and statistics for students.
 */
class Advit_Students {

	/**
	 * Valid student status values.
	 *
	 * @var string[]
	 */
	public const STATUSES = array( 'active', 'inactive', 'completed', 'archived' );

	/**
	 * Valid course slugs.
	 *
	 * @var string[]
	 */
	public const COURSES = array( 'ielts_academic', 'ielts_general', 'pte_academic', 'pte_core', 'duolingo', 'toefl', 'english_foundation', 'spoken_english', 'ielts', 'pte', 'other' );

	/**
	 * Option key storing admin-added custom courses/classes.
	 */
	public const COURSE_CATALOG_OPTION = 'advit_course_catalog';

	public const EXAM_TYPES = array(
		'ielts_academic' => 'IELTS Academic',
		'ielts_general' => 'IELTS General Training',
		'pte_academic' => 'PTE Academic',
		'pte_core' => 'PTE Core',
		'toefl_ibt' => 'TOEFL iBT',
		'duolingo_english_test' => 'Duolingo English Test',
		'english_foundation' => 'English Foundation',
		'spoken_english' => 'Spoken English',
		'other' => 'Other',
	);

	/**
	 * Built-in default course labels keyed by slug.
	 *
	 * @return array<string, string>
	 */
	public static function get_default_course_labels(): array {
		return array(
			'ielts_academic'     => __( 'IELTS Academic', 'advit-ems' ),
			'ielts_general'      => __( 'IELTS General', 'advit-ems' ),
			'pte_academic'       => __( 'PTE Academic', 'advit-ems' ),
			'pte_core'           => __( 'PTE Core', 'advit-ems' ),
			'duolingo'           => __( 'Duolingo English Test', 'advit-ems' ),
			'toefl'              => __( 'TOEFL iBT', 'advit-ems' ),
			'english_foundation' => __( 'English Foundation', 'advit-ems' ),
			'spoken_english'     => __( 'Spoken English', 'advit-ems' ),
			'ielts'              => __( 'IELTS', 'advit-ems' ),
			'pte'                => __( 'PTE', 'advit-ems' ),
			'other'              => __( 'Other', 'advit-ems' ),
		);
	}

	/**
	 * Course display labels keyed by slug (built-in defaults + admin-added custom classes).
	 *
	 * @return array<string, string>
	 */
	public static function get_course_labels(): array {
		$labels = self::get_default_course_labels();
		if ( function_exists( 'get_option' ) ) {
			$custom = get_option( self::COURSE_CATALOG_OPTION, array() );
			if ( is_array( $custom ) ) {
				foreach ( $custom as $slug => $label ) {
					$safe_slug = sanitize_key( str_replace( '-', '_', (string) $slug ) );
					$safe_label = sanitize_text_field( (string) $label );
					if ( '' !== $safe_slug && '' !== $safe_label && ! isset( $labels[ $safe_slug ] ) ) {
						$labels[ $safe_slug ] = $safe_label;
					}
				}
			}
		}
		return $labels;
	}

	/**
	 * Check whether a course slug exists in built-in or custom courses.
	 *
	 * @param string $slug Course slug.
	 * @return bool
	 */
	public static function is_valid_course( string $slug ): bool {
		$slug = sanitize_key( str_replace( '-', '_', $slug ) );
		return '' !== $slug && array_key_exists( $slug, self::get_course_labels() );
	}

	/**
	 * Add a new custom class/course so batches and students can use it immediately.
	 *
	 * @param string $label Display name (e.g., "SAT Preparation", "Japanese JLPT N5").
	 * @param string $slug  Optional explicit slug.
	 * @return array{slug: string, label: string}|WP_Error
	 */
	public static function add_custom_course( string $label, string $slug = '' ): array|WP_Error {
		$clean_label = trim( sanitize_text_field( $label ) );
		if ( '' === $clean_label || strlen( $clean_label ) > 80 ) {
			return new WP_Error( 'invalid_course_label', __( 'Enter a class/course name (1–80 characters).', 'advit-ems' ) );
		}
		$raw_slug = '' !== trim( $slug ) ? $slug : strtolower( $clean_label );
		$clean_slug = preg_replace( '/[^a-z0-9]+/', '_', strtolower( $raw_slug ) );
		$clean_slug = trim( (string) $clean_slug, '_' );
		$clean_slug = substr( $clean_slug, 0, 48 );
		if ( '' === $clean_slug ) {
			return new WP_Error( 'invalid_course_slug', __( 'Enter a valid class/course code using letters or numbers.', 'advit-ems' ) );
		}

		$all_courses = self::get_course_labels();
		if ( isset( $all_courses[ $clean_slug ] ) ) {
			return new WP_Error( 'duplicate_course', __( 'That class/course already exists.', 'advit-ems' ) );
		}

		$custom = get_option( self::COURSE_CATALOG_OPTION, array() );
		$custom = is_array( $custom ) ? $custom : array();
		$custom[ $clean_slug ] = $clean_label;
		update_option( self::COURSE_CATALOG_OPTION, $custom, false );

		if ( function_exists( 'advit_audit' ) ) {
			advit_audit( 'course_added', 'courses', 0, array( 'slug' => $clean_slug, 'label' => $clean_label ) );
		}

		return array(
			'slug'  => $clean_slug,
			'label' => $clean_label,
		);
	}

	public static function get_exam_type_labels(): array {
		return self::EXAM_TYPES;
	}

	public static function course_slug_for_exam_type( string $exam_type ): string {
		$course_by_exam = array(
			'ielts_academic' => 'ielts',
			'ielts_general' => 'ielts',
			'pte_academic' => 'pte',
			'pte_core' => 'pte',
			'toefl_ibt' => 'toefl',
			'duolingo_english_test' => 'duolingo',
			'english_foundation' => 'english_foundation',
			'other' => 'other',
		);
		return $course_by_exam[ $exam_type ] ?? '';
	}

	/**
	 * Sanitize a student's exam goal and destination.
	 *
	 * @param array<string, mixed> $data Student input.
	 * @return array{exam_type:string,target_score:string,target_country:string,exam_date:?string}|WP_Error
	 */
	public static function sanitize_exam_preferences( array $data ): array|WP_Error {
		$exam_type = sanitize_key( wp_unslash( $data['exam_type'] ?? '' ) );
		$target_score = sanitize_text_field( wp_unslash( $data['target_score'] ?? '' ) );
		$target_country = sanitize_text_field( wp_unslash( $data['target_country'] ?? '' ) );
		$exam_date = sanitize_text_field( wp_unslash( $data['exam_date'] ?? '' ) );
		if ( '' !== $exam_type && ! isset( self::EXAM_TYPES[ $exam_type ] ) ) {
			return new WP_Error( 'invalid_exam_type', __( 'Select a supported exam or course type.', 'advit-ems' ) );
		}
		if ( strlen( $target_score ) > 40 || strlen( $target_country ) > 100 ) {
			return new WP_Error( 'invalid_exam_goal', __( 'The target score or destination is too long.', 'advit-ems' ) );
		}
		if ( '' !== $exam_date ) {
			$date = DateTimeImmutable::createFromFormat( '!Y-m-d', $exam_date );
			if ( ! $date || $date->format( 'Y-m-d' ) !== $exam_date ) {
				return new WP_Error( 'invalid_exam_date', __( 'Enter a valid exam date.', 'advit-ems' ) );
			}
		}
		return array(
			'exam_type' => $exam_type,
			'target_score' => $target_score,
			'target_country' => $target_country,
			'exam_date' => '' !== $exam_date ? $exam_date : null,
		);
	}

	/**
	 * Status display labels keyed by slug.
	 *
	 * @return array<string, string>
	 */
	public static function get_status_labels(): array {
		return array(
			'active'    => __( 'Active', 'advit-ems' ),
			'inactive'  => __( 'Inactive', 'advit-ems' ),
			'completed' => __( 'Completed', 'advit-ems' ),
			'archived'  => __( 'Archived', 'advit-ems' ),
		);
	}

	// -------------------------------------------------------------------------
	// READ
	// -------------------------------------------------------------------------

	/**
	 * Retrieve a paginated, filtered list of students.
	 *
	 * @param array<string, mixed> $args {
	 *   Optional query arguments.
	 *   @type string $search      Full-text search (name/email/phone/student_code).
	 *   @type string $course      Filter by course_slug.
	 *   @type string $batch       Filter by batch_code.
	 *   @type string $status      Filter by status.
	 *   @type int    $page        1-based page number.
	 *   @type int    $per_page    Results per page (default 20).
	 *   @type string $orderby     Column to sort by.
	 *   @type string $order       ASC or DESC.
	 * }
	 * @return array{rows: array<int, array<string, mixed>>, total: int, pages: int}
	 */
	public static function get_students( array $args = array() ): array {
		if ( ! advit_user_can( 'students', 'view' ) ) {
			wp_die( esc_html__( 'Access denied', 'advit-ems' ), '', array( 'response' => 403 ) );
		}

		global $wpdb;
		$table = $wpdb->prefix . 'advit_students';

		$search   = isset( $args['search'] ) ? sanitize_text_field( $args['search'] ) : '';
		$course   = isset( $args['course'] ) ? sanitize_key( $args['course'] ) : '';
		$batch    = isset( $args['batch'] ) ? sanitize_text_field( $args['batch'] ) : '';
		$status   = isset( $args['status'] ) ? sanitize_key( $args['status'] ) : '';
		$page     = max( 1, (int) ( $args['page'] ?? 1 ) );
		$per_page = max( 1, (int) ( $args['per_page'] ?? 20 ) );
		$offset   = ( $page - 1 ) * $per_page;

		$allowed_orderby = array( 'id', 'student_code', 'full_name', 'course_slug', 'batch_code', 'admission_date', 'total_fee', 'total_paid', 'status', 'created_at' );
		$orderby         = in_array( $args['orderby'] ?? 'id', $allowed_orderby, true ) ? ( $args['orderby'] ?? 'id' ) : 'id';
		$order           = strtoupper( $args['order'] ?? 'DESC' ) === 'ASC' ? 'ASC' : 'DESC';

		$where  = array( '1=1' );
		$params = array();

		if ( '' !== $search ) {
			$like      = '%' . $wpdb->esc_like( $search ) . '%';
			$where[]   = '(full_name LIKE %s OR email LIKE %s OR phone LIKE %s OR student_code LIKE %s)';
			$params[]  = $like;
			$params[]  = $like;
			$params[]  = $like;
			$params[]  = $like;
		}

		if ( '' !== $course && self::is_valid_course( $course ) ) {
			$where[]  = 'course_slug = %s';
			$params[] = $course;
		}

		if ( '' !== $batch ) {
			$where[]  = 'batch_code = %s';
			$params[] = $batch;
		}

		if ( '' !== $status && in_array( $status, self::STATUSES, true ) ) {
			$where[]  = 'status = %s';
			$params[] = $status;
		} else {
			// Default: exclude archived from listing unless explicitly requested.
			if ( '' === $status ) {
				$where[] = 'archived = 0';
			}
		}

		$where_clause = implode( ' AND ', $where );

		// Count total rows.
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$count_sql = "SELECT COUNT(*) FROM `{$table}` WHERE {$where_clause}";
		if ( ! empty( $params ) ) {
			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			$total = (int) $wpdb->get_var( $wpdb->prepare( $count_sql, $params ) );
		} else {
			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
			$total = (int) $wpdb->get_var( $count_sql );
		}

		// Fetch page of rows.
		$data_params   = $params;
		$data_params[] = $per_page;
		$data_params[] = $offset;

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$data_sql = "SELECT *, (total_fee - total_paid) AS remaining_balance FROM `{$table}` WHERE {$where_clause} ORDER BY `{$orderby}` {$order} LIMIT %d OFFSET %d";
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results( $wpdb->prepare( $data_sql, $data_params ), ARRAY_A );

		$rows  = is_array( $rows ) ? $rows : array();
		$pages = $total > 0 ? (int) ceil( $total / $per_page ) : 1;

		return array(
			'rows'  => $rows,
			'total' => $total,
			'pages' => $pages,
		);
	}

	/**
	 * Retrieve a single student row (with computed remaining_balance).
	 *
	 * @param int $id Student DB row ID.
	 * @return array<string, mixed>|null
	 */
	public static function get_student( int $id ): ?array {
		if ( ! advit_user_can( 'students', 'view' ) ) {
			wp_die( esc_html__( 'Access denied', 'advit-ems' ), '', array( 'response' => 403 ) );
		}

		global $wpdb;
		$table = $wpdb->prefix . 'advit_students';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$row = $wpdb->get_row(
			$wpdb->prepare(
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				"SELECT *, (total_fee - total_paid) AS remaining_balance FROM `{$table}` WHERE id = %d LIMIT 1",
				$id
			),
			ARRAY_A
		);

		if ( ! is_array( $row ) ) {
			return null;
		}

		// Unserialize documents array.
		if ( isset( $row['documents'] ) && is_string( $row['documents'] ) && '' !== $row['documents'] ) {
			$docs            = maybe_unserialize( $row['documents'] );
			$row['documents'] = is_array( $docs ) ? $docs : array();
		} else {
			$row['documents'] = array();
		}

		return $row;
	}

	// -------------------------------------------------------------------------
	// CREATE
	// -------------------------------------------------------------------------

	/**
	 * Insert a new student record.
	 *
	 * @param array<string, mixed> $data Raw POST data.
	 * @return int|WP_Error Inserted row ID on success, WP_Error on failure.
	 */
	public static function add_student( array $data ): int|WP_Error {
		if ( ! advit_user_can( 'students', 'add' ) ) {
			return new WP_Error( 'forbidden', __( 'You do not have permission to add students.', 'advit-ems' ) );
		}

		$validated = self::validate_and_sanitize( $data );
		if ( is_wp_error( $validated ) ) {
			return $validated;
		}

		global $wpdb;
		$table = $wpdb->prefix . 'advit_students';

		$tz  = new DateTimeZone( 'Asia/Kathmandu' );
		$now = ( new DateTimeImmutable( 'now', $tz ) )->format( 'Y-m-d H:i:s' );

		$validated['student_code'] = self::generate_student_code();
		$validated['created_at']   = $now;
		$validated['updated_at']   = $now;
		$validated['archived']     = 0;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$result = $wpdb->insert( $table, $validated );

		if ( false === $result ) {
			return new WP_Error( 'db_error', __( 'Database insert failed.', 'advit-ems' ) );
		}

		$new_id = (int) $wpdb->insert_id;

		advit_audit( 'student_added', 'students', $new_id, array( 'student_code' => $validated['student_code'], 'full_name' => $validated['full_name'] ) );

		return $new_id;
	}

	// -------------------------------------------------------------------------
	// UPDATE
	// -------------------------------------------------------------------------

	/**
	 * Update an existing student record and log a diff to the audit chain.
	 *
	 * @param int                  $id   Student DB row ID.
	 * @param array<string, mixed> $data Raw POST data.
	 * @return true|WP_Error
	 */
	public static function update_student( int $id, array $data ): true|WP_Error {
		if ( ! advit_user_can( 'students', 'edit' ) ) {
			return new WP_Error( 'forbidden', __( 'You do not have permission to edit students.', 'advit-ems' ) );
		}

		$existing = self::get_student( $id );
		if ( null === $existing ) {
			return new WP_Error( 'not_found', __( 'Student not found.', 'advit-ems' ) );
		}

		foreach ( array( 'exam_type', 'target_score', 'target_country', 'exam_date', 'billing_mode' ) as $preference_field ) {
			if ( ! array_key_exists( $preference_field, $data ) ) {
				$data[ $preference_field ] = $existing[ $preference_field ] ?? '';
			}
		}

		$validated = self::validate_and_sanitize( $data, true );
		if ( is_wp_error( $validated ) ) {
			return $validated;
		}

		global $wpdb;
		$table = $wpdb->prefix . 'advit_students';

		$tz  = new DateTimeZone( 'Asia/Kathmandu' );
		$now = ( new DateTimeImmutable( 'now', $tz ) )->format( 'Y-m-d H:i:s' );

		$validated['updated_at'] = $now;

		// Build a simple field-level diff for the audit log.
		$diff = array();
		foreach ( $validated as $field => $new_val ) {
			$old_val = $existing[ $field ] ?? null;
			if ( (string) $old_val !== (string) $new_val ) {
				$diff[ $field ] = array( 'old' => $old_val, 'new' => $new_val );
			}
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$result = $wpdb->update( $table, $validated, array( 'id' => $id ) );

		if ( false === $result ) {
			return new WP_Error( 'db_error', __( 'Database update failed.', 'advit-ems' ) );
		}

		advit_audit( 'student_updated', 'students', $id, $diff );

		return true;
	}

	// -------------------------------------------------------------------------
	// DELETE (soft)
	// -------------------------------------------------------------------------

	/**
	 * Soft-delete a student by setting status=archived and archived=1.
	 *
	 * @param int $id Student DB row ID.
	 * @return true|WP_Error
	 */
	public static function delete_student( int $id ): true|WP_Error {
		if ( ! advit_user_can( 'students', 'delete' ) ) {
			return new WP_Error( 'forbidden', __( 'You do not have permission to delete students.', 'advit-ems' ) );
		}

		$existing = self::get_student( $id );
		if ( null === $existing ) {
			return new WP_Error( 'not_found', __( 'Student not found.', 'advit-ems' ) );
		}

		global $wpdb;
		$table = $wpdb->prefix . 'advit_students';

		$tz  = new DateTimeZone( 'Asia/Kathmandu' );
		$now = ( new DateTimeImmutable( 'now', $tz ) )->format( 'Y-m-d H:i:s' );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$result = $wpdb->update(
			$table,
			array(
				'status'     => 'archived',
				'archived'   => 1,
				'updated_at' => $now,
			),
			array( 'id' => $id )
		);

		if ( false === $result ) {
			return new WP_Error( 'db_error', __( 'Database update failed.', 'advit-ems' ) );
		}

		advit_audit( 'student_archived', 'students', $id, array( 'student_code' => $existing['student_code'], 'full_name' => $existing['full_name'] ) );

		return true;
	}

	// -------------------------------------------------------------------------
	// EXPORT CSV
	// -------------------------------------------------------------------------

	/**
	 * Stream a CSV export of students matching $args to the browser.
	 *
	 * @param array<string, mixed> $args Same args accepted by get_students().
	 * @return void
	 */
	public static function export_csv( array $args = array() ): void {
		if ( ! advit_user_can( 'students', 'export' ) ) {
			wp_die( esc_html__( 'Access denied', 'advit-ems' ), '', array( 'response' => 403 ) );
		}

		// Fetch all matching rows (no pagination for export).
		$args['per_page'] = 9999;
		$args['page']     = 1;
		$result           = self::get_students( $args );
		$rows             = $result['rows'];

		$tz       = new DateTimeZone( 'Asia/Kathmandu' );
		$filename = 'advit-students-' . ( new DateTimeImmutable( 'now', $tz ) )->format( 'Ymd-His' ) . '.csv';

		header( 'Content-Type: text/csv; charset=UTF-8' );
		header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
		header( 'Pragma: no-cache' );
		header( 'Expires: 0' );

		// BOM for Excel UTF-8 compatibility.
		echo "\xEF\xBB\xBF";

		$out = fopen( 'php://output', 'w' );
		if ( ! $out ) {
			wp_die( esc_html__( 'Could not open output stream.', 'advit-ems' ) );
		}

		fputcsv( $out, array(
			'ID', 'Student Code', 'Full Name', 'Date of Birth', 'Gender',
			'Phone', 'Email', 'Address', 'Guardian Name', 'Guardian Phone',
			'Course', 'Exam Type', 'Target Score', 'Target Country', 'Batch', 'Admission Date', 'Course Start', 'Course End',
			'Assigned Teacher', 'Total Fee (NPR)', 'Amount Paid (NPR)', 'Remaining Balance (NPR)',
			'Status', 'Remarks', 'Created At',
		) );

		$course_labels = self::get_course_labels();

		foreach ( $rows as $row ) {
			$course_label = $course_labels[ $row['course_slug'] ?? '' ] ?? ( $row['course_slug'] ?? '' );
			$balance      = (float) ( $row['total_fee'] ?? 0 ) - (float) ( $row['total_paid'] ?? 0 );

			fputcsv( $out, array(
				$row['id'] ?? '',
				$row['student_code'] ?? '',
				$row['full_name'] ?? '',
				$row['dob'] ?? '',
				$row['gender'] ?? '',
				$row['phone'] ?? '',
				$row['email'] ?? '',
				$row['address'] ?? '',
				$row['guardian_name'] ?? '',
				$row['guardian_phone'] ?? '',
				$course_label,
				self::EXAM_TYPES[ $row['exam_type'] ?? '' ] ?? ( $row['exam_type'] ?? '' ),
				$row['target_score'] ?? '',
				$row['target_country'] ?? '',
				$row['batch_code'] ?? '',
				$row['admission_date'] ?? '',
				$row['course_start_date'] ?? '',
				$row['course_end_date'] ?? '',
				$row['assigned_teacher'] ?? '',
				number_format( (float) ( $row['total_fee'] ?? 0 ), 2, '.', '' ),
				number_format( (float) ( $row['total_paid'] ?? 0 ), 2, '.', '' ),
				number_format( $balance, 2, '.', '' ),
				$row['status'] ?? '',
				$row['remarks'] ?? '',
				$row['created_at'] ?? '',
			) );
		}

		fclose( $out );
		exit;
	}

	// -------------------------------------------------------------------------
	// EXPORT PDF (HTML→print page)
	// -------------------------------------------------------------------------

	/**
	 * Output an HTML page suitable for browser-print-to-PDF for student data.
	 *
	 * @param array<string, mixed> $args Same args accepted by get_students(). Pass ['id'] for single student.
	 * @return void
	 */
	public static function export_pdf( array $args = array() ): void {
		if ( ! advit_user_can( 'students', 'export' ) ) {
			wp_die( esc_html__( 'Access denied', 'advit-ems' ), '', array( 'response' => 403 ) );
		}

		// Single student or list.
		if ( ! empty( $args['id'] ) ) {
			$student = self::get_student( (int) $args['id'] );
			$rows    = $student ? array( $student ) : array();
		} else {
			$args['per_page'] = 9999;
			$args['page']     = 1;
			$result           = self::get_students( $args );
			$rows             = $result['rows'];
		}

		$course_labels = self::get_course_labels();
		$tz            = new DateTimeZone( 'Asia/Kathmandu' );
		$now           = ( new DateTimeImmutable( 'now', $tz ) )->format( 'Y-m-d H:i:s' );

		header( 'Content-Type: text/html; charset=UTF-8' );

		echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8">';
		echo '<title>' . esc_html__( 'Student Report — ADVIT Global Education', 'advit-ems' ) . '</title>';
		echo '<style>
			body { font-family: Arial, sans-serif; font-size: 12px; color: #000; }
			h1 { font-size: 16px; margin-bottom: 4px; }
			p.meta { color: #555; font-size: 11px; margin-top: 0; }
			table { width: 100%; border-collapse: collapse; margin-top: 12px; }
			th, td { border: 1px solid #999; padding: 5px 7px; text-align: left; }
			th { background: #e8f4fc; font-weight: bold; }
			tr:nth-child(even) { background: #f9f9f9; }
			.badge { display: inline-block; padding: 2px 7px; border-radius: 3px; font-size: 10px; font-weight: bold; }
			.badge-active { background: #d4edda; color: #155724; }
			.badge-inactive { background: #f8d7da; color: #721c24; }
			.badge-completed { background: #cce5ff; color: #004085; }
			.badge-archived { background: #e2e3e5; color: #383d41; }
			@media print { button { display: none; } }
		</style></head><body>';
		echo '<h1>' . esc_html__( 'ADVIT Global Education — Student Report', 'advit-ems' ) . '</h1>';
		echo '<p class="meta">' . esc_html( sprintf( __( 'Generated: %s NPT  •  Total records: %d', 'advit-ems' ), $now, count( $rows ) ) ) . '</p>';
		echo '<button onclick="window.print()" style="margin-bottom:10px;padding:6px 14px;cursor:pointer;">' . esc_html__( 'Print / Save PDF', 'advit-ems' ) . '</button>';
		echo '<table><thead><tr>';
		$headers = array( 'Code', 'Name', 'Course', 'Batch', 'Phone', 'Email', 'Admission', 'Total Fee', 'Paid', 'Balance', 'Status' );
		foreach ( $headers as $h ) {
			echo '<th>' . esc_html( $h ) . '</th>';
		}
		echo '</tr></thead><tbody>';

		foreach ( $rows as $row ) {
			$course  = $course_labels[ $row['course_slug'] ?? '' ] ?? ( $row['course_slug'] ?? '-' );
			$balance = (float) ( $row['total_fee'] ?? 0 ) - (float) ( $row['total_paid'] ?? 0 );
			$status  = esc_html( $row['status'] ?? 'active' );
			echo '<tr>';
			echo '<td>' . esc_html( $row['student_code'] ?? '-' ) . '</td>';
			echo '<td>' . esc_html( $row['full_name'] ?? '-' ) . '</td>';
			echo '<td>' . esc_html( $course ) . '</td>';
			echo '<td>' . esc_html( $row['batch_code'] ?? '-' ) . '</td>';
			echo '<td>' . esc_html( $row['phone'] ?? '-' ) . '</td>';
			echo '<td>' . esc_html( $row['email'] ?? '-' ) . '</td>';
			echo '<td>' . esc_html( $row['admission_date'] ?? '-' ) . '</td>';
			echo '<td>NPR ' . esc_html( number_format( (float) ( $row['total_fee'] ?? 0 ), 2 ) ) . '</td>';
			echo '<td>NPR ' . esc_html( number_format( (float) ( $row['total_paid'] ?? 0 ), 2 ) ) . '</td>';
			echo '<td>NPR ' . esc_html( number_format( $balance, 2 ) ) . '</td>';
			echo '<td><span class="badge badge-' . esc_attr( $status ) . '">' . esc_html( ucfirst( $status ) ) . '</span></td>';
			echo '</tr>';
		}

		echo '</tbody></table></body></html>';
		exit;
	}

	// -------------------------------------------------------------------------
	// STATS
	// -------------------------------------------------------------------------

	/**
	 * Return aggregate counts for the EMS dashboard.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_stats(): array {
		if ( ! advit_user_can( 'students', 'view' ) ) {
			return array();
		}

		global $wpdb;
		$table = $wpdb->prefix . 'advit_students';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results(
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			"SELECT status, course_slug, COUNT(*) AS cnt FROM `{$table}` GROUP BY status, course_slug",
			ARRAY_A
		);

		$stats = array(
			'total'       => 0,
			'active'      => 0,
			'inactive'    => 0,
			'completed'   => 0,
			'archived'    => 0,
			'by_course'   => array(),
		);

		if ( ! is_array( $rows ) ) {
			return $stats;
		}

		foreach ( $rows as $row ) {
			$cnt    = (int) $row['cnt'];
			$status = $row['status'];
			$course = $row['course_slug'];

			$stats['total'] += $cnt;

			if ( isset( $stats[ $status ] ) ) {
				$stats[ $status ] += $cnt;
			}

			if ( 'archived' !== $status ) {
				$stats['by_course'][ $course ] = ( $stats['by_course'][ $course ] ?? 0 ) + $cnt;
			}
		}

		return $stats;
	}

	/**
	 * Return the public total of enrolled students for homepage statistics.
	 *
	 * Archived records are excluded. This method intentionally has no admin
	 * capability check because it is read by the public theme.
	 */
	public static function get_public_enrolled_count(): int {
		global $wpdb;
		$table = $wpdb->prefix . 'advit_students';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$count = $wpdb->get_var(
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			"SELECT COUNT(*) FROM `{$table}` WHERE status <> 'archived'"
		);

		return max( 0, (int) $count );
	}

	// -------------------------------------------------------------------------
	// IMPORT CSV
	// -------------------------------------------------------------------------

	/**
	 * Parse a CSV file and batch-insert students via add_student().
	 *
	 * Expected CSV header row: full_name, dob, gender, phone, email, address,
	 * guardian_name, guardian_phone, course_slug, exam_type, target_score,
	 * target_country, batch_code, admission_date,
	 * course_start_date, course_end_date, assigned_teacher, total_fee, total_paid,
	 * status, remarks.
	 *
	 * @param string $file_path Absolute path to the uploaded CSV file.
	 * @return array{inserted: int, errors: string[]}
	 */
	public static function import_csv( string $file_path ): array {
		if ( ! advit_user_can( 'students', 'add' ) ) {
			return array( 'inserted' => 0, 'errors' => array( __( 'Permission denied.', 'advit-ems' ) ) );
		}

		$handle = fopen( $file_path, 'r' );
		if ( ! $handle ) {
			return array( 'inserted' => 0, 'errors' => array( __( 'Could not open CSV file.', 'advit-ems' ) ) );
		}

		$headers  = null;
		$inserted = 0;
		$errors   = array();
		$line_num = 0;

		while ( ( $row = fgetcsv( $handle ) ) !== false ) {
			++$line_num;

			if ( null === $headers ) {
				// Normalize header names.
				$headers = array_map( 'trim', array_map( 'strtolower', $row ) );
				// Strip BOM from first header.
				$headers[0] = ltrim( $headers[0], "\xEF\xBB\xBF" );
				continue;
			}

			if ( count( $row ) < count( $headers ) ) {
				$errors[] = sprintf( __( 'Line %d: too few columns, skipped.', 'advit-ems' ), $line_num );
				continue;
			}

			$data   = array_combine( $headers, array_slice( $row, 0, count( $headers ) ) );
			$result = self::add_student( $data );

			if ( is_wp_error( $result ) ) {
				$errors[] = sprintf( __( 'Line %d: %s', 'advit-ems' ), $line_num, $result->get_error_message() );
			} else {
				++$inserted;
			}
		}

		fclose( $handle );

		return array( 'inserted' => $inserted, 'errors' => $errors );
	}

	// -------------------------------------------------------------------------
	// GENERATE STUDENT CODE
	// -------------------------------------------------------------------------

	/**
	 * Generate the next sequential student code in ADV-YYYY-NNNN format.
	 *
	 * @return string
	 */
	public static function generate_student_code(): string {
		global $wpdb;
		$table = $wpdb->prefix . 'advit_students';
		$year  = (int) ( new DateTimeImmutable( 'now', new DateTimeZone( 'Asia/Kathmandu' ) ) )->format( 'Y' );
		$prefix = sprintf( 'ADV-%04d-', $year );

		// Find the highest sequence for this year.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$max = (string) $wpdb->get_var(
			$wpdb->prepare(
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				"SELECT student_code FROM `{$table}` WHERE student_code LIKE %s ORDER BY student_code DESC LIMIT 1",
				$prefix . '%'
			)
		);

		$next = 1;
		if ( '' !== $max ) {
			$parts = explode( '-', $max );
			$seq   = end( $parts );
			$next  = (int) $seq + 1;
		}

		return $prefix . str_pad( (string) $next, 4, '0', STR_PAD_LEFT );
	}

	// -------------------------------------------------------------------------
	// VALIDATION & SANITIZATION
	// -------------------------------------------------------------------------

	/**
	 * Validate and sanitize raw student input data.
	 *
	 * @param array<string, mixed> $data      Raw data array.
	 * @param bool                 $is_update When true, full_name and phone are not required.
	 * @return array<string, mixed>|WP_Error Sanitized flat array for DB insert/update, or error.
	 */
	private static function validate_and_sanitize( array $data, bool $is_update = false ): array|WP_Error {
		$errors = array();

		// Required fields.
		$full_name = sanitize_text_field( wp_unslash( $data['full_name'] ?? '' ) );
		$phone     = sanitize_text_field( wp_unslash( $data['phone'] ?? '' ) );
		$email     = sanitize_email( wp_unslash( $data['email'] ?? '' ) );

		if ( ! $is_update ) {
			if ( '' === $full_name ) {
				$errors[] = __( 'Full name is required.', 'advit-ems' );
			}
			if ( '' === $phone ) {
				$errors[] = __( 'Phone number is required.', 'advit-ems' );
			}
		}

		if ( '' !== $email && ! is_email( $email ) ) {
			$errors[] = __( 'Invalid email address.', 'advit-ems' );
		}

		$course_slug = sanitize_key( str_replace( '-', '_', (string) wp_unslash( $data['course_slug'] ?? $data['course'] ?? '' ) ) );
		if ( '' !== $course_slug && ! self::is_valid_course( $course_slug ) ) {
			$errors[] = __( 'Invalid course selection.', 'advit-ems' );
		}
		$exam_preferences = self::sanitize_exam_preferences( $data );
		if ( is_wp_error( $exam_preferences ) ) {
			$errors[] = $exam_preferences->get_error_message();
		} elseif ( '' !== $exam_preferences['exam_type'] ) {
			$course_slug = self::course_slug_for_exam_type( $exam_preferences['exam_type'] );
		}

		$status = sanitize_key( wp_unslash( $data['status'] ?? 'active' ) );
		if ( ! in_array( $status, self::STATUSES, true ) ) {
			$status = 'active';
		}

		$gender = sanitize_key( wp_unslash( $data['gender'] ?? '' ) );
		if ( ! in_array( $gender, array( '', 'male', 'female', 'other' ), true ) ) {
			$gender = '';
		}

		$total_fee  = max( 0.0, (float) ( $data['total_fee'] ?? 0 ) );
		$total_paid = max( 0.0, (float) ( $data['total_paid'] ?? 0 ) );
		$billing_mode = sanitize_key( wp_unslash( $data['billing_mode'] ?? 'free' ) );
		if ( ! in_array( $billing_mode, array( 'free', 'paid' ), true ) ) {
			$billing_mode = 'free';
		}

		if ( $total_paid > $total_fee && $total_fee > 0 ) {
			$errors[] = __( 'Amount paid cannot exceed total fee.', 'advit-ems' );
		}

		if ( ! empty( $errors ) ) {
			return new WP_Error( 'validation', implode( ' ', $errors ) );
		}

		// Sanitize optional date fields.
		$safe_date = static function ( string $val ): ?string {
			$val = trim( $val );
			if ( '' === $val ) {
				return null;
			}
			$dt = DateTimeImmutable::createFromFormat( 'Y-m-d', $val );
			return ( $dt && $dt->format( 'Y-m-d' ) === $val ) ? $val : null;
		};

		// Profile picture and documents.
		$profile_pic = (int) ( $data['profile_picture'] ?? 0 );

		$raw_docs = $data['documents'] ?? array();
		if ( is_string( $raw_docs ) ) {
			$raw_docs = maybe_unserialize( $raw_docs );
		}
		$documents = array();
		if ( is_array( $raw_docs ) ) {
			foreach ( $raw_docs as $doc_id ) {
				$doc_int = (int) $doc_id;
				if ( $doc_int > 0 ) {
					$documents[] = $doc_int;
				}
			}
		}

		return array(
			'full_name'         => $full_name,
			'dob'               => $safe_date( (string) ( $data['dob'] ?? $data['date_of_birth'] ?? '' ) ),
			'gender'            => $gender,
			'phone'             => $phone,
			'email'             => $email,
			'address'           => sanitize_textarea_field( wp_unslash( $data['address'] ?? '' ) ),
			'guardian_name'     => sanitize_text_field( wp_unslash( $data['guardian_name'] ?? '' ) ),
			'guardian_phone'    => sanitize_text_field( wp_unslash( $data['guardian_phone'] ?? '' ) ),
			'course_slug'       => $course_slug,
			'exam_type'         => is_wp_error( $exam_preferences ) ? '' : $exam_preferences['exam_type'],
			'target_score'      => is_wp_error( $exam_preferences ) ? '' : $exam_preferences['target_score'],
			'target_country'    => is_wp_error( $exam_preferences ) ? '' : $exam_preferences['target_country'],
			'exam_date'         => is_wp_error( $exam_preferences ) ? null : $exam_preferences['exam_date'],
			'batch_code'        => sanitize_text_field( wp_unslash( $data['batch_code'] ?? $data['batch'] ?? '' ) ),
			'admission_date'    => $safe_date( (string) ( $data['admission_date'] ?? '' ) ),
			'course_start_date' => $safe_date( (string) ( $data['course_start_date'] ?? '' ) ),
			'course_end_date'   => $safe_date( (string) ( $data['course_end_date'] ?? '' ) ),
			'assigned_teacher'  => sanitize_text_field( wp_unslash( $data['assigned_teacher'] ?? '' ) ),
			'total_fee'         => $total_fee,
			'total_paid'        => $total_paid,
			'billing_mode'      => $billing_mode,
			'status'            => $status,
			'profile_picture'   => $profile_pic > 0 ? $profile_pic : null,
			'documents'         => maybe_serialize( $documents ),
			'remarks'           => sanitize_textarea_field( wp_unslash( $data['remarks'] ?? '' ) ),
		);
	}

	/**
	 * Compute fee payment status badge key (paid/partial/unpaid).
	 *
	 * @param float|string $total_fee  Total fee.
	 * @param float|string $total_paid Amount paid.
	 * @return string 'paid'|'partial'|'unpaid'
	 */
	public static function fee_status( float|string $total_fee, float|string $total_paid ): string {
		$fee  = (float) $total_fee;
		$paid = (float) $total_paid;

		if ( $fee <= 0 ) {
			return 'paid';
		}
		if ( $paid <= 0 ) {
			return 'unpaid';
		}
		if ( $paid >= $fee ) {
			return 'paid';
		}
		return 'partial';
	}
}
