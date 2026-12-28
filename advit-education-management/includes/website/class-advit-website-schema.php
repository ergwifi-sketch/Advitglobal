<?php
/**
 * Versioned Website Content Manager Schema, Defaults, and Typed Sanitisers.
 *
 * @package Advit_EMS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Defines all Website Content Manager tabs, fields, presets, and sanitisers.
 */
class Advit_Website_Schema {

	/**
	 * Current schema version for safe future migrations.
	 */
	public const SCHEMA_VERSION = 37;

	/**
	 * Allowed rich-text HTML tags for wp_kses.
	 *
	 * @return array<string, array<string, bool>>
	 */
	public static function get_allowed_html(): array {
		return array(
			'p'      => array(),
			'br'     => array(),
			'strong' => array(),
			'b'      => array(),
			'em'     => array(),
			'i'      => array(),
			'ul'     => array(),
			'ol'     => array(),
			'li'     => array(),
			'h3'     => array(),
			'h4'     => array(),
			'a'      => array(
				'href'   => true,
				'title'  => true,
				'target' => true,
				'rel'    => true,
			),
		);
	}

	/**
	 * Ready-made country and territory reference coordinates for the destination selector.
	 *
	 * @return array<string, array{country:string,caption:string,lat:float,lng:float}>
	 */
	public static function get_destination_presets(): array {
		static $presets = null;
		if ( null !== $presets ) {
			return $presets;
		}

		$country_coordinates = require __DIR__ . '/country-presets.php';
		$legacy_keys         = array(
			'AUS' => 'australia',
			'CAN' => 'canada',
			'GBR' => 'united_kingdom',
			'USA' => 'united_states',
			'NZL' => 'new_zealand',
			'IRL' => 'ireland',
			'DEU' => 'germany',
			'JPN' => 'japan',
			'KOR' => 'south_korea',
		);
		$captions            = array(
			'AUS' => 'IELTS & PTE accepted nationwide',
			'CAN' => 'University & SDS pathways',
			'GBR' => 'Russell Group & UKVI prep',
			'USA' => 'Undergraduate & graduate admissions',
			'NZL' => 'Level 7–9 study pathways',
			'IRL' => 'Tech & business degree hubs',
			'DEU' => 'English-taught degree programs',
			'JPN' => 'International university tracks',
			'KOR' => 'Global scholarship & university track',
		);
		$presets             = array();

		foreach ( $country_coordinates as $code => $country ) {
			$key = $legacy_keys[ $code ] ?? strtolower( $code );
			$presets[ $key ] = array(
				'country' => $country['country'],
				'caption' => $captions[ $code ] ?? 'Study destination',
				'lat'     => (float) $country['lat'],
				'lng'     => (float) $country['lng'],
			);
		}

		return $presets;
	}

	/**
	 * Origin city presets.
	 *
	 * @return array<string, array{name:string,lat:float,lng:float}>
	 */
	public static function get_origin_presets(): array {
		return array(
			'Kathmandu' => array(
				'name' => 'Kathmandu',
				'lat'  => 27.7172,
				'lng'  => 85.3240,
			),
			'Pokhara'   => array(
				'name' => 'Pokhara',
				'lat'  => 28.2096,
				'lng'  => 83.9856,
			),
			'Chitwan'   => array(
				'name' => 'Chitwan',
				'lat'  => 27.5291,
				'lng'  => 84.3542,
			),
			'Butwal'    => array(
				'name' => 'Butwal',
				'lat'  => 27.7006,
				'lng'  => 83.4484,
			),
			'Biratnagar' => array(
				'name' => 'Biratnagar',
				'lat'  => 26.4525,
				'lng'  => 87.2718,
			),
		);
	}

