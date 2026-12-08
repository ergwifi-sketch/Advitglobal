<?php
/**
 * Focused tests for teacher dashboard task progress summaries.
 *
 * Run standalone: php advit-education-management/tests/test-teacher-dashboard-overview.php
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
	return 'Y-m-d' === $type ? '2026-12-08' : '2026-12-08 09:00:00';
}

function __( string $text, string $domain = 'default' ): string {
	return $text;
}

require_once __DIR__ . '/../includes/class-advit-learning.php';

$summarize = new ReflectionMethod( Advit_Learning::class, 'summarize_task_progress' );
$summarize->setAccessible( true );
$summary = $summarize->invoke(
	null,
	array(
		(object) array( 'assigned_count' => 5, 'completed_count' => 3 ),
		(object) array( 'assigned_count' => 3, 'completed_count' => 8 ),
		(object) array( 'assigned_count' => 0, 'completed_count' => 2 ),
	)
);

if ( 8 !== $summary['assigned'] || 6 !== $summary['completed'] || 2 !== $summary['pending'] || 75 !== $summary['rate'] ) {
	fwrite( STDERR, "Teacher task progress should aggregate counts and cap completions at assignments.\n" );
	exit( 1 );
}

$empty_summary = $summarize->invoke( null, array() );
if ( 0 !== $empty_summary['assigned'] || null !== $empty_summary['rate'] ) {
	fwrite( STDERR, "Teacher task progress should not report a percentage when there are no assignments.\n" );
	exit( 1 );
}

$scheduled_class_day = new ReflectionMethod( Advit_Learning::class, 'is_scheduled_class_day' );
$scheduled_class_day->setAccessible( true );
$attendance_day_checks = array(
	'accepts a date matching an English weekday schedule' => $scheduled_class_day->invoke( null, '2026-12-08', 'Tuesday, Thursday' ),
	'rejects a date outside the weekday schedule' => ! $scheduled_class_day->invoke( null, '2026-12-09', 'Tuesday, Thursday' ),
	'accepts daily schedules' => $scheduled_class_day->invoke( null, '2026-12-08', 'Daily' ),
	'rejects invalid calendar dates' => ! $scheduled_class_day->invoke( null, '2026-02-31', 'Daily' ),
);
foreach ( $attendance_day_checks as $description => $passed ) {
	if ( ! $passed ) {
		fwrite( STDERR, "Teacher attendance schedule check failed: {$description}.\n" );
		exit( 1 );
	}
}

$attendance_date_error = new ReflectionMethod( Advit_Learning::class, 'attendance_date_error' );
$attendance_date_error->setAccessible( true );
$attendance_date_checks = array(
	'accepts current date for a daily batch with legacy zero dates' => '' === $attendance_date_error->invoke( null, '2026-12-08', (object) array( 'start_date' => '0000-00-00', 'end_date' => '0000-00-00', 'class_days' => 'Daily' ) ),
	'reports a selected date after the batch end date' => 'This date is after the batch ended on 2026-12-07.' === $attendance_date_error->invoke( null, '2026-12-08', (object) array( 'start_date' => '2026-12-01', 'end_date' => '2026-12-07', 'class_days' => 'Daily' ) ),
	'rejects a future attendance date with a specific message' => 'Attendance cannot be marked for a future date.' === $attendance_date_error->invoke( null, '2026-12-09', (object) array( 'start_date' => '2026-12-01', 'end_date' => '2026-12-31', 'class_days' => 'Daily' ) ),
	'rejects a date that is not one of the selected weekdays' => 'This date is not a scheduled class day (Monday, Wednesday).' === $attendance_date_error->invoke( null, '2026-12-08', (object) array( 'start_date' => '2026-12-01', 'end_date' => '2026-12-31', 'class_days' => 'Monday, Wednesday' ) ),
);
foreach ( $attendance_date_checks as $description => $passed ) {
	if ( ! $passed ) {
		fwrite( STDERR, "Teacher attendance date validation failed: {$description}.\n" );
		exit( 1 );
	}
}

echo "Teacher dashboard overview tests passed.\n";
