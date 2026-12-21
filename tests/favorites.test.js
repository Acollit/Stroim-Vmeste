import test from 'node:test';
import assert from 'node:assert/strict';

import {
  FAVORITES_STORAGE_KEY,
  hasFavorite,
  readFavorites,
  resolveProductId,
  switchIconSrc,
  toggleFavorite,
  writeFavorites,
} from '../src/js/utils/favorites.js';

function fakeStorage() {
  const map = new Map();
  return {
    getItem: (key) => (map.has(key) ? map.get(key) : null),
    setItem: (key, value) => map.set(key, String(value)),
    removeItem: (key) => map.delete(key),
    clear: () => map.clear(),
  };
}

test('readFavorites возвращает [], если хранилище пустое или битое', () => {
  globalThis.localStorage = fakeStorage();

  assert.deepEqual(readFavorites(), []);

  globalThis.localStorage.setItem(FAVORITES_STORAGE_KEY, '{oops');
  assert.deepEqual(readFavorites(), []);
});

test('writeFavorites / readFavorites сохраняют формат страницы «Избранное»', () => {
  globalThis.localStorage = fakeStorage();

  const item = {
    id: '17',
    name: 'Царговая 350×2000',
    brand: 'Тоскана · MSTERA',
    image: '/img/goods-door.svg',
    price: '8 940 ₽',
    stock: 'В наличии 42 шт.',
  };

  writeFavorites([item]);
  assert.deepEqual(readFavorites(), [item]);

  // ровно те поля, которые рендерит renderFavorites() в account.js
  for (const key of ['id', 'name', 'brand', 'image', 'price', 'stock']) {
    assert.ok(Object.hasOwn(readFavorites()[0], key), `нет поля ${key}`);
  }
});

test('toggleFavorite добавляет и убирает, не мутируя исходный массив', () => {
  const item = { id: '17', name: 'Дверь' };
  const start = [{ id: '16', name: 'Плитка' }];

  const added = toggleFavorite(start, item);
  assert.equal(added.length, 2);
  assert.ok(hasFavorite(added, '17'));
  assert.equal(start.length, 1, 'исходный массив изменён');

  const removed = toggleFavorite(added, item);
  assert.deepEqual(removed, start);
  assert.equal(hasFavorite(removed, '17'), false);
});

test('resolveProductId: атрибут карточки важнее data-product_id кнопки', () => {
  const card = {
    dataset: { productId: '17' },
    querySelector: (selector) =>
      selector === '.product__buy' ? { dataset: {}, getAttribute: (name) => (name === 'data-product_id' ? '99' : null) } : null,
  };

  assert.equal(resolveProductId(card, 0), '17');
});

test('resolveProductId берёт data-product_id у кнопки «В корзину»', () => {
  const card = {
    dataset: {},
    querySelector: (selector) =>
      selector === '.product__buy'
        ? { dataset: {}, getAttribute: (name) => (name === 'data-product_id' ? '42' : null) }
        : selector === '.product__photo'
          ? { getAttribute: (name) => (name === 'href' ? '/product/dver/' : null) }
          : null,
  };

  assert.equal(resolveProductId(card, 3), '42');
});

test('resolveProductId: в статической вёрстке id — ссылка + позиция карточки', () => {
  const card = {
    dataset: {},
    querySelector: (selector) =>
      selector === '.product__photo' ? { getAttribute: (name) => (name === 'href' ? 'product.html' : null) } : null,
  };

  assert.equal(resolveProductId(card, 0), 'product.html#0');
  assert.equal(resolveProductId(card, 1), 'product.html#1');
});

test('switchIconSrc меняет контурную иконку на залитую и обратно', () => {
  const theme = 'http://localhost:8080/wp-content/themes/starter/dist/img/icon-fav.svg';
  const staticSrc = '/img/icon-fav.svg';

  assert.equal(switchIconSrc(theme, true), 'http://localhost:8080/wp-content/themes/starter/dist/img/icon-fav-active.svg');
  assert.equal(switchIconSrc(staticSrc, true), '/img/icon-fav-active.svg');

  const active = switchIconSrc(staticSrc, true);
  assert.equal(switchIconSrc(active, false), staticSrc);

  // повторный вызов не должен «наращивать» имя файла
  assert.equal(switchIconSrc(active, true), active);
  assert.equal(switchIconSrc(staticSrc, false), staticSrc);
});
