<?php
/**
 * Template Name: About Us
 *
 * @package Advit_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
get_template_part( 'template-parts/page-banner', null, array( 'page_key' => 'about' ) );
?>
<section class="advit-section">
	<div class="advit-container advit-grid-3">
		<article class="advit-card">
			<div>
				<span class="advit-card-tag"><?php esc_html_e( 'Methodology', 'advit-theme' ); ?></span>
				<h3 style="margin-top:12px;"><?php esc_html_e( 'Diagnostic-First Coaching', 'advit-theme' ); ?></h3>
				<p style="color:var(--advit-muted);"><?php esc_html_e( 'Every learner starts with a diagnostic evaluation so trainers tailor Writing and Speaking feedback to real score gaps.', 'advit-theme' ); ?></p>
			</div>
		</article>
		<article class="advit-card">
			<div>
				<span class="advit-card-tag"><?php esc_html_e( 'Transparency', 'advit-theme' ); ?></span>
				<h3 style="margin-top:12px;"><?php esc_html_e( 'Verified EMS & Fee Records', 'advit-theme' ); ?></h3>
				<p style="color:var(--advit-muted);"><?php esc_html_e( 'Attendance, class schedules, mock scores, and NPR fee receipts are tracked transparently inside the ADVIT Student Portal.', 'advit-theme' ); ?></p>
			</div>
		</article>
		<article class="advit-card">
			<div>
				<span class="advit-card-tag"><?php esc_html_e( 'Nepal & Global', 'advit-theme' ); ?></span>
				<h3 style="margin-top:12px;"><?php esc_html_e( 'Classroom & Live Online', 'advit-theme' ); ?></h3>
				<p style="color:var(--advit-muted);"><?php esc_html_e( 'Flexible morning, day, and evening cohorts in Kathmandu alongside interactive online sessions.', 'advit-theme' ); ?></p>
			</div>
		</article>
	</div>
</section>
<?php
get_template_part( 'template-parts/content-blocks', null, array( 'page_key' => 'about' ) );
get_template_part( 'template-parts/about-achievement-gallery' );
get_footer();
