<?php
/**
 * Database installer and migration handler for ADVIT EMS.
 *
 * @package Advit_EMS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Installs custom tables, roles, and migrates initial website settings.
 */
class Advit_Install {

	/**
	 * Run on plugin activation.
	 *
	 * @return void
	 */
	public static function activate(): void {
		self::create_tables();
		Advit_Roles::register_roles();
		Advit_CPT::register_post_types();
		Advit_Website_Store::maybe_migrate_legacy_customizer();
		update_option( 'advit_ems_db_version', ADVIT_EMS_DB_VERSION, false );
		flush_rewrite_rules();
	}

	/**
	 * Run on plugin deactivation.
	 *
	 * @return void
	 */
	public static function deactivate(): void {
		flush_rewrite_rules();
	}

	/**
	 * Create custom database tables via dbDelta.
	 *
	 * @return void
	 */
	public static function create_tables(): void {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset_collate = $wpdb->get_charset_collate();

		$students_table  = $wpdb->prefix . 'advit_students';
		$staff_table     = $wpdb->prefix . 'advit_staff';
		$inquiries_table = $wpdb->prefix . 'advit_inquiries';
		$audit_table     = $wpdb->prefix . 'advit_audit_logs';

		$sql_students = "CREATE TABLE {$students_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			user_id bigint(20) unsigned DEFAULT NULL,
			student_code varchar(32) NOT NULL,
			full_name varchar(160) NOT NULL,
			dob date DEFAULT NULL,
			gender varchar(20) DEFAULT '',
			phone varchar(40) NOT NULL DEFAULT '',
			email varchar(160) NOT NULL DEFAULT '',
			address text,
			guardian_name varchar(160) DEFAULT '',
			guardian_phone varchar(40) DEFAULT '',
			course_slug varchar(64) NOT NULL DEFAULT '',
			exam_type varchar(40) NOT NULL DEFAULT '',
			target_score varchar(40) NOT NULL DEFAULT '',
			target_country varchar(100) NOT NULL DEFAULT '',
			batch_code varchar(64) DEFAULT '',
			admission_date date DEFAULT NULL,
			course_start_date date DEFAULT NULL,
			course_end_date date DEFAULT NULL,
			assigned_teacher varchar(160) DEFAULT '',
			profile_picture bigint(20) unsigned DEFAULT NULL,
			documents longtext,
			total_fee decimal(12,2) NOT NULL DEFAULT 0.00,
			total_paid decimal(12,2) NOT NULL DEFAULT 0.00,
			billing_mode varchar(12) NOT NULL DEFAULT 'free',
			status varchar(32) NOT NULL DEFAULT 'active',
			archived tinyint(1) NOT NULL DEFAULT 0,
			remarks text,
			created_at datetime NOT NULL,
			updated_at datetime NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY student_code (student_code),
			KEY user_id (user_id),
			KEY course_slug (course_slug),
			KEY status (status)
		) {$charset_collate};";

