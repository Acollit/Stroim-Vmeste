<?php

defined( 'ABSPATH' ) || exit;

const STARTER_1C_RUNNING_TRANSIENT = 'starter_1c_exchange_running';

const STARTER_1C_RUNNING_TIMEOUT = 20 * MINUTE_IN_SECONDS;

function starter_1c_log_table(): string {
	global $wpdb;
	return $wpdb->prefix . 'starter_1c_exchange_log';
}

add_action( 'init', function (): void {
	$version = '1';

	if ( get_option( 'starter_1c_log_table_version' ) === $version ) {
		return;
	}

	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';

	$table           = starter_1c_log_table();
	$charset_collate = $wpdb->get_charset_collate();

	dbDelta( "CREATE TABLE {$table} (
		id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
		created_at DATETIME NOT NULL,
		event VARCHAR(40) NOT NULL,
		status VARCHAR(20) NOT NULL,
		message TEXT NOT NULL,
		items_created INT UNSIGNED NOT NULL DEFAULT 0,
		items_updated INT UNSIGNED NOT NULL DEFAULT 0,
		PRIMARY KEY (id),
		KEY created_at (created_at)
	) {$charset_collate};" );

	update_option( 'starter_1c_log_table_version', $version );
}, 15 );

function starter_1c_log( string $event, string $status, string $message = '', int $created = 0, int $updated = 0 ): void {
	global $wpdb;

	$wpdb->insert( starter_1c_log_table(), [

		'created_at'     => current_time( 'mysql', true ),
		'event'          => $event,
		'status'         => $status,
		'message'        => $message,
		'items_created'  => $created,
		'items_updated'  => $updated,
	] );

	$table = starter_1c_log_table();
	$wpdb->query( "DELETE FROM {$table} WHERE id NOT IN (SELECT id FROM (SELECT id FROM {$table} ORDER BY id DESC LIMIT 1000) keep_ids)" );
}

function starter_1c_exchange_mark_running(): void {
	set_transient( STARTER_1C_RUNNING_TRANSIENT, time(), STARTER_1C_RUNNING_TIMEOUT );
}

function starter_1c_exchange_mark_finished(): void {
	delete_transient( STARTER_1C_RUNNING_TRANSIENT );
}

function starter_1c_exchange_is_running(): bool {
	return (bool) get_transient( STARTER_1C_RUNNING_TRANSIENT );
}

function starter_1c_rrmdir( string $dir ): void {
	if ( ! is_dir( $dir ) ) {
		return;
	}

	foreach ( scandir( $dir ) ?: [] as $item ) {
		if ( '.' === $item || '..' === $item ) {
			continue;
		}

		$path = $dir . '/' . $item;

		if ( is_dir( $path ) ) {
			starter_1c_rrmdir( $path );
		} else {
			@unlink( $path );
		}
	}

	@rmdir( $dir );
}

function starter_1c_reset_exchange_state( string $reason ): void {
	starter_1c_exchange_mark_finished();

	global $wpdb;
	$wpdb->query(
		"DELETE FROM {$wpdb->options}
		 WHERE option_name LIKE '\\_transient\\_starter\\_1c\\_progress\\_%'
		    OR option_name LIKE '\\_transient\\_timeout\\_starter\\_1c\\_progress\\_%'"
	);

	foreach ( glob( starter_1c_upload_dir() . '/*', GLOB_ONLYDIR ) ?: [] as $session_dir ) {
		starter_1c_rrmdir( $session_dir );
	}

	starter_1c_log( 'cancel', 'error', $reason );
}

add_action( 'admin_post_starter_1c_cancel_exchange', function (): void {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		wp_die( 'Недостаточно прав.' );
	}

	check_admin_referer( 'starter_1c_cancel_exchange' );

	starter_1c_reset_exchange_state( 'Обмен отменён вручную администратором (' . wp_get_current_user()->user_login . ').' );

	wp_safe_redirect( add_query_arg( 'starter_1c_notice', 'cancelled', wp_get_referer() ?: admin_url( 'admin.php?page=starter-1c-exchange-log' ) ) );
	exit;
} );

