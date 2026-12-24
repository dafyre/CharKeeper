// Conveniences for the edit form: extra rows, live modifiers and class defaults.
'use strict';

const form = document.getElementById('edit-form');
const rules = JSON.parse(document.getElementById('rules').textContent);
const field = (name) => form.elements[name];
const modifier = (ability) => Math.floor((Number(field(`score_${ability}`).value) - 10) / 2);
const currentClass = () => {
  const typed = field('class').value.trim().toLowerCase();
  const name = Object.keys(rules.classes).find((key) => key.toLowerCase() === typed);
  return name ? rules.classes[name] : null;
};
const currentLevel = () => Math.min(20, Math.max(1, Math.trunc(Number(field('level').value)) || 1));

let changed = false;

form.addEventListener('input', (event) => {
  changed = true;
  if (event.target.name === 'portrait') {
    document.getElementById('portrait-now').textContent = event.target.dataset.label;
  }
  const ability = event.target.name.replace(/^score_/, '');
  const output = form.querySelector(`output[data-mod="${CSS.escape(ability)}"]`);
  if (output) {
    const mod = modifier(ability);
    output.textContent = mod < 0 ? `−${-mod}` : `+${mod}`;
  }
});

// A new character picks up the class's hit die, saves and spellcasting ability.
// An existing one is left alone, so your own changes aren't overwritten.
field('class').addEventListener('change', () => {
  const chosen = currentClass();
  if (!form.dataset.new || !chosen) return;
  field('hit_die').value = chosen.die;
  field('spell_ability').value = chosen.spell || '';
  for (const box of form.querySelectorAll('input[name^="saves["]')) {
    box.checked = chosen.saves.includes(box.name.slice(6, 9));
  }
});

document.getElementById('suggest-hp').addEventListener('click', () => {
  const die = Number(field('hit_die').value);
  const con = modifier('con');
  // Full hit die at first level, then the average; every level gives at least 1.
  field('max_hp').value = Math.max(1, die + con) + (currentLevel() - 1) * Math.max(1, die / 2 + 1 + con);
  changed = true;
});

document.getElementById('fill-slots').addEventListener('click', () => {
  const chosen = currentClass();
  const totals = chosen && chosen.slots ? rules.slots[chosen.slots][currentLevel()] : Array(9).fill(0);
  totals.forEach((total, i) => { field(`slots[${i + 1}]`).value = total; });
  changed = true;
});

// A healing spell has no attack roll, so ticking either one unticks the other.
form.addEventListener('change', (event) => {
  const [, row, box] = event.target.name.match(/^(spells\[\d+\])\[(attack_roll|heals)\]$/) || [];
  if (row && event.target.checked) field(`${row}[${box === 'heals' ? 'attack_roll' : 'heals'}]`).checked = false;
});

form.addEventListener('click', (event) => {
  const key = event.target.dataset.add;
  if (key) {
    const list = form.querySelector(`[data-rows="${key}"]`);
    const template = form.querySelector(`[data-template="${key}"]`);
    list.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__i__', list.dataset.next++));
    list.lastElementChild.querySelector('input').focus();
    changed = true;
  } else if (event.target.matches('.remove')) {
    const list = event.target.closest('.rows');
    event.target.closest('.row').remove();
    (list.querySelector('.remove') || form.querySelector(`[data-add="${list.dataset.rows}"]`)).focus();
    changed = true;
  }
});

// Your own picture: crop it to a square here, so only the finished portrait is uploaded.
const upload = form.querySelector('.upload');
const pictureInput = field('picture');
const cropper = upload.querySelector('.cropper');
const canvas = upload.querySelector('canvas');
const zoom = upload.querySelector('input[type="range"]');
const uploadError = upload.querySelector('.error');
const size = Number(upload.dataset.size);
let picture = null; // the chosen picture, and the top left corner of the part that shows
let radioBefore = null;

