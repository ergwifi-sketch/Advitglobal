<?php
/**
 * Role-specific frontend portal dashboards.
 *
 * @package Advit_EMS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Advit_Portals {

	private const PROFILE_ROLES = array(
		'administrator',
		'advit_super_admin',
		'advit_admin',
		'advit_finance_admin',
		'advit_staff_admin',
		'advit_teacher',
		'advit_receptionist',
	);

	public static function init(): void {
		add_shortcode( 'advit_portal_dashboard', array( __CLASS__, 'render_dashboard' ) );
		add_shortcode( 'advit_portal_login', array( __CLASS__, 'render_login' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
		add_filter( 'authenticate', array( __CLASS__, 'resolve_student_code_login' ), 15, 3 );
		add_filter( 'authenticate', array( __CLASS__, 'restrict_standard_login_to_role_portal' ), 30, 3 );
		add_filter( 'show_admin_bar', array( __CLASS__, 'hide_advit_admin_bar' ) );
		add_action( 'admin_init', array( __CLASS__, 'block_custom_roles_from_wp_admin' ), 1 );
		add_filter( 'login_redirect', array( __CLASS__, 'login_redirect' ), 10, 3 );
		add_action( 'wp_login', array( __CLASS__, 'log_successful_login' ), 10, 2 );
		add_action( 'admin_post_nopriv_advit_portal_login', array( __CLASS__, 'handle_login' ) );
		add_action( 'admin_post_advit_portal_login', array( __CLASS__, 'handle_login' ) );
		add_action( 'admin_post_advit_portal_add_payment', array( __CLASS__, 'handle_add_payment' ) );
		add_action( 'admin_post_advit_portal_add_expense', array( __CLASS__, 'handle_add_expense' ) );
		add_action( 'admin_post_advit_portal_delete_expense', array( __CLASS__, 'handle_delete_expense' ) );
		add_action( 'admin_post_advit_portal_add_visit', array( __CLASS__, 'handle_add_visit' ) );
		add_action( 'admin_post_advit_portal_save_batch', array( __CLASS__, 'handle_save_batch' ) );
		add_action( 'admin_post_advit_portal_add_course', array( __CLASS__, 'handle_add_course' ) );
		add_action( 'admin_post_advit_portal_manage_batch_roster', array( __CLASS__, 'handle_manage_batch_roster' ) );
		add_action( 'admin_post_advit_portal_upload_profile_photo', array( __CLASS__, 'handle_upload_profile_photo' ) );
		add_action( 'admin_post_advit_portal_save_profile', array( __CLASS__, 'handle_save_profile' ) );
		add_action( 'admin_post_advit_portal_change_password', array( __CLASS__, 'handle_change_password' ) );
		add_action( 'admin_post_advit_portal_mark_notifications_read', array( __CLASS__, 'handle_mark_notifications_read' ) );
		add_action( 'admin_post_advit_portal_clear_notifications', array( __CLASS__, 'handle_clear_notifications' ) );
	}

	public static function render_login( array $attributes ): string {
		$portal = sanitize_key( $attributes['portal'] ?? '' );
		$config = self::login_portal_config( $portal );
		if ( ! $config ) {
			return '';
		}

		if ( is_user_logged_in() ) {
			$user = wp_get_current_user();
			if ( self::user_can_access_portal( $user, $portal ) ) {
				$dashboard_url = self::dashboard_page_url( $user );
				$output = '<section class="advit-role-login"><p>' . esc_html__( 'You are already signed in.', 'advit-ems' ) . '</p>';
				if ( $dashboard_url ) {
					$output .= '<a class="advit-role-login-submit" href="' . esc_url( $dashboard_url ) . '">' . esc_html__( 'Open your dashboard', 'advit-ems' ) . '</a>';
				} else {
					$output .= '<p class="advit-role-login-error" role="alert">' . esc_html__( 'We could not prepare your dashboard page. Please contact the site administrator.', 'advit-ems' ) . '</p>';
				}
				return $output . '</section>';
			}
		}

		$error = isset( $_GET['advit_login_error'] ) ? sanitize_key( wp_unslash( $_GET['advit_login_error'] ) ) : '';
		$portal_directory = get_page_by_path( 'portals' );
		$portal_url       = $portal_directory ? get_permalink( $portal_directory ) : home_url( '/portals/' );
		ob_start();
		?>
		<section class="advit-role-login">
			<div class="advit-role-login-icon" aria-hidden="true"><?php echo $config['icon']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static inline SVG. ?></div>
			<span class="advit-portal-eyebrow"><?php echo esc_html( $config['eyebrow'] ); ?></span>
			<h2><?php echo esc_html( $config['title'] ); ?></h2>
			<p><?php echo esc_html( $config['description'] ); ?></p>
			<?php if ( 'failed' === $error ) : ?>
				<div class="advit-role-login-error" role="alert"><?php esc_html_e( 'The username or password was not accepted. Please try again.', 'advit-ems' ); ?></div>
				<?php if ( 'student' === $portal ) : ?>
					<p class="advit-login-access-help"><?php esc_html_e( 'New student? You can create a student account below.', 'advit-ems' ); ?> <a href="<?php echo esc_url( add_query_arg( 'auth', 'register', home_url( '/student-login/' ) ) ); ?>"><?php esc_html_e( 'Create student account', 'advit-ems' ); ?></a></p>
				<?php else : ?>
					<p class="advit-login-access-help"><?php esc_html_e( 'Need an admin or staff account? These accounts are created by an authorized ADVIT administrator.', 'advit-ems' ); ?> <a href="mailto:<?php echo esc_attr( class_exists( 'Advit_Account_Management' ) ? Advit_Account_Management::admin_notification_email() : 'advitglobaleducation@gmail.com' ); ?>"><?php esc_html_e( 'Request access', 'advit-ems' ); ?></a></p>
				<?php endif; ?>
			<?php elseif ( 'closed' === $error ) : ?>
				<div class="advit-role-login-error" role="alert"><?php esc_html_e( 'This student account is closed. Please ask an ADVIT administrator to reactivate it.', 'advit-ems' ); ?></div>
			<?php elseif ( 'suspended' === $error ) : ?>
				<div class="advit-role-login-error" role="alert"><?php esc_html_e( 'This student account is temporarily suspended. Please contact ADVIT Global Education.', 'advit-ems' ); ?></div>
			<?php elseif ( 'pending' === $error ) : ?>
				<div class="advit-role-login-error" role="alert"><?php esc_html_e( 'Your student account is still awaiting email verification or administrator approval.', 'advit-ems' ); ?></div>
			<?php elseif ( 'role' === $error ) : ?>
				<div class="advit-role-login-error" role="alert"><?php esc_html_e( 'This account is registered for this portal. Sign in using the form below.', 'advit-ems' ); ?></div>
			<?php endif; ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="advit-portal-form">
				<?php wp_nonce_field( 'advit_portal_login', 'advit_portal_login_nonce' ); ?>
				<input type="hidden" name="action" value="advit_portal_login">
				<input type="hidden" name="portal" value="<?php echo esc_attr( $portal ); ?>">
				<label for="advit-login-<?php echo esc_attr( $portal ); ?>"><?php echo esc_html( 'student' === $portal ? __( 'Email, username, or Student ID', 'advit-ems' ) : __( 'Username or email', 'advit-ems' ) ); ?><input id="advit-login-<?php echo esc_attr( $portal ); ?>" name="log" type="text" autocomplete="username" required></label>
				<label for="advit-password-<?php echo esc_attr( $portal ); ?>"><?php esc_html_e( 'Password', 'advit-ems' ); ?><input id="advit-password-<?php echo esc_attr( $portal ); ?>" name="pwd" type="password" autocomplete="current-password" required></label>
				<label class="advit-role-login-remember"><input type="checkbox" name="rememberme" value="1"> <?php esc_html_e( 'Remember me on this device', 'advit-ems' ); ?></label>
				<button class="advit-role-login-submit" type="submit"><?php echo esc_html( $config['button'] ); ?></button>
			</form>
			<p class="advit-login-access-help"><a href="<?php echo esc_url( wp_lostpassword_url() ); ?>"><?php esc_html_e( 'Forgot your password? Email me a reset link.', 'advit-ems' ); ?></a></p>
			<a class="advit-role-login-back" href="<?php echo esc_url( $portal_url ); ?>"><?php esc_html_e( 'Back to all portals', 'advit-ems' ); ?></a>
		</section>
		<?php
		return (string) ob_get_clean();
	}

	public static function handle_login(): void {
		$portal = isset( $_POST['portal'] ) && is_string( $_POST['portal'] ) ? sanitize_key( wp_unslash( $_POST['portal'] ) ) : '';
		if ( ! self::login_portal_config( $portal ) ) {
			wp_die( esc_html__( 'Invalid portal selection.', 'advit-ems' ), '', array( 'response' => 400 ) );
		}
		check_admin_referer( 'advit_portal_login', 'advit_portal_login_nonce' );

		$raw_username = isset( $_POST['log'] ) && is_string( $_POST['log'] ) ? sanitize_text_field( wp_unslash( $_POST['log'] ) ) : '';
		$username = trim( $raw_username );
		$password = isset( $_POST['pwd'] ) && is_string( $_POST['pwd'] ) ? wp_unslash( $_POST['pwd'] ) : '';
		$requested_redirect = isset( $_POST['redirect_to'] ) && is_string( $_POST['redirect_to'] ) ? wp_validate_redirect( wp_unslash( $_POST['redirect_to'] ), '' ) : '';
		if ( '' === $username || '' === $password ) {
			self::log_login_attempt( $portal, $username, 'missing_credentials' );
			self::redirect_login_error( $portal, 'failed' );
		}

		$resolved_username = self::resolve_login_username( $username );
		$user = wp_signon(
			array(
				'user_login'    => $resolved_username,
				'user_password' => $password,
				'remember'      => ! empty( $_POST['rememberme'] ),
			),
			is_ssl()
		);
		if ( is_wp_error( $user ) ) {
			$error_codes = method_exists( $user, 'get_error_codes' ) ? (array) $user->get_error_codes() : array();
			$error_code = 'failed';
			if ( in_array( 'advit_student_closed', $error_codes, true ) ) {
				$error_code = 'closed';
			} elseif ( in_array( 'advit_student_suspended', $error_codes, true ) ) {
				$error_code = 'suspended';
			} elseif ( in_array( 'advit_student_pending', $error_codes, true ) ) {
				$error_code = 'pending';
			}
			self::log_login_attempt( $portal, $username, 'failed' === $error_code ? 'credentials_rejected' : $error_code );
			self::redirect_login_error( $portal, $error_code );
		}
		if ( ! self::user_can_access_portal( $user, $portal ) ) {
			advit_audit( 'portal_access_denied', 'accounts', (int) $user->ID, array( 'portal' => $portal ) );
			$expected_portal = self::portal_for_user( $user );
			if ( $expected_portal ) {
				$notice_url = self::portal_directory_notice_url( $user, $expected_portal );
				wp_logout();
				wp_safe_redirect( $notice_url );
				exit;
			}
			wp_logout();
			self::redirect_login_error( $portal, 'role' );
		}

		if ( 'student' === $portal && '' !== $requested_redirect ) {
			wp_safe_redirect( $requested_redirect );
			exit;
		}
		$dashboard_url = self::dashboard_page_url( $user );
		if ( $dashboard_url ) {
			wp_safe_redirect( $dashboard_url );
		} else {
			$config = self::login_portal_config( $portal );
			$login_page = get_page_by_path( $config['page'] );
			wp_safe_redirect( $login_page ? get_permalink( $login_page ) : home_url( '/' ) );
		}
		exit;
	}

	/**
	 * Resolve a student ID/code (e.g., ADV-2026-0003) into the linked WordPress username.
	 *
	 * @param string $identifier Email, username, or student code.
	 * @return string
	 */
	public static function resolve_login_username( string $identifier ): string {
		$identifier = trim( $identifier );
		if ( '' === $identifier || is_email( $identifier ) ) {
			return $identifier;
		}
		if ( function_exists( 'get_user_by' ) && get_user_by( 'login', $identifier ) instanceof WP_User ) {
			return $identifier;
		}
		if ( ! preg_match( '/^[A-Za-z0-9][A-Za-z0-9_-]{2,31}$/', $identifier ) ) {
			return $identifier;
		}

		$normalized_code = strtoupper( $identifier );
		$user = null;

		if ( function_exists( 'get_users' ) ) {
			$matched_users = get_users(
				array(
					'role'       => 'advit_student',
					'number'     => 2,
					'meta_key'   => 'advit_student_code',
					'meta_value' => $normalized_code,
				)
			);
			if ( is_array( $matched_users ) && 1 === count( $matched_users ) && $matched_users[0] instanceof WP_User ) {
				$user = $matched_users[0];
			}
		}

		if ( ! ( $user instanceof WP_User ) && isset( $GLOBALS['wpdb'] ) && is_object( $GLOBALS['wpdb'] ) ) {
			global $wpdb;
			$linked_user_id = (int) $wpdb->get_var(
				$wpdb->prepare(
					"SELECT user_id FROM {$wpdb->prefix}advit_students WHERE archived = 0 AND user_id IS NOT NULL AND user_id > 0 AND UPPER(student_code) = %s LIMIT 1",
					$normalized_code
				)
			);
			if ( $linked_user_id > 0 && function_exists( 'get_user_by' ) ) {
				$candidate = get_user_by( 'id', $linked_user_id );
				if ( $candidate instanceof WP_User && in_array( 'advit_student', (array) $candidate->roles, true ) ) {
					$user = $candidate;
				}
			}
		}

		if ( $user instanceof WP_User && '' !== (string) $user->user_login ) {
			return (string) $user->user_login;
		}

		return $identifier;
	}

	/**
	 * Authenticate students who enter their Student ID/code instead of username or email.
	 *
	 * @param mixed  $user     Existing authentication result.
	 * @param string $username Submitted identifier.
	 * @param string $password Submitted password.
	 * @return mixed
	 */
	public static function resolve_student_code_login( $user, string $username, string $password ) {
		if ( null !== $user || '' === trim( $username ) || '' === $password ) {
			return $user;
		}
		$resolved = self::resolve_login_username( $username );
		if ( $resolved === trim( $username ) || ! function_exists( 'wp_authenticate_username_password' ) ) {
			return $user;
		}
		return wp_authenticate_username_password( null, $resolved, $password );
	}

	/**
	 * Prevent managed portal users from signing in through the generic WordPress login form.
	 *
	 * @param mixed  $user Authenticated user or an earlier authentication result.
	 * @param string $username Submitted username.
	 * @param string $password Submitted password.
	 * @return mixed
	 */
	public static function restrict_standard_login_to_role_portal( $user, string $username, string $password ) {
		$script_path = isset( $_SERVER['PHP_SELF'] ) && is_string( $_SERVER['PHP_SELF'] )
			? wp_unslash( $_SERVER['PHP_SELF'] )
			: '';
		$is_standard_login = 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' )
			&& 'wp-login.php' === basename( $script_path )
			&& isset( $_POST['log'], $_POST['pwd'] );
		if ( ! $is_standard_login || ! ( $user instanceof WP_User ) || self::can_access_wordpress_admin( $user ) ) {
			return $user;
		}

		if ( in_array( 'advit_student', (array) $user->roles, true ) && isset( $_POST['redirect_to'] ) && is_string( $_POST['redirect_to'] ) ) {
			$safe_redirect = wp_validate_redirect( wp_unslash( $_POST['redirect_to'] ), '' );
			$redirect_path = '' !== $safe_redirect ? trim( (string) wp_parse_url( $safe_redirect, PHP_URL_PATH ), '/' ) : '';
			if ( in_array( $redirect_path, array( 'student-dashboard', 'student-login' ), true ) ) {
				return $user;
			}
		}

		$portal = self::portal_for_user( $user );
		if ( ! $portal ) {
			return $user;
		}
		wp_safe_redirect( self::portal_directory_notice_url( $user, $portal ) );
		exit;
	}

	/**
	 * Return short-lived role and destination details for a verified wrong-portal login.
	 *
	 * @param string $token Random notice token from the portal-directory URL.
	 * @return array{role_label: string, portal_label: string, portal_url: string, card_id: string}|null
	 */
	public static function get_wrong_portal_notice( string $token ): ?array {
		if ( ! preg_match( '/^[a-f0-9-]{36}$/i', $token ) ) {
			return null;
		}

		$notice = get_transient( 'advit_wrong_portal_' . $token );
		if ( ! is_array( $notice ) ) {
			return null;
		}

		$card_id = isset( $notice['card_id'] ) && is_string( $notice['card_id'] ) ? sanitize_key( $notice['card_id'] ) : '';
		$role_label = isset( $notice['role_label'] ) && is_string( $notice['role_label'] ) ? sanitize_text_field( $notice['role_label'] ) : '';
		$portal_label = isset( $notice['portal_label'] ) && is_string( $notice['portal_label'] ) ? sanitize_text_field( $notice['portal_label'] ) : '';
		$portal_url = isset( $notice['portal_url'] ) && is_string( $notice['portal_url'] ) ? wp_validate_redirect( $notice['portal_url'], '' ) : '';
		if (
			! in_array( $card_id, array( 'student', 'staff', 'reception', 'accounts', 'admin' ), true )
			|| '' === $role_label
			|| '' === $portal_label
			|| '' === $portal_url
		) {
			return null;
		}

		return array(
			'role_label'   => $role_label,
			'portal_label' => $portal_label,
			'portal_url'   => $portal_url,
			'card_id'      => $card_id,
		);
	}

	private static function portal_directory_notice_url( WP_User $user, string $portal ): string {
		$portal_directory = get_page_by_path( 'portals' );
		$portal_url = $portal_directory ? get_permalink( $portal_directory ) : home_url( '/portals/' );
		$notice_url = add_query_arg( 'advit_portal_notice', 'wrong_portal', $portal_url );
		$token = self::create_wrong_portal_notice_token( $user, $portal );
		return $token ? add_query_arg( 'advit_portal_token', $token, $notice_url ) : $notice_url;
	}

	private static function create_wrong_portal_notice_token( WP_User $user, string $portal ): ?string {
		$config = self::login_portal_config( $portal );
		$portal_labels = array(
			'admin'     => __( 'Admin Portal', 'advit-ems' ),
			'account'   => __( 'Accounts Portal', 'advit-ems' ),
			'staff'     => __( 'Teacher & Staff Portal', 'advit-ems' ),
			'reception' => __( 'Reception Portal', 'advit-ems' ),
			'student'   => __( 'Student Portal', 'advit-ems' ),
		);
		if ( ! $config || ! isset( $portal_labels[ $portal ] ) ) {
			return null;
		}

		$login_page = get_page_by_path( $config['page'] );
		$login_url = $login_page ? get_permalink( $login_page ) : home_url( '/' . $config['page'] . '/' );
		$card_id = 'account' === $portal ? 'accounts' : $portal;
		$token = wp_generate_uuid4();
		$saved = set_transient(
			'advit_wrong_portal_' . $token,
			array(
				'role_label'   => self::account_role_label( $user ),
				'portal_label' => $portal_labels[ $portal ],
				'portal_url'   => $login_url,
				'card_id'      => $card_id,
			),
			10 * MINUTE_IN_SECONDS
		);
		if ( ! $saved ) {
			error_log( 'ADVIT could not save the short-lived wrong-portal notice.' );
			return null;
		}

		return $token;
	}

	private static function account_role_label( WP_User $user ): string {
		$roles = (array) $user->roles;
		if ( in_array( 'administrator', $roles, true ) ) {
			return __( 'WordPress Administrator', 'advit-ems' );
		}
		if ( in_array( 'advit_super_admin', $roles, true ) ) {
			return __( 'Super Admin', 'advit-ems' );
		}
		if ( in_array( 'advit_admin', $roles, true ) ) {
			return __( 'ADVIT Admin', 'advit-ems' );
		}
		if ( in_array( 'advit_finance_admin', $roles, true ) ) {
			return __( 'Accounts', 'advit-ems' );
		}
		if ( self::has_staff_teacher_roles( $user ) ) {
			return __( 'Staff and Teacher', 'advit-ems' );
		}
		if ( in_array( 'advit_staff_admin', $roles, true ) ) {
			return __( 'Staff', 'advit-ems' );
		}
		if ( in_array( 'advit_teacher', $roles, true ) ) {
			return __( 'Teacher', 'advit-ems' );
		}
		if ( in_array( 'advit_receptionist', $roles, true ) ) {
			return __( 'Reception', 'advit-ems' );
		}
		if ( in_array( 'advit_student', $roles, true ) ) {
			return __( 'Student', 'advit-ems' );
		}

		return __( 'ADVIT user', 'advit-ems' );
	}

	private static function portal_for_user( WP_User $user ): ?string {
		foreach ( array( 'admin', 'account', 'staff', 'reception', 'student' ) as $portal ) {
			if ( self::user_can_access_portal( $user, $portal ) ) {
				return $portal;
			}
		}
		return null;
	}

	private static function dashboard_page_url( WP_User $user ): ?string {
		$page_slug = in_array( 'advit_student', (array) $user->roles, true ) ? 'student-dashboard' : 'role-dashboard';
		$dashboard = get_page_by_path( $page_slug );

		if ( ! $dashboard ) {
			$page_id = wp_insert_post(
				array(
					'post_title'   => 'student-dashboard' === $page_slug
						? __( 'Student Dashboard', 'advit-ems' )
						: __( 'My ADVIT Dashboard', 'advit-ems' ),
					'post_name'    => $page_slug,
					'post_status'  => 'publish',
					'post_type'    => 'page',
					'post_content' => '[advit_portal_dashboard]',
				),
				true
			);
			if ( is_wp_error( $page_id ) || ! $page_id ) {
				error_log( 'ADVIT portal dashboard page could not be created for slug ' . $page_slug . '.' );
				return null;
			}
			flush_rewrite_rules( false );
			$dashboard = get_page_by_path( $page_slug );
		}

		if ( ! $dashboard ) {
			error_log( 'ADVIT portal dashboard page could not be loaded for slug ' . $page_slug . '.' );
			return null;
		}

		if ( isset( $dashboard->ID ) ) {
			$page_update = array( 'ID' => (int) $dashboard->ID );
			if ( isset( $dashboard->post_status ) && 'publish' !== $dashboard->post_status ) {
				$page_update['post_status'] = 'publish';
			}
			if ( ! has_shortcode( (string) $dashboard->post_content, 'advit_portal_dashboard' ) ) {
				$content = trim( (string) $dashboard->post_content );
				$page_update['post_content'] = '' !== $content ? $content . "\n\n[advit_portal_dashboard]" : '[advit_portal_dashboard]';
			}
			if ( 1 === count( $page_update ) ) {
				$url = get_permalink( $dashboard );
				return $url ? (string) $url : null;
			}
			$updated = wp_update_post(
				$page_update,
				true
			);
			if ( is_wp_error( $updated ) || ! $updated ) {
				error_log( 'ADVIT portal dashboard shortcode could not be saved for page ID ' . (int) $dashboard->ID . '.' );
				return null;
			}
		}

		$url = get_permalink( $dashboard );
		if ( ! $url ) {
			error_log( 'ADVIT portal dashboard permalink could not be resolved for slug ' . $page_slug . '.' );
			return null;
		}
		return (string) $url;
	}

	private static function log_login_attempt( string $portal, string $username, string $reason ): void {
		advit_audit(
			'portal_login_failed',
			'accounts',
			0,
			array(
				'portal' => $portal,
				'reason' => $reason,
				'username_hash' => '' !== $username ? hash( 'sha256', strtolower( trim( $username ) ) ) : '',
			)
		);
	}

	public static function log_successful_login( string $user_login, WP_User $user ): void {
		$user_id = (int) $user->ID;
		$roles = array_values( array_map( 'sanitize_key', (array) $user->roles ) );
		register_shutdown_function(
			static function () use ( $user_id, $roles ): void {
				if ( function_exists( 'fastcgi_finish_request' ) ) {
					fastcgi_finish_request();
				}
				advit_audit(
					'portal_login_succeeded',
					'accounts',
					$user_id,
					array( 'roles' => $roles )
				);
			}
		);
	}

	private static function redirect_login_error( string $portal, string $error ): void {
		$config = self::login_portal_config( $portal );
		$page = get_page_by_path( $config['page'] );
		wp_safe_redirect( add_query_arg( 'advit_login_error', $error, $page ? get_permalink( $page ) : home_url( '/' ) ) );
		exit;
	}

	private static function login_portal_config( string $portal ): ?array {
		$portals = array(
			'admin' => array(
				'page' => 'admin-login',
				'roles' => array( 'administrator', 'advit_super_admin', 'advit_admin' ),
				'eyebrow' => __( 'ADMIN ACCESS', 'advit-ems' ),
				'title' => __( 'Administrator sign in', 'advit-ems' ),
				'description' => __( 'Secure access for ADVIT company administrators.', 'advit-ems' ),
				'button' => __( 'Sign in to Admin Dashboard', 'advit-ems' ),
				'icon' => '<svg viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M24 5 39 11v11c0 10-6 17-15 21C15 39 9 32 9 22V11l15-6Z" stroke="currentColor" stroke-width="3"/><path d="m17 24 5 5 10-11" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/></svg>',
			),
			'account' => array(
				'page' => 'account-login',
				'roles' => array( 'advit_finance_admin' ),
				'eyebrow' => __( 'ACCOUNT ACCESS', 'advit-ems' ),
				'title' => __( 'Accounts sign in', 'advit-ems' ),
				'description' => __( 'View verified income, approved expenses, balances and financial reports.', 'advit-ems' ),
				'button' => __( 'Sign in to Accounts Dashboard', 'advit-ems' ),
				'icon' => '<svg viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg"><circle cx="24" cy="24" r="19" stroke="currentColor" stroke-width="3"/><path d="M30 16c-2-2-5-3-8-2-5 1-5 7 0 9l5 2c5 2 4 8-1 9-4 1-8-1-10-3M24 10v28" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>',
			),
			'staff' => array(
				'page' => 'staff-login',
				'roles' => array( 'advit_staff_admin', 'advit_teacher' ),
				'eyebrow' => __( 'STAFF ACCESS', 'advit-ems' ),
				'title' => __( 'Teacher and staff sign in', 'advit-ems' ),
				'description' => __( 'Use an account created by an ADVIT administrator. Staff assigned to a teaching batch can switch to its Teacher workspace.', 'advit-ems' ),
				'button' => __( 'Sign in to Staff Dashboard', 'advit-ems' ),
				'icon' => '<svg viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg"><circle cx="18" cy="16" r="8" stroke="currentColor" stroke-width="3"/><path d="M4 41c1-8 6-12 14-12s13 4 14 12M33 10a7 7 0 0 1 0 13M37 30c4 2 6 6 7 11" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>',
			),
			'reception' => array(
				'page' => 'reception-login',
				'roles' => array( 'advit_receptionist' ),
				'eyebrow' => __( 'RECEPTION ACCESS', 'advit-ems' ),
				'title' => __( 'Reception sign in', 'advit-ems' ),
				'description' => __( 'Manage front-desk visits, admission inquiries and the daily class schedule.', 'advit-ems' ),
				'button' => __( 'Sign in to Reception', 'advit-ems' ),
				'icon' => '<svg viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M7 39V13h34v26M4 39h40M15 22h18M15 29h18" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/><path d="M18 13V8h12v5" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>',
			),
			'student' => array(
				'page' => 'student-login',
				'roles' => array( 'advit_student' ),
				'eyebrow' => __( 'STUDENT ACCESS', 'advit-ems' ),
				'title' => __( 'Student sign in', 'advit-ems' ),
				'description' => __( 'Open your approved student account and learning dashboard.', 'advit-ems' ),
				'button' => __( 'Sign in to Student Dashboard', 'advit-ems' ),
				'icon' => '<svg viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M6 9c7-2 13-1 18 3v29c-5-4-11-5-18-3V9ZM42 9c-7-2-13-1-18 3v29c5-4 11-5 18-3V9Z" stroke="currentColor" stroke-width="3" stroke-linejoin="round"/></svg>',
			),
		);
		return $portals[ $portal ] ?? null;
	}

	private static function user_can_access_portal( WP_User $user, string $portal ): bool {
		$config = self::login_portal_config( $portal );
		return $config && ! empty( array_intersect( $config['roles'], (array) $user->roles ) );
	}

	public static function hide_advit_admin_bar( bool $show ): bool {
		if ( ! is_user_logged_in() ) {
			return $show;
		}

		$user = wp_get_current_user();
		return self::can_access_wordpress_admin( $user ) ? $show : false;
	}

	public static function block_custom_roles_from_wp_admin(): void {
		if ( wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return;
		}

		$user = wp_get_current_user();
		if ( ! $user->exists() || self::can_access_wordpress_admin( $user ) ) {
			return;
		}

		$script_path = isset( $_SERVER['PHP_SELF'] ) && is_string( $_SERVER['PHP_SELF'] )
			? wp_unslash( $_SERVER['PHP_SELF'] )
			: '';
		$script = '' !== $script_path ? sanitize_file_name( basename( $script_path ) ) : '';
		if ( '' === $script || in_array( basename( $script ), array( 'admin-post.php', 'admin-ajax.php' ), true ) ) {
			return;
		}

		$dashboard = self::dashboard_page_url( $user );
		wp_safe_redirect( $dashboard ?: home_url( '/' ) );
		exit;
	}

	private static function can_access_wordpress_admin( WP_User $user ): bool {
		return in_array( 'administrator', (array) $user->roles, true )
			|| in_array( 'advit_super_admin', (array) $user->roles, true );
	}

	public static function enqueue_assets(): void {
		if ( is_singular() ) {
			$post = get_post();
			if ( $post && ( has_shortcode( $post->post_content, 'advit_portal_dashboard' ) || has_shortcode( $post->post_content, 'advit_portal_login' ) ) ) {
				wp_enqueue_style( 'advit-portal', ADVIT_EMS_URL . 'assets/portal.css', array(), ADVIT_EMS_VERSION );
				wp_enqueue_script( 'advit-notification-sounds', ADVIT_EMS_URL . 'assets/notification-sounds.js', array(), ADVIT_EMS_VERSION, true );
				wp_enqueue_script( 'advit-portal', ADVIT_EMS_URL . 'assets/portal.js', array( 'advit-notification-sounds' ), ADVIT_EMS_VERSION, true );
				if ( is_user_logged_in() && current_user_can( 'upload_files' ) ) {
					wp_enqueue_media();
				}
				$push_config = Advit_Push_Notifications::frontend_config();
				if ( $push_config ) {
					wp_localize_script( 'advit-portal', 'advitStaffPush', $push_config );
				}
				wp_localize_script(
					'advit-portal',
					'advitReceptionLive',
					array(
						'ajaxUrl' => admin_url( 'admin-ajax.php' ),
						'nonce' => wp_create_nonce( 'advit_reception_live_status' ),
						'notificationSound' => Advit_Notification_Sounds::frontend_config(),
					)
				);
			}
		}
	}

	public static function login_redirect( string $redirect_to, string $requested_redirect_to, $user ): string {
		if ( ! ( $user instanceof WP_User ) ) {
			return $redirect_to;
		}
		$roles = (array) $user->roles;
		if ( self::can_access_wordpress_admin( $user ) ) {
			return wp_validate_redirect( $redirect_to, admin_url() );
		}
		if ( in_array( 'advit_student', $roles, true ) ) {
			$safe_requested_redirect = wp_validate_redirect( $requested_redirect_to, '' );
			if ( '' !== $safe_requested_redirect ) {
				return $safe_requested_redirect;
			}
		} elseif ( ! array_intersect( array( 'administrator', 'advit_super_admin', 'advit_admin', 'advit_finance_admin', 'advit_staff_admin', 'advit_teacher', 'advit_receptionist' ), $roles ) ) {
			return $redirect_to;
		}
		return self::dashboard_page_url( $user ) ?: $redirect_to;
	}

	public static function render_dashboard(): string {
		if ( ! is_user_logged_in() ) {
			return '<section class="advit-portal advit-portal-login"><div class="advit-form-card"><h1>' . esc_html__( 'Sign in to your ADVIT portal', 'advit-ems' ) . '</h1>' . wp_login_form( array( 'echo' => false, 'redirect' => get_permalink() ) ) . '</div></section>';
		}
		$user = wp_get_current_user();
		$roles = (array) $user->roles;
		if ( in_array( 'advit_student', $roles, true ) ) {
			return self::student_dashboard( $user );
		}
		if ( in_array( 'advit_super_admin', $roles, true ) || in_array( 'administrator', $roles, true ) ) {
			return self::admin_dashboard( 'super_admin' );
		}
		if ( in_array( 'advit_admin', $roles, true ) ) {
			return self::admin_dashboard( 'admin' );
		}
		if ( in_array( 'advit_finance_admin', $roles, true ) ) {
			return self::admin_dashboard( 'finance_admin' );
		}
		if ( in_array( 'advit_receptionist', $roles, true ) ) {
			return self::admin_dashboard( 'reception' );
		}
		if ( self::has_staff_teacher_roles( $user ) ) {
			return self::admin_dashboard( self::is_teacher_view( $user ) ? 'teacher' : 'staff' );
		}
		if ( in_array( 'advit_teacher', $roles, true ) ) {
			return self::admin_dashboard( 'teacher' );
		}
		if ( in_array( 'advit_staff_admin', $roles, true ) ) {
			return self::admin_dashboard( self::is_teacher_view( $user ) ? 'teacher' : 'staff' );
		}
		return '<section class="advit-portal"><h1>' . esc_html__( 'This account does not have an ADVIT portal role.', 'advit-ems' ) . '</h1></section>';
	}

	private static function render_dashboard_guide( string $role ): void {
		$guides = array(
			'student' => array(
				'title' => __( 'Your student dashboard', 'advit-ems' ),
				'intro' => __( 'Use this guide to find classes, learning materials, payments, and support.', 'advit-ems' ),
				'steps' => array(
					array( 'url' => '#advit-dashboard-class-schedule', 'title' => __( 'Check your class schedule', 'advit-ems' ), 'detail' => __( 'Confirm your assigned batch and class times. Contact the ADVIT office if no batch is listed.', 'advit-ems' ) ),
					array( 'url' => '#advit-dashboard-learning', 'title' => __( 'Open Learning', 'advit-ems' ), 'detail' => __( 'Find the materials, tasks, calendar events, and class resources available to your account.', 'advit-ems' ) ),
					array( 'url' => '#advit-dashboard-fees', 'title' => __( 'Review fees and payments', 'advit-ems' ), 'detail' => __( 'Check recorded payments and any remaining balance.', 'advit-ems' ) ),
				),
			),
			'reception' => array(
				'title' => __( 'Reception quick-start guide', 'advit-ems' ),
				'intro' => __( 'Record every new lead or visit promptly so the team can follow up and report the day accurately.', 'advit-ems' ),
				'steps' => array(
					array( 'url' => '#advit-dashboard-inquiries', 'title' => __( 'Create and update inquiries', 'advit-ems' ), 'detail' => __( 'Add contact details, course interest, status, remarks, and dated follow-ups in the Admission CRM.', 'advit-ems' ) ),
					array( 'url' => '#advit-dashboard-daily-register', 'title' => __( 'Keep the daily register current', 'advit-ems' ), 'detail' => __( 'Log office visits, inquiries, and existing student visits. Record outcomes, filter dates, and print the report.', 'advit-ems' ) ),
					array( 'url' => '#advit-dashboard-public-bookings', 'title' => __( 'Review visitor booking requests', 'advit-ems' ), 'detail' => __( 'Check visitor names, email addresses, phone numbers, request types, preferred dates, and review status.', 'advit-ems' ) ),
					array( 'url' => '#advit-dashboard-event-bookings', 'title' => __( 'Review event date requests', 'advit-ems' ), 'detail' => __( 'Check student details, event dates, phone numbers, notes, and pending booking status.', 'advit-ems' ) ),
					array( 'url' => '#advit-dashboard-messages', 'title' => __( 'Contact Super Admin', 'advit-ems' ), 'detail' => __( 'Start a private conversation or reply in an existing thread. Super Admin inquiry alerts appear in the dashboard.', 'advit-ems' ) ),
				),
			),
			'super_admin' => array(
				'title' => __( 'Super Admin quick-start guide', 'advit-ems' ),
				'intro' => __( 'Use the overview and section links to review daily activity, respond to staff, and manage ADVIT operations.', 'advit-ems' ),
				'steps' => array(
					array( 'url' => '#advit-dashboard-daily-register', 'title' => __( 'Review today’s reception activity', 'advit-ems' ), 'detail' => __( 'See inquiries, visits, courses, outcomes, and remarks. Filter the register or print the report.', 'advit-ems' ) ),
					array( 'url' => '#advit-dashboard-public-bookings', 'title' => __( 'Review visitor booking requests', 'advit-ems' ), 'detail' => __( 'Check visitor details and pending consultation or official exam-date assistance requests.', 'advit-ems' ) ),
					array( 'url' => '#advit-dashboard-event-bookings', 'title' => __( 'Review event date requests', 'advit-ems' ), 'detail' => __( 'Check student details, event dates, phone numbers, notes, and pending booking status.', 'advit-ems' ) ),
					array( 'url' => '#advit-dashboard-messages', 'title' => __( 'Read and reply to Reception', 'advit-ems' ), 'detail' => __( 'Unread messages are shown in the shared inbox; replies stay in the dashboard conversation.', 'advit-ems' ) ),
					array( 'url' => '#advit-dashboard-inquiries', 'title' => __( 'Monitor admissions', 'advit-ems' ), 'detail' => __( 'Review new inquiry alerts, update the pipeline, and check follow-up schedules.', 'advit-ems' ) ),
				),
			),
			'admin' => array(
				'title' => __( 'Company Admin quick-start guide', 'advit-ems' ),
				'intro' => __( 'Use the sections below to review student records, class operations, and company summaries.', 'advit-ems' ),
				'steps' => array(
					array( 'url' => '#advit-student-details', 'title' => __( 'Review students', 'advit-ems' ), 'detail' => __( 'Search the student directory and open records available to your role.', 'advit-ems' ) ),
					array( 'url' => '#advit-dashboard-classes', 'title' => __( 'Check class operations', 'advit-ems' ), 'detail' => __( 'Review real batch schedules, assigned teachers, and capacity.', 'advit-ems' ) ),
					array( 'url' => '#advit-dashboard-finance', 'title' => __( 'Review finance summaries', 'advit-ems' ), 'detail' => __( 'Use the finance section to review current recorded totals and reports.', 'advit-ems' ) ),
				),
			),
			'finance_admin' => array(
				'title' => __( 'Accounts quick-start guide', 'advit-ems' ),
				'intro' => __( 'Use saved payment and expense records to review balances and prepare financial reports.', 'advit-ems' ),
				'steps' => array(
					array( 'url' => '#advit-dashboard-finance', 'title' => __( 'Review finance records', 'advit-ems' ), 'detail' => __( 'Check verified payments, approved expenses, outstanding balances, and available reports.', 'advit-ems' ) ),
					array( 'url' => '#advit-student-details', 'title' => __( 'Find a student record', 'advit-ems' ), 'detail' => __( 'Use the student directory to confirm student details associated with a payment.', 'advit-ems' ) ),
					array( 'url' => '#advit-dashboard-profile', 'title' => __( 'Keep your account secure', 'advit-ems' ), 'detail' => __( 'Update your profile and change your password from the account sections.', 'advit-ems' ) ),
				),
			),
			'staff' => array(
				'title' => __( 'Staff quick-start guide', 'advit-ems' ),
				'intro' => __( 'Your dashboard brings assigned learning work and classroom schedules together.', 'advit-ems' ),
				'steps' => array(
					array( 'url' => '#advit-dashboard-learning', 'title' => __( 'Open Learning & calendar', 'advit-ems' ), 'detail' => __( 'Review assigned tasks, class materials, and scheduled events for your batches.', 'advit-ems' ) ),
					array( 'url' => '#advit-dashboard-classes', 'title' => __( 'Check class schedules', 'advit-ems' ), 'detail' => __( 'Use the schedule list to confirm the batch, teacher, dates, and class time.', 'advit-ems' ) ),
					array( 'url' => '#advit-dashboard-profile', 'title' => __( 'Update your profile', 'advit-ems' ), 'detail' => __( 'Keep your contact details current and use Password & security to change your password.', 'advit-ems' ) ),
				),
			),
			'teacher' => array(
				'title' => __( 'Teacher quick-start guide', 'advit-ems' ),
				'intro' => __( 'Use your assigned classes to manage attendance, learning materials, tasks, and class events.', 'advit-ems' ),
				'steps' => array(
					array( 'url' => '#advit-dashboard-classes', 'title' => __( 'Check your class schedule', 'advit-ems' ), 'detail' => __( 'Review only the active batches assigned to your teacher account, including the next class and live status.', 'advit-ems' ) ),
					array( 'url' => '#advit-teacher-attendance', 'title' => __( 'Record attendance', 'advit-ems' ), 'detail' => __( 'Choose an assigned batch and class date, then record each student’s attendance.', 'advit-ems' ) ),
					array( 'url' => '#advit-dashboard-learning', 'title' => __( 'Share learning materials and tasks', 'advit-ems' ), 'detail' => __( 'Upload topic-based materials, assign tasks, and review batch progress from Learning & calendar.', 'advit-ems' ) ),
					array( 'url' => '#advit-dashboard-profile', 'title' => __( 'Update your profile and password', 'advit-ems' ), 'detail' => __( 'Keep your contact details current and use Password & security to update your password.', 'advit-ems' ) ),
				),
			),
		);
		$guide = $guides[ $role ] ?? $guides['staff'];
		?>
		<section class="advit-portal-card advit-dashboard-guide" id="advit-dashboard-guide">
			<span class="advit-management-eyebrow"><?php esc_html_e( 'GETTING STARTED', 'advit-ems' ); ?></span>
			<h2><?php echo esc_html( $guide['title'] ); ?></h2>
			<p><?php echo esc_html( $guide['intro'] ); ?></p>
			<details><summary><?php esc_html_e( 'Show step-by-step guide', 'advit-ems' ); ?></summary><ol>
				<?php foreach ( $guide['steps'] as $step ) : ?>
					<li><a href="<?php echo esc_url( $step['url'] ); ?>"><?php echo esc_html( $step['title'] ); ?></a><span><?php echo esc_html( $step['detail'] ); ?></span></li>
				<?php endforeach; ?>
			</ol></details>
		</section>
		<?php
	}

	private static function student_dashboard( WP_User $user ): string {
		global $wpdb;
		$portal_status = (string) get_user_meta( $user->ID, 'advit_portal_status', true );
		$is_legacy_account = '' === $portal_status;
		$payments_table = $wpdb->prefix . 'advit_payments';
		$row = 'approved' === $portal_status || $is_legacy_account
			? $wpdb->get_row(
				$wpdb->prepare(
					"SELECT s.*, GREATEST(
						s.total_paid,
						COALESCE((SELECT SUM(p.amount) FROM {$payments_table} p WHERE p.student_id = s.id AND p.status = 'verified'), 0)
					) AS effective_total_paid
					FROM {$wpdb->prefix}advit_students s
					WHERE s.user_id = %d AND s.archived = 0
					LIMIT 1",
					$user->ID
				)
			)
			: null;
		if ( $row ) {
			$row->total_paid = (float) ( $row->effective_total_paid ?? $row->total_paid );
		}
		$batch = $row && '' !== (string) $row->batch_code
			? $wpdb->get_row( $wpdb->prepare( "SELECT name, class_days, start_time, end_time FROM {$wpdb->prefix}advit_batches WHERE name = %s AND status = 'active' LIMIT 1", $row->batch_code ) )
			: null;
		$course_expired = $row && self::is_course_access_expired( (string) ( $row->course_end_date ?? '' ) );
		ob_start();
		?>
		<section class="advit-portal advit-portal-dashboard advit-dashboard-section-disclosures">
			<div class="advit-dashboard-shell">
				<?php self::render_dashboard_sidebar( 'student', $user, $row ); ?>
				<main class="advit-dashboard-main" id="advit-dashboard-overview">
			<header class="advit-portal-head"><div><span class="advit-portal-eyebrow"><?php esc_html_e( 'STUDENT PORTAL', 'advit-ems' ); ?></span><h1><?php printf( esc_html__( 'Welcome, %s', 'advit-ems' ), esc_html( $user->display_name ) ); ?></h1><p><?php esc_html_e( 'Your learning progress and class information', 'advit-ems' ); ?></p></div><div class="advit-dashboard-head-actions"><?php self::render_notification_bell( $user ); ?></div></header>
			<?php if ( 'pending_email_verification' === $portal_status || ( 'pending_verification' === $portal_status && '1' !== (string) get_user_meta( $user->ID, 'advit_email_verified', true ) ) ) : ?>
				<div class="advit-portal-card" role="status"><span class="advit-portal-eyebrow"><?php esc_html_e( 'EMAIL VERIFICATION REQUIRED', 'advit-ems' ); ?></span><h2><?php esc_html_e( 'Verify your email to continue', 'advit-ems' ); ?></h2><p><?php esc_html_e( 'Open the activation link sent to your email address. Check your spam or junk folder if you do not see it.', 'advit-ems' ); ?></p></div>
			<?php elseif ( 'pending_verification' === $portal_status ) : ?>
				<div class="advit-portal-card" role="status"><span class="advit-portal-eyebrow"><?php esc_html_e( 'EMAIL VERIFIED', 'advit-ems' ); ?></span><h2><?php esc_html_e( 'Your registration is awaiting ADVIT approval', 'advit-ems' ); ?></h2><p><?php esc_html_e( 'Your email is verified. The ADVIT team must approve your student account before learning records and portal features are available.', 'advit-ems' ); ?></p></div>
			<?php elseif ( 'rejected' === $portal_status ) : ?>
				<div class="advit-portal-card" role="alert"><h2><?php esc_html_e( 'Registration not approved', 'advit-ems' ); ?></h2><p><?php esc_html_e( 'Please contact ADVIT Global Education for help with your student account.', 'advit-ems' ); ?></p></div>
			<?php elseif ( ! $row ) : ?>
				<div class="advit-portal-card"><p><?php esc_html_e( 'Your approved account is not linked to a student record. Contact the institute administrator.', 'advit-ems' ); ?></p></div>
			<?php elseif ( 'paid' === (string) ( $row->billing_mode ?? 'free' ) && ( (float) $row->total_fee <= 0 || (float) $row->total_paid < (float) $row->total_fee ) ) : ?>
				<details class="advit-portal-card advit-payment-lock-card" id="advit-dashboard-fees">
					<summary>
						<span class="advit-portal-eyebrow"><?php esc_html_e( 'PAYMENT DUE', 'advit-ems' ); ?></span>
						<strong><?php esc_html_e( 'Course payment is required to unlock your dashboard', 'advit-ems' ); ?></strong>
						<span class="advit-payment-pay-now"><?php esc_html_e( 'Pay now', 'advit-ems' ); ?></span>
					</summary>
					<div class="advit-payment-lock-content">
					<?php if ( $course_expired ) : ?>
						<div class="advit-course-expired-notice" role="alert"><h2><?php esc_html_e( 'Course access period ended', 'advit-ems' ); ?></h2><p><?php printf( esc_html__( 'Your course access ended on %s. Course materials and classes are unavailable. Please contact the ADVIT administrator if you need more time.', 'advit-ems' ), esc_html( (string) $row->course_end_date ) ); ?></p></div>
					<?php endif; ?>
					<h2><?php esc_html_e( 'Complete your course payment to unlock your dashboard', 'advit-ems' ); ?></h2>
					<?php if ( (float) $row->total_paid > 0 ) : ?>
						<p><strong><?php esc_html_e( 'Partial access', 'advit-ems' ); ?></strong> — <?php esc_html_e( 'Your verified payment is recorded, but full learning and portal access unlocks only after the complete course fee is paid.', 'advit-ems' ); ?></p>
					<?php endif; ?>
					<p><?php if ( $course_expired ) : ?><?php esc_html_e( 'Your enrollment has an outstanding fee and the course access period has ended. Staff must verify the full payment and extend your course access before learning features become available again.', 'advit-ems' ); ?><?php else : ?><?php esc_html_e( 'Your enrollment has a course fee. Learning materials, exam templates, assignments, calendar and other dashboard features unlock after ADVIT staff records your full payment.', 'advit-ems' ); ?><?php endif; ?></p>
					<div class="advit-portal-grid">
						<?php self::kpi( __( 'Course fee', 'advit-ems' ), self::money( $row->total_fee ) ); ?>
						<?php self::kpi( __( 'Verified payment', 'advit-ems' ), self::money( $row->total_paid ) ); ?>
						<?php self::kpi( __( 'Balance due', 'advit-ems' ), self::money( max( 0, (float) $row->total_fee - (float) $row->total_paid ) ) ); ?>
					</div>
					<p><?php esc_html_e( 'Scan the QR code below, then submit your transaction reference. ADVIT staff will verify the payment before unlocking access.', 'advit-ems' ); ?></p>
					<?php if ( class_exists( 'Advit_Student_Payments' ) ) : ?>
						<?php Advit_Student_Payments::render_student_payment_form( (int) $row->id ); ?>
					<?php endif; ?>
					</div>
				</details>
				<?php Advit_Leave_Requests::render_panel(); ?>
			<?php elseif ( $course_expired ) : ?>
				<div class="advit-portal-card advit-course-expired-notice" role="alert" id="advit-dashboard-course-access">
					<span class="advit-portal-eyebrow"><?php esc_html_e( 'COURSE ACCESS ENDED', 'advit-ems' ); ?></span>
					<h2><?php esc_html_e( 'Your course period has ended', 'advit-ems' ); ?></h2>
					<p><?php printf( esc_html__( 'Your course access ended on %s. Course materials and classes are unavailable. Please contact the ADVIT administrator if you need more time.', 'advit-ems' ), esc_html( (string) $row->course_end_date ) ); ?></p>
				</div>
			<?php else : ?>
				<section class="advit-overview-summary" aria-label="<?php esc_attr_e( 'Student overview', 'advit-ems' ); ?>">
					<div class="advit-overview-highlight-row">
						<div class="advit-overview-info-card advit-overview-countdown" data-advit-exam-countdown data-exam-date="<?php echo esc_attr( (string) ( $row->exam_date ?? '' ) ); ?>">
							<span class="advit-overview-icon" aria-hidden="true">
								<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
							</span>
							<span class="advit-overview-label"><?php esc_html_e( 'Exam Countdown', 'advit-ems' ); ?></span>
							<?php if ( '' !== (string) ( $row->exam_date ?? '' ) ) : ?>
								<div class="advit-exam-countdown-timer" aria-live="polite">
									<span><strong data-countdown-days>0</strong><small><?php esc_html_e( 'Days', 'advit-ems' ); ?></small></span>
									<span><strong data-countdown-hours>00</strong><small><?php esc_html_e( 'Hours', 'advit-ems' ); ?></small></span>
									<span><strong data-countdown-minutes>00</strong><small><?php esc_html_e( 'Minutes', 'advit-ems' ); ?></small></span>
									<span><strong data-countdown-seconds>00</strong><small><?php esc_html_e( 'Seconds', 'advit-ems' ); ?></small></span>
								</div>
							<?php else : ?>
								<strong class="advit-overview-countdown-empty"><?php esc_html_e( 'Set exam date', 'advit-ems' ); ?></strong>
							<?php endif; ?>
						</div>

						<div class="advit-overview-exam">
							<span class="advit-portal-eyebrow"><?php esc_html_e( 'MY EXAM', 'advit-ems' ); ?></span>
							<h2><?php echo esc_html( self::exam_type_label( (string) $row->exam_type ) ); ?></h2>
							<p>
								<?php esc_html_e( 'Destination:', 'advit-ems' ); ?>
								<strong><?php echo esc_html( $row->target_country ?: __( 'Not selected', 'advit-ems' ) ); ?></strong>
							</p>
							<?php if ( '' !== (string) ( $row->target_score ?? '' ) ) : ?>
								<strong class="advit-overview-target-score" aria-label="<?php esc_attr_e( 'Target score', 'advit-ems' ); ?>"><?php echo esc_html( (string) $row->target_score ); ?></strong>
							<?php endif; ?>
						</div>
					</div>

					<div class="advit-overview-card-row">
						<div class="advit-overview-info-card">
							<span class="advit-overview-icon" aria-hidden="true">
								<svg viewBox="0 0 24 24"><path d="m3 10 9-5 9 5-9 5-9-5Z"/><path d="M7 12v5c3 2 7 2 10 0v-5"/></svg>
							</span>
							<span class="advit-overview-label"><?php esc_html_e( 'Course', 'advit-ems' ); ?></span>
							<strong><?php echo esc_html( self::course( $row->course_slug ) ); ?></strong>
						</div>
						<div class="advit-overview-info-card">
							<span class="advit-overview-icon" aria-hidden="true">
								<svg viewBox="0 0 24 24"><rect x="4" y="5" width="16" height="16" rx="2"/><path d="M8 3v4M16 3v4M4 10h16M8 14h2M14 14h2M8 17h2M14 17h2"/></svg>
							</span>
							<span class="advit-overview-label"><?php esc_html_e( 'Batch', 'advit-ems' ); ?></span>
							<strong><?php echo esc_html( $row->batch_code ?: __( 'Not assigned', 'advit-ems' ) ); ?></strong>
						</div>
						<div class="advit-overview-info-card">
							<span class="advit-overview-icon" aria-hidden="true">
								<svg viewBox="0 0 24 24"><path d="M6 20V10M12 20V4M18 20v-7"/></svg>
							</span>
							<span class="advit-overview-label"><?php esc_html_e( 'Attendance', 'advit-ems' ); ?></span>
							<strong><?php echo esc_html( self::attendance( (int) $row->id ) . '%' ); ?></strong>
						</div>
						<div class="advit-overview-info-card">
							<span class="advit-overview-icon" aria-hidden="true">
								<svg viewBox="0 0 24 24"><rect x="4" y="5" width="16" height="16" rx="2"/><path d="M8 3v4M16 3v4M4 10h16"/></svg>
							</span>
							<span class="advit-overview-label"><?php esc_html_e( 'Exam Date', 'advit-ems' ); ?></span>
							<?php
							$exam_date_display = '' !== (string) ( $row->exam_date ?? '' )
								? DateTimeImmutable::createFromFormat( '!Y-m-d', (string) $row->exam_date, wp_timezone() )
								: false;
							?>
							<strong><?php echo esc_html( $exam_date_display instanceof DateTimeImmutable ? wp_date( 'M j, Y', $exam_date_display->getTimestamp(), wp_timezone() ) : __( 'Not set', 'advit-ems' ) ); ?></strong>
						</div>
					</div>
				</section>
				<?php Advit_Booking_Payments::render_student_reminders( $user ); ?>
				<div class="advit-portal-card" id="advit-dashboard-class-schedule"><h2><?php esc_html_e( 'My class schedule', 'advit-ems' ); ?></h2>
					<?php if ( ! $batch ) : ?>
						<p><?php esc_html_e( 'A class schedule has not been assigned yet. Please contact the ADVIT office.', 'advit-ems' ); ?></p>
					<?php else : ?>
						<p><strong><?php echo esc_html( (string) $batch->name ); ?></strong></p>
						<p><?php echo esc_html( (string) ( $batch->class_days ?: __( 'Days to be confirmed', 'advit-ems' ) ) ); ?>
							<?php if ( $batch->start_time && $batch->end_time ) : ?>
								· <?php echo esc_html( self::format_time( (string) $batch->start_time ) . ' – ' . self::format_time( (string) $batch->end_time ) ); ?>
							<?php else : ?>
								· <?php esc_html_e( 'Time to be confirmed', 'advit-ems' ); ?>
							<?php endif; ?>
						</p>
					<?php endif; ?>
				</div>
				<?php Advit_Class_Enrollment::render_student_requests( (int) $row->id ); ?>
				<div id="advit-dashboard-learning"><?php Advit_Learning::render_student_panel( (int) $row->id, (string) $row->batch_code, (string) $row->course_start_date, (string) $row->course_end_date, (string) $row->course_slug ); ?></div>
				<?php Advit_Leave_Requests::render_panel(); ?>
				<div class="advit-portal-card" id="advit-dashboard-fees"><h2><?php esc_html_e( 'My fee summary', 'advit-ems' ); ?></h2><div class="advit-portal-grid">
					<?php self::kpi( __( 'Total fee', 'advit-ems' ), self::money( $row->total_fee ) ); ?>
					<?php self::kpi( __( 'Paid', 'advit-ems' ), self::money( $row->total_paid ) ); ?>
					<?php if ( (float) $row->total_fee > (float) $row->total_paid ) : ?>
						<?php self::kpi( __( 'Remaining', 'advit-ems' ), self::money( (float) $row->total_fee - (float) $row->total_paid ) ); ?>
					<?php endif; ?>
				</div></div>
				<?php self::payment_history( (int) $row->id ); ?>
				<?php if ( class_exists( 'Advit_Testimonials' ) ) : ?>
					<?php Advit_Testimonials::render_student_form(); ?>
				<?php endif; ?>
				<?php if ( class_exists( 'Advit_Vouchers' ) ) : ?>
					<?php Advit_Vouchers::render_student_store(); ?>
				<?php endif; ?>
			<?php endif; ?>
			<?php if ( $row && ! $course_expired ) : ?>
				<?php Advit_Student_Abroad::render_student_dashboard( (int) $row->id ); ?>
			<?php endif; ?>
			<?php self::render_dashboard_guide( 'student' ); ?>
			<?php self::render_profile_panel( $user, $row ); ?>
			<?php self::render_password_change_panel(); ?>
				</main>
			</div>
		</section>
		<?php
		return (string) ob_get_clean();
	}

	public static function is_course_access_expired( string $course_end_date ): bool {
		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $course_end_date ) ) {
			return false;
		}
		$end_date = DateTimeImmutable::createFromFormat( '!Y-m-d', $course_end_date, wp_timezone() );
		return $end_date instanceof DateTimeImmutable
			&& $end_date->format( 'Y-m-d' ) === $course_end_date
			&& $course_end_date < current_time( 'Y-m-d' );
	}

	private static function admin_dashboard( string $role ): string {
		global $wpdb;
		$user = wp_get_current_user();
		$today = current_time( 'Y-m-d' );
		$student_count = 0;
		$inquiry_count = 0;
		$admissions_today = 0;
		$visits_today = 0;
		$daily_entries = 0;
		$daily_inquiries = 0;
		if ( ! in_array( $role, array( 'finance_admin', 'teacher' ), true ) ) {
			$student_count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}advit_students WHERE archived = 0 AND status = 'active' AND (remarks IS NULL OR remarks NOT LIKE '%DEMO DATA%')" );
			$inquiry_count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}advit_inquiries WHERE status = 'new'" );
			$admissions_today = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}advit_students WHERE archived = 0 AND status = 'active' AND admission_date = %s AND (remarks IS NULL OR remarks NOT LIKE '%DEMO DATA%')", $today ) );
			$visits_today = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}advit_frontdesk_visits WHERE visit_date = %s AND status IN ('scheduled','arrived')", $today ) );
			if ( in_array( $role, array( 'super_admin', 'reception' ), true ) ) {
				$daily_summary = $wpdb->get_row(
					$wpdb->prepare(
						"SELECT COUNT(*) AS total, SUM(CASE WHEN entry_type = 'inquiry' THEN 1 ELSE 0 END) AS inquiries
						FROM {$wpdb->prefix}advit_reception_daily_log WHERE entry_date = %s",
						$today
					)
				);
				if ( ! $daily_summary ) {
					error_log( 'ADVIT reception dashboard daily summary query failed: ' . $wpdb->last_error );
					wp_die( esc_html__( 'Today’s Reception summary could not be loaded.', 'advit-ems' ), '', array( 'response' => 500 ) );
				}
				$daily_entries = (int) $daily_summary->total;
				$daily_inquiries = (int) $daily_summary->inquiries;
			}
		}
		$title = array(
			'super_admin' => __( 'Super Admin Dashboard', 'advit-ems' ),
			'admin' => __( 'Company Admin Dashboard', 'advit-ems' ),
			'finance_admin' => __( 'Accounts Dashboard', 'advit-ems' ),
			'staff' => __( 'Staff Dashboard', 'advit-ems' ),
			'teacher' => __( 'Teacher Dashboard', 'advit-ems' ),
			'reception' => __( 'Reception Dashboard', 'advit-ems' ),
		)[ $role ];
		ob_start();
		?>
		<section class="advit-portal advit-portal-dashboard <?php echo in_array( $role, array( 'super_admin', 'reception', 'staff', 'teacher' ), true ) ? 'advit-dashboard-section-disclosures' : ''; ?>">
			<div class="advit-dashboard-shell">
				<?php self::render_dashboard_sidebar( $role, $user ); ?>
				<main class="advit-dashboard-main" id="advit-dashboard-overview">
			<header class="advit-portal-head"><div><span class="advit-portal-eyebrow"><?php echo esc_html( strtoupper( str_replace( '_', ' ', $role ) ) ); ?></span><h1><?php echo esc_html( $title ); ?></h1><p><?php echo esc_html( wp_date( 'l, F j, Y', current_time( 'timestamp' ) ) ); ?> · <?php esc_html_e( 'Live ADVIT records · Nepal time', 'advit-ems' ); ?></p></div><div class="advit-dashboard-head-actions"><?php self::render_notification_bell( $user, 'role-dashboard' ); ?></div></header>
			<?php self::render_workspace_switch( $role, $user ); ?>
			<?php Advit_Daily_Work_Reports::render_dashboard_panel( $role, $user ); ?>
			<?php if ( 'teacher' === $role ) : ?>
				<?php self::render_profile_panel( $user ); ?>
				<div id="advit-dashboard-learning"><?php Advit_Learning::render_staff_panel( true ); ?></div>
			<?php else : ?>
				<?php self::render_profile_panel( $user ); ?>
			<?php endif; ?>
			<?php self::render_password_change_panel(); ?>
			<?php self::render_dashboard_guide( $role ); ?>
			<?php Advit_Leave_Requests::render_panel(); ?>
			<?php if ( 'teacher' === $role ) : ?>
				<?php self::student_directory( false ); ?>
			<?php elseif ( 'finance_admin' === $role ) : ?>
				<?php self::finance_dashboard( false ); ?>
				<?php self::student_directory( false ); ?>
			<?php else : ?>
				<div class="advit-portal-grid">
					<?php self::kpi( __( 'Active students', 'advit-ems' ), (string) $student_count ); ?>
					<?php self::kpi( __( 'New inquiries', 'advit-ems' ), (string) $inquiry_count ); ?>
					<?php self::kpi( __( 'Admissions today', 'advit-ems' ), (string) $admissions_today ); ?>
					<?php self::kpi( __( 'Expected visits today', 'advit-ems' ), (string) $visits_today ); ?>
					<?php if ( in_array( $role, array( 'super_admin', 'reception' ), true ) ) : ?>
						<?php self::kpi( __( 'Reception entries today', 'advit-ems' ), (string) $daily_entries ); ?>
						<?php self::kpi( __( 'New inquiries today', 'advit-ems' ), (string) $daily_inquiries ); ?>
					<?php endif; ?>
				</div>
				<?php self::student_directory( 'super_admin' === $role ); ?>
				<?php if ( in_array( $role, array( 'super_admin', 'admin' ), true ) ) : ?>
					<section>
					<?php self::finance_dashboard( 'super_admin' === $role ); ?>
					</section>
				<?php endif; ?>
			<?php endif; ?>
			<?php if ( in_array( $role, array( 'super_admin', 'admin', 'reception' ), true ) ) : ?>
				<?php Advit_Class_Enrollment::render_review_panel(); ?>
			<?php endif; ?>
			<?php if ( 'teacher' !== $role && advit_user_can( 'learning', 'view' ) ) : ?>
				<div id="advit-dashboard-learning"><?php Advit_Learning::render_staff_panel(); ?></div>
			<?php endif; ?>
			<?php if ( in_array( $role, array( 'super_admin', 'admin', 'finance_admin', 'staff', 'teacher', 'reception' ), true ) ) : ?>
				<div id="advit-dashboard-classes"><?php self::class_schedule_table( 'teacher' !== $role && advit_user_can( 'courses', 'add' ) ); ?></div>
			<?php endif; ?>
			<?php if ( in_array( $role, array( 'super_admin', 'admin', 'finance_admin', 'reception' ), true ) ) : ?>
				<div id="advit-dashboard-frontdesk"><?php self::frontdesk_visits( advit_user_can( 'inquiries', 'add' ) ); ?></div>
			<?php endif; ?>
			<?php if ( in_array( $role, array( 'super_admin', 'reception' ), true ) ) : ?>
				<?php Advit_Reception_Inquiries::render_panel(); ?>
				<?php Advit_Reception_Workspace::render_daily_register(); ?>
				<?php Advit_Bookings::render_reception_panel(); ?>
				<?php Advit_Event_Bookings::render_reception_panel(); ?>
				<?php Advit_Reception_Workspace::render_messages_panel(); ?>
				<?php Advit_Staff_Attendance::render_panel(); ?>
				<?php Advit_Attendance::render_reception_report(); ?>
			<?php endif; ?>
			<?php if ( 'super_admin' === $role ) : ?>
				<?php Advit_Staff_Payroll::render_panel(); ?>
			<?php endif; ?>
			<?php if ( 'super_admin' === $role ) : ?>
				<div class="advit-portal-card" id="advit-dashboard-platform"><h2><?php esc_html_e( 'Platform management', 'advit-ems' ); ?></h2><div class="advit-portal-links"><a href="<?php echo esc_url( admin_url( 'admin.php?page=advit-ems-website' ) ); ?>"><?php esc_html_e( 'Website content and branding', 'advit-ems' ); ?></a><a href="<?php echo esc_url( admin_url( 'admin.php?page=advit-ems-permissions' ) ); ?>"><?php esc_html_e( 'Roles and permissions', 'advit-ems' ); ?></a><a href="<?php echo esc_url( admin_url( 'admin.php?page=advit-student-approvals' ) ); ?>"><?php esc_html_e( 'Student approvals', 'advit-ems' ); ?></a></div></div>
				<?php Advit_Student_Abroad::render_admin_panel(); ?>
			<?php endif; ?>
				</main>
			</div>
		</section>
		<?php
		return (string) ob_get_clean();
	}

	private static function is_teacher_view( WP_User $user ): bool {
		$roles = (array) $user->roles;
		if ( self::has_staff_teacher_roles( $user ) ) {
			$requested_view = isset( $_GET['dashboard_view'] ) && is_string( $_GET['dashboard_view'] )
				? sanitize_key( wp_unslash( $_GET['dashboard_view'] ) )
				: '';
			return 'teacher' === $requested_view;
		}
		if ( in_array( 'advit_teacher', $roles, true ) && ! current_user_can( 'manage_options' ) && ! in_array( 'advit_super_admin', $roles, true ) ) {
			return true;
		}
		return false;
	}

	private static function render_workspace_switch( string $role, WP_User $user ): void {
		if ( ! self::has_staff_teacher_roles( $user ) ) {
			return;
		}
		$base_url = remove_query_arg( 'dashboard_view', get_permalink() ?: home_url( '/' ) );
		$teacher_url = add_query_arg( 'dashboard_view', 'teacher', $base_url );
		$staff_url = add_query_arg( 'dashboard_view', 'staff', $base_url );
		?>
		<nav class="advit-portal-card advit-workspace-switch" aria-label="<?php esc_attr_e( 'Workspace view', 'advit-ems' ); ?>">
			<strong><?php esc_html_e( 'Switch workspace', 'advit-ems' ); ?></strong>
			<a class="advit-portal-button" href="<?php echo esc_url( $staff_url ); ?>" <?php echo 'staff' === $role ? 'aria-current="page"' : ''; ?>><?php esc_html_e( 'Staff workspace', 'advit-ems' ); ?></a>
			<a class="advit-portal-button" href="<?php echo esc_url( $teacher_url ); ?>" <?php echo 'teacher' === $role ? 'aria-current="page"' : ''; ?>><?php esc_html_e( 'Teacher workspace', 'advit-ems' ); ?></a>
		</nav>
		<?php
	}

	private static function has_staff_teacher_roles( WP_User $user ): bool {
		$roles = (array) $user->roles;
		return in_array( 'advit_staff_admin', $roles, true )
			&& in_array( 'advit_teacher', $roles, true );
	}

	private static function render_dashboard_sidebar( string $role, WP_User $user, ?object $student = null ): void {
		$is_student = 'student' === $role;
		$section_counts = array();
		if ( in_array( $role, array( 'super_admin', 'reception' ), true ) ) {
			global $wpdb;
			$recipient_id = 'super_admin' === $role ? 0 : (int) $user->ID;
			$counts = array(
				'inquiries' => $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}advit_reception_inquiries WHERE archived = 0 AND status = 'new'" ),
				'public_bookings' => $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}advit_frontdesk_visits WHERE booking_source = 'public' AND status = 'pending'" ),
				'event_bookings' => $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}advit_event_bookings WHERE status = 'pending'" ),
				'messages' => $wpdb->get_var(
					$wpdb->prepare(
						"SELECT COUNT(*) FROM {$wpdb->prefix}advit_reception_messages WHERE is_read = 0 AND recipient_id = %d",
						$recipient_id
					)
				),
			);
			foreach ( $counts as $group => $count ) {
				if ( null === $count ) {
					error_log( 'ADVIT dashboard navigation count query failed for ' . $group . ': ' . $wpdb->last_error );
					continue;
				}
				$section_counts[ $group ] = (int) $count;
			}
		}
		$role_labels = array(
			'student' => __( 'Student portal', 'advit-ems' ),
			'super_admin' => __( 'Administration', 'advit-ems' ),
			'admin' => __( 'Company admin', 'advit-ems' ),
			'finance_admin' => __( 'Accounts', 'advit-ems' ),
			'staff' => __( 'Staff workspace', 'advit-ems' ),
			'teacher' => __( 'Teacher workspace', 'advit-ems' ),
			'reception' => __( 'Reception', 'advit-ems' ),
		);
		$items = 'teacher' === $role
			? array(
				array( 'url' => '#advit-teacher-overview', 'label' => __( 'Overview', 'advit-ems' ) ),
				array( 'url' => '#advit-dashboard-classes', 'label' => __( 'My classes', 'advit-ems' ) ),
				array( 'url' => '#advit-student-details', 'label' => __( 'Students', 'advit-ems' ) ),
				array( 'url' => '#advit-learning-tasks', 'label' => __( 'Assignments & tasks', 'advit-ems' ) ),
				array( 'url' => '#advit-learning-upload-material', 'label' => __( 'Study materials', 'advit-ems' ) ),
				array( 'url' => '#advit-teacher-attendance', 'label' => __( 'Attendance', 'advit-ems' ) ),
				array( 'url' => '#advit-learning-calendar', 'label' => __( 'Learning calendar', 'advit-ems' ) ),
				array( 'url' => '#advit-dashboard-profile', 'label' => __( 'My profile', 'advit-ems' ) ),
			)
			: ( $is_student
				? array(
					array( 'url' => '#advit-dashboard-overview', 'label' => __( 'Overview', 'advit-ems' ) ),
				)
				: array(
					array( 'url' => '#advit-dashboard-overview', 'label' => __( 'Overview', 'advit-ems' ) ),
					array( 'url' => '#advit-dashboard-profile', 'label' => __( 'My profile', 'advit-ems' ) ),
					array( 'url' => '#advit-dashboard-guide', 'label' => __( 'Dashboard guide', 'advit-ems' ) ),
				) );

		if ( $is_student ) {
			if ( $student ) {
				$course_expired = self::is_course_access_expired( (string) ( $student->course_end_date ?? '' ) );
				$student_has_access = 'paid' !== (string) ( $student->billing_mode ?? 'free' )
					|| ( (float) $student->total_fee > 0 && (float) $student->total_paid >= (float) $student->total_fee );
				if ( ! $course_expired && $student_has_access ) {
					$items[] = array( 'url' => '#advit-dashboard-class-schedule', 'label' => __( 'Class schedule', 'advit-ems' ) );
					$items[] = array( 'url' => '#advit-dashboard-learning', 'label' => __( 'Learning', 'advit-ems' ) );
					$items[] = array( 'url' => '#advit-dashboard-leaves', 'label' => __( 'Leave calendar', 'advit-ems' ) );
				}
				if ( ! $course_expired ) {
					$items[] = array( 'url' => '#advit-dashboard-fees', 'label' => __( 'Payments', 'advit-ems' ) );
					$items[] = array( 'url' => '#advit-abroad-applications', 'label' => __( 'Study abroad applications', 'advit-ems' ) );
					$items[] = array( 'url' => '#advit-abroad-universities', 'label' => __( 'Universities', 'advit-ems' ) );
					$items[] = array( 'url' => '#advit-abroad-documents', 'label' => __( 'Application documents', 'advit-ems' ) );
					$items[] = array( 'url' => '#advit-abroad-counselling', 'label' => __( 'Counselling', 'advit-ems' ) );
					$items[] = array( 'url' => '#advit-abroad-events', 'label' => __( 'Events & resources', 'advit-ems' ) );
				} elseif ( 'paid' === (string) ( $student->billing_mode ?? 'free' ) && (float) $student->total_fee > (float) $student->total_paid ) {
					$items[] = array( 'url' => '#advit-dashboard-fees', 'label' => __( 'Payments', 'advit-ems' ) );
				}
				$items[] = array( 'url' => '#advit-dashboard-notifications', 'label' => __( 'Notifications', 'advit-ems' ) );
			}
			$items[] = array( 'url' => '#advit-dashboard-guide', 'label' => __( 'Dashboard guide', 'advit-ems' ) );
			$items[] = array( 'url' => '#advit-dashboard-profile', 'label' => __( 'My profile', 'advit-ems' ) );
		} elseif ( 'teacher' !== $role ) {
			if ( in_array( $role, array( 'reception', 'staff', 'finance_admin', 'admin', 'super_admin' ), true ) ) {
				$items[] = array( 'url' => '#advit-dashboard-leaves', 'label' => __( 'Leave calendar', 'advit-ems' ) );
			}
			if ( advit_user_can( 'students', 'view' ) ) {
				$items[] = array( 'url' => '#advit-student-details', 'label' => __( 'Students', 'advit-ems' ) );
			}
			if ( advit_user_can( 'learning', 'view' ) ) {
				$items[] = array( 'url' => '#advit-dashboard-learning', 'label' => __( 'Learning & calendar', 'advit-ems' ) );
			}
			if ( in_array( $role, array( 'super_admin', 'admin', 'finance_admin', 'staff', 'teacher', 'reception' ), true ) ) {
				$items[] = array( 'url' => '#advit-dashboard-classes', 'label' => __( 'Class schedule', 'advit-ems' ) );
			}
			if ( in_array( $role, array( 'super_admin', 'admin', 'finance_admin' ), true ) ) {
				$items[] = array( 'url' => '#advit-dashboard-finance', 'label' => __( 'Finance', 'advit-ems' ) );
			}
			if ( in_array( $role, array( 'super_admin', 'admin', 'finance_admin', 'reception' ), true ) ) {
				$items[] = array( 'url' => '#advit-dashboard-frontdesk', 'label' => __( 'Front desk', 'advit-ems' ) );
			}
			if ( in_array( $role, array( 'super_admin', 'reception' ), true ) ) {
				$items[] = array( 'url' => '#advit-dashboard-inquiries', 'label' => 'reception' === $role ? __( 'Admission CRM', 'advit-ems' ) : __( 'Student inquiries', 'advit-ems' ), 'count_group' => 'inquiries' );
				$items[] = array( 'url' => '#advit-crm-pipeline-title', 'label' => __( 'Application tracking', 'advit-ems' ) );
				$items[] = array( 'url' => '#advit-crm-followup-report', 'label' => __( 'Follow-up schedule', 'advit-ems' ) );
				$items[] = array( 'url' => '#advit-dashboard-daily-register', 'label' => __( 'Daily register', 'advit-ems' ) );
				$items[] = array( 'url' => '#advit-dashboard-public-bookings', 'label' => __( 'Visitor bookings', 'advit-ems' ), 'count_group' => 'public_bookings' );
				$items[] = array( 'url' => '#advit-dashboard-event-bookings', 'label' => __( 'Event date requests', 'advit-ems' ), 'count_group' => 'event_bookings' );
				$items[] = array( 'url' => '#advit-dashboard-messages', 'label' => __( 'Reception messages', 'advit-ems' ), 'count_group' => 'messages' );
				$items[] = array( 'url' => '#advit-dashboard-attendance', 'label' => __( 'Staff attendance', 'advit-ems' ) );
			}
			if ( 'super_admin' === $role ) {
				$items[] = array( 'url' => '#advit-dashboard-payroll', 'label' => __( 'Salary & payroll', 'advit-ems' ) );
				$items[] = array( 'url' => '#advit-dashboard-abroad-admin', 'label' => __( 'Study abroad', 'advit-ems' ) );
				$items[] = array( 'url' => admin_url( 'admin.php?page=advit-ems-website' ), 'label' => __( 'Website settings', 'advit-ems' ) );
				$items[] = array( 'url' => admin_url( 'admin.php?page=advit-student-approvals' ), 'label' => __( 'Student approvals', 'advit-ems' ) );
			}
		}
		$items[] = array( 'url' => '#advit-dashboard-password', 'label' => $is_student ? __( 'Settings', 'advit-ems' ) : __( 'Password & security', 'advit-ems' ) );

		$image = self::profile_photo_url( $user, $student );
		$address = trim(
			$student
				? (string) ( $student->address ?? '' )
				: (string) get_user_meta( $user->ID, 'advit_address', true )
		);
		?>
		<aside class="advit-dashboard-sidebar" aria-label="<?php esc_attr_e( 'Dashboard navigation', 'advit-ems' ); ?>">
			<a class="advit-dashboard-brand" href="<?php echo esc_url( home_url( '/' ) ); ?>">
				<strong>ADVIT</strong>
				<span><?php esc_html_e( 'Global Education', 'advit-ems' ); ?></span>
				<small><?php echo esc_html( $role_labels[ $role ] ?? __( 'Dashboard', 'advit-ems' ) ); ?></small>
			</a>
			<div class="advit-dashboard-user">
				<div class="advit-dashboard-user-avatar-wrap">
					<div class="advit-dashboard-user-avatar">
						<img data-profile-photo-preview <?php if ( $image ) : ?>src="<?php echo esc_url( $image ); ?>"<?php endif; ?> alt="<?php echo esc_attr( sprintf( __( '%s profile photo', 'advit-ems' ), $user->display_name ) ); ?>" <?php echo $image ? '' : 'hidden'; ?>>
						<span data-profile-photo-fallback <?php echo $image ? 'hidden' : ''; ?>><?php echo esc_html( strtoupper( substr( $user->display_name, 0, 1 ) ) ); ?></span>
					</div>
				</div>
				<div class="advit-dashboard-user-details">
					<strong><?php echo esc_html( $user->display_name ); ?></strong>
					<?php if ( $is_student && $student && '' !== (string) ( $student->student_code ?? '' ) ) : ?>
						<small class="advit-dashboard-user-code"><?php esc_html_e( 'Student Code:', 'advit-ems' ); ?> <?php echo esc_html( (string) $student->student_code ); ?></small>
					<?php endif; ?>
					<?php if ( '' !== $address ) : ?>
						<small class="advit-dashboard-user-address" title="<?php echo esc_attr( $address ); ?>"><?php echo esc_html( $address ); ?></small>
					<?php endif; ?>
					<small class="advit-dashboard-user-role"><?php echo esc_html( $role_labels[ $role ] ?? __( 'Dashboard', 'advit-ems' ) ); ?></small>
				</div>
			</div>
			<nav class="advit-dashboard-nav">
				<span class="advit-dashboard-nav-heading"><?php esc_html_e( 'MENU', 'advit-ems' ); ?></span>
				<?php foreach ( $items as $index => $item ) : ?>
					<?php if ( '#advit-dashboard-password' === $item['url'] ) : ?>
						<button type="button" class="advit-dashboard-password-toggle" data-advit-dashboard-password-toggle aria-controls="advit-dashboard-password" aria-expanded="false">
							<span class="advit-dashboard-nav-mark" aria-hidden="true"></span>
							<span><?php echo esc_html( $item['label'] ); ?></span>
							<span class="advit-dashboard-nav-toggle-icon" data-advit-toggle-icon aria-hidden="true">+</span>
						</button>
					<?php else : ?>
						<a class="<?php echo 0 === $index ? 'is-active' : ''; ?>" href="<?php echo esc_url( $item['url'] ); ?>" <?php echo isset( $item['count_group'] ) && 'messages' === $item['count_group'] ? 'data-advit-message-nav' : ''; ?>>
							<span class="advit-dashboard-nav-mark" aria-hidden="true"></span>
							<?php echo esc_html( $item['label'] ); ?>
							<?php $section_count = isset( $item['count_group'] ) ? (int) ( $section_counts[ $item['count_group'] ] ?? 0 ) : 0; ?>
							<?php if ( isset( $item['count_group'] ) && 'messages' === $item['count_group'] ) : ?>
								<span class="advit-dashboard-nav-count" data-advit-live-message-count <?php echo $section_count > 0 ? '' : 'hidden'; ?>><?php echo $section_count > 0 ? esc_html( (string) ( $section_count > 99 ? '99+' : $section_count ) ) : ''; ?></span>
							<?php elseif ( $section_count > 0 ) : ?>
								<span class="advit-dashboard-nav-count"><?php echo esc_html( (string) ( $section_count > 99 ? '99+' : $section_count ) ); ?></span>
							<?php endif; ?>
						</a>
					<?php endif; ?>
				<?php endforeach; ?>
			</nav>
			<a class="advit-dashboard-signout" href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>">
				<?php esc_html_e( 'Sign out', 'advit-ems' ); ?>
			</a>
		</aside>
		<?php
	}

	private static function render_notification_bell( WP_User $user, string $dashboard_slug = 'student-dashboard' ): void {
		global $wpdb;
		$table = $wpdb->prefix . 'advit_notifications';
		$notifications = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id, title, message, link, type, is_read, created_at FROM {$table} WHERE user_id = %d ORDER BY created_at DESC, id DESC LIMIT 20",
				(int) $user->ID
			)
		);
		$unread = (int) $wpdb->get_var(
			$wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE user_id = %d AND is_read = 0", (int) $user->ID )
		);
		?>
		<details class="advit-dashboard-notifications" id="advit-dashboard-notifications">
			<summary aria-label="<?php echo esc_attr( sprintf( __( 'Notifications, %d unread', 'advit-ems' ), $unread ) ); ?>" data-advit-notification-label="<?php echo esc_attr( __( 'Notifications, %d unread', 'advit-ems' ) ); ?>">
				<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
				<span class="advit-dashboard-notification-count" <?php echo $unread > 0 ? '' : 'hidden'; ?>><?php echo $unread > 0 ? esc_html( (string) ( $unread > 99 ? '99+' : $unread ) ) : ''; ?></span>
			</summary>
			<div class="advit-dashboard-notification-panel">
				<div class="advit-dashboard-notification-head">
					<strong><?php esc_html_e( 'Notifications', 'advit-ems' ); ?></strong>
					<?php if ( ! empty( $notifications ) ) : ?>
						<div class="advit-dashboard-notification-actions">
							<?php if ( $unread > 0 ) : ?>
								<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
									<?php wp_nonce_field( 'advit_portal_mark_notifications_read' ); ?>
									<input type="hidden" name="action" value="advit_portal_mark_notifications_read">
									<button type="submit"><?php esc_html_e( 'Mark all read', 'advit-ems' ); ?></button>
								</form>
							<?php endif; ?>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return window.confirm('<?php echo esc_js( __( 'Clear all notifications?', 'advit-ems' ) ); ?>');">
								<?php wp_nonce_field( 'advit_portal_clear_notifications' ); ?>
								<input type="hidden" name="action" value="advit_portal_clear_notifications">
								<button type="submit" class="is-danger"><?php esc_html_e( 'Clear all', 'advit-ems' ); ?></button>
							</form>
						</div>
					<?php endif; ?>
				</div>
				<?php if ( empty( $notifications ) ) : ?>
					<p class="advit-dashboard-notification-empty"><?php esc_html_e( 'You have no notifications yet.', 'advit-ems' ); ?></p>
				<?php else : ?>
					<ul>
						<?php foreach ( $notifications as $notification ) : ?>
							<li class="<?php echo $notification->is_read ? '' : 'is-unread'; ?>">
								<a href="<?php echo esc_url( $notification->link ? home_url( '/' . ltrim( (string) $notification->link, '/' ) ) : home_url( '/' . trim( $dashboard_slug, '/' ) . '/' ) ); ?>">
									<strong><?php echo esc_html( (string) $notification->title ); ?></strong>
									<span><?php echo esc_html( (string) $notification->message ); ?></span>
									<small><?php echo esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), strtotime( (string) $notification->created_at ), wp_timezone() ) ); ?></small>
								</a>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			</div>
		</details>
		<?php
	}

	public static function handle_mark_notifications_read(): void {
		if ( ! is_user_logged_in() ) {
			wp_die( esc_html__( 'Sign in to manage notifications.', 'advit-ems' ), '', array( 'response' => 401 ) );
		}
		check_admin_referer( 'advit_portal_mark_notifications_read' );
		global $wpdb;
		$updated = $wpdb->update(
			$wpdb->prefix . 'advit_notifications',
			array( 'is_read' => 1 ),
			array( 'user_id' => get_current_user_id(), 'is_read' => 0 ),
			array( '%d' ),
			array( '%d', '%d' )
		);
		if ( false === $updated ) {
			error_log( 'ADVIT dashboard notification read-state update failed: ' . $wpdb->last_error );
			wp_die( esc_html__( 'Notifications could not be marked as read. Please try again.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		$is_student = in_array( 'advit_student', (array) wp_get_current_user()->roles, true );
		$dashboard = get_page_by_path( $is_student ? 'student-dashboard' : 'role-dashboard' );
		$fallback = home_url( $is_student ? '/student-dashboard/' : '/role-dashboard/' );
		wp_safe_redirect( $dashboard ? get_permalink( $dashboard ) : $fallback );
		exit;
	}

	public static function handle_clear_notifications(): void {
		if ( ! is_user_logged_in() ) {
			wp_die( esc_html__( 'Sign in to manage notifications.', 'advit-ems' ), '', array( 'response' => 401 ) );
		}
		check_admin_referer( 'advit_portal_clear_notifications' );
		global $wpdb;
		$deleted = $wpdb->delete(
			$wpdb->prefix . 'advit_notifications',
			array( 'user_id' => get_current_user_id() ),
			array( '%d' )
		);
		if ( false === $deleted ) {
			error_log( 'ADVIT dashboard notification clear failed: ' . $wpdb->last_error );
			wp_die( esc_html__( 'Notifications could not be cleared. Please try again.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		$is_student = in_array( 'advit_student', (array) wp_get_current_user()->roles, true );
		$dashboard = get_page_by_path( $is_student ? 'student-dashboard' : 'role-dashboard' );
		$fallback = home_url( $is_student ? '/student-dashboard/' : '/role-dashboard/' );
		wp_safe_redirect( $dashboard ? get_permalink( $dashboard ) : $fallback );
		exit;
	}

	private static function render_profile_panel( WP_User $user, ?object $student = null ): void {
		$full_name = $student ? (string) $student->full_name : $user->display_name;
		$phone = $student ? (string) $student->phone : (string) get_user_meta( $user->ID, 'advit_phone', true );
		$address = $student ? (string) $student->address : (string) get_user_meta( $user->ID, 'advit_address', true );
		$exam_date = $student ? (string) ( $student->exam_date ?? '' ) : '';
		$status = isset( $_GET['advit_profile_status'] ) && is_string( $_GET['advit_profile_status'] )
			? sanitize_key( wp_unslash( $_GET['advit_profile_status'] ) )
			: '';
		$photo_status = isset( $_GET['advit_profile_photo'] ) && is_string( $_GET['advit_profile_photo'] )
			? sanitize_key( wp_unslash( $_GET['advit_profile_photo'] ) )
			: '';
		$profile_open = in_array( $status, array( 'updated', 'phone_pending', 'error', 'invalid' ), true )
			|| in_array( $photo_status, array( 'uploaded', 'too_large' ), true );
		$profile_content_id = 'advit-dashboard-profile-content-' . (int) $user->ID;
		?>
		<section class="advit-portal-card advit-dashboard-profile-card" id="advit-dashboard-profile">
			<div class="advit-dashboard-profile-disclosure" data-advit-dashboard-profile-disclosure>
				<button type="button" class="advit-dashboard-profile-heading advit-dashboard-profile-toggle" aria-controls="<?php echo esc_attr( $profile_content_id ); ?>" aria-expanded="<?php echo $profile_open ? 'true' : 'false'; ?>">
					<span><?php esc_html_e( 'My Profile', 'advit-ems' ); ?></span>
					<span class="advit-profile-photo-toggle-icon" data-advit-dashboard-profile-icon aria-hidden="true"><?php echo $profile_open ? '−' : '+'; ?></span>
				</button>
			<div class="advit-dashboard-profile-content" id="<?php echo esc_attr( $profile_content_id ); ?>" <?php echo $profile_open ? '' : 'hidden'; ?>>
			<p><?php esc_html_e( 'Keep your contact details up to date. Your email address is managed separately and cannot be changed here.', 'advit-ems' ); ?></p>
			<?php if ( 'updated' === $status ) : ?>
				<p class="advit-profile-save-notice is-success" role="status"><?php esc_html_e( 'Your profile was updated successfully.', 'advit-ems' ); ?></p>
			<?php elseif ( 'phone_pending' === $status ) : ?>
				<p class="advit-profile-save-notice is-warning" role="status"><?php esc_html_e( 'Name and address were updated. The new phone number is pending Super Admin verification and has not replaced the current number yet.', 'advit-ems' ); ?></p>
			<?php elseif ( 'error' === $status ) : ?>
				<p class="advit-profile-save-notice is-error" role="alert"><?php esc_html_e( 'Your profile could not be updated. Please try again or contact the site administrator.', 'advit-ems' ); ?></p>
			<?php elseif ( 'invalid' === $status ) : ?>
				<p class="advit-profile-save-notice is-error" role="alert"><?php esc_html_e( 'Enter a valid name, phone number, and address before saving.', 'advit-ems' ); ?></p>
			<?php endif; ?>
			<?php if ( ! in_array( 'advit_student', (array) $user->roles, true ) || $student ) : ?>
				<?php self::render_profile_photo_form( $user, $student ); ?>
			<?php endif; ?>
			<form class="advit-portal-form advit-dashboard-profile-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php wp_nonce_field( 'advit_portal_save_profile', 'advit_profile_nonce' ); ?>
				<input type="hidden" name="action" value="advit_portal_save_profile">
				<label for="advit-profile-full-name"><?php esc_html_e( 'Full Name', 'advit-ems' ); ?><input id="advit-profile-full-name" name="full_name" type="text" maxlength="160" value="<?php echo esc_attr( $full_name ); ?>" required></label>
				<label for="advit-profile-email"><?php esc_html_e( 'Email (cannot be changed here)', 'advit-ems' ); ?><input id="advit-profile-email" type="email" value="<?php echo esc_attr( $user->user_email ); ?>" readonly aria-readonly="true"></label>
				<label for="advit-profile-phone"><?php esc_html_e( 'Phone Number', 'advit-ems' ); ?><input id="advit-profile-phone" name="phone" type="tel" maxlength="40" value="<?php echo esc_attr( $phone ); ?>"></label>
				<label class="advit-dashboard-profile-address" for="advit-profile-address"><?php esc_html_e( 'Address', 'advit-ems' ); ?><textarea id="advit-profile-address" name="address" rows="3" maxlength="1000"><?php echo esc_textarea( $address ); ?></textarea></label>
				<?php if ( $student ) : ?>
					<label for="advit-profile-exam-date"><?php esc_html_e( 'My Exam Date', 'advit-ems' ); ?><input id="advit-profile-exam-date" name="exam_date" type="date" value="<?php echo esc_attr( $exam_date ); ?>"></label>
				<?php endif; ?>
				<button class="advit-portal-button" type="submit"><?php esc_html_e( 'Update Profile', 'advit-ems' ); ?></button>
			</form>
			<div class="advit-profile-contact-summary" aria-live="polite">
				<strong><?php esc_html_e( 'Saved profile name', 'advit-ems' ); ?></strong>
				<span><?php echo esc_html( $full_name ); ?></span>
				<strong><?php esc_html_e( 'Saved address', 'advit-ems' ); ?></strong>
				<span><?php echo esc_html( $address ?: __( 'No address added yet.', 'advit-ems' ) ); ?></span>
			</div>
			</div>
			</div>
		</section>
		<?php
	}

	private static function render_password_change_panel(): void {
		$status = isset( $_GET['advit_password_status'] ) && is_string( $_GET['advit_password_status'] )
			? sanitize_key( wp_unslash( $_GET['advit_password_status'] ) )
			: '';
		?>
		<section class="advit-portal-card" id="advit-dashboard-password" data-advit-password-panel <?php echo '' === $status ? 'hidden' : ''; ?>>
			<h2><?php esc_html_e( 'Password & security', 'advit-ems' ); ?></h2>
			<?php if ( 'success' === $status ) : ?>
				<div class="advit-portal-toast" role="status" aria-live="polite" data-advit-toast><?php esc_html_e( 'Password changed successfully.', 'advit-ems' ); ?></div>
			<?php elseif ( 'incorrect' === $status ) : ?>
				<div class="advit-role-login-error" role="alert"><?php esc_html_e( 'Current password is incorrect. Please try again.', 'advit-ems' ); ?></div>
			<?php elseif ( 'mismatch' === $status ) : ?>
				<div class="advit-role-login-error" role="alert"><?php esc_html_e( 'The new password entries do not match.', 'advit-ems' ); ?></div>
			<?php elseif ( 'weak' === $status ) : ?>
				<div class="advit-role-login-error" role="alert"><?php esc_html_e( 'Use a new password with at least 12 characters.', 'advit-ems' ); ?></div>
			<?php endif; ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="advit-portal-form">
				<?php wp_nonce_field( 'advit_portal_change_password', 'advit_change_password_nonce' ); ?>
				<input type="hidden" name="action" value="advit_portal_change_password">
				<label><?php esc_html_e( 'Current password', 'advit-ems' ); ?><input type="password" name="current_password" autocomplete="current-password" required></label>
				<label><?php esc_html_e( 'New password', 'advit-ems' ); ?><input type="password" name="new_password" minlength="12" autocomplete="new-password" required></label>
				<label><?php esc_html_e( 'Confirm new password', 'advit-ems' ); ?><input type="password" name="confirm_password" minlength="12" autocomplete="new-password" required></label>
				<button class="advit-portal-button" type="submit"><?php esc_html_e( 'Change password', 'advit-ems' ); ?></button>
			</form>
		</section>
		<?php
	}

	public static function handle_change_password(): void {
		if ( ! is_user_logged_in() ) {
			wp_die( esc_html__( 'Sign in to change your password.', 'advit-ems' ), '', array( 'response' => 401 ) );
		}
		check_admin_referer( 'advit_portal_change_password', 'advit_change_password_nonce' );

		$user = wp_get_current_user();
		$current_password = isset( $_POST['current_password'] ) && is_string( $_POST['current_password'] ) ? wp_unslash( $_POST['current_password'] ) : '';
		$new_password = isset( $_POST['new_password'] ) && is_string( $_POST['new_password'] ) ? wp_unslash( $_POST['new_password'] ) : '';
		$confirm_password = isset( $_POST['confirm_password'] ) && is_string( $_POST['confirm_password'] ) ? wp_unslash( $_POST['confirm_password'] ) : '';
		$status = 'success';

		if ( ! wp_check_password( $current_password, $user->user_pass, $user->ID ) ) {
			$status = 'incorrect';
		} elseif ( strlen( $new_password ) < 12 || strlen( $new_password ) > 4096 ) {
			$status = 'weak';
		} elseif ( $new_password !== $confirm_password ) {
			$status = 'mismatch';
		} else {
			wp_set_password( $new_password, $user->ID );
			wp_set_current_user( $user->ID );
			wp_set_auth_cookie( $user->ID, false, is_ssl() );
			advit_audit( 'portal_password_changed', 'accounts', $user->ID );
		}

		$redirect = self::dashboard_page_url( $user ) ?: home_url( '/' );
		wp_safe_redirect( add_query_arg( 'advit_password_status', $status, $redirect ) . '#advit-dashboard-password' );
		exit;
	}

	private static function profile_photo_url( WP_User $user, ?object $student = null ): string {
		$attachment_id = $student
			? (int) ( $student->profile_picture ?? 0 )
			: (int) get_user_meta( $user->ID, 'advit_profile_photo_id', true );
		return $attachment_id ? (string) ( wp_get_attachment_image_url( $attachment_id, 'thumbnail' ) ?: '' ) : '';
	}

	private static function render_profile_photo_form( WP_User $user, ?object $student = null ): void {
		$max_size = self::profile_photo_max_size();
		$image = self::profile_photo_url( $user, $student );
		$panel_id = 'advit-profile-photo-content-' . (int) $user->ID;
		?>
		<form class="advit-profile-photo-form" method="post" enctype="multipart/form-data" action="<?php echo esc_url( add_query_arg( 'action', 'advit_portal_upload_profile_photo', admin_url( 'admin-post.php' ) ) ); ?>">
			<?php wp_nonce_field( 'advit_portal_upload_profile_photo', 'advit_profile_photo_nonce' ); ?>
			<input type="hidden" name="action" value="advit_portal_upload_profile_photo">
			<button type="button" class="advit-profile-photo-toggle" data-advit-profile-photo-toggle aria-controls="<?php echo esc_attr( $panel_id ); ?>" aria-expanded="false">
				<span class="advit-profile-photo-toggle-label"><?php esc_html_e( 'Profile Photo', 'advit-ems' ); ?></span>
				<span class="advit-profile-photo-toggle-icon" data-advit-profile-photo-icon aria-hidden="true">+</span>
			</button>
			<div class="advit-profile-photo-content" id="<?php echo esc_attr( $panel_id ); ?>" hidden>
				<div class="advit-dashboard-user-avatar advit-profile-photo-preview">
					<img data-profile-photo-preview <?php if ( $image ) : ?>src="<?php echo esc_url( $image ); ?>"<?php endif; ?> alt="<?php echo esc_attr( sprintf( __( '%s profile photo', 'advit-ems' ), $user->display_name ) ); ?>" <?php echo $image ? '' : 'hidden'; ?>>
					<span data-profile-photo-fallback <?php echo $image ? 'hidden' : ''; ?>><?php echo esc_html( strtoupper( substr( $user->display_name, 0, 1 ) ) ); ?></span>
				</div>
				<div class="advit-profile-photo-actions">
					<label class="advit-profile-change-control">
						<?php esc_html_e( 'Choose a photo', 'advit-ems' ); ?>
						<input type="file" name="profile_photo" accept="image/jpeg,image/png,image/webp" data-profile-photo-input data-max-bytes="<?php echo esc_attr( (string) $max_size ); ?>" data-max-size="<?php echo esc_attr( size_format( $max_size ) ); ?>" <?php disabled( $max_size < 1 ); ?> aria-label="<?php esc_attr_e( 'Choose a new profile photo', 'advit-ems' ); ?>">
					</label>
					<?php if ( current_user_can( 'upload_files' ) ) : ?>
						<input type="hidden" name="profile_photo_id" value="" data-profile-photo-id>
						<button type="button" class="advit-profile-photo-library-button" data-profile-photo-library><?php esc_html_e( 'Choose from Media Library', 'advit-ems' ); ?></button>
					<?php endif; ?>
					<small data-profile-photo-status aria-live="polite"><?php if ( $max_size > 0 ) : ?><span><?php esc_html_e( 'JPG, PNG, or WebP', 'advit-ems' ); ?></span><span><?php printf( esc_html__( 'Maximum %s', 'advit-ems' ), esc_html( size_format( $max_size ) ) ); ?></span><?php else : ?><?php esc_html_e( 'Image uploads are unavailable. Contact the site administrator.', 'advit-ems' ); ?><?php endif; ?></small>
				</div>
			</div>
		</form>
		<?php if ( isset( $_GET['advit_profile_photo'] ) && 'uploaded' === sanitize_key( wp_unslash( $_GET['advit_profile_photo'] ) ) ) : ?>
			<div class="advit-portal-toast" role="status" aria-live="polite" data-advit-toast><?php esc_html_e( 'Profile image saved successfully!', 'advit-ems' ); ?></div>
		<?php elseif ( isset( $_GET['advit_profile_photo'] ) && 'too_large' === sanitize_key( wp_unslash( $_GET['advit_profile_photo'] ) ) ) : ?>
			<div class="advit-profile-photo-error" role="alert">
				<?php
				printf(
					/* translators: %s: maximum image upload size. */
					esc_html__( 'Image is too large. Maximum allowed size is %s.', 'advit-ems' ),
					esc_html( size_format( $max_size ) )
				);
				?>
			</div>
		<?php endif; ?>
		<?php
	}

	private static function profile_photo_max_size(): int {
		$server_limit = (int) wp_max_upload_size();
		$max_size     = min( 5 * MB_IN_BYTES, $server_limit > 0 ? $server_limit : 5 * MB_IN_BYTES );
		$post_limit   = (int) wp_convert_hr_to_bytes( (string) ini_get( 'post_max_size' ) );

		if ( $post_limit > 0 ) {
			$max_size = min( $max_size, max( 0, $post_limit - 64 * KB_IN_BYTES ) );
		}

		return $max_size;
	}

	public static function handle_upload_profile_photo(): void {
		if ( ! is_user_logged_in() ) {
			wp_die( esc_html__( 'Sign in to upload a profile photo.', 'advit-ems' ), '', array( 'response' => 401 ) );
		}
		$content_length = isset( $_SERVER['CONTENT_LENGTH'] ) && is_scalar( $_SERVER['CONTENT_LENGTH'] )
			? (int) $_SERVER['CONTENT_LENGTH']
			: 0;
		$max_size = self::profile_photo_max_size();
		if ( $content_length > $max_size + 64 * KB_IN_BYTES ) {
			self::redirect_profile_photo_status( 'too_large' );
		}
		check_admin_referer( 'advit_portal_upload_profile_photo', 'advit_profile_photo_nonce' );
		$user = wp_get_current_user();
		$is_student = in_array( 'advit_student', (array) $user->roles, true );
		$allowed_roles = array( 'administrator', 'advit_super_admin', 'advit_admin', 'advit_finance_admin', 'advit_staff_admin', 'advit_teacher', 'advit_receptionist' );
		if ( ! $is_student && empty( array_intersect( $allowed_roles, (array) $user->roles ) ) ) {
			wp_die( esc_html__( 'This account cannot upload a portal profile photo.', 'advit-ems' ), '', array( 'response' => 403 ) );
		}

		$allowed_mimes = array( 'jpg|jpeg|jpe' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp' );
		$file = isset( $_FILES['profile_photo'] ) && is_array( $_FILES['profile_photo'] ) ? $_FILES['profile_photo'] : array();
		$file_error = isset( $file['error'] ) ? (int) $file['error'] : UPLOAD_ERR_NO_FILE;
		$selected_attachment_id = isset( $_POST['profile_photo_id'] ) && is_scalar( $_POST['profile_photo_id'] ) ? absint( wp_unslash( $_POST['profile_photo_id'] ) ) : 0;
		$uploaded = false;

		if ( UPLOAD_ERR_OK === $file_error ) {
			if ( (int) ( $file['size'] ?? 0 ) > $max_size ) {
				self::redirect_profile_photo_status( 'too_large' );
			}
			$file_type = wp_check_filetype_and_ext( (string) ( $file['tmp_name'] ?? '' ), (string) ( $file['name'] ?? '' ), $allowed_mimes );
			if ( empty( $file_type['type'] ) || ! in_array( $file_type['type'], $allowed_mimes, true ) ) {
				wp_die( esc_html__( 'Upload a JPG, PNG, or WebP image.', 'advit-ems' ), '', array( 'response' => 415 ) );
			}

			require_once ABSPATH . 'wp-admin/includes/image.php';
			require_once ABSPATH . 'wp-admin/includes/file.php';
			require_once ABSPATH . 'wp-admin/includes/media.php';
			// This handler uses its own action and nonce instead of wp_handle_upload's default form action.
			$attachment_id = media_handle_upload( 'profile_photo', 0, array(), array( 'mimes' => $allowed_mimes, 'test_form' => false ) );
			if ( is_wp_error( $attachment_id ) ) {
				wp_die( esc_html( $attachment_id->get_error_message() ), '', array( 'response' => 400 ) );
			}
			$attachment_id = (int) $attachment_id;
			if ( $attachment_id < 1 ) {
				wp_die( esc_html__( 'The photo upload did not create a Media Library image. Please try again.', 'advit-ems' ), '', array( 'response' => 500 ) );
			}
			$uploaded = true;
		} elseif ( $selected_attachment_id > 0 ) {
			if ( ! current_user_can( 'upload_files' ) ) {
				wp_die( esc_html__( 'Your account cannot select images from the Media Library.', 'advit-ems' ), '', array( 'response' => 403 ) );
			}
			$selected_attachment = get_post( $selected_attachment_id );
			$selected_mime = get_post_mime_type( $selected_attachment_id );
			if ( ! $selected_attachment || 'attachment' !== $selected_attachment->post_type || ! in_array( $selected_mime, array_values( $allowed_mimes ), true ) ) {
				wp_die( esc_html__( 'Choose an existing JPG, PNG, or WebP image from the Media Library.', 'advit-ems' ), '', array( 'response' => 415 ) );
			}
			$attachment_id = $selected_attachment_id;
		} else {
			if ( in_array( $file_error, array( UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE ), true ) ) {
				self::redirect_profile_photo_status( 'too_large' );
			}
			wp_die( esc_html__( 'Choose a photo from your device or the Media Library, then try again.', 'advit-ems' ), '', array( 'response' => 400 ) );
		}

		if ( $uploaded ) {
			update_post_meta( $attachment_id, '_advit_profile_photo_owner', (int) $user->ID );
		}

		global $wpdb;
		$old_attachment_id = 0;
		if ( $is_student ) {
			$old_attachment_id = (int) $wpdb->get_var( $wpdb->prepare(
				"SELECT profile_picture FROM {$wpdb->prefix}advit_students WHERE user_id = %d AND archived = 0 LIMIT 1",
				$user->ID
			) );
			$updated = $wpdb->update(
				$wpdb->prefix . 'advit_students',
				array( 'profile_picture' => (int) $attachment_id, 'updated_at' => current_time( 'mysql' ) ),
				array( 'user_id' => $user->ID, 'archived' => 0 ),
				array( '%d', '%s' ),
				array( '%d', '%d' )
			);
			$stored_attachment_id = (int) $wpdb->get_var(
				$wpdb->prepare(
					"SELECT profile_picture FROM {$wpdb->prefix}advit_students WHERE user_id = %d AND archived = 0 LIMIT 1",
					$user->ID
				)
			);
			if ( false === $updated || $stored_attachment_id !== $attachment_id ) {
				if ( $uploaded ) {
					wp_delete_attachment( $attachment_id, true );
				}
				wp_die( esc_html__( 'Your profile photo could not be saved to the student record. Please try again or contact the ADVIT office.', 'advit-ems' ), '', array( 'response' => 500 ) );
			}
		} else {
			$old_attachment_id = (int) get_user_meta( $user->ID, 'advit_profile_photo_id', true );
			$photo_updated = update_user_meta( $user->ID, 'advit_profile_photo_id', $attachment_id );
			if ( ! $photo_updated && (int) get_user_meta( $user->ID, 'advit_profile_photo_id', true ) !== $attachment_id ) {
				if ( $uploaded ) {
					wp_delete_attachment( $attachment_id, true );
				}
				wp_die( esc_html__( 'Your profile image could not be saved. Please try again.', 'advit-ems' ), '', array( 'response' => 500 ) );
			}
		}
		if (
			$old_attachment_id > 0
			&& $old_attachment_id !== $attachment_id
			&& (int) get_post_meta( $old_attachment_id, '_advit_profile_photo_owner', true ) === (int) $user->ID
		) {
			wp_delete_attachment( $old_attachment_id, true );
		}
		advit_audit( 'portal_profile_photo_updated', 'accounts', (int) $user->ID, array( 'attachment_id' => $attachment_id, 'source' => $uploaded ? 'upload' : 'media_library' ) );

		$redirect = wp_get_referer() ?: home_url( '/' );
		$redirect = remove_query_arg( 'advit_profile_photo', $redirect );
		wp_safe_redirect( add_query_arg( 'advit_profile_photo', 'uploaded', $redirect ) );
		exit;
	}

	public static function handle_save_profile(): void {
		if ( ! is_user_logged_in() ) {
			wp_die( esc_html__( 'Sign in to update your profile.', 'advit-ems' ), '', array( 'response' => 401 ) );
		}
		check_admin_referer( 'advit_portal_save_profile', 'advit_profile_nonce' );

		$user = wp_get_current_user();
		$roles = (array) $user->roles;
		$is_student = in_array( 'advit_student', $roles, true );
		if ( ! $is_student && empty( array_intersect( self::PROFILE_ROLES, $roles ) ) ) {
			wp_die( esc_html__( 'This account cannot update a portal profile.', 'advit-ems' ), '', array( 'response' => 403 ) );
		}

		$raw_name = $_POST['full_name'] ?? '';
		$raw_phone = $_POST['phone'] ?? '';
		$raw_address = $_POST['address'] ?? '';
		$raw_exam_date = $_POST['exam_date'] ?? '';
		$full_name = is_string( $raw_name ) ? sanitize_text_field( wp_unslash( $raw_name ) ) : '';
		$phone = is_string( $raw_phone ) ? sanitize_text_field( wp_unslash( $raw_phone ) ) : '';
		$address = is_string( $raw_address ) ? sanitize_textarea_field( wp_unslash( $raw_address ) ) : '';
		$exam_date = is_string( $raw_exam_date ) ? sanitize_text_field( wp_unslash( $raw_exam_date ) ) : '';
		if ( '' !== $exam_date ) {
			$exam_date_value = DateTimeImmutable::createFromFormat( '!Y-m-d', $exam_date );
			if ( ! $exam_date_value || $exam_date_value->format( 'Y-m-d' ) !== $exam_date ) {
				self::redirect_profile_status( 'invalid' );
			}
		}
		if ( '' === $full_name || strlen( $full_name ) > 160 || strlen( $phone ) > 40 || strlen( $address ) > 1000 ) {
			self::redirect_profile_status( 'invalid' );
		}

		global $wpdb;
		$student = $is_student
			? $wpdb->get_row( $wpdb->prepare( "SELECT id, phone, exam_date FROM {$wpdb->prefix}advit_students WHERE user_id = %d AND archived = 0 LIMIT 1", $user->ID ) )
			: null;
		$name_parts = preg_split( '/\s+/', trim( $full_name ), 2 );
		$original_first_name = (string) get_user_meta( $user->ID, 'first_name', true );
		$original_last_name = (string) get_user_meta( $user->ID, 'last_name', true );
		$updated_user = wp_update_user( array(
			'ID' => $user->ID,
			'display_name' => $full_name,
			'first_name' => (string) ( $name_parts[0] ?? '' ),
			'last_name' => (string) ( $name_parts[1] ?? '' ),
		) );
		if ( is_wp_error( $updated_user ) ) {
			error_log( 'ADVIT portal profile name could not be updated for user ID ' . (int) $user->ID . ': ' . $updated_user->get_error_message() );
			self::redirect_profile_status( 'error' );
		}

		if ( $student ) {
			$updated = $wpdb->update(
				$wpdb->prefix . 'advit_students',
				array(
					'full_name' => $full_name,
					'address' => $address,
					'exam_date' => '' !== $exam_date ? $exam_date : null,
					'updated_at' => current_time( 'mysql' ),
				),
				array( 'id' => (int) $student->id, 'user_id' => (int) $user->ID, 'archived' => 0 ),
				array( '%s', '%s', '%s', '%s' ),
				array( '%d', '%d', '%d' )
			);
			$stored_student = $wpdb->get_row(
				$wpdb->prepare(
					"SELECT id, address, exam_date FROM {$wpdb->prefix}advit_students WHERE id = %d AND user_id = %d AND archived = 0 LIMIT 1",
					(int) $student->id,
					(int) $user->ID
				)
			);
			if ( false === $updated || ! $stored_student || $address !== (string) ( $stored_student->address ?? '' ) || $exam_date !== (string) ( $stored_student->exam_date ?? '' ) ) {
				wp_update_user(
					array(
						'ID'           => $user->ID,
						'display_name' => $user->display_name,
						'first_name'   => $original_first_name,
						'last_name'    => $original_last_name,
					)
				);
				error_log( 'ADVIT student profile details could not be verified for user ID ' . (int) $user->ID . ': ' . $wpdb->last_error );
				self::redirect_profile_status( 'error' );
			}
		}

		$current_phone = $student ? (string) $student->phone : ( function_exists( 'get_user_meta' ) ? (string) get_user_meta( $user->ID, 'advit_phone', true ) : '' );
		$phone_changed = '' !== $phone && preg_replace( '/[^0-9+]/', '', $phone ) !== preg_replace( '/[^0-9+]/', '', $current_phone );
		$pending_phone = function_exists( 'get_user_meta' ) ? trim( (string) get_user_meta( $user->ID, 'advit_pending_phone', true ) ) : '';
		if ( $phone_changed ) {
			update_user_meta( $user->ID, 'advit_pending_phone', $phone );
			update_user_meta( $user->ID, 'advit_pending_phone_name', $full_name );
			update_user_meta( $user->ID, 'advit_pending_phone_address', $address );
			update_user_meta( $user->ID, 'advit_pending_phone_requested_at', function_exists( 'current_time' ) ? current_time( 'mysql' ) : gmdate( 'Y-m-d H:i:s' ) );
			self::notify_phone_change_request( $user, $current_phone, $phone );
			$status = 'phone_pending';
		} else {
			if ( '' === $pending_phone ) {
				update_user_meta( $user->ID, 'advit_phone', $phone );
				if ( $student ) {
					$wpdb->update(
						$wpdb->prefix . 'advit_students',
						array( 'phone' => $phone, 'updated_at' => current_time( 'mysql' ) ),
						array( 'id' => (int) $student->id, 'user_id' => (int) $user->ID, 'archived' => 0 ),
						array( '%s', '%s' ),
						array( '%d', '%d', '%d' )
					);
				}
			}
			$status = 'updated';
		}
		$address_updated = update_user_meta( $user->ID, 'advit_address', $address );
		if ( ! $address_updated && (string) get_user_meta( $user->ID, 'advit_address', true ) !== $address ) {
			error_log( 'ADVIT portal profile address could not be saved for user ID ' . (int) $user->ID . '.' );
			self::redirect_profile_status( 'error' );
		}
		advit_audit( 'portal_profile_updated', 'accounts', (int) $user->ID, array( 'phone_pending' => $phone_changed, 'address_updated' => '' !== $address ) );
		self::redirect_profile_status( $status );
	}

	private static function notify_phone_change_request( WP_User $user, string $old_phone, string $new_phone ): void {
		$title = __( 'Phone number change requires verification', 'advit-ems' );
		$message = sprintf(
			__( '%1$s requested a phone number change from %2$s to %3$s. Verify and approve it from ADVIT EMS → Accounts.', 'advit-ems' ),
			$user->display_name,
			'' !== $old_phone ? $old_phone : __( 'not set', 'advit-ems' ),
			$new_phone
		);
		global $wpdb;
		$admins = function_exists( 'get_users' ) ? get_users( array(
			'role__in' => array( 'advit_super_admin', 'administrator' ),
			'number' => -1,
			'fields' => 'ID',
		) ) : array();
		$admin_ids = array();
		foreach ( (array) $admins as $admin_id ) {
			$admin_ids[] = is_numeric( $admin_id ) ? (int) $admin_id : 0;
		}
		foreach ( array_values( array_unique( array_filter( $admin_ids ) ) ) as $admin_id ) {
			$wpdb->insert(
				$wpdb->prefix . 'advit_notifications',
				array(
					'user_id' => $admin_id,
					'title' => $title,
					'message' => mb_substr( $message, 0, 500 ),
					'link' => 'wp-admin/admin.php?page=advit-staff-accounts',
					'type' => 'phone_verification',
					'is_read' => 0,
					'created_at' => current_time( 'mysql' ),
				),
				array( '%d', '%s', '%s', '%s', '%s', '%d', '%s' )
			);
		}
		if ( function_exists( 'wp_mail' ) && class_exists( 'Advit_Account_Management' ) ) {
			wp_mail(
				Advit_Account_Management::admin_notification_email(),
				$title,
				$message . "\n\n" . __( 'Open ADVIT EMS → Accounts to approve or reject the change.', 'advit-ems' )
			);
		}
	}

	private static function redirect_profile_status( string $status ): void {
		$redirect = self::dashboard_page_url( wp_get_current_user() ) ?: home_url( '/' );
		$redirect = remove_query_arg( 'advit_profile_status', $redirect );
		wp_safe_redirect( add_query_arg( 'advit_profile_status', $status, $redirect ) . '#advit-dashboard-profile' );
		exit;
	}

	private static function redirect_profile_photo_status( string $status ): void {
		$redirect = wp_get_referer() ?: home_url( '/' );
		$redirect = remove_query_arg( 'advit_profile_photo', $redirect );
		wp_safe_redirect( add_query_arg( 'advit_profile_photo', $status, $redirect ) );
		exit;
	}

	private static function student_directory( bool $collapsible = false ): void {
		$current_user = wp_get_current_user();
		$is_teacher = self::is_teacher_view( $current_user );
		if ( ! advit_user_can( 'students', 'view' ) && ! $is_teacher ) {
			return;
		}
		global $wpdb;
		$students_table = $wpdb->prefix . 'advit_students';
		$batches_table = $wpdb->prefix . 'advit_batches';
		$join = $is_teacher ? " INNER JOIN {$batches_table} b ON b.name = s.batch_code AND b.teacher_id = " . (int) $current_user->ID : '';
		$base_where = "s.archived = 0 AND s.status = 'active' AND (s.remarks IS NULL OR s.remarks NOT LIKE '%DEMO DATA%')";
		$student_id = isset( $_GET['student_detail'] ) ? absint( $_GET['student_detail'] ) : 0;
		$selected = null;
		if ( $student_id > 0 ) {
			$sql = "SELECT s.* FROM {$students_table} s{$join} WHERE {$base_where} AND s.id = %d LIMIT 1";
			$selected = $wpdb->get_row( $wpdb->prepare( $sql, $student_id ) );
		}
		$list_sql = "SELECT s.id, s.student_code, s.full_name, s.phone, s.email, s.course_slug, s.exam_type, s.target_score, s.target_country, s.batch_code FROM {$students_table} s{$join} WHERE {$base_where} ORDER BY s.full_name ASC LIMIT 100";
		$students = $wpdb->get_results( $list_sql );
		?>
		<?php if ( $collapsible ) : ?>
			<details class="advit-portal-card advit-dashboard-section-disclosure" id="advit-student-details" <?php echo $student_id > 0 ? 'open' : ''; ?>>
				<summary><h2><?php esc_html_e( 'Student goals and contact details', 'advit-ems' ); ?></h2><span class="advit-dashboard-disclosure-icon" aria-hidden="true"></span></summary>
				<div class="advit-dashboard-section-content">
		<?php else : ?>
			<div class="advit-portal-card" id="advit-student-details">
				<h2><?php esc_html_e( 'Student goals and contact details', 'advit-ems' ); ?></h2>
		<?php endif; ?>
			<?php if ( $student_id > 0 && ! $selected ) : ?>
				<p role="alert"><?php esc_html_e( 'This student is unavailable or is not in your assigned teaching batches.', 'advit-ems' ); ?></p>
			<?php elseif ( $selected ) : ?>
				<div class="advit-student-detail">
					<h3><?php echo esc_html( (string) $selected->full_name ); ?> <small><?php echo esc_html( (string) $selected->student_code ); ?></small></h3>
					<p><?php esc_html_e( 'Phone:', 'advit-ems' ); ?> <a href="<?php echo esc_url( 'tel:' . (string) $selected->phone ); ?>"><?php echo esc_html( (string) $selected->phone ); ?></a> · <?php esc_html_e( 'Email:', 'advit-ems' ); ?> <a href="<?php echo esc_url( 'mailto:' . (string) $selected->email ); ?>"><?php echo esc_html( (string) $selected->email ); ?></a></p>
					<p><?php esc_html_e( 'Exam / course:', 'advit-ems' ); ?> <strong><?php echo esc_html( self::exam_type_label( (string) $selected->exam_type ) ); ?></strong></p>
					<p class="advit-target-score"><?php echo esc_html( $selected->target_score ?: __( 'Target score not set', 'advit-ems' ) ); ?></p>
					<p><?php esc_html_e( 'Destination:', 'advit-ems' ); ?> <strong><?php echo esc_html( $selected->target_country ?: __( 'Not selected', 'advit-ems' ) ); ?></strong> · <?php esc_html_e( 'Batch:', 'advit-ems' ); ?> <strong><?php echo esc_html( (string) $selected->batch_code ); ?></strong></p>
				</div>
				<p><a href="<?php echo esc_url( remove_query_arg( 'student_detail' ) . '#advit-student-details' ); ?>"><?php esc_html_e( 'Back to student list', 'advit-ems' ); ?></a></p>
			<?php endif; ?>
			<?php if ( empty( $students ) ) : ?>
				<p><?php esc_html_e( 'No active student records are available for this account.', 'advit-ems' ); ?></p>
			<?php else : ?>
				<div class="advit-portal-table-wrap"><table class="advit-portal-table"><thead><tr><th><?php esc_html_e( 'Student', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Exam', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Target', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Destination', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Batch', 'advit-ems' ); ?></th></tr></thead><tbody>
				<?php foreach ( $students as $student ) : ?>
					<tr><td><a href="<?php echo esc_url( add_query_arg( 'student_detail', (int) $student->id, remove_query_arg( 'student_detail' ) ) . '#advit-student-details' ); ?>"><?php echo esc_html( (string) $student->full_name ); ?></a></td><td><?php echo esc_html( self::exam_type_label( (string) $student->exam_type ) ); ?></td><td><strong><?php echo esc_html( $student->target_score ?: '—' ); ?></strong></td><td><?php echo esc_html( $student->target_country ?: '—' ); ?></td><td><?php echo esc_html( (string) $student->batch_code ); ?></td></tr>
				<?php endforeach; ?>
				</tbody></table></div>
			<?php endif; ?>
		<?php if ( $collapsible ) : ?>
				</div>
			</details>
		<?php else : ?>
			</div>
		<?php endif; ?>
		<?php
	}

	private static function exam_type_label( string $exam_type ): string {
		$labels = Advit_Students::get_exam_type_labels();
		return $labels[ $exam_type ] ?? __( 'Course goal not set', 'advit-ems' );
	}

	private static function frontdesk_visits( bool $can_add ): void {
		global $wpdb;
		$today = current_time( 'Y-m-d' );
		$visits = $wpdb->get_results( $wpdb->prepare( "SELECT visit_time, full_name, phone, purpose, status, booking_source, amount_due, payment_status, payment_method, payment_reference FROM {$wpdb->prefix}advit_frontdesk_visits WHERE visit_date = %s ORDER BY visit_time ASC LIMIT 40", $today ) );
		$students = $can_add ? $wpdb->get_results( "SELECT id, student_code, full_name FROM {$wpdb->prefix}advit_students WHERE archived = 0 AND status = 'active' ORDER BY full_name ASC LIMIT 300" ) : array();
		?>
		<div class="advit-portal-card">
			<h2><?php esc_html_e( 'Front desk — today’s expected visits', 'advit-ems' ); ?></h2>
			<?php if ( empty( $visits ) ) : ?>
				<p><?php esc_html_e( 'No visits are scheduled for today.', 'advit-ems' ); ?></p>
			<?php else : ?>
				<div class="advit-portal-table-wrap"><table class="advit-portal-table"><thead><tr><th><?php esc_html_e( 'Time', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Visitor', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Phone', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Purpose', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Status', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Fee / payment', 'advit-ems' ); ?></th></tr></thead><tbody>
				<?php foreach ( $visits as $visit ) : ?>
					<tr><td><?php echo esc_html( self::format_time( (string) $visit->visit_time ) ); ?></td><td><?php echo esc_html( (string) $visit->full_name ); ?></td><td><?php echo esc_html( (string) $visit->phone ); ?></td><td><?php echo esc_html( (string) $visit->purpose ); ?></td><td><?php echo esc_html( ucfirst( (string) $visit->status ) ); ?></td><td><?php echo esc_html( 'NPR ' . number_format_i18n( (float) $visit->amount_due, 2 ) ); ?><br><?php echo esc_html( ucfirst( str_replace( '_', ' ', (string) $visit->payment_status ) ) ); ?><?php if ( '' !== (string) $visit->payment_method ) : ?><br><small><?php echo esc_html( Advit_Payments::METHODS[ $visit->payment_method ] ?? ucfirst( str_replace( '_', ' ', (string) $visit->payment_method ) ) ); ?></small><?php endif; ?><?php if ( '' !== (string) $visit->payment_reference ) : ?><br><small><?php echo esc_html( (string) $visit->payment_reference ); ?></small><?php endif; ?></td></tr>
				<?php endforeach; ?>
				</tbody></table></div>
			<?php endif; ?>
		</div>
		<?php if ( $can_add ) : ?>
			<div class="advit-portal-card"><h2><?php esc_html_e( 'Schedule a front-desk visit', 'advit-ems' ); ?></h2>
				<form class="advit-portal-form" method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<?php wp_nonce_field( 'advit_portal_add_visit' ); ?><input type="hidden" name="action" value="advit_portal_add_visit">
					<label><?php esc_html_e( 'Visitor name', 'advit-ems' ); ?><input name="full_name" maxlength="160" required></label>
					<label><?php esc_html_e( 'Phone', 'advit-ems' ); ?><input name="phone" maxlength="40"></label>
					<label><?php esc_html_e( 'Email (optional)', 'advit-ems' ); ?><input type="email" name="email" maxlength="160"></label>
					<label><?php esc_html_e( 'Visit date', 'advit-ems' ); ?><input type="date" name="visit_date" value="<?php echo esc_attr( $today ); ?>" required></label>
					<label><?php esc_html_e( 'Visit time', 'advit-ems' ); ?><input type="time" name="visit_time" required></label>
					<label><?php esc_html_e( 'Purpose', 'advit-ems' ); ?><input name="purpose" maxlength="160" placeholder="<?php esc_attr_e( 'Admission, consultation, fee enquiry…', 'advit-ems' ); ?>"></label>
					<label><?php esc_html_e( 'Linked student (optional)', 'advit-ems' ); ?><select name="student_id"><option value="0"><?php esc_html_e( 'No student linked', 'advit-ems' ); ?></option><?php foreach ( $students as $student ) : ?><option value="<?php echo esc_attr( (string) $student->id ); ?>"><?php echo esc_html( $student->student_code . ' — ' . $student->full_name ); ?></option><?php endforeach; ?></select></label>
					<label><?php esc_html_e( 'Fee received (NPR)', 'advit-ems' ); ?><input type="number" name="amount_due" min="0" step="0.01" value="0"></label>
					<label><?php esc_html_e( 'Payment status', 'advit-ems' ); ?><select name="payment_status"><option value="pending"><?php esc_html_e( 'Not paid / pending', 'advit-ems' ); ?></option><option value="paid"><?php esc_html_e( 'Paid and verified', 'advit-ems' ); ?></option></select></label>
					<label><?php esc_html_e( 'Payment method', 'advit-ems' ); ?><select name="payment_method"><option value=""><?php esc_html_e( 'Not specified', 'advit-ems' ); ?></option><?php foreach ( Advit_Payments::METHODS as $method => $label ) : ?><option value="<?php echo esc_attr( $method ); ?>"><?php echo esc_html( $label ); ?></option><?php endforeach; ?></select></label>
					<label><?php esc_html_e( 'Transaction / receipt reference', 'advit-ems' ); ?><input name="payment_reference" maxlength="120"></label>
					<button class="advit-portal-button" type="submit"><?php esc_html_e( 'Save visit', 'advit-ems' ); ?></button>
				</form>
			</div>
		<?php endif; ?>
		<?php
	}

	private static function class_schedule_table( bool $can_manage ): void {
		global $wpdb;
		$user = wp_get_current_user();
		$batches_sql = "SELECT b.id, b.name, b.course_slug, b.teacher_id, b.class_days, b.start_time, b.end_time, b.start_date, b.end_date, b.delivery_mode, b.location, b.join_url, b.capacity, COUNT(s.id) AS student_count FROM {$wpdb->prefix}advit_batches b LEFT JOIN {$wpdb->prefix}advit_students s ON s.batch_code = b.name AND s.archived = 0 AND s.status = 'active' AND (s.remarks IS NULL OR s.remarks NOT LIKE '%DEMO DATA%') WHERE b.status = 'active' AND b.is_demo = 0";
		if ( self::is_teacher_view( $user ) ) {
			$batches_sql .= $wpdb->prepare( ' AND b.teacher_id = %d', (int) $user->ID );
		}
		$batches_sql .= ' GROUP BY b.id ORDER BY b.start_time ASC, b.name ASC';
		$today = current_time( 'Y-m-d' );
		$today_abbr = strtolower( wp_date( 'D', current_time( 'timestamp' ) ) );
		$batches = $wpdb->get_results( $batches_sql );
		$teacher_users = get_users(
			array(
				'role__in' => array( 'advit_teacher', 'advit_staff_admin' ),
				'number' => -1,
				'orderby' => 'display_name',
				'order' => 'ASC',
			)
		);
		$teacher_names = array();
		foreach ( $teacher_users as $teacher_user ) {
			$teacher_names[ (int) $teacher_user->ID ] = $teacher_user->display_name;
		}
		$scheduled = array();
		$online_upcoming = array();
		foreach ( $batches as $batch ) {
			if ( 'online' === (string) $batch->delivery_mode ) {
				$next_session = Advit_Class_Enrollment::get_next_session( $batch );
				if ( $next_session ) {
					$online_upcoming[] = array( 'batch' => $batch, 'session' => $next_session );
				}
			}
			$days = array_filter( array_map( 'trim', explode( ',', strtolower( (string) $batch->class_days ) ) ) );
			$date_in_range = ( ! $batch->start_date || $today >= (string) $batch->start_date ) && ( ! $batch->end_date || $today <= (string) $batch->end_date );
			$today_matches = $date_in_range && ( in_array( 'daily', $days, true ) || ( ! empty( $days ) && in_array( $today_abbr, array_map( static fn( string $day ): string => substr( $day, 0, 3 ), $days ), true ) ) );
			if ( $today_matches ) {
				$scheduled[] = $batch;
			}
		}
		usort( $online_upcoming, static function ( array $left, array $right ): int {
			return $left['session']['start'] <=> $right['session']['start'];
		} );
		?>
		<?php if ( ! empty( $online_upcoming ) ) : ?>
			<div class="advit-portal-card advit-upcoming-online-schedule" id="advit-dashboard-online-classes">
				<h2><?php esc_html_e( 'Upcoming online classes', 'advit-ems' ); ?></h2>
				<div class="advit-portal-table-wrap"><table class="advit-portal-table"><thead><tr><th><?php esc_html_e( 'Batch', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Teacher', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Date / time (Nepal)', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Status', 'advit-ems' ); ?></th></tr></thead><tbody>
					<?php foreach ( array_slice( $online_upcoming, 0, 20 ) as $item ) : ?>
						<tr><td><?php echo esc_html( (string) $item['batch']->name ); ?><br><small><?php echo esc_html( self::course( (string) $item['batch']->course_slug ) ); ?></small></td><td><?php echo esc_html( $teacher_names[ (int) $item['batch']->teacher_id ] ?? __( 'Not assigned', 'advit-ems' ) ); ?></td><td><?php echo esc_html( wp_date( 'D, M j, Y · g:i A', $item['session']['start']->getTimestamp(), wp_timezone() ) ); ?></td><td><span class="advit-live-indicator<?php echo $item['session']['live'] ? ' is-live' : ''; ?>" data-class-live-clock data-start="<?php echo esc_attr( (string) $item['session']['start']->getTimestamp() ); ?>" data-end="<?php echo esc_attr( (string) $item['session']['end']->getTimestamp() ); ?>" data-label-live="<?php esc_attr_e( 'LIVE NOW', 'advit-ems' ); ?>" data-label-upcoming="<?php esc_attr_e( 'Upcoming', 'advit-ems' ); ?>" data-label-ended="<?php esc_attr_e( 'Class ended', 'advit-ems' ); ?>"><?php echo esc_html( $item['session']['live'] ? __( 'LIVE NOW', 'advit-ems' ) : __( 'Upcoming', 'advit-ems' ) ); ?></span></td></tr>
					<?php endforeach; ?>
				</tbody></table></div>
			</div>
		<?php endif; ?>
		<div class="advit-portal-card">
			<h2><?php esc_html_e( 'Class schedule and enrolled students', 'advit-ems' ); ?></h2>
			<?php if ( empty( $scheduled ) ) : ?>
				<p><?php esc_html_e( 'No class batches are scheduled for today yet. The super admin can add class days and times below.', 'advit-ems' ); ?></p>
			<?php else : ?>
				<div class="advit-portal-table-wrap"><table class="advit-portal-table"><thead><tr><th><?php esc_html_e( 'Batch', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Course', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Teacher', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Mode', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Days / dates', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Time', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Students', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Capacity', 'advit-ems' ); ?></th></tr></thead><tbody>
				<?php foreach ( $scheduled as $batch ) : ?>
					<tr><td><?php echo esc_html( (string) $batch->name ); ?></td><td><?php echo esc_html( self::course( (string) $batch->course_slug ) ); ?></td><td><?php echo esc_html( $teacher_names[ (int) $batch->teacher_id ] ?? __( 'Not assigned', 'advit-ems' ) ); ?></td><td><?php echo esc_html( 'online' === $batch->delivery_mode ? __( 'Online', 'advit-ems' ) : __( 'Classroom', 'advit-ems' ) ); ?></td><td><?php echo esc_html( (string) ( $batch->class_days ?: 'Daily / not set' ) ); ?><?php if ( $batch->start_date && $batch->end_date ) : ?><br><?php echo esc_html( wp_date( 'M j, Y', strtotime( (string) $batch->start_date ) ) . ' – ' . wp_date( 'M j, Y', strtotime( (string) $batch->end_date ) ) ); ?><?php endif; ?></td><td><?php echo esc_html( $batch->start_time && $batch->end_time ? self::format_time( (string) $batch->start_time ) . ' – ' . self::format_time( (string) $batch->end_time ) : __( 'Time not set', 'advit-ems' ) ); ?></td><td><?php echo esc_html( (string) $batch->student_count ); ?></td><td><?php echo esc_html( (string) $batch->capacity ); ?></td></tr>
				<?php endforeach; ?>
				</tbody></table></div>
			<?php endif; ?>
		</div>
		<?php if ( $can_manage ) : ?>
			<?php
			$all_courses = class_exists( 'Advit_Students' ) ? Advit_Students::get_course_labels() : array( 'ielts_academic' => 'IELTS Academic', 'ielts_general' => 'IELTS General', 'pte_academic' => 'PTE Academic', 'pte_core' => 'PTE Core', 'duolingo' => 'Duolingo English Test', 'other' => 'Other' );
			$course_notice = isset( $_GET['advit_course_notice'] ) && is_string( $_GET['advit_course_notice'] ) ? sanitize_key( wp_unslash( $_GET['advit_course_notice'] ) ) : '';
			?>
			<div class="advit-portal-card" id="advit-dashboard-courses"><h2><?php esc_html_e( 'Add a new class / course', 'advit-ems' ); ?></h2>
				<?php if ( 'added' === $course_notice ) : ?>
					<p class="advit-management-notice" role="status"><?php esc_html_e( 'New class/course added! You can now create batches and enroll students in it below.', 'advit-ems' ); ?></p>
				<?php endif; ?>
				<p><?php esc_html_e( 'Default classes include IELTS Academic, IELTS General, PTE Academic, PTE Core, and Duolingo English Test. Add any future class here (e.g. SAT, GRE, OET, JLPT) and create batches for it anytime.', 'advit-ems' ); ?></p>
				<form class="advit-portal-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<?php wp_nonce_field( 'advit_portal_add_course' ); ?><input type="hidden" name="action" value="advit_portal_add_course">
					<label><?php esc_html_e( 'Class / course name', 'advit-ems' ); ?><input name="course_label" maxlength="80" placeholder="<?php esc_attr_e( 'e.g. SAT Preparation or Japanese JLPT', 'advit-ems' ); ?>" required></label>
					<label><?php esc_html_e( 'Short code (optional)', 'advit-ems' ); ?><input name="course_slug" maxlength="48" placeholder="<?php esc_attr_e( 'e.g. sat_prep', 'advit-ems' ); ?>"></label>
					<button class="advit-portal-button" type="submit"><?php esc_html_e( '+ Add class / course', 'advit-ems' ); ?></button>
				</form>
			</div>
			<div class="advit-portal-card"><h2><?php esc_html_e( 'Add or update a class batch', 'advit-ems' ); ?></h2>
				<form class="advit-portal-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<?php wp_nonce_field( 'advit_portal_save_batch' ); ?><input type="hidden" name="action" value="advit_portal_save_batch">
					<label><?php esc_html_e( 'Existing batch (optional)', 'advit-ems' ); ?><select name="batch_id" data-class-batch-select><option value="0"><?php esc_html_e( 'Create a new batch', 'advit-ems' ); ?></option><?php foreach ( $batches as $batch ) : ?><option value="<?php echo esc_attr( (string) $batch->id ); ?>" data-class-name="<?php echo esc_attr( (string) $batch->name ); ?>" data-class-course="<?php echo esc_attr( (string) $batch->course_slug ); ?>" data-class-teacher-id="<?php echo esc_attr( (string) $batch->teacher_id ); ?>" data-class-days="<?php echo esc_attr( (string) $batch->class_days ); ?>" data-class-start-time="<?php echo esc_attr( substr( (string) $batch->start_time, 0, 5 ) ); ?>" data-class-end-time="<?php echo esc_attr( substr( (string) $batch->end_time, 0, 5 ) ); ?>" data-class-start-date="<?php echo esc_attr( (string) $batch->start_date ); ?>" data-class-end-date="<?php echo esc_attr( (string) $batch->end_date ); ?>" data-class-mode="<?php echo esc_attr( (string) $batch->delivery_mode ); ?>" data-class-location="<?php echo esc_attr( (string) $batch->location ); ?>" data-class-join-url="<?php echo esc_attr( (string) $batch->join_url ); ?>" data-class-capacity="<?php echo esc_attr( (string) $batch->capacity ); ?>"><?php echo esc_html( (string) $batch->name ); ?></option><?php endforeach; ?></select></label>
					<label><?php esc_html_e( 'Batch name (new batch)', 'advit-ems' ); ?><input name="batch_name" maxlength="160"></label>
					<label><?php esc_html_e( 'Course / class (new batch)', 'advit-ems' ); ?><select name="course_slug"><?php foreach ( $all_courses as $course_key => $course_name ) : ?><option value="<?php echo esc_attr( $course_key ); ?>"><?php echo esc_html( $course_name ); ?></option><?php endforeach; ?></select></label>
					<label><?php esc_html_e( 'Assigned teacher or staff member', 'advit-ems' ); ?><select name="teacher_id"><option value="0"><?php esc_html_e( 'Not assigned yet', 'advit-ems' ); ?></option><?php foreach ( $teacher_users as $teacher_user ) : ?><option value="<?php echo esc_attr( (string) $teacher_user->ID ); ?>"><?php echo esc_html( $teacher_user->display_name . ( in_array( 'advit_staff_admin', (array) $teacher_user->roles, true ) ? ' · ' . __( 'Staff account', 'advit-ems' ) : ' · ' . __( 'Teacher account', 'advit-ems' ) ) ); ?></option><?php endforeach; ?></select></label>
					<label><?php esc_html_e( 'Schedule frequency', 'advit-ems' ); ?><select name="class_days_mode"><option value="weekdays"><?php esc_html_e( 'Selected weekdays', 'advit-ems' ); ?></option><option value="daily"><?php esc_html_e( 'Daily', 'advit-ems' ); ?></option></select></label>
					<label><?php esc_html_e( 'Class days (comma-separated)', 'advit-ems' ); ?><input name="class_days" data-class-days-input maxlength="100" placeholder="Sunday, Tuesday, Thursday"></label>
					<label><?php esc_html_e( 'Schedule starts on', 'advit-ems' ); ?><input type="date" name="start_date" required></label>
					<label><?php esc_html_e( 'Schedule ends on', 'advit-ems' ); ?><input type="date" name="end_date" required></label>
					<label><?php esc_html_e( 'Start time', 'advit-ems' ); ?><input type="time" name="start_time" required></label>
					<label><?php esc_html_e( 'End time', 'advit-ems' ); ?><input type="time" name="end_time" required></label>
					<label><?php esc_html_e( 'Delivery mode', 'advit-ems' ); ?><select name="delivery_mode"><option value="classroom"><?php esc_html_e( 'Classroom', 'advit-ems' ); ?></option><option value="online"><?php esc_html_e( 'Online', 'advit-ems' ); ?></option></select></label>
					<label><?php esc_html_e( 'Classroom location', 'advit-ems' ); ?><input name="location" maxlength="255" placeholder="ADVIT Global Education"></label>
					<label><?php esc_html_e( 'Private online meeting URL (online only)', 'advit-ems' ); ?><input type="url" name="join_url" maxlength="500" placeholder="https://..."></label>
					<label><?php esc_html_e( 'Capacity', 'advit-ems' ); ?><input type="number" name="capacity" min="1" max="300" value="30" required></label>
					<button class="advit-portal-button" type="submit"><?php esc_html_e( 'Save class schedule', 'advit-ems' ); ?></button>
				</form>
			</div>
		<?php endif; ?>
		<?php if ( ! self::is_teacher_view( $user ) ) : ?>
			<?php self::batch_roster_manager( $batches ); ?>
		<?php endif; ?>
		<?php
	}

	private static function batch_roster_manager( array $batches ): void {
		if ( ! advit_user_can( 'students', 'edit' ) ) {
			return;
		}
		$user = wp_get_current_user();
		$teacher_only = in_array( 'advit_teacher', (array) $user->roles, true )
			&& ! in_array( 'administrator', (array) $user->roles, true )
			&& ! in_array( 'advit_super_admin', (array) $user->roles, true );
		if ( $teacher_only ) {
			$batches = array_values(
				array_filter(
					$batches,
					static fn( object $batch ): bool => (int) $batch->teacher_id === (int) $user->ID
				)
			);
		}
		$batch_id = isset( $_GET['manage_batch_id'] ) && is_scalar( $_GET['manage_batch_id'] ) ? absint( $_GET['manage_batch_id'] ) : 0;
		$selected_batch = null;
		foreach ( $batches as $batch ) {
			if ( (int) $batch->id === $batch_id ) {
				$selected_batch = $batch;
				break;
			}
		}
		$notice = isset( $_GET['batch_roster'] ) && is_string( $_GET['batch_roster'] ) ? sanitize_key( wp_unslash( $_GET['batch_roster'] ) ) : '';
		$student_search = isset( $_GET['student_search'] ) && is_string( $_GET['student_search'] ) ? sanitize_text_field( wp_unslash( $_GET['student_search'] ) ) : '';
		$notices = array(
			'assigned' => array( 'success', __( 'Student assigned to the batch. Their linked student dashboard now uses this group.', 'advit-ems' ) ),
			'moved' => array( 'success', __( 'Student moved to the selected batch. Previous batch access was cancelled; any request for this batch remains available for staff approval.', 'advit-ems' ) ),
			'removed' => array( 'success', __( 'Student removed from the batch and its approved access was cancelled.', 'advit-ems' ) ),
			'assigned_unlinked' => array( 'warning', __( 'Student assigned, but has no linked portal login yet. Link or approve their student account for dashboard access.', 'advit-ems' ) ),
			'moved_unlinked' => array( 'warning', __( 'Student moved, but has no linked portal login yet. Link or approve their student account for dashboard access.', 'advit-ems' ) ),
			'removed_unlinked' => array( 'warning', __( 'Student removed from the batch, but has no linked portal login to notify.', 'advit-ems' ) ),
			'assigned_email_failed' => array( 'warning', __( 'The student was assigned, but their email notification could not be sent. Please contact them directly.', 'advit-ems' ) ),
			'moved_email_failed' => array( 'warning', __( 'The student was moved, but their email notification could not be sent. Please contact them directly.', 'advit-ems' ) ),
			'removed_email_failed' => array( 'warning', __( 'The student was removed, but their email notification could not be sent. Please contact them directly.', 'advit-ems' ) ),
			'already_assigned' => array( 'status', __( 'This student is already in the selected batch.', 'advit-ems' ) ),
			'request_pending' => array( 'warning', __( 'This student has a pending request for this batch. Approve it in Class enrollment requests instead.', 'advit-ems' ) ),
			'batch_full' => array( 'warning', __( 'The batch has no remaining seats. Increase its capacity or free a place first.', 'advit-ems' ) ),
			'not_in_batch' => array( 'warning', __( 'This student is not currently assigned to the selected batch.', 'advit-ems' ) ),
			'invalid_batch' => array( 'error', __( 'That batch is unavailable or is a demo batch. Choose an active real batch.', 'advit-ems' ) ),
			'invalid_student' => array( 'error', __( 'That student is unavailable. Only active non-demo students can be assigned.', 'advit-ems' ) ),
		);
		$roster_url = get_permalink();
		if ( ! $roster_url ) {
			$roster_url = home_url( '/' );
		}
		if ( $selected_batch ) {
			$roster_url = add_query_arg( 'manage_batch_id', (int) $selected_batch->id, $roster_url ) . '#advit-batch-roster';
		}
		global $wpdb;
		$students = array();
		$candidates = array();
		$occupancy = 0;
		if ( $selected_batch ) {
			$occupancy = Advit_Class_Enrollment::batch_occupancy( (int) $selected_batch->id, (string) $selected_batch->name );
			$students = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT id, student_code, full_name, email, user_id, course_slug
					FROM {$wpdb->prefix}advit_students
					WHERE batch_code = %s AND archived = 0 AND status = 'active'
					AND (remarks IS NULL OR remarks NOT LIKE %s)
					ORDER BY full_name ASC",
					(string) $selected_batch->name,
					'%DEMO DATA%'
				)
			);
			if ( '' !== $wpdb->last_error ) {
				error_log( 'ADVIT batch roster student query failed: ' . $wpdb->last_error );
				wp_die( esc_html__( 'The batch roster could not be loaded. Please try again or contact the site administrator.', 'advit-ems' ), '', array( 'response' => 500 ) );
			}
			$candidate_sql = "SELECT id, student_code, full_name, user_id, course_slug, batch_code
				FROM {$wpdb->prefix}advit_students
				WHERE archived = 0 AND status = 'active'
				AND (remarks IS NULL OR remarks NOT LIKE %s)
				AND COALESCE(batch_code, '') <> %s";
			$candidate_params = array( '%DEMO DATA%', (string) $selected_batch->name );
			if ( '' !== $student_search ) {
				$search_like = '%' . $wpdb->esc_like( $student_search ) . '%';
				$candidate_sql .= ' AND (full_name LIKE %s OR student_code LIKE %s OR email LIKE %s)';
				array_push( $candidate_params, $search_like, $search_like, $search_like );
			}
			if ( $teacher_only ) {
				$candidate_sql .= " AND COALESCE(batch_code, '') = ''";
			}
			$candidate_sql .= ' ORDER BY full_name ASC LIMIT 500';
			$candidates = $wpdb->get_results( $wpdb->prepare( $candidate_sql, $candidate_params ) );
			if ( '' !== $wpdb->last_error ) {
				error_log( 'ADVIT batch roster candidate query failed: ' . $wpdb->last_error );
				wp_die( esc_html__( 'The student search could not be completed. Please try again or contact the site administrator.', 'advit-ems' ), '', array( 'response' => 500 ) );
			}
		}
		?>
		<div class="advit-portal-card" id="advit-batch-roster">
			<h2><?php esc_html_e( 'Manage batch students', 'advit-ems' ); ?></h2>
			<p><?php esc_html_e( 'Choose a real batch to view its active students, add someone, move them from another batch, or remove them. A student can belong to one batch at a time.', 'advit-ems' ); ?></p>
			<?php if ( isset( $notices[ $notice ] ) ) : ?><p class="advit-class-notice" role="<?php echo esc_attr( in_array( $notices[ $notice ][0], array( 'error', 'warning' ), true ) ? 'alert' : 'status' ); ?>"><?php echo esc_html( $notices[ $notice ][1] ); ?></p><?php endif; ?>
			<?php if ( empty( $batches ) ) : ?>
				<p><?php esc_html_e( 'No active real batches are available yet. Create a batch first; demo preview batches cannot hold students.', 'advit-ems' ); ?></p>
			<?php else : ?>
				<form class="advit-portal-form" method="get" action="<?php echo esc_url( get_permalink() ?: home_url( '/' ) ); ?>">
					<label><?php esc_html_e( 'Select batch', 'advit-ems' ); ?><select name="manage_batch_id" required><option value=""><?php esc_html_e( 'Choose a batch', 'advit-ems' ); ?></option><?php foreach ( $batches as $batch ) : ?><option value="<?php echo esc_attr( (string) $batch->id ); ?>" <?php selected( (int) $batch->id, $batch_id ); ?>><?php echo esc_html( $batch->name . ' · ' . self::course( (string) $batch->course_slug ) ); ?></option><?php endforeach; ?></select></label>
					<?php if ( $batch_id > 0 ) : ?><label><?php esc_html_e( 'Find student by name, code, or email', 'advit-ems' ); ?><input name="student_search" value="<?php echo esc_attr( $student_search ); ?>" maxlength="100"></label><?php endif; ?>
					<button class="advit-portal-button" type="submit"><?php esc_html_e( 'View roster', 'advit-ems' ); ?></button>
				</form>
				<?php if ( $selected_batch ) : ?>
					<h3><?php echo esc_html( (string) $selected_batch->name ); ?> <small><?php printf( esc_html__( '%1$d active students · %2$d / %3$d seats occupied', 'advit-ems' ), count( $students ), $occupancy, (int) $selected_batch->capacity ); ?></small></h3>
					<?php if ( empty( $students ) ) : ?>
						<p><?php esc_html_e( 'No active students are assigned to this batch yet.', 'advit-ems' ); ?></p>
					<?php else : ?>
						<div class="advit-portal-table-wrap"><table class="advit-portal-table"><thead><tr><th><?php esc_html_e( 'Student', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Course', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Action', 'advit-ems' ); ?></th></tr></thead><tbody>
							<?php foreach ( $students as $student ) : ?>
								<tr><td><strong><?php echo esc_html( (string) $student->full_name ); ?></strong><br><small><?php echo esc_html( (string) $student->student_code . ' · ' . (string) $student->email ); ?><?php if ( ! $student->user_id ) : ?><br><?php esc_html_e( 'No linked portal login', 'advit-ems' ); ?><?php endif; ?></small></td><td><?php echo esc_html( self::course( (string) $student->course_slug ) ); ?></td><td>
									<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
										<?php wp_nonce_field( 'advit_manage_batch_roster_' . (int) $selected_batch->id ); ?><input type="hidden" name="action" value="advit_portal_manage_batch_roster"><input type="hidden" name="batch_id" value="<?php echo esc_attr( (string) $selected_batch->id ); ?>"><input type="hidden" name="student_id" value="<?php echo esc_attr( (string) $student->id ); ?>"><input type="hidden" name="roster_action" value="remove"><input type="hidden" name="return_to" value="<?php echo esc_url( $roster_url ); ?>">
										<button class="button" type="submit"><?php esc_html_e( 'Remove from batch', 'advit-ems' ); ?></button>
									</form>
								</td></tr>
							<?php endforeach; ?>
						</tbody></table></div>
					<?php endif; ?>
					<?php if ( empty( $candidates ) ) : ?>
						<p><?php echo '' === $student_search ? esc_html__( 'No other active students are in the first results. Search by name, code, or email to find a student.', 'advit-ems' ) : esc_html__( 'No matching active students are available to add.', 'advit-ems' ); ?></p>
					<?php else : ?>
						<form class="advit-portal-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
							<?php wp_nonce_field( 'advit_manage_batch_roster_' . (int) $selected_batch->id ); ?><input type="hidden" name="action" value="advit_portal_manage_batch_roster"><input type="hidden" name="batch_id" value="<?php echo esc_attr( (string) $selected_batch->id ); ?>"><input type="hidden" name="roster_action" value="assign"><input type="hidden" name="return_to" value="<?php echo esc_url( $roster_url ); ?>">
							<label><?php esc_html_e( 'Add or move a student', 'advit-ems' ); ?><select name="student_id" required><option value=""><?php esc_html_e( 'Choose an active student', 'advit-ems' ); ?></option><?php foreach ( $candidates as $candidate ) : ?><option value="<?php echo esc_attr( (string) $candidate->id ); ?>"><?php echo esc_html( $candidate->full_name . ' · ' . $candidate->student_code . ( $candidate->batch_code ? ' · ' . sprintf( __( 'currently: %s', 'advit-ems' ), $candidate->batch_code ) : ' · ' . __( 'unassigned', 'advit-ems' ) ) . ( $candidate->user_id ? '' : ' · ' . __( 'no portal login', 'advit-ems' ) ) ); ?></option><?php endforeach; ?></select></label>
							<p class="description"><?php esc_html_e( 'Selecting a student already in another batch moves them to this batch and cancels their previous batch access.', 'advit-ems' ); ?></p>
							<button class="advit-portal-button" type="submit"><?php esc_html_e( 'Assign student to this batch', 'advit-ems' ); ?></button>
						</form>
					<?php endif; ?>
				<?php endif; ?>
			<?php endif; ?>
		</div>
		<?php
	}

	private static function finance_dashboard( bool $collapsible = false ): void {
		global $wpdb;
		$today = current_time( 'Y-m-d' );
		$year_start = substr( $today, 0, 4 ) . '-01-01';
		$payments_table = $wpdb->prefix . 'advit_payments';
		$income = (float) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COALESCE(SUM(amount),0) FROM {$wpdb->prefix}advit_payments WHERE status = 'verified' AND payment_date BETWEEN %s AND %s",
				$year_start,
				$today
			)
		);
		$expenses = (float) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COALESCE(SUM(amount),0) FROM {$wpdb->prefix}advit_expenses WHERE status = 'approved' AND voided = 0 AND expense_date BETWEEN %s AND %s",
				$year_start,
				$today
			)
		);
		$receivables = $wpdb->get_row(
			"SELECT COALESCE(SUM(s.total_fee - GREATEST(
				s.total_paid,
				COALESCE((SELECT SUM(p.amount) FROM {$payments_table} p WHERE p.student_id = s.id AND p.status = 'verified'), 0)
			)),0) AS balance
			FROM {$wpdb->prefix}advit_students s
			WHERE s.archived = 0
				AND s.billing_mode = 'paid'
				AND s.total_fee > GREATEST(
					s.total_paid,
					COALESCE((SELECT SUM(p.amount) FROM {$payments_table} p WHERE p.student_id = s.id AND p.status = 'verified'), 0)
				)
				AND (s.remarks IS NULL OR s.remarks NOT LIKE '%DEMO DATA%')"
		);
		$pending_submissions = (int) $wpdb->get_var(
			"SELECT COUNT(*) FROM {$wpdb->prefix}advit_payment_submissions WHERE status = 'pending'"
		);
		$income_transactions = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$wpdb->prefix}advit_payments WHERE status = 'verified' AND payment_date BETWEEN %s AND %s",
				$year_start,
				$today
			)
		);
		?>
		<div class="advit-finance-dashboard" id="advit-dashboard-finance">
			<nav class="advit-finance-nav" aria-label="<?php esc_attr_e( 'Accounts dashboard sections', 'advit-ems' ); ?>">
			<a href="#advit-finance-overview" class="is-active" aria-current="location"><svg viewBox="0 0 20 20" fill="none" aria-hidden="true" focusable="false"><rect x="2.5" y="2.5" width="6" height="6" rx="1.5" stroke="currentColor" stroke-width="1.6"/><rect x="11.5" y="2.5" width="6" height="6" rx="1.5" stroke="currentColor" stroke-width="1.6"/><rect x="2.5" y="11.5" width="6" height="6" rx="1.5" stroke="currentColor" stroke-width="1.6"/><rect x="11.5" y="11.5" width="6" height="6" rx="1.5" stroke="currentColor" stroke-width="1.6"/></svg><span><?php esc_html_e( 'Overview', 'advit-ems' ); ?></span></a>
			<a href="#advit-accounting-ledger"><svg viewBox="0 0 20 20" fill="none" aria-hidden="true" focusable="false"><path d="M3 4.5h14M3 10h14M3 15.5h14" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/><circle cx="5" cy="4.5" r=".8" fill="currentColor"/><circle cx="5" cy="10" r=".8" fill="currentColor"/><circle cx="5" cy="15.5" r=".8" fill="currentColor"/></svg><span><?php esc_html_e( 'Transactions & ledger', 'advit-ems' ); ?></span></a>
			<a href="#advit-finance-receivables"><svg viewBox="0 0 20 20" fill="none" aria-hidden="true" focusable="false"><rect x="2.5" y="4.5" width="15" height="11" rx="2" stroke="currentColor" stroke-width="1.6"/><path d="M2.8 8h14.4M6 12h3" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/><circle cx="14" cy="12" r="1" fill="currentColor"/></svg><span><?php esc_html_e( 'Student balances', 'advit-ems' ); ?></span></a>
			<a href="<?php echo esc_url( advit_user_can( 'expenses', 'add' ) ? '#advit-finance-expenses' : '#advit-accounting-ledger' ); ?>"><svg viewBox="0 0 20 20" fill="none" aria-hidden="true" focusable="false"><path d="M5 2.8h7l3 3v11.4H5V2.8Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/><path d="M12 2.8v3h3M7.5 9h5M7.5 12h5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg><span><?php esc_html_e( 'Expenses', 'advit-ems' ); ?></span></a>
			<a href="#advit-finance-reports"><svg viewBox="0 0 20 20" fill="none" aria-hidden="true" focusable="false"><path d="M3 16.5h14M4.5 14V9.5h3V14M8.5 14V5.5h3V14M12.5 14v-7h3v7" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg><span><?php esc_html_e( 'Reports', 'advit-ems' ); ?></span></a>
				<?php if ( advit_user_can( 'payments', 'approve' ) && self::can_access_wordpress_admin( wp_get_current_user() ) ) : ?>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=advit-student-payments' ) ); ?>"><svg viewBox="0 0 20 20" fill="none" aria-hidden="true" focusable="false"><circle cx="10" cy="10" r="7.5" stroke="currentColor" stroke-width="1.6"/><path d="m6.8 10.1 2.1 2.1 4.5-4.6" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg><span><?php esc_html_e( 'QR payment reviews', 'advit-ems' ); ?></span></a>
				<?php endif; ?>
			</nav>
			<p class="advit-finance-data-note"><?php esc_html_e( 'Reports use recorded ADVIT transactions. Separate bank balances and vendor-payable settlements are not currently tracked.', 'advit-ems' ); ?></p>
			<?php if ( $collapsible ) : ?>
				<details class="advit-finance-overview advit-dashboard-section-disclosure" id="advit-finance-overview" aria-labelledby="advit-finance-overview-title">
					<summary class="advit-finance-section-heading">
						<div><span class="advit-finance-eyebrow"><?php esc_html_e( 'ADVIT FINANCE', 'advit-ems' ); ?></span><h2 id="advit-finance-overview-title"><?php esc_html_e( 'Accounts overview', 'advit-ems' ); ?></h2></div>
						<p><?php printf( esc_html__( 'Verified collections and approved office expenses · January 1 to %s', 'advit-ems' ), esc_html( wp_date( 'M j, Y', strtotime( $today ) ) ) ); ?></p>
						<span class="advit-dashboard-disclosure-icon" aria-hidden="true"></span>
					</summary>
					<div class="advit-dashboard-section-content">
			<?php else : ?>
				<section class="advit-finance-overview" id="advit-finance-overview" aria-labelledby="advit-finance-overview-title">
					<div class="advit-finance-section-heading">
						<div><span class="advit-finance-eyebrow"><?php esc_html_e( 'ADVIT FINANCE', 'advit-ems' ); ?></span><h2 id="advit-finance-overview-title"><?php esc_html_e( 'Accounts overview', 'advit-ems' ); ?></h2></div>
						<p><?php printf( esc_html__( 'Verified collections and approved office expenses · January 1 to %s', 'advit-ems' ), esc_html( wp_date( 'M j, Y', strtotime( $today ) ) ) ); ?></p>
					</div>
			<?php endif; ?>
				<div class="advit-finance-stat-grid">
					<?php self::kpi( __( 'Total income', 'advit-ems' ), self::money( $income ) ); ?>
					<?php self::kpi( __( 'Total expenses', 'advit-ems' ), self::money( $expenses ) ); ?>
					<?php self::kpi( __( 'Net income', 'advit-ems' ), self::money( $income - $expenses ) ); ?>
					<?php self::kpi( __( 'Outstanding student balances', 'advit-ems' ), self::money( $receivables ? $receivables->balance : 0 ) ); ?>
					<?php self::kpi( __( 'QR payments awaiting review', 'advit-ems' ), (string) $pending_submissions ); ?>
					<?php self::kpi( __( 'Verified transactions this year', 'advit-ems' ), (string) $income_transactions ); ?>
				</div>
			<?php if ( $collapsible ) : ?>
					</div>
				</details>
			<?php else : ?>
				</section>
			<?php endif; ?>
			<div class="advit-finance-chart-grid" id="advit-finance-reports">
				<?php self::income_expense_chart(); ?>
				<?php self::expense_breakdown_chart( $year_start, $today ); ?>
			</div>
			<?php self::render_finance_receivables(); ?>
		<?php
		$expense_notice = isset( $_GET['advit_expense_status'] ) && is_string( $_GET['advit_expense_status'] ) ? sanitize_key( wp_unslash( $_GET['advit_expense_status'] ) ) : '';
		$edit_expense_id = isset( $_GET['advit_expense_edit'] ) ? absint( $_GET['advit_expense_edit'] ) : 0;
		$editing_expense = null;
		if ( $edit_expense_id > 0 ) {
			$editing_expense = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}advit_expenses WHERE id = %d AND voided = 0", $edit_expense_id ) );
			if ( $editing_expense && ! self::can_manage_expense( $editing_expense, 'edit' ) ) {
				$editing_expense = null;
			}
		}
		$expense_rows = $wpdb->get_results(
			"SELECT e.*, u.display_name AS added_by_name FROM {$wpdb->prefix}advit_expenses e LEFT JOIN {$wpdb->users} u ON u.ID = e.added_by WHERE e.voided = 0 ORDER BY e.expense_date DESC, e.id DESC LIMIT 100"
		);
		?>
		<?php if ( advit_user_can( 'expenses', 'add' ) ) : ?>
			<div class="advit-portal-card" id="advit-finance-expenses"><h2><?php echo $editing_expense ? esc_html__( 'Edit office expense', 'advit-ems' ) : esc_html__( 'Add office expense', 'advit-ems' ); ?></h2>
				<?php if ( 'saved' === $expense_notice ) : ?><p class="advit-profile-save-notice is-success" role="status"><?php esc_html_e( 'Expense saved successfully.', 'advit-ems' ); ?></p><?php elseif ( 'updated' === $expense_notice ) : ?><p class="advit-profile-save-notice is-success" role="status"><?php esc_html_e( 'Expense updated successfully.', 'advit-ems' ); ?></p><?php elseif ( 'deleted' === $expense_notice ) : ?><p class="advit-profile-save-notice is-success" role="status"><?php esc_html_e( 'Expense deleted successfully.', 'advit-ems' ); ?></p><?php endif; ?>
				<form class="advit-portal-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<?php wp_nonce_field( 'advit_portal_add_expense' ); ?><input type="hidden" name="action" value="advit_portal_add_expense"><input type="hidden" name="expense_id" value="<?php echo esc_attr( (string) ( $editing_expense->id ?? 0 ) ); ?>">
					<label><?php esc_html_e( 'Title', 'advit-ems' ); ?><input name="title" maxlength="160" value="<?php echo esc_attr( (string) ( $editing_expense->title ?? '' ) ); ?>" required></label>
					<label><?php esc_html_e( 'Category', 'advit-ems' ); ?><select name="category"><?php foreach ( array( 'Office Rent', 'Electricity', 'Internet', 'Teacher Salary', 'Staff Salary', 'Stationery', 'Printing', 'Marketing', 'Maintenance', 'Miscellaneous' ) as $category ) : ?><option value="<?php echo esc_attr( $category ); ?>" <?php selected( (string) ( $editing_expense->category ?? 'Office Rent' ), $category ); ?>><?php echo esc_html( $category ); ?></option><?php endforeach; ?></select></label>
					<label><?php esc_html_e( 'Amount (NPR)', 'advit-ems' ); ?><input type="number" name="amount" min="0.01" step="0.01" value="<?php echo esc_attr( (string) ( $editing_expense->amount ?? '' ) ); ?>" required></label>
					<label><?php esc_html_e( 'Expense date', 'advit-ems' ); ?><input type="date" name="expense_date" value="<?php echo esc_attr( (string) ( $editing_expense->expense_date ?? current_time( 'Y-m-d' ) ) ); ?>" required></label>
					<label><?php esc_html_e( 'Paid to', 'advit-ems' ); ?><input name="paid_to" maxlength="160" value="<?php echo esc_attr( (string) ( $editing_expense->paid_to ?? '' ) ); ?>"></label>
					<label><?php esc_html_e( 'Payment method', 'advit-ems' ); ?><select name="payment_method"><?php foreach ( Advit_Payments::METHODS as $method => $label ) : ?><option value="<?php echo esc_attr( $method ); ?>" <?php selected( (string) ( $editing_expense->payment_method ?? '' ), $method ); ?>><?php echo esc_html( $label ); ?></option><?php endforeach; ?></select></label>
					<label><?php esc_html_e( 'Voucher / bill reference (optional)', 'advit-ems' ); ?><input name="voucher_number" maxlength="64" value="<?php echo esc_attr( (string) ( $editing_expense->voucher_number ?? '' ) ); ?>"></label>
					<label><?php esc_html_e( 'Expense details', 'advit-ems' ); ?><input name="description" maxlength="240" value="<?php echo esc_attr( (string) ( $editing_expense->description ?? '' ) ); ?>"></label>
					<button class="advit-portal-button" type="submit"><?php echo $editing_expense ? esc_html__( 'Update expense', 'advit-ems' ) : esc_html__( 'Save expense', 'advit-ems' ); ?></button>
					<?php if ( $editing_expense ) : ?><a class="advit-management-link" href="<?php echo esc_url( remove_query_arg( 'advit_expense_edit' ) . '#advit-finance-expenses' ); ?>"><?php esc_html_e( 'Cancel edit', 'advit-ems' ); ?></a><?php endif; ?>
				</form>
				<h3><?php esc_html_e( 'Saved office expenses', 'advit-ems' ); ?></h3>
				<?php if ( empty( $expense_rows ) ) : ?>
					<p><?php esc_html_e( 'No office expenses have been recorded yet.', 'advit-ems' ); ?></p>
				<?php else : ?>
					<div class="advit-portal-table-wrap"><table class="advit-portal-table"><thead><tr><th><?php esc_html_e( 'Date', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Expense', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Paid to / details', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Status', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Amount', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Actions', 'advit-ems' ); ?></th></tr></thead><tbody>
					<?php foreach ( (array) $expense_rows as $expense_row ) : ?>
						<tr><td><?php echo esc_html( (string) $expense_row->expense_date ); ?></td><td><strong><?php echo esc_html( (string) $expense_row->title ); ?></strong><br><small><?php echo esc_html( (string) $expense_row->category ); ?></small></td><td><?php echo esc_html( trim( (string) $expense_row->paid_to . ' · ' . (string) $expense_row->description ) ); ?></td><td><?php echo esc_html( ucfirst( (string) $expense_row->status ) ); ?></td><td><?php echo esc_html( self::money( $expense_row->amount ) ); ?></td><td>
							<?php if ( self::can_manage_expense( $expense_row, 'edit' ) ) : ?><a class="advit-management-link" href="<?php echo esc_url( add_query_arg( 'advit_expense_edit', (int) $expense_row->id ) . '#advit-finance-expenses' ); ?>"><?php esc_html_e( 'Edit', 'advit-ems' ); ?></a><?php endif; ?>
							<?php if ( self::can_manage_expense( $expense_row, 'delete' ) ) : ?><form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('<?php echo esc_js( __( 'Delete this expense record?', 'advit-ems' ) ); ?>');"><?php wp_nonce_field( 'advit_portal_delete_expense_' . (int) $expense_row->id ); ?><input type="hidden" name="action" value="advit_portal_delete_expense"><input type="hidden" name="expense_id" value="<?php echo esc_attr( (string) $expense_row->id ); ?>"><button class="advit-management-link is-danger" type="submit"><?php esc_html_e( 'Delete', 'advit-ems' ); ?></button></form><?php endif; ?>
						</td></tr>
					<?php endforeach; ?>
					</tbody></table></div>
				<?php endif; ?>
			</div>
		<?php endif; ?>
		<?php if ( advit_user_can( 'payments', 'add' ) ) : ?>
			<?php self::render_payment_form(); ?>
		<?php endif; ?>
		<?php self::render_financial_ledger(); ?>
		</div>
		<?php
	}

	private static function render_finance_receivables(): void {
		global $wpdb;
		$payments_table = $wpdb->prefix . 'advit_payments';
		$students = $wpdb->get_results(
			"SELECT s.student_code, s.full_name, s.course_slug, s.total_fee,
				GREATEST(
					s.total_paid,
					COALESCE((SELECT SUM(p.amount) FROM {$payments_table} p WHERE p.student_id = s.id AND p.status = 'verified'), 0)
				) AS total_paid
				FROM {$wpdb->prefix}advit_students s
				WHERE s.archived = 0
					AND s.billing_mode = 'paid'
					AND s.total_fee > GREATEST(
						s.total_paid,
						COALESCE((SELECT SUM(p.amount) FROM {$payments_table} p WHERE p.student_id = s.id AND p.status = 'verified'), 0)
					)
					AND (s.remarks IS NULL OR s.remarks NOT LIKE '%DEMO DATA%')
				ORDER BY (s.total_fee - GREATEST(
					s.total_paid,
					COALESCE((SELECT SUM(p.amount) FROM {$payments_table} p WHERE p.student_id = s.id AND p.status = 'verified'), 0)
				)) DESC, s.full_name ASC
				LIMIT 10"
		);
		foreach ( $students as $student ) {
			$student->balance = (float) $student->total_fee - (float) $student->total_paid;
		}
		?>
		<section class="advit-portal-card advit-finance-receivables" id="advit-finance-receivables" aria-labelledby="advit-finance-receivables-title">
			<h2 id="advit-finance-receivables-title"><?php esc_html_e( 'Student balances due', 'advit-ems' ); ?></h2>
			<p><?php esc_html_e( 'Paid-course students with a remaining fee balance. Amounts are calculated from each student record.', 'advit-ems' ); ?></p>
			<?php if ( empty( $students ) ) : ?>
				<p><?php esc_html_e( 'No outstanding student balances were found.', 'advit-ems' ); ?></p>
			<?php else : ?>
				<div class="advit-portal-table-wrap"><table class="advit-portal-table"><thead><tr><th><?php esc_html_e( 'Student', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Course', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Course fee', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Paid', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Balance due', 'advit-ems' ); ?></th></tr></thead><tbody>
				<?php foreach ( $students as $student ) : ?>
					<tr><td><?php echo esc_html( (string) $student->student_code . ' — ' . (string) $student->full_name ); ?></td><td><?php echo esc_html( self::course( (string) $student->course_slug ) ); ?></td><td><?php echo esc_html( self::money( $student->total_fee ) ); ?></td><td><?php echo esc_html( self::money( $student->total_paid ) ); ?></td><td><strong><?php echo esc_html( self::money( $student->balance ) ); ?></strong></td></tr>
				<?php endforeach; ?>
				</tbody></table></div>
				<p class="advit-finance-footnote"><?php esc_html_e( 'Showing the 10 largest outstanding balances. This is a student-fee receivable view, not a vendor-payables register.', 'advit-ems' ); ?></p>
			<?php endif; ?>
		</section>
		<?php
	}

	private static function expense_breakdown_chart( string $date_from, string $date_to ): void {
		global $wpdb;
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT COALESCE(NULLIF(TRIM(category), ''), 'Other') AS category, SUM(amount) AS total FROM {$wpdb->prefix}advit_expenses WHERE status = 'approved' AND voided = 0 AND expense_date BETWEEN %s AND %s GROUP BY COALESCE(NULLIF(TRIM(category), ''), 'Other') ORDER BY total DESC",
				$date_from,
				$date_to
			)
		);
		$palette = array( '#1d70b8', '#e65e4f', '#27a873', '#9d61b5', '#e5a331', '#4b9d9a', '#7b8794' );
		$total = 0.0;
		foreach ( $rows as $row ) {
			$total += (float) $row->total;
		}
		$segments = array();
		$legend = array();
		$start_angle = 0.0;
		foreach ( $rows as $index => $row ) {
			$amount = (float) $row->total;
			$share = $total > 0 ? $amount / $total : 0.0;
			$end_angle = $start_angle + ( $share * 360 );
			$color = $palette[ $index % count( $palette ) ];
			$segments[] = sprintf(
				'%s %sdeg %sdeg',
				$color,
				number_format( $start_angle, 2, '.', '' ),
				number_format( $end_angle, 2, '.', '' )
			);
			$legend[] = array(
				'category' => (string) $row->category,
				'amount' => $amount,
				'percent' => (int) round( $share * 100 ),
				'color' => $color,
			);
			$start_angle = $end_angle;
		}
		$gradient = $segments ? 'conic-gradient(' . implode( ', ', $segments ) . ')' : 'conic-gradient(#e9edf3 0deg 360deg)';
		?>
		<section class="advit-portal-card advit-expense-breakdown" aria-labelledby="advit-expense-breakdown-title">
			<h2 id="advit-expense-breakdown-title"><?php esc_html_e( 'Expense breakdown', 'advit-ems' ); ?></h2>
			<p><?php esc_html_e( 'Approved office expenses by category · this year', 'advit-ems' ); ?></p>
			<?php if ( empty( $legend ) ) : ?>
				<p class="advit-finance-empty"><?php esc_html_e( 'No approved expense records are available for this year yet.', 'advit-ems' ); ?></p>
			<?php else : ?>
				<div class="advit-expense-breakdown-content">
					<div class="advit-expense-pie" role="img" aria-label="<?php echo esc_attr( sprintf( __( 'Approved expenses total %s, split by category.', 'advit-ems' ), self::money( $total ) ) ); ?>" style="--advit-pie-gradient:<?php echo esc_attr( $gradient ); ?>"></div>
					<ul class="advit-expense-legend">
						<?php foreach ( $legend as $item ) : ?>
							<li><span class="advit-expense-swatch" style="--advit-expense-color:<?php echo esc_attr( $item['color'] ); ?>"></span><span class="advit-expense-category"><?php echo esc_html( $item['category'] ); ?><small><?php echo esc_html( (string) $item['percent'] ); ?>%</small></span><strong><?php echo esc_html( self::money( $item['amount'] ) ); ?></strong></li>
						<?php endforeach; ?>
					</ul>
				</div>
			<?php endif; ?>
		</section>
		<?php
	}

	private static function render_financial_ledger(): void {
		global $wpdb;
		$date_from = isset( $_GET['ledger_from'] ) && is_string( $_GET['ledger_from'] ) ? sanitize_text_field( wp_unslash( $_GET['ledger_from'] ) ) : '';
		$date_to = isset( $_GET['ledger_to'] ) && is_string( $_GET['ledger_to'] ) ? sanitize_text_field( wp_unslash( $_GET['ledger_to'] ) ) : '';
		$valid_date = static function ( string $date ): string {
			$parsed = '' !== $date ? DateTimeImmutable::createFromFormat( '!Y-m-d', $date ) : null;
			return '' === $date || ( $parsed && $parsed->format( 'Y-m-d' ) === $date ) ? $date : '';
		};
		$date_from = $valid_date( $date_from );
		$date_to = $valid_date( $date_to );

		$payment_where = array( "p.status IN ('verified','pending')" );
		$expense_where = array( 'e.voided = 0' );
		$payment_params = array();
		$expense_params = array();
		if ( '' !== $date_from ) {
			$payment_where[] = 'p.payment_date >= %s';
			$expense_where[] = 'e.expense_date >= %s';
			$payment_params[] = $date_from;
			$expense_params[] = $date_from;
		}
		if ( '' !== $date_to ) {
			$payment_where[] = 'p.payment_date <= %s';
			$expense_where[] = 'e.expense_date <= %s';
			$payment_params[] = $date_to;
			$expense_params[] = $date_to;
		}
		$payment_sql = "SELECT p.id, p.payment_date, p.amount, p.payment_method, p.receipt_number, p.note, p.status, s.full_name, s.student_code FROM {$wpdb->prefix}advit_payments p LEFT JOIN {$wpdb->prefix}advit_students s ON s.id = p.student_id WHERE " . implode( ' AND ', $payment_where ) . ' ORDER BY p.payment_date DESC, p.id DESC LIMIT 250';
		$expense_sql = "SELECT e.expense_date, e.title, e.category, e.amount, e.paid_to, e.voucher_number, e.description, e.status, u.display_name AS added_by FROM {$wpdb->prefix}advit_expenses e LEFT JOIN {$wpdb->users} u ON u.ID = e.added_by WHERE " . implode( ' AND ', $expense_where ) . ' ORDER BY e.expense_date DESC, e.id DESC LIMIT 250';
		$payments = $payment_params ? $wpdb->get_results( $wpdb->prepare( $payment_sql, ...$payment_params ) ) : $wpdb->get_results( $payment_sql );
		$expenses = $expense_params ? $wpdb->get_results( $wpdb->prepare( $expense_sql, ...$expense_params ) ) : $wpdb->get_results( $expense_sql );
		?>
		<div class="advit-portal-card" id="advit-accounting-ledger">
			<h2><?php esc_html_e( 'Transparent income and expense ledger', 'advit-ems' ); ?></h2>
			<p><?php esc_html_e( 'Income appears here with its student, payment purpose, receipt, method, and status. Expenses show their category, recipient, voucher number, and who entered them.', 'advit-ems' ); ?></p>
			<form class="advit-portal-form advit-ledger-filter" method="get">
				<label><?php esc_html_e( 'From', 'advit-ems' ); ?><input type="date" name="ledger_from" value="<?php echo esc_attr( $date_from ); ?>"></label>
				<label><?php esc_html_e( 'To', 'advit-ems' ); ?><input type="date" name="ledger_to" value="<?php echo esc_attr( $date_to ); ?>"></label>
				<button class="advit-portal-button" type="submit"><?php esc_html_e( 'Filter ledger', 'advit-ems' ); ?></button>
			</form>
			<h3><?php esc_html_e( 'Student income and payment receipts', 'advit-ems' ); ?></h3>
			<?php if ( empty( $payments ) ) : ?>
				<p><?php esc_html_e( 'No income records match this period.', 'advit-ems' ); ?></p>
			<?php else : ?>
				<div class="advit-portal-table-wrap"><table class="advit-portal-table"><thead><tr><th><?php esc_html_e( 'Date', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Student', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Purpose / note', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Receipt', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Method / status', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Amount', 'advit-ems' ); ?></th></tr></thead><tbody>
				<?php foreach ( $payments as $payment ) : ?>
					<?php
					$receipt_attachment = get_posts(
						array(
							'post_type'      => 'attachment',
							'post_status'    => 'private',
							'posts_per_page' => 1,
							'fields'         => 'ids',
							'meta_key'       => '_advit_payment_receipt_payment_id',
							'meta_value'     => (int) $payment->id,
							'no_found_rows'  => true,
						)
					);
					?>
					<tr><td><?php echo esc_html( (string) $payment->payment_date ); ?></td><td><?php echo esc_html( (string) $payment->full_name . ' (' . (string) $payment->student_code . ')' ); ?></td><td><?php echo esc_html( (string) $payment->note ); ?></td><td><?php echo esc_html( (string) $payment->receipt_number ); ?><?php if ( ! empty( $receipt_attachment ) ) : ?><br><a href="<?php echo esc_url( (string) get_edit_post_link( (int) $receipt_attachment[0], 'raw' ) ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'View receipt photo', 'advit-ems' ); ?></a><?php endif; ?></td><td><?php echo esc_html( ucfirst( (string) $payment->payment_method ) . ' / ' . ucfirst( (string) $payment->status ) ); ?></td><td><?php echo esc_html( self::money( $payment->amount ) ); ?></td></tr>
				<?php endforeach; ?>
				</tbody></table></div>
			<?php endif; ?>
			<h3><?php esc_html_e( 'Office expenses and vouchers', 'advit-ems' ); ?></h3>
			<?php if ( empty( $expenses ) ) : ?>
				<p><?php esc_html_e( 'No expense records match this period.', 'advit-ems' ); ?></p>
			<?php else : ?>
				<div class="advit-portal-table-wrap"><table class="advit-portal-table"><thead><tr><th><?php esc_html_e( 'Date', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Expense / category', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Recipient / details', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Voucher', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Status / added by', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Amount', 'advit-ems' ); ?></th></tr></thead><tbody>
				<?php foreach ( $expenses as $expense ) : ?>
					<tr><td><?php echo esc_html( (string) $expense->expense_date ); ?></td><td><?php echo esc_html( (string) $expense->title . ' / ' . (string) $expense->category ); ?></td><td><?php echo esc_html( trim( (string) $expense->paid_to . ' ' . (string) $expense->description ) ); ?></td><td><?php echo esc_html( (string) $expense->voucher_number ); ?></td><td><?php echo esc_html( ucfirst( (string) $expense->status ) . ' / ' . (string) $expense->added_by ); ?></td><td><?php echo esc_html( self::money( $expense->amount ) ); ?></td></tr>
				<?php endforeach; ?>
				</tbody></table></div>
			<?php endif; ?>
			<p><?php esc_html_e( 'Showing the latest 250 entries per table. Use the date filters to review a specific period.', 'advit-ems' ); ?></p>
		</div>
		<?php
	}

	private static function render_payment_form(): void {
		global $wpdb;
		$payments_table = $wpdb->prefix . 'advit_payments';
		$students = $wpdb->get_results(
			"SELECT s.id, s.student_code, s.full_name, s.batch_code, s.total_fee, s.total_paid,
				GREATEST(
					s.total_paid,
					COALESCE((SELECT SUM(p.amount) FROM {$payments_table} p WHERE p.student_id = s.id AND p.status = 'verified'), 0)
				) AS effective_total_paid
				FROM {$wpdb->prefix}advit_students s
				WHERE s.archived = 0
					AND s.status = 'active'
					AND s.user_id > 0
					AND (s.remarks IS NULL OR s.remarks NOT LIKE '%DEMO DATA%')
				ORDER BY s.full_name ASC
				LIMIT 200"
		);
		?>
		<div class="advit-portal-card" id="advit-finance-income">
			<h2><?php esc_html_e( 'Record student income', 'advit-ems' ); ?></h2>
			<p><?php esc_html_e( 'Only record a payment after funds have been received. Cash and other payments can be recorded in multiple installments until the course fee is paid.', 'advit-ems' ); ?></p>
			<form class="advit-portal-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php wp_nonce_field( 'advit_portal_add_payment' ); ?>
				<input type="hidden" name="action" value="advit_portal_add_payment">
				<label>
					<?php esc_html_e( 'Student', 'advit-ems' ); ?>
					<select name="student_id" required>
						<option value=""><?php esc_html_e( 'Select a student', 'advit-ems' ); ?></option>
						<?php foreach ( $students as $student ) : ?>
							<?php
							$effective_paid = (float) $student->effective_total_paid;
							$course_fee = (float) $student->total_fee;
							$balance = max( 0.0, $course_fee - $effective_paid );
							$payment_status = $course_fee <= 0
								? __( 'No fee set', 'advit-ems' )
								: ( $effective_paid >= $course_fee ? __( 'Complete', 'advit-ems') : ( $effective_paid > 0 ? __( 'Partial', 'advit-ems' ) : __( 'Unpaid', 'advit-ems' ) ) );
							?>
							<option value="<?php echo esc_attr( (string) $student->id ); ?>">
								<?php echo esc_html( sprintf(
									'%1$s — %2$s | Batch: %3$s | Fee: NPR %4$s | Paid: NPR %5$s | Due: NPR %6$s | %7$s',
									(string) $student->student_code,
									(string) $student->full_name,
									'' !== (string) $student->batch_code ? (string) $student->batch_code : __( 'Not assigned', 'advit-ems' ),
									number_format_i18n( $course_fee, 2 ),
									number_format_i18n( $effective_paid, 2 ),
									number_format_i18n( $balance, 2 ),
									$payment_status
								) ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</label>
				<label><?php esc_html_e( 'Amount (NPR)', 'advit-ems' ); ?><input type="number" name="amount" min="0.01" step="0.01" required></label>
				<label><?php esc_html_e( 'Payment method', 'advit-ems' ); ?><select name="method"><?php foreach ( Advit_Payments::METHODS as $key => $label ) : ?><option value="<?php echo esc_attr( $key ); ?>" <?php selected( 'cash', $key ); ?>><?php echo esc_html( $label ); ?></option><?php endforeach; ?></select></label>
				<label><?php esc_html_e( 'Note / transaction reference', 'advit-ems' ); ?><input name="note" maxlength="240" placeholder="<?php esc_attr_e( 'Hand cash receipt / voucher number', 'advit-ems' ); ?>"></label>
				<label><?php esc_html_e( 'Receipt photo (JPG, PNG or WebP, max 5 MB)', 'advit-ems' ); ?><input type="file" name="payment_receipt" accept="image/jpeg,image/png,image/webp"></label>
				<button class="advit-portal-button" type="submit"><?php esc_html_e( 'Record verified income', 'advit-ems' ); ?></button>
			</form>
		</div>
		<?php
	}

	public static function handle_add_payment(): void {
		Advit_Roles::require_capability( 'payments', 'add' );
		check_admin_referer( 'advit_portal_add_payment' );
		$receipt_attachment_id = 0;
		if ( ! empty( $_FILES['payment_receipt']['name'] ) ) {
			$file = $_FILES['payment_receipt'];
			if ( ! isset( $file['error'] ) || UPLOAD_ERR_OK !== (int) $file['error'] || (int) ( $file['size'] ?? 0 ) <= 0 || (int) $file['size'] > 5 * 1024 * 1024 ) {
				wp_die( esc_html__( 'The receipt photo must be JPG, PNG or WebP and 5 MB or smaller.', 'advit-ems' ), '', array( 'response' => 400 ) );
			}
			$allowed_mimes = array( 'jpg|jpeg|jpe' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp' );
			$check = wp_check_filetype_and_ext( (string) $file['tmp_name'], (string) $file['name'], $allowed_mimes );
			if ( empty( $check['type'] ) || ! in_array( $check['type'], array_values( $allowed_mimes ), true ) ) {
				wp_die( esc_html__( 'Upload a JPG, PNG or WebP receipt photo.', 'advit-ems' ), '', array( 'response' => 400 ) );
			}
			require_once ABSPATH . 'wp-admin/includes/file.php';
			require_once ABSPATH . 'wp-admin/includes/media.php';
			require_once ABSPATH . 'wp-admin/includes/image.php';
			$uploaded = wp_handle_upload( $file, array( 'test_form' => false, 'mimes' => $allowed_mimes ) );
			if ( ! is_array( $uploaded ) || isset( $uploaded['error'] ) ) {
				wp_die( esc_html__( 'The receipt photo could not be uploaded.', 'advit-ems' ), '', array( 'response' => 400 ) );
			}
			$receipt_attachment_id = (int) wp_insert_attachment(
				array(
					'post_mime_type' => (string) $uploaded['type'],
					'post_title'     => sanitize_text_field( 'Payment receipt ' . current_time( 'Ymd-His' ) ),
					'post_status'    => 'private',
				),
				(string) $uploaded['file']
			);
			if ( ! $receipt_attachment_id ) {
				@unlink( (string) $uploaded['file'] );
				wp_die( esc_html__( 'The receipt photo could not be saved.', 'advit-ems' ), '', array( 'response' => 500 ) );
			}
		}
		$result = Advit_Payments::add_payment(
			absint( $_POST['student_id'] ?? 0 ),
			(float) ( $_POST['amount'] ?? 0 ),
			sanitize_key( wp_unslash( $_POST['method'] ?? '' ) ),
			sanitize_text_field( wp_unslash( $_POST['note'] ?? '' ) )
		);
		if ( is_wp_error( $result ) ) {
			if ( $receipt_attachment_id > 0 ) {
				wp_delete_attachment( $receipt_attachment_id, true );
			}
			wp_die( esc_html( $result->get_error_message() ), '', array( 'response' => 400 ) );
		}
		if ( $receipt_attachment_id > 0 ) {
			update_post_meta( $receipt_attachment_id, '_advit_payment_receipt_payment_id', (int) $result );
		}
		$redirect = wp_get_referer() ?: home_url( '/' );
		wp_safe_redirect( add_query_arg( 'advit_payment_notice', 'saved', $redirect ) );
		exit;
	}

	private static function income_expense_chart(): void {
		global $wpdb;
		$labels = array();
		for ( $i = 5; $i >= 0; --$i ) {
			$month = wp_date( 'Y-m', strtotime( "-{$i} months", current_time( 'timestamp' ) ) );
			$labels[ $month ] = array( 'label' => wp_date( 'M', strtotime( $month . '-01' ) ), 'income' => 0.0, 'expenses' => 0.0 );
		}
		$start = array_key_first( $labels ) . '-01';
		$income_rows = $wpdb->get_results( $wpdb->prepare( "SELECT DATE_FORMAT(payment_date, '%%Y-%%m') AS period, SUM(amount) AS total FROM {$wpdb->prefix}advit_payments WHERE status = 'verified' AND payment_date >= %s GROUP BY period", $start ) );
		$expense_rows = $wpdb->get_results( $wpdb->prepare( "SELECT DATE_FORMAT(expense_date, '%%Y-%%m') AS period, SUM(amount) AS total FROM {$wpdb->prefix}advit_expenses WHERE status = 'approved' AND voided = 0 AND expense_date >= %s GROUP BY period", $start ) );
		foreach ( $income_rows as $row ) {
			if ( isset( $labels[ $row->period ] ) ) {
				$labels[ $row->period ]['income'] = (float) $row->total;
			}
		}
		foreach ( $expense_rows as $row ) {
			if ( isset( $labels[ $row->period ] ) ) {
				$labels[ $row->period ]['expenses'] = (float) $row->total;
			}
		}
		$max = 1.0;
		foreach ( $labels as $item ) {
			$max = max( $max, $item['income'], $item['expenses'] );
		}
		?>
		<div class="advit-portal-card"><h2><?php esc_html_e( 'Income vs expenses', 'advit-ems' ); ?></h2><p><?php esc_html_e( 'Verified payments and approved expense entries · 6 months', 'advit-ems' ); ?></p><div class="advit-chart" role="img" aria-label="<?php esc_attr_e( 'Six-month income versus expense chart', 'advit-ems' ); ?>"><?php foreach ( $labels as $month ) : ?><div class="advit-chart-month"><div class="advit-chart-bars"><i class="advit-income-bar" style="--height:<?php echo esc_attr( (string) round( $month['income'] / $max * 100 ) ); ?>%"></i><i class="advit-expense-bar" style="--height:<?php echo esc_attr( (string) round( $month['expenses'] / $max * 100 ) ); ?>%"></i></div><span><?php echo esc_html( $month['label'] ); ?></span></div><?php endforeach; ?></div><p class="advit-chart-legend"><span><?php esc_html_e( 'Income', 'advit-ems' ); ?></span><span><?php esc_html_e( 'Expenses', 'advit-ems' ); ?></span></p></div>
		<?php
	}

	public static function handle_add_expense(): void {
		check_admin_referer( 'advit_portal_add_expense' );
		global $wpdb;
		$expense_id = isset( $_POST['expense_id'] ) ? absint( $_POST['expense_id'] ) : 0;
		if ( 0 === $expense_id ) {
			Advit_Roles::require_capability( 'expenses', 'add' );
		}
		$title = sanitize_text_field( wp_unslash( $_POST['title'] ?? '' ) );
		$amount = round( (float) ( $_POST['amount'] ?? 0 ), 2 );
		$date = sanitize_text_field( wp_unslash( $_POST['expense_date'] ?? '' ) );
		$category = sanitize_text_field( wp_unslash( $_POST['category'] ?? 'Miscellaneous' ) );
		$method = sanitize_key( wp_unslash( $_POST['payment_method'] ?? 'cash' ) );
		$voucher_number = sanitize_text_field( wp_unslash( $_POST['voucher_number'] ?? '' ) );
		$description = sanitize_textarea_field( wp_unslash( $_POST['description'] ?? '' ) );
		$allowed_categories = array( 'Office Rent', 'Electricity', 'Internet', 'Teacher Salary', 'Staff Salary', 'Stationery', 'Printing', 'Marketing', 'Maintenance', 'Miscellaneous' );
		$parsed = DateTimeImmutable::createFromFormat( 'Y-m-d', $date );
		if ( '' === $title || $amount <= 0 || ! $parsed || $parsed->format( 'Y-m-d' ) !== $date || ! in_array( $category, $allowed_categories, true ) || ! array_key_exists( $method, Advit_Payments::METHODS ) ) {
			wp_die( esc_html__( 'Enter a valid title, positive amount, and date.', 'advit-ems' ), '', array( 'response' => 400 ) );
		}
		if ( '' === $voucher_number ) {
			$voucher_number = 'ADV-EXP-' . str_replace( '-', '', $date ) . '-' . strtoupper( wp_generate_password( 6, false, false ) );
		}
		$table = $wpdb->prefix . 'advit_expenses';
		$data = array(
			'title' => $title,
			'category' => $category,
			'amount' => $amount,
			'expense_date' => $date,
			'payment_method' => $method,
			'paid_to' => sanitize_text_field( wp_unslash( $_POST['paid_to'] ?? '' ) ),
			'description' => $description,
			'voucher_number' => $voucher_number,
			'updated_at' => current_time( 'mysql' ),
		);
		if ( $expense_id > 0 ) {
			$expense = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d AND voided = 0", $expense_id ) );
			if ( ! $expense || ! self::can_manage_expense( $expense, 'edit' ) ) {
				wp_die( esc_html__( 'You cannot edit this expense record.', 'advit-ems' ), '', array( 'response' => 403 ) );
			}
			$result = $wpdb->update( $table, $data, array( 'id' => $expense_id, 'voided' => 0 ) );
			$record_id = $expense_id;
			$notice = 'updated';
		} else {
			$data['added_by'] = get_current_user_id();
			$data['status'] = advit_user_can( 'expenses', 'approve' ) ? 'approved' : 'pending';
			$data['created_at'] = current_time( 'mysql' );
			$result = $wpdb->insert( $table, $data );
			$record_id = (int) $wpdb->insert_id;
			$notice = 'saved';
		}
		if ( false === $result ) {
			wp_die( esc_html__( 'Unable to save the expense. Please try again.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		advit_audit( $expense_id > 0 ? 'expense_updated' : 'expense_added', 'expenses', $record_id, array( 'amount' => $amount ) );
		self::notify_super_admin_expense( $record_id, $expense_id > 0 ? 'updated' : 'saved' );
		self::redirect_expense_status( $notice );
	}

	public static function handle_delete_expense(): void {
		$expense_id = isset( $_POST['expense_id'] ) ? absint( $_POST['expense_id'] ) : 0;
		check_admin_referer( 'advit_portal_delete_expense_' . $expense_id );
		global $wpdb;
		$table = $wpdb->prefix . 'advit_expenses';
		$expense = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT e.*, u.display_name AS added_by_name FROM {$table} e LEFT JOIN {$wpdb->users} u ON u.ID = e.added_by WHERE e.id = %d AND e.voided = 0",
				$expense_id
			)
		);
		if ( ! $expense || ! self::can_manage_expense( $expense, 'delete' ) ) {
			wp_die( esc_html__( 'You cannot delete this expense record.', 'advit-ems' ), '', array( 'response' => 403 ) );
		}
		$updated = $wpdb->update(
			$table,
			array( 'voided' => 1, 'updated_at' => current_time( 'mysql' ) ),
			array( 'id' => $expense_id, 'voided' => 0 ),
			array( '%d', '%s' ),
			array( '%d', '%d' )
		);
		if ( false === $updated || 0 === $updated ) {
			wp_die( esc_html__( 'The expense could not be deleted. Refresh and try again.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		advit_audit( 'expense_deleted', 'expenses', $expense_id, array( 'amount' => (float) $expense->amount ) );
		self::notify_super_admin_expense( $expense_id, 'deleted', $expense );
		self::redirect_expense_status( 'deleted' );
	}

	private static function can_manage_expense( object $expense, string $action ): bool {
		$user = wp_get_current_user();
		if ( self::can_access_wordpress_admin( $user ) ) {
			return true;
		}
		$is_owner = (int) $expense->added_by === get_current_user_id();
		if ( 'edit' === $action ) {
			return $is_owner && advit_user_can( 'expenses', 'edit' );
		}
		if ( 'delete' === $action ) {
			$is_finance_admin = in_array( 'advit_finance_admin', (array) $user->roles, true );
			return $is_owner && ( advit_user_can( 'expenses', 'delete' ) || $is_finance_admin );
		}
		return false;
	}

	private static function notify_super_admin_expense( int $expense_id, string $event, ?object $expense_snapshot = null ): void {
		global $wpdb;
		$expense = $expense_snapshot ?: $wpdb->get_row(
			$wpdb->prepare(
				"SELECT e.*, u.display_name AS added_by_name FROM {$wpdb->prefix}advit_expenses e LEFT JOIN {$wpdb->users} u ON u.ID = e.added_by WHERE e.id = %d",
				$expense_id
			)
		);
		if ( ! $expense ) {
			error_log( 'ADVIT expense summary notification skipped because expense #' . $expense_id . ' could not be loaded.' );
			return;
		}
		$labels = array(
			'saved' => __( 'New office expense saved', 'advit-ems' ),
			'updated' => __( 'Office expense updated', 'advit-ems' ),
			'deleted' => __( 'Office expense deleted', 'advit-ems' ),
		);
		$title = $labels[ $event ] ?? __( 'Office expense changed', 'advit-ems' );
		$message = sprintf(
			__( '%1$s · NPR %2$s · %3$s · %4$s · %5$s · Entered by %6$s', 'advit-ems' ),
			(string) $expense->title,
			number_format_i18n( (float) $expense->amount, 2 ),
			(string) $expense->category,
			(string) $expense->expense_date,
			(string) $expense->status,
			(string) ( $expense->added_by_name ?? wp_get_current_user()->display_name )
		);
		$admin_ids = get_users(
			array(
				'role__in' => array( 'advit_super_admin', 'administrator' ),
				'number' => -1,
				'fields' => 'ID',
			)
		);
		foreach ( (array) $admin_ids as $admin_id ) {
			$inserted = $wpdb->insert(
				$wpdb->prefix . 'advit_notifications',
				array(
					'user_id' => (int) $admin_id,
					'title' => $title,
					'message' => wp_html_excerpt( $message, 500, '' ),
					'link' => 'role-dashboard/#advit-dashboard-finance',
					'type' => 'expense_update',
					'is_read' => 0,
					'created_at' => current_time( 'mysql' ),
				),
				array( '%d', '%s', '%s', '%s', '%s', '%d', '%s' )
			);
			if ( false === $inserted ) {
				error_log( 'ADVIT expense notification failed for Super Admin #' . (int) $admin_id . ': ' . $wpdb->last_error );
			}
		}
		if ( class_exists( 'Advit_Account_Management' ) && function_exists( 'wp_mail' ) ) {
			$sent = wp_mail(
				Advit_Account_Management::admin_notification_email(),
				$title,
				$message . "\n" . __( 'Review the complete record in the Accounts dashboard.', 'advit-ems' )
			);
			if ( ! $sent ) {
				error_log( 'ADVIT expense summary email could not be sent for expense #' . $expense_id . '.' );
			}
		}
	}

	private static function redirect_expense_status( string $status ): void {
		$redirect = wp_get_referer() ?: home_url( '/' );
		$redirect = remove_query_arg( array( 'advit_expense_edit', 'advit_expense_status' ), $redirect );
		wp_safe_redirect( add_query_arg( 'advit_expense_status', $status, $redirect ) . '#advit-finance-expenses' );
		exit;
	}

	public static function handle_add_visit(): void {
		Advit_Roles::require_capability( 'inquiries', 'add' );
		check_admin_referer( 'advit_portal_add_visit' );
		global $wpdb;
		$name = sanitize_text_field( wp_unslash( $_POST['full_name'] ?? '' ) );
		$phone = sanitize_text_field( wp_unslash( $_POST['phone'] ?? '' ) );
		$email = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );
		$date = sanitize_text_field( wp_unslash( $_POST['visit_date'] ?? '' ) );
		$time = sanitize_text_field( wp_unslash( $_POST['visit_time'] ?? '' ) );
		$purpose = sanitize_text_field( wp_unslash( $_POST['purpose'] ?? '' ) );
		$student_id = absint( $_POST['student_id'] ?? 0 );
		$amount_due = round( (float) ( $_POST['amount_due'] ?? 0 ), 2 );
		$payment_status = sanitize_key( wp_unslash( $_POST['payment_status'] ?? 'pending' ) );
		$payment_method = sanitize_key( wp_unslash( $_POST['payment_method'] ?? '' ) );
		$payment_reference = mb_substr( sanitize_text_field( wp_unslash( $_POST['payment_reference'] ?? '' ) ), 0, 120 );
		$parsed_date = DateTimeImmutable::createFromFormat( '!Y-m-d', $date );
		$parsed_time = DateTimeImmutable::createFromFormat( '!H:i', $time );
		if ( '' === $name || ! $parsed_date || $parsed_date->format( 'Y-m-d' ) !== $date || ! $parsed_time || $parsed_time->format( 'H:i' ) !== $time ) {
			wp_die( esc_html__( 'Enter a visitor name and a valid visit date and time.', 'advit-ems' ), '', array( 'response' => 400 ) );
		}
		if ( '' !== $email && ! is_email( $email ) ) {
			wp_die( esc_html__( 'Enter a valid visitor email address.', 'advit-ems' ), '', array( 'response' => 400 ) );
		}
		if ( $amount_due < 0 || ! in_array( $payment_status, array( 'pending', 'paid' ), true ) ) {
			wp_die( esc_html__( 'Enter a valid payment amount and status.', 'advit-ems' ), '', array( 'response' => 400 ) );
		}
		if ( 'paid' === $payment_status && $amount_due <= 0 ) {
			wp_die( esc_html__( 'A paid visit must have an amount greater than zero.', 'advit-ems' ), '', array( 'response' => 400 ) );
		}
		if ( 'paid' === $payment_status && '' !== $payment_method && ! array_key_exists( $payment_method, Advit_Payments::METHODS ) ) {
			wp_die( esc_html__( 'Choose a valid payment method.', 'advit-ems' ), '', array( 'response' => 400 ) );
		}
		if ( $student_id > 0 ) {
			$student_exists = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}advit_students WHERE id = %d AND archived = 0", $student_id ) );
			if ( 1 !== $student_exists ) {
				wp_die( esc_html__( 'The selected student is no longer available.', 'advit-ems' ), '', array( 'response' => 400 ) );
			}
		}

		$inserted = $wpdb->insert(
			$wpdb->prefix . 'advit_frontdesk_visits',
			array(
				'visit_date' => $date,
				'visit_time' => $time . ':00',
				'full_name' => $name,
				'phone' => $phone,
				'email' => $email,
				'purpose' => $purpose,
				'status' => 'scheduled',
				'booking_source' => 'staff',
				'amount_due' => number_format( $amount_due, 2, '.', '' ),
				'payment_status' => $payment_status,
				'payment_reference' => $payment_reference,
				'payment_method' => $payment_method,
				'student_id' => $student_id,
				'payment_verified_at' => 'paid' === $payment_status ? current_time( 'mysql' ) : null,
				'payment_verified_by' => 'paid' === $payment_status ? get_current_user_id() : 0,
				'created_by' => get_current_user_id(),
				'created_at' => current_time( 'mysql' ),
			)
		);
		if ( false === $inserted ) {
			wp_die( esc_html__( 'Unable to save the visit. Please try again.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		$visit_id = (int) $wpdb->insert_id;
		$ledger_error = '';
		if ( 'paid' === $payment_status && $student_id > 0 ) {
			$method = '' !== $payment_method ? $payment_method : 'cash';
			$ledger_note = '' !== $payment_reference
				? sprintf( 'Front-desk booking #%d — %s', $visit_id, $payment_reference )
				: sprintf( 'Front-desk booking #%d', $visit_id );
			$ledger_result = Advit_Payments::add_payment( $student_id, $amount_due, $method, $ledger_note, $date );
			if ( is_wp_error( $ledger_result ) ) {
				$ledger_error = $ledger_result->get_error_message();
				error_log( 'ADVIT manual booking payment could not be linked to the student ledger: ' . $ledger_error );
			} else {
				advit_audit( 'frontdesk_booking_payment_ledger_linked', 'payments', (int) $ledger_result, array( 'visit_id' => $visit_id, 'student_id' => $student_id, 'amount' => $amount_due ) );
			}
		}
		advit_audit( 'frontdesk_visit_scheduled', 'inquiries', $visit_id, array( 'visit_date' => $date, 'visit_time' => $time, 'payment_status' => $payment_status, 'amount_due' => $amount_due, 'student_id' => $student_id, 'ledger_linked' => '' === $ledger_error ) );
		wp_safe_redirect( wp_get_referer() ?: home_url( '/' ) );
		exit;
	}

	public static function handle_save_batch(): void {
		check_admin_referer( 'advit_portal_save_batch' );
		global $wpdb;
		$batch_id = absint( $_POST['batch_id'] ?? 0 );
		Advit_Roles::require_capability( 'courses', $batch_id > 0 ? 'edit' : 'add' );

		$class_days_mode = sanitize_key( wp_unslash( $_POST['class_days_mode'] ?? '' ) );
		$class_days_input = 'daily' === $class_days_mode ? 'Daily' : sanitize_text_field( wp_unslash( $_POST['class_days'] ?? '' ) );
		$class_days = self::normalize_class_days( $class_days_input );
		$start_time = sanitize_text_field( wp_unslash( $_POST['start_time'] ?? '' ) );
		$end_time = sanitize_text_field( wp_unslash( $_POST['end_time'] ?? '' ) );
		$start_date = sanitize_text_field( wp_unslash( $_POST['start_date'] ?? '' ) );
		$end_date = sanitize_text_field( wp_unslash( $_POST['end_date'] ?? '' ) );
		$delivery_mode = sanitize_key( wp_unslash( $_POST['delivery_mode'] ?? 'classroom' ) );
		$location = sanitize_text_field( wp_unslash( $_POST['location'] ?? '' ) );
		$join_url = esc_url_raw( wp_unslash( $_POST['join_url'] ?? '' ) );
		$teacher_id = absint( $_POST['teacher_id'] ?? 0 );
		$start_parsed = DateTimeImmutable::createFromFormat( '!H:i', $start_time );
		$end_parsed = DateTimeImmutable::createFromFormat( '!H:i', $end_time );
		$start_date_parsed = DateTimeImmutable::createFromFormat( '!Y-m-d', $start_date );
		$end_date_parsed = DateTimeImmutable::createFromFormat( '!Y-m-d', $end_date );
		$schedule_days = $start_date_parsed && $end_date_parsed ? (int) $start_date_parsed->diff( $end_date_parsed )->format( '%a' ) : 0;
		$capacity = absint( $_POST['capacity'] ?? 0 );
		$valid_online_url = '' !== $join_url && false !== wp_http_validate_url( $join_url );
		if ( null === $class_days || ! $start_parsed || $start_parsed->format( 'H:i' ) !== $start_time || ! $end_parsed || $end_parsed->format( 'H:i' ) !== $end_time || $end_time <= $start_time || ! $start_date_parsed || $start_date_parsed->format( 'Y-m-d' ) !== $start_date || ! $end_date_parsed || $end_date_parsed->format( 'Y-m-d' ) !== $end_date || $end_date < $start_date || $schedule_days > 365 || ! in_array( $delivery_mode, array( 'classroom', 'online' ), true ) || ( 'online' === $delivery_mode && ! $valid_online_url ) || ( 'classroom' === $delivery_mode && '' === $location ) || $capacity < 1 || $capacity > 300 ) {
			wp_die( esc_html__( 'Enter valid class days, date range, times, capacity, and the required classroom location or online meeting URL.', 'advit-ems' ), '', array( 'response' => 400 ) );
		}
		$teacher = $teacher_id ? get_userdata( $teacher_id ) : false;
		if ( $teacher_id && ( ! $teacher || empty( array_intersect( array( 'advit_teacher', 'advit_staff_admin' ), (array) $teacher->roles ) ) ) ) {
			wp_die( esc_html__( 'Choose an active ADVIT teacher or staff account for this batch.', 'advit-ems' ), '', array( 'response' => 400 ) );
		}

		$data = array(
			'class_days' => $class_days,
			'start_time' => $start_time . ':00',
			'end_time' => $end_time . ':00',
			'start_date' => $start_date,
			'end_date' => $end_date,
			'delivery_mode' => $delivery_mode,
			'join_url' => 'online' === $delivery_mode ? $join_url : '',
			'location' => 'classroom' === $delivery_mode ? $location : '',
			'teacher_id' => $teacher_id ? $teacher_id : null,
			'is_demo' => 0,
			'capacity' => $capacity,
			'status' => 'active',
			'updated_at' => current_time( 'mysql' ),
		);
		$table = $wpdb->prefix . 'advit_batches';
		$existing_batch = null;
		if ( $batch_id > 0 ) {
			$existing_batch = $wpdb->get_row(
				$wpdb->prepare( "SELECT id, name, join_url FROM {$table} WHERE id = %d AND status = 'active' AND is_demo = 0 LIMIT 1", $batch_id )
			);
			if ( ! $existing_batch ) {
				wp_die( esc_html__( 'The selected real batch is no longer available.', 'advit-ems' ), '', array( 'response' => 404 ) );
			}
			$updated = $wpdb->update( $table, $data, array( 'id' => $batch_id ) );
			if ( false === $updated ) {
				wp_die( esc_html__( 'Unable to update the class schedule.', 'advit-ems' ), '', array( 'response' => 500 ) );
			}
		} else {
			$name = sanitize_text_field( wp_unslash( $_POST['batch_name'] ?? '' ) );
			$course = sanitize_key( str_replace( '-', '_', (string) wp_unslash( $_POST['course_slug'] ?? '' ) ) );
			$is_valid = class_exists( 'Advit_Students' )
				? Advit_Students::is_valid_course( $course )
				: in_array( $course, array( 'ielts_academic', 'ielts_general', 'pte_academic', 'pte_core', 'pte', 'ielts', 'duolingo', 'other' ), true );
			if ( '' === $name || ! $is_valid ) {
				wp_die( esc_html__( 'Enter a batch name and select a valid course.', 'advit-ems' ), '', array( 'response' => 400 ) );
			}
			$exists = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE name = %s LIMIT 1", $name ) );
			if ( $exists ) {
				wp_die( esc_html__( 'A batch with this name already exists. Select it from the existing batch list to update its schedule.', 'advit-ems' ), '', array( 'response' => 409 ) );
			}
			$data['name'] = $name;
			$data['course_slug'] = $course;
			$data['created_at'] = current_time( 'mysql' );
			$inserted = $wpdb->insert( $table, $data );
			if ( false === $inserted ) {
				wp_die( esc_html__( 'Unable to save the class batch.', 'advit-ems' ), '', array( 'response' => 500 ) );
			}
			$batch_id = (int) $wpdb->insert_id;
		}

		if ( $existing_batch && '' !== $data['join_url'] && $data['join_url'] !== (string) $existing_batch->join_url ) {
			Advit_Learning::notify_batch_meeting_link(
				(string) $existing_batch->name,
				__( 'Online class meeting link updated', 'advit-ems' ),
				sprintf( __( 'The online meeting link for your %s batch was updated. Open Learning & calendar on your dashboard to join your next session.', 'advit-ems' ), (string) $existing_batch->name )
			);
		}
		advit_audit( 'class_schedule_saved', 'courses', $batch_id, array( 'days' => $class_days, 'start_date' => $start_date, 'end_date' => $end_date, 'delivery_mode' => $delivery_mode ) );
		wp_safe_redirect( wp_get_referer() ?: home_url( '/' ) );
		exit;
	}

	/**
	 * Add a custom class/course so future programs can have batches and students without code changes.
	 *
	 * @return void
	 */
	public static function handle_add_course(): void {
		check_admin_referer( 'advit_portal_add_course' );
		Advit_Roles::require_capability( 'courses', 'add' );
		$label = isset( $_POST['course_label'] ) && is_string( $_POST['course_label'] ) ? wp_unslash( $_POST['course_label'] ) : '';
		$slug = isset( $_POST['course_slug'] ) && is_string( $_POST['course_slug'] ) ? wp_unslash( $_POST['course_slug'] ) : '';
		$result = Advit_Students::add_custom_course( $label, $slug );
		if ( is_wp_error( $result ) ) {
			wp_die( esc_html( $result->get_error_message() ), '', array( 'response' => 400 ) );
		}
		$redirect = add_query_arg( 'advit_course_notice', 'added', wp_get_referer() ?: home_url( '/role-dashboard/' ) ) . '#advit-dashboard-courses';
		wp_safe_redirect( $redirect );
		exit;
	}

	public static function handle_manage_batch_roster(): void {
		$batch_id = absint( $_POST['batch_id'] ?? 0 );
		check_admin_referer( 'advit_manage_batch_roster_' . $batch_id );
		Advit_Roles::require_capability( 'students', 'edit' );
		$roster_action = sanitize_key( wp_unslash( $_POST['roster_action'] ?? '' ) );
		if ( ! in_array( $roster_action, array( 'assign', 'remove' ), true ) ) {
			wp_die( esc_html__( 'Select a valid batch roster action.', 'advit-ems' ), '', array( 'response' => 400 ) );
		}

		global $wpdb;
		$batches_table = $wpdb->prefix . 'advit_batches';
		$students_table = $wpdb->prefix . 'advit_students';
		$requests_table = $wpdb->prefix . 'advit_class_enrollment_requests';
		$batch = $wpdb->get_row(
			$wpdb->prepare( "SELECT id, name, capacity, teacher_id, class_days, start_time, end_time, delivery_mode, join_url, location FROM {$batches_table} WHERE id = %d AND status = 'active' AND is_demo = 0 LIMIT 1", $batch_id )
		);
		if ( '' !== $wpdb->last_error ) {
			error_log( 'ADVIT batch roster batch lookup failed: ' . $wpdb->last_error );
			wp_die( esc_html__( 'The batch could not be loaded. Please try again or contact the site administrator.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		if ( ! $batch ) {
			self::redirect_batch_roster_notice( 'invalid_batch' );
		}
		$user = wp_get_current_user();
		$teacher_only = in_array( 'advit_teacher', (array) $user->roles, true )
			&& ! in_array( 'administrator', (array) $user->roles, true )
			&& ! in_array( 'advit_super_admin', (array) $user->roles, true );
		if ( $teacher_only && (int) $batch->teacher_id !== (int) $user->ID ) {
			wp_die( esc_html__( 'You can only manage students in your assigned batches.', 'advit-ems' ), '', array( 'response' => 403 ) );
		}

		$student_id = absint( $_POST['student_id'] ?? 0 );
		$now = current_time( 'mysql' );
		if ( false === $wpdb->query( 'START TRANSACTION' ) ) {
			wp_die( esc_html__( 'Unable to start the batch roster update. Please try again.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		$student = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT id, full_name, email, user_id, batch_code FROM {$students_table}
				WHERE id = %d AND archived = 0 AND status = 'active'
				AND (remarks IS NULL OR remarks NOT LIKE %s) FOR UPDATE",
				$student_id,
				'%DEMO DATA%'
			)
		);
		if ( '' !== $wpdb->last_error ) {
			error_log( 'ADVIT batch roster student lookup failed: ' . $wpdb->last_error );
			$wpdb->query( 'ROLLBACK' );
			wp_die( esc_html__( 'The student record could not be loaded. Please try again or contact the site administrator.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		$batch = $wpdb->get_row(
			$wpdb->prepare( "SELECT id, name, capacity, teacher_id, class_days, start_time, end_time, delivery_mode, join_url, location FROM {$batches_table} WHERE id = %d AND status = 'active' AND is_demo = 0 FOR UPDATE", $batch_id )
		);
		if ( '' !== $wpdb->last_error ) {
			error_log( 'ADVIT batch roster lock failed: ' . $wpdb->last_error );
			$wpdb->query( 'ROLLBACK' );
			wp_die( esc_html__( 'The batch could not be locked for update. Please try again.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		if ( ! $batch ) {
			$wpdb->query( 'ROLLBACK' );
			self::redirect_batch_roster_notice( 'invalid_batch' );
		}
		if ( $teacher_only && (int) $batch->teacher_id !== (int) $user->ID ) {
			$wpdb->query( 'ROLLBACK' );
			wp_die( esc_html__( 'You can only manage students in your assigned batches.', 'advit-ems' ), '', array( 'response' => 403 ) );
		}
		if ( ! $student ) {
			$wpdb->query( 'ROLLBACK' );
			self::redirect_batch_roster_notice( 'invalid_student' );
		}

		$current_batch = (string) $student->batch_code;
		if ( 'remove' === $roster_action && $current_batch !== (string) $batch->name ) {
			$wpdb->query( 'ROLLBACK' );
			self::redirect_batch_roster_notice( 'not_in_batch' );
		}
		if ( 'assign' === $roster_action && $current_batch === (string) $batch->name ) {
			$wpdb->query( 'ROLLBACK' );
			self::redirect_batch_roster_notice( 'already_assigned' );
		}
		if ( $teacher_only && 'assign' === $roster_action && '' !== $current_batch ) {
			$wpdb->query( 'ROLLBACK' );
			wp_die( esc_html__( 'Only an administrator or authorized staff member can move a student from another batch.', 'advit-ems' ), '', array( 'response' => 403 ) );
		}
		if ( 'assign' === $roster_action ) {
			$pending_request = $wpdb->get_var(
				$wpdb->prepare(
					"SELECT id FROM {$requests_table} WHERE student_id = %d AND batch_id = %d AND status = 'pending' LIMIT 1",
					$student_id,
					$batch_id
				)
			);
			if ( $pending_request && '' === (string) $student->batch_code ) {
				$wpdb->query( 'ROLLBACK' );
				self::redirect_batch_roster_notice( 'request_pending' );
			}
			$approved_request = $wpdb->get_var(
				$wpdb->prepare(
					"SELECT id FROM {$requests_table} WHERE student_id = %d AND batch_id = %d AND status = 'approved' LIMIT 1",
					$student_id,
					$batch_id
				)
			);
			$occupancy = Advit_Class_Enrollment::batch_occupancy( (int) $batch->id, (string) $batch->name );
			if ( $occupancy > (int) $batch->capacity || ( ! $approved_request && ! $pending_request && $occupancy >= (int) $batch->capacity ) ) {
				$wpdb->query( 'ROLLBACK' );
				self::redirect_batch_roster_notice( 'batch_full' );
			}
		}

		$new_batch = 'assign' === $roster_action ? (string) $batch->name : '';
		$student_updated = $wpdb->query(
			$wpdb->prepare(
				"UPDATE {$students_table} SET batch_code = %s, updated_at = %s
				WHERE id = %d AND COALESCE(batch_code, '') = %s",
				$new_batch,
				$now,
				$student_id,
				$current_batch
			)
		);
		if ( false === $student_updated || 1 !== $student_updated ) {
			error_log( 'ADVIT batch roster student update failed: ' . $wpdb->last_error );
			$wpdb->query( 'ROLLBACK' );
			wp_die( esc_html__( 'The student assignment could not be saved. Please reload the roster and try again.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}

		$cancel_requests_sql = 'assign' === $roster_action
			? $wpdb->prepare(
				"UPDATE {$requests_table} SET status = 'cancelled', reviewed_by = %d, reviewed_at = %s, updated_at = %s
				WHERE student_id = %d AND batch_id <> %d AND status IN ('pending', 'approved')",
				get_current_user_id(),
				$now,
				$now,
				$student_id,
				$batch_id
			)
			: $wpdb->prepare(
				"UPDATE {$requests_table} SET status = 'cancelled', reviewed_by = %d, reviewed_at = %s, updated_at = %s
				WHERE student_id = %d AND batch_id = %d AND status IN ('pending', 'approved')",
				get_current_user_id(),
				$now,
				$now,
				$student_id,
				$batch_id
			);
		if ( false === $wpdb->query( $cancel_requests_sql ) ) {
			error_log( 'ADVIT batch roster request cleanup failed: ' . $wpdb->last_error );
			$wpdb->query( 'ROLLBACK' );
			wp_die( esc_html__( 'The student assignment could not be completed. Please try again.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		if ( false === $wpdb->query( 'COMMIT' ) ) {
			$wpdb->query( 'ROLLBACK' );
			wp_die( esc_html__( 'The batch roster update could not be completed. Please try again.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}

		advit_audit(
			'student_batch_' . ( 'assign' === $roster_action ? 'assigned' : 'removed' ),
			'students',
			$student_id,
			array( 'old_batch' => $current_batch, 'new_batch' => $new_batch, 'batch_id' => $batch_id )
		);
		$notice = 'remove' === $roster_action ? 'removed' : ( '' === $current_batch ? 'assigned' : 'moved' );
		$recipient = get_userdata( (int) $student->user_id );
		if ( $recipient && is_email( $recipient->user_email ) ) {
			if ( 'remove' === $roster_action ) {
				$message = sprintf( "Hello %s,\n\nYou have been removed from the %s batch. Please contact ADVIT if you believe this was a mistake.", (string) $student->full_name, (string) $batch->name );
			} else {
				$message = sprintf( "Hello %s,\n\nYou have been assigned to the %s batch.\nSchedule: %s, %s–%s.", (string) $student->full_name, (string) $batch->name, (string) $batch->class_days, substr( (string) $batch->start_time, 0, 5 ), substr( (string) $batch->end_time, 0, 5 ) );
				if ( 'online' === $batch->delivery_mode && '' !== (string) $batch->join_url ) {
					$message .= "\n\nJoin the online class: " . (string) $batch->join_url;
				} elseif ( 'classroom' === $batch->delivery_mode ) {
					$message .= "\n\nClassroom location: " . (string) $batch->location;
				}
			}
			if ( ! wp_mail( $recipient->user_email, __( 'Update to your ADVIT class batch', 'advit-ems' ), $message ) ) {
				error_log( 'ADVIT batch roster notification failed for student #' . $student_id );
				$notice .= '_email_failed';
			}
		} elseif ( ! $student->user_id ) {
			$notice .= '_unlinked';
		} else {
			error_log( 'ADVIT batch roster notification skipped because student account email is invalid for student #' . $student_id );
			$notice .= '_email_failed';
		}
		if ( 'remove' !== $roster_action ) {
			$batch_message = sprintf(
				__( '%1$s was added to the %2$s batch. The batch roster has been updated.', 'advit-ems' ),
				(string) $student->full_name,
				(string) $batch->name
			);
			if ( ! Advit_Learning::notify_batch_roster_change( (string) $batch->name, __( 'Batch roster updated', 'advit-ems' ), $batch_message ) ) {
				error_log( 'ADVIT batch roster broadcast had one or more notification failures for batch ' . (string) $batch->name );
			}
		}
		self::redirect_batch_roster_notice( $notice );
	}

	private static function redirect_batch_roster_notice( string $notice ): void {
		$return_to = isset( $_POST['return_to'] ) && is_string( $_POST['return_to'] ) ? wp_unslash( $_POST['return_to'] ) : '';
		$return_url = wp_validate_redirect( $return_to, home_url( '/role-dashboard/' ) );
		wp_safe_redirect( add_query_arg( 'batch_roster', $notice, $return_url ) );
		exit;
	}

	private static function normalize_class_days( string $input ): ?string {
		$day_names = array(
			'sun' => 'Sunday', 'sunday' => 'Sunday',
			'mon' => 'Monday', 'monday' => 'Monday',
			'tue' => 'Tuesday', 'tues' => 'Tuesday', 'tuesday' => 'Tuesday',
			'wed' => 'Wednesday', 'wednesday' => 'Wednesday',
			'thu' => 'Thursday', 'thur' => 'Thursday', 'thurs' => 'Thursday', 'thursday' => 'Thursday',
			'fri' => 'Friday', 'friday' => 'Friday',
			'sat' => 'Saturday', 'saturday' => 'Saturday',
			'daily' => 'Daily',
		);
		$normalized = array();
		foreach ( array_filter( array_map( 'trim', explode( ',', strtolower( $input ) ) ) ) as $day ) {
			if ( ! isset( $day_names[ $day ] ) ) {
				return null;
			}
			$normalized[] = $day_names[ $day ];
		}
		return empty( $normalized ) ? null : implode( ', ', array_unique( $normalized ) );
	}

	private static function payment_history( int $student_id ): void {
		global $wpdb;
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT payment_date, amount, payment_method, receipt_number, status FROM {$wpdb->prefix}advit_payments WHERE student_id = %d ORDER BY payment_date DESC LIMIT 25", $student_id ) );
		?>
		<div class="advit-portal-card" data-advit-collapsible><h2><?php esc_html_e( 'My payment history', 'advit-ems' ); ?></h2><?php if ( empty( $rows ) ) : ?><p><?php esc_html_e( 'No payment history yet.', 'advit-ems' ); ?></p><?php else : ?><div class="advit-portal-table-wrap"><table class="advit-portal-table"><thead><tr><th><?php esc_html_e( 'Date', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Receipt', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Method', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Status', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Amount', 'advit-ems' ); ?></th></tr></thead><tbody><?php foreach ( $rows as $item ) : ?><tr><td><?php echo esc_html( $item->payment_date ); ?></td><td><?php echo esc_html( $item->receipt_number ); ?></td><td><?php echo esc_html( $item->payment_method ); ?></td><td><?php echo esc_html( $item->status ); ?></td><td><?php echo esc_html( self::money( $item->amount ) ); ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></div>
		<?php
	}

	private static function attendance( int $student_id ): string {
		global $wpdb;
		$total = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}advit_attendance WHERE student_id = %d", $student_id ) );
		if ( 0 === $total ) {
			return '—';
		}
		$attended = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}advit_attendance WHERE student_id = %d AND status IN ('present','late')", $student_id ) );
		return (string) round( $attended / $total * 100 );
	}

	private static function kpi( string $label, string $value ): void {
		?>
		<div class="advit-portal-kpi"><span><?php echo esc_html( $label ); ?></span><strong><?php echo esc_html( $value ); ?></strong></div>
		<?php
	}

	private static function course( string $slug ): string {
		$labels = class_exists( 'Advit_Students' )
			? Advit_Students::get_course_labels()
			: array( 'ielts_academic' => 'IELTS Academic', 'ielts_general' => 'IELTS General', 'pte_academic' => 'PTE Academic', 'pte_core' => 'PTE Core', 'ielts' => 'IELTS', 'pte' => 'PTE', 'duolingo' => 'Duolingo English Test', 'spoken_english' => 'Spoken English', 'other' => 'Other courses' );
		return $labels[ $slug ] ?? ucfirst( str_replace( '_', ' ', $slug ) );
	}

	private static function format_time( string $time ): string {
		$parsed = DateTimeImmutable::createFromFormat( '!H:i:s', $time );
		if ( ! $parsed ) {
			$parsed = DateTimeImmutable::createFromFormat( '!H:i', $time );
		}
		return $parsed ? $parsed->format( 'g:i A' ) : __( 'Time not set', 'advit-ems' );
	}

	private static function money( $amount ): string {
		return 'NPR ' . number_format_i18n( (float) $amount, 2 );
	}
}
