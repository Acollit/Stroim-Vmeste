<?php

defined( 'ABSPATH' ) || exit;
?>
<script>window.starterAccountPage = 'favorites';</script>

<div class="favorites-toolbar">
	<span class="favorites-toolbar__count"></span>
	<div class="favorites-toolbar__actions">
		<button class="account-panel__btn account-panel__btn--dark account-panel__btn--small btn-reset" type="button">Добавить всё в корзину</button>
		<button class="account-panel__btn account-panel__btn--outline account-panel__btn--small btn-reset" type="button">Очистить</button>
	</div>
</div>

<div class="account-panel__notice favorites-notice">Цена в избранном обновляется автоматически и всегда совпадает с ценой в каталоге — расхождений при переносе в корзину не будет.</div>

<div class="favorites-grid"></div>
