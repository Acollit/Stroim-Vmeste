<?php

defined( 'ABSPATH' ) || exit;

const STARTER_SHEET_URL         = 'https://docs.google.com/spreadsheets/d/1AKCRIQSu0EkTM4mDyALIa1P_1AeVsKfEj5R6E0TMLag/export?format=csv';
const STARTER_SHEET_CRON_HOOK   = 'starter_sheet_import_tick';
const STARTER_SHEET_BATCH_SIZE  = 15;
const STARTER_SHEET_RUNNING_KEY = 'starter_sheet_import_running';
const STARTER_SHEET_CANCEL_KEY  = 'starter_sheet_import_cancel';
const STARTER_SHEET_PROGRESS_KEY = 'starter_sheet_import_progress';

function starter_sheet_log_table(): string {
	global $wpdb;
	return $wpdb->prefix . 'starter_sheet_import_log';
}

add_action( 'init', function (): void {
	$version = '1';

	if ( get_option( 'starter_sheet_log_table_version' ) === $version ) {
		return;
	}

	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';

	$table           = starter_sheet_log_table();
	$charset_collate = $wpdb->get_charset_collate();

	dbDelta( "CREATE TABLE {$table} (
		id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
		created_at DATETIME NOT NULL,
		event VARCHAR(40) NOT NULL,
		status VARCHAR(20) NOT NULL,
		message TEXT NOT NULL,
		PRIMARY KEY (id),
		KEY created_at (created_at)
	) {$charset_collate};" );

	update_option( 'starter_sheet_log_table_version', $version );
}, 15 );

function starter_sheet_log( string $event, string $status, string $message = '' ): void {
	global $wpdb;

	$wpdb->insert( starter_sheet_log_table(), [
		'created_at' => current_time( 'mysql', true ),
		'event'      => $event,
		'status'     => $status,
		'message'    => $message,
	] );

	$table = starter_sheet_log_table();
	$wpdb->query( "DELETE FROM {$table} WHERE id NOT IN (SELECT id FROM (SELECT id FROM {$table} ORDER BY id DESC LIMIT 200) keep_ids)" );
}

function starter_sheet_import_dir(): string {
	$dir = wp_upload_dir()['basedir'] . '/sheet-import';
	wp_mkdir_p( $dir );
	return $dir;
}

function starter_sheet_import_file(): string {
	return starter_sheet_import_dir() . '/current.csv';
}

function starter_sheet_default_progress(): array {
	return [
		'offset'     => 0,
		'total'      => 0,
		'processed'  => 0,
		'updated'    => 0,
		'categories_updated' => 0,
		'attributes_updated' => 0,
		'skipped'    => 0,
		'not_found'  => 0,
		'no_change'  => 0,
		'errors'     => 0,
		'error_log'  => [],
		'started_at' => 0,
	];
}

function starter_sheet_get_progress(): array {
	$progress = get_option( STARTER_SHEET_PROGRESS_KEY, [] );
	return array_merge( starter_sheet_default_progress(), is_array( $progress ) ? $progress : [] );
}

function starter_sheet_save_progress( array $progress ): void {
	update_option( STARTER_SHEET_PROGRESS_KEY, $progress, false );
}

function starter_sheet_is_running(): bool {
	return (bool) get_transient( STARTER_SHEET_RUNNING_KEY );
}

function starter_sheet_normalize_header( array $header ): array {
	$aliases = [
		'Артикул (SKU)'                => 'SKU',
		'Категории (все, через |)'     => 'Категории',
		'Количество на складе'         => 'Остаток',
		'Наименование'                 => 'Название',
		'Название товара'              => 'Название',
		'НаименованиеТовара'           => 'Название',
		'Name'                         => 'Название',
	];

	return array_map( static fn( $column ) => $aliases[ $column ] ?? $column, $header );
}

function starter_sheet_validate_csv( string $csv ) {
	$handle = fopen( 'php://temp/maxmemory:1048576', 'r+' );

	if ( false === $handle || false === fwrite( $handle, $csv ) ) {
		if ( is_resource( $handle ) ) {
			fclose( $handle );
		}

		return new WP_Error( 'csv_unreadable', 'Не удалось прочитать CSV-файл.' );
	}

	rewind( $handle );
	$header = fgetcsv( $handle, 0, ',', '"', '' );
	fclose( $handle );

	if ( ! is_array( $header ) || ! $header ) {
		return new WP_Error( 'csv_header_missing', 'В CSV-файле не найдена строка заголовков.' );
	}

	$header[0] = preg_replace( '/^\xEF\xBB\xBF/', '', (string) $header[0] );
	$header    = array_map( static fn( $column ) => trim( (string) $column ), $header );
	$header    = starter_sheet_normalize_header( $header );

	if ( count( $header ) !== count( array_unique( $header ) ) ) {
		return new WP_Error( 'csv_duplicate_headers', 'В CSV-файле есть повторяющиеся названия колонок.' );
	}

	if ( ! in_array( 'ID', $header, true ) && ! in_array( 'SKU', $header, true ) && ! in_array( 'Ссылка', $header, true ) && ! in_array( 'Название', $header, true ) ) {
		return new WP_Error( 'csv_missing_column', 'Нужна хотя бы одна колонка для поиска товара: «ID», «SKU»/«Артикул (SKU)», «Ссылка» или «Название»/«НаименованиеТовара».' );
	}

	$updatable_columns = [ 'Категории', 'Категория', 'Подкатегория', 'Уровень4', 'Уровень3', 'Характеристики', 'Описание', 'Фото', 'Регулярная цена', 'Текущая цена', 'Остаток' ];

	if ( ! array_intersect( $updatable_columns, $header ) ) {
		return new WP_Error( 'csv_no_updatable_columns', 'В таблице нет ни одной колонки с данными для обновления (категории, характеристики, описание, фото, цены, остаток).' );
	}

	$has_category    = in_array( 'Категория', $header, true );
	$has_subcategory = in_array( 'Подкатегория', $header, true );

	if ( $has_category !== $has_subcategory ) {
		return new WP_Error( 'csv_incomplete_categories', 'Для обновления категорий нужны обе колонки: «Категория» и «Подкатегория» (или одна колонка «Категории»).' );
	}

	return $header;
}

