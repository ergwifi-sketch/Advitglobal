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
		add_filter( 'login_redirect', array( __CLASS__, 'login_redirect' ), 10, 3 );
		add_action( 'wp_login', array( __CLASS__, 'log_successful_login' ), 10, 2 );
		add_action( 'admin_post_nopriv_advit_portal_login', array( __CLASS__, 'handle_login' ) );
		add_action( 'admin_post_advit_portal_login', array( __CLASS__, 'handle_login' ) );
		add_action( 'admin_post_advit_portal_add_payment', array( __CLASS__, 'handle_add_payment' ) );
		add_action( 'admin_post_advit_portal_add_expense', array( __CLASS__, 'handle_add_expense' ) );
		add_action( 'admin_post_advit_portal_add_visit', array( __CLASS__, 'handle_add_visit' ) );
		add_action( 'admin_post_advit_portal_save_batch', array( __CLASS__, 'handle_save_batch' ) );
		add_action( 'admin_post_advit_portal_upload_profile_photo', array( __CLASS__, 'handle_upload_profile_photo' ) );
		add_action( 'admin_post_advit_portal_save_profile', array( __CLASS__, 'handle_save_profile' ) );
		add_action( 'admin_post_advit_portal_change_password', array( __CLASS__, 'handle_change_password' ) );
		add_action( 'admin_post_advit_portal_mark_notifications_read', array( __CLASS__, 'handle_mark_notifications_read' ) );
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
				$page_slug = in_array( 'advit_student', (array) $user->roles, true ) ? 'student-dashboard' : 'role-dashboard';
				$dashboard = get_page_by_path( $page_slug );
				return '<section class="advit-role-login"><p>' . esc_html__( 'You are already signed in.', 'advit-ems' ) . '</p><a class="advit-role-login-submit" href="' . esc_url( $dashboard ? get_permalink( $dashboard ) : home_url( '/' ) ) . '">' . esc_html__( 'Open your dashboard', 'advit-ems' ) . '</a></section>';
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
			<?php elseif ( 'role' === $error ) : ?>
				<div class="advit-role-login-error" role="alert"><?php esc_html_e( 'This account does not have access to this portal. Choose the correct sign-in option.', 'advit-ems' ); ?></div>
			<?php endif; ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="advit-portal-form">
				<?php wp_nonce_field( 'advit_portal_login', 'advit_portal_login_nonce' ); ?>
				<input type="hidden" name="action" value="advit_portal_login">
				<input type="hidden" name="portal" value="<?php echo esc_attr( $portal ); ?>">
				<label for="advit-login-<?php echo esc_attr( $portal ); ?>"><?php esc_html_e( 'Username or email', 'advit-ems' ); ?><input id="advit-login-<?php echo esc_attr( $portal ); ?>" name="log" type="text" autocomplete="username" required></label>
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

		$username = isset( $_POST['log'] ) && is_string( $_POST['log'] ) ? sanitize_text_field( wp_unslash( $_POST['log'] ) ) : '';
		$password = isset( $_POST['pwd'] ) && is_string( $_POST['pwd'] ) ? wp_unslash( $_POST['pwd'] ) : '';
		if ( '' === $username || '' === $password ) {
			self::log_login_attempt( $portal, $username, 'missing_credentials' );
			self::redirect_login_error( $portal, 'failed' );
		}

		$user = wp_signon(
			array(
				'user_login'    => $username,
				'user_password' => $password,
				'remember'      => ! empty( $_POST['rememberme'] ),
			),
			is_ssl()
		);
		if ( is_wp_error( $user ) ) {
			self::log_login_attempt( $portal, $username, 'credentials_rejected' );
			self::redirect_login_error( $portal, 'failed' );
		}
		if ( ! self::user_can_access_portal( $user, $portal ) ) {
			advit_audit( 'portal_access_denied', 'accounts', (int) $user->ID, array( 'portal' => $portal ) );
			wp_logout();
			self::redirect_login_error( $portal, 'role' );
		}

		$slug = 'student' === $portal ? 'student-dashboard' : 'role-dashboard';
		$dashboard = get_page_by_path( $slug );
		wp_safe_redirect( $dashboard ? get_permalink( $dashboard ) : home_url( '/' ) );
		exit;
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
		advit_audit(
			'portal_login_succeeded',
			'accounts',
			(int) $user->ID,
			array( 'roles' => array_values( array_map( 'sanitize_key', (array) $user->roles ) ) )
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
				'title' => __( 'Staff sign in', 'advit-ems' ),
				'description' => __( 'For ADVIT staff and teaching team members.', 'advit-ems' ),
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

	public static function enqueue_assets(): void {
		if ( is_singular() ) {
			$post = get_post();
			if ( $post && ( has_shortcode( $post->post_content, 'advit_portal_dashboard' ) || has_shortcode( $post->post_content, 'advit_portal_login' ) ) ) {
				wp_enqueue_style( 'advit-portal', ADVIT_EMS_URL . 'assets/portal.css', array(), ADVIT_EMS_VERSION );
				wp_enqueue_script( 'advit-portal', ADVIT_EMS_URL . 'assets/portal.js', array(), ADVIT_EMS_VERSION, true );
				$push_config = Advit_Push_Notifications::frontend_config();
				if ( $push_config ) {
					wp_localize_script( 'advit-portal', 'advitStaffPush', $push_config );
				}
			}
		}
	}

	public static function login_redirect( string $redirect_to, string $requested_redirect_to, $user ): string {
		if ( ! ( $user instanceof WP_User ) ) {
			return $redirect_to;
		}
		$roles = (array) $user->roles;
		if ( in_array( 'advit_student', $roles, true ) ) {
			$safe_requested_redirect = wp_validate_redirect( $requested_redirect_to, '' );
			if ( '' !== $safe_requested_redirect ) {
				return $safe_requested_redirect;
			}
			$page_slug = 'student-dashboard';
		} elseif ( array_intersect( array( 'administrator', 'advit_super_admin', 'advit_admin', 'advit_finance_admin', 'advit_staff_admin', 'advit_teacher', 'advit_receptionist' ), $roles ) ) {
			$page_slug = 'role-dashboard';
		} else {
			return $redirect_to;
		}
		$page = get_page_by_path( $page_slug );
		return $page ? (string) get_permalink( $page ) : $redirect_to;
	}

	public static function render_dashboard(): string {
		if ( ! is_user_logged_in() ) {
			return '<section class="advit-portal"><h1>' . esc_html__( 'Sign in to your ADVIT portal', 'advit-ems' ) . '</h1>' . wp_login_form( array( 'echo' => false, 'redirect' => get_permalink() ) ) . '</section>';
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
		if ( in_array( 'advit_staff_admin', $roles, true ) || in_array( 'advit_teacher', $roles, true ) ) {
			return self::admin_dashboard( 'staff' );
		}
		return '<section class="advit-portal"><h1>' . esc_html__( 'This account does not have an ADVIT portal role.', 'advit-ems' ) . '</h1></section>';
	}

	private static function student_dashboard( WP_User $user ): string {
		global $wpdb;
		$portal_status = (string) get_user_meta( $user->ID, 'advit_portal_status', true );
		$is_legacy_account = '' === $portal_status;
		$row = 'approved' === $portal_status || $is_legacy_account
			? $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}advit_students WHERE user_id = %d AND archived = 0 LIMIT 1", $user->ID ) )
			: null;
		$batch = $row && '' !== (string) $row->batch_code
			? $wpdb->get_row( $wpdb->prepare( "SELECT name, class_days, start_time, end_time FROM {$wpdb->prefix}advit_batches WHERE name = %s AND status = 'active' LIMIT 1", $row->batch_code ) )
			: null;
		ob_start();
		?>
		<section class="advit-portal advit-portal-dashboard">
			<div class="advit-dashboard-shell">
				<?php self::render_dashboard_sidebar( 'student', $user, $row ); ?>
				<main class="advit-dashboard-main" id="advit-dashboard-overview">
			<header class="advit-portal-head"><div><span class="advit-portal-eyebrow"><?php esc_html_e( 'STUDENT PORTAL', 'advit-ems' ); ?></span><h1><?php printf( esc_html__( 'Welcome, %s', 'advit-ems' ), esc_html( $user->display_name ) ); ?></h1><p><?php esc_html_e( 'Your learning progress and class information', 'advit-ems' ); ?></p></div><div class="advit-dashboard-head-actions"><?php self::render_notification_bell( $user ); ?><a href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>"><?php esc_html_e( 'Log out', 'advit-ems' ); ?></a></div></header>
			<?php self::render_profile_panel( $user, $row ); ?>
			<?php self::render_password_change_panel(); ?>
			<?php if ( 'pending_email_verification' === $portal_status || ( 'pending_verification' === $portal_status && '1' !== (string) get_user_meta( $user->ID, 'advit_email_verified', true ) ) ) : ?>
				<div class="advit-portal-card" role="status"><span class="advit-portal-eyebrow"><?php esc_html_e( 'EMAIL VERIFICATION REQUIRED', 'advit-ems' ); ?></span><h2><?php esc_html_e( 'Verify your email to continue', 'advit-ems' ); ?></h2><p><?php esc_html_e( 'Open the activation link sent to your email address. Check your spam or junk folder if you do not see it.', 'advit-ems' ); ?></p></div>
			<?php elseif ( 'pending_verification' === $portal_status ) : ?>
				<div class="advit-portal-card" role="status"><span class="advit-portal-eyebrow"><?php esc_html_e( 'EMAIL VERIFIED', 'advit-ems' ); ?></span><h2><?php esc_html_e( 'Your registration is awaiting ADVIT approval', 'advit-ems' ); ?></h2><p><?php esc_html_e( 'Your email is verified. The ADVIT team must approve your student account before learning records and portal features are available.', 'advit-ems' ); ?></p></div>
			<?php elseif ( 'rejected' === $portal_status ) : ?>
				<div class="advit-portal-card" role="alert"><h2><?php esc_html_e( 'Registration not approved', 'advit-ems' ); ?></h2><p><?php esc_html_e( 'Please contact ADVIT Global Education for help with your student account.', 'advit-ems' ); ?></p></div>
			<?php elseif ( ! $row ) : ?>
				<div class="advit-portal-card"><p><?php esc_html_e( 'Your approved account is not linked to a student record. Contact the institute administrator.', 'advit-ems' ); ?></p></div>
			<?php elseif ( 'paid' === (string) ( $row->billing_mode ?? 'free' ) && ( (float) $row->total_fee <= 0 || (float) $row->total_paid < (float) $row->total_fee ) ) : ?>
				<div class="advit-portal-card advit-payment-lock-card" id="advit-dashboard-fees">
					<span class="advit-portal-eyebrow"><?php esc_html_e( 'PORTAL ACCESS LOCKED', 'advit-ems' ); ?></span>
					<h2><?php esc_html_e( 'Complete your course payment to unlock your dashboard', 'advit-ems' ); ?></h2>
					<p><?php esc_html_e( 'Your enrollment is marked as paid. Learning materials, exam templates, assignments, calendar and other dashboard features unlock after ADVIT staff records your full payment.', 'advit-ems' ); ?></p>
					<div class="advit-portal-grid">
						<?php self::kpi( __( 'Course fee', 'advit-ems' ), self::money( $row->total_fee ) ); ?>
						<?php self::kpi( __( 'Verified payment', 'advit-ems' ), self::money( $row->total_paid ) ); ?>
						<?php self::kpi( __( 'Balance due', 'advit-ems' ), self::money( max( 0, (float) $row->total_fee - (float) $row->total_paid ) ) ); ?>
					</div>
					<p><?php esc_html_e( 'After you pay, contact the ADVIT office with your transaction reference. Only an authorized staff payment record unlocks access.', 'advit-ems' ); ?></p>
					<?php if ( class_exists( 'Advit_Student_Payments' ) ) : ?>
						<?php Advit_Student_Payments::render_student_payment_form( (int) $row->id ); ?>
					<?php endif; ?>
				</div>
			<?php else : ?>
				<div class="advit-portal-grid">
					<?php self::kpi( __( 'Student code', 'advit-ems' ), $row->student_code ); ?>
					<?php self::kpi( __( 'Course', 'advit-ems' ), self::course( $row->course_slug ) ); ?>
					<?php self::kpi( __( 'Batch', 'advit-ems' ), $row->batch_code ?: __( 'Not assigned', 'advit-ems' ) ); ?>
					<?php self::kpi( __( 'Attendance', 'advit-ems' ), self::attendance( (int) $row->id ) . '%' ); ?>
				</div>
				<div class="advit-portal-card advit-target-card">
					<span class="advit-portal-eyebrow"><?php esc_html_e( 'MY EXAM GOAL', 'advit-ems' ); ?></span>
					<h2><?php echo esc_html( self::exam_type_label( (string) $row->exam_type ) ); ?></h2>
					<p class="advit-target-score"><?php echo esc_html( $row->target_score ?: __( 'Target score not set yet', 'advit-ems' ) ); ?></p>
					<p><?php esc_html_e( 'Destination:', 'advit-ems' ); ?> <strong><?php echo esc_html( $row->target_country ?: __( 'Not selected', 'advit-ems' ) ); ?></strong></p>
				</div>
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
				<div class="advit-portal-card" id="advit-dashboard-fees"><h2><?php esc_html_e( 'My fee summary', 'advit-ems' ); ?></h2><div class="advit-portal-grid">
					<?php self::kpi( __( 'Total fee', 'advit-ems' ), self::money( $row->total_fee ) ); ?>
					<?php self::kpi( __( 'Paid', 'advit-ems' ), self::money( $row->total_paid ) ); ?>
					<?php self::kpi( __( 'Remaining', 'advit-ems' ), self::money( max( 0, (float) $row->total_fee - (float) $row->total_paid ) ) ); ?>
				</div></div>
				<?php self::payment_history( (int) $row->id ); ?>
				<div id="advit-dashboard-learning"><?php Advit_Learning::render_student_panel( (int) $row->id, (string) $row->batch_code, (string) $row->course_start_date, (string) $row->course_end_date, (string) $row->course_slug ); ?></div>
				<?php if ( class_exists( 'Advit_Testimonials' ) ) : ?>
					<?php Advit_Testimonials::render_student_form(); ?>
				<?php endif; ?>
				<?php if ( class_exists( 'Advit_Vouchers' ) ) : ?>
					<?php Advit_Vouchers::render_student_store(); ?>
				<?php endif; ?>
			<?php endif; ?>
			<?php if ( $row ) : ?>
				<?php Advit_Student_Abroad::render_student_dashboard( (int) $row->id ); ?>
				<?php Advit_Class_Enrollment::render_student_requests( (int) $row->id ); ?>
			<?php endif; ?>
				</main>
			</div>
		</section>
		<?php
		return (string) ob_get_clean();
	}

	private static function admin_dashboard( string $role ): string {
		global $wpdb;
		$user = wp_get_current_user();
		$today = current_time( 'Y-m-d' );
		$student_count = 0;
		$inquiry_count = 0;
		$admissions_today = 0;
		$visits_today = 0;
		if ( 'finance_admin' !== $role ) {
			$student_count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}advit_students WHERE archived = 0 AND status = 'active' AND (remarks IS NULL OR remarks NOT LIKE '%DEMO DATA%')" );
			$inquiry_count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}advit_inquiries WHERE status = 'new'" );
			$admissions_today = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}advit_students WHERE archived = 0 AND status = 'active' AND admission_date = %s AND (remarks IS NULL OR remarks NOT LIKE '%DEMO DATA%')", $today ) );
			$visits_today = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}advit_frontdesk_visits WHERE visit_date = %s AND status IN ('scheduled','arrived')", $today ) );
		}
		$title = array(
			'super_admin' => __( 'Super Admin Dashboard', 'advit-ems' ),
			'admin' => __( 'Company Admin Dashboard', 'advit-ems' ),
			'finance_admin' => __( 'Accounts Dashboard', 'advit-ems' ),
			'staff' => __( 'Staff Dashboard', 'advit-ems' ),
			'reception' => __( 'Reception Dashboard', 'advit-ems' ),
		)[ $role ];
		ob_start();
		?>
		<section class="advit-portal advit-portal-dashboard">
			<div class="advit-dashboard-shell">
				<?php self::render_dashboard_sidebar( $role, $user ); ?>
				<main class="advit-dashboard-main" id="advit-dashboard-overview">
			<header class="advit-portal-head"><div><span class="advit-portal-eyebrow"><?php echo esc_html( strtoupper( str_replace( '_', ' ', $role ) ) ); ?></span><h1><?php echo esc_html( $title ); ?></h1><p><?php echo esc_html( wp_date( 'l, F j, Y', current_time( 'timestamp' ) ) ); ?> · <?php esc_html_e( 'Live ADVIT records · Nepal time', 'advit-ems' ); ?></p></div><a href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>"><?php esc_html_e( 'Log out', 'advit-ems' ); ?></a></header>
			<?php self::render_profile_panel( $user ); ?>
			<?php self::render_password_change_panel(); ?>
			<?php if ( 'finance_admin' === $role ) : ?>
				<?php self::finance_dashboard(); ?>
				<?php self::student_directory(); ?>
			<?php else : ?>
			<div class="advit-portal-grid">
				<?php self::kpi( __( 'Active students', 'advit-ems' ), (string) $student_count ); ?>
				<?php self::kpi( __( 'New inquiries', 'advit-ems' ), (string) $inquiry_count ); ?>
				<?php self::kpi( __( 'Admissions today', 'advit-ems' ), (string) $admissions_today ); ?>
				<?php self::kpi( __( 'Expected visits today', 'advit-ems' ), (string) $visits_today ); ?>
			</div>
			<?php self::student_directory(); ?>
			<?php if ( in_array( $role, array( 'super_admin', 'admin' ), true ) ) : ?>
				<section>
				<?php self::finance_dashboard(); ?>
				</section>
			<?php endif; ?>
			<?php endif; ?>
			<?php if ( in_array( $role, array( 'super_admin', 'admin', 'reception' ), true ) ) : ?>
				<?php Advit_Class_Enrollment::render_review_panel(); ?>
			<?php endif; ?>
			<?php if ( advit_user_can( 'learning', 'view' ) ) : ?>
				<div id="advit-dashboard-learning"><?php Advit_Learning::render_staff_panel(); ?></div>
			<?php endif; ?>
			<?php if ( 'staff' === $role ) : ?>
				<div class="advit-portal-card"><h2><?php esc_html_e( 'Staff workspace', 'advit-ems' ); ?></h2><p><?php esc_html_e( 'Open your WordPress admin workspace to use the student, attendance, and inquiry modules assigned to your role.', 'advit-ems' ); ?></p><a class="advit-portal-button" href="<?php echo esc_url( admin_url( 'admin.php?page=advit-ems' ) ); ?>"><?php esc_html_e( 'Open staff workspace', 'advit-ems' ); ?></a></div>
			<?php endif; ?>
			<?php if ( in_array( $role, array( 'super_admin', 'admin', 'finance_admin', 'staff', 'reception' ), true ) ) : ?>
				<div id="advit-dashboard-classes"><?php self::class_schedule_table( advit_user_can( 'courses', 'add' ) ); ?></div>
			<?php endif; ?>
			<?php if ( in_array( $role, array( 'super_admin', 'admin', 'finance_admin', 'reception' ), true ) ) : ?>
				<div id="advit-dashboard-frontdesk"><?php self::frontdesk_visits( advit_user_can( 'inquiries', 'add' ) ); ?></div>
			<?php endif; ?>
			<?php if ( in_array( $role, array( 'super_admin', 'reception' ), true ) ) : ?>
				<?php Advit_Reception_Inquiries::render_panel(); ?>
				<?php Advit_Staff_Attendance::render_panel(); ?>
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

	private static function render_dashboard_sidebar( string $role, WP_User $user, ?object $student = null ): void {
		$is_student = 'student' === $role;
		$role_labels = array(
			'student' => __( 'Student portal', 'advit-ems' ),
			'super_admin' => __( 'Administration', 'advit-ems' ),
			'admin' => __( 'Company admin', 'advit-ems' ),
			'finance_admin' => __( 'Accounts', 'advit-ems' ),
			'staff' => __( 'Staff workspace', 'advit-ems' ),
			'reception' => __( 'Reception', 'advit-ems' ),
		);
		$items = array(
			array( 'url' => '#advit-dashboard-overview', 'label' => __( 'Overview', 'advit-ems' ) ),
			array( 'url' => '#advit-dashboard-profile', 'label' => __( 'My profile', 'advit-ems' ) ),
		);

		if ( $is_student ) {
			if ( $student ) {
				$student_has_access = 'paid' !== (string) ( $student->billing_mode ?? 'free' )
					|| ( (float) $student->total_fee > 0 && (float) $student->total_paid >= (float) $student->total_fee );
				if ( $student_has_access ) {
					$items[] = array( 'url' => '#advit-dashboard-class-schedule', 'label' => __( 'Class schedule', 'advit-ems' ) );
					$items[] = array( 'url' => '#advit-dashboard-learning', 'label' => __( 'Learning', 'advit-ems' ) );
				}
				$items[] = array( 'url' => '#advit-dashboard-fees', 'label' => __( 'Payments', 'advit-ems' ) );
				$items[] = array( 'url' => '#advit-abroad-applications', 'label' => __( 'Study abroad applications', 'advit-ems' ) );
				$items[] = array( 'url' => '#advit-abroad-universities', 'label' => __( 'Universities', 'advit-ems' ) );
				$items[] = array( 'url' => '#advit-abroad-documents', 'label' => __( 'Application documents', 'advit-ems' ) );
				$items[] = array( 'url' => '#advit-abroad-counselling', 'label' => __( 'Counselling', 'advit-ems' ) );
				$items[] = array( 'url' => '#advit-abroad-events', 'label' => __( 'Events & resources', 'advit-ems' ) );
				$items[] = array( 'url' => '#advit-dashboard-notifications', 'label' => __( 'Notifications', 'advit-ems' ) );
			}
		} else {
			if ( advit_user_can( 'students', 'view' ) ) {
				$items[] = array( 'url' => '#advit-student-details', 'label' => __( 'Students', 'advit-ems' ) );
			}
			if ( advit_user_can( 'learning', 'view' ) ) {
				$items[] = array( 'url' => '#advit-dashboard-learning', 'label' => __( 'Learning & calendar', 'advit-ems' ) );
			}
			if ( in_array( $role, array( 'super_admin', 'admin', 'finance_admin', 'staff', 'reception' ), true ) ) {
				$items[] = array( 'url' => '#advit-dashboard-classes', 'label' => __( 'Class schedule', 'advit-ems' ) );
			}
			if ( in_array( $role, array( 'super_admin', 'admin', 'finance_admin' ), true ) ) {
				$items[] = array( 'url' => '#advit-dashboard-finance', 'label' => __( 'Finance', 'advit-ems' ) );
			}
			if ( in_array( $role, array( 'super_admin', 'admin', 'finance_admin', 'reception' ), true ) ) {
				$items[] = array( 'url' => '#advit-dashboard-frontdesk', 'label' => __( 'Front desk', 'advit-ems' ) );
			}
			if ( in_array( $role, array( 'super_admin', 'reception' ), true ) ) {
				$items[] = array( 'url' => '#advit-dashboard-inquiries', 'label' => 'reception' === $role ? __( 'Admission CRM', 'advit-ems' ) : __( 'Student inquiries', 'advit-ems' ) );
				$items[] = array( 'url' => '#advit-crm-pipeline-title', 'label' => __( 'Application tracking', 'advit-ems' ) );
				$items[] = array( 'url' => '#advit-crm-followups-title', 'label' => __( 'Follow-up schedule', 'advit-ems' ) );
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
				<div class="advit-dashboard-user-details"><strong><?php echo esc_html( $user->display_name ); ?></strong><small><?php echo esc_html( $role_labels[ $role ] ?? __( 'Dashboard', 'advit-ems' ) ); ?></small></div>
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
						<a class="<?php echo 0 === $index ? 'is-active' : ''; ?>" href="<?php echo esc_url( $item['url'] ); ?>">
							<span class="advit-dashboard-nav-mark" aria-hidden="true"></span>
							<?php echo esc_html( $item['label'] ); ?>
						</a>
					<?php endif; ?>
				<?php endforeach; ?>
				<a class="advit-dashboard-nav-signout" href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>">
					<span class="advit-dashboard-nav-mark" aria-hidden="true"></span>
					<?php esc_html_e( 'Sign out', 'advit-ems' ); ?>
				</a>
			</nav>
			<a class="advit-dashboard-signout" href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>"><?php esc_html_e( 'Sign out', 'advit-ems' ); ?></a>
		</aside>
		<?php
	}

	private static function render_notification_bell( WP_User $user ): void {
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
			<summary aria-label="<?php echo esc_attr( sprintf( __( 'Notifications, %d unread', 'advit-ems' ), $unread ) ); ?>">
				<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
				<?php if ( $unread > 0 ) : ?><span class="advit-dashboard-notification-count"><?php echo esc_html( (string) ( $unread > 99 ? '99+' : $unread ) ); ?></span><?php endif; ?>
			</summary>
			<div class="advit-dashboard-notification-panel">
				<div class="advit-dashboard-notification-head">
					<strong><?php esc_html_e( 'Notifications', 'advit-ems' ); ?></strong>
					<?php if ( $unread > 0 ) : ?>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
							<?php wp_nonce_field( 'advit_portal_mark_notifications_read' ); ?>
							<input type="hidden" name="action" value="advit_portal_mark_notifications_read">
							<button type="submit"><?php esc_html_e( 'Mark all read', 'advit-ems' ); ?></button>
						</form>
					<?php endif; ?>
				</div>
				<?php if ( empty( $notifications ) ) : ?>
					<p class="advit-dashboard-notification-empty"><?php esc_html_e( 'You have no notifications yet.', 'advit-ems' ); ?></p>
				<?php else : ?>
					<ul>
						<?php foreach ( $notifications as $notification ) : ?>
							<li class="<?php echo $notification->is_read ? '' : 'is-unread'; ?>">
								<a href="<?php echo esc_url( $notification->link ? home_url( '/' . ltrim( (string) $notification->link, '/' ) ) : home_url( '/student-dashboard/' ) ); ?>">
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
		$wpdb->update(
			$wpdb->prefix . 'advit_notifications',
			array( 'is_read' => 1 ),
			array( 'user_id' => get_current_user_id(), 'is_read' => 0 ),
			array( '%d' ),
			array( '%d', '%d' )
		);
		$dashboard = get_page_by_path( 'student-dashboard' );
		wp_safe_redirect( $dashboard ? get_permalink( $dashboard ) : home_url( '/student-dashboard/' ) );
		exit;
	}

	private static function render_profile_panel( WP_User $user, ?object $student = null ): void {
		$full_name = $student ? (string) $student->full_name : $user->display_name;
		$phone = $student ? (string) $student->phone : (string) get_user_meta( $user->ID, 'advit_phone', true );
		$address = $student ? (string) $student->address : (string) get_user_meta( $user->ID, 'advit_address', true );
		$status = isset( $_GET['advit_profile_status'] ) && is_string( $_GET['advit_profile_status'] )
			? sanitize_key( wp_unslash( $_GET['advit_profile_status'] ) )
			: '';
		?>
		<section class="advit-portal-card advit-dashboard-profile-card" id="advit-dashboard-profile">
			<h2><?php esc_html_e( 'My Profile', 'advit-ems' ); ?></h2>
			<p><?php esc_html_e( 'Keep your contact details up to date. Your email address is managed separately and cannot be changed here.', 'advit-ems' ); ?></p>
			<?php if ( 'updated' === $status ) : ?>
				<p class="advit-profile-save-notice is-success" role="status"><?php esc_html_e( 'Your profile was updated successfully.', 'advit-ems' ); ?></p>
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
				<button class="advit-portal-button" type="submit"><?php esc_html_e( 'Update Profile', 'advit-ems' ); ?></button>
			</form>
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

		$page_slug = in_array( 'advit_student', (array) $user->roles, true ) ? 'student-dashboard' : 'role-dashboard';
		$dashboard = get_page_by_path( $page_slug );
		$redirect = $dashboard ? get_permalink( $dashboard ) : home_url( '/' );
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
						<input type="file" name="profile_photo" accept="image/jpeg,image/png,image/webp" data-profile-photo-input data-max-bytes="<?php echo esc_attr( (string) $max_size ); ?>" data-max-size="<?php echo esc_attr( size_format( $max_size ) ); ?>" required <?php disabled( $max_size < 1 ); ?> aria-label="<?php esc_attr_e( 'Choose a new profile photo', 'advit-ems' ); ?>">
					</label>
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
		if ( empty( $_FILES['profile_photo'] ) || ! is_array( $_FILES['profile_photo'] ) || UPLOAD_ERR_OK !== (int) $_FILES['profile_photo']['error'] ) {
			if ( isset( $_FILES['profile_photo']['error'] ) && in_array( (int) $_FILES['profile_photo']['error'], array( UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE ), true ) ) {
				self::redirect_profile_photo_status( 'too_large' );
			}
			$error = __( 'Choose a valid photo file and try again.', 'advit-ems' );
			wp_die( esc_html( $error ), '', array( 'response' => 400 ) );
		}
		$file = $_FILES['profile_photo'];
		if ( (int) $file['size'] > $max_size ) {
			self::redirect_profile_photo_status( 'too_large' );
		}
		$allowed_mimes = array( 'jpg|jpeg|jpe' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp' );
		$file_type = wp_check_filetype_and_ext( $file['tmp_name'], $file['name'], $allowed_mimes );
		if ( empty( $file_type['type'] ) || ! in_array( $file_type['type'], $allowed_mimes, true ) ) {
			wp_die( esc_html__( 'Upload a JPG, PNG, or WebP image.', 'advit-ems' ), '', array( 'response' => 415 ) );
		}

		$user = wp_get_current_user();
		$is_student = in_array( 'advit_student', (array) $user->roles, true );
		$allowed_roles = array( 'administrator', 'advit_super_admin', 'advit_admin', 'advit_finance_admin', 'advit_staff_admin', 'advit_teacher', 'advit_receptionist' );
		if ( ! $is_student && empty( array_intersect( $allowed_roles, (array) $user->roles ) ) ) {
			wp_die( esc_html__( 'This account cannot upload a portal profile photo.', 'advit-ems' ), '', array( 'response' => 403 ) );
		}

		require_once ABSPATH . 'wp-admin/includes/image.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		// The upload uses this handler's own action and nonce instead of wp_handle_upload's default form action.
		$attachment_id = media_handle_upload( 'profile_photo', 0, array(), array( 'mimes' => $allowed_mimes, 'test_form' => false ) );
		if ( is_wp_error( $attachment_id ) ) {
			wp_die( esc_html( $attachment_id->get_error_message() ), '', array( 'response' => 400 ) );
		}

		global $wpdb;
		if ( $is_student ) {
			$updated = $wpdb->update(
				$wpdb->prefix . 'advit_students',
				array( 'profile_picture' => (int) $attachment_id, 'updated_at' => current_time( 'mysql' ) ),
				array( 'user_id' => $user->ID, 'archived' => 0 ),
				array( '%d', '%s' ),
				array( '%d', '%d' )
			);
			if ( false === $updated || 0 === $updated ) {
				wp_delete_attachment( (int) $attachment_id, true );
				wp_die( esc_html__( 'Your student record was not found. Contact the ADVIT office before uploading a photo.', 'advit-ems' ), '', array( 'response' => 409 ) );
			}
		} else {
			if ( ! update_user_meta( $user->ID, 'advit_profile_photo_id', (int) $attachment_id ) ) {
				wp_delete_attachment( (int) $attachment_id, true );
				wp_die( esc_html__( 'Your profile image could not be saved. Please try again.', 'advit-ems' ), '', array( 'response' => 500 ) );
			}
		}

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
		$full_name = is_string( $raw_name ) ? sanitize_text_field( wp_unslash( $raw_name ) ) : '';
		$phone = is_string( $raw_phone ) ? sanitize_text_field( wp_unslash( $raw_phone ) ) : '';
		$address = is_string( $raw_address ) ? sanitize_textarea_field( wp_unslash( $raw_address ) ) : '';
		if ( '' === $full_name || strlen( $full_name ) > 160 || strlen( $phone ) > 40 || strlen( $address ) > 1000 ) {
			self::redirect_profile_status( 'invalid' );
		}

		global $wpdb;
		$student = $is_student
			? $wpdb->get_row( $wpdb->prepare( "SELECT id FROM {$wpdb->prefix}advit_students WHERE user_id = %d AND archived = 0 LIMIT 1", $user->ID ) )
			: null;
		$updated_user = wp_update_user( array( 'ID' => $user->ID, 'display_name' => $full_name ) );
		if ( is_wp_error( $updated_user ) ) {
			error_log( 'ADVIT portal profile name could not be updated for user ID ' . (int) $user->ID . ': ' . $updated_user->get_error_message() );
			self::redirect_profile_status( 'error' );
		}

		if ( $student ) {
			$updated = $wpdb->update(
				$wpdb->prefix . 'advit_students',
				array(
					'full_name' => $full_name,
					'phone' => $phone,
					'address' => $address,
					'updated_at' => current_time( 'mysql' ),
				),
				array( 'id' => (int) $student->id, 'user_id' => (int) $user->ID, 'archived' => 0 ),
				array( '%s', '%s', '%s', '%s' ),
				array( '%d', '%d', '%d' )
			);
			if ( false === $updated ) {
				wp_update_user( array( 'ID' => $user->ID, 'display_name' => $user->display_name ) );
				error_log( 'ADVIT student profile details could not be updated for user ID ' . (int) $user->ID . ': ' . $wpdb->last_error );
				self::redirect_profile_status( 'error' );
			}
		}

		update_user_meta( $user->ID, 'advit_phone', $phone );
		update_user_meta( $user->ID, 'advit_address', $address );
		advit_audit( 'portal_profile_updated', 'accounts', (int) $user->ID, array( 'phone_updated' => '' !== $phone, 'address_updated' => '' !== $address ) );
		self::redirect_profile_status( 'updated' );
	}

	private static function redirect_profile_status( string $status ): void {
		$dashboard_slug = in_array( 'advit_student', (array) wp_get_current_user()->roles, true ) ? 'student-dashboard' : 'role-dashboard';
		$dashboard = get_page_by_path( $dashboard_slug );
		$redirect = $dashboard ? get_permalink( $dashboard ) : home_url( '/' );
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

	private static function student_directory(): void {
		if ( ! advit_user_can( 'students', 'view' ) ) {
			return;
		}
		global $wpdb;
		$current_user = wp_get_current_user();
		$is_teacher = in_array( 'advit_teacher', (array) $current_user->roles, true )
			&& ! in_array( 'administrator', (array) $current_user->roles, true )
			&& ! in_array( 'advit_super_admin', (array) $current_user->roles, true );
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
		<div class="advit-portal-card" id="advit-student-details">
			<h2><?php esc_html_e( 'Student goals and contact details', 'advit-ems' ); ?></h2>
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
		</div>
		<?php
	}

	private static function exam_type_label( string $exam_type ): string {
		$labels = Advit_Students::get_exam_type_labels();
		return $labels[ $exam_type ] ?? __( 'Course goal not set', 'advit-ems' );
	}

	private static function frontdesk_visits( bool $can_add ): void {
		global $wpdb;
		$today = current_time( 'Y-m-d' );
		$visits = $wpdb->get_results( $wpdb->prepare( "SELECT visit_time, full_name, phone, purpose, status FROM {$wpdb->prefix}advit_frontdesk_visits WHERE visit_date = %s ORDER BY visit_time ASC LIMIT 40", $today ) );
		?>
		<div class="advit-portal-card">
			<h2><?php esc_html_e( 'Front desk — today’s expected visits', 'advit-ems' ); ?></h2>
			<?php if ( empty( $visits ) ) : ?>
				<p><?php esc_html_e( 'No visits are scheduled for today.', 'advit-ems' ); ?></p>
			<?php else : ?>
				<div class="advit-portal-table-wrap"><table class="advit-portal-table"><thead><tr><th><?php esc_html_e( 'Time', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Visitor', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Phone', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Purpose', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Status', 'advit-ems' ); ?></th></tr></thead><tbody>
				<?php foreach ( $visits as $visit ) : ?>
					<tr><td><?php echo esc_html( self::format_time( (string) $visit->visit_time ) ); ?></td><td><?php echo esc_html( (string) $visit->full_name ); ?></td><td><?php echo esc_html( (string) $visit->phone ); ?></td><td><?php echo esc_html( (string) $visit->purpose ); ?></td><td><?php echo esc_html( ucfirst( (string) $visit->status ) ); ?></td></tr>
				<?php endforeach; ?>
				</tbody></table></div>
			<?php endif; ?>
		</div>
		<?php if ( $can_add ) : ?>
			<div class="advit-portal-card"><h2><?php esc_html_e( 'Schedule a front-desk visit', 'advit-ems' ); ?></h2>
				<form class="advit-portal-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<?php wp_nonce_field( 'advit_portal_add_visit' ); ?><input type="hidden" name="action" value="advit_portal_add_visit">
					<label><?php esc_html_e( 'Visitor name', 'advit-ems' ); ?><input name="full_name" maxlength="160" required></label>
					<label><?php esc_html_e( 'Phone', 'advit-ems' ); ?><input name="phone" maxlength="40"></label>
					<label><?php esc_html_e( 'Visit date', 'advit-ems' ); ?><input type="date" name="visit_date" value="<?php echo esc_attr( $today ); ?>" required></label>
					<label><?php esc_html_e( 'Visit time', 'advit-ems' ); ?><input type="time" name="visit_time" required></label>
					<label><?php esc_html_e( 'Purpose', 'advit-ems' ); ?><input name="purpose" maxlength="160" placeholder="<?php esc_attr_e( 'Admission, consultation, fee enquiry…', 'advit-ems' ); ?>"></label>
					<button class="advit-portal-button" type="submit"><?php esc_html_e( 'Save visit', 'advit-ems' ); ?></button>
				</form>
			</div>
		<?php endif; ?>
		<?php
	}

	private static function class_schedule_table( bool $can_manage ): void {
		global $wpdb;
		$today_abbr = strtolower( wp_date( 'D', current_time( 'timestamp' ) ) );
		$batches = $wpdb->get_results( "SELECT b.id, b.name, b.course_slug, b.class_days, b.start_time, b.end_time, b.start_date, b.end_date, b.delivery_mode, b.location, b.join_url, b.capacity, COUNT(s.id) AS student_count FROM {$wpdb->prefix}advit_batches b LEFT JOIN {$wpdb->prefix}advit_students s ON s.batch_code = b.name AND s.archived = 0 AND s.status = 'active' AND (s.remarks IS NULL OR s.remarks NOT LIKE '%DEMO DATA%') WHERE b.status = 'active' AND b.is_demo = 0 GROUP BY b.id ORDER BY b.start_time ASC, b.name ASC" );
		$scheduled = array();
		foreach ( $batches as $batch ) {
			$days = array_filter( array_map( 'trim', explode( ',', strtolower( (string) $batch->class_days ) ) ) );
			$date_in_range = ( ! $batch->start_date || $today >= (string) $batch->start_date ) && ( ! $batch->end_date || $today <= (string) $batch->end_date );
			$today_matches = $date_in_range && ( in_array( 'daily', $days, true ) || ( ! empty( $days ) && in_array( $today_abbr, array_map( static fn( string $day ): string => substr( $day, 0, 3 ), $days ), true ) ) );
			if ( $today_matches ) {
				$scheduled[] = $batch;
			}
		}
		?>
		<div class="advit-portal-card">
			<h2><?php esc_html_e( 'Class schedule and enrolled students', 'advit-ems' ); ?></h2>
			<?php if ( empty( $scheduled ) ) : ?>
				<p><?php esc_html_e( 'No class batches are scheduled for today yet. The super admin can add class days and times below.', 'advit-ems' ); ?></p>
			<?php else : ?>
				<div class="advit-portal-table-wrap"><table class="advit-portal-table"><thead><tr><th><?php esc_html_e( 'Batch', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Course', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Mode', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Days / dates', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Time', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Students', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Capacity', 'advit-ems' ); ?></th></tr></thead><tbody>
				<?php foreach ( $scheduled as $batch ) : ?>
					<tr><td><?php echo esc_html( (string) $batch->name ); ?></td><td><?php echo esc_html( self::course( (string) $batch->course_slug ) ); ?></td><td><?php echo esc_html( 'online' === $batch->delivery_mode ? __( 'Online', 'advit-ems' ) : __( 'Classroom', 'advit-ems' ) ); ?></td><td><?php echo esc_html( (string) ( $batch->class_days ?: 'Daily / not set' ) ); ?><?php if ( $batch->start_date && $batch->end_date ) : ?><br><?php echo esc_html( wp_date( 'M j, Y', strtotime( (string) $batch->start_date ) ) . ' – ' . wp_date( 'M j, Y', strtotime( (string) $batch->end_date ) ) ); ?><?php endif; ?></td><td><?php echo esc_html( $batch->start_time && $batch->end_time ? self::format_time( (string) $batch->start_time ) . ' – ' . self::format_time( (string) $batch->end_time ) : __( 'Time not set', 'advit-ems' ) ); ?></td><td><?php echo esc_html( (string) $batch->student_count ); ?></td><td><?php echo esc_html( (string) $batch->capacity ); ?></td></tr>
				<?php endforeach; ?>
				</tbody></table></div>
			<?php endif; ?>
		</div>
		<?php if ( $can_manage ) : ?>
			<div class="advit-portal-card"><h2><?php esc_html_e( 'Add or update a class batch', 'advit-ems' ); ?></h2>
				<form class="advit-portal-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<?php wp_nonce_field( 'advit_portal_save_batch' ); ?><input type="hidden" name="action" value="advit_portal_save_batch">
					<label><?php esc_html_e( 'Existing batch (optional)', 'advit-ems' ); ?><select name="batch_id" data-class-batch-select><option value="0"><?php esc_html_e( 'Create a new batch', 'advit-ems' ); ?></option><?php foreach ( $batches as $batch ) : ?><option value="<?php echo esc_attr( (string) $batch->id ); ?>" data-class-name="<?php echo esc_attr( (string) $batch->name ); ?>" data-class-course="<?php echo esc_attr( (string) $batch->course_slug ); ?>" data-class-days="<?php echo esc_attr( (string) $batch->class_days ); ?>" data-class-start-time="<?php echo esc_attr( substr( (string) $batch->start_time, 0, 5 ) ); ?>" data-class-end-time="<?php echo esc_attr( substr( (string) $batch->end_time, 0, 5 ) ); ?>" data-class-start-date="<?php echo esc_attr( (string) $batch->start_date ); ?>" data-class-end-date="<?php echo esc_attr( (string) $batch->end_date ); ?>" data-class-mode="<?php echo esc_attr( (string) $batch->delivery_mode ); ?>" data-class-location="<?php echo esc_attr( (string) $batch->location ); ?>" data-class-join-url="<?php echo esc_attr( (string) $batch->join_url ); ?>" data-class-capacity="<?php echo esc_attr( (string) $batch->capacity ); ?>"><?php echo esc_html( (string) $batch->name ); ?></option><?php endforeach; ?></select></label>
					<label><?php esc_html_e( 'Batch name (new batch)', 'advit-ems' ); ?><input name="batch_name" maxlength="160"></label>
					<label><?php esc_html_e( 'Course (new batch)', 'advit-ems' ); ?><select name="course_slug"><option value="pte">PTE</option><option value="ielts">IELTS</option><option value="duolingo">Duolingo English Test</option><option value="other">Other / custom coaching</option></select></label>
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
		<?php
	}

	private static function finance_dashboard(): void {
		global $wpdb;
		$today = current_time( 'Y-m-d' );
		$year_start = substr( $today, 0, 4 ) . '-01-01';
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
			"SELECT COALESCE(SUM(total_fee - total_paid),0) AS balance FROM {$wpdb->prefix}advit_students WHERE archived = 0 AND billing_mode = 'paid' AND total_fee > total_paid AND (remarks IS NULL OR remarks NOT LIKE '%DEMO DATA%')"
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
				<a href="#advit-finance-overview"><?php esc_html_e( 'Overview', 'advit-ems' ); ?></a>
				<a href="#advit-accounting-ledger"><?php esc_html_e( 'Transactions & ledger', 'advit-ems' ); ?></a>
				<a href="#advit-finance-receivables"><?php esc_html_e( 'Student balances', 'advit-ems' ); ?></a>
				<a href="<?php echo esc_url( advit_user_can( 'expenses', 'add' ) ? '#advit-finance-expenses' : '#advit-accounting-ledger' ); ?>"><?php esc_html_e( 'Expenses', 'advit-ems' ); ?></a>
				<a href="#advit-finance-reports"><?php esc_html_e( 'Reports', 'advit-ems' ); ?></a>
				<?php if ( advit_user_can( 'payments', 'approve' ) ) : ?>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=advit-student-payments' ) ); ?>"><?php esc_html_e( 'QR payment reviews', 'advit-ems' ); ?></a>
				<?php endif; ?>
			</nav>
			<p class="advit-finance-data-note"><?php esc_html_e( 'Reports use recorded ADVIT transactions. Separate bank balances and vendor-payable settlements are not currently tracked.', 'advit-ems' ); ?></p>
			<section class="advit-finance-overview" id="advit-finance-overview" aria-labelledby="advit-finance-overview-title">
				<div class="advit-finance-section-heading">
					<div><span class="advit-finance-eyebrow"><?php esc_html_e( 'ADVIT FINANCE', 'advit-ems' ); ?></span><h2 id="advit-finance-overview-title"><?php esc_html_e( 'Accounts overview', 'advit-ems' ); ?></h2></div>
					<p><?php printf( esc_html__( 'Verified collections and approved office expenses · January 1 to %s', 'advit-ems' ), esc_html( wp_date( 'M j, Y', strtotime( $today ) ) ) ); ?></p>
				</div>
				<div class="advit-finance-stat-grid">
					<?php self::kpi( __( 'Total income', 'advit-ems' ), self::money( $income ) ); ?>
					<?php self::kpi( __( 'Total expenses', 'advit-ems' ), self::money( $expenses ) ); ?>
					<?php self::kpi( __( 'Net income', 'advit-ems' ), self::money( $income - $expenses ) ); ?>
					<?php self::kpi( __( 'Outstanding student balances', 'advit-ems' ), self::money( $receivables ? $receivables->balance : 0 ) ); ?>
					<?php self::kpi( __( 'QR payments awaiting review', 'advit-ems' ), (string) $pending_submissions ); ?>
					<?php self::kpi( __( 'Verified transactions this year', 'advit-ems' ), (string) $income_transactions ); ?>
				</div>
			</section>
			<div class="advit-finance-chart-grid" id="advit-finance-reports">
				<?php self::income_expense_chart(); ?>
				<?php self::expense_breakdown_chart( $year_start, $today ); ?>
			</div>
			<?php self::render_finance_receivables(); ?>
		<?php if ( advit_user_can( 'expenses', 'add' ) ) : ?>
			<div class="advit-portal-card" id="advit-finance-expenses"><h2><?php esc_html_e( 'Add office expense', 'advit-ems' ); ?></h2>
				<form class="advit-portal-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<?php wp_nonce_field( 'advit_portal_add_expense' ); ?><input type="hidden" name="action" value="advit_portal_add_expense">
					<label><?php esc_html_e( 'Title', 'advit-ems' ); ?><input name="title" maxlength="160" required></label>
					<label><?php esc_html_e( 'Category', 'advit-ems' ); ?><select name="category"><?php foreach ( array( 'Office Rent', 'Electricity', 'Internet', 'Teacher Salary', 'Staff Salary', 'Stationery', 'Printing', 'Marketing', 'Maintenance', 'Miscellaneous' ) as $category ) : ?><option value="<?php echo esc_attr( $category ); ?>"><?php echo esc_html( $category ); ?></option><?php endforeach; ?></select></label>
					<label><?php esc_html_e( 'Amount (NPR)', 'advit-ems' ); ?><input type="number" name="amount" min="0.01" step="0.01" required></label>
					<label><?php esc_html_e( 'Expense date', 'advit-ems' ); ?><input type="date" name="expense_date" value="<?php echo esc_attr( current_time( 'Y-m-d' ) ); ?>" required></label>
					<label><?php esc_html_e( 'Paid to', 'advit-ems' ); ?><input name="paid_to" maxlength="160"></label>
					<label><?php esc_html_e( 'Payment method', 'advit-ems' ); ?><select name="payment_method"><?php foreach ( Advit_Payments::METHODS as $method => $label ) : ?><option value="<?php echo esc_attr( $method ); ?>"><?php echo esc_html( $label ); ?></option><?php endforeach; ?></select></label>
					<label><?php esc_html_e( 'Voucher / bill reference (optional)', 'advit-ems' ); ?><input name="voucher_number" maxlength="64"></label>
					<label><?php esc_html_e( 'Expense details', 'advit-ems' ); ?><input name="description" maxlength="240"></label>
					<button class="advit-portal-button" type="submit"><?php esc_html_e( 'Save expense', 'advit-ems' ); ?></button>
				</form>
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
		$students = $wpdb->get_results(
			"SELECT student_code, full_name, course_slug, total_fee, total_paid, (total_fee - total_paid) AS balance FROM {$wpdb->prefix}advit_students WHERE archived = 0 AND billing_mode = 'paid' AND total_fee > total_paid AND (remarks IS NULL OR remarks NOT LIKE '%DEMO DATA%') ORDER BY balance DESC, full_name ASC LIMIT 10"
		);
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
		$payment_sql = "SELECT p.payment_date, p.amount, p.payment_method, p.receipt_number, p.note, p.status, s.full_name, s.student_code FROM {$wpdb->prefix}advit_payments p LEFT JOIN {$wpdb->prefix}advit_students s ON s.id = p.student_id WHERE " . implode( ' AND ', $payment_where ) . ' ORDER BY p.payment_date DESC, p.id DESC LIMIT 250';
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
					<tr><td><?php echo esc_html( (string) $payment->payment_date ); ?></td><td><?php echo esc_html( (string) $payment->full_name . ' (' . (string) $payment->student_code . ')' ); ?></td><td><?php echo esc_html( (string) $payment->note ); ?></td><td><?php echo esc_html( (string) $payment->receipt_number ); ?></td><td><?php echo esc_html( ucfirst( (string) $payment->payment_method ) . ' / ' . ucfirst( (string) $payment->status ) ); ?></td><td><?php echo esc_html( self::money( $payment->amount ) ); ?></td></tr>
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
		$students = $wpdb->get_results( "SELECT id, student_code, full_name FROM {$wpdb->prefix}advit_students WHERE archived = 0 AND status = 'active' AND (remarks IS NULL OR remarks NOT LIKE '%DEMO DATA%') ORDER BY full_name LIMIT 200" );
		?>
		<div class="advit-portal-card" id="advit-finance-income"><h2><?php esc_html_e( 'Record student income', 'advit-ems' ); ?></h2><p><?php esc_html_e( 'Only record a payment after funds have been received. This creates a verified receipt and updates the student balance.', 'advit-ems' ); ?></p><form class="advit-portal-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><?php wp_nonce_field( 'advit_portal_add_payment' ); ?><input type="hidden" name="action" value="advit_portal_add_payment"><label><?php esc_html_e( 'Student', 'advit-ems' ); ?><select name="student_id" required><option value=""><?php esc_html_e( 'Select a student', 'advit-ems' ); ?></option><?php foreach ( $students as $student ) : ?><option value="<?php echo esc_attr( (string) $student->id ); ?>"><?php echo esc_html( $student->student_code . ' — ' . $student->full_name ); ?></option><?php endforeach; ?></select></label><label><?php esc_html_e( 'Amount (NPR)', 'advit-ems' ); ?><input type="number" name="amount" min="0.01" step="0.01" required></label><label><?php esc_html_e( 'Payment method', 'advit-ems' ); ?><select name="method"><?php foreach ( Advit_Payments::METHODS as $key => $label ) : ?><option value="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></option><?php endforeach; ?></select></label><label><?php esc_html_e( 'Note / transaction reference', 'advit-ems' ); ?><input name="note" maxlength="240"></label><button class="advit-portal-button" type="submit"><?php esc_html_e( 'Record verified income', 'advit-ems' ); ?></button></form></div>
		<?php
	}

	public static function handle_add_payment(): void {
		Advit_Roles::require_capability( 'payments', 'add' );
		check_admin_referer( 'advit_portal_add_payment' );
		$result = Advit_Payments::add_payment(
			absint( $_POST['student_id'] ?? 0 ),
			(float) ( $_POST['amount'] ?? 0 ),
			sanitize_key( wp_unslash( $_POST['method'] ?? '' ) ),
			sanitize_text_field( wp_unslash( $_POST['note'] ?? '' ) )
		);
		if ( is_wp_error( $result ) ) {
			wp_die( esc_html( $result->get_error_message() ), '', array( 'response' => 400 ) );
		}
		wp_safe_redirect( wp_get_referer() ?: home_url( '/' ) );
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
		Advit_Roles::require_capability( 'expenses', 'add' );
		check_admin_referer( 'advit_portal_add_expense' );
		global $wpdb;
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
		$inserted = $wpdb->insert(
			$wpdb->prefix . 'advit_expenses',
			array(
				'title' => $title,
				'category' => $category,
				'amount' => $amount,
				'expense_date' => $date,
				'payment_method' => $method,
				'paid_to' => sanitize_text_field( wp_unslash( $_POST['paid_to'] ?? '' ) ),
				'description' => $description,
				'voucher_number' => $voucher_number,
				'added_by' => get_current_user_id(),
				'status' => advit_user_can( 'expenses', 'approve' ) ? 'approved' : 'pending',
				'created_at' => current_time( 'mysql' ),
				'updated_at' => current_time( 'mysql' ),
			)
		);
		if ( false === $inserted ) {
			wp_die( esc_html__( 'Unable to save the expense. Please try again.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		advit_audit( 'expense_added', 'expenses', (int) $wpdb->insert_id, array( 'amount' => $amount ) );
		wp_safe_redirect( wp_get_referer() ?: home_url( '/' ) );
		exit;
	}

	public static function handle_add_visit(): void {
		Advit_Roles::require_capability( 'inquiries', 'add' );
		check_admin_referer( 'advit_portal_add_visit' );
		global $wpdb;

		$name = sanitize_text_field( wp_unslash( $_POST['full_name'] ?? '' ) );
		$phone = sanitize_text_field( wp_unslash( $_POST['phone'] ?? '' ) );
		$date = sanitize_text_field( wp_unslash( $_POST['visit_date'] ?? '' ) );
		$time = sanitize_text_field( wp_unslash( $_POST['visit_time'] ?? '' ) );
		$purpose = sanitize_text_field( wp_unslash( $_POST['purpose'] ?? '' ) );
		$parsed_date = DateTimeImmutable::createFromFormat( '!Y-m-d', $date );
		$parsed_time = DateTimeImmutable::createFromFormat( '!H:i', $time );
		if ( '' === $name || ! $parsed_date || $parsed_date->format( 'Y-m-d' ) !== $date || ! $parsed_time || $parsed_time->format( 'H:i' ) !== $time ) {
			wp_die( esc_html__( 'Enter a visitor name and a valid visit date and time.', 'advit-ems' ), '', array( 'response' => 400 ) );
		}

		$inserted = $wpdb->insert(
			$wpdb->prefix . 'advit_frontdesk_visits',
			array(
				'visit_date' => $date,
				'visit_time' => $time . ':00',
				'full_name' => $name,
				'phone' => $phone,
				'purpose' => $purpose,
				'status' => 'scheduled',
				'created_by' => get_current_user_id(),
				'created_at' => current_time( 'mysql' ),
			)
		);
		if ( false === $inserted ) {
			wp_die( esc_html__( 'Unable to save the visit. Please try again.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		advit_audit( 'frontdesk_visit_scheduled', 'inquiries', (int) $wpdb->insert_id, array( 'visit_date' => $date, 'visit_time' => $time ) );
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

		$data = array(
			'class_days' => $class_days,
			'start_time' => $start_time . ':00',
			'end_time' => $end_time . ':00',
			'start_date' => $start_date,
			'end_date' => $end_date,
			'delivery_mode' => $delivery_mode,
			'join_url' => 'online' === $delivery_mode ? $join_url : '',
			'location' => 'classroom' === $delivery_mode ? $location : '',
			'is_demo' => 0,
			'capacity' => $capacity,
			'status' => 'active',
			'updated_at' => current_time( 'mysql' ),
		);
		$table = $wpdb->prefix . 'advit_batches';
		if ( $batch_id > 0 ) {
			$updated = $wpdb->update( $table, $data, array( 'id' => $batch_id ) );
			if ( false === $updated ) {
				wp_die( esc_html__( 'Unable to update the class schedule.', 'advit-ems' ), '', array( 'response' => 500 ) );
			}
		} else {
			$name = sanitize_text_field( wp_unslash( $_POST['batch_name'] ?? '' ) );
			$course = sanitize_key( wp_unslash( $_POST['course_slug'] ?? '' ) );
			$allowed_courses = array( 'pte', 'ielts', 'duolingo', 'other' );
			if ( '' === $name || ! in_array( $course, $allowed_courses, true ) ) {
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

		advit_audit( 'class_schedule_saved', 'courses', $batch_id, array( 'days' => $class_days, 'start_date' => $start_date, 'end_date' => $end_date, 'delivery_mode' => $delivery_mode ) );
		wp_safe_redirect( wp_get_referer() ?: home_url( '/' ) );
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
		<div class="advit-portal-card"><h2><?php esc_html_e( 'My payment history', 'advit-ems' ); ?></h2><?php if ( empty( $rows ) ) : ?><p><?php esc_html_e( 'No payment history yet.', 'advit-ems' ); ?></p><?php else : ?><div class="advit-portal-table-wrap"><table class="advit-portal-table"><thead><tr><th><?php esc_html_e( 'Date', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Receipt', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Method', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Status', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Amount', 'advit-ems' ); ?></th></tr></thead><tbody><?php foreach ( $rows as $item ) : ?><tr><td><?php echo esc_html( $item->payment_date ); ?></td><td><?php echo esc_html( $item->receipt_number ); ?></td><td><?php echo esc_html( $item->payment_method ); ?></td><td><?php echo esc_html( $item->status ); ?></td><td><?php echo esc_html( self::money( $item->amount ) ); ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></div>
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
		$labels = array( 'ielts' => 'IELTS', 'pte' => 'PTE', 'spoken_english' => 'Spoken English', 'other' => 'Other courses' );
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
