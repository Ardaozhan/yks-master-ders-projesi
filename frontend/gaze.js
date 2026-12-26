// Project screen coordinates onto the mascot's face, with limited neck rotation.
export function gazeTarget(px, py, bounds) {
  const {left, top, width, height} = bounds;
  if (!width || !height) return {x: 0, y: 0};
  return {
    x: Math.tanh((px - left - .4 * width) / (.56 * width)),
    y: Math.tanh((py - top - .41 * height) / (.72 * height)),
  };
}

export function eyelid(milliseconds) {
  if (milliseconds <= 0 || milliseconds >= 200) return 1;
  return 1 - .92 * Math.sin(Math.PI * milliseconds / 200) ** 2;
}
