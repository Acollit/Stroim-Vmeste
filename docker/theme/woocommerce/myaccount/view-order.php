<?php

defined( 'ABSPATH' ) || exit;

if ( ! $order || ! current_user_can( 'view_order', $order->get_id() ) ) {
	echo '<p class="account-empty">Заказ не найден.</p>';
	return;
}

$status        = $order->get_status();
$is_cancelled  = in_array( $status, [ 'cancelled', 'refunded', 'failed' ], true );
$recipient     = trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() );
$recipient    .= $order->get_billing_phone() ? ', ' . $order->get_billing_phone() : '';
$items_count   = count( $order->get_items() );

$support_mailto = static function ( string $subject ) use ( $order ): string {
	$body = "Здравствуйте!\nЗаказ № {$order->get_order_number()}.";

	return 'mailto:info@stroim-vmeste.ru?subject=' . rawurlencode( $subject ) . '&body=' . rawurlencode( $body );
};
?>

<div class="account-panel">
	<div class="account-panel__head">
		<h2 class="account-panel__title">Статус заказа</h2>
	</div>

	<?php if ( $is_cancelled ) : ?>
		<p class="account-panel__lead"><?php echo esc_html( wc_get_order_status_name( $status ) ); ?>, <?php echo esc_html( wp_date( 'j M, H:i', $order->get_date_modified()->getTimestamp() ) ); ?></p>
	<?php else : ?>
		<div class="order-progress">
			<?php foreach ( starter_get_order_progress_steps( $order ) as $step ) : ?>
				<div class="order-progress__step<?php echo $step['done'] ? ' order-progress__step--done' : ''; ?>">
					<div class="order-progress__bar"></div>
					<p class="order-progress__title"><?php echo esc_html( $step['label'] ); ?></p>
					<p class="order-progress__time"><?php echo esc_html( $step['time'] ); ?></p>
				</div>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
</div>

<div class="account-panel">
	<div class="account-panel__head">
		<h2 class="account-panel__title">Состав заказа</h2>
		<p class="account-panel__lead"><?php echo esc_html( $items_count . ' ' . starter_plural_pozitsiya( $items_count ) . ' · ' ); ?><?php echo wp_kses_post( $order->get_formatted_order_total() ); ?></p>
	</div>
	<div class="order-items">
		<?php foreach ( $order->get_items() as $item ) :

			$product   = $item->get_product();
			$image_id  = $product ? $product->get_image_id() : 0;
			$image_url = $image_id ? wp_get_attachment_image_url( $image_id, 'thumbnail' ) : wc_placeholder_img_src( 'thumbnail' );
			$brand     = $product ? ( wc_get_product_terms( $product->get_id(), 'pa_brand', [ 'fields' => 'names' ] )[0] ?? '' ) : '';
			$sku       = $product ? $product->get_sku() : '';
			$unit      = $product ? get_post_meta( $product->get_id(), '_unit_label', true ) : '';
			$qty_unit  = $unit ? preg_replace( '/^за\s*/u', '', $unit ) : 'шт.';
			?>
			<div class="order-item-row">
				<div class="order-item-row__photo">
					<img src="<?php echo esc_url( $image_url ); ?>" width="72" height="72" alt="<?php echo esc_attr( $item->get_name() ); ?>" loading="lazy">
				</div>
				<div class="order-item-row__body">
					<p class="order-item-row__name"><?php echo esc_html( $item->get_name() ); ?></p>
					<p class="order-item-row__meta"><?php echo esc_html( implode( ' · ', array_filter( [ $brand, $sku ? 'арт. ' . $sku : '' ] ) ) ); ?></p>
				</div>
				<div class="order-item-row__qty">
					<p class="order-item-row__qty-value"><?php echo esc_html( $item->get_quantity() . ' ' . $qty_unit ); ?></p>
					<p class="order-item-row__qty-price"><?php echo wp_kses_post( wc_price( $order->get_item_subtotal( $item, false, true ) ) ); ?> / ед.</p>
				</div>
				<p class="order-item-row__sum"><?php echo wp_kses_post( wc_price( $item->get_total() ) ); ?></p>
			</div>
		<?php endforeach; ?>
	</div>
</div>

<div class="order-panels">
	<div class="account-panel">
		<div class="account-panel__head">
			<h2 class="account-panel__title">Получение</h2>
		</div>
		<div class="order-info-row">
			<span class="order-info-row__label">Способ</span>
			<span class="order-info-row__value"><?php echo esc_html( $order->get_shipping_method() ?: 'Уточняется' ); ?></span>
		</div>
		<div class="order-info-row">
			<span class="order-info-row__label">Адрес</span>
			<span class="order-info-row__value"><?php echo esc_html( starter_order_delivery_address( $order ) ); ?></span>
		</div>
		<div class="order-info-row">
			<span class="order-info-row__label">Получатель</span>
			<span class="order-info-row__value"><?php echo esc_html( $recipient ); ?></span>
		</div>
	</div>

	<div class="account-panel">
		<div class="account-panel__head">
			<h2 class="account-panel__title">Оплата</h2>
		</div>
		<div class="order-summary-row">
			<span class="order-summary-row__label">Способ</span>
			<span class="order-summary-row__value"><?php echo esc_html( $order->get_payment_method_title() ?: 'Уточняется' ); ?></span>
		</div>
		<div class="order-summary-row">
			<span class="order-summary-row__label">Статус</span>
			<span class="order-summary-row__value">
				<?php if ( $order->is_paid() && $order->get_date_paid() ) : ?>
					Оплачен <?php echo esc_html( wp_date( 'j F, H:i', $order->get_date_paid()->getTimestamp() ) ); ?>
				<?php else : ?>
					<?php echo esc_html( wc_get_order_status_name( $status ) ); ?>
				<?php endif; ?>
			</span>
		</div>
		<div class="order-summary-row">
			<span class="order-summary-row__label">Товары</span>
			<span class="order-summary-row__value"><?php echo wp_kses_post( wc_price( $order->get_subtotal() ) ); ?></span>
		</div>
		<?php if ( $order->get_discount_total() > 0 ) : ?>
			<div class="order-summary-row">
				<span class="order-summary-row__label">Скидка</span>
				<span class="order-summary-row__value order-summary-row__value--discount">−<?php echo wp_kses_post( wc_price( $order->get_discount_total() ) ); ?></span>
			</div>
		<?php endif; ?>
		<div class="order-summary-row">
			<span class="order-summary-row__label">Итого</span>
			<span class="order-summary-row__value order-summary-row__value--total"><?php echo wp_kses_post( wc_price( $order->get_total() ) ); ?></span>
		</div>
	</div>
</div>

<div class="account-final-actions order-card__actions">
	<a class="order-card__btn order-card__btn--dark" href="<?php echo esc_url( wp_nonce_url( add_query_arg( 'starter_repeat_order', $order->get_id(), wc_get_page_permalink( 'myaccount' ) ), 'starter_repeat_order_' . $order->get_id() ) ); ?>">Повторить заказ</a>
	<a class="order-card__btn" href="<?php echo esc_url( $support_mailto( 'Чек по заказу № ' . $order->get_order_number() ) ); ?>">Скачать чек</a>
	<a class="order-card__btn" href="<?php echo esc_url( $support_mailto( 'Вопрос по заказу № ' . $order->get_order_number() ) ); ?>">Вопрос по заказу</a>
</div>
