<?php

get_header();
?>

<section class="hero">
	<picture class="hero__media">
		<source media="(max-width: 767px)" srcset="<?php echo esc_url( starter_theme_image( 'hero-mobile.jpg' ) ); ?>">
		<img class="hero__img" src="<?php echo esc_url( starter_theme_image( 'hero.jpg' ) ); ?>" width="1920" height="1279" alt="" aria-hidden="true">
	</picture>
	<div class="hero__shade" aria-hidden="true"></div>

	<div class="container hero__inner" data-hero-slider>
		<div class="hero__slides" data-hero-viewport>
			<div class="hero__track" data-hero-track>
				<div class="hero__slide" data-hero-slide>
					<div class="hero__content">
						<p class="hero__kicker"><?php echo esc_html( starter_front_field( 'front_hero_kicker', 'Строителю нужно вчера' ) ); ?></p>
						<h1 class="hero__title"><?php echo esc_html( starter_front_field( 'front_hero_title', 'Строительные и отделочные материалы в городе Иваново' ) ); ?></h1>
						<p class="hero__text"><?php echo esc_html( starter_front_field( 'front_hero_text', 'Двери, плитка, краска, смеси и крепёж — на двух складах в городе. Отгружаем в день заказа.' ) ); ?></p>
						<a class="btn btn--red btn--lg hero__btn" href="<?php echo esc_url( starter_url( 'catalog' ) ); ?>">
							<?php echo esc_html( starter_front_field( 'front_hero_btn', 'Перейти в каталог' ) ); ?>
							<img class="btn__arrow" src="<?php echo esc_url( get_theme_file_uri( 'dist/img/icon-arrow-light.svg' ) ); ?>" width="18" height="18" alt="" aria-hidden="true">
						</a>
					</div>
				</div>
			</div>
		</div>

		<div class="hero__dots" data-hero-dots>
			<button class="hero__dot hero__dot--active btn-reset" type="button" data-hero-dot aria-label="Слайд 1"></button>
		</div>
	</div>
</section>

<section class="doors">
	<?php
	$front_doors_personal = starter_front_field( 'front_doors_personal', [] );
	$front_doors_business = starter_front_field( 'front_doors_business', [] );
	?>
	<div class="doors__card doors__card--light">
		<span class="doors__handle" aria-hidden="true"></span>
		<p class="doors__label"><?php echo esc_html( $front_doors_personal['label'] ?? '' ?: 'Физическим лицам' ); ?></p>
		<h2 class="doors__title"><?php echo esc_html( $front_doors_personal['title'] ?? '' ?: 'Ремонтирую для себя' ); ?></h2>
		<p class="doors__text"><?php echo esc_html( $front_doors_personal['text'] ?? '' ?: 'Цена сразу, наличие по каждому складу, оплата картой на сайте. Самовывоз или доставка по России.' ); ?></p>
		<a class="doors__link" href="<?php echo esc_url( starter_url( 'catalog' ) ); ?>">
			<?php echo esc_html( $front_doors_personal['link_text'] ?? '' ?: 'В каталог' ); ?>
			<img src="<?php echo esc_url( get_theme_file_uri( 'dist/img/icon-arrow-red.svg' ) ); ?>" width="18" height="18" alt="" aria-hidden="true">
		</a>
	</div>
	<div class="doors__card doors__card--dark" id="b2b">
		<span class="doors__handle" aria-hidden="true"></span>
		<p class="doors__label"><?php echo esc_html( $front_doors_business['label'] ?? '' ?: 'Юридическим лицам' ); ?></p>
		<h2 class="doors__title"><?php echo esc_html( $front_doors_business['title'] ?? '' ?: 'Строю объект' ); ?></h2>
		<p class="doors__text"><?php echo esc_html( $front_doors_business['text'] ?? '' ?: 'Договор, безналичный расчёт, счёт от менеджера. Заказы разложены по объектам и номерам договоров.' ); ?></p>
		<a class="doors__link" href="<?php echo esc_url( starter_url( 'b2b' ) ); ?>#request">
			<?php echo esc_html( $front_doors_business['link_text'] ?? '' ?: 'Оставить заявку' ); ?>
			<img src="<?php echo esc_url( get_theme_file_uri( 'dist/img/icon-arrow-red.svg' ) ); ?>" width="18" height="18" alt="" aria-hidden="true">
		</a>
	</div>
