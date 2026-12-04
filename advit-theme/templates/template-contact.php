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
?>
<section class="advit-section">
	<div class="advit-container advit-grid-2">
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

			<?php if ( '' !== $advit_maps_embed_url ) : ?>
				<div class="advit-card advit-contact-map">
					<iframe
						title="<?php esc_attr_e( 'ADVIT Global Education Location Map', 'advit-theme' ); ?>"
						src="<?php echo esc_url( $advit_maps_embed_url ); ?>"
						width="100%"
						height="300"
						style="border:0;"
						loading="lazy"
						referrerpolicy="no-referrer-when-downgrade"
					></iframe>
				</div>
			<?php endif; ?>
		</div>
		<div>
			<?php get_template_part( 'template-parts/form', null, array( 'type' => 'inquiry', 'title' => __( 'Send Us a Message', 'advit-theme' ), 'source' => 'contact-us' ) ); ?>
		</div>
	</div>
</section>
<?php
get_template_part( 'template-parts/content-blocks', null, array( 'page_key' => 'contact' ) );
get_footer();
