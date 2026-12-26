const App = {
  base: document.body.dataset.basePath.replace(/\/$/, ''),
  message: 'İşlem tamamlanamadı, tekrar deneyin.',
  async request(path, options = {}) {
    const response = await fetch(this.base + path, {
      ...options,
      headers: { 'Content-Type': 'application/json',
        'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]').content },
    });
    const body = response.status === 204 ? null : await response.json();
    if (!response.ok) throw body || {};
    return body?.data;
  },
  error(input, message) {
    const id = (input.getAttribute('aria-describedby') || input.closest('fieldset')?.getAttribute('aria-describedby') || '').split(' ')[0];
    const element = (id && document.getElementById(id)) || input.nextElementSibling;
    if (element?.classList.contains('error')) element.textContent = message;
    if (message) input.setAttribute('aria-invalid', 'true'); else input.removeAttribute('aria-invalid');
  },
  validate(form) {
    let valid = true;
    form.querySelectorAll('input, select, textarea').forEach(input => {
      if (!input.name || input.type === 'hidden') return;
      if (input.type === 'radio') {
        const group = form.querySelectorAll(`input[type="radio"][name="${input.name}"]`);
        if (group[0] !== input) return;
        const message = input.required && ![...group].some(option => option.checked) ? 'Bu alan zorunludur.' : '';
        this.error(input, message);
        if (message) valid = false;
        return;
      }
      let message = '';
      if (input.name === 'full_name') input.value = input.value.trim();
      if (input.required && !input.value.trim()) message = 'Bu alan zorunludur.';
      else if (input.type === 'email' && input.validity.typeMismatch) message = 'Geçerli bir e-posta girin.';
      else if (input.name === 'password' && input.minLength === 8 && input.value && input.value.length < 8) {
        message = 'Parola en az 8 karakter olmalıdır.';
      } else if (input.name === 'full_name' && ([...input.value.trim()].length < 2 || [...input.value.trim()].length > 100)) {
        message = 'Ad soyad 2-100 karakter olmalıdır.';
      } else if (input.validity.rangeUnderflow || input.validity.rangeOverflow || input.validity.tooLong) {
        message = 'Geçerli bir değer girin.';
      }
      if (input.name === 'actual_minutes' && form.elements.status?.value === 'completed' && !input.value) {
        message = 'Gerçekleşen süre 1 ile 600 dakika arasında olmalıdır.';
      }
      this.error(input, message);
      if (message) valid = false;
    });
    return valid;
  },
  async options(select, path, prompt) {
    const requestId = (select._optionsRequestId || 0) + 1;
    select._optionsRequestId = requestId;
    select.disabled = true;
    select.replaceChildren(new Option('Yükleniyor…', ''));
    try {
      const data = await this.request(path);
      if (select._optionsRequestId !== requestId) return;
      select.replaceChildren(new Option(prompt, ''));
      data.forEach(item => select.add(new Option(item.name, item.id)));
      select.disabled = false;
    } catch {
      if (select._optionsRequestId !== requestId) return;
      select.replaceChildren(new Option('Yüklenemedi, tekrar deneyin.', ''));
      select.disabled = false;
    }
  },
  selects() {
    const type = document.querySelector('[data-exam-type]');
    const subject = document.querySelector('[data-topic-select]');
    if (!subject) return;
    const topic = document.getElementById(subject.dataset.topicSelect);
    if (!topic) return;
    type?.addEventListener('change', () => {
      topic._optionsRequestId = (topic._optionsRequestId || 0) + 1;
      topic.disabled = false;
      topic.replaceChildren(new Option('Önce ders seçin', ''));
      this.options(subject, `/api/subjects?tur=${encodeURIComponent(type.value)}`, 'Ders seçin');
    });
    subject.addEventListener('change', async () => {
      if (subject.dataset.historyTopics) {
        const rows = JSON.parse(subject.dataset.historyTopics);
        topic.replaceChildren(new Option('Tüm konular', ''));
        for (const item of rows) {
          if (String(item.subject_id) === subject.value) {
            topic.add(new Option(item.name + (Number(item.is_active) ? '' : ' (pasif)'), item.id));
          }
        }
        return;
      }
      if (!subject.value) {
        topic._optionsRequestId = (topic._optionsRequestId || 0) + 1;
        topic.disabled = false;
        return topic.replaceChildren(new Option('Önce ders seçin', ''));
      }
      await this.options(topic, `/api/konular?ders=${encodeURIComponent(subject.value)}`, 'Konu seçin');
    });
  },
  init() {
    const menu = document.querySelector('.menu-toggle');
    const nav = document.getElementById('main-menu');
    const motion = window.matchMedia('(prefers-reduced-motion: no-preference)');
    if (motion.matches) {
      document.documentElement.classList.add('motion-ready');
    }
    if (menu && nav) {
      const indicator = document.createElement('span');
      indicator.className = 'nav-indicator';
      indicator.setAttribute('aria-hidden', 'true');
      nav.append(indicator);
      const active = nav.querySelector('a[aria-current]');
      const moveIndicator = link => {
        if (!link || window.innerWidth <= 768) { indicator.hidden = true; return; }
        indicator.hidden = false;
        indicator.style.width = `${link.offsetWidth}px`;
        indicator.style.transform = `translateX(${link.offsetLeft}px)`;
      };
      nav.addEventListener('pointerover', event => { const link = event.target.closest('a'); if (link) moveIndicator(link); });
      nav.addEventListener('pointerleave', () => moveIndicator(active));
      nav.addEventListener('focusin', event => { const link = event.target.closest('a'); if (link) moveIndicator(link); });
      nav.addEventListener('focusout', () => moveIndicator(active));
      window.addEventListener('resize', () => moveIndicator(active));
      moveIndicator(active);
      menu.hidden = false;
      menu.setAttribute('aria-expanded', 'false');
      nav.classList.add('menu-collapsed');
      const syncMenu = expanded => { nav.inert = window.innerWidth <= 768 && !expanded; };
      syncMenu(false);
      window.addEventListener('resize', () => syncMenu(menu.getAttribute('aria-expanded') === 'true'));
      const closeMenu = () => {
        menu.setAttribute('aria-expanded', 'false');
        nav.classList.add('menu-collapsed');
        syncMenu(false);
      };
      nav.addEventListener('click', event => {
        if (event.target.closest('a')) closeMenu();
      });
      document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && menu.getAttribute('aria-expanded') === 'true') {
          closeMenu();
          menu.focus();
        }
      });
      menu.addEventListener('click', () => {
        const expanded = menu.getAttribute('aria-expanded') === 'true';
        menu.setAttribute('aria-expanded', String(!expanded));
        nav.classList.toggle('menu-collapsed', expanded);
        syncMenu(!expanded);
      });
    }
    this.selects();
    document.querySelectorAll('.password-toggle').forEach(toggle => {
      const input = document.getElementById(toggle.getAttribute('aria-controls'));
      if (!input) return;
      toggle.hidden = false;
      toggle.addEventListener('click', () => {
        const showing = input.type === 'password';
        input.type = showing ? 'text' : 'password';
        toggle.setAttribute('aria-pressed', String(showing));
        toggle.textContent = showing ? 'Gizle' : 'Göster';
      });
    });
    const passwordHint = document.getElementById('password-hint');
    if (passwordHint) {
      const password = document.getElementById('password');
      const updateHint = () => passwordHint.classList.toggle('is-valid', [...password.value].length >= 8);
      password.addEventListener('input', updateHint);
      updateHint();
    }
    window.addEventListener('pageshow', () => {
      document.querySelectorAll('[data-auth-form] button[type="submit"]').forEach(button => {
        button.disabled = false;
        if (button.dataset.originalText) button.textContent = button.dataset.originalText;
      });
    });
    document.querySelectorAll('form[method="post"]').forEach(form => {
      if (form.closest('.journal')) return;
      form.noValidate = true;
      form.addEventListener('submit', async event => {
        if (event.defaultPrevented) return;
        if (form.dataset.confirm && !window.confirm(form.dataset.confirm)) { event.preventDefault(); return; }
        if (!this.validate(form)) {
          event.preventDefault();
          form.querySelector('[aria-invalid="true"]')?.focus();
          return;
        }
        if (form.hasAttribute('data-auth-form')) {
          const submit = form.querySelector('button[type="submit"]');
          submit.dataset.originalText = submit.textContent;
          submit.textContent = form.dataset.pending;
          submit.disabled = true;
        }
      });
    });
  },
};
App.init();
