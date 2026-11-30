<?php
/**
 * Mock Test management class for ADVIT EMS.
 *
 * Handles CRUD for tests, questions, and attempts including auto-grading.
 *
 * @package Advit_EMS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Advit_Tests class.
 */
class Advit_Tests {

	/** @var string[] Allowed test types. */
	private const TYPES = array( 'IELTS Practice', 'PTE Practice', 'General', 'Mock Exam' );

	/** @var string[] Auto-gradeable question types. */
	private const AUTO_GRADE_TYPES = array( 'mcq', 'multiple_select', 'true_false', 'fill_blank' );

	// -------------------------------------------------------------------------
	// Tests CRUD
	// -------------------------------------------------------------------------

	/**
	 * Add a new mock test.
	 *
	 * @param string $title            Test title.
	 * @param string $type             Test type (IELTS Practice / PTE Practice / General / Mock Exam).
	 * @param string $course           Course slug.
	 * @param int    $duration_minutes Duration in minutes.
	 * @param float  $total_marks      Total marks.
	 * @param float  $pass_marks       Passing marks.
	 * @param string $instructions     Test instructions HTML/text.
	 * @param array  $questions        Optional array of question arrays to bulk-insert.
	 * @param bool   $is_active        Active status.
	 * @return int|false Inserted test ID or false on failure.
	 */
	public static function add_test(
		string $title,
		string $type,
		string $course,
		int    $duration_minutes,
		float  $total_marks,
		float  $pass_marks,
		string $instructions = '',
		array  $questions    = array(),
		bool   $is_active    = true
	): int|false {
		global $wpdb;

		if ( '' === trim( $title ) ) {
			return false;
		}

		if ( ! in_array( $type, self::TYPES, true ) ) {
			$type = 'General';
		}

		$now = current_time( 'mysql' );

		$inserted = $wpdb->insert(
			$wpdb->prefix . 'advit_tests',
			array(
				'title'            => sanitize_text_field( $title ),
				'type'             => sanitize_text_field( $type ),
				'course'           => sanitize_text_field( $course ),
				'duration_minutes' => max( 1, $duration_minutes ),
				'total_marks'      => max( 0, $total_marks ),
				'pass_marks'       => max( 0, $pass_marks ),
				'instructions'     => wp_kses_post( $instructions ),
				'is_active'        => $is_active ? 1 : 0,
				'created_by'       => get_current_user_id(),
				'created_at'       => $now,
			),
			array( '%s', '%s', '%s', '%d', '%f', '%f', '%s', '%d', '%d', '%s' )
		);

		if ( false === $inserted ) {
			return false;
		}

		$test_id = (int) $wpdb->insert_id;

		foreach ( $questions as $order => $q ) {
			self::save_question(
				$test_id,
				(string) ( $q['question_text'] ?? '' ),
				(string) ( $q['type'] ?? 'mcq' ),
				(array)  ( $q['options'] ?? array() ),
				         ( $q['correct_answer'] ?? null ),
				(float)  ( $q['marks'] ?? 1 ),
				(int)    ( $q['order_no'] ?? $order + 1 ),
				(string) ( $q['explanation'] ?? '' )
			);
		}

		return $test_id;
	}

