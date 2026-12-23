/*
 * The curved bottom nav bar.
 *
 * Port of lib/core/widgets/curved_nav_bar.dart. The Flutter version draws
 * the bar with a CustomPainter and four cubic Beziers; this draws the same
 * four cubics into an SVG path. The constants are the same ones, and they
 * are the whole reason this is not just a rounded rectangle:
 *
 *   circle 52px, so the raise is 26px and the circle's centre sits ON the
 *   bar's top edge. The notch is cut at radius 26 + 6 = 32 around that
 *   centre, which is what leaves the 6px of page showing between the
 *   circle and the bar.
 *
 * The arc that hugs the circle hands over to the shoulders 20 degrees
 * above the horizontal. Past that the arc runs nearly straight up and no
 * shoulder could meet it without a visible kink.
 */
(function () {
  'use strict';

  var BAR_HEIGHT = 72;
  var CIRCLE = 52;
  var RAISE = CIRCLE / 2;      // 26
  var NOTCH_R = RAISE + 6;     // 32
  var ARC_ANGLE = (20 * Math.PI) / 180;
  var ARC_X = NOTCH_R * Math.cos(ARC_ANGLE);
  var ARC_Y = NOTCH_R * Math.sin(ARC_ANGLE);
  var LEAD = 9;

  /**
   * One cubic approximating the arc of NOTCH_R from a0 to a1 radians. The
   * k factor is the standard circle-to-Bezier constant; over 70 degrees it
   * is within a fifth of a pixel of a true circle, which is why the hug is
   * split into two segments rather than drawn as one.
   */
  function arcCubic(cx, cy, a0, a1) {
    var k = (4 / 3) * Math.tan((a1 - a0) / 4);
    var p0 = [cx + NOTCH_R * Math.cos(a0), cy + NOTCH_R * Math.sin(a0)];
    var p3 = [cx + NOTCH_R * Math.cos(a1), cy + NOTCH_R * Math.sin(a1)];
    var p1 = [p0[0] - NOTCH_R * k * Math.sin(a0), p0[1] + NOTCH_R * k * Math.cos(a0)];
    var p2 = [p3[0] + NOTCH_R * k * Math.sin(a1), p3[1] - NOTCH_R * k * Math.cos(a1)];
    return 'C' + p1[0].toFixed(2) + ' ' + p1[1].toFixed(2) +
           ' ' + p2[0].toFixed(2) + ' ' + p2[1].toFixed(2) +
           ' ' + p3[0].toFixed(2) + ' ' + p3[1].toFixed(2);
  }

  /** The bar with no notch, for a page that is not one of the tabs. */
  function flatPath(width, height) {
    return 'M0 ' + RAISE + 'L' + width + ' ' + RAISE +
           'L' + width + ' ' + height + 'L0 ' + height + 'Z';
  }

  function barPath(cx, width, height, itemCount) {
    var top = RAISE;
    var cell = width / itemCount;
    // The shoulders shrink with the tab, so the notch stays inside its own
    // cell however many tabs the bar is given.
    var s = Math.min(58, Math.max(38, cell / 2));
    // Keeps the first control point left of where the arc starts; a fixed
    // length would overshoot it once the shoulder is short.
    var shoulder = (s - ARC_X) * 0.6;

    var d = 'M0 ' + top;
    d += 'L' + (cx - s).toFixed(2) + ' ' + top;
    // Leaves the flat edge horizontally and arrives along the arc's own
    // tangent, so neither join shows a corner.
    d += 'C' + (cx - s + shoulder).toFixed(2) + ' ' + top +
         ' ' + (cx - ARC_X - LEAD * Math.sin(ARC_ANGLE)).toFixed(2) +
         ' ' + (top + ARC_Y - LEAD * Math.cos(ARC_ANGLE)).toFixed(2) +
         ' ' + (cx - ARC_X).toFixed(2) + ' ' + (top + ARC_Y).toFixed(2);
    d += arcCubic(cx, top, Math.PI - ARC_ANGLE, Math.PI / 2);
    d += arcCubic(cx, top, Math.PI / 2, ARC_ANGLE);
    d += 'C' + (cx + ARC_X + LEAD * Math.sin(ARC_ANGLE)).toFixed(2) +
         ' ' + (top + ARC_Y - LEAD * Math.cos(ARC_ANGLE)).toFixed(2) +
         ' ' + (cx + s - shoulder).toFixed(2) + ' ' + top +
         ' ' + (cx + s).toFixed(2) + ' ' + top;
    d += 'L' + width + ' ' + top;
    d += 'L' + width + ' ' + height;
    d += 'L0 ' + height + 'Z';
    return d;
  }

  function init() {
    var nav = document.querySelector('.nav');
    if (!nav) return;

    var svg = nav.querySelector('svg');
    var path = nav.querySelector('.bar-fill');
    var circle = nav.querySelector('.nav-circle');
    var items = nav.querySelectorAll('.nav-item');
    if (!svg || !path || !circle || items.length === 0) return;

    // -1, not 0. Notifications is reached from the header rather than
    // from the bar, so on that page no tab is the current one — and
    // defaulting to the first put the notch over Dashboard, which said
    // the reader was somewhere they were not.
    var activeIndex = -1;
    items.forEach(function (el, i) {
      if (el.classList.contains('active')) activeIndex = i;
    });

    function draw() {
      var width = nav.clientWidth;
      var height = nav.clientHeight;

      // From 1024px up the sidebar takes over and the bar is
      // display:none, which measures 0. Drawing then produces a path of
      // NaNs that stays wrong after the window is narrowed back.
      if (width === 0 || height === 0) return;

      svg.setAttribute('viewBox', '0 0 ' + width + ' ' + height);

      if (activeIndex < 0) {
        // A flat bar with nothing raised out of it, which is also what
        // the bar looks like before this script runs.
        circle.hidden = true;
        path.setAttribute('d', flatPath(width, height));
        return;
      }

      var cell = width / items.length;
      var cx = (activeIndex + 0.5) * cell;

      circle.hidden = false;
      path.setAttribute('d', barPath(cx, width, height, items.length));
      circle.style.left = (cx - RAISE) + 'px';
    }

    draw();

    // Debounced: a drag-resize fires this on every frame, and each call
    // rebuilds the whole path.
    var pending = null;
    window.addEventListener('resize', function () {
      if (pending) window.cancelAnimationFrame(pending);
      pending = window.requestAnimationFrame(draw);
    });

    // ResizeObserver catches the case a resize event does not: the bar
    // coming back from display:none when the window crosses 1024px.
    if (typeof ResizeObserver !== 'undefined') {
      new ResizeObserver(draw).observe(nav);
    }
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
