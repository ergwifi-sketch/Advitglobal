<?php
/**
 * Payment Management class for ADVIT EMS.
 *
 * Handles recording, retrieving, and reporting fee payments made by students.
 *
 * @package Advit_EMS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Core payment operations: add, get, delete, receipt generation, summaries.
 */
class Advit_Payments {

	/**
	 * Valid payment methods accepted by the institute.
	 */
	public const METHODS = array(
		'cash'          => 'Cash',
		'bank_transfer' => 'Bank Transfer',
		'esewa'         => 'eSewa',
		'khalti'        => 'Khalti',
		'qr_payment'    => 'QR Payment',
		'cheque'        => 'Cheque',
		'card'          => 'Card',
	);

	// -------------------------------------------------------------------------
	// Public API
	// -------------------------------------------------------------------------

	/**
	 * Record a new payment for a student.
	 *
	 * @param int    $student_id   ID in advit_students table.
	 * @param float  $amount       Payment amount (NPR).
	 * @param string $method       One of self::METHODS keys.
	 * @param string $note         Optional note.
	 * @param string $receipt_date Date string (Y-m-d). Defaults to today.
	 * @return int|WP_Error Inserted payment ID or WP_Error.
	 */
	public static function add_payment(
		int $student_id,
		float $amount,
		string $method,
		string $note = '',
		string $receipt_date = ''
	): int|WP_Error {
		if ( ! advit_user_can( 'payments', 'add' ) ) {
			return new WP_Error( 'forbidden', __( 'You do not have permission to record payments.', 'advit-ems' ) );
		}

		global $wpdb;

		// Validate student.
		$student = self::get_student( $student_id );
		if ( ! $student ) {
			return new WP_Error( 'invalid_student', __( 'Student not found.', 'advit-ems' ) );
		}

		// Validate amount.
		$amount = round( (float) $amount, 2 );
		if ( $amount <= 0 ) {
			return new WP_Error( 'invalid_amount', __( 'Payment amount must be greater than zero.', 'advit-ems' ) );
		}

		// Validate method.
		if ( ! array_key_exists( $method, self::METHODS ) ) {
			return new WP_Error( 'invalid_method', __( 'Invalid payment method.', 'advit-ems' ) );
		}

		// Normalize date.
		$tz           = new DateTimeZone( 'Asia/Kathmandu' );
		$now          = new DateTimeImmutable( 'now', $tz );
		$payment_date = $receipt_date ? sanitize_text_field( $receipt_date ) : $now->format( 'Y-m-d' );

		// Generate receipt number: RCPT-YYYYMMDD-NNN.
		$receipt_number = self::generate_receipt_number( $payment_date );

		$table = $wpdb->prefix . 'advit_payments';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$inserted = $wpdb->insert(
			$table,
			array(
				'student_id'     => $student_id,
				'amount'         => $amount,
				'payment_method' => $method,
				'payment_date'   => $payment_date,
				'receipt_number' => $receipt_number,
				'note'           => sanitize_textarea_field( $note ),
				'recorded_by'    => get_current_user_id(),
				'status'         => 'verified',
				'created_at'     => $now->format( 'Y-m-d H:i:s' ),
			),
			array( '%d', '%f', '%s', '%s', '%s', '%s', '%d', '%s', '%s' )
		);

		if ( false === $inserted ) {
			return new WP_Error( 'db_error', __( 'Failed to record payment. Please try again.', 'advit-ems' ) );
		}

		$payment_id = (int) $wpdb->insert_id;

		// Update student total_paid balance.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$balance_updated = $wpdb->query(
			$wpdb->prepare(
				"UPDATE {$wpdb->prefix}advit_students SET total_paid = total_paid + %f, updated_at = %s WHERE id = %d",
				$amount,
				$now->format( 'Y-m-d H:i:s' ),
				$student_id
			)
		);
		if ( false === $balance_updated ) {
			$deleted = $wpdb->delete( $table, array( 'id' => $payment_id ), array( '%d' ) );
			if ( false === $deleted ) {
				error_log( 'ADVIT payment balance update and payment rollback failed for payment ID ' . $payment_id . ': ' . $wpdb->last_error );
			}
			return new WP_Error( 'balance_error', __( 'The payment was not recorded because the student balance could not be updated.', 'advit-ems' ) );
		}

