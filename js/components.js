(function () {
  'use strict';

  const path = window.location.pathname.toLowerCase();
  const active = (segment) => (path === '/' && segment === '/index.html') || path.endsWith(segment.toLowerCase()) ? ' aria-current="page"' : '';
  const header = document.querySelector('header');

  if (header) {
    header.className = 'site-header';
    header.innerHTML = `
      <nav class="site-nav" aria-label="Navigation principale">
        <a class="site-brand" href="/index.html"><img src="/Image/Icones/white%20logo.png" alt=""><span>CONNECTED</span></a>
        <ul class="nav-links" id="main-navigation">
          <li><a href="/index.html"${active('/index.html')}>Accueil</a></li>
          <li><a href="/html/categorie1.html"${active('/html/categorie1.html')}>Smartphones</a></li>
          <li><a href="/html/categorie2.html"${active('/html/categorie2.html')}>Laptops</a></li>
          <li><a href="/html/categorie3.html"${active('/html/categorie3.html')}>Wearables</a></li>
          <li><a href="/html/promo.html"${active('/html/promo.html')}>Promotion</a></li>
        </ul>
        <div class="nav-tools">
          <a class="nav-tool" href="/html/favoris.html"${active('/html/favoris.html')} aria-label="Favoris"><img src="/Image/Icones/white%20heart.png" alt=""><span class="nav-label">Favoris</span><span class="nav-badge" data-wishlist-count></span></a>
          <a class="nav-tool" href="/html/cartPage.html"${active('/html/cartpage.html')} aria-label="Panier"><img src="/Image/Icones/white%20shopping%20cart.png" alt=""><span class="nav-label">Panier</span><span class="nav-badge" data-cart-count></span></a>
          <a class="nav-tool nav-account" data-account-link href="/php/login.php" aria-label="Compte"><img src="/Image/Icones/white%20sign%20in.png" alt=""><span class="account-label">Compte</span></a>
        </div>
        <button class="menu-toggle" type="button" aria-controls="main-navigation" aria-expanded="false" aria-label="Ouvrir le menu">☰</button>
      </nav>`;
    const toggle = header.querySelector('.menu-toggle');
    toggle.addEventListener('click', () => {
      const open = header.dataset.open !== 'true';
      header.dataset.open = String(open);
      toggle.setAttribute('aria-expanded', String(open));
      toggle.setAttribute('aria-label', open ? 'Fermer le menu' : 'Ouvrir le menu');
    });
    document.body.classList.add('has-site-header');
  }

  const footer = document.querySelector('footer');
  if (footer) {
    footer.className = 'site-footer';
    footer.innerHTML = `<p>CONNECTED · Démonstration e-commerce</p><div class="footer-links"><a href="https://github.com/hind68" target="_blank" rel="noreferrer">GitHub</a></div>`;
  }

  function cartCount() {
    try {
      const cart = JSON.parse(localStorage.getItem('connectedCart'));
      return Array.isArray(cart) ? cart.reduce((total, item) => total + (Number(item.quantity) || 0), 0) : 0;
    } catch { return 0; }
  }
  function renderCount(kind, count) {
    const badge = header?.querySelector(`[data-${kind}-count]`);
    if (!badge) return;
    badge.textContent = String(count);
    const link = badge.closest('a');
    link.setAttribute('aria-label', `${kind === 'cart' ? 'Panier' : 'Favoris'} (${count})`);
  }
  const updateCart = () => renderCount('cart', cartCount());
  updateCart();
  window.addEventListener('connected:cart-updated', updateCart);
  window.addEventListener('connected:wishlist-count', (event) => renderCount('wishlist', event.detail));
  window.addEventListener('storage', (event) => {
    if (event.key === 'connectedCart' || event.key === null) updateCart();
  });
  window.addEventListener('pageshow', (event) => {
    if (event.persisted) window.location.reload();
  });

  fetch('/php/api/session-status.php', { credentials: 'same-origin' })
    .then((response) => {
      if (!response.ok) throw new Error('Session unavailable');
      return response.json();
    })
    .then((state) => {
      if (state.authenticated) {
        const account = document.querySelector('[data-account-link]');
        if (account) {
          const menu = document.createElement('details');
          menu.className = 'nav-account account-menu';
          const summary = document.createElement('summary');
          summary.className = 'nav-tool';
          summary.setAttribute('aria-label', 'Compte de ' + (state.firstName || 'l’utilisateur'));
          summary.append(...account.childNodes);
          summary.querySelector('.account-label').textContent = state.firstName || 'Compte';
          const panel = document.createElement('div');
          panel.className = 'account-menu-panel';
          const profile = document.createElement('a');
          profile.href = '/php/index.php';
          profile.textContent = 'Mon compte';
          const form = document.createElement('form');
          form.method = 'post';
          form.action = '/php/logout.php';
          form.className = 'nav-logout-form';
          const token = document.createElement('input');
          token.type = 'hidden'; token.name = 'csrf_token'; token.value = state.csrfToken;
          const button = document.createElement('button');
          button.type = 'submit'; button.className = 'nav-logout'; button.textContent = 'Déconnexion';
          form.append(token, button);
          panel.append(profile, form);
          menu.append(summary, panel);
          account.replaceWith(menu);
          document.addEventListener('click', (event) => {
            if (!menu.contains(event.target)) menu.open = false;
          });
          menu.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && menu.open) {
              menu.open = false;
              summary.focus();
            }
          });
        }
      }
      window.connectedSession = state;
      window.dispatchEvent(new CustomEvent('connected:session-ready', { detail: state }));
    })
    .catch(() => {});
})();
