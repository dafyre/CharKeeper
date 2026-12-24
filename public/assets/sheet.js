// Sends play actions in the background and redraws the parts that changed.
'use strict';

const statusLine = document.getElementById('play-status');
let queue = Promise.resolve(); // one request at a time, so quick clicks all count

document.addEventListener('submit', (event) => {
  const form = event.target;
  if (!form.matches('form.play')) return;
  event.preventDefault();
  const data = new FormData(form);
  // Added by hand because older browsers ignore FormData's submitter argument.
  if (event.submitter && event.submitter.name) data.set(event.submitter.name, event.submitter.value);
  queue = queue.then(() => send(data));
});

async function send(data) {
  let reply;
  try {
    const response = await fetch('play.php', {
      method: 'POST',
      body: data,
      headers: { Accept: 'application/json' },
    });
    if (response.status === 401) {
      location.href = 'login.php';
      return;
    }
    reply = await response.json();
  } catch {
    showStatus('Couldn’t reach CharKeeper, so that may not have saved. Reload the page to check.', true);
    return;
  }
  if (reply.error) {
    showStatus(reply.error, true);
    return;
  }
  if (data.get('do') !== 'coins' && typingIn('coins')) reply.html.coins = undefined;
  if (!data.get('do').startsWith('use:') && typingIn('items')) reply.html.items = undefined;
  redraw(reply.html, data.has('amount'));
  if (data.get('do') === 'roll') resetRollForm();
  showStatus(reply.message, false);
}

// Coins and choices for items that were changed on the page but not sent yet must survive a redraw.
const typingIn = (part) => [...document.querySelectorAll(`#${part} input:not([type=hidden]), #${part} select`)]
  .some((el) => (el.tagName === 'SELECT' ? el.selectedIndex > 0 : el.value !== el.defaultValue));

function redraw(parts, clearAmount) {
  const amount = document.getElementById('hp-amount').value;
  const focus = describeFocus();
  for (const [id, html] of Object.entries(parts)) {
    const target = document.getElementById(id);
    if (target && html !== undefined) target.innerHTML = html;
  }
  if (!clearAmount) document.getElementById('hp-amount').value = amount;
  showLocalTimes();
  restoreFocus(focus);
}

// Redrawing replaces the button you just pressed, so put keyboard focus back.
function describeFocus() {
  const part = document.activeElement.closest('#vitals, #slots, #rolls, #coins, #items');
  if (!part) return null;
  const controls = [...part.querySelectorAll('button, input:not([type=hidden])')];
  const { id, name, value } = document.activeElement;
  return { part: part.id, id, index: controls.indexOf(document.activeElement), name, value };
}

function restoreFocus(focus) {
  if (!focus) return;
  if (focus.id) { // the same item, even if the ones around it changed
    const same = document.getElementById(focus.id);
    if (same) same.focus({ preventScroll: true });
    return;
  }
  const part = document.getElementById(focus.part);
  const controls = [...part.querySelectorAll('button, input:not([type=hidden])')];
  // Pips and recorded rolls repeat the same buttons, so go by position there.
  const byPosition = focus.part === 'rolls' || focus.value.includes(':');
  const same = byPosition
    ? controls[focus.index]
    : controls.find((el) => el.name === focus.name && (el.type === 'number' || el.value === focus.value));
  if (same) same.focus({ preventScroll: true });
}

// Keep the chosen attack and target for the next swing, but nothing that
// belonged to just this roll.
const rollForm = document.getElementById('roll-form');

function resetRollForm() {
  for (const name of ['d20', 'extra']) rollForm.elements[name].value = '';
  rollForm.elements.mode.value = 'normal';
}

function labelTarget() {
  const kind = rollForm.elements.what.value.split(':')[0];
  document.getElementById('target-label').textContent = kind === 'attack' ? 'Target’s AC' : 'DC to beat';
  rollForm.elements.target.disabled = kind === 'death';
  return kind;
}

let rollKind = labelTarget();
rollForm.elements.what.addEventListener('change', () => {
  const kind = labelTarget();
  if (kind !== rollKind) rollForm.elements.target.value = ''; // an AC is no use as a DC
  rollKind = kind;
});

function showStatus(message, isError) {
  statusLine.textContent = message;
  statusLine.classList.toggle('is-error', isError);
}

// A GM can change the hit points, coins and items of a character in a campaign, so keep those up to date.
const shared = document.getElementById('vitals').dataset.shared;
const lastSeen = {};

async function checkSheet() {
  if (document.hidden) return;
  try {
    const response = await fetch(`play.php?id=${shared}`, { headers: { Accept: 'application/json' } });
    if (!response.ok) return;
    const changed = {};
    for (const [part, html] of Object.entries((await response.json()).html)) {
      if ((part === 'coins' || part === 'items') && typingIn(part)) continue;
      if (lastSeen[part] !== html) changed[part] = html;
      lastSeen[part] = html;
    }
    if (Object.keys(changed).length) redraw(changed, false);
  } catch {
    // Offline for a moment. The next check will do.
  }
}

if (shared) setInterval(() => { queue = queue.then(checkSheet); }, 4000);
