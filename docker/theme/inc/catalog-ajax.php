<?php

defined( 'ABSPATH' ) || exit;

function starter_query_base_url( ?string $set = null ): string {
	static $base = null;

	if ( null !== $set ) {
		$base = $set;
	}

	return $base ?? strtok( $_SERVER['REQUEST_URI'], '?' );
}

function starter_query_url( array $override = [] ): string {
	$params = array_merge( $_GET, $override );
	unset( $params['la'] );
	$params = array_filter( $params, static fn( $v ) => '' !== $v && [] !== $v );

	return esc_url( add_query_arg( $params, starter_query_base_url() ) );
}

function starter_catalog_has_active_filters( array $params ): bool {
	return ! empty( $params['pa'] )
		|| ! empty( $params['in_stock'] )
		|| '' !== ( $params['min_price'] ?? '' )
		|| '' !== ( $params['max_price'] ?? '' );
}

function starter_catalog_attribute_taxonomies(): array {
	$result = [];

	foreach ( wc_get_attribute_taxonomies() as $attribute ) {
		$taxonomy = wc_attribute_taxonomy_name( $attribute->attribute_name );

		if ( taxonomy_exists( $taxonomy ) ) {
			$result[ $taxonomy ] = $attribute->attribute_label;
		}
	}

	return $result;
}

function starter_catalog_selected_taxonomy_attrs( array $params ): array {
	$selected = [];

	foreach ( (array) ( $params['pa'] ?? [] ) as $taxonomy => $slugs ) {
		$taxonomy = sanitize_key( $taxonomy );

		if ( taxonomy_exists( $taxonomy ) ) {
			$selected[ $taxonomy ] = array_map( 'sanitize_title', (array) $slugs );
		}
	}

	return $selected;
}

function starter_render_selected_filters( ?WP_Term $current_term ): string {
	if ( ! starter_catalog_has_active_filters( $_GET ) ) {
		return '';
	}

	$selected_tax   = starter_catalog_selected_taxonomy_attrs( $_GET );
	$in_stock_only  = ! empty( $_GET['in_stock'] );
	$min_price      = isset( $_GET['min_price'] ) ? wc_format_decimal( wp_unslash( $_GET['min_price'] ) ) : '';
	$max_price      = isset( $_GET['max_price'] ) ? wc_format_decimal( wp_unslash( $_GET['max_price'] ) ) : '';

	$chips = [];

	if ( $in_stock_only ) {
		$chips[] = [ 'label' => 'В наличии', 'url' => starter_query_url( [ 'in_stock' => '' ] ) ];
	}

	if ( '' !== $min_price ) {
		$chips[] = [ 'label' => 'От ' . starter_number_format( (float) $min_price ) . ' ₽', 'url' => starter_query_url( [ 'min_price' => '' ] ) ];
	}

	if ( '' !== $max_price ) {
		$chips[] = [ 'label' => 'До ' . starter_number_format( (float) $max_price ) . ' ₽', 'url' => starter_query_url( [ 'max_price' => '' ] ) ];
	}

	foreach ( $selected_tax as $taxonomy => $slugs ) {
		if ( ! $slugs ) {
			continue;
		}

		$terms = get_terms( [ 'taxonomy' => $taxonomy, 'hide_empty' => false, 'slug' => $slugs ] );

		if ( is_wp_error( $terms ) ) {
			continue;
		}

		foreach ( $terms as $term ) {
			$remaining              = $selected_tax;
			$remaining[ $taxonomy ] = array_values( array_diff( $slugs, [ $term->slug ] ) );

			$chips[] = [
				'label' => $term->name,
				'url'   => starter_query_url( [ 'pa' => array_filter( $remaining ) ] ),
			];
		}
	}

	if ( ! $chips ) {
		return '';
	}

	$reset_url = $current_term ? get_term_link( $current_term ) : starter_url( 'catalog' );
	$reset_url = is_wp_error( $reset_url ) ? starter_url( 'catalog' ) : $reset_url;

	ob_start();
	?>
	<div class="selected-filters">
		<?php foreach ( $chips as $chip ) : ?>
			<a class="selected-filters__chip" href="<?php echo esc_url( $chip['url'] ); ?>" data-catalog-filter-link><?php echo esc_html( $chip['label'] ); ?> <span class="selected-filters__chip-remove">✕</span></a>
		<?php endforeach; ?>
		<a class="selected-filters__reset btn-reset" href="<?php echo esc_url( $reset_url ); ?>" data-catalog-filter-link>Сбросить фильтры</a>
	</div>
	<?php
	return (string) ob_get_clean();
}

