<?php

defined( 'ABSPATH' ) || exit;

function starter_render_account_type_fields( $user = null ): void {
	if ( ! current_user_can( 'edit_users' ) ) {
		return;
	}

	$is_legal = $user instanceof WP_User && starter_is_legal_account( $user->ID );
	$company  = $user instanceof WP_User ? get_user_meta( $user->ID, '_starter_company', true ) : '';
	$inn      = $user instanceof WP_User ? get_user_meta( $user->ID, '_starter_inn', true ) : '';
	?>
	<h2>Тип аккаунта</h2>
	<table class="form-table" role="presentation">
		<tr>
			<th><label for="starter-account-type">Тип аккаунта</label></th>
			<td>
				<select name="starter_account_type" id="starter-account-type">
					<option value="individual" <?php selected( ! $is_legal ); ?>>Физическое лицо</option>
					<option value="legal" <?php selected( $is_legal ); ?>>Юридическое лицо</option>
				</select>
				<p class="description">Если выбрать «Юридическое лицо», в личном кабинете этого пользователя сразу отобразится вариант для юрлиц (пункт «Объекты», данные компании) — без ожидания проверки менеджером.</p>
			</td>
		</tr>
		<tr>
			<th><label for="starter-account-company">Название организации</label></th>
			<td><input type="text" name="starter_account_company" id="starter-account-company" class="regular-text" value="<?php echo esc_attr( $company ); ?>"></td>
		</tr>
		<tr>
			<th><label for="starter-account-inn">ИНН</label></th>
			<td><input type="text" name="starter_account_inn" id="starter-account-inn" class="regular-text" value="<?php echo esc_attr( $inn ); ?>"></td>
		</tr>
	</table>
	<?php
}
add_action( 'show_user_profile', 'starter_render_account_type_fields' );
add_action( 'edit_user_profile', 'starter_render_account_type_fields' );
add_action( 'user_new_form', 'starter_render_account_type_fields' );

function starter_save_account_type_fields( int $user_id ): void {
	if ( ! current_user_can( 'edit_users' ) || ! isset( $_POST['starter_account_type'] ) ) {
		return;
	}

	$type = 'legal' === $_POST['starter_account_type'] ? 'legal' : 'individual';

	update_user_meta( $user_id, '_starter_account_type', $type );
	update_user_meta( $user_id, '_starter_company', sanitize_text_field( wp_unslash( $_POST['starter_account_company'] ?? '' ) ) );
	update_user_meta( $user_id, '_starter_inn', sanitize_text_field( wp_unslash( $_POST['starter_account_inn'] ?? '' ) ) );

	if ( 'legal' === $type && ! get_user_meta( $user_id, '_starter_account_status', true ) ) {
		update_user_meta( $user_id, '_starter_account_status', 'active' );
	}
}
add_action( 'personal_options_update', 'starter_save_account_type_fields' );
add_action( 'edit_user_profile_update', 'starter_save_account_type_fields' );
add_action( 'user_register', 'starter_save_account_type_fields' );

function starter_is_legal_account( int $user_id = 0 ): bool {
	$user_id = $user_id ?: get_current_user_id();

	return $user_id > 0 && 'legal' === get_user_meta( $user_id, '_starter_account_type', true );
}

function starter_is_legal_account_pending( int $user_id = 0 ): bool {
	$user_id = $user_id ?: get_current_user_id();

	if ( ! starter_is_legal_account( $user_id ) ) {
		return false;
	}

	return 'active' !== ( get_user_meta( $user_id, '_starter_account_status', true ) ?: 'awaiting-review' );
}

function starter_approve_legal_account( int $user_id ): void {
	update_user_meta( $user_id, '_starter_account_status', 'active' );
	update_user_meta( $user_id, '_starter_legal_status', 'approved' );

	$user = get_user_by( 'id', $user_id );

	if ( $user ) {
		wp_mail(
			$user->user_email,
			'Аккаунт юрлица активирован — Строим вместе',
			"Здравствуйте!\n\nМы проверили реквизиты вашей организации и активировали аккаунт на stroivmeste.com. Теперь доступно оформление заказов."
		);
	}
}

function starter_reject_legal_account( int $user_id ): void {
	update_user_meta( $user_id, '_starter_account_status', 'rejected' );
	update_user_meta( $user_id, '_starter_legal_status', 'rejected' );

	$user = get_user_by( 'id', $user_id );

	if ( $user ) {
		wp_mail(
			$user->user_email,
			'Не удалось подтвердить заявку — Строим вместе',
			"Здравствуйте!\n\nМы не смогли подтвердить реквизиты вашей организации. Пожалуйста, свяжитесь с нами или зарегистрируйтесь ещё раз, указав корректные данные."
		);
	}
}

add_action( 'woocommerce_checkout_process', function (): void {
	if ( starter_is_legal_account_pending() ) {
		wc_add_notice( 'Ваша заявка на регистрацию юрлица ещё на проверке у менеджера. Оформление заказа будет доступно после активации аккаунта.', 'error' );
	}
} );

