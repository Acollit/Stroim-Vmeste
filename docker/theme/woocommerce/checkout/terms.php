<?php

defined( 'ABSPATH' ) || exit;

if ( ! ( apply_filters( 'woocommerce_checkout_show_terms', true ) && function_exists( 'wc_terms_and_conditions_checkbox_enabled' ) && wc_terms_and_conditions_checkbox_enabled() ) ) {
	return;
}

do_action( 'woocommerce_checkout_before_terms_and_conditions' );
?>

<div class="order-summary__agreement">
	<input class="order-summary__agreement-input" type="checkbox" id="terms" name="terms" <?php checked( apply_filters( 'woocommerce_terms_is_checked_default', isset( $_POST['terms'] ) ), true ); ?>>
	<label class="order-summary__agreement-box" for="terms"></label>
	<label class="order-summary__agreement-text" for="terms">Согласен с политикой конфиденциальности и обработкой персональных данных</label>
	<input type="hidden" name="terms-field" value="1">
</div>

<?php do_action( 'woocommerce_checkout_after_terms_and_conditions' ); ?>
