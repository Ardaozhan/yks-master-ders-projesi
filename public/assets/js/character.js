// A failed WebGL download must never block sign-in or daily entries.
const canvas = document.querySelector('[data-mascot]');
async function loadMascot() {
  const skip = () => {
    canvas.closest('.hero, .cover, .login-layout')?.classList.add('no-mascot');
    canvas.remove();
  };
  if (navigator.connection?.saveData || !window.WebGL2RenderingContext) return skip();
  try {
    const { createMascot } = await import(canvas.dataset.mascot);
    createMascot(canvas);
  } catch {
    skip();
  }
}
if (canvas) loadMascot();
