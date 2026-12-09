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
 * Render the share control for a course package card when enabled for that package.
 *
 * @param int $post_id Package post ID.
 * @return void
 */
function advit_theme_render_package_share_button( int $post_id ): void {
	if ( '0' === (string) get_post_meta( $post_id, '_advit_package_share_enabled', true ) ) {
		return;
	}

	$page_id = get_queried_object_id();
	$course = (string) get_post_meta( $post_id, '_advit_package_course', true );
	if ( 'pte' === $course ) {
		$course_page = get_page_by_path( 'pte-preparation' );
		if ( $course_page && isset( $course_page->ID ) ) {
			$page_id = (int) $course_page->ID;
		}
	}

	$url = $page_id > 0 ? get_permalink( $page_id ) : false;
	if ( ! is_string( $url ) || '' === $url ) {
		return;
	}
	$url = add_query_arg( 'advit_package_share', (string) $post_id, $url );
	$url .= '#advit-package-' . $post_id;
	$title = get_the_title( $post_id );
	$facebook_share_url = add_query_arg( 'u', $url, 'https://www.facebook.com/sharer/sharer.php' );
	$whatsapp_share_url = add_query_arg( 'text', $title . ' ' . $url, 'https://api.whatsapp.com/send' );
	$x_share_url = add_query_arg( 'url', $url, 'https://twitter.com/intent/tweet' );
	$x_share_url = add_query_arg( 'text', $title, $x_share_url );
	$email_share_url = 'mailto:?subject=' . rawurlencode( $title ) . '&body=' . rawurlencode( $url );
	?>
	<button
		class="advit-package-share-button"
		type="button"
		data-advit-package-share
		data-share-url="<?php echo esc_url( $url ); ?>"
		data-copy-success="<?php echo esc_attr__( 'Package link copied.', 'advit-theme' ); ?>"
		data-copy-failure="<?php echo esc_attr__( 'Could not copy automatically. Select and copy the link.', 'advit-theme' ); ?>"
		data-share-success="<?php echo esc_attr__( 'Share option opened.', 'advit-theme' ); ?>"
		aria-label="<?php esc_attr_e( 'Share this course package', 'advit-theme' ); ?>"
		aria-haspopup="dialog"
		aria-expanded="false"
		title="<?php esc_attr_e( 'Share this course package', 'advit-theme' ); ?>"
	>
		<svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
			<circle cx="18" cy="5" r="3" />
			<circle cx="6" cy="12" r="3" />
			<circle cx="18" cy="19" r="3" />
			<path d="m8.7 10.6 6.6-4.2M8.7 13.4l6.6 4.2" />
		</svg>
	</button>
	<dialog class="advit-package-share-dialog" data-advit-package-share-dialog aria-label="<?php esc_attr_e( 'Share this package', 'advit-theme' ); ?>">
		<div class="advit-package-share-dialog-heading">
			<h2><?php esc_html_e( 'Share this package', 'advit-theme' ); ?></h2>
			<button class="advit-package-share-close" type="button" data-package-share-close aria-label="<?php esc_attr_e( 'Close share options', 'advit-theme' ); ?>">&times;</button>
		</div>
		<div class="advit-package-share-copy">
			<input type="url" value="<?php echo esc_attr( $url ); ?>" readonly data-package-share-url aria-label="<?php esc_attr_e( 'Package link', 'advit-theme' ); ?>">
			<button class="advit-package-share-action is-copy" type="button" data-package-share-copy><?php esc_html_e( 'Copy link', 'advit-theme' ); ?></button>
		</div>
		<p class="advit-package-share-feedback" data-package-share-feedback aria-live="polite"></p>
		<div class="advit-package-share-options">
			<a class="advit-package-share-action" href="<?php echo esc_url( $whatsapp_share_url ); ?>" target="_blank" rel="noopener noreferrer" data-package-share-link><?php esc_html_e( 'WhatsApp', 'advit-theme' ); ?></a>
			<a class="advit-package-share-action" href="<?php echo esc_url( $facebook_share_url ); ?>" target="_blank" rel="noopener noreferrer" data-package-share-link><?php esc_html_e( 'Facebook', 'advit-theme' ); ?></a>
			<a class="advit-package-share-action" href="<?php echo esc_url( $x_share_url ); ?>" target="_blank" rel="noopener noreferrer" data-package-share-link><?php esc_html_e( 'X', 'advit-theme' ); ?></a>
			<a class="advit-package-share-action" href="<?php echo esc_url( $email_share_url ); ?>" data-package-share-link><?php esc_html_e( 'Email', 'advit-theme' ); ?></a>
		</div>
	</dialog>
	<?php
}

