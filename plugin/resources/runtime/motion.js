/*
 * NCanvas — motion runtime.
 *
 * Scroll choreography for published pages, driven entirely by `data-nc-motion*`
 * hooks an author places on elements. The browser's Web Animations API plays
 * them, the scroll triggers below decide when, and Lenis (vendored, loaded just
 * before this file) smooths the scrolling. All of it is shared by every Section
 * on the page.
 *
 *   data-nc-motion[="smooth|native"] [data-nc-motion-lerp]  host: enables Lenis smooth scrolling
 *
 *   data-nc-motion-in="fade|rise|rise-lg|drop|left|right|scale|scale-up|blur|clip|clip-up|clip-left|wipe|grow|words|chars|lines|draw|none"
 *       animate into place when the element enters the viewport (once)
 *       data-nc-motion-delay="0.2" -dur="0.9" -ease="power3.out" -start="top 88%"
 *       data-nc-motion-stagger="0.08"   apply the effect to the element's children, staggered
 *
 *   data-nc-motion-timeline [-start -end -scrub -stages]
 *       a scroll-scrubbed timeline over the element's scroll range; it exposes
 *       --nc-progress (0..1), data-nc-motion-progress and, with -stages="N",
 *       data-nc-motion-stage="1..N" for CSS-driven visuals
 *       children with data-nc-motion-at="0.25" [-span -in -out -out-at -out-span -stagger]
 *       enter (and optionally leave) at that fraction of the timeline
 *
 *   data-nc-motion-story with children data-nc-motion-step="key"
 *       sticky storytelling: as a step reaches the viewport centre the story
 *       carries data-nc-motion-active="key", data-nc-motion-reached="k1 k2 …"
 *       (every key so far) and every step a data-nc-motion-state="past|active|upcoming"
 *
 *   data-nc-motion-scrub="progress|fade-out|rise-out|scale-out|<in effect>"   scrubbed over the element's own range
 *   data-nc-motion-parallax="0.2"                          controlled parallax (desktop, fine pointer only)
 *   data-nc-motion-loop="pulse|flow|orbit|drift"           ambient loop, paused while off screen
 *   data-nc-motion-mobile="off"                            skip this hook on small screens
 *
 * Reduced motion turns every animation off: elements stay in their final
 * state, and only the scroll *state* (progress, stage, active step) keeps
 * being reported so CSS-driven visuals still resolve.
 */
