<?php
/**
 * Template Name: PTE Preparation
 *
 * @package Advit_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
$advit_pte_page = advit_theme_get_page_data( 'pte' );
$advit_hero = advit_theme_get_hero_data();
$advit_hero_image_id = (int) ( $advit_hero['hero_image_id'] ?? 0 );
$advit_globe_mobile_position = in_array( (string) ( $advit_hero['globe_mobile_position'] ?? '' ), array( 'top-left', 'top-right', 'bottom-left', 'bottom-right' ), true ) ? (string) $advit_hero['globe_mobile_position'] : 'top-right';
?>
<section class="advit-hero advit-hero--realistic advit-pte-page-hero">
	<div class="advit-container advit-pte-page-hero__grid">
		<div class="advit-pte-page-hero__copy">
			<span class="advit-badge"><?php esc_html_e( 'PTE ACADEMIC & PTE CORE', 'advit-theme' ); ?></span>
			<h1><?php echo esc_html( (string) ( $advit_pte_page['title'] ?? get_the_title() ) ); ?></h1>
			<p class="advit-hero-lead"><?php echo esc_html( (string) ( $advit_pte_page['intro'] ?? '' ) ); ?></p>
		</div>
		<div class="advit-hero-stage advit-pte-page-hero__visual" data-advit-motion-scene>
			<?php get_template_part( 'template-parts/hero-realistic-world', null, array( 'hero_image_id' => $advit_hero_image_id, 'globe_mobile_position' => $advit_globe_mobile_position ) ); ?>
			<?php get_template_part( 'template-parts/class-start-countdown', null, array( 'page_key' => 'pte' ) ); ?>
		</div>
	</div>
</section>
<section class="advit-section advit-section-alt" id="pte-packages">
	<div class="advit-container">
		<div class="advit-section-heading">
			<span class="advit-eyebrow"><?php esc_html_e( 'PTE COACHING PACKAGES', 'advit-theme' ); ?></span>
			<h2><?php esc_html_e( 'Choose a PTE preparation package', 'advit-theme' ); ?></h2>
			<p><?php esc_html_e( 'Review the duration, class mode, features, and fee before requesting a seat.', 'advit-theme' ); ?></p>
		</div>
		<?php
		$advit_pte_package_query = new WP_Query(
			array(
				'post_type'      => 'advit_course_package',
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'meta_key'       => '_advit_package_course',
				'meta_value'     => 'pte',
				'orderby'        => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
			)
		);
		?>
		<?php if ( $advit_pte_package_query->have_posts() ) : ?>
			<div class="advit-package-grid advit-course-catalog-grid">
				<?php while ( $advit_pte_package_query->have_posts() ) : $advit_pte_package_query->the_post(); ?>
					<?php
					$advit_pte_duration = (string) get_post_meta( get_the_ID(), '_advit_package_duration', true );
					$advit_pte_mode = (string) get_post_meta( get_the_ID(), '_advit_package_mode', true );
					$advit_pte_fee = trim( (string) get_post_meta( get_the_ID(), '_advit_package_fee', true ) );
					$advit_pte_features = preg_split( '/\r\n|\r|\n/', (string) get_post_meta( get_the_ID(), '_advit_package_features', true ), -1, PREG_SPLIT_NO_EMPTY );
					$advit_pte_focus = trim( (string) get_post_meta( get_the_ID(), '_advit_package_focus', true ) );
					$advit_pte_ideal_for = trim( (string) get_post_meta( get_the_ID(), '_advit_package_ideal_for', true ) );
					$advit_pte_sessions = preg_split( '/\r\n|\r|\n/', (string) get_post_meta( get_the_ID(), '_advit_package_sessions', true ), -1, PREG_SPLIT_NO_EMPTY );
					$advit_pte_content = trim( (string) get_the_content() );
					$advit_pte_badge = (string) get_post_meta( get_the_ID(), '_advit_package_badge', true );
					$advit_pte_cta_label = (string) get_post_meta( get_the_ID(), '_advit_package_cta_label', true );
					$advit_pte_cta_url = advit_theme_get_package_cta_url( get_the_ID() );
					$advit_pte_cta_color = sanitize_hex_color( (string) get_post_meta( get_the_ID(), '_advit_package_cta_color', true ) ) ?: '#c62828';
					?>
					<article <?php post_class( 'advit-package-card advit-course-catalog-card' ); ?>>
						<?php if ( has_post_thumbnail() ) : ?><div class="advit-package-image"><?php the_post_thumbnail( 'large', array( 'loading' => 'lazy' ) ); ?></div><?php endif; ?>
						<?php if ( $advit_pte_badge ) : ?><span class="advit-package-kicker"><?php echo esc_html( $advit_pte_badge ); ?></span><?php endif; ?>
						<h3><?php the_title(); ?></h3>
						<?php if ( $advit_pte_fee ) : ?><p class="advit-package-fee advit-package-price-badge"><strong><?php echo esc_html( $advit_pte_fee ); ?></strong></p><?php endif; ?>
						<?php if ( $advit_pte_duration || $advit_pte_mode ) : ?>
							<div class="advit-package-meta">
								<?php if ( $advit_pte_duration ) : ?><span><strong><?php esc_html_e( 'Duration:', 'advit-theme' ); ?></strong> <?php echo esc_html( $advit_pte_duration ); ?></span><?php endif; ?>
								<?php if ( $advit_pte_mode ) : ?><span><?php echo esc_html( $advit_pte_mode ); ?></span><?php endif; ?>
							</div>
						<?php endif; ?>
						<div class="advit-package-description"><?php the_excerpt(); ?></div>
						<?php if ( '' !== $advit_pte_content || '' !== $advit_pte_focus || '' !== $advit_pte_ideal_for || ! empty( $advit_pte_sessions ) || ! empty( $advit_pte_features ) ) : ?>
							<details class="advit-package-details">
								<summary><?php esc_html_e( 'View more details', 'advit-theme' ); ?></summary>
								<div class="advit-package-details-content">
									<?php if ( '' !== $advit_pte_content ) : ?><div class="advit-package-long-description"><?php the_content(); ?></div><?php endif; ?>
									<?php if ( '' !== $advit_pte_focus ) : ?><p><strong><?php esc_html_e( 'Focus:', 'advit-theme' ); ?></strong> <?php echo esc_html( $advit_pte_focus ); ?></p><?php endif; ?>
									<?php if ( '' !== $advit_pte_ideal_for ) : ?><p><strong><?php esc_html_e( 'Ideal for:', 'advit-theme' ); ?></strong> <?php echo esc_html( $advit_pte_ideal_for ); ?></p><?php endif; ?>
									<?php if ( ! empty( $advit_pte_sessions ) ) : ?><h4><?php esc_html_e( 'Upcoming sessions', 'advit-theme' ); ?></h4><ul class="advit-package-feature-list"><?php foreach ( $advit_pte_sessions as $advit_pte_session ) : ?><li><?php echo esc_html( $advit_pte_session ); ?></li><?php endforeach; ?></ul><?php endif; ?>
									<?php if ( ! empty( $advit_pte_features ) ) : ?><h4><?php esc_html_e( 'What is included', 'advit-theme' ); ?></h4><ul class="advit-package-feature-list"><?php foreach ( $advit_pte_features as $advit_pte_feature ) : ?><li><?php echo esc_html( $advit_pte_feature ); ?></li><?php endforeach; ?></ul><?php endif; ?>
								</div>
							</details>
						<?php endif; ?>
						<a class="advit-btn advit-btn-primary" style="--advit-package-cta-color:<?php echo esc_attr( $advit_pte_cta_color ); ?>" href="<?php echo esc_url( $advit_pte_cta_url ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $advit_pte_cta_label ? $advit_pte_cta_label : __( 'Ask about this package', 'advit-theme' ) ); ?></a>
					</article>
				<?php endwhile; ?>
			</div>
			<?php wp_reset_postdata(); ?>
		<?php else : ?>
			<div class="advit-empty-state"><p><?php esc_html_e( 'PTE package details are being updated. Please contact ADVIT for current options.', 'advit-theme' ); ?></p></div>
		<?php endif; ?>
	</div>
</section>
<section class="advit-section">
	<div class="advit-container advit-grid-2">
		<div class="advit-course-detail-copy">
			<h2><?php esc_html_e( 'PTE Academic & PTE Core Coaching', 'advit-theme' ); ?></h2>
			<p style="color:var(--advit-muted);"><?php esc_html_e( 'Computer-lab drills covering Read Aloud, Repeat Sentence, Describe Image, Summarize Written Text, Essay, and Listening Fill in the Blanks.', 'advit-theme' ); ?></p>
			<div class="advit-grid-2" style="margin-top:20px;">
				<div class="advit-card advit-course-feature-card"><strong><?php esc_html_e( 'Speaking & Writing', 'advit-theme' ); ?></strong><span><?php esc_html_e( 'Fluency pacing, oral pronunciation clarity, and structured essays.', 'advit-theme' ); ?></span></div>
				<div class="advit-card advit-course-feature-card"><strong><?php esc_html_e( 'Reading & Listening', 'advit-theme' ); ?></strong><span><?php esc_html_e( 'Collocation strategies, WFD accuracy, and timed lab practice.', 'advit-theme' ); ?></span></div>
			</div>
		</div>
		<div>
			<?php get_template_part( 'template-parts/form', null, array( 'type' => 'inquiry', 'title' => __( 'Join PTE Batch', 'advit-theme' ), 'source' => 'pte-preparation' ) ); ?>
		</div>
	</div>
</section>
<?php
get_template_part( 'template-parts/content-blocks', null, array( 'page_key' => 'pte' ) );
get_footer();