</section>

<section class="benefits">
	<?php
	$front_benefits_defaults = [
		1 => [ 'title' => 'Отгрузка в день заказа', 'desc' => 'Если оформили до 16:00 и товар на складе' ],
		2 => [ 'title' => 'Два магазина в городе', 'desc' => 'Магазины на Рабфаковской и на пр-д Красных Зорь, 2а к 3' ],
		3 => [ 'title' => 'Доставка по России', 'desc' => 'Транспортными компаниями, расчёт при оформлении' ],
		4 => [ 'title' => 'Счёт для юрлиц за 15 минут', 'desc' => 'Менеджер выставит по вашим реквизитам' ],
	];
	?>
	<div class="container benefits__inner">
		<?php for ( $i = 1; $i <= 4; $i++ ) :
			$benefit = starter_front_field( "benefit_{$i}", [] );
			?>
			<div class="benefits__item">
				<img class="benefits__icon" src="<?php echo esc_url( get_theme_file_uri( "dist/img/icon-benefit-{$i}.svg" ) ); ?>" width="22" height="22" alt="" aria-hidden="true">
				<div class="benefits__text">
					<h3 class="benefits__title"><?php echo esc_html( $benefit['title'] ?? '' ?: $front_benefits_defaults[ $i ]['title'] ); ?></h3>
					<p class="benefits__desc"><?php echo esc_html( $benefit['desc'] ?? '' ?: $front_benefits_defaults[ $i ]['desc'] ); ?></p>
				</div>
			</div>
		<?php endfor; ?>
	</div>
</section>

<section class="section section--rubrics" id="rubrics">
	<div class="container">
		<div class="section__head">
			<i class="brick-tick" aria-hidden="true"></i>
			<h2 class="section__title">Разделы каталога</h2>
			<i class="section__rule" aria-hidden="true"></i>
			<a class="section__more" href="<?php echo esc_url( starter_url( 'catalog' ) ); ?>"><span class="section__more-full">Весь каталог</span><span class="section__more-short">Все</span> →</a>
		</div>

		<div class="rubrics">
			<a class="rubrics__card" href="<?php echo esc_url( starter_category_url( 'dveri-i-furnitura' ) ); ?>">
				<i class="rubrics__brick" aria-hidden="true"></i>
				<h3 class="rubrics__title">Двери и фурнитура</h3>
				<p class="rubrics__line">Входные · межкомнатные<br>Дверная фурнитура<br>Блоки и доборы</p>
				<p class="rubrics__meta"><?php echo esc_html( starter_rubric_meta( 'dveri-i-furnitura' ) ); ?></p>
			</a>
			<a class="rubrics__card" href="<?php echo esc_url( starter_category_url( 'tile' ) ); ?>">
				<i class="rubrics__brick" aria-hidden="true"></i>
				<h3 class="rubrics__title">Плитка и керамогранит</h3>
				<p class="rubrics__line">Кафель · керамогранит · мозаика<br>LAPARET, KeramaMarazzi, Estima<br>Инструмент для плиточных работ</p>
				<p class="rubrics__meta"><?php echo esc_html( starter_rubric_meta( 'tile' ) ); ?></p>
			</a>
			<a class="rubrics__card" href="<?php echo esc_url( starter_category_url( 'napolnye-pokrytiya' ) ); ?>">
				<i class="rubrics__brick" aria-hidden="true"></i>
				<h3 class="rubrics__title">Напольные покрытия</h3>
				<p class="rubrics__line">Ламинат · линолеум<br>Плинтус и плитка ПВХ<br>Подложка и комплектующие</p>
				<p class="rubrics__meta"><?php echo esc_html( starter_rubric_meta( 'napolnye-pokrytiya' ) ); ?></p>
			</a>
			<a class="rubrics__card" href="<?php echo esc_url( starter_category_url( 'santehnika-i-komplektujushhie' ) ); ?>">
				<i class="rubrics__brick" aria-hidden="true"></i>
				<h3 class="rubrics__title">Сантехника и комплектующие</h3>
				<p class="rubrics__line">Ванны, смесители, унитазы<br>Душевые кабины<br>Полипропилен, канализация</p>
				<p class="rubrics__meta"><?php echo esc_html( starter_rubric_meta( 'santehnika-i-komplektujushhie' ) ); ?></p>
			</a>
			<a class="rubrics__card" href="<?php echo esc_url( starter_category_url( 'instrument' ) ); ?>">
				<i class="rubrics__brick" aria-hidden="true"></i>
				<h3 class="rubrics__title">Инструмент</h3>
				<p class="rubrics__line">Малярный инструмент<br>Диски, биты, свёрла<br>Для плиточных и монтажных работ</p>
				<p class="rubrics__meta"><?php echo esc_html( starter_rubric_meta( 'instrument' ) ); ?></p>
			</a>
			<a class="rubrics__card" href="<?php echo esc_url( starter_category_url( 'lakokrasochnaya-produkciya' ) ); ?>">
				<i class="rubrics__brick" aria-hidden="true"></i>
				<h3 class="rubrics__title">Лакокрасочная продукция</h3>
				<p class="rubrics__line">Краски, эмали, лаки<br>BIOFA, Dulux, Лакра<br>Колеровка в цвет</p>
				<p class="rubrics__meta"><?php echo esc_html( starter_rubric_meta( 'lakokrasochnaya-produkciya' ) ); ?></p>
			</a>
		</div>
	</div>
