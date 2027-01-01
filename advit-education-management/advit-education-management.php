<?php
/**
 * Plugin Name:       Advit Core
 * Plugin URI:        https://www.advitglobaleducation.com
 * Description:       Complete Education Management System (EMS), RBAC permission matrix, hash-chained audit logs, CPTs, inquiries, and Website Content Manager for ADVIT Global Education.
 * Version: 1.9.129
 * Requires at least: 6.4
 * Requires PHP:      8.2
 * Author:            ADVIT Global Education
 * License:           GPL-2.0-or-later
 * Text Domain:       advit-ems
 * Domain Path:       /languages
 *
 * @package Advit_EMS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'ADVIT_EMS_VERSION', '1.9.129' );
define( 'ADVIT_EMS_DB_VERSION', '1.9.24' );
define( 'ADVIT_EMS_FILE', __FILE__ );
define( 'ADVIT_EMS_DIR', plugin_dir_path( __FILE__ ) );
define( 'ADVIT_EMS_URL', plugin_dir_url( __FILE__ ) );

$advit_composer_autoload = ADVIT_EMS_DIR . 'vendor/autoload.php';
if ( is_readable( $advit_composer_autoload ) ) {
	require_once $advit_composer_autoload;
}

require_once ADVIT_EMS_DIR . 'includes/class-advit-roles.php';
require_once ADVIT_EMS_DIR . 'includes/class-advit-audit.php';
require_once ADVIT_EMS_DIR . 'includes/class-advit-account-management.php';
require_once ADVIT_EMS_DIR . 'includes/class-advit-install.php';
require_once ADVIT_EMS_DIR . 'includes/class-advit-plugin-cleanup.php';
require_once ADVIT_EMS_DIR . 'includes/class-advit-cpt.php';
require_once ADVIT_EMS_DIR . 'includes/class-advit-inquiries.php';
require_once ADVIT_EMS_DIR . 'includes/class-advit-demo-importer.php';
require_once ADVIT_EMS_DIR . 'includes/class-advit-student-approvals.php';
require_once ADVIT_EMS_DIR . 'includes/class-advit-testimonials.php';
require_once ADVIT_EMS_DIR . 'includes/class-advit-bookings.php';
require_once ADVIT_EMS_DIR . 'includes/class-advit-event-bookings.php';
require_once ADVIT_EMS_DIR . 'includes/class-advit-vouchers.php';
require_once ADVIT_EMS_DIR . 'includes/class-advit-class-enrollment.php';
require_once ADVIT_EMS_DIR . 'includes/class-advit-reception-inquiries.php';
require_once ADVIT_EMS_DIR . 'includes/class-advit-reception-workspace.php';
require_once ADVIT_EMS_DIR . 'includes/class-advit-daily-work-reports.php';
require_once ADVIT_EMS_DIR . 'includes/class-advit-staff-attendance.php';
require_once ADVIT_EMS_DIR . 'includes/class-advit-leave-requests.php';
require_once ADVIT_EMS_DIR . 'includes/class-advit-staff-payroll.php';
require_once ADVIT_EMS_DIR . 'includes/class-advit-student-abroad.php';
require_once ADVIT_EMS_DIR . 'includes/class-advit-study-abroad-tools.php';
require_once ADVIT_EMS_DIR . 'includes/class-advit-portals.php';
require_once ADVIT_EMS_DIR . 'includes/class-advit-learning.php';
require_once ADVIT_EMS_DIR . 'includes/class-advit-push-notifications.php';
require_once ADVIT_EMS_DIR . 'includes/students/class-advit-students.php';
require_once ADVIT_EMS_DIR . 'includes/payments/class-advit-payments.php';
require_once ADVIT_EMS_DIR . 'includes/payments/class-advit-student-payments.php';
require_once ADVIT_EMS_DIR . 'includes/class-advit-booking-payments.php';
require_once ADVIT_EMS_DIR . 'includes/attendance/class-advit-attendance.php';
require_once ADVIT_EMS_DIR . 'includes/tests/class-advit-tests.php';
require_once ADVIT_EMS_DIR . 'includes/website/class-advit-website-schema.php';
require_once ADVIT_EMS_DIR . 'includes/website/class-advit-website-store.php';
require_once ADVIT_EMS_DIR . 'includes/website/class-advit-website-admin.php';
require_once ADVIT_EMS_DIR . 'includes/admin/class-advit-admin.php';
require_once ADVIT_EMS_DIR . 'includes/admin/class-advit-notification-sounds.php';

register_activation_hook( __FILE__, array( 'Advit_Install', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'Advit_Install', 'deactivate' ) );
add_action( 'admin_init', array( 'Advit_Plugin_Cleanup', 'cleanup' ), 1 );

/**
 * Bootstraps Advit Core plugin modules.
 *
 * @return void
 */
function advit_ems_bootstrap(): void {
	load_plugin_textdomain( 'advit-ems', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );

	if ( version_compare( (string) get_option( 'advit_ems_db_version', '0' ), ADVIT_EMS_DB_VERSION, '<' ) ) {
		Advit_Install::create_tables();
		update_option( 'advit_ems_db_version', ADVIT_EMS_DB_VERSION, false );
	}

	Advit_Roles::init();
	Advit_Account_Management::init();
	Advit_CPT::init();
	Advit_Inquiries::init();
	Advit_Website_Store::init();
	Advit_Demo_Importer::init();
	Advit_Student_Approvals::init();
	Advit_Testimonials::init();
	Advit_Bookings::init();
	Advit_Event_Bookings::init();
	Advit_Vouchers::init();
	Advit_Class_Enrollment::init();
	Advit_Reception_Inquiries::init();
	Advit_Reception_Workspace::init();
	Advit_Daily_Work_Reports::init();
	Advit_Staff_Attendance::init();
	Advit_Leave_Requests::init();
	Advit_Staff_Payroll::init();
	Advit_Student_Abroad::init();
	Advit_Study_Abroad_Tools::init();
	Advit_Portals::init();
	Advit_Student_Payments::init();
	Advit_Booking_Payments::init();
	Advit_Learning::init();
	Advit_Push_Notifications::init();

	if ( is_admin() ) {
		Advit_Admin::init();
		Advit_Website_Admin::init();
		Advit_Notification_Sounds::init();
	}
}
add_action( 'plugins_loaded', 'advit_ems_bootstrap' );
