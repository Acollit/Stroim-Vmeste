<?php

get_header();
?>

<section class="b2b-hero">
	<div class="container b2b-hero__inner">
		<span class="b2b-hero__badge">Для юридических лиц</span>
		<h1 class="b2b-hero__title">Строим вместе с подрядчиками</h1>
		<p class="b2b-hero__lead">Договор, отсрочка платежа и персональный менеджер. Оставьте контакты — перезвоним в течение рабочего дня и обсудим условия.</p>
	</div>
</section>

<div class="container">
	<div class="b2b-layout">
		<div class="b2b-main">
			<h2 class="section__title">Что получают юрлица</h2>

			<div class="b2b-terms">
				<div class="b2b-term">
					<i class="b2b-term__tick" aria-hidden="true"></i>
					<h3 class="b2b-term__title">Договор поставки</h3>
					<p class="b2b-term__desc">Работаем по договору с отсрочкой платежа. Условия обсуждаются под объём.</p>
				</div>
				<div class="b2b-term">
					<i class="b2b-term__tick" aria-hidden="true"></i>
					<h3 class="b2b-term__title">Счёт за 15 минут</h3>
					<p class="b2b-term__desc">Менеджер выставляет счёт в рабочее время. Не нужно ждать до завтра.</p>
				</div>
				<div class="b2b-term">
					<i class="b2b-term__tick" aria-hidden="true"></i>
					<h3 class="b2b-term__title">Объекты в кабинете</h3>
					<p class="b2b-term__desc">Заказы разложены по стройкам с номерами договоров — видно, что и куда ушло.</p>
				</div>
				<div class="b2b-term">
					<i class="b2b-term__tick" aria-hidden="true"></i>
					<h3 class="b2b-term__title">Персональный менеджер</h3>
					<p class="b2b-term__desc">Один человек ведёт вас от заявки до отгрузки, без переключений по отделам.</p>
				</div>
				<div class="b2b-term">
					<i class="b2b-term__tick" aria-hidden="true"></i>
					<h3 class="b2b-term__title">Доставка на объект</h3>
					<p class="b2b-term__desc">Свой транспорт по Иванову и области, транспортные компании по России.</p>
				</div>
				<div class="b2b-term">
					<i class="b2b-term__tick" aria-hidden="true"></i>
					<h3 class="b2b-term__title">Резерв под график</h3>
					<p class="b2b-term__desc">Держим позиции под ваш график работ, чтобы бригада не простаивала.</p>
				</div>
			</div>

			<h2 class="section__title">Как начнём работать</h2>

			<div class="b2b-steps">
				<div class="b2b-step">
					<p class="b2b-step__num">01</p>
					<h3 class="b2b-step__title">Оставляете заявку</h3>
					<p class="b2b-step__desc">Имя и телефон — этого достаточно для первого шага.</p>
				</div>
				<div class="b2b-step">
					<p class="b2b-step__num">02</p>
					<h3 class="b2b-step__title">Перезваниваем</h3>
					<p class="b2b-step__desc">В течение рабочего дня. Уточняем объём, сроки и объекты.</p>
				</div>
				<div class="b2b-step">
					<p class="b2b-step__num">03</p>
					<h3 class="b2b-step__title">Открываем договор</h3>
					<p class="b2b-step__desc">Готовим документы, заводим объекты и выдаём доступ в кабинет.</p>
				</div>
			</div>
		</div>

		<div class="b2b-form" id="request">
			<h2 class="b2b-form__title">Оставить заявку</h2>

			<?php
			$b2b_form_id = starter_b2b_form_id();

			if ( $b2b_form_id && shortcode_exists( 'contact-form-7' ) ) {
				echo do_shortcode( sprintf( '[contact-form-7 id="%d"]', $b2b_form_id ) );
			} else {
				?>
				<p class="b2b-form__hint">Форма заявки временно недоступна. Позвоните нам: <a href="tel:+79856741253">8 985 674-12-53</a>.</p>
				<?php
			}
			?>

			<div class="b2b-form__divider" aria-hidden="true"></div>
			<p class="b2b-form__call-label">Или сразу позвоните</p>
			<p class="b2b-form__phone">8 985 674-12-53</p>
		</div>
	</div>
</div>

<?php get_footer(); ?>
