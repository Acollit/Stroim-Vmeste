<?php

defined( 'ABSPATH' ) || exit;

const STARTER_1C_QUERY_VAR = 'starter_1c_exchange';

add_action( 'init', function (): void {
	add_rewrite_rule( '^1c-exchange/?$', 'index.php?' . STARTER_1C_QUERY_VAR . '=1', 'top' );
}, 5 );

add_filter( 'query_vars', function ( array $vars ): array {
	$vars[] = STARTER_1C_QUERY_VAR;
	return $vars;
} );

add_action( 'init', function (): void {
	$version = '2';

	if ( get_option( 'starter_1c_exchange_rewrite_version' ) !== $version ) {
		update_option( 'starter_1c_exchange_rewrite_version', $version );
		add_action( 'wp_loaded', 'flush_rewrite_rules' );
	}
}, 20 );

function starter_1c_upload_dir(): string {
	$dir = trailingslashit( wp_upload_dir()['basedir'] ) . '1c-exchange';

	if ( ! is_dir( $dir ) ) {
		wp_mkdir_p( $dir );
		file_put_contents( $dir . '/.htaccess', "Deny from all\n" );
		file_put_contents( $dir . '/index.php', "<?php // silence is golden\n" );
	}

	return $dir;
}

function starter_1c_basic_auth_credentials(): array {
	$login    = $_SERVER['PHP_AUTH_USER'] ?? '';
	$password = $_SERVER['PHP_AUTH_PW'] ?? '';

	if ( '' !== $login && '' !== $password ) {
		return [ $login, $password ];
	}

	$header = $_SERVER['HTTP_AUTHORIZATION']
		?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION']
		?? ( function_exists( 'getallheaders' ) ? ( getallheaders()['Authorization'] ?? '' ) : '' );

	if ( $header && 0 === stripos( $header, 'Basic ' ) ) {
		$decoded = base64_decode( substr( $header, 6 ), true );

		if ( false !== $decoded && str_contains( $decoded, ':' ) ) {
			[ $login, $password ] = explode( ':', $decoded, 2 );
		}
	}

	return [ $login, $password ];
}

function starter_1c_authenticate(): bool {
	[ $login, $password ] = starter_1c_basic_auth_credentials();

	return starter_1c_check_credentials( $login, $password );
}

function starter_1c_send( string $body, int $code = 200 ): void {
	status_header( $code );
	header( 'Content-Type: text/plain; charset=utf-8' );
	echo $body;
	exit;
}

function starter_1c_fail( string $message = 'failure' ): void {
	starter_1c_send( $message, 400 );
}

function starter_1c_register_fatal_logger( string $event ): void {
	register_shutdown_function( static function () use ( $event ): void {
		$error = error_get_last();

		$fatal_types = [ E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR, E_RECOVERABLE_ERROR ];

		if ( ! $error || ! in_array( $error['type'], $fatal_types, true ) ) {
			return;
		}

		starter_1c_log(
			$event,
			'error',
			sprintf(
				'Критическая ошибка PHP (обмен прервался без ответа 1С): %s в %s:%d. Пик использованной памяти: %s.',
				$error['message'],
				$error['file'],
				$error['line'],
				size_format( memory_get_peak_usage( true ) )
			)
		);
	} );
}

function starter_1c_safe_file_target( string $filename, string $session_dir ): ?string {
	$filename = str_replace( "\0", '', $filename );

	if ( '' === $filename || '/' === $filename[0] || preg_match( '#^[a-zA-Z]:#', $filename ) ) {
		return null;
	}

	$allowed_extensions = [ 'xml', 'jpg', 'jpeg', 'png', 'gif', 'webp', 'zip' ];
	$extension          = strtolower( pathinfo( $filename, PATHINFO_EXTENSION ) );

	if ( ! in_array( $extension, $allowed_extensions, true ) ) {
		return null;
	}

	$segments = [];
	foreach ( explode( '/', str_replace( '\\', '/', $filename ) ) as $segment ) {
		if ( '' === $segment || '.' === $segment || '..' === $segment ) {
			continue;
		}
		$segments[] = sanitize_file_name( $segment );
	}

	if ( ! $segments ) {
		return null;
	}

	$target        = rtrim( $session_dir, '/' ) . '/' . implode( '/', $segments );
	$real_session  = realpath( $session_dir ) ?: $session_dir;
	$real_target   = realpath( dirname( $target ) );

	if ( $real_target && ! str_starts_with( $real_target, $real_session ) ) {
		return null;
	}

	return $target;
}

function &starter_1c_product_id_map(): array {
	static $map = null;

	if ( null === $map ) {
		global $wpdb;
		$rows = $wpdb->get_results(
			$wpdb->prepare( "SELECT post_id, meta_value FROM {$wpdb->postmeta} WHERE meta_key = %s", '_1c_product_id' )
		);

		$map = [];
		foreach ( $rows as $row ) {
			$map[ $row->meta_value ] = (int) $row->post_id;
		}
	}

	return $map;
}

function starter_1c_remember_product_id( string $product_1c_id, int $post_id ): void {
	$map                        = &starter_1c_product_id_map();
	$map[ $product_1c_id ]      = $post_id;
}

function starter_1c_find_product( string $product_1c_id ): ?WC_Product {
	$map = starter_1c_product_id_map();
	$id  = $map[ $product_1c_id ] ?? null;

	return $id ? wc_get_product( $id ) : null;
}

function &starter_1c_group_id_map(): array {
	static $map = null;

	if ( null === $map ) {
		global $wpdb;
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT tm.term_id, tm.meta_value FROM {$wpdb->termmeta} tm
				 INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_id = tm.term_id
				 WHERE tm.meta_key = %s AND tt.taxonomy = %s",
				'_1c_group_id',
				'product_cat'
			)
		);

		$map = [];
		foreach ( $rows as $row ) {
			$map[ $row->meta_value ] = (int) $row->term_id;
		}
	}

	return $map;
}

function starter_1c_remember_group_id( string $group_1c_id, int $term_id ): void {
	$map                   = &starter_1c_group_id_map();
	$map[ $group_1c_id ]   = $term_id;
}

function starter_1c_find_category_by_group_id( string $group_1c_id ): ?int {
	$map = starter_1c_group_id_map();

	return $map[ $group_1c_id ] ?? null;
}

function starter_1c_import_groups( SimpleXMLElement $groups_node, int $parent_id = 0 ): void {
	foreach ( $groups_node->Группа as $group_node ) {
		$group_1c_id = (string) $group_node->Ид;
		$name        = (string) $group_node->Наименование;

		if ( ! $group_1c_id || ! $name ) {
			continue;
		}

		$term_id = starter_1c_find_category_by_group_id( $group_1c_id );

		if ( $term_id ) {

			wp_update_term( $term_id, 'product_cat', [
				'name'   => $name,
				'parent' => $parent_id,
			] );
		} else {

			$existing = get_term_by( 'name', $name, 'product_cat' );
			$term_id  = ( $existing instanceof WP_Term && (int) $existing->parent === $parent_id )
				? $existing->term_id
				: null;

			if ( ! $term_id ) {
				$result  = wp_insert_term( $name, 'product_cat', [ 'parent' => $parent_id ] );
				$term_id = is_wp_error( $result ) ? 0 : (int) $result['term_id'];
			}

			if ( $term_id ) {
				update_term_meta( $term_id, '_1c_group_id', $group_1c_id );
				starter_1c_remember_group_id( $group_1c_id, $term_id );
			}
		}

		if ( $term_id && isset( $group_node->Группы ) ) {
			starter_1c_import_groups( $group_node->Группы, $term_id );
		}
	}
}

function starter_1c_seen_ids_file( string $session_id ): string {
	return starter_1c_upload_dir() . '/seen_' . sanitize_key( $session_id ) . '.txt';
}

function starter_1c_mark_product_seen( string $product_1c_id ): void {
	$session_id = session_id();

	if ( ! $session_id || '' === $product_1c_id ) {
		return;
	}

	file_put_contents( starter_1c_seen_ids_file( $session_id ), $product_1c_id . "\n", FILE_APPEND | LOCK_EX );
}

function starter_1c_delta_marker_file( string $session_id ): string {
	return starter_1c_upload_dir() . '/delta_' . sanitize_key( $session_id ) . '.flag';
}

function starter_1c_mark_delta_catalog(): void {
	$session_id = session_id();

	if ( ! $session_id ) {
		return;
	}

	$marker = starter_1c_delta_marker_file( $session_id );

	if ( ! is_file( $marker ) ) {
		touch( $marker );
		starter_1c_log(
			'import_catalog',
			'error',
			'1С прислала каталог с флагом «только изменения» (СодержитТолькоИзменения="true") — это не полный каталог, а дельта. Удаление отсутствующих в выгрузке товаров для этого обмена отключено: сверять по дельте, кого убирать, нельзя.'
		);
	}
}

