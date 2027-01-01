<?php
/**
 * Batch learning tasks, assigned materials, student progress, calendar and reminders.
 *
 * @package Advit_EMS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Advit_Learning {

	private const MAX_MATERIAL_UPLOAD_BYTES = 104857600;

	private const MODULES = array(
		'listening' => 'Listening',
		'reading' => 'Reading',
		'writing' => 'Writing',
		'speaking' => 'Speaking',
		'mock_test' => 'Mock test',
		'grammar' => 'Grammar',
		'vocabulary' => 'Vocabulary',
		'other' => 'Other',
	);

	private const STAFF_CALENDAR_ROLES = array(
		'advit_staff_admin',
		'advit_teacher',
		'advit_admin',
		'advit_finance_admin',
		'advit_receptionist',
	);

	public static function init(): void {
		add_action( 'admin_post_advit_learning_add_task', array( __CLASS__, 'handle_add_task' ) );
		add_action( 'admin_post_advit_learning_complete_task', array( __CLASS__, 'handle_complete_task' ) );
		add_action( 'admin_post_advit_learning_upload_material', array( __CLASS__, 'handle_upload_material' ) );
		add_action( 'admin_post_advit_learning_mark_attendance', array( __CLASS__, 'handle_mark_attendance' ) );
		add_action( 'admin_post_advit_learning_add_event', array( __CLASS__, 'handle_add_event' ) );
		add_action( 'admin_post_advit_learning_add_staff_event', array( __CLASS__, 'handle_add_staff_event' ) );
		add_action( 'admin_post_advit_learning_download_material', array( __CLASS__, 'handle_download_material' ) );
		add_action( 'admin_post_advit_learning_toggle_material_download', array( __CLASS__, 'handle_toggle_material_download' ) );
		add_filter( 'upload_mimes', array( __CLASS__, 'add_supported_video_mimes' ) );
		add_action( 'admin_post_advit_learning_send_batch_message', array( __CLASS__, 'handle_send_batch_message' ) );
		add_action( 'admin_post_advit_learning_delete_batch_message', array( __CLASS__, 'handle_delete_batch_message' ) );
		add_action( 'advit_learning_send_reminder', array( __CLASS__, 'send_reminder' ), 10, 2 );
		add_action( 'advit_learning_send_class_schedule_notifications', array( __CLASS__, 'send_class_schedule_notifications' ) );
		if ( ! wp_next_scheduled( 'advit_learning_send_class_schedule_notifications' ) ) {
			wp_schedule_event( time(), 'daily', 'advit_learning_send_class_schedule_notifications' );
		}
	}

	public static function send_class_schedule_notifications(): void {
		global $wpdb;
		$tomorrow = new DateTimeImmutable( '+1 day', wp_timezone() );
		$tomorrow_date = $tomorrow->format( 'Y-m-d' );
		$day_name = strtolower( $tomorrow->format( 'l' ) );
		$batches = $wpdb->get_results(
			"SELECT id, name, class_days, start_time, end_time, start_date, end_date FROM {$wpdb->prefix}advit_batches WHERE status = 'active' AND is_demo = 0"
		);

		foreach ( (array) $batches as $batch ) {
			$scheduled_days = array_map(
				static fn( string $day ): string => strtolower( trim( $day ) ),
				explode( ',', (string) $batch->class_days )
			);
			if ( ! in_array( $day_name, $scheduled_days, true ) ) {
				continue;
		}
			if ( ( '' !== (string) $batch->start_date && $tomorrow_date < (string) $batch->start_date ) || ( '' !== (string) $batch->end_date && $tomorrow_date > (string) $batch->end_date ) ) {
				continue;
			}
			$sent_key = 'advit_class_schedule_email_' . (int) $batch->id . '_' . str_replace( '-', '', $tomorrow_date );
			if ( '1' === (string) get_option( $sent_key, '0' ) ) {
				continue;
			}
			$subject = sprintf( __( 'ADVIT class reminder for %s', 'advit-ems' ), $tomorrow_date );
			$message = sprintf(
				__( "Hello,\n\nYour ADVIT class \"%1$s\" is scheduled for %2$s from %3$s to %4$s.\n\nPlease check your Student Portal learning calendar for details.", 'advit-ems' ),
				(string) $batch->name,
				wp_date( 'l, M j, Y', $tomorrow->getTimestamp(), wp_timezone() ),
				substr( (string) $batch->start_time, 0, 5 ),
				substr( (string) $batch->end_time, 0, 5 )
			);
			self::notify_batch( (string) $batch->name, $subject, $message );
			update_option( $sent_key, '1', false );
		}
	}

	public static function add_supported_video_mimes( array $mimes ): array {
		$mimes['mov'] = 'video/quicktime';
		$mimes['m4v'] = 'video/x-m4v';
		$mimes['3gp'] = 'video/3gpp';
		$mimes['3g2'] = 'video/3gpp2';
		$mimes['mpg'] = 'video/mpeg';
		$mimes['mpeg'] = 'video/mpeg';
		$mimes['avi'] = 'video/x-msvideo';
		$mimes['mkv'] = 'video/x-matroska';
		$mimes['mts'] = 'video/mp2t';
		$mimes['m2ts'] = 'video/mp2t';
		$mimes['f4v'] = 'video/x-f4v';
		$mimes['flv'] = 'video/x-flv';
		$mimes['wmv'] = 'video/x-ms-wmv';
		$mimes['divx'] = 'video/divx';
		$mimes['vob'] = 'video/dvd';
		return $mimes;
	}

	private static function render_batch_chat( string $batch_code, int $student_id, bool $teacher_view ): void {
		global $wpdb;
		$table = $wpdb->prefix . 'advit_batch_messages';
		$messages = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id, sender_id, sender_role, message, attachment_id, created_at
				FROM {$table}
				WHERE batch_code = %s AND deleted_at IS NULL
				ORDER BY created_at ASC, id ASC LIMIT 100",
				$batch_code
			)
		);
		$current_user_id = get_current_user_id();
		?>
		<div class="advit-batch-chat">
			<?php if ( empty( $messages ) ) : ?>
				<p><?php esc_html_e( 'No messages or shared documents yet.', 'advit-ems' ); ?></p>
			<?php else : ?>
				<div class="advit-batch-chat-history" aria-live="polite">
					<?php foreach ( $messages as $message ) : ?>
						<?php
						$sender = get_userdata( (int) $message->sender_id );
						$is_mine = (int) $message->sender_id === $current_user_id;
						$attachment_url = (int) $message->attachment_id > 0 ? wp_get_attachment_url( (int) $message->attachment_id ) : '';
						?>
						<article class="advit-batch-chat-message<?php echo $is_mine ? ' is-mine' : ''; ?>">
							<div><strong><?php echo esc_html( $sender ? $sender->display_name : __( 'Member', 'advit-ems' ) ); ?></strong><time><?php echo esc_html( self::format_datetime( (string) $message->created_at ) ); ?></time></div>
							<?php if ( '' !== trim( (string) $message->message ) ) : ?><p><?php echo esc_html( (string) $message->message ); ?></p><?php endif; ?>
							<?php if ( is_string( $attachment_url ) && '' !== $attachment_url ) : ?>
								<a href="<?php echo esc_url( $attachment_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Open shared document', 'advit-ems' ); ?></a>
							<?php endif; ?>
							<?php if ( $is_mine ) : ?>
								<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
									<?php wp_nonce_field( 'advit_learning_delete_batch_message_' . (int) $message->id ); ?>
									<input type="hidden" name="action" value="advit_learning_delete_batch_message">
									<input type="hidden" name="message_id" value="<?php echo esc_attr( (string) $message->id ); ?>">
									<input type="hidden" name="batch_code" value="<?php echo esc_attr( $batch_code ); ?>">
									<button type="submit" class="advit-management-link is-danger"><?php esc_html_e( 'Delete message', 'advit-ems' ); ?></button>
								</form>
							<?php endif; ?>
						</article>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
			<form class="advit-portal-form advit-batch-chat-form" method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php wp_nonce_field( 'advit_learning_send_batch_message' ); ?>
				<input type="hidden" name="action" value="advit_learning_send_batch_message">
				<input type="hidden" name="batch_code" value="<?php echo esc_attr( $batch_code ); ?>">
				<?php if ( $teacher_view ) : ?><input type="hidden" name="teacher_workspace" value="1"><?php endif; ?>
				<label><?php esc_html_e( 'Message', 'advit-ems' ); ?><textarea name="message" rows="3" maxlength="4000" required></textarea></label>
				<label><?php esc_html_e( 'Attach document (optional)', 'advit-ems' ); ?><input type="file" name="batch_document" accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.jpg,.jpeg,.png,.webp,.gif,.mp4,.m4v,.mov,.webm,.ogv,.3gp,.3g2,.mpg,.mpeg,.avi,.mkv,.mts,.m2ts,.f4v,.flv,.wmv,.divx,.vob"></label>
				<button class="advit-portal-button" type="submit"><?php esc_html_e( 'Send to batch', 'advit-ems' ); ?></button>
			</form>
		</div>
		<?php
	}

	public static function render_student_panel( int $student_id, string $batch_code, string $course_start_date = '', string $course_end_date = '', string $course_slug = '' ): void {
		global $wpdb;
		$now = current_time( 'mysql' );
		$tasks = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT t.id, t.title, t.module_slug, t.description, t.due_at, COALESCE(p.status, 'pending') AS progress_status, p.completed_at
				FROM {$wpdb->prefix}advit_learning_tasks t
				LEFT JOIN {$wpdb->prefix}advit_task_progress p ON p.task_id = t.id AND p.student_id = %d
				WHERE t.batch_code = %s
				ORDER BY (t.due_at IS NULL) ASC, t.due_at ASC, t.id DESC
				LIMIT 100",
				$student_id,
				$batch_code
			)
		);
		$module_progress = array();
		foreach ( $tasks as $task ) {
			$module_progress[ $task->module_slug ] ??= array( 'total' => 0, 'completed' => 0 );
			++$module_progress[ $task->module_slug ]['total'];
			if ( 'completed' === $task->progress_status ) {
				++$module_progress[ $task->module_slug ]['completed'];
			}
		}
		$events = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT title, event_type, starts_at, ends_at, description, join_url
				FROM {$wpdb->prefix}advit_calendar_events
				WHERE batch_code = %s AND batch_code <> '' AND starts_at >= %s
				ORDER BY starts_at ASC LIMIT 30",
				$batch_code,
				$now
			)
		);
		$calendar_items = is_array( $events ) ? $events : array();
		$batch_schedule = $batch_code
			? $wpdb->get_row( $wpdb->prepare( "SELECT name, class_days, start_time, end_time, start_date, end_date, delivery_mode, join_url, location, teacher_id FROM {$wpdb->prefix}advit_batches WHERE name = %s AND status = 'active' AND is_demo = 0 LIMIT 1", $batch_code ) )
			: null;
		if ( $batch_schedule && $batch_schedule->class_days && $batch_schedule->start_time ) {
			$days = array_map( 'strtolower', array_filter( array_map( 'trim', explode( ',', (string) $batch_schedule->class_days ) ) ) );
			$today = new DateTimeImmutable( 'today', wp_timezone() );
			for ( $offset = 0; $offset < 30; ++$offset ) {
				$date = $today->modify( '+' . $offset . ' days' );
				$day = strtolower( $date->format( 'D' ) );
				$matches_day = in_array( 'daily', $days, true ) || in_array( $day, array_map( static fn( string $name ): string => substr( $name, 0, 3 ), $days ), true );
				$matches_range = ( ! $batch_schedule->start_date || $date->format( 'Y-m-d' ) >= $batch_schedule->start_date )
					&& ( ! $batch_schedule->end_date || $date->format( 'Y-m-d' ) <= $batch_schedule->end_date );
				if ( ! $matches_day || ! $matches_range ) {
					continue;
				}
				$start = DateTimeImmutable::createFromFormat( '!Y-m-d H:i:s', $date->format( 'Y-m-d' ) . ' ' . $batch_schedule->start_time, wp_timezone() );
				$end = $batch_schedule->end_time
					? DateTimeImmutable::createFromFormat( '!Y-m-d H:i:s', $date->format( 'Y-m-d' ) . ' ' . $batch_schedule->end_time, wp_timezone() )
					: false;
				if ( $start && $start->getTimestamp() >= time() ) {
					$calendar_items[] = (object) array(
						'title' => __( 'Class session', 'advit-ems' ),
						'event_type' => 'class',
						'starts_at' => $start->format( 'Y-m-d H:i:s' ),
						'ends_at' => $end ? $end->format( 'Y-m-d H:i:s' ) : null,
						'description' => $batch_code,
						'join_url' => ( 'online' === $batch_schedule->delivery_mode ) ? (string) $batch_schedule->join_url : '',
					);
				}
			}
		}
		foreach ( array( 'Course start' => $course_start_date, 'Course end' => $course_end_date ) as $milestone => $date_value ) {
			if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date_value ) ) {
				$date = DateTimeImmutable::createFromFormat( '!Y-m-d', $date_value, wp_timezone() );
				if ( $date && $date->format( 'Y-m-d' ) >= current_time( 'Y-m-d' ) ) {
					$calendar_items[] = (object) array(
						'title' => $milestone,
						'event_type' => 'course_milestone',
						'starts_at' => $date->format( 'Y-m-d 00:00:00' ),
						'ends_at' => null,
						'description' => $batch_code,
						'join_url' => '',
					);
				}
			}
		}
		usort(
			$calendar_items,
			static function ( object $first, object $second ): int {
				return strcmp( (string) $first->starts_at, (string) $second->starts_at );
			}
		);
		$calendar_items = array_slice( $calendar_items, 0, 30 );
		$materials = get_posts(
			array(
				'post_type' => 'advit_material',
				'post_status' => 'publish',
				'posts_per_page' => 50,
				'meta_query' => array(
					'relation' => 'AND',
					array(
						'key' => '_advit_material_batch',
						'value' => $batch_code,
					),
					array(
						'relation' => 'OR',
						array(
							'key' => '_advit_material_student_id',
							'compare' => 'NOT EXISTS',
						),
						array(
							'key' => '_advit_material_student_id',
							'value' => $student_id,
							'compare' => '=',
							'type' => 'NUMERIC',
						),
					),
				),
				'orderby' => 'date',
				'order' => 'DESC',
			)
		);
		$template_query = array(
			'post_type' => 'advit_lesson_tpl',
			'post_status' => 'publish',
			'posts_per_page' => 60,
			'orderby' => array( 'menu_order' => 'ASC', 'date' => 'DESC' ),
			'no_found_rows' => true,
		);
		if ( '' !== $course_slug ) {
			$template_query['meta_query'] = array(
				'relation' => 'OR',
				array(
					'key' => '_advit_template_course',
					'value' => $course_slug,
				),
				array(
					'key' => '_advit_template_course',
					'value' => 'all',
				),
			);
		}
		$lesson_templates = get_posts( $template_query );
		?>
		<div class="advit-portal-card" id="advit-student-batch-chat">
			<h2><?php esc_html_e( 'Batch chat & documents', 'advit-ems' ); ?></h2>
			<?php self::render_batch_chat( $batch_code, $student_id, false ); ?>
		</div>
		<div class="advit-portal-card">
			<h2><?php esc_html_e( 'Learning progress by module', 'advit-ems' ); ?></h2>
			<?php if ( empty( $module_progress ) ) : ?>
				<p><?php esc_html_e( 'Your teacher has not assigned learning tasks yet.', 'advit-ems' ); ?></p>
			<?php else : ?>
				<div class="advit-learning-progress">
					<?php foreach ( $module_progress as $module => $progress ) : ?>
						<?php $label = self::MODULES[ $module ] ?? ucfirst( str_replace( '_', ' ', $module ) ); ?>
						<div class="advit-learning-module">
							<div><strong><?php echo esc_html( $label ); ?></strong><span><?php echo esc_html( sprintf( __( '%1$d complete · %2$d remaining', 'advit-ems' ), $progress['completed'], $progress['total'] - $progress['completed'] ) ); ?></span></div>
							<progress value="<?php echo esc_attr( (string) $progress['completed'] ); ?>" max="<?php echo esc_attr( (string) $progress['total'] ); ?>"><?php echo esc_html( (string) $progress['completed'] ); ?></progress>
						</div>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>

		<div class="advit-portal-card">
			<h2><?php esc_html_e( 'My assigned tasks', 'advit-ems' ); ?></h2>
			<?php if ( empty( $tasks ) ) : ?>
				<p><?php esc_html_e( 'No tasks have been assigned to your batch yet.', 'advit-ems' ); ?></p>
			<?php else : ?>
				<div class="advit-portal-table-wrap"><table class="advit-portal-table">
					<thead><tr><th><?php esc_html_e( 'Task', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Module', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Due', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Status', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Update', 'advit-ems' ); ?></th></tr></thead>
					<tbody><?php foreach ( $tasks as $task ) : ?>
						<tr>
							<td><strong><?php echo esc_html( $task->title ); ?></strong><?php if ( '' !== (string) $task->description ) : ?><br><?php echo esc_html( (string) $task->description ); ?><?php endif; ?></td>
							<td><?php echo esc_html( self::MODULES[ $task->module_slug ] ?? ucfirst( str_replace( '_', ' ', $task->module_slug ) ) ); ?></td>
							<td><?php echo esc_html( $task->due_at ? self::format_datetime( (string) $task->due_at ) : __( 'No due date', 'advit-ems' ) ); ?></td>
							<td><?php echo esc_html( 'completed' === $task->progress_status ? __( 'Complete', 'advit-ems' ) : __( 'Remaining', 'advit-ems' ) ); ?></td>
							<td><form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
								<?php wp_nonce_field( 'advit_learning_complete_' . (int) $task->id ); ?>
								<input type="hidden" name="action" value="advit_learning_complete_task">
								<input type="hidden" name="task_id" value="<?php echo esc_attr( (string) $task->id ); ?>">
								<input type="hidden" name="status" value="<?php echo esc_attr( 'completed' === $task->progress_status ? 'pending' : 'completed' ); ?>">
								<button class="advit-portal-button" type="submit"><?php echo esc_html( 'completed' === $task->progress_status ? __( 'Reopen', 'advit-ems' ) : __( 'Mark complete', 'advit-ems' ) ); ?></button>
							</form></td>
						</tr>
					<?php endforeach; ?></tbody>
				</table></div>
			<?php endif; ?>
		</div>

		<div class="advit-portal-card advit-student-material-library" id="advit-student-material-library">
			<h2><?php esc_html_e( 'Study materials', 'advit-ems' ); ?></h2>
			<p class="advit-portal-muted"><?php esc_html_e( 'Materials are grouped by course and section with received date. Click any file to open and read it inside the portal. Download, copy, save, and print remain blocked until approved by an administrator.', 'advit-ems' ); ?></p>
			<?php if ( empty( $materials ) ) : ?>
				<p><?php esc_html_e( 'Your teacher has not uploaded materials for this batch yet.', 'advit-ems' ); ?></p>
			<?php else : ?>
				<?php
				$materials_by_module = array();
				foreach ( $materials as $material ) {
					$module = (string) get_post_meta( $material->ID, '_advit_material_module', true );
					$module = isset( self::MODULES[ $module ] ) ? $module : 'other';
					$materials_by_module[ $module ][] = $material;
				}
				?>
				<div class="advit-material-course-heading">
					<span><?php echo esc_html( self::course( (string) $course_slug ) ); ?></span>
					<strong><?php echo esc_html( (string) $batch_code ); ?></strong>
				</div>
				<div class="advit-material-module-groups">
					<?php foreach ( $materials_by_module as $module => $module_materials ) : ?>
						<details class="advit-material-module-group" open>
							<summary><strong><?php echo esc_html( self::MODULES[ $module ] ?? __( 'Other', 'advit-ems' ) ); ?></strong><span><?php echo esc_html( sprintf( _n( '%d material', '%d materials', count( $module_materials ), 'advit-ems' ), count( $module_materials ) ) ); ?></span></summary>
							<div class="advit-material-card-grid">
								<?php foreach ( $module_materials as $material ) : ?>
									<?php
									$resource_url = (string) get_post_meta( $material->ID, '_advit_material_url', true );
									$download_url = wp_nonce_url(
										add_query_arg( array( 'action' => 'advit_learning_download_material', 'material_id' => (int) $material->ID ), admin_url( 'admin-post.php' ) ),
										'advit_learning_download_material_' . (int) $material->ID
									);
									$mime = (string) get_post_meta( $material->ID, '_advit_material_mime', true );
									$preview_url = add_query_arg( 'preview', '1', $download_url );
									$poster_path = (string) get_post_meta( $material->ID, '_advit_material_poster_path', true );
									$previewable = '' === $resource_url && self::is_previewable_material_mime( $mime );
									$download_approved = '1' === (string) get_post_meta( $material->ID, '_advit_material_download_allowed', true );
									$received_date = get_the_date( 'M j, Y · g:i A', $material );
									$material_kind = str_starts_with( $mime, 'image/' ) ? 'image' : ( str_starts_with( $mime, 'video/' ) ? 'video' : ( str_starts_with( $mime, 'audio/' ) ? 'audio' : 'pdf' ) );
									?>
									<article class="advit-material-card">
										<div class="advit-material-card-meta">
											<span class="advit-material-card-kind"><?php echo esc_html( self::course( (string) $course_slug ) . ' · ' . ( self::MODULES[ $module ] ?? __( 'Study material', 'advit-ems' ) ) ); ?></span>
											<span class="advit-material-access-badge <?php echo $download_approved ? 'is-approved' : 'is-view-only'; ?>"><?php echo esc_html( $download_approved ? __( 'Download approved', 'advit-ems' ) : __( 'View only', 'advit-ems' ) ); ?></span>
										</div>
										<h3><?php echo esc_html( get_the_title( $material ) ); ?></h3>
										<p class="advit-material-received"><?php echo esc_html( sprintf( __( 'Received: %s', 'advit-ems' ), $received_date ) ); ?></p>
										<div class="advit-material-card-actions">
											<?php if ( $previewable ) : ?>
												<button type="button" class="advit-portal-button advit-material-open" data-material-preview="<?php echo esc_attr( $preview_url ); ?>" data-material-title="<?php echo esc_attr( get_the_title( $material ) ); ?>" data-material-type="<?php echo esc_attr( $material_kind ); ?>" data-material-approved="<?php echo $download_approved ? '1' : '0'; ?>"<?php echo '' !== $poster_path ? ' data-material-poster="' . esc_attr( add_query_arg( 'poster', '1', $preview_url ) ) . '"' : ''; ?>><?php esc_html_e( 'Open in portal', 'advit-ems' ); ?></button>
											<?php elseif ( '' !== $resource_url ) : ?>
												<button type="button" class="advit-portal-button advit-material-open" data-material-preview="<?php echo esc_attr( $resource_url ); ?>" data-material-title="<?php echo esc_attr( get_the_title( $material ) ); ?>" data-material-type="link" data-material-approved="<?php echo $download_approved ? '1' : '0'; ?>"><?php esc_html_e( 'Open in portal', 'advit-ems' ); ?></button>
											<?php else : ?>
												<span class="advit-material-preview-unavailable"><?php esc_html_e( 'Portal preview is not available for this file type.', 'advit-ems' ); ?></span>
											<?php endif; ?>
											<?php if ( $download_approved && '' === $resource_url ) : ?>
												<a class="advit-portal-button is-secondary" href="<?php echo esc_url( $download_url ); ?>"><?php esc_html_e( 'Download', 'advit-ems' ); ?></a>
											<?php endif; ?>
										</div>
									</article>
								<?php endforeach; ?>
							</div>
						</details>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>

		<div class="advit-portal-card advit-lesson-template-library" data-advit-template-carousel>
			<div class="advit-lesson-template-heading">
				<div>
					<h2><?php esc_html_e( 'Exam templates & practice guides', 'advit-ems' ); ?></h2>
					<p><?php esc_html_e( 'Open a template card to preview the instructor’s guide. Your course materials appear here when published by ADVIT staff.', 'advit-ems' ); ?></p>
				</div>
				<div class="advit-lesson-template-arrows" aria-label="<?php esc_attr_e( 'Template carousel navigation', 'advit-ems' ); ?>">
					<button type="button" data-template-prev aria-label="<?php esc_attr_e( 'Previous templates', 'advit-ems' ); ?>"><span aria-hidden="true">‹</span></button>
					<button type="button" data-template-next aria-label="<?php esc_attr_e( 'Next templates', 'advit-ems' ); ?>"><span aria-hidden="true">›</span></button>
				</div>
			</div>
			<?php if ( empty( $lesson_templates ) ) : ?>
				<p><?php esc_html_e( 'No exam templates have been published for your course yet.', 'advit-ems' ); ?></p>
			<?php else : ?>
				<div class="advit-lesson-template-viewport">
					<div class="advit-lesson-template-track" data-template-track>
					<?php foreach ( $lesson_templates as $lesson_template ) : ?>
						<?php
						$template_type = (string) get_post_meta( $lesson_template->ID, '_advit_template_type', true );
						$template_course = (string) get_post_meta( $lesson_template->ID, '_advit_template_course', true );
						$resource_url = (string) get_post_meta( $lesson_template->ID, '_advit_template_url', true );
						$download_allowed = '1' === (string) get_post_meta( $lesson_template->ID, '_advit_template_download_allowed', true );
						$template_excerpt = trim( (string) $lesson_template->post_excerpt );
						if ( '' === $template_excerpt ) {
							$template_excerpt = wp_trim_words( wp_strip_all_tags( (string) $lesson_template->post_content ), 24 );
						}
						$template_category = ucwords( str_replace( array( '_', '-' ), ' ', $template_type ?: 'Practice guide' ) );
						?>
						<article class="advit-lesson-template-card">
							<?php if ( has_post_thumbnail( $lesson_template->ID ) ) : ?>
								<div class="advit-lesson-template-image"><?php echo get_the_post_thumbnail( $lesson_template->ID, 'medium_large', array( 'loading' => 'lazy', 'decoding' => 'async' ) ); ?></div>
							<?php else : ?>
								<div class="advit-lesson-template-image advit-lesson-template-placeholder" aria-hidden="true"><span><?php echo esc_html( strtoupper( substr( $template_type ?: 'guide', 0, 2 ) ) ); ?></span></div>
							<?php endif; ?>
							<div class="advit-lesson-template-content">
								<span class="advit-lesson-template-tag"><?php echo esc_html( $template_category ); ?></span>
								<h3><?php echo esc_html( get_the_title( $lesson_template ) ); ?></h3>
								<p><?php echo esc_html( $template_excerpt ); ?></p>
								<button type="button" class="advit-lesson-template-preview-button" data-template-study="<?php echo esc_attr( 'advit-template-study-' . (int) $lesson_template->ID ); ?>" data-template-download-approved="<?php echo $download_allowed ? '1' : '0'; ?>"><?php esc_html_e( 'Preview template', 'advit-ems' ); ?></button>
								<?php if ( '' !== $template_course ) : ?><span class="advit-lesson-template-course"><?php echo esc_html( 'all' === $template_course ? __( 'All courses', 'advit-ems' ) : ucfirst( str_replace( '_', ' ', $template_course ) ) ); ?></span><?php endif; ?>
							</div>
						</article>
					<?php endforeach; ?>
					</div>
				</div>
				<div class="advit-lesson-template-dots" data-template-dots aria-label="<?php esc_attr_e( 'Template carousel pages', 'advit-ems' ); ?>"></div>
				<div class="advit-lesson-template-study-sources" hidden>
					<?php foreach ( $lesson_templates as $lesson_template ) : ?>
						<?php
						$template_type = (string) get_post_meta( $lesson_template->ID, '_advit_template_type', true );
						$template_category = ucwords( str_replace( array( '_', '-' ), ' ', $template_type ?: 'Practice guide' ) );
						$resource_url = (string) get_post_meta( $lesson_template->ID, '_advit_template_url', true );
						$download_allowed = '1' === (string) get_post_meta( $lesson_template->ID, '_advit_template_download_allowed', true );
						?>
						<div id="<?php echo esc_attr( 'advit-template-study-' . (int) $lesson_template->ID ); ?>" data-template-title="<?php echo esc_attr( get_the_title( $lesson_template ) ); ?>" data-template-category="<?php echo esc_attr( $template_category ); ?>" data-template-download-approved="<?php echo $download_allowed ? '1' : '0'; ?>"<?php echo '' !== $resource_url ? ' data-template-resource="' . esc_attr( $resource_url ) . '"' : ''; ?>>
							<?php echo wp_kses_post( apply_filters( 'the_content', (string) $lesson_template->post_content ) ); ?>
						</div>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>

		<div class="advit-portal-card">
			<h2><?php esc_html_e( 'My learning calendar & reminders', 'advit-ems' ); ?></h2>
			<?php if ( empty( $calendar_items ) ) : ?>
				<p><?php esc_html_e( 'No upcoming class, mock test, or reminder is scheduled for your batch.', 'advit-ems' ); ?></p>
			<?php else : ?>
				<div class="advit-portal-table-wrap"><table class="advit-portal-table">
					<thead><tr><th><?php esc_html_e( 'Date and time', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Calendar item', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Details', 'advit-ems' ); ?></th></tr></thead>
					<tbody><?php foreach ( $calendar_items as $event ) : ?>
						<tr><td><?php echo esc_html( self::format_datetime( (string) $event->starts_at ) ); ?><?php if ( $event->ends_at ) : ?><br><?php esc_html_e( 'Until', 'advit-ems' ); ?> <?php echo esc_html( self::format_datetime( (string) $event->ends_at, false ) ); ?><?php endif; ?></td><td><strong><?php echo esc_html( $event->title ); ?></strong><br><?php echo esc_html( ucfirst( str_replace( '_', ' ', $event->event_type ) ) ); ?></td><td><?php echo esc_html( (string) $event->description ); ?><?php if ( ! empty( $event->join_url ) ) : ?><br><a class="advit-portal-button" href="<?php echo esc_url( (string) $event->join_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Join meeting', 'advit-ems' ); ?></a><?php endif; ?></td></tr>
					<?php endforeach; ?></tbody>
				</table></div>
			<?php endif; ?>
			<p class="description"><?php esc_html_e( 'Class sessions are generated from your batch schedule. Email reminders are sent for manually scheduled events when WordPress scheduled tasks run.', 'advit-ems' ); ?></p>
		</div>
		<?php
	}

	public static function render_staff_panel( bool $teacher_workspace = false ): void {
		global $wpdb;
		$user = wp_get_current_user();
		$teacher_only = $teacher_workspace
			|| ( in_array( 'advit_teacher', (array) $user->roles, true ) && ! current_user_can( 'manage_options' ) && ! in_array( 'advit_super_admin', (array) $user->roles, true ) );
		$batches_sql = "SELECT id, name, course_slug, teacher_id, class_days, start_time, end_time, start_date, end_date, delivery_mode, join_url FROM {$wpdb->prefix}advit_batches WHERE status = 'active' AND is_demo = 0";
		$batches = $teacher_only
			? $wpdb->get_results( $wpdb->prepare( $batches_sql . ' AND teacher_id = %d ORDER BY name', $user->ID ) )
			: $wpdb->get_results( $batches_sql . ' ORDER BY name' );
		$teacher_student_count = 0;
		if ( $teacher_only ) {
			$teacher_student_count = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(DISTINCT s.id) FROM {$wpdb->prefix}advit_students s INNER JOIN {$wpdb->prefix}advit_batches b ON b.name = s.batch_code WHERE b.teacher_id = %d AND b.status = 'active' AND b.is_demo = 0 AND s.archived = 0 AND s.status = 'active' AND (s.remarks IS NULL OR s.remarks NOT LIKE %s)", (int) $user->ID, '%DEMO DATA%' ) );
			if ( null === $teacher_student_count ) {
				error_log( 'ADVIT teacher dashboard student count query failed: ' . $wpdb->last_error );
				wp_die( esc_html__( 'The teacher student summary could not be loaded.', 'advit-ems' ), '', array( 'response' => 500 ) );
			}
			$teacher_student_count = (int) $teacher_student_count;
		}
		$tasks_sql = "SELECT t.id, t.batch_code, t.title, t.module_slug, t.due_at, b.course_slug, COUNT(DISTINCT s.id) AS assigned_count, SUM(CASE WHEN p.status = 'completed' THEN 1 ELSE 0 END) AS completed_count
			FROM {$wpdb->prefix}advit_learning_tasks t
			INNER JOIN {$wpdb->prefix}advit_batches b ON b.name = t.batch_code AND b.status = 'active' AND b.is_demo = 0
			LEFT JOIN {$wpdb->prefix}advit_students s ON s.batch_code = t.batch_code AND s.archived = 0 AND s.status = 'active' AND s.user_id > 0 AND (s.remarks IS NULL OR s.remarks NOT LIKE '%DEMO DATA%')
			LEFT JOIN {$wpdb->prefix}advit_task_progress p ON p.task_id = t.id AND p.student_id = s.id";
		if ( $teacher_only ) {
			$tasks_sql .= $wpdb->prepare( ' WHERE b.teacher_id = %d', $user->ID );
		}
		$tasks = $wpdb->get_results( $tasks_sql . ' GROUP BY t.id ORDER BY t.due_at ASC, t.id DESC LIMIT 50' );
		$events = $teacher_only
			? $wpdb->get_results( $wpdb->prepare( "SELECT e.title, e.event_type, e.starts_at, e.batch_code FROM {$wpdb->prefix}advit_calendar_events e INNER JOIN {$wpdb->prefix}advit_batches b ON b.name = e.batch_code WHERE b.teacher_id = %d AND b.status = 'active' AND b.is_demo = 0 AND e.batch_code <> '' AND e.starts_at >= %s ORDER BY e.starts_at ASC LIMIT 30", $user->ID, current_time( 'mysql' ) ) )
			: $wpdb->get_results( $wpdb->prepare( "SELECT e.title, e.event_type, e.starts_at, e.batch_code FROM {$wpdb->prefix}advit_calendar_events e INNER JOIN {$wpdb->prefix}advit_batches b ON b.name = e.batch_code WHERE b.status = 'active' AND b.is_demo = 0 AND e.batch_code <> '' AND e.starts_at >= %s ORDER BY e.starts_at ASC LIMIT 30", current_time( 'mysql' ) ) );
		if ( null === $batches || null === $tasks || null === $events ) {
			error_log( 'ADVIT teacher dashboard data query failed: ' . $wpdb->last_error );
			wp_die( esc_html__( 'The class dashboard could not be loaded. Please try again or contact the site administrator.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		$can_manage_staff_calendar = self::can_manage_staff_calendar();
		$is_staff_member = (bool) array_intersect( self::STAFF_CALENDAR_ROLES, (array) $user->roles );
		$staff_calendar_events = ( $can_manage_staff_calendar || $is_staff_member )
			? self::get_staff_calendar_events( (int) $user->ID, $can_manage_staff_calendar )
			: array();
		$staff_users = $can_manage_staff_calendar ? self::staff_calendar_users() : array();
		$material_upload_limit = min( self::MAX_MATERIAL_UPLOAD_BYTES, (int) wp_max_upload_size() );
		$material_students = array();
		$material_history = array();
		if ( $teacher_only || advit_user_can( 'learning', 'add' ) ) {
			$material_students_query = "SELECT s.id, s.student_code, s.full_name, s.batch_code
				FROM {$wpdb->prefix}advit_students s
				INNER JOIN {$wpdb->prefix}advit_batches b ON b.name = s.batch_code
				WHERE b.status = 'active' AND b.is_demo = 0 AND s.archived = 0 AND s.status = 'active' AND s.user_id > 0
				AND (s.remarks IS NULL OR s.remarks NOT LIKE '%DEMO DATA%')";
			if ( $teacher_only ) {
				$material_students_query .= $wpdb->prepare( ' AND b.teacher_id = %d', $user->ID );
			}
			$material_students = $wpdb->get_results( $material_students_query . ' ORDER BY b.name ASC, s.full_name ASC' );
			if ( null === $material_students ) {
				error_log( 'ADVIT teacher material student list query failed: ' . $wpdb->last_error );
				wp_die( esc_html__( 'The student list for study materials could not be loaded.', 'advit-ems' ), '', array( 'response' => 500 ) );
			}
			$history_query = array(
				'post_type' => 'advit_material',
				'post_status' => 'publish',
				'posts_per_page' => 50,
				'orderby' => 'date',
				'order' => 'DESC',
			);
			if ( $teacher_only ) {
				$batch_names = array_values( array_filter( array_map( static fn( object $batch ): string => (string) $batch->name, $batches ) ) );
				$history_query['meta_query'] = array(
					array(
						'key' => '_advit_material_batch',
						'value' => $batch_names,
						'compare' => 'IN',
					),
				);
			}
			$material_history = get_posts( $history_query );
		}
		$attendance_batch_id = isset( $_GET['attendance_batch'] ) && is_scalar( $_GET['attendance_batch'] ) ? absint( $_GET['attendance_batch'] ) : 0;
		$attendance_date = isset( $_GET['attendance_date'] ) && is_string( $_GET['attendance_date'] ) ? sanitize_text_field( wp_unslash( $_GET['attendance_date'] ) ) : current_time( 'Y-m-d' );
		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $attendance_date ) || ! checkdate( (int) substr( $attendance_date, 5, 2 ), (int) substr( $attendance_date, 8, 2 ), (int) substr( $attendance_date, 0, 4 ) ) ) {
			$attendance_date = current_time( 'Y-m-d' );
		}
		$attendance_batch = null;
		foreach ( $batches as $batch ) {
			if ( (int) $batch->id === $attendance_batch_id ) {
				$attendance_batch = $batch;
				break;
			}
		}
		if ( ! $attendance_batch && ! empty( $batches ) ) {
			$attendance_batch = $batches[0];
			$attendance_batch_id = (int) $attendance_batch->id;
		}
		$attendance_students = array();
		$attendance_by_student = array();
		if ( $attendance_batch && advit_user_can( 'attendance', 'add' ) ) {
			$attendance_students = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT id, student_code, full_name FROM {$wpdb->prefix}advit_students WHERE batch_code = %s AND archived = 0 AND status = 'active' AND (remarks IS NULL OR remarks NOT LIKE %s) ORDER BY full_name ASC",
					(string) $attendance_batch->name,
					'%DEMO DATA%'
				)
			);
			$attendance_records = Advit_Attendance::get_batch_attendance( $attendance_batch_id, $attendance_date );
			if ( null === $attendance_students || null === $attendance_records ) {
				error_log( 'ADVIT teacher attendance display query failed: ' . $wpdb->last_error );
				wp_die( esc_html__( 'The class attendance list could not be loaded.', 'advit-ems' ), '', array( 'response' => 500 ) );
			}
			foreach ( $attendance_records as $attendance_record ) {
				$attendance_by_student[ (int) $attendance_record->student_id ] = (string) $attendance_record->status;
			}
		}
		$attendance_date_error = $attendance_batch ? self::attendance_date_error( $attendance_date, $attendance_batch ) : '';
		?>
		<?php if ( $teacher_only ) : ?>
			<?php
			$task_progress = self::summarize_task_progress( $tasks );
			$teacher_sessions = array();
			foreach ( $batches as $teacher_batch ) {
				$next_session = Advit_Class_Enrollment::get_next_session( $teacher_batch );
				if ( $next_session ) {
					$teacher_sessions[] = array(
						'batch' => $teacher_batch,
						'session' => $next_session,
					);
				}
			}
			usort(
				$teacher_sessions,
				static function ( array $left, array $right ): int {
					return $left['session']['start'] <=> $right['session']['start'];
				}
			);
			?>
			<section class="advit-teacher-dashboard" id="advit-teacher-overview" aria-labelledby="advit-teacher-dashboard-title">
				<div class="advit-teacher-dashboard-hero">
					<div>
						<p class="advit-teacher-dashboard-eyebrow"><?php esc_html_e( 'TEACHER WORKSPACE', 'advit-ems' ); ?></p>
						<h2 id="advit-teacher-dashboard-title"><?php echo esc_html( sprintf( __( 'Welcome back, %s', 'advit-ems' ), $user->display_name ) ); ?></h2>
						<p><?php esc_html_e( 'Your classes, learners, study materials, and teaching tasks are all in one place.', 'advit-ems' ); ?></p>
					</div>
					<a href="#advit-dashboard-classes"><?php esc_html_e( 'View class schedule', 'advit-ems' ); ?></a>
				</div>

				<div class="advit-teacher-dashboard-stats">
					<article class="advit-teacher-dashboard-stat">
						<span><?php esc_html_e( 'ACTIVE BATCHES', 'advit-ems' ); ?></span>
						<strong><?php echo esc_html( (string) count( $batches ) ); ?></strong>
						<small><?php esc_html_e( 'Assigned to your account', 'advit-ems' ); ?></small>
					</article>
					<article class="advit-teacher-dashboard-stat">
						<span><?php esc_html_e( 'ACTIVE STUDENTS', 'advit-ems' ); ?></span>
						<strong><?php echo esc_html( (string) $teacher_student_count ); ?></strong>
						<small><?php esc_html_e( 'Across your assigned batches', 'advit-ems' ); ?></small>
					</article>
					<article class="advit-teacher-dashboard-stat">
						<span><?php esc_html_e( 'TASKS IN PROGRESS', 'advit-ems' ); ?></span>
						<strong><?php echo esc_html( (string) $task_progress['pending'] ); ?></strong>
						<small><?php esc_html_e( 'Learner task completions remaining', 'advit-ems' ); ?></small>
					</article>
					<article class="advit-teacher-dashboard-stat">
						<span><?php esc_html_e( 'TASK COMPLETION', 'advit-ems' ); ?></span>
						<strong><?php echo null === $task_progress['rate'] ? '—' : esc_html( $task_progress['rate'] . '%' ); ?></strong>
						<small>
							<?php
							if ( null === $task_progress['rate'] ) {
								esc_html_e( 'Assign a task to start tracking progress', 'advit-ems' );
							} else {
								echo esc_html( sprintf( __( '%1$d of %2$d learner tasks completed', 'advit-ems' ), $task_progress['completed'], $task_progress['assigned'] ) );
							}
							?>
						</small>
					</article>
				</div>

				<nav class="advit-teacher-dashboard-actions" aria-label="<?php esc_attr_e( 'Teacher quick actions', 'advit-ems' ); ?>">
					<a href="#advit-learning-add-task"><strong><?php esc_html_e( 'Assign a task', 'advit-ems' ); ?></strong><span><?php esc_html_e( 'Give a batch new practice work', 'advit-ems' ); ?></span></a>
					<a href="#advit-learning-upload-material"><strong><?php esc_html_e( 'Upload study material', 'advit-ems' ); ?></strong><span><?php esc_html_e( 'Share a file or learning link', 'advit-ems' ); ?></span></a>
					<a href="#advit-teacher-attendance"><strong><?php esc_html_e( 'Record attendance', 'advit-ems' ); ?></strong><span><?php esc_html_e( 'Mark a class register', 'advit-ems' ); ?></span></a>
					<a href="#advit-learning-add-event"><strong><?php esc_html_e( 'Schedule an event', 'advit-ems' ); ?></strong><span><?php esc_html_e( 'Notify your batch about a class or update', 'advit-ems' ); ?></span></a>
				</nav>

				<div class="advit-teacher-dashboard-content">
					<section class="advit-portal-card advit-teacher-dashboard-panel">
						<div class="advit-teacher-dashboard-panel-heading">
							<h2><?php esc_html_e( 'My next classes', 'advit-ems' ); ?></h2>
							<a href="#advit-dashboard-classes"><?php esc_html_e( 'Full schedule', 'advit-ems' ); ?></a>
						</div>
						<?php if ( empty( $teacher_sessions ) ) : ?>
							<p><?php esc_html_e( 'No upcoming class is scheduled for your assigned batches.', 'advit-ems' ); ?></p>
						<?php else : ?>
							<div class="advit-portal-table-wrap">
								<table class="advit-portal-table">
									<thead><tr><th><?php esc_html_e( 'Batch / course', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Date and time', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Status', 'advit-ems' ); ?></th></tr></thead>
									<tbody>
										<?php foreach ( array_slice( $teacher_sessions, 0, 4 ) as $item ) : ?>
											<tr>
												<td><strong><?php echo esc_html( (string) $item['batch']->name ); ?></strong><br><small><?php echo esc_html( self::course( (string) $item['batch']->course_slug ) ); ?></small></td>
												<td><?php echo esc_html( wp_date( 'D, M j · g:i A', $item['session']['start']->getTimestamp(), wp_timezone() ) ); ?></td>
												<td><span class="advit-live-indicator<?php echo $item['session']['live'] ? ' is-live' : ''; ?>" data-class-live-clock data-start="<?php echo esc_attr( (string) $item['session']['start']->getTimestamp() ); ?>" data-end="<?php echo esc_attr( (string) $item['session']['end']->getTimestamp() ); ?>" data-label-live="<?php esc_attr_e( 'LIVE NOW', 'advit-ems' ); ?>" data-label-upcoming="<?php esc_attr_e( 'Upcoming', 'advit-ems' ); ?>" data-label-ended="<?php esc_attr_e( 'Class ended', 'advit-ems' ); ?>"><?php echo esc_html( $item['session']['live'] ? __( 'LIVE NOW', 'advit-ems' ) : __( 'Upcoming', 'advit-ems' ) ); ?></span></td>
											</tr>
										<?php endforeach; ?>
									</tbody>
								</table>
							</div>
						<?php endif; ?>
					</section>

					<div class="advit-teacher-dashboard-side">
						<section class="advit-portal-card advit-teacher-dashboard-panel">
							<div class="advit-teacher-dashboard-panel-heading">
								<h2><?php esc_html_e( 'Task progress', 'advit-ems' ); ?></h2>
								<a href="#advit-learning-tasks"><?php esc_html_e( 'View tasks', 'advit-ems' ); ?></a>
							</div>
							<?php if ( null === $task_progress['rate'] ) : ?>
								<p><?php esc_html_e( 'Progress will appear here after learners are assigned tasks.', 'advit-ems' ); ?></p>
							<?php else : ?>
								<div class="advit-teacher-dashboard-progress-label"><span><?php esc_html_e( 'Completed', 'advit-ems' ); ?></span><strong><?php echo esc_html( $task_progress['rate'] . '%' ); ?></strong></div>
								<progress max="100" value="<?php echo esc_attr( (string) $task_progress['rate'] ); ?>"><?php echo esc_html( $task_progress['rate'] . '%' ); ?></progress>
								<p><?php echo esc_html( sprintf( __( '%1$d of %2$d learner tasks completed', 'advit-ems' ), $task_progress['completed'], $task_progress['assigned'] ) ); ?></p>
							<?php endif; ?>
						</section>
						<section class="advit-portal-card advit-teacher-dashboard-panel">
							<div class="advit-teacher-dashboard-panel-heading">
								<h2><?php esc_html_e( 'Upcoming events', 'advit-ems' ); ?></h2>
								<a href="#advit-learning-calendar"><?php esc_html_e( 'Calendar', 'advit-ems' ); ?></a>
							</div>
							<?php if ( empty( $events ) ) : ?>
								<p><?php esc_html_e( 'No upcoming batch events are scheduled.', 'advit-ems' ); ?></p>
							<?php else : ?>
								<ul class="advit-teacher-dashboard-event-list">
									<?php foreach ( array_slice( $events, 0, 3 ) as $event ) : ?>
										<li><strong><?php echo esc_html( (string) $event->title ); ?></strong><span><?php echo esc_html( (string) $event->batch_code . ' · ' . self::format_datetime( (string) $event->starts_at ) ); ?></span></li>
									<?php endforeach; ?>
								</ul>
							<?php endif; ?>
						</section>
					</div>
				</div>
			</section>
		<?php endif; ?>
		<div class="advit-portal-card" id="advit-learning-tasks">
			<h2><?php echo esc_html( $teacher_only ? __( 'My batch task progress', 'advit-ems' ) : __( 'Group learning tasks & module progress', 'advit-ems' ) ); ?></h2>
			<?php if ( empty( $tasks ) ) : ?><p><?php esc_html_e( 'No learning tasks have been assigned yet.', 'advit-ems' ); ?></p>
			<?php else : ?><div class="advit-portal-table-wrap"><table class="advit-portal-table"><thead><tr><th><?php esc_html_e( 'Batch', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Task / module', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Due', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Complete', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Remaining', 'advit-ems' ); ?></th></tr></thead><tbody>
				<?php foreach ( $tasks as $task ) : $assigned = (int) $task->assigned_count; $completed = (int) $task->completed_count; ?>
					<tr><td><?php echo esc_html( (string) $task->batch_code ); ?></td><td><?php echo esc_html( $task->title . ' · ' . ( self::MODULES[ $task->module_slug ] ?? ucfirst( str_replace( '_', ' ', $task->module_slug ) ) ) ); ?></td><td><?php echo esc_html( $task->due_at ? self::format_datetime( (string) $task->due_at ) : __( 'No due date', 'advit-ems' ) ); ?></td><td><?php echo esc_html( $completed . ' / ' . $assigned ); ?></td><td><?php echo esc_html( (string) max( 0, $assigned - $completed ) ); ?></td></tr>
				<?php endforeach; ?>
			</tbody></table></div><?php endif; ?>
		</div>
		<div class="advit-portal-card" id="advit-learning-calendar">
			<h2><?php esc_html_e( 'Upcoming class and mock-test calendar', 'advit-ems' ); ?></h2>
			<?php if ( empty( $events ) ) : ?><p><?php esc_html_e( 'No upcoming events are scheduled.', 'advit-ems' ); ?></p>
			<?php else : ?><div class="advit-portal-table-wrap"><table class="advit-portal-table"><thead><tr><th><?php esc_html_e( 'Date and time', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Event', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Batch', 'advit-ems' ); ?></th></tr></thead><tbody><?php foreach ( $events as $event ) : ?><tr><td><?php echo esc_html( self::format_datetime( (string) $event->starts_at ) ); ?></td><td><?php echo esc_html( $event->title . ' · ' . ucfirst( str_replace( '_', ' ', $event->event_type ) ) ); ?></td><td><?php echo esc_html( $event->batch_code ); ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
		</div>
		<?php if ( $teacher_only || advit_user_can( 'attendance', 'add' ) ) : ?>
			<div class="advit-portal-card" id="advit-teacher-attendance">
				<h2><?php esc_html_e( 'Record class attendance', 'advit-ems' ); ?></h2>
				<?php if ( isset( $_GET['teacher_notice'] ) && 'attendance_saved' === sanitize_key( wp_unslash( $_GET['teacher_notice'] ) ) ) : ?><p class="advit-staff-calendar-notice is-success" role="status"><?php esc_html_e( 'Attendance was saved for this class.', 'advit-ems' ); ?></p><?php endif; ?>
				<?php if ( empty( $batches ) ) : ?>
					<p><?php esc_html_e( 'An administrator must assign you to a teaching batch before you can record attendance.', 'advit-ems' ); ?></p>
				<?php else : ?>
					<form class="advit-portal-form" method="get" action="<?php echo esc_url( get_permalink() ?: home_url( '/' ) ); ?>">
						<?php if ( $teacher_only && in_array( 'advit_staff_admin', (array) $user->roles, true ) ) : ?><input type="hidden" name="dashboard_view" value="teacher"><?php endif; ?>
						<label><?php esc_html_e( 'My batch', 'advit-ems' ); ?><select name="attendance_batch" required><?php foreach ( $batches as $batch ) : ?><option value="<?php echo esc_attr( (string) $batch->id ); ?>" <?php selected( $attendance_batch_id, (int) $batch->id ); ?>><?php echo esc_html( $batch->name . ' · ' . self::course( (string) $batch->course_slug ) ); ?></option><?php endforeach; ?></select></label>
						<label><?php esc_html_e( 'Class date', 'advit-ems' ); ?><input type="date" name="attendance_date" value="<?php echo esc_attr( $attendance_date ); ?>" required></label>
						<button class="advit-portal-button" type="submit"><?php esc_html_e( 'Load class list', 'advit-ems' ); ?></button>
					</form>
					<?php if ( $attendance_batch ) : ?>
						<?php
						$batch_date_range = array_filter(
							array(
								self::usable_batch_date( (string) $attendance_batch->start_date ),
								self::usable_batch_date( (string) $attendance_batch->end_date ),
							)
						);
						?>
						<p class="description"><?php printf( esc_html__( 'Attendance can only be saved for a past or current date within the batch dates and on these class days: %1$s. Batch dates: %2$s.', 'advit-ems' ), esc_html( (string) $attendance_batch->class_days ), esc_html( $batch_date_range ? implode( ' – ', $batch_date_range ) : __( 'not set', 'advit-ems' ) ) ); ?></p>
						<?php if ( '' !== $attendance_date_error ) : ?><p class="advit-staff-calendar-notice is-warning" role="alert"><?php echo esc_html( $attendance_date_error ); ?></p><?php endif; ?>
					<?php endif; ?>
					<?php if ( empty( $attendance_students ) ) : ?>
						<p><?php esc_html_e( 'No active students are assigned to this batch yet.', 'advit-ems' ); ?></p>
					<?php else : ?>
						<form class="advit-portal-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
							<?php wp_nonce_field( 'advit_learning_mark_attendance_' . $attendance_batch_id ); ?>
							<input type="hidden" name="action" value="advit_learning_mark_attendance">
							<input type="hidden" name="batch_id" value="<?php echo esc_attr( (string) $attendance_batch_id ); ?>">
							<input type="hidden" name="attendance_date" value="<?php echo esc_attr( $attendance_date ); ?>">
							<input type="hidden" name="return_to" value="<?php echo esc_url( $teacher_only && in_array( 'advit_staff_admin', (array) $user->roles, true ) ? add_query_arg( 'dashboard_view', 'teacher', get_permalink() ?: home_url( '/' ) ) : ( get_permalink() ?: home_url( '/' ) ) ); ?>">
							<?php if ( $teacher_only ) : ?><input type="hidden" name="teacher_workspace" value="1"><?php endif; ?>
							<div class="advit-portal-table-wrap"><table class="advit-portal-table">
								<thead><tr><th><?php esc_html_e( 'Student', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Attendance', 'advit-ems' ); ?></th></tr></thead>
								<tbody><?php foreach ( $attendance_students as $student ) : ?>
									<tr><td><?php echo esc_html( $student->full_name . ' · ' . $student->student_code ); ?></td><td><label class="screen-reader-text" for="advit-attendance-<?php echo esc_attr( (string) $student->id ); ?>"><?php echo esc_html( sprintf( __( 'Attendance for %s', 'advit-ems' ), $student->full_name ) ); ?></label>
										<select id="advit-attendance-<?php echo esc_attr( (string) $student->id ); ?>" name="records[<?php echo esc_attr( (string) $student->id ); ?>]" required>
											<option value=""><?php esc_html_e( 'Choose status', 'advit-ems' ); ?></option>
											<?php foreach ( Advit_Attendance::STATUSES as $attendance_status ) : ?><option value="<?php echo esc_attr( $attendance_status ); ?>" <?php selected( $attendance_by_student[ (int) $student->id ] ?? '', $attendance_status ); ?>><?php echo esc_html( ucfirst( $attendance_status ) ); ?></option><?php endforeach; ?>
										</select>
									</td></tr>
								<?php endforeach; ?></tbody>
							</table></div>
							<label><?php esc_html_e( 'Note (optional)', 'advit-ems' ); ?><textarea name="attendance_note" maxlength="500" rows="2"></textarea></label>
							<button class="advit-portal-button" type="submit"><?php esc_html_e( 'Save attendance', 'advit-ems' ); ?></button>
						</form>
					<?php endif; ?>
				<?php endif; ?>
			</div>
		<?php endif; ?>
		<?php if ( $can_manage_staff_calendar || $is_staff_member ) : ?>
			<div class="advit-portal-card" id="advit-staff-calendar">
				<h2><?php echo esc_html( $can_manage_staff_calendar ? __( 'Staff calendar', 'advit-ems' ) : __( 'My schedule', 'advit-ems' ) ); ?></h2>
				<?php if ( $is_staff_member ) : ?>
					<?php Advit_Push_Notifications::render_controls(); ?>
				<?php endif; ?>
				<?php if ( $can_manage_staff_calendar && isset( $_GET['advit_calendar_notice'] ) && is_string( $_GET['advit_calendar_notice'] ) ) : ?>
					<?php $calendar_notice = sanitize_key( wp_unslash( $_GET['advit_calendar_notice'] ) ); ?>
					<?php if ( 'sent' === $calendar_notice ) : ?><p class="advit-staff-calendar-notice is-success" role="status"><?php esc_html_e( 'The event was added and email and dashboard notifications were sent to the assigned staff.', 'advit-ems' ); ?></p>
					<?php elseif ( 'partial' === $calendar_notice ) : ?><p class="advit-staff-calendar-notice is-warning" role="alert"><?php esc_html_e( 'The event was added, but one or more email or dashboard notifications could not be delivered. Check the staff email addresses and site mail settings.', 'advit-ems' ); ?></p><?php endif; ?>
				<?php endif; ?>
				<?php if ( empty( $staff_calendar_events ) ) : ?><p><?php esc_html_e( 'No staff meetings or tasks are scheduled.', 'advit-ems' ); ?></p>
				<?php else : ?>
					<div class="advit-portal-table-wrap"><table class="advit-portal-table"><thead><tr><th><?php esc_html_e( 'Date and time', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Meeting / task', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Details', 'advit-ems' ); ?></th><?php if ( $can_manage_staff_calendar ) : ?><th><?php esc_html_e( 'Assigned staff', 'advit-ems' ); ?></th><?php endif; ?></tr></thead><tbody>
						<?php foreach ( $staff_calendar_events as $event ) : ?>
							<tr>
								<td><?php echo esc_html( self::format_datetime( (string) $event->starts_at ) ); ?><?php if ( 'task' === $event->event_type && $event->starts_at < current_time( 'mysql' ) ) : ?><br><strong class="advit-staff-calendar-overdue"><?php esc_html_e( 'Overdue task', 'advit-ems' ); ?></strong><?php endif; ?><?php if ( $event->ends_at ) : ?><br><?php esc_html_e( 'Until', 'advit-ems' ); ?> <?php echo esc_html( self::format_datetime( (string) $event->ends_at, false ) ); ?><?php endif; ?></td>
								<td><strong><?php echo esc_html( $event->title ); ?></strong><br><?php echo esc_html( self::staff_calendar_type_label( (string) $event->event_type ) ); ?></td>
								<td><?php echo esc_html( (string) $event->description ); ?><?php if ( ! empty( $event->join_url ) ) : ?><br><a class="advit-portal-button" href="<?php echo esc_url( (string) $event->join_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Join meeting', 'advit-ems' ); ?></a><?php endif; ?></td>
								<?php if ( $can_manage_staff_calendar ) : ?><td><?php echo esc_html( (string) $event->assigned_staff ); ?></td><?php endif; ?>
							</tr>
						<?php endforeach; ?>
					</tbody></table></div>
				<?php endif; ?>
			</div>
		<?php endif; ?>
		<?php if ( $teacher_only || advit_user_can( 'learning', 'add' ) ) : ?>
			<div class="advit-portal-grid advit-learning-management-grid">
				<div class="advit-portal-card" id="advit-learning-add-task"><h2><?php esc_html_e( 'Assign a task to a batch', 'advit-ems' ); ?></h2>
					<?php if ( empty( $batches ) ) : ?><p><?php esc_html_e( 'Create a batch and assign a teacher before adding tasks.', 'advit-ems' ); ?></p><?php else : ?>
					<form class="advit-portal-form advit-learning-task-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" >
						<?php wp_nonce_field( 'advit_learning_add_task' ); ?><input type="hidden" name="action" value="advit_learning_add_task">
						<?php if ( $teacher_only ) : ?><input type="hidden" name="teacher_workspace" value="1"><?php endif; ?>
						<label><?php esc_html_e( 'Batch group', 'advit-ems' ); ?><select name="batch_code" required><?php foreach ( $batches as $batch ) : ?><option value="<?php echo esc_attr( $batch->name ); ?>"><?php echo esc_html( $batch->name . ' · ' . self::course( $batch->course_slug ) ); ?></option><?php endforeach; ?></select></label>
						<label><?php esc_html_e( 'Module', 'advit-ems' ); ?><select name="module_slug"><?php foreach ( self::MODULES as $slug => $label ) : ?><option value="<?php echo esc_attr( $slug ); ?>"><?php echo esc_html( $label ); ?></option><?php endforeach; ?></select></label>
						<label class="advit-learning-task-full-row"><?php esc_html_e( 'Task title', 'advit-ems' ); ?><input name="title" maxlength="200" required></label>
						<label class="advit-learning-task-full-row"><?php esc_html_e( 'Instructions', 'advit-ems' ); ?><textarea name="description" rows="3" maxlength="2000"></textarea></label>
						<label><?php esc_html_e( 'Due date and time', 'advit-ems' ); ?><input type="datetime-local" name="due_at"></label>
						<button class="advit-portal-button" type="submit"><?php esc_html_e( 'Assign task to whole batch', 'advit-ems' ); ?></button>
					</form><?php endif; ?>
				</div>
				<div class="advit-portal-card" id="advit-learning-upload-material"><h2><?php esc_html_e( 'Share study material', 'advit-ems' ); ?></h2>
					<?php if ( empty( $batches ) ) : ?><p><?php esc_html_e( 'Create or assign a class batch to upload group materials.', 'advit-ems' ); ?></p><?php else : ?>
					<?php if ( isset( $_GET['material_notice'] ) && 'uploaded' === sanitize_key( wp_unslash( $_GET['material_notice'] ) ) ) : ?><p class="advit-staff-calendar-notice is-success" role="status"><?php esc_html_e( 'Material uploaded and assigned successfully.', 'advit-ems' ); ?></p><?php endif; ?>
					<form class="advit-portal-form advit-learning-material-form" method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-material-upload-form>
						<?php wp_nonce_field( 'advit_learning_upload_material' ); ?><input type="hidden" name="action" value="advit_learning_upload_material">
						<?php if ( $teacher_only ) : ?><input type="hidden" name="teacher_workspace" value="1"><?php endif; ?>
						<label><?php esc_html_e( 'Batch group', 'advit-ems' ); ?><select name="batch_code" data-material-batch-select required><?php foreach ( $batches as $batch ) : ?><option value="<?php echo esc_attr( $batch->name ); ?>"><?php echo esc_html( $batch->name . ' · ' . self::course( $batch->course_slug ) ); ?></option><?php endforeach; ?></select></label>
						<label><?php esc_html_e( 'Assign to', 'advit-ems' ); ?><select name="recipient_scope" data-material-scope><option value="batch"><?php esc_html_e( 'Whole batch', 'advit-ems' ); ?></option><option value="student"><?php esc_html_e( 'One student', 'advit-ems' ); ?></option></select></label>
						<div data-material-student-fields hidden>
							<label><?php esc_html_e( 'Student', 'advit-ems' ); ?><select name="student_id" data-material-student disabled><option value=""><?php esc_html_e( 'Choose a student', 'advit-ems' ); ?></option><?php foreach ( $material_students as $material_student ) : ?><option value="<?php echo esc_attr( (string) $material_student->id ); ?>" data-batch="<?php echo esc_attr( (string) $material_student->batch_code ); ?>"><?php echo esc_html( $material_student->full_name . ' · ' . $material_student->student_code . ' · ' . $material_student->batch_code ); ?></option><?php endforeach; ?></select></label>
							<p data-material-no-students hidden><?php esc_html_e( 'No active student portal accounts are linked to this batch yet.', 'advit-ems' ); ?></p>
						</div>
						<label><?php esc_html_e( 'Module', 'advit-ems' ); ?><select name="module_slug"><?php foreach ( self::MODULES as $slug => $label ) : ?><option value="<?php echo esc_attr( $slug ); ?>"><?php echo esc_html( $label ); ?></option><?php endforeach; ?></select></label>
						<label><?php esc_html_e( 'Topic / material title', 'advit-ems' ); ?><input name="title" maxlength="200" required></label>
						<label><?php esc_html_e( 'Resource type', 'advit-ems' ); ?><select name="resource_type" data-material-resource-type><option value="file"><?php esc_html_e( 'Upload a file', 'advit-ems' ); ?></option><option value="link"><?php esc_html_e( 'Share a URL', 'advit-ems' ); ?></option></select></label>
						<div data-material-file-fields>
							<label><?php echo esc_html( sprintf( __( 'File (PDF, Word, PowerPoint, image, or video; maximum %s)', 'advit-ems' ), size_format( $material_upload_limit ) ) ); ?><input type="file" name="material_file" data-material-file data-max-bytes="<?php echo esc_attr( (string) $material_upload_limit ); ?>" data-max-size="<?php echo esc_attr( size_format( $material_upload_limit ) ); ?>" accept=".pdf,.doc,.docx,.ppt,.pptx,.jpg,.jpeg,.png,.webp,.gif,.mp4,.m4v,.mov,.webm,.ogv,.3gp,.3g2,.mpg,.mpeg,.avi,.mkv,.mts,.m2ts,.f4v,.flv,.wmv,.divx,.vob"></label>
							<div class="advit-material-local-preview" data-material-preview hidden aria-live="polite"></div>
							<div data-material-poster-fields hidden>
								<label><?php esc_html_e( 'Video thumbnail image (optional)', 'advit-ems' ); ?><input type="file" name="material_poster" data-material-poster accept=".jpg,.jpeg,.png,.webp,.gif" disabled></label>
								<button type="button" class="advit-portal-button" data-material-capture-poster disabled><?php esc_html_e( 'Use current video frame as thumbnail', 'advit-ems' ); ?></button>
								<p data-material-poster-status aria-live="polite"></p>
							</div>
						</div>
						<div data-material-link-fields hidden>
							<label><?php esc_html_e( 'Resource URL (Google Meet, Zoom, YouTube, or other https link)', 'advit-ems' ); ?><input type="url" name="resource_url" data-material-url maxlength="2000" placeholder="https://..."></label>
						</div>
						<label><input type="checkbox" name="allow_batch_download" value="1"> <?php esc_html_e( 'Approve student download, save, and print for this material (unchecked = protected portal preview only)', 'advit-ems' ); ?></label>
						<p class="description"><?php esc_html_e( 'If unchecked, supported PDF, image, and video materials remain available for in-website preview only.', 'advit-ems' ); ?></p>
						<button class="advit-portal-button" type="submit"><?php esc_html_e( 'Upload and assign material', 'advit-ems' ); ?></button>
					</form><?php endif; ?>
				</div>
				<div class="advit-portal-card" id="advit-learning-add-event"><h2><?php esc_html_e( 'Post a batch announcement or event', 'advit-ems' ); ?></h2>
					<?php if ( empty( $batches ) ) : ?><p><?php esc_html_e( 'Create a class batch before scheduling an event.', 'advit-ems' ); ?></p><?php else : ?>
					<form class="advit-portal-form advit-learning-event-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<?php wp_nonce_field( 'advit_learning_add_event' ); ?><input type="hidden" name="action" value="advit_learning_add_event">
						<?php if ( $teacher_only ) : ?><input type="hidden" name="teacher_workspace" value="1"><?php endif; ?>
						<label><?php esc_html_e( 'Batch group', 'advit-ems' ); ?><select name="batch_code" required><?php foreach ( $batches as $batch ) : ?><option value="<?php echo esc_attr( $batch->name ); ?>"><?php echo esc_html( $batch->name . ' · ' . self::course( $batch->course_slug ) ); ?></option><?php endforeach; ?></select></label>
						<label><?php esc_html_e( 'Type', 'advit-ems' ); ?><select name="event_type"><option value="class"><?php esc_html_e( 'Class', 'advit-ems' ); ?></option><option value="mock_test"><?php esc_html_e( 'Mock test', 'advit-ems' ); ?></option><option value="reminder"><?php esc_html_e( 'Reminder / announcement', 'advit-ems' ); ?></option><option value="other"><?php esc_html_e( 'Other', 'advit-ems' ); ?></option></select></label>
						<label><?php esc_html_e( 'Event title', 'advit-ems' ); ?><input name="title" maxlength="200" required></label>
						<label><?php esc_html_e( 'Details', 'advit-ems' ); ?><textarea name="description" rows="2" maxlength="2000"></textarea></label>
						<label><?php esc_html_e( 'Meeting URL (optional)', 'advit-ems' ); ?><input type="url" name="join_url" maxlength="500" placeholder="https://..."></label>
						<label><?php esc_html_e( 'Starts', 'advit-ems' ); ?><input type="datetime-local" name="starts_at" required></label>
						<label><?php esc_html_e( 'Ends (optional)', 'advit-ems' ); ?><input type="datetime-local" name="ends_at"></label>
						<button class="advit-portal-button" type="submit"><?php esc_html_e( 'Schedule and notify batch', 'advit-ems' ); ?></button>
					</form><?php endif; ?>
				</div>
			</div>
			<div class="advit-portal-card" id="advit-learning-material-history">
				<h2><?php esc_html_e( 'Material assignment history', 'advit-ems' ); ?></h2>
				<?php if ( empty( $material_history ) ) : ?>
					<p><?php esc_html_e( 'No materials have been shared yet.', 'advit-ems' ); ?></p>
				<?php else : ?>
					<div class="advit-portal-table-wrap"><table class="advit-portal-table advit-learning-history-table">
						<thead><tr><th><?php esc_html_e( 'Shared', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Material', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Teacher', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Batch', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Module', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Recipient', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Student access', 'advit-ems' ); ?></th></tr></thead>
						<tbody>
							<?php foreach ( $material_history as $history_material ) : ?>
								<?php
								$history_author = get_userdata( (int) $history_material->post_author );
								$history_student_id = (int) get_post_meta( (int) $history_material->ID, '_advit_material_student_id', true );
								$history_student = $history_student_id > 0 ? $wpdb->get_row( $wpdb->prepare( "SELECT full_name, student_code FROM {$wpdb->prefix}advit_students WHERE id = %d LIMIT 1", $history_student_id ) ) : null;
								$history_download_ok = '1' === (string) get_post_meta( (int) $history_material->ID, '_advit_material_download_allowed', true );
								?>
								<tr>
									<td><?php echo esc_html( get_the_date( 'M j, Y · g:i A', $history_material ) ); ?></td>
									<td><strong><?php echo esc_html( get_the_title( $history_material ) ); ?></strong></td>
									<td><?php echo esc_html( $history_author ? $history_author->display_name : __( 'Unknown teacher', 'advit-ems' ) ); ?></td>
									<td><?php echo esc_html( (string) get_post_meta( (int) $history_material->ID, '_advit_material_batch', true ) ); ?></td>
									<td><?php echo esc_html( self::MODULES[ (string) get_post_meta( (int) $history_material->ID, '_advit_material_module', true ) ] ?? __( 'Study material', 'advit-ems' ) ); ?></td>
									<td><?php echo esc_html( $history_student ? $history_student->full_name . ' · ' . $history_student->student_code : __( 'Whole batch', 'advit-ems' ) ); ?></td>
									<td>
										<span class="advit-material-access-badge <?php echo $history_download_ok ? 'is-approved' : 'is-view-only'; ?>"><?php echo esc_html( $history_download_ok ? __( 'Download approved', 'advit-ems' ) : __( 'View only', 'advit-ems' ) ); ?></span>
										<?php if ( current_user_can( 'manage_options' ) || advit_user_can( 'learning', 'approve' ) || advit_user_can( 'learning', 'edit' ) ) : ?>
											<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top:4px;">
												<?php wp_nonce_field( 'advit_toggle_material_download_' . (int) $history_material->ID ); ?>
												<input type="hidden" name="action" value="advit_learning_toggle_material_download">
												<input type="hidden" name="material_id" value="<?php echo esc_attr( (string) $history_material->ID ); ?>">
												<input type="hidden" name="allow_download" value="<?php echo $history_download_ok ? '0' : '1'; ?>">
												<button type="submit" class="button button-small"><?php echo esc_html( $history_download_ok ? __( 'Lock to view only', 'advit-ems' ) : __( 'Approve download', 'advit-ems' ) ); ?></button>
											</form>
										<?php endif; ?>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table></div>
				<?php endif; ?>
			</div>
		<?php endif; ?>
		<?php if ( $teacher_only || advit_user_can( 'learning', 'add' ) ) : ?>
			<div class="advit-portal-card" id="advit-teacher-batch-chat">
				<h2><?php esc_html_e( 'Batch chat & documents', 'advit-ems' ); ?></h2>
				<p><?php esc_html_e( 'Send a message or document to all students in a selected batch.', 'advit-ems' ); ?></p>
				<?php if ( empty( $batches ) ) : ?>
					<p><?php esc_html_e( 'Assign a batch before sending messages.', 'advit-ems' ); ?></p>
				<?php else : ?>
					<?php
					$teacher_chat_batch = isset( $_GET['batch_chat'] ) && is_string( $_GET['batch_chat'] ) ? sanitize_text_field( wp_unslash( $_GET['batch_chat'] ) ) : '';
					$teacher_chat_batch_names = array_map( static fn( object $batch ): string => (string) $batch->name, $batches );
					if ( ! in_array( $teacher_chat_batch, $teacher_chat_batch_names, true ) ) {
						$teacher_chat_batch = (string) $batches[0]->name;
					}
					?>
					<label><?php esc_html_e( 'Batch', 'advit-ems' ); ?>
						<select data-batch-chat-select>
							<?php foreach ( $batches as $batch ) : ?><option value="<?php echo esc_attr( (string) $batch->name ); ?>" <?php selected( (string) $batch->name, $teacher_chat_batch ); ?>><?php echo esc_html( (string) $batch->name ); ?></option><?php endforeach; ?>
						</select>
					</label>
					<div data-batch-chat-content>
						<?php self::render_batch_chat( $teacher_chat_batch, 0, true ); ?>
					</div>
				<?php endif; ?>
			</div>
		<?php endif; ?>
		<?php if ( $can_manage_staff_calendar ) : ?>
			<div class="advit-portal-card" id="advit-staff-calendar-add">
				<h2><?php esc_html_e( 'Schedule a staff meeting or task', 'advit-ems' ); ?></h2>
				<p><?php esc_html_e( 'Choose staff by name. Each selected person will see the event and meeting link on their dashboard and receive an email notification.', 'advit-ems' ); ?></p>
				<?php if ( empty( $staff_users ) ) : ?>
					<p><?php esc_html_e( 'No staff accounts are available to assign. Create staff accounts before scheduling an event.', 'advit-ems' ); ?></p>
				<?php else : ?>
					<form class="advit-portal-form advit-staff-calendar-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<?php wp_nonce_field( 'advit_learning_add_staff_event' ); ?><input type="hidden" name="action" value="advit_learning_add_staff_event">
						<label><?php esc_html_e( 'Event type', 'advit-ems' ); ?><select name="event_type" required><option value="meeting"><?php esc_html_e( 'Meeting', 'advit-ems' ); ?></option><option value="task"><?php esc_html_e( 'Task', 'advit-ems' ); ?></option><option value="other"><?php esc_html_e( 'Other', 'advit-ems' ); ?></option></select></label>
						<label><?php esc_html_e( 'Title', 'advit-ems' ); ?><input name="title" maxlength="200" required></label>
						<label class="advit-learning-task-full-row"><?php esc_html_e( 'Instructions / details', 'advit-ems' ); ?><textarea name="description" rows="3" maxlength="2000"></textarea></label>
						<label><?php esc_html_e( 'Meeting URL (optional)', 'advit-ems' ); ?><input type="url" name="join_url" maxlength="500" placeholder="https://..."></label>
						<label><?php esc_html_e( 'Date and time', 'advit-ems' ); ?><input type="datetime-local" name="starts_at" required></label>
						<label><?php esc_html_e( 'End date and time (optional)', 'advit-ems' ); ?><input type="datetime-local" name="ends_at"></label>
						<fieldset class="advit-staff-calendar-recipient-fieldset">
							<legend><?php esc_html_e( 'Assign to staff', 'advit-ems' ); ?></legend>
							<label class="advit-staff-calendar-select-all"><input type="checkbox" data-advit-select-all-staff> <?php esc_html_e( 'Select all staff', 'advit-ems' ); ?></label>
							<div class="advit-staff-calendar-recipient-list">
								<?php foreach ( $staff_users as $staff_user ) : ?>
									<label><input type="checkbox" name="staff_user_ids[]" value="<?php echo esc_attr( (string) $staff_user->ID ); ?>" data-advit-staff-recipient> <span><?php echo esc_html( $staff_user->display_name ); ?></span><?php if ( ! is_email( $staff_user->user_email ) ) : ?><small><?php esc_html_e( 'Email address missing or invalid', 'advit-ems' ); ?></small><?php endif; ?></label>
								<?php endforeach; ?>
							</div>
						</fieldset>
						<button class="advit-portal-button" type="submit"><?php esc_html_e( 'Add to calendar and notify staff', 'advit-ems' ); ?></button>
					</form>
				<?php endif; ?>
			</div>
		<?php endif; ?>
		<?php
	}

	private static function summarize_task_progress( array $tasks ): array {
		$assigned = 0;
		$completed = 0;
		foreach ( $tasks as $task ) {
			$task_assigned = max( 0, (int) ( $task->assigned_count ?? 0 ) );
			$task_completed = min( $task_assigned, max( 0, (int) ( $task->completed_count ?? 0 ) ) );
			$assigned += $task_assigned;
			$completed += $task_completed;
		}

		return array(
			'assigned' => $assigned,
			'completed' => $completed,
			'pending' => $assigned - $completed,
			'rate' => $assigned > 0 ? (int) round( ( $completed / $assigned ) * 100 ) : null,
		);
	}

	private static function is_scheduled_class_day( string $date, string $class_days ): bool {
		$class_date = DateTimeImmutable::createFromFormat( '!Y-m-d', $date, wp_timezone() );
		if ( ! $class_date || $class_date->format( 'Y-m-d' ) !== $date ) {
			return false;
		}
		$scheduled_days = array_map(
			static fn( string $day ): string => substr( strtolower( trim( $day ) ), 0, 3 ),
			explode( ',', $class_days )
		);
		return in_array( 'dai', $scheduled_days, true )
			|| in_array( strtolower( $class_date->format( 'D' ) ), $scheduled_days, true );
	}

	private static function attendance_date_error( string $date, object $batch ): string {
		if (
			! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date )
			|| ! checkdate( (int) substr( $date, 5, 2 ), (int) substr( $date, 8, 2 ), (int) substr( $date, 0, 4 ) )
		) {
			return __( 'Enter a valid class date.', 'advit-ems' );
		}
		if ( $date > current_time( 'Y-m-d' ) ) {
			return __( 'Attendance cannot be marked for a future date.', 'advit-ems' );
		}

		$start_date = self::usable_batch_date( (string) ( $batch->start_date ?? '' ) );
		$end_date   = self::usable_batch_date( (string) ( $batch->end_date ?? '' ) );
		if ( '' !== $start_date && $date < $start_date ) {
			return sprintf( __( 'This date is before the batch starts on %s.', 'advit-ems' ), $start_date );
		}
		if ( '' !== $end_date && $date > $end_date ) {
			return sprintf( __( 'This date is after the batch ended on %s.', 'advit-ems' ), $end_date );
		}
		if ( ! self::is_scheduled_class_day( $date, (string) ( $batch->class_days ?? '' ) ) ) {
			return sprintf( __( 'This date is not a scheduled class day (%s).', 'advit-ems' ), (string) ( $batch->class_days ?? '' ) );
		}

		return '';
	}

	private static function usable_batch_date( string $date ): string {
		$date = trim( $date );
		return in_array( $date, array( '', '0000-00-00' ), true ) ? '' : $date;
	}

	private static function can_manage_staff_calendar(): bool {
		$roles = (array) wp_get_current_user()->roles;
		return (bool) array_intersect( array( 'advit_super_admin', 'administrator' ), $roles );
	}

	private static function staff_calendar_users(): array {
		$query = new WP_User_Query(
			array(
				'role__in' => self::STAFF_CALENDAR_ROLES,
				'number' => -1,
				'orderby' => 'display_name',
				'order' => 'ASC',
			)
		);
		$users = $query->get_results();
		return is_array( $users ) ? array_values( array_filter( $users, static fn( $user ): bool => $user instanceof WP_User ) ) : array();
	}

	private static function get_staff_calendar_events( int $user_id, bool $can_manage ): array {
		global $wpdb;
		$events_table = $wpdb->prefix . 'advit_calendar_events';
		$assignment_table = $wpdb->prefix . 'advit_calendar_event_staff';
		$now = current_time( 'mysql' );

		if ( $can_manage ) {
			$events = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT e.id, e.title, e.event_type, e.starts_at, e.ends_at, e.description, e.join_url,
						(SELECT GROUP_CONCAT(u.display_name ORDER BY u.display_name SEPARATOR ', ')
						FROM {$assignment_table} a INNER JOIN {$wpdb->users} u ON u.ID = a.staff_user_id
						WHERE a.event_id = e.id) AS assigned_staff
					FROM {$events_table} e
					WHERE e.batch_code = '' AND (e.starts_at >= %s OR e.event_type = 'task')
					AND EXISTS (SELECT 1 FROM {$assignment_table} a WHERE a.event_id = e.id)
					ORDER BY (e.starts_at < %s) ASC, e.starts_at ASC LIMIT 100",
					$now,
					$now
				)
			);
		} else {
			$events = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT e.id, e.title, e.event_type, e.starts_at, e.ends_at, e.description, e.join_url, '' AS assigned_staff
					FROM {$events_table} e
					INNER JOIN {$assignment_table} a ON a.event_id = e.id
					WHERE a.staff_user_id = %d AND (e.starts_at >= %s OR e.event_type = 'task')
					ORDER BY (e.starts_at < %s) ASC, e.starts_at ASC LIMIT 100",
					$user_id,
					$now,
					$now
				)
			);
		}

		return is_array( $events ) ? $events : array();
	}

	private static function staff_calendar_type_label( string $type ): string {
		$labels = array(
			'meeting' => __( 'Meeting', 'advit-ems' ),
			'task' => __( 'Task', 'advit-ems' ),
			'other' => __( 'Other', 'advit-ems' ),
		);
		return $labels[ $type ] ?? __( 'Event', 'advit-ems' );
	}

	public static function handle_add_task(): void {
		self::require_teaching_capability( 'learning' );
		check_admin_referer( 'advit_learning_add_task' );
		$batch = self::authorized_batch( self::post_string( 'batch_code' ), self::teacher_workspace_requested() );
		$title = sanitize_text_field( self::post_string( 'title' ) );
		$module = sanitize_key( self::post_string( 'module_slug' ) );
		$description = sanitize_textarea_field( self::post_string( 'description' ) );
		$due_at = self::parse_local_datetime( self::post_string( 'due_at' ), true );
		if ( ! $batch || '' === $title || ! isset( self::MODULES[ $module ] ) || false === $due_at ) {
			wp_die( esc_html__( 'Choose an assigned batch and valid module, title, and optional due date.', 'advit-ems' ), '', array( 'response' => 400 ) );
		}
		global $wpdb;
		$inserted = $wpdb->insert(
			$wpdb->prefix . 'advit_learning_tasks',
			array(
				'batch_code' => $batch->name,
				'course_slug' => $batch->course_slug,
				'module_slug' => $module,
				'title' => $title,
				'description' => $description,
				'due_at' => $due_at,
				'assigned_by' => get_current_user_id(),
				'created_at' => current_time( 'mysql' ),
			)
		);
		if ( false === $inserted ) {
			wp_die( esc_html__( 'Unable to save the task assignment.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		$task_id = (int) $wpdb->insert_id;
		self::notify_batch( (string) $batch->name, $title, sprintf( __( 'A new %1$s task has been assigned to your group: %2$s', 'advit-ems' ), self::MODULES[ $module ], $title ) );
		self::notify_staff( (int) $batch->teacher_id, __( 'New learning task assigned', 'advit-ems' ), sprintf( __( '%1$s was assigned to batch %2$s.', 'advit-ems' ), $title, $batch->name ) );
		if ( $due_at ) {
			self::schedule_reminder( self::local_datetime_timestamp( $due_at ), 'task', $task_id, DAY_IN_SECONDS );
			self::schedule_reminder( self::local_datetime_timestamp( $due_at ), 'task', $task_id, HOUR_IN_SECONDS );
		}
		advit_audit( 'learning_task_assigned', 'learning', $task_id, array( 'batch' => $batch->name, 'module' => $module ) );
		self::redirect_back_with_material_notice();
	}

	public static function handle_complete_task(): void {
		check_admin_referer( 'advit_learning_complete_' . absint( $_POST['task_id'] ?? 0 ) );
		global $wpdb;
		$user = wp_get_current_user();
		$student = $wpdb->get_row( $wpdb->prepare( "SELECT id, batch_code FROM {$wpdb->prefix}advit_students WHERE user_id = %d AND archived = 0 AND (remarks IS NULL OR remarks NOT LIKE '%%DEMO DATA%%') LIMIT 1", $user->ID ) );
		$task_id = absint( $_POST['task_id'] ?? 0 );
		$status = sanitize_key( self::post_string( 'status' ) );
		$task = $wpdb->get_row( $wpdb->prepare( "SELECT id FROM {$wpdb->prefix}advit_learning_tasks WHERE id = %d AND batch_code = %s LIMIT 1", $task_id, $student ? $student->batch_code : '' ) );
		if ( ! in_array( 'advit_student', (array) $user->roles, true ) || ! $student || ! $task || ! in_array( $status, array( 'pending', 'completed' ), true ) ) {
			wp_die( esc_html__( 'You cannot update this learning task.', 'advit-ems' ), '', array( 'response' => 403 ) );
		}
		$updated = $wpdb->replace(
			$wpdb->prefix . 'advit_task_progress',
			array(
				'task_id' => $task_id,
				'student_id' => (int) $student->id,
				'status' => $status,
				'completed_at' => 'completed' === $status ? current_time( 'mysql' ) : null,
				'updated_at' => current_time( 'mysql' ),
			)
		);
		if ( false === $updated ) {
			wp_die( esc_html__( 'Unable to update your task progress.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		self::redirect_back_with_material_notice();
	}

	public static function handle_mark_attendance(): void {
		self::require_teaching_capability( 'attendance' );
		$batch_id = absint( $_POST['batch_id'] ?? 0 );
		check_admin_referer( 'advit_learning_mark_attendance_' . $batch_id );
		global $wpdb;
		$batch = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT id, name, teacher_id, class_days, start_date, end_date FROM {$wpdb->prefix}advit_batches WHERE id = %d AND status = 'active' AND is_demo = 0 LIMIT 1",
				$batch_id
			)
		);
		$user = wp_get_current_user();
		$teacher_scope = self::teacher_workspace_requested();
		if ( ! $batch || ( $teacher_scope && (int) $batch->teacher_id !== (int) $user->ID ) ) {
			wp_die( esc_html__( 'You can only record attendance for an active batch assigned to your teacher account.', 'advit-ems' ), '', array( 'response' => 403 ) );
		}
		$date = sanitize_text_field( self::post_string( 'attendance_date' ) );
		$date_error = self::attendance_date_error( $date, $batch );
		if ( '' !== $date_error ) {
			wp_die( esc_html( $date_error ), '', array( 'response' => 400 ) );
		}
		$students = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id FROM {$wpdb->prefix}advit_students WHERE batch_code = %s AND archived = 0 AND status = 'active' AND (remarks IS NULL OR remarks NOT LIKE %s)",
				(string) $batch->name,
				'%DEMO DATA%'
			)
		);
		if ( null === $students ) {
			error_log( 'ADVIT teacher attendance roster query failed: ' . $wpdb->last_error );
			wp_die( esc_html__( 'The class roster could not be loaded. Please try again or contact the site administrator.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		$submitted = isset( $_POST['records'] ) && is_array( $_POST['records'] ) ? wp_unslash( $_POST['records'] ) : array();
		$allowed_ids = array();
		foreach ( $students as $student ) {
			$student_id = (int) $student->id;
			$allowed_ids[ (string) $student_id ] = $student_id;
		}
		if ( empty( $allowed_ids ) || count( $submitted ) !== count( $allowed_ids ) ) {
			wp_die( esc_html__( 'Choose an attendance status for every active student in this batch.', 'advit-ems' ), '', array( 'response' => 400 ) );
		}
		$records = array();
		foreach ( $allowed_ids as $key => $student_id ) {
			$status = isset( $submitted[ $key ] ) && is_string( $submitted[ $key ] ) ? sanitize_key( $submitted[ $key ] ) : '';
			if ( ! in_array( $status, Advit_Attendance::STATUSES, true ) ) {
				wp_die( esc_html__( 'Choose a valid attendance status for every student.', 'advit-ems' ), '', array( 'response' => 400 ) );
			}
			$records[ $student_id ] = $status;
		}
		foreach ( array_keys( $submitted ) as $submitted_id ) {
			if ( ! is_scalar( $submitted_id ) || ! isset( $allowed_ids[ (string) $submitted_id ] ) ) {
				wp_die( esc_html__( 'The submitted attendance list does not match this class roster.', 'advit-ems' ), '', array( 'response' => 400 ) );
			}
		}
		$saved = Advit_Attendance::mark_attendance( $batch_id, $date, $records, sanitize_textarea_field( self::post_string( 'attendance_note' ) ) );
		if ( $saved !== count( $records ) ) {
			error_log( 'ADVIT teacher attendance could not save every record for batch ' . $batch_id . ' on ' . $date . '.' );
			wp_die( esc_html__( 'Attendance could not be saved completely. Please review the class records and try again.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		advit_audit( 'teacher_attendance_saved', 'attendance', $batch_id, array( 'date' => $date, 'student_count' => $saved ) );
		$return_to = wp_validate_redirect( self::post_string( 'return_to' ), get_permalink() ?: home_url( '/' ) );
		wp_safe_redirect( add_query_arg( array( 'teacher_notice' => 'attendance_saved', 'attendance_batch' => $batch_id, 'attendance_date' => $date ), $return_to ) . '#advit-teacher-attendance' );
		exit;
	}

	public static function handle_send_batch_message(): void {
		global $wpdb;
		check_admin_referer( 'advit_learning_send_batch_message' );
		if ( ! is_user_logged_in() ) {
			wp_die( esc_html__( 'Sign in to send a batch message.', 'advit-ems' ), '', array( 'response' => 401 ) );
		}
		$user = wp_get_current_user();
		$batch_code = sanitize_text_field( wp_unslash( $_POST['batch_code'] ?? '' ) );
		$message = sanitize_textarea_field( wp_unslash( $_POST['message'] ?? '' ) );
		if ( '' === $batch_code || '' === $message ) {
			wp_die( esc_html__( 'Enter a batch and message.', 'advit-ems' ), '', array( 'response' => 400 ) );
		}
		$is_student = in_array( 'advit_student', (array) $user->roles, true );
		$is_teacher = in_array( 'advit_teacher', (array) $user->roles, true );
		if ( $is_student ) {
			$student = $wpdb->get_row( $wpdb->prepare( "SELECT id FROM {$wpdb->prefix}advit_students WHERE user_id = %d AND batch_code = %s AND archived = 0 AND status = 'active' LIMIT 1", $user->ID, $batch_code ) );
			if ( ! $student ) {
				wp_die( esc_html__( 'You can only message students in your assigned batch.', 'advit-ems' ), '', array( 'response' => 403 ) );
			}
		} elseif ( $is_teacher ) {
			$batch = $wpdb->get_row( $wpdb->prepare( "SELECT id FROM {$wpdb->prefix}advit_batches WHERE name = %s AND teacher_id = %d AND status = 'active' LIMIT 1", $batch_code, $user->ID ) );
			if ( ! $batch ) {
				wp_die( esc_html__( 'You can only message an assigned batch.', 'advit-ems' ), '', array( 'response' => 403 ) );
			}
		} elseif ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to send batch messages.', 'advit-ems' ), '', array( 'response' => 403 ) );
		}

		$attachment_id = 0;
		$file = $_FILES['batch_document'] ?? null;
		if ( is_array( $file ) && isset( $file['error'] ) && UPLOAD_ERR_NO_FILE !== (int) $file['error'] ) {
			if ( UPLOAD_ERR_OK !== (int) $file['error'] ) {
				wp_die( esc_html__( 'The document upload failed.', 'advit-ems' ), '', array( 'response' => 400 ) );
			}
			require_once ABSPATH . 'wp-admin/includes/file.php';
			require_once ABSPATH . 'wp-admin/includes/image.php';
			$upload = wp_handle_upload( $file, array( 'test_form' => false ) );
			if ( ! empty( $upload['error'] ) || empty( $upload['file'] ) ) {
				wp_die( esc_html( (string) ( $upload['error'] ?? __( 'The document could not be uploaded.', 'advit-ems' ) ) ), '', array( 'response' => 400 ) );
			}
			$attachment_id = wp_insert_attachment(
				array(
					'post_mime_type' => sanitize_mime_type( (string) ( $upload['type'] ?? '' ) ),
					'post_title' => sanitize_file_name( wp_basename( (string) ( $upload['file'] ?? '' ) ) ),
					'post_status' => 'inherit',
					'post_parent' => 0,
					'post_author' => $user->ID,
				),
				(string) $upload['file']
			);
			if ( is_wp_error( $attachment_id ) || $attachment_id < 1 ) {
				wp_delete_file( (string) $upload['file'] );
				wp_die( esc_html__( 'The document could not be attached.', 'advit-ems' ), '', array( 'response' => 500 ) );
			}
		}

		$inserted = $wpdb->insert(
			$wpdb->prefix . 'advit_batch_messages',
			array(
				'batch_code' => $batch_code,
				'sender_id' => $user->ID,
				'sender_role' => $is_student ? 'student' : ( $is_teacher ? 'teacher' : 'admin' ),
				'message' => $message,
				'attachment_id' => $attachment_id > 0 ? $attachment_id : null,
				'created_at' => current_time( 'mysql' ),
			),
			array( '%s', '%d', '%s', '%s', '%d', '%s' )
		);
		if ( false === $inserted ) {
			if ( $attachment_id > 0 ) {
				wp_delete_attachment( $attachment_id, true );
			}
			wp_die( esc_html__( 'The batch message could not be saved.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		wp_safe_redirect( add_query_arg( 'batch_chat', $batch_code, wp_get_referer() ?: home_url( '/' ) ) . '#advit-student-batch-chat' );
		exit;
	}

	public static function handle_delete_batch_message(): void {
		global $wpdb;
		check_admin_referer( 'advit_learning_delete_batch_message_' . absint( $_POST['message_id'] ?? 0 ) );
		if ( ! is_user_logged_in() ) {
			wp_die( esc_html__( 'Sign in to delete a message.', 'advit-ems' ), '', array( 'response' => 401 ) );
		}
		$message_id = absint( $_POST['message_id'] ?? 0 );
		$batch_code = sanitize_text_field( wp_unslash( $_POST['batch_code'] ?? '' ) );
		$table = $wpdb->prefix . 'advit_batch_messages';
		$message = $wpdb->get_row( $wpdb->prepare( "SELECT id, sender_id, attachment_id FROM {$table} WHERE id = %d AND batch_code = %s AND deleted_at IS NULL LIMIT 1", $message_id, $batch_code ) );
		if ( ! $message || (int) $message->sender_id !== get_current_user_id() ) {
			wp_die( esc_html__( 'You can only delete your own batch message.', 'advit-ems' ), '', array( 'response' => 403 ) );
		}
		$wpdb->update( $table, array( 'deleted_at' => current_time( 'mysql' ) ), array( 'id' => $message_id ), array( '%s' ), array( '%d' ) );
		if ( (int) $message->attachment_id > 0 ) {
			wp_delete_attachment( (int) $message->attachment_id, true );
		}
		wp_safe_redirect( add_query_arg( 'batch_chat', $batch_code, wp_get_referer() ?: home_url( '/' ) ) );
		exit;
	}

	public static function handle_upload_material(): void {
		global $wpdb;
		self::require_teaching_capability( 'learning' );
		check_admin_referer( 'advit_learning_upload_material' );
		$batch = self::authorized_batch( self::post_string( 'batch_code' ), self::teacher_workspace_requested() );
		$title = sanitize_text_field( self::post_string( 'title' ) );
		$module = sanitize_key( self::post_string( 'module_slug' ) );
		$resource_type = sanitize_key( self::post_string( 'resource_type' ) ?: 'file' );
		$resource_url = esc_url_raw( self::post_string( 'resource_url' ) );
		$recipient_scope = sanitize_key( self::post_string( 'recipient_scope' ) ?: 'batch' );
		$recipient_student_id = absint( $_POST['student_id'] ?? 0 );
		$allow_batch_download = ! empty( $_POST['allow_batch_download'] ) && '1' === (string) wp_unslash( $_POST['allow_batch_download'] );
		if ( ! $batch || '' === $title || ! isset( self::MODULES[ $module ] ) || ! in_array( $resource_type, array( 'file', 'link' ), true ) || ! in_array( $recipient_scope, array( 'batch', 'student' ), true ) ) {
			wp_die( esc_html__( 'Choose an assigned batch, module, and material title.', 'advit-ems' ), '', array( 'response' => 400 ) );
		}
		if ( 'student' === $recipient_scope ) {
			$recipient_student = $wpdb->get_row(
				$wpdb->prepare(
					"SELECT id FROM {$wpdb->prefix}advit_students
					WHERE id = %d AND batch_code = %s AND user_id > 0 AND archived = 0 AND status = 'active'
					AND (remarks IS NULL OR remarks NOT LIKE %s) LIMIT 1",
					$recipient_student_id,
					(string) $batch->name,
					'%DEMO DATA%'
				)
			);
			if ( ! $recipient_student ) {
				wp_die( esc_html__( 'Choose an active student with a student portal account from the selected batch.', 'advit-ems' ), '', array( 'response' => 400 ) );
			}
		} else {
			$recipient_student_id = 0;
		}
		if ( 'link' === $resource_type ) {
			if ( '' === $resource_url || false === wp_http_validate_url( $resource_url ) ) {
				wp_die( esc_html__( 'Enter a valid resource URL.', 'advit-ems' ), '', array( 'response' => 400 ) );
			}
			$post_id = wp_insert_post(
				array(
					'post_type' => 'advit_material',
					'post_status' => 'publish',
					'post_title' => $title,
					'post_content' => '',
					'post_author' => get_current_user_id(),
				),
				true
			);
			if ( is_wp_error( $post_id ) ) {
				wp_die( esc_html( $post_id->get_error_message() ), '', array( 'response' => 500 ) );
			}
			update_post_meta( $post_id, '_advit_material_batch', $batch->name );
			update_post_meta( $post_id, '_advit_material_course', $batch->course_slug );
			update_post_meta( $post_id, '_advit_material_module', $module );
			update_post_meta( $post_id, '_advit_material_url', $resource_url );
			update_post_meta( $post_id, '_advit_material_download_allowed', $allow_batch_download ? '1' : '0' );
			if ( $recipient_student_id > 0 ) {
				update_post_meta( $post_id, '_advit_material_student_id', $recipient_student_id );
			}
			advit_audit( 'learning_resource_shared', 'learning', (int) $post_id, array( 'batch' => $batch->name, 'module' => $module, 'recipient_student_id' => $recipient_student_id, 'download_allowed' => $allow_batch_download ) );
			$message = sprintf( __( 'New study resource was shared with your batch: %s', 'advit-ems' ), $title );
			if ( $recipient_student_id > 0 ) {
				self::notify_student( $recipient_student_id, $title, sprintf( __( 'A new study resource was shared with you: %s', 'advit-ems' ), $title ) );
			} else {
				self::notify_batch( (string) $batch->name, $title, $message );
			}
			self::redirect_back();
		}
		$file = $_FILES['material_file'] ?? null;
		if ( ! is_array( $file ) || empty( $file['tmp_name'] ) || ! isset( $file['error'], $file['size'] ) ) {
			wp_die( esc_html__( 'Choose a material file or a valid resource link.', 'advit-ems' ), '', array( 'response' => 400 ) );
		}
		$upload_limit = min( self::MAX_MATERIAL_UPLOAD_BYTES, max( 0, (int) wp_max_upload_size() ) );
		if ( ! is_array( $file ) || (int) $file['error'] !== UPLOAD_ERR_OK ) {
			wp_die( esc_html__( 'The file upload failed. Check the file size allowed by your hosting provider and try again.', 'advit-ems' ), '', array( 'response' => 400 ) );
		}
		if ( $upload_limit < 1 || (int) $file['size'] > $upload_limit ) {
			wp_die( esc_html( sprintf( __( 'The file is larger than this site can accept. Maximum upload size: %s.', 'advit-ems' ), size_format( $upload_limit ) ) ), '', array( 'response' => 400 ) );
		}
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		$upload = wp_handle_upload(
			$file,
			array(
				'test_form' => false,
				'mimes' => self::material_upload_mimes(),
			)
		);
		if ( ! empty( $upload['error'] ) || empty( $upload['file'] ) ) {
			wp_die( esc_html( (string) ( $upload['error'] ?? __( 'The material could not be uploaded.', 'advit-ems' ) ) ), '', array( 'response' => 400 ) );
		}
		$poster_file = $_FILES['material_poster'] ?? null;
		$has_poster_file = is_array( $poster_file ) && isset( $poster_file['error'] ) && UPLOAD_ERR_NO_FILE !== (int) $poster_file['error'];
		if ( $has_poster_file && ! str_starts_with( (string) $upload['type'], 'video/' ) ) {
			wp_delete_file( $upload['file'] );
			wp_die( esc_html__( 'A video thumbnail can only be uploaded with a video material.', 'advit-ems' ), '', array( 'response' => 400 ) );
		}
		if ( $has_poster_file && ( UPLOAD_ERR_OK !== (int) $poster_file['error'] || (int) ( $poster_file['size'] ?? 0 ) > $upload_limit ) ) {
			wp_delete_file( $upload['file'] );
			wp_die( esc_html( sprintf( __( 'The thumbnail upload failed or exceeds the site upload limit of %s.', 'advit-ems' ), size_format( $upload_limit ) ) ), '', array( 'response' => 400 ) );
		}
		$private_directory = self::private_material_directory();
		if ( is_wp_error( $private_directory ) ) {
			wp_delete_file( $upload['file'] );
			wp_die( esc_html( $private_directory->get_error_message() ), '', array( 'response' => 500 ) );
		}
		$file_extension = strtolower( pathinfo( $upload['file'], PATHINFO_EXTENSION ) );
		$private_path = trailingslashit( $private_directory ) . wp_generate_password( 32, false, false ) . '.' . $file_extension;
		if ( ! copy( $upload['file'], $private_path ) ) {
			wp_delete_file( $upload['file'] );
			wp_delete_file( $private_path );
			wp_die( esc_html__( 'The uploaded file could not be moved to private storage.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		wp_delete_file( $upload['file'] );
		$private_poster_path = '';
		$poster_mime = '';
		if ( $has_poster_file ) {
			$poster_tmp = (string) ( $poster_file['tmp_name'] ?? '' );
			$poster_name = sanitize_file_name( (string) ( $poster_file['name'] ?? '' ) );
			$poster_filetype = wp_check_filetype_and_ext(
				$poster_tmp,
				$poster_name,
				array(
					'jpg|jpeg' => 'image/jpeg',
					'png' => 'image/png',
					'webp' => 'image/webp',
					'gif' => 'image/gif',
				)
			);
			$poster_mime = (string) ( $poster_filetype['type'] ?? '' );
			$actual_poster_mime = is_file( $poster_tmp ) ? (string) wp_get_image_mime( $poster_tmp ) : '';
			if ( ! in_array( $poster_mime, array( 'image/jpeg', 'image/png', 'image/webp', 'image/gif' ), true ) || $poster_mime !== $actual_poster_mime ) {
				wp_delete_file( $private_path );
				wp_die( esc_html__( 'The video thumbnail must be a valid JPG, PNG, WebP, or GIF image.', 'advit-ems' ), '', array( 'response' => 400 ) );
			}
			$poster_extension = strtolower( (string) ( $poster_filetype['ext'] ?? '' ) );
			$private_poster_path = trailingslashit( $private_directory ) . wp_generate_password( 32, false, false ) . '.' . $poster_extension;
			if ( '' === $poster_extension || ! copy( $poster_tmp, $private_poster_path ) ) {
				wp_delete_file( $private_path );
				wp_delete_file( $private_poster_path );
				wp_die( esc_html__( 'The video thumbnail could not be saved to private storage.', 'advit-ems' ), '', array( 'response' => 500 ) );
			}
		}
		$post_id = wp_insert_post(
			array(
				'post_type' => 'advit_material',
				'post_status' => 'publish',
				'post_title' => $title,
				'post_content' => '',
				'post_author' => get_current_user_id(),
			),
			true
		);
		if ( is_wp_error( $post_id ) ) {
			wp_delete_file( $private_path );
			if ( '' !== $private_poster_path ) {
				wp_delete_file( $private_poster_path );
			}
			wp_die( esc_html( $post_id->get_error_message() ), '', array( 'response' => 500 ) );
		}
		update_post_meta( $post_id, '_advit_material_batch', $batch->name );
		update_post_meta( $post_id, '_advit_material_course', $batch->course_slug );
		update_post_meta( $post_id, '_advit_material_module', $module );
		update_post_meta( $post_id, '_advit_material_download_allowed', $allow_batch_download ? '1' : '0' );
		if ( $recipient_student_id > 0 ) {
			update_post_meta( $post_id, '_advit_material_student_id', $recipient_student_id );
		}
		update_post_meta( $post_id, '_advit_material_file_path', $private_path );
		update_post_meta( $post_id, '_advit_material_file_name', sanitize_file_name( wp_basename( $file['name'] ) ) );
		update_post_meta( $post_id, '_advit_material_mime', sanitize_mime_type( $upload['type'] ) );
		if ( '' !== $private_poster_path ) {
			update_post_meta( $post_id, '_advit_material_poster_path', $private_poster_path );
			update_post_meta( $post_id, '_advit_material_poster_mime', $poster_mime );
		}
		advit_audit( 'learning_material_uploaded', 'learning', (int) $post_id, array( 'batch' => $batch->name, 'module' => $module, 'recipient_student_id' => $recipient_student_id, 'download_allowed' => $allow_batch_download ) );
		if ( $recipient_student_id > 0 ) {
			self::notify_student( $recipient_student_id, $title, sprintf( __( 'New study material was shared with you: %s', 'advit-ems' ), $title ) );
		} else {
			self::notify_batch( (string) $batch->name, $title, sprintf( __( 'New study material was shared with your batch: %s', 'advit-ems' ), $title ) );
		}
		self::redirect_back();
	}

	public static function handle_toggle_material_download(): void {
		$material_id = absint( $_POST['material_id'] ?? 0 );
		check_admin_referer( 'advit_toggle_material_download_' . $material_id );
		if ( ! current_user_can( 'manage_options' ) && ! advit_user_can( 'learning', 'approve' ) && ! advit_user_can( 'learning', 'edit' ) ) {
			wp_die( esc_html__( 'Forbidden', 'advit-ems' ), '', array( 'response' => 403 ) );
		}
		$material = get_post( $material_id );
		if ( ! $material instanceof WP_Post || 'advit_material' !== $material->post_type ) {
			wp_die( esc_html__( 'Material not found.', 'advit-ems' ), '', array( 'response' => 404 ) );
		}
		$allow = '1' === (string) wp_unslash( $_POST['allow_download'] ?? '0' );
		update_post_meta( $material_id, '_advit_material_download_allowed', $allow ? '1' : '0' );
		advit_audit( 'learning_material_download_permission', 'learning', $material_id, array( 'download_allowed' => $allow ) );
		self::redirect_back();
	}

	public static function handle_download_material(): void {
		$material_id = absint( $_GET['material_id'] ?? 0 );
		check_admin_referer( 'advit_learning_download_material_' . $material_id );
		$material = get_post( $material_id );
		if ( ! $material instanceof WP_Post || 'advit_material' !== $material->post_type || 'publish' !== $material->post_status ) {
			wp_die( esc_html__( 'The requested material is unavailable.', 'advit-ems' ), '', array( 'response' => 404 ) );
		}
		$batch_code = (string) get_post_meta( $material_id, '_advit_material_batch', true );
		if ( ! self::can_access_material( $batch_code, $material_id ) ) {
			wp_die( esc_html__( 'You do not have access to this batch material.', 'advit-ems' ), '', array( 'response' => 403 ) );
		}
		$download_allowed_meta = (string) get_post_meta( $material_id, '_advit_material_download_allowed', true );
		$download_allowed = '1' === $download_allowed_meta;
		$preview = isset( $_GET['preview'] ) && '1' === (string) wp_unslash( $_GET['preview'] );
		if (
			in_array( 'advit_student', (array) wp_get_current_user()->roles, true )
			&& ! $download_allowed
			&& ! $preview
			&& ! ( isset( $_GET['poster'] ) && '1' === (string) wp_unslash( $_GET['poster'] ) )
		) {
			wp_die( esc_html__( 'Downloads are disabled until approved by an ADVIT administrator.', 'advit-ems' ), '', array( 'response' => 403 ) );
		}
		if ( isset( $_GET['poster'] ) && '1' === (string) wp_unslash( $_GET['poster'] ) ) {
			$poster_path = self::resolve_private_material_poster_path( $material_id );
			$poster_mime = (string) get_post_meta( $material_id, '_advit_material_poster_mime', true );
			$poster_size = ! is_wp_error( $poster_path ) && is_file( $poster_path ) ? filesize( $poster_path ) : false;
			if ( is_wp_error( $poster_path ) || ! is_file( $poster_path ) || ! is_readable( $poster_path ) || false === $poster_size || ! in_array( $poster_mime, array( 'image/jpeg', 'image/png', 'image/webp', 'image/gif' ), true ) ) {
				wp_die( esc_html__( 'The video thumbnail is unavailable.', 'advit-ems' ), '', array( 'response' => 404 ) );
			}
			nocache_headers();
			header( 'Content-Type: ' . $poster_mime );
			header( 'Content-Disposition: inline; filename="study-material-thumbnail"' );
			header( 'X-Content-Type-Options: nosniff' );
			header( 'Content-Length: ' . (string) $poster_size );
			readfile( $poster_path );
			exit;
		}
		$path = self::resolve_private_material_path( $material_id );
		if ( is_wp_error( $path ) || ! is_file( $path ) || ! is_readable( $path ) ) {
			$message = is_wp_error( $path ) ? $path->get_error_message() : __( 'The material file is unavailable.', 'advit-ems' );
			wp_die( esc_html( $message ), '', array( 'response' => 404 ) );
		}
		$mime = (string) get_post_meta( $material_id, '_advit_material_mime', true );
		$filename = sanitize_file_name( (string) get_post_meta( $material_id, '_advit_material_file_name', true ) );
		if ( $preview && ! self::is_previewable_material_mime( $mime ) ) {
			wp_die( esc_html__( 'Preview is not available for this file type. Download the file to open it.', 'advit-ems' ), '', array( 'response' => 415 ) );
		}
		$file_size = filesize( $path );
		if ( false === $file_size || $file_size < 1 ) {
			wp_die( esc_html__( 'The material file is empty or could not be read.', 'advit-ems' ), '', array( 'response' => 404 ) );
		}
		nocache_headers();
		header( 'Content-Type: ' . ( $mime ?: 'application/octet-stream' ) );
		header( 'Content-Disposition: ' . ( $preview ? 'inline' : 'attachment' ) . '; filename="' . ( $filename ?: 'advit-study-material' ) . '"' );
		header( 'X-Content-Type-Options: nosniff' );
		header( 'Content-Security-Policy: sandbox allow-scripts allow-same-origin' );
		header( 'X-Frame-Options: SAMEORIGIN' );
		if ( $preview ) {
			header( 'Accept-Ranges: bytes' );
		}
		$range = $preview && isset( $_SERVER['HTTP_RANGE'] ) && is_string( $_SERVER['HTTP_RANGE'] ) ? trim( wp_unslash( $_SERVER['HTTP_RANGE'] ) ) : '';
		$start = 0;
		$end = $file_size - 1;
		if ( '' !== $range ) {
			if ( ! preg_match( '/^bytes=(\d*)-(\d*)$/', $range, $matches ) || ( '' === $matches[1] && '' === $matches[2] ) ) {
				header( 'Content-Range: bytes */' . (string) $file_size );
				wp_die( esc_html__( 'The requested media range is invalid.', 'advit-ems' ), '', array( 'response' => 416 ) );
			}
			if ( '' === $matches[1] ) {
				$suffix = (int) $matches[2];
				$start = max( 0, $file_size - $suffix );
			} else {
				$start = (int) $matches[1];
				if ( '' !== $matches[2] ) {
					$end = min( $end, (int) $matches[2] );
				}
			}
			if ( $start > $end || $start >= $file_size ) {
				header( 'Content-Range: bytes */' . (string) $file_size );
				wp_die( esc_html__( 'The requested media range is outside the file.', 'advit-ems' ), '', array( 'response' => 416 ) );
			}
			status_header( 206 );
			header( 'Content-Range: bytes ' . $start . '-' . $end . '/' . (string) $file_size );
		}
		$length = $end - $start + 1;
		header( 'Content-Length: ' . (string) $length );
		$stream = fopen( $path, 'rb' );
		if ( false === $stream ) {
			wp_die( esc_html__( 'The material file could not be opened.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		if ( $start > 0 && 0 !== fseek( $stream, $start ) ) {
			fclose( $stream );
			wp_die( esc_html__( 'The requested material preview could not be positioned.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		while ( $length > 0 && ! feof( $stream ) ) {
			$chunk = fread( $stream, min( 8192, $length ) );
			if ( false === $chunk || '' === $chunk ) {
				break;
			}
			echo $chunk; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Private file bytes are streamed after MIME and batch authorization checks.
			$length -= strlen( $chunk );
		}
		fclose( $stream );
		exit;
	}

	public static function handle_add_event(): void {
		self::require_teaching_capability( 'learning' );
		check_admin_referer( 'advit_learning_add_event' );
		$batch = self::authorized_batch( self::post_string( 'batch_code' ), self::teacher_workspace_requested() );
		$title = sanitize_text_field( self::post_string( 'title' ) );
		$type = sanitize_key( self::post_string( 'event_type' ) );
		$description = sanitize_textarea_field( self::post_string( 'description' ) );
		$join_url = esc_url_raw( self::post_string( 'join_url' ) );
		$start = self::parse_local_datetime( self::post_string( 'starts_at' ), false );
		$end = self::parse_local_datetime( self::post_string( 'ends_at' ), true );
		if ( ! $batch ) {
			wp_die( esc_html__( 'Choose an active batch assigned to your account.', 'advit-ems' ), '', array( 'response' => 400 ) );
		}
		if ( '' === $title ) {
			wp_die( esc_html__( 'Enter an event title.', 'advit-ems' ), '', array( 'response' => 400 ) );
		}
		if ( ! in_array( $type, array( 'class', 'mock_test', 'reminder', 'other' ), true ) ) {
			wp_die( esc_html__( 'Choose a valid event type.', 'advit-ems' ), '', array( 'response' => 400 ) );
		}
		if ( false === $start || false === $end ) {
			wp_die( esc_html__( 'Enter a valid start date and time. The optional end date and time must also be valid.', 'advit-ems' ), '', array( 'response' => 400 ) );
		}
		if ( $end && $end <= $start ) {
			wp_die( esc_html__( 'The end date and time must be later than the start date and time.', 'advit-ems' ), '', array( 'response' => 400 ) );
		}
		if ( '' !== $join_url && false === wp_http_validate_url( $join_url ) ) {
			wp_die( esc_html__( 'Enter a valid HTTP or HTTPS meeting URL.', 'advit-ems' ), '', array( 'response' => 400 ) );
		}
		global $wpdb;
		$inserted = $wpdb->insert(
			$wpdb->prefix . 'advit_calendar_events',
			array(
				'batch_code' => $batch->name,
				'course_slug' => $batch->course_slug,
				'event_type' => $type,
				'title' => $title,
				'description' => $description,
				'starts_at' => $start,
				'ends_at' => $end,
				'join_url' => $join_url,
				'created_by' => get_current_user_id(),
				'created_at' => current_time( 'mysql' ),
			)
		);
		if ( false === $inserted ) {
			wp_die( esc_html__( 'Unable to save the calendar event.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		$event_id = (int) $wpdb->insert_id;
		$message = sprintf( __( 'A new %1$s is scheduled for %2$s: %3$s', 'advit-ems' ), str_replace( '_', ' ', $type ), self::format_datetime( $start ), $title );
		if ( '' !== $join_url ) {
			$message .= "\n\n" . sprintf( __( 'Join the online class: %s', 'advit-ems' ), $join_url );
			self::notify_batch_meeting_link(
				(string) $batch->name,
				__( 'New class meeting link', 'advit-ems' ),
				sprintf( __( '%1$s has a meeting link scheduled for %2$s. Open Learning & calendar on your dashboard to join.', 'advit-ems' ), $title, self::format_datetime( $start ) )
			);
		}
		self::notify_batch( (string) $batch->name, $title, $message );
		self::notify_staff( (int) $batch->teacher_id, __( 'New batch calendar event', 'advit-ems' ), sprintf( __( '%1$s is scheduled for batch %2$s at %3$s.', 'advit-ems' ), $title, $batch->name, self::format_datetime( $start ) ) );
		$timestamp = self::local_datetime_timestamp( $start );
		self::schedule_reminder( $timestamp, 'event', $event_id, DAY_IN_SECONDS );
		self::schedule_reminder( $timestamp, 'event', $event_id, HOUR_IN_SECONDS );
		advit_audit( 'learning_calendar_event_added', 'learning', $event_id, array( 'batch' => $batch->name, 'type' => $type ) );
		self::redirect_back();
	}

	public static function notify_batch_meeting_link( string $batch_code, string $title, string $message ): bool {
		global $wpdb;
		$students_table = $wpdb->prefix . 'advit_students';
		$user_ids = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT DISTINCT user_id FROM {$students_table}
				WHERE batch_code = %s AND archived = 0 AND status = 'active' AND user_id > 0
				AND (remarks IS NULL OR remarks NOT LIKE '%%DEMO DATA%%')",
				$batch_code
			)
		);
		if ( ! is_array( $user_ids ) ) {
			error_log( 'ADVIT meeting-link dashboard notification recipient lookup failed for batch ' . $batch_code . ': ' . $wpdb->last_error );
			return false;
		}

		$all_notified = true;
		foreach ( array_unique( array_filter( array_map( 'absint', $user_ids ) ) ) as $user_id ) {
			$inserted = $wpdb->insert(
				$wpdb->prefix . 'advit_notifications',
				array(
					'user_id' => $user_id,
					'title' => $title,
					'message' => wp_html_excerpt( $message, 500, '' ),
					'link' => 'student-dashboard/#advit-dashboard-learning',
					'type' => 'meeting_link',
					'is_read' => 0,
					'created_at' => current_time( 'mysql' ),
				),
				array( '%d', '%s', '%s', '%s', '%s', '%d', '%s' )
			);
			if ( false === $inserted ) {
				error_log( 'ADVIT meeting-link dashboard notification failed for student user #' . $user_id . ': ' . $wpdb->last_error );
				$all_notified = false;
			}
		}
		return $all_notified;
	}

	public static function handle_add_staff_event(): void {
		if ( ! self::can_manage_staff_calendar() ) {
			wp_die( esc_html__( 'Only Super Admin can schedule staff meetings and tasks.', 'advit-ems' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'advit_learning_add_staff_event' );

		$title = sanitize_text_field( self::post_string( 'title' ) );
		$type = sanitize_key( self::post_string( 'event_type' ) );
		$description = sanitize_textarea_field( self::post_string( 'description' ) );
		$join_url = esc_url_raw( self::post_string( 'join_url' ) );
		$start = self::parse_local_datetime( self::post_string( 'starts_at' ), false );
		$end = self::parse_local_datetime( self::post_string( 'ends_at' ), true );
		$submitted_ids = isset( $_POST['staff_user_ids'] ) && is_array( $_POST['staff_user_ids'] )
			? array_filter( wp_unslash( $_POST['staff_user_ids'] ), 'is_scalar' )
			: array();
		$staff_ids = array_values( array_unique( array_filter( array_map( 'absint', $submitted_ids ) ) ) );
		$staff_users = array();
		foreach ( self::staff_calendar_users() as $staff_user ) {
			$staff_users[ (int) $staff_user->ID ] = $staff_user;
		}

		if ( '' === $title || ! in_array( $type, array( 'meeting', 'task', 'other' ), true ) || false === $start || false === $end || empty( $staff_ids ) ) {
			wp_die( esc_html__( 'Enter a title, choose a valid type and date, and select at least one staff member.', 'advit-ems' ), '', array( 'response' => 400 ) );
		}
		if ( $end && $end <= $start ) {
			wp_die( esc_html__( 'The end date and time must be later than the start date and time.', 'advit-ems' ), '', array( 'response' => 400 ) );
		}
		if ( '' !== $join_url && false === wp_http_validate_url( $join_url ) ) {
			wp_die( esc_html__( 'Enter a valid HTTP or HTTPS meeting URL.', 'advit-ems' ), '', array( 'response' => 400 ) );
		}
		foreach ( $staff_ids as $staff_id ) {
			if ( ! isset( $staff_users[ $staff_id ] ) ) {
				wp_die( esc_html__( 'One or more selected accounts are not eligible staff members.', 'advit-ems' ), '', array( 'response' => 400 ) );
			}
		}

		global $wpdb;
		$event_table = $wpdb->prefix . 'advit_calendar_events';
		$assignment_table = $wpdb->prefix . 'advit_calendar_event_staff';
		$inserted = $wpdb->insert(
			$event_table,
			array(
				'batch_code' => '',
				'course_slug' => '',
				'event_type' => $type,
				'title' => $title,
				'description' => $description,
				'join_url' => $join_url,
				'starts_at' => $start,
				'ends_at' => $end,
				'created_by' => get_current_user_id(),
				'created_at' => current_time( 'mysql' ),
			),
			array( '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%s' )
		);
		if ( false === $inserted ) {
			wp_die( esc_html__( 'Unable to save the staff calendar event.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}

		$event_id = (int) $wpdb->insert_id;
		foreach ( $staff_ids as $staff_id ) {
			$assigned = $wpdb->insert(
				$assignment_table,
				array(
					'event_id' => $event_id,
					'staff_user_id' => $staff_id,
					'assigned_by' => get_current_user_id(),
					'created_at' => current_time( 'mysql' ),
				),
				array( '%d', '%d', '%d', '%s' )
			);
			if ( false === $assigned ) {
				$assignment_cleanup = $wpdb->delete( $assignment_table, array( 'event_id' => $event_id ), array( '%d' ) );
				$event_cleanup = $wpdb->delete( $event_table, array( 'id' => $event_id ), array( '%d' ) );
				if ( false === $assignment_cleanup || false === $event_cleanup ) {
					error_log( 'ADVIT staff calendar event cleanup failed for event ID ' . $event_id );
					wp_die( esc_html__( 'The staff assignment could not be saved and cleanup failed. Please contact the site administrator before retrying.', 'advit-ems' ), '', array( 'response' => 500 ) );
				}
				wp_die( esc_html__( 'The staff assignments could not be saved. No calendar event was kept; please try again.', 'advit-ems' ), '', array( 'response' => 500 ) );
			}
		}

		$when = self::format_datetime( $start );
		$end_line = $end ? "\n" . sprintf( __( 'End: %s', 'advit-ems' ), self::format_datetime( $end ) ) : '';
		$detail_line = '' !== $description ? "\n\n" . sprintf( __( 'Details: %s', 'advit-ems' ), $description ) : '';
		$assigned_by = wp_get_current_user()->display_name;
		$dashboard = get_page_by_path( 'role-dashboard' );
		$dashboard_url = $dashboard ? get_permalink( $dashboard ) : home_url( '/role-dashboard/' );
		$message = sprintf(
			__( 'A new %1$s, "%2$s", has been assigned to you by %3$s.%4$s%5$s%6$s', 'advit-ems' ),
			strtolower( self::staff_calendar_type_label( $type ) ),
			$title,
			$assigned_by,
			"\n" . sprintf( __( 'Date and time: %s', 'advit-ems' ), $when ),
			$end_line,
			$detail_line
		);
		$message .= "\n\n" . sprintf( __( 'Open your staff dashboard: %s', 'advit-ems' ), $dashboard_url );
		if ( '' !== $join_url ) {
			$message .= "\n\n" . sprintf( __( 'Join the meeting: %s', 'advit-ems' ), $join_url );
		}
		$subject = sprintf( __( '%1$s: new %2$s - %3$s', 'advit-ems' ), get_bloginfo( 'name' ), self::staff_calendar_type_label( $type ), $title );
		$email_failures = self::notify_staff_event_users( $staff_ids, $subject, $message );
		$dashboard_notification_failures = self::notify_staff_calendar_dashboard( $staff_ids, $title, $when, $type, $join_url );
		Advit_Push_Notifications::send_to_staff( $staff_ids, $event_id, $type );
		$timestamp = self::local_datetime_timestamp( $start );
		self::schedule_reminder( $timestamp, 'event', $event_id, DAY_IN_SECONDS );
		self::schedule_reminder( $timestamp, 'event', $event_id, HOUR_IN_SECONDS );
		advit_audit( 'staff_calendar_event_added', 'learning', $event_id, array( 'type' => $type, 'assignee_count' => count( $staff_ids ) ) );

		$redirect_to = wp_get_referer() ?: home_url( '/' );
		wp_safe_redirect( add_query_arg( 'advit_calendar_notice', ( $email_failures || $dashboard_notification_failures ) ? 'partial' : 'sent', $redirect_to ) );
		exit;
	}

	public static function send_reminder( int $object_id, string $kind ): void {
		global $wpdb;
		if ( 'task' === $kind ) {
			$object = $wpdb->get_row( $wpdb->prepare( "SELECT batch_code, title, due_at FROM {$wpdb->prefix}advit_learning_tasks WHERE id = %d LIMIT 1", $object_id ) );
			$subject = __( 'ADVIT task due reminder', 'advit-ems' );
			$message = $object ? sprintf( __( 'Reminder: “%1$s” for your batch is due on %2$s.', 'advit-ems' ), $object->title, self::format_datetime( $object->due_at ) ) : '';
		} else {
			$object = $wpdb->get_row( $wpdb->prepare( "SELECT batch_code, title, starts_at, event_type FROM {$wpdb->prefix}advit_calendar_events WHERE id = %d LIMIT 1", $object_id ) );
			if ( $object && '' === (string) $object->batch_code ) {
				$subject = __( 'ADVIT staff calendar reminder', 'advit-ems' );
				$message = sprintf( __( 'Reminder: your assigned %1$s, "%2$s", starts on %3$s.', 'advit-ems' ), strtolower( self::staff_calendar_type_label( (string) $object->event_type ) ), $object->title, self::format_datetime( $object->starts_at ) );
			} else {
				$subject = __( 'ADVIT class / mock test reminder', 'advit-ems' );
				$message = $object ? sprintf( __( 'Reminder: "%1$s" for your batch starts on %2$s.', 'advit-ems' ), $object->title, self::format_datetime( $object->starts_at ) ) : '';
			}
		}
		if ( $object && '' !== $message ) {
			if ( 'event' === $kind && '' === (string) $object->batch_code ) {
				$staff_ids = self::assigned_staff_ids( $object_id );
				self::notify_staff_event_users( $staff_ids, $subject, $message );
				Advit_Push_Notifications::send_to_staff( $staff_ids, $object_id, (string) $object->event_type, true );
				return;
			}
			self::notify_batch( (string) $object->batch_code, $subject, $message );
			$batch = $wpdb->get_row( $wpdb->prepare( "SELECT teacher_id FROM {$wpdb->prefix}advit_batches WHERE name = %s LIMIT 1", $object->batch_code ) );
			self::notify_staff( (int) ( $batch->teacher_id ?? 0 ), $subject, $message );
		}
	}

	private static function authorized_batch( string $name, bool $teacher_workspace = false ): ?object {
		global $wpdb;
		$batch = $wpdb->get_row( $wpdb->prepare( "SELECT id, name, course_slug, teacher_id FROM {$wpdb->prefix}advit_batches WHERE name = %s AND status = 'active' AND is_demo = 0 LIMIT 1", $name ) );
		if ( ! $batch ) {
			return null;
		}
		$user = wp_get_current_user();
		$teacher_restricted = $teacher_workspace
			|| ( in_array( 'advit_teacher', (array) $user->roles, true ) && ! current_user_can( 'manage_options' ) && ! in_array( 'advit_super_admin', (array) $user->roles, true ) );
		if ( $teacher_restricted && (int) $batch->teacher_id !== (int) $user->ID ) {
			return null;
		}
		return $batch;
	}

	private static function teacher_workspace_requested(): bool {
		$user = wp_get_current_user();
		if ( in_array( 'advit_teacher', (array) $user->roles, true ) && ! current_user_can( 'manage_options' ) && ! in_array( 'advit_super_admin', (array) $user->roles, true ) ) {
			return true;
		}
		return in_array( 'advit_staff_admin', (array) $user->roles, true )
			&& isset( $_POST['teacher_workspace'] )
			&& '1' === (string) wp_unslash( $_POST['teacher_workspace'] );
	}

	private static function require_teaching_capability( string $module ): void {
		if ( self::teacher_workspace_requested() ) {
			$user = wp_get_current_user();
			if ( array_intersect( array( 'advit_teacher', 'advit_staff_admin' ), (array) $user->roles ) ) {
				return;
			}
		}
		Advit_Roles::require_capability( $module, 'add' );
	}

	private static function can_access_material( string $batch_code, int $material_id = 0 ): bool {
		global $wpdb;
		$user = wp_get_current_user();
		$roles = (array) $user->roles;
		if ( in_array( 'advit_student', $roles, true ) ) {
			$assigned_student_id = $material_id > 0 ? (int) get_post_meta( $material_id, '_advit_material_student_id', true ) : 0;
			$query = "SELECT id FROM {$wpdb->prefix}advit_students
				WHERE user_id = %d AND batch_code = %s AND archived = 0 AND status = 'active'
				AND (remarks IS NULL OR remarks NOT LIKE '%%DEMO DATA%%')";
			$args = array( $user->ID, $batch_code );
			if ( $assigned_student_id > 0 ) {
				$query .= ' AND id = %d';
				$args[] = $assigned_student_id;
			}
			return (bool) $wpdb->get_var(
				$wpdb->prepare( $query . ' LIMIT 1', ...$args )
			);
		}
		if ( in_array( 'advit_teacher', $roles, true ) && ! current_user_can( 'manage_options' ) && ! in_array( 'advit_super_admin', $roles, true ) ) {
			return (bool) $wpdb->get_var(
				$wpdb->prepare(
					"SELECT id FROM {$wpdb->prefix}advit_batches WHERE name = %s AND teacher_id = %d AND status = 'active' AND is_demo = 0 LIMIT 1",
					$batch_code,
					$user->ID
				)
			);
		}
		return current_user_can( 'manage_options' ) || advit_user_can( 'learning', 'view' );
	}

	private static function material_upload_mimes(): array {
		return array(
			'pdf' => 'application/pdf',
			'doc' => 'application/msword',
			'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
			'ppt' => 'application/vnd.ms-powerpoint',
			'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
			'jpg|jpeg' => 'image/jpeg',
			'png' => 'image/png',
			'webp' => 'image/webp',
			'gif' => 'image/gif',
			'txt' => 'text/plain',
			'mp4' => 'video/mp4',
			'webm' => 'video/webm',
			'ogv' => 'video/ogg',
			'mov' => 'video/quicktime',
			'm4v' => 'video/x-m4v',
			'3gp' => 'video/3gpp',
			'3g2' => 'video/3gpp2',
			'mpg|mpeg' => 'video/mpeg',
			'avi' => 'video/x-msvideo',
			'mkv' => 'video/x-matroska',
			'mts|m2ts' => 'video/mp2t',
			'f4v' => 'video/x-f4v',
			'flv' => 'video/x-flv',
			'wmv' => 'video/x-ms-wmv',
			'divx' => 'video/divx',
			'vob' => 'video/dvd',
		);
	}

	private static function is_previewable_material_mime( string $mime ): bool {
		return in_array(
			strtolower( $mime ),
			array( 'application/pdf', 'image/jpeg', 'image/png', 'image/webp', 'image/gif', 'video/mp4', 'video/webm', 'video/ogg' ),
			true
		);
	}

	private static function private_material_directory(): string|WP_Error {
		$document_root = realpath( (string) ( $_SERVER['DOCUMENT_ROOT'] ?? '' ) );
		if ( ! $document_root ) {
			return new WP_Error( 'advit_private_storage_unavailable', __( 'The server document root could not be verified.', 'advit-ems' ) );
		}
		$directory = dirname( $document_root ) . DIRECTORY_SEPARATOR . 'advit-private-materials';
		if ( ! wp_mkdir_p( $directory ) ) {
			return new WP_Error( 'advit_private_storage_unavailable', __( 'The server could not create private material storage.', 'advit-ems' ) );
		}
		$resolved_directory = realpath( $directory );
		if ( ! $resolved_directory || self::path_is_within( $resolved_directory, $document_root ) ) {
			return new WP_Error( 'advit_private_storage_not_private', __( 'Private material storage must be outside the public web directory.', 'advit-ems' ) );
		}
		return $resolved_directory;
	}

	private static function resolve_private_material_path( int $material_id ): string|WP_Error {
		$directory = self::private_material_directory();
		if ( is_wp_error( $directory ) ) {
			return $directory;
		}
		$stored_path = (string) get_post_meta( $material_id, '_advit_material_file_path', true );
		$resolved_path = $stored_path ? realpath( $stored_path ) : false;
		if ( $resolved_path && self::path_is_within( $resolved_path, $directory ) && is_file( $resolved_path ) ) {
			return $resolved_path;
		}

		$attachment_id = (int) get_post_meta( $material_id, '_advit_material_attachment_id', true );
		$legacy_path = $attachment_id ? get_attached_file( $attachment_id ) : false;
		if ( ! $legacy_path || ! is_file( $legacy_path ) ) {
			return new WP_Error( 'advit_material_file_missing', __( 'The material file is unavailable.', 'advit-ems' ) );
		}
		$extension = strtolower( pathinfo( $legacy_path, PATHINFO_EXTENSION ) );
		$private_path = trailingslashit( $directory ) . wp_generate_password( 32, false, false ) . '.' . $extension;
		if ( ! copy( $legacy_path, $private_path ) ) {
			return new WP_Error( 'advit_material_migration_failed', __( 'The material could not be moved into private storage.', 'advit-ems' ) );
		}
		if ( ! wp_delete_attachment( $attachment_id, true ) ) {
			wp_delete_file( $private_path );
			return new WP_Error( 'advit_material_migration_failed', __( 'The old public material file could not be removed.', 'advit-ems' ) );
		}
		update_post_meta( $material_id, '_advit_material_file_path', $private_path );
		update_post_meta( $material_id, '_advit_material_file_name', sanitize_file_name( wp_basename( $legacy_path ) ) );
		update_post_meta( $material_id, '_advit_material_mime', sanitize_mime_type( get_post_mime_type( $attachment_id ) ?: 'application/octet-stream' ) );
		delete_post_meta( $material_id, '_advit_material_attachment_id' );
		return $private_path;
	}

	private static function resolve_private_material_poster_path( int $material_id ): string|WP_Error {
		$directory = self::private_material_directory();
		if ( is_wp_error( $directory ) ) {
			return $directory;
		}
		$stored_path = (string) get_post_meta( $material_id, '_advit_material_poster_path', true );
		$resolved_path = $stored_path ? realpath( $stored_path ) : false;
		if ( $resolved_path && self::path_is_within( $resolved_path, $directory ) && is_file( $resolved_path ) ) {
			return $resolved_path;
		}
		return new WP_Error( 'advit_material_poster_unavailable', __( 'The private video thumbnail could not be found.', 'advit-ems' ) );
	}

	private static function path_is_within( string $path, string $directory ): bool {
		$normalized_path = strtolower( wp_normalize_path( $path ) );
		$normalized_directory = trailingslashit( strtolower( wp_normalize_path( $directory ) ) );
		return str_starts_with( $normalized_path, $normalized_directory );
	}

	private static function notify_batch( string $batch_code, string $subject, string $message ): void {
		global $wpdb;
		$students = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT email FROM {$wpdb->prefix}advit_students
				WHERE batch_code = %s AND archived = 0 AND status = 'active' AND user_id > 0
				AND email <> '' AND (remarks IS NULL OR remarks NOT LIKE '%%DEMO DATA%%')",
				$batch_code
			)
		);
		foreach ( $students as $student ) {
			if ( is_email( $student->email ) && ! wp_mail( $student->email, $subject, $message ) ) {
				error_log( 'ADVIT learning notification could not be sent to a batch student.' );
			}
		}
	}

	public static function notify_batch_roster_change( string $batch_code, string $subject, string $message ): bool {
		global $wpdb;
		$user_ids = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT DISTINCT user_id FROM {$wpdb->prefix}advit_students
				WHERE batch_code = %s AND archived = 0 AND status = 'active' AND user_id > 0
				AND (remarks IS NULL OR remarks NOT LIKE '%%DEMO DATA%%')",
				$batch_code
			)
		);
		if ( ! is_array( $user_ids ) ) {
			error_log( 'ADVIT batch roster notification recipients could not be loaded for batch ' . $batch_code . ': ' . $wpdb->last_error );
			return false;
		}

		$all_notified = true;
		foreach ( array_unique( array_filter( array_map( 'absint', $user_ids ) ) ) as $user_id ) {
			if ( $user_id > 0 ) {
				$inserted = $wpdb->insert(
					$wpdb->prefix . 'advit_notifications',
					array(
						'user_id' => $user_id,
						'title' => $subject,
						'message' => wp_html_excerpt( $message, 500, '' ),
						'link' => 'student-dashboard/#advit-dashboard-learning',
						'type' => 'batch_roster',
						'is_read' => 0,
						'created_at' => current_time( 'mysql' ),
					),
					array( '%d', '%s', '%s', '%s', '%s', '%d', '%s' )
				);
				if ( false === $inserted ) {
					error_log( 'ADVIT batch roster dashboard notification failed for user #' . $user_id . ': ' . $wpdb->last_error );
					$all_notified = false;
				}
			}
		}
		return $all_notified;
	}

	private static function notify_student( int $student_id, string $subject, string $message ): void {
		global $wpdb;
		$student = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT email FROM {$wpdb->prefix}advit_students
				WHERE id = %d AND user_id > 0 AND archived = 0 AND status = 'active'
				AND (remarks IS NULL OR remarks NOT LIKE %s) LIMIT 1",
				$student_id,
				'%DEMO DATA%'
			)
		);
		if ( ! $student ) {
			error_log( 'ADVIT learning notification recipient is no longer an active student.' );
			return;
		}
		if ( is_email( $student->email ) && ! wp_mail( $student->email, $subject, $message ) ) {
			error_log( 'ADVIT learning notification could not be sent to student ID ' . $student_id . '.' );
		}
	}

	private static function notify_staff( int $teacher_id, string $subject, string $message ): void {
		$recipients = array( Advit_Account_Management::admin_notification_email() );
		$teacher = $teacher_id ? get_userdata( $teacher_id ) : false;
		if ( $teacher instanceof WP_User ) {
			$recipients[] = $teacher->user_email;
		}
		foreach ( array_unique( array_filter( $recipients, 'is_email' ) ) as $email ) {
			if ( ! wp_mail( $email, $subject, $message ) ) {
				error_log( 'ADVIT staff learning notification could not be sent to user ID ' . $teacher_id );
			}
		}
	}

	private static function assigned_staff_ids( int $event_id ): array {
		global $wpdb;
		$ids = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT staff_user_id FROM {$wpdb->prefix}advit_calendar_event_staff WHERE event_id = %d",
				$event_id
			)
		);
		return is_array( $ids ) ? array_values( array_unique( array_map( 'intval', $ids ) ) ) : array();
	}

	private static function notify_staff_event_users( array $staff_ids, string $subject, string $message ): int {
		$failures = 0;
		foreach ( $staff_ids as $staff_id ) {
			$user = get_userdata( (int) $staff_id );
			if ( ! $user instanceof WP_User || ! array_intersect( self::STAFF_CALENDAR_ROLES, (array) $user->roles ) || ! is_email( $user->user_email ) ) {
				error_log( 'ADVIT staff calendar email could not be sent for user ID ' . (int) $staff_id );
				++$failures;
				continue;
			}
			if ( ! wp_mail( $user->user_email, $subject, $message ) ) {
				error_log( 'ADVIT staff calendar email delivery failed for user ID ' . (int) $staff_id );
				++$failures;
			}
		}
		return $failures;
	}

	private static function notify_staff_calendar_dashboard( array $staff_ids, string $title, string $when, string $event_type, string $join_url ): int {
		global $wpdb;
		$message = sprintf(
			__( 'A new %1$s, "%2$s", is scheduled for %3$s. Open your staff calendar for details.', 'advit-ems' ),
			strtolower( self::staff_calendar_type_label( $event_type ) ),
			$title,
			$when
		);
		if ( '' !== $join_url ) {
			$message .= ' ' . __( 'A meeting link is available in the event details.', 'advit-ems' );
		}
		$failures = 0;
		foreach ( array_values( array_unique( array_filter( array_map( 'absint', $staff_ids ) ) ) ) as $staff_id ) {
			$inserted = $wpdb->insert(
				$wpdb->prefix . 'advit_notifications',
				array(
					'user_id' => $staff_id,
					'title' => __( 'New staff calendar event', 'advit-ems' ),
					'message' => wp_html_excerpt( $message, 500, '' ),
					'link' => 'role-dashboard/#advit-staff-calendar',
					'type' => 'staff_calendar',
					'is_read' => 0,
					'created_at' => current_time( 'mysql' ),
				),
				array( '%d', '%s', '%s', '%s', '%s', '%d', '%s' )
			);
			if ( false === $inserted ) {
				error_log( 'ADVIT staff meeting dashboard notification failed for user #' . $staff_id . ': ' . $wpdb->last_error );
				++$failures;
			}
		}
		return $failures;
	}

	private static function schedule_reminder( int $event_timestamp, string $kind, int $object_id, int $lead_seconds ): void {
		$reminder_at = $event_timestamp - $lead_seconds;
		if ( $reminder_at > time() ) {
			wp_schedule_single_event( $reminder_at, 'advit_learning_send_reminder', array( $object_id, $kind ) );
		}
	}

	private static function local_datetime_timestamp( string $mysql_datetime ): int {
		$date = DateTimeImmutable::createFromFormat( '!Y-m-d H:i:s', $mysql_datetime, wp_timezone() );
		return $date ? $date->getTimestamp() : 0;
	}

	private static function parse_local_datetime( string $value, bool $optional ): string|false|null {
		if ( '' === $value ) {
			return $optional ? null : false;
		}
		foreach ( array( '!Y-m-d\TH:i', '!Y-m-d\TH:i:s' ) as $format ) {
			$date = DateTimeImmutable::createFromFormat( $format, $value, wp_timezone() );
			if ( $date && $date->format( substr( $format, 1 ) ) === $value ) {
				return $date->format( 'Y-m-d H:i:s' );
			}
		}
		return false;
	}

	private static function format_datetime( string $datetime, bool $include_date = true ): string {
		$date = DateTimeImmutable::createFromFormat( '!Y-m-d H:i:s', $datetime, wp_timezone() );
		if ( ! $date ) {
			return __( 'Not scheduled', 'advit-ems' );
		}
		return wp_date( $include_date ? 'D, M j · g:i A' : 'g:i A', $date->getTimestamp(), wp_timezone() );
	}

	private static function post_string( string $key ): string {
		return isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : '';
	}

	private static function redirect_back(): void {
		wp_safe_redirect( wp_get_referer() ?: home_url( '/' ) );
		exit;
	}

	private static function redirect_back_with_material_notice(): void {
		$destination = wp_get_referer() ?: home_url( '/' );
		wp_safe_redirect( add_query_arg( 'material_notice', 'uploaded', $destination ) . '#advit-learning-upload-material' );
		exit;
	}

	private static function course( string $slug ): string {
		$labels = class_exists( 'Advit_Students' )
			? Advit_Students::get_course_labels()
			: array( 'ielts_academic' => 'IELTS Academic', 'ielts_general' => 'IELTS General', 'pte_academic' => 'PTE Academic', 'pte_core' => 'PTE Core', 'ielts' => 'IELTS', 'pte' => 'PTE', 'duolingo' => 'Duolingo English Test', 'spoken_english' => 'Spoken English', 'other' => 'Other' );
		return $labels[ $slug ] ?? ucfirst( str_replace( '_', ' ', $slug ) );
	}
}