(function () {
  'use strict';
  if (window.__ncMotion) return;
  if (!Element.prototype.animate) return;
  var Lenis = window.Lenis;

  var doc = document, root = doc.documentElement, win = window;
  var CONTEXT = root.getAttribute('data-nc-runtime') || 'public';
  var IS_PUBLIC = CONTEXT === 'public';
  var SHAPES = 'path,line,polyline,polygon,circle,ellipse,rect';
  var EASE = 'power3.out';

  function mq(query) { return !!(win.matchMedia && win.matchMedia(query).matches); }
  function all(selector, scope) { return Array.prototype.slice.call((scope || doc).querySelectorAll(selector)); }
  function attr(el, name, fallback) { var v = el.getAttribute('data-nc-motion-' + name); return v === null || v === '' ? fallback : v; }
  function num(el, name, fallback) { var v = parseFloat(attr(el, name, '')); return isNaN(v) ? fallback : v; }
  function owner(el, selector) { var p = el.parentNode; return p && p.closest ? p.closest(selector) : null; }
  function children(el) { return Array.prototype.slice.call(el.children); }
  function extend(a, b) { for (var k in b) if (Object.prototype.hasOwnProperty.call(b, k)) a[k] = b[k]; return a; }

  var state = { active: false, reduced: false, mobile: false, moved: false, lenis: null, animations: [], triggers: [], held: [], bases: new WeakMap(), cleanups: [], splits: [] };

  /**
   * Scroll speed, in pixels per second.
   *
   * Measured from real wheel input on a long page: unhurried reading peaks
   * around 670, brisk scrolling around 2400, hunting for a section runs
   * 5000-8500, and a hard throw passes 15000. So HURRY sits just above
   * brisk — where a reveal starts to trail the scroll — and CATCH_UP where
   * the element is only passing through anyway.
   */
  var HURRY = 2000;
  var CATCH_UP = 6000;

  /* ── Easing ─────────────────────────────────────────────────── */
  // [in, out, in-out] as cubic-bezier control points.
  var CURVES = {
    power1: ['.11,0,.5,0', '.5,1,.89,1', '.45,0,.55,1'],
    power2: ['.32,0,.67,0', '.33,1,.68,1', '.65,0,.35,1'],
    power3: ['.5,0,.75,0', '.25,1,.5,1', '.76,0,.24,1'],
    power4: ['.64,0,.78,0', '.22,1,.36,1', '.83,0,.17,1'],
    sine: ['.12,0,.39,0', '.61,1,.88,1', '.37,0,.63,1'],
    expo: ['.7,0,.84,0', '.16,1,.3,1', '.87,0,.13,1'],
    circ: ['.55,0,1,.45', '0,.55,.45,1', '.85,0,.15,1'],
    back: ['.36,0,.66,-.56', '.34,1.56,.64,1', '.68,-.6,.32,1.6']
  };
  function easing(name) {
    if (name === 'none' || name === 'linear') return 'linear';
    var parts = String(name).replace(/\(.*$/, '').split('.');
    var curve = CURVES[parts[0]] || CURVES.power3;
    return 'cubic-bezier(' + curve[parts[1] === 'in' ? 0 : parts[1] === 'inOut' ? 2 : 1] + ')';
  }

  /* ── Effects ────────────────────────────────────────────────── */
  function fromState(effect) {
    switch (effect) {
      case 'fade': return { opacity: 0 };
      case 'rise': return { opacity: 0, y: '28px' };
      case 'rise-lg': return { opacity: 0, y: '72px' };
      case 'drop': return { opacity: 0, y: '-24px' };
      case 'left': return { opacity: 0, x: '-40px' };
      case 'right': return { opacity: 0, x: '40px' };
      case 'scale': return { opacity: 0, scale: '.9' };
      case 'scale-up': return { opacity: 0, scale: '1.08' };
      case 'blur': return { opacity: 0, filter: 'blur(14px)', y: '10px' };
      case 'clip': return { clipPath: 'inset(0 0 100% 0)' };
      case 'clip-up': return { clipPath: 'inset(100% 0 0 0)' };
      case 'clip-left': return { clipPath: 'inset(0 100% 0 0)' };
      case 'wipe': return { scale: '0,1', transformOrigin: 'left center' };
      case 'grow': return { scale: '1,0', transformOrigin: 'top center' };
      case 'mask': return { y: '112%' };
      case 'none': return {};
      default: return { opacity: 0 };
    }
  }
  function outState(effect) {
    switch (effect) {
      case 'fade-out': return { opacity: 0 };
      case 'rise-out': return { opacity: 0, y: '-48px' };
      case 'scale-out': return { opacity: 0, scale: '.94' };
      case 'blur-out': return { opacity: 0, filter: 'blur(10px)' };
      case 'dim-out': return { opacity: 0.28 };
      default: return fromState(effect.replace(/-out$/, ''));
    }
  }
  /** An element's own transform, kept while a hook moves the element. */
  function base(el) {
    if (!state.bases.has(el)) {
      var own = win.getComputedStyle(el).transform;
      state.bases.set(el, own && own !== 'none' ? ' ' + own : '');
    }
    return state.bases.get(el);
  }
  function transform(el, x, y, scale) { return 'translate(' + (x || '0px') + ',' + (y || '0px') + ')' + base(el) + ' scale(' + (scale || '1') + ')'; }
  function isShape(el) { return !!el.ownerSVGElement; }
  /** A state of an effect as CSS properties of one element. */
  function styles(el, effect) {
    var css = {};
    ['opacity', 'filter', 'clipPath', 'transformOrigin'].forEach(function (key) { if (effect[key] !== undefined) css[key] = effect[key]; });
    if (effect.x || effect.y || effect.scale) css.transform = transform(el, effect.x, effect.y, effect.scale);
    // Shapes in an SVG would otherwise turn and grow around the corner of the drawing.
    if (css.transform && isShape(el)) css.transformBox = 'fill-box';
    return css;
  }
  /**
   * The state an element has without its effect. What is not named here ends
   * at the element's own value; these have to be named, because a clip or a
   * scale of zero cannot be blended with "none".
   */
  function rest(css, el) {
    var end = {};
    if (css.transform) end.transform = transform(el);
    if (css.clipPath) end.clipPath = 'inset(0 0 0 0)';
    if (css.transformOrigin) end.transformOrigin = css.transformOrigin;
    if (css.transformBox) end.transformBox = css.transformBox;
    return end;
  }
  function pathDash(p, offset) { var l = Math.max(1, pathLength(p)); return { strokeDasharray: l + 'px', strokeDashoffset: (offset ? l : 0) + 'px' }; }
  /** The two ends of an effect on one element, for Element.animate(). */
  function enterFrames(el, effect) {
    if (effect === 'draw') return [pathDash(el, true), pathDash(el, false)];
    var from = styles(el, fromState(effect));
    return [from, rest(from, el)];
  }
  function leaveFrames(el, effect) {
    var to = styles(el, outState(effect));
    return [rest(to, el), to];
  }
  /** Times are in seconds. The animation is paused, so that a trigger or the scroll position drives it. */
  function animate(el, frames, timing) {
    var animation = el.animate(frames, {
      duration: Math.max(1, timing.duration * 1000), delay: (timing.delay || 0) * 1000, easing: easing(timing.ease),
      fill: timing.fill || 'both', iterations: timing.loop ? Infinity : 1, direction: timing.alternate ? 'alternate' : 'normal'
    });
    animation.pause();
    state.animations.push(animation);
    return animation;
  }
  function drop(animations) {
    animations.forEach(function (animation) { animation.cancel(); });
    state.animations = state.animations.filter(function (animation) { return animations.indexOf(animation) === -1; });
  }
  /**
   * Keep an element in a state until its animation starts. A paused animation
   * would do that as well, but costs a layer for every element that waits.
   */
  function hold(el, css) {
    var before = {};
    css = extend({ transition: 'none' }, css);
    for (var key in css) { before[key] = el.style[key]; el.style[key] = css[key]; }
    state.held.push({ el: el, before: before });
  }
  function release(targets) {
    // Last one first: an element held twice gets back what it had before the first.
    state.held = state.held.reverse().filter(function (item) {
      if (targets && targets.indexOf(item.el) === -1) return true;
      extend(item.el.style, item.before);
      return false;
    }).reverse();
  }
  /**
   * Has the reader already gone past this, or are they moving so fast that
   * a full-length reveal would finish behind them?
   *
   * A flick of the wheel, a thrown trackpad or a dragged scrollbar lands the
   * element on screen before its trigger fires. Starting a 0.9s reveal then
   * means the reader watches an empty box fill in — which reads as the page
   * still loading, not as choreography. So: play it when they arrive with
   * it, land it when they arrive ahead of it. Only after a real scroll,
   * because at load every element above the fold fires immediately and must
   * still animate.
   */
  function arrivedLate(el, speed) {
    if (!state.moved) return false;
    var rect = el.getBoundingClientRect();
    if (rect.bottom <= 0 || rect.top > win.innerHeight) return true;
    return rect.top < win.innerHeight * 0.45 || speed > CATCH_UP;
  }
  function mark(el, value) { el.setAttribute('data-nc-motion-state', value || 'in'); }
  function skip(el) {
    if (state.mobile && attr(el, 'mobile', '') === 'off') return true;
    var scope = owner(el, '[data-nc-motion-mobile="off"]');
    return !!(state.mobile && scope);
  }

  /* ── Split text (words / chars / lines) ─────────────────────── */
  function split(el, mode) {
    if (el.__ncSplit) return el.__ncSplit;
    var text = el.textContent.replace(/\s+/g, ' ').trim();
    if (!text) return [];
    el.__ncText = text;
    var sr = doc.createElement('span');
    sr.setAttribute('data-nc-motion-sr', '');
    sr.textContent = text;
    el.textContent = '';
    el.appendChild(sr);
    var units = [], masks = [];
    text.split(' ').forEach(function (word, i) {
      if (i > 0) el.appendChild(doc.createTextNode(' '));
      var mask = doc.createElement('span');
      mask.setAttribute('data-nc-motion-mask', '');
      mask.setAttribute('aria-hidden', 'true');
      if (mode === 'chars') {
        Array.prototype.forEach.call(word, function (ch) {
          var unit = doc.createElement('span');
          unit.setAttribute('data-nc-motion-unit', 'char');
          unit.textContent = ch;
          mask.appendChild(unit);
          units.push(unit);
        });
      } else {
        var unit = doc.createElement('span');
        unit.setAttribute('data-nc-motion-unit', 'word');
        unit.textContent = word;
        mask.appendChild(unit);
        units.push(unit);
      }
      masks.push(mask);
      el.appendChild(mask);
    });
    if (mode === 'lines') units = groupLines(el, masks, sr);
    el.__ncSplit = units;
    state.splits.push(el);
    return units;
  }
  function groupLines(el, masks, sr) {
    var lines = [], current = null, top = null;
    masks.forEach(function (mask) {
      var y = mask.offsetTop;
      if (top === null || Math.abs(y - top) > 2) { current = []; lines.push(current); top = y; }
      current.push(mask.textContent);
    });
    el.textContent = '';
    el.appendChild(sr);
    return lines.map(function (words) {
      var line = doc.createElement('span');
      line.setAttribute('data-nc-motion-line', '');
      line.setAttribute('aria-hidden', 'true');
      var unit = doc.createElement('span');
      unit.setAttribute('data-nc-motion-unit', 'line');
      unit.textContent = words.join(' ');
      line.appendChild(unit);
      el.appendChild(line);
      return unit;
    });
  }
  function restore(el) {
    if (!el.__ncText) return;
    el.textContent = el.__ncText;
    el.__ncSplit = null;
    el.__ncText = null;
  }

  /* ── SVG path drawing ───────────────────────────────────────── */
  function drawTargets(el) {
    var shapes = el.matches && el.matches(SHAPES) ? [el] : all(SHAPES, el);
    return shapes.filter(function (p) { return !p.hasAttribute('data-nc-motion-flow') && !p.hasAttribute('data-nc-motion-static'); });
  }
  function pathLength(p) {
    // A declared pathLength normalises the dash space, which is what keeps a
    // drawn path exact inside a non-uniformly scaled or non-scaling-stroke SVG.
    var declared = parseFloat(p.getAttribute('pathLength') || p.getAttribute('pathlength') || '');
    if (!isNaN(declared) && declared > 0) return declared;
    try { if (p.getTotalLength) return p.getTotalLength(); } catch (e) { /* not rendered yet */ }
    return 1000;
  }

  /* ── Resolve an element's animation targets and effect ──────── */
  function resolve(el) {
    var effect = attr(el, 'in', 'fade'), targets, splitMode = null;
    if (effect === 'words' || effect === 'chars' || effect === 'lines') { splitMode = effect; effect = 'mask'; targets = split(el, splitMode); }
    else if (effect === 'draw') targets = drawTargets(el);
    else if (el.hasAttribute('data-nc-motion-stagger')) targets = children(el);
    else targets = [el];
    return { effect: effect, targets: targets, split: splitMode };
  }

  /* ── Scroll triggers ────────────────────────────────────────── */
  function scrollY() { return state.lenis ? state.lenis.scroll : win.pageYOffset; }
  function maxScroll() { return Math.max(0, root.scrollHeight - win.innerHeight); }
  /** Top and height in the document, without transforms: those are what the triggers themselves change. */
  function box(el) {
    if (el.offsetTop === undefined) {
      var rect = el.getBoundingClientRect();
      return { top: rect.top + win.pageYOffset, height: rect.height };
    }
    var top = 0;
    for (var node = el; node; node = node.offsetParent) top += node.offsetTop + (node === el ? 0 : node.clientTop);
    return { top: top, height: el.offsetHeight };
  }
  /** `top`, `center`, `bottom`, `40%` or `120px`, each with an optional `+=20` or `-=20`, as pixels of a size. */
  function edge(value, size) {
    var parts = /^(.*?)(?:([+-])=(-?[\d.]+)(%|px)?)?$/.exec(value), name = parts[1];
    var pixels = name === 'top' || name === '' ? 0 : name === 'center' ? size / 2 : name === 'bottom' ? size : parseFloat(name) * (/%$/.test(name) ? size / 100 : 1);
    var extra = parts[2] ? parseFloat(parts[3]) * (parts[4] === '%' ? size / 100 : 1) * (parts[2] === '-' ? -1 : 1) : 0;
    return (pixels || 0) + extra;
  }
  /** The scroll position at which `"<edge of the element> <edge of the viewport>"` meet. */
  function position(value, el, start) {
    var text = String(value).trim();
    if (/^[\d.]+$/.test(text)) return parseFloat(text);
    if (start !== undefined && /^\+=/.test(text)) return start + edge(text, win.innerHeight);
    var parts = text.split(/\s+/), rect = box(el);
    return rect.top + edge(parts[0], rect.height) - edge(parts[1] || (start === undefined ? 'top' : 'bottom'), win.innerHeight);
  }
  /**
   * `enter(speed)` when the scroll position gets into or over the range,
   * `leave()` when it gets out of it, `update(progress)` whenever it moves.
   */
  function trigger(options) { options.at = -1; options.active = false; state.triggers.push(options); return options; }
  function measure(t) {
    // A start below the last scroll position would never be reached.
    t.from = t.once ? Math.min(position(t.start, t.el), maxScroll()) : position(t.start, t.el);
    t.to = t.end ? Math.max(t.from + 1, position(t.end, t.el, t.from)) : Infinity;
  }
  function apply(t, y, speed) {
    var at = y < t.from ? 0 : y > t.to ? 2 : 1, was = t.at;
    t.at = at;
    if (was !== at) {
      var back = was === 2;
      t.active = at === 1;
      if (t.enter && was !== 1 && (back || at > 0)) t.enter(speed);
      if (t.leave && !t.active) t.leave();
      if (t.once && at > 0) state.triggers.splice(state.triggers.indexOf(t), 1);
    }
    if (t.update) t.update(Math.max(0, Math.min(1, (y - t.from) / (t.to - t.from))));
  }
  var samples = [];
  function speedAt(y) {
    var now = performance.now();
    samples = samples.filter(function (s) { return now - s.time < 120; });
    samples.push({ time: now, y: y });
    return samples.length < 2 ? 0 : Math.abs(y - samples[0].y) / Math.max(50, now - samples[0].time) * 1000;
  }
  var lastY = 0;
  function updateTriggers() {
    var y = scrollY(), speed = speedAt(y), list = state.triggers.slice();
    // On the way up the last one comes first, so the topmost of several has the last word.
    if (y < lastY) list.reverse();
    lastY = y;
    list.forEach(function (t) { apply(t, y, speed); });
  }

  /* ── Enter animations ───────────────────────────────────────── */
  function initEnter() {
    all('[data-nc-motion-in]').forEach(function (el) {
      if (el.hasAttribute('data-nc-motion-at') && owner(el, '[data-nc-motion-timeline]')) return;
      if (state.reduced || skip(el)) { mark(el); return; }
      var r = resolve(el);
      if (!r.targets.length || r.effect === 'none') { mark(el); return; }
      var dur = num(el, 'dur', r.effect === 'draw' ? 1.4 : 0.9);
      var delay = num(el, 'delay', 0);
      var stagger = num(el, 'stagger', r.split === 'chars' ? 0.018 : r.split ? 0.07 : 0);
      var ease = attr(el, 'ease', r.effect === 'draw' ? 'power2.inOut' : EASE);
      // Before the first one is moved: an element's own transform is read from it.
      var frames = r.targets.map(function (target) { return enterFrames(target, r.effect); });
      r.targets.forEach(function (target, i) { hold(target, frames[i][0]); });
      var done = function () { mark(el); if (r.split) restore(el); };
      trigger({
        el: el, start: attr(el, 'start', 'top 88%'), once: true,
        enter: function (speed) {
          if (arrivedLate(el, speed)) { release(r.targets); done(); return; }
          var animations = r.targets.map(function (target, i) {
            var animation = animate(target, frames[i], { duration: dur, delay: delay + i * stagger, ease: ease });
            // Still on their way to it, but quickly: shorten the reveal in
            // proportion rather than let it trail behind the scroll.
            if (speed > HURRY) animation.playbackRate = Math.min(3, 1 + (speed - HURRY) / 2500);
            animation.play();
            return animation;
          });
          release(r.targets);
          animations[animations.length - 1].onfinish = function () { drop(animations); done(); };
        }
      });
    });
  }

  /* ── Scroll-scrubbed timelines ──────────────────────────────── */
  function progress(container, value, stages) {
    var p = Math.max(0, Math.min(1, value));
    container.style.setProperty('--nc-progress', p.toFixed(3));
    container.setAttribute('data-nc-motion-progress', p.toFixed(2));
    if (stages > 0) container.setAttribute('data-nc-motion-stage', String(Math.min(stages, Math.floor(p * stages) + 1)));
  }
  /** Let `render(progress)` follow the scroll position: at once, or `seconds` behind it. */
  function scrubber(el, render) {
    var seconds = parseFloat(attr(el, 'scrub', '')) || 0;
    if (!seconds) return render;
    var target = 0, current = null, frame = 0, last = 0;
    var step = function (now) {
      current += (target - current) * (1 - Math.exp(-4 * Math.min(0.1, (now - last) / 1000) / seconds));
      last = now;
      if (Math.abs(target - current) < 0.0005) current = target;
      frame = current === target ? 0 : win.requestAnimationFrame(step);
      render(current);
    };
    state.cleanups.push(function () { win.cancelAnimationFrame(frame); });
    return function (value) {
      target = value;
      if (current === null) { current = value; render(value); }
      else if (!frame && current !== target) { last = performance.now(); frame = win.requestAnimationFrame(step); }
    };
  }
  function seek(animations, seconds) { animations.forEach(function (animation) { animation.currentTime = seconds * 1000; }); }
  function initTimelines() {
    all('[data-nc-motion-timeline]').forEach(function (container) {
      var items = all('[data-nc-motion-at]', container).filter(function (el) { return owner(el, '[data-nc-motion-timeline]') === container; });
      var stages = num(container, 'stages', 0);
      var timeline = { length: 1, animations: [], marks: [] };
      if (!state.reduced && !skip(container)) items.forEach(function (el) { addTimelineItem(timeline, el); });
      else items.forEach(function (el) { mark(el); });
      var render = scrubber(container, function (value) {
        var time = value * timeline.length;
        seek(timeline.animations, time);
        timeline.marks.forEach(function (m) { mark(m.el, time > m.from && time < m.to ? 'in' : 'out'); });
      });
      trigger({
        el: container, start: attr(container, 'start', 'top 75%'), end: attr(container, 'end', 'bottom 25%'),
        update: function (value) { render(value); progress(container, value, stages); }
      });
      progress(container, 0, stages);
    });
  }
  /** Positions and spans are fractions of the timeline; one that goes beyond its end makes it longer. */
  function addTimelineItem(timeline, el) {
    var r = resolve(el);
    if (!r.targets.length) return;
    var at = num(el, 'at', 0), span = num(el, 'span', 0.18), stagger = num(el, 'stagger', r.split === 'chars' ? 0.01 : r.split ? 0.03 : 0);
    var out = attr(el, 'out', null), outAt = num(el, 'out-at', 1), outSpan = num(el, 'out-span', 0.12);
    var add = function (from, duration, ease, frames, fill) {
      r.targets.forEach(function (target, i) {
        var delay = from + i * stagger;
        timeline.animations.push(animate(target, frames(target), { duration: duration, delay: delay, ease: ease, fill: fill }));
        timeline.length = Math.max(timeline.length, delay + duration);
      });
    };
    r.targets.forEach(base);
    if (r.effect !== 'none') add(at, span, r.effect === 'draw' ? 'none' : attr(el, 'ease', 'power2.out'), function (target) { return enterFrames(target, r.effect); });
    // Without a fill to the front, the way in stays visible until the way out begins.
    if (out) add(outAt, outSpan, 'power2.in', function (target) { return leaveFrames(target, out); }, 'forwards');
    timeline.marks.push({ el: el, from: at, to: out ? outAt + outSpan : Infinity });
  }

  /* ── Sticky stories ─────────────────────────────────────────── */
  function initStories() {
    all('[data-nc-motion-story]').forEach(function (story) {
      var steps = all('[data-nc-motion-step]', story).filter(function (s) { return owner(s, '[data-nc-motion-story]') === story; });
      if (!steps.length) return;
      var current = -1;
      var keys = steps.map(function (s, i) { return s.getAttribute('data-nc-motion-step') || String(i + 1); });
      var activate = function (index) {
        if (index === current) return;
        current = index;
        story.setAttribute('data-nc-motion-active', keys[index]);
        // Every key reached so far, so a visual can keep what earlier steps
        // built with `data-[nc-motion-reached~=key]` utilities.
        story.setAttribute('data-nc-motion-reached', keys.slice(0, index + 1).join(' '));
        story.style.setProperty('--nc-active', String(index));
        steps.forEach(function (s, i) { s.setAttribute('data-nc-motion-state', i < index ? 'past' : i > index ? 'upcoming' : 'active'); });
      };
      steps.forEach(function (step, i) {
        trigger({
          el: step,
          start: attr(step, 'start', attr(story, 'start', 'top 62%')),
          end: attr(step, 'end', attr(story, 'end', 'bottom 38%')),
          enter: function () { activate(i); }
        });
      });
      activate(0);
    });
  }

  /* ── Scrubbed single elements, parallax, loops ──────────────── */
  function initScrub() {
    // On a timeline the hook says how far it trails the scroll.
    all('[data-nc-motion-scrub]:not([data-nc-motion-timeline])').forEach(function (el) {
      var kind = attr(el, 'scrub', 'progress');
      var start = attr(el, 'start', 'top bottom'), end = attr(el, 'end', 'bottom top');
      if (kind === 'progress') {
        trigger({ el: el, start: start, end: end, update: function (value) { progress(el, value, num(el, 'stages', 0)); } });
        progress(el, 0, num(el, 'stages', 0));
        return;
      }
      if (state.reduced || skip(el)) return;
      var targets = el.hasAttribute('data-nc-motion-stagger') ? children(el) : [el];
      var out = /-out$/.test(kind), stagger = num(el, 'stagger', 0), length = 0.5 + stagger * (targets.length - 1);
      var animations = targets.map(function (target, i) {
        return animate(target, out ? leaveFrames(target, kind) : enterFrames(target, kind), { duration: 0.5, delay: i * stagger, ease: 'none' });
      });
      trigger({ el: el, start: out ? attr(el, 'start', 'top top') : start, end: end, update: function (value) { seek(animations, value * length); } });
    });
  }
  function initParallax() {
    if (state.reduced || state.mobile) return;
    all('[data-nc-motion-parallax]').forEach(function (el) {
      if (skip(el)) return;
      var distance = num(el, 'parallax', 0.2) * 220;
      var animation = animate(el, [{ transform: transform(el, '', -distance + 'px') }, { transform: transform(el, '', distance + 'px') }], { duration: 1, ease: 'none' });
      trigger({ el: owner(el, '[data-nc-motion-trigger]') || el.parentElement || el, start: 'top bottom', end: 'bottom top', update: function (value) { seek([animation], value); } });
    });
  }
  function initLoops() {
    if (state.reduced) return;
    all('[data-nc-motion-loop]').forEach(function (el) {
      if (skip(el)) return;
      var kind = attr(el, 'loop', 'pulse'), animations;
      if (kind === 'flow') {
        var paths = all('[data-nc-motion-flow]', el);
        if (!paths.length) paths = all(SHAPES, el);
        if (!paths.length) return;
        var dash = attr(el, 'dash', '3 9');
        animations = paths.map(function (path) {
          return animate(path, [{ strokeDasharray: dash, strokeDashoffset: '0px' }, { strokeDasharray: dash, strokeDashoffset: -num(el, 'distance', 12) + 'px' }], { duration: num(el, 'dur', 1.2), ease: 'none', loop: true });
        });
      } else if (kind === 'orbit') {
        var turn = function (angle) { return extend({ transform: transform(el) + ' rotate(' + angle + 'deg)', transformOrigin: '50% 50%' }, isShape(el) ? { transformBox: 'fill-box' } : {}); };
        animations = [animate(el, [turn(0), turn(360)], { duration: num(el, 'dur', 48), ease: 'none', loop: true })];
      } else if (kind === 'drift') {
        animations = [animate(el, [{ transform: transform(el) }, { transform: transform(el, '', num(el, 'distance', 10) + 'px') }], { duration: num(el, 'dur', 3.2), ease: 'sine.inOut', loop: true, alternate: true })];
      } else {
        animations = [animate(el, [{ opacity: num(el, 'min', 0.35) }, { opacity: 1 }], { duration: num(el, 'dur', 2.4), ease: 'sine.inOut', loop: true, alternate: true })];
      }
      var visible = trigger({ el: el, start: 'top bottom', end: 'bottom top', enter: play, leave: play });
      function play() { animations.forEach(function (animation) { if (visible.active && !doc.hidden) animation.play(); else animation.pause(); }); }
      doc.addEventListener('visibilitychange', play);
      state.cleanups.push(function () { doc.removeEventListener('visibilitychange', play); });
    });
  }

  /* ── Smooth scrolling (one Lenis instance) and anchors ──────── */
  function initLenis() {
    var host = doc.querySelector('[data-nc-motion]');
    if (!host || !Lenis || state.reduced) return;
    var mode = host.getAttribute('data-nc-motion') || 'smooth';
    if (mode === 'native' || mode === 'off') return;
    var lenis = new Lenis({ lerp: num(host, 'lerp', 0.1), wheelMultiplier: 1, smoothWheel: true, syncTouch: false, autoRaf: false, anchors: false });
    lenis.on('scroll', updateTriggers);
    var tick = function (time) { lenis.raf(time); frame = win.requestAnimationFrame(tick); };
    var frame = win.requestAnimationFrame(tick);
    state.lenis = lenis;
    state.cleanups.push(function () { win.cancelAnimationFrame(frame); lenis.destroy(); state.lenis = null; });
  }
  function offsetFor(el) {
    var margin = parseFloat(win.getComputedStyle(el).scrollMarginTop) || 0;
    return Math.max(0, Math.min(maxScroll(), el.getBoundingClientRect().top + win.pageYOffset - margin));
  }
  function scrollTo(target, options) {
    options = options || {};
    var el = typeof target === 'string' ? doc.getElementById(target.replace(/^#/, '')) : (target && target.nodeType === 1 ? target : null);
    var y = typeof target === 'number' ? target : el ? offsetFor(el) : 0;
    if (state.lenis && !options.immediate) {
      state.lenis.scrollTo(y, { duration: options.duration || 1.2, easing: function (t) { return t === 1 ? 1 : 1 - Math.pow(2, -10 * t); }, force: true, lock: false });
    } else {
      if (state.lenis) state.lenis.scrollTo(y, { immediate: true, force: true });
      win.scrollTo(0, y);
    }
  }
  function initAnchors() {
    if (!state.lenis) return;
    var onClick = function (event) {
      if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
      var link = event.target.closest ? event.target.closest('a[href]') : null;
      if (!link) return;
      var url;
      try { url = new URL(link.getAttribute('href'), doc.baseURI); } catch (e) { return; }
      var base;
      try { base = new URL(doc.baseURI); } catch (e) { base = new URL(win.location.href); }
      if (!url.hash || url.origin !== base.origin || url.pathname !== base.pathname || url.search !== base.search) return;
      var el = doc.getElementById(decodeURIComponent(url.hash.slice(1)));
      if (!el) return;
      event.preventDefault();
      if (IS_PUBLIC && win.history && win.history.pushState) {
        try { win.history.pushState(null, '', url.hash); } catch (e) { /* not addressable here */ }
      }
      scrollTo(el);
    };
    var onHash = function () {
      var el = win.location.hash ? doc.getElementById(decodeURIComponent(win.location.hash.slice(1))) : null;
      if (el) scrollTo(el, { immediate: true });
    };
    doc.addEventListener('click', onClick);
    win.addEventListener('hashchange', onHash);
    state.cleanups.push(function () { doc.removeEventListener('click', onClick); win.removeEventListener('hashchange', onHash); });
  }

  /* ── Lifecycle ──────────────────────────────────────────────── */
  var refreshTimer = null;
  function refresh() { if (state.active) { state.triggers.forEach(measure); updateTriggers(); } }
  function scheduleRefresh() { win.clearTimeout(refreshTimer); refreshTimer = win.setTimeout(refresh, 120); }

  function init() {
    if (state.active) return;
    state.active = true;
    state.reduced = mq('(prefers-reduced-motion: reduce)');
    state.mobile = mq('(max-width: 767px)') || !mq('(pointer: fine)');
    root.setAttribute('data-nc-motion-runtime', state.reduced ? 'reduced' : 'full');
    state.moved = false;
    var onFirstScroll = function () { state.moved = true; };
    win.addEventListener('scroll', onFirstScroll, { once: true, passive: true });
    state.cleanups.push(function () { win.removeEventListener('scroll', onFirstScroll); });

    initLenis();
    initEnter();
    initTimelines();
    initStories();
    initScrub();
    initParallax();
    initLoops();
    initAnchors();
    refresh();
    win.addEventListener('scroll', updateTriggers, { passive: true });
    // On a phone the height changes whenever the address bar comes or goes.
    var width = win.innerWidth;
    var onResize = function () { if (win.innerWidth !== width || mq('(pointer: fine)')) { width = win.innerWidth; scheduleRefresh(); } };
    win.addEventListener('resize', onResize);
    state.cleanups.push(function () { win.removeEventListener('scroll', updateTriggers); win.removeEventListener('resize', onResize); });

    if (doc.fonts && doc.fonts.ready) doc.fonts.ready.then(scheduleRefresh);
    win.addEventListener('load', scheduleRefresh);
    all('img').forEach(function (img) { if (!img.complete) img.addEventListener('load', scheduleRefresh, { once: true }); });
    if ('ResizeObserver' in win) {
      var observer = new win.ResizeObserver(scheduleRefresh);
      observer.observe(doc.body);
      state.cleanups.push(function () { observer.disconnect(); });
    }
    state.cleanups.push(function () { win.removeEventListener('load', scheduleRefresh); });

    // A page opened at an anchor lands on it after the layout settled.
    if (win.location.hash && state.lenis) {
      win.setTimeout(function () {
        var el = doc.getElementById(decodeURIComponent(win.location.hash.slice(1)));
        if (el) scrollTo(el, { immediate: true });
      }, 60);
    }
  }

  function destroy() {
    if (!state.active) return;
    state.active = false;
    win.clearTimeout(refreshTimer);
    state.triggers = [];
    drop(state.animations);
    release();
    state.bases = new WeakMap();
    state.cleanups.forEach(function (fn) { fn(); });
    state.cleanups = [];
    state.splits.forEach(restore);
    state.splits = [];
    all('[data-nc-motion-state],[data-nc-motion-progress],[data-nc-motion-stage],[data-nc-motion-active]').forEach(function (el) {
      el.removeAttribute('data-nc-motion-state');
      el.removeAttribute('data-nc-motion-progress');
      el.removeAttribute('data-nc-motion-stage');
      el.removeAttribute('data-nc-motion-active');
      el.removeAttribute('data-nc-motion-reached');
      el.style.removeProperty('--nc-progress');
      el.style.removeProperty('--nc-active');
    });
    root.removeAttribute('data-nc-motion-runtime');
  }

  win.__ncMotion = {
    version: '2.0.0',
    get lenis() { return state.lenis; },
    get reduced() { return state.reduced; },
    handlesScroll: function () { return state.lenis !== null; },
    init: init,
    refresh: refresh,
    destroy: destroy,
    scrollTo: scrollTo
  };

  // Back/forward cache: tear down on the way out, rebuild on the way back in.
  win.addEventListener('pagehide', destroy);
  win.addEventListener('pageshow', function (event) { if (event.persisted) init(); });
  // A visitor toggling reduced motion mid-visit gets the other behaviour.
  if (win.matchMedia) {
    var media = win.matchMedia('(prefers-reduced-motion: reduce)');
    var onChange = function () { destroy(); init(); };
    if (media.addEventListener) media.addEventListener('change', onChange); else if (media.addListener) media.addListener(onChange);
  }

  init();
})();
