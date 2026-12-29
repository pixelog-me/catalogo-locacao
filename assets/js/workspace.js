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
    const dismiss = () => { clearTimeout(timer); item.remove(); };
    item.addEventListener('clva-dismiss', dismiss);
    close.addEventListener('click', dismiss);
    item.append(symbol, content, close);
    region.append(item);
    while (region.childElementCount > 3) region.firstElementChild.dispatchEvent(new Event('clva-dismiss'));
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
      const kind = form.dataset.save;
      form.dispatchEvent(new Event('clva-collect'));
      const data = new FormData(form);
      const value = (name) => String(data.get(name) ?? '');
      const numbers = (name) => data.getAll(name).map(Number).filter(Number.isSafeInteger);
      let payload;
      if (kind === 'product') payload = {
        id: Number(value('id')), title: value('title'), description: value('description'), status: value('status'), active: data.has('active'),
        code: value('code'), size: value('size'), color: value('color'), price: value('price'),
        cover: Number(value('clv[cover]') || 0), gallery: value('clv[gallery]').split(',').filter(Boolean).map(Number).filter((id) => Number.isSafeInteger(id) && id > 0), categories: numbers('categories[]'),
      };
      if (kind === 'category') payload = { id: Number(value('id')), name: value('name'), parent: Number(value('parent')), visible: data.has('visible') };
      if (kind === 'category-delete') payload = { id: Number(value('id')), to: Number(value('to')) };
      if (kind === 'product-categories') payload = { ids: picked(), operation: value('operation'), category: Number(value('category')), from: Number(app.querySelector('[data-picked]').dataset.from) };
      if (kind === 'settings') payload = { hours: readHours(form), blocked_dates: value('blocked_dates').split(',').filter(Boolean), notify: data.has('notify'), notify_email: value('notify_email'), notify_client: data.has('notify_client'), rental_before: value('rental_before'), rental_after: value('rental_after') };
      if (kind === 'rental') payload = {
        ...Object.fromEntries(['name', 'phone', 'event_date', 'starts_on', 'ends_on', 'notes'].map((name) => [name, value(name)])),
        id: Number(value('id')), visit: Number(value('visit')), products: numbers('products[]'),
      };
      const time = value('slot') === 'other' ? value('time') : value('slot');
      if (kind === 'visit') payload = {
        ...Object.fromEntries(['name', 'phone', 'email', 'source', 'event_type', 'event_date', 'event_place', 'notes', 'date'].map((name) => [name, value(name)])),
        time, products: numbers('products[]'), force: false,
      };
      if (kind === 'reschedule') payload = { id: Number(value('id')), date: value('date'), time, force: false };
      if (kind === 'result') payload = {
        id: Number(value('id')), outcome: value('outcome'), reason: value('reason'), notes: value('notes'), event_date: value('event_date'),
        items: value('outcome') === 'won' ? [...form.querySelectorAll('[data-deals] [data-deal]')].map((row) => ({
          product: Number(row.querySelector('[data-deal-product]').value || 0), name: row.querySelector('[data-deal-name] input').value,
          kind: row.querySelector('[data-deal-kind]').value, amount: row.querySelector('[data-deal-amount]').value,
        })) : [],
      };
      const submit = event.submitter || form.querySelector('[type="submit"]');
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
        if (result.id) {
          form.elements.namedItem('id').value = result.id;
          if (result.edit_url) {
            window.history.replaceState(null, '', result.edit_url);
            app.querySelector('.clva-page-heading h1').textContent = 'Editar peça';
          }
        }
        if (kind === 'product-categories') { redirect(window.location.href, result.message); return; }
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
      if ('hasResult' in control.dataset && !(await askConfirmation('Voltar para confirmado?', 'O resultado registrado nesta visita será apagado, com as peças, os valores e as reservas.', 'Sim, apagar resultado'))) return;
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
      if (status === 'cancelled' && !(await askConfirmation('Cancelar esta reserva?', 'A peça volta a ficar livre para outras clientes neste período.', 'Sim, cancelar reserva'))) return;
      const result = await send('rental-status', { id: Number(control.dataset.id), status });
      redirect(window.location.href, result.message);
    } catch (error) { notify('error', 'A alteração não foi aplicada', error.message); }
    finally { control.disabled = false; }
  }));
  app.querySelectorAll('form[data-save="rental"]').forEach((form) => {
    const field = (name) => form.elements.namedItem(name);
    const [event, from, until] = ['event_date', 'starts_on', 'ends_on'].map(field);
    const note = form.querySelector('[data-rental-busy]');
    const items = [...form.querySelectorAll('[data-piece]')];
    const move = (date, days) => { const day = new Date(`${date}T12:00:00Z`); day.setUTCDate(day.getUTCDate() + days); return day.toISOString().slice(0, 10); };
    let sequence = 0;
    const check = async () => {
      from.max = event.value;
      until.min = event.value;
      const current = ++sequence;
      if (!from.value || !until.value || from.value > until.value) return;
      let busy;
      try { ({ busy } = await send('availability', { from: from.value, until: until.value, except: Number(field('id').value) })); } catch { return; }
      if (current !== sequence) return;
      const lost = [];
      items.forEach((item) => {
        const input = item.querySelector('input');
        const reason = busy[input.value];
        if (reason && input.checked) { input.checked = false; lost.push(item.querySelector('span').textContent.trim()); }
        input.disabled = Boolean(reason);
        item.querySelector('small').textContent = reason ? reason[0].toUpperCase() + reason.slice(1) : '';
      });
      const own = busy[form.dataset.product];
      note.textContent = own ? `Neste período a peça está ${own}.` : lost.length ? `Indisponível neste período: ${lost.join(', ')}.` : '';
      note.hidden = !note.textContent;
    };
    event.addEventListener('change', () => {
      if (event.value) { from.value = move(event.value, -Number(form.dataset.before)); until.value = move(event.value, Number(form.dataset.after)); }
      check();
    });
    from.addEventListener('change', check);
    until.addEventListener('change', check);
    check();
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
      box.querySelector('[data-list]').replaceChildren(...groups.map((group) => {
        const title = describe(group);
        return entry(box, title, group[2] > 1 ? `${group[2]} dias` : write(group[0], { weekday: 'long' }), `Desbloquear ${title}`, () => {
          for (let day = group[0]; day <= group[1]; day = next(day)) days.delete(day);
          draw();
          markUnsaved(box);
          from.focus();
        });
      }));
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
      box.querySelector('[data-list]').replaceChildren(...emails.map((email) => entry(box, email, '', `Remover ${email}`, () => {
        emails = emails.filter((item) => item !== email);
        draw();
        markUnsaved(box);
        input.focus();
      })));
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
      pickedBar.querySelector('[data-picked-count]').textContent = total === 1 ? '1 peça marcada' : `${total} peças marcadas`;
      all.checked = total === picks.length;
      all.indeterminate = total > 0 && total < picks.length;
      picks.forEach((input) => input.closest('tr').classList.toggle('is-picked', input.checked));
    };
    const mark = (checked) => { picks.forEach((input) => { input.checked = checked; }); count(); };
    picks.forEach((input) => input.addEventListener('change', count));
    all.addEventListener('change', () => mark(all.checked));
    pickedBar.querySelector('[data-pick-clear]').addEventListener('click', () => mark(false));
    const form = document.querySelector('#clva-organize form');
    const category = form.elements.namedItem('category');
    const explain = () => {
      const choice = form.querySelector('[name="operation"]:checked');
      form.querySelector('[data-operation-help]').textContent = choice.dataset.help;
      if (choice.value === 'remove' && !category.value && pickedBar.dataset.from !== '0') category.value = pickedBar.dataset.from;
    };
    form.querySelectorAll('[name="operation"]').forEach((input) => input.addEventListener('change', explain));
    explain();
    count();
  }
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
    });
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
      list.lastElementChild.querySelector('select').focus();
    });
    list.addEventListener('click', (event) => {
      const remove = event.target.closest('[data-remove-deal]');
      if (!remove) return;
      remove.closest('[data-deal]').remove();
      dirty.add(form);
      refresh();
    });
    refresh();
  });
  app.querySelector('[data-auto-open]')?.showModal();
  app.querySelectorAll('[data-open-dialog]').forEach((control) => control.addEventListener('click', () => document.getElementById(control.dataset.openDialog).showModal()));
  app.querySelectorAll('[data-close-dialog]').forEach((control) => control.addEventListener('click', () => control.closest('dialog').close()));
  app.querySelectorAll('.clva-dialog').forEach((dialog) => dialog.addEventListener('close', () => dirty.delete(dialog.querySelector('form'))));
  app.querySelectorAll('[data-submit-on-change]').forEach((control) => control.addEventListener('change', () => control.form.submit()));
})();
