<?php
/**
 * Shared Page Banner powered by ADVIT EMS > Website > Pages.
 *
 * @package Advit_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$advit_key       = isset( $args['page_key'] ) ? (string) $args['page_key'] : '';
$advit_pg        = '' !== $advit_key ? advit_theme_get_page_data( $advit_key ) : array();
$advit_title     = isset( $args['title'] ) && '' !== trim( (string) $args['title'] )
	? (string) $args['title']
	: ( ! empty( $advit_pg['title'] ) ? (string) $advit_pg['title'] : get_the_title() );
$advit_intro     = isset( $args['intro'] )
	? (string) $args['intro']
	: (string) ( $advit_pg['intro'] ?? '' );
$advit_banner_id = (int) ( $advit_pg['banner_id'] ?? 0 );
$advit_banner    = $advit_banner_id > 0 ? wp_get_attachment_image_url( $advit_banner_id, 'large' ) : '';
if ( ! $advit_banner && $advit_banner_id > 0 ) {
	$advit_banner = wp_get_attachment_url( $advit_banner_id );
}
$advit_video_id  = class_exists( 'Advit_Website_Schema' ) ? Advit_Website_Schema::sanitize_video_attachment_id( (int) ( $advit_pg['banner_video_id'] ?? 0 ) ) : 0;
$advit_video     = $advit_video_id > 0 ? wp_get_attachment_url( $advit_video_id ) : '';
$advit_fonts     = array(
	'system-sans'    => 'system-ui, -apple-system, "Segoe UI", sans-serif',
	'geometric-sans' => '"Avenir Next", "Segoe UI", sans-serif',
	'classic-serif'  => 'Georgia, "Times New Roman", serif',
);
$advit_font_key  = (string) ( $advit_pg['banner_font_family'] ?? 'geometric-sans' );
$advit_font      = $advit_fonts[ $advit_font_key ] ?? $advit_fonts['geometric-sans'];
$advit_intro_font_key = (string) ( $advit_pg['banner_intro_font_family'] ?? $advit_font_key );
$advit_intro_font = $advit_fonts[ $advit_intro_font_key ] ?? $advit_font;
$advit_bg_start  = sanitize_hex_color( (string) ( $advit_pg['banner_background_color'] ?? '#38251c' ) ) ?: '#38251c';
$advit_bg_end    = sanitize_hex_color( (string) ( $advit_pg['banner_background_end_color'] ?? '#573c2b' ) ) ?: '#573c2b';
$advit_text_color = sanitize_hex_color( (string) ( $advit_pg['banner_text_color'] ?? '#ffffff' ) ) ?: '#ffffff';
$advit_intro_text_color = sanitize_hex_color( (string) ( $advit_pg['banner_intro_text_color'] ?? '#eef4ff' ) ) ?: '#eef4ff';
$advit_title_size = max( 28, min( 72, (int) ( $advit_pg['banner_title_size'] ?? 52 ) ) );
$advit_intro_size = max( 14, min( 36, (int) ( $advit_pg['banner_intro_size'] ?? 17 ) ) );
$advit_intro_enabled = ! isset( $advit_pg['banner_intro_enabled'] ) || ! empty( $advit_pg['banner_intro_enabled'] );
$advit_effect     = in_array( (string) ( $advit_pg['banner_effect'] ?? 'glow' ), array( 'none', 'glow', 'grid', 'scanlines' ), true ) ? (string) ( $advit_pg['banner_effect'] ?? 'glow' ) : 'glow';
$advit_banner_style = implode(
	';',
	array(
		'--advit-page-banner-bg-start:' . $advit_bg_start,
		'--advit-page-banner-bg-end:' . $advit_bg_end,
		'--advit-page-banner-text-color:' . $advit_text_color,
		'--advit-page-banner-intro-color:' . $advit_intro_text_color,
		'--advit-page-banner-font-family:' . $advit_font,
		'--advit-page-banner-intro-font-family:' . $advit_intro_font,
		'--advit-page-banner-title-size:' . $advit_title_size . 'px',
		'--advit-page-banner-intro-size:' . $advit_intro_size . 'px',
	)
);
$advit_portal_class = 'portals' === $advit_key ? ' advit-page-banner--portals' : '';
?>
<section class="advit-page-banner advit-page-banner--effect-<?php echo esc_attr( $advit_effect ); ?><?php echo esc_attr( $advit_portal_class ); ?><?php echo ( $advit_video || $advit_banner ) ? ' advit-page-banner--has-media' : ''; ?>" style="<?php echo esc_attr( $advit_banner_style ); ?>">
	<?php if ( $advit_video ) : ?>
		<video class="advit-page-banner__media" autoplay muted loop playsinline preload="metadata" aria-hidden="true"<?php echo $advit_banner ? ' poster="' . esc_url( $advit_banner ) . '"' : ''; ?>>
			<source src="<?php echo esc_url( $advit_video ); ?>" type="<?php echo esc_attr( (string) get_post_mime_type( $advit_video_id ) ); ?>">
		</video>
	<?php elseif ( $advit_banner ) : ?>
		<img class="advit-page-banner__media" src="<?php echo esc_url( $advit_banner ); ?>" alt="" aria-hidden="true" fetchpriority="high">
	<?php endif; ?>
	<div class="advit-page-banner__overlay" aria-hidden="true"></div>
	<div class="advit-page-banner__effect" aria-hidden="true"></div>
	<div class="advit-container advit-page-banner__inner">
		<nav class="advit-page-breadcrumb" aria-label="<?php esc_attr_e( 'Breadcrumb', 'advit-theme' ); ?>">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'advit-theme' ); ?></a>
			<span aria-hidden="true">/</span>
			<span aria-current="page"><?php echo esc_html( $advit_title ); ?></span>
		</nav>
		<p class="advit-page-banner__eyebrow"><?php esc_html_e( 'ADVIT GLOBAL EDUCATION', 'advit-theme' ); ?></p>
		<h1><?php echo esc_html( $advit_title ); ?></h1>
		<?php if ( $advit_intro_enabled && '' !== $advit_intro ) : ?>
			<p class="advit-page-banner__intro"><?php echo esc_html( $advit_intro ); ?></p>
		<?php endif; ?>
	</div>
</section>
