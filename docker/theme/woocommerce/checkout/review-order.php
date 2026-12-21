<?php

defined( 'ABSPATH' ) || exit;

$checkout = WC()->checkout();

do_action( 'woocommerce_review_order_before_cart_contents' );
?>

<?php

?>
<div class="woocommerce-checkout-review-order-table">

<div class="order-summary__items">
	<?php foreach ( WC()->cart->get_cart() as $cart_item_key => $cart_item ) :
		$_product = apply_filters( 'woocommerce_cart_item_product', $cart_item['data'], $cart_item, $cart_item_key );
		$visible  = apply_filters( 'woocommerce_checkout_cart_item_visible', true, $cart_item, $cart_item_key );

		if ( ! ( $_product instanceof WC_Product && $_product->exists() && $cart_item['quantity'] > 0 && $visible ) ) {
			continue;
		}
		?>
		<div class="order-summary__item">
			<div>
				<p class="order-summary__item-name"><?php echo wp_kses_post( apply_filters( 'woocommerce_cart_item_name', $_product->get_name(), $cart_item, $cart_item_key ) ); ?></p>
				<p class="order-summary__item-qty"><?php echo esc_html( $cart_item['quantity'] ); ?> шт.</p>
			</div>
			<p class="order-summary__item-price"><?php echo wp_kses_post( apply_filters( 'woocommerce_cart_item_subtotal', WC()->cart->get_product_subtotal( $_product, $cart_item['quantity'] ), $cart_item, $cart_item_key ) ); ?></p>
		</div>
	<?php endforeach; ?>
</div>

<?php do_action( 'woocommerce_review_order_after_cart_contents' ); ?>

<div class="order-summary__row">
	<span>Товары, <?php echo esc_html( WC()->cart->get_cart_contents_count() ); ?> шт.</span>
	<span><?php echo wp_kses_post( WC()->cart->get_cart_subtotal() ); ?></span>
</div>

<?php foreach ( WC()->cart->get_coupons() as $code => $coupon ) : ?>
	<div class="order-summary__row order-summary__row--discount">
		<span><?php wc_cart_totals_coupon_label( $coupon ); ?></span>
		<span><?php wc_cart_totals_coupon_html( $coupon ); ?></span>
	</div>
<?php endforeach; ?>

<?php foreach ( WC()->cart->get_fees() as $fee ) : ?>
	<div class="order-summary__row">
		<span><?php echo esc_html( $fee->name ); ?></span>
		<span><?php wc_cart_totals_fee_html( $fee ); ?></span>
	</div>
<?php endforeach; ?>

<?php if ( wc_tax_enabled() && ! WC()->cart->display_prices_including_tax() ) : ?>
	<?php if ( 'itemized' === get_option( 'woocommerce_tax_total_display' ) ) : ?>
		<?php foreach ( WC()->cart->get_tax_totals() as $code => $tax ) : ?>
			<div class="order-summary__row">
				<span><?php echo esc_html( $tax->label ); ?></span>
				<span><?php echo wp_kses_post( $tax->formatted_amount ); ?></span>
			</div>
		<?php endforeach; ?>
	<?php else : ?>
		<div class="order-summary__row">
			<span><?php echo esc_html( WC()->countries->tax_or_vat() ); ?></span>
			<span><?php wc_cart_totals_taxes_total_html(); ?></span>
		</div>
	<?php endif; ?>
<?php endif; ?>

<?php do_action( 'woocommerce_review_order_before_order_total' ); ?>

<div class="order-summary__total">
	<span class="order-summary__total-label">К оплате</span>
	<span class="order-summary__total-value"><?php wc_cart_totals_order_total_html(); ?></span>
</div>

<?php do_action( 'woocommerce_review_order_after_order_total' ); ?>

</div><?php ?>
