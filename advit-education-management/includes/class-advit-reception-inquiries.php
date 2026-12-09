<?php
/**
 * Reception-managed inquiry records and dated follow-ups.
 *
 * @package Advit_EMS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Advit_Reception_Inquiries {

	private const EDIT_ROLES = array( 'advit_receptionist', 'advit_super_admin', 'administrator' );

	public static function init(): void {
		add_action( 'admin_post_advit_reception_inquiry_save', array( __CLASS__, 'handle_save' ) );
		add_action( 'admin_post_advit_reception_inquiry_claim', array( __CLASS__, 'handle_claim' ) );
		add_action( 'admin_post_advit_reception_inquiry_assign', array( __CLASS__, 'handle_assign' ) );
		add_action( 'admin_post_advit_reception_inquiry_export', array( __CLASS__, 'handle_export_inquiries' ) );
		add_action( 'admin_post_advit_reception_inquiry_followup', array( __CLASS__, 'handle_followup' ) );
		add_action( 'admin_post_advit_reception_followup_schedule', array( __CLASS__, 'handle_schedule_followup' ) );
		add_action( 'admin_post_advit_reception_followup_export', array( __CLASS__, 'handle_export_followups' ) );
		add_action( 'admin_post_advit_reception_followup_complete', array( __CLASS__, 'handle_complete_followup' ) );
		add_action( 'admin_post_advit_reception_inquiry_archive', array( __CLASS__, 'handle_archive' ) );
		add_action( 'admin_post_advit_reception_inquiry_restore', array( __CLASS__, 'handle_restore' ) );
		add_action( 'admin_post_advit_reception_inquiry_delete', array( __CLASS__, 'handle_delete' ) );
	}

	/**
	 * Add a website inquiry to the Reception tracker and notify Super Admins.
	 *
	 * @param array<string, mixed> $request Public inquiry fields.
	 * @return bool Whether the Reception record was saved.
	 */
	public static function import_website_request( array $request ): bool {
		global $wpdb;

		$name = mb_substr( sanitize_text_field( (string) ( $request['full_name'] ?? '' ) ), 0, 160 );
		$phone = mb_substr( preg_replace( '/[^0-9+\-\s()]/', '', (string) ( $request['phone'] ?? '' ) ), 0, 40 );
		$email = sanitize_email( (string) ( $request['email'] ?? '' ) );
		$course = mb_substr( sanitize_text_field( (string) ( $request['course_interest'] ?? '' ) ), 0, 120 );
		$mode_value = strtolower( sanitize_text_field( (string) ( $request['preferred_mode'] ?? '' ) ) );
		$mode = '';
		if ( false !== strpos( $mode_value, 'online' ) ) {
			$mode = 'online';
		} elseif ( false !== strpos( $mode_value, 'hybrid' ) ) {
			$mode = 'hybrid';
		} elseif ( false !== strpos( $mode_value, 'classroom' ) || false !== strpos( $mode_value, 'in person' ) ) {
			$mode = 'in_person';
		}

		$type_labels = array(
			'inquiry' => __( 'General inquiry', 'advit-ems' ),
			'admission' => __( 'Admission request', 'advit-ems' ),
			'portal_access' => __( 'Student portal request', 'advit-ems' ),
			'mock_test' => __( 'Mock test request', 'advit-ems' ),
		);
		$type = sanitize_key( (string) ( $request['inquiry_type'] ?? 'inquiry' ) );
		$remarks = array( $type_labels[ $type ] ?? __( 'Website request', 'advit-ems' ) );
		$country = mb_substr( sanitize_text_field( (string) ( $request['target_country'] ?? '' ) ), 0, 80 );
		if ( '' !== $country ) {
			$remarks[] = sprintf( __( 'Destination: %s', 'advit-ems' ), $country );
		}
		$source_page = mb_substr( sanitize_text_field( (string) ( $request['source_page'] ?? '' ) ), 0, 120 );
		if ( '' !== $source_page ) {
			$remarks[] = sprintf( __( 'Website page: %s', 'advit-ems' ), $source_page );
		}
		$message = mb_substr( sanitize_textarea_field( (string) ( $request['message'] ?? '' ) ), 0, 1500 );
		if ( '' !== $message ) {
			$remarks[] = $message;
		}

		$now = current_time( 'mysql' );
		$user_id = get_current_user_id();
		$inserted = $wpdb->insert(
			$wpdb->prefix . 'advit_reception_inquiries',
			array(
				'full_name' => $name,
				'source' => 'website',
				'phone' => $phone,
				'email' => $email,
				'contact_time' => '',
				'course_interest' => $course,
				'class_mode' => $mode,
				'remarks' => mb_substr( implode( "\n", $remarks ), 0, 2000 ),
				'inquiry_date' => current_time( 'Y-m-d' ),
				'status' => 'new',
				'archived' => 0,
				'created_by' => $user_id,
				'updated_by' => $user_id,
				'created_at' => $now,
				'updated_at' => $now,
			),
			array( '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%d', '%d', '%s', '%s' )
		);
		if ( false === $inserted ) {
			error_log( 'ADVIT website request could not be copied to the Reception tracker: ' . $wpdb->last_error );
			return false;
		}

		advit_audit( 'reception_website_inquiry_created', 'inquiries', (int) $wpdb->insert_id, array( 'source_page' => $source_page, 'inquiry_type' => $type ) );
		$notified = Advit_Reception_Workspace::notify_super_admins_new_website_request( $name, $course, $type, $source_page );
		if ( ! $notified ) {
			error_log( 'ADVIT website request was saved to Reception, but Super Admin notification delivery failed.' );
		}

		return true;
	}

	/**
	 * Render the Reception/Super Admin inquiry workspace.
	 *
	 * @return void
	 */
	public static function render_panel(): void {
		if ( ! self::can_view() ) {
			return;
		}

		global $wpdb;
		$super_admin = self::is_super_admin();
		$view_archived = $super_admin && isset( $_GET['advit_inquiry_view'] ) && is_string( $_GET['advit_inquiry_view'] ) && 'archived' === sanitize_key( wp_unslash( $_GET['advit_inquiry_view'] ) );
		$inquiry_scope = isset( $_GET['advit_inquiry_scope'] ) && is_string( $_GET['advit_inquiry_scope'] ) ? sanitize_key( wp_unslash( $_GET['advit_inquiry_scope'] ) ) : ( $super_admin ? 'all' : 'shared' );
		if ( ! in_array( $inquiry_scope, array( 'shared', 'mine', 'all' ), true ) ) {
			$inquiry_scope = $super_admin ? 'all' : 'shared';
		}
		if ( ! $super_admin && 'all' === $inquiry_scope ) {
			$inquiry_scope = 'mine';
		}
		$reception_users = get_users( array( 'role' => 'advit_receptionist', 'orderby' => 'display_name', 'order' => 'ASC' ) );
		$date_from = self::query_date( 'advit_inquiry_from' );
		$date_to = self::query_date( 'advit_inquiry_to' );
		$search = isset( $_GET['advit_inquiry_search'] ) && is_string( $_GET['advit_inquiry_search'] ) ? sanitize_text_field( wp_unslash( $_GET['advit_inquiry_search'] ) ) : '';
		$edit_id = isset( $_GET['advit_inquiry_edit'] ) ? absint( $_GET['advit_inquiry_edit'] ) : 0;
		$editing = null;
		if ( $edit_id > 0 && ! $view_archived ) {
			$editing = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}advit_reception_inquiries WHERE id = %d AND archived = 0", $edit_id ) );
			if ( $editing && ! $super_admin && 0 !== (int) $editing->assigned_to && (int) $editing->assigned_to !== get_current_user_id() ) {
				$editing = null;
			}
		}

		$where = array( 'archived = %d' );
		$params = array( $view_archived ? 1 : 0 );
		if ( 'shared' === $inquiry_scope ) {
			$where[] = 'assigned_to = %d';
			$params[] = 0;
		} elseif ( 'mine' === $inquiry_scope ) {
			$where[] = 'assigned_to = %d';
			$params[] = get_current_user_id();
		}
		if ( '' !== $date_from ) {
			$where[] = 'inquiry_date >= %s';
			$params[] = $date_from;
		}
		if ( '' !== $date_to ) {
			$where[] = 'inquiry_date <= %s';
			$params[] = $date_to;
		}
		if ( '' !== $search ) {
			$where[] = '(full_name LIKE %s OR phone LIKE %s OR email LIKE %s)';
			$like = '%' . $wpdb->esc_like( $search ) . '%';
			array_push( $params, $like, $like, $like );
		}
		$params[] = 100;
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$wpdb->prefix}advit_reception_inquiries WHERE " . implode( ' AND ', $where ) . ' ORDER BY inquiry_date DESC, id DESC LIMIT %d',
				$params
			)
		);
		if ( ! is_array( $rows ) ) {
			wp_die( esc_html__( 'Inquiry records could not be loaded. Please refresh or contact the site administrator.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		$followups_by_inquiry = self::get_followups( $rows );
		$notice = isset( $_GET['advit_inquiry_notice'] ) && is_string( $_GET['advit_inquiry_notice'] ) ? sanitize_key( wp_unslash( $_GET['advit_inquiry_notice'] ) ) : '';
		$statuses = array(
			'new' => __( 'New', 'advit-ems' ),
			'contacted' => __( 'Contacted', 'advit-ems' ),
			'application_submitted' => __( 'Application submitted', 'advit-ems' ),
			'interview' => __( 'Interview', 'advit-ems' ),
			'enrolled' => __( 'Enrolled', 'advit-ems' ),
			'closed' => __( 'Closed', 'advit-ems' ),
		);
		$sources = array(
			'website' => __( 'Website', 'advit-ems' ),
			'referral' => __( 'Referral', 'advit-ems' ),
			'event' => __( 'Online event', 'advit-ems' ),
			'walk_in' => __( 'Walk-in', 'advit-ems' ),
			'phone' => __( 'Phone call', 'advit-ems' ),
			'other' => __( 'Other', 'advit-ems' ),
		);
		$task_types = array(
			'call' => __( 'Follow-up call', 'advit-ems' ),
			'message' => __( 'Send a message', 'advit-ems' ),
			'documents' => __( 'Collect documents', 'advit-ems' ),
			'meeting' => __( 'Schedule a meeting', 'advit-ems' ),
			'other' => __( 'Other', 'advit-ems' ),
		);
		$followup_from = isset( $_GET['advit_followup_from'] ) && is_string( $_GET['advit_followup_from'] ) ? sanitize_text_field( wp_unslash( $_GET['advit_followup_from'] ) ) : '';
		$followup_to = isset( $_GET['advit_followup_to'] ) && is_string( $_GET['advit_followup_to'] ) ? sanitize_text_field( wp_unslash( $_GET['advit_followup_to'] ) ) : '';
		$followup_range = self::normalize_followup_report_range( $followup_from, $followup_to );
		if ( ! $followup_range ) {
			wp_die( esc_html__( 'Choose valid follow-up report dates with the start date on or before the end date.', 'advit-ems' ), '', array( 'response' => 400 ) );
		}
		$crm = $view_archived ? null : self::get_crm_summary();
		$scheduled_tasks = $view_archived ? array() : self::get_scheduled_tasks();
		$followup_report_tasks = $view_archived ? array() : self::get_followup_report_tasks( $followup_range[0], $followup_range[1] );
		?>
		<section class="advit-portal-card advit-management-panel" id="advit-dashboard-inquiries">
			<div class="advit-management-heading">
				<div><span class="advit-management-eyebrow"><?php esc_html_e( 'RECEPTION WORKSPACE', 'advit-ems' ); ?></span><h2><?php echo $view_archived ? esc_html__( 'Archived student inquiries', 'advit-ems' ) : esc_html__( 'Student inquiry tracker', 'advit-ems' ); ?></h2></div>
				<?php if ( $super_admin ) : ?>
					<a class="advit-management-link" href="<?php echo esc_url( add_query_arg( 'advit_inquiry_view', $view_archived ? 'active' : 'archived', remove_query_arg( 'advit_inquiry_edit' ) ) ); ?>#advit-dashboard-inquiries"><?php echo $view_archived ? esc_html__( 'View active inquiries', 'advit-ems' ) : esc_html__( 'View archived inquiries', 'advit-ems' ); ?></a>
				<?php endif; ?>
			</div>
			<p><?php esc_html_e( 'Website requests are added automatically. Track student contact details, course interest and date-wise follow-up notes here.', 'advit-ems' ); ?></p>
			<?php if ( 'saved' === $notice ) : ?><div class="advit-management-notice is-success" role="status"><?php esc_html_e( 'Inquiry updated successfully.', 'advit-ems' ); ?></div><?php elseif ( 'created' === $notice ) : ?><div class="advit-management-notice is-success" role="status"><?php esc_html_e( 'New student inquiry added successfully.', 'advit-ems' ); ?></div><?php elseif ( 'claimed' === $notice ) : ?><div class="advit-management-notice is-success" role="status"><?php esc_html_e( 'Inquiry assigned to you successfully.', 'advit-ems' ); ?></div><?php elseif ( 'assigned' === $notice ) : ?><div class="advit-management-notice is-success" role="status"><?php esc_html_e( 'Inquiry reassigned successfully.', 'advit-ems' ); ?></div><?php elseif ( 'notification_failed' === $notice ) : ?><div class="advit-management-notice is-warning" role="alert"><?php esc_html_e( 'The inquiry was saved, but Super Admin could not be notified. Check that a Super Admin account is active and try again.', 'advit-ems' ); ?></div><?php elseif ( 'followup' === $notice ) : ?><div class="advit-management-notice is-success"><?php esc_html_e( 'Daily follow-up note added.', 'advit-ems' ); ?></div><?php elseif ( 'scheduled' === $notice ) : ?><div class="advit-management-notice is-success"><?php esc_html_e( 'Follow-up added to the schedule.', 'advit-ems' ); ?></div><?php elseif ( 'completed' === $notice ) : ?><div class="advit-management-notice is-success"><?php esc_html_e( 'Follow-up marked complete.', 'advit-ems' ); ?></div><?php elseif ( 'archived' === $notice ) : ?><div class="advit-management-notice is-success"><?php esc_html_e( 'Inquiry archived. Super Admin can restore it later.', 'advit-ems' ); ?></div><?php elseif ( 'restored' === $notice ) : ?><div class="advit-management-notice is-success"><?php esc_html_e( 'Inquiry restored to the active list.', 'advit-ems' ); ?></div><?php elseif ( 'deleted' === $notice ) : ?><div class="advit-management-notice is-success"><?php esc_html_e( 'Inquiry and its follow-up notes and scheduled tasks were permanently deleted.', 'advit-ems' ); ?></div><?php endif; ?>

			<?php if ( ! $view_archived ) : ?>
				<details class="advit-management-form advit-inquiry-quick-add" <?php echo $editing ? 'open' : ''; ?>>
					<summary><?php echo $editing ? esc_html__( 'Edit inquiry', 'advit-ems' ) : esc_html__( 'Add a student inquiry', 'advit-ems' ); ?></summary>
					<form class="advit-portal-form advit-management-grid" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<?php wp_nonce_field( 'advit_reception_inquiry_save' ); ?>
						<input type="hidden" name="action" value="advit_reception_inquiry_save">
						<input type="hidden" name="inquiry_id" value="<?php echo esc_attr( (string) ( $editing->id ?? 0 ) ); ?>">
						<label><?php esc_html_e( 'Lead source', 'advit-ems' ); ?><select name="source"><?php foreach ( $sources as $source => $label ) : ?><option value="<?php echo esc_attr( $source ); ?>" <?php selected( (string) ( $editing->source ?? 'other' ), $source ); ?>><?php echo esc_html( $label ); ?></option><?php endforeach; ?></select></label>
						<label><?php esc_html_e( 'Inquiry date', 'advit-ems' ); ?><input type="date" name="inquiry_date" value="<?php echo esc_attr( (string) ( $editing->inquiry_date ?? current_time( 'Y-m-d' ) ) ); ?>" required></label>
						<label><?php esc_html_e( 'Student name', 'advit-ems' ); ?><input name="full_name" maxlength="160" value="<?php echo esc_attr( (string) ( $editing->full_name ?? '' ) ); ?>" required></label>
						<label><?php esc_html_e( 'Phone number', 'advit-ems' ); ?><input name="phone" type="tel" maxlength="40" value="<?php echo esc_attr( (string) ( $editing->phone ?? '' ) ); ?>" required></label>
						<label><?php esc_html_e( 'Email (optional)', 'advit-ems' ); ?><input name="email" type="email" maxlength="160" value="<?php echo esc_attr( (string) ( $editing->email ?? '' ) ); ?>"></label>
						<label><?php esc_html_e( 'Best contact time', 'advit-ems' ); ?><input name="contact_time" maxlength="80" placeholder="<?php esc_attr_e( 'e.g. 10:00 AM or after 4 PM', 'advit-ems' ); ?>" value="<?php echo esc_attr( (string) ( $editing->contact_time ?? '' ) ); ?>"></label>
						<label><?php esc_html_e( 'Course / class', 'advit-ems' ); ?><input name="course_interest" maxlength="120" placeholder="<?php esc_attr_e( 'e.g. IELTS, PTE or Education Consulting', 'advit-ems' ); ?>" value="<?php echo esc_attr( (string) ( $editing->course_interest ?? '' ) ); ?>"></label>
						<label><?php esc_html_e( 'Class mode', 'advit-ems' ); ?><select name="class_mode"><option value=""><?php esc_html_e( 'Not specified', 'advit-ems' ); ?></option><?php foreach ( array( 'in_person' => __( 'In person', 'advit-ems' ), 'online' => __( 'Online', 'advit-ems' ), 'hybrid' => __( 'Hybrid', 'advit-ems' ) ) as $mode => $label ) : ?><option value="<?php echo esc_attr( $mode ); ?>" <?php selected( (string) ( $editing->class_mode ?? '' ), $mode ); ?>><?php echo esc_html( $label ); ?></option><?php endforeach; ?></select></label>
						<label><?php esc_html_e( 'Status', 'advit-ems' ); ?><select name="status"><?php foreach ( $statuses as $status => $label ) : ?><option value="<?php echo esc_attr( $status ); ?>" <?php selected( (string) ( $editing->status ?? 'new' ), $status ); ?>><?php echo esc_html( $label ); ?></option><?php endforeach; ?></select></label>
						<label class="advit-management-wide"><?php esc_html_e( 'Remarks / initial notes', 'advit-ems' ); ?><textarea name="remarks" rows="3" maxlength="2000"><?php echo esc_textarea( (string) ( $editing->remarks ?? '' ) ); ?></textarea></label>
						<div class="advit-management-actions advit-management-wide"><button class="advit-portal-button" type="submit"><?php echo $editing ? esc_html__( 'Save inquiry changes', 'advit-ems' ) : esc_html__( 'Add inquiry', 'advit-ems' ); ?></button><?php if ( $editing ) : ?><a class="advit-management-link" href="<?php echo esc_url( remove_query_arg( array( 'advit_inquiry_edit', 'advit_inquiry_notice' ) ) ); ?>#advit-dashboard-inquiries"><?php esc_html_e( 'Cancel edit', 'advit-ems' ); ?></a><?php endif; ?></div>
					</form>
				</details>
				<?php
				self::render_crm_overview( $crm, $scheduled_tasks, $statuses, $task_types );
				self::render_followup_report( $followup_report_tasks, $followup_range[0], $followup_range[1], $task_types );
				?>
			<?php endif; ?>

			<nav class="advit-management-actions no-print" aria-label="<?php esc_attr_e( 'Inquiry ownership views', 'advit-ems' ); ?>">
				<a class="advit-management-link" href="<?php echo esc_url( add_query_arg( 'advit_inquiry_scope', 'shared', remove_query_arg( 'advit_inquiry_edit' ) ) ); ?>#advit-dashboard-inquiries"><?php esc_html_e( 'Shared / unassigned', 'advit-ems' ); ?></a>
				<a class="advit-management-link" href="<?php echo esc_url( add_query_arg( 'advit_inquiry_scope', 'mine', remove_query_arg( 'advit_inquiry_edit' ) ) ); ?>#advit-dashboard-inquiries"><?php esc_html_e( 'Assigned to me', 'advit-ems' ); ?></a>
				<?php if ( $super_admin ) : ?>
					<a class="advit-management-link" href="<?php echo esc_url( add_query_arg( 'advit_inquiry_scope', 'all', remove_query_arg( 'advit_inquiry_edit' ) ) ); ?>#advit-dashboard-inquiries"><?php esc_html_e( 'All reception inquiries', 'advit-ems' ); ?></a>
				<?php endif; ?>
			</nav>

			<form class="advit-portal-form advit-management-filter" method="get">
				<label><?php esc_html_e( 'From date', 'advit-ems' ); ?><input type="date" name="advit_inquiry_from" value="<?php echo esc_attr( $date_from ); ?>"></label>
				<label><?php esc_html_e( 'To date', 'advit-ems' ); ?><input type="date" name="advit_inquiry_to" value="<?php echo esc_attr( $date_to ); ?>"></label>
				<label><?php esc_html_e( 'Search name, phone or email', 'advit-ems' ); ?><input name="advit_inquiry_search" value="<?php echo esc_attr( $search ); ?>"></label>
				<?php if ( $view_archived ) : ?><input type="hidden" name="advit_inquiry_view" value="archived"><?php endif; ?>
				<input type="hidden" name="advit_inquiry_scope" value="<?php echo esc_attr( $inquiry_scope ); ?>">
				<button class="advit-portal-button" type="submit"><?php esc_html_e( 'Filter inquiries', 'advit-ems' ); ?></button>
			</form>
			<form class="no-print" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php wp_nonce_field( 'advit_reception_inquiry_export' ); ?>
				<input type="hidden" name="action" value="advit_reception_inquiry_export">
				<input type="hidden" name="inquiry_scope" value="<?php echo esc_attr( $inquiry_scope ); ?>">
				<input type="hidden" name="inquiry_from" value="<?php echo esc_attr( $date_from ); ?>">
				<input type="hidden" name="inquiry_to" value="<?php echo esc_attr( $date_to ); ?>">
				<input type="hidden" name="inquiry_search" value="<?php echo esc_attr( $search ); ?>">
				<button class="advit-portal-button" type="submit"><?php esc_html_e( 'Export filtered inquiries CSV', 'advit-ems' ); ?></button>
			</form>

			<div class="advit-portal-table-wrap advit-management-table-wrap" id="advit-reception-lead-list">
				<table class="advit-portal-table advit-management-table">
					<thead><tr><th><?php esc_html_e( 'Date / student / source', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Contact', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Course / mode', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Pipeline stage / remarks', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Daily follow-up notes', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Actions', 'advit-ems' ); ?></th></tr></thead>
					<tbody>
						<?php if ( empty( $rows ) ) : ?><tr><td colspan="6"><?php esc_html_e( 'No inquiries match this date range.', 'advit-ems' ); ?></td></tr><?php else : ?>
							<?php foreach ( $rows as $row ) : ?>
								<?php $followups = $followups_by_inquiry[ (int) $row->id ] ?? array(); ?>
								<?php
								$assignee = (int) $row->assigned_to > 0 ? get_user_by( 'id', (int) $row->assigned_to ) : null;
								$can_manage_assignment = $super_admin || ( (int) $row->assigned_to === get_current_user_id() ) || 0 === (int) $row->assigned_to;
								?>
								<tr>
									<td><strong><?php echo esc_html( $row->full_name ); ?></strong><br><span><?php echo esc_html( wp_date( get_option( 'date_format' ), strtotime( $row->inquiry_date ) ) ); ?></span><br><small class="advit-lead-source"><?php echo esc_html( $sources[ $row->source ] ?? $sources['other'] ); ?></small><br><small><?php echo $assignee ? esc_html( sprintf( __( 'Assigned to %s', 'advit-ems' ), $assignee->display_name ) ) : esc_html__( 'Shared / unassigned', 'advit-ems' ); ?></small><br><small class="advit-lead-updated"><?php echo esc_html( sprintf( __( 'Updated %s', 'advit-ems' ), wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), strtotime( (string) $row->updated_at ), wp_timezone() ) ) ); ?></small></td>
									<td><a href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', $row->phone ) ); ?>"><?php echo esc_html( $row->phone ); ?></a><?php if ( '' !== $row->email ) : ?><br><a href="mailto:<?php echo esc_attr( $row->email ); ?>"><?php echo esc_html( $row->email ); ?></a><?php endif; ?><?php if ( '' !== $row->contact_time ) : ?><br><small><?php echo esc_html( $row->contact_time ); ?></small><?php endif; ?></td>
									<td><?php echo esc_html( $row->course_interest ?: '—' ); ?><br><small><?php echo esc_html( self::mode_label( $row->class_mode ) ); ?></small></td>
									<td><span class="advit-management-badge is-<?php echo esc_attr( sanitize_html_class( $row->status ) ); ?>"><?php echo esc_html( $statuses[ $row->status ] ?? $statuses['new'] ); ?></span><?php if ( '' !== trim( (string) $row->remarks ) ) : ?><p><?php echo esc_html( $row->remarks ); ?></p><?php endif; ?></td>
									<td>
										<details class="advit-followup-details"><summary><?php echo esc_html( sprintf( _n( '%d daily note', '%d daily notes', count( $followups ), 'advit-ems' ), count( $followups ) ) ); ?></summary>
											<?php if ( $followups ) : ?><ul><?php foreach ( $followups as $followup ) : ?><li><strong><?php echo esc_html( wp_date( get_option( 'date_format' ), strtotime( $followup->followup_date ) ) ); ?></strong><br><?php echo nl2br( esc_html( $followup->note ) ); ?></li><?php endforeach; ?></ul><?php else : ?><p><?php esc_html_e( 'No follow-up notes yet.', 'advit-ems' ); ?></p><?php endif; ?>
											<?php if ( ! $view_archived ) : ?><form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="advit-followup-form"><?php wp_nonce_field( 'advit_reception_inquiry_followup' ); ?><input type="hidden" name="action" value="advit_reception_inquiry_followup"><input type="hidden" name="inquiry_id" value="<?php echo esc_attr( (string) $row->id ); ?>"><label><?php esc_html_e( 'Contact date', 'advit-ems' ); ?><input type="date" name="followup_date" value="<?php echo esc_attr( current_time( 'Y-m-d' ) ); ?>" required></label><label><?php esc_html_e( 'What did the student say?', 'advit-ems' ); ?><textarea name="note" rows="2" maxlength="2000" placeholder="<?php esc_attr_e( 'Record the conversation and next step', 'advit-ems' ); ?>" required></textarea></label><button class="advit-portal-button" type="submit"><?php esc_html_e( 'Add daily note', 'advit-ems' ); ?></button></form><?php endif; ?>
										</details>
										<?php if ( ! $view_archived ) : ?>
											<details class="advit-schedule-followup"><summary><?php esc_html_e( 'Schedule next follow-up', 'advit-ems' ); ?></summary><form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="advit-followup-form"><?php wp_nonce_field( 'advit_reception_followup_schedule' ); ?><input type="hidden" name="action" value="advit_reception_followup_schedule"><input type="hidden" name="inquiry_id" value="<?php echo esc_attr( (string) $row->id ); ?>"><label><?php esc_html_e( 'Date', 'advit-ems' ); ?><input type="date" name="due_date" min="<?php echo esc_attr( current_time( 'Y-m-d' ) ); ?>" value="<?php echo esc_attr( current_time( 'Y-m-d' ) ); ?>" required></label><label><?php esc_html_e( 'Time (optional)', 'advit-ems' ); ?><input type="time" name="due_time"></label><label><?php esc_html_e( 'Follow-up type', 'advit-ems' ); ?><select name="task_type"><?php foreach ( $task_types as $type => $label ) : ?><option value="<?php echo esc_attr( $type ); ?>"><?php echo esc_html( $label ); ?></option><?php endforeach; ?></select></label><label><?php esc_html_e( 'Reminder / task note', 'advit-ems' ); ?><textarea name="task_note" rows="2" maxlength="500"></textarea></label><button class="advit-portal-button" type="submit"><?php esc_html_e( 'Add to follow-up schedule', 'advit-ems' ); ?></button></form></details>
										<?php endif; ?>
									</td>
									<td class="advit-management-row-actions">
										<?php if ( $view_archived ) : ?>
											<?php if ( $super_admin ) : ?><form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><?php wp_nonce_field( 'advit_reception_inquiry_restore_' . (int) $row->id ); ?><input type="hidden" name="action" value="advit_reception_inquiry_restore"><input type="hidden" name="inquiry_id" value="<?php echo esc_attr( (string) $row->id ); ?>"><button class="advit-management-link" type="submit"><?php esc_html_e( 'Restore', 'advit-ems' ); ?></button></form><form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('<?php echo esc_js( __( 'Permanently delete this inquiry and all of its daily notes and scheduled follow-ups? This cannot be undone.', 'advit-ems' ) ); ?>');"><?php wp_nonce_field( 'advit_reception_inquiry_delete_' . (int) $row->id ); ?><input type="hidden" name="action" value="advit_reception_inquiry_delete"><input type="hidden" name="inquiry_id" value="<?php echo esc_attr( (string) $row->id ); ?>"><button class="advit-management-link is-danger" type="submit"><?php esc_html_e( 'Delete permanently', 'advit-ems' ); ?></button></form><?php endif; ?>
										<?php else : ?>
											<?php if ( 0 === (int) $row->assigned_to ) : ?>
												<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><?php wp_nonce_field( 'advit_reception_inquiry_claim' ); ?><input type="hidden" name="action" value="advit_reception_inquiry_claim"><input type="hidden" name="inquiry_id" value="<?php echo esc_attr( (string) $row->id ); ?>"><button class="advit-management-link" type="submit"><?php esc_html_e( 'Claim inquiry', 'advit-ems' ); ?></button></form>
											<?php endif; ?>
											<?php if ( $can_manage_assignment && ! empty( $reception_users ) ) : ?>
												<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
													<?php wp_nonce_field( 'advit_reception_inquiry_assign' ); ?>
													<input type="hidden" name="action" value="advit_reception_inquiry_assign">
													<input type="hidden" name="inquiry_id" value="<?php echo esc_attr( (string) $row->id ); ?>">
													<label><?php esc_html_e( 'Assign to', 'advit-ems' ); ?>
														<select name="assigned_to">
															<?php foreach ( $reception_users as $reception_user ) : ?>
																<option value="<?php echo esc_attr( (string) $reception_user->ID ); ?>" <?php selected( (int) $row->assigned_to, (int) $reception_user->ID ); ?>><?php echo esc_html( $reception_user->display_name ); ?></option>
															<?php endforeach; ?>
														</select>
													</label>
													<button class="advit-management-link" type="submit"><?php esc_html_e( 'Reassign', 'advit-ems' ); ?></button>
												</form>
											<?php endif; ?>
											<a class="advit-management-link" href="<?php echo esc_url( add_query_arg( 'advit_inquiry_edit', (int) $row->id ) ); ?>#advit-dashboard-inquiries"><?php esc_html_e( 'Edit', 'advit-ems' ); ?></a>
											<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('<?php echo esc_js( __( 'Archive this inquiry? It can be restored by Super Admin.', 'advit-ems' ) ); ?>');"><?php wp_nonce_field( 'advit_reception_inquiry_archive_' . (int) $row->id ); ?><input type="hidden" name="action" value="advit_reception_inquiry_archive"><input type="hidden" name="inquiry_id" value="<?php echo esc_attr( (string) $row->id ); ?>"><button class="advit-management-link is-danger" type="submit"><?php esc_html_e( 'Archive', 'advit-ems' ); ?></button></form>
										<?php endif; ?>
									</td>
								</tr>
							<?php endforeach; ?>
						<?php endif; ?>
					</tbody>
				</table>
			</div>
		</section>
		<?php
	}

	private static function get_crm_summary(): array {
		global $wpdb;
		$visibility_where = '';
		$visibility_params = array();
		if ( ! self::is_super_admin() && function_exists( 'get_current_user_id' ) ) {
			$visibility_where = ' AND (assigned_to = 0 OR assigned_to = %d)';
			$visibility_params[] = get_current_user_id();
		}
		$totals = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT COUNT(*) AS total,
					SUM(CASE WHEN inquiry_date >= %s THEN 1 ELSE 0 END) AS new_this_month
				FROM {$wpdb->prefix}advit_reception_inquiries WHERE archived = 0" . $visibility_where,
				...array_merge( array( current_time( 'Y-m-01' ) ), $visibility_params )
			)
		);
		$stages = $wpdb->get_results(
			$visibility_params
				? $wpdb->prepare( "SELECT status, COUNT(*) AS total FROM {$wpdb->prefix}advit_reception_inquiries WHERE archived = 0" . $visibility_where . " GROUP BY status", ...$visibility_params )
				: "SELECT status, COUNT(*) AS total FROM {$wpdb->prefix}advit_reception_inquiries WHERE archived = 0 GROUP BY status"
		);
		$sources = $wpdb->get_results(
			$visibility_params
				? $wpdb->prepare( "SELECT source, COUNT(*) AS total FROM {$wpdb->prefix}advit_reception_inquiries WHERE archived = 0" . $visibility_where . " GROUP BY source ORDER BY total DESC, source ASC", ...$visibility_params )
				: "SELECT source, COUNT(*) AS total FROM {$wpdb->prefix}advit_reception_inquiries WHERE archived = 0 GROUP BY source ORDER BY total DESC, source ASC"
		);
		$overdue = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$wpdb->prefix}advit_reception_followup_tasks t INNER JOIN {$wpdb->prefix}advit_reception_inquiries i ON i.id = t.inquiry_id WHERE i.archived = 0 AND t.status = 'pending' AND t.due_date < %s" . $visibility_where,
				...array_merge( array( current_time( 'Y-m-d' ) ), $visibility_params )
			)
		);
		if ( ! $totals || ! is_array( $stages ) || ! is_array( $sources ) || null === $overdue ) {
			wp_die( esc_html__( 'The reception CRM summary could not be loaded. Please refresh or contact the site administrator.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		$stage_counts = array_fill_keys( array( 'new', 'contacted', 'application_submitted', 'interview', 'enrolled', 'closed' ), 0 );
		foreach ( $stages as $stage ) {
			if ( isset( $stage_counts[ $stage->status ] ) ) {
				$stage_counts[ $stage->status ] = (int) $stage->total;
			}
		}
		return array(
			'total' => (int) $totals->total,
			'new_this_month' => (int) $totals->new_this_month,
			'overdue' => (int) $overdue,
			'stages' => $stage_counts,
			'sources' => $sources,
		);
	}

	private static function get_scheduled_tasks(): array {
		global $wpdb;
		$visibility = '';
		$params = array( 8 );
		if ( ! self::is_super_admin() && function_exists( 'get_current_user_id' ) ) {
			$visibility = ' AND (i.assigned_to = 0 OR i.assigned_to = %d)';
			$params = array( get_current_user_id(), 8 );
		}
		$tasks = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT t.id, t.inquiry_id, t.due_date, t.due_time, t.task_type, t.note, i.full_name, i.phone, i.course_interest
				FROM {$wpdb->prefix}advit_reception_followup_tasks t
				INNER JOIN {$wpdb->prefix}advit_reception_inquiries i ON i.id = t.inquiry_id
				WHERE t.status = 'pending' AND i.archived = 0" . $visibility . "
				ORDER BY t.due_date ASC, t.due_time ASC, t.id ASC LIMIT %d",
				...$params
			)
		);
		if ( ! is_array( $tasks ) ) {
			wp_die( esc_html__( 'Scheduled follow-ups could not be loaded. Please refresh or contact the site administrator.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		return $tasks;
	}

	/**
	 * Load every active-lead follow-up task in the selected date range.
	 *
	 * @param string $date_from Inclusive start date.
	 * @param string $date_to   Inclusive end date.
	 * @return array
	 */
	private static function get_followup_report_tasks( string $date_from, string $date_to ): array {
		global $wpdb;
		$visibility = '';
		$params = array( $date_from, $date_to );
		if ( ! self::is_super_admin() && function_exists( 'get_current_user_id' ) ) {
			$visibility = ' AND (i.assigned_to = 0 OR i.assigned_to = %d)';
			$params = array( $date_from, $date_to, get_current_user_id() );
		}
		$tasks = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT t.id, t.inquiry_id, t.due_date, t.due_time, t.task_type, t.note, t.status, t.completed_at,
					i.full_name, i.phone, i.course_interest
				FROM {$wpdb->prefix}advit_reception_followup_tasks t
				INNER JOIN {$wpdb->prefix}advit_reception_inquiries i ON i.id = t.inquiry_id
				WHERE i.archived = 0 AND t.status IN ('pending','completed') AND t.due_date BETWEEN %s AND %s" . $visibility . "
				ORDER BY t.due_date ASC, t.due_time ASC, i.full_name ASC, t.id ASC",
				...$params
			)
		);
		if ( ! is_array( $tasks ) ) {
			error_log( 'ADVIT follow-up report query failed: ' . $wpdb->last_error );
			wp_die( esc_html__( 'The follow-up report could not be loaded. Please refresh or contact the site administrator.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}

		return $tasks;
	}

	/**
	 * Render date-filtered follow-up records with spreadsheet and print options.
	 *
	 * @param array  $tasks     Follow-up tasks.
	 * @param string $date_from Inclusive start date.
	 * @param string $date_to   Inclusive end date.
	 * @param array  $task_types Follow-up type labels.
	 * @return void
	 */
	private static function render_followup_report( array $tasks, string $date_from, string $date_to, array $task_types ): void {
		?>
		<section class="advit-crm-card advit-crm-followup-report" id="advit-crm-followup-report" aria-labelledby="advit-crm-followup-report-title">
			<div class="advit-crm-card-heading">
				<div><span class="advit-crm-kicker"><?php esc_html_e( 'FOLLOW-UP RECORDS', 'advit-ems' ); ?></span><h3 id="advit-crm-followup-report-title"><?php esc_html_e( 'Follow-up schedule report', 'advit-ems' ); ?></h3></div>
				<span><?php echo esc_html( sprintf( _n( '%d record', '%d records', count( $tasks ), 'advit-ems' ), count( $tasks ) ) ); ?></span>
			</div>
			<p><?php esc_html_e( 'Choose any date range for a daily, weekly, monthly or custom report. Download CSV to open in Excel, or print and choose Save as PDF.', 'advit-ems' ); ?></p>
			<form class="advit-portal-form advit-management-filter no-print" method="get" action="<?php echo esc_url( remove_query_arg( array( 'advit_followup_from', 'advit_followup_to' ) ) ); ?>">
				<label><?php esc_html_e( 'From date', 'advit-ems' ); ?><input type="date" name="advit_followup_from" value="<?php echo esc_attr( $date_from ); ?>" required></label>
				<label><?php esc_html_e( 'To date', 'advit-ems' ); ?><input type="date" name="advit_followup_to" value="<?php echo esc_attr( $date_to ); ?>" required></label>
				<button class="advit-portal-button" type="submit"><?php esc_html_e( 'Filter follow-ups', 'advit-ems' ); ?></button>
			</form>
			<div class="advit-management-actions no-print">
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<?php wp_nonce_field( 'advit_reception_followup_export' ); ?>
					<input type="hidden" name="action" value="advit_reception_followup_export">
					<input type="hidden" name="followup_from" value="<?php echo esc_attr( $date_from ); ?>">
					<input type="hidden" name="followup_to" value="<?php echo esc_attr( $date_to ); ?>">
					<button class="advit-portal-button" type="submit"><?php esc_html_e( 'Download Excel CSV', 'advit-ems' ); ?></button>
				</form>
				<button class="advit-portal-button" type="button" data-advit-print="followups"><?php esc_html_e( 'Print / Save PDF', 'advit-ems' ); ?></button>
			</div>
			<p class="advit-crm-report-range"><?php echo esc_html( sprintf( __( 'Report dates: %1$s to %2$s', 'advit-ems' ), $date_from, $date_to ) ); ?></p>
			<div class="advit-portal-table-wrap advit-management-table-wrap">
				<table class="advit-portal-table advit-management-table">
					<thead><tr><th><?php esc_html_e( 'Due date', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Time', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Student', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Phone', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Course', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Follow-up type', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Task note', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Status', 'advit-ems' ); ?></th></tr></thead>
					<tbody>
						<?php if ( empty( $tasks ) ) : ?>
							<tr><td colspan="8"><?php esc_html_e( 'No follow-ups are scheduled in this date range.', 'advit-ems' ); ?></td></tr>
						<?php else : ?>
							<?php foreach ( $tasks as $task ) : ?>
								<?php $task_status = 'completed' === $task->status ? __( 'Completed', 'advit-ems' ) : __( 'Pending', 'advit-ems' ); ?>
								<tr>
									<td><?php echo esc_html( $task->due_date ); ?></td>
									<td><?php echo esc_html( ! empty( $task->due_time ) && '00:00:00' !== $task->due_time ? wp_date( get_option( 'time_format' ), strtotime( $task->due_time ) ) : __( 'Any time', 'advit-ems' ) ); ?></td>
									<td><strong><?php echo esc_html( $task->full_name ); ?></strong></td>
									<td><?php echo esc_html( $task->phone ); ?></td>
									<td><?php echo esc_html( $task->course_interest ?: '—' ); ?></td>
									<td><?php echo esc_html( $task_types[ $task->task_type ] ?? $task_types['other'] ); ?></td>
									<td><?php echo esc_html( $task->note ?: '—' ); ?></td>
									<td><?php echo esc_html( $task_status ); ?></td>
								</tr>
							<?php endforeach; ?>
						<?php endif; ?>
					</tbody>
				</table>
			</div>
		</section>
		<?php
	}

	/**
	 * Download the filtered follow-up report as an Excel-compatible CSV.
	 *
	 * @return void
	 */
	public static function handle_export_followups(): void {
		self::require_editor();
		check_admin_referer( 'advit_reception_followup_export' );

		$date_from = self::post_date( 'followup_from' );
		$date_to = self::post_date( 'followup_to' );
		$date_range = self::normalize_followup_report_range( $date_from, $date_to );
		if ( ! $date_range ) {
			wp_die( esc_html__( 'Choose valid follow-up report dates with the start date on or before the end date.', 'advit-ems' ), '', array( 'response' => 400 ) );
		}
		$tasks = self::get_followup_report_tasks( $date_range[0], $date_range[1] );
		$output = fopen( 'php://output', 'w' );
		if ( false === $output ) {
			error_log( 'ADVIT follow-up CSV export could not open the output stream.' );
			wp_die( esc_html__( 'The follow-up CSV could not be downloaded. Please try again.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}

		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="advit-follow-ups-' . $date_range[0] . '-to-' . $date_range[1] . '.csv"' );
		header( 'X-Content-Type-Options: nosniff' );
		echo "\xEF\xBB\xBF";
		self::write_followup_csv( $output, $tasks );
		fclose( $output );
		exit;
	}

	/**
	 * Write report rows in an Excel-compatible CSV format.
	 *
	 * @param resource $output Open output stream.
	 * @param array    $tasks  Follow-up tasks.
	 * @return void
	 */
	private static function write_followup_csv( $output, array $tasks ): void {
		fputcsv( $output, array( 'Due date', 'Time', 'Student', 'Phone', 'Course', 'Follow-up type', 'Task note', 'Status' ) );
		$task_types = array(
			'call' => __( 'Follow-up call', 'advit-ems' ),
			'message' => __( 'Send a message', 'advit-ems' ),
			'documents' => __( 'Collect documents', 'advit-ems' ),
			'meeting' => __( 'Schedule a meeting', 'advit-ems' ),
			'other' => __( 'Other', 'advit-ems' ),
		);
		foreach ( $tasks as $task ) {
			$task_status = 'completed' === $task->status ? __( 'Completed', 'advit-ems' ) : __( 'Pending', 'advit-ems' );
			fputcsv(
				$output,
				array(
					self::csv_safe_value( (string) $task->due_date ),
					self::csv_safe_value( ! empty( $task->due_time ) && '00:00:00' !== $task->due_time ? substr( (string) $task->due_time, 0, 5 ) : __( 'Any time', 'advit-ems' ) ),
					self::csv_safe_value( (string) $task->full_name ),
					self::csv_safe_value( (string) $task->phone ),
					self::csv_safe_value( (string) $task->course_interest ),
					self::csv_safe_value( (string) ( $task_types[ $task->task_type ] ?? $task_types['other'] ) ),
					self::csv_safe_value( (string) $task->note ),
					self::csv_safe_value( $task_status ),
				)
			);
		}
	}

	/**
	 * Normalize an optional report date range, defaulting to today.
	 *
	 * @param string $date_from Requested start date.
	 * @param string $date_to   Requested end date.
	 * @return array{0:string,1:string}|null
	 */
	private static function normalize_followup_report_range( string $date_from, string $date_to ): ?array {
		if ( '' === $date_from && '' === $date_to ) {
			$date_from = current_time( 'Y-m-d' );
			$date_to = $date_from;
		} elseif ( '' === $date_from ) {
			$date_from = $date_to;
		} elseif ( '' === $date_to ) {
			$date_to = $date_from;
		}

		if ( ! self::valid_date( $date_from ) || ! self::valid_date( $date_to ) || $date_from > $date_to ) {
			return null;
		}

		return array( $date_from, $date_to );
	}

	/**
	 * Neutralize spreadsheet formulas in exported values.
	 *
	 * @param string $value Cell value.
	 * @return string
	 */
	private static function csv_safe_value( string $value ): string {
		return preg_match( '/^[\s\x00-\x1F]*[=+\-@]/', $value ) ? "'" . $value : $value;
	}

	private static function render_crm_overview( array $crm, array $tasks, array $statuses, array $task_types ): void {
		$total = max( 1, (int) $crm['total'] );
		$application_count = (int) $crm['stages']['application_submitted'] + (int) $crm['stages']['interview'];
		?>
		<div class="advit-crm-overview" aria-label="<?php esc_attr_e( 'Admission CRM overview', 'advit-ems' ); ?>">
			<div class="advit-crm-kpis">
				<article><span class="advit-crm-kpi-icon is-blue" aria-hidden="true">▣</span><span><small><?php esc_html_e( 'Active leads', 'advit-ems' ); ?></small><strong data-advit-live-kpi="total"><?php echo esc_html( number_format_i18n( $crm['total'] ) ); ?></strong></span></article>
				<article><span class="advit-crm-kpi-icon is-orange" aria-hidden="true">↗</span><span><small><?php esc_html_e( 'Added this month', 'advit-ems' ); ?></small><strong data-advit-live-kpi="month"><?php echo esc_html( number_format_i18n( $crm['new_this_month'] ) ); ?></strong></span></article>
				<article><span class="advit-crm-kpi-icon is-gold" aria-hidden="true">▤</span><span><small><?php esc_html_e( 'Applications in progress', 'advit-ems' ); ?></small><strong data-advit-live-kpi="applications"><?php echo esc_html( number_format_i18n( $application_count ) ); ?></strong></span></article>
				<article><span class="advit-crm-kpi-icon is-red" aria-hidden="true">◷</span><span><small><?php esc_html_e( 'Overdue follow-ups', 'advit-ems' ); ?></small><strong data-advit-live-kpi="overdue"><?php echo esc_html( number_format_i18n( $crm['overdue'] ) ); ?></strong></span></article>
			</div>

			<div class="advit-crm-visuals">
				<section class="advit-crm-card advit-crm-pipeline" aria-labelledby="advit-crm-pipeline-title">
					<div class="advit-crm-card-heading"><div><span class="advit-crm-kicker"><?php esc_html_e( 'APPLICATION TRACKING', 'advit-ems' ); ?></span><h3 id="advit-crm-pipeline-title"><?php esc_html_e( 'Admissions pipeline', 'advit-ems' ); ?></h3></div><span><?php echo esc_html( number_format_i18n( $crm['total'] ) ); ?> <?php esc_html_e( 'leads', 'advit-ems' ); ?></span></div>
					<div class="advit-crm-stage-list">
						<?php foreach ( $statuses as $stage => $label ) : ?>
							<?php $count = (int) $crm['stages'][ $stage ]; $percentage = (int) round( $count / $total * 100 ); ?>
							<div class="advit-crm-stage">
								<div><span><?php echo esc_html( $label ); ?></span><strong><?php echo esc_html( number_format_i18n( $count ) ); ?></strong></div>
								<div class="advit-crm-stage-track" role="progressbar" aria-valuenow="<?php echo esc_attr( (string) $percentage ); ?>" aria-valuemin="0" aria-valuemax="100" aria-label="<?php echo esc_attr( sprintf( __( '%1$s: %2$d leads', 'advit-ems' ), $label, $count ) ); ?>"><span style="width:<?php echo esc_attr( (string) $percentage ); ?>%"></span></div>
							</div>
						<?php endforeach; ?>
					</div>
				</section>

				<section class="advit-crm-card advit-crm-followups" aria-labelledby="advit-crm-followups-title">
					<div class="advit-crm-card-heading"><div><span class="advit-crm-kicker"><?php esc_html_e( 'STAY ON TRACK', 'advit-ems' ); ?></span><h3 id="advit-crm-followups-title"><?php esc_html_e( 'Follow-up schedule', 'advit-ems' ); ?></h3></div><span><?php echo esc_html( number_format_i18n( count( $tasks ) ) ); ?> <?php esc_html_e( 'next', 'advit-ems' ); ?></span></div>
					<?php if ( empty( $tasks ) ) : ?>
						<div class="advit-crm-empty"><span aria-hidden="true">✓</span><p><?php esc_html_e( 'No pending follow-ups. Schedule the next contact from a lead record below.', 'advit-ems' ); ?></p></div>
					<?php else : ?>
						<ul class="advit-crm-task-list">
							<?php foreach ( $tasks as $task ) : ?>
								<?php $is_overdue = $task->due_date < current_time( 'Y-m-d' ); ?>
								<li class="<?php echo $is_overdue ? 'is-overdue' : ''; ?>">
									<span class="advit-crm-task-date"><strong><?php echo esc_html( wp_date( 'M j', strtotime( $task->due_date ) ) ); ?></strong><small><?php echo esc_html( $task->due_time && '00:00:00' !== $task->due_time ? wp_date( get_option( 'time_format' ), strtotime( $task->due_time ) ) : ( $is_overdue ? __( 'Overdue', 'advit-ems' ) : __( 'Any time', 'advit-ems' ) ) ); ?></small></span>
									<span class="advit-crm-task-content"><strong><?php echo esc_html( $task->full_name ); ?></strong><small><?php echo esc_html( $task_types[ $task->task_type ] ?? $task_types['other'] ); ?><?php if ( '' !== (string) $task->note ) : ?> · <?php echo esc_html( $task->note ); ?><?php endif; ?></small><a href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', $task->phone ) ); ?>"><?php echo esc_html( $task->phone ); ?></a></span>
									<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><?php wp_nonce_field( 'advit_reception_followup_complete_' . (int) $task->id ); ?><input type="hidden" name="action" value="advit_reception_followup_complete"><input type="hidden" name="task_id" value="<?php echo esc_attr( (string) $task->id ); ?>"><button type="submit" class="advit-crm-complete" aria-label="<?php echo esc_attr( sprintf( __( 'Mark follow-up for %s complete', 'advit-ems' ), $task->full_name ) ); ?>">✓</button></form>
								</li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
				</section>
			</div>

			<section class="advit-crm-card advit-crm-sources" aria-labelledby="advit-crm-sources-title">
				<div class="advit-crm-card-heading"><div><span class="advit-crm-kicker"><?php esc_html_e( 'LEAD MANAGEMENT', 'advit-ems' ); ?></span><h3 id="advit-crm-sources-title"><?php esc_html_e( 'Where leads come from', 'advit-ems' ); ?></h3></div><a href="#advit-reception-lead-list"><?php esc_html_e( 'Manage leads', 'advit-ems' ); ?> ↓</a></div>
				<?php if ( empty( $crm['sources'] ) ) : ?>
					<p><?php esc_html_e( 'Lead sources will appear here as inquiries are added.', 'advit-ems' ); ?></p>
				<?php else : ?>
					<div class="advit-crm-source-grid">
						<?php foreach ( $crm['sources'] as $source ) : ?>
							<?php $source_label = array( 'website' => __( 'Website', 'advit-ems' ), 'referral' => __( 'Referral', 'advit-ems' ), 'event' => __( 'Online event', 'advit-ems' ), 'walk_in' => __( 'Walk-in', 'advit-ems' ), 'phone' => __( 'Phone call', 'advit-ems' ), 'other' => __( 'Other', 'advit-ems' ) ); ?>
							<div><span><?php echo esc_html( $source_label[ $source->source ] ?? $source_label['other'] ); ?></span><strong><?php echo esc_html( number_format_i18n( (int) $source->total ) ); ?></strong></div>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			</section>
		</div>
		<?php
	}

	public static function handle_save(): void {
		self::require_editor();
		check_admin_referer( 'advit_reception_inquiry_save' );
		global $wpdb;
		$id = isset( $_POST['inquiry_id'] ) ? absint( $_POST['inquiry_id'] ) : 0;
		$name = self::post_text( 'full_name', 160 );
		$source = isset( $_POST['source'] ) && is_string( $_POST['source'] ) ? sanitize_key( wp_unslash( $_POST['source'] ) ) : 'other';
		$phone = mb_substr( preg_replace( '/[^0-9+\-\s()]/', '', self::post_text( 'phone', 40 ) ), 0, 40 );
		$email = isset( $_POST['email'] ) && is_string( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
		$date = self::post_text( 'inquiry_date', 10 );
		$contact_time = self::post_text( 'contact_time', 80 );
		$course = self::post_text( 'course_interest', 120 );
		$mode = isset( $_POST['class_mode'] ) && is_string( $_POST['class_mode'] ) ? sanitize_key( wp_unslash( $_POST['class_mode'] ) ) : '';
		$status = isset( $_POST['status'] ) && is_string( $_POST['status'] ) ? sanitize_key( wp_unslash( $_POST['status'] ) ) : '';
		$remarks = isset( $_POST['remarks'] ) && is_string( $_POST['remarks'] ) ? mb_substr( sanitize_textarea_field( wp_unslash( $_POST['remarks'] ) ), 0, 2000 ) : '';
		if ( '' === $name || ! preg_match( '/\d/', $phone ) || ! self::valid_date( $date ) || ( '' !== $email && ! is_email( $email ) ) || ! in_array( $source, array( 'website', 'referral', 'event', 'walk_in', 'phone', 'other' ), true ) || ! in_array( $mode, array( '', 'in_person', 'online', 'hybrid' ), true ) || ! in_array( $status, array( 'new', 'contacted', 'application_submitted', 'interview', 'enrolled', 'closed' ), true ) ) {
			wp_die( esc_html__( 'Check the inquiry name, phone, email, date, class mode and status, then try again.', 'advit-ems' ), '', array( 'response' => 400 ) );
		}
		$now = current_time( 'mysql' );
		$data = array(
			'full_name' => $name,
			'source' => $source,
			'phone' => $phone,
			'email' => $email,
			'contact_time' => $contact_time,
			'course_interest' => $course,
			'class_mode' => $mode,
			'remarks' => $remarks,
			'inquiry_date' => $date,
			'status' => $status,
			'updated_by' => get_current_user_id(),
			'updated_at' => $now,
		);
		if ( $id > 0 ) {
			$exists = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$wpdb->prefix}advit_reception_inquiries WHERE id = %d AND archived = 0", $id ) );
			if ( ! $exists ) {
				wp_die( esc_html__( 'This inquiry is no longer available for editing.', 'advit-ems' ), '', array( 'response' => 404 ) );
			}
			$record = $wpdb->get_row( $wpdb->prepare( "SELECT assigned_to, created_by FROM {$wpdb->prefix}advit_reception_inquiries WHERE id = %d", $id ) );
			$user_id = get_current_user_id();
			if ( ! self::is_super_admin() && $record && (int) $record->assigned_to !== $user_id && 0 !== (int) $record->assigned_to ) {
				wp_die( esc_html__( 'Only the assigned receptionist or a Super Admin can edit this inquiry.', 'advit-ems' ), '', array( 'response' => 403 ) );
			}
			$result = $wpdb->update( $wpdb->prefix . 'advit_reception_inquiries', $data, array( 'id' => $id ), array( '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%s' ), array( '%d' ) );
			$record_id = $id;
		} else {
			$data['created_by'] = get_current_user_id();
			$data['assigned_to'] = get_current_user_id();
			$data['created_at'] = $now;
			$result = $wpdb->insert( $wpdb->prefix . 'advit_reception_inquiries', $data );
			$record_id = (int) $wpdb->insert_id;
		}
		if ( false === $result ) {
			wp_die( esc_html__( 'The inquiry could not be saved. Please try again.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		advit_audit( $id ? 'reception_inquiry_updated' : 'reception_inquiry_created', 'inquiries', $record_id, array( 'status' => $status, 'inquiry_date' => $date ) );
		if ( 0 === $id ) {
			$notified = Advit_Reception_Workspace::notify_super_admins_new_inquiry( $name, $course );
			self::redirect( $notified ? 'created' : 'notification_failed' );
		}
		self::redirect( 'saved' );
	}

	public static function handle_claim(): void {
		self::require_editor();
		check_admin_referer( 'advit_reception_inquiry_claim' );
		global $wpdb;
		$id = isset( $_POST['inquiry_id'] ) ? absint( $_POST['inquiry_id'] ) : 0;
		if ( $id < 1 ) {
			wp_die( esc_html__( 'Invalid inquiry.', 'advit-ems' ), '', array( 'response' => 400 ) );
		}
		$updated = $wpdb->update(
			$wpdb->prefix . 'advit_reception_inquiries',
			array( 'assigned_to' => get_current_user_id(), 'updated_by' => get_current_user_id(), 'updated_at' => current_time( 'mysql' ) ),
			array( 'id' => $id, 'assigned_to' => 0, 'archived' => 0 ),
			array( '%d', '%d', '%s' ),
			array( '%d', '%d', '%d' )
		);
		if ( false === $updated ) {
			wp_die( esc_html__( 'The inquiry could not be claimed. Please try again.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		if ( 1 === $updated ) {
			advit_audit( 'reception_inquiry_claimed', 'inquiries', $id, array( 'assigned_to' => get_current_user_id() ) );
		}
		self::redirect( 'claimed' );
	}

	public static function handle_assign(): void {
		self::require_editor();
		check_admin_referer( 'advit_reception_inquiry_assign' );
		global $wpdb;
		$id = isset( $_POST['inquiry_id'] ) ? absint( $_POST['inquiry_id'] ) : 0;
		$assignee = isset( $_POST['assigned_to'] ) ? absint( $_POST['assigned_to'] ) : 0;
		if ( $id < 1 || $assignee < 1 ) {
			wp_die( esc_html__( 'Choose a valid receptionist and inquiry.', 'advit-ems' ), '', array( 'response' => 400 ) );
		}
		$record = $wpdb->get_row( $wpdb->prepare( "SELECT assigned_to FROM {$wpdb->prefix}advit_reception_inquiries WHERE id = %d AND archived = 0", $id ) );
		if ( ! $record ) {
			wp_die( esc_html__( 'This inquiry is no longer available.', 'advit-ems' ), '', array( 'response' => 404 ) );
		}
		$current_user = get_current_user_id();
		if ( ! self::is_super_admin() && (int) $record->assigned_to !== $current_user ) {
			wp_die( esc_html__( 'Only the assigned receptionist or a Super Admin can reassign this inquiry.', 'advit-ems' ), '', array( 'response' => 403 ) );
		}
		$user = get_user_by( 'id', $assignee );
		if ( ! $user || ! in_array( 'advit_receptionist', (array) $user->roles, true ) ) {
			wp_die( esc_html__( 'The selected user is not a Reception account.', 'advit-ems' ), '', array( 'response' => 400 ) );
		}
		$updated = $wpdb->update(
			$wpdb->prefix . 'advit_reception_inquiries',
			array( 'assigned_to' => $assignee, 'updated_by' => $current_user, 'updated_at' => current_time( 'mysql' ) ),
			array( 'id' => $id ),
			array( '%d', '%d', '%s' ),
			array( '%d' )
		);
		if ( false === $updated ) {
			wp_die( esc_html__( 'The inquiry could not be reassigned. Please try again.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		advit_audit( 'reception_inquiry_assigned', 'inquiries', $id, array( 'previous_assignee' => (int) $record->assigned_to, 'assigned_to' => $assignee ) );
		self::redirect( 'assigned' );
	}

	public static function handle_export_inquiries(): void {
		self::require_editor();
		check_admin_referer( 'advit_reception_inquiry_export' );
		global $wpdb;

		$scope = isset( $_POST['inquiry_scope'] ) && is_string( $_POST['inquiry_scope'] ) ? sanitize_key( wp_unslash( $_POST['inquiry_scope'] ) ) : 'shared';
		$date_from = self::post_date( 'inquiry_from' );
		$date_to = self::post_date( 'inquiry_to' );
		$search = isset( $_POST['inquiry_search'] ) && is_string( $_POST['inquiry_search'] ) ? sanitize_text_field( wp_unslash( $_POST['inquiry_search'] ) ) : '';
		$where = array( 'archived = %d' );
		$params = array( 0 );
		if ( 'shared' === $scope ) {
			$where[] = 'assigned_to = %d';
			$params[] = 0;
		} elseif ( 'mine' === $scope ) {
			$where[] = 'assigned_to = %d';
			$params[] = get_current_user_id();
		} elseif ( ! self::is_super_admin() ) {
			$where[] = 'assigned_to = %d';
			$params[] = get_current_user_id();
		}
		if ( '' !== $date_from && self::valid_date( $date_from ) ) {
			$where[] = 'inquiry_date >= %s';
			$params[] = $date_from;
		}
		if ( '' !== $date_to && self::valid_date( $date_to ) ) {
			$where[] = 'inquiry_date <= %s';
			$params[] = $date_to;
		}
		if ( '' !== $search ) {
			$where[] = '(full_name LIKE %s OR phone LIKE %s OR email LIKE %s)';
			$like = '%' . $wpdb->esc_like( $search ) . '%';
			array_push( $params, $like, $like, $like );
		}
		$sql = "SELECT * FROM {$wpdb->prefix}advit_reception_inquiries WHERE " . implode( ' AND ', $where ) . ' ORDER BY inquiry_date DESC, id DESC';
		$rows = $wpdb->get_results( $wpdb->prepare( $sql, $params ) );
		if ( ! is_array( $rows ) ) {
			wp_die( esc_html__( 'The inquiry export could not be prepared.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}

		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="advit-inquiries-' . current_time( 'Y-m-d' ) . '.csv"' );
		header( 'X-Content-Type-Options: nosniff' );
		$output = fopen( 'php://output', 'w' );
		if ( false === $output ) {
			wp_die( esc_html__( 'The inquiry CSV could not be downloaded.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		echo "\xEF\xBB\xBF";
		fputcsv( $output, array( 'Inquiry date', 'Student name', 'Phone', 'Email', 'Source', 'Course', 'Class mode', 'Status', 'Assigned to', 'Created by', 'Remarks' ) );
		foreach ( $rows as $row ) {
			$assigned = (int) $row->assigned_to > 0 ? get_user_by( 'id', (int) $row->assigned_to ) : null;
			$creator = (int) $row->created_by > 0 ? get_user_by( 'id', (int) $row->created_by ) : null;
			fputcsv( $output, array(
				$row->inquiry_date,
				$row->full_name,
				$row->phone,
				$row->email,
				$row->source,
				$row->course_interest,
				$row->class_mode,
				$row->status,
				$assigned ? $assigned->display_name : 'Shared / unassigned',
				$creator ? $creator->display_name : 'Website / system',
				$row->remarks,
			) );
		}
		fclose( $output );
		exit;
	}

	public static function handle_followup(): void {
		self::require_editor();
		check_admin_referer( 'advit_reception_inquiry_followup' );
		global $wpdb;
		$id = isset( $_POST['inquiry_id'] ) ? absint( $_POST['inquiry_id'] ) : 0;
		$date = self::post_text( 'followup_date', 10 );
		$note = isset( $_POST['note'] ) && is_string( $_POST['note'] ) ? mb_substr( sanitize_textarea_field( wp_unslash( $_POST['note'] ) ), 0, 2000 ) : '';
		$exists = $id > 0 ? $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$wpdb->prefix}advit_reception_inquiries WHERE id = %d AND archived = 0", $id ) ) : false;
		if ( ! $exists || ! self::valid_date( $date ) || '' === $note ) {
			wp_die( esc_html__( 'Choose an active inquiry and enter a valid follow-up date and note.', 'advit-ems' ), '', array( 'response' => 400 ) );
		}
		$inserted = $wpdb->insert(
			$wpdb->prefix . 'advit_reception_followups',
			array( 'inquiry_id' => $id, 'followup_date' => $date, 'note' => $note, 'created_by' => get_current_user_id(), 'created_at' => current_time( 'mysql' ) ),
			array( '%d', '%s', '%s', '%d', '%s' )
		);
		if ( false === $inserted ) {
			wp_die( esc_html__( 'The follow-up note could not be saved. Please try again.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		$updated = $wpdb->update( $wpdb->prefix . 'advit_reception_inquiries', array( 'updated_by' => get_current_user_id(), 'updated_at' => current_time( 'mysql' ) ), array( 'id' => $id ), array( '%d', '%s' ), array( '%d' ) );
		if ( false === $updated ) {
			wp_die( esc_html__( 'The follow-up was saved, but the inquiry update timestamp could not be refreshed.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		advit_audit( 'reception_inquiry_followup_added', 'inquiries', $id, array( 'followup_date' => $date ) );
		self::redirect( 'followup' );
	}

	public static function handle_schedule_followup(): void {
		self::require_editor();
		check_admin_referer( 'advit_reception_followup_schedule' );
		global $wpdb;
		$inquiry_id = isset( $_POST['inquiry_id'] ) ? absint( $_POST['inquiry_id'] ) : 0;
		$due_date = self::post_text( 'due_date', 10 );
		$due_time = self::post_text( 'due_time', 5 );
		$task_type = isset( $_POST['task_type'] ) && is_string( $_POST['task_type'] ) ? sanitize_key( wp_unslash( $_POST['task_type'] ) ) : '';
		$note = isset( $_POST['task_note'] ) && is_string( $_POST['task_note'] ) ? mb_substr( sanitize_textarea_field( wp_unslash( $_POST['task_note'] ) ), 0, 500 ) : '';
		$exists = $inquiry_id > 0 ? $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$wpdb->prefix}advit_reception_inquiries WHERE id = %d AND archived = 0", $inquiry_id ) ) : false;
		if ( ! $exists || ! self::valid_date( $due_date ) || $due_date < current_time( 'Y-m-d' ) || ( '' !== $due_time && ! preg_match( '/^(?:[01]\d|2[0-3]):[0-5]\d$/', $due_time ) ) || ! in_array( $task_type, array( 'call', 'message', 'documents', 'meeting', 'other' ), true ) ) {
			wp_die( esc_html__( 'Choose an active lead, a valid future date, and a follow-up type.', 'advit-ems' ), '', array( 'response' => 400 ) );
		}
		$now = current_time( 'mysql' );
		$inserted = $wpdb->insert(
			$wpdb->prefix . 'advit_reception_followup_tasks',
			array(
				'inquiry_id' => $inquiry_id,
				'due_date' => $due_date,
				'due_time' => '' === $due_time ? null : $due_time . ':00',
				'task_type' => $task_type,
				'note' => $note,
				'status' => 'pending',
				'created_by' => get_current_user_id(),
				'created_at' => $now,
				'updated_at' => $now,
			),
			array( '%d', '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%s' )
		);
		if ( false === $inserted ) {
			wp_die( esc_html__( 'The follow-up could not be scheduled. Please refresh and try again.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		advit_audit( 'reception_followup_scheduled', 'inquiries', (int) $wpdb->insert_id, array( 'inquiry_id' => $inquiry_id, 'due_date' => $due_date, 'task_type' => $task_type ) );
		self::redirect( 'scheduled' );
	}

	public static function handle_complete_followup(): void {
		self::require_editor();
		$task_id = isset( $_POST['task_id'] ) ? absint( $_POST['task_id'] ) : 0;
		check_admin_referer( 'advit_reception_followup_complete_' . $task_id );
		global $wpdb;
		$task = $task_id > 0 ? $wpdb->get_var(
			$wpdb->prepare(
				"SELECT t.id FROM {$wpdb->prefix}advit_reception_followup_tasks t INNER JOIN {$wpdb->prefix}advit_reception_inquiries i ON i.id = t.inquiry_id WHERE t.id = %d AND t.status = 'pending' AND i.archived = 0",
				$task_id
			)
		) : false;
		if ( ! $task ) {
			wp_die( esc_html__( 'This follow-up is no longer pending or its lead is archived.', 'advit-ems' ), '', array( 'response' => 404 ) );
		}
		$updated = $wpdb->update(
			$wpdb->prefix . 'advit_reception_followup_tasks',
			array(
				'status' => 'completed',
				'completed_by' => get_current_user_id(),
				'completed_at' => current_time( 'mysql' ),
				'updated_at' => current_time( 'mysql' ),
			),
			array( 'id' => $task_id, 'status' => 'pending' ),
			array( '%s', '%d', '%s', '%s' ),
			array( '%d', '%s' )
		);
		if ( false === $updated || 0 === $updated ) {
			wp_die( esc_html__( 'The scheduled follow-up could not be updated. Refresh and try again.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		advit_audit( 'reception_followup_completed', 'inquiries', $task_id );
		self::redirect( 'completed' );
	}

	public static function handle_archive(): void {
		self::require_editor();
		$id = isset( $_POST['inquiry_id'] ) ? absint( $_POST['inquiry_id'] ) : 0;
		check_admin_referer( 'advit_reception_inquiry_archive_' . $id );
		global $wpdb;
		$exists = $id > 0 ? $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$wpdb->prefix}advit_reception_inquiries WHERE id = %d AND archived = 0", $id ) ) : false;
		if ( ! $exists ) {
			wp_die( esc_html__( 'This inquiry is no longer available to archive.', 'advit-ems' ), '', array( 'response' => 404 ) );
		}
		$result = $wpdb->update( $wpdb->prefix . 'advit_reception_inquiries', array( 'archived' => 1, 'updated_by' => get_current_user_id(), 'updated_at' => current_time( 'mysql' ) ), array( 'id' => $id, 'archived' => 0 ), array( '%d', '%d', '%s' ), array( '%d', '%d' ) );
		if ( false === $result ) {
			wp_die( esc_html__( 'The inquiry could not be archived. Refresh and try again.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		advit_audit( 'reception_inquiry_archived', 'inquiries', $id );
		self::redirect( 'archived' );
	}

	public static function handle_restore(): void {
		self::require_super_admin();
		$id = isset( $_POST['inquiry_id'] ) ? absint( $_POST['inquiry_id'] ) : 0;
		check_admin_referer( 'advit_reception_inquiry_restore_' . $id );
		global $wpdb;
		$exists = $id > 0 ? $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$wpdb->prefix}advit_reception_inquiries WHERE id = %d AND archived = 1", $id ) ) : false;
		if ( ! $exists ) {
			wp_die( esc_html__( 'This inquiry is no longer available to restore.', 'advit-ems' ), '', array( 'response' => 404 ) );
		}
		$result = $wpdb->update( $wpdb->prefix . 'advit_reception_inquiries', array( 'archived' => 0, 'updated_by' => get_current_user_id(), 'updated_at' => current_time( 'mysql' ) ), array( 'id' => $id, 'archived' => 1 ), array( '%d', '%d', '%s' ), array( '%d', '%d' ) );
		if ( false === $result ) {
			wp_die( esc_html__( 'The inquiry could not be restored. Refresh and try again.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		advit_audit( 'reception_inquiry_restored', 'inquiries', $id );
		self::redirect( 'restored', true );
	}

	public static function handle_delete(): void {
		self::require_super_admin();
		$id = isset( $_POST['inquiry_id'] ) ? absint( $_POST['inquiry_id'] ) : 0;
		check_admin_referer( 'advit_reception_inquiry_delete_' . $id );
		global $wpdb;
		$exists = $id > 0 ? $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$wpdb->prefix}advit_reception_inquiries WHERE id = %d AND archived = 1", $id ) ) : false;
		if ( ! $exists ) {
			wp_die( esc_html__( 'Only an archived inquiry can be permanently deleted.', 'advit-ems' ), '', array( 'response' => 404 ) );
		}

		if ( false === $wpdb->query( 'START TRANSACTION' ) ) {
			error_log( 'ADVIT could not start a transaction to permanently delete Reception inquiry ' . $id . ': ' . $wpdb->last_error );
			wp_die( esc_html__( 'The inquiry could not be deleted. Please try again or contact the site administrator.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}

		$followups_deleted = $wpdb->delete( $wpdb->prefix . 'advit_reception_followups', array( 'inquiry_id' => $id ), array( '%d' ) );
		$tasks_deleted = $wpdb->delete( $wpdb->prefix . 'advit_reception_followup_tasks', array( 'inquiry_id' => $id ), array( '%d' ) );
		$inquiry_deleted = false === $followups_deleted || false === $tasks_deleted
			? false
			: $wpdb->delete( $wpdb->prefix . 'advit_reception_inquiries', array( 'id' => $id, 'archived' => 1 ), array( '%d', '%d' ) );
		if ( false === $inquiry_deleted || 0 === $inquiry_deleted || false === $wpdb->query( 'COMMIT' ) ) {
			if ( false === $wpdb->query( 'ROLLBACK' ) ) {
				error_log( 'ADVIT rollback failed while deleting Reception inquiry ' . $id . ': ' . $wpdb->last_error );
			}
			error_log( 'ADVIT could not permanently delete Reception inquiry ' . $id . ': ' . $wpdb->last_error );
			wp_die( esc_html__( 'The inquiry could not be deleted. Please try again or contact the site administrator.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}

		advit_audit( 'reception_inquiry_permanently_deleted', 'inquiries', $id );
		self::redirect( 'deleted', true );
	}

	private static function get_followups( array $rows ): array {
		global $wpdb;
		$ids = array_values( array_filter( array_map( static fn( $row ) => absint( $row->id ), $rows ) ) );
		if ( empty( $ids ) ) {
			return array();
		}
		$placeholders = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
		$followups = $wpdb->get_results( $wpdb->prepare( "SELECT inquiry_id, followup_date, note FROM {$wpdb->prefix}advit_reception_followups WHERE inquiry_id IN ({$placeholders}) ORDER BY followup_date DESC, id DESC", $ids ) );
		if ( ! is_array( $followups ) ) {
			wp_die( esc_html__( 'Inquiry follow-up notes could not be loaded.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		$grouped = array();
		foreach ( $followups as $followup ) {
			$grouped[ (int) $followup->inquiry_id ][] = $followup;
		}
		return $grouped;
	}

	private static function mode_label( string $mode ): string {
		$labels = array( 'in_person' => __( 'In person', 'advit-ems' ), 'online' => __( 'Online', 'advit-ems' ), 'hybrid' => __( 'Hybrid', 'advit-ems' ) );
		return $labels[ $mode ] ?? __( 'Not specified', 'advit-ems' );
	}

	private static function query_date( string $key ): string {
		$date = isset( $_GET[ $key ] ) && is_string( $_GET[ $key ] ) ? sanitize_text_field( wp_unslash( $_GET[ $key ] ) ) : '';
		return self::valid_date( $date ) ? $date : '';
	}

	private static function post_text( string $key, int $max_length ): string {
		$value = isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : '';
		return mb_substr( $value, 0, $max_length );
	}

	private static function post_date( string $key ): string {
		return isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : '';
	}

	private static function valid_date( string $date ): bool {
		$parsed = DateTimeImmutable::createFromFormat( '!Y-m-d', $date, wp_timezone() );
		return $parsed instanceof DateTimeImmutable && $parsed->format( 'Y-m-d' ) === $date;
	}

	private static function can_view(): bool {
		return ! empty( array_intersect( self::EDIT_ROLES, (array) wp_get_current_user()->roles ) );
	}

	private static function is_super_admin(): bool {
		if ( ! function_exists( 'wp_get_current_user' ) ) {
			return false;
		}
		return in_array( 'advit_super_admin', (array) wp_get_current_user()->roles, true ) || in_array( 'administrator', (array) wp_get_current_user()->roles, true );
	}

	private static function require_editor(): void {
		if ( ! is_user_logged_in() || ! self::can_view() ) {
			wp_die( esc_html__( 'Forbidden', 'advit-ems' ), '', array( 'response' => 403 ) );
		}
	}

	private static function require_super_admin(): void {
		if ( ! is_user_logged_in() || ! self::is_super_admin() ) {
			wp_die( esc_html__( 'Forbidden', 'advit-ems' ), '', array( 'response' => 403 ) );
		}
	}

	private static function redirect( string $notice, bool $archived_view = false ): void {
		$url = wp_get_referer() ?: home_url( '/' );
		$args = array( 'advit_inquiry_notice' => $notice );
		if ( $archived_view ) {
			$args['advit_inquiry_view'] = 'archived';
		}
		wp_safe_redirect( add_query_arg( $args, remove_query_arg( array( 'advit_inquiry_edit', 'advit_inquiry_notice' ), $url ) ) . '#advit-dashboard-inquiries' );
		exit;
	}
}
