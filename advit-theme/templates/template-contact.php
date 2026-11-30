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
?>
<section class="advit-section">
	<div class="advit-container advit-grid-2">
		<div>
			<h2><?php esc_html_e( 'Visit or Reach Us', 'advit-theme' ); ?></h2>
			<div class="advit-card" style="margin-bottom:20px;">
				<p><strong><?php esc_html_e( 'Address:', 'advit-theme' ); ?></strong> <?php echo esc_html( $advit_contact['address'] ?? '' ); ?></p>
				<p><strong><?php esc_html_e( 'Phone:', 'advit-theme' ); ?></strong> <?php echo esc_html( $advit_contact['phone'] ?? '' ); ?></p>
				<p><strong><?php esc_html_e( 'Email:', 'advit-theme' ); ?></strong> <?php echo esc_html( $advit_contact['email'] ?? '' ); ?></p>
				<p><strong><?php esc_html_e( 'WhatsApp:', 'advit-theme' ); ?></strong> <?php echo esc_html( $advit_contact['whatsapp'] ?? '' ); ?></p>
				<p style="margin-bottom:0;"><strong><?php esc_html_e( 'Opening Hours:', 'advit-theme' ); ?></strong> <?php echo esc_html( $advit_contact['opening_hours'] ?? '' ); ?></p>
			</div>

			<?php if ( ! empty( $advit_contact['maps_url'] ) ) : ?>
				<div class="advit-card" style="padding:0;overflow:hidden;">
					<iframe
						title="<?php esc_attr_e( 'ADVIT Global Education Location Map', 'advit-theme' ); ?>"
						src="<?php echo esc_url( $advit_contact['maps_url'] ); ?>"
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
