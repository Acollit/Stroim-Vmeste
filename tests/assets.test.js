import test from 'node:test';
import assert from 'node:assert/strict';

import { getImageUrl } from '../src/js/utils/assets.js';

test('getImageUrl uses the WordPress theme image directory when configured', () => {
  assert.equal(
    getImageUrl('icon-close-medium.svg', 'https://stroivmeste.com/wp-content/themes/theme/dist/img/'),
    'https://stroivmeste.com/wp-content/themes/theme/dist/img/icon-close-medium.svg',
  );
});

test('getImageUrl keeps static image paths outside WordPress', () => {
  assert.equal(getImageUrl('icon-close-medium.svg'), '/img/icon-close-medium.svg');
});
