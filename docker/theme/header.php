<?php

$logo_uri     = get_theme_file_uri( 'dist/img/logo.svg' );
$is_logged_in = is_user_logged_in();
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?> class="page">

<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<meta http-equiv="X-UA-Compatible" content="ie=edge">
	<meta name="theme-color" content="#302f36">
	<link rel="shortcut icon" href="<?php echo esc_url( get_theme_file_uri( 'dist/favicon.ico' ) ); ?>" type="image/x-icon">
	<link rel="preconnect" href="https://fonts.googleapis.com">
	<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
	<link href="https://fonts.googleapis.com/css2?family=Onest:wght@400;500;600;700&family=Podkova:wght@700;800&display=swap" rel="stylesheet">
	<?php wp_head(); ?>
	<!-- Yandex.Metrika counter -->
	<script type="text/javascript">
	(function(m,e,t,r,i,k,a){
	m[i]=m[i]||function(){(m[i].a=m[i].a||[]).push(arguments)};
	m[i].l=1*new Date();
	for (var j = 0; j < document.scripts.length; j++) {if (document.scripts[j].src === r) { return; }}
	k=e.createElement(t),a=e.getElementsByTagName(t)[0],k.async=1,k.src=r,a.parentNode.insertBefore(k,a)
	})(window, document,'script','https://mc.yandex.ru/metrika/tag.js?id=114280868', 'ym');

	ym(114280868, 'init', {ssr:true, webvisor:true, clickmap:true, ecommerce:"dataLayer", referrer: document.referrer, url: location.href, accurateTrackBounce:true, trackLinks:true});
	</script>
	<noscript><div><img src="https://mc.yandex.ru/watch/114280868" style="position:absolute; left:-9999px;" alt="" /></div></noscript>
	<!-- /Yandex.Metrika counter -->
</head>

<body <?php body_class( 'page__body' ); ?>>
<?php wp_body_open(); ?>