function starter_sheet_is_xlsx( string $path ): bool {
	$handle = fopen( $path, 'rb' );

	if ( false === $handle ) {
		return false;
	}

	$signature = fread( $handle, 4 );
	fclose( $handle );

	return "PK\x03\x04" === $signature;
}

function starter_sheet_strip_xml_namespace_prefixes( string $xml ): string {
	return (string) preg_replace( '/<(\/?)[a-zA-Z0-9]+:/', '<$1', $xml );
}

function starter_sheet_xlsx_to_csv( string $path ) {
	if ( ! class_exists( 'ZipArchive' ) ) {
		return new WP_Error( 'xlsx_unsupported', 'На сервере нет расширения PHP zip — не удалось прочитать .xlsx.' );
	}

	$zip = new ZipArchive();

	if ( true !== $zip->open( $path ) ) {
		return new WP_Error( 'xlsx_unreadable', 'Не удалось открыть .xlsx-файл (повреждён или это не Excel-файл).' );
	}

	$shared_strings = [];
	$strings_xml    = $zip->getFromName( 'xl/sharedStrings.xml' );

	if ( false !== $strings_xml ) {
		$strings_dom = simplexml_load_string( starter_sheet_strip_xml_namespace_prefixes( $strings_xml ) );

		if ( false !== $strings_dom ) {
			foreach ( $strings_dom->si as $si ) {

				$text = isset( $si->t ) ? (string) $si->t : '';

				if ( '' === $text && isset( $si->r ) ) {
					foreach ( $si->r as $run ) {
						$text .= (string) $run->t;
					}
				}

				$shared_strings[] = $text;
			}
		}
	}

	$sheet_name = null;
	foreach ( [ 'xl/worksheets/sheet1.xml' ] as $candidate ) {
		if ( false !== $zip->locateName( $candidate ) ) {
			$sheet_name = $candidate;
			break;
		}
	}

	if ( null === $sheet_name ) {
		for ( $i = 0; $i < $zip->numFiles; $i++ ) {
			$entry = $zip->getNameIndex( $i );
			if ( $entry && preg_match( '#^xl/worksheets/sheet\d+\.xml$#', $entry ) ) {
				$sheet_name = $entry;
				break;
			}
		}
	}

	$sheet_xml = $sheet_name ? $zip->getFromName( $sheet_name ) : false;
	$zip->close();

	if ( false === $sheet_xml ) {
		return new WP_Error( 'xlsx_missing_sheet', 'В .xlsx-файле не найден лист с данными.' );
	}

	$sheet_dom = simplexml_load_string( starter_sheet_strip_xml_namespace_prefixes( $sheet_xml ) );

	if ( false === $sheet_dom ) {
		return new WP_Error( 'xlsx_invalid_xml', 'Не удалось разобрать XML внутри .xlsx-файла.' );
	}

	$out_handle = fopen( 'php://temp/maxmemory:5242880', 'r+' );

	foreach ( $sheet_dom->sheetData->row as $row_node ) {
		$cells        = [];
		$column_index = 0;

		foreach ( $row_node->c as $cell_node ) {

			$ref = (string) $cell_node['r'];
			if ( preg_match( '/^([A-Z]+)/', $ref, $m ) ) {
				$column_index = starter_sheet_column_letters_to_index( $m[1] );
			}

			$type  = (string) $cell_node['t'];
			$value = isset( $cell_node->v ) ? (string) $cell_node->v : '';

			if ( 's' === $type ) {
				$value = $shared_strings[ (int) $value ] ?? '';
			} elseif ( 'inlineStr' === $type ) {
				$value = isset( $cell_node->is->t ) ? (string) $cell_node->is->t : '';
			}

			if ( preg_match( '/^-?\d+\.0$/', $value ) ) {

				$value = substr( $value, 0, -2 );
			}

			$cells[ $column_index ] = $value;
			$column_index++;
		}

		if ( ! $cells ) {
			continue;
		}

		$max_index = max( array_keys( $cells ) );
		$ordered   = [];

		for ( $i = 0; $i <= $max_index; $i++ ) {
			$ordered[] = $cells[ $i ] ?? '';
		}

		fputcsv( $out_handle, $ordered, ',', '"', '' );
	}

	rewind( $out_handle );
	$csv = stream_get_contents( $out_handle );
	fclose( $out_handle );

	if ( '' === trim( (string) $csv ) ) {
		return new WP_Error( 'xlsx_empty', 'В .xlsx-файле не нашлось строк с данными.' );
	}

	return $csv;
}

function starter_sheet_column_letters_to_index( string $letters ): int {
	$index = 0;

	foreach ( str_split( $letters ) as $letter ) {
		$index = $index * 26 + ( ord( $letter ) - ord( 'A' ) + 1 );
	}

	return $index - 1;
}

