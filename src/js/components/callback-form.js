const form = document.querySelector('[data-callback-form]');

if (form) {
  const status = form.querySelector('[data-callback-status]');
  const submitButton = form.querySelector('[type="submit"]');

  form.addEventListener('submit', async (event) => {
    event.preventDefault();

    if (!form.reportValidity()) return;

    submitButton.disabled = true;
    status.removeAttribute('data-error');
    status.textContent = 'Отправляем заявку…';

    try {
      const response = await fetch(form.action, {
        method: 'POST',
        body: new FormData(form),
      });
      const result = await response.json();

      if (!response.ok || result.status !== 'success') {
        status.dataset.error = 'true';
        status.textContent = result.message || 'Не удалось отправить заявку. Попробуйте ещё раз.';
        return;
      }

      form.reset();
      status.textContent = '';

      const callbackModal = form.closest('.modal-overlay');
      const successModal = document.getElementById('lead-success-modal');

      if (callbackModal && successModal && window.starterModal) {
        window.starterModal.close(callbackModal);
        window.starterModal.open(successModal);
      } else {
        status.textContent = 'Спасибо! Заявка отправлена, мы перезвоним вам в рабочее время.';
      }
    } catch (error) {
      status.dataset.error = 'true';
      status.textContent = error instanceof Error
        ? `Не удалось отправить заявку: ${error.message}`
        : 'Не удалось отправить заявку. Проверьте подключение и попробуйте ещё раз.';
    } finally {
      submitButton.disabled = false;
    }
  });
}
