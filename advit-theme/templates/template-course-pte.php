<?php
/**
 * Template Name: PTE Preparation
 *
 * @package Advit_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
get_template_part( 'template-parts/page-banner', null, array( 'page_key' => 'pte' ) );
?>
<section class="advit-section">
	<div class="advit-container advit-grid-2">
		<div>
			<h2><?php esc_html_e( 'PTE Academic & PTE Core Coaching', 'advit-theme' ); ?></h2>
			<p style="color:var(--advit-muted);"><?php esc_html_e( 'Computer-lab drills covering Read Aloud, Repeat Sentence, Describe Image, Summarize Written Text, Essay, and Listening Fill in the Blanks.', 'advit-theme' ); ?></p>
			<div class="advit-grid-2" style="margin-top:20px;">
				<div class="advit-card"><strong><?php esc_html_e( 'Speaking & Writing', 'advit-theme' ); ?></strong><span><?php esc_html_e( 'Fluency pacing, oral pronunciation clarity, and structured essays.', 'advit-theme' ); ?></span></div>
				<div class="advit-card"><strong><?php esc_html_e( 'Reading & Listening', 'advit-theme' ); ?></strong><span><?php esc_html_e( 'Collocation strategies, WFD accuracy, and timed lab practice.', 'advit-theme' ); ?></span></div>
			</div>
		</div>
		<div>
			<?php get_template_part( 'template-parts/form', null, array( 'type' => 'inquiry', 'title' => __( 'Join PTE Batch', 'advit-theme' ), 'source' => 'pte-preparation' ) ); ?>
		</div>
	</div>
</section>
<?php
get_template_part( 'template-parts/content-blocks', null, array( 'page_key' => 'pte' ) );
get_footer();
