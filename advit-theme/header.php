<?php
/**
 * Public Header template including scheduled announcement strip and sticky navigation.
 *
 * @package Advit_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$advit_brand        = advit_theme_get_brand_data();
$advit_header_style = (string) ( $advit_brand['header_style'] ?? 'sticky' );
$advit_logo_id      = (int) ( $advit_brand['logo_id'] ?? 0 );
$advit_logo_url     = $advit_logo_id > 0 ? wp_get_attachment_image_url( $advit_logo_id, 'medium' ) : ADVIT_THEME_URI . '/assets/images/advit-logo.png';
$advit_portals_page = get_page_by_path( 'portals' );
$advit_portals_url  = $advit_portals_page ? get_permalink( $advit_portals_page ) : home_url( '/portals/' );
$advit_portal_link_url = is_user_logged_in() ? advit_theme_current_user_dashboard_url() : $advit_portals_url;
$advit_portal_link_label = is_user_logged_in() ? __( 'Dashboard', 'advit-theme' ) : __( 'ADVIT Portals', 'advit-theme' );
$advit_login_page   = get_page_by_path( 'student-login' );
$advit_login_url    = $advit_login_page ? get_permalink( $advit_login_page ) : home_url( '/student-login/' );
$advit_dashboard_page = is_page( array( 'student-dashboard', 'role-dashboard' ) );
$advit_auth_url       = is_user_logged_in()
	? ( $advit_dashboard_page ? get_permalink() : wp_logout_url( home_url( '/' ) ) )
	: $advit_login_url;
$advit_auth_label     = is_user_logged_in()
	? ( $advit_dashboard_page ? __( 'Dashboard', 'advit-theme' ) : __( 'Sign out', 'advit-theme' ) )
	: __( 'Log in', 'advit-theme' );
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>" />
	<meta name="viewport" content="width=device-width, initial-scale=1" />
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<a class="advit-skip-link" href="#advit-main-content"><?php esc_html_e( 'Skip to content', 'advit-theme' ); ?></a>

<?php get_template_part( 'template-parts/announcement-strip' ); ?>

<header class="advit-header <?php echo 'sticky' === $advit_header_style ? 'is-sticky' : 'is-static'; ?>">
	<div class="advit-container advit-header-inner">
		<a class="advit-brand" href="<?php echo esc_url( home_url( '/' ) ); ?>">
			<?php if ( $advit_logo_url ) : ?>
				<img src="<?php echo esc_url( $advit_logo_url ); ?>" alt="<?php esc_attr_e( 'ADVIT Global Education', 'advit-theme' ); ?>" class="advit-brand-logo" />
			<?php else : ?>
				<span class="advit-brand-mark" aria-hidden="true">A</span>
				<span class="advit-brand-text">
					<strong>ADVIT</strong>
					<small><?php esc_html_e( 'Global Education', 'advit-theme' ); ?></small>
				</span>
			<?php endif; ?>
			<?php if ( ! empty( $advit_brand['header_tagline'] ) ) : ?>
				<span class="advit-brand-tagline"><?php echo esc_html( (string) $advit_brand['header_tagline'] ); ?></span>
			<?php endif; ?>
		</a>

		<button
			type="button"
			class="advit-nav-toggle"
			aria-expanded="false"
			aria-controls="advit-primary-nav"
			aria-label="<?php esc_attr_e( 'Toggle navigation menu', 'advit-theme' ); ?>"
		>
			<span></span><span></span><span></span>
		</button>

		<nav id="advit-primary-nav" class="advit-nav" aria-label="<?php esc_attr_e( 'Primary Navigation', 'advit-theme' ); ?>">
			<div class="advit-mobile-nav-head">
				<strong><?php esc_html_e( 'Menu', 'advit-theme' ); ?></strong>
				<button type="button" class="advit-nav-close" aria-label="<?php esc_attr_e( 'Close navigation menu', 'advit-theme' ); ?>">
					<span aria-hidden="true">&times;</span>
				</button>
			</div>
			<?php
			if ( has_nav_menu( 'primary' ) ) {
				wp_nav_menu(
					array(
						'theme_location' => 'primary',
						'container'      => false,
						'menu_class'     => 'advit-nav-list',
						'depth'          => 2,
					)
				);
			} else {
				?>
				<ul class="advit-nav-list">
					<li><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'advit-theme' ); ?></a></li>
					<li><a href="<?php echo esc_url( home_url( '/courses/' ) ); ?>"><?php esc_html_e( 'Courses', 'advit-theme' ); ?></a></li>
					<li class="menu-item-has-children"><a href="<?php echo esc_url( home_url( '/#programs' ) ); ?>"><?php esc_html_e( 'Programs', 'advit-theme' ); ?></a>
						<ul class="sub-menu">
							<li><a href="<?php echo esc_url( home_url( '/pte-preparation/' ) ); ?>"><?php esc_html_e( 'PTE Preparation', 'advit-theme' ); ?></a></li>
							<li><a href="<?php echo esc_url( home_url( '/ielts-preparation/' ) ); ?>"><?php esc_html_e( 'IELTS Preparation', 'advit-theme' ); ?></a></li>
							<li><a href="<?php echo esc_url( home_url( '/duolingo-preparation/' ) ); ?>"><?php esc_html_e( 'Duolingo English Test', 'advit-theme' ); ?></a></li>
							<li><a href="<?php echo esc_url( home_url( '/other-courses/' ) ); ?>"><?php esc_html_e( 'Other & Online Coaching', 'advit-theme' ); ?></a></li>
							<li><a href="<?php echo esc_url( home_url( '/education-consulting/' ) ); ?>"><?php esc_html_e( 'Education Consulting', 'advit-theme' ); ?></a></li>
							<li><a href="<?php echo esc_url( home_url( '/australia-pr-guidance/' ) ); ?>"><?php esc_html_e( 'Australia PR Guidance', 'advit-theme' ); ?></a></li>
							<li><a href="<?php echo esc_url( home_url( '/canada-pr-guidance/' ) ); ?>"><?php esc_html_e( 'Canada PR Guidance', 'advit-theme' ); ?></a></li>
						</ul>
					</li>
					<li class="menu-item-has-children"><a href="<?php echo esc_url( advit_theme_resolve_url( '/free-mock-tests/' ) ); ?>"><?php esc_html_e( 'Tools', 'advit-theme' ); ?></a>
						<ul class="sub-menu">
							<li><a href="<?php echo esc_url( advit_theme_resolve_url( '/free-mock-tests/' ) ); ?>"><?php esc_html_e( 'Mock Tests & Practice Tools', 'advit-theme' ); ?></a></li>
							<li><a href="<?php echo esc_url( home_url( '/free-mock-tests/#cost-visa-calculator' ) ); ?>"><?php esc_html_e( 'Cost & Visa Fund Calculator', 'advit-theme' ); ?></a></li>
							<li><a href="<?php echo esc_url( home_url( '/free-mock-tests/#document-checklists' ) ); ?>"><?php esc_html_e( 'Document Checklists', 'advit-theme' ); ?></a></li>
							<li><a href="<?php echo esc_url( home_url( '/free-mock-tests/#eligibility-course-finder' ) ); ?>"><?php esc_html_e( 'Eligibility & Course Finder', 'advit-theme' ); ?></a></li>
							<li><a href="<?php echo esc_url( home_url( '/ielts-band-estimator/' ) ); ?>"><?php esc_html_e( 'IELTS Band Estimator', 'advit-theme' ); ?></a></li>
							<li><a href="<?php echo esc_url( home_url( '/ielts-to-pte-calculator/' ) ); ?>"><?php esc_html_e( 'IELTS to PTE Calculator', 'advit-theme' ); ?></a></li>
							<li><a href="<?php echo esc_url( home_url( '/#pte-learning-materials' ) ); ?>"><?php esc_html_e( 'Learning Resources', 'advit-theme' ); ?></a></li>
							<li><a href="<?php echo esc_url( home_url( '/book-consultation/' ) ); ?>"><?php esc_html_e( 'Book a Consultation', 'advit-theme' ); ?></a></li>
						</ul>
					</li>
					<li><a href="<?php echo esc_url( home_url( '/blog-news/' ) ); ?>"><?php esc_html_e( 'Blog', 'advit-theme' ); ?></a></li>
					<li class="menu-item-has-children"><a href="<?php echo esc_url( home_url( '/about-us/' ) ); ?>"><?php esc_html_e( 'About Us', 'advit-theme' ); ?></a>
						<ul class="sub-menu">
							<li><a href="<?php echo esc_url( home_url( '/about-us/' ) ); ?>"><?php esc_html_e( 'About Us', 'advit-theme' ); ?></a></li>
							<li><a href="<?php echo esc_url( home_url( '/our-teachers/' ) ); ?>"><?php esc_html_e( 'Our Teachers', 'advit-theme' ); ?></a></li>
							<li><a href="<?php echo esc_url( home_url( '/success-stories/' ) ); ?>"><?php esc_html_e( 'Success Stories', 'advit-theme' ); ?></a></li>
						</ul>
					</li>
					<li><a href="<?php echo esc_url( home_url( '/contact-us/' ) ); ?>"><?php esc_html_e( 'Contact Us', 'advit-theme' ); ?></a></li>
					<li class="advit-nav-portal-item"><a href="<?php echo esc_url( $advit_portal_link_url ); ?>"><?php echo esc_html( $advit_portal_link_label ); ?></a></li>
				</ul>
				<?php
			}
			?>
			<?php if ( ! ( is_user_logged_in() && $advit_dashboard_page ) ) : ?>
				<div class="advit-nav-actions">
					<a class="advit-btn advit-btn-primary advit-btn-sm advit-auth-action" href="<?php echo esc_url( $advit_auth_url ); ?>">
						<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M15 20v-1.5a4.5 4.5 0 0 0-4.5-4.5h-3A4.5 4.5 0 0 0 3 18.5V20M9 10a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7Zm10-3v7m-3.5-3.5h7" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
						<?php echo esc_html( $advit_auth_label ); ?>
					</a>
				</div>
			<?php endif; ?>
		</nav>
	</div>
</header>

<main id="advit-main-content">
	<?php if ( ! is_front_page() ) : ?>
		<?php
		$advit_back_referrer = wp_get_referer();
		$advit_back_url      = $advit_back_referrer ? wp_validate_redirect( $advit_back_referrer, home_url( '/' ) ) : home_url( '/' );
		?>
		<div class="advit-site-back">
			<div class="advit-container">
				<a href="<?php echo esc_url( $advit_back_url ); ?>">
					<svg viewBox="0 0 20 20" aria-hidden="true" focusable="false"><path d="M12.5 4.5 7 10l5.5 5.5M7.5 10h8" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
					<?php esc_html_e( 'Back', 'advit-theme' ); ?>
				</a>
			</div>
		</div>
	<?php endif; ?>
