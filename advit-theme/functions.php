<?php
/**
 * ADVIT Global Education theme setup, asset loading, and SEO hooks.
 *
 * @package Advit_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'ADVIT_THEME_VERSION', '1.9.100' );
define( 'ADVIT_THEME_DIR', get_template_directory() );
define( 'ADVIT_THEME_URI', get_template_directory_uri() );

function advit_theme_security_headers( array $headers ): array {
	$has_header = static function ( string $name ) use ( $headers ): bool {
		foreach ( array_keys( $headers ) as $header_name ) {
			if ( 0 === strcasecmp( (string) $header_name, $name ) ) {
				return true;
			}
		}
		return false;
	};

	foreach (
		array(
			'X-Content-Type-Options' => 'nosniff',
			'X-Frame-Options'        => 'SAMEORIGIN',
			'Referrer-Policy'        => 'strict-origin-when-cross-origin',
		) as $header_name => $header_value
	) {
		if ( ! $has_header( $header_name ) ) {
			$headers[ $header_name ] = $header_value;
		}
	}

	if ( is_ssl() && ! $has_header( 'Strict-Transport-Security' ) ) {
		$headers['Strict-Transport-Security'] = 'max-age=31536000';
	}

	return $headers;
}
add_filter( 'wp_headers', 'advit_theme_security_headers' );

function advit_theme_remove_php_version_header(): void {
	if ( function_exists( 'header_remove' ) && ! headers_sent() ) {
		header_remove( 'X-Powered-By' );
	}
}
add_action( 'send_headers', 'advit_theme_remove_php_version_header', 0 );

function advit_theme_asset_version( string $relative_path ): string {
	$file = ADVIT_THEME_DIR . '/' . ltrim( $relative_path, '/' );
	$mtime = is_readable( $file ) ? (string) filemtime( $file ) : '';
	return ADVIT_THEME_VERSION . ( '' !== $mtime ? '-' . $mtime : '' );
}

function advit_theme_send_public_cache_headers(): void {
	if ( is_admin() || wp_doing_ajax() || wp_doing_cron() || is_user_logged_in() ) {
		return;
	}

	nocache_headers();
}
add_action( 'send_headers', 'advit_theme_send_public_cache_headers', 1 );

require_once ADVIT_THEME_DIR . '/inc/template-tags.php';
require_once ADVIT_THEME_DIR . '/inc/customizer.php';
require_once ADVIT_THEME_DIR . '/inc/forms.php';

function advit_theme_login_logo_url(): string {
	$brand = advit_theme_get_brand_data();
	$logo_id = (int) ( $brand['logo_id'] ?? 0 );
	$logo_url = $logo_id > 0 ? wp_get_attachment_image_url( $logo_id, 'full' ) : false;
	return is_string( $logo_url ) && '' !== $logo_url ? $logo_url : ADVIT_THEME_URI . '/assets/images/advit-logo.png';
}

function advit_theme_login_branding(): void {
	$logo_url = esc_url_raw( advit_theme_login_logo_url() );
	$css = sprintf(
		'body.login h1 a{background-image:url("%s");background-size:contain;background-position:center;background-repeat:no-repeat;width:180px;height:180px;}',
		$logo_url
	);
	$css .= 'body.login{box-sizing:border-box;width:100%;max-width:100vw;overflow-x:hidden;padding:0 12px;}'
		. 'body.login #login{box-sizing:border-box;width:min(420px,100%);max-width:100%;margin:clamp(24px,8vh,80px) auto;}'
		. 'body.login #loginform{box-sizing:border-box;width:100%;max-width:100%;padding:24px;border:1px solid #d4deed;border-top:4px solid #956b00;border-radius:16px;background:#fff;box-shadow:0 18px 42px rgba(10,31,68,.14);}'
		. 'body.login #loginform p{margin:0 0 16px;}'
		. 'body.login #loginform label{display:block;color:#15243b;font-size:15px;font-weight:650;}'
		. 'body.login #loginform input#user_login,body.login #loginform input#user_pass{box-sizing:border-box;display:block;width:100%;max-width:100%;min-width:0;min-height:48px;margin:8px 0 0;padding:11px 13px;border:1px solid #7d899a;border-radius:9px;background:#e8ecf2;color:#0a1f44;font:inherit;scroll-margin-block:24px;}'
		. 'body.login #loginform input#user_login:focus,body.login #loginform input#user_pass:focus{outline:3px solid rgba(149,107,0,.24);border-color:#956b00;background:#fff;}'
		. 'body.login #loginform .wp-pwd{position:relative;display:flex;align-items:center;width:100%;min-width:0;}'
		. 'body.login #loginform .wp-pwd input#user_pass{padding-right:52px;}'
		. 'body.login #loginform .wp-pwd .wp-hide-pw{position:absolute;right:4px;top:50%;transform:translateY(-50%);}'
		. 'body.login #loginform .button-primary{min-height:44px;padding:0 20px;border:0;border-radius:9px;background:#0a1f44;color:#fff;font-size:15px;font-weight:700;}'
		. '@media(max-width:600px){body.login{padding:0 8px;}body.login #login{width:100%;margin:24px auto;}body.login #loginform{padding:20px;}}';
	wp_add_inline_style( 'login', $css );
	wp_enqueue_script( 'advit-theme-login-viewport', ADVIT_THEME_URI . '/assets/js/main.js', array(), ADVIT_THEME_VERSION, true );
}
add_action( 'login_enqueue_scripts', 'advit_theme_login_branding' );

function advit_theme_login_header_url(): string {
	return home_url( '/' );
}
add_filter( 'login_headerurl', 'advit_theme_login_header_url' );

function advit_theme_login_header_text(): string {
	return __( 'ADVIT Global Education', 'advit-theme' );
}
add_filter( 'login_headertext', 'advit_theme_login_header_text' );

/**
 * Normalize same-site links saved in WordPress navigation menus.
 *
 * @param array<string, string> $atts Link attributes.
 * @return array<string, string>
 */
