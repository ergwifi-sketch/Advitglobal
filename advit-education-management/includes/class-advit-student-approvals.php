<?php
/**
 * Admin approval queue for student portal registrations.
 *
 * @package Advit_EMS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Advit_Student_Approvals {

	public static function init(): void {
		add_action( 'admin_menu', array( __CLASS__, 'register_menu' ) );
		add_action( 'admin_post_advit_review_student', array( __CLASS__, 'handle_review' ) );
		add_action( 'admin_post_advit_manage_student_account', array( __CLASS__, 'handle_account_management' ) );
		add_action( 'admin_post_advit_update_student_course_end', array( __CLASS__, 'handle_update_course_end' ) );
		add_action( 'admin_post_advit_quick_record_student_payment', array( __CLASS__, 'handle_quick_record_payment' ) );
		add_action( 'admin_post_advit_update_student_billing', array( __CLASS__, 'handle_update_student_billing' ) );
		add_filter( 'wp_authenticate_user', array( __CLASS__, 'block_unapproved_login' ) );
		add_action( 'init', array( __CLASS__, 'enforce_account_status' ), 1 );
		add_action( 'init', array( __CLASS__, 'block_expired_course_actions' ), 2 );
	}

	public static function register_menu(): void {
		if ( ! current_user_can( 'advit_manage_staff' ) && ! current_user_can( 'manage_options' ) ) {
			return;
		}
		add_submenu_page(
			'advit-ems',
			__( 'Student Approvals', 'advit-ems' ),
			__( 'Student Approvals', 'advit-ems' ),
			'advit_manage_staff',
			'advit-student-approvals',
			array( __CLASS__, 'render_page' )
		);
		add_submenu_page(
			'advit-ems',
			__( 'Student Accounts', 'advit-ems' ),
			__( 'Student Accounts', 'advit-ems' ),
			'advit_manage_staff',
			'advit-student-accounts',
			array( __CLASS__, 'render_accounts_page' )
		);
	}

	public static function render_accounts_page(): void {
		if ( ! current_user_can( 'advit_manage_staff' ) && ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Forbidden', 'advit-ems' ), '', array( 'response' => 403 ) );
		}
		$users = get_users(
			array(
				'role'    => 'advit_student',
				'number'  => 200,
				'orderby' => 'display_name',
				'order'   => 'ASC',
			)
		);
		$student_records = array();
		$pending_qr_map = array();
		$total_pending_qr = 0;
		if ( ! empty( $users ) ) {
			global $wpdb;
			$user_ids = array_map( 'absint', wp_list_pluck( $users, 'ID' ) );
			$placeholders = implode( ', ', array_fill( 0, count( $user_ids ), '%d' ) );
			$records = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT id, user_id, course_end_date, email, total_fee, total_paid, billing_mode FROM {$wpdb->prefix}advit_students WHERE archived = 0 AND user_id IN ({$placeholders})",
					$user_ids
				)
			);
			$student_ids = array();
			foreach ( is_array( $records ) ? $records : array() as $record ) {
				$student_records[ (int) $record->user_id ] = $record;
				$student_ids[] = (int) $record->id;
			}
			if ( ! empty( $student_ids ) ) {
				$sid_placeholders = implode( ', ', array_fill( 0, count( $student_ids ), '%d' ) );
				$pending_rows = $wpdb->get_results(
					$wpdb->prepare(
						"SELECT student_id, COUNT(*) AS pending_count, SUM(amount) AS pending_amount FROM {$wpdb->prefix}advit_payment_submissions WHERE status = 'pending' AND student_id IN ({$sid_placeholders}) GROUP BY student_id",
						$student_ids
					)
				);
				foreach ( is_array( $pending_rows ) ? $pending_rows : array() as $prow ) {
					$pending_qr_map[ (int) $prow->student_id ] = array(
						'count'  => (int) $prow->pending_count,
						'amount' => (float) $prow->pending_amount,
					);
					$total_pending_qr += (int) $prow->pending_count;
				}
			}
		}
		$can_record_payment = current_user_can( 'manage_options' ) || ( function_exists( 'advit_user_can' ) && advit_user_can( 'payments', 'add' ) );
		$can_edit_billing = current_user_can( 'manage_options' ) || current_user_can( 'advit_manage_staff' );
		$payment_methods = class_exists( 'Advit_Payments' ) ? Advit_Payments::METHODS : array( 'cash' => 'Cash', 'bank_transfer' => 'Bank Transfer', 'qr_payment' => 'QR Payment', 'esewa' => 'eSewa', 'khalti' => 'Khalti' );
		$notice = isset( $_GET['account_updated'] ) && is_string( $_GET['account_updated'] ) ? sanitize_key( wp_unslash( $_GET['account_updated'] ) ) : '';
		$email_kept = ! empty( $_GET['email_kept'] );
		$paid_amount_notice = isset( $_GET['paid_amount'] ) && is_scalar( $_GET['paid_amount'] ) ? (float) wp_unslash( $_GET['paid_amount'] ) : 0.0;
		?>
		<div class="wrap advit-ems-wrap">
			<h1><?php esc_html_e( 'Student Accounts', 'advit-ems' ); ?></h1>
			<p><?php esc_html_e( 'Suspend an account temporarily, close portal access, reactivate suspended or closed accounts, or permanently delete a student login while archiving and preserving its student and payment records. Record manual cash, bank, eSewa, Khalti, or QR payments directly in Payment access to approve payments and unlock Full portal access immediately.', 'advit-ems' ); ?></p>
			<?php if ( $total_pending_qr > 0 ) : ?>
				<div class="notice notice-warning inline">
					<p>
						<?php echo esc_html( sprintf( _n( '%d website QR payment reference is waiting for verification.', '%d website QR payment references are waiting for verification.', $total_pending_qr, 'advit-ems' ), $total_pending_qr ) ); ?>
						<a class="button button-small" style="margin-left:8px;" href="<?php echo esc_url( admin_url( 'admin.php?page=advit-student-payments' ) ); ?>"><?php esc_html_e( 'Review & Approve QR Payments', 'advit-ems' ); ?></a>
					</p>
				</div>
			<?php endif; ?>
			<?php if ( 'active' === $notice ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Student account reactivated.', 'advit-ems' ); ?><?php if ( $email_kept ) : ?> <?php esc_html_e( 'The original email address is already used by another account, so the archived email was kept.', 'advit-ems' ); ?><?php endif; ?></p></div>
			<?php elseif ( 'suspended' === $notice || 'closed' === $notice ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Student account status updated.', 'advit-ems' ); ?></p></div>
			<?php elseif ( 'deleted' === $notice ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Student login account deleted. Associated student and payment records (if any) were archived and preserved.', 'advit-ems' ); ?></p></div>
			<?php elseif ( 'payment_recorded' === $notice ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php echo esc_html( sprintf( __( 'Verified payment of NPR %s recorded. Student balance and portal access updated immediately.', 'advit-ems' ), number_format( max( 0.0, $paid_amount_notice ), 2 ) ) ); ?></p></div>
			<?php elseif ( 'billing_saved' === $notice ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Student billing mode and course fee updated.', 'advit-ems' ); ?></p></div>
			<?php elseif ( 'course_date_saved' === $notice ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Student course end date saved. Access will be available through that date.', 'advit-ems' ); ?></p></div>
			<?php endif; ?>
			<table class="wp-list-table widefat fixed striped">
				<thead><tr><th><?php esc_html_e( 'Student', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Student code', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Account status', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Portal access', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Payment access', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Course access until', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Action', 'advit-ems' ); ?></th></tr></thead>
				<tbody>
					<?php if ( empty( $users ) ) : ?>
						<tr><td colspan="7"><?php esc_html_e( 'No student accounts found.', 'advit-ems' ); ?></td></tr>
					<?php else : ?>
						<?php foreach ( $users as $user ) : ?>
							<?php
							$account_status = (string) get_user_meta( $user->ID, 'advit_account_status', true );
							$account_status = in_array( $account_status, array( 'suspended', 'closed' ), true ) ? $account_status : 'active';
							$portal_status = (string) get_user_meta( $user->ID, 'advit_portal_status', true );
							$student_record = $student_records[ (int) $user->ID ] ?? null;
							$course_end_date = $student_record ? (string) $student_record->course_end_date : '';
							$effective_paid = 0.0;
							if ( $student_record ) {
								$effective_paid = (float) $wpdb->get_var(
									$wpdb->prepare(
										"SELECT GREATEST(%f, COALESCE((SELECT SUM(amount) FROM {$wpdb->prefix}advit_payments WHERE student_id = %d AND status = 'verified'), 0))",
										(float) $student_record->total_paid,
										(int) $student_record->id
									)
								);
							}
							$billing_mode = $student_record && isset( $student_record->billing_mode ) ? (string) $student_record->billing_mode : 'free';
							$course_fee = $student_record ? (float) $student_record->total_fee : 0.0;
							$due_amount = max( 0.0, $course_fee - $effective_paid );
							$pending_qr = $student_record ? ( $pending_qr_map[ (int) $student_record->id ] ?? null ) : null;
							$payment_access = __( 'No fee set', 'advit-ems' );
							$payment_access_badge = 'pending';
							if ( 'free' === $billing_mode ) {
								$payment_access = __( 'Full access (Free)', 'advit-ems' );
								$payment_access_badge = 'approved';
							} elseif ( $course_fee > 0 ) {
								if ( $effective_paid >= $course_fee ) {
									$payment_access = __( 'Full access', 'advit-ems' );
									$payment_access_badge = 'approved';
								} elseif ( $effective_paid > 0 ) {
									$payment_access = __( 'Partial access', 'advit-ems' );
									$payment_access_badge = 'pending';
								} else {
									$payment_access = __( 'Payment due', 'advit-ems' );
									$payment_access_badge = 'rejected';
								}
							}
							$student_email = $student_record && is_email( (string) $student_record->email )
								? (string) $student_record->email
								: (string) get_user_meta( $user->ID, 'advit_archived_student_email', true );
							if ( ! is_email( $student_email ) ) {
								$student_email = $user->user_email;
							}
							?>
							<tr>
								<td><strong><?php echo esc_html( $user->display_name ); ?></strong><br><?php echo esc_html( $student_email ); ?></td>
								<td><?php echo esc_html( (string) get_user_meta( $user->ID, 'advit_student_code', true ) ); ?></td>
								<td><?php echo Advit_Admin::status_badge( $account_status ); ?></td>
								<td><?php echo Advit_Admin::status_badge( '' !== $portal_status ? $portal_status : 'legacy_account' ); ?></td>
								<td>
									<?php
									$badge_tone = 'approved' === $payment_access_badge ? 'success' : ( 'rejected' === $payment_access_badge ? 'danger' : 'pending' );
									$badge_icon = 'success' === $badge_tone ? '✓' : ( 'danger' === $badge_tone ? '!' : '…' );
									?>
									<span class="advit-status-badge is-<?php echo esc_attr( $badge_tone ); ?>"><span aria-hidden="true"><?php echo esc_html( $badge_icon ); ?></span> <?php echo esc_html( $payment_access ); ?></span>
									<?php if ( $student_record ) : ?>
										<div style="margin-top:4px;font-size:12px;line-height:1.4;color:#475569;">
											<?php if ( 'paid' === $billing_mode || $course_fee > 0 || $effective_paid > 0 ) : ?>
												<?php echo esc_html( sprintf( __( 'Fee: NPR %s', 'advit-ems' ), number_format( $course_fee, 0 ) ) ); ?><br>
												<?php echo esc_html( sprintf( __( 'Paid: NPR %s', 'advit-ems' ), number_format( $effective_paid, 0 ) ) ); ?><br>
												<?php if ( $due_amount > 0 ) : ?>
													<strong style="color:#b42318;"><?php echo esc_html( sprintf( __( 'Due: NPR %s', 'advit-ems' ), number_format( $due_amount, 0 ) ) ); ?></strong>
												<?php endif; ?>
											<?php endif; ?>
										</div>
										<?php if ( $pending_qr ) : ?>
											<div style="margin-top:5px;">
												<a class="button button-small" href="<?php echo esc_url( admin_url( 'admin.php?page=advit-student-payments' ) ); ?>"><?php echo esc_html( sprintf( __( 'Pending QR: NPR %s → Approve', 'advit-ems' ), number_format( (float) $pending_qr['amount'], 0 ) ) ); ?></a>
											</div>
										<?php endif; ?>
										<?php if ( $can_record_payment && 'paid' === $billing_mode && $due_amount > 0 ) : ?>
											<details style="margin-top:6px;">
												<summary class="button button-primary button-small" style="cursor:pointer;"><?php esc_html_e( '+ Record payment', 'advit-ems' ); ?></summary>
												<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top:6px;padding:8px;border:1px solid #dcdcde;border-radius:4px;background:#fff;display:flex;flex-direction:column;gap:6px;min-width:170px;">
													<?php wp_nonce_field( 'advit_quick_record_student_payment_' . (int) $user->ID ); ?>
													<input type="hidden" name="action" value="advit_quick_record_student_payment">
													<input type="hidden" name="user_id" value="<?php echo esc_attr( (string) $user->ID ); ?>">
													<input type="hidden" name="student_id" value="<?php echo esc_attr( (string) $student_record->id ); ?>">
													<label style="font-size:11px;font-weight:600;"><?php esc_html_e( 'Amount (NPR)', 'advit-ems' ); ?>
														<input type="number" name="amount" min="0.01" max="<?php echo esc_attr( (string) $due_amount ); ?>" step="0.01" value="<?php echo esc_attr( number_format( $due_amount, 2, '.', '' ) ); ?>" style="width:100%;" required>
													</label>
													<label style="font-size:11px;font-weight:600;"><?php esc_html_e( 'Method', 'advit-ems' ); ?>
														<select name="payment_method" style="width:100%;">
															<?php foreach ( $payment_methods as $method_key => $method_label ) : ?>
																<option value="<?php echo esc_attr( $method_key ); ?>" <?php selected( $method_key, 'cash' ); ?>><?php echo esc_html( $method_label ); ?></option>
															<?php endforeach; ?>
														</select>
													</label>
													<label style="font-size:11px;font-weight:600;"><?php esc_html_e( 'Note (optional)', 'advit-ems' ); ?>
														<input type="text" name="note" maxlength="200" placeholder="<?php esc_attr_e( 'e.g. Hand cash received', 'advit-ems' ); ?>" style="width:100%;">
													</label>
													<button type="submit" class="button button-primary button-small"><?php esc_html_e( 'Save & approve payment', 'advit-ems' ); ?></button>
												</form>
											</details>
										<?php endif; ?>
										<?php if ( $can_edit_billing ) : ?>
											<details style="margin-top:5px;">
												<summary style="cursor:pointer;font-size:11px;color:#2271b1;"><?php esc_html_e( 'Edit fee / mode', 'advit-ems' ); ?></summary>
												<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top:6px;padding:8px;border:1px solid #dcdcde;border-radius:4px;background:#fff;display:flex;flex-direction:column;gap:6px;min-width:170px;">
													<?php wp_nonce_field( 'advit_update_student_billing_' . (int) $user->ID ); ?>
													<input type="hidden" name="action" value="advit_update_student_billing">
													<input type="hidden" name="user_id" value="<?php echo esc_attr( (string) $user->ID ); ?>">
													<input type="hidden" name="student_id" value="<?php echo esc_attr( (string) $student_record->id ); ?>">
													<label style="font-size:11px;font-weight:600;"><?php esc_html_e( 'Mode', 'advit-ems' ); ?>
														<select name="billing_mode" style="width:100%;">
															<option value="paid" <?php selected( $billing_mode, 'paid' ); ?>><?php esc_html_e( 'Paid (fee required)', 'advit-ems' ); ?></option>
															<option value="free" <?php selected( $billing_mode, 'free' ); ?>><?php esc_html_e( 'Free (full access)', 'advit-ems' ); ?></option>
														</select>
													</label>
													<label style="font-size:11px;font-weight:600;"><?php esc_html_e( 'Course fee (NPR)', 'advit-ems' ); ?>
														<input type="number" name="total_fee" min="0" step="0.01" value="<?php echo esc_attr( number_format( $course_fee, 2, '.', '' ) ); ?>" style="width:100%;">
													</label>
													<button type="submit" class="button button-small"><?php esc_html_e( 'Save fee / mode', 'advit-ems' ); ?></button>
												</form>
											</details>
										<?php endif; ?>
									<?php endif; ?>
								</td>
								<td>
									<?php if ( $student_record && 'approved' === $portal_status ) : ?>
										<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
											<?php wp_nonce_field( 'advit_update_student_course_end_' . (int) $user->ID ); ?>
											<input type="hidden" name="action" value="advit_update_student_course_end">
											<input type="hidden" name="user_id" value="<?php echo esc_attr( (string) $user->ID ); ?>">
											<label class="screen-reader-text" for="advit-course-end-<?php echo esc_attr( (string) $user->ID ); ?>"><?php echo esc_html( sprintf( __( 'Course end date for %s', 'advit-ems' ), $user->display_name ) ); ?></label>
											<input id="advit-course-end-<?php echo esc_attr( (string) $user->ID ); ?>" type="date" name="course_end_date" value="<?php echo esc_attr( $course_end_date ); ?>" min="<?php echo esc_attr( current_time( 'Y-m-d' ) ); ?>" required>
											<button type="submit" class="button"><?php esc_html_e( 'Save / extend', 'advit-ems' ); ?></button>
										</form>
										<?php if ( '' === $course_end_date ) : ?><span class="description"><?php esc_html_e( 'No end date is set yet.', 'advit-ems' ); ?></span><?php endif; ?>
									<?php else : ?>
										<span class="description"><?php esc_html_e( 'No active student course record.', 'advit-ems' ); ?></span>
									<?php endif; ?>
								</td>
								<td>
									<?php if ( 'closed' === $account_status ) : ?>
										<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline-block;margin:0 6px 6px 0">
											<?php wp_nonce_field( 'advit_manage_student_account_' . $user->ID ); ?>
											<input type="hidden" name="action" value="advit_manage_student_account">
											<input type="hidden" name="user_id" value="<?php echo esc_attr( (string) $user->ID ); ?>">
											<input type="hidden" name="account_action" value="reactivate">
											<button type="submit" class="button button-primary"><?php esc_html_e( 'Reactivate', 'advit-ems' ); ?></button>
										</form>
									<?php else : ?>
										<?php if ( 'approved' === $portal_status ) : ?>
											<?php foreach ( array( 'suspend' => __( 'Suspend', 'advit-ems' ), 'reactivate' => __( 'Reactivate', 'advit-ems' ) ) as $action => $label ) : ?>
												<?php if ( ( 'suspend' === $action && 'active' !== $account_status ) || ( 'reactivate' === $action && 'suspended' !== $account_status ) ) : ?>
													<?php continue; ?>
												<?php endif; ?>
												<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline-block;margin:0 6px 6px 0">
													<?php wp_nonce_field( 'advit_manage_student_account_' . $user->ID ); ?>
													<input type="hidden" name="action" value="advit_manage_student_account">
													<input type="hidden" name="user_id" value="<?php echo esc_attr( (string) $user->ID ); ?>">
													<input type="hidden" name="account_action" value="<?php echo esc_attr( $action ); ?>">
													<button type="submit" class="button"><?php echo esc_html( $label ); ?></button>
												</form>
											<?php endforeach; ?>
										<?php endif; ?>
										<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline-block;margin:0 6px 6px 0" onsubmit="return confirm('<?php echo esc_js( __( 'Close this student account and remove portal access? You can reactivate it later.', 'advit-ems' ) ); ?>');">
											<?php wp_nonce_field( 'advit_manage_student_account_' . $user->ID ); ?>
											<input type="hidden" name="action" value="advit_manage_student_account">
											<input type="hidden" name="user_id" value="<?php echo esc_attr( (string) $user->ID ); ?>">
											<input type="hidden" name="account_action" value="close">
											<button type="submit" class="button"><?php esc_html_e( 'Close account', 'advit-ems' ); ?></button>
										</form>
									<?php endif; ?>
									<?php if ( self::can_delete_student_account( $user ) ) : ?>
										<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline-block;margin:0 6px 6px 0" onsubmit="return confirm('<?php echo esc_js( __( 'Permanently delete this student login account? Historical student and payment records will be archived and preserved.', 'advit-ems' ) ); ?>');">
											<?php wp_nonce_field( 'advit_manage_student_account_' . $user->ID ); ?>
											<input type="hidden" name="action" value="advit_manage_student_account">
											<input type="hidden" name="user_id" value="<?php echo esc_attr( (string) $user->ID ); ?>">
											<input type="hidden" name="account_action" value="delete">
											<button type="submit" class="button button-link-delete"><?php esc_html_e( 'Delete account', 'advit-ems' ); ?></button>
										</form>
									<?php endif; ?>
								</td>
							</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>
		</div>
		<?php
	}

	public static function handle_update_course_end(): void {
		if ( ! current_user_can( 'advit_manage_staff' ) && ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Forbidden', 'advit-ems' ), '', array( 'response' => 403 ) );
		}
		$user_id = absint( $_POST['user_id'] ?? 0 );
		check_admin_referer( 'advit_update_student_course_end_' . $user_id );
		$user = get_user_by( 'id', $user_id );
		if ( ! $user || ! in_array( 'advit_student', (array) $user->roles, true ) || 'approved' !== get_user_meta( $user_id, 'advit_portal_status', true ) ) {
			wp_die( esc_html__( 'This is not an approved student account.', 'advit-ems' ), '', array( 'response' => 400 ) );
		}
		$course_end_date = self::normalize_course_end_date( wp_unslash( $_POST['course_end_date'] ?? '' ) );
		if ( is_wp_error( $course_end_date ) ) {
			wp_die( esc_html( $course_end_date->get_error_message() ), '', array( 'response' => 400 ) );
		}

		global $wpdb;
		$table = $wpdb->prefix . 'advit_students';
		$student = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT id, course_end_date FROM {$table} WHERE user_id = %d AND archived = 0 LIMIT 1",
				$user_id
			)
		);
		if ( ! $student ) {
			wp_die( esc_html__( 'No active student course record was found.', 'advit-ems' ), '', array( 'response' => 404 ) );
		}
		$updated = $wpdb->update(
			$table,
			array(
				'course_end_date' => $course_end_date,
				'updated_at' => current_time( 'mysql' ),
			),
			array( 'id' => (int) $student->id ),
			array( '%s', '%s' ),
			array( '%d' )
		);
		if ( false === $updated ) {
			error_log( 'ADVIT student course end date could not be updated for user ID ' . $user_id . ': ' . $wpdb->last_error );
			wp_die( esc_html__( 'The course end date could not be saved. Please try again.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		advit_audit( 'student_course_end_date_updated', 'students', (int) $student->id, array( 'user_id' => $user_id, 'old_date' => (string) $student->course_end_date, 'new_date' => $course_end_date ) );
		wp_safe_redirect( add_query_arg( 'account_updated', 'course_date_saved', admin_url( 'admin.php?page=advit-student-accounts' ) ) );
		exit;
	}

	/**
	 * Record a verified manual payment directly from Student Accounts to update balance and unlock portal access.
	 *
	 * @return void
	 */
	public static function handle_quick_record_payment(): void {
		if ( ! current_user_can( 'manage_options' ) && ( ! function_exists( 'advit_user_can' ) || ! advit_user_can( 'payments', 'add' ) ) ) {
			wp_die( esc_html__( 'Forbidden', 'advit-ems' ), '', array( 'response' => 403 ) );
		}
		$user_id = absint( $_POST['user_id'] ?? 0 );
		$student_id = absint( $_POST['student_id'] ?? 0 );
		check_admin_referer( 'advit_quick_record_student_payment_' . $user_id );

		$raw_amount = $_POST['amount'] ?? '';
		$amount = is_scalar( $raw_amount ) && is_numeric( $raw_amount ) ? round( (float) $raw_amount, 2 ) : 0.0;
		$method = isset( $_POST['payment_method'] ) && is_string( $_POST['payment_method'] ) ? sanitize_key( wp_unslash( $_POST['payment_method'] ) ) : 'cash';
		$note = isset( $_POST['note'] ) && is_string( $_POST['note'] ) ? sanitize_text_field( wp_unslash( $_POST['note'] ) ) : '';
		if ( '' === $note ) {
			$note = __( 'Recorded & approved from Student Accounts', 'advit-ems' );
		}
		if ( $student_id <= 0 || ! is_finite( $amount ) || $amount <= 0 ) {
			wp_die( esc_html__( 'Enter a valid payment amount greater than zero.', 'advit-ems' ), '', array( 'response' => 400 ) );
		}

		global $wpdb;
		$student = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT id, user_id, total_fee, total_paid, billing_mode FROM {$wpdb->prefix}advit_students WHERE id = %d AND user_id = %d AND archived = 0 LIMIT 1",
				$student_id,
				$user_id
			)
		);
		if ( ! $student ) {
			wp_die( esc_html__( 'Active student record not found.', 'advit-ems' ), '', array( 'response' => 404 ) );
		}

		$result = Advit_Payments::add_payment( $student_id, $amount, $method, $note );
		if ( is_wp_error( $result ) ) {
			wp_die( esc_html( $result->get_error_message() ), '', array( 'response' => 400 ) );
		}

		if ( $user_id > 0 && method_exists( $wpdb, 'insert' ) ) {
			$wpdb->insert(
				$wpdb->prefix . 'advit_notifications',
				array(
					'user_id'    => $user_id,
					'title'      => __( 'Payment verified', 'advit-ems' ),
					'message'    => sprintf( __( 'Your payment of NPR %s has been verified and recorded.', 'advit-ems' ), number_format( $amount, 2 ) ),
					'link'       => 'student-dashboard/#advit-dashboard-fees',
					'type'       => 'payment_verified',
					'is_read'    => 0,
					'created_at' => current_time( 'mysql' ),
				),
				array( '%d', '%s', '%s', '%s', '%s', '%d', '%s' )
			);
		}

		wp_safe_redirect(
			add_query_arg(
				array(
					'account_updated' => 'payment_recorded',
					'paid_amount'     => number_format( $amount, 2, '.', '' ),
				),
				admin_url( 'admin.php?page=advit-student-accounts' )
			)
		);
		exit;
	}

	/**
	 * Update a student's billing mode (paid/free) and total course fee directly from Student Accounts.
	 *
	 * @return void
	 */
	public static function handle_update_student_billing(): void {
		if ( ! current_user_can( 'manage_options' ) && ! current_user_can( 'advit_manage_staff' ) ) {
			wp_die( esc_html__( 'Forbidden', 'advit-ems' ), '', array( 'response' => 403 ) );
		}
		$user_id = absint( $_POST['user_id'] ?? 0 );
		$student_id = absint( $_POST['student_id'] ?? 0 );
		check_admin_referer( 'advit_update_student_billing_' . $user_id );

		$billing_mode = isset( $_POST['billing_mode'] ) && is_string( $_POST['billing_mode'] ) ? sanitize_key( wp_unslash( $_POST['billing_mode'] ) ) : 'paid';
		$raw_fee = $_POST['total_fee'] ?? '0';
		$total_fee = is_scalar( $raw_fee ) && is_numeric( $raw_fee ) ? round( (float) $raw_fee, 2 ) : -1.0;

		if ( ! in_array( $billing_mode, array( 'free', 'paid' ), true ) || ! is_finite( $total_fee ) || $total_fee < 0 ) {
			wp_die( esc_html__( 'Invalid billing mode or course fee.', 'advit-ems' ), '', array( 'response' => 400 ) );
		}
		if ( 'paid' === $billing_mode && $total_fee <= 0 ) {
			wp_die( esc_html__( 'Enter a course fee greater than zero for a Paid student, or choose Free for full access.', 'advit-ems' ), '', array( 'response' => 400 ) );
		}

		global $wpdb;
		$table = $wpdb->prefix . 'advit_students';
		$student = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT id, billing_mode, total_fee FROM {$table} WHERE id = %d AND user_id = %d AND archived = 0 LIMIT 1",
				$student_id,
				$user_id
			)
		);
		if ( ! $student ) {
			wp_die( esc_html__( 'Active student record not found.', 'advit-ems' ), '', array( 'response' => 404 ) );
		}

		$updated = $wpdb->update(
			$table,
			array(
				'billing_mode' => $billing_mode,
				'total_fee'    => 'free' === $billing_mode ? 0.0 : $total_fee,
				'updated_at'   => current_time( 'mysql' ),
			),
			array( 'id' => $student_id ),
			array( '%s', '%f', '%s' ),
			array( '%d' )
		);
		if ( false === $updated ) {
			wp_die( esc_html__( 'Student billing settings could not be updated. Please try again.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}

		advit_audit(
			'student_billing_updated',
			'students',
			$student_id,
			array(
				'user_id'          => $user_id,
				'old_billing_mode' => (string) $student->billing_mode,
				'new_billing_mode' => $billing_mode,
				'old_total_fee'    => (float) $student->total_fee,
				'new_total_fee'    => 'free' === $billing_mode ? 0.0 : $total_fee,
			)
		);

		wp_safe_redirect( add_query_arg( 'account_updated', 'billing_saved', admin_url( 'admin.php?page=advit-student-accounts' ) ) );
		exit;
	}

	public static function can_delete_student_account( $user ): bool {
		if ( ! ( $user instanceof WP_User ) ) {
			return false;
		}
		$roles = (array) $user->roles;
		return in_array( 'advit_student', $roles, true )
			&& (int) $user->ID !== get_current_user_id()
			&& empty( array_diff( $roles, array( 'advit_student' ) ) )
			&& ! user_can( $user, 'manage_options' )
			&& ! user_can( $user, 'advit_manage_staff' );
	}

	public static function handle_account_management(): void {
		if ( ! current_user_can( 'advit_manage_staff' ) && ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Forbidden', 'advit-ems' ), '', array( 'response' => 403 ) );
		}
		$user_id = absint( $_POST['user_id'] ?? 0 );
		check_admin_referer( 'advit_manage_student_account_' . $user_id );
		$action = sanitize_key( wp_unslash( $_POST['account_action'] ?? '' ) );
		$user = get_user_by( 'id', $user_id );
		$portal_status = (string) get_user_meta( $user_id, 'advit_portal_status', true );
		$current_status = (string) get_user_meta( $user_id, 'advit_account_status', true );
		$current_status = in_array( $current_status, array( 'suspended', 'closed' ), true ) ? $current_status : 'active';

		if (
			! $user
			|| ! in_array( 'advit_student', (array) $user->roles, true )
			|| ! in_array( $action, array( 'suspend', 'reactivate', 'close', 'delete' ), true )
			|| ( 'suspend' === $action && 'approved' !== $portal_status )
			|| ( 'reactivate' === $action && 'closed' !== $current_status && 'approved' !== $portal_status )
		) {
			wp_die( esc_html__( 'Invalid student account action.', 'advit-ems' ), '', array( 'response' => 400 ) );
		}

		if ( 'delete' === $action ) {
			if ( ! self::can_delete_student_account( $user ) ) {
				wp_die( esc_html__( 'This account cannot be deleted here. Admin, staff, and your current account are protected.', 'advit-ems' ), '', array( 'response' => 403 ) );
			}
			global $wpdb;
			$table = $wpdb->prefix . 'advit_students';
			$student_code = (string) get_user_meta( $user_id, 'advit_student_code', true );
			$user_email = (string) $user->user_email;
			$archived_email = (string) get_user_meta( $user_id, 'advit_archived_student_email', true );
			if ( is_email( $archived_email ) ) {
				$user_email = $archived_email;
			}
			$linked_rows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT id FROM {$table} WHERE user_id = %d",
					$user_id
				)
			);
			require_once ABSPATH . 'wp-admin/includes/user.php';
			$deleted = wp_delete_user( $user_id, get_current_user_id() );
			if ( ! $deleted ) {
				error_log( 'ADVIT student account deletion failed for user ID ' . $user_id );
				advit_audit( 'student_account_delete_failed', 'students', $user_id, array( 'email' => $user_email ) );
				wp_die( esc_html__( 'The student account could not be deleted. Please try again.', 'advit-ems' ), '', array( 'response' => 500 ) );
			}
			$archived_count = 0;
			if ( is_array( $linked_rows ) && ! empty( $linked_rows ) ) {
				$now = current_time( 'mysql' );
				$updated = $wpdb->query(
					$wpdb->prepare(
						"UPDATE {$table} SET archived = 1, status = %s, user_id = NULL, updated_at = %s WHERE user_id = %d",
						'archived',
						$now,
						$user_id
					)
				);
				if ( false === $updated ) {
					error_log( 'ADVIT student records could not be archived after deleting user ID ' . $user_id . ': ' . $wpdb->last_error );
				} else {
					$archived_count = (int) $updated;
				}
			}
			clean_user_cache( $user_id );
			advit_audit(
				'student_account_deleted',
				'students',
				$user_id,
				array(
					'email'                    => $user_email,
					'student_code'             => $student_code,
					'student_records_archived' => $archived_count,
				)
			);
			wp_safe_redirect( add_query_arg( 'account_updated', 'deleted', admin_url( 'admin.php?page=advit-student-accounts' ) ) );
			exit;
		}

		if (
			( 'suspend' === $action && 'active' !== $current_status )
			|| ( 'reactivate' === $action && ! in_array( $current_status, array( 'suspended', 'closed' ), true ) )
			|| ( 'close' === $action && 'closed' === $current_status )
		) {
			wp_die( esc_html__( 'This account has already changed to that status. Refresh the page and try again.', 'advit-ems' ), '', array( 'response' => 409 ) );
		}

		$new_status = 'suspend' === $action ? 'suspended' : ( 'close' === $action ? 'closed' : 'active' );
		update_user_meta( $user_id, 'advit_account_status', $new_status );

		$redirect_args = array( 'account_updated' => $new_status );
		$restored_email = false;
		if ( 'reactivate' === $action && 'closed' === $current_status ) {
			$archived_email = (string) get_user_meta( $user_id, 'advit_archived_student_email', true );
			$current_email = (string) $user->user_email;
			if ( is_email( $archived_email ) && str_ends_with( strtolower( $current_email ), '@advit.invalid' ) ) {
				$email_owner = email_exists( $archived_email );
				if ( ! $email_owner || (int) $email_owner === $user_id ) {
					$updated_user = wp_update_user(
						array(
							'ID'         => $user_id,
							'user_email' => $archived_email,
						)
					);
					if ( ! is_wp_error( $updated_user ) && $updated_user ) {
						delete_user_meta( $user_id, 'advit_archived_student_email' );
						$restored_email = true;
					}
				} else {
					$redirect_args['email_kept'] = '1';
				}
			}
		}

		advit_audit(
			'student_account_' . $new_status,
			'students',
			$user_id,
			array(
				'email'          => $user->user_email,
				'previous'       => $current_status,
				'restored_email' => $restored_email,
			)
		);
		wp_safe_redirect( add_query_arg( $redirect_args, admin_url( 'admin.php?page=advit-student-accounts' ) ) );
		exit;
	}

	public static function enforce_account_status(): void {
		if ( ! is_user_logged_in() ) {
			return;
		}
		$user = wp_get_current_user();
		if ( ! in_array( 'advit_student', (array) $user->roles, true ) ) {
			return;
		}
		$status = (string) get_user_meta( $user->ID, 'advit_account_status', true );
		if ( ! in_array( $status, array( 'suspended', 'closed' ), true ) ) {
			return;
		}
		wp_logout();
		if ( ( function_exists( 'wp_doing_ajax' ) && wp_doing_ajax() ) || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			wp_die( esc_html__( 'This student account no longer has portal access.', 'advit-ems' ), '', array( 'response' => 403 ) );
		}
		wp_safe_redirect( add_query_arg( 'account_status', $status, home_url( '/student-login/' ) ) );
		exit;
	}

	public static function block_expired_course_actions(): void {
		if ( ! is_user_logged_in() ) {
			return;
		}
		$user = wp_get_current_user();
		if ( ! in_array( 'advit_student', (array) $user->roles, true ) ) {
			return;
		}
		$action = isset( $_REQUEST['action'] ) && is_string( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( $_REQUEST['action'] ) ) : '';
		$is_course_action = str_starts_with( $action, 'advit_learning_' )
			|| str_starts_with( $action, 'advit_abroad_' )
			|| 'advit_request_class_session' === $action;
		if ( ! $is_course_action ) {
			return;
		}
		global $wpdb;
		$course_end_date = (string) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT course_end_date FROM {$wpdb->prefix}advit_students WHERE user_id = %d AND archived = 0 LIMIT 1",
				(int) $user->ID
			)
		);
		if ( Advit_Portals::is_course_access_expired( $course_end_date ) ) {
			wp_die(
				esc_html__( 'Your course access period has ended. Please contact the ADVIT administrator if you need an extension.', 'advit-ems' ),
				'',
				array( 'response' => 403 )
			);
		}
	}

	public static function render_page(): void {
		if ( ! current_user_can( 'advit_manage_staff' ) && ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Forbidden', 'advit-ems' ), '', array( 'response' => 403 ) );
		}
		$users = get_users(
			array(
				'role'       => 'advit_student',
				'number'     => 200,
				'meta_query' => array(
					'relation' => 'AND',
					array(
						'key' => 'advit_portal_status',
						'value' => 'pending_verification',
					),
					array(
						'key' => 'advit_email_verified',
						'value' => '1',
					),
				),
				'orderby'    => 'registered',
				'order'      => 'ASC',
			)
		);
		?>
		<div class="wrap advit-ems-wrap">
			<h1><?php esc_html_e( 'Student Portal Approval Queue', 'advit-ems' ); ?></h1>
			<p><?php esc_html_e( 'Approve verified registrations to generate a unique student code and activate portal access, or reject requests you cannot verify.', 'advit-ems' ); ?></p>
			<?php if ( empty( $users ) ) : ?>
				<div class="advit-ems-card"><p><?php esc_html_e( 'No pending student registrations.', 'advit-ems' ); ?></p></div>
			<?php else : ?>
				<table class="wp-list-table widefat fixed striped">
					<thead><tr><th><?php esc_html_e( 'Applicant', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Contact', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Course and target', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Destination', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Requested', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Review', 'advit-ems' ); ?></th></tr></thead>
					<tbody>
						<?php foreach ( $users as $user ) : ?>
							<tr>
								<td><strong><?php echo esc_html( $user->display_name ); ?></strong><br><code><?php echo esc_html( (string) get_user_meta( $user->ID, 'advit_archived_student_email', true ) ?: $user->user_email ); ?></code></td>
								<td><?php echo esc_html( (string) get_user_meta( $user->ID, 'advit_phone', true ) ); ?></td>
								<td><?php echo esc_html( (string) get_user_meta( $user->ID, 'advit_course_interest', true ) ); ?><br><strong><?php echo esc_html( (string) get_user_meta( $user->ID, 'advit_target_score', true ) ); ?></strong></td>
								<td><?php echo esc_html( (string) get_user_meta( $user->ID, 'advit_target_country', true ) ); ?></td>
								<td><?php echo esc_html( $user->user_registered ); ?></td>
								<td>
									<?php echo Advit_Admin::status_badge( 'pending' ); ?>
									<?php foreach ( array( 'approve' => __( 'Approve', 'advit-ems' ), 'reject' => __( 'Reject', 'advit-ems' ) ) as $decision => $label ) : ?>
										<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline-block">
											<?php wp_nonce_field( 'advit_review_student_' . $user->ID ); ?>
											<input type="hidden" name="action" value="advit_review_student">
											<input type="hidden" name="user_id" value="<?php echo esc_attr( (string) $user->ID ); ?>">
											<input type="hidden" name="decision" value="<?php echo esc_attr( $decision ); ?>">
											<?php if ( 'approve' === $decision ) : ?>
												<label><?php esc_html_e( 'Enrollment:', 'advit-ems' ); ?>
													<select name="billing_mode">
														<option value="paid" selected><?php esc_html_e( 'Paid (full fee required)', 'advit-ems' ); ?></option>
														<option value="free"><?php esc_html_e( 'Free (unlock now)', 'advit-ems' ); ?></option>
													</select>
												</label>
												<label><?php esc_html_e( 'Course fee (NPR):', 'advit-ems' ); ?>
													<input type="number" name="course_fee" min="0" step="0.01" value="0" style="width:110px" />
												</label>
												<label><?php esc_html_e( 'Course access until:', 'advit-ems' ); ?>
													<input type="date" name="course_end_date" min="<?php echo esc_attr( current_time( 'Y-m-d' ) ); ?>" required />
												</label>
											<?php endif; ?>
											<button type="submit" class="button <?php echo 'approve' === $decision ? 'button-primary' : 'button-secondary'; ?>"><?php echo esc_html( $label ); ?></button>
										</form>
									<?php endforeach; ?>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</div>
		<?php
	}

	public static function handle_review(): void {
		if ( ! current_user_can( 'advit_manage_staff' ) && ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Forbidden', 'advit-ems' ), '', array( 'response' => 403 ) );
		}
		$user_id = absint( $_POST['user_id'] ?? 0 );
		check_admin_referer( 'advit_review_student_' . $user_id );
		$decision = sanitize_key( wp_unslash( $_POST['decision'] ?? '' ) );
		$user = get_user_by( 'id', $user_id );
		if ( ! $user || ! in_array( 'advit_student', (array) $user->roles, true ) || ! in_array( $decision, array( 'approve', 'reject' ), true ) ) {
			wp_die( esc_html__( 'Invalid student review request.', 'advit-ems' ), '', array( 'response' => 400 ) );
		}

		if ( 'approve' === $decision ) {
			if ( '1' !== (string) get_user_meta( $user_id, 'advit_email_verified', true ) ) {
				wp_die( esc_html__( 'Verify the applicant’s email address before approving this student account.', 'advit-ems' ), '', array( 'response' => 409 ) );
			}
			$billing_mode = sanitize_key( wp_unslash( $_POST['billing_mode'] ?? 'paid' ) );
			if ( ! in_array( $billing_mode, array( 'free', 'paid' ), true ) ) {
				wp_die( esc_html__( 'Choose either a free or paid enrollment option.', 'advit-ems' ), '', array( 'response' => 400 ) );
			}
			$course_fee = max( 0.0, (float) wp_unslash( $_POST['course_fee'] ?? 0 ) );
			if ( 'paid' === $billing_mode && $course_fee <= 0 ) {
				wp_die( esc_html__( 'Enter a course fee greater than zero for a paid enrollment. Choose Free if no payment is required.', 'advit-ems' ), '', array( 'response' => 400 ) );
			}
			$course_end_date = self::normalize_course_end_date( wp_unslash( $_POST['course_end_date'] ?? '' ) );
			if ( is_wp_error( $course_end_date ) ) {
				wp_die( esc_html( $course_end_date->get_error_message() ), '', array( 'response' => 400 ) );
			}
			$student_code = self::create_student_record( $user, $billing_mode, 'free' === $billing_mode ? 0.0 : $course_fee, $course_end_date );
			if ( is_wp_error( $student_code ) ) {
				wp_die( esc_html( $student_code->get_error_message() ), '', array( 'response' => 500 ) );
			}
			update_user_meta( $user_id, 'advit_portal_status', 'approved' );
			update_user_meta( $user_id, 'advit_student_code', $student_code );
		} else {
			update_user_meta( $user_id, 'advit_portal_status', 'rejected' );
		}
		global $wpdb;
		$wpdb->update(
			$wpdb->prefix . 'advit_inquiries',
			array(
				'status' => 'approve' === $decision ? 'approved' : 'rejected',
				'updated_at' => current_time( 'mysql' ),
			),
			array(
				'email' => $user->user_email,
				'inquiry_type' => 'portal_access',
			),
			array( '%s', '%s' ),
			array( '%s', '%s' )
		);

		advit_audit( 'student_registration_' . $decision, 'students', $user_id, array( 'decision' => $decision ) );
		wp_safe_redirect( add_query_arg( 'reviewed', $decision, admin_url( 'admin.php?page=advit-student-approvals' ) ) );
		exit;
	}

	public static function block_unapproved_login( $user ) {
		if ( $user instanceof WP_User && in_array( 'advit_student', (array) $user->roles, true ) ) {
			$account_status = (string) get_user_meta( $user->ID, 'advit_account_status', true );
			if ( in_array( $account_status, array( 'suspended', 'closed' ), true ) ) {
				$message = 'closed' === $account_status
					? __( 'This student account is closed. Please contact ADVIT Global Education.', 'advit-ems' )
					: __( 'This student account is temporarily suspended. Please contact ADVIT Global Education.', 'advit-ems' );
				return new WP_Error( 'advit_student_' . $account_status, $message );
			}
		}
		if ( $user instanceof WP_User && in_array( 'advit_student', (array) $user->roles, true ) && 'approved' !== get_user_meta( $user->ID, 'advit_portal_status', true ) ) {
			$status = get_user_meta( $user->ID, 'advit_portal_status', true );
			if ( '' === $status ) {
				global $wpdb;
				$linked_student = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$wpdb->prefix}advit_students WHERE user_id = %d AND archived = 0 LIMIT 1", $user->ID ) );
				if ( $linked_student ) {
					return $user;
				}
			}
			if ( 'pending_verification' === $status && '1' === (string) get_user_meta( $user->ID, 'advit_email_verified', true ) ) {
				return $user;
			}
			$message = 'rejected' === $status
				? __( 'This student portal registration was rejected. Please contact ADVIT Global Education.', 'advit-ems' )
				: ( '1' !== (string) get_user_meta( $user->ID, 'advit_email_verified', true )
					? __( 'Please verify your email using the activation link we sent before signing in. Check your spam folder, or contact ADVIT if the link has expired.', 'advit-ems' )
					: __( 'Your email is verified and your student portal account is awaiting institute approval.', 'advit-ems' ) );
			return new WP_Error( 'advit_student_pending', $message );
		}
		return $user;
	}

	private static function create_student_record( WP_User $user, string $billing_mode, float $course_fee, string $course_end_date ): string|WP_Error {
		global $wpdb;
		$table = $wpdb->prefix . 'advit_students';
		$existing_row = $wpdb->get_row( $wpdb->prepare( "SELECT id, student_code FROM {$table} WHERE user_id = %d LIMIT 1", $user->ID ) );
		if ( ! $existing_row ) {
			$phone = (string) get_user_meta( $user->ID, 'advit_phone', true );
			if ( is_email( $user->user_email ) ) {
				$existing_row = $wpdb->get_row( $wpdb->prepare( "SELECT id, student_code FROM {$table} WHERE archived = 0 AND email = %s LIMIT 1", $user->user_email ) );
			}
			if ( ! $existing_row && '' !== $phone ) {
				$existing_row = $wpdb->get_row( $wpdb->prepare( "SELECT id, student_code FROM {$table} WHERE archived = 0 AND phone = %s LIMIT 1", $phone ) );
			}
		}
		if ( $existing_row ) {
			$existing = (string) $existing_row->student_code;
			$updated = $wpdb->update(
				$table,
				array(
					'user_id' => $user->ID,
					'full_name' => $user->display_name,
					'phone' => (string) get_user_meta( $user->ID, 'advit_phone', true ),
					'email' => $user->user_email,
					'billing_mode' => $billing_mode,
					'total_fee' => $course_fee,
					'course_end_date' => $course_end_date,
					'updated_at' => current_time( 'mysql' ),
				),
				array( 'id' => (int) $existing_row->id )
			);
			if ( false === $updated ) {
				error_log( 'ADVIT student course enrollment could not be updated for user ID ' . (int) $user->ID . ': ' . $wpdb->last_error );
				return new WP_Error( 'advit_student_update_failed', __( 'The student course record could not be updated. Please retry the approval.', 'advit-ems' ) );
			}
			return $existing;
		}
		$year = wp_date( 'Y' );
		$prefix = 'ADV-' . $year . '-';
		$last = (string) $wpdb->get_var( $wpdb->prepare( "SELECT student_code FROM {$table} WHERE student_code LIKE %s ORDER BY id DESC LIMIT 1", $wpdb->esc_like( $prefix ) . '%' ) );
		$sequence = 1;
		if ( preg_match( '/^ADV-' . preg_quote( $year, '/' ) . '-(\d+)$/', $last, $matches ) ) {
			$sequence = (int) $matches[1] + 1;
		}
		$student_code = $prefix . str_pad( (string) $sequence, 4, '0', STR_PAD_LEFT );
		while ( $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE student_code = %s LIMIT 1", $student_code ) ) ) {
			++$sequence;
			$student_code = $prefix . str_pad( (string) $sequence, 4, '0', STR_PAD_LEFT );
		}
		$now = current_time( 'mysql' );
		$exam_type = sanitize_key( (string) get_user_meta( $user->ID, 'advit_exam_type', true ) );
		$course_slug = Advit_Students::course_slug_for_exam_type( $exam_type );
		if ( '' === $course_slug ) {
			$course_interest = strtolower( (string) get_user_meta( $user->ID, 'advit_course_interest', true ) );
			$course_slug = str_contains( $course_interest, 'pte' ) ? 'pte' : ( str_contains( $course_interest, 'toefl' ) ? 'toefl' : ( str_contains( $course_interest, 'duolingo' ) ? 'duolingo' : ( str_contains( $course_interest, 'foundation' ) ? 'english_foundation' : ( str_contains( $course_interest, 'ielts' ) ? 'ielts' : 'other' ) ) ) );
		}
		$inserted = $wpdb->insert(
			$table,
			array(
				'user_id' => $user->ID,
				'student_code' => $student_code,
				'full_name' => $user->display_name,
				'phone' => (string) get_user_meta( $user->ID, 'advit_phone', true ),
				'email' => $user->user_email,
				'course_slug' => $course_slug,
				'exam_type' => $exam_type,
				'target_score' => (string) get_user_meta( $user->ID, 'advit_target_score', true ),
				'target_country' => (string) get_user_meta( $user->ID, 'advit_target_country', true ),
				'billing_mode' => $billing_mode,
				'total_fee' => $course_fee,
				'admission_date' => current_time( 'Y-m-d' ),
				'course_end_date' => $course_end_date,
				'status' => 'active',
				'archived' => 0,
				'remarks' => __( 'Student portal registration approved by administrator.', 'advit-ems' ),
				'created_at' => $now,
				'updated_at' => $now,
			)
		);
		if ( false === $inserted ) {
			return new WP_Error( 'advit_student_create_failed', __( 'The student record could not be created. Please retry the approval.', 'advit-ems' ) );
		}
		return $student_code;
	}

	private static function normalize_course_end_date( $value ): string|WP_Error {
		$date = sanitize_text_field( is_string( $value ) ? $value : '' );
		$parsed = DateTimeImmutable::createFromFormat( '!Y-m-d', $date, wp_timezone() );
		if ( ! $parsed || $parsed->format( 'Y-m-d' ) !== $date || $date < current_time( 'Y-m-d' ) ) {
			return new WP_Error( 'invalid_course_end_date', __( 'Choose a valid course end date that is today or later.', 'advit-ems' ) );
		}
		return $date;
	}
}
