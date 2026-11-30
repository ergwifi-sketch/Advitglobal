<?php
/**
 * Template Name: Free Mock Tests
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
			<h2><?php esc_html_e( 'Unofficial IELTS Practice Band Estimator', 'advit-theme' ); ?></h2>
			<p style="color:var(--advit-muted);"><?php esc_html_e( 'Use this calculator to preview your practice band average. Official IELTS and PTE scores are awarded solely by authorized examination bodies.', 'advit-theme' ); ?></p>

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
		</div>
		<div>
			<?php get_template_part( 'template-parts/form', null, array( 'type' => 'mock_test', 'title' => __( 'Schedule a Free Diagnostic Mock Test', 'advit-theme' ), 'source' => 'free-mock-tests' ) ); ?>
		</div>
	</div>
</section>
<?php
get_template_part( 'template-parts/content-blocks', null, array( 'page_key' => 'mock_tests' ) );
get_footer();
