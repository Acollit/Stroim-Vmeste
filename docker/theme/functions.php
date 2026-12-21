<?php

require_once __DIR__ . '/inc/assets.php';
require_once __DIR__ . '/inc/urls.php';
require_once __DIR__ . '/inc/helpers.php';
require_once __DIR__ . '/inc/product-pricing.php';
require_once __DIR__ . '/inc/callback-form.php';
require_once __DIR__ . '/inc/b2b-form.php';
require_once __DIR__ . '/inc/cart-fragments.php';
require_once __DIR__ . '/inc/recently-viewed.php';
require_once __DIR__ . '/inc/leads.php';
require_once __DIR__ . '/inc/account-registration.php';
require_once __DIR__ . '/inc/legal-account-review.php';
require_once __DIR__ . '/inc/account-endpoints.php';
require_once __DIR__ . '/inc/checkout.php';
require_once __DIR__ . '/inc/city-delivery.php';
require_once __DIR__ . '/inc/payment-gateways.php';
require_once __DIR__ . '/inc/catalog-ajax.php';
require_once __DIR__ . '/inc/product-color-swatches.php';
require_once __DIR__ . '/inc/category-tag-tiles.php';
require_once __DIR__ . '/inc/front-page-content.php';
require_once __DIR__ . '/inc/admin-guide.php';
require_once __DIR__ . '/inc/buy-now.php';
require_once __DIR__ . '/inc/reading-time.php';
require_once __DIR__ . '/inc/exchange-1c-log.php';
require_once __DIR__ . '/inc/exchange-1c-settings.php';
require_once __DIR__ . '/inc/exchange-1c.php';
require_once __DIR__ . '/inc/smtp-mail.php';
require_once __DIR__ . '/inc/crm-leads.php';
require_once __DIR__ . '/inc/order-lead.php';
require_once __DIR__ . '/inc/mail-diagnostics.php';
require_once __DIR__ . '/inc/seo.php';
require_once __DIR__ . '/inc/hide-uncategorized-products.php';
require_once __DIR__ . '/inc/companion-products.php';
require_once __DIR__ . '/inc/edi-debug-log.php';
require_once __DIR__ . '/inc/block-article-products.php';