function starter_1c_delete_missing_products( string $session_id ): void {
	$delta_marker = starter_1c_delta_marker_file( $session_id );

	if ( is_file( $delta_marker ) ) {
		@unlink( $delta_marker );
		@unlink( starter_1c_seen_ids_file( $session_id ) );
		return;
	}

	$seen_file = starter_1c_seen_ids_file( $session_id );

	if ( ! is_file( $seen_file ) ) {
		return;
	}

	$seen_ids = [];
	$handle   = fopen( $seen_file, 'r' );

	if ( $handle ) {
		while ( false !== ( $line = fgets( $handle ) ) ) {
			$id = trim( $line );

			if ( '' !== $id ) {
				$seen_ids[ $id ] = true;
			}
		}

		fclose( $handle );
	}

	@unlink( $seen_file );

	if ( empty( $seen_ids ) ) {
		starter_1c_log(
			'complete',
			'error',
			'Каталог в этом обмене не содержал ни одного товара — удаление отсутствующих в выгрузке товаров пропущено (подстраховка от случайного удаления всего каталога).'
		);
		return;
	}

	global $wpdb;
	$rows = $wpdb->get_results(
		$wpdb->prepare( "SELECT post_id, meta_value FROM {$wpdb->postmeta} WHERE meta_key = %s", '_1c_product_id' )
	);

	$trashed = 0;

	foreach ( $rows as $row ) {
		if ( isset( $seen_ids[ $row->meta_value ] ) ) {
			continue;
		}

		if ( 'trash' === get_post_status( $row->post_id ) ) {
			continue;
		}

		wp_trash_post( (int) $row->post_id );
		++$trashed;
	}

	starter_1c_log(
		'complete',
		'success',
		sprintf(
			'Товаров в этой выгрузке от 1С: %d. Убрано в корзину (пропали из выгрузки): %d.',
			count( $seen_ids ),
			$trashed
		)
	);
}

/**
 * Картинки 1С должны заменяться, а не накапливаться.
 *
 * Если 1С прислала хотя бы одну картинку — галерея товара становится
 * точной копией списка из 1С: удаляются и старые картинки 1С, и картинки,
 * загруженные вручную. Если 1С картинок не прислала — удаляем только
 * картинки прошлых обменов, а ручные оставляем.
 *
 * @return int Сколько старых вложений удалено.
 */
function starter_1c_replace_product_images( WC_Product $product, array $relative_paths, int $attached_ok = 1 ): int {
	$keep = [];

	foreach ( $relative_paths as $path ) {
		$keep[] = str_replace( '\\', '/', trim( (string) $path ) );
	}

	// Если все новые картинки недоступны (например, архив 1С пришёл неполным),
	// старые удалять нельзя — товар остался бы вообще без изображения.
	if ( $keep && 0 === $attached_ok ) {
		return 0;
	}

	// Если в 1С есть картинки — заменяем весь набор, включая ручные.
	$replace_all = (bool) $keep;

	$image_id  = (int) $product->get_image_id();
	$gallery   = array_values( array_filter( array_map( 'intval', $product->get_gallery_image_ids() ) ) );
	$attached  = array_values( array_unique( array_merge( $image_id ? [ $image_id ] : [], $gallery ) ) );
	$remaining = [];
	$removed   = 0;

	foreach ( $attached as $attachment_id ) {
		$source = (string) get_post_meta( $attachment_id, '_starter_1c_source_path', true );

		if ( in_array( $source, $keep, true ) ) {
			$remaining[] = $attachment_id;
			continue;
		}

		// Без картинок от 1С ручные вложения не трогаем.
		if ( '' === $source && ! $replace_all ) {
			$remaining[] = $attachment_id;
			continue;
		}

		if ( wp_delete_attachment( $attachment_id, true ) ) {
			++$removed;

			if ( $attachment_id === $image_id ) {
				$image_id = 0;
			}
		} else {
			$remaining[] = $attachment_id;
		}
	}

	// Если главная картинка исчезла, а в галерее что-то осталось — поднимаем
	// первую галерейную в главную, иначе товар показывается с плейсхолдером.
	if ( ! $image_id && $remaining ) {
		$image_id = (int) array_shift( $remaining );
	}

	$product->set_image_id( $image_id );
	$product->set_gallery_image_ids( array_values( array_diff( $remaining, [ $image_id ] ) ) );

	if ( $removed ) {
		starter_1c_log(
			'import_catalog',
			'success',
			sprintf( 'Товар Ид=%s: удалено старых картинок из прошлых обменов: %d.', $product->get_id(), $removed )
		);
	}

	return $removed;
}

function starter_1c_resizing_suspended( ?bool $set = null ): bool {
	static $suspended = false;

	if ( null !== $set ) {
		$suspended = $set;
	}

	return $suspended;
}

add_filter( 'intermediate_image_sizes_advanced', function ( array $sizes ): array {
	return starter_1c_resizing_suspended() ? [] : $sizes;
} );

function starter_1c_attach_image( WC_Product $product, string $relative_path, string $session_dir ): bool {
	wp_raise_memory_limit( 'image' );

	$source_key = str_replace( '\\', '/', trim( $relative_path ) );
	$attached_ids = array_filter( array_merge( [ (int) $product->get_image_id() ], $product->get_gallery_image_ids() ) );

	// При повторных обменах не плодим дубли. Проверяем это до поиска файла:
	// картинка из прошлого обмена уже есть на сайте, даже если в текущем
	// архиве её нет — удалять её из-за этого нельзя.
	foreach ( $attached_ids as $attached_id ) {
		if ( (string) get_post_meta( $attached_id, '_starter_1c_source_path', true ) === $source_key ) {
			return true;
		}
	}

	$real_dir = realpath( $session_dir );

	if ( ! $real_dir ) {
		starter_1c_log( 'import_catalog', 'error', sprintf( 'Сессионная директория не найдена: %s', $session_dir ) );
		return false;
	}

	$file_path = '';

	foreach ( starter_1c_relative_file_candidates( $relative_path ) as $candidate ) {
		$real_path = realpath( $session_dir . '/' . $candidate );

		if ( $real_path && str_starts_with( $real_path, $real_dir ) && is_file( $real_path ) ) {
			$file_path = $real_path;
			break;
		}
	}

	if ( '' === $file_path ) {
		starter_1c_log(
			'import_catalog',
			'error',
			sprintf( 'Картинка не найдена на диске для товара %d: %s', $product->get_id(), $relative_path )
		);
		return false;
	}

	$filename    = wp_basename( $file_path );
	$upload_dir  = wp_upload_dir();
	$target_path = $upload_dir['path'] . '/' . wp_unique_filename( $upload_dir['path'], $filename );

	if ( ! copy( $file_path, $target_path ) ) {
		starter_1c_log(
			'import_catalog',
			'error',
			sprintf( 'Не удалось скопировать картинку %s для товара %d', $relative_path, $product->get_id() )
		);
		return false;
	}

	$filetype   = wp_check_filetype( $target_path );
	$attachment = [
		'post_mime_type' => $filetype['type'],
		'post_title'     => sanitize_file_name( pathinfo( $filename, PATHINFO_FILENAME ) ),
		'post_status'    => 'inherit',
	];

	$attachment_id = wp_insert_attachment( $attachment, $target_path, $product->get_id() );

	if ( is_wp_error( $attachment_id ) ) {
		starter_1c_log(
			'import_catalog',
			'error',
			sprintf( 'wp_insert_attachment ошибка для товара %d: %s', $product->get_id(), $attachment_id->get_error_message() )
		);
		return false;
	}

	update_post_meta( $attachment_id, '_starter_1c_source_path', $source_key );

	// Во время импорта ресайт приостановлен, метаданные досчитает крон.
	if ( ! starter_1c_resizing_suspended() ) {
		require_once ABSPATH . 'wp-admin/includes/image.php';
		wp_update_attachment_metadata( $attachment_id, wp_generate_attachment_metadata( $attachment_id, $target_path ) );
	} else {
		update_post_meta( $attachment_id, '_starter_1c_needs_regen', 1 );
	}

	if ( ! $product->get_image_id() ) {
		$product->set_image_id( $attachment_id );
	} else {
		$gallery   = $product->get_gallery_image_ids();
		$gallery[] = $attachment_id;
		$product->set_gallery_image_ids( $gallery );
	}

	return true;
}

const STARTER_1C_REGEN_CRON_HOOK  = 'starter_1c_regenerate_images';
const STARTER_1C_REGEN_BATCH_SIZE = 50;

add_action( 'init', function (): void {
	if ( ! wp_next_scheduled( STARTER_1C_REGEN_CRON_HOOK ) ) {
		wp_schedule_event( time(), 'starter_1c_every_five_minutes', STARTER_1C_REGEN_CRON_HOOK );
	}
} );

add_filter( 'cron_schedules', function ( array $schedules ): array {
	$schedules['starter_1c_every_five_minutes'] = [
		'interval' => 5 * MINUTE_IN_SECONDS,
		'display'  => 'Каждые 5 минут (обмен с 1С)',
	];

	return $schedules;
} );

add_action( STARTER_1C_REGEN_CRON_HOOK, function (): void {
	$attachment_ids = get_posts( [
		'post_type'      => 'attachment',
		'post_status'    => 'inherit',
		'posts_per_page' => STARTER_1C_REGEN_BATCH_SIZE,
		'meta_key'       => '_starter_1c_needs_regen',
		'fields'         => 'ids',
		'orderby'        => 'ID',
		'order'          => 'ASC',
	] );

	if ( ! $attachment_ids ) {
		return;
	}

	require_once ABSPATH . 'wp-admin/includes/image.php';

	$done = 0;

	foreach ( $attachment_ids as $attachment_id ) {
		$file = get_attached_file( $attachment_id );

		if ( $file && file_exists( $file ) ) {
			wp_update_attachment_metadata( $attachment_id, wp_generate_attachment_metadata( $attachment_id, $file ) );
			++$done;
		}

		delete_post_meta( $attachment_id, '_starter_1c_needs_regen' );
	}

	starter_1c_log( 'image_regen', 'success', sprintf( 'Досчитаны размеры картинок после обмена: %d шт.', $done ) );
} );

const STARTER_1C_BATCH_SECONDS = 300;

// Лимит куска, который 1С видит в ответе mode=init. 100 МБ оказались
// слишком большими: nginx отдаёт 502 на отдельном запросе с крупным
// файлом. При 8 МБ 1С сама разобьёт большой файл на несколько запросов,
// а наш приёмник уже дописывает куски через FILE_APPEND.
const STARTER_1C_FILE_LIMIT = 8 * 1024 * 1024;

