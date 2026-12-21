// «Купить в 1 клик» (buy-box__buy-now) — сразу уводит покупателя на оформление
// заказа. В теме WordPress товар (с учётом выбранной вариации) предварительно
// кладётся в реальную корзину WooCommerce через AJAX (см. inc/buy-now.php:
// wp_ajax_starter_buy_now), после чего выполняется переход на страницу
// оформления заказа. В статической вёрстке (когда window.starterBuyNow не
// определён) кнопка просто открывает checkout.html.
(function () {
  document.querySelectorAll('[data-buy-now]').forEach((btn) => {
    btn.addEventListener('click', async () => {
      // Статическая вёрстка без WordPress — сразу переходим к оформлению заказа.
      if (typeof window.starterBuyNow === 'undefined') {
        window.location.href = 'checkout.html';
        return;
      }

      const buyBox = btn.closest('.buy-box');
      const qtyInput = buyBox?.querySelector('[data-qty-value]');
      const variationInput = buyBox?.querySelector('.variation_id');
      const quantity = qtyInput ? qtyInput.value : '1';
      const variationId = variationInput ? variationInput.value : '0';

      if (variationInput && (!variationId || variationId === '0')) {
        window.alert('Сначала выберите цвет и размер.');
        return;
      }

      btn.disabled = true;

      try {
        const params = new URLSearchParams({
          action: 'starter_buy_now',
          nonce: window.starterBuyNow.nonce,
          product_id: btn.dataset.productId,
          variation_id: variationId,
          quantity,
        });

        const response = await fetch(window.starterBuyNow.ajaxUrl, { method: 'POST', body: params });
        const payload = await response.json();

        if (payload.success) {
          window.location.href = payload.data.redirect;
        } else {
          window.alert(payload.data?.message || 'Не удалось оформить заказ.');
        }
      } catch (error) {
        window.alert('Не удалось оформить заказ. Проверьте соединение и попробуйте ещё раз.');
      } finally {
        btn.disabled = false;
      }
    });
  });
})();
