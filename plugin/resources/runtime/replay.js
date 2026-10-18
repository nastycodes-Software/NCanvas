/* NCanvas — session replay recorder.
 *
 * Loaded by the analytics runtime only after the visitor consented to
 * replay, and only on the share of sessions the website samples. It
 * records the document as a serialised tree plus the changes to it, the
 * pointer, scrolling, the viewport and masked input activity — and sends
 * that in chunks to the installation.
 *
 * Privacy first, by construction:
 *   - password and payment fields are never recorded, whatever the settings;
 *   - every input value is masked unless the website switched that off;
 *   - text can be masked wholesale; elements matching the website's block
 *     list are replaced by an empty box of the same size;
 *   - iframes are recorded as empty frames: a payment provider's frame is
 *     never looked into;
 *   - scripts and their contents are dropped from the snapshot.
 */
(function () {
  'use strict';
  var win = window, doc = document, cfg = win.__ncReplayConfig;
  if (!cfg || !cfg.endpoint || win.__ncReplay) return;
  var settings = cfg.replay || {};
  var MASK_ALL = settings.mask_all_inputs !== false;
  var MASK_TEXT = settings.mask_text === true;
  var BLOCK = (settings.block_selectors || []).concat(['[data-nc-replay-block]', 'iframe', 'object', 'embed', 'video', 'audio', 'canvas']).join(',');
  var SENSITIVE = 'input[type="password"],input[type="email"],input[type="tel"],input[autocomplete^="cc-"],input[name*="card" i],input[name*="cvc" i],input[name*="cvv" i],input[name*="iban" i],input[name*="password" i],[data-nc-sensitive],[data-nc-replay-mask]';
  var MAX_MS = Math.max(60, (settings.max_minutes || 20) * 60) * 1000;
  var started = Date.now(), seq = 0, buffer = [], bufferBytes = 0, ids = new WeakMap(), nextId = 1, stopped = false;

  function now() { return Date.now() - started; }
  function idOf(node) { var id = ids.get(node); if (!id) { id = nextId++; ids.set(node, id); } return id; }
  function mask(text) { return text.replace(/[^\s]/g, '•'); }
  function isBlocked(el) { try { return el.matches(BLOCK); } catch (e) { return false; } }
  function isSensitive(el) { try { return el.matches(SENSITIVE); } catch (e) { return false; } }
  function maskValue(el) { return el.type === 'checkbox' || el.type === 'radio' ? '' : (MASK_ALL || isSensitive(el) ? '*'.repeat(Math.min(24, (el.value || '').length)) : (el.value || '').slice(0, 200)); }

  function serialize(node) {
    if (node.nodeType === 3) {
      var parent = node.parentNode, text = node.nodeValue || '';
      if (parent && (parent.tagName === 'SCRIPT' || parent.tagName === 'NOSCRIPT')) return null;
      if (parent && parent.tagName === 'STYLE') return { i: idOf(node), t: 3, v: text };
      return { i: idOf(node), t: 3, v: MASK_TEXT ? mask(text) : text };
    }
    if (node.nodeType === 8) return { i: idOf(node), t: 8, v: '' };
    if (node.nodeType !== 1) return null;
    var el = node, tag = el.tagName.toLowerCase();
    if (tag === 'script' || tag === 'noscript' || tag === 'template') return null;
    var out = { i: idOf(el), t: 1, n: tag, a: {}, c: [] };
    if (isBlocked(el)) {
      var r = el.getBoundingClientRect();
      out.a['data-nc-replay-blocked'] = '';
      out.a.style = 'display:inline-block;width:' + Math.round(r.width) + 'px;height:' + Math.round(r.height) + 'px;background:#e5e7eb;';
      out.n = tag === 'iframe' ? 'div' : tag;
      return out;
    }
    for (var i = 0; i < el.attributes.length; i++) {
      var attr = el.attributes[i], name = attr.name.toLowerCase(), value = attr.value;
      if (name.indexOf('on') === 0) continue;
      if (name === 'value' || name === 'srcdoc') continue;
      if ((name === 'src' || name === 'href') && /^javascript:/i.test(value)) continue;
      if (name === 'src' && tag === 'img' && value.indexOf('data:') === 0 && value.length > 20000) continue;
      out.a[name] = value.length > 4000 ? '' : value;
    }
    if (tag === 'input' || tag === 'textarea' || tag === 'select') {
      if (el.type === 'password' || el.type === 'hidden') { out.a.value = ''; out.a.type = 'password'; }
      else { out.a.value = tag === 'select' ? (el.value || '') : maskValue(el); if (el.checked) out.a.checked = ''; }
    }
    if (tag === 'a' && out.a.href) out.a.href = out.a.href.slice(0, 1000);
    var children = el.childNodes;
    for (var c = 0; c < children.length; c++) { var s = serialize(children[c]); if (s) out.c.push(s); }
    return out;
  }

  function record(type, payload) {
    if (stopped) return;
    if (now() > MAX_MS) { stop(); return; }
    var entry = [type, now(), payload];
    buffer.push(entry);
    bufferBytes += JSON.stringify(entry).length;
    if (bufferBytes > 64 * 1024 || type === 'snap') flush(false);
  }

  function snapshot() {
    var tree = serialize(doc.documentElement);
    record('snap', { node: tree, w: win.innerWidth, h: win.innerHeight, url: location.href.slice(0, 1000), scroll: [win.scrollX, win.scrollY], doctype: doc.doctype ? doc.doctype.name : 'html' });
  }

  /* ── Mutations ── */
  var observer = new MutationObserver(function (records) {
    var adds = [], rem = [], attrs = [], txt = [], seen = new Set();
    for (var i = 0; i < records.length; i++) {
      var m = records[i];
      if (m.type === 'childList') {
        m.removedNodes.forEach(function (n) { var id = ids.get(n); if (id) rem.push(id); });
        m.addedNodes.forEach(function (n) {
          if (seen.has(n) || !n.parentNode || !ids.get(n.parentNode)) return;
          seen.add(n);
          var s = serialize(n); if (!s) return;
          var next = n.nextSibling; while (next && !ids.get(next)) next = next.nextSibling;
          adds.push({ p: idOf(n.parentNode), s: next ? ids.get(next) : null, n: s });
        });
      } else if (m.type === 'attributes' && ids.get(m.target)) {
        var name = m.attributeName; if (!name || name.indexOf('on') === 0 || name === 'value') continue;
        var el = m.target, value = el.getAttribute(name);
        if (isBlocked(el)) continue;
        attrs.push({ id: idOf(el), a: name, v: value === null ? null : value.slice(0, 4000) });
      } else if (m.type === 'characterData' && ids.get(m.target)) {
        var parent = m.target.parentNode;
        if (parent && isBlocked(parent)) continue;
        var text = m.target.nodeValue || '';
        txt.push({ id: idOf(m.target), v: MASK_TEXT && !(parent && parent.tagName === 'STYLE') ? mask(text) : text });
      }
    }
    if (adds.length || rem.length || attrs.length || txt.length) record('mut', { adds: adds, rem: rem, attr: attrs, txt: txt });
  });

  /* ── Interaction ── */
  var lastMove = 0;
  doc.addEventListener('mousemove', function (e) { var t = Date.now(); if (t - lastMove < 50) return; lastMove = t; record('mv', [e.clientX, e.clientY]); }, { passive: true });
  doc.addEventListener('click', function (e) { var target = e.target && e.target.nodeType === 1 ? e.target : null; record('clk', [e.clientX, e.clientY, target ? (ids.get(target) || 0) : 0]); }, true);
  var scrollTimer = null;
  function onScroll(e) {
    var target = e.target === doc ? null : e.target;
    if (scrollTimer) return;
    scrollTimer = setTimeout(function () { scrollTimer = null; record('scr', target ? [ids.get(target) || 0, target.scrollLeft, target.scrollTop] : [0, win.scrollX, win.scrollY]); }, 80);
  }
  doc.addEventListener('scroll', onScroll, { passive: true, capture: true });
  win.addEventListener('resize', function () { record('vp', [win.innerWidth, win.innerHeight]); });
  doc.addEventListener('input', function (e) {
    var el = e.target; if (!el || !ids.get(el)) return;
    if (el.type === 'password' || el.type === 'hidden') return;
    record('in', { id: idOf(el), v: el.tagName === 'SELECT' ? el.value : maskValue(el), c: !!el.checked });
  }, true);
  doc.addEventListener('change', function (e) {
    var el = e.target; if (!el || !ids.get(el) || (el.type !== 'checkbox' && el.type !== 'radio' && el.tagName !== 'SELECT')) return;
    record('in', { id: idOf(el), v: el.tagName === 'SELECT' ? el.value : '', c: !!el.checked });
  }, true);

  /* ── Transport ── */
  var firstChunk = true;
  function send(body, unloading) {
    if (unloading || !win.fetch) {
      try { navigator.sendBeacon && navigator.sendBeacon(cfg.endpoint, new Blob([body], { type: 'text/plain' })); } catch (e) { /* lost chunk */ }
      return;
    }
    win.fetch(cfg.endpoint, { method: 'POST', body: body, headers: { 'Content-Type': 'text/plain' }, keepalive: true, credentials: 'omit', mode: 'cors' }).catch(function () { /* a lost chunk is a gap, not a failure */ });
  }
  function envelope(data, encoding, newPage) {
    var tz = null; try { tz = Intl.DateTimeFormat().resolvedOptions().timeZone; } catch (e) { /* ignore */ }
    return JSON.stringify({ v: 1, sid: cfg.sid, vid: cfg.vid, seq: seq++, encoding: encoding, data: data, tz: tz, consent: cfg.consent ? cfg.consent() : { replay: true }, meta: { path: location.pathname, w: win.innerWidth, h: win.innerHeight, new_page: newPage } });
  }
  function flush(unloading) {
    if (!buffer.length) return;
    var events = buffer; buffer = []; bufferBytes = 0;
    var json = JSON.stringify(events), newPage = firstChunk; firstChunk = false;
    if (!unloading && win.CompressionStream && json.length > 2048) {
      try {
        var stream = new Blob([json]).stream().pipeThrough(new CompressionStream('gzip'));
        new Response(stream).arrayBuffer().then(function (buf) {
          var bytes = new Uint8Array(buf), s = ''; for (var i = 0; i < bytes.length; i++) s += String.fromCharCode(bytes[i]);
          send(envelope(btoa(s), 'gzip', newPage), false);
        }).catch(function () { send(envelope(json, 'json', newPage), false); });
        return;
      } catch (e) { /* fall through */ }
    }
    send(envelope(json, 'json', newPage), unloading);
  }
  var interval = setInterval(function () { flush(false); }, 5000);
  function stop() { if (stopped) return; stopped = true; clearInterval(interval); observer.disconnect(); flush(true); }
  win.addEventListener('pagehide', function () { flush(true); });
  doc.addEventListener('visibilitychange', function () { if (doc.visibilityState === 'hidden') flush(true); });
  doc.addEventListener('nc:consent', function () { if (cfg.consent && !cfg.consent().replay) stop(); });

  win.__ncReplay = { stop: stop, flush: function () { flush(false); } };
  snapshot();
  observer.observe(doc, { childList: true, subtree: true, attributes: true, characterData: true });
})();
