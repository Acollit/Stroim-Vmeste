<?php

defined( 'ABSPATH' ) || exit;

if ( ! $has_orders ) : ?>
	<p class="account-empty">У вас пока нет заказов. <a href="<?php echo esc_url( starter_url( 'catalog' ) ); ?>">Перейти в каталог →</a></p>
	<?php return;
endif;

$status_mod = [
	'pending'    => 'pending',
	'on-hold'    => 'pending',
	'processing' => 'progress',
	'completed'  => 'done',
	'cancelled'  => 'cancelled',
	'refunded'   => 'cancelled',
	'failed'     => 'cancelled',
];
?>

<div class="account-orders">
	<?php foreach ( $customer_orders->orders as $customer_order ) :
		$order  = wc_get_order( $customer_order->get_id() );
		$status = $order->get_status();
		$items  = $order->get_items();
		$first_item = reset( $items );
		?>
		<article class="order-card">
			<div class="order-card__head">
				<h2 class="order-card__number">Заказ № <?php echo esc_html( $order->get_order_number() ); ?></h2>
				<span class="order-card__status order-card__status--<?php echo esc_attr( $status_mod[ $status ] ?? 'progress' ); ?>"><?php echo esc_html( wc_get_order_status_name( $status ) ); ?></span>
				<span class="order-card__date"><?php echo esc_html( wc_format_datetime( $order->get_date_created() ) ); ?></span>
			</div>
			<div class="order-card__details">
				<div class="order-card__field">
					<p class="order-card__field-label">Состав</p>
					<p class="order-card__field-value"><?php echo esc_html( $order->get_item_count() . ' ' . starter_plural_tovar( $order->get_item_count() ) ); ?></p>
				</div>
				<div class="order-card__field">
					<p class="order-card__field-label">Получение</p>
					<p class="order-card__field-value"><?php echo esc_html( $order->get_shipping_method() ?: 'Уточняется' ); ?></p>
				</div>
				<div class="order-card__field">
					<p class="order-card__field-label">Оплата</p>
					<p class="order-card__field-value"><?php echo esc_html( $order->get_payment_method_title() ); ?></p>
				</div>
				<div class="order-card__field">
					<p class="order-card__field-label">Сумма</p>
					<p class="order-card__field-value order-card__field-value--strong"><?php echo wp_kses_post( $order->get_formatted_order_total() ); ?></p>
				</div>
			</div>
			<div class="order-card__actions">
				<a class="order-card__btn" href="<?php echo esc_url( $order->get_view_order_url() ); ?>">Детали заказа</a>
			</div>
		</article>
	<?php endforeach; ?>
</div>

<?php if ( $customer_orders->max_num_pages > 1 ) : ?>
	<nav class="pagination" aria-label="Страницы заказов">
		<?php for ( $p = 1; $p <= $customer_orders->max_num_pages; $p++ ) : ?>
			<a class="pagination__item<?php echo $p === $current_page ? ' pagination__item--active' : ''; ?>" href="<?php echo esc_url( wc_get_endpoint_url( 'orders', $p ) ); ?>"><?php echo (int) $p; ?></a>
		<?php endfor; ?>
	</nav>
<?php endif; ?>
