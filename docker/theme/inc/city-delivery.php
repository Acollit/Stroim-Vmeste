<?php

defined( 'ABSPATH' ) || exit;

function starter_city_delivery_config(): array {
	return [
		'origin'      => [ 'lat' => 57.0047914, 'lon' => 40.9347027 ],
		'zones'       => [
			[ 'km' => 3, 'price' => 1000 ],
			[ 'km' => 5, 'price' => 1250 ],
			[ 'km' => 10, 'price' => 1500 ],
		],
		'tolerance'   => 0.15,
		'rate'        => 75,
		'outMinPrice' => 0,
		'districts'   => [
			[ 'name' => 'Кохма', 'price' => 1700 ],
			[ 'name' => 'Кохма (жилзона)', 'price' => 2000 ],
		],
	];
}

function starter_haversine_km( float $lat1, float $lon1, float $lat2, float $lon2 ): float {
	$r = 6371;
	$p = M_PI / 180;
	$a = sin( ( $lat2 - $lat1 ) * $p / 2 ) ** 2
		+ cos( $lat1 * $p ) * cos( $lat2 * $p ) * sin( ( $lon2 - $lon1 ) * $p / 2 ) ** 2;

	return 2 * $r * asin( sqrt( $a ) );
}

function starter_city_delivery_zone( float $distance_km, array $config ): ?array {
	foreach ( $config['zones'] as $zone ) {
		if ( $distance_km <= $zone['km'] * ( 1 + $config['tolerance'] ) ) {
			return [
				'zone'        => $zone['km'],
				'price'       => $zone['price'],
				'byTolerance' => $distance_km > $zone['km'],
			];
		}
	}

	return null;
}

function starter_city_delivery_route_km( float $lat, float $lon, array $config ): ?float {
	$origin = $config['origin'];
	$url    = sprintf(
		'https://router.project-osrm.org/route/v1/driving/%F,%F;%F,%F?overview=false',
		$origin['lon'],
		$origin['lat'],
		$lon,
		$lat
	);

	$response = wp_remote_get( $url, [ 'timeout' => 8 ] );

	if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ) {
		return null;
	}

	$data = json_decode( wp_remote_retrieve_body( $response ), true );

	if ( 'Ok' !== ( $data['code'] ?? '' ) || empty( $data['routes'][0]['distance'] ) ) {
		return null;
	}

	return $data['routes'][0]['distance'] / 1000;
}

add_action( 'wp_ajax_starter_city_delivery_quote', 'starter_ajax_city_delivery_quote' );
add_action( 'wp_ajax_nopriv_starter_city_delivery_quote', 'starter_ajax_city_delivery_quote' );

function starter_ajax_city_delivery_quote(): void {
	check_ajax_referer( 'starter_city_delivery', 'nonce' );

	if ( ! WC()->session ) {
		wc_load_cart();
	}

	$config = starter_city_delivery_config();

	if ( isset( $_POST['district'] ) && '' !== $_POST['district'] ) {
		$index = (int) $_POST['district'];

		if ( ! isset( $config['districts'][ $index ] ) ) {
			wp_send_json_error( [ 'message' => 'Неизвестный район.' ] );
		}

		$district = $config['districts'][ $index ];

		WC()->session->set( 'starter_city_delivery_price', $district['price'] );
		WC()->session->set( 'starter_city_delivery_label', $district['name'] );

		wp_send_json_success( [
			'price' => $district['price'],
			'label' => $district['name'],
			'address' => $district['name'],
		] );
	}

	$lat = isset( $_POST['lat'] ) ? (float) $_POST['lat'] : null;
	$lon = isset( $_POST['lon'] ) ? (float) $_POST['lon'] : null;

	if ( null === $lat || null === $lon ) {
		wp_send_json_error( [ 'message' => 'Не указана точка на карте.' ] );
	}

	$address = isset( $_POST['address'] ) ? sanitize_text_field( wp_unslash( $_POST['address'] ) ) : '';
	$origin  = $config['origin'];
	$straight = starter_haversine_km( $origin['lat'], $origin['lon'], $lat, $lon );
	$zone     = starter_city_delivery_zone( $straight, $config );

	if ( $zone ) {
		WC()->session->set( 'starter_city_delivery_price', $zone['price'] );
		WC()->session->set( 'starter_city_delivery_label', 'Доставка по городу Иваново' );

		wp_send_json_success( [
			'price'   => $zone['price'],
			'zone'    => $zone['zone'],
			'byTolerance' => $zone['byTolerance'],
			'straight' => round( $straight, 2 ),
			'address' => $address,
		] );
	}

	$road_km = starter_city_delivery_route_km( $lat, $lon, $config );

	if ( null === $road_km ) {
		wp_send_json_error( [
			'message'  => 'Не удалось построить маршрут по дорогам — точная стоимость уточнится у менеджера.',
			'straight' => round( $straight, 2 ),
		] );
	}

	$price = max( $config['outMinPrice'], (int) round( $road_km * $config['rate'] ) );

	WC()->session->set( 'starter_city_delivery_price', $price );
	WC()->session->set( 'starter_city_delivery_label', 'Доставка по городу Иваново' );

	wp_send_json_success( [
		'price'    => $price,
		'roadKm'   => round( $road_km, 1 ),
		'straight' => round( $straight, 2 ),
		'address'  => $address,
	] );
}

add_filter( 'woocommerce_package_rates', function ( array $rates ): array {
	if ( ! WC()->session ) {
		return $rates;
	}

	$price = WC()->session->get( 'starter_city_delivery_price' );

	if ( null === $price ) {
		return $rates;
	}

	foreach ( $rates as $rate ) {
		if ( false !== mb_stripos( wp_strip_all_tags( $rate->get_label() ), 'доставка по городу' ) ) {
			$rate->set_cost( (float) $price );
		}
	}

	return $rates;
} );

function starter_is_city_delivery_chosen(): bool {
	if ( ! WC()->session ) {
		return false;
	}

	$chosen_id = WC()->session->get( 'chosen_shipping_methods' )[0] ?? '';

	if ( '' === $chosen_id ) {
		return false;
	}

	$packages = WC()->shipping() ? WC()->shipping()->get_packages() : [];
	$rate     = $packages[0]['rates'][ $chosen_id ] ?? null;

	return $rate && false !== mb_stripos( wp_strip_all_tags( $rate->get_label() ), 'доставка по городу' );
}

add_action( 'woocommerce_after_checkout_validation', function ( $data, $errors ): void {
	if ( ! starter_is_city_delivery_chosen() ) {
		return;
	}

	if ( null === WC()->session->get( 'starter_city_delivery_price' ) ) {
		$errors->add(
			'validation',
			'Для способа «Доставка по городу Иваново» укажите точный адрес или район через калькулятор — откройте карточку способа доставки (шаг «Как получите заказ») и подтвердите адрес на карте.'
		);
	}
}, 10, 2 );

add_action( 'wp_enqueue_scripts', function (): void {
	if ( ! function_exists( 'is_checkout' ) || ! is_checkout() ) {
		return;
	}

	wp_localize_script( 'starter-main', 'starterCityDelivery', array_merge(
		starter_city_delivery_config(),
		[
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( 'starter_city_delivery' ),
		]
	) );
}, 21 );
