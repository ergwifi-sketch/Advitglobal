<?php
/**
 * Custom Post Types registered by ADVIT Education Management.
 *
 * Registers advit_testimonial, advit_teacher, and advit_story inside the plugin
 * so content persists across theme updates or switches.
 *
 * @package Advit_EMS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers and manages ADVIT public content CPTs and meta boxes.
 */
class Advit_CPT {

	/**
	 * Hook registration and meta boxes.
	 *
	 * @return void
	 */
	public static function init(): void {
		add_action( 'init', array( __CLASS__, 'register_post_types' ) );
		add_action( 'add_meta_boxes', array( __CLASS__, 'register_meta_boxes' ) );
		add_action( 'save_post', array( __CLASS__, 'save_meta_boxes' ), 10, 2 );
	}

	/**
	 * Register advit_testimonial, advit_teacher, and advit_story CPTs.
	 *
	 * @return void
	 */
	public static function register_post_types(): void {
		register_post_type(
			'advit_teacher',
			array(
				'labels'       => array(
					'name'          => __( 'Teachers', 'advit-ems' ),
					'singular_name' => __( 'Teacher', 'advit-ems' ),
					'add_new_item'  => __( 'Add New Teacher', 'advit-ems' ),
					'edit_item'     => __( 'Edit Teacher', 'advit-ems' ),
				),
				'public'       => true,
				'show_ui'      => true,
				'show_in_menu' => 'advit-ems',
				'show_in_rest' => true,
				'supports'     => array( 'title', 'editor', 'thumbnail', 'page-attributes' ),
				'has_archive'  => false,
				'rewrite'      => array( 'slug' => 'advit-teacher' ),
			)
		);

		register_post_type(
			'advit_testimonial',
			array(
				'labels'       => array(
					'name'          => __( 'Testimonials', 'advit-ems' ),
					'singular_name' => __( 'Testimonial', 'advit-ems' ),
					'add_new_item'  => __( 'Add New Testimonial', 'advit-ems' ),
					'edit_item'     => __( 'Edit Testimonial', 'advit-ems' ),
				),
				'public'       => true,
				'show_ui'      => true,
				'show_in_menu' => 'advit-ems',
				'show_in_rest' => true,
				'supports'     => array( 'title', 'editor', 'thumbnail', 'page-attributes' ),
				'has_archive'  => false,
				'rewrite'      => array( 'slug' => 'advit-testimonial' ),
			)
		);

		register_post_type(
			'advit_story',
			array(
				'labels'       => array(
					'name'          => __( 'Success Stories', 'advit-ems' ),
					'singular_name' => __( 'Success Story', 'advit-ems' ),
					'add_new_item'  => __( 'Add New Success Story', 'advit-ems' ),
					'edit_item'     => __( 'Edit Success Story', 'advit-ems' ),
				),
				'public'       => true,
				'show_ui'      => true,
				'show_in_menu' => 'advit-ems',
				'show_in_rest' => true,
				'supports'     => array( 'title', 'editor', 'thumbnail', 'page-attributes' ),
				'has_archive'  => false,
				'rewrite'      => array( 'slug' => 'advit-story' ),
			)
		);

		register_post_type(
			'advit_material',
			array(
				'labels' => array(
					'name' => __( 'Study Materials', 'advit-ems' ),
					'singular_name' => __( 'Study Material', 'advit-ems' ),
					'add_new_item' => __( 'Add Study Material', 'advit-ems' ),
				),
				'public' => false,
				'show_ui' => true,
				'show_in_menu' => 'advit-ems',
				'show_in_rest' => true,
				'supports' => array( 'title', 'editor', 'thumbnail' ),
				'has_archive' => false,
			)
		);

		register_post_type(
			'advit_class',
			array(
				'labels' => array(
					'name' => __( 'Online Classes', 'advit-ems' ),
					'singular_name' => __( 'Online Class', 'advit-ems' ),
					'add_new_item' => __( 'Add Online Class', 'advit-ems' ),
				),
				'public' => false,
				'show_ui' => true,
				'show_in_menu' => 'advit-ems',
				'show_in_rest' => true,
				'supports' => array( 'title', 'editor' ),
				'has_archive' => false,
			)
		);

		register_post_type(
			'advit_course_package',
			array(
				'labels' => array(
					'name' => __( 'Course Packages', 'advit-ems' ),
					'singular_name' => __( 'Course Package', 'advit-ems' ),
					'add_new_item' => __( 'Add Course Package', 'advit-ems' ),
					'edit_item' => __( 'Edit Course Package', 'advit-ems' ),
				),
				'public' => false,
				'show_ui' => true,
				'show_in_menu' => 'advit-ems',
				'show_in_rest' => true,
				'supports' => array( 'title', 'editor', 'excerpt', 'thumbnail', 'page-attributes' ),
				'has_archive' => false,
			)
		);

		register_post_type(
			'advit_lesson_tpl',
			array(
				'labels' => array(
					'name' => __( 'Lesson Templates', 'advit-ems' ),
					'singular_name' => __( 'Lesson Template', 'advit-ems' ),
					'add_new_item' => __( 'Add Lesson Template', 'advit-ems' ),
					'edit_item' => __( 'Edit Lesson Template', 'advit-ems' ),
				),
				'public' => false,
				'show_ui' => true,
				'show_in_menu' => 'advit-ems',
				'show_in_rest' => true,
				'supports' => array( 'title', 'editor', 'excerpt', 'thumbnail', 'page-attributes' ),
				'has_archive' => false,
			)
		);
	}

