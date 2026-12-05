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
		add_action( 'admin_post_advit_learning_add_event', array( __CLASS__, 'handle_add_event' ) );
		add_action( 'admin_post_advit_learning_add_staff_event', array( __CLASS__, 'handle_add_staff_event' ) );
		add_action( 'admin_post_advit_learning_download_material', array( __CLASS__, 'handle_download_material' ) );
		add_action( 'advit_learning_send_reminder', array( __CLASS__, 'send_reminder' ), 10, 2 );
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
				'meta_key' => '_advit_material_batch',
				'meta_value' => $batch_code,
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
		<?php if ( $batch_schedule ) : ?>
			<?php $batch_teacher = $batch_schedule->teacher_id ? get_userdata( (int) $batch_schedule->teacher_id ) : false; ?>
			<div class="advit-portal-card">
				<h2><?php esc_html_e( 'My class batch and schedule', 'advit-ems' ); ?></h2>
				<p><strong><?php echo esc_html( (string) $batch_schedule->name ); ?></strong><?php if ( $batch_teacher ) : ?> · <?php echo esc_html( $batch_teacher->display_name ); ?><?php endif; ?></p>
				<p><?php echo esc_html( (string) $batch_schedule->class_days . ' · ' . self::format_datetime( (string) ( current_time( 'Y-m-d' ) . ' ' . $batch_schedule->start_time ) ) ); ?>
					<?php if ( $batch_schedule->start_date || $batch_schedule->end_date ) : ?><br><?php echo esc_html( (string) $batch_schedule->start_date . ' – ' . (string) $batch_schedule->end_date ); ?><?php endif; ?></p>
				<?php if ( 'online' === $batch_schedule->delivery_mode && '' !== (string) $batch_schedule->join_url ) : ?>
					<a class="advit-portal-button" href="<?php echo esc_url( (string) $batch_schedule->join_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Join online class', 'advit-ems' ); ?></a>
				<?php elseif ( 'classroom' === $batch_schedule->delivery_mode && '' !== (string) $batch_schedule->location ) : ?>
					<p><?php esc_html_e( 'Classroom:', 'advit-ems' ); ?> <?php echo esc_html( (string) $batch_schedule->location ); ?></p>
				<?php endif; ?>
			</div>
		<?php endif; ?>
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

		<div class="advit-portal-card">
			<h2><?php esc_html_e( 'Materials from your teacher', 'advit-ems' ); ?></h2>
			<?php if ( empty( $materials ) ) : ?>
				<p><?php esc_html_e( 'Your teacher has not uploaded materials for this batch yet.', 'advit-ems' ); ?></p>
			<?php else : ?>
				<ul class="advit-learning-materials">
					<?php foreach ( $materials as $material ) : ?>
						<?php
						$resource_url = (string) get_post_meta( $material->ID, '_advit_material_url', true );
						$download_url = wp_nonce_url(
							add_query_arg(
								array(
									'action' => 'advit_learning_download_material',
									'material_id' => (int) $material->ID,
								),
								admin_url( 'admin-post.php' )
							),
							'advit_learning_download_material_' . (int) $material->ID
						);
						?>
						<li><div><strong><?php echo esc_html( get_the_title( $material ) ); ?></strong><span><?php echo esc_html( self::MODULES[ (string) get_post_meta( $material->ID, '_advit_material_module', true ) ] ?? __( 'Study material', 'advit-ems' ) ); ?></span></div>
							<?php if ( '' !== $resource_url ) : ?>
								<a href="<?php echo esc_url( $resource_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Open resource', 'advit-ems' ); ?></a>
							<?php else : ?>
								<a href="<?php echo esc_url( $download_url ); ?>"><?php esc_html_e( 'Download material', 'advit-ems' ); ?></a>
							<?php endif; ?>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</div>

		<div class="advit-portal-card">
			<h2><?php esc_html_e( 'Exam templates & practice guides', 'advit-ems' ); ?></h2>
			<p><?php esc_html_e( 'Open a template card to preview the instructor’s guide. Your course materials appear here when published by ADVIT staff.', 'advit-ems' ); ?></p>
			<?php if ( empty( $lesson_templates ) ) : ?>
				<p><?php esc_html_e( 'No exam templates have been published for your course yet.', 'advit-ems' ); ?></p>
			<?php else : ?>
				<div class="advit-lesson-template-grid">
					<?php foreach ( $lesson_templates as $lesson_template ) : ?>
						<?php
						$template_type = (string) get_post_meta( $lesson_template->ID, '_advit_template_type', true );
						$template_course = (string) get_post_meta( $lesson_template->ID, '_advit_template_course', true );
						$resource_url = (string) get_post_meta( $lesson_template->ID, '_advit_template_url', true );
						$template_excerpt = trim( (string) $lesson_template->post_excerpt );
						if ( '' === $template_excerpt ) {
							$template_excerpt = wp_trim_words( wp_strip_all_tags( (string) $lesson_template->post_content ), 24 );
						}
						?>
						<article class="advit-lesson-template-card">
							<?php if ( has_post_thumbnail( $lesson_template->ID ) ) : ?>
								<div class="advit-lesson-template-image"><?php echo get_the_post_thumbnail( $lesson_template->ID, 'medium_large', array( 'loading' => 'lazy', 'decoding' => 'async' ) ); ?></div>
							<?php else : ?>
								<div class="advit-lesson-template-image advit-lesson-template-placeholder" aria-hidden="true"><span><?php echo esc_html( strtoupper( substr( $template_type ?: 'guide', 0, 2 ) ) ); ?></span></div>
							<?php endif; ?>
							<div class="advit-lesson-template-content">
								<span class="advit-lesson-template-tag"><?php echo esc_html( ucwords( str_replace( array( '_', '-' ), ' ', $template_type ?: 'Practice guide' ) ) ); ?></span>
								<h3><?php echo esc_html( get_the_title( $lesson_template ) ); ?></h3>
								<p><?php echo esc_html( $template_excerpt ); ?></p>
								<details class="advit-lesson-template-preview">
									<summary><?php esc_html_e( 'Preview template', 'advit-ems' ); ?></summary>
									<div><?php echo wp_kses_post( apply_filters( 'the_content', (string) $lesson_template->post_content ) ); ?></div>
									<?php if ( '' !== $resource_url ) : ?>
										<a class="advit-portal-button" href="<?php echo esc_url( $resource_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Open linked lesson', 'advit-ems' ); ?></a>
									<?php endif; ?>
								</details>
								<?php if ( '' !== $template_course ) : ?><span class="advit-lesson-template-course"><?php echo esc_html( 'all' === $template_course ? __( 'All courses', 'advit-ems' ) : ucfirst( str_replace( '_', ' ', $template_course ) ) ); ?></span><?php endif; ?>
							</div>
						</article>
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

	public static function render_staff_panel(): void {
		global $wpdb;
		$user = wp_get_current_user();
		$teacher_only = in_array( 'advit_teacher', (array) $user->roles, true ) && ! in_array( 'administrator', (array) $user->roles, true ) && ! in_array( 'advit_super_admin', (array) $user->roles, true );
		$batches_sql = "SELECT id, name, course_slug FROM {$wpdb->prefix}advit_batches WHERE status = 'active' AND is_demo = 0";
		$batches = $teacher_only
			? $wpdb->get_results( $wpdb->prepare( $batches_sql . ' AND teacher_id = %d ORDER BY name', $user->ID ) )
			: $wpdb->get_results( $batches_sql . ' ORDER BY name' );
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
		$can_manage_staff_calendar = self::can_manage_staff_calendar();
		$is_staff_member = (bool) array_intersect( self::STAFF_CALENDAR_ROLES, (array) $user->roles );
		$staff_calendar_events = ( $can_manage_staff_calendar || $is_staff_member )
			? self::get_staff_calendar_events( (int) $user->ID, $can_manage_staff_calendar )
			: array();
		$staff_users = $can_manage_staff_calendar ? self::staff_calendar_users() : array();
		?>
		<div class="advit-portal-card">
			<h2><?php esc_html_e( 'Group learning tasks & module progress', 'advit-ems' ); ?></h2>
			<?php if ( empty( $tasks ) ) : ?><p><?php esc_html_e( 'No learning tasks have been assigned yet.', 'advit-ems' ); ?></p>
			<?php else : ?><div class="advit-portal-table-wrap"><table class="advit-portal-table"><thead><tr><th><?php esc_html_e( 'Batch', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Task / module', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Due', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Complete', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Remaining', 'advit-ems' ); ?></th></tr></thead><tbody>
				<?php foreach ( $tasks as $task ) : $assigned = (int) $task->assigned_count; $completed = (int) $task->completed_count; ?>
					<tr><td><?php echo esc_html( (string) $task->batch_code ); ?></td><td><?php echo esc_html( $task->title . ' · ' . ( self::MODULES[ $task->module_slug ] ?? ucfirst( str_replace( '_', ' ', $task->module_slug ) ) ) ); ?></td><td><?php echo esc_html( $task->due_at ? self::format_datetime( (string) $task->due_at ) : __( 'No due date', 'advit-ems' ) ); ?></td><td><?php echo esc_html( $completed . ' / ' . $assigned ); ?></td><td><?php echo esc_html( (string) max( 0, $assigned - $completed ) ); ?></td></tr>
				<?php endforeach; ?>
			</tbody></table></div><?php endif; ?>
		</div>
		<div class="advit-portal-card">
			<h2><?php esc_html_e( 'Upcoming class and mock-test calendar', 'advit-ems' ); ?></h2>
			<?php if ( empty( $events ) ) : ?><p><?php esc_html_e( 'No upcoming events are scheduled.', 'advit-ems' ); ?></p>
			<?php else : ?><div class="advit-portal-table-wrap"><table class="advit-portal-table"><thead><tr><th><?php esc_html_e( 'Date and time', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Event', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Batch', 'advit-ems' ); ?></th></tr></thead><tbody><?php foreach ( $events as $event ) : ?><tr><td><?php echo esc_html( self::format_datetime( (string) $event->starts_at ) ); ?></td><td><?php echo esc_html( $event->title . ' · ' . ucfirst( str_replace( '_', ' ', $event->event_type ) ) ); ?></td><td><?php echo esc_html( $event->batch_code ); ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
		</div>
		<?php if ( $can_manage_staff_calendar || $is_staff_member ) : ?>
			<div class="advit-portal-card" id="advit-staff-calendar">
				<h2><?php echo esc_html( $can_manage_staff_calendar ? __( 'Staff calendar', 'advit-ems' ) : __( 'My schedule', 'advit-ems' ) ); ?></h2>
				<?php if ( $is_staff_member ) : ?>
					<?php Advit_Push_Notifications::render_controls(); ?>
				<?php endif; ?>
				<?php if ( $can_manage_staff_calendar && isset( $_GET['advit_calendar_notice'] ) && is_string( $_GET['advit_calendar_notice'] ) ) : ?>
					<?php $calendar_notice = sanitize_key( wp_unslash( $_GET['advit_calendar_notice'] ) ); ?>
					<?php if ( 'sent' === $calendar_notice ) : ?><p class="advit-staff-calendar-notice is-success" role="status"><?php esc_html_e( 'The event was added and email notifications were sent to the assigned staff.', 'advit-ems' ); ?></p>
					<?php elseif ( 'partial' === $calendar_notice ) : ?><p class="advit-staff-calendar-notice is-warning" role="alert"><?php esc_html_e( 'The event was added, but one or more emails could not be sent. Check the staff email addresses and WordPress mail delivery.', 'advit-ems' ); ?></p><?php endif; ?>
				<?php endif; ?>
				<?php if ( empty( $staff_calendar_events ) ) : ?><p><?php esc_html_e( 'No staff meetings or tasks are scheduled.', 'advit-ems' ); ?></p>
				<?php else : ?>
					<div class="advit-portal-table-wrap"><table class="advit-portal-table"><thead><tr><th><?php esc_html_e( 'Date and time', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Meeting / task', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Details', 'advit-ems' ); ?></th><?php if ( $can_manage_staff_calendar ) : ?><th><?php esc_html_e( 'Assigned staff', 'advit-ems' ); ?></th><?php endif; ?></tr></thead><tbody>
						<?php foreach ( $staff_calendar_events as $event ) : ?>
							<tr>
								<td><?php echo esc_html( self::format_datetime( (string) $event->starts_at ) ); ?><?php if ( 'task' === $event->event_type && $event->starts_at < current_time( 'mysql' ) ) : ?><br><strong class="advit-staff-calendar-overdue"><?php esc_html_e( 'Overdue task', 'advit-ems' ); ?></strong><?php endif; ?><?php if ( $event->ends_at ) : ?><br><?php esc_html_e( 'Until', 'advit-ems' ); ?> <?php echo esc_html( self::format_datetime( (string) $event->ends_at, false ) ); ?><?php endif; ?></td>
								<td><strong><?php echo esc_html( $event->title ); ?></strong><br><?php echo esc_html( self::staff_calendar_type_label( (string) $event->event_type ) ); ?></td>
								<td><?php echo esc_html( (string) $event->description ); ?></td>
								<?php if ( $can_manage_staff_calendar ) : ?><td><?php echo esc_html( (string) $event->assigned_staff ); ?></td><?php endif; ?>
							</tr>
						<?php endforeach; ?>
					</tbody></table></div>
				<?php endif; ?>
			</div>
		<?php endif; ?>
		<?php if ( advit_user_can( 'learning', 'add' ) ) : ?>
			<div class="advit-portal-grid">
				<div class="advit-portal-card"><h2><?php esc_html_e( 'Assign a task to a batch', 'advit-ems' ); ?></h2>
					<?php if ( empty( $batches ) ) : ?><p><?php esc_html_e( 'Create a batch and assign a teacher before adding tasks.', 'advit-ems' ); ?></p><?php else : ?>
					<form class="advit-portal-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" >
						<?php wp_nonce_field( 'advit_learning_add_task' ); ?><input type="hidden" name="action" value="advit_learning_add_task">
						<label><?php esc_html_e( 'Batch group', 'advit-ems' ); ?><select name="batch_code" required><?php foreach ( $batches as $batch ) : ?><option value="<?php echo esc_attr( $batch->name ); ?>"><?php echo esc_html( $batch->name . ' · ' . self::course( $batch->course_slug ) ); ?></option><?php endforeach; ?></select></label>
						<label><?php esc_html_e( 'Module', 'advit-ems' ); ?><select name="module_slug"><?php foreach ( self::MODULES as $slug => $label ) : ?><option value="<?php echo esc_attr( $slug ); ?>"><?php echo esc_html( $label ); ?></option><?php endforeach; ?></select></label>
						<label class="advit-learning-task-full-row"><?php esc_html_e( 'Task title', 'advit-ems' ); ?><input name="title" maxlength="200" required></label>
						<label class="advit-learning-task-full-row"><?php esc_html_e( 'Instructions', 'advit-ems' ); ?><textarea name="description" rows="3" maxlength="2000"></textarea></label>
						<label><?php esc_html_e( 'Due date and time', 'advit-ems' ); ?><input type="datetime-local" name="due_at"></label>
						<button class="advit-portal-button" type="submit"><?php esc_html_e( 'Assign task to whole batch', 'advit-ems' ); ?></button>
					</form><?php endif; ?>
				</div>
				<div class="advit-portal-card"><h2><?php esc_html_e( 'Upload batch study material', 'advit-ems' ); ?></h2>
					<?php if ( empty( $batches ) ) : ?><p><?php esc_html_e( 'Create or assign a class batch to upload group materials.', 'advit-ems' ); ?></p><?php else : ?>
					<form class="advit-portal-form" method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<?php wp_nonce_field( 'advit_learning_upload_material' ); ?><input type="hidden" name="action" value="advit_learning_upload_material">
						<label><?php esc_html_e( 'Batch group', 'advit-ems' ); ?><select name="batch_code" required><?php foreach ( $batches as $batch ) : ?><option value="<?php echo esc_attr( $batch->name ); ?>"><?php echo esc_html( $batch->name . ' · ' . self::course( $batch->course_slug ) ); ?></option><?php endforeach; ?></select></label>
						<label><?php esc_html_e( 'Module', 'advit-ems' ); ?><select name="module_slug"><?php foreach ( self::MODULES as $slug => $label ) : ?><option value="<?php echo esc_attr( $slug ); ?>"><?php echo esc_html( $label ); ?></option><?php endforeach; ?></select></label>
						<label><?php esc_html_e( 'Material title', 'advit-ems' ); ?><input name="title" maxlength="200" required></label>
						<label><?php esc_html_e( 'Resource type', 'advit-ems' ); ?><select name="resource_type"><option value="file"><?php esc_html_e( 'File upload', 'advit-ems' ); ?></option><option value="link"><?php esc_html_e( 'Web, meeting or video link', 'advit-ems' ); ?></option></select></label>
						<label><?php esc_html_e( 'File (PDF, Word, Office document, image, or text; max 10 MB; use a URL for video)', 'advit-ems' ); ?><input type="file" name="material_file" accept=".pdf,.doc,.docx,.ppt,.pptx,.jpg,.jpeg,.png,.txt"></label>
						<label><?php esc_html_e( 'Resource URL (Google Meet, Zoom, WhatsApp, YouTube, etc.)', 'advit-ems' ); ?><input type="url" name="resource_url" maxlength="2000" placeholder="https://..."></label>
						<button class="advit-portal-button" type="submit"><?php esc_html_e( 'Upload and share with batch', 'advit-ems' ); ?></button>
					</form><?php endif; ?>
				</div>
				<div class="advit-portal-card"><h2><?php esc_html_e( 'Add a calendar event', 'advit-ems' ); ?></h2>
					<?php if ( empty( $batches ) ) : ?><p><?php esc_html_e( 'Create a class batch before scheduling an event.', 'advit-ems' ); ?></p><?php else : ?>
					<form class="advit-portal-form advit-learning-event-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<?php wp_nonce_field( 'advit_learning_add_event' ); ?><input type="hidden" name="action" value="advit_learning_add_event">
						<label><?php esc_html_e( 'Batch group', 'advit-ems' ); ?><select name="batch_code" required><?php foreach ( $batches as $batch ) : ?><option value="<?php echo esc_attr( $batch->name ); ?>"><?php echo esc_html( $batch->name . ' · ' . self::course( $batch->course_slug ) ); ?></option><?php endforeach; ?></select></label>
						<label><?php esc_html_e( 'Type', 'advit-ems' ); ?><select name="event_type"><option value="class"><?php esc_html_e( 'Class', 'advit-ems' ); ?></option><option value="mock_test"><?php esc_html_e( 'Mock test', 'advit-ems' ); ?></option><option value="reminder"><?php esc_html_e( 'Reminder', 'advit-ems' ); ?></option><option value="other"><?php esc_html_e( 'Other', 'advit-ems' ); ?></option></select></label>
						<label><?php esc_html_e( 'Event title', 'advit-ems' ); ?><input name="title" maxlength="200" required></label>
						<label><?php esc_html_e( 'Details', 'advit-ems' ); ?><textarea name="description" rows="2" maxlength="2000"></textarea></label>
						<label><?php esc_html_e( 'Meeting URL (optional)', 'advit-ems' ); ?><input type="url" name="join_url" maxlength="500" placeholder="https://..."></label>
						<label><?php esc_html_e( 'Starts', 'advit-ems' ); ?><input type="datetime-local" name="starts_at" required></label>
						<label><?php esc_html_e( 'Ends (optional)', 'advit-ems' ); ?><input type="datetime-local" name="ends_at"></label>
						<button class="advit-portal-button" type="submit"><?php esc_html_e( 'Schedule and notify batch', 'advit-ems' ); ?></button>
					</form><?php endif; ?>
				</div>
			</div>
		<?php endif; ?>
		<?php if ( $can_manage_staff_calendar ) : ?>
			<div class="advit-portal-card" id="advit-staff-calendar-add">
				<h2><?php esc_html_e( 'Schedule a staff meeting or task', 'advit-ems' ); ?></h2>
				<p><?php esc_html_e( 'Choose staff by name. Each selected person will see the event on their dashboard and receive an email notification.', 'advit-ems' ); ?></p>
				<?php if ( empty( $staff_users ) ) : ?>
					<p><?php esc_html_e( 'No staff accounts are available to assign. Create staff accounts before scheduling an event.', 'advit-ems' ); ?></p>
				<?php else : ?>
					<form class="advit-portal-form advit-staff-calendar-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<?php wp_nonce_field( 'advit_learning_add_staff_event' ); ?><input type="hidden" name="action" value="advit_learning_add_staff_event">
						<label><?php esc_html_e( 'Event type', 'advit-ems' ); ?><select name="event_type" required><option value="meeting"><?php esc_html_e( 'Meeting', 'advit-ems' ); ?></option><option value="task"><?php esc_html_e( 'Task', 'advit-ems' ); ?></option><option value="other"><?php esc_html_e( 'Other', 'advit-ems' ); ?></option></select></label>
						<label><?php esc_html_e( 'Title', 'advit-ems' ); ?><input name="title" maxlength="200" required></label>
						<label class="advit-learning-task-full-row"><?php esc_html_e( 'Instructions / details', 'advit-ems' ); ?><textarea name="description" rows="3" maxlength="2000"></textarea></label>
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
					"SELECT e.id, e.title, e.event_type, e.starts_at, e.ends_at, e.description,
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
					"SELECT e.id, e.title, e.event_type, e.starts_at, e.ends_at, e.description, '' AS assigned_staff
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
		Advit_Roles::require_capability( 'learning', 'add' );
		check_admin_referer( 'advit_learning_add_task' );
		$batch = self::authorized_batch( self::post_string( 'batch_code' ) );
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
		self::redirect_back();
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
		self::redirect_back();
	}

	public static function handle_upload_material(): void {
		Advit_Roles::require_capability( 'learning', 'add' );
		check_admin_referer( 'advit_learning_upload_material' );
		$batch = self::authorized_batch( self::post_string( 'batch_code' ) );
		$title = sanitize_text_field( self::post_string( 'title' ) );
		$module = sanitize_key( self::post_string( 'module_slug' ) );
		$resource_type = sanitize_key( self::post_string( 'resource_type' ) ?: 'file' );
		$resource_url = esc_url_raw( self::post_string( 'resource_url' ) );
		if ( ! $batch || '' === $title || ! isset( self::MODULES[ $module ] ) || ! in_array( $resource_type, array( 'file', 'link' ), true ) ) {
			wp_die( esc_html__( 'Choose an assigned batch, module, and material title.', 'advit-ems' ), '', array( 'response' => 400 ) );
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
			advit_audit( 'learning_resource_shared', 'learning', (int) $post_id, array( 'batch' => $batch->name, 'module' => $module ) );
			self::notify_batch( (string) $batch->name, $title, sprintf( __( 'New study resource was shared with your batch: %s', 'advit-ems' ), $title ) );
			self::redirect_back();
		}
		if ( empty( $_FILES['material_file']['tmp_name'] ) ) {
			wp_die( esc_html__( 'Choose a material file or a valid resource link.', 'advit-ems' ), '', array( 'response' => 400 ) );
		}
		$file = $_FILES['material_file'];
		if ( ! is_array( $file ) || (int) $file['size'] > 10 * MB_IN_BYTES || (int) $file['error'] !== UPLOAD_ERR_OK ) {
			wp_die( esc_html__( 'The file upload failed or exceeded the 10 MB limit.', 'advit-ems' ), '', array( 'response' => 400 ) );
		}
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		$upload = wp_handle_upload(
			$file,
			array(
				'test_form' => false,
				'mimes' => array(
					'pdf' => 'application/pdf',
					'doc' => 'application/msword',
					'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
					'ppt' => 'application/vnd.ms-powerpoint',
					'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
					'jpg|jpeg' => 'image/jpeg',
					'png' => 'image/png',
					'txt' => 'text/plain',
				),
			)
		);
		if ( ! empty( $upload['error'] ) || empty( $upload['file'] ) ) {
			wp_die( esc_html( (string) ( $upload['error'] ?? __( 'The material could not be uploaded.', 'advit-ems' ) ) ), '', array( 'response' => 400 ) );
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
			wp_die( esc_html__( 'The uploaded file could not be moved to private storage.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		wp_delete_file( $upload['file'] );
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
			wp_die( esc_html( $post_id->get_error_message() ), '', array( 'response' => 500 ) );
		}
		update_post_meta( $post_id, '_advit_material_batch', $batch->name );
		update_post_meta( $post_id, '_advit_material_course', $batch->course_slug );
		update_post_meta( $post_id, '_advit_material_module', $module );
		update_post_meta( $post_id, '_advit_material_file_path', $private_path );
		update_post_meta( $post_id, '_advit_material_file_name', sanitize_file_name( wp_basename( $file['name'] ) ) );
		update_post_meta( $post_id, '_advit_material_mime', sanitize_mime_type( $upload['type'] ) );
		advit_audit( 'learning_material_uploaded', 'learning', (int) $post_id, array( 'batch' => $batch->name, 'module' => $module ) );
		self::notify_batch( (string) $batch->name, $title, sprintf( __( 'New study material was shared with your batch: %s', 'advit-ems' ), $title ) );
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
		if ( ! self::can_access_material( $batch_code ) ) {
			wp_die( esc_html__( 'You do not have access to this batch material.', 'advit-ems' ), '', array( 'response' => 403 ) );
		}
		$path = self::resolve_private_material_path( $material_id );
		if ( is_wp_error( $path ) || ! is_file( $path ) || ! is_readable( $path ) ) {
			$message = is_wp_error( $path ) ? $path->get_error_message() : __( 'The material file is unavailable.', 'advit-ems' );
			wp_die( esc_html( $message ), '', array( 'response' => 404 ) );
		}
		$mime = (string) get_post_meta( $material_id, '_advit_material_mime', true );
		$filename = sanitize_file_name( (string) get_post_meta( $material_id, '_advit_material_file_name', true ) );
		nocache_headers();
		header( 'Content-Type: ' . ( $mime ?: 'application/octet-stream' ) );
		header( 'Content-Disposition: attachment; filename="' . ( $filename ?: 'advit-study-material' ) . '"' );
		header( 'Content-Length: ' . (string) filesize( $path ) );
		header( 'X-Content-Type-Options: nosniff' );
		readfile( $path );
		exit;
	}

	public static function handle_add_event(): void {
		Advit_Roles::require_capability( 'learning', 'add' );
		check_admin_referer( 'advit_learning_add_event' );
		$batch = self::authorized_batch( self::post_string( 'batch_code' ) );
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
		}
		self::notify_batch( (string) $batch->name, $title, $message );
		self::notify_staff( (int) $batch->teacher_id, __( 'New batch calendar event', 'advit-ems' ), sprintf( __( '%1$s is scheduled for batch %2$s at %3$s.', 'advit-ems' ), $title, $batch->name, self::format_datetime( $start ) ) );
		$timestamp = self::local_datetime_timestamp( $start );
		self::schedule_reminder( $timestamp, 'event', $event_id, DAY_IN_SECONDS );
		self::schedule_reminder( $timestamp, 'event', $event_id, HOUR_IN_SECONDS );
		advit_audit( 'learning_calendar_event_added', 'learning', $event_id, array( 'batch' => $batch->name, 'type' => $type ) );
		self::redirect_back();
	}

	public static function handle_add_staff_event(): void {
		if ( ! self::can_manage_staff_calendar() ) {
			wp_die( esc_html__( 'Only Super Admin can schedule staff meetings and tasks.', 'advit-ems' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'advit_learning_add_staff_event' );

		$title = sanitize_text_field( self::post_string( 'title' ) );
		$type = sanitize_key( self::post_string( 'event_type' ) );
		$description = sanitize_textarea_field( self::post_string( 'description' ) );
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
				'starts_at' => $start,
				'ends_at' => $end,
				'created_by' => get_current_user_id(),
				'created_at' => current_time( 'mysql' ),
			),
			array( '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%s' )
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
		$subject = sprintf( __( '%1$s: new %2$s - %3$s', 'advit-ems' ), get_bloginfo( 'name' ), self::staff_calendar_type_label( $type ), $title );
		$email_failures = self::notify_staff_event_users( $staff_ids, $subject, $message );
		Advit_Push_Notifications::send_to_staff( $staff_ids, $event_id, $type );
		$timestamp = self::local_datetime_timestamp( $start );
		self::schedule_reminder( $timestamp, 'event', $event_id, DAY_IN_SECONDS );
		self::schedule_reminder( $timestamp, 'event', $event_id, HOUR_IN_SECONDS );
		advit_audit( 'staff_calendar_event_added', 'learning', $event_id, array( 'type' => $type, 'assignee_count' => count( $staff_ids ) ) );

		$redirect_to = wp_get_referer() ?: home_url( '/' );
		wp_safe_redirect( add_query_arg( 'advit_calendar_notice', $email_failures ? 'partial' : 'sent', $redirect_to ) );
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

	private static function authorized_batch( string $name ): ?object {
		global $wpdb;
		$batch = $wpdb->get_row( $wpdb->prepare( "SELECT id, name, course_slug, teacher_id FROM {$wpdb->prefix}advit_batches WHERE name = %s AND status = 'active' AND is_demo = 0 LIMIT 1", $name ) );
		if ( ! $batch ) {
			return null;
		}
		$user = wp_get_current_user();
		if ( in_array( 'advit_teacher', (array) $user->roles, true ) && ! in_array( 'administrator', (array) $user->roles, true ) && ! in_array( 'advit_super_admin', (array) $user->roles, true ) && (int) $batch->teacher_id !== (int) $user->ID ) {
			return null;
		}
		return $batch;
	}

	private static function can_access_material( string $batch_code ): bool {
		global $wpdb;
		$user = wp_get_current_user();
		$roles = (array) $user->roles;
		if ( in_array( 'advit_student', $roles, true ) ) {
			return (bool) $wpdb->get_var(
				$wpdb->prepare(
					"SELECT id FROM {$wpdb->prefix}advit_students
					WHERE user_id = %d AND batch_code = %s AND archived = 0 AND status = 'active'
					AND (remarks IS NULL OR remarks NOT LIKE '%%DEMO DATA%%') LIMIT 1",
					$user->ID,
					$batch_code
				)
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

	private static function notify_staff( int $teacher_id, string $subject, string $message ): void {
		$recipients = array( sanitize_email( (string) get_option( 'admin_email' ) ) );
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

	private static function course( string $slug ): string {
		$labels = array( 'ielts' => 'IELTS', 'pte' => 'PTE', 'duolingo' => 'Duolingo English Test', 'spoken_english' => 'Spoken English', 'other' => 'Other' );
		return $labels[ $slug ] ?? ucfirst( str_replace( '_', ' ', $slug ) );
	}
}
