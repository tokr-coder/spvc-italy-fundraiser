const input = document.getElementById('image-input');
const cropCanvas = document.getElementById('crop-canvas');
const preview = document.getElementById('preview-canvas');
const video = document.getElementById('camera');
const startBtn = document.getElementById('start-camera');
const snapBtn = document.getElementById('snap');
const selfieData = document.getElementById('selfie-data');
let image = null;
let offsetX = 0;
let offsetY = 0;
let scale = 1;
let dragging = false;
let lastX = 0;
let lastY = 0;

function draw() {
  if (!image || !cropCanvas) return;
  const ctx = cropCanvas.getContext('2d');
  ctx.fillStyle = '#222';
  ctx.fillRect(0, 0, 400, 400);
  const w = image.width * scale;
  const h = image.height * scale;
  ctx.drawImage(image, offsetX, offsetY, w, h);
  if (preview) {
    preview.getContext('2d').drawImage(cropCanvas, 0, 0);
  }
  const cropX = Math.max(0, -offsetX / w);
  const cropY = Math.max(0, -offsetY / h);
  const cropW = Math.min(1, 400 / w);
  const cropH = Math.min(1, 400 / h);
  document.getElementById('crop_x').value = cropX.toFixed(4);
  document.getElementById('crop_y').value = cropY.toFixed(4);
  document.getElementById('crop_w').value = cropW.toFixed(4);
  document.getElementById('crop_h').value = cropH.toFixed(4);
}

function loadImage(src) {
  image = new Image();
  image.onload = () => {
    scale = Math.max(400 / image.width, 400 / image.height);
    offsetX = (400 - image.width * scale) / 2;
    offsetY = (400 - image.height * scale) / 2;
    draw();
  };
  image.src = src;
}

if (input) {
  input.addEventListener('change', () => {
    const file = input.files && input.files[0];
    if (!file) return;
    loadImage(URL.createObjectURL(file));
  });
}

if (cropCanvas) {
  cropCanvas.addEventListener('pointerdown', (e) => { dragging = true; lastX = e.clientX; lastY = e.clientY; });
  window.addEventListener('pointerup', () => { dragging = false; });
  cropCanvas.addEventListener('pointermove', (e) => {
    if (!dragging) return;
    offsetX += e.clientX - lastX;
    offsetY += e.clientY - lastY;
    lastX = e.clientX;
    lastY = e.clientY;
    draw();
  });
  cropCanvas.addEventListener('wheel', (e) => {
    e.preventDefault();
    scale *= e.deltaY < 0 ? 1.05 : 0.95;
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
    loadImage(data);
  });
}
