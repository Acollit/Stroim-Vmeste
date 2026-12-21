<?php

defined( 'ABSPATH' ) || exit;
?>
<input class="visually-hidden checkout-option-input" type="radio" id="payment_method_<?php echo esc_attr( $gateway->id ); ?>" name="payment_method" value="<?php echo esc_attr( $gateway->id ); ?>" <?php checked( $gateway->chosen, true ); ?> data-order_button_text="<?php echo esc_attr( $gateway->order_button_text ); ?>">
<label class="checkout-option" for="payment_method_<?php echo esc_attr( $gateway->id ); ?>">
	<span class="checkout-option__radio"></span>
	<span class="checkout-option__text">
		<span class="checkout-option__name"><?php echo wp_kses_post( $gateway->get_title() ); ?></span>
		<?php if ( $gateway->get_description() ) : ?>
			<span class="checkout-option__desc"><?php echo wp_kses_post( $gateway->get_description() ); ?></span>
		<?php endif; ?>
	</span>
</label>
<?php
if ( $gateway->has_fields() ) :
	ob_start();
	$gateway->payment_fields();
	$fields_html = trim( ob_get_clean() );

	// Многие шлюзы (в т.ч. стандартный WC_Payment_Gateway::payment_fields())
	// по умолчанию просто повторяют описание — такое дублирование в блоке
	// под радиокнопкой не нужно, описание уже показано в лейбле выше.
	$description_html = trim( wpautop( wptexturize( $gateway->get_description() ) ) );

	if ( '' !== $fields_html && $fields_html !== $description_html ) :
		?>
		<div class="payment_box payment_method_<?php echo esc_attr( $gateway->id ); ?>" <?php if ( ! $gateway->chosen ) : ?>style="display:none;"<?php endif; ?>>
			<?php echo $fields_html; // phpcs:ignore WordPress.Security.EscapeOutput -- шлюз сам отвечает за экранирование своих полей. ?>
		</div>
		<?php
	endif;
endif;
?>
