// «В корзину» в buy-box (страница товара, single-product.php) добавляет
// товар так же, как карточка в каталоге — ajax_add_to_cart/add_to_cart_button
// перехватывается штатным wc-add-to-cart.js (без перезагрузки страницы), а
// временный текст «Добавлено ✓» на кнопке даёт components/cart-feedback.js
// (слушает событие `added_to_cart` — он уже не завязан на конкретный селектор
// кнопки, поэтому отдельно подключать его сюда не нужно).
//
// Количество кнопка берёт из data-quantity — WooCommerce читает этот атрибут
// в момент клика, но buy-box даёт выбрать количество отдельным полем
// (components/quantity.js), поэтому перед кликом синхронизируем атрибут со
// значением поля. Слушатель — обычный (не капturing) и висит прямо на
// кнопке, поэтому выполняется раньше делегированного обработчика
// WooCommerce на document.body.
(function () {
  const cartBtn = document.querySelector('.buy-box__cart-btn.ajax_add_to_cart');
  if (!cartBtn) return;

  const qtyInput = document.querySelector('.buy-box [data-qty-value]');
  if (!qtyInput) return;

  cartBtn.addEventListener('click', () => {
    cartBtn.dataset.quantity = qtyInput.value || '1';
  });
})();