	/**
	 * Public pages editable in Tab 4.
	 *
	 * @return array<string, array{label:string,slug:string,template:string,default_title:string,default_intro:string}>
	 */
	public static function get_page_definitions(): array {
		return array(
			'about'             => array(
				'label'         => 'About Us',
				'slug'          => 'about-us',
				'template'      => 'templates/template-about.php',
				'default_title' => 'About ADVIT Global Education',
				'default_intro' => 'Dedicated IELTS, PTE, and English communication coaching in Nepal focused on clarity, structured feedback, and measurable progress.',
			),
			'ielts'             => array(
				'label'         => 'IELTS Preparation',
				'slug'          => 'ielts-preparation',
				'template'      => 'templates/template-course-ielts.php',
				'default_title' => 'IELTS Preparation (Academic & General)',
				'default_intro' => 'Small-batch training across Listening, Reading, Writing Tasks 1 & 2, and Speaking with weekly full-length mock evaluations.',
			),
			'pte'               => array(
				'label'         => 'PTE Preparation',
				'slug'          => 'pte-preparation',
				'template'      => 'templates/template-course-pte.php',
				'default_title' => 'PTE Academic Preparation',
				'default_intro' => 'ADVIT specializes in focused PTE Academic coaching with strategies and practice across Speaking, Writing, Reading, and Listening.',
			),
			'duolingo'          => array(
				'label'         => 'Duolingo English Test',
				'slug'          => 'duolingo-preparation',
				'template'      => 'templates/template-course-duolingo.php',
				'default_title' => 'Duolingo English Test Preparation',
				'default_intro' => 'Build familiarity with the Duolingo English Test format through guided practice, feedback, and study planning. Confirm current test requirements with your institution.',
			),
			'education_consulting' => array(
				'label'         => 'Education Consulting',
				'slug'          => 'education-consulting',
				'template'      => 'templates/template-education-consulting.php',
				'default_title' => 'Education Consulting & Study-Abroad Guidance',
				'default_intro' => 'Explore study options in Australia, the United Kingdom, and Canada, and get practical support planning your next steps.',
			),
			'other_courses'     => array(
				'label'         => 'Other Courses',
				'slug'          => 'other-courses',
				'template'      => 'templates/template-course-other.php',
				'default_title' => 'Other & Online Coaching Programs',
				'default_intro' => 'Flexible online coaching and specialized preparation, including Loksewa and other programs added by ADVIT.',
			),
			'australia_pr'      => array(
				'label'         => 'Australia Permanent Residency Guidance',
				'slug'          => 'australia-pr-guidance',
				'template'      => 'templates/template-australia-pr.php',
				'default_title' => 'Australia PR Skills Assessment Guidance',
				'default_intro' => 'Guidance on skills assessment pathways, including VETASSESS and Engineers Australia (EA), plus application preparation support.',
			),
			'canada_pr'         => array(
				'label'         => 'Canada Permanent Residency Guidance',
				'slug'          => 'canada-pr-guidance',
				'template'      => 'templates/template-canada-pr.php',
				'default_title' => 'Canada Permanent Residency Guidance',
				'default_intro' => 'Explore Canada permanent-residency pathways and understand document and application preparation steps with our team.',
			),
			'courses'           => array(
				'label'         => 'Courses & Packages',
				'slug'          => 'courses',
				'template'      => 'templates/template-course-packages.php',
				'default_title' => 'Courses & Coaching Packages',
				'default_intro' => 'Compare current course packages, durations, focus areas, fees, and upcoming sessions. All package details are managed by ADVIT staff.',
			),
			'teachers'          => array(
				'label'         => 'Our Teachers',
				'slug'          => 'our-teachers',
				'template'      => 'templates/template-teachers.php',
				'default_title' => 'Meet Our Trainers & Mentors',
				'default_intro' => 'Experienced instructors committed to individual score diagnostics and practical exam strategies.',
			),
			'success_stories'   => array(
				'label'         => 'Success Stories',
				'slug'          => 'success-stories',
				'template'      => 'templates/template-success-stories.php',
				'default_title' => 'Student Success Stories',
				'default_intro' => 'Verified journeys of learners preparing from Nepal for universities and institutions worldwide.',
			),
			'testimonials'      => array(
				'label'         => 'Testimonials',
				'slug'          => 'testimonials',
				'template'      => 'templates/template-testimonials.php',
				'default_title' => 'Student Testimonials',
				'default_intro' => 'Illustrative feedback samples for IELTS, PTE, and other online coaching programs.',
			),
			'mock_tests'        => array(
				'label'         => 'PTE, IELTS & Duolingo Mock Tests',
				'slug'          => 'free-mock-tests',
				'template'      => 'templates/template-mock-tests.php',
				'default_title' => 'PTE, IELTS & Duolingo Mock Tests',
				'default_intro' => 'Browse published mock-test dates and submit a request. Staff confirms your seat and provides payment instructions.',
			),
			'ielts_band_estimator' => array(
				'label'         => 'IELTS Band Estimator',
				'slug'          => 'ielts-band-estimator',
				'template'      => 'templates/template-ielts-band-estimator.php',
				'default_title' => 'IELTS Band Score Estimator',
				'default_intro' => 'Estimate a practice overall IELTS band from your four module scores. This is not an official exam result.',
			),
			'ielts_pte_calculator' => array(
				'label'         => 'IELTS to PTE Calculator',
				'slug'          => 'ielts-to-pte-calculator',
				'template'      => 'templates/template-ielts-pte-calculator.php',
				'default_title' => 'IELTS to PTE Score Calculator',
				'default_intro' => 'View an indicative IELTS-to-PTE Academic score range and confirm requirements with the receiving institution.',
			),
			'blog'              => array(
				'label'         => 'Blog & News',
				'slug'          => 'blog-news',
				'template'      => 'home.php',
				'default_title' => 'Study Guides, Exam Updates & News',
				'default_intro' => 'Tips, exam format guidance, and announcements from our academic team.',
			),
			'contact'           => array(
				'label'         => 'Contact Us',
				'slug'          => 'contact-us',
				'template'      => 'templates/template-contact.php',
				'default_title' => 'Contact ADVIT Global Education',
				'default_intro' => 'Visit our Kathmandu center, message us on WhatsApp, or book an academic counseling session.',
			),
			'online_admission'  => array(
				'label'         => 'Online Admission',
				'slug'          => 'online-admission',
				'template'      => 'templates/template-online-admission.php',
				'default_title' => 'Online Admission Application',
				'default_intro' => 'Reserve your seat in our upcoming morning, day, evening, or online IELTS/PTE batch.',
			),
			'booking'           => array(
				'label'         => 'Book a Consultation',
				'slug'          => 'book-consultation',
				'template'      => 'templates/template-booking.php',
				'default_title' => 'Book a Consultation or Exam Slot',
				'default_intro' => 'Send a booking request for an education consultation or exam support. Staff will confirm availability before it is final.',
			),
			'student_login'     => array(
				'label'         => 'Student Login',
				'slug'          => 'student-login',
				'template'      => 'templates/template-student-login.php',
				'default_title' => 'Student & Staff Portal Login',
				'default_intro' => 'Sign in to view your attendance, study materials, mock test feedback, and payment receipts.',
			),
			'portal_access'     => array(
				'label'         => 'Portal Access Request',
				'slug'          => 'portal-access-request',
				'template'      => 'templates/template-portal-access.php',
				'default_title' => 'Request Student Portal Access',
				'default_intro' => 'Already enrolled at ADVIT? Request portal credentials linked to your Student ID.',
			),
			'portals'           => array(
				'label'         => 'ADVIT Portals',
				'slug'          => 'portals',
				'template'      => 'templates/template-portals.php',
				'default_title' => 'Choose Your ADVIT Portal',
				'default_intro' => 'Open the secure workspace for students, staff, reception, accounts, or administrators.',
			),
			'admin_login'       => array(
				'label'         => 'Admin Login',
				'slug'          => 'admin-login',
				'template'      => '',
				'default_title' => 'Admin Dashboard Login',
				'default_intro' => 'Secure sign in for ADVIT administrators and finance managers.',
			),
			'staff_login'       => array(
				'label'         => 'Staff Login',
				'slug'          => 'staff-login',
				'template'      => '',
				'default_title' => 'Staff Dashboard Login',
				'default_intro' => 'Sign in for ADVIT staff and teaching team members.',
			),
			'privacy_policy'    => array(
				'label'         => 'Privacy Policy',
				'slug'          => 'privacy-policy',
				'template'      => 'templates/template-legal.php',
				'default_title' => 'Privacy Policy',
				'default_intro' => 'How ADVIT Global Education collects, protects, and uses student and inquiry information.',
			),
			'terms_conditions'  => array(
				'label'         => 'Terms & Conditions',
				'slug'          => 'terms-and-conditions',
				'template'      => 'templates/template-legal.php',
				'default_title' => 'Terms & Conditions',
				'default_intro' => 'Enrollment guidelines, batch policies, and platform terms of use.',
			),
		);
	}
	/**
	 * Complete default website settings structure across all tabs.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_defaults(): array {
		$destinations = array();
		$order        = 1;
		foreach ( array( 'australia', 'canada', 'united_kingdom', 'united_states', 'new_zealand', 'ireland' ) as $key ) {
			$preset         = self::get_destination_presets()[ $key ];
			$destinations[] = array(
				'country' => $preset['country'],
				'caption' => $preset['caption'],
				'lat'     => $preset['lat'],
				'lng'     => $preset['lng'],
				'order'   => $order++,
				'enabled' => true,
			);
		}

		$homepage_programs = array( 'pte', 'ielts', 'duolingo', 'education_consulting', 'other_courses', 'australia_pr', 'canada_pr' );
		$program_icons     = array(
			'pte'                  => 'book',
			'ielts'                => 'language',
			'duolingo'             => 'language',
			'education_consulting' => 'compass',
			'other_courses'        => 'lightbulb',
			'australia_pr'         => 'plane',
			'canada_pr'            => 'compass',
		);
		$pages = array();
		foreach ( self::get_page_definitions() as $key => $def ) {
			$pages[ $key ] = array(
				'title'           => $def['default_title'],
				'intro'           => $def['default_intro'],
				'banner_id'       => 0,
				'banner_video_id' => 0,
				'banner_background_color' => '#38251c',
				'banner_background_end_color' => '#573c2b',
				'banner_text_color' => '#ffffff',
				'banner_font_family' => 'geometric-sans',
				'banner_title_size' => 52,
				'banner_intro_enabled' => true,
				'banner_intro_size' => 17,
				'banner_intro_text_color' => '#eef4ff',
				'banner_intro_font_family' => 'geometric-sans',
				'banner_effect' => 'glow',
				'show_on_home'    => in_array( $key, $homepage_programs, true ),
				'home_card_icon'  => $program_icons[ $key ] ?? 'book',
				'blocks'          => array(),
				'seo_title'       => $def['default_title'] . ' | ADVIT Global Education',
				'seo_description' => $def['default_intro'],
			);
			if ( in_array( $key, array( 'pte', 'ielts' ), true ) ) {
				$course_label = 'pte' === $key ? 'PTE' : 'IELTS';
				$pages[ $key ]['class_start_enabled'] = false;
				$pages[ $key ]['class_start_title']   = sprintf( 'New %s class starts', $course_label );
				$pages[ $key ]['class_start_mode']    = 'demo';
				$pages[ $key ]['class_start_at']      = '';
				$pages[ $key ]['class_start_repeat'] = 'none';
				$pages[ $key ]['class_start_background_color'] = '#fff4bd';
				$pages[ $key ]['class_start_background_end_color'] = '#f6c64e';
				$pages[ $key ]['class_start_accent_color'] = '#68460a';
				$pages[ $key ]['class_start_text_color'] = '#172844';
				$pages[ $key ]['class_start_tile_background_color'] = '#fff0f0';
				$pages[ $key ]['class_start_tile_text_color'] = '#c62828';
				$pages[ $key ]['class_start_tile_label_color'] = '#8e1b1b';
				$pages[ $key ]['class_start_card_radius'] = 18;
			}
		}

		$pages['about']['blocks'] = array(
			array(
				'heading'      => 'Aarav Sharma',
				'content'      => '<p class="advit-team-role">Chief Executive Officer</p><p>Leads ADVIT Global Education with a focus on transparent learning systems, learner outcomes, and long-term growth.</p>',
				'image_id'     => 0,
				'button_label' => '',
				'button_url'   => '',
			),
			array(
				'heading'      => 'Srijana Karki',
				'content'      => '<p class="advit-team-role">Managing Director</p><p>Oversees academic quality, institute operations, and the consistent delivery of ADVIT coaching programs.</p>',
				'image_id'     => 0,
				'button_label' => '',
				'button_url'   => '',
			),
			array(
				'heading'      => 'Rohan Thapa',
				'content'      => '<p class="advit-team-role">Academic & Student Support Lead</p><p>Coordinates student support, class planning, progress reviews, and communication across learning teams.</p>',
				'image_id'     => 0,
				'button_label' => '',
				'button_url'   => '',
			),
			array(
				'heading'      => 'Pragya Shrestha',
				'content'      => '<p class="advit-team-role">Human Resources & Administration</p><p>Supports staff wellbeing, recruitment, administration, and a positive learning environment for every learner.</p>',
				'image_id'     => 0,
				'button_label' => '',
				'button_url'   => '',
			),
		);
		$pages['about']['achievement_gallery'] = array(
			'enabled' => true,
			'title' => 'Our Achievements & Moments',
			'intro' => 'A look at learning, progress, and community at ADVIT. These sample photos are demos—replace them with verified company moments.',
			'layout' => 'grid',
			'columns' => 3,
			'card_style' => 'elevated',
			'background_color' => '#f6f8fc',
			'card_background_color' => '#ffffff',
			'accent_color' => '#956b00',
			'text_color' => '#0a1f44',
			'border_radius' => 20,
			'image_height' => 240,
			'autoplay_enabled' => false,
			'autoplay_seconds' => 5,
			'items' => array(
				array(
					'enabled' => true,
					'title' => 'IELTS Learning Workshop',
					'description' => 'Demo photo for a learning-workshop highlight. Replace this sample with an approved ADVIT event photo and verified details.',
					'media_type' => 'image',
					'image_id' => 0,
					'video_id' => 0,
					'demo_image' => 'demo-ielts.jpg',
					'is_demo' => true,
				),
				array(
					'enabled' => true,
					'title' => 'PTE Preparation Class',
					'description' => 'Demo photo for a classroom highlight. Add a real photo or video and update the description before presenting it as an achievement.',
					'media_type' => 'image',
					'image_id' => 0,
					'video_id' => 0,
					'demo_image' => 'demo-pte.jpg',
					'is_demo' => true,
				),
				array(
					'enabled' => true,
					'title' => 'Learning Together at ADVIT',
					'description' => 'Demo photo for a community highlight. Replace it with a verified ADVIT photo, video, title, and description.',
					'media_type' => 'image',
					'image_id' => 0,
					'video_id' => 0,
					'demo_image' => 'demo-classroom.jpg',
					'is_demo' => true,
				),
			),
		);
		$pages['education_consulting']['blocks'] = array(
			array(
				'heading'      => 'Australia Study Advisor (Demo)',
				'content'      => '<p><strong>DEMO PROFILE — Replace this sample with approved staff details before publishing.</strong></p><ul><li>Study destination and course planning</li><li>Institution shortlisting and application checklist support</li><li>IELTS/PTE study planning and pre-departure guidance</li></ul><p>Admissions and visa decisions are made by the relevant institutions and authorities.</p>',
				'image_id'     => 0,
				'button_label' => 'Contact about Australia',
				'button_url'   => '/contact-us/',
			),
			array(
				'heading'      => 'United Kingdom Study Advisor (Demo)',
				'content'      => '<p><strong>DEMO PROFILE — Replace this sample with approved staff details before publishing.</strong></p><ul><li>Study destination and course planning</li><li>University shortlisting and application document checklist support</li><li>IELTS/PTE study planning and pre-departure guidance</li></ul><p>Admission and visa decisions are made by the relevant institutions and authorities.</p>',
				'image_id'     => 0,
				'button_label' => 'Contact about the UK',
				'button_url'   => '/contact-us/',
			),
			array(
				'heading'      => 'Canada Study Advisor (Demo)',
				'content'      => '<p><strong>DEMO PROFILE — Replace this sample with approved staff details before publishing.</strong></p><ul><li>Study destination and course planning</li><li>College/university shortlisting and application checklist support</li><li>IELTS/PTE study planning and pre-departure guidance</li></ul><p>Admission and visa decisions are made by the relevant institutions and authorities.</p>',
				'image_id'     => 0,
				'button_label' => 'Contact about Canada',
				'button_url'   => '/contact-us/',
			),
		);

		$defaults = array(
			'schema_version' => self::SCHEMA_VERSION,
			'announcements'  => array(
				array(
					'id'         => 'ann-default-1',
					'message'    => 'PTE-focused classes, IELTS & Duolingo test preparation, and education consulting in Kathmandu.',
					'link_label' => 'Explore Programs',
					'link_url'   => '/pte-preparation/',
					'icon'       => 'megaphone',
					'color'      => 'orange',
					'background_color' => '#765200',
					'text_color' => '#ffffff',
					'font_size'  => 14,
					'scrolling'  => true,
					'show_desktop' => true,
					'show_tablet'  => true,
					'show_mobile'  => true,
					'start_at'   => '',
					'end_at'     => '',
					'order'      => 1,
					'enabled'    => true,
				),
			),
			'hero'           => array(
				'badge'           => 'PTE PREPARATION · IELTS & DUOLINGO TEST PREP',
				'headline'        => 'Your Global Journey Starts Here.',
				'paragraph'       => 'ADVIT is a PTE-focused education consultancy in Sahkhamul, Kathmandu. Get expert PTE Academic preparation, IELTS Academic and General coaching, Duolingo English Test practice, and personal guidance for your study-abroad plans.',
				'primary_label'   => 'Explore PTE Packages',
				'primary_url'     => '/#pte-packages',
				'secondary_label' => 'Talk to an Education Consultant',
				'secondary_url'   => '/contact-us/',
				'origin_city'     => 'Kathmandu',
				'origin_lat'      => 27.7172,
				'origin_lng'      => 85.3240,
				'enable_3d'       => true,
				'animation_speed' => 'normal',
				'show_trail'      => true,
				'show_destination_chips' => false,
				'skill_card_desktop_enabled'  => true,
				'skill_card_mobile_enabled'   => true,
				'skill_card_desktop_position' => 'top-left',
				'skill_card_mobile_position'  => 'top-left',
				'globe_mobile_position' => 'top-right',
				'ad_enabled'      => false,
				'ad_image_id'     => 0,
				'ad_label'        => '',
				'ad_url'          => '',
				'hero_image_id'   => 0,
				'hero_video_id'   => 0,
				'campaign_enabled' => true,
				'campaign_ticker' => 'PTE preparation • Class requests • Exam-date assistance by request',
				'campaign_ticker_enabled' => true,
				'campaign_ticker_scrolling' => true,
				'campaign_ticker_show_desktop' => true,
				'campaign_ticker_show_tablet' => true,
				'campaign_ticker_show_mobile' => true,
				'campaign_ticker_background_color' => '#071a37',
				'campaign_ticker_text_color' => '#e7c56e',
				'campaign_ticker_font_size' => 13,
				'campaign_eyebrow' => 'PLAN YOUR NEXT STEP',
				'campaign_title'  => 'PTE preparation that fits your goals',
				'campaign_body'   => 'Request a class or ask our team for help planning your PTE exam date. Every request is reviewed and confirmed by ADVIT staff.',
				'campaign_button_label' => 'Explore PTE Programs',
				'campaign_button_url' => '/pte-preparation/',
				'campaign_discount_label' => '',
				'campaign_coupon_code' => '',
				'campaign_ends_at' => '',
				'campaign_background_color' => '#0a1f44',
				'campaign_accent_color' => '#e7c56e',
				'destinations'    => $destinations,
			),
			'home_sections'  => array(
				'statistics'       => array(
					'enabled'                 => true,
					'order'                   => 1,
					'title'                   => '',
					'body'                    => '',
					'button_label'            => '',
					'button_url'              => '',
					'google_rating_enabled'   => true,
					'google_rating'           => '99%',
					'google_rating_label'     => '5★ GOOGLE RATINGS',
					'instructors_enabled'     => true,
					'instructors_value'       => '90/90',
					'instructors_label'       => 'INSTRUCTORS',
					'students_enabled'        => true,
					'students_source'         => 'automatic',
					'students_manual_value'   => 5000,
					'students_label'          => 'STUDENTS',
				),
				'pte_packages'     => array(
					'enabled'      => true,
					'order'        => 2,
					'title'        => 'PTE Preparation Packages',
					'body'         => '',
					'button_label' => '',
					'button_url'   => '',
				),
				'course_cards'     => array(
					'enabled'      => true,
					'order'        => 2,
					'title'        => 'PTE, IELTS & Duolingo Test Preparation',
					'body'         => 'PTE-focused coaching, IELTS Academic/General preparation, and Duolingo English Test practice—all tailored to your study goals.',
					'button_label' => 'Explore All Courses',
					'button_url'   => '/ielts-preparation/',
					'card_count'   => 8,
					'columns'      => 3,
					'pte_package_count' => 4,
					'pte_package_columns' => 2,
					'pte_package_kicker' => '',
					'pte_package_title' => 'PTE Preparation Packages',
					'pte_package_body' => 'Compare sample coaching plans. Ask us for the current schedule and fee; every package detail is editable in WordPress.',
					'pte_package_card_style' => 'compact',
					'pte_package_show_image' => true,
					'pte_package_show_title' => true,
					'pte_package_show_meta' => true,
					'pte_package_show_description' => true,
					'pte_package_show_details' => true,
					'pte_package_show_price' => true,
					'pte_package_show_button' => true,
					'pte_promo_enabled' => false,
					'pte_promo_slides' => array(),
					'pte_promo_width' => 100,
					'pte_promo_height' => 320,
					'pte_promo_show_desktop' => true,
					'pte_promo_show_tablet' => true,
					'pte_promo_show_mobile' => true,
					'card_style'   => 'compact',
				),
				'pte_resources'  => array(
					'enabled'    => true,
					'order'      => 3,
					'title'      => 'PTE practice materials',
					'body'       => 'Explore practical tips and study resources to help you prepare for PTE Academic.',
					'button_label' => '',
					'button_url' => '',
					'card_count' => 4,
					'columns'    => 3,
					'card_style' => 'standard',
					'show_image' => true,
					'show_category' => true,
					'show_title' => true,
					'show_description' => true,
					'show_button' => true,
				),
				'booking_requests' => array(
					'enabled'      => true,
					'order'        => 4,
					'title'        => 'English Test Dates & Class Requests',
					'body'         => 'Request help with PTE, IELTS, or Duolingo test dates, or ask about joining a class. Official test dates require provider confirmation.',
					'button_label' => '',
					'button_url'   => '',
					'exam_title'   => 'PTE Exam-Date Assistance',
					'exam_body'    => 'Tell us when you are hoping to take PTE Academic. Our team will help you review the next steps; official exam dates are subject to provider availability.',
					'exam_button_label' => 'Request Exam-Date Help',
					'exam_date_label' => 'Preferred date to discuss exam booking',
					'ielts_exam_title' => 'IELTS Exam-Date Assistance',
					'ielts_exam_body' => 'Request help checking IELTS official test dates. Our team will follow up; submitting this request does not reserve or confirm a provider test slot.',
					'ielts_exam_button_label' => 'Request IELTS Date Help',
					'ielts_exam_date_label' => 'Preferred date to discuss IELTS booking',
					'duolingo_exam_title' => 'Duolingo English Test Date Assistance',
					'duolingo_exam_body' => 'Request help preparing for a Duolingo English Test date. Our team will follow up; this request does not reserve or confirm an official test slot.',
					'duolingo_exam_button_label' => 'Request Duolingo Date Help',
					'duolingo_exam_date_label' => 'Preferred date to discuss Duolingo booking',
					'class_title'  => 'Request a PTE Class',
					'class_body'   => 'Ask about available PTE class options and share a suitable time for our team to contact you.',
					'class_button_label' => 'Request Class Information',
					'class_date_label' => 'Preferred date to discuss class options',
					'demo_title'   => 'Book Your Free PTE Demo Session',
					'demo_body'    => 'Choose an available day and time to request a trial session. ADVIT staff will contact you to confirm the final schedule.',
					'demo_button_label' => 'Request Demo Session',
					'demo_date_label' => 'Preferred demo session date',
					'mock_test_title' => 'Book a PTE, IELTS or Duolingo Practice Test',
					'mock_test_body' => 'Choose an available published date to see its test type, fee and remaining seats. Requests remain pending until ADVIT confirms availability.',
					'course'       => 'PTE Academic',
				),
				'teachers'         => array(
					'enabled'      => true,
					'order'        => 5,
					'title'        => 'Meet Your PTE Teachers',
					'body'         => 'Learn about the instructors supporting your preparation. Demo profiles are clearly marked until verified staff profiles are added.',
					'button_label' => 'View All Teachers',
					'button_url'   => '/our-teachers/',
					'card_count'   => 4,
					'columns'      => 3,
					'card_style'   => 'compact',
				),
				'wall_of_fame'     => array(
					'enabled'      => true,
					'order'        => 6,
					'title'        => 'ADVIT Wall of Fame',
					'body'         => 'Only verified student results approved by ADVIT staff are shown here. Demo cards are samples, not real results.',
					'button_label' => 'Show all',
					'button_url'   => '/testimonials/',
					'card_count'   => 4,
					'columns'      => 3,
					'card_style'   => 'compact',
					'page_count'   => 12,
					'autoplay_enabled' => true,
					'autoplay_seconds' => 5,
				),
				'why_advit'        => array(
					'enabled'      => true,
					'order'        => 7,
					'title'        => 'A clearer path to your next step',
					'body'         => 'Explore practical support options available through ADVIT.',
					'button_label' => 'Talk to our team',
					'button_url'   => '/contact-us/',
					'card_style'   => 'standard',
					'items'        => array(
						array( 'icon' => 'book', 'title' => 'PTE-focused preparation', 'body' => 'Practice across all four PTE skills with structured guidance.' ),
						array( 'icon' => 'laptop', 'title' => 'Flexible class options', 'body' => 'Ask about classroom and live online learning modes.' ),
						array( 'icon' => 'clipboard', 'title' => 'Practice resources', 'body' => 'Use guided exercises and mock-test feedback to plan your study.' ),
						array( 'icon' => 'calendar', 'title' => 'Staff-reviewed requests', 'body' => 'Our team follows up to confirm class and exam-date requests.' ),
					),
				),
				'classroom_online' => array(
					'enabled'      => true,
					'order'        => 1,
					'title'        => 'Classroom & Live Online Flexibility',
					'body'         => 'Choose in-person or online preparation. Confirm the current schedule and learning resources with ADVIT before enrolling.',
					'button_label' => 'Compare Batch Modes',
					'button_url'   => '/online-admission/',
					'card_count'   => 2,
					'columns'      => 2,
					'card_style'   => 'compact',
					'items'        => array(
						array(
							'tag'          => 'In-Person • Kathmandu',
							'title'        => 'Physical Classroom Batches',
							'body'         => 'Morning, day, and evening small-group batches with face-to-face speaking interviews, paper & computer mock labs, and printed/digital study packs.',
							'image_id'     => 0,
							'button_label' => 'Join Classroom Batch',
							'button_url'   => '/classroom-batches/',
						),
						array(
							'tag'          => 'Live Interactive',
							'title'        => 'Live Online & Student Portal',
							'body'         => 'Attend from anywhere in Nepal or abroad via Zoom/Meet with portal access to recordings, assignments, attendance tracking, and fee receipts in NPR.',
							'image_id'     => 0,
							'button_label' => 'Join Online Batch',
							'button_url'   => '/online-batches/',
						),
					),
				),
				'testimonials'     => array(
					'enabled'      => true,
					'order'        => 7,
					'title'        => 'Voices of Our Learners',
					'body'         => 'Read verified student feedback, published only with permission.',
					'button_label' => 'View All Testimonials',
					'button_url'   => '/testimonials/',
					'card_count'   => 4,
					'columns'      => 2,
					'card_style'   => 'featured',
				),
				'faq'              => array(
					'enabled' => true,
					'order'   => 9,
					'title'   => 'Frequently Asked Questions',
					'body'    => 'Quick answers about our preparation programs, class requests, and mock tests.',
					'button_label' => '',
					'button_url'   => '',
					'items'   => array(
						array(
							'question' => 'Which exam preparation programs does ADVIT offer?',
							'answer'   => 'Explore PTE Academic, IELTS Academic and General Training, and Duolingo English Test preparation. Other and online coaching programs can also be listed by the ADVIT team.',
							'order'    => 1,
						),
						array(
							'question' => 'How do I request a class or demo session?',
							'answer'   => 'Choose an available date in the booking calendar and submit your details. Your request is not confirmed until the ADVIT team contacts you.',
							'order'    => 2,
						),
						array(
							'question' => 'Are mock tests free?',
							'answer'   => 'Mock tests may have a fee. Check the event card for its date, time, and price before sending a booking request. Staff will confirm availability and payment details.',
							'order'    => 3,
						),
						array(
							'question' => 'Can I join classes online?',
							'answer'   => 'Online and classroom options depend on the program and current batch schedule. Send a class request and our team will share the available options.',
							'order'    => 4,
						),
						array(
							'question' => 'When is my booking confirmed?',
							'answer'   => 'Submitting a form sends a request only. Your class, demo session, or mock-test place is confirmed after an ADVIT staff member follows up with you.',
							'order'    => 5,
						),
					),
				),
				'advit_message'    => array(
					'enabled'                    => true,
					'order'                      => 8,
					'title'                      => 'A message from ADVIT Global',
					'kicker'                     => 'A note from our team',
					'body'                       => 'Every learner has a different destination. We are here to help you prepare with clarity, build confidence, and choose your next step with care.',
					'button_label'               => 'Talk to our team',
					'button_url'                 => '/contact-us/',
					'image_id'                   => 0,
					'image_enabled'              => true,
					'image_side'                 => 'right',
					'mobile_image_position'      => 'bottom',
					'image_object_position'      => 'center',
					'image_style'                => 'glow',
					'image_border_width'         => 3,
					'image_border_color'         => '#e7b943',
					'image_border_radius'        => 22,
					'section_background_color'   => '#f1eadf',
					'panel_background_start'     => '#0a1f44',
					'panel_background_end'       => '#163c77',
					'message_text_color'         => '#e7edf7',
					'message_kicker_color'       => '#e7b943',
					'message_text_size'          => 19,
					'message_font_family'        => 'geometric-sans',
					'button_background_color'    => '#a77800',
					'button_text_color'          => '#ffffff',
					'button_text_size'           => 16,
				),
				'blog_posts'       => array(
					'enabled'      => true,
					'order'        => 10,
					'title'        => 'Latest from ADVIT',
					'body'         => 'Read practical exam-preparation guidance, study-abroad updates, and news from our team.',
					'button_label' => 'All Articles',
					'button_url'   => '/blog-news/',
					'card_count'   => 2,
					'columns'      => 2,
					'card_style'   => 'compact',
					'image_enabled' => true,
					'image_size' => 'medium',
					'image_height' => 180,
					'excerpt_enabled' => true,
					'excerpt_words' => 24,
				),
				'final_cta'        => array(
					'enabled'      => true,
					'order'        => 11,
					'title'        => 'Ready to Start Your Preparation?',
					'body'         => 'Speak with an academic counselor or submit your online admission inquiry today.',
					'button_label' => 'Start Online Admission',
					'button_url'   => '/online-admission/',
				),
				'custom_cards'    => array(
					'enabled'      => false,
					'order'        => 12,
					'title'        => 'Custom Homepage Cards',
					'body'         => '',
					'button_label' => '',
					'button_url'   => '',
					'card_count'   => 6,
					'columns'      => 3,
					'card_style'   => 'standard',
					'card_gap'     => 24,
					'card_min_height' => 420,
					'image_height' => 300,
					'image_fit'    => 'full',
					'show_section_title' => true,
					'show_section_description' => true,
					'show_image'   => true,
					'show_tag'     => true,
					'show_title'   => true,
					'show_description' => true,
					'show_button'  => true,
					'items'        => array(),
				),
			),
			'template_text'  => array(
				'items' => array(),
			),
			'pages'          => $pages,
			'study_tools'    => self::get_study_tools_defaults(),
			'contact'        => array(
				'phone'         => '9849027548',
				'phone_numbers' => array( '9849027548' ),
				'email'         => '',
				'address'       => 'Sahkhamul, Kathmandu, Nepal',
				'whatsapp'      => '+9779849027548',
				'whatsapp_numbers' => array( '+9779849027548' ),
				'package_whatsapp' => '',
				'whatsapp_url'  => '',
				'show_scroll_to_top' => true,
				'facebook'      => '',
				'instagram'     => '',
				'youtube'       => '',
				'tiktok'        => '',
				'maps_url'      => '',
				'location_map_title' => 'Find Us on the Map',
				'location_video_title' => 'Watch How to Reach Us',
				'location_cards_gap' => 24,
				'location_card_padding' => 22,
				'location_video_id' => 0,
				'location_video_poster_id' => 0,
				'opening_hours' => '',
			),
			'brand'          => array(
				'logo_id'       => 0,
				'favicon_id'    => 0,
				'social_share_image_id' => 0,
				'header_tagline'=> 'Learn with confidence. Go global.',
				'google_client_id' => '',
				'design_credit' => 'Website designed and developed by Ghanshyam Dhakal.',
				'navy_color'    => '#0a1f44',
				'accent_color'  => '#956b00',
				'header_background_color' => '#fffdf8',
				'header_background_opacity' => 95,
				'header_height' => 82,
				'header_logo_height' => 56,
				'header_tagline_color' => '#51607a',
				'header_tagline_font_size' => 12,
				'menu_text_color' => '#14223b',
				'menu_font_size' => 15,
				'menu_hover_text_color' => '#956b00',
				'menu_item_background_color' => '#fffdf8',
				'menu_item_hover_background_color' => '#f4ecde',
				'menu_item_gap' => 16,
				'menu_item_padding_x' => 4,
				'menu_item_padding_y' => 6,
				'menu_item_radius' => 8,
				'submenu_background_color' => '#fffdf8',
				'submenu_text_color' => '#14223b',
				'submenu_hover_text_color' => '#956b00',
				'submenu_hover_background_color' => '#f4ecde',
				'mobile_menu_background_color' => '#fffdf8',
				'mobile_menu_width' => 360,
				'menu_button_background_color' => '#956b00',
				'menu_button_text_color' => '#ffffff',
				'menu_button_hover_background_color' => '#0a1f44',
				'menu_button_hover_text_color' => '#ffffff',
				'menu_button_padding_x' => 14,
				'menu_button_padding_y' => 8,
				'menu_button_height' => 40,
				'menu_button_radius' => 10,
				'menu_item_styles' => array(),
				'portal_sidebar_color' => '#493024',
				'portal_background_color' => '#eee4d5',
				'portal_card_color' => '#fffaf1',
				'portal_accent_color' => '#bb8d43',
				'portal_sidebar_width' => 252,
				'portal_card_radius' => 16,
				'portal_shadow_style' => 'balanced',
				'heading_font'  => 'system-sans',
				'body_font'     => 'system-sans',
				'button_style'  => 'rounded',
				'header_style'  => 'sticky',
				'footer_text'   => 'ADVIT Global Education — IELTS & PTE Preparation Institute in Nepal.',
				'footer_links'  => array(
					array(
						'label' => 'Privacy Policy',
						'url'   => '/privacy-policy/',
					),
					array(
						'label' => 'Terms & Conditions',
						'url'   => '/terms-and-conditions/',
					),
					array(
						'label' => 'Student Login',
						'url'   => '/student-login/',
					),
				),
			),
			'menus_footer'   => array(
				'columns' => array(
					array(
						'title' => 'Programs',
						'links' => array(
							array(
								'label' => 'IELTS Preparation',
								'url'   => '/ielts-preparation/',
							),
							array(
								'label' => 'PTE Preparation',
								'url'   => '/pte-preparation/',
							),
							array(
								'label' => 'Other & Online Coaching',
								'url'   => '/other-courses/',
							),
						),
					),
					array(
						'title' => 'Institute',
						'links' => array(
							array(
								'label' => 'About Us',
								'url'   => '/about-us/',
							),
							array(
								'label' => 'Our Teachers',
								'url'   => '/our-teachers/',
							),
							array(
								'label' => 'Success Stories',
								'url'   => '/success-stories/',
							),
							array(
								'label' => 'Free Mock Tests',
								'url'   => '/free-mock-tests/',
							),
						),
					),
					array(
						'title' => 'Admissions & Portal',
						'links' => array(
							array(
								'label' => 'Online Admission',
								'url'   => '/online-admission/',
							),
							array(
								'label' => 'Student Login',
								'url'   => '/student-login/',
							),
							array(
								'label' => 'Portal Access Request',
								'url'   => '/portal-access-request/',
							),
							array(
								'label' => 'Contact Us',
								'url'   => '/contact-us/',
							),
						),
					),
				),
			),
		);

		$heading_design = array(
			'style'             => 'banner',
			'icon'              => 'auto',
			'text_effect'       => '3d',
			'font_family'       => 'geometric-sans',
			'font_size'         => 42,
			'font_weight'       => '800',
			'height'            => 104,
			'text_color'        => '#ffffff',
			'background_start'  => '#071a37',
			'background_end'    => '#123f77',
			'border_color'      => '#e7b943',
			'border_width'      => 3,
			'border_radius'     => 18,
		);
		foreach ( array_keys( $defaults['home_sections'] ) as $section_key ) {
			$defaults['home_sections'][ $section_key ]['admin_label'] = '';
			$defaults['home_sections'][ $section_key ]['heading_design'] = $heading_design;
		}
		$defaults['home_sections']['course_cards']['pte_heading_design'] = $heading_design;

		return $defaults;
	}

	/**
	 * Default admin-managed data for study-abroad tools.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_study_tools_defaults(): array {
		$countries = array(
			'australia'      => array( 'name' => 'Australia', 'currency' => 'AUD' ),
			'united_kingdom' => array( 'name' => 'United Kingdom', 'currency' => 'GBP' ),
			'canada'         => array( 'name' => 'Canada', 'currency' => 'CAD' ),
			'united_states'  => array( 'name' => 'United States', 'currency' => 'USD' ),
			'new_zealand'    => array( 'name' => 'New Zealand', 'currency' => 'NZD' ),
			'ireland'        => array( 'name' => 'Ireland', 'currency' => 'EUR' ),
			'germany'        => array( 'name' => 'Germany', 'currency' => 'EUR' ),
			'japan'          => array( 'name' => 'Japan', 'currency' => 'JPY' ),
		);
		$defaults = array();
		foreach ( $countries as $key => $country ) {
			$defaults[ $key ] = array_merge(
				$country,
				array(
					'annual_living_funds'   => 0,
					'annual_tuition_estimate' => 0,
					'additional_funds'      => 0,
					'source_url'            => '',
					'verified_date'         => '',
					'documents'             => array(),
				)
			);
		}
		return $defaults;
	}

	/**
	 * Validate and sanitize a single typed value.
	 *
	 * @param mixed                $value Raw input value.
	 * @param string               $type  Sanitiser type.
	 * @param array<string, mixed> $args  Extra constraints (min, max, choices, default).
	 * @return mixed
	 */
	public static function sanitize_field( mixed $value, string $type, array $args = array() ): mixed {
		switch ( $type ) {
			case 'text':
				$max = isset( $args['max_len'] ) ? (int) $args['max_len'] : 240;
				return mb_substr( sanitize_text_field( (string) $value ), 0, $max );

			case 'textarea':
				$max = isset( $args['max_len'] ) ? (int) $args['max_len'] : 2000;
				return mb_substr( sanitize_textarea_field( (string) $value ), 0, $max );

			case 'rich_text':
				$max = isset( $args['max_len'] ) ? (int) $args['max_len'] : 10000;
				return mb_substr( wp_kses( (string) $value, self::get_allowed_html() ), 0, $max );

			case 'url':
				$raw = trim( (string) $value );
				if ( '' === $raw ) {
					return '';
				}
				// Allow clean relative site paths starting with '/'.
				if ( str_starts_with( $raw, '/' ) && ! str_starts_with( $raw, '//' ) ) {
					$sanitized = sanitize_text_field( $raw );
					return preg_replace( '/[\x00-\x1F\x7F"\'<>]/', '', $sanitized );
				}
				$clean = esc_url_raw( $raw, array( 'http', 'https' ) );
				return is_string( $clean ) ? $clean : '';

			case 'email':
				$email = sanitize_email( (string) $value );
				return is_email( $email ) ? $email : '';

			case 'phone':
				$clean = preg_replace( '/[^0-9+\-\s()]/', '', (string) $value );
				return mb_substr( trim( (string) $clean ), 0, 35 );

			case 'hex_color':
				$color = sanitize_hex_color( (string) $value );
				return $color ? $color : (string) ( $args['default'] ?? '#0a1f44' );

			case 'int_range':
				$min = (int) ( $args['min'] ?? 0 );
				$max = (int) ( $args['max'] ?? 1000 );
				$int = (int) $value;
				return max( $min, min( $max, $int ) );

			case 'float_range':
				$min   = (float) ( $args['min'] ?? -180.0 );
				$max   = (float) ( $args['max'] ?? 180.0 );
				$float = (float) $value;
				return round( max( $min, min( $max, $float ) ), 4 );

			case 'datetime':
				return self::sanitize_kathmandu_datetime( (string) $value );

			case 'boolean':
				return (bool) filter_var( $value, FILTER_VALIDATE_BOOLEAN );

			case 'enum':
				$choices = (array) ( $args['choices'] ?? array() );
				$val     = sanitize_key( (string) $value );
				return in_array( $val, $choices, true ) ? $val : (string) ( $args['default'] ?? ( $choices[0] ?? '' ) );

			case 'attachment_id':
				return self::sanitize_image_attachment_id( (int) $value );

			case 'video_attachment_id':
				return self::sanitize_video_attachment_id( (int) $value );

			default:
				return sanitize_text_field( (string) $value );
		}
	}

