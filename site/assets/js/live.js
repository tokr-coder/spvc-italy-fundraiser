const root = document.getElementById('live-root');
const stage = document.querySelector('.live-stage');
const flag = document.getElementById('live-flag');
const grid = document.getElementById('live-mosaic');
const spotlight = document.getElementById('live-spotlight');
const spotlightImage = document.getElementById('live-spotlight-image');
const spotlightName = document.getElementById('live-spotlight-name');
const breaking = document.getElementById('live-breaking');
const breakingTitle = document.getElementById('live-breaking-title');
const idleLayer = document.getElementById('live-idle');
const idleMessage = document.getElementById('live-idle-message');
const thermoFill = document.getElementById('live-thermo-fill');
const thermoBar = document.getElementById('live-thermo-bar');
const thermoRaised = document.getElementById('live-thermo-raised');
const thermoGoal = document.getElementById('live-thermo-goal');
const thermoRemaining = document.getElementById('live-thermo-remaining');
const joinSlot = document.getElementById('live-join-slot');
const joinCard = document.getElementById('live-join');
let current = window.LIVE_STATE || { tiles: [], rows: 18, cols: 30 };
let primed = false;
const revealed = new Set();
const queued = new Set();
const announceQueue = [];
let announcing = false;
let idleTimer = 0;
let lingerTimer = 0;
let idleVisible = false;
let idleJoinOrigin = null;
let idleDismissing = null;

const HOLD_MS = 3200;
const FLY_MS = 850;
const IDLE_MOTION_MS = 650;
const BREAKING_HOLD_MS = 2200;
const BREAKING_TITLES = [
  'A NEW TILE\nHAS ARRIVED',
  'NEW\nSUPPORTER!',
  'ANOTHER TILE\nFOR ITALY!',
  'GRAZIE!',
];

function money(cents) {
  return '$' + (cents / 100).toFixed(2) + ' CAD';
}

function prefersReducedMotion() {
  return window.matchMedia('(prefers-reduced-motion: reduce)').matches;
}

function wait(ms) {
  return new Promise((resolve) => setTimeout(resolve, ms));
}

function tileSrc(tile, version) {
  return tile.src + '?v=' + encodeURIComponent(version || '');
}

function sponsorLabel(tile) {
  const name = String(tile?.name || '').trim();
  return name || 'A supporter';
}

function idleWaitMs() {
  return Math.max(0, Number(current.idle_seconds ?? 60)) * 1000;
}

function idleLingerMs() {
  return Math.max(0, Number(current.idle_linger_seconds ?? 20)) * 1000;
}

function idleCopy() {
  const message = String(current.idle_message || '').trim();
  return message || 'Buy a Tile';
}

function cellFor(tile) {
  return grid.querySelector(`.live-cell[data-row="${tile.row}"][data-col="${tile.col}"]`);
}

function hashCell(row, col) {
  return ((row * 73856093) ^ (col * 19349663)) >>> 0;
}

function decorateCell(cell, row, col) {
  const hash = hashCell(row, col);
  const radii = ['1px 2px 1px 3px', '2px 1px 3px 1px', '1px 3px 2px 1px', '3px 1px 1px 2px'];
  cell.dataset.shade = String(hash % 6);
  cell.style.setProperty('--radius', radii[(hash >> 6) % radii.length]);
}

function applyLiveSettings(state) {
  if (!state) return;
  current.idle_seconds = state.idle_seconds;
  current.idle_message = state.idle_message;
  current.idle_linger_seconds = state.idle_linger_seconds;
  current.raised_cents = state.raised_cents;
  current.goal_cents = state.goal_cents;
  current.remaining_cents = state.remaining_cents;
  current.goal_reached = state.goal_reached;
  if (idleVisible) {
    if (idleMessage) idleMessage.textContent = idleCopy();
    updateThermometer();
    placeIdleJoin();
  }
}

