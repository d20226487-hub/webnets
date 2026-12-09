/*
 * Layout audit of a generated site's pages (generator/layout.py runs it in headless Chromium; it also runs as is in a
 * browser). Each page opens in a frame at phone, tablet and desktop width; the script looks for what a visitor sees as
 * broken and reports it with the block it is in (the page's sx-devdata: block and variant behind each data-sxdev):
 *   hscroll  the page scrolls sideways (with the element that sticks out)
 *   out      text or a button sticks out of its card or column
 *   overflow text wider than its own box (a long word)
 *   cut      text cut off by its box (a button's «…» too; an ellipsis on plain text is a design choice)
 *   covered  text under another element (a button over a list, two blocks on top of each other)
 *   fixed    a fixed or sticky bar (header, bottom bar) partly off the screen or cut by its own box
 * Only what is visible counts: closed menus, hidden bars and transparent layers are skipped.
 * Input: window.LAYOUT = {pages: [file, …], sizes: [[name, width, height], …]}. Output: JSON in <pre id="out">.
 */
(function () {
  var cfg = window.LAYOUT || {pages: ['index.html'], sizes: [['p', 375, 667], ['t', 768, 1024], ['d', 1280, 800]]};
  var out = document.getElementById('out');
  var sleep = function (ms) { return new Promise(function (r) { setTimeout(r, ms); }); };

  function load(file, w, h) {
    return new Promise(function (resolve) {
      var f = document.createElement('iframe');
      f.style.cssText = 'position:absolute;left:0;top:0;border:0;width:' + w + 'px;height:' + h + 'px';
      var done = false, fin = function () { if (!done) { done = true; resolve(f); } };
      f.onload = fin;
      setTimeout(fin, 8000);
      f.src = file;
      document.body.appendChild(f);
    });
  }

  function audit(f, file, size) {
    var d = f.contentDocument, W = f.contentWindow, w = size[1], h = size[2], found = [], seen = new Set();
    var dev = null;
    try { dev = JSON.parse((d.getElementById('sx-devdata') || {}).textContent || 'null'); } catch (e) { dev = null; }
    var items = dev && dev.items || [];
    // a block whose markup starts with a <script> or <style> has its marker there: its elements up to the next block are its
    d.querySelectorAll('script[data-sxdev],style[data-sxdev],link[data-sxdev],template[data-sxdev],noscript[data-sxdev]').forEach(function (m) {
      for (var n = m.nextElementSibling; n && !n.hasAttribute('data-sxdev'); n = n.nextElementSibling) n.setAttribute('data-sxblock', m.getAttribute('data-sxdev'));
    });
    var cs = function (el) { return W.getComputedStyle(el); };
    function block(el) {
      var b = el.closest && el.closest('[data-sxdev],[data-sxblock]');
      var it = b ? items[+(b.getAttribute('data-sxdev') || b.getAttribute('data-sxblock'))] : null;
      return it ? it.b + ':' + it.v : '';
    }
    function name(el) {
      var c = (typeof el.className === 'string' ? el.className : '').trim().split(/\s+/)[0];
      return el.tagName.toLowerCase() + (c ? '.' + c : '');
    }
    function text(el) { return (el.textContent || el.value || el.getAttribute('aria-label') || '').replace(/\s+/g, ' ').trim().slice(0, 60); }
    function add(kind, el, px, extra) {
      var b = block(el), key = kind + '|' + b + '|' + name(el) + '|' + text(el).slice(0, 20);
      if (seen.has(key)) return;
      seen.add(key);
      var r = {k: kind, b: b, el: name(el), t: text(el), px: Math.round(px)};
      if (extra) r.x = extra;
      found.push(r);
    }
    function shown(el) { // rendered and not see-through: a closed menu at opacity 0 or visibility hidden is not a glitch
      if (!el.getClientRects().length) return false;
      var own = cs(el);
      if (own.visibility === 'hidden') return false;
      if (el.clientWidth <= 2 && el.clientHeight <= 2 && own.overflow !== 'visible' || own.clip !== 'auto' && own.position === 'absolute') return false; // screen-reader-only text
      for (var e = el; e && e !== d.documentElement; e = e.parentElement) {
        var s = cs(e);
        if (+s.opacity < 0.05 || e.inert || e.getAttribute('aria-hidden') === 'true' || s.clipPath !== 'none' && /inset\(\s*(50|100)%|circle\(\s*0/.test(s.clipPath)) return false;
      }
      if (el.closest('details:not([open])') && !el.closest('summary')) return false; // a closed answer
      var r = el.getBoundingClientRect(); // folded away: a closed accordion's answer, a collapsed panel (its clipping box shows little of it)
      for (var c = el.parentElement; c && c !== d.body && c !== d.documentElement; c = c.parentElement) {
        var cc = cs(c);
        if (cc.overflowX === 'visible' && cc.overflowY === 'visible' || cc.display === 'contents') continue;
        var b = c.getBoundingClientRect();
        var vh = Math.min(r.bottom, b.bottom) - Math.max(r.top, b.top), vw = Math.min(r.right, b.right) - Math.max(r.left, b.left);
        if (vh < Math.min(r.height, 12) * 0.5 || vw <= 0) return false;
      }
      return true;
    }
    function pinned(el) { // inside a fixed or sticky element (its own check)
      for (var e = el; e && e !== d.body; e = e.parentElement) {
        var p = cs(e).position;
        if (p === 'fixed' || p === 'sticky') return e;
      }
      return null;
    }
    function clipper(el) { // the nearest ancestor that clips overflow
      for (var e = el.parentElement; e && e !== d.body && e !== d.documentElement; e = e.parentElement) {
        var s = cs(e);
        if (s.display === 'contents') continue;
        if (s.overflowX !== 'visible' || s.overflowY !== 'visible') return e;
      }
      return null;
    }
    function framed(el) { // the nearest ancestor drawn as a box (background, border or shadow) narrower than the page
      for (var e = el.parentElement; e && e !== d.body; e = e.parentElement) {
        var s = cs(e);
        if (s.display === 'contents') continue;
        if (s.overflowX !== 'visible') return null; // a scroller (a wide table) or a clip: its content may be wider
        var bg = s.backgroundImage !== 'none' || !/rgba\(0, 0, 0, 0\)|transparent/.test(s.backgroundColor);
        var bd = parseFloat(s.borderLeftWidth) > 0 && s.borderLeftStyle !== 'none' || parseFloat(s.borderRightWidth) > 0 && s.borderRightStyle !== 'none';
        if ((bg || bd || s.boxShadow !== 'none') && e.getBoundingClientRect().width < w - 2) return e;
      }
      return null;
    }
    var textEls = [];
    d.querySelectorAll('body *').forEach(function (el) {
      if (/^(SCRIPT|STYLE|NOSCRIPT|TEMPLATE|SVG|PATH|BR|OPTION)$/i.test(el.tagName)) return;
      if (el.closest('#sx-devtoggle,#sx-skeltoggle,#sx-devview,#sx-phonetoggle,[id^="sx-"]')) return;
      var own = false;
      for (var n = el.firstChild; n; n = n.nextSibling) if (n.nodeType === 3 && n.nodeValue.trim()) { own = true; break; }
      if (own || el.matches('a[href],button,input:not([type=hidden]),select')) textEls.push(el);
    });

    // hscroll: the page is wider than the screen; the outermost elements that stick out are the cause
    var sw = d.documentElement.scrollWidth, cw = d.documentElement.clientWidth || w; // clientWidth: without a scrollbar
    if (sw > cw + 2) {
      var culprits = [];
      d.querySelectorAll('body *').forEach(function (el) {
        var r = el.getBoundingClientRect();
        if (r.width && (r.right > cw + 1 || r.left < -1) && shown(el) && !pinned(el) && !clipper(el)) culprits.push(el);
      });
      culprits = culprits.filter(function (el) { return !culprits.some(function (o) { return o !== el && o.contains(el); }); });
      culprits.slice(0, 3).forEach(function (el) { var r = el.getBoundingClientRect(); add('hscroll', el, Math.max(r.right - cw, -r.left)); });
      if (!culprits.length && sw - cw > 4) found.push({k: 'hscroll', b: '', el: 'html', t: '', px: sw - cw}); // a pixel or two is rounding
    }

    textEls.forEach(function (el) {
      if (!shown(el)) return;
      var s = cs(el), r = el.getBoundingClientRect();
      if (!r.width) return;
      var cta = el.matches('a[href],button');
      // overflow: content wider than its own box, not clipped (a long word, a nowrap line)
      if (s.overflowX === 'visible' && el.scrollWidth > el.clientWidth + 2 && el.clientWidth > 0 && s.display !== 'inline') {
        if ((!clipper(el) || clipper(el).getBoundingClientRect().right < r.left + el.scrollWidth) && el.scrollWidth - el.clientWidth > 6) add('overflow', el, el.scrollWidth - el.clientWidth);
      }
      // cut: text clipped by its own box; an ellipsis on plain text is meant, on a button it hides the call to action
      var clipsX = s.overflowX !== 'visible' && el.scrollWidth > el.clientWidth + 2;
      var clamp = s.webkitLineClamp && s.webkitLineClamp !== 'none';
      var clipsY = s.overflowY !== 'visible' && !clamp && el.scrollHeight > el.clientHeight + 3 && el.clientHeight > 0 && s.overflowY !== 'auto' && s.overflowY !== 'scroll';
      if ((clipsX && (cta || s.textOverflow !== 'ellipsis') && s.overflowX !== 'auto' && s.overflowX !== 'scroll') || clipsY) {
        add('cut', el, clipsX ? el.scrollWidth - el.clientWidth : el.scrollHeight - el.clientHeight);
      }
      if (pinned(el)) return;
      // out: sticks out of the card or column it is drawn in
      var fr = framed(el);
      if (fr && s.position !== 'absolute' && s.position !== 'fixed') {
        var fb = fr.getBoundingClientRect(), over = Math.max(r.right - fb.right, fb.left - r.left);
        if (over > 6) add('out', el, over, name(fr)); // a few pixels are a rounding or a shadow, not a glitch
      }
      // a button cut by a clipping box
      var cl = clipper(el);
      if (cta && cl && s.position !== 'absolute') {
        var cb = cl.getBoundingClientRect(), sx = cs(cl);
        var scrolls = /auto|scroll/.test(sx.overflowX + sx.overflowY);
        if (!scrolls && (r.right > cb.right + 2 || r.left < cb.left - 2 || r.bottom > cb.bottom + 2 || r.top < cb.top - 2)) add('cut', el, Math.max(r.right - cb.right, cb.left - r.left, r.bottom - cb.bottom, cb.top - r.top), name(cl));
      }
    });

    function behind(el) { // in a layer (an absolutely placed menu, a dropdown) that lies wholly under other content: closed
      for (var e = el; e && e !== d.body; e = e.parentElement) {
        if (cs(e).position !== 'absolute') continue;
        var r = e.getBoundingClientRect(), hit = false, pts = 0;
        [[0.5, 0.5], [0.25, 0.25], [0.75, 0.25], [0.25, 0.75], [0.75, 0.75]].forEach(function (q) {
          var x = r.left + r.width * q[0], y = r.top + r.height * q[1];
          if (x < 0 || y < 0 || x >= W.innerWidth || y >= W.innerHeight) return;
          pts++;
          var t = d.elementFromPoint(x, y);
          if (t && (e === t || e.contains(t))) hit = true;
        });
        if (pts && !hit) return true;
      }
      return false;
    }
    return {found: found, textEls: textEls, shown: shown, pinned: pinned, add: add, clipper: clipper, name: name, behind: behind};
  }

  // covered: walk down the page a screen at a time; a line of text whose points belong to another element is covered
  async function covered(f, ctx, h) {
    var d = f.contentDocument, W = f.contentWindow, total = d.documentElement.scrollHeight;
    for (var y = 0; y < total; y += Math.round(h * 0.9)) {
      W.scrollTo(0, y);
      await sleep(30);
      ctx.textEls.forEach(function (el) {
        if (ctx.pinned(el)) return;
        var rects = [];
        for (var n = el.firstChild; n; n = n.nextSibling) {
          if (n.nodeType !== 3 || !n.nodeValue.trim()) continue;
          var rg = d.createRange();
          rg.selectNodeContents(n);
          var rs = rg.getClientRects();
          if (rs.length) rects.push(rs[0]);
        }
        if (!rects.length) { var br = el.getBoundingClientRect(); if (el.matches('a[href],button,input,select')) rects.push(br); }
        rects.forEach(function (r) {
          if (r.width < 4 || r.top < 0 || r.bottom > h || r.left < 0) return;
          if (!ctx.shown(el) || ctx.behind(el)) return;
          var cy = r.top + r.height / 2, hits = 0, by = null;
          [0.2, 0.5, 0.8].forEach(function (fx) {
            var x = r.left + r.width * fx;
            if (x >= W.innerWidth) return;
            var t = d.elementFromPoint(x, cy);
            if (!t || t === el || el.contains(t) || t.contains(el)) return;
            if (ctx.pinned(t)) return; // a sticky header or bottom bar over the page is how they work
            if (!ctx.shown(t)) return; // a see-through layer: the hidden radio over a filter chip, a click area
            hits++;
            by = t;
          });
          if (hits >= 2) ctx.add('covered', el, 0, ctx.name(by));
        });
      });
    }
    W.scrollTo(0, 0);
  }

  // fixed: bars on screen (at the top, and halfway down where bottom bars show) must be whole
  async function bars(f, ctx, w, h) {
    var d = f.contentDocument, W = f.contentWindow;
    for (var y of [0, Math.round(d.documentElement.scrollHeight * 0.45)]) {
      W.scrollTo(0, y);
      await sleep(700); // bars slide in (sticky-cta: .25s)
      d.querySelectorAll('body *').forEach(function (el) {
        var p = W.getComputedStyle(el).position;
        if (p !== 'fixed' && p !== 'sticky') return;
        if (el.closest('[id^="sx-"]') || !ctx.shown(el)) return;
        var r = el.getBoundingClientRect();
        if (!r.width || !r.height || r.bottom <= 0 || r.top >= h || r.right <= 0 || r.left >= w) return; // off screen: hidden
        if (r.width > w * 0.95 && r.height > h * 0.9) return; // a full-screen layer (an open menu, a dialog)
        if (p === 'sticky' && r.height > h * 0.5) return; // a sticky side menu longer than the screen scrolls with its column
        if (p === 'sticky' && r.top < 0) return; // at the end of its column it scrolls away with it: how sticky works
        el.querySelectorAll('a[href],button').forEach(function (b) {
          if (!ctx.shown(b)) return;
          var q = b.getBoundingClientRect();
          if (!q.width || q.bottom <= 0 || q.top >= h || q.right <= 0 || q.left >= w) return;
          var off = Math.max(q.right - w, -q.left, q.bottom - h, -q.top);
          if (off <= 2) return;
          var x = (Math.max(q.left, 0) + Math.min(q.right, w)) / 2, y = (Math.max(q.top, 0) + Math.min(q.bottom, h)) / 2;
          var t = d.elementFromPoint(Math.min(x, W.innerWidth - 1), Math.min(y, W.innerHeight - 1));
          if (!t || !(t === b || b.contains(t) || t.contains(b))) return; // its visible part is under the page: a closed menu
          ctx.add('fixed', b, off, 'screen edge');
        });
      });
    }
    W.scrollTo(0, 0);
  }

  (async function () {
    var res = [];
    for (var size of cfg.sizes) {
      for (var file of cfg.pages) {
        var f = await load(file, size[1], size[2]), d;
        try { d = f.contentDocument; } catch (e) { d = null; }
        if (!d || !d.body) { f.remove(); continue; }
        try {
          d.querySelectorAll('[class*="agegate"],[class*="age-gate"],[role="dialog"][id^="age-"]').forEach(function (e) { e.remove(); });
          d.documentElement.style.overflow = ''; d.body.style.overflow = '';
          if (d.fonts && d.fonts.ready) await Promise.race([d.fonts.ready, sleep(3000)]);
          await sleep(150);
          var ctx = audit(f, file, size);
          await covered(f, ctx, size[2]);
          await bars(f, ctx, size[1], size[2]);
          ctx.found.forEach(function (x) { x.p = file; x.w = size[0]; res.push(x); });
        } catch (e) {
          res.push({k: 'error', p: file, w: size[0], t: String(e).slice(0, 200)});
        }
        f.remove();
      }
    }
    out.textContent = JSON.stringify(res);
    out.setAttribute('data-done', '1');
  })();
})();
