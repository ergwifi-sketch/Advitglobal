<?php
/**
 * Template Name: Student Login
 *
 * @package Advit_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
get_template_part(
	'template-parts/page-banner',
	null,
	array(
		'page_key' => 'student_login',
		'title'    => __( 'Student Portal Login', 'advit-theme' ),
		'intro'    => __( 'Sign in to view your attendance, study materials, mock test feedback, and payment records.', 'advit-theme' ),
	)
);

$advit_reg_status = isset( $_GET['reg_status'] ) ? sanitize_key( wp_unslash( $_GET['reg_status'] ) ) : '';
$advit_reg_msg    = isset( $_GET['advit_msg'] ) ? sanitize_text_field( wp_unslash( $_GET['advit_msg'] ) ) : '';
$advit_reset_status = isset( $_GET['reset_status'] ) ? sanitize_key( wp_unslash( $_GET['reset_status'] ) ) : '';
$advit_account_status = isset( $_GET['account_status'] ) ? sanitize_key( wp_unslash( $_GET['account_status'] ) ) : '';
$advit_login_error = isset( $_GET['advit_login_error'] ) ? sanitize_key( wp_unslash( $_GET['advit_login_error'] ) ) : '';
$advit_requested_redirect = isset( $_GET['redirect_to'] ) && is_string( $_GET['redirect_to'] ) ? wp_validate_redirect( wp_unslash( $_GET['redirect_to'] ), '' ) : '';
$advit_login_redirect = '' !== $advit_requested_redirect ? $advit_requested_redirect : home_url( '/student-dashboard/' );
$advit_register_url = add_query_arg( 'auth', 'register', get_permalink() );
if ( '' !== $advit_requested_redirect ) {
	$advit_register_url = add_query_arg( 'redirect_to', $advit_requested_redirect, $advit_register_url );
}
$advit_google_client_id = (string) ( advit_theme_get_brand_data()['google_client_id'] ?? '' );
?>
<section class="advit-section">
	<div class="advit-container advit-grid-2">
		<div>
			<?php if ( is_user_logged_in() ) : ?>
				<?php $advit_user = wp_get_current_user(); ?>
				<div class="advit-form-card">
					<h3>
						<?php
						/* translators: %s: user display name */
						echo esc_html( sprintf( __( 'Signed in as %s', 'advit-theme' ), $advit_user->display_name ) );
						?>
					</h3>
					<?php if ( in_array( 'advit_student', (array) $advit_user->roles, true ) ) : ?>
						<?php $advit_portal_status = (string) get_user_meta( $advit_user->ID, 'advit_portal_status', true ); ?>
						<?php if ( 'approved' === $advit_portal_status ) : ?>
							<p><strong><?php esc_html_e( 'Student code:', 'advit-theme' ); ?></strong> <?php echo esc_html( (string) get_user_meta( $advit_user->ID, 'advit_student_code', true ) ); ?></p>
							<a class="advit-btn advit-btn-primary" href="<?php echo esc_url( home_url( '/student-dashboard/' ) ); ?>"><?php esc_html_e( 'Open Student Dashboard', 'advit-theme' ); ?></a>
						<?php elseif ( 'pending_email_verification' === $advit_portal_status || '1' !== (string) get_user_meta( $advit_user->ID, 'advit_email_verified', true ) ) : ?>
							<p class="advit-alert advit-alert-error"><?php esc_html_e( 'Please verify your email using the activation link sent to your inbox before signing in.', 'advit-theme' ); ?></p>
						<?php elseif ( 'rejected' === $advit_portal_status ) : ?>
							<p class="advit-alert advit-alert-error"><?php esc_html_e( 'Your registration was not approved. Please contact ADVIT Global Education.', 'advit-theme' ); ?></p>
						<?php else : ?>
							<p class="advit-alert advit-alert-success"><?php esc_html_e( 'Your email is verified and your registration is awaiting ADVIT administrator approval. Your dashboard will show this status until approval is complete.', 'advit-theme' ); ?></p>
						<?php endif; ?>
					<?php endif; ?>
					<p style="color:var(--advit-muted);"><?php esc_html_e( 'Your session is active. Use the links below to open your workspace or sign out.', 'advit-theme' ); ?></p>
					<div style="display:flex;gap:10px;flex-wrap:wrap;">
						<?php if ( current_user_can( 'advit_ems_access' ) || current_user_can( 'manage_options' ) ) : ?>
							<a class="advit-btn advit-btn-primary" href="<?php echo esc_url( admin_url( 'admin.php?page=advit-ems' ) ); ?>"><?php esc_html_e( 'Open ADVIT EMS Dashboard', 'advit-theme' ); ?></a>
						<?php endif; ?>
						<a class="advit-btn advit-btn-outline" href="<?php echo esc_url( wp_logout_url( get_permalink() ) ); ?>"><?php esc_html_e( 'Sign Out', 'advit-theme' ); ?></a>
					</div>
				</div>
			<?php else : ?>
				<?php if ( 'success' === $advit_reg_status ) : ?>
					<div class="advit-toast" role="status" aria-live="polite" data-advit-toast><?php esc_html_e( 'Verification email sent. Please check your inbox and spam folder.', 'advit-theme' ); ?></div>
				<?php elseif ( 'verified' === $advit_reg_status ) : ?>
					<div class="advit-toast" role="status" aria-live="polite" data-advit-toast><?php esc_html_e( 'Account created and email verified. Your account is waiting for ADVIT approval.', 'advit-theme' ); ?></div>
				<?php elseif ( 'account_exists' === $advit_reg_status ) : ?>
				<?php elseif ( 'sent' === $advit_reset_status ) : ?>
					<div class="advit-toast" role="status" aria-live="polite" data-advit-toast><?php esc_html_e( 'If an account matches that email, password reset instructions have been sent.', 'advit-theme' ); ?></div>
				<?php endif; ?>
				<div class="advit-tabs" role="tablist">
					<button type="button" class="advit-tab-btn is-active" data-auth-tab="login"><?php esc_html_e( 'Sign In', 'advit-theme' ); ?></button>
					<button type="button" class="advit-tab-btn" data-auth-tab="register"><?php esc_html_e( 'Create Account', 'advit-theme' ); ?></button>
				</div>

				<?php if ( 'success' === $advit_reg_status ) : ?>
					<div class="advit-alert advit-alert-success"><strong><?php esc_html_e( 'Verify your email to continue.', 'advit-theme' ); ?></strong> <?php esc_html_e( 'We sent an activation link to your email address. Click it to continue to your requested page or student dashboard. Your account will remain read-only until ADVIT approves your registration.', 'advit-theme' ); ?></div>
				<?php elseif ( 'verified' === $advit_reg_status ) : ?>
					<div class="advit-alert advit-alert-success"><?php esc_html_e( 'Email verified. Your student account is awaiting ADVIT administrator approval.', 'advit-theme' ); ?></div>
				<?php elseif ( 'account_exists' === $advit_reg_status ) : ?>
					<div class="advit-alert advit-alert-error">
						<?php esc_html_e( 'This email is already registered. Use the sign-in form below or reset your password if needed.', 'advit-theme' ); ?>
						<a href="#advit-login-form"><?php esc_html_e( 'Go to sign in', 'advit-theme' ); ?></a>
						<?php esc_html_e( 'or', 'advit-theme' ); ?>
						<a href="<?php echo esc_url( wp_lostpassword_url( get_permalink() ) ); ?>"><?php esc_html_e( 'reset your password', 'advit-theme' ); ?></a>
					</div>
				<?php elseif ( 'suspended' === $advit_account_status || 'closed' === $advit_account_status ) : ?>
					<div class="advit-alert advit-alert-error"><?php esc_html_e( 'This student account does not currently have portal access. Please contact ADVIT Global Education.', 'advit-theme' ); ?></div>
				<?php elseif ( 'failed' === $advit_login_error ) : ?>
					<div class="advit-alert advit-alert-error" role="alert"><?php esc_html_e( 'The email, username, Student ID, or password was not accepted. Please try again.', 'advit-theme' ); ?></div>
				<?php elseif ( 'closed' === $advit_login_error ) : ?>
					<div class="advit-alert advit-alert-error" role="alert"><?php esc_html_e( 'This student account is closed. Please ask an ADVIT administrator to reactivate it.', 'advit-theme' ); ?></div>
				<?php elseif ( 'suspended' === $advit_login_error ) : ?>
					<div class="advit-alert advit-alert-error" role="alert"><?php esc_html_e( 'This student account is temporarily suspended. Please contact ADVIT Global Education.', 'advit-theme' ); ?></div>
				<?php elseif ( 'pending' === $advit_login_error ) : ?>
					<div class="advit-alert advit-alert-error" role="alert"><?php esc_html_e( 'Please verify your email or wait for ADVIT administrator approval before signing in.', 'advit-theme' ); ?></div>
				<?php elseif ( 'role' === $advit_login_error ) : ?>
					<div class="advit-alert advit-alert-error" role="alert"><?php esc_html_e( 'Please sign in through the portal matching your account role.', 'advit-theme' ); ?></div>
				<?php elseif ( 'verification_error' === $advit_reg_status ) : ?>
					<div class="advit-alert advit-alert-error"><?php esc_html_e( 'That activation link is invalid or expired. Please contact ADVIT to request a new link.', 'advit-theme' ); ?></div>
				<?php elseif ( 'error' === $advit_reg_status ) : ?>
					<div class="advit-alert advit-alert-error"><?php echo esc_html( '' !== $advit_reg_msg ? $advit_reg_msg : __( 'Registration failed.', 'advit-theme' ) ); ?></div>
				<?php endif; ?>

				<div id="advit-login-form" class="advit-form-card advit-student-role-login" data-auth-panel="login">
					<div class="advit-student-role-heading">
						<div class="advit-role-login-icon" aria-hidden="true">
							<svg viewBox="0 0 48 48" fill="none" aria-hidden="true" focusable="false"><path d="m5 18 19-10 19 10-19 10L5 18Z" stroke="currentColor" stroke-width="3" stroke-linejoin="round"/><path d="M12 22v10c7 6 17 6 24 0V22M43 19v13" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/><circle cx="43" cy="35" r="2.5" fill="currentColor"/></svg>
						</div>
						<div>
							<span class="advit-portal-eyebrow"><?php esc_html_e( 'STUDENT ACCESS', 'advit-theme' ); ?></span>
							<h3><?php esc_html_e( 'Student sign in', 'advit-theme' ); ?></h3>
						</div>
					</div>
					<p><?php esc_html_e( 'Open your approved student account and learning dashboard.', 'advit-theme' ); ?></p>
					<?php if ( class_exists( 'Advit_Portals' ) ) : ?>
						<form name="loginform" id="loginform" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
							<?php wp_nonce_field( 'advit_portal_login', 'advit_portal_login_nonce' ); ?>
							<input type="hidden" name="action" value="advit_portal_login" />
							<input type="hidden" name="portal" value="student" />
							<input type="hidden" name="redirect_to" value="<?php echo esc_url( $advit_login_redirect ); ?>" />
							<p class="login-username">
								<label for="user_login"><?php esc_html_e( 'Email, Username, or Student ID', 'advit-theme' ); ?></label>
								<input type="text" name="log" id="user_login" autocomplete="username" class="input" value="" size="20" required />
							</p>
							<p class="login-password">
								<label for="user_pass"><?php esc_html_e( 'Password', 'advit-theme' ); ?></label>
								<input type="password" name="pwd" id="user_pass" autocomplete="current-password" spellcheck="false" class="input" value="" size="20" required />
							</p>
							<p class="login-remember"><label><input name="rememberme" type="checkbox" id="rememberme" value="1" /> <?php esc_html_e( 'Remember Me', 'advit-theme' ); ?></label></p>
							<p class="login-submit">
								<input type="submit" name="wp-submit" id="wp-submit" class="button button-primary" value="<?php esc_attr_e( 'Sign In', 'advit-theme' ); ?>" />
							</p>
						</form>
					<?php else : ?>
						<?php
						wp_login_form(
							array(
								'redirect'       => $advit_login_redirect,
								'label_username' => __( 'Email, Username, or Student ID', 'advit-theme' ),
								'label_password' => __( 'Password', 'advit-theme' ),
								'label_log_in'   => __( 'Sign In', 'advit-theme' ),
							)
						);
						?>
					<?php endif; ?>
					<p style="margin-top:12px;margin-bottom:0;">
						<a href="<?php echo esc_url( wp_lostpassword_url( get_permalink() ) ); ?>"><?php esc_html_e( 'Forgot password?', 'advit-theme' ); ?></a>
					</p>
					<p class="advit-auth-create-prompt">
						<?php esc_html_e( 'New to ADVIT?', 'advit-theme' ); ?>
						<a href="<?php echo esc_url( $advit_register_url ); ?>"><?php esc_html_e( 'Create your student account', 'advit-theme' ); ?></a>
					</p>
				</div>

				<div class="advit-form-card" data-auth-panel="register" hidden>
					<h3><?php esc_html_e( 'Create Student Account', 'advit-theme' ); ?></h3>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<?php wp_nonce_field( 'advit_student_register', 'advit_register_nonce' ); ?>
						<input type="hidden" name="action" value="advit_student_register" />
						<input type="hidden" name="redirect_to" value="<?php echo esc_url( $advit_register_url ); ?>" />
						<input type="hidden" name="redirect_after_register" value="<?php echo esc_url( $advit_requested_redirect ); ?>" />
						<div class="advit-sr-only" aria-hidden="true">
							<input type="text" name="advit_hp_website" tabindex="-1" autocomplete="off" />
						</div>
						<div class="advit-field">
							<label for="reg_full_name"><?php esc_html_e( 'Full Name *', 'advit-theme' ); ?></label>
							<input type="text" id="reg_full_name" name="full_name" required />
						</div>
						<div class="advit-field">
							<label for="reg_email"><?php esc_html_e( 'Email Address *', 'advit-theme' ); ?></label>
							<input type="email" id="reg_email" name="email" required />
						</div>
						<div class="advit-field">
							<label for="reg_phone"><?php esc_html_e( 'Phone / WhatsApp *', 'advit-theme' ); ?></label>
							<input type="tel" id="reg_phone" name="phone" required />
						</div>
						<div class="advit-field">
							<label for="reg_course"><?php esc_html_e( 'Course *', 'advit-theme' ); ?></label>
							<select id="reg_course" name="exam_type" required>
								<option value="ielts_academic">IELTS Academic</option>
								<option value="ielts_general">IELTS General Training</option>
								<option value="pte_academic">PTE Academic</option>
								<option value="pte_core">PTE Core</option>
								<option value="toefl_ibt">TOEFL iBT</option>
								<option value="duolingo_english_test">Duolingo English Test</option>
								<option value="english_foundation">English Foundation</option>
								<option value="other">Other / custom course</option>
							</select>
						</div>
						<div class="advit-field">
							<label for="reg_target_score"><?php esc_html_e( 'Target band / score *', 'advit-theme' ); ?></label>
							<input type="text" id="reg_target_score" name="target_score" maxlength="40" placeholder="<?php esc_attr_e( 'For example: IELTS 7.0 or PTE 65', 'advit-theme' ); ?>" required />
						</div>
						<div class="advit-field">
							<label for="reg_target_country"><?php esc_html_e( 'Target country *', 'advit-theme' ); ?></label>
							<input type="text" id="reg_target_country" name="target_country" maxlength="100" autocomplete="country-name" required />
						</div>
						<div class="advit-field">
							<label for="reg_password"><?php esc_html_e( 'Password *', 'advit-theme' ); ?></label>
							<div class="advit-password-field"><input type="password" id="reg_password" name="password" minlength="8" autocomplete="new-password" aria-describedby="reg-password-help" required /><button type="button" class="advit-password-toggle" data-password-toggle="reg_password" aria-pressed="false"><?php esc_html_e( 'Show', 'advit-theme' ); ?></button></div>
							<small id="reg-password-help"><?php esc_html_e( 'At least 8 characters, including uppercase, lowercase, a number, and a symbol.', 'advit-theme' ); ?></small>
						</div>
						<button type="submit" class="advit-btn advit-btn-primary"><?php esc_html_e( 'Create Student Account', 'advit-theme' ); ?></button>
					</form>
				</div>
				<?php if ( '' !== $advit_google_client_id ) : ?>
					<div class="advit-form-card advit-google-registration">
						<h3><?php esc_html_e( 'Continue with Google', 'advit-theme' ); ?></h3>
						<p><?php esc_html_e( 'New students: add your phone and course first. Email verification is handled by Google; new accounts still require ADVIT approval.', 'advit-theme' ); ?></p>
						<label for="advit_google_phone"><?php esc_html_e( 'Phone / WhatsApp', 'advit-theme' ); ?><input id="advit_google_phone" type="tel" autocomplete="tel" required></label>
						<label for="advit_google_course"><?php esc_html_e( 'Exam / course', 'advit-theme' ); ?><select id="advit_google_course" required><option value="ielts_academic">IELTS Academic</option><option value="ielts_general">IELTS General Training</option><option value="pte_academic">PTE Academic</option><option value="pte_core">PTE Core</option><option value="toefl_ibt">TOEFL iBT</option><option value="duolingo_english_test">Duolingo English Test</option><option value="english_foundation">English Foundation</option><option value="other">Other / custom course</option></select></label>
						<label for="advit_google_target_score"><?php esc_html_e( 'Target band / score', 'advit-theme' ); ?><input id="advit_google_target_score" type="text" maxlength="40" placeholder="<?php esc_attr_e( 'For example: IELTS 7.0 or PTE 65', 'advit-theme' ); ?>" required></label>
						<label for="advit_google_target_country"><?php esc_html_e( 'Target country', 'advit-theme' ); ?><input id="advit_google_target_country" type="text" maxlength="100" autocomplete="country-name" required></label>
						<form id="advit-google-login-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
							<?php wp_nonce_field( 'advit_google_student_login', 'advit_google_login_nonce' ); ?>
							<input type="hidden" name="action" value="advit_google_student_login">
							<input type="hidden" name="redirect_to" value="<?php echo esc_url( $advit_requested_redirect ); ?>">
							<input type="hidden" name="credential" value="">
							<input type="hidden" name="phone" value="">
							<input type="hidden" name="course_interest" value="">
							<input type="hidden" name="exam_type" value="">
							<input type="hidden" name="target_score" value="">
							<input type="hidden" name="target_country" value="">
						</form>
						<div id="g_id_onload" data-client_id="<?php echo esc_attr( $advit_google_client_id ); ?>" data-callback="advitGoogleStudentCredential" data-ux_mode="popup"></div>
						<div class="g_id_signin" data-type="standard" data-size="large" data-theme="outline" data-text="continue_with" data-shape="rectangular" data-logo_alignment="left"></div>
					</div>
					<script>
					window.advitGoogleStudentCredential = function (response) {
						var form = document.getElementById('advit-google-login-form');
						if (!response || !response.credential || !form) return;
						form.querySelector('[name="credential"]').value = response.credential;
						form.querySelector('[name="phone"]').value = document.getElementById('advit_google_phone').value;
						form.querySelector('[name="exam_type"]').value = document.getElementById('advit_google_course').value;
						form.querySelector('[name="target_score"]').value = document.getElementById('advit_google_target_score').value;
						form.querySelector('[name="target_country"]').value = document.getElementById('advit_google_target_country').value;
						form.submit();
					};
					</script>
					<script src="https://accounts.google.com/gsi/client" async defer></script>
				<?php endif; ?>
			<?php endif; ?>
		</div>
		<div>
			<div class="advit-card">
				<h3><?php esc_html_e( 'Already Enrolled Without Portal Credentials?', 'advit-theme' ); ?></h3>
				<p style="color:var(--advit-muted);"><?php esc_html_e( 'If you joined an in-person batch at our Kathmandu center and need portal access linked to your Student ID, submit a quick verification request.', 'advit-theme' ); ?></p>
				<a class="advit-btn advit-btn-navy advit-btn-sm" href="<?php echo esc_url( home_url( '/portal-access-request/' ) ); ?>"><?php esc_html_e( 'Request Portal Access', 'advit-theme' ); ?></a>
			</div>
		</div>
	</div>
</section>
<?php
get_template_part( 'template-parts/content-blocks', null, array( 'page_key' => 'student_login' ) );
get_footer();