</section>

<?php
add_filter( 'posts_clauses', 'starter_catalog_in_stock_first_clauses', 20, 2 );

$hits_query = new WC_Product_Query( [
	'limit'   => 6,
	'featured' => true,
	'status'  => 'publish',
	'orderby' => 'date',
	'order'   => 'DESC',
] );
$hits = $hits_query->get_products();

remove_filter( 'posts_clauses', 'starter_catalog_in_stock_first_clauses', 20 );

if ( $hits ) :
	?>
	<section class="section section--tight" id="hits">
		<div class="container">
			<div class="section__head">
				<i class="brick-tick" aria-hidden="true"></i>
				<h2 class="section__title">Хиты продаж</h2>
				<i class="section__rule" aria-hidden="true"></i>
				<a class="section__more" href="<?php echo esc_url( starter_url( 'catalog' ) ); ?>"><span class="section__more-full">Смотреть все</span><span class="section__more-short">Все</span> →</a>
			</div>

			<div class="products">
				<?php foreach ( $hits as $product ) : ?>
					<?php get_template_part( 'template-parts/product-card', null, [ 'product' => $product, 'badge' => 'Хит' ] ); ?>
				<?php endforeach; ?>
			</div>
		</div>
	</section>
	<?php
endif;
?>

<section class="promo">
	<div class="container promo__inner">
		<div class="promo__card promo__card--light">
			<p class="promo__label"><?php echo esc_html( starter_front_field( 'front_promo_label', 'Постоянным клиентам' ) ); ?></p>
			<h2 class="promo__title"><?php echo esc_html( starter_front_field( 'front_promo_title', 'Скидка по объёму для юрлиц' ) ); ?></h2>
			<p class="promo__text"><?php echo esc_html( starter_front_field( 'front_promo_text', 'От 300 000 ₽ в месяц — индивидуальный прайс и отсрочка платежа по договору.' ) ); ?></p>
			<?php
			$promo_btn_link = starter_front_field( 'front_promo_btn_link', starter_url( 'b2b' ) );
			$promo_btn_modal_id = ( '#' === substr( $promo_btn_link, 0, 1 ) ) ? substr( $promo_btn_link, 1 ) : '';
			?>
			<a
				class="btn btn--dark"
				href="<?php echo esc_url( $promo_btn_link ); ?>"
				<?php if ( $promo_btn_modal_id ) : ?>
					data-modal-open="<?php echo esc_attr( $promo_btn_modal_id ); ?>"
				<?php endif; ?>
			><?php echo esc_html( starter_front_field( 'front_promo_btn', 'Условия для юрлиц' ) ); ?></a>
		</div>
	</div>
