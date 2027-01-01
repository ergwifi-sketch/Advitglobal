<?php
/**
 * Voucher inventory, student orders, and manual payment verification.
 *
 * @package Advit_EMS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Advit_Vouchers {

	public static function init(): void {
		add_action( 'admin_menu', array( __CLASS__, 'register_menu' ) );
		add_action( 'admin_post_advit_save_voucher', array( __CLASS__, 'handle_save_voucher' ) );
		add_action( 'admin_post_advit_submit_voucher_order', array( __CLASS__, 'handle_order' ) );
		add_action( 'admin_post_advit_review_voucher_order', array( __CLASS__, 'handle_review' ) );
	}

	public static function register_menu(): void {
		add_submenu_page(
			'advit-ems',
			__( 'Voucher Inventory & Sales', 'advit-ems' ),
			__( 'Vouchers & Sales', 'advit-ems' ),
			'advit_ems_access',
			'advit-vouchers',
			array( __CLASS__, 'render_admin_page' )
		);
	}

	public static function render_student_store(): void {
		if ( ! is_user_logged_in() ) {
			return;
		}
		global $wpdb;
		$user = wp_get_current_user();
		if ( ! in_array( 'advit_student', (array) $user->roles, true ) || 'approved' !== (string) get_user_meta( $user->ID, 'advit_portal_status', true ) ) {
			return;
		}
		$student = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT id, billing_mode, total_fee, total_paid FROM {$wpdb->prefix}advit_students WHERE user_id = %d AND archived = 0 LIMIT 1",
				$user->ID
			)
		);
		if ( ! $student || ( 'paid' === (string) $student->billing_mode && (float) $student->total_paid < (float) $student->total_fee ) ) {
			return;
		}
		$qr_settings = Advit_Student_Payments::get_settings_for_student();
		$vouchers = $wpdb->get_results( "SELECT id, title, description, price, stock FROM {$wpdb->prefix}advit_vouchers WHERE is_active = 1 AND stock > 0 ORDER BY title ASC" );
		$orders = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT o.*, v.title FROM {$wpdb->prefix}advit_voucher_orders o LEFT JOIN {$wpdb->prefix}advit_vouchers v ON v.id = o.voucher_id WHERE o.user_id = %d ORDER BY o.id DESC LIMIT 10",
				$user->ID
			)
		);
		$status = isset( $_GET['advit_voucher'] ) && is_string( $_GET['advit_voucher'] ) ? sanitize_key( wp_unslash( $_GET['advit_voucher'] ) ) : '';
		?>
		<div class="advit-portal-card advit-voucher-store" data-advit-collapsible>
			<h2><?php esc_html_e( 'Voucher store', 'advit-ems' ); ?></h2>
			<p><?php esc_html_e( 'Order available practice or service vouchers. Payment references are manually checked by ADVIT staff; codes are issued only after verification.', 'advit-ems' ); ?></p>
			<?php if ( 'submitted' === $status ) : ?><p class="advit-portal-notice" role="status"><?php esc_html_e( 'Your voucher order is awaiting payment verification.', 'advit-ems' ); ?></p><?php elseif ( 'error' === $status ) : ?><p class="advit-portal-error" role="alert"><?php esc_html_e( 'The voucher order could not be submitted. Check stock, amount, and transaction reference.', 'advit-ems' ); ?></p><?php endif; ?>
			<?php if ( empty( $qr_settings['enabled'] ) || empty( $qr_settings['show_voucher_qr'] ) || '' === $qr_settings['qr_image_url'] ) : ?>
				<p><?php esc_html_e( 'Voucher ordering is temporarily unavailable because QR payment instructions are not configured.', 'advit-ems' ); ?></p>
			<?php elseif ( empty( $vouchers ) ) : ?>
				<p><?php esc_html_e( 'No vouchers are currently in stock.', 'advit-ems' ); ?></p>
			<?php else : ?>
				<div class="advit-voucher-list">
					<?php foreach ( $vouchers as $voucher ) : ?>
						<article class="advit-portal-card advit-voucher-product">
							<h3><?php echo esc_html( $voucher->title ); ?></h3>
							<p><?php echo esc_html( $voucher->description ); ?></p>
							<p><strong><?php echo esc_html( 'NPR ' . number_format_i18n( (float) $voucher->price, 2 ) ); ?></strong> · <?php printf( esc_html__( '%d available', 'advit-ems' ), (int) $voucher->stock ); ?></p>
							<form class="advit-portal-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
								<?php wp_nonce_field( 'advit_submit_voucher_order' ); ?>
								<input type="hidden" name="action" value="advit_submit_voucher_order">
								<input type="hidden" name="voucher_id" value="<?php echo esc_attr( (string) $voucher->id ); ?>">
								<label><?php esc_html_e( 'Quantity', 'advit-ems' ); ?><input type="number" name="quantity" min="1" max="<?php echo esc_attr( (string) min( 10, (int) $voucher->stock ) ); ?>" value="1" required></label>
								<label><?php esc_html_e( 'QR transaction reference', 'advit-ems' ); ?><input name="transaction_reference" minlength="4" maxlength="120" autocomplete="off" required></label>
								<button class="advit-portal-button" type="submit"><?php esc_html_e( 'Submit voucher order', 'advit-ems' ); ?></button>
							</form>
						</article>
					<?php endforeach; ?>
				</div>
				<figure class="advit-student-payment-qr"><img src="<?php echo esc_url( $qr_settings['qr_image_url'] ); ?>" alt="<?php esc_attr_e( 'ADVIT payment QR code', 'advit-ems' ); ?>" loading="lazy"></figure>
				<?php if ( '' !== $qr_settings['account_name'] ) : ?><p><strong><?php esc_html_e( 'Payment account:', 'advit-ems' ); ?></strong> <?php echo esc_html( $qr_settings['account_name'] ); ?></p><?php endif; ?>
				<?php if ( '' !== $qr_settings['instructions'] ) : ?><p><?php echo nl2br( esc_html( $qr_settings['instructions'] ) ); ?></p><?php endif; ?>
			<?php endif; ?>
			<?php if ( ! empty( $orders ) ) : ?>
				<h3><?php esc_html_e( 'My voucher orders', 'advit-ems' ); ?></h3>
				<div class="advit-portal-table-wrap"><table class="advit-portal-table"><thead><tr><th><?php esc_html_e( 'Voucher', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Qty', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Status', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Issued codes', 'advit-ems' ); ?></th></tr></thead><tbody>
					<?php foreach ( $orders as $order ) : ?>
						<?php $codes = json_decode( (string) $order->issued_codes, true ); ?>
						<tr><td><?php echo esc_html( (string) $order->title ); ?></td><td><?php echo esc_html( (string) $order->quantity ); ?></td><td><?php echo Advit_Admin::status_badge( (string) $order->status ); ?></td><td><?php echo esc_html( is_array( $codes ) ? implode( ', ', $codes ) : '' ); ?></td></tr>
					<?php endforeach; ?>
				</tbody></table></div>
			<?php endif; ?>
		</div>
		<?php
	}

	public static function render_admin_page(): void {
		if ( ! self::can_manage() ) {
			wp_die( esc_html__( 'Forbidden', 'advit-ems' ), '', array( 'response' => 403 ) );
		}
		global $wpdb;
		$products = $wpdb->get_results( "SELECT * FROM {$wpdb->prefix}advit_vouchers ORDER BY id DESC LIMIT 200" );
		$orders = $wpdb->get_results(
			"SELECT o.*, v.title, s.full_name, s.student_code FROM {$wpdb->prefix}advit_voucher_orders o LEFT JOIN {$wpdb->prefix}advit_vouchers v ON v.id = o.voucher_id LEFT JOIN {$wpdb->prefix}advit_students s ON s.id = o.student_id ORDER BY o.submitted_at DESC LIMIT 100"
		);
		?>
		<div class="wrap advit-ems-wrap">
			<h1><?php esc_html_e( 'Voucher Inventory & Sales', 'advit-ems' ); ?></h1>
			<h2><?php esc_html_e( 'Add voucher product', 'advit-ems' ); ?></h2>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="advit-ems-card">
				<?php wp_nonce_field( 'advit_save_voucher' ); ?>
				<input type="hidden" name="action" value="advit_save_voucher">
				<input type="hidden" name="voucher_id" value="0">
				<p><label><?php esc_html_e( 'Voucher title', 'advit-ems' ); ?><br><input name="title" type="text" class="regular-text" maxlength="160" required></label></p>
				<p><label><?php esc_html_e( 'Description', 'advit-ems' ); ?><br><textarea name="description" class="large-text" rows="2" maxlength="800"></textarea></label></p>
				<p><label><?php esc_html_e( 'Price (NPR)', 'advit-ems' ); ?> <input name="price" type="number" min="0.01" step="0.01" required></label>
				<label><?php esc_html_e( 'Initial stock', 'advit-ems' ); ?> <input name="stock" type="number" min="0" step="1" value="0" required></label></p>
				<p><label><input name="is_active" type="checkbox" value="1" checked> <?php esc_html_e( 'Available for students', 'advit-ems' ); ?></label></p>
				<?php submit_button( __( 'Create Voucher', 'advit-ems' ) ); ?>
			</form>
			<h2><?php esc_html_e( 'Voucher inventory', 'advit-ems' ); ?></h2>
			<?php if ( empty( $products ) ) : ?><p><?php esc_html_e( 'No voucher products have been created.', 'advit-ems' ); ?></p><?php else : ?>
				<?php foreach ( $products as $product ) : ?>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="advit-ems-card" style="margin-bottom:12px">
						<?php wp_nonce_field( 'advit_save_voucher' ); ?>
						<input type="hidden" name="action" value="advit_save_voucher">
						<input type="hidden" name="voucher_id" value="<?php echo esc_attr( (string) $product->id ); ?>">
						<p><label><?php esc_html_e( 'Title', 'advit-ems' ); ?> <input name="title" type="text" maxlength="160" value="<?php echo esc_attr( $product->title ); ?>" required></label>
						<label><?php esc_html_e( 'Price (NPR)', 'advit-ems' ); ?> <input name="price" type="number" min="0.01" step="0.01" value="<?php echo esc_attr( (string) $product->price ); ?>" required></label>
						<label><?php esc_html_e( 'Stock', 'advit-ems' ); ?> <input name="stock" type="number" min="0" step="1" value="<?php echo esc_attr( (string) $product->stock ); ?>" required></label>
						<label><input name="is_active" type="checkbox" value="1" <?php checked( (int) $product->is_active ); ?>> <?php esc_html_e( 'Active', 'advit-ems' ); ?></label></p>
						<p><label><?php esc_html_e( 'Description', 'advit-ems' ); ?><br><textarea name="description" rows="2" maxlength="800"><?php echo esc_textarea( $product->description ); ?></textarea></label></p>
						<?php submit_button( __( 'Save Voucher', 'advit-ems' ), 'secondary', 'submit', false ); ?>
					</form>
				<?php endforeach; ?>
			<?php endif; ?>
			<h2><?php esc_html_e( 'Recent voucher orders', 'advit-ems' ); ?></h2>
			<p><?php esc_html_e( 'Check each transaction in the payment account before issuing codes. Enter one unique voucher code per ordered unit.', 'advit-ems' ); ?></p>
			<?php if ( empty( $orders ) ) : ?><p><?php esc_html_e( 'No voucher orders have been submitted.', 'advit-ems' ); ?></p><?php else : ?>
				<table class="wp-list-table widefat fixed striped"><thead><tr><th><?php esc_html_e( 'Student', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Product', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Qty / Total', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Payment reference', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Status', 'advit-ems' ); ?></th><th><?php esc_html_e( 'Issue / Reject', 'advit-ems' ); ?></th></tr></thead><tbody>
					<?php foreach ( $orders as $order ) : ?>
						<tr>
							<td><?php echo esc_html( $order->student_code . ' — ' . $order->full_name ); ?></td>
							<td><?php echo esc_html( (string) $order->title ); ?></td>
							<td><?php echo esc_html( (string) $order->quantity . ' / NPR ' . number_format_i18n( (float) $order->total_amount, 2 ) ); ?></td>
							<td><code><?php echo esc_html( $order->transaction_reference ); ?></code></td>
							<td>
								<?php echo Advit_Admin::status_badge( (string) $order->status ); ?>
							</td>
							<td>
								<?php if ( 'pending' === (string) $order->status ) : ?>
								<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-bottom:8px">
									<?php wp_nonce_field( 'advit_review_voucher_order_' . (int) $order->id ); ?>
									<input type="hidden" name="action" value="advit_review_voucher_order"><input type="hidden" name="order_id" value="<?php echo esc_attr( (string) $order->id ); ?>"><input type="hidden" name="decision" value="issue">
									<label><?php esc_html_e( 'Codes (one per line)', 'advit-ems' ); ?><textarea name="codes" rows="3" required></textarea></label>
									<button type="submit" class="button button-primary"><?php esc_html_e( 'Verify & issue', 'advit-ems' ); ?></button>
								</form>
								<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
									<?php wp_nonce_field( 'advit_review_voucher_order_' . (int) $order->id ); ?>
									<input type="hidden" name="action" value="advit_review_voucher_order"><input type="hidden" name="order_id" value="<?php echo esc_attr( (string) $order->id ); ?>"><input type="hidden" name="decision" value="reject">
									<button type="submit" class="button"><?php esc_html_e( 'Reject order', 'advit-ems' ); ?></button>
								</form>
								<?php else : ?>
									&mdash;
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody></table>
			<?php endif; ?>
		</div>
		<?php
	}

	public static function handle_save_voucher(): void {
		if ( ! self::can_manage() ) {
			wp_die( esc_html__( 'Forbidden', 'advit-ems' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'advit_save_voucher' );
		$id = absint( $_POST['voucher_id'] ?? 0 );
		$title = self::post_string( 'title' );
		$description = sanitize_textarea_field( self::post_string( 'description' ) );
		$price_raw = self::post_string( 'price' );
		$stock_raw = self::post_string( 'stock' );
		$price = is_numeric( $price_raw ) ? round( (float) $price_raw, 2 ) : 0.0;
		$stock = ctype_digit( $stock_raw ) ? (int) $stock_raw : -1;
		if ( '' === $title || strlen( $title ) > 160 || strlen( $description ) > 800 || $price <= 0 || $stock < 0 ) {
			wp_die( esc_html__( 'Enter a title, positive price, and valid stock quantity.', 'advit-ems' ), '', array( 'response' => 400 ) );
		}
		global $wpdb;
		$data = array(
			'title' => $title,
			'description' => $description,
			'price' => $price,
			'stock' => $stock,
			'is_active' => isset( $_POST['is_active'] ) ? 1 : 0,
			'updated_at' => current_time( 'mysql' ),
		);
		if ( $id > 0 ) {
			$result = $wpdb->update( $wpdb->prefix . 'advit_vouchers', $data, array( 'id' => $id ), array( '%s', '%s', '%f', '%d', '%d', '%s' ), array( '%d' ) );
		} else {
			$data['created_by'] = get_current_user_id();
			$data['created_at'] = current_time( 'mysql' );
			$result = $wpdb->insert( $wpdb->prefix . 'advit_vouchers', $data, array( '%s', '%s', '%f', '%d', '%d', '%s', '%d', '%s' ) );
		}
		if ( false === $result ) {
			error_log( 'ADVIT voucher product could not be saved: ' . $wpdb->last_error );
			wp_die( esc_html__( 'The voucher product could not be saved. Check the form and retry.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		wp_safe_redirect( admin_url( 'admin.php?page=advit-vouchers' ) );
		exit;
	}

	public static function handle_order(): void {
		if ( ! is_user_logged_in() ) {
			wp_die( esc_html__( 'Sign in before placing a voucher order.', 'advit-ems' ), '', array( 'response' => 401 ) );
		}
		check_admin_referer( 'advit_submit_voucher_order' );
		$user = wp_get_current_user();
		if ( ! in_array( 'advit_student', (array) $user->roles, true ) || 'approved' !== (string) get_user_meta( $user->ID, 'advit_portal_status', true ) || '1' !== (string) get_user_meta( $user->ID, 'advit_email_verified', true ) ) {
			wp_die( esc_html__( 'Only approved, verified students may order vouchers.', 'advit-ems' ), '', array( 'response' => 403 ) );
		}
		$qr_settings = Advit_Student_Payments::get_settings_for_student();
		if ( empty( $qr_settings['enabled'] ) || empty( $qr_settings['show_voucher_qr'] ) || '' === $qr_settings['qr_image_url'] ) {
			wp_die( esc_html__( 'Voucher payments are not currently enabled.', 'advit-ems' ), '', array( 'response' => 409 ) );
		}
		$voucher_id = absint( $_POST['voucher_id'] ?? 0 );
		$quantity_raw = self::post_string( 'quantity' );
		$quantity = ctype_digit( $quantity_raw ) ? (int) $quantity_raw : 0;
		$reference = self::post_string( 'transaction_reference' );
		if ( $voucher_id <= 0 || $quantity < 1 || $quantity > 10 || strlen( $reference ) < 4 || strlen( $reference ) > 120 ) {
			self::redirect_student( 'error' );
		}
		global $wpdb;
		$student = $wpdb->get_row( $wpdb->prepare( "SELECT id, billing_mode, total_fee, total_paid FROM {$wpdb->prefix}advit_students WHERE user_id = %d AND archived = 0 LIMIT 1", $user->ID ) );
		if ( ! $student || ( 'paid' === (string) $student->billing_mode && (float) $student->total_paid < (float) $student->total_fee ) ) {
			wp_die( esc_html__( 'Voucher ordering is available after your course payment is complete.', 'advit-ems' ), '', array( 'response' => 403 ) );
		}
		$voucher = $wpdb->get_row( $wpdb->prepare( "SELECT id, price, stock FROM {$wpdb->prefix}advit_vouchers WHERE id = %d AND is_active = 1 LIMIT 1", $voucher_id ) );
		if ( ! $voucher || (int) $voucher->stock < $quantity ) {
			self::redirect_student( 'error' );
		}
		$duplicate = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}advit_voucher_orders WHERE transaction_reference = %s", $reference ) );
		if ( $duplicate > 0 ) {
			self::redirect_student( 'error' );
		}
		$total = round( (float) $voucher->price * $quantity, 2 );
		$inserted = $wpdb->insert(
			$wpdb->prefix . 'advit_voucher_orders',
			array(
				'voucher_id' => $voucher_id,
				'user_id' => (int) $user->ID,
				'student_id' => (int) $student->id,
				'quantity' => $quantity,
				'unit_price' => (float) $voucher->price,
				'total_amount' => $total,
				'transaction_reference' => $reference,
				'status' => 'pending',
				'issued_codes' => '',
				'submitted_at' => current_time( 'mysql' ),
			),
			array( '%d', '%d', '%d', '%d', '%f', '%f', '%s', '%s', '%s', '%s' )
		);
		if ( false === $inserted ) {
			error_log( 'ADVIT voucher order could not be saved: ' . $wpdb->last_error );
			self::redirect_student( 'error' );
		}
		advit_audit( 'voucher_order_submitted', 'vouchers', (int) $wpdb->insert_id, array( 'student_id' => (int) $student->id, 'amount' => $total ) );
		self::redirect_student( 'submitted' );
	}

	public static function handle_review(): void {
		if ( ! self::can_manage() ) {
			wp_die( esc_html__( 'Forbidden', 'advit-ems' ), '', array( 'response' => 403 ) );
		}
		$order_id = absint( $_POST['order_id'] ?? 0 );
		check_admin_referer( 'advit_review_voucher_order_' . $order_id );
		$decision = sanitize_key( self::post_string( 'decision' ) );
		if ( ! in_array( $decision, array( 'issue', 'reject' ), true ) ) {
			wp_die( esc_html__( 'Invalid voucher review action.', 'advit-ems' ), '', array( 'response' => 400 ) );
		}
		global $wpdb;
		$order = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}advit_voucher_orders WHERE id = %d AND status = 'pending' LIMIT 1", $order_id ) );
		if ( ! $order ) {
			wp_die( esc_html__( 'This voucher order is no longer pending review.', 'advit-ems' ), '', array( 'response' => 409 ) );
		}
		if ( 'reject' === $decision ) {
			$updated = $wpdb->update( $wpdb->prefix . 'advit_voucher_orders', array( 'status' => 'rejected', 'reviewed_by' => get_current_user_id(), 'reviewed_at' => current_time( 'mysql' ) ), array( 'id' => $order_id, 'status' => 'pending' ), array( '%s', '%d', '%s' ), array( '%d', '%s' ) );
			if ( 1 !== $updated ) {
				wp_die( esc_html__( 'The voucher order could not be rejected. Refresh and retry.', 'advit-ems' ), '', array( 'response' => 500 ) );
			}
			advit_audit( 'voucher_order_rejected', 'vouchers', $order_id );
			wp_safe_redirect( admin_url( 'admin.php?page=advit-vouchers' ) );
			exit;
		}
		$raw_codes = self::post_string( 'codes' );
		$codes = array_values( array_filter( array_map( static function ( string $code ): string { return sanitize_text_field( trim( $code ) ); }, preg_split( '/\r\n|\r|\n/', $raw_codes ) ?: array() ) ) );
		if ( count( $codes ) !== (int) $order->quantity || count( array_unique( $codes ) ) !== count( $codes ) ) {
			wp_die( esc_html__( 'Enter exactly one distinct voucher code for each unit in this order.', 'advit-ems' ), '', array( 'response' => 400 ) );
		}
		foreach ( $codes as $code ) {
			if ( strlen( $code ) > 120 ) {
				wp_die( esc_html__( 'Voucher codes must be 120 characters or fewer.', 'advit-ems' ), '', array( 'response' => 400 ) );
			}
		}
		if ( false === $wpdb->query( 'START TRANSACTION' ) ) {
			wp_die( esc_html__( 'The voucher issue transaction could not be started.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		$claimed = $wpdb->update( $wpdb->prefix . 'advit_voucher_orders', array( 'status' => 'processing' ), array( 'id' => $order_id, 'status' => 'pending' ), array( '%s' ), array( '%d', '%s' ) );
		if ( 1 !== $claimed ) {
			$wpdb->query( 'ROLLBACK' );
			wp_die( esc_html__( 'Another administrator has already reviewed this order.', 'advit-ems' ), '', array( 'response' => 409 ) );
		}
		$stock_updated = $wpdb->query(
			$wpdb->prepare(
				"UPDATE {$wpdb->prefix}advit_vouchers SET stock = stock - %d, updated_at = %s WHERE id = %d AND stock >= %d",
				(int) $order->quantity,
				current_time( 'mysql' ),
				(int) $order->voucher_id,
				(int) $order->quantity
			)
		);
		if ( 1 !== $stock_updated ) {
			$wpdb->query( 'ROLLBACK' );
			wp_die( esc_html__( 'There is not enough stock to issue this order. Restock the voucher or reject the order.', 'advit-ems' ), '', array( 'response' => 409 ) );
		}
		$codes_table = $wpdb->prefix . 'advit_voucher_issued_codes';
		foreach ( $codes as $code ) {
			$inserted = $wpdb->insert( $codes_table, array( 'order_id' => $order_id, 'code' => $code, 'created_at' => current_time( 'mysql' ) ), array( '%d', '%s', '%s' ) );
			if ( false === $inserted ) {
				$wpdb->query( 'ROLLBACK' );
				wp_die( esc_html__( 'A voucher code is already assigned or could not be saved. Check the codes and retry.', 'advit-ems' ), '', array( 'response' => 409 ) );
			}
		}
		$updated = $wpdb->update(
			$wpdb->prefix . 'advit_voucher_orders',
			array( 'status' => 'issued', 'issued_codes' => wp_json_encode( $codes ), 'reviewed_by' => get_current_user_id(), 'reviewed_at' => current_time( 'mysql' ) ),
			array( 'id' => $order_id, 'status' => 'processing' ),
			array( '%s', '%s', '%d', '%s' ),
			array( '%d', '%s' )
		);
		if ( 1 !== $updated ) {
			$wpdb->query( 'ROLLBACK' );
			wp_die( esc_html__( 'Voucher codes were not issued because the order could not be finalized.', 'advit-ems' ), '', array( 'response' => 500 ) );
		}
		$wpdb->query( 'COMMIT' );
		advit_audit( 'voucher_order_issued', 'vouchers', $order_id, array( 'quantity' => (int) $order->quantity ) );
		$user = get_user_by( 'id', (int) $order->user_id );
		if ( $user && is_email( $user->user_email ) && ! wp_mail( $user->user_email, __( 'Your ADVIT voucher codes', 'advit-ems' ), implode( "\n", $codes ) ) ) {
			error_log( 'ADVIT voucher issue email could not be sent for order ID ' . $order_id );
		}
		wp_safe_redirect( admin_url( 'admin.php?page=advit-vouchers' ) );
		exit;
	}

	private static function can_manage(): bool {
		return current_user_can( 'manage_options' ) || advit_user_can( 'payments', 'add' );
	}

	private static function post_string( string $key ): string {
		$value = $_POST[ $key ] ?? '';
		return is_string( $value ) ? sanitize_text_field( wp_unslash( $value ) ) : '';
	}

	private static function redirect_student( string $status ): void {
		$page = get_page_by_path( 'student-dashboard' );
		wp_safe_redirect( add_query_arg( 'advit_voucher', $status, $page ? get_permalink( $page ) : home_url( '/' ) ) );
		exit;
	}
}
