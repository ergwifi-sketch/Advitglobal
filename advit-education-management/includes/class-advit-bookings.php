<?php
/**
 * Public booking requests and staff-confirmed appointment slots.
 *
 * @package Advit_EMS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Advit_Bookings {

	private const SETTINGS_OPTION = 'advit_booking_settings';

	public static function init(): void {
		add_shortcode( 'advit_booking_request', array( __CLASS__, 'render_form' ) );
		add_action( 'admin_menu', array( __CLASS__, 'register_menu' ) );
		add_action( 'admin_post_nopriv_advit_submit_booking_request', array( __CLASS__, 'handle_submission' ) );
		add_action( 'admin_post_advit_submit_booking_request', array( __CLASS__, 'handle_submission' ) );
		add_action( 'admin_post_advit_save_booking_settings', array( __CLASS__, 'handle_save_settings' ) );
		add_action( 'admin_post_advit_review_booking_request', array( __CLASS__, 'handle_review' ) );
	}

	public static function render_form( array $atts = array() ): string {
		$atts = shortcode_atts(
			array(
				'type' => '',
				'form_id' => '',
				'title' => '',
				'description' => '',
				'course' => '',
				'button_label' => '',
				'date_label' => '',
				'time_label' => '',
				'collapsible' => false,
			),
			$atts,
			'advit_booking_request'
		);
		$fixed_type = sanitize_key( (string) $atts['type'] );
		if ( ! in_array( $fixed_type, array( 'consultation', 'exam_booking', 'class_request', 'demo_session', 'mock_test' ), true ) ) {
			$fixed_type = '';
		}
		$form_id = sanitize_key( (string) $atts['form_id'] );
		$title = sanitize_text_field( (string) $atts['title'] );
		$description = sanitize_textarea_field( (string) $atts['description'] );
		$collapsible = in_array( $atts['collapsible'], array( true, 1, '1', 'true', 'yes' ), true );
		if ( in_array( $fixed_type, array( 'demo_session', 'mock_test' ), true ) && class_exists( 'Advit_Event_Bookings' ) ) {
			$calendar = Advit_Event_Bookings::render_calendar( array( 'type' => $fixed_type ) );
			if ( $collapsible ) {
				$default_heading = 'mock_test' === $fixed_type ? __( 'Choose an available mock-test date', 'advit-ems' ) : __( 'Choose an available demo-class date', 'advit-ems' );
				$heading = '' !== $title ? $title : $default_heading;
				$event_type = isset( $_GET['advit_event_type'] ) && is_string( $_GET['advit_event_type'] ) ? sanitize_key( wp_unslash( $_GET['advit_event_type'] ) ) : '';
				$open = $event_type === $fixed_type ? ' open' : '';
				return '<details class="advit-form-disclosure advit-form-disclosure--events"' . $open . '><summary><strong>' . esc_html( $heading ) . '</strong><span>' . esc_html( $description ) . '</span></summary>' . $calendar . '</details>';
			}
			return $calendar;
		}
		$course = sanitize_text_field( (string) $atts['course'] );
		$button_label = sanitize_text_field( (string) $atts['button_label'] );
		$date_label = sanitize_text_field( (string) $atts['date_label'] );
		$time_label = sanitize_text_field( (string) $atts['time_label'] );
		$settings = self::get_settings();
		$status = isset( $_GET['advit_booking'] ) && is_string( $_GET['advit_booking'] ) ? sanitize_key( wp_unslash( $_GET['advit_booking'] ) ) : '';
		$status_form = isset( $_GET['advit_booking_form'] ) && is_string( $_GET['advit_booking_form'] ) ? sanitize_key( wp_unslash( $_GET['advit_booking_form'] ) ) : '';
		if ( '' !== $form_id && '' !== $status_form && $form_id !== $status_form ) {
			$status = '';
		}
		$today = new DateTimeImmutable( current_time( 'Y-m-d' ), wp_timezone() );
		$last_booking_day = $today->modify( '+' . (int) $settings['horizon_days'] . ' days' )->format( 'Y-m-d' );
		$return_url = is_front_page() ? home_url( '/' ) : ( get_permalink() ?: home_url( '/' ) );
		$return_url = remove_query_arg( array( 'advit_booking', 'advit_booking_form' ), $return_url );
		$form_heading = '' !== $title ? $title : __( 'Request an appointment or exam booking', 'advit-ems' );
		$form_description = '' !== $description ? $description : __( 'This is a request only. Your appointment or exam booking is not confirmed until ADVIT staff reviews and confirms it.', 'advit-ems' );
		$date_field_label = '' !== $date_label ? $date_label : __( 'Preferred date', 'advit-ems' );
		$time_field_label = '' !== $time_label ? $time_label : __( 'Preferred time', 'advit-ems' );
		ob_start();
		?>
		<?php if ( $collapsible ) : ?>
			<details class="advit-form-disclosure"<?php echo in_array( $status, array( 'sent', 'unavailable', 'error', 'notification_error' ), true ) && $form_id === $status_form ? ' open' : ''; ?>>
				<summary><strong><?php echo esc_html( $form_heading ); ?></strong><span><?php echo esc_html( $form_description ); ?></span></summary>
		<?php endif; ?>
		<div class="advit-form-card advit-booking-form">
			<?php if ( ! $collapsible ) : ?><h2><?php echo esc_html( $form_heading ); ?></h2><p><?php echo esc_html( $form_description ); ?></p><?php endif; ?>
			<?php if ( 'sent' === $status ) : ?>
				<div class="advit-alert advit-alert-success" role="status"><?php esc_html_e( 'Your request was sent. ADVIT will contact you after reviewing the requested slot.', 'advit-ems' ); ?></div>
			<?php elseif ( 'unavailable' === $status ) : ?>
				<div class="advit-alert advit-alert-error" role="alert"><?php esc_html_e( 'That time is unavailable or outside the booking schedule. Please choose another slot.', 'advit-ems' ); ?></div>
			<?php elseif ( 'error' === $status ) : ?>
				<div class="advit-alert advit-alert-error" role="alert"><?php esc_html_e( 'The request could not be submitted. Check the form and try again.', 'advit-ems' ); ?></div>
			<?php elseif ( 'notification_error' === $status ) : ?>
				<div class="advit-alert advit-alert-error" role="alert"><?php esc_html_e( 'Your request was saved, but staff notification could not be confirmed. Please contact ADVIT to verify it.', 'advit-ems' ); ?></div>
			<?php endif; ?>
			<?php if ( empty( $settings['enabled'] ) ) : ?>
				<p><?php esc_html_e( 'Online appointment requests are currently unavailable. Please contact ADVIT directly.', 'advit-ems' ); ?></p>
			<?php else : ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="advit-portal-form" data-advit-booking-form data-weekdays="<?php echo esc_attr( implode( ',', $settings['weekdays'] ) ); ?>">
					<?php wp_nonce_field( 'advit_submit_booking_request', 'advit_booking_nonce' ); ?>
					<input type="hidden" name="action" value="advit_submit_booking_request">
					<input type="hidden" name="booking_return_url" value="<?php echo esc_url( $return_url ); ?>">
					<?php if ( '' !== $form_id ) : ?><input type="hidden" name="booking_form_id" value="<?php echo esc_attr( $form_id ); ?>"><?php endif; ?>
					<label><?php esc_html_e( 'Full name', 'advit-ems' ); ?><input name="full_name" maxlength="160" autocomplete="name" required></label>
					<label><?php esc_html_e( 'Email address', 'advit-ems' ); ?><input name="email" type="email" maxlength="160" autocomplete="email" required></label>
					<label><?php esc_html_e( 'Phone / WhatsApp', 'advit-ems' ); ?><input name="phone" type="tel" maxlength="40" autocomplete="tel" required></label>
					<?php if ( '' !== $fixed_type ) : ?>
						<input type="hidden" name="booking_type" value="<?php echo esc_attr( $fixed_type ); ?>">
					<?php else : ?>
						<label><?php esc_html_e( 'Request type', 'advit-ems' ); ?>
							<select name="booking_type" required>
								<option value="consultation"><?php esc_html_e( 'Education consultation', 'advit-ems' ); ?></option>
								<option value="exam_booking"><?php esc_html_e( 'Official exam booking request (staff confirmation required)', 'advit-ems' ); ?></option>
								<option value="class_request"><?php esc_html_e( 'Class information request', 'advit-ems' ); ?></option>
							</select>
						</label>
					<?php endif; ?>
					<label><?php echo esc_html( 'exam_booking' === $fixed_type ? __( 'Exam / course', 'advit-ems' ) : __( 'Course / request', 'advit-ems' ) ); ?><input name="course" maxlength="100" value="<?php echo esc_attr( $course ); ?>"></label>
					<label><?php echo esc_html( $date_field_label ); ?><input name="visit_date" type="date" min="<?php echo esc_attr( $today->format( 'Y-m-d' ) ); ?>" max="<?php echo esc_attr( $last_booking_day ); ?>" required></label>
					<label><?php echo esc_html( $time_field_label ); ?>
						<select name="visit_time" required>
							<option value=""><?php esc_html_e( 'Choose a time', 'advit-ems' ); ?></option>
							<?php foreach ( self::get_slots( $settings ) as $slot ) : ?>
								<option value="<?php echo esc_attr( $slot ); ?>"><?php echo esc_html( $slot ); ?></option>
							<?php endforeach; ?>
						</select>
					</label>
					<p class="description" data-booking-day-message><?php echo esc_html( sprintf( __( 'Available booking days: %s. Staff will confirm the final time.', 'advit-ems' ), self::weekday_labels( $settings['weekdays'] ) ) ); ?></p>
					<button class="advit-btn advit-btn-primary" type="submit"><?php echo esc_html( '' !== $button_label ? $button_label : __( 'Send booking request', 'advit-ems' ) ); ?></button>
				</form>
				<?php wp_enqueue_script( 'advit-booking-form', ADVIT_EMS_URL . 'assets/booking.js', array(), ADVIT_EMS_VERSION, true ); ?>
			<?php endif; ?>
		</div>
		<?php if ( $collapsible ) : ?></details><?php endif; ?>
		<?php
		return (string) ob_get_clean();
	}

	public static function render_reception_panel(): void {
		$user = wp_get_current_user();
		if ( ! array_intersect( array( 'administrator', 'advit_super_admin', 'advit_receptionist' ), (array) $user->roles ) ) {
			return;
		}

		global $wpdb;
		$table = $wpdb->prefix . 'advit_frontdesk_visits';
		$requests = $wpdb->get_results( "SELECT id, visit_date, visit_time, full_name, email, phone, purpose, status, created_at FROM {$table} WHERE booking_source = 'public' ORDER BY created_at DESC LIMIT 100" );
		if ( null === $requests ) {
			error_log( 'ADVIT reception public booking query failed: ' . $wpdb->last_error );
			wp_die( esc_html__( 'Public booking requests could not be loaded.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		$pending_count = $wpdb->get_var( "SELECT COUNT(*) FROM {$table} WHERE booking_source = 'public' AND status = 'pending'" );
		if ( null === $pending_count ) {
			error_log( 'ADVIT reception public booking totals query failed: ' . $wpdb->last_error );
			wp_die( esc_html__( 'Public booking request totals could not be loaded.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		?>
		<section class="advit-portal-card" id="advit-dashboard-public-bookings">
			<h2><?php esc_html_e( 'Public appointment & exam-date requests', 'advit-ems' ); ?></h2>
			<p><?php echo esc_html( sprintf( __( '%d requests awaiting staff review', 'advit-ems' ), (int) $pending_count ) ); ?></p>
			<?php if ( empty( $requests ) ) : ?>
				<p><?php esc_html_e( 'No public appointment or exam-date requests have been received yet.', 'advit-ems' ); ?></p>
			<?php else : ?>
				<div class="advit-portal-table-wrap">
					<table class="advit-portal-table">
						<thead><tr><th><?php esc_html_e( 'Visitor / student', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Request', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Preferred appointment', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Status', 'advit-ems' ); ?></th></tr></thead>
						<tbody>
							<?php foreach ( $requests as $request ) : ?>
								<tr>
									<td><strong><?php echo esc_html( $request->full_name ); ?></strong><br><a href="<?php echo esc_url( 'mailto:' . $request->email ); ?>"><?php echo esc_html( $request->email ); ?></a><?php if ( '' !== (string) $request->phone ) : ?><br><a href="<?php echo esc_url( 'tel:' . preg_replace( '/[^0-9+]/', '', (string) $request->phone ) ); ?>"><?php echo esc_html( $request->phone ); ?></a><?php endif; ?></td>
									<td><?php echo esc_html( $request->purpose ); ?></td>
									<td><?php echo esc_html( wp_date( get_option( 'date_format' ), strtotime( $request->visit_date ), wp_timezone() ) ); ?><br><?php echo esc_html( wp_date( get_option( 'time_format' ), strtotime( $request->visit_date . ' ' . $request->visit_time ), wp_timezone() ) ); ?></td>
									<td><?php echo esc_html( ucfirst( str_replace( '_', ' ', (string) $request->status ) ) ); ?></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			<?php endif; ?>
		</section>
		<?php
	}

	public static function register_menu(): void {
		add_submenu_page(
			'advit-ems',
			__( 'Booking Requests', 'advit-ems' ),
			__( 'Booking Requests', 'advit-ems' ),
			'advit_ems_access',
			'advit-booking-requests',
			array( __CLASS__, 'render_admin_page' )
		);
	}

	public static function render_admin_page(): void {
		if ( ! self::can_manage() ) {
			wp_die( esc_html__( 'Forbidden', 'advit-ems' ), '', array( 'response' => 403 ) );
		}
		global $wpdb;
		$settings = self::get_settings();
		$requests = $wpdb->get_results(
			"SELECT * FROM {$wpdb->prefix}advit_frontdesk_visits WHERE booking_source = 'public' AND status = 'pending' ORDER BY visit_date ASC, visit_time ASC LIMIT 100"
		);
		$notice = isset( $_GET['booking_reviewed'] ) && is_string( $_GET['booking_reviewed'] ) ? sanitize_key( wp_unslash( $_GET['booking_reviewed'] ) ) : '';
		?>
		<div class="wrap advit-ems-wrap">
			<h1><?php esc_html_e( 'Booking Requests', 'advit-ems' ); ?></h1>
			<?php if ( in_array( $notice, array( 'saved', 'confirmed', 'rejected' ), true ) ) : ?><div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Booking settings or request status saved.', 'advit-ems' ); ?></p></div><?php endif; ?>
			<h2><?php esc_html_e( 'Available booking slots', 'advit-ems' ); ?></h2>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="advit-ems-card">
				<?php wp_nonce_field( 'advit_save_booking_settings' ); ?>
				<input type="hidden" name="action" value="advit_save_booking_settings">
				<p><label><input type="checkbox" name="enabled" value="1" <?php checked( ! empty( $settings['enabled'] ) ); ?>> <?php esc_html_e( 'Accept public booking requests', 'advit-ems' ); ?></label></p>
				<fieldset><legend><?php esc_html_e( 'Available days', 'advit-ems' ); ?></legend>
					<?php foreach ( self::weekday_options() as $day => $label ) : ?>
						<label style="margin-right:12px"><input type="checkbox" name="weekdays[]" value="<?php echo esc_attr( (string) $day ); ?>" <?php checked( in_array( $day, $settings['weekdays'], true ) ); ?>> <?php echo esc_html( $label ); ?></label>
					<?php endforeach; ?>
				</fieldset>
				<p><label><?php esc_html_e( 'Opening time', 'advit-ems' ); ?> <input type="time" name="start_time" value="<?php echo esc_attr( $settings['start_time'] ); ?>" required></label>
				<label><?php esc_html_e( 'Closing time', 'advit-ems' ); ?> <input type="time" name="end_time" value="<?php echo esc_attr( $settings['end_time'] ); ?>" required></label></p>
				<p><label><?php esc_html_e( 'Slot length (minutes)', 'advit-ems' ); ?> <input type="number" name="slot_minutes" min="15" max="120" step="15" value="<?php echo esc_attr( (string) $settings['slot_minutes'] ); ?>" required></label>
				<label><?php esc_html_e( 'Booking horizon (days)', 'advit-ems' ); ?> <input type="number" name="horizon_days" min="1" max="90" value="<?php echo esc_attr( (string) $settings['horizon_days'] ); ?>" required></label></p>
				<?php submit_button( __( 'Save Booking Schedule', 'advit-ems' ) ); ?>
			</form>
			<h2><?php esc_html_e( 'Requests awaiting staff confirmation', 'advit-ems' ); ?></h2>
			<p><?php esc_html_e( 'A submitted request is not a confirmed appointment. Confirm only after checking availability and, for official exams, completing the external booking steps.', 'advit-ems' ); ?></p>
			<?php if ( empty( $requests ) ) : ?>
				<p><?php esc_html_e( 'No pending booking requests.', 'advit-ems' ); ?></p>
			<?php else : ?>
				<table class="wp-list-table widefat fixed striped">
					<thead><tr><th><?php esc_html_e( 'Applicant', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Request', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Requested slot', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Review', 'advit-ems' ); ?></th></tr></thead>
					<tbody>
						<?php foreach ( $requests as $request ) : ?>
							<tr>
								<td><strong><?php echo esc_html( $request->full_name ); ?></strong><br><?php echo esc_html( $request->email ); ?><br><?php echo esc_html( $request->phone ); ?></td>
								<td><?php echo esc_html( $request->purpose ); ?></td>
								<td><?php echo esc_html( $request->visit_date . ' ' . substr( (string) $request->visit_time, 0, 5 ) ); ?></td>
								<td>
									<?php foreach ( array( 'confirm' => __( 'Confirm slot', 'advit-ems' ), 'reject' => __( 'Decline', 'advit-ems' ) ) as $decision => $label ) : ?>
										<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline-block;margin:0 6px 6px 0">
											<?php wp_nonce_field( 'advit_review_booking_' . (int) $request->id ); ?>
											<input type="hidden" name="action" value="advit_review_booking_request">
											<input type="hidden" name="booking_id" value="<?php echo esc_attr( (string) $request->id ); ?>">
											<input type="hidden" name="decision" value="<?php echo esc_attr( $decision ); ?>">
											<button type="submit" class="button <?php echo 'confirm' === $decision ? 'button-primary' : ''; ?>"><?php echo esc_html( $label ); ?></button>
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

	public static function handle_submission(): void {
		check_admin_referer( 'advit_submit_booking_request', 'advit_booking_nonce' );
		$form_id = sanitize_key( self::post_string( 'booking_form_id' ) );
		$return_url = self::post_string( 'booking_return_url' );
		$settings = self::get_settings();
		if ( empty( $settings['enabled'] ) ) {
			self::redirect_public( 'error', $form_id, $return_url );
		}
		$full_name = self::post_string( 'full_name' );
		$email = sanitize_email( self::post_string( 'email' ) );
		$phone = self::post_string( 'phone' );
		$type = sanitize_key( self::post_string( 'booking_type' ) );
		$course = self::post_string( 'course' );
		$date = self::post_string( 'visit_date' );
		$time = self::post_string( 'visit_time' );
		if ( '' === $full_name || strlen( $full_name ) > 160 || ! is_email( $email ) || strlen( $phone ) > 40 || ! in_array( $type, array( 'consultation', 'exam_booking', 'class_request' ), true ) || strlen( $course ) > 100 || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) || ! checkdate( (int) substr( $date, 5, 2 ), (int) substr( $date, 8, 2 ), (int) substr( $date, 0, 4 ) ) || ! self::is_valid_slot( $date, $time, $settings ) ) {
			self::redirect_public( 'unavailable', $form_id, $return_url );
		}
		global $wpdb;
		$table = $wpdb->prefix . 'advit_frontdesk_visits';
		$conflict = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$table} WHERE visit_date = %s AND visit_time = %s AND status IN ('pending','scheduled','arrived')",
				$date,
				$time
			)
		);
		if ( $conflict > 0 ) {
			self::redirect_public( 'unavailable', $form_id, $return_url );
		}
		$type_labels = array(
			'exam_booking' => sprintf( __( 'Official %s exam-date assistance request', 'advit-ems' ), '' !== $course ? $course : __( 'test', 'advit-ems' ) ),
			'class_request' => __( 'Class information request', 'advit-ems' ),
			'consultation' => __( 'Education consultation', 'advit-ems' ),
		);
		$type_label = $type_labels[ $type ];
		$purpose = $type_label . ( '' !== $course ? ': ' . $course : '' );
		$inserted = $wpdb->insert(
			$table,
			array(
				'visit_date' => $date,
				'visit_time' => $time,
				'full_name' => $full_name,
				'email' => $email,
				'phone' => $phone,
				'purpose' => $purpose,
				'status' => 'pending',
				'created_by' => 0,
				'booking_source' => 'public',
				'created_at' => current_time( 'mysql' ),
			),
			array( '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%s' )
		);
		if ( false === $inserted ) {
			error_log( 'ADVIT public booking request could not be saved: ' . $wpdb->last_error );
			self::redirect_public( 'error', $form_id, $return_url );
		}
		$request_id = (int) $wpdb->insert_id;
		$dashboard_notified = Advit_Reception_Workspace::notify_super_admins_new_public_booking( $full_name, sprintf( '%s · %s %s', $purpose, $date, $time ) );
		$admin_recipients = array_unique( array_filter( array( sanitize_email( (string) get_option( 'admin_email', '' ) ), 'advitglobaleducation@gmail.com' ) ) );
		$admin_message = sprintf( "New ADVIT booking request\n\nName: %s\nEmail: %s\nPhone: %s\nRequested date/time: %s %s\nRequest: %s\n\nStatus: Pending staff confirmation.", $full_name, $email, $phone, $date, $time, $purpose );
		$admin_mail_sent = wp_mail( $admin_recipients, __( 'New ADVIT booking request', 'advit-ems' ), $admin_message );
		$reception_recipients = array();
		foreach ( get_users( array( 'role' => 'advit_receptionist', 'number' => 200 ) ) as $reception_user ) {
			$reception_email = sanitize_email( (string) $reception_user->user_email );
			if ( is_email( $reception_email ) ) {
				$reception_recipients[] = $reception_email;
			}
		}
		$reception_recipients = array_values( array_unique( $reception_recipients ) );
		$reception_mail_sent = ! empty( $reception_recipients );
		foreach ( $reception_recipients as $reception_recipient ) {
			if ( ! wp_mail( $reception_recipient, __( 'New exam-date assistance request', 'advit-ems' ), $admin_message ) ) {
				$reception_mail_sent = false;
			}
		}
		$student_mail_sent = wp_mail(
			$email,
			__( 'ADVIT received your appointment request', 'advit-ems' ),
			sprintf( "Hello %s,\n\nWe received your request for %s at %s.\nRequest: %s\n\nThis is not a confirmed appointment. ADVIT staff will contact you after reviewing the requested time.", $full_name, $date, $time, $purpose )
		);
		if ( ! $admin_mail_sent || ! $reception_mail_sent || ! $student_mail_sent || ! $dashboard_notified ) {
			error_log( 'ADVIT public booking notification failed for request ID ' . $request_id . '. Admin sent=' . ( $admin_mail_sent ? 'yes' : 'no' ) . '; Reception sent=' . ( $reception_mail_sent ? 'yes' : 'no' ) . '; requester sent=' . ( $student_mail_sent ? 'yes' : 'no' ) . '; Super Admin dashboard notified=' . ( $dashboard_notified ? 'yes' : 'no' ) . '.' );
			advit_audit( 'booking_request_notification_failed', 'bookings', $request_id, array( 'admin_mail_sent' => (bool) $admin_mail_sent, 'reception_mail_sent' => (bool) $reception_mail_sent, 'reception_recipient_count' => count( $reception_recipients ), 'requester_mail_sent' => (bool) $student_mail_sent, 'dashboard_notified' => (bool) $dashboard_notified ) );
			self::redirect_public( 'notification_error', $form_id, $return_url );
		}
		advit_audit( 'booking_request_submitted', 'bookings', $request_id, array( 'booking_date' => $date ) );
		self::redirect_public( 'sent', $form_id, $return_url );
	}

	public static function handle_save_settings(): void {
		if ( ! self::can_manage() ) {
			wp_die( esc_html__( 'Forbidden', 'advit-ems' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'advit_save_booking_settings' );
		$weekdays_raw = isset( $_POST['weekdays'] ) && is_array( $_POST['weekdays'] ) ? wp_unslash( $_POST['weekdays'] ) : array();
		$weekdays = array_values( array_unique( array_filter( array_map( static function ( $day ): int { return is_scalar( $day ) ? absint( $day ) : -1; }, $weekdays_raw ), static function ( int $day ): bool { return $day >= 0 && $day <= 6; } ) ) );
		$start = self::post_string( 'start_time' );
		$end = self::post_string( 'end_time' );
		$slot_raw = self::post_string( 'slot_minutes' );
		$horizon_raw = self::post_string( 'horizon_days' );
		$slot = ctype_digit( $slot_raw ) ? (int) $slot_raw : 0;
		$horizon = ctype_digit( $horizon_raw ) ? (int) $horizon_raw : 0;
		if ( empty( $weekdays ) || ! self::valid_time( $start ) || ! self::valid_time( $end ) || self::minutes( $start ) >= self::minutes( $end ) || $slot < 15 || $slot > 120 || 0 !== $slot % 15 || $slot > self::minutes( $end ) - self::minutes( $start ) || $horizon < 1 || $horizon > 90 ) {
			wp_die( esc_html__( 'Choose at least one weekday and a valid time, slot length, and booking horizon.', 'advit-ems' ), '', array( 'response' => 400 ) );
		}
		update_option(
			self::SETTINGS_OPTION,
			array(
				'enabled' => isset( $_POST['enabled'] ),
				'weekdays' => $weekdays,
				'start_time' => $start,
				'end_time' => $end,
				'slot_minutes' => $slot,
				'horizon_days' => $horizon,
			),
			false
		);
		wp_safe_redirect( add_query_arg( 'booking_reviewed', 'saved', admin_url( 'admin.php?page=advit-booking-requests' ) ) );
		exit;
	}

	public static function handle_review(): void {
		if ( ! self::can_manage() ) {
			wp_die( esc_html__( 'Forbidden', 'advit-ems' ), '', array( 'response' => 403 ) );
		}
		$booking_id = absint( $_POST['booking_id'] ?? 0 );
		check_admin_referer( 'advit_review_booking_' . $booking_id );
		$decision = sanitize_key( self::post_string( 'decision' ) );
		if ( ! in_array( $decision, array( 'confirm', 'reject' ), true ) ) {
			wp_die( esc_html__( 'Invalid booking review decision.', 'advit-ems' ), '', array( 'response' => 400 ) );
		}
		global $wpdb;
		$table = $wpdb->prefix . 'advit_frontdesk_visits';
		$request = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d AND booking_source = 'public' AND status = 'pending' LIMIT 1", $booking_id ) );
		if ( ! $request ) {
			wp_die( esc_html__( 'This booking request is no longer pending review.', 'advit-ems' ), '', array( 'response' => 409 ) );
		}
		$new_status = 'confirm' === $decision ? 'scheduled' : 'cancelled';
		if ( 'confirm' === $decision ) {
			$conflict = (int) $wpdb->get_var(
				$wpdb->prepare(
					"SELECT COUNT(*) FROM {$table} WHERE id <> %d AND visit_date = %s AND visit_time = %s AND status IN ('scheduled','arrived')",
					$booking_id,
					$request->visit_date,
					$request->visit_time
				)
			);
			if ( $conflict > 0 ) {
				wp_die( esc_html__( 'Another appointment already occupies this slot. Decline this request and contact the applicant to choose another time.', 'advit-ems' ), '', array( 'response' => 409 ) );
			}
		}
		$updated = $wpdb->update(
			$table,
			array( 'status' => $new_status ),
			array( 'id' => $booking_id, 'status' => 'pending', 'booking_source' => 'public' ),
			array( '%s' ),
			array( '%d', '%s', '%s' )
		);
		if ( 1 !== $updated ) {
			wp_die( esc_html__( 'The booking status could not be updated. Refresh and retry.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		advit_audit( 'booking_request_' . $new_status, 'bookings', $booking_id, array( 'visit_date' => $request->visit_date ) );
		if ( is_email( (string) $request->email ) ) {
			$message = 'scheduled' === $new_status
				? sprintf( __( 'ADVIT confirmed your request for %1$s at %2$s.', 'advit-ems' ), $request->visit_date, substr( (string) $request->visit_time, 0, 5 ) )
				: __( 'ADVIT could not confirm the requested slot. Please contact us to choose another time.', 'advit-ems' );
			if ( ! wp_mail( (string) $request->email, __( 'ADVIT booking request update', 'advit-ems' ), $message ) ) {
				error_log( 'ADVIT booking status email could not be sent for request ID ' . $booking_id );
			}
		}
		wp_safe_redirect( add_query_arg( 'booking_reviewed', 'confirm' === $decision ? 'confirmed' : 'rejected', admin_url( 'admin.php?page=advit-booking-requests' ) ) );
		exit;
	}

	private static function get_settings(): array {
		$source = get_option( self::SETTINGS_OPTION, array() );
		$source = is_array( $source ) ? $source : array();
		$weekdays = isset( $source['weekdays'] ) && is_array( $source['weekdays'] ) ? array_values( array_unique( array_filter( array_map( 'absint', $source['weekdays'] ), static function ( int $day ): bool { return $day >= 0 && $day <= 6; } ) ) ) : array( 1, 2, 3, 4, 5 );
		$start = isset( $source['start_time'] ) && self::valid_time( (string) $source['start_time'] ) ? (string) $source['start_time'] : '09:00';
		$end = isset( $source['end_time'] ) && self::valid_time( (string) $source['end_time'] ) ? (string) $source['end_time'] : '17:00';
		$slot = isset( $source['slot_minutes'] ) ? absint( $source['slot_minutes'] ) : 30;
		$horizon = isset( $source['horizon_days'] ) ? absint( $source['horizon_days'] ) : 30;
		return array(
			'enabled' => array_key_exists( 'enabled', $source ) ? ! empty( $source['enabled'] ) : true,
			'weekdays' => empty( $weekdays ) ? array( 1, 2, 3, 4, 5 ) : $weekdays,
			'start_time' => $start,
			'end_time' => self::minutes( $start ) < self::minutes( $end ) ? $end : '17:00',
			'slot_minutes' => $slot >= 15 && $slot <= 120 && 0 === $slot % 15 ? $slot : 30,
			'horizon_days' => $horizon >= 1 && $horizon <= 90 ? $horizon : 30,
		);
	}

	private static function get_slots( array $settings ): array {
		$slots = array();
		$start = self::minutes( $settings['start_time'] );
		$end = self::minutes( $settings['end_time'] );
		for ( $minute = $start; $minute + $settings['slot_minutes'] <= $end; $minute += $settings['slot_minutes'] ) {
			$slots[] = sprintf( '%02d:%02d', intdiv( $minute, 60 ), $minute % 60 );
		}
		return $slots;
	}

	private static function is_valid_slot( string $date, string $time, array $settings ): bool {
		if ( ! in_array( $time, self::get_slots( $settings ), true ) ) {
			return false;
		}
		$timezone = wp_timezone();
		$selected = DateTimeImmutable::createFromFormat( '!Y-m-d', $date, $timezone );
		if ( ! $selected || ! in_array( (int) $selected->format( 'w' ), $settings['weekdays'], true ) ) {
			return false;
		}
		$today = new DateTimeImmutable( current_time( 'Y-m-d' ), $timezone );
		$last_day = $today->modify( '+' . (int) $settings['horizon_days'] . ' days' );
		return $selected >= $today && $selected <= $last_day;
	}

	private static function weekday_options(): array {
		return array(
			0 => __( 'Sunday', 'advit-ems' ),
			1 => __( 'Monday', 'advit-ems' ),
			2 => __( 'Tuesday', 'advit-ems' ),
			3 => __( 'Wednesday', 'advit-ems' ),
			4 => __( 'Thursday', 'advit-ems' ),
			5 => __( 'Friday', 'advit-ems' ),
			6 => __( 'Saturday', 'advit-ems' ),
		);
	}

	private static function weekday_labels( array $days ): string {
		$labels = self::weekday_options();
		return implode( ', ', array_map( static function ( int $day ) use ( $labels ): string { return $labels[ $day ]; }, $days ) );
	}

	private static function valid_time( string $time ): bool {
		return (bool) preg_match( '/^(?:[01]\d|2[0-3]):[0-5]\d$/', $time );
	}

	private static function minutes( string $time ): int {
		$parts = array_map( 'intval', explode( ':', $time ) );
		return ( $parts[0] * 60 ) + $parts[1];
	}

	private static function post_string( string $key ): string {
		$value = $_POST[ $key ] ?? '';
		return is_string( $value ) ? sanitize_text_field( wp_unslash( $value ) ) : '';
	}

	private static function can_manage(): bool {
		return current_user_can( 'manage_options' ) || advit_user_can( 'inquiries', 'edit' );
	}

	private static function redirect_public( string $status, string $form_id = '', string $return_url = '' ): void {
		$page = get_page_by_path( 'book-consultation' );
		$fallback = $page ? get_permalink( $page ) : home_url( '/' );
		$destination = '' !== $return_url ? wp_validate_redirect( $return_url, $fallback ) : $fallback;
		$args = array( 'advit_booking' => $status );
		if ( '' !== $form_id ) {
			$args['advit_booking_form'] = $form_id;
		}
		wp_safe_redirect( add_query_arg( $args, $destination ) );
		exit;
	}
}