</section>

<?php

$sale_ids = wc_get_product_ids_on_sale();
$sales    = $sale_ids ? array_filter( array_map( 'wc_get_product', $sale_ids ) ) : [];

usort( $sales, function ( $a, $b ) {
	return (int) ! $a->is_in_stock() <=> (int) ! $b->is_in_stock();
} );

$sales = array_slice( $sales, 0, 6 );

if ( $sales ) :
	?>
	<section class="section section--tight" id="sales">
		<div class="container">
			<div class="section__head">
				<i class="brick-tick" aria-hidden="true"></i>
				<h2 class="section__title">Акции</h2>
				<i class="section__rule" aria-hidden="true"></i>
				<a class="section__more" href="<?php echo esc_url( starter_url( 'sales' ) ); ?>"><span class="section__more-full">Все акции</span><span class="section__more-short">Все</span> →</a>
			</div>

			<div class="products">
				<?php foreach ( $sales as $product ) : ?>
					<?php get_template_part( 'template-parts/product-card', null, [ 'product' => $product, 'badge' => 'Акция' ] ); ?>
				<?php endforeach; ?>
			</div>
		</div>
	</section>
	<?php
endif;

add_filter( 'posts_clauses', 'starter_catalog_in_stock_first_clauses', 20, 2 );

$novelties_query = new WC_Product_Query( [
	'limit'   => 6,
	'status'  => 'publish',
	'orderby' => 'date',
	'order'   => 'DESC',
] );
$novelties = $novelties_query->get_products();

remove_filter( 'posts_clauses', 'starter_catalog_in_stock_first_clauses', 20 );

if ( $novelties ) :
	?>
	<section class="section section--tight" id="novelties">
		<div class="container">
			<div class="section__head">
				<i class="brick-tick" aria-hidden="true"></i>
				<h2 class="section__title">Новинки</h2>
				<i class="section__rule" aria-hidden="true"></i>
				<a class="section__more" href="<?php echo esc_url( starter_url( 'catalog' ) ); ?>"><span class="section__more-full">Все новинки</span><span class="section__more-short">Все</span> →</a>
			</div>

			<div class="products">
				<?php foreach ( $novelties as $product ) : ?>
					<?php get_template_part( 'template-parts/product-card', null, [ 'product' => $product, 'badge' => 'Новинка' ] ); ?>
				<?php endforeach; ?>
			</div>
		</div>
	</section>
	<?php
endif;
?>