function starter_sheet_csv_row_count( string $csv ): int {
	$handle = fopen( 'php://temp/maxmemory:1048576', 'r+' );

	if ( false === $handle || false === fwrite( $handle, $csv ) ) {
		if ( is_resource( $handle ) ) {
			fclose( $handle );
		}

		return 0;
	}

	rewind( $handle );
	fgetcsv( $handle, 0, ',', '"', '' );
	$count = 0;

	while ( false !== fgetcsv( $handle, 0, ',', '"', '' ) ) {
		$count++;
	}

	fclose( $handle );

	return $count;
}

function starter_sheet_parse_attributes( string $raw ): array {
	$attributes = [];
	$position   = 0;

	foreach ( preg_split( '/\r\n|\r|\n/', $raw ) as $line ) {
		$line = trim( $line );

		if ( '' === $line || ! str_contains( $line, ':' ) ) {
			continue;
		}

		[ $name, $value ] = array_map( 'trim', explode( ':', $line, 2 ) );

		if ( '' === $name || '' === $value || 'Артикул' === $name ) {
			continue;
		}

		$attribute = new WC_Product_Attribute();
		$attribute->set_id( 0 );
		$attribute->set_name( $name );
		$attribute->set_options( [ $value ] );
		$attribute->set_position( $position++ );
		$attribute->set_visible( true );
		$attribute->set_variation( false );

		$attributes[] = $attribute;
	}

	return $attributes;
}

function starter_sheet_get_category_id( string $name, int $parent_id = 0 ): int {
	$terms = get_terms( [
		'taxonomy'   => 'product_cat',
		'hide_empty' => false,
		'parent'     => $parent_id,
		'name'       => $name,
	] );

	if ( is_wp_error( $terms ) ) {
		throw new RuntimeException( $terms->get_error_message() );
	}

	foreach ( $terms as $term ) {
		if ( $name === $term->name && $parent_id === (int) $term->parent ) {
			return (int) $term->term_id;
		}
	}

	$result = wp_insert_term( $name, 'product_cat', [ 'parent' => $parent_id ] );

	if ( is_wp_error( $result ) ) {
		if ( 'term_exists' === $result->get_error_code() ) {
			$existing_id = (int) $result->get_error_data();
			$existing    = get_term( $existing_id, 'product_cat' );

			if ( $existing && ! is_wp_error( $existing ) && $name === $existing->name && $parent_id === (int) $existing->parent ) {
				return $existing_id;
			}
		}

		throw new RuntimeException( $result->get_error_message() );
	}

	return (int) $result['term_id'];
}

function starter_sheet_update_product_category( WC_Product $product, array $row ): bool {
	$category    = trim( (string) ( $row['Категория'] ?? '' ) );
	$subcategory = trim( (string) ( $row['Подкатегория'] ?? '' ) );

	if ( '' === $category && '' === $subcategory ) {
		return false;
	}

	if ( '' === $category || '' === $subcategory ) {
		throw new InvalidArgumentException( 'У товара заполнена только одна из колонок категории.' );
	}

	$parent_id = starter_sheet_get_category_id( $category );
	$child_id  = starter_sheet_get_category_id( $subcategory, $parent_id );
	$current   = $product->get_category_ids();

	if ( [ $child_id ] === $current ) {
		return false;
	}

	$product->set_category_ids( [ $child_id ] );

	return true;
}

function starter_sheet_update_product_categories_flat( WC_Product $product, array $row ): bool {
	$raw = trim( (string) ( $row['Категории'] ?? '' ) );

	if ( '' === $raw ) {
		return false;
	}

	$names = array_values( array_filter(
		array_map( 'trim', explode( '|', $raw ) ),
		static fn( string $name ): bool => '' !== $name && 'uncategorized' !== mb_strtolower( $name )
	) );

	if ( ! $names ) {
		return false;
	}

	$ids = [];
	foreach ( $names as $name ) {
		$ids[] = starter_sheet_get_category_id( $name );
	}
	$ids = array_values( array_unique( $ids ) );
	sort( $ids );

	$current = $product->get_category_ids();
	sort( $current );

	if ( $ids === $current ) {
		return false;
	}

	$product->set_category_ids( $ids );

	return true;
}

/**
 * Поддержка формата «Уровень4, Уровень3»: Уровень4 — родительская категория,
 * Уровень3 — дочерняя; товар относим к дочерней (так же, как для пары
 * «Категория»+«Подкатегория»). Колонки «СамыйВерхнийУровень» и «ПапкаТовара»
 * в построение цепочки не участвуют.
 */
function starter_sheet_update_product_category_path( WC_Product $product, array $row ): bool {
	$parent_name = trim( (string) ( $row['Уровень4'] ?? '' ) );
	$child_name  = trim( (string) ( $row['Уровень3'] ?? '' ) );

	if ( '' === $parent_name || '' === $child_name ) {
		return false;
	}

	$parent_id = starter_sheet_get_category_id( $parent_name );
	$child_id  = starter_sheet_get_category_id( $child_name, $parent_id );

	$current = $product->get_category_ids();

	if ( [ $child_id ] === $current ) {
		return false;
	}

	$product->set_category_ids( [ $child_id ] );

	return true;
}

function starter_sheet_apply_categories( WC_Product $product, array $row ): bool {
	if ( array_key_exists( 'Уровень4', $row ) && array_key_exists( 'Уровень3', $row ) ) {
		return starter_sheet_update_product_category_path( $product, $row );
	}

	if ( array_key_exists( 'Категории', $row ) ) {
		return starter_sheet_update_product_categories_flat( $product, $row );
	}

	if ( array_key_exists( 'Категория', $row ) || array_key_exists( 'Подкатегория', $row ) ) {
		return starter_sheet_update_product_category( $product, $row );
	}

	return false;
}

