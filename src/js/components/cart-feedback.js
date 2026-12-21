// Обратная связь на кнопке «В корзину» карточки товара (.product__buy — см.
// template-parts/product-card.php). Сам ajax-запрос и обновление счётчика
// корзины в шапке делает штатный wc-add-to-cart.js (кнопка уже помечена
// классами ajax_add_to_cart/add_to_cart_button); нам остаётся только
// подхватить событие `added_to_cart`, которое WooCommerce кидает на
// document.body через jQuery, и на пару секунд подменить текст кнопки.
(function () {
  if (typeof window.jQuery === 'undefined') return;

  const FEEDBACK_TEXT = 'Добавлено ✓';
  const FEEDBACK_DURATION = 1800;

  window.jQuery(document.body).on('added_to_cart', (event, fragments, cartHash, $button) => {
    const button = $button?.[0];
    if (!button) return;

    if (button.dataset.feedbackTimeout) {
      window.clearTimeout(Number(button.dataset.feedbackTimeout));
    } else {
      button.dataset.originalText = button.textContent;
    }

    button.textContent = FEEDBACK_TEXT;
    button.classList.add('is-added');

    const timeoutId = window.setTimeout(() => {
      button.textContent = button.dataset.originalText || button.textContent;
      button.classList.remove('is-added');
      delete button.dataset.feedbackTimeout;
      delete button.dataset.originalText;
    }, FEEDBACK_DURATION);

    button.dataset.feedbackTimeout = String(timeoutId);
  });
})();
