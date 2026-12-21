<?php

defined( 'ABSPATH' ) || exit;

class Starter_Manual_Gateway extends WC_Payment_Gateway {

	public string $instructions = '';

	public function __construct( string $id, string $default_title, string $default_description, string $default_instructions ) {
		$this->id                 = $id;
		$this->has_fields         = false;
		$this->method_title       = $default_title;
		$this->method_description = $default_description;

		$this->init_form_fields();
		$this->init_settings();

		$this->title        = $this->get_option( 'title', $default_title );
		$this->description  = $this->get_option( 'description', $default_description );
		$this->instructions = $this->get_option( 'instructions', $default_instructions );
		$this->enabled       = $this->get_option( 'enabled', 'yes' );

		add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, [ $this, 'process_admin_options' ] );
		add_action( 'woocommerce_thankyou_' . $this->id, [ $this, 'thankyou_page' ] );
		add_action( 'woocommerce_email_before_order_table', [ $this, 'email_instructions' ], 10, 3 );
	}

	public function init_form_fields(): void {
		$this->form_fields = [
			'enabled'      => [
				'title'   => 'Включить/выключить',
				'type'    => 'checkbox',
				'label'   => 'Включить способ оплаты',
				'default' => 'yes',
			],
			'title'        => [
				'title'       => 'Заголовок',
				'type'        => 'safe_text',
				'description' => 'Название, которое видит покупатель на оформлении заказа.',
				'default'     => $this->method_title,
				'desc_tip'    => true,
			],
			'description'  => [
				'title'       => 'Описание',
				'type'        => 'textarea',
				'description' => 'Короткое описание под заголовком на оформлении заказа.',
				'default'     => $this->method_description,
				'desc_tip'    => true,
			],
			'instructions' => [
				'title'       => 'Инструкции',
				'type'        => 'textarea',
				'description' => 'Выводятся на странице «Заказ принят» и в письме покупателю.',
				'default'     => '',
				'desc_tip'    => true,
			],
		];
	}

	public function thankyou_page( $order_id ): void {
		if ( $this->instructions ) {
			echo wp_kses_post( wpautop( wptexturize( $this->instructions ) ) );
		}
	}

	public function email_instructions( $order, $sent_to_admin, $plain_text = false ): void {
		if ( ! $sent_to_admin && $this->id === $order->get_payment_method() && $this->instructions && $order->has_status( 'on-hold' ) ) {
			echo wp_kses_post( wpautop( wptexturize( $this->instructions ) ) . PHP_EOL );
		}
	}

	public function process_payment( $order_id ) {
		$order = wc_get_order( $order_id );

		if ( $order->get_total() > 0 ) {

			$order->update_status( 'on-hold', sprintf( 'Ожидает оплаты: %s.', $this->title ) );
		} else {
			$order->payment_complete();
		}

		if ( WC()->cart && $order->has_cart_hash( WC()->cart->get_cart_hash() ) ) {
			WC()->cart->empty_cart();
		}

		return [
			'result'   => 'success',
			'redirect' => $this->get_return_url( $order ),
		];
	}
}

class Starter_Gateway_SBP extends Starter_Manual_Gateway {
	public function __construct() {
		parent::__construct(
			'sbp',
			'Система быстрых платежей',
			'QR-код или ссылку для оплаты через СБП пришлём после оформления заказа',
			'Мы пришлём QR-код или ссылку для оплаты через Систему быстрых платежей на указанный email. Заказ будет передан в работу после поступления оплаты.'
		);
	}
}

add_filter( 'woocommerce_payment_gateways', function ( array $gateways ): array {
	$gateways[] = Starter_Gateway_SBP::class;
	return $gateways;
} );
