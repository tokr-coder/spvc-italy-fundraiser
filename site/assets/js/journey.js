const box = document.querySelector('#journey-donate-box');
const form = box?.querySelector('form');

document.querySelectorAll('.journey-item-btn').forEach((button) => {
  button.addEventListener('click', () => {
    if (!box || !form) {
      return;
    }
    form.querySelector('input[name="blurb"]').value = button.dataset.blurb || '';
    form.querySelector('input[name="aspect"]').value = button.dataset.aspect || '';
    const title = box.querySelector('#journey-donate-title');
    if (title) {
      title.textContent = button.dataset.label || 'Sponsor this item';
    }
    if (typeof box.showModal === 'function') {
      box.showModal();
    } else {
      box.setAttribute('open', '');
    }
    form.querySelector('input[name="custom_amount"]')?.focus();
  });
});

box?.querySelectorAll('.journey-amount-btn').forEach((button) => {
  button.addEventListener('click', () => {
    const amount = form?.querySelector('input[name="custom_amount"]');
    if (!amount) {
      return;
    }
    amount.value = button.dataset.amount || '';
    amount.focus();
  });
});

box?.querySelector('[data-close-donate]')?.addEventListener('click', () => {
  box.close?.();
  box.removeAttribute('open');
});
