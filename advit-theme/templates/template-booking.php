<?php
/**
 * Template Name: Book a Consultation
 *
 * @package Advit_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
get_template_part( 'template-parts/page-banner', null, array( 'page_key' => 'booking' ) );
?>
<section class="advit-section">
	<div class="advit-container" style="max-width:760px;">
		<?php echo do_shortcode( '[advit_booking_request]' ); ?>
	</div>
</section>
<?php
get_template_part( 'template-parts/content-blocks', null, array( 'page_key' => 'booking' ) );
get_footer();
