<?php
/**
 * Focused tests for frontend portal dashboard links.
 *
 * Run standalone: php advit-education-management/tests/test-portal-dashboard-routes.php
 *
 * @package Advit_EMS
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/../../' );
}
if ( ! defined( 'MINUTE_IN_SECONDS' ) ) {
	define( 'MINUTE_IN_SECONDS', 60 );
}

class WP_User {
	public int $ID = 33;
	public array $roles = array( 'administrator' );
	public string $display_name = 'Test User';

	public function exists(): bool {
		return $this->ID > 0;
	}
}

class WP_Error {}
class Advit_Test_Redirect extends RuntimeException {}

class Advit_Test_WPDB {
	public string $prefix = 'wp_';
	public string $last_error = '';

	public function prepare( string $query, ...$arguments ): string {
		return $query;
	}

	public function get_var( string $query ) {
		if ( false !== strpos( $query, 'advit_reception_messages' ) ) {
			return $GLOBALS['advit_test_unread_messages'];
		}
		if ( false !== strpos( $query, 'advit_notifications' ) ) {
			return $GLOBALS['advit_test_unread_notifications'];
		}
		if (
			false !== strpos( $query, 'advit_reception_inquiries' )
			|| false !== strpos( $query, 'advit_frontdesk_visits' )
			|| false !== strpos( $query, 'advit_event_bookings' )
		) {
			return 0;
		}
		return $GLOBALS['advit_test_has_teaching_batch'] ? 12 : null;
	}

	public function get_results( string $query ): array {
		if ( false !== strpos( $query, 'advit_notifications' ) ) {
			return array(
				(object) array(
					'id' => 1,
					'title' => 'Test notification',
					'message' => 'Test message',
					'link' => '',
					'type' => 'test',
					'is_read' => 0,
					'created_at' => '2026-12-09 12:00:00',
				),
			);
		}
		return array();
	}
}

$GLOBALS['wpdb'] = new Advit_Test_WPDB();
$GLOBALS['advit_test_has_teaching_batch'] = false;
$GLOBALS['advit_test_unread_messages'] = 0;
$GLOBALS['advit_test_unread_notifications'] = 0;

$GLOBALS['advit_test_pages'] = array();
$GLOBALS['advit_test_page_id'] = 1;
$GLOBALS['advit_test_rewrite_flushed'] = false;
$GLOBALS['advit_test_logged_in'] = true;
$GLOBALS['advit_test_user_meta'] = array();
$GLOBALS['advit_test_transients'] = array();
$GLOBALS['advit_test_uuid_counter'] = 0;

function is_user_logged_in(): bool {
	return $GLOBALS['advit_test_logged_in'];
}

function current_user_can( string $capability ): bool {
	return false;
}

function advit_user_can( string $resource, string $action ): bool {
	return false;
}

function wp_nonce_field( string $action ): void {}

function wp_doing_ajax(): bool {
	return false;
}

function sanitize_file_name( string $filename ): string {
	return preg_replace( '/[^a-zA-Z0-9._-]/', '', $filename );
}

function wp_safe_redirect( string $url ): void {
	throw new Advit_Test_Redirect( $url );
}

function wp_get_current_user(): WP_User {
	return $GLOBALS['advit_test_user'];
}

function wp_unslash( string $value ): string {
	return $value;
}

function sanitize_key( string $value ): string {
	return strtolower( preg_replace( '/[^a-zA-Z0-9_-]/', '', $value ) );
}

function __( string $text, string $domain = 'default' ): string {
	return $text;
}

function sanitize_text_field( string $text ): string {
	return trim( strip_tags( $text ) );
}

function esc_html__( string $text, string $domain = 'default' ): string {
	return $text;
}

function esc_url( string $url ): string {
	return $url;
}

function esc_html( string $text ): string {
	return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' );
}

function esc_attr( string $text ): string {
	return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' );
}

function esc_js( string $text ): string {
	return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' );
}

function esc_html_e( string $text, string $domain = 'default' ): void {
	echo esc_html( $text );
}

function esc_attr_e( string $text, string $domain = 'default' ): void {
	echo esc_attr( $text );
}

function get_user_meta( int $user_id, string $key, bool $single = false ) {
	return $GLOBALS['advit_test_user_meta'][ $user_id ][ $key ] ?? 0;
}

function wp_logout_url( string $redirect = '' ): string {
	return 'https://example.test/logout';
}

function get_page_by_path( string $slug ): ?object {
	return $GLOBALS['advit_test_pages'][ $slug ] ?? null;
}

function wp_insert_post( array $post, bool $wp_error = false ) {
	$id = $GLOBALS['advit_test_page_id']++;
	$post['ID'] = $id;
	$GLOBALS['advit_test_pages'][ $post['post_name'] ] = (object) $post;
	return $id;
}

function wp_update_post( array $post, bool $wp_error = false ) {
	foreach ( $GLOBALS['advit_test_pages'] as $page ) {
		if ( $page->ID === $post['ID'] ) {
			foreach ( $post as $key => $value ) {
				if ( 'ID' !== $key ) {
					$page->{$key} = $value;
				}
			}
			return $page->ID;
		}
	}
	return 0;
}

function is_wp_error( $value ): bool {
	return $value instanceof WP_Error;
}

function flush_rewrite_rules( bool $hard = true ): void {
	$GLOBALS['advit_test_rewrite_flushed'] = true;
}

function has_shortcode( string $content, string $tag ): bool {
	return false !== strpos( $content, '[' . $tag );
}

function get_permalink( ?object $page = null ): string {
	return $page ? 'https://example.test/' . $page->post_name . '/' : 'https://example.test/role-dashboard/';
}

function wp_generate_uuid4(): string {
	++$GLOBALS['advit_test_uuid_counter'];
	return sprintf( '00000000-0000-4000-8000-%012x', $GLOBALS['advit_test_uuid_counter'] );
}

function set_transient( string $transient, $value, int $expiration = 0 ): bool {
	$GLOBALS['advit_test_transients'][ $transient ] = $value;
	return true;
}

function get_transient( string $transient ) {
	return $GLOBALS['advit_test_transients'][ $transient ] ?? false;
}

function add_query_arg( string $key, string $value, string $url ): string {
	return $url . ( false === strpos( $url, '?' ) ? '?' : '&' ) . rawurlencode( $key ) . '=' . rawurlencode( $value );
}

function remove_query_arg( string $key, string $url ): string {
	return preg_replace( '/([?&])' . preg_quote( $key, '/' ) . '=[^&]*(&|$)/', '$1', $url ) ?? $url;
}

function wp_login_form( array $args = array() ): string {
	return '<form id="loginform"></form>';
}

function get_option( string $option, $default = false ) {
	return 'date_format' === $option ? 'F j, Y' : ( 'time_format' === $option ? 'g:i a' : $default );
}

function wp_timezone(): DateTimeZone {
	return new DateTimeZone( 'UTC' );
}

function wp_date( string $format, int $timestamp, ?DateTimeZone $timezone = null ): string {
	return date( $format, $timestamp );
}

function home_url( string $path = '/' ): string {
	return 'https://example.test' . $path;
}

function admin_url( string $path = '' ): string {
	return 'https://example.test/wp-admin/' . ltrim( $path, '/' );
}

function wp_validate_redirect( string $url, string $fallback = '' ): string {
	return str_starts_with( $url, 'https://example.test/' ) ? $url : $fallback;
}

require_once __DIR__ . '/../includes/class-advit-portals.php';

$GLOBALS['advit_test_user'] = new WP_User();
$failures = array();

$_SERVER['PHP_SELF'] = '/wp-login.php';
$_SERVER['REQUEST_METHOD'] = 'POST';
$_POST = array( 'log' => 'reception-user', 'pwd' => 'secret' );
$GLOBALS['advit_test_user']->roles = array( 'advit_receptionist' );
try {
	Advit_Portals::restrict_standard_login_to_role_portal( $GLOBALS['advit_test_user'], 'reception-user', 'secret' );
	$failures[] = 'standard WordPress login should redirect Reception accounts to the portal directory';
} catch ( Advit_Test_Redirect $redirect ) {
	$redirect_url = $redirect->getMessage();
	if (
		0 !== strpos( $redirect_url, 'https://example.test/portals/?advit_portal_notice=wrong_portal&advit_portal_token=' )
		|| ! Advit_Portals::get_wrong_portal_notice( substr( $redirect_url, strpos( $redirect_url, 'advit_portal_token=' ) + strlen( 'advit_portal_token=' ) ) )
	) {
		$failures[] = 'standard WordPress login should redirect to the portal directory with the wrong-portal notice';
	}
}

$portal_for_user = new ReflectionMethod( Advit_Portals::class, 'portal_for_user' );
$portal_for_user->setAccessible( true );
$role_label_for_user = new ReflectionMethod( Advit_Portals::class, 'account_role_label' );
$role_label_for_user->setAccessible( true );
$notice_token_creator = new ReflectionMethod( Advit_Portals::class, 'create_wrong_portal_notice_token' );
$notice_token_creator->setAccessible( true );
$portal_role_cases = array(
	array( array( 'administrator' ), 'admin', 'WordPress Administrator', 'Admin Portal', 'admin' ),
	array( array( 'advit_admin' ), 'admin', 'ADVIT Admin', 'Admin Portal', 'admin' ),
	array( array( 'advit_finance_admin' ), 'account', 'Accounts', 'Accounts Portal', 'accounts' ),
	array( array( 'advit_staff_admin' ), 'staff', 'Staff', 'Teacher & Staff Portal', 'staff' ),
	array( array( 'advit_teacher' ), 'staff', 'Teacher', 'Teacher & Staff Portal', 'staff' ),
	array( array( 'advit_staff_admin', 'advit_teacher' ), 'staff', 'Staff and Teacher', 'Teacher & Staff Portal', 'staff' ),
	array( array( 'advit_receptionist' ), 'reception', 'Reception', 'Reception Portal', 'reception' ),
	array( array( 'advit_student' ), 'student', 'Student', 'Student Portal', 'student' ),
);
foreach ( $portal_role_cases as $portal_role_case ) {
	list( $roles, $expected_portal, $expected_role_label, $expected_portal_label, $expected_card_id ) = $portal_role_case;
	$GLOBALS['advit_test_user']->roles = $roles;
	if ( $expected_portal !== $portal_for_user->invoke( null, $GLOBALS['advit_test_user'] ) ) {
		$failures[] = implode( ', ', $roles ) . ' should resolve to the expected portal';
	}
	if ( $expected_role_label !== $role_label_for_user->invoke( null, $GLOBALS['advit_test_user'] ) ) {
		$failures[] = implode( ', ', $roles ) . ' should display its specific role label';
	}
	$notice_token = $notice_token_creator->invoke( null, $GLOBALS['advit_test_user'], $expected_portal );
	$notice = Advit_Portals::get_wrong_portal_notice( $notice_token );
	if (
		! $notice
		|| $expected_role_label !== $notice['role_label']
		|| $expected_portal_label !== $notice['portal_label']
		|| $expected_card_id !== $notice['card_id']
		|| 'https://example.test/' . ( 'account' === $expected_portal ? 'account' : $expected_portal ) . '-login/' !== $notice['portal_url']
	) {
		$failures[] = implode( ', ', $roles ) . ' should receive the correct role-specific portal notice';
	}
}
if ( null !== Advit_Portals::get_wrong_portal_notice( 'not-a-valid-token' ) ) {
	$failures[] = 'invalid portal notice tokens should not return notice data';
}

$GLOBALS['advit_test_user']->roles = array( 'advit_super_admin' );
$super_admin_login_result = Advit_Portals::restrict_standard_login_to_role_portal( $GLOBALS['advit_test_user'], 'super-admin', 'secret' );
if ( $super_admin_login_result !== $GLOBALS['advit_test_user'] ) {
	$failures[] = 'Super Admin should retain standard WordPress login access';
}
unset( $_SERVER['PHP_SELF'], $_SERVER['REQUEST_METHOD'], $_POST );
$GLOBALS['advit_test_user']->roles = array( 'administrator' );

$sidebar_renderer = new ReflectionMethod( Advit_Portals::class, 'render_dashboard_sidebar' );
$sidebar_renderer->setAccessible( true );
$GLOBALS['advit_test_user_meta'][ $GLOBALS['advit_test_user']->ID ]['advit_address'] = 'Chandragiri 15, Kathmandu';
ob_start();
$sidebar_renderer->invoke( null, 'teacher', $GLOBALS['advit_test_user'] );
$staff_sidebar = (string) ob_get_clean();
$staff_name_position = strpos( $staff_sidebar, '<strong>Test User</strong>' );
$staff_address_position = strpos( $staff_sidebar, 'class="advit-dashboard-user-address" title="Chandragiri 15, Kathmandu">Chandragiri 15, Kathmandu</small>' );
$staff_role_position = strpos( $staff_sidebar, 'class="advit-dashboard-user-role"' );
if (
	false === $staff_name_position
	|| false === $staff_address_position
	|| false === $staff_role_position
	|| ! ( $staff_name_position < $staff_address_position && $staff_address_position < $staff_role_position )
) {
	$failures[] = 'staff dashboard sidebar should display the saved user address below the name and above the role';
}

$student = (object) array( 'address' => 'Pokhara, Nepal' );
ob_start();
$sidebar_renderer->invoke( null, 'student', $GLOBALS['advit_test_user'], $student );
$student_sidebar = (string) ob_get_clean();
$student_name_position = strpos( $student_sidebar, '<strong>Test User</strong>' );
$student_address_position = strpos( $student_sidebar, 'class="advit-dashboard-user-address" title="Pokhara, Nepal">Pokhara, Nepal</small>' );
if ( false === $student_name_position || false === $student_address_position || $student_name_position >= $student_address_position ) {
	$failures[] = 'student dashboard sidebar should display the saved student-record address below the name';
}

$GLOBALS['advit_test_unread_messages'] = 3;
foreach ( array( 'super_admin', 'reception' ) as $message_role ) {
	ob_start();
	$sidebar_renderer->invoke( null, $message_role, $GLOBALS['advit_test_user'] );
	$message_sidebar = (string) ob_get_clean();
	if (
		false === strpos( $message_sidebar, 'data-advit-message-nav' )
		|| false === strpos( $message_sidebar, 'data-advit-live-message-count' )
		|| false === strpos( $message_sidebar, '>3</span>' )
	) {
		$failures[] = $message_role . ' dashboard sidebar should show the unread Reception message count';
	}
}

$GLOBALS['advit_test_unread_messages'] = 0;
ob_start();
$sidebar_renderer->invoke( null, 'reception', $GLOBALS['advit_test_user'] );
$empty_message_sidebar = (string) ob_get_clean();
if (
	false === strpos( $empty_message_sidebar, 'data-advit-live-message-count' )
	|| false === strpos( $empty_message_sidebar, 'data-advit-live-message-count hidden' )
) {
	$failures[] = 'Reception sidebar should keep a hidden live message badge available when the unread count is zero';
}

$notification_renderer = new ReflectionMethod( Advit_Portals::class, 'render_notification_bell' );
$notification_renderer->setAccessible( true );
ob_start();
$notification_renderer->invoke( null, $GLOBALS['advit_test_user'] );
$empty_notification_bell = (string) ob_get_clean();
if ( false === strpos( $empty_notification_bell, 'class="advit-dashboard-notification-count" hidden' ) ) {
	$failures[] = 'notification bell should keep a hidden live unread-count badge available when the count is zero';
}

$GLOBALS['advit_test_unread_notifications'] = 4;
ob_start();
$notification_renderer->invoke( null, $GLOBALS['advit_test_user'] );
$notification_bell = (string) ob_get_clean();
if ( false === strpos( $notification_bell, '>4</span>' ) ) {
	$failures[] = 'notification bell should render the unread notification count';
}
if (
	false === strpos( $notification_bell, 'advit_portal_mark_notifications_read' )
	|| false === strpos( $notification_bell, 'advit_portal_clear_notifications' )
	|| false === strpos( $notification_bell, 'Clear all' )
) {
	$failures[] = 'notification bell should provide mark-read and clear-all actions';
}

if ( ! Advit_Portals::hide_advit_admin_bar( true ) ) {
	$failures[] = 'WordPress administrators should retain access to the admin bar';
}
$GLOBALS['advit_test_user']->roles = array( 'advit_super_admin' );
if ( ! Advit_Portals::hide_advit_admin_bar( true ) ) {
	$failures[] = 'ADVIT Super Admin should retain the admin bar';
}
$GLOBALS['advit_test_user']->roles = array( 'advit_admin' );
if ( Advit_Portals::hide_advit_admin_bar( true ) ) {
	$failures[] = 'ADVIT Admin should not receive WordPress admin-bar access';
}
$GLOBALS['advit_test_user']->roles = array( 'administrator' );
if ( 'https://example.test/wp-admin/' !== Advit_Portals::login_redirect( '', '', $GLOBALS['advit_test_user'] ) ) {
	$failures[] = 'WordPress administrators should be redirected into wp-admin after WordPress login';
}
$GLOBALS['advit_test_user']->roles = array( 'advit_super_admin' );
if ( 'https://example.test/wp-admin/' !== Advit_Portals::login_redirect( '', '', $GLOBALS['advit_test_user'] ) ) {
	$failures[] = 'ADVIT Super Admin should also be redirected into wp-admin after WordPress login';
}
$GLOBALS['advit_test_user']->roles = array( 'advit_admin' );
if ( 'https://example.test/role-dashboard/' !== Advit_Portals::login_redirect( '', '', $GLOBALS['advit_test_user'] ) ) {
	$failures[] = 'ADVIT Admin should remain on the separate frontend role dashboard';
}

$_SERVER['PHP_SELF'] = '/wp-admin/admin.php';
$custom_roles = array( 'advit_staff_admin', 'advit_admin', 'advit_finance_admin', 'advit_receptionist', 'advit_teacher' );
foreach ( $custom_roles as $custom_role ) {
	$GLOBALS['advit_test_user']->roles = array( $custom_role );
	try {
		Advit_Portals::block_custom_roles_from_wp_admin();
		$failures[] = $custom_role . ' should not be allowed into WordPress admin pages';
	} catch ( Advit_Test_Redirect $redirect ) {
		if ( 'https://example.test/role-dashboard/' !== $redirect->getMessage() ) {
			$failures[] = $custom_role . ' should be returned to the frontend role dashboard';
		}
	}
}
$GLOBALS['advit_test_user']->roles = array( 'advit_staff_admin' );
$_SERVER['PHP_SELF'] = '/wp-admin/admin-post.php';
try {
	Advit_Portals::block_custom_roles_from_wp_admin();
} catch ( Advit_Test_Redirect $redirect ) {
	$failures[] = 'staff form submissions should continue through admin-post without opening WordPress admin';
}
$_SERVER['PHP_SELF'] = '/wp-admin/admin-ajax.php';
try {
	Advit_Portals::block_custom_roles_from_wp_admin();
} catch ( Advit_Test_Redirect $redirect ) {
	$failures[] = 'custom-role AJAX requests should not be redirected away from WordPress';
}
$_SERVER['PHP_SELF'] = '/wp-admin/admin.php';
$GLOBALS['advit_test_user']->roles = array( 'administrator' );
try {
	Advit_Portals::block_custom_roles_from_wp_admin();
} catch ( Advit_Test_Redirect $redirect ) {
	$failures[] = 'WordPress administrators should retain access to admin pages';
}
unset( $_SERVER['PHP_SELF'] );

$GLOBALS['advit_test_user']->roles = array( 'administrator' );
$admin_login = Advit_Portals::render_login( array( 'portal' => 'admin' ) );
if ( false === strpos( $admin_login, 'href="https://example.test/role-dashboard/"' ) ) {
	$failures[] = 'signed-in administrators should get the role dashboard URL';
}
if ( empty( $GLOBALS['advit_test_rewrite_flushed'] ) || ! isset( $GLOBALS['advit_test_pages']['role-dashboard'] ) ) {
	$failures[] = 'a missing admin dashboard page should be created and rewrite rules refreshed';
}
if ( '[advit_portal_dashboard]' !== $GLOBALS['advit_test_pages']['role-dashboard']->post_content ) {
	$failures[] = 'a newly created dashboard page should contain the dashboard shortcode';
}

$teacher_view = new ReflectionMethod( Advit_Portals::class, 'is_teacher_view' );
$teacher_view->setAccessible( true );
$GLOBALS['advit_test_user']->roles = array( 'advit_staff_admin' );
$GLOBALS['advit_test_has_teaching_batch'] = true;
$_GET['dashboard_view'] = 'teacher';
if ( $teacher_view->invoke( null, $GLOBALS['advit_test_user'] ) ) {
	$failures[] = 'a Staff-only account must not enter the Teacher workspace, even if assigned to a teaching batch';
}
$_GET['dashboard_view'] = 'staff';
if ( $teacher_view->invoke( null, $GLOBALS['advit_test_user'] ) ) {
	$failures[] = 'a Staff-only account must remain in the Staff workspace';
}
unset( $_GET['dashboard_view'] );
$GLOBALS['advit_test_user']->roles = array( 'advit_teacher' );
$_GET['dashboard_view'] = 'staff';
if ( ! $teacher_view->invoke( null, $GLOBALS['advit_test_user'] ) ) {
	$failures[] = 'a Teacher-only account must remain in the Teacher workspace when a Staff view is requested';
}
$GLOBALS['advit_test_user']->roles = array( 'advit_staff_admin', 'advit_teacher' );
$_GET['dashboard_view'] = 'staff';
if ( $teacher_view->invoke( null, $GLOBALS['advit_test_user'] ) ) {
	$failures[] = 'a dual-role account should open the Staff workspace when selected';
}
$_GET['dashboard_view'] = 'teacher';
if ( ! $teacher_view->invoke( null, $GLOBALS['advit_test_user'] ) ) {
	$failures[] = 'a dual-role account should open the Teacher workspace when selected';
}
unset( $_GET['dashboard_view'] );
if ( ! $teacher_view->invoke( null, $GLOBALS['advit_test_user'] ) ) {
	$failures[] = 'a dual-role account should default to the Teacher workspace';
}
unset( $_GET['dashboard_view'] );
$GLOBALS['advit_test_user']->roles = array( 'administrator' );

$workspace_switch = new ReflectionMethod( Advit_Portals::class, 'render_workspace_switch' );
$workspace_switch->setAccessible( true );
$GLOBALS['advit_test_user']->roles = array( 'advit_staff_admin' );
ob_start();
$workspace_switch->invoke( null, 'staff', $GLOBALS['advit_test_user'] );
$staff_only_switch = (string) ob_get_clean();
if ( false !== strpos( $staff_only_switch, 'Switch workspace' ) ) {
	$failures[] = 'Staff-only accounts must not see the workspace switch';
}
$GLOBALS['advit_test_user']->roles = array( 'advit_staff_admin', 'advit_teacher' );
ob_start();
$workspace_switch->invoke( null, 'staff', $GLOBALS['advit_test_user'] );
$dual_role_switch = (string) ob_get_clean();
if (
	false === strpos( $dual_role_switch, 'Switch workspace' )
	|| false === strpos( $dual_role_switch, 'dashboard_view=staff' )
	|| false === strpos( $dual_role_switch, 'dashboard_view=teacher' )
) {
	$failures[] = 'Staff + Teacher accounts should see both workspace switch links';
}
$GLOBALS['advit_test_user']->roles = array( 'administrator' );

$dashboard_sidebar = new ReflectionMethod( Advit_Portals::class, 'render_dashboard_sidebar' );
$dashboard_sidebar->setAccessible( true );
$GLOBALS['advit_test_user']->roles = array( 'advit_teacher' );
ob_start();
$dashboard_sidebar->invoke( null, 'teacher', $GLOBALS['advit_test_user'] );
$teacher_sidebar = (string) ob_get_clean();
foreach ( array( '#advit-teacher-overview', '#advit-dashboard-classes', '#advit-student-details', '#advit-learning-tasks', '#advit-learning-upload-material', '#advit-teacher-attendance', '#advit-learning-calendar' ) as $teacher_section ) {
	if ( false === strpos( $teacher_sidebar, 'href="' . $teacher_section . '"' ) ) {
		$failures[] = 'teacher navigation should link to ' . $teacher_section;
	}
}
if ( 1 !== substr_count( $teacher_sidebar, 'href="#advit-dashboard-classes"' ) ) {
	$failures[] = 'teacher navigation should not duplicate the class schedule link';
}
$GLOBALS['advit_test_user']->roles = array( 'administrator' );

$GLOBALS['advit_test_pages']['role-dashboard']->post_content = 'Existing dashboard introduction';
$GLOBALS['advit_test_pages']['role-dashboard']->post_status = 'draft';
$admin_login = Advit_Portals::render_login( array( 'portal' => 'admin' ) );
if ( 'Existing dashboard introduction' . "\n\n" . '[advit_portal_dashboard]' !== $GLOBALS['advit_test_pages']['role-dashboard']->post_content ) {
	$failures[] = 'an existing dashboard page should keep its content and receive the missing shortcode';
}
if ( 'publish' !== $GLOBALS['advit_test_pages']['role-dashboard']->post_status ) {
	$failures[] = 'an existing dashboard page should be published so signed-in users can open it';
}
if ( false === strpos( $admin_login, 'href="https://example.test/role-dashboard/"' ) ) {
	$failures[] = 'an existing dashboard page should still be the button destination';
}

$GLOBALS['advit_test_user']->roles = array( 'advit_student' );
$student_login = Advit_Portals::render_login( array( 'portal' => 'student' ) );
if ( false === strpos( $student_login, 'href="https://example.test/student-dashboard/"' ) ) {
	$failures[] = 'signed-in students should get their own dashboard URL';
}
if ( ! isset( $GLOBALS['advit_test_pages']['student-dashboard'] ) ) {
	$failures[] = 'a missing student dashboard page should also be created';
}

$GLOBALS['advit_test_logged_in'] = false;
$guest_dashboard = Advit_Portals::render_dashboard();
if ( ! str_contains( $guest_dashboard, 'advit-portal-login' ) || ! str_contains( $guest_dashboard, '<form id="loginform">' ) ) {
	$failures[] = 'signed-out dashboard users should receive the styled, full-width login form wrapper';
}

if ( $failures ) {
	fwrite( STDERR, 'Failed: ' . implode( ', ', $failures ) . PHP_EOL );
	exit( 1 );
}

echo "Portal dashboard route checks passed." . PHP_EOL;