add_action( 'admin_post_starter_1c_reset_exchange', function (): void {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		wp_die( 'Недостаточно прав.' );
	}

	check_admin_referer( 'starter_1c_reset_exchange' );

	starter_1c_reset_exchange_state( 'Зависшее состояние обмена сброшено вручную администратором (' . wp_get_current_user()->user_login . ').' );

	wp_safe_redirect( add_query_arg( 'starter_1c_notice', 'reset', wp_get_referer() ?: admin_url( 'admin.php?page=starter-1c-exchange-log' ) ) );
	exit;
} );

add_action( 'admin_menu', function (): void {
	add_submenu_page(
		'woocommerce',
		'Обмен с 1С',
		'Обмен с 1С',
		'manage_woocommerce',
		'starter-1c-exchange-log',
		'starter_1c_render_log_page'
	);
} );

function starter_1c_render_log_page(): void {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		return;
	}

	global $wpdb;
	$table           = starter_1c_log_table();
	$entries         = $wpdb->get_results( "SELECT * FROM {$table} ORDER BY id DESC LIMIT 100" );
	$running         = starter_1c_exchange_is_running();
	$started         = $running ? (int) get_transient( STARTER_1C_RUNNING_TRANSIENT ) : null;
	$latest_order_xml = get_transient( STARTER_1C_LATEST_ORDER_XML_TRANSIENT );

	$event_labels = [
		'checkauth'      => 'Авторизация',
		'init'           => 'Инициализация',
		'file'           => 'Приём файла',
		'import_catalog' => 'Импорт каталога',
		'import_offers'  => 'Импорт цен/остатков',
		'complete'       => 'Завершение обмена',
		'reject'         => 'Отклонённый запрос',
		'cancel'         => 'Остановлено вручную',
		'image_regen'    => 'Досчёт размеров картинок',
	];
	?>
	<div class="wrap">
		<h1>Обмен с 1С</h1>

		<?php if ( isset( $_GET['starter_1c_notice'] ) ) : ?>
			<div class="notice notice-success is-dismissible">
				<p>
					<?php if ( 'cancelled' === $_GET['starter_1c_notice'] ) : ?>
						Обмен отменён, статус сброшен.
					<?php else : ?>
						Зависшее состояние обмена сброшено.
					<?php endif; ?>
				</p>
			</div>
		<?php endif; ?>

		<?php if ( $running ) : ?>
			<?php $latest = $entries[0] ?? null; ?>
			<div class="notice notice-warning" style="padding: 12px 16px;">
				<div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
					<span class="spinner is-active" style="float: none; margin: 0;"></span>
					<strong>Обмен выполняется сейчас</strong>
					<span>— начат <?php echo esc_html( wp_date( 'd.m.Y H:i:s', $started ) ); ?> (<?php echo esc_html( human_time_diff( $started ) ); ?> назад)</span>
				</div>
				<?php if ( $latest ) : ?>
					<?php $last_log_age = current_time( 'timestamp', true ) - strtotime( $latest->created_at . ' UTC' ); ?>
					<p style="margin: 8px 0 0;">
						Сейчас: <strong><?php echo esc_html( $event_labels[ $latest->event ] ?? $latest->event ); ?></strong>
						<?php if ( $latest->message ) : ?> — <?php echo esc_html( $latest->message ); ?><?php endif; ?>
						<?php if ( $latest->items_created || $latest->items_updated ) : ?>
							(создано: <?php echo (int) $latest->items_created; ?>, обновлено: <?php echo (int) $latest->items_updated; ?>)
						<?php endif; ?>
					</p>
					<?php if ( $last_log_age > 180 ) : ?>
						<p style="margin: 8px 0 0; color: #b32d2e;">
							<strong>Похоже, обмен прерван:</strong> последняя запись в логе была <?php echo esc_html( human_time_diff( $last_log_age ) ); ?> назад.
							Проверьте журнал 1С и повторите обмен.
						</p>
					<?php endif; ?>
				<?php endif; ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top: 10px;" onsubmit="return confirm('Прервать выполняющийся сейчас обмен? 1С при следующем подключении начнёт его заново с нуля.');">
					<?php wp_nonce_field( 'starter_1c_cancel_exchange' ); ?>
					<input type="hidden" name="action" value="starter_1c_cancel_exchange">
					<button type="submit" class="button button-secondary">Отменить обмен</button>
				</form>
			</div>
			<script>setTimeout(function () { location.reload(); }, 10000);</script>
		<?php else : ?>
			<?php
			$last_complete = $wpdb->get_row( "SELECT * FROM {$table} WHERE event = 'complete' ORDER BY id DESC LIMIT 1" );
			?>
			<div class="notice notice-info" style="padding: 12px 16px;">
				<strong>Обмен сейчас не выполняется.</strong>
				<?php if ( $last_complete ) : ?>
					Последний завершённый обмен — <?php echo esc_html( wp_date( 'd.m.Y H:i:s', strtotime( $last_complete->created_at ) ) ); ?>.
				<?php else : ?>
					Обменов ещё не было.
				<?php endif; ?>
				<p style="margin: 8px 0 0;">
					Если предыдущий обмен завис и не завершился штатно (полоска «выполняется» уже сама пропала по таймауту, но остались недокачанные файлы или задел прогресса) — сбросьте их перед новым запуском из 1С:
				</p>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top: 6px;" onsubmit="return confirm('Удалить все временные файлы и прогресс докачки от предыдущих обменов? Сам обмен сейчас не выполняется — это только очистка.');">
					<?php wp_nonce_field( 'starter_1c_reset_exchange' ); ?>
					<input type="hidden" name="action" value="starter_1c_reset_exchange">
					<button type="submit" class="button button-secondary">Сбросить зависший обмен</button>
				</form>
			</div>
		<?php endif; ?>

		<p>Адрес для настройки в 1С: <code><?php echo esc_html( starter_url( 'one_c_exchange' ) ); ?></code></p>
		<div style="margin: 12px 0;">
			<?php if ( is_string( $latest_order_xml ) && '' !== trim( $latest_order_xml ) ) : ?>
				<a class="button button-secondary" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=starter_1c_download_latest_order_xml' ), 'starter_1c_download_latest_order_xml' ) ); ?>">Скачать последнюю выгрузку заказов (XML)</a>
				<p class="description">Это точный XML, который сайт отправил в ответ на последний запрос 1С. Файл автоматически удалится через сутки.</p>
			<?php else : ?>
				<p class="description">XML появится здесь после следующего запроса заказов от 1С и будет доступен для скачивания в течение суток.</p>
			<?php endif; ?>
		</div>

		<h2>Журнал (последние 100 записей)</h2>
		<table class="widefat striped">
			<thead>
				<tr>
					<th style="width: 160px;">Дата и время</th>
					<th style="width: 160px;">Событие</th>
					<th style="width: 100px;">Результат</th>
					<th>Сообщение</th>
					<th style="width: 160px;">Создано / обновлено</th>
				</tr>
			</thead>
			<tbody>
				<?php if ( ! $entries ) : ?>
					<tr><td colspan="5">Записей пока нет.</td></tr>
				<?php endif; ?>
				<?php foreach ( $entries as $entry ) : ?>
					<tr>
						<td><?php echo esc_html( wp_date( 'd.m.Y H:i:s', strtotime( $entry->created_at ) ) ); ?></td>
						<td><?php echo esc_html( $event_labels[ $entry->event ] ?? $entry->event ); ?></td>
						<td>
							<?php if ( 'success' === $entry->status ) : ?>
								<span style="color: #1a7a1a;">успех</span>
							<?php elseif ( 'progress' === $entry->status ) : ?>
								<span style="color: #996800;">в процессе…</span>
							<?php else : ?>
								<span style="color: #c0392b;">ошибка</span>
							<?php endif; ?>
						</td>
						<td><?php echo esc_html( $entry->message ); ?></td>
						<td>
							<?php if ( $entry->items_created || $entry->items_updated ) : ?>
								создано: <?php echo (int) $entry->items_created; ?>, обновлено: <?php echo (int) $entry->items_updated; ?>
							<?php else : ?>
								—
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>
	<?php
}
