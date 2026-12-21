<?php

define( 'ABSPATH', __DIR__ );

function add_filter(): void {}

function wc_price( $price ): string {
	return (string) $price;
}

class WC_Shipping_Rate {
	private string $id;
	private string $label;
	private float $cost;
	private array $taxes;
	private string $method_id;
	private int $instance_id;

	public function __construct( string $id, string $label, float $cost = 0, array $taxes = [], string $method_id = '', int $instance_id = 0 ) {
		$this->id          = $id;
		$this->label       = $label;
		$this->cost        = $cost;
		$this->taxes       = $taxes;
		$this->method_id   = $method_id;
		$this->instance_id = $instance_id;
	}

	public function get_id(): string {
		return $this->id;
	}

	public function get_label(): string {
		return $this->label;
	}

	public function get_cost(): float {
		return $this->cost;
	}

	public function get_method_id(): string {
		return $this->method_id;
	}

	public function get_instance_id(): int {
		return $this->instance_id;
	}
}

class Starter_Test_Session {
	private array $data;

	public function __construct( array $data ) {
		$this->data = $data;
	}

	public function get( string $key ) {
		return $this->data[ $key ] ?? null;
	}
}

class Starter_Test_WC {
	public $session;

	public function __construct( array $session ) {
		$this->session = new Starter_Test_Session( $session );
	}
}

$test_wc = new Starter_Test_WC( [ 'chosen_shipping_methods' => [ 'local_pickup:3' ] ] );

function WC() {
	global $test_wc;
	return $test_wc;
}

function assert_same( $expected, $actual, string $message ): void {
	if ( $expected !== $actual ) {
		fwrite( STDERR, $message . "\nExpected: " . var_export( $expected, true ) . "\nActual:   " . var_export( $actual, true ) . "\n" );
		exit( 1 );
	}
}

require_once dirname( __DIR__ ) . '/docker/theme/inc/checkout.php';

$rates = [
	'local_pickup:1' => new WC_Shipping_Rate( 'local_pickup:1', 'Самовывоз — Рабфаковская, 17', 0, [], 'local_pickup', 1 ),
	'flat_rate:2'    => new WC_Shipping_Rate( 'flat_rate:2', 'Доставка по городу Иваново', 1000, [], 'flat_rate', 2 ),
	'local_pickup:3' => new WC_Shipping_Rate( 'local_pickup:3', 'Самовывоз — пр-д Красных Зорь, 2а к 3', 0, [], 'local_pickup', 3 ),
	'flat_rate:4'    => new WC_Shipping_Rate( 'flat_rate:4', 'Транспортная компания', 0, [], 'flat_rate', 4 ),
];

$collapsed = starter_collapse_pickup_rates( $rates );

assert_same(
	[ 'local_pickup:1', 'flat_rate:2', 'flat_rate:4' ],
	array_keys( $collapsed ),
	'A single pickup rate must stay in its original position; delivery rates must survive.'
);
assert_same( 'Самовывоз', $collapsed['local_pickup:1']->get_label(), 'The pickup rate must be shown without a warehouse address.' );
assert_same( 'local_pickup', $collapsed['local_pickup:1']->get_method_id(), 'The collapsed rate must remain a local pickup method.' );

foreach ( $collapsed as $rate ) {
	assert_same(
		false,
		false !== mb_stripos( $rate->get_label(), 'Рабфаковская' ) || false !== mb_stripos( $rate->get_label(), 'Красных Зорь' ),
		'No warehouse-specific pickup address may remain in the shipping options.'
	);
}

$no_pickup = [
	'flat_rate:2' => new WC_Shipping_Rate( 'flat_rate:2', 'Доставка по городу Иваново', 1000, [], 'flat_rate', 2 ),
];
assert_same( $no_pickup, starter_collapse_pickup_rates( $no_pickup ), 'Rates without pickup must be returned unchanged.' );

assert_same( true, starter_is_pickup_chosen(), 'A pickup method chosen in the session must be recognized.' );
assert_same( false, starter_cart_does_not_need_shipping( true ), 'Checkout must not require a shipping method from the customer.' );

echo "Checkout pickup cases passed\n";