	/**
	 * Validate datetime string in Asia/Kathmandu timezone and normalize to 'Y-m-d\TH:i'.
	 *
	 * @param string $raw Input datetime string.
	 * @return string Normalized datetime or empty string if invalid/empty.
	 */
	public static function sanitize_kathmandu_datetime( string $raw ): string {
		$raw = trim( $raw );
		if ( '' === $raw ) {
			return '';
		}
		$tz = new DateTimeZone( 'Asia/Kathmandu' );
		foreach ( array( 'Y-m-d\TH:i', 'Y-m-d H:i:s', 'Y-m-d H:i', 'Y-m-d' ) as $fmt ) {
			$dt = DateTimeImmutable::createFromFormat( $fmt, $raw, $tz );
			if ( $dt instanceof DateTimeImmutable ) {
				$errors = DateTimeImmutable::getLastErrors();
				if ( false === $errors || ( 0 === $errors['warning_count'] && 0 === $errors['error_count'] ) ) {
					return $dt->format( 'Y-m-d\TH:i' );
				}
			}
		}
		return '';
	}

	/**
	 * Validate attachment ID is an actual raster image (explicitly rejects SVG and non-images).
	 *
	 * @param int $attachment_id Attachment post ID.
	 * @return int Validated ID or 0.
	 */
	public static function sanitize_image_attachment_id( int $attachment_id ): int {
		if ( $attachment_id <= 0 ) {
			return 0;
		}
		if ( ! function_exists( 'get_post_mime_type' ) ) {
			return 0;
		}
		$post = get_post( $attachment_id );
		if ( ! ( $post instanceof WP_Post ) || 'attachment' !== $post->post_type ) {
			return 0;
		}
		$mime          = strtolower( (string) get_post_mime_type( $attachment_id ) );
		$allowed_mimes = array( 'image/jpeg', 'image/png', 'image/webp', 'image/gif', 'image/x-icon', 'image/vnd.microsoft.icon' );
		if ( ! in_array( $mime, $allowed_mimes, true ) ) {
			return 0;
		}
		return $attachment_id;
	}

