(() => {
  'use strict';
  const read = (id) => { const source = document.getElementById(id); return source ? JSON.parse(source.textContent) : null; };
  const make = (tag, className = '', value = '') => {
    const element = document.createElement(tag);
    if (className) element.className = className;
    if (value !== '') element.textContent = value;
    return element;
  };
  const home = read('clva-home');
  if (home) {
    const find = (selector) => document.querySelector(selector);
    const list = find('[data-day-list]');
    const grid = find('[data-days]');
    const [year, month] = home.today.split('-').map(Number);
    const first = new Date(year, month - 3, 1);
    const last = new Date(year, month + 5, 1);
    let view = new Date(year, month - 1, 1);
    let picked = home.today;
    const key = (date) => `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
    const url = (visit, extra = '') => `${home.link}&view=${visit.id}${extra}`;
    const pill = (visit) => {
      const [label, state] = visit.badge;
      const element = make('span', `clva-status clva-visit-${state}`);
      element.innerHTML = home.icons[state] || '';
      element.append(state === 'pending' ? 'Aguardando resposta' : label);
      return element;
    };
    const row = (visit) => {
      const item = make('li', visit.past ? 'is-past' : '');
      const text = make('span', 'clva-t');
      const name = make('b');
      const link = make('a', '', visit.name);
      link.href = url(visit);
      name.append(link);
      if (visit.next) name.append(make('span', 'clva-next', 'Próxima'));
      text.append(name, make('small', '', visit.detail || 'Sem peças escolhidas'));
      const images = make('span', 'clva-pics');
      visit.images.forEach((source) => { const image = make('img'); image.src = source; image.alt = ''; images.append(image); });
      const action = make('span', 'clva-act');
      if (visit.missing) {
        const button = make('a', 'clva-button clva-button-outline clva-button-s', 'Registrar resultado');
        button.href = url(visit, '&resultado=1');
        action.append(button);
      } else action.append(pill(visit));
      item.append(make('time', '', visit.time), text, images, action);
      return item;
    };
    const day = () => {
      const visits = home.visits[picked] || [];
      const date = new Date(`${picked}T12:00:00`);
      find('[data-day-title]').textContent = picked === home.today ? 'Agenda de hoje' : `Agenda de ${date.toLocaleDateString('pt-BR', { weekday: 'long', day: 'numeric', month: 'long' })}`;
      find('[data-day-sub]').textContent = visits.length ? `${visits.length} ${visits.length === 1 ? 'visita' : 'visitas'}` : 'Nenhuma visita marcada';
      list.replaceChildren(...(visits.length ? visits.map(row) : [make('li', 'clva-none', picked === home.today ? 'Hoje a agenda está livre.' : 'Este dia está livre.')]));
    };
    const calendar = () => {
      const title = view.toLocaleDateString('pt-BR', { month: 'long', year: 'numeric' });
      find('[data-month]').textContent = title[0].toUpperCase() + title.slice(1);
      find('[data-go="-1"]').disabled = view <= first;
      find('[data-go="1"]').disabled = view >= last;
      const start = new Date(view.getFullYear(), view.getMonth(), 1 - view.getDay());
      const cells = Math.ceil((view.getDay() + new Date(view.getFullYear(), view.getMonth() + 1, 0).getDate()) / 7) * 7;
      grid.replaceChildren(...['D', 'S', 'T', 'Q', 'Q', 'S', 'S'].map((label) => make('span', '', label)), ...Array.from({ length: cells }, (unused, index) => {
        const date = new Date(start.getFullYear(), start.getMonth(), start.getDate() + index);
        const id = key(date);
        const button = make('button', `${date.getMonth() !== view.getMonth() ? 'is-off ' : ''}${home.visits[id] ? 'has-visit ' : ''}${id === home.today ? 'is-today' : ''}`, date.getDate());
        button.type = 'button';
        button.dataset.date = id;
        button.setAttribute('aria-pressed', String(id === picked));
        button.setAttribute('aria-label', `${date.toLocaleDateString('pt-BR', { day: 'numeric', month: 'long' })}${home.visits[id] ? `, ${home.visits[id].length} com visita` : ''}`);
        return button;
      }));
    };
    grid.addEventListener('click', (event) => {
      const button = event.target.closest('[data-date]');
      if (!button) return;
      picked = button.dataset.date;
      calendar();
      day();
      grid.querySelector(`[data-date="${picked}"]`)?.focus();
    });
    document.querySelectorAll('[data-go]').forEach((button) => button.addEventListener('click', () => {
      view = new Date(view.getFullYear(), view.getMonth() + Number(button.dataset.go), 1);
      calendar();
    }));
    calendar();
    day();
  }

  const report = read('clva-report');
  if (report) {
    const find = (selector) => document.querySelector(selector);
    const number = (value) => value.toLocaleString('pt-BR');
    const names = { visits: ['Acessos ao site', 'acesso', 'acessos'], asked: ['Pedidos de visita', 'pedido', 'pedidos'], won: ['Fechamentos', 'fechamento', 'fechamentos'] };
    const nice = (value) => {
      const base = 10 ** Math.floor(Math.log10(value || 1));
      return [1, 2, 4, 5, 10].map((step) => step * base).find((step) => step >= value);
    };
    const draw = (metric) => {
      const values = report.series[metric];
      const top = Math.max(2, nice(Math.max(...values)));
      const [title, one, many] = names[metric];
      find('[data-chart-title]').textContent = `${title} por ${report.per}`;
      find('[data-grid]').replaceChildren(...[top, top / 2, 0].map((value) => make('span', '', number(value))));
      find('[data-cols]').replaceChildren(...values.map((value, index) => {
        const button = make('button');
        const bar = make('i');
        bar.style.height = `${value / top * 100}%`;
        button.type = 'button';
        button.dataset.value = `${number(value)} ${value === 1 ? one : many}`;
        button.dataset.label = report.buckets[index][1];
        button.setAttribute('aria-label', `${button.dataset.label}: ${button.dataset.value}`);
        button.append(bar);
        return button;
      }));
      find('[data-x]').replaceChildren(...report.buckets.map(([short]) => make('span', '', short)));
      document.querySelectorAll('[data-metric]').forEach((button) => button.setAttribute('aria-pressed', String(button.dataset.metric === metric)));
    };
    document.querySelectorAll('[data-metric]').forEach((button) => button.addEventListener('click', () => draw(button.dataset.metric)));
    draw('visits');
    const tip = find('[data-tip]');
    const point = (event) => {
      const column = event.target.closest?.('[data-cols] button');
      if (!column) { tip.hidden = true; return; }
      tip.replaceChildren(make('b', '', column.dataset.value), make('span', '', column.dataset.label));
      tip.hidden = false;
      const area = column.getBoundingClientRect();
      tip.style.left = `${Math.min(window.innerWidth - tip.offsetWidth - 8, Math.max(8, area.left + area.width / 2 - tip.offsetWidth / 2))}px`;
      tip.style.top = `${Math.max(8, column.firstElementChild.getBoundingClientRect().top - tip.offsetHeight - 8)}px`;
    };
    document.addEventListener('pointerover', point);
    document.addEventListener('focusin', point);
    window.addEventListener('scroll', () => { tip.hidden = true; }, { passive: true });
  }

  const table = document.querySelector('[data-sortable] tbody');
  if (table) {
    const all = document.querySelector('[data-show-all]');
    let open = !all;
    const limit = () => [...table.rows].forEach((row, index) => { row.hidden = !open && (index >= 10 || 'still' in row.dataset); });
    document.querySelectorAll('[data-sort]').forEach((button) => button.addEventListener('click', () => {
      const field = button.dataset.sort;
      table.append(...[...table.rows].sort((a, b) => Number('still' in a.dataset) - Number('still' in b.dataset) || Number(b.dataset[field]) - Number(a.dataset[field])));
      document.querySelectorAll('[data-sortable] th[aria-sort]').forEach((head) => head.setAttribute('aria-sort', head.contains(button) ? 'descending' : 'none'));
      limit();
    }));
    all?.addEventListener('click', () => { open = true; limit(); all.remove(); });
  }

  document.querySelector('[data-show-rest]')?.addEventListener('click', (event) => {
    event.currentTarget.parentElement.querySelectorAll('[data-short] > [hidden]').forEach((item) => { item.hidden = false; });
    event.currentTarget.remove();
  });

  document.querySelectorAll('[data-cut]').forEach((button) => button.addEventListener('click', () => {
    document.querySelectorAll('[data-cut]').forEach((other) => other.setAttribute('aria-pressed', String(other === button)));
    document.querySelectorAll('[data-cut-panel]').forEach((panel) => { panel.hidden = panel.dataset.cutPanel !== button.dataset.cut; });
  }));
})();
