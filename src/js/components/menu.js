import { disableScroll } from '../functions/disable-scroll.js';
import { enableScroll } from '../functions/enable-scroll.js';
import { getHeaderHeight } from '../functions/header-height.js';

// Мобильное меню: бургер, аккордеоны разделов и колонок подвала
(function () {
  const burger = document.querySelector('[data-burger]');
  const menu = document.querySelector('[data-menu]');
  const catalogBtn = document.querySelector('[data-catalog-btn]');

  const closeMenu = () => {
    if (!menu || !menu.classList.contains('mobile-menu--active')) return;

    burger?.classList.remove('burger--active');
    burger?.setAttribute('aria-expanded', 'false');
    burger?.setAttribute('aria-label', 'Открыть меню');
    menu.classList.remove('mobile-menu--active');
    enableScroll();
  };

  const openMenu = () => {
    if (!menu) return;

    getHeaderHeight();
    burger?.classList.add('burger--active');
    burger?.setAttribute('aria-expanded', 'true');
    burger?.setAttribute('aria-label', 'Закрыть меню');
    menu.classList.add('mobile-menu--active');
    disableScroll();
  };

  burger?.addEventListener('click', () => {
    if (menu?.classList.contains('mobile-menu--active')) {
      closeMenu();
    } else {
      openMenu();
    }
  });

  // на планшете и мобильном кнопка «Каталог» открывает то же меню вместо перехода по ссылке
  catalogBtn?.addEventListener('click', (e) => {
    if (window.matchMedia('(max-width: 1024px)').matches) {
      e.preventDefault();
      openMenu();
    }
  });

  menu?.querySelectorAll('a').forEach((link) => {
    link.addEventListener('click', closeMenu);
  });

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') closeMenu();
  });

  window.addEventListener('resize', () => {
    if (window.matchMedia('(min-width: 1025px)').matches) closeMenu();
  });
})();

// Аккордеоны: меню каталога, колонки подвала, панель фильтров каталога.
// Открытие/закрытие — через делегированный клик на document (работает и для
// аккордеонов, добавленных в DOM уже после загрузки страницы, например после
// AJAX-подмены списка фильтров — см. window.starterInitAccordion в
// src/js/components/catalog-ajax.js), а setupAccordion() нужен только чтобы
// проставить aria-controls/id на вновь добавленных аккордеонах.
(function () {
  let accordionId = 0;

  function setupAccordion(root = document) {
    root.querySelectorAll('[data-accordion]').forEach((item) => {
      const btn = item.querySelector('[data-accordion-btn]');
      const body = item.querySelector('[data-accordion-body]');

      if (!btn || !body) return;

      if (!body.id) {
        body.id = `accordion-${++accordionId}`;
      }

      btn.setAttribute('aria-controls', body.id);
    });
  }

  document.addEventListener('DOMContentLoaded', () => setupAccordion());

  document.addEventListener('click', (event) => {
    const btn = event.target.closest('[data-accordion-btn]');
    if (!btn) return;

    const isOpen = btn.getAttribute('aria-expanded') === 'true';
    btn.setAttribute('aria-expanded', String(!isOpen));
  });

  window.starterInitAccordion = setupAccordion;
})();