	/**
	 * Validate that an attachment is a supported video file.
	 *
	 * @param int $attachment_id Attachment post ID.
	 * @return int Validated ID or 0.
	 */
	public static function sanitize_video_attachment_id( int $attachment_id ): int {
		if ( $attachment_id <= 0 || ! function_exists( 'get_post_mime_type' ) ) {
			return 0;
		}
		$post = get_post( $attachment_id );
		if ( ! ( $post instanceof WP_Post ) || 'attachment' !== $post->post_type ) {
			return 0;
		}
		$mime = strtolower( (string) get_post_mime_type( $attachment_id ) );
		return str_starts_with( $mime, 'video/' ) ? $attachment_id : 0;
	}

	/**
	 * Sanitize the entire announcements list and reject invalid end-before-start windows.
	 *
	 * @param array<int, mixed> $raw_items Raw announcement rows.
	 * @param array<int, string> $errors   Optional error collector passed by reference.
	 * @return array<int, array<string, mixed>>
	 */
	public static function sanitize_announcements( array $raw_items, array &$errors = array() ): array {
		$clean = array();
		$idx   = 0;
		foreach ( $raw_items as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}
			++$idx;
			$message = self::sanitize_field( $item['message'] ?? '', 'text', array( 'max_len' => 280 ) );
			if ( '' === $message ) {
				continue;
			}
			$start_at = self::sanitize_field( $item['start_at'] ?? '', 'datetime' );
			$end_at   = self::sanitize_field( $item['end_at'] ?? '', 'datetime' );

			if ( '' !== $start_at && '' !== $end_at && $end_at < $start_at ) {
				$errors[] = sprintf(
					/* translators: %d: announcement row number */
					__( 'Announcement #%d end date/time cannot be earlier than start date/time. End date was cleared.', 'advit-ems' ),
					$idx
				);
				$end_at = '';
			}

			$id_raw = isset( $item['id'] ) ? sanitize_key( (string) $item['id'] ) : '';
			if ( '' === $id_raw ) {
				$id_raw = 'ann-' . substr( md5( $message . '|' . $idx ), 0, 8 );
			}

			$clean[] = array(
				'id'         => $id_raw,
				'message'    => $message,
				'link_label' => self::sanitize_field( $item['link_label'] ?? '', 'text', array( 'max_len' => 60 ) ),
				'link_url'   => self::sanitize_field( $item['link_url'] ?? '', 'url' ),
				'icon'       => self::sanitize_field( $item['icon'] ?? 'megaphone', 'enum', array( 'choices' => array( 'megaphone', 'calendar', 'award', 'info', 'none' ), 'default' => 'megaphone' ) ),
				'color'      => self::sanitize_field( $item['color'] ?? 'orange', 'enum', array( 'choices' => array( 'navy', 'orange', 'green', 'red' ), 'default' => 'orange' ) ),
				'background_color' => self::sanitize_field( $item['background_color'] ?? '#765200', 'hex_color', array( 'default' => '#765200' ) ),
				'text_color' => self::sanitize_field( $item['text_color'] ?? '#ffffff', 'hex_color', array( 'default' => '#ffffff' ) ),
				'font_size'  => self::sanitize_field( $item['font_size'] ?? 14, 'int_range', array( 'min' => 12, 'max' => 24 ) ),
				'scrolling'  => self::sanitize_field( $item['scrolling'] ?? false, 'boolean' ),
				'show_desktop' => self::sanitize_field( $item['show_desktop'] ?? true, 'boolean' ),
				'show_tablet'  => self::sanitize_field( $item['show_tablet'] ?? true, 'boolean' ),
				'show_mobile'  => self::sanitize_field( $item['show_mobile'] ?? true, 'boolean' ),
				'start_at'   => $start_at,
				'end_at'     => $end_at,
				'order'      => self::sanitize_field( $item['order'] ?? $idx, 'int_range', array( 'min' => 1, 'max' => 999 ) ),
				'enabled'    => self::sanitize_field( $item['enabled'] ?? false, 'boolean' ),
			);
		}

		usort(
			$clean,
			static function ( array $a, array $b ): int {
				return (int) $a['order'] <=> (int) $b['order'];
			}
		);

