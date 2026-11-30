<?php
/**
 * 404 Not Found template.
 *
 * @package Advit_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>
<section class="advit-section">
	<div class="advit-container" style="text-align:center;max-width:620px;">
		<h1><?php esc_html_e( 'Page Not Found (404)', 'advit-theme' ); ?></h1>
		<p style="color:var(--advit-muted);"><?php esc_html_e( 'The page you requested could not be found. Return to the home page or explore our IELTS and PTE programs.', 'advit-theme' ); ?></p>
		<a class="advit-btn advit-btn-primary" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Back to Home', 'advit-theme' ); ?></a>
	</div>
</section>
<?php
get_footer();