<div class="site-container">
	<header class="header" data-header>
		<div class="header__top">
			<div class="container header__top-inner">
				<a class="header__logo header__logo--top logo" href="<?php echo esc_url( starter_url( 'home' ) ); ?>" aria-label="<?php bloginfo( 'name' ); ?> — на главную">
					<img class="logo__img" src="<?php echo esc_url( $logo_uri ); ?>" width="111" height="26" alt="<?php bloginfo( 'name' ); ?>">
				</a>
				<span class="header__city">◎&nbsp;&nbsp;Иваново</span>
				<span class="header__meta header__meta--desktop">Магазин: Рабфаковская, 17</span>
				<span class="header__meta header__meta--tablet">Рабфаковская, 17</span>
				<span class="header__meta header__meta--desktop">База: пр-д Красных Зорь, 2а к 3</span>
				<i class="header__gap" aria-hidden="true"></i>
				<span class="header__meta header__meta--desktop">Магазин: Пн–Пт 9:00–18:00 · Сб 9:00–16:00</span>
				<a class="header__phone" href="tel:+79856741253">8 985 674-12-53</a>
				<a class="header__b2b" href="<?php echo esc_url( starter_url( 'b2b' ) ); ?>">
					<span class="header__b2b-full">Юридическим лицам</span>
					<span class="header__b2b-short">Юрлицам</span>
				</a>
			</div>
		</div>

		<div class="header__bar">
			<div class="container header__bar-inner">
				<button class="header__burger burger btn-reset" type="button" data-burger aria-expanded="false" aria-label="Открыть меню">
					<span class="burger__line"></span>
				</button>

				<a class="header__logo header__logo--bar logo" href="<?php echo esc_url( starter_url( 'home' ) ); ?>" aria-label="<?php bloginfo( 'name' ); ?> — на главную">
					<img class="logo__img" src="<?php echo esc_url( $logo_uri ); ?>" width="181" height="44" alt="<?php bloginfo( 'name' ); ?>">
				</a>

				<a class="header__catalog catalog-btn btn-reset" href="<?php echo esc_url( starter_url( 'catalog' ) ); ?>" data-catalog-btn>
					<span class="catalog-btn__burger" aria-hidden="true">
						<i></i><i></i><i></i>
					</span>
					Каталог
				</a>

				<form class="header__search search" action="<?php echo esc_url( starter_url( 'home' ) ); ?>" method="get" role="search">
					<input
						class="search__input input-reset"
						type="search"
						name="s"
						placeholder="Найти товар, бренд или артикул"
						data-placeholder-sm="Товар, бренд или артикул"
						aria-label="Поиск по каталогу"
						data-search-input
					>
					<button class="search__submit btn-reset" type="submit" aria-label="Найти">
						<img src="<?php echo esc_url( get_theme_file_uri( 'dist/img/icon-search.svg' ) ); ?>" width="19" height="19" alt="" aria-hidden="true">
					</button>
				</form>

				<div class="header__actions">
					<button class="header__action header__action--search btn-reset" type="button" data-search-toggle aria-label="Поиск">
						<img class="header__action-icon" src="<?php echo esc_url( get_theme_file_uri( 'dist/img/icon-search.svg' ) ); ?>" width="23" height="23" alt="" aria-hidden="true">
					</button>
					<a class="header__action header__action--fav" href="<?php echo esc_url( starter_url( 'favorites' ) ); ?>">
						<img class="header__action-icon" src="<?php echo esc_url( get_theme_file_uri( 'dist/img/icon-heart.svg' ) ); ?>" width="21" height="21" alt="" aria-hidden="true">
						<span class="header__action-label">Избранное</span>
					</a>
					<a class="header__action header__action--login" href="<?php echo esc_url( starter_url( 'account' ) ); ?>">
						<img class="header__action-icon" src="<?php echo esc_url( get_theme_file_uri( 'dist/img/icon-user.svg' ) ); ?>" width="21" height="21" alt="" aria-hidden="true">
						<span class="header__action-label"><?php echo $is_logged_in ? 'Кабинет' : 'Войти'; ?></span>
					</a>
					<?php echo starter_render_header_cart_link(); ?>
				</div>
			</div>
		</div>

		<nav class="header__nav" aria-label="Разделы каталога">
			<div class="container header__nav-inner">
				<a class="header__nav-link header__nav-link--sale" href="<?php echo esc_url( starter_url( 'sales' ) ); ?>">
					<i class="header__nav-mark" aria-hidden="true"></i>Акции
				</a>
				<a class="header__nav-link" href="<?php echo esc_url( starter_category_url( 'dveri-i-furnitura' ) ); ?>">Двери и фурнитура</a>
				<a class="header__nav-link" href="<?php echo esc_url( starter_category_url( 'tile' ) ); ?>">Плитка и керамогранит</a>
				<a class="header__nav-link" href="<?php echo esc_url( starter_category_url( 'napolnye-pokrytiya' ) ); ?>">Напольные покрытия</a>
				<a class="header__nav-link" href="<?php echo esc_url( home_url( '/catalog/smesi-stroitelnye/' ) ); ?>">Сухие смеси</a>
				<a class="header__nav-link" href="<?php echo esc_url( starter_category_url( 'lakokrasochnaya-produkciya' ) ); ?>">Лакокрасочная продукция</a>
				<a class="header__nav-link" href="<?php echo esc_url( starter_url( 'blog' ) ); ?>">Блог</a>
				<a class="header__nav-link" href="<?php echo esc_url( starter_url( 'contacts' ) ); ?>">Контакты</a>
				<a class="header__nav-link" href="<?php echo esc_url( starter_url( 'reviews' ) ); ?>">Отзывы</a>
			</div>
		</nav>
	</header>

	<?php get_template_part( 'template-parts/mobile-menu' ); ?>

	<main>
