<?php
/**
 * Focused tests for dynamic course catalog (IELTS Academic/General, PTE Academic/Core, Duolingo, and custom future classes).
 *
 * Run standalone: php advit-education-management/tests/test-dynamic-courses.php
 *
 * @package Advit_EMS
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/../../' );
}

class WP_Error {
	private string $code;
	private string $message;
	public function __construct( string $code = '', string $message = '' ) {
		$this->code    = $code;
		$this->message = $message;
	}
	public function get_error_code(): string { return $this->code; }
	public function get_error_message(): string { return $this->message; }
}

$GLOBALS['advit_test_options'] = array();
$GLOBALS['advit_test_audits']  = array();

function __( string $t, string $d = '' ): string { return $t; }
function sanitize_key( string $v ): string { return strtolower( preg_replace( '/[^a-zA-Z0-9_-]/', '', $v ) ); }
function sanitize_text_field( string $v ): string { return trim( strip_tags( $v ) ); }
function get_option( string $k, $default = false ) { return $GLOBALS['advit_test_options'][ $k ] ?? $default; }
function update_option( string $k, $v, $autoload = null ): bool { $GLOBALS['advit_test_options'][ $k ] = $v; return true; }
function is_wp_error( $v ): bool { return $v instanceof WP_Error; }
function advit_audit( string $a, string $m, int $id = 0, array $d = array() ): void { $GLOBALS['advit_test_audits'][] = compact( 'a', 'm', 'id', 'd' ); }

require_once __DIR__ . '/../includes/students/class-advit-students.php';

$failures = array();

$defaults = Advit_Students::get_course_labels();
foreach ( array( 'ielts_academic', 'ielts_general', 'pte_academic', 'pte_core', 'duolingo' ) as $required_slug ) {
	if ( ! isset( $defaults[ $required_slug ] ) || ! Advit_Students::is_valid_course( $required_slug ) ) {
		$failures[] = "missing default course {$required_slug}";
	}
}

$added = Advit_Students::add_custom_course( 'Japanese JLPT N5' );
if ( is_wp_error( $added ) || 'japanese_jlpt_n5' !== $added['slug'] ) {
	$failures[] = 'custom course should auto-generate slug and save';
}
if ( ! Advit_Students::is_valid_course( 'japanese_jlpt_n5' ) || 'Japanese JLPT N5' !== Advit_Students::get_course_labels()['japanese_jlpt_n5'] ) {
	$failures[] = 'newly added custom course should be immediately available and valid';
}

$dup = Advit_Students::add_custom_course( 'Japanese JLPT N5' );
if ( ! is_wp_error( $dup ) || 'duplicate_course' !== $dup->get_error_code() ) {
	$failures[] = 'duplicate custom course should be rejected';
}

$explicit = Advit_Students::add_custom_course( 'SAT Prep', 'sat_prep' );
if ( is_wp_error( $explicit ) || 'sat_prep' !== $explicit['slug'] || ! Advit_Students::is_valid_course( 'sat_prep' ) ) {
	$failures[] = 'custom course with explicit slug should save cleanly';
}

$empty = Advit_Students::add_custom_course( '   ' );
if ( ! is_wp_error( $empty ) ) {
	$failures[] = 'empty course name must be rejected';
}

if ( $failures ) {
	fwrite( STDERR, 'FAILED: ' . implode( '; ', $failures ) . PHP_EOL );
	exit( 1 );
}

echo "Dynamic course catalog checks passed." . PHP_EOL;
