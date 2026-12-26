const slider = document.querySelector('#sample-correct');
const report = document.querySelector('#sample-report');
const stage = document.querySelector('.book-stage');
const motion = window.matchMedia('(prefers-reduced-motion: no-preference)');
const dial = document.querySelector('#practice-dial');
let weekly = false;
let book;
const toggle = document.querySelector('#book-toggle');
const moduleUrl = document.querySelector('[data-mascot]')?.dataset.mascot;
function closeBook() {
  book?.dispose();
  book = undefined;
  toggle.textContent = '3B defterde aç';
}

function update() {
  const correct = slider.valueAsNumber;
  const accuracy = Math.round(100 * correct / 27);
  document.querySelector('#correct-amount').textContent = String(correct);
  slider.setAttribute('aria-valuetext', correct + ' doğru');
  document.querySelector('#accuracy').textContent = '%' + accuracy;
  document.querySelector('#right-part').style.width = (correct / 30 * 100) + '%';
  document.querySelector('#wrong-part').style.width = ((27 - correct) / 30 * 100) + '%';
  document.querySelector('#sample-heading').textContent = weekly ? 'Örnek hafta' : 'Bugünün günlüğü';
  document.querySelector('#sample-subject').textContent = weekly ? 'Haftalık toplam' : 'TYT Matematik';
  document.querySelector('#sample-topic-label').textContent = weekly ? 'Tüm konular' : 'Problemler';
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
    closeBook();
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

// Reuse the already cached Three.js module. A second canvas is only created on request.
function syncBook() {
  toggle.hidden = !moduleUrl || !motion.matches || navigator.connection?.saveData || !window.WebGL2RenderingContext;
  if (toggle.hidden) closeBook();
}
toggle.addEventListener('click', async () => {
  if (book) return closeBook();
  toggle.disabled = true;
  try {
    const { createAgenda } = await import(moduleUrl);
    if (toggle.hidden) return;
    book = createAgenda(stage);
    toggle.textContent = 'Tabloya dön';
    update();
  } catch {
    closeBook();
    toggle.hidden = true;
  } finally {
    toggle.disabled = false;
  }
});
motion.addEventListener('change', syncBook);
syncBook();
