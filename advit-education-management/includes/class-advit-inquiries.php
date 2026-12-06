<?php
/**
 * Public Inquiry, Online Admission, and Portal Access Request persistence.
 *
 * @package Advit_EMS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles saving and listing public inquiries in wp_advit_inquiries.
 */
class Advit_Inquiries {

	/**
	 * Hook into admin actions.
	 *
	 * @return void
	 */
	public static function init(): void {
		add_action( 'admin_post_advit_update_inquiry_status', array( __CLASS__, 'handle_status_update' ) );
	}

	/**
	 * Save a validated inquiry record into wp_advit_inquiries.
	 *
	 * @param array<string, mixed> $data Raw inquiry fields.
	 * @return int|WP_Error Inserted ID or error.
	 */
	public static function create( array $data ): int|WP_Error {
		global $wpdb;

		$allowed_types = array( 'inquiry', 'admission', 'portal_access', 'mock_test' );
		$type          = isset( $data['inquiry_type'] ) ? sanitize_key( (string) $data['inquiry_type'] ) : 'inquiry';
		if ( ! in_array( $type, $allowed_types, true ) ) {
			$type = 'inquiry';
		}

		$full_name = isset( $data['full_name'] ) ? mb_substr( sanitize_text_field( (string) $data['full_name'] ), 0, 150 ) : '';
		$email     = isset( $data['email'] ) ? sanitize_email( (string) $data['email'] ) : '';
		$phone     = isset( $data['phone'] ) ? preg_replace( '/[^0-9+\-\s()]/', '', (string) $data['phone'] ) : '';
		$phone     = mb_substr( trim( (string) $phone ), 0, 35 );
		$course    = isset( $data['course_interest'] ) ? mb_substr( sanitize_text_field( (string) $data['course_interest'] ), 0, 80 ) : '';
		$country   = isset( $data['target_country'] ) ? mb_substr( sanitize_text_field( (string) $data['target_country'] ), 0, 80 ) : '';
		$mode      = isset( $data['preferred_mode'] ) ? mb_substr( sanitize_text_field( (string) $data['preferred_mode'] ), 0, 40 ) : '';
		$message   = isset( $data['message'] ) ? mb_substr( sanitize_textarea_field( (string) $data['message'] ), 0, 2000 ) : '';
		$source    = isset( $data['source_page'] ) ? mb_substr( sanitize_text_field( (string) $data['source_page'] ), 0, 120 ) : '';

		if ( '' === $full_name || ( '' === $phone && '' === $email ) ) {
			return new WP_Error( 'advit_invalid_inquiry', __( 'Please provide your full name and at least a phone number or email address.', 'advit-ems' ) );
		}

		if ( '' !== $email && ! is_email( $email ) ) {
			return new WP_Error( 'advit_invalid_email', __( 'Please enter a valid email address.', 'advit-ems' ) );
		}

		$ip_raw  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$ip_hash = '' !== $ip_raw ? hash( 'sha256', $ip_raw . wp_salt( 'auth' ) ) : '';

		$rate_key = 'advit_inq_rl_' . substr( $ip_hash, 0, 16 );
		$count    = (int) get_transient( $rate_key );
		if ( $count >= 8 ) {
			return new WP_Error( 'advit_rate_limited', __( 'Too many submissions in a short period. Please try again in a few minutes.', 'advit-ems' ) );
		}
		set_transient( $rate_key, $count + 1, 10 * MINUTE_IN_SECONDS );

		$tz  = new DateTimeZone( 'Asia/Kathmandu' );
		$now = ( new DateTimeImmutable( 'now', $tz ) )->format( 'Y-m-d H:i:s' );

		$table    = $wpdb->prefix . 'advit_inquiries';
		$inserted = $wpdb->insert(
			$table,
			array(
				'inquiry_type'    => $type,
				'full_name'       => $full_name,
				'email'           => $email,
				'phone'           => $phone,
				'course_interest' => $course,
				'target_country'  => $country,
				'preferred_mode'  => $mode,
				'message'         => $message,
				'source_page'     => $source,
				'status'          => 'new',
				'ip_hash'         => $ip_hash,
				'created_at'      => $now,
				'updated_at'      => $now,
			),
			array( '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s' )
		);

		if ( false === $inserted ) {
			return new WP_Error( 'advit_db_error', __( 'Unable to save your request right now. Please contact us directly.', 'advit-ems' ) );
		}

		$id = (int) $wpdb->insert_id;
		advit_audit(
			'inquiry_created',
			'inquiries',
			$id,
			array(
				'inquiry_type' => $type,
				'course'       => $course,
			)
		);

		if ( class_exists( 'Advit_Reception_Inquiries' ) ) {
			Advit_Reception_Inquiries::import_website_request(
				array(
					'inquiry_type' => $type,
					'full_name' => $full_name,
					'email' => $email,
					'phone' => $phone,
					'course_interest' => $course,
					'target_country' => $country,
					'preferred_mode' => $mode,
					'message' => $message,
					'source_page' => $source,
				)
			);
		}

		return $id;
	}

	/**
	 * Fetch recent inquiries for the admin dashboard.
	 *
	 * @param int    $limit  Rows to fetch.
	 * @param string $status Optional status filter.
	 * @return array<int, array<string, mixed>>
	 */
	public static function list_recent( int $limit = 50, string $status = '' ): array {
		global $wpdb;
		$table = $wpdb->prefix . 'advit_inquiries';
		$limit = max( 1, min( 200, $limit ) );

		if ( '' !== $status ) {
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name is internal.
			$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM `{$table}` WHERE status = %s ORDER BY id DESC LIMIT %d", sanitize_key( $status ), $limit ), ARRAY_A );
		} else {
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name is internal.
			$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM `{$table}` ORDER BY id DESC LIMIT %d", $limit ), ARRAY_A );
		}

		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * Update inquiry status from EMS admin with capability and nonce checks.
	 *
	 * @return void
	 */
	public static function handle_status_update(): void {
		Advit_Roles::require_capability( 'inquiries', 'edit' );
		check_admin_referer( 'advit_update_inquiry_status' );

		global $wpdb;
		$id         = isset( $_POST['inquiry_id'] ) ? absint( $_POST['inquiry_id'] ) : 0;
		$new_status = isset( $_POST['status'] ) ? sanitize_key( wp_unslash( $_POST['status'] ) ) : 'new';
		$allowed    = array( 'new', 'contacted', 'enrolled', 'approved', 'rejected', 'closed' );
		if ( ! in_array( $new_status, $allowed, true ) ) {
			$new_status = 'new';
		}

		if ( $id > 0 ) {
			$table = $wpdb->prefix . 'advit_inquiries';
			$tz    = new DateTimeZone( 'Asia/Kathmandu' );
			$now   = ( new DateTimeImmutable( 'now', $tz ) )->format( 'Y-m-d H:i:s' );
			$wpdb->update(
				$table,
				array(
					'status'     => $new_status,
					'updated_at' => $now,
				),
				array( 'id' => $id ),
				array( '%s', '%s' ),
				array( '%d' )
			);
			advit_audit( 'inquiry_status_updated', 'inquiries', $id, array( 'status' => $new_status ) );
		}

		wp_safe_redirect( add_query_arg( array( 'page' => 'advit-ems-inquiries', 'updated' => '1' ), admin_url( 'admin.php' ) ) );
		exit;
	}
}
