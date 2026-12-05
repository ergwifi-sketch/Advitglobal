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

echo "Teacher dashboard overview tests passed.\n";
