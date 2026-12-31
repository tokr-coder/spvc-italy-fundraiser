document.querySelectorAll('[data-sponsor-carousel]').forEach((carousel) => {
  const button = carousel.querySelector('[data-carousel-pause]');
  if (!button) {
    return;
  }
  button.addEventListener('click', () => {
    const paused = carousel.classList.toggle('is-paused');
    button.setAttribute('aria-pressed', paused ? 'true' : 'false');
    button.textContent = paused ? 'Play' : 'Pause';
  });
});
