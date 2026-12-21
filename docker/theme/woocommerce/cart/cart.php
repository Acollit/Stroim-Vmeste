<?php

defined( 'ABSPATH' ) || exit;

$cart  = WC()->cart;
$items = $cart->get_cart();
?>

<div class="container">
	<nav class="breadcrumbs" aria-label="Хлебные крошки">
		<a class="breadcrumbs__link" href="<?php echo esc_url( starter_url( 'home' ) ); ?>">Главная</a>
		<span class="breadcrumbs__sep">/</span>
		<span class="breadcrumbs__current">Корзина</span>
	</nav>

	<div class="page-title-row">
		<h1 class="page-title">Корзина</h1>
		<span class="page-title-row__count"><?php echo esc_html( $cart->get_cart_contents_count() . ' ' . starter_plural_tovar( $cart->get_cart_contents_count() ) ); ?></span>
		<?php if ( $items ) : ?>
			<a class="page-title-row__action" href="<?php echo esc_url( wp_nonce_url( add_query_arg( 'starter_empty_cart', '1', wc_get_cart_url() ), 'starter_empty_cart' ) ); ?>">Очистить корзину</a>
		<?php endif; ?>
	</div>

	<?php wc_print_notices(); ?>

	<?php if ( ! $items ) : ?>
		<p class="cart-empty">Корзина пока пуста. <a href="<?php echo esc_url( starter_url( 'catalog' ) ); ?>">Перейти в каталог →</a></p>
		<?php do_action( 'woocommerce_after_cart' ); ?>
		</div>
		<?php return; ?>
	<?php endif; ?>

	<form class="cart" method="post" action="<?php echo esc_url( wc_get_cart_url() ); ?>">
		<?php wp_nonce_field( 'woocommerce-cart', 'woocommerce-cart-nonce' ); ?>

		<div class="cart__list">
		<?php foreach ( $items as $cart_item_key => $cart_item ) :

			$cart_product = $cart_item['data'];

			if ( ! $cart_product || ! $cart_product->exists() || $cart_item['quantity'] <= 0 ) {
				continue;
			}

			$image_id  = $cart_product->get_image_id();
			$image_url = $image_id ? wp_get_attachment_image_url( $image_id, 'thumbnail' ) : wc_placeholder_img_src( 'thumbnail' );
			$brand     = wc_get_product_terms( $cart_product->get_id(), 'pa_brand', [ 'fields' => 'names' ] )[0] ?? '';
			$unit      = get_post_meta( $cart_product->get_id(), '_unit_label', true );
			?>
			<article class="cart-item">
				<div class="cart-item__photo">
					<a href="<?php echo esc_url( $cart_product->get_permalink() ); ?>">
						<img src="<?php echo esc_url( $image_url ); ?>" width="80" height="80" alt="<?php echo esc_attr( $cart_product->get_name() ); ?>" loading="lazy">
					</a>
				</div>
				<div class="cart-item__info">
					<p class="cart-item__name"><a href="<?php echo esc_url( $cart_product->get_permalink() ); ?>"><?php echo esc_html( $cart_product->get_name() ); ?></a></p>
					<p class="cart-item__meta"><?php echo esc_html( implode( ' · ', array_filter( [ $brand, $cart_product->get_sku() ? 'арт. ' . $cart_product->get_sku() : '' ] ) ) ); ?></p>
					<div class="cart-item__stock<?php echo $cart_product->is_in_stock() ? ' cart-item__stock--in' : ' cart-item__stock--low'; ?>">
						<span class="cart-item__dot"></span>
						<?php if ( $cart_product->is_in_stock() ) : ?>
							В наличии<?php echo $cart_product->get_stock_quantity() ? ' ' . esc_html( $cart_product->get_stock_quantity() . ' ' . ( $unit ?: 'шт.' ) ) : ''; ?>
						<?php else : ?>
							Под заказ
						<?php endif; ?>
					</div>
				</div>
				<div class="cart-item__foot">
					<div class="cart-item__qty-block">
						<div class="cart-item__qty-row">
							<div class="cart-item__qty" data-qty data-cart-autosubmit>
								<button class="cart-item__qty-btn btn-reset" type="button" data-qty-minus aria-label="Уменьшить количество">−</button>
								<input class="cart-item__qty-value" type="number" inputmode="numeric" name="cart[<?php echo esc_attr( $cart_item_key ); ?>][qty]" value="<?php echo esc_attr( $cart_item['quantity'] ); ?>" data-qty-value data-min="1" min="1" aria-label="Количество">
								<button class="cart-item__qty-btn btn-reset" type="button" data-qty-plus aria-label="Увеличить количество">+</button>
							</div>
						</div>
						<span class="cart-item__unit-price"><?php echo wp_kses_post( wc_price( $cart_product->get_price() ) ); ?><?php echo $unit ? ' / ' . esc_html( preg_replace( '/^за\s*/u', '', $unit ) ) : ''; ?></span>
					</div>
					<div class="cart-item__sum">
						<p class="cart-item__price"><?php echo wp_kses_post( wc_price( (float) $cart_product->get_price() * (int) $cart_item['quantity'] ) ); ?></p>
						<div class="cart-item__actions">
							<a class="cart-item__action-btn" href="<?php echo esc_url( wc_get_cart_remove_url( $cart_item_key ) ); ?>" aria-label="Удалить из корзины">
								<img src="<?php echo esc_url( get_theme_file_uri( 'dist/img/icon-trash.svg' ) ); ?>" width="19" height="19" alt="">
							</a>
						</div>
					</div>
				</div>
			</article>
		<?php endforeach; ?>
	</div>

	<aside class="order-summary">
		<h2 class="order-summary__title">Ваш заказ</h2>
		<div class="order-summary__row"><span>Товары, <?php echo esc_html( $cart->get_cart_contents_count() ); ?> шт.</span><span><?php echo wp_kses_post( wc_price( $cart->get_subtotal() ) ); ?></span></div>
		<?php if ( $cart->get_discount_total() > 0 ) : ?>
			<div class="order-summary__row order-summary__row--discount"><span>Скидка</span><span>−<?php echo wp_kses_post( wc_price( $cart->get_discount_total() ) ); ?></span></div>
		<?php endif; ?>
		<div class="order-summary__row"><span>Доставка</span><span>Рассчитается при оформлении</span></div>
		<div class="order-summary__total">
			<span class="order-summary__total-label">Итого</span>
			<span class="order-summary__total-value"><?php echo wp_kses_post( $cart->get_total() ); ?></span>
		</div>

		<input type="hidden" name="update_cart" value="1">
		<a class="order-summary__submit" href="<?php echo esc_url( wc_get_checkout_url() ); ?>">Оформить заказ</a>
		<a class="order-summary__submit order-summary__submit--secondary" href="<?php echo esc_url( starter_url( 'b2b' ) ); ?>#request">Запросить счёт для юрлица</a>

		<p class="order-summary__note order-summary__note--calc">Не переживайте, если не уверены в количестве товара. После оформления заявки наш менеджер поможет рассчитать необходимый объем материала и согласует итоговое количество с учётом кратности заводской упаковки.</p>

		<div class="order-summary__promo">
			<input class="order-summary__promo-input" type="text" name="coupon_code" placeholder="Промокод">
			<button class="order-summary__promo-btn btn-reset" type="submit" name="apply_coupon" value="Применить">Применить</button>
		</div>
		<?php foreach ( $cart->get_applied_coupons() as $coupon_code ) : ?>
			<p class="order-summary__note">Промокод «<?php echo esc_html( $coupon_code ); ?>» применён.
				<a href="<?php echo esc_url( wc_get_cart_remove_coupon_url( $coupon_code ) ); ?>">Убрать</a>
			</p>
		<?php endforeach; ?>
		<p class="order-summary__note">Юрлицам счёт выставляет менеджер — оплата по безналичному расчёту после согласования.</p>
	</aside>
	</form>
</div>

<?php do_action( 'woocommerce_after_cart' ); ?>
