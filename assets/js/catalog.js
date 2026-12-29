(() => {
  'use strict';
  const money = new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' });
  const FAILED = 'Não foi possível carregar as peças. Verifique a conexão e tente novamente.';
  // Only names we can represent faithfully get a swatch; others show text alone.
  const SWATCHES = { branco: '#ffffff', 'off white': '#f6f1e6', 'off-white': '#f6f1e6', marfim: '#f4ecd8', pérola: '#efe8dc', champanhe: '#ecd9b8', nude: '#e3c1a8', bege: '#dcc7a5', dourado: '#c9a24b', prata: '#c3c6cb', cinza: '#8f9299', chumbo: '#55585e', preto: '#1c1a1b', marrom: '#6b4530', vermelho: '#b3202c', marsala: '#7c2f3a', vinho: '#65304c', rosa: '#eba9bd', rosé: '#dfa9a3', pink: '#e3187a', lilás: '#c9b3e0', lavanda: '#b9addd', roxo: '#6b3c8f', azul: '#3563b5', 'azul marinho': '#1c2a4d', 'azul royal': '#2445b8', 'azul serenity': '#a3bbdc', 'azul tiffany': '#81d1c9', verde: '#3f7d4f', esmeralda: '#0f7355', amarelo: '#f2cf4a', laranja: '#e57f2e', coral: '#f0816b', pêssego: '#f6c3a4' };

  const text = (tag, value, className = '') => {
    const element = document.createElement(tag);
    element.textContent = value;
    if (className) element.className = className;
    return element;
  };
  const icon = (name) => {
    const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
    Object.entries({ class: 'clv-icon', width: 18, height: 18, 'aria-hidden': 'true' }).forEach(([key, value]) => svg.setAttribute(key, value));
    const use = document.createElementNS('http://www.w3.org/2000/svg', 'use');
    use.setAttribute('href', `#clv-i-${name}`);
    svg.append(use);
    return svg;
  };
  const button = (label, className, handler) => {
    const element = text('button', label, className);
    element.type = 'button';
    element.addEventListener('click', handler);
    return element;
  };
  const iconButton = (name, label, className, handler) => {
    const element = button('', className, handler);
    element.append(icon(name));
    element.setAttribute('aria-label', label);
    return element;
  };
  const pieces = (count) => `${count} ${count === 1 ? 'peça' : 'peças'}`;
  const price = (product, className) => (product.price === null ? text('p', 'Preço sob consulta', `${className} clv-price-ask`) : text('p', money.format(Number(product.price)), className));

  document.querySelectorAll('[data-clv-catalog]').forEach((root) => {
    if (root.dataset.initialized) return;
    root.dataset.initialized = 'true';
    const find = (selector) => root.querySelector(selector);
    const api = root.dataset.api;
    const storageKey = `clv-interest:${api}`;
    const grid = find('.clv-grid');
    const feedback = find('.clv-feedback');
    const searchForm = find('.clv-search');
    const searchInput = searchForm.elements.namedItem('search');
    const priceForm = find('.clv-price-form');
    const minInput = priceForm.elements.namedItem('min_price');
    const maxInput = priceForm.elements.namedItem('max_price');
    const filtersPanel = find('.clv-filters');
    const productDialog = find('.clv-product-dialog');
    const selectionDialog = find('.clv-selection-dialog');
    const filtersDialog = find('.clv-filters-dialog');
    const bookingDialog = find('.clv-booking-dialog');
    const dialogs = [productDialog, selectionDialog, filtersDialog, bookingDialog];
    const toastRegion = find('.clv-toast-region');
    const filters = new Map();
    let categories = new Map();
    let wanted = new URLSearchParams(window.location.search).get('categoria');
    let ids = [];
    let page = 1;
    let pages = 0;
    let controller;
    let listSequence = 0;
    let searchTimer;

    // The light inside a button follows the pointer.
    root.addEventListener('pointermove', (event) => {
      const target = event.target.closest('.clv-btn');
      if (!target) return;
      const box = target.getBoundingClientRect();
      target.style.setProperty('--x', `${event.clientX - box.left}px`);
      target.style.setProperty('--y', `${event.clientY - box.top}px`);
    }, { passive: true });

    const readIds = () => {
      try {
        const stored = JSON.parse(localStorage.getItem(storageKey) || '[]');
        return Array.isArray(stored) ? [...new Set(stored.filter((id) => Number.isSafeInteger(id) && id > 0))].slice(0, 50) : [];
      } catch { return []; }
    };
    ids = readIds();

    const request = async (path, signal) => {
      const url = new URL(api);
      const [route, query = ''] = path.split('?');
      // Preserve rest_route when WordPress uses plain permalinks.
      if (url.searchParams.has('rest_route')) {
        url.searchParams.set('rest_route', `${url.searchParams.get('rest_route').replace(/\/$/, '')}/${route}`);
      } else {
        url.pathname = `${url.pathname.replace(/\/$/, '')}/${route}`;
      }
      new URLSearchParams(query).forEach((value, key) => url.searchParams.set(key, value));
      let response;
      try {
        response = await fetch(url, { signal, credentials: 'omit', headers: { Accept: 'application/json' } });
      } catch (error) {
        throw error.name === 'AbortError' ? error : new Error(FAILED);
      }
      let data;
      try { data = await response.json(); } catch { throw new Error(FAILED); }
      if (!response.ok) throw new Error(data.message || FAILED);
      return data;
    };

    /* Toasts */
    const placeToasts = () => (dialogs.find((dialog) => dialog.open) || root).append(toastRegion);
    const toast = (type, title, description = '', action) => {
      placeToasts();
      const item = text('div', '', `clv-toast clv-toast-${type}`);
      item.setAttribute('role', type === 'error' ? 'alert' : 'status');
      const content = text('div', '');
      content.append(text('strong', title));
      if (description) content.append(text('p', description));
      let timer;
      const dismiss = () => {
        clearTimeout(timer);
        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) { item.remove(); return; }
        item.inert = true;
        item.animate([{ opacity: 1, translate: '0 0' }, { opacity: 0, translate: '0 10px' }], { duration: 200, easing: 'ease-out', fill: 'forwards' }).onfinish = () => item.remove();
      };
      item.append(content);
      if (action) item.append(button(action.label, 'clv-toast-action', () => { dismiss(); action.run(); }));
      item.append(iconButton('x', 'Fechar notificação', 'clv-toast-close', dismiss));
      toastRegion.replaceChildren(item);
      const resume = () => { clearTimeout(timer); timer = setTimeout(dismiss, type === 'error' || action ? 8000 : 5000); };
      const pause = () => clearTimeout(timer);
      item.addEventListener('pointerenter', pause);
      item.addEventListener('pointerleave', () => { if (!item.contains(document.activeElement)) resume(); });
      item.addEventListener('focusin', pause);
      item.addEventListener('focusout', (event) => { if (!item.contains(event.relatedTarget)) resume(); });
      resume();
    };

    /* Dialogs */
    const openDialog = (dialog) => {
      toastRegion.replaceChildren();
      if (!dialog.open) dialog.showModal();
      dialog.append(toastRegion);
    };
    root.querySelectorAll('.clv-close').forEach((element) => element.addEventListener('click', () => element.closest('dialog').close()));
    dialogs.forEach((dialog) => {
      dialog.addEventListener('close', placeToasts);
      dialog.addEventListener('click', (event) => {
        const box = dialog.getBoundingClientRect();
        if (event.target === dialog && (event.clientX < box.left || event.clientX > box.right || event.clientY < box.top || event.clientY > box.bottom)) dialog.close();
      });
    });

    /* Interest list */
    const updateButtons = () => {
      find('.clv-count').textContent = ids.length;
      find('.clv-count').classList.toggle('clv-count-on', ids.length > 0);
      root.querySelectorAll('[data-select-product]').forEach((element) => {
        const selected = ids.includes(Number(element.dataset.selectProduct));
        const label = selected ? 'Na sua lista' : 'Adicionar à visita';
        element.replaceChildren(icon(selected ? 'check' : 'plus'), text('span', label));
        element.setAttribute('aria-label', `${label}: ${element.dataset.name}`);
        element.setAttribute('aria-pressed', String(selected));
      });
    };
    const persist = () => {
      try { localStorage.setItem(storageKey, JSON.stringify(ids)); }
      catch { toast('warning', 'Lista salva só nesta página', 'O navegador não permitiu guardar sua seleção.'); }
      updateButtons();
      // Keep multiple shortcode instances on the same page synchronized.
      window.dispatchEvent(new CustomEvent('clv-interest-change', { detail: { key: storageKey, ids } }));
    };
    const openSelection = () => {
      if (productDialog.open) productDialog.close();
      openDialog(selectionDialog);
      loadSelection();
    };
    const add = (product, quiet = false) => {
      if (ids.includes(product.id)) return;
      if (ids.length >= 50) { toast('warning', 'Sua lista está completa', 'O limite é de 50 peças. Remova uma para incluir outra.'); return; }
      ids = [...ids, product.id];
      persist();
      if (selectionDialog.open) loadSelection();
      report('select', product.id);
      if (!quiet) toast('success', 'Adicionada à sua lista', product.name, { label: 'Ver lista', run: openSelection });
    };
    const remove = (product) => {
      ids = ids.filter((id) => id !== product.id);
      persist();
      if (selectionDialog.open) loadSelection();
      toast('info', 'Removida da lista', product.name, { label: 'Desfazer', run: () => add(product, true) });
    };
    const selectButton = (product, style) => {
      const element = button('', `clv-btn ${style} clv-add`, () => (ids.includes(product.id) ? remove(product) : add(product)));
      element.dataset.selectProduct = product.id;
      element.dataset.name = product.name;
      return element;
    };

    const photo = (product, index, sizes, eager = false) => {
      const image = product.images[index];
      const placeholder = () => {
        const element = text('div', '', 'clv-no-image');
        element.append(icon('image'), text('span', 'Sem foto'));
        return element;
      };
      if (!image) return placeholder();
      const element = document.createElement('img');
      element.loading = eager ? 'eager' : 'lazy';
      element.decoding = 'async';
      element.alt = image.alt || product.name;
      if (image.srcset) { element.sizes = sizes; element.srcset = image.srcset; }
      element.src = image.thumbnail;
      element.addEventListener('error', () => element.replaceWith(placeholder()), { once: true });
      return element;
    };

    /* Product details */
    const report = (type, product) => window.dispatchEvent(new CustomEvent('clv-track', { detail: { type, product } }));
    const openProduct = (product) => {
      report('product', product.id);
      find('.clv-product-title').textContent = product.name;
      const gallery = find('.clv-gallery');
      const track = text('div', '', 'clv-track');
      const total = product.images.length;
      (total ? product.images : [null]).forEach((image, index) => {
        const slide = text('div', '', 'clv-slide');
        slide.append(photo(product, index, '(max-width: 760px) 100vw, 560px', index === 0));
        track.append(slide);
      });
      gallery.replaceChildren(track);
      if (total > 1) {
        track.tabIndex = 0;
        track.setAttribute('role', 'group');
        track.setAttribute('aria-label', `Fotos de ${product.name}`);
        let current = 0;
        const thumbs = text('div', '', 'clv-thumbs');
        const go = (index) => track.scrollTo({ left: track.clientWidth * ((index + total) % total) });
        product.images.forEach((image, index) => {
          const thumb = button('', 'clv-thumb', () => go(index));
          thumb.setAttribute('aria-label', `Foto ${index + 1} de ${total}`);
          thumb.append(photo(product, index, '56px'));
          thumbs.append(thumb);
        });
        const mark = () => [...thumbs.children].forEach((thumb, index) => thumb.setAttribute('aria-current', String(index === current)));
        track.addEventListener('scroll', () => {
          const index = Math.round(track.scrollLeft / (track.clientWidth || 1));
          if (index !== current) { current = index; mark(); }
        }, { passive: true });
        mark();
        gallery.append(
          iconButton('chevron-left', 'Foto anterior', 'clv-icon-btn clv-gallery-prev', () => go(current - 1)),
          iconButton('chevron-right', 'Próxima foto', 'clv-icon-btn clv-gallery-next', () => go(current + 1)),
          thumbs,
        );
      }
      const body = find('.clv-product-body');
      const details = text('dl', '', 'clv-specs');
      [['Categoria', product.categories.map((term) => term.name).join(', ')], ['Tamanho', product.size], ['Cor', product.color], ['Código', product.code]].forEach(([label, value]) => {
        if (!value) return;
        const row = text('div', '');
        row.append(text('dt', label), text('dd', value));
        details.append(row);
      });
      body.replaceChildren(price(product, 'clv-price'));
      if (product.description) body.append(text('p', product.description, 'clv-description'));
      body.append(details, selectButton(product, 'clv-btn-solid'), text('p', 'Adicionar à visita não reserva a locação.', 'clv-hint'));
      updateButtons();
      openDialog(productDialog);
      productDialog.scrollTop = 0;
    };

    /* Grid */
    const renderCard = (product) => {
      const card = text('article', '', 'clv-card');
      const image = button('', 'clv-card-image', () => openProduct(product));
      image.setAttribute('aria-label', `Ver ${product.name}`);
      const sizes = '(max-width: 760px) 50vw, 300px';
      image.append(photo(product, 0, sizes));
      if (product.images.length > 1) {
        const second = photo(product, 1, sizes);
        second.alt = '';
        second.classList.add('clv-second');
        image.append(second);
      }
      const title = text('h3', '');
      title.append(button(product.name, 'clv-title-button', () => openProduct(product)));
      const meta = [product.code && `Cód. ${product.code}`, product.size && `Tam. ${product.size}`, product.color].filter(Boolean).join(' · ');
      card.append(image, title);
      if (meta) card.append(text('p', meta, 'clv-meta'));
      card.append(price(product, 'clv-card-price'), selectButton(product, 'clv-btn-line'));
      return card;
    };
    const load = async () => {
      controller?.abort();
      const active = new AbortController();
      controller = active;
      feedback.hidden = true;
      find('.clv-pagination').hidden = true;
      grid.setAttribute('aria-busy', 'true');
      if (!grid.querySelector('.clv-card')) {
        grid.replaceChildren(...Array.from({ length: 8 }, () => text('div', '', 'clv-skeleton')));
      }
      const params = new URLSearchParams([...filters]);
      params.set('order', find('.clv-order').value);
      params.set('page', page);
      try {
        const data = await request(`products?${params}`, active.signal);
        if (active.signal.aborted) return;
        pages = data.pages;
        grid.replaceChildren(...data.items.map(renderCard));
        find('.clv-result-count').textContent = pieces(data.total);
        find('.clv-filters-apply').textContent = data.total ? `Ver ${pieces(data.total)}` : 'Nenhuma peça encontrada';
        if (!data.items.length) {
          const empty = text('div', '', 'clv-empty');
          empty.append(text('p', filters.size ? 'Nenhuma peça com esses filtros.' : 'Nenhuma peça publicada ainda.'));
          if (filters.size) empty.append(button('Limpar filtros', 'clv-btn clv-btn-line', () => clearFilters()));
          grid.append(empty);
        }
        find('.clv-pagination').hidden = pages <= 1;
        find('.clv-page-label').textContent = `${page} de ${pages}`;
        find('.clv-prev').disabled = page <= 1;
        find('.clv-next').disabled = page >= pages;
        updateButtons();
      } catch (error) {
        if (active.signal.aborted) return;
        grid.replaceChildren();
        find('.clv-result-count').textContent = '';
        feedback.firstElementChild.textContent = error.message;
        feedback.hidden = false;
      } finally {
        if (controller === active) grid.setAttribute('aria-busy', 'false');
      }
    };

    /* Filters apply as soon as they change. */
    const categoryLabel = (id) => {
      const item = categories.get(id);
      const parent = item && categories.get(String(item.parent));
      return item ? `${parent ? `${parent.name} · ` : ''}${item.name}` : 'Categoria';
    };
    const shareCategory = () => {
      const url = new URL(window.location.href);
      const slug = categories.get(filters.get('category'))?.slug;
      if ((url.searchParams.get('categoria') || undefined) === slug) return;
      if (slug) url.searchParams.set('categoria', slug); else url.searchParams.delete('categoria');
      window.history.replaceState(window.history.state, '', url);
    };
    const renderFilters = () => {
      const chosen = categories.get(filters.get('category'));
      const opened = chosen && String(chosen.parent || chosen.id);
      filtersPanel.querySelectorAll('[data-parent]').forEach((option) => { option.hidden = option.dataset.parent !== opened; });
      filtersPanel.querySelectorAll('[data-value]').forEach((option) => option.setAttribute('aria-pressed', String(filters.get(option.dataset.filter) === option.dataset.value)));
      const applied = find('.clv-active-filters');
      const display = (key, value) => {
        if (key === 'category') return categoryLabel(value);
        if (key === 'min_price') return `A partir de ${money.format(Number(value))}`;
        if (key === 'max_price') return `Até ${money.format(Number(value))}`;
        return key === 'search' ? `“${value}”` : value;
      };
      applied.replaceChildren(...[...filters].map(([key, value]) => {
        const label = display(key, value);
        const chip = button(label, 'clv-chip', () => {
          if (key === 'search') searchInput.value = '';
          if (key === 'min_price') minInput.value = '';
          if (key === 'max_price') maxInput.value = '';
          setFilter(key, '');
        });
        chip.append(icon('x'));
        chip.setAttribute('aria-label', `Remover filtro: ${label}`);
        return chip;
      }));
      if (filters.size > 1) applied.append(button('Limpar tudo', 'clv-link', () => clearFilters()));
      applied.hidden = filters.size === 0;
      const count = [...filters.keys()].filter((key) => key !== 'search').length;
      find('.clv-filter-count').textContent = count;
      find('.clv-filter-count').hidden = count === 0;
    };
    const changed = () => { page = 1; wanted = null; renderFilters(); shareCategory(); load(); };
    const setFilter = (key, value) => {
      if ((filters.get(key) || '') === value) return;
      if (value) filters.set(key, value); else filters.delete(key);
      changed();
    };
    const clearFilters = () => {
      clearTimeout(searchTimer);
      filters.clear();
      searchInput.value = '';
      minInput.value = '';
      maxInput.value = '';
      maxInput.setCustomValidity('');
      changed();
    };
    const loadFilters = async () => {
      let data;
      // The catalog stays usable without filters; load() reports connection failures.
      try { data = await request('filters'); } catch { return; }
      const groups = {
        category: data.categories.map((term) => [String(term.id), term.name]),
        size: data.sizes.map((value) => [value, value]),
        color: data.colors.map((value) => [value, value]),
      };
      categories = new Map(data.categories.map((term) => [String(term.id), term]));
      if (wanted) {
        const match = data.categories.find((term) => term.slug === wanted);
        if (match) filters.set('category', String(match.id));
        wanted = null;
      }
      Object.entries(groups).forEach(([key, options]) => {
        const group = filtersPanel.querySelector(`[data-group="${key}"]`);
        group.hidden = options.length === 0;
        group.querySelector('.clv-options').replaceChildren(...options.map(([value, label]) => {
          const option = button('', 'clv-option', () => setFilter(key, filters.get(key) === value ? '' : value));
          option.dataset.filter = key;
          option.dataset.value = value;
          if (key === 'category' && categories.get(value).parent) {
            option.dataset.parent = categories.get(value).parent;
            option.classList.add('clv-option-sub');
          }
          const swatch = key === 'color' && SWATCHES[label.trim().toLocaleLowerCase('pt-BR')];
          if (swatch) {
            const dot = text('span', '', 'clv-swatch');
            dot.style.backgroundColor = swatch;
            option.append(dot);
          }
          option.append(text('span', label));
          if (key !== 'size') option.append(icon('check'));
          return option;
        }));
      });
      filtersPanel.querySelector('[data-group="price"]').hidden = !data.price;
      // Sorting offers prices only, so it needs at least one priced product.
      find('.clv-sort').hidden = !data.price;
      if (data.price) {
        minInput.placeholder = Math.floor(data.price.min);
        maxInput.placeholder = Math.ceil(data.price.max);
      }
      root.classList.toggle('clv-no-filters', !data.price && !Object.values(groups).some((options) => options.length));
      renderFilters();
    };
    searchInput.addEventListener('input', () => {
      clearTimeout(searchTimer);
      searchTimer = setTimeout(() => setFilter('search', searchInput.value.trim()), 350);
    });
    searchForm.addEventListener('submit', (event) => {
      event.preventDefault();
      clearTimeout(searchTimer);
      setFilter('search', searchInput.value.trim());
    });
    const applyPrice = () => {
      const invalid = minInput.value !== '' && maxInput.value !== '' && Number(minInput.value) > Number(maxInput.value);
      maxInput.setCustomValidity(invalid ? 'O valor final deve ser maior que o inicial.' : '');
      if (!priceForm.reportValidity()) return;
      const before = JSON.stringify([...filters]);
      [['min_price', minInput.value], ['max_price', maxInput.value]].forEach(([key, value]) => { if (value) filters.set(key, value); else filters.delete(key); });
      if (before !== JSON.stringify([...filters])) changed();
    };
    priceForm.addEventListener('change', applyPrice);
    priceForm.addEventListener('submit', (event) => { event.preventDefault(); applyPrice(); });

    // One set of filters: beside the grid on wide layouts, inside a dialog on narrow ones.
    const arrange = () => {
      const narrow = root.clientWidth < 860;
      const slot = narrow ? find('.clv-filters-slot') : find('.clv-side');
      if (filtersPanel.parentElement !== slot) slot.append(filtersPanel);
      if (!narrow && filtersDialog.open) filtersDialog.close();
      root.classList.toggle('clv-narrow', narrow);
    };
    new ResizeObserver(arrange).observe(root);
    arrange();

    /* List panel */
    const loadSelection = async () => {
      const sequence = ++listSequence;
      const status = find('.clv-selection-status');
      const list = find('.clv-selection-items');
      const requested = [...ids];
      find('.clv-selection-retry').hidden = true;
      find('.clv-selection-book').hidden = !requested.length;
      if (!requested.length) {
        list.replaceChildren();
        status.textContent = 'Sua lista está vazia. Adicione as peças que quer provar na visita.';
        return;
      }
      if (!list.children.length) status.textContent = 'Carregando…';
      try {
        const data = await request(`products?per_page=50&ids=${requested.join(',')}`);
        if (sequence !== listSequence) return;
        const products = new Map(data.items.map((product) => [product.id, product]));
        const missing = requested.filter((id) => !products.has(id));
        if (missing.length) {
          ids = ids.filter((id) => !missing.includes(id));
          persist();
          find('.clv-selection-book').hidden = !ids.length;
        }
        status.textContent = `${pieces(ids.length)} para provar.${missing.length ? ' Retiramos as que não estão mais disponíveis.' : ''}`;
        list.replaceChildren(...requested.filter((id) => products.has(id)).map((id) => {
          const product = products.get(id);
          const item = text('li', '', 'clv-selection-item');
          const open = button('', 'clv-selection-product', () => { selectionDialog.close(); openProduct(product); });
          const info = text('span', '');
          info.append(text('strong', product.name), text('small', [product.code && `Cód. ${product.code}`, product.color].filter(Boolean).join(' · ')));
          open.append(photo(product, 0, '64px'), info);
          item.append(open, iconButton('trash-2', `Remover ${product.name}`, 'clv-icon-btn clv-icon-plain', () => remove(product)));
          return item;
        }));
      } catch (error) {
        if (sequence !== listSequence) return;
        status.textContent = `${error.message} Sua lista foi mantida.`;
        find('.clv-selection-retry').hidden = false;
      }
    };

    const start = async () => {
      const filtersReady = loadFilters();
      if (wanted) await filtersReady;
      load();
    };
    const turn = (step) => {
      page += step;
      load();
      root.scrollIntoView({ block: 'start' });
    };
    find('.clv-order').addEventListener('change', () => { page = 1; load(); });
    find('.clv-prev').addEventListener('click', () => { if (page > 1) turn(-1); });
    find('.clv-next').addEventListener('click', () => { if (page < pages) turn(1); });
    find('.clv-retry').addEventListener('click', start);
    find('.clv-selection-open').addEventListener('click', openSelection);
    find('.clv-selection-retry').addEventListener('click', loadSelection);
    find('.clv-selection-book').addEventListener('click', () => {
      selectionDialog.close();
      openDialog(bookingDialog);
      report('booking_start');
      bookingDialog.querySelector('[data-clv-booking]').dispatchEvent(new CustomEvent('clv-booking-open', { detail: { ids } }));
    });
    find('.clv-filters-open').addEventListener('click', () => openDialog(filtersDialog));
    find('.clv-filters-apply').addEventListener('click', () => filtersDialog.close());
    const sync = (newIds) => { ids = [...newIds]; updateButtons(); if (selectionDialog.open) loadSelection(); };
    window.addEventListener('storage', (event) => { if (event.key === storageKey || event.key === null) sync(readIds()); });
    window.addEventListener('clv-interest-change', (event) => {
      if (event.detail.key === storageKey && JSON.stringify(event.detail.ids) !== JSON.stringify(ids)) sync(event.detail.ids);
    });
    updateButtons();
    start();
  });
})();
