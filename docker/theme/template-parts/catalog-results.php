<?php

$products      = $args['products'] ?? [];
$total         = $args['total'] ?? 0;
$max_num_pages = $args['max_num_pages'] ?? 1;
$paged         = $args['paged'] ?? 1;
$per_page      = $args['per_page'] ?? 24;
?>
<?php if ( $products ) : ?>
	<div class="catalog-grid">
		<?php foreach ( $products as $product ) :
			$badge = null;
			if ( $product->is_on_sale() ) {
				$badge = 'Акция';
			} elseif ( $product->is_featured() ) {
				$badge = 'Хит';
			}
			get_template_part( 'template-parts/product-card', null, [ 'product' => $product, 'badge' => $badge ] );
		endforeach; ?>
	</div>

	<?php if ( $max_num_pages > 1 ) : ?>
		<?php

		$edge_count   = 1;
		$around_count = 2;
		$page_numbers = array_unique( array_merge(
			range( 1, min( $edge_count, $max_num_pages ) ),
			range( max( 1, $paged - $around_count ), min( $max_num_pages, $paged + $around_count ) ),
			range( max( 1, $max_num_pages - $edge_count + 1 ), $max_num_pages )
		) );
		sort( $page_numbers );
		?>
		<nav class="pagination" aria-label="Страницы каталога">
			<?php
			$previous_page = null;
			foreach ( $page_numbers as $p ) :
				if ( null !== $previous_page && $p > $previous_page + 1 ) :
					?>
					<span class="pagination__dots">…</span>
				<?php endif; ?>
				<a class="pagination__item<?php echo $p === $paged ? ' pagination__item--active' : ''; ?>" href="<?php echo starter_query_url( [ 'paged' => $p ] ); ?>" data-paged="<?php echo (int) $p; ?>" <?php echo $p === $paged ? 'aria-current="page"' : ''; ?>><?php echo (int) $p; ?></a>
				<?php
				$previous_page = $p;
			endforeach;
			?>
			<?php if ( $paged < $max_num_pages ) : ?>
				<a class="pagination__item pagination__item--next" href="<?php echo starter_query_url( [ 'paged' => $paged + 1 ] ); ?>" data-paged="<?php echo (int) ( $paged + 1 ); ?>">Вперёд →</a>
			<?php endif; ?>
		</nav>
	<?php endif; ?>
<?php else : ?>
	<p class="catalog-empty">По заданным фильтрам ничего не найдено. Попробуйте сбросить фильтры.</p>
<?php endif; ?>