function thermometerPercent() {
  const goal = Math.max(0, Number(current.goal_cents || 0));
  const raised = Math.max(0, Number(current.raised_cents || 0));
  if (goal <= 0) return raised > 0 ? 100 : 0;
  return Math.max(0, Math.min(100, (raised / goal) * 100));
}

function updateThermometer() {
  const raised = Math.max(0, Number(current.raised_cents || 0));
  const goal = Math.max(0, Number(current.goal_cents || 0));
  const remaining = Math.max(0, goal - raised);
  const reached = goal > 0 && raised >= goal;
  const percent = thermometerPercent();
  if (thermoFill) thermoFill.style.height = percent.toFixed(1) + '%';
  if (thermoBar) thermoBar.setAttribute('aria-valuenow', String(Math.round(percent)));
  if (thermoRaised) thermoRaised.textContent = money(raised);
  if (thermoGoal) thermoGoal.textContent = 'of ' + money(goal) + ' goal';
  if (thermoRemaining) {
    thermoRemaining.textContent = reached ? 'Goal reached' : money(remaining);
  }
  const remainingKicker = document.querySelector('.live-thermo-kicker-remaining');
  if (remainingKicker) remainingKicker.hidden = reached;
}

function render(state) {
  applyLiveSettings(state);
  grid.style.gridTemplateColumns = `repeat(${state.cols}, 1fr)`;
  grid.style.setProperty('--cols', String(state.cols));
  grid.style.setProperty('--rows', String(state.rows));
  if (flag) {
    flag.style.setProperty('--cols', String(state.cols));
    flag.style.setProperty('--rows', String(state.rows));
  }
  const map = new Map(state.tiles.map((tile) => [`${tile.row}-${tile.col}`, tile]));
  const incoming = [];
  const frag = document.createDocumentFragment();
  for (let r = 0; r < state.rows; r++) {
    for (let c = 0; c < state.cols; c++) {
      const cell = document.createElement('div');
      const tile = map.get(`${r}-${c}`);
      const third = state.cols / 3;
      const section = c < third ? 'green' : c < third * 2 ? 'white' : 'red';
      cell.className = 'live-cell ' + section;
      cell.dataset.row = String(r);
      cell.dataset.col = String(c);
      decorateCell(cell, r, c);
      if (tile) {
        cell.dataset.tileId = String(tile.id);
        if (!primed) {
          revealed.add(tile.id);
        } else if (!revealed.has(tile.id) && !queued.has(tile.id)) {
          incoming.push(tile);
          queued.add(tile.id);
        }
        if (revealed.has(tile.id)) {
          const img = document.createElement('img');
          img.src = tileSrc(tile, state.version);
          img.alt = '';
          if (!primed) img.style.animation = 'place .7s ease';
          cell.appendChild(img);
        }
      }
      frag.appendChild(cell);
    }
  }
  grid.replaceChildren(frag);
  primed = true;
  incoming.forEach((tile) => announceQueue.push(tile));
  if (incoming.length) {
    dismissIdle();
  }
  pumpAnnouncements();
}

function hideSpotlight() {
  if (!spotlight) return;
  spotlight.hidden = true;
  spotlight.classList.remove('is-visible', 'is-leaving', 'is-pulse');
}

function hideBreaking() {
  if (!breaking) return;
  breaking.hidden = true;
  breaking.classList.remove('is-visible', 'is-zoomed', 'is-cycle', 'is-leaving');
}

function setStageDimmed(on) {
  if (stage) stage.classList.toggle('is-dimmed', Boolean(on));
  if (root) root.classList.toggle('is-announcing', Boolean(on));
}

