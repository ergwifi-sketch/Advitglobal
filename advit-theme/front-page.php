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
$advit_globe_mobile_position = in_array( (string) ( $advit_hero['globe_mobile_position'] ?? '' ), array( 'top-left', 'top-right', 'bottom-left', 'bottom-right' ), true ) ? (string) $advit_hero['globe_mobile_position'] : 'top-right';
$advit_skill_card_desktop_enabled  = ! empty( $advit_hero['skill_card_desktop_enabled'] );
$advit_skill_card_mobile_enabled   = ! empty( $advit_hero['skill_card_mobile_enabled'] );
$advit_hero_ad_image_id = (int) ( $advit_hero['ad_image_id'] ?? 0 );
$advit_hero_ad_image_url = $advit_hero_ad_image_id > 0 ? wp_get_attachment_image_url( $advit_hero_ad_image_id, 'large' ) : '';
if ( ! is_string( $advit_hero_ad_image_url ) || '' === $advit_hero_ad_image_url ) {
	$advit_hero_ad_fallback_url = $advit_hero_ad_image_id > 0 ? wp_get_attachment_url( $advit_hero_ad_image_id ) : false;
	$advit_hero_ad_image_url = is_string( $advit_hero_ad_fallback_url ) ? $advit_hero_ad_fallback_url : '';
}
$advit_hero_ad_url = (string) ( $advit_hero['ad_url'] ?? '' );
$advit_hero_ad_label = (string) ( $advit_hero['ad_label'] ?? '' );
$advit_hero_image_id = (int) ( $advit_hero['hero_image_id'] ?? 0 );
$advit_hero_video_id = (int) ( $advit_hero['hero_video_id'] ?? 0 );
$advit_sections     = advit_theme_get_home_sections_data();
$advit_course_settings = $advit_sections['course_cards'] ?? array();
$advit_package_count = max( 1, min( 12, (int) ( $advit_course_settings['pte_package_count'] ?? 4 ) ) );
$advit_package_columns = max( 1, min( 4, (int) ( $advit_course_settings['pte_package_columns'] ?? 2 ) ) );
$advit_package_style = sanitize_html_class( (string) ( $advit_course_settings['pte_package_card_style'] ?? $advit_course_settings['card_style'] ?? 'standard' ) );
$advit_package_show_image = ! empty( $advit_course_settings['pte_package_show_image'] ?? true );
$advit_package_show_title = ! empty( $advit_course_settings['pte_package_show_title'] ?? true );
$advit_package_show_meta = ! empty( $advit_course_settings['pte_package_show_meta'] ?? true );
$advit_package_show_description = ! empty( $advit_course_settings['pte_package_show_description'] ?? true );
$advit_package_show_details = ! empty( $advit_course_settings['pte_package_show_details'] ?? true );
$advit_package_show_price = ! empty( $advit_course_settings['pte_package_show_price'] ?? true );
$advit_package_show_button = ! empty( $advit_course_settings['pte_package_show_button'] ?? true );
$advit_package_kicker = (string) ( $advit_course_settings['pte_package_kicker'] ?? 'ADVIT SPECIALTY' );
$advit_package_title = (string) ( $advit_course_settings['pte_package_title'] ?? 'PTE preparation packages' );
$advit_package_body = (string) ( $advit_course_settings['pte_package_body'] ?? '' );
$advit_pte_promo_enabled = ! empty( $advit_course_settings['pte_promo_enabled'] );
$advit_pte_promo_slides = is_array( $advit_course_settings['pte_promo_slides'] ?? null ) ? $advit_course_settings['pte_promo_slides'] : array();
$advit_campaign_end_at = trim( (string) ( $advit_hero['campaign_ends_at'] ?? '' ) );
$advit_campaign_end_date = '' !== $advit_campaign_end_at ? DateTimeImmutable::createFromFormat( 'Y-m-d\TH:i', $advit_campaign_end_at, wp_timezone() ) : false;
$advit_campaign_end_date = $advit_campaign_end_date instanceof DateTimeImmutable && $advit_campaign_end_date->format( 'Y-m-d\TH:i' ) === $advit_campaign_end_at ? $advit_campaign_end_date : false;
$advit_schedule_timezone = new DateTimeZone( 'Asia/Kathmandu' );
$advit_upcoming_class = advit_theme_get_next_class_schedule();
$advit_countdown_date = null !== $advit_upcoming_class ? $advit_upcoming_class['start'] : $advit_campaign_end_date;
$advit_campaign_end_iso = $advit_countdown_date instanceof DateTimeImmutable ? $advit_countdown_date->format( DATE_ATOM ) : '';
$advit_campaign_remaining = $advit_countdown_date instanceof DateTimeImmutable ? max( 0, $advit_countdown_date->getTimestamp() - time() ) : 0;
$advit_campaign_expired = $advit_countdown_date instanceof DateTimeImmutable && 0 === $advit_campaign_remaining;
$advit_campaign_days = (int) floor( $advit_campaign_remaining / DAY_IN_SECONDS );
$advit_campaign_hours = (int) floor( ( $advit_campaign_remaining % DAY_IN_SECONDS ) / HOUR_IN_SECONDS );
$advit_campaign_minutes = (int) floor( ( $advit_campaign_remaining % HOUR_IN_SECONDS ) / MINUTE_IN_SECONDS );
$advit_campaign_seconds = (int) ( $advit_campaign_remaining % MINUTE_IN_SECONDS );
$advit_destinations = array();
if ( ! empty( $advit_hero['destinations'] ) && is_array( $advit_hero['destinations'] ) ) {
	foreach ( $advit_hero['destinations'] as $advit_dest ) {
		if ( ! empty( $advit_dest['enabled'] ) && ! empty( $advit_dest['country'] ) ) {
			$advit_destinations[] = $advit_dest;
		}
	}
}
?>

<?php if ( ! empty( $advit_hero['campaign_enabled'] ) ) : ?>
	<section class="advit-campaign" style="--advit-campaign-bg:<?php echo esc_attr( sanitize_hex_color( (string) ( $advit_hero['campaign_background_color'] ?? '#0a1f44' ) ) ?: '#0a1f44' ); ?>;--advit-campaign-accent:<?php echo esc_attr( sanitize_hex_color( (string) ( $advit_hero['campaign_accent_color'] ?? '#e7c56e' ) ) ?: '#e7c56e' ); ?>">
		<?php if ( ! empty( $advit_hero['campaign_ticker_enabled'] ) && '' !== trim( (string) ( $advit_hero['campaign_ticker'] ?? '' ) ) ) : ?>
			<div class="advit-campaign-ticker<?php echo empty( $advit_hero['campaign_ticker_scrolling'] ) ? ' is-static' : ''; ?>" aria-label="<?php esc_attr_e( 'Homepage announcement', 'advit-theme' ); ?>" data-show-desktop="<?php echo ! empty( $advit_hero['campaign_ticker_show_desktop'] ) ? '1' : '0'; ?>" data-show-tablet="<?php echo ! empty( $advit_hero['campaign_ticker_show_tablet'] ) ? '1' : '0'; ?>" data-show-mobile="<?php echo ! empty( $advit_hero['campaign_ticker_show_mobile'] ) ? '1' : '0'; ?>" style="--advit-campaign-ticker-bg:<?php echo esc_attr( sanitize_hex_color( (string) ( $advit_hero['campaign_ticker_background_color'] ?? '#071a37' ) ) ?: '#071a37' ); ?>;--advit-campaign-ticker-text:<?php echo esc_attr( sanitize_hex_color( (string) ( $advit_hero['campaign_ticker_text_color'] ?? '#e7c56e' ) ) ?: '#e7c56e' ); ?>;--advit-campaign-ticker-size:<?php echo esc_attr( (string) ( $advit_hero['campaign_ticker_font_size'] ?? 13 ) ); ?>px">
				<div class="advit-campaign-ticker-track<?php echo empty( $advit_hero['campaign_ticker_scrolling'] ) ? ' advit-campaign-ticker-track--static' : ''; ?>">
					<span><?php echo esc_html( (string) $advit_hero['campaign_ticker'] ); ?></span>
					<?php if ( ! empty( $advit_hero['campaign_ticker_scrolling'] ) ) : ?><span aria-hidden="true"><?php echo esc_html( (string) $advit_hero['campaign_ticker'] ); ?></span><?php endif; ?>
				</div>
			</div>
		<?php endif; ?>
		<div class="advit-container advit-campaign-inner">
			<div class="advit-campaign-copy">
				<?php if ( ! empty( $advit_hero['campaign_eyebrow'] ) ) : ?><span class="advit-campaign-eyebrow"><?php echo esc_html( (string) $advit_hero['campaign_eyebrow'] ); ?></span><?php endif; ?>
				<?php if ( ! empty( $advit_hero['campaign_title'] ) ) : ?><h2><?php echo esc_html( (string) $advit_hero['campaign_title'] ); ?></h2><?php endif; ?>
				<?php if ( ! empty( $advit_hero['campaign_body'] ) ) : ?><p><?php echo esc_html( (string) $advit_hero['campaign_body'] ); ?></p><?php endif; ?>
				<?php if ( ! empty( $advit_hero['campaign_button_label'] ) ) : ?>
					<a class="advit-btn advit-campaign-button" href="<?php echo esc_url( advit_theme_resolve_url( (string) ( $advit_hero['campaign_button_url'] ?? '/pte-preparation/' ) ) ); ?>"><?php echo esc_html( (string) $advit_hero['campaign_button_label'] ); ?></a>
				<?php endif; ?>
			</div>
			<?php if ( ! empty( $advit_hero['campaign_discount_label'] ) || ! empty( $advit_hero['campaign_coupon_code'] ) || '' !== $advit_campaign_end_iso ) : ?>
				<aside class="advit-campaign-offer" aria-label="<?php esc_attr_e( 'Campaign information', 'advit-theme' ); ?>">
					<?php if ( ! empty( $advit_hero['campaign_discount_label'] ) ) : ?><strong class="advit-campaign-offer-label"><?php echo esc_html( (string) $advit_hero['campaign_discount_label'] ); ?></strong><?php endif; ?>
					<?php if ( is_array( $advit_upcoming_class ) ) : ?>
						<strong class="advit-campaign-class-title"><?php echo esc_html( '' !== $advit_upcoming_class['title'] ? $advit_upcoming_class['title'] : sprintf( __( 'New %s class', 'advit-theme' ), $advit_upcoming_class['course'] ) ); ?></strong>
						<p class="advit-campaign-class-details">
							<?php echo esc_html( $advit_upcoming_class['course'] . ' · ' . $advit_upcoming_class['mode'] ); ?><br />
							<?php echo esc_html( wp_date( 'l, F j', $advit_upcoming_class['start']->getTimestamp(), $advit_schedule_timezone ) ); ?>
							· <strong class="advit-campaign-class-time"><?php echo esc_html( wp_date( 'g:i A', $advit_upcoming_class['start']->getTimestamp(), $advit_schedule_timezone ) ); ?></strong>
							(<?php esc_html_e( 'Nepal time', 'advit-theme' ); ?>)
						</p>
					<?php endif; ?>
					<?php if ( ! empty( $advit_hero['campaign_coupon_code'] ) ) : ?>
						<div class="advit-campaign-coupon">
							<span><?php esc_html_e( 'Coupon code', 'advit-theme' ); ?></span>
							<strong><?php echo esc_html( (string) $advit_hero['campaign_coupon_code'] ); ?></strong>
						</div>
					<?php endif; ?>
					<?php if ( '' !== $advit_campaign_end_iso ) : ?>
						<div class="advit-campaign-countdown" data-advit-countdown="<?php echo esc_attr( $advit_campaign_end_iso ); ?>">
							<span><?php esc_html_e( 'Time remaining', 'advit-theme' ); ?></span>
							<div class="advit-campaign-countdown-units" <?php echo $advit_campaign_expired ? 'hidden' : ''; ?>>
								<strong><span data-countdown-days><?php echo esc_html( (string) $advit_campaign_days ); ?></span><small><?php esc_html_e( 'days', 'advit-theme' ); ?></small></strong>
								<strong><span data-countdown-hours><?php echo esc_html( str_pad( (string) $advit_campaign_hours, 2, '0', STR_PAD_LEFT ) ); ?></span><small><?php esc_html_e( 'hrs', 'advit-theme' ); ?></small></strong>
								<strong><span data-countdown-minutes><?php echo esc_html( str_pad( (string) $advit_campaign_minutes, 2, '0', STR_PAD_LEFT ) ); ?></span><small><?php esc_html_e( 'min', 'advit-theme' ); ?></small></strong>
								<strong><span data-countdown-seconds><?php echo esc_html( str_pad( (string) $advit_campaign_seconds, 2, '0', STR_PAD_LEFT ) ); ?></span><small><?php esc_html_e( 'sec', 'advit-theme' ); ?></small></strong>
							</div>
							<p data-countdown-expired <?php echo $advit_campaign_expired ? '' : 'hidden'; ?>><?php esc_html_e( 'This campaign period has ended. Contact ADVIT for current information.', 'advit-theme' ); ?></p>
						</div>
					<?php endif; ?>
				</aside>
			<?php endif; ?>
		</div>
	</section>
