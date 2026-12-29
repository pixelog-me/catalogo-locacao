(() => {
  'use strict';
  const OFFLINE = 'Não foi possível falar com o servidor. Verifique a conexão e tente novamente.';
  const text = (tag, value, className = '') => {
    const element = document.createElement(tag);
    element.textContent = value;
    if (className) element.className = className;
    return element;
  };
  // Plain calendar dates: built at noon so no time zone can shift the day.
  const asDate = (iso) => new Date(`${iso}T12:00:00`);
  const iso = (year, month, day) => `${year}-${String(month + 1).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
  const long = new Intl.DateTimeFormat('pt-BR', { weekday: 'long', day: 'numeric', month: 'long' });
  const monthName = new Intl.DateTimeFormat('pt-BR', { month: 'long', year: 'numeric' });
  const short = new Intl.DateTimeFormat('pt-BR');
  const capital = (value) => value.charAt(0).toUpperCase() + value.slice(1);
  const newKey = () => Array.from(crypto.getRandomValues(new Uint8Array(16)), (byte) => byte.toString(16).padStart(2, '0')).join('');

  document.querySelectorAll('[data-clv-booking]').forEach((root) => {
    if (root.dataset.initialized) return;
    root.dataset.initialized = 'true';
    const find = (selector) => root.querySelector(selector);
    const api = root.dataset.api;
    const storageKey = `clv-interest:${api}`;
    const form = find('form');
    const field = (name) => form.elements.namedItem(name);
    const steps = [...root.querySelectorAll('[data-step]')];
    const markers = [...root.querySelectorAll('.clv-steps li')];
    const done = find('.clv-booking-done');
    const errorBox = find('.clv-booking-error');
    const back = find('.clv-back');
    const forward = find('.clv-forward');
    const dialog = root.closest('dialog');
    let ids = [];
    let products = [];
    let step = 0;
    let days = {};
    let token = '';
    let view = null;
    let chosen = { date: '', time: '' };
    let key = newKey();
    let finished = false;
    let itemsSequence = 0;

    const request = async (route, options = {}) => {
      const url = new URL(api);
      const [path, query = ''] = route.split('?');
      if (url.searchParams.has('rest_route')) url.searchParams.set('rest_route', `${url.searchParams.get('rest_route').replace(/\/$/, '')}/${path}`);
      else url.pathname = `${url.pathname.replace(/\/$/, '')}/${path}`;
      new URLSearchParams(query).forEach((value, name) => url.searchParams.set(name, value));
      let response;
      let data;
      try {
        response = await fetch(url, { credentials: 'omit', cache: 'no-store', ...options });
        data = await response.json();
      } catch { throw Object.assign(new Error(OFFLINE), { code: 'offline' }); }
      if (!response.ok) throw Object.assign(new Error(data.message || OFFLINE), { code: data.code, data: data.data || {} });
      return data;
    };
    const origin = () => {
      try {
        const { source = '', campaign = '' } = JSON.parse(sessionStorage.getItem(`clv-origin:${window.clvTrack.url}`)) || {};
        return { source, campaign };
      } catch { return {}; }
    };
    const showError = (message) => { errorBox.textContent = message; errorBox.hidden = !message; };

    /* Chosen pieces */
    const saveIds = (next) => {
      ids = next;
      try { localStorage.setItem(storageKey, JSON.stringify(ids)); } catch { /* The catalog keeps its own copy. */ }
      window.dispatchEvent(new CustomEvent('clv-interest-change', { detail: { key: storageKey, ids } }));
    };
    const renderItems = () => {
      const count = ids.length;
      find('.clv-booking-count').textContent = count ? `${count} ${count === 1 ? 'peça' : 'peças'} para provar` : 'Nenhuma peça escolhida. Você pode escolher na loja.';
      find('.clv-booking-items').replaceChildren(...products.map((product) => {
        const item = text('li', '');
        const image = product.images[0];
        if (image) {
          const photo = document.createElement('img');
          photo.src = image.thumbnail;
          if (image.srcset) { photo.sizes = '48px'; photo.srcset = image.srcset; }
          photo.alt = '';
          item.append(photo);
        }
        const info = text('span', product.name);
        if (product.code) info.append(text('small', `Cód. ${product.code}`));
        item.append(info);
        return item;
      }));
    };
    const loadItems = async () => {
      const sequence = ++itemsSequence;
      products = products.filter((product) => ids.includes(product.id));
      renderItems();
      if (!ids.length) return;
      try {
        const data = await request(`products?per_page=50&ids=${ids.join(',')}`);
        if (sequence !== itemsSequence) return;
        products = data.items;
        renderItems();
      } catch { /* Names are a convenience here; the server validates the pieces. */ }
    };

    /* Fields */
    const setFieldError = (name, message) => {
      const input = field(name);
      const holder = input.closest('.clv-field');
      holder.querySelector('.clv-field-error')?.remove();
      input.toggleAttribute('aria-invalid', Boolean(message));
      if (message) input.setAttribute('aria-invalid', 'true');
      input.removeAttribute('aria-describedby');
      if (!message) return;
      const note = text('small', message, 'clv-field-error');
      note.id = `${input.id}-error`;
      input.setAttribute('aria-describedby', note.id);
      holder.append(note);
    };
    const checkFields = () => {
      const value = (name) => field(name).value.trim();
      const digits = value('phone').replace(/\D/g, '');
      const errors = {
        name: value('name').length < 2 && 'Informe seu nome.',
        phone: (digits.length < 8 || (!value('phone').startsWith('+') && digits.length < 10)) && 'Informe um telefone com DDD.',
        email: !field('email').validity.valid && 'Confira o e-mail.',
        event_date: !field('event_date').validity.valid && 'Confira a data do evento.',
      };
      Object.entries(errors).forEach(([name, message]) => setFieldError(name, message || ''));
      const first = Object.keys(errors).find((name) => errors[name]);
      if (first) field(first).focus();
      return !first;
    };
    form.addEventListener('input', (event) => {
      if (event.target.getAttribute('aria-invalid')) setFieldError(event.target.name, '');
      showError('');
      const phone = event.target;
      // Format only while typing at the end, so corrections in the middle keep the caret.
      if (phone.name !== 'phone' || phone.value.startsWith('+') || phone.selectionStart !== phone.value.length || event.inputType?.startsWith('delete')) return;
      let digits = phone.value.replace(/\D/g, '');
      if (digits.length > 11 && digits.startsWith('55')) digits = digits.slice(2);
      digits = digits.slice(0, 11);
      const middle = digits.length > 10 ? 7 : 6;
      phone.value = digits.length < 3 ? digits : `(${digits.slice(0, 2)}) ${digits.slice(2, middle)}${digits.length > middle ? `-${digits.slice(middle)}` : ''}`;
    });

    /* Calendar */
    const months = () => [...new Set(Object.keys(days).map((day) => day.slice(0, 7)))];
    const renderTimes = () => {
      const box = find('.clv-times');
      if (!chosen.date) { box.replaceChildren(text('p', 'Escolha um dia para ver os horários.', 'clv-muted')); return; }
      box.replaceChildren(text('strong', capital(long.format(asDate(chosen.date)))));
      [['Manhã', (time) => time < '12:00'], ['Tarde', (time) => time >= '12:00']].forEach(([label, belongs]) => {
        const times = days[chosen.date].filter(belongs);
        if (!times.length) return;
        const group = text('div', '', 'clv-time-group');
        group.setAttribute('role', 'group');
        group.setAttribute('aria-label', label);
        group.append(text('span', label), ...times.map((time) => {
          const option = text('button', time, 'clv-time');
          option.type = 'button';
          option.setAttribute('aria-pressed', String(time === chosen.time));
          option.addEventListener('click', () => {
            chosen.time = time;
            box.querySelectorAll('.clv-time').forEach((other) => other.setAttribute('aria-pressed', String(other === option)));
            showError('');
            renderWhen();
          });
          return option;
        }));
        box.append(group);
      });
    };
    const renderCalendar = () => {
      const available = months();
      const [year, month] = view.split('-').map(Number);
      find('.clv-calendar-head strong').textContent = capital(monthName.format(new Date(year, month - 1, 1)));
      find('.clv-calendar .clv-prev').disabled = view <= available[0];
      find('.clv-calendar .clv-next').disabled = view >= available[available.length - 1];
      const blanks = Array.from({ length: new Date(year, month - 1, 1).getDay() }, () => text('span', ''));
      const cells = Array.from({ length: new Date(year, month, 0).getDate() }, (unused, index) => {
        const date = iso(year, month - 1, index + 1);
        const cell = text('button', index + 1, 'clv-day');
        cell.type = 'button';
        cell.disabled = !days[date];
        cell.setAttribute('aria-label', long.format(asDate(date)));
        cell.setAttribute('aria-pressed', String(date === chosen.date));
        cell.addEventListener('click', () => {
          chosen = { date, time: '' };
          find('.clv-days').querySelectorAll('.clv-day').forEach((other) => other.setAttribute('aria-pressed', String(other === cell)));
          showError('');
          renderTimes();
          renderWhen();
        });
        return cell;
      });
      find('.clv-days').replaceChildren(...blanks, ...cells);
    };
    const move = (direction) => {
      const [year, month] = view.split('-').map(Number);
      view = iso(new Date(year, month - 1 + direction, 1).getFullYear(), new Date(year, month - 1 + direction, 1).getMonth(), 1).slice(0, 7);
      renderCalendar();
    };
    find('.clv-calendar .clv-prev').addEventListener('click', () => move(-1));
    find('.clv-calendar .clv-next').addEventListener('click', () => move(1));
    const renderWhen = () => {
      const when = find('.clv-booking-when');
      when.hidden = !chosen.time;
      if (chosen.time) when.querySelector('span').textContent = `${capital(long.format(asDate(chosen.date)))}, às ${chosen.time}`;
    };
    const loadAgenda = async () => {
      const status = find('.clv-agenda-status');
      const agenda = find('.clv-agenda');
      find('.clv-agenda-retry').hidden = true;
      if (agenda.hidden) status.textContent = 'Carregando horários…';
      try {
        const data = await request('availability');
        days = data.days;
        token = data.token;
        status.textContent = '';
        if (!days[chosen.date]) chosen = { date: '', time: '' };
        if (!days[chosen.date]?.includes(chosen.time)) chosen.time = '';
        const available = months();
        agenda.hidden = available.length === 0;
        if (!available.length) { status.textContent = 'Não há horários abertos para agendamento no momento.'; return; }
        view = chosen.date ? chosen.date.slice(0, 7) : available.includes(view) ? view : available[0];
        renderCalendar();
        renderTimes();
      } catch (error) {
        agenda.hidden = true;
        status.textContent = error.message;
        find('.clv-agenda-retry').hidden = false;
      } finally { renderWhen(); }
    };
    find('.clv-agenda-retry').addEventListener('click', loadAgenda);

    /* Steps */
    const renderReview = () => {
      const value = (name) => field(name).value.trim();
      const rows = [
        ['Quando', `${capital(long.format(asDate(chosen.date)))}, às ${chosen.time}`],
        ['Nome', value('name')], ['Telefone', value('phone')], ['E-mail', value('email')],
        ['Evento', [value('event_type'), value('event_date') && short.format(asDate(value('event_date'))), value('event_place')].filter(Boolean).join(' · ')],
        ['Observações', value('notes')],
      ];
      find('.clv-review').replaceChildren(...rows.filter(([, content]) => content).map(([label, content]) => {
        const row = text('div', '');
        row.append(text('dt', label), text('dd', content));
        return row;
      }));
    };
    const go = (next, focus = true) => {
      step = next;
      finished = false;
      steps.forEach((section, index) => { section.hidden = index !== step; });
      done.hidden = true;
      find('.clv-steps').hidden = false;
      markers.forEach((marker, index) => {
        marker.classList.toggle('clv-step-done', index < step);
        if (index === step) marker.setAttribute('aria-current', 'step'); else marker.removeAttribute('aria-current');
      });
      back.hidden = step === 0;
      forward.textContent = step === 2 ? 'Confirmar visita' : 'Continuar';
      showError('');
      if (step === 2) renderReview();
      find('.clv-booking-body').scrollTop = 0;
      if (focus) steps[step].focus();
    };
    const finish = (visit) => {
      finished = true;
      steps.forEach((section) => { section.hidden = true; });
      find('.clv-steps').hidden = true;
      done.querySelector('p').replaceChildren(`${capital(long.format(asDate(visit.date)))}, às ${visit.time}. Nossa equipe vai entrar em contato pelo telefone `, text('span', field('phone').value.trim(), 'clv-nowrap'), ' para confirmar.');
      done.hidden = false;
      back.hidden = true;
      forward.textContent = dialog ? 'Voltar ao catálogo' : 'Agendar outra visita';
      done.focus();
      key = newKey();
      chosen = { date: '', time: '' };
      field('notes').value = '';
      saveIds([]);
    };
    const submit = async () => {
      forward.disabled = true;
      back.disabled = true;
      forward.textContent = 'Enviando…';
      const payload = { ...Object.fromEntries(['name', 'phone', 'email', 'event_type', 'event_date', 'event_place', 'notes', 'website'].map((name) => [name, field(name).value])), ...chosen, ...origin(), products: ids, token, key };
      try {
        finish(await request('visits', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload) }));
      } catch (error) {
        forward.textContent = 'Confirmar visita';
        if (error.code === 'clv_slot') {
          await loadAgenda();
          chosen.time = '';
          go(1);
          if (!find('.clv-agenda').hidden) renderTimes();
          renderWhen();
        } else if (error.code === 'clv_fields') {
          go(0, false);
          Object.entries(error.data.fields).forEach(([name, message]) => setFieldError(name, message));
          field(Object.keys(error.data.fields)[0]).focus();
        } else if (error.code === 'clv_products') {
          saveIds(ids.filter((id) => !error.data.missing.includes(id)));
          loadItems();
        } else if (error.code === 'clv_expired') {
          // A tab left open overnight: renew the token and keep everything typed.
          const { date, time } = chosen;
          await loadAgenda();
          if (chosen.date !== date || chosen.time !== time) go(1);
        }
        showError(error.message);
      } finally {
        forward.disabled = false;
        back.disabled = false;
      }
    };
    form.addEventListener('submit', (event) => {
      event.preventDefault();
      if (forward.disabled) return;
      if (finished) {
        if (dialog) dialog.close(); else open(ids);
        return;
      }
      if (step === 0 && checkFields()) { go(1); return; }
      if (step === 1) {
        if (chosen.time) go(2); else showError(chosen.date ? 'Escolha um horário.' : 'Escolha um dia e um horário.');
        return;
      }
      if (step === 2) submit();
    });
    back.addEventListener('click', () => go(step - 1));

    const open = (list) => {
      ids = [...list];
      loadItems();
      loadAgenda();
      go(finished ? 0 : Math.min(step, 1), false);
    };
    root.addEventListener('clv-booking-open', (event) => open(event.detail.ids));
    if (!dialog) {
      let stored = [];
      try { stored = JSON.parse(localStorage.getItem(storageKey) || '[]'); } catch { /* Starts without pieces. */ }
      open(Array.isArray(stored) ? stored.filter((id) => Number.isSafeInteger(id) && id > 0).slice(0, 50) : []);
    }
  });
})();
