<?php

?>
<div class="mobile-menu" data-menu>
	<div class="mobile-menu__scroll">
		<div class="mobile-menu__auth">
			<a class="btn btn--dark mobile-menu__auth-btn" href="<?php echo esc_url( starter_url( 'account' ) ); ?>"><?php echo is_user_logged_in() ? 'Кабинет' : 'Войти'; ?></a>
			<a class="btn btn--outline mobile-menu__auth-btn" href="<?php echo esc_url( starter_url( 'b2b' ) ); ?>">Юрлицам</a>
		</div>

		<h2 class="mobile-menu__title">Каталог</h2>

		<ul class="mobile-menu__list list-reset">
			<li class="mobile-menu__item">
				<a class="mobile-menu__link mobile-menu__link--sale" href="<?php echo esc_url( starter_url( 'sales' ) ); ?>">
					<i class="mobile-menu__mark" aria-hidden="true"></i>Акции
					<span class="mobile-menu__chevron" aria-hidden="true"></span>
				</a>
			</li>
			<li class="mobile-menu__item" data-accordion>
				<button class="mobile-menu__link mobile-menu__link--toggle btn-reset" type="button" data-accordion-btn aria-expanded="true">
					Двери и фурнитура
					<span class="mobile-menu__caret" aria-hidden="true"></span>
				</button>
				<ul class="mobile-menu__sub list-reset" data-accordion-body>
					<li><a class="mobile-menu__sublink" href="<?php echo esc_url( starter_category_url( 'dveri-i-furnitura' ) ); ?>">Межкомнатные двери<span class="mobile-menu__chevron" aria-hidden="true"></span></a></li>
					<li><a class="mobile-menu__sublink" href="<?php echo esc_url( starter_category_url( 'dveri-i-furnitura' ) ); ?>">Входные двери<span class="mobile-menu__chevron" aria-hidden="true"></span></a></li>
					<li><a class="mobile-menu__sublink" href="<?php echo esc_url( starter_category_url( 'dveri-i-furnitura' ) ); ?>">Дверная фурнитура<span class="mobile-menu__chevron" aria-hidden="true"></span></a></li>
					<li><a class="mobile-menu__sublink" href="<?php echo esc_url( starter_category_url( 'dveri-i-furnitura' ) ); ?>">Блоки и доборы<span class="mobile-menu__chevron" aria-hidden="true"></span></a></li>
				</ul>
			</li>
			<li class="mobile-menu__item" data-accordion>
				<button class="mobile-menu__link mobile-menu__link--toggle btn-reset" type="button" data-accordion-btn aria-expanded="false">
					Плитка и керамогранит
					<span class="mobile-menu__caret" aria-hidden="true"></span>
				</button>
				<ul class="mobile-menu__sub list-reset" data-accordion-body>
					<li><a class="mobile-menu__sublink" href="<?php echo esc_url( starter_category_url( 'tile' ) ); ?>">Кафель<span class="mobile-menu__chevron" aria-hidden="true"></span></a></li>
					<li><a class="mobile-menu__sublink" href="<?php echo esc_url( starter_category_url( 'tile' ) ); ?>">Керамогранит<span class="mobile-menu__chevron" aria-hidden="true"></span></a></li>
					<li><a class="mobile-menu__sublink" href="<?php echo esc_url( starter_category_url( 'tile' ) ); ?>">Мозаика<span class="mobile-menu__chevron" aria-hidden="true"></span></a></li>
				</ul>
			</li>
			<li class="mobile-menu__item" data-accordion>
				<button class="mobile-menu__link mobile-menu__link--toggle btn-reset" type="button" data-accordion-btn aria-expanded="false">
					Напольные покрытия
					<span class="mobile-menu__caret" aria-hidden="true"></span>
				</button>
				<ul class="mobile-menu__sub list-reset" data-accordion-body>
					<li><a class="mobile-menu__sublink" href="<?php echo esc_url( starter_category_url( 'napolnye-pokrytiya' ) ); ?>">Ламинат<span class="mobile-menu__chevron" aria-hidden="true"></span></a></li>
					<li><a class="mobile-menu__sublink" href="<?php echo esc_url( starter_category_url( 'napolnye-pokrytiya' ) ); ?>">Линолеум<span class="mobile-menu__chevron" aria-hidden="true"></span></a></li>
					<li><a class="mobile-menu__sublink" href="<?php echo esc_url( starter_category_url( 'napolnye-pokrytiya' ) ); ?>">Плинтус и плитка ПВХ<span class="mobile-menu__chevron" aria-hidden="true"></span></a></li>
				</ul>
			</li>
			<li class="mobile-menu__item" data-accordion>
				<button class="mobile-menu__link mobile-menu__link--toggle btn-reset" type="button" data-accordion-btn aria-expanded="false">
					Сантехника и комплектующие
					<span class="mobile-menu__caret" aria-hidden="true"></span>
				</button>
				<ul class="mobile-menu__sub list-reset" data-accordion-body>
					<li><a class="mobile-menu__sublink" href="<?php echo esc_url( starter_category_url( 'santehnika-i-komplektujushhie' ) ); ?>">Ванны, смесители, унитазы<span class="mobile-menu__chevron" aria-hidden="true"></span></a></li>
					<li><a class="mobile-menu__sublink" href="<?php echo esc_url( starter_category_url( 'santehnika-i-komplektujushhie' ) ); ?>">Душевые кабины<span class="mobile-menu__chevron" aria-hidden="true"></span></a></li>
					<li><a class="mobile-menu__sublink" href="<?php echo esc_url( starter_category_url( 'santehnika-i-komplektujushhie' ) ); ?>">Полипропилен, канализация<span class="mobile-menu__chevron" aria-hidden="true"></span></a></li>
				</ul>
			</li>
			<li class="mobile-menu__item">
				<a class="mobile-menu__link" href="<?php echo esc_url( home_url( '/catalog/smesi-stroitelnye/' ) ); ?>">
					Сухие смеси
					<span class="mobile-menu__chevron" aria-hidden="true"></span>
				</a>
			</li>
			<li class="mobile-menu__item">
				<a class="mobile-menu__link" href="<?php echo esc_url( starter_category_url( 'lakokrasochnaya-produkciya' ) ); ?>">
					Лакокрасочная продукция
					<span class="mobile-menu__chevron" aria-hidden="true"></span>
				</a>
			</li>
		</ul>

		<h2 class="mobile-menu__title">Ещё</h2>

		<ul class="mobile-menu__list mobile-menu__list--plain list-reset">
			<li class="mobile-menu__item"><a class="mobile-menu__link" href="<?php echo esc_url( starter_url( 'novelties' ) ); ?>">Новинки<span class="mobile-menu__chevron" aria-hidden="true"></span></a></li>
			<li class="mobile-menu__item"><a class="mobile-menu__link" href="<?php echo esc_url( starter_url( 'hits' ) ); ?>">Хиты продаж<span class="mobile-menu__chevron" aria-hidden="true"></span></a></li>
			<li class="mobile-menu__item"><a class="mobile-menu__link" href="<?php echo esc_url( starter_url( 'blog' ) ); ?>">Блог<span class="mobile-menu__chevron" aria-hidden="true"></span></a></li>
			<li class="mobile-menu__item"><a class="mobile-menu__link" href="<?php echo esc_url( starter_url( 'about' ) ); ?>">О компании<span class="mobile-menu__chevron" aria-hidden="true"></span></a></li>
			<li class="mobile-menu__item"><a class="mobile-menu__link" href="<?php echo esc_url( starter_url( 'delivery' ) ); ?>">Доставка и оплата<span class="mobile-menu__chevron" aria-hidden="true"></span></a></li>
			<li class="mobile-menu__item"><a class="mobile-menu__link" href="<?php echo esc_url( starter_url( 'documents' ) ); ?>">Документы<span class="mobile-menu__chevron" aria-hidden="true"></span></a></li>
			<li class="mobile-menu__item"><a class="mobile-menu__link" href="<?php echo esc_url( starter_url( 'places' ) ); ?>">Контакты<span class="mobile-menu__chevron" aria-hidden="true"></span></a></li>
		</ul>
	</div>
</div>