	/**
	 * Register structured meta boxes for each CPT.
	 *
	 * @return void
	 */
	public static function register_meta_boxes(): void {
		add_meta_box(
			'advit_teacher_details',
			__( 'Teacher Details', 'advit-ems' ),
			array( __CLASS__, 'render_teacher_meta_box' ),
			'advit_teacher',
			'normal',
			'high'
		);

		add_meta_box(
			'advit_testimonial_details',
			__( 'Student Achievement Details', 'advit-ems' ),
			array( __CLASS__, 'render_testimonial_meta_box' ),
			'advit_testimonial',
			'normal',
			'high'
		);

		add_meta_box(
			'advit_story_details',
			__( 'Success Story Details', 'advit-ems' ),
			array( __CLASS__, 'render_story_meta_box' ),
			'advit_story',
			'normal',
			'high'
		);

		add_meta_box(
			'advit_course_package_details',
			__( 'Course Package Details', 'advit-ems' ),
			array( __CLASS__, 'render_course_package_meta_box' ),
			'advit_course_package',
			'normal',
			'high'
		);

		add_meta_box(
			'advit_lesson_template_details',
			__( 'Student Lesson Template Settings', 'advit-ems' ),
			array( __CLASS__, 'render_lesson_template_meta_box' ),
			'advit_lesson_tpl',
			'normal',
			'high'
		);
	}

