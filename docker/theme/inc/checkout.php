<?php

defined( 'ABSPATH' ) || exit;

function starter_get_chosen_shipping_label(): array {
	$packages = WC()->shipping()->get_packages();
	$package  = $packages[0] ?? null;

	if ( ! $package ) {
		return [ 'label' => 'Доставка', 'cost' => wc_price( 0 ) ];
	}

	$chosen_method_id = WC()->session->get( 'chosen_shipping_methods' )[0] ?? '';
	$rate             = $package['rates'][ $chosen_method_id ] ?? reset( $package['rates'] );

	if ( ! $rate ) {
		return [ 'label' => 'Доставка', 'cost' => 'Уточняется' ];
	}

	$needs_map = false !== mb_stripos( wp_strip_all_tags( $rate->get_label() ), 'доставка по городу' );

	if ( $rate->get_cost() > 0 ) {

		$cost = $needs_map ? 'от ' . wc_price( $rate->get_cost() ) : wc_price( $rate->get_cost() );
	} elseif ( 'flat_rate' === $rate->get_method_id() ) {

		$cost = 'Уточняется';
	} else {
		$cost = 'Бесплатно';
	}

	return [ 'label' => $rate->get_label(), 'cost' => $cost ];
}

function starter_is_pickup_chosen(): bool {
	$method_id = WC()->session ? ( WC()->session->get( 'chosen_shipping_methods' )[0] ?? '' ) : '';

	return 0 === strpos( $method_id, 'local_pickup' );
}

/**
 * Клиент не выбирает, с какого склада забрать товар: склад определяет
 * менеджер по данным 1С. Из всех способов самовывоза оставляем один общий
 * «Самовывоз» без адреса конкретного склада, чтобы в оформлении не было
 * выбора «Рабфаковская / Красных Зорь».
 */
function starter_collapse_pickup_rates( array $rates ): array {
	$pickup_rate = null;

	foreach ( $rates as $rate ) {
		if ( 'local_pickup' === $rate->get_method_id() ) {
			$pickup_rate = $rate;
			break;
		}
	}

	if ( ! $pickup_rate ) {
		return $rates;
	}

	$generic = new WC_Shipping_Rate(
		$pickup_rate->get_id(),
		'Самовывоз',
		0,
		[],
		'local_pickup',
		$pickup_rate->get_instance_id()
	);

	$result = [];
	$added  = false;

	foreach ( $rates as $rate_id => $rate ) {
		if ( 'local_pickup' === $rate->get_method_id() ) {
			if ( ! $added ) {
				$result[ $pickup_rate->get_id() ] = $generic;
				$added = true;
			}

			continue;
		}

		$result[ $rate_id ] = $rate;
	}

	return $result;
}

add_filter( 'woocommerce_package_rates', 'starter_collapse_pickup_rates', 30 );

add_filter( 'woocommerce_package_rates', function ( array $rates ): array {
	foreach ( $rates as $rate_id => $rate ) {
		if ( false !== mb_stripos( wp_strip_all_tags( $rate->get_label() ), 'транспортная компания' ) ) {
			unset( $rates[ $rate_id ] );
		}
	}

	return $rates;
}, 20 );

add_filter( 'woocommerce_billing_fields', function ( array $fields ): array {
	// Адрес и способ получения согласует менеджер, клиент их не выбирает.
	foreach ( [ 'billing_address_1', 'billing_city' ] as $key ) {
		if ( isset( $fields[ $key ] ) ) {
			$fields[ $key ]['required'] = false;
		}
	}

	return $fields;
} );

/**
 * WooCommerce не должен требовать выбор способа доставки и считать её стоимость:
 * способ получения и адрес уточняет менеджер после оформления заявки.
 */
function starter_cart_does_not_need_shipping( bool $needs_shipping ): bool {
	return false;
}
add_filter( 'woocommerce_cart_needs_shipping', 'starter_cart_does_not_need_shipping', 20 );

function starter_render_payment_methods(): void {
	if ( ! WC()->cart || ! WC()->cart->needs_payment() ) {
		return;
	}

	$available_gateways = WC()->payment_gateways()->get_available_payment_gateways();
	WC()->payment_gateways()->set_current_gateway( $available_gateways );

	echo '<div id="starter-checkout-payment-methods" class="checkout-step__options payment_methods">';

	if ( ! $available_gateways ) {
		echo '<p class="checkout-step__hint">Нет доступных способов оплаты — заполните контактные данные выше.</p>';
	} else {
		foreach ( $available_gateways as $gateway ) {
			wc_get_template( 'checkout/payment-method.php', [ 'gateway' => $gateway ] );
		}
	}

	echo '</div>';
}

