// Moves icons on a campaign's map, and shrinks big map pictures before they're uploaded.
// Uses live.js, which redraws the map when anything changes.
'use strict';

const getMap = () => document.getElementById('map');
let drag = null;     // { icon, startX, startY, x, y, before, moved }
let placing = '';    // who the next tap on the map puts down
let keyTimer = 0;

/** Where a pointer is, in the picture's own pixels. */
function mapPoint(event) {
  const map = getMap();
  const point = new DOMPoint(event.clientX, event.clientY).matrixTransform(map.getScreenCTM().inverse());
  return { x: point.x, y: point.y };
}

function clampToMap({ x, y }) {
  const { width, height } = getMap().viewBox.baseVal;
  return { x: Math.min(width, Math.max(0, x)), y: Math.min(height, Math.max(0, y)) };
}

function iconPlace(icon) {
  const { e, f } = icon.transform.baseVal.getItem(0).matrix;
  return { x: e, y: f };
}

const setIconPlace = (icon, { x, y }) => icon.setAttribute('transform', `translate(${x} ${y})`);

async function saveMove(who, point) {
  const form = live.querySelector('form[data-key="move"]');
  const { width, height } = getMap().viewBox.baseVal;
  const units = Number(getMap().dataset.units);
  const data = new FormData(form);
  data.set('do', 'move');
  data.set('who', who);
  data.set('x', Math.round(point.x / width * units));
  data.set('y', Math.round(point.y / height * units));
  return sendForm(form, data);
}

/** Save where an icon was dropped. If that's refused, put it back. */
async function dropIcon(icon, point, before) {
  const saved = await saveMove(icon.dataset.who, point);
  const now = live.querySelector(`.icon[data-who="${icon.dataset.who}"]`);
  if (!saved && now === icon) setIconPlace(icon, before);
}

live.addEventListener('pointerdown', (event) => {
  const icon = event.target.closest('.icon.movable');
  if (!icon || placing || drag || event.button !== 0) return;
  const at = mapPoint(event);
  const before = iconPlace(icon);
  drag = { icon, pointer: event.pointerId, offsetX: before.x - at.x, offsetY: before.y - at.y, before, point: before, moved: false };
  holding = true;
  icon.setPointerCapture(event.pointerId);
});

live.addEventListener('pointermove', (event) => {
  if (!drag || event.pointerId !== drag.pointer) return;
  const at = mapPoint(event);
  drag.point = clampToMap({ x: at.x + drag.offsetX, y: at.y + drag.offsetY });
  drag.moved = true;
  setIconPlace(drag.icon, drag.point);
});

function endDrag(event, keep) {
  if (!drag || event.pointerId !== drag.pointer) return;
  const { icon, point, before, moved } = drag;
  drag = null;
  holding = false;
  if (!keep) setIconPlace(icon, before);
  else if (moved) dropIcon(icon, point, before);
}
live.addEventListener('pointerup', (event) => endDrag(event, true));
live.addEventListener('pointercancel', (event) => endDrag(event, false));

// Arrow keys move the icon that has focus. It's saved once you pause.
let keyMove = null;
live.addEventListener('keydown', (event) => {
  const icon = event.target.closest('.icon.movable');
  const step = { ArrowLeft: [-1, 0], ArrowRight: [1, 0], ArrowUp: [0, -1], ArrowDown: [0, 1] }[event.key];
  if (!icon || !step) return;
  event.preventDefault();
  const now = iconPlace(icon);
  if (!keyMove || keyMove.icon !== icon) keyMove = { icon, before: now };
  const { width, height } = getMap().viewBox.baseVal;
  const distance = Math.max(width, height) / 100;
  setIconPlace(icon, clampToMap({ x: now.x + step[0] * distance, y: now.y + step[1] * distance }));
  holding = true;
  clearTimeout(keyTimer);
  keyTimer = setTimeout(finishKeyMove, 500);
});

async function finishKeyMove() {
  const { icon, before } = keyMove;
  const hadFocus = document.activeElement === icon;
  keyMove = null;
  holding = false;
  await dropIcon(icon, iconPlace(icon), before);
  const now = live.querySelector(`.icon[data-who="${icon.dataset.who}"]`);
  if (hadFocus && now && document.activeElement === document.body) now.focus({ preventScroll: true });
}

// Placing: press "Place …", then tap the map. Pressing Enter on the button again puts them in the middle.
live.addEventListener('click', async (event) => {
  const button = event.target.closest('button.place');
  if (button) {
    if (event.detail === 0 && getMap()) { // from the keyboard, so there's no tap to wait for
      const { width, height } = getMap().viewBox.baseVal;
      await saveMove(button.dataset.who, { x: width / 2, y: height / 2 });
      return;
    }
    placing = placing === button.dataset.who ? '' : button.dataset.who;
    showPlacing();
    return;
  }
  if (!placing || !event.target.closest('#map')) return;
  const who = placing;
  placing = '';
  showPlacing();
  await saveMove(who, clampToMap(mapPoint(event)));
});

function showPlacing() {
  if (getMap()) getMap().classList.toggle('placing', placing !== '');
  for (const button of live.querySelectorAll('button.place')) {
    const chosen = button.dataset.who === placing;
    button.setAttribute('aria-pressed', chosen);
    if (chosen) showLiveStatus('Now tap the map where they stand.', false);
  }
}
document.addEventListener('live-redrawn', () => {
  if (placing && !live.querySelector(`button.place[data-who="${placing}"]`)) placing = '';
  showPlacing();
});

// Uploading a map
const mapForm = document.getElementById('map-form');
if (mapForm) {
  mapForm.addEventListener('submit', async (event) => {
    event.preventDefault();
    event.stopPropagation();
    const input = mapForm.elements.picture;
    const button = mapForm.querySelector('button');
    if (button.disabled) return;
    button.disabled = true;
    showLiveStatus('Uploading the map…', false);
    try {
      const picture = await shrinkPicture(input.files[0], Number(input.dataset.maxBytes), Number(input.dataset.maxSide));
      const data = new FormData(mapForm);
      data.set('do', 'map');
      data.set('picture', picture, 'map');
      if (await sendForm(mapForm, data)) mapForm.reset();
    } catch {
      showLiveStatus('That file can’t be opened as a picture. Try a JPEG, PNG or WebP.', true);
    } finally {
      button.disabled = false;
    }
  });
}

/** The file itself if it already fits, or a smaller copy. */
async function shrinkPicture(file, maxBytes, maxSide) {
  const image = await createImageBitmap(file);
  const fits = file.size <= maxBytes && Math.max(image.width, image.height) <= maxSide;
  if (fits && ['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) return file;
  for (const side of [maxSide, 3000, 2200, 1600]) {
    const scale = Math.min(1, side / Math.max(image.width, image.height));
    const canvas = document.createElement('canvas');
    canvas.width = Math.round(image.width * scale);
    canvas.height = Math.round(image.height * scale);
    canvas.getContext('2d').drawImage(image, 0, 0, canvas.width, canvas.height);
    for (const quality of [0.88, 0.75]) {
      const blob = await new Promise((done) => { canvas.toBlob(done, 'image/webp', quality); });
      if (blob && blob.size <= maxBytes) return blob;
    }
  }
  throw new Error('too big');
}
