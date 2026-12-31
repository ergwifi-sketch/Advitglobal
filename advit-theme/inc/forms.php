<?php
/**
 * Public Inquiry, Online Admission, Portal Access, and Student Registration handlers.
 *
 * @package Advit_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handle public inquiry / admission / portal access request submissions.
 *
 * @return void
 */
function advit_theme_handle_public_form(): void {
	if ( ! isset( $_POST['advit_form_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['advit_form_nonce'] ) ), 'advit_public_form' ) ) {
		wp_die( esc_html__( 'Security verification failed. Please reload the page and try again.', 'advit-theme' ), '', array( 'response' => 403 ) );
	}

	// Honeypot field check.
	if ( ! empty( $_POST['advit_hp_website'] ) ) {
		wp_safe_redirect( home_url( '/' ) );
		exit;
	}

	$redirect_to = isset( $_POST['redirect_to'] ) ? wp_validate_redirect( esc_url_raw( wp_unslash( $_POST['redirect_to'] ) ), home_url( '/' ) ) : home_url( '/' );

	$payload = array(
		'inquiry_type'    => isset( $_POST['inquiry_type'] ) ? sanitize_key( wp_unslash( $_POST['inquiry_type'] ) ) : 'inquiry',
		'full_name'       => isset( $_POST['full_name'] ) ? sanitize_text_field( wp_unslash( $_POST['full_name'] ) ) : '',
		'email'           => isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '',
		'phone'           => isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '',
		'course_interest' => isset( $_POST['course_interest'] ) ? sanitize_text_field( wp_unslash( $_POST['course_interest'] ) ) : '',
		'target_country'  => isset( $_POST['target_country'] ) ? sanitize_text_field( wp_unslash( $_POST['target_country'] ) ) : '',
		'preferred_mode'  => isset( $_POST['preferred_mode'] ) ? sanitize_text_field( wp_unslash( $_POST['preferred_mode'] ) ) : '',
		'message'         => isset( $_POST['message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['message'] ) ) : '',
		'source_page'     => isset( $_POST['source_page'] ) ? sanitize_text_field( wp_unslash( $_POST['source_page'] ) ) : '',
	);

	$notification_failed = false;
	if ( class_exists( 'Advit_Inquiries' ) ) {
		$result = Advit_Inquiries::create( $payload );
		if ( is_wp_error( $result ) ) {
			wp_safe_redirect( add_query_arg( array( 'advit_status' => 'error', 'advit_msg' => rawurlencode( $result->get_error_message() ) ), $redirect_to ) );
			exit;
		}
		if ( 'portal_access' === $payload['inquiry_type'] ) {
			$notification_failed = ! advit_theme_notify_portal_access_request( $payload, (int) $result );
		}
	}

	$redirect_args = array( 'advit_status' => 'success' );
	if ( $notification_failed ) {
		$redirect_args['advit_notice'] = 'notification_failed';
	}
	wp_safe_redirect( add_query_arg( $redirect_args, $redirect_to ) );
	exit;
}
add_action( 'admin_post_nopriv_advit_submit_public_form', 'advit_theme_handle_public_form' );
add_action( 'admin_post_advit_submit_public_form', 'advit_theme_handle_public_form' );

/**
 * Notify ADVIT staff when an existing student requests portal access.
 *
 * @param array<string, mixed> $payload Inquiry details.
 * @param int                  $inquiry_id Saved inquiry ID.
 * @return bool Whether the notification was sent.
 */
function advit_theme_notify_portal_access_request( array $payload, int $inquiry_id ): bool {
	$recipient = class_exists( 'Advit_Account_Management' )
		? sanitize_email( Advit_Account_Management::admin_notification_email() )
		: sanitize_email( (string) get_option( 'admin_email' ) );
	if ( ! is_email( $recipient ) ) {
		error_log( 'ADVIT portal access notification skipped: staff notification email is invalid.' );
		return false;
	}

	$name = sanitize_text_field( (string) ( $payload['full_name'] ?? '' ) );
	$email = sanitize_email( (string) ( $payload['email'] ?? '' ) );
	$phone = sanitize_text_field( (string) ( $payload['phone'] ?? '' ) );
	$digits = preg_replace( '/\D+/', '', $phone );
	$whatsapp_url = '' !== (string) $digits ? 'https://wa.me/' . $digits : '';
	$message = sprintf(
		__( "An existing student requested access to the ADVIT Student Portal.\n\nRequest ID: #%1\$d\nName: %2\$s\nPhone: %3\$s\nEmail: %4\$s\nCourse: %5\$s\n\nCall or WhatsApp the student using the phone number above. Review this request in the ADVIT EMS Inquiries dashboard:\n%6\$s\n", 'advit-theme' ),
		$inquiry_id,
		$name,
		$phone,
		$email,
		sanitize_text_field( (string) ( $payload['course_interest'] ?? '' ) ),
		admin_url( 'admin.php?page=advit-ems-inquiries' )
	);
	if ( '' !== $whatsapp_url ) {
		$message .= sprintf( __( "\nWhatsApp: %s\n", 'advit-theme' ), $whatsapp_url );
	}
	if ( ! wp_mail( $recipient, __( 'New ADVIT Student Portal Access Request', 'advit-theme' ), $message ) ) {
		error_log( 'ADVIT portal access notification could not be sent for inquiry #' . $inquiry_id );
		return false;
	}
	return true;
}

function advit_theme_exam_catalog(): array {
	return array(
		'ielts_academic' => array( 'label' => 'IELTS Academic', 'course' => 'IELTS Academic' ),
		'ielts_general' => array( 'label' => 'IELTS General Training', 'course' => 'IELTS General' ),
		'pte_academic' => array( 'label' => 'PTE Academic', 'course' => 'PTE Academic' ),
		'pte_core' => array( 'label' => 'PTE Core', 'course' => 'PTE Core' ),
		'toefl_ibt' => array( 'label' => 'TOEFL iBT', 'course' => 'TOEFL iBT' ),
		'duolingo_english_test' => array( 'label' => 'Duolingo English Test', 'course' => 'Duolingo English Test' ),
		'english_foundation' => array( 'label' => 'English Foundation', 'course' => 'English Foundation' ),
		'other' => array( 'label' => 'Other', 'course' => 'Other' ),
	);
}

/**
 * Handle self-service Student Account Registration from Student Login page.
 *
 * Creates an inactive/pending WordPress user with the `advit_student` role
 * and logs a `portal_access` record for verification.
 *
 * @return void
 */
function advit_theme_handle_student_register(): void {
	if ( ! isset( $_POST['advit_register_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['advit_register_nonce'] ) ), 'advit_student_register' ) ) {
		wp_die( esc_html__( 'Security verification failed.', 'advit-theme' ), '', array( 'response' => 403 ) );
	}

	if ( ! empty( $_POST['advit_hp_website'] ) ) {
		wp_safe_redirect( home_url( '/' ) );
		exit;
	}

	$redirect_to = isset( $_POST['redirect_to'] ) ? wp_validate_redirect( esc_url_raw( wp_unslash( $_POST['redirect_to'] ) ), home_url( '/student-login/' ) ) : home_url( '/student-login/' );
	$redirect_after_register = isset( $_POST['redirect_after_register'] ) ? wp_validate_redirect( esc_url_raw( wp_unslash( $_POST['redirect_after_register'] ) ), '' ) : '';
	$full_name   = isset( $_POST['full_name'] ) ? sanitize_text_field( wp_unslash( $_POST['full_name'] ) ) : '';
	$email       = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
	$phone       = isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '';
	$exam_type   = isset( $_POST['exam_type'] ) ? sanitize_key( wp_unslash( $_POST['exam_type'] ) ) : '';
	$exam_catalog = advit_theme_exam_catalog();
	$course      = isset( $exam_catalog[ $exam_type ] ) ? $exam_catalog[ $exam_type ]['course'] : '';
	$target_score = isset( $_POST['target_score'] ) ? sanitize_text_field( wp_unslash( $_POST['target_score'] ) ) : '';
	$target_country = isset( $_POST['target_country'] ) ? sanitize_text_field( wp_unslash( $_POST['target_country'] ) ) : '';
	$password    = isset( $_POST['password'] ) ? (string) wp_unslash( $_POST['password'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Password must not be altered by sanitize_text_field.

	if (
		'' === $full_name
		|| ! is_email( $email )
		|| ! preg_match( '/^[0-9+\s().-]{7,40}$/', $phone )
		|| '' === $course
		|| '' === $target_score
		|| strlen( $target_score ) > 40
		|| '' === $target_country
		|| strlen( $target_country ) > 100
		|| strlen( $password ) < 8
		|| ! preg_match( '/[A-Z]/', $password )
		|| ! preg_match( '/[a-z]/', $password )
		|| ! preg_match( '/[0-9]/', $password )
		|| ! preg_match( '/[^A-Za-z0-9]/', $password )
	) {
		wp_safe_redirect( add_query_arg( array( 'reg_status' => 'error', 'advit_msg' => rawurlencode( __( 'Enter your name, valid email, phone, course, and a password with at least 8 characters, including uppercase, lowercase, a number, and a symbol.', 'advit-theme' ) ) ), $redirect_to ) );
		exit;
	}

	if ( email_exists( $email ) ) {
		wp_safe_redirect( add_query_arg( 'reg_status', 'account_exists', $redirect_to ) );
		exit;
	}

	try {
		$verification_token = bin2hex( random_bytes( 32 ) );
	} catch ( Throwable $error ) {
		error_log( 'ADVIT student activation token generation failed: ' . $error->getMessage() );
		wp_safe_redirect( add_query_arg( array( 'reg_status' => 'error', 'advit_msg' => rawurlencode( __( 'We could not securely create your account. Please try again later.', 'advit-theme' ) ) ), $redirect_to ) );
		exit;
	}

	$username = sanitize_user( current( explode( '@', $email ) ) . '_' . wp_rand( 100, 999 ), true );
	$user_id  = wp_insert_user(
		array(
			'user_login'   => $username,
			'user_email'   => $email,
			'user_pass'    => $password,
			'display_name' => $full_name,
			'first_name'   => $full_name,
			'meta_input'   => array( 'advit_phone' => $phone ),
			'role'         => 'advit_student',
		)
	);

	if ( is_wp_error( $user_id ) ) {
		wp_safe_redirect( add_query_arg( array( 'reg_status' => 'error', 'advit_msg' => rawurlencode( $user_id->get_error_message() ) ), $redirect_to ) );
		exit;
	}

	if ( function_exists( 'advit_audit' ) ) {
		advit_audit( 'student_account_created', 'accounts', (int) $user_id, array( 'role' => 'advit_student', 'email' => $email ) );
	}

	update_user_meta( $user_id, 'advit_course_interest', $course );
	update_user_meta( $user_id, 'advit_exam_type', $exam_type );
	update_user_meta( $user_id, 'advit_target_score', $target_score );
	update_user_meta( $user_id, 'advit_target_country', $target_country );
	update_user_meta( $user_id, 'advit_email_verified', '0' );
	update_user_meta( $user_id, 'advit_portal_status', 'pending_email_verification' );
	if ( '' !== $redirect_after_register ) {
		update_user_meta( $user_id, 'advit_registration_redirect', $redirect_after_register );
	}
	update_user_meta( $user_id, 'advit_email_verification_hash', hash( 'sha256', $verification_token ) );
	update_user_meta( $user_id, 'advit_email_verification_expires', time() + DAY_IN_SECONDS );

	$verify_url = add_query_arg(
		array(
			'action' => 'advit_verify_student_email',
			'user_id' => $user_id,
			'token' => $verification_token,
		),
		admin_url( 'admin-post.php' )
	);
	$site_name = wp_specialchars_decode( get_option( 'blogname' ), ENT_QUOTES );
	$verification_subject = sprintf( __( 'Verify your %s student account', 'advit-theme' ), $site_name );
	$verification_message = sprintf(
			__( "Hello %1\$s,\n\nPlease verify your email address to continue your ADVIT student registration:\n%2\$s\n\nThis link expires in 24 hours. Clicking it will sign you in and return you to the page you were visiting. Your email must be verified before you can sign in; ADVIT staff approval is still required to unlock student records and learning features.\n", 'advit-theme' ),
			$full_name,
			$verify_url
	);

	if ( class_exists( 'Advit_Inquiries' ) ) {
		$inquiry = Advit_Inquiries::create(
			array(
				'inquiry_type'    => 'portal_access',
				'full_name'       => $full_name,
				'email'           => $email,
				'phone'           => $phone,
				'course_interest' => $course,
				'message'         => 'Student portal account registered; awaiting batch link.',
				'source_page'     => 'student-login',
			)
		);
		if ( is_wp_error( $inquiry ) ) {
			error_log( 'ADVIT student registration inquiry failed: ' . $inquiry->get_error_message() );
		}
	}

	register_shutdown_function(
		static function () use ( $email, $verification_subject, $verification_message, $full_name, $phone, $course, $target_score, $target_country ) {
			if ( function_exists( 'fastcgi_finish_request' ) ) {
				fastcgi_finish_request();
			}
			if ( ! wp_mail( $email, $verification_subject, $verification_message ) ) {
				error_log( 'ADVIT student verification email could not be sent to ' . sanitize_email( $email ) );
			}
			advit_theme_notify_student_registration( $full_name, $email, $phone, $course, 'Email verification pending.', $target_score, $target_country );
		}
	);
	$status = 'success';
	$message = '';
	wp_safe_redirect( add_query_arg( array( 'reg_status' => $status, 'advit_msg' => rawurlencode( $message ) ), $redirect_to ) );
	exit;
}
add_action( 'admin_post_nopriv_advit_student_register', 'advit_theme_handle_student_register' );
add_action( 'admin_post_advit_student_register', 'advit_theme_handle_student_register' );

function advit_theme_password_reset_redirect( string $redirect_to ): string {
	if ( 'lostpassword' !== sanitize_key( wp_unslash( $_REQUEST['action'] ?? '' ) ) ) {
		return $redirect_to;
	}
	return add_query_arg( 'reset_status', 'sent', home_url( '/student-login/' ) );
}
add_filter( 'lostpassword_redirect', 'advit_theme_password_reset_redirect' );

function advit_theme_open_student_dashboard( int $user_id, string $redirect_to = '' ): void {
	$user = get_user_by( 'id', $user_id );
	if ( ! $user || ! in_array( 'advit_student', (array) $user->roles, true ) ) {
		wp_die( esc_html__( 'The verified account is not a student portal account.', 'advit-theme' ), '', array( 'response' => 403 ) );
	}

	wp_set_current_user( $user_id );
	wp_set_auth_cookie( $user_id, true, is_ssl() );
	do_action( 'wp_login', $user->user_login, $user );
	$redirect_to = '' !== $redirect_to ? wp_validate_redirect( $redirect_to, '' ) : '';
	if ( '' !== $redirect_to ) {
		wp_safe_redirect( $redirect_to );
		exit;
	}
	$dashboard = get_page_by_path( 'student-dashboard' );
	wp_safe_redirect( $dashboard ? get_permalink( $dashboard ) : home_url( '/student-dashboard/' ) );
	exit;
}

function advit_theme_verify_student_email(): void {
	$user_id = isset( $_GET['user_id'] ) ? absint( $_GET['user_id'] ) : 0;
	$token = isset( $_GET['token'] ) && is_string( $_GET['token'] ) ? sanitize_text_field( wp_unslash( $_GET['token'] ) ) : '';
	$user = $user_id > 0 ? get_user_by( 'id', $user_id ) : false;
	$stored_hash = $user ? (string) get_user_meta( $user_id, 'advit_email_verification_hash', true ) : '';
	$expires = $user ? (int) get_user_meta( $user_id, 'advit_email_verification_expires', true ) : 0;

	if (
		! $user
		|| ! in_array( 'advit_student', (array) $user->roles, true )
		|| 64 !== strlen( $token )
		|| '' === $stored_hash
		|| $expires < time()
		|| ! hash_equals( $stored_hash, hash( 'sha256', $token ) )
	) {
		wp_safe_redirect( add_query_arg( 'reg_status', 'verification_error', home_url( '/student-login/' ) ) );
		exit;
	}

	update_user_meta( $user_id, 'advit_email_verified', '1' );
	update_user_meta( $user_id, 'advit_portal_status', 'pending_verification' );
	delete_user_meta( $user_id, 'advit_email_verification_hash' );
	delete_user_meta( $user_id, 'advit_email_verification_expires' );
	advit_theme_notify_student_registration(
		$user->display_name,
		$user->user_email,
		(string) get_user_meta( $user_id, 'advit_phone', true ),
		(string) get_user_meta( $user_id, 'advit_course_interest', true ),
		'Email verified; awaiting admin approval.'
	);
	$registration_redirect = (string) get_user_meta( $user_id, 'advit_registration_redirect', true );
	delete_user_meta( $user_id, 'advit_registration_redirect' );
	advit_theme_open_student_dashboard( (int) $user_id, $registration_redirect );
}
add_action( 'admin_post_nopriv_advit_verify_student_email', 'advit_theme_verify_student_email' );
add_action( 'admin_post_advit_verify_student_email', 'advit_theme_verify_student_email' );

function advit_theme_notify_student_registration( string $name, string $email, string $phone, string $course, string $status, string $target_score = '', string $target_country = '' ): void {
	$admin_email = class_exists( 'Advit_Account_Management' )
		? sanitize_email( Advit_Account_Management::admin_notification_email() )
		: sanitize_email( (string) get_option( 'admin_email' ) );
	if ( ! is_email( $admin_email ) ) {
		error_log( 'ADVIT student registration notification skipped: WordPress admin email is invalid.' );
		return;
	}
	$message = sprintf(
		__( "A student portal registration needs attention.\n\nName: %1\$s\nEmail: %2\$s\nPhone: %3\$s\nCourse: %4\$s\nTarget score: %6\$s\nDestination country: %7\$s\nStatus: %5\$s\n\nReview registrations in the ADVIT Student Approvals dashboard.\n", 'advit-theme' ),
		$name,
		$email,
		$phone,
		$course,
		$status,
		$target_score,
		$target_country
	);
	if ( ! wp_mail( $admin_email, __( 'New ADVIT student portal registration', 'advit-theme' ), $message ) ) {
		error_log( 'ADVIT student registration notification could not be sent for ' . sanitize_email( $email ) );
	}
}

function advit_theme_google_signing_keys( bool $refresh = false ): ?array {
	$cache_key = 'advit_google_signing_keys_v1';
	$cached_keys = get_transient( $cache_key );
	$has_cached_keys = is_array( $cached_keys ) && isset( $cached_keys['keys'] ) && is_array( $cached_keys['keys'] ) && ! empty( $cached_keys['keys'] );
	if ( ! $refresh && $has_cached_keys ) {
		return $cached_keys;
	}

	$refresh_lock = 'advit_google_signing_keys_refresh';
	if ( $refresh && get_transient( $refresh_lock ) ) {
		return $has_cached_keys ? $cached_keys : null;
	}
	if ( $refresh ) {
		set_transient( $refresh_lock, 1, 60 );
	}

	$response = wp_remote_get(
		'https://www.googleapis.com/oauth2/v3/certs',
		array(
			'timeout'             => 10,
			'redirection'         => 0,
			'limit_response_size' => 65536,
			'headers'             => array( 'Accept' => 'application/json' ),
		)
	);
	if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
		error_log( 'ADVIT Google signing-key request failed.' );
		return null;
	}

	$decoded = json_decode( (string) wp_remote_retrieve_body( $response ), true );
	if ( ! is_array( $decoded ) || ! isset( $decoded['keys'] ) || ! is_array( $decoded['keys'] ) || count( $decoded['keys'] ) > 20 ) {
		error_log( 'ADVIT Google returned an invalid signing-key set.' );
		return null;
	}

	$valid_keys = array();
	foreach ( $decoded['keys'] as $key ) {
		if (
			! is_array( $key )
			|| 'RSA' !== ( $key['kty'] ?? '' )
			|| ! isset( $key['kid'], $key['n'], $key['e'] )
			|| ! is_string( $key['kid'] )
			|| ! preg_match( '/\A[A-Za-z0-9._-]{1,200}\z/', $key['kid'] )
			|| ! is_string( $key['n'] )
			|| ! preg_match( '/\A[A-Za-z0-9_-]+\z/', $key['n'] )
			|| ! is_string( $key['e'] )
			|| ! preg_match( '/\A[A-Za-z0-9_-]+\z/', $key['e'] )
			|| ( isset( $key['use'] ) && 'sig' !== $key['use'] )
			|| ( isset( $key['alg'] ) && 'RS256' !== $key['alg'] )
			|| ( isset( $key['key_ops'] ) && ( ! is_array( $key['key_ops'] ) || ! in_array( 'verify', $key['key_ops'], true ) ) )
		) {
			continue;
		}
		$valid_keys[] = $key;
	}
	if ( empty( $valid_keys ) ) {
		error_log( 'ADVIT Google returned no usable RS256 signing keys.' );
		return null;
	}

	$key_data = array( 'keys' => $valid_keys );
	try {
		\Jose\Component\Core\JWKSet::createFromKeyData( $key_data );
	} catch ( \Throwable $error ) {
		error_log( 'ADVIT Google signing-key data could not be parsed: ' . get_class( $error ) );
		return null;
	}

	$cache_control = wp_remote_retrieve_header( $response, 'cache-control' );
	$cache_ttl = 300;
	if ( is_string( $cache_control ) && preg_match( '/(?:^|,)\s*max-age=(\d+)/i', $cache_control, $matches ) ) {
		$cache_ttl = max( 60, min( 86400, (int) $matches[1] ) );
	}
	set_transient( $cache_key, $key_data, $cache_ttl );

	return $key_data;
}

function advit_theme_verify_google_id_token( string $token, string $client_id ): ?array {
	if (
		'' === $client_id
		|| strlen( $token ) > 8192
		|| ! preg_match( '/\A[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+\z/', $token )
	) {
		return null;
	}

	$segments = explode( '.', $token );
	$header_json = base64_decode( strtr( $segments[0], '-_', '+/' ) . str_repeat( '=', ( 4 - strlen( $segments[0] ) % 4 ) % 4 ), true );
	$header = is_string( $header_json ) ? json_decode( $header_json, true ) : null;
	if ( ! is_array( $header ) || 'RS256' !== ( $header['alg'] ?? '' ) || ! is_string( $header['kid'] ?? null ) ) {
		return null;
	}
	$key_id = $header['kid'];
	if ( ! preg_match( '/\A[A-Za-z0-9._-]{1,200}\z/', $key_id ) ) {
		return null;
	}

	if (
		! class_exists( \Jose\Component\Core\JWKSet::class )
		|| ! class_exists( \Jose\Component\Core\AlgorithmManager::class )
		|| ! class_exists( \Jose\Component\Signature\JWSVerifier::class )
		|| ! class_exists( \Jose\Component\Signature\Algorithm\RS256::class )
		|| ! class_exists( \Jose\Component\Signature\Serializer\JWSSerializerManager::class )
		|| ! class_exists( \Jose\Component\Signature\Serializer\CompactSerializer::class )
	) {
		error_log( 'ADVIT Google sign-in requires the bundled JWT verification library.' );
		return null;
	}

	try {
		$key_data = advit_theme_google_signing_keys();
		if ( ! is_array( $key_data ) ) {
			return null;
		}
		$key_set = \Jose\Component\Core\JWKSet::createFromKeyData( $key_data );
		if ( ! $key_set->has( $key_id ) ) {
			$key_data = advit_theme_google_signing_keys( true );
			if ( ! is_array( $key_data ) ) {
				return null;
			}
			$key_set = \Jose\Component\Core\JWKSet::createFromKeyData( $key_data );
		}
		if ( ! $key_set->has( $key_id ) ) {
			return null;
		}

		$serializer = new \Jose\Component\Signature\Serializer\JWSSerializerManager(
			array( new \Jose\Component\Signature\Serializer\CompactSerializer() )
		);
		$jws = $serializer->unserialize( $token );
		if ( 1 !== $jws->countSignatures() ) {
			return null;
		}
		$protected_header = $jws->getSignature( 0 )->getProtectedHeader();
		if ( 'RS256' !== ( $protected_header['alg'] ?? '' ) || $key_id !== ( $protected_header['kid'] ?? '' ) ) {
			return null;
		}

		$verifier = new \Jose\Component\Signature\JWSVerifier(
			new \Jose\Component\Core\AlgorithmManager( array( new \Jose\Component\Signature\Algorithm\RS256() ) )
		);
		if ( ! $verifier->verify( $jws, $key_set->get( $key_id ), 0 )->isVerified() ) {
			return null;
		}

		$payload = $jws->getPayload();
		$claims = is_string( $payload ) ? json_decode( $payload, true ) : null;
	} catch ( \Throwable $error ) {
		error_log( 'ADVIT Google ID-token verification failed: ' . get_class( $error ) );
		return null;
	}

	if ( ! is_array( $claims ) ) {
		return null;
	}

	$now = time();
	$audience = $claims['aud'] ?? null;
	$audience_matches = is_string( $audience ) && hash_equals( $client_id, $audience );
	if ( is_array( $audience ) ) {
		foreach ( $audience as $audience_value ) {
			if ( is_string( $audience_value ) && hash_equals( $client_id, $audience_value ) ) {
				$audience_matches = true;
				break;
			}
		}
		if ( count( $audience ) > 1 && ! isset( $claims['azp'] ) ) {
			$audience_matches = false;
		}
	}
	if ( isset( $claims['azp'] ) && ( ! is_string( $claims['azp'] ) || ! hash_equals( $client_id, $claims['azp'] ) ) ) {
		$audience_matches = false;
	}

	$email_verified = in_array( $claims['email_verified'] ?? false, array( true, 'true', 1, '1' ), true );
	if (
		! $audience_matches
		|| ! in_array( (string) ( $claims['iss'] ?? '' ), array( 'accounts.google.com', 'https://accounts.google.com' ), true )
		|| ! $email_verified
		|| ! is_numeric( $claims['exp'] ?? null )
		|| (int) $claims['exp'] <= $now
		|| ( isset( $claims['iat'] ) && ( ! is_numeric( $claims['iat'] ) || (int) $claims['iat'] > $now + 300 ) )
		|| ( isset( $claims['nbf'] ) && ( ! is_numeric( $claims['nbf'] ) || (int) $claims['nbf'] > $now + 300 ) )
		|| ! is_string( $claims['sub'] ?? null )
		|| '' === $claims['sub']
		|| strlen( $claims['sub'] ) > 255
	) {
		return null;
	}

	return $claims;
}

function advit_theme_handle_google_student_login(): void {
	if (
		! isset( $_POST['advit_google_login_nonce'] )
		|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['advit_google_login_nonce'] ) ), 'advit_google_student_login' )
	) {
		wp_die( esc_html__( 'Security verification failed. Please reload the page and try again.', 'advit-theme' ), '', array( 'response' => 403 ) );
	}

	$login_url = home_url( '/student-login/' );
	$redirect_to = isset( $_POST['redirect_to'] ) && is_string( $_POST['redirect_to'] ) ? wp_validate_redirect( esc_url_raw( wp_unslash( $_POST['redirect_to'] ) ), '' ) : '';
	$credential = isset( $_POST['credential'] ) && is_string( $_POST['credential'] ) ? trim( wp_unslash( $_POST['credential'] ) ) : '';
	$brand = advit_theme_get_brand_data();
	$client_id = trim( (string) ( $brand['google_client_id'] ?? '' ) );
	if ( '' === $client_id || ! preg_match( '/\A[A-Za-z0-9._-]{100,8192}\z/', $credential ) ) {
		wp_safe_redirect( add_query_arg( array( 'reg_status' => 'error', 'advit_msg' => rawurlencode( __( 'Google sign-in could not be verified. Please try again or use email and password.', 'advit-theme' ) ) ), $login_url ) );
		exit;
	}

	$claims = advit_theme_verify_google_id_token( $credential, $client_id );
	$email = is_array( $claims ) ? sanitize_email( (string) ( $claims['email'] ?? '' ) ) : '';
	if (
		! is_array( $claims )
		|| ! is_email( $email )
	) {
		wp_safe_redirect( add_query_arg( array( 'reg_status' => 'error', 'advit_msg' => rawurlencode( __( 'Google did not confirm a valid, verified email for this site.', 'advit-theme' ) ) ), $login_url ) );
		exit;
	}

	$user = get_user_by( 'email', $email );
	if ( $user && ! in_array( 'advit_student', (array) $user->roles, true ) ) {
		wp_safe_redirect( add_query_arg( array( 'reg_status' => 'error', 'advit_msg' => rawurlencode( __( 'This email belongs to a non-student account. Use the correct ADVIT staff portal.', 'advit-theme' ) ) ), $login_url ) );
		exit;
	}

	if ( ! $user ) {
		$phone = isset( $_POST['phone'] ) && is_string( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '';
		$exam_type = isset( $_POST['exam_type'] ) && is_string( $_POST['exam_type'] ) ? sanitize_key( wp_unslash( $_POST['exam_type'] ) ) : '';
		$exam_catalog = advit_theme_exam_catalog();
		$course = isset( $exam_catalog[ $exam_type ] ) ? $exam_catalog[ $exam_type ]['course'] : '';
		$target_score = isset( $_POST['target_score'] ) && is_string( $_POST['target_score'] ) ? sanitize_text_field( wp_unslash( $_POST['target_score'] ) ) : '';
		$target_country = isset( $_POST['target_country'] ) && is_string( $_POST['target_country'] ) ? sanitize_text_field( wp_unslash( $_POST['target_country'] ) ) : '';
		if ( ! preg_match( '/^[0-9+\s().-]{7,40}$/', $phone ) || '' === $course || '' === $target_score || strlen( $target_score ) > 40 || '' === $target_country || strlen( $target_country ) > 100 ) {
			wp_safe_redirect( add_query_arg( array( 'reg_status' => 'error', 'advit_msg' => rawurlencode( __( 'Enter a valid phone number and select your course before continuing with Google.', 'advit-theme' ) ) ), $login_url ) );
			exit;
		}

		$name = sanitize_text_field( (string) ( $claims['name'] ?? current( explode( '@', $email ) ) ) );
		$username = sanitize_user( 'advit_' . wp_generate_password( 16, false, false ), true );
		$user_id = wp_insert_user(
			array(
				'user_login' => $username,
				'user_email' => $email,
				'user_pass' => wp_generate_password( 48, true, true ),
				'display_name' => $name,
				'first_name' => $name,
				'meta_input' => array( 'advit_phone' => $phone ),
				'role' => 'advit_student',
			)
		);
		if ( is_wp_error( $user_id ) ) {
			error_log( 'ADVIT Google student account creation failed: ' . $user_id->get_error_message() );
			wp_safe_redirect( add_query_arg( array( 'reg_status' => 'error', 'advit_msg' => rawurlencode( __( 'Your Google account could not be registered. Please use the regular registration form or contact ADVIT.', 'advit-theme' ) ) ), $login_url ) );
			exit;
		}
		update_user_meta( $user_id, 'advit_course_interest', $course );
		update_user_meta( $user_id, 'advit_exam_type', $exam_type );
		update_user_meta( $user_id, 'advit_target_score', $target_score );
		update_user_meta( $user_id, 'advit_target_country', $target_country );
		update_user_meta( $user_id, 'advit_email_verified', '1' );
		update_user_meta( $user_id, 'advit_portal_status', 'pending_verification' );
		if ( '' !== $redirect_to ) {
			update_user_meta( $user_id, 'advit_registration_redirect', $redirect_to );
		}
		if ( class_exists( 'Advit_Inquiries' ) ) {
			$inquiry = Advit_Inquiries::create(
				array(
					'inquiry_type' => 'portal_access',
					'full_name' => $name,
					'email' => $email,
					'phone' => $phone,
					'course_interest' => $course,
					'message' => 'Student portal registration via Google; awaiting administrator approval.',
					'source_page' => 'student-login',
				)
			);
			if ( is_wp_error( $inquiry ) ) {
				error_log( 'ADVIT Google student registration inquiry failed: ' . $inquiry->get_error_message() );
			}
		}
		advit_theme_notify_student_registration( $name, $email, $phone, $course, 'Google email verified; awaiting admin approval.', $target_score, $target_country );
		$registration_redirect = (string) get_user_meta( $user_id, 'advit_registration_redirect', true );
		delete_user_meta( $user_id, 'advit_registration_redirect' );
		advit_theme_open_student_dashboard( (int) $user_id, $registration_redirect );
	}

	$account_status = (string) get_user_meta( $user->ID, 'advit_account_status', true );
	$portal_status = (string) get_user_meta( $user->ID, 'advit_portal_status', true );
	if ( in_array( $account_status, array( 'suspended', 'closed' ), true ) || 'rejected' === $portal_status ) {
		wp_safe_redirect( add_query_arg( array( 'reg_status' => 'error', 'advit_msg' => rawurlencode( __( 'This student account does not currently have portal access. Please contact ADVIT Global Education.', 'advit-theme' ) ) ), $login_url ) );
		exit;
	}

	update_user_meta( $user->ID, 'advit_email_verified', '1' );
	if ( 'pending_email_verification' === get_user_meta( $user->ID, 'advit_portal_status', true ) ) {
		update_user_meta( $user->ID, 'advit_portal_status', 'pending_verification' );
	}

	advit_theme_open_student_dashboard( (int) $user->ID, $redirect_to );
}
add_action( 'admin_post_nopriv_advit_google_student_login', 'advit_theme_handle_google_student_login' );
add_action( 'admin_post_advit_google_student_login', 'advit_theme_handle_google_student_login' );
