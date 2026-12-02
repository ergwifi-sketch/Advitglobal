<?php
/**
 * Server-rendered Announcement Strip above the site header.
 *
 * Renders nothing when there are no active scheduled announcements.
 *
 * @package Advit_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$advit_announcements = advit_theme_get_announcements_data();
if ( empty( $advit_announcements ) ) {
	return;
}

$advit_versions = array();
foreach ( $advit_announcements as $advit_ann ) {
	$advit_versions[] = (string) ( $advit_ann['version_hash'] ?? '' );
}
$advit_strip_version = substr( md5( implode( '|', $advit_versions ) ), 0, 12 );
$advit_first_color   = (string) ( $advit_announcements[0]['color'] ?? 'orange' );
$advit_first_bg      = (string) ( $advit_announcements[0]['background_color'] ?? '#765200' );
$advit_first_text    = (string) ( $advit_announcements[0]['text_color'] ?? '#ffffff' );
$advit_first_announcement = $advit_announcements[0];
?>
<div
	id="advit-announcement-strip"
	class="advit-announcement advit-ann-<?php echo esc_attr( $advit_first_color ); ?>"
	style="--advit-ann-bg:<?php echo esc_attr( $advit_first_bg ); ?>;--advit-ann-text:<?php echo esc_attr( $advit_first_text ); ?>;"
	role="region"
	aria-label="<?php esc_attr_e( 'Institute Announcements', 'advit-theme' ); ?>"
	data-version="<?php echo esc_attr( $advit_strip_version ); ?>"
	data-count="<?php echo esc_attr( (string) count( $advit_announcements ) ); ?>"
	data-show-desktop="<?php echo ! empty( $advit_first_announcement['show_desktop'] ) ? '1' : '0'; ?>"
	data-show-tablet="<?php echo ! empty( $advit_first_announcement['show_tablet'] ) ? '1' : '0'; ?>"
	data-show-mobile="<?php echo ! empty( $advit_first_announcement['show_mobile'] ) ? '1' : '0'; ?>"
>
	<div class="advit-container advit-announcement-inner">
		<div class="advit-announcement-track" aria-live="polite">
			<?php foreach ( $advit_announcements as $advit_idx => $advit_ann ) : ?>
				<?php
				$advit_color = (string) ( $advit_ann['color'] ?? 'orange' );
				$advit_bg    = (string) ( $advit_ann['background_color'] ?? '#765200' );
				$advit_text  = (string) ( $advit_ann['text_color'] ?? '#ffffff' );
				$advit_icon  = advit_theme_icon_svg( (string) ( $advit_ann['icon'] ?? 'megaphone' ) );
				$advit_scrolling = ! empty( $advit_ann['scrolling'] );
				?>
				<div
					class="advit-announcement-item<?php echo 0 === $advit_idx ? ' is-active' : ''; ?><?php echo $advit_scrolling ? ' advit-announcement-item--scrolling' : ''; ?>"
					data-color="<?php echo esc_attr( $advit_color ); ?>"
					data-bg-color="<?php echo esc_attr( $advit_bg ); ?>"
					data-text-color="<?php echo esc_attr( $advit_text ); ?>"
					data-show-desktop="<?php echo ! empty( $advit_ann['show_desktop'] ) ? '1' : '0'; ?>"
					data-show-tablet="<?php echo ! empty( $advit_ann['show_tablet'] ) ? '1' : '0'; ?>"
					data-show-mobile="<?php echo ! empty( $advit_ann['show_mobile'] ) ? '1' : '0'; ?>"
					style="--advit-ann-font-size:<?php echo esc_attr( (string) ( $advit_ann['font_size'] ?? 14 ) ); ?>px"
					<?php echo 0 === $advit_idx ? '' : 'hidden'; ?>
				>
					<?php if ( '' !== $advit_icon ) : ?>
						<span class="advit-ann-icon"><?php echo $advit_icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed internal SVG. ?></span>
					<?php endif; ?>
					<?php if ( $advit_scrolling ) : ?>
						<span class="advit-ann-marquee" aria-label="<?php echo esc_attr( (string) $advit_ann['message'] ); ?>">
							<span class="advit-ann-marquee-track">
								<span class="advit-ann-text"><?php echo esc_html( (string) $advit_ann['message'] ); ?></span>
								<span class="advit-ann-text" aria-hidden="true"><?php echo esc_html( (string) $advit_ann['message'] ); ?></span>
							</span>
						</span>
					<?php else : ?>
						<span class="advit-ann-text"><?php echo esc_html( (string) $advit_ann['message'] ); ?></span>
					<?php endif; ?>
					<?php if ( ! empty( $advit_ann['link_url'] ) && ! empty( $advit_ann['link_label'] ) ) : ?>
						<a class="advit-ann-link" href="<?php echo esc_url( advit_theme_resolve_url( (string) $advit_ann['link_url'] ) ); ?>">
							<?php echo esc_html( (string) $advit_ann['link_label'] ); ?> →
						</a>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>
		</div>

		<div class="advit-announcement-controls">
			<?php if ( count( $advit_announcements ) > 1 ) : ?>
				<button type="button" class="advit-ann-nav" data-ann-dir="prev" aria-label="<?php esc_attr_e( 'Previous announcement', 'advit-theme' ); ?>">‹</button>
				<button type="button" class="advit-ann-nav" data-ann-dir="next" aria-label="<?php esc_attr_e( 'Next announcement', 'advit-theme' ); ?>">›</button>
			<?php endif; ?>
			<button type="button" class="advit-ann-dismiss" aria-label="<?php esc_attr_e( 'Dismiss announcement', 'advit-theme' ); ?>">×</button>
		</div>
	</div>
</div>