function starter_build_catalog_query_args( array $params, ?WP_Term $current_term = null ): array {
	$selected_tax  = starter_catalog_selected_taxonomy_attrs( $params );
	$in_stock_only = ! empty( $params['in_stock'] );
	$min_price     = isset( $params['min_price'] ) ? wc_format_decimal( wp_unslash( $params['min_price'] ) ) : '';
	$max_price     = isset( $params['max_price'] ) ? wc_format_decimal( wp_unslash( $params['max_price'] ) ) : '';
	$orderby_key   = $params['orderby'] ?? 'popularity';

	$query_args = [
		'status' => 'publish',
	];

	if ( $current_term ) {
		$query_args['category'] = [ $current_term->slug ];
	}

	if ( '' !== $min_price ) {
		$query_args['_starter_min_price'] = $min_price;
	}

	if ( '' !== $max_price ) {
		$query_args['_starter_max_price'] = $max_price;
	}

	if ( $in_stock_only ) {
		$query_args['stock_status'] = 'instock';
	}

	if ( ! empty( $params['on_sale'] ) ) {
		$query_args['include'] = wc_get_product_ids_on_sale() ?: [ 0 ];
	}

	$tax_query = [];

	foreach ( $selected_tax as $taxonomy => $slugs ) {
		if ( $slugs ) {
			$tax_query[] = [
				'taxonomy' => $taxonomy,
				'field'    => 'slug',
				'terms'    => $slugs,
			];
		}
	}

	if ( $tax_query ) {
		if ( count( $tax_query ) > 1 ) {
			$tax_query['relation'] = 'AND';
		}

		$query_args['tax_query'] = $tax_query;
	}

	switch ( $orderby_key ) {
		case 'price':
			$query_args['orderby'] = 'price';
			$query_args['order']   = 'ASC';
			break;
		case 'price-desc':
			$query_args['orderby'] = 'price';
			$query_args['order']   = 'DESC';
			break;
		case 'date':
			$query_args['orderby'] = 'date';
			$query_args['order']   = 'DESC';
			break;
		default:
			$query_args['orderby'] = 'popularity';
			$query_args['order']   = 'DESC';
	}

	return $query_args;
}

function starter_catalog_in_stock_first_clauses( array $clauses, WP_Query $query ): array {
	if ( 'product' !== $query->get( 'post_type' ) ) {
		return $clauses;
	}

	global $wpdb;
	$stock_alias = 'starter_stock_meta';
	$image_alias = 'starter_thumb_meta';
	$price_alias = 'starter_price_meta';

	if ( ! str_contains( $clauses['join'], " {$stock_alias} " ) && ! str_contains( $clauses['join'], " {$stock_alias}." ) ) {
		$clauses['join'] .= $wpdb->prepare(
			" LEFT JOIN {$wpdb->postmeta} AS {$stock_alias} ON {$stock_alias}.post_id = {$wpdb->posts}.ID AND {$stock_alias}.meta_key = %s",
			'_stock_status'
		);
	}

	if ( ! str_contains( $clauses['join'], " {$image_alias} " ) && ! str_contains( $clauses['join'], " {$image_alias}." ) ) {
		$clauses['join'] .= $wpdb->prepare(
			" LEFT JOIN {$wpdb->postmeta} AS {$image_alias} ON {$image_alias}.post_id = {$wpdb->posts}.ID AND {$image_alias}.meta_key = %s",
			'_thumbnail_id'
		);
	}

	if ( ! str_contains( $clauses['join'], " {$price_alias} " ) && ! str_contains( $clauses['join'], " {$price_alias}." ) ) {
		$clauses['join'] .= $wpdb->prepare(
			" LEFT JOIN {$wpdb->postmeta} AS {$price_alias} ON {$price_alias}.post_id = {$wpdb->posts}.ID AND {$price_alias}.meta_key = %s",
			'_price'
		);
	}

	// Товары без указанной цены всё равно показываем в каталоге (см.
	// starter_product_has_positive_price), но в первую очередь — те, у кого
	// цена есть, иначе остальные перемешиваются с «Цена по запросу» внутри
	// обычной сортировки (по популярности/дате и т. п.).
	$price_order = "({$price_alias}.meta_value IS NOT NULL AND {$price_alias}.meta_value != '' AND CAST({$price_alias}.meta_value AS DECIMAL(10,2)) > 0) DESC";
	$stock_order = "({$stock_alias}.meta_value = 'instock') DESC";
	$image_order = "({$image_alias}.meta_value IS NOT NULL AND {$image_alias}.meta_value != '') DESC";

	$clauses['orderby'] = $clauses['orderby'] ? "{$price_order}, {$stock_order}, {$image_order}, {$clauses['orderby']}" : "{$price_order}, {$stock_order}, {$image_order}";

	return $clauses;
}

