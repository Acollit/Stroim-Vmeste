<?php

define( 'ABSPATH', __DIR__ );

function add_action(): void {}
function add_filter(): void {}
function wp_strip_all_tags( $text ): string {
	return strip_tags( (string) $text );
}

require __DIR__ . '/../docker/theme/inc/order-lead.php';

$data = [
	'order_id' => 91,
	'name'     => 'Иван',
	'phone'    => '+79001234567',
	'email'    => 'ivan@example.com',
	'company'  => '',
	'delivery' => 'Самовывоз — Рабфаковская, 17',
	'address'  => 'Иваново',
	'comment'  => 'Позвонить за час',
	'items'    => [
		[ 'name' => 'Пленка', 'quantity' => 2, 'price' => '33 ₽', 'total' => '66 ₽', 'sku' => '123' ],
	],
	'total'    => '66 ₽',
];

$plain_price = starter_order_lead_plain_price( '<span class="woocommerce-Price-amount amount">1&nbsp;320,36&nbsp;<span class="woocommerce-Price-currencySymbol">&#8381;</span></span>' );

if ( '1 320,36 ₽' !== $plain_price ) {
	fwrite( STDERR, "Price was not converted to plain text: {$plain_price}\n" );
	exit( 1 );
}

$text = starter_order_lead_text( $data );

foreach ( [
	'Новый заказ с сайта №91',
	'Телефон: +79001234567',
	'Самовывоз — Рабфаковская, 17',
	'• Пленка — 2 шт. × 33 ₽ = 66 ₽ (арт. 123)',
	'Итого: 66 ₽',
] as $needle ) {
	if ( ! str_contains( $text, $needle ) ) {
		fwrite( STDERR, "Missing «{$needle}» in order notification.\n" );
		exit( 1 );
	}
}

$pickup_text = starter_order_lead_text( array_merge( $data, [
	'delivery' => 'Самовывоз — Рабфаковская, 17',
	'address'  => '',
] ) );

if ( str_contains( $pickup_text, 'Адрес:' ) ) {
	fwrite( STDERR, "Pickup notification must not contain an address.\n" );
	exit( 1 );
}

echo "Order notification cases passed\n";
