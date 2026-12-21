<?php

defined( 'ABSPATH' ) || exit;

$formatted_destination   = isset( $formatted_destination ) ? $formatted_destination : WC()->countries->get_formatted_address( $package['destination'], ', ' );
$has_calculated_shipping = ! empty( $has_calculated_shipping );
?>

<?php if ( ! empty( $available_methods ) && is_array( $available_methods ) ) : ?>
	<div class="checkout-step__options">
		<?php foreach ( $available_methods as $method ) :
			$input_id = 'shipping_method_' . $index . '_' . sanitize_title( $method->id );

			$needs_map = false !== mb_stripos( wp_strip_all_tags( $method->get_label() ), mb_convert_case( 'ДОСТАВКА ПО ГОРОДУ', MB_CASE_LOWER, 'UTF-8' ) );

			if ( $method->get_cost() > 0 ) {

				$cost = $needs_map ? 'от ' . wc_price( $method->get_cost() ) : wc_price( $method->get_cost() );
			} elseif ( 'flat_rate' === $method->get_method_id() ) {
				$cost = 'Уточняется';
			} else {
				$cost = 'Бесплатно';
			}
			?>
			<?php if ( count( $available_methods ) > 1 ) : ?>
				<input type="radio" class="visually-hidden checkout-option-input" name="shipping_method[<?php echo esc_attr( $index ); ?>]" data-index="<?php echo esc_attr( $index ); ?>" id="<?php echo esc_attr( $input_id ); ?>" value="<?php echo esc_attr( $method->id ); ?>" <?php checked( $method->id, $chosen_method ); ?>>
			<?php else : ?>
				<input type="hidden" name="shipping_method[<?php echo esc_attr( $index ); ?>]" data-index="<?php echo esc_attr( $index ); ?>" id="<?php echo esc_attr( $input_id ); ?>" value="<?php echo esc_attr( $method->id ); ?>">
			<?php endif; ?>
			<label class="checkout-option" for="<?php echo esc_attr( $input_id ); ?>" <?php echo $needs_map ? 'data-shipping-map="1"' : ''; ?>>
				<span class="checkout-option__radio"></span>
				<span class="checkout-option__text">
					<span class="checkout-option__name"><?php echo wp_kses_post( $method->get_label() ); ?></span>
					<span class="checkout-option__desc"><?php echo wp_kses_post( $cost ); ?></span>
				</span>
			</label>
			<?php do_action( 'woocommerce_after_shipping_rate', $method, $index ); ?>
		<?php endforeach; ?>
	</div>
<?php elseif ( ! $has_calculated_shipping || ! $formatted_destination ) : ?>
	<p class="checkout-step__hint"><?php echo wp_kses_post( apply_filters( 'woocommerce_shipping_may_be_available_html', __( 'Enter your address to view shipping options.', 'woocommerce' ) ) ); ?></p>
<?php else : ?>
	<p class="checkout-step__hint"><?php esc_html_e( 'There are no shipping options available. Please ensure that your address has been entered correctly, or contact us if you need any help.', 'woocommerce' ); ?></p>
<?php endif; ?>
