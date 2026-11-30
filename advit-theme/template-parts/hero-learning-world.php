<?php
/**
 * Full-width illustrated study world for the homepage hero.
 *
 * @package Advit_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="advit-world-scene" aria-hidden="true">
	<svg class="advit-world-map advit-parallax-layer" data-advit-depth="0.2" viewBox="0 0 1440 460" preserveAspectRatio="xMidYMid slice" xmlns="http://www.w3.org/2000/svg">
		<g class="advit-world-land">
			<path d="m135 118 48-38 61 6 36 23 43 2 24 31-23 24 10 30-32 19-28-9-26 26-30-10-16-31-39-5-19-26-38-6-13-24 18-12Zm92 98 22 17 10 26-15 7-20-22-9-20Zm93 38 35 6 23 29-8 42-18 29-15 47-20 33-15-17-2-37-15-29 12-36-3-31 23-36Zm18-167 29-23 37 8 19 24-19 22-38-4-27-27Zm270 76 41-26 45 4 25 21-7 22-28 9-22-13-26 15-26-10-16-22Zm38 41 40-7 34 25 16 51-19 52-32 47-20-11-7-40-18-25 12-36-13-25 7-31Zm110-73 66-36 85 10 58 34 73 9 58 30-12 25-53 11-45-13-47 21-50-10-39 10-32-26-45 3-29-25-36 4-25-19 9-28Zm124 108 31 9 19 23-9 22-31-3-20-20 10-31Zm151 94 32-15 49 8 32 28-19 25-44 7-36-18-14-35Zm-366-167 18-7 12 12-11 13-21-5 2-13Z"/>
			<path d="m781 166 12 4 8 16-6 20-11-8-7-18 4-14Zm31 13 9 7 9 18-6 13-9-11-7-15 4-12Z"/>
		</g>
		<g class="advit-world-routes" fill="none">
			<path d="M770 184C632 74 448 97 296 190" />
			<path d="M770 184C728 85 682 101 651 141" />
			<path d="M770 184C904 112 1028 146 1157 268" />
			<path d="M770 184C887 213 962 255 1046 317" />
		</g>
		<g class="advit-world-points">
			<circle cx="770" cy="184" r="9" />
			<circle cx="296" cy="190" r="6" />
			<circle cx="651" cy="141" r="6" />
			<circle cx="1157" cy="268" r="6" />
			<circle cx="1046" cy="317" r="6" />
		</g>
		<g class="advit-plane-flight">
			<animateMotion dur="15s" repeatCount="indefinite" rotate="auto" path="M770 184C904 112 1028 146 1157 268" />
			<g transform="scale(1.8)">
				<path d="m-20-2 13-2 8-12 4 1-3 11 15 5q3 1 1 4l-16-2-5 10-3-1 1-10-13-1q-3-1-2-3Z" fill="#ffc65a" stroke="#fff4d8" stroke-width="1.5" stroke-linejoin="round" />
			</g>
		</g>
		<g class="advit-plane-static" transform="translate(770 184) rotate(-35) scale(1.8)">
			<path d="m-20-2 13-2 8-12 4 1-3 11 15 5q3 1 1 4l-16-2-5 10-3-1 1-10-13-1q-3-1-2-3Z" fill="#ffc65a" stroke="#fff4d8" stroke-width="1.5" stroke-linejoin="round" />
		</g>
	</svg>

	<div class="advit-3d-globe advit-parallax-layer" data-advit-depth="0.35">
		<svg viewBox="0 0 300 300" xmlns="http://www.w3.org/2000/svg">
			<defs>
				<clipPath id="advit-globe-clip"><circle cx="150" cy="150" r="126" /></clipPath>
				<radialGradient id="advit-globe-shade" cx="32%" cy="28%" r="80%">
					<stop offset="0" stop-color="#7fe1ff" />
					<stop offset=".48" stop-color="#3088d7" />
					<stop offset="1" stop-color="#102b64" />
				</radialGradient>
			</defs>
			<circle cx="150" cy="150" r="126" fill="url(#advit-globe-shade)" />
			<g clip-path="url(#advit-globe-clip)" fill="none" stroke="#c9efff" stroke-opacity=".42">
				<ellipse cx="150" cy="150" rx="45" ry="126" />
				<ellipse cx="150" cy="150" rx="91" ry="126" />
				<ellipse cx="150" cy="150" rx="126" ry="42" />
				<ellipse cx="150" cy="150" rx="126" ry="84" />
				<path d="M15 150h270M34 88h232M34 212h232" />
			</g>
			<g clip-path="url(#advit-globe-clip)" fill="#b8eecc" opacity=".8">
				<path d="m59 81 24-19 30 3 14 14-8 13-21 1-10 15-22-7-13-20Zm52 48 24 6 13 16-6 28-14 14-7 29-12-8-4-25-13-18 6-24Zm54-55 27-16 34 8 19 16-8 12-24-1-14 12-21-9-15 4-10-13Zm28 48 26-8 27 16 11 28-17 33-20 12-9-23-15-15 6-24-13-19Z" />
			</g>
			<circle cx="150" cy="150" r="126" fill="none" stroke="#d7f4ff" stroke-opacity=".72" stroke-width="2" />
		</svg>
	</div>

	<div class="advit-student-illustration advit-parallax-layer" data-advit-depth="0.9">
		<svg viewBox="0 0 440 360" xmlns="http://www.w3.org/2000/svg">
			<ellipse cx="226" cy="328" rx="162" ry="17" fill="#0a1f44" opacity=".12" />
			<path d="M104 285h254l21 18H86z" fill="#0a1f44" />
			<path d="M123 303h218l-12 15H136z" fill="#173765" />
			<path d="M198 124h55v37h-55z" fill="#d89c72" />
			<path d="M158 164q34-30 70-22 40 7 61 40l-13 100H145l-12-79q5-25 25-39Z" fill="#153a70" />
			<path d="M173 163q-27 8-32 31l22 28 13-9-13-20 23-11Z" fill="#d89c72" />
			<path d="M260 164q28 8 33 31l-22 28-13-9 13-20-23-11Z" fill="#d89c72" />
			<path d="M177 83q1-48 45-49 47-1 48 46l-10 47q-8 27-39 30-31-4-40-30z" fill="#edbd91" />
			<path d="M176 93q-10-52 24-67 34-15 62 8 17 15 12 48l-8 11-7-29q-17 1-30-10-16 17-44 18l-3 27z" fill="#17243b" />
			<path d="M176 93V84a46 46 0 0 1 92 0v9" fill="none" stroke="#101c35" stroke-width="11" stroke-linecap="round" />
			<rect x="166" y="82" width="17" height="36" rx="8" fill="#d8ae4e" stroke="#102749" stroke-width="4" />
			<rect x="261" y="82" width="17" height="36" rx="8" fill="#d8ae4e" stroke="#102749" stroke-width="4" />
			<rect x="170" y="88" width="9" height="23" rx="4" fill="#173765" />
			<rect x="265" y="88" width="9" height="23" rx="4" fill="#173765" />
			<path d="M190 99q8-7 16 0M229 99q8-7 16 0" fill="none" stroke="#17243b" stroke-width="4" stroke-linecap="round" />
			<path d="M207 119q11 8 23 0" fill="none" stroke="#9e4e41" stroke-width="3" stroke-linecap="round" />
			<path d="M179 155q24 25 46 0" fill="#f3f5f8" />
			<g class="advit-student-computer">
				<path d="M162 198h116l-8 72h-99z" fill="#102749" stroke="#9ddcf3" stroke-width="3" />
				<path d="M172 208h96v48h-96z" fill="#e1f3fc" />
				<circle cx="220" cy="232" r="17" fill="#4a8dc2" />
				<path d="M205 231q15-24 30 0-15 24-30 0ZM220 215v34M204 232h32" fill="none" stroke="#b8eecc" stroke-width="2" />
				<path d="M153 270h136l20 14H135z" fill="#c99932" stroke="#f1d17b" stroke-width="2" />
				<path d="M172 274h99M179 279h84" stroke="#fff2c4" stroke-width="1.5" opacity=".8" />
				<path d="M167 255q7-8 15-2l8 10-9 7q-10-3-14-15Zm105 0q-7-8-15-2l-8 10 9 7q10-3 14-15Z" fill="#edbd91" />
			</g>
		</svg>
	</div>
</div>
