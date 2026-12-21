<?php

defined( 'ABSPATH' ) || exit;
?>
<script>window.starterAccountPage = 'notifications';</script>

<section class="account-panel">
	<div class="account-panel__head">
		<h2 class="account-panel__title">О чём сообщать</h2>
		<p class="account-panel__lead">Отключить можно всё, кроме статуса заказа — это служебные сообщения.</p>
	</div>

	<div class="notify-table">
		<div class="notify-table__head">
			<span class="notify-table__head-event">Событие</span>
			<span class="notify-table__head-channel">SMS</span>
			<span class="notify-table__head-channel">Email</span>
			<span class="notify-table__head-channel">Push</span>
		</div>

		<div class="notify-row">
			<div class="notify-row__body">
				<div class="notify-row__title-row">
					<span class="notify-row__title">Статус заказа</span>
					<span class="notify-row__tag">Обязательно</span>
				</div>
				<p class="notify-row__desc">Принят, собран, готов к выдаче</p>
			</div>
			<span class="notify-row__channel"><span class="toggle"><input class="toggle-input" type="checkbox" id="notify-1-sms" checked disabled><label class="toggle-track" for="notify-1-sms"></label></span></span>
			<span class="notify-row__channel"><span class="toggle"><input class="toggle-input" type="checkbox" id="notify-1-email" checked disabled><label class="toggle-track" for="notify-1-email"></label></span></span>
			<span class="notify-row__channel"><span class="toggle"><input class="toggle-input" type="checkbox" id="notify-1-push" checked disabled><label class="toggle-track" for="notify-1-push"></label></span></span>
		</div>

		<div class="notify-row">
			<div class="notify-row__body">
				<div class="notify-row__title-row">
					<span class="notify-row__title">Снижение цены в избранном</span>
				</div>
				<p class="notify-row__desc">Когда товар из избранного дешевеет</p>
			</div>
			<span class="notify-row__channel"><span class="toggle"><input class="toggle-input" type="checkbox" id="notify-2-sms"><label class="toggle-track" for="notify-2-sms"></label></span></span>
			<span class="notify-row__channel"><span class="toggle"><input class="toggle-input" type="checkbox" id="notify-2-email" checked><label class="toggle-track" for="notify-2-email"></label></span></span>
			<span class="notify-row__channel"><span class="toggle"><input class="toggle-input" type="checkbox" id="notify-2-push" checked><label class="toggle-track" for="notify-2-push"></label></span></span>
		</div>

		<div class="notify-row">
			<div class="notify-row__body">
				<div class="notify-row__title-row">
					<span class="notify-row__title">Акции и распродажи</span>
				</div>
				<p class="notify-row__desc">Не чаще двух раз в месяц</p>
			</div>
			<span class="notify-row__channel"><span class="toggle"><input class="toggle-input" type="checkbox" id="notify-3-sms"><label class="toggle-track" for="notify-3-sms"></label></span></span>
			<span class="notify-row__channel"><span class="toggle"><input class="toggle-input" type="checkbox" id="notify-3-email" checked><label class="toggle-track" for="notify-3-email"></label></span></span>
			<span class="notify-row__channel"><span class="toggle"><input class="toggle-input" type="checkbox" id="notify-3-push"><label class="toggle-track" for="notify-3-push"></label></span></span>
		</div>

		<div class="notify-row">
			<div class="notify-row__body">
				<div class="notify-row__title-row">
					<span class="notify-row__title">Новинки в ваших категориях</span>
				</div>
				<p class="notify-row__desc">Двери, плитка, смеси</p>
			</div>
			<span class="notify-row__channel"><span class="toggle"><input class="toggle-input" type="checkbox" id="notify-4-sms"><label class="toggle-track" for="notify-4-sms"></label></span></span>
			<span class="notify-row__channel"><span class="toggle"><input class="toggle-input" type="checkbox" id="notify-4-email"><label class="toggle-track" for="notify-4-email"></label></span></span>
			<span class="notify-row__channel"><span class="toggle"><input class="toggle-input" type="checkbox" id="notify-4-push" checked><label class="toggle-track" for="notify-4-push"></label></span></span>
		</div>

		<div class="notify-row">
			<div class="notify-row__body">
				<div class="notify-row__title-row">
					<span class="notify-row__title">Готовность счёта</span>
				</div>
				<p class="notify-row__desc">Для юрлиц — когда менеджер выставил счёт</p>
			</div>
			<span class="notify-row__channel"><span class="toggle"><input class="toggle-input" type="checkbox" id="notify-5-sms" checked><label class="toggle-track" for="notify-5-sms"></label></span></span>
			<span class="notify-row__channel"><span class="toggle"><input class="toggle-input" type="checkbox" id="notify-5-email" checked><label class="toggle-track" for="notify-5-email"></label></span></span>
			<span class="notify-row__channel"><span class="toggle"><input class="toggle-input" type="checkbox" id="notify-5-push"><label class="toggle-track" for="notify-5-push"></label></span></span>
		</div>
	</div>
</section>

<section class="account-panel">
	<div class="account-panel__head">
		<h2 class="account-panel__title">Настройки кабинета</h2>
	</div>

	<div class="account-setting">
		<div class="account-setting__body">
			<p class="account-setting__title">Показывать цены с учётом скидки</p>
			<p class="account-setting__desc">В каталоге сразу видна ваша цена</p>
		</div>
		<span class="toggle">
			<input class="toggle-input" type="checkbox" id="setting-1" checked>
			<label class="toggle-track" for="setting-1"></label>
		</span>
	</div>

	<div class="account-setting">
		<div class="account-setting__body">
			<p class="account-setting__title">Скрывать товары не в наличии</p>
			<p class="account-setting__desc">Не показывать позиции под заказ</p>
		</div>
		<span class="toggle">
			<input class="toggle-input" type="checkbox" id="setting-2">
			<label class="toggle-track" for="setting-2"></label>
		</span>
	</div>

	<div class="account-setting">
		<div class="account-setting__body">
			<p class="account-setting__title">Сохранять историю просмотров</p>
			<p class="account-setting__desc">Блок «Вы смотрели» на карточке товара</p>
		</div>
		<span class="toggle">
			<input class="toggle-input" type="checkbox" id="setting-3" checked>
			<label class="toggle-track" for="setting-3"></label>
		</span>
	</div>
</section>

<div class="account-final-actions">
	<button class="account-panel__btn account-panel__btn--dark account-panel__btn--small btn-reset" type="button">Сохранить настройки</button>
</div>
