// Избранное: клик по сердечку на карточке товара (.product__fav, см. index.html,
// product.html и template-parts/product-card.php) добавляет товар в избранное или
// убирает его, а икон подменяется с контурной (icon-fav.svg, серая) на залитую
// красную (icon-fav-active.svg).
//
// Хранилище, формат элемента и подмена иконки — в utils/favorites.js; ключ тот же,
// что на странице «Избранное» личного кабинета (см. components/account.js).
import {
  hasFavorite,
  readFavorites,
  resolveProductId,
  switchIconSrc,
  toggleFavorite,
  writeFavorites,
} from '../utils/favorites.js';

// Текст элемента без пробельного мусора; старую цену (обёрнута в <s>) убираем.
const textOf = (root, selector) => {
  const node = root.querySelector(selector);
  if (!node) return '';

  const clone = node.cloneNode(true);
  clone.querySelectorAll('.product__price-old').forEach((old) => old.remove());

  return clone.textContent.replace(/\s+/g, ' ').trim();
};

const setButtonState = (button, active) => {
  const image = button.querySelector('img');
  if (image) image.src = switchIconSrc(image.src, active);

  button.classList.toggle('product__fav--active', active);
  button.setAttribute('aria-label', active ? 'Убрать из избранного' : 'Добавить в избранное');
};

(function () {
  const buttons = [...document.querySelectorAll('.product__fav')];
  if (!buttons.length) return;

  const cards = buttons.map((button, index) => {
    const card = button.closest('.product');
    return { button, card, id: card ? resolveProductId(card, index) : String(index) };
  });

  // Синхронизируем все карточки одного товара (на странице может быть повтор).
  const sync = () => {
    const favorites = readFavorites();
    cards.forEach(({ button, id }) => setButtonState(button, hasFavorite(favorites, id)));
  };

  cards.forEach(({ button, card, id }) => {
    button.addEventListener('click', () => {
      if (!card) return;

      writeFavorites(toggleFavorite(readFavorites(), {
        id,
        name: textOf(card, '.product__title') || 'Товар',
        brand: textOf(card, '.product__meta'),
        image: card.querySelector('.product__photo img')?.getAttribute('src') || '',
        price: textOf(card, '.product__price'),
        stock: textOf(card, '.product__stock') || 'В наличии',
      }));

      sync();
    });
  });

  sync();
})();

// Избранное на карточке товара (.buy-box__fav — product.html, single-product.php).
// Вне .product-карточки, поэтому данные товара берутся не из соседних полей
// карточки, а из блока покупки/заголовка самой страницы товара.
(function () {
  const button = document.querySelector('.buy-box__fav');
  if (!button) return;

  const buyBox = button.closest('.buy-box');
  const id = buyBox?.dataset.productId || window.location.pathname;

  const data = () => ({
    id,
    name: document.querySelector('.product-title')?.textContent.trim() || document.title,
    brand: '',
    image: document.querySelector('.gallery__image')?.getAttribute('src') || '',
    price: (document.querySelector('.buy-box__price')?.textContent || '').replace(/\s+/g, ' ').trim(),
    stock: (document.querySelector('.buy-box__stock')?.textContent || '').replace(/\s+/g, ' ').trim() || 'В наличии',
  });

  const sync = () => setButtonState(button, hasFavorite(readFavorites(), id));

  button.addEventListener('click', () => {
    writeFavorites(toggleFavorite(readFavorites(), data()));
    sync();
  });

  sync();
})();
