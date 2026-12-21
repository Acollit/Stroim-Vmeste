<?php

$product = $args['product'] ?? null;

if ( ! $product instanceof WC_Product ) {
	return;
}

$has_price = starter_product_has_positive_price( $product );

$badge      = $args['badge'] ?? null;
$badge_mod  = [
	'Хит'     => '',
	'Акция'   => ' product__badge--sale',
	'Новинка' => ' product__badge--new',
][ $badge ] ?? '';

$image_id  = $product->get_image_id();
$image_url = $image_id ? wp_get_attachment_image_url( $image_id, 'woocommerce_thumbnail' ) : wc_placeholder_img_src( 'woocommerce_thumbnail' );

$brand_terms = wc_get_product_terms( $product->get_id(), 'pa_brand', [ 'fields' => 'names' ] );
$brand       = $brand_terms[0] ?? '';
$collection  = get_post_meta( $product->get_id(), '_collection', true );
$unit_label  = get_post_meta( $product->get_id(), '_unit_label', true );
$stock_unit  = starter_product_stock_unit(
	(string) $unit_label,
	wc_get_product_terms( $product->get_id(), 'product_cat', [ 'fields' => 'names' ] ),
	$product->get_name()
);
$unit_display = $unit_label ?: $stock_unit;

$meta_parts = array_filter( [ $collection, $brand, $product->get_sku() ] );

$color_terms = $product->is_type( 'variable' )
	? wc_get_product_terms( $product->get_id(), 'pa_color', [ 'fields' => 'all' ] )
	: [];

$colors_shown  = array_slice( $color_terms, 0, 4 );
$colors_hidden = max( 0, count( $color_terms ) - count( $colors_shown ) );
$default_color = $product instanceof WC_Product_Variable ? $product->get_variation_default_attribute( 'pa_color' ) : '';
?>
<article class="product" data-product-id="<?php echo esc_attr( $product->get_id() ); ?>">
	<?php if ( $badge ) : ?>
		<span class="product__badge<?php echo esc_attr( $badge_mod ); ?>"><?php echo esc_html( $badge ); ?></span>
	<?php endif; ?>

	<button class="product__fav btn-reset" type="button" aria-label="Добавить в избранное">
		<img src="<?php echo esc_url( get_theme_file_uri( 'dist/img/icon-fav.svg' ) ); ?>" width="30" height="30" alt="" aria-hidden="true">
	</button>

	<a class="product__photo" href="<?php echo esc_url( get_permalink( $product->get_id() ) ); ?>">
		<img src="<?php echo esc_url( $image_url ); ?>" width="112" height="112" alt="<?php echo esc_attr( $product->get_name() ); ?>" loading="lazy">
	</a>

	<h3 class="product__title"><a class="product__link" href="<?php echo esc_url( get_permalink( $product->get_id() ) ); ?>"><?php echo esc_html( $product->get_name() ); ?></a></h3>

	<?php if ( $meta_parts ) : ?>
		<p class="product__meta"><?php echo esc_html( implode( ' · ', $meta_parts ) ); ?></p>
	<?php endif; ?>

	<?php if ( $colors_shown ) : ?>
		<ul class="product__colors list-reset">
			<?php foreach ( $colors_shown as $color_term ) : ?>
				<li class="product__color<?php echo $color_term->slug === $default_color ? ' product__color--active' : ''; ?>" style="--swatch: <?php echo esc_attr( starter_get_swatch_color( $color_term->term_id ) ); ?>" title="<?php echo esc_attr( $color_term->name ); ?>"></li>
			<?php endforeach; ?>
			<?php if ( $colors_hidden > 0 ) : ?>
				<li class="product__color-more">+<?php echo (int) $colors_hidden; ?></li>
			<?php endif; ?>
		</ul>
	<?php endif; ?>

	<p class="product__stock<?php echo $product->is_in_stock() ? '' : ' product__stock--low'; ?>">
		<i class="product__dot" aria-hidden="true"></i>
		<?php if ( $product->is_in_stock() ) : ?>
			<span class="product__stock-label">В наличии</span>
			<?php if ( $product->get_stock_quantity() ) : ?>
				<?php echo esc_html( $product->get_stock_quantity() . ' ' . $unit_display ); ?>
			<?php else : ?>
				<?php echo esc_html( '· ' . $unit_display ); ?>
			<?php endif; ?>
		<?php else : ?>
			Под заказ
		<?php endif; ?>
	</p>

	<?php if ( $product->is_in_stock() ) : ?>
		<p class="product__delivery">Доставка завтра</p>
	<?php else : ?>
		<p class="product__delivery">
			<button class="product__delivery-clarify btn-reset" type="button" data-modal-open="delivery-terms-modal">Уточнить сроки доставки</button>
		</p>
	<?php endif; ?>

	<?php if ( $has_price ) : ?>
		<p class="product__price">
			<?php echo wp_kses_post( wc_price( $product->get_price() ) ); ?>
			<?php if ( $product->is_on_sale() && $product->get_regular_price() ) : ?>
				<s class="product__price-old"><?php echo wp_kses_post( wc_price( $product->get_regular_price() ) ); ?></s>
			<?php endif; ?>
		</p>
	<?php else : ?>
		<p class="product__price product__price--note">Цена по запросу</p>
	<?php endif; ?>


	<?php if ( $has_price ) : ?>
		<a
			href="<?php echo esc_url( $product->add_to_cart_url() ); ?>"
			data-quantity="1"
			data-product_id="<?php echo esc_attr( $product->get_id() ); ?>"
			data-product_sku="<?php echo esc_attr( $product->get_sku() ); ?>"
			class="product__buy btn btn--red btn--block ajax_add_to_cart add_to_cart_button"
			rel="nofollow"
		>В корзину</a>
	<?php else : ?>
		<a href="<?php echo esc_url( get_permalink( $product->get_id() ) ); ?>" class="product__buy btn btn--outline-dark btn--block">Узнать цену</a>
	<?php endif; ?>
</article>
