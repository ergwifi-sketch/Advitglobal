<?php
/**
 * Focused tests for student course access expiry and end-date validation.
 *
 * Run standalone: php advit-education-management/tests/test-student-course-access.php
 *
 * @package Advit_EMS
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/../../' );
}

class WP_Error {}

class WP_User {}

function __( string $text, string $domain = 'default' ): string {
	return $text;
}

function is_wp_error( $value ): bool {
	return $value instanceof WP_Error;
}

function sanitize_text_field( string $value ): string {
	return trim( strip_tags( $value ) );
}

function wp_timezone(): DateTimeZone {
	return new DateTimeZone( 'Asia/Kathmandu' );
}

function current_time( string $type ): string {
	return ( new DateTimeImmutable( 'now', wp_timezone() ) )->format( $type );
}

require_once __DIR__ . '/../includes/class-advit-portals.php';
require_once __DIR__ . '/../includes/class-advit-student-approvals.php';

$today = current_time( 'Y-m-d' );
$yesterday = ( new DateTimeImmutable( $today, wp_timezone() ) )->modify( '-1 day' )->format( 'Y-m-d' );
$tomorrow = ( new DateTimeImmutable( $today, wp_timezone() ) )->modify( '+1 day' )->format( 'Y-m-d' );
$failures = array();

if ( ! Advit_Portals::is_course_access_expired( $yesterday ) ) {
	$failures[] = 'yesterday should be expired';
}
if ( Advit_Portals::is_course_access_expired( $today ) ) {
	$failures[] = 'access should remain available through the end date';
}
if ( Advit_Portals::is_course_access_expired( $tomorrow ) || Advit_Portals::is_course_access_expired( '' ) ) {
	$failures[] = 'future or unset dates should not be expired';
}

$date_validator = new ReflectionMethod( 'Advit_Student_Approvals', 'normalize_course_end_date' );
$date_validator->setAccessible( true );
if ( $today !== $date_validator->invoke( null, $today ) || $tomorrow !== $date_validator->invoke( null, $tomorrow ) ) {
	$failures[] = 'today and future course end dates should be accepted';
}
if ( ! is_wp_error( $date_validator->invoke( null, $yesterday ) ) || ! is_wp_error( $date_validator->invoke( null, 'not-a-date' ) ) ) {
	$failures[] = 'past and malformed course end dates should be rejected';
}

if ( $failures ) {
	fwrite( STDERR, 'Failed: ' . implode( ', ', $failures ) . PHP_EOL );
	exit( 1 );
}

echo "5 student course-access checks passed." . PHP_EOL;