	/**
	 * Get list of tests with optional filters.
	 *
	 * @param array{course?:string, type?:string, is_active?:bool|null, search?:string,
	 *              per_page?:int, offset?:int, orderby?:string, order?:string} $args Filter args.
	 * @return array<int,object>
	 */
	public static function get_tests( array $args = array() ): array {
		global $wpdb;

		$table = $wpdb->prefix . 'advit_tests';
		$where = array( '1=1' );
		$vals  = array();

		if ( ! empty( $args['course'] ) ) {
			$where[] = 'course = %s';
			$vals[]  = sanitize_text_field( $args['course'] );
		}

		if ( ! empty( $args['type'] ) ) {
			$where[] = 'type = %s';
			$vals[]  = sanitize_text_field( $args['type'] );
		}

		if ( isset( $args['is_active'] ) && is_bool( $args['is_active'] ) ) {
			$where[] = 'is_active = %d';
			$vals[]  = $args['is_active'] ? 1 : 0;
		}

		if ( ! empty( $args['search'] ) ) {
			$where[] = 'title LIKE %s';
			$vals[]  = '%' . $wpdb->esc_like( sanitize_text_field( $args['search'] ) ) . '%';
		}

		$per_page = max( 1, (int) ( $args['per_page'] ?? 50 ) );
		$offset   = max( 0, (int) ( $args['offset'] ?? 0 ) );

		$allowed_orderby = array( 'id', 'title', 'type', 'course', 'created_at' );
		$orderby = in_array( $args['orderby'] ?? 'created_at', $allowed_orderby, true )
			? ( $args['orderby'] ?? 'created_at' )
			: 'created_at';
		$order   = strtoupper( $args['order'] ?? 'DESC' ) === 'ASC' ? 'ASC' : 'DESC';

		$where_sql = implode( ' AND ', $where );

		if ( ! empty( $vals ) ) {
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$query = $wpdb->prepare(
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				"SELECT t.*,
					(SELECT COUNT(*) FROM {$wpdb->prefix}advit_questions q WHERE q.test_id = t.id) AS question_count,
					(SELECT COUNT(*) FROM {$wpdb->prefix}advit_test_attempts a WHERE a.test_id = t.id) AS attempt_count,
					(SELECT ROUND(AVG(CASE WHEN a2.pass_fail = 'pass' THEN 100 ELSE 0 END),1)
					 FROM {$wpdb->prefix}advit_test_attempts a2 WHERE a2.test_id = t.id) AS pass_rate
				FROM {$table} t
				WHERE {$where_sql}
				ORDER BY {$orderby} {$order}
				LIMIT %d OFFSET %d",
				array_merge( $vals, array( $per_page, $offset ) )
			);
		} else {
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
			$query = $wpdb->prepare(
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				"SELECT t.*,
					(SELECT COUNT(*) FROM {$wpdb->prefix}advit_questions q WHERE q.test_id = t.id) AS question_count,
					(SELECT COUNT(*) FROM {$wpdb->prefix}advit_test_attempts a WHERE a.test_id = t.id) AS attempt_count,
					(SELECT ROUND(AVG(CASE WHEN a2.pass_fail = 'pass' THEN 100 ELSE 0 END),1)
					 FROM {$wpdb->prefix}advit_test_attempts a2 WHERE a2.test_id = t.id) AS pass_rate
				FROM {$table} t
				WHERE {$where_sql}
				ORDER BY {$orderby} {$order}
				LIMIT %d OFFSET %d",
				$per_page,
				$offset
			);
		}

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		return $wpdb->get_results( $query );
	}

