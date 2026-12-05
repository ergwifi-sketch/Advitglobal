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
$advit_wa_list = advit_theme_normalize_whatsapp_numbers( $advit_wa_list );
$advit_show_scroll_top = ! array_key_exists( 'show_scroll_to_top', $advit_contact ) || ! empty( $advit_contact['show_scroll_to_top'] );
$advit_social_links = array();
foreach ( array( 'facebook' => 'Facebook', 'instagram' => 'Instagram', 'youtube' => 'YouTube', 'tiktok' => 'TikTok' ) as $advit_social_key => $advit_social_label ) {
	if ( ! empty( $advit_contact[ $advit_social_key ] ) ) {
		$advit_social_links[ $advit_social_key ] = array(
			'label' => $advit_social_label,
			'url'   => (string) $advit_contact[ $advit_social_key ],
		);
	}
}
$advit_whatsapp_url = trim( (string) ( $advit_contact['whatsapp_url'] ?? '' ) );
if ( '' === $advit_whatsapp_url && ! empty( $advit_wa_list[0] ) ) {
	$advit_whatsapp_url = 'https://wa.me/' . $advit_wa_list[0];
}
if ( '' !== $advit_whatsapp_url ) {
	$advit_social_links['whatsapp'] = array(
		'label' => 'WhatsApp',
		'url'   => $advit_whatsapp_url,
	);
}
?>
</main>

<footer class="advit-footer">
	<div class="advit-container advit-footer-grid">
		<div class="advit-footer-brand">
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
			<?php if ( ! empty( $advit_social_links ) ) : ?>
				<nav class="advit-social-row" aria-label="<?php esc_attr_e( 'ADVIT social profiles', 'advit-theme' ); ?>">
				<?php foreach ( $advit_social_links as $advit_skey => $advit_social ) : ?>
					<a class="advit-social-link advit-social-link--<?php echo esc_attr( $advit_skey ); ?>" href="<?php echo esc_url( $advit_social['url'] ); ?>" target="_blank" rel="noopener noreferrer" aria-label="<?php echo esc_attr( $advit_social['label'] ); ?>" title="<?php echo esc_attr( $advit_social['label'] ); ?>">
						<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
							<?php if ( 'facebook' === $advit_skey ) : ?>
								<path d="M13.5 21v-8h2.7l.4-3h-3.1V8.1c0-.9.3-1.5 1.6-1.5h1.7V3.9c-.3 0-1.3-.1-2.5-.1-2.5 0-4.2 1.5-4.2 4.3V10H7.3v3h2.8v8h3.4Z" fill="currentColor"/>
							<?php elseif ( 'instagram' === $advit_skey ) : ?>
								<rect x="3.5" y="3.5" width="17" height="17" rx="5" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="12" cy="12" r="4" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="17.5" cy="6.8" r="1.2" fill="currentColor"/>
							<?php elseif ( 'youtube' === $advit_skey ) : ?>
								<path d="M21.6 7.2a2.8 2.8 0 0 0-2-2C17.9 4.7 12 4.7 12 4.7s-5.9 0-7.6.5a2.8 2.8 0 0 0-2 2A29 29 0 0 0 2 12a29 29 0 0 0 .4 4.8 2.8 2.8 0 0 0 2 2c1.7.5 7.6.5 7.6.5s5.9 0 7.6-.5a2.8 2.8 0 0 0 2-2A29 29 0 0 0 22 12a29 29 0 0 0-.4-4.8ZM10 15.3V8.7l5.7 3.3-5.7 3.3Z" fill="currentColor"/>
							<?php elseif ( 'tiktok' === $advit_skey ) : ?>
								<path d="M15.5 3h3c.2 1.8 1.3 3.3 3.5 3.8v3.1a9 9 0 0 1-3.5-1.1v6.8a5.8 5.8 0 1 1-5.8-5.8c.5 0 1 .1 1.5.2v3.3a2.6 2.6 0 1 0 1.3 2.3V3Z" fill="currentColor"/>
							<?php else : ?>
								<path d="M20.2 11.7a8.2 8.2 0 0 1-12.1 7.2L4 20l1.2-4A8.2 8.2 0 1 1 20.2 11.7Z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="M8.4 7.7c.3-.5.6-.5.9-.5h.5c.2 0 .4.1.5.4l.7 1.7c.1.2.1.4-.1.6l-.6.7c-.2.2-.2.4-.1.6.5.9 1.2 1.6 2.1 2.1.2.1.4.1.6-.1l.7-.7c.2-.2.4-.2.6-.1l1.7.8c.3.1.4.3.4.5v.5c0 .3-.1.6-.5.9-.4.3-1 .5-1.6.4-1.1-.2-2.4-.9-3.6-2-1.2-1.2-1.9-2.5-2-3.6-.1-.6.1-1.2.4-1.6Z" fill="currentColor"/>
							<?php endif; ?>
						</svg>
					</a>
				<?php endforeach; ?>
				</nav>
			<?php endif; ?>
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
								<?php
								$advit_footer_label = trim( (string) ( $advit_lnk['label'] ?? '' ) );
								$advit_footer_url   = strtolower( (string) ( $advit_lnk['url'] ?? '' ) );
								if ( 'spoken english' === strtolower( $advit_footer_label ) || false !== strpos( $advit_footer_url, '/spoken-english' ) ) {
									continue;
								}
								?>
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

