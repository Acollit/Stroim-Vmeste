<?php
/**
 * Разбор CSV (url,name,category,images,attributes) и применение данных
 * к товарам WooCommerce: категории, характеристики (атрибуты), картинки.
 *
 * Обработка батчами (как и обмен с 1С в теме) — чтобы загрузка каталогов
 * на 20 000+ строк не упиралась в лимит времени выполнения PHP: каждый
 * AJAX-запрос обрабатывает файлы до истечения тайм-бюджета, прогресс и
 * позиция в файле сохраняются в transient между запросами.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const STARTER_PU_BATCH_SECONDS   = 20.0;
const STARTER_PU_JOB_TTL_SECONDS = 2 * DAY_IN_SECONDS;

function starter_pu_upload_base_dir(): string {
	$upload = wp_upload_dir();
	return trailingslashit( $upload['basedir'] ) . 'starter-product-updater';
}

function starter_pu_job_dir( string $job_id ): string {
	return trailingslashit( starter_pu_upload_base_dir() ) . $job_id;
}

function starter_pu_job_transient_key( string $job_id ): string {
	return 'starter_pu_job_' . $job_id;
}

function starter_pu_get_job( string $job_id ): ?array {
	$job = get_transient( starter_pu_job_transient_key( $job_id ) );
	return is_array( $job ) ? $job : null;
}

function starter_pu_save_job( string $job_id, array $job ): void {
	set_transient( starter_pu_job_transient_key( $job_id ), $job, STARTER_PU_JOB_TTL_SECONDS );
}

/**
 * Создаёт job из загруженных файлов (один или несколько CSV, либо ZIP с CSV
 * внутри — так удобно загружать весь results/output за один раз).
 *
 * @param array $uploaded_files Элементы $_FILES['csv_files'] в "развёрнутом" виде (по одному на файл).
 */
function starter_pu_create_job( array $uploaded_files ): string {
	$job_id  = substr( wp_generate_uuid4(), 0, 8 );
	$job_dir = starter_pu_job_dir( $job_id );

	wp_mkdir_p( $job_dir );

	$csv_paths = [];

	foreach ( $uploaded_files as $i => $file ) {
		if ( ! is_uploaded_file( $file['tmp_name'] ) ) {
			continue;
		}

		$ext = strtolower( pathinfo( $file['name'], PATHINFO_EXTENSION ) );

		if ( 'zip' === $ext ) {
			$zip = new ZipArchive();

			if ( true === $zip->open( $file['tmp_name'] ) ) {
				$extract_to = trailingslashit( $job_dir ) . "zip_{$i}";
				wp_mkdir_p( $extract_to );
				$zip->extractTo( $extract_to );
				$zip->close();

				$found = glob( trailingslashit( $extract_to ) . '**/*.csv' );

				if ( empty( $found ) ) {
					// glob без GLOB_BRACE не ходит рекурсивно сам — обходим вручную.
					$found = starter_pu_find_csv_recursive( $extract_to );
				}

				foreach ( $found as $csv_path ) {
					$csv_paths[] = $csv_path;
				}
			}

			continue;
		}

		if ( 'csv' === $ext ) {
			$dest = trailingslashit( $job_dir ) . "source_{$i}.csv";
			move_uploaded_file( $file['tmp_name'], $dest );
			$csv_paths[] = $dest;
		}
	}

	$log_path = trailingslashit( $job_dir ) . 'log.csv';
	$log      = fopen( $log_path, 'w' );

	if ( $log ) {
		fputcsv( $log, [ 'csv_name', 'csv_url', 'matched_product_id', 'matched_title', 'score', 'actions', 'status', 'message' ] );
		fclose( $log );
	}

	$job = [
		'id'          => $job_id,
		'files'       => array_values( $csv_paths ),
		'file_index'  => 0,
		'offset'      => 0,
		'header'      => null,
		'status'      => empty( $csv_paths ) ? 'error' : 'running',
		'error'       => empty( $csv_paths ) ? 'Не найдено ни одного CSV-файла в загрузке.' : null,
		'log_path'    => $log_path,
		'started'     => time(),
		'totals'      => [
			'rows_seen' => 0,
			'matched'   => 0,
			'not_found' => 0,
			'errors'    => 0,
		],
	];

	starter_pu_save_job( $job_id, $job );

	return $job_id;
}

