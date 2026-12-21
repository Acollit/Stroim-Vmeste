<?php

get_header();

$search_term = get_search_query();
?>

<div class="container">
	<nav class="breadcrumbs" aria-label="Хлебные крошки">
		<a class="breadcrumbs__link" href="<?php echo esc_url( starter_url( 'home' ) ); ?>">Главная</a>
		<span class="breadcrumbs__sep">/</span>
		<span class="breadcrumbs__current">Поиск: «<?php echo esc_html( $search_term ); ?>»</span>
	</nav>

	<div class="page-title-row">
		<h1 class="page-title">Результаты поиска</h1>
		<span class="page-title-row__count"><?php echo esc_html( $wp_query->found_posts . ' ' . starter_plural_tovar( $wp_query->found_posts ) ); ?></span>
	</div>

	<?php if ( have_posts() ) : ?>
	<div class="catalog catalog--no-filters">
		<div class="catalog__content">
		<div class="catalog-grid">
			<?php
			while ( have_posts() ) :
				the_post();
				$product = wc_get_product( get_the_ID() );

				if ( ! $product ) {
					continue;
				}

				$badge = null;
				if ( $product->is_on_sale() ) {
					$badge = 'Акция';
				} elseif ( $product->is_featured() ) {
					$badge = 'Хит';
				}

				get_template_part( 'template-parts/product-card', null, [ 'product' => $product, 'badge' => $badge ] );
			endwhile;
			?>
		</div>

		<?php

		$current       = max( 1, (int) get_query_var( 'paged' ) );
		$max_num_pages = (int) $wp_query->max_num_pages;

		if ( $max_num_pages > 1 ) :
			$edge_count   = 1;
			$around_count = 2;
			$page_numbers = array_unique( array_merge(
				range( 1, min( $edge_count, $max_num_pages ) ),
				range( max( 1, $current - $around_count ), min( $max_num_pages, $current + $around_count ) ),
				range( max( 1, $max_num_pages - $edge_count + 1 ), $max_num_pages )
			) );
			sort( $page_numbers );
			?>
			<nav class="pagination" aria-label="Страницы поиска">
				<?php if ( $current > 1 ) : ?>
					<a class="pagination__item" href="<?php echo esc_url( get_pagenum_link( $current - 1 ) ); ?>" aria-label="Предыдущая страница">←</a>
				<?php endif; ?>
				<?php
				$previous_page = null;
				foreach ( $page_numbers as $p ) :
					if ( null !== $previous_page && $p > $previous_page + 1 ) :
						?>
						<span class="pagination__dots">…</span>
					<?php endif; ?>
					<a class="pagination__item<?php echo $p === $current ? ' pagination__item--active' : ''; ?>" href="<?php echo esc_url( get_pagenum_link( $p ) ); ?>" <?php echo $p === $current ? 'aria-current="page"' : ''; ?>><?php echo (int) $p; ?></a>
					<?php
					$previous_page = $p;
				endforeach;
				?>
				<?php if ( $current < $max_num_pages ) : ?>
					<a class="pagination__item" href="<?php echo esc_url( get_pagenum_link( $current + 1 ) ); ?>" aria-label="Следующая страница">→</a>
				<?php endif; ?>
			</nav>
		<?php endif; ?>
		</div>
	</div>
	<?php else : ?>
		<p class="catalog-empty">По запросу «<?php echo esc_html( $search_term ); ?>» ничего не найдено. Попробуйте другой артикул или название.
			<a href="<?php echo esc_url( starter_url( 'catalog' ) ); ?>">Смотреть весь каталог →</a>
		</p>
	<?php endif; ?>
</div>

<?php get_footer(); ?>
