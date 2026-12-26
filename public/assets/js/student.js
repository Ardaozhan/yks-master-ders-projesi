function addPresets(input) {
  const choices = document.createElement('div');
  choices.className = 'minute-options';
  choices.setAttribute('role', 'group');
  choices.setAttribute('aria-label', 'Hızlı süre seçimi');
  const left = Number(input.dataset.left);
  const values = [15, 25, 45, 60];
  if (left > 0 && left <= 600 && !values.includes(left)) values.unshift(left);
  const sync = () => {
    for (const button of choices.children) {
      button.setAttribute('aria-pressed', String(button.value === input.value));
    }
  };
  for (const minutes of values) {
    const button = document.createElement('button');
    button.type = 'button';
    button.value = String(minutes);
    button.textContent = (minutes === left ? 'Kalan ' : '') + minutes + ' dk';
    button.addEventListener('click', () => {
      input.value = button.value;
      input.dispatchEvent(new Event('input', { bubbles: true }));
    });
    choices.append(button);
  }
  input.addEventListener('input', sync);
  window.addEventListener('pageshow', sync);
  input.after(choices);
  sync();
}

function topicSearch(tools) {
  const query = tools.querySelector('#topic-query');
  const filter = tools.querySelector('#topic-filter');
  const total = tools.querySelector('#topic-count');
  const notice = document.querySelector('.topic-notice');
  const score = document.querySelector('.subject-score');
  const rows = [...document.querySelectorAll('.topic-row')];
  const normalized = text => text.trim().toLocaleLowerCase('tr-TR');
  function refresh() {
    const term = normalized(query.value);
    let found = 0;
    let done = 0;
    for (const row of rows) {
      const status = row.dataset.progress;
      const matches = normalized(row.querySelector('h2').textContent).includes(term);
      row.hidden = !matches || Boolean(filter.value && filter.value !== status);
      if (!row.hidden) found++;
      if (status === 'done') done++;
    }
    total.textContent = found ? found + ' konu' : 'Eşleşen konu yok.';
    score.querySelector('progress').value = done;
    score.querySelector('p').textContent = done + ' / ' + rows.length + ' konu tamamlandı';
  }
  query.addEventListener('input', refresh);
  filter.addEventListener('change', refresh);
  tools.hidden = false;
  refresh();
  if (!window.fetch) return;
  for (const row of rows) {
    const form = row.querySelector('form');
    const select = form.querySelector('select');
    const save = form.querySelector('button');
    const badge = row.querySelector('.badge');
    const title = row.querySelector('h2').textContent;
    form.addEventListener('submit', async event => {
      if (event.defaultPrevented) return;
      event.preventDefault();
      if (select.disabled) return;
      const body = new FormData(form);
      select.disabled = true;
      save.textContent = 'Kaydediliyor…';
      form.setAttribute('aria-busy', 'true');
      try {
        const result = await fetch(form.action, {
          method: 'POST', body, headers: { Accept: 'application/json' }, redirect: 'error'
        });
        if (!result.ok) throw new Error();
        const data = await result.json();
        if (String(data.topic_id) !== body.get('topic_id') || data.status !== body.get('status')) throw new Error();
        row.dataset.progress = data.status;
        badge.className = 'badge badge-' + data.status;
        badge.textContent = select.selectedOptions[0].textContent.trim();
        notice.textContent = title + ' güncellendi.';
        const focused = row.contains(document.activeElement);
        refresh();
        if (row.hidden && focused) filter.focus();
      } catch {
        notice.textContent = title + ' için kayıt doğrulanamadı. Bağlantını kontrol edip sayfayı yenile.';
        notice.focus();
      } finally {
        select.disabled = false;
        save.textContent = 'Kaydet';
        form.removeAttribute('aria-busy');
      }
    });
  }
}

document.querySelectorAll('input[name="target_minutes"][type="number"], input[name="actual_minutes"][type="number"]')
  .forEach(addPresets);
const tools = document.querySelector('.topic-search');
if (tools) topicSearch(tools);

