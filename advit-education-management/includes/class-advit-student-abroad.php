<?php
/**
 * Student study-abroad planning, application tracking, and private documents.
 *
 * @package Advit_EMS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Advit_Student_Abroad {

	private const STAGES = array(
		'profile' => 'Profile & plan',
		'documents' => 'Documents',
		'applied' => 'University applied',
		'offer' => 'Offer pending',
		'visa' => 'Visa process',
		'complete' => 'Journey complete',
	);

	private const DOCUMENT_TYPES = array(
		'passport' => 'Passport',
		'academic_transcript' => 'Academic transcripts',
		'english_test' => 'English test result',
		'statement_of_purpose' => 'Statement of purpose',
		'recommendation' => 'Recommendation letter',
		'financial' => 'Financial document',
		'other' => 'Other',
	);

	private const COUNSELLING_SERVICES = array(
		'study_plan' => 'Study plan and destination',
		'university_shortlist' => 'University shortlisting',
		'application_review' => 'Application review',
		'scholarship' => 'Scholarship guidance',
		'visa' => 'Visa guidance',
		'accommodation' => 'Accommodation guidance',
		'other' => 'Other',
	);

	private const MAX_DOCUMENT_SIZE = 4194304;
	private const MAX_DOCUMENTS_PER_APPLICATION = 12;

	public static function init(): void {
		add_action( 'admin_post_advit_abroad_create_application', array( __CLASS__, 'handle_create_application' ) );
		add_action( 'admin_post_advit_abroad_upload_document', array( __CLASS__, 'handle_upload_document' ) );
		add_action( 'admin_post_advit_abroad_counselling_request', array( __CLASS__, 'handle_counselling_request' ) );
		add_action( 'admin_post_advit_abroad_download_document', array( __CLASS__, 'handle_download_document' ) );
		add_action( 'admin_post_advit_abroad_add_university', array( __CLASS__, 'handle_add_university' ) );
		add_action( 'admin_post_advit_abroad_toggle_university', array( __CLASS__, 'handle_toggle_university' ) );
		add_action( 'admin_post_advit_abroad_update_application', array( __CLASS__, 'handle_update_application' ) );
		add_action( 'admin_post_advit_abroad_review_document', array( __CLASS__, 'handle_review_document' ) );
		add_action( 'admin_post_advit_abroad_update_counselling', array( __CLASS__, 'handle_update_counselling' ) );
	}

	public static function render_student_dashboard( int $student_record_id ): void {
		global $wpdb;
		$student = self::current_student_record( $student_record_id );
		if ( ! $student ) {
			return;
		}

		$user_id = get_current_user_id();
		$applications = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id, university_id, university_name, country, program, intake, stage, created_at, updated_at FROM {$wpdb->prefix}advit_abroad_applications WHERE student_user_id = %d ORDER BY updated_at DESC, id DESC",
				$user_id
			)
		);
		$universities = $wpdb->get_results(
			"SELECT id, name, country, course_name, program_areas, description, website_url FROM {$wpdb->prefix}advit_abroad_universities WHERE is_active = 1 ORDER BY country, name, course_name LIMIT 60"
		);
		$documents = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT d.id, d.application_id, d.document_type, d.original_name, d.file_size, d.review_status, d.review_note, d.created_at, a.university_name FROM {$wpdb->prefix}advit_abroad_documents d INNER JOIN {$wpdb->prefix}advit_abroad_applications a ON a.id = d.application_id WHERE d.student_user_id = %d ORDER BY d.created_at DESC LIMIT 50",
				$user_id
			)
		);
		$counselling = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id, service_type, preferred_date, preferred_time, status, staff_note, created_at FROM {$wpdb->prefix}advit_abroad_counselling WHERE student_user_id = %d ORDER BY created_at DESC LIMIT 8",
				$user_id
			)
		);
		$events = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id, title, event_type, event_date, start_time, description FROM {$wpdb->prefix}advit_booking_events WHERE status = 'published' AND is_demo = 0 AND event_date >= %s ORDER BY event_date ASC, start_time ASC LIMIT 3",
				current_time( 'Y-m-d' )
			)
		);
		$status = isset( $_GET['abroad_status'] ) && is_string( $_GET['abroad_status'] ) ? sanitize_key( wp_unslash( $_GET['abroad_status'] ) ) : '';
		?>
		<section class="advit-abroad-dashboard" id="advit-dashboard-abroad" aria-labelledby="advit-abroad-title">
			<header class="advit-abroad-hero">
				<div>
					<span class="advit-abroad-eyebrow"><?php esc_html_e( 'YOUR NEXT CHAPTER', 'advit-ems' ); ?></span>
					<h2 id="advit-abroad-title"><?php esc_html_e( 'Plan your study abroad journey', 'advit-ems' ); ?></h2>
					<p><?php printf( esc_html__( 'Welcome, %1$s · Student ID %2$s', 'advit-ems' ), esc_html( $student->full_name ), esc_html( $student->student_code ) ); ?></p>
					<?php if ( '' !== (string) $student->target_country ) : ?><span class="advit-abroad-destination"><?php printf( esc_html__( 'Current goal: %s', 'advit-ems' ), esc_html( $student->target_country ) ); ?></span><?php endif; ?>
				</div>
				<div class="advit-abroad-hero-art" aria-hidden="true"><span>ADVIT</span><strong>✈</strong></div>
			</header>

			<?php self::render_notice( $status ); ?>

			<nav class="advit-abroad-quick-actions" aria-label="<?php esc_attr_e( 'Study abroad quick actions', 'advit-ems' ); ?>">
				<a href="#advit-abroad-universities"><span aria-hidden="true">⌕</span><?php esc_html_e( 'Explore universities', 'advit-ems' ); ?></a>
				<a href="#advit-abroad-counselling"><span aria-hidden="true">◷</span><?php esc_html_e( 'Book counselling', 'advit-ems' ); ?></a>
				<a href="#advit-abroad-documents"><span aria-hidden="true">↑</span><?php esc_html_e( 'Upload documents', 'advit-ems' ); ?></a>
				<a href="#advit-abroad-applications"><span aria-hidden="true">✓</span><?php esc_html_e( 'Track application', 'advit-ems' ); ?></a>
			</nav>

			<section class="advit-abroad-section" id="advit-abroad-applications" aria-labelledby="advit-abroad-applications-title">
				<div class="advit-abroad-section-heading"><div><span class="advit-abroad-kicker"><?php esc_html_e( 'YOUR PROGRESS', 'advit-ems' ); ?></span><h3 id="advit-abroad-applications-title"><?php esc_html_e( 'My applications', 'advit-ems' ); ?></h3></div><span class="advit-abroad-count"><?php echo esc_html( (string) count( $applications ) ); ?> <?php esc_html_e( 'tracked', 'advit-ems' ); ?></span></div>
				<?php if ( empty( $applications ) ) : ?>
					<div class="advit-abroad-empty"><strong><?php esc_html_e( 'Start with your first university plan', 'advit-ems' ); ?></strong><p><?php esc_html_e( 'Add your destination, university, program, and intake below. Your ADVIT counsellor will update the milestones as your application progresses.', 'advit-ems' ); ?></p></div>
				<?php else : ?>
					<div class="advit-abroad-application-list">
						<?php foreach ( $applications as $application ) : ?>
							<?php self::render_application_card( $application ); ?>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
				<div class="advit-abroad-panel advit-abroad-form-panel">
					<h4><?php esc_html_e( 'Add an application to track', 'advit-ems' ); ?></h4>
					<form class="advit-portal-form advit-abroad-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<?php wp_nonce_field( 'advit_abroad_create_application' ); ?>
						<input type="hidden" name="action" value="advit_abroad_create_application">
						<label><?php esc_html_e( 'Choose a listed university (optional)', 'advit-ems' ); ?><select name="university_id"><option value="0"><?php esc_html_e( 'I will enter a university below', 'advit-ems' ); ?></option><?php foreach ( $universities as $university ) : ?><option value="<?php echo esc_attr( (string) $university->id ); ?>"><?php echo esc_html( $university->name . ( '' !== (string) $university->course_name ? ' · ' . $university->course_name : '' ) . ' · ' . $university->country ); ?></option><?php endforeach; ?></select></label>
						<label><?php esc_html_e( 'University name (if not listed)', 'advit-ems' ); ?><input name="university_name" maxlength="180"></label>
						<label><?php esc_html_e( 'Destination country (if not listed)', 'advit-ems' ); ?><input name="country" maxlength="100" value="<?php echo esc_attr( (string) $student->target_country ); ?>"></label>
						<label><?php esc_html_e( 'Program / course', 'advit-ems' ); ?><input name="program" maxlength="180" required></label>
						<label><?php esc_html_e( 'Target intake', 'advit-ems' ); ?><input type="month" name="intake" required></label>
						<button class="advit-portal-button" type="submit"><?php esc_html_e( 'Create application tracker', 'advit-ems' ); ?></button>
					</form>
				</div>
			</section>

			<section class="advit-abroad-section" id="advit-abroad-universities" aria-labelledby="advit-abroad-universities-title">
				<div class="advit-abroad-section-heading"><div><span class="advit-abroad-kicker"><?php esc_html_e( 'EXPLORE OPTIONS', 'advit-ems' ); ?></span><h3 id="advit-abroad-universities-title"><?php esc_html_e( 'Universities to explore', 'advit-ems' ); ?></h3></div><a href="<?php echo esc_url( self::education_consulting_url() ); ?>"><?php esc_html_e( 'Study abroad guidance', 'advit-ems' ); ?> →</a></div>
				<?php if ( empty( $universities ) ) : ?>
					<div class="advit-abroad-empty"><p><?php esc_html_e( 'University choices are being prepared. You can still add any university to your tracker or request a shortlist from an ADVIT counsellor.', 'advit-ems' ); ?></p><a class="advit-portal-button" href="#advit-abroad-counselling"><?php esc_html_e( 'Request a university shortlist', 'advit-ems' ); ?></a></div>
				<?php else : ?>
					<div class="advit-abroad-university-grid">
						<?php foreach ( $universities as $university ) : ?>
							<article class="advit-abroad-university-card">
								<div class="advit-abroad-university-mark" aria-hidden="true">U</div>
								<span><?php echo esc_html( $university->country ); ?></span>
								<h4><?php echo esc_html( $university->name ); ?></h4>
								<?php if ( '' !== (string) $university->program_areas ) : ?><p><?php echo esc_html( $university->program_areas ); ?></p><?php endif; ?>
								<?php if ( '' !== (string) $university->description ) : ?><p><?php echo esc_html( $university->description ); ?></p><?php endif; ?>
								<div class="advit-abroad-university-actions">
									<?php if ( '' !== (string) $university->website_url ) : ?><a href="<?php echo esc_url( $university->website_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Official website', 'advit-ems' ); ?></a><?php endif; ?>
									<a href="#advit-abroad-applications"><?php esc_html_e( 'Track an application', 'advit-ems' ); ?> →</a>
								</div>
							</article>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			</section>

			<div class="advit-abroad-two-column">
				<section class="advit-abroad-section advit-abroad-panel" id="advit-abroad-documents" aria-labelledby="advit-abroad-documents-title">
					<div class="advit-abroad-section-heading"><div><span class="advit-abroad-kicker"><?php esc_html_e( 'PRIVATE CHECKLIST', 'advit-ems' ); ?></span><h3 id="advit-abroad-documents-title"><?php esc_html_e( 'Documents', 'advit-ems' ); ?></h3></div></div>
					<?php if ( empty( $applications ) ) : ?>
						<p><?php esc_html_e( 'Create an application tracker before uploading documents.', 'advit-ems' ); ?></p>
					<?php else : ?>
						<form class="advit-portal-form advit-abroad-form" method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
							<?php wp_nonce_field( 'advit_abroad_upload_document' ); ?>
							<input type="hidden" name="action" value="advit_abroad_upload_document">
							<label><?php esc_html_e( 'Application', 'advit-ems' ); ?><select name="application_id" required><?php foreach ( $applications as $application ) : ?><option value="<?php echo esc_attr( (string) $application->id ); ?>"><?php echo esc_html( $application->university_name . ' · ' . $application->country ); ?></option><?php endforeach; ?></select></label>
							<label><?php esc_html_e( 'Document type', 'advit-ems' ); ?><select name="document_type" required><?php foreach ( self::DOCUMENT_TYPES as $key => $label ) : ?><option value="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></option><?php endforeach; ?></select></label>
							<label><?php esc_html_e( 'Choose PDF, JPG, or PNG (max 4 MB)', 'advit-ems' ); ?><input type="file" name="document" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" required></label>
							<button class="advit-portal-button" type="submit"><?php esc_html_e( 'Upload securely', 'advit-ems' ); ?></button>
						</form>
					<?php endif; ?>
					<?php if ( ! empty( $documents ) ) : ?>
						<ul class="advit-abroad-document-list">
							<?php foreach ( $documents as $document ) : ?>
								<li><span><strong><?php echo esc_html( self::DOCUMENT_TYPES[ $document->document_type ] ?? __( 'Document', 'advit-ems' ) ); ?></strong><small><?php echo esc_html( $document->original_name . ' · ' . $document->university_name ); ?></small></span><span class="advit-abroad-document-status is-<?php echo esc_attr( sanitize_html_class( $document->review_status ) ); ?>"><?php echo esc_html( self::document_status_label( $document->review_status ) ); ?></span><?php if ( '' !== (string) $document->review_note ) : ?><small class="advit-abroad-review-note"><?php echo esc_html( $document->review_note ); ?></small><?php endif; ?><a href="<?php echo esc_url( self::document_download_url( (int) $document->id ) ); ?>"><?php esc_html_e( 'Download', 'advit-ems' ); ?></a></li>
							<?php endforeach; ?>
						</ul>
					<?php else : ?>
						<p class="advit-abroad-muted"><?php esc_html_e( 'Your uploaded documents will appear here with their review status.', 'advit-ems' ); ?></p>
					<?php endif; ?>
					<p class="advit-abroad-privacy"><?php esc_html_e( 'Documents are stored in the ADVIT database and can only be downloaded by you or an authorized administrator. Do not upload documents that are not required for your application.', 'advit-ems' ); ?></p>
				</section>

				<section class="advit-abroad-section advit-abroad-panel" id="advit-abroad-counselling" aria-labelledby="advit-abroad-counselling-title">
					<div class="advit-abroad-section-heading"><div><span class="advit-abroad-kicker"><?php esc_html_e( 'TALK TO ADVIT', 'advit-ems' ); ?></span><h3 id="advit-abroad-counselling-title"><?php esc_html_e( 'Book counselling', 'advit-ems' ); ?></h3></div></div>
					<p><?php esc_html_e( 'Send a preferred date and the counselling topic. ADVIT will confirm the appointment with you.', 'advit-ems' ); ?></p>
					<form class="advit-portal-form advit-abroad-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<?php wp_nonce_field( 'advit_abroad_counselling_request' ); ?>
						<input type="hidden" name="action" value="advit_abroad_counselling_request">
						<label><?php esc_html_e( 'Counselling topic', 'advit-ems' ); ?><select name="service_type"><?php foreach ( self::COUNSELLING_SERVICES as $key => $label ) : ?><option value="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></option><?php endforeach; ?></select></label>
						<label><?php esc_html_e( 'Preferred date (optional)', 'advit-ems' ); ?><input type="date" name="preferred_date" min="<?php echo esc_attr( current_time( 'Y-m-d' ) ); ?>"></label>
						<label><?php esc_html_e( 'Preferred time (optional)', 'advit-ems' ); ?><input type="time" name="preferred_time"></label>
						<label><?php esc_html_e( 'What would you like help with?', 'advit-ems' ); ?><textarea name="message" rows="3" maxlength="1000"></textarea></label>
						<button class="advit-portal-button" type="submit"><?php esc_html_e( 'Request counselling', 'advit-ems' ); ?></button>
					</form>
					<?php if ( ! empty( $counselling ) ) : ?>
						<div class="advit-abroad-counselling-history"><h4><?php esc_html_e( 'Your requests', 'advit-ems' ); ?></h4>
							<?php foreach ( $counselling as $request ) : ?>
								<p><strong><?php echo esc_html( self::COUNSELLING_SERVICES[ $request->service_type ] ?? __( 'Counselling', 'advit-ems' ) ); ?></strong><span><?php echo esc_html( ucfirst( $request->status ) . ( $request->preferred_date ? ' · ' . $request->preferred_date : '' ) ); ?></span><?php if ( '' !== (string) $request->staff_note ) : ?><small><?php echo esc_html( $request->staff_note ); ?></small><?php endif; ?></p>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>
				</section>
			</div>

			<div class="advit-abroad-two-column">
				<section class="advit-abroad-section advit-abroad-panel" id="advit-abroad-events" aria-labelledby="advit-abroad-events-title">
					<div class="advit-abroad-section-heading"><div><span class="advit-abroad-kicker"><?php esc_html_e( 'LEARN & CONNECT', 'advit-ems' ); ?></span><h3 id="advit-abroad-events-title"><?php esc_html_e( 'Upcoming events', 'advit-ems' ); ?></h3></div></div>
					<?php if ( empty( $events ) ) : ?>
						<p><?php esc_html_e( 'No upcoming events are published right now. Check the ADVIT website for new dates.', 'advit-ems' ); ?></p>
					<?php else : ?>
						<ul class="advit-abroad-event-list">
							<?php foreach ( $events as $event ) : ?>
								<li><span class="advit-abroad-event-date"><?php echo esc_html( wp_date( 'M j', strtotime( $event->event_date ), wp_timezone() ) ); ?></span><span><strong><?php echo esc_html( $event->title ); ?></strong><small><?php echo esc_html( ( 'mock_test' === $event->event_type ? __( 'Mock test', 'advit-ems' ) : __( 'Demo class', 'advit-ems' ) ) . ' · ' . wp_date( get_option( 'time_format' ), strtotime( $event->event_date . ' ' . $event->start_time ), wp_timezone() ) ); ?></small></span></li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
					<p><a href="<?php echo esc_url( self::education_consulting_url() ); ?>"><?php esc_html_e( 'Explore study abroad resources', 'advit-ems' ); ?> →</a></p>
				</section>
				<section class="advit-abroad-section advit-abroad-panel" id="advit-abroad-services" aria-labelledby="advit-abroad-services-title">
					<div class="advit-abroad-section-heading"><div><span class="advit-abroad-kicker"><?php esc_html_e( 'ADVIT SUPPORT', 'advit-ems' ); ?></span><h3 id="advit-abroad-services-title"><?php esc_html_e( 'Services for your journey', 'advit-ems' ); ?></h3></div></div>
					<div class="advit-abroad-service-grid">
						<?php foreach ( array( 'Study abroad counselling', 'University applications', 'Scholarship guidance', 'Visa support', 'Accommodation planning', 'Pre-departure support' ) as $index => $service ) : ?>
							<a href="#advit-abroad-counselling"><span class="advit-abroad-service-icon service-<?php echo esc_attr( (string) ( $index + 1 ) ); ?>" aria-hidden="true"><?php echo esc_html( array( '✈', '▤', '★', '◉', '⌂', '➜' )[ $index ] ); ?></span><strong><?php echo esc_html( $service ); ?></strong></a>
						<?php endforeach; ?>
					</div>
				</section>
			</div>
			<section class="advit-abroad-help" aria-label="<?php esc_attr_e( 'ADVIT support', 'advit-ems' ); ?>">
				<div><span class="advit-abroad-eyebrow"><?php esc_html_e( 'NEED HELP?', 'advit-ems' ); ?></span><h3><?php esc_html_e( 'Your counsellor is here to help', 'advit-ems' ); ?></h3><p><?php esc_html_e( 'Ask about destination planning, applications, scholarships, or your next step.', 'advit-ems' ); ?></p></div>
				<a class="advit-portal-button" href="<?php echo esc_url( home_url( '/contact-us/' ) ); ?>"><?php esc_html_e( 'Contact ADVIT', 'advit-ems' ); ?> →</a>
			</section>
		</section>
		<?php
	}

	public static function render_admin_panel(): void {
		if ( ! self::can_manage() ) {
			return;
		}
		global $wpdb;
		$universities = $wpdb->get_results( "SELECT id, name, country, course_name, program_areas, website_url, minimum_gpa, gpa_scale_max, minimum_ielts, minimum_pte, max_study_gap_years, is_active FROM {$wpdb->prefix}advit_abroad_universities ORDER BY country, name, course_name LIMIT 100" );
		$applications = $wpdb->get_results(
			"SELECT a.*, s.full_name, s.student_code FROM {$wpdb->prefix}advit_abroad_applications a LEFT JOIN {$wpdb->prefix}advit_students s ON s.id = a.student_record_id ORDER BY a.updated_at DESC LIMIT 100"
		);
		$documents = $wpdb->get_results(
			"SELECT d.id, d.application_id, d.document_type, d.original_name, d.review_status, d.created_at, a.university_name, s.full_name, s.student_code FROM {$wpdb->prefix}advit_abroad_documents d INNER JOIN {$wpdb->prefix}advit_abroad_applications a ON a.id = d.application_id LEFT JOIN {$wpdb->prefix}advit_students s ON s.id = a.student_record_id ORDER BY d.created_at DESC LIMIT 100"
		);
		$counselling = $wpdb->get_results(
			"SELECT c.*, u.display_name, s.student_code FROM {$wpdb->prefix}advit_abroad_counselling c LEFT JOIN {$wpdb->users} u ON u.ID = c.student_user_id LEFT JOIN {$wpdb->prefix}advit_students s ON s.user_id = c.student_user_id ORDER BY c.created_at DESC LIMIT 100"
		);
		?>
		<section class="advit-portal-card advit-abroad-admin" id="advit-dashboard-abroad-admin" aria-labelledby="advit-abroad-admin-title">
			<span class="advit-abroad-kicker"><?php esc_html_e( 'COUNSELLOR WORKSPACE', 'advit-ems' ); ?></span>
			<h2 id="advit-abroad-admin-title"><?php esc_html_e( 'Study-abroad applications', 'advit-ems' ); ?></h2>
			<p><?php esc_html_e( 'Manage the university shortlist, application milestones, private document reviews, and counselling requests.', 'advit-ems' ); ?></p>
			<?php self::render_admin_notice(); ?>
			<div class="advit-abroad-admin-form-panel">
				<h3><?php esc_html_e( 'Add a university or eligible course record', 'advit-ems' ); ?></h3>
				<form class="advit-portal-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<?php wp_nonce_field( 'advit_abroad_add_university' ); ?><input type="hidden" name="action" value="advit_abroad_add_university">
					<label><?php esc_html_e( 'University name', 'advit-ems' ); ?><input name="name" maxlength="180" required></label>
					<label><?php esc_html_e( 'Country', 'advit-ems' ); ?><select name="country" required><?php foreach ( Advit_Website_Schema::get_study_tools_defaults() as $country_data ) : ?><option value="<?php echo esc_attr( (string) $country_data['name'] ); ?>"><?php echo esc_html( (string) $country_data['name'] ); ?></option><?php endforeach; ?></select></label>
					<label><?php esc_html_e( 'Course name (required to appear in the course finder)', 'advit-ems' ); ?><input name="course_name" maxlength="180"></label>
					<label><?php esc_html_e( 'Program areas (optional)', 'advit-ems' ); ?><input name="program_areas" maxlength="255"></label>
					<label><?php esc_html_e( 'Minimum GPA (optional)', 'advit-ems' ); ?><input type="number" name="minimum_gpa" min="0" max="100" step="0.01"></label>
					<label><?php esc_html_e( 'GPA scale maximum', 'advit-ems' ); ?><select name="gpa_scale_max"><option value="4">4.0</option><option value="5">5.0</option><option value="10">10.0</option><option value="100">100</option></select></label>
					<label><?php esc_html_e( 'Minimum IELTS overall (optional)', 'advit-ems' ); ?><input type="number" name="minimum_ielts" min="1" max="9" step="0.5"></label>
					<label><?php esc_html_e( 'Minimum PTE Academic overall (optional)', 'advit-ems' ); ?><input type="number" name="minimum_pte" min="10" max="90" step="1"></label>
					<label><?php esc_html_e( 'Maximum acceptable study gap in years (optional)', 'advit-ems' ); ?><input type="number" name="max_study_gap_years" min="0" max="50" step="1"></label>
					<label><?php esc_html_e( 'Official HTTPS website (optional)', 'advit-ems' ); ?><input type="url" name="website_url" maxlength="500" placeholder="https://"></label>
					<label><?php esc_html_e( 'Short description (optional)', 'advit-ems' ); ?><textarea name="description" rows="2" maxlength="500"></textarea></label>
					<p class="description advit-abroad-form-help"><?php esc_html_e( 'For course-finder results, add a course name and at least one verified IELTS/PTE minimum. Students must enter GPA using the same scale shown here. Leave unknown criteria blank; do not guess.', 'advit-ems' ); ?></p>
					<button class="advit-portal-button" type="submit"><?php esc_html_e( 'Save university', 'advit-ems' ); ?></button>
				</form>
			</div>
			<div class="advit-abroad-admin-columns">
				<section class="advit-abroad-admin-panel">
					<h3><?php esc_html_e( 'University shortlist', 'advit-ems' ); ?></h3>
					<?php if ( empty( $universities ) ) : ?><p class="advit-abroad-empty-state"><?php esc_html_e( 'No universities have been added yet. Add a verified university above to make it available in the course finder.', 'advit-ems' ); ?></p><?php else : ?>
						<ul class="advit-abroad-admin-list"><?php foreach ( $universities as $university ) : ?><li><span><strong><?php echo esc_html( $university->name . ( '' !== (string) $university->course_name ? ' · ' . $university->course_name : '' ) ); ?></strong><small><?php echo esc_html( $university->country . ' · ' . ( $university->is_active ? __( 'Published', 'advit-ems' ) : __( 'Hidden', 'advit-ems' ) ) ); ?><?php if ( null !== $university->minimum_ielts || null !== $university->minimum_pte ) : ?> · <?php echo esc_html( ( null !== $university->minimum_ielts ? 'IELTS ' . $university->minimum_ielts : '' ) . ( null !== $university->minimum_ielts && null !== $university->minimum_pte ? ' / ' : '' ) . ( null !== $university->minimum_pte ? 'PTE ' . $university->minimum_pte : '' ) ); ?><?php endif; ?></small></span><form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><?php wp_nonce_field( 'advit_abroad_toggle_university_' . (int) $university->id ); ?><input type="hidden" name="action" value="advit_abroad_toggle_university"><input type="hidden" name="university_id" value="<?php echo esc_attr( (string) $university->id ); ?>"><input type="hidden" name="active" value="<?php echo esc_attr( $university->is_active ? '0' : '1' ); ?>"><button class="button" type="submit"><?php echo esc_html( $university->is_active ? __( 'Hide', 'advit-ems' ) : __( 'Publish', 'advit-ems' ) ); ?></button></form></li><?php endforeach; ?></ul>
					<?php endif; ?>
				</section>
				<section class="advit-abroad-admin-panel">
					<h3><?php esc_html_e( 'Student application progress', 'advit-ems' ); ?></h3>
					<?php if ( empty( $applications ) ) : ?><p class="advit-abroad-empty-state"><?php esc_html_e( 'No student applications have been started. Once a student starts an application, its current milestone will appear here.', 'advit-ems' ); ?></p><?php else : ?>
						<div class="advit-portal-table-wrap"><table class="advit-portal-table"><thead><tr><th><?php esc_html_e( 'Student / university', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Program / intake', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Current milestone', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Update', 'advit-ems' ); ?></th></tr></thead><tbody>
							<?php foreach ( $applications as $application ) : ?>
								<tr><td><?php echo esc_html( (string) $application->full_name . ' (' . (string) $application->student_code . ')' ); ?><br><strong><?php echo esc_html( $application->university_name . ' · ' . $application->country ); ?></strong></td><td><?php echo esc_html( $application->program . ' · ' . $application->intake ); ?></td><td><?php echo esc_html( self::STAGES[ $application->stage ] ?? __( 'Profile & plan', 'advit-ems' ) ); ?></td><td><form class="advit-abroad-inline-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><?php wp_nonce_field( 'advit_abroad_update_application_' . (int) $application->id ); ?><input type="hidden" name="action" value="advit_abroad_update_application"><input type="hidden" name="application_id" value="<?php echo esc_attr( (string) $application->id ); ?>"><select name="stage" aria-label="<?php echo esc_attr( sprintf( __( 'Milestone for %s', 'advit-ems' ), $application->university_name ) ); ?>"><?php foreach ( self::STAGES as $key => $label ) : ?><option value="<?php echo esc_attr( $key ); ?>" <?php selected( $application->stage, $key ); ?>><?php echo esc_html( $label ); ?></option><?php endforeach; ?></select><button class="button" type="submit"><?php esc_html_e( 'Save', 'advit-ems' ); ?></button></form></td></tr>
							<?php endforeach; ?>
						</tbody></table></div>
					<?php endif; ?>
				</section>
			</div>
			<h3><?php esc_html_e( 'Document review queue', 'advit-ems' ); ?></h3>
			<?php if ( empty( $documents ) ) : ?><p><?php esc_html_e( 'No documents are waiting for review.', 'advit-ems' ); ?></p><?php else : ?>
				<div class="advit-portal-table-wrap"><table class="advit-portal-table"><thead><tr><th><?php esc_html_e( 'Student / application', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Document', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Uploaded', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Review', 'advit-ems' ); ?></th></tr></thead><tbody>
					<?php foreach ( $documents as $document ) : ?>
						<tr><td><?php echo esc_html( (string) $document->full_name . ' (' . (string) $document->student_code . ')' ); ?><br><?php echo esc_html( $document->university_name ); ?></td><td><?php echo esc_html( self::DOCUMENT_TYPES[ $document->document_type ] ?? __( 'Document', 'advit-ems' ) ); ?><br><?php echo esc_html( $document->original_name ); ?></td><td><?php echo esc_html( $document->created_at ); ?></td><td><?php echo Advit_Admin::status_badge( (string) $document->review_status ); ?><br><a href="<?php echo esc_url( self::document_download_url( (int) $document->id ) ); ?>"><?php esc_html_e( 'Download securely', 'advit-ems' ); ?></a><form class="advit-abroad-inline-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><?php wp_nonce_field( 'advit_abroad_review_document_' . (int) $document->id ); ?><input type="hidden" name="action" value="advit_abroad_review_document"><input type="hidden" name="document_id" value="<?php echo esc_attr( (string) $document->id ); ?>"><select name="review_status"><option value="pending" <?php selected( $document->review_status, 'pending' ); ?>><?php esc_html_e( 'Pending', 'advit-ems' ); ?></option><option value="accepted" <?php selected( $document->review_status, 'accepted' ); ?>><?php esc_html_e( 'Accepted', 'advit-ems' ); ?></option><option value="needs_revision" <?php selected( $document->review_status, 'needs_revision' ); ?>><?php esc_html_e( 'Needs revision', 'advit-ems' ); ?></option></select><input name="review_note" maxlength="500" placeholder="<?php esc_attr_e( 'Optional note for student', 'advit-ems' ); ?>"><button class="button" type="submit"><?php esc_html_e( 'Save review', 'advit-ems' ); ?></button></form></td></tr>
					<?php endforeach; ?>
				</tbody></table></div>
			<?php endif; ?>
			<h3><?php esc_html_e( 'Counselling requests', 'advit-ems' ); ?></h3>
			<?php if ( empty( $counselling ) ) : ?><p><?php esc_html_e( 'No counselling requests yet.', 'advit-ems' ); ?></p><?php else : ?>
				<div class="advit-portal-table-wrap"><table class="advit-portal-table"><thead><tr><th><?php esc_html_e( 'Student', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Topic / preferred time', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Message', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Update status', 'advit-ems' ); ?></th></tr></thead><tbody>
					<?php foreach ( $counselling as $request ) : ?>
						<tr><td><?php echo esc_html( (string) $request->display_name . ' (' . (string) $request->student_code . ')' ); ?></td><td><?php echo esc_html( ( self::COUNSELLING_SERVICES[ $request->service_type ] ?? __( 'Other', 'advit-ems' ) ) . ( $request->preferred_date ? ' · ' . $request->preferred_date : '' ) . ( $request->preferred_time ? ' · ' . substr( $request->preferred_time, 0, 5 ) : '' ) ); ?><br><?php echo Advit_Admin::status_badge( (string) $request->status ); ?></td><td><?php echo esc_html( (string) $request->message ); ?></td><td><form class="advit-abroad-inline-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><?php wp_nonce_field( 'advit_abroad_update_counselling_' . (int) $request->id ); ?><input type="hidden" name="action" value="advit_abroad_update_counselling"><input type="hidden" name="request_id" value="<?php echo esc_attr( (string) $request->id ); ?>"><select name="status"><option value="pending" <?php selected( $request->status, 'pending' ); ?>><?php esc_html_e( 'Pending', 'advit-ems' ); ?></option><option value="confirmed" <?php selected( $request->status, 'confirmed' ); ?>><?php esc_html_e( 'Confirmed', 'advit-ems' ); ?></option><option value="completed" <?php selected( $request->status, 'completed' ); ?>><?php esc_html_e( 'Completed', 'advit-ems' ); ?></option><option value="cancelled" <?php selected( $request->status, 'cancelled' ); ?>><?php esc_html_e( 'Cancelled', 'advit-ems' ); ?></option></select><input name="staff_note" maxlength="500" placeholder="<?php esc_attr_e( 'Optional response', 'advit-ems' ); ?>"><button class="button" type="submit"><?php esc_html_e( 'Save', 'advit-ems' ); ?></button></form></td></tr>
					<?php endforeach; ?>
				</tbody></table></div>
			<?php endif; ?>
		</section>
		<?php
	}

	public static function handle_create_application(): void {
		check_admin_referer( 'advit_abroad_create_application' );
		$student = self::current_student_record();
		if ( ! $student ) {
			wp_die( esc_html__( 'An approved student account is required to create an application tracker.', 'advit-ems' ), '', array( 'response' => 403 ) );
		}

		global $wpdb;
		$user_id = get_current_user_id();
		$count = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}advit_abroad_applications WHERE student_user_id = %d", $user_id ) );
		if ( $count >= 10 ) {
			self::redirect_student( 'application_limit' );
		}
		$university_id = isset( $_POST['university_id'] ) ? absint( $_POST['university_id'] ) : 0;
		$university_name = self::post_string( 'university_name' );
		$country = self::post_string( 'country' );
		if ( $university_id > 0 ) {
			$university = $wpdb->get_row( $wpdb->prepare( "SELECT id, name, country FROM {$wpdb->prefix}advit_abroad_universities WHERE id = %d AND is_active = 1 LIMIT 1", $university_id ) );
			if ( ! $university ) {
				self::redirect_student( 'invalid_application' );
			}
			$university_name = (string) $university->name;
			$country = (string) $university->country;
		}
		$program = self::post_string( 'program' );
		$intake = self::post_string( 'intake' );
		if ( '' === $university_name || '' === $country || '' === $program || strlen( $university_name ) > 180 || strlen( $country ) > 100 || strlen( $program ) > 180 || ! preg_match( '/^\d{4}-(0[1-9]|1[0-2])$/', $intake ) ) {
			self::redirect_student( 'invalid_application' );
		}

		$now = current_time( 'mysql' );
		$inserted = $wpdb->insert(
			$wpdb->prefix . 'advit_abroad_applications',
			array(
				'student_user_id' => $user_id,
				'student_record_id' => (int) $student->id,
				'university_id' => $university_id,
				'university_name' => $university_name,
				'country' => $country,
				'program' => $program,
				'intake' => $intake,
				'stage' => 'profile',
				'created_at' => $now,
				'updated_at' => $now,
			),
			array( '%d', '%d', '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s' )
		);
		if ( false === $inserted ) {
			error_log( 'ADVIT study-abroad application could not be saved: ' . $wpdb->last_error );
			self::redirect_student( 'save_error' );
		}
		advit_audit( 'study_abroad_application_created', 'study_abroad', (int) $wpdb->insert_id, array( 'student_user_id' => $user_id, 'country' => $country ) );
		self::redirect_student( 'application_saved' );
	}

	public static function handle_upload_document(): void {
		$student = self::current_student_record();
		if ( ! $student ) {
			wp_die( esc_html__( 'An approved student account is required to upload application documents.', 'advit-ems' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'advit_abroad_upload_document' );
		$application_id = isset( $_POST['application_id'] ) ? absint( $_POST['application_id'] ) : 0;
		$document_type = isset( $_POST['document_type'] ) && is_string( $_POST['document_type'] ) ? sanitize_key( wp_unslash( $_POST['document_type'] ) ) : '';
		if ( ! isset( self::DOCUMENT_TYPES[ $document_type ] ) ) {
			self::redirect_student( 'document_error' );
		}

		global $wpdb;
		$user_id = get_current_user_id();
		if ( ! self::student_owns_application( $application_id, $user_id ) ) {
			wp_die( esc_html__( 'That application does not belong to your account.', 'advit-ems' ), '', array( 'response' => 403 ) );
		}
		$document_count = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}advit_abroad_documents WHERE application_id = %d", $application_id ) );
		if ( $document_count >= self::MAX_DOCUMENTS_PER_APPLICATION ) {
			self::redirect_student( 'document_limit' );
		}
		$file = $_FILES['document'] ?? null;
		if ( ! is_array( $file ) || ! isset( $file['error'], $file['tmp_name'], $file['name'], $file['size'] ) || UPLOAD_ERR_OK !== (int) $file['error'] || ! is_uploaded_file( (string) $file['tmp_name'] ) || (int) $file['size'] < 1 || (int) $file['size'] > self::MAX_DOCUMENT_SIZE ) {
			self::redirect_student( 'document_error' );
		}
		$name = sanitize_file_name( (string) $file['name'] );
		$extension = strtolower( pathinfo( $name, PATHINFO_EXTENSION ) );
		$extension_mimes = array( 'pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png' );
		if ( ! isset( $extension_mimes[ $extension ] ) || ! function_exists( 'finfo_open' ) ) {
			self::redirect_student( 'document_error' );
		}
		$finfo = finfo_open( FILEINFO_MIME_TYPE );
		$mime_type = $finfo ? finfo_file( $finfo, (string) $file['tmp_name'] ) : false;
		if ( $finfo ) {
			finfo_close( $finfo );
		}
		if ( ! is_string( $mime_type ) || $extension_mimes[ $extension ] !== $mime_type ) {
			self::redirect_student( 'document_error' );
		}
		$file_contents = file_get_contents( (string) $file['tmp_name'] );
		if ( false === $file_contents || strlen( $file_contents ) !== (int) $file['size'] ) {
			self::redirect_student( 'document_error' );
		}
		$now = current_time( 'mysql' );
		$inserted = $wpdb->insert(
			$wpdb->prefix . 'advit_abroad_documents',
			array(
				'application_id' => $application_id,
				'student_user_id' => $user_id,
				'document_type' => $document_type,
				'original_name' => $name,
				'mime_type' => $mime_type,
				'file_size' => strlen( $file_contents ),
				'file_data' => base64_encode( $file_contents ),
				'review_status' => 'pending',
				'created_at' => $now,
				'updated_at' => $now,
			),
			array( '%d', '%d', '%s', '%s', '%s', '%d', '%s', '%s', '%s', '%s' )
		);
		if ( false === $inserted ) {
			error_log( 'ADVIT private study-abroad document could not be saved: ' . $wpdb->last_error );
			self::redirect_student( 'save_error' );
		}
		advit_audit( 'study_abroad_document_uploaded', 'study_abroad', (int) $wpdb->insert_id, array( 'student_user_id' => $user_id, 'document_type' => $document_type, 'file_size' => strlen( $file_contents ) ) );
		self::redirect_student( 'document_uploaded' );
	}

	public static function handle_counselling_request(): void {
		if ( ! self::current_student_record() ) {
			wp_die( esc_html__( 'An approved student account is required to request counselling.', 'advit-ems' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'advit_abroad_counselling_request' );
		$service_type = isset( $_POST['service_type'] ) && is_string( $_POST['service_type'] ) ? sanitize_key( wp_unslash( $_POST['service_type'] ) ) : '';
		$date = self::post_string( 'preferred_date' );
		$time = self::post_string( 'preferred_time' );
		$message = isset( $_POST['message'] ) && is_string( $_POST['message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['message'] ) ) : '';
		if ( ! isset( self::COUNSELLING_SERVICES[ $service_type ] ) || strlen( $message ) > 1000 || ( '' !== $date && ! self::is_valid_date( $date, current_time( 'Y-m-d' ) ) ) || ( '' !== $time && ! preg_match( '/^(?:[01]\d|2[0-3]):[0-5]\d$/', $time ) ) ) {
			self::redirect_student( 'counselling_error' );
		}
		global $wpdb;
		$now = current_time( 'mysql' );
		$inserted = $wpdb->insert(
			$wpdb->prefix . 'advit_abroad_counselling',
			array(
				'student_user_id' => get_current_user_id(),
				'service_type' => $service_type,
				'preferred_date' => '' === $date ? null : $date,
				'preferred_time' => '' === $time ? null : $time . ':00',
				'message' => $message,
				'status' => 'pending',
				'created_at' => $now,
				'updated_at' => $now,
			),
			array( '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s' )
		);
		if ( false === $inserted ) {
			error_log( 'ADVIT study-abroad counselling request could not be saved: ' . $wpdb->last_error );
			self::redirect_student( 'save_error' );
		}
		advit_audit( 'study_abroad_counselling_requested', 'study_abroad', (int) $wpdb->insert_id, array( 'student_user_id' => get_current_user_id(), 'service_type' => $service_type ) );
		self::redirect_student( 'counselling_requested' );
	}

	public static function handle_download_document(): void {
		if ( ! is_user_logged_in() ) {
			wp_die( esc_html__( 'Sign in to download this document.', 'advit-ems' ), '', array( 'response' => 401 ) );
		}
		$document_id = isset( $_GET['document_id'] ) && is_string( $_GET['document_id'] ) ? absint( wp_unslash( $_GET['document_id'] ) ) : 0;
		check_admin_referer( 'advit_abroad_download_document_' . $document_id );
		global $wpdb;
		$document = $document_id > 0 ? $wpdb->get_row( $wpdb->prepare( "SELECT student_user_id, original_name, mime_type, file_size, file_data FROM {$wpdb->prefix}advit_abroad_documents WHERE id = %d LIMIT 1", $document_id ) ) : null;
		if ( ! $document || ! self::can_download_document( $document ) ) {
			wp_die( esc_html__( 'You are not allowed to download this document.', 'advit-ems' ), '', array( 'response' => 403 ) );
		}
		$allowed_mimes = array( 'application/pdf', 'image/jpeg', 'image/png' );
		$file_contents = in_array( $document->mime_type, $allowed_mimes, true ) ? base64_decode( (string) $document->file_data, true ) : false;
		if ( false === $file_contents || strlen( $file_contents ) !== (int) $document->file_size ) {
			error_log( 'ADVIT private study-abroad document could not be decoded for document ID ' . $document_id );
			wp_die( esc_html__( 'This document could not be read. Contact an administrator.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		nocache_headers();
		header( 'Content-Type: ' . $document->mime_type );
		header( 'Content-Disposition: attachment; filename="' . sanitize_file_name( $document->original_name ) . '"' );
		header( 'Content-Length: ' . strlen( $file_contents ) );
		echo $file_contents; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Raw file bytes are delivered as an authorized attachment.
		exit;
	}

	public static function handle_add_university(): void {
		self::require_manager();
		check_admin_referer( 'advit_abroad_add_university' );
		$name = self::post_string( 'name' );
		$country = self::post_string( 'country' );
		$program_areas = self::post_string( 'program_areas' );
		$course_name = self::post_string( 'course_name' );
		$minimum_gpa_raw = self::post_string( 'minimum_gpa' );
		$gpa_scale_raw = self::post_string( 'gpa_scale_max' );
		$minimum_ielts_raw = self::post_string( 'minimum_ielts' );
		$minimum_pte_raw = self::post_string( 'minimum_pte' );
		$max_gap_raw = self::post_string( 'max_study_gap_years' );
		$minimum_gpa = '' === $minimum_gpa_raw ? null : ( is_numeric( $minimum_gpa_raw ) ? (float) $minimum_gpa_raw : -1.0 );
		$gpa_scale_max = '' === $gpa_scale_raw ? 4.0 : ( is_numeric( $gpa_scale_raw ) ? (float) $gpa_scale_raw : 0.0 );
		$minimum_ielts = '' === $minimum_ielts_raw ? null : ( is_numeric( $minimum_ielts_raw ) ? (float) $minimum_ielts_raw : -1.0 );
		$minimum_pte = '' === $minimum_pte_raw ? null : ( is_numeric( $minimum_pte_raw ) ? (float) $minimum_pte_raw : -1.0 );
		$max_study_gap = '' === $max_gap_raw ? null : ( is_numeric( $max_gap_raw ) ? (int) $max_gap_raw : -1 );
		$description = isset( $_POST['description'] ) && is_string( $_POST['description'] ) ? sanitize_textarea_field( wp_unslash( $_POST['description'] ) ) : '';
		$raw_url = self::post_string( 'website_url' );
		$website_url = '' !== $raw_url ? esc_url_raw( $raw_url ) : '';
		$url_parts = '' !== $website_url ? wp_parse_url( $website_url ) : array();
		$gpa_scales = array( 4.0, 5.0, 10.0, 100.0 );
		$allowed_countries = array_column( Advit_Website_Schema::get_study_tools_defaults(), 'name' );
		$has_course_criteria = null !== $minimum_gpa || null !== $minimum_ielts || null !== $minimum_pte || null !== $max_study_gap;
		if (
			'' === $name || ! in_array( $country, $allowed_countries, true ) || strlen( $name ) > 180 || strlen( $country ) > 100 ||
			strlen( $program_areas ) > 255 || strlen( $course_name ) > 180 || strlen( $description ) > 500 ||
			( '' !== $raw_url && ( ! $url_parts || 'https' !== strtolower( (string) ( $url_parts['scheme'] ?? '' ) ) || empty( $url_parts['host'] ) ) ) ||
			( null !== $minimum_gpa && ( $minimum_gpa < 0 || ! in_array( $gpa_scale_max, $gpa_scales, true ) || $minimum_gpa > $gpa_scale_max ) ) ||
			( null !== $minimum_ielts && ( $minimum_ielts < 1 || $minimum_ielts > 9 ) ) ||
			( null !== $minimum_pte && ( $minimum_pte < 10 || $minimum_pte > 90 ) ) ||
			( '' !== $max_gap_raw && ! preg_match( '/^\d+$/', $max_gap_raw ) ) ||
			( null !== $max_study_gap && ( $max_study_gap < 0 || $max_study_gap > 50 ) ) ||
			( $has_course_criteria && '' === $course_name ) ||
			( '' !== $course_name && null === $minimum_ielts && null === $minimum_pte )
		) {
			self::redirect_admin( 'university_error' );
		}
		global $wpdb;
		$now = current_time( 'mysql' );
		$inserted = $wpdb->insert(
			$wpdb->prefix . 'advit_abroad_universities',
			array(
				'name' => $name,
				'country' => $country,
				'program_areas' => $program_areas,
				'course_name' => $course_name,
				'minimum_gpa' => $minimum_gpa,
				'gpa_scale_max' => null !== $minimum_gpa ? $gpa_scale_max : null,
				'minimum_ielts' => $minimum_ielts,
				'minimum_pte' => $minimum_pte,
				'max_study_gap_years' => $max_study_gap,
				'description' => $description,
				'website_url' => $website_url,
				'is_active' => 1,
				'created_by' => get_current_user_id(),
				'created_at' => $now,
				'updated_at' => $now,
			),
			array( '%s', '%s', '%s', '%s', '%f', '%f', '%f', '%f', '%d', '%s', '%s', '%d', '%d', '%s', '%s' )
		);
		if ( false === $inserted ) {
			error_log( 'ADVIT study-abroad university could not be saved: ' . $wpdb->last_error );
			self::redirect_admin( 'save_error' );
		}
		advit_audit( 'study_abroad_university_created', 'study_abroad', (int) $wpdb->insert_id, array( 'country' => $country ) );
		self::redirect_admin( 'university_saved' );
	}

	public static function handle_toggle_university(): void {
		self::require_manager();
		$university_id = isset( $_POST['university_id'] ) ? absint( $_POST['university_id'] ) : 0;
		check_admin_referer( 'advit_abroad_toggle_university_' . $university_id );
		$active = isset( $_POST['active'] ) && '1' === (string) wp_unslash( $_POST['active'] ) ? 1 : 0;
		global $wpdb;
		$updated = $university_id > 0 ? $wpdb->update(
			$wpdb->prefix . 'advit_abroad_universities',
			array( 'is_active' => $active, 'updated_at' => current_time( 'mysql' ) ),
			array( 'id' => $university_id ),
			array( '%d', '%s' ),
			array( '%d' )
		) : false;
		if ( false === $updated ) {
			self::redirect_admin( 'save_error' );
		}
		advit_audit( 'study_abroad_university_visibility_changed', 'study_abroad', $university_id, array( 'active' => (bool) $active ) );
		self::redirect_admin( 'university_saved' );
	}

	public static function handle_update_application(): void {
		self::require_manager();
		$application_id = isset( $_POST['application_id'] ) ? absint( $_POST['application_id'] ) : 0;
		check_admin_referer( 'advit_abroad_update_application_' . $application_id );
		$stage = isset( $_POST['stage'] ) && is_string( $_POST['stage'] ) ? sanitize_key( wp_unslash( $_POST['stage'] ) ) : '';
		if ( $application_id < 1 || ! self::is_valid_stage( $stage ) ) {
			self::redirect_admin( 'application_error' );
		}
		global $wpdb;
		$application = $wpdb->get_row( $wpdb->prepare(
			"SELECT id, student_user_id, university_name, country, program, stage FROM {$wpdb->prefix}advit_abroad_applications WHERE id = %d LIMIT 1",
			$application_id
		) );
		$updated = $wpdb->update(
			$wpdb->prefix . 'advit_abroad_applications',
			array( 'stage' => $stage, 'updated_at' => current_time( 'mysql' ) ),
			array( 'id' => $application_id ),
			array( '%s', '%s' ),
			array( '%d' )
		);
		if ( false === $updated ) {
			error_log( 'ADVIT study-abroad application milestone could not be updated: ' . $wpdb->last_error );
			self::redirect_admin( 'save_error' );
		}
		if ( $application && (string) $application->stage !== $stage ) {
			$stage_label = self::STAGES[ $stage ];
			self::create_notification(
				(int) $application->student_user_id,
				__( 'Application milestone updated', 'advit-ems' ),
				sprintf( 'Your %s application moved to: %s.', (string) $application->university_name, $stage_label ),
				'/student-dashboard/#advit-abroad-applications',
				'application'
			);
			$user = get_userdata( (int) $application->student_user_id );
			if ( $user && is_email( $user->user_email ) ) {
				wp_mail(
					$user->user_email,
					sprintf( __( 'ADVIT application update: %s', 'advit-ems' ), $stage_label ),
					sprintf(
						"Hello %s,\n\nYour study-abroad application for %s — %s has moved to:\n%s\n\nProgram: %s\nDestination: %s\n\nOpen your student dashboard for details.\n",
						$user->display_name,
						(string) $application->university_name,
						(string) $application->country,
						$stage_label,
						(string) $application->program,
						(string) $application->country
					)
				);
			}
		}
		advit_audit( 'study_abroad_application_stage_updated', 'study_abroad', $application_id, array( 'stage' => $stage ) );
		self::redirect_admin( 'application_saved' );
	}

	public static function handle_review_document(): void {
		self::require_manager();
		$document_id = isset( $_POST['document_id'] ) ? absint( $_POST['document_id'] ) : 0;
		check_admin_referer( 'advit_abroad_review_document_' . $document_id );
		$review_status = isset( $_POST['review_status'] ) && is_string( $_POST['review_status'] ) ? sanitize_key( wp_unslash( $_POST['review_status'] ) ) : '';
		$review_note = isset( $_POST['review_note'] ) && is_string( $_POST['review_note'] ) ? sanitize_textarea_field( wp_unslash( $_POST['review_note'] ) ) : '';
		if ( $document_id < 1 || ! in_array( $review_status, array( 'pending', 'accepted', 'needs_revision' ), true ) || strlen( $review_note ) > 500 ) {
			self::redirect_admin( 'document_error' );
		}
		global $wpdb;
		$updated = $wpdb->update(
			$wpdb->prefix . 'advit_abroad_documents',
			array( 'review_status' => $review_status, 'review_note' => $review_note, 'reviewed_by' => get_current_user_id(), 'updated_at' => current_time( 'mysql' ) ),
			array( 'id' => $document_id ),
			array( '%s', '%s', '%d', '%s' ),
			array( '%d' )
		);
		if ( false === $updated ) {
			self::redirect_admin( 'save_error' );
		}
		$document = $wpdb->get_row( $wpdb->prepare(
			"SELECT d.student_user_id, d.document_type, d.review_note, a.university_name
			 FROM {$wpdb->prefix}advit_abroad_documents d
			 LEFT JOIN {$wpdb->prefix}advit_abroad_applications a ON a.id = d.application_id
			 WHERE d.id = %d LIMIT 1",
			$document_id
		) );
		if ( $document ) {
			$status_label = 'accepted' === $review_status ? __( 'accepted', 'advit-ems' ) : ( 'needs_revision' === $review_status ? __( 'needs revision', 'advit-ems' ) : __( 'pending', 'advit-ems' ) );
			$message = sprintf( 'Your %s document for %s was marked %s.', self::DOCUMENT_TYPES[ $document->document_type ] ?? __( 'Document', 'advit-ems' ), (string) $document->university_name, $status_label );
			if ( '' !== $review_note ) {
				$message .= ' Staff note: ' . $review_note;
			}
			self::create_notification( (int) $document->student_user_id, __( 'Document review updated', 'advit-ems' ), $message, '/student-dashboard/#advit-abroad-documents', 'document' );
			$user = get_userdata( (int) $document->student_user_id );
			if ( $user && is_email( $user->user_email ) ) {
				wp_mail( $user->user_email, __( 'ADVIT document review update', 'advit-ems' ), "Hello {$user->display_name},\n\n{$message}\n\nOpen your student dashboard for details.\n" );
			}
		}
		advit_audit( 'study_abroad_document_reviewed', 'study_abroad', $document_id, array( 'review_status' => $review_status ) );
		self::redirect_admin( 'document_saved' );
	}

	public static function handle_update_counselling(): void {
		self::require_manager();
		$request_id = isset( $_POST['request_id'] ) ? absint( $_POST['request_id'] ) : 0;
		check_admin_referer( 'advit_abroad_update_counselling_' . $request_id );
		$status = isset( $_POST['status'] ) && is_string( $_POST['status'] ) ? sanitize_key( wp_unslash( $_POST['status'] ) ) : '';
		$staff_note = isset( $_POST['staff_note'] ) && is_string( $_POST['staff_note'] ) ? sanitize_textarea_field( wp_unslash( $_POST['staff_note'] ) ) : '';
		if ( $request_id < 1 || ! in_array( $status, array( 'pending', 'confirmed', 'completed', 'cancelled' ), true ) || strlen( $staff_note ) > 500 ) {
			self::redirect_admin( 'counselling_error' );
		}
		global $wpdb;
		$updated = $wpdb->update(
			$wpdb->prefix . 'advit_abroad_counselling',
			array( 'status' => $status, 'staff_note' => $staff_note, 'updated_at' => current_time( 'mysql' ) ),
			array( 'id' => $request_id ),
			array( '%s', '%s', '%s' ),
			array( '%d' )
		);
		if ( false === $updated ) {
			self::redirect_admin( 'save_error' );
		}
		$request = $wpdb->get_row( $wpdb->prepare(
			"SELECT student_user_id, service_type, status, staff_note FROM {$wpdb->prefix}advit_abroad_counselling WHERE id = %d LIMIT 1",
			$request_id
		) );
		if ( $request ) {
			$message = sprintf( 'Your counselling request was updated to %s.', ucfirst( $status ) );
			if ( '' !== $staff_note ) {
				$message .= ' Staff note: ' . $staff_note;
			}
			self::create_notification( (int) $request->student_user_id, __( 'Counselling request updated', 'advit-ems' ), $message, '/student-dashboard/#advit-abroad-counselling', 'counselling' );
			$user = get_userdata( (int) $request->student_user_id );
			if ( $user && is_email( $user->user_email ) ) {
				wp_mail( $user->user_email, __( 'ADVIT counselling update', 'advit-ems' ), "Hello {$user->display_name},\n\n{$message}\n\nOpen your student dashboard for details.\n" );
			}
		}
		advit_audit( 'study_abroad_counselling_updated', 'study_abroad', $request_id, array( 'status' => $status ) );
		self::redirect_admin( 'counselling_saved' );
	}

	private static function render_application_card( object $application ): void {
		$stage_keys = array_keys( self::STAGES );
		$current_index = array_search( $application->stage, $stage_keys, true );
		$current_index = false === $current_index ? 0 : $current_index;
		$progress = (int) round( ( $current_index + 1 ) / count( $stage_keys ) * 100 );
		?>
		<article class="advit-abroad-application-card">
			<div class="advit-abroad-application-heading"><div><span><?php echo esc_html( $application->country . ' · ' . $application->intake ); ?></span><h4><?php echo esc_html( $application->university_name ); ?></h4><p><?php echo esc_html( $application->program ); ?></p></div><strong><?php echo esc_html( (string) $progress ); ?>%</strong></div>
			<div class="advit-abroad-progress" role="progressbar" aria-valuenow="<?php echo esc_attr( (string) $progress ); ?>" aria-valuemin="0" aria-valuemax="100" aria-label="<?php echo esc_attr( sprintf( __( '%s application progress', 'advit-ems' ), $application->university_name ) ); ?>"><span style="--advit-abroad-progress:<?php echo esc_attr( (string) $progress ); ?>%"></span></div>
			<ol class="advit-abroad-stage-list">
				<?php foreach ( self::STAGES as $key => $label ) : ?>
					<?php $stage_index = array_search( $key, $stage_keys, true ); ?>
					<li class="<?php echo $stage_index < $current_index ? 'is-complete' : ( $stage_index === $current_index ? 'is-current' : '' ); ?>"><span aria-hidden="true"><?php echo $stage_index < $current_index ? '✓' : (string) ( $stage_index + 1 ); ?></span><small><?php echo esc_html( $label ); ?></small></li>
				<?php endforeach; ?>
			</ol>
			<p class="advit-abroad-current-stage"><?php esc_html_e( 'Current step:', 'advit-ems' ); ?> <strong><?php echo esc_html( self::STAGES[ $application->stage ] ?? __( 'Profile & plan', 'advit-ems' ) ); ?></strong></p>
		</article>
		<?php
	}

	private static function render_notice( string $status ): void {
		$messages = array(
			'application_saved' => __( 'Your application tracker is ready. ADVIT will update its milestones as you progress.', 'advit-ems' ),
			'document_uploaded' => __( 'Your document was uploaded securely and is waiting for review.', 'advit-ems' ),
			'counselling_requested' => __( 'Your counselling request was saved. ADVIT will confirm the appointment with you.', 'advit-ems' ),
			'application_limit' => __( 'You can track up to 10 university applications in your portal.', 'advit-ems' ),
			'document_limit' => __( 'This application has reached the 12-document limit. Contact ADVIT if you need help.', 'advit-ems' ),
			'document_error' => __( 'The document could not be uploaded. Use a PDF, JPG, or PNG file up to 4 MB.', 'advit-ems' ),
			'counselling_error' => __( 'Check the counselling topic, preferred date, and time, then try again.', 'advit-ems' ),
			'invalid_application' => __( 'Check the university, destination, program, and intake details, then try again.', 'advit-ems' ),
			'save_error' => __( 'We could not save that update. Please try again or contact ADVIT.', 'advit-ems' ),
		);
		if ( isset( $messages[ $status ] ) ) {
			$is_error = in_array( $status, array( 'document_error', 'counselling_error', 'invalid_application', 'save_error' ), true );
			?>
			<p class="advit-abroad-notice<?php echo $is_error ? ' is-error' : ''; ?>" role="<?php echo $is_error ? 'alert' : 'status'; ?>"><?php echo esc_html( $messages[ $status ] ); ?></p>
			<?php
		}
	}

	private static function render_admin_notice(): void {
		$status = isset( $_GET['abroad_admin_status'] ) && is_string( $_GET['abroad_admin_status'] ) ? sanitize_key( wp_unslash( $_GET['abroad_admin_status'] ) ) : '';
		$messages = array(
			'university_saved' => __( 'The university shortlist was updated.', 'advit-ems' ),
			'application_saved' => __( 'The application milestone was updated.', 'advit-ems' ),
			'document_saved' => __( 'The document review was saved.', 'advit-ems' ),
			'counselling_saved' => __( 'The counselling request was updated.', 'advit-ems' ),
			'university_error' => __( 'Check the university details and ensure the website uses HTTPS.', 'advit-ems' ),
			'application_error' => __( 'Select a valid application milestone.', 'advit-ems' ),
			'document_error' => __( 'Check the document review status and note.', 'advit-ems' ),
			'counselling_error' => __( 'Check the counselling status and response.', 'advit-ems' ),
			'save_error' => __( 'We could not save the update. Please try again.', 'advit-ems' ),
		);
		if ( isset( $messages[ $status ] ) ) {
			$is_error = in_array( $status, array( 'university_error', 'application_error', 'document_error', 'counselling_error', 'save_error' ), true );
			?>
			<p class="advit-abroad-notice<?php echo $is_error ? ' is-error' : ''; ?>" role="<?php echo $is_error ? 'alert' : 'status'; ?>"><?php echo esc_html( $messages[ $status ] ); ?></p>
			<?php
		}
	}

	private static function current_student_record( int $student_record_id = 0 ): ?object {
		if ( ! is_user_logged_in() || ! in_array( 'advit_student', (array) wp_get_current_user()->roles, true ) ) {
			return null;
		}
		$portal_status = (string) get_user_meta( get_current_user_id(), 'advit_portal_status', true );
		if ( '' !== $portal_status && 'approved' !== $portal_status ) {
			return null;
		}
		global $wpdb;
		$query = "SELECT id, student_code, full_name, target_country FROM {$wpdb->prefix}advit_students WHERE user_id = %d AND archived = 0";
		$args = array( get_current_user_id() );
		if ( $student_record_id > 0 ) {
			$query .= ' AND id = %d';
			$args[] = $student_record_id;
		}
		$query .= ' LIMIT 1';
		return $wpdb->get_row( $wpdb->prepare( $query, ...$args ) ) ?: null;
	}

	private static function can_manage(): bool {
		return current_user_can( 'manage_options' ) || current_user_can( 'advit_manage_staff' );
	}

	private static function student_owns_application( int $application_id, int $user_id ): bool {
		if ( $application_id < 1 || $user_id < 1 ) {
			return false;
		}
		global $wpdb;
		return (bool) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT id FROM {$wpdb->prefix}advit_abroad_applications WHERE id = %d AND student_user_id = %d LIMIT 1",
				$application_id,
				$user_id
			)
		);
	}

	private static function can_download_document( object $document ): bool {
		if ( self::can_manage() ) {
			return true;
		}
		return (int) $document->student_user_id === get_current_user_id() && null !== self::current_student_record();
	}

	private static function is_valid_stage( string $stage ): bool {
		return isset( self::STAGES[ $stage ] );
	}

	private static function require_manager(): void {
		if ( ! self::can_manage() ) {
			wp_die( esc_html__( 'Only an authorized ADVIT administrator can manage study-abroad applications.', 'advit-ems' ), '', array( 'response' => 403 ) );
		}
	}

	private static function post_string( string $key ): string {
		return isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : '';
	}

	private static function is_valid_date( string $date, string $minimum ): bool {
		$parsed = DateTimeImmutable::createFromFormat( '!Y-m-d', $date );
		return $parsed instanceof DateTimeImmutable && $parsed->format( 'Y-m-d' ) === $date && $date >= $minimum;
	}

	private static function create_notification( int $user_id, string $title, string $message, string $link = '', string $type = 'general' ): void {
		if ( $user_id < 1 ) {
			return;
		}
		global $wpdb;
		$wpdb->insert(
			$wpdb->prefix . 'advit_notifications',
			array(
				'user_id' => $user_id,
				'title' => substr( $title, 0, 160 ),
				'message' => substr( $message, 0, 500 ),
				'link' => substr( $link, 0, 500 ),
				'type' => sanitize_key( $type ),
				'is_read' => 0,
				'created_at' => current_time( 'mysql' ),
			),
			array( '%d', '%s', '%s', '%s', '%s', '%d', '%s' )
		);
	}

	private static function document_status_label( string $status ): string {
		$labels = array(
			'pending' => __( 'Waiting for review', 'advit-ems' ),
			'accepted' => __( 'Accepted', 'advit-ems' ),
			'needs_revision' => __( 'Needs an update', 'advit-ems' ),
		);
		return $labels[ $status ] ?? __( 'Waiting for review', 'advit-ems' );
	}

	private static function document_download_url( int $document_id ): string {
		$url = add_query_arg(
			array(
				'action' => 'advit_abroad_download_document',
				'document_id' => $document_id,
			),
			admin_url( 'admin-post.php' )
		);
		return wp_nonce_url( $url, 'advit_abroad_download_document_' . $document_id );
	}

	private static function education_consulting_url(): string {
		$page = get_page_by_path( 'education-consulting' );
		return $page ? (string) get_permalink( $page ) : home_url( '/education-consulting/' );
	}

	private static function redirect_student( string $status ): void {
		$referer = wp_get_referer();
		$target = $referer ? remove_query_arg( 'abroad_status', $referer ) : home_url( '/student-dashboard/' );
		wp_safe_redirect( add_query_arg( 'abroad_status', $status, $target ) );
		exit;
	}

	private static function redirect_admin( string $status ): void {
		$referer = wp_get_referer();
		$target = $referer ? remove_query_arg( 'abroad_admin_status', $referer ) : admin_url( 'admin.php?page=advit-ems' );
		wp_safe_redirect( add_query_arg( 'abroad_admin_status', $status, $target ) . '#advit-dashboard-abroad-admin' );
		exit;
	}
}
