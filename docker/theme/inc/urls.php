<?php

function starter_url( string $key ): string {
	switch ( $key ) {
		case 'home':
			return home_url( '/' );

		case 'catalog':
			return function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/shop/' );

		case 'cart':
			return function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : home_url( '/cart/' );

		case 'checkout':
			return function_exists( 'wc_get_checkout_url' ) ? wc_get_checkout_url() : home_url( '/checkout/' );

		case 'account':
			return function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : home_url( '/my-account/' );

		case 'account-orders':
			return function_exists( 'wc_get_endpoint_url' ) && function_exists( 'wc_get_page_permalink' )
				? wc_get_endpoint_url( 'orders', '', wc_get_page_permalink( 'myaccount' ) )
				: home_url( '/my-account/orders/' );

		case 'favorites':

			return function_exists( 'wc_get_endpoint_url' ) && function_exists( 'wc_get_page_permalink' )
				? wc_get_endpoint_url( 'favorites', '', wc_get_page_permalink( 'myaccount' ) )
				: home_url( '/my-account/favorites/' );

		case 'b2b':
			return home_url( '/b2b/' );

		case 'blog':
			return home_url( '/blog/' );

		case 'about':
			return home_url( '/about/' );

		case 'contacts':
			return home_url( '/contacts/' );

		case 'reviews':
			return home_url( '/reviews/' );

		case 'delivery':
			return home_url( '/delivery/' );

		case 'documents':
			return home_url( '/documents/' );

		case 'privacy':
			return home_url( '/privacy/' );

		case 'offer':
			return home_url( '/offer/' );

		case 'agreement':
			return home_url( '/agreement/' );

		case 'legal-info':
			return home_url( '/legal-info/' );

		case 'one_c_exchange':

			return home_url( '/1c-exchange/' );

		case 'sales':

			return home_url( '/sale/' );

		case 'novelties':
			return home_url( '/#novelties' );

		case 'hits':
			return home_url( '/#hits' );

		case 'places':
			return home_url( '/#places' );

		default:
			return home_url( '/' );
	}
}
