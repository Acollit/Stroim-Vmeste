<?php

defined( 'ABSPATH' ) || exit;

const STARTER_ORDER_LEAD_OPTION = 'starter_order_lead_settings';

function starter_order_lead_settings(): array {
	$defaults = [
		'telegram_token' => '',
		'telegram_chat'  => '',
		'max_token'      => '',
		'max_chat'       => '',
		'max_user'       => '',
		'email'          => '',
	];

	$saved = get_option( STARTER_ORDER_LEAD_OPTION, [] );

	return array_merge( $defaults, is_array( $saved ) ? $saved : [] );
}

/* ------------------------------------------------------------------------- */
/* Настройки                                                                  */
/* ------------------------------------------------------------------------- */

add_action( 'admin_menu', function (): void {
	add_submenu_page(
		'woocommerce',
		'Уведомления о заказах',
		'Уведомления о заказах',
		'manage_woocommerce',
		'starter-order-lead',
		'starter_order_lead_render_settings'
	);
} );

function starter_order_lead_render_settings(): void {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		return;
	}

	$settings = starter_order_lead_settings();
	?>
	<div class="wrap">
		<h1>Уведомления о заказах</h1>

		<?php if ( isset( $_GET['saved'] ) ) : ?>
			<div class="notice notice-success is-dismissible"><p>Настройки сохранены.</p></div>
		<?php endif; ?>

		<p>Заказы оформляются обычным способом через WooCommerce. При создании заказа duplicate уведомление уходит в заполненные мессенджеры и на email.</p>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php wp_nonce_field( 'starter_order_lead_save' ); ?>
			<input type="hidden" name="action" value="starter_order_lead_save">

			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><span>Telegram: токен бота</span></th>
					<td>
						<input type="text" name="telegram_token" value="<?php echo esc_attr( $settings['telegram_token'] ); ?>" class="regular-text" autocomplete="off">
						<p class="description">Токен от @BotFather. Оставьте пустым, чтобы не отправлять в Telegram.</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><span>Telegram: chat_id</span></th>
					<td>
						<input type="text" name="telegram_chat" value="<?php echo esc_attr( $settings['telegram_chat'] ); ?>" class="regular-text" autocomplete="off">
						<p class="description">ID чата, куда бот отправит уведомление (можно получить у @userinfobot).</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><span>MAX: токен бота</span></th>
					<td>
						<input type="text" name="max_token" value="<?php echo esc_attr( $settings['max_token'] ); ?>" class="regular-text" autocomplete="off">
						<p class="description">Токен бота MAX. Оставьте пустым, чтобы не отправлять в MAX.</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><span>MAX: chat_id</span></th>
					<td>
						<input type="text" name="max_chat" value="<?php echo esc_attr( $settings['max_chat'] ); ?>" class="regular-text" autocomplete="off">
						<p class="description">ID группового чата или канала MAX.</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><span>MAX: user_id (личный диалог)</span></th>
					<td>
						<input type="text" name="max_user" value="<?php echo esc_attr( $settings['max_user'] ); ?>" class="regular-text" autocomplete="off">
						<p class="description">Если заявки должны приходить личным сообщением, укажите user_id. Поле chat_id можно оставить пустым.</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="starter_lead_email">Дублировать на email</label></th>
					<td>
						<input type="email" id="starter_lead_email" name="email" value="<?php echo esc_attr( $settings['email'] ); ?>" class="regular-text">
						<p class="description">Пусто — дублировать на <?php echo esc_html( get_option( 'admin_email' ) ); ?>. Укажите «-», чтобы не отправлять email.</p>
					</td>
				</tr>
			</table>

			<?php submit_button( 'Сохранить' ); ?>
		</form>
	</div>
	<?php
}

