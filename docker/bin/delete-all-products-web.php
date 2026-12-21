<?php
/**
 * Безвозвратно удаляет ВСЕ товары (простые и вариации) из WooCommerce —
 * версия для запуска через браузер (без SSH/wp-cli), загружается по FTP.
 *
 * Картинки (вложения) и категории (термины product_cat) НЕ трогает.
 *
 * КАК ПОЛЬЗОВАТЬСЯ:
 * 1. Загрузите этот файл по FTP в КОРЕНЬ сайта — туда же, где лежит
 *    wp-load.php (обычно это та же папка, что и wp-config.php).
 * 2. Откройте в браузере:
 *    https://ваш-сайт/delete-all-products-web.php?key=ff9d5572fc0d620bf07ade275988928f
 *    (секретный ключ ff9d5572fc0d620bf07ade275988928f уже вшит в файл —
 *    без него открыть страницу нельзя).
 * 3. Страница покажет, сколько товаров найдено, и попросит подтвердить.
 * 4. После подтверждения удаление идёт батчами с автообновлением страницы
 *    (как счётчик загрузки) — не закрывайте вкладку до надписи «Готово».
 * 5. ОБЯЗАТЕЛЬНО удалите этот файл с сервера по FTP после использования —
 *    это скрипт массового необратимого удаления, доступный по прямой
 *    ссылке, его нельзя оставлять на сайте.
 *
 * ВНИМАНИЕ: удаление необратимо (не в корзину). Перед запуском на проде —
 * убедитесь, что есть свежий бэкап базы данных.
 */

require __DIR__ . '/wp-load.php';

// Поменяйте на свою строку, если беспокоитесь, что кто-то мог увидеть этот
// файл при загрузке (например, в логах FTP-клиента) — главное, чтобы ключ
// в адресной строке браузера совпадал с тем, что указан здесь.
const SECRET_KEY = 'ff9d5572fc0d620bf07ade275988928f';

if ( ( $_GET['key'] ?? '' ) !== SECRET_KEY ) {
	http_response_code( 403 );
	exit( 'Доступ запрещён.' );
}

if ( ! class_exists( 'WooCommerce' ) ) {
	exit( 'WooCommerce не активирован.' );
}

@set_time_limit( 0 );

const BATCH_SIZE = 200;

function dap_count(): int {
	global $wpdb;
	return (int) $wpdb->get_var(
		"SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type IN ('product','product_variation')"
	);
}

function dap_page( string $body, string $head_extra = '' ): void {
	header( 'Content-Type: text/html; charset=utf-8' );
	echo '<!DOCTYPE html><html lang="ru"><head><meta charset="utf-8"><title>Удаление товаров</title>';
	echo $head_extra;
	echo '<style>body{font-family:sans-serif;max-width:640px;margin:40px auto;padding:0 16px;line-height:1.5}
		.btn{display:inline-block;padding:10px 20px;background:#b32d2e;color:#fff;text-decoration:none;border-radius:4px;border:none;font-size:16px;cursor:pointer}
		.warn{background:#fff3cd;border:1px solid #ffecb5;padding:12px;border-radius:4px}
		.ok{background:#d1e7dd;border:1px solid #badbcc;padding:12px;border-radius:4px}</style></head><body>';
	echo $body;
	echo '</body></html>';
	exit;
}

$confirmed = isset( $_GET['confirm'] ) && 'yes' === $_GET['confirm'];
$key_qs    = urlencode( SECRET_KEY );

if ( ! $confirmed ) {
	$total = dap_count();

	if ( 0 === $total ) {
		dap_page( '<p class="ok">Товаров нет — удалять нечего.</p>' );
	}

	dap_page(
		'<h1>Удаление всех товаров</h1>' .
		"<p class=\"warn\"><strong>Найдено товаров и вариаций: {$total}.</strong><br>" .
		'Это действие НЕОБРАТИМО удалит их все (вместе с мета-данными), без возможности восстановить. Картинки и категории не трогает.</p>' .
		"<p><a class=\"btn\" href=\"?key={$key_qs}&confirm=yes\">Да, удалить всё безвозвратно</a></p>"
	);
}

// Удаляем один батч за этот запрос (чтобы не упереться в лимит времени
// выполнения PHP на хостинге при больших каталогах), затем автообновляем
// страницу — браузер сам повторит запрос, пока товары не закончатся.
global $wpdb;
$ids = $wpdb->get_col(
	"SELECT ID FROM {$wpdb->posts} WHERE post_type = 'product_variation' LIMIT " . BATCH_SIZE
);

if ( ! $ids ) {
	$ids = $wpdb->get_col(
		"SELECT ID FROM {$wpdb->posts} WHERE post_type = 'product' LIMIT " . BATCH_SIZE
	);
}

foreach ( $ids as $id ) {
	wp_delete_post( (int) $id, true );
}

wp_cache_flush();

$remaining = dap_count();

if ( $remaining > 0 ) {
	dap_page(
		"<h1>Удаление…</h1><p>Осталось: {$remaining}. Страница обновится автоматически через секунду — не закрывайте вкладку.</p>",
		"<meta http-equiv=\"refresh\" content=\"1;url=?key={$key_qs}&confirm=yes\">"
	);
} else {
	dap_page( '<h1>Готово</h1><p class="ok">Все товары удалены. Теперь удалите этот файл с сервера по FTP.</p>' );
}
