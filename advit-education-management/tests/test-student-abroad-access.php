<?php
/**
 * Focused tests for student-abroad access checks.
 *
 * Run standalone: php tests/test-student-abroad-access.php
 *
 * @package Advit_EMS
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/../' );
}

class Advit_Test_Abroad_WPDB {
	public string $prefix = 'wp_';
	public string $last_query = '';
	public array $last_args = array();
	public ?object $student_record = null;
	public int $owned_application_id = 0;

	public function prepare( string $query, ...$args ): string {
		$this->last_query = $query;
		$this->last_args = $args;
		return $query;
	}

	public function get_row( string $query ): ?object {
		$this->last_query = $query;
		return $this->student_record;
	}

	public function get_var( string $query ): int {
		$this->last_query = $query;
		return ( $this->last_args[0] ?? 0 ) === $this->owned_application_id && 42 === ( $this->last_args[1] ?? 0 )
			? $this->owned_application_id
			: 0;
	}
}

$GLOBALS['wpdb'] = new Advit_Test_Abroad_WPDB();
$GLOBALS['advit_test_user_id'] = 42;
$GLOBALS['advit_test_logged_in'] = true;
$GLOBALS['advit_test_user'] = (object) array( 'roles' => array( 'advit_student' ) );
$GLOBALS['advit_test_portal_status'] = 'approved';
$GLOBALS['advit_test_capabilities'] = array();

function is_user_logged_in(): bool {
	return $GLOBALS['advit_test_logged_in'];
}

function get_current_user_id(): int {
	return $GLOBALS['advit_test_user_id'];
}

function wp_get_current_user(): object {
	return $GLOBALS['advit_test_user'];
}

function get_user_meta( int $user_id, string $key, bool $single = false ): string {
	return $GLOBALS['advit_test_portal_status'];
}

function current_user_can( string $capability ): bool {
	return in_array( $capability, $GLOBALS['advit_test_capabilities'], true );
}

function esc_html__( string $text, string $domain = 'default' ): string {
	return $text;
}

require_once __DIR__ . '/../includes/class-advit-student-abroad.php';

$failures = array();
$student_check = new ReflectionMethod( Advit_Student_Abroad::class, 'current_student_record' );
$student_check->setAccessible( true );
$application_owner_check = new ReflectionMethod( Advit_Student_Abroad::class, 'student_owns_application' );
$application_owner_check->setAccessible( true );
$document_access_check = new ReflectionMethod( Advit_Student_Abroad::class, 'can_download_document' );
$document_access_check->setAccessible( true );
$stage_check = new ReflectionMethod( Advit_Student_Abroad::class, 'is_valid_stage' );
$stage_check->setAccessible( true );

$GLOBALS['wpdb']->student_record = (object) array( 'id' => 17, 'student_code' => 'A-17' );
$student = $student_check->invoke( null, 17 );
if ( ! $student || 42 !== $GLOBALS['wpdb']->last_args[0] || false === strpos( $GLOBALS['wpdb']->last_query, 'archived = 0' ) ) {
	$failures[] = 'an approved student should resolve only their own active student record';
}

$GLOBALS['advit_test_user']->roles = array( 'advit_teacher' );
if ( null !== $student_check->invoke( null, 17 ) ) {
	$failures[] = 'non-student roles must not resolve a student record';
}
$GLOBALS['advit_test_user']->roles = array( 'advit_student' );
$GLOBALS['advit_test_portal_status'] = 'pending_verification';
if ( null !== $student_check->invoke( null, 17 ) ) {
	$failures[] = 'unapproved student accounts must not access the study-abroad module';
}
$GLOBALS['advit_test_portal_status'] = 'approved';

$GLOBALS['wpdb']->owned_application_id = 19;
if ( ! $application_owner_check->invoke( null, 19, 42 ) || $application_owner_check->invoke( null, 19, 43 ) ) {
	$failures[] = 'application ownership must be matched to the signed-in student';
}

$document = (object) array( 'student_user_id' => 42 );
if ( ! $document_access_check->invoke( null, $document ) ) {
	$failures[] = 'a student should be able to download their own document';
}
$document->student_user_id = 43;
if ( $document_access_check->invoke( null, $document ) ) {
	$failures[] = 'a student must not download another student document';
}
$GLOBALS['advit_test_capabilities'] = array( 'advit_manage_staff' );
if ( ! $document_access_check->invoke( null, $document ) ) {
	$failures[] = 'an authorized ADVIT administrator should be able to review documents';
}

if ( ! $stage_check->invoke( null, 'visa' ) || ! $stage_check->invoke( null, 'complete' ) || $stage_check->invoke( null, 'completed' ) ) {
	$failures[] = 'application milestones should accept only the defined tracking stages';
}

if ( $failures ) {
	fwrite( STDERR, 'Failed: ' . implode( '; ', $failures ) . PHP_EOL );
	exit( 1 );
}

echo "Study-abroad access checks passed." . PHP_EOL;
