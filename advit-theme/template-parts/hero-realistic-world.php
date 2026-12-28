<?php
/**
 * Photo-led global study hero background with animated globe overlays.
 *
 * @package Advit_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$advit_hero_photo_id = isset( $args['hero_image_id'] ) ? absint( $args['hero_image_id'] ) : 0;
$advit_hero_photo_url = $advit_hero_photo_id > 0 ? wp_get_attachment_image_url( $advit_hero_photo_id, 'full' ) : '';
$advit_hero_photo_url = $advit_hero_photo_url ?: ADVIT_THEME_URI . '/assets/images/hero-student-pexels.jpg';
$advit_hero_video_id = isset( $args['hero_video_id'] ) ? absint( $args['hero_video_id'] ) : 0;
$advit_hero_video_url = $advit_hero_video_id > 0 ? wp_get_attachment_url( $advit_hero_video_id ) : '';
$advit_globe_mobile_position = isset( $args['globe_mobile_position'] ) && in_array( $args['globe_mobile_position'], array( 'top-left', 'top-right', 'bottom-left', 'bottom-right' ), true ) ? $args['globe_mobile_position'] : 'top-right';
?>
<div class="advit-realistic-world" aria-hidden="true">
	<?php if ( '' !== $advit_hero_video_url ) : ?>
	<video
		class="advit-realistic-student-photo"
		src="<?php echo esc_url( $advit_hero_video_url ); ?>"
		poster="<?php echo esc_url( $advit_hero_photo_url ); ?>"
		autoplay
		muted
		loop
		playsinline
		preload="auto"
	></video>
	<?php else : ?>
	<img
		class="advit-realistic-student-photo"
		src="<?php echo esc_url( $advit_hero_photo_url ); ?>"
		alt=""
		fetchpriority="high"
		decoding="async"
	/>
	<?php endif; ?>
</div>
<div class="advit-realistic-earth advit-realistic-earth--mobile-<?php echo esc_attr( $advit_globe_mobile_position ); ?> advit-parallax-layer" aria-hidden="true">
	<svg viewBox="0 0 600 600" xmlns="http://www.w3.org/2000/svg">
		<defs>
			<radialGradient id="advit-earth-ocean" cx="29%" cy="23%" r="82%">
				<stop offset="0" stop-color="#57d4ff" />
				<stop offset=".38" stop-color="#1689d3" />
				<stop offset=".72" stop-color="#075198" />
				<stop offset="1" stop-color="#03152f" />
			</radialGradient>
			<linearGradient id="advit-earth-land" x1="15%" y1="8%" x2="85%" y2="100%">
				<stop offset="0" stop-color="#b5e5c4" />
				<stop offset=".48" stop-color="#559c87" />
				<stop offset="1" stop-color="#23675f" />
			</linearGradient>
			<radialGradient id="advit-earth-shade" cx="32%" cy="27%" r="78%">
				<stop offset=".48" stop-color="#00142f" stop-opacity="0" />
				<stop offset="1" stop-color="#001027" stop-opacity=".82" />
			</radialGradient>
			<linearGradient id="advit-earth-route" x1="0" y1="0" x2="1" y2="1">
				<stop offset="0" stop-color="#fff3ba" />
				<stop offset=".5" stop-color="#ffc84f" />
				<stop offset="1" stop-color="#f28a27" />
			</linearGradient>
			<filter id="advit-earth-glow" x="-60%" y="-60%" width="220%" height="220%">
				<feGaussianBlur stdDeviation="7" result="blur" />
				<feMerge><feMergeNode in="blur" /><feMergeNode in="SourceGraphic" /></feMerge>
			</filter>
			<filter id="advit-city-glow" x="-100%" y="-100%" width="300%" height="300%">
				<feGaussianBlur stdDeviation="2.3" result="blur" />
				<feMerge><feMergeNode in="blur" /><feMergeNode in="SourceGraphic" /></feMerge>
			</filter>
			<clipPath id="advit-earth-clip"><circle cx="300" cy="300" r="205" /></clipPath>
		</defs>

		<path class="advit-realistic-route" d="M300 300C350 266 410 190 468 132A238 238 0 1 1 132 468A238 238 0 0 1 468 132C450 160 350 335 280 320C288 313 294 306 300 300" />
		<path class="advit-realistic-route advit-realistic-route--inner" d="M212 279c48-55 130-63 182-12 29 28 39 73 20 111" />

		<circle cx="300" cy="300" r="218" fill="#38b9ff" opacity=".24" filter="url(#advit-earth-glow)" />
		<circle cx="300" cy="300" r="211" fill="#081e3e" stroke="#92e2ff" stroke-opacity=".72" stroke-width="2" />
		<g clip-path="url(#advit-earth-clip)">
			<circle cx="300" cy="300" r="205" fill="url(#advit-earth-ocean)" />
			<g fill="url(#advit-earth-land)" stroke="#d1f6d5" stroke-opacity=".34" stroke-width=".8" transform="scale(2)">
				<path d="m59 81 24-19 30 3 14 14-8 13-21 1-10 15-22-7-13-20Zm52 48 24 6 13 16-6 28-14 14-7 29-12-8-4-25-13-18 6-24Zm54-55 27-16 34 8 19 16-8 12-24-1-14 12-21-9-15 4-10-13Zm28 48 26-8 27 16 11 28-17 33-20 12-9-23-15-15 6-24-13-19Z" />
			</g>
			<g fill="none" stroke="#bceaff" stroke-opacity=".16">
				<ellipse cx="300" cy="300" rx="72" ry="205" />
				<ellipse cx="300" cy="300" rx="142" ry="205" />
				<ellipse cx="300" cy="300" rx="205" ry="67" />
				<ellipse cx="300" cy="300" rx="205" ry="137" />
				<path d="M95 300h410M122 228h356M122 372h356" />
			</g>
			<g class="advit-earth-cities" fill="#ffe89a" filter="url(#advit-city-glow)">
				<circle cx="190" cy="236" r="2.4" /><circle cx="211" cy="218" r="2" /><circle cx="226" cy="243" r="1.8" />
				<circle cx="268" cy="211" r="2.1" /><circle cx="280" cy="229" r="1.7" /><circle cx="295" cy="222" r="2.2" />
				<circle cx="306" cy="245" r="1.8" /><circle cx="326" cy="233" r="2.3" /><circle cx="340" cy="251" r="1.8" />
				<circle cx="359" cy="241" r="2.1" /><circle cx="374" cy="262" r="1.7" /><circle cx="392" cy="253" r="2" />
				<circle cx="284" cy="287" r="1.8" /><circle cx="306" cy="300" r="2.4" /><circle cx="320" cy="310" r="1.7" />
				<circle cx="367" cy="305" r="2" /><circle cx="386" cy="319" r="1.8" /><circle cx="249" cy="327" r="1.7" />
				<circle cx="227" cy="301" r="2" /><circle cx="342" cy="278" r="1.8" /><circle cx="412" cy="286" r="1.6" />
			</g>
			<path class="advit-realistic-route advit-realistic-route--inner" d="M132 354C202 285 274 253 347 276s104 64 136-9" />
			<circle cx="132" cy="354" r="4" fill="#fff3ba" filter="url(#advit-earth-glow)" />
			<circle cx="483" cy="267" r="4" fill="#fff3ba" filter="url(#advit-earth-glow)" />
			<path d="M118 204c48-23 83-16 121-4m-70 150c54 22 96 24 144 15m-5-188c48-13 91-6 133 18" fill="none" stroke="#e9faff" stroke-opacity=".18" stroke-width="5" stroke-linecap="round" />
			<circle cx="300" cy="300" r="205" fill="url(#advit-earth-shade)" />
		</g>
		<circle cx="300" cy="300" r="205" fill="none" stroke="#b8efff" stroke-opacity=".82" stroke-width="2" />
		<circle cx="300" cy="300" r="212" fill="none" stroke="#ffd67c" stroke-opacity=".2" stroke-width="1" />
		<g class="advit-realistic-flight">
			<animateMotion dur="24s" repeatCount="indefinite" rotate="auto" path="M300 300C350 266 410 190 468 132A238 238 0 1 1 132 468A238 238 0 0 1 468 132C450 160 350 335 280 320C288 313 294 306 300 300" />
			<g transform="scale(.62)" filter="url(#advit-earth-glow)">
				<path d="M-52-2-18-5-6-12 2-40 9-41 8-8 32-5 48-2 48 2 32 5 8 8 9 41 2 40-6 12-18 5-52 2Q-58 0-52-2Z" fill="#f8fbff" stroke="#b8e9ff" stroke-width="1.4" stroke-linejoin="round" />
				<path d="m-6-9 8-27 4-1-2 29 24 2-1 5-24 2 2 29-4-1-8-27-12 4-14 1-2-4 17-3Z" fill="#2878b8" opacity=".92" />
				<path d="M-34-2h54M-34 2h54" stroke="#e8f7ff" stroke-width="1.5" opacity=".82" />
				<g fill="#20577f">
					<circle cx="-24" cy="-1.7" r="1.1" /><circle cx="-17" cy="-1.7" r="1.1" />
					<circle cx="-10" cy="-1.7" r="1.1" /><circle cx="-3" cy="-1.7" r="1.1" />
				</g>
				<path d="M-46 0h8M-34 0h3" stroke="#ffc85b" stroke-width="2" stroke-linecap="round" />
			</g>
		</g>
	</svg>
</div>
