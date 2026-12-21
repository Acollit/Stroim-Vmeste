<?php

?>
	</main>

	<footer class="footer">
		<div class="container footer__inner">
			<div class="footer__brand">
				<a class="footer__logo logo" href="<?php echo esc_url( starter_url( 'home' ) ); ?>" aria-label="<?php bloginfo( 'name' ); ?> — на главную">
					<img class="logo__img" src="<?php echo esc_url( get_theme_file_uri( 'dist/img/logo-light.svg' ) ); ?>" width="218" height="53" alt="<?php bloginfo( 'name' ); ?>">
				</a>
				<p class="footer__desc">
					Строительные и отделочные материалы<br>
					в городе Иваново с 2015 года.<br>
					Магазин и шоу-рум на Рабфаковской, 17,<br>
					База на проезде Красных Зорь, 2а к 3.
				</p>
				<div class="footer__socials footer__socials--brand">
					<a class="footer__social" href="https://vk.ru/svplitka" target="_blank" rel="noopener noreferrer" aria-label="Мы во ВКонтакте">VK</a>
				</div>
			</div>

			<div class="footer__col footer__col--buyers" data-accordion>
				<button class="footer__col-title btn-reset" type="button" data-accordion-btn aria-expanded="true">
					Покупателям
					<i class="footer__col-rule" aria-hidden="true"></i>
					<span class="footer__caret" aria-hidden="true"></span>
				</button>
				<ul class="footer__list list-reset" data-accordion-body>
					<li><a class="footer__link" href="<?php echo esc_url( starter_url( 'catalog' ) ); ?>">Каталог</a></li>
					<li><a class="footer__link" href="<?php echo esc_url( starter_url( 'sales' ) ); ?>">Акции</a></li>
					<li><a class="footer__link" href="<?php echo esc_url( starter_url( 'novelties' ) ); ?>">Новинки</a></li>
					<li><a class="footer__link" href="<?php echo esc_url( starter_url( 'hits' ) ); ?>">Хиты продаж</a></li>
					<li><a class="footer__link" href="<?php echo esc_url( starter_url( 'blog' ) ); ?>">Блог</a></li>
					<li><a class="footer__link" href="<?php echo esc_url( starter_url( 'about' ) ); ?>">О компании</a></li>
					<li><a class="footer__link" href="<?php echo esc_url( starter_url( 'reviews' ) ); ?>">Отзывы</a></li>
					<li><a class="footer__link" href="<?php echo esc_url( starter_url( 'contacts' ) ); ?>">Контакты</a></li>
				</ul>
			</div>

			<div class="footer__col footer__col--terms" data-accordion>
				<button class="footer__col-title btn-reset" type="button" data-accordion-btn aria-expanded="false">
					Условия
					<i class="footer__col-rule" aria-hidden="true"></i>
					<span class="footer__caret" aria-hidden="true"></span>
				</button>
				<ul class="footer__list list-reset" data-accordion-body>
					<li><a class="footer__link" href="<?php echo esc_url( starter_url( 'delivery' ) ); ?>">Доставка</a></li>
					<li><a class="footer__link" href="<?php echo esc_url( starter_url( 'delivery' ) ); ?>">Оплата</a></li>
					<li><a class="footer__link" href="#docs">Возврат и обмен</a></li>
					<li><a class="footer__link" href="#docs">Гарантия</a></li>
					<li><a class="footer__link" href="<?php echo esc_url( starter_url( 'b2b' ) ); ?>">Юридическим лицам</a></li>
					<li><a class="footer__link" href="<?php echo esc_url( starter_url( 'account-orders' ) ); ?>">Личный кабинет</a></li>
				</ul>
			</div>

			<div class="footer__col footer__col--docs" id="docs" data-accordion>
				<button class="footer__col-title btn-reset" type="button" data-accordion-btn aria-expanded="false">
					Документы
					<i class="footer__col-rule" aria-hidden="true"></i>
					<span class="footer__caret" aria-hidden="true"></span>
				</button>
				<ul class="footer__list list-reset" data-accordion-body>
					<li><a class="footer__link" href="<?php echo esc_url( starter_url( 'privacy' ) ); ?>">Политика конфиденциальности</a></li>
					<li><a class="footer__link" href="<?php echo esc_url( starter_url( 'documents' ) ); ?>">Согласие на обработку данных</a></li>
					<li><a class="footer__link" href="<?php echo esc_url( starter_url( 'documents' ) ); ?>">Публичная оферта</a></li>
					<li><a class="footer__link" href="<?php echo esc_url( starter_url( 'documents' ) ); ?>">Сертификаты — по запросу</a></li>
				</ul>

				<div class="footer__contacts footer__contacts--docs">
					<h3 class="footer__contacts-title">Контакты</h3>
					<a class="footer__phone" href="tel:+79856741253">8 985 674-12-53</a>
					<p class="footer__hours">
						Магазин: Пн–Пт 9:00–18:00 · Сб 9:00–16:00<br>
						База: Пн–Пт 8:00–17:00 · Сб 9:00–14:00
					</p>
				</div>
			</div>

			<div class="footer__contacts footer__contacts--stack">
				<a class="footer__phone" href="tel:+79856741253">8 985 674-12-53</a>
				<p class="footer__hours footer__hours--compact">Магазин: Пн–Пт 9:00–18:00 · Сб 9:00–16:00<br>База: Пн–Пт 8:00–17:00 · Сб 9:00–14:00</p>
				<div class="footer__socials footer__socials--stack">
					<a class="footer__social footer__social--wide" href="https://vk.ru/svplitka" target="_blank" rel="noopener noreferrer" aria-label="Мы во ВКонтакте">
						<span class="footer__social-short">VK</span>
						<span class="footer__social-full">ВКонтакте</span>
					</a>
				</div>
			</div>
		</div>

		<div class="container footer__bottom">
			<ul class="footer__pay list-reset">
				<li class="footer__pay-item">MIR</li>
				<li class="footer__pay-item">VISA</li>
				<li class="footer__pay-item">MC</li>
				<li class="footer__pay-item">СБП</li>
			</ul>
			<div class="footer__legal">
				<p class="footer__legal-line">ООО «СВ» · ИНН 3702124940 · ОГРН 1153702027038</p>
				<p class="footer__legal-line footer__legal-line--address">Иваново, ул. Рабфаковская, 17</p>
				<p class="footer__legal-line footer__legal-line--offer">© <?php echo esc_html( date( 'Y' ) ); ?> <?php bloginfo( 'name' ); ?>. Цены на сайте не являются публичной офертой.</p>
			</div>
			<p class="footer__copy">© 2015–<?php echo esc_html( date( 'Y' ) ); ?> <?php bloginfo( 'name' ); ?></p>
			<p class="footer__dev">Сайт разработан студией <a class="footer__dev-link" href="https://ulaev.agency" target="_blank" rel="noopener noreferrer">ulaev.agency</a></p>
		</div>

		<button class="chat btn-reset" type="button" data-modal-open="callback-modal" aria-label="Заказать обратный звонок">
			<span class="chat__icon" aria-hidden="true"></span>
		</button>
	</footer>

	<div class="modal-overlay" id="callback-modal" data-modal-overlay>
		<div class="modal modal--narrow" role="dialog" aria-modal="true" aria-labelledby="callback-modal-title">
			<div class="modal__head">
				<div class="modal__title-group">
					<h2 class="modal__title" id="callback-modal-title">Заказать обратный звонок</h2>
					<p class="modal__desc">Оставьте имя и телефон — перезвоним в рабочее время.</p>
				</div>
				<button class="modal__close btn-reset" type="button" data-modal-close aria-label="Закрыть">
					<img src="<?php echo esc_url( get_theme_file_uri( 'dist/img/icon-close.svg' ) ); ?>" width="20" height="20" alt="">
				</button>
			</div>

			<div class="modal__body callback-modal__body">
				<?php
				$callback_form_id = starter_callback_form_id();

				if ( $callback_form_id && shortcode_exists( 'contact-form-7' ) ) {
					echo do_shortcode( sprintf( '[contact-form-7 id="%d" html_class="callback-modal__form"]', $callback_form_id ) );
				} else {
					?>
					<p class="callback-modal__unavailable">Форма обратного звонка временно недоступна. Позвоните нам: <a href="tel:+79856741253">8 985 674-12-53</a>.</p>
					<?php
				}
				?>
			</div>
		</div>
	</div>

	<div class="modal-overlay" id="lead-success-modal" data-modal-overlay>
		<div class="modal modal--narrow" role="dialog" aria-modal="true" aria-labelledby="lead-success-modal-title">
			<div class="modal__head">
				<div class="modal__title-group">
					<h2 class="modal__title" id="lead-success-modal-title">Заявка отправлена</h2>
					<p class="modal__desc">Мы получили вашу заявку, скоро вам позвонит менеджер.</p>
				</div>
				<button class="modal__close btn-reset" type="button" data-modal-close aria-label="Закрыть">
					<img src="<?php echo esc_url( get_theme_file_uri( 'dist/img/icon-close.svg' ) ); ?>" width="20" height="20" alt="">
				</button>
			</div>
		</div>
	</div>

	<div class="modal-overlay" id="delivery-terms-modal" data-modal-overlay>
		<div class="modal" role="dialog" aria-modal="true" aria-labelledby="delivery-terms-modal-title">
			<div class="modal__head">
				<h2 class="modal__title" id="delivery-terms-modal-title">Сроки доставки под заказ</h2>
				<button class="modal__close btn-reset" type="button" data-modal-close aria-label="Закрыть">
					<img src="<?php echo esc_url( get_theme_file_uri( 'dist/img/icon-close.svg' ) ); ?>" width="20" height="20" alt="">
				</button>
			</div>
			<div class="modal__body">
				<p>Этот товар привозится под заказ — точный срок поставки зависит от поставщика и уточняется у менеджера.</p>
				<p>Позвоните по телефону <a href="tel:+79856741253">8 985 674-12-53</a> или оставьте заявку — сроки и стоимость доставки сообщим после уточнения.</p>
			</div>
			<div class="modal__footer">
				<button class="btn btn--outline-dark" type="button" data-modal-close>Закрыть</button>
				<a class="btn btn--red" href="tel:+79856741253">Позвонить менеджеру</a>
			</div>
		</div>
	</div>

	<div class="cookie" data-cookie>
		<div class="container cookie__inner">
			<p class="cookie__text">Мы собираем cookie-файлы. Они нужны, чтобы сайт помнил корзину, избранное и город доставки. Подробнее — в политике конфиденциальности.</p>
			<div class="cookie__actions">
				<button class="btn btn--outline-dark cookie__btn" type="button" data-cookie-close data-cookie-choice="necessary">Только необходимые</button>
				<button class="btn btn--red cookie__btn" type="button" data-cookie-close data-cookie-choice="all">Принять</button>
			</div>
		</div>
	</div>
</div>

<?php wp_footer(); ?>

</body>

</html>
