const form = document.getElementById('text-tile-form');
const preview = document.getElementById('text-preview');
const status = document.getElementById('text-preview-status');
let timer = null;

async function refresh() {
  if (!form) return;
  const csrf = form.querySelector('[name=_csrf]').value;
  const body = {
    _csrf: csrf,
    section: form.dataset.section,
    headline: document.getElementById('headline').value,
    organization: document.getElementById('organization').value,
    message: document.getElementById('message').value,
    dedication: document.getElementById('dedication').value,
  };
  const combined = [body.headline, body.organization, body.message, body.dedication].join(' ').trim();
  if (combined.length > Number(form.dataset.max || 90)) {
    status.textContent = 'Please shorten the text to fit the character limit.';
    return;
  }
  const res = await fetch('/api/text-preview', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(body),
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
    clearTimeout(timer);
    timer = setTimeout(refresh, 250);
  });
  refresh();
}