add_action( 'woocommerce_account_content', function (): void {
	$user_id = get_current_user_id();

	if ( ! starter_is_legal_account( $user_id ) ) {
		return;
	}

	$status = get_user_meta( $user_id, '_starter_account_status', true ) ?: 'awaiting-review';

	if ( 'active' === $status ) {
		return;
	}

	if ( 'rejected' === $status ) {
		echo '<div class="account-panel__notice">Заявку на регистрацию юрлица не удалось подтвердить. Свяжитесь с менеджером магазина для уточнения деталей.</div>';
		return;
	}

	echo '<div class="account-panel__notice">Заявка на регистрацию юрлица на проверке у менеджера — обычно это занимает до одного рабочего дня. Каталог уже доступен, оформление заказа появится после активации.</div>';
}, 5 );

add_filter( 'manage_users_columns', function ( array $columns ): array {
	$columns['starter_legal_status'] = 'Юрлицо';

	return $columns;
} );

add_filter( 'manage_users_custom_column', function ( string $value, string $column_name, int $user_id ): string {
	if ( 'starter_legal_status' !== $column_name ) {
		return $value;
	}

	if ( ! starter_is_legal_account( $user_id ) ) {
		return '—';
	}

	$status = get_user_meta( $user_id, '_starter_account_status', true ) ?: 'awaiting-review';

	if ( 'active' === $status ) {
		return 'Активен';
	}

	if ( 'rejected' === $status ) {
		return 'Отклонён';
	}

	if ( ! current_user_can( 'edit_users' ) ) {
		return 'На проверке';
	}

	$approve_url = wp_nonce_url(
		add_query_arg( [ 'starter_legal_action' => 'approve', 'starter_legal_user' => $user_id ] ),
		'starter_legal_action_' . $user_id
	);
	$reject_url  = wp_nonce_url(
		add_query_arg( [ 'starter_legal_action' => 'reject', 'starter_legal_user' => $user_id ] ),
		'starter_legal_action_' . $user_id
	);

	return sprintf(
		'На проверке — <a href="%s">Одобрить</a> / <a href="%s" style="color:#b32d2e">Отклонить</a>',
		esc_url( $approve_url ),
		esc_url( $reject_url )
	);
}, 10, 3 );

function starter_count_pending_legal_accounts(): int {
	$query = new WP_User_Query( [
		'fields'     => 'ID',
		'number'     => 1,
		'count_total' => true,
		'meta_query' => [
			'relation' => 'AND',
			[
				'key'   => '_starter_account_type',
				'value' => 'legal',
			],
			[
				'relation' => 'OR',
				[
					'key'     => '_starter_account_status',
					'compare' => 'NOT EXISTS',
				],
				[
					'key'   => '_starter_account_status',
					'value' => 'awaiting-review',
				],
			],
		],
	] );

	return (int) $query->get_total();
}

add_action( 'admin_bar_menu', function ( WP_Admin_Bar $admin_bar ): void {
	if ( ! current_user_can( 'edit_users' ) ) {
		return;
	}

	$pending = starter_count_pending_legal_accounts();

	if ( $pending < 1 ) {
		return;
	}

	$admin_bar->add_node( [
		'id'    => 'starter-pending-legal-accounts',
		'title' => sprintf(
			'<span class="ab-icon dashicons dashicons-businessperson" style="top:2px"></span><span class="ab-label">Юрлица на проверке: %d</span>',
			$pending
		),
		'href'  => add_query_arg( 'starter_legal_filter', '1', admin_url( 'users.php' ) ),
		'meta'  => [
			'title' => 'Есть заявки юрлиц, ожидающие одобрения',
		],
	] );
}, 100 );

add_action( 'admin_menu', function (): void {
	$pending = starter_count_pending_legal_accounts();

	if ( $pending < 1 ) {
		return;
	}

	global $menu;

	foreach ( $menu as $position => $item ) {
		if ( ! isset( $item[2] ) || 'users.php' !== $item[2] ) {
			continue;
		}

		$menu[ $position ][0] .= sprintf(
			' <span class="awaiting-mod count-%1$d"><span class="pending-count">%1$d</span></span>',
			$pending
		);

		break;
	}
}, 999 );

add_filter( 'pre_get_users', function ( WP_User_Query $query ): void {
	if ( ! is_admin() || empty( $_GET['starter_legal_filter'] ) ) {
		return;
	}

	$meta_query = (array) $query->get( 'meta_query' );

	$meta_query[] = [
		'relation' => 'AND',
		[
			'key'   => '_starter_account_type',
			'value' => 'legal',
		],
		[
			'relation' => 'OR',
			[
				'key'     => '_starter_account_status',
				'compare' => 'NOT EXISTS',
			],
			[
				'key'   => '_starter_account_status',
				'value' => 'awaiting-review',
			],
		],
	];

	$query->set( 'meta_query', $meta_query );
} );

add_action( 'admin_init', function (): void {
	if ( empty( $_GET['starter_legal_action'] ) || empty( $_GET['starter_legal_user'] ) ) {
		return;
	}

	$user_id = absint( $_GET['starter_legal_user'] );

	check_admin_referer( 'starter_legal_action_' . $user_id );

	if ( ! current_user_can( 'edit_users' ) ) {
		wp_die( 'Недостаточно прав для этого действия.' );
	}

	$action = sanitize_key( (string) $_GET['starter_legal_action'] );

	if ( 'approve' === $action ) {
		starter_approve_legal_account( $user_id );
	} elseif ( 'reject' === $action ) {
		starter_reject_legal_account( $user_id );
	}

	wp_safe_redirect( wp_get_referer() ?: admin_url( 'users.php' ) );
	exit;
} );