		// Audit log.
		advit_audit(
			'payment_add',
			'payments',
			$payment_id,
			array(
				'student_id'     => $student_id,
				'student_name'   => $student->full_name,
				'amount'         => $amount,
				'method'         => $method,
				'receipt_number' => $receipt_number,
				'payment_date'   => $payment_date,
			)
		);

		return $payment_id;
	}

	/**
	 * Retrieve a list of payments with optional filters and pagination.
	 *
	 * @param array{
	 *     student_id?: int,
	 *     date_from?: string,
	 *     date_to?: string,
	 *     method?: string,
	 *     status?: string,
	 *     search?: string,
	 *     per_page?: int,
	 *     page?: int,
	 *     orderby?: string,
	 *     order?: string,
	 * } $args Query arguments.
	 * @return array{items: array<object>, total: int, pages: int}
	 */
	public static function get_payments( array $args = array() ): array {
		if ( ! advit_user_can( 'payments', 'view' ) ) {
			return array( 'items' => array(), 'total' => 0, 'pages' => 0 );
		}

		global $wpdb;

		$defaults = array(
			'student_id' => 0,
			'date_from'  => '',
			'date_to'    => '',
			'method'     => '',
			'status'     => '',
			'search'     => '',
			'per_page'   => 20,
			'page'       => 1,
			'orderby'    => 'created_at',
			'order'      => 'DESC',
		);
		$args = wp_parse_args( $args, $defaults );

		$payments_table = $wpdb->prefix . 'advit_payments';
		$students_table = $wpdb->prefix . 'advit_students';

		$where    = array( '1=1' );
		$params   = array();

		if ( ! empty( $args['student_id'] ) ) {
			$where[]  = 'p.student_id = %d';
			$params[] = (int) $args['student_id'];
		}
		if ( ! empty( $args['date_from'] ) ) {
			$where[]  = 'p.payment_date >= %s';
			$params[] = sanitize_text_field( $args['date_from'] );
		}
		if ( ! empty( $args['date_to'] ) ) {
			$where[]  = 'p.payment_date <= %s';
			$params[] = sanitize_text_field( $args['date_to'] );
		}
		if ( ! empty( $args['method'] ) && array_key_exists( $args['method'], self::METHODS ) ) {
			$where[]  = 'p.payment_method = %s';
			$params[] = $args['method'];
		}
		if ( ! empty( $args['status'] ) && in_array( $args['status'], array( 'verified', 'pending' ), true ) ) {
			$where[]  = 'p.status = %s';
			$params[] = $args['status'];
		}
		if ( ! empty( $args['search'] ) ) {
			$like     = '%' . $wpdb->esc_like( sanitize_text_field( $args['search'] ) ) . '%';
			$where[]  = '(s.full_name LIKE %s OR p.receipt_number LIKE %s OR s.student_code LIKE %s)';
			$params[] = $like;
			$params[] = $like;
			$params[] = $like;
		}

		$where_sql = implode( ' AND ', $where );

		// Allowed orderby columns.
		$allowed_orderby = array( 'p.id', 'p.payment_date', 'p.amount', 'p.receipt_number', 'p.created_at', 's.full_name' );
		$orderby_map     = array(
			'id'             => 'p.id',
			'payment_date'   => 'p.payment_date',
			'amount'         => 'p.amount',
			'receipt_number' => 'p.receipt_number',
			'created_at'     => 'p.created_at',
			'full_name'      => 's.full_name',
		);
		$orderby = $orderby_map[ $args['orderby'] ] ?? 'p.created_at';
		$order   = strtoupper( $args['order'] ) === 'ASC' ? 'ASC' : 'DESC';

		$per_page = max( 1, (int) $args['per_page'] );
		$page     = max( 1, (int) $args['page'] );
		$offset   = ( $page - 1 ) * $per_page;

		// Count query.
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$count_sql = "SELECT COUNT(*) FROM `{$payments_table}` p LEFT JOIN `{$students_table}` s ON s.id = p.student_id WHERE {$where_sql}";
		if ( ! empty( $params ) ) {
			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			$total = (int) $wpdb->get_var( $wpdb->prepare( $count_sql, ...$params ) );
		} else {
			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
			$total = (int) $wpdb->get_var( $count_sql );
		}

		// Data query.
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$data_sql = "SELECT p.*, s.full_name, s.student_code, s.course_slug, s.phone
		             FROM `{$payments_table}` p
		             LEFT JOIN `{$students_table}` s ON s.id = p.student_id
		             WHERE {$where_sql}
		             ORDER BY {$orderby} {$order}
		             LIMIT %d OFFSET %d";

		$all_params   = array_merge( $params, array( $per_page, $offset ) );
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$items = $wpdb->get_results( $wpdb->prepare( $data_sql, ...$all_params ) );

		return array(
			'items' => $items ?: array(),
			'total' => $total,
			'pages' => $per_page > 0 ? (int) ceil( $total / $per_page ) : 0,
		);
	}

	/**
	 * Get a single payment record.
	 *
	 * @param int $id Payment ID.
	 * @return object|null Payment row or null.
	 */
	public static function get_payment( int $id ): ?object {
		if ( ! advit_user_can( 'payments', 'view' ) ) {
			return null;
		}

		global $wpdb;
		$payments_table = $wpdb->prefix . 'advit_payments';
		$students_table = $wpdb->prefix . 'advit_students';

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT p.*, s.full_name, s.student_code, s.course_slug, s.email, s.phone, s.address
				 FROM `{$payments_table}` p
				 LEFT JOIN `{$students_table}` s ON s.id = p.student_id
				 WHERE p.id = %d",
				$id
			)
		);

		return $row ?: null;
	}

	/**
	 * Delete a payment record and reverse the student balance.
	 *
	 * @param int $id Payment ID.
	 * @return true|WP_Error
	 */
	public static function delete_payment( int $id ): true|WP_Error {
		if ( ! advit_user_can( 'payments', 'delete' ) ) {
			return new WP_Error( 'forbidden', __( 'You do not have permission to delete payments.', 'advit-ems' ) );
		}

		global $wpdb;
		$table = $wpdb->prefix . 'advit_payments';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$payment = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM `{$table}` WHERE id = %d", $id ) );
		if ( ! $payment ) {
			return new WP_Error( 'not_found', __( 'Payment record not found.', 'advit-ems' ) );
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$deleted = $wpdb->delete( $table, array( 'id' => $id ), array( '%d' ) );
		if ( false === $deleted ) {
			return new WP_Error( 'db_error', __( 'Failed to delete payment.', 'advit-ems' ) );
		}

		// Reverse student balance.
		$tz  = new DateTimeZone( 'Asia/Kathmandu' );
		$now = ( new DateTimeImmutable( 'now', $tz ) )->format( 'Y-m-d H:i:s' );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$wpdb->query(
			$wpdb->prepare(
				"UPDATE {$wpdb->prefix}advit_students SET total_paid = GREATEST(0, total_paid - %f), updated_at = %s WHERE id = %d",
				(float) $payment->amount,
				$now,
				(int) $payment->student_id
			)
		);

		// Audit log.
		advit_audit(
			'payment_delete',
			'payments',
			$id,
			array(
				'receipt_number' => $payment->receipt_number,
				'student_id'     => $payment->student_id,
				'amount'         => $payment->amount,
				'method'         => $payment->payment_method,
			)
		);

		return true;
	}

	/**
	 * Generate a printable HTML receipt for a payment.
	 *
	 * @param int $payment_id Payment ID.
	 * @return string HTML string or empty string on failure.
	 */
	public static function generate_receipt_html( int $payment_id ): string {
		$payment = self::get_payment( $payment_id );
		if ( ! $payment ) {
			return '';
		}

		$institute  = get_bloginfo( 'name' );
		$site_url   = get_site_url();
		$logo_url   = get_site_icon_url( 80 );
		$amount_fmt = 'NPR ' . number_format( (float) $payment->amount, 2 );
		$method_lbl = self::METHODS[ $payment->payment_method ] ?? ucwords( str_replace( '_', ' ', $payment->payment_method ) );
		$date_fmt   = date_i18n( get_option( 'date_format' ), strtotime( $payment->payment_date ) );

		ob_start();
		?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo esc_html( sprintf( __( 'Receipt %s — %s', 'advit-ems' ), $payment->receipt_number, $institute ) ); ?></title>
<style>
  *{box-sizing:border-box;margin:0;padding:0}
  body{font-family:'Segoe UI',Arial,sans-serif;background:#f4f4f4;padding:30px}
  .receipt{background:#fff;max-width:700px;margin:0 auto;padding:40px;border:1px solid #e0e0e0;border-radius:8px;box-shadow:0 2px 12px rgba(0,0,0,.08)}
  .receipt-header{display:flex;align-items:center;justify-content:space-between;border-bottom:3px solid #0073aa;padding-bottom:20px;margin-bottom:24px}
  .receipt-logo img{width:80px;height:80px;object-fit:contain}
  .receipt-logo-placeholder{width:80px;height:80px;background:#0073aa;border-radius:50%;display:flex;align-items:center;justify-content:center;color:#fff;font-size:28px;font-weight:700}
  .institute-info{text-align:right}
  .institute-info h1{font-size:1.4rem;color:#0073aa;margin-bottom:4px}
  .institute-info p{font-size:.85rem;color:#666}
  .receipt-title{text-align:center;margin-bottom:24px}
  .receipt-title h2{font-size:1.6rem;text-transform:uppercase;letter-spacing:3px;color:#333}
  .receipt-title .rcpt-no{font-size:.95rem;color:#0073aa;font-weight:600;margin-top:4px}
  .receipt-grid{display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:24px}
  .receipt-field label{font-size:.78rem;text-transform:uppercase;color:#999;font-weight:600;display:block;margin-bottom:3px}
  .receipt-field span{font-size:1rem;color:#222;font-weight:500}
  .amount-box{background:#f0f7ff;border:2px solid #0073aa;border-radius:8px;padding:20px;text-align:center;margin-bottom:24px}
  .amount-box .label{font-size:.85rem;text-transform:uppercase;color:#0073aa;font-weight:600;margin-bottom:6px}
  .amount-box .value{font-size:2rem;font-weight:700;color:#0073aa}
  .receipt-footer{margin-top:40px;display:flex;justify-content:space-between;align-items:flex-end}
  .signature-block{text-align:center}
  .signature-line{width:180px;border-bottom:1px solid #333;margin-bottom:6px;height:40px}
  .signature-label{font-size:.78rem;color:#666}
  .seal-block{font-size:.78rem;color:#aaa;text-align:center}
  .status-badge{display:inline-block;padding:3px 10px;border-radius:12px;font-size:.8rem;font-weight:600}
  .status-verified{background:#d4edda;color:#155724}
  .status-pending{background:#fff3cd;color:#856404}
  @media print{body{background:#fff;padding:0}.receipt{box-shadow:none;border:none;max-width:100%}button{display:none!important}}
</style>
</head>
<body>
<div class="receipt">
  <div class="receipt-header">
    <div class="receipt-logo">
      <?php if ( $logo_url ) : ?>
        <img src="<?php echo esc_url( $logo_url ); ?>" alt="<?php echo esc_attr( $institute ); ?>">
      <?php else : ?>
        <div class="receipt-logo-placeholder"><?php echo esc_html( strtoupper( substr( $institute, 0, 1 ) ) ); ?></div>
      <?php endif; ?>
    </div>
    <div class="institute-info">
      <h1><?php echo esc_html( $institute ); ?></h1>
      <p><?php echo esc_url( $site_url ); ?></p>
    </div>
  </div>

  <div class="receipt-title">
    <h2><?php esc_html_e( 'Fee Receipt', 'advit-ems' ); ?></h2>
    <div class="rcpt-no"><?php echo esc_html( $payment->receipt_number ); ?></div>
  </div>

  <div class="receipt-grid">
    <div class="receipt-field">
      <label><?php esc_html_e( 'Student Name', 'advit-ems' ); ?></label>
      <span><?php echo esc_html( $payment->full_name ); ?></span>
    </div>
    <div class="receipt-field">
      <label><?php esc_html_e( 'Student ID', 'advit-ems' ); ?></label>
      <span><?php echo esc_html( $payment->student_code ); ?></span>
    </div>
    <div class="receipt-field">
      <label><?php esc_html_e( 'Course', 'advit-ems' ); ?></label>
      <span><?php echo esc_html( ucwords( str_replace( '-', ' ', $payment->course_slug ) ) ); ?></span>
    </div>
    <div class="receipt-field">
      <label><?php esc_html_e( 'Payment Date', 'advit-ems' ); ?></label>
      <span><?php echo esc_html( $date_fmt ); ?></span>
    </div>
    <div class="receipt-field">
      <label><?php esc_html_e( 'Payment Method', 'advit-ems' ); ?></label>
      <span><?php echo esc_html( $method_lbl ); ?></span>
    </div>
    <div class="receipt-field">
      <label><?php esc_html_e( 'Status', 'advit-ems' ); ?></label>
      <span class="status-badge status-<?php echo esc_attr( $payment->status ); ?>">
        <?php echo esc_html( ucfirst( $payment->status ) ); ?>
      </span>
    </div>
    <?php if ( ! empty( $payment->note ) ) : ?>
    <div class="receipt-field" style="grid-column:1/-1">
      <label><?php esc_html_e( 'Note', 'advit-ems' ); ?></label>
      <span><?php echo esc_html( $payment->note ); ?></span>
    </div>
    <?php endif; ?>
  </div>

  <div class="amount-box">
    <div class="label"><?php esc_html_e( 'Amount Paid', 'advit-ems' ); ?></div>
    <div class="value"><?php echo esc_html( $amount_fmt ); ?></div>
  </div>

  <div class="receipt-footer">
    <div class="seal-block">
      <p><?php echo esc_html( sprintf( __( 'Receipt generated: %s', 'advit-ems' ), current_time( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) ) ) ); ?></p>
    </div>
    <div class="signature-block">
      <div class="signature-line"></div>
      <div class="signature-label"><?php esc_html_e( 'Authorized Signature', 'advit-ems' ); ?></div>
    </div>
  </div>
</div>
<script>
  if ( window.location.search.indexOf('print=1') > -1 ) { window.print(); }
</script>
</body>
</html>
		<?php
		return ob_get_clean();
	}

	/**
	 * Get payment summary statistics for a date range.
	 *
	 * @param string $date_from Start date (Y-m-d).
	 * @param string $date_to   End date (Y-m-d).
	 * @return array{total: float, by_method: array<string,float>, by_course: array<string,float>, count: int}
	 */
	public static function get_payment_summary( string $date_from = '', string $date_to = '' ): array {
		if ( ! advit_user_can( 'payments', 'view' ) ) {
			return array( 'total' => 0.0, 'by_method' => array(), 'by_course' => array(), 'count' => 0 );
		}

		global $wpdb;
		$payments_table = $wpdb->prefix . 'advit_payments';
		$students_table = $wpdb->prefix . 'advit_students';

		$where  = array( "p.status = 'verified'" );
		$params = array();

		if ( $date_from ) {
			$where[]  = 'p.payment_date >= %s';
			$params[] = sanitize_text_field( $date_from );
		}
		if ( $date_to ) {
			$where[]  = 'p.payment_date <= %s';
			$params[] = sanitize_text_field( $date_to );
		}

		$where_sql = implode( ' AND ', $where );

		// Total.
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$total_sql = "SELECT SUM(p.amount), COUNT(p.id) FROM `{$payments_table}` p WHERE {$where_sql}";
		if ( ! empty( $params ) ) {
			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
			$total_row = $wpdb->get_row( $wpdb->prepare( $total_sql, ...$params ), ARRAY_N );
		} else {
			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
			$total_row = $wpdb->get_row( $total_sql, ARRAY_N );
		}

		$total = isset( $total_row[0] ) ? round( (float) $total_row[0], 2 ) : 0.0;
		$count = isset( $total_row[1] ) ? (int) $total_row[1] : 0;

		// By method.
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$method_sql = "SELECT p.payment_method, SUM(p.amount) as subtotal FROM `{$payments_table}` p WHERE {$where_sql} GROUP BY p.payment_method";
		if ( ! empty( $params ) ) {
			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
			$method_rows = $wpdb->get_results( $wpdb->prepare( $method_sql, ...$params ) );
		} else {
			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
			$method_rows = $wpdb->get_results( $method_sql );
		}

		$by_method = array();
		foreach ( $method_rows as $row ) {
			$label               = self::METHODS[ $row->payment_method ] ?? ucwords( str_replace( '_', ' ', $row->payment_method ) );
			$by_method[ $label ] = round( (float) $row->subtotal, 2 );
		}

		// By course.
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$course_sql = "SELECT s.course_slug, SUM(p.amount) as subtotal
		               FROM `{$payments_table}` p
		               LEFT JOIN `{$students_table}` s ON s.id = p.student_id
		               WHERE {$where_sql}
		               GROUP BY s.course_slug";
		if ( ! empty( $params ) ) {
			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
			$course_rows = $wpdb->get_results( $wpdb->prepare( $course_sql, ...$params ) );
		} else {
			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
			$course_rows = $wpdb->get_results( $course_sql );
		}

		$by_course = array();
		foreach ( $course_rows as $row ) {
			$label               = ucwords( str_replace( '-', ' ', $row->course_slug ?: 'Unknown' ) );
			$by_course[ $label ] = round( (float) $row->subtotal, 2 );
		}

		return array(
			'total'     => $total,
			'by_method' => $by_method,
			'by_course' => $by_course,
			'count'     => $count,
		);
	}

	/**
	 * Get monthly collection totals for the last N months.
	 *
	 * @param int $months Number of months to retrieve (default 12).
	 * @return array<string, float> Keys are YYYY-MM, values are totals.
	 */
	public static function get_monthly_totals( int $months = 12 ): array {
		if ( ! advit_user_can( 'payments', 'view' ) ) {
			return array();
		}

		global $wpdb;
		$table = $wpdb->prefix . 'advit_payments';

		$tz        = new DateTimeZone( 'Asia/Kathmandu' );
		$end       = new DateTimeImmutable( 'now', $tz );
		$start     = $end->modify( '-' . ( $months - 1 ) . ' months' )->modify( 'first day of this month' );
		$date_from = $start->format( 'Y-m-d' );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT DATE_FORMAT(payment_date, '%%Y-%%m') as ym, SUM(amount) as total
				 FROM `{$table}`
				 WHERE payment_date >= %s AND status = 'verified'
				 GROUP BY ym
				 ORDER BY ym ASC",
				$date_from
			)
		);

		$result = array();
		foreach ( $rows as $row ) {
			$result[ $row->ym ] = round( (float) $row->total, 2 );
		}

		return $result;
	}

	// -------------------------------------------------------------------------
	// Private helpers
	// -------------------------------------------------------------------------

	/**
	 * Generate a unique sequential receipt number for the given date.
	 *
	 * Format: RCPT-YYYYMMDD-NNN
	 *
	 * @param string $date Date string (Y-m-d).
	 * @return string
	 */
	private static function generate_receipt_number( string $date ): string {
		global $wpdb;
		$table    = $wpdb->prefix . 'advit_payments';
		$date_key = date( 'Ymd', strtotime( $date ) );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$count = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM `{$table}` WHERE payment_date = %s",
				$date
			)
		);

		return 'RCPT-' . $date_key . '-' . sprintf( '%03d', $count + 1 );
	}

	/**
	 * Retrieve minimal student data.
	 *
	 * @param int $student_id Student ID.
	 * @return object|null
	 */
	private static function get_student( int $student_id ): ?object {
		global $wpdb;
		$table = $wpdb->prefix . 'advit_students';
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		return $wpdb->get_row( $wpdb->prepare( "SELECT id, full_name, student_code, course_slug, total_fee, total_paid FROM `{$table}` WHERE id = %d", $student_id ) ) ?: null;
	}
}
