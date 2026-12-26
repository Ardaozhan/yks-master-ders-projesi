const filter = document.querySelector('#filter');
if (filter) {
  const rows = [...document.querySelectorAll('[data-record]')];
  const apply = () => {
    for (const row of rows) row.hidden = Boolean(filter.value && row.dataset.record !== filter.value);
    document.querySelector('#none').hidden = rows.some(row => !row.hidden);
  };
  filter.hidden = false;
  filter.addEventListener('change', apply);
  window.addEventListener('pageshow', apply);
  apply();
}

const dialog = document.querySelector('#quick');
if (dialog?.showModal) {
  const form = dialog.querySelector('form');
  const fields = form.elements;
  const subject = fields.namedItem('title');
  const kinds = [...dialog.querySelectorAll('[data-kind]')];
  const questions = form.querySelector('fieldset');
  const answers = [...questions.querySelectorAll('#answers input')];
  const feedback = questions.querySelector('[role=status]');
  const checkResults = () => {
    const filled = answers.filter(input => input.value !== '').length;
    const total = answers.reduce((sum, input) => sum + Number(input.value), 0);
    const mismatch = filled === 3 && total !== Number(fields.question_count.value);
    answers.forEach(input => { input.required = filled > 0; });
    answers[2].setCustomValidity(mismatch ? 'Dağılım toplam soru sayısıyla eşleşmeli.' : '');
    feedback.textContent = filled ? 'Dağılım ' + total + ' / ' + (fields.question_count.value || '…') + ' soru.' : '';
  };
  questions.addEventListener('input', checkResults);
  questions.addEventListener('invalid', () => { questions.querySelector('details').open = true; }, true);
  const choose = link => {
    const kind = link.dataset.kind;
    fields.entry_kind.value = kind;
    kinds.forEach(item => item === link ? item.setAttribute('aria-current', 'true') : item.removeAttribute('aria-current'));
    fields.video_title.disabled = fields.video_title.parentElement.hidden = kind !== 'video';
    questions.disabled = questions.hidden = kind !== 'questions';
    subject.required = dialog.querySelector('#optional').hidden = kind !== 'video';
    dialog.querySelector('#full-entry').href = link.href;
  };
  const plainClick = event => !event.ctrlKey && !event.metaKey && !event.shiftKey && !event.altKey && event.button === 0;
  kinds.forEach(link => link.addEventListener('click', event => {
    if (!plainClick(event)) return;
    event.preventDefault();
    choose(link);
  }));
  document.querySelector('#add-work').addEventListener('click', event => {
    if (!plainClick(event)) return;
    event.preventDefault();
    dialog.showModal();
    (fields.video_title.disabled ? subject : fields.video_title).focus();
  });
  dialog.querySelector('#close-quick').addEventListener('click', () => dialog.close());
  form.addEventListener('submit', () => {
    const match = [...subject.list.options].find(option => option.value === subject.value.trim());
    fields.topic_id.value = match?.dataset.id || '';
  });
  choose(kinds[0]);
  checkResults();
}