function starter_catalog_matching_ids( array $base_args ): array {
	add_filter( 'woocommerce_product_data_store_cpt_get_products_query', 'starter_catalog_apply_price_range', 10, 2 );

	$ids = ( new WC_Product_Query( array_merge( $base_args, [
		'limit'  => -1,
		'return' => 'ids',
	] ) ) )->get_products();

	remove_filter( 'woocommerce_product_data_store_cpt_get_products_query', 'starter_catalog_apply_price_range', 10 );

	if ( ! $ids ) {
		return [];
	}

	return $ids;
}

function starter_catalog_run_query( array $params, ?WP_Term $current_term = null ): object {
	$per_page = isset( $params['per_page'] ) ? max( 1, (int) $params['per_page'] ) : 24;
	$paged    = isset( $params['paged'] ) ? max( 1, (int) $params['paged'] ) : 1;

	$base_args    = starter_build_catalog_query_args( $params, $current_term );
	$matching_ids = starter_catalog_matching_ids( $base_args );

	if ( ! $matching_ids ) {
		return (object) [
			'products'      => [],
			'total'         => 0,
			'max_num_pages' => 0,
			'matching_ids'  => [],
		];
	}

	add_filter( 'posts_clauses', 'starter_catalog_in_stock_first_clauses', 20, 2 );

	$results = ( new WC_Product_Query( array_merge( $base_args, [
		'include'  => $matching_ids,
		'limit'    => $per_page,
		'page'     => $paged,
		'paginate' => true,
	] ) ) )->get_products();

	remove_filter( 'posts_clauses', 'starter_catalog_in_stock_first_clauses', 20 );

	return (object) [
		'products'      => $results->products,
		'total'         => $results->total,
		'max_num_pages' => $results->max_num_pages,
		'matching_ids'  => $matching_ids,
	];
}

function starter_catalog_attribute_filters( array $matching_ids ): array {
	if ( ! $matching_ids ) {
		return [];
	}

	global $wpdb;
	$filters    = [];
	$taxonomies = starter_catalog_attribute_taxonomies();

	if ( $taxonomies ) {

		$id_placeholders  = implode( ',', array_fill( 0, count( $matching_ids ), '%d' ) );
		$tax_placeholders = implode( ',', array_fill( 0, count( $taxonomies ), '%s' ) );

		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT tt.taxonomy, t.term_id, t.slug, t.name, COUNT(DISTINCT tr.object_id) AS cnt
				 FROM {$wpdb->term_relationships} tr
				 INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id
				 INNER JOIN {$wpdb->terms} t ON t.term_id = tt.term_id
				 WHERE tt.taxonomy IN ( {$tax_placeholders} ) AND tr.object_id IN ( {$id_placeholders} )
				 GROUP BY tt.taxonomy, t.term_id
				 ORDER BY tt.taxonomy ASC, t.name ASC",
				array_merge( array_keys( $taxonomies ), $matching_ids )
			)
		);

		$grouped = [];

		foreach ( $rows as $row ) {
			$grouped[ $row->taxonomy ][] = $row;
		}

		foreach ( $grouped as $taxonomy => $terms ) {
			$filters[] = [
				'key'      => $taxonomy,
				'type'     => 'taxonomy',
				'label'    => $taxonomies[ $taxonomy ],
				'is_color' => 'pa_color' === $taxonomy,
				'options'  => array_map( static fn( $row ) => [
					'value'   => $row->slug,
					'label'   => $row->name,
					'count'   => (int) $row->cnt,
					'term_id' => (int) $row->term_id,
				], $terms ),
			];
		}
	}

	return $filters;
}

