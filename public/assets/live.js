// Keeps an encounter, a campaign, or the list of encounters up to date while others act.
'use strict';

const live = document.getElementById('live');
const liveStatus = document.getElementById('live-status');
let timer = 0;
let leaving = false; // a form is on its way, so the page is about to change anyway
let offline = false;
let holding = false; // map.js sets this while something is being dragged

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
    if (response.status === 403 || response.status === 404) {
      location.reload(); // it's gone, or no longer yours to see, and the page says so
      return;
    }
    const reply = await response.json();
    if (leaving) return;
    if (!response.ok) throw new Error(reply.error);
    if (offline) showLiveStatus('', false);
    offline = false;
    if (!holding && reply.html !== undefined && reply.version !== live.dataset.version) redrawLive(reply);
  } catch {
    if (leaving) return;
    offline = true;
    showLiveStatus('Can’t reach CharKeeper right now. Trying again.', true);
  }
  schedule();
}

function redrawLive(reply) {
  const typed = rememberForms();
  const opened = [...live.querySelectorAll('details[open]')].map((el) => el.dataset.key);
  const logBefore = live.querySelector('.chat-log');
  const readingBack = logBefore && logBefore.scrollHeight - logBefore.scrollTop - logBefore.clientHeight > 40 ? logBefore.scrollTop : null;
  const mapBefore = document.getElementById('map-image');
  const mapIdBefore = mapBefore && mapBefore.closest('svg').dataset.map;
  live.innerHTML = reply.html;
  // Keep the loaded map picture, so it doesn't flicker.
  const mapNow = document.getElementById('map-image');
  if (mapBefore && mapNow && mapBefore.getAttribute('href') === mapNow.getAttribute('href')) mapNow.replaceWith(mapBefore);
  else if (mapBefore && mapNow && mapNow.closest('svg').dataset.map === mapIdBefore) { // the fog changed: show the old picture until the new one is here
    mapBefore.removeAttribute('id');
    mapNow.before(mapBefore);
    for (const done of ['load', 'error']) mapNow.addEventListener(done, () => mapBefore.remove(), { once: true });
  }
  live.dataset.version = reply.version;
  document.title = reply.title;
  for (const key of opened) {
    const details = live.querySelector(`details[data-key="${CSS.escape(key)}"]`);
    if (details) details.open = true;
  }
  restoreForms(typed);
  showLocalTimes();
  scrollChat(readingBack);
  document.dispatchEvent(new Event('live-redrawn'));
  const flash = document.querySelector('.flash');
  if (flash) flash.remove(); // it describes something older now
  // Campaigns send no message: whatever is there describes something older, unless it's an error.
  if (!reply.message && liveStatus.classList.contains('is-error')) return;
  if (liveStatus.textContent !== reply.message) showLiveStatus(reply.message, false);
}

// Redrawing must not lose what you were in the middle of typing or choosing.
const fields = (form) => [...form.elements].filter((el) => el.name && el.type !== 'hidden' && el.tagName !== 'BUTTON');

function startValue(el) {
  if (el.tagName !== 'SELECT') return el.defaultValue;
  return ([...el.options].find((option) => option.defaultSelected) || el.options[0]).value;
}

const isChanged = (el) => (el.type === 'checkbox' ? el.checked !== el.defaultChecked : el.value !== startValue(el));

function resetField(el) {
  if (el.type === 'checkbox') el.checked = el.defaultChecked;
  else el.value = startValue(el);
}

function rememberForms() {
  const typed = [];
  for (const form of live.querySelectorAll('form[data-key]')) {
    for (const el of fields(form)) {
      const focused = el === document.activeElement;
      const changed = isChanged(el);
      if (!focused && !changed) continue;
      const selection = focused && ['text', 'textarea'].includes(el.type) ? [el.selectionStart, el.selectionEnd, el.scrollTop] : null;
      // Text that others can edit too goes with a hash of what it was based on.
      const base = changed && form.elements.base ? form.elements.base.value : null;
      typed.push({ key: form.dataset.key, name: el.name, value: el.value, checked: el.checked, height: el.style.height, changed, focused, selection, base });
    }
    const button = document.activeElement;
    if (button.tagName === 'BUTTON' && button.form === form) typed.push({ key: form.dataset.key, name: button.name, value: button.value, button: true });
  }
  return typed;
}

function restoreForms(typed) {
  for (const { key, name, value, checked, height, changed, focused, selection, base, button } of typed) {
    const form = live.querySelector(`form[data-key="${CSS.escape(key)}"]`);
    if (button) {
      const same = form && [...form.querySelectorAll('button')].find((el) => el.name === name && el.value === value);
      if (same) same.focus({ preventScroll: true });
      continue;
    }
    const el = form && fields(form).find((field) => field.name === name);
    if (!el) continue;
    if (changed) {
      if (el.type === 'checkbox') el.checked = checked;
      else if (el.tagName !== 'SELECT' || [...el.options].some((option) => option.value === value)) el.value = value;
      if (base !== null) form.elements.base.value = base;
    }
    if (height) el.style.height = height;
    if (focused) el.focus({ preventScroll: true });
    if (selection) {
      el.setSelectionRange(selection[0], selection[1]);
      el.scrollTop = selection[2];
    }
  }
}

function scrollChat(to = null) {
  const log = live.querySelector('.chat-log');
  if (log) log.scrollTop = to === null ? log.scrollHeight : to;
}

function showLiveStatus(message, isError) {
  liveStatus.textContent = message;
  liveStatus.classList.toggle('is-error', isError);
}

// Forms marked data-background are sent without leaving the page. Everything else loads it again.
document.addEventListener('submit', (event) => {
  const form = event.target;
  if (!form.matches('form[data-background]')) {
    leaving = true;
    return;
  }
  event.preventDefault();
  const data = new FormData(form);
  const button = event.submitter || form.querySelector('button');
  if (button.name) data.set(button.name, button.value);
  sendForm(form, data);
});

async function sendForm(form, data) {
  if (form.dataset.sending) return false;
  form.dataset.sending = '1';
  try {
    const response = await fetch(form.action, { method: 'POST', body: data, headers: { Accept: 'application/json' } });
    const reply = await response.json();
    if (reply.error) {
      showLiveStatus(reply.error, true);
      refresh();
      return false;
    }
    // The form may have been redrawn while this was on its way.
    const now = live.querySelector(`form[data-key="${CSS.escape(form.dataset.key)}"]`) || form;
    for (const el of fields(now)) {
      const sent = el.type === 'checkbox' ? el.checked === data.has(el.name) : el.value.trim() === String(data.get(el.name)).trim();
      if (!sent) continue; // typed since
      if (el.dataset.keep !== undefined) continue; // a choice for next time too
      if (reply.base) el.defaultValue = el.value; // saved text stays in its box
      else resetField(el);
    }
    if (reply.base) now.elements.base.value = reply.base;
    if (reply.map) { // a new map: look at that one from now on
      const url = new URL(location.href);
      url.searchParams.set('map', reply.map);
      history.replaceState(null, '', url);
    }
    await refresh();
    if (reply.message) showLiveStatus(reply.message, false);
    return true;
  } catch {
    showLiveStatus('That didn’t reach CharKeeper. Try again.', true);
    return false;
  } finally {
    delete form.dataset.sending;
  }
}

document.addEventListener('visibilitychange', () => { if (!document.hidden) refresh(); });
window.addEventListener('pageshow', (event) => {
  if (event.persisted) { // back button: the old page is shown as it was
    leaving = false;
    refresh();
  }
});
scrollChat();
schedule();
