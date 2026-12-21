<?php

get_header();

$categories = get_terms( [ 'taxonomy' => 'product_cat', 'hide_empty' => true, 'exclude' => [ get_option( 'default_product_cat' ) ] ] );
?>

<section class="not-found-hero">
	<div class="container not-found-hero__inner">
		<p class="not-found-hero__code">404</p>
		<h1 class="not-found-hero__title">Такой страницы нет</h1>
		<p class="not-found-hero__lead">Возможно, товар снят с продажи или в ссылке опечатка. Найдём нужное — начните с поиска или загляните в разделы каталога.</p>
	</div>
</section>

<div class="container not-found-help">
	<form class="not-found-search" action="<?php echo esc_url( starter_url( 'catalog' ) ); ?>" method="get">
		<input class="not-found-search__input" type="search" name="s" placeholder="Найти товар, бренд или артикул">
		<button class="not-found-search__btn btn-reset" type="submit">Найти</button>
	</form>

	<?php if ( ! is_wp_error( $categories ) && $categories ) : ?>
		<div class="not-found-sections">
			<?php foreach ( $categories as $cat ) : ?>
				<a class="not-found-section" href="<?php echo esc_url( get_term_link( $cat ) ); ?>">
					<h2 class="not-found-section__title"><?php echo esc_html( $cat->name ); ?></h2>
					<p class="not-found-section__count"><?php echo esc_html( number_format_i18n( $cat->count ) . ' ' . starter_plural_tovar( $cat->count ) ); ?></p>
				</a>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>

	<div class="not-found-actions">
		<a class="not-found-actions__link not-found-actions__link--dark" href="<?php echo esc_url( starter_url( 'home' ) ); ?>">На главную</a>
		<a class="not-found-actions__link not-found-actions__link--outline" href="tel:+79856741253">Позвонить 8 985 674-12-53</a>
	</div>
</div>

<?php get_footer(); ?>
