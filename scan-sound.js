/* eSmartLib scan sounds (shared by attendance, borrow and return pages).
 *
 * Browsers block audio until the person has clicked or pressed a key on the
 * page. Scans that arrive from the ESP32 are not clicks, so the page needs ONE
 * click after it is opened. Until then a small banner asks for it.
 * Successful scans use the Apple Pay sound; other feedback uses generated tones.
 */
(function () {
  'use strict';
  if (window.ScanSound) return;

  var ctx = null;
  var banner = null;
  var successAudio = null;
  var successAudioUnlocked = false;
  var script = document.currentScript;
  var successAudioSrc = script && script.src
    ? new URL('assets/applepay.mp3', script.src).href
    : 'assets/applepay.mp3';

  function getSuccessAudio() {
    if (successAudio) return successAudio;
    successAudio = new Audio(successAudioSrc);
    successAudio.preload = 'auto';
    return successAudio;
  }

  function prepareSuccessAudio() {
    var audio = getSuccessAudio();
    audio.muted = true;
    var attempt;
    try { attempt = audio.play(); } catch (e) {
      audio.muted = false;
      return Promise.resolve(false);
    }
    return Promise.resolve(attempt).then(function () {
      audio.pause();
      audio.currentTime = 0;
      audio.muted = false;
      successAudioUnlocked = true;
      refreshBanner();
      return true;
    }, function () {
      audio.muted = false;
      successAudioUnlocked = false;
      refreshBanner();
      return false;
    });
  }

  function getContext() {
    if (ctx) return ctx;
    var AC = window.AudioContext || window.webkitAudioContext;
    if (!AC) return null;
    try { ctx = new AC(); } catch (e) { ctx = null; }
    return ctx;
  }

  function running() { return !!ctx && ctx.state === 'running'; }

  function refreshBanner() {
    if (!banner) return;
    banner.hidden = running() || successAudioUnlocked;
  }

  function unlock() {
    prepareSuccessAudio();
    var c = getContext();
    if (!c) return Promise.resolve(false);
    if (c.state === 'running') { refreshBanner(); return Promise.resolve(true); }
    return c.resume().then(function () {
      // A silent blip makes iOS/Safari treat the context as started.
      try {
        var o = c.createOscillator(), g = c.createGain();
        g.gain.value = 0.0001;
        o.connect(g); g.connect(c.destination);
        o.start(); o.stop(c.currentTime + 0.02);
      } catch (e) { /* ignore */ }
      refreshBanner();
      return running();
    }, function () { refreshBanner(); return false; });
  }

  function tone(freq, start, length, type, volume) {
    var o = ctx.createOscillator(), g = ctx.createGain();
    var t0 = ctx.currentTime + start;
    o.type = type || 'sine';
    o.frequency.setValueAtTime(freq, t0);
    g.gain.setValueAtTime(0.0001, t0);
    g.gain.exponentialRampToValueAtTime(volume || 0.25, t0 + 0.015);
    g.gain.exponentialRampToValueAtTime(0.0001, t0 + length);
    o.connect(g); g.connect(ctx.destination);
    o.start(t0); o.stop(t0 + length + 0.03);
  }

  var SOUNDS = {
    // fallback for successful scans when the Apple Pay sound cannot be played
    ok: function () { tone(659, 0, 0.16); tone(784, 0.13, 0.16); tone(1047, 0.26, 0.34); },
    // ID scanned, waiting for the book: short double blip
    identified: function () { tone(740, 0, 0.12); tone(988, 0.12, 0.18); },
    // rejected scan: low double buzz
    error: function () { tone(220, 0, 0.2, 'square', 0.18); tone(165, 0.22, 0.3, 'square', 0.18); }
  };

  function play(kind) {
    if (kind === 'ok') {
      var audio = getSuccessAudio();
      try {
        audio.currentTime = 0;
        var playback = audio.play();
        if (playback && playback.catch) {
          playback.catch(function () {
            playGenerated(kind);
          });
        }
        return true;
      } catch (e) {
        return playGenerated(kind);
      }
    }
    return playGenerated(kind);
  }

  function playGenerated(kind) {
    var c = getContext();
    if (!c) return false;
    if (c.state !== 'running') {
      c.resume().then(function () { refreshBanner(); if (running()) (SOUNDS[kind] || SOUNDS.ok)(); },
                      refreshBanner);
      refreshBanner();
      return false;
    }
    (SOUNDS[kind] || SOUNDS.ok)();
    return true;
  }

  function buildBanner() {
    if (window.ESLIB_NO_SOUND_BANNER || banner || !document.body) return;
    banner = document.createElement('button');
    banner.type = 'button';
    banner.hidden = true;
    banner.setAttribute('aria-live', 'polite');
    banner.textContent = '🔇 Click here (or anywhere) once to turn on scan sounds';
    banner.style.cssText = 'position:fixed;right:16px;bottom:16px;z-index:2000;padding:10px 16px;' +
      'border:0;border-radius:999px;background:#0f5132;color:#fff;font:600 13px system-ui,sans-serif;' +
      'box-shadow:0 6px 24px rgba(0,0,0,.3);cursor:pointer';
    banner.addEventListener('click', function () { unlock().then(function (ok) { if (ok) play('identified'); }); });
    document.body.appendChild(banner);
    // The context can only be checked after we create it; creating it is allowed before a gesture.
    getContext();
    refreshBanner();
    if (ctx) ctx.addEventListener && ctx.addEventListener('statechange', refreshBanner);
  }

  ['pointerdown', 'mousedown', 'touchstart', 'keydown'].forEach(function (name) {
    document.addEventListener(name, function () { unlock(); }, { passive: true, capture: true });
  });

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', buildBanner);
  else buildBanner();

  window.ScanSound = { unlock: unlock, play: play, isOn: running };
})();
