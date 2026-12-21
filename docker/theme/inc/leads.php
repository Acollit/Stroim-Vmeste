<?php

add_action( 'init', function (): void {
	register_post_type( 'b2b_lead', [
		'label'           => 'Заявки B2B',
		'public'          => false,
		'show_ui'         => true,
		'show_in_menu'    => true,
		'menu_icon'       => 'dashicons-businessman',
		'capability_type' => 'post',
		'supports'        => [ 'title' ],
	] );
} );

add_action( 'init', function (): void {
	register_post_type( 'cert_request', [
		'label'           => 'Запросы сертификатов',
		'public'          => false,
		'show_ui'         => true,
		'show_in_menu'    => true,
		'menu_icon'       => 'dashicons-media-document',
		'capability_type' => 'post',
		'supports'        => [ 'title' ],
	] );
} );

function starter_handle_cert_request(): void {
	if ( ! isset( $_POST['starter_cert_nonce'] ) || ! wp_verify_nonce( $_POST['starter_cert_nonce'], 'starter_cert_request' ) ) {
		wp_die( 'Не удалось проверить форму, обновите страницу и попробуйте снова.' );
	}

	$sku      = sanitize_text_field( wp_unslash( $_POST['sku'] ?? '' ) );
	$email    = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );
	$redirect = wp_get_referer() ?: starter_url( 'documents' );

	if ( '' === $sku || ! is_email( $email ) ) {
		wp_safe_redirect( add_query_arg( 'cert_request', 'error', $redirect ) );
		exit;
	}

	$request_id = wp_insert_post( [
		'post_type'   => 'cert_request',
		'post_title'  => $sku . ' · ' . $email,
		'post_status' => 'publish',
	] );

	if ( $request_id && ! is_wp_error( $request_id ) ) {
		update_post_meta( $request_id, 'email', $email );
		wp_mail( get_option( 'admin_email' ), 'Запрос сертификата — ' . $sku, "Товар/артикул: {$sku}\nEmail: {$email}" );
		do_action( 'starter_cert_request_saved', $sku, $email );
	}

	wp_safe_redirect( add_query_arg( 'cert_request', 'success', $redirect ) );
	exit;
}
add_action( 'admin_post_starter_cert_request', 'starter_handle_cert_request' );
add_action( 'admin_post_nopriv_starter_cert_request', 'starter_handle_cert_request' );
