(() => {
  const menuButton = document.getElementById('mobile-menu-button');
  const menu = document.getElementById('main-nav');
  if (menuButton && menu) {
    menuButton.addEventListener('click', () => {
      const open = menu.classList.toggle('open');
      menuButton.setAttribute('aria-expanded', String(open));
      menuButton.setAttribute('aria-label', open ? 'Fechar menu' : 'Abrir menu');
    });
    menu.addEventListener('click', event => {
      if (event.target.closest('a')) { menu.classList.remove('open'); menuButton.setAttribute('aria-expanded', 'false'); }
    });
  }
  const toast = document.getElementById('toast');
  window.showToast = message => {
    if (!toast) return;
    toast.textContent = message;
    toast.classList.add('show');
    clearTimeout(window.__cantinhoToastTimer);
    window.__cantinhoToastTimer = setTimeout(() => toast.classList.remove('show'), 2600);
  };
  const searchForms = document.querySelectorAll('.nav-search, .catalog-search');
  searchForms.forEach(form => {
    const input = form.querySelector('input[type="search"]');
    if (!input) return;
    input.addEventListener('input', () => {
      const cards = [...document.querySelectorAll('.products-grid .product-card')];
      if (!cards.length) return;
      const query = input.value.trim().toLocaleLowerCase('pt-BR');
      let visible = 0;
      cards.forEach(card => {
        const match = card.textContent.toLocaleLowerCase('pt-BR').includes(query);
        card.hidden = !match;
        if (match) visible++;
      });
      let empty = document.querySelector('[data-search-empty]');
      if (!empty) {
        empty = document.createElement('div');
        empty.dataset.searchEmpty = '';
        empty.className = 'empty-products search-empty';
        empty.innerHTML = '<h3>Nenhum produto corresponde a esta busca</h3><p>Experimente outro termo ou consulte a equipe pelo WhatsApp.</p>';
        cards[0].parentElement.appendChild(empty);
      }
      if (empty) empty.hidden = visible > 0;
    });
  });
})();
