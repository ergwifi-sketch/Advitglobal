<?php
/**
 * Opt-in browser push notifications for staff calendar events.
 *
 * @package Advit_EMS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Advit_Push_Notifications {

	private const VAPID_OPTION = 'advit_staff_push_vapid_keys';
	private const STAFF_ROLES = array(
		'advit_staff_admin',
		'advit_teacher',
		'advit_admin',
		'advit_finance_admin',
		'advit_receptionist',
	);

	public static function init(): void {
		add_action( 'wp_ajax_advit_staff_push_subscribe', array( __CLASS__, 'handle_subscribe' ) );
		add_action( 'wp_ajax_advit_staff_push_unsubscribe', array( __CLASS__, 'handle_unsubscribe' ) );
		add_action( 'template_redirect', array( __CLASS__, 'serve_service_worker' ), 0 );
	}

	public static function frontend_config(): ?array {
		$user = wp_get_current_user();
		if ( ! self::is_staff_user( $user ) ) {
			return null;
		}

		$keys = self::vapid_keys();
		$ready = self::push_runtime_available() && ! empty( $keys['publicKey'] );
		return array(
			'ready' => $ready,
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce' => wp_create_nonce( 'advit_staff_push' ),
			'publicKey' => $ready ? $keys['publicKey'] : '',
			'serviceWorkerUrl' => self::service_worker_url(),
			'strings' => array(
				'insecure' => __( 'Browser alerts require a secure HTTPS website.', 'advit-ems' ),
				'unavailable' => __( 'Browser alerts need the Web Push dependency and PHP cURL, OpenSSL, and mbstring extensions.', 'advit-ems' ),
				'permission' => __( 'Allow browser notifications when prompted to enable alerts on this device.', 'advit-ems' ),
				'denied' => __( 'Notifications are blocked for this website. Allow them in your browser site settings, then try again.', 'advit-ems' ),
				'enabled' => __( 'Browser notifications are enabled on this device. Sound plays when the dashboard is open and your browser allows it.', 'advit-ems' ),
				'disabled' => __( 'Browser notifications are disabled on this device.', 'advit-ems' ),
				'failed' => __( 'Browser notification setup failed. Please try again or contact the site administrator.', 'advit-ems' ),
				'notSubscribed' => __( 'Browser notifications are not enabled on this device.', 'advit-ems' ),
			),
		);
	}

	public static function serve_service_worker(): void {
		$request = $_GET['advit_staff_service_worker'] ?? '';
		if ( ! is_string( $request ) || '1' !== $request ) {
			return;
		}
		if ( 'https' !== strtolower( (string) wp_parse_url( home_url( '/' ), PHP_URL_SCHEME ) ) ) {
			status_header( 403 );
			exit;
		}

		$worker_file = ADVIT_EMS_DIR . 'service-worker.js';
		$worker = is_readable( $worker_file ) ? file_get_contents( $worker_file ) : false;
		if ( false === $worker ) {
			error_log( 'ADVIT staff service worker file could not be read.' );
			status_header( 500 );
			exit;
		}

		nocache_headers();
		header( 'Content-Type: application/javascript; charset=utf-8' );
		header( 'X-Content-Type-Options: nosniff' );
		header( 'Service-Worker-Allowed: ' . self::service_worker_scope_path() );
		echo $worker;
		exit;
	}

	public static function render_controls(): void {
		$ready = self::push_runtime_available() && ! empty( self::vapid_keys()['publicKey'] );
		?>
		<div class="advit-staff-push-controls" data-advit-staff-push>
			<p><?php esc_html_e( 'Enable browser notifications on this device for staff calendar updates. Each device needs permission. When the dashboard is open, a short sound may play if your browser permits it.', 'advit-ems' ); ?></p>
			<?php if ( ! $ready ) : ?>
				<p class="advit-staff-calendar-notice is-warning" role="status"><?php esc_html_e( 'Browser alerts require HTTPS plus PHP cURL, OpenSSL, and mbstring. Email notifications remain available.', 'advit-ems' ); ?></p>
			<?php endif; ?>
			<div class="advit-staff-push-actions">
				<button class="advit-portal-button" type="button" data-advit-staff-push-enable <?php disabled( ! $ready ); ?>><?php esc_html_e( 'Enable browser notifications and sound', 'advit-ems' ); ?></button>
				<button class="advit-portal-button advit-staff-push-disable" type="button" data-advit-staff-push-disable hidden><?php esc_html_e( 'Turn off browser notifications', 'advit-ems' ); ?></button>
			</div>
			<p class="advit-staff-push-status" data-advit-staff-push-status aria-live="polite"></p>
		</div>
		<?php
	}

	public static function handle_subscribe(): void {
		self::require_staff_ajax();
		if ( ! self::push_runtime_available() || empty( self::vapid_keys()['publicKey'] ) ) {
			wp_send_json_error( array( 'message' => __( 'Browser push is unavailable. Check HTTPS and the PHP push extensions.', 'advit-ems' ) ), 503 );
		}

		$serialized = isset( $_POST['subscription'] ) && is_string( $_POST['subscription'] ) ? wp_unslash( $_POST['subscription'] ) : '';
		$subscription = json_decode( $serialized, true );
		if ( ! is_array( $subscription ) || JSON_ERROR_NONE !== json_last_error() ) {
			wp_send_json_error( array( 'message' => __( 'The browser subscription data is invalid.', 'advit-ems' ) ), 400 );
		}

		$endpoint = isset( $subscription['endpoint'] ) && is_string( $subscription['endpoint'] ) ? $subscription['endpoint'] : '';
		$parsed_endpoint = wp_parse_url( $endpoint );
		$keys = isset( $subscription['keys'] ) && is_array( $subscription['keys'] ) ? $subscription['keys'] : array();
		$p256dh = isset( $keys['p256dh'] ) && is_string( $keys['p256dh'] ) ? $keys['p256dh'] : '';
		$auth = isset( $keys['auth'] ) && is_string( $keys['auth'] ) ? $keys['auth'] : '';
		if (
			strlen( $endpoint ) > 2048
			|| empty( $parsed_endpoint['host'] )
			|| 'https' !== strtolower( (string) ( $parsed_endpoint['scheme'] ?? '' ) )
			|| false === wp_http_validate_url( $endpoint )
			|| ! preg_match( '/^[A-Za-z0-9_=-]{20,255}$/D', $p256dh )
			|| ! preg_match( '/^[A-Za-z0-9_=-]{16,255}$/D', $auth )
		) {
			wp_send_json_error( array( 'message' => __( 'The browser returned an invalid push subscription.', 'advit-ems' ) ), 400 );
		}

		global $wpdb;
		$now = current_time( 'mysql' );
		$saved = $wpdb->replace(
			$wpdb->prefix . 'advit_staff_push_subscriptions',
			array(
				'user_id' => get_current_user_id(),
				'endpoint_hash' => hash( 'sha256', $endpoint ),
				'endpoint' => $endpoint,
				'p256dh' => $p256dh,
				'auth' => $auth,
				'created_at' => $now,
				'updated_at' => $now,
			),
			array( '%d', '%s', '%s', '%s', '%s', '%s', '%s' )
		);
		if ( false === $saved ) {
			wp_send_json_error( array( 'message' => __( 'The browser subscription could not be saved.', 'advit-ems' ) ), 500 );
		}

		wp_send_json_success( array( 'message' => __( 'Browser notifications are enabled on this device.', 'advit-ems' ) ) );
	}

	public static function handle_unsubscribe(): void {
		self::require_staff_ajax();
		$endpoint = isset( $_POST['endpoint'] ) && is_string( $_POST['endpoint'] ) ? esc_url_raw( wp_unslash( $_POST['endpoint'] ) ) : '';
		if ( '' === $endpoint || 'https' !== strtolower( (string) wp_parse_url( $endpoint, PHP_URL_SCHEME ) ) ) {
			wp_send_json_error( array( 'message' => __( 'The browser subscription endpoint is invalid.', 'advit-ems' ) ), 400 );
		}

		global $wpdb;
		$deleted = $wpdb->delete(
			$wpdb->prefix . 'advit_staff_push_subscriptions',
			array(
				'user_id' => get_current_user_id(),
				'endpoint_hash' => hash( 'sha256', $endpoint ),
			),
			array( '%d', '%s' )
		);
		if ( false === $deleted ) {
			wp_send_json_error( array( 'message' => __( 'The browser subscription could not be removed.', 'advit-ems' ) ), 500 );
		}

		wp_send_json_success( array( 'message' => __( 'Browser notifications are disabled on this device.', 'advit-ems' ) ) );
	}

	public static function send_to_staff( array $staff_ids, int $event_id, string $event_type, bool $is_reminder = false ): void {
		if ( empty( $staff_ids ) || ! self::push_runtime_available() ) {
			return;
		}

		$keys = self::vapid_keys();
		if ( empty( $keys['publicKey'] ) || empty( $keys['privateKey'] ) || empty( $keys['subject'] ) ) {
			return;
		}

		$user_ids = array_values( array_unique( array_filter( array_map( 'absint', $staff_ids ) ) ) );
		if ( empty( $user_ids ) ) {
			return;
		}

		global $wpdb;
		$placeholders = implode( ', ', array_fill( 0, count( $user_ids ), '%d' ) );
		$subscriptions = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT endpoint_hash, endpoint, p256dh, auth FROM {$wpdb->prefix}advit_staff_push_subscriptions WHERE user_id IN ({$placeholders})",
				$user_ids
			)
		);
		if ( empty( $subscriptions ) ) {
			return;
		}

		$event_label = array(
			'meeting' => __( 'meeting', 'advit-ems' ),
			'task' => __( 'task', 'advit-ems' ),
			'other' => __( 'calendar event', 'advit-ems' ),
		)[ $event_type ] ?? __( 'calendar event', 'advit-ems' );
		$payload = wp_json_encode(
			array(
				'title' => __( 'ADVIT Staff Schedule', 'advit-ems' ),
				'body' => $is_reminder
					? __( 'A scheduled staff event is coming up. Open your dashboard for details.', 'advit-ems' )
					: sprintf( __( 'A new %s was added to your staff calendar. Open your dashboard for details.', 'advit-ems' ), $event_label ),
				'url' => home_url( '/role-dashboard/#advit-staff-calendar' ),
				'tag' => 'advit-staff-' . $event_id . ( $is_reminder ? '-reminder' : '-new' ),
			)
		);
		if ( ! is_string( $payload ) ) {
			error_log( 'ADVIT staff push notification payload could not be encoded for event ID ' . $event_id );
			return;
		}

		try {
			$web_push = new \Minishlink\WebPush\WebPush(
				array(
					'VAPID' => array(
						'subject' => $keys['subject'],
						'publicKey' => $keys['publicKey'],
						'privateKey' => $keys['privateKey'],
					),
				),
				array(
					'TTL' => DAY_IN_SECONDS,
					'urgency' => 'normal',
				)
			);
			$web_push->setReuseVAPIDHeaders( true );
		} catch ( \ErrorException $error ) {
			error_log( 'ADVIT staff push could not initialize: ' . $error->getMessage() );
			return;
		}

		foreach ( $subscriptions as $stored_subscription ) {
			try {
				$subscription = \Minishlink\WebPush\Subscription::create(
					array(
						'endpoint' => $stored_subscription->endpoint,
						'keys' => array(
							'p256dh' => $stored_subscription->p256dh,
							'auth' => $stored_subscription->auth,
						),
					)
				);
				$report = $web_push->sendOneNotification( $subscription, $payload );
			} catch ( \ErrorException|\InvalidArgumentException|\Random\RandomException $error ) {
				error_log( 'ADVIT staff push delivery failed for event ID ' . $event_id . ': ' . $error->getMessage() );
				continue;
			}

			if ( $report->isSubscriptionExpired() ) {
				$wpdb->delete(
					$wpdb->prefix . 'advit_staff_push_subscriptions',
					array( 'endpoint_hash' => $stored_subscription->endpoint_hash ),
					array( '%s' )
				);
			} elseif ( ! $report->isSuccess() ) {
				error_log( 'ADVIT staff push delivery failed for event ID ' . $event_id . ': ' . $report->getReason() );
			}
		}
	}

	private static function require_staff_ajax(): void {
		$user = wp_get_current_user();
		if ( ! self::is_staff_user( $user ) ) {
			wp_send_json_error( array( 'message' => __( 'Only staff accounts can manage their browser notifications.', 'advit-ems' ) ), 403 );
		}
		check_ajax_referer( 'advit_staff_push', 'nonce' );
	}

	private static function is_staff_user( $user ): bool {
		return $user instanceof WP_User && (bool) array_intersect( self::STAFF_ROLES, (array) $user->roles );
	}

	private static function service_worker_url(): string {
		$page = get_page_by_path( 'role-dashboard' );
		$base_url = $page ? trailingslashit( (string) get_permalink( $page ) ) : home_url( '/' );
		return add_query_arg( 'advit_staff_service_worker', '1', $base_url );
	}

	private static function service_worker_scope_path(): string {
		$page = get_page_by_path( 'role-dashboard' );
		$base_url = $page ? trailingslashit( (string) get_permalink( $page ) ) : home_url( '/' );
		$path = (string) wp_parse_url( $base_url, PHP_URL_PATH );
		return trailingslashit( '/' . trim( $path, '/' ) );
	}

	private static function push_runtime_available(): bool {
		$scheme = (string) wp_parse_url( home_url( '/' ), PHP_URL_SCHEME );
		return 'https' === strtolower( $scheme )
			&& extension_loaded( 'curl' )
			&& extension_loaded( 'mbstring' )
			&& extension_loaded( 'openssl' )
			&& class_exists( \Minishlink\WebPush\WebPush::class )
			&& class_exists( \Minishlink\WebPush\Subscription::class )
			&& class_exists( \Minishlink\WebPush\VAPID::class );
	}

	private static function vapid_keys(): array {
		if ( ! self::push_runtime_available() ) {
			return array();
		}

		$keys = get_option( self::VAPID_OPTION, array() );
		if ( is_array( $keys ) && ! empty( $keys['publicKey'] ) && ! empty( $keys['privateKey'] ) && ! empty( $keys['subject'] ) ) {
			return $keys;
		}

		try {
			$keys = \Minishlink\WebPush\VAPID::createVapidKeys();
		} catch ( \ErrorException $error ) {
			error_log( 'ADVIT VAPID keys could not be created: ' . $error->getMessage() );
			return array();
		}

		$admin_email = sanitize_email( (string) get_option( 'admin_email' ) );
		$keys['subject'] = is_email( $admin_email ) ? 'mailto:' . $admin_email : home_url( '/' );
		update_option( self::VAPID_OPTION, $keys, false );
		return $keys;
	}
}
