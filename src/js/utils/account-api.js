export function normalizeWpUser(user = {}) {
  const displayName =
    user.name ||
    user.display_name ||
    user.user_login ||
    [user.first_name, user.last_name].filter(Boolean).join(' ').trim();

  return {
    id: `wp-${user.id ?? user.ID ?? 'current-user'}`,
    type: user.type || 'individual',
    name: displayName || 'Клиент',
    phone: user.phone || user.billing_phone || user.meta?.phone || '',
    email: user.email || user.user_email || '',
    password: '',
    birthday: user.birthday || user.starter_birthday || '',
    company: user.company || null,
    legalName: user.legalName || user.legal_name || '',
    status: user.status || 'active',
    agreement: true,
    backend: 'wordpress',
  };
}

const REST_NONCE_KEY = 'stroim-wp-rest-nonce';

export function getAccountNonce() {
  const stored = typeof sessionStorage === 'undefined' ? '' : sessionStorage.getItem(REST_NONCE_KEY) || '';
  if (stored) return stored;

  // Самый первый запрос после логина/регистрации (сразу после перезагрузки
  // страницы) ещё не имеет nonce в sessionStorage — без него WordPress
  // отклоняет cookie-авторизованный REST-запрос как rest_cookie_invalid_nonce,
  // даже если permission_callback конкретного маршрута это разрешает.
  // starterAccount.nonce — nonce для уже вошедшего пользователя, который
  // кладёт в разметку сам WP (см. inc/assets.php, starter_localize_account_nonce()).
  const bootstrapNonce = typeof window === 'undefined' ? '' : window.starterAccount?.nonce || '';
  if (bootstrapNonce) setAccountNonce(bootstrapNonce);

  return bootstrapNonce;
}

export function setAccountNonce(nonce) {
  if (typeof sessionStorage === 'undefined') return;

  if (nonce) {
    sessionStorage.setItem(REST_NONCE_KEY, nonce);
  } else {
    sessionStorage.removeItem(REST_NONCE_KEY);
  }
}

export function getAccountApiBase() {
  if (typeof window === 'undefined') {
    return '/wp-json/starter/v1';
  }

  const { protocol, hostname, port } = window.location;
  const baseUrl = `${protocol}//${hostname}${port ? `:${port}` : ''}`;

  if (hostname === 'localhost' || hostname === '127.0.0.1') {
    return `${baseUrl}/wp-json/starter/v1`;
  }

  return '/wp-json/starter/v1';
}
