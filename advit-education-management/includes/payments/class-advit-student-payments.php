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
		add_action( 'admin_post_advit_view_payment_proof', array( __CLASS__, 'handle_view_proof' ) );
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
				<p class="advit-portal-notice" role="status"><?php esc_html_e( 'Your payment reference and screenshot were submitted and are waiting for ADVIT verification.', 'advit-ems' ); ?></p>
			<?php elseif ( 'contact_admin' === $status ) : ?>
				<p class="advit-portal-error" role="alert"><?php esc_html_e( 'We could not automatically confirm that the payment went to the official ADVIT account. Please contact ADVIT Admin for full access approval.', 'advit-ems' ); ?></p>
			<?php elseif ( 'verified' === $status ) : ?>
				<p class="advit-portal-notice" role="status"><?php esc_html_e( 'Payment verified! Your full portal access is now active.', 'advit-ems' ); ?></p>
			<?php elseif ( 'error' === $status ) : ?>
				<p class="advit-portal-error" role="alert"><?php esc_html_e( 'We could not submit that payment reference. Check the amount, reference, and screenshot (JPG/PNG/WebP up to 5 MB), then try again or contact ADVIT.', 'advit-ems' ); ?></p>
			<?php endif; ?>
			<?php if ( $latest_submission ) : ?>
				<p><?php echo Advit_Admin::status_badge( (string) $latest_submission->status ); ?> <?php printf( esc_html__( 'Latest payment: NPR %1$s · reference %2$s · %3$s', 'advit-ems' ), esc_html( number_format_i18n( (float) $latest_submission->amount, 2 ) ), esc_html( $latest_submission->transaction_reference ), esc_html( $latest_submission->submitted_at ) ); ?></p>
			<?php endif; ?>
			<?php if ( $latest_submission && 'pending' === (string) $latest_submission->status ) : ?>
				<p><?php esc_html_e( 'This payment is waiting for verification. If you uploaded a screenshot and need immediate activation, please contact ADVIT Admin for full access approval.', 'advit-ems' ); ?></p>
			<?php elseif ( empty( $settings['enabled'] ) || empty( $settings['show_student_qr'] ) || '' === $settings['qr_image_url'] ) : ?>
				<p><?php esc_html_e( 'Online QR payment is not configured yet. Please contact the ADVIT office to arrange payment.', 'advit-ems' ); ?></p>
			<?php else : ?>
				<?php if ( '' !== $settings['account_name'] ) : ?><p><strong><?php esc_html_e( 'Official ADVIT account:', 'advit-ems' ); ?></strong> <?php echo esc_html( $settings['account_name'] ); ?></p><?php endif; ?>
				<figure class="advit-student-payment-qr"><img src="<?php echo esc_url( $settings['qr_image_url'] ); ?>" alt="<?php esc_attr_e( 'ADVIT payment QR code', 'advit-ems' ); ?>" loading="lazy"></figure>
				<?php if ( '' !== $settings['instructions'] ) : ?><p><?php echo nl2br( esc_html( $settings['instructions'] ) ); ?></p><?php endif; ?>
				<form class="advit-portal-form" method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<?php wp_nonce_field( 'advit_submit_student_payment' ); ?>
					<input type="hidden" name="action" value="advit_submit_student_payment">
					<label><?php esc_html_e( 'Amount paid (NPR)', 'advit-ems' ); ?><input type="number" name="amount" min="0.01" max="<?php echo esc_attr( (string) max( 0, (float) $student->total_fee - (float) $student->total_paid ) ); ?>" step="0.01" required></label>
					<label><?php esc_html_e( 'Transaction reference / ID', 'advit-ems' ); ?><input name="transaction_reference" minlength="4" maxlength="120" autocomplete="off" required></label>
					<label><?php esc_html_e( 'Payment screenshot (JPG, PNG, or WebP, max 5 MB)', 'advit-ems' ); ?><input type="file" name="payment_proof" accept="image/jpeg,image/png,image/webp" required></label>
					<p class="description"><?php esc_html_e( 'Upload a clear screenshot showing the recipient account name and amount. Only verified payments to the official ADVIT account unlock full portal access.', 'advit-ems' ); ?></p>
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
		if ( empty( $settings['enabled'] ) || empty( $settings['show_student_qr'] ) || '' === $settings['qr_image_url'] ) {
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
		$proof_attachment_id = 0;
		if ( empty( $_FILES['payment_proof']['name'] ) || ! isset( $_FILES['payment_proof']['error'] ) || UPLOAD_ERR_OK !== (int) $_FILES['payment_proof']['error'] ) {
			self::redirect_student( 'error' );
		}
		$proof_result = self::handle_proof_upload( $_FILES['payment_proof'], (int) $user->ID );
		if ( is_wp_error( $proof_result ) ) {
			self::redirect_student( 'error' );
		}
		$proof_attachment_id = (int) $proof_result;

		$inserted = $wpdb->insert(
			$wpdb->prefix . 'advit_payment_submissions',
			array(
				'student_id'            => (int) $student->id,
				'amount'                => $amount,
				'transaction_reference' => $reference,
				'proof_attachment_id'   => $proof_attachment_id,
				'status'                => 'pending',
				'submitted_by'          => (int) $user->ID,
				'submitted_at'          => current_time( 'mysql' ),
			),
			array( '%d', '%f', '%s', '%d', '%s', '%d', '%s' )
		);
		if ( false === $inserted ) {
			if ( $proof_attachment_id > 0 && function_exists( 'wp_delete_attachment' ) ) {
				wp_delete_attachment( $proof_attachment_id, true );
			}
			error_log( 'ADVIT QR payment reference could not be saved: ' . $wpdb->last_error );
			self::redirect_student( 'error' );
		}
		$submission_id = (int) $wpdb->insert_id;

		// Optional external OCR/gateway verification hook. Never auto-approve without an explicit trusted verifier confirming account match.
		$verification = apply_filters(
			'advit_verify_payment_proof',
			null,
			array(
				'submission_id'         => $submission_id,
				'student_id'            => (int) $student->id,
				'amount'                => $amount,
				'transaction_reference' => $reference,
				'proof_attachment_id'   => $proof_attachment_id,
			),
			$settings
		);

		$redirect_status = 'submitted';
		if ( is_array( $verification ) ) {
			$verified_flag   = ! empty( $verification['verified'] );
			$account_matched = ! empty( $verification['account_matched'] );
			if ( $verified_flag && $account_matched ) {
				$payment_id = self::record_verified_submission( $submission_id, (int) $student->id, $amount, $reference, 0 );
				if ( ! is_wp_error( $payment_id ) ) {
					advit_audit( 'student_qr_payment_auto_verified', 'payments', $submission_id, array( 'student_id' => (int) $student->id, 'payment_id' => (int) $payment_id ) );
					self::redirect_student( 'verified' );
				}
			} elseif ( ! $account_matched ) {
				$redirect_status = 'contact_admin';
			}
		} elseif ( $proof_attachment_id > 0 ) {
			// No automated OCR/gateway verifier configured: require manual admin approval to prevent forged screenshots.
			$redirect_status = 'contact_admin';
		}

		advit_audit( 'student_qr_payment_submitted', 'payments', $submission_id, array( 'student_id' => (int) $student->id, 'amount' => $amount, 'has_proof' => $proof_attachment_id > 0 ) );
		self::redirect_student( $redirect_status );
	}

	/**
	 * Store a student's uploaded payment proof image securely in the media library (JPG/PNG/WebP, max 5 MB).
	 *
	 * @param array<string, mixed> $file    Uploaded file entry.
	 * @param int                  $user_id Student user ID.
	 * @return int|WP_Error
	 */
	private static function handle_proof_upload( array $file, int $user_id ): int|WP_Error {
		if ( ! isset( $file['error'] ) || UPLOAD_ERR_OK !== (int) $file['error'] ) {
			return new WP_Error( 'upload_error', __( 'Payment screenshot could not be uploaded.', 'advit-ems' ) );
		}
		if ( (int) ( $file['size'] ?? 0 ) <= 0 || (int) $file['size'] > 5 * 1024 * 1024 ) {
			return new WP_Error( 'invalid_size', __( 'Payment screenshot must be 5 MB or smaller.', 'advit-ems' ) );
		}
		$allowed_mimes = array(
			'jpg|jpeg|jpe' => 'image/jpeg',
			'png'          => 'image/png',
			'webp'         => 'image/webp',
		);
		$check = wp_check_filetype_and_ext( (string) $file['tmp_name'], (string) $file['name'], $allowed_mimes );
		if ( empty( $check['type'] ) || ! in_array( $check['type'], array_values( $allowed_mimes ), true ) ) {
			return new WP_Error( 'invalid_type', __( 'Upload a JPG, PNG, or WebP payment screenshot.', 'advit-ems' ) );
		}
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		$uploaded = wp_handle_upload(
			$file,
			array(
				'test_form' => false,
				'mimes'     => $allowed_mimes,
			)
		);
		if ( ! is_array( $uploaded ) || isset( $uploaded['error'] ) ) {
			return new WP_Error( 'upload_failed', __( 'Payment screenshot upload failed.', 'advit-ems' ) );
		}
		$attachment_id = wp_insert_attachment(
			array(
				'post_mime_type' => (string) $uploaded['type'],
				'post_title'     => sanitize_text_field( 'Payment proof #' . $user_id . ' ' . current_time( 'Ymd-His' ) ),
				'post_content'   => '',
				'post_status'    => 'private',
			),
			(string) $uploaded['file']
		);
		if ( is_wp_error( $attachment_id ) || ! $attachment_id ) {
			@unlink( (string) $uploaded['file'] );
			return new WP_Error( 'attachment_failed', __( 'Payment screenshot could not be saved.', 'advit-ems' ) );
		}
		update_post_meta( (int) $attachment_id, '_advit_payment_proof_owner', $user_id );
		return (int) $attachment_id;
	}

	/**
	 * Stream a payment proof screenshot only to authorized admins or the owning student.
	 *
	 * @return void
	 */
	public static function handle_view_proof(): void {
		if ( ! is_user_logged_in() ) {
			wp_die( esc_html__( 'Forbidden', 'advit-ems' ), '', array( 'response' => 403 ) );
		}
		$submission_id = absint( $_GET['submission_id'] ?? 0 );
		check_admin_referer( 'advit_view_payment_proof_' . $submission_id );
		global $wpdb;
		$submission = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT proof_attachment_id, submitted_by FROM {$wpdb->prefix}advit_payment_submissions WHERE id = %d LIMIT 1",
				$submission_id
			)
		);
		if ( ! $submission || (int) $submission->proof_attachment_id <= 0 ) {
			wp_die( esc_html__( 'Payment screenshot not found.', 'advit-ems' ), '', array( 'response' => 404 ) );
		}
		$is_owner = (int) $submission->submitted_by === get_current_user_id();
		if ( ! self::can_manage() && ! $is_owner ) {
			wp_die( esc_html__( 'Forbidden', 'advit-ems' ), '', array( 'response' => 403 ) );
		}
		$file_path = get_attached_file( (int) $submission->proof_attachment_id );
		$mime = (string) get_post_mime_type( (int) $submission->proof_attachment_id );
		if ( ! is_string( $file_path ) || ! is_file( $file_path ) || ! is_readable( $file_path ) || ! in_array( $mime, array( 'image/jpeg', 'image/png', 'image/webp' ), true ) ) {
			wp_die( esc_html__( 'Payment screenshot file is unavailable.', 'advit-ems' ), '', array( 'response' => 404 ) );
		}
		nocache_headers();
		header( 'Content-Type: ' . $mime );
		header( 'Content-Disposition: inline; filename="payment-proof"' );
		header( 'X-Content-Type-Options: nosniff' );
		header( 'Content-Length: ' . (string) filesize( $file_path ) );
		readfile( $file_path );
		exit;
	}

	/**
	 * Record a verified payment inside the ledger and mark the submission verified.
	 *
	 * @return int|WP_Error
	 */
	private static function record_verified_submission( int $submission_id, int $student_id, float $amount, string $reference, int $reviewer_id ): int|WP_Error {
		global $wpdb;
		$table = $wpdb->prefix . 'advit_payment_submissions';
		$payment_id = Advit_Payments::add_payment(
			$student_id,
			$amount,
			'qr_payment',
			sprintf( 'Student QR transaction reference: %s', $reference )
		);
		if ( is_wp_error( $payment_id ) ) {
			return $payment_id;
		}
		$wpdb->update(
			$table,
			array(
				'status'      => 'verified',
				'payment_id'  => (int) $payment_id,
				'reviewed_by' => $reviewer_id,
				'reviewed_at' => current_time( 'mysql' ),
			),
			array( 'id' => $submission_id ),
			array( '%s', '%d', '%d', '%s' ),
			array( '%d' )
		);
		return (int) $payment_id;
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
		$qr_preview_url = self::resolve_qr_preview_url( $settings );
		$has_qr_image = '' !== $qr_preview_url;
		?>
		<div class="wrap advit-ems-wrap">
			<h1><?php esc_html_e( 'Student QR Payments', 'advit-ems' ); ?></h1>
			<?php if ( in_array( $notice, array( 'saved', 'verified', 'rejected' ), true ) ) : ?><div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Payment settings or review decision saved.', 'advit-ems' ); ?></p></div><?php endif; ?>
			<h2><?php esc_html_e( 'QR Payment Instructions', 'advit-ems' ); ?></h2>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="advit-ems-card">
				<?php wp_nonce_field( 'advit_save_student_payment_settings' ); ?>
				<input type="hidden" name="action" value="advit_save_student_payment_settings">
				<p><label><input type="checkbox" name="enabled" value="1" <?php checked( ! empty( $settings['enabled'] ) ); ?>> <strong><?php esc_html_e( 'Enable student QR payment submissions', 'advit-ems' ); ?></strong></label></p>
				<p style="margin:0 0 12px 24px;display:flex;flex-direction:column;gap:6px;">
					<label><input type="checkbox" name="show_student_qr" value="1" <?php checked( ! empty( $settings['show_student_qr'] ) ); ?>> <?php esc_html_e( 'Show QR code on Student Fee Payments', 'advit-ems' ); ?></label>
					<label><input type="checkbox" name="show_voucher_qr" value="1" <?php checked( ! empty( $settings['show_voucher_qr'] ) ); ?>> <?php esc_html_e( 'Show QR code on Voucher Orders', 'advit-ems' ); ?></label>
					<label><input type="checkbox" name="show_booking_qr" value="1" <?php checked( ! empty( $settings['show_booking_qr'] ) ); ?>> <?php esc_html_e( 'Show QR code on Booking Payments', 'advit-ems' ); ?></label>
				</p>
				<div class="advit-payment-qr-upload">
					<p style="margin-top:0;"><label for="advit-payment-qr-url"><?php esc_html_e( 'QR image URL (optional)', 'advit-ems' ); ?></label><br><input id="advit-payment-qr-url" name="qr_image_url" type="url" class="regular-text advit-media-url" value="<?php echo esc_attr( $settings['qr_image_url'] ); ?>"></p>
					<div class="advit-media-picker">
						<input type="hidden" name="qr_image_id" class="advit-media-id" value="<?php echo esc_attr( (string) $settings['qr_image_id'] ); ?>">
						<div class="advit-media-preview" aria-live="polite">
							<?php if ( $has_qr_image ) : ?>
								<img src="<?php echo esc_url( $qr_preview_url ); ?>" alt="<?php esc_attr_e( 'Payment QR code preview', 'advit-ems' ); ?>">
							<?php else : ?>
								<span class="advit-media-placeholder"><?php esc_html_e( 'No QR image selected', 'advit-ems' ); ?></span>
							<?php endif; ?>
						</div>
						<div class="advit-payment-qr-actions">
							<button type="button" class="button advit-media-select"><?php esc_html_e( 'Upload / Select QR Image', 'advit-ems' ); ?></button>
							<button type="button" class="button advit-media-clear" <?php disabled( ! $has_qr_image ); ?>><?php esc_html_e( 'Remove', 'advit-ems' ); ?></button>
						</div>
					</div>
					<p class="description advit-payment-qr-status<?php echo $has_qr_image ? ' is-uploaded' : ''; ?>" data-advit-media-status role="status"><?php echo $has_qr_image ? esc_html__( 'Saved QR thumbnail ready', 'advit-ems' ) : esc_html__( 'No QR image uploaded', 'advit-ems' ); ?></p>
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
					<thead><tr><th><?php esc_html_e( 'Student', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Amount', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Transaction reference / Proof', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Submitted', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Status', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Decision', 'advit-ems' ); ?></th></tr></thead>
					<tbody>
						<?php foreach ( $submissions as $item ) : ?>
							<?php
							$proof_id = isset( $item->proof_attachment_id ) ? (int) $item->proof_attachment_id : 0;
							$proof_url = $proof_id > 0
								? wp_nonce_url(
									add_query_arg(
										array(
											'action'        => 'advit_view_payment_proof',
											'submission_id' => (int) $item->id,
										),
										admin_url( 'admin-post.php' )
									),
									'advit_view_payment_proof_' . (int) $item->id
								)
								: '';
							?>
							<tr>
								<td><?php echo esc_html( $item->student_code . ' — ' . $item->full_name ); ?></td>
								<td><?php echo esc_html( 'NPR ' . number_format_i18n( (float) $item->amount, 2 ) ); ?></td>
								<td>
									<code><?php echo esc_html( $item->transaction_reference ); ?></code>
									<?php if ( '' !== $proof_url ) : ?>
										<div style="margin-top:4px;">
											<a href="<?php echo esc_url( $proof_url ); ?>" target="_blank" rel="noopener noreferrer" class="button button-small"><?php esc_html_e( 'View screenshot', 'advit-ems' ); ?></a>
											<?php if ( '' !== $settings['account_name'] ) : ?>
												<br><small><?php echo esc_html( sprintf( __( 'Verify account: %s', 'advit-ems' ), $settings['account_name'] ) ); ?></small>
											<?php endif; ?>
										</div>
									<?php endif; ?>
								</td>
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
		$raw_url = is_string( $raw_url ) ? trim( wp_unslash( $raw_url ) ) : '';
		$url = '' !== $raw_url ? esc_url_raw( $raw_url, array( 'http', 'https' ) ) : '';
		if ( '' !== $raw_url && '' === $url ) {
			wp_die( esc_html__( 'Enter a valid HTTP or HTTPS QR image URL.', 'advit-ems' ), '', array( 'response' => 400 ) );
		}

		$qr_image_id = absint( $_POST['qr_image_id'] ?? 0 );
		if ( $qr_image_id > 0 ) {
			$mime = function_exists( 'get_post_mime_type' ) ? (string) get_post_mime_type( $qr_image_id ) : '';
			$is_allowed_image = function_exists( 'wp_attachment_is_image' )
				? wp_attachment_is_image( $qr_image_id ) && ! str_contains( strtolower( $mime ), 'svg' )
				: true;
			if ( ! $is_allowed_image ) {
				wp_die( esc_html__( 'Select a valid PNG, JPG, GIF, or WebP QR image (SVG files are not allowed).', 'advit-ems' ), '', array( 'response' => 400 ) );
			}
			if ( '' === $url && function_exists( 'wp_get_attachment_url' ) ) {
				$attachment_url = wp_get_attachment_url( $qr_image_id );
				if ( is_string( $attachment_url ) && '' !== $attachment_url ) {
					$url = esc_url_raw( $attachment_url, array( 'http', 'https' ) );
				}
			}
		}

		$raw_account_name = $_POST['account_name'] ?? '';
		$raw_instructions = $_POST['instructions'] ?? '';
		$new_settings = array(
			'enabled'         => isset( $_POST['enabled'] ),
			'show_student_qr' => isset( $_POST['show_student_qr'] ),
			'show_voucher_qr' => isset( $_POST['show_voucher_qr'] ),
			'show_booking_qr' => isset( $_POST['show_booking_qr'] ),
			'qr_image_id'     => $qr_image_id,
			'qr_image_url'    => $url,
			'account_name'    => is_string( $raw_account_name ) ? sanitize_text_field( wp_unslash( $raw_account_name ) ) : '',
			'instructions'    => is_string( $raw_instructions ) ? sanitize_textarea_field( wp_unslash( $raw_instructions ) ) : '',
		);
		update_option( self::SETTINGS_OPTION, $new_settings, false );
		if ( function_exists( 'advit_audit' ) ) {
			advit_audit(
				'student_qr_settings_updated',
				'payments',
				0,
				array(
					'enabled'         => $new_settings['enabled'],
					'show_student_qr' => $new_settings['show_student_qr'],
					'show_voucher_qr' => $new_settings['show_voucher_qr'],
					'show_booking_qr' => $new_settings['show_booking_qr'],
					'has_qr_image'    => '' !== $new_settings['qr_image_url'] || $new_settings['qr_image_id'] > 0,
				)
			);
		}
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
		$qr_image_id = isset( $settings['qr_image_id'] ) ? absint( $settings['qr_image_id'] ) : 0;
		$qr_image_url = isset( $settings['qr_image_url'] ) ? esc_url_raw( (string) $settings['qr_image_url'], array( 'http', 'https' ) ) : '';
		if ( '' === $qr_image_url && $qr_image_id > 0 && function_exists( 'wp_get_attachment_url' ) ) {
			$resolved_url = wp_get_attachment_url( $qr_image_id );
			if ( is_string( $resolved_url ) ) {
				$qr_image_url = esc_url_raw( $resolved_url, array( 'http', 'https' ) );
			}
		}
		return array(
			'enabled'         => ! empty( $settings['enabled'] ),
			'show_student_qr' => array_key_exists( 'show_student_qr', $settings ) ? ! empty( $settings['show_student_qr'] ) : true,
			'show_voucher_qr' => array_key_exists( 'show_voucher_qr', $settings ) ? ! empty( $settings['show_voucher_qr'] ) : true,
			'show_booking_qr' => array_key_exists( 'show_booking_qr', $settings ) ? ! empty( $settings['show_booking_qr'] ) : true,
			'qr_image_id'     => $qr_image_id,
			'qr_image_url'    => $qr_image_url,
			'account_name'    => isset( $settings['account_name'] ) ? sanitize_text_field( (string) $settings['account_name'] ) : '',
			'instructions'    => isset( $settings['instructions'] ) ? sanitize_textarea_field( (string) $settings['instructions'] ) : '',
		);
	}

	private static function resolve_qr_preview_url( array $settings ): string {
		$qr_image_id = isset( $settings['qr_image_id'] ) ? absint( $settings['qr_image_id'] ) : 0;
		if ( $qr_image_id > 0 && function_exists( 'wp_get_attachment_image_url' ) ) {
			$thumb = wp_get_attachment_image_url( $qr_image_id, 'medium' );
			if ( is_string( $thumb ) && '' !== $thumb ) {
				return esc_url_raw( $thumb, array( 'http', 'https' ) );
			}
		}
		return isset( $settings['qr_image_url'] ) ? esc_url_raw( (string) $settings['qr_image_url'], array( 'http', 'https' ) ) : '';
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
