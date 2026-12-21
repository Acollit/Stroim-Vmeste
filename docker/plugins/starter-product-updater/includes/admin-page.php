<?php
/**
 * Страница в админке: загрузка CSV/ZIP со спарсенными товарами и запуск
 * обновления категорий/характеристик/картинок у товаров WooCommerce.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const STARTER_PU_CAP = 'manage_woocommerce';

add_action( 'admin_menu', function (): void {
	add_submenu_page(
		'woocommerce',
		'Обновление товаров из парсинга',
		'Обновление товаров (парсинг)',
		STARTER_PU_CAP,
		'starter-product-updater',
		'starter_pu_render_page'
	);
} );

add_action( 'admin_post_starter_pu_start_job', 'starter_pu_handle_start_job' );
add_action( 'wp_ajax_starter_pu_batch', 'starter_pu_handle_ajax_batch' );

function starter_pu_handle_start_job(): void {
	if ( ! current_user_can( STARTER_PU_CAP ) ) {
		wp_die( 'Недостаточно прав.' );
	}

	check_admin_referer( 'starter_pu_start_job' );

	if ( ! class_exists( 'WooCommerce' ) ) {
		wp_die( 'WooCommerce не активирован.' );
	}

	$files = $_FILES['csv_files'] ?? null;

	if ( ! $files || empty( $files['name'][0] ) ) {
		wp_safe_redirect( add_query_arg( [ 'page' => 'starter-product-updater', 'starter_pu_error' => 'no_files' ], admin_url( 'admin.php' ) ) );
		exit;
	}

	// $_FILES для name="csv_files[]" приходит "транспонированным" — разворачиваем в список обычных файловых массивов.
	$uploaded = [];
	foreach ( $files['name'] as $i => $name ) {
		if ( '' === $name || UPLOAD_ERR_OK !== $files['error'][ $i ] ) {
			continue;
		}
		$uploaded[] = [
			'name'     => $name,
			'tmp_name' => $files['tmp_name'][ $i ],
		];
	}

	$job_id = starter_pu_create_job( $uploaded );
	$job    = starter_pu_get_job( $job_id );

	if ( $job ) {
		$job['options'] = [
			'categories' => ! empty( $_POST['opt_categories'] ),
			'attributes' => ! empty( $_POST['opt_attributes'] ),
			'images'     => ! empty( $_POST['opt_images'] ),
		];
		starter_pu_save_job( $job_id, $job );
	}

	wp_safe_redirect( add_query_arg( [ 'page' => 'starter-product-updater', 'job' => $job_id ], admin_url( 'admin.php' ) ) );
	exit;
}

function starter_pu_handle_ajax_batch(): void {
	check_ajax_referer( 'starter_pu_batch' );

	if ( ! current_user_can( STARTER_PU_CAP ) ) {
		wp_send_json_error( [ 'message' => 'Недостаточно прав.' ], 403 );
	}

	$job_id = sanitize_text_field( wp_unslash( $_POST['job_id'] ?? '' ) );
	$job    = starter_pu_get_job( $job_id );

	if ( null === $job ) {
		wp_send_json_error( [ 'message' => 'Задача не найдена или истекла.' ] );
	}

	$job = starter_pu_process_batch( $job_id, $job['options'] ?? [] );

	wp_send_json_success( [
		'status'     => $job['status'],
		'error'      => $job['error'] ?? null,
		'totals'     => $job['totals'],
		'file_index' => $job['file_index'],
		'file_count' => count( $job['files'] ),
		'log_tail'   => starter_pu_job_log_tail( $job, 20 ),
		'log_url'    => starter_pu_job_log_url( $job_id ),
	] );
}

function starter_pu_job_log_tail( array $job, int $lines ): array {
	if ( empty( $job['log_path'] ) || ! file_exists( $job['log_path'] ) ) {
		return [];
	}

	$all = array_filter( explode( "\n", (string) file_get_contents( $job['log_path'] ) ) );
	return array_slice( $all, -1 * $lines );
}

function starter_pu_job_log_url( string $job_id ): ?string {
	$job = starter_pu_get_job( $job_id );

	if ( null === $job || empty( $job['log_path'] ) ) {
		return null;
	}

	$upload = wp_upload_dir();
	return str_replace( $upload['basedir'], $upload['baseurl'], $job['log_path'] );
}

function starter_pu_render_page(): void {
	if ( ! current_user_can( STARTER_PU_CAP ) ) {
		return;
	}

	$job_id = sanitize_text_field( wp_unslash( $_GET['job'] ?? '' ) );
	$job    = $job_id ? starter_pu_get_job( $job_id ) : null;

	echo '<div class="wrap"><h1>Обновление товаров по данным парсинга</h1>';

	if ( ! class_exists( 'WooCommerce' ) ) {
		echo '<div class="notice notice-error"><p>WooCommerce не активирован — плагин работает только с товарами WooCommerce.</p></div></div>';
		return;
	}

	if ( isset( $_GET['starter_pu_error'] ) && 'no_files' === $_GET['starter_pu_error'] ) {
		echo '<div class="notice notice-error"><p>Не выбрано ни одного файла.</p></div>';
	}

	if ( $job ) {
		starter_pu_render_job_page( $job_id, $job );
	} else {
		starter_pu_render_upload_form();
	}

	echo '</div>';
}

function starter_pu_render_upload_form(): void {
	?>
	<p>
		Загрузите CSV-файлы (колонки <code>url,name,category,images,attributes</code>) или ZIP-архив с такими CSV —
		например, всю папку <code>output</code> из результата парсинга. Товары ищутся по совпадению названия
		(точный артикул в исходных данных отсутствует), поэтому часть строк может остаться без совпадения —
		это нормально, итог будет виден в журнале после обработки.
	</p>
	<p>
		Также поддерживается выгрузка номенклатуры с колонками <code>НаименованиеТовара</code>,
		<code>Уровень4</code> и <code>Уровень3</code> (заголовок может идти после строк описания).
		Для неё <code>Уровень4</code> становится родительской категорией, а <code>Уровень3</code> —
		вложенной; товары сопоставляются по названию. Строки без обоих уровней категорий не меняют категории товара.
	</p>
	<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<?php wp_nonce_field( 'starter_pu_start_job' ); ?>
		<input type="hidden" name="action" value="starter_pu_start_job" />

		<table class="form-table">
			<tr>
				<th><label for="csv_files">Файлы (CSV или ZIP)</label></th>
				<td><input type="file" id="csv_files" name="csv_files[]" accept=".csv,.zip" multiple required /></td>
			</tr>
			<tr>
				<th>Что обновлять</th>
				<td>
					<label><input type="checkbox" name="opt_categories" value="1" checked /> Категории</label><br />
					<label><input type="checkbox" name="opt_attributes" value="1" checked /> Характеристики (атрибуты)</label><br />
					<label><input type="checkbox" name="opt_images" value="1" checked /> Картинки</label>
				</td>
			</tr>
		</table>

		<p class="submit">
			<button type="submit" class="button button-primary">Загрузить и начать обновление</button>
		</p>
	</form>
	<?php
}

function starter_pu_render_job_page( string $job_id, array $job ): void {
	if ( 'error' === $job['status'] ) {
		printf( '<div class="notice notice-error"><p>%s</p></div>', esc_html( $job['error'] ?? 'Ошибка.' ) );
		printf( '<p><a class="button" href="%s">← Назад к загрузке</a></p>', esc_url( admin_url( 'admin.php?page=starter-product-updater' ) ) );
		return;
	}

	$ajax_nonce = wp_create_nonce( 'starter_pu_batch' );
	$log_url    = esc_url( (string) starter_pu_job_log_url( $job_id ) );
	?>
	<div
		id="starter-pu-progress"
		data-job-id="<?php echo esc_attr( $job_id ); ?>"
		data-nonce="<?php echo esc_attr( $ajax_nonce ); ?>"
		data-ajax-url="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>"
		data-status="<?php echo esc_attr( $job['status'] ); ?>"
	>
		<p><strong>Файлов:</strong> <span data-field="file_progress"><?php echo esc_html( $job['file_index'] . ' / ' . count( $job['files'] ) ); ?></span></p>
		<p>
			Обработано строк: <span data-field="rows_seen"><?php echo esc_html( (string) $job['totals']['rows_seen'] ); ?></span> ·
			Найдено и обновлено: <span data-field="matched"><?php echo esc_html( (string) $job['totals']['matched'] ); ?></span> ·
			Не найдено: <span data-field="not_found"><?php echo esc_html( (string) $job['totals']['not_found'] ); ?></span> ·
			Ошибок: <span data-field="errors"><?php echo esc_html( (string) $job['totals']['errors'] ); ?></span>
		</p>
		<p data-field="status-line">
			<?php echo 'done' === $job['status'] ? '<strong>Готово.</strong>' : 'Выполняется, не закрывайте страницу…'; ?>
		</p>
		<p><a data-field="log-link" href="<?php echo $log_url; ?>" target="_blank">Скачать журнал (CSV)</a></p>
		<pre data-field="log-tail" style="background:#fff;border:1px solid #ccd0d4;padding:10px;max-height:300px;overflow:auto;"><?php
			echo esc_html( implode( "\n", starter_pu_job_log_tail( $job, 20 ) ) );
		?></pre>
		<p><a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=starter-product-updater' ) ); ?>">← Загрузить другой файл</a></p>
	</div>
	<script>
	(function () {
		var root = document.getElementById('starter-pu-progress');
		if (!root || root.dataset.status === 'done' || root.dataset.status === 'error') return;

		var jobId = root.dataset.jobId;
		var nonce = root.dataset.nonce;
		var ajaxUrl = root.dataset.ajaxUrl;

		function field(name) { return root.querySelector('[data-field="' + name + '"]'); }

		function tick() {
			var body = new URLSearchParams();
			body.set('action', 'starter_pu_batch');
			body.set('job_id', jobId);
			body.set('_ajax_nonce', nonce);

			fetch(ajaxUrl, { method: 'POST', body: body, credentials: 'same-origin' })
				.then(function (r) { return r.json(); })
				.then(function (res) {
					if (!res || !res.success) {
						field('status-line').innerHTML = '<strong>Ошибка опроса задачи.</strong>';
						return;
					}

					var data = res.data;
					field('file_progress').textContent = data.file_index + ' / ' + data.file_count;
					field('rows_seen').textContent = data.totals.rows_seen;
					field('matched').textContent = data.totals.matched;
					field('not_found').textContent = data.totals.not_found;
					field('errors').textContent = data.totals.errors;
					field('log-tail').textContent = (data.log_tail || []).join('\n');

					if (data.status === 'done') {
						field('status-line').innerHTML = '<strong>Готово.</strong>';
						return;
					}

					if (data.status === 'error') {
						field('status-line').innerHTML = '<strong>Ошибка: ' + (data.error || '') + '</strong>';
						return;
					}

					setTimeout(tick, 500);
				})
				.catch(function () {
					setTimeout(tick, 3000);
				});
		}

		tick();
	})();
	</script>
	<?php
}
