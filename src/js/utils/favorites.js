// Единая точка правды для избранного: ключ localStorage, формат элемента и
// подмена иконки. Ключ тот же, что использует components/account.js (страница
// «Избранное» в личном кабинете), поэтому товар, добавленный с карточки,
// сразу там появляется без дополнительной синхронизации.
//
// Формат элемента: { id, name, brand, image, price, stock } — ровно те поля,
// которые рендерит renderFavorites() в account.js.
export const FAVORITES_STORAGE_KEY = 'stroim-account-favorites';

// Два разных набора иконок сердца встречаются в вёрстке: `.product__fav` на
// карточках товара (icon-fav / icon-fav-active) и `.buy-box__fav` на странице
// товара, `.catalog-card__fav` в альтернативной карточке каталога и в корзине
// (icon-heart-outline / icon-heart-active) — внешне разные файлы, но один и
// тот же тумблер «контур ↔ залитое красным».
const ICON_PAIRS = [
  ['icon-fav.svg', 'icon-fav-active.svg'],
  ['icon-heart-outline.svg', 'icon-heart-active.svg'],
];

export function readFavorites() {
  try {
    const raw = localStorage.getItem(FAVORITES_STORAGE_KEY);
    const items = raw ? JSON.parse(raw) : [];
    return Array.isArray(items) ? items : [];
  } catch (error) {
    return [];
  }
}

export function writeFavorites(items) {
  try {
    localStorage.setItem(FAVORITES_STORAGE_KEY, JSON.stringify(items));
  } catch (error) {
    // localStorage может быть недоступен — состояние просто не сохранится
  }
}

export function hasFavorite(items, id) {
  return items.some((item) => item.id === id);
}

// Добавляет товар или убирает его — без мутации исходного массива.
export function toggleFavorite(items, item) {
  return hasFavorite(items, item.id)
    ? items.filter((entry) => entry.id !== item.id)
    : [...items, item];
}

// Контурная иконка ↔ залитая красная. Путь не трогаем: в теме файл лежит
// в dist/img/, в статической вёрстке — в /img/, поэтому меняем только имя файла.
export function switchIconSrc(src, active) {
  if (!src) return src;

  for (const [outline, filled] of ICON_PAIRS) {
    if (active && src.includes(outline)) return src.replace(outline, filled);
    if (!active && src.includes(filled)) return src.replace(filled, outline);
  }

  return src;
}

// id товара: явный атрибут карточки → data-product_id у кнопки «В корзину»
// (WooCommerce) → ссылка фото + позиция карточки (статическая вёрстка, где
// у всех карточек одинаковый href).
export function resolveProductId(card, index) {
  const buy = card?.querySelector?.('.product__buy');
  const explicit = card?.dataset?.productId || buy?.dataset?.productId || buy?.getAttribute?.('data-product_id');

  if (explicit) return String(explicit);

  const href = card?.querySelector?.('.product__photo')?.getAttribute?.('href') || '';
  return `${href}#${index}`;
}
