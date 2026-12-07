<?php
/**
 * Global dashboard notification sound settings.
 *
 * @package Advit_EMS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Advit_Notification_Sounds {

	private const OPTION_NAME = 'advit_notification_sound_settings';
	private const PAGE_SLUG = 'advit-ems-notification-sounds';

	public static function init(): void {
		add_action( 'admin_menu', array( __CLASS__, 'register_menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
		add_action( 'admin_post_advit_save_notification_sound', array( __CLASS__, 'save_settings' ) );
	}

	public static function register_menu(): void {
		add_submenu_page(
			'advit-ems',
			__( 'Notification Sound', 'advit-ems' ),
			__( 'Notification Sound', 'advit-ems' ),
			'advit_ems_access',
			self::PAGE_SLUG,
			array( __CLASS__, 'render_page' )
		);
	}

	public static function enqueue_assets( string $hook ): void {
		$page = isset( $_GET['page'] ) && is_string( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		if ( self::PAGE_SLUG !== $page || ! self::can_manage() ) {
			return;
		}

		wp_enqueue_media();
		wp_enqueue_script( 'advit-notification-sounds', ADVIT_EMS_URL . 'assets/notification-sounds.js', array(), ADVIT_EMS_VERSION, true );
		wp_enqueue_script(
			'advit-notification-sounds-admin',
			ADVIT_EMS_URL . 'includes/admin/assets/notification-sounds-admin.js',
			array( 'advit-notification-sounds' ),
			ADVIT_EMS_VERSION,
			true
		);
		wp_localize_script(
			'advit-notification-sounds-admin',
			'advitNotificationSoundAdmin',
			array(
				'mediaTitle' => __( 'Choose or upload a notification sound', 'advit-ems' ),
				'mediaButton' => __( 'Use this sound', 'advit-ems' ),
				'invalidAudio' => __( 'Please choose an audio file.', 'advit-ems' ),
				'noneSelected' => __( 'No custom sound selected', 'advit-ems' ),
			)
		);
	}

	public static function render_page(): void {
		if ( ! self::can_manage() ) {
			wp_die( esc_html__( 'You are not allowed to manage notification sounds.', 'advit-ems' ), '', array( 'response' => 403 ) );
		}

		$settings = self::get_settings();
		$presets = self::presets();
		$notice = isset( $_GET['sound_notice'] ) && is_string( $_GET['sound_notice'] ) ? sanitize_key( wp_unslash( $_GET['sound_notice'] ) ) : '';
		$audio_url = $settings['custom_audio_url'];
		$audio_name = $audio_url ? basename( (string) wp_parse_url( $audio_url, PHP_URL_PATH ) ) : '';
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Dashboard Notification Sound', 'advit-ems' ); ?></h1>
			<p><?php esc_html_e( 'Control the sound played for incoming dashboard messages and browser push alerts while the dashboard is open. These settings apply to all users.', 'advit-ems' ); ?></p>
			<?php if ( 'saved' === $notice ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Notification sound settings saved.', 'advit-ems' ); ?></p></div>
			<?php elseif ( 'invalid_audio' === $notice ) : ?>
				<div class="notice notice-error is-dismissible"><p><?php esc_html_e( 'The selected media item is not a valid audio file. Settings were not changed.', 'advit-ems' ); ?></p></div>
			<?php elseif ( 'invalid_preset' === $notice ) : ?>
				<div class="notice notice-error is-dismissible"><p><?php esc_html_e( 'The selected sound is not available. Settings were not changed.', 'advit-ems' ); ?></p></div>
			<?php endif; ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php wp_nonce_field( 'advit_save_notification_sound' ); ?>
				<input type="hidden" name="action" value="advit_save_notification_sound">
				<table class="form-table" role="presentation">
					<tbody>
						<tr>
							<th scope="row"><?php esc_html_e( 'Notification sound', 'advit-ems' ); ?></th>
							<td>
								<label for="advit-notification-sound-enabled">
									<input type="checkbox" id="advit-notification-sound-enabled" name="enabled" value="1" <?php checked( $settings['enabled'] ); ?>>
									<?php esc_html_e( 'Play a sound for new messages and browser push alerts while the dashboard is open', 'advit-ems' ); ?>
								</label>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="advit-notification-sound-preset"><?php esc_html_e( 'Built-in sound', 'advit-ems' ); ?></label></th>
							<td>
								<select id="advit-notification-sound-preset" name="preset">
									<?php foreach ( $presets as $preset => $label ) : ?>
										<option value="<?php echo esc_attr( $preset ); ?>" <?php selected( $settings['preset'], $preset ); ?>><?php echo esc_html( $label ); ?></option>
									<?php endforeach; ?>
								</select>
								<p class="description"><?php esc_html_e( 'Choose one of four short built-in tones. A custom audio file, if selected below, takes priority.', 'advit-ems' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Custom sound', 'advit-ems' ); ?></th>
							<td>
								<input type="hidden" id="advit-notification-sound-audio-id" name="custom_audio_id" value="<?php echo esc_attr( (string) $settings['custom_audio_id'] ); ?>" data-audio-url="<?php echo esc_attr( $audio_url ); ?>">
								<button type="button" class="button" data-advit-sound-picker><?php esc_html_e( 'Choose or upload audio', 'advit-ems' ); ?></button>
								<button type="button" class="button" data-advit-sound-remove <?php echo $audio_url ? '' : 'hidden'; ?>><?php esc_html_e( 'Remove custom sound', 'advit-ems' ); ?></button>
								<p data-advit-sound-file-name><?php echo esc_html( $audio_name ?: __( 'No custom sound selected', 'advit-ems' ) ); ?></p>
								<audio controls preload="none" data-advit-sound-preview-audio <?php echo $audio_url ? '' : 'hidden'; ?> <?php if ( $audio_url ) : ?>src="<?php echo esc_url( $audio_url ); ?>"<?php endif; ?>></audio>
								<p class="description"><?php esc_html_e( 'Use the media window to upload or select an MP3, WAV, OGG, or other supported audio file.', 'advit-ems' ); ?></p>
							</td>
						</tr>
					</tbody>
				</table>
				<p>
					<button type="button" class="button" data-advit-sound-preview><?php esc_html_e( 'Preview selected sound', 'advit-ems' ); ?></button>
					<button type="submit" class="button button-primary"><?php esc_html_e( 'Save sound settings', 'advit-ems' ); ?></button>
				</p>
				<p role="status" aria-live="polite" data-advit-sound-status><?php esc_html_e( 'Your browser may require one click on the dashboard before it allows sound playback.', 'advit-ems' ); ?></p>
			</form>
		</div>
		<?php
	}

	public static function save_settings(): void {
		if ( ! self::can_manage() ) {
			wp_die( esc_html__( 'You are not allowed to manage notification sounds.', 'advit-ems' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'advit_save_notification_sound' );

		$preset = isset( $_POST['preset'] ) && is_string( $_POST['preset'] ) ? sanitize_key( wp_unslash( $_POST['preset'] ) ) : '';
		$presets = self::presets();
		if ( ! isset( $presets[ $preset ] ) ) {
			self::redirect_with_notice( 'invalid_preset' );
		}

		$audio_id_value = $_POST['custom_audio_id'] ?? '0';
		if ( ! is_string( $audio_id_value ) ) {
			self::redirect_with_notice( 'invalid_audio' );
		}
		$audio_id = absint( wp_unslash( $audio_id_value ) );
		if ( $audio_id && ! self::is_audio_attachment( $audio_id ) ) {
			self::redirect_with_notice( 'invalid_audio' );
		}

		$enabled = isset( $_POST['enabled'] ) && is_string( $_POST['enabled'] ) ? '1' === wp_unslash( $_POST['enabled'] ) : false;
		update_option(
			self::OPTION_NAME,
			array(
				'enabled' => $enabled ? 1 : 0,
				'preset' => $preset,
				'custom_audio_id' => $audio_id,
			),
			false
		);
		self::redirect_with_notice( 'saved' );
	}

	public static function frontend_config(): array {
		$settings = self::get_settings();
		return array(
			'enabled' => $settings['enabled'],
			'preset' => $settings['preset'],
			'customUrl' => $settings['custom_audio_url'],
		);
	}

	private static function get_settings(): array {
		$stored = get_option( self::OPTION_NAME, array() );
		$stored = is_array( $stored ) ? $stored : array();
		$preset = isset( $stored['preset'] ) && is_string( $stored['preset'] ) ? sanitize_key( $stored['preset'] ) : 'chime';
		if ( ! isset( self::presets()[ $preset ] ) ) {
			$preset = 'chime';
		}

		$audio_id = isset( $stored['custom_audio_id'] ) ? absint( $stored['custom_audio_id'] ) : 0;
		$audio_url = '';
		if ( $audio_id && self::is_audio_attachment( $audio_id ) ) {
			$url = wp_get_attachment_url( $audio_id );
			$audio_url = is_string( $url ) ? $url : '';
		} else {
			$audio_id = 0;
		}

		return array(
			'enabled' => array_key_exists( 'enabled', $stored ) ? (bool) $stored['enabled'] : true,
			'preset' => $preset,
			'custom_audio_id' => $audio_id,
			'custom_audio_url' => $audio_url,
		);
	}

	private static function presets(): array {
		return array(
			'chime' => __( 'Gentle chime', 'advit-ems' ),
			'bell' => __( 'Classic bell', 'advit-ems' ),
			'pop' => __( 'Soft pop', 'advit-ems' ),
			'digital' => __( 'Digital double tone', 'advit-ems' ),
		);
	}

	private static function is_audio_attachment( int $attachment_id ): bool {
		$attachment = get_post( $attachment_id );
		if ( ! $attachment || 'attachment' !== $attachment->post_type ) {
			return false;
		}
		$mime_type = get_post_mime_type( $attachment_id );
		return is_string( $mime_type ) && str_starts_with( $mime_type, 'audio/' );
	}

	private static function can_manage(): bool {
		return current_user_can( 'advit_ems_access' ) || current_user_can( 'manage_options' );
	}

	private static function redirect_with_notice( string $notice ): void {
		wp_safe_redirect( add_query_arg( 'sound_notice', $notice, admin_url( 'admin.php?page=' . self::PAGE_SLUG ) ) );
		exit;
	}
}
