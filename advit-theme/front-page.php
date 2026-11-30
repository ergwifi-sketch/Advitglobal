<?php
/**
 * Public front page with the lightweight animated world hero and configurable sections.
 *
 * @package Advit_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$advit_hero         = advit_theme_get_hero_data();
$advit_hero_preview = isset( $_GET['advit_hero'] ) && is_string( $_GET['advit_hero'] ) ? sanitize_key( wp_unslash( $_GET['advit_hero'] ) ) : '';
$advit_is_classic_hero = 'classic' === $advit_hero_preview;
$advit_skill_card_desktop_position = in_array( (string) ( $advit_hero['skill_card_desktop_position'] ?? '' ), array( 'top-left', 'top-right', 'bottom-left', 'bottom-right' ), true ) ? (string) $advit_hero['skill_card_desktop_position'] : 'top-left';
$advit_skill_card_mobile_position  = in_array( (string) ( $advit_hero['skill_card_mobile_position'] ?? '' ), array( 'top-left', 'top-right', 'bottom-left', 'bottom-right' ), true ) ? (string) $advit_hero['skill_card_mobile_position'] : 'top-left';
$advit_skill_card_desktop_enabled  = ! empty( $advit_hero['skill_card_desktop_enabled'] );
$advit_skill_card_mobile_enabled   = ! empty( $advit_hero['skill_card_mobile_enabled'] );
$advit_hero_ad_image_id = (int) ( $advit_hero['ad_image_id'] ?? 0 );
$advit_hero_ad_image_url = $advit_hero_ad_image_id > 0 ? wp_get_attachment_image_url( $advit_hero_ad_image_id, 'large' ) : '';
$advit_hero_ad_url = (string) ( $advit_hero['ad_url'] ?? '' );
$advit_hero_ad_label = (string) ( $advit_hero['ad_label'] ?? '' );
$advit_sections     = advit_theme_get_home_sections_data();
$advit_course_settings = $advit_sections['course_cards'] ?? array();
$advit_package_count = max( 1, min( 12, (int) ( $advit_course_settings['card_count'] ?? 8 ) ) );
$advit_package_columns = max( 1, min( 4, (int) ( $advit_course_settings['columns'] ?? 3 ) ) );
$advit_package_style = sanitize_html_class( (string) ( $advit_course_settings['card_style'] ?? 'standard' ) );
$advit_destinations = array();
if ( ! empty( $advit_hero['destinations'] ) && is_array( $advit_hero['destinations'] ) ) {
	foreach ( $advit_hero['destinations'] as $advit_dest ) {
		if ( ! empty( $advit_dest['enabled'] ) && ! empty( $advit_dest['country'] ) ) {
			$advit_destinations[] = $advit_dest;
		}
	}
}
?>

<section class="advit-hero<?php echo $advit_is_classic_hero ? ' advit-hero--classic' : ' advit-hero--realistic'; ?>">
	<div class="advit-container advit-hero-grid">
		<div class="advit-hero-copy">
			<?php if ( ! empty( $advit_hero['badge'] ) ) : ?>
				<span class="advit-badge"><?php echo esc_html( (string) $advit_hero['badge'] ); ?></span>
			<?php endif; ?>

			<h1><?php echo esc_html( (string) ( $advit_hero['headline'] ?? '' ) ); ?></h1>
			<p class="advit-hero-lead"><?php echo esc_html( (string) ( $advit_hero['paragraph'] ?? '' ) ); ?></p>

			<div class="advit-hero-actions">
				<?php if ( ! empty( $advit_hero['primary_label'] ) ) : ?>
					<a class="advit-btn advit-btn-primary" href="<?php echo esc_url( advit_theme_resolve_url( (string) ( $advit_hero['primary_url'] ?? '/online-admission/' ) ) ); ?>">
						<?php echo esc_html( (string) $advit_hero['primary_label'] ); ?>
					</a>
				<?php endif; ?>
				<?php if ( ! empty( $advit_hero['secondary_label'] ) ) : ?>
					<a class="advit-btn advit-btn-secondary" href="<?php echo esc_url( advit_theme_resolve_url( (string) ( $advit_hero['secondary_url'] ?? '/free-mock-tests/' ) ) ); ?>">
						<?php echo esc_html( (string) $advit_hero['secondary_label'] ); ?>
					</a>
				<?php endif; ?>
			</div>

			<?php if ( ! empty( $advit_hero['ad_enabled'] ) && $advit_hero_ad_image_url ) : ?>
				<div class="advit-hero-ad">
					<?php if ( $advit_hero_ad_url ) : ?><a href="<?php echo esc_url( advit_theme_resolve_url( $advit_hero_ad_url ) ); ?>"><?php endif; ?>
						<img src="<?php echo esc_url( $advit_hero_ad_image_url ); ?>" alt="<?php echo esc_attr( $advit_hero_ad_label ); ?>" loading="lazy" decoding="async" />
						<?php if ( $advit_hero_ad_label ) : ?><span><?php echo esc_html( $advit_hero_ad_label ); ?></span><?php endif; ?>
					<?php if ( $advit_hero_ad_url ) : ?></a><?php endif; ?>
				</div>
			<?php endif; ?>

			<?php if ( ! empty( $advit_hero['show_destination_chips'] ) && ! empty( $advit_destinations ) ) : ?>
				<div class="advit-dest-chips" aria-label="<?php esc_attr_e( 'Study destinations', 'advit-theme' ); ?>">
					<?php foreach ( $advit_destinations as $advit_d ) : ?>
						<span class="advit-dest-chip"><?php echo esc_html( (string) $advit_d['country'] ); ?></span>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>
	</div>

	<div class="advit-hero-stage" data-advit-motion-scene>
		<?php
		if ( $advit_is_classic_hero ) {
			get_template_part( 'template-parts/hero-learning-world' );
		} else {
			get_template_part( 'template-parts/hero-realistic-world' );
		}
		?>
		<?php if ( $advit_skill_card_desktop_enabled || $advit_skill_card_mobile_enabled ) : ?>
			<div class="advit-pte-skill-card advit-pte-skill-card--desktop-<?php echo esc_attr( $advit_skill_card_desktop_position ); ?> advit-pte-skill-card--mobile-<?php echo esc_attr( $advit_skill_card_mobile_position ); ?><?php echo $advit_skill_card_desktop_enabled ? '' : ' advit-pte-skill-card--hide-desktop'; ?><?php echo $advit_skill_card_mobile_enabled ? '' : ' advit-pte-skill-card--hide-mobile'; ?> advit-parallax-layer" data-advit-depth="1">
				<span><?php esc_html_e( 'PTE ACADEMIC PREPARATION', 'advit-theme' ); ?></span>
				<strong><?php esc_html_e( 'Build confidence in every skill', 'advit-theme' ); ?></strong>
				<div aria-label="<?php esc_attr_e( 'Speaking, Writing, Reading, and Listening', 'advit-theme' ); ?>">
					<span><?php esc_html_e( 'Speaking', 'advit-theme' ); ?></span>
					<span><?php esc_html_e( 'Writing', 'advit-theme' ); ?></span>
					<span><?php esc_html_e( 'Reading', 'advit-theme' ); ?></span>
					<span><?php esc_html_e( 'Listening', 'advit-theme' ); ?></span>
				</div>
			</div>
		<?php endif; ?>
		<div class="advit-global-caption advit-parallax-layer" data-advit-depth="0.6">
			<span><?php esc_html_e( 'KATHMANDU, NEPAL', 'advit-theme' ); ?></span>
			<strong><?php esc_html_e( 'Learn here. Go global.', 'advit-theme' ); ?></strong>
		</div>
	</div>
</section>

<?php
$advit_pte_packages = new WP_Query(
	array(
		'post_type' => 'advit_course_package',
		'post_status' => 'publish',
		'posts_per_page' => $advit_package_count,
		'meta_key' => '_advit_package_course',
		'meta_value' => 'pte',
		'orderby' => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
		'no_found_rows' => true,
	)
);
?>
<?php if ( $advit_pte_packages->have_posts() ) : ?>
	<section class="advit-section advit-section-alt advit-pte-packages" id="pte-packages">
		<div class="advit-container">
			<div class="advit-section-head">
				<span class="advit-package-kicker"><?php esc_html_e( 'ADVIT SPECIALTY', 'advit-theme' ); ?></span>
				<h2><?php esc_html_e( 'PTE preparation packages', 'advit-theme' ); ?></h2>
				<p><?php esc_html_e( 'Compare sample coaching plans. Ask us for the current schedule and fee; every package detail is editable in WordPress.', 'advit-theme' ); ?></p>
			</div>
			<div class="advit-package-grid advit-card-layout advit-card-layout--<?php echo esc_attr( $advit_package_style ); ?>" style="--advit-card-columns:<?php echo esc_attr( (string) $advit_package_columns ); ?>">
				<?php
				while ( $advit_pte_packages->have_posts() ) :
					$advit_pte_packages->the_post();
					$advit_duration = (string) get_post_meta( get_the_ID(), '_advit_package_duration', true );
					$advit_mode = (string) get_post_meta( get_the_ID(), '_advit_package_mode', true );
					$advit_fee = trim( (string) get_post_meta( get_the_ID(), '_advit_package_fee', true ) );
					$advit_badge = (string) get_post_meta( get_the_ID(), '_advit_package_badge', true );
					$advit_features = preg_split( '/\r\n|\r|\n/', (string) get_post_meta( get_the_ID(), '_advit_package_features', true ), -1, PREG_SPLIT_NO_EMPTY );
					$advit_package_url = advit_theme_get_package_cta_url( get_the_ID() );
					$advit_package_cta_color = sanitize_hex_color( (string) get_post_meta( get_the_ID(), '_advit_package_cta_color', true ) ) ?: '#c62828';
					?>
					<article class="advit-package-card">
						<?php if ( has_post_thumbnail() ) : ?>
							<div class="advit-package-image"><?php the_post_thumbnail( 'large', array( 'loading' => 'lazy', 'decoding' => 'async' ) ); ?></div>
						<?php endif; ?>
						<?php if ( '' !== $advit_badge ) : ?><span class="advit-card-tag"><?php echo esc_html( $advit_badge ); ?></span><?php endif; ?>
						<h3><?php the_title(); ?></h3>
						<div class="advit-package-meta">
							<?php if ( '' !== $advit_duration ) : ?><span><?php echo esc_html( $advit_duration ); ?></span><?php endif; ?>
							<?php if ( '' !== $advit_mode ) : ?><span><?php echo esc_html( $advit_mode ); ?></span><?php endif; ?>
						</div>
						<div class="advit-package-description"><?php the_excerpt(); ?></div>
						<?php if ( ! empty( $advit_features ) ) : ?>
							<ul><?php foreach ( $advit_features as $advit_feature ) : ?><li><?php echo esc_html( $advit_feature ); ?></li><?php endforeach; ?></ul>
						<?php endif; ?>
						<strong class="advit-package-fee"><?php echo esc_html( '' !== $advit_fee ? $advit_fee : __( 'Contact us for current fee', 'advit-theme' ) ); ?></strong>
						<a class="advit-btn advit-btn-primary" style="--advit-package-cta-color: <?php echo esc_attr( $advit_package_cta_color ); ?>" href="<?php echo esc_url( $advit_package_url ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( (string) get_post_meta( get_the_ID(), '_advit_package_cta_label', true ) ?: __( 'Ask about this package', 'advit-theme' ) ); ?></a>
					</article>
				<?php endwhile; ?>
			</div>
			<?php wp_reset_postdata(); ?>
		</div>
	</section>
<?php endif; ?>

<?php
foreach ( $advit_sections as $advit_sec_key => $advit_sec ) :
	if ( empty( $advit_sec['enabled'] ) ) {
		continue;
	}
	switch ( $advit_sec_key ) :
		case 'band_estimator':
			?>
			<section class="advit-section advit-section-alt" id="band-estimator">
				<div class="advit-container">
					<div class="advit-section-head">
						<h2><?php echo esc_html( (string) $advit_sec['title'] ); ?></h2>
						<p><?php echo esc_html( (string) $advit_sec['body'] ); ?></p>
					</div>

					<form id="advit-band-estimator" class="advit-estimator-box" onsubmit="return false;">
						<div class="advit-estimator-inputs">
							<?php
							$advit_mods = array(
								'band_l' => __( 'Listening Band', 'advit-theme' ),
								'band_r' => __( 'Reading Band', 'advit-theme' ),
								'band_w' => __( 'Writing Band', 'advit-theme' ),
								'band_s' => __( 'Speaking Band', 'advit-theme' ),
							);
							foreach ( $advit_mods as $advit_mname => $advit_mlabel ) :
								?>
								<div class="advit-field">
									<label for="<?php echo esc_attr( $advit_mname ); ?>"><?php echo esc_html( $advit_mlabel ); ?></label>
									<select id="<?php echo esc_attr( $advit_mname ); ?>" name="<?php echo esc_attr( $advit_mname ); ?>">
										<?php for ( $advit_b = 4.0; $advit_b <= 9.0; $advit_b += 0.5 ) : ?>
											<option value="<?php echo esc_attr( number_format( $advit_b, 1 ) ); ?>" <?php selected( 6.5 === $advit_b ); ?>>
												<?php echo esc_html( number_format( $advit_b, 1 ) ); ?>
											</option>
										<?php endfor; ?>
									</select>
								</div>
							<?php endforeach; ?>
						</div>

						<div class="advit-estimator-result">
							<span><?php esc_html_e( 'Estimated Practice Band', 'advit-theme' ); ?></span>
							<div id="advit-est-overall" class="advit-band-value">6.5</div>
							<p id="advit-est-cefr" style="margin:0 0 16px;font-size:0.86rem;color:#dbe6fa;"></p>
							<?php if ( ! empty( $advit_sec['button_label'] ) ) : ?>
								<a class="advit-btn advit-btn-primary advit-btn-sm" href="<?php echo esc_url( advit_theme_resolve_url( (string) ( $advit_sec['button_url'] ?? '/free-mock-tests/' ) ) ); ?>">
									<?php echo esc_html( (string) $advit_sec['button_label'] ); ?>
								</a>
							<?php endif; ?>
						</div>
					</form>
				</div>
			</section>
			<?php
			break;

		case 'course_cards':
			?>
			<section class="advit-section" id="programs">
				<div class="advit-container">
					<div class="advit-section-head">
						<h2><?php echo esc_html( (string) $advit_sec['title'] ); ?></h2>
						<p><?php echo esc_html( (string) $advit_sec['body'] ); ?></p>
					</div>
					<?php
					$advit_course_count = max( 1, min( 12, (int) ( $advit_sec['card_count'] ?? 8 ) ) );
					$advit_course_columns = max( 1, min( 4, (int) ( $advit_sec['columns'] ?? 3 ) ) );
					$advit_course_style = sanitize_html_class( (string) ( $advit_sec['card_style'] ?? 'standard' ) );
					$advit_courses = array(
						array( 'key' => 'pte', 'tag' => 'PTE SPECIALIST', 'url' => '/pte-preparation/' ),
						array( 'key' => 'ielts', 'tag' => 'IELTS ACADEMIC & GENERAL', 'url' => '/ielts-preparation/' ),
						array( 'key' => 'duolingo', 'tag' => 'DUOLINGO ENGLISH TEST', 'url' => '/duolingo-preparation/' ),
						array( 'key' => 'education_consulting', 'tag' => 'EDUCATION CONSULTING', 'url' => '/education-consulting/' ),
						array( 'key' => 'spoken_english', 'tag' => 'SPOKEN ENGLISH', 'url' => '/spoken-english/' ),
						array( 'key' => 'other_courses', 'tag' => 'MORE PROGRAMS', 'url' => '/other-courses/' ),
						array( 'key' => 'australia_pr', 'tag' => 'AUSTRALIA PR GUIDANCE', 'url' => '/australia-pr-guidance/' ),
						array( 'key' => 'canada_pr', 'tag' => 'CANADA PR GUIDANCE', 'url' => '/canada-pr-guidance/' ),
					);
					$advit_visible_courses = array();
					foreach ( $advit_courses as $advit_course_candidate ) {
						$advit_candidate_page = advit_theme_get_page_data( $advit_course_candidate['key'] );
						if ( ! empty( $advit_candidate_page['show_on_home'] ) ) {
							$advit_visible_courses[] = $advit_course_candidate;
						}
					}
					$advit_visible_courses = array_slice( $advit_visible_courses, 0, $advit_course_count );
					?>
					<div class="advit-grid-configurable advit-program-card-grid advit-card-layout--<?php echo esc_attr( $advit_course_style ); ?>" style="--advit-card-columns:<?php echo esc_attr( (string) $advit_course_columns ); ?>">
						<?php
						foreach ( $advit_visible_courses as $advit_c ) :
							$advit_course_page = advit_theme_get_page_data( $advit_c['key'] );
							$advit_card_image = (int) ( $advit_course_page['banner_id'] ?? 0 );
							?>
							<article class="advit-card advit-card-layout__item advit-program-card<?php echo $advit_card_image > 0 ? ' advit-program-card--has-image' : ''; ?>">
								<div class="advit-program-card-main">
									<?php if ( $advit_card_image > 0 ) : ?>
										<div class="advit-program-image"><?php echo wp_get_attachment_image( $advit_card_image, 'large', false, array( 'loading' => 'lazy', 'decoding' => 'async' ) ); ?></div>
									<?php endif; ?>
									<div class="advit-program-card-content">
										<span class="advit-card-tag"><?php echo esc_html( $advit_c['tag'] ); ?></span>
										<h3><?php echo esc_html( (string) ( $advit_course_page['title'] ?? '' ) ); ?></h3>
									</div>
								</div>
								<div class="advit-program-card-description">
									<p><?php echo esc_html( (string) ( $advit_course_page['intro'] ?? '' ) ); ?></p>
								</div>
								<a class="advit-btn advit-btn-outline advit-btn-sm advit-program-card-action" href="<?php echo esc_url( advit_theme_resolve_url( $advit_c['url'] ) ); ?>">
									<?php esc_html_e( 'Explore Program', 'advit-theme' ); ?> →
								</a>
							</article>
						<?php endforeach; ?>
					</div>
				</div>
			</section>
			<?php
			break;

		case 'advit_message':
			?>
			<section class="advit-section advit-section-alt">
				<div class="advit-container">
					<div class="advit-cta-band">
						<div>
							<span class="advit-card-tag"><?php esc_html_e( 'A note from our team', 'advit-theme' ); ?></span>
							<h2><?php echo esc_html( (string) $advit_sec['title'] ); ?></h2>
							<p><?php echo esc_html( (string) $advit_sec['body'] ); ?></p>
						</div>
						<?php if ( ! empty( $advit_sec['button_label'] ) ) : ?>
							<a class="advit-btn advit-btn-primary" href="<?php echo esc_url( advit_theme_resolve_url( (string) ( $advit_sec['button_url'] ?? '/contact-us/' ) ) ); ?>"><?php echo esc_html( (string) $advit_sec['button_label'] ); ?></a>
						<?php endif; ?>
					</div>
				</div>
			</section>
			<?php
			break;

		case 'blog_posts':
			$advit_blog_count = max( 1, min( 12, (int) ( $advit_sec['card_count'] ?? 3 ) ) );
			$advit_blog_columns = max( 1, min( 4, (int) ( $advit_sec['columns'] ?? 3 ) ) );
			$advit_blog_style = sanitize_html_class( (string) ( $advit_sec['card_style'] ?? 'standard' ) );
			$advit_blog_query = new WP_Query(
				array(
					'post_type'           => 'post',
					'post_status'         => 'publish',
					'posts_per_page'      => $advit_blog_count,
					'ignore_sticky_posts' => true,
					'no_found_rows'       => true,
				)
			);
			?>
			<section class="advit-section">
				<div class="advit-container">
					<div class="advit-section-head">
						<h2><?php echo esc_html( (string) $advit_sec['title'] ); ?></h2>
						<p><?php echo esc_html( (string) $advit_sec['body'] ); ?></p>
					</div>
					<?php if ( $advit_blog_query->have_posts() ) : ?>
						<div class="advit-grid-configurable advit-card-layout--<?php echo esc_attr( $advit_blog_style ); ?>" style="--advit-card-columns:<?php echo esc_attr( (string) $advit_blog_columns ); ?>">
							<?php while ( $advit_blog_query->have_posts() ) : $advit_blog_query->the_post(); ?>
								<article class="advit-card advit-card-layout__item">
									<div>
										<?php if ( has_post_thumbnail() ) : ?>
											<a href="<?php the_permalink(); ?>" aria-label="<?php echo esc_attr( sprintf( __( 'Read %s', 'advit-theme' ), get_the_title() ) ); ?>"><?php the_post_thumbnail( 'medium_large', array( 'loading' => 'lazy', 'decoding' => 'async' ) ); ?></a>
										<?php endif; ?>
										<time class="advit-card-tag" datetime="<?php echo esc_attr( get_the_date( DATE_W3C ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time>
										<h3><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
										<div class="advit-package-description"><?php the_excerpt(); ?></div>
									</div>
								</article>
							<?php endwhile; ?>
						</div>
					<?php else : ?>
						<div class="advit-card"><p><?php esc_html_e( 'Articles from ADVIT will appear here as soon as they are published.', 'advit-theme' ); ?></p></div>
					<?php endif; ?>
					<?php wp_reset_postdata(); ?>
					<?php if ( ! empty( $advit_sec['button_label'] ) ) : ?>
						<p style="margin-top:22px"><a class="advit-btn advit-btn-outline advit-btn-sm" href="<?php echo esc_url( advit_theme_resolve_url( (string) ( $advit_sec['button_url'] ?? '/blog-news/' ) ) ); ?>"><?php echo esc_html( (string) $advit_sec['button_label'] ); ?></a></p>
					<?php endif; ?>
				</div>
			</section>
			<?php
			break;

		case 'classroom_online':
			?>
			<section class="advit-section advit-section-alt">
				<div class="advit-container">
					<div class="advit-section-head">
						<h2><?php echo esc_html( (string) $advit_sec['title'] ); ?></h2>
						<p><?php echo esc_html( (string) $advit_sec['body'] ); ?></p>
					</div>
					<div class="advit-grid-2">
						<article class="advit-card">
							<div>
								<span class="advit-card-tag"><?php esc_html_e( 'In-Person • Kathmandu', 'advit-theme' ); ?></span>
								<h3 style="margin-top:12px;"><?php esc_html_e( 'Physical Classroom Batches', 'advit-theme' ); ?></h3>
								<p style="color:var(--advit-muted);"><?php esc_html_e( 'Morning, day, and evening small-group batches with face-to-face speaking interviews, paper & computer mock labs, and printed/digital study packs.', 'advit-theme' ); ?></p>
							</div>
							<a class="advit-btn advit-btn-navy advit-btn-sm" href="<?php echo esc_url( home_url( '/online-admission/' ) ); ?>"><?php esc_html_e( 'Join Classroom Batch', 'advit-theme' ); ?></a>
						</article>
						<article class="advit-card">
							<div>
								<span class="advit-card-tag"><?php esc_html_e( 'Live Interactive', 'advit-theme' ); ?></span>
								<h3 style="margin-top:12px;"><?php esc_html_e( 'Live Online & Student Portal', 'advit-theme' ); ?></h3>
								<p style="color:var(--advit-muted);"><?php esc_html_e( 'Attend from anywhere in Nepal or abroad via Zoom/Meet with portal access to recordings, assignments, attendance tracking, and fee receipts in NPR.', 'advit-theme' ); ?></p>
							</div>
							<a class="advit-btn advit-btn-primary advit-btn-sm" href="<?php echo esc_url( home_url( '/online-admission/' ) ); ?>"><?php esc_html_e( 'Join Online Batch', 'advit-theme' ); ?></a>
						</article>
					</div>
				</div>
			</section>
			<?php
			break;

		case 'testimonials':
			$advit_testimonial_count = max( 1, min( 12, (int) ( $advit_sec['card_count'] ?? 6 ) ) );
			$advit_testimonial_columns = max( 1, min( 4, (int) ( $advit_sec['columns'] ?? 3 ) ) );
			$advit_testimonial_style = sanitize_html_class( (string) ( $advit_sec['card_style'] ?? 'featured' ) );
			$advit_t_query = new WP_Query(
				array(
					'post_type'      => 'advit_testimonial',
					'posts_per_page' => $advit_testimonial_count,
					'post_status'    => 'publish',
					'meta_key'       => '_advit_testimonial_public_consent',
					'meta_value'     => '1',
					'orderby'        => 'menu_order date',
					'order'          => 'DESC',
				)
			);
			?>
			<section class="advit-section">
				<div class="advit-container">
					<div class="advit-section-head">
						<h2><?php echo esc_html( (string) $advit_sec['title'] ); ?></h2>
						<p><?php echo esc_html( (string) $advit_sec['body'] ); ?></p>
					</div>
					<?php if ( $advit_t_query->have_posts() ) : ?>
						<div class="advit-testimonial-carousel" data-advit-carousel>
							<div class="advit-testimonial-track advit-card-layout--<?php echo esc_attr( $advit_testimonial_style ); ?>" data-advit-carousel-track style="--advit-card-columns:<?php echo esc_attr( (string) $advit_testimonial_columns ); ?>;--advit-carousel-card-width:calc((100% - <?php echo esc_attr( (string) ( 20 * ( $advit_testimonial_columns - 1 ) ) ); ?>px) / <?php echo esc_attr( (string) $advit_testimonial_columns ); ?>)">
							<?php
							while ( $advit_t_query->have_posts() ) :
								$advit_t_query->the_post();
								$advit_score   = (string) get_post_meta( get_the_ID(), '_advit_testimonial_score', true );
								$advit_course  = (string) get_post_meta( get_the_ID(), '_advit_testimonial_course', true );
								$advit_country = (string) get_post_meta( get_the_ID(), '_advit_testimonial_country', true );
								?>
								<article class="advit-card advit-testimonial-card">
									<?php if ( has_post_thumbnail() ) : ?>
										<div class="advit-testimonial-image"><?php the_post_thumbnail( 'thumbnail', array( 'loading' => 'lazy', 'decoding' => 'async' ) ); ?></div>
									<?php endif; ?>
									<div>
										<?php if ( '' !== $advit_score ) : ?>
											<span class="advit-card-tag"><?php echo esc_html( $advit_score ); ?></span>
										<?php endif; ?>
										<div style="margin-top:12px;color:var(--advit-muted);"><?php the_excerpt(); ?></div>
									</div>
									<div>
										<strong><?php the_title(); ?></strong>
										<?php if ( '' !== $advit_course || '' !== $advit_country ) : ?>
											<div style="font-size:0.84rem;color:var(--advit-muted);">
												<?php echo esc_html( trim( $advit_course . ( '' !== $advit_country ? ' • ' . $advit_country : '' ) ) ); ?>
											</div>
										<?php endif; ?>
									</div>
								</article>
								<?php
							endwhile;
							wp_reset_postdata();
							?>
							</div>
							<?php if ( (int) $advit_t_query->post_count > 1 ) : ?>
								<div class="advit-carousel-controls">
									<button type="button" class="advit-carousel-button" data-advit-carousel-prev aria-label="<?php esc_attr_e( 'Previous testimonials', 'advit-theme' ); ?>">←</button>
									<div class="advit-carousel-dots" data-advit-carousel-dots></div>
									<button type="button" class="advit-carousel-button" data-advit-carousel-next aria-label="<?php esc_attr_e( 'Next testimonials', 'advit-theme' ); ?>">→</button>
								</div>
							<?php endif; ?>
						</div>
					<?php else : ?>
						<div class="advit-card">
							<p style="margin:0;color:var(--advit-muted);"><?php esc_html_e( 'Student testimonials added under ADVIT EMS → Testimonials will appear here automatically.', 'advit-theme' ); ?></p>
						</div>
					<?php endif; ?>
					<?php if ( ! empty( $advit_sec['button_label'] ) ) : ?>
						<p style="margin-top:22px;">
							<a class="advit-btn advit-btn-outline advit-btn-sm" href="<?php echo esc_url( advit_theme_resolve_url( (string) ( $advit_sec['button_url'] ?? '/testimonials/' ) ) ); ?>">
								<?php echo esc_html( (string) $advit_sec['button_label'] ); ?>
							</a>
						</p>
					<?php endif; ?>
				</div>
			</section>
			<?php
			break;

		case 'faq':
			$advit_faqs = isset( $advit_sec['items'] ) && is_array( $advit_sec['items'] ) ? $advit_sec['items'] : array();
			?>
			<section class="advit-section advit-section-alt">
				<div class="advit-container">
					<div class="advit-section-head">
						<h2><?php echo esc_html( (string) $advit_sec['title'] ); ?></h2>
						<p><?php echo esc_html( (string) $advit_sec['body'] ); ?></p>
					</div>
					<div class="advit-faq-list">
						<?php foreach ( $advit_faqs as $advit_fi => $advit_faq ) : ?>
							<div class="advit-faq-item">
								<button type="button" class="advit-faq-btn" aria-expanded="<?php echo 0 === $advit_fi ? 'true' : 'false'; ?>">
									<span><?php echo esc_html( (string) ( $advit_faq['question'] ?? '' ) ); ?></span>
									<span aria-hidden="true">+</span>
								</button>
								<div class="advit-faq-panel" <?php echo 0 === $advit_fi ? '' : 'hidden'; ?>>
									<?php echo esc_html( (string) ( $advit_faq['answer'] ?? '' ) ); ?>
								</div>
							</div>
						<?php endforeach; ?>
					</div>
				</div>
			</section>
			<?php
			break;

		case 'final_cta':
			?>
			<section class="advit-section">
				<div class="advit-container">
					<div class="advit-cta-band">
						<div>
							<h2><?php echo esc_html( (string) $advit_sec['title'] ); ?></h2>
							<p><?php echo esc_html( (string) $advit_sec['body'] ); ?></p>
						</div>
						<?php if ( ! empty( $advit_sec['button_label'] ) ) : ?>
							<a class="advit-btn advit-btn-primary" href="<?php echo esc_url( advit_theme_resolve_url( (string) ( $advit_sec['button_url'] ?? '/online-admission/' ) ) ); ?>">
								<?php echo esc_html( (string) $advit_sec['button_label'] ); ?>
							</a>
						<?php endif; ?>
					</div>
				</div>
			</section>
			<?php
			break;
	endswitch;
endforeach;
?>

<?php
get_footer();