add_action( 'after_setup_theme', function (): void {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'custom-logo' );
	add_theme_support( 'html5', [ 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption' ] );
	add_theme_support( 'woocommerce' );
	add_theme_support( 'wc-product-gallery-zoom' );
	add_theme_support( 'wc-product-gallery-lightbox' );
	add_theme_support( 'wc-product-gallery-slider' );

	register_nav_menus( [
		'primary' => __( 'Меню шапки', 'starter' ),
		'footer'  => __( 'Меню в подвале', 'starter' ),
	] );
} );

add_action( 'after_switch_theme', function (): void {
	flush_rewrite_rules();
} );

define( 'STARTER_REWRITE_FLUSH_VERSION', 3 );
define( 'STARTER_CATEGORY_BASE', 'catalog' );

defined( 'STARTER_YANDEX_MAPS_API_KEY' ) || define( 'STARTER_YANDEX_MAPS_API_KEY', (string) getenv( 'YANDEX_MAPS_API_KEY' ) );

add_action( 'init', function (): void {
	$permalinks = get_option( 'woocommerce_permalinks', [] );

	if ( ( $permalinks['category_base'] ?? '' ) !== STARTER_CATEGORY_BASE ) {
		$permalinks['category_base'] = STARTER_CATEGORY_BASE;
		update_option( 'woocommerce_permalinks', $permalinks );
	}
}, 0 );

add_action( 'init', function (): void {
	if ( (int) get_option( 'starter_rewrite_flush_version' ) === STARTER_REWRITE_FLUSH_VERSION ) {
		return;
	}

	flush_rewrite_rules();
	update_option( 'starter_rewrite_flush_version', STARTER_REWRITE_FLUSH_VERSION );
}, 999 );

add_filter( 'term_link', function ( string $termlink, WP_Term $term, string $taxonomy ): string {
	if ( 'product_cat' !== $taxonomy ) {
		return $termlink;
	}

	return (string) preg_replace( '#(?<!:)/{2,}#', '/', $termlink );
}, 10, 3 );

if ( ! is_admin() && ! defined( 'WP_CLI' ) ) {
	ini_set( 'display_errors', '0' );
}

remove_action( 'woocommerce_before_main_content', 'woocommerce_output_content_wrapper', 10 );
remove_action( 'woocommerce_after_main_content', 'woocommerce_output_content_wrapper_end', 10 );

add_filter( 'woocommerce_notice_types', function ( array $notice_types ): array {
	return array_diff( $notice_types, [ 'success', 'notice' ] );
} );

add_action( 'pre_get_posts', function ( WP_Query $query ): void {
	if ( ! is_admin() && $query->is_main_query() && $query->is_search() ) {
		$query->set( 'post_type', 'product' );
		$query->set( 'starter_search_sku', $query->get( 's' ) );

		$query->set( 'posts_per_page', 24 );
	}
} );

add_action( 'pre_get_posts', function ( WP_Query $query ): void {
	if ( is_admin() || ! $query->is_main_query() || ! $query->is_home() ) {
		return;
	}

	$topic = isset( $_GET['topic'] ) && is_string( $_GET['topic'] ) ? sanitize_title( wp_unslash( $_GET['topic'] ) ) : '';
	if ( ! $topic ) {
		return;
	}

	$category = get_term_by( 'slug', $topic, 'category' );
	if ( $category instanceof WP_Term ) {
		$query->set( 'cat', (int) $category->term_id );
	}
} );

add_filter( 'body_class', function ( array $classes ): array {
	return array_diff( $classes, [ 'search' ] );
} );

add_filter( 'posts_join', function ( string $join, WP_Query $query ): string {
	global $wpdb;

	if ( $query->get( 'starter_search_sku' ) ) {
		$join .= " LEFT JOIN {$wpdb->postmeta} AS starter_sku ON ( {$wpdb->posts}.ID = starter_sku.post_id AND starter_sku.meta_key = '_sku' ) ";
	}

	return $join;
}, 10, 2 );

add_filter( 'posts_search', function ( string $search, WP_Query $query ): string {
	global $wpdb;

	$term = $query->get( 'starter_search_sku' );

	if ( ! $term || ! $search ) {
		return $search;
	}

	$like = '%' . $wpdb->esc_like( $term ) . '%';

	return preg_replace(
		'/^\s*AND\s*\(/i',
		$wpdb->prepare( ' AND ( starter_sku.meta_value LIKE %s OR ', $like ),
		$search,
		1
	);
}, 10, 2 );

add_filter( 'posts_distinct', function ( string $distinct, WP_Query $query ): string {
	return $query->get( 'starter_search_sku' ) ? 'DISTINCT' : $distinct;
}, 10, 2 );

add_action( 'pre_get_posts', function ( WP_Query $query ): void {
	if ( is_admin() ) {
		return;
	}

	$post_type = $query->get( 'post_type' );

	if ( 'product' !== $post_type && ! ( is_array( $post_type ) && in_array( 'product', $post_type, true ) ) ) {
		return;
	}

	$default_cat_id = function_exists( 'wc_get_default_product_cat' ) ? wc_get_default_product_cat() : (int) get_option( 'default_product_cat' );

	$tax_query   = (array) $query->get( 'tax_query' );
	$tax_query[] = [
		'taxonomy' => 'product_cat',
		'operator' => 'EXISTS',
	];

	if ( $default_cat_id ) {
		$tax_query[] = [
			'taxonomy' => 'product_cat',
			'field'    => 'term_id',
			'terms'    => [ $default_cat_id ],
			'operator' => 'NOT IN',
		];
	}

	$query->set( 'tax_query', $tax_query );
}, 20 );

function starter_get_user_payload( WP_User $user ): array {
	$display_name = $user->display_name ?: trim( implode( ' ', array_filter( [ $user->first_name, $user->last_name ], 'strlen' ) ) );

	return [
		'id'         => (int) $user->ID,
		'type'       => get_user_meta( $user->ID, '_starter_account_type', true ) ?: 'individual',
		'name'       => $display_name ?: $user->user_login,
		'email'      => $user->user_email,
		'user_login' => $user->user_login,
		'first_name' => $user->first_name,
		'last_name'  => $user->last_name,
		'phone'      => get_user_meta( $user->ID, 'billing_phone', true ) ?: '',
		'birthday'   => get_user_meta( $user->ID, 'starter_birthday', true ) ?: '',
		'company'    => get_user_meta( $user->ID, '_starter_company', true ) ?: null,
		'legalName'  => get_user_meta( $user->ID, '_starter_inn', true ) ?: '',
		'status'     => get_user_meta( $user->ID, '_starter_account_status', true ) ?: 'active',
	];
}

function starter_normalize_phone( string $phone ): string {
	return preg_replace( '/\D+/', '', $phone ) ?: '';
}

function starter_find_user_by_login( string $login ): ?WP_User {
	$user = is_email( $login ) ? get_user_by( 'email', $login ) : get_user_by( 'login', $login );

	if ( $user instanceof WP_User ) {
		return $user;
	}

	$phone = starter_normalize_phone( $login );
	if ( ! $phone ) {
		return null;
	}

	$users = get_users( [
		'meta_key' => 'billing_phone',
		'number'   => 1000,
		'fields'   => 'all',
	] );

	foreach ( $users as $candidate ) {
		if ( starter_normalize_phone( (string) get_user_meta( $candidate->ID, 'billing_phone', true ) ) === $phone ) {
			return $candidate;
		}
	}

	return null;
}

function starter_rest_logged_in_permission() {
	if ( ! is_user_logged_in() ) {
		return new WP_Error( 'starter_not_logged_in', 'Пользователь не авторизован.', array( 'status' => 401 ) );
	}

	return true;
}

function starter_rest_same_origin_login_permission( WP_REST_Request $request ) {
	$origin = trim( (string) $request->get_header( 'origin' ) );

	if ( ! $origin ) {
		$referer       = trim( (string) $request->get_header( 'referer' ) );
		$referer_parts = $referer ? wp_parse_url( $referer ) : false;

		if ( is_array( $referer_parts ) && isset( $referer_parts['scheme'], $referer_parts['host'] ) ) {
			$origin = $referer_parts['scheme'] . '://' . $referer_parts['host'];
			if ( isset( $referer_parts['port'] ) ) {
				$origin .= ':' . $referer_parts['port'];
			}
		}
	}

	$expected = wp_parse_url( home_url( '/' ) );
	$actual   = wp_parse_url( $origin );

	if (
		! is_array( $expected ) ||
		! is_array( $actual ) ||
		empty( $expected['scheme'] ) ||
		empty( $expected['host'] ) ||
		empty( $actual['scheme'] ) ||
		empty( $actual['host'] )
	) {
		return new WP_Error( 'starter_invalid_origin', 'Недопустимый источник запроса.', array( 'status' => 403 ) );
	}

	$expected_scheme = strtolower( $expected['scheme'] );
	$actual_scheme   = strtolower( $actual['scheme'] );
	$expected_port   = $expected['port'] ?? ( 'https' === $expected_scheme ? 443 : 80 );
	$actual_port     = $actual['port'] ?? ( 'https' === $actual_scheme ? 443 : 80 );

	if (
		! in_array( $actual_scheme, array( 'http', 'https' ), true ) ||
		$expected_scheme !== $actual_scheme ||
		strtolower( $expected['host'] ) !== strtolower( $actual['host'] ) ||
		(int) $expected_port !== (int) $actual_port ||
		isset( $actual['path'] ) ||
		isset( $actual['query'] ) ||
		isset( $actual['fragment'] ) ||
		isset( $actual['user'] ) ||
		isset( $actual['pass'] )
	) {
		return new WP_Error( 'starter_invalid_origin', 'Недопустимый источник запроса.', array( 'status' => 403 ) );
	}

	return true;
}

add_action( 'rest_api_init', function (): void {
	register_rest_route( 'starter/v1', '/login', [
		'methods'             => WP_REST_Server::CREATABLE,
		'permission_callback' => 'starter_rest_same_origin_login_permission',
		'callback'            => function ( WP_REST_Request $request ) {
			$username = trim( (string) $request->get_param( 'username' ) );
			$password = (string) $request->get_param( 'password' );

			if ( ! $username || ! $password ) {
				return new WP_Error( 'starter_invalid_credentials', 'Введите логин и пароль.', array( 'status' => 400 ) );
			}

			$account = starter_find_user_by_login( $username );
			if ( ! $account ) {
				return new WP_Error( 'starter_invalid_credentials', 'Неверный логин или пароль.', array( 'status' => 401 ) );
			}

			$credentials = [
				'user_login'    => $account->user_login,
				'user_password' => $password,
				'remember'      => (bool) $request->get_param( 'remember' ),
			];

			$user = wp_signon( $credentials, is_ssl() );

			if ( is_wp_error( $user ) ) {
				return new WP_Error( 'starter_invalid_credentials', 'Неверный логин или пароль.', array( 'status' => 401 ) );
			}

			wp_set_current_user( $user->ID );

			return rest_ensure_response( [
				'success' => true,
				'user'    => starter_get_user_payload( $user ),
			] );
		},
	] );

	register_rest_route( 'starter/v1', '/register', [
		'methods'             => WP_REST_Server::CREATABLE,
		'permission_callback' => '__return_true',
		'callback'            => function ( WP_REST_Request $request ) {
			$name       = sanitize_text_field( (string) $request->get_param( 'name' ) );
			$phone      = sanitize_text_field( (string) $request->get_param( 'phone' ) );
			$email      = sanitize_email( (string) $request->get_param( 'email' ) );
			$password   = (string) $request->get_param( 'password' );
			$type       = 'legal' === $request->get_param( 'type' ) ? 'legal' : 'individual';
			$company    = sanitize_text_field( (string) $request->get_param( 'company' ) );
			$inn        = preg_replace( '/\D+/', '', (string) $request->get_param( 'inn' ) );
			$phone_key  = starter_normalize_phone( $phone );

			if ( ! $name || ! $phone_key || strlen( $phone_key ) < 10 || strlen( $phone_key ) > 15 || strlen( $password ) < 8 || ! $request->get_param( 'agreement' ) ) {
				return new WP_Error( 'starter_invalid_registration', 'Проверьте обязательные поля, номер телефона и согласие на обработку данных.', array( 'status' => 400 ) );
			}

			if ( $email && ! is_email( $email ) ) {
				return new WP_Error( 'starter_invalid_email', 'Укажите корректный адрес электронной почты.', array( 'status' => 400 ) );
			}

			if ( 'legal' === $type && ( ! $email || ! $company || ! $inn ) ) {
				return new WP_Error( 'starter_invalid_company', 'Для регистрации организации заполните название, ИНН и email.', array( 'status' => 400 ) );
			}

			if ( get_user_by( 'email', $email ) && $email ) {
				return new WP_Error( 'starter_email_exists', 'Пользователь с таким email уже зарегистрирован.', array( 'status' => 409 ) );
			}

			if ( starter_find_user_by_login( $phone ) ) {
				return new WP_Error( 'starter_phone_exists', 'Пользователь с таким телефоном уже зарегистрирован.', array( 'status' => 409 ) );
			}

			$user_id = wp_insert_user( [
				'user_login'   => 'customer-' . $phone_key,
				'user_pass'    => $password,
				'user_email'   => $email,
				'display_name' => $name,
				'first_name'   => $name,
				'role'         => get_role( 'customer' ) ? 'customer' : 'subscriber',
			] );

			if ( is_wp_error( $user_id ) ) {
				return new WP_Error( 'starter_registration_failed', $user_id->get_error_message(), array( 'status' => 400 ) );
			}

			update_user_meta( $user_id, 'billing_phone', $phone );
			update_user_meta( $user_id, '_starter_phone_normalized', $phone_key );
			update_user_meta( $user_id, '_starter_account_type', $type );
			update_user_meta( $user_id, '_starter_company', $company );
			update_user_meta( $user_id, '_starter_inn', $inn );
			update_user_meta( $user_id, '_starter_account_status', 'legal' === $type ? 'awaiting-review' : 'active' );

			wp_set_current_user( $user_id );
			wp_set_auth_cookie( $user_id, true, is_ssl() );
			$user = get_user_by( 'id', $user_id );

			return new WP_REST_Response( [
				'success' => true,
				'user'    => starter_get_user_payload( $user ),
			], 201 );
		},
	] );

	register_rest_route( 'starter/v1', '/logout', [
		'methods'             => WP_REST_Server::CREATABLE,
		'permission_callback' => '__return_true',
		'callback'            => function () {
			wp_logout();

			return rest_ensure_response( [
				'success' => true,
			] );
		},
	] );

	register_rest_route( 'starter/v1', '/me', [
		'methods'             => WP_REST_Server::READABLE,
		'permission_callback' => '__return_true',
		'callback'            => function () {
			$user_id = get_current_user_id();

			if ( ! $user_id && defined( 'LOGGED_IN_COOKIE' ) && isset( $_COOKIE[ LOGGED_IN_COOKIE ] ) ) {
				$user_id = wp_validate_auth_cookie( wp_unslash( $_COOKIE[ LOGGED_IN_COOKIE ] ), 'logged_in' );
			}

			if ( ! $user_id ) {
				return new WP_Error( 'starter_not_logged_in', 'Пользователь не авторизован.', array( 'status' => 401 ) );
			}

			wp_set_current_user( $user_id );
			$user = get_user_by( 'id', $user_id );

			return rest_ensure_response( [
				'success' => true,
				'user'    => starter_get_user_payload( $user ),
				'nonce'   => wp_create_nonce( 'wp_rest' ),
			] );
		},
	] );

	register_rest_route( 'starter/v1', '/profile', [
		'methods'             => WP_REST_Server::EDITABLE,
		'permission_callback' => 'starter_rest_logged_in_permission',
		'callback'            => function ( WP_REST_Request $request ) {
			$user_id = get_current_user_id();
			$name    = sanitize_text_field( (string) $request->get_param( 'name' ) );
			$email   = sanitize_email( (string) $request->get_param( 'email' ) );
			$phone   = sanitize_text_field( (string) $request->get_param( 'phone' ) );
			$birthday = sanitize_text_field( (string) $request->get_param( 'birthday' ) );

			if ( ! $name || ! $phone || ( $email && ! is_email( $email ) ) ) {
				return new WP_Error( 'starter_invalid_profile', 'Проверьте имя, телефон и email.', array( 'status' => 400 ) );
			}

			$existing_email = $email ? get_user_by( 'email', $email ) : false;
			if ( $existing_email && (int) $existing_email->ID !== $user_id ) {
				return new WP_Error( 'starter_email_exists', 'Этот email уже используется другим аккаунтом.', array( 'status' => 409 ) );
			}

			$updated = wp_update_user( [
				'ID'           => $user_id,
				'user_email'   => $email,
				'display_name' => $name,
				'first_name'   => $name,
			] );

			if ( is_wp_error( $updated ) ) {
				return new WP_Error( 'starter_profile_failed', $updated->get_error_message(), array( 'status' => 400 ) );
			}

			update_user_meta( $user_id, 'billing_phone', $phone );
			update_user_meta( $user_id, '_starter_phone_normalized', starter_normalize_phone( $phone ) );
			update_user_meta( $user_id, 'starter_birthday', $birthday );
			$user = get_user_by( 'id', $user_id );

			return rest_ensure_response( [
				'success' => true,
				'user'    => starter_get_user_payload( $user ),
			] );
		},
	] );

	register_rest_route( 'starter/v1', '/password', [
		'methods'             => WP_REST_Server::CREATABLE,
		'permission_callback' => 'starter_rest_logged_in_permission',
		'callback'            => function ( WP_REST_Request $request ) {
			$user = wp_get_current_user();
			$current_password = (string) $request->get_param( 'current_password' );
			$new_password     = (string) $request->get_param( 'new_password' );

			if ( ! wp_check_password( $current_password, $user->user_pass, $user->ID ) ) {
				return new WP_Error( 'starter_wrong_password', 'Текущий пароль введён неверно.', array( 'status' => 403 ) );
			}

			if ( strlen( $new_password ) < 8 ) {
				return new WP_Error( 'starter_weak_password', 'Новый пароль должен содержать минимум 8 символов.', array( 'status' => 400 ) );
			}

			wp_set_password( $new_password, $user->ID );
			wp_set_current_user( $user->ID );
			wp_set_auth_cookie( $user->ID, true, is_ssl() );

			return rest_ensure_response( [
				'success' => true,
			] );
		},
	] );

	register_rest_route( 'starter/v1', '/account', [
		'methods'             => WP_REST_Server::DELETABLE,
		'permission_callback' => 'starter_rest_logged_in_permission',
		'callback'            => function () {
			require_once ABSPATH . 'wp-admin/includes/user.php';

			$user_id = get_current_user_id();

			if ( ! wp_delete_user( $user_id ) ) {
				return new WP_Error( 'starter_delete_failed', 'Не удалось удалить аккаунт.', array( 'status' => 500 ) );
			}

			wp_logout();

			return rest_ensure_response( [
				'success' => true,
			] );
		},
	] );

	register_rest_route( 'starter/v1', '/orders', [
		'methods'             => WP_REST_Server::READABLE,
		'permission_callback' => 'starter_rest_logged_in_permission',
		'callback'            => function () {
			if ( ! function_exists( 'wc_get_orders' ) ) {
				return new WP_Error( 'starter_woocommerce_unavailable', 'История заказов временно недоступна.', array( 'status' => 503 ) );
			}

			$orders = wc_get_orders( [
				'customer_id' => get_current_user_id(),
				'limit'       => 50,
				'orderby'     => 'date',
				'order'       => 'DESC',
				'return'      => 'objects',
			] );

			return array_map( static function ( WC_Order $order ): array {
				$status = $order->get_status();
				$created = $order->get_date_created();
				$address = $order->get_formatted_shipping_address() ?: $order->get_formatted_billing_address();

				return [
					'id'      => (string) $order->get_order_number(),
					'date'    => $created ? wp_date( 'j F Y', $created->getTimestamp() ) : '',
					'status'  => wc_get_order_status_name( $status ),
					'kind'    => 'completed' === $status ? 'done' : ( 'processing' === $status ? 'progress' : 'pending' ),
					'items'   => array_sum( array_map( static fn( WC_Order_Item_Product $item ): int => (int) $item->get_quantity(), $order->get_items() ) ),
					'address' => wp_strip_all_tags( $address ?: 'Адрес не указан' ),
					'term'    => wc_get_order_status_name( $status ),
					'total'   => wp_strip_all_tags( $order->get_formatted_order_total() ),
				];
			}, $orders );
		},
	] );
} );

add_action( 'template_redirect', function (): void {
	if ( ! isset( $_GET['starter_empty_cart'] ) || ! function_exists( 'WC' ) ) {
		return;
	}

	check_admin_referer( 'starter_empty_cart' );
	WC()->cart->empty_cart();
	wp_safe_redirect( wc_get_cart_url() );
	exit;
} );

add_action( 'template_redirect', function (): void {
	if ( ! isset( $_GET['starter_repeat_order'] ) || ! function_exists( 'WC' ) ) {
		return;
	}

	$order_id = absint( $_GET['starter_repeat_order'] );
	check_admin_referer( 'starter_repeat_order_' . $order_id );

	$order = wc_get_order( $order_id );

	if ( $order && current_user_can( 'view_order', $order_id ) ) {
		foreach ( $order->get_items() as $item ) {
			$product_id   = $item->get_product_id();
			$variation_id = $item->get_variation_id();

			$product = $variation_id ? wc_get_product( $variation_id ) : wc_get_product( $product_id );

			if ( ! $product || ! $product->is_purchasable() || ! $product->is_in_stock() ) {
				continue;
			}

			if ( $product->is_type( 'variable' ) && ! $variation_id ) {
				continue;
			}

			$variation_attributes = $variation_id && $product instanceof WC_Product_Variation ? $product->get_variation_attributes() : [];
			WC()->cart->add_to_cart( $product_id, $item->get_quantity(), $variation_id, $variation_attributes );
		}
	}

	wp_safe_redirect( wc_get_cart_url() );
	exit;
} );
