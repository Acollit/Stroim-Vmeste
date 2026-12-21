<?php

defined( 'ABSPATH' ) || exit;

$config = starter_city_delivery_config();
?>
<div class="modal-overlay" id="delivery-map-modal" data-modal-overlay>
	<div class="modal modal--map" role="dialog" aria-modal="true" aria-labelledby="delivery-map-modal-title">
		<div class="modal__head">
			<div class="modal__title-group">
				<h2 class="modal__title" id="delivery-map-modal-title">Доставка и подъём материалов</h2>
				<p class="modal__desc">Рассчитайте стоимость доставки по городу и подъёма — как в калькуляторе на объекте.</p>
			</div>
			<button class="modal__close btn-reset" type="button" data-modal-close aria-label="Закрыть">
				<img src="<?php echo esc_url( get_theme_file_uri( 'dist/img/icon-close.svg' ) ); ?>" width="20" height="20" alt="">
			</button>
		</div>

		<div class="modal__body delivery-map-modal__body">
			<section class="delivery-map-modal__section">
				<h3 class="delivery-map-modal__section-title">1. Доставка</h3>

				<div class="delivery-map-modal__search">
					<input class="modal__input" type="text" placeholder="Адрес, например: Ленина 25" data-address-map-search>
					<button class="btn btn--outline-dark" type="button" data-address-map-search-btn>Найти</button>
				</div>

				<div class="delivery-map-modal__field">
					<label class="modal__label" for="delivery-map-district">Или фиксированный район (цена не зависит от адреса)</label>
					<select class="modal__input" id="delivery-map-district" data-address-map-district>
						<option value="">— по адресу (расчёт по карте) —</option>
						<?php foreach ( $config['districts'] as $i => $district ) : ?>
							<option value="<?php echo esc_attr( $i ); ?>"><?php echo esc_html( $district['name'] ); ?> — <?php echo wp_kses_post( wc_price( $district['price'] ) ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>

				<div class="delivery-map-modal__map" data-address-map>
					<div class="delivery-map-modal__map-canvas" data-address-map-canvas></div>
				</div>

				<div class="delivery-map-modal__result" data-address-map-result>
					<p class="delivery-map-modal__muted">Кликните по карте или найдите адрес.</p>
				</div>

				<div class="delivery-map-modal__legend">
					<span><i class="delivery-map-modal__dot" style="background:#1677d2"></i>Зона доставки</span>
					<span><i class="delivery-map-modal__dot" style="background:#e8710a"></i>Допуск 15%</span>
					<span><i class="delivery-map-modal__dot" style="background:#d93025"></i>Выбранный адрес</span>
					<span><i class="delivery-map-modal__dot" style="background:#23753a"></i>Маршрут по дорогам</span>
				</div>
			</section>

			<div class="delivery-map-modal__total">
				<div class="delivery-map-modal__total-line"><span>Доставка</span><strong data-total-delivery>0 ₽</strong></div>
				<div class="delivery-map-modal__total-main"><span>ИТОГО</span><b data-total-grand>0 ₽</b></div>
			</div>
		</div>

		<div class="modal__footer delivery-map-modal__footer">
			<button class="btn btn--outline-dark" type="button" data-modal-close>Закрыть</button>
			<button class="btn btn--outline-dark" type="button" data-reset-calc>Сбросить</button>
			<button class="btn btn--red" type="button" style="flex-grow: 1" data-address-map-confirm disabled>Выбрать этот адрес</button>
		</div>
	</div>
</div>
