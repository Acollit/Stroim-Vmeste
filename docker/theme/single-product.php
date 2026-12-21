<?php

get_header();

global $product;
$product = wc_get_product( get_the_ID() );

if ( ! $product ) {
	get_footer();
	return;
}

starter_track_recently_viewed( $product->get_id() );

$categories  = wc_get_product_terms( $product->get_id(), 'product_cat', [ 'orderby' => 'parent' ] );
$main_cat    = $categories[0] ?? null;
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
$warehouse    = (string) get_post_meta( $product->get_id(), '_1c_warehouse', true );

$gallery_ids = array_filter( array_merge( [ $product->get_image_id() ], $product->get_gallery_image_ids() ) );

if ( ! $gallery_ids ) {
	$gallery_ids = [ 0 ];
}

$badge = null;
if ( $product->is_on_sale() ) {
	$badge = 'Акция';
} elseif ( $product->is_featured() ) {
	$badge = 'Хит продаж';
}

$related_ids = starter_get_companion_products( $product, 6 );

if ( $main_cat ) {
	add_filter( 'posts_clauses', 'starter_catalog_in_stock_first_clauses', 20, 2 );

	if ( count( $related_ids ) < 6 ) {
		$same_category_ids = wc_get_products( [
			'category' => [ $main_cat->slug ],
			'exclude'  => array_merge( [ $product->get_id() ], array_map( static fn( WC_Product $p ): int => $p->get_id(), $related_ids ) ),
			'limit'    => 6 - count( $related_ids ),
			'status'   => 'publish',
		] );

		$related_ids = array_merge( $related_ids, $same_category_ids );
	}

	remove_filter( 'posts_clauses', 'starter_catalog_in_stock_first_clauses', 20 );
}

$viewed_ids = starter_get_recently_viewed_ids( $product->get_id() );

$viewed_ids      = array_filter( $viewed_ids, static fn( int $id ): bool => ! starter_is_uncategorized_product( $id ) );
$viewed_products = $viewed_ids ? array_filter( array_map( 'wc_get_product', $viewed_ids ) ) : [];
?>

