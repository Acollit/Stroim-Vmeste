<?php

defined( 'ABSPATH' ) || exit;

add_filter( 'woocommerce_registration_errors', function ( WP_Error $errors ) {
	$is_legal = isset( $_POST['reg_account_type'] ) && 'legal' === $_POST['reg_account_type'];

	if ( empty( $_POST['reg_agreement'] ) ) {
		$errors->add( 'reg_agreement', 'Нужно согласиться с политикой конфиденциальности.' );
	}

	if ( $is_legal ) {
		$inn = trim( wp_unslash( $_POST['reg_inn'] ?? '' ) );
		if ( ! preg_match( '/^\d{10}$|^\d{12}$/', $inn ) ) {
			$errors->add( 'reg_inn', 'Укажите корректный ИНН — 10 цифр для организации или 12 для ИП.' );
		}
		if ( empty( $_POST['reg_contact'] ) ) {
			$errors->add( 'reg_contact', 'Укажите контактное лицо.' );
		}
		if ( empty( $_POST['reg_company_phone'] ) ) {
			$errors->add( 'reg_company_phone', 'Укажите телефон.' );
		}
	} else {
		if ( empty( $_POST['reg_name'] ) ) {
			$errors->add( 'reg_name', 'Укажите имя.' );
		}
		if ( empty( $_POST['reg_phone'] ) ) {
			$errors->add( 'reg_phone', 'Укажите телефон.' );
		}
	}

	return $errors;
} );

add_action( 'woocommerce_created_customer', function ( int $customer_id ): void {
	$is_legal = isset( $_POST['reg_account_type'] ) && 'legal' === $_POST['reg_account_type'];

	if ( $is_legal ) {
		$name  = sanitize_text_field( wp_unslash( $_POST['reg_contact'] ?? '' ) );
		$phone = sanitize_text_field( wp_unslash( $_POST['reg_company_phone'] ?? '' ) );
		$inn   = sanitize_text_field( wp_unslash( $_POST['reg_inn'] ?? '' ) );

		update_user_meta( $customer_id, '_starter_account_type', 'legal' );
		update_user_meta( $customer_id, '_starter_inn', $inn );

		update_user_meta( $customer_id, '_starter_account_status', 'awaiting-review' );
		update_user_meta( $customer_id, 'billing_company', 'ИНН ' . $inn );

		$admin_email = get_option( 'admin_email' );
		if ( $admin_email ) {
			wp_mail(
				$admin_email,
				'Новая заявка на регистрацию юрлица — Строим вместе',
				"Зарегистрирован аккаунт юрлица #{$customer_id}.\nКонтактное лицо: {$name}\nТелефон: {$phone}\nИНН: {$inn}\n\nНужно проверить реквизиты и активировать аккаунт в wp-admin."
			);
		}
	} else {
		$name  = sanitize_text_field( wp_unslash( $_POST['reg_name'] ?? '' ) );
		$phone = sanitize_text_field( wp_unslash( $_POST['reg_phone'] ?? '' ) );

		update_user_meta( $customer_id, '_starter_account_type', 'individual' );
	}

	if ( $name ) {
		$parts = preg_split( '/\s+/', $name, 2 );
		wp_update_user( [
			'ID'           => $customer_id,
			'display_name' => $name,
			'first_name'   => $parts[0] ?? '',
			'last_name'    => $parts[1] ?? '',
		] );
	}

	if ( $phone ) {
		update_user_meta( $customer_id, 'billing_phone', $phone );
	}
}, 10, 1 );
