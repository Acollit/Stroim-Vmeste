import { getAccountApiBase, getAccountNonce, normalizeWpUser, setAccountNonce } from '../utils/account-api.js';
import { getImageUrl } from '../utils/assets.js';
import { getWooCommerceCartButton } from '../utils/woocommerce-cart.js';

const ACCOUNT_STORAGE = {
  users: 'stroim-account-users',
  currentUserId: 'stroim-account-current-user',
  orders: 'stroim-account-orders',
  favorites: 'stroim-account-favorites',
  notifications: 'stroim-account-notifications',
  settings: 'stroim-account-settings',
};

const IS_DEVELOPMENT = import.meta.env.DEV;

const DEFAULT_USERS = IS_DEVELOPMENT ? [
  {
    id: 'demo-user',
    type: 'individual',
    name: 'Андрей Марканич',
    phone: '+7 920 340-12-08',
    email: 'marka@mail.ru',
    password: '12345678',
    birthday: '17.09.1990',
    company: null,
    legalName: '',
    status: 'active',
    agreement: true,
  },
] : [];

const DEFAULT_ORDERS = IS_DEVELOPMENT ? [
  {
    id: '12480',
    date: '14 августа 2026',
    status: 'В сборке',
    kind: 'progress',
    items: 4,
    address: 'Самовывоз · Рабфаковская, 17',
    term: 'Готов сегодня после 15:00',
    total: '40 072 ₽',
  },
  {
    id: '12431',
    date: '2 августа 2026',
    status: 'Выполнен',
    kind: 'done',
    items: 2,
    address: 'Доставка · Иваново, ул. Лежневская, 114',
    term: 'Получен 4 августа',
    total: '18 640 ₽',
  },
  {
    id: '12388',
    date: '21 июля 2026',
    status: 'Ожидает оплаты',
    kind: 'pending',
    items: 3,
    address: 'Самовывоз · пр-д Красных Зорь, 2а к 3',
    term: 'Счёт действителен до 25 июля',
    total: '6 210 ₽',
  },
] : [];

const DEFAULT_FAVORITES = [];

const DEFAULT_NOTIFICATIONS = {
  'status-order': { sms: true, email: true, push: true },
  'price-drop': { sms: false, email: true, push: true },
  'promotions': { sms: false, email: true, push: false },
  'new-goods': { sms: false, email: false, push: true },
  'invoice-ready': { sms: true, email: true, push: false },
};

const DEFAULT_SETTINGS = {
  showDiscountPrice: true,
  hideOutOfStock: false,
  saveHistory: true,
};

function readStorage(key, fallback) {
  try {
    const raw = localStorage.getItem(key);
    if (raw === null) {
      return fallback;
    }
    return JSON.parse(raw);
  } catch (error) {
    return fallback;
  }
}

async function apiRequest(endpoint, options = {}) {
  const url = `${getAccountApiBase()}${endpoint}`;
  const { headers: requestHeaders, withNonce = true, ...requestOptions } = options;
  const nonce = withNonce ? getAccountNonce() : '';

  const response = await fetch(url, {
    credentials: 'include',
    ...requestOptions,
    headers: {
      'Content-Type': 'application/json',
      ...(nonce ? { 'X-WP-Nonce': nonce } : {}),
      ...(requestHeaders || {}),
    },
  });

  const contentType = response.headers.get('content-type') || '';
  const payload = contentType.includes('application/json') ? await response.json() : await response.text();

  if (!response.ok) {
    const message = payload && typeof payload === 'object' && payload.message ? payload.message : 'Ошибка сервера';
    const error = new Error(message);
    error.status = response.status;
    error.code = payload && typeof payload === 'object' ? payload.code : '';
    throw error;
  }

  return payload;
}

function ensureUserInStorage(user) {
  const normalizedUser = normalizeWpUser(user);
  const users = getUsers();
  const index = users.findIndex((entry) =>
    entry.id === normalizedUser.id ||
    (entry.email && normalizedUser.email && entry.email === normalizedUser.email) ||
    (entry.phone && normalizedUser.phone && entry.phone === normalizedUser.phone)
  );

  if (index === -1) {
    users.unshift(normalizedUser);
  } else {
    users[index] = { ...users[index], ...normalizedUser };
  }

  saveUsers(users);
  setCurrentUser(normalizedUser.id);
  return normalizedUser;
}

// На WP относительный 'login.html' — несуществующий маршрут (404): на этом
// шаблоне реальный кабинет живёт по /my-account/. window.starterAccount
// есть только в WP-разметке (localize-скрипт, см. inc/assets.php) — в
// статическом макете его нет, там и остаётся исходное поведение.
function resolveLoginUrl() {
  return window.starterAccount?.accountUrl || 'login.html';
}

function resolveOrdersUrl() {
  return window.starterAccount?.ordersUrl || 'account-orders.html';
}

function hasWpLoggedInCookie() {
  // WordPress всегда ставит wordpress_logged_in_* с httponly=true
  // (wp_set_auth_cookie() в wp-includes/pluggable.php) — из document.cookie
  // эта кука не видна никогда, так что сама по себе эта проверка не работает
  // и раньше не ловила вообще ни одного реального логина (отсюда и
  // бесконечный редирект сразу после регистрации: /me никогда не вызывался,
  // JS считал пользователя гостем, хотя PHP видел его авторизованным).
  // window.starterAccount.nonce — надёжный сигнал взамен: сервер кладёт его
  // в разметку только когда is_user_logged_in() (см. inc/assets.php,
  // starter_localize_account_nonce()).
  return /(?:^|; )wordpress_logged_in_/.test(document.cookie) || Boolean(window.starterAccount?.nonce);
}

async function syncSessionFromWp() {
  // Без признака авторизации WP запрос заведомо вернёт 401 — не дёргаем API
  // на каждой странице у гостей (это большинство трафика), чтобы не
  // засорять консоль/сеть лишними ошибками.
  if (hasWpLoggedInCookie()) {
    try {
      // Nonce обязателен: без него WP отклоняет cookie-авторизованный запрос
      // как rest_cookie_invalid_nonce ещё до permission_callback /me (см.
      // account-api.js, getAccountNonce() — там же бутстрап-значение из
      // starterAccount для самого первого запроса на свежей странице).
      const payload = await apiRequest('/me');

      if (payload && payload.success && payload.user) {
        setAccountNonce(payload.nonce);
        return ensureUserInStorage(payload.user);
      }
    } catch (error) {
      setAccountNonce(null);
    }
  }

  const currentUser = getCurrentUser();
  if (currentUser?.backend === 'wordpress') {
    setCurrentUser(null);
    return null;
  }

  return currentUser;
}

function writeStorage(key, value) {
  try {
    localStorage.setItem(key, JSON.stringify(value));
  } catch (error) {
    // localStorage может быть недоступен
  }
}

function accountDataKey(name) {
  const userId = getCurrentUser()?.id || 'demo-user';
  return `stroim-account-data:${encodeURIComponent(userId)}:${name}`;
}

