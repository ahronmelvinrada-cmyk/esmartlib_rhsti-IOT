/*
 * eSmartLib live scan feedback.
 *
 * Shows a big on-screen message (and a short beep) whenever the ESP32/GM65
 * scanner records a Time-In, Time-Out, borrow or return, and whether it was
 * accepted or denied. Self-contained: it needs no CSS or library from the site.
 *
 * Add before </body> of a page (the file sits next to attendance.php):
 *   <script src="scan-feedback.js" data-reload-modes="attendance" defer></script>
 *
 * Optional attributes:
 *   data-reload-modes="attendance,borrow,return"  reload the page after a successful scan of these modes
 *                                                  so the tables show the new record
 *   data-sound="off"                               no beep
 *   data-endpoint="api/scan_events.php"            custom feed URL
 */
(function () {
  'use strict';

  var script = document.currentScript;
  var endpoint = script && script.dataset.endpoint
    ? new URL(script.dataset.endpoint, location.href).href
    : new URL('api/scan_events.php', script ? script.src : location.href).href;
  var reloadModes = ((script && script.dataset.reloadModes) || '')
    .split(',').map(function (s) { return s.trim(); }).filter(Boolean);
  var soundOn = !(script && script.dataset.sound === 'off');

  var POLL_MS = 1500;      // how often to ask for new scans
  var TOAST_MS = 6000;     // how long a message stays visible
  var MAX_AGE_S = 30;      // ignore events older than this (e.g. tab was in the background)
  var KEY_SINCE = 'eslib_scan_since';
  var KEY_TOAST = 'eslib_scan_toast';

  var since = 0;
  var stopped = false;
  var audioCtx = null;

  // ---------- styles + container ----------
  function ensureContainer() {
    var box = document.getElementById('eslib-toasts');
    if (box) return box;

    var style = document.createElement('style');
    style.textContent =
      '#eslib-toasts{position:fixed;top:16px;right:16px;z-index:99999;display:flex;flex-direction:column;gap:10px;' +
      'max-width:min(420px,calc(100vw - 32px));pointer-events:none;font-family:system-ui,-apple-system,"Segoe UI",sans-serif}' +
      '.eslib-toast{pointer-events:auto;border-radius:12px;padding:14px 16px;color:#fff;border-left:6px solid rgba(255,255,255,.55);' +
      'box-shadow:0 8px 24px rgba(0,0,0,.25);animation:eslib-in .2s ease-out}' +
      '.eslib-toast.ok{background:#15803d}.eslib-toast.info{background:#1d4ed8}' +
      '.eslib-toast.denied{background:#b91c1c}.eslib-toast.error{background:#92400e}' +
      '.eslib-toast b{display:block;font-size:13px;letter-spacing:.06em;text-transform:uppercase;opacity:.9;margin-bottom:4px}' +
      '.eslib-toast span{display:block;font-size:17px;font-weight:600;line-height:1.3;word-break:break-word}' +
      '@keyframes eslib-in{from{transform:translateY(-8px);opacity:0}to{transform:none;opacity:1}}';
    document.head.appendChild(style);

    box = document.createElement('div');
    box.id = 'eslib-toasts';
    box.setAttribute('role', 'status');
    box.setAttribute('aria-live', 'polite');
    document.body.appendChild(box);
    return box;
  }

  function titleFor(ev) {
    if (ev.status === 'ok' && ev.action === 'identified') return 'ID na-scan';
    if (ev.status === 'ok') {
      return { 'in': 'Time-In', 'out': 'Time-Out', 'borrow': 'Pahiram', 'return': 'Isauli' }[ev.action] || 'OK';
    }
    var mode = { attendance: 'Attendance', borrow: 'Pahiram', 'return': 'Isauli' }[ev.mode] || 'Scan';
    return mode + (ev.status === 'denied' ? ' - hindi tinanggap' : ' - may problema');
  }

  function classFor(ev) {
    if (ev.status === 'ok') return ev.action === 'identified' ? 'info' : 'ok';
    return ev.status === 'denied' ? 'denied' : 'error';
  }

  function showToast(ev, ms) {
    var box = ensureContainer();
    while (box.children.length >= 4) box.removeChild(box.firstChild);

    var toast = document.createElement('div');
    toast.className = 'eslib-toast ' + classFor(ev);
    var title = document.createElement('b');
    title.textContent = titleFor(ev);          // textContent: titles/names can never inject HTML
    var text = document.createElement('span');
    text.textContent = ev.message;
    toast.appendChild(title);
    toast.appendChild(text);
    box.appendChild(toast);

    setTimeout(function () {
      if (toast.parentNode) toast.parentNode.removeChild(toast);
    }, ms || TOAST_MS);
  }

  // ---------- sound ----------
  function unlockAudio() {
    try {
      audioCtx = audioCtx || new (window.AudioContext || window.webkitAudioContext)();
      if (audioCtx.state === 'suspended') audioCtx.resume();
    } catch (e) { /* no sound available */ }
  }
  document.addEventListener('pointerdown', unlockAudio, { once: true });
  document.addEventListener('keydown', unlockAudio, { once: true });

  function beep(ok) {
    if (!soundOn || !audioCtx || audioCtx.state !== 'running') return;
    try {
      var notes = ok ? [[880, 0.12]] : [[220, 0.15], [220, 0.15]];
      var t = audioCtx.currentTime;
      notes.forEach(function (n, i) {
        var osc = audioCtx.createOscillator();
        var gain = audioCtx.createGain();
        var start = t + i * 0.22;
        osc.frequency.value = n[0];
        osc.connect(gain);
        gain.connect(audioCtx.destination);
        gain.gain.setValueAtTime(0.15, start);
        gain.gain.exponentialRampToValueAtTime(0.001, start + n[1]);
        osc.start(start);
        osc.stop(start + n[1] + 0.02);
      });
    } catch (e) { /* ignore */ }
  }

  // ---------- events ----------
  function handleEvent(ev) {
    since = Math.max(since, ev.id);
    sessionStorage.setItem(KEY_SINCE, String(since));

    var scanEvent = new CustomEvent('eslib-scan-event', {
      detail: ev,
      cancelable: true
    });
    window.dispatchEvent(scanEvent);
    if (scanEvent.defaultPrevented) return;
    if (ev.age > MAX_AGE_S) return;

    showToast(ev);
    beep(ev.status === 'ok');

    var needsReload = ev.status === 'ok' && ev.action !== 'identified' &&
      reloadModes.indexOf(ev.mode) !== -1;
    if (needsReload) {
      // Keep the message visible after the reload.
      sessionStorage.setItem(KEY_TOAST, JSON.stringify({ ev: ev, until: Date.now() + TOAST_MS }));
      setTimeout(function () { location.reload(); }, 700);
    }
  }

  function restorePendingToast() {
    try {
      var saved = JSON.parse(sessionStorage.getItem(KEY_TOAST) || 'null');
      sessionStorage.removeItem(KEY_TOAST);
      if (saved && saved.until > Date.now()) showToast(saved.ev, saved.until - Date.now());
    } catch (e) { /* ignore */ }
  }

  async function poll() {
    if (stopped) return;
    try {
      if (!document.hidden) {
        var res = await fetch(endpoint + '?since=' + since, { cache: 'no-store', credentials: 'same-origin' });
        if (res.status === 403) {
          stopped = true;
          console.warn('[scan-feedback] feed is only available on the PC that runs Apache.');
          return;
        }
        if (res.ok) {
          var data = await res.json();
          if (typeof data.latest_id === 'number' && data.latest_id < since) since = data.latest_id;
          (data.events || []).forEach(handleEvent);
        }
      }
    } catch (e) { /* Apache busy or offline: try again */ }
    setTimeout(poll, POLL_MS);
  }

  async function start() {
    restorePendingToast();

    var saved = parseInt(sessionStorage.getItem(KEY_SINCE) || '', 10);
    if (isFinite(saved)) {
      since = saved;
    } else {
      try {
        var res = await fetch(endpoint + '?init=1', { cache: 'no-store', credentials: 'same-origin' });
        if (res.ok) since = (await res.json()).latest_id || 0;
      } catch (e) { since = 0; }
      sessionStorage.setItem(KEY_SINCE, String(since));
    }
    poll();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', start);
  } else {
    start();
  }
})();
