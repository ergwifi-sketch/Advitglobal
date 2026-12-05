<?php
/**
 * Student QR payment submissions and staff verification.
 *
 * @package Advit_EMS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Advit_Student_Payments {

	private const SETTINGS_OPTION = 'advit_student_payment_settings';

	public static function init(): void {
		add_action( 'admin_menu', array( __CLASS__, 'register_menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_admin_assets' ) );
		add_action( 'admin_post_advit_submit_student_payment', array( __CLASS__, 'handle_submission' ) );
		add_action( 'admin_post_advit_save_student_payment_settings', array( __CLASS__, 'handle_save_settings' ) );
		add_action( 'admin_post_advit_review_student_payment', array( __CLASS__, 'handle_review' ) );
	}

	public static function enqueue_admin_assets(): void {
		$screen = get_current_screen();
		if ( ! $screen || 'advit-ems_page_advit-student-payments' !== $screen->id ) {
			return;
		}

		wp_enqueue_media();
	}

	public static function register_menu(): void {
		add_submenu_page(
			'advit-ems',
			__( 'Student QR Payments', 'advit-ems' ),
			__( 'Student QR Payments', 'advit-ems' ),
			'advit_ems_access',
			'advit-student-payments',
			array( __CLASS__, 'render_admin_page' )
		);
	}

	public static function render_student_payment_form( int $student_id ): void {
		global $wpdb;
		$settings = self::get_settings();
		$student = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT id, user_id, total_fee, total_paid, billing_mode FROM {$wpdb->prefix}advit_students WHERE id = %d AND archived = 0 LIMIT 1",
				$student_id
			)
		);
		if ( ! $student || (int) $student->user_id !== get_current_user_id() || 'paid' !== (string) $student->billing_mode || (float) $student->total_fee <= (float) $student->total_paid ) {
			return;
		}
		$latest_submission = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT amount, transaction_reference, submitted_at, status FROM {$wpdb->prefix}advit_payment_submissions WHERE student_id = %d ORDER BY id DESC LIMIT 1",
				$student_id
			)
		);
		$status = isset( $_GET['advit_payment'] ) && is_string( $_GET['advit_payment'] ) ? sanitize_key( wp_unslash( $_GET['advit_payment'] ) ) : '';
		?>
		<div class="advit-portal-card advit-student-payment">
			<h2><?php esc_html_e( 'Pay by QR and submit transaction reference', 'advit-ems' ); ?></h2>
			<p><?php printf( esc_html__( 'Remaining balance: NPR %s. Staff will verify the payment before your portal access is updated.', 'advit-ems' ), esc_html( number_format_i18n( max( 0, (float) $student->total_fee - (float) $student->total_paid ), 2 ) ) ); ?></p>
			<?php if ( 'submitted' === $status ) : ?>
				<p class="advit-portal-notice" role="status"><?php esc_html_e( 'Your payment reference was submitted and is waiting for staff verification.', 'advit-ems' ); ?></p>
			<?php elseif ( 'error' === $status ) : ?>
				<p class="advit-portal-error" role="alert"><?php esc_html_e( 'We could not submit that payment reference. Check the amount and reference, then try again or contact ADVIT.', 'advit-ems' ); ?></p>
			<?php endif; ?>
			<?php if ( $latest_submission ) : ?>
				<p><?php echo Advit_Admin::status_badge( (string) $latest_submission->status ); ?> <?php printf( esc_html__( 'Latest payment: NPR %1$s · reference %2$s · %3$s', 'advit-ems' ), esc_html( number_format_i18n( (float) $latest_submission->amount, 2 ) ), esc_html( $latest_submission->transaction_reference ), esc_html( $latest_submission->submitted_at ) ); ?></p>
			<?php endif; ?>
			<?php if ( $latest_submission && 'pending' === (string) $latest_submission->status ) : ?>
				<p><?php esc_html_e( 'This payment is waiting for staff verification. You can submit another payment after the current one is reviewed.', 'advit-ems' ); ?></p>
			<?php elseif ( empty( $settings['enabled'] ) || '' === $settings['qr_image_url'] ) : ?>
				<p><?php esc_html_e( 'Online QR payment is not configured yet. Please contact the ADVIT office to arrange payment.', 'advit-ems' ); ?></p>
			<?php else : ?>
				<?php if ( '' !== $settings['account_name'] ) : ?><p><strong><?php esc_html_e( 'Account:', 'advit-ems' ); ?></strong> <?php echo esc_html( $settings['account_name'] ); ?></p><?php endif; ?>
				<figure class="advit-student-payment-qr"><img src="<?php echo esc_url( $settings['qr_image_url'] ); ?>" alt="<?php esc_attr_e( 'ADVIT payment QR code', 'advit-ems' ); ?>" loading="lazy"></figure>
				<?php if ( '' !== $settings['instructions'] ) : ?><p><?php echo nl2br( esc_html( $settings['instructions'] ) ); ?></p><?php endif; ?>
				<form class="advit-portal-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<?php wp_nonce_field( 'advit_submit_student_payment' ); ?>
					<input type="hidden" name="action" value="advit_submit_student_payment">
					<label><?php esc_html_e( 'Amount paid (NPR)', 'advit-ems' ); ?><input type="number" name="amount" min="0.01" max="<?php echo esc_attr( (string) max( 0, (float) $student->total_fee - (float) $student->total_paid ) ); ?>" step="0.01" required></label>
					<label><?php esc_html_e( 'Transaction reference / ID', 'advit-ems' ); ?><input name="transaction_reference" minlength="4" maxlength="120" autocomplete="off" required></label>
					<button class="advit-portal-button" type="submit"><?php esc_html_e( 'Submit payment for verification', 'advit-ems' ); ?></button>
				</form>
			<?php endif; ?>
		</div>
		<?php
	}

	public static function handle_submission(): void {
		if ( ! is_user_logged_in() ) {
			wp_die( esc_html__( 'Sign in before submitting a payment reference.', 'advit-ems' ), '', array( 'response' => 401 ) );
		}
		check_admin_referer( 'advit_submit_student_payment' );
		$user = wp_get_current_user();
		if ( ! in_array( 'advit_student', (array) $user->roles, true ) || 'approved' !== (string) get_user_meta( $user->ID, 'advit_portal_status', true ) || '1' !== (string) get_user_meta( $user->ID, 'advit_email_verified', true ) ) {
			wp_die( esc_html__( 'Only approved, verified students may submit payment references.', 'advit-ems' ), '', array( 'response' => 403 ) );
		}
		$settings = self::get_settings();
		if ( empty( $settings['enabled'] ) || '' === $settings['qr_image_url'] ) {
			wp_die( esc_html__( 'QR payments are not currently enabled. Contact ADVIT for payment instructions.', 'advit-ems' ), '', array( 'response' => 409 ) );
		}

		$raw_amount = $_POST['amount'] ?? '';
		$raw_reference = $_POST['transaction_reference'] ?? '';
		$amount = is_scalar( $raw_amount ) && is_numeric( $raw_amount ) ? round( (float) $raw_amount, 2 ) : 0.0;
		$reference = is_string( $raw_reference ) ? sanitize_text_field( wp_unslash( $raw_reference ) ) : '';
		if ( ! is_finite( $amount ) || $amount <= 0 || strlen( $reference ) < 4 || strlen( $reference ) > 120 ) {
			self::redirect_student( 'error' );
		}
		global $wpdb;
		$student = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT id, total_fee, total_paid, billing_mode FROM {$wpdb->prefix}advit_students WHERE user_id = %d AND archived = 0 LIMIT 1",
				$user->ID
			)
		);
		if ( ! $student || 'paid' !== (string) $student->billing_mode || (float) $student->total_fee <= (float) $student->total_paid || $amount > (float) $student->total_fee - (float) $student->total_paid ) {
			self::redirect_student( 'error' );
		}
		$pending_count = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$wpdb->prefix}advit_payment_submissions WHERE student_id = %d AND status = 'pending'",
				$student->id
			)
		);
		if ( $pending_count > 0 ) {
			self::redirect_student( 'error' );
		}
		$inserted = $wpdb->insert(
			$wpdb->prefix . 'advit_payment_submissions',
			array(
				'student_id' => (int) $student->id,
				'amount' => $amount,
				'transaction_reference' => $reference,
				'status' => 'pending',
				'submitted_by' => (int) $user->ID,
				'submitted_at' => current_time( 'mysql' ),
			),
			array( '%d', '%f', '%s', '%s', '%d', '%s' )
		);
		if ( false === $inserted ) {
			error_log( 'ADVIT QR payment reference could not be saved: ' . $wpdb->last_error );
			self::redirect_student( 'error' );
		}
		advit_audit( 'student_qr_payment_submitted', 'payments', (int) $wpdb->insert_id, array( 'student_id' => (int) $student->id, 'amount' => $amount ) );
		self::redirect_student( 'submitted' );
	}

	public static function render_admin_page(): void {
		if ( ! self::can_manage() ) {
			wp_die( esc_html__( 'Forbidden', 'advit-ems' ), '', array( 'response' => 403 ) );
		}
		global $wpdb;
		$settings = self::get_settings();
		$submissions = $wpdb->get_results(
			"SELECT p.*, s.full_name, s.student_code FROM {$wpdb->prefix}advit_payment_submissions p LEFT JOIN {$wpdb->prefix}advit_students s ON s.id = p.student_id ORDER BY p.submitted_at DESC LIMIT 100"
		);
		$notice = isset( $_GET['payment_reviewed'] ) && is_string( $_GET['payment_reviewed'] ) ? sanitize_key( wp_unslash( $_GET['payment_reviewed'] ) ) : '';
		?>
		<div class="wrap advit-ems-wrap">
			<h1><?php esc_html_e( 'Student QR Payments', 'advit-ems' ); ?></h1>
			<?php if ( in_array( $notice, array( 'saved', 'verified', 'rejected' ), true ) ) : ?><div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Payment settings or review decision saved.', 'advit-ems' ); ?></p></div><?php endif; ?>
			<h2><?php esc_html_e( 'QR Payment Instructions', 'advit-ems' ); ?></h2>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="advit-ems-card">
				<?php wp_nonce_field( 'advit_save_student_payment_settings' ); ?>
				<input type="hidden" name="action" value="advit_save_student_payment_settings">
				<p><label><input type="checkbox" name="enabled" value="1" <?php checked( ! empty( $settings['enabled'] ) ); ?>> <?php esc_html_e( 'Enable student QR payment submissions', 'advit-ems' ); ?></label></p>
				<p><label for="advit-payment-qr-url"><?php esc_html_e( 'QR image URL (optional)', 'advit-ems' ); ?></label><br><input id="advit-payment-qr-url" name="qr_image_url" type="url" class="regular-text advit-media-url" value="<?php echo esc_attr( $settings['qr_image_url'] ); ?>"></p>
				<div class="advit-payment-qr-upload">
					<div class="advit-media-picker">
						<input type="hidden" class="advit-media-id" value="0">
						<div class="advit-media-preview" aria-live="polite">
							<?php if ( '' !== $settings['qr_image_url'] ) : ?>
								<img src="<?php echo esc_url( $settings['qr_image_url'] ); ?>" alt="<?php esc_attr_e( 'Payment QR code preview', 'advit-ems' ); ?>">
							<?php else : ?>
								<span class="advit-media-placeholder"><?php esc_html_e( 'No QR image selected', 'advit-ems' ); ?></span>
							<?php endif; ?>
						</div>
						<div class="advit-payment-qr-actions">
							<button type="button" class="button advit-media-select"><?php esc_html_e( 'Upload / Select QR Image', 'advit-ems' ); ?></button>
							<button type="button" class="button advit-media-clear" <?php disabled( '' === $settings['qr_image_url'] ); ?>><?php esc_html_e( 'Remove', 'advit-ems' ); ?></button>
						</div>
					</div>
					<p class="description advit-payment-qr-status" data-advit-media-status role="status"><?php echo '' !== $settings['qr_image_url'] ? esc_html__( 'Uploaded', 'advit-ems' ) : esc_html__( 'No QR image uploaded', 'advit-ems' ); ?></p>
					<p class="description"><?php esc_html_e( 'Upload or choose a QR image from the Media Library. Remove clears it from payment settings but does not delete the file from the Media Library. Save settings to apply changes.', 'advit-ems' ); ?></p>
				</div>
				<p><label for="advit-payment-account"><?php esc_html_e( 'Payment account name / wallet', 'advit-ems' ); ?></label><br><input id="advit-payment-account" name="account_name" type="text" class="regular-text" maxlength="120" value="<?php echo esc_attr( $settings['account_name'] ); ?>"></p>
				<p><label for="advit-payment-instructions"><?php esc_html_e( 'Student instructions', 'advit-ems' ); ?></label><br><textarea id="advit-payment-instructions" name="instructions" class="large-text" rows="3" maxlength="800"><?php echo esc_textarea( $settings['instructions'] ); ?></textarea></p>
				<?php submit_button( __( 'Save QR Payment Settings', 'advit-ems' ) ); ?>
			</form>
			<h2><?php esc_html_e( 'Recent student payment references', 'advit-ems' ); ?></h2>
			<?php if ( empty( $submissions ) ) : ?>
				<p><?php esc_html_e( 'No student payment references have been submitted.', 'advit-ems' ); ?></p>
			<?php else : ?>
				<table class="wp-list-table widefat fixed striped">
					<thead><tr><th><?php esc_html_e( 'Student', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Amount', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Transaction reference', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Submitted', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Status', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Decision', 'advit-ems' ); ?></th></tr></thead>
					<tbody>
						<?php foreach ( $submissions as $item ) : ?>
							<tr>
								<td><?php echo esc_html( $item->student_code . ' — ' . $item->full_name ); ?></td>
								<td><?php echo esc_html( 'NPR ' . number_format_i18n( (float) $item->amount, 2 ) ); ?></td>
								<td><code><?php echo esc_html( $item->transaction_reference ); ?></code></td>
								<td><?php echo esc_html( $item->submitted_at ); ?></td>
								<td>
									<?php echo Advit_Admin::status_badge( (string) $item->status ); ?>
								</td>
								<td>
									<?php if ( 'pending' === (string) $item->status ) : ?>
									<?php foreach ( array( 'verify' => __( 'Verify & record payment', 'advit-ems' ), 'reject' => __( 'Reject', 'advit-ems' ) ) as $decision => $label ) : ?>
										<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline-block;margin:0 6px 6px 0">
											<?php wp_nonce_field( 'advit_review_student_payment_' . (int) $item->id ); ?>
											<input type="hidden" name="action" value="advit_review_student_payment">
											<input type="hidden" name="submission_id" value="<?php echo esc_attr( (string) $item->id ); ?>">
											<input type="hidden" name="decision" value="<?php echo esc_attr( $decision ); ?>">
											<button type="submit" class="button <?php echo 'verify' === $decision ? 'button-primary' : ''; ?>"><?php echo esc_html( $label ); ?></button>
										</form>
									<?php endforeach; ?>
									<?php else : ?>
										&mdash;
									<?php endif; ?>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</div>
		<?php
	}

	public static function handle_save_settings(): void {
		if ( ! self::can_manage() ) {
			wp_die( esc_html__( 'Forbidden', 'advit-ems' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'advit_save_student_payment_settings' );
		$raw_url = $_POST['qr_image_url'] ?? '';
		$url = is_string( $raw_url ) ? esc_url_raw( wp_unslash( $raw_url ) ) : '';
		if ( '' !== $raw_url && '' === $url ) {
			wp_die( esc_html__( 'Enter a valid HTTP or HTTPS QR image URL.', 'advit-ems' ), '', array( 'response' => 400 ) );
		}
		$raw_account_name = $_POST['account_name'] ?? '';
		$raw_instructions = $_POST['instructions'] ?? '';
		update_option(
			self::SETTINGS_OPTION,
			array(
				'enabled' => isset( $_POST['enabled'] ),
				'qr_image_url' => $url,
				'account_name' => is_string( $raw_account_name ) ? sanitize_text_field( wp_unslash( $raw_account_name ) ) : '',
				'instructions' => is_string( $raw_instructions ) ? sanitize_textarea_field( wp_unslash( $raw_instructions ) ) : '',
			),
			false
		);
		wp_safe_redirect( add_query_arg( 'payment_reviewed', 'saved', admin_url( 'admin.php?page=advit-student-payments' ) ) );
		exit;
	}

	public static function handle_review(): void {
		if ( ! self::can_manage() ) {
			wp_die( esc_html__( 'Forbidden', 'advit-ems' ), '', array( 'response' => 403 ) );
		}
		$submission_id = absint( $_POST['submission_id'] ?? 0 );
		check_admin_referer( 'advit_review_student_payment_' . $submission_id );
		$decision = sanitize_key( wp_unslash( $_POST['decision'] ?? '' ) );
		if ( ! in_array( $decision, array( 'verify', 'reject' ), true ) ) {
			wp_die( esc_html__( 'Invalid payment review decision.', 'advit-ems' ), '', array( 'response' => 400 ) );
		}
		global $wpdb;
		$table = $wpdb->prefix . 'advit_payment_submissions';
		$submission = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d AND status = 'pending' LIMIT 1", $submission_id ) );
		if ( ! $submission ) {
			wp_die( esc_html__( 'This payment reference is no longer pending review.', 'advit-ems' ), '', array( 'response' => 409 ) );
		}
		if ( 'reject' === $decision ) {
			$updated = $wpdb->update(
				$table,
				array( 'status' => 'rejected', 'reviewed_by' => get_current_user_id(), 'reviewed_at' => current_time( 'mysql' ) ),
				array( 'id' => $submission_id, 'status' => 'pending' ),
				array( '%s', '%d', '%s' ),
				array( '%d', '%s' )
			);
			if ( false === $updated || 0 === $updated ) {
				wp_die( esc_html__( 'The payment reference could not be rejected. Refresh and retry.', 'advit-ems' ), '', array( 'response' => 500 ) );
			}
			advit_audit( 'student_qr_payment_rejected', 'payments', $submission_id, array( 'student_id' => (int) $submission->student_id ) );
			wp_safe_redirect( add_query_arg( 'payment_reviewed', 'rejected', admin_url( 'admin.php?page=advit-student-payments' ) ) );
			exit;
		}

		$student = $wpdb->get_row( $wpdb->prepare( "SELECT id, total_fee, total_paid FROM {$wpdb->prefix}advit_students WHERE id = %d AND archived = 0 LIMIT 1", (int) $submission->student_id ) );
		if ( ! $student || (float) $submission->amount > (float) $student->total_fee - (float) $student->total_paid ) {
			wp_die( esc_html__( 'The student balance changed. Review the account and resolve this submission manually.', 'advit-ems' ), '', array( 'response' => 409 ) );
		}
		if ( false === $wpdb->query( 'START TRANSACTION' ) ) {
			wp_die( esc_html__( 'The payment verification transaction could not be started.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		$claimed = $wpdb->update( $table, array( 'status' => 'processing' ), array( 'id' => $submission_id, 'status' => 'pending' ), array( '%s' ), array( '%d', '%s' ) );
		if ( 1 !== $claimed ) {
			$wpdb->query( 'ROLLBACK' );
			wp_die( esc_html__( 'Another administrator has already reviewed this payment reference.', 'advit-ems' ), '', array( 'response' => 409 ) );
		}
		$payment_id = Advit_Payments::add_payment(
			(int) $submission->student_id,
			(float) $submission->amount,
			'qr_payment',
			sprintf( 'Student QR transaction reference: %s', $submission->transaction_reference )
		);
		if ( is_wp_error( $payment_id ) ) {
			$wpdb->query( 'ROLLBACK' );
			wp_die( esc_html( $payment_id->get_error_message() ), '', array( 'response' => 500 ) );
		}
		$updated = $wpdb->update(
			$table,
			array(
				'status' => 'verified',
				'payment_id' => (int) $payment_id,
				'reviewed_by' => get_current_user_id(),
				'reviewed_at' => current_time( 'mysql' ),
			),
			array( 'id' => $submission_id, 'status' => 'processing' ),
			array( '%s', '%d', '%d', '%s' ),
			array( '%d', '%s' )
		);
		if ( 1 !== $updated ) {
			$wpdb->query( 'ROLLBACK' );
			wp_die( esc_html__( 'The payment was recorded but its review status could not be saved. Check the payment ledger before retrying.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		$wpdb->query( 'COMMIT' );
		advit_audit( 'student_qr_payment_verified', 'payments', $submission_id, array( 'student_id' => (int) $submission->student_id, 'payment_id' => (int) $payment_id ) );
		wp_safe_redirect( add_query_arg( 'payment_reviewed', 'verified', admin_url( 'admin.php?page=advit-student-payments' ) ) );
		exit;
	}

	private static function can_manage(): bool {
		return current_user_can( 'manage_options' ) || advit_user_can( 'payments', 'add' );
	}

	private static function get_settings(): array {
		$settings = get_option( self::SETTINGS_OPTION, array() );
		$settings = is_array( $settings ) ? $settings : array();
		return array(
			'enabled' => ! empty( $settings['enabled'] ),
			'qr_image_url' => isset( $settings['qr_image_url'] ) ? esc_url_raw( (string) $settings['qr_image_url'] ) : '',
			'account_name' => isset( $settings['account_name'] ) ? sanitize_text_field( (string) $settings['account_name'] ) : '',
			'instructions' => isset( $settings['instructions'] ) ? sanitize_textarea_field( (string) $settings['instructions'] ) : '',
		);
	}

	public static function get_settings_for_student(): array {
		return self::get_settings();
	}

	private static function redirect_student( string $status ): void {
		$page = get_page_by_path( 'student-dashboard' );
		wp_safe_redirect( add_query_arg( 'advit_payment', $status, $page ? get_permalink( $page ) : home_url( '/' ) ) );
		exit;
	}
}