const STARTER_1C_HEARTBEAT_SECONDS = 10.0;

function starter_1c_heartbeat_message( string $event, string $message, float &$last_heartbeat ): void {
	$now = microtime( true );

	if ( $now - $last_heartbeat < STARTER_1C_HEARTBEAT_SECONDS ) {
		return;
	}

	$last_heartbeat = $now;

	starter_1c_log( $event, 'progress', $message . ' Память: ' . size_format( memory_get_peak_usage( true ) ) . '.' );
}

function starter_1c_heartbeat( string $event, int $index, float &$last_heartbeat ): void {
	starter_1c_heartbeat_message( $event, sprintf( 'Обрабатывается позиция №%d.', $index + 1 ), $last_heartbeat );
}

function starter_1c_process_import_file( string $file_path, string $session_dir, int $start_index ): array {
	$reader = new XMLReader();

	if ( ! $reader->open( $file_path ) ) {

		starter_1c_log( 'import_catalog', 'error', 'Не удалось открыть файл каталога для разбора: ' . basename( $file_path ) );
		return [ 'done' => true, 'next_index' => $start_index, 'created' => 0, 'updated' => 0, 'failed' => 0 ];
	}

	$deadline       = microtime( true ) + STARTER_1C_BATCH_SECONDS;
	$last_heartbeat = microtime( true ) - STARTER_1C_HEARTBEAT_SECONDS;

	$found_first = false;
	while ( $reader->read() ) {
		starter_1c_heartbeat_message( 'import_catalog', 'Ищем первый <Товар> в файле каталога.', $last_heartbeat );

		if ( microtime( true ) > $deadline ) {
			$reader->close();
			return [ 'done' => false, 'next_index' => $start_index, 'created' => 0, 'updated' => 0 ];
		}

		if ( 0 === $start_index && XMLReader::ELEMENT === $reader->nodeType && 'Каталог' === $reader->localName ) {
			$only_changes = $reader->getAttribute( 'СодержитТолькоИзменения' );

			if ( 'true' === $only_changes ) {
				starter_1c_mark_delta_catalog();
			}
		}

		if ( 0 === $start_index && XMLReader::ELEMENT === $reader->nodeType && 'Группы' === $reader->localName ) {
			$groups_node = simplexml_load_string( $reader->readOuterXml() );

			if ( $groups_node ) {
				starter_1c_import_groups( $groups_node );
			} else {
				starter_1c_log( 'import_catalog', 'error', 'Блок <Группы> не распознался как корректный XML — категории из этого файла не обновлены.' );
			}

			$reader->next();

			if ( XMLReader::ELEMENT === $reader->nodeType && 'Товар' === $reader->localName ) {
				$found_first = true;
				break;
			}

			continue;
		}

		if ( XMLReader::ELEMENT === $reader->nodeType && 'Товар' === $reader->localName ) {
			$found_first = true;
			break;
		}
	}

	if ( ! $found_first ) {
		$reader->close();
		return [ 'done' => true, 'next_index' => $start_index, 'created' => 0, 'updated' => 0 ];
	}

	for ( $skipped = 0; $skipped < $start_index; $skipped++ ) {
		if ( ! $reader->next( 'Товар' ) ) {
			$reader->close();
			return [ 'done' => true, 'next_index' => $start_index, 'created' => 0, 'updated' => 0 ];
		}
	}

	$index   = $start_index;
	$created = 0;
	$updated = 0;
	$failed  = 0;
	$done    = true;
	$images_attached = 0;

	$last_heartbeat = microtime( true ) - STARTER_1C_HEARTBEAT_SECONDS;

	do {
		if ( microtime( true ) > $deadline ) {
			$done = false;
			break;
		}

		starter_1c_heartbeat( 'import_catalog', $index, $last_heartbeat );

		$outer_xml = $reader->readOuterXml();
		$node      = simplexml_load_string( $outer_xml );

		if ( ! $node ) {

			starter_1c_log( 'import_catalog', 'error', sprintf( 'Позиция №%d в import.xml не распозналась как корректный XML, пропущена.', $index + 1 ) );
		}

		$result = $node ? starter_1c_import_product( $node, $session_dir, $deadline, $last_heartbeat, $images_attached ) : null;

		if ( is_array( $result ) ) {
			if ( $result['result'] === true ) {
				++$created;
			} elseif ( $result['result'] === false ) {
				++$updated;
			} else {
				++$failed;
			}
		} else {
			++$failed;
		}

		++$index;
	} while ( $reader->next( 'Товар' ) );

	$reader->close();

	starter_1c_log(
		'import_catalog',
		'progress',
		sprintf( 'Партия импорта завершена: создано %d, обновлено %d, ошибок %d, прикреплено картинок %d.', $created, $updated, $failed, $images_attached )
	);

	return [ 'done' => $done, 'next_index' => $index, 'created' => $created, 'updated' => $updated, 'failed' => $failed, 'images_attached' => $images_attached ];
}

function starter_1c_product_images( SimpleXMLElement $node ): array {
	$paths = [];

	// XPath через local-name(), а не xpath( 'Картинка' ): 1С часто отдаёт
	// документ с xmlns по умолчанию, и тогда обычный xpath по имени возвращает
	// пустой массив (при этом доступ вида $node->Ид продолжает работать).
	// Именно из-за этого товары импортировались, а картинки молча пропускались.
	foreach ( [ 'ОсновнаяКартинка', 'Картинка' ] as $tag ) {
		$images = $node->xpath( sprintf( './*[local-name()="%s"]', $tag ) );

		foreach ( $images ?: [] as $image ) {
			$path = trim( (string) $image );

			if ( '' !== $path && ! in_array( $path, $paths, true ) ) {
				$paths[] = $path;
			}
		}
	}

	return $paths;
}

function starter_1c_relative_file_candidates( string $relative_path ): array {
	$relative_path = str_replace( '\\', '/', trim( $relative_path ) );
	$candidates    = [];

	$clean = ltrim( $relative_path, '/' );

	if ( '' !== $clean ) {
		$candidates[] = $clean;
	}

	$segments = [];

	foreach ( explode( '/', $relative_path ) as $segment ) {
		if ( '' === $segment || '.' === $segment || '..' === $segment ) {
			continue;
		}

		// Файлы при приёме от 1С сохраняются через sanitize_file_name()
		// (см. starter_1c_safe_file_target), поэтому путь из <Картинка>
		// нужно проверять и в «санитизированном» виде — иначе картинки
		// с пробелами/кириллицей/спецсимволами в имени не находятся.
		$segments[] = sanitize_file_name( $segment );
	}

	if ( $segments ) {
		$sanitized = implode( '/', $segments );

		if ( ! in_array( $sanitized, $candidates, true ) ) {
			$candidates[] = $sanitized;
		}
	}

	return $candidates;
}

function starter_1c_import_product( SimpleXMLElement $node, string $session_dir, ?float $deadline = null, ?float &$last_heartbeat = null, int &$images_attached = 0 ): array {
	$product_1c_id = (string) $node->Ид;

	if ( ! $product_1c_id ) {
		return [ 'result' => null, 'images_attached' => 0 ];
	}

	$name = (string) $node->Наименование;

	$sku = (string) ( $node->Артикул ?? '' );

	try {
		$product = starter_1c_find_product( $product_1c_id );
		$is_new  = ! $product;

		if ( $is_new ) {
			$product = new WC_Product_Simple();
			$product->set_status( 'publish' );

			$product->set_stock_status( 'outofstock' );
		}

		// «Точечно»: как и в offers.xml, каталог тоже присылается целиком —
		// пишем в БД только если название/описание/категории реально
		// отличаются от того, что уже сохранено (для нового товара — всегда).
		$changed = $is_new;

		$unit = starter_1c_xml_unit( $node );

		if ( '' !== $unit ) {
			$product->update_meta_data( '_unit_label', $unit );
			$changed = true;

			starter_1c_log(
				'import_catalog',
				'progress',
				sprintf( 'Товар Ид=%s (ID=%d, «%s»): единица из 1С — «%s».', $product_1c_id, $product->get_id(), $name, $unit )
			);
		}

		if ( $product->get_name( 'edit' ) !== $name ) {
			$product->set_name( $name );
			$changed = true;
		}

		if ( isset( $node->Описание ) ) {
			$description = (string) $node->Описание;

			if ( $product->get_description( 'edit' ) !== $description ) {
				$product->set_description( $description );
				$changed = true;
			}
		}

		if ( ! $product->get_manage_stock( 'edit' ) ) {
			$product->set_manage_stock( true );
			$changed = true;
		}

		$category_ids = [];

		foreach ( $node->Группы->Ид ?? [] as $group_ref ) {
			$term_id = starter_1c_find_category_by_group_id( (string) $group_ref );

			if ( $term_id ) {
				$category_ids[] = $term_id;
			}
		}

		$category_ids = array_values( array_unique( $category_ids ) );
		$current_cats = $product->get_category_ids( 'edit' );

		// Категории затираем только если 1С реально прислала хоть одну
		// распознанную группу (у нового товара категорий ещё нет — пишем как
		// есть), либо у товара пока вообще нет категорий (висит в
		// «Без рубрики»). Если 1С группу не прислала/не сматчила, а на сайте
		// категория уже назначена (вручную или через импорт из таблицы) —
		// не трогаем, чтобы обмен не сбрасывал её в пустоту.
		if ( $category_ids || ! $current_cats ) {
			$sorted_new = $category_ids;
			$sorted_cur = $current_cats;
			sort( $sorted_new );
			sort( $sorted_cur );

			if ( $sorted_new !== $sorted_cur ) {
				$product->set_category_ids( $category_ids );
				$changed = true;
			}
		}

		$product_id = $changed ? $product->save() : $product->get_id();

		if ( ! $is_new ) {
			$product = wc_get_product( $product_id );
		}

		update_post_meta( $product_id, '_1c_product_id', $product_1c_id );
		starter_1c_remember_product_id( $product_1c_id, $product_id );
		starter_1c_mark_product_seen( $product_1c_id );

		$image_paths = starter_1c_product_images( $node );
		$attached_ok = 0;

		foreach ( $image_paths as $image_num => $image_path ) {
			if ( $deadline && microtime( true ) > $deadline ) {
				break;
			}

			if ( null !== $last_heartbeat ) {
				starter_1c_heartbeat_message(
					'import_catalog',
					sprintf( 'Товар Ид=%s («%s»): картинка №%d.', $product_1c_id, $name, $image_num + 1 ),
					$last_heartbeat
				);
			}

			if ( starter_1c_attach_image( $product, (string) $image_path, $session_dir ) ) {
				++$attached_ok;
			}

			$images_attached++;
			$changed = true;
		}

		// Синхронизируем картинки после прикрепления новых, чтобы не удалить
		// старые, если заменить их нечем (неполный архив 1С).
		if ( starter_1c_replace_product_images( $product, $image_paths, $attached_ok ) ) {
			$changed = true;
		}

		if ( $changed ) {
			$product->save();
		}

		return [ 'result' => $is_new, 'images_attached' => $images_attached ];
	} catch ( Throwable $e ) {

		starter_1c_log(
			'import_catalog',
			'error',
			sprintf( 'Пропущен товар Ид=%s («%s», артикул «%s»): %s', $product_1c_id, $name, $sku, $e->getMessage() )
		);

		return [ 'result' => null, 'images_attached' => $images_attached ];
	}
}

