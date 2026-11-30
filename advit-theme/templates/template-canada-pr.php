<?php
/**
 * Template Name: Canada PR Guidance
 *
 * @package Advit_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
get_template_part( 'template-parts/page-banner', null, array( 'page_key' => 'canada_pr' ) );
?>
<section class="advit-section">
	<div class="advit-container advit-grid-2">
		<article class="advit-card">
			<div>
				<span class="advit-card-tag"><?php esc_html_e( 'Explore pathways', 'advit-theme' ); ?></span>
				<h2><?php esc_html_e( 'Learn how Canadian PR pathways differ', 'advit-theme' ); ?></h2>
				<p><?php esc_html_e( 'Eligibility depends on the program, current selection rules, work history, education, language results, and other factors. Review the latest Immigration, Refugees and Citizenship Canada (IRCC) program requirements before making decisions.', 'advit-theme' ); ?></p>
			</div>
		</article>
		<article class="advit-card">
			<div>
				<span class="advit-card-tag"><?php esc_html_e( 'Prepare with clarity', 'advit-theme' ); ?></span>
				<h2><?php esc_html_e( 'Organize your language and application plan', 'advit-theme' ); ?></h2>
				<p><?php esc_html_e( 'ADVIT can help you plan English-test preparation and understand general document-readiness steps. We do not guarantee eligibility, invitations, or immigration outcomes; consult an authorized immigration professional for regulated advice.', 'advit-theme' ); ?></p>
			</div>
		</article>
	</div>
	<div class="advit-container" style="margin-top:24px;">
		<div class="advit-cta-band">
			<div>
				<h2><?php esc_html_e( 'Discuss your Canada planning', 'advit-theme' ); ?></h2>
				<p><?php esc_html_e( 'Tell us about your English-test goals and we will help you identify useful next steps.', 'advit-theme' ); ?></p>
			</div>
			<a class="advit-btn advit-btn-primary" href="<?php echo esc_url( home_url( '/contact-us/' ) ); ?>"><?php esc_html_e( 'Contact ADVIT', 'advit-theme' ); ?></a>
		</div>
	</div>
</section>
<?php
get_template_part( 'template-parts/content-blocks', null, array( 'page_key' => 'canada_pr' ) );
get_footer();
