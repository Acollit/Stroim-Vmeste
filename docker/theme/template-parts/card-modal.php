<?php

defined( 'ABSPATH' ) || exit;
?>
<div class="modal-overlay" id="card-modal" data-modal-overlay>
	<div class="modal modal--narrow" role="dialog" aria-modal="true" aria-labelledby="card-modal-title">
		<div class="modal__head">
			<div class="modal__title-group">
				<h2 class="modal__title" id="card-modal-title">Привязка банковской карты</h2>
				<p class="modal__desc">Безопасная привязка карты появится после подключения платёжного провайдера.</p>
			</div>
			<button class="modal__close btn-reset" type="button" data-modal-close aria-label="Закрыть">
				<img src="<?php echo esc_url( get_theme_file_uri( 'dist/img/icon-close.svg' ) ); ?>" width="20" height="20" alt="">
			</button>
		</div>

		<div class="modal__body">
			<p class="modal__notice">Полные данные карты на сайте вводить не нужно — у нас пока нет банка-эквайера для их приёма. Оставьте заявку, и мы подключим привязку карты через менеджера.</p>
		</div>

		<div class="modal__footer">
			<button class="btn btn--outline-dark" type="button" data-modal-close>Отмена</button>
			<a class="btn btn--red" style="flex-grow: 1; text-align: center;" href="mailto:info@stroim-vmeste.ru?subject=%D0%9F%D0%BE%D0%B4%D0%BA%D0%BB%D1%8E%D1%87%D0%B5%D0%BD%D0%B8%D0%B5%20%D0%BA%D0%B0%D1%80%D1%82%D1%8B" data-card-request-link>Оставить заявку</a>
		</div>
	</div>
</div>