function starter_catalog_apply_price_range( array $wp_query_args, array $query_vars ): array {
	$min = $query_vars['_starter_min_price'] ?? '';
	$max = $query_vars['_starter_max_price'] ?? '';

	if ( '' === $min && '' === $max ) {
		return $wp_query_args;
	}

	$price_conditions = [];

	$price_query = [ 'key' => '_price', 'type' => 'DECIMAL(10,2)' ];

	if ( '' !== $min && '' !== $max ) {
		$price_query['value']   = [ $min, $max ];
		$price_query['compare'] = 'BETWEEN';
	} elseif ( '' !== $min ) {
		$price_query['value']   = $min;
		$price_query['compare'] = '>=';
	} else {
		$price_query['value']   = $max;
		$price_query['compare'] = '<=';
	}

	if ( '' !== $min || '' !== $max ) {
		$price_conditions[] = $price_query;
	}

	$existing_meta_query = $wp_query_args['meta_query'] ?? [];
	$wp_query_args['meta_query'] = $existing_meta_query
		? array_merge( [ 'relation' => 'AND', $existing_meta_query ], $price_conditions )
		: $price_conditions;

	return $wp_query_args;
}

function starter_catalog_category_product_counts(): array {
	static $counts = null;

	if ( null !== $counts ) {
		return $counts;
	}

	$terms = get_terms( [
		'taxonomy'   => 'product_cat',
		'hide_empty' => false,
	] );

	if ( is_wp_error( $terms ) ) {
		$counts = [];
		return $counts;
	}

	$children      = [];
	$direct_counts = [];

	foreach ( $terms as $term ) {
		$term_id                    = (int) $term->term_id;
		$parent_id                  = (int) $term->parent;
		$children[ $parent_id ][]   = $term_id;
		$direct_counts[ $term_id ]  = (int) $term->count;
	}

	$counts = [];
	$count_tree = static function ( int $term_id ) use ( &$count_tree, &$counts, $children, $direct_counts ): int {
		if ( isset( $counts[ $term_id ] ) ) {
			return $counts[ $term_id ];
		}

		$count = $direct_counts[ $term_id ] ?? 0;

		foreach ( $children[ $term_id ] ?? [] as $child_id ) {
			$count += $count_tree( $child_id );
		}

		$counts[ $term_id ] = $count;
		return $count;
	};

	foreach ( array_keys( $direct_counts ) as $term_id ) {
		$count_tree( $term_id );
	}

	return $counts;
}

function starter_catalog_top_level_categories(): array {
	$categories = get_terms( [
		'taxonomy'   => 'product_cat',
		'hide_empty' => false,
		'parent'     => 0,
		'exclude'    => [ get_option( 'default_product_cat' ) ],
	] );

	if ( is_wp_error( $categories ) ) {
		return [];
	}

	$product_counts = starter_catalog_category_product_counts();

	return array_values( array_filter(
		$categories,
		static fn( WP_Term $category ): bool => ( $product_counts[ (int) $category->term_id ] ?? 0 ) > 0
	) );
}

