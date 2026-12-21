// Синхронизация кружков-свотчей цвета (.buy-box__color) со скрытым
// <select name="attribute_pa_color">, которым управляет штатный
// wc-add-to-cart-variation.js WooCommerce (пересчёт цены/наличия,
// подстановка variation_id при отправке формы — см. woocommerce/single-product/
// add-to-cart/variable.php). Сам выбор варианта, AJAX и состояние кнопки
// «В корзину» этот скрипт не трогает — только визуальная синхронизация.
(function () {
  document.querySelectorAll('[data-swatch-group]').forEach((group) => {
    const selectName = group.dataset.swatchFor;
    const select = selectName ? group.querySelector(`select[name="${selectName}"]`) : null;
    const radios = group.querySelectorAll('[data-swatch-radio]');
    const valueLabel = group.querySelector('[data-swatch-value-label]');

    if (!select || !radios.length) return;

    const labelFor = (value) => {
      const option = [...select.options].find((o) => o.value === value);
      return option ? option.textContent.trim() : '';
    };

    const setValueLabel = (value) => {
      if (!valueLabel) return;
      const name = labelFor(value);
      valueLabel.textContent = name ? ` · ${name}` : '';
    };

    radios.forEach((radio) => {
      radio.addEventListener('change', () => {
        select.value = radio.dataset.swatchValue;
        select.dispatchEvent(new Event('change', { bubbles: true }));
        setValueLabel(radio.dataset.swatchValue);
      });
    });

    // Выбор может поменяться и не через клик по кружку — например, кнопка
    // «Clear» WooCommerce сбрасывает select программно. Держим свотчи в курсе.
    select.addEventListener('change', () => {
      const match = [...radios].find((radio) => radio.dataset.swatchValue === select.value);
      radios.forEach((radio) => { radio.checked = radio === match; });
      setValueLabel(select.value);
    });
  });
})();
