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
	global $test_transients;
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

function get_post_meta( int $id, string $key, bool $single = false ): string {
	return '_unit_label' === $key ? 'за м²' : '';
}

function wc_get_product_terms( int $product_id, string $taxonomy, array $args = [] ) {
	return [];
}

$exchange_logs = [];
function starter_1c_log( string $event, string $status, string $message = '', int $created = 0, int $updated = 0 ): void {
	global $exchange_logs;
	$exchange_logs[] = compact( 'event', 'status', 'message', 'created', 'updated' );
}

require __DIR__ . '/../docker/theme/inc/helpers.php';
require __DIR__ . '/../docker/theme/inc/exchange-1c.php';

class WC_Tax {
	public static function get_rate_label( $rate_id ): string {
		return 'НДС';
	}

	public static function get_rate_percent( $rate_id ): string {
		return '20%';
	}
}

class WC_Product {
	public function get_id(): int {
		return 12;
	}

	public function get_name(): string {
		return 'Тестовый товар';
	}

	public function get_meta( string $key ): string {
		return '_1c_product_id' === $key ? 'product-guid' : '';
	}
}

class WC_Order_Item_Product {
	public function get_product(): WC_Product {
		return new WC_Product();
	}

	public function get_name(): string {
		return 'Тестовый товар';
	}

	public function get_quantity(): int {
		return 1;
	}

	public function get_total(): string {
		return '100';
	}

	public function get_taxes(): array {
		return [
			'total'    => [ 1 => '20' ],
			'subtotal' => [ 1 => '20' ],
		];
	}
}

class WC_Order_Date {
	public function date( string $format ): string {
		return '2026-12-02';
	}
}

class WC_Order {
	private array $metadata = [];

	public function get_id(): int {
		return 42;
	}

	public function get_order_number(): string {
		return '42';
	}

	public function get_date_created(): WC_Order_Date {
		return new WC_Order_Date();
	}

	public function get_currency(): string {
		return 'RUB';
	}

	public function get_total(): string {
		return '120';
	}

	public function get_status(): string {
		return 'on-hold';
	}

	public function get_customer_id(): int {
		return 0;
	}

	public function get_meta( string $key ): string {
		return $this->metadata[ $key ] ?? '';
	}

	public function update_meta_data( string $key, string $value ): void {
		$this->metadata[ $key ] = $value;
	}

	public function save_meta_data(): void {}

	public function get_billing_first_name(): string {
		return 'Тест';
	}

	public function get_billing_last_name(): string {
		return 'Покупатель';
	}

	public function get_billing_company(): string {
		return '';
	}

	public function get_billing_phone(): string {
		return '+7 900 000-00-00';
	}

	public function get_billing_email(): string {
		return 'buyer@example.com';
	}

	public function get_shipping_address_1(): string {
		return 'ул. Ленина, 1';
	}

	public function get_billing_address_1(): string {
		return 'ул. Ленина, 1';
	}

	public function get_shipping_city(): string {
		return 'Иваново';
	}

	public function get_billing_city(): string {
		return 'Иваново';
	}

	public function get_items(): array {
		return [ new WC_Order_Item_Product() ];
	}

	public function is_paid(): bool {
		return true;
	}

	public function get_shipping_method(): string {
		return 'Курьер';
	}

	public function get_payment_method_title(): string {
		return 'СБП';
	}

	public function get_customer_note(): string {
		return 'Тестовый комментарий';
	}
}

function assert_same( $expected, $actual, string $message ): void {
	if ( $expected !== $actual ) {
		fwrite( STDERR, $message . ' Expected ' . var_export( $expected, true ) . ', got ' . var_export( $actual, true ) . "\n" );
		exit( 1 );
	}
}

$test_order = new WC_Order();
$xml        = starter_1c_build_sale_query_xml();
$dom        = new DOMDocument();

