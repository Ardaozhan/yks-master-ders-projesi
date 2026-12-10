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
      if (!subject.value) {
        topic._optionsRequestId = (topic._optionsRequestId || 0) + 1;
        topic.disabled = false;
        return topic.replaceChildren(new Option('Önce ders seçin', ''));
      }
      const selected = subject.value;
      await this.options(topic, `/api/konular?ders=${encodeURIComponent(selected)}`, subject.dataset.historyTopics ? 'Tüm konular' : 'Konu seçin');
      if (subject.value !== selected) return;
      if (subject.dataset.historyTopics && topic.options[0].textContent !== 'Yüklenemedi, tekrar deneyin.') {
        const topics = JSON.parse(subject.dataset.historyTopics).filter(item => String(item.subject_id) === selected);
        topic.replaceChildren(new Option('Tüm konular', ''));
        topics.forEach(item => topic.add(new Option(item.name + (Number(item.is_active) ? '' : ' (pasif)'), item.id)));
      }
    });
  },
  async status(form, card) {
    const message = card.querySelector('[data-message]');
    const payload = Object.fromEntries(new FormData(form));
    try {
      const plan = await this.request(`/api/plans/${card.dataset.planId}/status`, {
        method: 'PATCH', body: JSON.stringify(payload),
      });
      const badge = card.querySelector('[data-badge]');
      badge.className = `badge badge-${plan.status}`;
      badge.textContent = { planned: 'Planlandı', in_progress: 'Devam ediyor', completed: 'Tamamlandı' }[plan.status];
      const minutes = plan.actual_minutes;
      if (plan.status === 'planned') {
        form.elements.actual_minutes.value = '';
        form.elements.note.value = '';
      }
      card.querySelector('[data-actual]').textContent = minutes === null ? '—' :
        [Math.floor(minutes / 60) ? `${Math.floor(minutes / 60)} sa` : '', minutes % 60 ? `${minutes % 60} dk` : '']
          .filter(Boolean).join(' ');
      message.textContent = 'Çalışma durumu güncellendi.';
      card.classList.remove('state-changed');
      void card.offsetWidth;
      card.classList.add('state-changed');
      await this.refreshStats();
    } catch (error) {
      Object.entries(error.errors || {}).forEach(([name, text]) => {
        if (form.elements[name]) this.error(form.elements[name], text);
      });
      message.textContent = error.errors ? 'Alanları kontrol edin.' : this.message;
    }
  },
  async refreshStats() {
    const strip = document.querySelector('[data-daily-stats]');
    if (!strip) return;
    try {
      const plans = await this.request(`/api/plans?tarih=${encodeURIComponent(strip.dataset.date)}`);
      const totals = plans.reduce((sum, plan) => ({
        plans: sum.plans + 1, completed: sum.completed + (plan.status === 'completed' ? 1 : 0),
        target: sum.target + Number(plan.target_minutes), actual: sum.actual + Number(plan.actual_minutes || 0),
      }), { plans: 0, completed: 0, target: 0, actual: 0 });
      const duration = minutes => minutes ? [Math.floor(minutes / 60) ? `${Math.floor(minutes / 60)} sa` : '',
        minutes % 60 ? `${minutes % 60} dk` : ''].filter(Boolean).join(' ') : '0 dk';
      Object.entries(totals).forEach(([key, value]) => {
        strip.querySelector(`[data-stat="${key}"]`).textContent = ['target', 'actual'].includes(key) ? duration(value) : value;
      });
    } catch {
      strip.setAttribute('aria-label', 'Günlük özet güncellenemedi; sayfayı yenileyin');
    }
  },
  init() {
    const menu = document.querySelector('.menu-toggle');
    const nav = document.getElementById('main-menu');
    const motion = window.matchMedia('(prefers-reduced-motion: no-preference)');
    if (motion.matches) {
      document.documentElement.classList.add('motion-ready');
      document.querySelectorAll('.stats strong').forEach(element => {
        const finalText = element.textContent;
        const numbers = [...finalText.matchAll(/\d+/g)].map(match => Number(match[0]));
        if (!numbers.length || !numbers.some(Boolean)) return;
        const start = performance.now();
        const tick = now => {
          const fraction = Math.min((now - start) / 500, 1);
          const eased = 1 - (1 - fraction) ** 3;
          let index = 0;
          element.textContent = finalText.replace(/\d+/g, () => String(Math.round(numbers[index++] * eased)));
          if (fraction < 1) requestAnimationFrame(tick);
          else element.textContent = finalText;
        };
        requestAnimationFrame(tick);
      });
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
      form.noValidate = true;
      form.addEventListener('submit', async event => {
        if (event.defaultPrevented) return;
        if (form.dataset.confirm && !window.confirm(form.dataset.confirm)) { event.preventDefault(); return; }
        if (!this.validate(form)) { event.preventDefault(); return; }
        if (form.hasAttribute('data-auth-form')) {
          const submit = form.querySelector('button[type="submit"]');
          submit.dataset.originalText = submit.textContent;
          submit.textContent = form.dataset.pending;
          submit.disabled = true;
        }
        const card = form.closest('[data-plan-id]');
        if (!card || (!form.hasAttribute('data-status-form') && !form.hasAttribute('data-delete-plan'))) return;
        event.preventDefault();
        if (form.hasAttribute('data-status-form')) return this.status(form, card);
        try {
          await this.request(`/api/plans/${card.dataset.planId}`, { method: 'DELETE' });
          const notice = document.createElement('p');
          notice.setAttribute('aria-live', 'polite');
          notice.textContent = 'Plan silindi.';
          card.replaceWith(notice);
          await this.refreshStats();
        } catch { card.querySelector('[data-message]').textContent = this.message; }
      });
    });
  },
};
App.init();
