// Keeps an encounter, or the list of them, up to date while another player acts.
'use strict';

const live = document.getElementById('live');
const liveStatus = document.getElementById('live-status');
let timer = 0;
let leaving = false; // a form is on its way, so the page is about to change anyway

function schedule() {
  clearTimeout(timer);
  timer = setTimeout(refresh, document.hidden ? 20000 : 3000);
}

async function refresh() {
  clearTimeout(timer);
  try {
    const url = new URL(location.href);
    url.searchParams.set('seen', live.dataset.version);
    const response = await fetch(url, { headers: { Accept: 'application/json' } });
    if (response.status === 401) {
      location.href = 'login.php';
      return;
    }
    const reply = await response.json();
    if (leaving) return;
    if (!response.ok) throw new Error(reply.error);
    if (liveStatus.classList.contains('is-error')) showLiveStatus('', false);
    if (reply.html !== undefined && reply.version !== live.dataset.version) redrawLive(reply);
  } catch {
    if (leaving) return;
    showLiveStatus('Can’t reach CharKeeper right now. Trying again.', true);
  }
  schedule();
}

function redrawLive(reply) {
  const typed = rememberForms();
  const opened = [...live.querySelectorAll('details[open]')].map((el) => el.dataset.key);
  live.innerHTML = reply.html;
  live.dataset.version = reply.version;
  document.title = reply.title;
  for (const key of opened) {
    const details = live.querySelector(`details[data-key="${CSS.escape(key)}"]`);
    if (details) details.open = true;
  }
  restoreForms(typed);
  showLocalTimes();
  scrollChat();
  const flash = document.querySelector('.flash');
  if (flash) flash.remove(); // it describes something older now
  if (liveStatus.textContent !== reply.message) showLiveStatus(reply.message, false);
}

// Redrawing must not lose what you were in the middle of typing or choosing.
const fields = (form) => [...form.elements].filter((el) => el.name && el.type !== 'hidden' && el.tagName !== 'BUTTON');

function startValue(el) {
  if (el.tagName !== 'SELECT') return el.defaultValue;
  return ([...el.options].find((option) => option.defaultSelected) || el.options[0]).value;
}

function rememberForms() {
  const typed = [];
  for (const form of live.querySelectorAll('form[data-key]')) {
    for (const el of fields(form)) {
      const focused = el === document.activeElement;
      if (!focused && el.value === startValue(el)) continue;
      const selection = focused && el.type === 'text' ? [el.selectionStart, el.selectionEnd] : null;
      typed.push({ key: form.dataset.key, name: el.name, value: el.value, focused, selection });
    }
  }
  return typed;
}

function restoreForms(typed) {
  for (const { key, name, value, focused, selection } of typed) {
    const form = live.querySelector(`form[data-key="${CSS.escape(key)}"]`);
    const el = form && fields(form).find((field) => field.name === name);
    if (!el) continue;
    if (el.tagName !== 'SELECT' || [...el.options].some((option) => option.value === value)) el.value = value;
    if (focused) el.focus({ preventScroll: true });
    if (selection) el.setSelectionRange(...selection);
  }
}

function scrollChat() {
  const log = live.querySelector('.chat-log');
  if (log) log.scrollTop = log.scrollHeight;
}

function showLiveStatus(message, isError) {
  liveStatus.textContent = message;
  liveStatus.classList.toggle('is-error', isError);
}

// Chat goes in the background. Everything else loads the page again.
document.addEventListener('submit', async (event) => {
  const form = event.target;
  if (!form.matches('form[data-background]')) {
    leaving = true;
    return;
  }
  event.preventDefault();
  const button = form.querySelector('button');
  if (button.disabled) return;
  const data = new FormData(form);
  data.set(button.name, button.value);
  button.disabled = true;
  try {
    const response = await fetch(form.action, { method: 'POST', body: data, headers: { Accept: 'application/json' } });
    const reply = await response.json();
    if (reply.error) {
      showLiveStatus(reply.error, true);
      return;
    }
    // The form may have been redrawn while the message was on its way.
    const input = live.querySelector('form[data-key="chat"] [name="message"]');
    if (input.value.trim() === data.get('message').trim()) input.value = '';
    await refresh();
  } catch {
    showLiveStatus('That message didn’t send. Try again.', true);
  } finally {
    button.disabled = false;
  }
});

document.addEventListener('visibilitychange', () => { if (!document.hidden) refresh(); });
window.addEventListener('pageshow', (event) => {
  if (event.persisted) { // back button: the old page is shown as it was
    leaving = false;
    refresh();
  }
});
scrollChat();
schedule();
