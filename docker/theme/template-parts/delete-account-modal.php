<?php

defined( 'ABSPATH' ) || exit;
?>
<div class="modal-overlay" id="delete-account-modal" data-modal-overlay>
	<div class="modal modal--narrow" role="dialog" aria-modal="true" aria-labelledby="delete-account-modal-title">
		<div class="modal__head">
			<div class="modal__title-group">
				<h2 class="modal__title" id="delete-account-modal-title">Удалить аккаунт?</h2>
				<p class="modal__desc">История заказов и сохранённые адреса будут удалены безвозвратно. Это действие нельзя отменить.</p>
			</div>
			<button class="modal__close btn-reset" type="button" data-modal-close aria-label="Закрыть">
				<img src="<?php echo esc_url( get_theme_file_uri( 'dist/img/icon-close.svg' ) ); ?>" width="20" height="20" alt="">
			</button>
		</div>

		<div class="modal__footer">
			<button class="btn btn--outline-dark" type="button" data-modal-close>Отмена</button>
			<button class="btn btn--red" style="flex-grow: 1;" type="button" data-delete-account-confirm>Удалить аккаунт</button>
		</div>
	</div>
</div>
