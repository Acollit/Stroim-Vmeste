<?php

add_action( 'admin_menu', function (): void {
	add_management_page( 'Диагностика почты', 'Диагностика почты', 'manage_options', 'starter-mail-diag', 'starter_render_mail_diag_page' );
} );

add_action( 'wp_mail_failed', function ( WP_Error $error ): void {
	$log   = get_option( 'starter_mail_fail_log', [] );
	$data  = $error->get_error_data();
	$log[] = [
		'time'    => current_time( 'mysql' ),
		'to'      => is_array( $data ) ? ( $data['to'] ?? '' ) : '',
		'subject' => is_array( $data ) ? ( $data['subject'] ?? '' ) : '',
		'message' => $error->get_error_message(),
	];
	$log = array_slice( $log, -30 );
	update_option( 'starter_mail_fail_log', $log, false );
} );

add_action( 'admin_post_starter_mail_diag_send', function (): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Недостаточно прав.' );
	}
	check_admin_referer( 'starter_mail_diag_send' );

	$to      = sanitize_email( wp_unslash( $_POST['diag_to'] ?? '' ) ) ?: get_option( 'admin_email' );
	$caught  = null;
	$catcher = function ( WP_Error $error ) use ( &$caught ): void {
		$caught = $error;
	};
	add_action( 'wp_mail_failed', $catcher );

	$sent = wp_mail( $to, 'Тест отправки почты — ' . current_time( 'H:i:s' ), 'Диагностическое письмо со страницы "Диагностика почты".' );

	remove_action( 'wp_mail_failed', $catcher );

	$result = [
		'to'      => $to,
		'sent'    => $sent,
		'error'   => $caught ? $caught->get_error_message() : '',
	];

	update_option( 'starter_mail_diag_last_result', $result, false );

	wp_safe_redirect( admin_url( 'tools.php?page=starter-mail-diag&diag_done=1' ) );
	exit;
} );

function starter_render_mail_diag_page(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$active_plugins   = (array) get_option( 'active_plugins', [] );
	$smtp_like        = array_filter( $active_plugins, static function ( string $p ): bool {
		return (bool) preg_match( '/smtp|mail|postman|sendgrid|mailgun/i', $p );
	} );
	$fail_log         = array_reverse( (array) get_option( 'starter_mail_fail_log', [] ) );
	$last_test_result = get_option( 'starter_mail_diag_last_result', null );
	?>
	<div class="wrap">
		<h1>Диагностика почты</h1>

		<h2>1. Конфигурация сервера</h2>
		<table class="widefat striped" style="max-width:800px">
			<tbody>
				<tr><td><strong>Функция mail() доступна</strong></td><td><?php echo function_exists( 'mail' ) ? 'Да' : 'НЕТ — PHP mail() отключена хостингом, это и есть причина'; ?></td></tr>
				<tr><td><strong>sendmail_path (php.ini)</strong></td><td><code><?php echo esc_html( (string) ini_get( 'sendmail_path' ) ?: '(пусто)' ); ?></code></td></tr>
				<tr><td><strong>admin_email</strong></td><td><?php echo esc_html( get_option( 'admin_email' ) ); ?></td></tr>
				<tr><td><strong>SMTP-плагины среди активных</strong></td><td><?php echo $smtp_like ? esc_html( implode( ', ', $smtp_like ) ) : 'НЕТ ни одного — почта идёт через голый wp_mail()/mail(), без авторизации на почтовом сервере'; ?></td></tr>
				<tr><td><strong>Активные плагины (все)</strong></td><td><?php echo esc_html( implode( ', ', $active_plugins ) ); ?></td></tr>
			</tbody>
		</table>

		<h2 style="margin-top:2em">2. Отправить тестовое письмо прямо сейчас</h2>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="starter_mail_diag_send">
			<?php wp_nonce_field( 'starter_mail_diag_send' ); ?>
			<p>
				<label>Кому отправить: </label>
				<input type="email" name="diag_to" value="<?php echo esc_attr( get_option( 'admin_email' ) ); ?>" style="width:300px">
			</p>
			<p><button class="button button-primary" type="submit">Отправить тестовое письмо</button></p>
		</form>

		<?php if ( $last_test_result ) : ?>
			<div class="notice <?php echo $last_test_result['sent'] ? 'notice-success' : 'notice-error'; ?>" style="padding:10px">
				<p><strong>Результат последней проверки:</strong></p>
				<p>Кому: <?php echo esc_html( $last_test_result['to'] ); ?></p>
				<p>wp_mail() вернул: <strong><?php echo $last_test_result['sent'] ? 'true (принято к отправке)' : 'false (ОТКАЗ)'; ?></strong></p>
				<?php if ( $last_test_result['error'] ) : ?>
					<p>Текст ошибки (wp_mail_failed): <code><?php echo esc_html( $last_test_result['error'] ); ?></code></p>
				<?php endif; ?>
				<p><em><?php echo $last_test_result['sent'] ? 'WordPress считает, что передал письмо почтовому серверу — если оно всё равно не дошло, проблема на стороне доставки (спам-фильтр, SPF/DKIM, блокировка хостингом), не в коде сайта.' : 'Ошибка произошла ДО отправки — обычно это сломанный/отсутствующий SMTP или отключённая mail() на хостинге.'; ?></em></p>
			</div>
		<?php endif; ?>

		<h2 style="margin-top:2em">3. Журнал реальных неудачных писем (включая заявки с форм сайта)</h2>
		<p>Эта таблица автоматически копит все случаи, когда wp_mail() вернул ошибку — не только тестовые, но и реальные письма с форм заявок, B2B, сертификатов, одобрения юрлиц, заказов WooCommerce — с момента установки этого кода.</p>
		<?php if ( ! $fail_log ) : ?>
			<p><em>Пока пусто. Если письма не доходят, но здесь ничего не появляется после реальной заявки — значит ошибка происходит ДО вызова wp_mail() (например, форма вообще не долетает до обработчика), а не в почте.</em></p>
		<?php else : ?>
			<table class="widefat striped" style="max-width:1000px">
				<thead><tr><th>Время</th><th>Кому</th><th>Тема</th><th>Ошибка</th></tr></thead>
				<tbody>
					<?php foreach ( $fail_log as $row ) : ?>
						<tr>
							<td><?php echo esc_html( $row['time'] ); ?></td>
							<td><?php echo esc_html( is_array( $row['to'] ) ? implode( ', ', $row['to'] ) : $row['to'] ); ?></td>
							<td><?php echo esc_html( $row['subject'] ); ?></td>
							<td><?php echo esc_html( $row['message'] ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>
	</div>
	<?php
}
