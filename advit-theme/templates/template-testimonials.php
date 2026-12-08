<?php
/**
 * Template Name: ADVIT Wall of Fame
 *
 * @package Advit_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
get_template_part( 'template-parts/page-banner', null, array( 'page_key' => 'testimonials' ) );

$advit_wall_sections = function_exists( 'advit_get_home_sections' ) ? advit_get_home_sections() : array();
$advit_wall_settings = (array) ( $advit_wall_sections['wall_of_fame'] ?? array() );
$advit_wall_page_count = max( 1, min( 48, (int) ( $advit_wall_settings['page_count'] ?? 12 ) ) );
$advit_wall_page_columns = max( 1, min( 4, (int) ( $advit_wall_settings['columns'] ?? 3 ) ) );
$advit_wall_page = max( 1, absint( get_query_var( 'paged' ) ) );
$advit_testimonials = new WP_Query(
	array(
		'post_type'      => 'advit_testimonial',
		'posts_per_page' => $advit_wall_page_count,
		'paged'          => $advit_wall_page,
		'post_status'    => 'publish',
		'meta_query'     => array(
			'relation' => 'OR',
			array(
				'relation' => 'AND',
				array( 'key' => '_advit_testimonial_public_consent', 'value' => '1' ),
				array( 'key' => '_advit_testimonial_score_verified', 'value' => '1' ),
				array( 'key' => '_advit_testimonial_course', 'value' => 'PTE', 'compare' => 'LIKE' ),
			),
			array(
				'relation' => 'AND',
				array( 'key' => '_advit_testimonial_demo', 'value' => '1' ),
				array( 'key' => '_advit_testimonial_wall_of_fame_demo', 'value' => '1' ),
			),
		),
		'orderby'        => array( 'menu_order' => 'ASC', 'date' => 'DESC' ),
	)
);
?>
<section class="advit-section">
	<div class="advit-container">
		<?php if ( $advit_testimonials->have_posts() ) : ?>
			<div class="advit-wall-page-grid" style="--advit-wall-page-columns:<?php echo esc_attr( (string) $advit_wall_page_columns ); ?>">
				<?php
				while ( $advit_testimonials->have_posts() ) :
					$advit_testimonials->the_post();
					$advit_score   = (string) get_post_meta( get_the_ID(), '_advit_testimonial_score', true );
					$advit_course  = (string) get_post_meta( get_the_ID(), '_advit_testimonial_course', true );
					$advit_country = (string) get_post_meta( get_the_ID(), '_advit_testimonial_country', true );
					$advit_is_demo = '1' === (string) get_post_meta( get_the_ID(), '_advit_testimonial_demo', true );
					$advit_scorecard_id = (int) get_post_meta( get_the_ID(), '_advit_testimonial_scorecard_image_id', true );
					$advit_has_scorecard = $advit_scorecard_id > 0 && wp_attachment_is_image( $advit_scorecard_id );
					?>
					<article class="advit-wall-card">
						<div class="advit-wall-profile">
						<?php if ( has_post_thumbnail() ) : ?>
							<div class="advit-wall-photo"><?php the_post_thumbnail( 'thumbnail', array( 'loading' => 'lazy', 'decoding' => 'async' ) ); ?></div>
						<?php endif; ?>
							<div class="advit-wall-heading">
								<?php if ( $advit_is_demo ) : ?><span class="advit-card-tag advit-demo-label"><?php esc_html_e( 'DEMO SAMPLE', 'advit-theme' ); ?></span><?php endif; ?>
								<h3><?php the_title(); ?></h3>
							</div>
						</div>
						<div class="advit-wall-achievement<?php echo $advit_has_scorecard ? ' has-scorecard' : ''; ?>">
							<div class="advit-wall-result">
								<span><?php echo $advit_is_demo ? esc_html__( 'SAMPLE RESULT CARD', 'advit-theme' ) : esc_html__( 'VERIFIED PTE RESULT', 'advit-theme' ); ?></span>
								<strong><?php echo '' === $advit_score ? esc_html__( '—', 'advit-theme' ) : esc_html( $advit_score ); ?></strong>
								<small><?php echo $advit_is_demo ? esc_html__( 'Demo only · not a real score', 'advit-theme' ) : esc_html__( 'Shared with student permission', 'advit-theme' ); ?></small>
							</div>
							<?php if ( $advit_has_scorecard ) : ?>
								<a class="advit-wall-scorecard-link" data-advit-image-lightbox href="<?php echo esc_url( wp_get_attachment_url( $advit_scorecard_id ) ); ?>" aria-label="<?php echo esc_attr( sprintf( __( 'View the score card for %s', 'advit-theme' ), get_the_title() ) ); ?>">
									<?php echo wp_get_attachment_image( $advit_scorecard_id, 'medium', false, array( 'class' => 'advit-wall-scorecard-image', 'loading' => 'lazy', 'decoding' => 'async', 'alt' => sprintf( __( 'PTE score card for %s', 'advit-theme' ), get_the_title() ), 'sizes' => '(max-width: 700px) 100vw, 360px' ) ); ?>
								</a>
							<?php endif; ?>
						</div>
						<div class="advit-wall-copy">
							<?php if ( '' !== $advit_course ) : ?><p><?php echo esc_html( $advit_course ); ?></p><?php endif; ?>
							<?php if ( '' !== $advit_country ) : ?><p><?php echo esc_html( $advit_country ); ?></p><?php endif; ?>
							<div><?php the_excerpt(); ?></div>
						</div>
					</article>
					<?php
				endwhile;
				wp_reset_postdata();
				?>
			</div>
			<?php if ( $advit_testimonials->max_num_pages > 1 ) : ?>
				<nav class="advit-pagination" aria-label="<?php esc_attr_e( 'Wall of Fame pages', 'advit-theme' ); ?>">
					<?php
					echo wp_kses_post(
						paginate_links(
							array(
								'total' => (int) $advit_testimonials->max_num_pages,
								'current' => $advit_wall_page,
								'prev_text' => __( 'Previous', 'advit-theme' ),
								'next_text' => __( 'Next', 'advit-theme' ),
								'type' => 'list',
							)
						)
					);
					?>
				</nav>
			<?php endif; ?>
		<?php else : ?>
			<div class="advit-card">
				<p style="margin:0;color:var(--advit-muted);"><?php esc_html_e( 'No testimonials published yet. Add reviews under ADVIT EMS → Testimonials.', 'advit-theme' ); ?></p>
			</div>
		<?php endif; ?>
	</div>
</section>
<?php
get_template_part( 'template-parts/content-blocks', null, array( 'page_key' => 'testimonials' ) );
get_footer();