const shownSide = () => Math.min(picture.image.width, picture.image.height) / Number(zoom.value);
const drawPicture = () => {
  const side = shownSide();
  picture.side = side;
  picture.x = Math.min(picture.image.width - side, Math.max(0, picture.x));
  picture.y = Math.min(picture.image.height - side, Math.max(0, picture.y));
  const context = canvas.getContext('2d');
  context.imageSmoothingQuality = 'high';
  context.clearRect(0, 0, size, size);
  context.drawImage(picture.image, picture.x, picture.y, side, side, 0, 0, size, size);
};
const movePicture = (dx, dy) => {
  picture.x += dx;
  picture.y += dy;
  drawPicture();
};
const dropPicture = () => {
  picture = null;
  pictureInput.value = '';
  cropper.hidden = true;
};
const usePicture = async () => {
  const file = pictureInput.files[0];
  uploadError.hidden = true;
  if (!file) {
    if (picture) restoreRadio();
    dropPicture();
    return;
  }
  let image;
  try {
    image = await createImageBitmap(file);
  } catch {
    if (pictureInput.files[0] !== file) return;
    if (picture) restoreRadio();
    dropPicture();
    uploadError.textContent = 'That file can’t be opened as a picture. Try a JPEG, PNG or WebP.';
    uploadError.hidden = false;
    return;
  }
  if (pictureInput.files[0] !== file) return; // another one was chosen meanwhile
  const checked = form.querySelector('input[name="portrait"]:checked');
  if (checked) {
    radioBefore = checked;
    checked.checked = false;
  }
  zoom.value = 1;
  const side = Math.min(image.width, image.height);
  // Heads are usually near the top of a tall picture.
  picture = { image, x: (image.width - side) / 2, y: (image.height - side) / 5 };
  cropper.hidden = false;
  document.getElementById('portrait-now').textContent = 'Your new picture';
  drawPicture();
};
const restoreRadio = () => {
  radioBefore.checked = true;
  document.getElementById('portrait-now').textContent = radioBefore.dataset.label;
};

pictureInput.addEventListener('change', usePicture);
zoom.addEventListener('input', () => {
  const middle = { x: picture.x + picture.side / 2, y: picture.y + picture.side / 2 };
  picture.x = middle.x - shownSide() / 2;
  picture.y = middle.y - shownSide() / 2;
  drawPicture();
});
let dragFrom = null;
canvas.addEventListener('pointerdown', (event) => {
  canvas.setPointerCapture(event.pointerId);
  dragFrom = event;
});
canvas.addEventListener('pointermove', (event) => {
  if (!canvas.hasPointerCapture(event.pointerId) || event.pointerId !== dragFrom.pointerId) return;
  const scale = shownSide() / canvas.clientWidth;
  movePicture((dragFrom.clientX - event.clientX) * scale, (dragFrom.clientY - event.clientY) * scale);
  dragFrom = event;
});
canvas.addEventListener('keydown', (event) => {
  const step = { ArrowLeft: [-1, 0], ArrowRight: [1, 0], ArrowUp: [0, -1], ArrowDown: [0, 1] }[event.key];
  if (!step) return;
  event.preventDefault();
  movePicture(step[0] * shownSide() / 20, step[1] * shownSide() / 20);
});
cropper.querySelector('button').addEventListener('click', () => {
  restoreRadio();
  dropPicture();
  pictureInput.focus();
});
form.addEventListener('change', (event) => {
  if (event.target.name === 'portrait' && picture) dropPicture();
});
form.addEventListener('submit', (event) => {
  if (!pictureInput.files.length) return;
  if (!picture) { // still opening
    event.preventDefault();
    return;
  }
  const [header, data] = canvas.toDataURL('image/webp', 0.86).split(',');
  const bytes = Uint8Array.from(atob(data), (character) => character.charCodeAt(0));
  const files = new DataTransfer();
  files.items.add(new File([bytes], 'portrait', { type: header.slice(5, header.indexOf(';')) }));
  pictureInput.files = files.files;
});
if (pictureInput.files.length) usePicture(); // some browsers keep the file when the page reloads

form.addEventListener('submit', (event) => {
  if (!event.defaultPrevented) changed = false;
});
window.addEventListener('beforeunload', (event) => {
  if (changed) event.preventDefault();
});