/**
 * Return the published, share-enabled package requested for social metadata.
 *
 * @return int
 */
function advit_theme_get_shared_package_id(): int {
	$post_id = (int) get_query_var( 'advit_package_share' );
	if (
		$post_id <= 0
		|| 'advit_course_package' !== get_post_type( $post_id )
		|| 'publish' !== get_post_status( $post_id )
		|| '0' === (string) get_post_meta( $post_id, '_advit_package_share_enabled', true )
	) {
		return 0;
	}

	return $post_id;
}

/**
 * Return the title and excerpt for the package requested by a share link.
 *
 * @return array{title:string,description:string}
 */
function advit_theme_get_shared_package_metadata(): array {
	$post_id = advit_theme_get_shared_package_id();
	if ( $post_id <= 0 ) {
		return array(
			'title' => '',
			'description' => '',
		);
	}

	return array(
		'title' => trim( wp_strip_all_tags( get_the_title( $post_id ) ) ),
		'description' => trim( wp_strip_all_tags( get_the_excerpt( $post_id ) ) ),
	);
}

/**
 * Return Contact & Social settings with legacy Customizer fallback.
 *
 * @return array<string, mixed>
 */
function advit_theme_get_contact_data(): array {
	if ( function_exists( 'advit_get_contact_settings' ) ) {
		$contact = advit_get_contact_settings();
	} else {
		$contact = array(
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
			'location_map_title' => 'Find Us on the Map',
			'location_video_title' => 'Watch How to Reach Us',
			'location_cards_gap' => 24,
			'location_card_padding' => 22,
			'location_video_id' => 0,
			'location_video_poster_id' => 0,
			'opening_hours' => 'Sunday – Friday: 6:30 AM – 6:30 PM (Asia/Kathmandu)',
		);
	}

	if ( class_exists( 'Advit_Account_Management' ) ) {
		$contact['email'] = Advit_Account_Management::admin_notification_email();
	}

	return $contact;
}

/**
 * Convert a Google Maps location link into a safe embeddable URL.
 *
 * @param string $maps_url Configured Google Maps link.
 * @param string $address  Contact address used when no map link is configured.
 * @return string
 */
function advit_theme_google_maps_embed_url( string $maps_url, string $address = '' ): string {
	$maps_url = trim( $maps_url );
	$fallback_url = '' !== trim( $address )
		? 'https://www.google.com/maps?' . http_build_query( array( 'q' => trim( $address ), 'output' => 'embed' ), '', '&', PHP_QUERY_RFC3986 )
		: '';
	if ( '' === $maps_url ) {
		return $fallback_url;
	}

	$parts = parse_url( $maps_url );
	if (
		! is_array( $parts )
		|| 'https' !== strtolower( (string) ( $parts['scheme'] ?? '' ) )
		|| isset( $parts['user'] )
		|| isset( $parts['pass'] )
		|| isset( $parts['port'] )
	) {
		return $fallback_url;
	}

	$host = strtolower( (string) ( $parts['host'] ?? '' ) );
	if ( ! preg_match( '/^(?:(?:www|maps)\.)?google\.(?:com|[a-z]{2}(?:\.[a-z]{2})?)$/', $host ) ) {
		return $fallback_url;
	}

	$path = (string) ( $parts['path'] ?? '' );
	if ( preg_match( '#/maps/(?:d/)?embed(?:/|$)#', $path ) ) {
		return esc_url( $maps_url );
	}

	$query = array();
	parse_str( (string) ( $parts['query'] ?? '' ), $query );
	$location = '';
	foreach ( array( 'q', 'query', 'destination', 'daddr', 'll', 'center' ) as $query_key ) {
		if ( ! empty( $query[ $query_key ] ) && is_string( $query[ $query_key ] ) ) {
			$location = $query[ $query_key ];
			break;
		}
	}

	if ( '' === $location && preg_match( '#/maps/place/([^/]+)#', $path, $match ) ) {
		$location = urldecode( $match[1] );
	}

	if ( '' === $location && preg_match( '#/maps/dir/(?:[^/]+/)?([^/]+)#', $path, $match ) ) {
		$location = urldecode( $match[1] );
	}

	if ( '' === $location && preg_match( '/@(-?\d+(?:\.\d+)?,-?\d+(?:\.\d+)?)/', $path, $match ) ) {
		$location = $match[1];
	}

	if ( '' === $location ) {
		return $fallback_url;
	}

	return 'https://www.google.com/maps?' . http_build_query( array( 'q' => $location, 'output' => 'embed' ), '', '&', PHP_QUERY_RFC3986 );
}