function advit_theme_normalize_nav_link( array $atts, $menu_item = null, $args = null ): array {
	if (
		is_object( $args )
		&& 'primary' === ( $args->theme_location ?? '' )
		&& is_object( $menu_item )
		&& 'Learning Resources' === trim( wp_strip_all_tags( (string) ( $menu_item->title ?? '' ) ) )
	) {
		$atts['href'] = home_url( '/#pte-learning-materials' );
		return $atts;
	}

	if (
		is_object( $args )
		&& 'primary' === ( $args->theme_location ?? '' )
		&& is_object( $menu_item )
		&& in_array( 'advit-dropdown-only', (array) ( $menu_item->classes ?? array() ), true )
	) {
		$atts['href'] = '#';
		$atts['data-advit-dropdown-only'] = '1';
		return $atts;
	}

	if (
		is_object( $args )
		&& 'primary' === ( $args->theme_location ?? '' )
		&& is_object( $menu_item )
		&& 'Education Consulting' === trim( wp_strip_all_tags( (string) ( $menu_item->title ?? '' ) ) )
	) {
		$page = get_page_by_path( 'education-consulting' );
		if ( $page instanceof WP_Post ) {
			$atts['href'] = (string) get_permalink( $page );
			return $atts;
		}
	}

	if ( isset( $atts['href'] ) ) {
		$atts['href'] = advit_theme_resolve_url( $atts['href'] );
	}
	return $atts;
}
add_filter( 'nav_menu_link_attributes', 'advit_theme_normalize_nav_link', 20, 3 );

/**
 * Put the About Us page inside the primary-menu dropdown and keep the parent link usable.
 *
 * @param array<int, WP_Post> $items Menu items.
 * @param object              $args  Menu arguments.
 * @return array<int, WP_Post>
 */
function advit_theme_add_about_page_to_primary_submenu( array $items, object $args ): array {
	if ( 'primary' !== ( $args->theme_location ?? '' ) ) {
		return $items;
	}

	$about_page = get_page_by_path( 'about-us' );
	if ( ! $about_page instanceof WP_Post ) {
		return $items;
	}
	$about_url   = (string) get_permalink( $about_page );
	$parent      = null;
	$parent_index = null;

	foreach ( $items as $index => $item ) {
		if ( 0 === (int) ( $item->menu_item_parent ?? 0 ) && 'About Us' === trim( wp_strip_all_tags( (string) ( $item->title ?? '' ) ) ) ) {
			$parent       = $item;
			$parent_index = $index;
			break;
		}
	}

	if ( ! $parent || null === $parent_index ) {
		return $items;
	}

	$parent->url     = $about_url;
	$parent->classes = array_values( array_diff( (array) ( $parent->classes ?? array() ), array( 'advit-dropdown-only' ) ) );
	foreach ( $items as $item ) {
		if (
			(int) ( $item->menu_item_parent ?? 0 ) === (int) $parent->ID
			&& (
				(int) ( $item->object_id ?? 0 ) === (int) $about_page->ID
				|| untrailingslashit( (string) ( $item->url ?? '' ) ) === untrailingslashit( $about_url )
			)
		) {
			return $items;
		}
	}

	$item_ids = array_map( static fn ( $item ): int => (int) ( $item->ID ?? 0 ), $items );
	$about_item = clone $parent;
	$about_item->ID                    = max( $item_ids ) + 1;
	$about_item->db_id                 = $about_item->ID;
	$about_item->menu_item_parent      = (string) $parent->ID;
	$about_item->object_id             = (int) $about_page->ID;
	$about_item->object                = 'page';
	$about_item->type                  = 'post_type';
	$about_item->title                 = __( 'About Us', 'advit-theme' );
	$about_item->url                   = $about_url;
	$about_item->classes               = array( 'menu-item' );
	$about_item->current               = false;
	$about_item->current_item_parent   = false;
	$about_item->current_item_ancestor = false;
	array_splice( $items, $parent_index + 1, 0, array( $about_item ) );

	return $items;
}
add_filter( 'wp_nav_menu_objects', 'advit_theme_add_about_page_to_primary_submenu', 10, 2 );

