<?php
/**
 * ADVIT Global Education theme setup, asset loading, and SEO hooks.
 *
 * @package Advit_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'ADVIT_THEME_VERSION', '1.8.8' );
define( 'ADVIT_THEME_DIR', get_template_directory() );
define( 'ADVIT_THEME_URI', get_template_directory_uri() );

require_once ADVIT_THEME_DIR . '/inc/template-tags.php';
require_once ADVIT_THEME_DIR . '/inc/customizer.php';
require_once ADVIT_THEME_DIR . '/inc/forms.php';

/**
 * Normalize same-site links saved in WordPress navigation menus.
 *
 * @param array<string, string> $atts Link attributes.
 * @return array<string, string>
 */
function advit_theme_normalize_nav_link( array $atts ): array {
	if ( isset( $atts['href'] ) ) {
		$atts['href'] = advit_theme_resolve_url( $atts['href'] );
	}
	return $atts;
}
add_filter( 'nav_menu_link_attributes', 'advit_theme_normalize_nav_link', 20 );

/**
 * Configure theme supports and navigation menus.
 *
 * @return void
 */
function advit_theme_setup(): void {
	load_theme_textdomain( 'advit-theme', ADVIT_THEME_DIR . '/languages' );

	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support(
		'html5',
		array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' )
	);

	register_nav_menus(
		array(
			'primary' => __( 'Primary Header Menu', 'advit-theme' ),
			'footer'  => __( 'Footer Legal Menu', 'advit-theme' ),
		)
	);
}
add_action( 'after_setup_theme', 'advit_theme_setup' );

/**
 * Mark the Portals page menu item for its account-style navigation treatment.
 *
 * @param string[] $classes Menu item classes.
 * @param WP_Post  $item    Menu item post.
 * @return string[]
 */
function advit_theme_portal_nav_item_class( array $classes, WP_Post $item ): array {
	$portals_page = get_page_by_path( 'portals' );
	$is_portals   = $portals_page instanceof WP_Post && (int) $item->object_id === (int) $portals_page->ID;
	if ( ! $is_portals ) {
		$is_portals = 'advit portals' === strtolower( trim( wp_strip_all_tags( (string) $item->title ) ) );
	}

	if ( $is_portals && ! in_array( 'advit-nav-portal-item', $classes, true ) ) {
		$classes[] = 'advit-nav-portal-item';
	}

	if ( 'page' === (string) $item->object ) {
		$slug = (string) get_post_field( 'post_name', (int) $item->object_id );
		$icon_slugs = array(
			'pte-preparation'      => 'pte',
			'ielts-preparation'    => 'ielts',
			'duolingo-preparation' => 'duolingo',
			'education-consulting' => 'consulting',
			'other-courses'        => 'courses',
		);
		if ( isset( $icon_slugs[ $slug ] ) ) {
			$icon_class = 'advit-menu-icon-' . $icon_slugs[ $slug ];
			if ( ! in_array( $icon_class, $classes, true ) ) {
				$classes[] = $icon_class;
			}
		}
	}

	return $classes;
}
add_filter( 'nav_menu_css_class', 'advit_theme_portal_nav_item_class', 10, 2 );

/**
 * Enqueue self-hosted CSS and JS assets without any external CDN dependencies.
 *
 * @return void
 */
