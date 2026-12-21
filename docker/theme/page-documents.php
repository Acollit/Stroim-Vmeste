<?php

get_header();

$cert_status = $_GET['cert_request'] ?? '';
?>

<div class="container">
	<nav class="breadcrumbs" aria-label="Хлебные крошки">
		<a class="breadcrumbs__link" href="<?php echo esc_url( starter_url( 'home' ) ); ?>">Главная</a>
		<span class="breadcrumbs__sep">/</span>
		<span class="breadcrumbs__current">Документы</span>
	</nav>

	<h1 class="page-title">Документы</h1>
	<p class="page-lead">Правовые документы магазина и порядок получения сертификатов на продукцию.</p>

	<div class="docs-layout">
		<div class="docs-main">
			<section class="section">
				<div class="section__head">
					<i class="brick-tick" aria-hidden="true"></i>
					<h2 class="section__title">Правовые документы</h2>
					<i class="section__rule" aria-hidden="true"></i>
				</div>

				<div class="doc-list">
					<article class="doc-item">
						<div class="doc-item__icon">
							<img src="<?php echo esc_url( get_theme_file_uri( 'dist/img/icon-pdf.svg' ) ); ?>" width="22" height="26" alt="" aria-hidden="true">
						</div>
						<div class="doc-item__body">
							<h3 class="doc-item__title">Политика конфиденциальности</h3>
							<p class="doc-item__desc">Как мы собираем, храним и используем персональные данные</p>
						</div>
						<div class="doc-item__actions">
							<a class="doc-item__btn doc-item__btn--outline" href="<?php echo esc_url( starter_url( 'privacy' ) ); ?>">Открыть</a>
						</div>
					</article>
					<article class="doc-item">
						<div class="doc-item__icon">
							<img src="<?php echo esc_url( get_theme_file_uri( 'dist/img/icon-pdf.svg' ) ); ?>" width="22" height="26" alt="" aria-hidden="true">
						</div>
						<div class="doc-item__body">
							<h3 class="doc-item__title">Публичная оферта</h3>
							<p class="doc-item__desc">Условия продажи товаров дистанционным способом</p>
						</div>
						<div class="doc-item__actions">
							<a class="doc-item__btn doc-item__btn--outline" href="<?php echo esc_url( starter_url( 'offer' ) ); ?>">Открыть</a>
						</div>
					</article>
					<article class="doc-item">
						<div class="doc-item__icon">
							<img src="<?php echo esc_url( get_theme_file_uri( 'dist/img/icon-pdf.svg' ) ); ?>" width="22" height="26" alt="" aria-hidden="true">
						</div>
						<div class="doc-item__body">
							<h3 class="doc-item__title">Пользовательское соглашение</h3>
							<p class="doc-item__desc">Правила использования сайта и личного кабинета</p>
						</div>
						<div class="doc-item__actions">
							<a class="doc-item__btn doc-item__btn--outline" href="<?php echo esc_url( starter_url( 'agreement' ) ); ?>">Открыть</a>
						</div>
					</article>
					<article class="doc-item">
						<div class="doc-item__icon">
							<img src="<?php echo esc_url( get_theme_file_uri( 'dist/img/icon-pdf.svg' ) ); ?>" width="22" height="26" alt="" aria-hidden="true">
						</div>
						<div class="doc-item__body">
							<h3 class="doc-item__title">Правовая информация</h3>
							<p class="doc-item__desc">Реквизиты компании и сводный документ: соглашение, оферта, конфиденциальность</p>
						</div>
						<div class="doc-item__actions">
							<a class="doc-item__btn doc-item__btn--outline" href="<?php echo esc_url( starter_url( 'legal-info' ) ); ?>">Открыть</a>
						</div>
					</article>
				</div>
			</section>

			<section class="section">
				<div class="section__head">
					<i class="brick-tick" aria-hidden="true"></i>
					<h2 class="section__title">Сертификаты на продукцию</h2>
					<i class="section__rule" aria-hidden="true"></i>
				</div>

				<p class="page-lead">Сертификаты и декларации соответствия предоставляем по запросу — на конкретную партию товара. Укажите артикул или название позиции, менеджер пришлёт документ на почту в течение рабочего дня.</p>

				<?php if ( 'success' === $cert_status ) : ?>
					<p class="cert-form__note">Заявка отправлена — пришлём документ на почту в течение рабочего дня.</p>
					<script>
						document.addEventListener( 'DOMContentLoaded', function () {
							var modal = document.getElementById( 'lead-success-modal' );
							if ( modal && window.starterModal ) {
								window.starterModal.open( modal );
							}
						} );
					</script>
				<?php elseif ( 'error' === $cert_status ) : ?>
					<p class="cert-form__note">Укажите артикул и корректный email.</p>
				<?php endif; ?>

				<form class="cert-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="starter_cert_request">
					<?php wp_nonce_field( 'starter_cert_request', 'starter_cert_nonce' ); ?>
					<div class="cert-form__row">
						<div class="cert-form__field">
							<label class="cert-form__label" for="cert-sku">Артикул или название товара</label>
							<input class="cert-form__input" type="text" id="cert-sku" name="sku" placeholder="278431 или «Тоскана MSTERA»" required>
						</div>
						<div class="cert-form__field">
							<label class="cert-form__label" for="cert-email">Ваш email</label>
							<input class="cert-form__input" type="email" id="cert-email" name="email" placeholder="name@company.ru" required>
						</div>
					</div>
					<div class="cert-form__footer">
						<button class="btn btn--red btn--lg" type="submit">Запросить сертификат</button>
						<p class="cert-form__note">Нажимая кнопку, вы соглашаетесь с <a href="<?php echo esc_url( starter_url( 'privacy' ) ); ?>">политикой конфиденциальности</a>.</p>
					</div>
				</form>
			</section>
		</div>

		<aside class="docs-sidebar">
			<div class="docs-requisites" id="requisites">
				<h2 class="docs-requisites__title">Реквизиты продавца</h2>
				<div class="docs-requisites__row">
					<span class="docs-requisites__label">Наименование</span>
					<span class="docs-requisites__value">ООО «СВ»</span>
				</div>
				<div class="docs-requisites__row">
					<span class="docs-requisites__label">ИНН</span>
					<span class="docs-requisites__value">3702124940</span>
				</div>
				<div class="docs-requisites__row">
					<span class="docs-requisites__label">КПП</span>
					<span class="docs-requisites__value">370201001</span>
				</div>
				<div class="docs-requisites__row">
					<span class="docs-requisites__label">ОГРН</span>
					<span class="docs-requisites__value">1153702027038</span>
				</div>
				<div class="docs-requisites__row">
					<span class="docs-requisites__label">Адрес</span>
					<span class="docs-requisites__value">153000, Иваново, ул. Рабфаковская, 17</span>
				</div>
			</div>

			<div class="docs-help">
				<h2 class="docs-help__title">Не нашли нужный документ?</h2>
				<p class="docs-help__desc">Напишите или позвоните — подготовим и пришлём на почту.</p>
				<p class="docs-help__phone">8 985 674-12-53</p>
				<a class="docs-help__email" href="mailto:info@stroim-vmeste.ru">info@stroim-vmeste.ru</a>
				<p class="docs-help__hours">Магазин: Пн–Пт 9:00–18:00 · Сб 9:00–16:00<br>База: Пн–Пт 8:00–17:00 · Сб 9:00–14:00</p>
			</div>
		</aside>
	</div>
</div>

<?php get_footer(); ?>