<section class="about" id="about">
	<div class="container about__inner">
		<?php
		$front_about_text_default = "Мы работаем с 2015 года и знаем цену простоя. Когда бригада стоит на объекте, «привезём на следующей неделе» — это не ответ. Поэтому держим склад в городе, а не возим всё под заказ.\nШоу-рум и магазин — на Рабфаковской, 17: здесь можно посмотреть двери и плитку вживую, потрогать фактуру и сравнить цвет при нормальном свете. Второй магазин — на проезде Красных Зорь, 2а к 3: оттуда отгружаем объёмы, кирпич и смеси.\nРаботаем и с розницей, и с подрядчиками. Юрлицам выставляем счёт, ведём заказы по договорам и раскладываем их по объектам.";
		$front_about_paragraphs = array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n/', (string) starter_front_field( 'front_about_text', $front_about_text_default ) ) ) );
		?>
		<div class="about__text">
			<h2 class="about__title"><?php echo esc_html( starter_front_field( 'front_about_title', 'Строителю нужно вчера' ) ); ?></h2>
			<?php foreach ( $front_about_paragraphs as $front_about_p ) : ?>
				<p class="about__p"><?php echo esc_html( $front_about_p ); ?></p>
			<?php endforeach; ?>
			<a class="btn btn--dark" href="<?php echo esc_url( starter_url( 'about' ) ); ?>">
				<?php echo esc_html( starter_front_field( 'front_about_btn', 'О компании' ) ); ?>
				<img class="btn__arrow" src="<?php echo esc_url( get_theme_file_uri( 'dist/img/icon-arrow-light.svg' ) ); ?>" width="18" height="18" alt="" aria-hidden="true">
			</a>
		</div>

		<dl class="about__stats">
			<div class="about__stat">
				<dt class="about__stat-value"><?php echo esc_html( starter_front_field( 'front_about_stat_year', '2015' ) ); ?></dt>
				<dd class="about__stat-label">год основания</dd>
			</div>
			<div class="about__stat">
				<dt class="about__stat-value"><?php echo esc_html( starter_front_field( 'front_about_stat_stores', '2' ) ); ?></dt>
				<dd class="about__stat-label">склада в городе Иваново</dd>
			</div>
			<div class="about__stat">
				<dt class="about__stat-value"><?php echo esc_html( number_format_i18n( (int) wp_count_posts( 'product' )->publish ) ); ?></dt>
				<dd class="about__stat-label">товаров в наличии</dd>
			</div>
			<div class="about__stat">
				<dt class="about__stat-value"><?php echo esc_html( starter_front_field( 'front_about_stat_brands', '40+' ) ); ?></dt>
				<dd class="about__stat-label">брендов-поставщиков</dd>
			</div>
		</dl>
	</div>
</section>

<section class="partners">
	<div class="container">
		<div class="section__head">
			<i class="brick-tick" aria-hidden="true"></i>
			<h2 class="section__title">Наши партнёры</h2>
			<i class="section__rule" aria-hidden="true"></i>
			<span class="section__note">40+ заводов и брендов</span>
		</div>
	</div>

	<?php
	$partner_rows = [
		[
			[ 'Сенеж', 'seneg-ru.gif' ],
			[ 'Düfa', 'dufa-ru.png' ],
			[ 'Pinotex', 'pinotexrus-ru.png' ],
			[ 'Soudal', 'soudal-ru.svg' ],
			[ 'Магма', 'magma-td-ru.png' ],
			[ 'Старатели', 'starateli-ru.ico' ],
			[ 'KNAUF', 'knauf-ru.svg' ],
			[ 'Браво', 'dveri-com.svg' ],
			[ 'Владимирская фабрика дверей', 'vfd-doors-com.png' ],
			[ 'OSTIUM / Остиум', 'dveriostium-com.png' ],
			[ 'Optima Porte', 'optimaporte-ru.svg' ],
			[ 'MSTERA / Мстерский завод', 'kzmstera-ru.png' ],
			[ 'Богородский керамический завод', 'keram-kirpich-ru.svg' ],
			[ 'Костромской силикатный завод', 'silikat-ru.png' ],
			[ 'АО «Керамзит»', 'zao-keramzit-com.png' ],
			[ 'Борский силикатный завод', 'bor-silikat-ru.svg' ],
			[ 'ТЕХНОНИКОЛЬ', 'tn-ru.png' ],
			[ 'BIOFA', 'biofa-ru.png' ],
			[ 'AkzoNobel', 'akzonobel-com.png' ],
		],
		[
			[ 'Лакра', 'lakra-ru.png' ],
			[ 'Пиастрелла', 'piastrella-gres-ru.png' ],
			[ 'Quadro Decor / Квадро Декор', 'quadrodecor-ru.png' ],
			[ 'Албес', 'albes-ru.png' ],
			[ 'Primet / Праймет М', 'primet-rnd-ru.svg' ],
			[ 'Armstrong', 'knaufceilingsolutions-ru.svg' ],
			[ 'ДиПОС', 'dipos-ru.png' ],
			[ 'ЕК Кемикал', 'ek-group-ru.png' ],
			[ 'LITOKOL', 'litokol-ru.webp' ],
			[ 'New MIX', 'new-mix-ru.svg' ],
			[ 'Азия Цемент', 'asiacement-ru.svg' ],
			[ 'BELTEP', 'beltep-by.png' ],
			[ 'DiROCK', 'dirock-ru.png' ],
			[ 'Denzel', 'denzel-power-com.webp' ],
			[ 'Tech-KREP', 'tech-krep-com.png' ],
		],
	];
	foreach ( $partner_rows as $i => $brands ) :
		?>
		<div class="partners__row<?php echo 0 === $i ? '' : ' partners__row--reverse'; ?>">
			<?php for ( $r = 0; $r < 2; $r++ ) : ?>
				<div class="partners__track"<?php echo 1 === $r ? ' aria-hidden="true"' : ''; ?>>
					<?php foreach ( $brands as [ $brand, $logo ] ) : ?>
						<span class="partners__brand">
							<?php if ( $logo ) : ?>
								<img class="partners__logo" src="<?php echo esc_url( starter_theme_image( 'partners/' . $logo ) ); ?>" alt="<?php echo esc_attr( $brand ); ?>" decoding="async">
							<?php else : ?>
								<?php echo esc_html( $brand ); ?>
							<?php endif; ?>
						</span>
					<?php endforeach; ?>
				</div>
			<?php endfor; ?>
		</div>
	<?php endforeach; ?>