function starter_pu_find_csv_recursive( string $dir ): array {
	$result = [];
	$items  = @scandir( $dir );

	if ( false === $items ) {
		return $result;
	}

	foreach ( $items as $item ) {
		if ( '.' === $item || '..' === $item ) {
			continue;
		}

		$path = trailingslashit( $dir ) . $item;

		if ( is_dir( $path ) ) {
			$result = array_merge( $result, starter_pu_find_csv_recursive( $path ) );
		} elseif ( 'csv' === strtolower( pathinfo( $path, PATHINFO_EXTENSION ) ) ) {
			$result[] = $path;
		}
	}

	return $result;
}

/**
 * Обрабатывает порцию строк в рамках тайм-бюджета. Возвращает актуальный
 * статус job для ответа AJAX-вызову.
 */
function starter_pu_process_batch( string $job_id, array $options ): array {
	$job = starter_pu_get_job( $job_id );

	if ( null === $job ) {
		return [ 'status' => 'error', 'error' => 'Задача не найдена или истекла.' ];
	}

	if ( 'running' !== $job['status'] ) {
		return $job;
	}

	$deadline = microtime( true ) + STARTER_PU_BATCH_SECONDS;
	$log      = fopen( $job['log_path'], 'a' );

	while ( $job['file_index'] < count( $job['files'] ) ) {
		$path = $job['files'][ $job['file_index'] ];
		$fp   = @fopen( $path, 'r' );

		if ( ! $fp ) {
			starter_pu_log_row( $log, [ basename( $path ), '', '', '', '', '', 'error', 'Не удалось открыть файл.' ] );
			$job['file_index']++;
			$job['offset'] = 0;
			$job['header'] = null;
			continue;
		}

		fseek( $fp, $job['offset'] );

		if ( null === $job['header'] ) {
			$header = false;

			// Some exports have a title and an empty line before the actual header.
			for ( $header_line = 0; $header_line < 20; $header_line++ ) {
				$candidate = fgetcsv( $fp );

				if ( false === $candidate ) {
					break;
				}

				if ( starter_pu_is_csv_header( $candidate ) ) {
					$header = $candidate;
					break;
				}
			}

			if ( false !== $header ) {
				$job['header']  = $header;
				$job['offset']  = ftell( $fp );
			} else {
				starter_pu_log_row( $log, [ basename( $path ), '', '', '', '', '', 'error', 'Не удалось найти строку заголовков с названием товара.' ] );
				$job['totals']['errors']++;
				fclose( $fp );
				$job['file_index']++;
				$job['offset'] = 0;
				$job['header'] = null;
				continue;
			}
		}

		while ( microtime( true ) < $deadline ) {
			$row = fgetcsv( $fp );

			if ( false === $row ) {
				break;
			}

			$job['offset'] = ftell( $fp );
			$assoc         = @array_combine( $job['header'], $row );

			if ( is_array( $assoc ) ) {
				starter_pu_process_row( $assoc, $options, $log, $job['totals'] );
			}

			$job['totals']['rows_seen']++;
		}

		fclose( $fp );

		if ( microtime( true ) >= $deadline ) {
			break;
		}

		// Файл дочитан полностью — переходим к следующему.
		$job['file_index']++;
		$job['offset'] = 0;
		$job['header'] = null;
	}

	if ( is_resource( $log ) ) {
		fclose( $log );
	}

	if ( $job['file_index'] >= count( $job['files'] ) ) {
		$job['status'] = 'done';
	}

	starter_pu_save_job( $job_id, $job );

	return $job;
}

function starter_pu_log_row( $log, array $fields ): void {
	if ( is_resource( $log ) ) {
		fputcsv( $log, $fields );
	}
}

