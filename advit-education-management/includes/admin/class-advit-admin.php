<?php
/**
 * Main ADVIT EMS Admin Menu, Overview, Inquiries, Permission Matrix, and Audit Viewer.
 *
 * @package Advit_EMS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers ADVIT EMS admin menus, assets, and core management screens.
 */
class Advit_Admin {

	/**
	 * Hook into WordPress admin lifecycle.
	 *
	 * @return void
	 */
	public static function init(): void {
		add_action( 'admin_menu', array( __CLASS__, 'register_menus' ), 1 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
		add_action( 'admin_post_advit_save_permission_matrix', array( __CLASS__, 'handle_save_matrix' ) );
		add_action( 'admin_post_advit_archive_audit_logs', array( __CLASS__, 'handle_archive_audit_logs' ) );
	}

	/**
	 * Register top-level ADVIT EMS menu and single non-duplicated submenus.
	 *
	 * @return void
	 */
	public static function register_menus(): void {
		add_menu_page(
			__( 'ADVIT EMS', 'advit-ems' ),
			__( 'ADVIT EMS', 'advit-ems' ),
			'advit_ems_access',
			'advit-ems',
			array( __CLASS__, 'render_overview' ),
			'dashicons-welcome-learn-more',
			26
		);

		add_submenu_page(
			'advit-ems',
			__( 'EMS Overview', 'advit-ems' ),
			__( 'Overview', 'advit-ems' ),
			'advit_ems_access',
			'advit-ems',
			array( __CLASS__, 'render_overview' )
		);

		add_submenu_page(
			'advit-ems',
			__( 'Demo Import', 'advit-ems' ),
			__( 'Demo Import', 'advit-ems' ),
			'advit_ems_access',
			'advit-ems-demo-import',
			array( __CLASS__, 'render_demo_import' )
		);

		if ( advit_user_can( 'website', 'view' ) ) {
			add_submenu_page(
				'advit-ems',
				__( 'Website Settings & Content Manager', 'advit-ems' ),
				__( 'Website', 'advit-ems' ),
				'advit_website_view',
				'advit-ems-website',
				array( 'Advit_Website_Admin', 'render_page' )
			);
		}

		if ( advit_user_can( 'inquiries', 'view' ) ) {
			add_submenu_page(
				'advit-ems',
				__( 'Inquiries & Admissions', 'advit-ems' ),
				__( 'Inquiries', 'advit-ems' ),
				'advit_ems_access',
				'advit-ems-inquiries',
				array( __CLASS__, 'render_inquiries' )
			);
		}

		if ( current_user_can( 'advit_manage_staff' ) ) {
			add_submenu_page(
				'advit-ems',
				__( 'Staff & Permission Matrix', 'advit-ems' ),
				__( 'Permissions', 'advit-ems' ),
				'advit_manage_staff',
				'advit-ems-permissions',
				array( __CLASS__, 'render_permissions' )
			);
		}

		if ( advit_user_can( 'audit_logs', 'view' ) ) {
			add_submenu_page(
				'advit-ems',
				__( 'Audit Logs', 'advit-ems' ),
				__( 'Audit Logs', 'advit-ems' ),
				'advit_view_audit',
				'advit-ems-audit',
				array( __CLASS__, 'render_audit_logs' )
			);
		}
	}

	/**
	 * Enqueue admin CSS/JS only on ADVIT EMS screens.
	 *
	 * @param string $hook Current admin screen hook.
	 * @return void
	 */
	public static function enqueue_assets( string $hook ): void {
		if ( ! str_contains( $hook, 'advit-ems' ) ) {
			return;
		}

		wp_enqueue_media();
		wp_enqueue_style(
			'advit-ems-admin',
			ADVIT_EMS_URL . 'includes/admin/assets/admin.css',
			array(),
			ADVIT_EMS_VERSION
		);
		wp_enqueue_script(
			'advit-ems-admin',
			ADVIT_EMS_URL . 'includes/admin/assets/admin.js',
			array(),
			ADVIT_EMS_VERSION,
			true
		);
		wp_localize_script(
			'advit-ems-admin',
			'advitEmsAdmin',
			array(
				'unsavedPrompt' => __( 'You have unsaved changes. Are you sure you want to leave this page?', 'advit-ems' ),
				'mediaTitle'    => __( 'Select Brand or Section Image', 'advit-ems' ),
				'mediaButton'   => __( 'Use Image', 'advit-ems' ),
				'mediaUploadUrl' => admin_url( 'admin-ajax.php' ),
				'mediaUploadNonce' => wp_create_nonce( 'media-form' ),
				'captureFrameSaving' => __( 'Saving thumbnail…', 'advit-ems' ),
				'captureFrameSaved' => __( 'Thumbnail saved. Save website settings to apply it.', 'advit-ems' ),
				'captureFrameError' => __( 'The thumbnail could not be created or uploaded. Try another frame or upload an image.', 'advit-ems' ),
			)
		);
	}

	/**
	 * Render EMS Overview screen using real database counts.
	 *
	 * @return void
	 */
	public static function render_overview(): void {
		if ( ! current_user_can( 'advit_ems_access' ) && ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Forbidden', 'advit-ems' ), '', array( 'response' => 403 ) );
		}

		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$students_count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM `{$wpdb->prefix}advit_students` WHERE archived = 0" );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$inquiries_new = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM `{$wpdb->prefix}advit_inquiries` WHERE status = %s", 'new' ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$audit_count    = (int) $wpdb->get_var( "SELECT COUNT(*) FROM `{$wpdb->prefix}advit_audit_logs`" );
		$teachers_count = (int) ( wp_count_posts( 'advit_teacher' )->publish ?? 0 );
		?>
		<div class="wrap advit-ems-wrap" id="advit-ems-dashboard">
			<div class="advit-ems-header">
				<div>
					<h1><?php esc_html_e( 'ADVIT Global Education — EMS Overview', 'advit-ems' ); ?></h1>
					<p class="description"><?php esc_html_e( 'Live database summary for Nepal operations (NPR • Asia/Kathmandu).', 'advit-ems' ); ?></p>
				</div>
				<div>
					<button type="button" class="button" id="advit-theme-toggle"><?php esc_html_e( 'Toggle Dark Mode', 'advit-ems' ); ?></button>
					<?php if ( advit_user_can( 'website', 'view' ) ) : ?>
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=advit-ems-website' ) ); ?>" class="button button-primary"><?php esc_html_e( 'Open Website Manager', 'advit-ems' ); ?></a>
					<?php endif; ?>
				</div>
			</div>

			<?php
			$demo_notice = get_transient( 'advit_demo_import_notice' );
			if ( is_array( $demo_notice ) ) :
				delete_transient( 'advit_demo_import_notice' );
				?>
				<div class="notice notice-success inline"><p><?php echo esc_html( sprintf( __( 'Demo content import finished. Created %1$d pages/posts, %2$d sample teachers, %3$d sample testimonials, and %4$d demo student records. Demo records are labeled and no fake payment income was added.', 'advit-ems' ), (int) ( $demo_notice['pages'] ?? 0 ), (int) ( $demo_notice['teachers'] ?? 0 ), (int) ( $demo_notice['testimonials'] ?? 0 ), (int) ( $demo_notice['students'] ?? 0 ) ) ); ?></p></div>
			<?php endif; ?>

			<div class="advit-kpi-grid">
				<div class="advit-kpi-card">
					<span class="advit-kpi-label"><?php esc_html_e( 'Active Students', 'advit-ems' ); ?></span>
					<strong class="advit-kpi-value"><?php echo esc_html( (string) $students_count ); ?></strong>
				</div>
				<div class="advit-kpi-card">
					<span class="advit-kpi-label"><?php esc_html_e( 'New Inquiries', 'advit-ems' ); ?></span>
					<strong class="advit-kpi-value"><?php echo esc_html( (string) $inquiries_new ); ?></strong>
				</div>
				<div class="advit-kpi-card">
					<span class="advit-kpi-label"><?php esc_html_e( 'Published Teachers', 'advit-ems' ); ?></span>
					<strong class="advit-kpi-value"><?php echo esc_html( (string) $teachers_count ); ?></strong>
				</div>
				<div class="advit-kpi-card">
					<span class="advit-kpi-label"><?php esc_html_e( 'Audit Chain Records', 'advit-ems' ); ?></span>
					<strong class="advit-kpi-value"><?php echo esc_html( (string) $audit_count ); ?></strong>
				</div>
			</div>
			<?php if ( current_user_can( 'manage_options' ) || advit_user_can( 'settings', 'add' ) ) : ?>
				<div class="advit-ems-card">
					<h2><?php esc_html_e( 'Demo website setup', 'advit-ems' ); ?></h2>
					<p><?php esc_html_e( 'Add the public page templates, sample blog posts, IELTS/PTE study outlines, online-class examples, mock test, navigation and clearly marked sample student records. This does not overwrite existing pages or add fake payment/expense totals.', 'advit-ems' ); ?></p>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('<?php echo esc_js( __( 'Import the ADVIT demo website content? Existing pages and posts will be kept.', 'advit-ems' ) ); ?>');">
						<?php wp_nonce_field( 'advit_import_demo' ); ?>
						<input type="hidden" name="action" value="advit_import_demo" />
						<button class="button button-primary"><?php esc_html_e( 'Import demo content', 'advit-ems' ); ?></button>
					</form>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Render the persistent demo-import screen.
	 *
	 * @return void
	 */
	public static function render_demo_import(): void {
		if ( ! current_user_can( 'manage_options' ) && ! advit_user_can( 'settings', 'add' ) ) {
			wp_die( esc_html__( 'Forbidden', 'advit-ems' ), '', array( 'response' => 403 ) );
		}

		$demo_notice = get_transient( 'advit_demo_import_notice' );
		if ( is_array( $demo_notice ) ) {
			delete_transient( 'advit_demo_import_notice' );
			?>
			<div class="notice <?php echo ! empty( $demo_notice['menu_ready'] ) ? 'notice-success' : 'notice-warning'; ?> is-dismissible">
				<p><?php echo esc_html( sprintf( __( 'Demo import finished: %1$d pages/posts, %2$d sample teachers, %3$d sample testimonials, and %4$d demo student records. Existing content and settings were kept.', 'advit-ems' ), (int) ( $demo_notice['pages'] ?? 0 ), (int) ( $demo_notice['teachers'] ?? 0 ), (int) ( $demo_notice['testimonials'] ?? 0 ), (int) ( $demo_notice['students'] ?? 0 ) ) ); ?></p>
				<?php if ( empty( $demo_notice['menu_ready'] ) ) : ?>
					<p><?php esc_html_e( 'Some navigation items could not be added. Check the PHP error log, then run the import again to add any missing items.', 'advit-ems' ); ?></p>
				<?php endif; ?>
			</div>
			<?php
		}
		?>
		<div class="wrap advit-ems-wrap">
			<h1><?php esc_html_e( 'ADVIT Demo Import', 'advit-ems' ); ?></h1>
			<div class="advit-ems-card">
				<h2><?php esc_html_e( 'Add starter pages and sample content', 'advit-ems' ); ?></h2>
				<p><?php esc_html_e( 'Create missing public pages and templates, sample blog posts, study outlines, learning resources, example class schedules, navigation links, and clearly labeled sample records.', 'advit-ems' ); ?></p>
				<p><strong><?php esc_html_e( 'Safe to run again:', 'advit-ems' ); ?></strong> <?php esc_html_e( 'Existing page text, templates, website settings, menu items, and records are kept. Only missing demo items are added.', 'advit-ems' ); ?></p>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('<?php echo esc_js( __( 'Add any missing ADVIT demo pages and content? Existing settings and content will be kept.', 'advit-ems' ) ); ?>');">
					<?php wp_nonce_field( 'advit_import_demo' ); ?>
					<input type="hidden" name="action" value="advit_import_demo" />
					<button class="button button-primary button-large"><?php esc_html_e( 'Import missing demo content', 'advit-ems' ); ?></button>
				</form>
			</div>
		</div>
		<?php
	}

	/**
	 * Render Inquiries & Online Admissions table.
	 *
	 * @return void
	 */
	public static function render_inquiries(): void {
		Advit_Roles::require_capability( 'inquiries', 'view' );
		$rows     = Advit_Inquiries::list_recent( 100 );
		$can_edit = advit_user_can( 'inquiries', 'edit' );
		?>
		<div class="wrap advit-ems-wrap">
			<h1><?php esc_html_e( 'Inquiries, Online Admissions & Portal Access Requests', 'advit-ems' ); ?></h1>
			<?php if ( empty( $rows ) ) : ?>
				<div class="advit-ems-card"><p><?php esc_html_e( 'No inquiries submitted yet.', 'advit-ems' ); ?></p></div>
			<?php else : ?>
				<table class="wp-list-table widefat fixed striped">
					<thead>
						<tr>
							<th><?php esc_html_e( 'ID', 'advit-ems' ); ?></th>
							<th><?php esc_html_e( 'Type', 'advit-ems' ); ?></th>
							<th><?php esc_html_e( 'Applicant', 'advit-ems' ); ?></th>
							<th><?php esc_html_e( 'Contact', 'advit-ems' ); ?></th>
							<th><?php esc_html_e( 'Course / Country', 'advit-ems' ); ?></th>
							<th><?php esc_html_e( 'Message', 'advit-ems' ); ?></th>
							<th><?php esc_html_e( 'Status', 'advit-ems' ); ?></th>
							<th><?php esc_html_e( 'Submitted (NPT)', 'advit-ems' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $rows as $row ) : ?>
							<tr>
								<td>#<?php echo esc_html( (string) $row['id'] ); ?></td>
								<td><code><?php echo esc_html( (string) $row['inquiry_type'] ); ?></code></td>
								<td><strong><?php echo esc_html( (string) $row['full_name'] ); ?></strong></td>
								<td>
									<?php if ( '' !== (string) $row['phone'] ) : ?>
										<a href="<?php echo esc_url( 'tel:' . preg_replace( '/[^0-9+]/', '', (string) $row['phone'] ) ); ?>"><?php echo esc_html( (string) $row['phone'] ); ?></a>
										<?php $whatsapp_digits = preg_replace( '/\D+/', '', (string) $row['phone'] ); ?>
										<?php if ( '' !== (string) $whatsapp_digits ) : ?>
											<br /><a href="<?php echo esc_url( 'https://wa.me/' . $whatsapp_digits ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'WhatsApp', 'advit-ems' ); ?></a>
										<?php endif; ?>
									<?php endif; ?>
									<?php if ( '' !== (string) $row['email'] ) : ?>
										<br /><a href="<?php echo esc_url( 'mailto:' . sanitize_email( (string) $row['email'] ) ); ?>"><?php echo esc_html( (string) $row['email'] ); ?></a>
									<?php endif; ?>
								</td>
								<td>
									<?php echo esc_html( (string) $row['course_interest'] ); ?>
									<?php if ( ! empty( $row['target_country'] ) ) : ?>
										<br /><small><?php echo esc_html( (string) $row['target_country'] ); ?></small>
									<?php endif; ?>
								</td>
								<td><?php echo esc_html( (string) $row['message'] ); ?></td>
								<td>
									<?php echo self::status_badge( (string) $row['status'] ); ?>
									<?php if ( $can_edit ) : ?>
										<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:flex;flex-wrap:wrap;align-items:center;gap:4px;margin-top:6px;">
											<?php wp_nonce_field( 'advit_update_inquiry_status' ); ?>
											<input type="hidden" name="action" value="advit_update_inquiry_status" />
											<input type="hidden" name="inquiry_id" value="<?php echo esc_attr( (string) $row['id'] ); ?>" />
											<select name="status">
												<?php foreach ( array( 'new', 'contacted', 'enrolled', 'approved', 'rejected', 'closed' ) as $st ) : ?>
													<option value="<?php echo esc_attr( $st ); ?>" <?php selected( (string) $row['status'], $st ); ?>><?php echo esc_html( ucfirst( $st ) ); ?></option>
												<?php endforeach; ?>
											</select>
											<button type="submit" class="button button-small"><?php esc_html_e( 'Save', 'advit-ems' ); ?></button>
										</form>
									<?php endif; ?>
								</td>
								<td><?php echo esc_html( (string) $row['created_at'] ); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Render Role & Module Permission Matrix screen.
	 *
	 * @return void
	 */
	public static function render_permissions(): void {
		Advit_Roles::require_capability( 'staff', 'view' );

		$modules = Advit_Roles::get_modules();
		$actions = Advit_Roles::get_actions();
		$matrix  = Advit_Roles::get_matrix();
		$roles   = array(
			'advit_super_admin'   => __( 'Super Admin', 'advit-ems' ),
			'advit_admin'         => __( 'ADVIT Admin', 'advit-ems' ),
			'advit_finance_admin' => __( 'Finance Admin', 'advit-ems' ),
			'advit_staff_admin'   => __( 'Staff Admin', 'advit-ems' ),
			'advit_receptionist'  => __( 'Reception', 'advit-ems' ),
			'advit_teacher'       => __( 'Teacher', 'advit-ems' ),
			'advit_student'       => __( 'Student', 'advit-ems' ),
		);
		$can_edit = advit_user_can( 'staff', 'edit' );
		?>
		<div class="wrap advit-ems-wrap">
			<h1><?php esc_html_e( 'Role-Based Permission Matrix', 'advit-ems' ); ?></h1>
			<p class="description">
				<?php esc_html_e( 'Super Admin always has full permissions. Customize granular View/Add/Edit/Delete/Approve/Export access for all other roles. Website capabilities (advit_website_view, advit_website_edit) sync automatically.', 'advit-ems' ); ?>
			</p>
			<?php if ( ! empty( $_GET['saved'] ) ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Permission matrix updated and synced.', 'advit-ems' ); ?></p></div>
			<?php endif; ?>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php wp_nonce_field( 'advit_save_permission_matrix' ); ?>
				<input type="hidden" name="action" value="advit_save_permission_matrix" />

				<?php foreach ( $roles as $role_slug => $role_label ) : ?>
					<div class="advit-ems-card" style="margin-bottom:18px;">
						<h2><?php echo esc_html( $role_label ); ?> <code><?php echo esc_html( $role_slug ); ?></code></h2>
						<table class="wp-list-table widefat fixed striped">
							<thead>
								<tr>
									<th><?php esc_html_e( 'Module', 'advit-ems' ); ?></th>
									<?php foreach ( $actions as $act_label ) : ?>
										<th style="text-align:center;"><?php echo esc_html( $act_label ); ?></th>
									<?php endforeach; ?>
								</tr>
							</thead>
							<tbody>
								<?php foreach ( $modules as $mod_slug => $mod_label ) : ?>
									<tr>
										<td><strong><?php echo esc_html( $mod_label ); ?></strong></td>
										<?php foreach ( $actions as $act_slug => $act_label ) : ?>
											<td style="text-align:center;">
												<input
													type="checkbox"
													name="matrix[<?php echo esc_attr( $role_slug ); ?>][<?php echo esc_attr( $mod_slug ); ?>][<?php echo esc_attr( $act_slug ); ?>]"
													value="1"
													<?php checked( ! empty( $matrix[ $role_slug ][ $mod_slug ][ $act_slug ] ) ); ?>
													<?php echo $can_edit && 'advit_super_admin' !== $role_slug ? '' : 'disabled'; ?>
												/>
											</td>
										<?php endforeach; ?>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					</div>
				<?php endforeach; ?>

				<?php if ( $can_edit ) : ?>
					<p><button type="submit" class="button button-primary button-large"><?php esc_html_e( 'Save Permission Matrix', 'advit-ems' ); ?></button></p>
				<?php endif; ?>
			</form>
		</div>
		<?php
	}

	/**
	 * Handle saving the Permission Matrix.
	 *
	 * @return void
	 */
	public static function handle_save_matrix(): void {
		Advit_Roles::require_capability( 'staff', 'edit' );
		check_admin_referer( 'advit_save_permission_matrix' );

		$raw = isset( $_POST['matrix'] ) && is_array( $_POST['matrix'] ) ? wp_unslash( $_POST['matrix'] ) : array();
		Advit_Roles::save_matrix( $raw );
		advit_audit( 'permission_matrix_updated', 'staff', 0, array( 'roles_updated' => count( $raw ) ) );

		wp_safe_redirect( add_query_arg( array( 'page' => 'advit-ems-permissions', 'saved' => '1' ), admin_url( 'admin.php' ) ) );
		exit;
	}

	public static function status_badge( string $status ): string {
		$status = sanitize_key( $status );
		$labels = array(
			'approved' => __( 'Approved', 'advit-ems' ),
			'accepted' => __( 'Accepted', 'advit-ems' ),
			'confirmed' => __( 'Confirmed', 'advit-ems' ),
			'verified' => __( 'Verified', 'advit-ems' ),
			'paid' => __( 'Paid', 'advit-ems' ),
			'completed' => __( 'Completed', 'advit-ems' ),
			'scheduled' => __( 'Scheduled', 'advit-ems' ),
			'published' => __( 'Published', 'advit-ems' ),
			'enrolled' => __( 'Enrolled', 'advit-ems' ),
			'active' => __( 'Active', 'advit-ems' ),
			'legacy_account' => __( 'Legacy account', 'advit-ems' ),
			'rejected' => __( 'Rejected', 'advit-ems' ),
			'declined' => __( 'Declined', 'advit-ems' ),
			'cancelled' => __( 'Cancelled', 'advit-ems' ),
			'failed' => __( 'Failed', 'advit-ems' ),
			'needs_revision' => __( 'Needs revision', 'advit-ems' ),
			'pending' => __( 'Pending', 'advit-ems' ),
			'pending_verification' => __( 'Pending verification', 'advit-ems' ),
			'new' => __( 'New', 'advit-ems' ),
			'submitted' => __( 'Submitted', 'advit-ems' ),
			'contacted' => __( 'Contacted', 'advit-ems' ),
			'processing' => __( 'Processing', 'advit-ems' ),
			'awaiting_payment' => __( 'Awaiting payment', 'advit-ems' ),
			'not_required' => __( 'Not required', 'advit-ems' ),
			'issued' => __( 'Issued', 'advit-ems' ),
		);
		$success = array( 'approved', 'accepted', 'confirmed', 'verified', 'paid', 'completed', 'scheduled', 'published', 'issued', 'enrolled', 'active', 'not_required' );
		$danger = array( 'rejected', 'declined', 'cancelled', 'failed' );
		$tone = in_array( $status, $success, true ) ? 'success' : ( in_array( $status, $danger, true ) ? 'danger' : 'pending' );
		$icon = 'success' === $tone ? '✓' : ( 'danger' === $tone ? '×' : '…' );
		$label = $labels[ $status ] ?? ucfirst( str_replace( '_', ' ', $status ) );

		return sprintf(
			'<span class="advit-status-badge is-%1$s"><span aria-hidden="true">%2$s</span> %3$s</span>',
			esc_attr( $tone ),
			esc_html( $icon ),
			esc_html( $label )
		);
	}

	/**
	 * Render hash-chained Audit Log viewer and integrity badge.
	 *
	 * @return void
	 */
	public static function render_audit_logs(): void {
		Advit_Roles::require_capability( 'audit_logs', 'view' );

		global $wpdb;
		$verification = Advit_Audit::verify_chain();
		$audit_table = $wpdb->prefix . 'advit_audit_logs';
		$archive_table = $wpdb->prefix . 'advit_audit_log_archives';
		$per_page = 50;
		$requested_page = isset( $_GET['paged'] ) && is_scalar( $_GET['paged'] ) ? absint( wp_unslash( $_GET['paged'] ) ) : 1;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$total = $wpdb->get_var( "SELECT COUNT(*) FROM `{$audit_table}` a LEFT JOIN `{$archive_table}` archived ON archived.audit_id = a.id WHERE archived.audit_id IS NULL" );
		if ( null === $total ) {
			error_log( 'ADVIT audit log count query failed: ' . $wpdb->last_error );
			wp_die( esc_html__( 'Audit records could not be counted. Please contact the site administrator.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		$total = (int) $total;
		$total_pages = max( 1, (int) ceil( $total / $per_page ) );
		$current_page = min( max( 1, $requested_page ), $total_pages );
		$offset = ( $current_page - 1 ) * $per_page;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT a.* FROM `{$audit_table}` a LEFT JOIN `{$archive_table}` archived ON archived.audit_id = a.id WHERE archived.audit_id IS NULL ORDER BY a.id DESC LIMIT %d OFFSET %d",
				$per_page,
				$offset
			),
			ARRAY_A
		);
		if ( null === $rows ) {
			error_log( 'ADVIT audit log page query failed: ' . $wpdb->last_error );
			wp_die( esc_html__( 'Audit records could not be loaded. Please contact the site administrator.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		$can_archive = advit_user_can( 'audit_logs', 'delete' );
		$archive_notice = isset( $_GET['audit_archived'] ) && is_scalar( $_GET['audit_archived'] ) ? absint( wp_unslash( $_GET['audit_archived'] ) ) : 0;
		$page_url = add_query_arg( 'page', 'advit-ems-audit', admin_url( 'admin.php' ) );
		?>
		<div class="wrap advit-ems-wrap">
			<h1><?php esc_html_e( 'Immutable Hash-Chained Audit Log', 'advit-ems' ); ?></h1>
			<?php if ( $archive_notice > 0 ) : ?><div class="notice notice-success inline"><p><?php echo esc_html( sprintf( _n( '%d audit entry was archived from this list. The original remains in the verified hash chain.', '%d audit entries were archived from this list. The originals remain in the verified hash chain.', $archive_notice, 'advit-ems' ), $archive_notice ) ); ?></p></div><?php endif; ?>
			<?php if ( $verification['valid'] ) : ?>
				<div class="notice notice-success inline"><p><?php echo esc_html( sprintf( __( 'SHA-256 Chain Verified: %d entries checked with zero tampering.', 'advit-ems' ), $verification['checked'] ) ); ?></p></div>
			<?php else : ?>
				<div class="notice notice-error inline"><p><?php echo esc_html( sprintf( __( 'Integrity Warning: chain mismatch at entry #%d.', 'advit-ems' ), (int) $verification['broken_id'] ) ); ?></p></div>
			<?php endif; ?>

			<p><?php echo esc_html( sprintf( __( 'Showing %1$d–%2$d of %3$d visible entries (50 per page).', 'advit-ems' ), $total ? $offset + 1 : 0, min( $offset + $per_page, $total ), $total ) ); ?></p>
			<?php if ( $can_archive ) : ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<?php wp_nonce_field( 'advit_archive_audit_logs' ); ?>
					<input type="hidden" name="action" value="advit_archive_audit_logs">
					<p><button type="submit" class="button"><?php esc_html_e( 'Archive selected entries (hide from this list)', 'advit-ems' ); ?></button> <span class="description"><?php esc_html_e( 'Archived entries remain in the immutable chain and integrity check.', 'advit-ems' ); ?></span></p>
			<?php endif; ?>
			<table class="wp-list-table widefat fixed striped">
				<thead>
					<tr>
						<?php if ( $can_archive ) : ?><th scope="col"><?php esc_html_e( 'Archive', 'advit-ems' ); ?></th><?php endif; ?>
						<th><?php esc_html_e( 'ID', 'advit-ems' ); ?></th>
						<th><?php esc_html_e( 'Actor ID', 'advit-ems' ); ?></th>
						<th><?php esc_html_e( 'Module / Action', 'advit-ems' ); ?></th>
						<th><?php esc_html_e( 'Diff Summary', 'advit-ems' ); ?></th>
						<th><?php esc_html_e( 'Entry Hash', 'advit-ems' ); ?></th>
						<th><?php esc_html_e( 'Timestamp (NPT)', 'advit-ems' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php if ( empty( $rows ) ) : ?>
						<tr><td colspan="<?php echo esc_attr( $can_archive ? '7' : '6' ); ?>"><?php esc_html_e( 'No visible audit records on this page.', 'advit-ems' ); ?></td></tr>
					<?php else : ?>
						<?php foreach ( $rows as $r ) : ?>
							<tr>
								<?php if ( $can_archive ) : ?><td><input type="checkbox" name="audit_ids[]" value="<?php echo esc_attr( (string) $r['id'] ); ?>" aria-label="<?php echo esc_attr( sprintf( __( 'Archive audit entry #%d', 'advit-ems' ), (int) $r['id'] ) ); ?>"></td><?php endif; ?>
								<td>#<?php echo esc_html( (string) $r['id'] ); ?></td>
								<td><?php echo esc_html( (string) $r['actor_id'] ); ?></td>
								<td><strong><?php echo esc_html( (string) $r['module'] ); ?></strong> / <code><?php echo esc_html( (string) $r['action'] ); ?></code></td>
								<td><code><?php echo esc_html( (string) $r['diff_json'] ); ?></code></td>
								<td><code><?php echo esc_html( substr( (string) $r['entry_hash'], 0, 16 ) . '…' ); ?></code></td>
								<td><?php echo esc_html( (string) $r['created_at'] ); ?></td>
							</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>
			<?php if ( $can_archive ) : ?></form><?php endif; ?>
			<?php if ( $total_pages > 1 ) : ?>
				<div class="tablenav"><div class="tablenav-pages">
					<?php if ( $current_page > 1 ) : ?><a class="button" href="<?php echo esc_url( add_query_arg( 'paged', $current_page - 1, $page_url ) ); ?>">&larr; <?php esc_html_e( 'Previous', 'advit-ems' ); ?></a><?php endif; ?>
					<span><?php echo esc_html( sprintf( __( 'Page %1$d of %2$d', 'advit-ems' ), $current_page, $total_pages ) ); ?></span>
					<?php if ( $current_page < $total_pages ) : ?><a class="button" href="<?php echo esc_url( add_query_arg( 'paged', $current_page + 1, $page_url ) ); ?>"><?php esc_html_e( 'Next', 'advit-ems' ); ?> &rarr;</a><?php endif; ?>
				</div></div>
			<?php endif; ?>
		</div>
		<?php
	}

	public static function handle_archive_audit_logs(): void {
		Advit_Roles::require_capability( 'audit_logs', 'delete' );
		check_admin_referer( 'advit_archive_audit_logs' );

		$raw_ids = isset( $_POST['audit_ids'] ) && is_array( $_POST['audit_ids'] ) ? wp_unslash( $_POST['audit_ids'] ) : array();
		$ids = array();
		foreach ( $raw_ids as $raw_id ) {
			if ( is_scalar( $raw_id ) ) {
				$id = absint( $raw_id );
				if ( $id > 0 ) {
					$ids[] = $id;
				}
			}
		}
		$ids = array_values( array_unique( $ids ) );
		$ids = array_slice( $ids, 0, 50 );
		if ( empty( $ids ) ) {
			wp_safe_redirect( add_query_arg( array( 'page' => 'advit-ems-audit', 'audit_archived' => 0 ), admin_url( 'admin.php' ) ) );
			exit;
		}

		global $wpdb;
		$audit_table = $wpdb->prefix . 'advit_audit_logs';
		$archive_table = $wpdb->prefix . 'advit_audit_log_archives';
		$placeholders = implode( ', ', array_fill( 0, count( $ids ), '%d' ) );
		$existing_ids = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT a.id FROM `{$audit_table}` a LEFT JOIN `{$archive_table}` archived ON archived.audit_id = a.id WHERE a.id IN ({$placeholders}) AND archived.audit_id IS NULL",
				$ids
			)
		);
		if ( null === $existing_ids ) {
			error_log( 'ADVIT audit archive selection query failed: ' . $wpdb->last_error );
			wp_die( esc_html__( 'Selected audit entries could not be checked. Please try again.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		$existing_ids = array_map( 'absint', $existing_ids );
		if ( empty( $existing_ids ) ) {
			wp_safe_redirect( add_query_arg( array( 'page' => 'advit-ems-audit', 'audit_archived' => 0 ), admin_url( 'admin.php' ) ) );
			exit;
		}

		if ( false === $wpdb->query( 'START TRANSACTION' ) ) {
			error_log( 'ADVIT audit archive transaction could not be started: ' . $wpdb->last_error );
			wp_die( esc_html__( 'The archive could not start safely. No audit entries were changed.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		$logged = Advit_Audit::log( 'audit_entries_archived', 'audit_logs', 0, array( 'entry_ids' => $existing_ids ) );
		if ( false === $logged ) {
			$wpdb->query( 'ROLLBACK' );
			error_log( 'ADVIT audit archive action could not be logged.' );
			wp_die( esc_html__( 'The archive action could not be recorded. No audit entries were archived.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}

		$actor_id = get_current_user_id();
		$archived_at = current_time( 'mysql' );
		foreach ( $existing_ids as $audit_id ) {
			$inserted = $wpdb->insert(
				$archive_table,
				array(
					'audit_id' => $audit_id,
					'actor_id' => $actor_id,
					'archived_at' => $archived_at,
				),
				array( '%d', '%d', '%s' )
			);
			if ( false === $inserted ) {
				$wpdb->query( 'ROLLBACK' );
				error_log( 'ADVIT audit archive row could not be written: ' . $wpdb->last_error );
				wp_die( esc_html__( 'The selected audit entries could not be archived. No entries were changed.', 'advit-ems' ), '', array( 'response' => 500 ) );
			}
		}
		if ( false === $wpdb->query( 'COMMIT' ) ) {
			$wpdb->query( 'ROLLBACK' );
			error_log( 'ADVIT audit archive transaction could not be committed: ' . $wpdb->last_error );
			wp_die( esc_html__( 'The archive could not be finalized. Please refresh the audit log.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		wp_safe_redirect( add_query_arg( array( 'page' => 'advit-ems-audit', 'audit_archived' => count( $existing_ids ) ), admin_url( 'admin.php' ) ) );
		exit;
	}
}
