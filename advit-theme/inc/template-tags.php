<?php
/**
 * Theme template helpers bridging ADVIT Education Management Website Store.
 *
 * @package Advit_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Return Hero settings from plugin store or clean fallback defaults.
 *
 * @return array<string, mixed>
 */
function advit_theme_get_hero_data(): array {
	if ( function_exists( 'advit_get_hero_settings' ) ) {
		$data = advit_get_hero_settings();
		if ( ! empty( $data ) ) {
			return $data;
		}
	}

	return array(
		'badge'           => 'PTE PREPARATION · IELTS & DUOLINGO TEST PREP',
		'headline'        => 'Your Global Journey Starts Here.',
		'paragraph'       => 'ADVIT is a PTE-focused education consultancy in Sahkhamul, Kathmandu. Get expert PTE Academic preparation, IELTS Academic and General coaching, Duolingo English Test practice, and personal guidance for your study-abroad plans.',
		'primary_label'   => 'Explore PTE Packages',
		'primary_url'     => '/#pte-packages',
		'secondary_label' => 'Talk to an Education Consultant',
		'secondary_url'   => '/contact-us/',
		'origin_city'     => 'Kathmandu',
		'origin_lat'      => 27.7172,
		'origin_lng'      => 85.3240,
		'enable_3d'       => (bool) get_theme_mod( 'advit_enable_3d_hero', true ),
		'animation_speed' => 'normal',
		'show_trail'      => true,
		'destinations'    => array(
			array( 'country' => 'Australia', 'caption' => 'IELTS & PTE accepted nationwide', 'lat' => -25.2744, 'lng' => 133.7751, 'enabled' => true ),
			array( 'country' => 'Canada', 'caption' => 'University & SDS pathways', 'lat' => 56.1304, 'lng' => -106.3468, 'enabled' => true ),
			array( 'country' => 'United Kingdom', 'caption' => 'Russell Group & UKVI prep', 'lat' => 55.3781, 'lng' => -3.4360, 'enabled' => true ),
			array( 'country' => 'United States', 'caption' => 'Undergraduate & graduate admissions', 'lat' => 37.0902, 'lng' => -95.7129, 'enabled' => true ),
			array( 'country' => 'New Zealand', 'caption' => 'Level 7–9 study pathways', 'lat' => -40.9006, 'lng' => 174.8860, 'enabled' => true ),
			array( 'country' => 'Ireland', 'caption' => 'Tech & business degree hubs', 'lat' => 53.1424, 'lng' => -7.6921, 'enabled' => true ),
		),
	);
}

/**
 * Return ordered Homepage sections.
 *
 * @return array<string, array<string, mixed>>
 */
function advit_theme_get_home_sections_data(): array {
	if ( function_exists( 'advit_get_home_sections' ) ) {
		return advit_get_home_sections();
	}
	return array();
}

/**
 * Return Contact & Social settings with legacy Customizer fallback.
 *
 * @return array<string, mixed>
 */
function advit_theme_get_contact_data(): array {
	if ( function_exists( 'advit_get_contact_settings' ) ) {
		return advit_get_contact_settings();
	}

	return array(
		'phone'         => (string) get_theme_mod( 'advit_phone', '9849027548' ),
		'phone_numbers' => array( (string) get_theme_mod( 'advit_phone', '9849027548' ) ),
		'email'         => (string) get_theme_mod( 'advit_email', 'info@advitglobaleducation.com' ),
		'address'       => (string) get_theme_mod( 'advit_address', 'Sahkhamul, Kathmandu, Nepal' ),
		'whatsapp'      => (string) get_theme_mod( 'advit_whatsapp', '+9779849027548' ),
		'whatsapp_numbers' => array( (string) get_theme_mod( 'advit_whatsapp', '+9779849027548' ) ),
		'facebook'      => (string) get_theme_mod( 'advit_facebook', '' ),
		'instagram'     => (string) get_theme_mod( 'advit_instagram', '' ),
		'youtube'       => (string) get_theme_mod( 'advit_youtube', '' ),
		'tiktok'        => '',
		'maps_url'      => (string) get_theme_mod( 'advit_maps_url', '' ),
		'opening_hours' => 'Sunday – Friday: 6:30 AM – 6:30 PM (Asia/Kathmandu)',
	);
}

/**
 * Return the configured package CTA URL or a WhatsApp link with package details.
 *
 * @param int $package_id Course package post ID.
 * @return string
 */