/**
 * Add the study-abroad tools to an existing Tools dropdown without duplicating menu entries.
 *
 * @param array<int, WP_Post> $items Menu items.
 * @param object              $args  Menu arguments.
 * @return array<int, WP_Post>
 */
function advit_theme_add_study_tools_to_primary_submenu( array $items, object $args ): array {
	if ( 'primary' !== ( $args->theme_location ?? '' ) ) {
		return $items;
	}

	$parent = null;
	$parent_index = null;
	foreach ( $items as $index => $item ) {
		if ( 0 === (int) ( $item->menu_item_parent ?? 0 ) && 'tools' === strtolower( trim( wp_strip_all_tags( (string) ( $item->title ?? '' ) ) ) ) ) {
			$parent = $item;
			$parent_index = $index;
			break;
		}
	}
	if ( ! $parent || null === $parent_index ) {
		return $items;
	}

	$links = array(
		array( __( 'Cost & Visa Fund Calculator', 'advit-theme' ), home_url( '/free-mock-tests/#cost-visa-calculator' ) ),
		array( __( 'Document Checklists', 'advit-theme' ), home_url( '/free-mock-tests/#document-checklists' ) ),
		array( __( 'Eligibility & Course Finder', 'advit-theme' ), home_url( '/free-mock-tests/#eligibility-course-finder' ) ),
	);
	$item_ids = array_map( static fn ( $item ): int => (int) ( $item->ID ?? 0 ), $items );
	$next_id = empty( $item_ids ) ? 1 : max( $item_ids ) + 1;
	$new_items = array();
	foreach ( $links as $link ) {
		$exists = false;
		foreach ( $items as $item ) {
			if ( (int) ( $item->menu_item_parent ?? 0 ) === (int) $parent->ID && untrailingslashit( (string) ( $item->url ?? '' ) ) === untrailingslashit( $link[1] ) ) {
				$exists = true;
				break;
			}
		}
		if ( $exists ) {
			continue;
		}
		$menu_item = clone $parent;
		$menu_item->ID = $next_id++;
		$menu_item->db_id = $menu_item->ID;
		$menu_item->menu_item_parent = (string) $parent->ID;
		$menu_item->object_id = 0;
		$menu_item->object = 'custom';
		$menu_item->type = 'custom';
		$menu_item->title = $link[0];
		$menu_item->url = $link[1];
		$menu_item->classes = array( 'menu-item' );
		$menu_item->current = false;
		$menu_item->current_item_parent = false;
		$menu_item->current_item_ancestor = false;
		$new_items[] = $menu_item;
	}
	if ( $new_items ) {
		array_splice( $items, $parent_index + 1, 0, $new_items );
	}
	return $items;
}
add_filter( 'wp_nav_menu_objects', 'advit_theme_add_study_tools_to_primary_submenu', 15, 2 );

/**
 * Avoid marking homepage section anchors and their dropdown parents as active pages.
 *
 * @param array<int, WP_Post> $items Menu items.
 * @param object              $args  Menu arguments.
 * @return array<int, WP_Post>
 */