</section>

<section class="section" id="reviews">
	<div class="container">
		<div class="section__head">
			<i class="brick-tick" aria-hidden="true"></i>
			<h2 class="section__title">Отзывы покупателей</h2>
			<i class="section__rule" aria-hidden="true"></i>
			<a class="section__more" href="https://yandex.ru/maps/org/stroimvmeste/140939416487/reviews/" target="_blank" rel="noopener"><span class="section__more-full">Все отзывы на Яндекс Картах</span><span class="section__more-short">Все</span> →</a>
		</div>

		<?php

		$starter_reviews = [
			[ 'name' => 'Алексей Ковалев', 'text' => 'Отличная строительная база, большая. Оптово-розничный отдел грамотный, большой выбор. Быстрая выписка и загрузка материалов, доставка тоже на высоте. Весь коллектив приветливый. Это здорово.' ],
			[ 'name' => 'Пётр Березин', 'text' => 'Хорошее место. По ценам не скажу. Но ассортимент богатый, много что есть. Хотя конечно есть и более крупные центры и базы. Но для местного населения удобно — есть всё самое необходимое (конечно, без излишеств). Маловат торговый зал, но менеджеров много, очередей практически нет.' ],
			[ 'name' => 'Владимир А.', 'text' => 'Очень хороший магазин, большой выбор различных стройматериалов, компетентные менеджеры, которые могут проконсультировать и помочь в выборе товаров, действуют скидки, быстрая доставка товара.' ],
			[ 'name' => 'Наталья Казак', 'text' => 'Лучший магазин по продаже строительных материалов, на второй точке Рабфаковская 17 большой выбор плитки и керамогранита. У ребят есть всё, от цемента до унитаза)))' ],
			[ 'name' => 'Алексей Жуков', 'text' => 'Милый и уютный офис, дружный и приветливый коллектив. Умеренные цены на ассортимент. Привезти могут очень многое.' ],
		];
		?>

		<div class="reviews">
			<?php foreach ( array_slice( $starter_reviews, 0, 4 ) as $starter_review ) : ?>
				<article class="review">
					<div class="review__head">
						<h3 class="review__name"><?php echo esc_html( $starter_review['name'] ); ?></h3>
						<p class="review__stars" aria-label="Оценка 5 из 5">★★★★★</p>
					</div>
					<p class="review__text"><?php echo esc_html( $starter_review['text'] ); ?></p>
				</article>
			<?php endforeach; ?>
		</div>
	</div>
