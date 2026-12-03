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
$advit_title     = ! empty( $advit_pg['title'] ) ? (string) $advit_pg['title'] : get_the_title();
$advit_intro     = (string) ( $advit_pg['intro'] ?? '' );
$advit_banner_id = (int) ( $advit_pg['banner_id'] ?? 0 );
$advit_banner    = $advit_banner_id > 0 ? wp_get_attachment_image_url( $advit_banner_id, 'large' ) : '';
?>
<section class="advit-page-banner" <?php echo $advit_banner ? 'style="background-image:linear-gradient(135deg,rgba(6,20,46,0.9),rgba(10,31,68,0.82)),url(' . esc_url( $advit_banner ) . ');background-size:cover;background-position:center;"' : ''; ?>>
	<div class="advit-container advit-page-banner__inner">
		<nav class="advit-page-breadcrumb" aria-label="<?php esc_attr_e( 'Breadcrumb', 'advit-theme' ); ?>">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'advit-theme' ); ?></a>
			<span aria-hidden="true">/</span>
			<span aria-current="page"><?php echo esc_html( $advit_title ); ?></span>
		</nav>
		<p class="advit-page-banner__eyebrow"><?php esc_html_e( 'ADVIT GLOBAL EDUCATION', 'advit-theme' ); ?></p>
		<h1><?php echo esc_html( $advit_title ); ?></h1>
		<?php if ( '' !== $advit_intro ) : ?>
			<p class="advit-page-banner__intro"><?php echo esc_html( $advit_intro ); ?></p>
		<?php endif; ?>
	</div>
</section>
