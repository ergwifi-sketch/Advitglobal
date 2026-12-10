<?php
/**
 * Uninstall handler for ADVIT Education Management.
 *
 * Preserves student, inquiry, and audit data by default unless explicit opt-in is enabled.
 *
 * @package Advit_EMS
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

if ( '1' !== get_option( 'advit_ems_delete_data_on_uninstall', '0' ) ) {
	return;
}

global $wpdb;

$advit_tables = array(
	$wpdb->prefix . 'advit_students',
	$wpdb->prefix . 'advit_staff',
	$wpdb->prefix . 'advit_inquiries',
	$wpdb->prefix . 'advit_reception_inquiries',
	$wpdb->prefix . 'advit_reception_followups',
	$wpdb->prefix . 'advit_reception_followup_tasks',
	$wpdb->prefix . 'advit_audit_logs',
	$wpdb->prefix . 'advit_payments',
	$wpdb->prefix . 'advit_expenses',
	$wpdb->prefix . 'advit_batches',
	$wpdb->prefix . 'advit_attendance',
	$wpdb->prefix . 'advit_tests',
	$wpdb->prefix . 'advit_questions',
	$wpdb->prefix . 'advit_test_attempts',
	$wpdb->prefix . 'advit_staff_push_subscriptions',
);

foreach ( $advit_tables as $advit_table ) {
	// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table names are fixed internal strings.
	$wpdb->query( "DROP TABLE IF EXISTS `{$advit_table}`" );
}

$advit_options = array(
	'advit_ems_db_version',
	'advit_staff_push_vapid_keys',
	'advit_ems_permission_matrix',
	'advit_ems_delete_data_on_uninstall',
	'advit_site_schema_version',
	'advit_site_settings',
	'advit_site_settings_cache',
	'advit_site_customizer_migrated',
	'advit_event_custom_types',
);

foreach ( $advit_options as $advit_option ) {
	delete_option( $advit_option );
}

delete_transient( 'advit_site_settings_cache' );