/**
 * Normalize configured WhatsApp numbers to unique international digits.
 *
 * @param array<int, string> $numbers Configured WhatsApp numbers.
 * @return array<int, string>
 */
function advit_theme_normalize_whatsapp_numbers( array $numbers ): array {
	$normalized = array();
	foreach ( $numbers as $number ) {
		$digits = preg_replace( '/[^0-9]/', '', (string) $number );
		if ( '' !== $digits ) {
			$normalized[ $digits ] = $digits;
		}
	}

	return array_values( $normalized );
}

/**
 * Build a WhatsApp chat URL with a prefilled message.
 *
 * @param string $number  WhatsApp phone number.
 * @param string $message Prefilled message.
 * @return string
 */
function advit_theme_get_whatsapp_chat_url( string $number, string $message = '' ): string {
	$digits = preg_replace( '/[^0-9]/', '', $number );
	if ( '' === $digits ) {
		return '';
	}

	if ( '' === trim( $message ) ) {
		$message = __( 'Hello ADVIT Global Education, I would like to know more about your courses and services.', 'advit-theme' );
	}

	return add_query_arg( 'text', $message, 'https://wa.me/' . $digits );
}

/**
 * Build a WhatsApp booking URL for a custom homepage card.
 *
 * @param string $card_title Custom card title.
 * @return string
 */