/**
 * Способы оплаты рендерятся отдельным блоком в шаге «Оплата» (вместо
 * стандартного места внутри #order_review), поэтому ядро WooCommerce не
 * обновляет их через AJAX вместе с остальным чек-аутом — обычно оно само
 * подменяет только .woocommerce-checkout-payment (кнопка «Оформить» в нашей
 * теме) при любом update_checkout (смена способа доставки/оплаты и т. п.).
 * Без этого шлюзы, которым нужно перерендерить payment_fields() при выборе
 * (например, встроенный виджет ЮKassa), так и остаются с исходной, ещё не
 * «выбранной» версией разметки — отсюда и ошибки оплаты виджетом.
 * Досылаем свой фрагмент, чтобы блок полноценно обновлялся наравне с ядром.
 */
/**
 * Способы оплаты рендерятся отдельным блоком в шаге «Оплата» (вместо
 * стандартного места внутри #order_review), поэтому ядро WooCommerce не
 * обновляет их через AJAX вместе с остальным чек-аутом — обычно оно само
 * подменяет только .woocommerce-checkout-payment (кнопка «Оформить» в нашей
 * теме) при любом update_checkout (смена способа доставки/оплаты и т. п.).
 * Без этого шлюзы, которым нужно перерендерить payment_fields() при выборе
 * (например, встроенный виджет ЮKassa), так и остаются с исходной, ещё не
 * «выбранной» версией разметки — отсюда и ошибки оплаты виджетом.
 * Досылаем свой фрагмент, чтобы блок полноценно обновлялся наравне с ядром.
 */
add_filter( 'woocommerce_update_order_review_fragments', function ( array $fragments ): array {
	ob_start();
	starter_render_payment_methods();
	$html = ob_get_clean();

	if ( '' !== trim( (string) $html ) ) {
		$fragments['#starter-checkout-payment-methods'] = $html;
	}

	return $fragments;
} );

function starter_get_order_progress_steps( WC_Order $order ): array {
	$status         = $order->get_status();
	$date_created   = $order->get_date_created();
	$date_paid      = $order->get_date_paid();
	$date_completed = $order->get_date_completed();

	$assembly_done = in_array( $status, [ 'processing', 'completed' ], true );
	$ready_done    = 'completed' === $status;

	$format = fn( $date ) => $date ? wp_date( 'j M, H:i', $date->getTimestamp() ) : '—';

	return [
		[ 'label' => 'Принят', 'done' => true, 'time' => $format( $date_created ) ],
		[ 'label' => 'В сборке', 'done' => $assembly_done, 'time' => $assembly_done ? $format( $date_paid ?: $date_created ) : '—' ],
		[ 'label' => 'Готов к выдаче', 'done' => $ready_done, 'time' => $ready_done ? $format( $date_completed ?: $date_created ) : 'ожидается' ],
		[ 'label' => 'Выдан', 'done' => $ready_done, 'time' => $ready_done ? $format( $date_completed ?: $date_created ) : '—' ],
	];
}

function starter_order_delivery_address( WC_Order $order ): string {
	$shipping_items = $order->get_items( 'shipping' );
	$shipping_item  = reset( $shipping_items );

	if ( $shipping_item instanceof WC_Order_Item_Shipping && 'local_pickup' === $shipping_item->get_method_id() ) {

		$parts = explode( '—', $shipping_item->get_name(), 2 );

		if ( isset( $parts[1] ) && '' !== trim( $parts[1] ) ) {
			return trim( $parts[1] );
		}

		return 'Самовывоз (адрес уточнит менеджер)';
	}

	$address_type = $order->has_shipping_address() ? 'shipping' : 'billing';

	$address_fields = array_diff_key( $order->get_address( $address_type ), array_flip( [ 'first_name', 'last_name' ] ) );
	$address        = WC()->countries->get_formatted_address( $address_fields, ', ' );

	return $address ? wp_strip_all_tags( $address ) : 'Уточняется';
}
