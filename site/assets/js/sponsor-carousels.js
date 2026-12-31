document.querySelectorAll('[data-sponsor-carousel]').forEach((carousel) => {
  let tapTimer = 0;
  const TAP_PAUSE_MS = 4000;

  const pause = () => carousel.classList.add('is-paused');
  const resume = () => carousel.classList.remove('is-paused');

  carousel.addEventListener('pointerenter', (event) => {
    if (event.pointerType === 'mouse') {
      pause();
    }
  });

  carousel.addEventListener('pointerleave', (event) => {
    if (event.pointerType === 'mouse') {
      window.clearTimeout(tapTimer);
      resume();
    }
  });

  carousel.addEventListener('pointerup', (event) => {
    if (event.pointerType === 'mouse') {
      return;
    }
    pause();
    window.clearTimeout(tapTimer);
    tapTimer = window.setTimeout(resume, TAP_PAUSE_MS);
  });
});
