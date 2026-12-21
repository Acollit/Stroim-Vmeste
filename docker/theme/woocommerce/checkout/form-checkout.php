<?php

defined( 'ABSPATH' ) || exit;

if ( ! is_user_logged_in() && 'no' === get_option( 'woocommerce_enable_guest_checkout' ) ) {
	echo esc_html__( 'You must be logged in to checkout.', 'woocommerce' );
	return;
}

$checkout = WC()->checkout();

if ( ! function_exists( 'starter_checkout_field' ) ) {
	function starter_checkout_field( string $key, array $overrides, $value = null ): void {
		$checkout = WC()->checkout();
		$base     = $checkout->get_checkout_fields( 'billing' )[ $key ] ?? [];

		woocommerce_form_field( $key, array_merge( $base, $overrides ), $value ?? $checkout->get_value( $key ) );
	}
}

$is_legal_buyer = (bool) $checkout->get_value( 'billing_company' );
?>

<div class="container">
	<nav class="breadcrumbs" aria-label="Хлебные крошки">
		<a class="breadcrumbs__link" href="<?php echo esc_url( starter_url( 'home' ) ); ?>">Главная</a>
		<span class="breadcrumbs__sep">/</span>
		<a class="breadcrumbs__link" href="<?php echo esc_url( wc_get_cart_url() ); ?>">Корзина</a>
		<span class="breadcrumbs__sep">/</span>
		<span class="breadcrumbs__current">Оформление заказа</span>
	</nav>

	<div class="page-title-row">
		<h1 class="page-title">Оформление заказа</h1>
	</div>

<?php if ( WC()->cart->is_empty() ) : ?>
	<p class="cart-empty">Корзина пуста — сначала добавьте товары. <a href="<?php echo esc_url( starter_url( 'catalog' ) ); ?>">В каталог →</a></p>
<?php else : ?>

<form name="checkout" method="post" class="checkout woocommerce-checkout" action="<?php echo esc_url( wc_get_checkout_url() ); ?>" enctype="multipart/form-data">
	<?php do_action( 'woocommerce_checkout_before_customer_details' ); ?>

	<div class="checkout">
		<div class="checkout__steps">
			<section class="checkout-step">
				<div class="checkout-step__head">
					<span class="checkout-step__number">1</span>
					<h2 class="checkout-step__title">Кто оформляет заказ</h2>
				</div>
				<div class="checkout-step__buyer-type">
					<input class="visually-hidden checkout-option-input" type="radio" name="buyer-type" id="buyer-individual" <?php checked( false, $is_legal_buyer ); ?>>
					<label class="checkout-option" for="buyer-individual">
						<span class="checkout-option__radio"></span>
						<span class="checkout-option__text">
							<span class="checkout-option__name">Физическое лицо</span>
							<span class="checkout-option__desc">Оплата картой или наличными при получении</span>
						</span>
					</label>

					<input class="visually-hidden checkout-option-input" type="radio" name="buyer-type" id="buyer-company" <?php checked( true, $is_legal_buyer ); ?>>
					<label class="checkout-option" for="buyer-company">
						<span class="checkout-option__radio"></span>
						<span class="checkout-option__text">
							<span class="checkout-option__name">Юридическое лицо</span>
							<span class="checkout-option__desc">Счёт и безналичный расчёт по договору</span>
						</span>
					</label>
				</div>
			</section>

			<section class="checkout-step">
				<div class="checkout-step__head">
					<span class="checkout-step__number">2</span>
					<h2 class="checkout-step__title">Контактные данные</h2>
				</div>
				<div class="checkout-step__row">
					<div class="checkout-step__field">
						<?php starter_checkout_field( 'billing_first_name', [ 'label' => 'Имя', 'class' => [ 'checkout-step__field' ] ] ); ?>
					</div>
					<div class="checkout-step__field">
						<?php starter_checkout_field( 'billing_last_name', [ 'label' => 'Фамилия', 'class' => [ 'checkout-step__field' ] ] ); ?>
					</div>
				</div>
				<div class="checkout-step__row">
					<div class="checkout-step__field">
						<?php starter_checkout_field( 'billing_phone', [ 'label' => 'Телефон', 'class' => [ 'checkout-step__field' ] ] ); ?>
					</div>
					<div class="checkout-step__field">
						<?php starter_checkout_field( 'billing_email', [ 'label' => 'Email — для чека и статуса заказа', 'class' => [ 'checkout-step__field' ] ] ); ?>
					</div>
				</div>
				<div class="checkout-step__row checkout-step__row--company">
					<div class="checkout-step__field">
						<?php starter_checkout_field( 'billing_company', [ 'label' => 'Компания', 'class' => [ 'checkout-step__field' ], 'required' => false ] ); ?>
					</div>
				</div>

				<input type="hidden" name="billing_country" value="RU">
				<input type="hidden" name="billing_city" value="Иваново">
				<input type="hidden" name="billing_postcode" value="153000">
				<input type="hidden" name="billing_state" value="Ивановская область">
				<input type="hidden" name="shipping_country" value="RU">
			</section>

			<section class="checkout-step">
				<div class="checkout-step__head">
					<span class="checkout-step__number">3</span>
					<h2 class="checkout-step__title">Оплата</h2>
				</div>
				<?php starter_render_payment_methods(); ?>
				<p class="checkout-step__hint checkout-step__hint--packing">Обратите внимание: некоторые товары отпускаются целыми упаковками. При согласовании заказа менеджер уточнит необходимое количество и при необходимости скорректирует его с учетом кратности упаковки.</p>
				<div class="checkout-step__field checkout-step__comment-field">
					<?php woocommerce_form_field( 'order_comments', [
						'type'        => 'textarea',
						'class'       => [ 'checkout-step__field' ],
						'label'       => 'Комментарий к заказу',
						'placeholder' => 'Например: позвонить за час до отгрузки',
					], $checkout->get_value( 'order_comments' ) ); ?>
				</div>
			</section>
		</div>

		<aside class="order-summary" id="order_review">
			<h2 class="order-summary__title">Ваш заказ</h2>
			<?php do_action( 'woocommerce_checkout_order_review' ); ?>
		</aside>
	</div>

	<?php do_action( 'woocommerce_checkout_after_order_review' ); ?>
</form>

<?php get_template_part( 'template-parts/delivery-map-modal' ); ?>

<?php endif; ?>
</div>
