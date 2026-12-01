<?php
/**
 * Admin-managed creation and audit of non-student ADVIT portal accounts.
 *
 * @package Advit_EMS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Advit_Account_Management {

	private const NOTIFICATION_EMAIL = 'advitglobaleducation@gmail.com';
	private static bool $admin_notification_sent = false;

	private const MANAGED_ROLES = array(
		'advit_admin'         => 'ADVIT Admin',
		'advit_staff_admin'   => 'Staff Admin',
		'advit_teacher'       => 'Teacher',
		'advit_finance_admin' => 'Finance Admin',
		'advit_receptionist'  => 'Receptionist',
	);

	public static function init(): void {
		add_action( 'admin_menu', array( __CLASS__, 'register_menu' ), 20 );
		add_action( 'admin_post_advit_create_staff_account', array( __CLASS__, 'handle_create' ) );
		add_action( 'user_register', array( __CLASS__, 'notify_admin_on_user_creation' ), 10, 2 );
	}

	public static function register_menu(): void {
		if ( ! self::can_manage_accounts() ) {
			return;
		}

		add_submenu_page(
			'advit-ems',
			__( 'ADVIT Staff Accounts', 'advit-ems' ),
			__( 'Staff Accounts', 'advit-ems' ),
			'advit_manage_staff',
			'advit-staff-accounts',
			array( __CLASS__, 'render_page' )
		);
	}

	public static function render_page(): void {
		if ( ! self::can_manage_accounts() ) {
			wp_die( esc_html__( 'Forbidden', 'advit-ems' ), '', array( 'response' => 403 ) );
		}

		$status = isset( $_GET['account_created'] ) && is_string( $_GET['account_created'] ) ? sanitize_key( wp_unslash( $_GET['account_created'] ) ) : '';
		$users = get_users(
			array(
				'role__in' => array_keys( self::MANAGED_ROLES ),
				'number'   => 200,
				'orderby'  => 'registered',
				'order'    => 'DESC',
			)
		);
		?>
		<div class="wrap advit-ems-wrap">
			<h1><?php esc_html_e( 'Staff & Admin Accounts', 'advit-ems' ); ?></h1>
			<p><?php esc_html_e( 'Create non-student ADVIT portal accounts here. Public visitors cannot create administrator or staff accounts. New users receive a password-setup link, and account details are sent to the ADVIT admin mailbox.', 'advit-ems' ); ?></p>
			<?php if ( 'sent' === $status ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Account created. The user invitation and admin notification were sent.', 'advit-ems' ); ?></p></div>
			<?php elseif ( 'partial' === $status ) : ?>
				<div class="notice notice-warning is-dismissible"><p><?php esc_html_e( 'Account created, but one or more notification emails failed. Check the site mail configuration and Audit Logs; the user can use the password-reset page to set a password.', 'advit-ems' ); ?></p></div>
			<?php elseif ( 'failed' === $status ) : ?>
				<div class="notice notice-error is-dismissible"><p><?php esc_html_e( 'The account could not be created. Check the form and try again.', 'advit-ems' ); ?></p></div>
			<?php endif; ?>

			<div class="advit-ems-card">
				<h2><?php esc_html_e( 'Create an ADVIT account', 'advit-ems' ); ?></h2>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<?php wp_nonce_field( 'advit_create_staff_account' ); ?>
					<input type="hidden" name="action" value="advit_create_staff_account">
					<table class="form-table">
						<tr>
							<th><label for="advit-account-name"><?php esc_html_e( 'Full name', 'advit-ems' ); ?></label></th>
							<td><input id="advit-account-name" class="regular-text" type="text" name="display_name" maxlength="100" required></td>
						</tr>
						<tr>
							<th><label for="advit-account-username"><?php esc_html_e( 'Username', 'advit-ems' ); ?></label></th>
							<td><input id="advit-account-username" class="regular-text" type="text" name="user_login" maxlength="60" autocomplete="off" required></td>
						</tr>
						<tr>
							<th><label for="advit-account-email"><?php esc_html_e( 'Email address', 'advit-ems' ); ?></label></th>
							<td><input id="advit-account-email" class="regular-text" type="email" name="user_email" maxlength="100" required></td>
						</tr>
						<tr>
							<th><label for="advit-account-role"><?php esc_html_e( 'Portal role', 'advit-ems' ); ?></label></th>
							<td>
								<select id="advit-account-role" name="role" required>
									<?php foreach ( self::MANAGED_ROLES as $role => $label ) : ?>
										<option value="<?php echo esc_attr( $role ); ?>"><?php echo esc_html( $label ); ?></option>
									<?php endforeach; ?>
								</select>
								<p class="description"><?php esc_html_e( 'Full WordPress Administrator and Super Admin roles are intentionally not assignable here. Create those only through WordPress Users while signed in as a trusted site administrator.', 'advit-ems' ); ?></p>
							</td>
						</tr>
					</table>
					<p><button type="submit" class="button button-primary"><?php esc_html_e( 'Create account and send setup emails', 'advit-ems' ); ?></button></p>
				</form>
			</div>

			<div class="advit-ems-card">
				<h2><?php esc_html_e( 'Managed ADVIT accounts', 'advit-ems' ); ?></h2>
				<table class="wp-list-table widefat fixed striped">
					<thead><tr><th><?php esc_html_e( 'Name', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Username', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Email', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Role', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Created', 'advit-ems' ); ?></th></tr></thead>
					<tbody>
						<?php if ( empty( $users ) ) : ?>
							<tr><td colspan="5"><?php esc_html_e( 'No managed staff accounts found.', 'advit-ems' ); ?></td></tr>
						<?php else : ?>
							<?php foreach ( $users as $user ) : ?>
								<?php $role = (string) reset( $user->roles ); ?>
								<tr>
									<td><?php echo esc_html( $user->display_name ); ?></td>
									<td><code><?php echo esc_html( $user->user_login ); ?></code></td>
									<td><?php echo esc_html( $user->user_email ); ?></td>
									<td><?php echo esc_html( self::MANAGED_ROLES[ $role ] ?? $role ); ?></td>
									<td><?php echo esc_html( $user->user_registered ); ?></td>
								</tr>
							<?php endforeach; ?>
						<?php endif; ?>
					</tbody>
				</table>
				<p class="description"><?php esc_html_e( 'Account creation, registration, approval and sign-in activity is recorded in ADVIT EMS → Audit Logs. Passwords and reset links are never written to logs or sent to the admin mailbox.', 'advit-ems' ); ?></p>
				<p><a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=advit-ems-audit' ) ); ?>"><?php esc_html_e( 'View Audit Logs', 'advit-ems' ); ?></a></p>
			</div>
		</div>
		<?php
	}

	public static function handle_create(): void {
		if ( ! self::can_manage_accounts() ) {
			wp_die( esc_html__( 'Forbidden', 'advit-ems' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'advit_create_staff_account' );

		$display_name = isset( $_POST['display_name'] ) && is_string( $_POST['display_name'] ) ? sanitize_text_field( wp_unslash( $_POST['display_name'] ) ) : '';
		$raw_login = isset( $_POST['user_login'] ) && is_string( $_POST['user_login'] ) ? wp_unslash( $_POST['user_login'] ) : '';
		$user_login = sanitize_user( $raw_login, true );
		$user_email = isset( $_POST['user_email'] ) && is_string( $_POST['user_email'] ) ? sanitize_email( wp_unslash( $_POST['user_email'] ) ) : '';
		$role = isset( $_POST['role'] ) && is_string( $_POST['role'] ) ? sanitize_key( wp_unslash( $_POST['role'] ) ) : '';

		if (
			'' === $display_name
			|| strlen( $display_name ) > 100
			|| '' === $user_login
			|| strlen( $user_login ) > 60
			|| ! validate_username( $user_login )
			|| username_exists( $user_login )
			|| ! is_email( $user_email )
			|| email_exists( $user_email )
			|| ! isset( self::MANAGED_ROLES[ $role ] )
			|| ! get_role( $role )
		) {
			advit_audit( 'staff_account_creation_rejected', 'accounts', 0, array( 'role' => $role ) );
			wp_safe_redirect( add_query_arg( 'account_created', 'failed', admin_url( 'admin.php?page=advit-staff-accounts' ) ) );
			exit;
		}

		self::$admin_notification_sent = false;
		$user_id = wp_insert_user(
			array(
				'user_login'   => $user_login,
				'user_email'   => $user_email,
				'user_pass'    => wp_generate_password( 40, true, true ),
				'display_name' => $display_name,
				'first_name'   => $display_name,
				'role'         => $role,
			)
		);
		if ( is_wp_error( $user_id ) ) {
			error_log( 'ADVIT account creation failed: ' . $user_id->get_error_message() );
			advit_audit( 'staff_account_creation_failed', 'accounts', 0, array( 'role' => $role ) );
			wp_safe_redirect( add_query_arg( 'account_created', 'failed', admin_url( 'admin.php?page=advit-staff-accounts' ) ) );
			exit;
		}

		$user = get_user_by( 'id', (int) $user_id );
		$reset_key = $user instanceof WP_User ? get_password_reset_key( $user ) : new WP_Error( 'advit_user_missing', __( 'Created user could not be loaded.', 'advit-ems' ) );
		$invite_sent = false;
		if ( $user instanceof WP_User && ! is_wp_error( $reset_key ) ) {
			$reset_url = network_site_url(
				'wp-login.php?action=rp&key=' . rawurlencode( (string) $reset_key ) . '&login=' . rawurlencode( $user->user_login ),
				'login'
			);
			$invite_sent = wp_mail(
				$user_email,
				sprintf( __( 'Set up your %s portal account', 'advit-ems' ), get_bloginfo( 'name' ) ),
				sprintf(
					__( "Hello %1\$s,\n\nAn ADVIT administrator created your %2\$s account.\nUsername: %3\$s\n\nSet your own password using this secure link:\n%4\$s\n\nIf you did not expect this account, contact ADVIT Global Education.\n", 'advit-ems' ),
					$display_name,
					self::MANAGED_ROLES[ $role ],
					$user_login,
					$reset_url
				)
			);
		} else {
			error_log( 'ADVIT account setup link could not be created for user ID ' . (int) $user_id );
		}

		$admin_sent = self::$admin_notification_sent;

		advit_audit( 'account_invitation_sent', 'accounts', (int) $user_id, array( 'invite_sent' => $invite_sent ) );

		if ( ! $admin_sent ) {
			error_log( 'ADVIT account creation notification could not be sent to ' . self::NOTIFICATION_EMAIL . ' for user ID ' . (int) $user_id );
		}
		if ( ! $invite_sent ) {
			error_log( 'ADVIT account setup email could not be sent for user ID ' . (int) $user_id );
		}

		$result = $admin_sent && $invite_sent ? 'sent' : 'partial';
		wp_safe_redirect( add_query_arg( 'account_created', $result, admin_url( 'admin.php?page=advit-staff-accounts' ) ) );
		exit;
	}

	public static function notify_admin_on_user_creation( int $user_id, array $userdata = array() ): void {
		$user = get_user_by( 'id', $user_id );
		if ( ! $user instanceof WP_User || in_array( 'advit_student', (array) $user->roles, true ) ) {
			return;
		}

		$role = (string) reset( $user->roles );
		$role_label = self::MANAGED_ROLES[ $role ] ?? $role;
		$sent = wp_mail(
			self::NOTIFICATION_EMAIL,
			__( 'New ADVIT account created', 'advit-ems' ),
			sprintf(
				__( "An account was created on the ADVIT website.\n\nName: %1\$s\nUsername: %2\$s\nEmail: %3\$s\nRole: %4\$s\nUser ID: %5\$d\nCreated by user ID: %6\$d\n\nNo password or password-reset link is included in this notification.\n", 'advit-ems' ),
				$user->display_name,
				$user->user_login,
				$user->user_email,
				$role_label,
				$user_id,
				get_current_user_id()
			)
		);
		if ( ! $sent ) {
			error_log( 'ADVIT account creation notification could not be sent to ' . self::NOTIFICATION_EMAIL . ' for user ID ' . $user_id );
		}
		if ( current_user_can( 'manage_options' ) || current_user_can( 'advit_manage_staff' ) ) {
			self::$admin_notification_sent = $sent;
		}

		advit_audit(
			'account_created',
			'accounts',
			$user_id,
			array(
				'username' => $user->user_login,
				'email' => $user->user_email,
				'role' => $role,
				'admin_notice_sent' => $sent,
			)
		);
	}

	public static function admin_notification_email(): string {
		return self::NOTIFICATION_EMAIL;
	}

	private static function can_manage_accounts(): bool {
		return current_user_can( 'manage_options' ) || current_user_can( 'advit_manage_staff' );
	}
}
