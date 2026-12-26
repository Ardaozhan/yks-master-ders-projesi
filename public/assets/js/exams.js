const net = quarters => (quarters / 4).toFixed(2).replace('.', ',');

function result(size, fields) {
  if (!/^\d+$/.test(size) || Number(size) < 1 || Number(size) > 999) {
    return {error: 'Soru sayısı 1 ile 999 arasında olmalı.'};
  }
  if (fields.some(field => field.validity.badInput || (field.value && !/^\d+$/.test(field.value)))) {
    return {error: 'Sıfır veya pozitif bir tam sayı gir.'};
  }
  if (fields.every(field => !field.value)) return null;
  const [correct, wrong, blank] = fields.map(field => field.value === '' ? null : Number(field.value));
  if (correct === null || wrong === null) return {error: 'Doğru ve yanlış sayısını birlikte gir.'};
  const remaining = Number(size) - correct - wrong;
  if (remaining < 0 || (blank !== null && blank !== remaining)) {
    return {error: 'Doğru, yanlış ve boş toplamı ' + size + ' olmalı.'};
  }
  return {quarters: 4 * correct - wrong, blank: remaining};
}

const form = document.querySelector('.exam-entry');
if (form) {
  const length = form.querySelector('#exam-length');
  const rows = [...form.querySelectorAll('.score-row')];
  const total = form.querySelector('.score-total');
  function update() {
    let sum = 0, count = 0, invalid = false;
    for (const row of rows) {
      const output = row.querySelector('output');
      const fields = [...row.querySelectorAll('[data-answer]')];
      const score = result(length ? length.value : row.dataset.count, fields);
      output.toggleAttribute('data-invalid', Boolean(score?.error));
      if (!score) {
        output.textContent = '';
      } else if (score.error) {
        output.textContent = score.error;
        invalid = true;
      } else {
        sum += score.quarters;
        count++;
        output.textContent = net(score.quarters) + ' net · ' + score.blank + ' boş';
      }
    }
    total.hidden = invalid || !count || rows.length === 1;
    total.textContent = total.hidden ? '' : net(sum) + ' net · ' +
      (count === rows.length ? 'Tüm bölümler girildi' : (rows.length - count) + ' bölüm eksik');
  }
  form.addEventListener('input', update);
  window.addEventListener('pageshow', update);
  update();
  const picker = document.querySelector('.exam-switch');
  if (picker) {
    const format = picker.querySelector('select');
    const initial = form.elements.tip.value;
    const date = form.elements.taken_on;
    const save = form.querySelector('button[type=submit]');
    const sync = () => {
      const changed = format.value !== initial;
      save.disabled = changed;
      save.textContent = changed ? 'Önce türü seç' : 'Denemeyi kaydet';
    };
    format.addEventListener('change', sync);
    window.addEventListener('pageshow', sync);
    picker.addEventListener('submit', event => {
      if (format.value === initial || ([...form.querySelectorAll('input:not([type=hidden]), textarea')]
        .some(field => field !== date && field.value !== field.defaultValue)
        && !window.confirm('Tür değişince girdiğin sonuçlar ve notlar temizlenecek. Devam edilsin mi?'))) {
        event.preventDefault();
        format.value = initial;
        sync();
      }
      picker.elements.tarih.value = date.value;
    });
    sync();
  }
}