function starter_1c_process_offers_file( string $file_path, int $start_index ): array {
	$reader = new XMLReader();

	if ( ! $reader->open( $file_path ) ) {
		starter_1c_log( 'import_offers', 'error', 'Не удалось открыть файл цен/остатков для разбора: ' . basename( $file_path ) );
		return [ 'done' => true, 'next_index' => $start_index, 'updated' => 0, 'skipped' => 0 ];
	}

	$deadline       = microtime( true ) + STARTER_1C_BATCH_SECONDS;
	$last_heartbeat = microtime( true ) - STARTER_1C_HEARTBEAT_SECONDS;

	$warehouse_names = [];

	$found_first = false;
	while ( $reader->read() ) {
		starter_1c_heartbeat_message( 'import_offers', 'Ищем первое <Предложение> в файле цен/остатков.', $last_heartbeat );

		if ( microtime( true ) > $deadline ) {
			$reader->close();
			return [ 'done' => false, 'next_index' => $start_index, 'updated' => 0, 'skipped' => 0 ];
		}

		if ( XMLReader::ELEMENT !== $reader->nodeType ) {
			continue;
		}

		// В начале offers.xml 1С присылает справочник складов:
		// <Склады><Склад><Ид>…</Ид><Наименование>…</Наименование></Склад>…
		// Остатки по складам в предложениях ссылаются на этот Ид, поэтому
		// собираем карту Ид → название до первого <Предложение>.
		if ( 'Склад' === $reader->localName ) {
			$warehouse_node = simplexml_load_string( $reader->readOuterXml() );

			if ( $warehouse_node ) {
				$id_nodes       = $warehouse_node->xpath( './*[local-name()="Ид"]' ) ?: [];
				$warehouse_id   = $id_nodes ? trim( (string) $id_nodes[0] ) : '';
				$warehouse_name = starter_1c_node_text( $warehouse_node );

				if ( '' !== $warehouse_id && '' !== $warehouse_name ) {
					$warehouse_names[ $warehouse_id ] = $warehouse_name;
				}
			}

			continue;
		}

		if ( 'Предложение' === $reader->localName ) {
			$found_first = true;
			break;
		}
	}

	if ( ! $found_first ) {
		$reader->close();
		return [ 'done' => true, 'next_index' => $start_index, 'updated' => 0, 'skipped' => 0 ];
	}

	for ( $i = 0; $i < $start_index; $i++ ) {
		if ( ! $reader->next( 'Предложение' ) ) {
			$reader->close();
			return [ 'done' => true, 'next_index' => $start_index, 'updated' => 0, 'skipped' => 0 ];
		}
	}

	$index   = $start_index;
	$updated = 0;
	$skipped = 0;
	$done    = true;

	$last_heartbeat = microtime( true ) - STARTER_1C_HEARTBEAT_SECONDS;

	do {
		if ( microtime( true ) > $deadline ) {
			$done = false;
			break;
		}

		starter_1c_heartbeat( 'import_offers', $index, $last_heartbeat );

		$node = simplexml_load_string( $reader->readOuterXml() );

		if ( ! $node ) {
			starter_1c_log( 'import_offers', 'error', sprintf( 'Позиция №%d в offers.xml не распозналась как корректный XML, пропущена.', $index + 1 ) );
		}

		if ( $node && starter_1c_import_offer( $node, $warehouse_names ) ) {
			++$updated;
		} else {
			++$skipped;
		}

		++$index;
	} while ( $reader->next( 'Предложение' ) );

	$reader->close();

	return [ 'done' => $done, 'next_index' => $index, 'updated' => $updated, 'skipped' => $skipped ];
}

function starter_1c_node_text( ?SimpleXMLElement $node ): string {
	if ( null === $node ) {
		return '';
	}

	// В 1С единица может быть как простым текстом (<Единица>пог.м.</Единица>),
	// так и структурой с <Наименование>. Приведение всей структуры к строке
	// склеивает дочерние значения, поэтому сначала берём именно Наименование.
	foreach ( [ 'Наименование', 'ПолноеНаименование', 'Значение' ] as $child_name ) {
		if ( ! isset( $node->$child_name ) ) {
			continue;
		}

		$value = trim( (string) $node->$child_name );

		if ( '' === $value ) {
			foreach ( [ 'Наименование', 'Значение' ] as $deep_name ) {
				if ( isset( $node->$child_name->$deep_name ) ) {
					$value = trim( (string) $node->$child_name->$deep_name );

					if ( '' !== $value ) {
						break;
					}
				}
			}
		}

		if ( '' !== $value ) {
			return $value;
		}
	}

	return trim( (string) $node );
}

/**
 * Приводит единицу из 1С к короткой подписи сайта.
 *
 * 1С передаёт «БазоваяЕдиница» кодами ОКЕИ и атрибутами:
 * <БазоваяЕдиница Код="796" НаименованиеПолное="штук" МеждународноеСокращение="PCE">.
 * Текстовое содержимое при этом пустое, поэтому старый разбор через текст
 * всегда давал пустоту и единица на сайте не обновлялась.
 */
function starter_1c_normalize_unit_name( string $raw ): string {
	$value = trim( (string) preg_replace( '/\s+/u', ' ', $raw ) );

	if ( '' === $value ) {
		return '';
	}

	$codes = [
		'796' => 'шт',
		'055' => 'м²',
		'736' => 'рулон',
		'018' => 'пог.м',
		'778' => 'уп.',
		'113' => 'м³',
		'006' => 'м',
		'166' => 'кг',
		'168' => 'т',
	];

	if ( isset( $codes[ $value ] ) ) {
		return $codes[ $value ];
	}

	$lower = mb_strtolower( $value, 'UTF-8' );

	if ( preg_match( '/^(?:шт|штук)/u', $lower ) ) {
		return 'шт';
	}

	if ( preg_match( '/квадратн|кв\.?\s*м|^м2$|^м²$/u', $lower ) ) {
		return 'м²';
	}

	if ( preg_match( '/погонн|^пог\.?\s*м$/u', $lower ) ) {
		return 'пог.м';
	}

	if ( preg_match( '/кубическ|^м3$|^м³$/u', $lower ) ) {
		return 'м³';
	}

	if ( preg_match( '/тонн/u', $lower ) ) {
		return 'т';
	}

	if ( preg_match( '/килограмм|^кг$/u', $lower ) ) {
		return 'кг';
	}

	if ( preg_match( '/рулон/u', $lower ) ) {
		return 'рулон';
	}

	if ( preg_match( '/упаков|^уп\.?$/u', $lower ) ) {
		return 'уп.';
	}

	if ( preg_match( '/^метр$|^м$/u', $lower ) ) {
		return 'м';
	}

	// Описательные подписи («за полотно», «за рулон») оставляем как есть.
	return $value;
}

/**
 * Читает единицу из конкретного узла. Сначала атрибуты (так присылает
 * каталог 1С), затем текст (так приходят offers.xml и старые выгрузки).
 */
function starter_1c_unit_from_element( ?SimpleXMLElement $element ): string {
	if ( null === $element ) {
		return '';
	}

	$attributes = $element->attributes();

	$full = trim( (string) ( $attributes->{'НаименованиеПолное'} ?? '' ) );

	if ( '' !== $full ) {
		return starter_1c_normalize_unit_name( $full );
	}

	$text = starter_1c_node_text( $element );

	if ( '' !== $text ) {
		// Чистый код ОКЕИ («796») расшифровываем, а текстовую подпись
		// («пог.м.», «за полотно») сохраняем в исходном виде.
		if ( preg_match( '/^\d+$/', trim( $text ) ) ) {
			return starter_1c_normalize_unit_name( trim( $text ) );
		}

		return $text;
	}

	$code = trim( (string) ( $attributes->{'Код'} ?? '' ) );

	if ( '' !== $code ) {
		return starter_1c_normalize_unit_name( $code );
	}

	$intl = trim( (string) ( $attributes->{'МеждународноеСокращение'} ?? '' ) );

	return '' !== $intl ? $intl : '';
}

