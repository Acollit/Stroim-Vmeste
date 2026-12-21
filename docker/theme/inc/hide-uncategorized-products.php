<?php

add_action( 'pre_get_posts', function ( WP_Query $query ): void {
	if ( is_admin() && ! wp_doing_ajax() ) {
		return;
	}

	$post_type = $query->get( 'post_type' );

	if ( 'product' !== $post_type && ! ( is_array( $post_type ) && in_array( 'product', $post_type, true ) ) ) {
		return;
	}

	$tax_query = (array) $query->get( 'tax_query' );

	$tax_query[] = [
		'taxonomy' => 'product_cat',
		'field'    => 'slug',
		'terms'    => 'uncategorized',
		'operator' => 'NOT IN',
	];

	if ( count( $tax_query ) > 1 && empty( $tax_query['relation'] ) ) {
		$tax_query['relation'] = 'AND';
	}

	$query->set( 'tax_query', $tax_query );
} );

function starter_is_uncategorized_product( int $product_id ): bool {
	return has_term( 'uncategorized', 'product_cat', $product_id );
}

add_action( 'template_redirect', function (): void {
	if ( ! is_singular( 'product' ) ) {
		return;
	}

	if ( ! starter_is_uncategorized_product( get_queried_object_id() ) ) {
		return;
	}

	global $wp_query;
	$wp_query->set_404();
	status_header( 404 );
	nocache_headers();
	get_template_part( '404' );
	exit;
} );