function starter_sheet_update_product_pricing( WC_Product $product, array $row ): bool {
	$changed = false;

	if ( array_key_exists( 'Регулярная цена', $row ) ) {
		$regular = trim( str_replace( ',', '.', (string) $row['Регулярная цена'] ) );

		if ( '' !== $regular && is_numeric( $regular ) && $product->get_regular_price() !== $regular ) {
			$product->set_regular_price( $regular );
			$changed = true;
		}
	}

	if ( array_key_exists( 'Текущая цена', $row ) ) {
		$current = trim( str_replace( ',', '.', (string) $row['Текущая цена'] ) );
		$regular = (string) $product->get_regular_price();

		$sale = ( '' !== $current && is_numeric( $current ) && $current !== $regular ) ? $current : '';

		if ( $product->get_sale_price() !== $sale ) {
			$product->set_sale_price( $sale );
			$changed = true;
		}
	}

	if ( array_key_exists( 'Остаток', $row ) ) {
		$stock = trim( (string) $row['Остаток'] );

		if ( '' !== $stock && is_numeric( $stock ) ) {
			$stock = (float) $stock;

			if ( ! $product->get_manage_stock() || (float) $product->get_stock_quantity() !== $stock ) {
				$product->set_manage_stock( true );
				$product->set_stock_quantity( $stock );
				$changed = true;
			}
		}
	}

	return $changed;
}

function starter_sheet_attach_image( WC_Product $product, string $url ): bool {
	$url = trim( $url );

	if ( '' === $url || ! wp_http_validate_url( $url ) ) {
		return false;
	}

	$current_id = $product->get_image_id();
	if ( $current_id && get_post_meta( $current_id, '_starter_sheet_source_url', true ) === $url ) {
		return false;
	}

	wp_raise_memory_limit( 'image' );

	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';

	$tmp_file = download_url( $url, 20 );

	if ( is_wp_error( $tmp_file ) ) {
		return false;
	}

	$filename = sanitize_file_name( wp_basename( parse_url( $url, PHP_URL_PATH ) ?: 'photo.jpg' ) );
	if ( ! preg_match( '/\.[a-z0-9]{2,4}$/i', $filename ) ) {
		$filename .= '.jpg';
	}

	$file_array = [
		'name'     => $filename,
		'tmp_name' => $tmp_file,
	];

	$attachment_id = media_handle_sideload( $file_array, $product->get_id() );

	if ( is_wp_error( $attachment_id ) ) {
		@unlink( $tmp_file );
		return false;
	}

	update_post_meta( $attachment_id, '_starter_sheet_source_url', $url );
	update_post_meta( $attachment_id, '_starter_sheet_imported', 1 );

	if ( $current_id && get_post_meta( $current_id, '_starter_sheet_imported', true ) ) {
		wp_delete_attachment( $current_id, true );
	}

	$product->set_image_id( $attachment_id );

	return true;
}

function starter_sheet_find_product( array $row ): ?WC_Product {
	$id = (int) ( $row['ID'] ?? 0 );

	if ( $id && 'product' === get_post_type( $id ) ) {
		$product = wc_get_product( $id );
		if ( $product ) {
			return $product;
		}
	}

	$sku = trim( $row['SKU'] ?? '' );
	if ( '' !== $sku ) {
		$product_id = wc_get_product_id_by_sku( $sku );
		if ( $product_id ) {
			return wc_get_product( $product_id );
		}
	}

	$url = trim( $row['Ссылка'] ?? '' );
	if ( '' !== $url ) {
		$product_id = url_to_postid( $url );
		if ( $product_id && 'product' === get_post_type( $product_id ) ) {
			return wc_get_product( $product_id );
		}
	}

	$name = trim( $row['Название'] ?? '' );
	if ( '' !== $name ) {
		$matches = get_posts( [
			'post_type'      => 'product',
			'post_status'    => 'any',
			'title'          => $name,
			'posts_per_page' => 2,
			'fields'         => 'ids',
			'orderby'        => 'ID',
			'order'          => 'ASC',
		] );

		if ( 1 === count( $matches ) ) {
			return wc_get_product( $matches[0] );
		}
	}

	return null;
}