function advit_theme_clear_front_page_anchor_menu_state( array $items, object $args ): array {
	if ( 'primary' !== ( $args->theme_location ?? '' ) || ! is_front_page() ) {
		return $items;
	}

	$home_parts = wp_parse_url( home_url( '/' ) );
	if ( ! is_array( $home_parts ) ) {
		return $items;
	}
	$home_host = strtolower( (string) ( $home_parts['host'] ?? '' ) );
	$home_path = untrailingslashit( (string) ( $home_parts['path'] ?? '/' ) );
	$home_path = '' === $home_path ? '/' : $home_path;
	$current_classes = array( 'current-menu-item', 'current_page_item' );
	$ancestor_classes = array( 'current-menu-ancestor', 'current_page_ancestor', 'current-menu-parent', 'current_page_parent' );
	$items_by_id = array();

	foreach ( $items as $item ) {
		$items_by_id[ (int) ( $item->ID ?? 0 ) ] = $item;
		$item_parts = wp_parse_url( (string) ( $item->url ?? '' ) );
		if ( ! is_array( $item_parts ) || empty( $item_parts['fragment'] ) ) {
			continue;
		}
		$item_host = strtolower( (string) ( $item_parts['host'] ?? '' ) );
		$item_path = untrailingslashit( (string) ( $item_parts['path'] ?? '/' ) );
		$item_path = '' === $item_path ? '/' : $item_path;
		if ( ( '' !== $item_host && $item_host !== $home_host ) || $item_path !== $home_path ) {
			continue;
		}

		$item->classes = array_values( array_diff( (array) ( $item->classes ?? array() ), $current_classes, $ancestor_classes ) );
		$item->current = false;
		$item->current_item_parent = false;
		$item->current_item_ancestor = false;
	}

	foreach ( $items as $item ) {
		$classes = (array) ( $item->classes ?? array() );
		if ( ! array_intersect( $ancestor_classes, $classes ) ) {
			continue;
		}

		$has_current_descendant = false;
		foreach ( $items as $candidate ) {
			if ( ! $candidate->current && ! array_intersect( $current_classes, (array) ( $candidate->classes ?? array() ) ) ) {
				continue;
			}
			$parent_id = (int) ( $candidate->menu_item_parent ?? 0 );
			while ( $parent_id > 0 && isset( $items_by_id[ $parent_id ] ) ) {
				if ( $parent_id === (int) ( $item->ID ?? 0 ) ) {
					$has_current_descendant = true;
					break 2;
				}
				$parent_id = (int) ( $items_by_id[ $parent_id ]->menu_item_parent ?? 0 );
			}
		}
		if ( ! $has_current_descendant ) {
			$item->classes = array_values( array_diff( $classes, $ancestor_classes ) );
			$item->current_item_parent = false;
			$item->current_item_ancestor = false;
		}
	}

	return $items;
}
add_filter( 'wp_nav_menu_objects', 'advit_theme_clear_front_page_anchor_menu_state', 20, 2 );

/**
 * Get the current user's role-based dashboard URL.
 *
 * @return string
 */
function advit_theme_current_user_dashboard_url(): string {
	$user = wp_get_current_user();
	$page_slug = in_array( 'advit_student', (array) $user->roles, true ) ? 'student-dashboard' : 'role-dashboard';
	$page = get_page_by_path( $page_slug );
	return $page ? (string) get_permalink( $page ) : home_url( '/' . $page_slug . '/' );
}

/**
 * Change the Portals menu item into the signed-in user's dashboard link.
 *
 * @param array<int, WP_Post> $items Menu items.
 * @param object              $args  Menu arguments.
 * @return array<int, WP_Post>
 */
function advit_theme_customize_portal_menu_item( array $items, object $args ): array {
	if ( 'primary' !== ( $args->theme_location ?? '' ) ) {
		return $items;
	}

	$portals_page = get_page_by_path( 'portals' );
	$is_logged_in = is_user_logged_in();
	$portal_url = $is_logged_in
		? advit_theme_current_user_dashboard_url()
		: ( $portals_page ? (string) get_permalink( $portals_page ) : home_url( '/portals/' ) );

	foreach ( $items as $item ) {
		$is_portals_item = in_array( 'advit-nav-portal-item', (array) ( $item->classes ?? array() ), true )
			|| ( $portals_page instanceof WP_Post && isset( $item->object_id ) && (int) $item->object_id === (int) $portals_page->ID );
		if ( ! $is_portals_item ) {
			$is_portals_item = 'advit portals' === strtolower( trim( wp_strip_all_tags( (string) ( $item->title ?? '' ) ) ) );
		}
		if ( ! $is_portals_item ) {
			continue;
		}

		$item->title = $is_logged_in ? __( 'Dashboard', 'advit-theme' ) : __( 'ADVIT Portals', 'advit-theme' );
		$item->url = $portal_url;
	}

	return $items;
}
add_filter( 'wp_nav_menu_objects', 'advit_theme_customize_portal_menu_item', 20, 2 );

/**
 * Always render the education consulting page with its destination-advisor template.
 *
 * @param string $template Selected template path.
 * @return string
 */
function advit_theme_education_consulting_template( string $template ): string {
	if ( ! is_page( 'education-consulting' ) ) {
		return $template;
	}

	$education_template = locate_template( 'templates/template-education-consulting.php' );
	return $education_template ? $education_template : $template;
}
add_filter( 'template_include', 'advit_theme_education_consulting_template' );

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
 * Offer the demo importer once after installing or updating the theme.
 *
 * @return void
 */
