<?php

defined( 'ABSPATH' ) || exit;

const STARTER_1C_SETTINGS_OPTION = 'starter_1c_exchange_settings';

function starter_1c_settings_defaults(): array {
	return [
		'login'                   => '',
		'password_hash'           => '',
		'catalog_import_enabled'  => true,
		'offers_import_enabled'   => true,
		'order_export_enabled'    => false,
	];
}

function starter_1c_settings(): array {
	$stored = get_option( STARTER_1C_SETTINGS_OPTION, [] );

	if ( ! is_array( $stored ) ) {
		$stored = [];
	}

	return array_merge( starter_1c_settings_defaults(), $stored );
}

function starter_1c_setting( string $key ) {
	return starter_1c_settings()[ $key ] ?? null;
}

function starter_1c_check_credentials( string $login, string $password ): bool {
	$settings = starter_1c_settings();

	if ( '' === $settings['login'] || '' === $settings['password_hash'] ) {
		return false;
	}

	if ( '' === $login || '' === $password ) {
		return false;
	}

	if ( ! hash_equals( $settings['login'], $login ) ) {
		return false;
	}

	return password_verify( $password, $settings['password_hash'] );
}

add_action( 'admin_menu', function (): void {
	add_submenu_page(
		'woocommerce',
		'Настройки обмена с 1С',
		'Настройки обмена с 1С',
		'manage_woocommerce',
		'starter-1c-exchange-settings',
		'starter_1c_render_settings_page'
	);
} );

add_action( 'admin_post_starter_1c_save_settings', function (): void {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		wp_die( 'Недостаточно прав.' );
	}

	check_admin_referer( 'starter_1c_save_settings' );

	$current = starter_1c_settings();

	$login = isset( $_POST['starter_1c_login'] ) ? sanitize_text_field( wp_unslash( $_POST['starter_1c_login'] ) ) : '';

	$new_settings = [
		'login'                  => $login,
		'password_hash'          => $current['password_hash'],
		'catalog_import_enabled' => isset( $_POST['starter_1c_catalog_import_enabled'] ),
		'offers_import_enabled'  => isset( $_POST['starter_1c_offers_import_enabled'] ),
		'order_export_enabled'   => isset( $_POST['starter_1c_order_export_enabled'] ),
	];

	$new_password = isset( $_POST['starter_1c_password'] ) ? (string) wp_unslash( $_POST['starter_1c_password'] ) : '';

	if ( '' !== $new_password ) {
		$new_settings['password_hash'] = password_hash( $new_password, PASSWORD_DEFAULT );
	}

	update_option( STARTER_1C_SETTINGS_OPTION, $new_settings );

	starter_1c_log( 'settings', 'success', 'Настройки обмена изменены администратором (' . wp_get_current_user()->user_login . ').' );

	wp_safe_redirect( add_query_arg( 'starter_1c_settings_saved', '1', wp_get_referer() ?: admin_url( 'admin.php?page=starter-1c-exchange-settings' ) ) );
	exit;
} );