<div class="container">
	<nav class="breadcrumbs" aria-label="Хлебные крошки">
		<a class="breadcrumbs__link" href="<?php echo esc_url( starter_url( 'home' ) ); ?>">Главная</a>
		<span class="breadcrumbs__sep">/</span>
		<a class="breadcrumbs__link" href="<?php echo esc_url( starter_url( 'catalog' ) ); ?>">Каталог</a>
		<?php if ( $main_cat ) : ?>
			<span class="breadcrumbs__sep">/</span>
			<a class="breadcrumbs__link" href="<?php echo esc_url( get_term_link( $main_cat ) ); ?>"><?php echo esc_html( $main_cat->name ); ?></a>
		<?php endif; ?>
		<span class="breadcrumbs__sep">/</span>
		<span class="breadcrumbs__current"><?php echo esc_html( $product->get_name() ); ?></span>
	</nav>

	<div class="product-page">
		<div class="product-page__head">
			<h1 class="product-title"><?php echo esc_html( $product->get_name() ); ?><?php echo $brand ? ' — ' . esc_html( $collection ? $collection . ', ' . $brand : $brand ) : ''; ?></h1>
			<div class="product-meta">
				<?php if ( $product->get_sku() ) : ?><span>Артикул <?php echo esc_html( $product->get_sku() ); ?></span><?php endif; ?>
				<?php if ( $product->get_review_count() ) : ?>
					<span class="product-meta__rating">
						<span class="product-meta__stars" aria-hidden="true"><?php echo str_repeat( '★', (int) round( $product->get_average_rating() ) ); ?></span>
						<span><?php echo esc_html( $product->get_average_rating() ); ?> · <?php echo esc_html( $product->get_review_count() ); ?> <?php echo esc_html( _n( 'отзыв', 'отзывов', $product->get_review_count(), 'starter' ) ); ?></span>
					</span>
				<?php endif; ?>
				<?php if ( $collection ) : ?><span class="product-meta__series">Серия <?php echo esc_html( $collection ); ?></span><?php endif; ?>
			</div>
		</div>

		<div class="product-page__gallery">
			<div class="gallery" data-gallery>
				<?php if ( count( $gallery_ids ) > 1 ) : ?>
					<div class="gallery__thumbs">
						<?php foreach ( array_slice( $gallery_ids, 0, 5, true ) as $i => $img_id ) :
							$url = $img_id ? wp_get_attachment_image_url( $img_id, 'woocommerce_thumbnail' ) : wc_placeholder_img_src( 'woocommerce_thumbnail' );
							?>
							<button class="gallery__thumb btn-reset<?php echo 0 === $i ? ' gallery__thumb--active' : ''; ?>" type="button" data-gallery-thumb data-full="<?php echo esc_url( $url ); ?>" data-alt="<?php echo esc_attr( $product->get_name() ); ?>">
								<img src="<?php echo esc_url( $url ); ?>" width="52" height="52" alt="">
							</button>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
				<div class="gallery__main">
					<?php if ( $badge ) : ?><span class="gallery__badge"><?php echo esc_html( $badge ); ?></span><?php endif; ?>
					<?php
					$main_url = $gallery_ids[0] ? wp_get_attachment_image_url( $gallery_ids[0], 'woocommerce_single' ) : wc_placeholder_img_src( 'woocommerce_single' );
					?>
					<img class="gallery__image" data-gallery-image src="<?php echo esc_url( $main_url ); ?>" width="320" height="320" alt="<?php echo esc_attr( $product->get_name() ); ?>">
				</div>
			</div>
		</div>

		<div class="product-page__body">
			<div class="tabs" data-tabs="product" role="tablist">
				<button class="tabs__btn tabs__btn--active btn-reset" type="button" role="tab" data-tab-btn="specs">Характеристики</button>
				<button class="tabs__btn btn-reset" type="button" role="tab" data-tab-btn="description">Описание</button>
				<button class="tabs__btn btn-reset" type="button" role="tab" data-tab-btn="reviews">Отзывы<?php echo $product->get_review_count() ? ' · ' . (int) $product->get_review_count() : ''; ?></button>
				<button class="tabs__btn btn-reset" type="button" role="tab" data-tab-btn="delivery">Доставка и оплата</button>
			</div>

			<div class="tab-panel tab-panel--active" data-tabs-for="product" data-tab-panel="specs">
				<div class="specs">
					<?php if ( $product->get_sku() ) : ?>
						<div class="specs__row"><span class="specs__key">Артикул</span><span class="specs__value"><?php echo esc_html( $product->get_sku() ); ?></span></div>
					<?php endif; ?>
					<?php if ( $brand ) : ?>
						<div class="specs__row"><span class="specs__key">Производитель</span><span class="specs__value"><?php echo esc_html( $brand ); ?></span></div>
					<?php endif; ?>
					<?php if ( $collection ) : ?>
						<div class="specs__row"><span class="specs__key">Серия / коллекция</span><span class="specs__value"><?php echo esc_html( $collection ); ?></span></div>
					<?php endif; ?>
					<?php if ( $main_cat ) : ?>
						<div class="specs__row"><span class="specs__key">Категория</span><span class="specs__value"><?php echo esc_html( $main_cat->name ); ?></span></div>
					<?php endif; ?>
					<?php if ( $unit_label ) : ?>
						<div class="specs__row"><span class="specs__key">Единица</span><span class="specs__value"><?php echo esc_html( $unit_label ); ?></span></div>
					<?php endif; ?>
					<?php if ( $warehouse ) : ?>
						<div class="specs__row"><span class="specs__key">Склад</span><span class="specs__value"><?php echo esc_html( $warehouse ); ?></span></div>
					<?php endif; ?>
					<?php if ( $product->get_weight() ) : ?>
						<div class="specs__row"><span class="specs__key">Вес</span><span class="specs__value"><?php echo esc_html( $product->get_weight() ); ?> <?php echo esc_html( get_option( 'woocommerce_weight_unit' ) ); ?></span></div>
					<?php endif; ?>
					<?php if ( $product->get_length() || $product->get_width() || $product->get_height() ) : ?>
						<div class="specs__row">
							<span class="specs__key">Габариты</span>
							<span class="specs__value"><?php echo esc_html( implode( ' × ', array_filter( [ $product->get_length(), $product->get_width(), $product->get_height() ] ) ) ); ?> <?php echo esc_html( get_option( 'woocommerce_dimension_unit' ) ); ?></span>
						</div>
					<?php endif; ?>
					<?php foreach ( $product->get_attributes() as $attribute ) :
						if ( ! $attribute->get_visible() || 'pa_brand' === $attribute->get_name() ) {
							continue;
						}

						$values = $attribute->is_taxonomy()
							? wc_get_product_terms( $product->get_id(), $attribute->get_name(), [ 'fields' => 'names' ] )
							: $attribute->get_options();
						?>
						<div class="specs__row">
							<span class="specs__key"><?php echo esc_html( wc_attribute_label( $attribute->get_name() ) ); ?></span>
							<span class="specs__value"><?php echo esc_html( implode( ', ', $values ) ); ?></span>
						</div>
					<?php endforeach; ?>
				</div>
			</div>

			<div class="tab-panel" data-tabs-for="product" data-tab-panel="description">
				<div class="product-desc">
					<?php if ( $product->get_description() ) : ?>
						<div class="product-desc__text"><?php echo wp_kses_post( wpautop( $product->get_description() ) ); ?></div>
					<?php elseif ( $product->get_short_description() ) : ?>
						<div class="product-desc__text"><?php echo wp_kses_post( wpautop( $product->get_short_description() ) ); ?></div>
					<?php else : ?>
						<p class="product-desc__text">Подробное описание пока не добавлено — уточните детали у менеджера по телефону <a href="tel:+79856741253">8 985 674-12-53</a>.</p>
					<?php endif; ?>
				</div>
			</div>

			<div class="tab-panel" data-tabs-for="product" data-tab-panel="reviews">
				<?php comments_template(); ?>
			</div>

			<div class="tab-panel" data-tabs-for="product" data-tab-panel="delivery">
				<div class="tab-delivery">
					<div class="tab-delivery__stock">
						<i class="tab-delivery__stock-dot" aria-hidden="true"></i>
						<p class="tab-delivery__stock-text">
							<?php if ( $product->is_in_stock() ) : ?>
								<?php echo $product->get_stock_quantity() ? esc_html( $product->get_stock_quantity() . ' ' . $unit_display ) . ' на складе. ' : 'В наличии на складе. '; ?>Заказ до 16:00 — можно забрать сегодня.
							<?php else : ?>
								Под заказ — уточните срок поставки у менеджера.
							<?php endif; ?>
						</p>
					</div>

					<div class="tab-delivery__methods">
						<div class="tab-delivery__method">
							<div class="tab-delivery__method-head">
								<h3 class="tab-delivery__method-title">Самовывоз</h3>
								<span class="tab-delivery__method-price">Бесплатно</span>
							</div>
							<p class="tab-delivery__method-desc">Склад и время выдачи подтвердит менеджер при согласовании заказа.</p>
						</div>
						<div class="tab-delivery__method">
							<div class="tab-delivery__method-head">
								<h3 class="tab-delivery__method-title">Доставка по городу Иваново</h3>
								<span class="tab-delivery__method-price tab-delivery__method-price--paid">от 1000 ₽</span>
							</div>
							<?php if ( $product->is_in_stock() ) : ?>
								<p class="tab-delivery__method-desc">Завтра. Подъём на этаж — по договорённости с менеджером.</p>
							<?php else : ?>
								<p class="tab-delivery__method-desc">
									Товар под заказ — срок доставки зависит от поставки.
									<button class="tab-delivery__clarify-link btn-reset" type="button" data-modal-open="delivery-terms-modal">Уточнить сроки доставки</button>
								</p>
							<?php endif; ?>
						</div>
					</div>

					<div class="tab-delivery__payment">
						<div class="tab-delivery__payment-col">
							<h3 class="tab-delivery__payment-title">Как оплатить</h3>
							<div class="tab-delivery__payment-list">
								<p class="tab-delivery__payment-item">Система быстрых платежей</p>
								<p class="tab-delivery__payment-item">Наличными или картой при получении</p>
								<p class="tab-delivery__payment-item">Юрлицам — счёт и безналичный расчёт</p>
							</div>
						</div>
						<div class="tab-delivery__payment-col tab-delivery__payment-col--dark">
							<h3 class="tab-delivery__payment-title">Гарантия и возврат</h3>
							<div class="tab-delivery__payment-list">
								<p class="tab-delivery__payment-item">Возврат 14 дней в неповреждённой упаковке</p>
								<p class="tab-delivery__payment-item">Обмен при заводском браке — за наш счёт</p>
								<p class="tab-delivery__payment-item">Сертификаты — по запросу у менеджера</p>
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>

		<div class="product-page__buy">
			<div class="buy-box" data-product-id="<?php echo esc_attr( $product->get_id() ); ?>">
				<?php if ( ! starter_product_has_positive_price( $product ) ) : ?>
					<div class="buy-box__section">
						<p class="buy-box__price-note">Цена временно не указана. Заказ этого товара недоступен.</p>
					</div>
				<?php else : ?>
				<?php if ( $product->is_type( 'variable' ) ) : ?>
					<div class="buy-box__section buy-box__section--variable">
						<?php woocommerce_template_single_add_to_cart(); ?>

						<div class="buy-box__extra-row">
							<button class="buy-box__buy-now btn btn--outline-dark" type="button" data-buy-now data-product-id="<?php echo esc_attr( $product->get_id() ); ?>">Купить в 1 клик</button>
							<button class="buy-box__fav btn-reset" type="button" aria-label="В избранное">
								<img src="<?php echo esc_url( get_theme_file_uri( 'dist/img/icon-heart-outline.svg' ) ); ?>" width="19" height="19" alt="">
							</button>
						</div>
					</div>
				<?php else : ?>
					<div class="buy-box__section">
						<div class="buy-box__price-row">
							<p class="buy-box__price"><?php echo wp_kses_post( wc_price( $product->get_price() ) ); ?></p>
							<?php if ( $product->is_on_sale() && $product->get_regular_price() ) :
								$discount = round( ( 1 - (float) $product->get_price() / (float) $product->get_regular_price() ) * 100 );
								?>
								<s class="buy-box__price-old"><?php echo wp_kses_post( wc_price( $product->get_regular_price() ) ); ?></s>
								<span class="buy-box__discount">−<?php echo (int) $discount; ?>%</span>
							<?php endif; ?>
						</div>
					</div>

					<div class="buy-box__section">
						<p class="buy-box__stock">
							<i class="buy-box__dot" aria-hidden="true"></i>
							<?php if ( $product->is_in_stock() ) : ?>
								В наличии<?php echo $product->get_stock_quantity() ? ' ' . esc_html( $product->get_stock_quantity() . ' ' . $unit_display ) : ' · ' . esc_html( $unit_display ); ?>
							<?php else : ?>
								Под заказ
							<?php endif; ?>
						</p>

						<?php if ( $warehouse ) : ?>
							<p class="buy-box__warehouse">Склад: <?php echo esc_html( $warehouse ); ?></p>
						<?php endif; ?>

						<div class="buy-box__buy-row">
							<div class="buy-box__qty" data-qty>
								<button class="buy-box__qty-btn btn-reset" type="button" data-qty-minus aria-label="Уменьшить количество">−</button>
								<input class="buy-box__qty-value" type="number" inputmode="numeric" value="1" min="1" data-qty-value data-min="1" aria-label="Количество">
								<button class="buy-box__qty-btn btn-reset" type="button" data-qty-plus aria-label="Увеличить количество">+</button>
							</div>
							<a
								href="<?php echo esc_url( $product->add_to_cart_url() ); ?>"
								data-quantity="1"
								data-product_id="<?php echo esc_attr( $product->get_id() ); ?>"
								data-product_sku="<?php echo esc_attr( $product->get_sku() ); ?>"
								class="buy-box__cart-btn btn btn--red ajax_add_to_cart add_to_cart_button"
								rel="nofollow"
							>В корзину</a>
						</div>

						<div class="buy-box__extra-row">
							<button class="buy-box__buy-now btn btn--outline-dark" type="button" data-buy-now data-product-id="<?php echo esc_attr( $product->get_id() ); ?>">Купить в 1 клик</button>
							<button class="buy-box__fav btn-reset" type="button" aria-label="В избранное">
								<img src="<?php echo esc_url( get_theme_file_uri( 'dist/img/icon-heart-outline.svg' ) ); ?>" width="19" height="19" alt="">
							</button>
						</div>
					</div>
				<?php endif; ?>

				<div class="buy-box__section">
					<div class="buy-box__delivery-item">
						<img class="buy-box__delivery-icon" src="<?php echo esc_url( get_theme_file_uri( 'dist/img/icon-truck.svg' ) ); ?>" width="20" height="20" alt="">
						<p class="buy-box__delivery-text">Доставка по городу Иваново — завтра</p>
					</div>
					<div class="buy-box__delivery-item">
						<img class="buy-box__delivery-icon" src="<?php echo esc_url( get_theme_file_uri( 'dist/img/icon-pickup.svg' ) ); ?>" width="20" height="20" alt="">
						<p class="buy-box__delivery-text"><?php echo $product->is_in_stock() ? 'Самовывоз в день заказа' : 'Самовывоз после поступления на склад'; ?></p>
					</div>
				</div>
				<?php endif; ?>

				<div class="buy-box__section buy-box__calc">
					<p class="buy-box__calc-title">Не знаете, сколько материала вам потребуется?</p>
					<p class="buy-box__calc-text">Оставьте заявку, и наш менеджер поможет рассчитать необходимое количество с учетом размеров и особенностей вашего объекта.</p>
					<a class="buy-box__calc-link" href="<?php echo esc_url( starter_url( 'b2b' ) ); ?>#request">Оставить заявку на расчёт</a>
				</div>

				<div class="buy-box__section">
					<span class="buy-box__b2b-badge">Юрлицам</span>
					<p class="buy-box__b2b-text">Работаете по договору? Оставьте заявку — посчитаем цену и выставим счёт.</p>
					<a class="buy-box__b2b-link" href="<?php echo esc_url( starter_url( 'b2b' ) ); ?>#request">Заказать как юридическое лицо</a>
				</div>
			</div>
		</div>
	</div>

	<?php if ( $related_ids ) : ?>
		<section class="section section--tight" id="similar">
			<div class="section__head">
				<i class="brick-tick" aria-hidden="true"></i>
				<h2 class="section__title">Похожие товары</h2>
				<i class="section__rule" aria-hidden="true"></i>
				<?php if ( $main_cat ) : ?>
					<a class="section__more" href="<?php echo esc_url( get_term_link( $main_cat ) ); ?>"><span class="section__more-full">Весь раздел «<?php echo esc_html( $main_cat->name ); ?>»</span><span class="section__more-short">Все</span> →</a>
				<?php endif; ?>
			</div>

			<div class="products">
				<?php foreach ( $related_ids as $related ) : ?>
					<?php get_template_part( 'template-parts/product-card', null, [ 'product' => $related ] ); ?>
				<?php endforeach; ?>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( $viewed_products ) : ?>
		<section class="section section--tight" id="viewed">
			<div class="section__head">
				<i class="brick-tick" aria-hidden="true"></i>
				<h2 class="section__title">Вы смотрели</h2>
				<i class="section__rule" aria-hidden="true"></i>
			</div>

			<div class="products">
				<?php foreach ( $viewed_products as $viewed ) : ?>
					<?php get_template_part( 'template-parts/product-card', null, [ 'product' => $viewed ] ); ?>
				<?php endforeach; ?>
			</div>
		</section>
	<?php endif; ?>
</div>

<?php get_footer(); ?>
