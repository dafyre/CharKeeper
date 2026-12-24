// Shows roll times in the reader's own time zone. Without this they read as UTC.
'use strict';

function showLocalTimes() {
  const format = new Intl.DateTimeFormat(undefined, { month: 'short', day: 'numeric', hour: 'numeric', minute: '2-digit' });
  for (const el of document.querySelectorAll('time[datetime]')) {
    el.textContent = format.format(new Date(el.dateTime));
  }
}

showLocalTimes();
