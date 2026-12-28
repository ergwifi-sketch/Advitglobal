<?php
/**
 * Reception daily register and internal dashboard messaging.
 *
 * @package Advit_EMS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Advit_Reception_Workspace {

	private const ENTRY_TYPES = array( 'inquiry', 'office_visit', 'student' );
	private const OUTCOMES = array( 'follow_up', 'enrolled', 'information', 'not_interested', 'other' );

	public static function init(): void {
		add_action( 'admin_post_advit_reception_daily_save', array( __CLASS__, 'handle_daily_save' ) );
		add_action( 'admin_post_advit_reception_message_send', array( __CLASS__, 'handle_message_send' ) );
		add_action( 'admin_post_advit_reception_message_reply', array( __CLASS__, 'handle_message_reply' ) );
		add_action( 'admin_post_advit_reception_message_delete', array( __CLASS__, 'handle_message_delete' ) );
		add_action( 'admin_post_advit_reception_message_clear', array( __CLASS__, 'handle_message_clear' ) );
		add_action( 'wp_ajax_advit_reception_live_status', array( __CLASS__, 'handle_live_status' ) );
	}

	public static function render_daily_register(): void {
		if ( ! self::can_use_reception_workspace() ) {
			return;
		}

		global $wpdb;
		$table = $wpdb->prefix . 'advit_reception_daily_log';
		$batches = $wpdb->get_results( "SELECT id, name FROM {$wpdb->prefix}advit_batches WHERE status = 'active' AND is_demo = 0 ORDER BY name ASC" );
		$today = current_time( 'Y-m-d' );
		$all_dates = isset( $_GET['advit_daily_all'] ) && is_string( $_GET['advit_daily_all'] ) && '1' === sanitize_text_field( wp_unslash( $_GET['advit_daily_all'] ) );
		$date_from = self::query_date( 'advit_daily_from' );
		$date_to = self::query_date( 'advit_daily_to' );
		if ( ! $all_dates && ! isset( $_GET['advit_daily_from'] ) && ! isset( $_GET['advit_daily_to'] ) ) {
			$date_from = $today;
			$date_to = $today;
		}
		$type = isset( $_GET['advit_daily_type'] ) && is_string( $_GET['advit_daily_type'] ) ? sanitize_key( wp_unslash( $_GET['advit_daily_type'] ) ) : '';
		$outcome = isset( $_GET['advit_daily_outcome'] ) && is_string( $_GET['advit_daily_outcome'] ) ? sanitize_key( wp_unslash( $_GET['advit_daily_outcome'] ) ) : '';
		$type = in_array( $type, self::ENTRY_TYPES, true ) ? $type : '';
		$outcome = in_array( $outcome, self::OUTCOMES, true ) ? $outcome : '';
		$search = isset( $_GET['advit_daily_search'] ) && is_string( $_GET['advit_daily_search'] ) ? sanitize_text_field( wp_unslash( $_GET['advit_daily_search'] ) ) : '';
		$edit_id = isset( $_GET['advit_daily_edit'] ) && is_scalar( $_GET['advit_daily_edit'] ) ? absint( $_GET['advit_daily_edit'] ) : 0;
		$editing = $edit_id ? $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $edit_id ) ) : null;
		if ( '' !== $wpdb->last_error ) {
			error_log( 'ADVIT reception daily-log edit query failed: ' . $wpdb->last_error );
			wp_die( esc_html__( 'The daily register entry could not be loaded.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		if ( $edit_id > 0 && ! $editing ) {
			wp_die( esc_html__( 'This daily entry no longer exists.', 'advit-ems' ), '', array( 'response' => 404 ) );
		}

		$where = array( '1 = 1' );
		$params = array();
		if ( '' !== $date_from ) {
			$where[] = 'entry_date >= %s';
			$params[] = $date_from;
		}
		if ( '' !== $date_to ) {
			$where[] = 'entry_date <= %s';
			$params[] = $date_to;
		}
		if ( '' !== $type ) {
			$where[] = 'entry_type = %s';
			$params[] = $type;
		}
		if ( '' !== $outcome ) {
			$where[] = 'outcome = %s';
			$params[] = $outcome;
		}
		if ( '' !== $search ) {
			$where[] = '(full_name LIKE %s OR phone LIKE %s OR course_interest LIKE %s OR purpose LIKE %s)';
			$like = '%' . $wpdb->esc_like( $search ) . '%';
			array_push( $params, $like, $like, $like, $like );
		}
		$where_sql = implode( ' AND ', $where );
		$count_sql = "SELECT COUNT(*) AS total,
			SUM(CASE WHEN entry_type = 'inquiry' THEN 1 ELSE 0 END) AS inquiries,
			SUM(CASE WHEN entry_type = 'office_visit' THEN 1 ELSE 0 END) AS office_visits,
			SUM(CASE WHEN entry_type = 'student' THEN 1 ELSE 0 END) AS students,
			SUM(CASE WHEN outcome = 'enrolled' THEN 1 ELSE 0 END) AS enrolled
			FROM {$table} WHERE {$where_sql}";
		$counts = $wpdb->get_row( $params ? $wpdb->prepare( $count_sql, $params ) : $count_sql );
		$rows_sql = "SELECT id, entry_date, entry_type, full_name, phone, email, course_interest, purpose, outcome, batch_id, remarks
			FROM {$table} WHERE {$where_sql} ORDER BY entry_date DESC, id DESC LIMIT 200";
		$rows = $wpdb->get_results( $params ? $wpdb->prepare( $rows_sql, $params ) : $rows_sql );
		if ( ! $counts || ! is_array( $rows ) || '' !== $wpdb->last_error ) {
			error_log( 'ADVIT reception daily-log query failed: ' . $wpdb->last_error );
			wp_die( esc_html__( 'The daily register could not be loaded. Please try again or contact the site administrator.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		$notice = isset( $_GET['advit_daily_notice'] ) && is_string( $_GET['advit_daily_notice'] ) ? sanitize_key( wp_unslash( $_GET['advit_daily_notice'] ) ) : '';
		$entry_types = array(
			'inquiry' => __( 'New inquiry', 'advit-ems' ),
			'office_visit' => __( 'Office visit', 'advit-ems' ),
			'student' => __( 'Existing student', 'advit-ems' ),
		);
		$outcomes = array(
			'follow_up' => __( 'Follow-up needed', 'advit-ems' ),
			'enrolled' => __( 'Enrolled', 'advit-ems' ),
			'information' => __( 'Information provided', 'advit-ems' ),
			'not_interested' => __( 'Not proceeding', 'advit-ems' ),
			'other' => __( 'Other', 'advit-ems' ),
		);
		?>
		<section class="advit-portal-card advit-management-panel advit-daily-register" id="advit-dashboard-daily-register">
			<div class="advit-management-heading">
				<div><span class="advit-management-eyebrow"><?php esc_html_e( 'RECEPTION WORKSPACE', 'advit-ems' ); ?></span><h2><?php esc_html_e( 'Daily student & inquiry register', 'advit-ems' ); ?></h2></div>
				<button class="advit-portal-button advit-daily-print no-print" type="button" data-advit-print><?php esc_html_e( 'Print report', 'advit-ems' ); ?></button>
			</div>
			<p><?php esc_html_e( 'Keep a daily record of walk-ins, new inquiries, and existing student visits. Add an outcome and remarks, then filter or print the matching report.', 'advit-ems' ); ?></p>
			<?php if ( 'saved' === $notice ) : ?><div class="advit-management-notice is-success" role="status"><?php esc_html_e( 'Daily register entry saved.', 'advit-ems' ); ?></div><?php elseif ( 'inquiry_saved' === $notice ) : ?><div class="advit-management-notice is-success" role="status"><?php esc_html_e( 'Inquiry saved and Super Admin notified in the dashboard.', 'advit-ems' ); ?></div><?php elseif ( 'inquiry_notification_failed' === $notice ) : ?><div class="advit-management-notice is-warning" role="alert"><?php esc_html_e( 'The inquiry was saved, but no Super Admin notification was created. Check that a Super Admin account is active.', 'advit-ems' ); ?></div><?php endif; ?>
			<div class="advit-crm-kpis advit-daily-kpis">
				<article><span><?php esc_html_e( 'Matching records', 'advit-ems' ); ?></span><strong><?php echo esc_html( number_format_i18n( (int) $counts->total ) ); ?></strong></article>
				<article><span><?php esc_html_e( 'New inquiries', 'advit-ems' ); ?></span><strong><?php echo esc_html( number_format_i18n( (int) $counts->inquiries ) ); ?></strong></article>
				<article><span><?php esc_html_e( 'Office visits', 'advit-ems' ); ?></span><strong><?php echo esc_html( number_format_i18n( (int) $counts->office_visits ) ); ?></strong></article>
				<article><span><?php esc_html_e( 'Enrolled', 'advit-ems' ); ?></span><strong><?php echo esc_html( number_format_i18n( (int) $counts->enrolled ) ); ?></strong></article>
			</div>
			<details class="advit-management-form no-print" <?php echo $editing ? 'open' : ''; ?>>
				<summary><?php echo $editing ? esc_html__( 'Edit daily register entry', 'advit-ems' ) : esc_html__( 'Add a daily entry', 'advit-ems' ); ?></summary>
				<form class="advit-portal-form advit-management-grid" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<?php wp_nonce_field( 'advit_reception_daily_save' ); ?>
					<input type="hidden" name="action" value="advit_reception_daily_save">
					<input type="hidden" name="entry_id" value="<?php echo esc_attr( (string) ( $editing->id ?? 0 ) ); ?>">
					<label><?php esc_html_e( 'Date', 'advit-ems' ); ?><input type="date" name="entry_date" value="<?php echo esc_attr( (string) ( $editing->entry_date ?? $today ) ); ?>" required></label>
					<label><?php esc_html_e( 'Visit type', 'advit-ems' ); ?><select name="entry_type"><?php foreach ( $entry_types as $key => $label ) : ?><option value="<?php echo esc_attr( $key ); ?>" <?php selected( (string) ( $editing->entry_type ?? 'inquiry' ), $key ); ?>><?php echo esc_html( $label ); ?></option><?php endforeach; ?></select></label>
					<label><?php esc_html_e( 'Student / visitor name', 'advit-ems' ); ?><input name="full_name" maxlength="160" value="<?php echo esc_attr( (string) ( $editing->full_name ?? '' ) ); ?>" required></label>
					<label><?php esc_html_e( 'Phone number', 'advit-ems' ); ?><input type="tel" name="phone" maxlength="40" value="<?php echo esc_attr( (string) ( $editing->phone ?? '' ) ); ?>"></label>
					<label><?php esc_html_e( 'Email', 'advit-ems' ); ?><input type="email" name="email" maxlength="160" value="<?php echo esc_attr( (string) ( $editing->email ?? '' ) ); ?>"></label>
					<label><?php esc_html_e( 'Course / interest', 'advit-ems' ); ?><input name="course_interest" maxlength="120" value="<?php echo esc_attr( (string) ( $editing->course_interest ?? '' ) ); ?>"></label>
					<label><?php esc_html_e( 'Purpose of visit', 'advit-ems' ); ?><input name="purpose" maxlength="500" value="<?php echo esc_attr( (string) ( $editing->purpose ?? '' ) ); ?>"></label>
					<label><?php esc_html_e( 'Outcome', 'advit-ems' ); ?><select name="outcome"><?php foreach ( $outcomes as $key => $label ) : ?><option value="<?php echo esc_attr( $key ); ?>" <?php selected( (string) ( $editing->outcome ?? 'follow_up' ), $key ); ?>><?php echo esc_html( $label ); ?></option><?php endforeach; ?></select></label>
					<label><?php esc_html_e( 'Assign batch (required when enrolled)', 'advit-ems' ); ?><select name="batch_id"><option value="0"><?php esc_html_e( 'No batch / assign later', 'advit-ems' ); ?></option><?php foreach ( (array) $batches as $batch ) : ?><option value="<?php echo esc_attr( (string) $batch->id ); ?>" <?php selected( (int) ( $editing->batch_id ?? 0 ), (int) $batch->id ); ?>><?php echo esc_html( (string) $batch->name ); ?></option><?php endforeach; ?></select></label>
					<label class="advit-management-wide"><?php esc_html_e( 'Remarks', 'advit-ems' ); ?><textarea name="remarks" rows="3" maxlength="2000"><?php echo esc_textarea( (string) ( $editing->remarks ?? '' ) ); ?></textarea></label>
					<div class="advit-management-actions advit-management-wide"><button class="advit-portal-button" type="submit"><?php echo $editing ? esc_html__( 'Save changes', 'advit-ems' ) : esc_html__( 'Save daily entry', 'advit-ems' ); ?></button><?php if ( $editing ) : ?><a class="advit-management-link" href="<?php echo esc_url( remove_query_arg( array( 'advit_daily_edit', 'advit_daily_notice' ) ) . '#advit-dashboard-daily-register' ); ?>"><?php esc_html_e( 'Cancel edit', 'advit-ems' ); ?></a><?php endif; ?></div>
				</form>
			</details>
			<details class="advit-daily-filter-disclosure no-print" open>
				<summary><?php esc_html_e( 'Filter daily register', 'advit-ems' ); ?></summary>
				<form class="advit-portal-form advit-management-filter no-print" method="get">
					<label><?php esc_html_e( 'From date', 'advit-ems' ); ?><input type="date" name="advit_daily_from" value="<?php echo esc_attr( $date_from ); ?>"></label>
					<label><?php esc_html_e( 'To date', 'advit-ems' ); ?><input type="date" name="advit_daily_to" value="<?php echo esc_attr( $date_to ); ?>"></label>
					<label><?php esc_html_e( 'Visit type', 'advit-ems' ); ?><select name="advit_daily_type"><option value=""><?php esc_html_e( 'All types', 'advit-ems' ); ?></option><?php foreach ( $entry_types as $key => $label ) : ?><option value="<?php echo esc_attr( $key ); ?>" <?php selected( $type, $key ); ?>><?php echo esc_html( $label ); ?></option><?php endforeach; ?></select></label>
					<label><?php esc_html_e( 'Outcome', 'advit-ems' ); ?><select name="advit_daily_outcome"><option value=""><?php esc_html_e( 'All outcomes', 'advit-ems' ); ?></option><?php foreach ( $outcomes as $key => $label ) : ?><option value="<?php echo esc_attr( $key ); ?>" <?php selected( $outcome, $key ); ?>><?php echo esc_html( $label ); ?></option><?php endforeach; ?></select></label>
					<label><?php esc_html_e( 'Search name, phone or course', 'advit-ems' ); ?><input name="advit_daily_search" maxlength="100" value="<?php echo esc_attr( $search ); ?>"></label>
					<?php if ( $all_dates ) : ?><input type="hidden" name="advit_daily_all" value="1"><?php endif; ?>
					<button class="advit-portal-button" type="submit"><?php esc_html_e( 'Filter register', 'advit-ems' ); ?></button>
					<?php if ( ! $all_dates ) : ?><a class="advit-management-link" href="<?php echo esc_url( remove_query_arg( array( 'advit_daily_from', 'advit_daily_to', 'advit_daily_all' ) ) . '#advit-dashboard-daily-register' ); ?>"><?php esc_html_e( 'Today', 'advit-ems' ); ?></a><?php endif; ?>
					<?php if ( $date_from || $date_to ) : ?><a class="advit-management-link" href="<?php echo esc_url( add_query_arg( 'advit_daily_all', '1', remove_query_arg( array( 'advit_daily_from', 'advit_daily_to' ) ) ) . '#advit-dashboard-daily-register' ); ?>"><?php esc_html_e( 'All dates', 'advit-ems' ); ?></a><?php endif; ?>
				</form>
			</details>
			<div class="advit-portal-table-wrap advit-management-table-wrap">
				<table class="advit-portal-table advit-management-table">
					<thead><tr><th><?php esc_html_e( 'Date / person', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Type / contact', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Course / purpose', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Outcome / remarks', 'advit-ems' ); ?></th><th class="no-print"><?php esc_html_e( 'Action', 'advit-ems' ); ?></th></tr></thead>
					<tbody>
						<?php if ( empty( $rows ) ) : ?><tr><td colspan="5"><?php esc_html_e( 'No daily entries match these filters.', 'advit-ems' ); ?></td></tr><?php else : ?>
							<?php foreach ( $rows as $row ) : ?>
								<tr><td><strong><?php echo esc_html( (string) $row->full_name ); ?></strong><br><span><?php echo esc_html( (string) $row->entry_date ); ?></span></td><td><?php echo esc_html( $entry_types[ $row->entry_type ] ?? __( 'Other', 'advit-ems' ) ); ?><?php if ( '' !== (string) $row->phone ) : ?><br><a href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', (string) $row->phone ) ); ?>"><?php echo esc_html( (string) $row->phone ); ?></a><?php endif; ?></td><td><?php echo esc_html( (string) ( $row->course_interest ?: '—' ) ); ?><br><small><?php echo esc_html( (string) ( $row->purpose ?: '—' ) ); ?></small></td><td><span class="advit-management-badge is-<?php echo esc_attr( sanitize_html_class( $row->outcome ) ); ?>"><?php echo esc_html( $outcomes[ $row->outcome ] ?? __( 'Other', 'advit-ems' ) ); ?></span><?php if ( '' !== trim( (string) $row->remarks ) ) : ?><p><?php echo nl2br( esc_html( (string) $row->remarks ) ); ?></p><?php endif; ?></td><td class="no-print"><a class="advit-management-link" href="<?php echo esc_url( add_query_arg( 'advit_daily_edit', (int) $row->id ) . '#advit-dashboard-daily-register' ); ?>"><?php esc_html_e( 'Edit', 'advit-ems' ); ?></a></td></tr>
							<?php endforeach; ?>
						<?php endif; ?>
					</tbody>
				</table>
			</div>
			<p class="advit-management-muted no-print"><?php esc_html_e( 'The table displays up to 200 matching records. Counts above include every matching record.', 'advit-ems' ); ?></p>
		</section>
		<?php
	}

	public static function render_messages_panel(): void {
		if ( ! self::is_receptionist() && ! self::is_super_admin() ) {
			return;
		}
		global $wpdb;
		$user_id = get_current_user_id();
		$super_admin = self::is_super_admin();
		$table = $wpdb->prefix . 'advit_reception_messages';
		$thread_sql = "SELECT root.id AS thread_id, root.sender_id, root.subject, root.created_at,
				users.display_name AS sender_name,
				(SELECT latest.message FROM {$table} latest WHERE latest.thread_id = root.id ORDER BY latest.id DESC LIMIT 1) AS last_message,
				(SELECT COUNT(*) FROM {$table} incoming WHERE incoming.thread_id = root.id AND incoming.is_read = 0 AND incoming.recipient_id = " . ( $super_admin ? '0' : '%d' ) . ") AS unread_count
			FROM {$table} root
			LEFT JOIN {$wpdb->users} users ON users.ID = root.sender_id
			WHERE root.thread_id = root.id AND root.recipient_id = 0";
		$threads = $super_admin
			? $wpdb->get_results( $thread_sql . ' ORDER BY root.id DESC LIMIT 50' )
			: $wpdb->get_results( $wpdb->prepare( $thread_sql . ' AND root.sender_id = %d ORDER BY root.id DESC LIMIT 50', $user_id, $user_id ) );
		if ( ! is_array( $threads ) || '' !== $wpdb->last_error ) {
			error_log( 'ADVIT reception message inbox query failed: ' . $wpdb->last_error );
			wp_die( esc_html__( 'The message inbox could not be loaded. Please try again.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		$thread_id = isset( $_GET['advit_message_thread'] ) && is_scalar( $_GET['advit_message_thread'] ) ? absint( $_GET['advit_message_thread'] ) : 0;
		$auto_selected_thread = false;
		if ( 0 === $thread_id && ! $super_admin && ! empty( $threads ) ) {
			$thread_id = (int) $threads[0]->thread_id;
			$auto_selected_thread = true;
		}
		$thread = null;
		$messages = array();
		if ( $thread_id > 0 ) {
			$root_sql = "SELECT id, sender_id, subject FROM {$table} WHERE id = %d AND thread_id = id AND recipient_id = 0";
			$root = $super_admin
				? $wpdb->get_row( $wpdb->prepare( $root_sql, $thread_id ) )
				: $wpdb->get_row( $wpdb->prepare( $root_sql . ' AND sender_id = %d', $thread_id, $user_id ) );
			if ( $root ) {
				$thread = $root;
				if ( ! $auto_selected_thread ) {
					$marked_read = $wpdb->update( $table, array( 'is_read' => 1 ), array( 'thread_id' => $thread_id, 'recipient_id' => $super_admin ? 0 : $user_id, 'is_read' => 0 ), array( '%d' ), array( '%d', '%d', '%d' ) );
					if ( false === $marked_read ) {
						error_log( 'ADVIT reception message read-state update failed: ' . $wpdb->last_error );
					}
				}
				$messages = $wpdb->get_results(
					$wpdb->prepare(
					"SELECT messages.id, messages.sender_id, messages.recipient_id, messages.message, messages.attachment_id, messages.is_read, messages.created_at, users.display_name
						FROM {$table} messages LEFT JOIN {$wpdb->users} users ON users.ID = messages.sender_id
						WHERE messages.thread_id = %d ORDER BY messages.id ASC",
						$thread_id
					)
				);
				if ( ! is_array( $messages ) || '' !== $wpdb->last_error ) {
					error_log( 'ADVIT reception message thread query failed: ' . $wpdb->last_error );
					wp_die( esc_html__( 'This conversation could not be loaded.', 'advit-ems' ), '', array( 'response' => 500 ) );
				}
			}
		}
		$unread = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$table} WHERE is_read = 0 AND recipient_id = %d",
				$super_admin ? 0 : $user_id
			)
		);
		if ( '' !== $wpdb->last_error ) {
			error_log( 'ADVIT reception unread-message count query failed: ' . $wpdb->last_error );
			wp_die( esc_html__( 'The unread-message count could not be loaded.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		?>
		<section class="advit-portal-card advit-reception-messages" id="advit-dashboard-messages">
			<div class="advit-management-heading"><div><span class="advit-management-eyebrow"><?php esc_html_e( 'PRIVATE DASHBOARD MESSAGES', 'advit-ems' ); ?></span><h2><?php esc_html_e( 'Reception ↔ Super Admin messages', 'advit-ems' ); ?></h2></div><span class="advit-management-pill" data-advit-live-unread <?php echo $unread > 0 ? '' : 'hidden'; ?>><?php printf( esc_html__( '%d unread', 'advit-ems' ), $unread ); ?></span></div>
			<p><?php esc_html_e( 'Use this private inbox for internal Reception and Super Admin updates. Messages stay in the dashboard; no email is sent.', 'advit-ems' ); ?></p>
			<?php
			$message_notice = isset( $_GET['advit_message_notice'] ) && is_string( $_GET['advit_message_notice'] )
				? sanitize_key( wp_unslash( $_GET['advit_message_notice'] ) )
				: '';
			?>
			<?php if ( 'sent' === $message_notice ) : ?><div class="advit-management-notice is-success" role="status"><?php esc_html_e( 'Message sent. The conversation history is shown below.', 'advit-ems' ); ?></div><?php elseif ( 'deleted' === $message_notice ) : ?><div class="advit-management-notice is-success" role="status"><?php esc_html_e( 'Message deleted.', 'advit-ems' ); ?></div><?php elseif ( 'cleared' === $message_notice ) : ?><div class="advit-management-notice is-success" role="status"><?php esc_html_e( 'Conversation cleared.', 'advit-ems' ); ?></div><?php elseif ( 'notification_failed' === $message_notice ) : ?><div class="advit-management-notice is-warning" role="status"><?php esc_html_e( 'Message saved, but the dashboard notification could not be created. Super Admin can still find the conversation in this inbox.', 'advit-ems' ); ?></div><?php endif; ?>
			<div class="advit-message-layout">
				<details class="advit-message-thread-list" <?php echo $thread && ! empty( $messages ) ? '' : 'open'; ?>>
					<summary><?php esc_html_e( 'Conversations', 'advit-ems' ); ?></summary>
					<?php if ( empty( $threads ) ) : ?><p><?php esc_html_e( 'No conversations yet.', 'advit-ems' ); ?></p><?php else : ?>
						<ul><?php foreach ( $threads as $item ) : ?><li class="<?php echo (int) $item->thread_id === $thread_id ? 'is-selected' : ''; ?>"><a href="<?php echo esc_url( add_query_arg( 'advit_message_thread', (int) $item->thread_id ) . '#advit-dashboard-messages' ); ?>"><strong><?php echo esc_html( $super_admin ? (string) $item->sender_name . ' · ' . (string) $item->subject : (string) $item->subject ); ?></strong><?php if ( $super_admin ) : ?><span><?php echo esc_html( (string) $item->sender_name ); ?></span><?php endif; ?><span><?php echo esc_html( wp_trim_words( (string) $item->last_message, 14 ) ); ?></span><?php if ( (int) $item->unread_count > 0 ) : ?><small><?php printf( esc_html__( '%d unread', 'advit-ems' ), (int) $item->unread_count ); ?></small><?php endif; ?></a></li><?php endforeach; ?></ul>
					<?php endif; ?>
				</details>
				<div class="advit-message-thread">
					<?php if ( $thread && $messages ) : ?>
						<div class="advit-message-thread-heading"><h3><?php echo esc_html( (string) $thread->subject ); ?></h3><form class="advit-message-clear-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('<?php echo esc_js( __( 'Clear this entire conversation? This cannot be undone.', 'advit-ems' ) ); ?>');"><?php wp_nonce_field( 'advit_reception_message_clear_' . (int) $thread->id ); ?><input type="hidden" name="action" value="advit_reception_message_clear"><input type="hidden" name="thread_id" value="<?php echo esc_attr( (string) $thread->id ); ?>"><button class="advit-management-link is-danger" type="submit"><?php esc_html_e( 'Clear conversation', 'advit-ems' ); ?></button></form></div>
						<ol data-advit-message-history aria-label="<?php esc_attr_e( 'Conversation history', 'advit-ems' ); ?>"><?php foreach ( $messages as $message ) : ?>
							<?php
							$is_mine = (int) $message->sender_id === $user_id;
							$attachment_id = (int) ( $message->attachment_id ?? 0 );
							$attachment_url = $attachment_id > 0 ? wp_get_attachment_url( $attachment_id ) : '';
							$attachment_type = $attachment_id > 0 ? (string) get_post_mime_type( $attachment_id ) : '';
							?>
							<li class="<?php echo $is_mine ? 'is-mine' : ''; ?>">
								<strong><?php echo esc_html( (string) $message->display_name ); ?></strong>
								<time><?php echo esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), strtotime( (string) $message->created_at ), wp_timezone() ) ); ?></time>
								<?php if ( '' !== trim( (string) $message->message ) ) : ?><p><?php echo nl2br( esc_html( (string) $message->message ) ); ?></p><?php endif; ?>
								<?php if ( '' !== $attachment_url ) : ?>
									<div class="advit-message-attachment">
										<?php if ( str_starts_with( $attachment_type, 'image/' ) ) : ?>
											<a href="<?php echo esc_url( $attachment_url ); ?>" target="_blank" rel="noopener noreferrer"><img src="<?php echo esc_url( wp_get_attachment_image_url( $attachment_id, 'medium' ) ?: $attachment_url ); ?>" alt="<?php esc_attr_e( 'Message attachment', 'advit-ems' ); ?>"></a>
										<?php elseif ( str_starts_with( $attachment_type, 'video/' ) ) : ?>
											<video controls preload="metadata" src="<?php echo esc_url( $attachment_url ); ?>"></video>
										<?php else : ?>
											<a class="advit-message-attachment-link" href="<?php echo esc_url( $attachment_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Open / download attachment', 'advit-ems' ); ?></a>
										<?php endif; ?>
									</div>
								<?php endif; ?>
								<?php if ( $is_mine ) : ?><span class="advit-message-receipt" title="<?php echo (int) $message->is_read ? esc_attr__( 'Read', 'advit-ems' ) : esc_attr__( 'Sent', 'advit-ems' ); ?>"><?php echo (int) $message->is_read ? '✓✓' : '✓'; ?></span><?php endif; ?>
								<?php if ( $is_mine || $super_admin ) : ?>
									<form class="advit-message-delete" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('<?php echo esc_js( __( 'Delete this message?', 'advit-ems' ) ); ?>');"><?php wp_nonce_field( 'advit_reception_message_delete_' . (int) $message->id ); ?><input type="hidden" name="action" value="advit_reception_message_delete"><input type="hidden" name="message_id" value="<?php echo esc_attr( (string) $message->id ); ?>"><input type="hidden" name="thread_id" value="<?php echo esc_attr( (string) $thread->id ); ?>"><button type="submit" aria-label="<?php esc_attr_e( 'Delete message', 'advit-ems' ); ?>">×</button></form>
								<?php endif; ?>
							</li>
						<?php endforeach; ?></ol>
						<form class="advit-portal-form advit-message-reply-form" method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
							<?php wp_nonce_field( 'advit_reception_message_reply_' . (int) $thread->id ); ?><input type="hidden" name="action" value="advit_reception_message_reply"><input type="hidden" name="thread_id" value="<?php echo esc_attr( (string) $thread->id ); ?>">
							<label><?php esc_html_e( 'Reply', 'advit-ems' ); ?><textarea name="message" rows="3" maxlength="4000"></textarea></label>
							<label><?php esc_html_e( 'Attachment (optional: images, video, PDF, Word, Excel, PowerPoint or text)', 'advit-ems' ); ?><input type="file" name="attachment" accept=".jpg,.jpeg,.png,.gif,.webp,.mp4,.m4v,.webm,.mov,.ogv,.pdf,.doc,.docx,.xls,.xlsx,.csv,.ppt,.pptx,.txt, image/jpeg,image/png,image/gif,image/webp,video/mp4,video/webm,video/quicktime,video/ogg,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document,application/vnd.ms-excel,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,text/csv,application/vnd.ms-powerpoint,application/vnd.openxmlformats-officedocument.presentationml.presentation,text/plain"></label>
							<button class="advit-portal-button" type="submit"><?php esc_html_e( 'Send reply', 'advit-ems' ); ?></button>
						</form>
					<?php else : ?>
						<p><?php esc_html_e( 'Choose a conversation or start a new message below.', 'advit-ems' ); ?></p>
					<?php endif; ?>
				</div>
			</div>
			<?php if ( ! $super_admin ) : ?>
				<details class="advit-management-form advit-message-compose" <?php echo $thread && ! empty( $messages ) ? '' : 'open'; ?>>
					<summary><?php esc_html_e( 'Start a message to Super Admin', 'advit-ems' ); ?></summary>
					<form class="advit-portal-form advit-message-compose-form" method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<?php wp_nonce_field( 'advit_reception_message_send' ); ?><input type="hidden" name="action" value="advit_reception_message_send">
						<label><?php esc_html_e( 'Subject', 'advit-ems' ); ?><input name="subject" maxlength="160" required></label>
						<label><?php esc_html_e( 'Message', 'advit-ems' ); ?><textarea name="message" rows="6" maxlength="4000" required></textarea></label>
						<label><?php esc_html_e( 'Attachment (optional: images, video, PDF, Word, Excel, PowerPoint or text)', 'advit-ems' ); ?><input type="file" name="attachment" accept=".jpg,.jpeg,.png,.gif,.webp,.mp4,.m4v,.webm,.mov,.ogv,.pdf,.doc,.docx,.xls,.xlsx,.csv,.ppt,.pptx,.txt, image/jpeg,image/png,image/gif,image/webp,video/mp4,video/webm,video/quicktime,video/ogg,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document,application/vnd.ms-excel,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,text/csv,application/vnd.ms-powerpoint,application/vnd.openxmlformats-officedocument.presentationml.presentation,text/plain"></label>
						<button class="advit-portal-button" type="submit"><?php esc_html_e( 'Send message', 'advit-ems' ); ?></button>
					</form>
				</details>
			<?php endif; ?>
		</section>
		<?php
	}

	public static function notify_super_admins_new_inquiry( string $student_name, string $course ): bool {
		$message = sprintf(
			/* translators: 1: student name, 2: course or interest */
			__( 'A new inquiry from %1$s about %2$s was recorded. Review it in the dashboard.', 'advit-ems' ),
			$student_name,
			'' !== $course ? $course : __( 'an ADVIT program', 'advit-ems' )
		);
		return self::notify_super_admins( __( 'New Reception inquiry', 'advit-ems' ), $message, 'reception_inquiry' );
	}

	public static function notify_super_admins_new_website_request( string $student_name, string $course, string $request_type, string $source_page ): bool {
		$labels = array(
			'inquiry' => __( 'general inquiry', 'advit-ems' ),
			'admission' => __( 'admission request', 'advit-ems' ),
			'portal_access' => __( 'student portal request', 'advit-ems' ),
			'mock_test' => __( 'mock test request', 'advit-ems' ),
		);
		$type_label = $labels[ sanitize_key( $request_type ) ] ?? __( 'website request', 'advit-ems' );
		$message = sprintf(
			/* translators: 1: request type, 2: visitor name, 3: course, 4: source page */
			__( 'A website %1$s from %2$s about %3$s was added to the Reception inquiry tracker. Page: %4$s', 'advit-ems' ),
			$type_label,
			$student_name,
			'' !== $course ? $course : __( 'an ADVIT program', 'advit-ems' ),
			'' !== $source_page ? $source_page : __( 'not specified', 'advit-ems' )
		);

		$title = __( 'New website request', 'advit-ems' );
		$super_admins_notified = self::notify_super_admins( $title, $message, 'reception_inquiry' );
		$receptionists = get_users(
			array(
				'role' => 'advit_receptionist',
				'fields' => 'ID',
				'number' => -1,
			)
		);
		$receptionists_notified = true;
		foreach ( array_diff( array_unique( array_map( 'absint', (array) $receptionists ) ), self::super_admin_ids() ) as $receptionist_id ) {
			$receptionists_notified = self::insert_notification( $receptionist_id, $title, $message, 'reception_inquiry' ) && $receptionists_notified;
		}

		return $super_admins_notified && $receptionists_notified;
	}

	public static function notify_super_admins_new_event_booking( string $student_name, string $event_label ): bool {
		$message = sprintf(
			/* translators: 1: visitor name, 2: event and date */
			__( 'A booking request from %1$s for %2$s was received. Review the contact details and request in the dashboard.', 'advit-ems' ),
			$student_name,
			$event_label
		);
		return self::notify_super_admins( __( 'New test-date booking request', 'advit-ems' ), $message, 'event_booking' );
	}

	public static function notify_super_admins_new_public_booking( string $student_name, string $request_details ): bool {
		$message = sprintf(
			/* translators: 1: visitor name, 2: requested service and preferred time */
			__( 'A public booking request from %1$s for %2$s was received. Review the contact details in the dashboard.', 'advit-ems' ),
			$student_name,
			$request_details
		);
		return self::notify_super_admins( __( 'New public booking request', 'advit-ems' ), $message, 'public_booking' );
	}

	private static function notify_super_admins( string $title, string $message, string $type ): bool {
		$recipients = self::super_admin_ids();
		$success = ! empty( $recipients );
		if ( ! $success ) {
			error_log( 'ADVIT dashboard notification could not be delivered because no Super Admin accounts were found.' );
		}
		foreach ( array_unique( array_map( 'absint', (array) $recipients ) ) as $recipient_id ) {
			if ( $recipient_id < 1 ) {
				continue;
			}
			$success = self::insert_notification( $recipient_id, $title, $message, $type ) && $success;
		}
		return $success;
	}

	private static function sync_enrolled_student( string $name, string $phone, string $email, string $course_interest, string $admission_date, int $batch_id ): true|WP_Error {
		global $wpdb;
		$students_table = $wpdb->prefix . 'advit_students';
		$batches_table = $wpdb->prefix . 'advit_batches';
		$batch = $wpdb->get_row( $wpdb->prepare( "SELECT name, course_slug FROM {$batches_table} WHERE id = %d AND status = 'active' AND is_demo = 0 LIMIT 1", $batch_id ) );
		if ( ! $batch ) {
			return new WP_Error( 'invalid_batch', __( 'The selected batch could not be found.', 'advit-ems' ) );
		}

		$student = null;
		if ( is_email( $email ) ) {
			$student = $wpdb->get_row( $wpdb->prepare( "SELECT id, user_id FROM {$students_table} WHERE archived = 0 AND email = %s LIMIT 1", $email ) );
		}
		if ( ! $student && '' !== $phone ) {
			$student = $wpdb->get_row( $wpdb->prepare( "SELECT id, user_id FROM {$students_table} WHERE archived = 0 AND phone = %s LIMIT 1", $phone ) );
		}
		if ( ! $student ) {
			$student = $wpdb->get_row( $wpdb->prepare( "SELECT id, user_id FROM {$students_table} WHERE archived = 0 AND full_name = %s AND phone = %s LIMIT 1", $name, $phone ) );
		}

		$course_slug = (string) $batch->course_slug;
		$interest = strtolower( $course_interest );
		if ( '' === $course_slug ) {
			$course_slug = str_contains( $interest, 'pte' ) ? 'pte' : ( str_contains( $interest, 'ielts' ) ? 'ielts' : ( str_contains( $interest, 'duolingo' ) ? 'duolingo' : 'other' ) );
		}
		$now = current_time( 'mysql' );
		if ( $student ) {
			$updated = $wpdb->update(
				$students_table,
				array(
					'full_name' => $name,
					'phone' => $phone,
					'email' => is_email( $email ) ? $email : '',
					'course_slug' => $course_slug,
					'batch_code' => (string) $batch->name,
					'admission_date' => $admission_date,
					'status' => 'active',
					'archived' => 0,
					'remarks' => __( 'Enrolled from Reception daily register.', 'advit-ems' ),
					'updated_at' => $now,
				),
				array( 'id' => (int) $student->id )
			);
			return false === $updated ? new WP_Error( 'student_update_failed', __( 'The enrolled student record could not be updated.', 'advit-ems' ) ) : true;
		}

		$year = wp_date( 'Y' );
		$prefix = 'ADV-' . $year . '-';
		$last = (string) $wpdb->get_var( $wpdb->prepare( "SELECT student_code FROM {$students_table} WHERE student_code LIKE %s ORDER BY id DESC LIMIT 1", $wpdb->esc_like( $prefix ) . '%' ) );
		$sequence = preg_match( '/^ADV-' . preg_quote( $year, '/' ) . '-(\d+)$/', $last, $matches ) ? (int) $matches[1] + 1 : 1;
		$student_code = $prefix . str_pad( (string) $sequence, 4, '0', STR_PAD_LEFT );
		while ( $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$students_table} WHERE student_code = %s LIMIT 1", $student_code ) ) ) {
			++$sequence;
			$student_code = $prefix . str_pad( (string) $sequence, 4, '0', STR_PAD_LEFT );
		}
		$inserted = $wpdb->insert(
			$students_table,
			array(
				'user_id' => 0,
				'student_code' => $student_code,
				'full_name' => $name,
				'phone' => $phone,
				'email' => is_email( $email ) ? $email : '',
				'course_slug' => $course_slug,
				'batch_code' => (string) $batch->name,
				'admission_date' => $admission_date,
				'billing_mode' => 'free',
				'total_fee' => 0,
				'total_paid' => 0,
				'status' => 'active',
				'archived' => 0,
				'remarks' => __( 'Enrolled from Reception daily register.', 'advit-ems' ),
				'created_at' => $now,
				'updated_at' => $now,
			)
		);
		return false === $inserted ? new WP_Error( 'student_create_failed', __( 'The enrolled student record could not be created.', 'advit-ems' ) ) : true;
	}

	public static function handle_daily_save(): void {
		self::require_reception_user();
		check_admin_referer( 'advit_reception_daily_save' );
		global $wpdb;
		$id = isset( $_POST['entry_id'] ) && is_scalar( $_POST['entry_id'] ) ? absint( $_POST['entry_id'] ) : 0;
		$date = self::post_text( 'entry_date', 10 );
		$type = isset( $_POST['entry_type'] ) && is_string( $_POST['entry_type'] ) ? sanitize_key( wp_unslash( $_POST['entry_type'] ) ) : '';
		$outcome = isset( $_POST['outcome'] ) && is_string( $_POST['outcome'] ) ? sanitize_key( wp_unslash( $_POST['outcome'] ) ) : '';
		$name = self::post_text( 'full_name', 160 );
		$phone = mb_substr( preg_replace( '/[^0-9+\-\s()]/', '', self::post_text( 'phone', 40 ) ), 0, 40 );
		$email = isset( $_POST['email'] ) && is_string( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
		$course = self::post_text( 'course_interest', 120 );
		$purpose = self::post_text( 'purpose', 500 );
		$remarks = isset( $_POST['remarks'] ) && is_string( $_POST['remarks'] ) ? mb_substr( sanitize_textarea_field( wp_unslash( $_POST['remarks'] ) ), 0, 2000 ) : '';
		$batch_id = isset( $_POST['batch_id'] ) && is_scalar( $_POST['batch_id'] ) ? absint( $_POST['batch_id'] ) : 0;
		if ( '' === $name || ! self::valid_date( $date ) || ! in_array( $type, self::ENTRY_TYPES, true ) || ! in_array( $outcome, self::OUTCOMES, true ) ) {
			wp_die( esc_html__( 'Enter a name, valid date, visit type, and outcome before saving.', 'advit-ems' ), '', array( 'response' => 400 ) );
		}
		if ( 'enrolled' === $outcome && $batch_id < 1 ) {
			wp_die( esc_html__( 'Select a batch before marking this entry as enrolled.', 'advit-ems' ), '', array( 'response' => 400 ) );
		}
		if ( $batch_id > 0 ) {
			$batch_exists = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}advit_batches WHERE id = %d AND status = 'active' AND is_demo = 0", $batch_id ) );
			if ( 1 !== $batch_exists ) {
				wp_die( esc_html__( 'The selected batch is unavailable.', 'advit-ems' ), '', array( 'response' => 400 ) );
			}
		}

		$now = current_time( 'mysql' );
		$data = array(
			'entry_date' => $date,
			'entry_type' => $type,
			'full_name' => $name,
			'phone' => $phone,
			'email' => $email,
			'course_interest' => $course,
			'purpose' => $purpose,
			'outcome' => $outcome,
			'batch_id' => $batch_id,
			'remarks' => $remarks,
			'updated_by' => get_current_user_id(),
			'updated_at' => $now,
		);
		$table = $wpdb->prefix . 'advit_reception_daily_log';
		if ( $id > 0 ) {
			$exists = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE id = %d", $id ) );
			if ( ! $exists ) {
				wp_die( esc_html__( 'This daily entry no longer exists. Reload the register and try again.', 'advit-ems' ), '', array( 'response' => 404 ) );
			}
			$result = $wpdb->update( $table, $data, array( 'id' => $id ) );
		} else {
			$data['created_by'] = get_current_user_id();
			$data['created_at'] = $now;
			$result = $wpdb->insert( $table, $data );
		}
		if ( false === $result ) {
			error_log( 'ADVIT reception daily-register save failed: ' . $wpdb->last_error );
			wp_die( esc_html__( 'The daily entry could not be saved. Please try again.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		$record_id = $id > 0 ? $id : (int) $wpdb->insert_id;
		advit_audit( $id ? 'reception_daily_entry_updated' : 'reception_daily_entry_created', 'inquiries', $record_id, array( 'entry_type' => $type, 'outcome' => $outcome, 'entry_date' => $date ) );
		if ( 'enrolled' === $outcome ) {
			$sync_error = self::sync_enrolled_student( $name, $phone, $email, $course, $date, $batch_id );
			if ( is_wp_error( $sync_error ) ) {
				wp_die( esc_html( $sync_error->get_error_message() ), '', array( 'response' => 500 ) );
			}
		}
		if ( 0 === $id && 'inquiry' === $type ) {
			$notified = self::notify_super_admins_new_inquiry( $name, $course );
			self::redirect( $notified ? 'inquiry_saved' : 'inquiry_notification_failed', 'advit_daily_notice', 'advit-dashboard-daily-register' );
		}
		self::redirect( 'saved', 'advit_daily_notice', 'advit-dashboard-daily-register' );
	}

	public static function handle_message_send(): void {
		if ( ! self::is_receptionist() ) {
			wp_die( esc_html__( 'Only Reception can start a message to Super Admin.', 'advit-ems' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'advit_reception_message_send' );
		$subject = self::post_text( 'subject', 160 );
		$message = self::post_message();
		if ( '' === $subject || '' === $message ) {
			wp_die( esc_html__( 'Enter a subject and message before sending.', 'advit-ems' ), '', array( 'response' => 400 ) );
		}
		$recipients = self::super_admin_ids();
		if ( empty( $recipients ) ) {
			wp_die( esc_html__( 'No Super Admin account is available to receive this message. Contact the site administrator.', 'advit-ems' ), '', array( 'response' => 503 ) );
		}
		global $wpdb;
		$table = $wpdb->prefix . 'advit_reception_messages';
		$attachment_id = self::handle_message_attachment();
		if ( is_wp_error( $attachment_id ) ) {
			wp_die( esc_html( $attachment_id->get_error_message() ), '', array( 'response' => 400 ) );
		}
		if ( false === $wpdb->query( 'START TRANSACTION' ) ) {
			self::delete_orphaned_attachment( $attachment_id, $table );
			wp_die( esc_html__( 'The message could not be started. Please try again.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		$now = current_time( 'mysql' );
		$inserted = $wpdb->insert(
			$table,
			array( 'thread_id' => 0, 'sender_id' => get_current_user_id(), 'recipient_id' => 0, 'subject' => $subject, 'message' => $message, 'attachment_id' => $attachment_id, 'is_read' => 0, 'created_at' => $now ),
			array( '%d', '%d', '%d', '%s', '%s', '%d', '%d', '%s' )
		);
		$thread_id = (int) $wpdb->insert_id;
		if ( false === $inserted || $thread_id < 1 || false === $wpdb->update( $table, array( 'thread_id' => $thread_id ), array( 'id' => $thread_id ), array( '%d' ), array( '%d' ) ) ) {
			$error = $wpdb->last_error;
			$wpdb->query( 'ROLLBACK' );
			self::delete_orphaned_attachment( $attachment_id, $table );
			error_log( 'ADVIT reception message creation failed: ' . $error );
			wp_die( esc_html__( 'The message could not be saved. Please try again.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		if ( false === $wpdb->query( 'COMMIT' ) ) {
			$wpdb->query( 'ROLLBACK' );
			self::delete_orphaned_attachment( $attachment_id, $table );
			wp_die( esc_html__( 'The message could not be completed. Please try again.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		$notifications_sent = true;
		foreach ( $recipients as $recipient_id ) {
			$notifications_sent = self::insert_notification( $recipient_id, __( 'New Reception message', 'advit-ems' ), $subject, 'reception_message' ) && $notifications_sent;
		}
		if ( ! $notifications_sent ) {
			error_log( 'ADVIT reception message was saved, but one or more Super Admin notifications failed for thread ID ' . $thread_id );
		}
		advit_audit( 'reception_message_sent', 'inquiries', $thread_id );
		self::redirect( $notifications_sent ? 'sent' : 'notification_failed', 'advit_message_notice', 'advit-dashboard-messages', array( 'advit_message_thread' => $thread_id ) );
	}

	public static function handle_message_reply(): void {
		if ( ! self::is_receptionist() && ! self::is_super_admin() ) {
			wp_die( esc_html__( 'You cannot reply to this conversation.', 'advit-ems' ), '', array( 'response' => 403 ) );
		}
		$thread_id = isset( $_POST['thread_id'] ) && is_scalar( $_POST['thread_id'] ) ? absint( $_POST['thread_id'] ) : 0;
		check_admin_referer( 'advit_reception_message_reply_' . $thread_id );
		$message = self::post_message();
		global $wpdb;
		$table = $wpdb->prefix . 'advit_reception_messages';
		$attachment_id = self::handle_message_attachment();
		if ( is_wp_error( $attachment_id ) ) {
			wp_die( esc_html( $attachment_id->get_error_message() ), '', array( 'response' => 400 ) );
		}
		if ( $thread_id < 1 || ( '' === $message && 0 === $attachment_id ) ) {
			wp_die( esc_html__( 'Choose a conversation and enter a reply or add an attachment.', 'advit-ems' ), '', array( 'response' => 400 ) );
		}
		$root = $wpdb->get_row( $wpdb->prepare( "SELECT id, sender_id, subject FROM {$table} WHERE id = %d AND thread_id = id AND recipient_id = 0", $thread_id ) );
		if ( '' !== $wpdb->last_error ) {
			error_log( 'ADVIT reception message authorization query failed: ' . $wpdb->last_error );
			wp_die( esc_html__( 'The conversation could not be verified.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		if ( ! $root || ( self::is_receptionist() && (int) $root->sender_id !== get_current_user_id() ) ) {
			wp_die( esc_html__( 'This conversation is not available to your account.', 'advit-ems' ), '', array( 'response' => 403 ) );
		}
		$recipient_id = self::is_super_admin() ? (int) $root->sender_id : 0;
		$inserted = $wpdb->insert(
			$table,
			array( 'thread_id' => $thread_id, 'sender_id' => get_current_user_id(), 'recipient_id' => $recipient_id, 'subject' => '', 'message' => $message, 'attachment_id' => $attachment_id, 'is_read' => 0, 'created_at' => current_time( 'mysql' ) ),
			array( '%d', '%d', '%d', '%s', '%s', '%d', '%d', '%s' )
		);
		if ( false === $inserted ) {
			error_log( 'ADVIT reception message reply failed: ' . $wpdb->last_error );
			self::delete_orphaned_attachment( $attachment_id, $table );
			wp_die( esc_html__( 'Your reply could not be saved. Please try again.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		if ( self::is_super_admin() ) {
			$notification_sent = self::insert_notification( (int) $root->sender_id, __( 'Super Admin replied', 'advit-ems' ), (string) $root->subject, 'reception_message' );
		} else {
			$notification_sent = true;
			foreach ( self::super_admin_ids() as $admin_id ) {
				$notification_sent = self::insert_notification( $admin_id, __( 'Reception replied', 'advit-ems' ), (string) $root->subject, 'reception_message' ) && $notification_sent;
			}
		}
		if ( ! $notification_sent ) {
			error_log( 'ADVIT reception message reply was saved, but one or more dashboard notifications failed for thread ID ' . $thread_id );
		}
		advit_audit( 'reception_message_replied', 'inquiries', $thread_id );
		self::redirect( $notification_sent ? 'sent' : 'notification_failed', 'advit_message_notice', 'advit-dashboard-messages', array( 'advit_message_thread' => $thread_id ) );
	}

	public static function handle_message_delete(): void {
		if ( ! self::is_receptionist() && ! self::is_super_admin() ) {
			wp_die( esc_html__( 'You cannot delete messages.', 'advit-ems' ), '', array( 'response' => 403 ) );
		}
		$message_id = isset( $_POST['message_id'] ) ? absint( $_POST['message_id'] ) : 0;
		$thread_id = isset( $_POST['thread_id'] ) ? absint( $_POST['thread_id'] ) : 0;
		check_admin_referer( 'advit_reception_message_delete_' . $message_id );
		global $wpdb;
		$table = $wpdb->prefix . 'advit_reception_messages';
		$message = $wpdb->get_row( $wpdb->prepare( "SELECT id, thread_id, sender_id, attachment_id FROM {$table} WHERE id = %d AND thread_id = %d", $message_id, $thread_id ) );
		if ( ! $message ) {
			wp_die( esc_html__( 'This message is no longer available.', 'advit-ems' ), '', array( 'response' => 404 ) );
		}
		if ( self::is_receptionist() && (int) $message->sender_id !== get_current_user_id() ) {
			wp_die( esc_html__( 'Reception can delete only messages sent from its own account.', 'advit-ems' ), '', array( 'response' => 403 ) );
		}
		$deleted = $wpdb->delete( $table, array( 'id' => $message_id, 'thread_id' => $thread_id ), array( '%d', '%d' ) );
		if ( false === $deleted ) {
			wp_die( esc_html__( 'The message could not be deleted.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		self::delete_orphaned_attachment( (int) $message->attachment_id, $table );
		advit_audit( 'reception_message_deleted', 'inquiries', $message_id );
		self::redirect( 'deleted', 'advit_message_notice', 'advit-dashboard-messages', array( 'advit_message_thread' => $thread_id ) );
	}

	public static function handle_message_clear(): void {
		if ( ! self::is_receptionist() && ! self::is_super_admin() ) {
			wp_die( esc_html__( 'You cannot clear conversations.', 'advit-ems' ), '', array( 'response' => 403 ) );
		}
		$thread_id = isset( $_POST['thread_id'] ) ? absint( $_POST['thread_id'] ) : 0;
		check_admin_referer( 'advit_reception_message_clear_' . $thread_id );
		global $wpdb;
		$table = $wpdb->prefix . 'advit_reception_messages';
		$root = $wpdb->get_row( $wpdb->prepare( "SELECT id, sender_id FROM {$table} WHERE id = %d AND thread_id = id", $thread_id ) );
		if ( ! $root ) {
			wp_die( esc_html__( 'This conversation is no longer available.', 'advit-ems' ), '', array( 'response' => 404 ) );
		}
		if ( self::is_receptionist() && (int) $root->sender_id !== get_current_user_id() ) {
			wp_die( esc_html__( 'You cannot clear this conversation.', 'advit-ems' ), '', array( 'response' => 403 ) );
		}
		$attachments = $wpdb->get_col( $wpdb->prepare( "SELECT attachment_id FROM {$table} WHERE thread_id = %d AND attachment_id > 0", $thread_id ) );
		$deleted = $wpdb->delete( $table, array( 'thread_id' => $thread_id ), array( '%d' ) );
		if ( false === $deleted ) {
			wp_die( esc_html__( 'The conversation could not be cleared.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		foreach ( array_unique( array_filter( array_map( 'absint', (array) $attachments ) ) ) as $attachment_id ) {
			self::delete_orphaned_attachment( $attachment_id, $table );
		}
		advit_audit( 'reception_message_thread_cleared', 'inquiries', $thread_id );
		self::redirect( 'cleared', 'advit_message_notice', 'advit-dashboard-messages' );
	}

	public static function handle_live_status(): void {
		if ( ! is_user_logged_in() ) {
			wp_send_json_error( array( 'message' => __( 'Sign in to receive live dashboard updates.', 'advit-ems' ) ), 403 );
		}
		check_ajax_referer( 'advit_reception_live_status', 'nonce' );
		global $wpdb;
		$user_id = get_current_user_id();
		$super_admin = self::is_super_admin();
		$message_table = $wpdb->prefix . 'advit_reception_messages';
		$recipient_id = $super_admin ? 0 : $user_id;
		$unread_messages = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$message_table} WHERE is_read = 0 AND recipient_id = %d", $recipient_id ) );
		$unread_notifications = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}advit_notifications WHERE user_id = %d AND is_read = 0", $user_id ) );
		$inquiry_table = $wpdb->prefix . 'advit_reception_inquiries';
		$summary = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT COUNT(*) AS total,
					SUM(CASE WHEN inquiry_date >= %s THEN 1 ELSE 0 END) AS new_this_month
				FROM {$inquiry_table} WHERE archived = 0",
				current_time( 'Y-m-01' )
			)
		);
		$application_count = (int) $wpdb->get_var(
			"SELECT COUNT(*) FROM {$inquiry_table} WHERE archived = 0 AND status IN ('application_submitted','interview')"
		);
		$overdue = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$wpdb->prefix}advit_reception_followup_tasks t INNER JOIN {$inquiry_table} i ON i.id = t.inquiry_id WHERE i.archived = 0 AND t.status = 'pending' AND t.due_date < %s",
				current_time( 'Y-m-d' )
			)
		);
		$latest_message = (string) $wpdb->get_var(
			$wpdb->prepare( "SELECT MAX(id) FROM {$message_table} WHERE recipient_id = %d", $recipient_id )
		);
		$latest_unread_thread = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT thread_id FROM {$message_table} WHERE recipient_id = %d AND is_read = 0 AND thread_id > 0 ORDER BY id DESC LIMIT 1",
				$recipient_id
			)
		);
		$latest_inquiry = (string) $wpdb->get_var( "SELECT MAX(updated_at) FROM {$inquiry_table}" );
		$latest_notification = (string) $wpdb->get_var( $wpdb->prepare(
			"SELECT MAX(created_at) FROM {$wpdb->prefix}advit_notifications WHERE user_id = %d",
			$user_id
		) );
		wp_send_json_success( array(
			'total_inquiries' => (int) ( $summary->total ?? 0 ),
			'new_this_month' => (int) ( $summary->new_this_month ?? 0 ),
			'application_count' => $application_count,
			'overdue' => $overdue,
			'unread_messages' => $unread_messages,
			'unread_notifications' => $unread_notifications,
			'latest_message' => $latest_message,
			'latest_unread_thread' => $latest_unread_thread,
			'latest_inquiry' => $latest_inquiry,
			'latest_notification' => $latest_notification,
			'server_time' => current_time( 'mysql' ),
		) );
	}

	private static function handle_message_attachment() {
		$file = isset( $_FILES['attachment'] ) && is_array( $_FILES['attachment'] ) ? $_FILES['attachment'] : array();
		$file_error = isset( $file['error'] ) ? (int) $file['error'] : UPLOAD_ERR_NO_FILE;
		if ( UPLOAD_ERR_NO_FILE === $file_error ) {
			return 0;
		}
		if ( UPLOAD_ERR_OK !== $file_error ) {
			return new WP_Error( 'advit_message_attachment_upload', __( 'The attachment upload did not complete. Please try again or choose a smaller file.', 'advit-ems' ) );
		}
		$allowed_mimes = array(
			'jpg|jpeg|jpe' => 'image/jpeg',
			'png' => 'image/png',
			'gif' => 'image/gif',
			'webp' => 'image/webp',
			'mp4|m4v' => 'video/mp4',
			'webm' => 'video/webm',
			'mov|qt' => 'video/quicktime',
			'ogv' => 'video/ogg',
			'pdf' => 'application/pdf',
			'doc' => 'application/msword',
			'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
			'xls' => 'application/vnd.ms-excel',
			'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
			'csv' => 'text/csv',
			'ppt' => 'application/vnd.ms-powerpoint',
			'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
			'txt' => 'text/plain',
		);
		$max_size = (int) wp_max_upload_size();
		if ( $max_size > 0 && (int) ( $file['size'] ?? 0 ) > $max_size ) {
			return new WP_Error( 'advit_message_attachment_size', __( 'The attachment is larger than this site allows. Choose a smaller file.', 'advit-ems' ) );
		}
		$file_type = wp_check_filetype_and_ext(
			(string) ( $file['tmp_name'] ?? '' ),
			(string) ( $file['name'] ?? '' ),
			$allowed_mimes
		);
		if ( empty( $file_type['type'] ) || ! in_array( $file_type['type'], $allowed_mimes, true ) ) {
			return new WP_Error( 'advit_message_attachment_type', __( 'Attach an image, video, PDF, Word, Excel, PowerPoint, CSV, or text file.', 'advit-ems' ) );
		}
		if ( ! function_exists( 'media_handle_upload' ) ) {
			require_once ABSPATH . 'wp-admin/includes/image.php';
			require_once ABSPATH . 'wp-admin/includes/file.php';
			require_once ABSPATH . 'wp-admin/includes/media.php';
		}
		$attachment_id = media_handle_upload(
			'attachment',
			0,
			array(),
			array( 'mimes' => $allowed_mimes, 'test_form' => false )
		);
		if ( is_wp_error( $attachment_id ) ) {
			return $attachment_id;
		}
		if ( (int) $attachment_id < 1 ) {
			return new WP_Error( 'advit_message_attachment_failed', __( 'The attachment could not be saved. Please try again.', 'advit-ems' ) );
		}
		return (int) $attachment_id;
	}

	private static function delete_orphaned_attachment( int $attachment_id, string $table ): void {
		if ( $attachment_id < 1 ) {
			return;
		}
		global $wpdb;
		$in_use = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE attachment_id = %d", $attachment_id ) );
		if ( 0 === $in_use ) {
			wp_delete_attachment( $attachment_id, true );
		}
	}

	private static function insert_notification( int $user_id, string $title, string $message, string $type ): bool {
		global $wpdb;
		$sections = array(
			'reception_inquiry' => 'inquiries',
			'reception_message' => 'messages',
			'public_booking' => 'public-bookings',
			'event_booking' => 'event-bookings',
		);
		$section = $sections[ $type ] ?? 'messages';
		$inserted = $wpdb->insert(
			$wpdb->prefix . 'advit_notifications',
			array(
				'user_id' => $user_id,
				'title' => $title,
				'message' => mb_substr( $message, 0, 500 ),
				'link' => 'role-dashboard/#advit-dashboard-' . $section,
				'type' => $type,
				'is_read' => 0,
				'created_at' => current_time( 'mysql' ),
			),
			array( '%d', '%s', '%s', '%s', '%s', '%d', '%s' )
		);
		if ( false === $inserted ) {
			error_log( 'ADVIT dashboard notification insert failed for user #' . $user_id . ': ' . $wpdb->last_error );
		}
		return false !== $inserted;
	}

	private static function super_admin_ids(): array {
		$users = get_users(
			array(
				'role__in' => array( 'advit_super_admin', 'administrator' ),
				'fields' => 'ID',
				'number' => -1,
			)
		);
		return array_values( array_unique( array_filter( array_map( 'absint', (array) $users ) ) ) );
	}

	private static function can_use_reception_workspace(): bool {
		return self::is_receptionist() || self::is_super_admin();
	}

	private static function require_reception_user(): void {
		if ( ! self::can_use_reception_workspace() ) {
			wp_die( esc_html__( 'Forbidden', 'advit-ems' ), '', array( 'response' => 403 ) );
		}
	}

	private static function is_receptionist(): bool {
		return is_user_logged_in() && in_array( 'advit_receptionist', (array) wp_get_current_user()->roles, true );
	}

	private static function is_super_admin(): bool {
		return is_user_logged_in() && ! empty( array_intersect( array( 'advit_super_admin', 'administrator' ), (array) wp_get_current_user()->roles ) );
	}

	private static function query_date( string $key ): string {
		$value = isset( $_GET[ $key ] ) && is_string( $_GET[ $key ] ) ? sanitize_text_field( wp_unslash( $_GET[ $key ] ) ) : '';
		return self::valid_date( $value ) ? $value : '';
	}

	private static function post_text( string $key, int $max_length ): string {
		$value = isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : '';
		return mb_substr( $value, 0, $max_length );
	}

	private static function post_message(): string {
		$value = isset( $_POST['message'] ) && is_string( $_POST['message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['message'] ) ) : '';
		return mb_substr( trim( $value ), 0, 4000 );
	}

	private static function valid_date( string $date ): bool {
		$parsed = DateTimeImmutable::createFromFormat( '!Y-m-d', $date, wp_timezone() );
		return $parsed instanceof DateTimeImmutable && $parsed->format( 'Y-m-d' ) === $date;
	}

	private static function redirect( string $notice, string $parameter, string $anchor, array $extra_args = array() ): void {
		$return_to = wp_get_referer();
		$fallback = self::dashboard_url();
		$url = wp_validate_redirect( $return_to ?: $fallback, $fallback );
		$args = array_merge( array( $parameter => $notice ), $extra_args );
		wp_safe_redirect( add_query_arg( $args, remove_query_arg( array( $parameter, 'advit_daily_edit' ), $url ) ) . '#' . $anchor );
		exit;
	}

	private static function dashboard_url(): string {
		$page = get_page_by_path( 'role-dashboard' );
		return $page ? (string) get_permalink( $page ) : home_url( '/role-dashboard/' );
	}
}