function fitBreakingTitle() {
  if (!breakingTitle) return;
  const previousTransform = breakingTitle.style.transform;
  breakingTitle.style.transform = 'none';
  const maxW = window.innerWidth * 0.94;
  const maxH = window.innerHeight * 0.84;
  let low = 36;
  let high = Math.max(low, Math.floor(Math.min(window.innerWidth * 0.5, window.innerHeight) * 1.4));
  while (low < high) {
    const mid = Math.ceil((low + high) / 2);
    breakingTitle.style.fontSize = mid + 'px';
    const fits = breakingTitle.offsetWidth <= maxW + 1 && breakingTitle.offsetHeight <= maxH + 1;
    if (fits) low = mid;
    else high = mid - 1;
  }
  breakingTitle.style.fontSize = low + 'px';
  breakingTitle.style.transform = previousTransform;
}

function showBreakingTitle(text) {
  if (!breakingTitle) return;
  breakingTitle.textContent = text;
  fitBreakingTitle();
}

function pickBreakingTitle() {
  return BREAKING_TITLES[Math.floor(Math.random() * BREAKING_TITLES.length)];
}

function showSpotlight(tile) {
  dismissIdle();
  if (!spotlight || !spotlightImage || !spotlightName) return;
  spotlightImage.src = tileSrc(tile, current.version);
  spotlightImage.alt = 'New mosaic tile from ' + sponsorLabel(tile);
  spotlightName.textContent = sponsorLabel(tile);
  spotlight.hidden = false;
  spotlight.classList.remove('is-leaving', 'is-pulse');
  spotlight.classList.add('is-visible');
}

async function playBreakingNews() {
  await dismissIdle();
  setStageDimmed(true);
  if (!breaking || !breakingTitle || prefersReducedMotion()) {
    return;
  }
  breaking.hidden = false;
  breaking.classList.remove('is-leaving', 'is-cycle', 'is-zoomed');
  showBreakingTitle(pickBreakingTitle());
  breaking.classList.add('is-visible');
  await wait(40);
  breaking.classList.add('is-zoomed');
  await wait(BREAKING_HOLD_MS);
  breaking.classList.remove('is-zoomed', 'is-cycle');
  breaking.classList.add('is-leaving');
  await wait(420);
  hideBreaking();
}

function flyTileIntoPlace(tile) {
  const cell = cellFor(tile);
  if (!cell || !spotlightImage || prefersReducedMotion()) {
    return Promise.resolve();
  }
  const from = spotlightImage.getBoundingClientRect();
  const to = cell.getBoundingClientRect();
  if (!from.width || !to.width) {
    return Promise.resolve();
  }
  const flyer = document.createElement('img');
  flyer.className = 'live-flyer';
  flyer.src = spotlightImage.src;
  flyer.alt = '';
  flyer.style.left = from.left + 'px';
  flyer.style.top = from.top + 'px';
  flyer.style.width = from.width + 'px';
  flyer.style.height = from.height + 'px';
  document.body.appendChild(flyer);
  spotlight.classList.add('is-leaving');
  const dx = to.left - from.left;
  const dy = to.top - from.top;
  const sx = to.width / from.width;
  const sy = to.height / from.height;
  const animation = flyer.animate(
    [
      { transform: 'translate(0, 0) scale(1)', opacity: 1 },
      { transform: `translate(${dx}px, ${dy}px) scale(${sx}, ${sy})`, opacity: 1 },
    ],
    { duration: FLY_MS, easing: 'cubic-bezier(.2,.8,.2,1)', fill: 'forwards' }
  );
  return animation.finished.catch(() => {}).then(() => flyer.remove());
}

function clearTargetGlow() {
  grid.querySelectorAll('.live-cell.is-target').forEach((cell) => cell.classList.remove('is-target'));
}

async function announceTile(tile) {
  const stillPresent = (current.tiles || []).some((item) => item.id === tile.id);
  if (!stillPresent) {
    queued.delete(tile.id);
    return;
  }
  await playBreakingNews();
  showSpotlight(tile);
  if (!prefersReducedMotion() && spotlight) {
    spotlight.classList.add('is-pulse');
  }
  await wait(prefersReducedMotion() ? 1200 : HOLD_MS);
  if (spotlight) spotlight.classList.remove('is-pulse');
  const cell = cellFor(tile);
  if (cell && !prefersReducedMotion()) {
    cell.classList.add('is-target');
    await wait(780);
  }
  await flyTileIntoPlace(tile);
  revealed.add(tile.id);
  queued.delete(tile.id);
  hideSpotlight();
  hideBreaking();
  setStageDimmed(false);
  clearTargetGlow();
  render(current);
}

