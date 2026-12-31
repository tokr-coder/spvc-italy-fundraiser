const dialog = document.getElementById('sponsor-dialog');
const closeBtn = document.getElementById('sponsor-dialog-close');

function openSponsor(button) {
  if (!dialog) return;
  document.getElementById('sponsor-id').value = button.dataset.id || '';
  document.getElementById('sponsor-display-name').value = button.dataset.displayName || '';
  document.getElementById('sponsor-website-url').value = button.dataset.websiteUrl || '';
  document.getElementById('sponsor-recognition-blurb').value = button.dataset.recognitionBlurb || '';
  document.getElementById('sponsor-is-public').checked = button.dataset.isPublic === '1';
  document.getElementById('sponsor-remove-logo').checked = false;
  document.getElementById('sponsor-logo').value = '';
  const previewWrap = document.getElementById('sponsor-logo-preview-wrap');
  const preview = document.getElementById('sponsor-logo-preview');
  const source = document.getElementById('sponsor-logo-source');
  const logoPath = button.dataset.logoPath || '';
  if (logoPath) {
    preview.src = '/' + logoPath.replace(/^\/+/, '');
    previewWrap.hidden = false;
    source.textContent = button.dataset.logoSource === 'mosaic'
      ? 'This logo comes from the mosaic image already uploaded for this sponsor.'
      : 'Current logo.';
  } else {
    preview.removeAttribute('src');
    previewWrap.hidden = true;
    source.textContent = '';
  }
  const email = button.closest('tr')?.children[2]?.textContent || '';
  document.getElementById('sponsor-email').textContent = email ? 'Private email: ' + email : '';
  dialog.showModal();
  document.getElementById('sponsor-display-name').focus();
}

document.querySelectorAll('[data-edit-sponsor]').forEach((button) => {
  button.addEventListener('click', () => openSponsor(button));
});

if (closeBtn && dialog) {
  closeBtn.addEventListener('click', () => dialog.close());
}
if (dialog) {
  dialog.addEventListener('click', (event) => {
    if (event.target === dialog) dialog.close();
  });
}
