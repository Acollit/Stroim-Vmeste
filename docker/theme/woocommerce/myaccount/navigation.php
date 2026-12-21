<?php

defined( 'ABSPATH' ) || exit;

$user    = wp_get_current_user();
$initials = mb_strtoupper( mb_substr( $user->first_name ?: $user->display_name, 0, 1 ) . mb_substr( $user->last_name, 0, 1 ) );

$starter_is_legal          = starter_is_legal_account( $user->ID );
$starter_account_status    = get_user_meta( $user->ID, '_starter_account_status', true ) ?: 'awaiting-review';
$starter_account_type_label = $starter_is_legal ? 'Юридическое лицо' : 'Физическое лицо';
$starter_account_badge_modifier = 'account-menu__type-badge--individual';

if ( $starter_is_legal ) {
	if ( 'active' === $starter_account_status ) {
		$starter_account_badge_modifier = 'account-menu__type-badge--legal';
	} elseif ( 'rejected' === $starter_account_status ) {
		$starter_account_badge_modifier = 'account-menu__type-badge--rejected';
		$starter_account_type_label     = 'Юрлицо — отклонено';
	} else {
		$starter_account_badge_modifier = 'account-menu__type-badge--pending';
		$starter_account_type_label     = 'Юрлицо — на проверке';
	}
}
?>
<aside class="account-menu">
	<div class="account-menu__profile">
		<div class="account-menu__avatar"><?php echo esc_html( trim( $initials ) ?: 'U' ); ?></div>
		<p class="account-menu__name"><?php echo esc_html( trim( $user->first_name . ' ' . $user->last_name ) ?: $user->display_name ); ?></p>
		<p class="account-menu__contact"><?php echo esc_html( implode( ' · ', array_filter( [ get_user_meta( $user->ID, 'billing_phone', true ), $user->user_email ] ) ) ); ?></p>
		<span class="account-menu__type-badge <?php echo esc_attr( $starter_account_badge_modifier ); ?>"><?php echo esc_html( $starter_account_type_label ); ?></span>
	</div>
	<nav class="account-menu__list">
		<?php

		$starter_current_endpoint = WC()->query->get_current_endpoint() ?: 'edit-account';

		if ( 'view-order' === $starter_current_endpoint ) {
			$starter_current_endpoint = 'orders';
		}

		foreach ( wc_get_account_menu_items() as $endpoint => $label ) :
			$is_active = $endpoint === $starter_current_endpoint;
			$item_url  = 'customer-logout' === $endpoint
				? wc_get_account_endpoint_url( $endpoint )
				: wc_get_endpoint_url( $endpoint );
			?>
			<a class="account-menu__item<?php echo $is_active ? ' account-menu__item--active' : ''; ?>" href="<?php echo esc_url( $item_url ); ?>">
				<?php echo esc_html( $label ); ?>
				<?php if ( $is_active ) : ?><span class="account-menu__item-mark"></span><?php endif; ?>
			</a>
		<?php endforeach; ?>
	</nav>
</aside>
