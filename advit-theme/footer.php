<?php
/**
 * Public Footer template driven by ADVIT EMS > Website settings.
 *
 * @package Advit_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$advit_brand   = advit_theme_get_brand_data();
$advit_contact = advit_theme_get_contact_data();
$advit_columns = advit_theme_get_menus_footer_data()['columns'] ?? array();
$advit_phones  = isset( $advit_contact['phone_numbers'] ) && is_array( $advit_contact['phone_numbers'] ) ? $advit_contact['phone_numbers'] : array( (string) ( $advit_contact['phone'] ?? '' ) );
$advit_phones  = array_values( array_filter( array_map( static fn( $number ): string => trim( (string) $number ), $advit_phones ) ) );
$advit_wa_list = isset( $advit_contact['whatsapp_numbers'] ) && is_array( $advit_contact['whatsapp_numbers'] ) ? $advit_contact['whatsapp_numbers'] : array( (string) ( $advit_contact['whatsapp'] ?? '' ) );
$advit_wa_list = array_values( array_filter( array_map( static fn( $number ): string => preg_replace( '/[^0-9]/', '', (string) $number ), $advit_wa_list ) ) );
?>
</main>

<footer class="advit-footer">
	<div class="advit-container advit-footer-grid">
		<div class="advit-footer-brand">
			<div class="advit-footer-logo">
				<img src="<?php echo esc_url( ADVIT_THEME_URI . '/assets/images/advit-logo.png' ); ?>" alt="<?php esc_attr_e( 'ADVIT Global Education', 'advit-theme' ); ?>" />
			</div>
			<p><?php echo esc_html( (string) ( $advit_brand['footer_text'] ?? '' ) ); ?></p>
			<ul class="advit-footer-contact">
				<?php if ( ! empty( $advit_contact['address'] ) ) : ?>
					<li><strong><?php esc_html_e( 'Address:', 'advit-theme' ); ?></strong> <?php echo esc_html( $advit_contact['address'] ); ?></li>
				<?php endif; ?>
				<?php if ( ! empty( $advit_phones ) ) : ?>
					<li><strong><?php esc_html_e( 'Phone:', 'advit-theme' ); ?></strong>
						<?php foreach ( $advit_phones as $advit_phone_index => $advit_phone ) : ?>
							<a href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', $advit_phone ) ); ?>"><?php echo esc_html( $advit_phone ); ?></a><?php echo $advit_phone_index < count( $advit_phones ) - 1 ? ', ' : ''; ?>
						<?php endforeach; ?>
					</li>
				<?php endif; ?>
				<?php if ( ! empty( $advit_contact['email'] ) ) : ?>
					<li><strong><?php esc_html_e( 'Email:', 'advit-theme' ); ?></strong> <a href="mailto:<?php echo esc_attr( $advit_contact['email'] ); ?>"><?php echo esc_html( $advit_contact['email'] ); ?></a></li>
				<?php endif; ?>
				<?php if ( ! empty( $advit_contact['opening_hours'] ) ) : ?>
					<li><strong><?php esc_html_e( 'Hours:', 'advit-theme' ); ?></strong> <?php echo esc_html( $advit_contact['opening_hours'] ); ?></li>
				<?php endif; ?>
			</ul>
			<div class="advit-social-row">
				<?php
				$advit_socials = array(
					'facebook'  => 'Facebook',
					'instagram' => 'Instagram',
					'youtube'   => 'YouTube',
					'tiktok'    => 'TikTok',
				);
				foreach ( $advit_socials as $advit_skey => $advit_slabel ) :
					if ( ! empty( $advit_contact[ $advit_skey ] ) ) :
						?>
						<a href="<?php echo esc_url( $advit_contact[ $advit_skey ] ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $advit_slabel ); ?></a>
						<?php
					endif;
				endforeach;
				?>
			</div>
		</div>

		<?php if ( ! empty( $advit_columns ) && is_array( $advit_columns ) ) : ?>
			<?php foreach ( $advit_columns as $advit_col ) : ?>
				<div class="advit-footer-col">
					<?php if ( ! empty( $advit_col['title'] ) ) : ?>
						<h3><?php echo esc_html( (string) $advit_col['title'] ); ?></h3>
					<?php endif; ?>
					<?php if ( ! empty( $advit_col['links'] ) && is_array( $advit_col['links'] ) ) : ?>
						<ul>
							<?php foreach ( $advit_col['links'] as $advit_lnk ) : ?>
								<li>
									<a href="<?php echo esc_url( advit_theme_resolve_url( (string) ( $advit_lnk['url'] ?? '' ) ) ); ?>">
										<?php echo esc_html( (string) ( $advit_lnk['label'] ?? '' ) ); ?>
									</a>
								</li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>
		<?php endif; ?>
	</div>

	<div class="advit-footer-bottom">
		<div class="advit-container advit-footer-bottom-inner">
			<p>© <?php echo esc_html( wp_date( 'Y' ) ); ?> <?php esc_html_e( 'ADVIT Global Education. All rights reserved. Currency: NPR • Timezone: Asia/Kathmandu.', 'advit-theme' ); ?></p>
			<div class="advit-footer-legal">
				<?php
				$advit_flinks = isset( $advit_brand['footer_links'] ) && is_array( $advit_brand['footer_links'] ) ? $advit_brand['footer_links'] : array();
				foreach ( $advit_flinks as $advit_fl ) :
					?>
					<a href="<?php echo esc_url( advit_theme_resolve_url( (string) ( $advit_fl['url'] ?? '' ) ) ); ?>">
						<?php echo esc_html( (string) ( $advit_fl['label'] ?? '' ) ); ?>
					</a>
				<?php endforeach; ?>
			</div>
			<?php if ( ! empty( $advit_brand['design_credit'] ) ) : ?>
				<p class="advit-footer-credit"><?php echo esc_html( (string) $advit_brand['design_credit'] ); ?></p>
			<?php endif; ?>
		</div>
	</div>
</footer>

<?php if ( ! empty( $advit_wa_list ) ) : ?>
	<div class="advit-whatsapp-floats">
		<?php foreach ( $advit_wa_list as $advit_wa_index => $advit_wa ) : ?>
			<a
				class="advit-whatsapp-float"
				href="<?php echo esc_url( 'https://wa.me/' . $advit_wa ); ?>"
				target="_blank"
				rel="noopener noreferrer"
				aria-label="<?php echo esc_attr( sprintf( __( 'Chat with ADVIT on WhatsApp number %d', 'advit-theme' ), $advit_wa_index + 1 ) ); ?>"
			>
				<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M20.2 11.7a8.2 8.2 0 0 1-12.1 7.2L4 20l1.2-4A8.2 8.2 0 1 1 20.2 11.7Z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="M8.4 7.7c.3-.5.6-.5.9-.5h.5c.2 0 .4.1.5.4l.7 1.7c.1.2.1.4-.1.6l-.6.7c-.2.2-.2.4-.1.6.5.9 1.2 1.6 2.1 2.1.2.1.4.1.6-.1l.7-.7c.2-.2.4-.2.6-.1l1.7.8c.3.1.4.3.4.5v.5c0 .3-.1.6-.5.9-.4.3-1 .5-1.6.4-1.1-.2-2.4-.9-3.6-2-1.2-1.2-1.9-2.5-2-3.6-.1-.6.1-1.2.4-1.6Z" fill="currentColor"/></svg>
			</a>
		<?php endforeach; ?>
	</div>
<?php endif; ?>

<?php wp_footer(); ?>
</body>
</html>