function advit_theme_enqueue_assets(): void {
	wp_enqueue_style(
		'advit-theme-main',
		ADVIT_THEME_URI . '/assets/css/main.css',
		array(),
		ADVIT_THEME_VERSION
	);

	wp_enqueue_script(
		'advit-theme-main',
		ADVIT_THEME_URI . '/assets/js/main.js',
		array(),
		ADVIT_THEME_VERSION,
		true
	);

	if ( is_front_page() ) {
		$hero         = advit_theme_get_hero_data();
		$destinations = array();
		if ( ! empty( $hero['destinations'] ) && is_array( $hero['destinations'] ) ) {
			foreach ( $hero['destinations'] as $dest ) {
				if ( ! empty( $dest['enabled'] ) && ! empty( $dest['country'] ) ) {
					$destinations[] = array(
						'country' => (string) $dest['country'],
						'caption' => (string) ( $dest['caption'] ?? '' ),
						'lat'     => (float) ( $dest['lat'] ?? 0 ),
						'lng'     => (float) ( $dest['lng'] ?? 0 ),
					);
				}
			}
		}

		wp_localize_script(
			'advit-theme-main',
			'advitHeroConfig',
			array(
				'enable3d'     => ! empty( $hero['enable_3d'] ),
				'speed'        => (string) ( $hero['animation_speed'] ?? 'normal' ),
				'showTrail'    => ! empty( $hero['show_trail'] ),
				'moduleUrl'    => ADVIT_THEME_URI . '/assets/js/hero-globe.js?ver=' . ADVIT_THEME_VERSION,
				'origin'       => array(
					'name' => (string) ( $hero['origin_city'] ?? 'Kathmandu' ),
					'lat'  => (float) ( $hero['origin_lat'] ?? 27.7172 ),
					'lng'  => (float) ( $hero['origin_lng'] ?? 85.3240 ),
				),
				'destinations' => $destinations,
			)
		);
	}
}
add_action( 'wp_enqueue_scripts', 'advit_theme_enqueue_assets' );

/**
 * Output dynamic brand CSS custom properties, favicon, and SEO metadata from Website Manager.
 *
 * @return void
 */
function advit_theme_head_meta(): void {
	$brand = advit_theme_get_brand_data();
	$navy  = sanitize_hex_color( (string) ( $brand['navy_color'] ?? '#0a1f44' ) ) ?: '#0a1f44';
	$acc   = sanitize_hex_color( (string) ( $brand['accent_color'] ?? '#956b00' ) ) ?: '#956b00';

	$radius = match ( (string) ( $brand['button_style'] ?? 'rounded' ) ) {
		'pill'   => '999px',
		'square' => '4px',
		default  => '10px',
	};

	$font_map = array(
		'system-sans'    => 'system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif',
		'geometric-sans' => '"Plus Jakarta Sans", "Avenir Next", "Segoe UI", system-ui, sans-serif',
		'classic-serif'  => 'Georgia, Cambria, "Times New Roman", Times, serif',
	);

	$h_font = $font_map[ (string) ( $brand['heading_font'] ?? 'system-sans' ) ] ?? $font_map['system-sans'];
	$b_font = $font_map[ (string) ( $brand['body_font'] ?? 'system-sans' ) ] ?? $font_map['system-sans'];

	printf(
		"<style id=\"advit-brand-vars\">:root{--advit-navy:%s;--advit-accent:%s;--advit-accent-hover:#765200;--advit-btn-radius:%s;--advit-font-heading:%s;--advit-font-body:%s;}</style>\n",
		esc_attr( $navy ),
		esc_attr( $acc ),
		esc_attr( $radius ),
		$h_font, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed internal map values.
		$b_font  // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed internal map values.
	);

	$favicon_id = (int) ( $brand['favicon_id'] ?? 0 );
	if ( $favicon_id > 0 ) {
		$fav_url = wp_get_attachment_image_url( $favicon_id, 'thumbnail' );
		if ( $fav_url ) {
			printf( "<link rel=\"icon\" href=\"%s\" />\n", esc_url( $fav_url ) );
		}
	}

	$seo_desc = advit_theme_get_current_seo_description();
	if ( '' !== $seo_desc ) {
		printf( "<meta name=\"description\" content=\"%s\" />\n", esc_attr( $seo_desc ) );
	}
}
add_action( 'wp_head', 'advit_theme_head_meta', 5 );

/**
 * Filter document title using Website Manager SEO title if configured for the current page.
 *
 * @param string $title Default title.
 * @return string
 */
function advit_theme_document_title( string $title ): string {
	$page_key = advit_theme_detect_page_key();
	if ( '' !== $page_key ) {
		$pg = advit_theme_get_page_data( $page_key );
		if ( ! empty( $pg['seo_title'] ) ) {
			return (string) $pg['seo_title'];
		}
	}
	return $title;
}
add_filter( 'pre_get_document_title', 'advit_theme_document_title' );