		return array_slice( $clean, 0, 25 );
	}

	/**
	 * Sanitize hero and destinations settings.
	 *
	 * @param array<string, mixed> $raw Raw input.
	 * @return array<string, mixed>
	 */
	public static function sanitize_hero( array $raw ): array {
		$defaults    = self::get_defaults()['hero'];
		$origin_city = self::sanitize_field( $raw['origin_city'] ?? $defaults['origin_city'], 'text', array( 'max_len' => 80 ) );
		$presets     = self::get_origin_presets();
		$origin_lat  = isset( $presets[ $origin_city ] ) ? $presets[ $origin_city ]['lat'] : self::sanitize_field( $raw['origin_lat'] ?? $defaults['origin_lat'], 'float_range', array( 'min' => -90, 'max' => 90 ) );
		$origin_lng  = isset( $presets[ $origin_city ] ) ? $presets[ $origin_city ]['lng'] : self::sanitize_field( $raw['origin_lng'] ?? $defaults['origin_lng'], 'float_range', array( 'min' => -180, 'max' => 180 ) );

		$destinations = array();
		if ( isset( $raw['destinations'] ) && is_array( $raw['destinations'] ) ) {
			$idx = 0;
			foreach ( $raw['destinations'] as $dest ) {
				if ( ! is_array( $dest ) ) {
					continue;
				}
				++$idx;
				$country = self::sanitize_field( $dest['country'] ?? '', 'text', array( 'max_len' => 80 ) );
				if ( '' === $country ) {
					continue;
				}
				$destinations[] = array(
					'country' => $country,
					'caption' => self::sanitize_field( $dest['caption'] ?? '', 'text', array( 'max_len' => 140 ) ),
					'lat'     => self::sanitize_field( $dest['lat'] ?? 0, 'float_range', array( 'min' => -90, 'max' => 90 ) ),
					'lng'     => self::sanitize_field( $dest['lng'] ?? 0, 'float_range', array( 'min' => -180, 'max' => 180 ) ),
					'order'   => self::sanitize_field( $dest['order'] ?? $idx, 'int_range', array( 'min' => 1, 'max' => 100 ) ),
					'enabled' => self::sanitize_field( $dest['enabled'] ?? false, 'boolean' ),
				);
			}
		}

		usort(
			$destinations,
			static function ( array $a, array $b ): int {
				return (int) $a['order'] <=> (int) $b['order'];
			}
		);

		if ( empty( $destinations ) ) {
			$destinations = $defaults['destinations'];
		}

		return array(
			'badge'           => self::sanitize_field( $raw['badge'] ?? $defaults['badge'], 'text', array( 'max_len' => 120 ) ),
			'headline'        => self::sanitize_field( $raw['headline'] ?? $defaults['headline'], 'text', array( 'max_len' => 180 ) ),
			'paragraph'       => self::sanitize_field( $raw['paragraph'] ?? $defaults['paragraph'], 'textarea', array( 'max_len' => 500 ) ),
			'primary_label'   => self::sanitize_field( $raw['primary_label'] ?? $defaults['primary_label'], 'text', array( 'max_len' => 60 ) ),
			'primary_url'     => self::sanitize_field( $raw['primary_url'] ?? $defaults['primary_url'], 'url' ),
			'secondary_label' => self::sanitize_field( $raw['secondary_label'] ?? $defaults['secondary_label'], 'text', array( 'max_len' => 60 ) ),
			'secondary_url'   => self::sanitize_field( $raw['secondary_url'] ?? $defaults['secondary_url'], 'url' ),
			'ad_enabled'      => self::sanitize_field( $raw['ad_enabled'] ?? false, 'boolean' ),
			'ad_image_id'     => self::sanitize_image_attachment_id( (int) ( $raw['ad_image_id'] ?? 0 ) ),
			'ad_label'        => self::sanitize_field( $raw['ad_label'] ?? '', 'text', array( 'max_len' => 120 ) ),
			'ad_url'          => self::sanitize_field( $raw['ad_url'] ?? '', 'url' ),
			'hero_image_id'   => self::sanitize_image_attachment_id( (int) ( $raw['hero_image_id'] ?? 0 ) ),
			'hero_video_id'   => self::sanitize_video_attachment_id( (int) ( $raw['hero_video_id'] ?? 0 ) ),
			'campaign_enabled' => self::sanitize_field( $raw['campaign_enabled'] ?? $defaults['campaign_enabled'], 'boolean' ),
			'campaign_ticker' => self::sanitize_field( $raw['campaign_ticker'] ?? $defaults['campaign_ticker'], 'text', array( 'max_len' => 220 ) ),
			'campaign_ticker_enabled' => self::sanitize_field( $raw['campaign_ticker_enabled'] ?? $defaults['campaign_ticker_enabled'], 'boolean' ),
			'campaign_ticker_scrolling' => self::sanitize_field( $raw['campaign_ticker_scrolling'] ?? $defaults['campaign_ticker_scrolling'], 'boolean' ),
			'campaign_ticker_show_desktop' => self::sanitize_field( $raw['campaign_ticker_show_desktop'] ?? $defaults['campaign_ticker_show_desktop'], 'boolean' ),
			'campaign_ticker_show_tablet' => self::sanitize_field( $raw['campaign_ticker_show_tablet'] ?? $defaults['campaign_ticker_show_tablet'], 'boolean' ),
			'campaign_ticker_show_mobile' => self::sanitize_field( $raw['campaign_ticker_show_mobile'] ?? $defaults['campaign_ticker_show_mobile'], 'boolean' ),
			'campaign_ticker_background_color' => self::sanitize_field( $raw['campaign_ticker_background_color'] ?? $defaults['campaign_ticker_background_color'], 'hex_color', array( 'default' => $defaults['campaign_ticker_background_color'] ) ),
			'campaign_ticker_text_color' => self::sanitize_field( $raw['campaign_ticker_text_color'] ?? $defaults['campaign_ticker_text_color'], 'hex_color', array( 'default' => $defaults['campaign_ticker_text_color'] ) ),
			'campaign_ticker_font_size' => self::sanitize_field( $raw['campaign_ticker_font_size'] ?? $defaults['campaign_ticker_font_size'], 'int_range', array( 'min' => 12, 'max' => 24 ) ),
			'campaign_eyebrow' => self::sanitize_field( $raw['campaign_eyebrow'] ?? $defaults['campaign_eyebrow'], 'text', array( 'max_len' => 80 ) ),
			'campaign_title'  => self::sanitize_field( $raw['campaign_title'] ?? $defaults['campaign_title'], 'text', array( 'max_len' => 160 ) ),
			'campaign_body'   => self::sanitize_field( $raw['campaign_body'] ?? $defaults['campaign_body'], 'textarea', array( 'max_len' => 600 ) ),
			'campaign_button_label' => self::sanitize_field( $raw['campaign_button_label'] ?? $defaults['campaign_button_label'], 'text', array( 'max_len' => 60 ) ),
			'campaign_button_url' => self::sanitize_field( $raw['campaign_button_url'] ?? $defaults['campaign_button_url'], 'url' ),
			'campaign_discount_label' => self::sanitize_field( $raw['campaign_discount_label'] ?? $defaults['campaign_discount_label'], 'text', array( 'max_len' => 80 ) ),
			'campaign_coupon_code' => self::sanitize_field( $raw['campaign_coupon_code'] ?? $defaults['campaign_coupon_code'], 'text', array( 'max_len' => 40 ) ),
			'campaign_ends_at' => self::sanitize_field( $raw['campaign_ends_at'] ?? $defaults['campaign_ends_at'], 'datetime' ),
			'campaign_background_color' => self::sanitize_field( $raw['campaign_background_color'] ?? $defaults['campaign_background_color'], 'hex_color', array( 'default' => $defaults['campaign_background_color'] ) ),
			'campaign_accent_color' => self::sanitize_field( $raw['campaign_accent_color'] ?? $defaults['campaign_accent_color'], 'hex_color', array( 'default' => $defaults['campaign_accent_color'] ) ),
			'origin_city'     => '' !== $origin_city ? $origin_city : 'Kathmandu',
			'origin_lat'      => $origin_lat,
			'origin_lng'      => $origin_lng,
			'enable_3d'       => self::sanitize_field( $raw['enable_3d'] ?? false, 'boolean' ),
			'animation_speed' => self::sanitize_field( $raw['animation_speed'] ?? 'normal', 'enum', array( 'choices' => array( 'slow', 'normal' ), 'default' => 'normal' ) ),
			'show_trail'      => self::sanitize_field( $raw['show_trail'] ?? false, 'boolean' ),
			'show_destination_chips' => self::sanitize_field( $raw['show_destination_chips'] ?? false, 'boolean' ),
			'skill_card_desktop_enabled'  => self::sanitize_field( $raw['skill_card_desktop_enabled'] ?? false, 'boolean' ),
			'skill_card_mobile_enabled'   => self::sanitize_field( $raw['skill_card_mobile_enabled'] ?? false, 'boolean' ),
			'skill_card_desktop_position' => self::sanitize_field( $raw['skill_card_desktop_position'] ?? $defaults['skill_card_desktop_position'], 'enum', array( 'choices' => array( 'top-left', 'top-right', 'bottom-left', 'bottom-right' ), 'default' => 'top-left' ) ),
			'skill_card_mobile_position'  => self::sanitize_field( $raw['skill_card_mobile_position'] ?? $defaults['skill_card_mobile_position'], 'enum', array( 'choices' => array( 'top-left', 'top-right', 'bottom-left', 'bottom-right' ), 'default' => 'top-left' ) ),
			'globe_mobile_position' => self::sanitize_field( $raw['globe_mobile_position'] ?? $defaults['globe_mobile_position'], 'enum', array( 'choices' => array( 'top-left', 'top-right', 'bottom-left', 'bottom-right' ), 'default' => 'top-right' ) ),
			'destinations'    => array_slice( $destinations, 0, 20 ),
		);
	}

	/**
	 * Sanitize a configurable homepage heading design.
	 *
	 * @param array<string, mixed> $raw      Raw heading design.
	 * @param array<string, mixed> $defaults Default design values.
	 * @return array<string, mixed>
	 */
	private static function sanitize_home_heading_design( array $raw, array $defaults ): array {
		return array(
			'style' => self::sanitize_field(
				$raw['style'] ?? $defaults['style'],
				'enum',
				array( 'choices' => array( 'banner', 'outline', 'gradient', 'minimal' ), 'default' => $defaults['style'] )
			),
			'icon' => self::sanitize_field(
				$raw['icon'] ?? $defaults['icon'],
				'enum',
				array( 'choices' => array( 'auto', 'graduation-cap', 'book', 'books', 'teacher', 'computer', 'globe', 'award', 'none' ), 'default' => $defaults['icon'] )
			),
			'text_effect' => self::sanitize_field(
				$raw['text_effect'] ?? $defaults['text_effect'],
				'enum',
				array( 'choices' => array( 'flat', '3d' ), 'default' => $defaults['text_effect'] )
			),
			'font_family' => self::sanitize_field(
				$raw['font_family'] ?? $defaults['font_family'],
				'enum',
				array( 'choices' => array( 'system-sans', 'geometric-sans', 'classic-serif' ), 'default' => $defaults['font_family'] )
			),
			'font_size' => self::sanitize_field( $raw['font_size'] ?? $defaults['font_size'], 'int_range', array( 'min' => 18, 'max' => 56 ) ),
			'font_weight' => self::sanitize_field(
				$raw['font_weight'] ?? $defaults['font_weight'],
				'enum',
				array( 'choices' => array( '500', '600', '700', '800', '900' ), 'default' => $defaults['font_weight'] )
			),
			'height' => self::sanitize_field( $raw['height'] ?? $defaults['height'], 'int_range', array( 'min' => 60, 'max' => 180 ) ),
			'text_color' => self::sanitize_field( $raw['text_color'] ?? $defaults['text_color'], 'hex_color', array( 'default' => $defaults['text_color'] ) ),
			'background_start' => self::sanitize_field( $raw['background_start'] ?? $defaults['background_start'], 'hex_color', array( 'default' => $defaults['background_start'] ) ),
			'background_end' => self::sanitize_field( $raw['background_end'] ?? $defaults['background_end'], 'hex_color', array( 'default' => $defaults['background_end'] ) ),
			'border_color' => self::sanitize_field( $raw['border_color'] ?? $defaults['border_color'], 'hex_color', array( 'default' => $defaults['border_color'] ) ),
			'border_width' => self::sanitize_field( $raw['border_width'] ?? $defaults['border_width'], 'int_range', array( 'min' => 0, 'max' => 10 ) ),
			'border_radius' => self::sanitize_field( $raw['border_radius'] ?? $defaults['border_radius'], 'int_range', array( 'min' => 0, 'max' => 48 ) ),
		);
	}

	/**
	 * Sanitize homepage sections settings.
	 *
	 * @param array<string, mixed> $raw Raw input.
	 * @return array<string, mixed>
	 */
	public static function sanitize_home_sections( array $raw ): array {
		$defaults = self::get_defaults()['home_sections'];
		$clean    = array();

		foreach ( $defaults as $key => $def ) {
			$src = isset( $raw[ $key ] ) && is_array( $raw[ $key ] ) ? $raw[ $key ] : array();
			$row = array(
				'enabled'      => self::sanitize_field( $src['enabled'] ?? false, 'boolean' ),
				'order'        => self::sanitize_field( $src['order'] ?? $def['order'], 'int_range', array( 'min' => 1, 'max' => 20 ) ),
				'admin_label'  => self::sanitize_field( $src['admin_label'] ?? '', 'text', array( 'max_len' => 100 ) ),
				'title'        => self::sanitize_field( $src['title'] ?? $def['title'], 'text', array( 'max_len' => 160 ) ),
				'body'         => self::sanitize_field( $src['body'] ?? $def['body'], 'textarea', array( 'max_len' => 1000 ) ),
				'button_label' => self::sanitize_field( $src['button_label'] ?? $def['button_label'], 'text', array( 'max_len' => 60 ) ),
				'button_url'   => self::sanitize_field( $src['button_url'] ?? $def['button_url'], 'url' ),
			);
			$row['heading_design'] = self::sanitize_home_heading_design(
				isset( $src['heading_design'] ) && is_array( $src['heading_design'] ) ? $src['heading_design'] : array(),
				$def['heading_design']
			);
			if ( isset( $def['card_count'] ) ) {
				$row['card_count'] = self::sanitize_field( $src['card_count'] ?? $def['card_count'], 'int_range', array( 'min' => 1, 'max' => 12 ) );
				$row['columns'] = self::sanitize_field( $src['columns'] ?? $def['columns'], 'int_range', array( 'min' => 1, 'max' => 4 ) );
				if ( isset( $def['pte_package_columns'] ) ) {
					$row['pte_package_count'] = self::sanitize_field( $src['pte_package_count'] ?? $def['pte_package_count'], 'int_range', array( 'min' => 1, 'max' => 12 ) );
					$row['pte_package_columns'] = self::sanitize_field( $src['pte_package_columns'] ?? $def['pte_package_columns'], 'int_range', array( 'min' => 1, 'max' => 4 ) );
					$row['pte_package_kicker'] = self::sanitize_field( $src['pte_package_kicker'] ?? $def['pte_package_kicker'], 'text', array( 'max_len' => 80 ) );
					$row['pte_package_title'] = self::sanitize_field( $src['pte_package_title'] ?? $def['pte_package_title'], 'text', array( 'max_len' => 160 ) );
					$row['pte_package_body'] = self::sanitize_field( $src['pte_package_body'] ?? $def['pte_package_body'], 'textarea', array( 'max_len' => 600 ) );
					$row['pte_package_card_style'] = self::sanitize_field(
						$src['pte_package_card_style'] ?? $def['pte_package_card_style'],
						'enum',
						array( 'choices' => array( 'standard', 'compact', 'featured', 'bordered', 'gradient' ), 'default' => $def['pte_package_card_style'] )
					);
					foreach ( array( 'image', 'title', 'meta', 'description', 'details', 'price', 'button' ) as $package_field ) {
						$visibility_key = 'pte_package_show_' . $package_field;
						$row[ $visibility_key ] = self::sanitize_field( $src[ $visibility_key ] ?? $def[ $visibility_key ], 'boolean' );
					}
					$row['pte_promo_enabled'] = self::sanitize_field( $src['pte_promo_enabled'] ?? false, 'boolean' );
					$row['pte_promo_width'] = self::sanitize_field( $src['pte_promo_width'] ?? $def['pte_promo_width'], 'int_range', array( 'min' => 30, 'max' => 100 ) );
					$row['pte_promo_height'] = self::sanitize_field( $src['pte_promo_height'] ?? $def['pte_promo_height'], 'int_range', array( 'min' => 120, 'max' => 720 ) );
					foreach ( array( 'desktop', 'tablet', 'mobile' ) as $device ) {
						$visibility_key = 'pte_promo_show_' . $device;
						$row[ $visibility_key ] = self::sanitize_field( $src[ $visibility_key ] ?? true, 'boolean' );
					}
					$row['pte_promo_slides'] = array();
					if ( isset( $src['pte_promo_slides'] ) && is_array( $src['pte_promo_slides'] ) ) {
						foreach ( array_slice( $src['pte_promo_slides'], 0, 8 ) as $slide ) {
							if ( ! is_array( $slide ) ) {
								continue;
							}
							$media_type = self::sanitize_field( $slide['media_type'] ?? 'image', 'enum', array( 'choices' => array( 'image', 'video' ), 'default' => 'image' ) );
							$image_id = self::sanitize_image_attachment_id( (int) ( $slide['image_id'] ?? 0 ) );
							$video_id = 'video' === $media_type ? self::sanitize_video_attachment_id( (int) ( $slide['video_id'] ?? 0 ) ) : 0;
							if ( ( 'image' === $media_type && $image_id < 1 ) || ( 'video' === $media_type && $video_id < 1 ) ) {
								continue;
							}
							$row['pte_promo_slides'][] = array(
								'media_type' => $media_type,
								'image_id' => $image_id,
								'video_id' => $video_id,
								'alt' => self::sanitize_field( $slide['alt'] ?? '', 'text', array( 'max_len' => 180 ) ),
								'caption' => self::sanitize_field( $slide['caption'] ?? '', 'text', array( 'max_len' => 180 ) ),
								'cta_label' => self::sanitize_field( $slide['cta_label'] ?? '', 'text', array( 'max_len' => 60 ) ),
								'cta_url' => self::sanitize_field( $slide['cta_url'] ?? '', 'url', array( 'max_len' => 500 ) ),
								'whatsapp_number' => ( self::sanitize_number_list( $slide['whatsapp_number'] ?? '' )[0] ?? '' ),
							);
						}
					}
					$row['pte_heading_design'] = self::sanitize_home_heading_design(
						isset( $src['pte_heading_design'] ) && is_array( $src['pte_heading_design'] ) ? $src['pte_heading_design'] : array(),
						$def['pte_heading_design']
					);
				}
				$card_style_choices = array( 'standard', 'compact', 'featured', 'bordered', 'gradient' );
				if ( 'custom_cards' === $key ) {
					$card_style_choices[] = 'glass';
				}
				$row['card_style'] = self::sanitize_field(
					$src['card_style'] ?? $def['card_style'],
					'enum',
					array(
						'choices' => $card_style_choices,
						'default' => $def['card_style'],
					)
				);
				if ( 'custom_cards' === $key ) {
					$row['card_gap'] = self::sanitize_field( $src['card_gap'] ?? $def['card_gap'], 'int_range', array( 'min' => 8, 'max' => 48 ) );
					$row['card_min_height'] = self::sanitize_field( $src['card_min_height'] ?? $def['card_min_height'], 'int_range', array( 'min' => 200, 'max' => 900 ) );
					$row['image_height'] = self::sanitize_field( $src['image_height'] ?? $def['image_height'], 'int_range', array( 'min' => 120, 'max' => 520 ) );
					$row['image_fit'] = self::sanitize_field( $src['image_fit'] ?? $def['image_fit'], 'enum', array( 'choices' => array( 'full', 'contain', 'cover' ), 'default' => $def['image_fit'] ) );
					foreach ( array( 'show_section_title', 'show_section_description', 'show_image', 'show_tag', 'show_title', 'show_description', 'show_button' ) as $visibility_key ) {
						$row[ $visibility_key ] = self::sanitize_field( $src[ $visibility_key ] ?? $def[ $visibility_key ], 'boolean' );
					}
				}
				if ( 'pte_resources' === $key ) {
					foreach ( array( 'image', 'category', 'title', 'description', 'button' ) as $resource_field ) {
						$visibility_key = 'show_' . $resource_field;
						$row[ $visibility_key ] = self::sanitize_field( $src[ $visibility_key ] ?? $def[ $visibility_key ], 'boolean' );
					}
				}
				if ( 'wall_of_fame' === $key ) {
					$row['page_count'] = self::sanitize_field( $src['page_count'] ?? $def['page_count'], 'int_range', array( 'min' => 1, 'max' => 48 ) );
					$row['autoplay_enabled'] = self::sanitize_field( $src['autoplay_enabled'] ?? $def['autoplay_enabled'], 'boolean' );
					$row['autoplay_seconds'] = self::sanitize_field( $src['autoplay_seconds'] ?? $def['autoplay_seconds'], 'int_range', array( 'min' => 3, 'max' => 30 ) );
				}
				if ( 'blog_posts' === $key ) {
					$row['image_enabled'] = self::sanitize_field( $src['image_enabled'] ?? $def['image_enabled'], 'boolean' );
					$row['image_size'] = self::sanitize_field( $src['image_size'] ?? $def['image_size'], 'enum', array( 'choices' => array( 'medium', 'medium_large', 'large' ), 'default' => $def['image_size'] ) );
					$row['image_height'] = self::sanitize_field( $src['image_height'] ?? $def['image_height'], 'int_range', array( 'min' => 120, 'max' => 400 ) );
					$row['excerpt_enabled'] = self::sanitize_field( $src['excerpt_enabled'] ?? $def['excerpt_enabled'], 'boolean' );
					$row['excerpt_words'] = self::sanitize_field( $src['excerpt_words'] ?? $def['excerpt_words'], 'int_range', array( 'min' => 10, 'max' => 60 ) );
				}
			}
			if ( 'booking_requests' === $key ) {
				foreach ( array( 'exam_title', 'exam_button_label', 'ielts_exam_title', 'ielts_exam_button_label', 'duolingo_exam_title', 'duolingo_exam_button_label', 'class_title', 'class_button_label', 'demo_title', 'demo_button_label', 'mock_test_title' ) as $field ) {
					$row[ $field ] = self::sanitize_field( $src[ $field ] ?? $def[ $field ], 'text', array( 'max_len' => 100 ) );
				}
				foreach ( array( 'exam_body', 'ielts_exam_body', 'duolingo_exam_body', 'class_body', 'demo_body', 'mock_test_body' ) as $field ) {
					$row[ $field ] = self::sanitize_field( $src[ $field ] ?? $def[ $field ], 'textarea', array( 'max_len' => 500 ) );
				}
				foreach ( array( 'exam_date_label', 'ielts_exam_date_label', 'duolingo_exam_date_label', 'class_date_label', 'demo_date_label' ) as $field ) {
					$row[ $field ] = self::sanitize_field( $src[ $field ] ?? $def[ $field ], 'text', array( 'max_len' => 100 ) );
				}
				$row['course'] = self::sanitize_field( $src['course'] ?? $def['course'], 'text', array( 'max_len' => 100 ) );
			}
			if ( 'statistics' === $key ) {
				foreach ( array( 'google_rating_enabled', 'instructors_enabled', 'students_enabled' ) as $field ) {
					$row[ $field ] = self::sanitize_field( $src[ $field ] ?? $def[ $field ], 'boolean' );
				}
				$row['google_rating'] = self::sanitize_field( $src['google_rating'] ?? $def['google_rating'], 'text', array( 'max_len' => 20 ) );
				$row['google_rating_label'] = self::sanitize_field( $src['google_rating_label'] ?? $def['google_rating_label'], 'text', array( 'max_len' => 80 ) );
				$row['instructors_value'] = self::sanitize_field( $src['instructors_value'] ?? $def['instructors_value'], 'text', array( 'max_len' => 20 ) );
				$row['instructors_label'] = self::sanitize_field( $src['instructors_label'] ?? $def['instructors_label'], 'text', array( 'max_len' => 80 ) );
				$row['students_source'] = self::sanitize_field(
					$src['students_source'] ?? $def['students_source'],
					'enum',
					array( 'choices' => array( 'automatic', 'manual' ), 'default' => 'automatic' )
				);
				$row['students_manual_value'] = self::sanitize_field( $src['students_manual_value'] ?? $def['students_manual_value'], 'int_range', array( 'min' => 0, 'max' => 100000000 ) );
				$row['students_label'] = self::sanitize_field( $src['students_label'] ?? $def['students_label'], 'text', array( 'max_len' => 80 ) );
			}
			if ( 'why_advit' === $key ) {
				$row['card_style'] = self::sanitize_field(
					$src['card_style'] ?? $def['card_style'],
					'enum',
					array(
						'choices' => array( 'standard', 'compact', 'featured', 'bordered', 'gradient' ),
						'default' => $def['card_style'],
					)
				);
				$items = array();
				if ( isset( $src['items'] ) && is_array( $src['items'] ) ) {
					foreach ( array_slice( $src['items'], 0, 8 ) as $item ) {
						if ( ! is_array( $item ) ) {
							continue;
						}
						$title = self::sanitize_field( $item['title'] ?? '', 'text', array( 'max_len' => 100 ) );
						$body = self::sanitize_field( $item['body'] ?? '', 'textarea', array( 'max_len' => 300 ) );
						if ( '' === $title && '' === $body ) {
							continue;
						}
						$items[] = array(
							'icon' => self::sanitize_field( $item['icon'] ?? 'book', 'enum', array( 'choices' => array( 'book', 'laptop', 'clipboard', 'calendar', 'support', 'globe' ), 'default' => 'book' ) ),
							'title' => $title,
							'body' => $body,
						);
					}
				}
				$row['items'] = $items;
			}
			if ( 'advit_message' === $key ) {
				$row['kicker'] = self::sanitize_field( $src['kicker'] ?? $def['kicker'], 'text', array( 'max_len' => 80 ) );
				$row['image_id'] = self::sanitize_field( $src['image_id'] ?? $def['image_id'], 'attachment_id' );
				$row['image_enabled'] = self::sanitize_field( $src['image_enabled'] ?? $def['image_enabled'], 'boolean' );
				$row['image_side'] = self::sanitize_field( $src['image_side'] ?? $def['image_side'], 'enum', array( 'choices' => array( 'left', 'right' ), 'default' => $def['image_side'] ) );
				$row['mobile_image_position'] = self::sanitize_field( $src['mobile_image_position'] ?? $def['mobile_image_position'], 'enum', array( 'choices' => array( 'top', 'bottom' ), 'default' => $def['mobile_image_position'] ) );
				$row['image_object_position'] = self::sanitize_field( $src['image_object_position'] ?? $def['image_object_position'], 'enum', array( 'choices' => array( 'center', 'top', 'bottom', 'left', 'right' ), 'default' => $def['image_object_position'] ) );
				$row['image_style'] = self::sanitize_field( $src['image_style'] ?? $def['image_style'], 'enum', array( 'choices' => array( 'none', 'frame', 'glow' ), 'default' => $def['image_style'] ) );
				$row['image_border_width'] = self::sanitize_field( $src['image_border_width'] ?? $def['image_border_width'], 'int_range', array( 'min' => 0, 'max' => 12 ) );
				$row['image_border_color'] = self::sanitize_field( $src['image_border_color'] ?? $def['image_border_color'], 'hex_color', array( 'default' => $def['image_border_color'] ) );
				$row['image_border_radius'] = self::sanitize_field( $src['image_border_radius'] ?? $def['image_border_radius'], 'int_range', array( 'min' => 0, 'max' => 60 ) );
				$row['section_background_color'] = self::sanitize_field( $src['section_background_color'] ?? $def['section_background_color'], 'hex_color', array( 'default' => $def['section_background_color'] ) );
				$row['panel_background_start'] = self::sanitize_field( $src['panel_background_start'] ?? $def['panel_background_start'], 'hex_color', array( 'default' => $def['panel_background_start'] ) );
				$row['panel_background_end'] = self::sanitize_field( $src['panel_background_end'] ?? $def['panel_background_end'], 'hex_color', array( 'default' => $def['panel_background_end'] ) );
				$row['message_text_color'] = self::sanitize_field( $src['message_text_color'] ?? $def['message_text_color'], 'hex_color', array( 'default' => $def['message_text_color'] ) );
				$row['message_kicker_color'] = self::sanitize_field( $src['message_kicker_color'] ?? $def['message_kicker_color'], 'hex_color', array( 'default' => $def['message_kicker_color'] ) );
				$row['message_text_size'] = self::sanitize_field( $src['message_text_size'] ?? $def['message_text_size'], 'int_range', array( 'min' => 14, 'max' => 28 ) );
				$row['message_font_family'] = self::sanitize_field( $src['message_font_family'] ?? $def['message_font_family'], 'enum', array( 'choices' => array( 'system-sans', 'geometric-sans', 'classic-serif' ), 'default' => $def['message_font_family'] ) );
				$row['button_background_color'] = self::sanitize_field( $src['button_background_color'] ?? $def['button_background_color'], 'hex_color', array( 'default' => $def['button_background_color'] ) );
				$row['button_text_color'] = self::sanitize_field( $src['button_text_color'] ?? $def['button_text_color'], 'hex_color', array( 'default' => $def['button_text_color'] ) );
				$row['button_text_size'] = self::sanitize_field( $src['button_text_size'] ?? $def['button_text_size'], 'int_range', array( 'min' => 12, 'max' => 24 ) );
			}
			if ( in_array( $key, array( 'classroom_online', 'custom_cards' ), true ) ) {
				$row['items'] = self::sanitize_home_card_items( $src['items'] ?? array(), 'custom_cards' === $key );
			}
			if ( 'faq' === $key ) {
				$items = array();
				if ( isset( $src['items'] ) && is_array( $src['items'] ) ) {
					foreach ( array_slice( $src['items'], 0, 25 ) as $index => $item ) {
						if ( ! is_array( $item ) ) {
							continue;
						}
						$question = self::sanitize_field( $item['question'] ?? '', 'text', array( 'max_len' => 220 ) );
						$answer   = self::sanitize_field( $item['answer'] ?? '', 'textarea', array( 'max_len' => 1200 ) );
						if ( '' === $question || '' === $answer ) {
							continue;
						}
						$items[] = array(
							'question' => $question,
							'answer'   => $answer,
							'order'    => self::sanitize_field( $item['order'] ?? ( $index + 1 ), 'int_range', array( 'min' => 1, 'max' => 100 ) ),
						);
					}
				}
				usort(
					$items,
					static function ( array $a, array $b ): int {
						return (int) $a['order'] <=> (int) $b['order'];
					}
				);
				$row['items'] = array_slice( $items, 0, 25 );
			}

			$clean[ $key ] = $row;
		}

		return $clean;
	}

	/**
	 * Sanitize exact text overrides for translated theme/plugin strings.
	 *
	 * @param mixed $raw Raw repeater rows.
	 * @return array<int, array<string, string>>
	 */
	public static function sanitize_template_text( mixed $raw ): array {
		if ( ! is_array( $raw ) ) {
			return array();
		}

		$items = array();
		$sources = array();
		foreach ( array_slice( $raw, 0, 200 ) as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}

			$source = self::sanitize_field( $item['source'] ?? '', 'text', array( 'max_len' => 500 ) );
			$replacement = self::sanitize_field( $item['replacement'] ?? '', 'text', array( 'max_len' => 500 ) );
			if ( '' === $source || '' === $replacement || $source === $replacement || isset( $sources[ $source ] ) ) {
				continue;
			}

			$sources[ $source ] = true;
			$items[] = array(
				'source'      => $source,
				'replacement' => $replacement,
			);
		}

		return $items;
	}

	/**
	 * Sanitize editable homepage cards.
	 *
	 * @param mixed $raw Raw repeater rows.
	 * @return array<int, array<string, mixed>>
	 */
	private static function sanitize_home_card_items( mixed $raw, bool $allow_video = false ): array {
		if ( ! is_array( $raw ) ) {
			return array();
		}

		$items = array();
		foreach ( array_slice( $raw, 0, 12 ) as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}

			$title = self::sanitize_field( $item['title'] ?? '', 'text', array( 'max_len' => 120 ) );
			if ( '' === $title ) {
				continue;
			}

			$media_type = $allow_video
				? self::sanitize_field( $item['media_type'] ?? 'image', 'enum', array( 'choices' => array( 'image', 'video' ), 'default' => 'image' ) )
				: 'image';
			$video_id = 'video' === $media_type ? self::sanitize_video_attachment_id( (int) ( $item['video_id'] ?? 0 ) ) : 0;
			if ( 'video' === $media_type && $video_id < 1 ) {
				$media_type = 'image';
			}

			$items[] = array(
				'tag'          => self::sanitize_field( $item['tag'] ?? '', 'text', array( 'max_len' => 80 ) ),
				'title'        => $title,
				'body'         => self::sanitize_field( $item['body'] ?? '', 'textarea', array( 'max_len' => 500 ) ),
				'image_id'     => self::sanitize_image_attachment_id( (int) ( $item['image_id'] ?? 0 ) ),
				'media_type'   => $media_type,
				'video_id'     => $video_id,
				'button_label' => self::sanitize_field( $item['button_label'] ?? '', 'text', array( 'max_len' => 60 ) ),
				'button_action' => self::sanitize_field( $item['button_action'] ?? 'link', 'enum', array( 'choices' => array( 'link', 'whatsapp' ), 'default' => 'link' ) ),
				'button_url'   => self::sanitize_field( $item['button_url'] ?? '', 'url' ),
			);
		}

		return $items;
	}

	/**
	 * Sanitize a single public page entry or full pages map.
	 *
	 * @param array<string, mixed> $raw Raw input keyed by page key.
	 * @return array<string, mixed>
	 */
	public static function sanitize_pages( array $raw ): array {
		$defaults = self::get_defaults()['pages'];
		$clean    = array();

		foreach ( $defaults as $page_key => $def ) {
			$src    = isset( $raw[ $page_key ] ) && is_array( $raw[ $page_key ] ) ? $raw[ $page_key ] : $def;
			$blocks = array();

			if ( isset( $src['blocks'] ) && is_array( $src['blocks'] ) ) {
				foreach ( $src['blocks'] as $block ) {
					if ( ! is_array( $block ) ) {
						continue;
					}
					$heading = self::sanitize_field( $block['heading'] ?? '', 'text', array( 'max_len' => 160 ) );
					$content = self::sanitize_field( $block['content'] ?? '', 'rich_text', array( 'max_len' => 6000 ) );
					if ( '' === $heading && '' === $content ) {
						continue;
					}
					$blocks[] = array(
						'heading'      => $heading,
						'content'      => $content,
						'image_id'     => self::sanitize_field( $block['image_id'] ?? 0, 'attachment_id' ),
						'button_label' => self::sanitize_field( $block['button_label'] ?? '', 'text', array( 'max_len' => 60 ) ),
						'button_url'   => self::sanitize_field( $block['button_url'] ?? '', 'url' ),
					);
				}
			}
			$gallery_defaults     = $def['achievement_gallery'] ?? array();
			$gallery_raw          = isset( $src['achievement_gallery'] ) && is_array( $src['achievement_gallery'] ) ? $src['achievement_gallery'] : array();
			$gallery_source       = array_merge( $gallery_defaults, $gallery_raw );
			$gallery_items_source = isset( $gallery_raw['items'] ) && is_array( $gallery_raw['items'] )
				? $gallery_raw['items']
				: ( ! empty( $gallery_raw['items_present'] ) ? array() : ( $gallery_defaults['items'] ?? array() ) );
			$gallery_source['items'] = $gallery_items_source;

			$clean_page = array(
				'title'           => self::sanitize_field( $src['title'] ?? $def['title'], 'text', array( 'max_len' => 160 ) ),
				'intro'           => self::sanitize_field( $src['intro'] ?? $def['intro'], 'textarea', array( 'max_len' => 600 ) ),
				'banner_id'       => self::sanitize_field( $src['banner_id'] ?? 0, 'attachment_id' ),
				'banner_video_id' => self::sanitize_field( $src['banner_video_id'] ?? 0, 'video_attachment_id' ),
				'banner_background_color' => self::sanitize_field( $src['banner_background_color'] ?? $def['banner_background_color'], 'hex_color', array( 'default' => $def['banner_background_color'] ) ),
				'banner_background_end_color' => self::sanitize_field( $src['banner_background_end_color'] ?? $def['banner_background_end_color'], 'hex_color', array( 'default' => $def['banner_background_end_color'] ) ),
				'banner_text_color' => self::sanitize_field( $src['banner_text_color'] ?? $def['banner_text_color'], 'hex_color', array( 'default' => $def['banner_text_color'] ) ),
				'banner_font_family' => self::sanitize_field(
					$src['banner_font_family'] ?? $def['banner_font_family'],
					'enum',
					array( 'choices' => array( 'system-sans', 'geometric-sans', 'classic-serif' ), 'default' => $def['banner_font_family'] )
				),
				'banner_title_size' => self::sanitize_field( $src['banner_title_size'] ?? $def['banner_title_size'], 'int_range', array( 'min' => 28, 'max' => 72 ) ),
				'banner_intro_enabled' => self::sanitize_field( $src['banner_intro_enabled'] ?? $def['banner_intro_enabled'], 'boolean' ),
				'banner_intro_size' => self::sanitize_field( $src['banner_intro_size'] ?? $def['banner_intro_size'], 'int_range', array( 'min' => 14, 'max' => 36 ) ),
				'banner_intro_text_color' => self::sanitize_field( $src['banner_intro_text_color'] ?? $def['banner_intro_text_color'], 'hex_color', array( 'default' => $def['banner_intro_text_color'] ) ),
				'banner_intro_font_family' => self::sanitize_field(
					$src['banner_intro_font_family'] ?? $def['banner_intro_font_family'],
					'enum',
					array( 'choices' => array( 'system-sans', 'geometric-sans', 'classic-serif' ), 'default' => $def['banner_intro_font_family'] )
				),
				'banner_effect' => self::sanitize_field(
					$src['banner_effect'] ?? $def['banner_effect'],
					'enum',
					array( 'choices' => array( 'none', 'glow', 'grid', 'scanlines' ), 'default' => $def['banner_effect'] )
				),
				'show_on_home'    => self::sanitize_field( $src['show_on_home'] ?? false, 'boolean' ),
				'home_card_icon'  => self::sanitize_field(
					$src['home_card_icon'] ?? 'book',
					'enum',
					array(
						'choices' => array( 'book', 'language', 'globe', 'compass', 'headphones', 'lightbulb' ),
						'default' => 'book',
					)
				),
				'blocks'          => array_slice( $blocks, 0, 20 ),
				'seo_title'       => self::sanitize_field( $src['seo_title'] ?? $def['seo_title'], 'text', array( 'max_len' => 160 ) ),
				'seo_description' => self::sanitize_field( $src['seo_description'] ?? $def['seo_description'], 'textarea', array( 'max_len' => 320 ) ),
			);
			if ( 'about' === $page_key ) {
				$clean_page['achievement_gallery'] = self::sanitize_achievement_gallery( $gallery_source, $gallery_defaults );
			}
			if ( in_array( $page_key, array( 'pte', 'ielts' ), true ) ) {
				$course_label = 'pte' === $page_key ? 'PTE' : 'IELTS';
				$clean_page['class_start_enabled'] = self::sanitize_field( $src['class_start_enabled'] ?? false, 'boolean' );
				$clean_page['class_start_title']   = self::sanitize_field( $src['class_start_title'] ?? sprintf( 'New %s class starts', $course_label ), 'text', array( 'max_len' => 160 ) );
				$clean_page['class_start_mode']    = self::sanitize_field( $src['class_start_mode'] ?? 'demo', 'enum', array( 'choices' => array( 'demo', 'online', 'physical', 'hybrid', 'other' ), 'default' => 'demo' ) );
				$clean_page['class_start_at']      = self::sanitize_field( $src['class_start_at'] ?? '', 'datetime' );
				$clean_page['class_start_repeat']  = self::sanitize_field( $src['class_start_repeat'] ?? 'none', 'enum', array( 'choices' => array( 'none', 'weekly' ), 'default' => 'none' ) );
				foreach ( array(
					'class_start_background_color' => '#fff4bd',
					'class_start_background_end_color' => '#f6c64e',
					'class_start_accent_color' => '#68460a',
					'class_start_text_color' => '#172844',
					'class_start_tile_background_color' => '#fff0f0',
					'class_start_tile_text_color' => '#c62828',
					'class_start_tile_label_color' => '#8e1b1b',
				) as $color_key => $default_color ) {
					$clean_page[ $color_key ] = self::sanitize_field( $src[ $color_key ] ?? $default_color, 'hex_color', array( 'default' => $default_color ) );
				}
				$clean_page['class_start_card_radius'] = self::sanitize_field( $src['class_start_card_radius'] ?? 18, 'int_range', array( 'min' => 10, 'max' => 32 ) );
			}
			$clean[ $page_key ] = $clean_page;
		}

		return $clean;
	}

	/**
	 * Sanitize the About page achievement gallery settings and media items.
	 *
	 * @param array<string, mixed> $raw      Raw gallery settings.
	 * @param array<string, mixed> $defaults Default gallery settings.
	 * @return array<string, mixed>
	 */
	private static function sanitize_achievement_gallery( array $raw, array $defaults ): array {
		$items       = array();
		$demo_images = array( 'none', 'demo-classroom.jpg', 'demo-ielts.jpg', 'demo-learning.jpg', 'demo-online.jpg', 'demo-pte.jpg', 'demo-guidance.jpg', 'demo-spoken.jpg' );
		$raw_items   = isset( $raw['items'] ) && is_array( $raw['items'] ) ? $raw['items'] : array();

		foreach ( $raw_items as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}
			$title = self::sanitize_field( $item['title'] ?? '', 'text', array( 'max_len' => 140 ) );
			$description = self::sanitize_field( $item['description'] ?? '', 'textarea', array( 'max_len' => 600 ) );
			if ( '' === $title && '' === $description ) {
				continue;
			}
			$items[] = array(
				'enabled' => self::sanitize_field( $item['enabled'] ?? true, 'boolean' ),
				'title' => $title,
				'description' => $description,
				'media_type' => self::sanitize_field( $item['media_type'] ?? 'image', 'enum', array( 'choices' => array( 'image', 'video' ), 'default' => 'image' ) ),
				'image_id' => self::sanitize_field( $item['image_id'] ?? 0, 'attachment_id' ),
				'video_id' => self::sanitize_field( $item['video_id'] ?? 0, 'video_attachment_id' ),
				'demo_image' => self::sanitize_field( $item['demo_image'] ?? 'none', 'enum', array( 'choices' => $demo_images, 'default' => 'none' ) ),
				'is_demo' => self::sanitize_field( $item['is_demo'] ?? false, 'boolean' ),
			);
			if ( count( $items ) >= 12 ) {
				break;
			}
		}

		return array(
			'enabled' => self::sanitize_field( $raw['enabled'] ?? $defaults['enabled'] ?? false, 'boolean' ),
			'title' => self::sanitize_field( $raw['title'] ?? $defaults['title'] ?? '', 'text', array( 'max_len' => 120 ) ),
			'intro' => self::sanitize_field( $raw['intro'] ?? $defaults['intro'] ?? '', 'textarea', array( 'max_len' => 500 ) ),
			'layout' => self::sanitize_field( $raw['layout'] ?? $defaults['layout'] ?? 'grid', 'enum', array( 'choices' => array( 'grid', 'slider' ), 'default' => 'grid' ) ),
			'columns' => self::sanitize_field( $raw['columns'] ?? $defaults['columns'] ?? 3, 'int_range', array( 'min' => 2, 'max' => 4 ) ),
			'card_style' => self::sanitize_field( $raw['card_style'] ?? $defaults['card_style'] ?? 'elevated', 'enum', array( 'choices' => array( 'elevated', 'bordered', 'minimal' ), 'default' => 'elevated' ) ),
			'background_color' => self::sanitize_field( $raw['background_color'] ?? $defaults['background_color'] ?? '#f6f8fc', 'hex_color', array( 'default' => '#f6f8fc' ) ),
			'card_background_color' => self::sanitize_field( $raw['card_background_color'] ?? $defaults['card_background_color'] ?? '#ffffff', 'hex_color', array( 'default' => '#ffffff' ) ),
			'accent_color' => self::sanitize_field( $raw['accent_color'] ?? $defaults['accent_color'] ?? '#956b00', 'hex_color', array( 'default' => '#956b00' ) ),
			'text_color' => self::sanitize_field( $raw['text_color'] ?? $defaults['text_color'] ?? '#0a1f44', 'hex_color', array( 'default' => '#0a1f44' ) ),
			'border_radius' => self::sanitize_field( $raw['border_radius'] ?? $defaults['border_radius'] ?? 20, 'int_range', array( 'min' => 8, 'max' => 32 ) ),
			'image_height' => self::sanitize_field( $raw['image_height'] ?? $defaults['image_height'] ?? 240, 'int_range', array( 'min' => 140, 'max' => 460 ) ),
			'autoplay_enabled' => self::sanitize_field( $raw['autoplay_enabled'] ?? $defaults['autoplay_enabled'] ?? false, 'boolean' ),
			'autoplay_seconds' => self::sanitize_field( $raw['autoplay_seconds'] ?? $defaults['autoplay_seconds'] ?? 5, 'int_range', array( 'min' => 3, 'max' => 30 ) ),
			'items' => $items,
		);
	}

	/**
	 * Sanitize country-specific calculator figures and checklist entries.
	 *
	 * @param array<string, mixed> $raw Raw tool settings.
	 * @return array<string, array<string, mixed>>
	 */
	public static function sanitize_study_tools( array $raw ): array {
		$defaults = self::get_study_tools_defaults();
		$clean    = array();
		foreach ( $defaults as $key => $def ) {
			$src = isset( $raw[ $key ] ) && is_array( $raw[ $key ] ) ? $raw[ $key ] : array();
			$source_url = self::sanitize_field( $src['source_url'] ?? '', 'url' );
			$source_parts = '' !== $source_url ? parse_url( $source_url ) : false;
			if ( ! is_array( $source_parts ) || 'https' !== strtolower( (string) ( $source_parts['scheme'] ?? '' ) ) || empty( $source_parts['host'] ) ) {
				$source_url = '';
			}
			$verified_date = self::sanitize_field( $src['verified_date'] ?? '', 'text', array( 'max_len' => 10 ) );
			if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $verified_date ) || ! checkdate( (int) substr( $verified_date, 5, 2 ), (int) substr( $verified_date, 8, 2 ), (int) substr( $verified_date, 0, 4 ) ) ) {
				$verified_date = '';
			}
			$raw_documents = $src['documents'] ?? array();
			if ( is_string( $raw_documents ) ) {
				$raw_documents = preg_split( '/\r\n|\r|\n/', $raw_documents ) ?: array();
			}
			$documents = array();
			if ( is_array( $raw_documents ) ) {
				foreach ( array_slice( $raw_documents, 0, 30 ) as $document ) {
					$document = self::sanitize_field( $document, 'text', array( 'max_len' => 160 ) );
					if ( '' !== $document ) {
						$documents[] = $document;
					}
				}
			}
			$clean[ $key ] = array(
				'name'                    => $def['name'],
				'currency'                => $def['currency'],
				'annual_living_funds'     => self::sanitize_field( $src['annual_living_funds'] ?? 0, 'float_range', array( 'min' => 0, 'max' => 1000000000 ) ),
				'annual_tuition_estimate' => self::sanitize_field( $src['annual_tuition_estimate'] ?? 0, 'float_range', array( 'min' => 0, 'max' => 1000000000 ) ),
				'additional_funds'        => self::sanitize_field( $src['additional_funds'] ?? 0, 'float_range', array( 'min' => 0, 'max' => 1000000000 ) ),
				'source_url'              => $source_url,
				'verified_date'           => $verified_date,
				'documents'               => $documents,
			);
		}
		return $clean;
	}

	/**
	 * Sanitize Contact & Social settings.
	 *
	 * @param array<string, mixed> $raw Raw input.
	 * @return array<string, mixed>
	 */
	public static function sanitize_contact( array $raw ): array {
		$defaults = self::get_defaults()['contact'];
		$phones = self::sanitize_number_list( $raw['phone_numbers'] ?? array( $raw['phone'] ?? $defaults['phone'] ) );
		$whatsapp_numbers = self::sanitize_number_list( $raw['whatsapp_numbers'] ?? array( $raw['whatsapp'] ?? $defaults['whatsapp'] ) );
		return array(
			'phone'         => $phones[0] ?? '',
			'phone_numbers' => $phones,
			'email'         => self::sanitize_field( $raw['email'] ?? $defaults['email'], 'email' ),
			'address'       => self::sanitize_field( $raw['address'] ?? $defaults['address'], 'text', array( 'max_len' => 240 ) ),
			'whatsapp'      => $whatsapp_numbers[0] ?? '',
			'whatsapp_numbers' => $whatsapp_numbers,
			'package_whatsapp' => ( self::sanitize_number_list( $raw['package_whatsapp'] ?? '' )[0] ?? '' ),
			'whatsapp_url'  => self::sanitize_field( $raw['whatsapp_url'] ?? '', 'url' ),
			'show_scroll_to_top' => ! empty( $raw['show_scroll_to_top'] ),
			'facebook'      => self::sanitize_field( $raw['facebook'] ?? '', 'url' ),
			'instagram'     => self::sanitize_field( $raw['instagram'] ?? '', 'url' ),
			'youtube'       => self::sanitize_field( $raw['youtube'] ?? '', 'url' ),
			'tiktok'        => self::sanitize_field( $raw['tiktok'] ?? '', 'url' ),
			'maps_url'      => self::sanitize_field( $raw['maps_url'] ?? '', 'url' ),
			'location_map_title' => self::sanitize_field( $raw['location_map_title'] ?? $defaults['location_map_title'], 'text', array( 'max_len' => 80 ) ),
			'location_video_title' => self::sanitize_field( $raw['location_video_title'] ?? $defaults['location_video_title'], 'text', array( 'max_len' => 80 ) ),
			'location_cards_gap' => self::sanitize_field( $raw['location_cards_gap'] ?? $defaults['location_cards_gap'], 'int_range', array( 'min' => 8, 'max' => 64 ) ),
			'location_card_padding' => self::sanitize_field( $raw['location_card_padding'] ?? $defaults['location_card_padding'], 'int_range', array( 'min' => 12, 'max' => 40 ) ),
			'location_video_id' => self::sanitize_video_attachment_id( (int) ( $raw['location_video_id'] ?? 0 ) ),
			'location_video_poster_id' => self::sanitize_image_attachment_id( (int) ( $raw['location_video_poster_id'] ?? 0 ) ),
			'opening_hours' => self::sanitize_field( $raw['opening_hours'] ?? $defaults['opening_hours'], 'text', array( 'max_len' => 180 ) ),
		);
	}

	/**
	 * Sanitize a repeatable list of contact numbers.
	 *
	 * @param mixed $raw Raw list of phone values.
	 * @return array<int, string>
	 */
	private static function sanitize_number_list( $raw ): array {
		if ( ! is_array( $raw ) ) {
			$raw = array( $raw );
		}
		$numbers = array();
		foreach ( $raw as $number ) {
			$clean = self::sanitize_field( $number, 'phone' );
			if ( '' !== $clean && ! in_array( $clean, $numbers, true ) ) {
				$numbers[] = $clean;
			}
		}
		return $numbers;
	}

	/**
	 * Sanitize Brand & Design settings.
	 *
	 * @param array<string, mixed> $raw Raw input.
	 * @return array<string, mixed>
	 */
	public static function sanitize_brand( array $raw ): array {
		$defaults     = self::get_defaults()['brand'];
		$font_choices = array( 'system-sans', 'geometric-sans', 'classic-serif' );
		$footer_links = array();
		$menu_item_styles = array();

		if ( isset( $raw['footer_links'] ) && is_array( $raw['footer_links'] ) ) {
			foreach ( $raw['footer_links'] as $link ) {
				if ( ! is_array( $link ) ) {
					continue;
				}
				$label = self::sanitize_field( $link['label'] ?? '', 'text', array( 'max_len' => 60 ) );
				$url   = self::sanitize_field( $link['url'] ?? '', 'url' );
				if ( '' !== $label && '' !== $url ) {
					$footer_links[] = array(
						'label' => $label,
						'url'   => $url,
					);
				}
			}
		}
		if ( isset( $raw['menu_item_styles'] ) && is_array( $raw['menu_item_styles'] ) ) {
			foreach ( array_slice( $raw['menu_item_styles'], 0, 100, true ) as $menu_item_id => $style ) {
				$menu_item_id = (int) $menu_item_id;
				if ( $menu_item_id <= 0 || ! is_array( $style ) || ! filter_var( $style['enabled'] ?? false, FILTER_VALIDATE_BOOLEAN ) ) {
					continue;
				}
				$menu_item_styles[ $menu_item_id ] = array(
					'enabled' => true,
					'text_color' => self::sanitize_field( $style['text_color'] ?? '', 'hex_color', array( 'default' => '#14223b' ) ),
					'background_color' => self::sanitize_field( $style['background_color'] ?? '', 'hex_color', array( 'default' => '#fffdf8' ) ),
					'hover_text_color' => self::sanitize_field( $style['hover_text_color'] ?? '', 'hex_color', array( 'default' => '#956b00' ) ),
					'hover_background_color' => self::sanitize_field( $style['hover_background_color'] ?? '', 'hex_color', array( 'default' => '#f3f6fb' ) ),
				);
			}
		}

		return array(
			'logo_id'      => self::sanitize_field( $raw['logo_id'] ?? 0, 'attachment_id' ),
			'favicon_id'   => self::sanitize_field( $raw['favicon_id'] ?? 0, 'attachment_id' ),
			'social_share_image_id' => self::sanitize_field( $raw['social_share_image_id'] ?? 0, 'attachment_id' ),
			'header_tagline' => self::sanitize_field( $raw['header_tagline'] ?? $defaults['header_tagline'], 'text', array( 'max_len' => 100 ) ),
			'google_client_id' => self::sanitize_field( $raw['google_client_id'] ?? $defaults['google_client_id'], 'text', array( 'max_len' => 255 ) ),
			'design_credit' => self::sanitize_field( $raw['design_credit'] ?? $defaults['design_credit'], 'text', array( 'max_len' => 160 ) ),
			'navy_color'   => self::sanitize_field( $raw['navy_color'] ?? $defaults['navy_color'], 'hex_color', array( 'default' => '#0a1f44' ) ),
			'accent_color' => self::sanitize_field( $raw['accent_color'] ?? $defaults['accent_color'], 'hex_color', array( 'default' => '#956b00' ) ),
			'header_background_color' => self::sanitize_field( $raw['header_background_color'] ?? $defaults['header_background_color'], 'hex_color', array( 'default' => $defaults['header_background_color'] ) ),
			'header_background_opacity' => self::sanitize_field( $raw['header_background_opacity'] ?? $defaults['header_background_opacity'], 'int_range', array( 'min' => 70, 'max' => 100 ) ),
			'header_height' => self::sanitize_field( $raw['header_height'] ?? $defaults['header_height'], 'int_range', array( 'min' => 64, 'max' => 120 ) ),
			'header_logo_height' => self::sanitize_field( $raw['header_logo_height'] ?? $defaults['header_logo_height'], 'int_range', array( 'min' => 32, 'max' => 80 ) ),
			'header_tagline_color' => self::sanitize_field( $raw['header_tagline_color'] ?? $defaults['header_tagline_color'], 'hex_color', array( 'default' => $defaults['header_tagline_color'] ) ),
			'header_tagline_font_size' => self::sanitize_field( $raw['header_tagline_font_size'] ?? $defaults['header_tagline_font_size'], 'int_range', array( 'min' => 10, 'max' => 18 ) ),
			'menu_text_color' => self::sanitize_field( $raw['menu_text_color'] ?? $defaults['menu_text_color'], 'hex_color', array( 'default' => $defaults['menu_text_color'] ) ),
			'menu_font_size' => self::sanitize_field( $raw['menu_font_size'] ?? $defaults['menu_font_size'], 'int_range', array( 'min' => 12, 'max' => 22 ) ),
			'menu_hover_text_color' => self::sanitize_field( $raw['menu_hover_text_color'] ?? $defaults['menu_hover_text_color'], 'hex_color', array( 'default' => $defaults['menu_hover_text_color'] ) ),
			'menu_item_background_color' => self::sanitize_field( $raw['menu_item_background_color'] ?? $defaults['menu_item_background_color'], 'hex_color', array( 'default' => $defaults['menu_item_background_color'] ) ),
			'menu_item_hover_background_color' => self::sanitize_field( $raw['menu_item_hover_background_color'] ?? $defaults['menu_item_hover_background_color'], 'hex_color', array( 'default' => $defaults['menu_item_hover_background_color'] ) ),
			'menu_item_gap' => self::sanitize_field( $raw['menu_item_gap'] ?? $defaults['menu_item_gap'], 'int_range', array( 'min' => 0, 'max' => 28 ) ),
			'menu_item_padding_x' => self::sanitize_field( $raw['menu_item_padding_x'] ?? $defaults['menu_item_padding_x'], 'int_range', array( 'min' => 0, 'max' => 24 ) ),
			'menu_item_padding_y' => self::sanitize_field( $raw['menu_item_padding_y'] ?? $defaults['menu_item_padding_y'], 'int_range', array( 'min' => 0, 'max' => 18 ) ),
			'menu_item_radius' => self::sanitize_field( $raw['menu_item_radius'] ?? $defaults['menu_item_radius'], 'int_range', array( 'min' => 0, 'max' => 32 ) ),
			'submenu_background_color' => self::sanitize_field( $raw['submenu_background_color'] ?? $defaults['submenu_background_color'], 'hex_color', array( 'default' => $defaults['submenu_background_color'] ) ),
			'submenu_text_color' => self::sanitize_field( $raw['submenu_text_color'] ?? $defaults['submenu_text_color'], 'hex_color', array( 'default' => $defaults['submenu_text_color'] ) ),
			'submenu_hover_text_color' => self::sanitize_field( $raw['submenu_hover_text_color'] ?? $defaults['submenu_hover_text_color'], 'hex_color', array( 'default' => $defaults['submenu_hover_text_color'] ) ),
			'submenu_hover_background_color' => self::sanitize_field( $raw['submenu_hover_background_color'] ?? $defaults['submenu_hover_background_color'], 'hex_color', array( 'default' => $defaults['submenu_hover_background_color'] ) ),
			'mobile_menu_background_color' => self::sanitize_field( $raw['mobile_menu_background_color'] ?? $defaults['mobile_menu_background_color'], 'hex_color', array( 'default' => $defaults['mobile_menu_background_color'] ) ),
			'mobile_menu_width' => self::sanitize_field( $raw['mobile_menu_width'] ?? $defaults['mobile_menu_width'], 'int_range', array( 'min' => 260, 'max' => 480 ) ),
			'menu_button_background_color' => self::sanitize_field( $raw['menu_button_background_color'] ?? $defaults['menu_button_background_color'], 'hex_color', array( 'default' => $defaults['menu_button_background_color'] ) ),
			'menu_button_text_color' => self::sanitize_field( $raw['menu_button_text_color'] ?? $defaults['menu_button_text_color'], 'hex_color', array( 'default' => $defaults['menu_button_text_color'] ) ),
			'menu_button_hover_background_color' => self::sanitize_field( $raw['menu_button_hover_background_color'] ?? $defaults['menu_button_hover_background_color'], 'hex_color', array( 'default' => $defaults['menu_button_hover_background_color'] ) ),
			'menu_button_hover_text_color' => self::sanitize_field( $raw['menu_button_hover_text_color'] ?? $defaults['menu_button_hover_text_color'], 'hex_color', array( 'default' => $defaults['menu_button_hover_text_color'] ) ),
			'menu_button_padding_x' => self::sanitize_field( $raw['menu_button_padding_x'] ?? $defaults['menu_button_padding_x'], 'int_range', array( 'min' => 4, 'max' => 28 ) ),
			'menu_button_padding_y' => self::sanitize_field( $raw['menu_button_padding_y'] ?? $defaults['menu_button_padding_y'], 'int_range', array( 'min' => 4, 'max' => 18 ) ),
			'menu_button_height' => self::sanitize_field( $raw['menu_button_height'] ?? $defaults['menu_button_height'], 'int_range', array( 'min' => 32, 'max' => 64 ) ),
			'menu_button_radius' => self::sanitize_field( $raw['menu_button_radius'] ?? $defaults['menu_button_radius'], 'int_range', array( 'min' => 0, 'max' => 32 ) ),
			'menu_item_styles' => $menu_item_styles,
			'portal_sidebar_color' => self::sanitize_field( $raw['portal_sidebar_color'] ?? $defaults['portal_sidebar_color'], 'hex_color', array( 'default' => $defaults['portal_sidebar_color'] ) ),
			'portal_background_color' => self::sanitize_field( $raw['portal_background_color'] ?? $defaults['portal_background_color'], 'hex_color', array( 'default' => $defaults['portal_background_color'] ) ),
			'portal_card_color' => self::sanitize_field( $raw['portal_card_color'] ?? $defaults['portal_card_color'], 'hex_color', array( 'default' => $defaults['portal_card_color'] ) ),
			'portal_accent_color' => self::sanitize_field( $raw['portal_accent_color'] ?? $defaults['portal_accent_color'], 'hex_color', array( 'default' => $defaults['portal_accent_color'] ) ),
			'portal_sidebar_width' => self::sanitize_field( $raw['portal_sidebar_width'] ?? $defaults['portal_sidebar_width'], 'int_range', array( 'min' => 220, 'max' => 300 ) ),
			'portal_card_radius' => self::sanitize_field( $raw['portal_card_radius'] ?? $defaults['portal_card_radius'], 'int_range', array( 'min' => 10, 'max' => 28 ) ),
			'portal_shadow_style' => self::sanitize_field( $raw['portal_shadow_style'] ?? $defaults['portal_shadow_style'], 'enum', array( 'choices' => array( 'soft', 'balanced', 'dramatic' ), 'default' => $defaults['portal_shadow_style'] ) ),
			'heading_font' => self::sanitize_field( $raw['heading_font'] ?? $defaults['heading_font'], 'enum', array( 'choices' => $font_choices, 'default' => 'system-sans' ) ),
			'body_font'    => self::sanitize_field( $raw['body_font'] ?? $defaults['body_font'], 'enum', array( 'choices' => $font_choices, 'default' => 'system-sans' ) ),
			'button_style' => self::sanitize_field( $raw['button_style'] ?? $defaults['button_style'], 'enum', array( 'choices' => array( 'rounded', 'pill', 'square' ), 'default' => 'rounded' ) ),
			'header_style' => self::sanitize_field( $raw['header_style'] ?? $defaults['header_style'], 'enum', array( 'choices' => array( 'sticky', 'static' ), 'default' => 'sticky' ) ),
			'footer_text'  => self::sanitize_field( $raw['footer_text'] ?? $defaults['footer_text'], 'text', array( 'max_len' => 260 ) ),
			'footer_links' => array_slice( $footer_links, 0, 12 ),
		);
	}

	/**
	 * Sanitize Menus & Footer columns.
	 *
	 * @param array<string, mixed> $raw Raw input.
	 * @return array<string, mixed>
	 */
	public static function sanitize_menus_footer( array $raw ): array {
		$columns = array();
		if ( isset( $raw['columns'] ) && is_array( $raw['columns'] ) ) {
			foreach ( $raw['columns'] as $col ) {
				if ( ! is_array( $col ) ) {
					continue;
				}
				$title = self::sanitize_field( $col['title'] ?? '', 'text', array( 'max_len' => 60 ) );
				$links = array();
				if ( isset( $col['links'] ) && is_array( $col['links'] ) ) {
					foreach ( $col['links'] as $lnk ) {
						if ( ! is_array( $lnk ) ) {
							continue;
						}
						$label = self::sanitize_field( $lnk['label'] ?? '', 'text', array( 'max_len' => 60 ) );
						$url   = self::sanitize_field( $lnk['url'] ?? '', 'url' );
						if ( '' !== $label && '' !== $url ) {
							$links[] = array(
								'label' => $label,
								'url'   => $url,
							);
						}
					}
				}
				if ( '' !== $title || ! empty( $links ) ) {
					$columns[] = array(
						'title' => $title,
						'links' => array_slice( $links, 0, 10 ),
					);
				}
			}
		}

		return array(
			'columns' => array_slice( $columns, 0, 4 ),
		);
	}

	/**
	 * Validate an imported JSON payload strictly against the schema (rejects unknown top-level keys).
	 *
	 * @param string $json_string Raw JSON string.
	 * @return array<string, mixed>|WP_Error Sanitized settings or WP_Error on invalid structure/keys.
	 */
	public static function validate_import_json( string $json_string ): array|WP_Error {
		$decoded = json_decode( $json_string, true );
		if ( JSON_ERROR_NONE !== json_last_error() || ! is_array( $decoded ) ) {
			return new WP_Error( 'advit_invalid_json', __( 'The uploaded JSON file could not be parsed.', 'advit-ems' ) );
		}

		$defaults     = self::get_defaults();
		$allowed_keys = array_keys( $defaults );
		foreach ( array_keys( $decoded ) as $top_key ) {
			if ( ! in_array( $top_key, $allowed_keys, true ) ) {
				return new WP_Error(
					'advit_unknown_key',
					sprintf(
						/* translators: %s: unknown key name */
						__( 'Import rejected: unknown schema key "%s".', 'advit-ems' ),
						sanitize_text_field( (string) $top_key )
					)
				);
			}
		}

		$errors = array();
		$result = $defaults;

		if ( isset( $decoded['announcements'] ) && is_array( $decoded['announcements'] ) ) {
			$result['announcements'] = self::sanitize_announcements( $decoded['announcements'], $errors );
		}
		if ( isset( $decoded['hero'] ) && is_array( $decoded['hero'] ) ) {
			$allowed_hero = array_keys( $defaults['hero'] );
			foreach ( array_keys( $decoded['hero'] ) as $hk ) {
				if ( ! in_array( $hk, $allowed_hero, true ) ) {
					return new WP_Error( 'advit_unknown_key', sprintf( __( 'Import rejected: unknown hero key "%s".', 'advit-ems' ), sanitize_text_field( (string) $hk ) ) );
				}
			}
			$result['hero'] = self::sanitize_hero( $decoded['hero'] );
		}
		if ( isset( $decoded['home_sections'] ) && is_array( $decoded['home_sections'] ) ) {
			$allowed_sec = array_keys( $defaults['home_sections'] );
			foreach ( array_keys( $decoded['home_sections'] ) as $sk ) {
				if ( ! in_array( $sk, $allowed_sec, true ) ) {
					return new WP_Error( 'advit_unknown_key', sprintf( __( 'Import rejected: unknown home section "%s".', 'advit-ems' ), sanitize_text_field( (string) $sk ) ) );
				}
			}
			$result['home_sections'] = self::sanitize_home_sections( $decoded['home_sections'] );
		}
		if ( isset( $decoded['template_text'] ) && is_array( $decoded['template_text'] ) ) {
			$result['template_text'] = array(
				'items' => self::sanitize_template_text( $decoded['template_text']['items'] ?? array() ),
			);
		}
		if ( isset( $decoded['pages'] ) && is_array( $decoded['pages'] ) ) {
			$allowed_pages = array_keys( $defaults['pages'] );
			foreach ( array_keys( $decoded['pages'] ) as $pk ) {
				if ( ! in_array( $pk, $allowed_pages, true ) ) {
					return new WP_Error( 'advit_unknown_key', sprintf( __( 'Import rejected: unknown page key "%s".', 'advit-ems' ), sanitize_text_field( (string) $pk ) ) );
				}
			}
			$result['pages'] = self::sanitize_pages( $decoded['pages'] );
		}
		if ( isset( $decoded['study_tools'] ) && is_array( $decoded['study_tools'] ) ) {
			$result['study_tools'] = self::sanitize_study_tools( $decoded['study_tools'] );
		}
		if ( isset( $decoded['contact'] ) && is_array( $decoded['contact'] ) ) {
			$allowed_contact = array_keys( $defaults['contact'] );
			foreach ( array_keys( $decoded['contact'] ) as $ck ) {
				if ( ! in_array( $ck, $allowed_contact, true ) ) {
					return new WP_Error( 'advit_unknown_key', sprintf( __( 'Import rejected: unknown contact key "%s".', 'advit-ems' ), sanitize_text_field( (string) $ck ) ) );
				}
			}
			$result['contact'] = self::sanitize_contact( $decoded['contact'] );
		}
		if ( isset( $decoded['brand'] ) && is_array( $decoded['brand'] ) ) {
			$allowed_brand = array_keys( $defaults['brand'] );
			foreach ( array_keys( $decoded['brand'] ) as $bk ) {
				if ( ! in_array( $bk, $allowed_brand, true ) ) {
					return new WP_Error( 'advit_unknown_key', sprintf( __( 'Import rejected: unknown brand key "%s".', 'advit-ems' ), sanitize_text_field( (string) $bk ) ) );
				}
			}
			$result['brand'] = self::sanitize_brand( $decoded['brand'] );
		}
		if ( isset( $decoded['menus_footer'] ) && is_array( $decoded['menus_footer'] ) ) {
			$allowed_mf = array_keys( $defaults['menus_footer'] );
			foreach ( array_keys( $decoded['menus_footer'] ) as $mk ) {
				if ( ! in_array( $mk, $allowed_mf, true ) ) {
					return new WP_Error( 'advit_unknown_key', sprintf( __( 'Import rejected: unknown menus_footer key "%s".', 'advit-ems' ), sanitize_text_field( (string) $mk ) ) );
				}
			}
			$result['menus_footer'] = self::sanitize_menus_footer( $decoded['menus_footer'] );
		}

		$result['schema_version'] = self::SCHEMA_VERSION;
		return $result;
	}
}
