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

$advit_home_sections = advit_theme_get_home_sections_data();
$advit_teacher_section = isset( $advit_home_sections['teachers'] ) && is_array( $advit_home_sections['teachers'] ) ? $advit_home_sections['teachers'] : array();
$advit_teacher_count = max( 1, min( 12, (int) ( $advit_teacher_section['card_count'] ?? 4 ) ) );
$advit_teacher_style = sanitize_html_class( (string) ( $advit_teacher_section['card_style'] ?? 'standard' ) );
$advit_teachers = new WP_Query(
	array(
		'post_type'      => 'advit_teacher',
		'posts_per_page' => $advit_teacher_count,
		'post_status'    => 'publish',
		'orderby'        => 'menu_order title',
		'order'          => 'ASC',
	)
);
?>
<section class="advit-section">
	<div class="advit-container">
		<?php if ( $advit_teachers->have_posts() ) : ?>
			<div class="advit-teacher-directory-grid advit-card-layout--<?php echo esc_attr( $advit_teacher_style ); ?>">
				<?php
				while ( $advit_teachers->have_posts() ) :
					$advit_teachers->the_post();
					$advit_role       = (string) get_post_meta( get_the_ID(), '_advit_teacher_role', true );
					$advit_specialty  = (string) get_post_meta( get_the_ID(), '_advit_teacher_specialty', true );
					$advit_experience = (string) get_post_meta( get_the_ID(), '_advit_teacher_experience', true );
					$advit_is_demo    = '1' === (string) get_post_meta( get_the_ID(), '_advit_teacher_demo', true );
					?>
					<article class="advit-card advit-teacher-card advit-teacher-directory-card">
						<div class="advit-teacher-profile">
							<?php if ( has_post_thumbnail() ) : ?>
								<div class="advit-teacher-photo"><?php the_post_thumbnail( 'medium_large', array( 'loading' => 'lazy', 'decoding' => 'async' ) ); ?></div>
							<?php endif; ?>
							<?php if ( $advit_is_demo ) : ?><span class="advit-card-tag advit-demo-label"><?php esc_html_e( 'DEMO PROFILE', 'advit-theme' ); ?></span><?php endif; ?>
							<?php if ( '' !== $advit_role ) : ?>
								<span class="advit-card-tag"><?php echo esc_html( $advit_role ); ?></span>
							<?php endif; ?>
							<h3><?php the_title(); ?></h3>
							<div class="advit-teacher-bio"><?php the_content(); ?></div>
						</div>
						<div class="advit-teacher-meta">
							<?php if ( '' !== $advit_specialty ) : ?>
								<div><strong><?php esc_html_e( 'Specialty:', 'advit-theme' ); ?></strong> <?php echo esc_html( $advit_specialty ); ?></div>
							<?php endif; ?>
							<?php if ( '' !== $advit_experience && ! $advit_is_demo ) : ?>
								<div><strong><?php esc_html_e( 'Experience:', 'advit-theme' ); ?></strong> <?php echo esc_html( $advit_experience ); ?></div>
							<?php endif; ?>
							<?php if ( $advit_is_demo ) : ?><p class="advit-teacher-sample-note"><?php esc_html_e( 'Sample profile only. Replace with verified instructor details before publishing.', 'advit-theme' ); ?></p><?php endif; ?>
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
