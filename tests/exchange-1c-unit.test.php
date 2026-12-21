<?php

define( 'ABSPATH', __DIR__ );
define( 'HOUR_IN_SECONDS', 3600 );
define( 'DAY_IN_SECONDS', 86400 );

function add_action(): void {}
function add_filter(): void {}
function sanitize_file_name( string $filename ): string {
	return preg_replace( '/[^A-Za-z0-9._-]/', '', $filename );
}
$test_transients = [];
function set_transient( string $key, $value, int $expiration = 0 ): bool {
	$test_transients[ $key ] = [ 'value' => $value, 'expiration' => $expiration ];
	return true;
}
function wp_date( string $format ): string {
	return '2026-12-02T10:00:00';
}
function wp_generate_uuid4(): string {
	static $counter = 0;
	return 'generated-guid-' . ++$counter;
}
function wc_get_orders(): array {
	return [ 42 ];
}
function wc_get_order( int $order_id ) {
	global $test_order;
	return 42 === $order_id ? $test_order : null;
}

$exchange_logs = [];
function starter_1c_log( string $event, string $status, string $message = '', int $created = 0, int $updated = 0 ): void {
	global $exchange_logs;
	$exchange_logs[] = compact( 'event', 'status', 'message', 'created', 'updated' );
}

require __DIR__ . '/../docker/theme/inc/helpers.php';
require __DIR__ . '/../docker/theme/inc/exchange-1c.php';

function assert_same( $expected, $actual, string $message ): void {
	if ( $expected !== $actual ) {
		fwrite( STDERR, $message . ' Expected ' . var_export( $expected, true ) . ', got ' . var_export( $actual, true ) . "\n" );
		exit( 1 );
	}
}

$xml_with_unit = '<Предложение><Ид>1</Ид><Единица>м²</Единица></Предложение>';
$xml_with_price_unit = '<Предложение><Ид>2</Ид><Цены><Цена><Единица>шт</Единица></Цена></Цены></Предложение>';
$xml_without_unit = '<Предложение><Ид>3</Ид></Предложение>';

assert_same( 'м²', starter_1c_xml_unit( simplexml_load_string( $xml_with_unit ) ), 'An offer unit must be read from <Единица>.' );
assert_same( 'шт', starter_1c_xml_unit( simplexml_load_string( $xml_with_price_unit ) ), 'A unit sent via <Цена> must be read as the offer unit.' );
assert_same( '', starter_1c_xml_unit( simplexml_load_string( $xml_without_unit ) ), 'An offer without a unit must not change the product unit.' );

$xml_with_label = '<Предложение><Ид>4</Ид><Единица>за полотно</Единица></Предложение>';
assert_same( 'за полотно', starter_1c_xml_unit( simplexml_load_string( $xml_with_label ) ), 'The unit label from 1C must be stored as is, not reduced to a code.' );

$xml_with_nested_label = '<Предложение><Ид>5</Ид><Единица><Наименование>за рулон</Наименование></Единица></Предложение>';
assert_same( 'за рулон', starter_1c_xml_unit( simplexml_load_string( $xml_with_nested_label ) ), 'A unit label nested in <Наименование> must be read too.' );

$xml_with_report_unit = '<Товар><Свойства><Свойство><Наименование>Единица для отчетов</Наименование><Значение>пог.м.</Значение></Свойство></Свойства></Товар>';
assert_same( 'пог.м.', starter_1c_xml_unit( simplexml_load_string( $xml_with_report_unit ) ), 'The 1C report unit «пог.м.» must be loaded from <Свойства>.' );

$xml_with_unit_id = '<Товар><Единица><Ид>guid</Ид><Наименование>пог.м.</Наименование></Единица></Товар>';
assert_same( 'пог.м.', starter_1c_xml_unit( simplexml_load_string( $xml_with_unit_id ) ), 'A unit with an <Ид> must return only its name, not the guid.' );

/* Каталог 1С присылает единицу атрибутами БазоваяЕдиница (коды ОКЕИ). */
$unit_attribute_cases = [
	[ '796', 'штук', 'шт' ],
	[ '055', 'Квадратный метр', 'м²' ],
	[ '736', 'Рулон', 'рулон' ],
	[ '018', 'погонный метр', 'пог.м' ],
	[ '778', 'Упаковка', 'уп.' ],
	[ '113', 'Кубический метр', 'м³' ],
	[ '006', 'Метр', 'м' ],
	[ '166', 'Килограмм', 'кг' ],
	[ '168', 'Тонна (Метрическая тонна) (1000 кг)', 'т' ],
];

foreach ( $unit_attribute_cases as $case ) {
	list( $code, $full, $expected ) = $case;

	$xml = '<Товар><БазоваяЕдиница Код="' . $code . '" НаименованиеПолное="'
		. htmlspecialchars( $full, ENT_QUOTES, 'UTF-8' )
		. '"><Пересчет><Единица>' . $code . '</Единица><Коэффициент>1</Коэффициент></Пересчет></БазоваяЕдиница></Товар>';

	assert_same(
		$expected,
		starter_1c_xml_unit( simplexml_load_string( $xml ) ),
		'Unit «' . $full . '» (' . $code . ') must be read from the БазоваяЕдиница attributes.'
	);
}

