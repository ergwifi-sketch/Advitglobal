<?php
/**
 * Template Name: Australia PR Guidance
 *
 * @package Advit_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
get_template_part( 'template-parts/page-banner', null, array( 'page_key' => 'australia_pr' ) );
?>
<section class="advit-section">
	<div class="advit-container advit-grid-2">
		<article class="advit-card">
			<div>
				<span class="advit-card-tag"><?php esc_html_e( 'Skills assessment', 'advit-theme' ); ?></span>
				<h2><?php esc_html_e( 'Understand the right assessing authority', 'advit-theme' ); ?></h2>
				<p><?php esc_html_e( 'The correct skills-assessment authority depends on your occupation and pathway. VETASSESS assesses a range of occupations; Engineers Australia assesses eligible engineering occupations. Check the current official requirements before applying.', 'advit-theme' ); ?></p>
			</div>
		</article>
		<article class="advit-card">
			<div>
				<span class="advit-card-tag"><?php esc_html_e( 'Application preparation', 'advit-theme' ); ?></span>
				<h2><?php esc_html_e( 'Plan your documents and next steps', 'advit-theme' ); ?></h2>
				<p><?php esc_html_e( 'Our team can help you understand document preparation, English-test planning, and the general application sequence. Assessment outcomes, migration advice, and visa decisions remain with the relevant authorities and licensed professionals.', 'advit-theme' ); ?></p>
			</div>
		</article>
	</div>
	<div class="advit-container" style="margin-top:24px;">
		<div class="advit-cta-band">
			<div>
				<h2><?php esc_html_e( 'Discuss your Australia PR preparation', 'advit-theme' ); ?></h2>
				<p><?php esc_html_e( 'Share your occupation and goals so our team can direct you to current official resources.', 'advit-theme' ); ?></p>
			</div>
			<a class="advit-btn advit-btn-primary" href="<?php echo esc_url( home_url( '/contact-us/' ) ); ?>"><?php esc_html_e( 'Contact ADVIT', 'advit-theme' ); ?></a>
		</div>
	</div>
</section>
<?php
get_template_part( 'template-parts/content-blocks', null, array( 'page_key' => 'australia_pr' ) );
get_footer();
