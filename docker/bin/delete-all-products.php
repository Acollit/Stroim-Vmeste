<?php
/**
 * Безвозвратно удаляет ВСЕ товары (простые и вариации) из WooCommerce —
 * вместе с их мета-данными и привязками к категориям/вариациям. Картинки
 * (вложения) и сами категории (термины product_cat) НЕ трогает — если нужно
 * удалить и их тоже, сделайте это отдельно.
 *
 * ВНИМАНИЕ: это необратимо (force delete, не в корзину). Перед прогоном
 * на проде — убедитесь, что есть свежий бэкап базы.
 *
 * Запуск (сначала просмотр, без удаления):
 *   wp eval-file docker/bin/delete-all-products.php --allow-root --path=/путь/к/wordpress
 *
 * Запуск с реальным удалением:
 *   wp eval-file docker/bin/delete-all-products.php --allow-root --path=/путь/к/wordpress -- --yes
 *
 * (--allow-root нужен, только если вы правда работаете под root в контейнере/сервере.)
 */

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	echo "Этот скрипт запускается только через wp-cli: wp eval-file delete-all-products.php\n";
	exit( 1 );
}

$args    = WP_CLI::get_runner()->arguments ?? [];
$confirm = in_array( '--yes', $args, true );

const BATCH_SIZE = 200;

/**
 * Считает товары + вариации одним запросом, без загрузки самих объектов —
 * на каталоге в 20 000+ позиций обычный get_posts() для одного только счёта
 * был бы лишней нагрузкой.
 */
function delete_all_products_count(): int {
	global $wpdb;

	return (int) $wpdb->get_var(
		"SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type IN ('product','product_variation')"
	);
}

$total = delete_all_products_count();

if ( 0 === $total ) {
	WP_CLI::success( 'Товаров нет — удалять нечего.' );
	exit( 0 );
}

if ( ! $confirm ) {
	WP_CLI::warning( sprintf( 'Найдено товаров и вариаций: %d. Это НЕОБРАТИМО удалит их все.', $total ) );
	WP_CLI::line( 'Для реального удаления запустите ещё раз с флагом --yes (после "--"):' );
	WP_CLI::line( '  wp eval-file docker/bin/delete-all-products.php --allow-root --path=... -- --yes' );
	exit( 0 );
}

WP_CLI::line( sprintf( 'Удаляю %d записей (товары + вариации), батчами по %d…', $total, BATCH_SIZE ) );

$deleted = 0;
$failed  = 0;

// Вариации удаляются ПЕРВЫМИ — иначе удаление родительского вариативного
// товара раньше его вариаций может оставить в базе товары-вариации с
// post_parent, указывающим на уже несуществующий ID (осиротевшие записи).
foreach ( [ 'product_variation', 'product' ] as $post_type ) {
	while ( true ) {
		$ids = get_posts( [
			'post_type'      => $post_type,
			'post_status'    => 'any',
			'posts_per_page' => BATCH_SIZE,
			'fields'         => 'ids',
			'orderby'        => 'ID',
			'order'          => 'ASC',
		] );

		if ( ! $ids ) {
			break;
		}

		foreach ( $ids as $id ) {
			$result = wp_delete_post( $id, true );

			if ( $result ) {
				++$deleted;
			} else {
				++$failed;
				WP_CLI::warning( "Не удалось удалить ID {$id} ({$post_type})." );
			}
		}

		// На длинной серии удалений WP копит всё в object-кеше — на 20 000+
		// записей это может раздуть память процесса; периодически сбрасываем.
		wp_cache_flush();

		WP_CLI::line( sprintf( '…удалено %d / %d', $deleted, $total ) );
	}
}

if ( $failed > 0 ) {
	WP_CLI::warning( sprintf( 'Готово, но %d записей не удалось удалить (см. предупреждения выше).', $failed ) );
} else {
	WP_CLI::success( sprintf( 'Готово. Удалено записей: %d.', $deleted ) );
}
