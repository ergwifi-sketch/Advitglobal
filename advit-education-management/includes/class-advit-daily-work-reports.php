<?php
/**
 * Shared daily staff work reports.
 *
 * @package Advit_EMS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Advit_Daily_Work_Reports {

	public static function init(): void {
		add_action( 'admin_post_advit_daily_work_report_save', array( __CLASS__, 'handle_save' ) );
	}

	public static function can_use(): bool {
		$user = wp_get_current_user();
		$roles = (array) $user->roles;
		return (bool) array_intersect(
			array( 'administrator', 'advit_super_admin', 'advit_admin', 'advit_finance_admin', 'advit_staff_admin', 'advit_teacher', 'advit_receptionist' ),
			$roles
		);
	}

	public static function render_dashboard_panel( string $view_role, WP_User $user ): void {
		if ( ! self::can_use() ) {
			return;
		}

		global $wpdb;
		$table = $wpdb->prefix . 'advit_daily_work_reports';
		$today = current_time( 'Y-m-d' );
		$selected_date = isset( $_GET['work_report_date'] ) && is_string( $_GET['work_report_date'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', wp_unslash( $_GET['work_report_date'] ) )
			? sanitize_text_field( wp_unslash( $_GET['work_report_date'] ) )
			: $today;
		$is_admin_view = in_array( 'administrator', (array) $user->roles, true ) || in_array( 'advit_super_admin', (array) $user->roles, true ) || in_array( 'advit_admin', (array) $user->roles, true );
		$selected_user = $is_admin_view && isset( $_GET['work_report_user'] ) ? absint( $_GET['work_report_user'] ) : (int) $user->ID;
		if ( ! $is_admin_view ) {
			$selected_user = (int) $user->ID;
		}

		self::sync_automatic_entries( $selected_date );

		$staff = get_users(
			array(
				'role__in' => array( 'advit_super_admin', 'advit_admin', 'advit_finance_admin', 'advit_staff_admin', 'advit_teacher', 'advit_receptionist' ),
				'orderby' => 'display_name',
				'order' => 'ASC',
				'number' => 300,
			)
		);
		$admin_ids = array_map( 'absint', wp_list_pluck( $staff, 'ID' ) );
		if ( in_array( 'administrator', (array) $user->roles, true ) ) {
			$admin_ids[] = (int) $user->ID;
		}

		$where = array( 'report_date = %s' );
		$params = array( $selected_date );
		if ( $is_admin_view && $selected_user > 0 ) {
			$where[] = 'user_id = %d';
			$params[] = $selected_user;
		} elseif ( $is_admin_view ) {
			$where[] = '1 = 1';
		} else {
			$where[] = 'user_id = %d';
			$params[] = (int) $user->ID;
		}
		$sql = "SELECT * FROM {$table} WHERE " . implode( ' AND ', $where ) . ' ORDER BY created_at DESC, id DESC';
		$rows = $wpdb->get_results( $wpdb->prepare( $sql, $params ) );
		$automatic_count = 0;
		$manual_count = 0;
		foreach ( (array) $rows as $row ) {
			$automatic_count += 'automatic' === (string) $row->source ? 1 : 0;
			$manual_count += 'manual' === (string) $row->source ? 1 : 0;
		}

		$base_url = remove_query_arg( array( 'work_report_date', 'work_report_user' ), get_permalink() ?: home_url( '/' ) );
		?>
		<section class="advit-portal-card advit-work-report" id="advit-daily-work-report">
			<div class="advit-management-heading">
				<div><span class="advit-management-eyebrow"><?php esc_html_e( 'DAILY WORK REPORT', 'advit-ems' ); ?></span><h2><?php esc_html_e( 'Staff activity summary', 'advit-ems' ); ?></h2></div>
			</div>
			<form class="advit-portal-form advit-management-filter" method="get" action="<?php echo esc_url( $base_url ); ?>">
				<label><?php esc_html_e( 'Report date', 'advit-ems' ); ?><input type="date" name="work_report_date" value="<?php echo esc_attr( $selected_date ); ?>"></label>
				<?php if ( $is_admin_view ) : ?>
					<label><?php esc_html_e( 'Staff member', 'advit-ems' ); ?>
						<select name="work_report_user">
							<option value="0"><?php esc_html_e( 'All staff', 'advit-ems' ); ?></option>
							<?php foreach ( $staff as $staff_user ) : ?>
								<option value="<?php echo esc_attr( (string) $staff_user->ID ); ?>" <?php selected( $selected_user, (int) $staff_user->ID ); ?>><?php echo esc_html( $staff_user->display_name ); ?></option>
							<?php endforeach; ?>
						</select>
					</label>
				<?php endif; ?>
				<button class="advit-portal-button" type="submit"><?php esc_html_e( 'View report', 'advit-ems' ); ?></button>
			</form>

			<div class="advit-crm-kpis advit-daily-kpis">
				<article><span><?php esc_html_e( 'Total entries', 'advit-ems' ); ?></span><strong><?php echo esc_html( number_format_i18n( count( (array) $rows ) ) ); ?></strong></article>
				<article><span><?php esc_html_e( 'Website/automatic', 'advit-ems' ); ?></span><strong><?php echo esc_html( number_format_i18n( $automatic_count ) ); ?></strong></article>
				<article><span><?php esc_html_e( 'Manual entries', 'advit-ems' ); ?></span><strong><?php echo esc_html( number_format_i18n( $manual_count ) ); ?></strong></article>
				<article><span><?php esc_html_e( 'Staff shown', 'advit-ems' ); ?></span><strong><?php echo esc_html( $is_admin_view ? esc_html__( 'Filtered', 'advit-ems' ) : esc_html__( 'Self', 'advit-ems' ) ); ?></strong></article>
			</div>

			<details class="advit-management-form">
				<summary><?php esc_html_e( 'Add manual daily work', 'advit-ems' ); ?></summary>
				<form class="advit-portal-form advit-management-grid" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<?php wp_nonce_field( 'advit_daily_work_report_save' ); ?>
					<input type="hidden" name="action" value="advit_daily_work_report_save">
					<input type="hidden" name="return_to" value="<?php echo esc_url( add_query_arg( array( 'work_report_date' => $selected_date, 'work_report_user' => $selected_user ), $base_url ) . '#advit-daily-work-report' ); ?>">
					<label><?php esc_html_e( 'Date', 'advit-ems' ); ?><input type="date" name="report_date" value="<?php echo esc_attr( $selected_date ); ?>" required></label>
					<label><?php esc_html_e( 'Work type', 'advit-ems' ); ?><input name="title" maxlength="180" required></label>
					<label class="advit-management-wide"><?php esc_html_e( 'Details / result', 'advit-ems' ); ?><textarea name="details" rows="3" maxlength="2000" required></textarea></label>
					<div class="advit-management-actions advit-management-wide"><button class="advit-portal-button" type="submit"><?php esc_html_e( 'Save to report', 'advit-ems' ); ?></button></div>
				</form>
			</details>

			<div class="advit-portal-table-wrap advit-management-table-wrap">
				<table class="advit-portal-table advit-management-table">
					<thead><tr><th><?php esc_html_e( 'Staff', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Time', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Work', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Details', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Source', 'advit-ems' ); ?></th></tr></thead>
					<tbody>
						<?php if ( empty( $rows ) ) : ?>
							<tr><td colspan="5"><?php esc_html_e( 'No work report entries for this date/filter.', 'advit-ems' ); ?></td></tr>
						<?php else : ?>
							<?php foreach ( $rows as $row ) : ?>
								<?php $staff_member = get_userdata( (int) $row->user_id ); ?>
								<tr>
									<td><?php echo esc_html( $staff_member ? $staff_member->display_name : '#' . (int) $row->user_id ); ?></td>
									<td><?php echo esc_html( substr( (string) $row->created_at, 11, 5 ) ); ?></td>
									<td><strong><?php echo esc_html( (string) $row->title ); ?></strong></td>
									<td><?php echo esc_html( (string) $row->details ); ?></td>
									<td><?php echo esc_html( 'automatic' === (string) $row->source ? __( 'Website / automatic', 'advit-ems' ) : __( 'Manual', 'advit-ems' ) ); ?></td>
								</tr>
							<?php endforeach; ?>
						<?php endif; ?>
					</tbody>
				</table>
			</div>
		</section>
		<?php
	}

	public static function handle_save(): void {
		if ( ! self::can_use() ) {
			wp_die( esc_html__( 'Forbidden', 'advit-ems' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'advit_daily_work_report_save' );
		$date = sanitize_text_field( self::post_string( 'report_date' ) );
		$title = sanitize_text_field( self::post_string( 'title' ) );
		$details = sanitize_textarea_field( self::post_string( 'details' ) );
		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) || '' === $title || '' === $details ) {
			wp_die( esc_html__( 'Enter a valid date, work type, and details.', 'advit-ems' ), '', array( 'response' => 400 ) );
		}
		global $wpdb;
		$wpdb->insert(
			$wpdb->prefix . 'advit_daily_work_reports',
			array(
				'report_date' => $date,
				'user_id' => get_current_user_id(),
				'source' => 'manual',
				'audit_id' => 0,
				'module' => 'manual',
				'action' => 'daily_work',
				'title' => $title,
				'details' => $details,
				'object_id' => 0,
				'created_at' => current_time( 'mysql'),
			)
		);
		advit_audit( 'daily_work_report_saved', 'staff', 0, array( 'report_date' => $date, 'title' => $title ) );
		$return_to = isset( $_POST['return_to'] ) && is_string( $_POST['return_to'] ) ? wp_validate_redirect( wp_unslash( $_POST['return_to'] ), home_url( '/' ) ) : home_url( '/' );
		wp_safe_redirect( $return_to );
		exit;
	}

	private static function sync_automatic_entries( string $date ): void {
		global $wpdb;
		$audit_table = $wpdb->prefix . 'advit_audit_logs';
		$report_table = $wpdb->prefix . 'advit_daily_work_reports';
		$next_date = wp_date( 'Y-m-d', strtotime( $date . ' +1 day' ) );
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id, actor_id, module, action, object_id, diff_json, created_at FROM {$audit_table} WHERE created_at >= %s AND created_at < %s ORDER BY id ASC",
				$date . ' 00:00:00',
				$next_date . ' 00:00:00'
			)
		);
		foreach ( (array) $rows as $audit ) {
			$user = get_userdata( (int) $audit->actor_id );
			if ( ! $user || ! array_intersect( array( 'administrator', 'advit_super_admin', 'advit_admin', 'advit_finance_admin', 'advit_staff_admin', 'advit_teacher', 'advit_receptionist' ), (array) $user->roles ) ) {
				continue;
			}
			$exists = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$report_table} WHERE source = 'automatic' AND audit_id = %d", (int) $audit->id ) );
			if ( $exists ) {
				continue;
			}
			$diff = json_decode( (string) $audit->diff_json, true );
			$details = is_array( $diff ) ? wp_json_encode( $diff, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) : '';
			$title = ucwords( str_replace( '_', ' ', (string) $audit->action ) );
			$wpdb->insert(
				$report_table,
				array(
					'report_date' => substr( (string) $audit->created_at, 0, 10 ),
					'user_id' => (int) $audit->actor_id,
					'source' => 'automatic',
					'audit_id' => (int) $audit->id,
					'module' => (string) $audit->module,
					'action' => (string) $audit->action,
					'title' => $title,
					'details' => '' !== $details ? $details : sprintf( __( 'Automatic %1$s activity in %2$s', 'advit-ems' ), (string) $audit->action, (string) $audit->module ),
					'object_id' => (int) $audit->object_id,
					'created_at' => (string) $audit->created_at,
				)
			);
		}
	}

	private static function post_string( string $key ): string {
		$value = $_POST[ $key ] ?? '';
		return is_string( $value ) ? sanitize_text_field( wp_unslash( $value ) ) : '';
	}
}
