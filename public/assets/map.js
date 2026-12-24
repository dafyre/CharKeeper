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
  if (!icon || placing || brush || drag || event.button !== 0) return;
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
    if (placing) chooseBrush('');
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

// Fog of war. In GM mode, choose Uncover or Cover, then draw on the map.
let brush = '';      // 'uncover', 'cover', or '' while icons can be moved
let stroke = null;   // { pointer, last, cells, map }

live.addEventListener('click', (event) => {
  const button = event.target.closest('button.fog-brush');
  if (!button) return;
  chooseBrush(brush === button.dataset.brush ? '' : button.dataset.brush);
  if (!brush) {
    showLiveStatus('You can move icons again.', false);
    return;
  }
  placing = '';
  showPlacing();
  showLiveStatus(`Draw on the map to ${brush} it. Press ${button.textContent} again when you’re done.`, false);
});

function chooseBrush(name) {
  brush = name;
  showBrush();
}

function showBrush() {
  if (getMap()) getMap().classList.toggle('painting', brush !== '');
  for (const button of live.querySelectorAll('button.fog-brush')) button.setAttribute('aria-pressed', button.dataset.brush === brush);
}
document.addEventListener('live-redrawn', () => {
  if (brush && !document.getElementById('fog')) brush = '';
  showBrush();
});

/** Cover or uncover the cells under the brush, all the way from the last place to this one. */
function paint(event) {
  const fog = document.getElementById('fog');
  const columns = Number(fog.dataset.columns);
  const rows = Number(fog.dataset.rows);
  const { width, height } = getMap().viewBox.baseVal;
  const point = mapPoint(event);
  const to = { x: point.x / width * columns, y: point.y / height * rows };
  const from = stroke.last || to;
  stroke.last = to;
  const radius = Number(live.querySelector('.fog-tools [name="brush"]').value);
  const steps = Math.max(1, Math.ceil(Math.hypot(to.x - from.x, to.y - from.y) / (radius / 2)));
  const cells = [...fog.dataset.cells];
  for (let step = 0; step <= steps; step += 1) {
    const x = from.x + (to.x - from.x) * step / steps;
    const y = from.y + (to.y - from.y) * step / steps;
    for (let row = Math.max(0, Math.floor(y - radius)); row < Math.min(rows, y + radius); row += 1) {
      for (let column = Math.max(0, Math.floor(x - radius)); column < Math.min(columns, x + radius); column += 1) {
        const inside = Math.hypot(column + 0.5 - x, row + 0.5 - y) <= radius || (column === Math.floor(x) && row === Math.floor(y));
        if (!inside) continue;
        cells[row * columns + column] = brush === 'cover' ? '0' : '1';
        stroke.cells.add(row * columns + column);
      }
    }
  }
  fog.dataset.cells = cells.join('');
  drawFog(fog, columns);
}

/** The same path as fog_path() in fog.php. */
function drawFog(fog, columns) {
  let path = '';
  for (let row = 0; row * columns < fog.dataset.cells.length; row += 1) {
    for (const run of fog.dataset.cells.slice(row * columns, (row + 1) * columns).matchAll(/0+/g)) {
      path += `M${run.index} ${row}h${run[0].length}v1h-${run[0].length}z`;
    }
  }
  fog.setAttribute('d', path);
}

live.addEventListener('pointerdown', (event) => {
  if (!brush || stroke || event.button !== 0 || !event.target.closest('#map')) return;
  event.preventDefault();
  stroke = { pointer: event.pointerId, last: null, cells: new Set() };
  holding = true;
  getMap().setPointerCapture(event.pointerId);
  paint(event);
});
live.addEventListener('pointermove', (event) => {
  if (stroke && event.pointerId === stroke.pointer) paint(event);
});

let strokesLeft = 0;
let saving = Promise.resolve(); // one stroke at a time, so quick ones all count
function endStroke(event) {
  if (!stroke || event.pointerId !== stroke.pointer) return;
  const form = live.querySelector('form[data-key="fog"]');
  const data = new FormData(form);
  data.set('do', 'fog_paint');
  data.set('to', brush);
  data.set('cells', [...stroke.cells].join(','));
  stroke = null;
  strokesLeft += 1;
  saving = saving.then(async () => {
    strokesLeft -= 1;
    // The page stays as drawn until the last stroke is saved. Then it shows what the server has.
    if (!strokesLeft && !stroke) holding = false;
    if (await sendForm(form, data)) return;
    live.dataset.version = ''; // not saved, so draw it again as it was
    refresh();
  });
}
live.addEventListener('pointerup', endStroke);
live.addEventListener('pointercancel', endStroke);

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
