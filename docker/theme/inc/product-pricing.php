<?php

defined( 'ABSPATH' ) || exit;

function starter_product_has_positive_price( $product ): bool {
	if ( ! $product instanceof WC_Product ) {
		return false;
	}

	$price = $product->get_price();

	return '' !== $price && is_numeric( $price ) && (float) $price > 0;
}

function starter_filter_product_purchasable( bool $purchasable, $product ): bool {
	return $purchasable && starter_product_has_positive_price( $product );
}

add_filter( 'woocommerce_is_purchasable', 'starter_filter_product_purchasable', 10, 2 );
add_filter( 'woocommerce_variation_is_purchasable', 'starter_filter_product_purchasable', 10, 2 );

// Не показывать «,00» у цены, если копеек нет (89,00 ₽ → 89 ₽).
add_filter( 'woocommerce_price_trim_zeros', '__return_true' );

add_filter( 'woocommerce_add_to_cart_validation', function ( $passed, $product_id, $quantity, $variation_id = 0 ) {
	$product = wc_get_product( $variation_id ?: $product_id );

	if ( $passed && $product instanceof WC_Product && ! starter_product_has_positive_price( $product ) ) {
		wc_add_notice( 'Товар без указанной цены нельзя добавить в корзину.', 'error' );
		return false;
	}

	return $passed;
}, 10, 4 );

add_action( 'woocommerce_check_cart_items', function (): void {
	if ( ! WC()->cart ) {
		return;
	}

	foreach ( WC()->cart->get_cart() as $cart_item ) {
		if ( ! starter_product_has_positive_price( $cart_item['data'] ?? null ) ) {
			wc_add_notice( 'В корзине есть товар без указанной цены. Удалите его, чтобы продолжить оформление заказа.', 'error' );
			return;
		}
	}
} );
