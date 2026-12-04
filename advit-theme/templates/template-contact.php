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
$advit_whatsapp_numbers = array_values( array_filter( array_map( static fn( $number ): string => trim( (string) $number ), $advit_whatsapp_numbers ) ) );
$advit_maps_embed_url = advit_theme_google_maps_embed_url(
	(string) ( $advit_contact['maps_url'] ?? '' ),
	(string) ( $advit_contact['address'] ?? '' )
);
?>
<section class="advit-section">
	<div class="advit-container advit-grid-2">
		<div>
			<h2><?php esc_html_e( 'Visit or Reach Us', 'advit-theme' ); ?></h2>
			<div class="advit-card" style="margin-bottom:20px;">
				<?php if ( ! empty( $advit_contact['address'] ) ) : ?>
					<p><strong><?php esc_html_e( 'Address:', 'advit-theme' ); ?></strong> <?php echo esc_html( $advit_contact['address'] ); ?></p>
				<?php endif; ?>
				<?php if ( $advit_phones ) : ?>
					<p><strong><?php esc_html_e( 'Phone:', 'advit-theme' ); ?></strong>
						<?php foreach ( $advit_phones as $advit_phone_index => $advit_phone ) : ?>
							<a href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', $advit_phone ) ); ?>"><?php echo esc_html( $advit_phone ); ?></a><?php echo $advit_phone_index < count( $advit_phones ) - 1 ? ', ' : ''; ?>
						<?php endforeach; ?>
					</p>
				<?php endif; ?>
				<?php if ( ! empty( $advit_contact['email'] ) ) : ?>
					<p><strong><?php esc_html_e( 'Email:', 'advit-theme' ); ?></strong> <a href="mailto:<?php echo esc_attr( $advit_contact['email'] ); ?>"><?php echo esc_html( $advit_contact['email'] ); ?></a></p>
				<?php endif; ?>
				<?php if ( $advit_whatsapp_numbers ) : ?>
					<p><strong><?php esc_html_e( 'WhatsApp:', 'advit-theme' ); ?></strong>
						<?php foreach ( $advit_whatsapp_numbers as $advit_whatsapp_index => $advit_whatsapp ) : ?>
							<a href="<?php echo esc_url( 'https://wa.me/' . preg_replace( '/[^0-9]/', '', $advit_whatsapp ) ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $advit_whatsapp ); ?></a><?php echo $advit_whatsapp_index < count( $advit_whatsapp_numbers ) - 1 ? ', ' : ''; ?>
						<?php endforeach; ?>
					</p>
				<?php endif; ?>
				<?php if ( ! empty( $advit_contact['opening_hours'] ) ) : ?>
					<p style="margin-bottom:0;"><strong><?php esc_html_e( 'Opening Hours:', 'advit-theme' ); ?></strong> <?php echo esc_html( $advit_contact['opening_hours'] ); ?></p>
				<?php endif; ?>
			</div>

			<?php if ( '' !== $advit_maps_embed_url ) : ?>
				<div class="advit-card" style="padding:0;overflow:hidden;">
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
