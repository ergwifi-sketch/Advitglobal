<?php
/**
 * Focused tests for batch and student-targeted learning material access.
 *
 * Run standalone: php advit-education-management/tests/test-learning-material-access.php
 *
 * @package Advit_EMS
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/../../' );
}

class Advit_Learning_Test_User {
	public int $ID;
	public array $roles;

	public function __construct( int $id, array $roles ) {
		$this->ID = $id;
		$this->roles = $roles;
	}
}

class Advit_Learning_Test_Database {
	public string $prefix = 'wp_';
	public array $students = array();
	public array $prepared_args = array();

	public function prepare( string $query, ...$args ): string {
		$this->prepared_args = $args;
		return $query;
	}

	public function get_var( string $query ) {
		$user_id = (int) ( $this->prepared_args[0] ?? 0 );
		$batch_code = (string) ( $this->prepared_args[1] ?? '' );
		$assigned_id = isset( $this->prepared_args[2] ) ? (int) $this->prepared_args[2] : 0;
		foreach ( $this->students as $student ) {
			if ( $student['user_id'] === $user_id && $student['batch_code'] === $batch_code && ( 0 === $assigned_id || $student['id'] === $assigned_id ) ) {
				return $student['id'];
			}
		}
		return null;
	}
}

$GLOBALS['wpdb'] = new Advit_Learning_Test_Database();
$GLOBALS['advit_learning_test_user'] = new Advit_Learning_Test_User( 101, array( 'advit_student' ) );
$GLOBALS['advit_learning_test_meta'] = array();

function wp_get_current_user(): Advit_Learning_Test_User {
	return $GLOBALS['advit_learning_test_user'];
}

function get_post_meta( int $post_id, string $key, bool $single = false ) {
	return $GLOBALS['advit_learning_test_meta'][ $post_id ][ $key ] ?? '';
}

function current_user_can( string $capability ): bool {
	return false;
}

function advit_user_can( string $module, string $action ): bool {
	return false;
}

require_once __DIR__ . '/../includes/class-advit-learning.php';

$GLOBALS['wpdb']->students = array(
	array( 'id' => 5, 'user_id' => 101, 'batch_code' => 'Batch A' ),
	array( 'id' => 6, 'user_id' => 202, 'batch_code' => 'Batch A' ),
	array( 'id' => 7, 'user_id' => 202, 'batch_code' => 'Batch B' ),
);
$access_check = new ReflectionMethod( Advit_Learning::class, 'can_access_material' );
$access_check->setAccessible( true );
$checks = array();

$GLOBALS['advit_learning_test_user'] = new Advit_Learning_Test_User( 101, array( 'advit_student' ) );
$GLOBALS['advit_learning_test_meta'][50]['_advit_material_student_id'] = 5;
$checks['the assigned student can access their individual material'] = $access_check->invoke( null, 'Batch A', 50 );

$GLOBALS['advit_learning_test_user'] = new Advit_Learning_Test_User( 202, array( 'advit_student' ) );
$checks['another student in the batch cannot access an individual assignment'] = ! $access_check->invoke( null, 'Batch A', 50 );
$checks['a student in the batch can access shared material'] = $access_check->invoke( null, 'Batch A', 51 );
$GLOBALS['advit_learning_test_user'] = new Advit_Learning_Test_User( 101, array( 'advit_student' ) );
$checks['a student outside the batch cannot access shared material'] = ! $access_check->invoke( null, 'Batch B', 51 );

$failed = array_keys( $checks, false, true );
if ( $failed ) {
	fwrite( STDERR, 'Failed: ' . implode( ', ', $failed ) . PHP_EOL );
	exit( 1 );
}

echo count( $checks ) . " learning material access checks passed.\n";
