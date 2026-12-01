<?php
/**
 * Optional, repeat-safe demo content importer for ADVIT EMS.
 *
 * @package Advit_EMS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Advit_Demo_Importer {

	public const IMPORT_OPTION = 'advit_demo_imported';

	public static function init(): void {
		add_action( 'admin_post_advit_import_demo', array( __CLASS__, 'handle_import' ) );
	}

	public static function handle_import(): void {
		if ( ! current_user_can( 'manage_options' ) && ! advit_user_can( 'settings', 'add' ) ) {
			wp_die( esc_html__( 'Forbidden', 'advit-ems' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'advit_import_demo' );

		$counts = self::import_demo();
		update_option( self::IMPORT_OPTION, '1', false );
		set_transient( 'advit_demo_import_notice', $counts, 30 );
		wp_safe_redirect( add_query_arg( 'advit_demo_imported', '1', admin_url( 'admin.php?page=advit-ems' ) ) );
		exit;
	}

	public static function import_demo(): array {
		$pages = array(
			'home'                 => '',
			'about-us'             => 'templates/template-about.php',
			'courses'              => 'templates/template-course-packages.php',
			'ielts-preparation'    => 'templates/template-course-ielts.php',
			'pte-preparation'      => 'templates/template-course-pte.php',
			'duolingo-preparation' => 'templates/template-course-duolingo.php',
			'education-consulting' => 'templates/template-about.php',
			'other-courses'        => 'templates/template-course-other.php',
			'australia-pr-guidance' => 'templates/template-australia-pr.php',
			'canada-pr-guidance'    => 'templates/template-canada-pr.php',
			'our-teachers'         => 'templates/template-teachers.php',
			'success-stories'      => 'templates/template-success-stories.php',
			'testimonials'         => 'templates/template-testimonials.php',
			'free-mock-tests'      => 'templates/template-mock-tests.php',
			'ielts-band-estimator' => 'templates/template-ielts-band-estimator.php',
			'ielts-to-pte-calculator' => 'templates/template-ielts-pte-calculator.php',
			'blog-news'            => 'home.php',
			'contact-us'           => 'templates/template-contact.php',
			'online-admission'     => 'templates/template-online-admission.php',
			'classroom-batches'    => '',
			'online-batches'       => '',
			'book-consultation'    => 'templates/template-booking.php',
			'student-login'        => 'templates/template-student-login.php',
			'portal-access-request'=> 'templates/template-portal-access.php',
			'portals'              => 'templates/template-portals.php',
			'admin-login' => '',
			'account-login' => '',
			'staff-login' => '',
			'reception-login' => '',
			'privacy-policy'       => 'templates/template-legal.php',
			'terms-and-conditions' => 'templates/template-legal.php',
			'role-dashboard'       => '',
			'student-dashboard'    => '',
		);

		$titles = array(
			'home' => 'Home',
			'about-us' => 'About Us',
			'courses' => 'Courses',
			'ielts-preparation' => 'IELTS Preparation',
			'pte-preparation' => 'PTE Preparation',
			'duolingo-preparation' => 'Duolingo English Test Preparation',
			'education-consulting' => 'Education Consulting',
			'other-courses' => 'Other Courses',
			'australia-pr-guidance' => 'Australia PR Guidance',
			'canada-pr-guidance' => 'Canada PR Guidance',
			'our-teachers' => 'Our Teachers',
			'success-stories' => 'Success Stories',
			'testimonials' => 'Student Testimonials',
			'free-mock-tests'      => 'PTE & IELTS Mock Tests',
			'ielts-band-estimator' => 'IELTS Band Estimator',
			'ielts-to-pte-calculator' => 'IELTS to PTE Calculator',
			'blog-news' => 'Blog',
			'contact-us' => 'Contact Us',
			'online-admission' => 'Online Admission',
			'classroom-batches' => 'Join Classroom Batch',
			'online-batches' => 'Join Online Batch',
			'book-consultation' => 'Book a Consultation',
			'student-login' => 'Student Login',
			'portal-access-request' => 'Portal Access Request',
			'portals' => 'ADVIT Portals',
			'admin-login' => 'Admin Login',
			'account-login' => 'Accounts Login',
			'staff-login' => 'Staff Login',
			'reception-login' => 'Reception Login',
			'privacy-policy' => 'Privacy Policy',
			'terms-and-conditions' => 'Terms and Conditions',
			'role-dashboard' => 'My ADVIT Dashboard',
			'student-dashboard' => 'Student Dashboard',
		);

		$page_count = 0;
		foreach ( $pages as $slug => $template ) {
			$existing = get_page_by_path( $slug );
			$shortcode = self::page_shortcode( $slug );
			$shortcode_tag = '' !== $shortcode ? ( 'advit_portal_dashboard' === $shortcode ? 'advit_portal_dashboard' : ( false !== strpos( $shortcode, 'advit_class_enrollment' ) ? 'advit_class_enrollment' : 'advit_portal_login' ) ) : '';
			if ( $existing ) {
				update_post_meta( $existing->ID, '_wp_page_template', $template );
				if ( '' !== $shortcode && ! has_shortcode( $existing->post_content, $shortcode_tag ) ) {
					wp_update_post( array( 'ID' => $existing->ID, 'post_content' => $shortcode ) );
				}
				continue;
			}
			$id = wp_insert_post(
				array(
					'post_title'   => $titles[ $slug ],
					'post_name'    => $slug,
					'post_status'  => 'publish',
					'post_type'    => 'page',
					'post_content' => '' !== $shortcode ? $shortcode : '<p>Welcome to ADVIT Global Education in Sahkhamul, Kathmandu. This starter content can be customized from the WordPress page editor and ADVIT Website Manager.</p>',
				),
				true
			);
			if ( ! is_wp_error( $id ) ) {
				update_post_meta( $id, '_wp_page_template', $template );
				++$page_count;
			}
		}

		$home = get_page_by_path( 'home' );
		$blog = get_page_by_path( 'blog-news' );
		if ( $home ) {
			update_option( 'show_on_front', 'page' );
			update_option( 'page_on_front', $home->ID );
		}
		if ( $blog ) {
			update_option( 'page_for_posts', $blog->ID );
		}

		$page_count += self::ensure_demo_posts();
		$page_count += self::ensure_demo_course_packages();
		self::ensure_demo_database_rows();
		self::ensure_demo_class_schedules();
		self::ensure_demo_booking_events();
		self::ensure_demo_website_settings();
		self::ensure_demo_tests();
		self::ensure_primary_menu();

		advit_audit( 'demo_content_imported', 'settings', 0, array( 'pages_and_posts' => $page_count ) );

		return array(
			'pages' => $page_count,
			'teachers' => 3,
			'testimonials' => 3,
			'students' => 4,
			'articles' => 6,
		);
	}

	private static function page_shortcode( string $slug ): string {
		if ( 'classroom-batches' === $slug ) {
			return '[advit_class_enrollment mode="classroom"]';
		}
		if ( 'online-batches' === $slug ) {
			return '[advit_class_enrollment mode="online"]';
		}
		if ( in_array( $slug, array( 'role-dashboard', 'student-dashboard' ), true ) ) {
			return '[advit_portal_dashboard]';
		}
		$portal_pages = array(
			'admin-login' => 'admin',
			'account-login' => 'account',
			'staff-login' => 'staff',
			'reception-login' => 'reception',
		);
		return isset( $portal_pages[ $slug ] ) ? sprintf( '[advit_portal_login portal="%s"]', $portal_pages[ $slug ] ) : '';
	}

	private static function ensure_demo_posts(): int {
		$created = 0;

		$testimonials = array(
			array( 'Demo IELTS Learner 01', 'IELTS Academic', 'Sample only'),
			array( 'Demo PTE Learner 02', 'PTE Academic', 'Sample only'),
			array( 'Demo IELTS General Learner 03', 'IELTS General', 'Sample only'),
			array( 'Demo PTE Learner 04', 'PTE Academic', 'Sample only'),
		);
		$demo_media = self::ensure_demo_media();
		$avatar_index = 1;
		foreach ( $testimonials as $testimonial ) {
			$existing_id = self::find_post_id_by_title( $testimonial[0], 'advit_testimonial' );
			$id = $existing_id ? $existing_id : wp_insert_post(
				array(
					'post_type' => 'advit_testimonial',
					'post_status' => 'publish',
					'post_title' => $testimonial[0],
					'post_content' => 'DEMO SAMPLE ONLY — illustrative layout content, not a real student quote or result. Replace it with a verified review only after receiving permission.',
				),
				true
			);
			if ( is_wp_error( $id ) ) {
				error_log( 'ADVIT demo testimonial import failed: ' . $id->get_error_message() );
				continue;
			}
			if ( 'publish' !== get_post_status( $id ) ) {
				wp_update_post( array( 'ID' => $id, 'post_status' => 'publish' ) );
			}
			update_post_meta( $id, '_advit_testimonial_course', $testimonial[1] );
			update_post_meta( $id, '_advit_testimonial_score', $testimonial[2] );
			update_post_meta( $id, '_advit_testimonial_country', 'Demo only' );
			update_post_meta( $id, '_advit_testimonial_demo', '1' );
			update_post_meta( $id, '_advit_testimonial_public_consent', '0' );
			update_post_meta( $id, '_advit_testimonial_score_verified', '0' );
			$avatar_key = sprintf( 'demo-avatar-%02d', $avatar_index );
			if ( ! has_post_thumbnail( $id ) && ! empty( $demo_media[ $avatar_key ] ) ) {
				set_post_thumbnail( $id, (int) $demo_media[ $avatar_key ] );
			}
			++$avatar_index;
			if ( ! $existing_id ) {
				++$created;
			}
		}

		$created += self::ensure_demo_showcase_profiles();
		$created += self::ensure_demo_articles();
		$created += self::ensure_demo_learning_posts();
		$created += self::ensure_demo_stories();
		return $created;
	}

	private static function ensure_demo_course_packages(): int {
		$packages = array(
			array( 'PTE Foundation — Demo Package', 'pte', '8 weeks', 'Confirm class mode and timetable', 'Foundation', "Four-skill orientation\nGuided speaking and writing practice\nWeekly progress review\nSet actual class days and price before publishing" ),
			array( 'PTE Intensive — Demo Package', 'pte', '4 weeks', 'Confirm class mode and timetable', 'Popular', "Focused speaking and writing drills\nTimed reading and listening practice\nMock-test review\nSet actual class days and price before publishing" ),
			array( 'PTE Fast-Track — Demo Package', 'pte', '2 weeks', 'Confirm class mode and timetable', 'Fast-track', "Exam-format revision\nTargeted practice sessions\nFinal readiness checklist\nSet actual class days and price before publishing" ),
			array( 'PTE Crack Course — Demo Package', 'pte', 'Schedule on request', 'Confirm class mode and timetable', 'PTE CRACK COURSE', "Four-skill study plan\nGuided timed practice\nFeedback and progress review\nConfirm actual schedule and package details before publishing" ),
			array( 'PTE One-to-One Course — Demo Package', 'pte', 'Schedule on request', 'Confirm class mode and timetable', 'ONE-TO-ONE', "Individual learning goals\nPersonalized practice plan\nTrainer feedback sessions\nConfirm actual schedule and package details before publishing" ),
			array( 'Loksewa Preparation — Demo Program', 'other', 'Set by admin', 'Online coaching / edit delivery mode', 'DEMO — CUSTOM PROGRAM', "Sample Loksewa preparation listing\nEdit subjects, schedule and delivery mode\nUpload an approved program image\nSet the actual fee and contact details before publishing" ),
		);
		$created = 0;
		foreach ( $packages as $package ) {
			$existing_id = self::find_post_id_by_title( $package[0], 'advit_course_package' );
			if ( $existing_id ) {
				if ( ! has_post_thumbnail( $existing_id ) ) {
					$media = self::ensure_demo_media();
					if ( ! empty( $media['pte'] ) ) {
						set_post_thumbnail( $existing_id, (int) $media['pte'] );
					}
				}
				continue;
			}
			$post_id = wp_insert_post(
				array(
					'post_type' => 'advit_course_package',
					'post_status' => 'publish',
					'post_title' => $package[0],
					'post_excerpt' => 'DEMO PACKAGE — sample outline only. Confirm all details and fees before publishing.',
					'post_content' => '<p>Sample PTE coaching outline for the ADVIT website demo. Edit the duration, class mode, timetable, package features and fee in the Course Package editor before advertising this package.</p>',
				),
				true
			);
			if ( is_wp_error( $post_id ) ) {
				error_log( 'ADVIT demo package import failed: ' . $post_id->get_error_message() );
				continue;
			}
			update_post_meta( $post_id, '_advit_package_course', $package[1] );
			update_post_meta( $post_id, '_advit_package_duration', $package[2] );
			update_post_meta( $post_id, '_advit_package_mode', $package[3] );
			update_post_meta( $post_id, '_advit_package_fee', '' );
			update_post_meta( $post_id, '_advit_package_badge', $package[4] );
			update_post_meta( $post_id, '_advit_package_features', $package[5] );
			update_post_meta( $post_id, '_advit_package_cta_label', 'Ask about this package' );
			$media = self::ensure_demo_media();
			if ( ! empty( $media['pte'] ) ) {
				set_post_thumbnail( $post_id, (int) $media['pte'] );
			}
			++$created;
		}
		return $created;
	}

	private static function ensure_demo_stories(): int {
		$stories = array(
			array( 'Sample IELTS preparation journey', 'A demo story about consistent weekly practice, teacher feedback and setting a realistic study schedule. Replace this sample with a verified ADVIT student story only after receiving permission.' ),
			array( 'Sample PTE study routine', 'A demo story about building a focused speaking and listening routine. This is illustrative content, not a real student result or score.' ),
			array( 'Sample Loksewa preparation journey', 'A demo story about planning online preparation for a competitive examination. This is illustrative content, not a real learner story.' ),
		);
		$created = 0;
		foreach ( $stories as $story ) {
			$existing_id = self::find_post_id_by_title( $story[0], 'advit_story' );
			if ( $existing_id ) {
				if ( 'publish' !== get_post_status( $existing_id ) ) {
					wp_update_post( array( 'ID' => $existing_id, 'post_status' => 'publish' ) );
				}
				update_post_meta( $existing_id, '_advit_story_demo', '1' );
				continue;
			}
			$id = wp_insert_post(
				array(
					'post_type' => 'advit_story',
					'post_status' => 'publish',
					'post_title' => $story[0],
					'post_content' => '<p>' . esc_html( $story[1] ) . '</p>',
				),
				true
			);
			if ( ! is_wp_error( $id ) ) {
				update_post_meta( $id, '_advit_story_demo', '1' );
				++$created;
			}
		}
		return $created;
	}

	private static function ensure_demo_articles(): int {
		$demo_media = self::ensure_demo_media();
		$articles = array(
			array( 'IELTS Academic vs General Training: Choose the Right Test', 'ielts-preparation', 'ielts', '<p>IELTS Academic is commonly used for university applications. IELTS General Training is often used for migration and work pathways. Always check the requirements of your target institution or authority before booking a test.</p><h2>Compare the reading and writing tasks</h2><p>Listening and Speaking are broadly similar. Reading and Writing tasks differ, so choose a preparation plan that matches your intended test.</p><p><strong>Demo article:</strong> Confirm current requirements with the official test provider.</p>' ),
			array( 'A practical four-week IELTS study plan', 'ielts-preparation', 'ielts', '<p>Start with a diagnostic practice test, then plan focused practice across Listening, Reading, Writing and Speaking. Keep a weekly error log and review it with a qualified teacher.</p><h2>Build a repeatable routine</h2><p>Use timed sections, review why an answer was wrong, and schedule at least one full practice test before your exam.</p><p><strong>Demo article:</strong> Practice estimates are not official scores.</p>' ),
			array( 'PTE Academic: a section-by-section preparation guide', 'pte-preparation', 'pte', '<p>Learn the task formats, practise speaking clearly into a microphone and build a consistent note-taking method. Allow time to become comfortable with the computer-based test interface.</p><h2>Track accuracy and fluency</h2><p>Review practice sessions and focus on one improvement target at a time. Use current official test guidance for registration and score requirements.</p><p><strong>Demo article:</strong> This sample guide is educational content, not an official PTE score prediction.</p>' ),
			array( 'Duolingo English Test: A practical preparation plan', 'duolingo-preparation', 'duolingo', '<p>Get familiar with the Duolingo English Test format and practise speaking, writing, listening and reading skills in short sessions. Keep your preparation aligned with current official guidance.</p><h2>Prepare your study plan</h2><p>Use timed practice, review areas for improvement and confirm your target institution accepts the test before booking.</p><p><strong>Demo article:</strong> This sample is not an official test or score estimate.</p>' ),
			array( 'How to improve IELTS listening accuracy', 'ielts-preparation', 'ielts', '<p>Read the question before the recording begins, predict the type of information required and listen for paraphrases. After each practice, replay the audio and identify the exact point where your attention shifted.</p><h2>Review with purpose</h2><p>Keep a vocabulary list for numbers, dates and common distractors. Practise under timed conditions as your accuracy improves.</p>' ),
			array( 'PTE speaking: microphone and pacing practice', 'pte-preparation', 'pte', '<p>Use a quiet room and test your microphone level. Speak at a natural, steady pace, finish each task within the allowed time and avoid restarting sentences unnecessarily.</p><h2>Simple daily drills</h2><p>Record a short response, listen back for clarity, and repeat once with one specific improvement in mind.</p>' ),
			array( 'A practical plan for online Loksewa preparation', 'other-courses', 'pte', '<p>Start by reviewing the official Loksewa syllabus and build a weekly study plan around its subjects. Use timed practice, track topics that need more attention, and confirm coaching format and schedule with the provider.</p><h2>Keep your preparation organized</h2><p>This is demo content. Check the current official exam notice and syllabus before registering.</p>' ),
		);
		$created = 0;
		foreach ( $articles as $article ) {
			if ( self::post_exists_by_title( $article[0], 'post' ) ) {
				continue;
			}
			$id = wp_insert_post(
				array(
					'post_type' => 'post',
					'post_status' => 'publish',
					'post_title' => $article[0],
					'post_content' => $article[3],
					'post_excerpt' => wp_strip_all_tags( $article[3] ),
					'post_category' => array( self::ensure_category( $article[1] ) ),
				),
				true
			);
			if ( ! is_wp_error( $id ) ) {
				if ( ! empty( $demo_media[ $article[2] ] ) ) {
					set_post_thumbnail( $id, (int) $demo_media[ $article[2] ] );
				}
				++$created;
			}
		}
		return $created;
	}

	private static function ensure_demo_media(): array {
		$files = array(
			'ielts' => 'demo-ielts.jpg',
			'pte' => 'demo-pte.jpg',
			'spoken' => 'demo-spoken.jpg',
			'hero' => 'demo-hero.png',
			'demo-avatar-01' => 'demo-avatar-01.jpg',
			'demo-avatar-02' => 'demo-avatar-02.jpg',
			'demo-avatar-03' => 'demo-avatar-03.jpg',
		);
		$media = array();
		foreach ( $files as $key => $filename ) {
			$existing = get_posts(
				array(
					'post_type' => 'attachment',
					'post_status' => 'inherit',
					'meta_key' => '_advit_demo_media_key',
					'meta_value' => $key,
					'fields' => 'ids',
					'numberposts' => 1,
				)
			);
			if ( ! empty( $existing ) ) {
				$media[ $key ] = (int) $existing[0];
				continue;
			}
			$path = ADVIT_EMS_DIR . 'assets/demo/' . $filename;
			if ( ! is_readable( $path ) ) {
				error_log( 'ADVIT demo artwork missing: ' . $filename );
				continue;
			}
			$contents = file_get_contents( $path );
			if ( false === $contents ) {
				error_log( 'ADVIT demo artwork could not be read: ' . $filename );
				continue;
			}
			$upload = wp_upload_bits( $filename, null, $contents );
			if ( ! empty( $upload['error'] ) ) {
				error_log( 'ADVIT demo artwork upload failed: ' . sanitize_text_field( $upload['error'] ) );
				continue;
			}
			$attachment_id = wp_insert_attachment(
				array(
					'post_mime_type' => wp_check_filetype( $filename )['type'] ?: 'image/jpeg',
					'post_title' => 'ADVIT Demo ' . strtoupper( $key ) . ' Artwork',
					'post_content' => '',
					'post_status' => 'inherit',
				),
				$upload['file']
			);
			if ( is_wp_error( $attachment_id ) || ! $attachment_id ) {
				error_log( 'ADVIT demo artwork attachment failed: ' . ( is_wp_error( $attachment_id ) ? $attachment_id->get_error_message() : 'No attachment ID returned.' ) );
				continue;
			}
			require_once ABSPATH . 'wp-admin/includes/image.php';
			wp_update_attachment_metadata( $attachment_id, wp_generate_attachment_metadata( $attachment_id, $upload['file'] ) );
			update_post_meta( $attachment_id, '_advit_demo_media_key', $key );
			$media[ $key ] = (int) $attachment_id;
		}
		return $media;
	}

	private static function ensure_demo_showcase_profiles(): int {
		$media = self::ensure_demo_media();
		$created = 0;
		for ( $index = 1; $index <= 3; ++$index ) {
			$avatar_key = sprintf( 'demo-avatar-%02d', $index );
			$teacher_title = sprintf( 'PTE Teacher Demo Profile %02d', $index );
			if ( ! self::find_post_id_by_title( $teacher_title, 'advit_teacher' ) ) {
				$teacher_id = wp_insert_post(
					array(
						'post_type' => 'advit_teacher',
						'post_status' => 'publish',
						'post_title' => $teacher_title,
						'post_content' => 'DEMO PROFILE ONLY — replace this sample with verified instructor details before publishing a real profile.',
					),
					true
				);
				if ( is_wp_error( $teacher_id ) ) {
					error_log( 'ADVIT demo teacher import failed: ' . $teacher_id->get_error_message() );
				} else {
					update_post_meta( $teacher_id, '_advit_teacher_role', 'Demo PTE Instructor' );
					update_post_meta( $teacher_id, '_advit_teacher_specialty', 'PTE Academic' );
					update_post_meta( $teacher_id, '_advit_teacher_demo', '1' );
					if ( ! empty( $media[ $avatar_key ] ) ) {
						set_post_thumbnail( $teacher_id, (int) $media[ $avatar_key ] );
					}
					++$created;
				}
			}

			if ( $index > 2 ) {
				continue;
			}
			$result_title = sprintf( 'PTE Wall of Fame Demo Profile %02d', $index );
			$result_id = self::find_post_id_by_title( $result_title, 'advit_testimonial' );
			if ( ! $result_id ) {
				$result_id = wp_insert_post(
					array(
						'post_type' => 'advit_testimonial',
						'post_status' => 'publish',
						'post_title' => $result_title,
						'post_content' => 'DEMO SAMPLE ONLY — this fictional score is for layout preview and is not a real student result. Replace it only with a verified PTE result and the student’s permission.',
					),
					true
				);
			} else {
				wp_update_post( array( 'ID' => $result_id, 'post_status' => 'publish' ) );
			}
			if ( is_wp_error( $result_id ) ) {
				error_log( 'ADVIT demo result card import failed: ' . $result_id->get_error_message() );
				continue;
			}
			update_post_meta( $result_id, '_advit_testimonial_course', 'PTE Academic' );
			update_post_meta( $result_id, '_advit_testimonial_score', 1 === $index ? '79' : '72' );
			update_post_meta( $result_id, '_advit_testimonial_country', 'Demo sample' );
			update_post_meta( $result_id, '_advit_testimonial_public_consent', '0' );
			update_post_meta( $result_id, '_advit_testimonial_score_verified', '0' );
			update_post_meta( $result_id, '_advit_testimonial_demo', '1' );
			update_post_meta( $result_id, '_advit_testimonial_wall_of_fame_demo', '1' );
			if ( ! empty( $media[ $avatar_key ] ) ) {
				set_post_thumbnail( $result_id, (int) $media[ $avatar_key ] );
			}
			if ( 0 === (int) get_post_meta( $result_id, '_advit_demo_result_counted', true ) ) {
				update_post_meta( $result_id, '_advit_demo_result_counted', '1' );
				++$created;
			}
		}
		return $created;
	}

	private static function ensure_category( string $slug ): int {
		$term_slug = 'demo-' . $slug;
		$term = get_category_by_slug( $term_slug );
		if ( $term instanceof WP_Term ) {
			return (int) $term->term_id;
		}
		$created = wp_insert_term( 'Demo ' . strtoupper( str_replace( '-', ' ', $slug ) ), 'category', array( 'slug' => $term_slug ) );
		return is_wp_error( $created ) ? (int) get_option( 'default_category', 1 ) : (int) $created['term_id'];
	}

	private static function ensure_demo_learning_posts(): int {
		$created = 0;
		$materials = array(
			array( 'IELTS Listening: Question Types & Note-taking', 'IELTS', 'A sample study outline covering form completion, multiple choice, map labelling and error review. Add your institute-approved worksheets in the WordPress media library. DEMO MATERIAL.' ),
			array( 'IELTS Writing Task 1: Structure Checklist', 'IELTS', 'A sample checklist for overview, key features, comparisons and clear paragraphing. This is a classroom resource outline, not an official answer. DEMO MATERIAL.' ),
			array( 'IELTS Speaking: Fluency Practice Prompts', 'IELTS', 'Use short practice prompts to build extended answers, examples and clear transitions. Instructor feedback is recommended. DEMO MATERIAL.' ),
			array( 'PTE Read Aloud & Repeat Sentence Drills', 'PTE', 'Sample daily drill: practise a short passage, record your response, and review clarity, pacing and completeness. DEMO MATERIAL.' ),
			array( 'PTE Writing: Summarize Written Text Planner', 'PTE', 'A practice outline for identifying a main idea, selecting supporting details and proofreading a concise response. DEMO MATERIAL.' ),
			array( 'PTE Listening: Summarize Spoken Text Notes', 'PTE', 'Sample note-taking framework for topic, key points and supporting details. Confirm exam formats with the current official test provider. DEMO MATERIAL.' ),
			array( 'Duolingo English Test: Speaking Sample Practice', 'Duolingo', 'A demo practice outline for organizing a short spoken response, supporting it with relevant examples, and reviewing clarity. Confirm current test format and rules through the official provider. DEMO MATERIAL.' ),
			array( 'Duolingo English Test: Read and Complete Vocabulary', 'Duolingo', 'A demo outline for contextual vocabulary practice and short reading exercises. This is not official test content. DEMO MATERIAL.' ),
		);
		foreach ( $materials as $item ) {
			if ( self::post_exists_by_title( $item[0], 'advit_material' ) ) {
				continue;
			}
			$id = wp_insert_post( array( 'post_type' => 'advit_material', 'post_status' => 'publish', 'post_title' => $item[0], 'post_content' => '<p><strong>' . esc_html( $item[1] ) . ' • Demo material</strong></p><p>' . esc_html( $item[2] ) . '</p>' ), true );
			if ( ! is_wp_error( $id ) ) {
				++$created;
			}
		}
		$created += self::ensure_demo_lesson_templates();
		$classes = array(
			array( 'IELTS Academic Live Class — Morning Batch', 'Monday to Friday • 7:00–8:30 AM • Kathmandu and online<br>Demo schedule only. Set the real teacher, meeting link and dates before publishing to students.' ),
			array( 'PTE Academic Live Class — Evening Batch', 'Monday to Friday • 5:30–7:00 PM • Kathmandu and online<br>Demo schedule only. Set the real teacher, meeting link and dates before publishing to students.' ),
		);
		foreach ( $classes as $class ) {
			if ( self::post_exists_by_title( $class[0], 'advit_class' ) ) {
				continue;
			}
			$id = wp_insert_post( array( 'post_type' => 'advit_class', 'post_status' => 'publish', 'post_title' => $class[0], 'post_content' => '<p>' . wp_kses_post( $class[1] ) . '</p>' ), true );
			if ( ! is_wp_error( $id ) ) {
				++$created;
			}
		}
		return $created;
	}

	private static function ensure_demo_lesson_templates(): int {
		$demo_media = self::ensure_demo_media();
		$templates = array(
			array(
				'title' => 'DEMO TEMPLATE — PTE Describe Image',
				'type' => 'describe_image',
				'course' => 'pte',
				'excerpt' => 'A sample structure for describing a chart, map, process, or image clearly and within the task time.',
				'content' => '<h3>Practice framework</h3><ol><li>Identify the image topic in one short opening sentence.</li><li>Describe two or three key features, trends, or comparisons.</li><li>Conclude with the most important overall observation.</li></ol><p><strong>Demo template:</strong> Adapt this framework to the prompt and follow current official PTE instructions. It is not an official answer.</p>',
				'image' => 'pte',
			),
			array(
				'title' => 'DEMO TEMPLATE — PTE Essay Planner',
				'type' => 'essay',
				'course' => 'pte',
				'excerpt' => 'A planning card for organizing an introduction, supporting ideas, examples, and a concise conclusion.',
				'content' => '<h3>Practice framework</h3><ol><li>Underline the main question and decide your position.</li><li>Plan two focused body paragraphs with relevant support.</li><li>Write a direct introduction and a short conclusion.</li><li>Reserve time to check grammar, spelling, and task relevance.</li></ol><p><strong>Demo template:</strong> This study guide is for practice and is not an official answer or score guarantee.</p>',
				'image' => 'pte',
			),
			array(
				'title' => 'DEMO TEMPLATE — PTE Summarize Spoken Text (SST)',
				'type' => 'summarize_spoken_text',
				'course' => 'pte',
				'excerpt' => 'A note-taking template to capture the topic, key points, and supporting details before writing a summary.',
				'content' => '<h3>Note-taking template</h3><ul><li><strong>Topic:</strong> What is the talk mainly about?</li><li><strong>Key point 1:</strong> Capture one important idea.</li><li><strong>Key point 2:</strong> Note a related explanation or example.</li><li><strong>Relationship:</strong> Record a cause, contrast, or result if relevant.</li></ul><p>Use your notes to write one coherent summary, then check whether it reflects the recording accurately.</p><p><strong>Demo template:</strong> Not official test material.</p>',
				'image' => 'pte',
			),
		);
		$created = 0;
		foreach ( $templates as $template ) {
			$post_id = self::find_post_id_by_title( $template['title'], 'advit_lesson_tpl' );
			if ( ! $post_id ) {
				$post_id = wp_insert_post(
					array(
						'post_type' => 'advit_lesson_tpl',
						'post_status' => 'publish',
						'post_title' => $template['title'],
						'post_excerpt' => $template['excerpt'],
						'post_content' => $template['content'],
					),
					true
				);
				if ( is_wp_error( $post_id ) ) {
					error_log( 'ADVIT demo lesson template could not be created: ' . $post_id->get_error_message() );
					continue;
				}
				update_post_meta( (int) $post_id, '_advit_lesson_template_demo', 1 );
				++$created;
			}
			update_post_meta( (int) $post_id, '_advit_template_course', $template['course'] );
			update_post_meta( (int) $post_id, '_advit_template_type', $template['type'] );
			if ( empty( get_post_thumbnail_id( (int) $post_id ) ) && ! empty( $demo_media[ $template['image'] ] ) ) {
				set_post_thumbnail( (int) $post_id, (int) $demo_media[ $template['image'] ] );
			}
		}
		return $created;
	}

	private static function post_exists_by_title( string $title, string $post_type ): bool {
		return self::find_post_id_by_title( $title, $post_type ) > 0;
	}

	private static function find_post_id_by_title( string $title, string $post_type ): int {
		global $wpdb;
		return (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT ID FROM {$wpdb->posts} WHERE post_title = %s AND post_type = %s AND post_status <> 'trash' ORDER BY ID ASC LIMIT 1",
				$title,
				$post_type
			)
		);
	}

	private static function ensure_demo_database_rows(): void {
		global $wpdb;
		$students = $wpdb->prefix . 'advit_students';
		if ( (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$students} WHERE remarks LIKE '%DEMO DATA%'" ) > 0 ) {
			return;
		}

		$now = current_time( 'mysql' );
		$rows = array(
			array( 'ADV-DEMO-001', 'Pragya Gurung', '9841001001', 'pragya.demo@example.com', 'ielts', 'IELTS-AM-01', 65000, 35000, 'active' ),
			array( 'ADV-DEMO-002', 'Rojina Lama', '9841001002', 'rojina.demo@example.com', 'pte', 'PTE-PM-01', 70000, 70000, 'completed' ),
			array( 'ADV-DEMO-003', 'Sushant Thapa', '9841001003', 'sushant.demo@example.com', 'ielts', 'IELTS-EV-01', 65000, 20000, 'active' ),
			array( 'ADV-DEMO-004', 'Demo Learner 04', '9841001004', 'anisha.demo@example.com', 'other', 'OTHER-ONLINE-01', 25000, 25000, 'completed' ),
		);
		foreach ( $rows as $row ) {
			$wpdb->insert(
				$students,
				array(
					'student_code' => $row[0],
					'full_name' => $row[1],
					'phone' => $row[2],
					'email' => $row[3],
					'address' => 'Sahkhamul, Kathmandu, Nepal',
					'course_slug' => $row[4],
					'batch_code' => $row[5],
					'admission_date' => gmdate( 'Y-m-d' ),
					'total_fee' => $row[6],
					'total_paid' => $row[7],
					'status' => $row[8],
					'remarks' => 'DEMO DATA — not a real student',
					'created_at' => $now,
					'updated_at' => $now,
				)
			);
		}

		$batches = $wpdb->prefix . 'advit_batches';
		foreach ( array( 'IELTS-AM-01', 'PTE-PM-01', 'IELTS-EV-01', 'OTHER-ONLINE-01' ) as $batch ) {
			$exists = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$batches} WHERE name = %s LIMIT 1", $batch ) );
			if ( $exists ) {
				continue;
			}
			$wpdb->insert( $batches, array(
				'name' => $batch,
				'course_slug' => strpos( $batch, 'PTE' ) === 0 ? 'pte' : ( strpos( $batch, 'OTHER-' ) === 0 ? 'other' : 'ielts' ),
				'capacity' => 30,
				'status' => 'active',
				'created_at' => $now,
				'updated_at' => $now,
			) );
		}
	}

	private static function ensure_demo_class_schedules(): void {
		global $wpdb;
		$table = $wpdb->prefix . 'advit_batches';
		$today = new DateTimeImmutable( current_time( 'Y-m-d' ), wp_timezone() );
		$now = current_time( 'mysql' );
		$schedules = array(
			array( 'DEMO PREVIEW — IELTS Classroom Batch', 'ielts', 'Sunday, Tuesday, Thursday', '08:00:00', '09:30:00', 'classroom', 'ADVIT sample location — not a real class', '' ),
			array( 'DEMO PREVIEW — PTE Online Batch', 'pte', 'Monday, Wednesday, Friday', '17:00:00', '18:30:00', 'online', '', '' ),
		);
		foreach ( $schedules as $schedule ) {
			$existing_id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE name = %s LIMIT 1", $schedule[0] ) );
			$data = array(
				'name' => $schedule[0],
				'course_slug' => $schedule[1],
				'class_days' => $schedule[2],
				'start_time' => $schedule[3],
				'end_time' => $schedule[4],
				'start_date' => $today->modify( '+2 days' )->format( 'Y-m-d' ),
				'end_date' => $today->modify( '+32 days' )->format( 'Y-m-d' ),
				'delivery_mode' => $schedule[5],
				'location' => $schedule[6],
				'join_url' => $schedule[7],
				'is_demo' => 1,
				'capacity' => 20,
				'status' => 'active',
				'updated_at' => $now,
			);
			if ( $existing_id ) {
				$wpdb->update( $table, $data, array( 'id' => $existing_id ) );
				continue;
			}
			$data['created_at'] = $now;
			$wpdb->insert( $table, $data );
		}
	}

	private static function ensure_demo_booking_events(): void {
		global $wpdb;
		$table = $wpdb->prefix . 'advit_booking_events';
		$found_table = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) );
		if ( $found_table !== $table ) {
			return;
		}
		$today = new DateTimeImmutable( current_time( 'Y-m-d' ), wp_timezone() );
		$now = current_time( 'mysql' );
		$events = array(
			array( 'mock_test', 'DEMO PREVIEW — PTE Mock Test', $today->modify( '+14 days' )->format( 'Y-m-d' ), '10:00:00', '13:00:00', '1500.00', 20 ),
			array( 'demo_session', 'DEMO PREVIEW — PTE Demo Class', $today->modify( '+7 days' )->format( 'Y-m-d' ), '15:00:00', '16:00:00', '0.00', 10 ),
		);
		foreach ( $events as $event ) {
			$existing_id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE title=%s AND is_demo=1 LIMIT 1", $event[1] ) );
			$data = array(
				'event_type' => $event[0],
				'title' => $event[1],
				'description' => 'Sample calendar entry for website preview only. This is not a real test or class date and cannot be booked.',
				'event_date' => $event[2],
				'start_time' => $event[3],
				'end_time' => $event[4],
				'fee' => $event[5],
				'capacity' => $event[6],
				'status' => 'published',
				'is_demo' => 1,
				'updated_at' => $now,
			);
			if ( $existing_id ) {
				$wpdb->update( $table, $data, array( 'id' => $existing_id ) );
				continue;
			}
			$data['created_by'] = 0;
			$data['created_at'] = $now;
			$wpdb->insert( $table, $data );
		}
	}

	private static function ensure_demo_website_settings(): void {
		$settings = Advit_Website_Store::get_all();
		$defaults = Advit_Website_Schema::get_defaults();
		$demo_media = self::ensure_demo_media();
		if ( 'NEPAL’S BEST PTE CLASSES · IELTS & DUOLINGO TEST PREP' === ( $settings['hero']['badge'] ?? '' ) ) {
			$settings['hero']['badge'] = $defaults['hero']['badge'];
		}
		if ( 'Nepal’s Best PTE Classes. Your Global Future Starts Here.' === ( $settings['hero']['headline'] ?? '' ) ) {
			$settings['hero']['headline'] = $defaults['hero']['headline'];
		}
		if ( str_contains( (string) ( $settings['home_sections']['testimonials']['body'] ?? '' ), 'Sample learner stories' ) ) {
			$settings['home_sections']['testimonials']['body'] = $defaults['home_sections']['testimonials']['body'];
		}
		foreach ( array( 'phone', 'whatsapp', 'address', 'email' ) as $key ) {
			if ( empty( $settings['contact'][ $key ] ) ) {
				$settings['contact'][ $key ] = $defaults['contact'][ $key ];
			}
		}
		if ( empty( $settings['brand']['footer_text'] ) ) {
			$settings['brand']['footer_text'] = $defaults['brand']['footer_text'];
		}
		if ( isset( $settings['home_sections']['testimonials']['body'] ) && str_contains( (string) $settings['home_sections']['testimonials']['body'], 'Spoken English' ) ) {
			$settings['home_sections']['testimonials']['body'] = $defaults['home_sections']['testimonials']['body'];
		}
		if ( isset( $settings['pages']['mock_tests']['title'] ) && in_array( $settings['pages']['mock_tests']['title'], array( 'Free Practice Mock Tests', 'Free Mock Tests' ), true ) ) {
			$settings['pages']['mock_tests']['title'] = $defaults['pages']['mock_tests']['title'];
			$settings['pages']['mock_tests']['intro'] = $defaults['pages']['mock_tests']['intro'];
		}
		if ( isset( $settings['pages']['other_courses']['title'] ) && 'Foundation & Specialized Programs' === $settings['pages']['other_courses']['title'] ) {
			$settings['pages']['other_courses']['title'] = $defaults['pages']['other_courses']['title'];
			$settings['pages']['other_courses']['intro'] = $defaults['pages']['other_courses']['intro'];
		}
		if ( ! empty( $settings['menus_footer']['columns'] ) && is_array( $settings['menus_footer']['columns'] ) ) {
			foreach ( $settings['menus_footer']['columns'] as &$column ) {
				if ( empty( $column['links'] ) || ! is_array( $column['links'] ) ) {
					continue;
				}
				$column['links'] = array_values(
					array_filter(
						$column['links'],
						static function ( $link ): bool {
							$label = is_array( $link ) ? (string) ( $link['label'] ?? '' ) : '';
							$url = is_array( $link ) ? (string) ( $link['url'] ?? '' ) : '';
							return 'Spoken English' !== $label && false === strpos( $url, '/spoken-english' );
						}
					)
				);
			}
			unset( $column );
		}
		if ( empty( $settings['hero']['hero_image_id'] ) && ! empty( $demo_media['hero'] ) ) {
			$settings['hero']['hero_image_id'] = (int) $demo_media['hero'];
		}
		Advit_Website_Store::replace_all( $settings );
	}

	private static function ensure_demo_tests(): void {
		global $wpdb;
		$table = $wpdb->prefix . 'advit_tests';
		if ( (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table} WHERE title LIKE '%[DEMO]%'" ) > 0 ) {
			return;
		}
		$id = Advit_Tests::add_test(
			'[DEMO] IELTS Reading: Academic Practice',
			'IELTS Practice',
			'ielts',
			30,
			3,
			2,
			'Sample practice questions. This is not an official IELTS examination or score.',
			array(
				array( 'question_text' => 'Choose the correct word: Students should ____ their answers before submitting.', 'type' => 'mcq', 'options' => array( 'review', 'reviews', 'reviewing' ), 'correct_answer' => 'review', 'marks' => 1, 'explanation' => 'Use the base verb after should.' ),
				array( 'question_text' => 'The practice result on this sample test is an official examination score.', 'type' => 'true_false', 'options' => array( 'True', 'False' ), 'correct_answer' => 'False', 'marks' => 1, 'explanation' => 'Practice scores are not official.' ),
				array( 'question_text' => 'Complete: Please check the test ____ before exam day.', 'type' => 'fill_blank', 'correct_answer' => 'format', 'marks' => 1, 'explanation' => 'Always review the test format.' ),
			)
		);
		if ( is_wp_error( $id ) ) {
			error_log( 'ADVIT demo test import failed: ' . $id->get_error_message() );
		}
	}

	private static function ensure_primary_menu(): void {
		$menu = wp_get_nav_menu_object( 'ADVIT Main Menu' );
		$menu_id = $menu ? (int) $menu->term_id : wp_create_nav_menu( 'ADVIT Main Menu' );
		if ( is_wp_error( $menu_id ) ) {
			return;
		}
		$items = wp_get_nav_menu_items( $menu_id );
		$items = is_array( $items ) ? $items : array();
		$managed_slugs = array( 'home', 'about-us', 'courses', 'our-teachers', 'success-stories', 'ielts-preparation', 'pte-preparation', 'duolingo-preparation', 'education-consulting', 'spoken-english', 'other-courses', 'australia-pr-guidance', 'canada-pr-guidance', 'free-mock-tests', 'ielts-band-estimator', 'ielts-to-pte-calculator', 'blog-news', 'contact-us', 'book-consultation', 'portals', 'student-login', 'staff-login', 'reception-login', 'account-login', 'admin-login' );
		$managed_titles = array( 'Home', 'About Us', 'Courses', 'Courses & Packages', 'Programs', 'Tools', 'Our Teachers', 'Spoken English', 'Free Mock Tests', 'Blog', 'Blog and News', 'Contact Us', 'Portal Login', 'Portals', 'ADVIT Portals', 'IELTS Band Estimator', 'IELTS to PTE Calculator', 'Learning Resources' );
		foreach ( $items as $item ) {
			$is_managed = (bool) get_post_meta( (int) $item->ID, '_advit_managed_menu_item', true );
			if ( ! $is_managed && 'page' === $item->object ) {
				$is_managed = in_array( get_post_field( 'post_name', $item->object_id ), $managed_slugs, true );
			}
			if ( ! $is_managed && in_array( (string) $item->title, $managed_titles, true ) ) {
				$is_managed = true;
			}
			if ( $is_managed ) {
				wp_delete_post( (int) $item->ID, true );
			}
		}

		$position = 1;
		$add_page = static function ( string $slug, int $parent = 0, string $title = '' ) use ( $menu_id, &$position ): int {
			$page = get_page_by_path( $slug );
			if ( ! $page ) {
				return 0;
			}
			$item_id = wp_update_nav_menu_item(
				$menu_id,
				0,
				array(
					'menu-item-object-id' => $page->ID,
					'menu-item-object'    => 'page',
					'menu-item-type'      => 'post_type',
					'menu-item-title'     => '' !== $title ? $title : $page->post_title,
					'menu-item-status'    => 'publish',
					'menu-item-position'  => $position++,
					'menu-item-parent-id' => $parent,
				)
			);
			if ( ! is_wp_error( $item_id ) ) {
				update_post_meta( (int) $item_id, '_advit_managed_menu_item', 1 );
				return (int) $item_id;
			}
			return 0;
		};
		$add_custom = static function ( string $title, string $url, int $parent = 0 ) use ( $menu_id, &$position ): int {
			$item_id = wp_update_nav_menu_item(
				$menu_id,
				0,
				array(
					'menu-item-title'     => $title,
					'menu-item-url'       => $url,
					'menu-item-type'      => 'custom',
					'menu-item-status'    => 'publish',
					'menu-item-position'  => $position++,
					'menu-item-parent-id' => $parent,
				)
			);
			if ( ! is_wp_error( $item_id ) ) {
				update_post_meta( (int) $item_id, '_advit_managed_menu_item', 1 );
				return (int) $item_id;
			}
			return 0;
		};

		$add_page( 'home' );
		$add_page( 'courses', 0, __( 'Courses', 'advit-ems' ) );
		$programs_id = $add_custom( __( 'Programs', 'advit-ems' ), home_url( '/#programs' ) );
		foreach ( array( 'pte-preparation', 'ielts-preparation', 'duolingo-preparation', 'education-consulting', 'other-courses', 'australia-pr-guidance', 'canada-pr-guidance' ) as $slug ) {
			$add_page( $slug, $programs_id );
		}
		$tools_page = get_page_by_path( 'free-mock-tests' );
		$tools_url  = $tools_page ? get_permalink( $tools_page ) : home_url( '/free-mock-tests/' );
		$tools_id   = $add_custom( __( 'Tools', 'advit-ems' ), $tools_url );
		$add_page( 'free-mock-tests', $tools_id, __( 'Mock Tests & Practice Tools', 'advit-ems' ) );
		$add_page( 'ielts-band-estimator', $tools_id );
		$add_page( 'ielts-to-pte-calculator', $tools_id );
		$blog_page = get_page_by_path( 'blog-news' );
		$blog_url  = $blog_page ? get_permalink( $blog_page ) : home_url( '/blog-news/' );
		$add_custom( __( 'Learning Resources', 'advit-ems' ), $blog_url, $tools_id );
		$add_page( 'book-consultation', $tools_id );
		$add_page( 'blog-news', 0, __( 'Blog', 'advit-ems' ) );
		$about_id = $add_page( 'about-us' );
		$add_page( 'our-teachers', $about_id );
		$add_page( 'success-stories', $about_id );
		$add_page( 'contact-us' );
		$add_page( 'portals' );

		$locations = get_theme_mod( 'nav_menu_locations', array() );
		$locations['primary'] = (int) $menu_id;
		set_theme_mod( 'nav_menu_locations', $locations );
	}
}
