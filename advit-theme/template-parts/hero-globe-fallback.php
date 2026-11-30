<?php
/**
 * Lightweight static SVG/CSS Globe Fallback with arcs & destination pins.
 *
 * Displayed immediately before WebGL hydrates and permanently when 3D is off,
 * WebGL is unavailable, device is low-power, or prefers-reduced-motion is enabled.
 *
 * @package Advit_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$advit_hero         = advit_theme_get_hero_data();
$advit_origin_city  = (string) ( $advit_hero['origin_city'] ?? 'Kathmandu' );
$advit_destinations = array();
if ( ! empty( $advit_hero['destinations'] ) && is_array( $advit_hero['destinations'] ) ) {
	foreach ( $advit_hero['destinations'] as $advit_d ) {
		if ( ! empty( $advit_d['enabled'] ) && ! empty( $advit_d['country'] ) ) {
			$advit_destinations[] = $advit_d;
		}
	}
}
$advit_pin_coords = array(
	array( 378, 250 ),
	array( 116, 114 ),
	array( 208, 102 ),
	array( 132, 152 ),
	array( 410, 294 ),
	array( 190, 116 ),
	array( 242, 118 ),
	array( 366, 148 ),
);
?>
<div id="advit-globe-fallback" class="advit-globe-fallback" aria-hidden="true">
	<svg class="advit-globe-svg" viewBox="0 0 480 360" fill="none" xmlns="http://www.w3.org/2000/svg">
		<defs>
			<radialGradient id="advitGlobeGrad" cx="50%" cy="45%" r="55%">
				<stop offset="0%" stop-color="#193d7c" />
				<stop offset="70%" stop-color="#0a1f44" />
				<stop offset="100%" stop-color="#06142e" />
			</radialGradient>
		</defs>

		<!-- Atmosphere Halo -->
		<circle cx="240" cy="180" r="142" fill="none" stroke="var(--advit-accent, #956b00)" stroke-opacity="0.26" stroke-width="10" />
		<circle cx="240" cy="180" r="134" fill="url(#advitGlobeGrad)" stroke="rgba(255,255,255,0.18)" stroke-width="1.5" />

		<!-- Latitude / Longitude Grid -->
		<ellipse cx="240" cy="180" rx="134" ry="48" stroke="rgba(255,255,255,0.1)" stroke-width="1" />
		<ellipse cx="240" cy="180" rx="134" ry="96" stroke="rgba(255,255,255,0.08)" stroke-width="1" />
		<ellipse cx="240" cy="180" rx="68" ry="134" stroke="rgba(255,255,255,0.08)" stroke-width="1" />

		<!-- Stylised Continent Dots -->
		<g fill="#dbe6fa" fill-opacity="0.28">
			<circle cx="135" cy="135" r="2.4" /><circle cx="148" cy="128" r="2.4" /><circle cx="126" cy="148" r="2.4" />
			<circle cx="152" cy="215" r="2.4" /><circle cx="164" cy="230" r="2.4" /><circle cx="158" cy="246" r="2.4" />
			<circle cx="220" cy="118" r="2.4" /><circle cx="234" cy="122" r="2.4" /><circle cx="248" cy="132" r="2.4" />
			<circle cx="240" cy="175" r="2.4" /><circle cx="252" cy="192" r="2.4" /><circle cx="244" cy="212" r="2.4" />
			<circle cx="294" cy="142" r="2.6" /><circle cx="310" cy="148" r="2.6" /><circle cx="326" cy="156" r="2.6" />
			<circle cx="352" cy="242" r="2.4" /><circle cx="366" cy="252" r="2.4" />
		</g>

		<!-- Curved Flight Arcs from Origin (Kathmandu: 304,162) -->
		<?php foreach ( array_slice( $advit_destinations, 0, count( $advit_pin_coords ) ) as $advit_i => $advit_dest ) : ?>
			<?php
			$advit_pt  = $advit_pin_coords[ $advit_i ];
			$advit_cx  = (int) round( ( 304 + $advit_pt[0] ) / 2 );
			$advit_cy  = (int) round( min( 162, $advit_pt[1] ) - 36 );
			?>
			<path
				d="M 304 162 Q <?php echo esc_attr( (string) $advit_cx ); ?> <?php echo esc_attr( (string) $advit_cy ); ?> <?php echo esc_attr( (string) $advit_pt[0] ); ?> <?php echo esc_attr( (string) $advit_pt[1] ); ?>"
				stroke="var(--advit-accent, #956b00)"
				stroke-width="1.8"
				stroke-dasharray="5 4"
				stroke-opacity="0.85"
			/>
			<circle class="advit-svg-pulse" cx="<?php echo esc_attr( (string) $advit_pt[0] ); ?>" cy="<?php echo esc_attr( (string) $advit_pt[1] ); ?>" r="8" fill="var(--advit-accent, #956b00)" fill-opacity="0.3" />
			<circle cx="<?php echo esc_attr( (string) $advit_pt[0] ); ?>" cy="<?php echo esc_attr( (string) $advit_pt[1] ); ?>" r="4" fill="var(--advit-accent, #956b00)" />
			<text x="<?php echo esc_attr( (string) ( $advit_pt[0] + 7 ) ); ?>" y="<?php echo esc_attr( (string) ( $advit_pt[1] + 4 ) ); ?>" fill="#ffffff" font-size="10.5" font-weight="700">
				<?php echo esc_html( (string) $advit_dest['country'] ); ?>
			</text>
		<?php endforeach; ?>

		<!-- Origin Pin -->
		<circle cx="304" cy="162" r="6" fill="#ffffff" />
		<circle cx="304" cy="162" r="10" stroke="#ffffff" stroke-opacity="0.45" stroke-width="1.5" />
		<text x="313" y="166" fill="#ffd5a8" font-size="11" font-weight="700"><?php echo esc_html( $advit_origin_city ); ?></text>
	</svg>
</div>
