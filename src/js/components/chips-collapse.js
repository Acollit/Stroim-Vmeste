// Сворачивает группу чипов (.chips) до одной строки, если она не помещается,
// и показывает кнопку «Показать ещё» для разворота. Используется для рядов
// категорий каталога (archive-product.php, inc/catalog-ajax.php), но работает
// с любым [data-chips-collapse] — переинициализируется после AJAX-подмены
// блока (см. window.starterInitChipsCollapse в src/js/components/catalog-ajax.js).
(function () {
  function setupChipsCollapse(root = document) {
    root.querySelectorAll('[data-chips-collapse]').forEach((wrap) => {
      const inner = wrap.querySelector('.chips');
      const toggle = wrap.querySelector('[data-chips-toggle]');

      if (!inner || !toggle) return;

      wrap.classList.remove('chips-collapse--expanded');
      inner.style.maxHeight = '';

      const firstItem = inner.querySelector('.chips__item');
      if (!firstItem) {
        toggle.hidden = true;
        return;
      }

      // Чуть больше высоты одного чипа — запас на субпиксельное округление,
      // иначе ряд, который и так помещается в одну строку, иногда ложно
      // считается переполненным.
      const lineHeight = firstItem.offsetHeight;
      const overflowing = inner.scrollHeight > lineHeight + 4;

      toggle.hidden = !overflowing;
      toggle.setAttribute('aria-expanded', 'false');
      toggle.textContent = 'Показать ещё';

      if (overflowing) {
        inner.style.maxHeight = `${lineHeight}px`;
      }
    });
  }

  document.addEventListener('DOMContentLoaded', () => setupChipsCollapse());

  document.addEventListener('click', (event) => {
    const toggle = event.target.closest('[data-chips-toggle]');
    if (!toggle) return;

    const wrap = toggle.closest('[data-chips-collapse]');
    const inner = wrap?.querySelector('.chips');
    if (!wrap || !inner) return;

    const expanded = !wrap.classList.contains('chips-collapse--expanded');
    wrap.classList.toggle('chips-collapse--expanded', expanded);
    toggle.setAttribute('aria-expanded', expanded ? 'true' : 'false');
    toggle.textContent = expanded ? 'Свернуть' : 'Показать ещё';

    const firstItem = inner.querySelector('.chips__item');
    inner.style.maxHeight = expanded || !firstItem ? '' : `${firstItem.offsetHeight}px`;
  });

  window.starterInitChipsCollapse = setupChipsCollapse;
})();
