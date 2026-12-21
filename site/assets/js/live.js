const root = document.getElementById('live-root');
const grid = document.getElementById('live-mosaic');
const progress = document.getElementById('live-progress');
const announce = document.getElementById('live-announce');
let current = window.LIVE_STATE || { tiles: [], rows: 18, cols: 30 };
let known = new Set();

function money(cents) {
  return '$' + (cents / 100).toFixed(2) + ' CAD';
}

function render(state) {
  grid.style.gridTemplateColumns = `repeat(${state.cols}, 1fr)`;
  grid.style.setProperty('--cols', String(state.cols));
  grid.style.setProperty('--rows', String(state.rows));
  const map = new Map(state.tiles.map((tile) => [`${tile.row}-${tile.col}`, tile]));
  const frag = document.createDocumentFragment();
  for (let r = 0; r < state.rows; r++) {
    for (let c = 0; c < state.cols; c++) {
      const cell = document.createElement('div');
      const tile = map.get(`${r}-${c}`);
      const third = state.cols / 3;
      const section = c < third ? 'green' : c < third * 2 ? 'white' : 'red';
      cell.className = 'live-cell ' + section;
      if (tile) {
        const img = document.createElement('img');
        img.src = tile.src + '?v=' + encodeURIComponent(state.version);
        img.alt = '';
        if (!known.has(tile.id)) img.style.animation = 'place .7s ease';
        cell.appendChild(img);
        known.add(tile.id);
      }
      frag.appendChild(cell);
    }
  }
  grid.replaceChildren(frag);
  progress.textContent = `${state.approved} / ${state.total} tiles · ${money(state.raised_cents)}`;
  if (state.announcements && state.announcements[0]) {
    announce.textContent = state.announcements[0].title + ' — ' + state.announcements[0].body;
  }
}

async function poll() {
  try {
    const res = await fetch('/api/mosaic/live', { cache: 'no-store' });
    const state = await res.json();
    if (!current.version || state.version !== current.version) {
      current = state;
      render(state);
    }
  } catch (e) {
    // Keep the last good frame on the projector if a poll fails.
  }
}

render(current);
setInterval(poll, Math.max(4, Number(root?.dataset.poll || 8)) * 1000);
