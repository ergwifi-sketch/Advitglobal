<?php
/**
 * Default page template.
 *
 * @package Advit_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
$advit_key = advit_theme_detect_page_key();
get_template_part( 'template-parts/page-banner', null, array( 'page_key' => $advit_key ) );
get_template_part( 'template-parts/content-blocks', null, array( 'page_key' => $advit_key ) );
get_footer();
