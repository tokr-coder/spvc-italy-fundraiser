const form = document.getElementById('text-tile-form');
const preview = document.getElementById('text-preview');
const placeholder = document.getElementById('text-preview-placeholder');
const status = document.getElementById('text-preview-status');
const counter = document.getElementById('message-count');
let timer = null;
let previewToken = 0;

function messageValue() {
  return document.getElementById('message').value;
}

function updateCount() {
  if (!counter || !form) return;
  const max = Number(form.dataset.max || 90);
  counter.textContent = `${messageValue().length} / ${max}`;
}

function showPlaceholder(message) {
  if (preview) {
    preview.hidden = true;
    preview.removeAttribute('src');
  }
  if (placeholder) {
    placeholder.hidden = false;
    placeholder.textContent = message;
  }
  if (status) status.textContent = message;
}

async function refresh() {
  if (!form) return;
  updateCount();
  const csrf = form.querySelector('[name=_csrf]').value;
  const message = messageValue();
  const max = Number(form.dataset.max || 90);
  if (message.trim() === '') {
    showPlaceholder('Type a message to preview the tile.');
    return;
  }
  if (message.length > max) {
    showPlaceholder('Please shorten the text to fit the character limit.');
    return;
  }
  const token = ++previewToken;
  if (status) status.textContent = 'Updating the preview…';
  try {
    const res = await fetch('/api/text-preview', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ _csrf: csrf, section: form.dataset.section, message }),
    });
    const data = await res.json();
    if (token !== previewToken) return;
    if (data.preview && preview) {
      preview.src = data.preview;
      preview.hidden = false;
      if (placeholder) placeholder.hidden = true;
      if (status) status.textContent = 'This is how the tile will appear after approval.';
    } else {
      showPlaceholder(data.error || 'Preview unavailable.');
    }
  } catch (error) {
    if (token !== previewToken) return;
    showPlaceholder('Preview unavailable.');
  }
}

if (form) {
  form.addEventListener('input', () => {
    updateCount();
    clearTimeout(timer);
    timer = setTimeout(refresh, 250);
  });
  refresh();
}
