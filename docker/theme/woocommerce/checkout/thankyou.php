<?php

defined( 'ABSPATH' ) || exit;

if ( ! $order ) {
	return;
}
?>

<section class="thank-you">
	<div class="container">
		<div class="thank-you__confirm">
			<div class="thank-you__icon">
				<img src="<?php echo esc_url( get_theme_file_uri( 'dist/img/icon-check-circle.svg' ) ); ?>" width="42" height="42" alt="">
			</div>
			<h1 class="thank-you__title">Заказ № <?php echo esc_html( $order->get_order_number() ); ?> принят</h1>
			<p class="thank-you__text">
				<?php if ( $order->get_billing_email() ) : ?>
					Адрес для уведомлений: <?php echo esc_html( $order->get_billing_email() ); ?>. Если письмо не появится в течение нескольких минут, проверьте папку «Спам».
				<?php endif; ?>
				Менеджер перезвонит, если по позициям будут уточнения.
			</p>

			<div class="thank-you__facts">
				<div class="thank-you__fact">
					<p class="thank-you__fact-label">Сумма заказа</p>
					<p class="thank-you__fact-value"><?php echo wp_kses_post( $order->get_formatted_order_total() ); ?></p>
				</div>
				<div class="thank-you__fact">
					<p class="thank-you__fact-label">Оплата</p>
					<p class="thank-you__fact-value"><?php echo esc_html( $order->get_payment_method_title() ); ?> · <?php echo esc_html( wc_get_order_status_name( $order->get_status() ) ); ?></p>
				</div>
				<div class="thank-you__fact">
					<p class="thank-you__fact-label">Получение</p>
					<p class="thank-you__fact-value"><?php echo esc_html( $order->get_shipping_method() ?: 'Уточняется' ); ?></p>
				</div>
			</div>

			<div class="thank-you__actions">
				<a class="thank-you__btn" href="<?php echo esc_url( starter_url( 'account-orders' ) ); ?>">Смотреть заказ в кабинете</a>
				<a class="thank-you__btn thank-you__btn--secondary" href="<?php echo esc_url( starter_url( 'catalog' ) ); ?>">Продолжить покупки</a>
			</div>
		</div>

		<div class="thank-you__what-next">
			<div class="thank-you__section-head">
				<h2 class="thank-you__section-title">Что дальше</h2>
			</div>
			<div class="thank-you__steps">
				<div class="thank-you__step">
					<p class="thank-you__step-number">01</p>
					<p class="thank-you__step-title">Собираем заказ</p>
					<p class="thank-you__step-text">Отложим позиции на складе. Обычно занимает 2–3 часа.</p>
				</div>
				<div class="thank-you__step">
					<p class="thank-you__step-number">02</p>
					<p class="thank-you__step-title">Сообщим о готовности</p>
					<p class="thank-you__step-text">Придёт email и уведомление в кабинет — можно ехать.</p>
				</div>
				<div class="thank-you__step">
					<p class="thank-you__step-number">03</p>
					<p class="thank-you__step-title">Забираете</p>
					<p class="thank-you__step-text">Назовите номер заказа на выдаче. Паспорт не нужен.</p>
				</div>
			</div>
		</div>

		<div class="thank-you__help">
			<div>
				<p class="thank-you__help-title">Нужно изменить заказ или добавить позицию?</p>
				<p class="thank-you__help-text">Позвоните до сборки — успеем поправить без отмены. После отгрузки изменения оформляются возвратом.</p>
			</div>
			<div class="thank-you__help-phone">
				<p class="thank-you__help-phone-number">8 985 674-12-53</p>
				<p class="thank-you__help-phone-hours">Магазин: Пн–Пт 9:00–18:00 · Сб 9:00–16:00<br>База: Пн–Пт 8:00–17:00 · Сб 9:00–14:00</p>
			</div>
		</div>
	</div>
</section>
