<?php

get_header();
?>

<div class="container">
	<nav class="breadcrumbs" aria-label="Хлебные крошки">
		<a class="breadcrumbs__link" href="<?php echo esc_url( starter_url( 'home' ) ); ?>">Главная</a>
		<span class="breadcrumbs__sep">/</span>
		<span class="breadcrumbs__current">Доставка и оплата</span>
	</nav>

	<h1 class="page-title">Доставка и оплата</h1>
	<p class="page-lead">Забрать из магазина в городе Иваново или отправить транспортной компанией по России. Юрлицам — счёт и работа по договору.</p>

	<section class="section">
		<div class="section__head">
			<i class="brick-tick" aria-hidden="true"></i>
			<h2 class="section__title">Как получить заказ</h2>
			<i class="section__rule" aria-hidden="true"></i>
		</div>

		<div class="delivery-methods">
			<div class="delivery-methods__item">
				<div class="delivery-methods__head">
					<h3 class="delivery-methods__title">Самовывоз — Рабфаковская, 17</h3>
					<span class="delivery-methods__price">Бесплатно</span>
				</div>
				<p class="delivery-methods__desc">Готов в день заказа при оформлении до 16:00. Двери, плитка, краски, крепёж.</p>
			</div>
			<div class="delivery-methods__item">
				<div class="delivery-methods__head">
					<h3 class="delivery-methods__title">Самовывоз — магазин на пр-де Красных Зорь, 2а к 3</h3>
					<span class="delivery-methods__price">Бесплатно</span>
				</div>
				<p class="delivery-methods__desc">Отгрузка день в день, погрузка бесплатно</p>
			</div>
			<div class="delivery-methods__item">
				<div class="delivery-methods__head">
					<h3 class="delivery-methods__title">Доставка по городу Иваново</h3>
					<span class="delivery-methods__price delivery-methods__price--paid">от 1000 ₽</span>
				</div>
				<p class="delivery-methods__desc">На следующий день. Подъём на этаж рассчитывается отдельно.</p>
			</div>
			<div class="delivery-methods__item">
				<div class="delivery-methods__head">
					<h3 class="delivery-methods__title">Транспортная компания</h3>
					<span class="delivery-methods__price delivery-methods__price--paid">по тарифу ТК</span>
				</div>
				<p class="delivery-methods__desc">Вся Россия. Отправляем после подтверждения и оплаты, трек-номер в кабинете.</p>
			</div>
		</div>
	</section>

	<section class="section">
		<div class="section__head">
			<i class="brick-tick" aria-hidden="true"></i>
			<h2 class="section__title">Как оплатить</h2>
			<i class="section__rule" aria-hidden="true"></i>
		</div>

		<div class="payment-methods">
			<div class="payment-methods__col">
				<h3 class="payment-methods__title">Физическим лицам</h3>
				<ul class="payment-methods__list">
					<li class="payment-methods__item">Наличными при получении в магазине</li>
					<li class="payment-methods__item">Безналичным переводом при оформлении заказа на сайте</li>
				</ul>
				<div class="payment-methods__cards">
					<span class="payment-methods__card">MIR</span>
					<span class="payment-methods__card">VISA</span>
					<span class="payment-methods__card">MC</span>
					<span class="payment-methods__card">СБП</span>
				</div>
			</div>
			<div class="payment-methods__col payment-methods__col--legal">
				<h3 class="payment-methods__title">Юридическим лицам</h3>
				<ul class="payment-methods__list">
					<li class="payment-methods__item">Безналичный расчёт по счёту</li>
					<li class="payment-methods__item">Счёт выставляет менеджер — не автоматически на сайте</li>
					<li class="payment-methods__item">Отсрочка платежа по договору</li>
					<li class="payment-methods__item">Закрывающие документы по ЭДО или почтой</li>
				</ul>
				<a class="btn btn--red" href="<?php echo esc_url( starter_url( 'b2b' ) ); ?>#request">Запросить счёт</a>
			</div>
		</div>
	</section>

	<section class="section">
		<div class="section__head">
			<i class="brick-tick" aria-hidden="true"></i>
			<h2 class="section__title">Частые вопросы</h2>
			<i class="section__rule" aria-hidden="true"></i>
		</div>

		<div class="faq">
			<div class="faq__item" data-accordion>
				<button class="faq__btn btn-reset" type="button" data-accordion-btn aria-expanded="true">
					<span class="faq__title">Можно ли вернуть товар, если не подошёл?</span>
					<span class="faq__icon" aria-hidden="true"></span>
				</button>
				<p class="faq__body" data-accordion-body>Да, в течение 14 дней для товара надлежащего качества в неповреждённой упаковке. Смеси и краски вскрытых упаковок возврату не подлежат — это расходные материалы.</p>
			</div>
			<div class="faq__item" data-accordion>
				<button class="faq__btn btn-reset" type="button" data-accordion-btn aria-expanded="false">
					<span class="faq__title">Считаете ли вы подрезку плитки?</span>
					<span class="faq__icon" aria-hidden="true"></span>
				</button>
				<p class="faq__body" data-accordion-body>Да, закладываем запас 10–15% на подрезку и брак. Точный процент зависит от раскладки и размера плитки — уточним при подборе.</p>
			</div>
			<div class="faq__item" data-accordion>
				<button class="faq__btn btn-reset" type="button" data-accordion-btn aria-expanded="false">
					<span class="faq__title">Что делать, если товара не хватило на объект?</span>
					<span class="faq__icon" aria-hidden="true"></span>
				</button>
				<p class="faq__body" data-accordion-body>Свяжитесь с менеджером по номеру заказа — при наличии на складе довезём партию в течение 1–2 дней, для транспортных компаний срок зависит от рейса.</p>
			</div>
			<div class="faq__item" data-accordion>
				<button class="faq__btn btn-reset" type="button" data-accordion-btn aria-expanded="false">
					<span class="faq__title">Как быстро выставляется счёт юрлицу?</span>
					<span class="faq__icon" aria-hidden="true"></span>
				</button>
				<p class="faq__body" data-accordion-body>В течение рабочего дня после согласования спецификации с менеджером. Счёт направляем на почту и через ЭДО.</p>
			</div>
			<div class="faq__item" data-accordion>
				<button class="faq__btn btn-reset" type="button" data-accordion-btn aria-expanded="false">
					<span class="faq__title">Доставляете ли в другие города области?</span>
					<span class="faq__icon" aria-hidden="true"></span>
				</button>
				<p class="faq__body" data-accordion-body>Да, через транспортные компании по всей области и России. Стоимость и сроки — по тарифу перевозчика.</p>
			</div>
		</div>
	</section>
</div>

<?php get_footer(); ?>
