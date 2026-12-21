<?php

defined( 'ABSPATH' ) || exit;

global $product;
?>
<div class="woocommerce-variation-add-to-cart variations_button buy-box__buy-row">
	<?php do_action( 'woocommerce_before_add_to_cart_button' ); ?>

	<?php do_action( 'woocommerce_before_add_to_cart_quantity' ); ?>

	<div class="buy-box__qty" data-qty>
		<button class="buy-box__qty-btn btn-reset" type="button" data-qty-minus aria-label="Уменьшить количество">−</button>
		<input class="buy-box__qty-value" type="number" name="quantity" inputmode="numeric" value="<?php echo esc_attr( $product->get_min_purchase_quantity() ); ?>" min="<?php echo esc_attr( $product->get_min_purchase_quantity() ); ?>" data-qty-value data-min="<?php echo esc_attr( $product->get_min_purchase_quantity() ); ?>" aria-label="Количество">
		<button class="buy-box__qty-btn btn-reset" type="button" data-qty-plus aria-label="Увеличить количество">+</button>
	</div>

	<?php do_action( 'woocommerce_after_add_to_cart_quantity' ); ?>

	<button type="submit" class="single_add_to_cart_button buy-box__cart-btn btn btn--red"><?php echo esc_html( $product->single_add_to_cart_text() ); ?></button>

	<?php do_action( 'woocommerce_after_add_to_cart_button' ); ?>

	<input type="hidden" name="add-to-cart" value="<?php echo absint( $product->get_id() ); ?>">
	<input type="hidden" name="product_id" value="<?php echo absint( $product->get_id() ); ?>">
	<input type="hidden" name="variation_id" class="variation_id" value="0">
</div>
