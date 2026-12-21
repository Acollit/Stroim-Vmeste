<?php
/**
 * Рендер блока «Товары в статье» (starter/article-products).
 *
 * @var array $attributes
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'wc_get_product' ) ) {
	return;
}

$title     = (string) ( $attributes['title'] ?? '' );
$link_text = (string) ( $attributes['linkText'] ?? 'Весь раздел →' );
$link_url  = (string) ( $attributes['linkUrl'] ?? '' );
$ids       = array_map( 'intval', (array) ( $attributes['productIds'] ?? [] ) );

if ( ! $link_url && function_exists( 'starter_url' ) ) {
	$link_url = starter_url( 'catalog' );
}

if ( ! $link_url ) {
	$link_url = home_url( '/catalog/' );
}

if ( ! $ids ) {
	if ( is_admin() || current_user_can( 'edit_posts' ) ) {
		echo '<p style="padding:16px;border:1px dashed #c3c4c7;color:#757575;">Блок «Товары в статье»: товары ещё не выбраны.</p>';
	}
	return;
}

$products = [];
foreach ( $ids as $id ) {
	$product = wc_get_product( $id );

	if ( $product instanceof WC_Product && 'publish' === $product->get_status() ) {
		$products[] = $product;
	}
}

if ( ! $products ) {
	return;
}
?>
<div class="article-promo">
	<div class="article-promo__head">
		<?php if ( $title ) : ?>
			<h3 class="article-promo__title"><?php echo esc_html( $title ); ?></h3>
		<?php endif; ?>
		<span class="article-promo__rule"></span>
		<?php if ( $link_text ) : ?>
			<a class="article-promo__link" href="<?php echo esc_url( $link_url ); ?>"><?php echo esc_html( $link_text ); ?></a>
		<?php endif; ?>
	</div>
	<div class="article-promo__grid">
		<?php foreach ( $products as $product ) : ?>
			<?php
			$image_id    = $product->get_image_id();
			$image_url   = $image_id ? wp_get_attachment_image_url( $image_id, 'thumbnail' ) : wc_placeholder_img_src( 'thumbnail' );
			$brand_terms = wc_get_product_terms( $product->get_id(), 'pa_brand', [ 'fields' => 'names' ] );
			$brand       = $brand_terms[0] ?? '';
			$can_buy     = $product->is_purchasable() && $product->is_in_stock();
			?>
			<div class="article-promo-card"><a class="article-promo-card__cover-link" href="<?php echo esc_url( get_permalink( $product->get_id() ) ); ?>" aria-label="<?php echo esc_attr( $product->get_name() ); ?>"></a><div class="article-promo-card__photo">
					<img src="<?php echo esc_url( $image_url ); ?>" width="40" height="72" alt="<?php echo esc_attr( $product->get_name() ); ?>" loading="lazy">
				</div><div class="article-promo-card__body"><p class="article-promo-card__name"><?php echo esc_html( $product->get_name() ); ?></p><?php if ( $brand ) : ?><p class="article-promo-card__brand"><?php echo esc_html( $brand ); ?></p><?php endif; ?><div class="article-promo-card__bottom"><p class="article-promo-card__price"><?php echo wp_kses_post( wc_price( $product->get_price() ) ); ?></p><?php if ( $can_buy ) : ?><button
								type="button"
								class="article-promo-card__cart-btn btn-reset ajax_add_to_cart add_to_cart_button"
								data-quantity="1"
								data-product_id="<?php echo esc_attr( $product->get_id() ); ?>"
								data-product_sku="<?php echo esc_attr( $product->get_sku() ); ?>"
								aria-label="В корзину"
							><img src="<?php echo esc_url( get_theme_file_uri( 'dist/img/icon-cart-promo.svg' ) ); ?>" width="17" height="17" alt=""></button><?php endif; ?></div></div></div>
		<?php endforeach; ?>
	</div>
</div>
