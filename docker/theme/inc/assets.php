<?php




add_action( 'wp_enqueue_scripts', function (): void {
	if ( function_exists( 'is_account_page' ) && is_account_page() && wp_script_is( 'wc-cart-fragments', 'registered' ) ) {
		wp_enqueue_script( 'wc-cart-fragments' );
	}

	$hot_file = get_theme_file_path( 'dist/hot' );

	if ( file_exists( $hot_file ) ) {
		$dev_server = rtrim( trim( (string) file_get_contents( $hot_file ) ), '/' );

		if ( '' !== $dev_server ) {
			wp_enqueue_script( 'vite-client', $dev_server . '/@vite/client', [], null );
			wp_enqueue_script( 'starter-main', $dev_server . '/src/js/main.js', [ 'vite-client' ], null, true );
			wp_localize_script( 'starter-main', 'starterAssets', [
				'imgBase'         => trailingslashit( get_theme_file_uri( 'dist/img' ) ),
				'yandexMapsApiKey' => STARTER_YANDEX_MAPS_API_KEY,
			] );
			starter_localize_account_nonce();
			return;
		}
	}

	$manifest_file = get_theme_file_path( 'dist/.vite/manifest.json' );

	if ( ! file_exists( $manifest_file ) ) {
		return;
	}

	$manifest = json_decode( (string) file_get_contents( $manifest_file ), true );

	
	
	
	$entry = null;

	if ( is_array( $manifest ) ) {
		foreach ( $manifest as $item ) {
			if ( ( $item['name'] ?? '' ) === 'main' ) {
				$entry = $item;
				break;
			}
		}
	}

	if ( ! $entry && is_array( $manifest ) ) {
		$entry = $manifest['index.html'] ?? null;

		foreach ( $manifest as $item ) {
			if ( ! empty( $item['isEntry'] ) ) {
				$entry = $item;
				break;
			}
		}
	}

	if ( ! $entry || empty( $entry['file'] ) ) {
		return;
	}

	foreach ( $entry['css'] ?? [] as $i => $css ) {
		wp_enqueue_style( "starter-css-{$i}", get_theme_file_uri( 'dist/' . $css ), [], null );
	}

	wp_enqueue_script( 'starter-main', get_theme_file_uri( 'dist/' . $entry['file'] ), [], null, true );
	wp_localize_script( 'starter-main', 'starterAssets', [
		'imgBase'         => trailingslashit( get_theme_file_uri( 'dist/img' ) ),
		'yandexMapsApiKey' => STARTER_YANDEX_MAPS_API_KEY,
	] );
	starter_localize_account_nonce();
}, 20 );



function starter_localize_account_nonce(): void {
	wp_localize_script( 'starter-main', 'starterAccount', [
		'nonce'      => is_user_logged_in() ? wp_create_nonce( 'wp_rest' ) : '',
		
		
		
		
		
		'accountUrl' => function_exists( 'starter_url' ) ? starter_url( 'account' ) : home_url( '/my-account/' ),
		'ordersUrl'  => function_exists( 'starter_url' ) ? starter_url( 'account-orders' ) : home_url( '/my-account/orders/' ),
	] );
}

add_filter( 'script_loader_tag', function ( $tag, $handle ) {
	if ( in_array( $handle, [ 'vite-client', 'starter-main' ], true ) ) {
		$tag = str_replace( '<script ', '<script type="module" crossorigin ', $tag );
	}

	return $tag;
}, 10, 2 );