</section>

<?php
$starter_blog_posts = new WP_Query( [
	'post_type'           => 'post',
	'post_status'         => 'publish',
	'posts_per_page'      => 3,
	'ignore_sticky_posts' => true,
	'no_found_rows'        => true,
] );
?>
<?php if ( $starter_blog_posts->have_posts() ) : ?>
<section class="section" id="blog">
	<div class="container">
		<div class="section__head">
			<i class="brick-tick" aria-hidden="true"></i>
			<h2 class="section__title">Полезное</h2>
			<i class="section__rule" aria-hidden="true"></i>
			<a class="section__more" href="<?php echo esc_url( starter_url( 'blog' ) ); ?>"><span class="section__more-full">Все статьи</span><span class="section__more-short">Все статьи</span> →</a>
		</div>

		<div class="blog-teaser">
			<?php while ( $starter_blog_posts->have_posts() ) : $starter_blog_posts->the_post(); ?>
				<?php $starter_blog_categories = get_the_category(); ?>
				<a class="blog__card" href="<?php the_permalink(); ?>">
					<span class="blog__cover">
						<?php if ( $starter_blog_categories ) : ?>
							<span class="blog__tag"><?php echo esc_html( $starter_blog_categories[0]->name ); ?></span>
						<?php endif; ?>
						<?php if ( has_post_thumbnail() ) : ?>
							<?php the_post_thumbnail( 'medium_large', [ 'class' => 'blog__img', 'style' => 'width:100%;height:100%;object-fit:cover;' ] ); ?>
						<?php else : ?>
							<img class="blog__img" src="<?php echo esc_url( get_theme_file_uri( 'dist/img/blog-door.svg' ) ); ?>" width="72" height="130" alt="" loading="lazy">
						<?php endif; ?>
					</span>
					<span class="blog__body">
						<span class="blog__title"><?php the_title(); ?></span>
						<span class="blog__text"><?php echo esc_html( get_the_excerpt() ); ?></span>
						<span class="blog__meta"><?php echo esc_html( starter_reading_time( get_the_ID() ) ); ?> мин · <?php echo esc_html( get_the_date() ); ?></span>
					</span>
				</a>
			<?php endwhile; ?>
		</div>
	</div>
</section>
<?php endif; ?>
<?php wp_reset_postdata(); ?>

<section class="section places" id="places">
	<div class="container">
		<div class="section__head">
			<i class="brick-tick" aria-hidden="true"></i>
			<h2 class="section__title">Где нас найти</h2>
			<i class="section__rule" aria-hidden="true"></i>
			<a class="section__more" href="<?php echo esc_url( starter_url( 'documents' ) ); ?>#requisites"><span class="section__more-full">Контакты и реквизиты</span><span class="section__more-short">Контакты</span> →</a>
		</div>

		<?php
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
		<div class="places__body">
			<div class="places__map" data-yandex-map data-points="<?php echo esc_attr( wp_json_encode( $places_points ) ); ?>">
				<div class="places__map-canvas" data-yandex-map-canvas aria-label="Карта: магазин на Рабфаковской, 17 и магазин с отгрузкой объёмов на проезде Красных Зорь, 2а к 3"></div>
				<a class="places__map-note" href="https://yandex.ru/maps/org/stroimvmeste/140939416487/" target="_blank" rel="noopener">Открыть на Яндекс.Картах</a>
			</div>
			<div class="places__grid">
				<div class="places__item">
					<p class="places__label">Магазин и шоу-рум</p>
					<h3 class="places__title">Рабфаковская, 17</h3>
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
					<h3 class="places__title">Проезд Красных Зорь, 2а к 3</h3>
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
	</div>
</section>

<?php get_footer(); ?>
