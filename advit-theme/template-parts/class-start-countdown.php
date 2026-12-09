<?php
/**
 * Render the upcoming class countdown for a course page.
 *
 * @package Advit_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$page_key = isset( $args['page_key'] ) ? sanitize_key( (string) $args['page_key'] ) : '';
if ( ! in_array( $page_key, array( 'pte', 'ielts' ), true ) ) {
	return;
}

$page_data = advit_theme_get_page_data( $page_key );
$start_at  = trim( (string) ( $page_data['class_start_at'] ?? '' ) );
if ( empty( $page_data['class_start_enabled'] ) || '' === $start_at ) {
	return;
}

$timezone = new DateTimeZone( 'Asia/Kathmandu' );
$start    = DateTimeImmutable::createFromFormat( '!Y-m-d\TH:i', $start_at, $timezone );
if ( ! $start instanceof DateTimeImmutable ) {
	return;
}

$date_errors = DateTimeImmutable::getLastErrors();
if ( false !== $date_errors && ( 0 < $date_errors['warning_count'] || 0 < $date_errors['error_count'] ) ) {
	return;
}

if ( $start <= new DateTimeImmutable( 'now', $timezone ) ) {
	if ( 'weekly' === sanitize_key( (string) ( $page_data['class_start_repeat'] ?? 'none' ) ) ) {
		while ( $start <= new DateTimeImmutable( 'now', $timezone ) ) {
			$start = $start->modify( '+7 days' );
		}
	} else {
		return;
	}
}

$course_label = 'pte' === $page_key ? 'PTE' : 'IELTS';
$title        = trim( (string) ( $page_data['class_start_title'] ?? '' ) );
if ( '' === $title ) {
	$title = sprintf(
		/* translators: %s: course name */
		__( 'New %s class starts', 'advit-theme' ),
		$course_label
	);
}
$class_modes = array(
	'demo' => __( 'Demo class', 'advit-theme' ),
	'online' => __( 'Online class', 'advit-theme' ),
	'physical' => __( 'Physical class', 'advit-theme' ),
	'hybrid' => __( 'Hybrid class', 'advit-theme' ),
	'other' => __( 'Other class', 'advit-theme' ),
);
$class_mode = $class_modes[ sanitize_key( (string) ( $page_data['class_start_mode'] ?? 'demo' ) ) ] ?? $class_modes['demo'];
$countdown_color = static function ( string $key, string $default ) use ( $page_data ): string {
	return sanitize_hex_color( (string) ( $page_data[ $key ] ?? $default ) ) ?: $default;
};
$countdown_radius = max( 10, min( 32, (int) ( $page_data['class_start_card_radius'] ?? 18 ) ) );
$is_compact = ! empty( $args['compact'] );
$countdown_style  = sprintf(
	'--advit-countdown-bg:%1$s;--advit-countdown-bg-end:%2$s;--advit-countdown-accent:%3$s;--advit-countdown-text:%4$s;--advit-countdown-tile-bg:%5$s;--advit-countdown-tile-text:%6$s;--advit-countdown-tile-label:%7$s;--advit-countdown-radius:%8$dpx',
	$countdown_color( 'class_start_background_color', '#fff4bd' ),
	$countdown_color( 'class_start_background_end_color', '#f6c64e' ),
	$countdown_color( 'class_start_accent_color', '#68460a' ),
	$countdown_color( 'class_start_text_color', '#172844' ),
	$countdown_color( 'class_start_tile_background_color', '#fff0f0' ),
	$countdown_color( 'class_start_tile_text_color', '#c62828' ),
	$countdown_color( 'class_start_tile_label_color', '#8e1b1b' ),
	$countdown_radius
);
?>
<aside
	class="advit-class-start-countdown<?php echo 'ielts' === $page_key ? ' advit-class-start-countdown--banner' : ''; ?><?php echo $is_compact ? ' advit-class-start-countdown--compact' : ''; ?>"
	data-advit-countdown="<?php echo esc_attr( $start->format( DATE_ATOM ) ); ?>"
	data-advit-countdown-repeat="<?php echo esc_attr( 'weekly' === sanitize_key( (string) ( $page_data['class_start_repeat'] ?? 'none' ) ) ? '604800' : '0' ); ?>"
	aria-label="<?php echo esc_attr( sprintf( __( '%s class start countdown', 'advit-theme' ), $course_label ) ); ?>"
	style="<?php echo esc_attr( $countdown_style ); ?>"
>
	<span class="advit-class-start-countdown__eyebrow"><?php esc_html_e( 'UPCOMING CLASS', 'advit-theme' ); ?></span>
	<p class="advit-class-start-countdown__mode"><?php echo esc_html( $class_mode ); ?></p>
	<h2><?php echo esc_html( $title ); ?></h2>
	<p class="advit-class-start-countdown__date">
		<?php esc_html_e( 'Starts', 'advit-theme' ); ?>
		<?php echo esc_html( wp_date( 'l, F j', $start->getTimestamp(), $timezone ) ); ?>
		· <strong class="advit-class-start-countdown__time"><?php echo esc_html( wp_date( 'g:i A', $start->getTimestamp(), $timezone ) ); ?></strong>
		(<?php esc_html_e( 'Nepal time', 'advit-theme' ); ?>)
	</p>
	<div class="advit-campaign-countdown-units" role="timer" aria-label="<?php esc_attr_e( 'Time remaining until class starts', 'advit-theme' ); ?>">
		<strong><span data-countdown-days>0</span><small><?php esc_html_e( 'Days', 'advit-theme' ); ?></small></strong>
		<strong><span data-countdown-hours>00</span><small><?php esc_html_e( 'Hours', 'advit-theme' ); ?></small></strong>
		<strong><span data-countdown-minutes>00</span><small><?php esc_html_e( 'Minutes', 'advit-theme' ); ?></small></strong>
		<strong><span data-countdown-seconds>00</span><small><?php esc_html_e( 'Seconds', 'advit-theme' ); ?></small></strong>
	</div>
	<p class="advit-class-start-countdown__expired" data-countdown-expired hidden><?php esc_html_e( 'This class is starting now. Contact ADVIT to confirm enrollment.', 'advit-theme' ); ?></p>
</aside>
