<?php

defined( 'ABSPATH' ) || exit;
?>
<script>window.starterAccountPage = 'addresses';</script>

<section class="account-panel">
	<div class="account-panel__head">
		<h2 class="account-panel__title">Сохранённые адреса</h2>
		<p class="account-panel__lead">Подставляются при оформлении — не нужно вводить заново.</p>
	</div>

	<div class="address-list">
		<p class="account-panel__lead">Сохранённых адресов пока нет.</p>
	</div>

	<div class="account-panel__actions">
		<button class="account-panel__btn account-panel__btn--dark account-panel__btn--small btn-reset" type="button">Добавить адрес</button>
	</div>
</section>

<?php get_template_part( 'template-parts/address-modal' ); ?>
