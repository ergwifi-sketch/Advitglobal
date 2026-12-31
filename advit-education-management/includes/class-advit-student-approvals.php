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
		if ( ! empty( $users ) ) {
			global $wpdb;
			$user_ids = array_map( 'absint', wp_list_pluck( $users, 'ID' ) );
			$placeholders = implode( ', ', array_fill( 0, count( $user_ids ), '%d' ) );
			$records = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT user_id, course_end_date, email FROM {$wpdb->prefix}advit_students WHERE archived = 0 AND user_id IN ({$placeholders})",
					$user_ids
				)
			);
			foreach ( is_array( $records ) ? $records : array() as $record ) {
				$student_records[ (int) $record->user_id ] = $record;
			}
		}
		$notice = isset( $_GET['account_updated'] ) && is_string( $_GET['account_updated'] ) ? sanitize_key( wp_unslash( $_GET['account_updated'] ) ) : '';
		?>
		<div class="wrap advit-ems-wrap">
			<h1><?php esc_html_e( 'Student Accounts', 'advit-ems' ); ?></h1>
			<p><?php esc_html_e( 'Suspend an account temporarily or close portal access while preserving its student and payment records. Set or extend a course end date here; course access is blocked after that date. Payment access is Full only after the complete course fee is verified. Reopening is available for suspended accounts.', 'advit-ems' ); ?></p>
			<?php if ( 'suspended' === $notice || 'closed' === $notice || 'active' === $notice ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Student account status updated.', 'advit-ems' ); ?></p></div>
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
							$course_fee = $student_record ? (float) $student_record->total_fee : 0.0;
							$payment_access = 'No fee set';
							$payment_access_status = 'pending';
							if ( $course_fee > 0 ) {
								if ( $effective_paid >= $course_fee ) {
									$payment_access = 'Full access';
									$payment_access_status = 'approved';
								} elseif ( $effective_paid > 0 ) {
									$payment_access = 'Partial access';
									$payment_access_status = 'pending';
								} else {
									$payment_access = 'Payment due';
									$payment_access_status = 'rejected';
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
								<td><span class="advit-management-badge is-<?php echo esc_attr( $payment_access_status ); ?>"><?php echo esc_html( __( $payment_access, 'advit-ems' ) ); ?></span></td>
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
										<span class="description"><?php esc_html_e( 'Portal access is closed.', 'advit-ems' ); ?></span>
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
										<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline-block;margin:0 6px 6px 0" onsubmit="return confirm('<?php echo esc_js( __( 'Close this student account and remove portal access?', 'advit-ems' ) ); ?>');">
											<?php wp_nonce_field( 'advit_manage_student_account_' . $user->ID ); ?>
											<input type="hidden" name="action" value="advit_manage_student_account">
											<input type="hidden" name="user_id" value="<?php echo esc_attr( (string) $user->ID ); ?>">
											<input type="hidden" name="account_action" value="close">
											<button type="submit" class="button button-link-delete"><?php esc_html_e( 'Close account', 'advit-ems' ); ?></button>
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

	public static function handle_account_management(): void {
		if ( ! current_user_can( 'advit_manage_staff' ) && ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Forbidden', 'advit-ems' ), '', array( 'response' => 403 ) );
		}
		$user_id = absint( $_POST['user_id'] ?? 0 );
		check_admin_referer( 'advit_manage_student_account_' . $user_id );
		$action = sanitize_key( wp_unslash( $_POST['account_action'] ?? '' ) );
		$user = get_user_by( 'id', $user_id );
		$portal_status = (string) get_user_meta( $user_id, 'advit_portal_status', true );
		if ( ! $user || ! in_array( 'advit_student', (array) $user->roles, true ) || ! in_array( $action, array( 'suspend', 'reactivate', 'close' ), true ) || ( 'close' !== $action && 'approved' !== $portal_status ) ) {
			wp_die( esc_html__( 'Invalid student account action.', 'advit-ems' ), '', array( 'response' => 400 ) );
		}
		$current_status = (string) get_user_meta( $user_id, 'advit_account_status', true );
		if ( 'closed' === $current_status || ( 'suspend' === $action && 'suspended' === $current_status ) || ( 'reactivate' === $action && 'suspended' !== $current_status ) || ( 'close' === $action && 'closed' === $current_status ) ) {
			wp_die( esc_html__( 'This account has already changed to that status. Refresh the page and try again.', 'advit-ems' ), '', array( 'response' => 409 ) );
		}
		$new_status = 'suspend' === $action ? 'suspended' : ( 'close' === $action ? 'closed' : 'active' );
		update_user_meta( $user_id, 'advit_account_status', $new_status );
		advit_audit( 'student_account_' . $new_status, 'students', $user_id, array( 'email' => $user->user_email ) );
		wp_safe_redirect( add_query_arg( 'account_updated', $new_status, admin_url( 'admin.php?page=advit-student-accounts' ) ) );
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
