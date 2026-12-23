/*
 * Live readings.
 *
 * The phone holds a Firebase socket and gets pushed a new reading. A
 * server-rendered page cannot, so it asks: this polls /live on the
 * device's own reporting interval and swaps the values in place, which
 * keeps the dashboard feeling live without a full reload.
 *
 * Every string and colour it writes was decided in PHP by FriendlyText.
 * Nothing here re-derives a threshold — a second copy of sournessStatus()
 * in JavaScript would be a second thing to keep in step with the firmware.
 */
(function () {
  'use strict';

  function init() {
    var root = document.querySelector('[data-live]');
    if (!root) return;

    var seconds = parseInt(root.getAttribute('data-poll-seconds'), 10);
    if (!seconds || seconds < 3) seconds = 3;

    var url = root.getAttribute('data-live-url');
    var failures = 0;

    function set(name, value) {
      var el = root.querySelector('[data-field="' + name + '"]');
      if (el && value !== null && value !== undefined) el.textContent = value;
    }

    // The ring's circumference: 2πr with r = 16, matching the viewBox the
    // tile partial draws. Changing one without the other leaves the arc
    // over- or under-shooting the track.
    var RING = 100.53;

    /** Writes one tile from the server's own view of it. */
    function paintTile(el, t) {
      if (!el || !t) return;

      // --c carries the colour to the icon, the ring and the value at
      // once. Offline, it is dropped so the .off rule's grey applies.
      el.classList.toggle('off', !t.on);
      el.classList.toggle('filled', !!t.filled && !!t.on);
      if (t.on) {
        el.style.setProperty('--c', t.color);
      } else {
        el.style.removeProperty('--c');
      }

      var value = el.querySelector('.value');
      var caption = el.querySelector('.caption');
      if (value) value.textContent = t.value;
      if (caption) caption.textContent = t.caption;

      var ring = el.querySelector('.ring');
      if (ring) {
        var arc = ring.querySelector('.arc');
        var label = ring.querySelector('.ring-label');
        ring.classList.toggle('empty', !(t.ring > 0));
        if (arc) arc.setAttribute('stroke-dashoffset', (RING * (1 - t.ring)).toFixed(2));
        if (label) label.textContent = Math.round(t.ring * 100) + '%';
      }
    }

    function tick() {
      fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
        .then(function (r) {
          // A 401/302 means the session died; a reload lands on the login
          // page rather than leaving stale numbers on screen forever.
          if (r.status === 401 || r.redirected) { window.location.reload(); return null; }
          return r.json();
        })
        .then(function (d) {
          if (!d || !d.ok || !d.hasReading) return;
          failures = 0;

          // ── Things that must track the device going away ─────────────
          // These run before the readings gate below, because they are
          // exactly what has to change when the device drops off.

          var pill = root.querySelector('[data-field="status-pill"]');
          if (pill) {
            pill.className = 'status-pill ' + (d.online ? 'live' : 'offline');
            var label = pill.querySelector('.label');
            if (label) label.textContent = d.online ? 'Live' : 'Offline';
          }

          var badge = document.querySelector('[data-field="unread"]');
          if (badge) {
            if (d.unread > 0) {
              badge.textContent = d.unread > 99 ? '99+' : String(d.unread);
              badge.hidden = false;
            } else {
              badge.hidden = true;
            }
          }

          // The lock is the firmware's answer, not ours — it is reported,
          // never decided here.
          var lock = root.querySelector('[data-field="lock"]');
          if (lock) {
            var ready = d.readyForBottling;
            var pct = d.readinessPercent.toFixed(0);
            lock.className = 'lock-card ' + (d.online ? (ready ? 'unlocked' : 'locked') : 'unknown');
            var lt = lock.querySelector('h4');
            var lp = lock.querySelector('p');
            if (!d.online) {
              if (lt) lt.textContent = 'Dispenser locked';
              if (lp) lp.textContent = 'Waiting for a pH reading from the device.';
            } else if (lt && lp) {
              lt.textContent = ready ? 'Dispenser unlocked' : 'Dispenser locked';
              lp.textContent = ready
                ? 'The batch is ' + pct + '% ready. The buttons on the dispenser will work.'
                : 'The batch is ' + pct + '% ready. The buttons stay off until 95%.';
            }
          }

          // ── The tiles ────────────────────────────────────────────────
          // A reading describes right now, so when the device stops
          // reporting the tile empties rather than keeping yesterday's
          // value on screen. PHP has already turned that into an em dash,
          // a "No reading" caption and an empty ring; nothing is decided
          // here.
          if (d.tiles) {
            Object.keys(d.tiles).forEach(function (key) {
              paintTile(root.querySelector('[data-tile="' + key + '"]'), d.tiles[key]);
            });
          }

          // ── The hero ─────────────────────────────────────────────────
          // Progress needs a connected device, not just a reading in the
          // database, so the card swaps to its "no progress" half the
          // moment the device drops off rather than leaving the figure it
          // had reached on screen.
          var progress = root.querySelector('[data-field="progress"]');
          var noProgress = root.querySelector('[data-field="no-progress"]');
          if (progress) progress.hidden = !d.hasProgress;
          if (noProgress) noProgress.hidden = !!d.hasProgress;

          set('noProgress', d.text.noProgress);
          set('noProgressIcon', d.text.noProgressIcon);
          set('noProgressWhy', d.text.noProgressWhy);

          set('maturityPercent', d.maturityPercent.toFixed(0));
          set('headline', d.text.headline);
          set('headlineIcon', d.text.headlineIcon);
          set('advice', d.text.advice);
          set('stage', d.stage);

          var fill = root.querySelector('[data-field="maturityFill"]');
          if (fill) {
            fill.style.width = Math.max(0, Math.min(100, d.maturityPercent)) + '%';
            fill.style.background = d.text.maturityColor;
          }
        })
        .catch(function () {
          // Back off after repeated failures rather than hammering a
          // Firebase project that is clearly not answering.
          failures += 1;
        })
        .finally(function () {
          var delay = seconds * 1000 * (failures > 3 ? 4 : 1);
          window.setTimeout(tick, delay);
        });
    }

    window.setTimeout(tick, seconds * 1000);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
