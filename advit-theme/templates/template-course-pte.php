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
$advit_pte_page = advit_theme_get_page_data( 'pte' );
$advit_hero = advit_theme_get_hero_data();
$advit_hero_image_id = (int) ( $advit_hero['hero_image_id'] ?? 0 );
$advit_globe_mobile_position = in_array( (string) ( $advit_hero['globe_mobile_position'] ?? '' ), array( 'top-left', 'top-right', 'bottom-left', 'bottom-right' ), true ) ? (string) $advit_hero['globe_mobile_position'] : 'top-right';
?>
<section class="advit-hero advit-hero--realistic advit-pte-page-hero">
	<div class="advit-container advit-pte-page-hero__grid">
		<div class="advit-pte-page-hero__copy">
			<span class="advit-badge"><?php esc_html_e( 'PTE ACADEMIC & PTE CORE', 'advit-theme' ); ?></span>
			<h1><?php echo esc_html( (string) ( $advit_pte_page['title'] ?? get_the_title() ) ); ?></h1>
			<p class="advit-hero-lead"><?php echo esc_html( (string) ( $advit_pte_page['intro'] ?? '' ) ); ?></p>
			<div class="advit-hero-actions">
				<a class="advit-btn advit-btn-primary" href="#pte-packages"><?php esc_html_e( 'Explore PTE Packages', 'advit-theme' ); ?></a>
				<a class="advit-btn advit-btn-secondary" href="<?php echo esc_url( advit_theme_resolve_url( '/ielts-preparation/' ) ); ?>"><?php esc_html_e( 'Explore IELTS Program', 'advit-theme' ); ?></a>
			</div>
		</div>
		<div class="advit-hero-stage advit-pte-page-hero__visual" data-advit-motion-scene>
			<?php get_template_part( 'template-parts/hero-realistic-world', null, array( 'hero_image_id' => $advit_hero_image_id, 'globe_mobile_position' => $advit_globe_mobile_position ) ); ?>
			<?php get_template_part( 'template-parts/class-start-countdown', null, array( 'page_key' => 'pte' ) ); ?>
		</div>
	</div>
</section>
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
