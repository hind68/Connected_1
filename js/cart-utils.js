(function (root, factory) {
  const api = factory();
  if (typeof module === 'object' && module.exports) module.exports = api;
  else root.ConnectedCart = api;
})(typeof globalThis !== 'undefined' ? globalThis : this, function () {
  'use strict';
  const MAX_QUANTITY = 99;
  const imageBase = (globalThis.location?.origin || 'http://localhost') + '/html/';

  function imageKey(image) {
    try {
      return new URL(image, imageBase).href;
    } catch {
      return image;
    }
  }

  function normalizeQuantity(value) {
    const quantity = Number.parseInt(value, 10);
    return Number.isInteger(quantity) && quantity >= 1 && quantity <= MAX_QUANTITY ? quantity : null;
  }
  function total(items) {
    return items.reduce((sum, item) => sum + (Number(item.price) || 0) * (normalizeQuantity(item.quantity) || 1), 0);
  }
  function add(items, product) {
    const copy = items.map((item) => ({ ...item }));
    const key = imageKey(product.image);
    const existing = copy.find((item) => item.name === product.name && imageKey(item.image) === key);
    if (existing) {
      const previousQuantity = Number.parseInt(existing.quantity, 10);
      // Older versions could store 100 after an add at the limit.
      const quantity = previousQuantity === MAX_QUANTITY + 1
        ? MAX_QUANTITY
        : normalizeQuantity(previousQuantity) || 1;
      existing.quantity = Math.min(quantity + 1, MAX_QUANTITY);
    } else {
      copy.push({ ...product, price: Number(product.price), quantity: 1 });
    }
    return copy;
  }
  return { normalizeQuantity, total, add };
});
