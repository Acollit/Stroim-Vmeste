<?php

function starter_imap_read_until_tag( $socket, string $tag ): string {
	$buffer = '';

	while ( ! feof( $socket ) ) {
		$line = fgets( $socket, 4096 );

		if ( false === $line ) {
			break;
		}

		$buffer .= $line;

		if ( str_starts_with( $line, $tag . ' ' ) ) {
			break;
		}
	}

	return $buffer;
}

function starter_imap_raw_append( string $host, int $port, string $user, string $pass, string $message ): bool {
	$socket = @stream_socket_client(
		'ssl://' . $host . ':' . $port,
		$errno,
		$errstr,
		10,
		STREAM_CLIENT_CONNECT
	);

	if ( ! $socket ) {
		error_log( 'CRM lead IMAP append: не удалось подключиться к ' . $host . ':' . $port . ' — ' . $errstr . ' (' . $errno . ')' );
		return false;
	}

	stream_set_timeout( $socket, 10 );

	fgets( $socket, 4096 );

	$login_escape = static fn( string $value ): string => '"' . addcslashes( $value, '"\\' ) . '"';

	fwrite( $socket, 'a1 LOGIN ' . $login_escape( $user ) . ' ' . $login_escape( $pass ) . "\r\n" );
	$login_response = starter_imap_read_until_tag( $socket, 'a1' );

	if ( ! str_contains( $login_response, 'a1 OK' ) ) {
		error_log( 'CRM lead IMAP append: ошибка LOGIN — ' . trim( $login_response ) );
		fclose( $socket );
		return false;
	}

	fwrite( $socket, 'a2 APPEND "INBOX" {' . strlen( $message ) . "}\r\n" );
	$continuation = fgets( $socket, 4096 );

	if ( ! $continuation || ! str_starts_with( ltrim( $continuation ), '+' ) ) {
		error_log( 'CRM lead IMAP append: сервер не принял литерал APPEND — ' . trim( (string) $continuation ) );
		fclose( $socket );
		return false;
	}

	fwrite( $socket, $message . "\r\n" );
	$append_response = starter_imap_read_until_tag( $socket, 'a2' );

	fwrite( $socket, "a3 LOGOUT\r\n" );
	fclose( $socket );

	if ( ! str_contains( $append_response, 'a2 OK' ) ) {
		error_log( 'CRM lead IMAP append: ошибка APPEND — ' . trim( $append_response ) );
		return false;
	}

	return true;
}

function starter_crm_lead_imap_host(): string {
	return defined( 'STARTER_CRM_IMAP_HOST' ) ? STARTER_CRM_IMAP_HOST : 'imap.timeweb.ru';
}

function starter_crm_lead_imap_port(): int {
	return defined( 'STARTER_CRM_IMAP_PORT' ) ? (int) STARTER_CRM_IMAP_PORT : 993;
}

function starter_force_lead_from( string $from ): void {
	add_action( 'phpmailer_init', function ( PHPMailer\PHPMailer\PHPMailer $phpmailer ) use ( $from ): void {
		$phpmailer->setFrom( $from, 'Заявки с сайта' );
	}, 20 );
}

function starter_send_lead_email( string $source, string $subject_suffix, array $fields ): void {
	if ( ! defined( 'STARTER_SMTP_USER' ) || ! defined( 'STARTER_SMTP_PASS' ) || '' === STARTER_SMTP_PASS ) {
		return;
	}

	$lines = [];

	foreach ( $fields as $label => $value ) {
		$value = trim( (string) $value );

		if ( '' === $value ) {
			continue;
		}

		$lines[] = $label . ': ' . $value;
	}

	if ( ! $lines ) {
		return;
	}

	$mailbox = STARTER_SMTP_USER;

	$from    = defined( 'STARTER_CRM_LEAD_FROM' ) && '' !== STARTER_CRM_LEAD_FROM ? STARTER_CRM_LEAD_FROM : 'webform@stroivmeste.com';
	$subject = 'Заявка с сайта: ' . $subject_suffix . ' [' . $source . ']';
	$body    = implode( "\r\n", $lines );

	$message =
		'Date: ' . date( 'r' ) . "\r\n" .
		'From: ' . $from . "\r\n" .
		'To: ' . $mailbox . "\r\n" .
		'Subject: =?UTF-8?B?' . base64_encode( $subject ) . "?=\r\n" .
		"MIME-Version: 1.0\r\n" .
		"Content-Type: text/plain; charset=UTF-8\r\n" .
		"Content-Transfer-Encoding: 8bit\r\n" .
		"\r\n" .
		$body;

	$appended = starter_imap_raw_append(
		starter_crm_lead_imap_host(),
		starter_crm_lead_imap_port(),
		STARTER_SMTP_USER,
		STARTER_SMTP_PASS,
		$message
	);

	if ( ! $appended ) {

		starter_force_lead_from( $from );
		wp_mail( $mailbox, $subject, $body );
	}
}

add_action( 'wpcf7_before_send_mail', function ( WPCF7_ContactForm $contact_form ): void {
	if ( STARTER_B2B_FORM_TITLE !== $contact_form->title() ) {
		return;
	}

	$submission = WPCF7_Submission::get_instance();

	if ( ! $submission ) {
		return;
	}

	$data = $submission->get_posted_data();

	starter_send_lead_email( 'b2b', 'B2B', [
		'Имя'      => sanitize_text_field( $data['your-name'] ?? '' ),
		'Телефон'  => sanitize_text_field( $data['your-phone'] ?? '' ),
		'Компания' => sanitize_text_field( $data['your-company'] ?? '' ),
		'Источник' => 'b2b-форма',
	] );
} );

add_action( 'wpcf7_before_send_mail', function ( WPCF7_ContactForm $contact_form ): void {
	if ( STARTER_CALLBACK_FORM_TITLE !== $contact_form->title() ) {
		return;
	}

	$submission = WPCF7_Submission::get_instance();

	if ( ! $submission ) {
		return;
	}

	$data = $submission->get_posted_data();

	starter_send_lead_email( 'callback', 'Обратный звонок', [
		'Имя'      => sanitize_text_field( $data['your-name'] ?? '' ),
		'Телефон'  => sanitize_text_field( $data['your-phone'] ?? '' ),
		'Источник' => 'обратный звонок',
	] );
} );

add_action( 'starter_cert_request_saved', function ( string $sku, string $email ): void {
	starter_send_lead_email( 'cert_request', 'Запрос сертификата', [
		'Email'      => $email,
		'Комментарий' => 'Запрос сертификата, артикул: ' . $sku,
		'Источник'   => 'запрос сертификата',
	] );
} );

add_action( 'woocommerce_checkout_order_processed', function ( int $order_id ): void {
	$order = wc_get_order( $order_id );

	if ( ! $order ) {
		return;
	}

	starter_send_lead_email( 'order', 'Заказ №' . $order_id, [
		'Имя'      => trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() ),
		'Телефон'  => $order->get_billing_phone(),
		'Email'    => $order->get_billing_email(),
		'Комментарий' => 'Заказ №' . $order_id . ', сумма: ' . $order->get_total(),
		'Источник' => 'заказ на сайте',
	] );
} );