function readAccountData(name, fallback) {
  return readStorage(accountDataKey(name), fallback);
}

function writeAccountData(name, value) {
  writeStorage(accountDataKey(name), value);
}

function getCartItems() {
  return readAccountData('cart', []);
}

function addItemsToCart(items) {
  const cart = getCartItems();

  items.forEach((item) => {
    const existing = cart.find((entry) => entry.id === item.id);
    if (existing) {
      existing.quantity += item.quantity || 1;
    } else {
      cart.push({ ...item, quantity: item.quantity || 1 });
    }
  });

  writeAccountData('cart', cart);
}

function ensureSeedData() {
  let users = getUsers();
  if (IS_DEVELOPMENT && users.length === 0) {
    users = DEFAULT_USERS;
  }
  if (!IS_DEVELOPMENT) {
    users = users.filter((user) => user.backend === 'wordpress');
  }
  saveUsers(users);

  const currentUserId = localStorage.getItem(ACCOUNT_STORAGE.currentUserId);
  if (!IS_DEVELOPMENT && currentUserId && !users.some((user) => user.id === currentUserId)) {
    setCurrentUser(null);
  }

  const orders = readStorage(ACCOUNT_STORAGE.orders, DEFAULT_ORDERS);
  if (!Array.isArray(orders) || orders.length === 0) {
    writeStorage(ACCOUNT_STORAGE.orders, DEFAULT_ORDERS);
  }

  const favorites = readStorage(ACCOUNT_STORAGE.favorites, DEFAULT_FAVORITES);
  if (!Array.isArray(favorites) || favorites.length === 0) {
    writeStorage(ACCOUNT_STORAGE.favorites, DEFAULT_FAVORITES);
  }

  const notifications = readStorage(ACCOUNT_STORAGE.notifications, DEFAULT_NOTIFICATIONS);
  if (!notifications || typeof notifications !== 'object') {
    writeStorage(ACCOUNT_STORAGE.notifications, DEFAULT_NOTIFICATIONS);
  }

  const settings = readStorage(ACCOUNT_STORAGE.settings, DEFAULT_SETTINGS);
  if (!settings || typeof settings !== 'object') {
    writeStorage(ACCOUNT_STORAGE.settings, DEFAULT_SETTINGS);
  }

  // Не создаём активную сессию автоматически: вход происходит только после логина.
}

function getUsers() {
  const users = readStorage(ACCOUNT_STORAGE.users, DEFAULT_USERS);
  if (!Array.isArray(users)) return [];

  return users.map((entry) => {
    const safeUser = { ...entry };
    delete safeUser.password;

    const demoUser = IS_DEVELOPMENT ? DEFAULT_USERS.find((user) => user.id === safeUser.id) : null;
    return demoUser ? { ...demoUser, ...safeUser } : safeUser;
  });
}

function getCurrentUser() {
  const currentUserId = localStorage.getItem(ACCOUNT_STORAGE.currentUserId);
  const users = getUsers();

  if (!currentUserId) {
    return null;
  }

  return users.find((user) => user.id === currentUserId) || null;
}

function setCurrentUser(userId) {
  if (!userId) {
    localStorage.removeItem(ACCOUNT_STORAGE.currentUserId);
    return;
  }

  localStorage.setItem(ACCOUNT_STORAGE.currentUserId, userId);
}

function saveUsers(users) {
  writeStorage(ACCOUNT_STORAGE.users, users.map((user) => {
    const safeUser = { ...user };
    delete safeUser.password;
    return safeUser;
  }));
}

function updateCurrentUser(patch) {
  const users = getUsers();
  const currentUser = getCurrentUser();

  if (!currentUser) {
    return null;
  }

  const nextUser = { ...currentUser, ...patch };
  const index = users.findIndex((user) => user.id === currentUser.id);

  if (index === -1) {
    users.push(nextUser);
  } else {
    users[index] = nextUser;
  }

  saveUsers(users);
  setCurrentUser(nextUser.id);
  return nextUser;
}

async function logout() {
  try {
    await apiRequest('/logout', { method: 'POST' });
  } catch (error) {
    // Даже если запрос не выполнился, чистим локальную сессию.
  }

  setAccountNonce(null);
  setCurrentUser(null);
}

function getInitials(name) {
  if (!name) return 'A';

  const letters = name
    .trim()
    .split(/\s+/)
    .filter(Boolean)
    .slice(0, 2)
    .map((part) => part[0].toUpperCase())
    .join('');

  return letters || 'A';
}

function findFormSubmitButton(textFragment) {
  return [...document.querySelectorAll('button')].find((button) =>
    button.textContent && button.textContent.toLowerCase().includes(textFragment.toLowerCase())
  );
}

function showNotice(message) {
  if (typeof window !== 'undefined' && window.alert) {
    window.alert(message);
  }
}

function bindPasswordToggle() {
  document.querySelectorAll('.form-field__toggle').forEach((button) => {
    button.addEventListener('click', () => {
      const input = button.closest('.form-field__input-wrap')?.querySelector('input');
      if (!input) return;

      const isPassword = input.type === 'password';
      input.type = isPassword ? 'text' : 'password';
      button.setAttribute('aria-label', isPassword ? 'Скрыть пароль' : 'Показать пароль');

      const icon = button.querySelector('img');
      if (icon) {
        icon.src = getImageUrl(isPassword ? 'icon-eye-open.svg' : 'icon-eye-closed.svg', window.starterAssets?.imgBase);
      }
    });
  });
}

