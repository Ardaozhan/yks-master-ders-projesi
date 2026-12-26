// The pose depends only on focus and the visibility toggle, never the field's contents.
export function guarded(control, active) {
  return control.contains(active) || control.querySelector('.password-toggle')?.getAttribute('aria-pressed') === 'true';
}

export function advancePose(current, covered, milliseconds) {
  const step = Math.max(0, milliseconds) / 360;
  return covered ? Math.min(1, current + step) : Math.max(0, current - step);
}

export function wingPath(side, progress) {
  const t = progress * progress * (3 - 2 * progress);
  const reach = Math.sin(Math.PI * progress);
  return [
    [side * .89, 1.77, .02],
    [side * (1.42 + reach * .21), 1.56 + .36 * t, .42 + .6 * t + .25 * reach],
    [side * (1.46 - .27 * t + .29 * reach), 1.17 + 1.14 * t, .68 + .86 * t + .62 * reach],
    [side * (1.36 - .59 * t), .91 + 1.92 * t, .85 + .94 * t + .58 * reach],
    [side * (1.06 - .72 * t), .76 + 2.57 * t, .95 + .64 * t + .58 * reach],
  ];
}
