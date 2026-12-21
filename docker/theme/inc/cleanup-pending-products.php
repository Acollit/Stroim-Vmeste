<?php
/**
 * Разовая очистка товаров со статусом «На утверждении» (pending).
 * Страница в админке: Инструменты → Удаление товаров «На утверждении».
 * Удаление идёт пакетами через AJAX, чтобы не упираться в тайм-аут
 * PHP при больших объёмах (десятки тысяч товаров).
 */

defined( 'ABSPATH' ) || exit;

const STARTER_PENDING_CLEANUP_BATCH_SIZE = 100;

function starter_pending_products_count(): int {
	global $wpdb;

	return (int) $wpdb->get_var(
		$wpdb->prepare(
			"SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = %s AND post_status = %s",
			'product',
			'pending'
		)
	);
}

add_action( 'admin_menu', function () {
	add_management_page(
		'Удаление товаров «На утверждении»',
		'Удаление товаров «На утверждении»',
		'manage_options',
		'starter-cleanup-pending-products',
		'starter_render_cleanup_pending_products_page'
	);
} );

function starter_render_cleanup_pending_products_page(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Недостаточно прав.' );
	}

	$count = starter_pending_products_count();
	$nonce = wp_create_nonce( 'starter_cleanup_pending_products' );
	?>
	<div class="wrap">
		<h1>Удаление товаров «На утверждении»</h1>
		<p>Товаров со статусом «На утверждении» сейчас: <strong id="starter-pending-count"><?php echo esc_html( $count ); ?></strong>.</p>
		<p>Удаление — безвозвратное (<code>wp_delete_post(..., true)</code>), идёт пакетами по <?php echo (int) STARTER_PENDING_CLEANUP_BATCH_SIZE; ?> штук, чтобы не упасть по тайм-ауту.</p>

		<button type="button" class="button button-primary" id="starter-pending-cleanup-start" <?php disabled( 0 === $count ); ?>>Удалить все навсегда</button>

		<div id="starter-pending-cleanup-progress" style="margin-top: 16px; display: none;">
			<progress id="starter-pending-cleanup-bar" value="0" max="<?php echo (int) $count; ?>" style="width: 400px;"></progress>
			<p id="starter-pending-cleanup-status">Удалено: 0 из <?php echo (int) $count; ?></p>
		</div>

		<script>
		(function () {
			var startBtn   = document.getElementById('starter-pending-cleanup-start');
			var progressEl = document.getElementById('starter-pending-cleanup-progress');
			var bar        = document.getElementById('starter-pending-cleanup-bar');
			var status     = document.getElementById('starter-pending-cleanup-status');
			var total      = <?php echo (int) $count; ?>;
			var deleted    = 0;

			if (!startBtn) {
				return;
			}

			startBtn.addEventListener('click', function () {
				if (!confirm('Удалить навсегда все ' + total + ' товаров со статусом «На утверждении»? Это действие нельзя отменить.')) {
					return;
				}

				startBtn.disabled = true;
				progressEl.style.display = 'block';
				runBatch();
			});

			function runBatch() {
				var formData = new FormData();
				formData.append('action', 'starter_cleanup_pending_products_batch');
				formData.append('nonce', '<?php echo esc_js( $nonce ); ?>');

				fetch(ajaxurl, { method: 'POST', body: formData, credentials: 'same-origin' })
					.then(function (r) { return r.json(); })
					.then(function (res) {
						if (!res.success) {
							status.textContent = 'Ошибка: ' + (res.data && res.data.message ? res.data.message : 'неизвестная ошибка');
							return;
						}

						deleted += res.data.deleted_in_batch;
						bar.value = deleted;
						status.textContent = 'Удалено: ' + deleted + ' из ' + total + ' (осталось примерно: ' + res.data.remaining + ')';

						if (res.data.found_in_batch > 0) {
							runBatch();
						} else {
							status.textContent = 'Готово. Удалено: ' + deleted + '.';
						}
					})
					.catch(function (err) {
						status.textContent = 'Ошибка запроса: ' + err;
					});
			}
		})();
		</script>
	</div>
	<?php
}

add_action( 'wp_ajax_starter_cleanup_pending_products_batch', function (): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( [ 'message' => 'Недостаточно прав.' ], 403 );
	}

	check_ajax_referer( 'starter_cleanup_pending_products', 'nonce' );

	global $wpdb;

	$ids = $wpdb->get_col(
		$wpdb->prepare(
			"SELECT ID FROM {$wpdb->posts} WHERE post_type = %s AND post_status = %s ORDER BY ID ASC LIMIT %d",
			'product',
			'pending',
			STARTER_PENDING_CLEANUP_BATCH_SIZE
		)
	);

	$ids = array_map( 'intval', $ids );

	$deleted_in_batch = 0;

	foreach ( $ids as $id ) {
		if ( wp_delete_post( $id, true ) ) {
			++$deleted_in_batch;
		}
	}

	$remaining = starter_pending_products_count();

	wp_send_json_success( [
		'found_in_batch'   => count( $ids ),
		'deleted_in_batch' => $deleted_in_batch,
		'remaining'        => $remaining,
	] );
} );