<?php if ( $advit_show_scroll_top || ! empty( $advit_wa_list ) ) : ?>
	<div class="advit-whatsapp-floats">
		<?php if ( $advit_show_scroll_top ) : ?>
			<button class="advit-scroll-top" type="button" data-advit-scroll-top aria-hidden="true" aria-label="<?php esc_attr_e( 'Scroll to top', 'advit-theme' ); ?>" title="<?php esc_attr_e( 'Scroll to top', 'advit-theme' ); ?>">
				<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="m5 10 7-7 7 7M12 3v18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
			</button>
		<?php endif; ?>
		<?php if ( ! empty( $advit_wa_list ) ) : ?>
		<?php if ( 1 === count( $advit_wa_list ) ) : ?>
			<a class="advit-whatsapp-float" href="<?php echo esc_url( advit_theme_get_whatsapp_chat_url( $advit_wa_list[0] ) ); ?>" target="_blank" rel="noopener noreferrer" aria-label="<?php esc_attr_e( 'Chat with ADVIT on WhatsApp', 'advit-theme' ); ?>">
				<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M20.2 11.7a8.2 8.2 0 0 1-12.1 7.2L4 20l1.2-4A8.2 8.2 0 1 1 20.2 11.7Z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="M8.4 7.7c.3-.5.6-.5.9-.5h.5c.2 0 .4.1.5.4l.7 1.7c.1.2.1.4-.1.6l-.6.7c-.2.2-.2.4-.1.6.5.9 1.2 1.6 2.1 2.1.2.1.4.1.6-.1l.7-.7c.2-.2.4-.2.6-.1l1.7.8c.3.1.4.3.4.5v.5c0 .3-.1.6-.5.9-.4.3-1 .5-1.6.4-1.1-.2-2.4-.9-3.6-2-1.2-1.2-1.9-2.5-2-3.6-.1-.6.1-1.2.4-1.6Z" fill="currentColor"/></svg>
				<span class="advit-whatsapp-float-label" aria-hidden="true"><?php esc_html_e( 'WhatsApp', 'advit-theme' ); ?></span>
			</a>
		<?php else : ?>
		<button class="advit-whatsapp-float" type="button" data-advit-whatsapp-trigger aria-haspopup="dialog" aria-controls="advit-whatsapp-dialog" aria-expanded="false" aria-label="<?php esc_attr_e( 'Choose a WhatsApp contact', 'advit-theme' ); ?>">
			<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M20.2 11.7a8.2 8.2 0 0 1-12.1 7.2L4 20l1.2-4A8.2 8.2 0 1 1 20.2 11.7Z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="M8.4 7.7c.3-.5.6-.5.9-.5h.5c.2 0 .4.1.5.4l.7 1.7c.1.2.1.4-.1.6l-.6.7c-.2.2-.2.4-.1.6.5.9 1.2 1.6 2.1 2.1.2.1.4.1.6-.1l.7-.7c.2-.2.4-.2.6-.1l1.7.8c.3.1.4.3.4.5v.5c0 .3-.1.6-.5.9-.4.3-1 .5-1.6.4-1.1-.2-2.4-.9-3.6-2-1.2-1.2-1.9-2.5-2-3.6-.1-.6.1-1.2.4-1.6Z" fill="currentColor"/></svg>
			<span class="advit-whatsapp-float-label" aria-hidden="true"><?php esc_html_e( 'WhatsApp', 'advit-theme' ); ?></span>
		</button>
		<dialog class="advit-whatsapp-dialog" id="advit-whatsapp-dialog" data-advit-whatsapp-dialog aria-modal="true" aria-labelledby="advit-whatsapp-title">
			<div class="advit-whatsapp-dialog-inner">
				<div class="advit-whatsapp-dialog-heading">
					<div>
						<span class="advit-whatsapp-dialog-kicker"><?php esc_html_e( 'ADVIT GLOBAL EDUCATION', 'advit-theme' ); ?></span>
						<h2 id="advit-whatsapp-title"><?php esc_html_e( 'Choose a WhatsApp contact', 'advit-theme' ); ?></h2>
						<p><?php esc_html_e( 'Select a number to start a WhatsApp conversation with our team.', 'advit-theme' ); ?></p>
					</div>
					<button class="advit-whatsapp-dialog-close" type="button" data-advit-whatsapp-close aria-label="<?php esc_attr_e( 'Close contact selector', 'advit-theme' ); ?>">
						<svg viewBox="0 0 20 20" aria-hidden="true" focusable="false"><path d="m5 5 10 10M15 5 5 15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
					</button>
				</div>
				<nav class="advit-whatsapp-contact-list" aria-label="<?php esc_attr_e( 'WhatsApp contacts', 'advit-theme' ); ?>">
		<?php foreach ( $advit_wa_list as $advit_wa_index => $advit_wa ) : ?>
			<a class="advit-whatsapp-contact" href="<?php echo esc_url( advit_theme_get_whatsapp_chat_url( $advit_wa ) ); ?>" target="_blank" rel="noopener noreferrer">
				<span>
					<strong><?php echo esc_html( sprintf( __( 'Contact %1$d — WhatsApp (+%2$s)', 'advit-theme' ), $advit_wa_index + 1, $advit_wa ) ); ?></strong>
					<small><?php esc_html_e( 'Opens a new WhatsApp chat', 'advit-theme' ); ?></small>
				</span>
				<svg viewBox="0 0 20 20" aria-hidden="true" focusable="false"><path d="M4 10h11m-5-5 5 5-5 5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
			</a>
		<?php endforeach; ?>
				</nav>
			</div>
		</dialog>
		<?php endif; ?>
		<?php endif; ?>
	</div>
<?php endif; ?>

<?php wp_footer(); ?>
</body>
</html>
