<?php
/**
 * Focused tests for the class-calendar date validation.
 *
 * Run standalone: php advit-education-management/tests/test-class-enrollment.php
 *
 * @package Advit_EMS
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/../../' );
}

function wp_timezone(): DateTimeZone {
	return new DateTimeZone( 'Asia/Kathmandu' );
}

function current_time( string $type ): string {
	return 'Y-m-d' === $type ? ( new DateTimeImmutable( 'now', wp_timezone() ) )->format( 'Y-m-d' ) : '';
}

function absint( $value ): int {
	return abs( (int) $value );
}

function get_option( string $key, $default = false ) {
	return 'advit_booking_settings' === $key
		? array( 'services' => array( 'online_class' => array( 'enabled' => true, 'horizon_days' => 180 ) ) )
		: $default;
}

require_once __DIR__ . '/../includes/class-advit-bookings.php';
require_once __DIR__ . '/../includes/class-advit-class-enrollment.php';

$validate_date = new ReflectionMethod( 'Advit_Class_Enrollment', 'valid_scheduled_date' );
$validate_date->setAccessible( true );
$can_join_batch = new ReflectionMethod( 'Advit_Class_Enrollment', 'student_can_join_batch' );
$today = new DateTimeImmutable( current_time( 'Y-m-d' ), wp_timezone() );
$first_date = $today->modify( '+1 day' );
$second_date = $first_date->modify( '+1 day' );
$batch = (object) array(
	'start_date' => $today->format( 'Y-m-d' ),
	'end_date' => $today->modify( '+30 days' )->format( 'Y-m-d' ),
	'class_days' => $first_date->format( 'l' ),
);
$assertions = array(
	'accepts a future date matching the batch weekday' => $validate_date->invoke( null, $batch, $first_date->format( 'Y-m-d' ) ),
	'rejects a future date on a different weekday' => ! $validate_date->invoke( null, $batch, $second_date->format( 'Y-m-d' ) ),
	'rejects a date outside the published range' => ! $validate_date->invoke( null, $batch, $today->modify( '+31 days' )->format( 'Y-m-d' ) ),
	'rejects an online class date beyond the configured six-month horizon' => ! $validate_date->invoke(
		null,
		(object) array(
			'start_date' => $today->format( 'Y-m-d' ),
			'end_date' => $today->modify( '+200 days' )->format( 'Y-m-d' ),
			'class_days' => $today->modify( '+181 days' )->format( 'l' ),
		),
		$today->modify( '+181 days' )->format( 'Y-m-d' )
	),
	'rejects a past date even when its weekday matches' => ! $validate_date->invoke(
		null,
		(object) array(
			'start_date' => $today->modify( '-14 days' )->format( 'Y-m-d' ),
			'end_date' => $today->modify( '+10 days' )->format( 'Y-m-d' ),
			'class_days' => $today->modify( '-1 day' )->format( 'l' ),
		),
		$today->modify( '-1 day' )->format( 'Y-m-d' )
	),
	'allows an unassigned student to join a batch' => $can_join_batch->invoke( null, '', 'IELTS Sunday' ),
	'allows an already assigned student to remain in the same batch' => $can_join_batch->invoke( null, 'IELTS Sunday', 'IELTS Sunday' ),
	'requires an explicit roster move from a different batch' => ! $can_join_batch->invoke( null, 'PTE Morning', 'IELTS Sunday' ),
);

$failed = array();
foreach ( $assertions as $description => $passed ) {
	if ( ! $passed ) {
		$failed[] = $description;
	}
}

if ( $failed ) {
	fwrite( STDERR, "Failed: " . implode( ', ', $failed ) . PHP_EOL );
	exit( 1 );
}

echo count( $assertions ) . " class enrollment checks passed." . PHP_EOL;
