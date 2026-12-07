<?php
/**
 * Focused tests for per-item navigation colours.
 *
 * Run standalone: php advit-theme/tests/test-header-navigation-settings.php
 *
 * @package Advit_Theme
 */

declare(strict_types=1);

define( 'ABSPATH', __DIR__ . DIRECTORY_SEPARATOR );

class WP_Post {
	public int $ID = 0;
	public int $menu_item_parent = 0;
	public int $object_id = 0;
	public array $classes = array();
	public string $title = '';
	public string $url = '';
	public bool $current = false;
	public bool $current_item_parent = false;
	public bool $current_item_ancestor = false;
}

function is_front_page(): bool {
	return (bool) ( $GLOBALS['advit_test_is_front_page'] ?? false );
}
function home_url( string $path = '/' ): string {
	return 'https://example.test' . $path;
}
function wp_parse_url( string $url, int $component = -1 ) {
	return parse_url( $url, $component );
}
function untrailingslashit( string $value ): string {
	return rtrim( $value, '/' );
}
function add_action( ...$args ): void {}
function add_filter( ...$args ): void {}
function get_template_directory(): string {
	return dirname( __DIR__ );
}
function get_template_directory_uri(): string {
	return 'https://example.test/wp-content/themes/advit-theme';
}
function get_page_by_path( string $path ) {
	return 'portals' === $path ? (object) array( 'ID' => 77 ) : false;
}
function wp_strip_all_tags( string $text ): string {
	return strip_tags( $text );
}
function sanitize_hex_color( string $color ): ?string {
	return preg_match( '/\A#[a-fA-F0-9]{6}\z/', $color ) ? $color : null;
}
function advit_get_brand_settings(): array {
	return $GLOBALS['advit_test_brand'] ?? array();
}

$GLOBALS['advit_test_brand'] = array(
	'menu_item_styles' => array(
		42 => array(
			'enabled' => true,
			'text_color' => '#123456',
			'background_color' => '#abcdef',
			'hover_text_color' => '#ffffff',
			'hover_background_color' => '#654321',
		),
		43 => array(
			'enabled' => true,
			'text_color' => '#112233',
			'background_color' => '#223344',
			'hover_text_color' => '#334455',
			'hover_background_color' => '#445566',
		),
		44 => array(
			'enabled' => true,
			'text_color' => '#778899',
			'background_color' => '#8899aa',
			'hover_text_color' => '#99aabb',
			'hover_background_color' => '#aabbcc',
		),
		45 => array(
			'enabled' => false,
			'text_color' => '#ffffff',
		),
	),
);

require_once __DIR__ . '/../functions.php';

$failures = array();
$item = new WP_Post();
$item->ID = 42;
$attributes = advit_theme_nav_item_style_attributes( array(), $item );
if (
	'--advit-menu-text:#123456' !== strtok( (string) ( $attributes['style'] ?? '' ), ';' )
	|| ! str_contains( (string) $attributes['style'], '--advit-menu-item-background:#abcdef' )
	|| ! str_contains( (string) $attributes['style'], '--advit-menu-hover-text:#ffffff' )
	|| ! str_contains( (string) $attributes['style'], '--advit-menu-item-hover-background:#654321' )
) {
	$failures[] = 'top-level menu item colours should be mapped to safe CSS variables';
}

$submenu_item = new WP_Post();
$submenu_item->ID = 43;
$submenu_item->menu_item_parent = 42;
$submenu_attributes = advit_theme_nav_item_style_attributes( array(), $submenu_item );
if (
	! str_contains( (string) ( $submenu_attributes['style'] ?? '' ), '--advit-submenu-text:#112233' )
	|| ! str_contains( (string) $submenu_attributes['style'], '--advit-submenu-item-background:#223344' )
) {
	$failures[] = 'dropdown items should use their own menu colour variables';
}

$portal_item = new WP_Post();
$portal_item->ID = 44;
$portal_item->title = 'Dashboard';
$portal_attributes = advit_theme_nav_item_style_attributes( array(), $portal_item );
if (
	! str_contains( (string) ( $portal_attributes['style'] ?? '' ), '--advit-menu-button-text:#778899' )
	|| ! str_contains( (string) $portal_attributes['style'], '--advit-menu-button-background:#8899aa' )
) {
	$failures[] = 'the dashboard menu item should use its button colour controls';
}

$disabled_item = new WP_Post();
$disabled_item->ID = 45;
$disabled_attributes = advit_theme_nav_item_style_attributes( array( 'class' => 'menu-link' ), $disabled_item );
if ( array( 'class' => 'menu-link' ) !== $disabled_attributes ) {
	$failures[] = 'disabled per-item styles should leave menu attributes unchanged';
}

$GLOBALS['advit_test_is_front_page'] = true;
$home = new WP_Post();
$home->ID = 1;
$home->url = home_url( '/' );
$home->classes = array( 'menu-item', 'current-menu-item' );
$home->current = true;
$programs = new WP_Post();
$programs->ID = 2;
$programs->url = home_url( '/#programs' );
$programs->classes = array( 'menu-item', 'current-menu-item' );
$programs->current = true;
$program_link = new WP_Post();
$program_link->ID = 3;
$program_link->menu_item_parent = 2;
$program_link->url = home_url( '/#pte-preparation' );
$program_link->classes = array( 'menu-item', 'current-menu-item' );
$program_link->current = true;
$tools = new WP_Post();
$tools->ID = 4;
$tools->url = home_url( '/free-mock-tests/' );
$tools->classes = array( 'menu-item', 'current-menu-ancestor' );
$tools->current_item_ancestor = true;
$tools_link = new WP_Post();
$tools_link->ID = 5;
$tools_link->menu_item_parent = 4;
$tools_link->url = home_url( '/#pte-learning-materials' );
$tools_link->classes = array( 'menu-item', 'current-menu-item' );
$tools_link->current = true;
$about = new WP_Post();
$about->ID = 6;
$about->url = home_url( '/about-us/' );
$about->classes = array( 'menu-item', 'current-menu-ancestor' );
$about->current_item_ancestor = true;
$about_link = new WP_Post();
$about_link->ID = 7;
$about_link->menu_item_parent = 6;
$about_link->url = home_url( '/our-teachers/' );
$about_link->classes = array( 'menu-item', 'current-menu-item' );
$about_link->current = true;
$normalized_items = advit_theme_clear_front_page_anchor_menu_state(
	array( $home, $programs, $program_link, $tools, $tools_link, $about, $about_link ),
	(object) array( 'theme_location' => 'primary' )
);
if (
	! in_array( 'current-menu-item', $normalized_items[0]->classes, true )
	|| in_array( 'current-menu-item', $normalized_items[1]->classes, true )
	|| in_array( 'current-menu-ancestor', $normalized_items[3]->classes, true )
	|| ! in_array( 'current-menu-ancestor', $normalized_items[5]->classes, true )
) {
	$failures[] = 'homepage section links should not highlight their parent menus while genuine current submenu pages remain active';
}

if ( $failures ) {
	fwrite( STDERR, 'Failed: ' . implode( ', ', $failures ) . PHP_EOL );
	exit( 1 );
}

echo "Per-item navigation style checks passed." . PHP_EOL;