	public static function render_lesson_template_meta_box( WP_Post $post ): void {
		wp_nonce_field( 'advit_cpt_meta_save', 'advit_cpt_meta_nonce' );
		$course = (string) get_post_meta( $post->ID, '_advit_template_course', true );
		$type = (string) get_post_meta( $post->ID, '_advit_template_type', true );
		$url = (string) get_post_meta( $post->ID, '_advit_template_url', true );
		$courses = array(
			'all' => __( 'All courses', 'advit-ems' ),
			'pte' => __( 'PTE', 'advit-ems' ),
			'ielts' => __( 'IELTS', 'advit-ems' ),
			'toefl' => __( 'TOEFL iBT', 'advit-ems' ),
			'duolingo' => __( 'Duolingo English Test', 'advit-ems' ),
			'english_foundation' => __( 'English Foundation', 'advit-ems' ),
			'other' => __( 'Other / online coaching', 'advit-ems' ),
		);
		$types = array(
			'describe_image' => __( 'PTE Describe Image', 'advit-ems' ),
			'essay' => __( 'PTE Essay', 'advit-ems' ),
			'summarize_spoken_text' => __( 'PTE Summarize Spoken Text (SST)', 'advit-ems' ),
			'retell_lecture' => __( 'PTE Retell Lecture', 'advit-ems' ),
			'repeat_sentence' => __( 'PTE Repeat Sentence', 'advit-ems' ),
			'read_aloud' => __( 'PTE Read Aloud', 'advit-ems' ),
			'ielts_writing' => __( 'IELTS Writing', 'advit-ems' ),
			'ielts_speaking' => __( 'IELTS Speaking', 'advit-ems' ),
			'listening' => __( 'Listening', 'advit-ems' ),
			'reading' => __( 'Reading', 'advit-ems' ),
			'other' => __( 'Other', 'advit-ems' ),
		);
		?>
		<p><?php esc_html_e( 'Publish to show this card in matching students’ portals. Add a featured image for the preview card, write instructions or a template in the editor, and optionally add a link to a lesson, document, or video.', 'advit-ems' ); ?></p>
		<table class="form-table">
			<tr>
				<th><label for="advit_template_course"><?php esc_html_e( 'Course', 'advit-ems' ); ?></label></th>
				<td><select id="advit_template_course" name="advit_template_course"><?php foreach ( $courses as $value => $label ) : ?><option value="<?php echo esc_attr( $value ); ?>" <?php selected( $course ?: 'all', $value ); ?>><?php echo esc_html( $label ); ?></option><?php endforeach; ?></select></td>
			</tr>
			<tr>
				<th><label for="advit_template_type"><?php esc_html_e( 'Section / question type', 'advit-ems' ); ?></label></th>
				<td><select id="advit_template_type" name="advit_template_type"><?php foreach ( $types as $value => $label ) : ?><option value="<?php echo esc_attr( $value ); ?>" <?php selected( $type, $value ); ?>><?php echo esc_html( $label ); ?></option><?php endforeach; ?></select></td>
			</tr>
			<tr>
				<th><label for="advit_template_url"><?php esc_html_e( 'Lesson or resource link', 'advit-ems' ); ?></label></th>
				<td><input type="url" id="advit_template_url" name="advit_template_url" value="<?php echo esc_attr( $url ); ?>" class="large-text" placeholder="https://..."></td>
			</tr>
		</table>
		<?php
	}

