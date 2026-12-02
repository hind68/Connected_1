(function () {
  'use strict';

  const CART_KEY = 'connectedCart';
  let cart = [];

  function readCart() {
    try {
      const value = JSON.parse(localStorage.getItem(CART_KEY));
      return Array.isArray(value) ? value : [];
    } catch {
      return [];
    }
  }

  function saveCart() {
    localStorage.setItem(CART_KEY, JSON.stringify(cart));
    window.dispatchEvent(new CustomEvent('connected:cart-updated'));
  }

  function money(value) {
    return new Intl.NumberFormat('fr-MA', { style: 'currency', currency: 'MAD' }).format(value);
  }

  function cell(content) {
    const element = document.createElement('td');
    element.textContent = content;
    return element;
  }

  function renderCart() {
    const container = document.getElementById('cart-items');
    const subtotalElement = document.getElementById('subtotal');
    const emptyMessage = document.getElementById('empty-cart');
    container.replaceChildren();
    let subtotal = 0;

    cart.forEach((item, index) => {
      const quantity = window.ConnectedCart.normalizeQuantity(item.quantity) || 1;
      const price = Number(item.price) || 0;
      const total = price * quantity;
      subtotal += total;

      const row = document.createElement('tr');
      const imageCell = document.createElement('td');
      const image = document.createElement('img');
      image.src = String(item.image);
      image.alt = String(item.name);
      image.className = 'product-img';
      imageCell.appendChild(image);
      row.append(imageCell, cell(String(item.name)), cell(money(price)));

      const quantityCell = document.createElement('td');
      const input = document.createElement('input');
      input.type = 'number';
      input.className = 'quantity-input';
      input.value = String(quantity);
      input.min = '1';
      input.max = '99';
      input.addEventListener('change', () => updateQuantity(index, input.value));
      quantityCell.appendChild(input);

      const actionCell = document.createElement('td');
      const removeButton = document.createElement('button');
      removeButton.type = 'button';
      removeButton.className = 'remove-item';
      removeButton.textContent = 'Retirer';
      removeButton.addEventListener('click', () => removeItem(index));
      actionCell.appendChild(removeButton);

      row.append(quantityCell, cell(money(total)), actionCell);
      container.appendChild(row);
    });

    subtotalElement.textContent = money(subtotal);
    emptyMessage.hidden = cart.length !== 0;
  }

  function updateQuantity(index, value) {
    const quantity = window.ConnectedCart.normalizeQuantity(value);
    if (quantity === null) {
      renderCart();
      return;
    }
    cart[index].quantity = quantity;
    saveCart();
    renderCart();
  }

  function removeItem(index) {
    cart.splice(index, 1);
    saveCart();
    renderCart();
  }

  document.addEventListener('DOMContentLoaded', () => {
    cart = readCart();
    document.getElementById('clear-cart').addEventListener('click', () => {
      cart = [];
      saveCart();
      renderCart();
    });
    renderCart();
  });
})();
