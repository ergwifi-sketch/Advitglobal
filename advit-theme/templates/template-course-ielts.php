<?php
/**
 * Template Name: IELTS Preparation
 *
 * @package Advit_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
get_template_part( 'template-parts/page-banner', null, array( 'page_key' => 'ielts' ) );
get_template_part( 'template-parts/class-start-countdown', null, array( 'page_key' => 'ielts' ) );
?>
<section class="advit-section">
	<div class="advit-container advit-grid-2">
		<div class="advit-course-detail-copy">
			<h2><?php esc_html_e( 'IELTS Academic & IELTS General Modules', 'advit-theme' ); ?></h2>
			<p style="color:var(--advit-muted);"><?php esc_html_e( 'Structured coaching across all four IELTS skills with weekly full-length mock tests and individual trainer evaluation.', 'advit-theme' ); ?></p>
			<div class="advit-grid-2" style="margin-top:20px;">
				<div class="advit-card advit-course-feature-card"><strong><?php esc_html_e( 'Listening', 'advit-theme' ); ?></strong><span><?php esc_html_e( 'Distractor traps, map labeling, and accent familiarity.', 'advit-theme' ); ?></span></div>
				<div class="advit-card advit-course-feature-card"><strong><?php esc_html_e( 'Reading', 'advit-theme' ); ?></strong><span><?php esc_html_e( 'True/False/Not Given, heading matching, and pacing.', 'advit-theme' ); ?></span></div>
				<div class="advit-card advit-course-feature-card"><strong><?php esc_html_e( 'Writing Tasks 1 & 2', 'advit-theme' ); ?></strong><span><?php esc_html_e( 'Band-descriptor scoring on Task Response, Coherence, and Grammar.', 'advit-theme' ); ?></span></div>
				<div class="advit-card advit-course-feature-card"><strong><?php esc_html_e( 'Speaking 1-on-1', 'advit-theme' ); ?></strong><span><?php esc_html_e( 'Daily cue-card drills and mock examiner interviews.', 'advit-theme' ); ?></span></div>
			</div>
		</div>
		<div>
			<?php get_template_part( 'template-parts/form', null, array( 'type' => 'inquiry', 'title' => __( 'Enroll or Book IELTS Demo', 'advit-theme' ), 'source' => 'ielts-preparation' ) ); ?>
		</div>
	</div>
</section>
<?php
get_template_part( 'template-parts/content-blocks', null, array( 'page_key' => 'ielts' ) );
get_footer();
