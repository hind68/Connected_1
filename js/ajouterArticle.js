(function () {
  'use strict';

  const CART_KEY = 'connectedCart';

  function readCart() {
    try {
      const value = JSON.parse(localStorage.getItem(CART_KEY));
      return Array.isArray(value) ? value : [];
    } catch {
      return [];
    }
  }

  window.ajouterarticle = function ajouterArticle(name, price, image) {
    const numericPrice = Number(price);
    if (typeof name !== 'string' || name.trim() === '' || !Number.isFinite(numericPrice) || numericPrice < 0) {
      return;
    }

    const cart = window.ConnectedCart.add(readCart(), { name: name.trim(), price: numericPrice, image: String(image) });

    localStorage.setItem(CART_KEY, JSON.stringify(cart));
    window.dispatchEvent(new CustomEvent('connected:cart-updated'));
    window.alert(`${name} a été ajouté au panier.`);
  };

})();
