/* eSmartLib auto-mode (attendance.php, borrow.php, return.php).
 *   <script src="scan-mode.js" data-mode="borrow" defer></script>
 * Tells api/scan_mode.php which mode this page needs; scan-bridge.py then switches the
 * ESP32 to it. Runs when the page opens and again whenever this tab is brought back to
 * the front, so the page you are looking at is the one the scanner works for.
 */
(function () {
  'use strict';
  var script = document.currentScript;
  var MODE = (script && script.getAttribute('data-mode')) || '';
  var URL_ = (script && script.getAttribute('data-url')) || 'api/scan_mode.php';
  if (!MODE) return;

  var busy = false;
  var first = true;   // the first claim (page just opened) forces the ESP32 to re-apply the mode

  function announce(ok, detail) {
    try {
      window.dispatchEvent(new CustomEvent('eslib-mode-set', { detail: { ok: ok, mode: MODE, message: detail || '' } }));
    } catch (e) { /* ignore */ }
  }

  function claim() {
    if (busy || document.hidden) return;
    busy = true;
    fetch(URL_, {
      method: 'POST',
      credentials: 'same-origin',
      cache: 'no-store',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded', Accept: 'application/json' },
      body: 'mode=' + encodeURIComponent(MODE) + (first ? '&force=1' : '')
    })
      .then(function (r) { return r.json(); })
      .then(function (j) { if (j && j.ok) first = false; announce(!!(j && j.ok), j && j.message); })
      .catch(function () { announce(false, 'Could not reach the server.'); })
      .then(function () { busy = false; });
  }

  document.addEventListener('visibilitychange', claim);
  window.addEventListener('focus', claim);
  window.ScanMode = { claim: claim, mode: MODE };

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', claim);
  else claim();
})();