for (const picker of document.querySelectorAll('#day-switch, .edition-account, .result-details')) {
  document.addEventListener('click', event => {
    if (!picker.contains(event.target)) picker.open = false;
  });
  picker.addEventListener('keydown', event => {
    if (event.key === 'Escape' && picker.open) {
      picker.open = false;
      picker.querySelector('summary').focus();
    }
  });
}

// Keep submitter names and values in the native request (including status and confirmation).
document.querySelectorAll('.journal form[method="post"]').forEach(form => {
  form.addEventListener('submit', event => {
    if (event.defaultPrevented || form.hasAttribute('data-download')) return;
    if (form.hasAttribute('aria-busy')) event.preventDefault();
    else form.setAttribute('aria-busy', 'true');
  });
});
window.addEventListener('pageshow', () => {
  document.querySelectorAll('.journal form[aria-busy]').forEach(form => form.removeAttribute('aria-busy'));
});

const entry = document.querySelector('.learning-form');
if (entry) {
  const topic = entry.querySelector('#topic');
  const custom = entry.querySelector('#topic-help');
  const title = entry.querySelector('#custom-topic');
  const toggleTopic = () => {
    custom.hidden = Boolean(topic.value && topic.value !== 'custom');
    title.disabled = custom.hidden;
    title.required = !custom.hidden && entry.dataset.kind !== 'video';
  };
  topic.addEventListener('change', toggleTopic);
  toggleTopic();

  const amount = entry.querySelector('#question-count');
  const recent = entry.querySelector('.recent-topics');
  if (recent) {
    for (const link of recent.querySelectorAll('a')) {
      link.addEventListener('click', event => {
        if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || event.button > 0) return;
        event.preventDefault();
        topic.value = link.dataset.recentTopic;
        topic.dispatchEvent(new Event('change'));
        (amount || entry.querySelector('#video-title') || topic).focus();
      });
    }
  }
  if (amount) {
    const choices = entry.querySelector('.quick-count');
    if (choices) {
      const buttons = choices.querySelectorAll('button');
      const sync = () => buttons.forEach(button =>
        button.setAttribute('aria-pressed', String(amount.value === button.dataset.amount)));
      for (const button of buttons) {
        button.addEventListener('click', () => {
          amount.value = button.dataset.amount;
          amount.dispatchEvent(new Event('input', {bubbles:true}));
        });
      }
      amount.addEventListener('input', sync);
      window.addEventListener('pageshow', sync);
      choices.hidden = false;
      sync();
    }
    const results = [...entry.querySelectorAll('.answer-fields input')];
    const message = entry.querySelector('.answer-feedback');
    const syncResults = () => {
      const filled = results.filter(input => input.value !== '').length;
      const sum = results.reduce((total, input) => total + Number(input.value), 0);
      const match = filled === 3 && sum === Number(amount.value);
      message.textContent = !filled ? '' : match ? 'Sayılar uyuşuyor.' :
        'Dağılım ' + sum + ' / ' + (amount.value || '…') + ' soru. Üç alanı da doldur veya hepsini boş bırak.';
      results.forEach(input => { input.required = filled > 0; });
    };
    [amount, ...results].forEach(input => input.addEventListener('input', syncResults));
    syncResults();
  }
}

const resourceKind = document.querySelector('#resource-kind');
if (resourceKind) {
  const unit = document.querySelector('#resource-unit');
  const compatible = { book:['page','test'], tests:['test'], videos:['video'] };
  const syncUnit = () => {
    const allowed = compatible[resourceKind.value];
    for (const option of unit.options) option.disabled = !allowed.includes(option.value);
    if (!allowed.includes(unit.value)) unit.value = allowed[0];
  };
  resourceKind.addEventListener('change', syncUnit);
  syncUnit();
}

const library = document.querySelector('#library-resource');
if (library) {
  const topic = document.querySelector('#topic');
  const customTitle = document.querySelector('#custom-topic');
  let suggested = '';
  topic.addEventListener('change', () => { suggested = ''; });
  library.addEventListener('change', () => {
    if ((topic.value && topic.value !== suggested) || customTitle.value.trim()) return;
    const id = library.selectedOptions[0]?.dataset.topic;
    topic.value = id && [...topic.options].some(option => option.value === id) ? id : '';
    topic.dispatchEvent(new Event('change'));
    suggested = topic.value;
  });
}