	public static function render_course_package_meta_box( WP_Post $post ): void {
		wp_nonce_field( 'advit_cpt_meta_save', 'advit_cpt_meta_nonce' );
		$course = (string) get_post_meta( $post->ID, '_advit_package_course', true );
		$duration = (string) get_post_meta( $post->ID, '_advit_package_duration', true );
		$mode = (string) get_post_meta( $post->ID, '_advit_package_mode', true );
		$fee = (string) get_post_meta( $post->ID, '_advit_package_fee', true );
		$focus = (string) get_post_meta( $post->ID, '_advit_package_focus', true );
		$ideal_for = (string) get_post_meta( $post->ID, '_advit_package_ideal_for', true );
		$sessions = (string) get_post_meta( $post->ID, '_advit_package_sessions', true );
		$features = (string) get_post_meta( $post->ID, '_advit_package_features', true );
		$badge = (string) get_post_meta( $post->ID, '_advit_package_badge', true );
		$cta_label = (string) get_post_meta( $post->ID, '_advit_package_cta_label', true );
		$cta_url = (string) get_post_meta( $post->ID, '_advit_package_cta_url', true );
		$cta_color = sanitize_hex_color( (string) get_post_meta( $post->ID, '_advit_package_cta_color', true ) ) ?: '#c62828';
		?>
		<table class="form-table">
			<tr><th><label for="advit_package_course"><?php esc_html_e( 'Course category', 'advit-ems' ); ?></label></th><td><select id="advit_package_course" name="advit_package_course"><?php foreach ( array( 'pte' => 'PTE', 'ielts' => 'IELTS', 'toefl' => 'TOEFL iBT', 'duolingo' => 'Duolingo English Test', 'english_foundation' => 'English Foundation', 'other' => 'Other / online coaching' ) as $value => $label ) : ?><option value="<?php echo esc_attr( $value ); ?>" <?php selected( $course, $value ); ?>><?php echo esc_html( $label ); ?></option><?php endforeach; ?></select><p class="description"><?php esc_html_e( 'Choose Other / online coaching for Loksewa or any custom program. Set its exact name as the post title, then edit its description, image, mode, schedule, fee and button below. No code change is needed.', 'advit-ems' ); ?></p></td></tr>
			<tr><th><label for="advit_package_duration"><?php esc_html_e( 'Duration', 'advit-ems' ); ?></label></th><td><input id="advit_package_duration" name="advit_package_duration" value="<?php echo esc_attr( $duration ); ?>" class="regular-text" placeholder="<?php esc_attr_e( 'Set the confirmed course duration', 'advit-ems' ); ?>"></td></tr>
			<tr><th><label for="advit_package_mode"><?php esc_html_e( 'Class mode / schedule', 'advit-ems' ); ?></label></th><td><input id="advit_package_mode" name="advit_package_mode" value="<?php echo esc_attr( $mode ); ?>" class="regular-text" placeholder="<?php esc_attr_e( 'Set the confirmed class mode and schedule', 'advit-ems' ); ?>"></td></tr>
			<tr><th><label for="advit_package_fee"><?php esc_html_e( 'Fee (NPR)', 'advit-ems' ); ?></label></th><td><input id="advit_package_fee" name="advit_package_fee" value="<?php echo esc_attr( $fee ); ?>" class="regular-text" placeholder="<?php esc_attr_e( 'Leave blank to show “Contact for current fee”', 'advit-ems' ); ?>"></td></tr>
			<tr><th><label for="advit_package_focus"><?php esc_html_e( 'Focus', 'advit-ems' ); ?></label></th><td><textarea id="advit_package_focus" name="advit_package_focus" rows="3" class="large-text"><?php echo esc_textarea( $focus ); ?></textarea></td></tr>
			<tr><th><label for="advit_package_ideal_for"><?php esc_html_e( 'Ideal for', 'advit-ems' ); ?></label></th><td><textarea id="advit_package_ideal_for" name="advit_package_ideal_for" rows="2" class="large-text"><?php echo esc_textarea( $ideal_for ); ?></textarea></td></tr>
			<tr><th><label for="advit_package_sessions"><?php esc_html_e( 'Next sessions (one per line)', 'advit-ems' ); ?></label></th><td><textarea id="advit_package_sessions" name="advit_package_sessions" rows="4" class="large-text"><?php echo esc_textarea( $sessions ); ?></textarea></td></tr>
			<tr><th><label for="advit_package_badge"><?php esc_html_e( 'Badge', 'advit-ems' ); ?></label></th><td><input id="advit_package_badge" name="advit_package_badge" value="<?php echo esc_attr( $badge ); ?>" class="regular-text"></td></tr>
			<tr><th><label for="advit_package_features"><?php esc_html_e( 'Package features (one per line)', 'advit-ems' ); ?></label></th><td><textarea id="advit_package_features" name="advit_package_features" rows="5" class="large-text"><?php echo esc_textarea( $features ); ?></textarea></td></tr>
			<tr><th><label for="advit_package_cta_label"><?php esc_html_e( 'Button label', 'advit-ems' ); ?></label></th><td><input id="advit_package_cta_label" name="advit_package_cta_label" value="<?php echo esc_attr( $cta_label ); ?>" class="regular-text" placeholder="<?php esc_attr_e( 'Ask about this package', 'advit-ems' ); ?>"></td></tr>
			<tr><th><label for="advit_package_cta_url"><?php esc_html_e( 'Button URL', 'advit-ems' ); ?></label></th><td><input id="advit_package_cta_url" name="advit_package_cta_url" value="<?php echo esc_attr( $cta_url ); ?>" class="large-text" placeholder="https://wa.me/977... or /online-admission/"></td></tr>
			<tr><th><label for="advit_package_cta_color"><?php esc_html_e( 'Button color', 'advit-ems' ); ?></label></th><td><input type="color" id="advit_package_cta_color" name="advit_package_cta_color" value="<?php echo esc_attr( $cta_color ); ?>"></td></tr>
		</table>
		<?php
	}

