<?php
/**
 * Manual QR payments and confirmation for approved date bookings.
 *
 * @package Advit_EMS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Advit_Booking_Payments {

	private const TOKEN_LIFETIME = 30 * 24 * 60 * 60;

	public static function init(): void {
		add_action( 'template_redirect', array( __CLASS__, 'maybe_render_payment_page' ) );
		add_action( 'admin_post_nopriv_advit_submit_booking_payment', array( __CLASS__, 'handle_payment_submission' ) );
		add_action( 'admin_post_advit_submit_booking_payment', array( __CLASS__, 'handle_payment_submission' ) );
		add_action( 'admin_post_advit_review_booking_payment', array( __CLASS__, 'handle_payment_review' ) );
		add_action( 'admin_post_advit_manage_booking', array( __CLASS__, 'handle_manage_booking' ) );
	}

	public static function approve( string $type, int $booking_id, ?float $amount = null ): bool {
		$booking = self::get_booking( $type, $booking_id );
		if ( ! $booking || 'pending' !== (string) $booking->status ) {
			return false;
		}
		$amount = null === $amount ? (float) $booking->amount_due : round( $amount, 2 );
		if ( ! is_finite( $amount ) || $amount <= 0 ) {
			return false;
		}

		$token = bin2hex( random_bytes( 32 ) );
		$table = self::table_name( $type );
		$status = 'event' === $type ? 'confirmed' : 'scheduled';
		global $wpdb;
		$updated = $wpdb->update(
			$table,
			array(
				'status' => $status,
				'amount_due' => number_format( $amount, 2, '.', '' ),
				'payment_status' => 'awaiting_payment',
				'payment_token_hash' => hash( 'sha256', $token ),
				'payment_token_expires_at' => wp_date( 'Y-m-d H:i:s', time() + self::TOKEN_LIFETIME, wp_timezone() ),
				'updated_at' => current_time( 'mysql' ),
			),
			array( 'id' => $booking_id, 'status' => 'pending' ),
			array( '%s', '%f', '%s', '%s', '%s', '%s' ),
			array( '%d', '%s' )
		);
		if ( 1 !== $updated ) {
			return false;
		}

		advit_audit( 'booking_approved_awaiting_payment', 'bookings', $booking_id, array( 'type' => $type, 'amount_due' => $amount ) );
		self::send_payment_email( $type, $booking_id, $token );
		return true;
	}

	public static function approve_free_event( int $booking_id ): bool {
		$booking = self::get_booking( 'event', $booking_id );
		if ( ! $booking || 'pending' !== (string) $booking->status || 0.0 !== (float) $booking->amount_due ) {
			return false;
		}

		global $wpdb;
		$events_table = $wpdb->prefix . 'advit_booking_events';
		$event = $wpdb->get_row( $wpdb->prepare( "SELECT event_type, fee, status, is_demo FROM {$events_table} WHERE id=%d", (int) $booking->event_id ) );
		if ( ! $event || 'demo_session' !== (string) $event->event_type || 0.0 !== (float) $event->fee || 'published' !== (string) $event->status || ! empty( $event->is_demo ) ) {
			return false;
		}

		$table = self::table_name( 'event' );
		$updated = $wpdb->update(
			$table,
			array(
				'status' => 'confirmed',
				'payment_status' => 'not_required',
				'updated_at' => current_time( 'mysql' ),
			),
			array( 'id' => $booking_id, 'status' => 'pending' ),
			array( '%s', '%s', '%s' ),
			array( '%d', '%s' )
		);
		if ( 1 !== $updated ) {
			return false;
		}

		advit_audit( 'free_demo_booking_confirmed', 'bookings', $booking_id, array( 'event_id' => (int) $booking->event_id ) );
		self::send_free_confirmation_email( $booking_id );
		return true;
	}

	public static function get_booking( string $type, int $booking_id ): ?object {
		global $wpdb;
		if ( 'event' === $type ) {
			$table = $wpdb->prefix . 'advit_event_bookings';
			$events_table = $wpdb->prefix . 'advit_booking_events';
			$booking = $wpdb->get_row(
				$wpdb->prepare(
					"SELECT b.*, e.title, e.event_date AS booking_date, e.start_time AS booking_time FROM {$table} b LEFT JOIN {$events_table} e ON e.id = b.event_id WHERE b.id = %d LIMIT 1",
					$booking_id
				)
			);
			if ( $booking ) {
				$booking->booking_type = 'event';
			}
			return $booking;
		}
		if ( 'appointment' !== $type ) {
			return null;
		}
		$table = $wpdb->prefix . 'advit_frontdesk_visits';
		$booking = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT *, purpose AS title, visit_date AS booking_date, visit_time AS booking_time FROM {$table} WHERE id = %d AND booking_source = 'public' LIMIT 1",
				$booking_id
			)
		);
		if ( $booking ) {
			$booking->booking_type = 'appointment';
		}
		return $booking;
	}

	public static function render_payment_controls( string $type, int $booking_id, string $payment_status ): void {
		if ( ! self::can_manage() ) {
			return;
		}
		if ( 'submitted' === $payment_status ) {
			foreach ( array( 'verify' => __( 'Verify payment', 'advit-ems' ), 'reject' => __( 'Reject payment', 'advit-ems' ) ) as $decision => $label ) {
				?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline-block;margin:4px">
					<?php wp_nonce_field( 'advit_review_booking_payment_' . $type . '_' . $booking_id ); ?>
					<input type="hidden" name="action" value="advit_review_booking_payment">
					<input type="hidden" name="booking_type" value="<?php echo esc_attr( $type ); ?>">
					<input type="hidden" name="booking_id" value="<?php echo esc_attr( (string) $booking_id ); ?>">
					<input type="hidden" name="decision" value="<?php echo esc_attr( $decision ); ?>">
					<button class="button <?php echo 'verify' === $decision ? 'button-primary' : ''; ?>" type="submit"><?php echo esc_html( $label ); ?></button>
				</form>
				<?php
			}
		} elseif ( 'awaiting_payment' === $payment_status || 'rejected' === $payment_status ) {
			?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline-block;margin:4px">
				<?php wp_nonce_field( 'advit_review_booking_payment_' . $type . '_' . $booking_id ); ?>
				<input type="hidden" name="action" value="advit_review_booking_payment">
				<input type="hidden" name="booking_type" value="<?php echo esc_attr( $type ); ?>">
				<input type="hidden" name="booking_id" value="<?php echo esc_attr( (string) $booking_id ); ?>">
				<input type="hidden" name="decision" value="resend">
				<button class="button" type="submit"><?php esc_html_e( 'Resend payment link', 'advit-ems' ); ?></button>
			</form>
			<?php
		}
	}

	public static function render_delete_control( string $type, int $booking_id, string $status, string $payment_status ): void {
		if ( ! self::can_manage() || 'submitted' === $payment_status || ( 'paid' === $payment_status && in_array( $status, array( 'cancelled', 'declined' ), true ) ) ) {
			return;
		}

		$is_paid = 'paid' === $payment_status;
		$label = $is_paid ? __( 'Cancel paid booking', 'advit-ems' ) : __( 'Delete booking', 'advit-ems' );
		$confirmation = $is_paid
			? __( 'Cancel this paid booking? Its record will be kept for payment audit.', 'advit-ems' )
			: __( 'Permanently delete this unpaid booking request? This cannot be undone.', 'advit-ems' );
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="advit-booking-delete-control" onsubmit="return confirm('<?php echo esc_js( $confirmation ); ?>')">
			<?php wp_nonce_field( 'advit_manage_booking_' . $type . '_' . $booking_id ); ?>
			<input type="hidden" name="action" value="advit_manage_booking">
			<input type="hidden" name="booking_type" value="<?php echo esc_attr( $type ); ?>">
			<input type="hidden" name="booking_id" value="<?php echo esc_attr( (string) $booking_id ); ?>">
			<input type="hidden" name="decision" value="delete">
			<button class="button" type="submit"><?php echo esc_html( $label ); ?></button>
		</form>
		<?php
	}

	public static function render_management_controls( string $type, int $booking_id, string $status ): void {
		if ( ! self::can_manage() || in_array( $status, array( 'cancelled', 'declined' ), true ) ) {
			return;
		}
		$booking = self::get_booking( $type, $booking_id );
		if ( ! $booking ) {
			return;
		}
		?>
		<details class="advit-booking-manage">
			<summary><?php esc_html_e( 'Manage date / cancel', 'advit-ems' ); ?></summary>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="advit-portal-form">
				<?php wp_nonce_field( 'advit_manage_booking_' . $type . '_' . $booking_id ); ?>
				<input type="hidden" name="action" value="advit_manage_booking">
				<input type="hidden" name="booking_type" value="<?php echo esc_attr( $type ); ?>">
				<input type="hidden" name="booking_id" value="<?php echo esc_attr( (string) $booking_id ); ?>">
				<input type="hidden" name="decision" value="reschedule">
				<?php if ( 'event' === $type ) : ?>
					<label><?php esc_html_e( 'Move to another published date', 'advit-ems' ); ?>
						<select name="event_id" required>
							<?php foreach ( self::get_available_events( (string) $booking->event_type ) as $event ) : ?>
								<option value="<?php echo esc_attr( (string) $event->id ); ?>" <?php selected( (int) $event->id, (int) $booking->event_id ); ?>><?php echo esc_html( $event->title . ' — ' . $event->event_date . ' ' . wp_date( 'g:i A', strtotime( (string) $event->start_time ), wp_timezone() ) ); ?></option>
							<?php endforeach; ?>
						</select>
					</label>
				<?php else : ?>
					<label><?php esc_html_e( 'New date', 'advit-ems' ); ?><input type="date" name="visit_date" min="<?php echo esc_attr( current_time( 'Y-m-d' ) ); ?>" value="<?php echo esc_attr( (string) $booking->booking_date ); ?>" required></label>
					<label><?php esc_html_e( 'New time', 'advit-ems' ); ?><input type="time" name="visit_time" value="<?php echo esc_attr( substr( (string) $booking->booking_time, 0, 5 ) ); ?>" required></label>
				<?php endif; ?>
				<button class="button button-primary" type="submit"><?php esc_html_e( 'Save new date', 'advit-ems' ); ?></button>
			</form>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('<?php echo esc_js( __( 'Cancel this booking? Any refund must be handled separately.', 'advit-ems' ) ); ?>')">
				<?php wp_nonce_field( 'advit_manage_booking_' . $type . '_' . $booking_id ); ?>
				<input type="hidden" name="action" value="advit_manage_booking">
				<input type="hidden" name="booking_type" value="<?php echo esc_attr( $type ); ?>">
				<input type="hidden" name="booking_id" value="<?php echo esc_attr( (string) $booking_id ); ?>">
				<input type="hidden" name="decision" value="delete">
				<button class="button" type="submit"><?php esc_html_e( 'Delete booking', 'advit-ems' ); ?></button>
			</form>
		</details>
		<?php
	}

	public static function maybe_render_payment_page(): void {
		if ( ! isset( $_GET['advit_booking_payment'] ) ) {
			return;
		}
		$type = isset( $_GET['booking_type'] ) && is_string( $_GET['booking_type'] ) ? sanitize_key( wp_unslash( $_GET['booking_type'] ) ) : '';
		$booking_id = isset( $_GET['booking_id'] ) && is_string( $_GET['booking_id'] ) ? absint( wp_unslash( $_GET['booking_id'] ) ) : 0;
		$token = isset( $_GET['token'] ) && is_string( $_GET['token'] ) ? sanitize_text_field( wp_unslash( $_GET['token'] ) ) : '';
		$booking = self::get_booking( $type, $booking_id );
		if ( ! $booking || ! self::token_matches( $booking, $token ) ) {
			wp_die( esc_html__( 'This booking payment link is invalid or has expired. Contact ADVIT to request a new link.', 'advit-ems' ), '', array( 'response' => 403 ) );
		}
		nocache_headers();
		get_header();
		?>
		<main class="advit-booking-payment-page" style="max-width:760px;margin:48px auto;padding:24px">
			<section class="advit-portal-card">
				<h1><?php esc_html_e( 'Complete your booking payment', 'advit-ems' ); ?></h1>
				<p><?php echo esc_html( (string) $booking->title ); ?></p>
				<p><strong><?php esc_html_e( 'Booked date and time:', 'advit-ems' ); ?></strong> <?php echo esc_html( self::booking_time( $booking ) ); ?></p>
				<p><strong><?php esc_html_e( 'Amount due:', 'advit-ems' ); ?></strong> NPR <?php echo esc_html( number_format_i18n( (float) $booking->amount_due, 2 ) ); ?></p>
				<?php if ( 'paid' === (string) $booking->payment_status ) : ?>
					<p role="status"><?php esc_html_e( 'This booking has already been paid. Check your email for the confirmation.', 'advit-ems' ); ?></p>
				<?php elseif ( 'submitted' === (string) $booking->payment_status ) : ?>
					<p role="status"><?php esc_html_e( 'Your transaction reference is awaiting ADVIT verification. We will email you when the booking is confirmed.', 'advit-ems' ); ?></p>
				<?php else : ?>
					<?php self::render_qr_instructions(); ?>
					<form class="advit-portal-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<?php wp_nonce_field( 'advit_submit_booking_payment' ); ?>
						<input type="hidden" name="action" value="advit_submit_booking_payment">
						<input type="hidden" name="booking_type" value="<?php echo esc_attr( $type ); ?>">
						<input type="hidden" name="booking_id" value="<?php echo esc_attr( (string) $booking_id ); ?>">
						<input type="hidden" name="token" value="<?php echo esc_attr( $token ); ?>">
						<label><?php esc_html_e( 'Transaction reference / ID', 'advit-ems' ); ?><input name="transaction_reference" minlength="4" maxlength="120" autocomplete="off" required></label>
						<button class="advit-portal-button" type="submit"><?php esc_html_e( 'Submit payment for verification', 'advit-ems' ); ?></button>
					</form>
				<?php endif; ?>
			</section>
		</main>
		<?php
		get_footer();
		exit;
	}

	public static function handle_payment_submission(): void {
		check_admin_referer( 'advit_submit_booking_payment' );
		$type = isset( $_POST['booking_type'] ) && is_string( $_POST['booking_type'] ) ? sanitize_key( wp_unslash( $_POST['booking_type'] ) ) : '';
		$booking_id = isset( $_POST['booking_id'] ) ? absint( wp_unslash( $_POST['booking_id'] ) ) : 0;
		$token = isset( $_POST['token'] ) && is_string( $_POST['token'] ) ? sanitize_text_field( wp_unslash( $_POST['token'] ) ) : '';
		$reference = isset( $_POST['transaction_reference'] ) && is_string( $_POST['transaction_reference'] ) ? sanitize_text_field( wp_unslash( $_POST['transaction_reference'] ) ) : '';
		$booking = self::get_booking( $type, $booking_id );
		if ( ! $booking || ! self::token_matches( $booking, $token ) || ! in_array( (string) $booking->payment_status, array( 'awaiting_payment', 'rejected' ), true ) || strlen( $reference ) < 4 || strlen( $reference ) > 120 ) {
			wp_die( esc_html__( 'The payment reference could not be submitted. Check the link and reference, then try again.', 'advit-ems' ), '', array( 'response' => 400 ) );
		}
		global $wpdb;
		$updated = $wpdb->update(
			self::table_name( $type ),
			array(
				'payment_status' => 'submitted',
				'payment_reference' => $reference,
				'payment_submitted_at' => current_time( 'mysql' ),
				'updated_at' => current_time( 'mysql' ),
			),
			array( 'id' => $booking_id, 'payment_status' => $booking->payment_status ),
			array( '%s', '%s', '%s', '%s' ),
			array( '%d', '%s' )
		);
		if ( 1 !== $updated ) {
			wp_die( esc_html__( 'This payment has already been submitted or changed. Refresh the page and check the current status.', 'advit-ems' ), '', array( 'response' => 409 ) );
		}
		advit_audit( 'booking_payment_submitted', 'bookings', $booking_id, array( 'type' => $type ) );
		self::notify_staff_payment_submitted( $booking, $reference );
		wp_safe_redirect( add_query_arg( array( 'advit_booking_payment' => 1, 'booking_type' => $type, 'booking_id' => $booking_id, 'token' => $token, 'payment_result' => 'submitted' ), home_url( '/' ) ) );
		exit;
	}

	public static function handle_payment_review(): void {
		if ( ! self::can_manage() ) {
			wp_die( esc_html__( 'Forbidden', 'advit-ems' ), '', array( 'response' => 403 ) );
		}
		$type = isset( $_POST['booking_type'] ) && is_string( $_POST['booking_type'] ) ? sanitize_key( wp_unslash( $_POST['booking_type'] ) ) : '';
		$booking_id = isset( $_POST['booking_id'] ) ? absint( wp_unslash( $_POST['booking_id'] ) ) : 0;
		check_admin_referer( 'advit_review_booking_payment_' . $type . '_' . $booking_id );
		$decision = isset( $_POST['decision'] ) && is_string( $_POST['decision'] ) ? sanitize_key( wp_unslash( $_POST['decision'] ) ) : '';
		$booking = self::get_booking( $type, $booking_id );
		if ( ! $booking || ! in_array( $decision, array( 'verify', 'reject', 'resend' ), true ) ) {
			wp_die( esc_html__( 'Invalid booking payment action.', 'advit-ems' ), '', array( 'response' => 400 ) );
		}

		if ( 'resend' === $decision ) {
			if ( ! in_array( (string) $booking->payment_status, array( 'awaiting_payment', 'rejected' ), true ) ) {
				wp_die( esc_html__( 'A payment link is not available for this booking status.', 'advit-ems' ), '', array( 'response' => 409 ) );
			}
			$token = self::refresh_token( $type, $booking_id );
			if ( '' === $token || ! self::send_payment_email( $type, $booking_id, $token ) ) {
				wp_die( esc_html__( 'The payment link could not be emailed. Check the mail configuration and retry.', 'advit-ems' ), '', array( 'response' => 500 ) );
			}
			self::redirect_after_review();
		}
		if ( 'submitted' !== (string) $booking->payment_status ) {
			wp_die( esc_html__( 'This payment reference is no longer waiting for review.', 'advit-ems' ), '', array( 'response' => 409 ) );
		}
		global $wpdb;
		$update = array(
			'payment_status' => 'verify' === $decision ? 'paid' : 'rejected',
			'updated_at' => current_time( 'mysql' ),
		);
		$formats = array( '%s', '%s' );
		if ( 'verify' === $decision ) {
			$update['payment_verified_at'] = current_time( 'mysql' );
			$update['payment_verified_by'] = get_current_user_id();
			$update['payment_token_hash'] = '';
			$update['payment_token_expires_at'] = null;
			$formats = array( '%s', '%s', '%s', '%d', '%s', '%s' );
		}
		$updated = $wpdb->update(
			self::table_name( $type ),
			$update,
			array( 'id' => $booking_id, 'payment_status' => 'submitted' ),
			$formats,
			array( '%d', '%s' )
		);
		if ( 1 !== $updated ) {
			wp_die( esc_html__( 'The payment status could not be updated. Refresh and retry.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		advit_audit( 'booking_payment_' . $decision, 'bookings', $booking_id, array( 'type' => $type ) );
		if ( 'verify' === $decision ) {
			global $wpdb;
			$student = null;
			if ( is_email( (string) ( $booking->email ?? '' ) ) ) {
				$student = $wpdb->get_row(
					$wpdb->prepare(
						"SELECT id, full_name FROM {$wpdb->prefix}advit_students WHERE email = %s AND archived = 0 AND status = 'active' ORDER BY id ASC LIMIT 1",
						strtolower( sanitize_email( (string) $booking->email ) )
					)
				);
			}
			if ( $student ) {
				$ledger_note = sprintf( 'Booking payment #%d — %s', $booking_id, (string) ( $booking->payment_reference ?? '' ) );
				$ledger_result = Advit_Payments::add_payment(
					(int) $student->id,
					(float) $booking->amount_due,
					'qr_payment',
					$ledger_note,
					current_time( 'Y-m-d' )
				);
				if ( is_wp_error( $ledger_result ) ) {
					error_log( 'ADVIT booking payment could not be linked to student ledger #' . (int) $student->id . ': ' . $ledger_result->get_error_message() );
					advit_audit( 'booking_payment_ledger_failed', 'payments', $booking_id, array( 'type' => $type, 'student_id' => (int) $student->id, 'error' => $ledger_result->get_error_message() ) );
				} else {
					advit_audit( 'booking_payment_ledger_linked', 'payments', (int) $ledger_result, array( 'type' => $type, 'booking_id' => $booking_id, 'student_id' => (int) $student->id ) );
				}
			}
			self::send_confirmation_email( $type, $booking_id );
			self::notify_linked_student( $booking );
		} elseif ( '' !== (string) $booking->payment_token_hash ) {
			$token = self::refresh_token( $type, $booking_id );
			if ( '' !== $token ) {
				self::send_payment_rejected_email( $type, $booking_id, $token );
			}
		}
		self::redirect_after_review();
	}

	public static function handle_manage_booking(): void {
		if ( ! self::can_manage() ) {
			wp_die( esc_html__( 'Forbidden', 'advit-ems' ), '', array( 'response' => 403 ) );
		}
		$type = isset( $_POST['booking_type'] ) && is_string( $_POST['booking_type'] ) ? sanitize_key( wp_unslash( $_POST['booking_type'] ) ) : '';
		$booking_id = isset( $_POST['booking_id'] ) ? absint( wp_unslash( $_POST['booking_id'] ) ) : 0;
		check_admin_referer( 'advit_manage_booking_' . $type . '_' . $booking_id );
		$decision = isset( $_POST['decision'] ) && is_string( $_POST['decision'] ) ? sanitize_key( wp_unslash( $_POST['decision'] ) ) : '';
		$booking = self::get_booking( $type, $booking_id );
		if ( ! $booking || ! in_array( $decision, array( 'reschedule', 'delete' ), true ) ) {
			wp_die( esc_html__( 'Invalid booking management action.', 'advit-ems' ), '', array( 'response' => 400 ) );
		}
		global $wpdb;
		$table = self::table_name( $type );

		if ( 'delete' === $decision ) {
			if ( 'submitted' === (string) $booking->payment_status ) {
				wp_die( esc_html__( 'Review the submitted payment before deleting this booking.', 'advit-ems' ), '', array( 'response' => 409 ) );
			}
			if ( 'paid' === (string) $booking->payment_status ) {
				$updated = $wpdb->update(
					$table,
					array( 'status' => 'cancelled', 'payment_token_hash' => '', 'payment_token_expires_at' => null, 'updated_at' => current_time( 'mysql' ) ),
					array( 'id' => $booking_id ),
					array( '%s', '%s', '%s', '%s' ),
					array( '%d' )
				);
				if ( 1 !== $updated ) {
					wp_die( esc_html__( 'The paid booking could not be cancelled. Refresh and retry.', 'advit-ems' ), '', array( 'response' => 500 ) );
				}
				advit_audit( 'paid_booking_cancelled', 'bookings', $booking_id, array( 'type' => $type ) );
			} else {
				$deleted = $wpdb->delete( $table, array( 'id' => $booking_id ), array( '%d' ) );
				if ( 1 !== $deleted ) {
					wp_die( esc_html__( 'The booking could not be deleted. Refresh and retry.', 'advit-ems' ), '', array( 'response' => 500 ) );
				}
				advit_audit( 'booking_deleted', 'bookings', $booking_id, array( 'type' => $type ) );
			}
			self::send_cancellation_email( $booking );
			self::redirect_after_review();
		}

		if ( 'submitted' === (string) $booking->payment_status ) {
			wp_die( esc_html__( 'Review the submitted payment before changing the booked date.', 'advit-ems' ), '', array( 'response' => 409 ) );
		}
		if ( 'event' === $type ) {
			$target_id = isset( $_POST['event_id'] ) ? absint( wp_unslash( $_POST['event_id'] ) ) : 0;
			$target = self::get_event( $target_id, (string) $booking->event_type );
			if ( ! $target ) {
				wp_die( esc_html__( 'Choose a published date for the same event type.', 'advit-ems' ), '', array( 'response' => 400 ) );
			}
			if ( $target_id !== (int) $booking->event_id ) {
				$active = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}advit_event_bookings WHERE event_id=%d AND status IN ('pending','confirmed')", $target_id ) );
				$duplicate = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}advit_event_bookings WHERE event_id=%d AND email=%s AND id<>%d", $target_id, (string) $booking->email, $booking_id ) );
				if ( $active >= (int) $target->capacity || $duplicate > 0 ) {
					wp_die( esc_html__( 'The selected event is full or this email already has a booking for it.', 'advit-ems' ), '', array( 'response' => 409 ) );
				}
			}
			$target_fee = round( (float) $target->fee, 2 );
			if ( 'paid' === (string) $booking->payment_status && $target_fee !== round( (float) $booking->amount_due, 2 ) ) {
				wp_die( esc_html__( 'The new date has a different fee. Resolve the price difference or refund before rescheduling a paid booking.', 'advit-ems' ), '', array( 'response' => 409 ) );
			}
			$updated = $wpdb->update( $table, array( 'event_id' => $target_id, 'amount_due' => number_format( $target_fee, 2, '.', '' ), 'updated_at' => current_time( 'mysql' ) ), array( 'id' => $booking_id ), array( '%d', '%f', '%s' ), array( '%d' ) );
		} else {
			$date = isset( $_POST['visit_date'] ) && is_string( $_POST['visit_date'] ) ? sanitize_text_field( wp_unslash( $_POST['visit_date'] ) ) : '';
			$time = isset( $_POST['visit_time'] ) && is_string( $_POST['visit_time'] ) ? sanitize_text_field( wp_unslash( $_POST['visit_time'] ) ) : '';
			if ( ! Advit_Bookings::is_available_reschedule_slot( $date, $time, $booking_id ) ) {
				wp_die( esc_html__( 'Choose an available date and time within the configured ADVIT booking schedule.', 'advit-ems' ), '', array( 'response' => 409 ) );
			}
			$updated = $wpdb->update( $table, array( 'visit_date' => $date, 'visit_time' => $time, 'updated_at' => current_time( 'mysql' ) ), array( 'id' => $booking_id ), array( '%s', '%s', '%s' ), array( '%d' ) );
		}
		if ( false === $updated ) {
			wp_die( esc_html__( 'The booking date could not be changed. Refresh and retry.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		advit_audit( 'booking_rescheduled', 'bookings', $booking_id, array( 'type' => $type ) );
		$updated_booking = self::get_booking( $type, $booking_id );
		if ( 'awaiting_payment' === (string) $booking->payment_status || 'rejected' === (string) $booking->payment_status ) {
			$token = self::refresh_token( $type, $booking_id );
			if ( '' === $token || ! self::send_payment_email( $type, $booking_id, $token ) ) {
				wp_die( esc_html__( 'The date was changed, but the updated payment link could not be emailed. Check SMTP settings and resend the link.', 'advit-ems' ), '', array( 'response' => 500 ) );
			}
		} elseif ( 'paid' === (string) $booking->payment_status ) {
			self::send_confirmation_email( $type, $booking_id );
		} elseif ( $updated_booking && is_email( (string) $updated_booking->email ) ) {
			self::send_email( (string) $updated_booking->email, __( 'Your ADVIT requested date has changed', 'advit-ems' ), self::email_template( $updated_booking, __( 'ADVIT updated the requested date for your booking. Staff will review and confirm the new time.', 'advit-ems' ), '', '' ) );
		}
		self::redirect_after_review();
	}

	public static function render_student_reminders( WP_User $user ): void {
		if ( ! in_array( 'advit_student', (array) $user->roles, true ) || 'approved' !== (string) get_user_meta( $user->ID, 'advit_portal_status', true ) ) {
			return;
		}
		global $wpdb;
		$bookings = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT 'appointment' AS booking_type, id, purpose AS title, visit_date AS booking_date, visit_time AS booking_time, visitor_timezone FROM {$wpdb->prefix}advit_frontdesk_visits WHERE booking_source = 'public' AND status = 'scheduled' AND payment_status = 'paid' AND email = %s AND visit_date >= %s
				UNION ALL
				SELECT 'event' AS booking_type, b.id, e.title, e.event_date AS booking_date, e.start_time AS booking_time, b.visitor_timezone FROM {$wpdb->prefix}advit_event_bookings b INNER JOIN {$wpdb->prefix}advit_booking_events e ON e.id = b.event_id WHERE b.status = 'confirmed' AND b.payment_status = 'paid' AND b.email = %s AND e.event_date >= %s
				ORDER BY booking_date ASC, booking_time ASC LIMIT 20",
				(string) $user->user_email,
				current_time( 'Y-m-d' ),
				(string) $user->user_email,
				current_time( 'Y-m-d' )
			)
		);
		?>
		<section class="advit-portal-card" id="advit-dashboard-bookings">
			<h2><?php esc_html_e( 'My booked dates', 'advit-ems' ); ?></h2>
			<?php if ( empty( $bookings ) ) : ?>
				<p><?php esc_html_e( 'No upcoming paid booking dates are linked to this account yet.', 'advit-ems' ); ?></p>
			<?php else : ?>
				<ul>
					<?php foreach ( $bookings as $booking ) : ?>
						<li><strong><?php echo esc_html( (string) $booking->title ); ?></strong> — <?php echo esc_html( self::booking_time( $booking ) ); ?></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</section>
		<?php
	}

	private static function send_payment_email( string $type, int $booking_id, string $token ): bool {
		$booking = self::get_booking( $type, $booking_id );
		if ( ! $booking || ! is_email( (string) $booking->email ) ) {
			return false;
		}
		$url = self::payment_url( $type, $booking_id, $token );
		$subject = __( 'Booking approved — complete your ADVIT payment', 'advit-ems' );
		$intro = __( 'Your booking request has been approved. Complete payment using the secure link below; ADVIT will confirm the date by email after verifying your transaction reference.', 'advit-ems' );
		$body = self::email_template( $booking, $intro, $url, __( 'Pay for my booking', 'advit-ems' ) );
		return self::send_email( (string) $booking->email, $subject, $body );
	}

	private static function send_payment_rejected_email( string $type, int $booking_id, string $token ): void {
		$booking = self::get_booking( $type, $booking_id );
		if ( $booking && is_email( (string) $booking->email ) ) {
			$body = self::email_template( $booking, __( 'We could not verify the transaction reference you submitted. Please check the reference and submit it again using the secure link.', 'advit-ems' ), self::payment_url( $type, $booking_id, $token ), __( 'Submit payment reference again', 'advit-ems' ) );
			self::send_email( (string) $booking->email, __( 'Action needed for your ADVIT booking payment', 'advit-ems' ), $body );
		}
	}

	private static function send_confirmation_email( string $type, int $booking_id ): void {
		$booking = self::get_booking( $type, $booking_id );
		if ( ! $booking || ! is_email( (string) $booking->email ) ) {
			return;
		}
		$body = self::email_template(
			$booking,
			sprintf( __( 'Thank you for choosing ADVIT Global Education. Your payment has been verified, and your date is booked for %s.', 'advit-ems' ), self::booking_time( $booking ) ),
			'',
			''
		);
		if ( ! self::send_email( (string) $booking->email, __( 'Your ADVIT date is booked — thank you', 'advit-ems' ), $body ) ) {
			error_log( 'ADVIT booking confirmation email could not be sent for booking ID ' . $booking_id );
		}
	}

	private static function send_free_confirmation_email( int $booking_id ): void {
		$booking = self::get_booking( 'event', $booking_id );
		if ( ! $booking || ! is_email( (string) $booking->email ) ) {
			return;
		}
		$body = self::email_template(
			$booking,
			sprintf( __( 'Your free demo session has been confirmed for %s.', 'advit-ems' ), self::booking_time( $booking ) ),
			'',
			''
		);
		if ( ! self::send_email( (string) $booking->email, __( 'Your free ADVIT demo session is confirmed', 'advit-ems' ), $body ) ) {
			error_log( 'ADVIT free demo confirmation email could not be sent for booking ID ' . $booking_id );
		}
	}

	private static function email_template( object $booking, string $intro, string $button_url, string $button_label ): string {
		$name = esc_html( (string) $booking->full_name );
		$title = esc_html( (string) $booking->title );
		$date = esc_html( self::booking_time( $booking ) );
		$amount = 'not_required' === (string) ( $booking->payment_status ?? '' ) ? esc_html__( 'Free', 'advit-ems' ) : esc_html( number_format_i18n( (float) $booking->amount_due, 2 ) );
		$whatsapp = esc_url( self::whatsapp_url( $booking ) );
		$button = '' !== $button_url ? '<p style="margin:28px 0;text-align:center"><a href="' . esc_url( $button_url ) . '" style="display:inline-block;padding:14px 24px;border-radius:8px;background:#08b35a;color:#fff;text-decoration:none;font-weight:700">' . esc_html( $button_label ) . '</a></p>' : '';
		$support = '' !== $whatsapp ? '<p style="margin:24px 0"><a href="' . $whatsapp . '" style="display:inline-block;padding:13px 22px;border-radius:8px;background:#08b35a;color:#fff;text-decoration:none;font-weight:700">Chat with ADVIT on WhatsApp &#8599;</a></p>' : '';
		return '<!doctype html><html><body style="margin:0;background:#f4f6f8;font-family:Arial,sans-serif;color:#17283e"><div style="max-width:680px;margin:24px auto;background:#fff;padding:36px 32px;border-radius:12px"><p style="color:#64748b;font-size:12px;letter-spacing:2px">ADVIT GLOBAL EDUCATION</p><h1 style="font-size:24px">Hello ' . $name . ',</h1><p style="font-size:16px;line-height:1.6">' . esc_html( $intro ) . '</p><div style="padding:18px;background:#f4f8fc;border-radius:8px"><p><strong>Booking:</strong> ' . $title . '</p><p><strong>Date and time:</strong> ' . $date . '</p><p><strong>Amount:</strong> NPR ' . $amount . '</p></div>' . $button . '<p style="line-height:1.6">If you have any questions, contact our support team on WhatsApp.</p>' . $support . '<p style="line-height:1.6">Best regards,<br><strong>ADVIT Global Education Team</strong></p></div></body></html>';
	}

	private static function send_email( string $recipient, string $subject, string $body ): bool {
		$headers = array( 'Content-Type: text/html; charset=UTF-8', 'From: ADVIT Global Education <advitglobaleducation@gmail.com>' );
		if ( ! wp_mail( $recipient, $subject, $body, $headers ) ) {
			error_log( 'ADVIT booking email could not be sent to ' . $recipient . '. Verify SMTP settings.' );
			return false;
		}
		return true;
	}

	private static function render_qr_instructions(): void {
		$settings = class_exists( 'Advit_Student_Payments' ) ? Advit_Student_Payments::get_settings_for_student() : array();
		if ( ! empty( $settings['enabled'] ) && ! empty( $settings['show_booking_qr'] ) && ! empty( $settings['qr_image_url'] ) ) {
			?>
			<?php if ( ! empty( $settings['account_name'] ) ) : ?><p><strong><?php esc_html_e( 'Account:', 'advit-ems' ); ?></strong> <?php echo esc_html( (string) $settings['account_name'] ); ?></p><?php endif; ?>
			<figure class="advit-student-payment-qr"><img src="<?php echo esc_url( (string) $settings['qr_image_url'] ); ?>" alt="<?php esc_attr_e( 'ADVIT payment QR code', 'advit-ems' ); ?>" loading="lazy"></figure>
			<?php if ( ! empty( $settings['instructions'] ) ) : ?><p><?php echo nl2br( esc_html( (string) $settings['instructions'] ) ); ?></p><?php endif; ?>
			<?php
		} else {
			?>
			<p><?php esc_html_e( 'Please contact ADVIT to receive payment instructions, then return here to submit your transaction reference.', 'advit-ems' ); ?></p>
			<?php
		}
	}

	private static function token_matches( object $booking, string $token ): bool {
		$hash = (string) ( $booking->payment_token_hash ?? '' );
		$expires = (string) ( $booking->payment_token_expires_at ?? '' );
		return '' !== $token
			&& '' !== $hash
			&& hash_equals( $hash, hash( 'sha256', $token ) )
			&& '' !== $expires
			&& $expires >= current_time( 'mysql' );
	}

	private static function refresh_token( string $type, int $booking_id ): string {
		$token = bin2hex( random_bytes( 32 ) );
		global $wpdb;
		$updated = $wpdb->update(
			self::table_name( $type ),
			array(
				'payment_token_hash' => hash( 'sha256', $token ),
				'payment_token_expires_at' => wp_date( 'Y-m-d H:i:s', time() + self::TOKEN_LIFETIME, wp_timezone() ),
				'updated_at' => current_time( 'mysql' ),
			),
			array( 'id' => $booking_id ),
			array( '%s', '%s', '%s' ),
			array( '%d' )
		);
		return 1 === $updated ? $token : '';
	}

	private static function payment_url( string $type, int $booking_id, string $token ): string {
		return add_query_arg(
			array( 'advit_booking_payment' => 1, 'booking_type' => $type, 'booking_id' => $booking_id, 'token' => $token ),
			home_url( '/' )
		);
	}

	private static function booking_time( object $booking ): string {
		$date = (string) ( $booking->booking_date ?? '' );
		$time = substr( (string) ( $booking->booking_time ?? '' ), 0, 5 );
		$timezone = (string) ( $booking->visitor_timezone ?? '' );
		if ( ! Advit_Bookings::is_valid_timezone( $timezone ) ) {
			$timezone = wp_timezone()->getName();
		}
		return Advit_Bookings::format_requested_time( $date, $time, $timezone ) . ' (' . $timezone . ')';
	}

	private static function whatsapp_url( object $booking ): string {
		$settings = class_exists( 'Advit_Website_Store' ) ? Advit_Website_Store::get_all() : array();
		$contact = isset( $settings['contact'] ) && is_array( $settings['contact'] ) ? $settings['contact'] : array();
		$numbers = isset( $contact['whatsapp_numbers'] ) && is_array( $contact['whatsapp_numbers'] ) ? $contact['whatsapp_numbers'] : array( $contact['whatsapp'] ?? '' );
		$number = isset( $numbers[0] ) && is_scalar( $numbers[0] ) ? preg_replace( '/\D+/', '', (string) $numbers[0] ) : '';
		if ( '' === $number ) {
			return '';
		}
		return 'https://wa.me/' . $number . '?text=' . rawurlencode( sprintf( 'Hello ADVIT, I have a question about booking #%d.', (int) $booking->id ) );
	}

	private static function notify_staff_payment_submitted( object $booking, string $reference ): void {
		$recipients = array_filter(
			array_unique(
				array_merge(
					array( Advit_Account_Management::admin_notification_email() ),
					array_map(
						static function ( WP_User $user ): string {
							return sanitize_email( (string) $user->user_email );
						},
						get_users( array( 'role' => 'advit_receptionist', 'number' => 200 ) )
					)
				)
			),
			'is_email'
		);
		$message = sprintf( "A booking payment reference is ready for review.\n\nName: %s\nBooking: %s\nDate: %s\nAmount due: NPR %s\nReference: %s\n\nReview it in the ADVIT booking dashboard.", $booking->full_name, $booking->title, self::booking_time( $booking ), number_format_i18n( (float) $booking->amount_due, 2 ), $reference );
		foreach ( $recipients as $recipient ) {
			wp_mail( $recipient, __( 'ADVIT booking payment submitted for review', 'advit-ems' ), $message );
		}
	}

	private static function notify_linked_student( object $booking ): void {
		$user = get_user_by( 'email', (string) $booking->email );
		if ( ! $user || ! in_array( 'advit_student', (array) $user->roles, true ) ) {
			return;
		}
		global $wpdb;
		$wpdb->insert(
			$wpdb->prefix . 'advit_notifications',
			array(
				'user_id' => (int) $user->ID,
				'title' => __( 'Your booking is confirmed', 'advit-ems' ),
				'message' => sprintf( __( '%1$s is booked for %2$s.', 'advit-ems' ), (string) $booking->title, self::booking_time( $booking ) ),
				'link' => 'student-dashboard/#advit-dashboard-bookings',
				'type' => 'booking',
				'is_read' => 0,
				'created_at' => current_time( 'mysql' ),
			),
			array( '%d', '%s', '%s', '%s', '%s', '%d', '%s' )
		);
	}

	private static function send_cancellation_email( object $booking ): void {
		if ( is_email( (string) $booking->email ) ) {
			$body = self::email_template(
				$booking,
				__( 'ADVIT has cancelled this booking. If payment was already made, please contact our team to arrange any applicable refund.', 'advit-ems' ),
				'',
				''
			);
			self::send_email( (string) $booking->email, __( 'Update about your ADVIT booking', 'advit-ems' ), $body );
		}
	}

	private static function get_available_events( string $event_type ): array {
		static $events_by_type = array();
		if ( ! isset( $events_by_type[ $event_type ] ) ) {
			global $wpdb;
			$events_by_type[ $event_type ] = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT id, title, event_date, start_time FROM {$wpdb->prefix}advit_booking_events WHERE event_type=%s AND status='published' AND event_date >= %s ORDER BY event_date ASC, start_time ASC LIMIT 100",
					$event_type,
					current_time( 'Y-m-d' )
				)
			);
		}
		return is_array( $events_by_type[ $event_type ] ) ? $events_by_type[ $event_type ] : array();
	}

	private static function get_event( int $event_id, string $event_type ): ?object {
		global $wpdb;
		return $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$wpdb->prefix}advit_booking_events WHERE id=%d AND event_type=%s AND status='published' AND event_date >= %s LIMIT 1",
				$event_id,
				$event_type,
				current_time( 'Y-m-d' )
			)
		);
	}

	private static function redirect_after_review(): void {
		$referer = wp_get_referer();
		wp_safe_redirect( wp_validate_redirect( $referer ? $referer : admin_url( 'admin.php?page=advit-event-schedule' ), admin_url() ) );
		exit;
	}

	private static function table_name( string $type ): string {
		global $wpdb;
		return 'event' === $type ? $wpdb->prefix . 'advit_event_bookings' : $wpdb->prefix . 'advit_frontdesk_visits';
	}

	private static function can_manage(): bool {
		return current_user_can( 'manage_options' ) || ( function_exists( 'advit_user_can' ) && advit_user_can( 'inquiries', 'edit' ) );
	}
}
