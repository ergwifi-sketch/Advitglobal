<?php
/**
 * Focused tests for the Accounts dashboard expense pie chart.
 *
 * Run standalone: php advit-education-management/tests/test-finance-dashboard-charts.php
 *
 * @package Advit_EMS
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/../../' );
}

class Advit_Test_Finance_WPDB {
	public string $prefix = 'wp_';
	public array $rows = array();
	public string $last_query = '';

	public function prepare( string $query, ...$args ): string {
		$this->last_query = $query;
		return $query;
	}

	public function get_results( string $query ): array {
		$this->last_query = $query;
		return $this->rows;
	}
}

$GLOBALS['wpdb'] = new Advit_Test_Finance_WPDB();

function __( string $text, string $domain = 'default' ): string {
	return $text;
}

function esc_html_e( string $text, string $domain = 'default' ): void {
	echo htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' );
}

function esc_html__( string $text, string $domain = 'default' ): string {
	return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' );
}

function esc_attr_e( string $text, string $domain = 'default' ): void {
	echo htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' );
}

function esc_attr( string $text ): string {
	return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' );
}

function esc_html( string $text ): string {
	return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' );
}

function number_format_i18n( float $number, int $decimals = 0 ): string {
	return number_format( $number, $decimals, '.', ',' );
}

require_once __DIR__ . '/../includes/class-advit-portals.php';

$failures = array();
$render_chart = new ReflectionMethod( Advit_Portals::class, 'expense_breakdown_chart' );
$render_chart->setAccessible( true );

$GLOBALS['wpdb']->rows = array(
	(object) array( 'category' => 'Course Materials', 'total' => '80.00' ),
	(object) array( 'category' => 'Office Rent', 'total' => '20.00' ),
);
ob_start();
$render_chart->invoke( null, '2026-01-01', '2026-12-03' );
$chart = (string) ob_get_clean();
if (
	false === strpos( $chart, 'class="advit-expense-pie"' )
	|| false === strpos( $chart, '#1d70b8 0.00deg 288.00deg' )
	|| false === strpos( $chart, '#e65e4f 288.00deg 360.00deg' )
	|| false === strpos( $chart, 'Course Materials' )
	|| false === strpos( $chart, '80%' )
	|| false === strpos( $chart, '20%' )
) {
	$failures[] = 'expense categories should render as a correctly proportioned pie chart and legend';
}
if ( false === strpos( $GLOBALS['wpdb']->last_query, "status = 'approved'" ) || false === strpos( $GLOBALS['wpdb']->last_query, 'expense_date BETWEEN %s AND %s' ) ) {
	$failures[] = 'the chart should query only approved expenses within the selected year';
}

$GLOBALS['wpdb']->rows = array();
ob_start();
$render_chart->invoke( null, '2026-01-01', '2026-12-03' );
$empty_chart = (string) ob_get_clean();
if ( false === strpos( $empty_chart, 'No approved expense records are available for this year yet.' ) || false !== strpos( $empty_chart, 'class="advit-expense-pie"' ) ) {
	$failures[] = 'an empty expense period should show an explicit no-data message instead of a misleading chart';
}

if ( $failures ) {
	fwrite( STDERR, 'Failed: ' . implode( '; ', $failures ) . PHP_EOL );
	exit( 1 );
}

echo "Finance dashboard chart checks passed." . PHP_EOL;