function starter_1c_xml_unit( SimpleXMLElement $node ): string {
	// Сохраняем единицу измерения в том виде, в котором её прислала 1С
	// («пог.м.», «за полотно», «за м²» и т.п.). Нормализация в код нужна
	// только при выгрузке заказа обратно в 1С — см. starter_1c_product_unit().
	$unit_names = [ 'Единица', 'ЕдиницаИзмерения', 'ОсновнаяЕдиница', 'БазоваяЕдиница', 'ЕдиницаДляОтчетов' ];

	foreach ( $unit_names as $unit_name ) {
		$unit = starter_1c_unit_from_element( $node->$unit_name ?? null );

		if ( '' !== $unit ) {
			return $unit;
		}
	}

	foreach ( $node->Цены->Цена ?? [] as $price_node ) {
		foreach ( $unit_names as $unit_name ) {
			$unit = starter_1c_unit_from_element( $price_node->$unit_name ?? null );

			if ( '' !== $unit ) {
				return $unit;
			}
		}
	}

	// Единица для отчётов может приходить в блоке <Свойства> — например,
	// <Свойство><Наименование>Единица для отчетов</Наименование>
	// <Значение>пог.м.</Значение></Свойство>.
	foreach ( $node->Свойства->Свойство ?? [] as $property ) {
		$property_name = starter_1c_node_text( $property->Наименование ?? null );

		if ( ! preg_match( '/единиц|отчет|учет|измерен/ui', $property_name ) ) {
			continue;
		}

		$unit = starter_1c_node_text( $property->Значение ?? null );

		if ( '' !== $unit ) {
			return $unit;
		}
	}

	return '';
}

function starter_1c_unit_is_code( string $unit ): bool {
	return (bool) preg_match(
		'/^(?:шт\.?|штук[аи]?|м²|м2|кв\.?\s*м|м³|м3|м|пог\.?\s*м|кг|г|л|мл|т|тонн[аы]?|рулон|уп\.?|упаковка|упаковку)$/ui',
		trim( $unit )
	);
}

/**
 * Название склада из узла 1С. Склад может быть текстом, структурой с
 * <Наименование> или пустым тегом с Ид, который расшифровывается по
 * справочнику <Склады>.
 */
function starter_1c_warehouse_name( SimpleXMLElement $node, array $warehouse_names = [] ): string {
	$name = starter_1c_node_text( $node );

	if ( '' !== $name ) {
		return $name;
	}

	$attributes = $node->attributes();

	foreach ( [ 'Наименование', 'НаименованиеПолное', 'Название' ] as $attribute ) {
		$value = trim( (string) ( $attributes[ $attribute ] ?? '' ) );

		if ( '' !== $value ) {
			return $value;
		}
	}

	// 1С в offers.xml пишет <Склад ИдСклада="…" КоличествоНаСкладе="…"/>,
	// а в справочнике <Склады> — <Склад><Ид>…</Ид><Наименование>…</Наименование>.
	$warehouse_id = '';

	foreach ( [ 'ИдСклада', 'Ид' ] as $attribute ) {
		$warehouse_id = trim( (string) ( $attributes[ $attribute ] ?? '' ) );

		if ( '' !== $warehouse_id ) {
			break;
		}
	}

	if ( '' === $warehouse_id ) {
		$id_nodes = $node->xpath( './*[local-name()="Ид"]' ) ?: [];
		$warehouse_id = $id_nodes ? trim( (string) $id_nodes[0] ) : '';
	}

	return '' !== $warehouse_id && isset( $warehouse_names[ $warehouse_id ] ) ? $warehouse_names[ $warehouse_id ] : '';
}

/**
 * Склады предложения с положительным остатком.
 *
 * Поддерживает два формата 1С CommerceML:
 *   <Склад Ид="…" Количество="5"/>
 *   <Остатки><Остаток><Склад>Название</Склад><Количество>5</Количество></Остаток></Остатки>
 *
 * @return array<string, float> Название склада → количество.
 */
function starter_1c_offer_warehouses( SimpleXMLElement $node, array $warehouse_names = [] ): array {
	$warehouses = [];

	$stock_nodes = $node->xpath( './*[local-name()="Склад"]' ) ?: [];

	foreach ( $stock_nodes as $warehouse_node ) {
		$name = starter_1c_warehouse_name( $warehouse_node, $warehouse_names );

		if ( '' === $name ) {
			continue;
		}

		$attributes = $warehouse_node->attributes();
		$quantity   = null;

		foreach ( [ 'КоличествоНаСкладе', 'Количество' ] as $attribute ) {
			if ( isset( $attributes[ $attribute ] ) ) {
				$quantity = (float) str_replace( ',', '.', trim( (string) $attributes[ $attribute ] ) );
				break;
			}
		}

		if ( null !== $quantity && $quantity <= 0 ) {
			continue;
		}

		$warehouses[ $name ] = ( $warehouses[ $name ] ?? 0.0 ) + (float) $quantity;
	}

	$stock_rows = $node->xpath( './*[local-name()="Остатки"]/*[local-name()="Остаток"]' ) ?: [];

	foreach ( $stock_rows as $stock_node ) {
		$warehouse_nodes = $stock_node->xpath( './*[local-name()="Склад"]' ) ?: [];

		if ( ! $warehouse_nodes ) {
			continue;
		}

		$name = starter_1c_warehouse_name( $warehouse_nodes[0], $warehouse_names );
		$qty_nodes = $stock_node->xpath( './*[local-name()="Количество"]' ) ?: [];
		$quantity  = $qty_nodes ? (float) str_replace( ',', '.', trim( (string) $qty_nodes[0] ) ) : 0.0;

		if ( '' === $name || $quantity <= 0 ) {
			continue;
		}

		$warehouses[ $name ] = ( $warehouses[ $name ] ?? 0.0 ) + $quantity;
	}

	return $warehouses;
}

/**
 * Есть ли в предложении данные о складах (даже если остатки нулевые).
 */
function starter_1c_offer_has_warehouse_data( SimpleXMLElement $node ): bool {
	if ( $node->xpath( './*[local-name()="Склад"]' ) ) {
		return true;
	}

	$stock_rows = $node->xpath( './*[local-name()="Остатки"]/*[local-name()="Остаток"]' ) ?: [];

	foreach ( $stock_rows as $stock_node ) {
		if ( $stock_node->xpath( './*[local-name()="Склад"]' ) ) {
			return true;
		}
	}

	return false;
}

function starter_1c_import_offer( SimpleXMLElement $node, array $warehouse_names = [] ): bool {
	$product_1c_id = (string) $node->Ид;
	$product       = $product_1c_id ? starter_1c_find_product( $product_1c_id ) : null;

	if ( ! $product ) {
		return false;
	}

	try {
		// «Точечно»: 1С присылает offers.xml целиком при каждом обмене, но
		// подавляющее большинство товаров в нём не меняются — сверяем новые
		// значения со старыми и пишем в БД (product->save()) только когда
		// что-то реально изменилось, а не при каждом проходе по файлу.
		$changed = false;

		if ( starter_1c_offer_has_warehouse_data( $node ) ) {
			$warehouses      = starter_1c_offer_warehouses( $node, $warehouse_names );
			$warehouse_label = implode( ', ', array_keys( $warehouses ) );

			if ( (string) get_post_meta( $product->get_id(), '_1c_warehouse', true ) !== $warehouse_label ) {
				$product->update_meta_data( '_1c_warehouse', $warehouse_label );
				$changed = true;
			}
		}

		$unit = starter_1c_xml_unit( $node );

		if ( '' !== $unit ) {
			// offers.xml часто содержит короткий код единицы («шт», «м²»),
			// а catalog.xml — развёрнутую подпись («за полотно»). Не даём
			// короткому коду затирать уже загруженную из 1С подпись.
			$current_unit = (string) get_post_meta( $product->get_id(), '_unit_label', true );

			// Каталог 1С — источник истины по коду единицы. offers.xml не должен
			// затирать конкретную единицу («м²») общим кодом «шт», иначе плитка
			// снова начнёт продаваться в штуках. Обновляем, только если единицы
			// ещё нет или offers прислал развёрнутую подпись.
			if ( '' === $current_unit || ! starter_1c_unit_is_code( $unit ) ) {
				$product->update_meta_data( '_unit_label', $unit );
				$changed = true;

				starter_1c_log(
					'import_offers',
					'progress',
					sprintf( 'Товар Ид=%s (ID=%d): единица из offers.xml — «%s», сохранена.', $product_1c_id, $product->get_id(), $unit )
				);
			} else {
				starter_1c_log(
					'import_offers',
					'progress',
					sprintf( 'Товар Ид=%s (ID=%d): единица «%s» не заменила «%s» (короткий код не затирает подпись).', $product_1c_id, $product->get_id(), $unit, $current_unit )
				);
			}
		}

		$price = null;
		foreach ( $node->Цены->Цена ?? [] as $price_node ) {
			$price = (float) str_replace( ',', '.', (string) $price_node->ЦенаЗаЕдиницу );
			break;
		}

		if ( null !== $price && $price > 0 ) {
			$current_price = (float) $product->get_regular_price( 'edit' );

			if ( abs( $current_price - $price ) > 0.001 ) {
				$product->set_regular_price( (string) $price );
				$product->set_price( $product->is_on_sale( 'edit' ) ? $product->get_sale_price( 'edit' ) : $product->get_regular_price( 'edit' ) );
				$changed = true;
			}
		}

		$qty = null;

		if ( isset( $node->Остатки->Остаток ) ) {
			$qty = 0.0;

			foreach ( $node->Остатки->Остаток as $stock_node ) {
				$qty += (float) str_replace( ',', '.', (string) $stock_node->Количество );
			}
		} elseif ( isset( $node->Количество ) ) {
			$qty = (float) str_replace( ',', '.', (string) $node->Количество );
		}

		if ( null !== $qty ) {
			$current_qty    = (float) $product->get_stock_quantity( 'edit' );
			$current_status = $product->get_stock_status( 'edit' );
			$new_status     = $qty > 0 ? 'instock' : 'outofstock';

			if ( abs( $current_qty - $qty ) > 0.001 || $current_status !== $new_status ) {
				$product->set_stock_quantity( $qty );
				$product->set_stock_status( $new_status );
				$changed = true;
			}
		}

		if ( $changed ) {
			$product->save();
		}

		return true;
	} catch ( Throwable $e ) {

		starter_1c_log( 'import_offers', 'error', sprintf( 'Пропущено предложение Ид=%s: %s', $product_1c_id, $e->getMessage() ) );

		return false;
	}
}

