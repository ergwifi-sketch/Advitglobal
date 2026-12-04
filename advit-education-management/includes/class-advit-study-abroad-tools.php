<?php
/**
 * Public study-abroad budget, document checklist, and course finder tools.
 *
 * @package Advit_EMS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Advit_Study_Abroad_Tools {

	private const REST_NAMESPACE = 'advit/v1';

	/**
	 * Register front-end tools and the read-only course finder endpoint.
	 *
	 * @return void
	 */
	public static function init(): void {
		add_shortcode( 'advit_study_abroad_tools', array( __CLASS__, 'render_tools' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
	}

	/**
	 * Load front-end assets only for the public Tools page.
	 *
	 * @return void
	 */
	public static function enqueue_assets(): void {
		if ( ! is_page( 'free-mock-tests' ) && ! is_page_template( 'templates/template-mock-tests.php' ) ) {
			return;
		}
		wp_enqueue_style( 'advit-study-abroad-tools', ADVIT_EMS_URL . 'assets/study-abroad-tools.css', array(), ADVIT_EMS_VERSION );
		wp_enqueue_script( 'advit-study-abroad-tools', ADVIT_EMS_URL . 'assets/study-abroad-tools.js', array(), ADVIT_EMS_VERSION, true );
	}

	/**
	 * Register public query endpoint for staff-entered course eligibility criteria.
	 *
	 * @return void
	 */
	public static function register_routes(): void {
		register_rest_route(
			self::REST_NAMESPACE,
			'/course-finder',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'find_courses' ),
				'permission_callback' => '__return_true',
			)
		);
	}

	/**
	 * Render three interactive study-abroad tools.
	 *
	 * @return string
	 */
	public static function render_tools(): string {
		$all_settings = Advit_Website_Store::get_all();
		$countries    = Advit_Website_Schema::sanitize_study_tools( (array) ( $all_settings['study_tools'] ?? array() ) );
		ob_start();
		?>
		<div class="advit-study-tools">
			<section class="advit-study-tool" id="cost-visa-calculator" aria-labelledby="advit-cost-title">
				<div class="advit-study-tool__heading">
					<span><?php esc_html_e( 'PLAN YOUR BUDGET', 'advit-ems' ); ?></span>
					<h2 id="advit-cost-title"><?php esc_html_e( 'Cost & Visa Funds Calculator', 'advit-ems' ); ?></h2>
					<p><?php esc_html_e( 'Estimate tuition and living costs, then view an approximate NPR conversion using the latest available daily exchange rate.', 'advit-ems' ); ?></p>
				</div>
				<div class="advit-study-tool__layout">
					<form class="advit-study-tool__form" data-advit-cost-calculator>
						<label><?php esc_html_e( 'Destination country', 'advit-ems' ); ?>
							<select data-advit-country>
								<?php self::render_country_options( $countries ); ?>
							</select>
						</label>
						<label><?php esc_html_e( 'Estimated tuition per year', 'advit-ems' ); ?>
							<input type="number" min="0" step="0.01" value="0" data-advit-tuition>
						</label>
						<label><?php esc_html_e( 'Study duration (years)', 'advit-ems' ); ?>
							<input type="number" min="1" max="10" step="0.5" value="1" data-advit-duration>
						</label>
						<label><?php esc_html_e( 'Additional one-time budget', 'advit-ems' ); ?>
							<input type="number" min="0" step="0.01" value="0" data-advit-extra>
						</label>
						<p class="advit-study-tool__reference" data-advit-financial-reference></p>
						<p class="advit-study-tool__source" data-advit-financial-source></p>
					</form>
					<div class="advit-study-tool__result" aria-live="polite">
						<span><?php esc_html_e( 'Estimated total budget', 'advit-ems' ); ?></span>
						<strong data-advit-total>—</strong>
						<span data-advit-npr-label><?php esc_html_e( 'Approximate NPR equivalent', 'advit-ems' ); ?></span>
						<strong data-advit-npr>—</strong>
						<p data-advit-fx-status role="status"><?php esc_html_e( 'Loading the latest exchange rate…', 'advit-ems' ); ?></p>
						<button class="advit-study-tool__retry" type="button" data-advit-fx-retry><?php esc_html_e( 'Retry exchange rate', 'advit-ems' ); ?></button>
					</div>
				</div>
				<p class="advit-study-tool__disclaimer"><?php esc_html_e( 'Planning estimate only, not a visa decision or financial advice. Government requirements and institution tuition can change; verify amounts using the linked official source before applying.', 'advit-ems' ); ?></p>
			</section>

			<section class="advit-study-tool" id="document-checklists" aria-labelledby="advit-checklist-title">
				<div class="advit-study-tool__heading">
					<span><?php esc_html_e( 'GET ORGANIZED', 'advit-ems' ); ?></span>
					<h2 id="advit-checklist-title"><?php esc_html_e( 'Study Abroad Document Checklist', 'advit-ems' ); ?></h2>
					<p><?php esc_html_e( 'Choose a destination to see the checklist currently maintained by the ADVIT team.', 'advit-ems' ); ?></p>
				</div>
				<div class="advit-study-tool__form advit-study-checklist" data-advit-checklist>
					<label><?php esc_html_e( 'Destination country', 'advit-ems' ); ?>
						<select data-advit-country>
							<?php self::render_country_options( $countries ); ?>
						</select>
					</label>
					<ul class="advit-study-checklist__items" data-advit-checklist-items aria-live="polite"></ul>
					<p class="advit-study-tool__source" data-advit-checklist-source></p>
				</div>
				<p class="advit-study-tool__disclaimer"><?php esc_html_e( 'This is a preparation aid, not a complete or official immigration checklist. Requirements depend on the student and can change; follow current instructions from the relevant government and institution.', 'advit-ems' ); ?></p>
			</section>

			<section class="advit-study-tool" id="eligibility-course-finder" aria-labelledby="advit-finder-title">
				<div class="advit-study-tool__heading">
					<span><?php esc_html_e( 'EXPLORE OPTIONS', 'advit-ems' ); ?></span>
					<h2 id="advit-finder-title"><?php esc_html_e( 'Eligibility & Course Finder', 'advit-ems' ); ?></h2>
					<p><?php esc_html_e( 'Compare your scores and study gap with course requirements entered by the ADVIT team.', 'advit-ems' ); ?></p>
				</div>
				<form class="advit-study-tool__form advit-course-finder" data-advit-course-finder data-endpoint="<?php echo esc_url( rest_url( self::REST_NAMESPACE . '/course-finder' ) ); ?>">
					<label><?php esc_html_e( 'Destination country', 'advit-ems' ); ?>
						<select name="country" required><?php self::render_country_options( $countries ); ?></select>
					</label>
					<label><?php esc_html_e( 'Your GPA', 'advit-ems' ); ?>
						<input type="number" name="gpa" min="0" max="100" step="0.01" required>
					</label>
					<label><?php esc_html_e( 'GPA scale maximum', 'advit-ems' ); ?>
						<select name="gpa_scale" required>
							<option value="4">4.0</option><option value="5">5.0</option><option value="10">10.0</option><option value="100">100</option>
						</select>
					</label>
					<label><?php esc_html_e( 'English test', 'advit-ems' ); ?>
						<select name="test" data-advit-english-test required>
							<option value="ielts">IELTS</option><option value="pte">PTE Academic</option>
						</select>
					</label>
					<label><?php esc_html_e( 'Your overall score', 'advit-ems' ); ?>
						<input type="number" name="score" min="0" max="9" step="0.5" value="6.5" data-advit-test-score required>
					</label>
					<label><?php esc_html_e( 'Study gap (years)', 'advit-ems' ); ?>
						<input type="number" name="gap" min="0" max="50" step="1" value="0" required>
					</label>
					<button class="advit-btn advit-btn-primary" type="submit"><?php esc_html_e( 'Find matching courses', 'advit-ems' ); ?></button>
				</form>
				<div class="advit-course-finder__results" data-advit-course-results aria-live="polite"></div>
				<p class="advit-study-tool__disclaimer"><?php esc_html_e( 'A match only means your entered details meet the minimum criteria currently listed by ADVIT. It is not an admission offer, eligibility guarantee, or visa outcome; institutions make final decisions.', 'advit-ems' ); ?></p>
			</section>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Render country options with only sanitized public data attached.
	 *
	 * @param array<string, array<string, mixed>> $countries Countries settings.
	 * @return void
	 */
	private static function render_country_options( array $countries ): void {
		foreach ( $countries as $key => $country ) {
			$public_data = array(
				'currency'                => (string) $country['currency'],
				'annual_living_funds'     => (float) $country['annual_living_funds'],
				'annual_tuition_estimate' => (float) $country['annual_tuition_estimate'],
				'additional_funds'        => (float) $country['additional_funds'],
				'source_url'              => (string) $country['source_url'],
				'verified_date'           => (string) $country['verified_date'],
				'documents'               => (array) $country['documents'],
			);
			?>
			<option value="<?php echo esc_attr( $key ); ?>" data-advit-country-data="<?php echo esc_attr( (string) wp_json_encode( $public_data ) ); ?>"><?php echo esc_html( (string) $country['name'] ); ?></option>
			<?php
		}
	}

	/**
	 * Search published university course records against entered minimum criteria.
	 *
	 * @param WP_REST_Request $request Request values.
	 * @return array|WP_Error
	 */
	public static function find_courses( WP_REST_Request $request ): array|WP_Error {
		$defaults = Advit_Website_Schema::get_study_tools_defaults();
		$country_key = sanitize_key( (string) $request->get_param( 'country' ) );
		$country = $defaults[ $country_key ]['name'] ?? '';
		$gpa = (float) $request->get_param( 'gpa' );
		$gpa_scale = (float) $request->get_param( 'gpa_scale' );
		$test = sanitize_key( (string) $request->get_param( 'test' ) );
		$score = (float) $request->get_param( 'score' );
		$gap = (int) $request->get_param( 'gap' );
		$scale_options = array( 4.0, 5.0, 10.0, 100.0 );
		if ( '' === $country || $gpa < 0 || ! in_array( $gpa_scale, $scale_options, true ) || $gpa > $gpa_scale || ! in_array( $test, array( 'ielts', 'pte' ), true ) || $gap < 0 || $gap > 50 ) {
			return new WP_Error( 'advit_invalid_finder_input', __( 'Check the destination, GPA scale, test type, and score values, then try again.', 'advit-ems' ), array( 'status' => 400 ) );
		}
		if ( ( 'ielts' === $test && ( $score <= 0 || $score > 9 ) ) || ( 'pte' === $test && ( $score < 10 || $score > 90 ) ) ) {
			return new WP_Error( 'advit_invalid_finder_score', __( 'Enter a valid overall IELTS or PTE score.', 'advit-ems' ), array( 'status' => 400 ) );
		}

		global $wpdb;
		$english_column = 'ielts' === $test ? 'minimum_ielts' : 'minimum_pte';
		$query = $wpdb->prepare(
			"SELECT name, country, course_name, program_areas, description, website_url, minimum_gpa, gpa_scale_max, minimum_ielts, minimum_pte, max_study_gap_years
			FROM {$wpdb->prefix}advit_abroad_universities
			WHERE is_active = 1 AND country = %s AND course_name <> ''
			AND {$english_column} IS NOT NULL AND {$english_column} <= %f
			AND (minimum_gpa IS NULL OR (gpa_scale_max = %f AND minimum_gpa <= %f))
			AND (max_study_gap_years IS NULL OR max_study_gap_years >= %d)
			ORDER BY name, course_name LIMIT 40",
			$country,
			$score,
			$gpa_scale,
			$gpa,
			$gap
		);
		$rows = $wpdb->get_results( $query, ARRAY_A );
		$results = array();
		foreach ( is_array( $rows ) ? $rows : array() as $row ) {
			$results[] = array(
				'university' => sanitize_text_field( (string) ( $row['name'] ?? '' ) ),
				'country' => sanitize_text_field( (string) ( $row['country'] ?? '' ) ),
				'course' => sanitize_text_field( (string) ( $row['course_name'] ?? '' ) ),
				'program_areas' => sanitize_text_field( (string) ( $row['program_areas'] ?? '' ) ),
				'description' => sanitize_textarea_field( (string) ( $row['description'] ?? '' ) ),
				'website_url' => esc_url_raw( (string) ( $row['website_url'] ?? '' ), array( 'https' ) ),
				'minimum_gpa' => null === $row['minimum_gpa'] ? null : (float) $row['minimum_gpa'],
				'gpa_scale_max' => null === $row['gpa_scale_max'] ? null : (float) $row['gpa_scale_max'],
				'minimum_ielts' => null === $row['minimum_ielts'] ? null : (float) $row['minimum_ielts'],
				'minimum_pte' => null === $row['minimum_pte'] ? null : (float) $row['minimum_pte'],
				'maximum_study_gap' => null === $row['max_study_gap_years'] ? null : (int) $row['max_study_gap_years'],
			);
		}
		return $results;
	}
}
