<?php
/**
 * Template Name: Other Courses
 *
 * @package Advit_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
get_template_part( 'template-parts/page-banner', null, array( 'page_key' => 'other_courses' ) );
?>
<section class="advit-section">
	<div class="advit-container advit-grid-2">
		<div>
			<h2><?php esc_html_e( 'Specialized & Foundation Courses', 'advit-theme' ); ?></h2>
			<div class="advit-grid-2" style="margin-top:16px;">
				<div class="advit-card"><strong><?php esc_html_e( 'Grammar Foundation', 'advit-theme' ); ?></strong><span><?php esc_html_e( 'Sentence accuracy and error correction before exam prep.', 'advit-theme' ); ?></span></div>
				<div class="advit-card"><strong><?php esc_html_e( 'Interview Readiness', 'advit-theme' ); ?></strong><span><?php esc_html_e( 'University credibility & visa interview communication drills.', 'advit-theme' ); ?></span></div>
			</div>
		</div>
		<div>
			<?php get_template_part( 'template-parts/form', null, array( 'type' => 'inquiry', 'title' => __( 'Request Course Details', 'advit-theme' ), 'source' => 'other-courses' ) ); ?>
		</div>
	</div>
</section>
<?php
get_template_part( 'template-parts/content-blocks', null, array( 'page_key' => 'other_courses' ) );
get_footer();