add_action( 'template_redirect', function (): void {
	if ( ! get_query_var( STARTER_1C_QUERY_VAR ) ) {
		return;
	}

	if ( ! function_exists( 'WC' ) ) {
		starter_1c_fail( 'WooCommerce недоступен' );
	}

	if ( function_exists( 'set_time_limit' ) ) {
		@set_time_limit( 0 );
	}

	$type = $_GET['type'] ?? '';
	$type = explode( '?', $type )[0];
	$mode = $_GET['mode'] ?? '';
	$mode = explode( '?', $mode )[0];

	starter_1c_register_fatal_logger( $mode ?: 'unknown' );

	// Раньше здесь ставили 4096M. На виртуальном хостинге это приводило к
	// тому, что PHP съедал всю память процесса и mod_fcgid убивал его
	// (в логе nginx: «End of script output before headers: index.php»).
	// Лимит из php.ini (1024M) и так достаточно велик для обмена.
	if ( function_exists( 'ini_set' ) ) {
		@ini_set( 'memory_limit', '1024M' );
	}

	if ( ! in_array( $type, [ 'catalog', 'sale' ], true ) ) {

		starter_1c_log( 'reject', 'error', 'Неподдерживаемый type=' . $type );
		starter_1c_fail( 'Поддерживается обмен товарами (type=catalog) и заказами (type=sale)' );
	}

	if ( '' === $mode || 'checkauth' === $mode ) {
		[ $auth_login ] = starter_1c_basic_auth_credentials();

		if ( ! starter_1c_authenticate() ) {
			starter_1c_log( 'checkauth', 'error', 'Неверный логин или пароль (' . ( $auth_login ?: '—' ) . ')' );
			header( 'WWW-Authenticate: Basic realm="1C exchange"' );
			starter_1c_send( 'failure', 401 );
		}

		if ( ! session_id() ) {
			session_start();
		}

		starter_1c_log( 'checkauth', 'success', 'Тип: ' . $type . '. Пользователь: ' . ( $auth_login ?: '—' ) );
		starter_1c_exchange_mark_running();

		starter_1c_send( "success\n" . session_name() . "\n" . session_id() );
	}

	if ( ! session_id() ) {
		session_start();
	}

	if ( ! starter_1c_authenticate() ) {
		starter_1c_log( $mode, 'error', 'Запрос без действующей авторизации' );
		header( 'WWW-Authenticate: Basic realm="1C exchange"' );
		starter_1c_send( 'failure', 401 );
	}

	// Сессия уже запущена — теперь sid в логе показывает реальный идентификатор.
	starter_1c_log(
		'request',
		'progress',
		sprintf(
			'Входящий запрос: type=%s, mode=%s, filename=%s, sid=%s, bytes=%s.',
			$type ?: '—',
			$mode ?: '—',
			(string) ( $_GET['filename'] ?? '—' ),
			session_id() ?: '—',
			size_format( (int) ( $_SERVER['CONTENT_LENGTH'] ?? 0 ) )
		)
	);

	starter_1c_exchange_mark_running();

	$session_dir = starter_1c_upload_dir() . '/' . session_id();
	wp_mkdir_p( $session_dir );

	try {
		if ( 'sale' === $type ) {
			starter_1c_handle_sale_exchange_mode( $mode, $session_dir );
		} else {
			starter_1c_handle_exchange_mode( $mode, $session_dir );
		}
	} catch ( Throwable $e ) {
		starter_1c_log(
			$mode ?: 'unknown',
			'error',
			sprintf( 'Необработанное исключение (%s): %s в %s:%d', get_class( $e ), $e->getMessage(), $e->getFile(), $e->getLine() )
		);
		starter_1c_fail( 'Внутренняя ошибка обмена: ' . $e->getMessage() );
	}
} );

/**
 * При zip=yes 1С присылает весь комплект одним архивом (возможно, кусками).
 * Распаковываем его только на этапе import — к этому моменту все куски
 * уже дописаны в файл. Внутри архива берутся только безопасные файлы:
 * starter_1c_safe_file_target() проверяет расширение и путь.
 */
function starter_1c_unpack_archives( string $session_dir ): void {
	if ( ! class_exists( 'ZipArchive' ) ) {
		starter_1c_log( 'file', 'error', 'ZipArchive недоступен — архив 1С не распакован.' );
		return;
	}

	foreach ( glob( $session_dir . '/*.zip' ) as $archive ) {
		$zip = new ZipArchive();

		if ( true !== $zip->open( $archive ) ) {
			starter_1c_log( 'file', 'error', 'Не удалось открыть архив 1С: ' . basename( $archive ) );
			continue;
		}

		$unpacked = 0;

		for ( $i = 0; $i < $zip->numFiles; $i++ ) {
			$target = starter_1c_safe_file_target( (string) $zip->getNameIndex( $i ), $session_dir );

			if ( ! $target ) {
				continue;
			}

			$data = $zip->getFromIndex( $i );

			if ( false === $data ) {
				continue;
			}

			wp_mkdir_p( dirname( $target ) );

			if ( false !== file_put_contents( $target, $data ) ) {
				$unpacked++;
			}
		}

		$zip->close();
		@unlink( $archive );

		starter_1c_log(
			'file',
			'success',
			sprintf( 'Архив 1С «%s» распакован: файлов %d.', basename( $archive ), $unpacked )
		);
	}
}