function starter_sheet_process_row( array $row, array &$progress ): void {
	$product = starter_sheet_find_product( $row );

	if ( ! $product ) {
		$progress['skipped']++;
		$progress['not_found']++;
		$progress['error_log'][] = sprintf(
			'Не найден товар: ID=%s, SKU=%s, Название="%s".',
			$row['ID'] ?? '',
			$row['SKU'] ?? '',
			$row['Название'] ?? ''
		);
		$progress['error_log'] = array_slice( $progress['error_log'], -50 );
		return;
	}

	try {
		$changed            = false;
		$category_changed   = false;
		$attributes_changed = false;

		if ( starter_sheet_apply_categories( $product, $row ) ) {
			$category_changed = true;
			$changed          = true;
		}

		if ( starter_sheet_update_product_pricing( $product, $row ) ) {
			$changed = true;
		}

		$description = trim( $row['Описание'] ?? '' );
		if ( '' !== $description && $product->get_description() !== $description ) {
			$product->set_description( $description );
			$changed = true;
		}

		$characteristics = trim( $row['Характеристики'] ?? '' );
		if ( '' !== $characteristics ) {
			$attributes = starter_sheet_parse_attributes( $characteristics );
			if ( $attributes ) {
				$product->set_attributes( $attributes );
				$attributes_changed = true;
				$changed            = true;
			}
		}

		if ( starter_sheet_attach_image( $product, $row['Фото'] ?? '' ) ) {
			$changed = true;
		}

		if ( $changed ) {
			$product->save();
			$progress['updated']++;
			$progress['categories_updated'] += (int) $category_changed;
			$progress['attributes_updated'] += (int) $attributes_changed;
		} else {
			$progress['skipped']++;
			$progress['no_change']++;

			$wanted_category = trim( (string) ( $row['Категории'] ?? '' ) );
			if ( '' !== $wanted_category && ! $category_changed ) {
				$progress['error_log'][] = sprintf(
					'Категория не изменилась (уже такая): ID=%s, SKU=%s, Название="%s", Категории="%s".',
					$row['ID'] ?? '',
					$row['SKU'] ?? '',
					$row['Название'] ?? '',
					$wanted_category
				);
				$progress['error_log'] = array_slice( $progress['error_log'], -50 );
			}
		}
	} catch ( Throwable $e ) {
		$progress['errors']++;
		$progress['error_log'][] = sprintf( 'ID=%s (SKU=%s): %s', $row['ID'] ?? '', $row['SKU'] ?? '', $e->getMessage() );
		$progress['error_log']   = array_slice( $progress['error_log'], -50 );
	}
}

function starter_sheet_run_batch(): string {
	if ( get_transient( STARTER_SHEET_CANCEL_KEY ) ) {
		delete_transient( STARTER_SHEET_CANCEL_KEY );
		delete_transient( STARTER_SHEET_RUNNING_KEY );
		starter_sheet_log( 'cancel', 'error', 'Импорт отменён вручную.' );
		return 'cancelled';
	}

	$file = starter_sheet_import_file();

	if ( ! is_readable( $file ) ) {
		delete_transient( STARTER_SHEET_RUNNING_KEY );
		starter_sheet_log( 'tick', 'error', 'Файл таблицы не найден — импорт остановлен.' );
		return 'missing_file';
	}

	$progress = starter_sheet_get_progress();

	set_time_limit( 120 );

	$handle = fopen( $file, 'rb' );

	if ( false === $handle ) {
		delete_transient( STARTER_SHEET_RUNNING_KEY );
		starter_sheet_log( 'tick', 'error', 'Не удалось открыть CSV-файл для обработки.' );
		return 'missing_file';
	}

	fseek( $handle, $progress['offset'] );

	$header = $progress['header'] ?? null;
	if ( null === $header ) {
		rewind( $handle );
		$header             = fgetcsv( $handle, 0, ',', '"', '' );
		$header[0]          = preg_replace( '/^\xEF\xBB\xBF/', '', (string) ( $header[0] ?? '' ) );
		$header             = array_map( static fn( $column ) => trim( (string) $column ), $header );
		$header             = starter_sheet_normalize_header( $header );
		$progress['header'] = $header;
		$progress['offset'] = ftell( $handle );
	}

	$done    = false;
	$row_num = 0;

	while ( $row_num < STARTER_SHEET_BATCH_SIZE ) {
		$data = fgetcsv( $handle, 0, ',', '"', '' );

		if ( false === $data ) {
			$done = true;
			break;
		}

		if ( count( $data ) !== count( $header ) ) {
			$progress['errors']++;
			$progress['error_log'][] = sprintf( 'Строка %d: число колонок не совпадает с заголовком.', $progress['processed'] + 2 );
			$progress['error_log']   = array_slice( $progress['error_log'], -50 );
			$progress['processed']++;
			$progress['offset'] = ftell( $handle );
			starter_sheet_save_progress( $progress );
			$row_num++;
			continue;
		}

		$row = array_combine( $header, $data );
		starter_sheet_process_row( $row, $progress );
		$progress['processed']++;
		$row_num++;

		$progress['offset'] = ftell( $handle );
		starter_sheet_save_progress( $progress );
	}

	fclose( $handle );
	starter_sheet_save_progress( $progress );

	if ( $done ) {
		delete_transient( STARTER_SHEET_RUNNING_KEY );
		starter_sheet_log(
			'complete',
			'success',
			sprintf(
				'Готово. Обработано: %d, обновлено: %d, категорий обновлено: %d, атрибутов обновлено: %d, пропущено: %d (товар не найден: %d, найден, но менять нечего: %d), ошибок: %d.',
				$progress['processed'],
				$progress['updated'],
				$progress['categories_updated'],
				$progress['attributes_updated'],
				$progress['skipped'],
				$progress['not_found'],
				$progress['no_change'],
				$progress['errors']
			)
		);
		return 'done';
	}

	if ( ! wp_next_scheduled( STARTER_SHEET_CRON_HOOK ) ) {
		wp_schedule_single_event( time() + 5, STARTER_SHEET_CRON_HOOK );
	}

	return 'continue';
}

add_action( STARTER_SHEET_CRON_HOOK, 'starter_sheet_run_batch' );

add_action( 'admin_post_starter_sheet_import_tick', function (): void {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		wp_send_json_error( 'forbidden', 403 );
	}

	check_ajax_referer( 'starter_sheet_import_tick' );

	if ( ! starter_sheet_is_running() ) {
		wp_send_json_success( [ 'status' => 'idle', 'progress' => starter_sheet_get_progress() ] );
	}

	$result = starter_sheet_run_batch();

	wp_send_json_success( [ 'status' => $result, 'progress' => starter_sheet_get_progress() ] );
} );

