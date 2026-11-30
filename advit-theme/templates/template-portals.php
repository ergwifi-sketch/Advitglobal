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

$advit_portals = array(
	array(
		'title'       => __( 'Student Portal', 'advit-theme' ),
		'description' => __( 'Sign in or create an account to access learning materials, attendance, and payment records.', 'advit-theme' ),
		'page'        => 'student-login',
	),
	array(
		'title'       => __( 'Staff Portal', 'advit-theme' ),
		'description' => __( 'Access teaching tools, student progress, and classroom workflows.', 'advit-theme' ),
		'page'        => 'staff-login',
	),
	array(
		'title'       => __( 'Reception Portal', 'advit-theme' ),
		'description' => __( 'Manage admissions, inquiries, and front-desk visits.', 'advit-theme' ),
		'page'        => 'reception-login',
	),
	array(
		'title'       => __( 'Accounts Portal', 'advit-theme' ),
		'description' => __( 'Review payment records, expenses, and financial reports.', 'advit-theme' ),
		'page'        => 'account-login',
	),
	array(
		'title'       => __( 'Admin Portal', 'advit-theme' ),
		'description' => __( 'Manage ADVIT services, users, settings, and reports.', 'advit-theme' ),
		'page'        => 'admin-login',
	),
);
?>
<section class="advit-section">
	<div class="advit-container">
		<div class="advit-portal-choice-grid advit-portal-directory">
			<?php foreach ( $advit_portals as $advit_portal ) : ?>
				<?php
				$advit_portal_page = get_page_by_path( $advit_portal['page'] );
				$advit_portal_url  = $advit_portal_page ? get_permalink( $advit_portal_page ) : home_url( '/' . $advit_portal['page'] . '/' );
				?>
				<a class="advit-portal-choice" href="<?php echo esc_url( $advit_portal_url ); ?>">
					<span class="advit-portal-choice-icon" aria-hidden="true">
						<svg viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg"><circle cx="24" cy="16" r="8" stroke="currentColor" stroke-width="3"/><path d="M7 42c1-9 7-14 17-14s16 5 17 14" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
					</span>
					<strong><?php echo esc_html( $advit_portal['title'] ); ?></strong>
					<span><?php echo esc_html( $advit_portal['description'] ); ?></span>
				</a>
			<?php endforeach; ?>
		</div>
	</div>
</section>
<?php
get_template_part( 'template-parts/content-blocks', null, array( 'page_key' => 'portals' ) );
get_footer();
