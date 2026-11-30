<?php
/**
 * Hash-chained immutable audit logger for ADVIT EMS.
 *
 * @package Advit_EMS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Provides append-only SHA-256 hash-chained audit log entries.
 */
class Advit_Audit {

	/**
	 * Append a new audit entry linked to the previous entry hash.
	 *
	 * @param string               $action    Action identifier (e.g. website_save, matrix_update).
	 * @param string               $module    Module key (e.g. website, staff, inquiries).
	 * @param int                  $object_id Related record ID (0 for global options).
	 * @param array<string, mixed> $diff      Field-level diff (never stores long text bodies).
	 * @param int                  $user_id   Actor user ID (0 = current user).
	 * @return int|false Inserted row ID or false on failure.
	 */
	public static function log( string $action, string $module, int $object_id = 0, array $diff = array(), int $user_id = 0 ): int|false {
		global $wpdb;

		$table = $wpdb->prefix . 'advit_audit_logs';
		if ( ! self::table_exists( $table ) ) {
			return false;
		}

		$actor_id = $user_id > 0 ? $user_id : get_current_user_id();
		$compact  = self::compact_diff( $diff );
		$diff_json = wp_json_encode( $compact, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
		if ( ! is_string( $diff_json ) ) {
			$diff_json = '{}';
		}

		$tz         = new DateTimeZone( 'Asia/Kathmandu' );
		$created_at = ( new DateTimeImmutable( 'now', $tz ) )->format( 'Y-m-d H:i:s' );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name is internal.
		$prev_hash = (string) $wpdb->get_var( "SELECT entry_hash FROM `{$table}` ORDER BY id DESC LIMIT 1" );
		if ( '' === $prev_hash ) {
			$prev_hash = str_repeat( '0', 64 );
		}

		$payload    = self::build_hash_payload( $prev_hash, $created_at, $actor_id, $module, $action, $object_id, $diff_json );
		$entry_hash = hash( 'sha256', $payload );

		$ip_raw  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$ip_hash = '' !== $ip_raw ? hash( 'sha256', $ip_raw . wp_salt( 'auth' ) ) : '';

		$inserted = $wpdb->insert(
			$table,
			array(
				'actor_id'   => $actor_id,
				'module'     => sanitize_key( $module ),
				'action'     => sanitize_key( $action ),
				'object_id'  => $object_id,
				'diff_json'  => $diff_json,
				'ip_hash'    => $ip_hash,
				'prev_hash'  => $prev_hash,
				'entry_hash' => $entry_hash,
				'created_at' => $created_at,
			),
			array( '%d', '%s', '%s', '%d', '%s', '%s', '%s', '%s', '%s' )
		);

		if ( false === $inserted ) {
			return false;
		}

		return (int) $wpdb->insert_id;
	}

	/**
	 * Build deterministic hash payload string.
	 *
	 * @param string $prev_hash  Previous row hash.
	 * @param string $created_at Timestamp string.
	 * @param int    $actor_id   User ID.
	 * @param string $module     Module slug.
	 * @param string $action     Action slug.
	 * @param int    $object_id  Object ID.
	 * @param string $diff_json  JSON diff string.
	 * @return string
	 */
	public static function build_hash_payload(
		string $prev_hash,
		string $created_at,
		int $actor_id,
		string $module,
		string $action,
		int $object_id,
		string $diff_json
	): string {
		return implode(
			'|',
			array(
				$prev_hash,
				$created_at,
				(string) $actor_id,
				sanitize_key( $module ),
				sanitize_key( $action ),
				(string) $object_id,
				$diff_json,
			)
		);
	}

	/**
	 * Verify integrity of the entire audit chain.
	 *
	 * @return array{valid:bool,checked:int,broken_id:int|null}
	 */
	public static function verify_chain(): array {
		global $wpdb;
		$table = $wpdb->prefix . 'advit_audit_logs';

		if ( ! self::table_exists( $table ) ) {
			return array(
				'valid'     => true,
				'checked'   => 0,
				'broken_id' => null,
			);
		}

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name is internal.
		$rows = $wpdb->get_results( "SELECT id, actor_id, module, action, object_id, diff_json, prev_hash, entry_hash, created_at FROM `{$table}` ORDER BY id ASC", ARRAY_A );
		if ( ! is_array( $rows ) ) {
			return array(
				'valid'     => true,
				'checked'   => 0,
				'broken_id' => null,
			);
		}

		$expected_prev = str_repeat( '0', 64 );
		$checked       = 0;

		foreach ( $rows as $row ) {
			++$checked;
			$payload  = self::build_hash_payload(
				$expected_prev,
				(string) $row['created_at'],
				(int) $row['actor_id'],
				(string) $row['module'],
				(string) $row['action'],
				(int) $row['object_id'],
				(string) $row['diff_json']
			);
			$expected = hash( 'sha256', $payload );

			if ( ! hash_equals( $expected_prev, (string) $row['prev_hash'] ) || ! hash_equals( $expected, (string) $row['entry_hash'] ) ) {
				return array(
					'valid'     => false,
					'checked'   => $checked,
					'broken_id' => (int) $row['id'],
				);
			}

			$expected_prev = (string) $row['entry_hash'];
		}

		return array(
			'valid'     => true,
			'checked'   => $checked,
			'broken_id' => null,
		);
	}

	/**
	 * Strip or summarize long text bodies from diffs so audit rows remain lean.
	 *
	 * @param array<string, mixed> $diff Field-level changes.
	 * @return array<string, mixed>
	 */
	public static function compact_diff( array $diff ): array {
		$out = array();
		foreach ( $diff as $key => $value ) {
			$safe_key = sanitize_key( (string) $key );
			if ( is_array( $value ) ) {
				$out[ $safe_key ] = self::compact_diff_pair( $value );
			} elseif ( is_string( $value ) ) {
				$out[ $safe_key ] = self::summarize_scalar( $value );
			} else {
				$out[ $safe_key ] = $value;
			}
		}
		return $out;
	}

	/**
	 * Summarize a field-level diff entry.
	 *
	 * @param array<mixed> $pair Diff entry.
	 * @return array<mixed>
	 */
	private static function compact_diff_pair( array $pair ): array {
		$result = array();
		foreach ( $pair as $k => $v ) {
			$safe_k = is_string( $k ) ? sanitize_key( $k ) : (int) $k;
			if ( is_array( $v ) ) {
				$result[ $safe_k ] = self::compact_diff_pair( $v );
			} elseif ( is_string( $v ) ) {
				$result[ $safe_k ] = self::summarize_scalar( $v );
			} else {
				$result[ $safe_k ] = $v;
			}
		}
		return $result;
	}

	/**
	 * Shorten strings longer than 120 characters to a length + hash fingerprint.
	 *
	 * @param string $value Raw string value.
	 * @return string
	 */
	private static function summarize_scalar( string $value ): string {
		$plain = wp_strip_all_tags( $value );
		if ( strlen( $plain ) > 120 ) {
			return sprintf( '[text len=%d sha256=%s]', strlen( $plain ), substr( hash( 'sha256', $plain ), 0, 12 ) );
		}
		return $plain;
	}

	/**
	 * Check whether the audit table exists.
	 *
	 * @param string $table Table name.
	 * @return bool
	 */
	private static function table_exists( string $table ): bool {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$found = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) );
		return $found === $table;
	}
}

/**
 * Global audit logging helper required by ADVIT EMS modules.
 *
 * @param string               $action    Action identifier.
 * @param string               $module    Module key.
 * @param int                  $object_id Related ID.
 * @param array<string, mixed> $diff      Field-level diff.
 * @param int                  $user_id   Actor ID.
 * @return int|false
 */
function advit_audit( string $action, string $module, int $object_id = 0, array $diff = array(), int $user_id = 0 ): int|false {
	return Advit_Audit::log( $action, $module, $object_id, $diff, $user_id );
}
