<?php

defined( 'ABSPATH' ) || exit;

$user_id       = get_current_user_id();
$display_name  = $user->display_name ?: trim( $user->first_name . ' ' . $user->last_name );
$phone         = get_user_meta( $user_id, 'billing_phone', true );
$birthday      = get_user_meta( $user_id, 'starter_birthday', true );
?>
<script>window.starterAccountPage = 'profile';</script>

<section class="account-panel">
	<div class="account-panel__head">
		<h2 class="account-panel__title">Личные данные</h2>
		<p class="account-panel__lead">Имя и контакты видит менеджер при обработке заказа.</p>
	</div>
	<div class="account-panel__row">
		<div class="account-panel__field">
			<label class="account-panel__field-label" for="profile-name">Имя и фамилия</label>
			<input class="account-panel__input" type="text" id="profile-name" value="<?php echo esc_attr( $display_name ); ?>">
		</div>
		<div class="account-panel__field">
			<label class="account-panel__field-label" for="profile-birthday">Дата рождения</label>
			<input class="account-panel__input" type="text" id="profile-birthday" value="<?php echo esc_attr( $birthday ); ?>" placeholder="— не указана">
		</div>
	</div>
	<div class="account-panel__row">
		<div class="account-panel__field">
			<label class="account-panel__field-label" for="profile-phone">Телефон</label>
			<input class="account-panel__input" type="tel" id="profile-phone" value="<?php echo esc_attr( $phone ); ?>">
		</div>
		<div class="account-panel__field">
			<label class="account-panel__field-label" for="profile-email">Email</label>
			<input class="account-panel__input" type="email" id="profile-email" value="<?php echo esc_attr( $user->user_email ); ?>">
		</div>
	</div>
	<div class="account-panel__actions">
		<button class="account-panel__btn btn-reset" type="button">Сохранить изменения</button>
		<button class="account-panel__btn account-panel__btn--outline btn-reset" type="button">Отменить</button>
	</div>
</section>

<section class="account-panel">
	<div class="account-panel__head">
		<h2 class="account-panel__title">Смена пароля</h2>
		<p class="account-panel__lead">Пароль нужен, если входите не по SMS-коду.</p>
	</div>
	<div class="account-panel__row">
		<div class="account-panel__field">
			<label class="account-panel__field-label" for="profile-current-password">Текущий пароль</label>
			<input class="account-panel__input" type="password" id="profile-current-password" autocomplete="current-password">
		</div>
		<div class="account-panel__field">
			<label class="account-panel__field-label" for="profile-new-password">Новый пароль</label>
			<input class="account-panel__input" type="password" id="profile-new-password" autocomplete="new-password" placeholder="— минимум 8 символов">
		</div>
	</div>
	<div class="account-panel__actions">
		<button class="account-panel__btn account-panel__btn--dark btn-reset" type="button">Обновить пароль</button>
	</div>
</section>

<section class="account-panel">
	<div class="account-panel__head">
		<h2 class="account-panel__title">Удаление аккаунта</h2>
	</div>
	<div class="account-panel__notice">История заказов и сохранённые адреса будут удалены безвозвратно. Закрывающие документы по прошлым отгрузкам останутся у нас по требованию закона.</div>
	<div class="account-panel__actions">
		<button class="account-panel__btn account-panel__btn--outline btn-reset" type="button" data-modal-open="delete-account-modal">Удалить аккаунт</button>
	</div>
</section>

<?php get_template_part( 'template-parts/delete-account-modal' ); ?>