	/**
	 * Render Teacher meta box.
	 *
	 * @param WP_Post $post Current post.
	 * @return void
	 */
	public static function render_teacher_meta_box( WP_Post $post ): void {
		wp_nonce_field( 'advit_cpt_meta_save', 'advit_cpt_meta_nonce' );
		$role       = (string) get_post_meta( $post->ID, '_advit_teacher_role', true );
		$specialty  = (string) get_post_meta( $post->ID, '_advit_teacher_specialty', true );
		$experience = (string) get_post_meta( $post->ID, '_advit_teacher_experience', true );
		$credential = (string) get_post_meta( $post->ID, '_advit_teacher_credential', true );
		$is_demo = '1' === (string) get_post_meta( $post->ID, '_advit_teacher_demo', true );
		?>
		<table class="form-table">
			<tr><th><?php esc_html_e( 'Profile image', 'advit-ems' ); ?></th><td><p><?php esc_html_e( 'Set the teacher portrait using the Featured image panel.', 'advit-ems' ); ?></p><label><input type="checkbox" name="advit_teacher_demo" value="1" <?php checked( $is_demo ); ?>> <?php esc_html_e( 'Mark this as a clearly labelled demo profile', 'advit-ems' ); ?></label></td></tr>
			<tr>
				<th><label for="advit_teacher_role"><?php esc_html_e( 'Title / Designation', 'advit-ems' ); ?></label></th>
				<td><input type="text" id="advit_teacher_role" name="advit_teacher_role" value="<?php echo esc_attr( $role ); ?>" class="regular-text" placeholder="<?php esc_attr_e( 'Senior IELTS & PTE Trainer', 'advit-ems' ); ?>" /></td>
			</tr>
			<tr>
				<th><label for="advit_teacher_specialty"><?php esc_html_e( 'Primary Subjects', 'advit-ems' ); ?></label></th>
				<td><input type="text" id="advit_teacher_specialty" name="advit_teacher_specialty" value="<?php echo esc_attr( $specialty ); ?>" class="regular-text" placeholder="<?php esc_attr_e( 'IELTS Academic, Writing & Speaking', 'advit-ems' ); ?>" /></td>
			</tr>
			<tr>
				<th><label for="advit_teacher_experience"><?php esc_html_e( 'Experience', 'advit-ems' ); ?></label></th>
				<td><input type="text" id="advit_teacher_experience" name="advit_teacher_experience" value="<?php echo esc_attr( $experience ); ?>" class="regular-text" placeholder="<?php esc_attr_e( 'e.g. 7+ years teaching in Kathmandu', 'advit-ems' ); ?>" /></td>
			</tr>
			<tr>
				<th><label for="advit_teacher_credential"><?php esc_html_e( 'Certifications', 'advit-ems' ); ?></label></th>
				<td><input type="text" id="advit_teacher_credential" name="advit_teacher_credential" value="<?php echo esc_attr( $credential ); ?>" class="regular-text" placeholder="<?php esc_attr_e( 'CELTA / Train the Trainer', 'advit-ems' ); ?>" /></td>
			</tr>
		</table>
		<?php
	}

