<?php
/**
 * Focused tests for the Reception CRM overview.
 *
 * Run standalone: php tests/test-reception-crm.php
 *
 * @package Advit_EMS
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/../' );
}

class Advit_Test_Reception_CRM_WPDB {
	public string $prefix = 'wp_';
	public string $last_query = '';
	public array $last_arguments = array();

	public function get_row( string $query ): object {
		return (object) array( 'total' => 7, 'new_this_month' => 2 );
	}

	public function get_results( string $query ): array {
		$this->last_query = $query;
		if ( false !== strpos( $query, 'FROM wp_advit_reception_followup_tasks t' ) ) {
			return array(
				(object) array(
					'id' => 22,
					'inquiry_id' => 5,
					'due_date' => '2026-12-03',
					'due_time' => null,
					'task_type' => 'call',
					'note' => 'Confirm program choice',
					'status' => 'pending',
					'completed_at' => null,
					'full_name' => 'Test Student',
					'phone' => '+977 9800000000',
					'course_interest' => 'IELTS',
				),
			);
		}
		if ( false !== strpos( $query, 'GROUP BY status' ) ) {
			return array(
				(object) array( 'status' => 'new', 'total' => 2 ),
				(object) array( 'status' => 'application_submitted', 'total' => 3 ),
				(object) array( 'status' => 'interview', 'total' => 1 ),
				(object) array( 'status' => 'enrolled', 'total' => 1 ),
			);
		}
		return array(
			(object) array( 'source' => 'website', 'total' => 4 ),
			(object) array( 'source' => 'referral', 'total' => 3 ),
		);
	}

	public function get_var( string $query ): int {
		return 1;
	}

	public function prepare( string $query, ...$args ): string {
		$this->last_query = $query;
		$this->last_arguments = $args;
		return $query;
	}
}

$GLOBALS['wpdb'] = new Advit_Test_Reception_CRM_WPDB();
$GLOBALS['advit_test_hooks'] = array();

function add_action( string $hook, callable $callback ): void {
	$GLOBALS['advit_test_hooks'][ $hook ] = $callback;
}

function __( string $text, string $domain = 'default' ): string {
	return $text;
}

function esc_html__( string $text, string $domain = 'default' ): string {
	return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' );
}

function esc_html_e( string $text, string $domain = 'default' ): void {
	echo htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' );
}

function esc_attr__( string $text, string $domain = 'default' ): string {
	return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' );
}

function esc_attr_e( string $text, string $domain = 'default' ): void {
	echo htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' );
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

function remove_query_arg( array|string $key, ?string $url = null ): string {
	return $url ?? 'https://example.test/role-dashboard/';
}

function esc_sql( string $value ): string {
	return addslashes( $value );
}

function admin_url( string $path = '' ): string {
	return '/wp-admin/' . $path;
}

function wp_nonce_field( string $action ): void {
	echo '<input type="hidden" name="_wpnonce" value="' . esc_attr( $action ) . '">';
}

function number_format_i18n( int $number ): string {
	return number_format( $number );
}

function current_time( string $type ): string {
	return '2026-12-03';
}

function wp_timezone(): DateTimeZone {
	return new DateTimeZone( 'Asia/Kathmandu' );
}

function _n( string $single, string $plural, int $number, string $domain = 'default' ): string {
	return 1 === $number ? $single : $plural;
}

function wp_date( string $format, int $timestamp ): string {
	return date( $format, $timestamp );
}

function get_option( string $key ): string {
	return 'H:i';
}

require_once __DIR__ . '/../includes/class-advit-reception-inquiries.php';
Advit_Reception_Inquiries::init();

$failures = array();
$expected_hooks = array(
	'admin_post_advit_reception_followup_schedule',
	'admin_post_advit_reception_followup_export',
	'admin_post_advit_reception_followup_complete',
);
foreach ( $expected_hooks as $hook ) {
	if ( ! isset( $GLOBALS['advit_test_hooks'][ $hook ] ) ) {
		$failures[] = 'Reception must register its follow-up scheduling and completion handlers';
		break;
	}
}

$summary_method = new ReflectionMethod( Advit_Reception_Inquiries::class, 'get_crm_summary' );
$summary_method->setAccessible( true );
$summary = $summary_method->invoke( null );

if (
	7 !== $summary['total']
	|| 2 !== $summary['new_this_month']
	|| 1 !== $summary['overdue']
	|| 3 !== $summary['stages']['application_submitted']
	|| 1 !== $summary['stages']['interview']
	|| 4 !== (int) $summary['sources'][0]->total
) {
	$failures[] = 'CRM metrics should reflect saved lead totals, stages, sources, and overdue follow-ups';
}

$range_method = new ReflectionMethod( Advit_Reception_Inquiries::class, 'normalize_followup_report_range' );
$range_method->setAccessible( true );
if ( array( '2026-12-03', '2026-12-03' ) !== $range_method->invoke( null, '', '' ) ) {
	$failures[] = 'Follow-up report should default to the current day';
}
if ( array( '2026-12-01', '2026-12-07' ) !== $range_method->invoke( null, '2026-12-01', '2026-12-07' ) ) {
	$failures[] = 'Follow-up report should accept weekly or custom date ranges';
}
if ( null !== $range_method->invoke( null, '2026-12-08', '2026-12-01' ) || null !== $range_method->invoke( null, '2026-02-30', '2026-03-01' ) ) {
	$failures[] = 'Follow-up report should reject reversed or invalid dates';
}

$report_tasks_method = new ReflectionMethod( Advit_Reception_Inquiries::class, 'get_followup_report_tasks' );
$report_tasks_method->setAccessible( true );
$report_tasks = $report_tasks_method->invoke( null, '2026-12-01', '2026-12-31' );
if (
	1 !== count( $report_tasks )
	|| array( '2026-12-01', '2026-12-31' ) !== $GLOBALS['wpdb']->last_arguments
	|| false !== strpos( strtoupper( $GLOBALS['wpdb']->last_query ), 'LIMIT' )
) {
	$failures[] = 'Follow-up report query should include the complete selected date range without truncating records';
}

$render_method = new ReflectionMethod( Advit_Reception_Inquiries::class, 'render_crm_overview' );
$render_method->setAccessible( true );
$statuses = array(
	'new' => 'New',
	'contacted' => 'Contacted',
	'application_submitted' => 'Application submitted',
	'interview' => 'Interview',
	'enrolled' => 'Enrolled',
	'closed' => 'Closed',
);
$task_types = array( 'call' => 'Follow-up call', 'other' => 'Other' );
$tasks = array(
	(object) array(
		'id' => 8,
		'inquiry_id' => 5,
		'due_date' => '2026-12-04',
		'due_time' => null,
		'task_type' => 'call',
		'note' => 'Confirm program choice',
		'full_name' => 'Test Student',
		'phone' => '+977 9800000000',
		'course_interest' => 'IELTS',
	),
);
ob_start();
$render_method->invoke( null, $summary, $tasks, $statuses, $task_types );
$html = (string) ob_get_clean();
if (
	false === strpos( $html, 'Admissions pipeline' )
	|| false === strpos( $html, 'Application submitted' )
	|| false === strpos( $html, 'Where leads come from' )
	|| false === strpos( $html, 'Test Student' )
	|| false === strpos( $html, 'Confirm program choice' )
	|| false === strpos( $html, 'advit_reception_followup_complete' )
) {
	$failures[] = 'CRM rendering should include the application pipeline, source breakdown, and actionable scheduled follow-ups';
}

$followup_report_method = new ReflectionMethod( Advit_Reception_Inquiries::class, 'render_followup_report' );
$followup_report_method->setAccessible( true );
ob_start();
$followup_report_method->invoke( null, $report_tasks, '2026-12-01', '2026-12-31', $task_types );
$report_html = (string) ob_get_clean();
if (
	false === strpos( $report_html, 'Follow-up schedule report' )
	|| false === strpos( $report_html, 'Download Excel CSV' )
	|| false === strpos( $report_html, 'Print / Save PDF' )
	|| false === strpos( $report_html, 'Confirm program choice' )
	|| false === strpos( $report_html, '2026-12-01 to 2026-12-31' )
) {
	$failures[] = 'Follow-up report should render the selected range, task records, and both export options';
}

$csv_safe_method = new ReflectionMethod( Advit_Reception_Inquiries::class, 'csv_safe_value' );
$csv_safe_method->setAccessible( true );
if ( "'=SUM(A1:A2)" !== $csv_safe_method->invoke( null, '=SUM(A1:A2)' ) || 'Pending' !== $csv_safe_method->invoke( null, 'Pending' ) ) {
	$failures[] = 'Follow-up CSV should neutralize spreadsheet formulas without changing ordinary values';
}
$csv_tasks = $report_tasks;
$csv_tasks[0] = clone $report_tasks[0];
$csv_tasks[0]->note = '=SUM(A1:A2)';
$csv_stream = fopen( 'php://temp', 'w+' );
$write_csv_method = new ReflectionMethod( Advit_Reception_Inquiries::class, 'write_followup_csv' );
$write_csv_method->setAccessible( true );
$write_csv_method->invoke( null, $csv_stream, $csv_tasks );
rewind( $csv_stream );
$csv_header = fgetcsv( $csv_stream );
$csv_row = fgetcsv( $csv_stream );
fclose( $csv_stream );
if (
	8 !== count( $csv_header )
	|| 8 !== count( $csv_row )
	|| 'Test Student' !== $csv_row[2]
	|| 'Follow-up call' !== $csv_row[5]
	|| "'=SUM(A1:A2)" !== $csv_row[6]
	|| 'Pending' !== $csv_row[7]
) {
	$failures[] = 'Follow-up CSV should include the report columns and formula-safe task data';
}

if ( $failures ) {
	fwrite( STDERR, 'Failed: ' . implode( '; ', $failures ) . PHP_EOL );
	exit( 1 );
}

echo "Reception CRM checks passed." . PHP_EOL;
