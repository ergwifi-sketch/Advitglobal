<?php
/**
 * Template Name: IELTS to PTE Calculator
 *
 * @package Advit_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
get_template_part( 'template-parts/page-banner', null, array( 'page_key' => 'ielts_pte_calculator' ) );
?>
<section class="advit-section">
	<div class="advit-container advit-grid-2">
		<div class="advit-card">
			<label class="advit-field" for="advit-ielts-pte-score">
				<strong><?php esc_html_e( 'Select your IELTS overall band', 'advit-theme' ); ?></strong>
				<select id="advit-ielts-pte-score">
					<?php for ( $band = 4.0; $band <= 9.0; $band += 0.5 ) : ?>
						<option value="<?php echo esc_attr( number_format( $band, 1 ) ); ?>" <?php selected( 6.5 === $band ); ?>><?php echo esc_html( number_format( $band, 1 ) ); ?></option>
					<?php endfor; ?>
				</select>
			</label>
			<div class="advit-estimator-result" style="margin-top:18px;">
				<span><?php esc_html_e( 'Published PTE Academic concordance threshold', 'advit-theme' ); ?></span>
				<div id="advit-ielts-pte-result" class="advit-band-value" aria-live="polite">55</div>
			</div>
		</div>
		<div>
			<h2><?php esc_html_e( 'An estimate, not an official conversion', 'advit-theme' ); ?></h2>
			<p><?php esc_html_e( 'These are published comparison thresholds, not a guarantee of matching results or institution requirements. Requirements vary by test version, purpose, and organization. Always check with the receiving institution.', 'advit-theme' ); ?></p>
			<p><?php esc_html_e( 'Source:', 'advit-theme' ); ?> <a href="https://www.pearsonpte.com/pte-academic/scoring/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Pearson PTE Academic scoring and concordance', 'advit-theme' ); ?></a> <?php esc_html_e( '(updated July 2025)', 'advit-theme' ); ?></p>
			<a class="advit-btn advit-btn-primary" href="<?php echo esc_url( home_url( '/contact-us/' ) ); ?>"><?php esc_html_e( 'Ask a counselor', 'advit-theme' ); ?></a>
		</div>
	</div>
</section>
<?php
get_template_part( 'template-parts/content-blocks', null, array( 'page_key' => 'ielts_pte_calculator' ) );
get_footer();
