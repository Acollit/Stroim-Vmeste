<?php

get_header();

$is_category    = is_product_category();
$current_term   = $is_category ? get_queried_object() : null;
$paged          = max( 1, (int) get_query_var( 'paged' ) ?: ( isset( $_GET['paged'] ) ? (int) $_GET['paged'] : 1 ) );
$per_page       = isset( $_GET['per_page'] ) ? max( 1, (int) $_GET['per_page'] ) : 24;
$selected_tax   = starter_catalog_selected_taxonomy_attrs( $_GET );
$in_stock_only  = ! empty( $_GET['in_stock'] );
$min_price      = isset( $_GET['min_price'] ) ? wc_format_decimal( wp_unslash( $_GET['min_price'] ) ) : '';
$max_price      = isset( $_GET['max_price'] ) ? wc_format_decimal( wp_unslash( $_GET['max_price'] ) ) : '';
$orderby_key    = $_GET['orderby'] ?? 'popularity';
$has_active_filters = starter_catalog_has_active_filters( $_GET );

global $wpdb;
$price_bounds = $wpdb->get_row(
	"SELECT MIN(CAST(meta_value AS DECIMAL(10,2))) AS min_price, MAX(CAST(meta_value AS DECIMAL(10,2))) AS max_price
	 FROM {$wpdb->postmeta} WHERE meta_key = '_price' AND meta_value != ''"
);

$results       = starter_catalog_run_query( $_GET, $current_term );
$products      = $results->products;
$total         = $results->total;
$max_num_pages = $results->max_num_pages;

$attribute_filters = starter_catalog_attribute_filters( $results->matching_ids );
?>