function starter_1c_handle_exchange_mode( string $mode, string $session_dir ): void {
	switch ( $mode ) {
		case 'init':
			starter_1c_log( 'init', 'success', 'Новый обмен начат. Размер куска файла: ' . size_format( STARTER_1C_FILE_LIMIT ) );
			// Архив вместо тысяч отдельных POST-запросов: на виртуальном
			// хостинге mod_fcgid убивал PHP-процессы на LONG-сессиях загрузки.
			starter_1c_send( "zip=yes\nfile_limit=" . STARTER_1C_FILE_LIMIT );
			break;

		case 'file':
			$filename_raw = (string) ( $_GET['filename'] ?? '' );
			$target       = starter_1c_safe_file_target( $filename_raw, $session_dir );

			if ( ! $target ) {
				starter_1c_log( 'file', 'error', 'Недопустимое имя файла: ' . $filename_raw );
				starter_1c_fail( 'Недопустимое имя файла' );
			}

			wp_mkdir_p( dirname( $target ) );

			// Если 1С перестал получать ответы, в логе останется последний
			// «Входящий запрос», но будет не видно, дошёл ли ответ до неё.
			$request_completed = false;
			register_shutdown_function( static function () use ( &$request_completed, $filename_raw, $target ): void {
				if ( $request_completed ) {
					return;
				}

				starter_1c_log(
					'file',
					'error',
					sprintf(
						'Приём файла «%s» прервался до ответа success (на диске: %s).',
						$filename_raw,
						is_file( $target ) ? size_format( (int) filesize( $target ) ) : 'нет файла'
					)
				);
			} );

			$written = file_put_contents( $target, file_get_contents( 'php://input' ), FILE_APPEND );

			if ( false === $written ) {
				starter_1c_log( 'file', 'error', 'Не удалось записать файл: ' . $filename_raw );
				starter_1c_fail( 'Не удалось записать файл' );
			}

			$bytes = filesize( $target );

			if ( 'xml' === strtolower( pathinfo( $filename_raw, PATHINFO_EXTENSION ) ) ) {
				starter_1c_log( 'file', 'success', $filename_raw . ' (' . size_format( (int) $bytes ) . ')' );
			} else {

				$counter_key = 'starter_1c_images_received_' . session_id();
				$count       = (int) get_transient( $counter_key ) + 1;
				set_transient( $counter_key, $count, HOUR_IN_SECONDS );

				$heartbeat_key  = 'starter_1c_images_heartbeat_' . session_id();
				$last_heartbeat = (float) get_transient( $heartbeat_key );

				if ( microtime( true ) - $last_heartbeat >= STARTER_1C_HEARTBEAT_SECONDS ) {
					set_transient( $heartbeat_key, microtime( true ), HOUR_IN_SECONDS );
					starter_1c_log( 'file', 'progress', sprintf( 'Получено файлов картинок: %d.', $count ) );
				}
			}

			$request_completed = true;
			starter_1c_send( 'success' );
			break;

		case 'import':
			$filename = (string) ( $_GET['filename'] ?? '' );

			// Архив мог прийти кусками — к моменту import он уже полный.
			starter_1c_unpack_archives( $session_dir );

			// Если 1С попросила импортировать сам архив, берём XML из него.
			if ( 'zip' === strtolower( pathinfo( $filename, PATHINFO_EXTENSION ) ) ) {
				foreach ( [ 'import0_1.xml', 'import.xml', 'offers0_1.xml', 'offers.xml' ] as $candidate ) {
					if ( is_file( $session_dir . '/' . $candidate ) ) {
						$filename = $candidate;
						break;
					}
				}
			}

			$file = $session_dir . '/' . basename( $filename );

			if ( ! is_file( $file ) ) {
				starter_1c_log( 'import', 'error', 'Файл для импорта не найден: ' . $filename );
				starter_1c_fail( 'Файл для импорта не найден: ' . $filename );
			}

			$is_offers    = str_contains( $filename, 'offers' );
			$progress_key = 'starter_1c_progress_' . session_id() . '_' . sanitize_key( $filename );
			$progress     = get_transient( $progress_key );

			if ( ! is_array( $progress ) ) {
				$progress = [ 'index' => 0, 'created' => 0, 'updated' => 0, 'skipped' => 0, 'failed' => 0 ];
			}

			$enabled = $is_offers ? starter_1c_setting( 'offers_import_enabled' ) : starter_1c_setting( 'catalog_import_enabled' );

			if ( ! $enabled ) {
				delete_transient( $progress_key );
				starter_1c_log(
					$is_offers ? 'import_offers' : 'import_catalog',
					'success',
					sprintf( 'Файл: %s. Пропущен — %s отключён в настройках обмена.', $filename, $is_offers ? 'импорт цен/остатков' : 'импорт каталога' )
				);
				starter_1c_send( 'success' );
			}

			try {

				starter_1c_resizing_suspended( ! $is_offers );

				$batch = $is_offers
					? starter_1c_process_offers_file( $file, $progress['index'] )
					: starter_1c_process_import_file( $file, $session_dir, $progress['index'] );

				starter_1c_resizing_suspended( false );
			} catch ( Throwable $e ) {
				starter_1c_resizing_suspended( false );
				delete_transient( $progress_key );
				starter_1c_log(
					$is_offers ? 'import_offers' : 'import_catalog',
					'error',
					sprintf(
						'Файл: %s. Остановлено на позиции №%d (%s): %s в %s:%d. Пик памяти: %s.',
						$filename,
						$progress['index'] + 1,
						get_class( $e ),
						$e->getMessage(),
						$e->getFile(),
						$e->getLine(),
						size_format( memory_get_peak_usage( true ) )
					)
				);
				starter_1c_fail( 'Ошибка импорта: ' . $e->getMessage() );
			}

			$progress['index']    = $batch['next_index'];
			$progress['created'] += $batch['created'] ?? 0;
			$progress['updated'] += $batch['updated'] ?? 0;
			$progress['skipped'] += $batch['skipped'] ?? 0;
			$progress['failed']  += $batch['failed'] ?? 0;
			$event                = $is_offers ? 'import_offers' : 'import_catalog';

			if ( ! $batch['done'] ) {

				starter_1c_log(
					$event,
					'progress',
					sprintf(
						'Файл: %s. Обработано пока: %d. Память: %s. Продолжаем следующим запросом от 1С…',
						$filename,
						$progress['index'],
						size_format( memory_get_peak_usage( true ) )
					),
					$progress['created'],
					$progress['updated']
				);

				set_transient( $progress_key, $progress, HOUR_IN_SECONDS );
				starter_1c_exchange_mark_running();
				starter_1c_send( 'progress' );
			}

			delete_transient( $progress_key );

			if ( $is_offers ) {
				starter_1c_log(
					$event,
					'success',
					sprintf( 'Файл: %s. Всего предложений: %d. Пропущено (нет такого товара на сайте): %d.', $filename, $progress['index'], $progress['skipped'] ),
					0,
					$progress['updated']
				);
			} else {
				starter_1c_log(
					$event,
					'success',
					sprintf( 'Файл: %s. Всего позиций: %d. Пропущено с ошибкой: %d (детали — отдельными строками выше).', $filename, $progress['index'], $progress['failed'] ),
					$progress['created'],
					$progress['updated']
				);

				// 1С не всегда присылает mode=complete после каталога (бывает,
				// что 1С закрывает сеанс без этого шага) — поэтому удаляем
				// пропавшие из выгрузки товары сразу здесь, как только файл
				// каталога разобран целиком, не дожидаясь complete.
				starter_1c_delete_missing_products( session_id() );
			}

			starter_1c_send( 'success' );
			break;

		case 'complete':

			starter_1c_delete_missing_products( session_id() );

			starter_1c_rrmdir( $session_dir );

			starter_1c_log( 'complete', 'success' );
			starter_1c_exchange_mark_finished();

			starter_1c_send( 'success' );
			break;

		default:
			starter_1c_log( $mode, 'error', 'Неизвестный режим' );
			starter_1c_fail( 'Неизвестный режим: ' . $mode );
	}
}

const STARTER_1C_ORDER_EXPORT_FLAG = '_starter_1c_export_needed';
const STARTER_1C_LATEST_ORDER_XML_TRANSIENT = 'starter_1c_latest_order_xml';

function starter_1c_store_latest_order_xml( string $xml ): void {
	set_transient( STARTER_1C_LATEST_ORDER_XML_TRANSIENT, $xml, DAY_IN_SECONDS );
}

add_action( 'admin_post_starter_1c_download_latest_order_xml', function (): void {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		wp_die( 'Недостаточно прав для скачивания выгрузки заказов.', '', [ 'response' => 403 ] );
	}

	check_admin_referer( 'starter_1c_download_latest_order_xml' );

	$xml = get_transient( STARTER_1C_LATEST_ORDER_XML_TRANSIENT );

	if ( ! is_string( $xml ) || '' === trim( $xml ) ) {
		wp_die( 'Файл выгрузки ещё не создан. Запустите обмен заказами из 1С и повторите попытку.', '', [ 'response' => 404 ] );
	}

	nocache_headers();
	header( 'Content-Type: application/xml; charset=UTF-8' );
	header( 'Content-Disposition: attachment; filename="orders-export.xml"' );
	header( 'Content-Length: ' . strlen( $xml ) );
	echo $xml;
	exit;
} );

add_action( 'woocommerce_order_status_changed', function ( int $order_id ): void {
	if ( ! starter_1c_setting( 'order_export_enabled' ) ) {
		return;
	}

	$order = wc_get_order( $order_id );

	if ( $order ) {
		$order->update_meta_data( STARTER_1C_ORDER_EXPORT_FLAG, '1' );
		$order->save_meta_data();
	}
} );

add_action( 'woocommerce_checkout_order_processed', function ( int $order_id ): void {
	if ( ! starter_1c_setting( 'order_export_enabled' ) ) {
		return;
	}

	$order = wc_get_order( $order_id );

	if ( $order ) {
		$order->update_meta_data( STARTER_1C_ORDER_EXPORT_FLAG, '1' );
		$order->save_meta_data();
	}
} );

function starter_1c_order_counterparty_guid( WC_Order $order ): string {
	$user_id = $order->get_customer_id();

	if ( $user_id ) {
		$guid = get_user_meta( $user_id, '_starter_1c_counterparty_guid', true );

		if ( $guid ) {
			return $guid;
		}

		$guid = wp_generate_uuid4();
		update_user_meta( $user_id, '_starter_1c_counterparty_guid', $guid );

		return $guid;
	}

	$guid = $order->get_meta( '_starter_1c_counterparty_guid' );

	if ( $guid ) {
		return $guid;
	}

	$guid = wp_generate_uuid4();
	$order->update_meta_data( '_starter_1c_counterparty_guid', $guid );
	$order->save_meta_data();

	return $guid;
}

function starter_1c_order_external_id( WC_Order $order ): string {
	$guid = $order->get_meta( '_starter_1c_order_guid' );

	if ( $guid ) {
		return $guid;
	}

	$guid = wp_generate_uuid4();
	$order->update_meta_data( '_starter_1c_order_guid', $guid );
	$order->save_meta_data();

	return $guid;
}

function starter_1c_product_guid( WC_Product $product ): string {
	$guid = $product->get_meta( '_1c_product_id' );

	if ( $guid ) {
		return $guid;
	}

	$guid = $product->get_meta( '_starter_1c_product_guid' );

	if ( $guid ) {
		return $guid;
	}

	$guid = wp_generate_uuid4();
	$product->update_meta_data( '_starter_1c_product_guid', $guid );
	$product->save_meta_data();

	return $guid;
}

const STARTER_1C_ORDER_EXPORT_LIMIT = 200;

function starter_1c_product_unit( WC_Product $product ): string {
	$unit_label = (string) get_post_meta( $product->get_id(), '_unit_label', true );
	$category_names = wc_get_product_terms( $product->get_id(), 'product_cat', [ 'fields' => 'names' ] );

	return starter_product_unit_code( $unit_label, $category_names, $product->get_name() );
}

