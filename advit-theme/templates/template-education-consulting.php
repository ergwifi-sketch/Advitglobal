<?php
/**
 * Template Name: Education Consulting
 *
 * @package Advit_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
get_template_part( 'template-parts/page-banner', null, array( 'page_key' => 'education_consulting' ) );
get_template_part( 'template-parts/content-blocks', null, array( 'page_key' => 'education_consulting' ) );
get_footer();
