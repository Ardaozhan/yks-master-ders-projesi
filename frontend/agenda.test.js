import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';
import { runInNewContext } from 'node:vm';
import { PlaneGeometry } from 'three';
import { fold } from './agenda.js';

test('turning paper stays bound, keeps its length and lands on the other side', () => {
  const sheet = new PlaneGeometry(2.08, 2.98, 44, 1);
  const near = (actual, expected) => assert.ok(Math.abs(actual-expected) < 1e-6);
  for (let i = 0; i <= 40; i++) {
    fold(sheet, i / 40);
    const p = sheet.attributes.position;
    near(p.getX(0), 0);
    near(p.getZ(0), .022);
    for (let j = 1; j <= 44; j++) {
      near(p.getX(j), p.getX(j+45));
      near(p.getZ(j), p.getZ(j+45));
      near(p.getY(j)-p.getY(j+45), 2.98);
      near(Math.hypot(p.getX(j)-p.getX(j-1), p.getZ(j)-p.getZ(j-1)), 2.08/44);
      assert.ok(p.getZ(j) > 0);
    }
    if (i === 20) assert.ok(p.getZ(44) > 1.9);
    if (i === 0 || i === 40) near(p.getX(44), i ? -2.08 : 2.08);
    assert.ok(sheet.attributes.normal.array.every(Number.isFinite));
  }
});

const source = readFileSync(new URL('../public/assets/js/landing.js', import.meta.url), 'utf8');
function demo(options) {
  const elements = new Map();
  function querySelector(key) {
    if (!elements.has(key)) elements.set(key, {
      value: '21', hidden: true, style: {}, dataset: {mascot: '/assets/js/mascot.min.js'},
      get valueAsNumber() { return Number(this.value); },
      querySelector,
      setAttribute(key, value) { this[key] = value; },
      addEventListener(key, callback) { this[key] = callback; },
      classList: { toggle(key, value) { this[key] = value; } }
    });
    return elements.get(key);
  }
  const motion = { matches: !options.reduced, addEventListener() {} };
  class IntersectionObserver {
    constructor(callback) { this.callback = callback; }
    observe() { this.callback([{isIntersecting:true}]); }
  }
  runInNewContext(source, {
    document: { querySelector }, IntersectionObserver,
    window: { matchMedia: () => motion, IntersectionObserver, WebGL2RenderingContext: options.webgl },
    navigator: { connection: { saveData: options.saveData } }
  });
  return querySelector;
}

for (const [mode, opts] of Object.entries({
  'no WebGL': {}, 'reduced motion': {reduced:true,webgl:true}, 'data saver': {saveData:true,webgl:true}
})) {
  test('interactive example without 3D rendering, ' + mode, () => {
    const get = demo(opts);
    const correct = get('#sample-correct');
    const button = get('#sample-report');
    assert.equal(get('#practice-dial').hidden, false);
    assert.equal(get('#book-toggle').hidden, true);
    for (let n = 0; n <= 27; n++) {
      correct.value = String(n);
      correct.input();
      assert.equal(correct['aria-valuetext'], n + ' doğru');
      assert.equal(get('#accuracy').textContent, '%' + Math.round(n*100/27));
      const covered = parseFloat(get('#right-part').style.width) + parseFloat(get('#wrong-part').style.width);
      assert.ok(Math.abs(covered - 90) < 1e-6);
      assert.equal(get('#sample-result').textContent,
        n + ' doğru · ' + (27-n) + ' yanlış · 3 boş. İşaretlenenlerde doğruluk %' + Math.round(n*100/27) + '.');
      assert.equal(get('#sample-math').textContent, '30 soru');
      button.click();
      assert.equal(get('#sample-math').textContent, '110 soru');
      assert.equal(get('#sample-video').textContent, '5');
      assert.equal(get('#sample-topic').textContent, '7');
      button.click();
      assert.equal(correct.valueAsNumber, n);
      assert.equal(get('#sample-math').textContent, '30 soru');
    }
  });
}