assert_same( true, $dom->loadXML( $xml ), 'The exported order must be valid XML.' );
assert_same( 1, $dom->getElementsByTagName( 'Документ' )->length, 'Expected one exported order document.' );
$document = $dom->getElementsByTagName( 'Документ' )->item( 0 );
$order_id = $document->getElementsByTagName( 'Ид' )->item( 0 )->textContent;
assert_same( 'generated-guid-1', $order_id, 'Orders must use a new external ID instead of the WooCommerce numeric ID.' );
assert_same( 1, $dom->getElementsByTagName( 'СтавкиНалогов' )->length, 'Every item must explicitly include VAT rates.' );
$tax = $dom->getElementsByTagName( 'Налог' )->item( 0 );
assert_same( 'НДС', $tax->getElementsByTagName( 'Наименование' )->item( 0 )->textContent, 'The VAT name must be included.' );
assert_same( '0%', $tax->getElementsByTagName( 'Ставка' )->item( 0 )->textContent, 'The exported VAT rate must be zero.' );
assert_same( 0, $dom->getElementsByTagName( 'Статус' )->length, 'Raw WooCommerce status must not be sent.' );
assert_same( 0, $dom->getElementsByTagName( 'СпособДоставки' )->length, 'Optional delivery label must not be sent.' );
assert_same( 0, $dom->getElementsByTagName( 'СпособОплаты' )->length, 'Optional payment label must not be sent.' );
assert_same( 0, $dom->getElementsByTagName( 'Комментарий' )->length, 'Optional free-text comment must not be sent.' );
assert_same( '120', $dom->getElementsByTagName( 'Оплачено' )->item( 0 )->textContent, 'Paid amount must remain available to 1C.' );

$unit = $dom->getElementsByTagName( 'Единица' )->item( 0 );

assert_same( 'м²', $unit ? $unit->textContent : '', 'Every exported item must carry the unit of measure — «м²» for area goods, «шт» for piece goods.' );

$counterparty = $dom->getElementsByTagName( 'Контрагент' )->item( 0 );
assert_same( 'Тест Покупатель', $counterparty->getElementsByTagName( 'Наименование' )->item( 0 )->textContent, 'The buyer name must be sent to 1C.' );

$phone_value = '';
foreach ( $dom->getElementsByTagName( 'Контакт' ) as $contact ) {
	if ( 'Телефон' === $contact->getElementsByTagName( 'Тип' )->item( 0 )->textContent ) {
		$phone_value = $contact->getElementsByTagName( 'Значение' )->item( 0 )->textContent;
	}
}
assert_same( '+7 900 000-00-00', $phone_value, 'The buyer phone must be sent to 1C.' );

$address = $dom->getElementsByTagName( 'Адрес' )->item( 0 );
$address_ok = $address
	&& $address->getElementsByTagName( 'Представление' )->length === 1
	&& $address->getElementsByTagName( 'Представление' )->item( 0 )->textContent === 'ул. Ленина, 1, Иваново';
assert_same( true, $address_ok, 'The buyer address must be nested in <Представление> — otherwise 1C does not read it.' );

assert_same( 0, $exchange_logs[0]['created'], 'The website must not report export count as created documents.' );
assert_same( 0, $exchange_logs[0]['updated'], 'The website must not report export count as updated documents.' );

starter_1c_store_latest_order_xml( $xml );
assert_same( $xml, $test_transients[ STARTER_1C_LATEST_ORDER_XML_TRANSIENT ]['value'], 'The exact generated XML must be stored for download.' );
assert_same( DAY_IN_SECONDS, $test_transients[ STARTER_1C_LATEST_ORDER_XML_TRANSIENT ]['expiration'], 'The export XML must expire after one day.' );

starter_1c_build_sale_query_xml();
assert_same( $order_id, starter_1c_order_external_id( $test_order ), 'The external order ID must remain stable on re-export.' );

echo "Minimal order export cases passed\n";
