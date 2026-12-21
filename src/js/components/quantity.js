// Счётчик количества товара (−/+)
(function () {
  document.querySelectorAll('[data-qty]').forEach((qty) => {
    const input = qty.querySelector('[data-qty-value]');
    const minus = qty.querySelector('[data-qty-minus]');
    const plus = qty.querySelector('[data-qty-plus]');

    if (!input) return;

    const min = Number(input.dataset.min || 1);

    const setValue = (value) => {
      input.value = String(Math.max(min, value));
    };

    minus?.addEventListener('click', () => {
      setValue(Number(input.value || min) - 1);
    });

    plus?.addEventListener('click', () => {
      setValue(Number(input.value || min) + 1);
    });

    const autosubmit = qty.hasAttribute('data-cart-autosubmit');

    input.addEventListener('change', () => {
      const parsed = parseInt(input.value, 10);
      setValue(Number.isNaN(parsed) ? min : parsed);

      if (autosubmit) {
        qty.closest('form')?.requestSubmit();
      }
    });

    if (autosubmit) {
      minus?.addEventListener('click', () => qty.closest('form')?.requestSubmit());
      plus?.addEventListener('click', () => qty.closest('form')?.requestSubmit());
    }
  });
})();
