import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { runInNewContext } from 'node:vm';

const source = readFileSync(new URL('../public/assets/js/student.js', import.meta.url), 'utf8');

function element(fields = {}) {
  return {
    value: '', children: [], attrs: {}, listeners: {}, selectors: {},
    setAttribute(key, value) { this.attrs[key] = value; },
    removeAttribute(key) { delete this.attrs[key]; },
    addEventListener(name, fn) {
      const previous = this.listeners[name];
      this.listeners[name] = previous ? event => { previous(event); return fn(event); } : fn;
    },
    dispatchEvent(event) { this.listeners[event.type]?.(event); },
    querySelector(key) { return this.selectors[key]; },
    append(child) { this.children.push(child); },
    after(child) { this.afterElement = child; },
    focus() { this.focused = true; },
    contains() { return false; },
    ...fields
  };
}

function load({ input, tools, rows, score, notice, fetch, entry, kind, unit, library, topic, title }) {
  const document = element({
    createElement: () => element(),
    selectors: { '#resource-kind': kind, '#resource-unit': unit, '#library-resource': library,
      '#topic': topic, '#custom-topic': title, '.learning-form': entry, '.topic-search': tools, '.subject-score': score, '.topic-notice': notice },
    querySelectorAll(selector) {
      if (selector.startsWith('input') && input) return [input];
      if (selector === '.topic-row') return rows;
      return [];
    }
  });
  class FormData {
    constructor(form) { this.fields = { topic_id: form.topicId, status: form.querySelector('select').value }; }
    get(key) { return this.fields[key]; }
  }
  runInNewContext(source, { document, window: element({ fetch }), fetch, Event, FormData });
}

test('quick presets use the remaining time once and never submit on their own', () => {
  for (const left of [0, 13, 25, 45, 600]) {
    const input = element({ value:'45', dataset: {left} });
    load({input});
    const buttons = input.afterElement.children;
    assert.equal(buttons.filter(b => b.value === String(left)).length, left ? 1 : 0);
    assert.ok(buttons.every(b => b.type === 'button'));
    const button = buttons.find(b => b.value === String(left || 15));
    button.listeners.click();
    assert.equal(input.value, button.value);
    assert.equal(button.attrs['aria-pressed'], 'true');
    input.value = '32';
    input.dispatchEvent(new Event('input'));
    assert.ok(buttons.every(b => b.attrs['aria-pressed'] === 'false'));
  }
});

function topics(fetch) {
  const query = element(), filter = element(), count = element(), notice = element();
  const tools = element({selectors: {'#topic-query': query, '#topic-filter': filter, '#topic-count': count}});
  const score = element({selectors:{p:element(), progress:element()}});
  const rows = ['Eşitsizlikler', 'İşlem', 'Üslü sayılar'].map((textContent, index) => {
    const select = element({value:'done',selectedOptions:[{textContent:'Tamamlandı'}]});
    const form = element({topicId:String(index + 1), selectors:{select,button:element()}});
    return element({dataset:{progress:index ? 'not_started' : 'done'},selectors:{h2:{textContent},form,'.badge':element()}});
  });
  load({ tools, rows, score, notice, fetch });
  return { query, filter, count, rows, score, notice, form:rows[1].querySelector('form') };
}

test('Turkish search combines with status without changing the lesson total', () => {
  const {query,filter,rows,score,count} = topics();
  query.value = ' işlem ';
  query.listeners.input();
  assert.deepEqual(rows.map(r=>r.hidden),[true,false,true]);
  filter.value = 'done';
  filter.listeners.change();
  assert.equal(count.textContent, 'Eşleşen konu yok.');
  assert.equal(score.querySelector('progress').value,1);
});

test('progress changes only after acknowledgment, even on repeated submit', async () => {
  let finish, calls = 0;
  const {form,score} = topics(() => new Promise(resolve => { finish=resolve; calls++; }));
  const request = form.listeners.submit({preventDefault(){}});
  await form.listeners.submit({preventDefault(){}});
  assert.equal(calls,1);
  assert.equal(score.querySelector('progress').value,1);
  finish({ok:true,json:async()=>({topic_id:2,status:'done'})});
  await request;
  assert.equal(score.querySelector('progress').value,2);
  assert.equal(form.querySelector('select').disabled,false);
});