function advit_theme_maybe_prompt_demo_import(): void {
	if ( get_option( 'advit_demo_imported' ) ) {
		delete_transient( 'advit_theme_demo_import_prompt' );
		return;
	}

	if ( ADVIT_THEME_VERSION === get_option( 'advit_theme_demo_prompt_version' ) ) {
		return;
	}

	update_option( 'advit_theme_demo_prompt_version', ADVIT_THEME_VERSION, false );
	set_transient( 'advit_theme_demo_import_prompt', '1', 7 * DAY_IN_SECONDS );
}
add_action( 'admin_init', 'advit_theme_maybe_prompt_demo_import' );

/**
 * Render the one-click demo importer prompt for administrators.
 *
 * @return void
 */
function advit_theme_render_demo_import_notice(): void {
	if ( ! current_user_can( 'manage_options' ) || ! get_transient( 'advit_theme_demo_import_prompt' ) ) {
		return;
	}

	if ( get_option( 'advit_demo_imported' ) ) {
		delete_transient( 'advit_theme_demo_import_prompt' );
		return;
	}

	?>
	<div class="notice notice-info">
		<p><strong><?php esc_html_e( 'Finish setting up Advit Theme', 'advit-theme' ); ?></strong></p>
		<p><?php esc_html_e( 'Use the Advit Setup page to import starter pages, templates, and the navigation menu.', 'advit-theme' ); ?> <a class="button button-primary" href="<?php echo esc_url( admin_url( 'themes.php?page=advit-theme-setup' ) ); ?>"><?php esc_html_e( 'Open Advit Setup', 'advit-theme' ); ?></a></p>
	</div>
	<?php
}
add_action( 'admin_notices', 'advit_theme_render_demo_import_notice' );

/**
 * Register the persistent setup page under Appearance.
 *
 * @return void
 */
function advit_theme_register_setup_page(): void {
	add_theme_page(
		__( 'Advit Theme Setup', 'advit-theme' ),
		__( 'Advit Setup', 'advit-theme' ),
		'manage_options',
		'advit-theme-setup',
		'advit_theme_render_setup_page'
	);
}
add_action( 'admin_menu', 'advit_theme_register_setup_page' );

/**
 * Render importer and customization shortcuts.
 *
 * @return void
 */
function advit_theme_render_setup_page(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to manage theme setup.', 'advit-theme' ), '', array( 'response' => 403 ) );
	}

	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Advit Theme Setup', 'advit-theme' ); ?></h1>
		<p><?php esc_html_e( 'Create the starter pages, assign their page templates, set the homepage, and build the ADVIT navigation menu. Run this after activating Advit Core.', 'advit-theme' ); ?></p>

		<div class="card" style="max-width:760px;padding:20px;">
			<h2><?php esc_html_e( 'Demo pages, templates & menu', 'advit-theme' ); ?></h2>
			<?php if ( get_option( 'advit_demo_imported' ) ) : ?>
				<p><?php esc_html_e( 'The demo importer has run before. You can run it again to restore missing ADVIT pages or the menu; review your website after importing.', 'advit-theme' ); ?></p>
			<?php else : ?>
				<p><?php esc_html_e( 'This creates missing starter pages and sample content, assigns the theme templates, and sets up the homepage and ADVIT Main Menu. Nothing changes until you confirm the import.', 'advit-theme' ); ?></p>
			<?php endif; ?>

			<?php if ( class_exists( 'Advit_Demo_Importer' ) ) : ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('<?php echo esc_js( __( 'Import the ADVIT starter website content now?', 'advit-theme' ) ); ?>');">
					<?php wp_nonce_field( 'advit_import_demo' ); ?>
					<input type="hidden" name="action" value="advit_import_demo" />
					<button class="button button-primary"><?php esc_html_e( 'Import demo pages and content', 'advit-theme' ); ?></button>
				</form>
			<?php else : ?>
				<p class="notice notice-warning inline"><?php esc_html_e( 'Advit Core is not active. Activate it before importing the demo pages and menu.', 'advit-theme' ); ?></p>
				<p><a class="button" href="<?php echo esc_url( admin_url( 'plugins.php' ) ); ?>"><?php esc_html_e( 'Open Plugins', 'advit-theme' ); ?></a></p>
			<?php endif; ?>
		</div>

		<div class="card" style="max-width:760px;padding:20px;">
			<h2><?php esc_html_e( 'Customize the website', 'advit-theme' ); ?></h2>
			<p><?php esc_html_e( 'Use the Website Manager for the hero, page text/images, section order, card content, and branding. Edit the navigation menu from Appearance → Menus after importing.', 'advit-theme' ); ?></p>
			<p>
				<?php if ( class_exists( 'Advit_Demo_Importer' ) ) : ?>
					<a class="button button-primary" href="<?php echo esc_url( admin_url( 'admin.php?page=advit-ems-website' ) ); ?>"><?php esc_html_e( 'Open Website Manager', 'advit-theme' ); ?></a>
				<?php endif; ?>
				<a class="button" href="<?php echo esc_url( admin_url( 'nav-menus.php' ) ); ?>"><?php esc_html_e( 'Edit Navigation Menu', 'advit-theme' ); ?></a>
				<a class="button" href="<?php echo esc_url( admin_url( 'edit.php?post_type=page' ) ); ?>"><?php esc_html_e( 'View Pages', 'advit-theme' ); ?></a>
			</p>
		</div>
	</div>
	<?php
}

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
 * Apply optional saved colours to an individual Primary Header Menu item.
 *
 * @param array<string, string> $atts Menu link attributes.
 * @param WP_Post               $item Menu item.
 * @return array<string, string>
 */
