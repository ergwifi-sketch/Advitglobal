<?php
/**
 * Admin-managed About Us achievement gallery.
 *
 * @package Advit_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$advit_gallery = advit_theme_get_page_data( 'about' )['achievement_gallery'] ?? array();
if ( ! is_array( $advit_gallery ) || empty( $advit_gallery['enabled'] ) ) {
	return;
}

$advit_gallery_items = array();
foreach ( (array) ( $advit_gallery['items'] ?? array() ) as $advit_item ) {
	if ( is_array( $advit_item ) && ! empty( $advit_item['enabled'] ) && ( ! empty( $advit_item['title'] ) || ! empty( $advit_item['description'] ) ) ) {
		$advit_gallery_items[] = $advit_item;
	}
}
if ( empty( $advit_gallery_items ) ) {
	return;
}

$advit_layout = 'slider' === ( $advit_gallery['layout'] ?? 'grid' ) ? 'slider' : 'grid';
$advit_columns = min( 4, max( 2, (int) ( $advit_gallery['columns'] ?? 3 ) ) );
$advit_card_style = in_array( (string) ( $advit_gallery['card_style'] ?? '' ), array( 'elevated', 'bordered', 'minimal' ), true ) ? (string) $advit_gallery['card_style'] : 'elevated';
$advit_border_radius = min( 32, max( 8, (int) ( $advit_gallery['border_radius'] ?? 20 ) ) );
$advit_media_height = min( 460, max( 140, (int) ( $advit_gallery['image_height'] ?? 240 ) ) );
$advit_autoplay = 'slider' === $advit_layout && ! empty( $advit_gallery['autoplay_enabled'] );
$advit_autoplay_seconds = min( 30, max( 3, (int) ( $advit_gallery['autoplay_seconds'] ?? 5 ) ) );
$advit_valid_color = static function ( string $value, string $fallback ): string {
	return preg_match( '/^#[a-fA-F0-9]{6}$/', $value ) ? $value : $fallback;
};
$advit_background = $advit_valid_color( (string) ( $advit_gallery['background_color'] ?? '' ), '#f6f8fc' );
$advit_card_background = $advit_valid_color( (string) ( $advit_gallery['card_background_color'] ?? '' ), '#ffffff' );
$advit_accent = $advit_valid_color( (string) ( $advit_gallery['accent_color'] ?? '' ), '#956b00' );
$advit_text_color = $advit_valid_color( (string) ( $advit_gallery['text_color'] ?? '' ), '#0a1f44' );
$advit_demo_images = array( 'demo-classroom.jpg', 'demo-ielts.jpg', 'demo-learning.jpg', 'demo-online.jpg', 'demo-pte.jpg', 'demo-guidance.jpg', 'demo-spoken.jpg' );
$advit_image_mimes = array( 'image/jpeg', 'image/png', 'image/webp', 'image/gif', 'image/x-icon', 'image/vnd.microsoft.icon' );
$advit_video_mimes = array( 'video/mp4', 'video/webm', 'video/ogg' );
$advit_card_width = 'calc((100% - ' . ( 20 * ( $advit_columns - 1 ) ) . 'px) / ' . $advit_columns . ')';
?>
<section class="advit-section advit-achievement-section" style="--advit-achievement-background:<?php echo esc_attr( $advit_background ); ?>;--advit-achievement-card-background:<?php echo esc_attr( $advit_card_background ); ?>;--advit-achievement-accent:<?php echo esc_attr( $advit_accent ); ?>;--advit-achievement-text:<?php echo esc_attr( $advit_text_color ); ?>;--advit-achievement-radius:<?php echo esc_attr( (string) $advit_border_radius ); ?>px;--advit-achievement-media-height:<?php echo esc_attr( (string) $advit_media_height ); ?>px;">
	<div class="advit-container">
		<div class="advit-section-head advit-achievement-heading">
			<span class="advit-card-tag"><?php esc_html_e( 'Our Story', 'advit-theme' ); ?></span>
			<?php if ( ! empty( $advit_gallery['title'] ) ) : ?>
				<h2><?php echo esc_html( (string) $advit_gallery['title'] ); ?></h2>
			<?php endif; ?>
			<?php if ( ! empty( $advit_gallery['intro'] ) ) : ?>
				<p><?php echo esc_html( (string) $advit_gallery['intro'] ); ?></p>
			<?php endif; ?>
		</div>

		<?php if ( 'slider' === $advit_layout ) : ?>
			<div class="advit-testimonial-carousel advit-achievement-carousel" role="region" aria-roledescription="carousel" aria-label="<?php echo esc_attr( (string) ( $advit_gallery['title'] ?? __( 'Achievement gallery', 'advit-theme' ) ) ); ?>" data-advit-carousel data-advit-carousel-label="achievement" data-advit-carousel-autoplay="<?php echo esc_attr( $advit_autoplay ? (string) $advit_autoplay_seconds : '0' ); ?>">
				<div class="advit-testimonial-track advit-achievement-track" data-advit-carousel-track style="--advit-carousel-card-width:<?php echo esc_attr( $advit_card_width ); ?>;">
		<?php else : ?>
			<div class="advit-achievement-grid" style="--advit-achievement-columns:<?php echo esc_attr( (string) $advit_columns ); ?>;">
		<?php endif; ?>
			<?php foreach ( $advit_gallery_items as $advit_item ) : ?>
				<?php
				$advit_title = (string) ( $advit_item['title'] ?? '' );
				$advit_image_id = (int) ( $advit_item['image_id'] ?? 0 );
				$advit_image_mime = $advit_image_id > 0 ? (string) get_post_mime_type( $advit_image_id ) : '';
				$advit_image_url = in_array( $advit_image_mime, $advit_image_mimes, true ) ? wp_get_attachment_image_url( $advit_image_id, 'large' ) : '';
				if ( ! $advit_image_url && in_array( $advit_image_mime, $advit_image_mimes, true ) ) {
					$advit_image_url = wp_get_attachment_url( $advit_image_id );
				}
				$advit_demo_image = (string) ( $advit_item['demo_image'] ?? 'none' );
				if ( empty( $advit_image_url ) && in_array( $advit_demo_image, $advit_demo_images, true ) ) {
					$advit_image_url = plugins_url( 'advit-education-management/assets/demo/' . $advit_demo_image );
				}
				$advit_video_id = (int) ( $advit_item['video_id'] ?? 0 );
				$advit_video_mime = $advit_video_id > 0 ? (string) get_post_mime_type( $advit_video_id ) : '';
				$advit_video_url = 'video' === ( $advit_item['media_type'] ?? 'image' ) && in_array( $advit_video_mime, $advit_video_mimes, true ) ? wp_get_attachment_url( $advit_video_id ) : '';
				?>
				<article class="advit-achievement-card advit-achievement-card--<?php echo esc_attr( $advit_card_style ); ?>">
					<div class="advit-achievement-media">
						<?php if ( ! empty( $advit_video_url ) ) : ?>
							<video controls preload="metadata" playsinline aria-label="<?php echo esc_attr( $advit_title ); ?>"<?php if ( ! empty( $advit_image_url ) ) : ?> poster="<?php echo esc_url( $advit_image_url ); ?>"<?php endif; ?>>
								<source src="<?php echo esc_url( $advit_video_url ); ?>" />
							</video>
						<?php elseif ( ! empty( $advit_image_url ) ) : ?>
							<img src="<?php echo esc_url( $advit_image_url ); ?>" alt="<?php echo esc_attr( $advit_title ); ?>" loading="lazy" decoding="async" />
						<?php else : ?>
							<div class="advit-achievement-media-placeholder"><?php esc_html_e( 'Add an image or video', 'advit-theme' ); ?></div>
						<?php endif; ?>
						<span class="advit-achievement-badge<?php echo ! empty( $advit_item['is_demo'] ) ? ' is-demo' : ''; ?>">
							<?php echo ! empty( $advit_item['is_demo'] ) ? esc_html__( 'DEMO SAMPLE', 'advit-theme' ) : esc_html__( 'ADVIT MOMENT', 'advit-theme' ); ?>
						</span>
					</div>
					<div class="advit-achievement-content">
						<?php if ( '' !== $advit_title ) : ?>
							<h3><?php echo esc_html( $advit_title ); ?></h3>
						<?php endif; ?>
						<?php if ( ! empty( $advit_item['description'] ) ) : ?>
							<p><?php echo esc_html( (string) $advit_item['description'] ); ?></p>
						<?php endif; ?>
					</div>
				</article>
			<?php endforeach; ?>
			</div>

		<?php if ( 'slider' === $advit_layout ) : ?>
				<div class="advit-carousel-controls" hidden>
					<button type="button" class="advit-carousel-button" data-advit-carousel-prev aria-label="<?php esc_attr_e( 'Previous achievement cards', 'advit-theme' ); ?>"><span aria-hidden="true">&larr;</span></button>
					<div class="advit-carousel-dots" data-advit-carousel-dots></div>
					<button type="button" class="advit-carousel-button" data-advit-carousel-next aria-label="<?php esc_attr_e( 'Next achievement cards', 'advit-theme' ); ?>"><span aria-hidden="true">&rarr;</span></button>
				</div>
			</div>
		<?php endif; ?>
	</div>
</section>
