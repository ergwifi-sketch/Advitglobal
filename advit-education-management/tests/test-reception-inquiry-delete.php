<?php
/**
 * Focused tests for permanent Reception inquiry deletion.
 *
 * Run standalone: php tests/test-reception-inquiry-delete.php
 *
 * @package Advit_EMS
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/../' );
}

class Advit_Test_Inquiry_Delete_WPDB {
	public string $prefix = 'wp_';
	public string $last_error = '';
	public array $queries = array();
	public array $deletions = array();
	public bool $inquiry_exists = true;
	public string $fail_delete_table = '';

	public function prepare( string $query, ...$args ): string {
		return $query;
	}

	public function get_var( string $query ): int|false {
		return $this->inquiry_exists ? 41 : false;
	}

	public function query( string $query ): int|false {
		$this->queries[] = $query;
		return 1;
	}

	public function delete( string $table, array $where, array $format = array() ): int|false {
		$this->deletions[] = $table;
		if ( $this->fail_delete_table === $table ) {
			$this->last_error = 'Simulated delete failure';
			return false;
		}
		return 1;
	}
}

class Advit_Test_Inquiry_Delete_Exception extends RuntimeException {
	public int $response;

	public function __construct( string $message, int $response = 0 ) {
		parent::__construct( $message );
		$this->response = $response;
	}
}

class Advit_Test_Inquiry_Delete_Redirect extends RuntimeException {
	public string $url;

	public function __construct( string $url ) {
		parent::__construct( $url );
		$this->url = $url;
	}
}

$GLOBALS['wpdb'] = new Advit_Test_Inquiry_Delete_WPDB();
$GLOBALS['advit_test_hooks'] = array();
$GLOBALS['advit_test_role'] = 'advit_receptionist';
$GLOBALS['advit_test_audit'] = array();

function add_action( string $hook, callable $callback ): void {
	$GLOBALS['advit_test_hooks'][ $hook ] = $callback;
}

function __( string $text, string $domain = 'default' ): string {
	return $text;
}

function esc_html__( string $text, string $domain = 'default' ): string {
	return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' );
}

function wp_get_current_user(): object {
	return (object) array( 'roles' => array( $GLOBALS['advit_test_role'] ) );
}

function is_user_logged_in(): bool {
	return true;
}

function get_current_user_id(): int {
	return 7;
}

function absint( $value ): int {
	return abs( (int) $value );
}

function check_admin_referer( string $action ): void {
	$GLOBALS['advit_test_nonce_action'] = $action;
}

function wp_die( string $message, string $title = '', array $args = array() ): void {
	throw new Advit_Test_Inquiry_Delete_Exception( $message, (int) ( $args['response'] ?? 0 ) );
}

function advit_audit( string $action, string $object_type, int $object_id, array $details = array() ): void {
	$GLOBALS['advit_test_audit'][] = array( $action, $object_type, $object_id, $details );
}

function wp_get_referer(): string {
	return 'https://example.test/role-dashboard/?advit_inquiry_view=archived';
}

function home_url( string $path = '/' ): string {
	return 'https://example.test' . $path;
}

function remove_query_arg( array|string $key, string $url ): string {
	return $url;
}

function add_query_arg( array $args, string $url ): string {
	return $url;
}

function wp_safe_redirect( string $url ): void {
	throw new Advit_Test_Inquiry_Delete_Redirect( $url );
}

require_once __DIR__ . '/../includes/class-advit-reception-inquiries.php';
Advit_Reception_Inquiries::init();

$failures = array();
if ( ! isset( $GLOBALS['advit_test_hooks']['admin_post_advit_reception_inquiry_delete'] ) ) {
	$failures[] = 'Permanent inquiry deletion must register an admin-post handler';
}

$_POST['inquiry_id'] = '41';
try {
	Advit_Reception_Inquiries::handle_delete();
	$failures[] = 'Reception staff must not be allowed to permanently delete inquiries';
} catch ( Advit_Test_Inquiry_Delete_Exception $exception ) {
	if ( 403 !== $exception->response || ! empty( $GLOBALS['wpdb']->queries ) || ! empty( $GLOBALS['wpdb']->deletions ) ) {
		$failures[] = 'Unauthorized deletion must be denied before database changes';
	}
}

$GLOBALS['advit_test_role'] = 'advit_super_admin';
$GLOBALS['wpdb']->inquiry_exists = false;
try {
	Advit_Reception_Inquiries::handle_delete();
	$failures[] = 'An active or missing inquiry must not be deleted';
} catch ( Advit_Test_Inquiry_Delete_Exception $exception ) {
	if ( 404 !== $exception->response || ! empty( $GLOBALS['wpdb']->queries ) ) {
		$failures[] = 'Deletion must be limited to existing archived inquiries';
	}
}

$GLOBALS['wpdb']->inquiry_exists = true;
try {
	Advit_Reception_Inquiries::handle_delete();
	$failures[] = 'A successful deletion should return to the archived inquiry view';
} catch ( Advit_Test_Inquiry_Delete_Redirect $redirect ) {
	if ( false === strpos( $redirect->url, 'advit-dashboard-inquiries' ) ) {
		$failures[] = 'Successful deletion should redirect to the inquiry dashboard';
	}
}

$expected_deletions = array(
	'wp_advit_reception_followups',
	'wp_advit_reception_followup_tasks',
	'wp_advit_reception_inquiries',
);
if ( $expected_deletions !== $GLOBALS['wpdb']->deletions || array( 'START TRANSACTION', 'COMMIT' ) !== $GLOBALS['wpdb']->queries ) {
	$failures[] = 'Deletion should transactionally remove notes and scheduled tasks before the inquiry';
}
if ( empty( $GLOBALS['advit_test_audit'] ) || 'reception_inquiry_permanently_deleted' !== $GLOBALS['advit_test_audit'][0][0] ) {
	$failures[] = 'Successful deletion should create a non-PII audit event';
}

$GLOBALS['wpdb']->queries = array();
$GLOBALS['wpdb']->deletions = array();
$GLOBALS['wpdb']->fail_delete_table = 'wp_advit_reception_followup_tasks';
try {
	Advit_Reception_Inquiries::handle_delete();
	$failures[] = 'A failed child-record delete should report an error';
} catch ( Advit_Test_Inquiry_Delete_Exception $exception ) {
	if ( 500 !== $exception->response || array( 'START TRANSACTION', 'ROLLBACK' ) !== $GLOBALS['wpdb']->queries || in_array( 'wp_advit_reception_inquiries', $GLOBALS['wpdb']->deletions, true ) ) {
		$failures[] = 'A failed child-record delete should roll back without deleting the inquiry';
	}
}

if ( $failures ) {
	fwrite( STDERR, implode( PHP_EOL, $failures ) . PHP_EOL );
	exit( 1 );
}

echo "Reception inquiry deletion checks passed\n";
