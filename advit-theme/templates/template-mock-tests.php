<?php
/**
 * Template Name: PTE, IELTS & Duolingo Mock Tests
 *
 * @package Advit_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
get_template_part( 'template-parts/page-banner', null, array( 'page_key' => 'mock_tests' ) );
?>
<section class="advit-section">
	<div class="advit-container advit-grid-2">
		<div>
			<h2><?php esc_html_e( 'IELTS practice band estimator', 'advit-theme' ); ?></h2>
			<p style="color:var(--advit-muted);"><?php esc_html_e( 'Use this practice tool to calculate an indicative overall band from your section estimates. It is not an official score or exam result.', 'advit-theme' ); ?></p>

			<form id="advit-band-estimator" class="advit-form-card" style="margin-top:16px;" onsubmit="return false;">
				<div class="advit-estimator-inputs">
					<?php
					foreach ( array( 'band_l' => 'Listening', 'band_r' => 'Reading', 'band_w' => 'Writing', 'band_s' => 'Speaking' ) as $advit_k => $advit_l ) :
						?>
						<div class="advit-field">
							<label for="mock_<?php echo esc_attr( $advit_k ); ?>"><?php echo esc_html( $advit_l ); ?></label>
							<select id="mock_<?php echo esc_attr( $advit_k ); ?>" name="<?php echo esc_attr( $advit_k ); ?>">
								<?php for ( $advit_v = 4.0; $advit_v <= 9.0; $advit_v += 0.5 ) : ?>
									<option value="<?php echo esc_attr( number_format( $advit_v, 1 ) ); ?>" <?php selected( 6.5 === $advit_v ); ?>><?php echo esc_html( number_format( $advit_v, 1 ) ); ?></option>
								<?php endfor; ?>
							</select>
						</div>
					<?php endforeach; ?>
				</div>
				<div class="advit-estimator-result" style="margin-top:16px;">
					<span><?php esc_html_e( 'Estimated Practice Band', 'advit-theme' ); ?></span>
					<div id="advit-est-overall" class="advit-band-value">6.5</div>
					<p id="advit-est-cefr" style="margin:0;font-size:0.85rem;color:#dbe6fa;"></p>
				</div>
			</form>
			<p><?php esc_html_e( 'IELTS official scoring details:', 'advit-theme' ); ?> <a href="https://ielts.org/take-a-test/your-results/ielts-scoring-in-detail" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'IELTS band-score calculation and rounding', 'advit-theme' ); ?></a></p>
		</div>
		<div>
			<h2><?php esc_html_e( 'Book a PTE, IELTS or Duolingo mock test', 'advit-theme' ); ?></h2>
			<p><?php esc_html_e( 'Select a published test date to see its test type, fee and remaining seats. Your request is not confirmed until staff checks availability and contacts you about payment.', 'advit-theme' ); ?></p>
			<?php echo do_shortcode( '[advit_event_calendar type="mock_test"]' ); ?>
		</div>
	</div>
</section>
<?php if ( shortcode_exists( 'advit_study_abroad_tools' ) ) : ?>
	<?php echo do_shortcode( '[advit_study_abroad_tools]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The plugin shortcode returns escaped markup. ?>
<?php endif; ?>
<?php
get_template_part( 'template-parts/content-blocks', null, array( 'page_key' => 'mock_tests' ) );
get_footer();
