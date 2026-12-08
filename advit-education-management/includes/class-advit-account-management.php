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

	private const NOTIFICATION_EMAIL_OPTION = 'advit_admin_notification_email';
	private const DEFAULT_NOTIFICATION_EMAIL = 'advitglobaleducation@gmail.com';
	private const REMOVED_ACCOUNTS_OPTION = 'advit_removed_managed_account_ids';
	private const ARCHIVED_STUDENT_EMAIL_META = 'advit_archived_student_email';
	private const STAFF_TEACHER_ROLE_CHOICE = 'advit_staff_teacher';
	private static bool $admin_notification_sent = false;
	private static bool $account_follow_up_failed = false;

	private const MANAGED_ROLES = array(
		'advit_admin'         => 'ADVIT Admin',
		'advit_staff_admin'   => 'Staff',
		'advit_teacher'       => 'Teacher',
		'advit_finance_admin' => 'Accounts',
		'advit_receptionist'  => 'Reception',
	);

	public static function init(): void {
		add_action( 'admin_menu', array( __CLASS__, 'register_menu' ), 20 );
		add_action( 'admin_post_advit_create_staff_account', array( __CLASS__, 'handle_create' ) );
		add_action( 'admin_post_advit_save_notification_email', array( __CLASS__, 'handle_save_notification_email' ) );
		add_action( 'admin_post_advit_send_staff_password_reset', array( __CLASS__, 'handle_send_password_reset' ) );
		add_action( 'admin_post_advit_update_managed_account_role', array( __CLASS__, 'handle_update_managed_account_role' ) );
		add_action( 'admin_post_advit_delete_managed_account', array( __CLASS__, 'handle_delete_managed_account' ) );
		add_action( 'admin_post_advit_approve_profile_phone', array( __CLASS__, 'handle_approve_profile_phone' ) );
		add_action( 'admin_post_advit_reject_profile_phone', array( __CLASS__, 'handle_reject_profile_phone' ) );
		add_action( 'user_register', array( __CLASS__, 'notify_admin_on_user_creation' ), 10, 2 );
	}

	public static function register_menu(): void {
		if ( ! self::can_manage_accounts() ) {
			return;
		}

		add_submenu_page(
			'advit-ems',
			__( 'ADVIT Account Management', 'advit-ems' ),
			__( 'Accounts', 'advit-ems' ),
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
		$error  = isset( $_GET['account_error'] ) && is_string( $_GET['account_error'] ) ? sanitize_key( wp_unslash( $_GET['account_error'] ) ) : '';
		$reset_status = isset( $_GET['password_reset'] ) && is_string( $_GET['password_reset'] ) ? sanitize_key( wp_unslash( $_GET['password_reset'] ) ) : '';
		$role_status = isset( $_GET['account_role'] ) && is_string( $_GET['account_role'] ) ? sanitize_key( wp_unslash( $_GET['account_role'] ) ) : '';
		$role_updated_user_id = isset( $_GET['account_role_user_id'] ) && is_string( $_GET['account_role_user_id'] ) ? absint( wp_unslash( $_GET['account_role_user_id'] ) ) : 0;
		$delete_status = isset( $_GET['account_deleted'] ) && is_string( $_GET['account_deleted'] ) ? sanitize_key( wp_unslash( $_GET['account_deleted'] ) ) : '';
		$phone_change_status = isset( $_GET['phone_change'] ) && is_string( $_GET['phone_change'] ) ? sanitize_key( wp_unslash( $_GET['phone_change'] ) ) : '';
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
			<h1><?php esc_html_e( 'ADVIT Account Management', 'advit-ems' ); ?></h1>
			<p><?php esc_html_e( 'Create Staff, Accounts, Reception, Teacher, and ADVIT Admin portal accounts. The setup invitation goes to the email address entered for that account; a separate notification goes to the configured ADVIT admin email. Students register themselves and can be closed from Student Accounts while preserving their records; after closure, their email can be used for a separate managed account with a different username. Super Admin accounts continue to use WordPress Users.', 'advit-ems' ); ?></p>
			<?php if ( 'approved' === $phone_change_status ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Phone number verified and updated successfully.', 'advit-ems' ); ?></p></div>
			<?php elseif ( 'rejected' === $phone_change_status ) : ?>
				<div class="notice notice-warning is-dismissible"><p><?php esc_html_e( 'Phone number change rejected. The account kept the previous number.', 'advit-ems' ); ?></p></div>
			<?php elseif ( 'missing' === $phone_change_status ) : ?>
				<div class="notice notice-error is-dismissible"><p><?php esc_html_e( 'This phone number request is no longer available.', 'advit-ems' ); ?></p></div>
			<?php endif; ?>
			<?php
			$notification_email_status = isset( $_GET['notification_email'] ) && is_string( $_GET['notification_email'] )
				? sanitize_key( wp_unslash( $_GET['notification_email'] ) )
				: '';
			?>
			<?php if ( 'updated' === $notification_email_status ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Admin notification and public contact email updated.', 'advit-ems' ); ?></p></div>
			<?php elseif ( 'invalid' === $notification_email_status ) : ?>
				<div class="notice notice-error is-dismissible"><p><?php esc_html_e( 'Enter a valid email address. No changes were saved.', 'advit-ems' ); ?></p></div>
			<?php endif; ?>
			<div class="advit-ems-card">
				<h2><?php esc_html_e( 'Admin notifications and public contact email', 'advit-ems' ); ?></h2>
				<p><?php esc_html_e( 'This address receives ADVIT booking, registration, and other admin notifications, and is displayed on the public Contact Us page. Email delivery still depends on the website mail/SMTP service being configured correctly.', 'advit-ems' ); ?></p>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<?php wp_nonce_field( 'advit_save_notification_email' ); ?>
					<input type="hidden" name="action" value="advit_save_notification_email">
					<table class="form-table">
						<tr>
							<th><label for="advit-notification-email"><?php esc_html_e( 'Admin Gmail / contact email', 'advit-ems' ); ?></label></th>
							<td><input id="advit-notification-email" class="regular-text" type="email" name="notification_email" value="<?php echo esc_attr( self::admin_notification_email() ); ?>" maxlength="160" required></td>
						</tr>
					</table>
					<p><button type="submit" class="button button-primary"><?php esc_html_e( 'Save email address', 'advit-ems' ); ?></button></p>
				</form>
			</div>
			<?php
			$pending_phone_users = get_users(
				array(
					'meta_key' => 'advit_pending_phone',
					'meta_compare' => 'EXISTS',
					'number' => 200,
					'orderby' => 'registered',
					'order' => 'DESC',
				)
			);
			?>
			<div class="advit-ems-card">
				<h2><?php esc_html_e( 'Phone number change requests', 'advit-ems' ); ?></h2>
				<p><?php esc_html_e( 'Verify the requested phone number before approving. The change is not applied to the account or student record until you approve it.', 'advit-ems' ); ?></p>
				<?php if ( empty( $pending_phone_users ) ) : ?>
					<p><?php esc_html_e( 'No phone number changes are waiting for verification.', 'advit-ems' ); ?></p>
				<?php else : ?>
					<table class="widefat striped">
						<thead><tr><th><?php esc_html_e( 'User', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Current phone', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Requested phone', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Requested at', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Action', 'advit-ems' ); ?></th></tr></thead>
						<tbody>
						<?php foreach ( $pending_phone_users as $pending_user ) : ?>
							<?php
							$pending_phone = trim( (string) get_user_meta( $pending_user->ID, 'advit_pending_phone', true ) );
							if ( '' === $pending_phone ) {
								continue;
							}
							$current_phone = (string) get_user_meta( $pending_user->ID, 'advit_phone', true );
							$requested_at = (string) get_user_meta( $pending_user->ID, 'advit_pending_phone_requested_at', true );
							?>
							<tr>
								<td><strong><?php echo esc_html( $pending_user->display_name ); ?></strong><br><small><?php echo esc_html( $pending_user->user_email ); ?></small></td>
								<td><?php echo esc_html( $current_phone ?: __( 'Not set', 'advit-ems' ) ); ?></td>
								<td><strong><?php echo esc_html( $pending_phone ); ?></strong></td>
								<td><?php echo esc_html( $requested_at ? wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), strtotime( $requested_at ), wp_timezone() ) : '—' ); ?></td>
								<td>
									<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline;">
										<?php wp_nonce_field( 'advit_approve_profile_phone_' . (int) $pending_user->ID ); ?><input type="hidden" name="action" value="advit_approve_profile_phone"><input type="hidden" name="user_id" value="<?php echo esc_attr( (string) $pending_user->ID ); ?>"><button type="submit" class="button button-primary"><?php esc_html_e( 'Verify & approve', 'advit-ems' ); ?></button>
									</form>
									<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline;" onsubmit="return confirm('<?php echo esc_js( __( 'Reject this phone number change?', 'advit-ems' ) ); ?>');">
										<?php wp_nonce_field( 'advit_reject_profile_phone_' . (int) $pending_user->ID ); ?><input type="hidden" name="action" value="advit_reject_profile_phone"><input type="hidden" name="user_id" value="<?php echo esc_attr( (string) $pending_user->ID ); ?>"><button type="submit" class="button"><?php esc_html_e( 'Reject', 'advit-ems' ); ?></button>
									</form>
								</td>
							</tr>
						<?php endforeach; ?>
						</tbody>
					</table>
				<?php endif; ?>
			</div>
			<?php if ( 'sent' === $status ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php printf( esc_html__( 'Account created. The setup invitation was accepted by the site mail service for the email address entered for this staff account. The separate admin notification was accepted for %1$s. If the staff member cannot find the invitation, ask them to check spam or use Send reset link in Managed ADVIT accounts.', 'advit-ems' ), esc_html( self::admin_notification_email() ) ); ?></p></div>
			<?php elseif ( 'partial' === $status ) : ?>
				<div class="notice notice-warning is-dismissible"><p><?php esc_html_e( 'Account created, but a follow-up step could not be completed. Check email delivery and Audit Logs; the user can use Send reset link in Managed ADVIT accounts to set a password.', 'advit-ems' ); ?></p></div>
			<?php elseif ( 'failed' === $status ) : ?>
				<div class="notice notice-error is-dismissible"><p>
					<?php
					if ( 'username_exists' === $error ) {
						esc_html_e( 'That username is already in use. Choose a unique username, or use the previous username when reactivating a removed account.', 'advit-ems' );
					} elseif ( 'closed_student_username_exists' === $error ) {
						esc_html_e( 'That username belongs to the closed student record. Choose a different username for the new account.', 'advit-ems' );
					} elseif ( 'email_exists' === $error ) {
						esc_html_e( 'That email is linked to an active account. Close the student account or remove the managed account before reusing the email address.', 'advit-ems' );
					} elseif ( 'student_email_archive_failed' === $error ) {
						esc_html_e( 'The closed student email could not be safely released. No new account was created; please try again or contact the administrator.', 'advit-ems' );
					} elseif ( 'password' === $error ) {
						esc_html_e( 'Choose an initial password with at least 8 characters.', 'advit-ems' );
					} elseif ( 'role_assignment' === $error ) {
						esc_html_e( 'The account was created, but its full role assignment could not be verified. Review the account before sharing its login.', 'advit-ems' );
					} else {
						esc_html_e( 'The account could not be created. Check all required fields and try again.', 'advit-ems' );
					}
					?>
				</p></div>
			<?php endif; ?>
			<?php if ( 'sent' === $reset_status ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Password reset link sent to the staff member’s email address.', 'advit-ems' ); ?></p></div>
			<?php elseif ( 'failed' === $reset_status ) : ?>
				<div class="notice notice-error is-dismissible"><p><?php esc_html_e( 'The password reset email could not be sent. Check the site mail configuration and try again.', 'advit-ems' ); ?></p></div>
			<?php endif; ?>
			<?php if ( 'updated' === $role_status ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'The account role was updated.', 'advit-ems' ); ?></p></div>
			<?php elseif ( 'unchanged' === $role_status ) : ?>
				<div class="notice notice-info is-dismissible"><p><?php esc_html_e( 'The account already has that role.', 'advit-ems' ); ?></p></div>
			<?php elseif ( 'failed' === $role_status ) : ?>
				<div class="notice notice-error is-dismissible"><p><?php esc_html_e( 'The account role could not be updated. Refresh and try again.', 'advit-ems' ); ?></p></div>
			<?php endif; ?>
			<?php if ( 'success' === $delete_status ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'The account was removed and can no longer sign in. Its email address can be used again unless it belongs to another account.', 'advit-ems' ); ?></p></div>
			<?php elseif ( 'failed' === $delete_status ) : ?>
				<div class="notice notice-error is-dismissible"><p><?php esc_html_e( 'The account could not be removed. Refresh and try again.', 'advit-ems' ); ?></p></div>
			<?php endif; ?>

			<div class="advit-ems-card">
				<h2><?php esc_html_e( 'Create an ADVIT account', 'advit-ems' ); ?></h2>
				<p><?php esc_html_e( 'Set the initial password and share the username and password securely with the staff member. A password setup/reset link is also sent to their email; passwords are never emailed or logged.', 'advit-ems' ); ?></p>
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
							<th><label for="advit-account-phone"><?php esc_html_e( 'Phone number', 'advit-ems' ); ?></label></th>
							<td><input id="advit-account-phone" class="regular-text" type="tel" name="phone" maxlength="40" autocomplete="tel" required></td>
						</tr>
						<tr>
							<th><label for="advit-account-password"><?php esc_html_e( 'Initial password', 'advit-ems' ); ?></label></th>
							<td>
								<input id="advit-account-password" class="regular-text" type="password" name="user_pass" minlength="8" autocomplete="new-password" required>
								<p><button type="button" class="button" data-advit-password-toggle aria-controls="advit-account-password" aria-pressed="false" data-show-label="<?php esc_attr_e( 'Show password', 'advit-ems' ); ?>" data-hide-label="<?php esc_attr_e( 'Hide password', 'advit-ems' ); ?>"><?php esc_html_e( 'Show password', 'advit-ems' ); ?></button></p>
								<p class="description"><?php esc_html_e( 'Use at least 8 characters. Share this password with the staff member securely; do not send it by email.', 'advit-ems' ); ?></p>
							</td>
						</tr>
						<tr>
							<th><label for="advit-account-role"><?php esc_html_e( 'Portal role', 'advit-ems' ); ?></label></th>
							<td>
								<select id="advit-account-role" name="role" required>
									<?php foreach ( self::MANAGED_ROLES as $role => $label ) : ?>
										<option value="<?php echo esc_attr( $role ); ?>"><?php echo esc_html( $label ); ?></option>
									<?php endforeach; ?>
									<option value="<?php echo esc_attr( self::STAFF_TEACHER_ROLE_CHOICE ); ?>"><?php esc_html_e( 'Staff + Teacher', 'advit-ems' ); ?></option>
								</select>
								<p class="description"><?php esc_html_e( 'Only accounts with both Staff and Teacher roles can switch between those workspaces. Accounts with one role stay in that role’s dashboard. Super Admin uses WordPress login and is managed through WordPress Users.', 'advit-ems' ); ?></p>
							</td>
						</tr>
					</table>
					<p><button type="submit" class="button button-primary"><?php esc_html_e( 'Create account and email password setup link', 'advit-ems' ); ?></button></p>
				</form>
			</div>

			<div class="advit-ems-card">
				<h2><?php esc_html_e( 'Managed ADVIT accounts', 'advit-ems' ); ?></h2>
				<table class="wp-list-table widefat fixed striped">
					<thead><tr><th><?php esc_html_e( 'Name', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Username', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Email', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Phone', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Role', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Created', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Account actions', 'advit-ems' ); ?></th></tr></thead>
					<tbody>
						<?php if ( empty( $users ) ) : ?>
							<tr><td colspan="7"><?php esc_html_e( 'No managed staff accounts found.', 'advit-ems' ); ?></td></tr>
						<?php else : ?>
							<?php foreach ( $users as $user ) : ?>
								<?php $role = self::account_role_choice( $user ); ?>
								<?php $can_change_role = self::can_change_account_role( $user ); ?>
								<tr>
									<td><?php echo esc_html( $user->display_name ); ?></td>
									<td><code><?php echo esc_html( $user->user_login ); ?></code></td>
									<td><?php echo esc_html( $user->user_email ); ?></td>
									<td><?php echo esc_html( (string) get_user_meta( $user->ID, 'advit_phone', true ) ); ?></td>
									<td>
										<?php if ( $can_change_role ) : ?>
											<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
												<?php wp_nonce_field( 'advit_update_managed_account_role_' . (int) $user->ID ); ?>
												<input type="hidden" name="action" value="advit_update_managed_account_role">
												<input type="hidden" name="user_id" value="<?php echo esc_attr( (string) $user->ID ); ?>">
												<select name="role" aria-label="<?php echo esc_attr( sprintf( __( 'Role for %s', 'advit-ems' ), $user->display_name ) ); ?>">
													<?php foreach ( self::MANAGED_ROLES as $available_role => $label ) : ?>
														<option value="<?php echo esc_attr( $available_role ); ?>" <?php selected( $role, $available_role ); ?>><?php echo esc_html( $label ); ?></option>
													<?php endforeach; ?>
													<option value="<?php echo esc_attr( self::STAFF_TEACHER_ROLE_CHOICE ); ?>" <?php selected( $role, self::STAFF_TEACHER_ROLE_CHOICE ); ?>><?php esc_html_e( 'Staff + Teacher', 'advit-ems' ); ?></option>
												</select>
												<button type="submit" class="button"><?php esc_html_e( 'Update role', 'advit-ems' ); ?></button>
											</form>
											<?php if ( in_array( $role_status, array( 'updated', 'unchanged' ), true ) && $role_updated_user_id === (int) $user->ID ) : ?>
												<div class="advit-account-role-confirmation" role="status">
													<span class="advit-account-role-check" aria-hidden="true">✓</span>
													<span><?php printf( esc_html__( 'Current role: %s', 'advit-ems' ), esc_html( self::role_choice_label( $role ) ) ); ?></span>
												</div>
											<?php endif; ?>
										<?php else : ?>
											<?php echo esc_html( implode( ', ', array_map( static function ( string $assigned_role ): string { return self::MANAGED_ROLES[ $assigned_role ] ?? $assigned_role; }, (array) $user->roles ) ) ); ?>
										<?php endif; ?>
									</td>
									<td><?php echo esc_html( $user->user_registered ); ?></td>
									<td>
										<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
											<?php wp_nonce_field( 'advit_send_staff_password_reset_' . (int) $user->ID ); ?>
											<input type="hidden" name="action" value="advit_send_staff_password_reset">
											<input type="hidden" name="user_id" value="<?php echo esc_attr( (string) $user->ID ); ?>">
											<button type="submit" class="button"><?php esc_html_e( 'Send reset link', 'advit-ems' ); ?></button>
										</form>
										<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('<?php echo esc_js( __( 'Permanently remove this account? This cannot be undone.', 'advit-ems' ) ); ?>');">
											<?php wp_nonce_field( 'advit_delete_managed_account_' . (int) $user->ID ); ?>
											<input type="hidden" name="action" value="advit_delete_managed_account">
											<input type="hidden" name="user_id" value="<?php echo esc_attr( (string) $user->ID ); ?>">
											<button type="submit" class="button button-link-delete"><?php esc_html_e( 'Remove account', 'advit-ems' ); ?></button>
										</form>
									</td>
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
		$phone = isset( $_POST['phone'] ) && is_string( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '';
		$password = isset( $_POST['user_pass'] ) && is_string( $_POST['user_pass'] ) ? wp_unslash( $_POST['user_pass'] ) : '';
		$role = isset( $_POST['role'] ) && is_string( $_POST['role'] ) ? sanitize_key( wp_unslash( $_POST['role'] ) ) : '';
		$password_length = strlen( $password ) <= 4096 ? preg_match_all( '/[\s\S]/u', $password ) : false;

		if (
			'' === $display_name
			|| strlen( $display_name ) > 100
			|| '' === $user_login
			|| strlen( $user_login ) > 60
			|| ! validate_username( $user_login )
			|| ! is_email( $user_email )
			|| '' === $phone
			|| strlen( $phone ) > 40
			|| strlen( $password ) > 4096
			|| false === $password_length
			|| ! self::is_valid_role_choice( $role )
		) {
			advit_audit( 'staff_account_creation_rejected', 'accounts', 0, array( 'role' => $role ) );
			self::redirect_account_creation( 'failed', 'invalid' );
		}
		$assigned_role = self::primary_role_for_choice( $role );
		$existing_email_user_id = email_exists( $user_email );
		$reusable_user_id = self::reusable_removed_account_id( $user_email, $existing_email_user_id );
		$closed_student_user_id = self::closed_student_user_id( $user_email, $existing_email_user_id );
		if ( $existing_email_user_id && ! $reusable_user_id && ! $closed_student_user_id ) {
			advit_audit( 'staff_account_creation_rejected', 'accounts', 0, array( 'role' => $role, 'reason' => 'email_exists' ) );
			self::redirect_account_creation( 'failed', 'email_exists' );
		}
		$username_owner_id = username_exists( $user_login );
		if ( $username_owner_id && (int) $username_owner_id !== $reusable_user_id ) {
			$error = (int) $username_owner_id === $closed_student_user_id ? 'closed_student_username_exists' : 'username_exists';
			advit_audit( 'staff_account_creation_rejected', 'accounts', 0, array( 'role' => $role, 'reason' => $error ) );
			self::redirect_account_creation( 'failed', $error );
		}
		if ( $reusable_user_id ) {
			$reusable_user = get_user_by( 'id', $reusable_user_id );
			if ( ! $reusable_user instanceof WP_User || $reusable_user->user_login !== $user_login ) {
				advit_audit( 'staff_account_creation_rejected', 'accounts', 0, array( 'role' => $role, 'reason' => 'removed_account_username_mismatch' ) );
				self::redirect_account_creation( 'failed', 'username_exists' );
			}
		}
		if ( $password_length < 8 ) {
			advit_audit( 'staff_account_creation_rejected', 'accounts', 0, array( 'role' => $role, 'reason' => 'password_too_short' ) );
			self::redirect_account_creation( 'failed', 'password' );
		}

		self::$admin_notification_sent = false;
		self::$account_follow_up_failed = false;
		$user_data = array(
			'user_login'   => $user_login,
			'user_email'   => $user_email,
			'user_pass'    => $password,
			'display_name' => $display_name,
			'first_name'   => $display_name,
			'meta_input'   => array( 'advit_phone' => $phone ),
			'role'         => $assigned_role,
		);
		$archived_student_email = false;
		if ( $closed_student_user_id ) {
			$archived_student_email = self::archive_closed_student_email( $closed_student_user_id, $user_email );
			if ( ! $archived_student_email ) {
				error_log( 'ADVIT could not release the email for closed student user ID ' . $closed_student_user_id );
				advit_audit( 'closed_student_email_reuse_failed', 'accounts', $closed_student_user_id, array( 'role' => $role ) );
				self::redirect_account_creation( 'failed', 'student_email_archive_failed' );
			}
		}
		if ( $reusable_user_id ) {
			unset( $user_data['user_login'], $user_data['role'], $user_data['meta_input'] );
			$user_data['ID'] = $reusable_user_id;
			$user_id = wp_update_user( $user_data );
			if ( ! is_wp_error( $user_id ) ) {
				if ( is_multisite() ) {
					$added_to_site = add_user_to_blog( get_current_blog_id(), $reusable_user_id, $assigned_role );
					if ( is_wp_error( $added_to_site ) || ! $added_to_site ) {
						error_log( 'ADVIT removed managed account could not be restored to the site for user ID ' . $reusable_user_id );
						advit_audit( 'staff_account_reactivation_failed', 'accounts', $reusable_user_id, array( 'role' => $role ) );
						self::redirect_account_creation( 'failed', 'invalid' );
					}
				}
				update_user_meta( $reusable_user_id, 'advit_phone', $phone );
				advit_audit( 'managed_account_reactivated', 'accounts', $reusable_user_id, array( 'role' => $role ) );
			}
		} else {
			try {
				$user_id = wp_insert_user( $user_data );
			} catch ( \Throwable $error ) {
				self::$account_follow_up_failed = true;
				error_log( 'ADVIT account insertion hook threw ' . get_class( $error ) . '; verifying the new account before continuing.' );
				$recovered_user = get_user_by( 'login', $user_login );
				if (
					! $recovered_user instanceof WP_User
					|| strtolower( trim( $recovered_user->user_email ) ) !== strtolower( trim( $user_email ) )
					|| ! in_array( $assigned_role, (array) $recovered_user->roles, true )
				) {
					if ( $archived_student_email ) {
						self::restore_closed_student_email( $closed_student_user_id, $user_email );
					}
					self::redirect_account_creation( 'failed', 'invalid' );
				}
				$user_id = (int) $recovered_user->ID;
				if ( ! self::$admin_notification_sent ) {
					self::notify_admin_on_user_creation( $user_id );
				}
			}
		}
		if ( is_wp_error( $user_id ) || ! $user_id ) {
			if ( $archived_student_email ) {
				self::restore_closed_student_email( $closed_student_user_id, $user_email );
			}
			$error = is_wp_error( $user_id ) ? $user_id->get_error_message() : 'No user ID was returned.';
			error_log( 'ADVIT account creation failed: ' . $error );
			advit_audit( 'staff_account_creation_failed', 'accounts', 0, array( 'role' => $role ) );
			self::redirect_account_creation( 'failed', 'invalid' );
		}
		$created_user = get_user_by( 'id', (int) $user_id );
		if ( ! $created_user instanceof WP_User || ! self::assign_role_choice( $created_user, $role ) ) {
			error_log( 'ADVIT account role assignment could not be verified for user ID ' . (int) $user_id );
			advit_audit( 'staff_account_role_assignment_failed', 'accounts', (int) $user_id, array( 'role' => $role ) );
			self::redirect_account_creation( 'failed', 'role_assignment' );
		}
		self::clear_removed_account_marker( $user_email );

		$user = get_user_by( 'id', (int) $user_id );
		if ( $reusable_user_id ) {
			self::notify_admin_on_user_creation( (int) $user_id );
		}
		$follow_up_failed = self::$account_follow_up_failed;
		try {
			$reset_key = $user instanceof WP_User ? get_password_reset_key( $user ) : new WP_Error( 'advit_user_missing', __( 'Created user could not be loaded.', 'advit-ems' ) );
		} catch ( \Throwable $error ) {
			$follow_up_failed = true;
			$reset_key = new WP_Error( 'advit_reset_key_failed', __( 'The password setup link could not be created.', 'advit-ems' ) );
			error_log( 'ADVIT password setup link creation threw ' . get_class( $error ) . ' for user ID ' . (int) $user_id );
		}
		$invite_sent = false;
		if ( $user instanceof WP_User && ! is_wp_error( $reset_key ) ) {
			$reset_url = network_site_url(
				'wp-login.php?action=rp&key=' . rawurlencode( (string) $reset_key ) . '&login=' . rawurlencode( $user->user_login ),
				'login'
			);
			try {
				$invite_sent = wp_mail(
					$user_email,
					sprintf( __( 'Set up your %s portal account', 'advit-ems' ), get_bloginfo( 'name' ) ),
					sprintf(
						__( "Hello %1\$s,\n\nAn ADVIT administrator created your %2\$s account.\nUsername: %3\$s\n\nSet your own password using this secure link:\n%4\$s\n\nIf you did not expect this account, contact ADVIT Global Education.\n", 'advit-ems' ),
						$display_name,
						self::role_choice_label( $role ),
						$user_login,
						$reset_url
					)
				);
			} catch ( \Throwable $error ) {
				$follow_up_failed = true;
				error_log( 'ADVIT account invitation email threw ' . get_class( $error ) . ' for user ID ' . (int) $user_id );
			}
		} else {
			$follow_up_failed = true;
			error_log( 'ADVIT account setup link could not be created for user ID ' . (int) $user_id );
		}

		$admin_sent = self::$admin_notification_sent;

		try {
			advit_audit( 'account_invitation_sent', 'accounts', (int) $user_id, array( 'invite_sent' => $invite_sent ) );
		} catch ( \Throwable $error ) {
			$follow_up_failed = true;
			error_log( 'ADVIT account invitation audit logging threw ' . get_class( $error ) . ' for user ID ' . (int) $user_id );
		}

		if ( ! $admin_sent ) {
			error_log( 'ADVIT account creation notification could not be sent to ' . self::admin_notification_email() . ' for user ID ' . (int) $user_id );
		}
		if ( ! $invite_sent ) {
			error_log( 'ADVIT account setup email could not be sent for user ID ' . (int) $user_id );
		}

		$result = $admin_sent && $invite_sent && ! $follow_up_failed ? 'sent' : 'partial';
		wp_safe_redirect( add_query_arg( 'account_created', $result, admin_url( 'admin.php?page=advit-staff-accounts' ) ) );
		exit;
	}

	public static function handle_save_notification_email(): void {
		if ( ! self::can_manage_accounts() ) {
			wp_die( esc_html__( 'Forbidden', 'advit-ems' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'advit_save_notification_email' );

		$email = isset( $_POST['notification_email'] ) && is_string( $_POST['notification_email'] )
			? sanitize_email( wp_unslash( $_POST['notification_email'] ) )
			: '';
		if ( ! is_email( $email ) ) {
			wp_safe_redirect( add_query_arg( 'notification_email', 'invalid', admin_url( 'admin.php?page=advit-staff-accounts' ) ) );
			exit;
		}

		update_option( self::NOTIFICATION_EMAIL_OPTION, $email, false );
		wp_safe_redirect( add_query_arg( 'notification_email', 'updated', admin_url( 'admin.php?page=advit-staff-accounts' ) ) );
		exit;
	}

	public static function handle_send_password_reset(): void {
		if ( ! self::can_manage_accounts() ) {
			wp_die( esc_html__( 'Forbidden', 'advit-ems' ), '', array( 'response' => 403 ) );
		}

		$user_id = isset( $_POST['user_id'] ) ? absint( $_POST['user_id'] ) : 0;
		check_admin_referer( 'advit_send_staff_password_reset_' . $user_id );
		$user = $user_id > 0 ? get_user_by( 'id', $user_id ) : false;
		if ( ! $user instanceof WP_User || ! array_intersect( array_keys( self::MANAGED_ROLES ), (array) $user->roles ) ) {
			wp_die( esc_html__( 'This managed account could not be found.', 'advit-ems' ), '', array( 'response' => 404 ) );
		}

		$reset_key = get_password_reset_key( $user );
		$sent = false;
		if ( ! is_wp_error( $reset_key ) ) {
			$reset_url = network_site_url(
				'wp-login.php?action=rp&key=' . rawurlencode( (string) $reset_key ) . '&login=' . rawurlencode( $user->user_login ),
				'login'
			);
			$sent = wp_mail(
				$user->user_email,
				sprintf( __( 'Reset your %s portal password', 'advit-ems' ), get_bloginfo( 'name' ) ),
				sprintf(
					__( "Hello %1\$s,\n\nAn ADVIT administrator requested a password reset for your account.\nUse this secure, one-time link to choose a new password:\n%2\$s\n\nIf you did not expect this email, you can ignore it.\n", 'advit-ems' ),
					$user->display_name,
					$reset_url
				)
			);
		}

		advit_audit( 'staff_password_reset_email_requested', 'accounts', $user_id, array( 'email_sent' => $sent ) );
		wp_safe_redirect( add_query_arg( 'password_reset', $sent ? 'sent' : 'failed', admin_url( 'admin.php?page=advit-staff-accounts' ) ) );
		exit;
	}

	public static function handle_delete_managed_account(): void {
		if ( ! self::can_manage_accounts() ) {
			wp_die( esc_html__( 'Forbidden', 'advit-ems' ), '', array( 'response' => 403 ) );
		}

		$user_id = isset( $_POST['user_id'] ) ? absint( $_POST['user_id'] ) : 0;
		check_admin_referer( 'advit_delete_managed_account_' . $user_id );
		$user = $user_id > 0 ? get_user_by( 'id', $user_id ) : false;
		$managed_user = self::is_managed_account( $user );
		$deletable = $managed_user
			&& $user_id !== get_current_user_id()
			&& ! user_can( $user, 'manage_options' )
			&& ! in_array( 'administrator', (array) $user->roles, true )
			&& ! in_array( 'advit_super_admin', (array) $user->roles, true );
		if ( ! $deletable ) {
			wp_die( esc_html__( 'This account cannot be removed here. Super Admin and your current account are protected.', 'advit-ems' ), '', array( 'response' => 403 ) );
		}

		$removed_accounts = get_option( self::REMOVED_ACCOUNTS_OPTION, array() );
		$removed_accounts = is_array( $removed_accounts ) ? $removed_accounts : array();
		$removed_accounts[ self::account_email_key( $user->user_email ) ] = $user_id;
		update_option( self::REMOVED_ACCOUNTS_OPTION, $removed_accounts, false );
		require_once ABSPATH . 'wp-admin/includes/user.php';
		$deleted = wp_delete_user( $user_id, get_current_user_id() );
		if ( ! $deleted ) {
			unset( $removed_accounts[ self::account_email_key( $user->user_email ) ] );
			update_option( self::REMOVED_ACCOUNTS_OPTION, $removed_accounts, false );
		}
		clean_user_cache( $user_id );
		advit_audit( 'managed_account_removed', 'accounts', $user_id, array( 'role' => (string) reset( $user->roles ), 'success' => (bool) $deleted ) );
		wp_safe_redirect( add_query_arg( 'account_deleted', $deleted ? 'success' : 'failed', admin_url( 'admin.php?page=advit-staff-accounts' ) ) );
		exit;
	}

	public static function handle_update_managed_account_role(): void {
		if ( ! self::can_manage_accounts() ) {
			wp_die( esc_html__( 'Forbidden', 'advit-ems' ), '', array( 'response' => 403 ) );
		}

		$user_id = isset( $_POST['user_id'] ) ? absint( $_POST['user_id'] ) : 0;
		check_admin_referer( 'advit_update_managed_account_role_' . $user_id );
		$user = $user_id > 0 ? get_user_by( 'id', $user_id ) : false;
		$managed_user = self::is_managed_account( $user );
		$protected_user = ! self::can_change_account_role( $user );
		$raw_role = isset( $_POST['role'] ) && is_string( $_POST['role'] ) ? sanitize_key( wp_unslash( $_POST['role'] ) ) : '';
		if ( ! $managed_user || $protected_user || ! self::is_valid_role_choice( $raw_role ) ) {
			wp_die( esc_html__( 'This account role cannot be changed here.', 'advit-ems' ), '', array( 'response' => 403 ) );
		}

		$old_roles = (array) $user->roles;
		if ( self::account_role_choice( $user ) === $raw_role ) {
			$redirect_url = add_query_arg( 'account_role', 'unchanged', admin_url( 'admin.php?page=advit-staff-accounts' ) );
			$redirect_url = add_query_arg( 'account_role_user_id', (string) $user_id, $redirect_url );
			wp_safe_redirect( $redirect_url );
			exit;
		}

		$updated = self::assign_role_choice( $user, $raw_role );
		advit_audit(
			'managed_account_role_changed',
			'accounts',
			$user_id,
			array(
				'old_roles' => implode( ',', $old_roles ),
				'new_role' => $raw_role,
				'success' => $updated,
			)
		);
		if ( ! $updated ) {
			error_log( 'ADVIT managed account role update could not be verified for user ID ' . $user_id );
		}

		$redirect_url = add_query_arg( 'account_role', $updated ? 'updated' : 'failed', admin_url( 'admin.php?page=advit-staff-accounts' ) );
		if ( $updated ) {
			$redirect_url = add_query_arg( 'account_role_user_id', (string) $user_id, $redirect_url );
		}
		wp_safe_redirect( $redirect_url );
		exit;
	}

	private static function redirect_account_creation( string $status, string $error = '' ): void {
		$args = array( 'account_created' => $status );
		if ( '' !== $error ) {
			$args['account_error'] = $error;
		}
		wp_safe_redirect( add_query_arg( $args, admin_url( 'admin.php?page=advit-staff-accounts' ) ) );
		exit;
	}

	public static function notify_admin_on_user_creation( int $user_id, array $userdata = array() ): void {
		$user = get_user_by( 'id', $user_id );
		if ( ! $user instanceof WP_User ) {
			return;
		}

		$role = (string) reset( $user->roles );
		$role_label = self::MANAGED_ROLES[ $role ] ?? ( 'advit_student' === $role ? __( 'Student', 'advit-ems' ) : $role );
		$mail_exception = '';
		try {
			$sent = wp_mail(
				self::admin_notification_email(),
				__( 'New ADVIT account created', 'advit-ems' ),
				sprintf(
					__( "An account was created on the ADVIT website.\n\nName: %1\$s\nUsername: %2\$s\nEmail: %3\$s\nPhone: %4\$s\nRole: %5\$s\nUser ID: %6\$d\nCreated by user ID: %7\$d\n\nNo password or password-reset link is included in this notification.\n", 'advit-ems' ),
					$user->display_name,
					$user->user_login,
					$user->user_email,
					(string) get_user_meta( $user_id, 'advit_phone', true ),
					$role_label,
					$user_id,
					get_current_user_id()
				)
			);
		} catch ( \Throwable $error ) {
			$sent = false;
			$mail_exception = get_class( $error );
		}
		if ( ! $sent ) {
			$exception_detail = '' !== $mail_exception ? ' (mailer threw ' . $mail_exception . ')' : '';
			error_log( 'ADVIT account creation notification could not be sent to ' . self::admin_notification_email() . ' for user ID ' . $user_id . $exception_detail );
		}
		if ( current_user_can( 'manage_options' ) || current_user_can( 'advit_manage_staff' ) ) {
			self::$admin_notification_sent = $sent;
		}

		try {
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
		} catch ( \Throwable $error ) {
			self::$account_follow_up_failed = true;
			error_log( 'ADVIT account-created audit logging threw ' . get_class( $error ) . ' for user ID ' . $user_id );
		}
	}

	public static function admin_notification_email(): string {
		$email = sanitize_email( (string) get_option( self::NOTIFICATION_EMAIL_OPTION, self::DEFAULT_NOTIFICATION_EMAIL ) );
		if ( in_array( strtolower( $email ), array( 'advidglobaleducation@gmail.com', 'advdiglobaleducation@gmail.com' ), true ) ) {
			$email = self::DEFAULT_NOTIFICATION_EMAIL;
			update_option( self::NOTIFICATION_EMAIL_OPTION, $email );
		}
		return is_email( $email ) ? $email : self::DEFAULT_NOTIFICATION_EMAIL;
	}

	public static function handle_approve_profile_phone(): void {
		if ( ! self::can_manage_accounts() ) {
			wp_die( esc_html__( 'Forbidden', 'advit-ems' ), '', array( 'response' => 403 ) );
		}
		$user_id = isset( $_POST['user_id'] ) ? absint( $_POST['user_id'] ) : 0;
		check_admin_referer( 'advit_approve_profile_phone_' . $user_id );
		$user = get_user_by( 'id', $user_id );
		$phone = trim( (string) get_user_meta( $user_id, 'advit_pending_phone', true ) );
		if ( ! $user instanceof WP_User || '' === $phone ) {
			wp_safe_redirect( add_query_arg( 'phone_change', 'missing', admin_url( 'admin.php?page=advit-staff-accounts' ) ) );
			exit;
		}
		update_user_meta( $user_id, 'advit_phone', $phone );
		global $wpdb;
		$student = $wpdb->get_row( $wpdb->prepare(
			"SELECT id FROM {$wpdb->prefix}advit_students WHERE user_id = %d AND archived = 0 LIMIT 1",
			$user_id
		) );
		if ( $student ) {
			$wpdb->update(
				$wpdb->prefix . 'advit_students',
				array( 'phone' => $phone, 'updated_at' => current_time( 'mysql' ) ),
				array( 'id' => (int) $student->id, 'user_id' => $user_id, 'archived' => 0 ),
				array( '%s', '%s' ),
				array( '%d', '%d', '%d' )
			);
		}
		delete_user_meta( $user_id, 'advit_pending_phone' );
		delete_user_meta( $user_id, 'advit_pending_phone_name' );
		delete_user_meta( $user_id, 'advit_pending_phone_address' );
		delete_user_meta( $user_id, 'advit_pending_phone_requested_at' );
		advit_audit( 'profile_phone_verified', 'accounts', $user_id, array( 'phone' => $phone ) );
		$wpdb->insert(
			$wpdb->prefix . 'advit_notifications',
			array(
				'user_id' => $user_id,
				'title' => __( 'Phone number verified', 'advit-ems' ),
				'message' => sprintf( __( 'Super Admin verified and approved your new phone number: %s', 'advit-ems' ), $phone ),
				'link' => 'role-dashboard/#advit-dashboard-profile',
				'type' => 'phone_verified',
				'is_read' => 0,
				'created_at' => current_time( 'mysql' ),
			),
			array( '%d', '%s', '%s', '%s', '%s', '%d', '%s' )
		);
		wp_safe_redirect( add_query_arg( 'phone_change', 'approved', admin_url( 'admin.php?page=advit-staff-accounts' ) ) );
		exit;
	}

	public static function handle_reject_profile_phone(): void {
		if ( ! self::can_manage_accounts() ) {
			wp_die( esc_html__( 'Forbidden', 'advit-ems' ), '', array( 'response' => 403 ) );
		}
		$user_id = isset( $_POST['user_id'] ) ? absint( $_POST['user_id'] ) : 0;
		check_admin_referer( 'advit_reject_profile_phone_' . $user_id );
		if ( get_user_by( 'id', $user_id ) ) {
			delete_user_meta( $user_id, 'advit_pending_phone' );
			delete_user_meta( $user_id, 'advit_pending_phone_name' );
			delete_user_meta( $user_id, 'advit_pending_phone_address' );
			delete_user_meta( $user_id, 'advit_pending_phone_requested_at' );
			advit_audit( 'profile_phone_rejected', 'accounts', $user_id );
			global $wpdb;
			$wpdb->insert(
				$wpdb->prefix . 'advit_notifications',
				array(
					'user_id' => $user_id,
					'title' => __( 'Phone number change rejected', 'advit-ems' ),
					'message' => __( 'Super Admin rejected the requested phone number change. Your previous number remains active.', 'advit-ems' ),
					'link' => 'role-dashboard/#advit-dashboard-profile',
					'type' => 'phone_rejected',
					'is_read' => 0,
					'created_at' => current_time( 'mysql' ),
				),
				array( '%d', '%s', '%s', '%s', '%s', '%d', '%s' )
			);
		}
		wp_safe_redirect( add_query_arg( 'phone_change', 'rejected', admin_url( 'admin.php?page=advit-staff-accounts' ) ) );
		exit;
	}

	private static function can_manage_accounts(): bool {
		return current_user_can( 'manage_options' ) || current_user_can( 'advit_manage_staff' );
	}

	private static function reusable_removed_account_id( string $email, $existing_user_id ): int {
		$existing_user_id = absint( $existing_user_id );
		if ( ! $existing_user_id ) {
			return 0;
		}

		$removed_accounts = get_option( self::REMOVED_ACCOUNTS_OPTION, array() );
		$email_key = self::account_email_key( $email );
		if ( ! is_array( $removed_accounts ) || (int) ( $removed_accounts[ $email_key ] ?? 0 ) !== $existing_user_id ) {
			return 0;
		}

		$user = get_user_by( 'id', $existing_user_id );
		if (
			! $user instanceof WP_User
			|| strtolower( trim( $user->user_email ) ) !== strtolower( trim( $email ) )
			|| ! empty( $user->roles )
			|| user_can( $user, 'manage_options' )
			|| user_can( $user, 'advit_manage_staff' )
			|| in_array( 'advit_student', (array) $user->roles, true )
			|| in_array( 'advit_super_admin', (array) $user->roles, true )
			|| in_array( 'administrator', (array) $user->roles, true )
		) {
			return 0;
		}

		if ( ! empty( $user->roles ) || ( is_multisite() && is_user_member_of_blog( $existing_user_id, get_current_blog_id() ) ) ) {
			return 0;
		}

		return $existing_user_id;
	}

	private static function closed_student_user_id( string $email, $existing_user_id ): int {
		$existing_user_id = absint( $existing_user_id );
		if ( ! $existing_user_id ) {
			return 0;
		}

		$user = get_user_by( 'id', $existing_user_id );
		if (
			! $user instanceof WP_User
			|| strtolower( trim( $user->user_email ) ) !== strtolower( trim( $email ) )
			|| array( 'advit_student' ) !== array_values( (array) $user->roles )
			|| 'closed' !== (string) get_user_meta( $existing_user_id, 'advit_account_status', true )
			|| user_can( $user, 'manage_options' )
			|| user_can( $user, 'advit_manage_staff' )
		) {
			return 0;
		}

		return $existing_user_id;
	}

	private static function archive_closed_student_email( int $user_id, string $email ): bool {
		$replacement_email = sprintf(
			'closed-student-%d-%s@advit.invalid',
			$user_id,
			substr( hash( 'sha256', strtolower( trim( $email ) ) ), 0, 12 )
		);
		if ( email_exists( $replacement_email ) ) {
			return false;
		}

		update_user_meta( $user_id, self::ARCHIVED_STUDENT_EMAIL_META, $email );
		if ( strtolower( trim( (string) get_user_meta( $user_id, self::ARCHIVED_STUDENT_EMAIL_META, true ) ) ) !== strtolower( trim( $email ) ) ) {
			delete_user_meta( $user_id, self::ARCHIVED_STUDENT_EMAIL_META );
			return false;
		}

		$result = wp_update_user(
			array(
				'ID'         => $user_id,
				'user_email' => $replacement_email,
			)
		);
		if ( is_wp_error( $result ) || ! $result ) {
			delete_user_meta( $user_id, self::ARCHIVED_STUDENT_EMAIL_META );
			return false;
		}
		$archived_user = get_user_by( 'id', $user_id );
		if ( ! $archived_user instanceof WP_User || strtolower( trim( $archived_user->user_email ) ) !== strtolower( trim( $replacement_email ) ) ) {
			$restore_result = wp_update_user(
				array(
					'ID'         => $user_id,
					'user_email' => $email,
				)
			);
			if ( is_wp_error( $restore_result ) || ! $restore_result ) {
				error_log( 'ADVIT could not restore the original email for closed student user ID ' . $user_id );
			} else {
				delete_user_meta( $user_id, self::ARCHIVED_STUDENT_EMAIL_META );
			}
			return false;
		}

		return true;
	}

	private static function restore_closed_student_email( int $user_id, string $email ): void {
		$result = wp_update_user(
			array(
				'ID'         => $user_id,
				'user_email' => $email,
			)
		);
		if ( is_wp_error( $result ) || ! $result ) {
			error_log( 'ADVIT could not restore the original email for closed student user ID ' . $user_id );
			return;
		}

		delete_user_meta( $user_id, self::ARCHIVED_STUDENT_EMAIL_META );
	}

	private static function account_email_key( string $email ): string {
		return hash( 'sha256', strtolower( trim( $email ) ) );
	}

	private static function clear_removed_account_marker( string $email ): void {
		$removed_accounts = get_option( self::REMOVED_ACCOUNTS_OPTION, array() );
		if ( ! is_array( $removed_accounts ) ) {
			return;
		}
		unset( $removed_accounts[ self::account_email_key( $email ) ] );
		update_option( self::REMOVED_ACCOUNTS_OPTION, $removed_accounts, false );
	}

	private static function is_valid_role_choice( string $role ): bool {
		if ( self::STAFF_TEACHER_ROLE_CHOICE === $role ) {
			return (bool) get_role( 'advit_staff_admin' ) && (bool) get_role( 'advit_teacher' );
		}

		return isset( self::MANAGED_ROLES[ $role ] ) && (bool) get_role( $role );
	}

	private static function primary_role_for_choice( string $role ): string {
		return self::STAFF_TEACHER_ROLE_CHOICE === $role ? 'advit_staff_admin' : $role;
	}

	private static function role_choice_label( string $role ): string {
		if ( self::STAFF_TEACHER_ROLE_CHOICE === $role ) {
			return __( 'Staff + Teacher', 'advit-ems' );
		}

		return self::MANAGED_ROLES[ $role ] ?? $role;
	}

	private static function account_role_choice( WP_User $user ): string {
		$roles = (array) $user->roles;
		if (
			in_array( 'advit_staff_admin', $roles, true )
			&& in_array( 'advit_teacher', $roles, true )
		) {
			return self::STAFF_TEACHER_ROLE_CHOICE;
		}

		foreach ( array_keys( self::MANAGED_ROLES ) as $managed_role ) {
			if ( in_array( $managed_role, $roles, true ) ) {
				return $managed_role;
			}
		}

		return (string) reset( $roles );
	}

	private static function assign_role_choice( WP_User $user, string $role ): bool {
		if ( ! self::is_valid_role_choice( $role ) ) {
			return false;
		}

		$primary_role = self::primary_role_for_choice( $role );
		$user->set_role( $primary_role );
		if ( self::STAFF_TEACHER_ROLE_CHOICE === $role ) {
			$user->add_role( 'advit_teacher' );
		}

		$updated_user = get_user_by( 'id', (int) $user->ID );
		if ( ! $updated_user instanceof WP_User ) {
			return false;
		}
		$expected_roles = self::STAFF_TEACHER_ROLE_CHOICE === $role
			? array( 'advit_staff_admin', 'advit_teacher' )
			: array( $primary_role );

		return empty( array_diff( $expected_roles, (array) $updated_user->roles ) )
			&& empty( array_diff( (array) $updated_user->roles, $expected_roles ) );
	}

	private static function is_managed_account( $user ): bool {
		if ( ! $user instanceof WP_User || empty( $user->roles ) ) {
			return false;
		}

		return empty( array_diff( (array) $user->roles, array_keys( self::MANAGED_ROLES ) ) );
	}

	private static function can_change_account_role( $user ): bool {
		return self::is_managed_account( $user )
			&& (int) $user->ID !== get_current_user_id()
			&& ! user_can( $user, 'manage_options' )
			&& ! user_can( $user, 'advit_manage_staff' )
			&& ! in_array( 'administrator', (array) $user->roles, true )
			&& ! in_array( 'advit_super_admin', (array) $user->roles, true );
	}
}