function starter_sheet_redirect_with_notice( string $notice ): void {
	wp_safe_redirect( add_query_arg( 'starter_sheet_notice', $notice, wp_get_referer() ?: admin_url( 'admin.php?page=starter-sheet-import' ) ) );
	exit;
}

add_action( 'admin_post_starter_sheet_import_start', function (): void {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		wp_die( 'Недостаточно прав.' );
	}

	check_admin_referer( 'starter_sheet_import_start' );

	if ( starter_sheet_is_running() ) {
		starter_sheet_redirect_with_notice( 'already_running' );
	}

	$source = $_POST['source'] ?? 'url';

	if ( 'file' === $source ) {
		$file = $_FILES['sheet_file'] ?? [];

		if ( ( $file['error'] ?? UPLOAD_ERR_NO_FILE ) !== UPLOAD_ERR_OK || empty( $file['tmp_name'] ) || ! is_uploaded_file( $file['tmp_name'] ) ) {
			starter_sheet_log( 'start', 'error', 'Файл не был загружен. Код ошибки загрузки: ' . (int) ( $file['error'] ?? UPLOAD_ERR_NO_FILE ) . '.' );
			starter_sheet_redirect_with_notice( 'upload_failed' );
		}

		if ( starter_sheet_is_xlsx( $file['tmp_name'] ) ) {
			$csv = starter_sheet_xlsx_to_csv( $file['tmp_name'] );

			if ( is_wp_error( $csv ) ) {
				starter_sheet_log( 'start', 'error', 'Не удалось прочитать .xlsx-файл: ' . $csv->get_error_message() );
				starter_sheet_redirect_with_notice( 'upload_failed' );
			}
		} else {
			$csv = file_get_contents( $file['tmp_name'] );
		}

		if ( false === $csv || '' === trim( (string) $csv ) ) {
			starter_sheet_log( 'start', 'error', 'Загруженный файл пустой или не читается.' );
			starter_sheet_redirect_with_notice( 'upload_failed' );
		}

		starter_sheet_log( 'start', 'progress', 'Источник: загруженный файл «' . sanitize_file_name( $file['name'] ?? '' ) . '».' );
	} else {
		$response = wp_remote_get( STARTER_SHEET_URL, [ 'timeout' => 30 ] );

		if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ) {
			starter_sheet_log( 'start', 'error', 'Не удалось скачать таблицу: ' . ( is_wp_error( $response ) ? $response->get_error_message() : wp_remote_retrieve_response_code( $response ) ) );
			starter_sheet_redirect_with_notice( 'download_failed' );
		}

		$csv = wp_remote_retrieve_body( $response );
		starter_sheet_log( 'start', 'progress', 'Источник: ссылка Google Sheets.' );
	}

	$header = starter_sheet_validate_csv( $csv );

	if ( is_wp_error( $header ) ) {
		starter_sheet_log( 'start', 'error', $header->get_error_message() );
		starter_sheet_redirect_with_notice( 'invalid_csv' );
	}

	$total = starter_sheet_csv_row_count( $csv );

	if ( 0 === $total ) {
		starter_sheet_log( 'start', 'error', 'В CSV-файле нет строк с товарами.' );
		starter_sheet_redirect_with_notice( 'invalid_csv' );
	}

	if ( false === file_put_contents( starter_sheet_import_file(), $csv ) ) {
		starter_sheet_log( 'start', 'error', 'Не удалось сохранить CSV для обработки.' );
		starter_sheet_redirect_with_notice( 'upload_failed' );
	}

	set_transient( STARTER_SHEET_RUNNING_KEY, time(), HOUR_IN_SECONDS );
	delete_transient( STARTER_SHEET_CANCEL_KEY );

	$progress               = starter_sheet_default_progress();
	$progress['total']      = $total;
	$progress['header']     = $header;
	$progress['started_at'] = time();
	starter_sheet_save_progress( $progress );

	starter_sheet_log( 'start', 'progress', sprintf( 'Импорт запущен, в таблице %d строк.', $total ) );

	wp_schedule_single_event( time() + 2, STARTER_SHEET_CRON_HOOK );

	starter_sheet_redirect_with_notice( 'started' );
} );

add_action( 'admin_post_starter_sheet_import_resume', function (): void {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		wp_die( 'Недостаточно прав.' );
	}

	check_admin_referer( 'starter_sheet_import_resume' );

	if ( starter_sheet_is_running() ) {
		starter_sheet_redirect_with_notice( 'already_running' );
	}

	if ( ! is_readable( starter_sheet_import_file() ) ) {
		starter_sheet_redirect_with_notice( 'resume_missing_file' );
	}

	set_transient( STARTER_SHEET_RUNNING_KEY, time(), HOUR_IN_SECONDS );
	delete_transient( STARTER_SHEET_CANCEL_KEY );

	$progress = starter_sheet_get_progress();
	starter_sheet_log( 'resume', 'progress', sprintf( 'Импорт возобновлён с позиции %d из ~%d строк.', $progress['processed'], $progress['total'] ) );

	wp_schedule_single_event( time() + 2, STARTER_SHEET_CRON_HOOK );

	starter_sheet_redirect_with_notice( 'resumed' );
} );

add_action( 'admin_post_starter_sheet_import_cancel', function (): void {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		wp_die( 'Недостаточно прав.' );
	}

	check_admin_referer( 'starter_sheet_import_cancel' );

	set_transient( STARTER_SHEET_CANCEL_KEY, 1, HOUR_IN_SECONDS );

	starter_sheet_redirect_with_notice( 'cancel_requested' );
} );

