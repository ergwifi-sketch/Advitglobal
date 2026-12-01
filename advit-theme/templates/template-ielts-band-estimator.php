<?php
/**
 * Template Name: IELTS Band Estimator
 *
 * @package Advit_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
get_template_part( 'template-parts/page-banner', null, array( 'page_key' => 'ielts_band_estimator' ) );
?>
<section class="advit-section">
	<div class="advit-container advit-grid-2">
		<div>
			<h2><?php esc_html_e( 'Estimate a practice overall band', 'advit-theme' ); ?></h2>
			<p><?php esc_html_e( 'Enter your four module practice scores for an indicative average using IELTS half-band rounding. This is not an official score or a prediction of an exam result.', 'advit-theme' ); ?></p>
			<form id="advit-band-estimator" class="advit-form-card" onsubmit="return false;">
				<div class="advit-estimator-inputs">
					<?php foreach ( array( 'band_l' => __( 'Listening', 'advit-theme' ), 'band_r' => __( 'Reading', 'advit-theme' ), 'band_w' => __( 'Writing', 'advit-theme' ), 'band_s' => __( 'Speaking', 'advit-theme' ) ) as $field => $label ) : ?>
						<div class="advit-field">
							<label for="estimator_<?php echo esc_attr( $field ); ?>"><?php echo esc_html( $label ); ?></label>
							<select id="estimator_<?php echo esc_attr( $field ); ?>" name="<?php echo esc_attr( $field ); ?>">
								<?php for ( $band = 4.0; $band <= 9.0; $band += 0.5 ) : ?>
									<option value="<?php echo esc_attr( number_format( $band, 1 ) ); ?>" <?php selected( 6.5 === $band ); ?>><?php echo esc_html( number_format( $band, 1 ) ); ?></option>
								<?php endfor; ?>
							</select>
						</div>
					<?php endforeach; ?>
				</div>
				<div class="advit-estimator-result" style="margin-top:16px;">
					<span><?php esc_html_e( 'Estimated practice band', 'advit-theme' ); ?></span>
					<div id="advit-est-overall" class="advit-band-value">6.5</div>
					<p id="advit-est-cefr" style="margin:0;font-size:0.85rem;color:#dbe6fa;"></p>
				</div>
			</form>
		</div>
		<div class="advit-card">
			<h2><?php esc_html_e( 'Use this as a study guide', 'advit-theme' ); ?></h2>
			<p><?php esc_html_e( 'Actual IELTS scores are awarded by the test provider. For an accurate assessment, book a supervised mock test with a qualified trainer.', 'advit-theme' ); ?></p>
			<p><a href="https://ielts.org/take-a-test/your-results/ielts-scoring-in-detail" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Read the official IELTS band-scoring details', 'advit-theme' ); ?></a></p>
			<a class="advit-btn advit-btn-primary" href="<?php echo esc_url( advit_theme_resolve_url( '/free-mock-tests/' ) ); ?>"><?php esc_html_e( 'Explore mock tests', 'advit-theme' ); ?></a>
		</div>
	</div>
</section>
<?php
get_template_part( 'template-parts/content-blocks', null, array( 'page_key' => 'ielts_band_estimator' ) );
get_footer();
