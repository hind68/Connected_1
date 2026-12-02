'use strict';
const assert = require('node:assert/strict');
const cart = require('../js/cart-utils.js');

let items = cart.add([], { name: 'Téléphone', price: 1200, image: 'phone.jpg' });
items = cart.add(items, { name: 'Téléphone', price: 1200, image: 'phone.jpg' });
assert.equal(items.length, 1);
assert.equal(items[0].quantity, 2);
assert.equal(cart.total(items), 2400);
assert.equal(cart.normalizeQuantity(3), 3);
assert.equal(cart.normalizeQuantity(0), null);
assert.equal(cart.normalizeQuantity(100), null);
console.log('[OK] quantités, regroupement et total du panier');
