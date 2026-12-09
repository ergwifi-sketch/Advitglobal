<?php
/**
 * Template Name: Other Courses
 *
 * @package Advit_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$advit_other_packages = new WP_Query(
	array(
		'post_type'      => 'advit_course_package',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'meta_key'       => '_advit_package_course',
		'meta_value'     => 'other',
		'orderby'        => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
	)
);

get_header();
get_template_part( 'template-parts/page-banner', null, array( 'page_key' => 'other_courses' ) );
?>
<section class="advit-section">
	<div class="advit-container">
		<div class="advit-section-heading">
			<span class="advit-eyebrow"><?php esc_html_e( 'ONLINE & SPECIALIZED COACHING', 'advit-theme' ); ?></span>
			<h2><?php esc_html_e( 'Other and online programs', 'advit-theme' ); ?></h2>
			<p><?php esc_html_e( 'Explore additional preparation programs, including Loksewa and other online coaching. Program details are managed from the WordPress dashboard.', 'advit-theme' ); ?></p>
		</div>
		<?php if ( $advit_other_packages->have_posts() ) : ?>
			<div class="advit-package-grid advit-course-catalog-grid">
				<?php
				while ( $advit_other_packages->have_posts() ) :
					$advit_other_packages->the_post();
					$duration = (string) get_post_meta( get_the_ID(), '_advit_package_duration', true );
					$mode = (string) get_post_meta( get_the_ID(), '_advit_package_mode', true );
					$focus = (string) get_post_meta( get_the_ID(), '_advit_package_focus', true );
					$fee = (string) get_post_meta( get_the_ID(), '_advit_package_fee', true );
					$features = preg_split( '/\r\n|\r|\n/', (string) get_post_meta( get_the_ID(), '_advit_package_features', true ), -1, PREG_SPLIT_NO_EMPTY );
					$badge = (string) get_post_meta( get_the_ID(), '_advit_package_badge', true );
					$cta_label = (string) get_post_meta( get_the_ID(), '_advit_package_cta_label', true );
					$cta_color = sanitize_hex_color( (string) get_post_meta( get_the_ID(), '_advit_package_cta_color', true ) ) ?: '#c62828';
					$cta_url = advit_theme_get_package_cta_url( get_the_ID() );
					?>
					<article id="advit-package-<?php echo esc_attr( (string) get_the_ID() ); ?>" <?php post_class( 'advit-package-card advit-course-catalog-card' ); ?>>
						<?php if ( has_post_thumbnail() ) : ?><div class="advit-package-image"><?php the_post_thumbnail( 'large', array( 'loading' => 'lazy' ) ); ?></div><?php endif; ?>
						<?php if ( $badge ) : ?><span class="advit-package-kicker"><?php echo esc_html( $badge ); ?></span><?php endif; ?>
						<h3><?php the_title(); ?></h3>
						<?php if ( $fee ) : ?><p class="advit-package-fee advit-package-price-badge"><strong><?php echo esc_html( $fee ); ?></strong></p><?php endif; ?>
						<?php if ( $focus || $duration || $mode ) : ?><div class="advit-package-meta"><?php if ( $focus ) : ?><span><?php echo esc_html( $focus ); ?></span><?php endif; ?><?php if ( $duration ) : ?><span><strong><?php esc_html_e( 'Duration:', 'advit-theme' ); ?></strong> <?php echo esc_html( $duration ); ?></span><?php endif; ?><?php if ( $mode ) : ?><span><?php echo esc_html( $mode ); ?></span><?php endif; ?></div><?php endif; ?>
						<div class="advit-package-description"><?php the_excerpt(); ?></div>
						<?php if ( ! empty( $features ) ) : ?>
							<details class="advit-package-details">
								<summary><?php esc_html_e( 'View more details', 'advit-theme' ); ?></summary>
								<div class="advit-package-details-content">
									<ul class="advit-package-feature-list"><?php foreach ( $features as $feature ) : ?><li><?php echo esc_html( $feature ); ?></li><?php endforeach; ?></ul>
								</div>
							</details>
						<?php endif; ?>
						<div class="advit-package-card-actions">
							<a class="advit-btn advit-btn-primary" style="--advit-package-cta-color:<?php echo esc_attr( $cta_color ); ?>" href="<?php echo esc_url( $cta_url ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $cta_label ? $cta_label : __( 'Ask about this program', 'advit-theme' ) ); ?></a>
							<?php advit_theme_render_package_share_button( get_the_ID() ); ?>
							<span class="advit-package-share-status" data-advit-package-share-status aria-live="polite"></span>
						</div>
					</article>
				<?php endwhile; ?>
			</div>
		<?php else : ?>
			<div class="advit-empty-state">
				<h3><?php esc_html_e( 'More coaching programs are being added', 'advit-theme' ); ?></h3>
				<p><?php esc_html_e( 'Contact ADVIT to ask about current online and specialized coaching options.', 'advit-theme' ); ?></p>
				<a class="advit-btn advit-btn-primary" href="<?php echo esc_url( advit_theme_resolve_url( '/contact-us/' ) ); ?>"><?php esc_html_e( 'Contact ADVIT', 'advit-theme' ); ?></a>
			</div>
		<?php endif; ?>
		<?php wp_reset_postdata(); ?>
	</div>
</section>
<?php
get_template_part( 'template-parts/content-blocks', null, array( 'page_key' => 'other_courses' ) );
get_footer();
