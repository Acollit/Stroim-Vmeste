// Универсальное модальное окно (форма адреса/карты в личном кабинете).
// Открытие: [data-modal-open="modal-id"] → показывает #modal-id.
// Закрытие: [data-modal-close] внутри окна, клик по оверлею или Escape.
import { disableScroll } from '../functions/disable-scroll.js';
import { enableScroll } from '../functions/enable-scroll.js';

function openModal(overlay) {
  overlay.classList.add('modal-overlay--active');
  disableScroll();
  overlay.querySelector('input, textarea, select')?.focus();
}

function closeModal(overlay) {
  overlay.classList.remove('modal-overlay--active');
  enableScroll();
}

document.querySelectorAll('[data-modal-open]').forEach((trigger) => {
  trigger.addEventListener('click', (event) => {
    const overlay = document.getElementById(trigger.dataset.modalOpen);
    if (!overlay) return;
    // Триггер может быть ссылкой <a href="..."> — не даём ей перейти по адресу.
    event.preventDefault();
    openModal(overlay);
  });
});

document.querySelectorAll('.modal-overlay').forEach((overlay) => {
  overlay.addEventListener('click', (event) => {
    if (event.target === overlay || event.target.closest('[data-modal-close]')) {
      closeModal(overlay);
    }
  });
});

document.addEventListener('keydown', (event) => {
  if (event.key !== 'Escape') return;
  document.querySelectorAll('.modal-overlay--active').forEach((overlay) => closeModal(overlay));
});

// Для программного открытия/закрытия из других компонентов (account.js)
window.starterModal = { open: openModal, close: closeModal };