function advit_theme_get_package_cta_url( int $package_id ): string {
	$custom_url = trim( (string) get_post_meta( $package_id, '_advit_package_cta_url', true ) );
	if ( '' !== $custom_url ) {
		return advit_theme_resolve_url( $custom_url );
	}

	$contact          = advit_theme_get_contact_data();
	$whatsapp_numbers = isset( $contact['whatsapp_numbers'] ) && is_array( $contact['whatsapp_numbers'] )
		? $contact['whatsapp_numbers']
		: array( (string) ( $contact['whatsapp'] ?? '' ) );

	foreach ( $whatsapp_numbers as $whatsapp_number ) {
		$whatsapp_number = preg_replace( '/[^0-9]/', '', (string) $whatsapp_number );
		if ( '' === $whatsapp_number ) {
			continue;
		}

		$package_title = get_the_title( $package_id );
		$package_title = is_string( $package_title ) && '' !== trim( $package_title ) ? $package_title : __( 'course package', 'advit-theme' );
		$message       = sprintf(
			__( 'Hello ADVIT Global Education, I am interested in the %s package. Please share the current schedule and fees.', 'advit-theme' ),
			$package_title
		);

		return add_query_arg( 'text', $message, 'https://wa.me/' . $whatsapp_number );
	}

	return home_url( '/contact-us/' );
}

/**
 * Return Brand & Design settings with Customizer fallback.
 *
 * @return array<string, mixed>
 */
function advit_theme_get_brand_data(): array {
	if ( function_exists( 'advit_get_brand_settings' ) ) {
		return advit_get_brand_settings();
	}

	return array(
		'logo_id'      => 0,
		'favicon_id'   => 0,
		'header_tagline' => 'Learn with confidence. Go global.',
		'google_client_id' => '',
		'navy_color'   => (string) get_theme_mod( 'advit_navy_color', '#0a1f44' ),
		'accent_color' => (string) get_theme_mod( 'advit_accent_color', '#956b00' ),
		'heading_font' => 'system-sans',
		'body_font'    => 'system-sans',
		'button_style' => 'rounded',
		'header_style' => 'sticky',
		'footer_text'  => 'ADVIT Global Education — IELTS & PTE Preparation Institute in Nepal.',
		'footer_links' => array(),
	);
}

/**
 * Return active announcements for the current Asia/Kathmandu time.
 *
 * @return array<int, array<string, mixed>>
 */
function advit_theme_get_announcements_data(): array {
	if ( function_exists( 'advit_get_active_announcements' ) ) {
		return advit_get_active_announcements();
	}
	return array();
}

/**
 * Return Footer column settings.
 *
 * @return array<string, mixed>
 */
function advit_theme_get_menus_footer_data(): array {
	if ( function_exists( 'advit_get_menus_footer_settings' ) ) {
		return advit_get_menus_footer_settings();
	}
	return array( 'columns' => array() );
}

/**
 * Return Page content settings for a given page key.
 *
 * @param string $page_key Key from Advit_Website_Schema::get_page_definitions().
 * @return array<string, mixed>
 */
function advit_theme_get_page_data( string $page_key ): array {
	if ( function_exists( 'advit_get_page_content' ) ) {
		$pg = advit_get_page_content( $page_key );
		if ( ! empty( $pg ) ) {
			return $pg;
		}
	}
	return array(
		'title'           => get_the_title(),
		'intro'           => '',
		'banner_id'       => 0,
		'blocks'          => array(),
		'seo_title'       => '',
		'seo_description' => '',
	);
}

/**
 * Detect page key from current page template or slug.
 *
 * @return string
 */
function advit_theme_detect_page_key(): string {
	if ( is_home() && ! is_front_page() ) {
		return 'blog';
	}
	if ( ! is_page() ) {
		return '';
	}
	$template = (string) get_page_template_slug();
	$slug     = (string) get_post_field( 'post_name', get_queried_object_id() );

	$tpl_map = array(
		'templates/template-about.php'            => 'about',
		'templates/template-course-ielts.php'     => 'ielts',
		'templates/template-course-packages.php'  => 'courses',
		'templates/template-course-pte.php'       => 'pte',
		'templates/template-course-spoken.php'    => 'spoken_english',
		'templates/template-course-other.php'     => 'other_courses',
		'templates/template-teachers.php'         => 'teachers',
		'templates/template-success-stories.php'  => 'success_stories',
		'templates/template-testimonials.php'     => 'testimonials',
		'templates/template-mock-tests.php'       => 'mock_tests',
		'templates/template-contact.php'          => 'contact',
		'templates/template-online-admission.php' => 'online_admission',
		'templates/template-student-login.php'    => 'student_login',
		'templates/template-portal-access.php'    => 'portal_access',
	);
	if ( isset( $tpl_map[ $template ] ) ) {
		return $tpl_map[ $template ];
	}
	if ( 'privacy-policy' === $slug ) {
		return 'privacy_policy';
	}
	if ( 'terms-and-conditions' === $slug ) {
		return 'terms_conditions';
	}
	return '';
}

