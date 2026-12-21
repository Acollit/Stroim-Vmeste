// Таб «Отзывы» карточки товара: раскрытие формы отзыва кнопкой «Написать отзыв»
// и показ отзывов, скрытых сверх лимита (кнопка «Показать ещё …»).
(function () {
  document.querySelectorAll('[data-review-toggle]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const target = document.getElementById(btn.dataset.reviewToggle);
      if (!target) return;

      target.classList.toggle('is-hidden');

      if (!target.classList.contains('is-hidden')) {
        target.scrollIntoView({ behavior: 'smooth', block: 'center' });
      }
    });
  });

  document.querySelectorAll('[data-review-more]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const panel = btn.closest('[data-tab-panel]');
      panel?.querySelectorAll('.review-card.is-hidden').forEach((card) => card.classList.remove('is-hidden'));
      btn.closest('.review-more')?.remove();
    });
  });
})();
