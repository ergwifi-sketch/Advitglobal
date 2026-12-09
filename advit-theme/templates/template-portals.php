<?php
/**
 * Template Name: ADVIT Portals
 *
 * @package Advit_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
get_template_part( 'template-parts/page-banner', null, array( 'page_key' => 'portals' ) );

$advit_portal_notice = isset( $_GET['advit_portal_notice'] ) && is_string( $_GET['advit_portal_notice'] )
	? sanitize_key( wp_unslash( $_GET['advit_portal_notice'] ) )
	: '';
$advit_portal_notice_data = null;
if (
	'wrong_portal' === $advit_portal_notice
	&& isset( $_GET['advit_portal_token'] )
	&& is_string( $_GET['advit_portal_token'] )
	&& class_exists( 'Advit_Portals' )
) {
	$advit_portal_notice_data = Advit_Portals::get_wrong_portal_notice( sanitize_text_field( wp_unslash( $_GET['advit_portal_token'] ) ) );
}

$advit_portals = array(
	array(
		'id'          => 'student',
		'title'       => __( 'Student Portal', 'advit-theme' ),
		'description' => __( 'Sign in or create an account to access learning materials, attendance, and payment records.', 'advit-theme' ),
		'page'        => 'student-login',
	),
	array(
		'id'          => 'staff',
		'title'       => __( 'Teacher & Staff Portal', 'advit-theme' ),
		'description' => __( 'Sign in with an admin-created account. Assigned staff can switch between their staff and teaching workspaces.', 'advit-theme' ),
		'page'        => 'staff-login',
	),
	array(
		'id'          => 'reception',
		'title'       => __( 'Reception Portal', 'advit-theme' ),
		'description' => __( 'Manage admissions, inquiries, and front-desk visits.', 'advit-theme' ),
		'page'        => 'reception-login',
	),
	array(
		'id'          => 'accounts',
		'title'       => __( 'Accounts Portal', 'advit-theme' ),
		'description' => __( 'Review payment records, expenses, and financial reports.', 'advit-theme' ),
		'page'        => 'account-login',
	),
	array(
		'id'          => 'admin',
		'title'       => __( 'Admin Portal', 'advit-theme' ),
		'description' => __( 'Manage ADVIT services, users, settings, and reports.', 'advit-theme' ),
		'page'        => 'admin-login',
	),
);
?>
<section class="advit-section advit-portal-choice-section">
	<div class="advit-container">
		<?php if ( 'wrong_portal' === $advit_portal_notice ) : ?>
			<div class="advit-portal-login-notice" role="status">
				<?php if ( $advit_portal_notice_data ) : ?>
					<strong><?php esc_html_e( 'Your account role and sign-in portal', 'advit-theme' ); ?></strong>
					<span><?php printf( esc_html__( 'The email you entered is registered under the %1$s role. Sign in through the %2$s using the same email and password.', 'advit-theme' ), esc_html( $advit_portal_notice_data['role_label'] ), esc_html( $advit_portal_notice_data['portal_label'] ) ); ?></span>
					<a class="advit-portal-login-notice-link" href="<?php echo esc_url( $advit_portal_notice_data['portal_url'] ); ?>"><?php printf( esc_html__( 'Open %s', 'advit-theme' ), esc_html( $advit_portal_notice_data['portal_label'] ) ); ?></a>
				<?php else : ?>
					<strong><?php esc_html_e( 'Choose your ADVIT portal to sign in', 'advit-theme' ); ?></strong>
					<span><?php esc_html_e( 'This account can only sign in through its assigned portal. Select the matching portal below.', 'advit-theme' ); ?></span>
				<?php endif; ?>
			</div>
		<?php endif; ?>
		<div class="advit-portal-choice-grid advit-portal-directory">
			<?php foreach ( $advit_portals as $advit_portal ) : ?>
				<?php
				$advit_portal_page = get_page_by_path( $advit_portal['page'] );
				$advit_portal_url  = $advit_portal_page ? get_permalink( $advit_portal_page ) : home_url( '/' . $advit_portal['page'] . '/' );
				$advit_portal_class = 'advit-portal-choice advit-portal-choice--' . $advit_portal['id'];
				$advit_portal_recommended = $advit_portal_notice_data && $advit_portal['id'] === $advit_portal_notice_data['card_id'];
				if ( $advit_portal_recommended ) {
					$advit_portal_class .= ' is-recommended';
				}
				?>
				<a class="<?php echo esc_attr( $advit_portal_class ); ?>" href="<?php echo esc_url( $advit_portal_url ); ?>">
					<span class="advit-portal-choice-icon" aria-hidden="true">
						<?php if ( 'student' === $advit_portal['id'] ) : ?>
							<svg viewBox="0 0 48 48" fill="none" aria-hidden="true" focusable="false"><path d="m4 18 20-10 20 10-20 10L4 18Z" stroke="currentColor" stroke-width="2.8" stroke-linejoin="round"/><path d="M12 22v10c7 6 17 6 24 0V22M44 19v13" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round"/><circle cx="44" cy="35" r="2.5" fill="currentColor"/></svg>
						<?php elseif ( 'staff' === $advit_portal['id'] ) : ?>
							<svg viewBox="0 0 48 48" fill="none" aria-hidden="true" focusable="false"><rect x="5" y="7" width="38" height="27" rx="3" stroke="currentColor" stroke-width="2.8"/><path d="M14 41h20M24 34v7M12 14h15M12 20h10M31 18l4 4-4 4M31 29a5 5 0 1 0 0-10" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
						<?php elseif ( 'reception' === $advit_portal['id'] ) : ?>
							<svg viewBox="0 0 48 48" fill="none" aria-hidden="true" focusable="false"><path d="M5 22h38v20H5V22ZM3 17h42l-4-9H7l-4 9Z" stroke="currentColor" stroke-width="2.8" stroke-linejoin="round"/><circle cx="17" cy="17" r="3" fill="currentColor"/><circle cx="31" cy="17" r="3" fill="currentColor"/><path d="M14 33c.5-4 2-6 3-6s2.5 2 3 6M28 33c.5-4 2-6 3-6s2.5 2 3 6" stroke="currentColor" stroke-width="2.8" stroke-linecap="round"/></svg>
						<?php elseif ( 'accounts' === $advit_portal['id'] ) : ?>
							<svg viewBox="0 0 48 48" fill="none" aria-hidden="true" focusable="false"><path d="M6 40V26h8v14M20 40V17h8v23M34 40V8h8v32M4 42h40M8 20l10-9 8 5 13-10" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round"/><circle cx="37" cy="34" r="8" fill="currentColor"/><path d="M37 29v10M39.5 31.5h-4a2 2 0 0 0 0 4h3a2 2 0 0 1 0 4h-4" stroke="#071423" stroke-width="1.8" stroke-linecap="round"/></svg>
						<?php else : ?>
							<svg viewBox="0 0 48 48" fill="none" aria-hidden="true" focusable="false"><circle cx="17" cy="17" r="7" stroke="currentColor" stroke-width="2.8"/><circle cx="34" cy="14" r="5" stroke="currentColor" stroke-width="2.8"/><path d="M4 38c1-8 5-12 13-12s12 4 13 12M29 26c7-2 12 2 14 9M24 42h21M37 34l4 4-4 4" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
						<?php endif; ?>
					</span>
					<strong><?php echo esc_html( $advit_portal['title'] ); ?></strong>
					<span class="advit-portal-choice-description"><?php echo esc_html( $advit_portal['description'] ); ?></span>
					<?php if ( $advit_portal_recommended ) : ?>
						<span class="advit-portal-choice-recommended"><?php esc_html_e( 'Correct portal for your account', 'advit-theme' ); ?></span>
					<?php endif; ?>
				</a>
			<?php endforeach; ?>
		</div>
	</div>
</section>
<?php
get_template_part( 'template-parts/content-blocks', null, array( 'page_key' => 'portals' ) );
get_footer();
