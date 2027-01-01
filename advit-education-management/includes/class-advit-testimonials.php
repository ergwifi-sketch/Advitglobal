<?php
/**
 * Student testimonial submissions and public-consent helpers.
 *
 * @package Advit_EMS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Advit_Testimonials {

	public static function init(): void {
		add_action( 'admin_post_advit_submit_testimonial', array( __CLASS__, 'handle_submission' ) );
	}

	public static function render_student_form(): void {
		$user = wp_get_current_user();
		$pending = get_posts(
			array(
				'post_type' => 'advit_testimonial',
				'post_status' => array( 'pending', 'publish' ),
				'author' => $user->ID,
				'posts_per_page' => 1,
				'no_found_rows' => true,
			)
		);
		$status = isset( $_GET['advit_testimonial'] ) && is_string( $_GET['advit_testimonial'] )
			? sanitize_key( wp_unslash( $_GET['advit_testimonial'] ) )
			: '';
		?>
		<div class="advit-portal-card advit-testimonial-submit" data-advit-collapsible>
			<header class="advit-testimonial-submit__header">
				<span class="advit-testimonial-submit__icon" aria-hidden="true">
					<svg viewBox="0 0 24 24"><path d="m12 2.8 2.8 5.7 6.3.9-4.6 4.5 1.1 6.3-5.6-3-5.6 3 1.1-6.3-4.6-4.5 6.3-.9L12 2.8Z"/></svg>
				</span>
				<div>
					<h2><?php esc_html_e( 'Share your ADVit Experience', 'advit-ems' ); ?></h2>
					<p><?php esc_html_e( 'Submissions are reviewed by ADVIT staff and are never published without your permission. A photo is optional.', 'advit-ems' ); ?></p>
				</div>
			</header>
			<?php if ( 'submitted' === $status ) : ?>
				<div class="advit-testimonial-submit__success" role="status">
					<strong><?php esc_html_e( 'Submitted successfully', 'advit-ems' ); ?></strong>
					<span><?php esc_html_e( 'Thank you. Your testimonial is waiting for staff review.', 'advit-ems' ); ?></span>
				</div>
			<?php elseif ( 'error' === $status ) : ?>
				<p class="advit-testimonial-submit__error" role="alert"><?php esc_html_e( 'The testimonial could not be submitted. Check the consent and image file, then try again.', 'advit-ems' ); ?></p>
			<?php endif; ?>
			<?php if ( $pending ) : ?>
				<p><?php esc_html_e( 'You already have a testimonial awaiting review or published. Contact ADVIT staff if you need to update it.', 'advit-ems' ); ?></p>
			<?php else : ?>
				<form class="advit-portal-form advit-testimonial-submit__form" method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<?php wp_nonce_field( 'advit_submit_testimonial' ); ?>
					<input type="hidden" name="action" value="advit_submit_testimonial">
					<div class="advit-testimonial-submit__left">
						<label><?php esc_html_e( 'Display name', 'advit-ems' ); ?><input name="display_name" maxlength="80" required placeholder="<?php esc_attr_e( 'For example, Rojina L.', 'advit-ems' ); ?>"></label>
						<label class="advit-testimonial-submit__photo">
							<span><?php esc_html_e( 'Optional photo', 'advit-ems' ); ?></span>
							<span class="advit-testimonial-submit__photo-help"><?php esc_html_e( 'JPG, PNG or WebP; maximum 5 MB', 'advit-ems' ); ?></span>
							<input type="file" name="testimonial_image" accept="image/jpeg,image/png,image/webp">
						</label>
					</div>
					<div class="advit-testimonial-submit__right">
						<label><?php esc_html_e( 'Your experience', 'advit-ems' ); ?><textarea name="testimonial" rows="7" maxlength="1800" required></textarea></label>
						<label class="advit-consent-label"><input type="checkbox" name="public_consent" value="1" required> <span><?php esc_html_e( 'I give ADVIT permission to publish my testimonial and the display name above after review. If I upload a photo, I also consent to that photo being shown with it.', 'advit-ems' ); ?></span></label>
					</div>
					<div class="advit-testimonial-submit__actions">
						<button class="advit-portal-button" type="submit">
							<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m3 11 18-8-8 18-2-8-8-2Z"/><path d="m11 13 10-10"/></svg>
							<span><?php esc_html_e( 'Submit for review', 'advit-ems' ); ?></span>
						</button>
					</div>
				</form>
			<?php endif; ?>
		</div>
		<?php
	}

	public static function handle_submission(): void {
		if ( ! is_user_logged_in() ) {
			wp_die( esc_html__( 'Sign in to submit a testimonial.', 'advit-ems' ), '', array( 'response' => 401 ) );
		}
		check_admin_referer( 'advit_submit_testimonial' );
		$user = wp_get_current_user();
		if ( ! in_array( 'advit_student', (array) $user->roles, true ) || '1' !== (string) get_user_meta( $user->ID, 'advit_email_verified', true ) ) {
			wp_die( esc_html__( 'Only verified students may submit testimonials.', 'advit-ems' ), '', array( 'response' => 403 ) );
		}
		if ( '1' !== (string) ( $_POST['public_consent'] ?? '' ) ) {
			self::redirect_submission_status( 'error' );
		}
		$existing = get_posts(
			array(
				'post_type' => 'advit_testimonial',
				'post_status' => array( 'pending', 'publish' ),
				'author' => $user->ID,
				'posts_per_page' => 1,
				'no_found_rows' => true,
			)
		);
		if ( $existing ) {
			self::redirect_submission_status( 'error' );
		}
		$title = sanitize_text_field( wp_unslash( $_POST['display_name'] ?? '' ) );
		$body = sanitize_textarea_field( wp_unslash( $_POST['testimonial'] ?? '' ) );
		if ( '' === $title || '' === $body || strlen( $body ) > 1800 ) {
			self::redirect_submission_status( 'error' );
		}

		$post_id = wp_insert_post(
			array(
				'post_type' => 'advit_testimonial',
				'post_status' => 'pending',
				'post_title' => $title,
				'post_content' => $body,
				'post_excerpt' => wp_trim_words( $body, 28 ),
				'post_author' => $user->ID,
			),
			true
		);
		if ( is_wp_error( $post_id ) ) {
			error_log( 'ADVIT student testimonial could not be created: ' . $post_id->get_error_message() );
			self::redirect_submission_status( 'error' );
		}
		update_post_meta( (int) $post_id, '_advit_testimonial_public_consent', '1' );
		update_post_meta( (int) $post_id, '_advit_testimonial_course', sanitize_text_field( (string) get_user_meta( $user->ID, 'advit_course_interest', true ) ) );
		update_post_meta( (int) $post_id, '_advit_testimonial_rating', max( 1, min( 5, absint( $_POST['rating'] ?? 5 ) ) ) );

		if ( ! empty( $_FILES['testimonial_image']['name'] ) ) {
			$file = $_FILES['testimonial_image'];
			$file_type = ! empty( $file['tmp_name'] ) ? wp_check_filetype_and_ext( $file['tmp_name'], $file['name'] ) : array();
			if ( UPLOAD_ERR_OK !== (int) ( $file['error'] ?? UPLOAD_ERR_NO_FILE ) || (int) $file['size'] > 5 * MB_IN_BYTES || ! in_array( (string) ( $file_type['type'] ?? '' ), array( 'image/jpeg', 'image/png', 'image/webp' ), true ) ) {
				wp_delete_post( (int) $post_id, true );
				self::redirect_submission_status( 'error' );
			}
			require_once ABSPATH . 'wp-admin/includes/file.php';
			require_once ABSPATH . 'wp-admin/includes/media.php';
			require_once ABSPATH . 'wp-admin/includes/image.php';
			$attachment_id = media_handle_upload( 'testimonial_image', (int) $post_id, array(), array( 'test_form' => false ) );
			if ( is_wp_error( $attachment_id ) ) {
				wp_delete_post( (int) $post_id, true );
				error_log( 'ADVIT testimonial image upload failed: ' . $attachment_id->get_error_message() );
				self::redirect_submission_status( 'error' );
			}
			set_post_thumbnail( (int) $post_id, (int) $attachment_id );
		}

		advit_audit( 'testimonial_submitted', 'testimonials', (int) $post_id, array( 'student_id' => $user->ID ) );
		self::redirect_submission_status( 'submitted' );
	}

	private static function redirect_submission_status( string $status ): void {
		$referer = wp_get_referer();
		wp_safe_redirect( add_query_arg( 'advit_testimonial', $status, $referer ?: home_url( '/student-dashboard/' ) ) );
		exit;
	}
}
