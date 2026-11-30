<?php
/**
 * Legacy Customizer compatibility notice.
 *
 * Canonical settings live in ADVIT EMS > Website so there are never two competing sources of truth.
 *
 * @package Advit_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register a single informational Customizer section pointing admins to ADVIT EMS > Website.
 *
 * @param WP_Customize_Manager $wp_customize Customizer manager.
 * @return void
 */
function advit_theme_customize_register( WP_Customize_Manager $wp_customize ): void {
	$wp_customize->add_section(
		'advit_website_manager_shortcut',
		array(
			'title'       => __( 'ADVIT Website Settings (Moved)', 'advit-theme' ),
			'priority'    => 25,
			'description' => __( 'All ADVIT Global Education brand colours, contact details, announcements, 3D hero destinations, and page content are managed canonically under ADVIT EMS → Website. Legacy Customizer values have been migrated automatically.', 'advit-theme' ),
		)
	);

	$wp_customize->add_setting(
		'advit_migrated_notice',
		array(
			'default'           => 'Managed in ADVIT EMS > Website',
			'sanitize_callback' => 'sanitize_text_field',
		)
	);

	$wp_customize->add_control(
		'advit_migrated_notice',
		array(
			'label'       => __( 'Canonical Source', 'advit-theme' ),
			'section'     => 'advit_website_manager_shortcut',
			'type'        => 'text',
			'input_attrs' => array(
				'readonly' => 'readonly',
			),
		)
	);
}
add_action( 'customize_register', 'advit_theme_customize_register' );
