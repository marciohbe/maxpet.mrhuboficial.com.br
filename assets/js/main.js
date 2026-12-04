// MaxPet — Vanilla JS (Navegação, Autocomplete, Histórico local & Eventos GA4)
document.addEventListener('DOMContentLoaded', () => {
  // 1. Menu mobile
  const toggle = document.querySelector('.menu-toggle');
  const nav = document.getElementById('menu-principal');
  if (toggle && nav) {
    toggle.addEventListener('click', () => {
      const open = nav.classList.toggle('open');
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
      toggle.setAttribute('aria-label', open ? 'Fechar menu' : 'Abrir menu');
    });
  }

  // 2. Helper GA4 + Beacon interno anônimo (LGPD-safe, sem PII)
  const track = (eventName, gaParams = {}, beaconData = null) => {
    window.dataLayer = window.dataLayer || [];
    window.dataLayer.push({ event: eventName, ...gaParams });
    if (typeof window.gtag === 'function') {
      window.gtag('event', eventName, gaParams);
    }
    if (beaconData && navigator.sendBeacon) {
      const payload = JSON.stringify({
        event_name: eventName,
        page_path: location.pathname,
        ...beaconData,
      });
      navigator.sendBeacon('/api/track.php', new Blob([payload], { type: 'application/json' }));
    }
  };

  // 3. Autocomplete da busca
  const input = document.getElementById('campo-busca');
  const box = document.getElementById('search-suggestions');
  let debounceTimer = null;

  const escHtml = (s) => String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

  if (input && box) {
    input.addEventListener('input', () => {
      clearTimeout(debounceTimer);
      const q = input.value.trim();
      if (q.length < 2) {
        box.hidden = true;
        box.innerHTML = '';
        return;
      }
      debounceTimer = setTimeout(async () => {
        try {
          const resp = await fetch('/api/busca-sugestoes.php?q=' + encodeURIComponent(q));
          if (!resp.ok) return;
          const data = await resp.json();
          const items = [];
          (data.subcategorias || []).forEach((s) => {
            items.push(`<a class="sug-item sug-cat" role="option" href="${escHtml(s.url_path)}"><span>Categoria</span><strong>${escHtml(s.nome)}</strong></a>`);
          });
          (data.keywords || []).forEach((k) => {
            const href = k.target_url || ('/busca?q=' + encodeURIComponent(k.keyword));
            items.push(`<a class="sug-item" role="option" href="${escHtml(href)}"><span>Sugestão</span><strong>${escHtml(k.keyword)}</strong></a>`);
          });
          (data.produtos || []).forEach((p) => {
            items.push(`<a class="sug-item sug-prod" role="option" href="/oferta/${escHtml(p.slug)}"><strong>${escHtml(p.titulo)}</strong><em>${escHtml(p.preco)}</em></a>`);
          });
          if (items.length === 0) {
            box.hidden = true;
            box.innerHTML = '';
          } else {
            box.innerHTML = items.join('');
            box.hidden = false;
          }
        } catch (_) {
          box.hidden = true;
        }
      }, 220);
    });

    document.addEventListener('click', (ev) => {
      if (!box.contains(ev.target) && ev.target !== input) {
        box.hidden = true;
      }
    });

    input.addEventListener('keydown', (ev) => {
      if (ev.key === 'Escape') {
        box.hidden = true;
      }
    });
  }

  // 4. Histórico local de pesquisas (localStorage apenas no navegador)
  const STORAGE_KEY = 'maxpet_recent_searches';
  const searchStats = document.querySelector('[data-search-term]');
  if (searchStats) {
    const term = searchStats.getAttribute('data-search-term') || '';
    const cnt = parseInt(searchStats.getAttribute('data-search-count') || '0', 10);
    if (term.trim().length >= 2) {
      track('search', { search_term: term, results_count: cnt }, { event_name: 'search' });
      try {
        const prev = JSON.parse(localStorage.getItem(STORAGE_KEY) || '[]').filter((t) => t !== term);
        prev.unshift(term);
        localStorage.setItem(STORAGE_KEY, JSON.stringify(prev.slice(0, 6)));
      } catch (_) {}
    }
  }
  const recentWrap = document.getElementById('recent-searches');
  const recentList = document.getElementById('recent-searches-list');
  if (recentWrap && recentList) {
    try {
      const saved = JSON.parse(localStorage.getItem(STORAGE_KEY) || '[]');
      if (saved.length > 0) {
        recentList.innerHTML = saved.map((t) => `<a class="chip" href="/busca?q=${encodeURIComponent(t)}">${escHtml(t)}</a>`).join('');
        recentWrap.hidden = false;
      }
    } catch (_) {}
  }

  // 5. Eventos GA4 + Beacon: view_item_list, select_item, view_item, affiliate_click, view_guide, view_comparison
  document.querySelectorAll('[data-view-list]').forEach((el) => {
    const listName = el.getAttribute('data-view-list') || 'catalog';
    const count = el.querySelectorAll('.card').length;
    if (count > 0) {
      track('view_item_list', { item_list_name: listName, item_count: count });
    }
  });

  document.querySelectorAll('[data-select-item]').forEach((el) => {
    el.addEventListener('click', () => {
      const card = el.closest('.card');
      if (!card) return;
      track('select_item', {
        item_id: card.getAttribute('data-product-id'),
        item_category: card.getAttribute('data-category'),
        price: parseFloat(card.getAttribute('data-price') || '0'),
      });
    });
  });

  const ofertaEl = document.querySelector('[data-view-item]');
  if (ofertaEl) {
    const pid = parseInt(ofertaEl.getAttribute('data-view-item') || '0', 10);
    const price = parseFloat(ofertaEl.getAttribute('data-item-price') || '0');
    const extra = ofertaEl.getAttribute('data-item-extra') === '1' ? 1 : 0;
    track('view_item', {
      currency: 'BRL',
      value: price,
      items: [{
        item_id: String(pid),
        item_name: ofertaEl.getAttribute('data-item-name') || '',
        item_category: ofertaEl.getAttribute('data-item-category') || '',
        price,
      }],
    }, { produto_id: pid, price, comissao_extra: extra });
  }

  document.querySelectorAll('[data-affiliate-click]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const pid = parseInt(btn.getAttribute('data-affiliate-click') || '0', 10);
      const cid = parseInt(btn.getAttribute('data-cat-id') || '0', 10) || null;
      const price = parseFloat(btn.getAttribute('data-price') || '0');
      const extra = btn.getAttribute('data-extra') === '1' ? 1 : 0;
      track('affiliate_click', {
        currency: 'BRL',
        value: price,
        item_id: String(pid),
        extra_commission: extra === 1,
        marketplace: 'Shopee',
      }, { produto_id: pid, categoria_id: cid, price, comissao_extra: extra });
    });
  });

  const edEl = document.querySelector('[data-editorial-id]');
  if (edEl) {
    const cid = parseInt(edEl.getAttribute('data-editorial-id') || '0', 10);
    const tipo = edEl.getAttribute('data-editorial-type') || 'guia';
    const evName = tipo === 'comparativo' ? 'view_comparison' : 'view_guide';
    track(evName, { content_id: cid, content_type: tipo }, { conteudo_id: cid });
  }
});
