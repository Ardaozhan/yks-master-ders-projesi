const form = document.querySelector('.mistake-entry');
if (form) {
  const {source, topic_id:topic, note, reason, custom_topic:custom, photo} = form.elements;
  const sections = JSON.parse(topic.dataset.sections);
  const own = form.querySelector('#own-topic');
  function refresh() {
    const code = source?.selectedOptions[0]?.dataset.section;
    const allowed = sections[code];
    for (const option of topic.options) {
      option.disabled = Boolean(option.value && allowed && !allowed.includes(Number(option.value)));
    }
    if (topic.selectedOptions[0]?.disabled) topic.value = '';
    own.hidden = Boolean(topic.value);
    custom.disabled = own.hidden;
    custom.required = !own.hidden;
    note.required = reason.value === 'other';
  }
  source?.addEventListener('change', refresh);
  topic.addEventListener('change', refresh);
  reason.addEventListener('change', refresh);
  window.addEventListener('pageshow', refresh);
  refresh();
  photo.addEventListener('change', () => {
    const file = photo.files[0];
    photo.setCustomValidity(file && file.size > 6 * 1024 * 1024 ? 'En fazla 6 MB boyutunda bir görsel seç.' : '');
    if (!photo.validity.valid) photo.reportValidity();
  });
}
