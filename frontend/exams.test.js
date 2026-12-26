import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { runInNewContext } from 'node:vm';

const source = readFileSync(new URL('../public/assets/js/exams.js', import.meta.url), 'utf8');

function load(values, length, switchType = false) {
  const rows = values.map(([size, ...answers]) => ({
    dataset: {count: String(size)},
    fields: answers.map(value => ({value, validity:{}})),
    output: {toggleAttribute(name, on) { this[name] = on; }},
    querySelector() { return this.output; },
    querySelectorAll() { return this.fields; }
  }));
  const total = {}, save = {}, format = {value:'tyt', addEventListener(name, fn) { this[name]=fn; }};
  const picker = {
    querySelector: () => format, elements:{tarih:{}}, addEventListener(name, fn) { this[name] = fn; }
  };
  const form = {
    elements:{tip:{value:'tyt'}, taken_on:{value:'2025-02-01'}},
    querySelector: key => ({'#exam-length':length, '.score-total':total, 'button[type=submit]':save})[key],
    querySelectorAll: key => key === '.score-row' ? rows : [{value:'Yazdım',defaultValue:''}],
    addEventListener(name, fn) { this[name] = fn; }
  };
  const document = {querySelector: key => key === '.exam-entry' ? form : (switchType ? picker : null)};
  runInNewContext(source, {document, window:{addEventListener() {}, confirm:()=>false}});
  return {form, total, rows, save, format, picker};
}

test('exam preview distinguishes omitted rows, explicit zeros and negative nets', () => {
  const {form,total,rows} = load([[40,'0','3',''], [20,'','','']]);
  assert.equal(rows[0].output.textContent, '-0,75 net · 37 boş');
  assert.equal(rows[0].fields[2].value, '');
  assert.equal(total.textContent, '-0,75 net · 1 bölüm eksik');
  rows[1].fields[0].value = rows[1].fields[1].value = '0';
  form.input();
  assert.equal(total.textContent, '-0,75 net · Tüm bölümler girildi');
});

test('invalid answer counts suppress misleading totals', () => {
  const {form,total,rows} = load([[40,'30','7','3'],[20,'5','0','']]);
  assert.equal(total.textContent, '33,25 net · Tüm bölümler girildi');
  for (const value of ['8','2.5','-2','','1e2']) {
    rows[0].fields[0].value = value;
    form.input();
    assert.equal(rows[0].output['data-invalid'],true);
    assert.equal(total.hidden,true);
  }
});

test('publisher-specific branch size changes recalculate remaining blanks', () => {
  const size = {value:'15'};
  const {form, rows} = load([[40,'12','2','']],size);
  assert.equal(rows[0].output.textContent,'11,50 net · 1 boş');
  size.value = '20';
  form.input();
  assert.equal(rows[0].output.textContent,'11,50 net · 6 boş');
  size.value = '9';
  form.input();
  assert.equal(rows[0].output['data-invalid'],true);
});

test('unapplied format blocks old submission and cancelled switch keeps scores', () => {
  const {save,format,picker} = load([[40,'30','7','3']],null,true);
  format.value = 'ayt-ea';
  format.change();
  assert.equal(save.disabled,true);
  let cancelled = false;
  picker.submit({preventDefault(){cancelled=true;}});
  assert.equal(cancelled,true);
  assert.equal(format.value,'tyt');
  assert.equal(save.disabled,false);
  assert.equal(picker.elements.tarih.value,'2025-02-01');
});
