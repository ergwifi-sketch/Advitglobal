<?php
/**
 * Template Name: Success Stories
 *
 * @package Advit_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
get_template_part( 'template-parts/page-banner', null, array( 'page_key' => 'success_stories' ) );

$advit_stories = new WP_Query(
	array(
		'post_type'      => 'advit_story',
		'posts_per_page' => 24,
		'post_status'    => 'publish',
		'orderby'        => 'menu_order date',
		'order'          => 'DESC',
	)
);
?>
<section class="advit-section">
	<div class="advit-container">
		<?php if ( $advit_stories->have_posts() ) : ?>
			<div class="advit-grid-3">
				<?php
				while ( $advit_stories->have_posts() ) :
					$advit_stories->the_post();
					$advit_score   = (string) get_post_meta( get_the_ID(), '_advit_story_score', true );
					$advit_course  = (string) get_post_meta( get_the_ID(), '_advit_story_course', true );
					$advit_country = (string) get_post_meta( get_the_ID(), '_advit_story_country', true );
					$advit_intake  = (string) get_post_meta( get_the_ID(), '_advit_story_intake', true );
					$advit_is_demo = '1' === (string) get_post_meta( get_the_ID(), '_advit_story_demo', true );
					?>
					<article class="advit-card">
						<div>
							<?php if ( has_post_thumbnail() ) : ?>
								<div style="margin-bottom:14px;border-radius:10px;overflow:hidden;"><?php the_post_thumbnail( 'medium_large' ); ?></div>
							<?php endif; ?>
							<?php if ( $advit_is_demo ) : ?><span class="advit-card-tag advit-demo-label"><?php esc_html_e( 'DEMO STORY — ILLUSTRATIVE ONLY', 'advit-theme' ); ?></span><?php endif; ?>
							<?php if ( '' !== $advit_score ) : ?>
								<span class="advit-card-tag"><?php echo esc_html( $advit_score ); ?></span>
							<?php endif; ?>
							<h3 style="margin-top:10px;"><?php the_title(); ?></h3>
							<div style="color:var(--advit-muted);"><?php the_content(); ?></div>
						</div>
						<div style="font-size:0.86rem;color:var(--advit-muted);">
							<?php echo esc_html( trim( implode( ' • ', array_filter( array( $advit_course, $advit_country, $advit_intake ) ) ) ) ); ?>
						</div>
					</article>
					<?php
				endwhile;
				wp_reset_postdata();
				?>
			</div>
		<?php else : ?>
			<div class="advit-card">
				<p style="margin:0;color:var(--advit-muted);"><?php esc_html_e( 'No success stories published yet. Add verified student stories under ADVIT EMS → Success Stories.', 'advit-theme' ); ?></p>
			</div>
		<?php endif; ?>
	</div>
</section>
<?php
get_template_part( 'template-parts/content-blocks', null, array( 'page_key' => 'success_stories' ) );
get_footer();