function starter_1c_build_sale_query_xml(): string {
	global $wpdb;

	$order_ids = wc_get_orders( [
		'status'   => 'any',
		'limit'    => STARTER_1C_ORDER_EXPORT_LIMIT,
		'orderby'  => 'ID',
		'order'    => 'ASC',
		'return'   => 'ids',
		'meta_key' => STARTER_1C_ORDER_EXPORT_FLAG,
		'meta_value' => '1',
	] );

	$dom = new DOMDocument( '1.0', 'UTF-8' );
	$dom->formatOutput = true;

	$root = $dom->createElement( 'КоммерческаяИнформация' );
	$root->setAttribute( 'ВерсияСхемы', '2.10' );
	$root->setAttribute( 'ДатаФормирования', wp_date( 'Y-m-d\TH:i:s' ) );
	$dom->appendChild( $root );

	$exported_ids = [];

	foreach ( $order_ids as $order_id ) {
		$order = wc_get_order( $order_id );

		if ( ! $order ) {
			continue;
		}

		$document = $dom->createElement( 'Документ' );

		$append = static function ( DOMDocument $dom, DOMElement $parent, string $name, string $value ): void {
			$el = $dom->createElement( $name );
			$el->appendChild( $dom->createTextNode( $value ) );
			$parent->appendChild( $el );
		};

		$append( $dom, $document, 'Ид', starter_1c_order_external_id( $order ) );
		$append( $dom, $document, 'Номер', $order->get_order_number() );
		$append( $dom, $document, 'Дата', $order->get_date_created() ? $order->get_date_created()->date( 'Y-m-d' ) : wp_date( 'Y-m-d' ) );
		$append( $dom, $document, 'ХозОперация', 'Заказ товара' );
		$append( $dom, $document, 'Роль', 'Продавец' );
		$append( $dom, $document, 'Валюта', $order->get_currency() );
		$append( $dom, $document, 'Курс', '1' );
		$append( $dom, $document, 'Сумма', (string) $order->get_total() );

		$counterparties = $dom->createElement( 'Контрагенты' );
		$counterparty   = $dom->createElement( 'Контрагент' );

		$name = trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() );
		$name = '' !== $name ? $name : $order->get_billing_company();
		$name = '' !== $name ? $name : ( 'Заказ №' . $order->get_order_number() );

		$append( $dom, $counterparty, 'Ид', starter_1c_order_counterparty_guid( $order ) );
		$append( $dom, $counterparty, 'Наименование', $name );
		$append( $dom, $counterparty, 'ПолноеНаименование', $name );
		$append( $dom, $counterparty, 'Роль', 'Покупатель' );

		$contacts = $dom->createElement( 'Контакты' );

		if ( $order->get_billing_phone() ) {
			$contact = $dom->createElement( 'Контакт' );
			$append( $dom, $contact, 'Тип', 'Телефон' );
			$append( $dom, $contact, 'Значение', $order->get_billing_phone() );
			$contacts->appendChild( $contact );
		}

		if ( $order->get_billing_email() ) {
			$contact = $dom->createElement( 'Контакт' );
			$append( $dom, $contact, 'Тип', 'Почта' );
			$append( $dom, $contact, 'Значение', $order->get_billing_email() );
			$contacts->appendChild( $contact );
		}

		$counterparty->appendChild( $contacts );

		$address_parts = array_filter( [
			$order->get_shipping_address_1() ?: $order->get_billing_address_1(),
			$order->get_shipping_city() ?: $order->get_billing_city(),
		] );

		if ( $address_parts ) {
			// В CommerceML адрес контрагента — составной элемент, а не текст
			// внутри <Адрес>. Если положить строку напрямую, 1С адрес не
			// читает (и вместе с ним может не создать нового партнёра),
			// поэтому передаём его через <Представление>.
			$address_el = $dom->createElement( 'Адрес' );
			$address_view = $dom->createElement( 'Представление' );
			$address_view->appendChild( $dom->createTextNode( implode( ', ', $address_parts ) ) );
			$address_el->appendChild( $address_view );
			$counterparty->appendChild( $address_el );
		}

		$counterparties->appendChild( $counterparty );
		$document->appendChild( $counterparties );

		$items = $dom->createElement( 'Товары' );

		foreach ( $order->get_items() as $item ) {
			if ( ! $item instanceof WC_Order_Item_Product ) {
				continue;
			}

			$product = $item->get_product();

			if ( ! $product ) {
				continue;
			}

			$item_el = $dom->createElement( 'Товар' );

			// Единица измерения позиции («м²» для плитки/ламината, «шт» для позиций в штуках) —
			// 1С получает количество и цену уже в этой принятой единице.
			$append( $dom, $item_el, 'Ид', starter_1c_product_guid( $product ) );
			$append( $dom, $item_el, 'Наименование', $item->get_name() );
			$append( $dom, $item_el, 'Единица', starter_1c_product_unit( $product ) );
			$append( $dom, $item_el, 'Количество', (string) $item->get_quantity() );
			$append( $dom, $item_el, 'ЦенаЗаЕдиницу', $item->get_quantity() ? (string) round( $item->get_total() / $item->get_quantity(), 2 ) : '0' );
			$append( $dom, $item_el, 'Сумма', (string) $item->get_total() );

			$tax_rates = $dom->createElement( 'СтавкиНалогов' );
			$tax       = $dom->createElement( 'Налог' );
			$append( $dom, $tax, 'Наименование', 'НДС' );
			$append( $dom, $tax, 'Ставка', '0%' );
			$tax_rates->appendChild( $tax );
			$item_el->appendChild( $tax_rates );

			$items->appendChild( $item_el );
		}

		$document->appendChild( $items );

		$append( $dom, $document, 'Оплачено', $order->is_paid() ? (string) $order->get_total() : '0' );

		$root->appendChild( $document );
		$exported_ids[] = $order_id;
	}

	if ( $exported_ids ) {
		set_transient( 'starter_1c_sale_exported_' . session_id(), $exported_ids, HOUR_IN_SECONDS );
	}

	starter_1c_log(
		'export_orders',
		'success',
		sprintf( 'Передано заказов в этом запросе: %d. Результат создания/обновления подтверждает 1С отдельно.', count( $exported_ids ) )
	);

	return $dom->saveXML();
}

function starter_1c_mark_orders_exported(): void {
	$key       = 'starter_1c_sale_exported_' . session_id();
	$order_ids = get_transient( $key );

	if ( ! is_array( $order_ids ) || ! $order_ids ) {
		return;
	}

	foreach ( $order_ids as $order_id ) {
		$order = wc_get_order( $order_id );

		if ( $order ) {
			$order->delete_meta_data( STARTER_1C_ORDER_EXPORT_FLAG );
			$order->save_meta_data();
		}
	}

	delete_transient( $key );

	starter_1c_log( 'export_orders', 'success', sprintf( '1С подтвердила приём заказов: %d.', count( $order_ids ) ) );
}

function starter_1c_handle_sale_import_file( string $filename_raw, string $session_dir ): string {
	$target = starter_1c_safe_file_target( $filename_raw, $session_dir );

	if ( ! $target ) {
		throw new InvalidArgumentException( 'Недопустимое имя файла обратного обмена заказами.' );
	}

	if ( ! is_file( $target ) || ! is_readable( $target ) ) {
		throw new RuntimeException( 'Файл обратного обмена заказами не найден или недоступен для чтения: ' . basename( $target ) );
	}

	$size = filesize( $target );

	if ( false === $size || 0 === $size ) {
		throw new RuntimeException( 'Файл обратного обмена заказами пуст или не удалось определить его размер: ' . basename( $target ) );
	}

	starter_1c_log(
		'import',
		'success',
		sprintf( 'Файл %s получен; обратный импорт заказов из 1С не применяется (настроен односторонний обмен сайт → 1С).', basename( $target ) )
	);

	return 'success';
}

function starter_1c_handle_sale_exchange_mode( string $mode, string $session_dir ): void {
	switch ( $mode ) {
		case 'init':
			starter_1c_log( 'init', 'success', 'Новый обмен заказами начат. Размер куска файла: ' . size_format( STARTER_1C_FILE_LIMIT ) );
			starter_1c_send( "zip=no\nfile_limit=" . STARTER_1C_FILE_LIMIT );
			break;

		case 'file':
			$filename_raw = (string) ( $_GET['filename'] ?? '' );
			$target       = starter_1c_safe_file_target( $filename_raw, $session_dir );

			if ( ! $target ) {
				starter_1c_log( 'file', 'error', 'Недопустимое имя файла: ' . $filename_raw );
				starter_1c_fail( 'Недопустимое имя файла' );
			}

			wp_mkdir_p( dirname( $target ) );
			file_put_contents( $target, file_get_contents( 'php://input' ), FILE_APPEND );

			starter_1c_send( 'success' );
			break;

		case 'query':
			if ( ! starter_1c_setting( 'order_export_enabled' ) ) {
				starter_1c_log( 'export_orders', 'success', 'Экспорт заказов отключён в настройках обмена — отправлен пустой список.' );

				$dom = new DOMDocument( '1.0', 'UTF-8' );
				$root = $dom->createElement( 'КоммерческаяИнформация' );
				$root->setAttribute( 'ВерсияСхемы', '2.10' );
				$root->setAttribute( 'ДатаФормирования', wp_date( 'Y-m-d\TH:i:s' ) );
				$dom->appendChild( $root );

				$xml = $dom->saveXML();
				starter_1c_store_latest_order_xml( $xml );
				starter_1c_send( $xml );
			}

			$xml = starter_1c_build_sale_query_xml();
			starter_1c_store_latest_order_xml( $xml );
			starter_1c_send( $xml );
			break;

		case 'import':
			$filename = (string) ( $_GET['filename'] ?? '' );
			starter_1c_send( starter_1c_handle_sale_import_file( $filename, $session_dir ) );
			break;

		case 'success':
			starter_1c_mark_orders_exported();
			starter_1c_send( 'success' );
			break;

		case 'complete':
			starter_1c_rrmdir( $session_dir );
			starter_1c_log( 'complete', 'success' );
			starter_1c_exchange_mark_finished();
			starter_1c_send( 'success' );
			break;

		default:
			starter_1c_log( $mode, 'error', 'Неизвестный режим (обмен заказами)' );
			starter_1c_fail( 'Неизвестный режим: ' . $mode );
	}
}