/**
 * Get current page SEO meta description if set.
 *
 * @return string
 */
function advit_theme_get_current_seo_description(): string {
	$key = advit_theme_detect_page_key();
	if ( '' === $key ) {
		return '';
	}
	$pg = advit_theme_get_page_data( $key );
	return (string) ( $pg['seo_description'] ?? '' );
}

/**
 * Format safe internal or external URL.
 *
 * @param string $url Raw URL or relative path.
 * @return string
 */
function advit_theme_resolve_url( string $url ): string {
	$url = trim( $url );
	if ( '' === $url ) {
		return home_url( '/' );
	}
	$parts = wp_parse_url( $url );
	if ( is_array( $parts ) && ! empty( $parts['host'] ) ) {
		$home_parts = wp_parse_url( home_url( '/' ) );
		if (
			is_array( $home_parts )
			&& ! empty( $home_parts['host'] )
			&& 0 === strcasecmp( (string) $parts['host'], (string) $home_parts['host'] )
		) {
			$path = (string) ( $parts['path'] ?? '/' );
			$home_path = untrailingslashit( (string) ( $home_parts['path'] ?? '' ) );
			if ( '' !== $home_path && str_starts_with( $path, $home_path . '/' ) ) {
				$path = substr( $path, strlen( $home_path ) );
			} elseif ( '' !== $home_path && $path === $home_path ) {
				$path = '/';
			}

			$relative_url = '' !== $path ? $path : '/';
			if ( ! empty( $parts['query'] ) ) {
				$relative_url .= '?' . $parts['query'];
			}
			if ( ! empty( $parts['fragment'] ) ) {
				$relative_url .= '#' . $parts['fragment'];
			}
			return advit_theme_resolve_url( $relative_url );
		}
	}
	if ( str_starts_with( $url, '/' ) && ! str_starts_with( $url, '//' ) ) {
		$parts = wp_parse_url( $url );
		if ( ! is_array( $parts ) ) {
			return home_url( '/' );
		}

		$path = (string) ( $parts['path'] ?? '/' );
		$destination = home_url( $path );
		if ( '/' !== $path ) {
			$page = get_page_by_path( trim( $path, '/' ) );
			if ( $page instanceof WP_Post ) {
				$destination = (string) get_permalink( $page );
			}
		}

		if ( ! empty( $parts['query'] ) ) {
			wp_parse_str( (string) $parts['query'], $query_args );
			if ( ! empty( $query_args ) ) {
				$destination = add_query_arg( $query_args, $destination );
			}
		}
		if ( ! empty( $parts['fragment'] ) ) {
			$destination .= '#' . sanitize_text_field( (string) $parts['fragment'] );
		}
		return $destination;
	}
	return esc_url( $url );
}

/**
 * Return small inline SVG icon for announcement strip & UI cards.
 *
 * @param string $name Icon name.
 * @return string Safe SVG markup.
 */
function advit_theme_icon_svg( string $name ): string {
	switch ( $name ) {
		case 'megaphone':
			return '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 11v2a1 1 0 0 0 1 1h3l7 4V6L7 10H4a1 1 0 0 0-1 1z"/><path d="M18 8a5 5 0 0 1 0 8"/></svg>';
		case 'calendar':
			return '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>';
		case 'award':
			return '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="8" r="6"/><path d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11"/></svg>';
		case 'info':
			return '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/></svg>';
		case 'book':
			return '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v17H6.5A2.5 2.5 0 0 0 4 22z"/><path d="M4 5.5v14A2.5 2.5 0 0 1 6.5 17H20M8 7h8M8 10h8"/></svg>';
		case 'laptop':
			return '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="4" y="4" width="16" height="12" rx="1.5"/><path d="M2 20h20l-2-4H4z"/></svg>';
		case 'clipboard':
			return '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="5" y="5" width="14" height="17" rx="2"/><path d="M9 5V3h6v2M8 11h8M8 15h8M8 18h5"/></svg>';
		case 'support':
			return '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 13v-2a8 8 0 0 1 16 0v2"/><path d="M4 13H3v4h4v-4H4zm16 0h1v4h-4v-4h3zM7 20h6"/></svg>';
		case 'globe':
			return '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/></svg>';
		default:
			return '';
	}
}
