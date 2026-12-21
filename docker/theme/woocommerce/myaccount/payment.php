<?php

defined( 'ABSPATH' ) || exit;

$user_id  = get_current_user_id();
$email    = wp_get_current_user()->user_email;
$is_legal = 'legal' === get_user_meta( $user_id, '_starter_account_type', true );
?>
<script>window.starterAccountPage = 'payment';</script>

<section class="account-panel">
	<div class="account-panel__head">
		<h2 class="account-panel__title">Сохранённые карты</h2>
		<p class="account-panel__lead">Данные карты хранятся у банка-эквайера, мы видим только последние четыре цифры.</p>
	</div>

	<div class="card-list"></div>

	<div class="account-panel__actions">
		<button class="account-panel__btn account-panel__btn--dark account-panel__btn--small btn-reset" type="button">Привязать карту</button>
	</div>
</section>

<?php if ( ! $is_legal ) : ?>
<section class="account-panel">
	<div class="account-panel__head">
		<h2 class="account-panel__title">Оплата по счёту</h2>
		<p class="account-panel__lead">Доступно юридическим лицам после активации аккаунта менеджером.</p>
	</div>
	<div class="account-panel__hint-block">Ваш аккаунт зарегистрирован как физическое лицо. Чтобы получать счета и работать по договору, переключитесь на аккаунт юридического лица — потребуется ИНН и подтверждение менеджером.</div>
	<div class="account-panel__actions">
		<a class="account-panel__btn account-panel__btn--outline account-panel__btn--small" href="<?php echo esc_url( starter_url( 'b2b' ) ); ?>">Стать юридическим лицом</a>
	</div>
</section>
<?php endif; ?>

<section class="account-panel">
	<div class="account-panel__head">
		<h2 class="account-panel__title">Чеки и документы</h2>
	</div>
	<div class="account-setting">
		<div class="account-setting__body">
			<p class="account-setting__title">Электронные чеки на <?php echo esc_html( $email ); ?></p>
			<p class="account-setting__desc">Приходят в течение пяти минут после оплаты</p>
		</div>
		<span class="toggle">
			<input class="toggle-input" type="checkbox" id="toggle-receipts" checked>
			<label class="toggle-track" for="toggle-receipts"></label>
		</span>
	</div>
</section>

<?php get_template_part( 'template-parts/card-modal' ); ?>
