// После успешной отправки ЛЮБОЙ формы Contact Form 7 на сайте (обратный
// звонок в модалке, B2B-заявка прямо на странице) показываем общую модалку
// подтверждения #lead-success-modal. Если форма сама была внутри модалки
// (например, обратный звонок в #callback-modal) — сначала закрываем её.
document.addEventListener('wpcf7mailsent', (event) => {
  const successModal = document.getElementById('lead-success-modal');
  if (!successModal) return;

  const ownerModal = event.target.closest('.modal-overlay');
  if (ownerModal) window.starterModal?.close(ownerModal);

  window.starterModal?.open(successModal);
});
