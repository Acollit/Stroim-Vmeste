<?php

get_header();

$paged    = max( 1, (int) get_query_var( 'paged' ) ?: ( isset( $_GET['paged'] ) ? (int) $_GET['paged'] : 1 ) );
$per_page = isset( $_GET['per_page'] ) ? max( 1, (int) $_GET['per_page'] ) : 24;
$orderby_key = $_GET['orderby'] ?? 'popularity';

$params           = array_merge( $_GET, [ 'on_sale' => 1 ] );
$results          = starter_catalog_run_query( $params );
$products         = $results->products;
$total            = $results->total;
$max_num_pages    = $results->max_num_pages;
?>

<div class="container">
	<nav class="breadcrumbs" aria-label="Хлебные крошки">
		<a class="breadcrumbs__link" href="<?php echo esc_url( starter_url( 'home' ) ); ?>">Главная</a>
		<span class="breadcrumbs__sep">/</span>
		<span class="breadcrumbs__current">Акции</span>
	</nav>

	<section class="catalog-head">
		<div class="catalog-head__title">
			<h1 class="catalog-head__heading">Акции</h1>
			<span class="catalog-head__count"><?php echo esc_html( starter_number_format( $total ) . ' ' . starter_plural_tovar( $total ) ); ?></span>
		</div>
		<p class="catalog-head__desc">Товары со скидкой, которые сейчас есть в наличии на складе в городе Иваново.</p>
	</section>

	<form class="catalog catalog--no-filters" method="get" data-catalog-form>
		<input type="hidden" name="on_sale" value="1">

		<div class="catalog__content">
			<div class="catalog-toolbar">
				<select class="catalog-toolbar__select catalog-toolbar__select--sort" data-filter-autosubmit name="orderby" aria-label="Сортировка">
					<option value="popularity" <?php selected( $orderby_key, 'popularity' ); ?>>Сначала популярные</option>
					<option value="price" <?php selected( $orderby_key, 'price' ); ?>>Сначала дешевле</option>
					<option value="price-desc" <?php selected( $orderby_key, 'price-desc' ); ?>>Сначала дороже</option>
					<option value="date" <?php selected( $orderby_key, 'date' ); ?>>Сначала новые</option>
				</select>

				<select class="catalog-toolbar__select catalog-toolbar__select--size" data-filter-autosubmit name="per_page" aria-label="Товаров на странице">
					<?php foreach ( [ 12, 24, 48, 60 ] as $size ) : ?>
						<option value="<?php echo esc_attr( $size ); ?>" <?php selected( $per_page, $size ); ?>>По <?php echo esc_html( $size ); ?> на странице</option>
					<?php endforeach; ?>
				</select>

				<i class="catalog-toolbar__rule-end" aria-hidden="true"></i>
				<span class="catalog-toolbar__count">Показано <?php echo esc_html( $products ? ( ( $paged - 1 ) * $per_page + 1 ) . '–' . ( ( $paged - 1 ) * $per_page + count( $products ) ) : 0 ); ?> из <?php echo esc_html( starter_number_format( $total ) ); ?></span>
			</div>

			<div class="catalog-results" data-catalog-results>
				<?php get_template_part( 'template-parts/catalog-results', null, [
					'products'      => $products,
					'total'         => $total,
					'max_num_pages' => $max_num_pages,
					'paged'         => $paged,
					'per_page'      => $per_page,
				] ); ?>
			</div>
		</div>
	</form>
</div>

<?php get_footer(); ?>
