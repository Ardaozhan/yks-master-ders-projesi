const slider = document.querySelector('#sample-correct');
const report = document.querySelector('#sample-report');
const stage = document.querySelector('.book-stage');
const motion = window.matchMedia('(prefers-reduced-motion: no-preference)');
const dial = document.querySelector('#practice-dial');
let weekly = false;
let book;

function update() {
  const correct = slider.valueAsNumber;
  const accuracy = Math.round(100 * correct / 27);
  document.querySelector('#correct-amount').textContent = String(correct);
  slider.setAttribute('aria-valuetext', correct + ' doğru');
  document.querySelector('#sample-heading').textContent = weekly ? 'Örnek hafta' : 'Bugünün günlüğü';
  document.querySelector('#sample-math').textContent = weekly ? '110 soru' : '30 soru';
  document.querySelector('#sample-video').textContent = weekly ? '5' : '1';
  document.querySelector('#sample-topic').textContent = weekly ? '7' : '2';
  document.querySelector('#sample-result').textContent = weekly
    ? 'Önceki 80 soruyla birlikte 110 soru, 5 video ve 7 konu çalışması. Sonuç girilen 30 soruda ' + correct + ' doğru.'
    : correct + ' doğru · ' + (27 - correct) + ' yanlış · 3 boş. İşaretlenenlerde doğruluk %' + accuracy + '.';
  report.textContent = weekly ? 'Günlüğe dön' : 'Haftalık özeti gör';
  stage.querySelector('.day-sheet').classList.toggle('transferred', weekly);
  try {
    book?.show(correct, weekly);
  } catch {
    book?.dispose();
    book = undefined;
  }
}

dial.hidden = false;
slider.addEventListener('input', () => {
  weekly = false;
  update();
});
report.addEventListener('click', () => {
  weekly = !weekly;
  update();
});
update();

async function mount() {
  if (!motion.matches || navigator.connection?.saveData || !window.WebGL2RenderingContext) return;
  try {
    const { createAgenda } = await import('./agenda.min.js');
    if (!motion.matches || !visible || book) return;
    book = createAgenda(stage);
    update();
  } catch {
    stage.classList.remove('has-book');
  }
}
let visible = false;
if ('IntersectionObserver' in window) {
  const watch = new IntersectionObserver(entries => {
    visible = entries[0].isIntersecting;
    if (visible && !book) mount();
  }, { rootMargin: '160px' });
  watch.observe(stage);
}
motion.addEventListener('change', () => {
  if (!motion.matches) {
    book?.dispose();
    book = undefined;
  } else if (visible) mount();
});
