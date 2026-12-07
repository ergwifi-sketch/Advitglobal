<?php
/**
 * Template Name: Duolingo English Test Preparation
 *
 * @package Advit_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
get_template_part( 'template-parts/page-banner', null, array( 'page_key' => 'duolingo' ) );
?>
<section class="advit-section">
	<div class="advit-container advit-grid-2">
		<div class="advit-course-detail-copy">
			<span class="advit-card-tag"><?php esc_html_e( 'DUOLINGO ENGLISH TEST PREPARATION', 'advit-theme' ); ?></span>
			<h2><?php esc_html_e( 'Practice with a plan. Test with confidence.', 'advit-theme' ); ?></h2>
			<p style="color:var(--advit-muted);"><?php esc_html_e( 'Build English skills across reading, writing, listening, and speaking with guided practice and a study plan shaped around your application timeline.', 'advit-theme' ); ?></p>
			<div class="advit-grid-2" style="margin-top:20px;">
				<div class="advit-card advit-course-feature-card"><strong><?php esc_html_e( 'Know the format', 'advit-theme' ); ?></strong><span><?php esc_html_e( 'Get familiar with adaptive test practice and the current task types.', 'advit-theme' ); ?></span></div>
				<div class="advit-card advit-course-feature-card"><strong><?php esc_html_e( 'Build all four skills', 'advit-theme' ); ?></strong><span><?php esc_html_e( 'Work on clear responses, comprehension, vocabulary, and timing.', 'advit-theme' ); ?></span></div>
				<div class="advit-card advit-course-feature-card"><strong><?php esc_html_e( 'Study destination guidance', 'advit-theme' ); ?></strong><span><?php esc_html_e( 'Check whether your chosen institution accepts the test before booking.', 'advit-theme' ); ?></span></div>
				<div class="advit-card advit-course-feature-card"><strong><?php esc_html_e( 'Demo content note', 'advit-theme' ); ?></strong><span><?php esc_html_e( 'Practice outlines are sample material, not official questions or score predictions.', 'advit-theme' ); ?></span></div>
			</div>
		</div>
		<div>
			<?php get_template_part( 'template-parts/form', null, array( 'type' => 'inquiry', 'title' => __( 'Ask about Duolingo Test Preparation', 'advit-theme' ), 'source' => 'duolingo-preparation' ) ); ?>
		</div>
	</div>
</section>
<?php
get_template_part( 'template-parts/content-blocks', null, array( 'page_key' => 'duolingo' ) );
get_footer();
