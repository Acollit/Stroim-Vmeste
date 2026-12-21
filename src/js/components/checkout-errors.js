// Показ ошибок валидации на странице оформления заказа под нужными полями
// вместо стандартного списка WooCommerce `<ul class="woocommerce-error">`
// наверху формы. Сама отправка формы уже идёт через ajax (штатный
// assets/js/frontend/checkout.js, подключается ядром на странице оформления
// заказа) — страница не перезагружается ни при ошибке, ни при успехе.
//
// Для обычных полей (имя, телефон, email, адрес и т. п.) WooCommerce 11.x уже
// сам выводит сообщение под полем через show_inline_errors() — она вызывается
// в checkout.js рядом с submit_error() и создаёт `<p class="checkout-inline-
// -error-message">`, привязанный к полю через aria-describedby. Повторять эту
// логику не нужно, только оформить её в фирменном стиле (см. _checkout.scss)
// и убрать общий список наверху формы. Сами достраиваем только то, что
// show_inline_errors() не показывает: чекбокс согласия (его обёртка —
// .order-summary__agreement, а не .form-row, по которому ищет WooCommerce) и
// ошибки без привязки к конкретному полю (способ доставки/оплаты).
(function () {
  if (typeof window.jQuery === 'undefined') return;

  const form = document.querySelector('form.checkout');
  if (!form) return;

  const agreementBox = form.querySelector('.order-summary__agreement');

  function clearExtraErrors() {
    form.querySelectorAll('.checkout-step__general-error').forEach((el) => el.remove());
    agreementBox?.querySelector('.checkout-step__field-error')?.remove();
    agreementBox?.classList.remove('has-error');
  }

  window.jQuery(document.body).on('checkout_error', (event, errorMessageHtml) => {
    clearExtraErrors();
    form.querySelectorAll('.woocommerce-NoticeGroup-checkout, .woocommerce-error').forEach((el) => el.remove());

    const items = new DOMParser().parseFromString(errorMessageHtml || '', 'text/html').querySelectorAll('li[data-id], li:not([data-id])');
    const generalMessages = [];

    items.forEach((li) => {
      const fieldId = li.getAttribute('data-id');
      li.querySelector('strong')?.remove();
      const message = li.textContent.trim().replace(/^[\s–—:-]+/, '');

      if (fieldId === 'terms' && agreementBox) {
        agreementBox.classList.add('has-error');
        const errorEl = document.createElement('p');
        errorEl.className = 'checkout-step__field-error';
        errorEl.textContent = message;
        agreementBox.appendChild(errorEl);
        return;
      }

      // Обычные поля формы (billing_*, order_comments) уже получили своё
      // сообщение от show_inline_errors() — им наш блок не нужен. Сюда
      // попадают только ошибки без поля вроде способа доставки/оплаты.
      if (!fieldId || !form.querySelector(`#${CSS.escape(fieldId)}_field`)) {
        generalMessages.push(message);
      }
    });

    if (generalMessages.length) {
      const generalBox = document.createElement('div');
      generalBox.className = 'checkout-step__general-error';
      generalBox.innerHTML = generalMessages.map((message) => `<p>${message}</p>`).join('');
      form.prepend(generalBox);
    }

    form.querySelector('.woocommerce-invalid, .has-error, .checkout-step__general-error')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
  });

  window.jQuery(document.body).on('checkout_place_order', clearExtraErrors);
})();
