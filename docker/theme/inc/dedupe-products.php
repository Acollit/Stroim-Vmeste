<?php
/**
 * Временный инструмент: поиск и безопасное удаление товаров-дублей
 * (один и тот же SKU встречается у двух и более товаров).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'admin_menu', function (): void {
	add_submenu_page(
		'woocommerce',
		'Дубли товаров',
		'Дубли товаров',
		'manage_woocommerce',
		'starter-dedupe-products',
		'starter_render_dedupe_page'
	);
	add_submenu_page(
		'woocommerce',
		'Старые товары (до даты)',
		'Старые товары (до даты)',
		'manage_woocommerce',
		'starter-old-products',
		'starter_render_old_products_page'
	);
	add_submenu_page(
		'woocommerce',
		'Очистить корзину товаров',
		'Очистить корзину товаров',
		'manage_woocommerce',
		'starter-empty-product-trash',
		'starter_render_empty_product_trash_page'
	);
} );

function starter_render_empty_product_trash_page(): void {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		return;
	}

	global $wpdb;

	if ( isset( $_POST['starter_empty_trash_action'] ) && check_admin_referer( 'starter_empty_product_trash' ) ) {
		set_time_limit( 0 );
		ignore_user_abort( true );

		$ids = $wpdb->get_col(
			"SELECT ID FROM {$wpdb->posts} WHERE post_type = 'product' AND post_status = 'trash'"
		);

		$deleted = 0;
		if ( $ids ) {
			$placeholders = implode( ',', array_fill( 0, count( $ids ), '%d' ) );

			$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->postmeta} WHERE post_id IN ({$placeholders})", ...$ids ) );
			$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->term_relationships} WHERE object_id IN ({$placeholders})", ...$ids ) );
			$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->comments} WHERE comment_post_ID IN ({$placeholders})", ...$ids ) );
			$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->posts} WHERE ID IN ({$placeholders})", ...$ids ) );

			foreach ( $ids as $id ) {
				clean_post_cache( (int) $id );
			}
			$deleted = count( $ids );
		}

		echo '<div class="wrap"><div class="notice notice-success"><p>Безвозвратно удалено товаров из корзины: ' . (int) $deleted . '.</p></div></div>';
	}

	$total = (int) $wpdb->get_var(
		"SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'product' AND post_status = 'trash'"
	);

	echo '<div class="wrap"><h1>Очистка корзины товаров</h1>';
	echo '<p>Товаров в корзине сейчас: <strong>' . (int) $total . '</strong>.</p>';

	if ( ! $total ) {
		echo '</div>';
		return;
	}

	echo '<form method="post">';
	wp_nonce_field( 'starter_empty_product_trash' );
	echo '<p><button type="submit" name="starter_empty_trash_action" value="1" class="button button-primary">Удалить навсегда все ' . (int) $total . ' товаров из корзины</button></p>';
	echo '</form></div>';
}

function starter_render_old_products_page(): void {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		return;
	}

	global $wpdb;

	$before = isset( $_REQUEST['before'] ) ? sanitize_text_field( (string) $_REQUEST['before'] ) : '2026-11-26';

	if ( isset( $_POST['starter_delete_old_action'] ) && check_admin_referer( 'starter_delete_old_products' ) ) {
		set_time_limit( 0 );
		ignore_user_abort( true );

		$post_before = sanitize_text_field( (string) ( $_POST['before'] ?? $before ) );

		// Быстрое прямое удаление одним SQL-запросом (без поштучного wp_trash_post —
		// на 10 000+ товаров это было бы слишком медленно и упиралось в таймаут).
		$ids = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT ID FROM {$wpdb->posts}
				 WHERE post_type = 'product'
				   AND post_status != 'trash'
				   AND post_date < %s",
				$post_before . ' 00:00:00'
			)
		);

		$deleted = 0;
		if ( $ids ) {
			$placeholders = implode( ',', array_fill( 0, count( $ids ), '%d' ) );

			// Сохраняем исходный статус (publish), чтобы корзина WP могла восстановить товар.
			$wpdb->query(
				$wpdb->prepare(
					"INSERT INTO {$wpdb->postmeta} (post_id, meta_key, meta_value)
					 SELECT ID, '_wp_trash_meta_status', post_status FROM {$wpdb->posts} WHERE ID IN ({$placeholders})
					 ON DUPLICATE KEY UPDATE meta_value = VALUES(meta_value)",
					...$ids
				)
			);

			$wpdb->query(
				$wpdb->prepare(
					"UPDATE {$wpdb->posts} SET post_status = 'trash' WHERE ID IN ({$placeholders})",
					...$ids
				)
			);

			foreach ( $ids as $id ) {
				clean_post_cache( (int) $id );
			}
			$deleted = count( $ids );
		}

		echo '<div class="wrap"><div class="notice notice-success"><p>Перемещено в корзину товаров: ' . (int) $deleted . '.</p></div></div>';
	}

	$total = (int) $wpdb->get_var(
		$wpdb->prepare(
			"SELECT COUNT(*) FROM {$wpdb->posts}
			 WHERE post_type = 'product' AND post_status != 'trash' AND post_date < %s",
			$before . ' 00:00:00'
		)
	);

	$rows = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT ID, post_title, post_date, post_status
			 FROM {$wpdb->posts}
			 WHERE post_type = 'product'
			   AND post_status != 'trash'
			   AND post_date < %s
			 ORDER BY post_date ASC
			 LIMIT 200",
			$before . ' 00:00:00'
		)
	);

	echo '<div class="wrap"><h1>Товары, созданные до указанной даты</h1>';
	echo '<form method="get" style="margin-bottom:16px;">';
	echo '<input type="hidden" name="page" value="starter-old-products">';
	echo 'Удалить всё, что создано до: <input type="date" name="before" value="' . esc_attr( $before ) . '"> ';
	echo '<button type="submit" class="button">Показать</button>';
	echo '</form>';

	echo '<p>Найдено товаров, созданных до <strong>' . esc_html( $before ) . '</strong>: ' . (int) $total . ' (показаны первые ' . count( $rows ) . ').</p>';

	if ( ! $total ) {
		echo '</div>';
		return;
	}

	echo '<form method="post">';
	wp_nonce_field( 'starter_delete_old_products' );
	echo '<input type="hidden" name="before" value="' . esc_attr( $before ) . '">';
	echo '<p><button type="submit" name="starter_delete_old_action" value="1" class="button button-primary">Переместить все ' . (int) $total . ' в корзину</button></p>';
	echo '</form>';

	echo '<table class="widefat striped"><thead><tr><th>ID</th><th>Название</th><th>Дата создания</th><th>Статус</th></tr></thead><tbody>';
	foreach ( $rows as $row ) {
		echo '<tr>';
		echo '<td><a href="' . esc_url( get_edit_post_link( (int) $row->ID ) ) . '" target="_blank">' . (int) $row->ID . '</a></td>';
		echo '<td>' . esc_html( $row->post_title ) . '</td>';
		echo '<td>' . esc_html( $row->post_date ) . '</td>';
		echo '<td>' . esc_html( $row->post_status ) . '</td>';
		echo '</tr>';
	}
	echo '</tbody></table></div>';
}

/**
 * @return array<string, array<int, int>> SKU => [post_id, post_id, ...]
 */