add_action( 'admin_post_starter_order_lead_save', function (): void {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		wp_die( 'Недостаточно прав.' );
	}

	check_admin_referer( 'starter_order_lead_save' );

	$settings = starter_order_lead_settings();

	foreach ( [ 'telegram_token', 'telegram_chat', 'max_token', 'max_chat', 'max_user', 'email' ] as $key ) {
		$settings[ $key ] = sanitize_text_field( wp_unslash( $_POST[ $key ] ?? '' ) );
	}

	update_option( STARTER_ORDER_LEAD_OPTION, $settings );

	wp_safe_redirect( add_query_arg( 'saved', '1', wp_get_referer() ?: admin_url( 'admin.php?page=starter-order-lead' ) ) );
	exit;
} );

/* ------------------------------------------------------------------------- */
/* Уведомление о заказе                                                       */
/* ------------------------------------------------------------------------- */

function starter_order_lead_plain_price( string $html ): string {
	$text = wp_strip_all_tags( $html );
	$text = html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	$text = str_replace( "\u{00A0}", ' ', $text );
	$text = preg_replace( '/\s+/u', ' ', $text );

	return trim( (string) $text );
}

function starter_order_lead_text( array $data ): string {
	$lines = [
		'Новый заказ с сайта №' . (int) ( $data['order_id'] ?? 0 ),
		'',
		'Имя: ' . ( $data['name'] ?? '—' ),
		'Телефон: ' . ( $data['phone'] ?? '—' ),
	];

	foreach ( [
		'email'    => 'Email',
		'company'  => 'Компания',
		'delivery' => 'Доставка',
		'address'  => 'Адрес',
		'comment'  => 'Комментарий',
	] as $key => $label ) {
		if ( '' !== (string) ( $data[ $key ] ?? '' ) ) {
			$lines[] = $label . ': ' . $data[ $key ];
		}
	}

	$lines[] = '';
	$lines[] = 'Товары:';

	foreach ( $data['items'] ?? [] as $item ) {
		$lines[] = sprintf(
			'• %s — %d шт. × %s = %s%s',
			$item['name'],
			$item['quantity'],
			$item['price'],
			$item['total'],
			$item['sku'] ? ' (арт. ' . $item['sku'] . ')' : ''
		);
	}

	$lines[] = '';
	$lines[] = 'Итого: ' . ( $data['total'] ?? '—' );

	return implode( "\n", $lines );
}

function starter_order_lead_send_telegram( string $token, string $chat, string $text ): bool {
	$url = 'https://api.telegram.org/bot' . rawurlencode( $token ) . '/sendMessage';

	$response = wp_safe_remote_post( $url, [
		'timeout' => 15,
		'body'    => [
			'chat_id' => $chat,
			'text'    => $text,
		],
	] );

	if ( is_wp_error( $response ) ) {
		error_log( 'starter order notify: Telegram error — ' . $response->get_error_message() );
		return false;
	}

	$code = (int) wp_remote_retrieve_response_code( $response );

	if ( $code < 200 || $code >= 300 ) {
		error_log( 'starter order notify: Telegram HTTP ' . $code . ' — ' . substr( (string) wp_remote_retrieve_body( $response ), 0, 500 ) );
		return false;
	}

	return true;
}

function starter_order_lead_send_max( string $token, string $chat, string $text, string $user = '' ): bool {
	// Актуальный API MAX: platform-api2.max.ru, токен в заголовке
	// Authorization, адресат — chat_id или user_id в query-параметре.
	$url = 'https://platform-api2.max.ru/messages';

	if ( '' !== $chat ) {
		$url = add_query_arg( 'chat_id', $chat, $url );
	} elseif ( '' !== $user ) {
		$url = add_query_arg( 'user_id', $user, $url );
	}

	$response = wp_safe_remote_post( $url, [
		'timeout' => 15,
		'headers' => [
			'Authorization'  => $token,
			'Content-Type'   => 'application/json',
		],
		'body'    => wp_json_encode( [
			'text'                 => $text,
			'disable_link_preview' => true,
		] ),
	] );

	if ( is_wp_error( $response ) ) {
		error_log( 'starter order notify: MAX error — ' . $response->get_error_message() );
		return false;
	}

	$code = (int) wp_remote_retrieve_response_code( $response );
	$body = (string) wp_remote_retrieve_body( $response );

	if ( $code < 200 || $code >= 300 ) {
		error_log( 'starter order notify: MAX HTTP ' . $code . ' — ' . substr( $body, 0, 500 ) );
		return false;
	}

	$decoded = json_decode( $body, true );

	if ( is_array( $decoded ) && isset( $decoded['success'] ) && false === $decoded['success'] ) {
		error_log( 'starter order notify: MAX API error — ' . substr( $body, 0, 500 ) );
		return false;
	}

	return true;
}

