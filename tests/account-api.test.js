import test from 'node:test';
import assert from 'node:assert/strict';

import { normalizeWpUser } from '../src/js/utils/account-api.js';

test('normalizeWpUser maps WP user to account format', () => {
  const user = normalizeWpUser({
    id: 42,
    display_name: 'Анна Петрова',
    user_email: 'anna@example.com',
    first_name: 'Анна',
    last_name: 'Петрова',
    phone: '+7 900 000-00-00',
  });

  assert.equal(user.id, 'wp-42');
  assert.equal(user.name, 'Анна Петрова');
  assert.equal(user.email, 'anna@example.com');
  assert.equal(user.phone, '+7 900 000-00-00');
  assert.equal(user.type, 'individual');
  assert.equal(user.backend, 'wordpress');
});