$xml_only_code = '<Товар><БазоваяЕдиница Код="796 "/></Товар>';
assert_same( 'шт', starter_1c_xml_unit( simplexml_load_string( $xml_only_code ) ), 'A unit code alone must be decoded.' );

assert_same( true, starter_1c_unit_is_code( 'шт' ), 'A short unit code must be recognized.' );
assert_same( true, starter_1c_unit_is_code( 'м²' ), 'Square metre must be recognized as a code.' );
assert_same( false, starter_1c_unit_is_code( 'за полотно' ), 'A descriptive unit label must not be treated as a code.' );

$xml_with_main_image = '<Товар><Ид>1</Ид><ОсновнаяКартинка>Картинки/1.jpg</ОсновнаяКартинка></Товар>';
assert_same( [ 'Картинки/1.jpg' ], starter_1c_product_images( simplexml_load_string( $xml_with_main_image ) ), 'The main picture from <ОсновнаяКартинка> must be picked up.' );

$xml_with_icon = '<Товар><Ид>2</Ид><Картинка>Картинки/2.jpg</Картинка></Товар>';
assert_same( [ 'Картинки/2.jpg' ], starter_1c_product_images( simplexml_load_string( $xml_with_icon ) ), 'The picture from <Картинка> must be picked up.' );

$xml_without_images = '<Товар><Ид>3</Ид><Наименование>x</Наименование></Товар>';
assert_same( [], starter_1c_product_images( simplexml_load_string( $xml_without_images ) ), 'A product without pictures must return no images.' );

$xml_with_ns = '<Товар xmlns="urn:1C.ru:commerceml_2"><Ид>4</Ид><Картинка>Картинки/4.jpg</Картинка><ОсновнаяКартинка>Картинки/main.jpg</ОсновнаяКартинка></Товар>';
assert_same( [ 'Картинки/main.jpg', 'Картинки/4.jpg' ], starter_1c_product_images( simplexml_load_string( $xml_with_ns ) ), 'Pictures must be found even when the 1C document has a default XML namespace.' );

$candidates = starter_1c_relative_file_candidates( 'import_files/1/фото 1.jpg' );
assert_same( 'import_files/1/фото 1.jpg', $candidates[0], 'The original picture path must be tried first.' );
assert_same( 'import_files/1/1.jpg', $candidates[1], 'The sanitized picture path (as saved on upload) must also be tried.' );

/* Склады из offers.xml: остатки лежат в атрибутах <Склад Ид="…" Количество="…"/>. */
$warehouse_map = [
	'wh-rab'  => '3 Рабфаковская 17',
	'wh-zor'  => '4 6-й Красных Зорь 1а',
];
$offer_with_warehouses = '<Предложение><Ид>x</Ид><Количество>5</Количество>'
	. '<Склад Ид="wh-rab" Количество="3"/>'
	. '<Склад Ид="wh-zor" Количество="2"/>'
	. '<Склад Ид="wh-empty" Количество="0"/>'
	. '</Предложение>';
$warehouse_node = simplexml_load_string( $offer_with_warehouses );
assert_same(
	[ '3 Рабфаковская 17' => 3.0, '4 6-й Красных Зорь 1а' => 2.0 ],
	starter_1c_offer_warehouses( $warehouse_node, $warehouse_map ),
	'Warehouses with a positive quantity must be resolved through the <Склады> dictionary.'
);
assert_same( true, starter_1c_offer_has_warehouse_data( $warehouse_node ), 'An offer with <Склад> elements must report warehouse data.' );

$offer_with_nested_stock = '<Предложение><Ид>y</Ид><Остатки>'
	. '<Остаток><Склад>Основной склад</Склад><Количество>7</Количество></Остаток>'
	. '<Остаток><Склад>Резервный склад</Склад><Количество>0</Количество></Остаток>'
	. '</Остатки></Предложение>';
assert_same(
	[ 'Основной склад' => 7.0 ],
	starter_1c_offer_warehouses( simplexml_load_string( $offer_with_nested_stock ) ),
	'Nested <Остаток> warehouses must be supported too.'
);

$offer_without_warehouses = '<Предложение><Ид>z</Ид><Количество>5</Количество></Предложение>';
assert_same( [], starter_1c_offer_warehouses( simplexml_load_string( $offer_without_warehouses ) ), 'An offer without warehouses must return an empty list.' );
assert_same( false, starter_1c_offer_has_warehouse_data( simplexml_load_string( $offer_without_warehouses ) ), 'An offer without warehouses must not clear the stored warehouse.' );

/* Реальный формат 1С: <Склад ИдСклада="…" КоличествоНаСкладе="…"/> + xmlns. */
$real_offer = '<Предложение xmlns="urn:1C.ru:commerceml_2"><Ид>real</Ид>'
	. '<Склад ИдСклада="wh-rab" КоличествоНаСкладе="4"/>'
	. '<Склад ИдСклада="wh-zor" КоличествоНаСкладе="0"/>'
	. '</Предложение>';
assert_same(
	[ '3 Рабфаковская 17' => 4.0 ],
	starter_1c_offer_warehouses( simplexml_load_string( $real_offer ), $warehouse_map ),
	'The real 1C format (ИдСклада / КоличествоНаСкладе, default namespace) must be parsed.'
);

echo "Exchange unit cases passed\n";
