/* eSmartLib borrow / return live scan feedback.
 *
 * Used by borrow.php and return.php:  <script src="scan-tx.js" data-mode="borrow" defer></script>
 * It polls api/scan_feed.php (rows written by api/scan.php for the GM65/ESP32 scanner) and
 * shows the borrower card, popup, sound and the new history row. It does not need
 * scan-feedback.js. Pages also use window.ScanTx for the manual (keyboard) fallback.
 */
(function () {
  'use strict';

  var script = document.currentScript;
  var MODE = (script && script.getAttribute('data-mode')) || 'borrow';
  var FEED = (script && script.getAttribute('data-feed')) || 'api/scan_feed.php';
  var POLL_MS = 900;
  var BORROWER_WINDOW_MS = 30000;   // same window the ESP32 keeps the ID for
  var MAX_EVENT_AGE_S = 60;         // ignore anything older (page opened late)

  var isBorrow = MODE === 'borrow';
  var state = { borrower: null, expiry: null, lastId: null, popupTimer: null };

  function $(id) { return document.getElementById(id); }
  function sound(kind) { if (window.ScanSound) window.ScanSound.play(kind); }
  function unlock() { if (window.ScanSound) window.ScanSound.unlock(); }

  // ---- styles (only what borrow.php / return.php do not already define) ----
  var css = '' +
    '.tx-pop[hidden]{display:none}' +
    '.tx-pop{position:fixed;inset:0;z-index:1000;display:grid;place-items:center;padding:20px;background:rgba(8,24,15,.62);backdrop-filter:blur(4px)}' +
    '.tx-card{width:min(100%,420px);padding:28px 24px;text-align:center;background:var(--card,#fff);color:var(--ink,#16231b);border:1px solid var(--line,#dfe8e2);border-radius:24px;box-shadow:0 24px 80px rgba(0,0,0,.3);animation:tx-in .22s ease-out}' +
    '.tx-ico{width:64px;height:64px;margin:0 auto 12px;border-radius:50%;display:grid;place-items:center;font-size:32px;font-weight:800;color:#fff;background:#10b981}' +
    '.tx-card.info .tx-ico{background:#2a7fd4}' +
    '.tx-card.bad .tx-ico{background:#dc2f3f}' +
    '.tx-card h2{margin:0 0 6px;font-size:23px}' +
    '.tx-card.bad h2{color:#dc2f3f}' +
    '.tx-card p{margin:0 0 14px;color:var(--mute,#64756b)}' +
    '.tx-who{display:flex;align-items:center;gap:14px;justify-content:center;margin:0 0 12px;text-align:left}' +
    '.tx-who[hidden]{display:none}' +
    '.tx-av{width:68px;height:68px;border-radius:20px;overflow:hidden;flex:none;display:grid;place-items:center;font-size:26px;font-weight:800;color:#fff;background:linear-gradient(135deg,#2a9d5c,var(--g,#0f7a43))}' +
    '.tx-av img{width:100%;height:100%;object-fit:cover}' +
    '.tx-who strong{display:block;font-size:18px;overflow-wrap:anywhere}' +
    '.tx-who span{display:block;font-size:13px;color:var(--mute,#64756b)}' +
    '.tx-detail{display:block;margin:0 0 6px;font-size:17px;font-weight:800;overflow-wrap:anywhere}' +
    '.tx-btn{margin-top:14px;width:100%;padding:11px;border:0;border-radius:12px;background:var(--g,#0f7a43);color:#fff;font-weight:700;cursor:pointer}' +
    '.tx-live{margin:8px 0 0;text-align:center;font-size:12px;color:var(--mute,#64756b)}' +
    '.tx-live.bad{color:#dc2f3f;font-weight:700}' +
    '.tx-live.warn{color:#b45309;font-weight:700}' +
    '@keyframes tx-in{from{opacity:0;transform:translateY(12px) scale(.97)}to{opacity:1;transform:none}}' +
    /* who-card + steps (return.php did not have these) */
    '.pg .steps{display:flex;justify-content:center;gap:10px;flex-wrap:wrap;margin:0 0 18px}' +
    '.pg .step{display:inline-flex;align-items:center;gap:10px;padding:8px 16px 8px 8px;border-radius:999px;background:#f1f5f3;color:var(--mute);font-weight:700;font-size:13px;transition:all .3s}' +
    '.pg .step i{width:26px;height:26px;border-radius:50%;background:#dfe8e2;color:var(--mute);display:grid;place-items:center;font-style:normal;font-size:13px}' +
    '.pg .step.on{background:var(--leaf);color:var(--gd)}' +
    '.pg .step.on i{background:var(--g);color:#fff}' +
    '.pg .step.done i{background:#10b981;color:#fff}' +
    '.pg .whocard{display:flex;align-items:center;gap:16px;flex-wrap:wrap}' +
    '.pg .av{width:56px;height:56px;border-radius:18px;background:linear-gradient(135deg,#2a9d5c,var(--g));color:#fff;display:grid;place-items:center;font-size:22px;font-weight:800;flex:none;overflow:hidden}' +
    '.pg .av img{width:100%;height:100%;object-fit:cover}' +
    '.pg .av.off{background:#e3eae5;color:var(--mute)}' +
    '.pg .whocard .nm{font-size:18px;font-weight:800;letter-spacing:-.02em;line-height:1.2}' +
    '.pg .whocard .sub{color:var(--mute);font-size:13px;margin-top:2px}' +
    '.pg .loans{margin-left:auto;text-align:center;background:var(--leaf);border-radius:16px;padding:10px 20px}' +
    '.pg .loans b{display:block;font-size:26px;line-height:1;font-weight:800;color:var(--gd)}' +
    '.pg .loans small{color:var(--mute);font-size:12px;font-weight:600}';
  var style = document.createElement('style');
  style.textContent = css;
  document.head.appendChild(style);

  // ---- helpers ----
  function el(tag, className, text) {
    var e = document.createElement(tag);
    if (className) e.className = className;
    if (text != null) e.textContent = text;
    return e;
  }
  function photoOk(p) {
    return typeof p === 'string' && /^uploads\/(students|teachers)\/[A-Za-z0-9._-]+$/.test(p);
  }
  function avatar(cls, name, photo) {
    var a = el('div', cls);
    if (photoOk(photo)) {
      var img = document.createElement('img');
      img.src = photo;
      img.alt = name || '';
      a.appendChild(img);
    } else {
      a.textContent = (name || '?').trim().charAt(0).toUpperCase() || '?';
    }
    return a;
  }

  // ---- popup ----
  var pop = null;
  function ensurePopup() {
    if (pop) return pop;
    pop = el('div', 'tx-pop');
    pop.hidden = true;
    pop.setAttribute('role', 'dialog');
    pop.setAttribute('aria-modal', 'true');
    pop.addEventListener('click', function (e) { if (e.target === pop) closePopup(); });
    document.body.appendChild(pop);
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closePopup(); });
    return pop;
  }
  function closePopup() {
    if (state.popupTimer) clearTimeout(state.popupTimer);
    state.popupTimer = null;
    if (pop) pop.hidden = true;
    var scan = $('scan');
    if (scan) scan.focus();
  }
  /* opts: kind ok|info|bad, title, message, name, id, meta, photo, detail, detail2 */
  function popup(opts) {
    var p = ensurePopup();
    var kind = opts.kind || 'ok';
    var card = el('div', 'tx-card ' + kind);
    card.appendChild(el('div', 'tx-ico', kind === 'bad' ? '✕' : (kind === 'info' ? '👤' : '✓')));
    card.appendChild(el('h2', '', opts.title || ''));
    if (opts.message) card.appendChild(el('p', '', opts.message));
    if (opts.name) {
      var who = el('div', 'tx-who');
      who.appendChild(avatar('tx-av', opts.name, opts.photo));
      var copy = el('div');
      copy.appendChild(el('strong', '', opts.name));
      if (opts.id) copy.appendChild(el('span', '', opts.id));
      if (opts.meta) copy.appendChild(el('span', '', opts.meta));
      who.appendChild(copy);
      card.appendChild(who);
    }
    if (opts.detail) card.appendChild(el('strong', 'tx-detail', opts.detail));
    if (opts.detail2) card.appendChild(el('p', '', opts.detail2));
    var btn = el('button', 'tx-btn', 'Continue scanning');
    btn.type = 'button';
    btn.addEventListener('click', closePopup);
    card.appendChild(btn);
    p.replaceChildren(card);
    p.hidden = false;
    if (state.popupTimer) clearTimeout(state.popupTimer);
    state.popupTimer = setTimeout(closePopup, kind === 'bad' ? 3800 : (kind === 'info' ? 2200 : 3000));
  }

  // ---- steps + who card ----
  function steps(identified) {
    var s1 = $('s1'), s2 = $('s2');
    if (!s1 || !s2) return;
    s1.className = 'step' + (identified ? ' done' : ' on');
    s2.className = 'step' + (identified ? ' on' : '');
  }
  function renderEmpty() {
    var who = $('who');
    if (!who) return;
    var card = el('div', 'whocard');
    card.appendChild(el('div', 'av off', '?'));
    var t = el('div');
    t.appendChild(el('div', 'nm', isBorrow ? 'No borrower scanned yet.' : 'No one identified yet.'));
    t.appendChild(el('div', 'sub', 'Scan a student QR or teacher pass to begin.'));
    card.appendChild(t);
    who.replaceChildren(card);
  }
  function renderWho(d) {
    var who = $('who');
    if (!who) return;
    var card = el('div', 'whocard');
    card.appendChild(avatar('av', d.borrower_name, d.photo));
    var t = el('div');
    t.appendChild(el('div', 'nm', d.borrower_name || ''));
    t.appendChild(el('div', 'sub', (d.borrower_type === 'teacher' ? 'Teacher pass · ' : 'Student ID · ') + (d.borrower_no || '')));
    card.appendChild(t);
    var loans = el('div', 'loans');
    loans.appendChild(el('b', '', String(d.active == null ? 0 : d.active)));
    loans.appendChild(el('small', '', 'Active loans'));
    card.appendChild(loans);
    who.replaceChildren(card);
  }
  function armExpiry() {
    if (state.expiry) clearTimeout(state.expiry);
    state.expiry = setTimeout(function () {
      clearBorrower();
      setLive('ID timed out after 30 seconds. Scan the student/teacher QR again.', 'warn');
    }, BORROWER_WINDOW_MS);
  }
  function setBorrower(d) {
    state.borrower = d;
    renderWho(d);
    steps(true);
    armExpiry();
  }
  function clearBorrower() {
    state.borrower = null;
    if (state.expiry) clearTimeout(state.expiry);
    state.expiry = null;
    renderEmpty();
    steps(false);
  }

  // ---- live status line ----
  function setLive(text, level) {
    var line = $('tx-live');
    if (!line) return;
    line.textContent = text;
    line.className = 'tx-live' + (level ? ' ' + level : '');
  }
  var READY = 'Live: waiting for the ESP32 scanner (' + MODE + ' mode).';
  function modeHint(espMode) {
    if (espMode && espMode !== MODE) {
      setLive('The ESP32 is still in ' + espMode + ' mode. It should switch to ' + MODE +
        ' by itself; if not, check that scan-bridge.py is running, or press the BOOT button.', 'warn');
    } else {
      setLive(READY);
    }
  }

  // ---- history table ----
  function addHistoryRow(values, pillClass) {
    var body = $('history-rows');
    if (!body) return;
    var empty = body.querySelector('td[colspan]');
    if (empty) empty.parentElement.remove();
    var row = document.createElement('tr');
    values.forEach(function (v, i) {
      var cell = document.createElement('td');
      if (i === values.length - 1) {
        cell.appendChild(el('span', 'pill ' + pillClass, v));
      } else {
        cell.textContent = v;
        if (i === 3 || i === 4) cell.className = 'muted';
      }
      row.appendChild(cell);
    });
    body.insertBefore(row, body.firstChild);
    var badge = $('history-count');
    if (badge) {
      var n = body.querySelectorAll('tr').length;
      badge.textContent = n + ' record' + (n === 1 ? '' : 's');
    }
  }

  // ---- event handling ----
  function borrowerLabel(d) {
    return (d.borrower_type === 'teacher' ? 'Teacher pass · ' : 'Student ID · ') + (d.borrower_no || '');
  }
  function meta(d) {
    var parts = [];
    if (d.grade || d.section) parts.push((d.grade + ' ' + d.section).trim());
    if (d.active != null) parts.push(d.active + ' active loan' + (d.active === 1 ? '' : 's'));
    return parts.join(' · ');
  }

  function onEvent(e) {
    var d = e.data || {};
    if (e.mode !== MODE) { modeHint(e.mode); return; }
    if (e.age > MAX_EVENT_AGE_S) return;
    setLive(READY);

    if (e.status === 'ok' && e.action === 'identified') {
      setBorrower(d);
      sound('identified');
      popup({
        kind: 'info',
        title: isBorrow ? 'Borrower identified' : 'Returner identified',
        message: isBorrow ? 'Now scan the book QR.' : 'Now scan the QR of the book being returned.',
        name: d.borrower_name, id: borrowerLabel(d), meta: meta(d), photo: d.photo
      });
      return;
    }

    if (e.status === 'ok' && e.action === MODE) {
      if (d.borrower_name) { d.active = d.active == null ? 0 : d.active; setBorrower(d); }
      sound('ok');
      if (isBorrow) {
        addHistoryRow([d.borrower_no, d.borrower_name + ' (' + (d.borrower_type === 'teacher' ? 'Teacher' : 'Student') + ')',
          d.title, d.borrowed_display, d.due_display || '—', '—', 'Borrowed'], 'out');
        popup({
          kind: 'ok', title: 'Book borrowed', message: 'Loan recorded successfully.',
          name: d.borrower_name, id: borrowerLabel(d), meta: meta(d), photo: d.photo,
          detail: d.title, detail2: d.due_display ? 'Due ' + d.due_display : 'No due date'
        });
      } else {
        addHistoryRow([d.borrower_no, d.borrower_name + ' (' + (d.borrower_type === 'teacher' ? 'Teacher' : 'Student') + ')',
          d.title, d.borrowed_display, d.due_display || '—', d.returned_display, d.late ? 'Late' : 'On time'],
          d.late ? 'late' : 'ok');
        popup({
          kind: 'ok', title: 'Book returned', message: d.late ? 'Returned after the due date.' : 'Return recorded successfully.',
          name: d.borrower_name, id: borrowerLabel(d), meta: meta(d), photo: d.photo,
          detail: d.title
        });
      }
      return;
    }

    // denied or error
    sound('error');
    // The ESP32 forgets the ID in these cases, so the card must too.
    if (e.action === 'borrower' || e.action === 'inactive' || /^Unknown student or teacher/.test(e.message || '')) {
      clearBorrower();
    }
    popup({
      kind: 'bad',
      title: e.action === 'borrower' ? 'Scan the ID first' : 'Scan not accepted',
      message: e.message || 'The scan could not be processed.'
    });
  }

  // ---- polling ----
  function poll() {
    var url = FEED + (state.lastId === null ? '?init=1' : '?after=' + state.lastId);
    fetch(url, { credentials: 'same-origin', cache: 'no-store', headers: { Accept: 'application/json' } })
      .then(function (r) { return r.json(); })
      .then(function (j) {
        if (!j || !j.ok) throw new Error('bad feed');
        if (state.lastId === null) {
          state.lastId = j.last_id | 0;
          setLive(READY);
        } else {
          if ((j.last_id | 0) < state.lastId) state.lastId = j.last_id | 0;   // database was reset
          (j.events || []).forEach(function (ev) {
            if (ev.id > state.lastId) state.lastId = ev.id;
            try { onEvent(ev); } catch (err) { console.error('scan event failed', err, ev); }
          });
        }
        if ($('tx-live') && $('tx-live').classList.contains('bad')) setLive(READY);
      })
      .catch(function () {
        setLive('Cannot reach the server or you are signed out. Reload this page.', 'bad');
      })
      .then(function () { setTimeout(poll, POLL_MS); });
  }

  window.ScanTx = {
    popup: popup,
    sound: sound,
    unlock: unlock,
    setBorrower: setBorrower,
    clearBorrower: clearBorrower
  };

  window.addEventListener('eslib-mode-set', function (e) {
    var d = e.detail || {};
    if (d.ok) setLive('Scanner set to ' + MODE + ' mode (via scan-bridge.py). ' + READY.replace(/^Live: /, ''));
    else setLive('Could not switch the scanner mode automatically (' + (d.message || 'unknown error') +
      '). Press the ESP32 BOOT button instead.', 'warn');
  });

  function start() {
    setLive('Connecting to the scanner feed...');
    poll();
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
  else start();
})();