	/**
	 * Render Testimonial meta box.
	 *
	 * @param WP_Post $post Current post.
	 * @return void
	 */
	public static function render_testimonial_meta_box( WP_Post $post ): void {
		wp_nonce_field( 'advit_cpt_meta_save', 'advit_cpt_meta_nonce' );
		$course  = (string) get_post_meta( $post->ID, '_advit_testimonial_course', true );
		$score   = (string) get_post_meta( $post->ID, '_advit_testimonial_score', true );
		$country = (string) get_post_meta( $post->ID, '_advit_testimonial_country', true );
		$rating  = (int) get_post_meta( $post->ID, '_advit_testimonial_rating', true );
		$public_consent = '1' === (string) get_post_meta( $post->ID, '_advit_testimonial_public_consent', true );
		$score_verified = '1' === (string) get_post_meta( $post->ID, '_advit_testimonial_score_verified', true );
		$is_demo = '1' === (string) get_post_meta( $post->ID, '_advit_testimonial_demo', true );
		if ( $rating < 1 || $rating > 5 ) {
			$rating = 5;
		}
		?>
		<table class="form-table">
			<tr>
				<th><label for="advit_testimonial_course"><?php esc_html_e( 'Course Taken', 'advit-ems' ); ?></label></th>
				<td><input type="text" id="advit_testimonial_course" name="advit_testimonial_course" value="<?php echo esc_attr( $course ); ?>" class="regular-text" placeholder="<?php esc_attr_e( 'IELTS Academic / PTE Academic', 'advit-ems' ); ?>" /></td>
			</tr>
			<tr>
				<th><label for="advit_testimonial_score"><?php esc_html_e( 'Achieved Score', 'advit-ems' ); ?></label></th>
				<td><input type="text" id="advit_testimonial_score" name="advit_testimonial_score" value="<?php echo esc_attr( $score ); ?>" class="regular-text" placeholder="<?php esc_attr_e( 'Band 7.5 / PTE 74', 'advit-ems' ); ?>" /></td>
			</tr>
			<tr>
				<th><label for="advit_testimonial_country"><?php esc_html_e( 'Destination Country', 'advit-ems' ); ?></label></th>
				<td><input type="text" id="advit_testimonial_country" name="advit_testimonial_country" value="<?php echo esc_attr( $country ); ?>" class="regular-text" placeholder="<?php esc_attr_e( 'Australia', 'advit-ems' ); ?>" /></td>
			</tr>
			<tr>
				<th><label for="advit_testimonial_rating"><?php esc_html_e( 'Rating (1-5)', 'advit-ems' ); ?></label></th>
				<td><input type="number" min="1" max="5" id="advit_testimonial_rating" name="advit_testimonial_rating" value="<?php echo esc_attr( (string) $rating ); ?>" /></td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Public score card', 'advit-ems' ); ?></th>
				<td>
					<label><input type="checkbox" name="advit_testimonial_score_verified" value="1" <?php checked( $score_verified ); ?>> <?php esc_html_e( 'I checked the score against the student’s official result report.', 'advit-ems' ); ?></label>
					<p class="description"><?php esc_html_e( 'Wall of Fame shows a score only when it is verified and the public-consent checkbox below is enabled.', 'advit-ems' ); ?></p>
				</td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Public consent', 'advit-ems' ); ?></th>
				<td>
					<label><input type="checkbox" name="advit_testimonial_public_consent" value="1" <?php checked( $public_consent ); ?>> <?php esc_html_e( 'The student has explicitly permitted public use of this testimonial, display name, and featured image.', 'advit-ems' ); ?></label>
					<p class="description"><?php esc_html_e( 'Only published testimonials with this consent enabled appear on the public website.', 'advit-ems' ); ?></p>
					<p><label><input type="checkbox" name="advit_testimonial_demo" value="1" <?php checked( $is_demo ); ?>> <?php esc_html_e( 'Mark as demo/sample content (always shown with a DEMO label and never treated as a real result).', 'advit-ems' ); ?></label></p>
				</td>
			</tr>
		</table>
		<?php
	}

