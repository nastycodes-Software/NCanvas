/*
 * NCanvas — live runtime.
 *
 * Interface behaviours that keep running while the page is open, driven
 * entirely by `data-nc-live*` hooks an author places on elements. Nothing here
 * knows a website: every name the runtime shows (Component identifiers, hook
 * names, counts) is read from the rendered document itself.
 *
 *   data-nc-live="graph"                       a running system graph: DOM nodes, canvas wiring, travelling requests
 *       data-nc-live-node="id" (children)      a node; its first child is the visible pill, the node itself is a zero-size anchor
 *       data-nc-live-edges="a>b b>c …"         the connections, in the direction requests travel
 *       data-nc-live-core="id"                 the hub that answers requests
 *       data-nc-live-rate="1"                  requests per second across all sources (default 1)
 *       data-nc-live-delay="0"                 ms before the graph starts (after it is on screen)
 *       data-nc-live-boost (on an ancestor)    pointer over it triples the traffic
 *   data-nc-live-dock="#id"                    the element travels into the target while it scrolls out; the target carries data-nc-live-docked="0|1"
 *   data-nc-live="boot"                        assembly pass: children with data-nc-live-boot="label" get their layout box drawn before they resolve
 *   data-nc-live="inspect" (on a button)       toggles the inspect layer: every Component's box, identifier, element count and hooks
 *       data-nc-live-inspect-hud               a panel shown while inspecting; data-nc-live-inspect-name|-hooks|-nodes inside it are filled
 *       data-nc-live-inspect-flash="components|hooks"  flashes the layer for a moment when this element's data-nc-motion-state becomes "active"
 *   data-nc-live="stages" [-offset -rail]      section links inside: data-nc-live-state="past|active|upcoming", --nc-live-progress, the host's active hash and index
 *       -rail="top|bottom|segments|off"        a hairline on each link; segments = one track along the top edge, a segment per label
 *       -centre="true"                         a bar that scrolls sideways keeps the active stage in its middle (edges fade while stages hide beyond them)
 *   data-nc-live="summary" [-form]             mirrors a form into [data-nc-live-field="name"] children as the reader types
 *   data-nc-live="stagger" [-items -step]      staggers items in whenever the container becomes visible (menus)
 *   data-nc-live="tilt" [-max]                 leans toward the pointer (fine pointers)
 *   data-nc-live="glyphs"                      a WebGL field of mono glyphs behind a region: flowing density, a pointer lens that reveals source, ripples on click/tap
 *       data-nc-live-source="#id"              the element whose markup the lens reveals
 *       data-nc-live-ramp -size -size-coarse -leading -lens -density -speed -fade -origin -quiet-pad -coarse="live|still|off"
 *       data-nc-live-glyphs-scope / -quiet / -hint="fine|coarse"   pointer area, text the field keeps clear of (6 at most), hints shown while it plays
 *       data-nc-live-glyphs-pause (a button) with -pause-label="pause|play" children   lets the visitor stop and restart it
 *   data-nc-live-count="elements|components|ms|stage|modified"  filled with what the document reports about itself
 *   data-nc-live="marquee" [-speed -direction="left|right" -scroll]   an endless band: its [data-nc-live-marquee-track] items are copied
 *                                              (aria-hidden) and run, quicker while the page scrolls and turned round when it scrolls back
 *   data-nc-live="ember" [-orbs -strength -color -ground]   a WebGL glow of the primary colour behind a region; the pointer warms it, a click rings
 *       data-nc-live-ember-scope               the pointer area (the host's parent by default)
 *   data-nc-live-pause (a button) with -pause-label="pause|play" children   stops every ambient scene (glyphs, marquees, ember) for the session
 *   data-nc-live="spotlight" [-items]          a light follows the pointer across the [data-nc-live-spot] cards inside (all children by default)
 *   data-nc-live="code" [-lang="html|css|php|js|ts|sh" -speed -preview="#id"]   the <code> inside is highlighted and types itself when seen;
 *       data-nc-live-code-at="N" (in the preview)   appears once line N is typed; [data-nc-live-code-replay] buttons type it again
 *   data-nc-live="hscroll" [-media]            from lg up the [data-nc-live-hscroll-stage] pins and its [data-nc-live-hscroll-track] travels sideways;
 *                                              with [data-nc-live-hscroll-focus] on the track only the item whose turn it is stays lit
 *   data-nc-live-scramble="view|hover|both"    mono text resolves out of random glyphs when it is first seen, or on hover/focus
 *   data-nc-live-odometer                      a number rolls into place, digit by digit, the first time it is seen
 *   data-nc-live-magnetic="0.3" [-magnetic-reach]   a control leans toward a pointer that comes near
 *
 * Reduced motion: nothing moves on its own. The graph draws its wiring once
 * and stands still, the assembly pass is skipped, counts are written at once,
 * a glyph field and an ember glow are drawn once as a still, a marquee wraps
 * as a static list, code stands fully typed, numbers do not roll, nothing
 * pins or leans, and every state (stages, inspect, summary) is still reported.
 */
