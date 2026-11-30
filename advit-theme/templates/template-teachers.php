<?php
/**
 * Template Name: Our Teachers
 *
 * @package Advit_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
get_template_part( 'template-parts/page-banner', null, array( 'page_key' => 'teachers' ) );

$advit_teachers = new WP_Query(
	array(
		'post_type'      => 'advit_teacher',
		'posts_per_page' => 24,
		'post_status'    => 'publish',
		'orderby'        => 'menu_order title',
		'order'          => 'ASC',
	)
);
?>
<section class="advit-section">
	<div class="advit-container">
		<?php if ( $advit_teachers->have_posts() ) : ?>
			<div class="advit-grid-3">
				<?php
				while ( $advit_teachers->have_posts() ) :
					$advit_teachers->the_post();
					$advit_role       = (string) get_post_meta( get_the_ID(), '_advit_teacher_role', true );
					$advit_specialty  = (string) get_post_meta( get_the_ID(), '_advit_teacher_specialty', true );
					$advit_experience = (string) get_post_meta( get_the_ID(), '_advit_teacher_experience', true );
					?>
					<article class="advit-card">
						<div>
							<?php if ( has_post_thumbnail() ) : ?>
								<div style="margin-bottom:14px;border-radius:10px;overflow:hidden;"><?php the_post_thumbnail( 'medium_large' ); ?></div>
							<?php endif; ?>
							<?php if ( '' !== $advit_role ) : ?>
								<span class="advit-card-tag"><?php echo esc_html( $advit_role ); ?></span>
							<?php endif; ?>
							<h3 style="margin-top:10px;"><?php the_title(); ?></h3>
							<div style="color:var(--advit-muted);"><?php the_content(); ?></div>
						</div>
						<div style="font-size:0.86rem;color:var(--advit-muted);">
							<?php if ( '' !== $advit_specialty ) : ?>
								<div><strong><?php esc_html_e( 'Specialty:', 'advit-theme' ); ?></strong> <?php echo esc_html( $advit_specialty ); ?></div>
							<?php endif; ?>
							<?php if ( '' !== $advit_experience ) : ?>
								<div><strong><?php esc_html_e( 'Experience:', 'advit-theme' ); ?></strong> <?php echo esc_html( $advit_experience ); ?></div>
							<?php endif; ?>
						</div>
					</article>
					<?php
				endwhile;
				wp_reset_postdata();
				?>
			</div>
		<?php else : ?>
			<div class="advit-card">
				<p style="margin:0;color:var(--advit-muted);"><?php esc_html_e( 'No teacher profiles published yet. Add teachers under ADVIT EMS → Teachers in WordPress Admin.', 'advit-theme' ); ?></p>
			</div>
		<?php endif; ?>
	</div>
</section>
<?php
get_template_part( 'template-parts/content-blocks', null, array( 'page_key' => 'teachers' ) );
get_footer();
