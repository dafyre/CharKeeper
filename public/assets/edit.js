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

form.addEventListener('submit', () => { changed = false; });
window.addEventListener('beforeunload', (event) => {
  if (changed) event.preventDefault();
});
