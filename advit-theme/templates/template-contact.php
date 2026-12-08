<?php
/**
 * Template Name: Contact Us
 *
 * @package Advit_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
get_template_part( 'template-parts/page-banner', null, array( 'page_key' => 'contact' ) );
$advit_contact = advit_theme_get_contact_data();
$advit_phones = isset( $advit_contact['phone_numbers'] ) && is_array( $advit_contact['phone_numbers'] )
	? $advit_contact['phone_numbers']
	: array( (string) ( $advit_contact['phone'] ?? '' ) );
$advit_phones = array_values( array_filter( array_map( static fn( $number ): string => trim( (string) $number ), $advit_phones ) ) );
$advit_whatsapp_numbers = isset( $advit_contact['whatsapp_numbers'] ) && is_array( $advit_contact['whatsapp_numbers'] )
	? $advit_contact['whatsapp_numbers']
	: array( (string) ( $advit_contact['whatsapp'] ?? '' ) );
$advit_whatsapp_numbers = advit_theme_normalize_whatsapp_numbers( $advit_whatsapp_numbers );
$advit_maps_embed_url = advit_theme_google_maps_embed_url(
	(string) ( $advit_contact['maps_url'] ?? '' ),
	(string) ( $advit_contact['address'] ?? '' )
);
$advit_location_video_id = (int) ( $advit_contact['location_video_id'] ?? 0 );
$advit_location_video_mime = $advit_location_video_id > 0 ? (string) get_post_mime_type( $advit_location_video_id ) : '';
$advit_location_video_url = in_array( $advit_location_video_mime, array( 'video/mp4', 'video/webm', 'video/ogg' ), true )
	? (string) wp_get_attachment_url( $advit_location_video_id )
	: '';
$advit_location_poster_id = (int) ( $advit_contact['location_video_poster_id'] ?? 0 );
$advit_location_poster_url = $advit_location_poster_id > 0 && wp_attachment_is_image( $advit_location_poster_id )
	? (string) wp_get_attachment_image_url( $advit_location_poster_id, 'large' )
	: '';
if ( '' === $advit_location_poster_url && $advit_location_poster_id > 0 && wp_attachment_is_image( $advit_location_poster_id ) ) {
	$advit_location_poster_url = (string) wp_get_attachment_url( $advit_location_poster_id );
}
$advit_has_location_map = '' !== $advit_maps_embed_url;
$advit_has_location_video = '' !== $advit_location_video_url;
$advit_location_map_title = trim( (string) ( $advit_contact['location_map_title'] ?? '' ) );
$advit_location_video_title = trim( (string) ( $advit_contact['location_video_title'] ?? '' ) );
$advit_location_cards_gap = max( 8, min( 64, (int) ( $advit_contact['location_cards_gap'] ?? 24 ) ) );
$advit_location_card_padding = max( 12, min( 40, (int) ( $advit_contact['location_card_padding'] ?? 22 ) ) );
?>
<section class="advit-section">
	<div class="advit-container">
		<div class="advit-grid-2">
			<div>
			<h2><?php esc_html_e( 'Visit or Reach Us', 'advit-theme' ); ?></h2>
			<div class="advit-contact-details">
				<?php if ( ! empty( $advit_contact['address'] ) ) : ?>
					<article class="advit-contact-card">
						<span class="advit-contact-card-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M19 10c0 5-7 11-7 11S5 15 5 10a7 7 0 1 1 14 0Z" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="12" cy="10" r="2.3" fill="none" stroke="currentColor" stroke-width="2"/></svg></span>
						<div><h3><?php esc_html_e( 'Office Address', 'advit-theme' ); ?></h3><p><?php echo esc_html( $advit_contact['address'] ); ?></p></div>
					</article>
				<?php endif; ?>
				<?php if ( $advit_phones ) : ?>
					<article class="advit-contact-card">
						<span class="advit-contact-card-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M7.1 3.8 9.5 7l-1.6 2.2a14 14 0 0 0 6.9 6.9l2.2-1.6 3.2 2.4-.8 3.2c-.2.7-.9 1.1-1.6 1-8.2-1.2-14.2-7.2-15.4-15.4-.1-.7.3-1.4 1-1.6l3.7-.9Z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
						<div><h3><?php esc_html_e( 'Direct Calling Lines', 'advit-theme' ); ?></h3><div class="advit-contact-card-lines">
							<?php foreach ( $advit_phones as $advit_phone ) : ?>
								<a href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', $advit_phone ) ); ?>"><?php echo esc_html( $advit_phone ); ?></a>
							<?php endforeach; ?>
						</div></div>
					</article>
				<?php endif; ?>
				<?php if ( $advit_whatsapp_numbers ) : ?>
					<article class="advit-contact-card">
						<span class="advit-contact-card-icon advit-contact-card-icon--whatsapp" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M20.2 11.7a8.2 8.2 0 0 1-12.1 7.2L4 20l1.2-4A8.2 8.2 0 1 1 20.2 11.7Z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="M8.4 7.7c.3-.5.6-.5.9-.5h.5c.2 0 .4.1.5.4l.7 1.7c.1.2.1.4-.1.6l-.6.7c-.2.2-.2.4-.1.6.5.9 1.2 1.6 2.1 2.1.2.1.4.1.6-.1l.7-.7c.2-.2.4-.2.6-.1l1.7.8c.3.1.4.3.4.5v.5c0 .3-.1.6-.5.9-.4.3-1 .5-1.6.4-1.1-.2-2.4-.9-3.6-2-1.2-1.2-1.9-2.5-2-3.6-.1-.6.1-1.2.4-1.6Z" fill="currentColor"/></svg></span>
						<div>
							<h3><?php esc_html_e( 'WhatsApp Chat', 'advit-theme' ); ?></h3>
							<?php if ( 1 === count( $advit_whatsapp_numbers ) ) : ?>
								<a class="advit-contact-whatsapp-link" href="<?php echo esc_url( advit_theme_get_whatsapp_chat_url( $advit_whatsapp_numbers[0] ) ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( '+' . $advit_whatsapp_numbers[0] ); ?></a>
							<?php else : ?>
								<button class="advit-contact-whatsapp-select" type="button" data-advit-whatsapp-trigger aria-haspopup="dialog" aria-controls="advit-whatsapp-dialog" aria-expanded="false"><?php esc_html_e( 'Choose WhatsApp contact', 'advit-theme' ); ?></button>
							<?php endif; ?>
						</div>
					</article>
				<?php endif; ?>
				<?php if ( ! empty( $advit_contact['email'] ) ) : ?>
					<article class="advit-contact-card">
						<span class="advit-contact-card-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2" fill="none" stroke="currentColor" stroke-width="2"/><path d="m4 7 8 6 8-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/></svg></span>
						<div><h3><?php esc_html_e( 'Email Address', 'advit-theme' ); ?></h3><p><a href="mailto:<?php echo esc_attr( $advit_contact['email'] ); ?>"><?php echo esc_html( $advit_contact['email'] ); ?></a></p></div>
					</article>
				<?php endif; ?>
				<?php if ( ! empty( $advit_contact['opening_hours'] ) ) : ?>
					<article class="advit-contact-card">
						<span class="advit-contact-card-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9" fill="none" stroke="currentColor" stroke-width="2"/><path d="M12 7v5l3 2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
						<div><h3><?php esc_html_e( 'Opening Hours', 'advit-theme' ); ?></h3><p><?php echo esc_html( $advit_contact['opening_hours'] ); ?></p></div>
					</article>
				<?php endif; ?>
			</div>
			</div>
			<div>
				<?php get_template_part( 'template-parts/form', null, array( 'type' => 'inquiry', 'title' => __( 'Send Us a Message', 'advit-theme' ), 'source' => 'contact-us' ) ); ?>
			</div>
		</div>
		<?php if ( $advit_has_location_map || $advit_has_location_video ) : ?>
			<div
				class="advit-contact-location-grid<?php echo $advit_has_location_map && $advit_has_location_video ? ' advit-contact-location-grid--two' : ' advit-contact-location-grid--single'; ?>"
				style="--advit-contact-location-gap:<?php echo esc_attr( (string) $advit_location_cards_gap ); ?>px;--advit-contact-location-card-padding:<?php echo esc_attr( (string) $advit_location_card_padding ); ?>px"
			>
				<?php if ( $advit_has_location_map ) : ?>
					<article class="advit-card advit-contact-location-card advit-contact-map">
						<header class="advit-contact-location-card-heading">
							<span class="advit-contact-location-card-icon" aria-hidden="true">
								<svg viewBox="0 0 24 24"><path d="M19 10c0 5-7 11-7 11S5 15 5 10a7 7 0 1 1 14 0Z" fill="none" stroke="currentColor" stroke-width="1.8"/><circle cx="12" cy="10" r="2.3" fill="none" stroke="currentColor" stroke-width="1.8"/></svg>
							</span>
							<h2><?php echo esc_html( '' !== $advit_location_map_title ? $advit_location_map_title : __( 'Find Us on the Map', 'advit-theme' ) ); ?></h2>
						</header>
						<div class="advit-contact-location-map-frame">
							<iframe
								title="<?php echo esc_attr( '' !== $advit_location_map_title ? $advit_location_map_title : __( 'ADVIT Global Education Location Map', 'advit-theme' ) ); ?>"
								src="<?php echo esc_url( $advit_maps_embed_url ); ?>"
								loading="lazy"
								referrerpolicy="no-referrer-when-downgrade"
							></iframe>
						</div>
					</article>
				<?php endif; ?>
				<?php if ( $advit_has_location_video ) : ?>
					<article class="advit-card advit-contact-location-card advit-contact-video-card">
						<header class="advit-contact-location-card-heading">
							<span class="advit-contact-location-card-icon" aria-hidden="true">
								<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="M10 8v8l6-4z" fill="currentColor"/></svg>
							</span>
							<h2><?php echo esc_html( '' !== $advit_location_video_title ? $advit_location_video_title : __( 'Watch How to Reach Us', 'advit-theme' ) ); ?></h2>
						</header>
						<div
							class="advit-contact-video"
							data-contact-video
							data-video-src="<?php echo esc_url( $advit_location_video_url ); ?>"
							data-poster-src="<?php echo esc_url( $advit_location_poster_url ); ?>"
							data-play-fallback-label="<?php esc_attr_e( 'If playback does not start, use the video controls.', 'advit-theme' ); ?>"
							data-open-video-label="<?php esc_attr_e( 'Open the video file', 'advit-theme' ); ?>"
						>
							<?php if ( '' !== $advit_location_poster_url ) : ?>
								<img class="advit-contact-video-poster" src="<?php echo esc_url( $advit_location_poster_url ); ?>" alt="<?php echo esc_attr( $advit_location_video_title ); ?>" loading="lazy" decoding="async" sizes="(max-width: 980px) 100vw, 50vw">
							<?php else : ?>
								<div class="advit-contact-video-placeholder" aria-hidden="true"><?php esc_html_e( 'Watch our location video', 'advit-theme' ); ?></div>
							<?php endif; ?>
							<button class="advit-contact-video-play" type="button" aria-label="<?php esc_attr_e( 'Play location video with sound', 'advit-theme' ); ?>" data-contact-video-play>
								<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5v14l11-7z" fill="currentColor"/></svg>
							</button>
							<noscript><a class="advit-contact-video-noscript" href="<?php echo esc_url( $advit_location_video_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Open the location video', 'advit-theme' ); ?></a></noscript>
						</div>
						<button class="advit-contact-video-share" type="button" data-contact-video-share data-share-title="<?php esc_attr_e( 'ADVIT Global Education Location Video', 'advit-theme' ); ?>"><?php esc_html_e( 'Share video', 'advit-theme' ); ?></button>
						<p class="advit-contact-video-share-status" data-contact-video-share-status aria-live="polite"></p>
					</article>
				<?php endif; ?>
			</div>
		<?php endif; ?>
	</div>
</section>
<?php
get_template_part( 'template-parts/content-blocks', null, array( 'page_key' => 'contact' ) );
get_footer();
