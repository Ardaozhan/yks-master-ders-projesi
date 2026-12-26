const toggle = document.querySelector('#missing-only');
if (toggle) {
  const label = toggle.textContent;
  const rows = document.querySelectorAll('#roster [data-active]');
  toggle.hidden = false;
  toggle.addEventListener('click', () => {
    const filter = toggle.getAttribute('aria-pressed') !== 'true';
    for (const row of rows) row.hidden = filter;
    toggle.setAttribute('aria-pressed', String(filter));
    toggle.textContent = filter ? 'Tüm öğrenciler' : label;
  });
}
