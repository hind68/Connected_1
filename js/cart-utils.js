(function (root, factory) {
  const api = factory();
  if (typeof module === 'object' && module.exports) module.exports = api;
  else root.ConnectedCart = api;
})(typeof globalThis !== 'undefined' ? globalThis : this, function () {
  'use strict';
  function normalizeQuantity(value) {
    const quantity = Number.parseInt(value, 10);
    return Number.isInteger(quantity) && quantity >= 1 && quantity <= 99 ? quantity : null;
  }
  function total(items) {
    return items.reduce((sum, item) => sum + (Number(item.price) || 0) * (normalizeQuantity(item.quantity) || 1), 0);
  }
  function add(items, product) {
    const copy = items.map((item) => ({ ...item }));
    const existing = copy.find((item) => item.name === product.name && item.image === product.image);
    if (existing) existing.quantity = (normalizeQuantity(existing.quantity) || 1) + 1;
    else copy.push({ ...product, price: Number(product.price), quantity: 1 });
    return copy;
  }
  return { normalizeQuantity, total, add };
});
