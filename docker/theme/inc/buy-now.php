<?php

defined( 'ABSPATH' ) || exit;

add_action( 'wp_ajax_starter_buy_now', 'starter_ajax_buy_now' );
add_action( 'wp_ajax_nopriv_starter_buy_now', 'starter_ajax_buy_now' );

function starter_ajax_buy_now(): void {
	check_ajax_referer( 'starter_buy_now', 'nonce' );

	$product_id   = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
	$variation_id = isset( $_POST['variation_id'] ) ? absint( $_POST['variation_id'] ) : 0;
	$quantity     = isset( $_POST['quantity'] ) ? max( 1, (int) $_POST['quantity'] ) : 1;

	$product = wc_get_product( $variation_id ?: $product_id );

	if ( ! $product || ! $product->is_purchasable() ) {
		wp_send_json_error( [ 'message' => 'Этот товар сейчас недоступен для заказа.' ] );
	}

	if ( ! $product->is_in_stock() ) {
		wp_send_json_error( [ 'message' => 'Этого товара нет в наличии.' ] );
	}

	if ( ! WC()->cart ) {
		wc_load_cart();
	}

	$parent_id = $product instanceof WC_Product_Variation ? $product->get_parent_id() : $product->get_id();
	$variation = $product instanceof WC_Product_Variation ? $product->get_variation_attributes() : [];

	$added = WC()->cart->add_to_cart( $parent_id, $quantity, $variation_id, $variation );

	if ( ! $added ) {
		wp_send_json_error( [ 'message' => 'Не удалось добавить товар в корзину. Попробуйте ещё раз.' ] );
	}

	wp_send_json_success( [
		'redirect' => wc_get_checkout_url(),
	] );
}

add_action( 'wp_enqueue_scripts', function (): void {
	if ( ! is_product() ) {
		return;
	}

	wp_localize_script( 'starter-main', 'starterBuyNow', [
		'ajaxUrl' => admin_url( 'admin-ajax.php' ),
		'nonce'   => wp_create_nonce( 'starter_buy_now' ),
	] );
}, 21 );
