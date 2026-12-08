/**
 * [requestdesk_video_grid]: masonry placement and click-to-play.
 *
 * CSS grid's own auto-placement leaves holes when Shorts (one column, tall)
 * and long-form videos (two columns, short) mix, so each card is placed
 * explicitly in order: a Short goes to the shortest column, a wide video to
 * the neighbouring pair whose taller side is lowest. When a wide video would
 * leave a hole under a Short, one of the next few Shorts fills it first.
 *
 * The same algorithm runs on the Talk Commerce Astro /videos page
 * (src/pages/videos/index.astro). Keep the two in step.
 */
(function () {
  var ROW = 4;
  var HOLE = Math.ceil(160 / ROW);
  var LOOKAHEAD = 6;

  function setup(grid) {
    var pending = 0;

    function gap() {
      return parseFloat(getComputedStyle(grid).getPropertyValue('--rd-gap')) || 20;
    }
    function colCount() {
      return getComputedStyle(grid).gridTemplateColumns.split(' ').filter(Boolean).length;
    }

    function layout() {
      pending = 0;
      var n = colCount();
      var cards = Array.prototype.slice.call(grid.querySelectorAll('.rd-video-card'));
      if (n < 2) {
        grid.classList.remove('is-masonry');
        cards.forEach(function (c) { c.style.gridColumn = ''; c.style.gridRow = ''; });
        return;
      }
      grid.classList.add('is-masonry');
      var g = gap();
      var heights = [];
      for (var i = 0; i < n; i++) heights.push(0);

      function spanOf(card) { return /\bis-long\b/.test(card.className) ? Math.min(2, n) : 1; }
      function rowsOf(card) { return Math.ceil((card.getBoundingClientRect().height + g) / ROW); }
      function bestSlot(span) {
        var col = 0, top = Infinity;
        for (var c = 0; c + span <= n; c++) {
          var t = Math.max.apply(null, heights.slice(c, c + span));
          if (t < top) { top = t; col = c; }
        }
        return { at: col, top: top };
      }
      function place(card, col, top) {
        var span = spanOf(card), rows = rowsOf(card);
        card.style.gridColumn = (col + 1) + ' / span ' + span;
        card.style.gridRow = (top + 1) + ' / span ' + rows;
        for (var c = col; c < col + span; c++) heights[c] = top + rows;
      }

      var queue = cards.slice();
      while (queue.length) {
        var card = queue[0];
        var pick = bestSlot(spanOf(card));
        var low = Math.min.apply(null, heights);
        if (spanOf(card) > 1 && pick.top - low > HOLE) {
          var k = -1;
          for (var j = 1; j <= LOOKAHEAD && j < queue.length; j++) {
            if (spanOf(queue[j]) === 1) { k = j; break; }
          }
          if (k > 0) {
            place(queue.splice(k, 1)[0], heights.indexOf(low), low);
            continue;
          }
        }
        queue.shift();
        place(card, pick.at, pick.top);
      }
    }

    function relayout() {
      if (!pending) pending = requestAnimationFrame(layout);
    }

    if ('ResizeObserver' in window) {
      var sizer = new ResizeObserver(relayout);
      grid.querySelectorAll('.rd-video-card').forEach(function (c) { sizer.observe(c); });
    }
    window.addEventListener('resize', relayout);
    layout();

    grid.addEventListener('click', function (ev) {
      var btn = ev.target.closest('.rd-video-media');
      if (!btn || btn.querySelector('iframe')) return;
      var iframe = document.createElement('iframe');
      iframe.src = btn.getAttribute('data-embed');
      iframe.title = (btn.getAttribute('aria-label') || 'YouTube video').replace(/^Play: /, '');
      iframe.allow = 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share';
      iframe.allowFullscreen = true;
      btn.replaceChildren(iframe);
    });
  }

  function init() {
    document.querySelectorAll('.rd-video-grid').forEach(setup);
  }
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
