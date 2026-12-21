const el = document.getElementById('pay-status');
if (el && el.dataset.ref) {
  const tick = async () => {
    const res = await fetch('/api/payment/' + encodeURIComponent(el.dataset.ref));
    const data = await res.json();
    el.textContent = 'Current status: ' + data.status + '.';
    if (data.status === 'pending') setTimeout(tick, 2500);
  };
  tick();
}