function starter_pu_normalize_column_name( string $name ): string {
	$name = preg_replace( '/^\xEF\xBB\xBF/', '', trim( $name ) );
	$name = preg_replace( '/[\s_-]+/u', '', (string) $name );

	return mb_strtolower( (string) $name, 'UTF-8' );
}

function starter_pu_is_csv_header( array $columns ): bool {
	foreach ( $columns as $column ) {
		$name = starter_pu_normalize_column_name( (string) $column );

		if ( in_array( $name, [ 'name', 'наименованиетовара' ], true ) ) {
			return true;
		}
	}

	return false;
}

function starter_pu_row_value( array $row, array $column_names ): string {
	$column_names = array_map( 'starter_pu_normalize_column_name', $column_names );

	foreach ( $row as $column => $value ) {
		if ( in_array( starter_pu_normalize_column_name( (string) $column ), $column_names, true ) ) {
			return trim( (string) $value );
		}
	}

	return '';
}

function starter_pu_process_row( array $row, array $options, $log, array &$totals ): void {
	$name     = starter_pu_row_value( $row, [ 'name', 'НаименованиеТовара' ] );
	$url      = starter_pu_row_value( $row, [ 'url' ] );
	$category = starter_pu_row_value( $row, [ 'category' ] );

	if ( '' === $category ) {
		// Экспорт из скрипта автокатегоризации кладёт предложенную категорию
		// в отдельную колонку category_auto, а не в category.
		$category = starter_pu_row_value( $row, [ 'category_auto' ] );
	}

	if ( '' === $category ) {
		$level_one   = starter_pu_row_value( $row, [ 'Уровень4' ] );
		$level_two   = starter_pu_row_value( $row, [ 'Уровень3' ] );
		$category    = ( '' !== $level_one && '' !== $level_two )
			? $level_one . ' > ' . $level_two
			: '';
	}

	if ( '' === $name ) {
		return; // строки-разделы каталога без собственного товара (нет name).
	}

	try {
		// Если в строке есть id — это ID существующего товара WooCommerce
		// (например, экспорт/автокатегоризация по каталогу), сопоставление
		// по имени в этом случае не нужно и может дать ложное совпадение.
		$row_id     = starter_pu_row_value( $row, [ 'id' ] );
		$product_id = null;
		$score      = 1.0;

		if ( '' !== $row_id && ctype_digit( $row_id ) && 'product' === get_post_type( (int) $row_id ) ) {
			$product_id = (int) $row_id;
		} else {
			$match = starter_pu_find_product_by_name( $name );

			if ( null !== $match ) {
				$product_id = $match['id'];
				$score      = $match['score'];
			}
		}

		if ( null === $product_id ) {
			$totals['not_found']++;
			starter_pu_log_row( $log, [ $name, $url, '', '', '', '', 'not_found', 'Подходящий товар не найден.' ] );
			return;
		}

		$actions = [];

		if ( ! empty( $options['categories'] ) && '' !== $category ) {
			if ( starter_pu_apply_category( $product_id, $category ) ) {
				$actions[] = 'category';
			}
		}

		if ( ! empty( $options['attributes'] ) && '' !== trim( (string) ( $row['attributes'] ?? '' ) ) ) {
			$attrs = json_decode( (string) $row['attributes'], true );

			if ( is_array( $attrs ) && ! empty( $attrs ) ) {
				$applied = starter_pu_apply_attributes( $product_id, $attrs );

				if ( $applied > 0 ) {
					$actions[] = "attributes({$applied})";
				}
			}
		}

		if ( ! empty( $options['images'] ) && '' !== trim( (string) ( $row['images'] ?? '' ) ) ) {
			$urls = starter_pu_split_image_urls( (string) $row['images'] );

			if ( ! empty( $urls ) ) {
				$result = starter_pu_apply_images( $product_id, $urls );

				if ( ( $result['gallery_added'] ?? 0 ) > 0 || ( $result['featured_set'] ?? false ) ) {
					$actions[] = sprintf( 'images(+%d%s)', $result['gallery_added'] ?? 0, ( $result['featured_set'] ?? false ) ? ',featured' : '' );
				}
			}
		}

		$totals['matched']++;
		$product = wc_get_product( $product_id );
		starter_pu_log_row( $log, [
			$name,
			$url,
			$product_id,
			$product ? $product->get_name() : '',
			round( $score, 2 ),
			implode( '|', $actions ),
			'matched',
			empty( $actions ) ? 'Товар найден, обновлять нечего (поля пусты или совпадают).' : 'OK',
		] );
	} catch ( Throwable $e ) {
		$totals['errors']++;
		starter_pu_log_row( $log, [ $name, $url, '', '', '', '', 'error', $e->getMessage() ] );
	}
}