(function () {
  'use strict';
  if (window.__ncLive) return;

  var doc = document, root = doc.documentElement, win = window;
  var EASE = 'cubic-bezier(.16,1,.3,1)';

  function mq(query) { return !!(win.matchMedia && win.matchMedia(query).matches); }
  function all(selector, scope) { return Array.prototype.slice.call((scope || doc).querySelectorAll(selector)); }
  function attr(el, name, fallback) { var v = el.getAttribute('data-nc-live-' + name); return v === null || v === '' ? fallback : v; }
  function num(el, name, fallback) { var v = parseFloat(attr(el, name, '')); return isNaN(v) ? fallback : v; }
  function clamp(v, lo, hi) { return v < lo ? lo : v > hi ? hi : v; }
  function owner(el, selector) { var p = el.parentNode; return p && p.closest ? p.closest(selector) : null; }
  function outExpo(t) { return t >= 1 ? 1 : 1 - Math.pow(2, -10 * t); }
  function lang() { return root.lang || undefined; }
  function visible(el) { return el.getClientRects().length > 0; }
  /** The element a hook's selector names, or null — an empty or invalid selector is nothing, not an error. */
  function query(selector) {
    if (!selector) return null;
    try { return doc.querySelector(selector); } catch (e) { return null; }
  }
  function cssVar(el, name, fallback) {
    var v = win.getComputedStyle(el).getPropertyValue(name).trim();
    return v === '' ? fallback : v;
  }

  var state = { active: false, reduced: false, coarse: false, cleanups: [], created: [], scenes: [], frame: null, last: 0, inspect: null };

  /* ── One frame loop for every continuous scene ──────────────── */
  var wanted = [];
  function want(scene) { if (wanted.indexOf(scene) === -1) wanted.push(scene); schedule(); }
  function schedule() { if (state.frame === null && !doc.hidden && wanted.length) state.frame = win.requestAnimationFrame(frame); }
  function frame(now) {
    state.frame = null;
    var dt = state.last ? Math.min(50, now - state.last) : 16;
    state.last = now;
    var keep = [];
    wanted.forEach(function (scene) { if (scene.tick(dt, now)) keep.push(scene); });
    wanted = keep;
    schedule();
  }
  function onVisibility() {
    if (doc.hidden) { if (state.frame !== null) { win.cancelAnimationFrame(state.frame); state.frame = null; } }
    else { state.last = 0; schedule(); }
  }

  /* ── Theme colours, re-read when the mode flips ─────────────── */
  var paletteListeners = [];
  function palette(el) {
    return {
      line: cssVar(el, '--color-line-strong', 'rgba(128,128,128,.5)'),
      primary: cssVar(el, '--color-primary', '#f50'),
      foreground: cssVar(el, '--color-foreground', 'currentColor')
    };
  }
  function watchTheme() {
    if (!('MutationObserver' in win)) return;
    var observer = new win.MutationObserver(function () { paletteListeners.forEach(function (fn) { fn(); }); });
    observer.observe(root, { attributes: true, attributeFilter: ['class', 'data-nc-theme'] });
    state.cleanups.push(function () { observer.disconnect(); paletteListeners = []; });
  }

  /* ── A running system graph ─────────────────────────────────── */
  function Graph(host) {
    var self = this;
    this.host = host;
    this.anchors = all('[data-nc-live-node]', host).filter(function (n) { return owner(n, '[data-nc-live="graph"]') === host; });
    this.nodes = {};
    this.edges = [];
    this.packets = [];
    this.pointer = null;
    this.hover = null;
    this.boost = 1;
    this.seen = false;
    this.ready = false;
    this.wiring = state.reduced ? 1 : 0;
    this.coreId = attr(host, 'core', '');
    this.rate = num(host, 'rate', 1);
    this.colors = palette(host);
    this.canvas = doc.createElement('canvas');
    this.canvas.setAttribute('data-nc-live-canvas', '');
    this.canvas.setAttribute('aria-hidden', 'true');
    host.insertBefore(this.canvas, host.firstChild);
    state.created.push(this.canvas);
    this.ctx = this.canvas.getContext('2d');

    this.anchors.forEach(function (anchor) {
      var id = anchor.getAttribute('data-nc-live-node');
      self.nodes[id] = { id: id, el: anchor, pill: anchor.firstElementChild || anchor, group: attr(anchor, 'group', ''), hub: anchor.hasAttribute('data-nc-live-hub'), x: 0, y: 0, w: 0, h: 0, dx: 0, dy: 0, vx: 0, vy: 0, hidden: true, dim: false, out: [], inn: [], timer: 0 };
      if (id === self.coreId) anchor.setAttribute('data-nc-live-core', '');
    });
    this.focus = '';
    this.zoom = 1;
    (attr(host, 'edges', '')).split(/\s+/).forEach(function (token) {
      var parts = token.split('>');
      if (parts.length !== 2 || !self.nodes[parts[0]] || !self.nodes[parts[1]]) return;
      var edge = { from: self.nodes[parts[0]], to: self.nodes[parts[1]], pts: [], len: 0, cum: [] };
      self.edges.push(edge);
      edge.from.out.push(edge);
      edge.to.inn.push(edge);
    });

    this.layout();
    this.bind();
    paletteListeners.push(function () { self.colors = palette(host); self.draw(); });
    // Focus: a group of nodes the map looks into — dimming the rest and
    // zooming toward the group. Set by a story's active step, a button, or a
    // press on any node of the group.
    this.focusable = this.anchors.some(function (a) { return a.hasAttribute('data-nc-live-group'); });
    if (this.focusable) {
      var source = query(attr(host, 'focus-from', ''));
      if (source && 'MutationObserver' in win) {
        var mirror = function () { var v = source.getAttribute('data-nc-motion-active'); if (v) self.setFocus(v); };
        var fo = new win.MutationObserver(mirror);
        fo.observe(source, { attributes: true, attributeFilter: ['data-nc-motion-active'] });
        state.cleanups.push(function () { fo.disconnect(); });
        mirror();
      }
      var initial = attr(host, 'focus', '');
      if (!this.focus && initial) this.setFocus(initial);
    }

    if ('ResizeObserver' in win) {
      this.resizer = new win.ResizeObserver(function () { self.layout(); self.draw(); });
      this.resizer.observe(host);
    }
    if ('IntersectionObserver' in win) {
      this.observer = new win.IntersectionObserver(function (entries) {
        self.onScreen = entries[0].isIntersecting;
        if (self.onScreen) { self.start(); want(self); }
      }, { rootMargin: '80px' });
      this.observer.observe(host);
    } else {
      this.onScreen = true;
      this.start();
      want(this);
    }
    if (state.reduced) { host.setAttribute('data-nc-live-state', 'ready'); this.ready = true; }
    else host.setAttribute('data-nc-live-state', 'booting');
  }
  Graph.prototype.start = function () {
    var self = this;
    if (this.seen) return;
    this.seen = true;
    if (state.reduced) { this.draw(); return; }
    var delay = num(this.host, 'delay', 0);
    var ids = Object.keys(this.nodes);
    ids.forEach(function (id, i) {
      win.setTimeout(function () { self.nodes[id].el.setAttribute('data-nc-live-state', 'in'); }, delay + i * 90);
    });
    win.setTimeout(function () {
      self.wireStart = performance.now();
      want(self);
    }, Math.max(0, delay + ids.length * 90 - 200));
  };
  /**
   * Nothing is travelling and nothing is moving: rather than keep a frame
   * loop alive to roll the dice, wait for the next request off the loop.
   */
  Graph.prototype.rest = function () {
    var self = this;
    if (this.timer || state.reduced) return;
    var sources = this.sources();
    if (!sources.length) return;
    this.timer = win.setTimeout(function () {
      self.timer = 0;
      if (!self.onScreen || self.hiddenByDock || doc.hidden) return;
      var n = sources[Math.floor(Math.random() * sources.length)];
      self.spawn(n.out[Math.floor(Math.random() * n.out.length)], false, 0);
    }, (600 + Math.random() * 1400) / (this.rate * this.boost));
  };
  Graph.prototype.sources = function () {
    var self = this, sources = [];
    Object.keys(this.nodes).forEach(function (id) { var n = self.nodes[id]; if (!n.hidden && n.out.length && id !== self.coreId) sources.push(n); });
    return sources;
  };
  Graph.prototype.layout = function () {
    var self = this, host = this.host;
    Object.keys(this.nodes).forEach(function (id) {
      var n = self.nodes[id], el = n.el, x = 0, y = 0;
      n.w = n.pill.offsetWidth;
      n.h = n.pill.offsetHeight;
      n.hidden = n.w === 0 || n.h === 0;
      // Layout coordinates, not rendered rectangles: a dock transform scales
      // the whole host, and offsets stay what the author laid out.
      while (el && el !== host) { x += el.offsetLeft; y += el.offsetTop; el = el.offsetParent; }
      var anchorW = n.el.offsetWidth, anchorH = n.el.offsetHeight;
      n.x = x + anchorW / 2;
      n.y = y + anchorH / 2;
    });
    // A zoomed-in map renders its wiring at the zoomed resolution, so the
    // lines stay hairlines rather than scaled-up bitmap.
    var dpr = Math.min(3, (win.devicePixelRatio || 1) * (this.zoom || 1));
    var w = host.clientWidth, h = host.clientHeight;
    if (this.canvas.width !== Math.round(w * dpr) || this.canvas.height !== Math.round(h * dpr)) {
      this.canvas.width = Math.round(w * dpr);
      this.canvas.height = Math.round(h * dpr);
    }
    this.dpr = dpr;
    this.route();
  };
  Graph.prototype.route = function () {
    this.edges.forEach(function (edge) {
      var a = edge.from, b = edge.to;
      edge.hidden = a.hidden || b.hidden;
      if (edge.hidden) return;
      var ax = a.x + a.dx, ay = a.y + a.dy, bx = b.x + b.dx, by = b.y + b.dy;
      var dx = bx - ax, dy = by - ay, pts;
      if (Math.abs(dy) >= Math.abs(dx)) {
        var sy = dy > 0 ? 1 : -1;
        var start = [ax, ay + sy * a.h / 2], end = [bx, by - sy * b.h / 2];
        var mid = (start[1] + end[1]) / 2;
        pts = Math.abs(dx) < 1 ? [start, end] : [start, [ax, mid], [bx, mid], end];
      } else {
        var sx = dx > 0 ? 1 : -1;
        var s2 = [ax + sx * a.w / 2, ay], e2 = [bx - sx * b.w / 2, by];
        var midX = (s2[0] + e2[0]) / 2;
        pts = Math.abs(dy) < 1 ? [s2, e2] : [s2, [midX, ay], [midX, by], e2];
      }
      edge.pts = pts;
      edge.cum = [0];
      var len = 0;
      for (var i = 1; i < pts.length; i++) {
        len += Math.hypot(pts[i][0] - pts[i - 1][0], pts[i][1] - pts[i - 1][1]);
        edge.cum.push(len);
      }
      edge.len = len;
    });
  };
  Graph.prototype.point = function (edge, d) {
    var pts = edge.pts, cum = edge.cum;
    d = clamp(d, 0, edge.len);
    for (var i = 1; i < pts.length; i++) {
      if (d <= cum[i]) {
        var seg = cum[i] - cum[i - 1], t = seg === 0 ? 0 : (d - cum[i - 1]) / seg;
        return [pts[i - 1][0] + (pts[i][0] - pts[i - 1][0]) * t, pts[i - 1][1] + (pts[i][1] - pts[i - 1][1]) * t];
      }
    }
    return pts[pts.length - 1];
  };
  Graph.prototype.bind = function () {
    var self = this, host = this.host;
    var fine = !state.coarse && !state.reduced;
    var onMove = function (event) {
      if (!fine || self.docking) return;
      var rect = host.getBoundingClientRect();
      // The host may be zoomed: the rectangle is the transformed one, the
      // wiring lives in layout coordinates.
      self.pointer = [(event.clientX - rect.left) / (self.zoom || 1), (event.clientY - rect.top) / (self.zoom || 1)];
      want(self);
    };
    var onLeave = function () { self.pointer = null; want(self); };
    host.addEventListener('pointermove', onMove, { passive: true });
    host.addEventListener('pointerleave', onLeave);
    this.anchors.forEach(function (anchor) {
      var id = anchor.getAttribute('data-nc-live-node');
      var enter = function () { if (!fine) return; self.hover = id; anchor.setAttribute('data-nc-live-hover', ''); self.draw(); };
      var leave = function () { if (self.hover === id) self.hover = null; anchor.removeAttribute('data-nc-live-hover'); self.draw(); };
      var down = function (event) {
        if (event.pointerType === 'mouse' && event.button !== 0) return;
        var group = self.nodes[id].group;
        if (self.focusable && group && group !== self.focus) self.setFocus(group);
        if (!self.ready || state.reduced) return;
        self.burst(id);
      };
      anchor.addEventListener('pointerenter', enter);
      anchor.addEventListener('pointerleave', leave);
      anchor.addEventListener('pointerdown', down);
      state.cleanups.push(function () { anchor.removeEventListener('pointerenter', enter); anchor.removeEventListener('pointerleave', leave); anchor.removeEventListener('pointerdown', down); anchor.removeAttribute('data-nc-live-hover'); anchor.removeAttribute('data-nc-live-hit'); anchor.removeAttribute('data-nc-live-state'); anchor.removeAttribute('data-nc-live-core'); anchor.style.transform = ''; });
    });
    var booster = host.closest('[data-nc-live-boost]') || host;
    var boostOn = function () { self.boost = 3; want(self); }, boostOff = function () { self.boost = 1; };
    booster.addEventListener('pointerenter', boostOn);
    booster.addEventListener('pointerleave', boostOff);
    state.cleanups.push(function () {
      host.removeEventListener('pointermove', onMove);
      host.removeEventListener('pointerleave', onLeave);
      booster.removeEventListener('pointerenter', boostOn);
      booster.removeEventListener('pointerleave', boostOff);
      if (self.resizer) self.resizer.disconnect();
      if (self.observer) self.observer.disconnect();
      win.clearTimeout(self.timer);
      host.removeAttribute('data-nc-live-state');
      host.removeAttribute('data-nc-live-focus');
      host.style.transform = ''; host.style.transformOrigin = '';
      host.__ncGraph = null;
      self.packets = [];
    });
  };
  /** Buttons that look into a group of the map in their scope. */
  function initFocusButtons() {
    all('[data-nc-live-focus-set]').forEach(function (button) {
      var scope = button.closest('[data-nc-live-focus-scope]') || doc;
      var host = scope.querySelector('[data-nc-live="graph"]');
      if (!host || !host.__ncGraph) return;
      button.__ncGraphHost = host;
      button.setAttribute('aria-pressed', host.__ncGraph.focus === button.getAttribute('data-nc-live-focus-set') ? 'true' : 'false');
      var onClick = function () { host.__ncGraph.setFocus(button.getAttribute('data-nc-live-focus-set')); };
      button.addEventListener('click', onClick);
      state.cleanups.push(function () { button.removeEventListener('click', onClick); button.removeAttribute('aria-pressed'); button.__ncGraphHost = null; });
    });
  }
  /** Look into one group: dim the others, zoom toward it, wake its hub. */
  Graph.prototype.setFocus = function (group) {
    var self = this, host = this.host;
    if (!this.focusable || group === this.focus) return;
    this.focus = group;
    host.setAttribute('data-nc-live-focus', group);
    var minX = Infinity, minY = Infinity, maxX = -Infinity, maxY = -Infinity, any = false, hub = null;
    Object.keys(this.nodes).forEach(function (id) {
      var n = self.nodes[id];
      n.dim = !!(n.group && n.group !== group);
      if (n.dim) n.el.setAttribute('data-nc-live-dim', ''); else n.el.removeAttribute('data-nc-live-dim');
      if (n.group === group && !n.hidden) {
        any = true;
        minX = Math.min(minX, n.x - n.w / 2); maxX = Math.max(maxX, n.x + n.w / 2);
        minY = Math.min(minY, n.y - n.h / 2); maxY = Math.max(maxY, n.y + n.h / 2);
        if (n.hub) hub = n;
      }
    });
    var W = host.clientWidth, H = host.clientHeight, max = num(host, 'zoom', 1.6);
    // A phone looks into a group more closely: the overview is too small to read there.
    if (mq('(max-width: 767px)')) max = num(host, 'zoom-mobile', max);
    var scale = 1;
    if (any && max > 1) {
      var pad = num(host, 'zoom-pad', 28);
      scale = clamp(Math.min(W / (maxX - minX + pad * 2), H / (maxY - minY + pad * 2)), 1, max);
      var cx = (minX + maxX) / 2, cy = (minY + maxY) / 2;
      var tx = clamp(W / 2 - cx * scale, W - W * scale, 0), ty = clamp(H / 2 - cy * scale, H - H * scale, 0);
      host.style.transformOrigin = '0 0';
      host.style.transform = scale > 1.001 ? 'translate3d(' + tx.toFixed(1) + 'px,' + ty.toFixed(1) + 'px,0) scale(' + scale.toFixed(4) + ')' : '';
    } else host.style.transform = '';
    if (Math.abs(scale - this.zoom) > 0.05) { this.zoom = scale; this.layout(); }
    all('[data-nc-live-focus-set]').forEach(function (b) {
      if (b.__ncGraphHost !== host) return;
      b.setAttribute('aria-pressed', b.getAttribute('data-nc-live-focus-set') === group ? 'true' : 'false');
    });
    if (hub && this.ready && !state.reduced) this.burst(hub.id);
    this.draw();
    want(this);
  };
  Graph.prototype.hit = function (node) {
    node.el.setAttribute('data-nc-live-hit', '');
    win.clearTimeout(node.timer);
    node.timer = win.setTimeout(function () { node.el.removeAttribute('data-nc-live-hit'); }, 420);
  };
  Graph.prototype.spawn = function (edge, reverse, offset) {
    if (!edge || edge.hidden || this.packets.length > 24) return;
    this.packets.push({ edge: edge, d: reverse ? edge.len - (offset || 0) : (offset || 0), reverse: !!reverse, speed: 110 + Math.random() * 30 });
    want(this);
  };
  Graph.prototype.burst = function (id) {
    var self = this, node = this.nodes[id];
    if (!node) return;
    this.hit(node);
    node.out.forEach(function (edge, i) { self.spawn(edge, false, -i * 14); self.spawn(edge, false, -i * 14 - 22); });
    node.inn.forEach(function (edge, i) { self.spawn(edge, true, -i * 14); });
  };
  Graph.prototype.arrive = function (packet) {
    var self = this, target = packet.reverse ? packet.edge.from : packet.edge.to;
    this.hit(target);
    // A request that reaches the hub gets an answer: something leaves the hub
    // a moment later, along one of its own outgoing connections.
    if (target.id === this.coreId && !packet.reverse && target.out.length && Math.random() < 0.75) {
      var edge = target.out[Math.floor(Math.random() * target.out.length)];
      win.setTimeout(function () { if (self.ready) self.spawn(edge, false, 0); }, 140);
    }
  };
  Graph.prototype.tick = function (dt, now) {
    var self = this, busy = false;
    if (!this.onScreen || this.hiddenByDock) return false;
    if (!this.ready) {
      if (this.wireStart === undefined) return false;
      this.wiring = clamp((now - this.wireStart) / 700, 0, 1);
      busy = true;
      if (this.wiring >= 1) { this.ready = true; this.host.setAttribute('data-nc-live-state', 'ready'); }
    }
    if (this.ready && !state.reduced) {
      // Sources emit on their own clock; the hub only answers. While traffic
      // is on the wires the loop rolls the dice each frame; once the wires
      // are empty the next request is scheduled off the loop instead.
      var sources = this.sources();
      var perSecond = this.rate * this.boost / Math.max(1, sources.length);
      sources.forEach(function (n) {
        // The group being looked into is busier than the rest.
        var weight = self.focus ? (n.dim ? 0.35 : 2) : 1;
        if (Math.random() < perSecond * weight * dt / 1000) self.spawn(n.out[Math.floor(Math.random() * n.out.length)], false, 0);
      });
      var keep = [];
      this.packets.forEach(function (p) {
        p.d += (p.reverse ? -1 : 1) * p.speed * (self.boost > 1 ? 1.6 : 1) * dt / 1000;
        if (p.reverse ? p.d <= 0 : p.d >= p.edge.len) self.arrive(p); else keep.push(p);
      });
      this.packets = keep;
      busy = busy || this.packets.length > 0;
    }
    // The pointer field: nodes lean toward a nearby pointer and spring back.
    var moving = false;
    Object.keys(this.nodes).forEach(function (id) {
      var n = self.nodes[id], tx = 0, ty = 0;
      if (self.pointer && !n.hidden) {
        var vx = self.pointer[0] - n.x, vy = self.pointer[1] - n.y, dist = Math.hypot(vx, vy);
        if (dist < 200 && dist > 0.5) { var s = (1 - dist / 200) * 12; tx = vx / dist * s; ty = vy / dist * s; }
      }
      n.vx += (tx - n.dx) * 0.16; n.vy += (ty - n.dy) * 0.16;
      n.vx *= 0.68; n.vy *= 0.68;
      n.dx += n.vx; n.dy += n.vy;
      if (Math.abs(n.dx) + Math.abs(n.dy) + Math.abs(n.vx) + Math.abs(n.vy) > 0.05) {
        moving = true;
        n.el.style.transform = 'translate3d(' + n.dx.toFixed(2) + 'px,' + n.dy.toFixed(2) + 'px,0)';
      } else if (n.dx !== 0 || n.dy !== 0) { n.dx = n.dy = n.vx = n.vy = 0; n.el.style.transform = ''; }
    });
    if (moving) this.route();
    this.draw();
    if (!busy && !moving) this.rest();
    return busy || moving;
  };
  Graph.prototype.draw = function () {
    var self = this, ctx = this.ctx, dpr = this.dpr || 1, c = this.colors;
    if (!ctx) return;
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    ctx.clearRect(0, 0, this.canvas.width / dpr, this.canvas.height / dpr);
    ctx.lineCap = 'round';
    ctx.lineJoin = 'round';
    this.edges.forEach(function (edge) {
      if (edge.hidden || edge.pts.length < 2) return;
      var lit = self.hover && (edge.from.id === self.hover || edge.to.id === self.hover);
      ctx.beginPath();
      self.trace(ctx, edge);
      if (self.wiring < 1) { ctx.setLineDash([edge.len * self.wiring, edge.len]); } else ctx.setLineDash([]);
      ctx.globalAlpha = (edge.from.dim || edge.to.dim) && !lit ? 0.3 : 1;
      ctx.strokeStyle = lit ? c.primary : c.line;
      ctx.lineWidth = lit ? 1.4 : 1;
      ctx.stroke();
    });
    ctx.globalAlpha = 1;
    ctx.setLineDash([]);
    this.packets.forEach(function (p) {
      ctx.globalAlpha = (p.edge.from.dim || p.edge.to.dim) ? 0.35 : 1;
      var head = self.point(p.edge, p.d);
      var tail = self.point(p.edge, p.d + (p.reverse ? 16 : -16));
      var g = ctx.createLinearGradient(tail[0], tail[1], head[0], head[1]);
      g.addColorStop(0, 'rgba(0,0,0,0)');
      g.addColorStop(1, c.primary);
      ctx.beginPath();
      ctx.moveTo(tail[0], tail[1]);
      ctx.lineTo(head[0], head[1]);
      ctx.strokeStyle = g;
      ctx.lineWidth = 2;
      ctx.stroke();
      ctx.beginPath();
      ctx.arc(head[0], head[1], 2.2, 0, Math.PI * 2);
      ctx.fillStyle = c.primary;
      ctx.fill();
    });
    ctx.globalAlpha = 1;
  };
  Graph.prototype.trace = function (ctx, edge) {
    var pts = edge.pts, r = 7;
    ctx.moveTo(pts[0][0], pts[0][1]);
    for (var i = 1; i < pts.length - 1; i++) {
      var p = pts[i], prev = pts[i - 1], next = pts[i + 1];
      var d1 = Math.hypot(p[0] - prev[0], p[1] - prev[1]), d2 = Math.hypot(next[0] - p[0], next[1] - p[1]);
      var rr = Math.min(r, d1 / 2, d2 / 2);
      ctx.arcTo(p[0], p[1], next[0], next[1], rr);
    }
    var last = pts[pts.length - 1];
    ctx.lineTo(last[0], last[1]);
  };

  /* ── Docking: an element travels into a fixed target as it scrolls out ── */
  function Dock(el) {
    var self = this;
    this.el = el;
    this.target = query(attr(el, 'dock', ''));
    this.graph = null;
    if (!this.target) return;
    if (state.reduced) { this.target.setAttribute('data-nc-live-docked', '1'); return; }
    this.target.setAttribute('data-nc-live-docked', '0');
    this.measure();
    this.p = -1;
    var onScroll = function () { want(self); };
    var onResize = function () { self.measure(); want(self); };
    win.addEventListener('scroll', onScroll, { passive: true });
    win.addEventListener('resize', onResize);
    state.cleanups.push(function () {
      win.removeEventListener('scroll', onScroll);
      win.removeEventListener('resize', onResize);
      el.style.transform = ''; el.style.visibility = ''; el.style.willChange = '';
      el.style.removeProperty('--nc-live-dock');
      if (self.target) self.target.removeAttribute('data-nc-live-docked');
    });
    want(this);
  }
  Dock.prototype.measure = function () {
    var el = this.el, prev = el.style.transform;
    el.style.transform = 'none';
    var rect = el.getBoundingClientRect();
    this.base = { top: rect.top + win.pageYOffset, left: rect.left, width: rect.width, height: rect.height };
    el.style.transform = prev;
    var vh = win.innerHeight;
    // From "the element is fully in view and the reader has started to move"
    // to "its own space has left the viewport": docked exactly when the hole it
    // leaves behind has scrolled away.
    this.s0 = Math.max(0, this.base.top - vh * 0.9) + vh * 0.06;
    this.s1 = Math.max(this.s0 + 120, this.base.top + this.base.height - 72);
  };
  Dock.prototype.tick = function () {
    if (!this.target || !this.base) return false;
    var y = win.pageYOffset;
    var p = clamp((y - this.s0) / (this.s1 - this.s0), 0, 1);
    var eased = p < 1 ? 1 - Math.pow(1 - p, 2) : 1;
    if (p === this.p) return false;
    var el = this.el, tr = this.target.getBoundingClientRect();
    var cx = this.base.left + this.base.width / 2, cy = this.base.top - y + this.base.height / 2;
    var tx = tr.left + tr.width / 2, ty = tr.top + tr.height / 2;
    var scale = 1 - (1 - Math.min(tr.width, tr.height) / Math.max(this.base.width, this.base.height)) * eased;
    if (p > 0 && p < 1) {
      el.style.willChange = 'transform';
      el.style.transform = 'translate3d(' + ((tx - cx) * eased).toFixed(1) + 'px,' + ((ty - cy) * eased).toFixed(1) + 'px,0) scale(' + scale.toFixed(4) + ')';
    } else if (p === 0) { el.style.transform = ''; el.style.willChange = ''; }
    else { el.style.transform = 'translate3d(' + (tx - cx).toFixed(1) + 'px,' + (ty - cy).toFixed(1) + 'px,0) scale(' + scale.toFixed(4) + ')'; el.style.willChange = ''; }
    el.style.setProperty('--nc-live-dock', eased.toFixed(3));
    var docked = p >= 0.985;
    el.style.visibility = docked ? 'hidden' : '';
    if (this.graph) {
      this.graph.docking = p > 0;
      if (this.graph.hiddenByDock && !docked) { this.graph.hiddenByDock = false; want(this.graph); }
      else if (docked) this.graph.hiddenByDock = true;
    }
    var flag = docked ? '1' : '0';
    if (this.target.getAttribute('data-nc-live-docked') !== flag) this.target.setAttribute('data-nc-live-docked', flag);
    this.p = p;
    return false;
  };

  /* ── Assembly pass: draw the layout before the content resolves ── */
  function Boot(host) {
    var self = this;
    this.host = host;
    this.targets = all('[data-nc-live-boot]', host).filter(function (t) { return owner(t, '[data-nc-live="boot"]') === host; });
    this.boxes = [];
    if (state.reduced || !this.targets.length) { host.setAttribute('data-nc-live-state', 'ready'); return; }
    host.setAttribute('data-nc-live-state', 'booting');
    this.layer = doc.createElement('div');
    this.layer.setAttribute('data-nc-live-boot-layer', '');
    this.layer.setAttribute('aria-hidden', 'true');
    this.layer.style.zIndex = '20';
    host.appendChild(this.layer);
    state.created.push(this.layer);
    var hostRect = host.getBoundingClientRect();
    this.targets.forEach(function (target, i) {
      var box = doc.createElement('div');
      box.setAttribute('data-nc-live-box', '');
      box.appendChild(doc.createElement('i'));
      var label = doc.createElement('span');
      label.textContent = target.getAttribute('data-nc-live-boot');
      box.appendChild(label);
      self.layer.appendChild(box);
      var entry = { el: box, target: target, timer: 0 };
      self.boxes.push(entry);
      self.place(entry, hostRect);
      var hold = num(host, 'hold', 1050), gap = num(host, 'gap', 70);
      win.setTimeout(function () { box.setAttribute('data-nc-live-state', 'in'); }, 40 + i * gap);
      win.setTimeout(function () { box.setAttribute('data-nc-live-state', 'out'); }, hold + i * gap * 0.85);
      if (!state.coarse) {
        var enter = function () { self.place(entry, host.getBoundingClientRect()); box.setAttribute('data-nc-live-state', 'hover'); };
        var leave = function () { box.setAttribute('data-nc-live-state', 'out'); };
        target.addEventListener('pointerenter', enter);
        target.addEventListener('pointerleave', leave);
        state.cleanups.push(function () { target.removeEventListener('pointerenter', enter); target.removeEventListener('pointerleave', leave); });
      }
    });
    var total = num(host, 'hold', 1050) + this.targets.length * num(host, 'gap', 70) + 400;
    win.setTimeout(function () { host.setAttribute('data-nc-live-state', 'ready'); }, total);
    state.cleanups.push(function () { host.removeAttribute('data-nc-live-state'); });
  }
  /** Re-measure every box that is still on its way in or holding. */
  Boot.prototype.replace = function () {
    var hostRect = this.host.getBoundingClientRect(), self = this;
    this.boxes.forEach(function (entry) {
      var s = entry.el.getAttribute('data-nc-live-state');
      if (s !== 'out') self.place(entry, hostRect);
    });
  };
  Boot.prototype.place = function (entry, hostRect) {
    var r = entry.target.getBoundingClientRect(), box = entry.el;
    var top = r.top - hostRect.top, left = r.left - hostRect.left;
    box.style.transform = 'translate(' + left.toFixed(1) + 'px,' + top.toFixed(1) + 'px)';
    box.style.width = r.width.toFixed(1) + 'px';
    box.style.height = r.height.toFixed(1) + 'px';
    // A tall box carries its label inside; a single line of text gets it beside, where it covers nothing — if there is room.
    var beside = r.height < 40 && r.right + 96 < hostRect.right;
    box.setAttribute('data-nc-live-label', beside ? 'right' : r.height < 40 ? 'below' : 'inside');
  };

  /* ── What the document reports about itself ─────────────────── */
  function initCounts(startedAt) {
    var counts = all('[data-nc-live-count]');
    if (!counts.length) return;
    var main = doc.querySelector('[data-page-main]') || doc.body;
    var values = {
      elements: main.querySelectorAll('*').length,
      components: all('.nc-component').length,
      ms: Math.max(1, Math.round(startedAt))
    };
    counts.forEach(function (el) {
      var key = el.getAttribute('data-nc-live-count');
      if (key === 'stage') return;
      if (key === 'modified') {
        var when = new Date(doc.lastModified);
        if (!isNaN(when.getTime())) {
          try { el.textContent = new Intl.DateTimeFormat(lang(), { dateStyle: 'medium' }).format(when); } catch (e) { el.textContent = when.toLocaleDateString(); }
        }
        return;
      }
      var target = values[key];
      if (typeof target !== 'number') return;
      var format = function (v) { try { return v.toLocaleString(lang()); } catch (e) { return String(v); } };
      var booting = !state.reduced && el.closest('[data-nc-live="boot"]');
      if (!booting) { el.textContent = format(target); return; }
      var start = null, delay = num(el, 'delay', 420), dur = 760;
      el.textContent = format(0);
      var step = function (now) {
        if (start === null) start = now;
        var t = clamp((now - start - delay) / dur, 0, 1);
        el.textContent = format(Math.round(target * outExpo(t)));
        if (t < 1) win.requestAnimationFrame(step);
      };
      win.requestAnimationFrame(step);
    });
  }

  /* ── Inspect: the Component tree the page is built from ─────── */
  var HOOK_LABELS = {
    'data-nc-motion-in': 'motion-in', 'data-nc-motion-timeline': 'timeline', 'data-nc-motion-story': 'story', 'data-nc-motion-step': 'step',
    'data-nc-motion-scrub': 'scrub', 'data-nc-motion-loop': 'loop', 'data-nc-motion-parallax': 'parallax', 'data-nc-motion': 'smooth-scroll',
    'data-nc-live': 'live', 'data-nc-live-dock': 'dock', 'data-nc-reveal': 'reveal', 'data-nc-scrollspy': 'scrollspy', 'data-nc-scroll-state': 'scroll-state',
    'data-nc-theme-mode': 'theme-mode', 'data-nc-locale': 'locale', 'data-nc-consent': 'consent', 'data-nc-form': 'form', 'data-nc-lightbox': 'lightbox'
  };
  var VALUED = { 'data-nc-motion-in': 1, 'data-nc-motion-loop': 1, 'data-nc-live': 1, 'data-nc-reveal': 1, 'data-nc-motion-scrub': 1 };
  function hooksOf(el) {
    var found = [], seen = {};
    var selector = Object.keys(HOOK_LABELS).map(function (k) { return '[' + k + ']'; }).join(',');
    var nodes = [el].concat(all(selector, el));
    nodes.forEach(function (node) {
      Object.keys(HOOK_LABELS).forEach(function (name) {
        if (!node.hasAttribute(name)) return;
        var value = node.getAttribute(name);
        var token = HOOK_LABELS[name] + (VALUED[name] && value && value !== 'true' ? ':' + value : '');
        if (!seen[token]) { seen[token] = true; found.push(token); }
      });
    });
    return found;
  }
  function Inspect() {
    var self = this;
    this.on = false;
    this.mode = 'components';
    this.entries = [];
    this.current = null;
    this.buttons = all('[data-nc-live="inspect"]');
    this.huds = all('[data-nc-live-inspect-hud]');
    this.flashTimer = 0;
    this.buttons.forEach(function (button) {
      button.setAttribute('aria-pressed', 'false');
      var onClick = function () { self.toggle(); };
      button.addEventListener('click', onClick);
      state.cleanups.push(function () { button.removeEventListener('click', onClick); button.removeAttribute('aria-pressed'); });
    });
    var onKey = function (event) { if (event.key === 'Escape' && self.on) { self.set(false); self.buttons[0] && self.buttons[0].focus(); } };
    var onMove = function (event) { if (self.on && event.pointerType !== 'touch') self.point(event.target); };
    var onDown = function (event) { if (self.on) self.point(event.target); };
    var onScroll = function () { if (self.on) self.schedule(); };
    doc.addEventListener('keydown', onKey);
    doc.addEventListener('pointermove', onMove, { passive: true });
    doc.addEventListener('pointerdown', onDown, { passive: true });
    win.addEventListener('scroll', onScroll, { passive: true });
    win.addEventListener('resize', onScroll);
    state.cleanups.push(function () {
      doc.removeEventListener('keydown', onKey); doc.removeEventListener('pointermove', onMove); doc.removeEventListener('pointerdown', onDown);
      win.removeEventListener('scroll', onScroll); win.removeEventListener('resize', onScroll);
      self.set(false);
    });
    // A step that asks for a flash gets one when the motion runtime marks it active.
    var flashers = all('[data-nc-live-inspect-flash]').filter(function (el) { var v = attr(el, 'inspect-flash', ''); return v !== '' && v !== 'off'; });
    if (flashers.length && 'MutationObserver' in win) {
      var observer = new win.MutationObserver(function (mutations) {
        mutations.forEach(function (m) {
          var el = m.target;
          if (el.getAttribute('data-nc-motion-state') !== 'active') return;
          var now = Date.now();
          if (el.__ncFlashed && now - el.__ncFlashed < 8000) return;
          el.__ncFlashed = now;
          self.flash(attr(el, 'inspect-flash', 'components'));
        });
      });
      flashers.forEach(function (el) { observer.observe(el, { attributes: true, attributeFilter: ['data-nc-motion-state'] }); });
      state.cleanups.push(function () { observer.disconnect(); });
    }
  }
  Inspect.prototype.toggle = function () { this.set(!this.on); };
  /**
   * Switch the layer on or off. A flash (`quiet`) shows the boxes for a
   * moment without the panel and without pressing the buttons: it is a
   * glance, not the mode.
   */
  Inspect.prototype.set = function (on, mode, quiet) {
    var self = this;
    win.clearTimeout(this.flashTimer);
    this.mode = mode || 'components';
    if (on === this.on && !mode) { this.paint(); return; }
    this.on = on;
    this.buttons.forEach(function (b) { b.setAttribute('aria-pressed', on && !quiet ? 'true' : 'false'); });
    if (on) {
      root.setAttribute('data-nc-live-inspect', this.mode);
      this.build();
      if (!quiet) this.huds.forEach(function (h) { h.removeAttribute('hidden'); });
      this.current = undefined;
      this.point(null);
      this.paint();
    } else {
      root.removeAttribute('data-nc-live-inspect');
      this.huds.forEach(function (h) { h.setAttribute('hidden', ''); });
      if (this.layer && this.layer.parentNode) this.layer.parentNode.removeChild(this.layer);
      this.layer = null;
      this.entries = [];
      this.current = null;
    }
  };
  Inspect.prototype.flash = function (mode) {
    var self = this;
    if (this.on && !this.flashTimer) return;
    this.set(true, mode, true);
    this.entries.forEach(function (e) { e.box.setAttribute('data-nc-live-state', 'in'); });
    this.flashTimer = win.setTimeout(function () {
      self.entries.forEach(function (e) { e.box.setAttribute('data-nc-live-state', 'out'); });
      self.flashTimer = win.setTimeout(function () { self.flashTimer = 0; self.set(false); }, 420);
    }, num(root, 'flash', 2200));
  };
  Inspect.prototype.build = function () {
    var self = this;
    if (this.layer && this.layer.parentNode) this.layer.parentNode.removeChild(this.layer);
    this.layer = doc.createElement('div');
    this.layer.setAttribute('data-nc-live-inspect-layer', '');
    this.layer.setAttribute('aria-hidden', 'true');
    this.entries = [];
    var total = 0;
    all('.nc-component').forEach(function (el) {
      if (!visible(el) || el.closest('[data-nc-live-inspect-hud]')) return;
      var match = /(?:^|\s)nc-component--([\w-]+)/.exec(el.className);
      var name = match ? match[1] : el.tagName.toLowerCase();
      var depth = 0, p = el.parentElement;
      while (p) { if (p.classList && p.classList.contains('nc-component')) depth++; p = p.parentElement; }
      var elements = el.querySelectorAll('*').length + 1;
      var hooks = hooksOf(el);
      var box = doc.createElement('div');
      box.setAttribute('data-nc-live-box', '');
      box.setAttribute('data-nc-live-state', 'hold');
      box.style.setProperty('--nc-live-depth', String(depth));
      box.appendChild(doc.createElement('i'));
      var label = doc.createElement('span');
      var b = doc.createElement('b');
      b.textContent = self.mode === 'hooks' ? (hooks.length ? hooks.slice(0, 3).join(' · ') + (hooks.length > 3 ? ' +' + (hooks.length - 3) : '') : name) : name;
      label.appendChild(b);
      if (self.mode !== 'hooks') { var count = doc.createElement('em'); count.textContent = String(elements); label.appendChild(count); }
      box.appendChild(label);
      self.layer.appendChild(box);
      self.entries.push({ el: el, box: box, name: name, elements: elements, hooks: hooks });
      total++;
    });
    doc.body.appendChild(this.layer);
    this.fill('[data-nc-live-inspect-count]', String(total));
  };
  Inspect.prototype.fill = function (selector, text) {
    this.huds.forEach(function (h) { all(selector, h).forEach(function (el) { el.textContent = text; }); });
  };
  Inspect.prototype.point = function (target) {
    var el = target && target.closest ? target.closest('.nc-component') : null;
    if (el === this.current) return;
    this.current = el;
    var entry = null;
    this.entries.forEach(function (e) {
      if (e.el === el) { entry = e; e.box.setAttribute('data-nc-live-current', ''); } else e.box.removeAttribute('data-nc-live-current');
    });
    this.fill('[data-nc-live-inspect-name]', entry ? entry.name : '—');
    this.fill('[data-nc-live-inspect-nodes]', entry ? String(entry.elements) : '');
    this.fill('[data-nc-live-inspect-hooks]', entry ? (entry.hooks.length ? entry.hooks.join(' · ') : '—') : '');
    this.huds.forEach(function (h) {
      all('[data-nc-live-inspect-detail]', h).forEach(function (el) { if (entry) el.removeAttribute('hidden'); else el.setAttribute('hidden', ''); });
    });
  };
  Inspect.prototype.schedule = function () {
    var self = this;
    if (this.painting) return;
    this.painting = true;
    win.requestAnimationFrame(function () { self.painting = false; self.paint(); });
  };
  Inspect.prototype.paint = function () {
    if (!this.on) return;
    var vh = win.innerHeight, vw = win.innerWidth;
    this.entries.forEach(function (e) {
      var r = e.el.getBoundingClientRect();
      var off = r.bottom < -160 || r.top > vh + 160 || r.right < 0 || r.left > vw;
      e.box.style.display = off ? 'none' : '';
      if (off) return;
      e.box.style.transform = 'translate(' + r.left.toFixed(1) + 'px,' + r.top.toFixed(1) + 'px)';
      e.box.style.width = r.width.toFixed(1) + 'px';
      e.box.style.height = r.height.toFixed(1) + 'px';
    });
  };

  /* ── Stages: which section, and how far into it ─────────────── */
  function Stages(host) {
    var self = this;
    this.host = host;
    this.links = all('a[href*="#"]', host).map(function (link) {
      var hash = link.getAttribute('href').split('#')[1];
      var target = hash ? doc.getElementById(decodeURIComponent(hash)) : null;
      if (!target) return null;
      link.setAttribute('data-nc-live-stage-link', '');
      return { link: link, target: target, hash: hash };
    }).filter(Boolean);
    if (!this.links.length) return;
    this.offset = num(host, 'offset', 96);
    this.active = -2;
    this.segments = attr(host, 'rail', '') === 'segments';
    this.track = attr(host, 'centre', '') === 'true' ? scrollerOf(this.links[0].link, host) : null;
    var onScroll = function () { want(self); };
    // Phones resize the window while the address bar comes and goes: only a new width lays the track out again.
    var onResize = function () {
      if (!self.track || self.track.clientWidth !== self.width) { self.inset(); if (self.track) self.layout(); }
      want(self);
    };
    win.addEventListener('scroll', onScroll, { passive: true });
    win.addEventListener('resize', onResize);
    state.cleanups.push(function () {
      win.removeEventListener('scroll', onScroll); win.removeEventListener('resize', onResize);
      self.links.forEach(function (l) {
        l.link.removeAttribute('data-nc-live-state'); l.link.removeAttribute('data-nc-live-stage-link'); l.link.removeAttribute('aria-current');
        ['--nc-live-progress', '--nc-live-rail-start', '--nc-live-rail-end'].forEach(function (p) { l.link.style.removeProperty(p); });
      });
      host.removeAttribute('data-nc-live-active'); host.removeAttribute('data-nc-live-index'); host.removeAttribute('data-nc-live-changing'); host.style.removeProperty('--nc-live-progress');
    });
    this.inset();
    if (this.track) this.follow();
    want(this);
  }
  /** The nearest element between a link and its host that scrolls sideways. */
  function scrollerOf(link, host) {
    for (var el = link.parentNode; el && el.nodeType === 1; el = el.parentNode) {
      if (/auto|scroll/.test(win.getComputedStyle(el).overflowX)) return el;
      if (el === host) break;
    }
    return null;
  }
  // A segment covers its label, not the link's padding (the tap target stays the whole link).
  Stages.prototype.inset = function () {
    if (!this.segments) return;
    this.links.forEach(function (l) {
      var style = win.getComputedStyle(l.link);
      l.link.style.setProperty('--nc-live-rail-start', style.paddingLeft);
      l.link.style.setProperty('--nc-live-rail-end', style.paddingRight);
    });
  };
  // A bar that scrolls sideways keeps the active stage in its middle. The track is
  // padded so the first and the last stage can reach the middle too (or, when every
  // stage fits, so the row sits centred and nothing scrolls); it follows the page
  // unless the reader is swiping it, and its edges fade while stages hide beyond them.
  Stages.prototype.follow = function () {
    var self = this, track = this.track;
    this.centred = -2;  // the stage the track was last brought to
    this.held = 0;      // until when the reader's own swipe (or tap) holds the track
    this.target = -1;   // the stage a tapped link is taking the page to
    track.setAttribute('data-nc-live-stage-track', '');
    var hold = function () { self.held = Date.now() + 1500; self.centred = -2; };
    var wheel = function (event) { if (Math.abs(event.deltaX) > Math.abs(event.deltaY)) hold(); };
    var tap = function (event) {
      var link = event.target && event.target.closest ? event.target.closest('a[data-nc-live-stage-link]') : null;
      for (var i = 0; i < self.links.length; i++) {
        // On the way to it the page passes other sections: the track waits for this one.
        if (self.links[i].link === link) { self.target = i; self.held = Date.now() + 2500; self.centre(i); return; }
      }
    };
    var fade = function () { self.fade(); };
    var live = true;
    track.addEventListener('pointerdown', hold, { passive: true });
    track.addEventListener('touchstart', hold, { passive: true });
    track.addEventListener('wheel', wheel, { passive: true });
    track.addEventListener('click', tap);
    track.addEventListener('scroll', fade, { passive: true });
    // Web fonts change the labels' widths, and with them the padding.
    if (doc.fonts && doc.fonts.ready) doc.fonts.ready.then(function () { if (live) self.layout(); });
    state.cleanups.push(function () {
      live = false;
      track.removeEventListener('pointerdown', hold); track.removeEventListener('touchstart', hold); track.removeEventListener('wheel', wheel);
      track.removeEventListener('click', tap); track.removeEventListener('scroll', fade);
      track.removeAttribute('data-nc-live-stage-track'); track.removeAttribute('data-nc-live-fade');
      track.style.removeProperty('padding-left'); track.style.removeProperty('padding-right');
    });
    this.layout();
  };
  Stages.prototype.layout = function () {
    var track = this.track, width = this.width = track.clientWidth;
    if (!width) return; // not shown at this width
    var first = this.links[0].link, last = this.links[this.links.length - 1].link;
    track.style.paddingLeft = track.style.paddingRight = '0px';
    var row = last.getBoundingClientRect().right - first.getBoundingClientRect().left;
    var start = (width - row) / 2, end = start;
    if (row > width) { start = (width - first.offsetWidth) / 2; end = (width - last.offsetWidth) / 2; }
    track.style.paddingLeft = Math.max(0, start).toFixed(1) + 'px';
    track.style.paddingRight = Math.max(0, end).toFixed(1) + 'px';
    this.centre(this.active, true);
    this.fade();
  };
  Stages.prototype.centre = function (index, instant) {
    var track = this.track, max = track.scrollWidth - track.clientWidth;
    this.centred = index;
    if (max <= 0) return;
    // Before the first section the first stage waits in the middle.
    var r = this.links[Math.max(0, index)].link.getBoundingClientRect(), box = track.getBoundingClientRect();
    var left = clamp(track.scrollLeft + r.left + r.width / 2 - box.left - track.clientWidth / 2, 0, max);
    if (Math.abs(left - track.scrollLeft) < 1) return;
    if (instant || state.reduced || !track.scrollTo) track.scrollLeft = left;
    else track.scrollTo({ left: left, behavior: 'smooth' });
  };
  Stages.prototype.fade = function () {
    var track = this.track, max = track.scrollWidth - track.clientWidth, x = track.scrollLeft;
    var edges = max <= 1 ? '' : x <= 1 ? 'end' : x >= max - 1 ? 'start' : 'both';
    if (track.getAttribute('data-nc-live-fade') !== edges) track.setAttribute('data-nc-live-fade', edges);
  };
  Stages.prototype.steer = function (active, first) {
    var now = Date.now();
    if (this.target >= 0 && (active === this.target || now >= this.held)) { this.target = -1; this.held = 0; }
    if (now >= this.held && this.centred !== active) this.centre(active, first);
  };
  Stages.prototype.tick = function () {
    var self = this, y = win.pageYOffset, docHeight = Math.max(doc.body.scrollHeight, root.scrollHeight);
    var tops = this.links.map(function (l) { return l.target.getBoundingClientRect().top + y; });
    var active = -1;
    tops.forEach(function (top, i) { if (top - self.offset <= y) active = i; });
    if (y + win.innerHeight >= docHeight - 2) active = this.links.length - 1;
    var progress = 0;
    this.links.forEach(function (l, i) {
      var end = i + 1 < tops.length ? tops[i + 1] : Math.max(tops[i] + l.target.offsetHeight, docHeight - win.innerHeight + self.offset);
      var p = i < active ? 1 : i > active ? 0 : clamp((y + self.offset - tops[i]) / Math.max(1, end - tops[i]), 0, 1);
      if (i === active) progress = p;
      l.link.style.setProperty('--nc-live-progress', p.toFixed(3));
      var s = i < active ? 'past' : i > active ? 'upcoming' : 'active';
      if (l.link.getAttribute('data-nc-live-state') !== s) {
        l.link.setAttribute('data-nc-live-state', s);
        if (s === 'active') l.link.setAttribute('aria-current', 'location'); else l.link.removeAttribute('aria-current');
      }
    });
    this.host.style.setProperty('--nc-live-progress', progress.toFixed(3));
    var first = this.active === -2;
    if (active !== this.active) {
      this.active = active;
      this.host.setAttribute('data-nc-live-active', active >= 0 ? this.links[active].hash : '');
      this.host.setAttribute('data-nc-live-index', String(active + 1));
      var index = active >= 0 ? (active + 1 < 10 ? '0' : '') + (active + 1) : '';
      all('[data-nc-live-count="stage"]', this.host).forEach(function (el) { el.textContent = index; });
      if (!first && !state.reduced) {
        this.host.setAttribute('data-nc-live-changing', '');
        win.clearTimeout(this.timer);
        this.timer = win.setTimeout(function () { self.host.removeAttribute('data-nc-live-changing'); }, 520);
      }
    }
    if (this.track) this.steer(active, first);
    return false;
  };

  /* ── Summary: a form mirrored as the reader types ───────────── */
  function Summary(host) {
    var selector = attr(host, 'form', ''), form = selector ? doc.querySelector(selector) : null;
    var scope = host.parentElement;
    while (!form && scope && scope !== doc.body) { form = scope.querySelector('form'); scope = scope.parentElement; }
    if (!form) return;
    var fields = all('[data-nc-live-field]', host);
    // What a choice says, not its stored value: a card's own label, else the label for it.
    function choiceText(input) {
      var card = input.closest('label'), own = card && card.querySelector('[data-part="choice-label"]');
      if (own) return own.textContent.trim();
      var label = input.id ? form.querySelector('label[for="' + CSS.escape(input.id) + '"]') : null;
      return (label || card) ? (label || card).textContent.trim() : String(input.value || '');
    }
    function valueOf(name) {
      var control = form.elements[name] || form.elements[name + '[]'];
      if (!control) return '';
      // Radios and checkbox groups come as a list: say every chosen one.
      if (control.length !== undefined && !control.tagName) {
        var picked = [];
        for (var i = 0; i < control.length; i++) if ((control[i].type === 'radio' || control[i].type === 'checkbox') && control[i].checked) picked.push(choiceText(control[i]));
        if (picked.length || control[0].type === 'radio' || control[0].type === 'checkbox') return picked.join(', ');
        control = control[0];
      }
      if (control.tagName === 'SELECT') { var o = control.selectedOptions && control.selectedOptions[0]; return control.value === '' || !o ? '' : o.text.trim(); }
      if (control.type === 'checkbox') return control.checked ? '✓' : '';
      return String(control.value || '').trim();
    }
    function update() {
      var any = false;
      fields.forEach(function (field) {
        var value = valueOf(field.getAttribute('data-nc-live-field'));
        var max = num(field, 'max', 0);
        if (max && value.length > max) value = value.slice(0, max - 1) + '…';
        field.textContent = value === '' ? attr(field, 'placeholder', '—') : value;
        field.setAttribute('data-nc-live-state', value === '' ? 'empty' : 'filled');
        if (value !== '') any = true;
      });
      host.setAttribute('data-nc-live-state', any ? 'active' : 'empty');
    }
    form.addEventListener('input', update);
    form.addEventListener('change', update);
    form.addEventListener('reset', function () { win.setTimeout(update, 0); });
    state.cleanups.push(function () { form.removeEventListener('input', update); form.removeEventListener('change', update); host.removeAttribute('data-nc-live-state'); fields.forEach(function (f) { f.removeAttribute('data-nc-live-state'); }); });
    update();
  }

  /* ── Stagger: items enter whenever their container becomes visible ── */
  function Stagger(host) {
    if (state.reduced || !('MutationObserver' in win)) return;
    var items = all(attr(host, 'items', ':scope > *'), host);
    if (!items.length) return;
    var step = num(host, 'step', 55), shown = null, observers = [];
    function paint() {
      var now = visible(host);
      if (now === shown) return;
      shown = now;
      items.forEach(function (item, i) {
        if (now) {
          item.setAttribute('data-nc-live-state', 'out');
          item.style.transitionDelay = (i * step) + 'ms';
          win.requestAnimationFrame(function () { win.requestAnimationFrame(function () { item.setAttribute('data-nc-live-state', 'in'); }); });
        } else { item.style.transitionDelay = ''; item.setAttribute('data-nc-live-state', 'out'); }
      });
    }
    var p = host;
    while (p && p !== doc.body) {
      var o = new win.MutationObserver(paint);
      o.observe(p, { attributes: true, attributeFilter: ['class', 'hidden', 'style'] });
      observers.push(o);
      p = p.parentElement;
    }
    state.cleanups.push(function () { observers.forEach(function (o) { o.disconnect(); }); items.forEach(function (i) { i.removeAttribute('data-nc-live-state'); i.style.transitionDelay = ''; }); });
    paint();
  }

  /* ── Tilt: lean toward the pointer ──────────────────────────── */
  function Tilt(el) {
    if (state.reduced || state.coarse) return;
    var self = this;
    this.el = el;
    this.max = num(el, 'max', 3);
    this.rx = 0; this.ry = 0; this.tx = 0; this.ty = 0;
    var onMove = function (event) {
      var r = el.getBoundingClientRect();
      self.tx = (0.5 - (event.clientY - r.top) / r.height) * self.max;
      self.ty = ((event.clientX - r.left) / r.width - 0.5) * self.max;
      want(self);
    };
    var onLeave = function () { self.tx = self.ty = 0; want(self); };
    el.addEventListener('pointermove', onMove, { passive: true });
    el.addEventListener('pointerleave', onLeave);
    state.cleanups.push(function () { el.removeEventListener('pointermove', onMove); el.removeEventListener('pointerleave', onLeave); el.style.transform = ''; });
  }
  Tilt.prototype.tick = function () {
    this.rx += (this.tx - this.rx) * 0.12;
    this.ry += (this.ty - this.ry) * 0.12;
    var settled = Math.abs(this.rx - this.tx) < 0.01 && Math.abs(this.ry - this.ty) < 0.01;
    if (settled && this.tx === 0 && this.ty === 0) { this.el.style.transform = ''; this.rx = this.ry = 0; return false; }
    this.el.style.transform = 'perspective(1400px) rotateX(' + this.rx.toFixed(3) + 'deg) rotateY(' + this.ry.toFixed(3) + 'deg)';
    return !settled;
  };

  /* ── Boxes shared by the layers of a region and the inspect layer ── */
  function makeBox(label, meta, depth) {
    var box = doc.createElement('div');
    box.setAttribute('data-nc-live-box', '');
    if (depth) box.style.setProperty('--nc-live-depth', String(depth));
    box.appendChild(doc.createElement('i'));
    var span = doc.createElement('span');
    var b = doc.createElement('b');
    b.textContent = label;
    span.appendChild(b);
    if (meta) { var em = doc.createElement('em'); em.textContent = meta; span.appendChild(em); }
    box.appendChild(span);
    return box;
  }
  function placeBox(box, r, base) {
    var top = r.top - base.top, left = r.left - base.left;
    box.style.transform = 'translate(' + left.toFixed(1) + 'px,' + top.toFixed(1) + 'px)';
    box.style.width = r.width.toFixed(1) + 'px';
    box.style.height = r.height.toFixed(1) + 'px';
    var beside = r.height < 40 && r.right + 120 < base.right;
    box.setAttribute('data-nc-live-label', beside ? 'right' : r.height < 40 ? 'below' : 'inside');
  }

  /* ── The theme, indexed by what it computes to ───────────────
   * A page never carries its token names in the markup; they are variables in
   * the theme stylesheet. Probing each variable once gives the map from a
   * computed colour or font stack back to its name, so a label can say
   * `color.primary` instead of `rgb(255, 74, 28)`. Re-indexed when the mode flips. */
  var COLOR_PRIORITY = ['primary', 'foreground', 'background', 'muted-foreground', 'subtle', 'surface', 'surface-2', 'line', 'line-strong', 'primary-foreground', 'primary-soft', 'success', 'warning', 'danger'];
  var FONT_PRIORITY = ['display', 'body', 'mono', 'serif', 'heading'];
  var themeCache = null;
  function themeIndex() {
    if (themeCache) return themeCache;
    var names = { color: [], font: [] }, seen = {};
    all('style').forEach(function (s) {
      var re = /--(color|font)-([a-z0-9-]+)\s*:/g, m, text = s.textContent || '';
      while ((m = re.exec(text))) { var key = m[1] + '-' + m[2]; if (!seen[key]) { seen[key] = true; names[m[1]].push(m[2]); } }
    });
    var rank = function (list) { return function (a, b) { var ia = list.indexOf(a), ib = list.indexOf(b); ia = ia < 0 ? 99 : ia; ib = ib < 0 ? 99 : ib; return ia - ib || a.length - b.length; }; };
    var probe = doc.createElement('span');
    probe.style.position = 'absolute'; probe.style.visibility = 'hidden'; probe.style.pointerEvents = 'none';
    doc.body.appendChild(probe);
    var colors = {}, fonts = {};
    names.color.sort(rank(COLOR_PRIORITY)).forEach(function (n) {
      probe.style.color = 'var(--color-' + n + ')';
      var c = win.getComputedStyle(probe).color;
      if (!colors[c]) colors[c] = n;
    });
    names.font.sort(rank(FONT_PRIORITY)).forEach(function (n) {
      probe.style.fontFamily = 'var(--font-' + n + ')';
      var f = win.getComputedStyle(probe).fontFamily;
      if (!fonts[f]) fonts[f] = n;
    });
    doc.body.removeChild(probe);
    themeCache = { colors: colors, fonts: fonts };
    return themeCache;
  }
  paletteListeners.push(function () { themeCache = null; });
  function colorName(idx, value) { return idx.colors[value] ? 'color.' + idx.colors[value] : value.replace(/\s+/g, ''); }
  function tokenLabel(el, mode) {
    var cs = win.getComputedStyle(el), idx = themeIndex(), parts = [];
    if (mode === 'surface') {
      parts.push('bg ' + colorName(idx, cs.backgroundColor));
      parts.push('text ' + colorName(idx, cs.color));
      var radius = parseFloat(cs.borderTopLeftRadius);
      if (!isNaN(radius) && radius > 0) parts.push('radius ' + (radius >= 999 ? 'full' : Math.round(radius) + 'px'));
    } else {
      var fam = cs.fontFamily, size = parseFloat(cs.fontSize), lh = parseFloat(cs.lineHeight);
      parts.push('font.' + (idx.fonts[fam] || fam.split(',')[0].replace(/["']/g, '').trim()) + ' ' + cs.fontWeight + (cs.fontStyle === 'italic' ? ' italic' : ''));
      parts.push(Math.round(size) + 'px' + (lh && !isNaN(lh) ? ' / ' + (lh / size).toFixed(2) : ''));
      var ls = parseFloat(cs.letterSpacing);
      if (!isNaN(ls) && ls !== 0) parts.push((ls / size).toFixed(3).replace(/0+$/, '') + 'em');
      parts.push(colorName(idx, cs.color));
    }
    return parts.join(' · ');
  }
  /** The hooks declared on this very element (not its descendants). */
  function hooksOn(el) {
    var found = [];
    Object.keys(HOOK_LABELS).forEach(function (name) {
      if (!el.hasAttribute(name)) return;
      var value = el.getAttribute(name);
      found.push(HOOK_LABELS[name] + (VALUED[name] && value && value !== 'true' ? ':' + value : ''));
    });
    return found;
  }

  /* ── Layers: a region shown one stratum at a time ───────────── */
  function Layers(host) {
    var self = this;
    this.host = host;
    this.region = host.querySelector('[data-nc-live-layers-region]') || host;
    this.buttons = all('[data-nc-live-layer]', host).filter(function (b) { return b.tagName === 'BUTTON'; });
    this.layer = '';
    this.built = {};
    this.overlay = doc.createElement('div');
    this.overlay.setAttribute('data-nc-live-layers-overlay', '');
    this.overlay.setAttribute('aria-hidden', 'true');
    this.region.appendChild(this.overlay);
    state.created.push(this.overlay);
    this.names = this.buttons.map(function (b) { return b.getAttribute('data-nc-live-layer'); });
    if (this.names.indexOf('output') === -1) this.names.push('output');
    this.buttons.forEach(function (button, i) {
      var name = button.getAttribute('data-nc-live-layer');
      var onClick = function () { self.show(name, true); };
      var onKey = function (event) {
        var delta = event.key === 'ArrowDown' || event.key === 'ArrowRight' ? 1 : event.key === 'ArrowUp' || event.key === 'ArrowLeft' ? -1 : 0;
        if (!delta) return;
        event.preventDefault();
        var next = self.buttons[(i + delta + self.buttons.length) % self.buttons.length];
        next.focus();
        self.show(next.getAttribute('data-nc-live-layer'), true);
      };
      button.addEventListener('click', onClick);
      button.addEventListener('keydown', onKey);
      state.cleanups.push(function () { button.removeEventListener('click', onClick); button.removeEventListener('keydown', onKey); button.removeAttribute('aria-pressed'); });
      var count = button.querySelector('[data-nc-live-layer-count]');
      if (count) count.textContent = String(name === 'output' ? self.region.querySelectorAll('*').length : self.collect(name).length);
    });
    if (!state.coarse) {
      var onOver = function (event) { self.point(event.target); };
      var onOut = function () { self.point(null); };
      this.region.addEventListener('pointerover', onOver);
      this.region.addEventListener('pointerleave', onOut);
      state.cleanups.push(function () { self.region.removeEventListener('pointerover', onOver); self.region.removeEventListener('pointerleave', onOut); });
    }
    state.cleanups.push(function () { host.removeAttribute('data-nc-live-layer'); host.removeAttribute('data-nc-live-state'); });
    var boot = state.reduced ? [] : attr(host, 'boot', '').split(/\s+/).filter(Boolean);
    if (boot.length) {
      host.setAttribute('data-nc-live-state', 'booting');
      var step = num(host, 'step', 640), i = 0;
      var advance = function () {
        if (self.touched) return;
        if (i >= boot.length) { host.setAttribute('data-nc-live-state', 'ready'); return; }
        self.show(boot[i++], false);
        win.setTimeout(advance, step);
      };
      advance();
    } else {
      host.setAttribute('data-nc-live-state', 'ready');
      this.show('output', false);
    }
  }
  /** What a layer marks in the region. */
  Layers.prototype.collect = function (name) {
    var region = this.region, entries = [];
    if (name === 'components') {
      var own = region.closest('.nc-component');
      var roots = (own ? [own] : []).concat(all('.nc-component', region));
      roots.forEach(function (el) {
        if (!visible(el)) return;
        var match = /(?:^|\s)nc-component--([\w-]+)/.exec(el.className);
        entries.push({ target: el, label: match ? match[1] : el.tagName.toLowerCase(), meta: String(el.querySelectorAll('*').length + 1), root: el === own });
      });
      all('[data-nc-live-mark]', region).forEach(function (el) {
        if (visible(el)) entries.push({ target: el, label: el.getAttribute('data-nc-live-mark'), meta: el.tagName.toLowerCase() });
      });
    } else if (name === 'theme') {
      all('[data-nc-live-token]', region).forEach(function (el) {
        if (visible(el)) entries.push({ target: el, label: tokenLabel(el, attr(el, 'token', 'text')), meta: '' });
      });
    } else if (name === 'runtime') {
      var selector = Object.keys(HOOK_LABELS).map(function (k) { return '[' + k + ']'; }).join(',');
      var hosts = [region.closest('[data-nc-live="layers"]')].concat(all(selector, region));
      hosts.forEach(function (el) {
        if (!el || !visible(el) || el.closest('[data-nc-live-layers-overlay]')) return;
        var hooks = hooksOn(el);
        if (hooks.length) entries.push({ target: el, label: hooks.join(' · '), meta: '' });
      });
    }
    return entries;
  };
  Layers.prototype.build = function (name) {
    var self = this;
    if (this.built[name]) return this.built[name];
    var wrap = doc.createElement('div');
    wrap.setAttribute('data-nc-live-layer-boxes', name);
    wrap.hidden = true;
    var entries = this.collect(name).map(function (e) {
      e.box = makeBox(e.label, e.meta, 0);
      if (e.root) e.box.setAttribute('data-nc-live-root', '');
      wrap.appendChild(e.box);
      return e;
    });
    this.overlay.appendChild(wrap);
    this.built[name] = { wrap: wrap, entries: entries };
    return this.built[name];
  };
  Layers.prototype.replace = function (name) {
    var built = this.built[name || this.layer];
    if (!built) return;
    var base = this.region.getBoundingClientRect();
    built.entries.forEach(function (e) {
      // The region's own Component box is the region itself, not the part
      // that scrolled into view.
      var r = e.target.getBoundingClientRect();
      if (e.root) r = base;
      placeBox(e.box, r, base);
    });
  };
  Layers.prototype.show = function (name, byUser) {
    var self = this;
    if (byUser) this.touched = true;
    if (name === this.layer) return;
    this.layer = name;
    this.host.setAttribute('data-nc-live-layer', name);
    this.buttons.forEach(function (b) { b.setAttribute('aria-pressed', b.getAttribute('data-nc-live-layer') === name ? 'true' : 'false'); });
    Object.keys(this.built).forEach(function (key) {
      if (key === name) return;
      var built = self.built[key];
      built.entries.forEach(function (e) { e.box.setAttribute('data-nc-live-state', 'out'); });
      win.clearTimeout(built.timer);
      built.timer = win.setTimeout(function () { if (self.layer !== key) built.wrap.hidden = true; }, 420);
    });
    if (name === 'output') return;
    var built = this.build(name);
    win.clearTimeout(built.timer);
    built.wrap.hidden = false;
    this.replace(name);
    built.entries.forEach(function (e, i) {
      e.box.removeAttribute('data-nc-live-state');
      if (state.reduced) { e.box.setAttribute('data-nc-live-state', 'hold'); return; }
      win.setTimeout(function () { if (self.layer === name) e.box.setAttribute('data-nc-live-state', 'in'); }, i * 45);
    });
  };
  Layers.prototype.point = function (target) {
    var built = this.built[this.layer];
    if (!built) return;
    built.entries.forEach(function (e) {
      var hit = target && !e.root && (e.target === target || e.target.contains(target));
      if (hit) e.box.setAttribute('data-nc-live-current', ''); else e.box.removeAttribute('data-nc-live-current');
    });
  };

  /* ── Checks: the page examined against what it claims ────────
   * Every value is measured in the visitor's browser, on this document, when
   * the host comes into view or the run button is pressed. Rows carry a
   * check name; the runtime writes the number and the state, the author
   * writes the words. */
  function luminance(rgb) {
    var m = /rgba?\(([^)]+)\)/.exec(rgb);
    if (!m) return null;
    var p = m[1].split(',').map(parseFloat);
    var f = function (c) { c /= 255; return c <= 0.03928 ? c / 12.92 : Math.pow((c + 0.055) / 1.055, 2.4); };
    return { l: 0.2126 * f(p[0]) + 0.7152 * f(p[1]) + 0.0722 * f(p[2]), rgb: p.slice(0, 3), a: p.length > 3 ? p[3] : 1 };
  }
  function backgroundOf(el) {
    var node = el;
    while (node && node !== doc.documentElement) {
      var c = luminance(win.getComputedStyle(node).backgroundColor);
      if (c && c.a >= 0.9) return c;
      node = node.parentElement;
    }
    var body = luminance(win.getComputedStyle(doc.body).backgroundColor);
    return body && body.a > 0 ? body : { l: 1, rgb: [255, 255, 255], a: 1 };
  }
  function contrastOf(el) {
    var fg = luminance(win.getComputedStyle(el).color), bg = backgroundOf(el);
    if (!fg) return null;
    if (fg.a < 1) {
      // Composite a translucent text colour onto its background first.
      var mixed = fg.rgb.map(function (c, i) { return Math.round(c * fg.a + bg.rgb[i] * (1 - fg.a)); });
      fg = luminance('rgb(' + mixed.join(',') + ')');
    }
    var hi = Math.max(fg.l, bg.l), lo = Math.min(fg.l, bg.l);
    return (hi + 0.05) / (lo + 0.05);
  }
  function fnv(text) {
    var h = 0x811c9dc5;
    for (var i = 0; i < text.length; i++) { h ^= text.charCodeAt(i); h = Math.imul(h, 0x01000193) >>> 0; }
    return ('0000000' + h.toString(16)).slice(-8);
  }
  var SKIP_STRUCT = '[data-nc-live-canvas],[data-nc-live-layers-overlay],[data-nc-live-boot-layer],[data-nc-live-inspect-layer],[data-nc-motion-mask],[data-nc-motion-unit],[data-nc-motion-sr],[data-nc-motion-line]';
  function structure() {
    var main = doc.querySelector('[data-page-main]') || doc.body, out = [];
    all('*', main).forEach(function (el) {
      if (el.closest(SKIP_STRUCT)) return;
      var m = /(?:^|\s)nc-component--([\w-]+)/.exec(el.className || '');
      out.push(el.tagName + (m ? '#' + m[1] : '') + ':' + el.children.length);
    });
    return out;
  }
  function fmtKB(bytes) { try { return (Math.round(bytes / 1024)).toLocaleString(lang()) + ' KB'; } catch (e) { return Math.round(bytes / 1024) + ' KB'; } }
  function ratio(n, m) { return n + ' / ' + m; }
  var CHECKS = {
    elements: function () { var n = (doc.querySelector('[data-page-main]') || doc.body).querySelectorAll('*').length; return { text: String(n), ok: true }; },
    components: function () { return { text: String(all('.nc-component').length), ok: true }; },
    hash: function () { return { text: fnv(structure().join('|')), ok: true }; },
    render: function () {
      var nav = win.performance && performance.getEntriesByType ? performance.getEntriesByType('navigation')[0] : null;
      var ms = nav ? Math.round(nav.responseStart - nav.startTime) : 0;
      return { text: (ms || Math.round(performance.now())) + ' ms', ok: true };
    },
    dom: function () {
      var nav = win.performance && performance.getEntriesByType ? performance.getEntriesByType('navigation')[0] : null;
      return { text: (nav ? Math.round(nav.domContentLoadedEventEnd - nav.startTime) : Math.round(performance.now())) + ' ms', ok: true };
    },
    h1: function () { var n = all('h1').length; return { text: String(n), ok: n === 1 }; },
    landmarks: function () { var list = ['header', 'main,[data-page-main]', 'nav', 'footer']; var n = list.filter(function (s) { return doc.querySelector(s); }).length; return { text: ratio(n, list.length), ok: n === list.length }; },
    headings: function () {
      var hs = all('h1,h2,h3,h4,h5,h6').filter(visible), last = 0, ok = 0;
      hs.forEach(function (h) { var l = parseInt(h.tagName.slice(1), 10); if (!last || l <= last + 1) ok++; last = l; });
      return { text: ratio(ok, hs.length), ok: ok === hs.length };
    },
    depth: function () {
      var max = 0;
      all('.nc-component').forEach(function (el) { var d = 1, p = el.parentElement; while (p) { if (p.classList && p.classList.contains('nc-component')) d++; p = p.parentElement; } max = Math.max(max, d); });
      return { text: String(max), ok: true };
    },
    lang: function () { var codes = [root.lang].concat(all('link[rel="alternate"][hreflang]').map(function (l) { return l.getAttribute('hreflang'); })).filter(function (c, i, a) { return c && c !== 'x-default' && a.indexOf(c) === i; }); return { text: codes.join(' · '), ok: codes.length > 0 }; },
    anchors: function () {
      var links = all('a[href*="#"]').filter(function (a) { var h = a.getAttribute('href').split('#'); return h[1] && (h[0] === '' || h[0] === '/' || h[0] === location.pathname); });
      var ok = links.filter(function (a) { return doc.getElementById(decodeURIComponent(a.getAttribute('href').split('#')[1])); }).length;
      return { text: ratio(ok, links.length), ok: ok === links.length };
    },
    alt: function () { var imgs = all('img'); var ok = imgs.filter(function (i) { return i.hasAttribute('alt'); }).length; return { text: ratio(ok, imgs.length), ok: ok === imgs.length }; },
    labels: function () {
      var controls = all('input:not([type=hidden]),select,textarea,button').filter(visible);
      var ok = controls.filter(function (c) {
        if (c.getAttribute('aria-label') || c.getAttribute('aria-labelledby') || c.getAttribute('title')) return true;
        if (c.tagName === 'BUTTON') return (c.textContent || '').trim() !== '';
        return !!(c.id && doc.querySelector('label[for="' + c.id + '"]')) || !!c.closest('label');
      }).length;
      return { text: ratio(ok, controls.length), ok: ok === controls.length };
    },
    contrast: function () {
      var main = doc.querySelector('[data-page-main]') || doc.body;
      var els = all('p,h1,h2,h3,h4,li,a,dt,dd,label,button', main).filter(function (el) {
        if (!visible(el) || el.closest(SKIP_STRUCT)) return false;
        var text = Array.prototype.filter.call(el.childNodes, function (n) { return n.nodeType === 3 && n.textContent.trim(); });
        return text.length > 0 && parseFloat(win.getComputedStyle(el).fontSize) >= 14;
      });
      var min = Infinity, ok = 0;
      els.forEach(function (el) { var c = contrastOf(el); if (c === null) return; min = Math.min(min, c); if (c >= 4.5) ok++; });
      var minText = min === Infinity ? '' : ' · min ' + min.toFixed(1).replace('.', ',') + ':1';
      return { text: ratio(ok, els.length) + minText, ok: ok === els.length };
    },
    targets: function () {
      // WCAG 2.5.8: a target is 24 × 24 CSS px, or no other target comes
      // within a 24 px circle around its centre. Visually hidden controls
      // (a skip link off screen) have no target to measure.
      var els = all('a,button,input:not([type=hidden]),select,textarea').filter(function (el) {
        if (!visible(el)) return false;
        var r = el.getBoundingClientRect();
        return r.width > 2 && r.height > 2;
      });
      var rects = els.map(function (el) { return el.getBoundingClientRect(); });
      // A fixed layer (a consent bar, a sticky bar) floats over the page; its
      // controls are neighbours of each other, not of what lies beneath.
      var layerOf = function (el) { var n = el; while (n && n !== doc.body) { if (win.getComputedStyle(n).position === 'fixed') return n; n = n.parentElement; } return doc.body; };
      var layers = els.map(layerOf);
      var ok = 0;
      rects.forEach(function (r, i) {
        if (r.width >= 24 && r.height >= 24) { ok++; return; }
        var cx = r.left + r.width / 2, cy = r.top + r.height / 2, clear = true;
        rects.forEach(function (o, j) {
          if (i === j || !clear || layers[i] !== layers[j]) return;
          var dx = Math.max(o.left - cx, 0, cx - o.right), dy = Math.max(o.top - cy, 0, cy - o.bottom);
          if (Math.hypot(dx, dy) < 12) clear = false;
        });
        if (clear) ok++;
      });
      return { text: ratio(ok, els.length), ok: ok === els.length };
    },
    motion: function () {
      var reduced = mq('(prefers-reduced-motion: reduce)');
      var honoured = (root.getAttribute('data-nc-live-runtime') === (reduced ? 'reduced' : 'full')) && (!root.hasAttribute('data-nc-motion-runtime') || root.getAttribute('data-nc-motion-runtime') === (reduced ? 'reduced' : 'full'));
      return { text: reduced ? 'reduce' : 'no-preference', ok: honoured };
    },
    transfer: function () {
      if (!win.performance || !performance.getEntriesByType) return { text: '—', ok: true };
      var total = 0;
      performance.getEntriesByType('navigation').concat(performance.getEntriesByType('resource')).forEach(function (e) { total += e.transferSize || e.encodedBodySize || 0; });
      return { text: fmtKB(total), ok: true };
    },
    fonts: function () {
      // Faces load when they are first used, so the count is what is in use;
      // an error, or a face fetched from another server, is the failure.
      if (!doc.fonts) return { text: '—', ok: true };
      var loaded = 0, failed = 0, foreign = 0;
      doc.fonts.forEach(function (f) { if (f.status === 'loaded') loaded++; if (f.status === 'error') failed++; });
      if (win.performance && performance.getEntriesByType) {
        performance.getEntriesByType('resource').forEach(function (e) {
          if (!/\.(woff2?|ttf|otf)(\?|$)/i.test(e.name)) return;
          try { if (new URL(e.name).origin !== location.origin) foreign++; } catch (err) { /* opaque */ }
        });
      }
      return { text: String(loaded) + (foreign ? ' · ' + foreign + ' ext' : ''), ok: failed === 0 && foreign === 0 };
    },
    icons: function () {
      var svgs = all('svg');
      var ok = svgs.filter(function (s) { return s.getAttribute('aria-hidden') === 'true' || s.getAttribute('role') === 'img' && (s.getAttribute('aria-label') || s.querySelector('title')); }).length;
      return { text: ratio(ok, svgs.length), ok: ok === svgs.length };
    },
    modes: function () { var meta = doc.querySelector('meta[name="color-scheme"]'); var v = meta ? meta.getAttribute('content') : ''; return { text: v || '—', ok: /dark/.test(v) && /light/.test(v) }; },
    scripts: function () { var s = all('script[src]'); var ext = s.filter(function (el) { try { return new URL(el.src, doc.baseURI).origin !== location.origin; } catch (e) { return false; } }).length; return { text: String(ext), ok: ext === 0 }; },
    viewport: function () { return { text: win.innerWidth + ' × ' + win.innerHeight, ok: root.scrollWidth <= root.clientWidth }; }
  };
  function Checks(host) {
    var self = this;
    this.host = host;
    this.groups = all('[data-nc-live-check-group]', host);
    this.rows = all('[data-nc-live-check]', host);
    this.selects = all('[data-nc-live-check-select]', host);
    this.ran = false;
    this.groups.forEach(function (g) { g.setAttribute('data-nc-live-state', 'upcoming'); });
    this.rows.forEach(function (r) { r.setAttribute('data-nc-live-state', 'idle'); });
    this.selects.forEach(function (b) {
      var onClick = function () { self.select(b.getAttribute('data-nc-live-check-select')); };
      b.addEventListener('click', onClick);
      state.cleanups.push(function () { b.removeEventListener('click', onClick); b.removeAttribute('aria-pressed'); b.removeAttribute('data-nc-live-state'); });
    });
    all('[data-nc-live-check-run]', host).forEach(function (b) {
      var onClick = function () { self.run(); };
      b.addEventListener('click', onClick);
      state.cleanups.push(function () { b.removeEventListener('click', onClick); });
    });
    state.cleanups.push(function () {
      win.clearTimeout(self.timer);
      host.removeAttribute('data-nc-live-state'); host.removeAttribute('data-nc-live-active');
      self.groups.forEach(function (g) { g.removeAttribute('data-nc-live-state'); g.removeAttribute('hidden'); });
      self.rows.forEach(function (r) { r.removeAttribute('data-nc-live-state'); });
    });
    if (attr(host, 'auto', 'true') !== 'false' && 'IntersectionObserver' in win) {
      this.observer = new win.IntersectionObserver(function (entries) {
        if (entries[0].isIntersecting && !self.ran) { self.run(); self.observer.disconnect(); }
      }, { threshold: 0.25 });
      this.observer.observe(host);
      state.cleanups.push(function () { self.observer.disconnect(); });
    }
    this.select(this.groups.length ? this.groups[0].getAttribute('data-nc-live-check-group') : '');
  }
  Checks.prototype.select = function (key) {
    var self = this;
    this.host.setAttribute('data-nc-live-active', key);
    this.groups.forEach(function (g) {
      var mine = g.getAttribute('data-nc-live-check-group') === key;
      if (mine) g.removeAttribute('hidden'); else g.setAttribute('hidden', '');
      if (g.getAttribute('data-nc-live-state') !== 'done') g.setAttribute('data-nc-live-state', mine ? 'active' : 'upcoming');
    });
    this.selects.forEach(function (b) {
      var mine = b.getAttribute('data-nc-live-check-select') === key;
      b.setAttribute('aria-pressed', mine ? 'true' : 'false');
      b.setAttribute('data-nc-live-state', mine ? 'active' : (b.getAttribute('data-nc-live-state') === 'done' ? 'done' : 'upcoming'));
    });
  };
  Checks.prototype.run = function () {
    var self = this, host = this.host;
    win.clearTimeout(this.timer);
    this.ran = true;
    host.setAttribute('data-nc-live-state', 'running');
    this.rows.forEach(function (r) { r.setAttribute('data-nc-live-state', 'idle'); });
    this.groups.forEach(function (g) { g.setAttribute('data-nc-live-state', 'upcoming'); });
    this.selects.forEach(function (b) { b.removeAttribute('data-nc-live-state'); });
    var queue = [];
    this.groups.forEach(function (g) {
      var key = g.getAttribute('data-nc-live-check-group');
      queue.push({ group: key, el: g, rows: all('[data-nc-live-check]', g) });
    });
    if (!queue.length) queue.push({ group: '', el: null, rows: this.rows });
    var gi = 0, ri = 0;
    var instant = state.reduced || attr(host, 'pace', '') === 'instant';
    var step = function () {
      var item = queue[gi];
      if (!item) { host.setAttribute('data-nc-live-state', 'done'); return; }
      if (ri === 0) {
        if (item.el) self.select(item.group);
        if (item.el) item.el.setAttribute('data-nc-live-state', 'active');
      }
      var row = item.rows[ri];
      if (!row) {
        if (item.el) item.el.setAttribute('data-nc-live-state', 'done');
        var summary = item.rows.filter(function (r) { return r.getAttribute('data-nc-live-state') === 'pass'; }).length;
        all('[data-nc-live-check-summary]', host).forEach(function (s) {
          if (s.closest('[data-nc-live-check-select]') && s.closest('[data-nc-live-check-select]').getAttribute('data-nc-live-check-select') === item.group) s.textContent = ratio(summary, item.rows.length);
        });
        self.selects.forEach(function (b) { if (b.getAttribute('data-nc-live-check-select') === item.group) b.setAttribute('data-nc-live-state', 'done'); });
        gi++; ri = 0;
        self.timer = win.setTimeout(step, instant ? 0 : 420);
        return;
      }
      row.setAttribute('data-nc-live-state', 'running');
      var fn = CHECKS[row.getAttribute('data-nc-live-check')];
      var result;
      try { result = fn ? fn() : { text: '—', ok: true }; } catch (e) { result = { text: '—', ok: false }; }
      var write = function () {
        all('[data-nc-live-check-result]', row).forEach(function (r) { r.textContent = result.text; });
        row.setAttribute('data-nc-live-state', result.ok ? 'pass' : 'warn');
        ri++;
        self.timer = win.setTimeout(step, instant ? 0 : 130);
      };
      if (instant) write(); else self.timer = win.setTimeout(write, 160);
    };
    step();
  };

  /* ── Typeset: a sentence set to fill its space by a solver ────
   * The host holds words. The runtime partitions them into lines, sizes each
   * line so it spans the host's width exactly (or aligns it, when filling
   * would make it too large), and keeps the whole within the height it was
   * given. Every arrangement is a solution; which one is shown is a function
   * of the inputs — pointer position, a press, the viewport — so the layout
   * is computed, not drawn. Pressing shows the frame the solver worked in. */
  function Typeset(host) {
    var self = this;
    this.host = host;
    this.scope = host.closest('[data-nc-live-typeset-scope]') || host.parentElement;
    this.budgetEl = query(attr(host, 'budget', '')) || host.parentElement;
    var spans = all('[data-nc-live-word]', host).filter(function (w) { return (w.textContent || '').trim() !== ''; });
    if (spans.length < 2) return;
    // Whatever else the host holds (the spaces that keep the sentence readable
    // without the runtime) has no place in the solved lines.
    var others = Array.prototype.filter.call(host.children, function (el) { return !el.hasAttribute('data-nc-live-word'); });
    others.forEach(function (el) { el.setAttribute('hidden', ''); });
    state.cleanups.push(function () { others.forEach(function (el) { el.removeAttribute('hidden'); }); });
    // Tokens: a word that must stay with the one before joins its token.
    this.tokens = [];
    spans.forEach(function (w) {
      if (w.hasAttribute('data-nc-live-keep') && self.tokens.length) self.tokens[self.tokens.length - 1].push(w);
      else self.tokens.push([w]);
    });
    this.lines = [];
    this.widths = {};
    host.__ncTypeset = this;
    // Where the solver starts before any input: weight on the first line, a
    // dense arrangement (the authored `-x`/`-y`, else this).
    this.input = { x: num(host, 'x', 0.15), y: num(host, 'y', 0.4) };
    this.cycle = 0;
    this.current = null;
    host.setAttribute('data-nc-live-input', state.coarse ? 'coarse' : 'fine');
    // The faces decide every width. Until they are in (at most a moment, and
    // instantly on a repeat visit) the sentence waits rather than being set
    // twice; a fallback face would give a different poster.
    var ready = function () {
      if (self.settled) return;
      self.settled = true;
      self.measure();
      self.solve(false);
      host.setAttribute('data-nc-live-state', 'ready');
    };
    if (doc.fonts && doc.fonts.status !== 'loaded') {
      host.setAttribute('data-nc-live-state', 'pending');
      doc.fonts.ready.then(ready);
      win.setTimeout(ready, 600);
    } else ready();
    this.bind();
    state.cleanups.push(function () {
      win.clearTimeout(self.holdTimer);
      self.lines.forEach(function (line) { if (line.parentNode) line.parentNode.removeChild(line); });
      spans.forEach(function (w) { host.appendChild(w); w.style.cssText = ''; });
      host.removeAttribute('data-nc-live-state'); host.removeAttribute('data-nc-live-input'); host.removeAttribute('data-nc-live-lines');
      host.style.cssText = '';
    });
  }
  /** Natural width of every contiguous run of tokens at a base size, measured in one batch. */
  Typeset.prototype.measure = function () {
    var self = this, n = this.tokens.length, probes = [], sheet = doc.createElement('div');
    sheet.setAttribute('data-nc-live-typeset-measure', '');
    sheet.style.cssText = 'position:absolute;left:-99999px;top:0;visibility:hidden;pointer-events:none;width:max-content;display:flex;flex-direction:column;align-items:flex-start';
    for (var a = 0; a < n; a++) {
      for (var b = a; b < n; b++) {
        var line = doc.createElement('div');
        line.setAttribute('data-nc-live-line', '');
        // Shrink-to-fit, so the width is the run's own and not the sheet's.
        line.style.cssText = 'font-size:100px;display:inline-flex;width:auto;padding:0';
        for (var i = a; i <= b; i++) self.tokens[i].forEach(function (w) { line.appendChild(w.cloneNode(true)); });
        sheet.appendChild(line);
        probes.push({ key: a + ':' + b, el: line });
      }
    }
    this.host.appendChild(sheet);
    probes.forEach(function (p) { self.widths[p.key] = p.el.offsetWidth; });
    this.host.removeChild(sheet);
  };
  /** Every way of breaking the tokens into k lines, for k in [min, max]. */
  Typeset.prototype.partitions = function (min, max) {
    var n = this.tokens.length, out = [];
    var walk = function (start, acc) {
      if (start === n) { if (acc.length >= min && acc.length <= max) out.push(acc.slice()); return; }
      if (acc.length >= max) return;
      for (var end = start; end < n; end++) {
        acc.push([start, end]);
        walk(end + 1, acc);
        acc.pop();
      }
    };
    walk(0, []);
    return out;
  };
  /**
   * The height the sentence may take: what its container measures without
   * it. A flex item that grows into the free space would otherwise report
   * whatever the sentence currently makes it — the answer would depend on
   * the previous answer.
   */
  Typeset.prototype.budget = function () {
    var el = this.budgetEl, host = this.host, prev = host.style.display;
    host.style.display = 'none';
    var cs = win.getComputedStyle(el);
    var h = el.clientHeight - (parseFloat(cs.paddingTop) || 0) - (parseFloat(cs.paddingBottom) || 0);
    host.style.display = prev;
    return Math.max(120, h);
  };
  Typeset.prototype.candidates = function () {
    var self = this, host = this.host;
    var W = host.clientWidth, budget = this.budget();
    var n = this.tokens.length;
    // A tall space (a phone, a tablet held upright) takes more lines than a wide one.
    var narrow = W < 640, tall = budget / W > 0.85;
    var minLines = Math.min(n, narrow ? 3 : tall ? 3 : 2), maxLines = Math.min(n, narrow ? 6 : tall ? 5 : 4);
    var cap = Math.min(W * (narrow ? 0.42 : 0.3), budget * 0.6);
    var leading = num(host, 'leading', 0.92), gapEm = num(host, 'gap', 0.04), padEm = num(host, 'pad', 0.06);
    var target = {
      lines: minLines + Math.round(clamp(this.input.y, 0, 1) * (maxLines - minLines)),
      align: this.input.x < 0.34 ? 'start' : this.input.x > 0.66 ? 'end' : 'center'
    };
    var list = this.partitions(minLines, maxLines).map(function (parts) {
      var sizes = [], fits = [], height = 0, smallest = Infinity;
      parts.forEach(function (p, i) {
        var natural = self.widths[p[0] + ':' + p[1]] || 1;
        var fit = 100 * W / (natural + padEm * 100);
        var s = Math.min(fit, cap);
        fits.push(fit);
        sizes.push(s);
        smallest = Math.min(smallest, s);
        height += s * leading + (i ? s * gapEm : 0);
      });
      var scale = height > budget ? budget / height : 1;
      // A line within reach of its fit still spans the width — its word gaps
      // open, by at most 0.45 em each. Anything further off is aligned instead.
      var fills = sizes.map(function (s, i) {
        var p = parts[i], words = 0;
        for (var t = p[0]; t <= p[1]; t++) words += self.tokens[t].length;
        var size = s * scale, slack = W - (self.widths[p[0] + ':' + p[1]] || 1) * size / 100;
        return slack <= Math.max(0.02 * W, (words - 1) * 0.6 * size);
      });
      var capped = fills.filter(function (f) { return !f; }).length;
      // The pointer's x picks which line should carry the most weight.
      var pref = Math.round(clamp(self.input.x, 0, 1) * (parts.length - 1));
      var variance = 0, mean = sizes.reduce(function (a, b) { return a + b; }, 0) / sizes.length;
      sizes.forEach(function (s) { variance += Math.pow(s / mean - 1, 2); });
      var largest = Math.max.apply(null, sizes);
      var use = (height * scale) / budget;
      var score = Math.abs(parts.length - target.lines) * 3
        + capped * 0.5
        + (scale < 1 ? (1 - scale) * 25 : 0)
        + Math.max(0, 0.82 - use) * 16
        + (1 - sizes[pref] / largest) * 6
        + Math.sqrt(variance / sizes.length) * 1
        + (smallest / largest < 0.33 ? 2 : 0)
        + (smallest * scale < W * 0.045 ? 2 : 0);
      return { parts: parts, sizes: sizes.map(function (s) { return s * scale; }), fills: fills, capped: capped, score: score, align: target.align };
    });
    list.sort(function (a, b) { return a.score - b.score; });
    return list;
  };
  Typeset.prototype.solve = function (animate) {
    var list = this.candidates();
    if (!list.length) return;
    var pick = list[this.cycle % Math.min(list.length, 6)];
    var key = pick.parts.map(function (p) { return p.join('-'); }).join('|') + '/' + pick.align + '/' + Math.round(pick.sizes[0]);
    if (key === this.key) return;
    this.key = key;
    this.apply(pick, animate && !state.reduced);
  };
  Typeset.prototype.apply = function (solution) {
    var self = this, host = this.host, animate = arguments[1];
    var before = {};
    if (animate) this.tokens.forEach(function (t) { t.forEach(function (w) { before[w.__ncId || (w.__ncId = Math.random().toString(36).slice(2))] = w.getBoundingClientRect(); }); });
    // Lines are reused, tokens moved into them in order.
    while (this.lines.length < solution.parts.length) {
      var line = doc.createElement('div');
      line.setAttribute('data-nc-live-line', '');
      host.appendChild(line);
      this.lines.push(line);
    }
    var leading = num(host, 'leading', 0.92), gapEm = num(host, 'gap', 0.04);
    this.lines.forEach(function (line, i) {
      var part = solution.parts[i];
      if (!part) { line.hidden = true; return; }
      line.hidden = false;
      var s = solution.sizes[i];
      line.style.fontSize = s.toFixed(2) + 'px';
      line.style.lineHeight = String(leading);
      line.style.marginTop = i ? (s * gapEm).toFixed(2) + 'px' : '0';
      var multi = part[1] > part[0] || self.tokens[part[0]].length > 1;
      line.style.justifyContent = solution.fills[i] && multi ? 'space-between' : solution.fills[i] ? 'flex-start' : solution.align === 'start' ? 'flex-start' : solution.align === 'end' ? 'flex-end' : 'center';
      if (solution.fills[i]) line.setAttribute('data-nc-live-fill', ''); else line.removeAttribute('data-nc-live-fill');
      for (var t = part[0]; t <= part[1]; t++) self.tokens[t].forEach(function (w) { line.appendChild(w); });
    });
    host.setAttribute('data-nc-live-lines', String(solution.parts.length));
    host.setAttribute('data-nc-live-align', solution.align);
    if (!animate || !host.animate) return;
    // FLIP: every word travels from where it was to where the solver put it.
    this.tokens.forEach(function (t) {
      t.forEach(function (w) {
        var from = before[w.__ncId], to = w.getBoundingClientRect();
        if (!from || !to.width) return;
        var sx = from.width / to.width, sy = from.height / to.height;
        var dx = from.left - to.left, dy = from.top - to.top;
        if (Math.abs(dx) < 0.5 && Math.abs(dy) < 0.5 && Math.abs(sx - 1) < 0.01) return;
        w.style.transformOrigin = '0 0';
        w.animate([
          { transform: 'translate(' + dx.toFixed(1) + 'px,' + dy.toFixed(1) + 'px) scale(' + sx.toFixed(4) + ',' + sy.toFixed(4) + ')' },
          { transform: 'none' }
        ], { duration: 420, easing: 'cubic-bezier(.16,1,.3,1)' });
      });
    });
  };
  Typeset.prototype.bind = function () {
    var self = this, host = this.host, scope = this.scope;
    var moved = false, pressed = false, downAt = null;
    var setInput = function (event) {
      var r = scope.getBoundingClientRect();
      self.input = { x: clamp((event.clientX - r.left) / r.width, 0, 1), y: clamp((event.clientY - r.top) / r.height, 0, 1) };
    };
    var onMove = function (event) {
      if (event.pointerType !== 'mouse' || state.reduced) return;
      setInput(event);
      if (downAt && Math.hypot(event.clientX - downAt[0], event.clientY - downAt[1]) > 6) moved = true;
      self.cycle = 0;
      self.solve(true);
    };
    var frame = function (on) {
      pressed = on;
      if (on) host.setAttribute('data-nc-live-frame', ''); else host.removeAttribute('data-nc-live-frame');
    };
    var onDown = function (event) {
      if (event.button !== undefined && event.button !== 0) return;
      if (event.target.closest('a,button,input,select,textarea')) return;
      downAt = [event.clientX, event.clientY];
      moved = false;
      win.clearTimeout(self.holdTimer);
      if (event.pointerType === 'mouse') frame(true);
      else self.holdTimer = win.setTimeout(function () { frame(true); }, 360);
    };
    var onUp = function (event) {
      win.clearTimeout(self.holdTimer);
      if (!downAt) return;
      var wasFrame = pressed;
      frame(false);
      if (!moved && !wasFrame && event.target && !event.target.closest('a,button,input,select,textarea')) {
        // A tap or click: the next best arrangement for the same inputs.
        if (event.pointerType !== 'mouse') setInput(event);
        self.cycle++;
        self.solve(true);
      } else if (!moved && wasFrame && event.pointerType === 'mouse') {
        self.cycle++;
        self.solve(true);
      }
      downAt = null;
    };
    var onCancel = function () { win.clearTimeout(self.holdTimer); frame(false); downAt = null; };
    var onLeave = function () { win.clearTimeout(self.holdTimer); frame(false); downAt = null; };
    scope.addEventListener('pointermove', onMove, { passive: true });
    scope.addEventListener('pointerdown', onDown);
    scope.addEventListener('pointerup', onUp);
    scope.addEventListener('pointercancel', onCancel);
    scope.addEventListener('pointerleave', onLeave);
    // A press must not select the words it is pressing on.
    var onSelect = function (event) { if (pressed) event.preventDefault(); };
    scope.addEventListener('selectstart', onSelect);
    state.cleanups.push(function () {
      scope.removeEventListener('pointermove', onMove); scope.removeEventListener('pointerdown', onDown); scope.removeEventListener('pointerup', onUp);
      scope.removeEventListener('pointercancel', onCancel); scope.removeEventListener('pointerleave', onLeave); scope.removeEventListener('selectstart', onSelect);
      host.removeAttribute('data-nc-live-frame');
    });
  };
  Typeset.prototype.refresh = function () {
    if (!this.settled) return;
    this.key = null;
    this.measure();
    this.solve(true);
  };

  /* ── Glyphs: a field of monospaced glyphs drawn by a shader ─────
   * The host is a layer behind a region. The runtime puts one WebGL canvas in
   * it and draws a grid of glyphs in the theme's mono face. A slowly flowing
   * density field picks each cell's glyph from the ramp (sorted by ink, so
   * any ramp works). The pointer opens a lens in which the cells show the
   * source of a region instead — its own markup, read from the document —
   * movement leaves a wake, a click or a tap sends a ripple across the grid,
   * holding charges a larger one. The ripple is a wave equation on a coarse
   * grid run on the CPU; the GPU draws in two passes: one fragment per cell
   * (which glyph, how much ink, how much accent) and one per pixel (the glyph
   * out of an atlas), so the noise is evaluated per cell, not per pixel. */
  var GLYPH_VERTEX = 'attribute vec2 p;void main(){gl_Position=vec4(p,0.0,1.0);}';
  // highp only: a GPU without it in fragment shaders gets no field (see context()), since
  // the hash and the pixel positions both collapse in half precision.
  var GLYPH_HEAD = 'precision highp float;\n';
  var GLYPH_CELLS = GLYPH_HEAD + [
    'uniform vec2 uGrid;uniform vec2 uCell;uniform vec2 uRes;uniform vec2 uFieldSize;',
    'uniform float uTime;uniform float uTick;uniform float uRamp;uniform float uCount;uniform float uDensity;uniform float uSourceOn;',
    'uniform vec3 uPointer;uniform vec2 uDrag;uniform float uLens;uniform float uScan;uniform vec4 uFade;',
    'uniform vec4 uQuiet[6];uniform float uQuietN;uniform float uQuietPad;',
    'uniform sampler2D uSource;uniform sampler2D uField;',
    'float hash(vec2 p){p=fract(p*vec2(123.34,456.21));p+=dot(p,p+45.32);return fract(p.x*p.y);}',
    'float noise(vec2 p){vec2 i=floor(p);vec2 f=fract(p);f=f*f*(3.0-2.0*f);',
    ' return mix(mix(hash(i),hash(i+vec2(1.0,0.0)),f.x),mix(hash(i+vec2(0.0,1.0)),hash(i+vec2(1.0,1.0)),f.x),f.y);}',
    'void main(){',
    // Rows count from the top, like the textures uploaded from the CPU.
    ' vec2 cell=vec2(floor(gl_FragCoord.x),uGrid.y-1.0-floor(gl_FragCoord.y));',
    ' vec2 c=(cell+0.5)*uCell;',
    ' vec4 f=texture2D(uField,c/uFieldSize);',
    ' float wave=f.r*2.0-1.0;float heat=f.g;float reveal=f.b;',
    ' float t=uTime;float h=hash(cell);vec2 q=c/uCell.y*0.075;',
    // The pointer is a force: the field bulges away from it and is dragged along with its motion.
    ' vec2 tp=c-uPointer.xy;float dp=length(tp);',
    ' float pull=uPointer.z*exp(-dp*dp/(uLens*uLens*1.8));',
    ' q-=tp/max(dp,1.0)*pull*1.1+uDrag*pull;',
    // Two layers flowing against each other through a warp that keeps changing.
    ' vec2 w=vec2(noise(q*0.6+vec2(0.0,t*0.3)),noise(q*0.6+vec2(4.7,-t*0.26)));',
    ' float n=noise(q+w*2.0+vec2(t*0.21,-t*0.07))*0.66+noise(q*2.3-w*1.3+vec2(-t*0.14,t*0.29))*0.34;',
    // Every cell flickers at its own pace (its clock wraps, so the hash keeps its spread).
    ' float jit=hash(cell*1.37+mod(floor(t*(1.5+hash(cell+7.13)*5.0)+h*13.0),256.0))-0.5;',
    ' float base=smoothstep(0.36,0.9,n+jit*0.14)*uDensity;',
    // Now and then a scan sweeps across, diagonally.
    ' float band=(c.x+c.y*0.5)/(uRes.x+uRes.y*0.5);',
    ' float scan=uScan>0.0?exp(-pow((band-(fract(t/uScan)*1.5-0.25))*7.0,2.0)):0.0;',
    ' float lens=uPointer.z*(1.0-smoothstep(uLens*0.45,uLens,dp));',
    ' float energy=clamp(abs(wave)*1.8,0.0,1.0);',
    ' float v=clamp(base+scan*0.35*smoothstep(0.15,0.55,n)+energy*0.7+heat*0.45+lens*0.25+pull*0.15,0.0,1.0);',
    ' float quiet=1.0;',
    ' for(int i=0;i<6;i++){if(float(i)>=uQuietN)break;vec4 r=uQuiet[i];',
    '  vec2 e=max(r.xy-c,c-r.zw);float o=length(max(e,0.0))+min(max(e.x,e.y),0.0);',
    '  quiet=min(quiet,mix(0.1,1.0,smoothstep(0.0,uQuietPad,o)));}',
    ' float edge=smoothstep(0.0,uFade.x,c.y)*smoothstep(0.0,uFade.y,uRes.x-c.x)*smoothstep(0.0,uFade.z,uRes.y-c.y)*smoothstep(0.0,uFade.w,c.x);',
    ' float show=max(reveal,lens);',
    ' float idx;float ink;',
    // The lens and its trail read the source (a dissolving edge, not a circle);
    // a wave front scrambles; everywhere else the density picks from the ramp.
    // Source and scramble are loud: behind text they fade out entirely, the field only to a trace.
    // Without a source the lens only intensifies the field. The scramble's clock (uTick)
    // wraps on the CPU, so its hash keeps its spread however long the page is open.
    ' if(uSourceOn>0.5&&show>0.3+h*0.4){idx=floor(texture2D(uSource,(cell+0.5)/uGrid).r*255.0+0.5);ink=(0.42+0.5*show)*quiet;}',
    ' else if(energy>0.45+h*0.35){idx=floor(hash(cell+uTick)*uCount);ink=(0.22+0.5*energy)*quiet;}',
    ' else{idx=floor(v*(uRamp-0.001));ink=0.09+0.4*v+scan*0.08;}',
    ' float accent=clamp(max(lens*0.9,energy)+heat*0.25+scan*0.45*base,0.0,1.0);',
    ' gl_FragColor=vec4(idx/255.0,ink*quiet*edge,accent,1.0);',
    '}'
  ].join('\n');
  var GLYPH_DRAW = GLYPH_HEAD + [
    'uniform vec2 uRes;uniform vec2 uCell;uniform vec2 uGrid;uniform vec2 uAtlasGrid;uniform vec3 uInk;uniform vec3 uAccent;',
    'uniform sampler2D uCells;uniform sampler2D uAtlas;',
    'void main(){',
    ' vec2 px=vec2(gl_FragCoord.x,uRes.y-gl_FragCoord.y);',
    ' vec2 cell=floor(px/uCell);vec2 local=fract(px/uCell);',
    ' vec4 s=texture2D(uCells,vec2((cell.x+0.5)/uGrid.x,(uGrid.y-cell.y-0.5)/uGrid.y));',
    ' float idx=floor(s.r*255.0+0.5);',
    ' vec2 slot=vec2(mod(idx,uAtlasGrid.x),floor(idx/uAtlasGrid.x));',
    ' float a=texture2D(uAtlas,(slot+local)/uAtlasGrid).a*s.g;',
    ' gl_FragColor=vec4(mix(uInk,uAccent,s.b)*a,a);',
    '}'
  ].join('\n');
  var GLYPH_RAMP = ' .:-=+*#%@';
  var GLYPH_PIXELS = 3200000;   // canvas pixel budget: beyond it the field is drawn at a lower resolution
  var GLYPH_SIM = 12000;        // wave cells at most
  var GLYPH_STEP = 1000 / 60;   // the wave runs at a fixed rate, whatever the display does
  var GLYPH_QUIET = 6;          // quiet zones at most (the shader's array)
  var GLYPH_PAUSE_KEY = 'nc-live-glyphs';

  /** The markup a lens reveals: the element as written, without what the runtimes put on it. */
  function sourceOf(el) {
    // Text the motion runtime split into words or letters is put back as text.
    var clone = el.cloneNode(true);
    all('[data-nc-motion-sr]', clone).forEach(function (sr) { if (sr.parentNode) sr.parentNode.textContent = sr.textContent; });
    return clone.outerHTML
      .replace(/\s(?:style|data-nc-n|data-nc-motion-state|data-nc-live-state|data-nc-live-input)="[^"]*"/g, '')
      .replace(/\s+/g, ' ')
      .trim();
  }
  /** Position of an element inside an ancestor from offset layout — a reveal transform does not move it. */
  function offsetIn(el, ancestor) {
    var x = 0, y = 0, n = el;
    while (n && n !== ancestor) { x += n.offsetLeft; y += n.offsetTop; n = n.offsetParent; }
    return n === ancestor ? { x: x, y: y, w: el.offsetWidth, h: el.offsetHeight } : null;
  }
  function Glyphs(host) {
    var self = this;
    this.host = host;
    this.scope = host.closest('[data-nc-live-glyphs-scope]') || host.parentElement || host;
    var conn = win.navigator.connection;
    var weak = (conn && conn.saveData) || (win.navigator.deviceMemory && win.navigator.deviceMemory <= 2) || (win.navigator.hardwareConcurrency && win.navigator.hardwareConcurrency <= 2);
    var coarse = attr(host, 'coarse', 'live');
    host.setAttribute('data-nc-live-input', state.coarse ? 'coarse' : 'fine');
    state.cleanups.push(function () { host.removeAttribute('data-nc-live-state'); host.removeAttribute('data-nc-live-input'); host.removeAttribute('data-nc-live-quality'); });
    if (state.coarse && coarse === 'off') { host.setAttribute('data-nc-live-state', 'off'); return; }
    this.mode = state.reduced || weak || (state.coarse && coarse === 'still') ? 'still' : 'live';
    // The source is read before the runtime adds anything to the document.
    var source = query(attr(host, 'source', ''));
    this.text = source ? sourceOf(source) : '';
    this.ramp = attr(host, 'ramp', GLYPH_RAMP);
    this.size = state.coarse ? num(host, 'size-coarse', num(host, 'size', 13)) : num(host, 'size', 13);
    this.leading = num(host, 'leading', 1.45);
    this.speed = num(host, 'speed', 1);
    this.density = num(host, 'density', 1);
    this.lensRadius = num(host, 'lens', 120);
    this.scan = Math.max(0, num(host, 'scan', 7));
    this.drag = [0, 0];
    this.fade = (attr(host, 'fade', '0 0 0 0').split(/\s+/).map(parseFloat).concat([0, 0, 0, 0])).slice(0, 4).map(function (v) { return isNaN(v) ? 0 : v; });
    var origin = attr(host, 'origin', '0.5 0.5').split(/\s+/).map(parseFloat);
    this.origin = [isNaN(origin[0]) ? 0.5 : origin[0], isNaN(origin[1]) ? 0.5 : origin[1]];
    this.quality = 1;
    this.time = 7 + Math.random() * 40;
    this.pointer = null;
    this.inside = false;
    this.lensK = 0;
    this.down = null;
    this.activity = 0;
    this.acc = 0;
    this.drawnAt = 0;
    this.slow = 0;
    this.lastInput = 0;
    this.nextDrop = 0;
    this.started = 0;
    this.quiet = [];
    // A visitor who paused the page's motion keeps it paused for the session.
    this.paused = this.mode === 'live' && ambient.paused;
    // A hidden probe resolves the theme's colours and faces, whatever form the tokens take.
    this.probe = doc.createElement('i');
    this.probe.hidden = true;
    host.appendChild(this.probe);
    state.created.push(this.probe);
    this.swatch = doc.createElement('canvas');
    this.swatch.width = this.swatch.height = 1;
    if (!this.context()) { host.setAttribute('data-nc-live-state', 'off'); return; }
    host.setAttribute('data-nc-live-state', 'pending');
    this.colors();
    paletteListeners.push(function () { if (!self.gl) return; self.colors(); if (self.ready && !self.playing()) self.render(); });
    if (this.mode === 'live') { ambient.live++; ambient.listeners.push(function (on) { self.pause(on); }); }
    this.bind();
    if ('ResizeObserver' in win) {
      var resizeTimer = 0;
      this.resizer = new win.ResizeObserver(function () { win.clearTimeout(resizeTimer); resizeTimer = win.setTimeout(function () { self.refresh(); }, 90); });
      this.resizer.observe(host);
      state.cleanups.push(function () { self.resizer.disconnect(); win.clearTimeout(resizeTimer); });
    }
    if ('IntersectionObserver' in win) {
      this.observer = new win.IntersectionObserver(function (entries) {
        self.onScreen = entries[0].isIntersecting;
        if (self.onScreen) self.wake();
      }, { rootMargin: '60px' });
      this.observer.observe(host);
      state.cleanups.push(function () { self.observer.disconnect(); });
    } else this.onScreen = true;
    // The atlas is drawn in the theme's mono face: wait for it (a moment at most,
    // instantly on a repeat visit) so the field is not drawn twice in two faces.
    var ready = function () {
      if (self.ready || !self.gl) return;
      self.ready = true;
      self.refresh();
      self.status();
      self.wake();
    };
    var face = this.font();
    if (doc.fonts && doc.fonts.load) {
      var timer = win.setTimeout(ready, 900);
      state.cleanups.push(function () { win.clearTimeout(timer); });
      // A face that arrives after the wait still replaces the fallback in the atlas.
      var loaded = function () { if (self.ready) self.refresh(); else ready(); };
      doc.fonts.load(this.weight() + ' ' + Math.round(this.size) + 'px ' + face, this.ramp + 'a<>="/').then(loaded, ready);
    } else ready();
    state.cleanups.push(function () {
      win.clearTimeout(self.dropTimer);
      self.hints(true);
      if (self.gl) { var lose = self.gl.getExtension('WEBGL_lose_context'); if (lose) lose.loseContext(); }
      self.gl = null;
    });
  }
  /** Whether the field is running: live, and not paused by the visitor. */
  Glyphs.prototype.playing = function () { return this.mode === 'live' && !this.paused; };
  /** The host's state, the hints and the pause control, after any change of mode. */
  Glyphs.prototype.status = function () {
    this.host.setAttribute('data-nc-live-state', this.mode === 'live' && this.paused ? 'paused' : this.mode);
    this.hints();
  };
  Glyphs.prototype.weight = function () { return attr(this.host, 'weight', '400'); };
  Glyphs.prototype.font = function () {
    var token = attr(this.host, 'font', '');
    this.probe.style.fontFamily = token ? 'var(' + token + ')' : 'var(--nc-font-mono, var(--font-mono, ui-monospace, monospace))';
    return win.getComputedStyle(this.probe).fontFamily || 'monospace';
  };
  /** A theme colour as sRGB floats; a 1×1 canvas resolves any CSS colour syntax. */
  Glyphs.prototype.rgb = function (token, fallback) {
    this.probe.style.color = 'var(' + token + ', ' + fallback + ')';
    var css = win.getComputedStyle(this.probe).color;
    var ctx = this.swatch.getContext('2d', { willReadFrequently: true });
    ctx.clearRect(0, 0, 1, 1);
    ctx.fillStyle = fallback;
    ctx.fillStyle = css;
    ctx.fillRect(0, 0, 1, 1);
    var d = ctx.getImageData(0, 0, 1, 1).data;
    return [d[0] / 255, d[1] / 255, d[2] / 255];
  };
  Glyphs.prototype.colors = function () {
    this.ink = this.rgb(attr(this.host, 'ink', '--color-foreground'), '#808080');
    this.accent = this.rgb(attr(this.host, 'accent', '--color-primary'), '#ff5a1f');
  };
  /**
   * The WebGL context, its two programs and the triangle they share. A context
   * that would be drawn in software (no GPU, or a blocklisted one) still draws
   * the field — once, as a still.
   */
  Glyphs.prototype.context = function () {
    var self = this;
    var make = function (caveat) {
      var canvas = doc.createElement('canvas');
      var gl = null;
      try {
        gl = canvas.getContext('webgl', { alpha: true, premultipliedAlpha: true, antialias: false, depth: false, stencil: false, preserveDrawingBuffer: false, powerPreference: 'low-power', failIfMajorPerformanceCaveat: caveat });
      } catch (e) { gl = null; }
      return gl ? { canvas: canvas, gl: gl } : null;
    };
    var release = function (gl) { var lose = gl.getExtension('WEBGL_lose_context'); if (lose) lose.loseContext(); };
    var made = make(true);
    if (!made) { made = make(false); if (made) this.mode = 'still'; }
    if (!made) return false;
    // Half precision cannot address a large canvas or keep the hash's spread: no field rather than a broken one.
    var high = made.gl.getShaderPrecisionFormat(made.gl.FRAGMENT_SHADER, made.gl.HIGH_FLOAT);
    if (!high || high.precision === 0) { release(made.gl); return false; }
    this.canvas = made.canvas;
    this.canvas.setAttribute('data-nc-live-canvas', '');
    this.canvas.setAttribute('aria-hidden', 'true');
    this.host.insertBefore(this.canvas, this.host.firstChild);
    state.created.push(this.canvas);
    var onLost = function (event) { event.preventDefault(); self.lost = true; };
    var onRestored = function () {
      self.lost = false;
      // Every resource died with the context; a restore that cannot rebuild them leaves the field off.
      if (!self.setup(made.gl)) { self.lost = true; self.mode = 'off'; self.status(); return; }
      self.atlasKey = ''; self.gridKey = '';
      self.status();
      self.refresh();
      self.wake();
    };
    this.canvas.addEventListener('webglcontextlost', onLost);
    this.canvas.addEventListener('webglcontextrestored', onRestored);
    state.cleanups.push(function () { self.canvas.removeEventListener('webglcontextlost', onLost); self.canvas.removeEventListener('webglcontextrestored', onRestored); });
    if (!this.setup(made.gl)) { this.canvas.parentNode.removeChild(this.canvas); release(made.gl); return false; }
    return true;
  };
  Glyphs.prototype.setup = function (gl) {
    var compile = function (type, source) {
      var shader = gl.createShader(type);
      gl.shaderSource(shader, source);
      gl.compileShader(shader);
      return gl.getShaderParameter(shader, gl.COMPILE_STATUS) ? shader : null;
    };
    var link = function (fragment, names) {
      var vs = compile(gl.VERTEX_SHADER, GLYPH_VERTEX), fs = compile(gl.FRAGMENT_SHADER, fragment);
      if (!vs || !fs) return null;
      var program = gl.createProgram();
      gl.attachShader(program, vs);
      gl.attachShader(program, fs);
      gl.bindAttribLocation(program, 0, 'p');
      gl.linkProgram(program);
      if (!gl.getProgramParameter(program, gl.LINK_STATUS)) return null;
      var u = {};
      names.forEach(function (name) { u[name] = gl.getUniformLocation(program, name); });
      return { program: program, u: u };
    };
    var texture = function (filter) {
      var t = gl.createTexture();
      gl.bindTexture(gl.TEXTURE_2D, t);
      gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, filter);
      gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MAG_FILTER, filter);
      gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_S, gl.CLAMP_TO_EDGE);
      gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_T, gl.CLAMP_TO_EDGE);
      return t;
    };
    this.cellsPass = link(GLYPH_CELLS, ['uGrid', 'uCell', 'uRes', 'uFieldSize', 'uTime', 'uTick', 'uRamp', 'uCount', 'uDensity', 'uSourceOn', 'uPointer', 'uDrag', 'uLens', 'uScan', 'uFade', 'uQuiet[0]', 'uQuietN', 'uQuietPad', 'uSource', 'uField']);
    this.drawPass = link(GLYPH_DRAW, ['uRes', 'uCell', 'uGrid', 'uAtlasGrid', 'uInk', 'uAccent', 'uCells', 'uAtlas']);
    if (!this.cellsPass || !this.drawPass) return false;
    this.buffer = gl.createBuffer();
    gl.bindBuffer(gl.ARRAY_BUFFER, this.buffer);
    gl.bufferData(gl.ARRAY_BUFFER, new Float32Array([-1, -1, 3, -1, -1, 3]), gl.STATIC_DRAW);
    gl.enableVertexAttribArray(0);
    gl.vertexAttribPointer(0, 2, gl.FLOAT, false, 0, 0);
    gl.pixelStorei(gl.UNPACK_ALIGNMENT, 1);
    this.tex = { atlas: texture(gl.NEAREST), source: texture(gl.NEAREST), field: texture(gl.LINEAR), cells: texture(gl.NEAREST) };
    this.fbo = gl.createFramebuffer();
    this.gl = gl;
    return true;
  };
  /**
   * The atlas: every glyph the field can show, white on transparent, one cell
   * each at exactly the size it is drawn, so a pixel of the canvas is a texel
   * of the atlas. The ramp comes first, ordered by how much ink each glyph
   * lays down; the characters of the source follow.
   */
  Glyphs.prototype.atlas = function (fontPx, cellW, cellH) {
    var face = this.font(), weight = this.weight();
    var font = weight + ' ' + fontPx + 'px ' + face;
    // Whether the face is in counts too: a fallback with the same advance must not stay.
    var loaded = true;
    try { if (doc.fonts && doc.fonts.check) loaded = doc.fonts.check(font, 'M'); } catch (e) { loaded = true; }
    var key = [face, weight, fontPx, cellW, cellH, loaded].join('|');
    if (key === this.atlasKey) return;
    this.atlasKey = key;
    var probe = doc.createElement('canvas');
    probe.width = cellW; probe.height = cellH;
    var pctx = probe.getContext('2d', { willReadFrequently: true });
    pctx.font = font; pctx.textAlign = 'center'; pctx.textBaseline = 'middle'; pctx.fillStyle = '#fff';
    var seen = {}, ramp = [];
    (' ' + this.ramp).split('').forEach(function (ch) {
      if (seen[ch]) return;
      seen[ch] = true;
      pctx.clearRect(0, 0, cellW, cellH);
      pctx.fillText(ch, cellW / 2, cellH / 2);
      var data = pctx.getImageData(0, 0, cellW, cellH).data, ink = 0;
      for (var i = 3; i < data.length; i += 4) ink += data[i];
      ramp.push({ ch: ch, ink: ch === ' ' ? -1 : ink });
    });
    ramp.sort(function (a, b) { return a.ink - b.ink; });
    var chars = ramp.map(function (r) { return r.ch; });
    for (var i = 0; i < this.text.length && chars.length < 255; i++) {
      var ch = this.text.charAt(i);
      if (!seen[ch]) { seen[ch] = true; chars.push(ch); }
    }
    this.slots = {};
    for (var s = 0; s < chars.length; s++) this.slots[chars[s]] = s;
    this.rampCount = ramp.length;
    this.count = chars.length;
    var cols = 16, rows = Math.ceil(chars.length / cols);
    var canvas = doc.createElement('canvas');
    canvas.width = cols * cellW; canvas.height = rows * cellH;
    var ctx = canvas.getContext('2d');
    ctx.font = font; ctx.textAlign = 'center'; ctx.textBaseline = 'middle'; ctx.fillStyle = '#fff';
    chars.forEach(function (ch, n) { ctx.fillText(ch, (n % cols + 0.5) * cellW, (Math.floor(n / cols) + 0.5) * cellH); });
    var gl = this.gl;
    gl.bindTexture(gl.TEXTURE_2D, this.tex.atlas);
    gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, gl.RGBA, gl.UNSIGNED_BYTE, canvas);
    this.atlasGrid = [cols, rows];
    this.gridKey = '';
  };
  /**
   * Size the canvas, the glyph grid and the wave grid to the host; draw the
   * atlas for that size. Returns whether anything was rebuilt — resizing a
   * canvas clears it, so the caller draws again at once.
   */
  Glyphs.prototype.layout = function () {
    var gl = this.gl;
    var w = Math.max(1, this.host.offsetWidth), h = Math.max(1, this.host.offsetHeight);
    // The pixel budget first, the governor's quality on top of it, so each step is a real saving.
    var scale = Math.min(win.devicePixelRatio || 1, state.coarse ? 1.5 : 2);
    if (w * h * scale * scale > GLYPH_PIXELS) scale = Math.sqrt(GLYPH_PIXELS / (w * h));
    scale = Math.max(0.5, scale * this.quality);
    this.scale = scale;
    var W = Math.round(w * scale), H = Math.round(h * scale);
    var fontPx = Math.max(6, Math.round(this.size * scale));
    var ctx = this.swatch.getContext('2d', { willReadFrequently: true });
    ctx.font = this.weight() + ' ' + fontPx + 'px ' + this.font();
    var cellW = Math.max(4, Math.round(ctx.measureText('M').width));
    var cellH = Math.max(6, Math.round(fontPx * this.leading));
    this.atlas(fontPx, cellW, cellH);
    var key = [W, H, cellW, cellH, this.atlasKey].join('|');
    if (key === this.gridKey) return false;
    this.gridKey = key;
    this.last = null;
    this.W = W; this.H = H; this.cellW = cellW; this.cellH = cellH;
    this.canvas.width = W; this.canvas.height = H;
    this.cols = Math.ceil(W / cellW); this.rows = Math.ceil(H / cellH);
    // Wave cells are square and a little wider than a glyph, so a ripple is
    // round and travels at a pace that reads; the grid is capped.
    var sim = Math.max(Math.round(cellW * 1.5), Math.ceil(Math.sqrt(W * H / GLYPH_SIM)));
    this.simCell = sim;
    this.simCols = Math.ceil(W / sim) + 1; this.simRows = Math.ceil(H / sim) + 1;
    var n = this.simCols * this.simRows;
    this.cur = new Float32Array(n); this.prev = new Float32Array(n); this.heat = new Float32Array(n); this.reveal = new Float32Array(n);
    this.bytes = new Uint8Array(n * 4);
    for (var i = 0; i < n; i++) { this.bytes[i * 4] = 128; this.bytes[i * 4 + 3] = 255; }
    this.activity = 0;
    gl.bindTexture(gl.TEXTURE_2D, this.tex.field);
    gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, this.simCols, this.simRows, 0, gl.RGBA, gl.UNSIGNED_BYTE, this.bytes);
    gl.bindTexture(gl.TEXTURE_2D, this.tex.source);
    gl.texImage2D(gl.TEXTURE_2D, 0, gl.LUMINANCE, this.cols, this.rows, 0, gl.LUMINANCE, gl.UNSIGNED_BYTE, this.sourceGrid());
    gl.bindTexture(gl.TEXTURE_2D, this.tex.cells);
    gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, this.cols, this.rows, 0, gl.RGBA, gl.UNSIGNED_BYTE, null);
    gl.bindFramebuffer(gl.FRAMEBUFFER, this.fbo);
    gl.framebufferTexture2D(gl.FRAMEBUFFER, gl.COLOR_ATTACHMENT0, gl.TEXTURE_2D, this.tex.cells, 0);
    this.complete = gl.checkFramebufferStatus(gl.FRAMEBUFFER) === gl.FRAMEBUFFER_COMPLETE;
    gl.bindFramebuffer(gl.FRAMEBUFFER, null);
    return true;
  };
  /** The source, word-wrapped across the grid and repeated until it is full: one atlas slot per cell. */
  Glyphs.prototype.sourceGrid = function () {
    var cols = this.cols, rows = this.rows, out = new Uint8Array(cols * rows), slots = this.slots;
    var words = this.text ? this.text.split(' ') : [];
    if (!words.length) return out;
    var row = 0, col = 0, wi = 0, guard = cols * rows * 2;
    while (row < rows && guard-- > 0) {
      var word = words[wi];
      wi = (wi + 1) % words.length;
      if (!word) continue;
      if (col > 0 && col + word.length > cols) { row++; col = 0; }
      for (var k = 0; k < word.length && row < rows; k++) {
        out[row * cols + col] = slots[word.charAt(k)] || 0;
        if (++col >= cols) { row++; col = 0; }
      }
      if (col > 0 && ++col >= cols) { row++; col = 0; }
    }
    return out;
  };
  /** Regions that keep the field quiet so the text above it reads: their offset boxes, in canvas pixels. */
  Glyphs.prototype.measureQuiet = function () {
    var self = this, base = this.host.offsetParent || this.scope;
    var hx = this.host.offsetLeft, hy = this.host.offsetTop;
    this.quiet = all('[data-nc-live-glyphs-quiet]', this.scope).filter(visible).slice(0, GLYPH_QUIET).map(function (el) {
      var o = offsetIn(el, base);
      if (!o) { var r = el.getBoundingClientRect(), b = self.host.getBoundingClientRect(); o = { x: r.left - b.left + hx, y: r.top - b.top + hy, w: r.width, h: r.height }; }
      return [(o.x - hx) * self.scale, (o.y - hy) * self.scale, (o.x - hx + o.w) * self.scale, (o.y - hy + o.h) * self.scale];
    });
    // Narrow screens have narrow gutters: a smaller soft edge leaves the field some room.
    var pad = num(this.host, 'quiet-pad', 32);
    this.quietPad = (state.coarse ? num(this.host, 'quiet-pad-coarse', Math.min(pad, 14)) : pad) * this.scale;
  };
  /** Whether a point (canvas pixels) is clear of every quiet zone by a margin. */
  Glyphs.prototype.clear = function (x, y) {
    var m = this.quietPad || 0;
    return this.quiet.every(function (q) { return x < q[0] - m || x > q[2] + m || y < q[1] - m || y > q[3] + m; });
  };
  /** A point clear of the text: the one asked for (if any) when it is, else the first clear one of a few tries. */
  Glyphs.prototype.clearPoint = function (x, y) {
    if (x !== null && this.clear(x, y)) return [x, y];
    for (var tries = 0; tries < 12; tries++) {
      var rx = (0.08 + Math.random() * 0.84) * this.W, ry = (0.15 + Math.random() * 0.7) * this.H;
      if (this.clear(rx, ry)) return [rx, ry];
    }
    return null;
  };
  Glyphs.prototype.refresh = function () {
    if (!this.ready || !this.gl || this.lost) return;
    var changed = this.layout();
    this.measureQuiet();
    if (changed || !this.playing() || !this.onScreen) this.render();
  };
  /**
   * Hints that say how to play with the field are shown only while it plays;
   * the pause control while it can play (live, running or paused), with the
   * label for what pressing it will do.
   */
  Glyphs.prototype.hints = function (off) {
    var self = this, input = state.coarse ? 'coarse' : 'fine';
    var playing = !off && this.playing(), able = !off && this.mode === 'live';
    all('[data-nc-live-glyphs-hint]', this.scope).forEach(function (el) {
      if (playing && el.getAttribute('data-nc-live-glyphs-hint') === input) el.removeAttribute('hidden');
      else el.setAttribute('hidden', '');
    });
    all('[data-nc-live-glyphs-pause]', this.scope).forEach(function (button) {
      if (able) button.removeAttribute('hidden'); else button.setAttribute('hidden', '');
      all('[data-nc-live-glyphs-pause-label]', button).forEach(function (label) {
        var shows = label.getAttribute('data-nc-live-glyphs-pause-label') === (self.paused ? 'play' : 'pause');
        if (shows) label.removeAttribute('hidden'); else label.setAttribute('hidden', '');
      });
    });
  };
  /** Pause or resume at the visitor's request: a paused field is a still of the moment it stopped, without the ripples. */
  Glyphs.prototype.pause = function (on) {
    if (this.mode !== 'live' || this.paused === on) return;
    this.paused = on;
    this.down = null;
    if (on) { this.rest(); this.lensK = 0; this.charge = 0; this.render(); }
    else { this.drawnAt = 0; this.lastInput = performance.now(); }
    this.status();
    this.wake();
  };
  Glyphs.prototype.bind = function () {
    var self = this, scope = this.scope;
    var interactive = 'a,button,input,select,textarea,label,summary';
    var at = function (event) { return { x: event.clientX, y: event.clientY }; };
    var onMove = function (event) {
      if (!self.playing()) return;
      // A press whose release never arrived (a context menu took it) is over.
      if (self.down && event.pointerType !== 'touch' && event.buttons === 0) self.down = null;
      if (self.down && Math.hypot(event.clientX - self.down.x, event.clientY - self.down.y) > 8) self.down.moved = true;
      if (event.pointerType === 'touch') return;
      self.pointer = at(event);
      self.inside = true;
      self.lastInput = performance.now();
      self.wake();
    };
    var onLeave = function (event) { if (event.pointerType !== 'touch') self.inside = false; self.down = null; };
    var onDown = function (event) {
      if (!self.playing() || (event.button !== undefined && event.button !== 0) || event.ctrlKey) return;
      if (event.target && event.target.closest && event.target.closest(interactive)) return;
      var now = performance.now();
      self.down = { x: event.clientX, y: event.clientY, at: now, pulse: now, type: event.pointerType, moved: false };
      self.lastInput = now;
      // A mouse answers at once; a touch waits to see that it was a tap, not a scroll.
      if (event.pointerType !== 'touch') { self.pointer = at(event); self.inside = true; self.impulse(event.clientX, event.clientY, 1); }
      self.wake();
    };
    var onUp = function (event) {
      var down = self.down;
      self.down = null;
      if (!down || !self.playing() || down.moved) return;
      var now = performance.now(), held = now - down.at;
      self.lastInput = now;
      if (down.type === 'touch') self.impulse(event.clientX, event.clientY, held > 450 ? 1 + Math.min(1, held / 1400) * 1.4 : 1.1, true);
      else if (held > 380) self.impulse(event.clientX, event.clientY, 1 + Math.min(1, held / 1400) * 1.6, true);
      self.wake();
    };
    var onCancel = function () { self.down = null; };
    // A context menu swallows a mouse release; a long touch press fires contextmenu while still down.
    var onContext = function () { if (self.down && self.down.type !== 'touch') self.down = null; };
    var pauses = all('[data-nc-live-glyphs-pause]', scope);
    // The field's control is the page's: it stops every scene that moves on its own.
    var onPause = function () { setAmbient(!self.paused); };
    scope.addEventListener('pointermove', onMove, { passive: true });
    scope.addEventListener('pointerdown', onDown, { passive: true });
    scope.addEventListener('pointerup', onUp, { passive: true });
    scope.addEventListener('pointercancel', onCancel);
    scope.addEventListener('pointerleave', onLeave);
    scope.addEventListener('contextmenu', onContext);
    win.addEventListener('blur', onCancel);
    pauses.forEach(function (button) { button.addEventListener('click', onPause); });
    state.cleanups.push(function () {
      scope.removeEventListener('pointermove', onMove); scope.removeEventListener('pointerdown', onDown); scope.removeEventListener('pointerup', onUp);
      scope.removeEventListener('pointercancel', onCancel); scope.removeEventListener('pointerleave', onLeave); scope.removeEventListener('contextmenu', onContext);
      win.removeEventListener('blur', onCancel);
      pauses.forEach(function (button) { button.removeEventListener('click', onPause); });
    });
  };
  /** Viewport coordinates → canvas pixels. */
  Glyphs.prototype.local = function (x, y) {
    var r = this.rect || this.host.getBoundingClientRect();
    return [(x - r.left) * this.scale, (y - r.top) * this.scale];
  };
  /** A drop into the wave: a dip that rings outwards, with the source showing where it lands. */
  Glyphs.prototype.impulse = function (clientX, clientY, strength, reveal) {
    if (!this.cur || !this.playing()) return;
    this.rect = this.host.getBoundingClientRect();
    var p = this.local(clientX, clientY);
    this.splat(p[0], p[1], 2.6 + strength * 0.6, -0.9 * strength, 0.5, 0);
    if (reveal) this.splat(p[0], p[1], this.lensRadius * this.scale / this.simCell * (0.6 + strength * 0.3), 0, 0, 1);
  };
  /** Add to the wave, heat and reveal grids around a point (canvas pixels; radius in wave cells). */
  Glyphs.prototype.splat = function (x, y, radius, wave, heat, reveal) {
    var cols = this.simCols, rows = this.simRows, cx = x / this.simCell, cy = y / this.simCell, r2 = radius * radius;
    var x0 = Math.max(1, Math.floor(cx - radius)), x1 = Math.min(cols - 2, Math.ceil(cx + radius));
    var y0 = Math.max(1, Math.floor(cy - radius)), y1 = Math.min(rows - 2, Math.ceil(cy + radius));
    for (var yy = y0; yy <= y1; yy++) {
      for (var xx = x0; xx <= x1; xx++) {
        var dx = xx + 0.5 - cx, dy = yy + 0.5 - cy, d2 = dx * dx + dy * dy;
        if (d2 > r2) continue;
        var k = 1 - d2 / r2, i = yy * cols + xx;
        k *= k;
        if (wave) this.cur[i] += wave * k;
        if (heat) this.heat[i] = Math.min(1, this.heat[i] + heat * k);
        if (reveal) this.reveal[i] = Math.max(this.reveal[i], Math.min(1, reveal * k * 2.4));
      }
    }
    this.activity = 1;
  };
  /** Pointer → lens, wake and charge; and, while nobody plays, the occasional drop. */
  Glyphs.prototype.input = function (now, elapsed) {
    var fine = !state.coarse, dragging = false;
    if (this.pointer && fine) {
      // Read once a frame: smooth scrolling moves the field under a resting pointer.
      this.rect = this.host.getBoundingClientRect();
      var p = this.local(this.pointer.x, this.pointer.y);
      if (this.last) {
        var dx = p[0] - this.last[0], dy = p[1] - this.last[1], dist = Math.sqrt(dx * dx + dy * dy);
        if (dist > 0.5 && this.inside) {
          // Speed in CSS pixels per millisecond decides how much the wake stirs.
          var speed = Math.min(4, dist / this.scale / Math.max(8, elapsed));
          var steps = Math.min(24, Math.ceil(dist / (this.simCell * 0.9)));
          var lens = this.lensRadius * this.scale / this.simCell * 0.62;
          for (var s = 1; s <= steps; s++) {
            var x = this.last[0] + dx * s / steps, y = this.last[1] + dy * s / steps;
            this.splat(x, y, 2.2, -0.07 * speed, 0.14 * speed / steps * 4, this.lensK * 0.85);
            if (s === steps) this.splat(x, y, lens, 0, 0, this.lensK * 0.85);
          }
          // The field near the pointer is carried along: its velocity over the last
          // ~160 ms, in the noise's own units, eased so a flick does not jump.
          var k = 160 / Math.max(8, elapsed) * 0.075 / this.cellH;
          var tx = dx * k, ty = dy * k, m = Math.sqrt(tx * tx + ty * ty);
          if (m > 1.4) { tx *= 1.4 / m; ty *= 1.4 / m; }
          this.drag[0] += (tx - this.drag[0]) * 0.35;
          this.drag[1] += (ty - this.drag[1]) * 0.35;
          dragging = true;
        }
      }
      // Outside the scope there is no path: coming back in elsewhere draws no streak across the field.
      this.last = this.inside ? p : null;
      this.px = p[0]; this.py = p[1];
    }
    if (!dragging) {
      this.drag[0] *= 0.88; this.drag[1] *= 0.88;
      if (Math.abs(this.drag[0]) + Math.abs(this.drag[1]) < 0.002) this.drag[0] = this.drag[1] = 0;
    }
    var charge = 0;
    if (this.down && this.down.type !== 'touch' && !this.down.moved) {
      charge = Math.min(1, (now - this.down.at) / 1400);
      if (now - this.down.pulse > 230) { this.down.pulse = now; this.splat(this.px, this.py, 2.2, -0.16 - 0.3 * charge, 0.25, 0); }
    }
    this.charge = charge;
    var target = fine && this.inside ? 1 : 0;
    this.lensK += (target - this.lensK) * Math.min(1, elapsed / 140);
    if (this.lensK < 0.004) this.lensK = 0;
    // Nobody playing: now and then a drop somewhere the text is not — only once the
    // last one has settled, so the simulation rests in between.
    if (now - this.lastInput > (fine ? 6000 : 2600) && now > this.nextDrop && this.activity === 0) {
      this.nextDrop = now + 2400 + Math.random() * 3200;
      var at = this.clearPoint(null, null);
      if (at) this.splat(at[0], at[1], 2.4, -0.55, 0.25, 0);
    }
  };
  /** One step of the wave (a damped two-buffer ripple), the heat and the reveal fading behind it. */
  Glyphs.prototype.step = function () {
    var cols = this.simCols, rows = this.simRows, c = this.cur, p = this.prev, heat = this.heat, reveal = this.reveal;
    for (var y = 1; y < rows - 1; y++) {
      for (var x = 1, i = y * cols + 1; x < cols - 1; x++, i++) {
        p[i] = ((c[i - 1] + c[i + 1] + c[i - cols] + c[i + cols]) * 0.5 - p[i]) * 0.985;
      }
    }
    this.cur = p; this.prev = c;
    for (var j = 0, n = heat.length; j < n; j++) { heat[j] *= 0.94; reveal[j] *= 0.972; }
  };
  Glyphs.prototype.simulate = function (elapsed) {
    this.acc = Math.min(this.acc + elapsed, GLYPH_STEP * 3);
    var stepped = false;
    while (this.acc >= GLYPH_STEP) { this.step(); this.acc -= GLYPH_STEP; stepped = true; }
    if (!stepped) return;
    var c = this.cur, heat = this.heat, reveal = this.reveal, b = this.bytes, wp = 0, hp = 0;
    for (var i = 0, n = c.length; i < n; i++) {
      var w = c[i], a = w < 0 ? -w : w;
      if (a > wp) wp = a;
      if (heat[i] > hp) hp = heat[i];
      if (reveal[i] > hp) hp = reveal[i];
      var r = 128 + w * 127;
      b[i * 4] = r < 0 ? 0 : r > 255 ? 255 : r;
      b[i * 4 + 1] = heat[i] * 255;
      b[i * 4 + 2] = reveal[i] * 255;
    }
    // Settled below what the texture can show (1.5 steps of 8 bits for the wave): rest
    // the grids and stop simulating until the next touch.
    if (wp < 0.012 && hp < 0.01) { this.rest(); return; }
    var gl = this.gl;
    gl.bindTexture(gl.TEXTURE_2D, this.tex.field);
    gl.texSubImage2D(gl.TEXTURE_2D, 0, 0, 0, this.simCols, this.simRows, gl.RGBA, gl.UNSIGNED_BYTE, b);
  };
  /** Still water: every grid at rest, uploaded once. */
  Glyphs.prototype.rest = function () {
    if (!this.cur) return;
    var b = this.bytes;
    this.cur.fill(0); this.prev.fill(0); this.heat.fill(0); this.reveal.fill(0);
    for (var k = 0, n = this.cur.length; k < n; k++) { b[k * 4] = 128; b[k * 4 + 1] = 0; b[k * 4 + 2] = 0; }
    this.activity = 0;
    this.acc = 0;
    var gl = this.gl;
    if (!gl || this.lost) return;
    gl.bindTexture(gl.TEXTURE_2D, this.tex.field);
    gl.texSubImage2D(gl.TEXTURE_2D, 0, 0, 0, this.simCols, this.simRows, gl.RGBA, gl.UNSIGNED_BYTE, b);
  };
  Glyphs.prototype.render = function () {
    var gl = this.gl;
    if (!gl || this.lost || !this.complete || !this.cols || !this.cellsPass || !this.drawPass) return;
    var u = this.cellsPass.u, lens = this.lensRadius * this.scale * (1 + 0.5 * (this.charge || 0));
    gl.bindFramebuffer(gl.FRAMEBUFFER, this.fbo);
    gl.viewport(0, 0, this.cols, this.rows);
    gl.useProgram(this.cellsPass.program);
    gl.uniform2f(u.uGrid, this.cols, this.rows);
    gl.uniform2f(u.uCell, this.cellW, this.cellH);
    gl.uniform2f(u.uRes, this.W, this.H);
    gl.uniform2f(u.uFieldSize, this.simCols * this.simCell, this.simRows * this.simCell);
    gl.uniform1f(u.uTime, this.time);
    gl.uniform1f(u.uTick, Math.floor(this.time * 14) % 256);
    gl.uniform1f(u.uRamp, this.rampCount);
    gl.uniform1f(u.uCount, this.count);
    gl.uniform1f(u.uDensity, this.density);
    gl.uniform1f(u.uSourceOn, this.text ? 1 : 0);
    gl.uniform3f(u.uPointer, this.px || 0, this.py || 0, this.lensK);
    gl.uniform2f(u.uDrag, this.drag[0], this.drag[1]);
    gl.uniform1f(u.uLens, lens);
    gl.uniform1f(u.uScan, this.scan);
    var s = this.scale, f = this.fade;
    gl.uniform4f(u.uFade, Math.max(1, f[0] * s), Math.max(1, f[1] * s), Math.max(1, f[2] * s), Math.max(1, f[3] * s));
    var quiet = this.quietBuffer || (this.quietBuffer = new Float32Array(GLYPH_QUIET * 4));
    quiet.fill(0);
    this.quiet.forEach(function (q, i) { quiet.set(q, i * 4); });
    gl.uniform4fv(u['uQuiet[0]'], quiet);
    gl.uniform1f(u.uQuietN, this.quiet.length);
    gl.uniform1f(u.uQuietPad, Math.max(1, this.quietPad || 1));
    gl.activeTexture(gl.TEXTURE0); gl.bindTexture(gl.TEXTURE_2D, this.tex.source); gl.uniform1i(u.uSource, 0);
    gl.activeTexture(gl.TEXTURE1); gl.bindTexture(gl.TEXTURE_2D, this.tex.field); gl.uniform1i(u.uField, 1);
    gl.drawArrays(gl.TRIANGLES, 0, 3);
    u = this.drawPass.u;
    gl.bindFramebuffer(gl.FRAMEBUFFER, null);
    gl.viewport(0, 0, this.W, this.H);
    gl.useProgram(this.drawPass.program);
    gl.uniform2f(u.uRes, this.W, this.H);
    gl.uniform2f(u.uCell, this.cellW, this.cellH);
    gl.uniform2f(u.uGrid, this.cols, this.rows);
    gl.uniform2f(u.uAtlasGrid, this.atlasGrid[0], this.atlasGrid[1]);
    gl.uniform3f(u.uInk, this.ink[0], this.ink[1], this.ink[2]);
    gl.uniform3f(u.uAccent, this.accent[0], this.accent[1], this.accent[2]);
    gl.activeTexture(gl.TEXTURE2); gl.bindTexture(gl.TEXTURE_2D, this.tex.cells); gl.uniform1i(u.uCells, 2);
    gl.activeTexture(gl.TEXTURE3); gl.bindTexture(gl.TEXTURE_2D, this.tex.atlas); gl.uniform1i(u.uAtlas, 3);
    gl.clearColor(0, 0, 0, 0);
    gl.clear(gl.COLOR_BUFFER_BIT);
    gl.drawArrays(gl.TRIANGLES, 0, 3);
  };
  /** Back into the frame loop (playing), or one frame (still or paused). */
  Glyphs.prototype.wake = function () {
    if (!this.ready || !this.gl || this.lost) return;
    if (!this.playing()) { this.render(); return; }
    if (!this.onScreen) return;
    if (!this.started) {
      this.started = performance.now();
      var self = this;
      this.dropTimer = win.setTimeout(function () {
        if (!self.cur || !self.playing() || !self.gl) return;
        // The first time it is seen, one drop shows that the field answers — where the text is not.
        var at = self.clearPoint(self.origin[0] * self.W, self.origin[1] * self.H);
        if (!at) return;
        self.splat(at[0], at[1], 3.2, -1.1, 0.4, 0);
        self.splat(at[0], at[1], self.lensRadius * self.scale / self.simCell * 0.9, 0, 0, 1);
        want(self);
      }, 450);
    }
    want(this);
  };
  Glyphs.prototype.tick = function (dt, now) {
    if (!this.onScreen || !this.playing() || this.lost || !this.ready || !this.gl) return false;
    // 60 frames a second with a mouse (the field is always moving), 30 on touch.
    // Half a display frame of tolerance keeps the rate on a 75 or 144 Hz display.
    var interval = state.coarse ? 32 : 15;
    if (this.drawnAt && now - this.drawnAt < interval - dt * 0.5) return true;
    var raw = this.drawnAt ? now - this.drawnAt : 16, elapsed = Math.min(100, raw);
    this.drawnAt = now;
    this.time += elapsed / 1000 * this.speed;
    // The flow's clock stays small enough for the noise hash (one jump every ~13 minutes on screen).
    if (this.time > 900) this.time -= 800;
    this.input(now, elapsed);
    if (this.activity > 0) this.simulate(elapsed);
    // Before drawing: a quality step resizes, and so clears, the canvas.
    this.govern(now, raw);
    this.render();
    return true;
  };
  /**
   * A device that cannot keep up draws the field at a lower resolution, then
   * as a still. A miss is a frame slower than about 20 a second: a browser
   * that paces at 30 to save power is not a miss. Only sustained misses
   * count; the first seconds (loading, smooth scrolling starting up) and
   * stalls (a tab switch) do not.
   */
  Glyphs.prototype.govern = function (now, elapsed) {
    if (now - this.started < 2500 || elapsed > 250) return;
    this.slow = elapsed > 48 ? this.slow + 1 : Math.max(0, this.slow - 0.5);
    if (this.slow < 40) return;
    this.slow = 0;
    if (this.quality > 0.6) {
      this.quality = this.quality > 0.8 ? 0.75 : 0.56;
      this.host.setAttribute('data-nc-live-quality', String(this.quality));
      this.layout();
      this.measureQuiet();
    } else {
      // The still is the field at rest, not a frozen ripple.
      this.mode = 'still';
      this.rest();
      this.lensK = 0; this.charge = 0; this.down = null;
      this.status();
    }
  };

  /* ── Ambient motion: one pause for every scene that moves on its own ── */
  var ambient = { paused: false, live: 0, listeners: [] };
  function readAmbient() { try { return win.sessionStorage.getItem(GLYPH_PAUSE_KEY) === 'paused'; } catch (e) { return false; } }
  /** Stops or restarts the glyph field, every marquee and every ember glow at once, for the session (WCAG 2.2.2). */
  function setAmbient(on) {
    ambient.paused = on;
    try { if (on) win.sessionStorage.setItem(GLYPH_PAUSE_KEY, 'paused'); else win.sessionStorage.removeItem(GLYPH_PAUSE_KEY); } catch (e) { /* the choice lasts for this page */ }
    ambient.listeners.forEach(function (fn) { fn(on); });
    pauseButtons();
  }
  /** A [data-nc-live-pause] button shows only while something moves, and names what it would do. */
  function pauseButtons() {
    all('[data-nc-live-pause]').forEach(function (button) {
      if (ambient.live) button.removeAttribute('hidden'); else button.setAttribute('hidden', '');
      all('[data-nc-live-pause-label]', button).forEach(function (label) {
        if (label.getAttribute('data-nc-live-pause-label') === (ambient.paused ? 'play' : 'pause')) label.removeAttribute('hidden'); else label.setAttribute('hidden', '');
      });
    });
  }
  function initPauseButtons() {
    var buttons = all('[data-nc-live-pause]');
    var onClick = function () { setAmbient(!ambient.paused); };
    buttons.forEach(function (button) { button.addEventListener('click', onClick); });
    state.cleanups.push(function () { buttons.forEach(function (button) { button.removeEventListener('click', onClick); }); });
    pauseButtons();
  }

  /** Calls fn(onScreen) whenever the element enters or leaves the viewport (grown by margin px). */
  function watchScreen(el, fn, margin) {
    if (!('IntersectionObserver' in win)) { fn(true); return; }
    var observer = new win.IntersectionObserver(function (entries) { fn(entries[entries.length - 1].isIntersecting); }, { rootMargin: (margin || 0) + 'px' });
    observer.observe(el);
    state.cleanups.push(function () { observer.disconnect(); });
  }
  /** Calls fn once, the first time the element's top has risen `lift` percent above the bottom of the viewport. */
  function onceInView(el, fn, lift) {
    if (!('IntersectionObserver' in win)) { fn(); return; }
    var observer = new win.IntersectionObserver(function (entries) {
      for (var i = 0; i < entries.length; i++) if (entries[i].isIntersecting) { observer.disconnect(); fn(); return; }
    }, { rootMargin: '0px 0px -' + (lift || 0) + '% 0px' });
    observer.observe(el);
    state.cleanups.push(function () { observer.disconnect(); });
  }
  function escapeHtml(text) { return text.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;'); }

  /* ── Scramble: mono text resolves out of random glyphs ──────── */
  var SCRAMBLE_SET = '#%&*+=<>/\\[]{}_-01';
  function Scramble(el) {
    if (state.reduced) return;
    var self = this, mode = el.getAttribute('data-nc-live-scramble') || 'view';
    this.el = el;
    this.nodes = [];
    var walker = doc.createTreeWalker(el, 4, null, false);
    for (var n = walker.nextNode(); n; n = walker.nextNode()) {
      if (/\S/.test(n.nodeValue) && !n.parentNode.closest('svg,[data-nc-live-sr]')) this.nodes.push({ node: n, text: n.nodeValue });
    }
    if (!this.nodes.length) return;
    this.length = this.nodes.reduce(function (sum, item) { return sum + item.text.length; }, 0);
    this.running = false;
    if (mode === 'view' || mode === 'both') onceInView(el, function () { self.play(); }, 8);
    if (mode === 'hover' || mode === 'both') {
      var trigger = el.closest('a,button,[role="button"]') || el;
      var onEnter = function (event) { if (event.pointerType !== 'touch') self.play(); };
      trigger.addEventListener('pointerenter', onEnter);
      trigger.addEventListener('focus', onEnter);
      state.cleanups.push(function () { trigger.removeEventListener('pointerenter', onEnter); trigger.removeEventListener('focus', onEnter); });
    }
    state.cleanups.push(function () { self.restore(); });
  }
  Scramble.prototype.play = function () {
    if (this.running) return;
    this.running = true;
    this.start = 0;
    this.duration = clamp(this.length * 32, 420, 1100);
    want(this);
  };
  Scramble.prototype.restore = function () {
    this.running = false;
    this.nodes.forEach(function (item) { if (item.node.nodeValue !== item.text) item.node.nodeValue = item.text; });
  };
  Scramble.prototype.tick = function (dt, now) {
    if (!this.running) return false;
    if (!this.start) this.start = now;
    var t = now - this.start, d = this.duration;
    if (t >= d) { this.restore(); return false; }
    // New glyphs every 48 ms, not every frame: a flicker, not a blur.
    var seed = Math.floor(t / 48), offset = 0, total = this.length;
    this.nodes.forEach(function (item) {
      var src = item.text, out = '';
      for (var i = 0; i < src.length; i++) {
        var ch = src.charAt(i), at = offset + i;
        // Each character resolves at its own moment, left to right; spaces never scramble, so lines keep their breaks.
        if (/\s/.test(ch) || t >= d * (0.18 + 0.82 * at / total)) out += ch;
        else out += SCRAMBLE_SET.charAt(((Math.imul(at + 1, 2654435761) ^ Math.imul(seed + 7, 40503)) >>> 0) % SCRAMBLE_SET.length);
      }
      offset += src.length;
      item.node.nodeValue = out;
    });
    return true;
  };

  /* ── Spotlight: a light that follows the pointer across a group of cards ── */
  function Spotlight(host) {
    if (state.coarse) return;
    var self = this;
    this.host = host;
    this.items = all(attr(host, 'items', '[data-nc-live-spot]'), host);
    if (!this.items.length) this.items = Array.prototype.slice.call(host.children);
    this.marked = this.items.filter(function (item) { return !item.hasAttribute('data-nc-live-spot'); });
    this.marked.forEach(function (item) { item.setAttribute('data-nc-live-spot', ''); });
    // A bleeding host draws one light of its own, past its edges, instead of a slice per card.
    this.bleed = host.hasAttribute('data-nc-live-bleed');
    this.pointer = null;
    var onMove = function (event) {
      if (event.pointerType === 'touch') return;
      self.pointer = [event.clientX, event.clientY];
      host.setAttribute('data-nc-live-state', 'on');
      want(self);
    };
    var onLeave = function () { host.setAttribute('data-nc-live-state', 'off'); };
    // The cards move under a resting pointer while the page scrolls.
    var onScroll = function () { if (host.getAttribute('data-nc-live-state') === 'on') want(self); };
    host.addEventListener('pointermove', onMove, { passive: true });
    host.addEventListener('pointerleave', onLeave);
    win.addEventListener('scroll', onScroll, { passive: true });
    state.cleanups.push(function () {
      host.removeEventListener('pointermove', onMove); host.removeEventListener('pointerleave', onLeave); win.removeEventListener('scroll', onScroll);
      host.removeAttribute('data-nc-live-state');
      self.marked.forEach(function (item) { item.removeAttribute('data-nc-live-spot'); });
      self.items.concat(host).forEach(function (el) { el.style.removeProperty('--nc-live-x'); el.style.removeProperty('--nc-live-y'); });
      host.style.removeProperty('--nc-live-bleed-end');
    });
  }
  Spotlight.prototype.tick = function () {
    var p = this.pointer;
    if (!p) return false;
    if (this.bleed) {
      var hr = this.host.getBoundingClientRect();
      this.host.style.setProperty('--nc-live-x', (p[0] - hr.left).toFixed(1) + 'px');
      this.host.style.setProperty('--nc-live-y', (p[1] - hr.top).toFixed(1) + 'px');
      // Past the right edge of the page the light would widen the document and scroll it sideways.
      // Rounded down: an odd window width centres the host on a half pixel, and rounding .5 up
      // scrolled the page by 1 px whenever the pointer was over the list.
      this.host.style.setProperty('--nc-live-bleed-end', Math.max(0, Math.floor(root.clientWidth - hr.right)) + 'px');
    }
    // Every card gets the pointer in its own coordinates: the light crosses their edges.
    this.items.forEach(function (item) {
      var r = item.getBoundingClientRect();
      item.style.setProperty('--nc-live-x', (p[0] - r.left).toFixed(1) + 'px');
      item.style.setProperty('--nc-live-y', (p[1] - r.top).toFixed(1) + 'px');
    });
    return false;
  };

  /* ── Marquee: a band that keeps running, quicker while the page scrolls ── */
  function Marquee(host) {
    var self = this;
    this.host = host;
    this.track = host.querySelector('[data-nc-live-marquee-track]') || host.firstElementChild;
    if (!this.track || !this.track.children.length) return;
    state.cleanups.push(function () { host.removeAttribute('data-nc-live-state'); });
    if (state.reduced) { host.setAttribute('data-nc-live-state', 'static'); return; }
    this.speed = Math.max(0, num(host, 'speed', 40));
    this.dir = attr(host, 'direction', 'left') === 'right' ? 1 : -1;
    this.react = Math.max(0, num(host, 'scroll', 1));
    this.originals = Array.prototype.slice.call(this.track.children);
    this.clones = [];
    this.x = 0; this.v = 0; this.boost = 0; this.sign = 1; this.held = false; this.onScreen = false; this.period = 0;
    host.setAttribute('data-nc-live-state', 'running');
    this.layout();
    ambient.live++;
    ambient.listeners.push(function () { self.wake(); });
    var lastY = win.pageYOffset, lastT = 0;
    var onScroll = function () {
      var now = performance.now(), y = win.pageYOffset;
      if (lastT && now - lastT < 200 && self.react) {
        var v = (y - lastY) / Math.max(8, now - lastT) * 1000;
        self.boost = Math.max(self.boost, Math.min(5, Math.abs(v) / 600 * self.react));
        // The band runs with the reader: scrolling back up turns it round.
        if (Math.abs(v) > 40) self.sign = v > 0 ? 1 : -1;
      }
      lastY = y; lastT = now;
      self.wake();
    };
    var hold = function () { self.held = true; };
    var release = function () { self.held = false; self.wake(); };
    win.addEventListener('scroll', onScroll, { passive: true });
    host.addEventListener('pointerenter', hold); host.addEventListener('pointerleave', release);
    host.addEventListener('focusin', hold); host.addEventListener('focusout', release);
    watchScreen(host, function (on) { self.onScreen = on; self.wake(); }, 40);
    state.cleanups.push(function () {
      win.removeEventListener('scroll', onScroll);
      host.removeEventListener('pointerenter', hold); host.removeEventListener('pointerleave', release);
      host.removeEventListener('focusin', hold); host.removeEventListener('focusout', release);
      self.clones.forEach(function (clone) { if (clone.parentNode) clone.parentNode.removeChild(clone); });
      self.track.style.transform = '';
    });
  }
  /** Copies the items until the band is one period wider than its host; the copies are decoration only. */
  Marquee.prototype.layout = function () {
    var self = this, track = this.track;
    this.clones.forEach(function (clone) { if (clone.parentNode) clone.parentNode.removeChild(clone); });
    this.clones = [];
    var addSet = function () {
      self.originals.forEach(function (item) {
        var clone = item.cloneNode(true);
        clone.setAttribute('aria-hidden', 'true');
        clone.setAttribute('data-nc-live-clone', '');
        clone.removeAttribute('id');
        all('[id]', clone).forEach(function (el) { el.removeAttribute('id'); });
        all('a,button,input,select,textarea,[tabindex]', clone).forEach(function (el) { el.setAttribute('tabindex', '-1'); });
        if (clone.matches('a,button,[tabindex]')) clone.setAttribute('tabindex', '-1');
        track.appendChild(clone);
        self.clones.push(clone);
      });
    };
    addSet();
    this.period = this.clones[0].offsetLeft - this.originals[0].offsetLeft;
    if (this.period <= 0) return;
    for (var guard = 0; track.scrollWidth < this.host.clientWidth + 2 * this.period && guard < 16; guard++) addSet();
    this.x = this.x % this.period;
    if (this.x > 0) this.x -= this.period;
    this.track.style.transform = 'translate3d(' + this.x.toFixed(2) + 'px,0,0)';
  };
  Marquee.prototype.wake = function () { if (this.onScreen && !ambient.paused && this.period > 0) want(this); };
  Marquee.prototype.tick = function (dt) {
    if (!this.onScreen || ambient.paused || this.period <= 0) return false;
    var s = dt / 1000;
    var target = this.held ? 0 : this.dir * this.sign * this.speed * (1 + this.boost);
    this.v += (target - this.v) * (1 - Math.exp(-s * (this.held ? 7 : 2.4)));
    this.boost *= Math.exp(-s * 1.8);
    if (this.held && Math.abs(this.v) < 0.5) { this.v = 0; return false; }
    this.x = (this.x + this.v * s) % this.period;
    if (this.x > 0) this.x -= this.period;
    this.track.style.transform = 'translate3d(' + this.x.toFixed(2) + 'px,0,0)';
    return true;
  };

  /* ── Odometer: a number rolls into place the first time it is seen ── */
  function Odometer(el) {
    if (state.reduced || el.children.length || !(win.CSS && win.CSS.supports && win.CSS.supports('height', '1lh'))) return;
    var text = el.textContent.replace(/^\s+|\s+$/g, '');
    if (!/\d/.test(text)) return;
    var self = this;
    this.el = el;
    this.strips = [];
    // The number stays one piece of text for a screen reader; the columns are drawing only.
    var sr = doc.createElement('span');
    sr.setAttribute('data-nc-live-sr', '');
    sr.textContent = text;
    var face = doc.createElement('span');
    face.setAttribute('data-nc-live-odometer-face', '');
    face.setAttribute('aria-hidden', 'true');
    var digits = 0;
    text.split('').forEach(function (ch) {
      var cell = doc.createElement('span');
      if (/\d/.test(ch)) {
        var strip = doc.createElement('span'), lines = [];
        // A full turn first, then up to the digit: every column travels, the larger ones further.
        for (var k = 0; k <= 10 + (+ch); k++) lines.push(k % 10);
        strip.textContent = lines.join('\n');
        cell.setAttribute('data-nc-live-digit', '');
        cell.appendChild(strip);
        self.strips.push({ strip: strip, to: 10 + (+ch), i: digits++ });
      } else cell.textContent = ch;
      face.appendChild(cell);
    });
    el.textContent = '';
    el.appendChild(sr);
    el.appendChild(face);
    el.setAttribute('data-nc-live-state', 'ready');
    onceInView(el, function () { self.roll(); }, 10);
    state.cleanups.push(function () { el.textContent = text; el.removeAttribute('data-nc-live-state'); });
  }
  Odometer.prototype.roll = function () {
    this.strips.forEach(function (s) {
      s.strip.style.transitionDelay = (s.i * 70) + 'ms';
      s.strip.style.transform = 'translateY(calc(' + (-s.to) + ' * 1lh))';
    });
    this.el.setAttribute('data-nc-live-state', 'rolled');
  };

  /* ── Code: a snippet types itself, a preview assembles as it goes ── */
  // One alternation per language; groups are tried in order, so earlier rules win (a string before a keyword in it).
  var CODE_RULES = {
    html: [['c', '<!--[\\s\\S]*?-->'], ['k', '</?[A-Za-z][\\w-]*'], ['a', '[A-Za-z_:@][\\w:.-]*(?==)'], ['s', '"[^"]*"|\'[^\']*\''], ['p', '/?>|=']],
    css: [['c', '/\\*[\\s\\S]*?\\*/'], ['k', '@[\\w-]+'], ['v', '--[\\w-]+'], ['a', '[\\w-]+(?=\\s*:)'], ['s', '"[^"]*"|\'[^\']*\''], ['n', '#[0-9a-fA-F]{3,8}\\b|-?\\d*\\.?\\d+(?:[a-z%]+)?'], ['p', '[{}();:,]']],
    php: [['c', '//.*|#(?!\\[).*|/\\*[\\s\\S]*?\\*/'], ['s', '\'(?:\\\\.|[^\'\\\\])*\'|"(?:\\\\.|[^"\\\\])*"'], ['v', '\\$\\w+'],
      ['k', '\\b(?:function|fn|return|new|use|class|interface|public|private|protected|static|const|namespace|extends|implements|final|readonly|abstract|null|true|false|if|else|elseif|foreach|for|as|match|declare|string|int|float|bool|array|void|self|throw|try|catch)\\b'],
      ['f', '(?:->|::)\\w+'], ['t', '\\b[A-Z]\\w*'], ['n', '\\b\\d+(?:\\.\\d+)?\\b'], ['p', '[{}()\\[\\];,=>.?:|&!-]+']],
    js: [['c', '//.*|/\\*[\\s\\S]*?\\*/'], ['s', '`(?:\\\\.|[^`\\\\])*`|\'(?:\\\\.|[^\'\\\\])*\'|"(?:\\\\.|[^"\\\\])*"'],
      ['k', '\\b(?:const|let|var|function|return|new|class|extends|import|export|from|default|if|else|for|of|in|await|async|null|true|false|this|typeof|interface|type)\\b'],
      ['t', '\\b[A-Z]\\w*'], ['n', '\\b\\d+(?:\\.\\d+)?\\b'], ['p', '[{}()\\[\\];,=>.?:|&!+*/-]+']],
    sh: [['c', '#.*'], ['p', '^\\$(?= )'], ['s', '^[✓✔].*'], ['f', '^\\s*→.*'], ['a', '\\s--?[\\w-]+(?:=\\S+)?'], ['s', '"[^"]*"|\'[^\']*\'']]
  };
  CODE_RULES.ts = CODE_RULES.js;
  function tokenize(text, lang) {
    var rules = CODE_RULES[lang];
    if (!rules) return [{ t: '', s: text }];
    var re = new RegExp(rules.map(function (r) { return '(' + r[1] + ')'; }).join('|'), 'gm');
    var out = [], at = 0, m;
    while ((m = re.exec(text)) !== null) {
      if (m[0] === '') { re.lastIndex++; continue; }
      if (m.index > at) out.push({ t: '', s: text.slice(at, m.index) });
      for (var g = 1; g < m.length; g++) if (m[g] !== undefined) { out.push({ t: rules[g - 1][0], s: m[0] }); break; }
      at = re.lastIndex;
    }
    if (at < text.length) out.push({ t: '', s: text.slice(at) });
    return out;
  }
  function Code(host) {
    var self = this;
    this.host = host;
    this.code = host.querySelector('code') || host;
    this.text = this.code.textContent.replace(/\r\n?/g, '\n').replace(/^\n+/, '').replace(/\s+$/, '');
    if (!this.text) return;
    this.lang = attr(host, 'lang', 'html');
    this.tokens = tokenize(this.text, this.lang);
    var preview = query(attr(host, 'preview', ''));
    this.marks = preview ? all('[data-nc-live-code-at]', preview) : [];
    this.cps = Math.max(5, num(host, 'speed', 40));
    this.replays = all('[data-nc-live-code-replay]', host.closest('[data-nc-live-code-scope]') || host);
    var original = this.code.innerHTML;
    state.cleanups.push(function () {
      self.code.innerHTML = original;
      host.removeAttribute('data-nc-live-state');
      self.marks.forEach(function (m) { m.removeAttribute('data-nc-live-state'); });
      self.replays.forEach(function (b) { b.setAttribute('hidden', ''); b.removeEventListener('click', onReplay); });
    });
    var onReplay = function () { self.reset(); self.play(); };
    this.replays.forEach(function (b) { b.addEventListener('click', onReplay); });
    if (state.reduced) { this.finish(); return; }
    this.schedule();
    this.reset();
    onceInView(host, function () { self.play(); }, 22);
  }
  /** When each character appears: typed with a human rhythm; a shell's output arrives a line at a time. */
  Code.prototype.schedule = function () {
    var text = this.text, base = 1000 / this.cps, sh = this.lang === 'sh', t = 0;
    this.times = [];
    for (var i = 0; i < text.length; i++) {
      var ch = text.charAt(i);
      if (sh && (i === 0 || text.charAt(i - 1) === '\n')) {
        var eol = text.indexOf('\n', i);
        if (eol < 0) eol = text.length;
        if (text.charAt(i) !== '$') {
          t += 140 + 120 * Math.random();
          for (var j = i; j <= eol && j < text.length; j++) this.times[j] = t;
          i = eol;
          continue;
        }
        if (i > 0) t += 520;
      }
      if (ch === '\n') {
        t += base * 2.4;
        this.times[i] = t;
        // The next line's indentation arrives with the line break, as an editor would put it.
        while (text.charAt(i + 1) === ' ') this.times[++i] = t;
        continue;
      }
      t += base * (0.45 + Math.random() * 0.9) * (ch === ' ' ? 0.6 : 1);
      this.times[i] = t;
    }
  };
  Code.prototype.render = function (n, caret) {
    var html = '', rest = '', count = 0;
    this.tokens.forEach(function (tok) {
      var s = tok.s, take = Math.max(0, Math.min(s.length, n - count));
      if (take) html += tok.t ? '<span data-nc-live-tok="' + tok.t + '">' + escapeHtml(s.slice(0, take)) + '</span>' : escapeHtml(s.slice(0, take));
      if (take < s.length) rest += s.slice(take);
      count += s.length;
    });
    if (caret) html += '<span data-nc-live-code-caret aria-hidden="true"></span>';
    // The untyped rest keeps its place, so the window never changes size while it types.
    if (rest) html += '<span data-nc-live-code-rest aria-hidden="true">' + escapeHtml(rest) + '</span>';
    this.code.innerHTML = html;
  };
  Code.prototype.mark = function (lines) {
    this.marks.forEach(function (m) {
      var at = parseFloat(m.getAttribute('data-nc-live-code-at')) || 0;
      m.setAttribute('data-nc-live-state', lines >= at ? 'in' : 'pending');
    });
  };
  Code.prototype.reset = function () {
    this.n = 0; this.lines = 0; this.start = 0; this.typing = false;
    this.host.setAttribute('data-nc-live-state', 'pending');
    this.replays.forEach(function (b) { b.setAttribute('hidden', ''); });
    this.render(0, true);
    this.mark(0);
  };
  Code.prototype.play = function () {
    if (this.typing || this.host.getAttribute('data-nc-live-state') === 'done') return;
    this.typing = true;
    this.start = 0;
    this.host.setAttribute('data-nc-live-state', 'typing');
    want(this);
  };
  Code.prototype.finish = function () {
    this.typing = false;
    this.render(this.text.length, !state.reduced);
    this.mark(Infinity);
    this.host.setAttribute('data-nc-live-state', 'done');
    this.replays.forEach(function (b) { b.removeAttribute('hidden'); });
  };
  Code.prototype.tick = function (dt, now) {
    if (!this.typing) return false;
    if (!this.start) this.start = now;
    var t = now - this.start, n = this.n, len = this.text.length;
    while (n < len && this.times[n] <= t) n++;
    if (n !== this.n) {
      for (var i = this.n; i < n; i++) if (this.text.charAt(i) === '\n') this.lines++;
      this.n = n;
      if (n >= len) { this.finish(); return false; }
      this.render(n, true);
      this.mark(this.lines);
    }
    return true;
  };

  /* ── Magnetic: a control leans toward a pointer that comes near ── */
  function Magnetic(el) {
    if (state.reduced || state.coarse) return;
    var self = this;
    this.el = el;
    this.k = clamp(parseFloat(el.getAttribute('data-nc-live-magnetic')) || 0.3, 0, 0.8);
    this.reach = num(el, 'magnetic-reach', 56);
    this.x = this.y = this.tx = this.ty = 0;
    var onMove = function (event) {
      if (event.pointerType === 'touch') return;
      // Measured without the lean it already has, so the pull settles instead of feeding itself.
      var r = el.getBoundingClientRect(), cx = r.left - self.x + r.width / 2, cy = r.top - self.y + r.height / 2;
      var dx = event.clientX - cx, dy = event.clientY - cy;
      var near = Math.abs(dx) < r.width / 2 + self.reach && Math.abs(dy) < r.height / 2 + self.reach;
      var tx = near ? dx * self.k : 0, ty = near ? dy * self.k : 0;
      if (tx !== self.tx || ty !== self.ty) { self.tx = tx; self.ty = ty; want(self); }
    };
    win.addEventListener('pointermove', onMove, { passive: true });
    state.cleanups.push(function () { win.removeEventListener('pointermove', onMove); el.style.transform = ''; });
  }
  Magnetic.prototype.tick = function (dt) {
    var k = 1 - Math.exp(-dt / 1000 * 11);
    this.x += (this.tx - this.x) * k;
    this.y += (this.ty - this.y) * k;
    var settled = Math.abs(this.tx - this.x) < 0.05 && Math.abs(this.ty - this.y) < 0.05;
    if (settled) { this.x = this.tx; this.y = this.ty; }
    this.el.style.transform = this.x || this.y ? 'translate3d(' + this.x.toFixed(2) + 'px,' + this.y.toFixed(2) + 'px,0)' : '';
    return !settled;
  };

  /* ── Outline: letters filled with the colour of the ground they stand on ──
   * The stylesheet paints the stroke under the fill, so the inner contours a
   * variable font overlaps vanish under it — which only works when the fill is
   * the ground's colour. The default is the page background; on a card or a
   * translucent surface the runtime composites the layers below the text and
   * hands the result over as `--nc-live-outline-fill`, again when the mode flips. */
  var colorProbe = null;
  function rgbaOf(value) {
    // Computed colours may come back as oklab() or color-mix(); a 1×1 canvas resolves any of them.
    if (!colorProbe) {
      var canvas = doc.createElement('canvas');
      canvas.width = canvas.height = 1;
      colorProbe = canvas.getContext('2d', { willReadFrequently: true });
    }
    if (!colorProbe || !value || value === 'transparent') return null;
    colorProbe.clearRect(0, 0, 1, 1);
    colorProbe.fillStyle = 'rgba(0,0,0,0)';
    colorProbe.fillStyle = value;
    colorProbe.fillRect(0, 0, 1, 1);
    var d = colorProbe.getImageData(0, 0, 1, 1).data;
    return d[3] ? { rgb: [d[0], d[1], d[2]], a: d[3] / 255 } : null;
  }
  function groundOf(el) {
    var layers = [], node = el.parentElement;
    while (node) {
      var c = rgbaOf(win.getComputedStyle(node).backgroundColor);
      if (c) { layers.push(c); if (c.a > 0.99) break; }
      node = node.parentElement;
    }
    var rgb = [255, 255, 255];
    for (var i = layers.length - 1; i >= 0; i--) {
      var layer = layers[i];
      rgb = rgb.map(function (v, k) { return layer.rgb[k] * layer.a + v * (1 - layer.a); });
    }
    return 'rgb(' + rgb.map(Math.round).join(',') + ')';
  }
  function initOutlines() {
    var els = all('[data-nc-live-outline]');
    if (!els.length) return;
    var paint = function () { els.forEach(function (el) { el.style.setProperty('--nc-live-outline-fill', groundOf(el)); }); };
    paint();
    paletteListeners.push(paint);
    var scheme = win.matchMedia ? win.matchMedia('(prefers-color-scheme: dark)') : null;
    if (scheme && scheme.addEventListener) scheme.addEventListener('change', paint);
    state.cleanups.push(function () {
      if (scheme && scheme.removeEventListener) scheme.removeEventListener('change', paint);
      els.forEach(function (el) { el.style.removeProperty('--nc-live-outline-fill'); });
    });
  }

  /* ── Horizontal scroll: a track that travels sideways while the page scrolls down ── */
  function HScroll(host) {
    var self = this;
    this.host = host;
    this.stage = host.querySelector('[data-nc-live-hscroll-stage]');
    this.track = host.querySelector('[data-nc-live-hscroll-track]');
    if (!this.stage || !this.track || state.reduced || !win.matchMedia) return;
    this.media = win.matchMedia(attr(host, 'media', '(min-width: 1024px)'));
    this.pinned = false;
    this.distance = 0;
    var onScroll = function () { if (self.pinned) want(self); };
    var onMedia = function () { self.layout(); };
    // A click on an item waiting at the side brings it to the middle.
    var onClick = function (event) {
      if (!self.pinned || !self.stops) return;
      var item = event.target;
      while (item && item.parentNode !== self.track) item = item.parentNode;
      if (!item || item.hasAttribute('data-nc-live-current')) return;
      var i = Array.prototype.indexOf.call(self.track.children, item);
      win.scrollTo({ top: self.host.getBoundingClientRect().top + win.pageYOffset + i / (self.stops.length - 1) * (self.host.offsetHeight - self.stage.offsetHeight), behavior: 'smooth' });
    };
    // A keyboard reaching a card the track has not brought in yet scrolls the page to where it is.
    var onFocus = function (event) {
      if (!self.pinned || self.stops || self.distance <= 0) return;
      var item = event.target;
      while (item && item.parentNode !== self.track) item = item.parentNode;
      if (!item) return;
      var r = self.host.getBoundingClientRect(), s = self.stage.getBoundingClientRect();
      var offset = item.getBoundingClientRect().left - self.track.getBoundingClientRect().left;
      var p = clamp((offset - self.inset) / self.distance, 0, 1), span = self.host.offsetHeight - self.stage.offsetHeight;
      if (item.getBoundingClientRect().right > s.right || item.getBoundingClientRect().left < s.left) win.scrollTo(0, r.top + win.pageYOffset + p * span);
    };
    win.addEventListener('scroll', onScroll, { passive: true });
    if (this.media.addEventListener) this.media.addEventListener('change', onMedia); else if (this.media.addListener) this.media.addListener(onMedia);
    this.track.addEventListener('focusin', onFocus);
    this.track.addEventListener('click', onClick);
    state.cleanups.push(function () {
      win.removeEventListener('scroll', onScroll);
      if (self.media.removeEventListener) self.media.removeEventListener('change', onMedia); else if (self.media.removeListener) self.media.removeListener(onMedia);
      self.track.removeEventListener('focusin', onFocus);
      self.track.removeEventListener('click', onClick);
      self.unpin();
    });
    this.layout();
  }
  HScroll.prototype.unpin = function () {
    this.pinned = false;
    this.host.removeAttribute('data-nc-live-state');
    this.host.style.height = '';
    this.host.style.removeProperty('--nc-live-progress');
    this.track.style.transform = '';
  };
  /** The host is made as tall as the track is too wide: one pixel down, one pixel across. */
  HScroll.prototype.layout = function () {
    if (!this.media.matches || !this.track.children.length) { this.unpin(); return; }
    var host = this.host, stage = this.stage, track = this.track;
    host.setAttribute('data-nc-live-state', 'pinned');
    track.style.transform = '';
    host.style.height = '';
    var s = stage.getBoundingClientRect(), items = track.children;
    var first = items[0].getBoundingClientRect(), last = items[items.length - 1].getBoundingClientRect();
    // The last card stops with the margin the first one started with.
    this.inset = first.left - s.left;
    this.distance = Math.max(0, last.right - s.left - (s.width - this.inset));
    // Items lit one at a time come to rest in the middle of the stage, whatever their widths.
    this.stops = track.hasAttribute('data-nc-live-hscroll-focus') && items.length > 1 ? Array.prototype.map.call(items, function (item) {
      var r = item.getBoundingClientRect();
      return r.left + r.width / 2 - s.left - s.width / 2;
    }) : null;
    host.style.height = (stage.offsetHeight + (this.stops ? (items.length - 1) * win.innerHeight * 0.75 : this.distance)) + 'px';
    this.pinned = true;
    this.tick();
  };
  HScroll.prototype.tick = function () {
    if (!this.pinned) return false;
    var r = this.host.getBoundingClientRect(), span = this.host.offsetHeight - this.stage.offsetHeight;
    var p = span > 0 ? clamp(-r.top / span, 0, 1) : 0;
    var x = p * this.distance;
    if (this.stops) {
      // Each item rests for a while before the next one glides in.
      var at = p * (this.stops.length - 1), k = Math.min(Math.floor(at), this.stops.length - 2), t = clamp((at - k - 0.22) / 0.56, 0, 1);
      x = this.stops[k] + (this.stops[k + 1] - this.stops[k]) * t * t * (3 - 2 * t);
      p = (k + t * t * (3 - 2 * t)) / (this.stops.length - 1);
      for (var i = 0; i < this.stops.length; i++) this.track.children[i].toggleAttribute('data-nc-live-current', i === Math.round(at));
    }
    this.track.style.transform = 'translate3d(' + (-x).toFixed(1) + 'px,0,0)';
    this.host.style.setProperty('--nc-live-progress', p.toFixed(4));
    return false;
  };

  /* ── Ember: a live glow of the theme's primary colour behind a region ── */
  var EMBER_ORBS = 6;          // the shader's arrays: the orbs and, one more, the pointer's light
  var EMBER_RINGS = 4;
  var EMBER_SCALE = 0.5;       // canvas pixels per CSS pixel: a gradient has no detail to lose
  var EMBER_RING_LIFE = 1.7;   // seconds
  var EMBER_FRAG = GLYPH_HEAD + [
    'uniform vec2 uRes;uniform float uTime;uniform float uStrength;uniform float uWarp;',
    'uniform vec4 uOrb[' + (EMBER_ORBS + 1) + '];uniform vec3 uTone[' + (EMBER_ORBS + 1) + '];uniform float uOrbN;',
    'uniform vec4 uRing[' + EMBER_RINGS + '];uniform float uRingN;uniform vec3 uRingTone;',
    'float hash(vec2 p){p=fract(p*vec2(123.34,456.21));p+=dot(p,p+45.32);return fract(p.x*p.y);}',
    'float noise(vec2 p){vec2 i=floor(p);vec2 f=fract(p);f=f*f*(3.0-2.0*f);',
    ' return mix(mix(hash(i),hash(i+vec2(1.0,0.0)),f.x),mix(hash(i+vec2(0.0,1.0)),hash(i+vec2(1.0,1.0)),f.x),f.y);}',
    'float fbm(vec2 p){float v=0.0;float a=0.5;for(int i=0;i<3;i++){v+=a*noise(p);p=p*2.07+vec2(1.7,9.2);a*=0.5;}return v;}',
    'void main(){',
    ' vec2 px=vec2(gl_FragCoord.x,uRes.y-gl_FragCoord.y);',
    ' float s=min(uRes.x,uRes.y);',
    // The warp bends where each pixel reads the orbs: their edges flow instead of being circles.
    ' vec2 q=px/s*2.2;float t=uTime;',
    ' vec2 w=vec2(fbm(q+vec2(0.0,t*0.07)),fbm(q+vec2(5.2,-t*0.06)))-0.5;',
    ' vec2 p=px+w*uWarp;',
    ' float field=0.0;vec3 col=vec3(0.0);',
    ' for(int i=0;i<' + (EMBER_ORBS + 1) + ';i++){if(float(i)>=uOrbN)break;vec4 o=uOrb[i];',
    '  vec2 d=p-o.xy;float f=o.w*exp(-dot(d,d)/(o.z*o.z)*3.0);field+=f;col+=uTone[i]*f;}',
    ' float ring=0.0;',
    ' for(int i=0;i<' + EMBER_RINGS + ';i++){if(float(i)>=uRingN)break;vec4 r=uRing[i];',
    '  float d=length(p-r.xy)-r.z;float th=s*0.035+r.z*0.08;ring+=r.w*exp(-d*d/(th*th));}',
    ' col=field>0.0001?col/field:uRingTone;',
    ' col=mix(col,uRingTone,clamp(ring/(field+ring+0.0001),0.0,1.0)*0.6);',
    ' float a=(1.0-exp(-(field+ring*0.8)*1.7))*uStrength;',
    // A trace of grain keeps the long falloff from banding in 8 bits.
    ' a=clamp(a+(hash(gl_FragCoord.xy+fract(t*7.0))-0.5)/255.0,0.0,1.0);',
    ' gl_FragColor=vec4(col*a,a);',
    '}'
  ].join('\n');
  var EMBER_DEFAULT = '0.86 0.18 0.5 0; 1.04 0.74 0.46 1; 0.58 1.02 0.4 2 0.7; 0.16 1.14 0.38 0 0.55';
  /** "x y radius tone [weight]; …" — rest positions as fractions of the region, radius of its shorter side, tone 0 primary, 1 deep, 2 amber. */
  function parseOrbs(spec) {
    return spec.split(';').map(function (part) {
      var v = part.trim().split(/\s+/).map(parseFloat);
      if (v.length < 4 || v.slice(0, 4).some(isNaN)) return null;
      return { at: [v[0], v[1]], radius: v[2], tone: clamp(Math.round(v[3]), 0, 2), weight: isNaN(v[4]) ? 1 : v[4], drift: 0.06 };
    }).filter(Boolean).slice(0, EMBER_ORBS);
  }
  function Ember(host) {
    var self = this;
    this.host = host;
    this.scope = host.closest('[data-nc-live-ember-scope]') || host.parentElement || host;
    this.mode = state.reduced ? 'still' : 'live';
    this.base = num(host, 'strength', 1);
    this.specs = parseOrbs(attr(host, 'orbs', EMBER_DEFAULT));
    if (!this.specs.length) this.specs = parseOrbs(EMBER_DEFAULT);
    this.time = 10 + Math.random() * 50;
    this.rings = []; this.pointer = null; this.light = [0, 0]; this.lightK = 0; this.speed = 0; this.charge = 0;
    this.down = null; this.lastInput = 0; this.acc = 0; this.onScreen = false; this.W = 1; this.H = 1;
    this.probe = doc.createElement('i');
    this.probe.hidden = true;
    host.appendChild(this.probe);
    state.created.push(this.probe);
    this.swatch = doc.createElement('canvas');
    this.swatch.width = this.swatch.height = 1;
    state.cleanups.push(function () {
      host.removeAttribute('data-nc-live-state');
      if (self.gl) { var lose = self.gl.getExtension('WEBGL_lose_context'); if (lose) lose.loseContext(); }
      self.gl = null;
    });
    if (!this.context()) { host.setAttribute('data-nc-live-state', 'off'); return; }
    this.colors();
    this.resize();
    var s = Math.min(this.W, this.H);
    this.orbs = this.specs.map(function (spec, i) {
      return { spec: spec, pos: [spec.at[0] * self.W, spec.at[1] * self.H], vel: [0, 0], r: spec.radius * s, rVel: 0, kick: 0, phase: i * 2.399 + Math.random(), freq: [0.05 + 0.03 * ((i * 7) % 5) / 4, 0.04 + 0.03 * ((i * 3) % 5) / 4, 0.16 + 0.08 * ((i * 5) % 4) / 3] };
    });
    paletteListeners.push(function () { if (!self.gl) return; self.colors(); if (!self.playing()) self.render(); });
    if (this.mode === 'live') {
      ambient.live++;
      ambient.listeners.push(function (on) { if (on) { self.rings = []; self.lightK = 0; self.down = null; } self.status(); self.wake(); });
      this.bind();
    }
    if ('ResizeObserver' in win) {
      var resizer = new win.ResizeObserver(function () {
        var w = self.W, h = self.H;
        self.resize();
        // The orbs keep their place in the region, not in pixels.
        self.orbs.forEach(function (o) { o.pos = [o.pos[0] / w * self.W, o.pos[1] / h * self.H]; });
        if (!self.playing()) self.render();
      });
      resizer.observe(host);
      state.cleanups.push(function () { resizer.disconnect(); });
    }
    watchScreen(host, function (on) { self.onScreen = on; self.wake(); }, 80);
    this.render();
    // A frame later, so the canvas fades in over the region's own gradient.
    win.requestAnimationFrame(function () { if (self.gl) self.status(); });
  }
  Ember.prototype.playing = function () { return this.mode === 'live' && !ambient.paused; };
  Ember.prototype.status = function () { this.host.setAttribute('data-nc-live-state', this.mode === 'live' && ambient.paused ? 'paused' : this.mode); };
  Ember.prototype.wake = function () { if (!this.gl) return; if (this.playing() && this.onScreen) want(this); else this.render(); };
  Ember.prototype.context = function () {
    var self = this, canvas = doc.createElement('canvas'), gl = null;
    var make = function (caveat) {
      try { return canvas.getContext('webgl', { alpha: true, premultipliedAlpha: true, antialias: false, depth: false, stencil: false, powerPreference: 'low-power', failIfMajorPerformanceCaveat: caveat }); } catch (e) { return null; }
    };
    gl = make(true);
    // A software context draws the glow once, as a still.
    if (!gl) { gl = make(false); if (gl) this.mode = 'still'; }
    if (!gl) return false;
    var high = gl.getShaderPrecisionFormat(gl.FRAGMENT_SHADER, gl.HIGH_FLOAT);
    var compile = function (type, source) {
      var shader = gl.createShader(type);
      gl.shaderSource(shader, source);
      gl.compileShader(shader);
      return gl.getShaderParameter(shader, gl.COMPILE_STATUS) ? shader : null;
    };
    var vs = high && high.precision ? compile(gl.VERTEX_SHADER, GLYPH_VERTEX) : null;
    var fs = vs ? compile(gl.FRAGMENT_SHADER, EMBER_FRAG) : null;
    var program = fs ? gl.createProgram() : null;
    if (program) { gl.attachShader(program, vs); gl.attachShader(program, fs); gl.linkProgram(program); }
    if (!program || !gl.getProgramParameter(program, gl.LINK_STATUS)) { var lose = gl.getExtension('WEBGL_lose_context'); if (lose) lose.loseContext(); return false; }
    gl.useProgram(program);
    gl.bindBuffer(gl.ARRAY_BUFFER, gl.createBuffer());
    // One triangle over the whole canvas.
    gl.bufferData(gl.ARRAY_BUFFER, new Float32Array([-1, -1, 3, -1, -1, 3]), gl.STATIC_DRAW);
    var loc = gl.getAttribLocation(program, 'p');
    gl.enableVertexAttribArray(loc);
    gl.vertexAttribPointer(loc, 2, gl.FLOAT, false, 0, 0);
    this.u = {};
    ['uRes', 'uTime', 'uStrength', 'uWarp', 'uOrb[0]', 'uTone[0]', 'uOrbN', 'uRing[0]', 'uRingN', 'uRingTone'].forEach(function (name) { self.u[name] = gl.getUniformLocation(program, name); });
    this.gl = gl;
    this.canvas = canvas;
    canvas.setAttribute('data-nc-live-canvas', '');
    canvas.setAttribute('aria-hidden', 'true');
    this.host.insertBefore(canvas, this.host.firstChild);
    state.created.push(canvas);
    var onLost = function (event) { event.preventDefault(); self.gl = null; self.mode = 'off'; self.status(); };
    canvas.addEventListener('webglcontextlost', onLost);
    state.cleanups.push(function () { canvas.removeEventListener('webglcontextlost', onLost); });
    this.orbBuffer = new Float32Array((EMBER_ORBS + 1) * 4);
    this.toneBuffer = new Float32Array((EMBER_ORBS + 1) * 3);
    this.ringBuffer = new Float32Array(EMBER_RINGS * 4);
    return true;
  };
  Ember.prototype.rgb = Glyphs.prototype.rgb;
  Ember.prototype.colors = function () {
    var ember = this.rgb(attr(this.host, 'color', '--color-primary'), '#ff4a1c');
    var deep = this.rgb(attr(this.host, 'color-deep', '--color-primary-hover'), '#e43c11');
    // The highlight: the primary lifted towards amber, the warm light at the pointer.
    this.tones = [ember, deep, [ember[0] * 0.5 + 0.5, ember[1] * 0.5 + 0.36, ember[2] * 0.5 + 0.2]];
    // The primary reads louder on paper than on a dark ground: a light ground gets a softer glow.
    var bg = this.rgb(attr(this.host, 'ground', '--color-background'), '#141412');
    this.strength = this.base * (0.2126 * bg[0] + 0.7152 * bg[1] + 0.0722 * bg[2] > 0.5 ? 0.62 : 1);
  };
  Ember.prototype.resize = function () {
    var w = Math.max(1, Math.round(this.host.offsetWidth * EMBER_SCALE)), h = Math.max(1, Math.round(this.host.offsetHeight * EMBER_SCALE));
    if (this.canvas.width !== w || this.canvas.height !== h) { this.canvas.width = w; this.canvas.height = h; }
    this.W = w; this.H = h;
  };
  Ember.prototype.local = function (x, y) {
    var r = this.host.getBoundingClientRect();
    return [(x - r.left) * EMBER_SCALE, (y - r.top) * EMBER_SCALE];
  };
  Ember.prototype.bind = function () {
    var self = this, scope = this.scope, interactive = 'a,button,input,select,textarea,label,summary,[role="button"]';
    var onMove = function (event) {
      if (!self.playing() || event.pointerType === 'touch' || state.coarse) return;
      var p = self.local(event.clientX, event.clientY);
      // Speed in CSS pixels, smoothed: it is what swells the light.
      if (self.pointer) self.speed = Math.min(1, self.speed + Math.hypot(p[0] - self.pointer[0], p[1] - self.pointer[1]) / EMBER_SCALE / 260);
      else self.light = p;
      self.pointer = p;
      self.lastInput = performance.now();
      self.wake();
    };
    var onLeave = function (event) { if (event.pointerType !== 'touch') self.pointer = null; self.down = null; };
    var onDown = function (event) {
      if (!self.playing() || (event.button !== undefined && event.button !== 0)) return;
      if (event.target && event.target.closest && event.target.closest(interactive)) return;
      var p = self.local(event.clientX, event.clientY);
      self.down = { at: performance.now(), x: p[0], y: p[1], type: event.pointerType };
      if (event.pointerType !== 'touch') self.ring(p[0], p[1], 0.8);
      self.wake();
    };
    var onUp = function (event) {
      var down = self.down;
      self.down = null;
      if (!down || !self.playing()) return;
      var held = Math.min(1, (performance.now() - down.at) / 1200), p = self.local(event.clientX, event.clientY);
      if (Math.hypot(p[0] - down.x, p[1] - down.y) / EMBER_SCALE > 10) return;
      // A tap rings once; a held press lets its charge go as a larger ring.
      if (down.type === 'touch') self.ring(p[0], p[1], 1 + held);
      else if (held > 0.3) self.ring(p[0], p[1], 0.8 + 1.4 * held);
      self.wake();
    };
    var onCancel = function () { self.down = null; };
    scope.addEventListener('pointermove', onMove, { passive: true });
    scope.addEventListener('pointerdown', onDown, { passive: true });
    scope.addEventListener('pointerup', onUp, { passive: true });
    scope.addEventListener('pointerleave', onLeave);
    scope.addEventListener('pointercancel', onCancel);
    state.cleanups.push(function () {
      scope.removeEventListener('pointermove', onMove); scope.removeEventListener('pointerdown', onDown); scope.removeEventListener('pointerup', onUp);
      scope.removeEventListener('pointerleave', onLeave); scope.removeEventListener('pointercancel', onCancel);
    });
  };
  /** A ring from a point (canvas pixels); the orbs it will pass get a kick to their radii. */
  Ember.prototype.ring = function (x, y, strength) {
    if (this.rings.length >= EMBER_RINGS) this.rings.shift();
    this.rings.push({ x: x, y: y, age: 0, strength: Math.min(2.2, strength) });
    var s = Math.min(this.W, this.H);
    this.orbs.forEach(function (o) { var d = Math.hypot(o.pos[0] - x, o.pos[1] - y) / s; o.kick += 0.35 * strength * Math.exp(-d * d * 2); });
    this.lastInput = performance.now();
  };
  Ember.prototype.step = function (dt) {
    var self = this, s = Math.min(this.W, this.H), t = this.time;
    if (this.pointer) {
      var k = 1 - Math.exp(-dt * 14);
      this.light = [this.light[0] + (this.pointer[0] - this.light[0]) * k, this.light[1] + (this.pointer[1] - this.light[1]) * k];
    }
    this.lightK += ((this.pointer ? 1 : 0) - this.lightK) * (1 - Math.exp(-dt * 5));
    if (this.lightK < 0.003) this.lightK = 0;
    this.speed *= Math.exp(-dt * 2.6);
    var charging = this.down && this.down.type !== 'touch';
    this.charge += ((charging ? Math.min(1, (performance.now() - this.down.at) / 1200) : 0) - this.charge) * (1 - Math.exp(-dt * 6));
    this.orbs.forEach(function (o) {
      var spec = o.spec, drift = spec.drift * s;
      var tx = spec.at[0] * self.W + Math.sin(t * o.freq[0] * 6.283 + o.phase) * drift;
      var ty = spec.at[1] * self.H + Math.cos(t * o.freq[1] * 6.283 + o.phase * 1.3) * drift;
      // Leaning towards the pointer: strongest for the orbs it is near.
      var near = 0;
      if (self.lightK > 0) {
        var dx = self.light[0] - tx, dy = self.light[1] - ty, d = Math.hypot(dx, dy) / s;
        near = Math.exp(-d * d * 1.6) * self.lightK;
        tx += dx * 0.22 * near;
        ty += dy * 0.22 * near;
      }
      // A spring with a little overshoot: the orb follows, then settles.
      var damp = Math.exp(-dt * 7);
      o.vel[0] = (o.vel[0] + (tx - o.pos[0]) * 26 * dt) * damp;
      o.vel[1] = (o.vel[1] + (ty - o.pos[1]) * 26 * dt) * damp;
      o.pos[0] += o.vel[0] * dt;
      o.pos[1] += o.vel[1] * dt;
      var breath = 1 + 0.12 * Math.sin(t * o.freq[2] * 6.283 + o.phase * 2.1);
      var target = spec.radius * s * breath * (1 + 0.32 * near + 0.5 * self.charge * near) * (1 + o.kick);
      o.rVel = (o.rVel + (target - o.r) * 40 * dt) * Math.exp(-dt * 8);
      o.r += o.rVel * dt;
      o.kick *= Math.exp(-dt * 2.2);
    });
    this.rings.forEach(function (r) { r.age += dt; });
    this.rings = this.rings.filter(function (r) { return r.age < EMBER_RING_LIFE; });
  };
  Ember.prototype.render = function () {
    var gl = this.gl;
    if (!gl) return;
    var u = this.u, s = Math.min(this.W, this.H), orbs = this.orbBuffer, tones = this.toneBuffer, rings = this.ringBuffer, n = 0, self = this;
    orbs.fill(0); tones.fill(0); rings.fill(0);
    this.orbs.forEach(function (o) {
      orbs.set([o.pos[0], o.pos[1], Math.max(1, o.r), o.spec.weight], n * 4);
      tones.set(self.tones[o.spec.tone], n * 3);
      n++;
    });
    // The pointer's light, last: an amber orb whose radius is the speed and the charge.
    if (this.lightK > 0) {
      orbs.set([this.light[0], this.light[1], s * (0.13 + 0.34 * this.speed + 0.3 * this.charge), this.lightK * (0.55 + 0.35 * this.speed + 0.3 * this.charge)], n * 4);
      tones.set(this.tones[2], n * 3);
      n++;
    }
    this.rings.forEach(function (r, i) {
      var life = r.age / EMBER_RING_LIFE;
      rings.set([r.x, r.y, s * (0.05 + 1.15 * (1 - Math.pow(1 - life, 2.2))) * (0.7 + 0.3 * r.strength), 0.55 * r.strength * Math.pow(1 - life, 1.6)], i * 4);
    });
    gl.viewport(0, 0, this.canvas.width, this.canvas.height);
    gl.uniform2f(u.uRes, this.W, this.H);
    gl.uniform1f(u.uTime, this.time);
    gl.uniform1f(u.uStrength, this.strength);
    gl.uniform1f(u.uWarp, s * 0.16);
    gl.uniform4fv(u['uOrb[0]'], orbs);
    gl.uniform3fv(u['uTone[0]'], tones);
    gl.uniform1f(u.uOrbN, n);
    gl.uniform4fv(u['uRing[0]'], rings);
    gl.uniform1f(u.uRingN, this.rings.length);
    gl.uniform3f(u.uRingTone, this.tones[2][0], this.tones[2][1], this.tones[2][2]);
    gl.clearColor(0, 0, 0, 0);
    gl.clear(gl.COLOR_BUFFER_BIT);
    gl.drawArrays(gl.TRIANGLES, 0, 3);
  };
  Ember.prototype.tick = function (dt, now) {
    if (!this.gl || !this.playing() || !this.onScreen) return false;
    // 60 frames a second while someone plays with it or a ring travels, 30 at rest.
    var busy = now - this.lastInput < 2500 || this.rings.length > 0 || this.lightK > 0;
    this.acc += dt;
    if (this.acc < 1000 / (busy ? 60 : 30) - 4) return true;
    var s = Math.min(100, this.acc) / 1000;
    this.acc = 0;
    this.time += s;
    if (this.time > 900) this.time -= 800;
    this.step(s);
    this.render();
    return true;
  };

  /* ── Lifecycle ──────────────────────────────────────────────── */
  function init() {
    if (state.active) return;
    state.active = true;
    state.reduced = mq('(prefers-reduced-motion: reduce)');
    state.coarse = !mq('(pointer: fine)');
    root.setAttribute('data-nc-live-runtime', state.reduced ? 'reduced' : 'full');
    var startedAt = (win.performance && performance.now) ? performance.now() : 0;
    watchTheme();
    doc.addEventListener('visibilitychange', onVisibility);
    state.cleanups.push(function () { doc.removeEventListener('visibilitychange', onVisibility); });

    ambient.paused = readAmbient();
    ambient.live = 0;
    ambient.listeners = [];
    // First: a glyph field reads the markup it reveals before any scene adds to it.
    all('[data-nc-live="glyphs"]').forEach(function (host) { state.scenes.push(new Glyphs(host)); });
    // Then the marquees copy their items, so the copies carry hooks the scenes below pick up.
    all('[data-nc-live="marquee"]').forEach(function (host) { state.scenes.push(new Marquee(host)); });
    all('[data-nc-live="ember"]').forEach(function (host) { state.scenes.push(new Ember(host)); });
    all('[data-nc-live="graph"]').forEach(function (host) { host.__ncGraph = new Graph(host); state.scenes.push(host.__ncGraph); });
    all('[data-nc-live-dock]').forEach(function (el) {
      var d = new Dock(el);
      var inner = el.__ncGraph ? el : el.querySelector('[data-nc-live="graph"]');
      if (inner && inner.__ncGraph) d.graph = inner.__ncGraph;
      state.scenes.push(d);
    });
    // Fonts and late images move the layout after the runtime measured it.
    var onSettle = function () { refresh(); };
    win.addEventListener('load', onSettle);
    if (doc.fonts && doc.fonts.ready) doc.fonts.ready.then(onSettle);
    var resizeTimer = null;
    var onResize = function () { win.clearTimeout(resizeTimer); resizeTimer = win.setTimeout(refresh, 120); };
    win.addEventListener('resize', onResize);
    state.cleanups.push(function () { win.removeEventListener('load', onSettle); win.removeEventListener('resize', onResize); win.clearTimeout(resizeTimer); state.scenes = []; });
    initFocusButtons();
    all('[data-nc-live="boot"]').forEach(function (host) { state.scenes.push(new Boot(host)); });
    all('[data-nc-live="layers"]').forEach(function (host) { state.scenes.push(new Layers(host)); });
    all('[data-nc-live="typeset"]').forEach(function (host) { state.scenes.push(new Typeset(host)); });
    all('[data-nc-live="checks"]').forEach(function (host) { new Checks(host); });
    all('[data-nc-live="stages"]').forEach(function (host) { new Stages(host); });
    all('[data-nc-live="summary"]').forEach(function (host) { new Summary(host); });
    all('[data-nc-live="stagger"]').forEach(function (host) { new Stagger(host); });
    all('[data-nc-live="tilt"]').forEach(function (el) { new Tilt(el); });
    all('[data-nc-live="spotlight"]').forEach(function (host) { new Spotlight(host); });
    all('[data-nc-live="code"]').forEach(function (host) { new Code(host); });
    all('[data-nc-live="hscroll"]').forEach(function (host) { state.scenes.push(new HScroll(host)); });
    all('[data-nc-live-scramble]').forEach(function (el) { new Scramble(el); });
    all('[data-nc-live-odometer]').forEach(function (el) { new Odometer(el); });
    all('[data-nc-live-magnetic]').forEach(function (el) { new Magnetic(el); });
    initOutlines();
    state.inspect = new Inspect();
    initCounts(startedAt);
    initPauseButtons();
  }
  function refresh() {
    if (!state.active) return;
    state.scenes.forEach(function (scene) {
      if (scene instanceof Graph) { scene.layout(); scene.draw(); if (scene.focus) { var f = scene.focus; scene.focus = ''; scene.setFocus(f); } }
      else if (scene instanceof Dock && scene.target && !state.reduced) { scene.measure(); scene.p = -1; want(scene); }
      else if (scene instanceof Boot) scene.replace();
      else if (scene instanceof Layers) scene.replace();
      else if (scene instanceof Typeset && scene.tokens) scene.refresh();
      else if (scene instanceof Glyphs) scene.refresh();
      else if (scene instanceof Marquee && scene.period !== undefined) { scene.layout(); scene.wake(); }
      else if (scene instanceof HScroll && scene.media) scene.layout();
    });
  }
  function destroy() {
    if (!state.active) return;
    state.active = false;
    if (state.frame !== null) { win.cancelAnimationFrame(state.frame); state.frame = null; }
    wanted = [];
    state.cleanups.forEach(function (fn) { fn(); });
    state.cleanups = [];
    state.created.forEach(function (el) { if (el.parentNode) el.parentNode.removeChild(el); });
    state.created = [];
    all('[data-nc-live-node]').forEach(function (el) { el.__ncGraph = null; });
    root.removeAttribute('data-nc-live-runtime');
  }

  win.__ncLive = {
    version: '1.0.0',
    init: init,
    destroy: destroy,
    inspect: function (on, mode) { if (state.inspect) state.inspect.set(on !== false, mode); },
    get reduced() { return state.reduced; }
  };

  win.addEventListener('pagehide', destroy);
  win.addEventListener('pageshow', function (event) { if (event.persisted) init(); });
  if (win.matchMedia) {
    var media = win.matchMedia('(prefers-reduced-motion: reduce)');
    var onChange = function () { destroy(); init(); };
    if (media.addEventListener) media.addEventListener('change', onChange); else if (media.addListener) media.addListener(onChange);
  }

  init();
})();