	/**
	 * Render Success Story meta box.
	 *
	 * @param WP_Post $post Current post.
	 * @return void
	 */
	public static function render_story_meta_box( WP_Post $post ): void {
		wp_nonce_field( 'advit_cpt_meta_save', 'advit_cpt_meta_nonce' );
		$course  = (string) get_post_meta( $post->ID, '_advit_story_course', true );
		$score   = (string) get_post_meta( $post->ID, '_advit_story_score', true );
		$country = (string) get_post_meta( $post->ID, '_advit_story_country', true );
		$intake  = (string) get_post_meta( $post->ID, '_advit_story_intake', true );
		?>
		<table class="form-table">
			<tr>
				<th><label for="advit_story_course"><?php esc_html_e( 'Program', 'advit-ems' ); ?></label></th>
				<td><input type="text" id="advit_story_course" name="advit_story_course" value="<?php echo esc_attr( $course ); ?>" class="regular-text" placeholder="<?php esc_attr_e( 'IELTS Academic', 'advit-ems' ); ?>" /></td>
			</tr>
			<tr>
				<th><label for="advit_story_score"><?php esc_html_e( 'Score Achieved', 'advit-ems' ); ?></label></th>
				<td><input type="text" id="advit_story_score" name="advit_story_score" value="<?php echo esc_attr( $score ); ?>" class="regular-text" placeholder="<?php esc_attr_e( 'Overall 8.0', 'advit-ems' ); ?>" /></td>
			</tr>
			<tr>
				<th><label for="advit_story_country"><?php esc_html_e( 'Study Destination', 'advit-ems' ); ?></label></th>
				<td><input type="text" id="advit_story_country" name="advit_story_country" value="<?php echo esc_attr( $country ); ?>" class="regular-text" placeholder="<?php esc_attr_e( 'United Kingdom', 'advit-ems' ); ?>" /></td>
			</tr>
			<tr>
				<th><label for="advit_story_intake"><?php esc_html_e( 'Intake / Year', 'advit-ems' ); ?></label></th>
				<td><input type="text" id="advit_story_intake" name="advit_story_intake" value="<?php echo esc_attr( $intake ); ?>" class="regular-text" placeholder="<?php esc_attr_e( 'September 2026', 'advit-ems' ); ?>" /></td>
			</tr>
		</table>
		<?php
	}

