<?php
/**
 * 8-Tab Website Content Manager Admin Interface under ADVIT EMS > Website.
 *
 * @package Advit_EMS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renders and handles saving/resetting/exporting/importing Website Content Manager tabs.
 */
class Advit_Website_Admin {

	/**
	 * Tab keys and labels.
	 *
	 * @return array<string, string>
	 */
	public static function get_tabs(): array {
		return array(
			'announcements' => __( '1. Announcements', 'advit-ems' ),
			'hero'          => __( '2. Hero & Destinations', 'advit-ems' ),
			'home_sections' => __( '3. Homepage Sections', 'advit-ems' ),
			'pages'         => __( '4. Pages', 'advit-ems' ),
			'study_tools'   => __( '5. Study Abroad Tools', 'advit-ems' ),
			'contact'       => __( '6. Contact & Social', 'advit-ems' ),
			'brand'         => __( '7. Brand & Design', 'advit-ems' ),
			'menus_footer'  => __( '8. Menus & Footer', 'advit-ems' ),
			'cpts'          => __( '9. Testimonials, Teachers & Stories', 'advit-ems' ),
			'template_text' => __( '10. Template Text', 'advit-ems' ),
		);
	}

	/**
	 * Register admin-post handlers.
	 *
	 * @return void
	 */
	public static function init(): void {
		add_action( 'admin_post_advit_save_website_tab', array( __CLASS__, 'handle_save_tab' ) );
		add_action( 'admin_post_advit_reset_website_tab', array( __CLASS__, 'handle_reset_tab' ) );
		add_action( 'admin_post_advit_export_website_json', array( __CLASS__, 'handle_export_json' ) );
		add_action( 'admin_post_advit_import_website_json', array( __CLASS__, 'handle_import_json' ) );
	}