function advit_theme_nav_item_style_attributes( array $atts, WP_Post $item ): array {
	static $menu_item_styles = null;
	if ( null === $menu_item_styles ) {
		$brand = advit_theme_get_brand_data();
		$menu_item_styles = isset( $brand['menu_item_styles'] ) && is_array( $brand['menu_item_styles'] )
			? $brand['menu_item_styles']
			: array();
	}

	$item_style = (array) ( $menu_item_styles[ (int) $item->ID ] ?? array() );
	if ( empty( $item_style['enabled'] ) ) {
		return $atts;
	}

	$is_submenu = ! empty( $item->menu_item_parent );
	static $portals_page_id = null;
	if ( null === $portals_page_id ) {
		$portals_page = get_page_by_path( 'portals' );
		$portals_page_id = $portals_page instanceof WP_Post ? (int) $portals_page->ID : 0;
	}
	$item_title = strtolower( trim( wp_strip_all_tags( (string) ( $item->title ?? '' ) ) ) );
	$is_portal = in_array( 'advit-nav-portal-item', (array) ( $item->classes ?? array() ), true )
		|| ( $portals_page_id > 0 && (int) ( $item->object_id ?? 0 ) === $portals_page_id )
		|| in_array( $item_title, array( 'advit portals', 'dashboard' ), true );
	if ( $is_portal ) {
		$variables = array(
			'text_color' => '--advit-menu-button-text',
			'background_color' => '--advit-menu-button-background',
			'hover_text_color' => '--advit-menu-button-hover-text',
			'hover_background_color' => '--advit-menu-button-hover-background',
		);
	} elseif ( $is_submenu ) {
		$variables = array(
			'text_color' => '--advit-submenu-text',
			'background_color' => '--advit-submenu-item-background',
			'hover_text_color' => '--advit-submenu-hover-text',
			'hover_background_color' => '--advit-submenu-hover-background',
		);
	} else {
		$variables = array(
			'text_color' => '--advit-menu-text',
			'background_color' => '--advit-menu-item-background',
			'hover_text_color' => '--advit-menu-hover-text',
			'hover_background_color' => '--advit-menu-item-hover-background',
		);
	}

	$declarations = array();
	foreach ( $variables as $setting => $property ) {
		$value = sanitize_hex_color( (string) ( $item_style[ $setting ] ?? '' ) );
		if ( $value ) {
			$declarations[] = $property . ':' . $value;
		}
	}
	if ( ! empty( $declarations ) ) {
		$existing_style = trim( (string) ( $atts['style'] ?? '' ) );
		$atts['style'] = $existing_style . ( '' !== $existing_style ? ';' : '' ) . implode( ';', $declarations );
	}

	return $atts;
}
add_filter( 'nav_menu_link_attributes', 'advit_theme_nav_item_style_attributes', 10, 2 );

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
		advit_theme_asset_version( 'assets/css/main.css' )
	);

	wp_enqueue_script(
		'advit-theme-main',
		ADVIT_THEME_URI . '/assets/js/main.js',
		array(),
		advit_theme_asset_version( 'assets/js/main.js' ),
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
				'moduleUrl'    => ADVIT_THEME_URI . '/assets/js/hero-globe.js?ver=' . advit_theme_asset_version( 'assets/js/hero-globe.js' ),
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
 * Allow package IDs to reach the social preview renderer through share links.
 *
 * @param string[] $query_vars Allowed public query variables.
 * @return string[]
 */
function advit_theme_register_share_query_var( array $query_vars ): array {
	if ( ! in_array( 'advit_package_share', $query_vars, true ) ) {
		$query_vars[] = 'advit_package_share';
	}
	return $query_vars;
}
add_filter( 'query_vars', 'advit_theme_register_share_query_var' );

/**
 * Output dynamic brand CSS custom properties, favicon, SEO, and social-sharing metadata.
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

	$color_defaults = array(
		'header_background_color' => '#fffdf8',
		'header_tagline_color' => '#51607a',
		'menu_text_color' => '#14223b',
		'menu_hover_text_color' => '#956b00',
		'menu_item_background_color' => '#fffdf8',
		'menu_item_hover_background_color' => '#f4ecde',
		'submenu_background_color' => '#fffdf8',
		'submenu_text_color' => '#14223b',
		'submenu_hover_text_color' => '#956b00',
		'submenu_hover_background_color' => '#f4ecde',
		'mobile_menu_background_color' => '#fffdf8',
		'menu_button_background_color' => '#956b00',
		'menu_button_text_color' => '#ffffff',
		'menu_button_hover_background_color' => '#0a1f44',
		'menu_button_hover_text_color' => '#ffffff',
	);
	$colors = array();
	foreach ( $color_defaults as $setting => $default ) {
		$colors[ $setting ] = sanitize_hex_color( (string) ( $brand[ $setting ] ?? $default ) ) ?: $default;
	}

	$header_hex = ltrim( $colors['header_background_color'], '#' );
	if ( 3 === strlen( $header_hex ) ) {
		$header_hex = $header_hex[0] . $header_hex[0] . $header_hex[1] . $header_hex[1] . $header_hex[2] . $header_hex[2];
	}
	$header_channels = array_map( 'hexdec', str_split( $header_hex, 2 ) );
	$header_opacity = max( 70, min( 100, (int) ( $brand['header_background_opacity'] ?? 96 ) ) ) / 100;
	$header_background = sprintf( 'rgba(%d, %d, %d, %.2f)', $header_channels[0], $header_channels[1], $header_channels[2], $header_opacity );
	$pixel_value = static function ( string $setting, int $default, int $min, int $max ) use ( $brand ): string {
		return max( $min, min( $max, (int) ( $brand[ $setting ] ?? $default ) ) ) . 'px';
	};

	$css_properties = array(
		'--advit-navy' => $navy,
		'--advit-accent' => $acc,
		'--advit-accent-hover' => '#765200',
		'--advit-btn-radius' => $radius,
		'--advit-font-heading' => $h_font,
		'--advit-font-body' => $b_font,
		'--advit-header-background' => $header_background,
		'--advit-header-height' => $pixel_value( 'header_height', 82, 64, 120 ),
		'--advit-header-logo-height' => $pixel_value( 'header_logo_height', 56, 32, 80 ),
		'--advit-header-tagline-color' => $colors['header_tagline_color'],
		'--advit-header-tagline-size' => $pixel_value( 'header_tagline_font_size', 12, 10, 18 ),
		'--advit-menu-text' => $colors['menu_text_color'],
		'--advit-menu-font-size' => $pixel_value( 'menu_font_size', 15, 12, 22 ),
		'--advit-menu-hover-text' => $colors['menu_hover_text_color'],
		'--advit-menu-item-background' => $colors['menu_item_background_color'],
		'--advit-menu-item-hover-background' => $colors['menu_item_hover_background_color'],
		'--advit-menu-item-gap' => $pixel_value( 'menu_item_gap', 16, 0, 28 ),
		'--advit-menu-item-padding' => $pixel_value( 'menu_item_padding_y', 6, 0, 18 ) . ' ' . $pixel_value( 'menu_item_padding_x', 4, 0, 24 ),
		'--advit-menu-item-radius' => $pixel_value( 'menu_item_radius', 8, 0, 32 ),
		'--advit-submenu-background' => $colors['submenu_background_color'],
		'--advit-submenu-text' => $colors['submenu_text_color'],
		'--advit-submenu-hover-text' => $colors['submenu_hover_text_color'],
		'--advit-submenu-hover-background' => $colors['submenu_hover_background_color'],
		'--advit-mobile-menu-background' => $colors['mobile_menu_background_color'],
		'--advit-mobile-menu-width' => $pixel_value( 'mobile_menu_width', 360, 260, 480 ),
		'--advit-menu-button-background' => $colors['menu_button_background_color'],
		'--advit-menu-button-text' => $colors['menu_button_text_color'],
		'--advit-menu-button-hover-background' => $colors['menu_button_hover_background_color'],
		'--advit-menu-button-hover-text' => $colors['menu_button_hover_text_color'],
		'--advit-menu-button-padding' => $pixel_value( 'menu_button_padding_y', 8, 4, 18 ) . ' ' . $pixel_value( 'menu_button_padding_x', 14, 4, 28 ),
		'--advit-menu-button-height' => $pixel_value( 'menu_button_height', 40, 32, 64 ),
		'--advit-menu-button-radius' => $pixel_value( 'menu_button_radius', 10, 0, 32 ),
	);
	$brand_css = ':root{' . implode(
		';',
		array_map(
			static fn ( string $property, string $value ): string => $property . ':' . $value,
			array_keys( $css_properties ),
			array_values( $css_properties )
		)
	) . '}';
	if ( ! wp_add_inline_style( 'advit-theme-main', $brand_css ) ) {
		error_log( 'ADVIT brand CSS could not be attached to the theme stylesheet.' );
	}

	$favicon_id = (int) ( $brand['favicon_id'] ?? 0 );
	if ( $favicon_id > 0 ) {
		$fav_url = wp_get_attachment_image_url( $favicon_id, 'thumbnail' );
		if ( $fav_url ) {
			printf( "<link rel=\"icon\" href=\"%s\" />\n", esc_url( $fav_url ) );
		}
	}

	$seo_desc = advit_theme_get_current_seo_description();
	$shared_package = advit_theme_get_shared_package_metadata();
	if ( '' !== $shared_package['description'] ) {
		$seo_desc = $shared_package['description'];
	}
	if ( '' !== $seo_desc ) {
		printf( "<meta name=\"description\" content=\"%s\" />\n", esc_attr( $seo_desc ) );
	}

	$share_title = '' !== $shared_package['title'] ? $shared_package['title'] : wp_get_document_title();
	if ( '' === trim( $share_title ) ) {
		$share_title = get_bloginfo( 'name' );
	}
	$share_description = $seo_desc;
	if ( '' === trim( $share_description ) && is_singular() ) {
		$share_description = (string) get_the_excerpt();
	}
	if ( '' === trim( $share_description ) ) {
		$share_description = (string) get_bloginfo( 'description' );
	}
	$share_description = trim( wp_strip_all_tags( $share_description ) );
	$share_url = is_singular()
		? get_permalink()
		: ( is_front_page() ? home_url( '/' ) : get_pagenum_link() );
	$shared_package_id = advit_theme_get_shared_package_id();
	if ( $shared_package_id > 0 ) {
		$share_url = add_query_arg( 'advit_package_share', (string) $shared_package_id, (string) $share_url );
	}

	printf( "<meta property=\"og:type\" content=\"%s\" />\n", esc_attr( is_singular( 'post' ) ? 'article' : 'website' ) );
	printf( "<meta property=\"og:site_name\" content=\"%s\" />\n", esc_attr( (string) get_bloginfo( 'name' ) ) );
	printf( "<meta property=\"og:title\" content=\"%s\" />\n", esc_attr( $share_title ) );
	printf( "<meta property=\"og:description\" content=\"%s\" />\n", esc_attr( $share_description ) );
	printf( "<meta property=\"og:url\" content=\"%s\" />\n", esc_url( (string) $share_url ) );
	$share_image = advit_theme_get_social_share_image();
	if ( ! empty( $share_image['url'] ) ) {
		printf( "<meta property=\"og:image\" content=\"%s\" />\n", esc_url( $share_image['url'] ) );
		printf( "<meta property=\"og:image:secure_url\" content=\"%s\" />\n", esc_url( $share_image['url'] ) );
		printf( "<meta property=\"og:image:type\" content=\"%s\" />\n", esc_attr( $share_image['mime'] ) );
		if ( $share_image['width'] > 0 && $share_image['height'] > 0 ) {
			printf( "<meta property=\"og:image:width\" content=\"%d\" />\n", $share_image['width'] );
			printf( "<meta property=\"og:image:height\" content=\"%d\" />\n", $share_image['height'] );
		}
	}
	printf( "<meta name=\"twitter:card\" content=\"%s\" />\n", esc_attr( empty( $share_image['url'] ) ? 'summary' : 'summary_large_image' ) );
	printf( "<meta name=\"twitter:title\" content=\"%s\" />\n", esc_attr( $share_title ) );
	printf( "<meta name=\"twitter:description\" content=\"%s\" />\n", esc_attr( $share_description ) );
	if ( ! empty( $share_image['url'] ) ) {
		printf( "<meta name=\"twitter:image\" content=\"%s\" />\n", esc_url( $share_image['url'] ) );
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
