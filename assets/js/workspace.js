(() => {
  'use strict';
  const app = document.querySelector('.clva-app');
  if (!app) return;
  const setSide = (open) => {
    app.classList.toggle('is-menu-open', open);
    app.querySelector('[data-side-open]').setAttribute('aria-expanded', String(open));
  };
  const toggle = app.querySelector('[data-side-toggle]');
  const labelSide = () => {
    const mini = app.classList.contains('is-mini');
    const label = mini ? 'Abrir menu' : 'Recolher menu';
    toggle.setAttribute('aria-expanded', String(!mini));
    toggle.setAttribute('aria-label', label);
    toggle.title = label;
  };
  toggle.addEventListener('click', () => {
    if (app.classList.contains('is-menu-open')) { setSide(false); return; }
    const mini = app.classList.toggle('is-mini');
    try { localStorage.setItem('clva-side', mini ? 'mini' : 'open'); } catch { /* Only this page. */ }
    labelSide();
  });
  labelSide();
  app.querySelector('[data-side-open]').addEventListener('click', () => { setSide(true); toggle.focus(); });
  app.querySelector('[data-scrim]').addEventListener('click', () => setSide(false));
  const region = app.querySelector('.clva-toasts');
  const confirmDialog = app.querySelector('.clva-confirm:not(.clva-dialog)');
  const node = (tag, value, className) => {
    const element = document.createElement(tag);
    element.textContent = value;
    if (className) element.className = className;
    return element;
  };
  const still = window.matchMedia('(prefers-reduced-motion: reduce)');
  const ease = 'cubic-bezier(.22, .61, .36, 1)';
  const running = new WeakMap();
  const floats = '.clva-found, .clva-picked, .clva-color-list';
  const reveals = '.clva-recipients, .clva-hours-times, .clva-hours-times [data-second], .clva-unsaved, .clva-form-error, .clva-taken, .clva-help, .clva-add-email, [data-other-time], [data-result-for], [data-deal-name], .clva-dialog-form .clva-field';
  const play = (element, frames, duration, done) => {
    running.get(element)?.cancel();
    const animation = element.animate(frames, { duration, easing: ease });
    running.set(element, animation);
    animation.onfinish = () => { running.delete(element); done?.(); };
    animation.oncancel = () => done?.();
  };
  const shape = (element, height = element.offsetHeight) => {
    const { marginTop, marginBottom, paddingTop, paddingBottom } = getComputedStyle(element);
    return { height: `${height}px`, opacity: 1, marginTop, marginBottom, paddingTop, paddingBottom, overflow: 'clip' };
  };
  const nothing = { height: '0px', opacity: 0, marginTop: '0px', marginBottom: '0px', paddingTop: '0px', paddingBottom: '0px', overflow: 'clip' };
  const lifted = [{ opacity: 0, translate: '0 8px', filter: 'blur(4px)' }, { opacity: 1, translate: '0 0', filter: 'blur(0)' }];
  const grow = (element) => { if (!still.matches && element.offsetHeight) play(element, [nothing, shape(element)], 280); };
  const leave = (element) => {
    element.inert = true;
    if (still.matches || !element.offsetHeight) { element.remove(); return; }
    play(element, [shape(element), nothing], 220, () => element.remove());
  };
  const resize = (element, change) => {
    const before = element.offsetHeight;
    change();
    const after = element.offsetHeight;
    if (!still.matches && before !== after) play(element, [{ height: `${before}px`, overflow: 'clip' }, { height: `${after}px`, overflow: 'clip' }], 260);
  };
  const watcher = new MutationObserver((records) => {
    const first = new Map();
    records.forEach((record) => { if (!first.has(record.target)) first.set(record.target, record.oldValue !== null); });
    first.forEach((was, element) => {
      const now = element.hidden;
      if (was === now || still.matches || !element.matches(`${floats}, ${reveals}`)) return;
      running.get(element)?.cancel();
      if (now) element.hidden = false;
      const visible = element.offsetHeight > 0;
      const { display } = getComputedStyle(element);
      const frames = element.matches(floats) ? lifted : [nothing, shape(element)];
      if (now) element.hidden = true;
      if (!visible) return;
      if (!now) { play(element, frames, 280); return; }
      element.style.setProperty('display', display, 'important');
      play(element, [...frames].reverse(), 220, () => element.style.removeProperty('display'));
    });
    watcher.takeRecords();
  });
  watcher.observe(app, { subtree: true, attributes: true, attributeFilter: ['hidden'], attributeOldValue: true });
  const notify = (type, title, message = '') => {
    (confirmDialog.open ? confirmDialog : app).append(region);
    const item = node('div', '', `clva-toast clva-toast-${type}`);
    item.setAttribute('role', type === 'error' ? 'alert' : 'status');
    item.setAttribute('aria-atomic', 'true');
    const symbol = node('span', type === 'success' ? '✓' : type === 'error' ? '!' : 'i', 'clva-toast-symbol');
    symbol.setAttribute('aria-hidden', 'true');
    const content = node('div', '');
    content.append(node('strong', title));
    if (message) content.append(node('p', message));
    const close = node('button', '×', 'clva-toast-close');
    close.type = 'button';
    close.setAttribute('aria-label', 'Fechar notificação');
    let timer;
    const dismiss = () => { clearTimeout(timer); if (!item.inert) leave(item); };
    item.addEventListener('clva-dismiss', dismiss);
    close.addEventListener('click', dismiss);
    item.append(symbol, content, close);
    region.append(item);
    const shown = [...region.children].filter((toast) => !toast.inert);
    shown.slice(0, Math.max(0, shown.length - 3)).forEach((toast) => toast.dispatchEvent(new Event('clva-dismiss')));
    const resume = () => { clearTimeout(timer); timer = setTimeout(dismiss, type === 'error' ? 10000 : 6000); };
    item.addEventListener('pointerenter', () => clearTimeout(timer));
    item.addEventListener('pointerleave', () => { if (!item.contains(document.activeElement)) resume(); });
    item.addEventListener('focusin', () => clearTimeout(timer));
    item.addEventListener('focusout', (event) => { if (!item.contains(event.relatedTarget)) resume(); });
    resume();
  };
  const flashKey = `clva-flash:${app.dataset.api}`;
  const redirect = (url, message) => {
    try { sessionStorage.setItem(flashKey, message); } catch { /* The operation still succeeded. */ }
    window.location.assign(url);
  };
  try {
    const message = sessionStorage.getItem(flashKey);
    if (message) { sessionStorage.removeItem(flashKey); notify('success', message); }
  } catch { /* Storage is optional. */ }
  const send = async (route, data) => {
    const url = new URL(app.dataset.api);
    if (url.searchParams.has('rest_route')) url.searchParams.set('rest_route', `${url.searchParams.get('rest_route').replace(/\/$/, '')}/${route}`);
    else url.pathname = `${url.pathname.replace(/\/$/, '')}/${route}`;
    const response = await fetch(url, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': app.dataset.nonce }, body: JSON.stringify(data) });
    let result;
    try { result = await response.json(); } catch { throw new Error('O servidor não respondeu como esperado. Seus dados permanecem no formulário.'); }
    if (!response.ok) throw Object.assign(new Error(result.message || 'Não foi possível salvar. Atualize a página se sua sessão tiver expirado.'), { code: result.code });
    return result;
  };
  const finder = app.querySelector('[data-find]');
  const query = finder.querySelector('input[type="search"]');
  const found = finder.querySelector('.clva-found');
  let findTimer;
  let findSequence = 0;
  const closeFound = () => { found.hidden = true; query.setAttribute('aria-expanded', 'false'); };
  const group = (title, items) => {
    if (!items.length) return [];
    return [node('p', title), ...items.map((item) => {
      const link = node('a', '');
      link.href = item.url;
      if (item.image) { const image = document.createElement('img'); image.src = item.image; image.alt = ''; link.append(image); }
      const text = node('span', '');
      text.append(node('b', item.title), node('small', item.detail));
      link.append(text);
      return link;
    })];
  };
  query.addEventListener('input', () => {
    clearTimeout(findTimer);
    const term = query.value.trim();
    const current = ++findSequence;
    if (term.length < 2) { closeFound(); return; }
    findTimer = setTimeout(async () => {
      let content;
      try {
        const result = await send('find', { q: term });
        content = [...group('Clientes', result.visits), ...group('Peças', result.products)];
        if (!content.length) content = [node('p', 'Nada encontrado.')];
      } catch { content = [node('p', 'Não foi possível buscar agora.')]; }
      if (current !== findSequence) return;
      found.replaceChildren(...content);
      found.hidden = false;
      query.setAttribute('aria-expanded', 'true');
    }, 250);
  });
  finder.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') { closeFound(); query.focus(); }
    if (!['ArrowDown', 'ArrowUp'].includes(event.key) || found.hidden) return;
    const links = [query, ...found.querySelectorAll('a')];
    event.preventDefault();
    links[(links.indexOf(document.activeElement) + (event.key === 'ArrowDown' ? 1 : -1) + links.length) % links.length].focus();
  });
  document.addEventListener('click', (event) => { if (!finder.contains(event.target)) closeFound(); });
  document.addEventListener('keydown', (event) => {
    if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') { event.preventDefault(); query.focus(); query.select(); }
    if (event.key === 'Escape') setSide(false);
  });
  const dirty = new Set();
  const picked = () => [...app.querySelectorAll('[data-pick]:checked')].map((input) => Number(input.value));
  const readHours = (form) => {
    const hours = Array.from({ length: 7 }, () => []);
    form.querySelectorAll('[data-day]').forEach((row) => {
      if (!row.querySelector('[data-open]').checked) return;
      hours[Number(row.dataset.day)] = [...row.querySelectorAll('[data-range]:not([hidden])')].map((range) => [...range.querySelectorAll('input')].map((input) => input.value));
    });
    return hours;
  };
  app.querySelectorAll('form[data-save]').forEach((form) => {
    let validationNotice = 0;
    form.addEventListener('invalid', (event) => {
      event.target.setAttribute('aria-invalid', 'true');
      if (Date.now() - validationNotice > 1000) {
        notify('error', 'Revise o formulário', 'Preencha os campos obrigatórios e confira os valores informados.');
        validationNotice = Date.now();
      }
    }, true);
    form.addEventListener('input', (event) => event.target.removeAttribute('aria-invalid'));
    form.addEventListener('input', () => dirty.add(form));
    form.addEventListener('change', () => dirty.add(form));
    form.addEventListener('submit', async (event) => {
      event.preventDefault();
      if (form.dataset.busy) return;
      if (form.dataset.uploading) { notify('info', 'As fotos ainda estão sendo enviadas', 'Espere terminar e salve de novo.'); return; }
      const kind = form.dataset.save;
      form.dispatchEvent(new Event('clva-collect'));
      const data = new FormData(form);
      const value = (name) => String(data.get(name) ?? '');
      const numbers = (name) => data.getAll(name).map(Number).filter(Number.isSafeInteger);
      let payload;
      if (kind === 'product') {
        const chosenColors = JSON.parse(value('colors'));
        const photos = value('photos').split(',').filter(Boolean).map(Number);
        payload = {
          ...Object.fromEntries(['title', 'description', 'code', 'price'].map((name) => [name, value(name)])),
          id: Number(value('id')), status: value('situation') === 'draft' ? 'draft' : 'publish', active: value('situation') === 'site',
          colors: chosenColors.map((color) => color.name), sizes: data.getAll('sizes[]'), tones: Object.fromEntries(chosenColors.filter((color) => color.tone).map((color) => [color.name, color.tone])),
          cover: photos[0] || 0, gallery: photos.slice(1), categories: numbers('categories[]'),
        };
      }
      if (kind === 'category') payload = { id: Number(value('id')), name: value('name'), parent: Number(value('parent')), visible: data.has('visible') };
      if (kind === 'category-delete') payload = { id: Number(value('id')), to: Number(value('to')) };
      if (kind === 'product-categories') payload = { ids: picked(), operation: value('operation'), category: Number(value('category')), from: Number(app.querySelector('[data-picked]').dataset.from) };
      if (kind === 'settings') payload = { hours: readHours(form), blocked_dates: value('blocked_dates').split(',').filter(Boolean), notify: data.has('notify'), notify_email: value('notify_email'), notify_client: data.has('notify_client'), rental_before: value('rental_before'), rental_after: value('rental_after'), rental_prep: value('rental_prep') };
      if (kind === 'rental') {
        const date = (name) => form.elements.namedItem(name).value;
        payload = {
          ...Object.fromEntries(['name', 'phone', 'notes'].map((name) => [name, value(name)])),
          ...Object.fromEntries(['event_date', 'starts_on', 'return_on'].map((name) => [name, date(name)])),
          id: Number(value('id')), visit: Number(value('visit')), with: Number(value('with')), prep_days: Number(date('prep_days')), products: numbers('products[]'),
        };
      }
      if (kind === 'rental-return') payload = {
        items: [...form.querySelectorAll('[data-return-list] li')].filter((row) => row.querySelector('input').checked).map((row) => ({ id: Number(row.dataset.id), state: row.querySelector('select').value })),
        date: value('date'), free_on: value('free_on'), notes: value('notes'),
      };
      const time = value('slot') === 'other' ? value('time') : value('slot');
      if (kind === 'visit') payload = {
        ...Object.fromEntries(['name', 'phone', 'email', 'source', 'event_type', 'event_date', 'event_place', 'notes', 'date'].map((name) => [name, value(name)])),
        id: Number(value('id')), time, products: numbers('products[]'), force: false,
      };
      if (kind === 'reschedule') payload = { id: Number(value('id')), date: value('date'), time, force: false };
      if (kind === 'result') payload = {
        id: Number(value('id')), outcome: value('outcome'), reason: value('reason'), notes: value('notes'), event_date: value('event_date'),
        items: value('outcome') === 'won' ? [...form.querySelectorAll('[data-deals] [data-deal]')].map((row) => ({
          product: Number(row.querySelector('[data-deal-product]').value || 0), name: row.querySelector('[data-deal-name] input').value,
          kind: row.querySelector('[data-deal-kind]').value, amount: row.querySelector('[data-deal-amount]').value,
        })) : [],
      };
      const submit = event.submitter || form.querySelector('[data-main]') || form.querySelector('[type="submit"]');
      const original = [...submit.childNodes];
      const errorBox = form.querySelector('.clva-form-error');
      errorBox.hidden = true;
      form.dataset.busy = 'true';
      form.setAttribute('aria-busy', 'true');
      submit.disabled = true;
      submit.replaceChildren(node('span', '', 'clva-spinner'), node('span', 'Salvando…'));
      try {
        let result;
        try { result = await send(kind, payload); } catch (error) {
          if (error.code !== 'clv_conflict') throw error;
          if (!(await askConfirmation('Encaixar mesmo assim?', `${error.message} A visita será marcada fora da agenda normal.`, 'Sim, encaixar'))) return;
          result = await send(kind, { ...payload, force: true });
        }
        dirty.delete(form);
        form.querySelectorAll('[data-unsaved]').forEach((item) => { item.hidden = true; });
        app.querySelectorAll('.clva-toast-error').forEach((item) => item.dispatchEvent(new Event('clva-dismiss')));
        if (kind === 'product' && event.submitter?.dataset.then === 'new') {
          const next = new URL(form.dataset.newUrl);
          next.searchParams.set('situacao', value('situation'));
          if (payload.categories.length) next.searchParams.set('categorias', payload.categories.join(','));
          redirect(next.href, `“${payload.title}” foi salva. Pode cadastrar a próxima.`);
          return;
        }
        if (kind === 'product' && !payload.id) { redirect(result.edit_url, result.message); return; }
        if (result.id) {
          form.elements.namedItem('id').value = result.id;
        }
        if (kind === 'product-categories' || kind === 'rental-return') { redirect(window.location.href, result.message); return; }
        if (result.redirect) { redirect(result.redirect, result.message); return; }
        notify('success', result.message, 'Suas alterações já foram aplicadas.');
      } catch (error) {
        errorBox.textContent = error.message;
        errorBox.hidden = false;
        notify('error', 'Não foi possível salvar', error.message);
      } finally {
        delete form.dataset.busy;
        form.setAttribute('aria-busy', 'false');
        submit.disabled = false;
        submit.replaceChildren(...original);
      }
    });
  });
  window.addEventListener('beforeunload', (event) => {
    if (dirty.size) { event.preventDefault(); event.returnValue = ''; }
  });
  const askConfirmation = (title, message, action) => new Promise((resolve) => {
    const yes = confirmDialog.querySelector('[data-confirm]');
    const no = confirmDialog.querySelector('[data-cancel]');
    confirmDialog.querySelector('h2').textContent = title;
    confirmDialog.querySelector('p').textContent = message;
    yes.textContent = action;
    let decision = false;
    const approve = () => { decision = true; confirmDialog.close(); };
    const cancel = () => confirmDialog.close();
    const finish = () => {
      yes.removeEventListener('click', approve);
      no.removeEventListener('click', cancel);
      app.append(region);
      resolve(decision);
    };
    yes.addEventListener('click', approve);
    no.addEventListener('click', cancel);
    confirmDialog.addEventListener('close', finish, { once: true });
    confirmDialog.showModal();
    no.focus();
  });
  app.querySelectorAll('[data-product-op]').forEach((control) => control.addEventListener('click', async () => {
    if (control.disabled) return;
    control.disabled = true;
    const operation = control.dataset.productOp;
    try {
      if (operation === 'trash' && !(await askConfirmation('Mover para a lixeira?', 'A peça deixará de aparecer no catálogo. Você poderá restaurá-la pela aba Lixeira.', 'Sim, mover para a lixeira'))) return;
      const result = await send('product-state', { id: Number(control.dataset.id), operation });
      redirect(window.location.href, result.message);
    } catch (error) { notify('error', 'A alteração não foi aplicada', error.message); }
    finally { control.disabled = false; }
  }));
  app.querySelectorAll('[data-visit-status]').forEach((control) => control.addEventListener('click', async () => {
    if (control.disabled) return;
    control.disabled = true;
    const status = control.dataset.visitStatus;
    try {
      if (status === 'cancelled' && !(await askConfirmation('Cancelar esta visita?', 'O horário volta a ficar livre para outras clientes. Se a confirmação para a cliente estiver ligada, ela recebe um aviso por e-mail.', 'Sim, cancelar visita'))) return;
      if ('hasResult' in control.dataset && !(await askConfirmation('Voltar para confirmada?', 'O resultado registrado nesta visita será apagado, com as peças, os valores e as reservas.', 'Sim, apagar resultado'))) return;
      const result = await send('appointment-status', { id: Number(control.dataset.id), status });
      redirect(window.location.href, result.message);
    } catch (error) { notify('error', 'A alteração não foi aplicada', error.message); }
    finally { control.disabled = false; }
  }));
  app.querySelectorAll('[data-rental-status]').forEach((control) => control.addEventListener('click', async () => {
    if (control.disabled) return;
    control.disabled = true;
    const status = control.dataset.rentalStatus;
    try {
      if (status === 'cancelled' && !(await askConfirmation('Cancelar esta reserva?', 'O período volta a ficar livre para outras clientes.', 'Sim, cancelar reserva'))) return;
      const result = await send('rental-status', { ids: control.dataset.ids.split(',').map(Number), status });
      redirect(window.location.href, result.message);
    } catch (error) { notify('error', 'A alteração não foi aplicada', error.message); }
    finally { control.disabled = false; }
  }));
  const shiftDay = (date, days) => { const day = new Date(`${date}T12:00:00Z`); day.setUTCDate(day.getUTCDate() + days); return day.toISOString().slice(0, 10); };
  const showDate = (date) => date.split('-').reverse().join('/');
  app.querySelectorAll('form[data-save="rental"]').forEach((form) => {
    const field = (name) => form.elements.namedItem(name);
    const [event, from, back, prep] = ['event_date', 'starts_on', 'return_on', 'prep_days'].map(field);
    if (event.matches(':disabled')) return;
    const note = form.querySelector('[data-rental-busy]');
    const free = form.querySelector('[data-rental-free]');
    const counter = form.querySelector('[data-free-count]');
    const items = [...form.querySelectorAll('[data-piece]')];
    const own = form.dataset.products.split(',').filter(Boolean);
    let sequence = 0;
    const check = async () => {
      from.max = event.value;
      back.min = event.value;
      const current = ++sequence;
      if (!from.value || !back.value || from.value > back.value || !prep.checkValidity() || prep.value === '') return;
      const until = shiftDay(back.value, Number(prep.value));
      free.textContent = `Livre para outra cliente a partir de ${showDate(shiftDay(until, 1))}.`;
      free.hidden = false;
      let busy;
      try { ({ busy } = await send('availability', { from: from.value, until, except: Number(field('id').value) })); } catch { return; }
      if (current !== sequence) return;
      const lost = [];
      items.forEach((item) => {
        const input = item.querySelector('input');
        const reason = busy[input.value];
        if (reason && input.checked) { input.checked = false; lost.push(item.querySelector('span').textContent.trim()); }
        input.disabled = Boolean(reason);
        item.querySelector('small').textContent = reason ? reason[0].toUpperCase() + reason.slice(1) : '';
      });
      if (items.length) {
        const rank = (item) => { const input = item.querySelector('input'); return input.checked ? 0 : input.disabled ? 2 : 1; };
        items[0].parentElement.append(...[...items].sort((a, b) => rank(a) - rank(b)));
        const total = items.filter((item) => !item.querySelector('input').disabled).length;
        counter.textContent = total === 1 ? '1 peça livre neste período.' : `${total} peças livres neste período.`;
      }
      const clash = own.find((id) => busy[id]);
      note.textContent = clash ? `Neste período a peça está ${busy[clash]}.` : lost.length ? `Indisponível neste período: ${lost.join(', ')}.` : '';
      note.hidden = !note.textContent;
    };
    event.addEventListener('change', () => {
      if (event.value) { from.value = shiftDay(event.value, -Number(form.dataset.before)); back.value = shiftDay(event.value, Number(form.dataset.after)); }
      check();
    });
    [from, back, prep].forEach((input) => input.addEventListener('change', check));
    check();
  });
  const returnDialog = document.getElementById('clva-return');
  if (returnDialog) {
    const form = returnDialog.querySelector('form');
    const [date, free, notes] = ['date', 'free_on', 'notes'].map((name) => form.elements.namedItem(name));
    const list = form.querySelector('[data-return-list]');
    let prep = 0;
    let touched = false;
    const suggest = () => {
      free.min = date.value;
      if (!touched && date.value) free.value = shiftDay(date.value, prep + 1);
    };
    date.addEventListener('change', suggest);
    free.addEventListener('change', () => { touched = true; });
    list.addEventListener('change', () => {
      const boxes = [...list.querySelectorAll('input')];
      boxes[0].setCustomValidity(boxes.some((box) => box.checked) ? '' : 'Marque pelo menos uma peça.');
      list.querySelectorAll('li').forEach((row) => { row.querySelector('select').disabled = !row.querySelector('input').checked; });
    });
    app.querySelectorAll('[data-return]').forEach((control) => control.addEventListener('click', () => {
      const data = JSON.parse(control.dataset.return);
      form.querySelector('.clva-form-error').hidden = true;
      list.replaceChildren(...data.items.map((item) => {
        const row = form.querySelector('[data-return-row]').content.firstElementChild.cloneNode(true);
        row.dataset.id = item.id;
        row.querySelector('span').textContent = item.name;
        row.querySelector('select').value = item.state;
        row.querySelector('select').setAttribute('aria-label', `Como voltou: ${item.name}`);
        row.classList.toggle('is-single', data.items.length === 1);
        return row;
      }));
      prep = data.prep;
      touched = Boolean(data.free);
      date.value = data.date;
      free.value = data.free;
      notes.value = data.notes;
      suggest();
      control.closest('.clva-menu')?.hidePopover();
      returnDialog.showModal();
    }));
  }
  app.querySelectorAll('[data-occupancy]').forEach((board) => {
    const { month, today } = board.dataset;
    const total = Number(getComputedStyle(board).getPropertyValue('--days'));
    const at = (track, event) => {
      const box = track.getBoundingClientRect();
      return Math.min(total, Math.max(1, Math.floor((event.clientX - box.left) / box.width * total) + 1));
    };
    const date = (day) => `${month}-${String(day).padStart(2, '0')}`;
    board.querySelectorAll('[data-track]').forEach((track) => {
      const hint = node('i', '', 'clva-occ-hint');
      hint.hidden = true;
      track.append(hint);
      track.addEventListener('pointermove', (event) => {
        const day = at(track, event);
        hint.hidden = event.target.closest('a, .clva-occ-prep') !== null || date(day) < today;
        hint.style.setProperty('--a', day - 1);
      });
      track.addEventListener('pointerleave', () => { hint.hidden = true; });
      track.addEventListener('click', (event) => {
        if (event.target.closest('a, .clva-occ-prep')) return;
        const day = date(at(track, event));
        if (day < today) return;
        const url = new URL(board.dataset.new);
        url.searchParams.set('peca', track.dataset.track);
        url.searchParams.set('evento', day);
        window.location.assign(url);
      });
    });
    const now = board.querySelector('.is-today');
    if (now && board.scrollWidth > board.clientWidth) board.scrollLeft = Math.max(0, now.offsetLeft - now.offsetWidth * 3);
  });
  const markUnsaved = (box) => {
    box.querySelector('[data-unsaved]').hidden = false;
    dirty.add(box.closest('form'));
  };
  const entry = (box, title, detail, label, remove) => {
    const item = box.querySelector('[data-row]').content.firstElementChild.cloneNode(true);
    item.querySelector('strong').textContent = title;
    item.querySelector('small').textContent = detail;
    const button = item.querySelector('button');
    button.setAttribute('aria-label', label);
    button.title = label;
    button.addEventListener('click', remove);
    return item;
  };
  app.querySelectorAll('[data-closed-days]').forEach((box) => {
    const form = box.closest('form');
    const target = box.querySelector('[name="blocked_dates"]');
    const [from, until] = [box.querySelector('[data-from]'), box.querySelector('[data-until]')];
    const { today } = box.dataset;
    const days = new Set(target.value.split(',').filter(Boolean));
    const at = (day) => new Date(`${day}T12:00:00Z`);
    const next = (day, count = 1) => { const date = at(day); date.setUTCDate(date.getUTCDate() + count); return date.toISOString().slice(0, 10); };
    const write = (day, options) => at(day).toLocaleDateString('pt-BR', { ...options, timeZone: 'UTC' });
    const full = (day) => write(day, { day: 'numeric', month: 'long', year: 'numeric' });
    const describe = ([first, last]) => {
      if (first === last) return full(first);
      if (first.slice(0, 7) === last.slice(0, 7)) return `${Number(first.slice(8))} a ${full(last)}`;
      return `${first.slice(0, 4) === last.slice(0, 4) ? write(first, { day: 'numeric', month: 'long' }) : full(first)} a ${full(last)}`;
    };
    const draw = () => {
      const groups = [];
      const ordered = [...days].sort();
      ordered.filter((day) => day >= today).forEach((day) => {
        const group = groups[groups.length - 1];
        if (group && next(group[1]) === day) { group[1] = day; group[2] += 1; } else groups.push([day, day, 1]);
      });
      target.value = ordered.join(',');
      const rows = groups.map((group) => {
        const title = describe(group);
        return entry(box, title, group[2] > 1 ? `${group[2]} dias` : write(group[0], { weekday: 'long' }), `Desbloquear ${title}`, () => {
          for (let day = group[0]; day <= group[1]; day = next(day)) days.delete(day);
          draw();
          markUnsaved(box);
          from.focus();
        });
      });
      const list = box.querySelector('[data-list]');
      resize(list, () => list.replaceChildren(...rows));
      box.querySelector('[data-empty]').hidden = groups.length > 0;
    };
    const limits = () => {
      until.disabled = !from.value;
      if (!from.value || until.value && until.value < from.value) until.value = '';
      until.min = from.value;
      until.max = from.value ? next(from.value, 366) : '';
    };
    const add = () => {
      if (!from.value || !from.checkValidity() || !until.checkValidity()) return false;
      const last = until.value || from.value;
      for (let day = from.value; day <= last; day = next(day)) days.add(day);
      from.value = '';
      limits();
      draw();
      markUnsaved(box);
      return true;
    };
    from.min = today;
    from.max = next(today, 1096);
    from.addEventListener('change', limits);
    box.querySelector('[data-add]').addEventListener('click', () => {
      if (!add() && from.reportValidity() && until.reportValidity()) from.focus();
    });
    form.addEventListener('clva-collect', add);
    draw();
  });
  app.querySelectorAll('[data-recipients]').forEach((box) => {
    const form = box.closest('form');
    const target = box.querySelector('[name="notify_email"]');
    const input = box.querySelector('#clva-new-email');
    const enabled = box.querySelector('[name="notify"]');
    const split = (text) => text.split(/[\s,;]+/).filter(Boolean);
    let emails = split(target.value);
    const merged = () => split(input.value).reduce((list, email) => (list.some((item) => item.toLowerCase() === email.toLowerCase()) ? list : [...list, email]), emails);
    const draw = () => {
      target.value = emails.join(', ');
      const rows = emails.map((email) => entry(box, email, '', `Remover ${email}`, () => {
        emails = emails.filter((item) => item !== email);
        draw();
        markUnsaved(box);
        input.focus();
      }));
      const list = box.querySelector('[data-list]');
      resize(list, () => list.replaceChildren(...rows));
      box.querySelector('[data-empty]').hidden = emails.length > 0;
      box.querySelector('[data-add-row]').hidden = emails.length >= 5;
      box.querySelector('[data-full]').hidden = emails.length < 5;
    };
    const toggle = () => {
      box.querySelector('[data-when-on]').hidden = !enabled.checked;
      input.disabled = !enabled.checked;
    };
    const validate = () => input.setCustomValidity(split(input.value).some((email) => !/^[^@]+@[^@]+\.[^@.]{2,}$/.test(email)) ? 'Confira o e-mail. Exemplo: nome@exemplo.com' : merged().length > 5 ? 'Dá para avisar até 5 e-mails.' : '');
    const add = () => {
      if (input.disabled || !input.value.trim() || !input.checkValidity()) return;
      emails = merged();
      input.value = '';
      draw();
      markUnsaved(box);
    };
    const press = () => { if (input.reportValidity()) add(); input.focus(); };
    input.addEventListener('input', validate);
    input.addEventListener('keydown', (event) => { if (event.key === 'Enter') { event.preventDefault(); press(); } });
    box.querySelector('[data-add]').addEventListener('click', press);
    enabled.addEventListener('change', toggle);
    form.addEventListener('clva-collect', add);
    draw();
    toggle();
  });
  app.querySelectorAll('[data-copy]').forEach((control) => control.addEventListener('click', async () => {
    try {
      await navigator.clipboard.writeText(control.dataset.copy);
      notify('success', 'Link copiado', 'Ele abre o catálogo já nesta categoria.');
    } catch { notify('info', 'Copie o link', control.dataset.copy); }
  }));
  const categoryDialog = document.getElementById('clva-category-dialog');
  if (categoryDialog) {
    const deleteDialog = document.getElementById('clva-category-delete');
    const form = categoryDialog.querySelector('form');
    const deleteForm = deleteDialog.querySelector('form');
    const field = (name) => form.elements.namedItem(name);
    const remove = categoryDialog.querySelector('[data-delete-category]');
    let current;
    const open = (row) => {
      current = row;
      form.reset();
      form.querySelector('.clva-form-error').hidden = true;
      const { category = '0', name = '', parent = '0', visible = '1', children = '0' } = row ? row.dataset : {};
      categoryDialog.querySelector('h2').textContent = row ? 'Editar categoria' : 'Nova categoria';
      field('id').value = category;
      field('name').value = name;
      field('visible').checked = visible === '1';
      [...field('parent').options].forEach((option) => { option.hidden = option.value === category && category !== '0'; });
      field('parent').value = parent;
      field('parent').disabled = children !== '0';
      form.querySelector('[data-has-children]').hidden = children === '0';
      remove.hidden = !row;
      categoryDialog.showModal();
      field('name').focus();
    };
    app.querySelector('[data-new-category]').addEventListener('click', () => open());
    app.querySelectorAll('[data-edit-category]').forEach((control) => control.addEventListener('click', () => open(control.closest('[data-category]'))));
    const target = deleteForm.elements.namedItem('to');
    const describe = () => {
      const { pieces, children } = current.dataset;
      const parts = [pieces === '0' ? 'Nenhuma peça está nela.' : `${pieces === '1' ? 'A peça dela continua' : `As ${pieces} peças dela continuam`} no sistema. Escolha outra categoria para juntar as duas.`];
      if (children !== '0') {
        const next = Number(target.value) ? app.querySelector(`[data-category="${target.value}"]`) : null;
        parts.push(next && next.dataset.parent === '0' ? `As subcategorias vão para dentro de ${next.dataset.name}.` : 'As subcategorias viram categorias principais.');
      }
      if (current.dataset.visible === '0' && pieces !== '0') parts.push('Ela está escondida: sem ela, as peças podem voltar a aparecer no site.');
      parts.push('O link dela deixa de abrir esta categoria.');
      deleteDialog.querySelector('[data-delete-text]').textContent = parts.join(' ');
    };
    target.addEventListener('change', describe);
    remove.addEventListener('click', () => {
      categoryDialog.close();
      deleteForm.reset();
      deleteForm.querySelector('.clva-form-error').hidden = true;
      deleteForm.elements.namedItem('id').value = current.dataset.category;
      [...target.options].forEach((option) => { option.hidden = option.value === current.dataset.category; });
      const empty = current.dataset.pieces === '0';
      target.closest('.clva-field').hidden = empty && current.dataset.children === '0';
      if (empty) target.value = '0';
      deleteDialog.querySelector('h2').textContent = `Excluir ${current.dataset.name}?`;
      describe();
      deleteDialog.showModal();
    });
  }
  let ordering = Promise.resolve();
  const lists = app.querySelectorAll('[data-order]');
  const arrows = (list) => [...list.children].forEach((item, index, all) => {
    const [up, down] = item.querySelector('.clva-arrows').children;
    up.disabled = index === 0;
    down.disabled = index === all.length - 1;
    item.querySelector('.clva-arrows').hidden = all.length < 2;
    item.querySelector('[data-grip]').classList.toggle('is-idle', all.length < 2);
  });
  const saveOrder = (list) => {
    arrows(list);
    const payload = { parent: Number(list.dataset.order), ids: [...list.children].map((item) => Number(item.dataset.category)) };
    ordering = ordering.then(() => send('category-order', payload)).then((result) => {
      app.querySelectorAll('.clva-toast').forEach((item) => item.dispatchEvent(new Event('clva-dismiss')));
      notify('success', result.message);
    }).catch((error) => notify('error', 'A ordem não foi salva', error.message));
  };
  lists.forEach((list) => {
    let dragged;
    let before;
    arrows(list);
    [...list.children].forEach((item) => {
      const grip = item.querySelector('[data-grip]');
      grip.addEventListener('pointerdown', () => { item.draggable = list.children.length > 1; });
      grip.addEventListener('pointerup', () => { item.draggable = false; });
      item.addEventListener('dragstart', (event) => {
        event.stopPropagation();
        if (!item.draggable) return;
        dragged = item;
        before = [...list.children].indexOf(item);
        event.dataTransfer.effectAllowed = 'move';
        event.dataTransfer.setData('text/plain', item.dataset.name);
        requestAnimationFrame(() => item.classList.add('is-dragging'));
      });
      item.addEventListener('dragend', (event) => {
        event.stopPropagation();
        if (!dragged) return;
        item.draggable = false;
        item.classList.remove('is-dragging');
        dragged = null;
        if ([...list.children].indexOf(item) !== before) saveOrder(list);
      });
      item.addEventListener('dragover', (event) => {
        if (!dragged) return;
        event.preventDefault();
        if (dragged === item) return;
        const box = item.querySelector('.clva-category').getBoundingClientRect();
        const after = event.clientY > box.top + box.height / 2;
        if ((after ? item.nextElementSibling : item.previousElementSibling) !== dragged) item[after ? 'after' : 'before'](dragged);
      });
      item.querySelectorAll(':scope > .clva-category [data-move]').forEach((control) => control.addEventListener('click', () => {
        const next = control.dataset.move === '1' ? item.nextElementSibling : item.previousElementSibling;
        if (!next) return;
        next[control.dataset.move === '1' ? 'after' : 'before'](item);
        saveOrder(list);
        (control.disabled ? control.parentElement.querySelector('button:enabled') : control).focus();
      }));
    });
    list.addEventListener('drop', (event) => { if (dragged) event.preventDefault(); });
  });
  const pickedBar = app.querySelector('[data-picked]');
  if (pickedBar) {
    const picks = [...app.querySelectorAll('[data-pick]')];
    const all = app.querySelector('[data-pick-all]');
    const count = () => {
      const total = picked().length;
      pickedBar.hidden = total === 0;
      pickedBar.querySelector('[data-picked-count]').textContent = total === 1 ? '1 marcada' : `${total} marcadas`;
      all.checked = total === picks.length;
      all.indeterminate = total > 0 && total < picks.length;
      picks.forEach((input) => input.closest('tr').classList.toggle('is-picked', input.checked));
    };
    const mark = (checked) => { picks.forEach((input) => { input.checked = checked; }); count(); };
    picks.forEach((input) => input.addEventListener('change', count));
    all.addEventListener('change', () => mark(all.checked));
    pickedBar.querySelector('[data-pick-clear]').addEventListener('click', () => mark(false));
    app.querySelectorAll('[data-bulk-op]').forEach((control) => control.addEventListener('click', async () => {
      const ids = picked();
      const operation = control.dataset.bulkOp;
      document.getElementById('clva-menu-picked').hidePopover?.();
      if (operation === 'trash' && !(await askConfirmation(ids.length === 1 ? 'Mover 1 peça para a lixeira?' : `Mover ${ids.length} peças para a lixeira?`, 'Elas deixam de aparecer no site. Você pode restaurar pela aba Lixeira.', 'Sim, mover para a lixeira'))) return;
      try {
        const result = await send('product-bulk', { ids, operation });
        redirect(window.location.href, result.message);
      } catch (error) { notify('error', 'A alteração não foi aplicada', error.message); }
    }));
    count();
  }
  const organize = document.querySelector('#clva-organize form');
  if (organize) {
    const form = organize;
    const category = form.elements.namedItem('category');
    const explain = () => {
      const choice = form.querySelector('[name="operation"]:checked');
      form.querySelector('[data-operation-help]').textContent = choice.dataset.help;
      if (choice.value === 'remove' && !category.value && pickedBar.dataset.from !== '0') category.value = pickedBar.dataset.from;
    };
    form.querySelectorAll('[name="operation"]').forEach((input) => input.addEventListener('change', explain));
    explain();
  }
  const menus = [...app.querySelectorAll('.clva-menu')];
  menus.forEach((menu) => menu.addEventListener('beforetoggle', (event) => {
    if (event.newState !== 'open') return;
    const box = app.querySelector(`[popovertarget="${menu.id}"]`).getBoundingClientRect();
    const height = menu.children.length * 40 + 14;
    menu.style.left = `${Math.max(8, box.right - 210)}px`;
    menu.style.top = `${box.bottom + height + 14 < window.innerHeight ? box.bottom + 6 : Math.max(8, box.top - height - 6)}px`;
  }));
  if (menus.length) window.addEventListener('scroll', () => menus.forEach((menu) => { if (menu.matches(':popover-open')) menu.hidePopover(); }), { passive: true });
  const plainText = (value) => value.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().replace(/[^a-z0-9]+/g, '');
  app.querySelectorAll('[data-colors]').forEach((box) => {
    const form = box.closest('form');
    const target = box.querySelector('[name="colors"]');
    const input = box.querySelector('#clva-color');
    const chips = box.querySelector('[data-chips]');
    const list = box.querySelector('.clva-color-list');
    const note = box.querySelector('[data-color-note]');
    const help = note.textContent;
    const known = JSON.parse(box.dataset.known);
    let colors = JSON.parse(target.value);
    let active = -1;
    const dot = (tone) => { const mark = node('i', '', tone ? 'clva-tone' : 'clva-tone is-empty'); if (tone) mark.style.setProperty('--c', tone); return mark; };
    const same = (a, b) => (plainText(a) || a) === (plainText(b) || b);
    const guess = (name) => {
      const words = name.split(/[\s/-]+/).map(plainText);
      return known.find((color) => color.tone && words.includes(plainText(color.name)))?.tone || '';
    };
    const save = () => {
      target.value = JSON.stringify(colors);
      dirty.add(form);
      form.dispatchEvent(new Event('clva-preview'));
    };
    const close = () => { list.hidden = true; active = -1; input.setAttribute('aria-expanded', 'false'); input.removeAttribute('aria-activedescendant'); };
    const draw = () => {
      chips.replaceChildren(...colors.map((color) => {
        const item = node('li', '');
        const label = node('label', '');
        const picker = document.createElement('input');
        picker.type = 'color';
        picker.value = color.tone || '#cccccc';
        picker.setAttribute('aria-label', `Tom de ${color.name}`);
        label.title = 'Mudar o tom';
        let mark = dot(color.tone);
        label.append(picker, mark);
        picker.addEventListener('input', () => {
          color.tone = picker.value;
          const next = dot(color.tone);
          mark.replaceWith(next);
          mark = next;
          note.textContent = `Este tom vale para todas as peças na cor ${color.name}.`;
          save();
        });
        const remove = node('button', '×');
        remove.type = 'button';
        remove.setAttribute('aria-label', `Tirar ${color.name}`);
        remove.addEventListener('click', () => { colors = colors.filter((other) => other !== color); note.textContent = help; draw(); save(); input.focus(); });
        item.append(label, node('span', color.name), remove);
        return item;
      }));
    };
    const add = (text) => {
      const name = text.replace(/,/g, ' ').replace(/\s+/g, ' ').trim();
      input.value = '';
      close();
      if (!name) return;
      if (colors.some((color) => same(color.name, name))) return;
      if (colors.length >= 10) { note.textContent = 'Cada peça aceita até 10 cores.'; return; }
      const match = known.find((color) => same(color.name, name));
      const color = match ? { name: match.name, tone: match.tone } : { name: name[0].toLocaleUpperCase('pt-BR') + name.slice(1), tone: guess(name) };
      colors.push(color);
      note.textContent = match && match.tone ? help : color.tone ? `“${color.name}” é uma cor nova. Clique na bolinha para acertar o tom.` : `Clique na bolinha para escolher o tom de “${color.name}”. Sem o tom, o site mostra só o nome.`;
      draw();
      save();
    };
    const choices = () => [...list.children].filter((item) => item.matches('[role="option"]'));
    const mark = (index) => {
      const items = choices();
      if (!items.length) return;
      active = (index + items.length) % items.length;
      items.forEach((item, position) => item.setAttribute('aria-selected', String(position === active)));
      items[active].scrollIntoView({ block: 'nearest' });
      input.setAttribute('aria-activedescendant', items[active].id);
    };
    const show = () => {
      const typed = plainText(input.value);
      const free = known.filter((color) => !colors.some((other) => same(other.name, color.name)) && plainText(color.name).includes(typed));
      const option = (label, name, tone, index) => {
        const item = node('div', '');
        item.id = `clva-color-${index}`;
        item.setAttribute('role', 'option');
        item.setAttribute('aria-selected', 'false');
        item.append(dot(tone), node('span', label));
        item.addEventListener('pointerdown', (event) => event.preventDefault());
        item.addEventListener('click', () => { add(name); input.focus(); });
        return item;
      };
      const used = free.filter((color) => color.used);
      const others = free.filter((color) => !color.used);
      const items = [];
      if (used.length) items.push(node('p', 'Já usadas'), ...used.map((color, index) => option(color.name, color.name, color.tone, index)));
      if (others.length) items.push(node('p', used.length ? 'Outras cores' : 'Cores'), ...others.map((color, index) => option(color.name, color.name, color.tone, used.length + index)));
      const text = input.value.trim();
      if (text && !known.some((color) => same(color.name, text)) && !colors.some((color) => same(color.name, text))) items.push(option(`Criar “${text}”`, text, guess(text), free.length));
      active = -1;
      list.replaceChildren(...items);
      list.scrollTop = 0;
      list.hidden = !items.length;
      input.setAttribute('aria-expanded', String(!list.hidden));
    };
    input.addEventListener('focus', () => { if (input.matches(':focus-visible')) show(); });
    input.addEventListener('click', show);
    input.addEventListener('input', () => { if (input.value.includes(',')) add(input.value); else show(); });
    input.addEventListener('keydown', (event) => {
      if (event.key === 'ArrowDown' || event.key === 'ArrowUp') { event.preventDefault(); if (list.hidden) show(); mark(active + (event.key === 'ArrowDown' ? 1 : active < 0 ? 0 : -1)); }
      if (event.key === 'Enter') { event.preventDefault(); if (active >= 0) choices()[active].click(); else add(input.value); }
      if (event.key === 'Escape' && !list.hidden) { event.stopPropagation(); close(); }
      if (event.key === 'Backspace' && !input.value && colors.length) { colors.pop(); draw(); save(); show(); }
    });
    input.addEventListener('blur', () => { if (input.value.trim()) add(input.value); close(); });
    box.querySelector('.clva-combo').addEventListener('click', (event) => { if (event.target.matches('.clva-combo, [data-chips]')) input.focus(); });
    form.addEventListener('clva-collect', () => { if (input.value.trim()) add(input.value); });
    draw();
  });
  app.querySelectorAll('[data-sizes]').forEach((box) => {
    const form = box.closest('form');
    const list = box.querySelector('[data-size-list]');
    const input = box.querySelector('.clva-size-new input');
    const add = () => {
      const names = input.value.split(',').map((name) => name.trim()).filter(Boolean);
      input.value = '';
      names.forEach((name) => {
        let option = [...list.querySelectorAll('input')].find((item) => (plainText(item.value) || item.value) === (plainText(name) || name));
        if (!option) {
          const label = node('label', '');
          option = document.createElement('input');
          Object.assign(option, { type: 'checkbox', name: 'sizes[]', value: name });
          label.append(option, node('span', name));
          resize(list, () => list.append(label));
        }
        option.checked = true;
      });
      if (names.length) { dirty.add(form); form.dispatchEvent(new Event('clva-preview')); }
    };
    box.querySelector('.clva-size-new button').addEventListener('click', () => { add(); input.focus(); });
    input.addEventListener('keydown', (event) => { if (event.key === 'Enter') { event.preventDefault(); add(); } });
    form.addEventListener('clva-collect', add);
  });
  app.querySelectorAll('[data-preview]').forEach((box) => {
    const form = box.closest('form');
    const part = (name) => box.querySelector(`[data-preview-${name}]`);
    const empty = part('photo').firstElementChild;
    const missing = box.querySelector('[data-missing]');
    const text = (name) => form.elements.namedItem(name).value.trim();
    const paint = () => {
      const source = form.querySelector('[data-photo-list] li:not([inert]) img');
      const colors = JSON.parse(form.elements.namedItem('colors').value).map((color) => color.name);
      const sizes = [...form.querySelectorAll('[name="sizes[]"]:checked')].map((item) => item.value);
      const code = text('code');
      const price = Number(text('price').replace(',', '.'));
      if (source) {
        const current = part('photo').querySelector('img') || document.createElement('img');
        current.alt = '';
        if (current.src !== source.src) { current.removeAttribute('srcset'); current.src = source.src; }
        if (!current.isConnected) part('photo').replaceChildren(current);
      } else part('photo').replaceChildren(empty);
      part('name').textContent = text('title') || 'Nome da peça';
      part('meta').textContent = [code && `Cód. ${code}`, sizes.length && `Tam. ${sizes.join(', ')}`, colors.join(', ')].filter(Boolean).join(' · ');
      part('price').textContent = text('price') === '' || Number.isNaN(price) ? 'Preço sob consulta' : price.toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });
      const lacks = [!source && 'foto', !form.querySelector('[name="categories[]"]:checked') && 'categoria', !colors.length && 'cor', !sizes.length && 'tamanho', !code && 'código'].filter(Boolean);
      const last = lacks.pop();
      missing.textContent = last ? `Ainda falta: ${lacks.length ? `${lacks.join(', ')} e ` : ''}${last}. Dá para salvar assim mesmo.` : 'Cadastro completo.';
      missing.classList.toggle('is-done', !last);
    };
    ['input', 'change', 'clva-preview'].forEach((name) => form.addEventListener(name, paint));
    paint();
  });
  app.querySelectorAll('[data-code]').forEach((input) => {
    const note = document.getElementById(input.getAttribute('aria-describedby'));
    let sequence = 0;
    const check = async () => {
      const current = ++sequence;
      const code = input.value.trim();
      note.hidden = true;
      if (!code) return;
      try {
        const { title } = await send('code-check', { code, id: Number(input.form.elements.namedItem('id').value) });
        if (current !== sequence || !title) return;
        note.textContent = `“${title}” já usa este código.`;
        note.hidden = false;
      } catch { /* The code can still be saved. */ }
    };
    input.addEventListener('change', check);
  });
  app.querySelectorAll('[data-photos]').forEach((box) => {
    const form = box.closest('form');
    const target = box.querySelector('[name="photos"]');
    const list = box.querySelector('[data-photo-list]');
    const drop = box.querySelector('[data-drop]');
    const file = drop.querySelector('input');
    const limit = Number(box.dataset.limit);
    const ids = () => [...list.children].map((item) => Number(item.dataset.photo)).filter(Boolean);
    const refresh = (changed = true) => {
      target.value = ids().join(',');
      const items = [...list.children];
      items.forEach((item, index) => {
        const [before, after] = item.querySelectorAll('[data-photo-move]');
        before.disabled = index === 0;
        after.disabled = index === items.length - 1;
      });
      if (changed) dirty.add(form);
      form.dispatchEvent(new Event('clva-preview'));
    };
    let dragged;
    const attach = (item) => {
      item.draggable = true;
      item.querySelector('[data-photo-remove]').addEventListener('click', () => {
        item.dataset.photo = '0';
        item.inert = true;
        refresh();
        if (still.matches) { item.remove(); refresh(); return; }
        play(item, [{ opacity: 1, filter: 'blur(0)' }, { opacity: 0, filter: 'blur(6px)' }], 200, () => { item.remove(); refresh(); });
      });
      item.querySelector('[data-photo-cover]').addEventListener('click', () => { list.prepend(item); refresh(); });
      item.querySelectorAll('[data-photo-move]').forEach((control) => control.addEventListener('click', () => {
        const next = control.dataset.photoMove === '1' ? item.nextElementSibling : item.previousElementSibling;
        if (!next) return;
        next[control.dataset.photoMove === '1' ? 'after' : 'before'](item);
        refresh();
        (control.disabled ? control.parentElement.querySelector('button:enabled') : control)?.focus();
      }));
      item.addEventListener('dragstart', (event) => {
        dragged = item;
        event.dataTransfer.effectAllowed = 'move';
        event.dataTransfer.setData('text/plain', '');
        requestAnimationFrame(() => item.classList.add('is-dragging'));
      });
      item.addEventListener('dragend', () => { item.classList.remove('is-dragging'); dragged = null; refresh(); });
      item.addEventListener('dragover', (event) => {
        if (!dragged) return;
        event.preventDefault();
        if (dragged === item) return;
        const place = item.getBoundingClientRect();
        const after = event.clientX > place.left + place.width / 2;
        if ((after ? item.nextElementSibling : item.previousElementSibling) !== dragged) item[after ? 'after' : 'before'](dragged);
      });
    };
    const tile = (id, source) => {
      const item = box.querySelector('[data-photo-row]').content.firstElementChild.cloneNode(true);
      item.dataset.photo = id;
      item.querySelector('img').src = source;
      attach(item);
      list.append(item);
      if (!still.matches) play(item, [{ opacity: 0, filter: 'blur(6px)' }, { opacity: 1, filter: 'blur(0)' }], 300);
      return item;
    };
    const prepare = async (original) => {
      if (original.size <= Math.min(limit, 1500000)) return original;
      const bitmap = await createImageBitmap(original, { imageOrientation: 'from-image' });
      const scale = Math.min(1, 2000 / Math.max(bitmap.width, bitmap.height));
      const canvas = document.createElement('canvas');
      canvas.width = Math.round(bitmap.width * scale);
      canvas.height = Math.round(bitmap.height * scale);
      const context = canvas.getContext('2d');
      context.fillStyle = '#fff';
      context.fillRect(0, 0, canvas.width, canvas.height);
      context.drawImage(bitmap, 0, 0, canvas.width, canvas.height);
      bitmap.close();
      const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', .86));
      return new File([blob], `${original.name.replace(/\.[^.]+$/, '')}.jpg`, { type: 'image/jpeg' });
    };
    const upload = async (original) => {
      let ready;
      try { ready = await prepare(original); } catch { throw new Error('Não conseguimos abrir esta foto. Use JPG, PNG ou WebP.'); }
      if (ready.size > limit) throw new Error('A foto é grande demais para este site.');
      const body = new FormData();
      body.append('file', ready, ready.name);
      const title = form.elements.namedItem('title').value.trim();
      if (title) body.append('alt_text', title);
      const response = await fetch(box.dataset.upload, { method: 'POST', credentials: 'same-origin', headers: { 'X-WP-Nonce': app.dataset.nonce }, body });
      let result;
      try { result = await response.json(); } catch { throw new Error('O servidor não respondeu como esperado. Tente de novo.'); }
      if (!response.ok) throw new Error(result.message || 'Não foi possível enviar a foto.');
      return result;
    };
    let queue = Promise.resolve();
    let waiting = 0;
    const receive = (files) => {
      const images = [...files].filter((item) => /^image\/(jpeg|png|webp)$/.test(item.type));
      if (images.length < files.length) notify('error', 'Alguns arquivos ficaram de fora', 'Use fotos em JPG, PNG ou WebP.');
      const room = 50 - list.children.length;
      if (images.length > room) notify('error', 'Cada peça aceita até 50 fotos', 'As que passaram do limite ficaram de fora.');
      images.slice(0, Math.max(0, room)).forEach((image) => {
        const source = URL.createObjectURL(image);
        const item = tile(0, source);
        item.classList.add('is-uploading');
        waiting += 1;
        form.dataset.uploading = 'true';
        queue = queue.then(async () => {
          if (!item.isConnected || item.inert) return;
          try {
            const result = await upload(image);
            if (item.inert) return;
            item.dataset.photo = result.id;
            item.classList.remove('is-uploading');
          } catch (error) {
            item.remove();
            notify('error', `A foto “${image.name}” não foi enviada`, error.message);
          }
        }).finally(() => {
          waiting -= 1;
          if (!waiting) delete form.dataset.uploading;
          refresh();
        });
      });
      refresh();
    };
    file.addEventListener('change', () => { receive(file.files); file.value = ''; });
    ['dragenter', 'dragover'].forEach((name) => box.addEventListener(name, (event) => {
      if (!event.dataTransfer.types.includes('Files')) return;
      event.preventDefault();
      drop.classList.add('is-over');
    }));
    box.addEventListener('dragleave', (event) => { if (!box.contains(event.relatedTarget)) drop.classList.remove('is-over'); });
    box.addEventListener('drop', (event) => {
      event.preventDefault();
      drop.classList.remove('is-over');
      if (event.dataTransfer.files.length) receive(event.dataTransfer.files);
    });
    let frame;
    box.querySelector('[data-library]').addEventListener('click', () => {
      if (!frame) {
        frame = window.wp.media({ title: 'Fotos já enviadas', button: { text: 'Usar estas fotos' }, library: { type: 'image' }, multiple: 'add' });
        frame.on('open', () => frame.state().get('selection').reset());
        frame.on('select', () => {
          const current = ids();
          frame.state().get('selection').toJSON().filter((photo) => !current.includes(photo.id)).slice(0, 50 - list.children.length).forEach((photo) => tile(photo.id, photo.sizes?.medium?.url || photo.url));
          refresh();
        });
      }
      frame.open();
    });
    [...list.children].forEach(attach);
    refresh(false);
  });
  const showDay = (row, open, second) => {
    row.querySelector('[data-open]').checked = open;
    row.querySelector('.clva-hours-times').hidden = !open;
    row.querySelector('.clva-hours-closed').hidden = open;
    row.querySelector('[data-second]').hidden = !second;
    row.querySelector('[data-toggle-second]').textContent = second ? 'Tirar pausa' : 'Adicionar pausa';
  };
  app.querySelectorAll('[data-day]').forEach((row) => {
    const second = row.querySelector('[data-second]');
    row.querySelector('[data-open]').addEventListener('change', (event) => showDay(row, event.target.checked, !second.hidden));
    row.querySelector('[data-toggle-second]').addEventListener('click', () => {
      const adding = second.hidden;
      if (adding) {
        const [, close] = row.querySelector('[data-range]').querySelectorAll('input');
        const [, end] = second.querySelectorAll('input');
        if (close.value > '14:00') { end.value = close.value; close.value = '12:00'; }
      } else {
        const [, end] = second.querySelectorAll('input');
        row.querySelector('[data-range]').querySelectorAll('input')[1].value = end.value;
      }
      showDay(row, true, adding);
      dirty.add(row.closest('form'));
    });
  });
  app.querySelector('[data-copy-hours]')?.addEventListener('click', () => {
    const from = app.querySelector('[data-day="1"]');
    const values = [...from.querySelectorAll('input[type="time"]')].map((input) => input.value);
    ['2', '3', '4', '5'].forEach((day) => {
      const row = app.querySelector(`[data-day="${day}"]`);
      row.querySelectorAll('input[type="time"]').forEach((input, index) => { input.value = values[index]; });
      showDay(row, from.querySelector('[data-open]').checked, !from.querySelector('[data-second]').hidden);
    });
    dirty.add(from.closest('form'));
    notify('info', 'Horário copiado', 'Confira e salve as configurações.');
  });
  app.querySelectorAll('[data-schedule]').forEach((box) => {
    const date = box.querySelector('[name="date"]');
    const slot = box.querySelector('[name="slot"]');
    const other = box.querySelector('[data-other-time]');
    const time = other.querySelector('input');
    let sequence = 0;
    let preset = box.dataset.time;
    const choose = () => {
      other.hidden = slot.value !== 'other';
      time.required = slot.value === 'other';
    };
    const option = (value, label) => { const item = node('option', label); item.value = value; return item; };
    slot.addEventListener('change', choose);
    date.addEventListener('change', async () => {
      const current = ++sequence;
      slot.disabled = true;
      slot.replaceChildren(option('', date.value ? 'Carregando…' : 'Escolha a data'));
      choose();
      if (!date.value) return;
      let first = 'Escolha o horário';
      let times = [];
      try {
        const day = await send('day', { date: date.value, except: Number(box.dataset.except) });
        times = day.times;
        if (!times.length) first = day.open ? 'Sem horário livre' : 'Loja fechada neste dia';
      } catch { first = 'Horários indisponíveis agora'; }
      if (current !== sequence) return;
      slot.replaceChildren(option('', first), ...times.map((value) => option(value, value)), option('other', 'Outro horário'));
      slot.disabled = false;
      if (preset) { slot.value = times.includes(preset) ? preset : 'other'; time.value = preset; preset = ''; choose(); }
    });
    if (date.value) date.dispatchEvent(new Event('change'));
  });
  app.querySelectorAll('form[data-save="visit"]').forEach((form) => {
    const event = form.elements.namedItem('event_date');
    const pieces = [...form.querySelectorAll('[data-try]')];
    let sequence = 0;
    const check = async () => {
      const current = ++sequence;
      let busy = {};
      if (event.value && event.checkValidity()) {
        try { ({ busy } = await send('availability', { from: shiftDay(event.value, -Number(form.dataset.before)), until: shiftDay(event.value, Number(form.dataset.after)) })); } catch { return; }
      }
      if (current !== sequence) return;
      pieces.forEach((piece) => {
        const reason = busy[piece.querySelector('input').value];
        piece.querySelector('small').textContent = reason ? `Na data do evento: ${reason}` : '';
      });
    };
    event.addEventListener('change', check);
    check();
  });
  app.querySelectorAll('[data-filter-list]').forEach((input) => {
    const items = [...document.getElementById(input.dataset.filterList).children];
    const plain = (value) => value.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
    input.addEventListener('input', () => items.forEach((item) => { item.hidden = !plain(item.textContent).includes(plain(input.value)) && !item.querySelector('input').checked; }));
    input.addEventListener('keydown', (event) => { if (event.key === 'Enter') event.preventDefault(); });
  });
  app.querySelectorAll('form[data-save="result"]').forEach((form) => {
    const list = form.querySelector('[data-deals]');
    const total = form.querySelector('[data-deal-total]');
    const amount = (text) => {
      const clean = text.replace(/[R$\s]/g, '');
      return Number(/,|^\d{1,3}(\.\d{3})+$/.test(clean) ? clean.replace(/\./g, '').replace(',', '.') : clean) || 0;
    };
    const refresh = () => {
      const outcome = form.elements.namedItem('outcome').value;
      form.querySelectorAll('[data-result-for]').forEach((part) => {
        const active = part.dataset.resultFor.split(' ').includes(outcome);
        part.hidden = !active;
        part.disabled = !active;
      });
      const rows = [...list.querySelectorAll('[data-deal]')];
      rows.forEach((row) => {
        const product = row.querySelector('[data-deal-product]');
        const name = row.querySelector('[data-deal-name]');
        product.required = true;
        name.hidden = product.value !== '0';
        name.querySelector('input').required = product.value === '0';
        row.querySelector('[data-remove-deal]').hidden = rows.length === 1;
      });
      const sum = rows.reduce((value, row) => value + amount(row.querySelector('[data-deal-amount]').value), 0);
      total.textContent = rows.length > 1 && sum ? `Total: ${sum.toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' })}` : '';
    };
    form.addEventListener('change', refresh);
    form.addEventListener('input', refresh);
    form.querySelector('[data-add-deal]').addEventListener('click', () => {
      list.append(form.querySelector('template').content.cloneNode(true));
      refresh();
      grow(list.lastElementChild);
      list.lastElementChild.querySelector('select').focus();
    });
    list.addEventListener('click', (event) => {
      const remove = event.target.closest('[data-remove-deal]');
      if (!remove) return;
      const row = remove.closest('[data-deal]');
      row.removeAttribute('data-deal');
      row.querySelectorAll('input, select, button').forEach((control) => { control.disabled = true; });
      leave(row);
      dirty.add(form);
      refresh();
    });
    refresh();
  });
  app.querySelector('[data-auto-open]')?.showModal();
  app.querySelectorAll('[data-open-dialog]').forEach((control) => control.addEventListener('click', () => { control.closest('.clva-menu')?.hidePopover(); document.getElementById(control.dataset.openDialog).showModal(); }));
  app.querySelectorAll('[data-close-dialog]').forEach((control) => control.addEventListener('click', () => control.closest('dialog').close()));
  app.querySelectorAll('.clva-dialog').forEach((dialog) => dialog.addEventListener('close', () => dirty.delete(dialog.querySelector('form'))));
  app.querySelectorAll('[data-submit-on-change]').forEach((control) => control.addEventListener('change', () => control.form.submit()));
})();
