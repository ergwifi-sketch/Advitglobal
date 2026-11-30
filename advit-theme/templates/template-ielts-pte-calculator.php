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
				<span><?php esc_html_e( 'Indicative PTE Academic score range', 'advit-theme' ); ?></span>
				<div id="advit-ielts-pte-result" class="advit-band-value" aria-live="polite">56–65</div>
			</div>
		</div>
		<div>
			<h2><?php esc_html_e( 'An estimate, not an official conversion', 'advit-theme' ); ?></h2>
			<p><?php esc_html_e( 'Score equivalencies vary by test version, institution, and purpose. This approximate planning aid does not replace official test-provider or institution requirements. Always confirm the required test and score directly with the receiving organization.', 'advit-theme' ); ?></p>
			<a class="advit-btn advit-btn-primary" href="<?php echo esc_url( home_url( '/contact-us/' ) ); ?>"><?php esc_html_e( 'Ask a counselor', 'advit-theme' ); ?></a>
		</div>
	</div>
</section>
<?php
get_template_part( 'template-parts/content-blocks', null, array( 'page_key' => 'ielts_pte_calculator' ) );
get_footer();
