import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { runInNewContext } from 'node:vm';
const script = readFileSync(new URL('../public/assets/js/mistakes.js',import.meta.url),'utf8');

function setup() {
  const field = (value='') => ({value, addEventListener(event,callback) { this[event] = callback; }});
  const source = field(), topic = field('2'), note = field(), reason = field(), custom = field(), own = {};
  source.selectedOptions = [{dataset:{section:'tyt-math'}}];
  topic.dataset = {sections:JSON.stringify({'tyt-math':[2],'tyt-tr':[1]})};
  topic.options = [field(),field('1'),field('2')];
  Object.defineProperty(topic,'selectedOptions',{get() { return topic.options.filter(o=>o.value===topic.value); }});
  const photo = Object.assign(field(),{files:[], validity:{valid:true},
    setCustomValidity(message) { this.validity.valid=!message; },reportValidity(){this.reported=true;}});
  const form = {elements:{source,topic_id:topic,note,reason,custom_topic:custom,photo},querySelector:()=>own};
  runInNewContext(script,{document:{querySelector:()=>form},window:field()});
  return {source,topic,note,reason,custom,own,photo};
}

test('section change clears an incompatible topic and switches to manual entry',()=>{
  const {source,topic,custom,own} = setup();
  assert.equal(custom.disabled,true);
  assert.equal(topic.options[1].disabled,true);
  source.selectedOptions[0].dataset.section='tyt-tr';
  source.change();
  assert.equal(topic.value,'');
  assert.equal(own.hidden,false);
  assert.equal(custom.required,true);
  assert.equal(topic.options[1].disabled,false);
  delete source.selectedOptions[0].dataset.section;
  source.change();
  assert.equal(topic.options[2].disabled,false);
});

test('personal reason needs explanation and a smaller file resets the upload error',()=>{
  const {note,reason,photo} = setup();
  reason.value='other';
  reason.change();
  assert.equal(note.required,true);
  photo.files=[{size:6*1024*1024+1}];
  photo.change();
  assert.equal(photo.reported,true);
  photo.files=[{size:1024}];
  photo.change();
  assert.equal(photo.validity.valid,true);
});
