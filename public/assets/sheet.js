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
  redraw(reply.html, data.has('amount'));
  showStatus(reply.message, false);
}

function redraw(parts, clearAmount) {
  const amount = document.getElementById('hp-amount').value;
  const focus = describeFocus();
  for (const [id, html] of Object.entries(parts)) {
    const target = document.getElementById(id);
    if (target) target.innerHTML = html;
  }
  if (!clearAmount) document.getElementById('hp-amount').value = amount;
  restoreFocus(focus);
}

// Redrawing replaces the button you just pressed, so put keyboard focus back.
function describeFocus() {
  const part = document.activeElement.closest('#vitals, #slots');
  if (!part) return null;
  const controls = [...part.querySelectorAll('button, input:not([type=hidden])')];
  const { name, value } = document.activeElement;
  return { part: part.id, index: controls.indexOf(document.activeElement), name, value };
}

function restoreFocus(focus) {
  if (!focus) return;
  const part = document.getElementById(focus.part);
  const controls = [...part.querySelectorAll('button, input:not([type=hidden])')];
  const isPip = focus.value.includes(':');
  const same = isPip
    ? controls[focus.index]
    : controls.find((el) => el.name === focus.name && (el.type === 'number' || el.value === focus.value));
  if (same) same.focus({ preventScroll: true });
}

function showStatus(message, isError) {
  statusLine.textContent = message;
  statusLine.classList.toggle('is-error', isError);
}