	/**
	 * Persist CPT meta fields safely.
	 *
	 * @param int     $post_id Post ID.
	 * @param WP_Post $post    Post object.
	 * @return void
	 */
	public static function save_meta_boxes( int $post_id, WP_Post $post ): void {
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! isset( $_POST['advit_cpt_meta_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['advit_cpt_meta_nonce'] ) ), 'advit_cpt_meta_save' ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$post_type = $post->post_type;
		if ( 'advit_teacher' === $post_type ) {
			$fields = array(
				'advit_teacher_role'       => '_advit_teacher_role',
				'advit_teacher_specialty'  => '_advit_teacher_specialty',
				'advit_teacher_experience' => '_advit_teacher_experience',
				'advit_teacher_credential' => '_advit_teacher_credential',
			);
			foreach ( $fields as $input => $meta_key ) {
				if ( isset( $_POST[ $input ] ) ) {
					update_post_meta( $post_id, $meta_key, sanitize_text_field( wp_unslash( $_POST[ $input ] ) ) );
				}
			}
			update_post_meta( $post_id, '_advit_teacher_demo', isset( $_POST['advit_teacher_demo'] ) ? '1' : '0' );
		} elseif ( 'advit_testimonial' === $post_type ) {
			$fields = array(
				'advit_testimonial_course'  => '_advit_testimonial_course',
				'advit_testimonial_score'   => '_advit_testimonial_score',
				'advit_testimonial_country' => '_advit_testimonial_country',
			);
			foreach ( $fields as $input => $meta_key ) {
				if ( isset( $_POST[ $input ] ) ) {
					update_post_meta( $post_id, $meta_key, sanitize_text_field( wp_unslash( $_POST[ $input ] ) ) );
				}
			}
			if ( isset( $_POST['advit_testimonial_rating'] ) ) {
				$rating = max( 1, min( 5, (int) $_POST['advit_testimonial_rating'] ) );
				update_post_meta( $post_id, '_advit_testimonial_rating', $rating );
			}
			update_post_meta( $post_id, '_advit_testimonial_public_consent', isset( $_POST['advit_testimonial_public_consent'] ) ? '1' : '0' );
			update_post_meta( $post_id, '_advit_testimonial_score_verified', isset( $_POST['advit_testimonial_score_verified'] ) ? '1' : '0' );
			update_post_meta( $post_id, '_advit_testimonial_demo', isset( $_POST['advit_testimonial_demo'] ) ? '1' : '0' );
		} elseif ( 'advit_story' === $post_type ) {
			$fields = array(
				'advit_story_course'  => '_advit_story_course',
				'advit_story_score'   => '_advit_story_score',
				'advit_story_country' => '_advit_story_country',
				'advit_story_intake'  => '_advit_story_intake',
			);
			foreach ( $fields as $input => $meta_key ) {
				if ( isset( $_POST[ $input ] ) ) {
					update_post_meta( $post_id, $meta_key, sanitize_text_field( wp_unslash( $_POST[ $input ] ) ) );
				}
			}
		} elseif ( 'advit_course_package' === $post_type ) {
			$course = isset( $_POST['advit_package_course'] ) ? sanitize_key( wp_unslash( $_POST['advit_package_course'] ) ) : '';
			if ( in_array( $course, array( 'pte', 'ielts', 'toefl', 'duolingo', 'english_foundation', 'other' ), true ) ) {
				update_post_meta( $post_id, '_advit_package_course', $course );
			}
			$text_fields = array(
				'advit_package_duration' => '_advit_package_duration',
				'advit_package_mode' => '_advit_package_mode',
				'advit_package_fee' => '_advit_package_fee',
				'advit_package_badge' => '_advit_package_badge',
				'advit_package_cta_label' => '_advit_package_cta_label',
			);
			foreach ( $text_fields as $input => $meta_key ) {
				if ( isset( $_POST[ $input ] ) ) {
					update_post_meta( $post_id, $meta_key, sanitize_text_field( wp_unslash( $_POST[ $input ] ) ) );
				}
			}
			if ( isset( $_POST['advit_package_features'] ) ) {
				update_post_meta( $post_id, '_advit_package_features', sanitize_textarea_field( wp_unslash( $_POST['advit_package_features'] ) ) );
			}
			if ( isset( $_POST['advit_package_focus'] ) ) {
				update_post_meta( $post_id, '_advit_package_focus', sanitize_textarea_field( wp_unslash( $_POST['advit_package_focus'] ) ) );
			}
			if ( isset( $_POST['advit_package_ideal_for'] ) ) {
				update_post_meta( $post_id, '_advit_package_ideal_for', sanitize_textarea_field( wp_unslash( $_POST['advit_package_ideal_for'] ) ) );
			}
			if ( isset( $_POST['advit_package_sessions'] ) ) {
				update_post_meta( $post_id, '_advit_package_sessions', sanitize_textarea_field( wp_unslash( $_POST['advit_package_sessions'] ) ) );
			}
			if ( isset( $_POST['advit_package_cta_url'] ) ) {
				update_post_meta( $post_id, '_advit_package_cta_url', esc_url_raw( wp_unslash( $_POST['advit_package_cta_url'] ) ) );
			}
			if ( isset( $_POST['advit_package_cta_color'] ) ) {
				$cta_color = sanitize_hex_color( wp_unslash( $_POST['advit_package_cta_color'] ) );
				if ( $cta_color ) {
					update_post_meta( $post_id, '_advit_package_cta_color', $cta_color );
				}
			}
		} elseif ( 'advit_lesson_tpl' === $post_type ) {
			$course = isset( $_POST['advit_template_course'] ) ? sanitize_key( wp_unslash( $_POST['advit_template_course'] ) ) : '';
			$valid_courses = array( 'all', 'pte', 'ielts', 'toefl', 'duolingo', 'english_foundation', 'other' );
			if ( in_array( $course, $valid_courses, true ) ) {
				update_post_meta( $post_id, '_advit_template_course', $course );
			}

			$type = isset( $_POST['advit_template_type'] ) ? sanitize_key( wp_unslash( $_POST['advit_template_type'] ) ) : '';
			$valid_types = array( 'describe_image', 'essay', 'summarize_spoken_text', 'retell_lecture', 'repeat_sentence', 'read_aloud', 'ielts_writing', 'ielts_speaking', 'listening', 'reading', 'other' );
			if ( in_array( $type, $valid_types, true ) ) {
				update_post_meta( $post_id, '_advit_template_type', $type );
			}

			if ( isset( $_POST['advit_template_url'] ) ) {
				$url = esc_url_raw( wp_unslash( $_POST['advit_template_url'] ) );
				$scheme = (string) wp_parse_url( $url, PHP_URL_SCHEME );
				if ( '' !== $scheme && ! in_array( strtolower( $scheme ), array( 'http', 'https' ), true ) ) {
					$url = '';
				}
				update_post_meta( $post_id, '_advit_template_url', $url );
			}
		}
	}
}
