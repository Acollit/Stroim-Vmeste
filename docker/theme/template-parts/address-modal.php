<?php

defined( 'ABSPATH' ) || exit;
?>
<div class="modal-overlay" id="address-modal" data-modal-overlay>
	<div class="modal" role="dialog" aria-modal="true" aria-labelledby="address-modal-title">
		<div class="modal__head">
			<div class="modal__title-group">
				<h2 class="modal__title" id="address-modal-title" data-address-modal-title>Новый адрес доставки</h2>
				<p class="modal__desc">Сохранённый адрес можно будет выбрать при оформлении заказа.</p>
			</div>
			<button class="modal__close btn-reset" type="button" data-modal-close aria-label="Закрыть">
				<img src="<?php echo esc_url( get_theme_file_uri( 'dist/img/icon-close.svg' ) ); ?>" width="20" height="20" alt="">
			</button>
		</div>

		<form data-address-form>
			<div class="modal__body">
				<div class="modal__field">
					<label class="modal__label" for="address-field-title">Название адреса</label>
					<input class="modal__input" type="text" id="address-field-title" name="title" placeholder="Например, «Дом» или «Объект»" required>
					<p class="modal__hint">Чтобы отличать адреса в списке</p>
				</div>

				<div class="modal__field">
					<label class="modal__label" for="address-field-street">Адрес</label>
					<input class="modal__input" type="text" id="address-field-street" name="address" placeholder="Город, улица, дом" required>
				</div>

				<div class="modal__row">
					<div class="modal__field">
						<label class="modal__label" for="address-field-flat">Квартира или офис</label>
						<input class="modal__input" type="text" id="address-field-flat" name="flat" placeholder="— необязательно">
					</div>
					<div class="modal__field">
						<label class="modal__label" for="address-field-floor">Этаж</label>
						<input class="modal__input" type="text" id="address-field-floor" name="floor" placeholder="— необязательно">
					</div>
				</div>

				<div class="modal__row">
					<div class="modal__field">
						<label class="modal__label" for="address-field-contact-name">Получатель</label>
						<input class="modal__input" type="text" id="address-field-contact-name" name="contactName" placeholder="Имя и фамилия" required>
					</div>
					<div class="modal__field">
						<label class="modal__label" for="address-field-contact-phone">Телефон получателя</label>
						<input class="modal__input" type="tel" id="address-field-contact-phone" name="contactPhone" placeholder="+7 ___ ___-__-__" required>
					</div>
				</div>

				<div class="modal__field">
					<label class="modal__label" for="address-field-comment">Комментарий для водителя</label>
					<input class="modal__input" type="text" id="address-field-comment" name="comment" placeholder="— необязательно">
				</div>

				<label class="checkbox">
					<input class="checkbox__input" type="checkbox" name="isDefault">
					<span class="checkbox__box"></span>
					<span class="checkbox__label">Сделать адресом по умолчанию</span>
				</label>
			</div>

			<div class="modal__footer">
				<button class="btn btn--outline-dark" type="button" data-modal-close>Отмена</button>
				<button class="btn btn--red" type="submit" style="flex-grow: 1">Сохранить адрес</button>
			</div>
		</form>
	</div>
</div>