async function pumpAnnouncements() {
  if (announcing) return;
  announcing = true;
  while (announceQueue.length) {
    const tile = announceQueue.shift();
    await announceTile(tile);
  }
  announcing = false;
  setStageDimmed(false);
  hideBreaking();
  scheduleIdle();
}

function clearIdleTimer() {
  if (idleTimer) {
    clearTimeout(idleTimer);
    idleTimer = 0;
  }
}

function clearLingerTimer() {
  if (lingerTimer) {
    clearTimeout(lingerTimer);
    lingerTimer = 0;
  }
}

function resetJoinCard() {
  if (!joinCard || !joinSlot) return;
  idleJoinOrigin = null;
  joinCard.classList.remove('is-idle');
  joinCard.style.left = '';
  joinCard.style.top = '';
  joinCard.style.width = '';
  joinCard.style.transform = '';
  joinSlot.style.width = '';
  joinSlot.style.height = '';
}

function hideIdleNow() {
  idleVisible = false;
  if (root) root.classList.remove('is-idle');
  if (idleLayer) {
    idleLayer.hidden = true;
    idleLayer.classList.remove('is-visible', 'is-leaving');
    idleLayer.style.paddingTop = '';
  }
  resetJoinCard();
}

function idleContentBottom() {
  const thermo = document.getElementById('live-thermo');
  const messageBottom = idleMessage ? idleMessage.getBoundingClientRect().bottom : 0;
  const thermoBottom = thermo ? thermo.getBoundingClientRect().bottom : 0;
  return Math.max(messageBottom, thermoBottom);
}

function idleStageBox() {
  if (stage) return stage.getBoundingClientRect();
  return { left: 0, top: 0, width: window.innerWidth, height: window.innerHeight };
}

function placeIdleJoin() {
  if (!idleVisible || !idleJoinOrigin || !joinCard || !idleLayer || !idleMessage) return;
  const gap = 18;
  const margin = 16;
  const box = idleStageBox();
  idleLayer.style.paddingTop = '';
  const messageTop = idleMessage.getBoundingClientRect().top;
  const contentHeight = Math.max(0, idleContentBottom() - messageTop);
  const availableWidth = box.width - margin * 2;
  const preferred = Math.min(2.6, Math.max(2.0, (window.innerHeight * 0.28) / Math.max(idleJoinOrigin.height, 1)));
  const maxScaleByHeight = (window.innerHeight - margin * 2 - contentHeight - gap) / Math.max(idleJoinOrigin.height, 1);
  const scale = Math.min(
    preferred,
    Math.max(1, maxScaleByHeight),
    Math.max(1, availableWidth / Math.max(idleJoinOrigin.width, 1))
  );
  const scaledWidth = idleJoinOrigin.width * scale;
  const scaledHeight = idleJoinOrigin.height * scale;
  const stackHeight = contentHeight + gap + scaledHeight;
  const stackTop = Math.max(margin, (window.innerHeight - stackHeight) / 2);
  idleLayer.style.paddingTop = stackTop + 'px';
  const contentBottom = idleContentBottom();
  const targetLeft = box.left + (box.width - scaledWidth) / 2;
  const targetTop = Math.min(
    window.innerHeight - scaledHeight - margin,
    contentBottom + gap
  );
  const dx = targetLeft - idleJoinOrigin.left;
  const dy = targetTop - idleJoinOrigin.top;
  joinCard.style.transform = `translate(${dx}px, ${dy}px) scale(${scale})`;
}

