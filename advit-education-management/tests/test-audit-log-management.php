<?php
/**
 * Focused tests for audit log pagination and archival.
 *
 * Run standalone: php advit-education-management/tests/test-audit-log-management.php
 *
 * @package Advit_EMS
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/../../' );
}
if ( ! defined( 'ARRAY_A' ) ) {
	define( 'ARRAY_A', 'ARRAY_A' );
}

class Advit_Roles {
	public static function require_capability( string $module, string $action = 'view' ): void {
		if ( ! advit_user_can( $module, $action ) ) {
			throw new RuntimeException( 'forbidden' );
		}
	}
}

class Advit_Audit {
	public static array $logged = array();

	public static function verify_chain(): array {
		return array( 'valid' => true, 'checked' => 118, 'broken_id' => null );
	}

	public static function log( string $action, string $module, int $object_id = 0, array $diff = array(), int $user_id = 0 ): int|false {
		self::$logged[] = compact( 'action', 'module', 'object_id', 'diff', 'user_id' );
		return 900;
	}
}

class Advit_Audit_Test_WPDB {
	public string $prefix = 'wp_';
	public string $last_error = '';
	public array $queries = array();
	public array $inserts = array();
	public string $last_page_query = '';

	public function get_var( string $query ): int {
		return 118;
	}

	public function prepare( string $query, $arguments = null ): string {
		return $query;
	}

	public function get_results( string $query, $output = null ): array {
		$this->last_page_query = $query;
		$rows = array();
		for ( $id = 68; $id > 18; $id-- ) {
			$rows[] = array(
				'id' => $id,
				'actor_id' => 1,
				'module' => 'website',
				'action' => 'website_saved',
				'diff_json' => '{}',
				'entry_hash' => str_repeat( 'a', 64 ),
				'created_at' => '2026-12-05 12:00:00',
			);
		}
		return $rows;
	}

	public function get_col( string $query ): array {
		return array( 5, 7 );
	}

	public function query( string $query ): int|false {
		$this->queries[] = $query;
		return 1;
	}

	public function insert( string $table, array $data, array $format = array() ): int|false {
		$this->inserts[] = array( 'table' => $table, 'data' => $data, 'format' => $format );
		return 1;
	}
}

$GLOBALS['wpdb'] = new Advit_Audit_Test_WPDB();
$GLOBALS['advit_test_redirect'] = '';
$GLOBALS['advit_test_current_user_id'] = 17;

function advit_user_can( string $module, string $action = 'view' ): bool {
	return 'audit_logs' === $module && in_array( $action, array( 'view', 'delete' ), true );
}

function absint( $value ): int {
	return abs( (int) $value );
}

function wp_unslash( $value ) {
	return $value;
}

function __( string $text, string $domain = 'default' ): string {
	return $text;
}

function _n( string $single, string $plural, int $number, string $domain = 'default' ): string {
	return 1 === $number ? $single : $plural;
}

function esc_html__( string $text, string $domain = 'default' ): string {
	return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' );
}

function esc_html_e( string $text, string $domain = 'default' ): void {
	echo esc_html__( $text, $domain );
}

function esc_html( string $text ): string {
	return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' );
}

function esc_attr( string $text ): string {
	return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' );
}

function esc_url( string $url ): string {
	return htmlspecialchars( $url, ENT_QUOTES, 'UTF-8' );
}

function admin_url( string $path = '' ): string {
	return 'https://example.test/wp-admin/' . $path;
}

function add_query_arg( $key, $value = null, ?string $url = null ): string {
	if ( is_array( $key ) ) {
		$args = $key;
		$url = (string) $value;
	} else {
		$args = array( (string) $key => $value );
	}
	$parts = parse_url( (string) $url );
	parse_str( $parts['query'] ?? '', $query );
	$query = array_merge( $query, $args );
	return ( $parts['scheme'] ?? 'https' ) . '://' . ( $parts['host'] ?? 'example.test' ) . ( $parts['path'] ?? '/' ) . '?' . http_build_query( $query );
}

function wp_nonce_field( string $action ): void {
	echo '<input type="hidden" name="_wpnonce" value="test">';
}

function check_admin_referer( string $action ): bool {
	return true;
}

function get_current_user_id(): int {
	return (int) $GLOBALS['advit_test_current_user_id'];
}

function current_time( string $type ): string {
	return '2026-12-05 12:00:00';
}

function wp_die( string $message, string $title = '', array $args = array() ): void {
	throw new RuntimeException( $message );
}

function wp_safe_redirect( string $url ): void {
	$GLOBALS['advit_test_redirect'] = $url;
}

require_once __DIR__ . '/../includes/admin/class-advit-admin.php';

$_GET = array( 'paged' => '2' );
ob_start();
Advit_Admin::render_audit_logs();
$markup = (string) ob_get_clean();
$pagination_checks = array(
	'50 row SQL page' => str_contains( $GLOBALS['wpdb']->last_page_query, 'LIMIT %d OFFSET %d' ),
	'page label' => str_contains( $markup, 'Page 2 of 3' ),
	'row count label' => str_contains( $markup, 'Showing 51–100 of 118 visible entries' ),
	'50 selectable entries' => 50 === substr_count( $markup, 'name="audit_ids[]"' ),
	'next page link' => str_contains( $markup, 'Next &rarr;' ),
	'archive preserves hash chain' => str_contains( $markup, 'immutable chain and integrity check' ),
);
if ( in_array( false, $pagination_checks, true ) ) {
	fwrite( STDERR, "Failed: audit log should paginate 50 rows and expose archival controls. " . implode( ', ', array_keys( array_filter( $pagination_checks, static fn( $passed ): bool => ! $passed ) ) ) . PHP_EOL );
	exit( 1 );
}

$_POST = array( 'audit_ids' => array( '5', '7', array( 'invalid' ), '0' ) );
register_shutdown_function(
	static function (): void {
		$inserts = $GLOBALS['wpdb']->inserts;
		$transactions = $GLOBALS['wpdb']->queries;
		$redirect = $GLOBALS['advit_test_redirect'];
		$logged = Advit_Audit::$logged[0] ?? array();
		$archived_ids = array_column( $inserts, 'data' );
		$passed = count( $inserts ) === 2
			&& 'wp_advit_audit_log_archives' === ( $inserts[0]['table'] ?? '' )
			&& 5 === ( $inserts[0]['data']['audit_id'] ?? 0 )
			&& 7 === ( $inserts[1]['data']['audit_id'] ?? 0 )
			&& in_array( 'START TRANSACTION', $transactions, true )
			&& in_array( 'COMMIT', $transactions, true )
			&& 'audit_entries_archived' === ( $logged['action'] ?? '' )
			&& array( 5, 7 ) === ( $logged['diff']['entry_ids'] ?? array() )
			&& str_contains( $redirect, 'audit_archived=2' );
		if ( ! $passed ) {
			fwrite( STDERR, "Failed: archive action should log selected IDs and preserve the audit chain transactionally.\n" );
			exit( 1 );
		}
		echo "[PASS] Audit log pages contain at most 50 entries; selected rows are archived and logged.\n";
	}
);
Advit_Admin::handle_archive_audit_logs();
