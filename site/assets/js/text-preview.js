const form = document.getElementById('text-tile-form');
const preview = document.getElementById('text-preview');
const status = document.getElementById('text-preview-status');
const counter = document.getElementById('message-count');
let timer = null;

function messageValue() {
  return document.getElementById('message').value;
}

function updateCount() {
  if (!counter || !form) return;
  const max = Number(form.dataset.max || 90);
  counter.textContent = `${messageValue().length} / ${max}`;
}

async function refresh() {
  if (!form) return;
  updateCount();
  const csrf = form.querySelector('[name=_csrf]').value;
  const message = messageValue();
  const max = Number(form.dataset.max || 90);
  if (message.trim() === '') {
    status.textContent = 'Type a message to preview the tile.';
    return;
  }
  if (message.length > max) {
    status.textContent = 'Please shorten the text to fit the character limit.';
    return;
  }
  const res = await fetch('/api/text-preview', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ _csrf: csrf, section: form.dataset.section, message }),
  });
  const data = await res.json();
  if (data.preview) {
    preview.src = data.preview;
    status.textContent = 'This is how the tile will appear after approval.';
  } else {
    status.textContent = data.error || 'Preview unavailable.';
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