function starter_pu_split_image_urls( string $raw ): array {
	// В исходных данных почти всегда одна картинка, но на случай списка —
	// поддерживаем разделение запятой/пробелом/вертикальной чертой.
	$parts = preg_split( '/[\s,|]+/u', trim( $raw ), -1, PREG_SPLIT_NO_EMPTY );
	return array_values( array_unique( array_filter( $parts, static fn( $u ) => (bool) wp_http_validate_url( $u ) ) ) );
}

/**
 * Добавляет категорию товару (с поддержкой "Раздел > Подраздел"), не трогая
 * уже назначенные категории.
 */
function starter_pu_apply_category( int $product_id, string $category_path ): bool {
	$levels = preg_split( '/\s*[\/>»]\s*/u', trim( $category_path ), -1, PREG_SPLIT_NO_EMPTY );

	if ( empty( $levels ) ) {
		return false;
	}

	$parent_id = 0;
	$term_id   = 0;

	foreach ( $levels as $level_name ) {
		$level_name = trim( $level_name );

		if ( '' === $level_name ) {
			continue;
		}

		$existing_terms = get_terms(
			[
				'taxonomy'   => 'product_cat',
				'name'       => $level_name,
				'parent'     => $parent_id,
				'hide_empty' => false,
			]
		);

		if ( is_wp_error( $existing_terms ) ) {
			return false;
		}

		$existing = null;
		foreach ( $existing_terms as $existing_term ) {
			if ( $level_name === $existing_term->name ) {
				$existing = $existing_term;
				break;
			}
		}

		if ( $existing ) {
			$term_id = (int) $existing->term_id;
		} else {
			$created = wp_insert_term( $level_name, 'product_cat', [ 'parent' => $parent_id ] );

			if ( is_wp_error( $created ) ) {
				// Не присоединяем категорию с таким именем, если она существует у другого родителя.
				$matching_parent_terms = get_terms(
					[
						'taxonomy'   => 'product_cat',
						'name'       => $level_name,
						'parent'     => $parent_id,
						'hide_empty' => false,
					]
				);

				if ( is_wp_error( $matching_parent_terms ) || empty( $matching_parent_terms ) ) {
					return false;
				}

				$matching_parent_term = null;
				foreach ( $matching_parent_terms as $matching_parent_term_candidate ) {
					if ( $level_name === $matching_parent_term_candidate->name ) {
						$matching_parent_term = $matching_parent_term_candidate;
						break;
					}
				}

				if ( null === $matching_parent_term ) {
					return false;
				}

				$term_id = (int) $matching_parent_term->term_id;
			} else {
				$term_id = (int) $created['term_id'];
			}
		}

		$parent_id = $term_id;
	}

	if ( 0 === $term_id ) {
		return false;
	}

	$current = wp_get_object_terms( $product_id, 'product_cat', [ 'fields' => 'ids' ] );

	if ( is_array( $current ) && in_array( $term_id, $current, true ) ) {
		return false; // уже назначена — ничего не меняем.
	}

	$result = wp_set_object_terms( $product_id, [ $term_id ], 'product_cat', true );

	return ! is_wp_error( $result ) && ! empty( $result );
}

/**
 * Мержит спарсенные характеристики в пользовательские (не-таксономические)
 * атрибуты товара — существующие атрибуты с другими именами не трогаются,
 * совпадающие по имени — перезаписываются новым значением.
 */
