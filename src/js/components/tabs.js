// Табы карточки товара
(function () {
  document.querySelectorAll('[data-tabs]').forEach((tabs) => {
    const buttons = tabs.querySelectorAll('[data-tab-btn]');
    const panels = document.querySelectorAll(`[data-tab-panel][data-tabs-for="${tabs.dataset.tabs}"]`);

    buttons.forEach((btn) => {
      btn.addEventListener('click', () => {
        const target = btn.dataset.tabBtn;

        buttons.forEach((b) => b.classList.toggle('tabs__btn--active', b === btn));
        panels.forEach((p) => p.classList.toggle('tab-panel--active', p.dataset.tabPanel === target));
      });
    });
  });
})();