function starter_1c_render_settings_page(): void {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		return;
	}

	$settings = starter_1c_settings();
	?>
	<div class="wrap">
		<h1>Настройки обмена с 1С</h1>

		<?php if ( isset( $_GET['starter_1c_settings_saved'] ) ) : ?>
			<div class="notice notice-success is-dismissible">
				<p>Настройки сохранены.</p>
			</div>
		<?php endif; ?>

		<?php if ( '' === $settings['login'] || '' === $settings['password_hash'] ) : ?>
			<div class="notice notice-warning">
				<p>Логин и пароль для обмена не заданы — 1С не сможет подключиться, пока вы их не укажете.</p>
			</div>
		<?php endif; ?>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php wp_nonce_field( 'starter_1c_save_settings' ); ?>
			<input type="hidden" name="action" value="starter_1c_save_settings">

			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="starter_1c_login">Логин для 1С</label></th>
					<td>
						<input type="text" id="starter_1c_login" name="starter_1c_login" value="<?php echo esc_attr( $settings['login'] ); ?>" class="regular-text" autocomplete="off">
						<p class="description">Отдельная учётная запись только для обмена с 1С — не связана с пользователями WordPress.</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="starter_1c_password">Пароль для 1С</label></th>
					<td>
						<input type="password" id="starter_1c_password" name="starter_1c_password" value="" class="regular-text" autocomplete="new-password">
						<p class="description">Оставьте пустым, чтобы не менять текущий пароль.</p>
					</td>
				</tr>
				<tr>
					<th scope="row">Что обменивать</th>
					<td>
						<label style="display: block; margin-bottom: 8px;">
							<input type="checkbox" name="starter_1c_catalog_import_enabled" <?php checked( $settings['catalog_import_enabled'] ); ?>>
							Импорт каталога из 1С (товары, категории)
						</label>
						<label style="display: block; margin-bottom: 8px;">
							<input type="checkbox" name="starter_1c_offers_import_enabled" <?php checked( $settings['offers_import_enabled'] ); ?>>
							Импорт цен и остатков из 1С
						</label>
						<label style="display: block;">
							<input type="checkbox" name="starter_1c_order_export_enabled" <?php checked( $settings['order_export_enabled'] ); ?>>
							Экспорт заказов в 1С
						</label>
						<p class="description">Если пункт выключен, сайт всё равно ответит 1С корректно (без ошибки), но ничего не создаст/не обновит по этому пункту.</p>
						<p class="description">Заказы передаются только с сайта в 1С. Обратные изменения и статусы заказов из 1С на сайт не загружаются.</p>
						<p class="description">Для каждой товарной позиции передаётся ставка НДС 0%. Статус WooCommerce, названия способов оплаты и доставки и комментарий не передаются. Сумма оплаты передаётся как 0 или полная сумма заказа.</p>
					<p class="description">Для каждой товарной позиции в выгрузке в 1С передаются единица измерения и количество — «шт» (штука) или «м²» (квадратный метр) и так далее — вместе с ценой за эту единицу. 1С создаёт документ в принятой единице.</p>
						<p class="description">Для связи заказа с 1С используется отдельный UUID, а не числовой ID WooCommerce. Это позволяет 1С создать документ при первом импорте и находить его при последующих выгрузках.</p>
					</td>
				</tr>
			</table>

			<?php submit_button( 'Сохранить настройки' ); ?>
		</form>

		<h2>Адрес для настройки в 1С</h2>
		<table class="widefat striped" style="max-width: 800px;">
			<tbody>
				<tr>
					<td>
						<input
							type="text"
							id="starter-1c-exchange-url"
							value="<?php echo esc_attr( starter_url( 'one_c_exchange' ) ); ?>"
							class="regular-text"
							style="width: 100%; max-width: 600px;"
							readonly
							onclick="this.select();"
						>
						<button type="button" class="button" id="starter-1c-exchange-url-copy">Копировать</button>
					</td>
				</tr>
			</tbody>
		</table>
		<script>
		(function () {
			var btn   = document.getElementById('starter-1c-exchange-url-copy');
			var field = document.getElementById('starter-1c-exchange-url');

			if (!btn || !field) {
				return;
			}

			btn.addEventListener('click', function () {
				field.select();

				if (navigator.clipboard && navigator.clipboard.writeText) {
					navigator.clipboard.writeText(field.value).then(function () {
						btn.textContent = 'Скопировано!';
						setTimeout(function () { btn.textContent = 'Копировать'; }, 1500);
					});
				} else {
					document.execCommand('copy');
				}
			});
		})();
		</script>
		<p class="description">
			В поле «Адрес сайта» в 1С укажите этот адрес <strong>без</strong> <code>?type=...</code> на конце — 1С сама добавляет
			<code>?type=catalog&amp;mode=...</code> (для обмена товарами) или <code>?type=sale&amp;mode=...</code> (для обмена заказами)
			при обращении к сайту, в зависимости от того, какой вид обмена вы запускаете. Если дописать <code>?type=catalog</code>
			в адрес самостоятельно, 1С допишет свой <code>?type=...</code> сразу за ним, и получится некорректный двойной параметр.
		</p>
	</div>
	<?php
}