		$sql_staff = "CREATE TABLE {$staff_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			user_id bigint(20) unsigned NOT NULL,
			staff_code varchar(32) NOT NULL,
			role_slug varchar(64) NOT NULL DEFAULT 'advit_staff_admin',
			designation varchar(120) DEFAULT '',
			phone varchar(40) DEFAULT '',
			is_active tinyint(1) NOT NULL DEFAULT 1,
			created_at datetime NOT NULL,
			updated_at datetime NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY user_id (user_id),
			UNIQUE KEY staff_code (staff_code),
			KEY role_slug (role_slug)
		) {$charset_collate};";

		$sql_inquiries = "CREATE TABLE {$inquiries_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			inquiry_type varchar(32) NOT NULL DEFAULT 'inquiry',
			full_name varchar(160) NOT NULL,
			email varchar(160) NOT NULL DEFAULT '',
			phone varchar(40) NOT NULL DEFAULT '',
			course_interest varchar(80) NOT NULL DEFAULT '',
			target_country varchar(80) NOT NULL DEFAULT '',
			preferred_mode varchar(40) NOT NULL DEFAULT '',
			message text,
			source_page varchar(120) DEFAULT '',
			status varchar(32) NOT NULL DEFAULT 'new',
			ip_hash varchar(64) DEFAULT '',
			created_at datetime NOT NULL,
			updated_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY inquiry_type (inquiry_type),
			KEY status (status),
			KEY created_at (created_at)
		) {$charset_collate};";

		$sql_audit = "CREATE TABLE {$audit_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			actor_id bigint(20) unsigned NOT NULL DEFAULT 0,
			module varchar(64) NOT NULL,
			action varchar(64) NOT NULL,
			object_id bigint(20) unsigned NOT NULL DEFAULT 0,
			diff_json longtext,
			ip_hash varchar(64) DEFAULT '',
			prev_hash char(64) NOT NULL,
			entry_hash char(64) NOT NULL,
			created_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY module_action (module, action),
			KEY actor_id (actor_id),
			KEY created_at (created_at)
		) {$charset_collate};";

		$payments_table    = $wpdb->prefix . 'advit_payments';
		$expenses_table    = $wpdb->prefix . 'advit_expenses';
		$batches_table     = $wpdb->prefix . 'advit_batches';
		$attendance_table  = $wpdb->prefix . 'advit_attendance';
		$visits_table     = $wpdb->prefix . 'advit_frontdesk_visits';
		$booking_events_table = $wpdb->prefix . 'advit_booking_events';
		$event_bookings_table = $wpdb->prefix . 'advit_event_bookings';
		$learning_tasks_table = $wpdb->prefix . 'advit_learning_tasks';
		$task_progress_table = $wpdb->prefix . 'advit_task_progress';
		$calendar_events_table = $wpdb->prefix . 'advit_calendar_events';
		$tests_table       = $wpdb->prefix . 'advit_tests';
		$questions_table   = $wpdb->prefix . 'advit_questions';
		$attempts_table    = $wpdb->prefix . 'advit_test_attempts';
		$payment_submissions_table = $wpdb->prefix . 'advit_payment_submissions';
		$vouchers_table = $wpdb->prefix . 'advit_vouchers';
		$voucher_orders_table = $wpdb->prefix . 'advit_voucher_orders';
		$voucher_codes_table = $wpdb->prefix . 'advit_voucher_issued_codes';

		$sql_payments = "CREATE TABLE {$payments_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			student_id bigint(20) unsigned NOT NULL,
			amount decimal(12,2) NOT NULL,
			payment_method varchar(32) NOT NULL,
			payment_date date NOT NULL,
			receipt_number varchar(64) NOT NULL,
			note text,
			recorded_by bigint(20) unsigned NOT NULL DEFAULT 0,
			status varchar(32) NOT NULL DEFAULT 'pending',
			created_at datetime NOT NULL,
			PRIMARY KEY (id),
			UNIQUE KEY receipt_number (receipt_number),
			KEY student_id (student_id),
			KEY payment_date (payment_date),
			KEY status (status)
		) {$charset_collate};";

		$sql_payment_submissions = "CREATE TABLE {$payment_submissions_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			student_id bigint(20) unsigned NOT NULL,
			amount decimal(12,2) NOT NULL,
			transaction_reference varchar(120) NOT NULL,
			status varchar(20) NOT NULL DEFAULT 'pending',
			payment_id bigint(20) unsigned DEFAULT NULL,
			submitted_by bigint(20) unsigned NOT NULL,
			submitted_at datetime NOT NULL,
			reviewed_by bigint(20) unsigned NOT NULL DEFAULT 0,
			reviewed_at datetime DEFAULT NULL,
			PRIMARY KEY (id),
			UNIQUE KEY transaction_reference (transaction_reference),
			KEY student_status (student_id,status),
			KEY submitted_at (submitted_at)
		) {$charset_collate};";

		$sql_vouchers = "CREATE TABLE {$vouchers_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			title varchar(160) NOT NULL,
			description text,
			price decimal(12,2) NOT NULL,
			stock int(11) NOT NULL DEFAULT 0,
			is_active tinyint(1) NOT NULL DEFAULT 1,
			created_by bigint(20) unsigned NOT NULL,
			created_at datetime NOT NULL,
			updated_at datetime NOT NULL,
			PRIMARY KEY (id),
			KEY is_active_stock (is_active,stock)
		) {$charset_collate};";

		$sql_voucher_orders = "CREATE TABLE {$voucher_orders_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			voucher_id bigint(20) unsigned NOT NULL,
			user_id bigint(20) unsigned NOT NULL,
			student_id bigint(20) unsigned NOT NULL,
			quantity int(11) NOT NULL,
			unit_price decimal(12,2) NOT NULL,
			total_amount decimal(12,2) NOT NULL,
			transaction_reference varchar(120) NOT NULL,
			status varchar(20) NOT NULL DEFAULT 'pending',
			issued_codes longtext,
			submitted_at datetime NOT NULL,
			reviewed_by bigint(20) unsigned NOT NULL DEFAULT 0,
			reviewed_at datetime DEFAULT NULL,
			PRIMARY KEY (id),
			UNIQUE KEY transaction_reference (transaction_reference),
			KEY voucher_status (voucher_id,status),
			KEY user_id (user_id)
		) {$charset_collate};";

		$sql_voucher_codes = "CREATE TABLE {$voucher_codes_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			order_id bigint(20) unsigned NOT NULL,
			code varchar(120) NOT NULL,
			created_at datetime NOT NULL,
			PRIMARY KEY (id),
			UNIQUE KEY code (code),
			KEY order_id (order_id)
		) {$charset_collate};";

		$sql_expenses = "CREATE TABLE {$expenses_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			title varchar(160) NOT NULL,
			category varchar(64) NOT NULL,
			amount decimal(12,2) NOT NULL,
			expense_date date NOT NULL,
			payment_method varchar(32) NOT NULL,
			paid_to varchar(160) DEFAULT '',
			description text,
			voucher_number varchar(64) DEFAULT '',
			attachment_id bigint(20) unsigned DEFAULT 0,
			added_by bigint(20) unsigned NOT NULL,
			status varchar(32) NOT NULL DEFAULT 'approved',
			voided tinyint(1) NOT NULL DEFAULT 0,
			created_at datetime NOT NULL,
			updated_at datetime NOT NULL,
			PRIMARY KEY (id),
			KEY category (category),
			KEY expense_date (expense_date),
			KEY status (status)
		) {$charset_collate};";

		$sql_batches = "CREATE TABLE {$batches_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			name varchar(160) NOT NULL,
			course_slug varchar(64) NOT NULL,
			teacher_id bigint(20) unsigned DEFAULT NULL,
			class_days varchar(100) NOT NULL DEFAULT '',
			start_time time DEFAULT NULL,
			end_time time DEFAULT NULL,
			start_date date DEFAULT NULL,
			end_date date DEFAULT NULL,
			delivery_mode varchar(20) NOT NULL DEFAULT 'classroom',
			join_url text,
			location varchar(255) NOT NULL DEFAULT '',
			is_demo tinyint(1) NOT NULL DEFAULT 0,
			capacity int(11) NOT NULL DEFAULT 30,
			status varchar(32) NOT NULL DEFAULT 'active',
			created_at datetime NOT NULL,
			updated_at datetime NOT NULL,
			PRIMARY KEY (id),
			KEY course_slug (course_slug),
			KEY teacher_id (teacher_id),
			KEY status (status)
		) {$charset_collate};";

		$class_requests_table = $wpdb->prefix . 'advit_class_enrollment_requests';
		$sql_class_requests = "CREATE TABLE {$class_requests_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			student_id bigint(20) unsigned NOT NULL,
			batch_id bigint(20) unsigned NOT NULL,
			requested_start_date date NOT NULL,
			status varchar(20) NOT NULL DEFAULT 'pending',
			reviewed_by bigint(20) unsigned DEFAULT NULL,
			reviewed_at datetime DEFAULT NULL,
			created_at datetime NOT NULL,
			updated_at datetime NOT NULL,
			PRIMARY KEY (id),
			UNIQUE KEY student_batch (student_id,batch_id),
			KEY batch_status (batch_id,status),
			KEY status (status)
		) {$charset_collate};";

		$sql_visits = "CREATE TABLE {$visits_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			visit_date date NOT NULL,
			visit_time time NOT NULL,
			full_name varchar(160) NOT NULL,
			email varchar(160) NOT NULL DEFAULT '',
			phone varchar(40) NOT NULL DEFAULT '',
			purpose varchar(160) NOT NULL DEFAULT '',
			status varchar(20) NOT NULL DEFAULT 'scheduled',
			created_by bigint(20) unsigned NOT NULL DEFAULT 0,
			booking_source varchar(24) NOT NULL DEFAULT 'staff',
			created_at datetime NOT NULL,
			PRIMARY KEY (id),
			KEY visit_date_time (visit_date,visit_time),
			KEY status (status)
		) {$charset_collate};";

		$sql_booking_events = "CREATE TABLE {$booking_events_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			event_type varchar(24) NOT NULL,
			title varchar(160) NOT NULL,
			description text,
			event_date date NOT NULL,
			start_time time NOT NULL,
			end_time time NOT NULL,
			fee decimal(12,2) NOT NULL DEFAULT 0.00,
			capacity smallint(5) unsigned NOT NULL DEFAULT 20,
			status varchar(20) NOT NULL DEFAULT 'draft',
			is_demo tinyint(1) NOT NULL DEFAULT 0,
			created_by bigint(20) unsigned NOT NULL DEFAULT 0,
			created_at datetime NOT NULL,
			updated_at datetime NOT NULL,
			PRIMARY KEY (id),
			KEY type_date_status (event_type,event_date,status),
			KEY is_demo (is_demo)
		) {$charset_collate};";

		$sql_event_bookings = "CREATE TABLE {$event_bookings_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			event_id bigint(20) unsigned NOT NULL,
			event_type varchar(24) NOT NULL,
			full_name varchar(160) NOT NULL,
			email varchar(160) NOT NULL,
			phone varchar(40) NOT NULL DEFAULT '',
			message text,
			amount_due decimal(12,2) NOT NULL DEFAULT 0.00,
			status varchar(20) NOT NULL DEFAULT 'pending',
			payment_status varchar(20) NOT NULL DEFAULT 'pending',
			created_at datetime NOT NULL,
			updated_at datetime NOT NULL,
			PRIMARY KEY (id),
			UNIQUE KEY event_email (event_id,email),
			KEY event_status (event_id,status),
			KEY booking_type_status (event_type,status),
			KEY created_at (created_at)
		) {$charset_collate};";

		$sql_learning_tasks = "CREATE TABLE {$learning_tasks_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			batch_code varchar(64) NOT NULL,
			course_slug varchar(64) NOT NULL,
			module_slug varchar(32) NOT NULL,
			title varchar(200) NOT NULL,
			description text,
			due_at datetime DEFAULT NULL,
			assigned_by bigint(20) unsigned NOT NULL,
			created_at datetime NOT NULL,
			PRIMARY KEY (id),
			KEY batch_due (batch_code,due_at),
			KEY course_module (course_slug,module_slug)
		) {$charset_collate};";

		$sql_task_progress = "CREATE TABLE {$task_progress_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			task_id bigint(20) unsigned NOT NULL,
			student_id bigint(20) unsigned NOT NULL,
			status varchar(20) NOT NULL DEFAULT 'pending',
			completed_at datetime DEFAULT NULL,
			updated_at datetime NOT NULL,
			PRIMARY KEY (id),
			UNIQUE KEY task_student (task_id,student_id),
			KEY student_status (student_id,status)
		) {$charset_collate};";

		$sql_calendar_events = "CREATE TABLE {$calendar_events_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			batch_code varchar(64) NOT NULL,
			course_slug varchar(64) NOT NULL,
			event_type varchar(32) NOT NULL DEFAULT 'class',
			title varchar(200) NOT NULL,
			description text,
			starts_at datetime NOT NULL,
			ends_at datetime DEFAULT NULL,
			created_by bigint(20) unsigned NOT NULL,
			created_at datetime NOT NULL,
			PRIMARY KEY (id),
			KEY batch_start (batch_code,starts_at),
			KEY event_type (event_type)
		) {$charset_collate};";

		$sql_attendance = "CREATE TABLE {$attendance_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			student_id bigint(20) unsigned NOT NULL,
			batch_id bigint(20) unsigned NOT NULL,
			attendance_date date NOT NULL,
			status varchar(20) NOT NULL,
			marked_by bigint(20) unsigned NOT NULL,
			note text,
			created_at datetime NOT NULL,
			PRIMARY KEY (id),
			UNIQUE KEY student_batch_date (student_id,batch_id,attendance_date),
			KEY batch_date (batch_id,attendance_date),
			KEY status (status)
		) {$charset_collate};";

		$sql_tests = "CREATE TABLE {$tests_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			title varchar(200) NOT NULL,
			type varchar(64) NOT NULL,
			course varchar(64) NOT NULL,
			duration_minutes int(11) NOT NULL DEFAULT 60,
			total_marks decimal(8,2) NOT NULL DEFAULT 0,
			pass_marks decimal(8,2) NOT NULL DEFAULT 0,
			instructions text,
			is_active tinyint(1) NOT NULL DEFAULT 1,
			created_by bigint(20) unsigned NOT NULL,
			created_at datetime NOT NULL,
			PRIMARY KEY (id),
			KEY course (course),
			KEY type (type),
			KEY is_active (is_active)
		) {$charset_collate};";

		$sql_questions = "CREATE TABLE {$questions_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			test_id bigint(20) unsigned NOT NULL,
			question_text text NOT NULL,
			question_type varchar(32) NOT NULL,
			options longtext,
			correct_answer text,
			marks decimal(8,2) NOT NULL DEFAULT 1,
			order_no int(11) NOT NULL DEFAULT 1,
			explanation text,
			created_at datetime NOT NULL,
			PRIMARY KEY (id),
			KEY test_id (test_id)
		) {$charset_collate};";

		$sql_attempts = "CREATE TABLE {$attempts_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			test_id bigint(20) unsigned NOT NULL,
			student_id bigint(20) unsigned DEFAULT NULL,
			student_name varchar(160) NOT NULL DEFAULT '',
			responses longtext,
			score decimal(8,2) NOT NULL DEFAULT 0,
			max_score decimal(8,2) NOT NULL DEFAULT 0,
			percentage decimal(5,2) NOT NULL DEFAULT 0,
			pass_fail varchar(20) NOT NULL DEFAULT 'fail',
			time_taken_seconds int(11) NOT NULL DEFAULT 0,
			started_at datetime NOT NULL,
			completed_at datetime DEFAULT NULL,
			PRIMARY KEY (id),
			KEY test_id (test_id),
			KEY student_id (student_id)
		) {$charset_collate};";

		dbDelta( $sql_students );
		dbDelta( $sql_staff );
		dbDelta( $sql_inquiries );
		dbDelta( $sql_audit );
		dbDelta( $sql_payments );
		dbDelta( $sql_payment_submissions );
		dbDelta( $sql_vouchers );
		dbDelta( $sql_voucher_orders );
		dbDelta( $sql_voucher_codes );
		dbDelta( $sql_expenses );
		dbDelta( $sql_batches );
		dbDelta( $sql_class_requests );
		dbDelta( $sql_visits );
		dbDelta( $sql_booking_events );
		dbDelta( $sql_event_bookings );
		dbDelta( $sql_learning_tasks );
		dbDelta( $sql_task_progress );
		dbDelta( $sql_calendar_events );
		dbDelta( $sql_attendance );
		dbDelta( $sql_tests );
		dbDelta( $sql_questions );
		dbDelta( $sql_attempts );
	}
}