function starter_order_lead_notify( WC_Order $order ): void {
	if ( is_admin() || $order->get_meta( '_starter_order_notify_sent' ) ) {
		return;
	}

	$settings = starter_order_lead_settings();
	$email_to = '' === $settings['email'] ? get_option( 'admin_email' ) : $settings['email'];

	if (
		'' === $settings['telegram_token'] && '' === $settings['telegram_chat'] &&
		'' === $settings['max_token'] && '' === $settings['max_chat'] && '' === $settings['max_user'] &&
		'-' === $email_to
	) {
		return;
	}

	$items = [];

	foreach ( $order->get_items() as $item ) {
		if ( ! $item instanceof WC_Order_Item_Product ) {
			continue;
		}

		$qty     = max( 1, (int) $item->get_quantity() );
		$product = $item->get_product();

		$items[] = [
			'name'     => wp_strip_all_tags( $item->get_name() ),
			'quantity' => $qty,
			'sku'      => $product ? wp_strip_all_tags( (string) $product->get_sku() ) : '',
			'price'    => starter_order_lead_plain_price( wc_price( (float) $item->get_subtotal() / $qty ) ),
			'total'    => starter_order_lead_plain_price( wc_price( (float) $item->get_total() ) ),
		];
	}

	$is_pickup = (bool) preg_match( '/самовывоз/ui', (string) $order->get_shipping_method() );

	foreach ( $order->get_items( 'shipping' ) as $shipping_item ) {
		if ( 0 === strpos( $shipping_item->get_method_id(), 'local_pickup' ) ) {
			$is_pickup = true;
			break;
		}
	}

	$data = [
		'order_id' => $order->get_id(),
		'name'     => trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() ),
		'phone'    => $order->get_billing_phone(),
		'email'    => $order->get_billing_email(),
		'company'  => $order->get_billing_company(),
		'delivery' => $order->get_shipping_method(),
		'address'  => $is_pickup ? '' : trim( $order->get_billing_address_1() . ', ' . $order->get_billing_city() ),
		'comment'  => $order->get_customer_note(),
		'items'    => $items,
		'total'    => starter_order_lead_plain_price( wc_price( (float) $order->get_total() ) ),
	];

	$text = starter_order_lead_text( $data );
	$sent = [];

	if ( '' !== $settings['telegram_token'] && '' !== $settings['telegram_chat'] ) {
		$sent['telegram'] = starter_order_lead_send_telegram( $settings['telegram_token'], $settings['telegram_chat'], $text );
	}

	if (
		'' !== $settings['max_token'] &&
		( '' !== $settings['max_chat'] || '' !== $settings['max_user'] )
	) {
		$sent['max'] = starter_order_lead_send_max(
			$settings['max_token'],
			$settings['max_chat'],
			$text,
			$settings['max_user']
		);
	}

	if ( '-' !== $email_to && is_email( $email_to ) ) {
		$sent['email'] = wp_mail( $email_to, 'Новый заказ №' . $order->get_id() . ' — ' . $data['name'], $text );
	}

	$order->update_meta_data( '_starter_order_notify_sent', $sent ? '1' : '0' );
	$order->save_meta_data();
}

add_action( 'woocommerce_new_order', static function ( $order_id, $order = null ): void {
	if ( ! $order instanceof WC_Order ) {
		$order = function_exists( 'wc_get_order' ) ? wc_get_order( $order_id ) : null;
	}

	if ( $order instanceof WC_Order ) {
		starter_order_lead_notify( $order );
	}
}, 20, 2 );
