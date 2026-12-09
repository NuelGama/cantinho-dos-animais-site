(() => {
  const key = 'cantinho_cart_v1';
  try { if (document.body?.dataset.clearCart === 'true') localStorage.removeItem(key); } catch {}
  const money = value => new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(value);
  const escapeHtml = value => String(value ?? '').replace(/[&<>"']/g, char => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[char]);
  const read = () => {
    try {
      const value = JSON.parse(localStorage.getItem(key) || '[]');
      return Array.isArray(value) ? value.filter(row => row && Number.isInteger(Number(row.id)) && Number(row.id) > 0 && Number(row.quantity) > 0) : [];
    } catch { return []; }
  };
  const save = cart => { localStorage.setItem(key, JSON.stringify(cart)); render(); };
  const count = cart => cart.reduce((sum, row) => sum + Number(row.quantity || 0), 0);
  const totals = cart => {
    let sum = 0, priced = true;
    cart.forEach(row => { const price = Number(row.price); if (row.price === '' || !Number.isFinite(price)) priced = false; else sum += price * row.quantity; });
    return { sum, priced };
  };
  const render = () => {
    const cart = read();
    document.querySelectorAll('[data-cart-count]').forEach(el => { el.textContent = count(cart); });
    const list = document.getElementById('cart-items');
    const subtotalEl = document.getElementById('cart-subtotal');
    const deliveryEl = document.getElementById('cart-delivery');
    const totalEl = document.getElementById('cart-total');
    const submit = document.getElementById('checkout-submit');
    const hiddenCart = document.getElementById('checkout-cart');
    const { sum, priced } = totals(cart);
    if (subtotalEl) subtotalEl.textContent = cart.length && priced ? money(sum) : cart.length ? 'A confirmar' : money(0);
    let deliveryText = 'A confirmar', totalText = cart.length && priced ? money(sum) : cart.length ? 'A confirmar' : money(0);
    const method = document.getElementById('delivery_method');
    const config = document.getElementById('cart-config');
    if (method?.value === 'pickup') { deliveryText = money(0); totalText = priced ? money(sum) : cart.length ? 'A confirmar' : money(0); }
    else if (method?.value === 'delivery' && config && cart.length) {
      const normalize = value => String(value || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLocaleLowerCase('pt-BR');
      const areas = (config.dataset.areas || '').split(/[,;/]|\s+e\s+/i).map(normalize).map(value => value.trim()).filter(Boolean);
      const neighborhood = normalize(document.getElementById('delivery_neighborhood')?.value);
      const served = neighborhood && areas.some(area => neighborhood.includes(area));
      const threshold = Number(config.dataset.threshold || 0);
      const feeKnown = config.dataset.fee !== '' && Number.isFinite(Number(config.dataset.fee));
      if (!neighborhood) { deliveryText = 'Informe a localidade'; totalText = cart.length && priced ? money(sum) : 'A confirmar'; }
      else if (!served) { deliveryText = 'Consulte a área'; totalText = 'A confirmar'; }
      else if (priced && sum > threshold) { deliveryText = 'Grátis'; totalText = money(sum); }
      else if (feeKnown) { const fee = Number(config.dataset.fee); deliveryText = money(fee); totalText = priced ? money(sum + fee) : 'A confirmar'; }
      else { deliveryText = 'A confirmar'; totalText = 'A confirmar'; }
    }
    if (deliveryEl) deliveryEl.textContent = deliveryText;
    if (totalEl) totalEl.textContent = totalText;
    if (hiddenCart) hiddenCart.value = JSON.stringify(cart.map(({ id, quantity }) => ({ id, quantity })));
    if (submit) submit.disabled = cart.length === 0;
    if (list) {
      if (!cart.length) {
        list.innerHTML = '<div class="cart-empty"><h3>Sua sacola está vazia</h3><p>Explore o catálogo para encontrar produtos para seu pet.</p><a class="btn btn-green" href="produtos.php">Ver produtos</a></div>';
      } else {
        list.innerHTML = cart.map(row => {
          const line = row.price === '' || !Number.isFinite(Number(row.price)) ? 'Preço a confirmar' : money(Number(row.price) * row.quantity);
          return `<article class="cart-row" data-row-id="${Number(row.id)}"><img src="${escapeHtml(row.image || 'assets/logo-cantinho.png')}" alt=""><div class="cart-row-info"><h3>${escapeHtml(row.name)}</h3><small>${row.price === '' ? 'Valor confirmado pela loja' : money(Number(row.price)) + ' cada'}</small><div class="cart-qty"><button type="button" data-qty="-1" aria-label="Diminuir quantidade">−</button><span>${Number(row.quantity)}</span><button type="button" data-qty="1" aria-label="Aumentar quantidade">+</button></div></div><div class="cart-row-end"><strong class="cart-line-price">${line}</strong><button class="remove-cart" type="button" data-remove aria-label="Remover ${escapeHtml(row.name)}">×</button></div></article>`;
        }).join('');
      }
    }
    const deliveryFields = document.getElementById('delivery-fields');
    const address = document.getElementById('delivery_address');
    const neighborhood = document.getElementById('delivery_neighborhood');
    if (method && deliveryFields) {
      const isDelivery = method.value === 'delivery';
      deliveryFields.hidden = !isDelivery;
      if (address) address.required = isDelivery;
      if (neighborhood) neighborhood.required = isDelivery;
    }
  };
  document.addEventListener('click', event => {
    const add = event.target.closest('[data-cart-add]');
    if (add) {
      const cart = read(), id = Number(add.dataset.cartAdd), stock = add.dataset.stock === '' ? null : Number(add.dataset.stock);
      const existing = cart.find(row => Number(row.id) === id);
      if (existing) {
        if (stock !== null && existing.quantity >= stock) { window.showToast?.('Quantidade máxima disponível atingida.'); return; }
        existing.quantity++;
      } else {
        if (stock === 0) { window.showToast?.('Consulte a disponibilidade com a loja.'); return; }
        cart.push({ id, name: add.dataset.name || 'Produto', price: add.dataset.price || '', image: add.dataset.image || '', quantity: 1, stock });
      }
      save(cart); window.showToast?.('Produto adicionado à sacola.'); return;
    }
    const row = event.target.closest('[data-row-id]');
    if (!row) return;
    const id = Number(row.dataset.rowId), cart = read(), item = cart.find(entry => Number(entry.id) === id);
    if (!item) return;
    if (event.target.closest('[data-remove]')) { save(cart.filter(entry => Number(entry.id) !== id)); return; }
    const button = event.target.closest('[data-qty]');
    if (button) {
      const next = item.quantity + Number(button.dataset.qty);
      if (next < 1) { save(cart.filter(entry => Number(entry.id) !== id)); return; }
      if (item.stock !== null && Number.isFinite(Number(item.stock)) && next > Number(item.stock)) { window.showToast?.('Quantidade máxima disponível atingida.'); return; }
      item.quantity = next; save(cart);
    }
  });
  document.getElementById('delivery_method')?.addEventListener('change', render);
  document.getElementById('delivery_neighborhood')?.addEventListener('input', render);
  document.getElementById('checkout-form')?.addEventListener('submit', event => {
    const cart = read();
    if (!cart.length) { event.preventDefault(); window.showToast?.('Adicione pelo menos um produto à sacola.'); return; }
    document.getElementById('checkout-cart').value = JSON.stringify(cart.map(({ id, quantity }) => ({ id, quantity })));
  });
  window.addEventListener('storage', render);
  render();
})();
