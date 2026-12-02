(function () {
  'use strict';

  const KEY = 'connectedWishlist';
  let session = window.connectedSession || null;
  let items = [];

  function readLocal() {
    try {
      const value = JSON.parse(localStorage.getItem(KEY));
      return Array.isArray(value) ? value : [];
    } catch { return []; }
  }

  function keyOf(item) { return `${item.name}|${item.image}`; }
  function unique(list) { return Array.from(new Map(list.map((item) => [keyOf(item), item])).values()); }
  function saveLocal() { localStorage.setItem(KEY, JSON.stringify(unique(items))); }

  function updateCount() {
    window.dispatchEvent(new CustomEvent('connected:wishlist-count', { detail: items.length }));
  }

  function parseCard(card) {
    const button = card.querySelector('.buy-button');
    const source = button?.getAttribute('onclick') || '';
    const match = source.match(/ajouterarticle\('([^']+)',\s*([\d.]+)\s*,\s*'([^']+)'\)/);
    if (!match) return null;
    const image = new URL(match[3], window.location.href);
    return { name: match[1], price: Number(match[2]), image: image.pathname + image.search };
  }

  function isFavorite(item) { return items.some((candidate) => keyOf(candidate) === keyOf(item)); }

  async function api(method, item) {
    const response = await fetch('/php/api/wishlist.php', {
      method,
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': session.csrfToken },
      body: item ? JSON.stringify({ name: item.name, image: item.image }) : undefined,
    });
    if (!response.ok) {
      const error = new Error('Wishlist server request failed');
      error.status = response.status;
      throw error;
    }
    return response.json();
  }

  async function toggle(item) {
    const present = isFavorite(item);
    if (session?.authenticated) {
      const result = await api(present ? 'DELETE' : 'POST', item);
      items = result.items;
    } else {
      items = present ? items.filter((candidate) => keyOf(candidate) !== keyOf(item)) : unique([...items, item]);
      saveLocal();
    }
    renderStates();
    renderWishlistPage();
  }

  function renderStates() {
    document.querySelectorAll('[data-favorite-key]').forEach((button) => {
      const item = JSON.parse(button.dataset.product);
      const present = isFavorite(item);
      button.setAttribute('aria-pressed', String(present));
      button.setAttribute('aria-label', `${present ? 'Retirer' : 'Ajouter'} ${item.name} ${present ? 'des' : 'aux'} favoris`);
      button.textContent = present ? '♥' : '♡';
      button.title = present ? 'Retirer des favoris' : 'Ajouter aux favoris';
    });
    updateCount();
  }

  function enhanceCards() {
    document.querySelectorAll('.phone, .laptop, .smartwatch, .dell').forEach((card) => {
      if (card.dataset.enhanced === 'true') return;
      const item = parseCard(card);
      const buy = card.querySelector('.buy-button');
      if (!item || !buy) return;
      const image = card.querySelector('img');
      const heading = card.querySelector('h3');
      if (image && heading) image.alt = heading.textContent.trim();
      card.dataset.enhanced = 'true';
      const actions = document.createElement('div');
      actions.className = 'product-actions';
      buy.parentNode.insertBefore(actions, buy);
      actions.appendChild(buy);
      const favorite = document.createElement('button');
      favorite.type = 'button';
      favorite.className = 'favorite-button';
      favorite.dataset.favoriteKey = keyOf(item);
      favorite.dataset.product = JSON.stringify(item);
      favorite.setAttribute('aria-label', `Ajouter ${item.name} aux favoris`);
      favorite.addEventListener('click', () => toggle(item).catch(() => window.alert('Impossible de mettre à jour les favoris.')));
      actions.appendChild(favorite);
    });
    renderStates();
  }

  function renderWishlistPage() {
    const grid = document.getElementById('wishlist-grid');
    if (!grid) return;
    grid.replaceChildren();
    document.getElementById('wishlist-empty').hidden = items.length > 0;
    items.forEach((item) => {
      const card = document.createElement('article');
      card.className = 'wishlist-card';
      const image = document.createElement('img');
      const hasCatalogImage = /^\/Image\/(?:Categories|Promo)\/[^/?#\\]+\.(?:avif|jpe?g|png|webp)(?:\?offer=promotion)?$/.test(item.image);
      if (hasCatalogImage) {
        image.src = item.image;
      }
      image.alt = item.name;
      const title = document.createElement('h3');
      title.textContent = item.name;
      const price = document.createElement('p');
      price.className = 'wishlist-price';
      price.textContent = new Intl.NumberFormat('fr-MA', { style: 'currency', currency: 'MAD' }).format(item.price);
      const actions = document.createElement('div');
      actions.className = 'product-actions';
      const buy = document.createElement('button');
      buy.type = 'button'; buy.className = 'buy-button'; buy.textContent = 'Ajouter au panier';
      buy.disabled = !hasCatalogImage;
      buy.addEventListener('click', () => window.ajouterarticle(item.name, item.price, item.image));
      const remove = document.createElement('button');
      remove.type = 'button'; remove.className = 'favorite-button'; remove.textContent = '♥'; remove.title = 'Retirer des favoris';
      remove.addEventListener('click', () => toggle(item).catch(() => window.alert('Impossible de mettre à jour les favoris.')));
      actions.append(buy, remove);
      card.append(image, title, price, actions);
      grid.appendChild(card);
    });
  }

  async function useSession(nextSession) {
    session = nextSession;
    try {
      if (session.authenticated) {
        for (const item of readLocal()) {
          try {
            await api('POST', item);
            const remaining = readLocal().filter((candidate) => keyOf(candidate) !== keyOf(item));
            if (remaining.length) localStorage.setItem(KEY, JSON.stringify(remaining));
            else localStorage.removeItem(KEY);
          } catch (error) {
            if (error.status !== 422) break;
          }
        }
        items = (await api('GET')).items;
      } else {
        items = readLocal();
      }
    } catch {
      const status = document.getElementById('wishlist-status');
      if (status) status.textContent = 'Impossible de charger les favoris.';
      return;
    }
    enhanceCards();
    renderWishlistPage();
  }

  window.addEventListener('storage', (event) => {
    if (session?.authenticated === false && (event.key === KEY || event.key === null)) {
      items = readLocal();
      renderStates();
      renderWishlistPage();
    }
  });
  window.addEventListener('connected:session-ready', (event) => useSession(event.detail));
  if (session) useSession(session);
})();
