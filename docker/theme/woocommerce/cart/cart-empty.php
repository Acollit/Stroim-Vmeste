<?php

defined( 'ABSPATH' ) || exit;
?>

<div class="container">
	<div class="page-title-row">
		<h1 class="page-title">Корзина</h1>
	</div>

	<?php wc_print_notices(); ?>

	<p class="cart-empty">Корзина пока пуста. <a href="<?php echo esc_url( starter_url( 'catalog' ) ); ?>">Перейти в каталог →</a></p>
</div>
