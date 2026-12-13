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
const catalogProduct = {
  name: 'S24 Ultra',
  price: 18000,
  image: '../Image/Promo/S24 ultra.jpg?offer=promotion',
};
const favoriteProduct = {
  ...catalogProduct,
  image: '/Image/Promo/S24%20ultra.jpg?offer=promotion',
};
const absoluteProduct = { ...favoriteProduct, image: 'http://localhost' + favoriteProduct.image };

const merged = cart.add(cart.add(cart.add([], catalogProduct), favoriteProduct), absoluteProduct);
assert.equal(merged.length, 1);
assert.equal(merged[0].quantity, 3);
assert.equal(cart.total(merged), 54000);
assert.equal(cart.add(cart.add([], favoriteProduct), catalogProduct).length, 1);

const regularProduct = { ...favoriteProduct, image: favoriteProduct.image.split('?')[0] };
assert.equal(cart.add(merged, regularProduct).length, 2);

const atLimit = cart.add([{ ...catalogProduct, quantity: 98 }], favoriteProduct);
assert.equal(atLimit[0].quantity, 99);
const afterExtra = cart.add(atLimit, absoluteProduct);
assert.equal(afterExtra.length, 1);
assert.equal(afterExtra[0].quantity, 99);
assert.equal(cart.total(afterExtra), 1782000);
assert.equal(cart.add([{ ...catalogProduct, quantity: 100 }], favoriteProduct)[0].quantity, 99);

console.log('[OK] quantités, regroupement et total du panier');
