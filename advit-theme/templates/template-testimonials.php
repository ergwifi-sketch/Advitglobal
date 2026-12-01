<?php
/**
 * Template Name: Student Testimonials
 *
 * @package Advit_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
get_template_part( 'template-parts/page-banner', null, array( 'page_key' => 'testimonials' ) );

$advit_testimonials = new WP_Query(
	array(
		'post_type'      => 'advit_testimonial',
		'posts_per_page' => 24,
		'post_status'    => 'publish',
		'meta_query'     => array(
			'relation' => 'OR',
			array(
				'key' => '_advit_testimonial_public_consent',
				'value' => '1',
			),
			array(
				'key' => '_advit_testimonial_demo',
				'value' => '1',
			),
		),
		'orderby'        => 'menu_order date',
		'order'          => 'DESC',
	)
);
?>
<section class="advit-section">
	<div class="advit-container">
		<?php if ( $advit_testimonials->have_posts() ) : ?>
			<div class="advit-grid-3">
				<?php
				while ( $advit_testimonials->have_posts() ) :
					$advit_testimonials->the_post();
					$advit_score   = (string) get_post_meta( get_the_ID(), '_advit_testimonial_score', true );
					$advit_course  = (string) get_post_meta( get_the_ID(), '_advit_testimonial_course', true );
					$advit_country = (string) get_post_meta( get_the_ID(), '_advit_testimonial_country', true );
					$advit_rating  = max( 1, min( 5, (int) get_post_meta( get_the_ID(), '_advit_testimonial_rating', true ) ?: 5 ) );
					$advit_is_demo = '1' === (string) get_post_meta( get_the_ID(), '_advit_testimonial_demo', true );
					?>
					<article class="advit-card<?php echo $advit_is_demo ? ' advit-demo-testimonial' : ''; ?>">
						<?php if ( has_post_thumbnail() ) : ?>
							<div class="advit-testimonial-image"><?php the_post_thumbnail( 'thumbnail', array( 'loading' => 'lazy', 'decoding' => 'async' ) ); ?></div>
						<?php endif; ?>
						<div>
							<?php if ( $advit_is_demo ) : ?><span class="advit-card-tag advit-demo-label"><?php esc_html_e( 'DEMO SAMPLE — NOT A REAL REVIEW', 'advit-theme' ); ?></span><?php endif; ?>
							<?php if ( '' !== $advit_score ) : ?>
								<?php if ( ! $advit_is_demo ) : ?><span class="advit-card-tag"><?php echo esc_html( $advit_score ); ?></span><?php endif; ?>
							<?php endif; ?>
							<?php if ( ! $advit_is_demo ) : ?><div style="margin-top:8px;color:var(--advit-accent);" aria-label="<?php echo esc_attr( sprintf( __( '%d out of 5 stars', 'advit-theme' ), $advit_rating ) ); ?>"><?php echo esc_html( str_repeat( '★', $advit_rating ) . str_repeat( '☆', 5 - $advit_rating ) ); ?></div><?php endif; ?>
							<div style="margin-top:10px;color:var(--advit-muted);"><?php the_content(); ?></div>
						</div>
						<div>
							<strong><?php the_title(); ?></strong>
							<div style="font-size:0.84rem;color:var(--advit-muted);">
								<?php echo esc_html( trim( implode( ' • ', array_filter( array( $advit_course, $advit_country ) ) ) ) ); ?>
							</div>
						</div>
					</article>
					<?php
				endwhile;
				wp_reset_postdata();
				?>
			</div>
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
