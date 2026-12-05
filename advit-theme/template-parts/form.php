<?php
/**
 * Reusable Inquiry / Admission / Portal Access Form partial.
 *
 * @package Advit_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$advit_form_args   = isset( $args ) && is_array( $args ) ? $args : array();
$advit_form_type   = (string) ( $advit_form_args['type'] ?? 'inquiry' );
$advit_form_title  = (string) ( $advit_form_args['title'] ?? __( 'Send an Inquiry', 'advit-theme' ) );
$advit_source_page = (string) ( $advit_form_args['source'] ?? 'public' );
$advit_redirect    = (string) ( $advit_form_args['redirect'] ?? get_permalink() );
$advit_status      = isset( $_GET['advit_status'] ) ? sanitize_key( wp_unslash( $_GET['advit_status'] ) ) : '';
$advit_notice      = isset( $_GET['advit_notice'] ) ? sanitize_key( wp_unslash( $_GET['advit_notice'] ) ) : '';
$advit_msg         = isset( $_GET['advit_msg'] ) ? sanitize_text_field( wp_unslash( $_GET['advit_msg'] ) ) : '';
?>
<div class="advit-form-card">
	<h3><?php echo esc_html( $advit_form_title ); ?></h3>

	<?php if ( 'success' === $advit_status ) : ?>
		<div class="advit-alert advit-alert-success" role="status">
			<?php esc_html_e( 'Thank you! Your request has been recorded. Our academic team will contact you shortly.', 'advit-theme' ); ?>
		</div>
		<?php if ( 'notification_failed' === $advit_notice ) : ?>
			<div class="advit-alert advit-alert-error" role="alert"><?php esc_html_e( 'Your request is saved in our dashboard, but the staff email alert could not be sent. Please also contact ADVIT directly to confirm follow-up.', 'advit-theme' ); ?></div>
		<?php endif; ?>
	<?php elseif ( 'error' === $advit_status ) : ?>
		<div class="advit-alert advit-alert-error" role="alert">
			<?php echo esc_html( '' !== $advit_msg ? $advit_msg : __( 'Please check your details and try again.', 'advit-theme' ) ); ?>
		</div>
	<?php endif; ?>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<?php wp_nonce_field( 'advit_public_form', 'advit_form_nonce' ); ?>
		<input type="hidden" name="action" value="advit_submit_public_form" />
		<input type="hidden" name="inquiry_type" value="<?php echo esc_attr( $advit_form_type ); ?>" />
		<input type="hidden" name="source_page" value="<?php echo esc_attr( $advit_source_page ); ?>" />
		<input type="hidden" name="redirect_to" value="<?php echo esc_url( $advit_redirect ); ?>" />
		<div class="advit-sr-only" aria-hidden="true">
			<label><?php esc_html_e( 'Website', 'advit-theme' ); ?><input type="text" name="advit_hp_website" tabindex="-1" autocomplete="off" /></label>
		</div>

		<div class="advit-grid-2">
			<div class="advit-field">
				<label for="advit_full_name_<?php echo esc_attr( $advit_form_type ); ?>"><?php esc_html_e( 'Full Name *', 'advit-theme' ); ?></label>
				<input type="text" id="advit_full_name_<?php echo esc_attr( $advit_form_type ); ?>" name="full_name" required maxlength="150" />
			</div>
			<div class="advit-field">
				<label for="advit_phone_<?php echo esc_attr( $advit_form_type ); ?>"><?php esc_html_e( 'Phone / WhatsApp *', 'advit-theme' ); ?></label>
				<input type="tel" id="advit_phone_<?php echo esc_attr( $advit_form_type ); ?>" name="phone" required maxlength="35" placeholder="+977-98XXXXXXXX" />
			</div>
		</div>

		<div class="advit-grid-2">
			<div class="advit-field">
				<label for="advit_email_<?php echo esc_attr( $advit_form_type ); ?>"><?php esc_html_e( 'Email Address', 'advit-theme' ); ?></label>
				<input type="email" id="advit_email_<?php echo esc_attr( $advit_form_type ); ?>" name="email" maxlength="160" />
			</div>
			<div class="advit-field">
				<label for="advit_course_<?php echo esc_attr( $advit_form_type ); ?>"><?php esc_html_e( 'Course Interest', 'advit-theme' ); ?></label>
				<select id="advit_course_<?php echo esc_attr( $advit_form_type ); ?>" name="course_interest">
					<option value="IELTS Academic"><?php esc_html_e( 'IELTS Academic', 'advit-theme' ); ?></option>
					<option value="IELTS General"><?php esc_html_e( 'IELTS General', 'advit-theme' ); ?></option>
					<option value="PTE Academic"><?php esc_html_e( 'PTE Academic', 'advit-theme' ); ?></option>
					<option value="PTE Core"><?php esc_html_e( 'PTE Core', 'advit-theme' ); ?></option>
					<option value="Duolingo English Test"><?php esc_html_e( 'Duolingo English Test', 'advit-theme' ); ?></option>
					<option value="Education Consulting"><?php esc_html_e( 'Education Consulting', 'advit-theme' ); ?></option>
					<option value="Other Courses"><?php esc_html_e( 'Other Courses', 'advit-theme' ); ?></option>
				</select>
			</div>
		</div>

		<div class="advit-grid-2">
			<div class="advit-field">
				<label for="advit_country_<?php echo esc_attr( $advit_form_type ); ?>"><?php esc_html_e( 'Target Destination', 'advit-theme' ); ?></label>
				<select id="advit_country_<?php echo esc_attr( $advit_form_type ); ?>" name="target_country">
					<option value="Australia">Australia</option>
					<option value="Canada">Canada</option>
					<option value="United Kingdom">United Kingdom</option>
					<option value="United States">United States</option>
					<option value="New Zealand">New Zealand</option>
					<option value="Ireland">Ireland</option>
					<option value="Other"><?php esc_html_e( 'Other / Undecided', 'advit-theme' ); ?></option>
				</select>
			</div>
			<div class="advit-field">
				<label for="advit_mode_<?php echo esc_attr( $advit_form_type ); ?>"><?php esc_html_e( 'Preferred Class Mode', 'advit-theme' ); ?></label>
				<select id="advit_mode_<?php echo esc_attr( $advit_form_type ); ?>" name="preferred_mode">
					<option value="Classroom (Kathmandu)"><?php esc_html_e( 'Classroom (Kathmandu)', 'advit-theme' ); ?></option>
					<option value="Live Online"><?php esc_html_e( 'Live Online', 'advit-theme' ); ?></option>
					<option value="Hybrid"><?php esc_html_e( 'Hybrid', 'advit-theme' ); ?></option>
				</select>
			</div>
		</div>

		<div class="advit-field">
			<label for="advit_msg_<?php echo esc_attr( $advit_form_type ); ?>"><?php esc_html_e( 'Message / Preferred Batch Time', 'advit-theme' ); ?></label>
			<textarea id="advit_msg_<?php echo esc_attr( $advit_form_type ); ?>" name="message" rows="3" maxlength="1500"></textarea>
		</div>

		<button type="submit" class="advit-btn advit-btn-primary"><?php esc_html_e( 'Submit Request', 'advit-theme' ); ?></button>
	</form>
</div>
