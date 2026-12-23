const form = document.getElementById('review-form');
if (form) {
  document.addEventListener('keydown', (event) => {
    if (event.metaKey || event.ctrlKey || event.altKey) return;
    const tag = (event.target && event.target.tagName) || '';
    if (tag === 'TEXTAREA' || tag === 'INPUT') return;
    const key = event.key.toLowerCase();
    if (key === 'a') {
      const button = document.getElementById('approve-btn');
      if (button) {
        event.preventDefault();
        button.click();
      }
    }
    if (key === 'r') {
      const button = document.getElementById('reject-btn');
      if (button) {
        event.preventDefault();
        button.click();
      }
    }
  });
}