<div class="container">
	<nav class="breadcrumbs" aria-label="Хлебные крошки">
		<a class="breadcrumbs__link" href="<?php echo esc_url( starter_url( 'home' ) ); ?>">Главная</a>
		<span class="breadcrumbs__sep">/</span>
		<?php if ( $current_term ) : ?>
			<a class="breadcrumbs__link" href="<?php echo esc_url( starter_url( 'catalog' ) ); ?>">Каталог</a>
			<span class="breadcrumbs__sep">/</span>
			<span class="breadcrumbs__current" data-catalog-title><?php echo esc_html( $current_term->name ); ?></span>
		<?php else : ?>
			<span class="breadcrumbs__current" data-catalog-title>Каталог</span>
		<?php endif; ?>
	</nav>

	<section class="catalog-head">
		<div class="catalog-head__title">
			<h1 class="catalog-head__heading" data-catalog-title><?php echo esc_html( $current_term ? $current_term->name : 'Каталог' ); ?></h1>
			<span class="catalog-head__count" data-catalog-heading<?php echo $has_active_filters ? '' : ' hidden'; ?>><?php echo esc_html( starter_number_format( $total ) . ' ' . starter_plural_tovar( $total ) ); ?></span>
		</div>
		<p class="catalog-head__desc" data-catalog-desc><?php echo esc_html( $current_term->description ?? '' ); ?></p>

		<?php echo starter_render_catalog_chips( $current_term ); ?>
	</section>

	<?php if ( $current_term ) : ?>
		<?php starter_render_tag_tiles( $current_term, 'top' ); ?>
	<?php endif; ?>

	<form class="catalog" method="get" data-catalog-form>
		<input type="hidden" name="product_cat" value="<?php echo esc_attr( $current_term->slug ?? '' ); ?>">
		<div class="filters-panel" data-filters-panel>
			<div class="filters-panel__sheet">
				<div class="filters-panel__head">
					<h2 class="filters-panel__title">Фильтры</h2>
					<i class="filters-panel__head-rule" aria-hidden="true"></i>
					<button class="filters-panel__close btn-reset" type="button" data-filters-close aria-label="Закрыть фильтры">
						<img src="<?php echo esc_url( get_theme_file_uri( 'dist/img/icon-close.svg' ) ); ?>" width="18" height="18" alt="">
					</button>
				</div>

				<div class="filters-panel__body">
					<div class="filters">
						<div class="filters__group" data-accordion>
							<button class="filters__head btn-reset" type="button" data-accordion-btn aria-expanded="false">
								Цена, ₽
								<i class="filters__head-rule" aria-hidden="true"></i>
								<img class="filters__chevron" src="<?php echo esc_url( get_theme_file_uri( 'dist/img/icon-chevron-down.svg' ) ); ?>" width="14" height="14" alt="">
							</button>
							<div class="filters__body" data-accordion-body>
								<div class="filters__range">
									<input class="filters__range-field" type="number" name="min_price" inputmode="numeric" placeholder="<?php echo esc_attr( (int) ( $price_bounds->min_price ?? 0 ) ); ?>" value="<?php echo esc_attr( $min_price ); ?>" aria-label="Цена от">
									<span class="filters__range-sep">—</span>
									<input class="filters__range-field" type="number" name="max_price" inputmode="numeric" placeholder="<?php echo esc_attr( (int) ( $price_bounds->max_price ?? 0 ) ); ?>" value="<?php echo esc_attr( $max_price ); ?>" aria-label="Цена до">
								</div>
							</div>
						</div>

						<div class="filters__group" data-accordion>
							<button class="filters__head btn-reset" type="button" data-accordion-btn aria-expanded="false">
								Наличие
								<i class="filters__head-rule" aria-hidden="true"></i>
								<img class="filters__chevron" src="<?php echo esc_url( get_theme_file_uri( 'dist/img/icon-chevron-down.svg' ) ); ?>" width="14" height="14" alt="">
							</button>
							<div class="filters__body" data-accordion-body>
								<label class="checkbox">
									<input class="checkbox__input" type="checkbox" name="in_stock" value="1" <?php checked( $in_stock_only ); ?>>
									<span class="checkbox__box"></span>
									<span class="checkbox__label">В наличии на складе</span>
								</label>
							</div>
						</div>

						<div data-catalog-attribute-filters>
							<?php get_template_part( 'template-parts/catalog-attribute-filters', null, [
								'attribute_filters' => $attribute_filters,
								'selected_tax'      => $selected_tax,
							] ); ?>
						</div>

						<div class="filters__actions">
							<button class="btn btn--red" type="submit" data-catalog-submit>Показать <span data-catalog-heading<?php echo $has_active_filters ? '' : ' hidden'; ?>><?php echo esc_html( starter_number_format( $total ) . ' ' . starter_plural_tovar( $total ) ); ?></span></button>
							<a class="btn btn--outline-dark" href="<?php echo esc_url( $current_term ? get_term_link( $current_term ) : starter_url( 'catalog' ) ); ?>" data-catalog-cat="<?php echo esc_attr( $current_term->slug ?? '' ); ?>" data-catalog-reset-link>Сбросить всё</a>
						</div>
					</div>
				</div>
			</div>
		</div>

		<div class="catalog__content">
			<div class="catalog-toolbar">
				<button class="catalog-toolbar__filters-btn btn-reset" type="button" data-filters-open>
					<img src="<?php echo esc_url( get_theme_file_uri( 'dist/img/icon-filters.svg' ) ); ?>" width="16" height="16" alt="">
					Фильтры
				</button>
				<i class="catalog-toolbar__rule-start" aria-hidden="true"></i>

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
				<span class="catalog-toolbar__count" data-catalog-count>Показано <?php echo esc_html( $products ? ( ( $paged - 1 ) * $per_page + 1 ) . '–' . ( ( $paged - 1 ) * $per_page + count( $products ) ) : 0 ); ?> из <?php echo esc_html( starter_number_format( $total ) ); ?></span>
			</div>

			<div data-selected-filters-area><?php echo starter_render_selected_filters( $current_term ); ?></div>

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

	<?php if ( $current_term ) : ?>
		<?php starter_render_tag_tiles( $current_term, 'bottom' ); ?>
	<?php endif; ?>
</div>

<?php get_footer(); ?>