add_action( 'admin_post_starter_sheet_import_reset', function (): void {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		wp_die( 'Недостаточно прав.' );
	}

	check_admin_referer( 'starter_sheet_import_reset' );

	if ( starter_sheet_is_running() ) {
		starter_sheet_redirect_with_notice( 'already_running' );
	}

	delete_option( STARTER_SHEET_PROGRESS_KEY );
	@unlink( starter_sheet_import_file() );
	starter_sheet_log( 'reset', 'progress', 'Прогресс сброшен вручную.' );

	starter_sheet_redirect_with_notice( 'reset' );
} );

add_action( 'admin_menu', function (): void {
	add_submenu_page(
		'woocommerce',
		'Импорт товаров из таблицы',
		'Импорт товаров из таблицы',
		'manage_woocommerce',
		'starter-sheet-import',
		'starter_sheet_render_page'
	);
} );

function starter_sheet_render_page(): void {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		return;
	}

	global $wpdb;
	$table      = starter_sheet_log_table();
	$entries    = $wpdb->get_results( "SELECT * FROM {$table} ORDER BY id DESC LIMIT 50" );
	$running    = starter_sheet_is_running();
	$progress   = starter_sheet_get_progress();
	$percent    = $progress['total'] ? min( 100, round( $progress['processed'] / $progress['total'] * 100 ) ) : 0;
	$can_resume = ! $running && $progress['processed'] > 0 && $progress['total'] > 0 && $progress['processed'] < $progress['total'] && is_readable( starter_sheet_import_file() );
	?>
	<div class="wrap">
		<h1>Импорт товаров из таблицы</h1>
		<p>
			Обновляет категории, характеристики для фильтров, описание и фото из
			<a href="<?php echo esc_url( 'https://docs.google.com/spreadsheets/d/1AKCRIQSu0EkTM4mDyALIa1P_1AeVsKfEj5R6E0TMLag/edit' ); ?>" target="_blank" rel="noopener">таблицы</a>
			по ID товара (запасные варианты — по SKU, по ссылке на товар, а если ничего из этого не найдено или не указано — по точному совпадению названия, если в таблице есть колонка «Название»/«Наименование»). Пустые ячейки в таблице не затирают то, что уже есть на сайте.
		</p>

		<?php if ( isset( $_GET['starter_sheet_notice'] ) ) : ?>
			<div class="notice notice-<?php echo in_array( $_GET['starter_sheet_notice'], [ 'started', 'cancel_requested' ], true ) ? 'success' : 'warning'; ?> is-dismissible">
				<p>
					<?php
					switch ( $_GET['starter_sheet_notice'] ) {
						case 'started':
							echo 'Импорт запущен.';
							break;
						case 'already_running':
							echo 'Импорт уже выполняется.';
							break;
						case 'download_failed':
							echo 'Не удалось скачать таблицу — подробности в журнале ниже.';
							break;
						case 'cancel_requested':
							echo 'Остановка запрошена, завершится в течение нескольких секунд.';
							break;
						case 'upload_failed':
							echo 'Не удалось прочитать загруженный файл — подробности в журнале ниже.';
							break;
						case 'invalid_csv':
							echo 'Формат таблицы не распознан — проверьте заголовки колонок и журнал ниже.';
							break;
						case 'resumed':
							echo 'Импорт возобновлён с места остановки.';
							break;
						case 'resume_missing_file':
							echo 'Нечего возобновлять — файл прошлого запуска не найден, запустите импорт заново.';
							break;
						case 'reset':
							echo 'Прогресс сброшен.';
							break;
					}
					?>
				</p>
			</div>
		<?php endif; ?>

		<?php if ( $running ) : ?>
			<div class="notice notice-warning" id="starter-sheet-progress" style="padding: 12px 16px;">
				<div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
					<span class="spinner is-active" style="float: none; margin: 0;"></span>
					<strong>Импорт выполняется…</strong>
					<span data-field="counter"><?php echo (int) $progress['processed']; ?> из <?php echo (int) $progress['total']; ?> (<?php echo (int) $percent; ?>%)</span>
				</div>
				<div style="background:#e5e5e5; border-radius: 4px; height: 10px; margin-top: 10px; max-width: 480px; overflow: hidden;">
					<div data-field="bar" style="background:#2271b1; height: 100%; width: <?php echo (int) $percent; ?>%;"></div>
				</div>
				<p style="margin: 8px 0 0;" data-field="stats">
					Обновлено: <?php echo (int) $progress['updated']; ?>,
					категорий: <?php echo (int) $progress['categories_updated']; ?>,
					атрибутов: <?php echo (int) $progress['attributes_updated']; ?>,
					пропущено: <?php echo (int) $progress['skipped']; ?>
					(не найден: <?php echo (int) $progress['not_found']; ?>,
					менять нечего: <?php echo (int) $progress['no_change']; ?>),
					ошибок: <?php echo (int) $progress['errors']; ?>
				</p>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top: 10px;" onsubmit="return confirm('Остановить импорт? Прогресс сохранится, позже можно будет возобновить.');">
					<?php wp_nonce_field( 'starter_sheet_import_cancel' ); ?>
					<input type="hidden" name="action" value="starter_sheet_import_cancel">
					<button type="submit" class="button button-secondary">Остановить</button>
				</form>
			</div>
			<script>
			(function () {
				var tickUrl = <?php echo wp_json_encode( admin_url( 'admin-post.php?action=starter_sheet_import_tick&_wpnonce=' . wp_create_nonce( 'starter_sheet_import_tick' ) ) ); ?>;
				var box     = document.getElementById( 'starter-sheet-progress' );

				function tick() {
					fetch( tickUrl, { credentials: 'same-origin' } )
						.then( function ( r ) { return r.json(); } )
						.then( function ( json ) {
							if ( ! json.success ) {
								return;
							}

							var status = json.data.status;
							var p      = json.data.progress;

							if ( 'done' === status || 'cancelled' === status || 'missing_file' === status || 'idle' === status ) {
								location.reload();
								return;
							}

							var percent = p.total ? Math.min( 100, Math.round( p.processed / p.total * 100 ) ) : 0;
							box.querySelector( '[data-field="counter"]' ).textContent = p.processed + ' из ' + p.total + ' (' + percent + '%)';
							box.querySelector( '[data-field="bar"]' ).style.width = percent + '%';
							box.querySelector( '[data-field="stats"]' ).textContent = 'Обновлено: ' + p.updated + ', категорий: ' + p.categories_updated + ', атрибутов: ' + p.attributes_updated + ', пропущено: ' + p.skipped + ' (не найден: ' + p.not_found + ', менять нечего: ' + p.no_change + '), ошибок: ' + p.errors;

							setTimeout( tick, 1000 );
						} )
						.catch( function () {
							// Сеть моргнула/вкладка в фоне — не страшно, фоновый
							// WP-Cron всё равно продолжит импорт сам; просто
							// попробуем снова чуть позже.
							setTimeout( tick, 5000 );
						} );
				}

				tick();
			})();
			</script>
		<?php else : ?>
			<?php if ( $can_resume ) : ?>
				<div class="notice notice-info" style="padding: 12px 16px;">
					<p style="margin-top:0;">
						Предыдущий запуск остановился на <?php echo (int) $progress['processed']; ?> из <?php echo (int) $progress['total']; ?> строк
						(обновлено: <?php echo (int) $progress['updated']; ?>, пропущено: <?php echo (int) $progress['skipped']; ?>, ошибок: <?php echo (int) $progress['errors']; ?>).
					</p>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline-block; margin-right: 8px;">
						<?php wp_nonce_field( 'starter_sheet_import_resume' ); ?>
						<input type="hidden" name="action" value="starter_sheet_import_resume">
						<button type="submit" class="button button-primary">Возобновить с места остановки</button>
					</form>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline-block;" onsubmit="return confirm('Сбросить прогресс прошлого запуска и начать с начала?');">
						<?php wp_nonce_field( 'starter_sheet_import_reset' ); ?>
						<input type="hidden" name="action" value="starter_sheet_import_reset">
						<button type="submit" class="button">Сбросить прогресс</button>
					</form>
				</div>
			<?php endif; ?>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data" style="max-width: 640px;">
				<?php wp_nonce_field( 'starter_sheet_import_start' ); ?>
				<input type="hidden" name="action" value="starter_sheet_import_start">

				<table class="form-table" role="presentation">
					<tr>
						<th scope="row">Источник таблицы</th>
						<td>
							<label style="display:block; margin-bottom: 6px;">
								<input type="radio" name="source" value="url" onchange="document.getElementById('starter-sheet-file-row').style.display='none';">
								По ссылке Google Sheets (текущая таблица)
							</label>
							<label style="display:block;">
								<input type="radio" name="source" value="file" checked onchange="document.getElementById('starter-sheet-file-row').style.display='block';">
								Загрузить CSV-файл
							</label>
						</td>
					</tr>
					<tr id="starter-sheet-file-row">
						<th scope="row">Файл CSV</th>
						<td>
							<input type="file" name="sheet_file" accept=".csv,text/csv,.xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet">
							<p class="description">CSV или Excel (.xlsx). Колонки «Категория» + «Подкатегория» (родитель/потомок) или одна колонка «Категории» (несколько через «|», без иерархии; «Uncategorized» не назначается) обновят категории, «Характеристики» — атрибуты товара для фильтров каталога. Также обновляются «Регулярная цена», «Текущая цена» и «Остаток»/«Количество на складе», если такие колонки есть. Пустые ячейки оставляют существующие данные без изменений.</p>
						</td>
					</tr>
				</table>

				<button type="submit" class="button button-primary">Запустить обновление по таблице</button>
			</form>
		<?php endif; ?>

		<?php if ( ! empty( $progress['error_log'] ) ) : ?>
			<h2>Последние ошибки</h2>
			<ul style="max-height: 200px; overflow: auto; background: #fff; padding: 10px 20px; border: 1px solid #c3c4c7;">
				<?php foreach ( array_reverse( $progress['error_log'] ) as $error ) : ?>
					<li><?php echo esc_html( $error ); ?></li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>

		<h2>Журнал (последние 50 запусков/событий)</h2>
		<table class="widefat striped">
			<thead>
				<tr>
					<th style="width: 160px;">Дата и время</th>
					<th style="width: 120px;">Событие</th>
					<th style="width: 100px;">Результат</th>
					<th>Сообщение</th>
				</tr>
			</thead>
			<tbody>
				<?php if ( ! $entries ) : ?>
					<tr><td colspan="4">Записей пока нет.</td></tr>
				<?php endif; ?>
				<?php foreach ( $entries as $entry ) : ?>
					<tr>
						<td><?php echo esc_html( wp_date( 'd.m.Y H:i:s', strtotime( $entry->created_at ) ) ); ?></td>
						<td><?php echo esc_html( $entry->event ); ?></td>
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
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>
	<?php
}