function advit_theme_get_custom_card_whatsapp_url( string $card_title ): string {
	$contact = advit_theme_get_contact_data();
	$number  = trim( (string) ( $contact['package_whatsapp'] ?? '' ) );
	if ( '' === $number ) {
		$numbers = isset( $contact['whatsapp_numbers'] ) && is_array( $contact['whatsapp_numbers'] )
			? $contact['whatsapp_numbers']
			: array( (string) ( $contact['whatsapp'] ?? '' ) );
		$number = (string) ( reset( $numbers ) ?: '' );
	}

	if ( '' === preg_replace( '/[^0-9]/', '', $number ) ) {
		return home_url( '/contact-us/' );
	}

	$message = sprintf(
		__( 'Hello ADVIT Global Education, I would like to book %s. Please share the current availability and details.', 'advit-theme' ),
		$card_title
	);
	return advit_theme_get_whatsapp_chat_url( $number, $message );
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
	$package_whatsapp = preg_replace( '/[^0-9]/', '', (string) ( $contact['package_whatsapp'] ?? '' ) );
	$whatsapp_numbers = isset( $contact['whatsapp_numbers'] ) && is_array( $contact['whatsapp_numbers'] )
		? $contact['whatsapp_numbers']
		: array( (string) ( $contact['whatsapp'] ?? '' ) );
	if ( '' !== $package_whatsapp ) {
		$whatsapp_numbers = array( $package_whatsapp );
	}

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
		'header_background_color' => '#fffdf8',
		'header_background_opacity' => 95,
		'header_height' => 82,
		'header_logo_height' => 56,
		'header_tagline_color' => '#51607a',
		'header_tagline_font_size' => 12,
		'menu_text_color' => '#14223b',
		'menu_font_size' => 15,
		'menu_hover_text_color' => '#956b00',
		'menu_item_background_color' => '#fffdf8',
		'menu_item_hover_background_color' => '#f4ecde',
		'menu_item_gap' => 16,
		'menu_item_padding_x' => 4,
		'menu_item_padding_y' => 6,
		'menu_item_radius' => 8,
		'submenu_background_color' => '#fffdf8',
		'submenu_text_color' => '#14223b',
		'submenu_hover_text_color' => '#956b00',
		'submenu_hover_background_color' => '#f4ecde',
		'mobile_menu_background_color' => '#fffdf8',
		'mobile_menu_width' => 360,
		'menu_button_background_color' => '#956b00',
		'menu_button_text_color' => '#ffffff',
		'menu_button_hover_background_color' => '#0a1f44',
		'menu_button_hover_text_color' => '#ffffff',
		'menu_button_padding_x' => 14,
		'menu_button_padding_y' => 8,
		'menu_button_height' => 40,
		'menu_button_radius' => 10,
		'menu_item_styles' => array(),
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
 * Return the nearest future PTE or IELTS class schedule.
 *
 * @param DateTimeImmutable|null $now Current time for deterministic tests.
 * @return array{course:string,title:string,mode:string,start:DateTimeImmutable}|null
 */
function advit_theme_get_next_class_schedule( ?DateTimeImmutable $now = null ): ?array {
	$timezone = new DateTimeZone( 'Asia/Kathmandu' );
	$now      = $now instanceof DateTimeImmutable ? $now->setTimezone( $timezone ) : new DateTimeImmutable( 'now', $timezone );
	$modes    = array(
		'demo' => __( 'Demo class', 'advit-theme' ),
		'online' => __( 'Online class', 'advit-theme' ),
		'physical' => __( 'Physical class', 'advit-theme' ),
		'hybrid' => __( 'Hybrid class', 'advit-theme' ),
		'other' => __( 'Other class', 'advit-theme' ),
	);
	$upcoming = null;

	foreach ( array( 'pte' => 'PTE', 'ielts' => 'IELTS' ) as $page_key => $course ) {
		$page = advit_theme_get_page_data( $page_key );
		$start_at = trim( (string) ( $page['class_start_at'] ?? '' ) );
		if ( empty( $page['class_start_enabled'] ) || '' === $start_at ) {
			continue;
		}

		$start  = DateTimeImmutable::createFromFormat( '!Y-m-d\TH:i', $start_at, $timezone );
		$errors = DateTimeImmutable::getLastErrors();
		if (
			! $start instanceof DateTimeImmutable
			|| ( false !== $errors && ( 0 < $errors['warning_count'] || 0 < $errors['error_count'] ) )
			|| $start->format( 'Y-m-d\TH:i' ) !== $start_at
		) {
			continue;
		}

		if ( $start <= $now ) {
			if ( 'weekly' !== sanitize_key( (string) ( $page['class_start_repeat'] ?? 'none' ) ) ) {
				continue;
			}
			while ( $start <= $now ) {
				$start = $start->modify( '+7 days' );
			}
		}

		if ( null === $upcoming || $start < $upcoming['start'] ) {
			$mode_key = sanitize_key( (string) ( $page['class_start_mode'] ?? 'demo' ) );
			$upcoming = array(
				'course' => $course,
				'title' => trim( (string) ( $page['class_start_title'] ?? '' ) ),
				'mode' => $modes[ $mode_key ] ?? $modes['demo'],
				'start' => $start,
			);
		}
	}

	return $upcoming;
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

	if ( 'education-consulting' === $slug ) {
		return 'education_consulting';
	}

	$tpl_map = array(
		'templates/template-about.php'            => 'about',
		'templates/template-education-consulting.php' => 'education_consulting',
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
 * Get the best available raster image for social link previews.
 *
 * @return array{url:string,width:int,height:int,mime:string}
 */
function advit_theme_get_social_share_image(): array {
	$image_ids = array();
	$queried_id = (int) get_queried_object_id();
	$shared_package_id = advit_theme_get_shared_package_id();

	if ( $shared_package_id > 0 ) {
		$image_ids[] = (int) get_post_thumbnail_id( $shared_package_id );
	}

	if ( is_singular() && $queried_id > 0 ) {
		$image_ids[] = (int) get_post_thumbnail_id( $queried_id );
	}

	$page_key = advit_theme_detect_page_key();
	if ( '' !== $page_key ) {
		$page = advit_theme_get_page_data( $page_key );
		$image_ids[] = (int) ( $page['banner_id'] ?? 0 );
	}

	$brand = advit_theme_get_brand_data();
	foreach ( array( 'social_share_image_id', 'logo_id', 'favicon_id' ) as $field ) {
		$image_ids[] = (int) ( $brand[ $field ] ?? 0 );
	}
	$image_ids[] = (int) get_option( 'site_icon', 0 );

	foreach ( array_unique( $image_ids ) as $image_id ) {
		if ( $image_id <= 0 ) {
			continue;
		}

		$mime = (string) get_post_mime_type( $image_id );
		if ( ! in_array( $mime, array( 'image/jpeg', 'image/png' ), true ) ) {
			continue;
		}

		$image = wp_get_attachment_image_src( $image_id, 'full' );
		if ( ! is_array( $image ) || empty( $image[0] ) ) {
			continue;
		}

		return array(
			'url' => (string) $image[0],
			'width' => (int) ( $image[1] ?? 0 ),
			'height' => (int) ( $image[2] ?? 0 ),
			'mime' => $mime,
		);
	}

	return array();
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
		case 'graduation-cap':
			return '<svg width="40" height="40" viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m4 17 20-10 20 10-20 10L4 17Z"/><path d="M12 21v10c7 5 17 5 24 0V21M44 18v12"/></svg>';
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
		case 'books':
			return '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M3 5.5A2.5 2.5 0 0 1 5.5 3H10v17H5.5A2.5 2.5 0 0 0 3 22zM14 4h6v16h-6zM5 7h3M5 10h3M15 8h4M15 11h4M13 20h8"/></svg>';
		case 'teacher':
			return '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="18" height="13" rx="1.5"/><path d="M8 21h8M12 16v5M7 10l3-3 3 3M10 7v5M15 8h3M15 11h3"/></svg>';
		case 'computer':
			return '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="18" height="14" rx="1.5"/><path d="M8 21h8M12 17v4M2 21h20"/></svg>';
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

/**
 * Render a homepage section heading with its saved per-section design.
 *
 * @param array<string, mixed> $design Heading appearance settings.
 * @param string               $title  Heading text.
 * @param string               $body   Supporting description.
 * @param string               $kicker Optional text above the heading.
 * @return void
 */
function advit_theme_render_home_section_heading( array $design, string $title, string $body = '', string $kicker = '' ): void {
	$styles = array( 'banner', 'outline', 'gradient', 'minimal' );
	$style_value = (string) ( $design['style'] ?? 'banner' );
	$style = in_array( $style_value, $styles, true ) ? $style_value : 'banner';
	$icons = array( 'auto', 'graduation-cap', 'book', 'books', 'teacher', 'computer', 'globe', 'award', 'none' );
	$icon_value = (string) ( $design['icon'] ?? 'auto' );
	$icon = in_array( $icon_value, $icons, true ) ? $icon_value : 'auto';
	if ( 'auto' === $icon ) {
		$heading_text = strtolower( wp_strip_all_tags( $title ) );
		if ( false !== strpos( $heading_text, 'teacher' ) || false !== strpos( $heading_text, 'instructor' ) ) {
			$icon = 'teacher';
		} elseif ( false !== strpos( $heading_text, 'class' ) || false !== strpos( $heading_text, 'exam' ) || false !== strpos( $heading_text, 'schedule' ) ) {
			$icon = 'computer';
		} elseif ( false !== strpos( $heading_text, 'material' ) || false !== strpos( $heading_text, 'resource' ) || false !== strpos( $heading_text, 'book' ) ) {
			$icon = 'books';
		} else {
			$icon = 'graduation-cap';
		}
	}
	$text_effect_value = (string) ( $design['text_effect'] ?? '3d' );
	$text_effect = in_array( $text_effect_value, array( 'flat', '3d' ), true ) ? $text_effect_value : '3d';
	$font_families = array(
		'system-sans'    => 'system-ui, -apple-system, "Segoe UI", sans-serif',
		'geometric-sans' => '"Avenir Next", "Segoe UI", sans-serif',
		'classic-serif'  => 'Georgia, "Times New Roman", serif',
	);
	$font_family = $font_families[ (string) ( $design['font_family'] ?? 'geometric-sans' ) ] ?? $font_families['geometric-sans'];
	$font_weight_value = (string) ( $design['font_weight'] ?? '800' );
	$font_weight = in_array( $font_weight_value, array( '500', '600', '700', '800', '900' ), true ) ? $font_weight_value : '800';
	$font_size = max( 18, min( 56, (int) ( $design['font_size'] ?? 42 ) ) );
	$height = max( 60, min( 180, (int) ( $design['height'] ?? 104 ) ) );
	$border_width = max( 0, min( 10, (int) ( $design['border_width'] ?? 3 ) ) );
	$border_radius = max( 0, min( 48, (int) ( $design['border_radius'] ?? 18 ) ) );
	$text_color = sanitize_hex_color( (string) ( $design['text_color'] ?? '#ffffff' ) ) ?: '#ffffff';
	$background_start = sanitize_hex_color( (string) ( $design['background_start'] ?? '#071a37' ) ) ?: '#071a37';
	$background_end = sanitize_hex_color( (string) ( $design['background_end'] ?? '#123f77' ) ) ?: '#123f77';
	$border_color = sanitize_hex_color( (string) ( $design['border_color'] ?? '#e7b943' ) ) ?: '#e7b943';
	$heading_style = implode(
		';',
		array(
			'--advit-home-heading-font-family:' . $font_family,
			'--advit-home-heading-font-size:' . $font_size . 'px',
			'--advit-home-heading-font-weight:' . $font_weight,
			'--advit-home-heading-height:' . $height . 'px',
			'--advit-home-heading-text-color:' . $text_color,
			'--advit-home-heading-bg-start:' . $background_start,
			'--advit-home-heading-bg-end:' . $background_end,
			'--advit-home-heading-border-color:' . $border_color,
			'--advit-home-heading-border-width:' . $border_width . 'px',
			'--advit-home-heading-border-radius:' . $border_radius . 'px',
		)
	);
	?>
	<div class="advit-section-head advit-home-section-head advit-home-heading--<?php echo esc_attr( $style ); ?>">
		<?php if ( '' !== trim( $kicker ) ) : ?>
			<span class="advit-package-kicker"><?php echo esc_html( $kicker ); ?></span>
		<?php endif; ?>
		<?php if ( '' !== trim( $title ) ) : ?>
			<h2 style="<?php echo esc_attr( $heading_style ); ?>">
				<?php if ( 'none' !== $icon ) : ?>
					<span class="advit-home-heading-icon" data-icon="<?php echo esc_attr( $icon ); ?>"><?php echo advit_theme_icon_svg( $icon ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icon name is allowlisted and returns static SVG. ?></span>
				<?php endif; ?>
				<span class="advit-home-heading-title<?php echo '3d' === $text_effect ? ' advit-home-heading-title--3d' : ''; ?>"><?php echo esc_html( $title ); ?></span>
			</h2>
		<?php endif; ?>
		<?php if ( '' !== trim( $body ) ) : ?>
			<p><?php echo esc_html( $body ); ?></p>
		<?php endif; ?>
	</div>
	<?php
}
