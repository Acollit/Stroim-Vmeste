<?php
/**
 * Plugin Name: 1C — лёгкий приём файлов
 * Description: Принимает файлы обмена 1С (mode=file) до загрузки тяжёлых плагинов.
 *
 * На виртуальном хостинге каждый POST картинки поднимал весь WordPress со
 * всеми плагинами (WooCommerce, ACF, WebP Express и т.д.). При нескольких
 * тысячах файлов mod_fcgid убивал PHP-процессы, и 1С получала 500/502.
 * Этот mu-plugin загружается раньше обычных плагинов и просто дописывает
 * тело запроса в файл, не поднимая остальной сайт.
 */

defined( 'ABSPATH' ) || exit;

if ( ! isset( $_GET['type'], $_GET['mode'], $_GET['filename'] ) ) {
	return;
}

if ( 'catalog' !== $_GET['type'] || 'file' !== $_GET['mode'] || ! is_string( $_GET['filename'] ) ) {
	return;
}

$starter_1c_light_send = static function ( string $body, int $code = 200 ): void {
	status_header( $code );
	header( 'Content-Type: text/plain; charset=utf-8' );
	echo $body;
	exit;
};

/* авторизация та же, что в основных настройках обмена */
$settings = get_option( 'starter_1c_exchange_settings', [] );
$login    = (string) ( $_SERVER['PHP_AUTH_USER'] ?? '' );
$password = (string) ( $_SERVER['PHP_AUTH_PW'] ?? '' );

if (
	empty( $settings['login'] ) ||
	empty( $settings['password_hash'] ) ||
	! hash_equals( (string) $settings['login'], $login ) ||
	! password_verify( $password, (string) $settings['password_hash'] )
) {
	header( 'WWW-Authenticate: Basic realm="1C exchange"' );
	$starter_1c_light_send( 'failure', 401 );
}

/* идентификатор сессии 1С приходит в cookie */
$sid = (string) ( $_COOKIE[ session_name() ] ?? '' );

if ( ! preg_match( '/^[a-zA-Z0-9]{32}$/', $sid ) ) {
	$starter_1c_light_send( 'failure', 400 );
}

/* точно та же проверка имени файла, что в starter_1c_safe_file_target() */
$filename = str_replace( "\0", '', $_GET['filename'] );

if ( '' === $filename || '/' === $filename[0] || preg_match( '#^[a-zA-Z]:#', $filename ) ) {
	$starter_1c_light_send( 'failure', 400 );
}

$extension = strtolower( pathinfo( $filename, PATHINFO_EXTENSION ) );

if ( ! in_array( $extension, [ 'xml', 'jpg', 'jpeg', 'png', 'gif', 'webp', 'zip' ], true ) ) {
	$starter_1c_light_send( 'failure', 400 );
}

$segments = [];

foreach ( explode( '/', str_replace( '\\', '/', $filename ) ) as $segment ) {
	if ( '' === $segment || '.' === $segment || '..' === $segment ) {
		continue;
	}

	$segments[] = sanitize_file_name( $segment );
}

if ( ! $segments ) {
	$starter_1c_light_send( 'failure', 400 );
}

$base   = trailingslashit( wp_upload_dir()['basedir'] ) . '1c-exchange';
$target = $base . '/' . $sid . '/' . implode( '/', $segments );

if ( ! is_dir( dirname( $target ) ) && ! @mkdir( dirname( $target ), 0777, true ) ) {
	$starter_1c_light_send( 'failure', 500 );
}

$body = file_get_contents( 'php://input' );

if ( false === $body || false === @file_put_contents( $target, $body, FILE_APPEND ) ) {
	$starter_1c_light_send( 'failure', 500 );
}

/* Один запрос к БД раз в 10 секунд вместо четырёх на каждый файл. */
$heartbeat_key = 'starter_1c_images_heartbeat_' . $sid;

if ( microtime( true ) - (float) get_transient( $heartbeat_key ) >= 10.0 ) {
	set_transient( $heartbeat_key, microtime( true ), HOUR_IN_SECONDS );

	$count_key = 'starter_1c_images_received_' . $sid;
	$count     = (int) get_transient( $count_key ) + 1;
	set_transient( $count_key, $count, HOUR_IN_SECONDS );

	global $wpdb;

	$wpdb->insert( $wpdb->prefix . 'starter_1c_exchange_log', [
		'created_at'    => current_time( 'mysql', true ),
		'event'         => 'file',
		'status'        => 'progress',
		'message'       => sprintf( 'Получено файлов/частей (лёгкий приём): %d.', $count ),
		'items_created' => 0,
		'items_updated' => 0,
	] );
}

$starter_1c_light_send( 'success' );
