<?php
/**
 * Unit tests for ADVIT Education Management Website Content Manager,
 * sanitisers, Asia/Kathmandu announcement scheduling, Customizer migration,
 * RBAC capabilities, and audit chain integrity.
 *
 * Run standalone: php advit-education-management/tests/test-website-manager.php
 *
 * @package Advit_EMS
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/../../' );
}

if ( ! function_exists( 'mb_substr' ) ) {
	function mb_substr( string $value, int $start, ?int $length = null, ?string $encoding = null ): string {
		return substr( $value, $start, $length );
	}
}

// Lightweight WordPress function shims when running outside a live WP bootstrap.
if ( ! function_exists( '__' ) ) {
	$GLOBALS['advit_test_options']    = array();
	$GLOBALS['advit_test_theme_mods'] = array();
	$GLOBALS['advit_test_posts']      = array();
	$GLOBALS['advit_test_mimes']      = array();
	$GLOBALS['advit_test_post_meta']  = array();

	class WP_Error {
		private string $code;
		private string $message;
		public function __construct( string $code = '', string $message = '' ) {
			$this->code    = $code;
			$this->message = $message;
		}
		public function get_error_code(): string { return $this->code; }
		public function get_error_message(): string { return $this->message; }
	}

	class WP_Post {
		public int $ID = 0;
		public string $post_type = 'attachment';
	}

	class Advit_Test_WPDB {
		public string $prefix = 'wp_';
		public int $insert_id = 0;

		public function prepare( string $query, string $value ): string {
			return str_replace( '%s', "'" . addslashes( $value ) . "'", $query );
		}

		public function get_var( string $query ): string {
			return str_starts_with( $query, 'SHOW TABLES LIKE' ) ? 'wp_advit_audit_logs' : '';
		}

		public function insert( string $table, array $data, array $formats ): int {
			$this->insert_id++;
			return 1;
		}
	}

	$GLOBALS['wpdb'] = new Advit_Test_WPDB();

	function is_wp_error( mixed $thing ): bool { return $thing instanceof WP_Error; }
	function __( string $t, string $d = 'default' ): string { return $t; }
	function sanitize_text_field( string $str ): string {
		$str = strip_tags( $str );
		return trim( preg_replace( '/[\r\n\t]+/', ' ', $str ) ?? '' );
	}
	function sanitize_textarea_field( string $str ): string {
		return trim( strip_tags( $str ) );
	}
	function sanitize_key( string $key ): string {
		return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( $key ) ) ?? '';
	}
	function sanitize_email( string $email ): string {
		return filter_var( trim( $email ), FILTER_SANITIZE_EMAIL ) ?: '';
	}
	function is_email( string $email ): bool {
		return false !== filter_var( $email, FILTER_VALIDATE_EMAIL );
	}
	function sanitize_hex_color( string $color ): ?string {
		return preg_match( '/^#[a-fA-F0-9]{6}$/', $color ) ? $color : null;
	}
	function esc_url_raw( string $url, array $protocols = array( 'http', 'https' ) ): string {
		$url = trim( $url );
		if ( '' === $url ) return '';
		$parts = parse_url( $url );
		if ( ! is_array( $parts ) || empty( $parts['scheme'] ) || ! in_array( strtolower( $parts['scheme'] ), $protocols, true ) ) {
			return '';
		}
		return filter_var( $url, FILTER_SANITIZE_URL ) ?: '';
	}
	function wp_kses( string $string, array $allowed_html ): string {
		$allowed = '<' . implode( '><', array_keys( $allowed_html ) ) . '>';
		$stripped = strip_tags( $string, $allowed );
		return preg_replace( '/\s+on[a-z]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $stripped ) ?? '';
	}
	function wp_strip_all_tags( string $string ): string { return strip_tags( $string ); }
	function wp_json_encode( mixed $data, int $flags = 0 ): string|false { return json_encode( $data, $flags ); }
	function get_option( string $name, mixed $default = false ): mixed { return $GLOBALS['advit_test_options'][ $name ] ?? $default; }
	function update_option( string $name, mixed $value, bool $autoload = false ): bool { $GLOBALS['advit_test_options'][ $name ] = $value; return true; }
	function delete_option( string $name ): bool { unset( $GLOBALS['advit_test_options'][ $name ] ); return true; }
	function delete_transient( string $name ): bool { return true; }
	function add_action( string $hook, callable|array $cb, int $p = 10 ): void {}
	function get_theme_mod( string $name, mixed $default = false ): mixed { return $GLOBALS['advit_test_theme_mods'][ $name ] ?? $default; }
	function get_post( int $id ): ?WP_Post { return $GLOBALS['advit_test_posts'][ $id ] ?? null; }
	function get_post_meta( int $post_id, string $key, bool $single = false ): mixed { return $GLOBALS['advit_test_post_meta'][ $post_id ][ $key ] ?? ''; }
	function update_post_meta( int $post_id, string $key, mixed $value ): bool { $GLOBALS['advit_test_post_meta'][ $post_id ][ $key ] = $value; return true; }
	function get_post_mime_type( int $id ): string|false { return $GLOBALS['advit_test_mimes'][ $id ] ?? false; }
	function get_current_user_id(): int { return 1; }
	function current_user_can( string $capability, int $post_id = 0 ): bool { return 'edit_post' === $capability; }
	function wp_verify_nonce( string $nonce, string $action ): bool { return 'test-nonce' === $nonce && 'advit_cpt_meta_save' === $action; }
	function wp_unslash( string $value ): string { return $value; }
	function wp_nonce_field( string $action, string $name ): void {}
	function esc_attr( string $text ): string { return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' ); }
	function esc_attr_e( string $text, string $domain = 'default' ): void { echo esc_attr( $text ); }
	function esc_html( string $text ): string { return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' ); }
	function esc_html_e( string $text, string $domain = 'default' ): void { echo htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' ); }
	function esc_textarea( string $text ): string { return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' ); }
	function checked( mixed $checked, mixed $current = true, bool $display = true ): string {
		$result = ( (string) $checked === (string) $current ) ? 'checked="checked"' : '';
		if ( $display ) echo $result;
		return $result;
	}
	function selected( mixed $selected, mixed $current = true, bool $display = true ): string {
		$result = ( (string) $selected === (string) $current ) ? 'selected="selected"' : '';
		if ( $display ) echo $result;
		return $result;
	}
}

require_once dirname( __DIR__ ) . '/includes/class-advit-audit.php';
require_once dirname( __DIR__ ) . '/includes/class-advit-cpt.php';
require_once dirname( __DIR__ ) . '/includes/website/class-advit-website-schema.php';
require_once dirname( __DIR__ ) . '/includes/website/class-advit-website-store.php';

$passed = 0;
$failed = 0;

function advit_assert( bool $cond, string $label ): void {
	global $passed, $failed;
	if ( $cond ) {
		++$passed;
		echo "[PASS] {$label}\n";
	} else {
		++$failed;
		echo "[FAIL] {$label}\n";
	}
}

$destination_presets = Advit_Website_Schema::get_destination_presets();
advit_assert( count( $destination_presets ) >= 200, 'Destination presets include all available World Bank country and territory locations' );
advit_assert( isset( $destination_presets['npl'] ) && 'Nepal' === $destination_presets['npl']['country'] && 27.7172 === $destination_presets['npl']['lat'] && 85.324 === $destination_presets['npl']['lng'], 'Nepal preset points to Kathmandu' );

$package_post = new WP_Post();
$package_post->ID = 987;
$package_post->post_type = 'advit_course_package';
ob_start();
Advit_CPT::render_course_package_meta_box( $package_post );
$package_meta_box = (string) ob_get_clean();
advit_assert( str_contains( $package_meta_box, 'name="advit_package_share_enabled" value="1" checked="checked"' ), 'Course package sharing is enabled by default in the editor' );
$GLOBALS['advit_test_post_meta'][987]['_advit_package_share_enabled'] = '0';
ob_start();
Advit_CPT::render_course_package_meta_box( $package_post );
$package_meta_box = (string) ob_get_clean();
advit_assert( str_contains( $package_meta_box, 'name="advit_package_share_enabled" value="1"' ) && ! str_contains( $package_meta_box, 'name="advit_package_share_enabled" value="1" checked="checked"' ), 'Course package sharing can be hidden from the editor' );
$_POST = array(
	'advit_cpt_meta_nonce' => 'test-nonce',
	'advit_package_share_enabled' => '1',
);
Advit_CPT::save_meta_boxes( 987, $package_post );
advit_assert( '1' === $GLOBALS['advit_test_post_meta'][987]['_advit_package_share_enabled'], 'Course package share visibility is saved when enabled' );
$_POST = array( 'advit_cpt_meta_nonce' => 'test-nonce' );
Advit_CPT::save_meta_boxes( 987, $package_post );
advit_assert( '0' === $GLOBALS['advit_test_post_meta'][987]['_advit_package_share_enabled'], 'Course package share visibility is saved when disabled' );
$_POST = array();

// 1. Sanitiser Tests (XSS, Long Strings, Hex, URL, SVG rejection).
$xss_text = Advit_Website_Schema::sanitize_field( '<script>alert(1)</script>Hello " onmouseover=alert(1)', 'text' );
advit_assert( ! str_contains( $xss_text, '<script>' ), 'Text sanitiser strips script tags' );

$xss_rich = Advit_Website_Schema::sanitize_field( '<p onclick="alert(1)">Safe</p><script>evil()</script>', 'rich_text' );
advit_assert( str_contains( $xss_rich, '<p>Safe</p>' ) && ! str_contains( $xss_rich, 'onclick' ) && ! str_contains( $xss_rich, '<script>' ), 'Rich text wp_kses strips event handlers and script tags' );

$long_str = Advit_Website_Schema::sanitize_field( str_repeat( 'A', 500 ), 'text', array( 'max_len' => 120 ) );
advit_assert( 120 === strlen( $long_str ), 'Text sanitiser enforces max_len truncation' );

$bad_hex = Advit_Website_Schema::sanitize_field( 'not-a-color', 'hex_color', array( 'default' => '#0a1f44' ) );
advit_assert( '#0a1f44' === $bad_hex, 'Invalid hex color falls back to default' );

$bad_url = Advit_Website_Schema::sanitize_field( 'javascript:alert(1)', 'url' );
advit_assert( '' === $bad_url, 'URL sanitiser rejects javascript: URI' );

$rel_url = Advit_Website_Schema::sanitize_field( '/online-admission/', 'url' );
advit_assert( '/online-admission/' === $rel_url, 'URL sanitiser preserves clean relative paths' );

$brand_settings = Advit_Website_Schema::sanitize_brand(
	array(
		'header_tagline' => 'Go global with confidence',
		'design_credit' => '<strong>Designed by ADVIT</strong>',
		'google_client_id' => 'client-id.apps.googleusercontent.com',
		'header_background_color' => '#123456',
		'menu_text_color' => 'not-a-color',
		'menu_font_size' => 99,
		'mobile_menu_width' => 200,
		'header_background_opacity' => 20,
		'menu_button_height' => 90,
		'menu_item_styles' => array(
			'42' => array(
				'enabled' => '1',
				'text_color' => '#123456',
				'background_color' => 'invalid',
				'hover_text_color' => '#ffffff',
				'hover_background_color' => '#abcdef',
			),
			'43' => array(
				'enabled' => '0',
				'text_color' => '#000000',
			),
		),
	)
);
advit_assert( 'Go global with confidence' === $brand_settings['header_tagline'], 'Brand settings retain the editable header tagline' );
advit_assert( 'Designed by ADVIT' === $brand_settings['design_credit'], 'Design credit is plain-text sanitized and editable' );
advit_assert( '#123456' === $brand_settings['header_background_color'] && '#14223b' === $brand_settings['menu_text_color'], 'Header and navigation colours are sanitized with safe defaults' );
advit_assert( 22 === $brand_settings['menu_font_size'] && 260 === $brand_settings['mobile_menu_width'], 'Navigation font size and mobile width are safely bounded' );
advit_assert( 70 === $brand_settings['header_background_opacity'] && 64 === $brand_settings['menu_button_height'], 'Header opacity and dashboard button size are safely bounded' );
advit_assert( array( 42 ) === array_keys( $brand_settings['menu_item_styles'] ) && '#fffdf8' === $brand_settings['menu_item_styles'][42]['background_color'], 'Per-item menu colours are sanitized and disabled items are discarded' );

$contact_settings = Advit_Website_Schema::sanitize_contact(
	array(
		'phone_numbers' => array( '+977 9800000000', '+977 9800000000', 'not a phone' ),
		'whatsapp_numbers' => array( '+977 9811111111', '+977 9822222222' ),
		'package_whatsapp' => '+977 9833333333',
		'whatsapp_url' => 'https://wa.me/9779811111111',
	)
);
advit_assert( array( '+977 9800000000' ) === $contact_settings['phone_numbers'], 'Phone repeater removes duplicates and invalid values' );
advit_assert( 2 === count( $contact_settings['whatsapp_numbers'] ), 'WhatsApp repeater keeps multiple valid contacts' );
advit_assert( '+977 9833333333' === $contact_settings['package_whatsapp'], 'Package WhatsApp contact is stored separately from floating-button numbers' );
advit_assert( 'https://wa.me/9779811111111' === $contact_settings['whatsapp_url'], 'WhatsApp profile URL is editable and sanitized' );
$home_defaults = Advit_Website_Schema::get_defaults()['home_sections'];
advit_assert( ! empty( $home_defaults['statistics']['enabled'] ) && 1 === $home_defaults['statistics']['order'], 'Homepage statistics are enabled by default and included in section ordering' );
advit_assert( ! empty( $home_defaults['pte_packages']['enabled'] ) && 2 === $home_defaults['pte_packages']['order'], 'PTE packages are enabled and ordered immediately after homepage statistics' );
advit_assert( '' === $home_defaults['custom_cards']['admin_label'], 'Homepage section admin labels have a safe empty default' );
$pte_package_controls = Advit_Website_Schema::sanitize_home_sections(
	array(
		'pte_packages' => array(
			'enabled' => '0',
			'order' => '5',
		),
	)
);
advit_assert( false === $pte_package_controls['pte_packages']['enabled'] && 5 === $pte_package_controls['pte_packages']['order'], 'PTE package section visibility and position are editable' );
$statistics_controls = Advit_Website_Schema::sanitize_home_sections(
	array(
		'statistics' => array(
			'enabled' => '0',
			'order' => '7',
		),
	)
);
advit_assert( false === $statistics_controls['statistics']['enabled'] && 7 === $statistics_controls['statistics']['order'], 'Homepage statistics visibility and position are editable like other sections' );
advit_assert( ! empty( $home_defaults['faq']['enabled'] ) && count( $home_defaults['faq']['items'] ) >= 4, 'Homepage FAQ is enabled with demo answers by default' );
advit_assert( true === $home_defaults['wall_of_fame']['autoplay_enabled'] && 5 === $home_defaults['wall_of_fame']['autoplay_seconds'], 'Wall of Fame auto-rotation defaults to enabled with a five-second interval' );
advit_assert( 1 === $home_defaults['classroom_online']['order'] && 2 === $home_defaults['course_cards']['order'] && 3 === $home_defaults['pte_resources']['order'], 'Classroom flexibility, preparation cards, and PTE resources have the requested default order' );
$GLOBALS['advit_test_options'][ Advit_Website_Store::CACHE_OPTION ] = array(
	'schema_version' => Advit_Website_Schema::SCHEMA_VERSION,
	'home_sections' => array(
		'teachers' => array( 'order' => 3 ),
		'course_cards' => array( 'order' => 6 ),
		'pte_resources' => array( 'order' => 7 ),
		'classroom_online' => array( 'order' => 8 ),
	),
);
$saved_section_order = array_keys( advit_get_home_sections() );
advit_assert(
	array( 'teachers', 'course_cards', 'pte_resources', 'classroom_online' ) === array_values( array_intersect( $saved_section_order, array( 'teachers', 'course_cards', 'pte_resources', 'classroom_online' ) ) ),
	'Website customization can move each homepage section to any saved position'
);
unset( $GLOBALS['advit_test_options'][ Advit_Website_Store::CACHE_OPTION ] );
$default_heading = $home_defaults['course_cards']['heading_design'];
advit_assert( 'banner' === $default_heading['style'] && 'auto' === $default_heading['icon'] && '3d' === $default_heading['text_effect'] && '#071a37' === $default_heading['background_start'], 'Homepage headings default to the navy banner, automatic title-specific symbol, and 3D title text' );
$education_defaults = Advit_Website_Schema::get_defaults()['pages']['education_consulting']['blocks'];
advit_assert( 3 === count( $education_defaults ) && str_contains( $education_defaults[0]['content'], 'DEMO PROFILE' ), 'Education Consulting defaults include clearly marked destination profiles' );
$about_gallery_defaults = Advit_Website_Schema::get_defaults()['pages']['about']['achievement_gallery'];
advit_assert( true === $about_gallery_defaults['enabled'] && 'grid' === $about_gallery_defaults['layout'] && 3 === count( $about_gallery_defaults['items'] ), 'About Us defaults include an enabled achievement grid with three demo cards' );
advit_assert( true === $about_gallery_defaults['items'][0]['is_demo'] && 'demo-ielts.jpg' === $about_gallery_defaults['items'][0]['demo_image'], 'Bundled gallery samples are identified as demos and use local sample media' );
$sparse_about_settings = Advit_Website_Schema::sanitize_pages( array( 'about' => array( 'title' => 'Updated About Us' ) ) );
advit_assert( 3 === count( $sparse_about_settings['about']['achievement_gallery']['items'] ), 'Older About Us page settings receive the new gallery defaults' );
$GLOBALS['advit_test_posts'][101] = new WP_Post();
$GLOBALS['advit_test_posts'][102] = new WP_Post();
$GLOBALS['advit_test_posts'][103] = new WP_Post();
$GLOBALS['advit_test_mimes'][101] = 'image/jpeg';
$GLOBALS['advit_test_mimes'][102] = 'video/mp4';
$GLOBALS['advit_test_mimes'][103] = 'image/png';
$share_brand_settings = Advit_Website_Schema::sanitize_brand( array( 'social_share_image_id' => 101 ) );
advit_assert( 101 === $share_brand_settings['social_share_image_id'], 'Brand settings retain the configured social-share preview image attachment' );
$custom_about_settings = Advit_Website_Schema::sanitize_pages(
	array(
		'about' => array(
			'achievement_gallery' => array(
				'enabled' => '0',
				'layout' => 'slider',
				'columns' => 99,
				'card_style' => 'minimal',
				'background_color' => 'invalid',
				'border_radius' => 100,
				'autoplay_enabled' => '1',
				'autoplay_seconds' => 1,
				'items_present' => '1',
				'items' => array(
					array( 'enabled' => '0', 'title' => 'Hidden demo', 'description' => 'Keep this card for later.', 'image_id' => 101, 'demo_image' => 'unexpected.jpg', 'is_demo' => '1' ),
					array( 'enabled' => '1', 'title' => 'Video highlight', 'description' => 'A verified video.', 'media_type' => 'video', 'video_id' => 102, 'demo_image' => 'none' ),
					array( 'enabled' => '1', 'title' => 'Invalid video', 'media_type' => 'video', 'video_id' => 103, 'demo_image' => 'none' ),
				),
			),
		),
	)
);
$sanitized_gallery = $custom_about_settings['about']['achievement_gallery'];
advit_assert( false === $sanitized_gallery['enabled'] && 'slider' === $sanitized_gallery['layout'] && 4 === $sanitized_gallery['columns'], 'Achievement gallery visibility and slider layout are editable with bounded columns' );
advit_assert( '#f6f8fc' === $sanitized_gallery['background_color'] && 32 === $sanitized_gallery['border_radius'] && 3 === $sanitized_gallery['autoplay_seconds'], 'Achievement gallery colors, card radius, and autoplay interval are safely bounded' );
advit_assert( false === $sanitized_gallery['items'][0]['enabled'] && 'none' === $sanitized_gallery['items'][0]['demo_image'], 'Hidden gallery cards remain editable and demo media choices are allowlisted' );
advit_assert( 102 === $sanitized_gallery['items'][1]['video_id'] && 0 === $sanitized_gallery['items'][2]['video_id'], 'Gallery videos accept supported video attachments and reject non-video files' );
$empty_about_gallery = Advit_Website_Schema::sanitize_pages(
	array(
		'about' => array(
			'achievement_gallery' => array( 'items_present' => '1' ),
		),
	)
);
advit_assert( array() === $empty_about_gallery['about']['achievement_gallery']['items'], 'Removing every gallery card does not restore demo rows on save' );
$faq_settings = Advit_Website_Schema::sanitize_home_sections(
	array(
		'faq' => array(
			'enabled' => '1',
			'items'   => array(
				array( 'question' => 'Later item?', 'answer' => 'Second answer.', 'order' => 2 ),
				array( 'question' => 'First item?', 'answer' => 'First answer.', 'order' => 1 ),
				array( 'question' => 'Incomplete item?', 'answer' => '', 'order' => 3 ),
			),
		),
	)
);
advit_assert( true === $faq_settings['faq']['enabled'] && 'First item?' === $faq_settings['faq']['items'][0]['question'], 'Homepage FAQ items are enabled, validated, and sorted by order' );
advit_assert( 2 === count( $faq_settings['faq']['items'] ), 'Homepage FAQ sanitizer removes incomplete items' );
$home_card_settings = Advit_Website_Schema::sanitize_home_sections(
	array(
		'course_cards' => array(
			'card_count'         => 3,
			'pte_package_count'  => 5,
			'pte_package_columns' => 4,
			'pte_package_title'  => 'Updated PTE packages',
			'pte_package_card_style' => 'featured',
			'pte_package_show_price' => '0',
		),
		'pte_resources' => array(
			'enabled'    => '1',
			'card_count' => 7,
			'columns'    => 4,
			'card_style' => 'gradient',
			'show_title' => '0',
			'show_description' => '0',
			'show_category' => '0',
		),
		'blog_posts' => array(
			'card_count' => 2,
			'columns' => 4,
			'image_enabled' => '0',
			'image_size' => 'medium_large',
			'image_height' => 500,
			'excerpt_enabled' => '0',
			'excerpt_words' => 80,
		),
		'wall_of_fame' => array(
			'page_count' => 60,
			'autoplay_enabled' => '0',
			'autoplay_seconds' => 45,
		),
		'why_advit' => array(
			'card_style' => 'bordered',
		),
		'custom_cards' => array(
			'enabled'                 => '1',
			'card_count'              => 14,
			'columns'                 => 4,
			'card_style'              => 'glass',
			'card_gap'                => 32,
			'card_min_height'         => 540,
			'image_height'            => 340,
			'image_fit'               => 'cover',
			'show_section_title'      => '0',
			'show_section_description' => '0',
			'show_image'              => '0',
			'show_tag'                => '0',
			'show_title'              => '0',
			'show_description'        => '0',
			'show_button'             => '0',
			'items'      => array(
				array(
					'tag'          => 'Featured',
					'title'        => 'Study in Australia',
					'body'         => 'Guidance for your next study step.',
					'button_label' => 'Learn more',
					'button_action' => 'whatsapp',
					'button_url'   => '/australia-pr-guidance/',
				),
				array( 'title' => '', 'body' => 'A card without a title is ignored.' ),
			),
		),
	)
);
advit_assert( 3 === $home_card_settings['course_cards']['card_count'] && 5 === $home_card_settings['course_cards']['pte_package_count'], 'Program and PTE package card counts are independently editable' );
advit_assert( 4 === $home_card_settings['course_cards']['pte_package_columns'] && 'Updated PTE packages' === $home_card_settings['course_cards']['pte_package_title'], 'PTE package layout and heading are editable' );
advit_assert( 'featured' === $home_card_settings['course_cards']['pte_package_card_style'] && false === $home_card_settings['course_cards']['pte_package_show_price'], 'PTE package card design and price visibility are independently configurable' );
advit_assert( false === $home_card_settings['pte_resources']['show_title'] && false === $home_card_settings['pte_resources']['show_description'] && false === $home_card_settings['pte_resources']['show_category'], 'PTE resource card title, description, and category visibility can be disabled' );
advit_assert( 2 === $home_defaults['blog_posts']['card_count'] && 2 === $home_card_settings['blog_posts']['card_count'] && 4 === $home_card_settings['blog_posts']['columns'], 'Homepage blog cards default to two posts and support configurable counts and columns' );
advit_assert( false === $home_card_settings['blog_posts']['image_enabled'] && 'medium_large' === $home_card_settings['blog_posts']['image_size'] && 400 === $home_card_settings['blog_posts']['image_height'], 'Blog thumbnails can be hidden and their resolution and height are bounded' );
advit_assert( false === $home_card_settings['blog_posts']['excerpt_enabled'] && 60 === $home_card_settings['blog_posts']['excerpt_words'], 'Blog excerpts can be hidden and their word count is capped' );
advit_assert( 48 === $home_card_settings['wall_of_fame']['page_count'] && false === $home_card_settings['wall_of_fame']['autoplay_enabled'] && 30 === $home_card_settings['wall_of_fame']['autoplay_seconds'], 'Wall of Fame page size, auto-rotation toggle, and interval are safely bounded' );
$fast_wall_settings = Advit_Website_Schema::sanitize_home_sections( array( 'wall_of_fame' => array( 'autoplay_seconds' => 1 ) ) );
advit_assert( 3 === $fast_wall_settings['wall_of_fame']['autoplay_seconds'], 'Wall of Fame auto-rotation prevents intervals that are too fast' );
$heading_settings = Advit_Website_Schema::sanitize_home_sections(
	array(
		'pte_resources' => array(
			'heading_design' => array(
				'style' => 'gradient',
				'icon' => 'none',
				'font_size' => 80,
				'font_family' => 'classic-serif',
				'text_color' => 'invalid',
			),
		),
		'course_cards' => array(
			'pte_heading_design' => array(
				'style' => 'minimal',
				'icon' => 'globe',
				'height' => 130,
				'border_width' => 5,
			),
		),
	)
);
advit_assert( 'gradient' === $heading_settings['pte_resources']['heading_design']['style'] && 'none' === $heading_settings['pte_resources']['heading_design']['icon'], 'Each homepage section accepts its own safe heading preset and icon' );
advit_assert( 56 === $heading_settings['pte_resources']['heading_design']['font_size'] && '#ffffff' === $heading_settings['pte_resources']['heading_design']['text_color'], 'Homepage heading sizes are capped and invalid colors fall back safely' );
advit_assert( 'minimal' === $heading_settings['course_cards']['pte_heading_design']['style'] && 130 === $heading_settings['course_cards']['pte_heading_design']['height'], 'PTE package heading design is configurable separately from its section heading' );
advit_assert( 7 === $home_card_settings['pte_resources']['card_count'] && 4 === $home_card_settings['pte_resources']['columns'], 'PTE resource card count and columns are editable' );
advit_assert( 'gradient' === $home_card_settings['pte_resources']['card_style'] && 'bordered' === $home_card_settings['why_advit']['card_style'], 'Homepage card designs accept the gradient and bordered presets' );
advit_assert( 12 === $home_card_settings['custom_cards']['card_count'] && 4 === $home_card_settings['custom_cards']['columns'], 'Custom card count is safely capped and columns are configurable' );
advit_assert(
	'glass' === $home_card_settings['custom_cards']['card_style']
	&& 32 === $home_card_settings['custom_cards']['card_gap']
	&& 540 === $home_card_settings['custom_cards']['card_min_height']
	&& 340 === $home_card_settings['custom_cards']['image_height']
	&& 'cover' === $home_card_settings['custom_cards']['image_fit'],
	'Custom card design, spacing, height, image size, and fit are configurable'
);
advit_assert(
	false === $home_card_settings['custom_cards']['show_section_title']
	&& false === $home_card_settings['custom_cards']['show_section_description']
	&& false === $home_card_settings['custom_cards']['show_image']
	&& false === $home_card_settings['custom_cards']['show_tag']
	&& false === $home_card_settings['custom_cards']['show_title']
	&& false === $home_card_settings['custom_cards']['show_description']
	&& false === $home_card_settings['custom_cards']['show_button'],
	'Custom card section and card fields can each be hidden'
);
advit_assert(
	24 === $home_defaults['custom_cards']['card_gap']
	&& 420 === $home_defaults['custom_cards']['card_min_height']
	&& 300 === $home_defaults['custom_cards']['image_height']
	&& 'full' === $home_defaults['custom_cards']['image_fit'],
	'Custom cards use consistent default spacing and image sizing'
);
advit_assert(
	1 === count( $home_card_settings['custom_cards']['items'] )
	&& 'Study in Australia' === $home_card_settings['custom_cards']['items'][0]['title']
	&& 'whatsapp' === $home_card_settings['custom_cards']['items'][0]['button_action'],
	'Custom homepage cards retain valid content, WhatsApp actions, and drop untitled cards'
);
$invalid_card_action = Advit_Website_Schema::sanitize_home_sections(
	array(
		'custom_cards' => array(
			'card_style' => 'unsupported',
			'card_gap' => 1,
			'card_min_height' => 1200,
			'image_height' => 50,
			'image_fit' => 'stretch',
			'items' => array(
				array(
					'title' => 'PTE booking',
					'button_action' => 'unsupported-action',
				),
			),
		),
	)
);
advit_assert( 'link' === $invalid_card_action['custom_cards']['items'][0]['button_action'], 'Custom card destinations reject unsupported actions safely' );
advit_assert(
	'standard' === $invalid_card_action['custom_cards']['card_style']
	&& 8 === $invalid_card_action['custom_cards']['card_gap']
	&& 900 === $invalid_card_action['custom_cards']['card_min_height']
	&& 120 === $invalid_card_action['custom_cards']['image_height']
	&& 'full' === $invalid_card_action['custom_cards']['image_fit'],
	'Invalid custom card styles and dimensions are safely bounded'
);
$wall_admin_filter = Advit_CPT::get_testimonial_admin_list_meta_query( true );
$testimonial_admin_filter = Advit_CPT::get_testimonial_admin_list_meta_query( false );
advit_assert(
	'AND' === $wall_admin_filter['relation']
	&& 'PTE' === $wall_admin_filter[0]['value']
	&& '_advit_testimonial_wall_of_fame_demo' === $wall_admin_filter[1][1]['key'],
	'PTE Wall of Fame admin list selects PTE results and its demo profiles'
);
advit_assert(
	'OR' === $testimonial_admin_filter['relation']
	&& 'NOT LIKE' === $testimonial_admin_filter[1]['compare']
	&& '_advit_testimonial_score_verified' === $testimonial_admin_filter[2][1][0]['key'],
	'Testimonials admin list keeps verified PTE score profiles in the separate Wall of Fame list'
);
$renamed_home_section = Advit_Website_Schema::sanitize_home_sections(
	array(
		'custom_cards' => array(
			'admin_label' => 'PTE Practice Portal',
			'title' => 'PTE Practice Portal',
		),
	)
);
advit_assert( 'PTE Practice Portal' === $renamed_home_section['custom_cards']['admin_label'] && 'PTE Practice Portal' === $renamed_home_section['custom_cards']['title'], 'Homepage section labels and public titles can be renamed independently' );
$template_text = Advit_Website_Schema::sanitize_template_text(
	array(
		array( 'source' => 'Original heading', 'replacement' => 'Updated heading' ),
		array( 'source' => 'Original heading', 'replacement' => 'Duplicate is ignored' ),
		array( 'source' => 'Same text', 'replacement' => 'Same text' ),
		array( 'source' => '', 'replacement' => 'Missing source' ),
	)
);
advit_assert( 1 === count( $template_text ) && 'Updated heading' === $template_text[0]['replacement'], 'Template text overrides discard duplicates, empty rows, and unchanged text' );
$GLOBALS['advit_test_options'][ Advit_Website_Store::CACHE_OPTION ] = array(
	'schema_version' => Advit_Website_Schema::SCHEMA_VERSION,
	'template_text' => array(
		'items' => array(
			array( 'source' => 'Original heading', 'replacement' => 'Updated heading' ),
			array( 'source' => 'Current translation', 'replacement' => 'Updated translated heading' ),
			array( 'source' => 'Many lessons', 'replacement' => 'Many editable lessons' ),
		),
	),
);
advit_assert( 'Updated heading' === Advit_Website_Store::filter_template_text( 'Translated heading', 'Original heading', 'advit-theme' ), 'Central overrides replace an exact translated template string' );
advit_assert( 'Updated translated heading' === Advit_Website_Store::filter_template_text( 'Current translation', 'Another source', 'advit-theme' ), 'Central overrides also match the currently displayed translated wording' );
advit_assert( 'Existing translation' === Advit_Website_Store::filter_template_text( 'Existing translation', 'Unmatched string', 'advit-theme' ), 'Central overrides leave unmatched strings unchanged' );
advit_assert( 'Existing translation' === Advit_Website_Store::filter_template_text( 'Existing translation', 'Original heading', 'third-party-domain' ), 'Central overrides do not change unrelated plugin text domains' );
advit_assert( 'Many editable lessons' === Advit_Website_Store::filter_template_plural_text( 'Many lessons', 'One lesson', 'Many lessons', 2, 'advit-theme' ), 'Central overrides also support plural template strings' );
$GLOBALS['advit_test_options'][ Advit_Website_Store::CACHE_OPTION ] = array(
	'schema_version' => Advit_Website_Schema::SCHEMA_VERSION,
	'home_sections' => array(
		'teachers' => array( 'order' => 3 ),
		'course_cards' => array( 'order' => 6 ),
		'pte_resources' => array( 'order' => 7 ),
		'classroom_online' => array( 'order' => 8 ),
	),
);
$many_phone_numbers = array_map(
	static fn( int $number ): string => '+977 98' . str_pad( (string) $number, 8, '0', STR_PAD_LEFT ),
	range( 1, 12 )
);
$many_phone_settings = Advit_Website_Schema::sanitize_contact( array( 'phone_numbers' => $many_phone_numbers ) );
advit_assert( 12 === count( $many_phone_settings['phone_numbers'] ), 'Phone repeater accepts more than ten phone numbers' );

$hero_settings = Advit_Website_Schema::sanitize_hero(
	array(
		'show_destination_chips'        => '1',
		'skill_card_desktop_enabled'  => '1',
		'skill_card_mobile_enabled'   => '0',
		'skill_card_desktop_position' => 'bottom-right',
		'skill_card_mobile_position'  => 'invalid-position',
		'globe_mobile_position' => 'bottom-left',
	)
);
advit_assert( true === $hero_settings['skill_card_desktop_enabled'] && false === $hero_settings['skill_card_mobile_enabled'], 'Hero skill card visibility is sanitized per device' );
advit_assert( true === $hero_settings['show_destination_chips'], 'Hero destination chips can be enabled from settings' );
advit_assert( 'bottom-right' === $hero_settings['skill_card_desktop_position'] && 'top-left' === $hero_settings['skill_card_mobile_position'], 'Hero skill card positions allow presets and reject invalid values' );
advit_assert( 'bottom-left' === $hero_settings['globe_mobile_position'], 'Mobile globe position accepts an available corner' );
$default_hero_settings = Advit_Website_Schema::sanitize_hero( array() );
advit_assert( false === $default_hero_settings['show_destination_chips'], 'Hero destination chips are hidden by default' );
advit_assert( 'top-right' === $default_hero_settings['globe_mobile_position'], 'Mobile globe position defaults to the top right' );
$invalid_globe_position = Advit_Website_Schema::sanitize_hero( array( 'globe_mobile_position' => 'center' ) );
advit_assert( 'top-right' === $invalid_globe_position['globe_mobile_position'], 'Invalid mobile globe positions fall back to the top right' );

$page_defaults = Advit_Website_Schema::get_defaults()['pages'];
advit_assert( '#fff0f0' === $page_defaults['pte']['class_start_tile_background_color'] && '#c62828' === $page_defaults['pte']['class_start_tile_text_color'] && '#8e1b1b' === $page_defaults['pte']['class_start_tile_label_color'], 'Upcoming class countdown defaults use red timer numbers' );
$course_pages  = Advit_Website_Schema::sanitize_pages(
	array(
		'pte'   => array_merge(
			$page_defaults['pte'],
			array(
				'class_start_enabled' => '1',
				'class_start_title'   => '<b>New PTE batch</b>',
				'class_start_mode'    => 'physical',
				'class_start_at'      => '2027-01-15T10:30',
				'class_start_repeat'  => 'weekly',
				'class_start_background_color' => 'not-a-color',
				'class_start_tile_background_color' => '#123456',
				'class_start_card_radius' => 40,
			)
		),
		'ielts' => array_merge(
			$page_defaults['ielts'],
			array(
				'class_start_enabled' => '0',
				'class_start_at'      => 'not-a-date',
			)
		),
	)
);
advit_assert( true === $course_pages['pte']['class_start_enabled'] && 'New PTE batch' === $course_pages['pte']['class_start_title'], 'Upcoming PTE class settings are sanitized and retain the visibility toggle' );
advit_assert( 'physical' === $course_pages['pte']['class_start_mode'] && 'demo' === $course_pages['ielts']['class_start_mode'], 'Upcoming class mode is customizable and defaults safely when missing' );
advit_assert( '2027-01-15T10:30' === $course_pages['pte']['class_start_at'] && '' === $course_pages['ielts']['class_start_at'], 'Course countdown dates accept valid Nepal-local times and reject invalid values' );
advit_assert( 'weekly' === $course_pages['pte']['class_start_repeat'] && 'none' === $course_pages['ielts']['class_start_repeat'], 'Course countdown supports an optional weekly recurring schedule' );
advit_assert( false === $course_pages['ielts']['class_start_enabled'], 'IELTS class countdown can be hidden independently' );
advit_assert( '#fff4bd' === $course_pages['pte']['class_start_background_color'] && '#123456' === $course_pages['pte']['class_start_tile_background_color'] && 32 === $course_pages['pte']['class_start_card_radius'], 'Countdown design colors are sanitized and card radius is capped' );
$invalid_class_mode = Advit_Website_Schema::sanitize_pages( array( 'pte' => array( 'class_start_mode' => 'invalid' ) ) );
advit_assert( 'demo' === $invalid_class_mode['pte']['class_start_mode'], 'Invalid upcoming class modes use the safe default' );

// SVG upload rejection test.
$svg_post            = new WP_Post();
$svg_post->ID        = 99;
$svg_post->post_type = 'attachment';
$GLOBALS['advit_test_posts'][99] = $svg_post;
$GLOBALS['advit_test_mimes'][99] = 'image/svg+xml';
advit_assert( 0 === Advit_Website_Schema::sanitize_image_attachment_id( 99 ), 'Attachment sanitiser rejects SVG MIME type' );

$png_post            = new WP_Post();
$png_post->ID        = 100;
$png_post->post_type = 'attachment';
$GLOBALS['advit_test_posts'][100] = $png_post;
$GLOBALS['advit_test_mimes'][100] = 'image/png';
advit_assert( 100 === Advit_Website_Schema::sanitize_image_attachment_id( 100 ), 'Attachment sanitiser accepts PNG MIME type' );
$video_post            = new WP_Post();
$video_post->ID        = 101;
$video_post->post_type = 'attachment';
$GLOBALS['advit_test_posts'][101] = $video_post;
$GLOBALS['advit_test_mimes'][101] = 'video/mp4';
advit_assert( 101 === Advit_Website_Schema::sanitize_video_attachment_id( 101 ), 'Video attachment sanitiser accepts MP4 MIME type' );
advit_assert( 0 === Advit_Website_Schema::sanitize_video_attachment_id( 100 ), 'Video attachment sanitiser rejects image attachments' );
$contact_video_settings = Advit_Website_Schema::sanitize_contact(
	array(
		'location_video_id' => 101,
		'location_video_poster_id' => 100,
	)
);
advit_assert( 101 === $contact_video_settings['location_video_id'] && 100 === $contact_video_settings['location_video_poster_id'], 'Contact location accepts supported video and image thumbnail attachments' );
$invalid_contact_video_settings = Advit_Website_Schema::sanitize_contact(
	array(
		'location_video_id' => 100,
		'location_video_poster_id' => 101,
	)
);
advit_assert( 0 === $invalid_contact_video_settings['location_video_id'] && 0 === $invalid_contact_video_settings['location_video_poster_id'], 'Contact location rejects image-as-video and video-as-thumbnail attachments' );
$location_card_settings = Advit_Website_Schema::sanitize_contact(
	array(
		'location_map_title' => 'Find our classroom',
		'location_video_title' => 'Watch the route',
		'location_cards_gap' => 72,
		'location_card_padding' => 8,
	)
);
advit_assert( 'Find our classroom' === $location_card_settings['location_map_title'] && 'Watch the route' === $location_card_settings['location_video_title'], 'Contact map and video card titles are editable' );
advit_assert( 64 === $location_card_settings['location_cards_gap'] && 12 === $location_card_settings['location_card_padding'], 'Contact location card spacing values are safely bounded' );
$promo_settings = Advit_Website_Schema::sanitize_home_sections(
	array(
		'course_cards' => array(
			'pte_promo_enabled' => '1',
			'pte_promo_width' => 120,
			'pte_promo_height' => 900,
			'pte_promo_show_desktop' => '0',
			'pte_promo_show_tablet' => '1',
			'pte_promo_show_mobile' => '1',
			'pte_promo_slides' => array(
				array( 'media_type' => 'image', 'image_id' => 100, 'alt' => 'New class banner', 'caption' => 'Join our class' ),
				array( 'media_type' => 'video', 'video_id' => 102, 'image_id' => 103, 'caption' => 'Watch the class introduction' ),
				array( 'media_type' => 'image', 'image_id' => 99 ),
			),
		),
	)
);
advit_assert( true === $promo_settings['course_cards']['pte_promo_enabled'] && 100 === $promo_settings['course_cards']['pte_promo_width'] && 720 === $promo_settings['course_cards']['pte_promo_height'], 'PTE promo banner settings are enabled and dimensions are capped safely' );
advit_assert( false === $promo_settings['course_cards']['pte_promo_show_desktop'] && true === $promo_settings['course_cards']['pte_promo_show_tablet'] && 2 === count( $promo_settings['course_cards']['pte_promo_slides'] ), 'PTE promo visibility and valid image/video slides are sanitized' );
advit_assert( 'New class banner' === $promo_settings['course_cards']['pte_promo_slides'][0]['alt'] && 'video' === $promo_settings['course_cards']['pte_promo_slides'][1]['media_type'], 'PTE promotion slides preserve accessible text and media type' );
advit_assert( 103 === $promo_settings['course_cards']['pte_promo_slides'][1]['image_id'], 'PTE video slides retain the selected poster image' );
$portal_banner_settings = Advit_Website_Schema::sanitize_pages(
	array(
		'portals' => array(
			'banner_id' => 100,
			'banner_video_id' => 101,
			'banner_background_color' => '#123456',
			'banner_background_end_color' => 'bad-color',
			'banner_text_color' => '#abcdef',
			'banner_font_family' => 'classic-serif',
			'banner_title_size' => 90,
			'banner_intro_size' => 10,
			'banner_intro_enabled' => '0',
			'banner_intro_text_color' => '#345678',
			'banner_intro_font_family' => 'system-sans',
			'banner_effect' => 'invalid',
		),
	)
);
advit_assert( 100 === $portal_banner_settings['portals']['banner_id'] && 101 === $portal_banner_settings['portals']['banner_video_id'], 'Page banner accepts validated image and video attachments' );
advit_assert( '#123456' === $portal_banner_settings['portals']['banner_background_color'] && '#573c2b' === $portal_banner_settings['portals']['banner_background_end_color'] && '#abcdef' === $portal_banner_settings['portals']['banner_text_color'], 'Page banner colors are sanitized with safe defaults' );
advit_assert( 'classic-serif' === $portal_banner_settings['portals']['banner_font_family'] && 72 === $portal_banner_settings['portals']['banner_title_size'] && 14 === $portal_banner_settings['portals']['banner_intro_size'] && 'glow' === $portal_banner_settings['portals']['banner_effect'], 'Page banner font, typography bounds, and visual effect are allowlisted' );
advit_assert( false === $portal_banner_settings['portals']['banner_intro_enabled'] && '#345678' === $portal_banner_settings['portals']['banner_intro_text_color'] && 'system-sans' === $portal_banner_settings['portals']['banner_intro_font_family'], 'Page tagline visibility, color, and font are independently customizable' );
$card_image_settings = Advit_Website_Schema::sanitize_home_sections(
	array(
		'custom_cards' => array(
			'items' => array(
				array( 'title' => 'Valid image card', 'image_id' => 100 ),
				array( 'title' => 'Rejected SVG card', 'image_id' => 99 ),
				array( 'title' => 'Video card', 'media_type' => 'video', 'video_id' => 102, 'image_id' => 103 ),
			),
		),
	)
);
advit_assert( 100 === $card_image_settings['custom_cards']['items'][0]['image_id'] && 0 === $card_image_settings['custom_cards']['items'][1]['image_id'], 'Custom card images accept raster attachments and reject SVGs' );
advit_assert( 'video' === $card_image_settings['custom_cards']['items'][2]['media_type'] && 102 === $card_image_settings['custom_cards']['items'][2]['video_id'] && 103 === $card_image_settings['custom_cards']['items'][2]['image_id'], 'Custom cards retain valid videos and their poster-image attachments' );
$message_settings = Advit_Website_Schema::sanitize_home_sections(
	array(
		'advit_message' => array(
			'enabled' => '1',
			'kicker' => 'Message from our MD',
			'image_id' => 100,
			'image_enabled' => '0',
			'image_side' => 'invalid',
			'mobile_image_position' => 'top',
			'image_style' => 'frame',
			'image_border_width' => 18,
			'message_text_size' => 40,
			'message_font_family' => 'classic-serif',
			'section_background_color' => '#112233',
		),
	)
);
advit_assert( 'Message from our MD' === $message_settings['advit_message']['kicker'] && 100 === $message_settings['advit_message']['image_id'] && false === $message_settings['advit_message']['image_enabled'], 'MD message supports editable label and hideable raster portrait' );
advit_assert( 'right' === $message_settings['advit_message']['image_side'] && 'top' === $message_settings['advit_message']['mobile_image_position'] && 'frame' === $message_settings['advit_message']['image_style'], 'MD portrait placement and frame effect use allowlisted values' );
advit_assert( 12 === $message_settings['advit_message']['image_border_width'] && 28 === $message_settings['advit_message']['message_text_size'] && '#112233' === $message_settings['advit_message']['section_background_color'], 'MD message visual settings enforce safe bounds' );
$study_tool_settings = Advit_Website_Schema::sanitize_study_tools(
	array(
		'australia' => array(
			'currency' => 'BAD',
			'annual_living_funds' => '24500.75',
			'annual_tuition_estimate' => '18000',
			'additional_funds' => '1000',
			'source_url' => 'https://immi.example.gov.au/student',
			'verified_date' => '2026-03-12',
			'documents' => "Passport\nConfirmation of Enrolment\n<script>bad</script>",
		),
		'united_kingdom' => array(
			'source_url' => 'http://example.test/visa',
			'verified_date' => '2026-13-40',
			'documents' => "CAS\nFinancial evidence",
		),
		'unknown_country' => array( 'annual_living_funds' => '99' ),
	)
);
advit_assert( 'AUD' === $study_tool_settings['australia']['currency'] && 24500.75 === $study_tool_settings['australia']['annual_living_funds'], 'Study tool currencies are fixed and finance figures are safely numeric' );
advit_assert( 'https://immi.example.gov.au/student' === $study_tool_settings['australia']['source_url'] && '2026-03-12' === $study_tool_settings['australia']['verified_date'], 'Study tool source links require HTTPS and review dates are validated' );
advit_assert( array( 'Passport', 'Confirmation of Enrolment', 'bad' ) === $study_tool_settings['australia']['documents'], 'Study tool checklist lines are sanitized and limited to plain text' );
advit_assert( '' === $study_tool_settings['united_kingdom']['source_url'] && '' === $study_tool_settings['united_kingdom']['verified_date'] && array( 'CAS', 'Financial evidence' ) === $study_tool_settings['united_kingdom']['documents'], 'Invalid study tool sources and dates are rejected while checklist entries remain' );

// 2. Announcement End-Before-Start & Date Validation.
$ann_errors = array();
$san_anns   = Advit_Website_Schema::sanitize_announcements(
	array(
		array(
			'message'  => 'New IELTS batch',
			'start_at' => '2026-12-10T10:00',
			'end_at'   => '2026-12-09T10:00',
			'enabled'  => true,
			'order'    => 1,
		),
	),
	$ann_errors
);
advit_assert( ! empty( $ann_errors ) && '' === $san_anns[0]['end_at'], 'End-before-start announcement emits warning and clears invalid end_at' );

// 3. Announcement Scheduling in Asia/Kathmandu.
$tz = new DateTimeZone( 'Asia/Kathmandu' );
Advit_Website_Store::save_section(
	'announcements',
	array(
		array(
			'id'       => 'future-1',
			'message'  => 'Future batch',
			'start_at' => '2026-12-05T09:00',
			'end_at'   => '2026-12-10T17:00',
			'order'    => 1,
			'enabled'  => true,
		),
		array(
			'id'       => 'active-1',
			'message'  => 'Active batch',
			'start_at' => '2026-12-01T09:00',
			'end_at'   => '2026-12-02T17:00',
			'order'    => 2,
			'enabled'  => true,
		),
		array(
			'id'       => 'disabled-1',
			'message'  => 'Disabled batch',
			'start_at' => '',
			'end_at'   => '',
			'order'    => 3,
			'enabled'  => false,
		),
	)
);

$at_start = Advit_Website_Store::get_active_announcements( new DateTimeImmutable( '2026-12-01 09:00:00', $tz ) );
advit_assert( 1 === count( $at_start ) && 'active-1' === $at_start[0]['id'], 'Announcement activates at exact start boundary (Asia/Kathmandu)' );

$at_end = Advit_Website_Store::get_active_announcements( new DateTimeImmutable( '2026-12-02 17:00:00', $tz ) );
advit_assert( 1 === count( $at_end ) && 'active-1' === $at_end[0]['id'], 'Announcement remains active at exact end boundary' );

$past_end = Advit_Website_Store::get_active_announcements( new DateTimeImmutable( '2026-12-02 17:01:00', $tz ) );
advit_assert( 0 === count( $past_end ), 'Announcement expires 1 minute after end boundary' );

// 4. JSON Import Schema Validation (rejects malformed and unknown keys).
$bad_json = Advit_Website_Schema::validate_import_json( '{not valid json' );
advit_assert( is_wp_error( $bad_json ), 'Malformed JSON import is rejected' );

$unknown_key_json = Advit_Website_Schema::validate_import_json( '{"unexpected_module":{"foo":"bar"}}' );
advit_assert( is_wp_error( $unknown_key_json ) && 'advit_unknown_key' === $unknown_key_json->get_error_code(), 'JSON import rejects unknown top-level keys' );

$valid_json = Advit_Website_Schema::validate_import_json(
	wp_json_encode(
		array(
			'contact' => array( 'phone' => '+977-1-5555555' ),
			'template_text' => array( 'items' => array( array( 'source' => 'Original', 'replacement' => 'Updated' ) ) ),
		)
	)
);
advit_assert(
	! is_wp_error( $valid_json )
	&& '+977-1-5555555' === $valid_json['contact']['phone']
	&& 'Updated' === $valid_json['template_text']['items'][0]['replacement'],
	'Valid partial JSON import sanitizes website content and template text overrides'
);

// 5. Legacy Customizer Migration.
$GLOBALS['advit_test_options'] = array(
	Advit_Website_Store::OPTION_KEY => array(
		'hero'  => array( 'headline' => 'My saved headline' ),
		'pages' => array(),
	),
	Advit_Website_Store::CACHE_OPTION => array(
		'schema_version' => 1,
		'hero'           => array( 'headline' => 'Stale cached headline' ),
		'pages'          => array(),
	),
);
$refreshed = Advit_Website_Store::get_all();
advit_assert( 'My saved headline' === $refreshed['hero']['headline'], 'Stale settings cache refresh preserves saved custom copy' );
advit_assert( 'Duolingo English Test Preparation' === $refreshed['pages']['duolingo']['title'], 'Empty stored page settings refill from current defaults' );
advit_assert( ! empty( $refreshed['home_sections']['pte_packages']['enabled'] ) && 2 === $refreshed['home_sections']['pte_packages']['order'], 'Existing site settings receive the new PTE package section default' );

$GLOBALS['advit_test_options'] = array(
	Advit_Website_Store::OPTION_KEY => array(
		'schema_version' => 31,
		'home_sections' => array(
			'custom_cards' => array( 'image_fit' => 'contain' ),
		),
	),
	Advit_Website_Store::CACHE_OPTION => array( 'schema_version' => 31 ),
);
$full_width_custom_cards = Advit_Website_Store::get_all();
advit_assert( 'full' === $full_width_custom_cards['home_sections']['custom_cards']['image_fit'], 'Schema upgrade changes the old default custom-card image fit to full width' );

$GLOBALS['advit_test_options'] = array(
	Advit_Website_Store::OPTION_KEY => array(
		'schema_version' => 31,
		'home_sections' => array(
			'custom_cards' => array( 'image_fit' => 'cover' ),
		),
	),
	Advit_Website_Store::CACHE_OPTION => array( 'schema_version' => 31 ),
);
$preserved_custom_cards = Advit_Website_Store::get_all();
advit_assert( 'cover' === $preserved_custom_cards['home_sections']['custom_cards']['image_fit'], 'Schema upgrade preserves a non-default custom-card image fit' );

$GLOBALS['advit_test_options'] = array(
	Advit_Website_Store::OPTION_KEY => array(
		'schema_version' => 19,
		'home_sections' => array(
			'booking_requests' => array(
				'title' => 'PTE Exam-Date & Class Requests',
				'body' => 'Send a request for PTE exam-date assistance or ask about joining a class. A request is not a confirmed booking; our team will contact you to confirm details.',
				'class_title' => 'Custom Class Request',
			),
		),
	),
	Advit_Website_Store::CACHE_OPTION => array( 'schema_version' => 19 ),
);
$booking_copy = Advit_Website_Store::get_all()['home_sections']['booking_requests'];
advit_assert( 'English Test Dates & Class Requests' === $booking_copy['title'], 'Booking heading migration replaces the old PTE-only default' );
advit_assert( str_contains( $booking_copy['body'], 'PTE, IELTS, or Duolingo' ), 'Booking description migration mentions all supported test categories' );
advit_assert( 'Custom Class Request' === $booking_copy['class_title'], 'Booking heading migration preserves custom card copy' );

$GLOBALS['advit_test_options'] = array(
	Advit_Website_Store::OPTION_KEY => array(
		'schema_version' => 9,
		'pages' => array( 'about' => array( 'blocks' => array() ) ),
		'home_sections' => array(
			'teachers' => array( 'columns' => 4 ),
			'wall_of_fame' => array( 'columns' => 4 ),
			'blog_posts' => array( 'columns' => 3 ),
		),
	),
	Advit_Website_Store::CACHE_OPTION => array( 'schema_version' => 9 ),
);
$upgraded = Advit_Website_Store::get_all();
advit_assert( 4 === count( $upgraded['pages']['about']['blocks'] ), 'Schema upgrade seeds the requested About team demo cards when none exist' );
advit_assert( 3 === count( $upgraded['pages']['education_consulting']['blocks'] ), 'Schema upgrade seeds editable country advisor cards when none exist' );
advit_assert( 3 === $upgraded['home_sections']['teachers']['columns'] && 3 === $upgraded['home_sections']['wall_of_fame']['columns'], 'Schema upgrade defaults teacher and Wall of Fame grids to three columns' );
advit_assert( 2 === $upgraded['home_sections']['blog_posts']['columns'], 'Schema upgrade sets the homepage blog grid to two columns' );

$saved_education_block = array( array( 'heading' => 'Approved advisor profile' ) );
$GLOBALS['advit_test_options'] = array(
	Advit_Website_Store::OPTION_KEY => array(
		'schema_version' => 23,
		'pages' => array(
			'education_consulting' => array( 'blocks' => $saved_education_block ),
			'pte' => array(
				'class_start_tile_background_color' => '#172844',
				'class_start_tile_text_color' => '#ffffff',
				'class_start_tile_label_color' => '#ffdf79',
			),
		),
	),
);
$preserved = Advit_Website_Store::get_all();
advit_assert( $saved_education_block === $preserved['pages']['education_consulting']['blocks'], 'Schema upgrade preserves existing Education Consulting advisor edits' );
advit_assert( '#fff0f0' === $preserved['pages']['pte']['class_start_tile_background_color'] && '#c62828' === $preserved['pages']['pte']['class_start_tile_text_color'] && '#8e1b1b' === $preserved['pages']['pte']['class_start_tile_label_color'], 'Schema upgrade changes previous default class countdown colors to red' );

$GLOBALS['advit_test_options'] = array(
	Advit_Website_Store::OPTION_KEY => array(
		'schema_version' => 24,
		'home_sections' => array( 'wall_of_fame' => array( 'order' => 6 ) ),
	),
	Advit_Website_Store::CACHE_OPTION => array( 'schema_version' => 24 ),
);
$wall_after_schema_upgrade = Advit_Website_Store::get_all()['home_sections']['wall_of_fame'];
advit_assert( true === $wall_after_schema_upgrade['autoplay_enabled'] && 5 === $wall_after_schema_upgrade['autoplay_seconds'], 'Schema upgrade adds default Wall of Fame auto-rotation settings without replacing saved content' );

$GLOBALS['advit_test_options'] = array(
	Advit_Website_Store::OPTION_KEY => array(
		'schema_version' => 25,
		'home_sections' => array( 'teachers' => array( 'columns' => 4 ) ),
		'brand' => array( 'header_tagline' => 'Saved tagline' ),
	),
	Advit_Website_Store::CACHE_OPTION => array( 'schema_version' => 25 ),
);
$header_settings_upgrade = Advit_Website_Store::get_all();
advit_assert( 4 === $header_settings_upgrade['home_sections']['teachers']['columns'], 'Schema upgrade retains custom grids saved under version 25' );
advit_assert( 'Saved tagline' === $header_settings_upgrade['brand']['header_tagline'] && '#fffdf8' === $header_settings_upgrade['brand']['header_background_color'], 'Schema upgrade merges navigation defaults without replacing saved branding' );
advit_assert( 3 === count( $header_settings_upgrade['pages']['about']['achievement_gallery']['items'] ), 'Schema upgrade adds demo achievement cards to existing About Us settings' );

$GLOBALS['advit_test_options']    = array();
$GLOBALS['advit_test_theme_mods'] = array(
	'advit_phone'               => '+977-1-4444444',
	'advit_email'               => 'admissions@advitglobaleducation.com',
	'advit_navy_color'          => '#0b2249',
	'advit_show_band_estimator' => false,
);
Advit_Website_Store::maybe_migrate_legacy_customizer();
$migrated = Advit_Website_Store::get_all();
advit_assert( '+977-1-4444444' === $migrated['contact']['phone'], 'Customizer advit_phone migrated to canonical store' );
advit_assert( 'admissions@advitglobaleducation.com' === $migrated['contact']['email'], 'Customizer advit_email migrated to canonical store' );
advit_assert( '#0b2249' === $migrated['brand']['navy_color'], 'Customizer advit_navy_color migrated to canonical store' );
advit_assert( ! isset( $migrated['home_sections']['band_estimator'] ) && isset( $migrated['pages']['ielts_band_estimator'] ), 'IELTS Band Estimator remains a standalone tool instead of a homepage section' );
$page_definitions = Advit_Website_Schema::get_page_definitions();
advit_assert( isset( $page_definitions['courses'] ) && 'courses' === $page_definitions['courses']['slug'], 'Courses catalog is part of the managed page schema' );

// 6. Audit diff truncation (never stores long bodies).
$compact = Advit_Audit::compact_diff( array( 'body' => str_repeat( 'Long body ', 30 ) ) );
advit_assert( str_starts_with( (string) $compact['body'], '[text len=' ), 'Audit compact_diff summarizes long text bodies instead of storing raw text' );

echo "\nTotal Passed: {$passed}, Total Failed: {$failed}\n";
exit( $failed > 0 ? 1 : 0 );
