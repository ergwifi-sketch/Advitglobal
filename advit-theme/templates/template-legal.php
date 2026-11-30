<?php
/**
 * Template Name: Legal Page (Privacy Policy / Terms)
 *
 * @package Advit_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$advit_key = advit_theme_detect_page_key();
if ( '' === $advit_key ) {
	$advit_key = 'privacy_policy';
}

get_header();
get_template_part( 'template-parts/page-banner', null, array( 'page_key' => $advit_key ) );
get_template_part( 'template-parts/content-blocks', null, array( 'page_key' => $advit_key ) );
get_footer();