	/**
	 * Render ADVIT EMS > Website page.
	 *
	 * @return void
	 */
	public static function render_page(): void {
		Advit_Roles::require_capability( 'website', 'view' );

		$tabs       = self::get_tabs();
		$active_tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'announcements';
		if ( ! array_key_exists( $active_tab, $tabs ) ) {
			$active_tab = 'announcements';
		}

		$can_edit  = advit_user_can( 'website', 'edit' );
		$settings  = Advit_Website_Store::get_all();
		$page_defs = Advit_Website_Schema::get_page_definitions();
		$active_pg = isset( $_GET['subpage'] ) ? sanitize_key( wp_unslash( $_GET['subpage'] ) ) : 'about';
		if ( ! array_key_exists( $active_pg, $page_defs ) ) {
			$active_pg = 'about';
		}

		$view_url = self::get_view_page_url( $active_tab, $active_pg, $page_defs );
		?>
		<div class="wrap advit-ems-wrap">
			<div class="advit-ems-header">
				<div>
					<h1><?php esc_html_e( 'Website Content Manager', 'advit-ems' ); ?></h1>
					<p class="description">
						<?php esc_html_e( 'Edit every public announcement, 3D hero destination, homepage section, page, contact detail, brand colour, and footer link without touching code.', 'advit-ems' ); ?>
					</p>
				</div>
				<div class="advit-ems-header-actions">
					<a href="<?php echo esc_url( $view_url ); ?>" class="button button-secondary" target="_blank" rel="noopener noreferrer">
						<?php esc_html_e( 'View Page', 'advit-ems' ); ?> ↗
					</a>
					<?php if ( $can_edit ) : ?>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline-block;">
							<?php wp_nonce_field( 'advit_export_website_json' ); ?>
							<input type="hidden" name="action" value="advit_export_website_json" />
							<button type="submit" class="button"><?php esc_html_e( 'Export JSON', 'advit-ems' ); ?></button>
						</form>
					<?php endif; ?>
				</div>
			</div>

			<?php self::render_notices(); ?>

			<?php if ( ! $can_edit ) : ?>
				<div class="notice notice-info inline">
					<p><?php esc_html_e( 'You have view-only access (advit_website_view). Editing and importing require advit_website_edit.', 'advit-ems' ); ?></p>
				</div>
			<?php endif; ?>

			<nav class="nav-tab-wrapper advit-nav-tabs" aria-label="<?php esc_attr_e( 'Website Manager Tabs', 'advit-ems' ); ?>">
				<?php foreach ( $tabs as $key => $label ) : ?>
					<?php
					$url   = add_query_arg( array( 'page' => 'advit-ems-website', 'tab' => $key ), admin_url( 'admin.php' ) );
					$class = $active_tab === $key ? 'nav-tab nav-tab-active' : 'nav-tab';
					?>
					<a href="<?php echo esc_url( $url ); ?>" class="<?php echo esc_attr( $class ); ?>"><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</nav>

			<div class="advit-ems-card">
				<?php if ( 'cpts' === $active_tab ) : ?>
					<?php self::render_cpts_tab(); ?>
				<?php else : ?>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="advit-website-form" data-track-dirty="1">
						<?php wp_nonce_field( 'advit_save_website_tab_' . $active_tab ); ?>
						<input type="hidden" name="action" value="advit_save_website_tab" />
						<input type="hidden" name="tab" value="<?php echo esc_attr( $active_tab ); ?>" />
						<?php if ( 'pages' === $active_tab ) : ?>
							<input type="hidden" name="subpage" value="<?php echo esc_attr( $active_pg ); ?>" />
						<?php endif; ?>

						<?php
						switch ( $active_tab ) {
							case 'announcements':
								self::render_announcements_tab( $settings['announcements'] ?? array(), $can_edit );
								break;
							case 'hero':
								self::render_hero_tab( $settings['hero'] ?? array(), $can_edit );
								break;
							case 'home_sections':
								self::render_home_sections_tab( $settings['home_sections'] ?? array(), $can_edit );
								break;
							case 'template_text':
								self::render_template_text_tab( (array) ( $settings['template_text']['items'] ?? array() ), $can_edit );
								break;
							case 'pages':
								self::render_pages_tab( $settings['pages'] ?? array(), $page_defs, $active_pg, $can_edit );
								break;
							case 'study_tools':
								self::render_study_tools_tab( $settings['study_tools'] ?? array(), $can_edit );
								break;
							case 'contact':
								self::render_contact_tab( $settings['contact'] ?? array(), $can_edit );
								break;
							case 'brand':
								self::render_brand_tab( $settings['brand'] ?? array(), $can_edit );
								break;
							case 'menus_footer':
								self::render_menus_footer_tab( $settings['menus_footer'] ?? array(), $can_edit );
								break;
						}
						?>

						<?php if ( $can_edit ) : ?>
							<div class="advit-form-footer">
								<button type="submit" class="button button-primary button-large"><?php esc_html_e( 'Save Changes', 'advit-ems' ); ?></button>
							</div>
						<?php endif; ?>
					</form>

					<?php if ( $can_edit ) : ?>
						<div class="advit-tools-bar">
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('<?php echo esc_js( __( 'Reset this section back to defaults?', 'advit-ems' ) ); ?>');">
								<?php wp_nonce_field( 'advit_reset_website_tab_' . $active_tab ); ?>
								<input type="hidden" name="action" value="advit_reset_website_tab" />
								<input type="hidden" name="tab" value="<?php echo esc_attr( $active_tab ); ?>" />
								<button type="submit" class="button button-link-delete"><?php esc_html_e( 'Reset Section to Default', 'advit-ems' ); ?></button>
							</form>

							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data" class="advit-import-form">
								<?php wp_nonce_field( 'advit_import_website_json' ); ?>
								<input type="hidden" name="action" value="advit_import_website_json" />
								<label for="advit_import_file"><strong><?php esc_html_e( 'Import Settings JSON:', 'advit-ems' ); ?></strong></label>
								<input type="file" id="advit_import_file" name="advit_import_file" accept="application/json,.json" required />
								<button type="submit" class="button"><?php esc_html_e( 'Import JSON', 'advit-ems' ); ?></button>
							</form>
						</div>
					<?php endif; ?>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Render Tab 1: Announcements.
	 *
	 * @param array<int, array<string, mixed>> $items    Current announcements.
	 * @param bool                             $can_edit Edit permission flag.
	 * @return void
	 */
	private static function render_announcements_tab( array $items, bool $can_edit ): void {
		?>
		<div class="advit-section-intro">
			<h2><?php esc_html_e( 'Announcement Strip (Above Header)', 'advit-ems' ); ?></h2>
			<p class="description"><?php esc_html_e( 'Schedule notices in Asia/Kathmandu time. Customize each message, color, size, scrolling effect, and device visibility. Multiple active announcements rotate automatically and can be dismissed by visitors.', 'advit-ems' ); ?></p>
		</div>
		<div id="advit-announcements-repeater" class="advit-repeater">
			<?php if ( empty( $items ) ) : ?>
				<p class="advit-empty-state"><?php esc_html_e( 'No announcements yet. Click "Add Announcement" to create one.', 'advit-ems' ); ?></p>
			<?php else : ?>
				<?php foreach ( $items as $i => $item ) : ?>
					<?php self::render_announcement_row( (int) $i, $item, $can_edit ); ?>
				<?php endforeach; ?>
			<?php endif; ?>
		</div>
		<?php if ( $can_edit ) : ?>
			<p><button type="button" class="button advit-add-row" data-target="#advit-announcements-repeater" data-template="#advit-tpl-announcement"><?php esc_html_e( '+ Add Announcement', 'advit-ems' ); ?></button></p>
			<script type="text/html" id="advit-tpl-announcement">
				<?php
				self::render_announcement_row(
					'__INDEX__',
					array(
						'id'         => '',
						'message'    => '',
						'link_label' => '',
						'link_url'   => '',
						'icon'       => 'megaphone',
						'color'      => 'orange',
						'background_color' => '#765200',
						'text_color' => '#ffffff',
						'font_size'  => 14,
						'scrolling'  => true,
						'show_desktop' => true,
						'show_tablet'  => true,
						'show_mobile'  => true,
						'start_at'   => '',
						'end_at'     => '',
						'order'      => 1,
						'enabled'    => true,
					),
					true
				);
				?>
			</script>
		<?php endif; ?>
		<?php
	}

	/**
	 * Render a single announcement repeater card.
	 *
	 * @param int|string           $index    Row index.
	 * @param array<string, mixed> $item     Row values.
	 * @param bool                 $can_edit Edit flag.
	 * @return void
	 */
	private static function render_announcement_row( int|string $index, array $item, bool $can_edit ): void {
		$disabled = $can_edit ? '' : 'disabled';
		$prefix   = 'announcements[' . $index . ']';
		?>
		<div class="advit-repeater-row">
			<div class="advit-repeater-head">
				<strong><?php esc_html_e( 'Announcement', 'advit-ems' ); ?></strong>
				<div>
					<label><input type="checkbox" name="<?php echo esc_attr( $prefix ); ?>[enabled]" value="1" <?php checked( ! empty( $item['enabled'] ) ); ?> <?php echo esc_attr( $disabled ); ?> /> <?php esc_html_e( 'Active', 'advit-ems' ); ?></label>
					<?php if ( $can_edit ) : ?>
						<button type="button" class="button-link advit-remove-row"><?php esc_html_e( 'Remove', 'advit-ems' ); ?></button>
					<?php endif; ?>
				</div>
			</div>
			<input type="hidden" name="<?php echo esc_attr( $prefix ); ?>[id]" value="<?php echo esc_attr( (string) ( $item['id'] ?? '' ) ); ?>" />
			<div class="advit-grid-2">
				<p class="advit-col-span-2">
					<label><?php esc_html_e( 'Message Text', 'advit-ems' ); ?></label>
					<input type="text" class="widefat" name="<?php echo esc_attr( $prefix ); ?>[message]" value="<?php echo esc_attr( (string) ( $item['message'] ?? '' ) ); ?>" maxlength="280" <?php echo esc_attr( $disabled ); ?> />
				</p>
				<p>
					<label><?php esc_html_e( 'Optional Link Label', 'advit-ems' ); ?></label>
					<input type="text" class="widefat" name="<?php echo esc_attr( $prefix ); ?>[link_label]" value="<?php echo esc_attr( (string) ( $item['link_label'] ?? '' ) ); ?>" <?php echo esc_attr( $disabled ); ?> />
				</p>
				<p>
					<label><?php esc_html_e( 'Optional Link URL', 'advit-ems' ); ?></label>
					<input type="text" class="widefat" name="<?php echo esc_attr( $prefix ); ?>[link_url]" value="<?php echo esc_attr( (string) ( $item['link_url'] ?? '' ) ); ?>" placeholder="/online-admission/" <?php echo esc_attr( $disabled ); ?> />
				</p>
				<p>
					<label><?php esc_html_e( 'Icon', 'advit-ems' ); ?></label>
					<select name="<?php echo esc_attr( $prefix ); ?>[icon]" <?php echo esc_attr( $disabled ); ?>>
						<?php foreach ( array( 'megaphone' => 'Megaphone', 'calendar' => 'Calendar', 'award' => 'Award', 'info' => 'Info', 'none' => 'None' ) as $k => $lbl ) : ?>
							<option value="<?php echo esc_attr( $k ); ?>" <?php selected( (string) ( $item['icon'] ?? 'megaphone' ), $k ); ?>><?php echo esc_html( $lbl ); ?></option>
						<?php endforeach; ?>
					</select>
				</p>
				<p>
					<label><?php esc_html_e( 'Background Preset', 'advit-ems' ); ?></label>
					<select name="<?php echo esc_attr( $prefix ); ?>[color]" <?php echo esc_attr( $disabled ); ?>>
						<?php foreach ( array( 'navy' => 'Navy', 'orange' => 'Orange / Gold', 'green' => 'Green', 'red' => 'Red' ) as $k => $lbl ) : ?>
							<option value="<?php echo esc_attr( $k ); ?>" <?php selected( (string) ( $item['color'] ?? 'orange' ), $k ); ?>><?php echo esc_html( $lbl ); ?></option>
						<?php endforeach; ?>
					</select>
				</p>
				<p>
					<label><?php esc_html_e( 'Custom Background Color', 'advit-ems' ); ?></label>
					<input type="color" name="<?php echo esc_attr( $prefix ); ?>[background_color]" value="<?php echo esc_attr( (string) ( $item['background_color'] ?? '#765200' ) ); ?>" <?php echo esc_attr( $disabled ); ?> />
				</p>
				<p>
					<label><?php esc_html_e( 'Text and Icon Color', 'advit-ems' ); ?></label>
					<input type="color" name="<?php echo esc_attr( $prefix ); ?>[text_color]" value="<?php echo esc_attr( (string) ( $item['text_color'] ?? '#ffffff' ) ); ?>" <?php echo esc_attr( $disabled ); ?> />
				</p>
				<p>
					<label><?php esc_html_e( 'Text Size (px)', 'advit-ems' ); ?></label>
					<input type="number" min="12" max="24" name="<?php echo esc_attr( $prefix ); ?>[font_size]" value="<?php echo esc_attr( (string) ( $item['font_size'] ?? 14 ) ); ?>" <?php echo esc_attr( $disabled ); ?> />
				</p>
				<p>
					<label><input type="hidden" name="<?php echo esc_attr( $prefix ); ?>[scrolling]" value="0" /><input type="checkbox" name="<?php echo esc_attr( $prefix ); ?>[scrolling]" value="1" <?php checked( ! empty( $item['scrolling'] ) ); ?> <?php echo esc_attr( $disabled ); ?> /> <?php esc_html_e( 'Scroll message continuously', 'advit-ems' ); ?></label>
				</p>
				<p class="advit-col-span-2">
					<strong><?php esc_html_e( 'Show on devices', 'advit-ems' ); ?></strong><br />
					<label><input type="hidden" name="<?php echo esc_attr( $prefix ); ?>[show_desktop]" value="0" /><input type="checkbox" name="<?php echo esc_attr( $prefix ); ?>[show_desktop]" value="1" <?php checked( ! empty( $item['show_desktop'] ) ); ?> <?php echo esc_attr( $disabled ); ?> /> <?php esc_html_e( 'Desktop', 'advit-ems' ); ?></label>
					<label><input type="hidden" name="<?php echo esc_attr( $prefix ); ?>[show_tablet]" value="0" /><input type="checkbox" name="<?php echo esc_attr( $prefix ); ?>[show_tablet]" value="1" <?php checked( ! empty( $item['show_tablet'] ) ); ?> <?php echo esc_attr( $disabled ); ?> /> <?php esc_html_e( 'Tablet', 'advit-ems' ); ?></label>
					<label><input type="hidden" name="<?php echo esc_attr( $prefix ); ?>[show_mobile]" value="0" /><input type="checkbox" name="<?php echo esc_attr( $prefix ); ?>[show_mobile]" value="1" <?php checked( ! empty( $item['show_mobile'] ) ); ?> <?php echo esc_attr( $disabled ); ?> /> <?php esc_html_e( 'Mobile', 'advit-ems' ); ?></label>
				</p>
				<p>
					<label><?php esc_html_e( 'Start Date/Time (Asia/Kathmandu)', 'advit-ems' ); ?></label>
					<input type="datetime-local" name="<?php echo esc_attr( $prefix ); ?>[start_at]" value="<?php echo esc_attr( (string) ( $item['start_at'] ?? '' ) ); ?>" <?php echo esc_attr( $disabled ); ?> />
				</p>
				<p>
					<label><?php esc_html_e( 'End Date/Time (Asia/Kathmandu)', 'advit-ems' ); ?></label>
					<input type="datetime-local" name="<?php echo esc_attr( $prefix ); ?>[end_at]" value="<?php echo esc_attr( (string) ( $item['end_at'] ?? '' ) ); ?>" <?php echo esc_attr( $disabled ); ?> />
				</p>
				<p>
					<label><?php esc_html_e( 'Display Order', 'advit-ems' ); ?></label>
					<input type="number" min="1" max="999" name="<?php echo esc_attr( $prefix ); ?>[order]" value="<?php echo esc_attr( (string) ( $item['order'] ?? 1 ) ); ?>" <?php echo esc_attr( $disabled ); ?> />
				</p>
			</div>
		</div>
		<?php
	}

	/**
	 * Render Tab 2: Hero & Destinations.
	 *
	 * @param array<string, mixed> $hero     Hero settings.
	 * @param bool                 $can_edit Edit flag.
	 * @return void
	 */
	private static function render_hero_tab( array $hero, bool $can_edit ): void {
		$disabled       = $can_edit ? '' : 'disabled';
		$presets        = Advit_Website_Schema::get_destination_presets();
		$origin_presets = Advit_Website_Schema::get_origin_presets();
		$destinations   = isset( $hero['destinations'] ) && is_array( $hero['destinations'] ) ? $hero['destinations'] : array();
		?>
		<h2><?php esc_html_e( 'Hero Copy & 3D Flight Globe Controls', 'advit-ems' ); ?></h2>
		<table class="form-table">
			<tr>
				<th><label for="hero_badge"><?php esc_html_e( 'Top Eyebrow Badge', 'advit-ems' ); ?></label></th>
				<td><input type="text" id="hero_badge" name="hero[badge]" class="regular-text" value="<?php echo esc_attr( (string) ( $hero['badge'] ?? '' ) ); ?>" <?php echo esc_attr( $disabled ); ?> /></td>
			</tr>
			<tr>
				<th><label for="hero_headline"><?php esc_html_e( 'Headline', 'advit-ems' ); ?></label></th>
				<td><input type="text" id="hero_headline" name="hero[headline]" class="large-text" value="<?php echo esc_attr( (string) ( $hero['headline'] ?? '' ) ); ?>" <?php echo esc_attr( $disabled ); ?> /></td>
			</tr>
			<tr>
				<th><label for="hero_paragraph"><?php esc_html_e( 'Intro Paragraph', 'advit-ems' ); ?></label></th>
				<td><textarea id="hero_paragraph" name="hero[paragraph]" rows="3" class="large-text" <?php echo esc_attr( $disabled ); ?>><?php echo esc_textarea( (string) ( $hero['paragraph'] ?? '' ) ); ?></textarea></td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Primary CTA Button', 'advit-ems' ); ?></th>
				<td>
					<input type="text" name="hero[primary_label]" value="<?php echo esc_attr( (string) ( $hero['primary_label'] ?? '' ) ); ?>" placeholder="Label" <?php echo esc_attr( $disabled ); ?> />
					<input type="text" name="hero[primary_url]" value="<?php echo esc_attr( (string) ( $hero['primary_url'] ?? '' ) ); ?>" placeholder="/online-admission/" class="regular-text" <?php echo esc_attr( $disabled ); ?> />
				</td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Secondary CTA Button', 'advit-ems' ); ?></th>
				<td>
					<input type="text" name="hero[secondary_label]" value="<?php echo esc_attr( (string) ( $hero['secondary_label'] ?? '' ) ); ?>" placeholder="Label" <?php echo esc_attr( $disabled ); ?> />
					<input type="text" name="hero[secondary_url]" value="<?php echo esc_attr( (string) ( $hero['secondary_url'] ?? '' ) ); ?>" placeholder="/free-mock-tests/" class="regular-text" <?php echo esc_attr( $disabled ); ?> />
				</td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Study Destination Chips', 'advit-ems' ); ?></th>
				<td>
					<label>
						<input type="checkbox" name="hero[show_destination_chips]" value="1" <?php checked( ! empty( $hero['show_destination_chips'] ) ); ?> <?php echo esc_attr( $disabled ); ?> />
						<?php esc_html_e( 'Show destination badges below the hero buttons', 'advit-ems' ); ?>
					</label>
					<p class="description"><?php esc_html_e( 'Turn this off to keep the hero shorter. Your saved destinations remain available below.', 'advit-ems' ); ?></p>
				</td>
			</tr>
			<tr>
				<th><label for="hero_origin_city"><?php esc_html_e( 'Origin City', 'advit-ems' ); ?></label></th>
				<td>
					<input type="text" id="hero_origin_city" name="hero[origin_city]" list="advit-origin-presets" value="<?php echo esc_attr( (string) ( $hero['origin_city'] ?? 'Kathmandu' ) ); ?>" <?php echo esc_attr( $disabled ); ?> />
					<datalist id="advit-origin-presets">
						<?php foreach ( $origin_presets as $op ) : ?>
							<option value="<?php echo esc_attr( $op['name'] ); ?>"></option>
						<?php endforeach; ?>
					</datalist>
					<input type="number" step="0.0001" name="hero[origin_lat]" value="<?php echo esc_attr( (string) ( $hero['origin_lat'] ?? 27.7172 ) ); ?>" style="width:110px" <?php echo esc_attr( $disabled ); ?> />
					<input type="number" step="0.0001" name="hero[origin_lng]" value="<?php echo esc_attr( (string) ( $hero['origin_lng'] ?? 85.3240 ) ); ?>" style="width:110px" <?php echo esc_attr( $disabled ); ?> />
				</td>
			</tr>
			<tr>
				<th><?php esc_html_e( '3D Flight Scene Options', 'advit-ems' ); ?></th>
				<td>
					<label><input type="checkbox" name="hero[enable_3d]" value="1" <?php checked( ! empty( $hero['enable_3d'] ) ); ?> <?php echo esc_attr( $disabled ); ?> /> <?php esc_html_e( 'Enable 3D Three.js Globe (shows SVG fallback when disabled)', 'advit-ems' ); ?></label><br />
					<label><input type="checkbox" name="hero[show_trail]" value="1" <?php checked( ! empty( $hero['show_trail'] ) ); ?> <?php echo esc_attr( $disabled ); ?> /> <?php esc_html_e( 'Show Animated Flight Trail', 'advit-ems' ); ?></label><br />
					<label>
						<?php esc_html_e( 'Animation Speed:', 'advit-ems' ); ?>
						<select name="hero[animation_speed]" <?php echo esc_attr( $disabled ); ?>>
							<option value="slow" <?php selected( (string) ( $hero['animation_speed'] ?? 'normal' ), 'slow' ); ?>><?php esc_html_e( 'Slow (Calm)', 'advit-ems' ); ?></option>
							<option value="normal" <?php selected( (string) ( $hero['animation_speed'] ?? 'normal' ), 'normal' ); ?>><?php esc_html_e( 'Normal', 'advit-ems' ); ?></option>
						</select>
					</label>
				</td>
			</tr>
			<tr>
				<th><label for="hero_globe_mobile_position"><?php esc_html_e( 'Globe Position on Mobile', 'advit-ems' ); ?></label></th>
				<td>
					<select id="hero_globe_mobile_position" name="hero[globe_mobile_position]" <?php echo esc_attr( $disabled ); ?>>
						<?php foreach ( array( 'top-left' => __( 'Top left', 'advit-ems' ), 'top-right' => __( 'Top right', 'advit-ems' ), 'bottom-left' => __( 'Bottom left', 'advit-ems' ), 'bottom-right' => __( 'Bottom right', 'advit-ems' ) ) as $position => $label ) : ?>
							<option value="<?php echo esc_attr( $position ); ?>" <?php selected( (string) ( $hero['globe_mobile_position'] ?? 'top-right' ), $position ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
					<p class="description"><?php esc_html_e( 'Choose where the animated globe sits over the hero photo on mobile. Top right is the default to keep the student photo more visible.', 'advit-ems' ); ?></p>
				</td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Hero Skill Card Visibility & Position', 'advit-ems' ); ?></th>
				<td>
					<label>
						<input type="checkbox" name="hero[skill_card_desktop_enabled]" value="1" <?php checked( ! empty( $hero['skill_card_desktop_enabled'] ) ); ?> <?php echo esc_attr( $disabled ); ?> />
						<?php esc_html_e( 'Show on desktop and tablet', 'advit-ems' ); ?>
					</label>
					<label style="margin-left:16px">
						<input type="checkbox" name="hero[skill_card_mobile_enabled]" value="1" <?php checked( ! empty( $hero['skill_card_mobile_enabled'] ) ); ?> <?php echo esc_attr( $disabled ); ?> />
						<?php esc_html_e( 'Show on mobile', 'advit-ems' ); ?>
					</label>
					<p>
						<label>
							<?php esc_html_e( 'Desktop position:', 'advit-ems' ); ?>
							<select name="hero[skill_card_desktop_position]" <?php echo esc_attr( $disabled ); ?>>
								<?php foreach ( array( 'top-left' => __( 'Top left', 'advit-ems' ), 'top-right' => __( 'Top right', 'advit-ems' ), 'bottom-left' => __( 'Bottom left', 'advit-ems' ), 'bottom-right' => __( 'Bottom right', 'advit-ems' ) ) as $position => $label ) : ?>
									<option value="<?php echo esc_attr( $position ); ?>" <?php selected( (string) ( $hero['skill_card_desktop_position'] ?? 'top-left' ), $position ); ?>><?php echo esc_html( $label ); ?></option>
								<?php endforeach; ?>
							</select>
						</label>
						<label style="margin-left:16px">
							<?php esc_html_e( 'Mobile position:', 'advit-ems' ); ?>
							<select name="hero[skill_card_mobile_position]" <?php echo esc_attr( $disabled ); ?>>
								<?php foreach ( array( 'top-left' => __( 'Top left', 'advit-ems' ), 'top-right' => __( 'Top right', 'advit-ems' ), 'bottom-left' => __( 'Bottom left', 'advit-ems' ), 'bottom-right' => __( 'Bottom right', 'advit-ems' ) ) as $position => $label ) : ?>
									<option value="<?php echo esc_attr( $position ); ?>" <?php selected( (string) ( $hero['skill_card_mobile_position'] ?? 'top-left' ), $position ); ?>><?php echo esc_html( $label ); ?></option>
								<?php endforeach; ?>
							</select>
						</label>
					</p>
				</td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Homepage Hero Advertisement', 'advit-ems' ); ?></th>
				<td>
					<label>
						<input type="checkbox" name="hero[ad_enabled]" value="1" <?php checked( ! empty( $hero['ad_enabled'] ) ); ?> <?php echo esc_attr( $disabled ); ?> />
						<?php esc_html_e( 'Show this advertisement on the homepage', 'advit-ems' ); ?>
					</label>
					<p><?php self::render_media_picker( 'hero[ad_image_id]', (int) ( $hero['ad_image_id'] ?? 0 ), $can_edit ); ?></p>
					<p>
						<label>
							<?php esc_html_e( 'Label:', 'advit-ems' ); ?>
							<input type="text" name="hero[ad_label]" value="<?php echo esc_attr( (string) ( $hero['ad_label'] ?? '' ) ); ?>" maxlength="120" class="regular-text" <?php echo esc_attr( $disabled ); ?> />
						</label>
						<label style="margin-left:16px">
							<?php esc_html_e( 'Link URL:', 'advit-ems' ); ?>
							<input type="url" name="hero[ad_url]" value="<?php echo esc_attr( (string) ( $hero['ad_url'] ?? '' ) ); ?>" class="regular-text" <?php echo esc_attr( $disabled ); ?> />
						</label>
					</p>
					<p class="description"><?php esc_html_e( 'After saving, this image appears below the main buttons in the homepage hero. The label and link are optional. The separate Hero Background Photo appears behind the globe.', 'advit-ems' ); ?></p>
				</td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Hero Background Photo', 'advit-ems' ); ?></th>
				<td>
					<?php self::render_media_picker( 'hero[hero_image_id]', (int) ( $hero['hero_image_id'] ?? 0 ), $can_edit ); ?>
					<p class="description"><?php esc_html_e( 'Shown behind the animated globe. The map and flight animation remain visible; change or remove this photo any time.', 'advit-ems' ); ?></p>
				</td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Hero Background Video', 'advit-ems' ); ?></th>
				<td>
					<?php self::render_video_picker( 'hero[hero_video_id]', (int) ( $hero['hero_video_id'] ?? 0 ), $can_edit, 'hero[hero_image_id]' ); ?>
					<p class="description"><?php esc_html_e( 'When selected, the video replaces the hero background photo and plays automatically without sound. The Hero Background Photo above is used as the video poster/fallback.', 'advit-ems' ); ?></p>
				</td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Homepage Campaign Banner & Scrolling Text', 'advit-ems' ); ?></th>
				<td>
					<label><input type="checkbox" name="hero[campaign_enabled]" value="1" <?php checked( ! empty( $hero['campaign_enabled'] ) ); ?> <?php echo esc_attr( $disabled ); ?> /> <?php esc_html_e( 'Show campaign banner below the site header', 'advit-ems' ); ?></label>
					<p><label><?php esc_html_e( 'Scrolling text', 'advit-ems' ); ?><input type="text" class="large-text" maxlength="220" name="hero[campaign_ticker]" value="<?php echo esc_attr( (string) ( $hero['campaign_ticker'] ?? '' ) ); ?>" <?php echo esc_attr( $disabled ); ?> /></label></p>
					<p>
						<label><input type="hidden" name="hero[campaign_ticker_enabled]" value="0" /><input type="checkbox" name="hero[campaign_ticker_enabled]" value="1" <?php checked( ! empty( $hero['campaign_ticker_enabled'] ) ); ?> <?php echo esc_attr( $disabled ); ?> /> <?php esc_html_e( 'Show this lower scrolling message', 'advit-ems' ); ?></label>
						<label style="margin-left:18px"><input type="hidden" name="hero[campaign_ticker_scrolling]" value="0" /><input type="checkbox" name="hero[campaign_ticker_scrolling]" value="1" <?php checked( ! empty( $hero['campaign_ticker_scrolling'] ) ); ?> <?php echo esc_attr( $disabled ); ?> /> <?php esc_html_e( 'Animate text continuously', 'advit-ems' ); ?></label>
					</p>
					<p>
						<strong><?php esc_html_e( 'Show lower message on', 'advit-ems' ); ?></strong><br />
						<label><input type="hidden" name="hero[campaign_ticker_show_desktop]" value="0" /><input type="checkbox" name="hero[campaign_ticker_show_desktop]" value="1" <?php checked( ! empty( $hero['campaign_ticker_show_desktop'] ) ); ?> <?php echo esc_attr( $disabled ); ?> /> <?php esc_html_e( 'Desktop', 'advit-ems' ); ?></label>
						<label><input type="hidden" name="hero[campaign_ticker_show_tablet]" value="0" /><input type="checkbox" name="hero[campaign_ticker_show_tablet]" value="1" <?php checked( ! empty( $hero['campaign_ticker_show_tablet'] ) ); ?> <?php echo esc_attr( $disabled ); ?> /> <?php esc_html_e( 'Tablet', 'advit-ems' ); ?></label>
						<label><input type="hidden" name="hero[campaign_ticker_show_mobile]" value="0" /><input type="checkbox" name="hero[campaign_ticker_show_mobile]" value="1" <?php checked( ! empty( $hero['campaign_ticker_show_mobile'] ) ); ?> <?php echo esc_attr( $disabled ); ?> /> <?php esc_html_e( 'Mobile', 'advit-ems' ); ?></label>
					</p>
					<p><label><?php esc_html_e( 'Eyebrow', 'advit-ems' ); ?><input type="text" class="regular-text" maxlength="80" name="hero[campaign_eyebrow]" value="<?php echo esc_attr( (string) ( $hero['campaign_eyebrow'] ?? '' ) ); ?>" <?php echo esc_attr( $disabled ); ?> /></label></p>
					<p><label><?php esc_html_e( 'Banner title', 'advit-ems' ); ?><input type="text" class="large-text" maxlength="160" name="hero[campaign_title]" value="<?php echo esc_attr( (string) ( $hero['campaign_title'] ?? '' ) ); ?>" <?php echo esc_attr( $disabled ); ?> /></label></p>
					<p><label><?php esc_html_e( 'Banner description', 'advit-ems' ); ?><textarea class="large-text" rows="2" maxlength="600" name="hero[campaign_body]" <?php echo esc_attr( $disabled ); ?>><?php echo esc_textarea( (string) ( $hero['campaign_body'] ?? '' ) ); ?></textarea></label></p>
					<p>
						<label><?php esc_html_e( 'Button label', 'advit-ems' ); ?><input type="text" maxlength="60" name="hero[campaign_button_label]" value="<?php echo esc_attr( (string) ( $hero['campaign_button_label'] ?? '' ) ); ?>" <?php echo esc_attr( $disabled ); ?> /></label>
						<label style="margin-left:12px"><?php esc_html_e( 'Button URL', 'advit-ems' ); ?><input type="text" class="regular-text" name="hero[campaign_button_url]" value="<?php echo esc_attr( (string) ( $hero['campaign_button_url'] ?? '' ) ); ?>" <?php echo esc_attr( $disabled ); ?> /></label>
					</p>
					<p>
						<label><?php esc_html_e( 'Optional offer label', 'advit-ems' ); ?><input type="text" maxlength="80" name="hero[campaign_discount_label]" value="<?php echo esc_attr( (string) ( $hero['campaign_discount_label'] ?? '' ) ); ?>" <?php echo esc_attr( $disabled ); ?> /></label>
						<label style="margin-left:12px"><?php esc_html_e( 'Optional coupon code', 'advit-ems' ); ?><input type="text" maxlength="40" name="hero[campaign_coupon_code]" value="<?php echo esc_attr( (string) ( $hero['campaign_coupon_code'] ?? '' ) ); ?>" <?php echo esc_attr( $disabled ); ?> /></label>
						<label style="margin-left:12px"><?php esc_html_e( 'Optional end date/time', 'advit-ems' ); ?><input type="datetime-local" name="hero[campaign_ends_at]" value="<?php echo esc_attr( (string) ( $hero['campaign_ends_at'] ?? '' ) ); ?>" <?php echo esc_attr( $disabled ); ?> /></label>
					</p>
					<p>
						<label><?php esc_html_e( 'Background color', 'advit-ems' ); ?><input type="color" name="hero[campaign_background_color]" value="<?php echo esc_attr( (string) ( $hero['campaign_background_color'] ?? '#0a1f44' ) ); ?>" <?php echo esc_attr( $disabled ); ?> /></label>
						<label style="margin-left:18px"><?php esc_html_e( 'Accent color', 'advit-ems' ); ?><input type="color" name="hero[campaign_accent_color]" value="<?php echo esc_attr( (string) ( $hero['campaign_accent_color'] ?? '#e7c56e' ) ); ?>" <?php echo esc_attr( $disabled ); ?> /></label>
					</p>
					<p>
						<label><?php esc_html_e( 'Ticker background', 'advit-ems' ); ?><input type="color" name="hero[campaign_ticker_background_color]" value="<?php echo esc_attr( (string) ( $hero['campaign_ticker_background_color'] ?? '#071a37' ) ); ?>" <?php echo esc_attr( $disabled ); ?> /></label>
						<label style="margin-left:18px"><?php esc_html_e( 'Ticker text color', 'advit-ems' ); ?><input type="color" name="hero[campaign_ticker_text_color]" value="<?php echo esc_attr( (string) ( $hero['campaign_ticker_text_color'] ?? '#e7c56e' ) ); ?>" <?php echo esc_attr( $disabled ); ?> /></label>
						<label style="margin-left:18px"><?php esc_html_e( 'Ticker text size (px)', 'advit-ems' ); ?><input type="number" min="12" max="24" name="hero[campaign_ticker_font_size]" value="<?php echo esc_attr( (string) ( $hero['campaign_ticker_font_size'] ?? 13 ) ); ?>" <?php echo esc_attr( $disabled ); ?> /></label>
					</p>
					<p class="description"><?php esc_html_e( 'Only enter real offer details and end dates. Leave the offer and coupon fields blank when there is no active promotion.', 'advit-ems' ); ?></p>
				</td>
			</tr>
		</table>

		<hr />
		<h3><?php esc_html_e( 'Flight Destinations', 'advit-ems' ); ?></h3>
		<p class="description"><?php esc_html_e( 'Choose a country or territory preset to fill its reference location. Edit the latitude and longitude if you want to pin a specific city.', 'advit-ems' ); ?></p>

		<?php if ( $can_edit ) : ?>
			<div class="advit-preset-bar">
				<label for="advit-dest-preset-select"><strong><?php esc_html_e( 'Add from Country Preset:', 'advit-ems' ); ?></strong></label>
				<select id="advit-dest-preset-select">
					<option value=""><?php esc_html_e( '— Select a country —', 'advit-ems' ); ?></option>
					<?php foreach ( $presets as $p_key => $p ) : ?>
						<option value="<?php echo esc_attr( wp_json_encode( $p ) ); ?>"><?php echo esc_html( $p['country'] ); ?></option>
					<?php endforeach; ?>
				</select>
				<button type="button" id="advit-add-dest-preset" class="button"><?php esc_html_e( '+ Add Destination', 'advit-ems' ); ?></button>
			</div>
		<?php endif; ?>

		<div id="advit-destinations-repeater" class="advit-repeater">
			<?php foreach ( $destinations as $i => $dest ) : ?>
				<?php self::render_destination_row( (int) $i, $dest, $can_edit ); ?>
			<?php endforeach; ?>
		</div>

		<?php if ( $can_edit ) : ?>
			<script type="text/html" id="advit-tpl-destination">
				<?php
				self::render_destination_row(
					'__INDEX__',
					array(
						'country' => '',
						'caption' => '',
						'lat'     => 0,
						'lng'     => 0,
						'order'   => 1,
						'enabled' => true,
					),
					true
				);
				?>
			</script>
		<?php endif; ?>
		<?php
	}

	/**
	 * Render a single destination repeater row.
	 *
	 * @param int|string           $index    Row index.
	 * @param array<string, mixed> $dest     Row values.
	 * @param bool                 $can_edit Edit permission.
	 * @return void
	 */
	private static function render_destination_row( int|string $index, array $dest, bool $can_edit ): void {
		$disabled = $can_edit ? '' : 'disabled';
		$prefix   = 'hero[destinations][' . $index . ']';
		?>
		<div class="advit-repeater-row">
			<div class="advit-repeater-head">
				<strong><?php echo esc_html( ! empty( $dest['country'] ) ? (string) $dest['country'] : __( 'Destination', 'advit-ems' ) ); ?></strong>
				<div>
					<label><input type="checkbox" name="<?php echo esc_attr( $prefix ); ?>[enabled]" value="1" <?php checked( ! empty( $dest['enabled'] ) ); ?> <?php echo esc_attr( $disabled ); ?> /> <?php esc_html_e( 'Enabled', 'advit-ems' ); ?></label>
					<?php if ( $can_edit ) : ?>
						<button type="button" class="button-link advit-remove-row"><?php esc_html_e( 'Remove', 'advit-ems' ); ?></button>
					<?php endif; ?>
				</div>
			</div>
			<div class="advit-grid-4">
				<p>
					<label><?php esc_html_e( 'Country Name', 'advit-ems' ); ?></label>
					<input type="text" class="widefat advit-dest-country" name="<?php echo esc_attr( $prefix ); ?>[country]" value="<?php echo esc_attr( (string) ( $dest['country'] ?? '' ) ); ?>" <?php echo esc_attr( $disabled ); ?> />
				</p>
				<p>
					<label><?php esc_html_e( 'Short Caption', 'advit-ems' ); ?></label>
					<input type="text" class="widefat advit-dest-caption" name="<?php echo esc_attr( $prefix ); ?>[caption]" value="<?php echo esc_attr( (string) ( $dest['caption'] ?? '' ) ); ?>" <?php echo esc_attr( $disabled ); ?> />
				</p>
				<p>
					<label><?php esc_html_e( 'Latitude / Longitude', 'advit-ems' ); ?></label>
					<span style="display:flex;gap:6px;">
						<input type="number" step="0.0001" class="advit-dest-lat" name="<?php echo esc_attr( $prefix ); ?>[lat]" value="<?php echo esc_attr( (string) ( $dest['lat'] ?? 0 ) ); ?>" style="width:50%;" <?php echo esc_attr( $disabled ); ?> />
						<input type="number" step="0.0001" class="advit-dest-lng" name="<?php echo esc_attr( $prefix ); ?>[lng]" value="<?php echo esc_attr( (string) ( $dest['lng'] ?? 0 ) ); ?>" style="width:50%;" <?php echo esc_attr( $disabled ); ?> />
					</span>
				</p>
				<p>
					<label><?php esc_html_e( 'Order', 'advit-ems' ); ?></label>
					<input type="number" min="1" max="100" name="<?php echo esc_attr( $prefix ); ?>[order]" value="<?php echo esc_attr( (string) ( $dest['order'] ?? 1 ) ); ?>" <?php echo esc_attr( $disabled ); ?> />
				</p>
			</div>
		</div>
		<?php
	}

	/**
	 * Render Tab 3: Homepage Sections + FAQ Repeater.
	 *
	 * @param array<string, mixed> $sections Homepage sections.
	 * @param bool                 $can_edit Edit flag.
	 * @return void
	 */
	private static function render_home_sections_tab( array $sections, bool $can_edit ): void {
		$disabled = $can_edit ? '' : 'disabled';
		$labels   = array(
			'statistics'       => __( 'Homepage Statistics', 'advit-ems' ),
			'pte_packages'     => __( 'PTE Preparation Packages', 'advit-ems' ),
			'band_estimator'   => __( 'IELTS Band Score Estimator', 'advit-ems' ),
			'course_cards'     => __( 'Course Cards', 'advit-ems' ),
			'pte_resources'   => __( 'PTE Practice Materials', 'advit-ems' ),
			'booking_requests' => __( 'English Test Dates & Class Requests', 'advit-ems' ),
			'teachers'         => __( 'Teacher Profiles', 'advit-ems' ),
			'wall_of_fame'     => __( 'Wall of Fame', 'advit-ems' ),
			'why_advit'        => __( 'Why ADVIT Highlights', 'advit-ems' ),
			'classroom_online' => __( 'Classroom & Online Modes', 'advit-ems' ),
			'testimonials'     => __( 'Testimonials Carousel', 'advit-ems' ),
			'faq'              => __( 'Frequently Asked Questions', 'advit-ems' ),
			'advit_message'    => __( 'Message from ADVIT', 'advit-ems' ),
			'blog_posts'       => __( 'Latest Blog Posts', 'advit-ems' ),
			'final_cta'        => __( 'Final Call to Action', 'advit-ems' ),
			'custom_cards'     => __( 'Your Custom Homepage Cards', 'advit-ems' ),
		);

		uasort(
			$sections,
			static function ( array $a, array $b ): int {
				return (int) ( $a['order'] ?? 99 ) <=> (int) ( $b['order'] ?? 99 );
			}
		);
		?>
		<h2><?php esc_html_e( 'Homepage Sections Order & Content', 'advit-ems' ); ?></h2>
		<p class="description"><?php esc_html_e( 'Edit section text, visibility, order, and card counts here. Hero text and photos are in Tab 2; program card text and images are in Tab 4; package, teacher, and testimonial cards use their ADVIT content menus. Enable “Your Custom Homepage Cards” to add your own cards with images, text, and links.', 'advit-ems' ); ?></p>
		<div id="advit-home-sections-list" class="advit-repeater">
			<?php foreach ( $sections as $key => $sec ) : ?>
				<?php $pfx = 'home_sections[' . $key . ']'; ?>
				<div class="advit-repeater-row advit-sortable-card">
					<div class="advit-repeater-head advit-home-section-head">
						<?php $section_admin_label = trim( (string) ( $sec['admin_label'] ?? '' ) ); ?>
						<strong><?php echo esc_html( '' !== $section_admin_label ? $section_admin_label : ( $labels[ $key ] ?? $key ) ); ?></strong>
						<div class="advit-home-section-controls">
							<button
								type="button"
								class="button advit-toggle-home-section"
								aria-expanded="true"
								aria-controls="<?php echo esc_attr( 'advit-home-section-content-' . $key ); ?>"
								aria-label="<?php esc_attr_e( 'Collapse section settings', 'advit-ems' ); ?>"
								title="<?php esc_attr_e( 'Collapse section settings', 'advit-ems' ); ?>"
								data-open-label="<?php esc_attr_e( 'Expand section settings', 'advit-ems' ); ?>"
								data-close-label="<?php esc_attr_e( 'Collapse section settings', 'advit-ems' ); ?>"
							><span aria-hidden="true">−</span></button>
							<?php if ( $can_edit ) : ?>
								<div class="advit-order-controls">
									<button type="button" class="button advit-move-up" title="<?php esc_attr_e( 'Move up', 'advit-ems' ); ?>" aria-label="<?php esc_attr_e( 'Move section up', 'advit-ems' ); ?>">↑</button>
									<button type="button" class="button advit-move-down" title="<?php esc_attr_e( 'Move down', 'advit-ems' ); ?>" aria-label="<?php esc_attr_e( 'Move section down', 'advit-ems' ); ?>">↓</button>
								</div>
							<?php endif; ?>
							<label><input type="checkbox" name="<?php echo esc_attr( $pfx ); ?>[enabled]" value="1" <?php checked( ! empty( $sec['enabled'] ) ); ?> <?php echo esc_attr( $disabled ); ?> /> <?php echo 'advit_message' === $key ? esc_html__( 'Show MD message on all devices', 'advit-ems' ) : esc_html__( 'Show Section', 'advit-ems' ); ?></label>
						</div>
					</div>
					<input type="hidden" class="advit-order-input" name="<?php echo esc_attr( $pfx ); ?>[order]" value="<?php echo esc_attr( (string) ( $sec['order'] ?? 1 ) ); ?>" />
					<div id="<?php echo esc_attr( 'advit-home-section-content-' . $key ); ?>" class="advit-home-section-content">
					<?php if ( 'pte_packages' === $key ) : ?>
						<p class="description"><?php esc_html_e( 'This controls the visibility and position of the PTE packages area. Edit package cards and the promotion banner in the Course Packages settings.', 'advit-ems' ); ?></p>
					<?php else : ?>
					<div class="advit-grid-2">
						<p>
							<label><?php esc_html_e( 'Section Title', 'advit-ems' ); ?></label>
							<input type="text" class="widefat" name="<?php echo esc_attr( $pfx ); ?>[title]" value="<?php echo esc_attr( (string) ( $sec['title'] ?? '' ) ); ?>" <?php echo esc_attr( $disabled ); ?> />
						</p>
						<p>
							<label><?php esc_html_e( 'Name shown in this settings list (optional)', 'advit-ems' ); ?></label>
							<input type="text" class="widefat" name="<?php echo esc_attr( $pfx ); ?>[admin_label]" value="<?php echo esc_attr( $section_admin_label ); ?>" <?php echo esc_attr( $disabled ); ?> />
						</p>
						<?php if ( 'wall_of_fame' === $key ) : ?>
							<p><label><?php esc_html_e( 'Homepage button', 'advit-ems' ); ?></label><span class="description"><?php esc_html_e( 'This always shows “Show all” and opens the full Wall of Fame page.', 'advit-ems' ); ?></span></p>
						<?php else : ?>
							<p>
								<label><?php esc_html_e( 'Button Label & URL', 'advit-ems' ); ?></label>
								<span style="display:flex;gap:6px;">
									<input type="text" name="<?php echo esc_attr( $pfx ); ?>[button_label]" value="<?php echo esc_attr( (string) ( $sec['button_label'] ?? '' ) ); ?>" style="width:45%;" <?php echo esc_attr( $disabled ); ?> />
									<input type="text" name="<?php echo esc_attr( $pfx ); ?>[button_url]" value="<?php echo esc_attr( (string) ( $sec['button_url'] ?? '' ) ); ?>" style="width:55%;" <?php echo esc_attr( $disabled ); ?> />
								</span>
							</p>
						<?php endif; ?>
						<p class="advit-col-span-2">
							<label><?php esc_html_e( 'Section Body', 'advit-ems' ); ?></label>
							<textarea rows="2" class="widefat" name="<?php echo esc_attr( $pfx ); ?>[body]" <?php echo esc_attr( $disabled ); ?>><?php echo esc_textarea( (string) ( $sec['body'] ?? '' ) ); ?></textarea>
						</p>
						<?php if ( 'advit_message' === $key ) : ?>
							<p><label><?php esc_html_e( 'Small label above title', 'advit-ems' ); ?><input type="text" class="widefat" name="<?php echo esc_attr( $pfx ); ?>[kicker]" value="<?php echo esc_attr( (string) ( $sec['kicker'] ?? '' ) ); ?>" <?php echo esc_attr( $disabled ); ?> /></label></p>
						<?php endif; ?>
						<?php if ( isset( $sec['card_count'] ) ) : ?>
							<p>
								<label><?php echo 'teachers' === $key ? esc_html__( 'Maximum teacher profiles to show (homepage & directory)', 'advit-ems' ) : ( 'wall_of_fame' === $key ? esc_html__( 'Wall of Fame cards on homepage', 'advit-ems' ) : esc_html__( 'Maximum cards to show', 'advit-ems' ) ); ?></label>
								<input type="number" min="1" max="12" name="<?php echo esc_attr( $pfx ); ?>[card_count]" value="<?php echo esc_attr( (string) $sec['card_count'] ); ?>" <?php echo esc_attr( $disabled ); ?> />
								<?php if ( 'teachers' === $key ) : ?><span class="description"><?php esc_html_e( 'This controls the number of profiles on the homepage and Our Teachers page.', 'advit-ems' ); ?></span><?php endif; ?>
							</p>
							<p>
								<label><?php echo 'wall_of_fame' === $key ? esc_html__( 'Wall of Fame desktop columns', 'advit-ems' ) : ( 'blog_posts' === $key ? esc_html__( 'Blog post desktop columns', 'advit-ems' ) : esc_html__( 'Desktop columns', 'advit-ems' ) ); ?></label>
								<select name="<?php echo esc_attr( $pfx ); ?>[columns]" <?php echo esc_attr( $disabled ); ?>>
									<?php for ( $columns = 1; $columns <= 4; ++$columns ) : ?>
										<option value="<?php echo esc_attr( (string) $columns ); ?>" <?php selected( (int) ( $sec['columns'] ?? 3 ), $columns ); ?>><?php echo esc_html( (string) $columns ); ?></option>
									<?php endfor; ?>
								</select>
								<?php if ( 'wall_of_fame' === $key ) : ?><span class="description"><?php esc_html_e( 'Choose how many result cards appear in each desktop row.', 'advit-ems' ); ?></span><?php endif; ?>
								<?php if ( 'blog_posts' === $key ) : ?><span class="description"><?php esc_html_e( 'Blog posts are shown in two columns by default; change the count for desktop layouts.', 'advit-ems' ); ?></span><?php endif; ?>
								<?php if ( 'custom_cards' === $key ) : ?><span class="description"><?php esc_html_e( 'This setting applies on wide screens. Tablet layouts use two columns and mobile layouts use one column for readability.', 'advit-ems' ); ?></span><?php endif; ?>
							</p>
							<?php if ( 'wall_of_fame' === $key ) : ?>
								<p>
									<label><?php esc_html_e( 'Results per full Wall of Fame page', 'advit-ems' ); ?>
										<input type="number" min="1" max="48" name="<?php echo esc_attr( $pfx ); ?>[page_count]" value="<?php echo esc_attr( (string) ( $sec['page_count'] ?? 12 ) ); ?>" <?php echo esc_attr( $disabled ); ?> />
									</label>
									<span class="description"><?php esc_html_e( 'Visitors can use Previous / Next to browse more verified results.', 'advit-ems' ); ?></span>
								</p>
								<p>
									<input type="hidden" name="<?php echo esc_attr( $pfx ); ?>[autoplay_enabled]" value="0" <?php echo esc_attr( $disabled ); ?> />
									<label><input type="checkbox" name="<?php echo esc_attr( $pfx ); ?>[autoplay_enabled]" value="1" <?php checked( ! empty( $sec['autoplay_enabled'] ) ); ?> <?php echo esc_attr( $disabled ); ?> /> <?php esc_html_e( 'Automatically rotate homepage results', 'advit-ems' ); ?></label>
								</p>
								<p>
									<label><?php esc_html_e( 'Seconds between results (3–30)', 'advit-ems' ); ?>
										<input type="number" min="3" max="30" name="<?php echo esc_attr( $pfx ); ?>[autoplay_seconds]" value="<?php echo esc_attr( (string) ( $sec['autoplay_seconds'] ?? 5 ) ); ?>" <?php echo esc_attr( $disabled ); ?> />
									</label>
									<span class="description"><?php esc_html_e( 'Automatic rotation pauses while a visitor interacts with the carousel or has reduced motion enabled.', 'advit-ems' ); ?></span>
								</p>
							<?php endif; ?>
							<p>
								<label><?php echo 'blog_posts' === $key ? esc_html__( 'Blog post card design', 'advit-ems' ) : esc_html__( 'Card design', 'advit-ems' ); ?></label>
								<select name="<?php echo esc_attr( $pfx ); ?>[card_style]" <?php echo esc_attr( $disabled ); ?>>
									<option value="standard" <?php selected( (string) ( $sec['card_style'] ?? 'standard' ), 'standard' ); ?>><?php esc_html_e( 'Standard', 'advit-ems' ); ?></option>
									<option value="compact" <?php selected( (string) ( $sec['card_style'] ?? 'standard' ), 'compact' ); ?>><?php esc_html_e( 'Compact', 'advit-ems' ); ?></option>
									<option value="featured" <?php selected( (string) ( $sec['card_style'] ?? 'standard' ), 'featured' ); ?>><?php esc_html_e( 'Featured', 'advit-ems' ); ?></option>
									<option value="bordered" <?php selected( (string) ( $sec['card_style'] ?? 'standard' ), 'bordered' ); ?>><?php esc_html_e( 'Bordered', 'advit-ems' ); ?></option>
									<option value="gradient" <?php selected( (string) ( $sec['card_style'] ?? 'standard' ), 'gradient' ); ?>><?php esc_html_e( 'Gradient', 'advit-ems' ); ?></option>
									<?php if ( 'custom_cards' === $key ) : ?><option value="glass" <?php selected( (string) ( $sec['card_style'] ?? 'standard' ), 'glass' ); ?>><?php esc_html_e( 'Glass', 'advit-ems' ); ?></option><?php endif; ?>
								</select>
								<?php if ( 'blog_posts' === $key ) : ?><span class="description"><?php esc_html_e( 'Choose one of five styles: standard, compact, featured, bordered, or gradient.', 'advit-ems' ); ?></span><?php endif; ?>
							</p>
							<?php if ( 'custom_cards' === $key ) : ?>
								<details class="advit-home-heading-settings">
									<summary><?php esc_html_e( 'Custom card spacing, size, and visibility', 'advit-ems' ); ?></summary>
									<div class="advit-grid-2">
										<p><label><?php esc_html_e( 'Gap between cards (px)', 'advit-ems' ); ?><input type="number" min="8" max="48" name="<?php echo esc_attr( $pfx ); ?>[card_gap]" value="<?php echo esc_attr( (string) ( $sec['card_gap'] ?? 24 ) ); ?>" <?php echo esc_attr( $disabled ); ?> /></label></p>
										<p><label><?php esc_html_e( 'Minimum card height (px)', 'advit-ems' ); ?><input type="number" min="200" max="900" name="<?php echo esc_attr( $pfx ); ?>[card_min_height]" value="<?php echo esc_attr( (string) ( $sec['card_min_height'] ?? 420 ) ); ?>" <?php echo esc_attr( $disabled ); ?> /></label></p>
										<p><label><?php esc_html_e( 'Card image height (px)', 'advit-ems' ); ?><input type="number" min="120" max="520" name="<?php echo esc_attr( $pfx ); ?>[image_height]" value="<?php echo esc_attr( (string) ( $sec['image_height'] ?? 300 ) ); ?>" <?php echo esc_attr( $disabled ); ?> /></label></p>
										<p><label><?php esc_html_e( 'Image fitting', 'advit-ems' ); ?>
											<select name="<?php echo esc_attr( $pfx ); ?>[image_fit]" <?php echo esc_attr( $disabled ); ?>>
												<option value="full" <?php selected( (string) ( $sec['image_fit'] ?? 'full' ), 'full' ); ?>><?php esc_html_e( 'Full card width (original proportions)', 'advit-ems' ); ?></option>
												<option value="contain" <?php selected( (string) ( $sec['image_fit'] ?? 'contain' ), 'contain' ); ?>><?php esc_html_e( 'Show full image (no crop)', 'advit-ems' ); ?></option>
												<option value="cover" <?php selected( (string) ( $sec['image_fit'] ?? 'contain' ), 'cover' ); ?>><?php esc_html_e( 'Fill image area (may crop)', 'advit-ems' ); ?></option>
											</select>
										</label></p>
										<p class="description advit-col-span-2"><?php esc_html_e( 'Full card width preserves the image proportions and automatically uses its full height.', 'advit-ems' ); ?></p>
										<?php
										$custom_card_visibility = array(
											'show_section_title' => __( 'Show section title', 'advit-ems' ),
											'show_section_description' => __( 'Show section description', 'advit-ems' ),
											'show_image' => __( 'Show card image', 'advit-ems' ),
											'show_tag' => __( 'Show small label', 'advit-ems' ),
											'show_title' => __( 'Show card title', 'advit-ems' ),
											'show_description' => __( 'Show card description', 'advit-ems' ),
											'show_button' => __( 'Show card button', 'advit-ems' ),
										);
										foreach ( $custom_card_visibility as $visibility_key => $visibility_label ) :
											?>
											<p>
												<input type="hidden" name="<?php echo esc_attr( $pfx ); ?>[<?php echo esc_attr( $visibility_key ); ?>]" value="0" <?php echo esc_attr( $disabled ); ?> />
												<label><input type="checkbox" name="<?php echo esc_attr( $pfx ); ?>[<?php echo esc_attr( $visibility_key ); ?>]" value="1" <?php checked( ! empty( $sec[ $visibility_key ] ) ); ?> <?php echo esc_attr( $disabled ); ?> /> <?php echo esc_html( $visibility_label ); ?></label>
											</p>
										<?php endforeach; ?>
									</div>
								</details>
							<?php endif; ?>
							<?php if ( 'blog_posts' === $key ) : ?>
								<details class="advit-home-heading-settings">
									<summary><?php esc_html_e( 'Blog thumbnail and description options', 'advit-ems' ); ?></summary>
									<p>
										<input type="hidden" name="<?php echo esc_attr( $pfx ); ?>[image_enabled]" value="0" <?php echo esc_attr( $disabled ); ?> />
										<label><input type="checkbox" name="<?php echo esc_attr( $pfx ); ?>[image_enabled]" value="1" <?php checked( ! empty( $sec['image_enabled'] ) ); ?> <?php echo esc_attr( $disabled ); ?> /> <?php esc_html_e( 'Show featured thumbnail', 'advit-ems' ); ?></label>
									</p>
									<div class="advit-grid-2">
										<p><label><?php esc_html_e( 'Image resolution (larger files may load slower)', 'advit-ems' ); ?>
											<select name="<?php echo esc_attr( $pfx ); ?>[image_size]" <?php echo esc_attr( $disabled ); ?>>
												<option value="medium" <?php selected( (string) ( $sec['image_size'] ?? 'medium' ), 'medium' ); ?>><?php esc_html_e( 'Medium — faster', 'advit-ems' ); ?></option>
												<option value="medium_large" <?php selected( (string) ( $sec['image_size'] ?? 'medium' ), 'medium_large' ); ?>><?php esc_html_e( 'Medium large', 'advit-ems' ); ?></option>
												<option value="large" <?php selected( (string) ( $sec['image_size'] ?? 'medium' ), 'large' ); ?>><?php esc_html_e( 'Large', 'advit-ems' ); ?></option>
											</select>
										</label></p>
										<p><label><?php esc_html_e( 'Thumbnail height (px)', 'advit-ems' ); ?>
											<input type="number" min="120" max="400" name="<?php echo esc_attr( $pfx ); ?>[image_height]" value="<?php echo esc_attr( (string) ( $sec['image_height'] ?? 180 ) ); ?>" <?php echo esc_attr( $disabled ); ?> />
										</label></p>
										<p>
											<input type="hidden" name="<?php echo esc_attr( $pfx ); ?>[excerpt_enabled]" value="0" <?php echo esc_attr( $disabled ); ?> />
											<label><input type="checkbox" name="<?php echo esc_attr( $pfx ); ?>[excerpt_enabled]" value="1" <?php checked( ! empty( $sec['excerpt_enabled'] ) ); ?> <?php echo esc_attr( $disabled ); ?> /> <?php esc_html_e( 'Show description/excerpt', 'advit-ems' ); ?></label>
										</p>
										<p><label><?php esc_html_e( 'Description length (words)', 'advit-ems' ); ?>
											<input type="number" min="10" max="60" name="<?php echo esc_attr( $pfx ); ?>[excerpt_words]" value="<?php echo esc_attr( (string) ( $sec['excerpt_words'] ?? 24 ) ); ?>" <?php echo esc_attr( $disabled ); ?> />
										</label></p>
									</div>
								</details>
							<?php endif; ?>
							<?php if ( 'course_cards' === $key && isset( $sec['pte_package_columns'] ) ) : ?>
								<p>
									<label><?php esc_html_e( 'PTE package cards to show', 'advit-ems' ); ?></label>
									<input type="number" min="1" max="12" name="<?php echo esc_attr( $pfx ); ?>[pte_package_count]" value="<?php echo esc_attr( (string) ( $sec['pte_package_count'] ?? 4 ) ); ?>" <?php echo esc_attr( $disabled ); ?> />
								</p>
								<p>
									<label><?php esc_html_e( 'PTE package desktop columns', 'advit-ems' ); ?></label>
									<select name="<?php echo esc_attr( $pfx ); ?>[pte_package_columns]" <?php echo esc_attr( $disabled ); ?>>
										<?php for ( $columns = 1; $columns <= 4; ++$columns ) : ?>
											<option value="<?php echo esc_attr( (string) $columns ); ?>" <?php selected( (int) ( $sec['pte_package_columns'] ?? 2 ), $columns ); ?>><?php echo esc_html( (string) $columns ); ?></option>
										<?php endfor; ?>
									</select>
								</p>
								<p class="advit-col-span-2">
									<label><?php esc_html_e( 'PTE package section heading', 'advit-ems' ); ?>
										<input type="text" class="widefat" name="<?php echo esc_attr( $pfx ); ?>[pte_package_kicker]" value="<?php echo esc_attr( (string) ( $sec['pte_package_kicker'] ?? '' ) ); ?>" <?php echo esc_attr( $disabled ); ?> />
										<input type="text" class="widefat" name="<?php echo esc_attr( $pfx ); ?>[pte_package_title]" value="<?php echo esc_attr( (string) ( $sec['pte_package_title'] ?? '' ) ); ?>" <?php echo esc_attr( $disabled ); ?> />
										<textarea rows="2" class="widefat" name="<?php echo esc_attr( $pfx ); ?>[pte_package_body]" <?php echo esc_attr( $disabled ); ?>><?php echo esc_textarea( (string) ( $sec['pte_package_body'] ?? '' ) ); ?></textarea>
									</label>
								</p>
								<details class="advit-home-heading-settings">
									<summary><?php esc_html_e( 'PTE package card content and design', 'advit-ems' ); ?></summary>
									<p><label><?php esc_html_e( 'Package card design', 'advit-ems' ); ?>
										<select name="<?php echo esc_attr( $pfx ); ?>[pte_package_card_style]" <?php echo esc_attr( $disabled ); ?>>
											<option value="standard" <?php selected( (string) ( $sec['pte_package_card_style'] ?? 'compact' ), 'standard' ); ?>><?php esc_html_e( 'Standard', 'advit-ems' ); ?></option>
											<option value="compact" <?php selected( (string) ( $sec['pte_package_card_style'] ?? 'compact' ), 'compact' ); ?>><?php esc_html_e( 'Compact', 'advit-ems' ); ?></option>
											<option value="featured" <?php selected( (string) ( $sec['pte_package_card_style'] ?? 'compact' ), 'featured' ); ?>><?php esc_html_e( 'Featured', 'advit-ems' ); ?></option>
											<option value="bordered" <?php selected( (string) ( $sec['pte_package_card_style'] ?? 'compact' ), 'bordered' ); ?>><?php esc_html_e( 'Bordered', 'advit-ems' ); ?></option>
											<option value="gradient" <?php selected( (string) ( $sec['pte_package_card_style'] ?? 'compact' ), 'gradient' ); ?>><?php esc_html_e( 'Gradient', 'advit-ems' ); ?></option>
										</select>
									</label></p>
									<div class="advit-grid-2">
										<?php
										$package_card_options = array(
											'image' => __( 'Show package image', 'advit-ems' ),
											'title' => __( 'Show package title', 'advit-ems' ),
											'meta' => __( 'Show duration and mode', 'advit-ems' ),
											'description' => __( 'Show package description', 'advit-ems' ),
											'details' => __( 'Show additional package details', 'advit-ems' ),
											'price' => __( 'Show package price / fee', 'advit-ems' ),
											'button' => __( 'Show package button', 'advit-ems' ),
										);
										foreach ( $package_card_options as $option => $label ) :
											$option_name = 'pte_package_show_' . $option;
											?>
											<p>
												<input type="hidden" name="<?php echo esc_attr( $pfx ); ?>[<?php echo esc_attr( $option_name ); ?>]" value="0" <?php echo esc_attr( $disabled ); ?> />
												<label><input type="checkbox" name="<?php echo esc_attr( $pfx ); ?>[<?php echo esc_attr( $option_name ); ?>]" value="1" <?php checked( ! empty( $sec[ $option_name ] ) ); ?> <?php echo esc_attr( $disabled ); ?> /> <?php echo esc_html( $label ); ?></label>
											</p>
										<?php endforeach; ?>
									</div>
								</details>
							<?php endif; ?>
						<?php endif; ?>
						<?php if ( 'course_cards' === $key && isset( $sec['pte_promo_slides'] ) ) : ?>
							<details class="advit-home-heading-settings advit-pte-promo-settings">
								<summary><?php esc_html_e( 'PTE new-class promotion banner / slider', 'advit-ems' ); ?></summary>
								<p>
									<input type="hidden" name="<?php echo esc_attr( $pfx ); ?>[pte_promo_enabled]" value="0" <?php echo esc_attr( $disabled ); ?> />
									<label><input type="checkbox" name="<?php echo esc_attr( $pfx ); ?>[pte_promo_enabled]" value="1" <?php checked( ! empty( $sec['pte_promo_enabled'] ) ); ?> <?php echo esc_attr( $disabled ); ?> /> <?php esc_html_e( 'Show the class promotion above PTE packages', 'advit-ems' ); ?></label>
								</p>
								<div class="advit-grid-2">
									<p><label><?php esc_html_e( 'Banner width (% of package area)', 'advit-ems' ); ?><input type="number" min="30" max="100" name="<?php echo esc_attr( $pfx ); ?>[pte_promo_width]" value="<?php echo esc_attr( (string) ( $sec['pte_promo_width'] ?? 100 ) ); ?>" <?php echo esc_attr( $disabled ); ?> /></label></p>
									<p><label><?php esc_html_e( 'Banner height (px)', 'advit-ems' ); ?><input type="number" min="120" max="720" name="<?php echo esc_attr( $pfx ); ?>[pte_promo_height]" value="<?php echo esc_attr( (string) ( $sec['pte_promo_height'] ?? 320 ) ); ?>" <?php echo esc_attr( $disabled ); ?> /></label></p>
									<?php foreach ( array( 'desktop' => __( 'Show on desktop', 'advit-ems' ), 'tablet' => __( 'Show on tablet', 'advit-ems' ), 'mobile' => __( 'Show on mobile', 'advit-ems' ) ) as $device => $label ) : ?>
										<p>
											<input type="hidden" name="<?php echo esc_attr( $pfx ); ?>[pte_promo_show_<?php echo esc_attr( $device ); ?>]" value="0" <?php echo esc_attr( $disabled ); ?> />
											<label><input type="checkbox" name="<?php echo esc_attr( $pfx ); ?>[pte_promo_show_<?php echo esc_attr( $device ); ?>]" value="1" <?php checked( ! empty( $sec[ 'pte_promo_show_' . $device ] ) ); ?> <?php echo esc_attr( $disabled ); ?> /> <?php echo esc_html( $label ); ?></label>
										</p>
									<?php endforeach; ?>
								</div>
								<p class="description"><?php esc_html_e( 'Add up to 8 slides. Each slide can be an image or a video; multiple slides rotate automatically. Use landscape media for a banner layout.', 'advit-ems' ); ?></p>
								<?php $promo_repeater_id = 'advit-pte-promo-slides'; ?>
								<div id="<?php echo esc_attr( $promo_repeater_id ); ?>" class="advit-repeater">
									<?php foreach ( (array) $sec['pte_promo_slides'] as $slide_index => $slide ) : ?>
										<?php self::render_pte_promo_slide_row( $pfx . '[pte_promo_slides]', (int) $slide_index, (array) $slide, $can_edit ); ?>
									<?php endforeach; ?>
									<?php if ( empty( $sec['pte_promo_slides'] ) ) : ?><p class="advit-empty-state"><?php esc_html_e( 'No promotion slides added yet.', 'advit-ems' ); ?></p><?php endif; ?>
								</div>
								<?php if ( $can_edit ) : ?>
									<p><button type="button" class="button advit-add-row" data-target="#<?php echo esc_attr( $promo_repeater_id ); ?>" data-template="#<?php echo esc_attr( $promo_repeater_id ); ?>-template" data-max-rows="8"><?php esc_html_e( '+ Add promotion slide', 'advit-ems' ); ?></button></p>
									<script type="text/html" id="<?php echo esc_attr( $promo_repeater_id ); ?>-template"><?php self::render_pte_promo_slide_row( $pfx . '[pte_promo_slides]', '__INDEX__', array(), true ); ?></script>
								<?php endif; ?>
							</details>
						<?php endif; ?>
						<?php if ( 'pte_resources' === $key ) : ?>
							<details class="advit-home-heading-settings">
								<summary><?php esc_html_e( 'PTE practice material card content', 'advit-ems' ); ?></summary>
								<div class="advit-grid-2">
									<?php
									$resource_card_options = array(
										'image' => __( 'Show card image', 'advit-ems' ),
										'category' => __( 'Show category label', 'advit-ems' ),
										'title' => __( 'Show title', 'advit-ems' ),
										'description' => __( 'Show description', 'advit-ems' ),
										'button' => __( 'Show Read more button', 'advit-ems' ),
									);
									foreach ( $resource_card_options as $option => $label ) :
										$option_name = 'show_' . $option;
										?>
										<p>
											<input type="hidden" name="<?php echo esc_attr( $pfx ); ?>[<?php echo esc_attr( $option_name ); ?>]" value="0" <?php echo esc_attr( $disabled ); ?> />
											<label><input type="checkbox" name="<?php echo esc_attr( $pfx ); ?>[<?php echo esc_attr( $option_name ); ?>]" value="1" <?php checked( ! empty( $sec[ $option_name ] ) ); ?> <?php echo esc_attr( $disabled ); ?> /> <?php echo esc_html( $label ); ?></label>
										</p>
									<?php endforeach; ?>
								</div>
							</details>
						<?php endif; ?>
						<?php if ( 'why_advit' === $key ) : ?>
							<p class="advit-col-span-2">
								<label><?php esc_html_e( 'Highlight card design', 'advit-ems' ); ?></label>
								<select name="<?php echo esc_attr( $pfx ); ?>[card_style]" <?php echo esc_attr( $disabled ); ?>>
									<option value="standard" <?php selected( (string) ( $sec['card_style'] ?? 'standard' ), 'standard' ); ?>><?php esc_html_e( 'Standard', 'advit-ems' ); ?></option>
									<option value="compact" <?php selected( (string) ( $sec['card_style'] ?? 'standard' ), 'compact' ); ?>><?php esc_html_e( 'Compact', 'advit-ems' ); ?></option>
									<option value="featured" <?php selected( (string) ( $sec['card_style'] ?? 'standard' ), 'featured' ); ?>><?php esc_html_e( 'Featured', 'advit-ems' ); ?></option>
									<option value="bordered" <?php selected( (string) ( $sec['card_style'] ?? 'standard' ), 'bordered' ); ?>><?php esc_html_e( 'Bordered', 'advit-ems' ); ?></option>
									<option value="gradient" <?php selected( (string) ( $sec['card_style'] ?? 'standard' ), 'gradient' ); ?>><?php esc_html_e( 'Gradient', 'advit-ems' ); ?></option>
								</select>
							</p>
						<?php endif; ?>
						<?php if ( 'statistics' === $key ) : ?>
							<p class="advit-col-span-2"><span class="description"><?php esc_html_e( 'Hide any statistic without removing it. Student count can update automatically from the enrolled student records or use a manual value.', 'advit-ems' ); ?></span></p>
							<p>
								<input type="hidden" name="<?php echo esc_attr( $pfx ); ?>[google_rating_enabled]" value="0" <?php echo esc_attr( $disabled ); ?> />
								<label><input type="checkbox" name="<?php echo esc_attr( $pfx ); ?>[google_rating_enabled]" value="1" <?php checked( ! empty( $sec['google_rating_enabled'] ) ); ?> <?php echo esc_attr( $disabled ); ?> /> <?php esc_html_e( 'Show Google rating statistic', 'advit-ems' ); ?></label>
							</p>
							<p><label><?php esc_html_e( 'Google rating value', 'advit-ems' ); ?><input type="text" class="widefat" name="<?php echo esc_attr( $pfx ); ?>[google_rating]" value="<?php echo esc_attr( (string) ( $sec['google_rating'] ?? '99%' ) ); ?>" <?php echo esc_attr( $disabled ); ?> /></label></p>
							<p><label><?php esc_html_e( 'Google rating label', 'advit-ems' ); ?><input type="text" class="widefat" name="<?php echo esc_attr( $pfx ); ?>[google_rating_label]" value="<?php echo esc_attr( (string) ( $sec['google_rating_label'] ?? '5★ GOOGLE RATINGS' ) ); ?>" <?php echo esc_attr( $disabled ); ?> /></label></p>
							<p>
								<input type="hidden" name="<?php echo esc_attr( $pfx ); ?>[instructors_enabled]" value="0" <?php echo esc_attr( $disabled ); ?> />
								<label><input type="checkbox" name="<?php echo esc_attr( $pfx ); ?>[instructors_enabled]" value="1" <?php checked( ! empty( $sec['instructors_enabled'] ) ); ?> <?php echo esc_attr( $disabled ); ?> /> <?php esc_html_e( 'Show instructor statistic', 'advit-ems' ); ?></label>
							</p>
							<p><label><?php esc_html_e( 'Instructor value', 'advit-ems' ); ?><input type="text" class="widefat" name="<?php echo esc_attr( $pfx ); ?>[instructors_value]" value="<?php echo esc_attr( (string) ( $sec['instructors_value'] ?? '90/90' ) ); ?>" <?php echo esc_attr( $disabled ); ?> /></label></p>
							<p><label><?php esc_html_e( 'Instructor label', 'advit-ems' ); ?><input type="text" class="widefat" name="<?php echo esc_attr( $pfx ); ?>[instructors_label]" value="<?php echo esc_attr( (string) ( $sec['instructors_label'] ?? 'INSTRUCTORS' ) ); ?>" <?php echo esc_attr( $disabled ); ?> /></label></p>
							<p>
								<input type="hidden" name="<?php echo esc_attr( $pfx ); ?>[students_enabled]" value="0" <?php echo esc_attr( $disabled ); ?> />
								<label><input type="checkbox" name="<?php echo esc_attr( $pfx ); ?>[students_enabled]" value="1" <?php checked( ! empty( $sec['students_enabled'] ) ); ?> <?php echo esc_attr( $disabled ); ?> /> <?php esc_html_e( 'Show student statistic', 'advit-ems' ); ?></label>
							</p>
							<p>
								<label><?php esc_html_e( 'Student count source', 'advit-ems' ); ?></label>
								<select name="<?php echo esc_attr( $pfx ); ?>[students_source]" <?php echo esc_attr( $disabled ); ?>>
									<option value="automatic" <?php selected( (string) ( $sec['students_source'] ?? 'automatic' ), 'automatic' ); ?>><?php esc_html_e( 'Automatic — enrolled student records', 'advit-ems' ); ?></option>
									<option value="manual" <?php selected( (string) ( $sec['students_source'] ?? 'automatic' ), 'manual' ); ?>><?php esc_html_e( 'Manual — use value below', 'advit-ems' ); ?></option>
								</select>
							</p>
							<p><label><?php esc_html_e( 'Manual student count', 'advit-ems' ); ?><input type="number" min="0" max="100000000" name="<?php echo esc_attr( $pfx ); ?>[students_manual_value]" value="<?php echo esc_attr( (string) ( $sec['students_manual_value'] ?? 5000 ) ); ?>" <?php echo esc_attr( $disabled ); ?> /></label></p>
							<p><label><?php esc_html_e( 'Student label', 'advit-ems' ); ?><input type="text" class="widefat" name="<?php echo esc_attr( $pfx ); ?>[students_label]" value="<?php echo esc_attr( (string) ( $sec['students_label'] ?? 'STUDENTS' ) ); ?>" <?php echo esc_attr( $disabled ); ?> /></label></p>
						<?php endif; ?>
					</div>
					<details class="advit-home-heading-settings">
						<summary><?php esc_html_e( 'Section heading design', 'advit-ems' ); ?></summary>
						<?php self::render_home_heading_design_fields( $pfx . '[heading_design]', (array) ( $sec['heading_design'] ?? array() ), $disabled ); ?>
					</details>
					<?php endif; ?>
					<?php if ( 'advit_message' === $key ) : ?>
						<details class="advit-home-heading-settings" open>
							<summary><?php esc_html_e( 'MD message photo and section design', 'advit-ems' ); ?></summary>
							<div class="advit-grid-2">
								<p class="advit-col-span-2">
									<label><input type="hidden" name="<?php echo esc_attr( $pfx ); ?>[image_enabled]" value="0" /><input type="checkbox" name="<?php echo esc_attr( $pfx ); ?>[image_enabled]" value="1" <?php checked( ! empty( $sec['image_enabled'] ) ); ?> <?php echo esc_attr( $disabled ); ?> /> <?php esc_html_e( 'Show the MD photo', 'advit-ems' ); ?></label>
									<?php self::render_media_picker( $pfx . '[image_id]', (int) ( $sec['image_id'] ?? 0 ), $can_edit ); ?>
								</p>
								<p><label><?php esc_html_e( 'Photo side on desktop/tablet', 'advit-ems' ); ?>
									<select name="<?php echo esc_attr( $pfx ); ?>[image_side]" <?php echo esc_attr( $disabled ); ?>>
										<option value="right" <?php selected( (string) ( $sec['image_side'] ?? 'right' ), 'right' ); ?>><?php esc_html_e( 'Right of message', 'advit-ems' ); ?></option>
										<option value="left" <?php selected( (string) ( $sec['image_side'] ?? 'right' ), 'left' ); ?>><?php esc_html_e( 'Left of message', 'advit-ems' ); ?></option>
									</select>
								</label></p>
								<p><label><?php esc_html_e( 'Photo placement on mobile', 'advit-ems' ); ?>
									<select name="<?php echo esc_attr( $pfx ); ?>[mobile_image_position]" <?php echo esc_attr( $disabled ); ?>>
										<option value="top" <?php selected( (string) ( $sec['mobile_image_position'] ?? 'bottom' ), 'top' ); ?>><?php esc_html_e( 'Above the message', 'advit-ems' ); ?></option>
										<option value="bottom" <?php selected( (string) ( $sec['mobile_image_position'] ?? 'bottom' ), 'bottom' ); ?>><?php esc_html_e( 'Below the message', 'advit-ems' ); ?></option>
									</select>
								</label></p>
								<p><label><?php esc_html_e( 'Photo crop / focus', 'advit-ems' ); ?>
									<select name="<?php echo esc_attr( $pfx ); ?>[image_object_position]" <?php echo esc_attr( $disabled ); ?>>
										<?php foreach ( array( 'center' => __( 'Center', 'advit-ems' ), 'top' => __( 'Top', 'advit-ems' ), 'bottom' => __( 'Bottom', 'advit-ems' ), 'left' => __( 'Left', 'advit-ems' ), 'right' => __( 'Right', 'advit-ems' ) ) as $position => $label ) : ?>
											<option value="<?php echo esc_attr( $position ); ?>" <?php selected( (string) ( $sec['image_object_position'] ?? 'center' ), $position ); ?>><?php echo esc_html( $label ); ?></option>
										<?php endforeach; ?>
									</select>
								</label></p>
								<p><label><?php esc_html_e( 'Photo frame effect', 'advit-ems' ); ?>
									<select name="<?php echo esc_attr( $pfx ); ?>[image_style]" <?php echo esc_attr( $disabled ); ?>>
										<option value="glow" <?php selected( (string) ( $sec['image_style'] ?? 'glow' ), 'glow' ); ?>><?php esc_html_e( 'Gold glow', 'advit-ems' ); ?></option>
										<option value="frame" <?php selected( (string) ( $sec['image_style'] ?? 'glow' ), 'frame' ); ?>><?php esc_html_e( 'Simple frame', 'advit-ems' ); ?></option>
										<option value="none" <?php selected( (string) ( $sec['image_style'] ?? 'glow' ), 'none' ); ?>><?php esc_html_e( 'No frame', 'advit-ems' ); ?></option>
									</select>
								</label></p>
								<p><label><?php esc_html_e( 'Photo border width (px)', 'advit-ems' ); ?><input type="number" min="0" max="12" name="<?php echo esc_attr( $pfx ); ?>[image_border_width]" value="<?php echo esc_attr( (string) ( $sec['image_border_width'] ?? 3 ) ); ?>" <?php echo esc_attr( $disabled ); ?> /></label></p>
								<p><label><?php esc_html_e( 'Photo border color', 'advit-ems' ); ?><input type="color" name="<?php echo esc_attr( $pfx ); ?>[image_border_color]" value="<?php echo esc_attr( (string) ( $sec['image_border_color'] ?? '#e7b943' ) ); ?>" <?php echo esc_attr( $disabled ); ?> /></label></p>
								<p><label><?php esc_html_e( 'Photo corner radius (px)', 'advit-ems' ); ?><input type="number" min="0" max="60" name="<?php echo esc_attr( $pfx ); ?>[image_border_radius]" value="<?php echo esc_attr( (string) ( $sec['image_border_radius'] ?? 22 ) ); ?>" <?php echo esc_attr( $disabled ); ?> /></label></p>
								<p><label><?php esc_html_e( 'Message text size (px)', 'advit-ems' ); ?><input type="number" min="14" max="28" name="<?php echo esc_attr( $pfx ); ?>[message_text_size]" value="<?php echo esc_attr( (string) ( $sec['message_text_size'] ?? 19 ) ); ?>" <?php echo esc_attr( $disabled ); ?> /></label></p>
								<p><label><?php esc_html_e( 'Message font family', 'advit-ems' ); ?>
									<select name="<?php echo esc_attr( $pfx ); ?>[message_font_family]" <?php echo esc_attr( $disabled ); ?>>
										<option value="system-sans" <?php selected( (string) ( $sec['message_font_family'] ?? 'geometric-sans' ), 'system-sans' ); ?>><?php esc_html_e( 'System Sans', 'advit-ems' ); ?></option>
										<option value="geometric-sans" <?php selected( (string) ( $sec['message_font_family'] ?? 'geometric-sans' ), 'geometric-sans' ); ?>><?php esc_html_e( 'Geometric Sans', 'advit-ems' ); ?></option>
										<option value="classic-serif" <?php selected( (string) ( $sec['message_font_family'] ?? 'geometric-sans' ), 'classic-serif' ); ?>><?php esc_html_e( 'Classic Serif', 'advit-ems' ); ?></option>
									</select>
								</label></p>
								<p><label><?php esc_html_e( 'Message text color', 'advit-ems' ); ?><input type="color" name="<?php echo esc_attr( $pfx ); ?>[message_text_color]" value="<?php echo esc_attr( (string) ( $sec['message_text_color'] ?? '#e7edf7' ) ); ?>" <?php echo esc_attr( $disabled ); ?> /></label></p>
								<p><label><?php esc_html_e( 'Small label color', 'advit-ems' ); ?><input type="color" name="<?php echo esc_attr( $pfx ); ?>[message_kicker_color]" value="<?php echo esc_attr( (string) ( $sec['message_kicker_color'] ?? '#e7b943' ) ); ?>" <?php echo esc_attr( $disabled ); ?> /></label></p>
								<p><label><?php esc_html_e( 'Button background color', 'advit-ems' ); ?><input type="color" name="<?php echo esc_attr( $pfx ); ?>[button_background_color]" value="<?php echo esc_attr( (string) ( $sec['button_background_color'] ?? '#a77800' ) ); ?>" <?php echo esc_attr( $disabled ); ?> /></label></p>
								<p><label><?php esc_html_e( 'Button text color', 'advit-ems' ); ?><input type="color" name="<?php echo esc_attr( $pfx ); ?>[button_text_color]" value="<?php echo esc_attr( (string) ( $sec['button_text_color'] ?? '#ffffff' ) ); ?>" <?php echo esc_attr( $disabled ); ?> /></label></p>
								<p><label><?php esc_html_e( 'Button text size (px)', 'advit-ems' ); ?><input type="number" min="12" max="24" name="<?php echo esc_attr( $pfx ); ?>[button_text_size]" value="<?php echo esc_attr( (string) ( $sec['button_text_size'] ?? 16 ) ); ?>" <?php echo esc_attr( $disabled ); ?> /></label></p>
								<p><label><?php esc_html_e( 'Section outer background', 'advit-ems' ); ?><input type="color" name="<?php echo esc_attr( $pfx ); ?>[section_background_color]" value="<?php echo esc_attr( (string) ( $sec['section_background_color'] ?? '#f1eadf' ) ); ?>" <?php echo esc_attr( $disabled ); ?> /></label></p>
								<p><label><?php esc_html_e( 'Message panel background start', 'advit-ems' ); ?><input type="color" name="<?php echo esc_attr( $pfx ); ?>[panel_background_start]" value="<?php echo esc_attr( (string) ( $sec['panel_background_start'] ?? '#0a1f44' ) ); ?>" <?php echo esc_attr( $disabled ); ?> /></label></p>
								<p><label><?php esc_html_e( 'Message panel background end', 'advit-ems' ); ?><input type="color" name="<?php echo esc_attr( $pfx ); ?>[panel_background_end]" value="<?php echo esc_attr( (string) ( $sec['panel_background_end'] ?? '#163c77' ) ); ?>" <?php echo esc_attr( $disabled ); ?> /></label></p>
							</div>
						</details>
					<?php endif; ?>
					<?php if ( 'course_cards' === $key ) : ?>
						<details class="advit-home-heading-settings">
							<summary><?php esc_html_e( 'PTE packages heading design', 'advit-ems' ); ?></summary>
							<?php self::render_home_heading_design_fields( $pfx . '[pte_heading_design]', (array) ( $sec['pte_heading_design'] ?? array() ), $disabled ); ?>
						</details>
					<?php endif; ?>

					<?php if ( in_array( $key, array( 'classroom_online', 'custom_cards' ), true ) ) : ?>
						<?php
						$items       = isset( $sec['items'] ) && is_array( $sec['items'] ) ? $sec['items'] : array();
						$repeater_id = 'advit-' . str_replace( '_', '-', $key ) . '-cards';
						$template_id = $repeater_id . '-template';
						?>
						<h4><?php esc_html_e( 'Editable cards', 'advit-ems' ); ?></h4>
						<div id="<?php echo esc_attr( $repeater_id ); ?>" class="advit-repeater">
							<?php foreach ( $items as $item_index => $item ) : ?>
								<?php self::render_home_card_row( $key, (int) $item_index, $item, $can_edit ); ?>
							<?php endforeach; ?>
							<?php if ( empty( $items ) ) : ?>
								<p class="advit-empty-state"><?php esc_html_e( 'No cards yet. Add a card below.', 'advit-ems' ); ?></p>
							<?php endif; ?>
						</div>
						<?php if ( $can_edit ) : ?>
							<p><button type="button" class="button advit-add-row" data-target="#<?php echo esc_attr( $repeater_id ); ?>" data-template="#<?php echo esc_attr( $template_id ); ?>"><?php esc_html_e( '+ Add Card', 'advit-ems' ); ?></button></p>
							<script type="text/html" id="<?php echo esc_attr( $template_id ); ?>">
								<?php self::render_home_card_row( $key, '__INDEX__', array( 'tag' => '', 'title' => '', 'body' => '', 'image_id' => 0, 'button_label' => '', 'button_action' => 'link', 'button_url' => '' ), true ); ?>
							</script>
						<?php endif; ?>
					<?php endif; ?>

					<?php if ( 'booking_requests' === $key ) : ?>
						<h4><?php esc_html_e( 'Exam-date request form', 'advit-ems' ); ?></h4>
						<div class="advit-grid-2">
							<p><label><?php esc_html_e( 'Form title', 'advit-ems' ); ?><input type="text" class="widefat" name="<?php echo esc_attr( $pfx ); ?>[exam_title]" value="<?php echo esc_attr( (string) ( $sec['exam_title'] ?? '' ) ); ?>" <?php echo esc_attr( $disabled ); ?> /></label></p>
							<p><label><?php esc_html_e( 'Submit button label', 'advit-ems' ); ?><input type="text" class="widefat" name="<?php echo esc_attr( $pfx ); ?>[exam_button_label]" value="<?php echo esc_attr( (string) ( $sec['exam_button_label'] ?? '' ) ); ?>" <?php echo esc_attr( $disabled ); ?> /></label></p>
							<p class="advit-col-span-2"><label><?php esc_html_e( 'Form description', 'advit-ems' ); ?><textarea rows="2" class="widefat" name="<?php echo esc_attr( $pfx ); ?>[exam_body]" <?php echo esc_attr( $disabled ); ?>><?php echo esc_textarea( (string) ( $sec['exam_body'] ?? '' ) ); ?></textarea></label></p>
							<p><label><?php esc_html_e( 'Preferred-date field label', 'advit-ems' ); ?><input type="text" class="widefat" name="<?php echo esc_attr( $pfx ); ?>[exam_date_label]" value="<?php echo esc_attr( (string) ( $sec['exam_date_label'] ?? '' ) ); ?>" <?php echo esc_attr( $disabled ); ?> /></label></p>
						</div>
						<h4><?php esc_html_e( 'IELTS official exam-date assistance', 'advit-ems' ); ?></h4>
						<div class="advit-grid-2">
							<p><label><?php esc_html_e( 'Form title', 'advit-ems' ); ?><input type="text" class="widefat" name="<?php echo esc_attr( $pfx ); ?>[ielts_exam_title]" value="<?php echo esc_attr( (string) ( $sec['ielts_exam_title'] ?? '' ) ); ?>" <?php echo esc_attr( $disabled ); ?> /></label></p>
							<p><label><?php esc_html_e( 'Submit button label', 'advit-ems' ); ?><input type="text" class="widefat" name="<?php echo esc_attr( $pfx ); ?>[ielts_exam_button_label]" value="<?php echo esc_attr( (string) ( $sec['ielts_exam_button_label'] ?? '' ) ); ?>" <?php echo esc_attr( $disabled ); ?> /></label></p>
							<p class="advit-col-span-2"><label><?php esc_html_e( 'Form description', 'advit-ems' ); ?><textarea rows="2" class="widefat" name="<?php echo esc_attr( $pfx ); ?>[ielts_exam_body]" <?php echo esc_attr( $disabled ); ?>><?php echo esc_textarea( (string) ( $sec['ielts_exam_body'] ?? '' ) ); ?></textarea></label></p>
							<p><label><?php esc_html_e( 'Preferred-date field label', 'advit-ems' ); ?><input type="text" class="widefat" name="<?php echo esc_attr( $pfx ); ?>[ielts_exam_date_label]" value="<?php echo esc_attr( (string) ( $sec['ielts_exam_date_label'] ?? '' ) ); ?>" <?php echo esc_attr( $disabled ); ?> /></label></p>
						</div>
						<h4><?php esc_html_e( 'Duolingo English Test date assistance', 'advit-ems' ); ?></h4>
						<div class="advit-grid-2">
							<p><label><?php esc_html_e( 'Form title', 'advit-ems' ); ?><input type="text" class="widefat" name="<?php echo esc_attr( $pfx ); ?>[duolingo_exam_title]" value="<?php echo esc_attr( (string) ( $sec['duolingo_exam_title'] ?? '' ) ); ?>" <?php echo esc_attr( $disabled ); ?> /></label></p>
							<p><label><?php esc_html_e( 'Submit button label', 'advit-ems' ); ?><input type="text" class="widefat" name="<?php echo esc_attr( $pfx ); ?>[duolingo_exam_button_label]" value="<?php echo esc_attr( (string) ( $sec['duolingo_exam_button_label'] ?? '' ) ); ?>" <?php echo esc_attr( $disabled ); ?> /></label></p>
							<p class="advit-col-span-2"><label><?php esc_html_e( 'Form description', 'advit-ems' ); ?><textarea rows="2" class="widefat" name="<?php echo esc_attr( $pfx ); ?>[duolingo_exam_body]" <?php echo esc_attr( $disabled ); ?>><?php echo esc_textarea( (string) ( $sec['duolingo_exam_body'] ?? '' ) ); ?></textarea></label></p>
							<p><label><?php esc_html_e( 'Preferred-date field label', 'advit-ems' ); ?><input type="text" class="widefat" name="<?php echo esc_attr( $pfx ); ?>[duolingo_exam_date_label]" value="<?php echo esc_attr( (string) ( $sec['duolingo_exam_date_label'] ?? '' ) ); ?>" <?php echo esc_attr( $disabled ); ?> /></label></p>
						</div>
						<h4><?php esc_html_e( 'Class request form', 'advit-ems' ); ?></h4>
						<div class="advit-grid-2">
							<p><label><?php esc_html_e( 'Form title', 'advit-ems' ); ?><input type="text" class="widefat" name="<?php echo esc_attr( $pfx ); ?>[class_title]" value="<?php echo esc_attr( (string) ( $sec['class_title'] ?? '' ) ); ?>" <?php echo esc_attr( $disabled ); ?> /></label></p>
							<p><label><?php esc_html_e( 'Submit button label', 'advit-ems' ); ?><input type="text" class="widefat" name="<?php echo esc_attr( $pfx ); ?>[class_button_label]" value="<?php echo esc_attr( (string) ( $sec['class_button_label'] ?? '' ) ); ?>" <?php echo esc_attr( $disabled ); ?> /></label></p>
							<p class="advit-col-span-2"><label><?php esc_html_e( 'Form description', 'advit-ems' ); ?><textarea rows="2" class="widefat" name="<?php echo esc_attr( $pfx ); ?>[class_body]" <?php echo esc_attr( $disabled ); ?>><?php echo esc_textarea( (string) ( $sec['class_body'] ?? '' ) ); ?></textarea></label></p>
							<p><label><?php esc_html_e( 'Preferred-date field label', 'advit-ems' ); ?><input type="text" class="widefat" name="<?php echo esc_attr( $pfx ); ?>[class_date_label]" value="<?php echo esc_attr( (string) ( $sec['class_date_label'] ?? '' ) ); ?>" <?php echo esc_attr( $disabled ); ?> /></label></p>
							<p><label><?php esc_html_e( 'Course field default', 'advit-ems' ); ?><input type="text" class="widefat" name="<?php echo esc_attr( $pfx ); ?>[course]" value="<?php echo esc_attr( (string) ( $sec['course'] ?? '' ) ); ?>" <?php echo esc_attr( $disabled ); ?> /></label></p>
						</div>
						<h4><?php esc_html_e( 'Free demo-session request form', 'advit-ems' ); ?></h4>
						<div class="advit-grid-2">
							<p><label><?php esc_html_e( 'Form title', 'advit-ems' ); ?><input type="text" class="widefat" name="<?php echo esc_attr( $pfx ); ?>[demo_title]" value="<?php echo esc_attr( (string) ( $sec['demo_title'] ?? '' ) ); ?>" <?php echo esc_attr( $disabled ); ?> /></label></p>
							<p><label><?php esc_html_e( 'Submit button label', 'advit-ems' ); ?><input type="text" class="widefat" name="<?php echo esc_attr( $pfx ); ?>[demo_button_label]" value="<?php echo esc_attr( (string) ( $sec['demo_button_label'] ?? '' ) ); ?>" <?php echo esc_attr( $disabled ); ?> /></label></p>
							<p class="advit-col-span-2"><label><?php esc_html_e( 'Form description', 'advit-ems' ); ?><textarea rows="2" class="widefat" name="<?php echo esc_attr( $pfx ); ?>[demo_body]" <?php echo esc_attr( $disabled ); ?>><?php echo esc_textarea( (string) ( $sec['demo_body'] ?? '' ) ); ?></textarea></label></p>
							<p><label><?php esc_html_e( 'Preferred-date field label', 'advit-ems' ); ?><input type="text" class="widefat" name="<?php echo esc_attr( $pfx ); ?>[demo_date_label]" value="<?php echo esc_attr( (string) ( $sec['demo_date_label'] ?? '' ) ); ?>" <?php echo esc_attr( $disabled ); ?> /></label></p>
						</div>
						<h4><?php esc_html_e( 'PTE, IELTS & Duolingo practice-test calendar card', 'advit-ems' ); ?></h4>
						<div class="advit-grid-2">
							<p><label><?php esc_html_e( 'Card title', 'advit-ems' ); ?><input type="text" class="widefat" name="<?php echo esc_attr( $pfx ); ?>[mock_test_title]" value="<?php echo esc_attr( (string) ( $sec['mock_test_title'] ?? '' ) ); ?>" <?php echo esc_attr( $disabled ); ?> /></label></p>
							<p class="advit-col-span-2"><label><?php esc_html_e( 'Card description', 'advit-ems' ); ?><textarea rows="2" class="widefat" name="<?php echo esc_attr( $pfx ); ?>[mock_test_body]" <?php echo esc_attr( $disabled ); ?>><?php echo esc_textarea( (string) ( $sec['mock_test_body'] ?? '' ) ); ?></textarea></label></p>
						</div>
						<p class="description"><?php esc_html_e( 'Configure appointment days/times in ADVIT EMS → Booking Requests, and mock-test dates, categories, seats, and fees in ADVIT EMS → Event Schedule. Official external exam dates are requests only until the provider confirms them.', 'advit-ems' ); ?></p>
					<?php endif; ?>

					<?php if ( 'why_advit' === $key ) : ?>
						<h4><?php esc_html_e( 'Editable highlight cards', 'advit-ems' ); ?></h4>
						<div id="advit-why-items" class="advit-repeater">
							<?php
							$items = isset( $sec['items'] ) && is_array( $sec['items'] ) ? $sec['items'] : array();
							foreach ( $items as $item_index => $item ) :
								$item_prefix = $pfx . '[items][' . (int) $item_index . ']';
								?>
								<div class="advit-repeater-row">
									<div class="advit-repeater-head"><strong><?php esc_html_e( 'Highlight', 'advit-ems' ); ?> <?php echo esc_html( (string) ( $item_index + 1 ) ); ?><?php if ( $can_edit ) : ?> <button type="button" class="button-link advit-remove-row"><?php esc_html_e( 'Remove', 'advit-ems' ); ?></button><?php endif; ?></strong></div>
									<div class="advit-grid-2">
										<p><label><?php esc_html_e( 'Icon', 'advit-ems' ); ?>
											<select name="<?php echo esc_attr( $item_prefix ); ?>[icon]" <?php echo esc_attr( $disabled ); ?>>
												<?php foreach ( array( 'book' => __( 'Book', 'advit-ems' ), 'laptop' => __( 'Laptop', 'advit-ems' ), 'clipboard' => __( 'Clipboard', 'advit-ems' ), 'calendar' => __( 'Calendar', 'advit-ems' ), 'support' => __( 'Support', 'advit-ems' ), 'globe' => __( 'Globe', 'advit-ems' ) ) as $icon_value => $icon_label ) : ?>
													<option value="<?php echo esc_attr( $icon_value ); ?>" <?php selected( (string) ( $item['icon'] ?? 'book' ), $icon_value ); ?>><?php echo esc_html( $icon_label ); ?></option>
												<?php endforeach; ?>
											</select>
										</label></p>
										<p><label><?php esc_html_e( 'Heading', 'advit-ems' ); ?><input type="text" class="widefat" name="<?php echo esc_attr( $item_prefix ); ?>[title]" value="<?php echo esc_attr( (string) ( $item['title'] ?? '' ) ); ?>" <?php echo esc_attr( $disabled ); ?> /></label></p>
										<p class="advit-col-span-2"><label><?php esc_html_e( 'Description', 'advit-ems' ); ?><textarea rows="2" class="widefat" name="<?php echo esc_attr( $item_prefix ); ?>[body]" <?php echo esc_attr( $disabled ); ?>><?php echo esc_textarea( (string) ( $item['body'] ?? '' ) ); ?></textarea></label></p>
									</div>
								</div>
							<?php endforeach; ?>
						</div>
						<?php if ( $can_edit ) : ?>
							<p><button type="button" class="button advit-add-row" data-target="#advit-why-items" data-template="#advit-tpl-why-item"><?php esc_html_e( '+ Add Highlight', 'advit-ems' ); ?></button></p>
							<script type="text/html" id="advit-tpl-why-item">
								<div class="advit-repeater-row">
									<div class="advit-repeater-head"><strong><?php esc_html_e( 'New Highlight', 'advit-ems' ); ?> <button type="button" class="button-link advit-remove-row"><?php esc_html_e( 'Remove', 'advit-ems' ); ?></button></strong></div>
									<div class="advit-grid-2">
										<p><label><?php esc_html_e( 'Icon', 'advit-ems' ); ?><select name="home_sections[why_advit][items][__INDEX__][icon]"><option value="book"><?php esc_html_e( 'Book', 'advit-ems' ); ?></option><option value="laptop"><?php esc_html_e( 'Laptop', 'advit-ems' ); ?></option><option value="clipboard"><?php esc_html_e( 'Clipboard', 'advit-ems' ); ?></option><option value="calendar"><?php esc_html_e( 'Calendar', 'advit-ems' ); ?></option><option value="support"><?php esc_html_e( 'Support', 'advit-ems' ); ?></option><option value="globe"><?php esc_html_e( 'Globe', 'advit-ems' ); ?></option></select></label></p>
										<p><label><?php esc_html_e( 'Heading', 'advit-ems' ); ?><input type="text" class="widefat" name="home_sections[why_advit][items][__INDEX__][title]" /></label></p>
										<p class="advit-col-span-2"><label><?php esc_html_e( 'Description', 'advit-ems' ); ?><textarea rows="2" class="widefat" name="home_sections[why_advit][items][__INDEX__][body]"></textarea></label></p>
									</div>
								</div>
							</script>
						<?php endif; ?>
					<?php endif; ?>

					<?php if ( 'faq' === $key ) : ?>
						<h4><?php esc_html_e( 'FAQ Items', 'advit-ems' ); ?></h4>
						<div id="advit-faq-repeater" class="advit-repeater">
							<?php
							$faqs = isset( $sec['items'] ) && is_array( $sec['items'] ) ? $sec['items'] : array();
							foreach ( $faqs as $fi => $faq ) {
								self::render_faq_row( (int) $fi, $faq, $can_edit );
							}
							?>
						</div>
						<?php if ( $can_edit ) : ?>
							<p><button type="button" class="button advit-add-row" data-target="#advit-faq-repeater" data-template="#advit-tpl-faq"><?php esc_html_e( '+ Add FAQ Item', 'advit-ems' ); ?></button></p>
							<script type="text/html" id="advit-tpl-faq">
								<?php self::render_faq_row( '__INDEX__', array( 'question' => '', 'answer' => '', 'order' => 1 ), true ); ?>
							</script>
						<?php endif; ?>
					<?php endif; ?>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
		<?php
	}

	/**
	 * Render central exact-text overrides for translated theme/plugin strings.
	 *
	 * @param array<int, array<string, mixed>> $items    Existing overrides.
	 * @param bool                             $can_edit Edit permission flag.
	 * @return void
	 */
	private static function render_template_text_tab( array $items, bool $can_edit ): void {
		?>
		<div class="advit-section-intro">
			<h2><?php esc_html_e( 'Template & Interface Text', 'advit-ems' ); ?></h2>
			<p class="description"><?php esc_html_e( 'Override exact text strings used by translated theme and plugin templates. Enter the original wording exactly as it appears, then the replacement. For page/post titles and content, use the WordPress editor or the Pages tab. Text that is hard-coded without a translation function must first be added to the content/settings editor or updated in the theme.', 'advit-ems' ); ?></p>
		</div>
		<div id="advit-template-text-repeater" class="advit-repeater">
			<?php foreach ( $items as $index => $item ) : ?>
				<?php self::render_template_text_row( (int) $index, $item, $can_edit ); ?>
			<?php endforeach; ?>
			<?php if ( empty( $items ) ) : ?>
				<p class="advit-empty-state"><?php esc_html_e( 'No template text overrides yet. Add the exact source text and your replacement below.', 'advit-ems' ); ?></p>
			<?php endif; ?>
		</div>
		<?php if ( $can_edit ) : ?>
			<p><button type="button" class="button advit-add-row" data-target="#advit-template-text-repeater" data-template="#advit-template-text-template"><?php esc_html_e( '+ Add Text Override', 'advit-ems' ); ?></button></p>
			<script type="text/html" id="advit-template-text-template">
				<?php self::render_template_text_row( '__INDEX__', array( 'source' => '', 'replacement' => '' ), true ); ?>
			</script>
		<?php endif; ?>
		<?php
	}

	/**
	 * Render one central text override row.
	 *
	 * @param int|string               $index    Row index.
	 * @param array<string, mixed>     $item     Override values.
	 * @param bool                     $can_edit Edit permission flag.
	 * @return void
	 */
	private static function render_template_text_row( int|string $index, array $item, bool $can_edit ): void {
		$disabled = $can_edit ? '' : 'disabled';
		?>
		<div class="advit-repeater-row">
			<div class="advit-grid-2">
				<p><label><?php esc_html_e( 'Original text (exact match)', 'advit-ems' ); ?><input type="text" class="widefat" name="template_text[items][<?php echo esc_attr( (string) $index ); ?>][source]" value="<?php echo esc_attr( (string) ( $item['source'] ?? '' ) ); ?>" maxlength="500" <?php echo esc_attr( $disabled ); ?> /></label></p>
				<p><label><?php esc_html_e( 'Replacement text', 'advit-ems' ); ?><input type="text" class="widefat" name="template_text[items][<?php echo esc_attr( (string) $index ); ?>][replacement]" value="<?php echo esc_attr( (string) ( $item['replacement'] ?? '' ) ); ?>" maxlength="500" <?php echo esc_attr( $disabled ); ?> /></label></p>
			</div>
			<?php if ( $can_edit ) : ?>
				<button type="button" class="button-link advit-remove-row"><?php esc_html_e( 'Remove', 'advit-ems' ); ?></button>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Render configurable homepage heading appearance controls.
	 *
	 * @param string               $prefix  Field name prefix.
	 * @param array<string, mixed> $design  Heading design values.
	 * @param string               $disabled Disabled attribute.
	 * @return void
	 */
	private static function render_home_heading_design_fields( string $prefix, array $design, string $disabled ): void {
		?>
		<div class="advit-grid-2">
			<p>
				<label><?php esc_html_e( 'Style preset', 'advit-ems' ); ?>
					<select name="<?php echo esc_attr( $prefix ); ?>[style]" <?php echo esc_attr( $disabled ); ?>>
						<?php foreach ( array( 'banner' => __( 'Navy & gold banner', 'advit-ems' ), 'outline' => __( 'Outlined', 'advit-ems' ), 'gradient' => __( 'Layered gradient', 'advit-ems' ), 'minimal' => __( 'Minimal', 'advit-ems' ) ) as $value => $label ) : ?>
							<option value="<?php echo esc_attr( $value ); ?>" <?php selected( (string) ( $design['style'] ?? 'banner' ), $value ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
			</p>
			<p>
				<label><?php esc_html_e( 'Symbol', 'advit-ems' ); ?>
					<select name="<?php echo esc_attr( $prefix ); ?>[icon]" <?php echo esc_attr( $disabled ); ?>>
						<?php foreach ( array( 'auto' => __( 'Match the title automatically', 'advit-ems' ), 'graduation-cap' => __( 'Graduation cap', 'advit-ems' ), 'book' => __( 'Book', 'advit-ems' ), 'books' => __( 'Books', 'advit-ems' ), 'teacher' => __( 'Teacher', 'advit-ems' ), 'computer' => __( 'Computer / class', 'advit-ems' ), 'globe' => __( 'Globe', 'advit-ems' ), 'award' => __( 'Award', 'advit-ems' ), 'none' => __( 'No symbol', 'advit-ems' ) ) as $value => $label ) : ?>
							<option value="<?php echo esc_attr( $value ); ?>" <?php selected( (string) ( $design['icon'] ?? 'auto' ), $value ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
			</p>
			<p>
				<label><?php esc_html_e( 'Title text effect', 'advit-ems' ); ?>
					<select name="<?php echo esc_attr( $prefix ); ?>[text_effect]" <?php echo esc_attr( $disabled ); ?>>
						<option value="flat" <?php selected( (string) ( $design['text_effect'] ?? '3d' ), 'flat' ); ?>><?php esc_html_e( 'Flat', 'advit-ems' ); ?></option>
						<option value="3d" <?php selected( (string) ( $design['text_effect'] ?? '3d' ), '3d' ); ?>><?php esc_html_e( 'Soft 3D', 'advit-ems' ); ?></option>
					</select>
				</label>
			</p>
			<p>
				<label><?php esc_html_e( 'Font family', 'advit-ems' ); ?>
					<select name="<?php echo esc_attr( $prefix ); ?>[font_family]" <?php echo esc_attr( $disabled ); ?>>
						<option value="system-sans" <?php selected( (string) ( $design['font_family'] ?? 'geometric-sans' ), 'system-sans' ); ?>><?php esc_html_e( 'System Sans', 'advit-ems' ); ?></option>
						<option value="geometric-sans" <?php selected( (string) ( $design['font_family'] ?? 'geometric-sans' ), 'geometric-sans' ); ?>><?php esc_html_e( 'Geometric Sans', 'advit-ems' ); ?></option>
						<option value="classic-serif" <?php selected( (string) ( $design['font_family'] ?? 'geometric-sans' ), 'classic-serif' ); ?>><?php esc_html_e( 'Classic Serif', 'advit-ems' ); ?></option>
					</select>
				</label>
			</p>
			<p>
				<label><?php esc_html_e( 'Font size (px)', 'advit-ems' ); ?><input type="number" min="18" max="56" name="<?php echo esc_attr( $prefix ); ?>[font_size]" value="<?php echo esc_attr( (string) ( $design['font_size'] ?? 42 ) ); ?>" <?php echo esc_attr( $disabled ); ?> /></label>
			</p>
			<p>
				<label><?php esc_html_e( 'Font weight', 'advit-ems' ); ?>
					<select name="<?php echo esc_attr( $prefix ); ?>[font_weight]" <?php echo esc_attr( $disabled ); ?>>
						<?php foreach ( array( '500', '600', '700', '800', '900' ) as $weight ) : ?>
							<option value="<?php echo esc_attr( $weight ); ?>" <?php selected( (string) ( $design['font_weight'] ?? '800' ), $weight ); ?>><?php echo esc_html( $weight ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
			</p>
			<p>
				<label><?php esc_html_e( 'Banner height (px)', 'advit-ems' ); ?><input type="number" min="60" max="180" name="<?php echo esc_attr( $prefix ); ?>[height]" value="<?php echo esc_attr( (string) ( $design['height'] ?? 104 ) ); ?>" <?php echo esc_attr( $disabled ); ?> /></label>
			</p>
			<p>
				<label><?php esc_html_e( 'Text color', 'advit-ems' ); ?><input type="color" name="<?php echo esc_attr( $prefix ); ?>[text_color]" value="<?php echo esc_attr( (string) ( $design['text_color'] ?? '#ffffff' ) ); ?>" <?php echo esc_attr( $disabled ); ?> /></label>
			</p>
			<p>
				<label><?php esc_html_e( 'Background start color', 'advit-ems' ); ?><input type="color" name="<?php echo esc_attr( $prefix ); ?>[background_start]" value="<?php echo esc_attr( (string) ( $design['background_start'] ?? '#071a37' ) ); ?>" <?php echo esc_attr( $disabled ); ?> /></label>
			</p>
			<p>
				<label><?php esc_html_e( 'Background end color', 'advit-ems' ); ?><input type="color" name="<?php echo esc_attr( $prefix ); ?>[background_end]" value="<?php echo esc_attr( (string) ( $design['background_end'] ?? '#123f77' ) ); ?>" <?php echo esc_attr( $disabled ); ?> /></label>
			</p>
			<p>
				<label><?php esc_html_e( 'Border color', 'advit-ems' ); ?><input type="color" name="<?php echo esc_attr( $prefix ); ?>[border_color]" value="<?php echo esc_attr( (string) ( $design['border_color'] ?? '#e7b943' ) ); ?>" <?php echo esc_attr( $disabled ); ?> /></label>
			</p>
			<p>
				<label><?php esc_html_e( 'Border width (px)', 'advit-ems' ); ?><input type="number" min="0" max="10" name="<?php echo esc_attr( $prefix ); ?>[border_width]" value="<?php echo esc_attr( (string) ( $design['border_width'] ?? 3 ) ); ?>" <?php echo esc_attr( $disabled ); ?> /></label>
			</p>
			<p>
				<label><?php esc_html_e( 'Corner radius (px)', 'advit-ems' ); ?><input type="number" min="0" max="48" name="<?php echo esc_attr( $prefix ); ?>[border_radius]" value="<?php echo esc_attr( (string) ( $design['border_radius'] ?? 18 ) ); ?>" <?php echo esc_attr( $disabled ); ?> /></label>
			</p>
		</div>
		<?php
	}

	/**
	 * Render a single FAQ repeater item.
	 *
	 * @param int|string           $index    Row index.
	 * @param array<string, mixed> $faq      FAQ data.
	 * @param bool                 $can_edit Edit flag.
	 * @return void
	 */
	private static function render_faq_row( int|string $index, array $faq, bool $can_edit ): void {
		$disabled = $can_edit ? '' : 'disabled';
		$prefix   = 'home_sections[faq][items][' . $index . ']';
		?>
		<div class="advit-repeater-row advit-sub-row">
			<div class="advit-repeater-head">
				<span><?php esc_html_e( 'FAQ Item', 'advit-ems' ); ?></span>
				<?php if ( $can_edit ) : ?>
					<button type="button" class="button-link advit-remove-row"><?php esc_html_e( 'Remove', 'advit-ems' ); ?></button>
				<?php endif; ?>
			</div>
			<div class="advit-grid-2">
				<p>
					<label><?php esc_html_e( 'Question', 'advit-ems' ); ?></label>
					<input type="text" class="widefat" name="<?php echo esc_attr( $prefix ); ?>[question]" value="<?php echo esc_attr( (string) ( $faq['question'] ?? '' ) ); ?>" <?php echo esc_attr( $disabled ); ?> />
				</p>
				<p>
					<label><?php esc_html_e( 'Order', 'advit-ems' ); ?></label>
					<input type="number" min="1" max="100" name="<?php echo esc_attr( $prefix ); ?>[order]" value="<?php echo esc_attr( (string) ( $faq['order'] ?? 1 ) ); ?>" <?php echo esc_attr( $disabled ); ?> />
				</p>
				<p class="advit-col-span-2">
					<label><?php esc_html_e( 'Answer', 'advit-ems' ); ?></label>
					<textarea rows="2" class="widefat" name="<?php echo esc_attr( $prefix ); ?>[answer]" <?php echo esc_attr( $disabled ); ?>><?php echo esc_textarea( (string) ( $faq['answer'] ?? '' ) ); ?></textarea>
				</p>
			</div>
		</div>
		<?php
	}

	/**
	 * Render an editable homepage card.
	 *
	 * @param string               $section_key Section key.
	 * @param int|string           $index       Row index.
	 * @param array<string, mixed> $item        Card content.
	 * @param bool                 $can_edit    Edit permission.
	 * @return void
	 */
	private static function render_home_card_row( string $section_key, int|string $index, array $item, bool $can_edit ): void {
		$disabled = $can_edit ? '' : 'disabled';
		$prefix   = 'home_sections[' . $section_key . '][items][' . $index . ']';
		?>
		<div class="advit-repeater-row advit-sub-row">
			<div class="advit-repeater-head">
				<strong><?php esc_html_e( 'Card', 'advit-ems' ); ?></strong>
				<?php if ( $can_edit ) : ?>
					<button type="button" class="button-link advit-remove-row"><?php esc_html_e( 'Remove', 'advit-ems' ); ?></button>
				<?php endif; ?>
			</div>
			<div class="advit-grid-2">
				<p>
					<label><?php esc_html_e( 'Small label (optional)', 'advit-ems' ); ?></label>
					<input type="text" class="widefat" name="<?php echo esc_attr( $prefix ); ?>[tag]" value="<?php echo esc_attr( (string) ( $item['tag'] ?? '' ) ); ?>" <?php echo esc_attr( $disabled ); ?> />
				</p>
				<p>
					<label><?php esc_html_e( 'Card title', 'advit-ems' ); ?></label>
					<input type="text" class="widefat" name="<?php echo esc_attr( $prefix ); ?>[title]" value="<?php echo esc_attr( (string) ( $item['title'] ?? '' ) ); ?>" required <?php echo esc_attr( $disabled ); ?> />
				</p>
				<p class="advit-col-span-2">
					<label><?php esc_html_e( 'Card description', 'advit-ems' ); ?></label>
					<textarea rows="2" class="widefat" name="<?php echo esc_attr( $prefix ); ?>[body]" <?php echo esc_attr( $disabled ); ?>><?php echo esc_textarea( (string) ( $item['body'] ?? '' ) ); ?></textarea>
				</p>
				<?php if ( 'custom_cards' === $section_key ) : ?>
					<p>
						<label><?php esc_html_e( 'Card media type', 'advit-ems' ); ?>
							<select name="<?php echo esc_attr( $prefix ); ?>[media_type]" data-custom-card-media-type <?php echo esc_attr( $disabled ); ?>>
								<option value="image" <?php selected( (string) ( $item['media_type'] ?? 'image' ), 'image' ); ?>><?php esc_html_e( 'Image', 'advit-ems' ); ?></option>
								<option value="video" <?php selected( (string) ( $item['media_type'] ?? 'image' ), 'video' ); ?>><?php esc_html_e( 'Video', 'advit-ems' ); ?></option>
							</select>
						</label>
					</p>
				<?php endif; ?>
				<p>
					<label><?php echo 'custom_cards' === $section_key ? esc_html__( 'Card image / video thumbnail', 'advit-ems' ) : esc_html__( 'Card image', 'advit-ems' ); ?></label>
					<?php self::render_media_picker( $prefix . '[image_id]', (int) ( $item['image_id'] ?? 0 ), $can_edit ); ?>
				</p>
				<?php if ( 'custom_cards' === $section_key ) : ?>
					<p class="advit-col-span-2" data-custom-card-video-fields<?php echo 'video' === ( $item['media_type'] ?? 'image' ) ? '' : ' hidden'; ?>>
						<label><?php esc_html_e( 'Card video (MP4, MOV, M4V, WebM, OGG, 3GP, AVI, MPEG, MKV, WMV, FLV, MTS, or M2TS)', 'advit-ems' ); ?></label>
						<?php self::render_video_picker( $prefix . '[video_id]', (int) ( $item['video_id'] ?? 0 ), $can_edit, $prefix . '[image_id]' ); ?>
					</p>
				<?php endif; ?>
				<p>
					<label><?php esc_html_e( 'Button label (optional)', 'advit-ems' ); ?></label>
					<input type="text" class="widefat" name="<?php echo esc_attr( $prefix ); ?>[button_label]" value="<?php echo esc_attr( (string) ( $item['button_label'] ?? '' ) ); ?>" <?php echo esc_attr( $disabled ); ?> />
				</p>
				<p class="advit-col-span-2">
					<label><?php esc_html_e( 'Button URL (optional)', 'advit-ems' ); ?></label>
					<input type="text" class="widefat" name="<?php echo esc_attr( $prefix ); ?>[button_url]" value="<?php echo esc_attr( (string) ( $item['button_url'] ?? '' ) ); ?>" <?php echo esc_attr( $disabled ); ?> />
				</p>
				<?php if ( 'custom_cards' === $section_key ) : ?>
					<p class="advit-col-span-2">
						<label><?php esc_html_e( 'Button destination', 'advit-ems' ); ?>
							<select name="<?php echo esc_attr( $prefix ); ?>[button_action]" <?php echo esc_attr( $disabled ); ?>>
								<option value="link" <?php selected( (string) ( $item['button_action'] ?? 'link' ), 'link' ); ?>><?php esc_html_e( 'Open the URL above', 'advit-ems' ); ?></option>
								<option value="whatsapp" <?php selected( (string) ( $item['button_action'] ?? 'link' ), 'whatsapp' ); ?>><?php esc_html_e( 'WhatsApp booking', 'advit-ems' ); ?></option>
							</select>
						</label>
						<span class="description"><?php esc_html_e( 'WhatsApp booking uses the course/package WhatsApp number, falling back to the first number in Contact & Social. The button label above is used as-is.', 'advit-ems' ); ?></span>
					</p>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Render Tab 4: Pages sub-forms.
	 *
	 * @param array<string, mixed> $pages     Stored pages content.
	 * @param array<string, mixed> $page_defs Page definitions.
	 * @param string               $active_pg Active page key.
	 * @param bool                 $can_edit  Edit flag.
	 * @return void
	 */
	private static function render_pages_tab( array $pages, array $page_defs, string $active_pg, bool $can_edit ): void {
		$disabled = $can_edit ? '' : 'disabled';
		$pg       = isset( $pages[ $active_pg ] ) && is_array( $pages[ $active_pg ] ) ? $pages[ $active_pg ] : array();
		$pfx      = 'pages[' . $active_pg . ']';
		?>
		<div class="advit-subpage-pills">
			<?php foreach ( $page_defs as $key => $def ) : ?>
				<?php
				$url   = add_query_arg( array( 'page' => 'advit-ems-website', 'tab' => 'pages', 'subpage' => $key ), admin_url( 'admin.php' ) );
				$class = $active_pg === $key ? 'button button-primary' : 'button';
				?>
				<a href="<?php echo esc_url( $url ); ?>" class="<?php echo esc_attr( $class ); ?>"><?php echo esc_html( $def['label'] ); ?></a>
			<?php endforeach; ?>
		</div>

		<h2><?php echo esc_html( $page_defs[ $active_pg ]['label'] ); ?></h2>
		<p class="description"><?php esc_html_e( 'WordPress standard editor content on this page continues to work; these structured fields enhance the banner, intro, blocks, and SEO.', 'advit-ems' ); ?></p>

		<table class="form-table">
			<tr>
				<th><label><?php esc_html_e( 'Page Title', 'advit-ems' ); ?></label></th>
				<td><input type="text" class="large-text" name="<?php echo esc_attr( $pfx ); ?>[title]" value="<?php echo esc_attr( (string) ( $pg['title'] ?? '' ) ); ?>" <?php echo esc_attr( $disabled ); ?> /></td>
			</tr>
			<tr>
				<th><label><?php esc_html_e( 'Tagline / Intro Text', 'advit-ems' ); ?></label></th>
				<td><textarea rows="3" class="large-text" name="<?php echo esc_attr( $pfx ); ?>[intro]" <?php echo esc_attr( $disabled ); ?>><?php echo esc_textarea( (string) ( $pg['intro'] ?? '' ) ); ?></textarea></td>
			</tr>
			<tr>
				<th><label><?php esc_html_e( 'Banner Image', 'advit-ems' ); ?></label></th>
				<td>
					<?php self::render_media_picker( $pfx . '[banner_id]', (int) ( $pg['banner_id'] ?? 0 ), $can_edit ); ?>
				</td>
			</tr>
			<tr>
				<th><label><?php esc_html_e( 'Banner Background Video', 'advit-ems' ); ?></label></th>
				<td>
					<?php self::render_video_picker( $pfx . '[banner_video_id]', (int) ( $pg['banner_video_id'] ?? 0 ), $can_edit, $pfx . '[banner_id]' ); ?>
					<p class="description"><?php esc_html_e( 'Choose an MP4, WebM, or OGG video. The image above is used as the video poster/fallback.', 'advit-ems' ); ?></p>
				</td>
			</tr>
			<tr>
				<th><label><?php esc_html_e( 'Banner Design', 'advit-ems' ); ?></label></th>
				<td>
					<div class="advit-grid-2">
						<p><label><?php esc_html_e( 'Background start color', 'advit-ems' ); ?><input type="color" name="<?php echo esc_attr( $pfx ); ?>[banner_background_color]" value="<?php echo esc_attr( (string) ( $pg['banner_background_color'] ?? '#38251c' ) ); ?>" <?php echo esc_attr( $disabled ); ?> /></label></p>
						<p><label><?php esc_html_e( 'Background end color', 'advit-ems' ); ?><input type="color" name="<?php echo esc_attr( $pfx ); ?>[banner_background_end_color]" value="<?php echo esc_attr( (string) ( $pg['banner_background_end_color'] ?? '#573c2b' ) ); ?>" <?php echo esc_attr( $disabled ); ?> /></label></p>
						<p><label><?php esc_html_e( 'Banner text color', 'advit-ems' ); ?><input type="color" name="<?php echo esc_attr( $pfx ); ?>[banner_text_color]" value="<?php echo esc_attr( (string) ( $pg['banner_text_color'] ?? '#ffffff' ) ); ?>" <?php echo esc_attr( $disabled ); ?> /></label></p>
						<p><label><?php esc_html_e( 'Font family', 'advit-ems' ); ?>
							<select name="<?php echo esc_attr( $pfx ); ?>[banner_font_family]" <?php echo esc_attr( $disabled ); ?>>
								<option value="system-sans" <?php selected( (string) ( $pg['banner_font_family'] ?? 'geometric-sans' ), 'system-sans' ); ?>><?php esc_html_e( 'System Sans', 'advit-ems' ); ?></option>
								<option value="geometric-sans" <?php selected( (string) ( $pg['banner_font_family'] ?? 'geometric-sans' ), 'geometric-sans' ); ?>><?php esc_html_e( 'Geometric Sans', 'advit-ems' ); ?></option>
								<option value="classic-serif" <?php selected( (string) ( $pg['banner_font_family'] ?? 'geometric-sans' ), 'classic-serif' ); ?>><?php esc_html_e( 'Classic Serif', 'advit-ems' ); ?></option>
							</select>
						</label></p>
						<p><label><?php esc_html_e( 'Title size (px)', 'advit-ems' ); ?><input type="number" min="28" max="72" name="<?php echo esc_attr( $pfx ); ?>[banner_title_size]" value="<?php echo esc_attr( (string) ( $pg['banner_title_size'] ?? 52 ) ); ?>" <?php echo esc_attr( $disabled ); ?> /></label></p>
						<p><label><?php esc_html_e( 'Tagline text color', 'advit-ems' ); ?><input type="color" name="<?php echo esc_attr( $pfx ); ?>[banner_intro_text_color]" value="<?php echo esc_attr( (string) ( $pg['banner_intro_text_color'] ?? '#eef4ff' ) ); ?>" <?php echo esc_attr( $disabled ); ?> /></label></p>
						<p><label><?php esc_html_e( 'Tagline font family', 'advit-ems' ); ?>
							<select name="<?php echo esc_attr( $pfx ); ?>[banner_intro_font_family]" <?php echo esc_attr( $disabled ); ?>>
								<option value="system-sans" <?php selected( (string) ( $pg['banner_intro_font_family'] ?? 'geometric-sans' ), 'system-sans' ); ?>><?php esc_html_e( 'System Sans', 'advit-ems' ); ?></option>
								<option value="geometric-sans" <?php selected( (string) ( $pg['banner_intro_font_family'] ?? 'geometric-sans' ), 'geometric-sans' ); ?>><?php esc_html_e( 'Geometric Sans', 'advit-ems' ); ?></option>
								<option value="classic-serif" <?php selected( (string) ( $pg['banner_intro_font_family'] ?? 'geometric-sans' ), 'classic-serif' ); ?>><?php esc_html_e( 'Classic Serif', 'advit-ems' ); ?></option>
							</select>
						</label></p>
						<p><label><?php esc_html_e( 'Tagline size (px)', 'advit-ems' ); ?><input type="number" min="14" max="36" name="<?php echo esc_attr( $pfx ); ?>[banner_intro_size]" value="<?php echo esc_attr( (string) ( $pg['banner_intro_size'] ?? 17 ) ); ?>" <?php echo esc_attr( $disabled ); ?> /></label></p>
						<p><label><input type="checkbox" name="<?php echo esc_attr( $pfx ); ?>[banner_intro_enabled]" value="1" <?php checked( ! empty( $pg['banner_intro_enabled'] ) ); ?> <?php echo esc_attr( $disabled ); ?> /> <?php esc_html_e( 'Show tagline / intro text', 'advit-ems' ); ?></label></p>
						<p><label><?php esc_html_e( 'Background effect', 'advit-ems' ); ?>
							<select name="<?php echo esc_attr( $pfx ); ?>[banner_effect]" <?php echo esc_attr( $disabled ); ?>>
								<option value="glow" <?php selected( (string) ( $pg['banner_effect'] ?? 'glow' ), 'glow' ); ?>><?php esc_html_e( 'Ambient glow', 'advit-ems' ); ?></option>
								<option value="grid" <?php selected( (string) ( $pg['banner_effect'] ?? 'glow' ), 'grid' ); ?>><?php esc_html_e( 'Neon grid', 'advit-ems' ); ?></option>
								<option value="scanlines" <?php selected( (string) ( $pg['banner_effect'] ?? 'glow' ), 'scanlines' ); ?>><?php esc_html_e( 'Scan lines', 'advit-ems' ); ?></option>
								<option value="none" <?php selected( (string) ( $pg['banner_effect'] ?? 'glow' ), 'none' ); ?>><?php esc_html_e( 'No effect', 'advit-ems' ); ?></option>
							</select>
						</label></p>
					</div>
					<p class="description"><?php esc_html_e( 'The Portals page intro stays on one line on wide screens and wraps naturally on mobile.', 'advit-ems' ); ?></p>
				</td>
			</tr>
			<?php if ( in_array( $active_pg, array( 'pte', 'ielts', 'duolingo', 'education_consulting', 'other_courses' ), true ) ) : ?>
				<tr>
					<th><label for="advit-home-card-icon"><?php esc_html_e( 'Homepage Program Card', 'advit-ems' ); ?></label></th>
					<td>
						<label>
							<input type="checkbox" name="<?php echo esc_attr( $pfx ); ?>[show_on_home]" value="1" <?php checked( ! empty( $pg['show_on_home'] ) ); ?> <?php echo esc_attr( $disabled ); ?> />
							<?php esc_html_e( 'Show this program on the homepage', 'advit-ems' ); ?>
						</label>
						<p>
							<label for="advit-home-card-icon"><?php esc_html_e( 'Card symbol', 'advit-ems' ); ?></label>
							<select id="advit-home-card-icon" name="<?php echo esc_attr( $pfx ); ?>[home_card_icon]" <?php echo esc_attr( $disabled ); ?>>
								<?php
								$home_icons = array(
									'book'       => __( 'Book', 'advit-ems' ),
									'language'   => __( 'Language', 'advit-ems' ),
									'globe'      => __( 'Globe', 'advit-ems' ),
									'compass'    => __( 'Compass', 'advit-ems' ),
									'headphones' => __( 'Headphones', 'advit-ems' ),
									'lightbulb'  => __( 'Lightbulb', 'advit-ems' ),
								);
								foreach ( $home_icons as $icon_key => $icon_label ) :
									?>
									<option value="<?php echo esc_attr( $icon_key ); ?>" <?php selected( (string) ( $pg['home_card_icon'] ?? 'book' ), $icon_key ); ?>><?php echo esc_html( $icon_label ); ?></option>
								<?php endforeach; ?>
							</select>
						</p>
						<p class="description"><?php esc_html_e( 'The card uses this page’s title, intro and banner image. Only enabled programs appear.', 'advit-ems' ); ?></p>
					</td>
				</tr>
			<?php endif; ?>
			<tr>
				<th><label><?php esc_html_e( 'SEO Title', 'advit-ems' ); ?></label></th>
				<td><input type="text" class="large-text" name="<?php echo esc_attr( $pfx ); ?>[seo_title]" value="<?php echo esc_attr( (string) ( $pg['seo_title'] ?? '' ) ); ?>" <?php echo esc_attr( $disabled ); ?> /></td>
			</tr>
			<tr>
				<th><label><?php esc_html_e( 'SEO Meta Description', 'advit-ems' ); ?></label></th>
				<td><textarea rows="2" class="large-text" name="<?php echo esc_attr( $pfx ); ?>[seo_description]" <?php echo esc_attr( $disabled ); ?>><?php echo esc_textarea( (string) ( $pg['seo_description'] ?? '' ) ); ?></textarea></td>
			</tr>
		</table>

		<?php if ( in_array( $active_pg, array( 'pte', 'ielts' ), true ) ) : ?>
			<h3><?php esc_html_e( 'Upcoming class start countdown', 'advit-ems' ); ?></h3>
			<table class="form-table">
				<tr>
					<th scope="row"><?php esc_html_e( 'Display countdown', 'advit-ems' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="<?php echo esc_attr( $pfx ); ?>[class_start_enabled]" value="1" <?php checked( ! empty( $pg['class_start_enabled'] ) ); ?> <?php echo esc_attr( $disabled ); ?> />
							<?php esc_html_e( 'Show the upcoming class countdown on this course page', 'advit-ems' ); ?>
						</label>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="advit-class-start-title"><?php esc_html_e( 'Class name / title', 'advit-ems' ); ?></label></th>
					<td><input id="advit-class-start-title" type="text" class="regular-text" maxlength="160" name="<?php echo esc_attr( $pfx ); ?>[class_start_title]" value="<?php echo esc_attr( (string) ( $pg['class_start_title'] ?? '' ) ); ?>" <?php echo esc_attr( $disabled ); ?> /></td>
				</tr>
				<tr>
					<th scope="row"><label for="advit-class-start-mode"><?php esc_html_e( 'Class type / mode', 'advit-ems' ); ?></label></th>
					<td>
						<select id="advit-class-start-mode" name="<?php echo esc_attr( $pfx ); ?>[class_start_mode]" <?php echo esc_attr( $disabled ); ?>>
							<?php
							$class_start_modes = array(
								'demo' => __( 'Demo class', 'advit-ems' ),
								'online' => __( 'Online class', 'advit-ems' ),
								'physical' => __( 'Physical class', 'advit-ems' ),
								'hybrid' => __( 'Hybrid class', 'advit-ems' ),
								'other' => __( 'Other class', 'advit-ems' ),
							);
							foreach ( $class_start_modes as $mode_value => $mode_label ) :
								?>
								<option value="<?php echo esc_attr( $mode_value ); ?>" <?php selected( (string) ( $pg['class_start_mode'] ?? 'demo' ), $mode_value ); ?>><?php echo esc_html( $mode_label ); ?></option>
							<?php endforeach; ?>
						</select>
						<p class="description"><?php esc_html_e( 'Choose how this class is delivered. The custom class name and scheduled start time appear on the public course page.', 'advit-ems' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="advit-class-start-at"><?php esc_html_e( 'Class start date and time', 'advit-ems' ); ?></label></th>
					<td>
						<input id="advit-class-start-at" type="datetime-local" name="<?php echo esc_attr( $pfx ); ?>[class_start_at]" value="<?php echo esc_attr( (string) ( $pg['class_start_at'] ?? '' ) ); ?>" <?php echo esc_attr( $disabled ); ?> />
						<p class="description"><?php esc_html_e( 'Enter the confirmed start time in Nepal time (Asia/Kathmandu).', 'advit-ems' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="advit-class-start-repeat"><?php esc_html_e( 'Repeat schedule', 'advit-ems' ); ?></label></th>
					<td>
						<select id="advit-class-start-repeat" name="<?php echo esc_attr( $pfx ); ?>[class_start_repeat]" <?php echo esc_attr( $disabled ); ?>>
							<option value="none" <?php selected( (string) ( $pg['class_start_repeat'] ?? 'none' ), 'none' ); ?>><?php esc_html_e( 'One time only', 'advit-ems' ); ?></option>
							<option value="weekly" <?php selected( (string) ( $pg['class_start_repeat'] ?? 'none' ), 'weekly' ); ?>><?php esc_html_e( 'Repeat every week at the same weekday and time', 'advit-ems' ); ?></option>
						</select>
						<p class="description"><?php esc_html_e( 'For a weekly recurring batch, choose Repeat every week. After the current start time passes, the countdown automatically advances to the next week.', 'advit-ems' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Countdown design', 'advit-ems' ); ?></th>
					<td>
						<p class="description"><?php esc_html_e( 'Customize this course countdown independently: card gradient, title/date color, timer tile colors, and corner radius.', 'advit-ems' ); ?></p>
						<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:10px;max-width:760px">
							<?php
							$countdown_colors = array(
								'class_start_background_color' => array( 'label' => __( 'Background start', 'advit-ems' ), 'default' => '#fff4bd' ),
								'class_start_background_end_color' => array( 'label' => __( 'Background end', 'advit-ems' ), 'default' => '#f6c64e' ),
								'class_start_accent_color' => array( 'label' => __( 'Accent / eyebrow', 'advit-ems' ), 'default' => '#68460a' ),
								'class_start_text_color' => array( 'label' => __( 'Title and date', 'advit-ems' ), 'default' => '#172844' ),
								'class_start_tile_background_color' => array( 'label' => __( 'Timer tile background', 'advit-ems' ), 'default' => '#fff0f0' ),
								'class_start_tile_text_color' => array( 'label' => __( 'Timer numbers', 'advit-ems' ), 'default' => '#c62828' ),
								'class_start_tile_label_color' => array( 'label' => __( 'Timer labels', 'advit-ems' ), 'default' => '#8e1b1b' ),
							);
							foreach ( $countdown_colors as $color_key => $color_data ) :
								?>
								<label style="display:flex;align-items:center;gap:8px"><?php echo esc_html( $color_data['label'] ); ?><input type="color" name="<?php echo esc_attr( $pfx ); ?>[<?php echo esc_attr( $color_key ); ?>]" value="<?php echo esc_attr( (string) ( $pg[ $color_key ] ?? $color_data['default'] ) ); ?>" <?php echo esc_attr( $disabled ); ?> /></label>
							<?php endforeach; ?>
							<label><?php esc_html_e( 'Card corner radius', 'advit-ems' ); ?>
								<input type="range" min="10" max="32" step="1" name="<?php echo esc_attr( $pfx ); ?>[class_start_card_radius]" value="<?php echo esc_attr( (string) ( $pg['class_start_card_radius'] ?? 18 ) ); ?>" <?php echo esc_attr( $disabled ); ?> />
							</label>
						</div>
					</td>
				</tr>
			</table>
		<?php endif; ?>

		<?php if ( 'about' === $active_pg ) : ?>
			<?php
			$gallery      = isset( $pg['achievement_gallery'] ) && is_array( $pg['achievement_gallery'] ) ? $pg['achievement_gallery'] : array();
			$gallery_pfx  = $pfx . '[achievement_gallery]';
			$gallery_items = isset( $gallery['items'] ) && is_array( $gallery['items'] ) ? $gallery['items'] : array();
			?>
			<h3><?php esc_html_e( 'Company Achievement Gallery', 'advit-ems' ); ?></h3>
			<p class="description"><?php esc_html_e( 'Choose a grid or slider, customize its cards, and add image or video highlights. The three bundled sample photos are marked DEMO; replace them with approved company media before publishing.', 'advit-ems' ); ?></p>
			<table class="form-table">
				<tr>
					<th scope="row"><?php esc_html_e( 'Gallery visibility', 'advit-ems' ); ?></th>
					<td>
						<input type="hidden" name="<?php echo esc_attr( $gallery_pfx ); ?>[enabled]" value="0" />
						<label><input type="checkbox" name="<?php echo esc_attr( $gallery_pfx ); ?>[enabled]" value="1" <?php checked( ! empty( $gallery['enabled'] ) ); ?> <?php disabled( ! $can_edit ); ?> /> <?php esc_html_e( 'Show the achievement gallery on About Us', 'advit-ems' ); ?></label>
					</td>
				</tr>
				<tr>
					<th scope="row"><label><?php esc_html_e( 'Gallery heading and intro', 'advit-ems' ); ?></label></th>
					<td>
						<p><input type="text" class="large-text" maxlength="120" name="<?php echo esc_attr( $gallery_pfx ); ?>[title]" value="<?php echo esc_attr( (string) ( $gallery['title'] ?? '' ) ); ?>" placeholder="<?php esc_attr_e( 'Our Achievements & Moments', 'advit-ems' ); ?>" <?php disabled( ! $can_edit ); ?> /></p>
						<textarea rows="2" class="large-text" maxlength="500" name="<?php echo esc_attr( $gallery_pfx ); ?>[intro]" <?php disabled( ! $can_edit ); ?>><?php echo esc_textarea( (string) ( $gallery['intro'] ?? '' ) ); ?></textarea>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Layout and card design', 'advit-ems' ); ?></th>
					<td>
						<div class="advit-grid-2">
							<p><label><?php esc_html_e( 'Layout', 'advit-ems' ); ?>
								<select name="<?php echo esc_attr( $gallery_pfx ); ?>[layout]" <?php disabled( ! $can_edit ); ?>>
									<option value="grid" <?php selected( (string) ( $gallery['layout'] ?? 'grid' ), 'grid' ); ?>><?php esc_html_e( 'Responsive grid', 'advit-ems' ); ?></option>
									<option value="slider" <?php selected( (string) ( $gallery['layout'] ?? 'grid' ), 'slider' ); ?>><?php esc_html_e( 'Horizontal slider', 'advit-ems' ); ?></option>
								</select>
							</label></p>
							<p><label><?php esc_html_e( 'Desktop columns / visible slides', 'advit-ems' ); ?>
								<select name="<?php echo esc_attr( $gallery_pfx ); ?>[columns]" <?php disabled( ! $can_edit ); ?>>
									<?php foreach ( array( 2, 3, 4 ) as $column_count ) : ?>
										<option value="<?php echo esc_attr( (string) $column_count ); ?>" <?php selected( (int) ( $gallery['columns'] ?? 3 ), $column_count ); ?>><?php echo esc_html( (string) $column_count ); ?></option>
									<?php endforeach; ?>
								</select>
							</label></p>
							<p><label><?php esc_html_e( 'Card style', 'advit-ems' ); ?>
								<select name="<?php echo esc_attr( $gallery_pfx ); ?>[card_style]" <?php disabled( ! $can_edit ); ?>>
									<option value="elevated" <?php selected( (string) ( $gallery['card_style'] ?? 'elevated' ), 'elevated' ); ?>><?php esc_html_e( 'Elevated', 'advit-ems' ); ?></option>
									<option value="bordered" <?php selected( (string) ( $gallery['card_style'] ?? 'elevated' ), 'bordered' ); ?>><?php esc_html_e( 'Bordered', 'advit-ems' ); ?></option>
									<option value="minimal" <?php selected( (string) ( $gallery['card_style'] ?? 'elevated' ), 'minimal' ); ?>><?php esc_html_e( 'Minimal', 'advit-ems' ); ?></option>
								</select>
							</label></p>
							<p><label><?php esc_html_e( 'Card corner radius (px)', 'advit-ems' ); ?><input type="number" min="8" max="32" name="<?php echo esc_attr( $gallery_pfx ); ?>[border_radius]" value="<?php echo esc_attr( (string) ( $gallery['border_radius'] ?? 20 ) ); ?>" <?php disabled( ! $can_edit ); ?> /></label></p>
							<p><label><?php esc_html_e( 'Media height (px)', 'advit-ems' ); ?><input type="number" min="140" max="460" name="<?php echo esc_attr( $gallery_pfx ); ?>[image_height]" value="<?php echo esc_attr( (string) ( $gallery['image_height'] ?? 240 ) ); ?>" <?php disabled( ! $can_edit ); ?> /></label></p>
						</div>
						<p class="description"><?php esc_html_e( 'Grid cards adapt to tablet and mobile widths. Sliders show arrows and dots, and support swipe/drag.', 'advit-ems' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Gallery colors', 'advit-ems' ); ?></th>
					<td>
						<div class="advit-grid-2">
							<p><label><?php esc_html_e( 'Section background', 'advit-ems' ); ?><input type="color" name="<?php echo esc_attr( $gallery_pfx ); ?>[background_color]" value="<?php echo esc_attr( (string) ( $gallery['background_color'] ?? '#f6f8fc' ) ); ?>" <?php disabled( ! $can_edit ); ?> /></label></p>
							<p><label><?php esc_html_e( 'Card background', 'advit-ems' ); ?><input type="color" name="<?php echo esc_attr( $gallery_pfx ); ?>[card_background_color]" value="<?php echo esc_attr( (string) ( $gallery['card_background_color'] ?? '#ffffff' ) ); ?>" <?php disabled( ! $can_edit ); ?> /></label></p>
							<p><label><?php esc_html_e( 'Accent / badge color', 'advit-ems' ); ?><input type="color" name="<?php echo esc_attr( $gallery_pfx ); ?>[accent_color]" value="<?php echo esc_attr( (string) ( $gallery['accent_color'] ?? '#956b00' ) ); ?>" <?php disabled( ! $can_edit ); ?> /></label></p>
							<p><label><?php esc_html_e( 'Card text color', 'advit-ems' ); ?><input type="color" name="<?php echo esc_attr( $gallery_pfx ); ?>[text_color]" value="<?php echo esc_attr( (string) ( $gallery['text_color'] ?? '#0a1f44' ) ); ?>" <?php disabled( ! $can_edit ); ?> /></label></p>
						</div>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Slider autoplay', 'advit-ems' ); ?></th>
					<td>
						<input type="hidden" name="<?php echo esc_attr( $gallery_pfx ); ?>[autoplay_enabled]" value="0" />
						<label><input type="checkbox" name="<?php echo esc_attr( $gallery_pfx ); ?>[autoplay_enabled]" value="1" <?php checked( ! empty( $gallery['autoplay_enabled'] ) ); ?> <?php disabled( ! $can_edit ); ?> /> <?php esc_html_e( 'Automatically advance slides (only applies to slider layout)', 'advit-ems' ); ?></label>
						<p><label><?php esc_html_e( 'Seconds between slides (3–30)', 'advit-ems' ); ?><input type="number" min="3" max="30" name="<?php echo esc_attr( $gallery_pfx ); ?>[autoplay_seconds]" value="<?php echo esc_attr( (string) ( $gallery['autoplay_seconds'] ?? 5 ) ); ?>" <?php disabled( ! $can_edit ); ?> /></label></p>
					</td>
				</tr>
			</table>

			<h4><?php esc_html_e( 'Achievement cards', 'advit-ems' ); ?></h4>
			<input type="hidden" name="<?php echo esc_attr( $gallery_pfx ); ?>[items_present]" value="1" />
			<div id="advit-about-achievements-repeater" class="advit-repeater">
				<?php foreach ( $gallery_items as $item_index => $item ) : ?>
					<?php self::render_achievement_gallery_row( $gallery_pfx . '[items]', (int) $item_index, (array) $item, $can_edit ); ?>
				<?php endforeach; ?>
			</div>
			<?php if ( $can_edit ) : ?>
				<p><button type="button" class="button advit-add-row" data-target="#advit-about-achievements-repeater" data-template="#advit-tpl-about-achievement" data-max-rows="12"><?php esc_html_e( '+ Add achievement card', 'advit-ems' ); ?></button></p>
				<script type="text/html" id="advit-tpl-about-achievement"><?php self::render_achievement_gallery_row( $gallery_pfx . '[items]', '__INDEX__', array( 'enabled' => true, 'title' => '', 'description' => '', 'media_type' => 'image', 'image_id' => 0, 'video_id' => 0, 'demo_image' => 'none', 'is_demo' => false ), true ); ?></script>
			<?php endif; ?>
		<?php endif; ?>

		<h3><?php esc_html_e( 'Content Blocks', 'advit-ems' ); ?></h3>
		<div id="advit-page-blocks-repeater" class="advit-repeater">
			<?php
			$blocks = isset( $pg['blocks'] ) && is_array( $pg['blocks'] ) ? $pg['blocks'] : array();
			if ( empty( $blocks ) ) :
				?>
				<p class="advit-empty-state"><?php esc_html_e( 'No custom blocks added for this page yet. Click "+ Add Content Block" to insert one.', 'advit-ems' ); ?></p>
				<?php
			else :
				foreach ( $blocks as $bi => $block ) {
					self::render_page_block_row( $active_pg, (int) $bi, $block, $can_edit );
				}

			endif;
			?>
		</div>
		<?php if ( $can_edit ) : ?>
			<p><button type="button" class="button advit-add-row" data-target="#advit-page-blocks-repeater" data-template="#advit-tpl-page-block"><?php esc_html_e( '+ Add Content Block', 'advit-ems' ); ?></button></p>
			<script type="text/html" id="advit-tpl-page-block">
				<?php self::render_page_block_row( $active_pg, '__INDEX__', array( 'heading' => '', 'content' => '', 'image_id' => 0, 'button_label' => '', 'button_url' => '' ), true ); ?>
			</script>
		<?php endif; ?>
		<?php
	}

	/**
	 * Render an editable About page achievement card.
	 *
	 * @param string               $base     Field prefix.
	 * @param int|string           $index    Row index.
	 * @param array<string, mixed> $item     Card data.
	 * @param bool                 $can_edit Edit permission.
	 * @return void
	 */
	private static function render_achievement_gallery_row( string $base, int|string $index, array $item, bool $can_edit ): void {
		$prefix = $base . '[' . $index . ']';
		?>
		<div class="advit-repeater-row">
			<div class="advit-repeater-head">
				<strong><?php esc_html_e( 'Achievement card', 'advit-ems' ); ?></strong>
				<div>
					<input type="hidden" name="<?php echo esc_attr( $prefix ); ?>[enabled]" value="0" />
					<label><input type="checkbox" name="<?php echo esc_attr( $prefix ); ?>[enabled]" value="1" <?php checked( ! empty( $item['enabled'] ) ); ?> <?php disabled( ! $can_edit ); ?> /> <?php esc_html_e( 'Visible', 'advit-ems' ); ?></label>
					<?php if ( $can_edit ) : ?>
						<button type="button" class="button-link advit-remove-row"><?php esc_html_e( 'Remove', 'advit-ems' ); ?></button>
					<?php endif; ?>
				</div>
			</div>
			<div class="advit-grid-2">
				<p>
					<label><?php esc_html_e( 'Title', 'advit-ems' ); ?><input type="text" class="widefat" maxlength="140" name="<?php echo esc_attr( $prefix ); ?>[title]" value="<?php echo esc_attr( (string) ( $item['title'] ?? '' ) ); ?>" <?php disabled( ! $can_edit ); ?> /></label>
				</p>
				<p>
					<label><?php esc_html_e( 'Media type', 'advit-ems' ); ?>
						<select name="<?php echo esc_attr( $prefix ); ?>[media_type]" <?php disabled( ! $can_edit ); ?>>
							<option value="image" <?php selected( (string) ( $item['media_type'] ?? 'image' ), 'image' ); ?>><?php esc_html_e( 'Image', 'advit-ems' ); ?></option>
							<option value="video" <?php selected( (string) ( $item['media_type'] ?? 'image' ), 'video' ); ?>><?php esc_html_e( 'Video', 'advit-ems' ); ?></option>
						</select>
					</label>
				</p>
				<p class="advit-col-span-2">
					<label><?php esc_html_e( 'Short description', 'advit-ems' ); ?><textarea rows="2" class="widefat" maxlength="600" name="<?php echo esc_attr( $prefix ); ?>[description]" <?php disabled( ! $can_edit ); ?>><?php echo esc_textarea( (string) ( $item['description'] ?? '' ) ); ?></textarea></label>
				</p>
				<p>
					<label><?php esc_html_e( 'Bundled demo photo (used until a real image is selected)', 'advit-ems' ); ?>
						<select name="<?php echo esc_attr( $prefix ); ?>[demo_image]" <?php disabled( ! $can_edit ); ?>>
							<?php
							$demo_image_options = array(
								'none' => __( 'None', 'advit-ems' ),
								'demo-classroom.jpg' => __( 'Classroom', 'advit-ems' ),
								'demo-ielts.jpg' => __( 'IELTS', 'advit-ems' ),
								'demo-learning.jpg' => __( 'Learning', 'advit-ems' ),
								'demo-online.jpg' => __( 'Online class', 'advit-ems' ),
								'demo-pte.jpg' => __( 'PTE', 'advit-ems' ),
								'demo-guidance.jpg' => __( 'Guidance', 'advit-ems' ),
								'demo-spoken.jpg' => __( 'Spoken English', 'advit-ems' ),
							);
							foreach ( $demo_image_options as $image_key => $image_label ) :
								?>
								<option value="<?php echo esc_attr( $image_key ); ?>" <?php selected( (string) ( $item['demo_image'] ?? 'none' ), $image_key ); ?>><?php echo esc_html( $image_label ); ?></option>
							<?php endforeach; ?>
						</select>
					</label>
				</p>
				<p>
					<label><?php esc_html_e( 'Uploaded image (takes priority over demo photo)', 'advit-ems' ); ?></label>
					<?php self::render_media_picker( $prefix . '[image_id]', (int) ( $item['image_id'] ?? 0 ), $can_edit ); ?>
				</p>
				<p>
					<label><?php esc_html_e( 'Video attachment (MP4, WebM, or OGG)', 'advit-ems' ); ?></label>
					<?php self::render_video_picker( $prefix . '[video_id]', (int) ( $item['video_id'] ?? 0 ), $can_edit, $prefix . '[image_id]' ); ?>
				</p>
				<div>
					<input type="hidden" name="<?php echo esc_attr( $prefix ); ?>[is_demo]" value="0" />
					<label><input type="checkbox" name="<?php echo esc_attr( $prefix ); ?>[is_demo]" value="1" <?php checked( ! empty( $item['is_demo'] ) ); ?> <?php disabled( ! $can_edit ); ?> /> <?php esc_html_e( 'Show a DEMO label on this card', 'advit-ems' ); ?></label>
					<p class="description"><?php esc_html_e( 'Keep this enabled until the media and achievement details are verified.', 'advit-ems' ); ?></p>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Render verified study-abroad budgeting figures and conditional document checklists.
	 *
	 * @param array<string, mixed> $countries Country settings.
	 * @param bool                 $can_edit  Edit permission.
	 * @return void
	 */
	private static function render_study_tools_tab( array $countries, bool $can_edit ): void {
		$defaults = Advit_Website_Schema::get_study_tools_defaults();
		$disabled = $can_edit ? '' : 'disabled';
		?>
		<h2><?php esc_html_e( 'Study Abroad Cost, Visa Funds & Document Checklists', 'advit-ems' ); ?></h2>
		<p class="description"><?php esc_html_e( 'Enter only figures and document requirements checked against official sources. The public calculator labels these as estimates; exchange rates are fetched from ExchangeRate-API and are updated daily.', 'advit-ems' ); ?></p>
		<?php foreach ( $defaults as $key => $default ) : ?>
			<?php $country = isset( $countries[ $key ] ) && is_array( $countries[ $key ] ) ? array_merge( $default, $countries[ $key ] ) : $default; ?>
			<details class="advit-repeater-row" <?php echo 'australia' === $key || 'united_kingdom' === $key ? 'open' : ''; ?>>
				<summary><strong><?php echo esc_html( $default['name'] . ' (' . $default['currency'] . ')' ); ?></strong></summary>
				<div class="advit-grid-2" style="margin-top:14px">
					<p><label><?php esc_html_e( 'Annual living-funds reference', 'advit-ems' ); ?><input type="number" min="0" step="0.01" class="widefat" name="study_tools[<?php echo esc_attr( $key ); ?>][annual_living_funds]" value="<?php echo esc_attr( (string) $country['annual_living_funds'] ); ?>" <?php echo esc_attr( $disabled ); ?> /></label></p>
					<p><label><?php esc_html_e( 'Estimated tuition per year', 'advit-ems' ); ?><input type="number" min="0" step="0.01" class="widefat" name="study_tools[<?php echo esc_attr( $key ); ?>][annual_tuition_estimate]" value="<?php echo esc_attr( (string) $country['annual_tuition_estimate'] ); ?>" <?php echo esc_attr( $disabled ); ?> /></label></p>
					<p><label><?php esc_html_e( 'Additional one-time funds (optional)', 'advit-ems' ); ?><input type="number" min="0" step="0.01" class="widefat" name="study_tools[<?php echo esc_attr( $key ); ?>][additional_funds]" value="<?php echo esc_attr( (string) $country['additional_funds'] ); ?>" <?php echo esc_attr( $disabled ); ?> /></label></p>
					<p><label><?php esc_html_e( 'Official source URL (HTTPS)', 'advit-ems' ); ?><input type="url" class="widefat" name="study_tools[<?php echo esc_attr( $key ); ?>][source_url]" value="<?php echo esc_attr( (string) $country['source_url'] ); ?>" placeholder="https://" <?php echo esc_attr( $disabled ); ?> /></label></p>
					<p><label><?php esc_html_e( 'Last verified date', 'advit-ems' ); ?><input type="date" name="study_tools[<?php echo esc_attr( $key ); ?>][verified_date]" value="<?php echo esc_attr( (string) $country['verified_date'] ); ?>" <?php echo esc_attr( $disabled ); ?> /></label></p>
					<p class="advit-col-span-2"><label><?php esc_html_e( 'Document checklist (one requirement per line)', 'advit-ems' ); ?>
						<textarea rows="5" class="widefat" name="study_tools[<?php echo esc_attr( $key ); ?>][documents]" <?php echo esc_attr( $disabled ); ?>><?php echo esc_textarea( implode( "\n", (array) $country['documents'] ) ); ?></textarea>
					</label></p>
				</div>
				<p class="description"><?php esc_html_e( 'Currency is fixed for the selected destination. A zero amount or empty checklist means that value has not yet been verified and entered.', 'advit-ems' ); ?></p>
			</details>
		<?php endforeach; ?>
		<?php
	}

	/**
	 * Render a single page content block row.
	 *
	 * @param string               $page_key Page key.
	 * @param int|string           $index    Block index.
	 * @param array<string, mixed> $block    Block values.
	 * @param bool                 $can_edit Edit flag.
	 * @return void
	 */
	private static function render_page_block_row( string $page_key, int|string $index, array $block, bool $can_edit ): void {
		$disabled = $can_edit ? '' : 'disabled';
		$pfx      = 'pages[' . $page_key . '][blocks][' . $index . ']';
		?>
		<div class="advit-repeater-row">
			<div class="advit-repeater-head">
				<strong><?php esc_html_e( 'Content Block', 'advit-ems' ); ?></strong>
				<?php if ( $can_edit ) : ?>
					<button type="button" class="button-link advit-remove-row"><?php esc_html_e( 'Remove', 'advit-ems' ); ?></button>
				<?php endif; ?>
			</div>
			<div class="advit-grid-2">
				<p class="advit-col-span-2">
					<label><?php esc_html_e( 'Heading', 'advit-ems' ); ?></label>
					<input type="text" class="widefat" name="<?php echo esc_attr( $pfx ); ?>[heading]" value="<?php echo esc_attr( (string) ( $block['heading'] ?? '' ) ); ?>" <?php echo esc_attr( $disabled ); ?> />
				</p>
				<p class="advit-col-span-2">
					<label><?php esc_html_e( 'Rich Text Content (safe HTML allowed: p, strong, em, ul, ol, li, a)', 'advit-ems' ); ?></label>
					<textarea rows="4" class="widefat" name="<?php echo esc_attr( $pfx ); ?>[content]" <?php echo esc_attr( $disabled ); ?>><?php echo esc_textarea( (string) ( $block['content'] ?? '' ) ); ?></textarea>
				</p>
				<p>
					<label><?php esc_html_e( 'Optional Image', 'advit-ems' ); ?></label>
					<?php self::render_media_picker( $pfx . '[image_id]', (int) ( $block['image_id'] ?? 0 ), $can_edit ); ?>
				</p>
				<p>
					<label><?php esc_html_e( 'Optional Button (Label & URL)', 'advit-ems' ); ?></label>
					<span style="display:flex;gap:6px;">
						<input type="text" name="<?php echo esc_attr( $pfx ); ?>[button_label]" value="<?php echo esc_attr( (string) ( $block['button_label'] ?? '' ) ); ?>" placeholder="Label" style="width:45%;" <?php echo esc_attr( $disabled ); ?> />
						<input type="text" name="<?php echo esc_attr( $pfx ); ?>[button_url]" value="<?php echo esc_attr( (string) ( $block['button_url'] ?? '' ) ); ?>" placeholder="/contact-us/" style="width:55%;" <?php echo esc_attr( $disabled ); ?> />
					</span>
				</p>
			</div>
		</div>
		<?php
	}

	/**
	 * Render Tab 5: Contact & Social.
	 *
	 * @param array<string, mixed> $contact  Contact settings.
	 * @param bool                 $can_edit Edit flag.
	 * @return void
	 */
	private static function render_contact_tab( array $contact, bool $can_edit ): void {
		$disabled = $can_edit ? '' : 'disabled';
		$phones = isset( $contact['phone_numbers'] ) && is_array( $contact['phone_numbers'] ) ? $contact['phone_numbers'] : array( (string) ( $contact['phone'] ?? '' ) );
		$whatsapp_numbers = isset( $contact['whatsapp_numbers'] ) && is_array( $contact['whatsapp_numbers'] ) ? $contact['whatsapp_numbers'] : array( (string) ( $contact['whatsapp'] ?? '' ) );
		$fields   = array(
			'address'       => array( __( 'Office Address', 'advit-ems' ), 'text' ),
			'opening_hours' => array( __( 'Opening Hours', 'advit-ems' ), 'text' ),
			'whatsapp_url'  => array( __( 'WhatsApp Profile/Chat URL (optional)', 'advit-ems' ), 'url' ),
			'facebook'      => array( __( 'Facebook URL', 'advit-ems' ), 'url' ),
			'instagram'     => array( __( 'Instagram URL', 'advit-ems' ), 'url' ),
			'youtube'       => array( __( 'YouTube URL', 'advit-ems' ), 'url' ),
			'tiktok'        => array( __( 'TikTok URL', 'advit-ems' ), 'url' ),
			'maps_url'      => array( __( 'Google Maps link or Embed URL', 'advit-ems' ), 'url' ),
			'location_map_title' => array( __( 'Map card title', 'advit-ems' ), 'text' ),
			'location_video_title' => array( __( 'Location video card title', 'advit-ems' ), 'text' ),
		);
		?>
		<h2><?php esc_html_e( 'Contact, Social Media & Map Settings', 'advit-ems' ); ?></h2>
		<p class="description"><?php esc_html_e( 'Edit contact details here once to update the public Contact page, website footer, and contact shortcuts. The public/admin email is managed centrally under ADVIT EMS → Accounts. Legacy Customizer values are migrated automatically on first run.', 'advit-ems' ); ?></p>
		<h3><?php esc_html_e( 'Phone numbers', 'advit-ems' ); ?></h3>
		<div id="advit-contact-phones" class="advit-repeater">
			<?php foreach ( $phones as $index => $number ) : ?>
				<?php self::render_contact_number_row( 'phone_numbers', (string) $index, (string) $number, $can_edit ); ?>
			<?php endforeach; ?>
		</div>
		<?php if ( $can_edit ) : ?>
			<p><button type="button" class="button advit-add-row" data-target="#advit-contact-phones" data-template="#advit-tpl-contact-phone"><?php esc_html_e( '+ Add Phone Number', 'advit-ems' ); ?></button></p>
			<script type="text/html" id="advit-tpl-contact-phone"><?php self::render_contact_number_row( 'phone_numbers', '__INDEX__', '', true ); ?></script>
		<?php endif; ?>
		<h3><?php esc_html_e( 'WhatsApp numbers', 'advit-ems' ); ?></h3>
		<div id="advit-contact-whatsapp" class="advit-repeater">
			<?php foreach ( $whatsapp_numbers as $index => $number ) : ?>
				<?php self::render_contact_number_row( 'whatsapp_numbers', (string) $index, (string) $number, $can_edit ); ?>
			<?php endforeach; ?>
		</div>
		<?php if ( $can_edit ) : ?>
			<p><button type="button" class="button advit-add-row" data-target="#advit-contact-whatsapp" data-template="#advit-tpl-contact-whatsapp"><?php esc_html_e( '+ Add WhatsApp Number', 'advit-ems' ); ?></button></p>
			<script type="text/html" id="advit-tpl-contact-whatsapp"><?php self::render_contact_number_row( 'whatsapp_numbers', '__INDEX__', '', true ); ?></script>
		<?php endif; ?>
		<p>
			<label for="advit-package-whatsapp"><strong><?php esc_html_e( 'Course/package card WhatsApp number (separate)', 'advit-ems' ); ?></strong></label><br />
			<input type="tel" id="advit-package-whatsapp" name="contact[package_whatsapp]" value="<?php echo esc_attr( (string) ( $contact['package_whatsapp'] ?? '' ) ); ?>" class="regular-text" placeholder="+977 98XXXXXXXX" <?php echo esc_attr( $disabled ); ?> />
			<span class="description"><?php esc_html_e( 'Used by “Ask about this package” buttons only. Leave blank to use the first WhatsApp number above. The floating WhatsApp button continues using the number list above.', 'advit-ems' ); ?></span>
		</p>
		<table class="form-table">
			<tr>
				<th><label for="contact_admin_email"><?php esc_html_e( 'Admin Gmail / public contact email', 'advit-ems' ); ?></label></th>
				<td>
					<input type="email" id="contact_admin_email" class="regular-text" value="<?php echo esc_attr( class_exists( 'Advit_Account_Management' ) ? Advit_Account_Management::admin_notification_email() : (string) ( $contact['email'] ?? '' ) ); ?>" readonly />
					<p class="description"><?php esc_html_e( 'To change this email address, open ADVIT EMS → Accounts and save the Admin notifications and public contact email setting.', 'advit-ems' ); ?></p>
				</td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Floating scroll-to-top button', 'advit-ems' ); ?></th>
				<td>
					<input type="hidden" name="contact[show_scroll_to_top]" value="0">
					<label><input type="checkbox" name="contact[show_scroll_to_top]" value="1" <?php checked( ! empty( $contact['show_scroll_to_top'] ) ); ?> <?php echo esc_attr( $disabled ); ?>> <?php esc_html_e( 'Show a fixed arrow button that smoothly returns visitors to the top of the page.', 'advit-ems' ); ?></label>
				</td>
			</tr>
			<?php foreach ( $fields as $key => $meta ) : ?>
				<tr>
					<th><label for="contact_<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $meta[0] ); ?></label></th>
					<td>
						<input type="<?php echo esc_attr( $meta[1] ); ?>" id="contact_<?php echo esc_attr( $key ); ?>" name="contact[<?php echo esc_attr( $key ); ?>]" class="regular-text" value="<?php echo esc_attr( (string) ( $contact[ $key ] ?? '' ) ); ?>" <?php echo esc_attr( $disabled ); ?> />
						<?php if ( 'maps_url' === $key ) : ?>
							<p class="description"><?php esc_html_e( 'Paste a Google Maps location/share link or an Embed map URL. For short maps.app.goo.gl links, use Google Maps → Share → Embed a map and paste the map URL.', 'advit-ems' ); ?></p>
						<?php endif; ?>
						<?php if ( 'location_map_title' === $key || 'location_video_title' === $key ) : ?>
							<p class="description"><?php esc_html_e( 'Shown in the heading of its own location card, beside its matching map or video icon.', 'advit-ems' ); ?></p>
						<?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>
		</table>
		<h3><?php esc_html_e( 'Location cards spacing', 'advit-ems' ); ?></h3>
		<table class="form-table">
			<tr>
				<th><label for="contact_location_cards_gap"><?php esc_html_e( 'Gap between the map and video cards', 'advit-ems' ); ?></label></th>
				<td>
					<input type="number" id="contact_location_cards_gap" name="contact[location_cards_gap]" min="8" max="64" step="1" value="<?php echo esc_attr( (string) ( $contact['location_cards_gap'] ?? 24 ) ); ?>" <?php echo esc_attr( $disabled ); ?> /> px
					<p class="description"><?php esc_html_e( 'Controls the space between the two cards on desktop. They stack with the same spacing on smaller screens.', 'advit-ems' ); ?></p>
				</td>
			</tr>
			<tr>
				<th><label for="contact_location_card_padding"><?php esc_html_e( 'Location card inner spacing', 'advit-ems' ); ?></label></th>
				<td>
					<input type="number" id="contact_location_card_padding" name="contact[location_card_padding]" min="12" max="40" step="1" value="<?php echo esc_attr( (string) ( $contact['location_card_padding'] ?? 22 ) ); ?>" <?php echo esc_attr( $disabled ); ?> /> px
				</td>
			</tr>
		</table>
		<h3><?php esc_html_e( 'Contact page location video', 'advit-ems' ); ?></h3>
		<p class="description"><?php esc_html_e( 'Choose an MP4, WebM, or OGG video and an image thumbnail. The public page loads only the thumbnail; the video starts downloading after a visitor presses play and sound is enabled. Maximum upload size is set by your web host.', 'advit-ems' ); ?></p>
		<p>
			<strong><?php esc_html_e( 'Location video', 'advit-ems' ); ?></strong><br />
			<?php self::render_video_picker( 'contact[location_video_id]', (int) ( $contact['location_video_id'] ?? 0 ), $can_edit, 'contact[location_video_poster_id]' ); ?>
		</p>
		<p>
			<strong><?php esc_html_e( 'Video thumbnail image', 'advit-ems' ); ?></strong><br />
			<?php self::render_media_picker( 'contact[location_video_poster_id]', (int) ( $contact['location_video_poster_id'] ?? 0 ), $can_edit ); ?>
		</p>
		<?php
	}

	private static function render_contact_number_row( string $field, string $index, string $number, bool $can_edit ): void {
		$disabled = $can_edit ? '' : 'disabled';
		?>
		<div class="advit-repeater-row">
			<input type="tel" name="contact[<?php echo esc_attr( $field ); ?>][<?php echo esc_attr( $index ); ?>]" value="<?php echo esc_attr( $number ); ?>" class="regular-text" placeholder="<?php esc_attr_e( '+977 98XXXXXXXX', 'advit-ems' ); ?>" <?php echo esc_attr( $disabled ); ?> />
			<?php if ( $can_edit ) : ?><button type="button" class="button-link-delete advit-remove-row"><?php esc_html_e( 'Remove', 'advit-ems' ); ?></button><?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Render Tab 6: Brand & Design.
	 *
	 * @param array<string, mixed> $brand    Brand settings.
	 * @param bool                 $can_edit Edit flag.
	 * @return void
	 */
	private static function render_brand_tab( array $brand, bool $can_edit ): void {
		$disabled = $can_edit ? '' : 'disabled';
		$fonts    = array(
			'system-sans'    => __( 'System Sans (Fastest, Zero Download)', 'advit-ems' ),
			'geometric-sans' => __( 'Geometric Sans Stack', 'advit-ems' ),
			'classic-serif'  => __( 'Editorial Serif Stack', 'advit-ems' ),
		);
		$links    = isset( $brand['footer_links'] ) && is_array( $brand['footer_links'] ) ? $brand['footer_links'] : array();
		$primary_menu_items = array();
		$portals_page = get_page_by_path( 'portals' );
		$menu_locations = get_nav_menu_locations();
		if ( ! empty( $menu_locations['primary'] ) ) {
			$items = wp_get_nav_menu_items( (int) $menu_locations['primary'] );
			if ( is_array( $items ) ) {
				$primary_menu_items = array_slice( $items, 0, 100 );
			}
		}
		$header_colors = array(
			'header_background_color' => __( 'Header Background', 'advit-ems' ),
			'header_tagline_color' => __( 'Header Tagline Text', 'advit-ems' ),
			'menu_text_color' => __( 'Menu Text', 'advit-ems' ),
			'menu_hover_text_color' => __( 'Menu Hover Text', 'advit-ems' ),
			'menu_item_background_color' => __( 'Menu Item Background', 'advit-ems' ),
			'menu_item_hover_background_color' => __( 'Menu Item Hover Background', 'advit-ems' ),
			'submenu_background_color' => __( 'Dropdown Background', 'advit-ems' ),
			'submenu_text_color' => __( 'Dropdown Text', 'advit-ems' ),
			'submenu_hover_text_color' => __( 'Dropdown Item Hover Text', 'advit-ems' ),
			'submenu_hover_background_color' => __( 'Dropdown Item Hover Background', 'advit-ems' ),
			'mobile_menu_background_color' => __( 'Mobile Menu Panel Background', 'advit-ems' ),
			'menu_button_background_color' => __( 'Dashboard Button Background', 'advit-ems' ),
			'menu_button_text_color' => __( 'Dashboard Button Text', 'advit-ems' ),
			'menu_button_hover_background_color' => __( 'Dashboard Button Hover Background', 'advit-ems' ),
			'menu_button_hover_text_color' => __( 'Dashboard Button Hover Text', 'advit-ems' ),
		);
		$header_ranges = array(
			'header_background_opacity' => array( 'label' => __( 'Header Background Opacity', 'advit-ems' ), 'min' => 70, 'max' => 100, 'unit' => '%' ),
			'header_height' => array( 'label' => __( 'Header Height', 'advit-ems' ), 'min' => 64, 'max' => 120, 'unit' => 'px' ),
			'header_logo_height' => array( 'label' => __( 'Logo Height', 'advit-ems' ), 'min' => 32, 'max' => 80, 'unit' => 'px' ),
			'header_tagline_font_size' => array( 'label' => __( 'Tagline Text Size', 'advit-ems' ), 'min' => 10, 'max' => 18, 'unit' => 'px' ),
			'menu_font_size' => array( 'label' => __( 'Menu Text Size', 'advit-ems' ), 'min' => 12, 'max' => 22, 'unit' => 'px' ),
			'menu_item_gap' => array( 'label' => __( 'Menu Item Spacing', 'advit-ems' ), 'min' => 0, 'max' => 28, 'unit' => 'px' ),
			'menu_item_padding_x' => array( 'label' => __( 'Menu Item Horizontal Padding', 'advit-ems' ), 'min' => 0, 'max' => 24, 'unit' => 'px' ),
			'menu_item_padding_y' => array( 'label' => __( 'Menu Item Vertical Padding', 'advit-ems' ), 'min' => 0, 'max' => 18, 'unit' => 'px' ),
			'menu_item_radius' => array( 'label' => __( 'Menu Item Corner Radius', 'advit-ems' ), 'min' => 0, 'max' => 32, 'unit' => 'px' ),
			'mobile_menu_width' => array( 'label' => __( 'Mobile Menu Panel Width', 'advit-ems' ), 'min' => 260, 'max' => 480, 'unit' => 'px' ),
			'menu_button_padding_x' => array( 'label' => __( 'Dashboard Button Horizontal Padding', 'advit-ems' ), 'min' => 4, 'max' => 28, 'unit' => 'px' ),
			'menu_button_padding_y' => array( 'label' => __( 'Dashboard Button Vertical Padding', 'advit-ems' ), 'min' => 4, 'max' => 18, 'unit' => 'px' ),
			'menu_button_height' => array( 'label' => __( 'Dashboard Button Height', 'advit-ems' ), 'min' => 32, 'max' => 64, 'unit' => 'px' ),
			'menu_button_radius' => array( 'label' => __( 'Dashboard Button Corner Radius', 'advit-ems' ), 'min' => 0, 'max' => 32, 'unit' => 'px' ),
		);
		?>
		<h2><?php esc_html_e( 'Brand Identity, Colours & Typography', 'advit-ems' ); ?></h2>
		<table class="form-table">
			<tr>
				<th><?php esc_html_e( 'Site Logo', 'advit-ems' ); ?></th>
				<td><?php self::render_media_picker( 'brand[logo_id]', (int) ( $brand['logo_id'] ?? 0 ), $can_edit ); ?></td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Favicon', 'advit-ems' ); ?></th>
				<td><?php self::render_media_picker( 'brand[favicon_id]', (int) ( $brand['favicon_id'] ?? 0 ), $can_edit ); ?></td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Social Share Preview Image', 'advit-ems' ); ?></th>
				<td>
					<?php self::render_media_picker( 'brand[social_share_image_id]', (int) ( $brand['social_share_image_id'] ?? 0 ), $can_edit ); ?>
					<p class="description"><?php esc_html_e( 'Used as the default thumbnail when sharing the website on WhatsApp, Facebook, and other apps. Choose a public JPEG or PNG image, ideally 1200 × 630 pixels. A page banner or post featured image takes priority when available.', 'advit-ems' ); ?></p>
				</td>
			</tr>
			<tr>
				<th><label for="brand_header_tagline"><?php esc_html_e( 'Header Tagline', 'advit-ems' ); ?></label></th>
				<td><input type="text" id="brand_header_tagline" name="brand[header_tagline]" class="regular-text" maxlength="100" value="<?php echo esc_attr( (string) ( $brand['header_tagline'] ?? '' ) ); ?>" <?php echo esc_attr( $disabled ); ?> /><p class="description"><?php esc_html_e( 'Shown beside the logo. Change it anytime in ADVIT EMS → Website → Brand & Design.', 'advit-ems' ); ?></p></td>
			</tr>
			<tr>
				<th><label for="brand_google_client_id"><?php esc_html_e( 'Google Sign-in Client ID', 'advit-ems' ); ?></label></th>
				<td><input type="text" id="brand_google_client_id" name="brand[google_client_id]" class="large-text" value="<?php echo esc_attr( (string) ( $brand['google_client_id'] ?? '' ) ); ?>" <?php echo esc_attr( $disabled ); ?> /><p class="description"><?php esc_html_e( 'Optional. Add a Google Identity Services OAuth Web Client ID and allow this site origin in Google Cloud Console. ID tokens are verified server-side; no client secret is stored in WordPress.', 'advit-ems' ); ?></p></td>
			</tr>
			<tr>
				<th><label for="brand_design_credit"><?php esc_html_e( 'Website Design Credit', 'advit-ems' ); ?></label></th>
				<td><input type="text" id="brand_design_credit" name="brand[design_credit]" class="large-text" maxlength="160" value="<?php echo esc_attr( (string) ( $brand['design_credit'] ?? '' ) ); ?>" <?php echo esc_attr( $disabled ); ?> /><p class="description"><?php esc_html_e( 'Shown in the footer as plain text; no external developer link is added.', 'advit-ems' ); ?></p></td>
			</tr>
			<tr>
				<th><label for="brand_navy"><?php esc_html_e( 'Navy Brand Colour', 'advit-ems' ); ?></label></th>
				<td><input type="color" id="brand_navy" name="brand[navy_color]" value="<?php echo esc_attr( (string) ( $brand['navy_color'] ?? '#0a1f44' ) ); ?>" <?php echo esc_attr( $disabled ); ?> /></td>
			</tr>
			<tr>
				<th><label for="brand_accent"><?php esc_html_e( 'Accent Orange/Gold Colour', 'advit-ems' ); ?></label></th>
				<td><input type="color" id="brand_accent" name="brand[accent_color]" value="<?php echo esc_attr( (string) ( $brand['accent_color'] ?? '#956b00' ) ); ?>" <?php echo esc_attr( $disabled ); ?> /></td>
			</tr>
		</table>

		<h3><?php esc_html_e( 'Header & Navigation Appearance', 'advit-ems' ); ?></h3>
		<p class="description"><?php esc_html_e( 'These controls style the public website header and navigation on desktop and mobile. Change menu labels and links under Appearance → Menus. Keep text and background colours readable together.', 'advit-ems' ); ?></p>
		<table class="form-table">
			<?php foreach ( $header_colors as $setting => $label ) : ?>
				<tr>
					<th><label for="brand_<?php echo esc_attr( $setting ); ?>"><?php echo esc_html( $label ); ?></label></th>
					<td><input type="color" id="brand_<?php echo esc_attr( $setting ); ?>" name="brand[<?php echo esc_attr( $setting ); ?>]" value="<?php echo esc_attr( (string) ( $brand[ $setting ] ?? '#ffffff' ) ); ?>" <?php echo esc_attr( $disabled ); ?> /></td>
				</tr>
			<?php endforeach; ?>
			<?php foreach ( $header_ranges as $setting => $range ) : ?>
				<tr>
					<th><label for="brand_<?php echo esc_attr( $setting ); ?>"><?php echo esc_html( $range['label'] ); ?></label></th>
					<td>
						<input type="range" id="brand_<?php echo esc_attr( $setting ); ?>" name="brand[<?php echo esc_attr( $setting ); ?>]" min="<?php echo esc_attr( (string) $range['min'] ); ?>" max="<?php echo esc_attr( (string) $range['max'] ); ?>" step="1" value="<?php echo esc_attr( (string) ( $brand[ $setting ] ?? $range['min'] ) ); ?>" <?php echo esc_attr( $disabled ); ?> />
						<output><?php echo esc_html( (string) ( $brand[ $setting ] ?? $range['min'] ) . ' ' . $range['unit'] ); ?></output>
					</td>
				</tr>
			<?php endforeach; ?>
		</table>
		<details>
			<summary><?php esc_html_e( 'Customize individual menu item colours', 'advit-ems' ); ?></summary>
			<p class="description"><?php esc_html_e( 'Optional per-item colours override the general menu colours. These controls use the current Primary Header Menu.', 'advit-ems' ); ?></p>
			<?php if ( empty( $primary_menu_items ) ) : ?>
				<p><?php esc_html_e( 'No Primary Header Menu is assigned yet. Assign one under Appearance → Menus to customize individual items.', 'advit-ems' ); ?></p>
			<?php else : ?>
				<?php foreach ( $primary_menu_items as $menu_item ) : ?>
					<?php
					$item_id = (int) ( $menu_item->ID ?? 0 );
					if ( $item_id <= 0 ) {
						continue;
					}
					$is_submenu = ! empty( $menu_item->menu_item_parent );
					$is_portal_item = ( $portals_page instanceof WP_Post && (int) ( $menu_item->object_id ?? 0 ) === (int) $portals_page->ID )
						|| 'advit portals' === strtolower( trim( wp_strip_all_tags( (string) ( $menu_item->title ?? '' ) ) ) );
					$item_style = (array) ( $brand['menu_item_styles'][ $item_id ] ?? array() );
					$enabled = ! empty( $item_style['enabled'] );
					$text_default = $is_portal_item
						? ( $brand['menu_button_text_color'] ?? '#ffffff' )
						: ( $is_submenu ? ( $brand['submenu_text_color'] ?? '#14223b' ) : ( $brand['menu_text_color'] ?? '#14223b' ) );
					$background_default = $is_portal_item
						? ( $brand['menu_button_background_color'] ?? '#956b00' )
						: ( $is_submenu ? ( $brand['submenu_background_color'] ?? '#fffdf8' ) : ( $brand['menu_item_background_color'] ?? '#fffdf8' ) );
					$hover_text_default = $is_portal_item
						? ( $brand['menu_button_hover_text_color'] ?? '#ffffff' )
						: ( $is_submenu ? ( $brand['submenu_hover_text_color'] ?? '#956b00' ) : ( $brand['menu_hover_text_color'] ?? '#956b00' ) );
					$hover_background_default = $is_portal_item
						? ( $brand['menu_button_hover_background_color'] ?? '#0a1f44' )
						: ( $is_submenu ? ( $brand['submenu_hover_background_color'] ?? '#f4ecde' ) : ( $brand['menu_item_hover_background_color'] ?? '#f4ecde' ) );
					?>
					<div class="advit-menu-item-style-row">
						<label>
							<input type="checkbox" name="brand[menu_item_styles][<?php echo esc_attr( (string) $item_id ); ?>][enabled]" value="1" <?php checked( $enabled ); ?> <?php echo esc_attr( $disabled ); ?> />
							<strong><?php echo esc_html( wp_strip_all_tags( (string) ( $menu_item->title ?? '' ) ) ); ?></strong>
							<?php if ( $is_submenu ) : ?><span><?php esc_html_e( '(dropdown item)', 'advit-ems' ); ?></span><?php endif; ?>
						</label>
						<label><?php esc_html_e( 'Text', 'advit-ems' ); ?> <input type="color" name="brand[menu_item_styles][<?php echo esc_attr( (string) $item_id ); ?>][text_color]" value="<?php echo esc_attr( (string) ( $item_style['text_color'] ?? $text_default ) ); ?>" <?php echo esc_attr( $disabled ); ?> /></label>
						<label><?php esc_html_e( 'Background', 'advit-ems' ); ?> <input type="color" name="brand[menu_item_styles][<?php echo esc_attr( (string) $item_id ); ?>][background_color]" value="<?php echo esc_attr( (string) ( $item_style['background_color'] ?? $background_default ) ); ?>" <?php echo esc_attr( $disabled ); ?> /></label>
						<label><?php esc_html_e( 'Hover text', 'advit-ems' ); ?> <input type="color" name="brand[menu_item_styles][<?php echo esc_attr( (string) $item_id ); ?>][hover_text_color]" value="<?php echo esc_attr( (string) ( $item_style['hover_text_color'] ?? $hover_text_default ) ); ?>" <?php echo esc_attr( $disabled ); ?> /></label>
						<label><?php esc_html_e( 'Hover background', 'advit-ems' ); ?> <input type="color" name="brand[menu_item_styles][<?php echo esc_attr( (string) $item_id ); ?>][hover_background_color]" value="<?php echo esc_attr( (string) ( $item_style['hover_background_color'] ?? $hover_background_default ) ); ?>" <?php echo esc_attr( $disabled ); ?> /></label>
					</div>
				<?php endforeach; ?>
			<?php endif; ?>
		</details>

		<h3><?php esc_html_e( 'Private Portal Dashboard Appearance', 'advit-ems' ); ?></h3>
		<p class="description"><?php esc_html_e( 'These settings change dashboard presentation only. They do not change portal roles, access permissions, or business records.', 'advit-ems' ); ?></p>
		<table class="form-table">
			<tr>
				<th><label for="brand_portal_sidebar_color"><?php esc_html_e( 'Leather Sidebar Colour', 'advit-ems' ); ?></label></th>
				<td><input type="color" id="brand_portal_sidebar_color" name="brand[portal_sidebar_color]" value="<?php echo esc_attr( (string) ( $brand['portal_sidebar_color'] ?? '#493024' ) ); ?>" data-portal-preview-input="sidebar" <?php echo esc_attr( $disabled ); ?> /></td>
			</tr>
			<tr>
				<th><label for="brand_portal_background_color"><?php esc_html_e( 'Dashboard Background', 'advit-ems' ); ?></label></th>
				<td><input type="color" id="brand_portal_background_color" name="brand[portal_background_color]" value="<?php echo esc_attr( (string) ( $brand['portal_background_color'] ?? '#eee4d5' ) ); ?>" data-portal-preview-input="background" <?php echo esc_attr( $disabled ); ?> /></td>
			</tr>
			<tr>
				<th><label for="brand_portal_card_color"><?php esc_html_e( 'Paper Card Colour', 'advit-ems' ); ?></label></th>
				<td><input type="color" id="brand_portal_card_color" name="brand[portal_card_color]" value="<?php echo esc_attr( (string) ( $brand['portal_card_color'] ?? '#fffaf1' ) ); ?>" data-portal-preview-input="card" <?php echo esc_attr( $disabled ); ?> /></td>
			</tr>
			<tr>
				<th><label for="brand_portal_accent_color"><?php esc_html_e( 'Dashboard Accent Colour', 'advit-ems' ); ?></label></th>
				<td><input type="color" id="brand_portal_accent_color" name="brand[portal_accent_color]" value="<?php echo esc_attr( (string) ( $brand['portal_accent_color'] ?? '#bb8d43' ) ); ?>" data-portal-preview-input="accent" <?php echo esc_attr( $disabled ); ?> /></td>
			</tr>
			<tr>
				<th><label for="brand_portal_sidebar_width"><?php esc_html_e( 'Sidebar Width', 'advit-ems' ); ?></label></th>
				<td><input type="range" id="brand_portal_sidebar_width" name="brand[portal_sidebar_width]" min="220" max="300" step="4" value="<?php echo esc_attr( (string) ( $brand['portal_sidebar_width'] ?? 252 ) ); ?>" data-portal-preview-input="sidebar-width" <?php echo esc_attr( $disabled ); ?> /> <output data-portal-preview-output="sidebar-width"><?php echo esc_html( (string) ( $brand['portal_sidebar_width'] ?? 252 ) ); ?> px</output></td>
			</tr>
			<tr>
				<th><label for="brand_portal_card_radius"><?php esc_html_e( 'Card Corner Radius', 'advit-ems' ); ?></label></th>
				<td><input type="range" id="brand_portal_card_radius" name="brand[portal_card_radius]" min="10" max="28" step="1" value="<?php echo esc_attr( (string) ( $brand['portal_card_radius'] ?? 16 ) ); ?>" data-portal-preview-input="card-radius" <?php echo esc_attr( $disabled ); ?> /> <output data-portal-preview-output="card-radius"><?php echo esc_html( (string) ( $brand['portal_card_radius'] ?? 16 ) ); ?> px</output></td>
			</tr>
			<tr>
				<th><label for="brand_portal_shadow_style"><?php esc_html_e( 'Shadow Depth', 'advit-ems' ); ?></label></th>
				<td>
					<select id="brand_portal_shadow_style" name="brand[portal_shadow_style]" data-portal-preview-input="shadow" <?php echo esc_attr( $disabled ); ?>>
						<option value="soft" <?php selected( (string) ( $brand['portal_shadow_style'] ?? 'balanced' ), 'soft' ); ?>><?php esc_html_e( 'Soft', 'advit-ems' ); ?></option>
						<option value="balanced" <?php selected( (string) ( $brand['portal_shadow_style'] ?? 'balanced' ), 'balanced' ); ?>><?php esc_html_e( 'Balanced', 'advit-ems' ); ?></option>
						<option value="dramatic" <?php selected( (string) ( $brand['portal_shadow_style'] ?? 'balanced' ), 'dramatic' ); ?>><?php esc_html_e( 'Dramatic', 'advit-ems' ); ?></option>
					</select>
				</td>
			</tr>
		</table>
		<div
			class="advit-portal-theme-preview"
			data-advit-portal-theme-preview
			data-shadow-style="<?php echo esc_attr( (string) ( $brand['portal_shadow_style'] ?? 'balanced' ) ); ?>"
			style="--preview-sidebar:<?php echo esc_attr( (string) ( $brand['portal_sidebar_color'] ?? '#493024' ) ); ?>;--preview-background:<?php echo esc_attr( (string) ( $brand['portal_background_color'] ?? '#eee4d5' ) ); ?>;--preview-card:<?php echo esc_attr( (string) ( $brand['portal_card_color'] ?? '#fffaf1' ) ); ?>;--preview-accent:<?php echo esc_attr( (string) ( $brand['portal_accent_color'] ?? '#bb8d43' ) ); ?>;--preview-sidebar-width:<?php echo esc_attr( (string) ( $brand['portal_sidebar_width'] ?? 252 ) ); ?>px;--preview-radius:<?php echo esc_attr( (string) ( $brand['portal_card_radius'] ?? 16 ) ); ?>px"
			aria-label="<?php esc_attr_e( 'Live dashboard theme preview', 'advit-ems' ); ?>"
		>
			<aside><strong>ADVIT</strong><span><?php esc_html_e( 'Dashboard menu', 'advit-ems' ); ?></span><i></i><i></i></aside>
			<div class="advit-portal-theme-preview-content"><strong><?php esc_html_e( 'Dashboard overview', 'advit-ems' ); ?></strong><div><span><?php esc_html_e( 'Live student records', 'advit-ems' ); ?></span><b><?php esc_html_e( 'Sample card', 'advit-ems' ); ?></b></div></div>
		</div>

		<table class="form-table">
			<tr>
				<th><label for="brand_heading_font"><?php esc_html_e( 'Heading Font', 'advit-ems' ); ?></label></th>
				<td>
					<select id="brand_heading_font" name="brand[heading_font]" <?php echo esc_attr( $disabled ); ?>>
						<?php foreach ( $fonts as $fk => $fl ) : ?>
							<option value="<?php echo esc_attr( $fk ); ?>" <?php selected( (string) ( $brand['heading_font'] ?? 'system-sans' ), $fk ); ?>><?php echo esc_html( $fl ); ?></option>
						<?php endforeach; ?>
					</select>
				</td>
			</tr>
			<tr>
				<th><label for="brand_body_font"><?php esc_html_e( 'Body Font', 'advit-ems' ); ?></label></th>
				<td>
					<select id="brand_body_font" name="brand[body_font]" <?php echo esc_attr( $disabled ); ?>>
						<?php foreach ( $fonts as $fk => $fl ) : ?>
							<option value="<?php echo esc_attr( $fk ); ?>" <?php selected( (string) ( $brand['body_font'] ?? 'system-sans' ), $fk ); ?>><?php echo esc_html( $fl ); ?></option>
						<?php endforeach; ?>
					</select>
				</td>
			</tr>
			<tr>
				<th><label for="brand_button_style"><?php esc_html_e( 'Button Style', 'advit-ems' ); ?></label></th>
				<td>
					<select id="brand_button_style" name="brand[button_style]" <?php echo esc_attr( $disabled ); ?>>
						<option value="rounded" <?php selected( (string) ( $brand['button_style'] ?? 'rounded' ), 'rounded' ); ?>><?php esc_html_e( 'Rounded', 'advit-ems' ); ?></option>
						<option value="pill" <?php selected( (string) ( $brand['button_style'] ?? 'rounded' ), 'pill' ); ?>><?php esc_html_e( 'Pill', 'advit-ems' ); ?></option>
						<option value="square" <?php selected( (string) ( $brand['button_style'] ?? 'rounded' ), 'square' ); ?>><?php esc_html_e( 'Crisp Square', 'advit-ems' ); ?></option>
					</select>
				</td>
			</tr>
			<tr>
				<th><label for="brand_header_style"><?php esc_html_e( 'Header Style', 'advit-ems' ); ?></label></th>
				<td>
					<select id="brand_header_style" name="brand[header_style]" <?php echo esc_attr( $disabled ); ?>>
						<option value="sticky" <?php selected( (string) ( $brand['header_style'] ?? 'sticky' ), 'sticky' ); ?>><?php esc_html_e( 'Sticky Header', 'advit-ems' ); ?></option>
						<option value="static" <?php selected( (string) ( $brand['header_style'] ?? 'sticky' ), 'static' ); ?>><?php esc_html_e( 'Static Header', 'advit-ems' ); ?></option>
					</select>
				</td>
			</tr>
			<tr>
				<th><label for="brand_footer_text"><?php esc_html_e( 'Footer Text', 'advit-ems' ); ?></label></th>
				<td><input type="text" id="brand_footer_text" name="brand[footer_text]" class="large-text" value="<?php echo esc_attr( (string) ( $brand['footer_text'] ?? '' ) ); ?>" <?php echo esc_attr( $disabled ); ?> /></td>
			</tr>
		</table>

		<h3><?php esc_html_e( 'Bottom Footer Bar Links', 'advit-ems' ); ?></h3>
		<div id="advit-footer-links-repeater" class="advit-repeater">
			<?php foreach ( $links as $li => $lnk ) : ?>
				<?php self::render_link_row( 'brand[footer_links]', (int) $li, $lnk, $can_edit ); ?>
			<?php endforeach; ?>
		</div>
		<?php if ( $can_edit ) : ?>
			<p><button type="button" class="button advit-add-row" data-target="#advit-footer-links-repeater" data-template="#advit-tpl-footer-link"><?php esc_html_e( '+ Add Footer Link', 'advit-ems' ); ?></button></p>
			<script type="text/html" id="advit-tpl-footer-link">
				<?php self::render_link_row( 'brand[footer_links]', '__INDEX__', array( 'label' => '', 'url' => '' ), true ); ?>
			</script>
		<?php endif; ?>
		<?php
	}

	/**
	 * Render Tab 7: Menus & Footer Columns.
	 *
	 * @param array<string, mixed> $menus_footer Columns data.
	 * @param bool                 $can_edit     Edit flag.
	 * @return void
	 */
	private static function render_menus_footer_tab( array $menus_footer, bool $can_edit ): void {
		$disabled = $can_edit ? '' : 'disabled';
		$columns  = isset( $menus_footer['columns'] ) && is_array( $menus_footer['columns'] ) ? $menus_footer['columns'] : array();
		?>
		<h2><?php esc_html_e( 'Navigation Menus & Footer Columns', 'advit-ems' ); ?></h2>
		<p>
			<a href="<?php echo esc_url( admin_url( 'nav-menus.php' ) ); ?>" class="button button-secondary">
				<?php esc_html_e( 'Open Appearance → Menus', 'advit-ems' ); ?> ↗
			</a>
		</p>
		<div class="advit-grid-3">
			<?php for ( $c = 0; $c < 3; $c++ ) : ?>
				<?php
				$col   = $columns[ $c ] ?? array( 'title' => '', 'links' => array() );
				$links = isset( $col['links'] ) && is_array( $col['links'] ) ? $col['links'] : array();
				?>
				<div class="advit-repeater-row">
					<h4>
						<?php
						/* translators: %d: column number */
						echo esc_html( sprintf( __( 'Footer Column %d', 'advit-ems' ), $c + 1 ) );
						?>
					</h4>
					<p>
						<label><?php esc_html_e( 'Column Title', 'advit-ems' ); ?></label>
						<input type="text" class="widefat" name="menus_footer[columns][<?php echo esc_attr( (string) $c ); ?>][title]" value="<?php echo esc_attr( (string) ( $col['title'] ?? '' ) ); ?>" <?php echo esc_attr( $disabled ); ?> />
					</p>
					<?php for ( $l = 0; $l < 5; $l++ ) : ?>
						<?php $lnk = $links[ $l ] ?? array( 'label' => '', 'url' => '' ); ?>
						<p style="display:flex;gap:6px;">
							<input type="text" placeholder="Label" name="menus_footer[columns][<?php echo esc_attr( (string) $c ); ?>][links][<?php echo esc_attr( (string) $l ); ?>][label]" value="<?php echo esc_attr( (string) ( $lnk['label'] ?? '' ) ); ?>" style="width:45%;" <?php echo esc_attr( $disabled ); ?> />
							<input type="text" placeholder="/path/" name="menus_footer[columns][<?php echo esc_attr( (string) $c ); ?>][links][<?php echo esc_attr( (string) $l ); ?>][url]" value="<?php echo esc_attr( (string) ( $lnk['url'] ?? '' ) ); ?>" style="width:55%;" <?php echo esc_attr( $disabled ); ?> />
						</p>
					<?php endfor; ?>
				</div>
			<?php endfor; ?>
		</div>
		<?php
	}

	/**
	 * Render Tab 8: Testimonials, Teachers & Success Stories CPTs.
	 *
	 * @return void
	 */
	private static function render_cpts_tab(): void {
		$cpts = array(
			'advit_teacher'     => array(
				'title' => __( 'Teachers', 'advit-ems' ),
				'desc'  => __( 'Manage trainer profiles, photos, experience, and subject specialties.', 'advit-ems' ),
			),
			'advit_testimonial' => array(
				'title' => __( 'Student Testimonials', 'advit-ems' ),
				'desc'  => __( 'Manage student reviews, achieved scores, ratings, and destination countries.', 'advit-ems' ),
			),
			'advit_story'       => array(
				'title' => __( 'Success Stories', 'advit-ems' ),
				'desc'  => __( 'Manage detailed student success stories, scores, and study destinations.', 'advit-ems' ),
			),
		);
		?>
		<h2><?php esc_html_e( 'Testimonials, Teachers & Success Stories', 'advit-ems' ); ?></h2>
		<p class="description"><?php esc_html_e( 'These custom post types are registered in the ADVIT Education Management plugin so your records remain safe across theme updates.', 'advit-ems' ); ?></p>
		<div class="advit-grid-3">
			<?php foreach ( $cpts as $slug => $meta ) : ?>
				<?php $counts = wp_count_posts( $slug ); ?>
				<div class="advit-repeater-row">
					<h3><?php echo esc_html( $meta['title'] ); ?></h3>
					<p><?php echo esc_html( $meta['desc'] ); ?></p>
					<p><strong><?php esc_html_e( 'Published:', 'advit-ems' ); ?></strong> <?php echo esc_html( (string) ( $counts->publish ?? 0 ) ); ?></p>
					<p>
						<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=' . $slug ) ); ?>" class="button button-primary"><?php esc_html_e( 'Manage All', 'advit-ems' ); ?></a>
						<a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=' . $slug ) ); ?>" class="button"><?php esc_html_e( 'Add New', 'advit-ems' ); ?></a>
					</p>
				</div>
			<?php endforeach; ?>
		</div>
		<?php
	}

	/**
	 * Render an image/video row for the PTE promotion slider.
	 *
	 * @param string               $base     Field prefix.
	 * @param int|string           $index    Row index.
	 * @param array<string, mixed> $slide    Slide data.
	 * @param bool                 $can_edit Edit flag.
	 * @return void
	 */
	private static function render_pte_promo_slide_row( string $base, int|string $index, array $slide, bool $can_edit ): void {
		$prefix = $base . '[' . $index . ']';
		?>
		<div class="advit-repeater-row advit-pte-promo-slide">
			<p>
				<label><?php esc_html_e( 'Media type', 'advit-ems' ); ?>
					<select name="<?php echo esc_attr( $prefix ); ?>[media_type]" <?php disabled( ! $can_edit ); ?>>
						<option value="image" <?php selected( (string) ( $slide['media_type'] ?? 'image' ), 'image' ); ?>><?php esc_html_e( 'Image', 'advit-ems' ); ?></option>
						<option value="video" <?php selected( (string) ( $slide['media_type'] ?? 'image' ), 'video' ); ?>><?php esc_html_e( 'Video', 'advit-ems' ); ?></option>
					</select>
				</label>
			</p>
			<p><label><?php esc_html_e( 'Image / video thumbnail', 'advit-ems' ); ?></label><?php self::render_media_picker( $prefix . '[image_id]', (int) ( $slide['image_id'] ?? 0 ), $can_edit ); ?></p>
			<p><label><?php esc_html_e( 'Video', 'advit-ems' ); ?></label><?php self::render_video_picker( $prefix . '[video_id]', (int) ( $slide['video_id'] ?? 0 ), $can_edit, $prefix . '[image_id]' ); ?></p>
			<p><label><?php esc_html_e( 'Image alt text', 'advit-ems' ); ?><input type="text" class="widefat" maxlength="180" name="<?php echo esc_attr( $prefix ); ?>[alt]" value="<?php echo esc_attr( (string) ( $slide['alt'] ?? '' ) ); ?>" <?php disabled( ! $can_edit ); ?> /></label></p>
			<p><label><?php esc_html_e( 'Optional caption', 'advit-ems' ); ?><input type="text" class="widefat" maxlength="180" name="<?php echo esc_attr( $prefix ); ?>[caption]" value="<?php echo esc_attr( (string) ( $slide['caption'] ?? '' ) ); ?>" <?php disabled( ! $can_edit ); ?> /></label></p>
			<p><label><?php esc_html_e( 'Poster/advert button label', 'advit-ems' ); ?><input type="text" class="widefat" maxlength="60" name="<?php echo esc_attr( $prefix ); ?>[cta_label]" value="<?php echo esc_attr( (string) ( $slide['cta_label'] ?? '' ) ); ?>" <?php disabled( ! $can_edit ); ?> /></label></p>
			<p><label><?php esc_html_e( 'Button link (optional)', 'advit-ems' ); ?><input type="url" class="widefat" maxlength="500" name="<?php echo esc_attr( $prefix ); ?>[cta_url]" value="<?php echo esc_attr( (string) ( $slide['cta_url'] ?? '' ) ); ?>" <?php disabled( ! $can_edit ); ?> /></label></p>
			<p><label><?php esc_html_e( 'WhatsApp number for this poster', 'advit-ems' ); ?><input type="tel" class="widefat" maxlength="40" name="<?php echo esc_attr( $prefix ); ?>[whatsapp_number]" value="<?php echo esc_attr( (string) ( $slide['whatsapp_number'] ?? '' ) ); ?>" placeholder="+977 98XXXXXXXX" <?php disabled( ! $can_edit ); ?> /></label></p>
			<?php if ( $can_edit ) : ?><button type="button" class="button-link-delete advit-remove-row"><?php esc_html_e( 'Remove slide', 'advit-ems' ); ?></button><?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Render reusable wp.media attachment picker.
	 *
	 * @param string $input_name    Field name.
	 * @param int    $attachment_id Current attachment ID.
	 * @param bool   $can_edit      Edit permission.
	 * @param string $poster_input_name Paired image field for the video thumbnail.
	 * @return void
	 */
	private static function render_media_picker( string $input_name, int $attachment_id, bool $can_edit ): void {
		$thumb_url = $attachment_id > 0 ? wp_get_attachment_image_url( $attachment_id, 'thumbnail' ) : '';
		?>
		<div class="advit-media-picker">
			<input type="hidden" class="advit-media-id" name="<?php echo esc_attr( $input_name ); ?>" value="<?php echo esc_attr( (string) $attachment_id ); ?>" />
			<div class="advit-media-preview">
				<?php if ( $thumb_url ) : ?>
					<img src="<?php echo esc_url( $thumb_url ); ?>" alt="" style="max-height:60px;border-radius:4px;" />
				<?php else : ?>
					<span class="advit-media-placeholder"><?php esc_html_e( 'No image selected', 'advit-ems' ); ?></span>
				<?php endif; ?>
			</div>
			<?php if ( $can_edit ) : ?>
				<button type="button" class="button advit-media-select"><?php esc_html_e( 'Select Image', 'advit-ems' ); ?></button>
				<button type="button" class="button-link advit-media-clear"><?php esc_html_e( 'Clear', 'advit-ems' ); ?></button>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Render a wp.media picker restricted to video attachments.
	 *
	 * @param string $input_name    Field name.
	 * @param int    $attachment_id Current attachment ID.
	 * @param bool   $can_edit      Edit permission.
	 * @return void
	 */
	private static function render_video_picker( string $input_name, int $attachment_id, bool $can_edit, string $poster_input_name = '' ): void {
		$video_url = $attachment_id > 0 ? wp_get_attachment_url( $attachment_id ) : '';
		$video_status = $attachment_id > 0 && is_string( $video_url ) && '' !== $video_url
			? __( 'Video uploaded and selected.', 'advit-ems' )
			: __( 'No video selected', 'advit-ems' );
		?>
		<div class="advit-video-picker" data-poster-input-name="<?php echo esc_attr( $poster_input_name ); ?>">
			<input type="hidden" class="advit-video-id" name="<?php echo esc_attr( $input_name ); ?>" value="<?php echo esc_attr( (string) $attachment_id ); ?>" />
			<div class="advit-video-preview">
				<?php if ( $video_url ) : ?>
					<video src="<?php echo esc_url( $video_url ); ?>" controls muted preload="metadata" style="display:block;max-width:420px;max-height:236px"></video>
				<?php else : ?>
					<span class="advit-media-placeholder"><?php esc_html_e( 'No video selected', 'advit-ems' ); ?></span>
				<?php endif; ?>
			</div>
			<p class="description advit-video-upload-status" aria-live="polite"><?php echo esc_html( $video_status ); ?></p>
			<?php if ( $can_edit ) : ?>
				<button type="button" class="button advit-video-select"><?php esc_html_e( 'Select Video', 'advit-ems' ); ?></button>
				<?php if ( '' !== $poster_input_name ) : ?>
					<button type="button" class="button advit-video-capture-poster" <?php disabled( ! $video_url ); ?>><?php esc_html_e( 'Use current video frame as thumbnail', 'advit-ems' ); ?></button>
					<p class="description advit-video-capture-status" aria-live="polite"></p>
				<?php endif; ?>
				<button type="button" class="button-link advit-video-clear"><?php esc_html_e( 'Clear Video', 'advit-ems' ); ?></button>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Render simple link repeater row.
	 *
	 * @param string               $base     Field prefix.
	 * @param int|string           $index    Index.
	 * @param array<string, mixed> $lnk      Link array.
	 * @param bool                 $can_edit Edit flag.
	 * @return void
	 */
	private static function render_link_row( string $base, int|string $index, array $lnk, bool $can_edit ): void {
		$disabled = $can_edit ? '' : 'disabled';
		?>
		<div class="advit-repeater-row" style="display:flex;gap:8px;align-items:center;">
			<input type="text" placeholder="Label" name="<?php echo esc_attr( $base ); ?>[<?php echo esc_attr( (string) $index ); ?>][label]" value="<?php echo esc_attr( (string) ( $lnk['label'] ?? '' ) ); ?>" <?php echo esc_attr( $disabled ); ?> />
			<input type="text" placeholder="/privacy-policy/" class="regular-text" name="<?php echo esc_attr( $base ); ?>[<?php echo esc_attr( (string) $index ); ?>][url]" value="<?php echo esc_attr( (string) ( $lnk['url'] ?? '' ) ); ?>" <?php echo esc_attr( $disabled ); ?> />
			<?php if ( $can_edit ) : ?>
				<button type="button" class="button-link advit-remove-row"><?php esc_html_e( 'Remove', 'advit-ems' ); ?></button>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Handle saving a tab via admin-post.
	 *
	 * @return void
	 */
	public static function handle_save_tab(): void {
		Advit_Roles::require_capability( 'website', 'edit' );

		$tab  = isset( $_POST['tab'] ) ? sanitize_key( wp_unslash( $_POST['tab'] ) ) : 'announcements';
		$tabs = self::get_tabs();
		if ( ! array_key_exists( $tab, $tabs ) || 'cpts' === $tab ) {
			wp_die( esc_html__( 'Invalid website tab.', 'advit-ems' ), '', array( 'response' => 400 ) );
		}

		check_admin_referer( 'advit_save_website_tab_' . $tab );

		$errors   = array();
		$redirect = array(
			'page'  => 'advit-ems-website',
			'tab'   => $tab,
			'saved' => '1',
		);

		switch ( $tab ) {
			case 'announcements':
				$raw   = isset( $_POST['announcements'] ) && is_array( $_POST['announcements'] ) ? wp_unslash( $_POST['announcements'] ) : array();
				$clean = Advit_Website_Schema::sanitize_announcements( $raw, $errors );
				Advit_Website_Store::save_section( 'announcements', $clean );
				break;

			case 'hero':
				$raw   = isset( $_POST['hero'] ) && is_array( $_POST['hero'] ) ? wp_unslash( $_POST['hero'] ) : array();
				$clean = Advit_Website_Schema::sanitize_hero( $raw );
				Advit_Website_Store::save_section( 'hero', $clean );
				break;

			case 'home_sections':
				$raw   = isset( $_POST['home_sections'] ) && is_array( $_POST['home_sections'] ) ? wp_unslash( $_POST['home_sections'] ) : array();
				$clean = Advit_Website_Schema::sanitize_home_sections( $raw );
				Advit_Website_Store::save_section( 'home_sections', $clean );
				break;

			case 'template_text':
				$raw   = isset( $_POST['template_text']['items'] ) && is_array( $_POST['template_text']['items'] ) ? wp_unslash( $_POST['template_text']['items'] ) : array();
				$clean = array( 'items' => Advit_Website_Schema::sanitize_template_text( $raw ) );
				Advit_Website_Store::save_section( 'template_text', $clean );
				break;

			case 'study_tools':
				$raw   = isset( $_POST['study_tools'] ) && is_array( $_POST['study_tools'] ) ? wp_unslash( $_POST['study_tools'] ) : array();
				$clean = Advit_Website_Schema::sanitize_study_tools( $raw );
				Advit_Website_Store::save_section( 'study_tools', $clean );
				break;

			case 'pages':
				$subpage = isset( $_POST['subpage'] ) ? sanitize_key( wp_unslash( $_POST['subpage'] ) ) : 'about';
				$current = Advit_Website_Store::get_all()['pages'] ?? Advit_Website_Schema::get_defaults()['pages'];
				$posted  = isset( $_POST['pages'] ) && is_array( $_POST['pages'] ) ? wp_unslash( $_POST['pages'] ) : array();
				if ( isset( $posted[ $subpage ] ) && is_array( $posted[ $subpage ] ) ) {
					$current[ $subpage ] = $posted[ $subpage ];
				}
				$clean               = Advit_Website_Schema::sanitize_pages( $current );
				$redirect['subpage'] = $subpage;
				Advit_Website_Store::save_section( 'pages', $clean );
				break;

			case 'contact':
				$raw   = isset( $_POST['contact'] ) && is_array( $_POST['contact'] ) ? wp_unslash( $_POST['contact'] ) : array();
				$clean = Advit_Website_Schema::sanitize_contact( $raw );
				Advit_Website_Store::save_section( 'contact', $clean );
				break;

			case 'brand':
				$raw   = isset( $_POST['brand'] ) && is_array( $_POST['brand'] ) ? wp_unslash( $_POST['brand'] ) : array();
				$clean = Advit_Website_Schema::sanitize_brand( $raw );
				Advit_Website_Store::save_section( 'brand', $clean );
				break;

			case 'menus_footer':
				$raw   = isset( $_POST['menus_footer'] ) && is_array( $_POST['menus_footer'] ) ? wp_unslash( $_POST['menus_footer'] ) : array();
				$clean = Advit_Website_Schema::sanitize_menus_footer( $raw );
				Advit_Website_Store::save_section( 'menus_footer', $clean );
				break;
		}

		if ( ! empty( $errors ) ) {
			set_transient( 'advit_website_admin_warnings_' . get_current_user_id(), $errors, 60 );
		}

		wp_safe_redirect( add_query_arg( $redirect, admin_url( 'admin.php' ) ) );
		exit;
	}

	/**
	 * Handle resetting a section back to default.
	 *
	 * @return void
	 */
	public static function handle_reset_tab(): void {
		Advit_Roles::require_capability( 'website', 'edit' );

		$tab = isset( $_POST['tab'] ) ? sanitize_key( wp_unslash( $_POST['tab'] ) ) : '';
		check_admin_referer( 'advit_reset_website_tab_' . $tab );

		Advit_Website_Store::reset_section( $tab );

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'  => 'advit-ems-website',
					'tab'   => $tab,
					'reset' => '1',
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * Export canonical website settings as JSON download.
	 *
	 * @return void
	 */
	public static function handle_export_json(): void {
		Advit_Roles::require_capability( 'website', 'edit' );
		check_admin_referer( 'advit_export_website_json' );

		$settings = Advit_Website_Store::get_all();
		advit_audit( 'website_settings_exported', 'website', 0, array( 'schema_version' => $settings['schema_version'] ?? 1 ) );

		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="advit-website-settings-' . gmdate( 'Y-m-d' ) . '.json"' );
		echo wp_json_encode( $settings, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
		exit;
	}

	/**
	 * Validate and import JSON settings upload.
	 *
	 * @return void
	 */
	public static function handle_import_json(): void {
		Advit_Roles::require_capability( 'website', 'edit' );
		check_admin_referer( 'advit_import_website_json' );

		if ( empty( $_FILES['advit_import_file']['tmp_name'] ) || ! is_uploaded_file( $_FILES['advit_import_file']['tmp_name'] ) ) {
			wp_safe_redirect( add_query_arg( array( 'page' => 'advit-ems-website', 'import_err' => 'missing' ), admin_url( 'admin.php' ) ) );
			exit;
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reading validated uploaded temp file.
		$json      = (string) file_get_contents( $_FILES['advit_import_file']['tmp_name'] );
		$validated = Advit_Website_Schema::validate_import_json( $json );

		if ( is_wp_error( $validated ) ) {
			set_transient( 'advit_website_admin_warnings_' . get_current_user_id(), array( $validated->get_error_message() ), 60 );
			wp_safe_redirect( add_query_arg( array( 'page' => 'advit-ems-website', 'import_err' => '1' ), admin_url( 'admin.php' ) ) );
			exit;
		}

		Advit_Website_Store::replace_all( $validated );
		wp_safe_redirect( add_query_arg( array( 'page' => 'advit-ems-website', 'imported' => '1' ), admin_url( 'admin.php' ) ) );
		exit;
	}

	/**
	 * Render status and warning notices.
	 *
	 * @return void
	 */
	private static function render_notices(): void {
		if ( ! empty( $_GET['saved'] ) ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Website changes saved and published.', 'advit-ems' ) . '</p></div>';
		}
		if ( ! empty( $_GET['reset'] ) ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Section reset to default values.', 'advit-ems' ) . '</p></div>';
		}
		if ( ! empty( $_GET['imported'] ) ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Settings JSON imported and validated successfully.', 'advit-ems' ) . '</p></div>';
		}
		if ( ! empty( $_GET['import_err'] ) ) {
			echo '<div class="notice notice-error is-dismissible"><p>' . esc_html__( 'Settings JSON import failed schema validation.', 'advit-ems' ) . '</p></div>';
		}

		$warnings = get_transient( 'advit_website_admin_warnings_' . get_current_user_id() );
		if ( is_array( $warnings ) && ! empty( $warnings ) ) {
			delete_transient( 'advit_website_admin_warnings_' . get_current_user_id() );
			foreach ( $warnings as $msg ) {
				echo '<div class="notice notice-warning is-dismissible"><p>' . esc_html( (string) $msg ) . '</p></div>';
			}
		}
	}

	/**
	 * Resolve public preview URL for the current tab.
	 *
	 * @param string               $tab       Active tab.
	 * @param string               $subpage   Active subpage key.
	 * @param array<string, mixed> $page_defs Page definitions.
	 * @return string
	 */
	private static function get_view_page_url( string $tab, string $subpage, array $page_defs ): string {
		if ( 'pages' === $tab && isset( $page_defs[ $subpage ]['slug'] ) ) {
			return home_url( '/' . $page_defs[ $subpage ]['slug'] . '/' );
		}
		if ( 'contact' === $tab ) {
			return home_url( '/contact-us/' );
		}
		if ( 'study_tools' === $tab ) {
			return home_url( '/free-mock-tests/#cost-visa-calculator' );
		}
		return home_url( '/' );
	}
}