async function dismissIdle() {
  if (idleDismissing) return idleDismissing;
  clearIdleTimer();
  clearLingerTimer();
  const showing = idleVisible || (idleLayer && !idleLayer.hidden);
  if (!showing) {
    hideIdleNow();
    return;
  }
  idleDismissing = (async () => {
    idleVisible = false;
    if (root) root.classList.remove('is-idle');
    if (!prefersReducedMotion() && joinCard && idleJoinOrigin) {
      joinCard.style.transform = 'translate(0, 0) scale(1)';
      if (idleLayer) {
        idleLayer.classList.remove('is-visible');
        idleLayer.classList.add('is-leaving');
      }
      await wait(IDLE_MOTION_MS);
    }
    hideIdleNow();
  })();
  try {
    await idleDismissing;
  } finally {
    idleDismissing = null;
  }
}

function showIdle() {
  if (announcing || idleDismissing || idleWaitMs() <= 0 || !joinCard || !joinSlot || !idleLayer) return;
  const rect = joinCard.getBoundingClientRect();
  idleJoinOrigin = { left: rect.left, top: rect.top, width: rect.width, height: rect.height };
  joinSlot.style.width = rect.width + 'px';
  joinSlot.style.height = rect.height + 'px';
  joinCard.style.width = rect.width + 'px';
  joinCard.style.left = rect.left + 'px';
  joinCard.style.top = rect.top + 'px';
  joinCard.style.transform = 'translate(0, 0) scale(1)';
  joinCard.classList.add('is-idle');
  idleMessage.textContent = idleCopy();
  updateThermometer();
  idleLayer.hidden = false;
  idleLayer.classList.remove('is-leaving', 'is-visible');
  idleVisible = true;
  if (root) root.classList.add('is-idle');
  requestAnimationFrame(() => {
    idleLayer.classList.add('is-visible');
    placeIdleJoin();
  });
  scheduleLinger();
}

async function endIdleLinger() {
  if (!idleVisible && !idleDismissing) return;
  await dismissIdle();
  scheduleIdle();
}

function scheduleLinger() {
  clearLingerTimer();
  if (!idleVisible || idleLingerMs() <= 0) return;
  lingerTimer = window.setTimeout(() => {
    lingerTimer = 0;
    endIdleLinger();
  }, idleLingerMs());
}

function scheduleIdle() {
  clearIdleTimer();
  clearLingerTimer();
  if (announcing || idleWaitMs() <= 0) {
    dismissIdle();
    return;
  }
  idleTimer = window.setTimeout(() => {
    idleTimer = 0;
    showIdle();
  }, idleWaitMs());
}

async function poll() {
  try {
    const res = await fetch('/api/mosaic/live', { cache: 'no-store' });
    const state = await res.json();
    const previousWait = idleWaitMs();
    const previousMessage = idleCopy();
    const previousLinger = idleLingerMs();
    applyLiveSettings(state);
    if (!current.version || state.version !== current.version) {
      current = Object.assign(current, state);
      render(state);
    } else if (idleWaitMs() !== previousWait || idleCopy() !== previousMessage || idleLingerMs() !== previousLinger) {
      if (!announcing && !idleVisible) scheduleIdle();
      else if (idleVisible && idleLingerMs() !== previousLinger) scheduleLinger();
    } else if (idleVisible) {
      updateThermometer();
      placeIdleJoin();
    }
  } catch (e) {
    // Keep the last good frame on the projector if a poll fails.
  }
}

render(current);
scheduleIdle();
setInterval(poll, Math.max(4, Number(root?.dataset.poll || 8)) * 1000);
window.addEventListener('resize', () => {
  if (breaking && !breaking.hidden) fitBreakingTitle();
  if (!idleVisible || !joinSlot || !joinCard || !idleJoinOrigin) return;
  const slot = joinSlot.getBoundingClientRect();
  if (slot.width && slot.height) {
    idleJoinOrigin.left = slot.left;
    idleJoinOrigin.top = slot.top;
    joinCard.style.left = slot.left + 'px';
    joinCard.style.top = slot.top + 'px';
  }
  placeIdleJoin();
});
