<?php

defined( 'ABSPATH' ) || exit;

global $product;

$variations_json = wp_json_encode( $available_variations );
$variations_attr = function_exists( 'wc_esc_json' ) ? wc_esc_json( $variations_json ) : _wp_specialchars( $variations_json, ENT_QUOTES, 'UTF-8', true );

do_action( 'woocommerce_before_add_to_cart_form' ); ?>

<form class="variations_form buy-box__variations-form" action="<?php echo esc_url( apply_filters( 'woocommerce_add_to_cart_form_action', $product->get_permalink() ) ); ?>" method="post" enctype="multipart/form-data" data-product_id="<?php echo absint( $product->get_id() ); ?>" data-product_variations="<?php echo $variations_attr; ?>">
	<?php do_action( 'woocommerce_before_variations_form' ); ?>

	<?php if ( empty( $available_variations ) && false !== $available_variations ) : ?>
		<p class="stock out-of-stock"><?php echo esc_html( apply_filters( 'woocommerce_out_of_stock_message', __( 'This product is currently out of stock and unavailable.', 'woocommerce' ) ) ); ?></p>
	<?php else : ?>
		<?php foreach ( $attributes as $attribute_name => $options ) :
			$attribute_label = wc_attribute_label( $attribute_name );
			$is_color        = 'pa_color' === $attribute_name;
			$is_size         = 'pa_size' === $attribute_name;
			$select_name     = 'attribute_' . sanitize_title( $attribute_name );
			$default_value   = $product->get_variation_default_attribute( $attribute_name );
			$selected_term   = $default_value ? get_term_by( 'slug', $default_value, $attribute_name ) : null;
			?>
			<div class="variations" data-swatch-group data-swatch-for="<?php echo esc_attr( $select_name ); ?>">
				<p class="buy-box__label"><?php echo esc_html( $attribute_label ); ?><?php if ( $is_color ) : ?><span data-swatch-value-label><?php echo $selected_term ? ' · ' . esc_html( $selected_term->name ) : ''; ?></span><?php endif; ?></p>

				<div class="visually-hidden">
					<?php
					wc_dropdown_variation_attribute_options( [
						'options'   => $options,
						'attribute' => $attribute_name,
						'product'   => $product,
					] );
					?>
				</div>

				<?php if ( $is_color ) : ?>
					<div class="buy-box__colors" data-swatch-options>
						<?php foreach ( $options as $option_slug ) :
							$term = get_term_by( 'slug', $option_slug, $attribute_name );
							if ( ! $term ) {
								continue;
							}
							?>
							<label class="buy-box__color" style="--swatch: <?php echo esc_attr( starter_get_swatch_color( $term->term_id ) ); ?>">
								<input class="buy-box__color-input" type="radio" name="swatch_<?php echo esc_attr( $select_name ); ?>" data-swatch-radio data-swatch-value="<?php echo esc_attr( $option_slug ); ?>" <?php checked( $selected_term && $selected_term->slug === $option_slug ); ?> aria-label="<?php echo esc_attr( $term->name ); ?>">
								<span class="buy-box__color-ring" aria-hidden="true"></span>
							</label>
						<?php endforeach; ?>
					</div>
				<?php elseif ( $is_size ) : ?>
					<div class="buy-box__sizes" data-swatch-options>
						<?php foreach ( $options as $option_slug ) :
							$term = get_term_by( 'slug', $option_slug, $attribute_name );
							if ( ! $term ) {
								continue;
							}
							$input_id = 'swatch_' . $select_name . '_' . $option_slug;
							?>
							<input class="buy-box__size-input" type="radio" name="swatch_<?php echo esc_attr( $select_name ); ?>" id="<?php echo esc_attr( $input_id ); ?>" data-swatch-radio data-swatch-value="<?php echo esc_attr( $option_slug ); ?>" <?php checked( $selected_term && $selected_term->slug === $option_slug ); ?>>
							<label class="buy-box__size" for="<?php echo esc_attr( $input_id ); ?>"><?php echo esc_html( $term->name ); ?></label>
						<?php endforeach; ?>
					</div>
				<?php else : ?>
					<?php

					wc_dropdown_variation_attribute_options( [
						'options'   => $options,
						'attribute' => $attribute_name,
						'product'   => $product,
						'class'     => 'buy-box__variation-select',
					] );
					?>
				<?php endif; ?>
			</div>
		<?php endforeach; ?>

		<div class="reset_variations_alert screen-reader-text" role="alert" aria-live="polite" aria-relevant="all"></div>

		<template class="wc-product-gallery-default-template"><?php echo wc_get_product_gallery_html( $product ); ?></template>
		<?php do_action( 'woocommerce_after_variations_table' ); ?>

		<div class="single_variation_wrap">
			<?php
			do_action( 'woocommerce_before_single_variation' );
			do_action( 'woocommerce_single_variation' );
			do_action( 'woocommerce_after_single_variation' );
			?>
		</div>
	<?php endif; ?>

	<?php do_action( 'woocommerce_after_variations_form' ); ?>
</form>

<?php
do_action( 'woocommerce_after_add_to_cart_form' );