	/**
	 * Get a single test with its questions.
	 *
	 * @param int $id Test ID.
	 * @return object|null
	 */
	public static function get_test( int $id ): ?object {
		global $wpdb;

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$test = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$wpdb->prefix}advit_tests WHERE id = %d",
				$id
			)
		);

		if ( ! $test ) {
			return null;
		}

		$test->questions = self::get_questions( $id );

		return $test;
	}

	/**
	 * Update an existing test.
	 *
	 * @param int   $id   Test ID.
	 * @param array $data Columns to update.
	 * @return bool
	 */
	public static function update_test( int $id, array $data ): bool {
		global $wpdb;

		$allowed = array(
			'title', 'type', 'course', 'duration_minutes', 'total_marks',
			'pass_marks', 'instructions', 'is_active',
		);

		$update = array();
		$format = array();

		foreach ( $allowed as $key ) {
			if ( ! array_key_exists( $key, $data ) ) {
				continue;
			}
			$update[ $key ] = match ( $key ) {
				'title'            => sanitize_text_field( (string) $data[ $key ] ),
				'type'             => sanitize_text_field( (string) $data[ $key ] ),
				'course'           => sanitize_text_field( (string) $data[ $key ] ),
				'instructions'     => wp_kses_post( (string) $data[ $key ] ),
				'duration_minutes' => max( 1, (int) $data[ $key ] ),
				'is_active'        => (bool) $data[ $key ] ? 1 : 0,
				default            => max( 0, (float) $data[ $key ] ),
			};
			$format[ $key ] = match ( $key ) {
				'duration_minutes', 'is_active' => '%d',
				'total_marks', 'pass_marks'     => '%f',
				default                         => '%s',
			};
		}

		if ( empty( $update ) ) {
			return false;
		}

		return false !== $wpdb->update(
			$wpdb->prefix . 'advit_tests',
			$update,
			array( 'id' => $id ),
			array_values( $format ),
			array( '%d' )
		);
	}

	/**
	 * Delete a test and all its questions / attempts.
	 *
	 * @param int $id Test ID.
	 * @return bool
	 */
	public static function delete_test( int $id ): bool {
		global $wpdb;

		$wpdb->delete( $wpdb->prefix . 'advit_questions', array( 'test_id' => $id ), array( '%d' ) );
		$wpdb->delete( $wpdb->prefix . 'advit_test_attempts', array( 'test_id' => $id ), array( '%d' ) );

		return false !== $wpdb->delete( $wpdb->prefix . 'advit_tests', array( 'id' => $id ), array( '%d' ) );
	}

	// -------------------------------------------------------------------------
	// Questions CRUD
	// -------------------------------------------------------------------------

	/**
	 * Save (insert or update) a question for a test.
	 *
	 * @param int    $test_id        Parent test ID.
	 * @param string $question_text  Question HTML/text.
	 * @param string $type           Question type (mcq|multiple_select|true_false|fill_blank|short_answer).
	 * @param array  $options        Answer options array (for MCQ/multi).
	 * @param mixed  $correct_answer Correct answer(s) — scalar or array.
	 * @param float  $marks          Marks for this question.
	 * @param int    $order_no       Display order.
	 * @param string $explanation    Optional explanation shown after grading.
	 * @param int    $question_id    Existing question ID to update (0 = insert).
	 * @return int|false Question ID or false.
	 */
	public static function save_question(
		int    $test_id,
		string $question_text,
		string $type           = 'mcq',
		array  $options        = array(),
		mixed  $correct_answer = null,
		float  $marks          = 1.0,
		int    $order_no       = 0,
		string $explanation    = '',
		int    $question_id    = 0
	): int|false {
		global $wpdb;

		$allowed_types = array( 'mcq', 'multiple_select', 'true_false', 'fill_blank', 'short_answer' );
		if ( ! in_array( $type, $allowed_types, true ) ) {
			$type = 'mcq';
		}

		$data = array(
			'test_id'        => $test_id,
			'question_text'  => wp_kses_post( $question_text ),
			'question_type'  => $type,
			'options'        => wp_json_encode( array_values( $options ) ),
			'correct_answer' => wp_json_encode( $correct_answer ),
			'marks'          => max( 0, $marks ),
			'order_no'       => max( 0, $order_no ),
			'explanation'    => sanitize_textarea_field( $explanation ),
			'created_at'     => current_time( 'mysql' ),
		);

		$format = array( '%d', '%s', '%s', '%s', '%s', '%f', '%d', '%s', '%s' );

		if ( $question_id > 0 ) {
			unset( $data['created_at'], $data['test_id'] );
			array_pop( $format );
			array_shift( $format );

			$updated = $wpdb->update(
				$wpdb->prefix . 'advit_questions',
				$data,
				array( 'id' => $question_id ),
				$format,
				array( '%d' )
			);

			return false !== $updated ? $question_id : false;
		}

		$inserted = $wpdb->insert( $wpdb->prefix . 'advit_questions', $data, $format );

		return false !== $inserted ? (int) $wpdb->insert_id : false;
	}

	/**
	 * Get questions for a test ordered by order_no.
	 *
	 * @param int $test_id Test ID.
	 * @return array<int,object>
	 */
	public static function get_questions( int $test_id ): array {
		global $wpdb;

		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$wpdb->prefix}advit_questions WHERE test_id = %d ORDER BY order_no ASC, id ASC",
				$test_id
			)
		);

		foreach ( $rows as $row ) {
			$row->options        = json_decode( (string) $row->options, true ) ?? array();
			$row->correct_answer = json_decode( (string) $row->correct_answer, true );
		}

		return $rows;
	}

	/**
	 * Delete a single question.
	 *
	 * @param int $question_id Question ID.
	 * @return bool
	 */
	public static function delete_question( int $question_id ): bool {
		global $wpdb;

		return false !== $wpdb->delete(
			$wpdb->prefix . 'advit_questions',
			array( 'id' => $question_id ),
			array( '%d' )
		);
	}

	/**
	 * Reorder questions for a test.
	 *
	 * @param int   $test_id    Test ID.
	 * @param int[] $ordered_ids Array of question IDs in desired order.
	 * @return void
	 */
	public static function reorder_questions( int $test_id, array $ordered_ids ): void {
		global $wpdb;

		foreach ( $ordered_ids as $order => $q_id ) {
			$wpdb->update(
				$wpdb->prefix . 'advit_questions',
				array( 'order_no' => $order + 1 ),
				array( 'id' => (int) $q_id, 'test_id' => $test_id ),
				array( '%d' ),
				array( '%d', '%d' )
			);
		}
	}

	// -------------------------------------------------------------------------
	// Attempts & Grading
	// -------------------------------------------------------------------------

	/**
	 * Submit a completed test attempt and auto-grade eligible question types.
	 *
	 * @param int   $test_id    Test ID.
	 * @param int   $student_id Student record ID.
	 * @param array $answers    Map of question_id => submitted_answer.
	 * @param int   $attempt_id Existing attempt ID (0 to create new).
	 * @return array{attempt_id:int, score:float, total_marks:float, pass_fail:string, pending_manual:bool}
	 */
	public static function submit_test(
		int   $test_id,
		int   $student_id,
		array $answers,
		int   $attempt_id = 0
	): array {
		global $wpdb;

		$test = self::get_test( $test_id );
		if ( ! $test ) {
			return array( 'error' => 'Test not found.' );
		}

		$now          = current_time( 'mysql' );
		$score        = 0.0;
		$pending_manual = false;
		$graded_answers = array();

		foreach ( $test->questions as $q ) {
			$q_id      = (int) $q->id;
			$submitted = $answers[ $q_id ] ?? null;
			$is_auto   = in_array( $q->question_type, self::AUTO_GRADE_TYPES, true );
			$earned    = 0.0;
			$correct   = false;

			if ( null !== $submitted && $is_auto ) {
				$correct = self::check_answer( $q, $submitted );
				$earned  = $correct ? (float) $q->marks : 0.0;
			} elseif ( ! $is_auto ) {
				$pending_manual = true;
				$earned = 0.0; // Will be set by manual grader.
			}

			$score += $earned;

			$graded_answers[ $q_id ] = array(
				'submitted' => $submitted,
				'earned'    => $earned,
				'correct'   => $is_auto ? $correct : null,
			);
		}

		$pass_fail = $score >= (float) $test->pass_marks ? 'pass' : 'fail';

		if ( $attempt_id > 0 ) {
			$wpdb->update(
				$wpdb->prefix . 'advit_test_attempts',
				array(
					'submitted_at' => $now,
					'score'        => $score,
					'total_marks'  => (float) $test->total_marks,
					'pass_fail'    => $pass_fail,
					'answers'      => wp_json_encode( $graded_answers ),
				),
				array( 'id' => $attempt_id ),
				array( '%s', '%f', '%f', '%s', '%s' ),
				array( '%d' )
			);
		} else {
			$wpdb->insert(
				$wpdb->prefix . 'advit_test_attempts',
				array(
					'test_id'      => $test_id,
					'student_id'   => $student_id,
					'started_at'   => $now,
					'submitted_at' => $now,
					'score'        => $score,
					'total_marks'  => (float) $test->total_marks,
					'pass_fail'    => $pass_fail,
					'answers'      => wp_json_encode( $graded_answers ),
					'created_at'   => $now,
				),
				array( '%d', '%d', '%s', '%s', '%f', '%f', '%s', '%s', '%s' )
			);
			$attempt_id = (int) $wpdb->insert_id;
		}

		return array(
			'attempt_id'     => $attempt_id,
			'score'          => $score,
			'total_marks'    => (float) $test->total_marks,
			'pass_fail'      => $pass_fail,
			'pending_manual' => $pending_manual,
		);
	}

	/**
	 * Check whether a submitted answer is correct for a question.
	 *
	 * @param object $question  Question row (with decoded options/correct_answer).
	 * @param mixed  $submitted Student's submitted answer.
	 * @return bool
	 */
	private static function check_answer( object $question, mixed $submitted ): bool {
		$correct = $question->correct_answer;

		return match ( $question->question_type ) {
			'mcq', 'true_false' => (string) $submitted === (string) $correct,
			'multiple_select'   => (
				is_array( $submitted ) && is_array( $correct ) &&
				count( array_diff( $submitted, $correct ) ) === 0 &&
				count( array_diff( $correct, $submitted ) ) === 0
			),
			'fill_blank'        => mb_strtolower( trim( (string) $submitted ) )
								   === mb_strtolower( trim( (string) $correct ) ),
			default             => false,
		};
	}

	/**
	 * Get all test attempts by a student, optionally filtered to one test.
	 *
	 * @param int $student_id Student record ID.
	 * @param int $test_id    Test ID (0 = all tests).
	 * @return array<int,object>
	 */
	public static function get_student_attempts( int $student_id, int $test_id = 0 ): array {
		global $wpdb;

		if ( $test_id > 0 ) {
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT a.*, t.title AS test_title, t.total_marks AS test_total_marks, t.pass_marks AS test_pass_marks, t.duration_minutes
					FROM {$wpdb->prefix}advit_test_attempts a
					LEFT JOIN {$wpdb->prefix}advit_tests t ON t.id = a.test_id
					WHERE a.student_id = %d AND a.test_id = %d
					ORDER BY a.created_at DESC",
					$student_id,
					$test_id
				)
			);
		} else {
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT a.*, t.title AS test_title, t.total_marks AS test_total_marks, t.pass_marks AS test_pass_marks, t.duration_minutes
					FROM {$wpdb->prefix}advit_test_attempts a
					LEFT JOIN {$wpdb->prefix}advit_tests t ON t.id = a.test_id
					WHERE a.student_id = %d
					ORDER BY a.created_at DESC",
					$student_id
				)
			);
		}

		foreach ( $rows as $row ) {
			$row->answers = json_decode( (string) $row->answers, true ) ?? array();
		}

		return $rows;
	}

	/**
	 * Get all attempts for a test with aggregated stats.
	 *
	 * @param int $test_id Test ID.
	 * @return array{attempts:array, avg_score:float, pass_rate:float, total:int}
	 */
	public static function get_test_results( int $test_id ): array {
		global $wpdb;

		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT a.*,
					s.full_name AS student_name,
					s.student_code,
					TIMESTAMPDIFF(SECOND, a.started_at, a.submitted_at) AS time_taken_seconds
				FROM {$wpdb->prefix}advit_test_attempts a
				LEFT JOIN {$wpdb->prefix}advit_students s ON s.id = a.student_id
				WHERE a.test_id = %d
				ORDER BY a.created_at DESC",
				$test_id
			)
		);

		$total     = count( $rows );
		$pass_count = 0;
		$score_sum  = 0.0;

		foreach ( $rows as $row ) {
			$row->answers = json_decode( (string) $row->answers, true ) ?? array();
			if ( 'pass' === $row->pass_fail ) {
				++$pass_count;
			}
			$score_sum += (float) $row->score;
		}

		return array(
			'attempts'  => $rows,
			'avg_score' => $total > 0 ? round( $score_sum / $total, 2 ) : 0.0,
			'pass_rate' => $total > 0 ? round( $pass_count / $total * 100, 1 ) : 0.0,
			'total'     => $total,
		);
	}

	/**
	 * Manually grade a short-answer response.
	 *
	 * @param int   $attempt_id  Attempt ID.
	 * @param int   $question_id Question ID.
	 * @param float $marks_given Marks awarded.
	 * @param int   $grader_id   WP user ID of grader.
	 * @return bool
	 */
	public static function manual_grade( int $attempt_id, int $question_id, float $marks_given, int $grader_id = 0 ): bool {
		global $wpdb;

		$attempt = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$wpdb->prefix}advit_test_attempts WHERE id = %d",
				$attempt_id
			)
		);

		if ( ! $attempt ) {
			return false;
		}

		$answers = json_decode( (string) $attempt->answers, true ) ?? array();

		if ( ! isset( $answers[ $question_id ] ) ) {
			return false;
		}

		// Find max marks for this question.
		$question = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT marks FROM {$wpdb->prefix}advit_questions WHERE id = %d",
				$question_id
			)
		);

		$max_marks  = $question ? (float) $question->marks : 0;
		$marks_given = min( $marks_given, $max_marks );

		$old_earned = (float) ( $answers[ $question_id ]['earned'] ?? 0 );
		$answers[ $question_id ]['earned']  = $marks_given;
		$answers[ $question_id ]['graded']  = true;

		$new_score = (float) $attempt->score - $old_earned + $marks_given;

		$test = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT pass_marks FROM {$wpdb->prefix}advit_tests WHERE id = %d",
				(int) $attempt->test_id
			)
		);

		$pass_fail = ( $test && $new_score >= (float) $test->pass_marks ) ? 'pass' : 'fail';

		return false !== $wpdb->update(
			$wpdb->prefix . 'advit_test_attempts',
			array(
				'score'      => $new_score,
				'pass_fail'  => $pass_fail,
				'answers'    => wp_json_encode( $answers ),
				'graded_by'  => $grader_id > 0 ? $grader_id : get_current_user_id(),
				'graded_at'  => current_time( 'mysql' ),
			),
			array( 'id' => $attempt_id ),
			array( '%f', '%s', '%s', '%d', '%s' ),
			array( '%d' )
		);
	}
}
