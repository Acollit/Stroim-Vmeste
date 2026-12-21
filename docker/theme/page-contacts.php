<?php

get_header();

$places_points = [
	[
		'coords'  => '57.003299,40.946181',
		'label'   => 'Магазин и шоу-рум',
		'address' => 'Рабфаковская, 17',
	],
	[
		'coords'  => '57.004912,40.935976',
		'label'   => 'База и отгрузка объёмов',
		'address' => 'Проезд Красных Зорь, 2а к 3',
	],
];
?>

<div class="container">
	<nav class="breadcrumbs" aria-label="Хлебные крошки">
		<a class="breadcrumbs__link" href="<?php echo esc_url( starter_url( 'home' ) ); ?>">Главная</a>
		<span class="breadcrumbs__sep">/</span>
		<span class="breadcrumbs__current">Контакты</span>
	</nav>

	<section class="section places" id="places">
		<div class="section__head">
			<i class="brick-tick" aria-hidden="true"></i>
			<h1 class="section__title">Где нас найти</h1>
			<i class="section__rule" aria-hidden="true"></i>
			<a class="section__more" href="<?php echo esc_url( starter_url( 'documents' ) ); ?>#requisites"><span class="section__more-full">Реквизиты компании</span><span class="section__more-short">Реквизиты</span> →</a>
		</div>

		<div class="places__body">
			<div class="places__map" data-yandex-map data-points="<?php echo esc_attr( wp_json_encode( $places_points ) ); ?>">
				<div class="places__map-canvas" data-yandex-map-canvas aria-label="Карта: магазин на Рабфаковской, 17 и магазин с отгрузкой объёмов на проезде Красных Зорь, 2а к 3"></div>
				<a class="places__map-note" href="https://yandex.ru/maps/org/stroimvmeste/140939416487/" target="_blank" rel="noopener">Открыть на Яндекс.Картах</a>
			</div>
			<div class="places__grid">
				<div class="places__item">
					<p class="places__label">Магазин и шоу-рум</p>
					<h2 class="places__title">Рабфаковская, 17</h2>
					<p class="places__area">Иваново, Октябрьский район</p>
					<dl class="places__rows">
						<div class="places__row places__row--hours">
							<dt class="places__key">Часы</dt>
							<dd class="places__value">Пн–Пт 9:00–18:00 · Сб 9:00–16:00</dd>
						</div>
						<div class="places__row places__row--extra">
							<dt class="places__key">Телефон</dt>
							<dd class="places__value"><a class="places__phone" href="tel:+79856741721">8 985 674-17-21</a></dd>
						</div>
						<div class="places__row places__row--extra">
							<dt class="places__key">Здесь</dt>
							<dd class="places__value">Образцы дверей и плитки, самовывоз, касса, краска, колеровка, сантехника</dd>
						</div>
					</dl>
				</div>

				<div class="places__item">
					<p class="places__label">База и отгрузка объёмов</p>
					<h2 class="places__title">Проезд Красных Зорь, 2а к 3</h2>
					<p class="places__area">Иваново, промзона</p>
					<dl class="places__rows">
						<div class="places__row places__row--hours">
							<dt class="places__key">Часы</dt>
							<dd class="places__value">Пн–Пт 8:00–17:00 · Сб 9:00–14:00</dd>
						</div>
						<div class="places__row places__row--extra">
							<dt class="places__key">Телефон</dt>
							<dd class="places__value"><a class="places__phone" href="tel:+79856741253">8 985 674-12-53</a></dd>
						</div>
						<div class="places__row places__row--extra">
							<dt class="places__key">Здесь</dt>
							<dd class="places__value">Смеси, клеи, ГКЛ, краска, кирпич, профиль</dd>
						</div>
					</dl>
				</div>
			</div>
		</div>
	</section>
</div>

<?php get_footer(); ?>
