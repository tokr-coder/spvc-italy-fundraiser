const input = document.getElementById('image-input');
const cropCanvas = document.getElementById('crop-canvas');
const preview = document.getElementById('preview-image');
const previewStatus = document.getElementById('preview-status');
const video = document.getElementById('camera');
const startBtn = document.getElementById('start-camera');
const snapBtn = document.getElementById('snap');
const selfieData = document.getElementById('selfie-data');
const form = document.getElementById('image-tile-form');
let image = null;
let offsetX = 0;
let offsetY = 0;
let scale = 1;
let dragging = false;
let lastX = 0;
let lastY = 0;
let previewTimer = null;
let previewToken = 0;

function canvasDelta(dx, dy) {
  const rect = cropCanvas.getBoundingClientRect();
  return {
    x: dx * (cropCanvas.width / Math.max(1, rect.width)),
    y: dy * (cropCanvas.height / Math.max(1, rect.height)),
  };
}

function writeCrop() {
  if (!image) return;
  const w = image.width * scale;
  const h = image.height * scale;
  document.getElementById('crop_x').value = (-offsetX / w).toFixed(6);
  document.getElementById('crop_y').value = (-offsetY / h).toFixed(6);
  document.getElementById('crop_w').value = (cropCanvas.width / w).toFixed(6);
  document.getElementById('crop_h').value = (cropCanvas.height / h).toFixed(6);
}

function draw() {
  if (!image || !cropCanvas) return;
  const ctx = cropCanvas.getContext('2d');
  ctx.fillStyle = cropCanvas.dataset.background || '#222';
  ctx.fillRect(0, 0, cropCanvas.width, cropCanvas.height);
  ctx.drawImage(image, offsetX, offsetY, image.width * scale, image.height * scale);
  writeCrop();
  schedulePreview();
}

function schedulePreview() {
  clearTimeout(previewTimer);
  previewTimer = setTimeout(refreshPreview, 200);
}

async function refreshPreview() {
  if (!form || !image || !preview) return;
  const token = ++previewToken;
  const body = new FormData();
  body.append('_csrf', form.querySelector('[name=_csrf]').value);
  body.append('section', form.dataset.section || 'white');
  body.append('crop_x', document.getElementById('crop_x').value);
  body.append('crop_y', document.getElementById('crop_y').value);
  body.append('crop_w', document.getElementById('crop_w').value);
  body.append('crop_h', document.getElementById('crop_h').value);
  if (input && input.files && input.files[0]) {
    body.append('image', input.files[0]);
  } else if (selfieData && selfieData.value) {
    body.append('selfie_data', selfieData.value);
  } else if (form.dataset.draftImage) {
    body.append('draft_image', '1');
  } else {
    return;
  }
  if (previewStatus) previewStatus.textContent = 'Updating the mosaic preview…';
  const res = await fetch('/api/image-preview', { method: 'POST', body });
  const data = await res.json();
  if (token !== previewToken) return;
  if (data.preview) {
    preview.src = data.preview;
    preview.hidden = false;
    if (previewStatus) {
      previewStatus.textContent = data.transparent
        ? 'Transparent logo placed on the flag colour. This is how the tile will look after approval.'
        : 'This tinted preview is how the tile will look on the mosaic after approval.';
    }
  } else if (previewStatus) {
    previewStatus.textContent = data.error || 'Preview unavailable.';
  }
}

function loadImage(src, restoreCrop) {
  image = new Image();
  image.onload = () => {
    const cropW = Number(document.getElementById('crop_w').value || 0);
    const cropH = Number(document.getElementById('crop_h').value || 0);
    if (restoreCrop && cropW > 0 && cropH > 0) {
      scale = cropCanvas.width / (cropW * image.width);
      offsetX = -Number(document.getElementById('crop_x').value || 0) * image.width * scale;
      offsetY = -Number(document.getElementById('crop_y').value || 0) * image.height * scale;
    } else {
      scale = Math.max(cropCanvas.width / image.width, cropCanvas.height / image.height);
      offsetX = (cropCanvas.width - image.width * scale) / 2;
      offsetY = (cropCanvas.height - image.height * scale) / 2;
    }
    draw();
  };
  image.src = src;
}

if (input) {
  input.addEventListener('change', () => {
    const file = input.files && input.files[0];
    if (!file) return;
    if (selfieData) selfieData.value = '';
    loadImage(URL.createObjectURL(file));
  });
}

if (cropCanvas) {
  cropCanvas.addEventListener('pointerdown', (e) => {
    dragging = true;
    lastX = e.clientX;
    lastY = e.clientY;
  });
  window.addEventListener('pointerup', () => { dragging = false; });
  cropCanvas.addEventListener('pointermove', (e) => {
    if (!dragging) return;
    const delta = canvasDelta(e.clientX - lastX, e.clientY - lastY);
    offsetX += delta.x;
    offsetY += delta.y;
    lastX = e.clientX;
    lastY = e.clientY;
    draw();
  });
  cropCanvas.addEventListener('wheel', (e) => {
    e.preventDefault();
    if (!image) return;
    const previous = scale;
    scale *= e.deltaY < 0 ? 1.05 : 0.95;
    const cx = cropCanvas.width / 2;
    const cy = cropCanvas.height / 2;
    offsetX = cx - ((cx - offsetX) * (scale / previous));
    offsetY = cy - ((cy - offsetY) * (scale / previous));
    draw();
  }, { passive: false });
}

if (startBtn && video) {
  startBtn.addEventListener('click', async () => {
    const stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user' }, audio: false });
    video.srcObject = stream;
    video.hidden = false;
  });
}
if (snapBtn && video) {
  snapBtn.addEventListener('click', () => {
    const canvas = document.createElement('canvas');
    canvas.width = video.videoWidth || 640;
    canvas.height = video.videoHeight || 640;
    canvas.getContext('2d').drawImage(video, 0, 0);
    const data = canvas.toDataURL('image/jpeg', 0.92);
    if (selfieData) selfieData.value = data;
    if (input) input.value = '';
    loadImage(data);
  });
}

if (form && form.dataset.draftImage) {
  loadImage(form.dataset.draftImage, true);
}