function starter_pu_apply_attributes( int $product_id, array $attrs ): int {
	$product = wc_get_product( $product_id );

	if ( ! $product ) {
		return 0;
	}

	$existing   = $product->get_attributes();
	$by_name    = [];
	$applied    = 0;
	$position   = count( $existing );

	foreach ( $existing as $key => $attribute ) {
		$by_name[ mb_strtolower( $attribute->get_name(), 'UTF-8' ) ] = $key;
	}

	foreach ( $attrs as $name => $value ) {
		$name  = trim( (string) $name );
		$value = trim( (string) $value );

		if ( '' === $name || '' === $value || mb_strlen( $value, 'UTF-8' ) > 500 ) {
			continue;
		}

		$lookup_key = mb_strtolower( $name, 'UTF-8' );

		if ( isset( $by_name[ $lookup_key ] ) ) {
			$attribute = $existing[ $by_name[ $lookup_key ] ];

			if ( $attribute->get_options() === [ $value ] ) {
				continue; // значение не изменилось
			}
		} else {
			$attribute = new WC_Product_Attribute();
			$attribute->set_id( 0 );
			$attribute->set_name( $name );
			$attribute->set_position( $position++ );
			$attribute->set_visible( true );
			$attribute->set_variation( false );
			$by_name[ $lookup_key ] = count( $existing );
		}

		$attribute->set_options( [ $value ] );
		$existing[ $by_name[ $lookup_key ] ] = $attribute;
		$applied++;
	}

	if ( $applied > 0 ) {
		$product->set_attributes( array_values( $existing ) );
		$product->save();
	}

	return $applied;
}

/**
 * Скачивает картинки (с дедупликацией по source-url через attachment meta)
 * и добавляет их в галерею товара; если у товара ещё нет главного изображения —
 * первая скачанная становится им.
 *
 * @return array{gallery_added:int, featured_set:bool}
 */
function starter_pu_apply_images( int $product_id, array $urls ): array {
	$product = wc_get_product( $product_id );

	if ( ! $product ) {
		return [ 'gallery_added' => 0, 'featured_set' => false ];
	}

	$gallery_ids   = $product->get_gallery_image_ids();
	$featured_id   = $product->get_image_id();
	$gallery_added = 0;
	$featured_set  = false;

	foreach ( $urls as $url ) {
		$attachment_id = starter_pu_find_or_sideload_image( $url, $product_id );

		if ( ! $attachment_id ) {
			continue;
		}

		if ( ! $featured_id ) {
			set_post_thumbnail( $product_id, $attachment_id );
			$featured_id  = $attachment_id;
			$featured_set = true;
			continue;
		}

		if ( $attachment_id !== $featured_id && ! in_array( $attachment_id, $gallery_ids, true ) ) {
			$gallery_ids[] = $attachment_id;
			$gallery_added++;
		}
	}

	if ( $gallery_added > 0 ) {
		$product->set_gallery_image_ids( $gallery_ids );
		$product->save();
	}

	return [ 'gallery_added' => $gallery_added, 'featured_set' => $featured_set ];
}

function starter_pu_find_or_sideload_image( string $url, int $product_id ): ?int {
	global $wpdb;

	$existing_id = $wpdb->get_var(
		$wpdb->prepare(
			"SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_starter_pu_source_url' AND meta_value = %s LIMIT 1",
			$url
		)
	);

	if ( $existing_id ) {
		return (int) $existing_id;
	}

	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';

	$tmp = download_url( $url, 20 );

	if ( is_wp_error( $tmp ) ) {
		return null;
	}

	$file_array = [
		'name'     => wp_basename( parse_url( $url, PHP_URL_PATH ) ?: 'image.jpg' ),
		'tmp_name' => $tmp,
	];

	$attachment_id = media_handle_sideload( $file_array, $product_id );

	if ( is_wp_error( $attachment_id ) ) {
		@unlink( $tmp );
		return null;
	}

	update_post_meta( $attachment_id, '_starter_pu_source_url', $url );

	return (int) $attachment_id;
}
