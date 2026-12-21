<?php

defined( 'ABSPATH' ) || exit;

const STARTER_ACCOUNT_ENDPOINTS = [ 'favorites', 'payment', 'notifications', 'b2b-objects' ];

add_action( 'init', function (): void {
	foreach ( STARTER_ACCOUNT_ENDPOINTS as $endpoint ) {
		add_rewrite_endpoint( $endpoint, EP_ROOT | EP_PAGES );
	}
}, 5 );

add_filter( 'woocommerce_get_query_vars', function ( array $vars ): array {
	foreach ( STARTER_ACCOUNT_ENDPOINTS as $endpoint ) {
		$vars[ $endpoint ] = $endpoint;
	}

	return $vars;
} );

add_action( 'init', function (): void {
	$version = '1';

	if ( get_option( 'starter_account_endpoints_version' ) !== $version ) {
		update_option( 'starter_account_endpoints_version', $version );
		add_action( 'wp_loaded', 'flush_rewrite_rules' );
	}
}, 20 );

add_filter( 'woocommerce_account_menu_items', function ( array $items ): array {
	unset( $items['downloads'], $items['dashboard'] );

	$ordered = [];

	if ( isset( $items['edit-account'] ) ) {
		$ordered['edit-account'] = 'Профиль';
	}

	foreach ( $items as $endpoint => $label ) {
		if ( 'edit-account' === $endpoint ) {
			continue;
		}

		$ordered[ $endpoint ] = $label;

		if ( 'orders' === $endpoint ) {
			$ordered['favorites'] = 'Избранное';
		}

		if ( 'edit-address' === $endpoint ) {

			$ordered['edit-address']  = 'Адреса доставки';
			$ordered['payment']       = 'Способы оплаты';
			$ordered['notifications'] = 'Уведомления';

		}
	}

	return $ordered;
} );

add_filter( 'woocommerce_endpoint_edit-account_title', fn () => 'Профиль' );
add_filter( 'woocommerce_endpoint_edit-address_title', fn () => 'Адреса доставки' );

foreach ( STARTER_ACCOUNT_ENDPOINTS as $starter_endpoint ) {
	add_action( "woocommerce_account_{$starter_endpoint}_endpoint", function () use ( $starter_endpoint ): void {
		include get_theme_file_path( "woocommerce/myaccount/{$starter_endpoint}.php" );
	} );
}

add_action( 'template_redirect', function (): void {
	if ( ! is_account_page() || ! is_wc_endpoint_url( 'b2b-objects' ) ) {
		return;
	}

	wp_safe_redirect( wc_get_page_permalink( 'myaccount' ) );
	exit;
} );
