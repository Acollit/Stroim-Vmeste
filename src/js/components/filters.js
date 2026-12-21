import { disableScroll } from '../functions/disable-scroll.js';
import { enableScroll } from '../functions/enable-scroll.js';

// Выдвижная панель фильтров (планшет и мобайл)
(function () {
  const panel = document.querySelector('[data-filters-panel]');
  const openBtn = document.querySelector('[data-filters-open]');
  const closeBtn = document.querySelector('[data-filters-close]');

  if (!panel || !openBtn) return;

  const open = () => {
    panel.classList.add('filters-panel--active');
    disableScroll();
  };

  const close = () => {
    panel.classList.remove('filters-panel--active');
    enableScroll();
  };

  openBtn.addEventListener('click', open);
  closeBtn?.addEventListener('click', close);

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') close();
  });

  window.addEventListener('resize', () => {
    if (window.matchMedia('(min-width: 1025px)').matches) close();
  });
})();

// Сортировка и «товаров на странице» в каталоге — отправляют форму фильтров сразу при выборе.
// На WP-страницах каталога это уже делает catalog-ajax.js (без перезагрузки страницы) —
// там, где window.starterCatalog есть, этот обычный submit-фоллбэк не нужен.
(function () {
  if (typeof window.starterCatalog !== 'undefined') return;

  document.querySelectorAll('[data-filter-autosubmit]').forEach((field) => {
    field.addEventListener('change', () => {
      field.form?.submit();
    });
  });
})();
