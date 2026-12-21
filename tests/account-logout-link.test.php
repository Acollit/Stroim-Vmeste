<?php
define( 'ABSPATH', __DIR__ );

class Starter_Test_WC_Query {
	public function get_current_endpoint(): string {
		return '';
	}
}

function wp_get_current_user(): object {
	return (object) [
		'first_name'   => 'Тест',
		'last_name'    => 'Пользователь',
		'display_name' => 'Тестовый пользователь',
		'ID'           => 1,
		'user_email'   => 'test@example.com',
	];
}

function get_user_meta( int $user_id, string $key, bool $single = false ): string {
	return '';
}

function WC(): object {
	return (object) [ 'query' => new Starter_Test_WC_Query() ];
}

function wc_get_account_menu_items(): array {
	return [ 'customer-logout' => 'Выйти' ];
}

function wc_get_account_endpoint_url( string $endpoint ): string {
	return 'https://example.com/my-account/customer-logout/?_wpnonce=test-nonce';
}

function wc_get_endpoint_url( string $endpoint ): string {
	return 'https://example.com/' . $endpoint . '/';
}

function esc_url( string $url ): string {
	return htmlspecialchars( $url, ENT_QUOTES, 'UTF-8' );
}

function esc_html( string $value ): string {
	return htmlspecialchars( $value, ENT_QUOTES, 'UTF-8' );
}

function esc_attr( string $value ): string {
	return htmlspecialchars( $value, ENT_QUOTES, 'UTF-8' );
}

function starter_is_legal_account( int $user_id ): bool {
	return false;
}

ob_start();
require __DIR__ . '/../docker/theme/woocommerce/myaccount/navigation.php';
$html = ob_get_clean();

if ( false === strpos( $html, 'href="https://example.com/my-account/customer-logout/?_wpnonce=test-nonce"' ) ) {
	fwrite( STDERR, "Logout link is missing the WooCommerce nonce URL.\n" );
	exit( 1 );
}

echo "Logout link includes the WooCommerce nonce URL\n";