function updateHeaderAccountState() {
  const loginLink = document.querySelector('.header__action--login');
  const user = getCurrentUser();

  if (loginLink) {
    const isStaticAccountLink = /^(?:login|account-orders)\.html(?:[?#].*)?$/.test(loginLink.getAttribute('href') || '');
    const label = loginLink.querySelector('.header__action-label');
    if (isStaticAccountLink) {
      loginLink.href = user ? 'account-orders.html' : 'login.html';
    }
    if (label) label.textContent = user ? 'Кабинет' : 'Войти';
  }

  document.querySelectorAll('.mobile-menu__auth-btn').forEach((link) => {
    const href = link.getAttribute('href') || '';
    const isStaticAccountLink = /^(?:login|account-orders)\.html(?:[?#].*)?$/.test(href);
    const isWpAccountLink = /\/my-account\/?(?:[?#].*)?$/.test(href);
    if (!isStaticAccountLink && !isWpAccountLink) return;

    if (isStaticAccountLink) {
      link.href = user ? 'account-orders.html' : 'login.html';
    }
    link.textContent = user ? 'Кабинет' : 'Войти';
  });
}

// На WP-страницах .account-menu__profile рендерит сам PHP
// (woocommerce/myaccount/navigation.php, wp_get_current_user() — свежие
// данные из базы на каждый запрос). Раньше JS после загрузки страницы
// переписывал его данными из localStorage-кэша (stroim-account-users),
// который обновляется только после асинхронного /me и может отставать от
// реальных данных (если их поменяли в wp-admin или с другого устройства) —
// отсюда «мигание» и старые имя/телефон/email в кабинете. data-static-demo
// ограничивает это только статическим макетом (dist/account-*.html), где
// PHP-разметки нет и localStorage — единственный источник данных.
function updateAccountMenu() {
  const user = getCurrentUser();
  if (!user) return;

  document.querySelectorAll('.account-menu__profile[data-static-demo]').forEach((profile) => {
    const avatar = profile.querySelector('.account-menu__avatar');
    const name = profile.querySelector('.account-menu__name');
    const contact = profile.querySelector('.account-menu__contact');

    if (avatar) avatar.textContent = getInitials(user.name || user.company || user.email || 'A');
    if (name) name.textContent = user.name || user.company || 'Пользователь';
    if (contact) {
      const contactText = user.company ? `${user.phone} · ${user.email}` : `${user.phone} · ${user.email}`;
      contact.textContent = contactText;
    }
  });
}

function initLoginPage() {
  const loginButton = document.querySelector('.auth-card__submit');
  const usernameInput = document.querySelector('#login-username');
  const passwordInput = document.querySelector('#login-password');

  if (!loginButton || !usernameInput || !passwordInput) return;

  loginButton.addEventListener('click', async () => {
    const loginValue = usernameInput.value.trim();
    const password = passwordInput.value.trim();

    if (!loginValue || !password) {
      showNotice('Введите логин и пароль');
      return;
    }

    try {
      const payload = await apiRequest('/login', {
        method: 'POST',
        body: JSON.stringify({ username: loginValue, password }),
      });

      setAccountNonce(null);
      ensureUserInStorage(payload.user || payload);
      window.location.href = resolveOrdersUrl();
    } catch (error) {
      const demoUser = !IS_DEVELOPMENT || error.status ? null : getUsers().find((entry) => {
        const loginMatches = entry.email === loginValue || entry.phone === loginValue;
        return loginMatches && entry.password === password;
      });

      if (demoUser) {
        setCurrentUser(demoUser.id);
        window.location.href = resolveOrdersUrl();
        return;
      }

      showNotice(error.message || 'Не удалось войти. Проверьте соединение и попробуйте ещё раз.');
    }
  });
}

function initRegisterPage() {
  const regTypeIndividual = document.querySelector('#reg-type-individual');
  const regTypeLegal = document.querySelector('#reg-type-legal');
  const legalFields = document.querySelectorAll('.register-fields--legal, .register-notice--legal, .benefits-panel--legal');
  const individualFields = document.querySelectorAll('.register-fields--individual, .register-submit--individual, .benefits-panel--individual');

  const syncType = () => {
    const isLegal = regTypeLegal && regTypeLegal.checked;

    legalFields.forEach((element) => {
      element.style.display = isLegal ? '' : 'none';
    });

    individualFields.forEach((element) => {
      element.style.display = isLegal ? 'none' : '';
    });
  };

  regTypeIndividual?.addEventListener('change', syncType);
  regTypeLegal?.addEventListener('change', syncType);
  syncType();

  const submitButtons = document.querySelectorAll('.register-submit--individual, .register-submit--legal');
  if (!submitButtons.length) return;

  submitButtons.forEach((submitButton) => {
    submitButton.addEventListener('click', async () => {
      const isLegal = Boolean(regTypeLegal?.checked);
      const user = {
        id: `user-${Date.now()}`,
        type: isLegal ? 'legal' : 'individual',
        name: isLegal ? (document.querySelector('#reg-contact')?.value.trim() || '') : (document.querySelector('#reg-name')?.value.trim() || ''),
        phone: isLegal ? (document.querySelector('#reg-company-phone')?.value.trim() || '') : (document.querySelector('#reg-phone')?.value.trim() || ''),
        email: isLegal ? (document.querySelector('#reg-company-email')?.value.trim() || '') : (document.querySelector('#reg-email')?.value.trim() || ''),
        password: isLegal ? (document.querySelector('#reg-company-password')?.value || '') : (document.querySelector('#reg-password')?.value || ''),
        company: isLegal ? (document.querySelector('.auth-card__lookup-value')?.textContent.trim() || '') : null,
        legalName: isLegal ? (document.querySelector('#reg-inn')?.value.trim() || '') : '',
        status: isLegal ? 'awaiting-review' : 'active',
        agreement: document.querySelector('#reg-agreement')?.checked ?? false,
      };

      if (!user.name || !user.phone || !user.password || !user.agreement || (isLegal && (!user.email || !user.legalName))) {
        showNotice('Заполните обязательные поля и подтвердите согласие');
        return;
      }

      if (user.password.length < 8) {
        showNotice('Пароль должен содержать минимум 8 символов');
        return;
      }

      try {
        const payload = await apiRequest('/register', {
          method: 'POST',
          body: JSON.stringify({
            type: user.type,
            name: user.name,
            phone: user.phone,
            email: user.email,
            password: user.password,
            company: user.company,
            inn: user.legalName,
            agreement: user.agreement,
          }),
        });

        setAccountNonce(null);
        ensureUserInStorage(payload.user);
      } catch (error) {
        showNotice(error.message || 'Не удалось зарегистрироваться. Проверьте соединение и попробуйте ещё раз.');
        return;
      }

      showNotice(isLegal ? 'Заявка отправлена. Менеджер проверит реквизиты.' : 'Регистрация завершена. Личный кабинет открыт.');
      window.location.href = 'account-profile.html';
    });
  });
}

function initWcAuthForms() {
  const registerForm = document.querySelector('.woocommerce-form-register');
  if (!registerForm) return;

  const typeLegal = document.querySelector('#reg-type-legal');
  const accountTypeField = document.querySelector('#reg-account-type');
  const emailField = document.querySelector('#reg-real-email');
  const passwordField = document.querySelector('#reg-real-password');

  registerForm.addEventListener('submit', () => {
    const isLegal = Boolean(typeLegal?.checked);
    if (accountTypeField) accountTypeField.value = isLegal ? 'legal' : 'individual';

    const emailSource = document.querySelector(isLegal ? '#reg-company-email' : '#reg-email');
    const passwordSource = document.querySelector(isLegal ? '#reg-company-password' : '#reg-password');
    if (emailField) emailField.value = emailSource?.value || '';
    if (passwordField) passwordField.value = passwordSource?.value || '';
  });
}

function initProfilePage() {
  const user = getCurrentUser();
  if (!user) return;

  const nameField = document.querySelector('#profile-name');
  const birthdayField = document.querySelector('#profile-birthday');
  const phoneField = document.querySelector('#profile-phone');
  const emailField = document.querySelector('#profile-email');

  if (nameField) nameField.value = user.name || '';
  if (birthdayField) birthdayField.value = user.birthday || '';
  if (phoneField) phoneField.value = user.phone || '';
  if (emailField) emailField.value = user.email || '';

  const saveButton = findFormSubmitButton('сохранить изменения');
  saveButton?.addEventListener('click', async () => {
    const patch = {
      name: nameField?.value?.trim() || user.name,
      birthday: birthdayField?.value?.trim() || user.birthday || '',
      phone: phoneField?.value?.trim() || user.phone,
      email: emailField?.value?.trim() || user.email,
    };

    let nextUser;
    if (user.backend === 'wordpress') {
      try {
        const payload = await apiRequest('/profile', {
          method: 'PATCH',
          body: JSON.stringify(patch),
        });
        nextUser = ensureUserInStorage(payload.user);
      } catch (error) {
        showNotice(error.message || 'Не удалось сохранить изменения');
        return;
      }
    } else {
      nextUser = updateCurrentUser(patch);
    }

    if (nextUser) {
      updateAccountMenu();
      showNotice('Изменения сохранены');
    }
  });

  const cancelButton = findFormSubmitButton('отменить');
  cancelButton?.addEventListener('click', () => {
    if (nameField) nameField.value = user.name || '';
    if (birthdayField) birthdayField.value = user.birthday || '';
    if (phoneField) phoneField.value = user.phone || '';
    if (emailField) emailField.value = user.email || '';
    const currentPasswordField = document.querySelector('#profile-current-password');
    const newPasswordField = document.querySelector('#profile-new-password');
    if (currentPasswordField) currentPasswordField.value = '';
    if (newPasswordField) newPasswordField.value = '';
    showNotice('Несохранённые изменения отменены');
  });

  const passwordButton = findFormSubmitButton('обновить пароль');
  passwordButton?.addEventListener('click', async () => {
    const currentPassword = document.querySelector('#profile-current-password')?.value || '';
    const newPassword = document.querySelector('#profile-new-password')?.value || '';

    if (!currentPassword || !newPassword) {
      showNotice('Введите текущий и новый пароль');
      return;
    }

    if (user.backend === 'wordpress') {
      try {
        const payload = await apiRequest('/password', {
          method: 'POST',
          body: JSON.stringify({ current_password: currentPassword, new_password: newPassword }),
        });
        setAccountNonce(null);
        const session = await apiRequest('/me', { withNonce: false });
        setAccountNonce(session.nonce);
        ensureUserInStorage(session.user);
        showNotice('Пароль обновлён');
      } catch (error) {
        showNotice(error.message || 'Не удалось обновить пароль');
      }
      return;
    }

    showNotice('Не удалось подтвердить аккаунт на сервере. Войдите повторно и попробуйте ещё раз.');
  });

  // Открытие модалки подтверждения — через [data-modal-open="delete-account-modal"]
  // на самой кнопке (см. components/modal.js), само удаление — по клику на
  // кнопку подтверждения внутри модалки.
  const confirmButton = document.querySelector('[data-delete-account-confirm]');
  confirmButton?.addEventListener('click', async () => {
    confirmButton.disabled = true;

    if (user.backend === 'wordpress') {
      try {
        await apiRequest('/account', { method: 'DELETE' });
      } catch (error) {
        confirmButton.disabled = false;
        showNotice(error.message || 'Не удалось удалить аккаунт');
        return;
      }

      window.location.href = resolveLoginUrl();
      return;
    }

    const users = getUsers().filter((entry) => entry.id !== user.id);
    saveUsers(users);
    logout();
    window.location.href = resolveLoginUrl();
  });
}

// Та же обратная связь на кнопке «В корзину», что у каталога и buy-box
// (см. components/cart-feedback.js) — но там это слушатель события
// WooCommerce `added_to_cart`, а тут отдельная симуляция корзины без
// бэкенда, поэтому подменяем текст кнопки прямо по клику.
function showCartFeedback(button) {
  const FEEDBACK_TEXT = 'Добавлено ✓';
  const FEEDBACK_DURATION = 1800;

  if (button.dataset.feedbackTimeout) {
    window.clearTimeout(Number(button.dataset.feedbackTimeout));
  } else {
    button.dataset.originalText = button.textContent;
  }

  button.textContent = FEEDBACK_TEXT;
  button.classList.add('is-added');

  const timeoutId = window.setTimeout(() => {
    button.textContent = button.dataset.originalText || button.textContent;
    button.classList.remove('is-added');
    delete button.dataset.feedbackTimeout;
    delete button.dataset.originalText;
  }, FEEDBACK_DURATION);

  button.dataset.feedbackTimeout = String(timeoutId);
}

function renderFavorites() {
  const grid = document.querySelector('.favorites-grid');
  if (!grid) return;

  const items = readStorage(ACCOUNT_STORAGE.favorites, DEFAULT_FAVORITES);
  grid.innerHTML = items.map((item) => {
    const cartButton = window.starterAssets ? getWooCommerceCartButton(item.id) : null;
    const disabledCartButton = window.starterAssets && !cartButton;

    return `
      <article class="favorite-card" data-id="${item.id}">
        <div class="favorite-card__photo">
          <img src="${item.image}" width="54" height="98" alt="${item.name}" loading="lazy">
        </div>
        <div class="favorite-card__body">
          <div>
            <p class="favorite-card__name">${item.name}</p>
            <p class="favorite-card__brand">${item.brand}</p>
          </div>
          <div class="favorite-card__stock">
            <span class="favorite-card__dot"></span>
            ${item.stock}
          </div>
          <div class="favorite-card__bottom">
            <p class="favorite-card__price">${item.price}</p>
            <button
              class="favorite-card__cart-btn${cartButton?.className || ''}"
              ${cartButton ? `data-product_id="${cartButton.productId}" data-quantity="1"` : ''}
              ${disabledCartButton ? 'disabled title="Не удалось определить товар для корзины"' : ''}
              type="button"
            >В корзину</button>
            <button class="favorite-card__remove-btn" type="button" aria-label="Удалить из избранного">
              <img src="${getImageUrl('icon-close-medium.svg', window.starterAssets?.imgBase)}" width="17" height="17" alt="">
            </button>
          </div>
        </div>
      </article>
    `;
  }).join('');

  const count = document.querySelector('.favorites-toolbar__count');
  if (count) count.textContent = `${items.length} ${items.length === 1 ? 'товар' : 'товаров'}`;

  grid.querySelectorAll('.favorite-card__remove-btn').forEach((button) => {
    button.addEventListener('click', () => {
      const card = button.closest('.favorite-card');
      const id = card?.dataset.id;
      if (!id) return;

      const nextItems = readStorage(ACCOUNT_STORAGE.favorites, DEFAULT_FAVORITES).filter((item) => item.id !== id);
      writeStorage(ACCOUNT_STORAGE.favorites, nextItems);
      renderFavorites();
    });
  });

  grid.querySelectorAll('.favorite-card__cart-btn').forEach((button) => {
    if (window.starterAssets) return;

    button.addEventListener('click', () => {
      const card = button.closest('.favorite-card');
      const item = readStorage(ACCOUNT_STORAGE.favorites, DEFAULT_FAVORITES).find((entry) => entry.id === card?.dataset.id);
      if (!item) return;

      addItemsToCart([{
        id: item.id,
        name: item.name,
        brand: item.brand,
        image: item.image,
        price: Number(String(item.price).replace(/[^\d]/g, '')) || 0,
        stock: item.stock,
      }]);
      showNotice('Товар добавлен в корзину');
      showCartFeedback(button);
    });
  });

  const addAllButton = [...document.querySelectorAll('button')].find((button) => button.textContent.toLowerCase().includes('добавить всё в корзину'));
  addAllButton?.addEventListener('click', () => {
    const items = readStorage(ACCOUNT_STORAGE.favorites, DEFAULT_FAVORITES).map((item) => ({
      id: item.id,
      name: item.name,
      brand: item.brand,
      image: item.image,
      price: Number(String(item.price).replace(/[^\d]/g, '')) || 0,
      stock: item.stock,
    }));
    addItemsToCart(items);
    showNotice('Все товары из избранного добавлены в корзину');
  });

  const clearButton = [...document.querySelectorAll('button')].find((button) => button.textContent.includes('Очистить'));
  clearButton?.addEventListener('click', () => {
    writeStorage(ACCOUNT_STORAGE.favorites, []);
    renderFavorites();
  });
}

function promptFields(labels, values = []) {
  const result = [];
  for (let index = 0; index < labels.length; index += 1) {
    const value = window.prompt(labels[index], values[index] || '');
    if (value === null) return null;
    result.push(value.trim());
  }
  return result;
}

function initAddressesPage() {
  const list = document.querySelector('.address-list');
  if (!list) return;

  const modal = document.querySelector('#address-modal');
  const form = modal?.querySelector('[data-address-form]');
  const modalTitle = modal?.querySelector('[data-address-modal-title]');
  let editingId = null;

  const readAddresses = () => {
    const stored = readAccountData('addresses', null);
    if (Array.isArray(stored)) return stored;

    const initial = [...list.querySelectorAll('.address-row')].map((row, index) => {
      const [contactName = '', contactPhone = ''] = (row.querySelector('.address-row__contact')?.textContent.trim() || '').split(' · ');
      return {
        id: `address-${index + 1}`,
        title: row.querySelector('.address-row__title')?.textContent.trim() || 'Адрес',
        address: row.querySelector('.address-row__address')?.textContent.trim() || '',
        flat: '',
        floor: '',
        contactName,
        contactPhone,
        comment: '',
        isDefault: Boolean(row.querySelector('.address-row__tag')),
      };
    });
    writeAccountData('addresses', initial);
    return initial;
  };

  const render = () => {
    const addresses = readAddresses();
    list.innerHTML = addresses.length ? addresses.map((address) => `
      <div class="address-row" data-address-id="${escapeHtml(address.id)}">
        <div class="address-row__body">
          <div class="address-row__title-row">
            <span class="address-row__title">${escapeHtml(address.title)}</span>
            ${address.isDefault ? '<span class="address-row__tag">По умолчанию</span>' : ''}
          </div>
          <p class="address-row__address">${escapeHtml(address.address)}${address.flat ? ', ' + escapeHtml(address.flat) : ''}</p>
          <p class="address-row__contact">${escapeHtml([address.contactName, address.contactPhone].filter(Boolean).join(' · '))}</p>
        </div>
        <div class="address-row__actions">
          <button class="address-row__btn" type="button" data-address-action="edit">Изменить</button>
          <button class="address-row__btn" type="button" data-address-action="delete">Удалить</button>
        </div>
      </div>
    `).join('') : '<p class="account-panel__lead">Сохранённых адресов пока нет.</p>';
  };

  const openAddressModal = (address = null) => {
    if (!modal || !form) return;

    editingId = address?.id || null;
    if (modalTitle) modalTitle.textContent = address ? 'Изменить адрес' : 'Новый адрес доставки';

    form.title.value = address?.title || '';
    form.address.value = address?.address || '';
    form.flat.value = address?.flat || '';
    form.floor.value = address?.floor || '';
    form.contactName.value = address?.contactName || '';
    form.contactPhone.value = address?.contactPhone || '';
    form.comment.value = address?.comment || '';
    form.isDefault.checked = Boolean(address?.isDefault);

    window.starterModal?.open(modal);
  };

  const addButton = [...document.querySelectorAll('button')].find((button) => button.textContent.trim().toLowerCase() === 'добавить адрес');
  addButton?.addEventListener('click', () => openAddressModal());

  form?.addEventListener('submit', (event) => {
    event.preventDefault();
    if (!form.reportValidity()) return;

    const addresses = readAddresses();
    const data = {
      title: form.title.value.trim(),
      address: form.address.value.trim(),
      flat: form.flat.value.trim(),
      floor: form.floor.value.trim(),
      contactName: form.contactName.value.trim(),
      contactPhone: form.contactPhone.value.trim(),
      comment: form.comment.value.trim(),
      isDefault: form.isDefault.checked,
    };

    if (data.isDefault) {
      addresses.forEach((entry) => { entry.isDefault = false; });
    }

    if (editingId) {
      const index = addresses.findIndex((entry) => entry.id === editingId);
      if (index !== -1) addresses[index] = { ...addresses[index], ...data };
    } else {
      addresses.push({ id: `address-${Date.now()}`, ...data, isDefault: data.isDefault || addresses.length === 0 });
    }

    writeAccountData('addresses', addresses);
    render();
    window.starterModal?.close(modal);
  });

  list.addEventListener('click', (event) => {
    const button = event.target.closest('[data-address-action]');
    if (!button) return;
    const row = button.closest('[data-address-id]');
    const addresses = readAddresses();
    const index = addresses.findIndex((address) => address.id === row?.dataset.addressId);
    if (index === -1) return;

    if (button.dataset.addressAction === 'delete') {
      if (!window.confirm(`Удалить адрес «${addresses[index].title}»?`)) return;
      const [removed] = addresses.splice(index, 1);
      if (removed.isDefault && addresses.length) addresses[0].isDefault = true;
      writeAccountData('addresses', addresses);
      render();
    } else {
      openAddressModal(addresses[index]);
    }
  });

  const deliveryKey = accountDataKey('default-delivery');
  const savedDelivery = localStorage.getItem(deliveryKey);
  if (savedDelivery) {
    const deliveryInput = document.querySelector(`#${CSS.escape(savedDelivery)}`);
    if (deliveryInput) deliveryInput.checked = true;
  }
  document.querySelectorAll('input[name="default-delivery"]').forEach((input) => {
    input.addEventListener('change', () => localStorage.setItem(deliveryKey, input.id));
  });

  render();
}

function openSupportRequest(subject, body) {
  window.location.href = `mailto:info@stroim-vmeste.ru?subject=${encodeURIComponent(subject)}&body=${encodeURIComponent(body)}`;
}

function initPaymentPage() {
  const list = document.querySelector('.card-list');
  if (!list) return;

  const readCards = () => {
    const stored = readAccountData('payment-cards', null);
    if (Array.isArray(stored)) return stored;

    const initial = [...list.querySelectorAll('.card-row')].map((row, index) => ({
      id: `card-${index + 1}`,
      brand: row.querySelector('.card-row__system')?.textContent.trim() || 'Карта',
      last4: row.querySelector('.card-row__number')?.textContent.match(/(\d{4})$/)?.[1] || '',
      expiry: row.querySelector('.card-row__expiry')?.textContent.replace('Действует до', '').trim() || '',
      isDefault: Boolean(row.querySelector('.card-row__tag')),
    }));
    writeAccountData('payment-cards', initial);
    return initial;
  };

  const render = () => {
    const cards = readCards();
    list.innerHTML = cards.length ? cards.map((card) => `
      <div class="card-row" data-card-id="${escapeHtml(card.id)}">
        <span class="card-row__system">${escapeHtml(card.brand)}</span>
        <div class="card-row__body">
          <div class="card-row__number-row">
            <span class="card-row__number">•••• ${escapeHtml(card.last4)}</span>
            ${card.isDefault ? '<span class="card-row__tag">Основная</span>' : ''}
          </div>
          <p class="card-row__expiry">Действует до ${escapeHtml(card.expiry)}</p>
        </div>
        <div class="card-row__actions">
          ${card.isDefault ? '' : '<button class="card-row__btn" type="button" data-card-action="default">Сделать основной</button>'}
          <button class="card-row__btn" type="button" data-card-action="delete">Удалить</button>
        </div>
      </div>
    `).join('') : '<p class="account-panel__lead">Сохранённых способов оплаты пока нет.</p>';
  };

  list.addEventListener('click', (event) => {
    const button = event.target.closest('[data-card-action]');
    if (!button) return;
    const cards = readCards();
    const card = cards.find((entry) => entry.id === button.closest('[data-card-id]')?.dataset.cardId);
    if (!card) return;

    if (button.dataset.cardAction === 'delete') {
      if (!window.confirm(`Удалить карту •••• ${card.last4}?`)) return;
      const index = cards.indexOf(card);
      cards.splice(index, 1);
      if (card.isDefault && cards.length) cards[0].isDefault = true;
    } else {
      cards.forEach((entry) => { entry.isDefault = entry.id === card.id; });
    }
    writeAccountData('payment-cards', cards);
    render();
  });

  const cardModal = document.querySelector('#card-modal');
  const cardRequestLink = cardModal?.querySelector('[data-card-request-link]');
  if (cardRequestLink) {
    cardRequestLink.href = `mailto:info@stroim-vmeste.ru?subject=${encodeURIComponent('Подключение карты')}&body=${encodeURIComponent(`Прошу помочь подключить карту к личному кабинету.\nАккаунт: ${getCurrentUser()?.email || ''}`)}`;
  }

  const addCardButton = [...document.querySelectorAll('button')].find((button) => button.textContent.trim().toLowerCase() === 'привязать карту');
  addCardButton?.addEventListener('click', () => {
    if (cardModal) {
      window.starterModal?.open(cardModal);
    } else {
      showNotice('Безопасная привязка карты появится после подключения платёжного провайдера. Полные данные карты на сайте не вводите.');
      openSupportRequest('Подключение карты', `Прошу помочь подключить карту к личному кабинету.\nАккаунт: ${getCurrentUser()?.email || ''}`);
    }
  });

  const receiptsToggle = document.querySelector('#toggle-receipts');
  if (receiptsToggle) {
    const receiptSettings = readAccountData('receipts', { email: true });
    receiptsToggle.checked = Boolean(receiptSettings.email);
    receiptsToggle.addEventListener('change', () => writeAccountData('receipts', { email: receiptsToggle.checked }));
  }

  render();
}

function initB2bObjectsPage() {
  const list = document.querySelector('.object-list');
  if (!list) return;

  const cardsContainer = list;
  const readObjects = () => {
    const stored = readAccountData('b2b-objects', null);
    if (Array.isArray(stored)) return stored;

    const initial = [...cardsContainer.querySelectorAll('.object-card')].map((card, index) => ({
      id: `object-${index + 1}`,
      name: card.querySelector('.object-card__name')?.textContent.trim() || 'Объект',
      status: card.querySelector('.object-card__status')?.textContent.trim() || 'Активный',
      contract: card.querySelector('.object-card__contract')?.textContent.trim() || '',
      address: card.querySelector('.object-card__address')?.textContent.trim() || '',
      responsible: card.querySelectorAll('.object-card__metric-value')[2]?.textContent.trim() || '',
    }));
    writeAccountData('b2b-objects', initial);
    return initial;
  };

  const render = () => {
    const objects = readObjects();
    cardsContainer.innerHTML = `${objects.length ? objects.map((object) => `
      <article class="object-card" data-object-id="${escapeHtml(object.id)}">
        <div class="object-card__head">
          <h2 class="object-card__name">${escapeHtml(object.name)}</h2>
          <span class="object-card__status object-card__status--active">${escapeHtml(object.status)}</span>
          <span class="object-card__contract">${escapeHtml(object.contract || 'Договор уточняется')}</span>
        </div>
        <p class="object-card__address">${escapeHtml(object.address)}</p>
        <div class="object-card__metrics">
          <div class="object-card__metric"><p class="object-card__metric-label">Заказов</p><p class="object-card__metric-value">—</p></div>
          <div class="object-card__metric"><p class="object-card__metric-label">Сумма отгрузок</p><p class="object-card__metric-value">—</p></div>
          <div class="object-card__metric"><p class="object-card__metric-label">Ответственный</p><p class="object-card__metric-value">${escapeHtml(object.responsible)}</p></div>
        </div>
        <div class="object-card__actions">
          <button class="object-card__btn object-card__btn--dark" type="button" data-object-action="orders">Заказы по объекту</button>
          <button class="object-card__btn" type="button" data-object-action="edit">Редактировать</button>
          <button class="object-card__btn" type="button" data-object-action="invoice">Запросить счёт</button>
        </div>
      </article>
    `).join('') : '<p class="account-panel__lead">Объектов пока нет.</p>'}<div class="account-panel__hint-block">Количество заказов и сумма отгрузок доступны после подключения учётной системы.</div>`;
  };

  const createButton = document.querySelector('.b2b-header__btn');
  createButton?.addEventListener('click', () => {
    const fields = promptFields(['Название объекта', 'Адрес объекта', 'Номер договора', 'Ответственный']);
    if (!fields || fields.some((field) => !field)) return;
    const objects = readObjects();
    objects.unshift({ id: `object-${Date.now()}`, name: fields[0], address: fields[1], contract: fields[2], responsible: fields[3], status: 'Активный' });
    writeAccountData('b2b-objects', objects);
    render();
  });

  cardsContainer.addEventListener('click', (event) => {
    const button = event.target.closest('[data-object-action]');
    if (!button) return;
    const object = readObjects().find((entry) => entry.id === button.closest('[data-object-id]')?.dataset.objectId);
    if (!object) return;

    if (button.dataset.objectAction === 'edit') {
      const fields = promptFields(['Название объекта', 'Адрес объекта', 'Номер договора', 'Ответственный'], [object.name, object.address, object.contract, object.responsible]);
      if (!fields || fields.some((field) => !field)) return;
      Object.assign(object, { name: fields[0], address: fields[1], contract: fields[2], responsible: fields[3] });
      const objects = readObjects().map((entry) => entry.id === object.id ? object : entry);
      writeAccountData('b2b-objects', objects);
      render();
    } else if (button.dataset.objectAction === 'invoice') {
      openSupportRequest(`Счёт для объекта ${object.name}`, `Прошу выставить счёт по объекту «${object.name}».\nАдрес: ${object.address}\nДоговор: ${object.contract}`);
    } else {
      openSupportRequest(`История заказов по объекту ${object.name}`, `Прошу прислать историю заказов по объекту «${object.name}».\nАдрес: ${object.address}\nДоговор: ${object.contract}`);
    }
  });

  render();
}

function initOrderActionButtons() {
  document.addEventListener('click', (event) => {
    const detailLink = event.target.closest('.order-card__actions a[href*="account-order-detail"]');
    if (detailLink) {
      const orderCard = detailLink.closest('.order-card');
      const orderId = orderCard?.querySelector('.order-card__number')?.textContent.match(/\d+/)?.[0];
      if (orderId) detailLink.href = `account-order-detail.html?order=${encodeURIComponent(orderId)}`;
      return;
    }

    const button = event.target.closest('.order-card__actions button, .account-final-actions button');
    if (!button) return;
    const orderCard = button.closest('.order-card');
    const orderId = orderCard?.querySelector('.order-card__number')?.textContent.match(/\d+/)?.[0]
      || document.querySelector('.page-title')?.textContent.match(/\d+/)?.[0]
      || '12480';
    const user = getCurrentUser();
    const subject = button.textContent.toLowerCase().includes('повторить') ? `Повтор заказа № ${orderId}` : `Чек по заказу № ${orderId}`;

    if (button.textContent.toLowerCase().includes('повторить') && document.querySelector('.order-item-row')) {
      const items = [...document.querySelectorAll('.order-item-row')].map((row, index) => ({
        id: row.querySelector('.order-item-row__meta')?.textContent.match(/арт\.\s*([^ ·]+)/i)?.[1] || `order-item-${orderId}-${index}`,
        name: row.querySelector('.order-item-row__name')?.textContent.trim() || 'Товар из заказа',
        brand: row.querySelector('.order-item-row__meta')?.textContent.trim() || '',
        image: row.querySelector('img')?.getAttribute('src') || '',
        price: Number((row.querySelector('.order-item-row__qty-price')?.textContent || '').replace(/[^\d]/g, '')) || 0,
        quantity: Number((row.querySelector('.order-item-row__qty-value')?.textContent || '').replace(/[^\d]/g, '')) || 1,
      }));
      addItemsToCart(items);
      window.location.href = 'cart.html';
      return;
    }

    const body = `Здравствуйте!\nПрошу ${subject.toLowerCase()}.\nEmail: ${user?.email || ''}\nТелефон: ${user?.phone || ''}`;
    openSupportRequest(subject, body);
  });
}

function renderCartPage() {
  const list = document.querySelector('.cart__list');
  if (!list) return;

  const cart = getCartItems();
  if (!localStorage.getItem(accountDataKey('cart'))) return;

  const render = () => {
    const items = getCartItems();
    const totalCount = items.reduce((sum, item) => sum + item.quantity, 0);
    const totalPrice = items.reduce((sum, item) => sum + item.price * item.quantity, 0);
    const count = document.querySelector('.page-title-row__count');
    if (count) count.textContent = `${totalCount} ${totalCount === 1 ? 'товар' : 'товаров'}`;

    list.innerHTML = items.length ? items.map((item) => `
      <article class="cart-item" data-cart-id="${escapeHtml(item.id)}">
        <div class="cart-item__photo"><img src="${escapeHtml(item.image)}" width="54" height="84" alt="${escapeHtml(item.name)}" loading="lazy"></div>
        <div class="cart-item__info">
          <p class="cart-item__name">${escapeHtml(item.name)}</p>
          <p class="cart-item__meta">${escapeHtml(item.brand)}</p>
          <div class="cart-item__stock cart-item__stock--in"><span class="cart-item__dot"></span>${escapeHtml(item.stock || 'Добавлен из избранного')}</div>
        </div>
        <div class="cart-item__foot">
          <div class="cart-item__qty-block">
            <div class="cart-item__qty-row">
              <div class="cart-item__qty">
                <button class="cart-item__qty-btn btn-reset" type="button" data-cart-action="minus" aria-label="Уменьшить количество">−</button>
                <span class="cart-item__qty-value">${item.quantity}</span>
                <button class="cart-item__qty-btn btn-reset" type="button" data-cart-action="plus" aria-label="Увеличить количество">+</button>
              </div>
            </div>
            <span class="cart-item__unit-price">${formatPrice(item.price)} / ед.</span>
          </div>
          <div class="cart-item__sum">
            <p class="cart-item__price">${formatPrice(item.price * item.quantity)}</p>
            <div class="cart-item__actions"><button class="cart-item__action-btn btn-reset" type="button" data-cart-action="remove" aria-label="Удалить из корзины">Удалить</button></div>
          </div>
        </div>
      </article>
    `).join('') : '<p class="account-panel__lead">Корзина пуста. Добавьте товары из каталога или избранного.</p>';

    const summaryRows = document.querySelectorAll('.order-summary__row');
    if (summaryRows[0]) summaryRows[0].innerHTML = `<span>Товары, ${totalCount} шт.</span><span>${formatPrice(totalPrice)}</span>`;
    const discount = document.querySelector('.order-summary__row--discount');
    if (discount) discount.hidden = true;
    const total = document.querySelector('.order-summary__total-value');
    if (total) total.textContent = formatPrice(totalPrice);
    const clearButton = document.querySelector('.page-title-row__action');
    if (clearButton) clearButton.disabled = items.length === 0;
  };

  const clearButton = document.querySelector('.page-title-row__action');
  clearButton?.addEventListener('click', () => {
    writeAccountData('cart', []);
    render();
  });

  list.addEventListener('click', (event) => {
    const button = event.target.closest('[data-cart-action]');
    if (!button) return;
    const items = getCartItems();
    const item = items.find((entry) => entry.id === button.closest('[data-cart-id]')?.dataset.cartId);
    if (!item) return;

    if (button.dataset.cartAction === 'remove') {
      writeAccountData('cart', items.filter((entry) => entry.id !== item.id));
    } else {
      item.quantity = Math.max(1, item.quantity + (button.dataset.cartAction === 'plus' ? 1 : -1));
      writeAccountData('cart', items);
    }
    render();
  });

  render();
}

function formatPrice(amount) {
  return `${new Intl.NumberFormat('ru-RU').format(amount)} ₽`;
}

function escapeHtml(value) {
  return String(value ?? '').replace(/[&<>"']/g, (character) => ({
    '&': '&amp;',
    '<': '&lt;',
    '>': '&gt;',
    '"': '&quot;',
    "'": '&#39;',
  })[character]);
}

async function renderOrders(user = getCurrentUser()) {
  const container = document.querySelector('.account-orders');
  if (!container) return;

  let orders = readStorage(ACCOUNT_STORAGE.orders, DEFAULT_ORDERS);
  if (user?.backend === 'wordpress') {
    try {
      orders = await apiRequest('/orders');
    } catch (error) {
      container.textContent = error.message || 'Не удалось загрузить заказы';
      return;
    }
  }

  if (!orders.length) {
    container.textContent = 'Заказов пока нет';
    return;
  }

  container.innerHTML = orders.map((order) => `
    <article class="order-card">
      <div class="order-card__head">
        <h2 class="order-card__number">Заказ № ${escapeHtml(order.id)}</h2>
        <span class="order-card__status order-card__status--${escapeHtml(order.kind)}">${escapeHtml(order.status)}</span>
        <span class="order-card__date">${escapeHtml(order.date)}</span>
      </div>
      <div class="order-card__details">
        <div class="order-card__field">
          <p class="order-card__field-label">Состав</p>
          <p class="order-card__field-value">${escapeHtml(order.items)} товара</p>
        </div>
        <div class="order-card__field">
          <p class="order-card__field-label">Адрес</p>
          <p class="order-card__field-value">${escapeHtml(order.address)}</p>
        </div>
        <div class="order-card__field">
          <p class="order-card__field-label">Срок</p>
          <p class="order-card__field-value">${escapeHtml(order.term)}</p>
        </div>
        <div class="order-card__field">
          <p class="order-card__field-label">Сумма</p>
          <p class="order-card__field-value order-card__field-value--strong">${escapeHtml(order.total)}</p>
        </div>
      </div>
      <div class="order-card__actions">
        <button class="order-card__btn order-card__btn--dark" type="button">Повторить заказ</button>
        <a class="order-card__btn" href="account-order-detail.html">Детали заказа</a>
        <button class="order-card__btn" type="button">Скачать чек</button>
      </div>
    </article>
  `).join('');
}

function initNotificationsPage() {
  const notifications = readStorage(ACCOUNT_STORAGE.notifications, DEFAULT_NOTIFICATIONS);
  const toggles = document.querySelectorAll('.toggle-input');

  toggles.forEach((toggle) => {
    const [section, channel] = toggle.id.split('-').slice(1);
    const key = section === '1' ? 'status-order' : section === '2' ? 'price-drop' : section === '3' ? 'promotions' : section === '4' ? 'new-goods' : 'invoice-ready';
    const state = notifications[key] || { sms: false, email: false, push: false };
    toggle.checked = Boolean(state[channel]);

    toggle.addEventListener('change', () => {
      const next = readStorage(ACCOUNT_STORAGE.notifications, DEFAULT_NOTIFICATIONS);
      next[key][channel] = toggle.checked;
      writeStorage(ACCOUNT_STORAGE.notifications, next);
    });
  });

  const saveButton = findFormSubmitButton('сохранить настройки');
  saveButton?.addEventListener('click', () => {
    showNotice('Настройки уведомлений сохранены');
  });

  const settingToggles = document.querySelectorAll('.account-setting .toggle-input');
  settingToggles.forEach((toggle) => {
    const settings = readStorage(ACCOUNT_STORAGE.settings, DEFAULT_SETTINGS);
    toggle.checked = Boolean(settings[toggle.id === 'setting-1' ? 'showDiscountPrice' : toggle.id === 'setting-2' ? 'hideOutOfStock' : 'saveHistory']);

    toggle.addEventListener('change', () => {
      const nextSettings = readStorage(ACCOUNT_STORAGE.settings, DEFAULT_SETTINGS);
      nextSettings.showDiscountPrice = document.querySelector('#setting-1')?.checked ?? true;
      nextSettings.hideOutOfStock = document.querySelector('#setting-2')?.checked ?? false;
      nextSettings.saveHistory = document.querySelector('#setting-3')?.checked ?? true;
      writeStorage(ACCOUNT_STORAGE.settings, nextSettings);
    });
  });
}

function resolveAccountPage() {
  if (typeof window !== 'undefined' && window.starterAccountPage) {
    return `account-${window.starterAccountPage}.html`;
  }
  return window.location.pathname.split('/').pop();
}

function initCommonAccountPageLogic() {
  const path = resolveAccountPage();
  const isAccountPage = /account-/.test(path) || path === 'login.html' || path === 'register.html';

  if (!isAccountPage) return;

  ensureSeedData();
  updateAccountMenu();
  updateHeaderAccountState();

  if (path === 'login.html' && getCurrentUser()) {
    // Не редиректим на вход, чтобы можно было быстро выйти и зайти заново.
  }
}

async function init() {
  ensureSeedData();
  bindPasswordToggle();
  initWcAuthForms();
  const user = await syncSessionFromWp();
  updateHeaderAccountState();

  const page = resolveAccountPage();
  initOrderActionButtons();

  if (page === 'login.html') {
    if (user) {
      window.location.href = resolveOrdersUrl();
      return;
    }

    initLoginPage();
  }

  if (page === 'register.html') {
    if (user) {
      window.location.href = resolveOrdersUrl();
      return;
    }

    initRegisterPage();
  }

  if (/^account-/.test(page) || page === 'account.html') {
    if (!user) {
      window.location.href = resolveLoginUrl();
      return;
    }

    updateAccountMenu();

    if (page === 'account-profile.html') {
      initProfilePage();
    }

    if (page === 'account-favorites.html') {
      renderFavorites();
    }

    if (page === 'account-orders.html') {
      void renderOrders(user);
    }

    if (page === 'account-notifications.html') {
      initNotificationsPage();
    }

    if (page === 'account-addresses.html') {
      initAddressesPage();
    }

    if (page === 'account-payment.html') {
      initPaymentPage();
    }

    if (page === 'account-b2b-objects.html') {
      initB2bObjectsPage();
    }
  }

  if (page === 'cart.html') {
    renderCartPage();
  }

  document.querySelectorAll('a[href="login.html"]').forEach((link) => {
    const isLogout = link.textContent.trim().toLowerCase() === 'выйти';
    if (!isLogout) return;

    link.addEventListener('click', (event) => {
      event.preventDefault();
      logout().finally(() => {
        window.location.href = resolveLoginUrl();
      });
    });
  });
}

if (typeof document !== 'undefined') {
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
}
