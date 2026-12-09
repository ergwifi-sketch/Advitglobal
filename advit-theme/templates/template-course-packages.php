<?php
/**
 * Template Name: Course Packages
 * Description: Staff-managed course and coaching package catalog.
 *
 * @package Advit_Theme
 */

get_header();
get_template_part( 'template-parts/page-banner', null, array( 'page_key' => 'courses' ) );

$packages = new WP_Query(
	array(
		'post_type'      => 'advit_course_package',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'orderby'        => array(
			'menu_order' => 'ASC',
			'title'      => 'ASC',
		),
		'meta_query'     => array(
			array(
				'key'     => '_advit_package_course',
				'value'   => array( 'spoken_english' ),
				'compare' => 'NOT IN',
			),
		),
	)
);
?>
<main id="primary" class="site-main advit-page-content">
	<section class="advit-section advit-course-catalog" aria-labelledby="advit-course-catalog-title">
		<div class="advit-container">
			<div class="advit-section-heading">
				<span class="advit-eyebrow"><?php esc_html_e( 'Find your next step', 'advit-theme' ); ?></span>
				<h2 id="advit-course-catalog-title"><?php esc_html_e( 'Explore our courses', 'advit-theme' ); ?></h2>
				<p><?php esc_html_e( 'Compare course focus, ideal learner, session timing, and current fees. Contact our team to confirm availability before enrolling.', 'advit-theme' ); ?></p>
			</div>

			<?php if ( $packages->have_posts() ) : ?>
				<div class="advit-package-grid advit-course-catalog-grid">
					<?php
					while ( $packages->have_posts() ) :
						$packages->the_post();
						$course    = (string) get_post_meta( get_the_ID(), '_advit_package_course', true );
						$duration  = (string) get_post_meta( get_the_ID(), '_advit_package_duration', true );
						$mode      = (string) get_post_meta( get_the_ID(), '_advit_package_mode', true );
						$focus     = (string) get_post_meta( get_the_ID(), '_advit_package_focus', true );
						$ideal_for = (string) get_post_meta( get_the_ID(), '_advit_package_ideal_for', true );
						$sessions  = preg_split( '/\r\n|\r|\n/', (string) get_post_meta( get_the_ID(), '_advit_package_sessions', true ), -1, PREG_SPLIT_NO_EMPTY );
						$features  = preg_split( '/\r\n|\r|\n/', (string) get_post_meta( get_the_ID(), '_advit_package_features', true ), -1, PREG_SPLIT_NO_EMPTY );
						$fee       = (string) get_post_meta( get_the_ID(), '_advit_package_fee', true );
						$cta_label = (string) get_post_meta( get_the_ID(), '_advit_package_cta_label', true );
						$cta_url   = advit_theme_get_package_cta_url( get_the_ID() );
						$cta_color = sanitize_hex_color( (string) get_post_meta( get_the_ID(), '_advit_package_cta_color', true ) ) ?: '#c62828';
						?>
						<article id="advit-package-<?php echo esc_attr( (string) get_the_ID() ); ?>" <?php post_class( 'advit-package-card advit-course-catalog-card' ); ?>>
							<?php if ( has_post_thumbnail() ) : ?>
								<div class="advit-package-image"><?php the_post_thumbnail( 'large' ); ?></div>
							<?php else : ?>
								<div class="advit-course-catalog-mark" aria-hidden="true">
									<svg viewBox="0 0 48 48" fill="none">
										<path d="M7 17.5 24 9l17 8.5L24 26 7 17.5Z" />
										<path d="M14 22v9c5.8 5.2 14.2 5.2 20 0v-9M41 18v12" />
									</svg>
								</div>
							<?php endif; ?>

							<?php if ( $course ) : ?>
								<span class="advit-package-kicker"><?php echo esc_html( ucwords( str_replace( array( '-', '_' ), ' ', $course ) ) ); ?></span>
							<?php endif; ?>
							<h3><?php the_title(); ?></h3>
							<?php if ( $fee ) : ?>
								<p class="advit-package-fee advit-package-price-badge"><strong><?php echo esc_html( $fee ); ?></strong></p>
							<?php endif; ?>
							<?php if ( $focus || $duration || $mode ) : ?>
								<div class="advit-package-meta">
									<?php if ( $focus ) : ?><span><?php echo esc_html( $focus ); ?></span><?php endif; ?>
									<?php if ( $duration ) : ?><span><strong><?php esc_html_e( 'Duration:', 'advit-theme' ); ?></strong> <?php echo esc_html( $duration ); ?></span><?php endif; ?>
									<?php if ( $mode ) : ?><span><?php echo esc_html( $mode ); ?></span><?php endif; ?>
								</div>
							<?php endif; ?>

							<?php if ( $ideal_for ) : ?>
								<p class="advit-course-ideal"><strong><?php esc_html_e( 'Ideal for:', 'advit-theme' ); ?></strong> <?php echo esc_html( $ideal_for ); ?></p>
							<?php endif; ?>

							<div class="advit-package-description"><?php the_excerpt(); ?></div>
							<?php if ( ! empty( $features ) || ! empty( $sessions ) ) : ?>
								<details class="advit-package-details">
									<summary><?php esc_html_e( 'View more details', 'advit-theme' ); ?></summary>
									<div class="advit-package-details-content">
										<?php if ( $focus ) : ?><p><strong><?php esc_html_e( 'Focus:', 'advit-theme' ); ?></strong> <?php echo esc_html( $focus ); ?></p><?php endif; ?>
										<?php if ( ! empty( $features ) ) : ?><h4><?php esc_html_e( 'What is included', 'advit-theme' ); ?></h4><ul class="advit-package-feature-list"><?php foreach ( $features as $feature ) : ?><li><?php echo esc_html( $feature ); ?></li><?php endforeach; ?></ul><?php endif; ?>
										<?php if ( ! empty( $sessions ) ) : ?><h4><?php esc_html_e( 'Upcoming sessions', 'advit-theme' ); ?></h4><ul class="advit-package-feature-list"><?php foreach ( $sessions as $session ) : ?><li><?php echo esc_html( $session ); ?></li><?php endforeach; ?></ul><?php endif; ?>
									</div>
								</details>
								<?php endif; ?>


							<div class="advit-package-card-actions">
								<a class="advit-btn advit-btn-primary" style="--advit-package-cta-color: <?php echo esc_attr( $cta_color ); ?>" href="<?php echo esc_url( $cta_url ); ?>" target="_blank" rel="noopener noreferrer">
									<?php echo esc_html( $cta_label ? $cta_label : __( 'Ask about this course', 'advit-theme' ) ); ?>
								</a>
								<?php advit_theme_render_package_share_button( get_the_ID() ); ?>
								<span class="advit-package-share-status" data-advit-package-share-status aria-live="polite"></span>
							</div>
						</article>
					<?php endwhile; ?>
				</div>
			<?php else : ?>
				<div class="advit-empty-state">
					<h3><?php esc_html_e( 'Course packages are being updated', 'advit-theme' ); ?></h3>
					<p><?php esc_html_e( 'Please contact our team for current programs and upcoming class dates.', 'advit-theme' ); ?></p>
					<a class="advit-btn advit-btn-primary" href="<?php echo esc_url( home_url( '/contact-us/' ) ); ?>"><?php esc_html_e( 'Contact ADVIT', 'advit-theme' ); ?></a>
				</div>
			<?php endif; ?>
			<?php wp_reset_postdata(); ?>
		</div>
	</section>
</main>
<?php
get_footer();
