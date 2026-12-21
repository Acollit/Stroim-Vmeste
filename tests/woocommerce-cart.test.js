import test from 'node:test';
import assert from 'node:assert/strict';

import { getWooCommerceCartButton } from '../src/js/utils/woocommerce-cart.js';

test('WooCommerce cart buttons receive the classes and product ID its AJAX handler expects', () => {
  assert.deepEqual(getWooCommerceCartButton(417), {
    className: ' ajax_add_to_cart add_to_cart_button',
    productId: '417',
  });
});

test('WooCommerce cart buttons are not generated without a numeric product ID', () => {
  assert.equal(getWooCommerceCartButton('product.html#0'), null);
  assert.equal(getWooCommerceCartButton(0), null);
});