function starter_find_duplicate_skus(): array {
	global $wpdb;

	$rows = $wpdb->get_results(
		"SELECT pm.meta_value AS sku, pm.post_id AS product_id
		 FROM {$wpdb->postmeta} pm
		 INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
		 WHERE pm.meta_key = '_sku'
		   AND pm.meta_value != ''
		   AND p.post_type = 'product'
		   AND p.post_status IN ('publish', 'draft', 'pending', 'private')"
	);

	$by_sku = [];
	foreach ( $rows as $row ) {
		$by_sku[ $row->sku ][] = (int) $row->product_id;
	}

	return array_filter(
		$by_sku,
		static fn( array $ids ): bool => count( $ids ) > 1
	);
}

function starter_render_dedupe_page(): void {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		return;
	}

	if ( isset( $_POST['starter_dedupe_action'] ) && check_admin_referer( 'starter_dedupe_products' ) ) {
		$keep_ids   = [];
		foreach ( $_POST as $key => $value ) {
			if ( strpos( (string) $key, 'keep_group_' ) === 0 ) {
				$keep_ids[] = (int) $value;
			}
		}
		$delete_ids = array_map( 'intval', (array) ( $_POST['delete_candidates'] ?? [] ) );
		$to_delete  = array_values( array_diff( $delete_ids, $keep_ids ) );

		$deleted = 0;
		foreach ( $to_delete as $post_id ) {
			if ( get_post_type( $post_id ) === 'product' && wp_trash_post( $post_id ) ) {
				$deleted++;
			}
		}

		echo '<div class="notice notice-success"><p>Отправлено в корзину товаров: ' . (int) $deleted . '.</p></div>';
	}

	$duplicates = starter_find_duplicate_skus();

	echo '<div class="wrap"><h1>Дубли товаров по артикулу (SKU)</h1>';
	echo '<p>Найдено артикулов с дублями: ' . (int) count( $duplicates ) . '.</p>';

	if ( ! $duplicates ) {
		echo '<p>Дублей не найдено.</p></div>';
		return;
	}

	echo '<form method="post">';
	wp_nonce_field( 'starter_dedupe_products' );
	echo '<p><button type="submit" name="starter_dedupe_action" value="1" class="button button-primary" onclick="return confirm(\'Удалить отмеченные дубли? Останутся только отмеченные как \\\'оставить\\\'.\');">Удалить дубли (оставить отмеченные зелёным)</button></p>';

	echo '<table class="widefat striped"><thead><tr>
		<th>SKU</th><th>ID товара</th><th>Название</th><th>Дата создания</th><th>Есть _1c_product_id</th><th>Статус</th><th>Оставить</th><th>Удалить</th>
	</tr></thead><tbody>';

	foreach ( $duplicates as $sku => $ids ) {
		// Сортируем: сначала товары с привязкой к 1С (_1c_product_id), затем по дате создания (новые выше).
		$rows = [];
		foreach ( $ids as $id ) {
			$post = get_post( $id );
			if ( ! $post ) {
				continue;
			}
			$rows[] = [
				'id'        => $id,
				'title'     => $post->post_title,
				'date'      => $post->post_date,
				'has_1c_id' => (bool) get_post_meta( $id, '_1c_product_id', true ),
				'status'    => $post->post_status,
			];
		}

		usort(
			$rows,
			static function ( array $a, array $b ): int {
				if ( $a['has_1c_id'] !== $b['has_1c_id'] ) {
					return $a['has_1c_id'] ? -1 : 1;
				}
				return strcmp( $b['date'], $a['date'] );
			}
		);

		$first = true;
		foreach ( $rows as $row ) {
			echo '<tr' . ( $first ? ' style="background:#e7f8ea;"' : '' ) . '>';
			echo '<td>' . esc_html( $sku ) . '</td>';
			echo '<td><a href="' . esc_url( get_edit_post_link( $row['id'] ) ) . '" target="_blank">' . (int) $row['id'] . '</a></td>';
			echo '<td>' . esc_html( $row['title'] ) . '</td>';
			echo '<td>' . esc_html( $row['date'] ) . '</td>';
			echo '<td>' . ( $row['has_1c_id'] ? 'да' : '—' ) . '</td>';
			echo '<td>' . esc_html( $row['status'] ) . '</td>';
			echo '<td><input type="radio" name="keep_group_' . esc_attr( md5( $sku ) ) . '" value="' . (int) $row['id'] . '" ' . ( $first ? 'checked' : '' ) . '></td>';
			echo '<td><input type="hidden" name="delete_candidates[]" value="' . (int) $row['id'] . '">—</td>';
			echo '</tr>';
			$first = false;
		}
	}

	echo '</tbody></table></form></div>';
}
