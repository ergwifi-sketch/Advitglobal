<?php
/**
 * Template Name: Portal Access Request
 *
 * @package Advit_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
get_template_part( 'template-parts/page-banner', null, array( 'page_key' => 'portal_access' ) );
?>
<section class="advit-section">
	<div class="advit-container" style="max-width:740px;">
		<?php get_template_part( 'template-parts/form', null, array( 'type' => 'portal_access', 'title' => __( 'Portal Access Verification Request', 'advit-theme' ), 'source' => 'portal-access-request' ) ); ?>
	</div>
</section>
<?php
get_template_part( 'template-parts/content-blocks', null, array( 'page_key' => 'portal_access' ) );
get_footer();
