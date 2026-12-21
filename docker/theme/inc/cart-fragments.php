<?php

defined( 'ABSPATH' ) || exit;

function starter_render_header_cart_link(): string {
	$cart_count = function_exists( 'WC' ) && WC()->cart ? WC()->cart->get_cart_contents_count() : 0;

	ob_start();
	?>
	<a class="header__action header__action--cart" href="<?php echo esc_url( starter_url( 'cart' ) ); ?>">
		<img class="header__action-icon" src="<?php echo esc_url( get_theme_file_uri( 'dist/img/icon-cart.svg' ) ); ?>" width="21" height="21" alt="" aria-hidden="true">
		<span class="header__action-label">Корзина</span>
		<?php if ( $cart_count > 0 ) : ?>
			<b class="header__badge"><?php echo (int) $cart_count; ?></b>
		<?php endif; ?>
	</a>
	<?php
	return (string) ob_get_clean();
}

add_filter( 'woocommerce_add_to_cart_fragments', function ( array $fragments ): array {
	$fragments['.header__action--cart'] = starter_render_header_cart_link();

	return $fragments;
} );
