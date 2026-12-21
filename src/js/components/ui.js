// Плейсхолдер поиска и кнопка поиска в мобильной шапке
(function () {
  const input = document.querySelector('[data-search-input]');
  const toggle = document.querySelector('[data-search-toggle]');

  if (input) {
    const full = input.getAttribute('placeholder');
    const short = input.dataset.placeholderSm || full;
    const mq = window.matchMedia('(max-width: 1024px)');

    const sync = () => {
      input.setAttribute('placeholder', mq.matches ? short : full);
    };

    sync();
    mq.addEventListener('change', sync);
  }

  toggle?.addEventListener('click', () => {
    input?.focus();
  });
})();

// Cookie-баннер
(function () {
  const banner = document.querySelector('[data-cookie]');

  if (!banner) return;

  const KEY = 'sv-cookie-choice';

  try {
    if (localStorage.getItem(KEY)) {
      banner.classList.add('cookie--hidden');
      return;
    }
  } catch (e) {
    // localStorage может быть недоступен — баннер просто останется видимым
  }

  banner.querySelectorAll('[data-cookie-close]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const choice = btn.dataset.cookieChoice === 'all' ? 'all' : 'necessary';

      banner.classList.add('cookie--hidden');

      try {
        localStorage.setItem(KEY, choice);
      } catch (e) {
        // запись недоступна — ничего не делаем
      }

      document.dispatchEvent(new CustomEvent('cookie-consent', { detail: { choice } }));
    });
  });
})();

// Удобный fallback для форм: после валидной отправки уводим на страницу благодарности
(function () {
  document.querySelectorAll('form[data-success-url]').forEach((form) => {
    form.addEventListener('submit', (event) => {
      if (!form.checkValidity()) return;

      const successUrl = form.dataset.successUrl || 'thank-you.html';
      const target = new URL(successUrl, window.location.href);

      if (event.submitter && event.submitter.dataset.disableRedirect === 'true') return;

      setTimeout(() => {
        window.location.href = target.toString();
      }, 120);
    });
  });
})();