function starter_render_catalog_chips( ?WP_Term $current_term ): string {
	$product_counts = starter_catalog_category_product_counts();

	if ( $current_term ) {
		$terms          = get_terms( [
			'taxonomy'   => 'product_cat',
			'hide_empty' => false,
			'parent'     => $current_term->term_id,
		] );
		$sub_categories = is_wp_error( $terms ) ? [] : array_values( array_filter(
			$terms,
			static fn( WP_Term $category ): bool => ( $product_counts[ (int) $category->term_id ] ?? 0 ) > 0
		) );

		if ( ! $sub_categories ) {
			return '';
		}

		ob_start();
		?>
		<div class="catalog-head__chips" data-catalog-chips-area>
			<div class="chips-collapse" data-chips-collapse>
				<div class="chips chips--sub" data-catalog-subchips>
					<?php foreach ( $sub_categories as $sub_cat ) : ?>
						<a class="chips__item" href="<?php echo esc_url( get_term_link( $sub_cat ) ); ?>" data-catalog-cat="<?php echo esc_attr( $sub_cat->slug ); ?>"><?php echo esc_html( $sub_cat->name ); ?></a>
					<?php endforeach; ?>
				</div>
				<button class="chips-collapse__toggle btn-reset" type="button" data-chips-toggle hidden aria-expanded="false">Показать ещё</button>
			</div>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	$top_categories = starter_catalog_top_level_categories();

	if ( ! $top_categories ) {
		return '';
	}

	ob_start();
	?>
	<div class="catalog-head__chips" data-catalog-chips-area>
		<div class="chips-collapse" data-chips-collapse>
			<div class="chips" data-catalog-chips>
				<a class="chips__item chips__item--active" href="<?php echo esc_url( starter_url( 'catalog' ) ); ?>" data-catalog-cat="">Весь каталог</a>
				<?php foreach ( $top_categories as $cat ) : ?>
					<a class="chips__item" href="<?php echo esc_url( get_term_link( $cat ) ); ?>" data-catalog-cat="<?php echo esc_attr( $cat->slug ); ?>"><?php echo esc_html( $cat->name ); ?></a>
				<?php endforeach; ?>
			</div>
			<button class="chips-collapse__toggle btn-reset" type="button" data-chips-toggle hidden aria-expanded="false">Показать ещё</button>
		</div>
	</div>
	<?php
	return (string) ob_get_clean();
}

add_action( 'wp_ajax_starter_filter_products', 'starter_ajax_filter_products' );
add_action( 'wp_ajax_nopriv_starter_filter_products', 'starter_ajax_filter_products' );

function starter_ajax_filter_products(): void {
	check_ajax_referer( 'starter_catalog', 'nonce' );

	$current_term = null;
	$cat_slug     = isset( $_GET['product_cat'] ) ? sanitize_title( wp_unslash( $_GET['product_cat'] ) ) : '';

	if ( $cat_slug ) {
		$term = get_term_by( 'slug', $cat_slug, 'product_cat' );
		if ( $term instanceof WP_Term ) {
			$current_term = $term;
		}
	}

	$paged    = isset( $_GET['paged'] ) ? max( 1, (int) $_GET['paged'] ) : 1;
	$per_page = isset( $_GET['per_page'] ) ? max( 1, (int) $_GET['per_page'] ) : 24;

	$term_link = $current_term ? get_term_link( $current_term ) : wc_get_page_permalink( 'shop' );
	starter_query_base_url( is_wp_error( $term_link ) ? wc_get_page_permalink( 'shop' ) : $term_link );

	$results       = starter_catalog_run_query( $_GET, $current_term );
	$products      = $results->products;
	$total         = $results->total;
	$max_num_pages = $results->max_num_pages;

	ob_start();
	get_template_part( 'template-parts/catalog-results', null, [
		'products'      => $products,
		'total'         => $total,
		'max_num_pages' => $max_num_pages,
		'paged'         => $paged,
		'per_page'      => $per_page,
	] );
	$html = ob_get_clean();

	ob_start();
	get_template_part( 'template-parts/catalog-attribute-filters', null, [
		'attribute_filters' => starter_catalog_attribute_filters( $results->matching_ids ),
		'selected_tax'      => starter_catalog_selected_taxonomy_attrs( $_GET ),
	] );
	$attribute_filters_html = ob_get_clean();

	wp_send_json_success( [
		'html'                 => $html,
		'attributeFiltersHtml' => $attribute_filters_html,
		'chipsHtml'            => starter_render_catalog_chips( $current_term ),
		'selectedFiltersHtml'  => starter_render_selected_filters( $current_term ),
		'total'               => $total,
		'count'               => $products
			? sprintf( 'Показано %d–%d из %s', ( $paged - 1 ) * $per_page + 1, ( $paged - 1 ) * $per_page + count( $products ), starter_number_format( $total ) )
			: 'Показано 0 из 0',
		'heading'             => starter_number_format( $total ) . ' ' . starter_plural_tovar( $total ),
		'hasActiveFilters'    => starter_catalog_has_active_filters( $_GET ),
		'title'               => $current_term ? $current_term->name : 'Каталог',
		'description'         => $current_term ? $current_term->description : '',
	] );
}

add_action( 'wp_enqueue_scripts', function (): void {
	if ( ! ( is_shop() || is_product_category() || is_product_taxonomy() ) ) {
		return;
	}

	wp_localize_script( 'starter-main', 'starterCatalog', [
		'ajaxUrl' => admin_url( 'admin-ajax.php' ),
		'nonce'   => wp_create_nonce( 'starter_catalog' ),
	] );
}, 21 );