test('a failed save or mismatched response leaves progress unchanged and permits retry', async () => {
  for (const response of [{ok:false},{ok:true,json:async()=>({topic_id:3,status:'done'})}]) {
    const {form,score,notice} = topics(async()=>response);
    await form.listeners.submit({preventDefault(){}});
    assert.equal(score.querySelector('progress').value,1);
    assert.match(notice.textContent,/doğrulanamadı/);
    assert.equal(form.querySelector('select').disabled,false);
  }
});

test('learning entry distinguishes missing results, complete answers and custom topics', () => {
  const topic = element({value:'23'}), custom = element(), title = element();
  const count = element({value:'30'}), feedback = element();
  const results = [element(),element(),element()];
  const entry = element({
    dataset:{kind:'questions'},
    selectors:{'#topic':topic,'#topic-help':custom,'#custom-topic':title,'#question-count':count,'.answer-feedback':feedback},
    querySelectorAll:()=>results
  });
  load({entry});
  assert.equal(custom.hidden,true);
  assert.equal(title.disabled,true);
  assert.ok(results.every(field=>!field.required));
  topic.value='custom';
  topic.listeners.change();
  assert.equal(title.required,true);
  results[0].value='21';
  results[0].listeners.input();
  assert.ok(results.every(field=>field.required));
  assert.match(feedback.textContent,/21 \/ 30/);
  results[1].value='9';
  results[2].value='0';
  results[2].listeners.input();
  assert.equal(feedback.textContent,'Sayılar uyuşuyor.');
  entry.dataset.kind='video';
  topic.value='';
  topic.listeners.change();
  assert.equal(title.required,false);
});

test('library switches measurement units and retains a book tracked by test', () => {
  const kind = element({value:'book'});
  const unit = element({value:'test', options:['page','test','video'].map(value=>({value}))});
  load({kind,unit});
  assert.equal(unit.value,'test');
  kind.value='videos';
  kind.listeners.change();
  assert.equal(unit.value,'video');
  assert.deepEqual(unit.options.map(option=>option.disabled),[true,true,false]);
  kind.value='book';
  kind.listeners.change();
  assert.equal(unit.value,'page');
  kind.value='tests';
  kind.listeners.change();
  assert.equal(unit.value,'test');
});

test('linking a resource suggests a topic without replacing a student choice', () => {
  const topic = element({options:[{value:'12'},{value:'13'}]});
  const title = element();
  const library = element({selectedOptions:[{dataset:{topic:'12'}}]});
  load({library,topic,title});
  library.listeners.change();
  assert.equal(topic.value,'12');
  library.selectedOptions[0].dataset.topic='13';
  library.listeners.change();
  assert.equal(topic.value,'13');
  topic.value='12';
  topic.listeners.change();
  library.listeners.change();
  assert.equal(topic.value,'12');
  topic.value='';
  title.value='Kendi konum';
  library.listeners.change();
  assert.equal(topic.value,'');
});

test('quick entry retains form values, focuses the next field and synchronizes counts', () => {
  const link = element({dataset:{recentTopic:'42'}});
  const recent = element({querySelectorAll:()=>[link]});
  const buttons = ['10','20'].map(amount=>element({dataset:{amount}}));
  const choices = element({hidden:true,querySelectorAll:()=>buttons});
  const topic = element(), title=element({value:'Serbest'}), custom=element(), count=element();
  const entry = element({
    dataset:{kind:'questions'},querySelectorAll:()=>[],
    selectors:{'#topic':topic,'#topic-help':custom,'#custom-topic':title,'#question-count':count,
      '.answer-feedback':element(),'.recent-topics':recent,'.quick-count':choices}
  });
  load({entry});
  assert.equal(choices.hidden,false);
  let stopped=false;
  link.listeners.click({button:0,preventDefault(){stopped=true;}});
  assert.ok(stopped && count.focused && title.disabled);
  assert.equal(title.value,'Serbest');
  assert.equal(topic.value,'42');
  buttons[1].listeners.click();
  assert.equal(count.value,'20');
  assert.equal(buttons[1].attrs['aria-pressed'],'true');
  count.value='17';
  count.listeners.input();
  assert.ok(buttons.every(b=>b.attrs['aria-pressed']==='false'));
});

test('keyboard escape dismisses the day picker and returns focus to its trigger', () => {
  const trigger=element();
  const picker=element({open:true, selectors:{summary:trigger}});
  const document=element({querySelectorAll:selector=>selector.includes('#day-switch')?[picker]:[]});
  runInNewContext(source,{document,window:element(),Event});
  picker.listeners.keydown({key:'Escape'});
  assert.equal(picker.open,false);
  assert.equal(trigger.focused,true);
});
