import test from 'node:test';
import assert from 'node:assert/strict';
import { guarded, advancePose, wingPath } from './privacy.js';

test('the password stays guarded during toggle focus or while shown', () => {
  let shown = false;
  const control = {
    contains: el => ['field','toggle'].includes(el),
    querySelector: () => ({getAttribute: () => String(shown)}),
  };
  assert.equal(guarded(control, 'email'), false);
  assert.equal(guarded(control, 'field'), true);
  assert.equal(guarded(control, 'toggle'), true);
  shown = true;
  assert.equal(guarded(control, 'submit'), true);
});

test('wings can reverse in midair and settle on the exact endpoints', () => {
  const mid = advancePose(0, true, 180);
  assert.equal(mid, .5);
  assert.ok(advancePose(mid, false, 60) < mid);
  assert.equal(advancePose(mid, true, 500), 1);
  assert.equal(advancePose(mid, false, 500), 0);
});

test('wing tips rise together, reach forward and return to their own sides', () => {
  for (let tick = 0; tick <= 10; tick++) {
    const t = tick / 10;
    const left = wingPath(-1, t);
    const right = wingPath(1, t);
    assert.deepEqual(left, right.map(([x,y,z]) => [-x,y,z]));
    assert.deepEqual(right[0], wingPath(1, 0)[0]);
  }
  const [,y,z] = wingPath(1,1)[3];
  assert.ok(y > 2.7 && z > 1.55);
});