<?php endif; ?>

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
			get_template_part( 'template-parts/hero-realistic-world', null, array( 'hero_image_id' => $advit_hero_image_id, 'hero_video_id' => $advit_hero_video_id, 'globe_mobile_position' => $advit_globe_mobile_position ) );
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
ob_start();
?>
<?php if ( $advit_pte_packages->have_posts() || ( $advit_pte_promo_enabled && ! empty( $advit_pte_promo_slides ) ) ) : ?>
	<section class="advit-section advit-section-alt advit-pte-packages" id="pte-packages">
		<div class="advit-container">
			<?php
			$advit_promo_show_desktop = ! empty( $advit_course_settings['pte_promo_show_desktop'] );
			$advit_promo_show_tablet = ! empty( $advit_course_settings['pte_promo_show_tablet'] );
			$advit_promo_show_mobile = ! empty( $advit_course_settings['pte_promo_show_mobile'] );
			$advit_promo_width = max( 30, min( 100, (int) ( $advit_course_settings['pte_promo_width'] ?? 100 ) ) );
			$advit_promo_height = max( 120, min( 720, (int) ( $advit_course_settings['pte_promo_height'] ?? 320 ) ) );
			$advit_promo_valid_slides = array();
			foreach ( $advit_pte_promo_slides as $advit_promo_slide ) {
				if ( ! is_array( $advit_promo_slide ) ) {
					continue;
				}
				$advit_media_type = (string) ( $advit_promo_slide['media_type'] ?? 'image' );
				$advit_attachment_id = 'video' === $advit_media_type ? (int) ( $advit_promo_slide['video_id'] ?? 0 ) : (int) ( $advit_promo_slide['image_id'] ?? 0 );
				$advit_media_url = 'video' === $advit_media_type ? wp_get_attachment_url( $advit_attachment_id ) : wp_get_attachment_image_url( $advit_attachment_id, 'large' );
				if ( $advit_attachment_id > 0 && is_string( $advit_media_url ) && '' !== $advit_media_url ) {
					$advit_promo_valid_slides[] = $advit_promo_slide;
				}
			}
			?>
			<?php if ( $advit_pte_promo_enabled && ! empty( $advit_promo_valid_slides ) ) : ?>
				<div class="advit-pte-promo<?php echo $advit_promo_show_desktop ? '' : ' is-hidden-desktop'; ?><?php echo $advit_promo_show_tablet ? '' : ' is-hidden-tablet'; ?><?php echo $advit_promo_show_mobile ? '' : ' is-hidden-mobile'; ?>" data-advit-promo-carousel role="region" style="--advit-promo-width:<?php echo esc_attr( (string) $advit_promo_width ); ?>%;--advit-promo-height:<?php echo esc_attr( (string) $advit_promo_height ); ?>px" aria-label="<?php esc_attr_e( 'PTE class promotion', 'advit-theme' ); ?>">
					<div class="advit-pte-promo-track" data-advit-promo-track>
						<?php foreach ( $advit_promo_valid_slides as $advit_promo_index => $advit_promo_slide ) : ?>
							<?php
							$advit_promo_type = (string) ( $advit_promo_slide['media_type'] ?? 'image' );
							$advit_promo_attachment_id = 'video' === $advit_promo_type ? (int) ( $advit_promo_slide['video_id'] ?? 0 ) : (int) ( $advit_promo_slide['image_id'] ?? 0 );
							$advit_promo_caption = trim( (string) ( $advit_promo_slide['caption'] ?? '' ) );
							$advit_promo_alt = trim( (string) ( $advit_promo_slide['alt'] ?? '' ) );
							$advit_promo_cta_label = trim( (string) ( $advit_promo_slide['cta_label'] ?? '' ) );
							$advit_promo_cta_url = trim( (string) ( $advit_promo_slide['cta_url'] ?? '' ) );
							$advit_promo_whatsapp = preg_replace( '/[^0-9]/', '', (string) ( $advit_promo_slide['whatsapp_number'] ?? '' ) );
							if ( '' !== $advit_promo_whatsapp ) {
								$advit_promo_cta_url = 'https://wa.me/' . $advit_promo_whatsapp . '?text=' . rawurlencode( '' !== $advit_promo_caption ? $advit_promo_caption : 'I am interested in your program.' );
							}
							?>
							<div class="advit-pte-promo-slide<?php echo 0 === $advit_promo_index ? ' is-active' : ''; ?>" data-advit-promo-slide <?php echo 0 === $advit_promo_index ? '' : 'hidden'; ?>>
								<?php if ( 'video' === $advit_promo_type ) : ?>
									<?php $advit_promo_video_url = wp_get_attachment_url( $advit_promo_attachment_id ); ?>
									<?php if ( is_string( $advit_promo_video_url ) && '' !== $advit_promo_video_url ) : ?>
										<?php
										$advit_promo_poster_id = (int) ( $advit_promo_slide['image_id'] ?? 0 );
										$advit_promo_poster_url = $advit_promo_poster_id > 0 && wp_attachment_is_image( $advit_promo_poster_id )
											? (string) wp_get_attachment_image_url( $advit_promo_poster_id, 'large' )
											: '';
										if ( '' === $advit_promo_poster_url && $advit_promo_poster_id > 0 && wp_attachment_is_image( $advit_promo_poster_id ) ) {
											$advit_promo_poster_url = (string) wp_get_attachment_url( $advit_promo_poster_id );
										}
										?>
										<video src="<?php echo esc_url( $advit_promo_video_url ); ?>"<?php echo '' !== $advit_promo_poster_url ? ' poster="' . esc_url( $advit_promo_poster_url ) . '"' : ''; ?> controls muted playsinline preload="none" aria-label="<?php echo esc_attr( '' !== $advit_promo_alt ? $advit_promo_alt : $advit_promo_caption ); ?>"></video>
									<?php endif; ?>
								<?php else : ?>
									<?php echo wp_get_attachment_image( $advit_promo_attachment_id, 'large', false, array( 'class' => 'advit-pte-promo-image', 'alt' => $advit_promo_alt, 'loading' => 'lazy', 'decoding' => 'async', 'sizes' => '(max-width: 700px) 100vw, 1100px' ) ); ?>
								<?php endif; ?>
								<?php if ( '' !== $advit_promo_caption ) : ?><p class="advit-pte-promo-caption"><?php echo esc_html( $advit_promo_caption ); ?></p><?php endif; ?>
								<?php if ( '' !== $advit_promo_cta_label && '' !== $advit_promo_cta_url ) : ?>
									<a class="advit-pte-promo-cta" href="<?php echo esc_url( $advit_promo_cta_url ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $advit_promo_cta_label ); ?></a>
								<?php endif; ?>
							</div>
						<?php endforeach; ?>
					</div>
					<?php if ( count( $advit_promo_valid_slides ) > 1 ) : ?>
						<div class="advit-pte-promo-controls">
							<button type="button" class="advit-pte-promo-control" data-advit-promo-prev aria-label="<?php esc_attr_e( 'Previous promotion slide', 'advit-theme' ); ?>">&#8592;</button>
							<div class="advit-pte-promo-dots" data-advit-promo-dots aria-label="<?php esc_attr_e( 'Choose a promotion slide', 'advit-theme' ); ?>"></div>
							<button type="button" class="advit-pte-promo-control" data-advit-promo-next aria-label="<?php esc_attr_e( 'Next promotion slide', 'advit-theme' ); ?>">&#8594;</button>
						</div>
					<?php endif; ?>
				</div>
			<?php endif; ?>
			<?php advit_theme_render_home_section_heading( (array) ( $advit_course_settings['pte_heading_design'] ?? array() ), $advit_package_title, $advit_package_body, $advit_package_kicker ); ?>
			<?php if ( $advit_pte_packages->have_posts() ) : ?>
				<div class="advit-package-grid advit-card-layout advit-card-layout--<?php echo esc_attr( $advit_package_style ); ?>" style="--advit-card-columns:<?php echo esc_attr( (string) $advit_package_columns ); ?>">
				<?php
				while ( $advit_pte_packages->have_posts() ) :
					$advit_pte_packages->the_post();
					$advit_duration = (string) get_post_meta( get_the_ID(), '_advit_package_duration', true );
					$advit_mode = (string) get_post_meta( get_the_ID(), '_advit_package_mode', true );
					$advit_fee = trim( (string) get_post_meta( get_the_ID(), '_advit_package_fee', true ) );
					$advit_badge = (string) get_post_meta( get_the_ID(), '_advit_package_badge', true );
					$advit_features = preg_split( '/\r\n|\r|\n/', (string) get_post_meta( get_the_ID(), '_advit_package_features', true ), -1, PREG_SPLIT_NO_EMPTY );
					$advit_focus = trim( (string) get_post_meta( get_the_ID(), '_advit_package_focus', true ) );
					$advit_ideal_for = trim( (string) get_post_meta( get_the_ID(), '_advit_package_ideal_for', true ) );
					$advit_sessions = preg_split( '/\r\n|\r|\n/', (string) get_post_meta( get_the_ID(), '_advit_package_sessions', true ), -1, PREG_SPLIT_NO_EMPTY );
					$advit_package_content = trim( (string) get_the_content() );
					$advit_has_details = '' !== $advit_package_content || '' !== $advit_focus || '' !== $advit_ideal_for || ! empty( $advit_sessions ) || ! empty( $advit_features );
					$advit_package_url = advit_theme_get_package_cta_url( get_the_ID() );
					$advit_package_cta_color = sanitize_hex_color( (string) get_post_meta( get_the_ID(), '_advit_package_cta_color', true ) ) ?: '#956b00';
					?>
					<article id="advit-package-<?php echo esc_attr( (string) get_the_ID() ); ?>" class="advit-package-card">
						<?php if ( $advit_package_show_image && has_post_thumbnail() ) : ?>
							<div class="advit-package-image"><?php the_post_thumbnail( 'large', array( 'loading' => 'lazy', 'decoding' => 'async' ) ); ?></div>
						<?php endif; ?>
						<?php if ( '' !== $advit_badge ) : ?><span class="advit-card-tag"><?php echo esc_html( $advit_badge ); ?></span><?php endif; ?>
						<?php if ( $advit_package_show_title ) : ?><h3><?php the_title(); ?></h3><?php endif; ?>
						<?php if ( $advit_package_show_meta ) : ?><div class="advit-package-meta">
							<?php if ( '' !== $advit_duration ) : ?><span><strong><?php esc_html_e( 'Duration:', 'advit-theme' ); ?></strong> <?php echo esc_html( $advit_duration ); ?></span><?php endif; ?>
							<?php if ( '' !== $advit_mode ) : ?><span><?php echo esc_html( $advit_mode ); ?></span><?php endif; ?>
						</div><?php endif; ?>
						<?php if ( $advit_package_show_description ) : ?><div class="advit-package-description"><?php the_excerpt(); ?></div><?php endif; ?>
						<?php if ( $advit_package_show_details && $advit_has_details ) : ?>
							<details class="advit-package-details">
								<summary><?php esc_html_e( 'View more details', 'advit-theme' ); ?></summary>
								<div class="advit-package-details-content">
									<?php if ( '' !== $advit_package_content ) : ?><div class="advit-package-long-description"><?php the_content(); ?></div><?php endif; ?>
									<?php if ( '' !== $advit_focus ) : ?><p><strong><?php esc_html_e( 'Focus:', 'advit-theme' ); ?></strong> <?php echo esc_html( $advit_focus ); ?></p><?php endif; ?>
									<?php if ( '' !== $advit_ideal_for ) : ?><p><strong><?php esc_html_e( 'Ideal for:', 'advit-theme' ); ?></strong> <?php echo esc_html( $advit_ideal_for ); ?></p><?php endif; ?>
									<?php if ( ! empty( $advit_sessions ) ) : ?><h4><?php esc_html_e( 'Upcoming sessions', 'advit-theme' ); ?></h4><ul class="advit-package-feature-list"><?php foreach ( $advit_sessions as $advit_session ) : ?><li><?php echo esc_html( $advit_session ); ?></li><?php endforeach; ?></ul><?php endif; ?>
									<?php if ( ! empty( $advit_features ) ) : ?><h4><?php esc_html_e( 'What is included', 'advit-theme' ); ?></h4><ul class="advit-package-feature-list"><?php foreach ( $advit_features as $advit_feature ) : ?><li><?php echo esc_html( $advit_feature ); ?></li><?php endforeach; ?></ul><?php endif; ?>
								</div>
							</details>
						<?php endif; ?>
						<?php if ( $advit_package_show_price && '' !== $advit_fee ) : ?><strong class="advit-package-fee advit-package-price-badge"><?php echo esc_html( $advit_fee ); ?></strong><?php endif; ?>
						<div class="advit-package-card-actions">
							<?php if ( $advit_package_show_button ) : ?><a class="advit-btn advit-btn-primary" style="--advit-package-cta-color: <?php echo esc_attr( $advit_package_cta_color ); ?>" href="<?php echo esc_url( $advit_package_url ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( (string) get_post_meta( get_the_ID(), '_advit_package_cta_label', true ) ?: __( 'Ask about this package', 'advit-theme' ) ); ?></a><?php endif; ?>
							<?php advit_theme_render_package_share_button( get_the_ID() ); ?>
							<span class="advit-package-share-status" data-advit-package-share-status aria-live="polite"></span>
						</div>
					</article>
				<?php endwhile; ?>
				</div>
				<?php wp_reset_postdata(); ?>
			<?php endif; ?>
		</div>
	</section>
