/* Nibas Storefront — Interactive UI Controller (Hero Slider, Category Carousel, Cart & Wishlist) */
(() => {
  const CART_KEY = 'nibas.cart.v1';
  const WISH_KEY = 'nibas.wish.v1';

  const readStore = (key, fallback) => {
    try { return JSON.parse(localStorage.getItem(key)) ?? fallback; } catch { return fallback; }
  };
  const writeStore = (key, val) => {
    try { localStorage.setItem(key, JSON.stringify(val)); } catch {}
  };

  let cart = readStore(CART_KEY, []);
  let wish = readStore(WISH_KEY, []);

  const filterToggle = document.querySelector('[data-filter-toggle]');
  const catalogFilters = document.getElementById('nbCatalogFilters');
  if (filterToggle && catalogFilters) {
    filterToggle.hidden = false;
    document.querySelector('.nb-store')?.classList.add('js-ready');
    filterToggle.addEventListener('click', () => {
      const open = catalogFilters.classList.toggle('open');
      filterToggle.setAttribute('aria-expanded', String(open));
    });
  }

  document.querySelectorAll('.qo-form').forEach((form) => {
    const payment = form.querySelector('[name="payment_method"]');
    const details = form.querySelector('[data-online-details]');
    if (!payment || !details) return;
    const update = () => {
      const online = payment.value === 'online';
      details.hidden = !online;
      details.style.display = online ? '' : 'none';
      details.querySelectorAll('input').forEach((input) => { input.required = online; });
    };
    payment.addEventListener('change', update);
    update();
  });

  // Hero Slider
  const slider = document.querySelector('[data-nb-slider]');
  if (slider) {
    const slides = [...slider.querySelectorAll('.nb-slide')];
    const dots = [...slider.querySelectorAll('.nb-hero-dot')];
    let idx = 0;
    const show = (next) => {
      idx = (next + slides.length) % slides.length;
      slides.forEach((s, i) => s.classList.toggle('active', i === idx));
      dots.forEach((d, i) => d.classList.toggle('active', i === idx));
    };
    dots.forEach((dot, i) => dot.addEventListener('click', () => show(i)));
    if (slides.length > 1) setInterval(() => show(idx + 1), 5500);
  }

  // Category Carousel Arrows
  document.querySelectorAll('[data-cat-scroll]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const track = document.querySelector('.nb-cat-track');
      if (!track) return;
      const dir = Number(btn.dataset.catScroll || 1);
      track.scrollBy({ left: dir * 280, behavior: 'smooth' });
    });
  });

  // Cart Drawer Rendering
  const drawer = document.querySelector('[data-nb-drawer]');
  const backdrop = document.querySelector('[data-nb-backdrop]');
  const drawerBody = document.querySelector('[data-nb-cart-items]');
  const drawerTotal = document.querySelector('[data-nb-cart-total]');

  const toggleDrawer = (open) => {
    drawer?.classList.toggle('open', open);
    backdrop?.classList.toggle('open', open);
  };

  document.querySelectorAll('[data-open-cart]').forEach((el) => el.addEventListener('click', () => toggleDrawer(true)));
  document.querySelectorAll('[data-close-cart]').forEach((el) => el.addEventListener('click', () => toggleDrawer(false)));
  backdrop?.addEventListener('click', () => toggleDrawer(false));

  const formatBDT = (amount) => '৳' + Number(amount || 0).toLocaleString('bn-BD', { maximumFractionDigits: 0 });

  function renderCart() {
    const count = cart.reduce((sum, item) => sum + item.qty, 0);
    const total = cart.reduce((sum, item) => sum + item.price * item.qty, 0);

    document.querySelectorAll('[data-cart-count]').forEach((el) => { el.textContent = count; });
    document.querySelectorAll('[data-cart-total-mini]').forEach((el) => { el.textContent = formatBDT(total); });
    if (drawerTotal) drawerTotal.textContent = formatBDT(total);

    if (!drawerBody) return;
    if (!cart.length) {
      drawerBody.innerHTML = '<div style="text-align:center;padding:48px 16px;color:#6b7280"><p style="margin:0 0 8px;font-weight:600;color:#111827">আপনার কার্টটি খালি</p><small>পছন্দের পণ্য কার্টে যোগ করুন</small></div>';
      return;
    }
    drawerBody.innerHTML = cart.map((item) => `
      <div class="nb-cart-item">
        <img src="${item.image || '/market/seat.jpg'}" alt="">
        <div>
          <strong style="font-size:13.5px;display:block;line-height:1.35">${item.name}</strong>
          <small style="color:#ea580c;font-weight:700">${formatBDT(item.price)}</small>
          <div class="nb-qty-ctrl">
            <button type="button" data-qty-id="${item.id}" data-step="-1">−</button>
            <span>${item.qty}</span>
            <button type="button" data-qty-id="${item.id}" data-step="1">+</button>
          </div>
        </div>
        <button type="button" data-remove-id="${item.id}" aria-label="মুছুন" style="border:0;background:transparent;color:#9ca3af;font-size:18px;padding:4px">×</button>
      </div>
    `).join('');
  }

  document.addEventListener('click', (e) => {
    const addBtn = e.target.closest('[data-add-cart]');
    if (addBtn) {
      e.preventDefault();
      const item = {
        id: addBtn.dataset.id,
        name: addBtn.dataset.name,
        price: Number(addBtn.dataset.price || 0),
        image: addBtn.dataset.image || '',
        url: addBtn.dataset.url || '#'
      };
      const existing = cart.find((c) => c.id === item.id);
      if (existing) existing.qty += 1;
      else cart.push({ ...item, qty: 1 });
      writeStore(CART_KEY, cart);
      const event = {content_ids:[String(item.id)], content_type:'product', currency:'BDT', value:item.price};
      if (window.fbq) window.fbq('track', 'AddToCart', event);
      if (window.ttq?.track) window.ttq.track('AddToCart', {content_id:String(item.id), currency:'BDT', value:item.price});
      renderCart();
      toggleDrawer(true);
      return;
    }

    const qtyBtn = e.target.closest('[data-qty-id]');
    if (qtyBtn) {
      const id = qtyBtn.dataset.qtyId;
      const step = Number(qtyBtn.dataset.step);
      cart = cart.map((c) => c.id === id ? { ...c, qty: c.qty + step } : c).filter((c) => c.qty > 0);
      writeStore(CART_KEY, cart);
      renderCart();
      return;
    }

    const remBtn = e.target.closest('[data-remove-id]');
    if (remBtn) {
      cart = cart.filter((c) => c.id !== remBtn.dataset.removeId);
      writeStore(CART_KEY, cart);
      renderCart();
      return;
    }

    const wishBtn = e.target.closest('[data-wish-id]');
    if (wishBtn) {
      e.preventDefault();
      const id = wishBtn.dataset.wishId;
      if (wish.includes(id)) wish = wish.filter((w) => w !== id);
      else wish.push(id);
      writeStore(WISH_KEY, wish);
      syncWish();
    }
  });

  function syncWish() {
    document.querySelectorAll('[data-wish-count]').forEach((el) => { el.textContent = wish.length; });
    document.querySelectorAll('[data-wish-id]').forEach((btn) => {
      btn.classList.toggle('active', wish.includes(btn.dataset.wishId));
    });
  }

  renderCart();
  syncWish();
})();
