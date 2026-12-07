<?php
/**
 * Private payroll management for Super Admin accounts only.
 *
 * @package Advit_EMS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Advit_Staff_Payroll {

	private const STAFF_ROLES = array( 'advit_staff_admin', 'advit_teacher', 'advit_admin', 'advit_finance_admin', 'advit_receptionist' );
	private const ADJUSTMENT_TYPES = array( 'allowance', 'expense', 'deduction' );

	public static function init(): void {
		add_action( 'admin_post_advit_staff_payroll_save_rate', array( __CLASS__, 'handle_save_rate' ) );
		add_action( 'admin_post_advit_staff_payroll_save_salary', array( __CLASS__, 'handle_save_salary' ) );
		add_action( 'admin_post_advit_staff_payroll_add_adjustment', array( __CLASS__, 'handle_add_adjustment' ) );
		add_action( 'admin_post_advit_staff_payroll_add_payment', array( __CLASS__, 'handle_add_payment' ) );
	}

	/**
	 * Render payroll totals and management controls; never render for other roles.
	 *
	 * @return void
	 */
	public static function render_panel(): void {
		if ( ! self::can_manage() ) {
			return;
		}

		global $wpdb;
		$month = self::query_month();
		$staff = self::get_staff();
		$salary_rows = $wpdb->get_results( $wpdb->prepare( "SELECT staff_user_id, base_salary, due_date FROM {$wpdb->prefix}advit_staff_payroll WHERE pay_month = %s", $month ) );
		$rate_rows = $wpdb->get_results( $wpdb->prepare( "SELECT staff_user_id, effective_month, monthly_salary, due_day FROM {$wpdb->prefix}advit_staff_salary_rates WHERE effective_month <= %s ORDER BY effective_month DESC, id DESC", $month ) );
		$adjustments = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}advit_staff_payroll_adjustments WHERE pay_month = %s ORDER BY expense_date DESC, id DESC", $month ) );
		$payments = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}advit_staff_payroll_payments WHERE pay_month = %s ORDER BY paid_date DESC, id DESC", $month ) );
		if ( ! is_array( $salary_rows ) || ! is_array( $rate_rows ) || ! is_array( $adjustments ) || ! is_array( $payments ) ) {
			wp_die( esc_html__( 'Payroll records could not be loaded. Please refresh or contact the site administrator.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		$rate_by_staff = array();
		foreach ( $rate_rows as $rate ) {
			$user_id = (int) $rate->staff_user_id;
			if ( ! isset( $rate_by_staff[ $user_id ] ) ) {
				$rate_by_staff[ $user_id ] = $rate;
			}
		}
		$summary = array();
		foreach ( $staff as $employee ) {
			$user_id = (int) $employee->ID;
			$summary[ $user_id ] = self::empty_summary();
			if ( isset( $rate_by_staff[ $user_id ] ) ) {
				$summary[ $user_id ]['base'] = (float) $rate_by_staff[ $user_id ]->monthly_salary;
				$summary[ $user_id ]['due_date'] = self::due_date_for_month( $month, (int) $rate_by_staff[ $user_id ]->due_day );
				$summary[ $user_id ]['has_salary'] = true;
			}
		}
		foreach ( $salary_rows as $salary ) {
			$user_id = (int) $salary->staff_user_id;
			if ( ! isset( $summary[ $user_id ] ) ) {
				$summary[ $user_id ] = self::empty_summary();
			}
			$summary[ $user_id ]['base'] = (float) $salary->base_salary;
			$summary[ $user_id ]['due_date'] = (string) $salary->due_date;
			$summary[ $user_id ]['has_salary'] = true;
		}
		foreach ( $adjustments as $adjustment ) {
			$user_id = (int) $adjustment->staff_user_id;
			if ( ! isset( $summary[ $user_id ] ) ) {
				$summary[ $user_id ] = self::empty_summary();
			}
			if ( in_array( $adjustment->adjustment_type, self::ADJUSTMENT_TYPES, true ) ) {
				$summary[ $user_id ][ $adjustment->adjustment_type ] += (float) $adjustment->amount;
			}
		}
		foreach ( $payments as $payment ) {
			$user_id = (int) $payment->staff_user_id;
			if ( ! isset( $summary[ $user_id ] ) ) {
				$summary[ $user_id ] = self::empty_summary();
			}
			$summary[ $user_id ]['paid'] += (float) $payment->amount;
		}
		$adjustments_by_staff = array();
		foreach ( $adjustments as $adjustment ) {
			$adjustments_by_staff[ (int) $adjustment->staff_user_id ][] = $adjustment;
		}
		$payments_by_staff = array();
		foreach ( $payments as $payment ) {
			$payments_by_staff[ (int) $payment->staff_user_id ][] = $payment;
		}
		$total_due = 0.0;
		$total_paid = 0.0;
		$missing_salary = 0;
		foreach ( $staff as $employee ) {
			$user_id = (int) $employee->ID;
			$row = $summary[ $user_id ] ?? self::empty_summary();
			if ( empty( $row['has_salary'] ) ) {
				++$missing_salary;
			}
			$total_due += $row['base'] + $row['allowance'] + $row['expense'] - $row['deduction'];
			$total_paid += $row['paid'];
		}
		$notice = isset( $_GET['advit_payroll_notice'] ) && is_string( $_GET['advit_payroll_notice'] ) ? sanitize_key( wp_unslash( $_GET['advit_payroll_notice'] ) ) : '';
		$type_labels = array( 'allowance' => __( 'Allowance', 'advit-ems' ), 'expense' => __( 'Staff expense', 'advit-ems' ), 'deduction' => __( 'Deduction', 'advit-ems' ) );
		?>
		<section class="advit-portal-card advit-management-panel advit-payroll-panel" id="advit-dashboard-payroll">
			<div class="advit-management-heading"><div><span class="advit-management-eyebrow"><?php esc_html_e( 'PRIVATE • SUPER ADMIN ONLY', 'advit-ems' ); ?></span><h2><?php esc_html_e( 'Staff salary & payroll', 'advit-ems' ); ?></h2></div><span class="advit-management-pill"><?php echo esc_html( wp_date( 'F Y', strtotime( $month . '-01' ) ) ); ?></span></div>
			<p><?php esc_html_e( 'Salary information is restricted to Super Admin. Set monthly base salaries, record dated allowances/expenses/deductions and track each payment and outstanding balance.', 'advit-ems' ); ?></p>
			<?php if ( 'rate' === $notice ) : ?><div class="advit-management-notice is-success"><?php esc_html_e( 'Recurring salary schedule saved. Existing month-specific records were preserved.', 'advit-ems' ); ?></div><?php elseif ( 'salary' === $notice ) : ?><div class="advit-management-notice is-success"><?php esc_html_e( 'Monthly salary and due date saved.', 'advit-ems' ); ?></div><?php elseif ( 'adjustment' === $notice ) : ?><div class="advit-management-notice is-success"><?php esc_html_e( 'Payroll adjustment or staff expense recorded.', 'advit-ems' ); ?></div><?php elseif ( 'payment' === $notice ) : ?><div class="advit-management-notice is-success"><?php esc_html_e( 'Salary payment recorded.', 'advit-ems' ); ?></div><?php endif; ?>
			<form class="advit-portal-form advit-management-filter" method="get">
				<label><?php esc_html_e( 'Payroll month', 'advit-ems' ); ?><input type="month" name="advit_payroll_month" value="<?php echo esc_attr( $month ); ?>"></label>
				<button class="advit-portal-button" type="submit"><?php esc_html_e( 'View month', 'advit-ems' ); ?></button>
			</form>
			<?php if ( $missing_salary > 0 ) : ?><div class="advit-management-notice is-warning" data-advit-no-toast><?php echo esc_html( sprintf( _n( '%d staff member still needs a base salary set for this month; totals include only configured salaries.', '%d staff members still need a base salary set for this month; totals include only configured salaries.', $missing_salary, 'advit-ems' ), $missing_salary ) ); ?></div><?php endif; ?>
			<div class="advit-payroll-totals">
				<div><span><?php esc_html_e( 'Total payable', 'advit-ems' ); ?></span><strong><?php echo esc_html( self::money( $total_due ) ); ?></strong></div>
				<div><span><?php esc_html_e( 'Total paid', 'advit-ems' ); ?></span><strong><?php echo esc_html( self::money( $total_paid ) ); ?></strong></div>
				<div><span><?php esc_html_e( 'Remaining balance', 'advit-ems' ); ?></span><strong><?php echo esc_html( self::money( $total_due - $total_paid ) ); ?></strong></div>
			</div>
			<div class="advit-portal-table-wrap advit-management-table-wrap">
				<table class="advit-portal-table advit-management-table advit-payroll-table">
					<thead><tr><th><?php esc_html_e( 'Staff', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Base salary', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Adjustments', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Payable', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Paid', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Balance', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Due date', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Manage', 'advit-ems' ); ?></th></tr></thead>
					<tbody>
						<?php foreach ( $staff as $employee ) : ?>
							<?php
							$user_id = (int) $employee->ID;
							$row = $summary[ $user_id ] ?? self::empty_summary();
							$payable = $row['base'] + $row['allowance'] + $row['expense'] - $row['deduction'];
							$balance = $payable - $row['paid'];
							$due_value = $row['due_date'] ?: self::due_date_for_month( $month, 5 );
							$rate = $rate_by_staff[ $user_id ] ?? null;
							?>
							<tr>
								<td><strong><?php echo esc_html( $employee->display_name ); ?></strong><br><small><?php echo esc_html( self::role_label( (array) $employee->roles ) ); ?></small></td>
								<td><?php echo empty( $row['has_salary'] ) ? '<span class="advit-management-muted">' . esc_html__( 'Not set', 'advit-ems' ) . '</span>' : esc_html( self::money( $row['base'] ) ); ?></td>
								<td><small><?php echo esc_html( sprintf( __( 'Allowance %1$s · Expenses %2$s · Deductions %3$s', 'advit-ems' ), self::money( $row['allowance'] ), self::money( $row['expense'] ), self::money( $row['deduction'] ) ) ); ?></small></td>
								<td><strong><?php echo esc_html( self::money( $payable ) ); ?></strong></td>
								<td><?php echo esc_html( self::money( $row['paid'] ) ); ?></td>
								<td><strong class="<?php echo $balance < 0 ? 'is-credit' : ''; ?>"><?php echo esc_html( self::money( $balance ) ); ?></strong></td>
								<td><?php echo ! empty( $row['due_date'] ) ? esc_html( wp_date( get_option( 'date_format' ), strtotime( $row['due_date'] ) ) ) : esc_html__( 'Not set', 'advit-ems' ); ?></td>
								<td>
									<details class="advit-payroll-manage"><summary><?php esc_html_e( 'Manage', 'advit-ems' ); ?></summary>
										<div class="advit-payroll-manage-content">
											<form class="advit-payroll-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
												<h3><?php esc_html_e( 'Recurring salary schedule', 'advit-ems' ); ?></h3>
												<p class="advit-payroll-help"><?php esc_html_e( 'Sets the default salary from the effective month onward. Existing monthly salary records are preserved.', 'advit-ems' ); ?></p>
												<?php wp_nonce_field( 'advit_staff_payroll_save_rate' ); ?><input type="hidden" name="action" value="advit_staff_payroll_save_rate"><input type="hidden" name="staff_user_id" value="<?php echo esc_attr( (string) $user_id ); ?>">
												<label><?php esc_html_e( 'Monthly base salary', 'advit-ems' ); ?><input type="number" name="monthly_salary" min="0" max="9999999999.99" step="0.01" value="<?php echo esc_attr( $rate ? number_format( (float) $rate->monthly_salary, 2, '.', '' ) : '' ); ?>" required></label>
												<label><?php esc_html_e( 'Salary due day each month', 'advit-ems' ); ?><input type="number" name="due_day" min="1" max="31" value="<?php echo esc_attr( (string) ( $rate->due_day ?? 5 ) ); ?>" required></label>
												<label><?php esc_html_e( 'Effective month', 'advit-ems' ); ?><input type="month" name="effective_month" value="<?php echo esc_attr( $month ); ?>" required></label>
												<button class="advit-portal-button" type="submit"><?php esc_html_e( 'Save recurring salary', 'advit-ems' ); ?></button>
											</form>
											<form class="advit-payroll-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
												<h3><?php esc_html_e( 'Selected month salary override', 'advit-ems' ); ?></h3>
												<?php wp_nonce_field( 'advit_staff_payroll_save_salary' ); ?><input type="hidden" name="action" value="advit_staff_payroll_save_salary"><input type="hidden" name="staff_user_id" value="<?php echo esc_attr( (string) $user_id ); ?>"><input type="hidden" name="pay_month" value="<?php echo esc_attr( $month ); ?>">
												<label><?php esc_html_e( 'Base salary', 'advit-ems' ); ?><input type="number" name="base_salary" min="0" max="9999999999.99" step="0.01" value="<?php echo esc_attr( empty( $row['has_salary'] ) ? '' : number_format( $row['base'], 2, '.', '' ) ); ?>" required></label>
												<label><?php esc_html_e( 'Salary due date', 'advit-ems' ); ?><input type="date" name="due_date" value="<?php echo esc_attr( $due_value ); ?>" required></label>
												<button class="advit-portal-button" type="submit"><?php esc_html_e( 'Save salary', 'advit-ems' ); ?></button>
											</form>
											<form class="advit-payroll-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
												<h3><?php esc_html_e( 'Add allowance, expense or deduction', 'advit-ems' ); ?></h3>
												<?php wp_nonce_field( 'advit_staff_payroll_add_adjustment' ); ?><input type="hidden" name="action" value="advit_staff_payroll_add_adjustment"><input type="hidden" name="staff_user_id" value="<?php echo esc_attr( (string) $user_id ); ?>"><input type="hidden" name="pay_month" value="<?php echo esc_attr( $month ); ?>">
												<label><?php esc_html_e( 'Type', 'advit-ems' ); ?><select name="adjustment_type" required><?php foreach ( $type_labels as $type => $label ) : ?><option value="<?php echo esc_attr( $type ); ?>"><?php echo esc_html( $label ); ?></option><?php endforeach; ?></select></label>
												<label><?php esc_html_e( 'Amount', 'advit-ems' ); ?><input type="number" name="amount" min="0.01" max="9999999999.99" step="0.01" required></label>
												<label><?php esc_html_e( 'Date', 'advit-ems' ); ?><input type="date" name="expense_date" value="<?php echo esc_attr( current_time( 'Y-m-d' ) ); ?>" required></label>
												<label><?php esc_html_e( 'Description', 'advit-ems' ); ?><input name="description" maxlength="255" required></label>
												<button class="advit-portal-button" type="submit"><?php esc_html_e( 'Add adjustment', 'advit-ems' ); ?></button>
											</form>
											<form class="advit-payroll-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
												<h3><?php esc_html_e( 'Record salary payment', 'advit-ems' ); ?></h3>
												<?php wp_nonce_field( 'advit_staff_payroll_add_payment' ); ?><input type="hidden" name="action" value="advit_staff_payroll_add_payment"><input type="hidden" name="staff_user_id" value="<?php echo esc_attr( (string) $user_id ); ?>"><input type="hidden" name="pay_month" value="<?php echo esc_attr( $month ); ?>">
												<label><?php esc_html_e( 'Amount paid', 'advit-ems' ); ?><input type="number" name="amount" min="0.01" max="9999999999.99" step="0.01" required></label>
												<label><?php esc_html_e( 'Payment date', 'advit-ems' ); ?><input type="date" name="paid_date" value="<?php echo esc_attr( current_time( 'Y-m-d' ) ); ?>" required></label>
												<label><?php esc_html_e( 'Note / reference (optional)', 'advit-ems' ); ?><input name="note" maxlength="255"></label>
												<button class="advit-portal-button" type="submit"><?php esc_html_e( 'Record payment', 'advit-ems' ); ?></button>
											</form>
											<?php self::render_history( $adjustments_by_staff[ $user_id ] ?? array(), $payments_by_staff[ $user_id ] ?? array(), $type_labels ); ?>
										</div>
									</details>
								</td>
							</tr>
						<?php endforeach; ?>
						<?php if ( empty( $staff ) ) : ?><tr><td colspan="8"><?php esc_html_e( 'No staff accounts are available for payroll.', 'advit-ems' ); ?></td></tr><?php endif; ?>
					</tbody>
				</table>
			</div>
		</section>
		<?php
	}

	public static function handle_save_rate(): void {
		self::require_super_admin();
		check_admin_referer( 'advit_staff_payroll_save_rate' );
		global $wpdb;
		$staff_user_id = isset( $_POST['staff_user_id'] ) ? absint( $_POST['staff_user_id'] ) : 0;
		$month = isset( $_POST['effective_month'] ) && is_string( $_POST['effective_month'] ) ? sanitize_text_field( wp_unslash( $_POST['effective_month'] ) ) : '';
		$salary = self::amount( 'monthly_salary', true );
		$due_day = isset( $_POST['due_day'] ) ? absint( $_POST['due_day'] ) : 0;
		if ( ! self::valid_staff_user( $staff_user_id ) || ! self::valid_month( $month ) || false === $salary || $due_day < 1 || $due_day > 31 ) {
			wp_die( esc_html__( 'Choose a valid staff member, effective month, monthly salary and due day.', 'advit-ems' ), '', array( 'response' => 400 ) );
		}
		$now = current_time( 'mysql' );
		$sql = "INSERT INTO {$wpdb->prefix}advit_staff_salary_rates (staff_user_id,effective_month,monthly_salary,due_day,updated_by,created_at,updated_at)
			VALUES (%d,%s,%s,%d,%d,%s,%s)
			ON DUPLICATE KEY UPDATE monthly_salary = VALUES(monthly_salary), due_day = VALUES(due_day), updated_by = VALUES(updated_by), updated_at = VALUES(updated_at)";
		$result = $wpdb->query( $wpdb->prepare( $sql, $staff_user_id, $month, number_format( $salary, 2, '.', '' ), $due_day, get_current_user_id(), $now, $now ) );
		if ( false === $result ) {
			wp_die( esc_html__( 'The recurring salary schedule could not be saved.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		$due_date = self::due_date_for_month( $month, $due_day );
		$snapshot_sql = "INSERT IGNORE INTO {$wpdb->prefix}advit_staff_payroll (staff_user_id,pay_month,base_salary,due_date,created_by,created_at,updated_at)
			VALUES (%d,%s,%s,%s,%d,%s,%s)";
		$snapshot = $wpdb->query( $wpdb->prepare( $snapshot_sql, $staff_user_id, $month, number_format( $salary, 2, '.', '' ), $due_date, get_current_user_id(), $now, $now ) );
		if ( false === $snapshot ) {
			wp_die( esc_html__( 'The salary schedule was saved, but its monthly payroll record could not be initialized.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		advit_audit( 'staff_salary_rate_saved', 'staff', $staff_user_id, array( 'effective_month' => $month, 'due_day' => $due_day ) );
		self::redirect( $month, 'rate' );
	}

	public static function handle_save_salary(): void {
		self::require_super_admin();
		check_admin_referer( 'advit_staff_payroll_save_salary' );
		global $wpdb;
		$staff_user_id = isset( $_POST['staff_user_id'] ) ? absint( $_POST['staff_user_id'] ) : 0;
		$month = isset( $_POST['pay_month'] ) && is_string( $_POST['pay_month'] ) ? sanitize_text_field( wp_unslash( $_POST['pay_month'] ) ) : '';
		$due_date = isset( $_POST['due_date'] ) && is_string( $_POST['due_date'] ) ? sanitize_text_field( wp_unslash( $_POST['due_date'] ) ) : '';
		$salary = self::amount( 'base_salary', true );
		if ( ! self::valid_staff_user( $staff_user_id ) || ! self::valid_month( $month ) || ! self::valid_date( $due_date ) || substr( $due_date, 0, 7 ) !== $month || false === $salary ) {
			wp_die( esc_html__( 'Choose a valid staff member, payroll month, salary amount and due date within that month.', 'advit-ems' ), '', array( 'response' => 400 ) );
		}
		$now = current_time( 'mysql' );
		$sql = "INSERT INTO {$wpdb->prefix}advit_staff_payroll (staff_user_id,pay_month,base_salary,due_date,created_by,created_at,updated_at)
			VALUES (%d,%s,%s,%s,%d,%s,%s)
			ON DUPLICATE KEY UPDATE base_salary = VALUES(base_salary), due_date = VALUES(due_date), updated_at = VALUES(updated_at)";
		$result = $wpdb->query( $wpdb->prepare( $sql, $staff_user_id, $month, number_format( $salary, 2, '.', '' ), $due_date, get_current_user_id(), $now, $now ) );
		if ( false === $result ) {
			wp_die( esc_html__( 'The salary record could not be saved.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		advit_audit( 'staff_salary_saved', 'staff', $staff_user_id, array( 'month' => $month, 'due_date' => $due_date ) );
		self::redirect( $month, 'salary' );
	}

	public static function handle_add_adjustment(): void {
		self::require_super_admin();
		check_admin_referer( 'advit_staff_payroll_add_adjustment' );
		global $wpdb;
		$staff_user_id = isset( $_POST['staff_user_id'] ) ? absint( $_POST['staff_user_id'] ) : 0;
		$month = isset( $_POST['pay_month'] ) && is_string( $_POST['pay_month'] ) ? sanitize_text_field( wp_unslash( $_POST['pay_month'] ) ) : '';
		$date = isset( $_POST['expense_date'] ) && is_string( $_POST['expense_date'] ) ? sanitize_text_field( wp_unslash( $_POST['expense_date'] ) ) : '';
		$type = isset( $_POST['adjustment_type'] ) && is_string( $_POST['adjustment_type'] ) ? sanitize_key( wp_unslash( $_POST['adjustment_type'] ) ) : '';
		$amount = self::amount( 'amount' );
		$description = isset( $_POST['description'] ) && is_string( $_POST['description'] ) ? mb_substr( sanitize_text_field( wp_unslash( $_POST['description'] ) ), 0, 255 ) : '';
		if ( ! self::valid_staff_user( $staff_user_id ) || ! self::valid_month( $month ) || ! self::valid_date( $date ) || substr( $date, 0, 7 ) !== $month || ! in_array( $type, self::ADJUSTMENT_TYPES, true ) || false === $amount || $amount <= 0 || '' === $description ) {
			wp_die( esc_html__( 'Check the staff member, month, adjustment type, date, amount and description, then try again.', 'advit-ems' ), '', array( 'response' => 400 ) );
		}
		$result = $wpdb->insert(
			$wpdb->prefix . 'advit_staff_payroll_adjustments',
			array( 'staff_user_id' => $staff_user_id, 'pay_month' => $month, 'adjustment_type' => $type, 'amount' => number_format( $amount, 2, '.', '' ), 'description' => $description, 'expense_date' => $date, 'created_by' => get_current_user_id(), 'created_at' => current_time( 'mysql' ) ),
			array( '%d', '%s', '%s', '%s', '%s', '%s', '%d', '%s' )
		);
		if ( false === $result ) {
			wp_die( esc_html__( 'The payroll item could not be recorded.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		advit_audit( 'staff_payroll_adjustment_added', 'staff', $staff_user_id, array( 'month' => $month, 'type' => $type, 'entry_id' => (int) $wpdb->insert_id ) );
		self::redirect( $month, 'adjustment' );
	}

	public static function handle_add_payment(): void {
		self::require_super_admin();
		check_admin_referer( 'advit_staff_payroll_add_payment' );
		global $wpdb;
		$staff_user_id = isset( $_POST['staff_user_id'] ) ? absint( $_POST['staff_user_id'] ) : 0;
		$month = isset( $_POST['pay_month'] ) && is_string( $_POST['pay_month'] ) ? sanitize_text_field( wp_unslash( $_POST['pay_month'] ) ) : '';
		$date = isset( $_POST['paid_date'] ) && is_string( $_POST['paid_date'] ) ? sanitize_text_field( wp_unslash( $_POST['paid_date'] ) ) : '';
		$amount = self::amount( 'amount' );
		$note = isset( $_POST['note'] ) && is_string( $_POST['note'] ) ? mb_substr( sanitize_text_field( wp_unslash( $_POST['note'] ) ), 0, 255 ) : '';
		if ( ! self::valid_staff_user( $staff_user_id ) || ! self::valid_month( $month ) || ! self::valid_date( $date ) || false === $amount || $amount <= 0 ) {
			wp_die( esc_html__( 'Check the staff member, payroll month, payment date and amount, then try again.', 'advit-ems' ), '', array( 'response' => 400 ) );
		}
		$result = $wpdb->insert(
			$wpdb->prefix . 'advit_staff_payroll_payments',
			array( 'staff_user_id' => $staff_user_id, 'pay_month' => $month, 'amount' => number_format( $amount, 2, '.', '' ), 'paid_date' => $date, 'note' => $note, 'recorded_by' => get_current_user_id(), 'created_at' => current_time( 'mysql' ) ),
			array( '%d', '%s', '%s', '%s', '%s', '%d', '%s' )
		);
		if ( false === $result ) {
			wp_die( esc_html__( 'The salary payment could not be recorded.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		advit_audit( 'staff_salary_payment_recorded', 'staff', $staff_user_id, array( 'month' => $month, 'entry_id' => (int) $wpdb->insert_id ) );
		self::redirect( $month, 'payment' );
	}

	private static function render_history( array $adjustments, array $payments, array $type_labels ): void {
		if ( empty( $adjustments ) && empty( $payments ) ) {
			return;
		}
		?>
		<div class="advit-payroll-history">
			<?php if ( $adjustments ) : ?><div><h3><?php esc_html_e( 'Adjustment history', 'advit-ems' ); ?></h3><ul><?php foreach ( $adjustments as $item ) : ?><li><strong><?php echo esc_html( wp_date( get_option( 'date_format' ), strtotime( $item->expense_date ) ) ); ?></strong> · <?php echo esc_html( $type_labels[ $item->adjustment_type ] ?? $item->adjustment_type ); ?> · <?php echo esc_html( self::money( (float) $item->amount ) ); ?><br><?php echo esc_html( $item->description ); ?></li><?php endforeach; ?></ul></div><?php endif; ?>
			<?php if ( $payments ) : ?><div><h3><?php esc_html_e( 'Payment history', 'advit-ems' ); ?></h3><ul><?php foreach ( $payments as $item ) : ?><li><strong><?php echo esc_html( wp_date( get_option( 'date_format' ), strtotime( $item->paid_date ) ) ); ?></strong> · <?php echo esc_html( self::money( (float) $item->amount ) ); ?><?php if ( '' !== $item->note ) : ?><br><?php echo esc_html( $item->note ); ?><?php endif; ?></li><?php endforeach; ?></ul></div><?php endif; ?>
		</div>
		<?php
	}

	private static function empty_summary(): array {
		return array( 'base' => 0.0, 'due_date' => '', 'allowance' => 0.0, 'expense' => 0.0, 'deduction' => 0.0, 'paid' => 0.0, 'has_salary' => false );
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

	private static function amount( string $key, bool $allow_zero = false ): float|false {
		$raw = isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ? trim( wp_unslash( $_POST[ $key ] ) ) : '';
		if ( '' === $raw || ! is_numeric( $raw ) ) {
			return false;
		}
		$value = round( (float) $raw, 2 );
		if ( $value > 9999999999.99 || $value < 0 || ( ! $allow_zero && 0.0 === $value ) ) {
			return false;
		}
		return $value;
	}

	private static function valid_month( string $month ): bool {
		return (bool) preg_match( '/^(?:20\d{2}|2100)-(0[1-9]|1[0-2])$/', $month );
	}

	private static function valid_date( string $date ): bool {
		$parsed = DateTimeImmutable::createFromFormat( '!Y-m-d', $date, wp_timezone() );
		return $parsed instanceof DateTimeImmutable && $parsed->format( 'Y-m-d' ) === $date;
	}

	private static function query_month(): string {
		$month = isset( $_GET['advit_payroll_month'] ) && is_string( $_GET['advit_payroll_month'] ) ? sanitize_text_field( wp_unslash( $_GET['advit_payroll_month'] ) ) : current_time( 'Y-m' );
		return self::valid_month( $month ) ? $month : current_time( 'Y-m' );
	}

	private static function due_date_for_month( string $month, int $due_day ): string {
		$first_day = DateTimeImmutable::createFromFormat( '!Y-m-d', $month . '-01', wp_timezone() );
		if ( ! $first_day instanceof DateTimeImmutable ) {
			return $month . '-05';
		}
		$day = max( 1, min( $due_day, (int) $first_day->format( 't' ) ) );
		return $first_day->format( 'Y-m-' ) . str_pad( (string) $day, 2, '0', STR_PAD_LEFT );
	}

	private static function role_label( array $roles ): string {
		$labels = array( 'advit_staff_admin' => __( 'Staff', 'advit-ems' ), 'advit_teacher' => __( 'Teacher', 'advit-ems' ), 'advit_admin' => __( 'Admin', 'advit-ems' ), 'advit_finance_admin' => __( 'Accounts', 'advit-ems' ), 'advit_receptionist' => __( 'Reception', 'advit-ems' ) );
		foreach ( $roles as $role ) {
			if ( isset( $labels[ $role ] ) ) {
				return $labels[ $role ];
			}
		}
		return __( 'Staff', 'advit-ems' );
	}

	private static function money( float $amount ): string {
		return 'NPR ' . number_format_i18n( $amount, 2 );
	}

	private static function can_manage(): bool {
		$roles = (array) wp_get_current_user()->roles;
		return is_user_logged_in() && ( in_array( 'advit_super_admin', $roles, true ) || in_array( 'administrator', $roles, true ) );
	}

	private static function require_super_admin(): void {
		if ( ! self::can_manage() ) {
			wp_die( esc_html__( 'Forbidden', 'advit-ems' ), '', array( 'response' => 403 ) );
		}
	}

	private static function redirect( string $month, string $notice ): void {
		$url = wp_get_referer() ?: home_url( '/' );
		$url = remove_query_arg( 'advit_payroll_notice', $url );
		wp_safe_redirect( add_query_arg( array( 'advit_payroll_month' => $month, 'advit_payroll_notice' => $notice ), $url ) . '#advit-dashboard-payroll' );
		exit;
	}
}
