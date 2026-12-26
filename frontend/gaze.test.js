import test from 'node:test';
import assert from 'node:assert/strict';
import { gazeTarget, eyelid } from './gaze.js';

test('gaze follows the pointer relative to the face and stays inside the eye area', () => {
  const bounds = {left: 100, top: 10, width: 500, height: 200};
  assert.deepEqual(gazeTarget(300,92,bounds), {x:0,y:0});
  const {x,y} = gazeTarget(10000,-800,bounds);
  assert.ok(x > 0 && x <= 1 && y < 0 && y >= -1);
  assert.deepEqual(gazeTarget(10,25,{width:0}), {x:0,y:0});
});

test('blink closes and opens smoothly even after a dropped frame', () => {
  assert.equal(eyelid(0), 1);
  assert.ok(eyelid(100) > 0 && eyelid(100) < .1);
  assert.ok(eyelid(50) > eyelid(100) && eyelid(150) > eyelid(100));
  assert.equal(eyelid(240), 1);
});
