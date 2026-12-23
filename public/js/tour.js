/*
 * The spotlight tour.
 *
 * Port of lib/core/tour/. Seven steps, the same captions in the same
 * order, hand-built rather than pulled from a library — the same call the
 * Flutter side made, and for the same reason: a coachmark is a rectangle,
 * a scrim and a bubble, and a dependency for that is not worth the weight.
 *
 * Seven steps at most. The ones whose target is not on screen are
 * dropped before the tour starts, so the run is as long as there is
 * something to show.
 *
 * Three things the app learned the hard way and this keeps:
 *   - A target below the fold is scrolled into view BEFORE it is lit,
 *     otherwise the spotlight lands on empty screen.
 *   - The last two steps point at nav tabs, which are fixed, so they must
 *     not be scrolled to.
 *   - A hidden element still answers getBoundingClientRect, with zeros,
 *     so every target is checked for being rendered and not merely
 *     present.
 */
(function () {
  'use strict';

  var STEPS = [
    { id: 'ph', caption: 'This is the sourness of the batch. It falls as the vinegar ferments.' },
    { id: 'temperature', caption: 'The fermentation temperature. Keep it in the green band.' },
    { id: 'acidity', caption: 'Acidity is computed from the pH reading. It is what makes vinegar vinegar.' },
    { id: 'sugar', caption: 'Estimated sugar left, worked out from acidity. Enter the starting reading from the refractometer in Settings.' },
    { id: 'maturity', caption: 'How far along the batch is. The dispenser buttons unlock at 95%.' },
    { id: 'nav-analytics', caption: 'Charts of pH and temperature over the last 24 hours.' },
    { id: 'settings', caption: 'Set the starting sugar reading and the alert thresholds here.' }
  ];

  var SEEN_KEY = 'sukanova_tour_seen_v1';
  var PAD = 8;

  var index = 0;
  var steps = [];
  var scrim = null;
  var hole = null;
  var bubble = null;

  /*
   * The first match that is actually on screen.
   *
   * Two navigations carry the same tour ids — the bottom bar and the
   * sidebar — and only one of them is displayed at any width. The
   * reading tiles are taken out of the layout entirely when the device
   * is offline. querySelector hands back whichever comes first in the
   * document, hidden or not, and a hidden element measures 0x0 at 0,0:
   * that is how a step ended up as a bubble in the top-left corner with
   * nothing lit behind it.
   */
  function target(id) {
    var all = document.querySelectorAll('[data-tour="' + id + '"]');
    for (var i = 0; i < all.length; i++) {
      if (all[i].getClientRects().length > 0) return all[i];
    }
    return null;
  }

  function build() {
    scrim = document.createElement('div');
    scrim.className = 'tour-scrim';
    scrim.setAttribute('role', 'dialog');
    scrim.setAttribute('aria-modal', 'true');
    // The scrim itself is transparent; the hole casts the dark ring, so
    // one element does both the dimming and the cut-out.
    scrim.style.background = 'transparent';

    hole = document.createElement('div');
    hole.className = 'tour-hole';
    scrim.appendChild(hole);

    bubble = document.createElement('div');
    bubble.className = 'tour-bubble';
    bubble.innerHTML =
      '<p></p><div class="row"><span class="step"></span>' +
      '<span class="acts">' +
      '<button type="button" class="btn ghost small" data-tour-skip>Skip</button>' +
      '<button type="button" class="btn small" data-tour-next>Next</button>' +
      '</span></div>';
    scrim.appendChild(bubble);

    document.body.appendChild(scrim);

    bubble.querySelector('[data-tour-next]').addEventListener('click', next);
    bubble.querySelector('[data-tour-skip]').addEventListener('click', finish);
    document.addEventListener('keydown', onKey);
  }

  function onKey(e) {
    if (!scrim) return;
    if (e.key === 'Escape') finish();
    if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); next(); }
  }

  function place() {
    var step = steps[index];
    var el = target(step.id);

    if (!el) { next(); return; }

    var r = el.getBoundingClientRect();

    // The spotlight glides between steps, but the first one has to land
    // where it belongs rather than fly in from 0,0 — which is the top-left
    // corner, and the corner is where a broken step used to strand it.
    var first = hole.getAttribute('data-placed') !== '1';
    if (first) hole.style.transition = 'none';

    hole.style.left = (r.left - PAD) + 'px';
    hole.style.top = (r.top - PAD) + 'px';
    hole.style.width = (r.width + PAD * 2) + 'px';
    hole.style.height = (r.height + PAD * 2) + 'px';

    if (first) {
      hole.getBoundingClientRect(); // flush, so 'none' covers the jump above
      hole.style.transition = '';
      hole.setAttribute('data-placed', '1');
    }

    bubble.querySelector('p').textContent = step.caption;
    bubble.querySelector('.step').textContent = (index + 1) + ' / ' + steps.length;
    bubble.querySelector('[data-tour-next]').textContent =
      index === steps.length - 1 ? 'Done' : 'Next';

    // Above the target when there is no room below it, so the bubble is
    // never pushed off the bottom of a short viewport.
    var below = r.bottom + 16;
    var fitsBelow = below + 150 < window.innerHeight;
    bubble.style.left = Math.max(16, Math.min(r.left, window.innerWidth - 336)) + 'px';
    bubble.style.top = (fitsBelow ? below : Math.max(16, r.top - 170)) + 'px';
  }

  function show() {
    var step = steps[index];
    var el = target(step.id);
    if (!el) { next(); return; }

    // Both navigations are fixed to the viewport; scrolling to one does
    // nothing useful and can jerk the page. Only scroll in-page targets.
    var fixed = el.closest('.nav, .sidenav') !== null;
    if (!fixed) {
      el.scrollIntoView({ behavior: 'smooth', block: 'center' });
      // Let the smooth scroll land before measuring, or the hole is
      // positioned against the pre-scroll rect.
      window.setTimeout(place, 320);
    } else {
      place();
    }
  }

  function next() {
    if (index >= steps.length - 1) { finish(); return; }
    index += 1;
    show();
  }

  function finish() {
    document.removeEventListener('keydown', onKey);
    window.removeEventListener('resize', place);
    document.documentElement.classList.remove('tour-open');
    if (scrim) { scrim.remove(); scrim = null; }
    try { window.localStorage.setItem(SEEN_KEY, '1'); } catch (e) { /* private mode */ }
  }

  function start() {
    // Decide the running order once, here. A step whose target is not on
    // screen is not a step — an offline device has no reading tiles, so
    // the first four have nothing to point at — and the counter has to
    // read 1 / 3 rather than 1 / 7 when that is what the tour is.
    steps = STEPS.filter(function (s) { return target(s.id) !== null; });
    if (steps.length === 0) return;

    index = 0;
    build();

    // The page stops being scrollable for the duration. The tour decides
    // what you are looking at, step by step, and it has already scrolled
    // the target into the middle of the screen — scrolling away from it
    // leaves the spotlight pointing at something off-screen, because the
    // hole is positioned once per step and not on every frame.
    //
    // Its own scrolling still works: overflow:hidden stops the user, not
    // scrollIntoView.
    document.documentElement.classList.add('tour-open');

    show();
    window.addEventListener('resize', place);
  }

  function init() {
    var host = document.querySelector('[data-tour-host]');

    // Bind the buttons FIRST, and bind every one of them.
    //
    // Two bugs lived here. The old code returned early when there was no
    // tour host, so on Analytics and Settings — which have no host — the
    // button was never wired at all. And it used querySelector, which
    // takes only the first match: on a desktop that is the dashboard
    // header's button, which is display:none at that width, so the
    // sidebar button the user can actually see got nothing.
    var buttons = document.querySelectorAll('[data-tour-start]');
    for (var i = 0; i < buttons.length; i++) {
      buttons[i].addEventListener('click', function (e) {
        e.preventDefault();

        // The tour points at dashboard cards. From anywhere else there is
        // nothing to light up, so go there and start on arrival.
        if (!document.querySelector('[data-tour-host]')) {
          var to = this.getAttribute('data-tour-href');
          if (to) { window.location.href = to; }
          return;
        }
        start();
      });
    }

    if (!host) return;

    // ?tour=1 is how the button on another page asks for the tour once
    // the dashboard has loaded.
    var asked = window.location.search.indexOf('tour=1') !== -1;
    var forced = host.getAttribute('data-tour-replay') === '1' || asked;

    var seen = false;
    try { seen = window.localStorage.getItem(SEEN_KEY) === '1'; } catch (e) { seen = false; }

    if (forced) {
      try { window.localStorage.removeItem(SEEN_KEY); } catch (e) { /* ignore */ }
      seen = false;
    }

    // Only once the first reading has landed. Started any earlier and the
    // spotlight lands on cards still showing dashes.
    if (!seen && host.getAttribute('data-has-reading') === '1') {
      window.setTimeout(start, 600);
    }
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
