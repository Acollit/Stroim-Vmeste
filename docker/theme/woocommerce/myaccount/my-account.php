<?php

defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_before_my_account' );

$endpoint   = WC()->query->get_current_endpoint();
$menu_items = wc_get_account_menu_items();

$active_endpoint = $endpoint ?: 'edit-account';

if ( 'view-order' === $active_endpoint ) {

	global $wp;
	$order_id           = absint( $wp->query_vars['view-order'] ?? 0 );
	$order               = $order_id ? wc_get_order( $order_id ) : false;
	$title               = $menu_items['orders'] ?? 'История заказов';
	$breadcrumb_current = $order ? 'Заказ № ' . $order->get_order_number() : $title;
} else {
	$title               = $menu_items[ $active_endpoint ] ?? 'Личный кабинет';
	$breadcrumb_current = $title;
}
?>

<div class="container">
	<nav class="breadcrumbs" aria-label="Хлебные крошки">
		<a class="breadcrumbs__link" href="<?php echo esc_url( starter_url( 'home' ) ); ?>">Главная</a>
		<span class="breadcrumbs__sep">/</span>
		<a class="breadcrumbs__link" href="<?php echo esc_url( starter_url( 'account' ) ); ?>">Личный кабинет</a>
		<span class="breadcrumbs__sep">/</span>
		<span class="breadcrumbs__current"><?php echo esc_html( $breadcrumb_current ); ?></span>
	</nav>

	<div class="page-title-row">
		<h1 class="page-title"><?php echo esc_html( $title ); ?></h1>
	</div>

	<div class="account">
		<?php do_action( 'woocommerce_account_navigation' ); ?>

		<div class="account-content">
			<?php do_action( 'woocommerce_account_content' ); ?>
		</div>
	</div>
</div>

<?php do_action( 'woocommerce_after_my_account' ); ?>