<?php endif; ?>

<?php
$advit_pte_packages_html = (string) ob_get_clean();
foreach ( $advit_sections as $advit_sec_key => $advit_sec ) :
	if ( empty( $advit_sec['enabled'] ) ) {
		continue;
	}
	switch ( $advit_sec_key ) :
		case 'pte_packages':
			echo $advit_pte_packages_html;
			break;
		case 'statistics':
			$advit_google_rating = (string) ( $advit_sec['google_rating'] ?? '99%' );
			$advit_google_label = (string) ( $advit_sec['google_rating_label'] ?? '5★ GOOGLE RATINGS' );
			$advit_instructors = (string) ( $advit_sec['instructors_value'] ?? '90/90' );
			$advit_instructors_label = (string) ( $advit_sec['instructors_label'] ?? 'INSTRUCTORS' );
			$advit_students = 'manual' === (string) ( $advit_sec['students_source'] ?? 'automatic' )
				? max( 0, (int) ( $advit_sec['students_manual_value'] ?? 5000 ) )
				: ( class_exists( 'Advit_Students' ) ? Advit_Students::get_public_enrolled_count() : 0 );
			$advit_students_label = (string) ( $advit_sec['students_label'] ?? 'STUDENTS' );
			?>
			<section class="advit-statistics-strip" aria-label="<?php esc_attr_e( 'ADVIT statistics', 'advit-theme' ); ?>">
				<div class="advit-container advit-statistics-grid">
					<?php if ( ! empty( $advit_sec['google_rating_enabled'] ) ) : ?>
						<div class="advit-statistic">
							<span class="advit-statistic-icon" aria-hidden="true">
								<svg viewBox="0 0 24 24"><path d="M4 5h12v10H9l-3 3v-3H4V5Zm14 4h2v8h-3l-2 2v-2h-5v-2h8V9ZM7 7h2v2H7V7Zm4 0h3v2h-3V7Z"/></svg>
							</span>
							<div><strong><?php echo esc_html( $advit_google_rating ); ?></strong><span><?php echo esc_html( $advit_google_label ); ?></span></div>
						</div>
					<?php endif; ?>
					<?php if ( ! empty( $advit_sec['instructors_enabled'] ) ) : ?>
						<div class="advit-statistic">
							<span class="advit-statistic-icon" aria-hidden="true">
								<svg viewBox="0 0 24 24"><path d="M3 5h15v9H8l-3 3v-3H3V5Zm2 2v7h3v1.2l1.2-1.2H16V7H5Zm16-3v12h-2V6H9V4h14Z"/></svg>
							</span>
							<div><strong><?php echo esc_html( $advit_instructors ); ?></strong><span><?php echo esc_html( $advit_instructors_label ); ?></span></div>
						</div>
					<?php endif; ?>
					<?php if ( ! empty( $advit_sec['students_enabled'] ) ) : ?>
						<div class="advit-statistic">
							<span class="advit-statistic-icon" aria-hidden="true">
								<svg viewBox="0 0 24 24"><path d="M8 11a4 4 0 1 1 0-8 4 4 0 0 1 0 8Zm8 1a3 3 0 1 1 0-6 3 3 0 0 1 0 6ZM2 19c0-4 2-6 6-6s6 2 6 6v2H2v-2Zm10 0c0-2.7.8-4.7 2.4-5.8 1-.7 2.2-1.1 3.6-1.1 3.3 0 5 2 5 5v3h-11v-1Z"/></svg>
							</span>
							<div><strong><?php echo esc_html( number_format_i18n( $advit_students ) . '+' ); ?></strong><span><?php echo esc_html( $advit_students_label ); ?></span></div>
						</div>
					<?php endif; ?>
				</div>
			</section>
			<?php
			break;

		case 'band_estimator':
			?>
			<section class="advit-section advit-section-alt" id="band-estimator">
				<div class="advit-container">
					<?php advit_theme_render_home_section_heading( (array) ( $advit_sec['heading_design'] ?? array() ), (string) $advit_sec['title'], (string) $advit_sec['body'] ); ?>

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
					<?php advit_theme_render_home_section_heading( (array) ( $advit_sec['heading_design'] ?? array() ), (string) $advit_sec['title'], (string) $advit_sec['body'] ); ?>
					<?php
					$advit_course_count = max( 1, min( 12, (int) ( $advit_sec['card_count'] ?? 8 ) ) );
					$advit_course_columns = max( 1, min( 4, (int) ( $advit_sec['columns'] ?? 3 ) ) );
					$advit_course_style = sanitize_html_class( (string) ( $advit_sec['card_style'] ?? 'standard' ) );
					$advit_courses = array(
						array( 'key' => 'pte', 'tag' => 'PTE SPECIALIST', 'url' => '/pte-preparation/' ),
						array( 'key' => 'ielts', 'tag' => 'IELTS ACADEMIC & GENERAL', 'url' => '/ielts-preparation/' ),
						array( 'key' => 'duolingo', 'tag' => 'DUOLINGO ENGLISH TEST', 'url' => '/duolingo-preparation/' ),
						array( 'key' => 'education_consulting', 'tag' => 'EDUCATION CONSULTING', 'url' => '/education-consulting/' ),
						array( 'key' => 'other_courses', 'tag' => 'OTHER & ONLINE PROGRAMS', 'url' => '/other-courses/' ),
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
							<details class="advit-card advit-card-layout__item advit-program-card<?php echo $advit_card_image > 0 ? ' advit-program-card--has-image' : ''; ?>">
								<summary class="advit-program-card-summary">
									<h3><?php echo esc_html( (string) ( $advit_course_page['title'] ?? '' ) ); ?></h3>
									<span class="advit-program-card-toggle" aria-hidden="true">+</span>
								</summary>
								<div class="advit-program-card-details">
									<?php if ( $advit_card_image > 0 ) : ?>
										<div class="advit-program-image"><?php echo wp_get_attachment_image( $advit_card_image, 'large', false, array( 'loading' => 'lazy', 'decoding' => 'async' ) ); ?></div>
									<?php endif; ?>
									<div class="advit-program-card-content">
										<span class="advit-card-tag"><?php echo esc_html( $advit_c['tag'] ); ?></span>
										<p><?php echo esc_html( (string) ( $advit_course_page['intro'] ?? '' ) ); ?></p>
									</div>
								</div>
								<a class="advit-btn advit-btn-outline advit-btn-sm advit-program-card-action" href="<?php echo esc_url( advit_theme_resolve_url( $advit_c['url'] ) ); ?>">
									<?php esc_html_e( 'Explore Program', 'advit-theme' ); ?> →
								</a>
							</details>
						<?php endforeach; ?>
					</div>
				</div>
			</section>
			<?php
			break;

		case 'pte_resources':
			$advit_pte_categories = array_values(
				array_filter(
					get_categories( array( 'hide_empty' => true ) ),
					static function ( WP_Term $advit_term ): bool {
						return false !== stripos( (string) $advit_term->name, 'pte' ) || false !== stripos( (string) $advit_term->slug, 'pte' );
					}
				)
			);
			$advit_pte_category_ids = array_map(
				static function ( WP_Term $advit_term ): int {
					return (int) $advit_term->term_id;
				},
				$advit_pte_categories
			);
			$advit_resource_count = max( 1, min( 12, (int) ( $advit_sec['card_count'] ?? 4 ) ) );
			$advit_resource_columns = max( 1, min( 4, (int) ( $advit_sec['columns'] ?? 3 ) ) );
			$advit_resource_style = sanitize_html_class( (string) ( $advit_sec['card_style'] ?? 'standard' ) );
			$advit_resource_show_image = ! empty( $advit_sec['show_image'] ?? true );
			$advit_resource_show_category = ! empty( $advit_sec['show_category'] ?? true );
			$advit_resource_show_title = ! empty( $advit_sec['show_title'] ?? true );
			$advit_resource_show_description = ! empty( $advit_sec['show_description'] ?? true );
			$advit_resource_show_button = ! empty( $advit_sec['show_button'] ?? true );
			$advit_pte_resources = $advit_pte_category_ids
				? new WP_Query(
					array(
						'post_type'           => 'post',
						'post_status'         => 'publish',
						'posts_per_page'      => $advit_resource_count,
						'category__in'        => $advit_pte_category_ids,
						'ignore_sticky_posts' => true,
						'no_found_rows'       => true,
					)
				)
				: null;
			?>
			<?php if ( $advit_pte_resources instanceof WP_Query && $advit_pte_resources->have_posts() ) : ?>
				<section class="advit-section advit-section-alt advit-pte-resources" id="pte-learning-materials">
					<div class="advit-container">
						<?php advit_theme_render_home_section_heading( (array) ( $advit_sec['heading_design'] ?? array() ), (string) $advit_sec['title'], (string) $advit_sec['body'] ); ?>
						<?php if ( $advit_pte_categories ) : ?>
							<nav class="advit-pte-resource-categories" aria-label="<?php esc_attr_e( 'PTE resource categories', 'advit-theme' ); ?>">
								<?php foreach ( $advit_pte_categories as $advit_pte_category ) : ?>
									<a href="<?php echo esc_url( get_category_link( $advit_pte_category->term_id ) ); ?>"><?php echo esc_html( $advit_pte_category->name ); ?></a>
								<?php endforeach; ?>
							</nav>
						<?php endif; ?>
						<div class="advit-grid-configurable advit-pte-resource-grid advit-card-layout--<?php echo esc_attr( $advit_resource_style ); ?>" style="--advit-card-columns:<?php echo esc_attr( (string) $advit_resource_columns ); ?>">
							<?php
							while ( $advit_pte_resources->have_posts() ) :
								$advit_pte_resources->the_post();
								$advit_resource_category = '';
								foreach ( get_the_category() as $advit_post_category ) {
									if ( in_array( (int) $advit_post_category->term_id, $advit_pte_category_ids, true ) ) {
										$advit_resource_category = (string) $advit_post_category->name;
										break;
									}
								}
								$advit_resource_content = preg_replace( '/<\/?(?:p|h[1-6]|li|div|br)\b[^>]*>/i', ' ', get_the_content() );
								$advit_resource_excerpt = wp_trim_words( wp_strip_all_tags( (string) $advit_resource_content ), 20 );
								?>
								<article class="advit-card advit-card-layout__item advit-pte-resource-card">
									<?php if ( $advit_resource_show_image && has_post_thumbnail() ) : ?>
										<a class="advit-pte-resource-image" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true"><?php the_post_thumbnail( 'large', array( 'loading' => 'lazy', 'decoding' => 'async' ) ); ?></a>
									<?php endif; ?>
									<div class="advit-pte-resource-content">
										<?php if ( $advit_resource_show_category && '' !== $advit_resource_category ) : ?><span class="advit-card-tag"><?php echo esc_html( $advit_resource_category ); ?></span><?php endif; ?>
										<?php if ( $advit_resource_show_title ) : ?><h3><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3><?php endif; ?>
										<?php if ( $advit_resource_show_description ) : ?><p class="advit-pte-resource-excerpt"><?php echo esc_html( $advit_resource_excerpt ); ?></p><?php endif; ?>
										<?php if ( $advit_resource_show_button ) : ?><a class="advit-btn advit-btn-outline advit-btn-sm advit-pte-resource-link" href="<?php the_permalink(); ?>"><?php esc_html_e( 'Read more', 'advit-theme' ); ?> →</a><?php endif; ?>
									</div>
								</article>
							<?php endwhile; ?>
						</div>
						<?php wp_reset_postdata(); ?>
						<?php if ( ! empty( $advit_sec['button_label'] ) && ! empty( $advit_sec['button_url'] ) ) : ?>
							<p class="advit-section-action"><a class="advit-btn advit-btn-outline advit-btn-sm" href="<?php echo esc_url( advit_theme_resolve_url( (string) $advit_sec['button_url'] ) ); ?>"><?php echo esc_html( (string) $advit_sec['button_label'] ); ?></a></p>
						<?php endif; ?>
					</div>
				</section>
			<?php endif; ?>
			<?php
			break;

		case 'booking_requests':
			?>
			<section class="advit-section advit-section-alt advit-home-booking" id="pte-booking-requests">
				<div class="advit-container">
					<?php advit_theme_render_home_section_heading( (array) ( $advit_sec['heading_design'] ?? array() ), (string) $advit_sec['title'], (string) $advit_sec['body'] ); ?>
					<div class="advit-grid-2 advit-home-booking-grid">
						<?php
						if ( class_exists( 'Advit_Bookings' ) ) {
							foreach (
								array(
									array(
										'type' => 'exam_booking',
										'form_id' => 'pte-exam',
										'title' => (string) ( $advit_sec['exam_title'] ?? '' ),
										'description' => (string) ( $advit_sec['exam_body'] ?? '' ),
										'course' => (string) ( $advit_sec['course'] ?? 'PTE Academic' ),
										'button_label' => (string) ( $advit_sec['exam_button_label'] ?? '' ),
										'date_label' => (string) ( $advit_sec['exam_date_label'] ?? '' ),
										'collapsible' => true,
									),
									array(
										'type' => 'class_request',
										'form_id' => 'pte-class',
										'title' => (string) ( $advit_sec['class_title'] ?? '' ),
										'description' => (string) ( $advit_sec['class_body'] ?? '' ),
										'course' => (string) ( $advit_sec['course'] ?? 'PTE Academic' ),
										'button_label' => (string) ( $advit_sec['class_button_label'] ?? '' ),
										'date_label' => (string) ( $advit_sec['class_date_label'] ?? '' ),
										'collapsible' => true,
									),
									array(
										'type' => 'demo_session',
										'form_id' => 'pte-demo',
										'title' => (string) ( $advit_sec['demo_title'] ?? '' ),
										'description' => (string) ( $advit_sec['demo_body'] ?? '' ),
										'course' => (string) ( $advit_sec['course'] ?? 'PTE Academic' ),
										'button_label' => (string) ( $advit_sec['demo_button_label'] ?? '' ),
										'date_label' => (string) ( $advit_sec['demo_date_label'] ?? '' ),
										'collapsible' => true,
									),
									array(
										'type' => 'exam_booking',
										'form_id' => 'ielts-exam',
										'title' => (string) ( $advit_sec['ielts_exam_title'] ?? '' ),
										'description' => (string) ( $advit_sec['ielts_exam_body'] ?? '' ),
										'course' => 'IELTS',
										'button_label' => (string) ( $advit_sec['ielts_exam_button_label'] ?? '' ),
										'date_label' => (string) ( $advit_sec['ielts_exam_date_label'] ?? '' ),
										'collapsible' => true,
									),
									array(
										'type' => 'exam_booking',
										'form_id' => 'duolingo-exam',
										'title' => (string) ( $advit_sec['duolingo_exam_title'] ?? '' ),
										'description' => (string) ( $advit_sec['duolingo_exam_body'] ?? '' ),
										'course' => 'Duolingo English Test',
										'button_label' => (string) ( $advit_sec['duolingo_exam_button_label'] ?? '' ),
										'date_label' => (string) ( $advit_sec['duolingo_exam_date_label'] ?? '' ),
										'collapsible' => true,
									),
									array(
										'type' => 'mock_test',
										'form_id' => 'practice-test-dates',
										'title' => (string) ( $advit_sec['mock_test_title'] ?? '' ),
										'description' => (string) ( $advit_sec['mock_test_body'] ?? '' ),
										'collapsible' => true,
									),
								) as $advit_booking_form
							) {
								echo Advit_Bookings::render_form( $advit_booking_form );
							}
						} else {
							echo do_shortcode( '[advit_booking_request]' );
						}
						?>
					</div>
				</div>
			</section>
			<?php
			break;

		case 'teachers':
			$advit_teacher_count = max( 1, min( 12, (int) ( $advit_sec['card_count'] ?? 3 ) ) );
			$advit_teacher_columns = max( 1, min( 4, (int) ( $advit_sec['columns'] ?? 3 ) ) );
			$advit_teacher_style = sanitize_html_class( (string) ( $advit_sec['card_style'] ?? 'standard' ) );
			$advit_teacher_query = new WP_Query(
				array(
					'post_type' => 'advit_teacher',
					'post_status' => 'publish',
					'posts_per_page' => $advit_teacher_count,
					'orderby' => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
					'no_found_rows' => true,
				)
			);
			?>
			<section class="advit-section advit-teachers-section">
				<div class="advit-container">
					<?php advit_theme_render_home_section_heading( (array) ( $advit_sec['heading_design'] ?? array() ), (string) $advit_sec['title'], (string) $advit_sec['body'] ); ?>
					<?php if ( $advit_teacher_query->have_posts() ) : ?>
						<div class="advit-grid-configurable advit-teacher-grid advit-card-layout--<?php echo esc_attr( $advit_teacher_style ); ?>" style="--advit-card-columns:<?php echo esc_attr( (string) $advit_teacher_columns ); ?>">
							<?php while ( $advit_teacher_query->have_posts() ) : $advit_teacher_query->the_post(); ?>
								<?php
								$advit_teacher_demo = '1' === (string) get_post_meta( get_the_ID(), '_advit_teacher_demo', true );
								$advit_teacher_role = (string) get_post_meta( get_the_ID(), '_advit_teacher_role', true );
								$advit_teacher_specialty = (string) get_post_meta( get_the_ID(), '_advit_teacher_specialty', true );
								$advit_teacher_experience = (string) get_post_meta( get_the_ID(), '_advit_teacher_experience', true );
								$advit_teacher_credential = (string) get_post_meta( get_the_ID(), '_advit_teacher_credential', true );
								?>
								<article class="advit-card advit-teacher-card">
									<?php if ( has_post_thumbnail() ) : ?><a class="advit-teacher-photo" href="<?php the_permalink(); ?>"><?php the_post_thumbnail( 'medium_large', array( 'loading' => 'lazy', 'decoding' => 'async' ) ); ?></a><?php endif; ?>
									<div class="advit-teacher-card-content">
										<?php if ( $advit_teacher_demo ) : ?><span class="advit-card-tag advit-demo-label"><?php esc_html_e( 'DEMO PROFILE', 'advit-theme' ); ?></span><?php endif; ?>
										<h3><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
										<?php if ( '' !== $advit_teacher_role ) : ?><p class="advit-teacher-role"><?php echo esc_html( $advit_teacher_role ); ?></p><?php endif; ?>
										<?php if ( '' !== $advit_teacher_specialty ) : ?><p><?php echo esc_html( $advit_teacher_specialty ); ?></p><?php endif; ?>
										<?php if ( '' !== $advit_teacher_experience ) : ?><p><?php echo esc_html( $advit_teacher_experience ); ?></p><?php endif; ?>
										<?php if ( '' !== $advit_teacher_credential && ! $advit_teacher_demo ) : ?><p><?php echo esc_html( $advit_teacher_credential ); ?></p><?php endif; ?>
										<div class="advit-teacher-bio"><?php the_excerpt(); ?></div>
									</div>
								</article>
							<?php endwhile; ?>
						</div>
					<?php else : ?>
						<div class="advit-card"><p><?php esc_html_e( 'Add teacher profiles in ADVIT EMS → Teachers. Upload a portrait as each teacher’s featured image.', 'advit-theme' ); ?></p></div>
					<?php endif; ?>
					<?php wp_reset_postdata(); ?>
					<?php if ( ! empty( $advit_sec['button_label'] ) ) : ?><p class="advit-section-action"><a class="advit-btn advit-btn-outline advit-btn-sm" href="<?php echo esc_url( advit_theme_resolve_url( (string) $advit_sec['button_url'] ) ); ?>"><?php echo esc_html( (string) $advit_sec['button_label'] ); ?></a></p><?php endif; ?>
				</div>
			</section>
			<?php
			break;

		case 'wall_of_fame':
			$advit_wall_count = max( 1, min( 12, (int) ( $advit_sec['card_count'] ?? 3 ) ) );
			$advit_wall_columns = max( 1, min( 4, (int) ( $advit_sec['columns'] ?? 3 ) ) );
			$advit_wall_style = sanitize_html_class( (string) ( $advit_sec['card_style'] ?? 'standard' ) );
			$advit_wall_autoplay_seconds = ! empty( $advit_sec['autoplay_enabled'] )
				? max( 3, min( 30, (int) ( $advit_sec['autoplay_seconds'] ?? 5 ) ) )
				: 0;
			$advit_wall_query = new WP_Query(
				array(
					'post_type' => 'advit_testimonial',
					'post_status' => 'publish',
					'posts_per_page' => $advit_wall_count,
					'meta_query' => array(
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
							array( 'key' => '_advit_testimonial_course', 'value' => 'PTE', 'compare' => 'LIKE' ),
						),
					),
					'orderby' => array( 'menu_order' => 'ASC', 'date' => 'DESC' ),
					'no_found_rows' => true,
				)
			);
			?>
			<section class="advit-section advit-section-alt advit-wall-section">
				<div class="advit-container">
					<?php advit_theme_render_home_section_heading( (array) ( $advit_sec['heading_design'] ?? array() ), (string) $advit_sec['title'], (string) $advit_sec['body'], __( 'LEARNER ACHIEVEMENTS', 'advit-theme' ) ); ?>
					<?php if ( $advit_wall_query->have_posts() ) : ?>
						<div class="advit-testimonial-carousel advit-wall-carousel" data-advit-carousel data-advit-carousel-autoplay="<?php echo esc_attr( (string) $advit_wall_autoplay_seconds ); ?>">
							<div class="advit-wall-grid advit-wall-track advit-testimonial-track advit-card-layout--<?php echo esc_attr( $advit_wall_style ); ?>" data-advit-carousel-track style="--advit-card-columns:<?php echo esc_attr( (string) $advit_wall_columns ); ?>;--advit-carousel-card-width:calc((100% - <?php echo esc_attr( (string) ( 20 * ( $advit_wall_columns - 1 ) ) ); ?>px) / <?php echo esc_attr( (string) $advit_wall_columns ); ?>)">
							<?php while ( $advit_wall_query->have_posts() ) : $advit_wall_query->the_post(); ?>
								<?php
								$advit_wall_demo = '1' === (string) get_post_meta( get_the_ID(), '_advit_testimonial_demo', true );
								$advit_wall_score = (string) get_post_meta( get_the_ID(), '_advit_testimonial_score', true );
								$advit_wall_course = (string) get_post_meta( get_the_ID(), '_advit_testimonial_course', true );
								$advit_wall_country = (string) get_post_meta( get_the_ID(), '_advit_testimonial_country', true );
								$advit_wall_scorecard_id = (int) get_post_meta( get_the_ID(), '_advit_testimonial_scorecard_image_id', true );
								$advit_wall_has_scorecard = $advit_wall_scorecard_id > 0 && wp_attachment_is_image( $advit_wall_scorecard_id );
								?>
								<article class="advit-wall-card">
									<div class="advit-wall-profile">
										<?php if ( has_post_thumbnail() ) : ?><div class="advit-wall-photo"><?php the_post_thumbnail( 'thumbnail', array( 'loading' => 'lazy', 'decoding' => 'async' ) ); ?></div><?php endif; ?>
										<div class="advit-wall-heading">
											<?php if ( $advit_wall_demo ) : ?><span class="advit-card-tag advit-demo-label"><?php esc_html_e( 'DEMO SAMPLE', 'advit-theme' ); ?></span><?php endif; ?>
											<h3><?php the_title(); ?></h3>
										</div>
									</div>
									<div class="advit-wall-achievement<?php echo $advit_wall_has_scorecard ? ' has-scorecard' : ''; ?>">
										<div class="advit-wall-result">
											<span><?php echo $advit_wall_demo ? esc_html__( 'SAMPLE RESULT CARD', 'advit-theme' ) : esc_html__( 'VERIFIED PTE RESULT', 'advit-theme' ); ?></span>
											<strong><?php echo '' === $advit_wall_score ? esc_html__( '—', 'advit-theme' ) : esc_html( $advit_wall_score ); ?></strong>
											<small><?php echo $advit_wall_demo ? esc_html__( 'Demo only · not a real score', 'advit-theme' ) : esc_html__( 'Shared with student permission', 'advit-theme' ); ?></small>
										</div>
										<?php if ( $advit_wall_has_scorecard ) : ?>
											<a class="advit-wall-scorecard-link" data-advit-image-lightbox href="<?php echo esc_url( wp_get_attachment_url( $advit_wall_scorecard_id ) ); ?>" aria-label="<?php echo esc_attr( sprintf( __( 'View the score card for %s', 'advit-theme' ), get_the_title() ) ); ?>">
												<?php echo wp_get_attachment_image( $advit_wall_scorecard_id, 'medium', false, array( 'class' => 'advit-wall-scorecard-image', 'loading' => 'lazy', 'decoding' => 'async', 'alt' => sprintf( __( 'PTE score card for %s', 'advit-theme' ), get_the_title() ), 'sizes' => '(max-width: 700px) 100vw, 360px' ) ); ?>
											</a>
										<?php endif; ?>
									</div>
									<div class="advit-wall-copy">
										<?php if ( '' !== $advit_wall_course ) : ?><p><?php echo esc_html( $advit_wall_course ); ?></p><?php endif; ?>
										<?php if ( '' !== $advit_wall_country ) : ?><p><?php echo esc_html( $advit_wall_country ); ?></p><?php endif; ?>
										<div><?php the_excerpt(); ?></div>
									</div>
								</article>
							<?php endwhile; ?>
							</div>
							<?php if ( $advit_wall_query->post_count > 1 ) : ?>
								<div class="advit-carousel-controls">
									<button type="button" class="advit-carousel-button" data-advit-carousel-prev aria-label="<?php esc_attr_e( 'Previous Wall of Fame results', 'advit-theme' ); ?>">←</button>
									<div class="advit-carousel-dots" data-advit-carousel-dots></div>
									<button type="button" class="advit-carousel-button" data-advit-carousel-next aria-label="<?php esc_attr_e( 'Next Wall of Fame results', 'advit-theme' ); ?>">→</button>
								</div>
							<?php endif; ?>
						</div>
					<?php else : ?>
						<div class="advit-card"><p><?php esc_html_e( 'Verified PTE achievements will appear here after the result and student’s permission are confirmed.', 'advit-theme' ); ?></p></div>
					<?php endif; ?>
					<?php wp_reset_postdata(); ?>
					<p class="advit-section-action"><a class="advit-btn advit-btn-outline advit-btn-sm" href="<?php echo esc_url( advit_theme_resolve_url( '/testimonials/' ) ); ?>"><?php esc_html_e( 'Show all', 'advit-theme' ); ?></a></p>
				</div>
			</section>
			<?php
			break;

		case 'why_advit':
			$advit_highlights = isset( $advit_sec['items'] ) && is_array( $advit_sec['items'] ) ? $advit_sec['items'] : array();
			$advit_highlight_style = sanitize_html_class( (string) ( $advit_sec['card_style'] ?? 'standard' ) );
			?>
			<section class="advit-section advit-why-section">
				<div class="advit-container">
					<?php advit_theme_render_home_section_heading( (array) ( $advit_sec['heading_design'] ?? array() ), (string) $advit_sec['title'], (string) $advit_sec['body'] ); ?>
					<?php if ( $advit_highlights ) : ?>
						<div class="advit-why-grid advit-card-layout--<?php echo esc_attr( $advit_highlight_style ); ?>">
							<?php foreach ( $advit_highlights as $advit_highlight ) : ?>
								<article class="advit-why-card">
									<span class="advit-why-icon"><?php echo advit_theme_icon_svg( (string) ( $advit_highlight['icon'] ?? 'book' ) ); ?></span>
									<h3><?php echo esc_html( (string) ( $advit_highlight['title'] ?? '' ) ); ?></h3>
									<p><?php echo esc_html( (string) ( $advit_highlight['body'] ?? '' ) ); ?></p>
								</article>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>
					<?php if ( ! empty( $advit_sec['button_label'] ) ) : ?><p class="advit-section-action"><a class="advit-btn advit-btn-outline advit-btn-sm" href="<?php echo esc_url( advit_theme_resolve_url( (string) $advit_sec['button_url'] ) ); ?>"><?php echo esc_html( (string) $advit_sec['button_label'] ); ?></a></p><?php endif; ?>
				</div>
			</section>
			<?php
			break;

		case 'advit_message':
			$advit_message_fonts = array(
				'system-sans'    => 'system-ui, -apple-system, "Segoe UI", sans-serif',
				'geometric-sans' => '"Avenir Next", "Segoe UI", sans-serif',
				'classic-serif'  => 'Georgia, "Times New Roman", serif',
			);
			$advit_message_font = $advit_message_fonts[ (string) ( $advit_sec['message_font_family'] ?? 'geometric-sans' ) ] ?? $advit_message_fonts['geometric-sans'];
			$advit_message_colors = array(
				'section' => sanitize_hex_color( (string) ( $advit_sec['section_background_color'] ?? '#f1eadf' ) ) ?: '#f1eadf',
				'panel_start' => sanitize_hex_color( (string) ( $advit_sec['panel_background_start'] ?? '#0a1f44' ) ) ?: '#0a1f44',
				'panel_end' => sanitize_hex_color( (string) ( $advit_sec['panel_background_end'] ?? '#163c77' ) ) ?: '#163c77',
				'text' => sanitize_hex_color( (string) ( $advit_sec['message_text_color'] ?? '#e7edf7' ) ) ?: '#e7edf7',
				'kicker' => sanitize_hex_color( (string) ( $advit_sec['message_kicker_color'] ?? '#e7b943' ) ) ?: '#e7b943',
				'photo_border' => sanitize_hex_color( (string) ( $advit_sec['image_border_color'] ?? '#e7b943' ) ) ?: '#e7b943',
				'button_background' => sanitize_hex_color( (string) ( $advit_sec['button_background_color'] ?? '#a77800' ) ) ?: '#a77800',
				'button_text' => sanitize_hex_color( (string) ( $advit_sec['button_text_color'] ?? '#ffffff' ) ) ?: '#ffffff',
			);
			$advit_message_style = implode(
				';',
				array(
					'--advit-md-section-bg:' . $advit_message_colors['section'],
					'--advit-md-panel-start:' . $advit_message_colors['panel_start'],
					'--advit-md-panel-end:' . $advit_message_colors['panel_end'],
					'--advit-md-text-color:' . $advit_message_colors['text'],
					'--advit-md-kicker-color:' . $advit_message_colors['kicker'],
					'--advit-md-button-bg:' . $advit_message_colors['button_background'],
					'--advit-md-button-color:' . $advit_message_colors['button_text'],
					'--advit-md-button-size:' . max( 12, min( 24, (int) ( $advit_sec['button_text_size'] ?? 16 ) ) ) . 'px',
					'--advit-md-font-family:' . $advit_message_font,
					'--advit-md-text-size:' . max( 14, min( 28, (int) ( $advit_sec['message_text_size'] ?? 19 ) ) ) . 'px',
					'--advit-md-photo-border-color:' . $advit_message_colors['photo_border'],
					'--advit-md-photo-border-width:' . max( 0, min( 12, (int) ( $advit_sec['image_border_width'] ?? 3 ) ) ) . 'px',
					'--advit-md-photo-radius:' . max( 0, min( 60, (int) ( $advit_sec['image_border_radius'] ?? 22 ) ) ) . 'px',
					'--advit-md-photo-position:' . ( in_array( (string) ( $advit_sec['image_object_position'] ?? 'center' ), array( 'center', 'top', 'bottom', 'left', 'right' ), true ) ? (string) $advit_sec['image_object_position'] : 'center' ),
				)
			);
			$advit_message_side = in_array( (string) ( $advit_sec['image_side'] ?? 'right' ), array( 'left', 'right' ), true ) ? (string) $advit_sec['image_side'] : 'right';
			$advit_message_mobile_position = 'top' === (string) ( $advit_sec['mobile_image_position'] ?? 'bottom' ) ? 'top' : 'bottom';
			$advit_message_photo_style = in_array( (string) ( $advit_sec['image_style'] ?? 'glow' ), array( 'none', 'frame', 'glow' ), true ) ? (string) $advit_sec['image_style'] : 'glow';
			$advit_message_image_id = ! empty( $advit_sec['image_enabled'] ) ? absint( $advit_sec['image_id'] ?? 0 ) : 0;
			$advit_message_image = $advit_message_image_id > 0
				? wp_get_attachment_image( $advit_message_image_id, 'large', false, array( 'class' => 'advit-md-message__photo-image', 'loading' => 'lazy', 'decoding' => 'async' ) )
				: '';
			?>
			<section class="advit-section advit-section-alt advit-md-message advit-md-message--image-<?php echo esc_attr( $advit_message_side ); ?> advit-md-message--mobile-<?php echo esc_attr( $advit_message_mobile_position ); ?>" style="<?php echo esc_attr( $advit_message_style ); ?>">
				<div class="advit-container">
					<div class="advit-cta-band advit-md-message__panel<?php echo $advit_message_image ? ' advit-md-message__panel--with-photo advit-md-message__photo-style-' . esc_attr( $advit_message_photo_style ) : ''; ?>">
						<div class="advit-md-message__content">
							<?php advit_theme_render_home_section_heading( (array) ( $advit_sec['heading_design'] ?? array() ), (string) $advit_sec['title'], (string) $advit_sec['body'], (string) ( $advit_sec['kicker'] ?? '' ) ); ?>
							<?php if ( ! empty( $advit_sec['button_label'] ) ) : ?>
								<a class="advit-btn advit-btn-primary advit-md-message__button" href="<?php echo esc_url( advit_theme_resolve_url( (string) ( $advit_sec['button_url'] ?? '/contact-us/' ) ) ); ?>"><?php echo esc_html( (string) $advit_sec['button_label'] ); ?></a>
							<?php endif; ?>
						</div>
						<?php if ( $advit_message_image ) : ?>
							<figure class="advit-md-message__photo"><?php echo $advit_message_image; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Generated by wp_get_attachment_image with an attachment ID. ?></figure>
						<?php endif; ?>
					</div>
				</div>
			</section>
			<?php
			break;

		case 'blog_posts':
			$advit_blog_count = max( 1, min( 12, (int) ( $advit_sec['card_count'] ?? 2 ) ) );
			$advit_blog_columns = max( 1, min( 4, (int) ( $advit_sec['columns'] ?? 2 ) ) );
			$advit_blog_style = sanitize_html_class( (string) ( $advit_sec['card_style'] ?? 'standard' ) );
			$advit_blog_image_size = in_array( (string) ( $advit_sec['image_size'] ?? 'medium' ), array( 'medium', 'medium_large', 'large' ), true ) ? (string) $advit_sec['image_size'] : 'medium';
			$advit_blog_image_height = max( 120, min( 400, (int) ( $advit_sec['image_height'] ?? 180 ) ) );
			$advit_blog_excerpt_enabled = ! empty( $advit_sec['excerpt_enabled'] ?? true );
			$advit_blog_excerpt_words = max( 10, min( 60, (int) ( $advit_sec['excerpt_words'] ?? 24 ) ) );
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
					<?php advit_theme_render_home_section_heading( (array) ( $advit_sec['heading_design'] ?? array() ), (string) $advit_sec['title'], (string) $advit_sec['body'] ); ?>
					<?php if ( $advit_blog_query->have_posts() ) : ?>
						<div class="advit-grid-configurable advit-card-layout--<?php echo esc_attr( $advit_blog_style ); ?>" style="--advit-card-columns:<?php echo esc_attr( (string) $advit_blog_columns ); ?>">
							<?php while ( $advit_blog_query->have_posts() ) : $advit_blog_query->the_post(); ?>
								<article class="advit-card advit-card-layout__item advit-blog-card">
									<div class="advit-blog-card-content">
										<?php if ( ! empty( $advit_sec['image_enabled'] ?? true ) && has_post_thumbnail() ) : ?>
											<a class="advit-blog-image" style="--advit-blog-image-height:<?php echo esc_attr( (string) $advit_blog_image_height ); ?>px" href="<?php the_permalink(); ?>" aria-label="<?php echo esc_attr( sprintf( __( 'Read %s', 'advit-theme' ), get_the_title() ) ); ?>"><?php the_post_thumbnail( $advit_blog_image_size, array( 'loading' => 'lazy', 'decoding' => 'async', 'sizes' => '(max-width: 700px) 100vw, 600px' ) ); ?></a>
										<?php endif; ?>
										<time class="advit-card-tag" datetime="<?php echo esc_attr( get_the_date( DATE_W3C ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time>
										<h3><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
										<?php if ( $advit_blog_excerpt_enabled ) : ?><div class="advit-package-description"><?php echo esc_html( wp_trim_words( get_the_excerpt(), $advit_blog_excerpt_words ) ); ?></div><?php endif; ?>
									</div>
								</article>
							<?php endwhile; ?>
						</div>
					<?php else : ?>
						<div class="advit-card"><p><?php esc_html_e( 'Articles from ADVIT will appear here as soon as they are published.', 'advit-theme' ); ?></p></div>
					<?php endif; ?>
					<?php wp_reset_postdata(); ?>
					<?php $advit_blog_button_label = trim( (string) ( $advit_sec['button_label'] ?? '' ) ); ?>
					<?php $advit_blog_button_url = trim( (string) ( $advit_sec['button_url'] ?? '' ) ); ?>
					<p class="advit-section-action"><a class="advit-btn advit-btn-outline advit-btn-sm" href="<?php echo esc_url( advit_theme_resolve_url( '' !== $advit_blog_button_url ? $advit_blog_button_url : '/blog-news/' ) ); ?>"><?php echo esc_html( '' !== $advit_blog_button_label ? $advit_blog_button_label : __( 'All Articles', 'advit-theme' ) ); ?></a></p>
				</div>
			</section>
			<?php
			break;

		case 'classroom_online':
			$advit_mode_cards = isset( $advit_sec['items'] ) && is_array( $advit_sec['items'] ) ? array_slice( $advit_sec['items'], 0, max( 1, min( 12, (int) ( $advit_sec['card_count'] ?? 2 ) ) ) ) : array();
			$advit_mode_columns = max( 1, min( 4, (int) ( $advit_sec['columns'] ?? 2 ) ) );
			$advit_mode_style = sanitize_html_class( (string) ( $advit_sec['card_style'] ?? 'standard' ) );
			?>
			<section class="advit-section advit-section-alt">
				<div class="advit-container">
					<?php advit_theme_render_home_section_heading( (array) ( $advit_sec['heading_design'] ?? array() ), (string) $advit_sec['title'], (string) $advit_sec['body'] ); ?>
					<?php if ( $advit_mode_cards ) : ?>
						<div class="advit-grid-configurable advit-card-layout--<?php echo esc_attr( $advit_mode_style ); ?>" style="--advit-card-columns:<?php echo esc_attr( (string) $advit_mode_columns ); ?>">
							<?php foreach ( $advit_mode_cards as $advit_mode_card ) : ?>
								<article class="advit-card advit-card-layout__item">
									<?php if ( ! empty( $advit_mode_card['image_id'] ) ) : ?>
										<?php echo wp_get_attachment_image( (int) $advit_mode_card['image_id'], 'medium_large', false, array( 'loading' => 'lazy', 'decoding' => 'async' ) ); ?>
									<?php endif; ?>
									<div>
										<?php if ( ! empty( $advit_mode_card['tag'] ) ) : ?><span class="advit-card-tag"><?php echo esc_html( (string) $advit_mode_card['tag'] ); ?></span><?php endif; ?>
										<h3><?php echo esc_html( (string) $advit_mode_card['title'] ); ?></h3>
										<?php if ( ! empty( $advit_mode_card['body'] ) ) : ?><p style="color:var(--advit-muted);"><?php echo esc_html( (string) $advit_mode_card['body'] ); ?></p><?php endif; ?>
									</div>
									<?php if ( ! empty( $advit_mode_card['button_label'] ) && ! empty( $advit_mode_card['button_url'] ) ) : ?>
										<a class="advit-btn advit-btn-primary advit-btn-sm" href="<?php echo esc_url( advit_theme_resolve_url( (string) $advit_mode_card['button_url'] ) ); ?>"><?php echo esc_html( (string) $advit_mode_card['button_label'] ); ?></a>
									<?php endif; ?>
								</article>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>
					<?php if ( ! empty( $advit_sec['button_label'] ) && ! empty( $advit_sec['button_url'] ) ) : ?>
						<p class="advit-section-action"><a class="advit-btn advit-btn-outline advit-btn-sm" href="<?php echo esc_url( advit_theme_resolve_url( (string) $advit_sec['button_url'] ) ); ?>"><?php echo esc_html( (string) $advit_sec['button_label'] ); ?></a></p>
					<?php endif; ?>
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
					'meta_query'     => array(
						'relation' => 'AND',
						array(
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
						array(
							'relation' => 'OR',
							array( 'key' => '_advit_testimonial_course', 'compare' => 'NOT EXISTS' ),
							array( 'key' => '_advit_testimonial_course', 'value' => 'PTE', 'compare' => 'NOT LIKE' ),
							array(
								'relation' => 'AND',
								array( 'key' => '_advit_testimonial_course', 'value' => 'PTE', 'compare' => 'LIKE' ),
								array(
									'relation' => 'OR',
									array( 'key' => '_advit_testimonial_score_verified', 'value' => '1', 'compare' => '!=' ),
									array( 'key' => '_advit_testimonial_score_verified', 'compare' => 'NOT EXISTS' ),
								),
								array(
									'relation' => 'OR',
									array( 'key' => '_advit_testimonial_wall_of_fame_demo', 'value' => '1', 'compare' => '!=' ),
									array( 'key' => '_advit_testimonial_wall_of_fame_demo', 'compare' => 'NOT EXISTS' ),
								),
							),
						),
					),
					'orderby'        => 'menu_order date',
					'order'          => 'DESC',
				)
			);
			?>
			<section class="advit-section">
				<div class="advit-container">
					<?php advit_theme_render_home_section_heading( (array) ( $advit_sec['heading_design'] ?? array() ), (string) $advit_sec['title'], (string) $advit_sec['body'] ); ?>
					<?php if ( $advit_t_query->have_posts() ) : ?>
						<div class="advit-testimonial-carousel" data-advit-carousel>
							<div class="advit-testimonial-track advit-card-layout--<?php echo esc_attr( $advit_testimonial_style ); ?>" data-advit-carousel-track style="--advit-card-columns:<?php echo esc_attr( (string) $advit_testimonial_columns ); ?>;--advit-carousel-card-width:calc((100% - <?php echo esc_attr( (string) ( 20 * ( $advit_testimonial_columns - 1 ) ) ); ?>px) / <?php echo esc_attr( (string) $advit_testimonial_columns ); ?>)">
							<?php
							while ( $advit_t_query->have_posts() ) :
								$advit_t_query->the_post();
								$advit_score   = (string) get_post_meta( get_the_ID(), '_advit_testimonial_score', true );
								$advit_course  = (string) get_post_meta( get_the_ID(), '_advit_testimonial_course', true );
								$advit_country = (string) get_post_meta( get_the_ID(), '_advit_testimonial_country', true );
								$advit_is_demo_testimonial = '1' === (string) get_post_meta( get_the_ID(), '_advit_testimonial_demo', true );
								?>
								<article class="advit-card advit-testimonial-card">
									<?php if ( has_post_thumbnail() ) : ?>
										<div class="advit-testimonial-image"><?php the_post_thumbnail( 'thumbnail', array( 'loading' => 'lazy', 'decoding' => 'async' ) ); ?></div>
									<?php endif; ?>
									<div>
										<?php if ( $advit_is_demo_testimonial ) : ?>
											<span class="advit-card-tag advit-demo-label"><?php esc_html_e( 'DEMO SAMPLE — NOT A REAL REVIEW', 'advit-theme' ); ?></span>
										<?php elseif ( '' !== $advit_score ) : ?>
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
			if ( empty( $advit_faqs ) ) {
				break;
			}
			?>
			<section class="advit-section advit-section-alt">
				<div class="advit-container">
					<?php advit_theme_render_home_section_heading( (array) ( $advit_sec['heading_design'] ?? array() ), (string) $advit_sec['title'], (string) $advit_sec['body'] ); ?>
					<div class="advit-faq-list">
						<?php foreach ( $advit_faqs as $advit_fi => $advit_faq ) : ?>
							<div class="advit-faq-item">
								<button type="button" class="advit-faq-btn" aria-expanded="<?php echo 0 === $advit_fi ? 'true' : 'false'; ?>" aria-controls="advit-faq-panel-<?php echo esc_attr( (string) $advit_fi ); ?>">
									<span><?php echo esc_html( (string) ( $advit_faq['question'] ?? '' ) ); ?></span>
									<span aria-hidden="true">+</span>
								</button>
								<div id="advit-faq-panel-<?php echo esc_attr( (string) $advit_fi ); ?>" class="advit-faq-panel" <?php echo 0 === $advit_fi ? '' : 'hidden'; ?>>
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
					<div class="advit-cta-band advit-final-cta-band">
						<div>
							<?php advit_theme_render_home_section_heading( (array) ( $advit_sec['heading_design'] ?? array() ), (string) $advit_sec['title'], (string) $advit_sec['body'] ); ?>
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

		case 'custom_cards':
			$advit_custom_cards = isset( $advit_sec['items'] ) && is_array( $advit_sec['items'] ) ? array_slice( $advit_sec['items'], 0, max( 1, min( 12, (int) ( $advit_sec['card_count'] ?? 6 ) ) ) ) : array();
			$advit_custom_columns = min( max( 1, min( 4, (int) ( $advit_sec['columns'] ?? 3 ) ) ), max( 1, count( $advit_custom_cards ) ) );
			$advit_custom_style = sanitize_html_class( (string) ( $advit_sec['card_style'] ?? 'standard' ) );
			$advit_custom_gap = max( 8, min( 48, (int) ( $advit_sec['card_gap'] ?? 24 ) ) );
			$advit_custom_min_height = max( 200, min( 900, (int) ( $advit_sec['card_min_height'] ?? 420 ) ) );
			$advit_custom_image_height = max( 120, min( 520, (int) ( $advit_sec['image_height'] ?? 300 ) ) );
			$advit_custom_image_fit = in_array( (string) ( $advit_sec['image_fit'] ?? 'full' ), array( 'full', 'contain', 'cover' ), true ) ? (string) $advit_sec['image_fit'] : 'full';
			$advit_custom_section_title = ! empty( $advit_sec['show_section_title'] ) ? (string) $advit_sec['title'] : '';
			$advit_custom_section_description = ! empty( $advit_sec['show_section_description'] ) ? (string) ( $advit_sec['body'] ?? '' ) : '';
			?>
			<section class="advit-section">
				<div class="advit-container">
					<?php if ( '' !== trim( $advit_custom_section_title ) || '' !== trim( $advit_custom_section_description ) ) : ?>
						<?php advit_theme_render_home_section_heading( (array) ( $advit_sec['heading_design'] ?? array() ), $advit_custom_section_title, $advit_custom_section_description ); ?>
					<?php endif; ?>
					<?php if ( $advit_custom_cards ) : ?>
						<div class="advit-grid-configurable advit-custom-card-grid advit-card-layout--<?php echo esc_attr( $advit_custom_style ); ?>" style="--advit-card-columns:<?php echo esc_attr( (string) $advit_custom_columns ); ?>;--advit-custom-card-gap:<?php echo esc_attr( (string) $advit_custom_gap ); ?>px;--advit-custom-card-min-height:<?php echo esc_attr( (string) $advit_custom_min_height ); ?>px;--advit-custom-card-image-height:<?php echo esc_attr( (string) $advit_custom_image_height ); ?>px;--advit-custom-card-image-fit:<?php echo esc_attr( 'full' === $advit_custom_image_fit ? 'contain' : $advit_custom_image_fit ); ?>">
							<?php foreach ( $advit_custom_cards as $advit_custom_card ) : ?>
								<?php
								$advit_custom_button_action = (string) ( $advit_custom_card['button_action'] ?? 'link' );
								$advit_custom_button_url = 'whatsapp' === $advit_custom_button_action
									? advit_theme_get_custom_card_whatsapp_url( (string) $advit_custom_card['title'] )
									: ( ! empty( $advit_custom_card['button_url'] ) ? advit_theme_resolve_url( (string) $advit_custom_card['button_url'] ) : '' );
								$advit_custom_media_type = (string) ( $advit_custom_card['media_type'] ?? 'image' );
								?>
								<article class="advit-card advit-card-layout__item advit-custom-card">
									<?php if ( ! empty( $advit_sec['show_image'] ) && 'video' === $advit_custom_media_type && ! empty( $advit_custom_card['video_id'] ) ) : ?>
										<?php
										$advit_custom_video_id = (int) $advit_custom_card['video_id'];
										$advit_custom_video_mime = (string) get_post_mime_type( $advit_custom_video_id );
										$advit_custom_video_url = str_starts_with( strtolower( $advit_custom_video_mime ), 'video/' ) ? wp_get_attachment_url( $advit_custom_video_id ) : false;
										$advit_custom_poster_id = (int) ( $advit_custom_card['image_id'] ?? 0 );
										$advit_custom_poster_url = $advit_custom_poster_id > 0 && wp_attachment_is_image( $advit_custom_poster_id ) ? wp_get_attachment_image_url( $advit_custom_poster_id, 'large' ) : false;
										if ( ! $advit_custom_poster_url && $advit_custom_poster_id > 0 && wp_attachment_is_image( $advit_custom_poster_id ) ) {
											$advit_custom_poster_url = wp_get_attachment_url( $advit_custom_poster_id );
										}
										?>
										<?php if ( is_string( $advit_custom_video_url ) && '' !== $advit_custom_video_url ) : ?>
											<video class="advit-custom-card-video advit-custom-card-image--<?php echo esc_attr( $advit_custom_image_fit ); ?>"<?php echo is_string( $advit_custom_poster_url ) && '' !== $advit_custom_poster_url ? ' poster="' . esc_url( $advit_custom_poster_url ) . '"' : ''; ?> controls playsinline preload="metadata" aria-label="<?php echo esc_attr( (string) $advit_custom_card['title'] ); ?>">
												<source src="<?php echo esc_url( $advit_custom_video_url ); ?>" type="<?php echo esc_attr( $advit_custom_video_mime ); ?>" />
												<?php esc_html_e( 'Your browser does not support HTML5 video.', 'advit-theme' ); ?>
											</video>
										<?php endif; ?>
									<?php elseif ( ! empty( $advit_sec['show_image'] ) && ! empty( $advit_custom_card['image_id'] ) ) : ?>
										<?php echo wp_get_attachment_image( (int) $advit_custom_card['image_id'], 'large', false, array( 'class' => 'advit-custom-card-image advit-custom-card-image--' . $advit_custom_image_fit, 'loading' => 'lazy', 'decoding' => 'async' ) ); ?>
									<?php endif; ?>
									<div>
										<?php if ( ! empty( $advit_sec['show_tag'] ) && ! empty( $advit_custom_card['tag'] ) ) : ?><span class="advit-card-tag"><?php echo esc_html( (string) $advit_custom_card['tag'] ); ?></span><?php endif; ?>
										<?php if ( ! empty( $advit_sec['show_title'] ) ) : ?><h3><?php echo esc_html( (string) $advit_custom_card['title'] ); ?></h3><?php endif; ?>
										<?php if ( ! empty( $advit_sec['show_description'] ) && ! empty( $advit_custom_card['body'] ) ) : ?><p><?php echo esc_html( (string) $advit_custom_card['body'] ); ?></p><?php endif; ?>
									</div>
									<?php if ( ! empty( $advit_sec['show_button'] ) && ! empty( $advit_custom_card['button_label'] ) && '' !== $advit_custom_button_url ) : ?>
										<a class="advit-btn advit-btn-outline advit-btn-sm" href="<?php echo esc_url( $advit_custom_button_url ); ?>"<?php echo 'whatsapp' === $advit_custom_button_action ? ' target="_blank" rel="noopener noreferrer"' : ''; ?>><?php echo esc_html( (string) $advit_custom_card['button_label'] ); ?></a>
									<?php endif; ?>
								</article>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>
					<?php if ( ! empty( $advit_sec['button_label'] ) && ! empty( $advit_sec['button_url'] ) ) : ?>
						<p class="advit-section-action"><a class="advit-btn advit-btn-outline advit-btn-sm" href="<?php echo esc_url( advit_theme_resolve_url( (string) $advit_sec['button_url'] ) ); ?>"><?php echo esc_html( (string) $advit_sec['button_label'] ); ?></a></p>
					<?php endif; ?>
				</div>
			</section>
			<?php
			break;
	endswitch;
endforeach;
?>

<?php
get_footer();
