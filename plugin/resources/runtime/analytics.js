/* NCanvas — analytics runtime.
 *
 * First-party, consent-aware, and small. Reads its configuration from the
 * `<script data-nc-analytics>` JSON the renderer wrote, records what the
 * website's policy allows, batches it, and hands it to the installation's
 * collect endpoint in cookie-less keepalive requests — never blocking the
 * page, never before consent where consent is required, never in an
 * authoring surface. While the page is open a heartbeat tells the
 * installation the visit goes on.
 */
(function () {
  'use strict';
  var doc = document, win = window, root = doc.documentElement;
  var context = root.getAttribute('data-nc-runtime');
  // A published page and a preview record; the Builder and the studios never do.
  if (win.__ncAnalytics || (context !== 'public' && context !== 'preview')) return;
  var configEl = doc.querySelector('script[data-nc-analytics]');
  if (!configEl) return;
  var cfg;
  try { cfg = JSON.parse(configEl.textContent || '{}'); } catch (e) { return; }
  if (!cfg || !cfg.endpoint) return;
  // Do Not Track / Global Privacy Control: nothing that needs a yes is
  // recorded, whatever a banner said — what the site counts without asking
  // (cookieless, nothing stored on the device) still is.
  var quiet = !!cfg.respect_dnt && (navigator.doNotTrack === '1' || win.doNotTrack === '1' || navigator.globalPrivacyControl === true);

  var policy = cfg.policy || {};
  var sampling = cfg.sampling || {};
  var excluded = (cfg.exclusions && cfg.exclusions.paths) || [];
  var pageId = cfg.page || root.getAttribute('data-nc-page') || null;
  var path = normalizePath(location.pathname);
  var loadedAt = now();
  var PAGE_KEY = 'nc_a_' + hash(cfg.endpoint);

  function now() { return Date.now(); }
  function hash(s) { var h = 5381, i = s.length; while (i) h = (h * 33) ^ s.charCodeAt(--i); return (h >>> 0).toString(36); }
  function random(n) { var a = new Uint8Array(n); (win.crypto || win.msCrypto).getRandomValues(a); var s = ''; for (var i = 0; i < n; i++) s += ('0' + a[i].toString(16)).slice(-2); return s; }
  function normalizePath(p) { p = (p || '/').replace(/\/index\.html?$/, '/').replace(/\/{2,}/g, '/'); return p.length > 1 ? p.replace(/\/$/, '') : '/'; }
  function store(area, key, value) { try { if (value === null) area.removeItem(key); else area.setItem(key, value); } catch (e) { /* storage unavailable */ } }
  function read(area, key) { try { return area.getItem(key); } catch (e) { return null; } }
  function pathExcluded() {
    for (var i = 0; i < excluded.length; i++) {
      var pattern = String(excluded[i] || '');
      if (!pattern) continue;
      if (pattern.slice(-1) === '*') { if (path.indexOf(pattern.slice(0, -1).replace(/\/$/, '')) === 0) return true; }
      else if (normalizePath(pattern) === path) return true;
    }
    return false;
  }
  if (pathExcluded()) return;

  /* ── Consent ─────────────────────────────────────────────────── */
  function consentRecord() {
    var api = win.__ncConsent;
    if (!api || typeof api.get !== 'function') return null;
    try { return api.get(); } catch (e) { return null; }
  }
  function granted(category) {
    if (quiet) return false;
    var record = consentRecord();
    if (!record) return false;
    if (record.categories && typeof record.categories === 'object') return record.categories[category] === true;
    return category === 'analytics' ? record.analytics === true : false;
  }
  function allowed(capability) {
    var mode = policy[capability] || 'off';
    if (mode === 'necessary') return true;
    if (mode === 'consent') return granted(capability);
    return false;
  }
  function sampled(percent) {
    var key = PAGE_KEY + '_s';
    var value = read(sessionStorage, key);
    if (value === null) { value = String(Math.floor(Math.random() * 100)); store(sessionStorage, key, value); }
    return parseInt(value, 10) < (percent === undefined ? 100 : percent);
  }

  /* ── Identity: a session per tab, a visitor only with consent ──── */
  var SESSION_TTL = 30 * 60 * 1000;
  function sessionId() {
    var raw = read(sessionStorage, PAGE_KEY + '_sid');
    var parts = raw ? raw.split('|') : [];
    var id = parts[0], seen = parseInt(parts[1] || '0', 10);
    if (!id || !seen || now() - seen > SESSION_TTL) id = random(12);
    store(sessionStorage, PAGE_KEY + '_sid', id + '|' + now());
    return id;
  }
  function visitorId() {
    if (!granted('analytics')) { store(localStorage, PAGE_KEY + '_vid', null); return null; }
    var id = read(localStorage, PAGE_KEY + '_vid');
    if (!id || !/^[A-Za-z0-9_-]{16,64}$/.test(id)) { id = random(16); store(localStorage, PAGE_KEY + '_vid', id); }
    return id;
  }

  /* ── Queue and transport ─────────────────────────────────────── */
  var queue = [], timer = null, sending = false, retryDelay = 2000;
  var PENDING_KEY = PAGE_KEY + '_q';
  try { var pending = read(sessionStorage, PENDING_KEY); if (pending) { queue = JSON.parse(pending) || []; store(sessionStorage, PENDING_KEY, null); } } catch (e) { queue = []; }

  function envelope(events) {
    var tz = null; try { tz = Intl.DateTimeFormat().resolvedOptions().timeZone; } catch (e) { /* ignore */ }
    return JSON.stringify({
      v: 1, sid: sessionId(), vid: visitorId(),
      consent: { analytics: granted('analytics'), behavior: granted('behavior'), replay: granted('replay') },
      screen: { w: win.innerWidth, h: win.innerHeight }, lang: navigator.language || '', tz: tz, events: events
    });
  }
  // A request that outlives the page, without cookies. sendBeacon always
  // sends the installation's cookies — and an installation on a sister
  // subdomain is the same site — so it is only the fallback for browsers
  // without keepalive.
  var KEEPALIVE = !!win.fetch && typeof win.Request === 'function' && 'keepalive' in win.Request.prototype;
  function flush(unloading) {
    if (!queue.length || (sending && !unloading)) return;
    var events = queue.splice(0, 100);
    var body = envelope(events);
    if (unloading && KEEPALIVE && body.length < 60000) {
      try { win.fetch(cfg.endpoint, { method: 'POST', body: body, headers: { 'Content-Type': 'text/plain' }, keepalive: true, credentials: 'omit', mode: 'cors' }).catch(function () { /* the page is going; nothing to retry from */ }); return; } catch (e) { /* fall through to the beacon */ }
    }
    if (unloading || !win.fetch) {
      var ok = false;
      try { ok = navigator.sendBeacon && navigator.sendBeacon(cfg.endpoint, new Blob([body], { type: 'text/plain' })); } catch (e) { ok = false; }
      if (!ok) { queue = events.concat(queue); if (unloading) store(sessionStorage, PENDING_KEY, JSON.stringify(queue.slice(0, 200))); }
      return;
    }
    sending = true;
    win.fetch(cfg.endpoint, { method: 'POST', body: body, headers: { 'Content-Type': 'text/plain' }, keepalive: true, credentials: 'omit', mode: 'cors' })
      .then(function (r) { sending = false; if (!r.ok && r.status !== 204) throw new Error('status'); retryDelay = 2000; if (queue.length) schedule(50); })
      .catch(function () { sending = false; queue = events.concat(queue).slice(0, 200); retryDelay = Math.min(60000, retryDelay * 2); schedule(retryDelay); });
  }
  function schedule(ms) { if (timer) clearTimeout(timer); timer = setTimeout(function () { timer = null; flush(false); }, ms); }
  function push(event, capability) {
    if (!allowed(capability || 'analytics')) return;
    event.ts = event.ts || now();
    event.path = event.path || path;
    if (pageId && event.t === 'pageview') event.page = pageId;
    queue.push(event);
    if (queue.length >= 20) flush(false); else schedule(4000);
  }

  /* ── Page facts ──────────────────────────────────────────────── */
  function utm() {
    var q = location.search, out = null;
    if (!q) return null;
    var params = q.slice(1).split('&');
    for (var i = 0; i < params.length; i++) {
      var kv = params[i].split('='), k = decodeURIComponent(kv[0] || ''), v = decodeURIComponent((kv[1] || '').replace(/\+/g, ' '));
      if (k.indexOf('utm_') === 0 && v) { out = out || {}; out[k.slice(4)] = v.slice(0, 160); }
    }
    return out;
  }
  function pageview() {
    var isNotFound = root.hasAttribute('data-nc-404') || doc.title.toLowerCase().indexOf('404') !== -1 && !!doc.querySelector('[data-nc-404]');
    push({ t: 'pageview', title: (doc.title || '').slice(0, 255), ref: (doc.referrer || '').slice(0, 512), utm: utm() });
    if (isNotFound && cfg.track_404 !== false) push({ t: 'behavior', n: 'not_found', target: location.pathname.slice(0, 512) }, 'behavior');
    // A visitor is on the site from the moment the page shows, not four seconds later.
    lastPresence = now();
    schedule(800);
  }

  /* ── Presence: time in front of the visitor, and the heartbeat ── */
  // The time this visit's pages were visible is kept across its pages (per
  // tab), so the server learns how long the visit was, not only its longest
  // page. A ping every minute while the page is in front of an active
  // visitor keeps the visit open for the realtime view; a leave closes the
  // account whenever the page is put away — on a phone often the last moment
  // anything can be sent.
  var SPENT_KEY = PAGE_KEY + '_vt', HEARTBEAT = 60000, IDLE_AFTER = 10 * 60000;
  var visibleSince = doc.visibilityState === 'hidden' ? null : now(), pageVisible = 0;
  var spentSid = sessionId(), spentBefore = spentStored(spentSid);
  var lastActive = now(), lastPresence = now(), maxScroll = 0, leaveSent = false;
  function spentStored(sid) { var parts = (read(sessionStorage, SPENT_KEY) || '').split('|'); return parts[0] === sid ? (parseInt(parts[1] || '0', 10) || 0) : 0; }
  function sessionVisibleMs() { return spentBefore + pageVisible + (visibleSince !== null ? now() - visibleSince : 0); }
  function commitVisible() {
    if (visibleSince !== null) { pageVisible += now() - visibleSince; visibleSince = null; }
    store(sessionStorage, SPENT_KEY, spentSid + '|' + sessionVisibleMs());
  }
  function presence(kind) {
    // The newest presence says it all; one in the queue is enough.
    queue = queue.filter(function (e) { return e.t !== 'ping' && e.t !== 'leave'; });
    lastPresence = now();
    push({ t: kind, duration: sessionVisibleMs() });
  }
  // Leaving a page fires pagehide and visibilitychange; one leave says it.
  var closed = false;
  function hide() {
    if (!closed) { closed = true; commitVisible(); presence('leave'); }
    flush(true);
  }
  function scrollDepth() {
    var h = Math.max(doc.body ? doc.body.scrollHeight : 0, root.scrollHeight), vh = win.innerHeight;
    if (h <= vh) return 100;
    return Math.min(100, Math.round(((win.scrollY || root.scrollTop) + vh) / h * 100));
  }
  function trackScroll() { var d = scrollDepth(); if (d > maxScroll) maxScroll = d; }
  function activity() { lastActive = now(); }
  function leave() {
    if (leaveSent) return;
    leaveSent = true;
    // The first screen was seen even without a single scroll event.
    trackScroll();
    if (allowed('behavior')) push({ t: 'behavior', n: 'scroll', value: maxScroll }, 'behavior');
    hide();
  }
  doc.addEventListener('visibilitychange', function () {
    if (doc.visibilityState === 'hidden') { hide(); return; }
    visibleSince = now(); leaveSent = false; closed = false; activity();
    var sid = sessionId();
    if (sid !== spentSid) { spentSid = sid; spentBefore = 0; pageVisible = 0; }
    else spentBefore = Math.max(spentBefore, spentStored(sid) - pageVisible);
    // Back in front of the visitor: the realtime view learns it now, not at the next beat.
    if (now() - lastPresence >= HEARTBEAT) { presence('ping'); schedule(300); }
  });
  setInterval(function () {
    if (doc.visibilityState === 'hidden' || now() - lastActive > IDLE_AFTER || now() - lastPresence < HEARTBEAT) return;
    presence('ping');
    flush(false);
  }, 15000);
  win.addEventListener('pagehide', leave);
  win.addEventListener('beforeunload', leave);
  win.addEventListener('scroll', function () { trackScroll(); activity(); }, { passive: true });
  ['pointerdown', 'keydown', 'wheel', 'touchstart'].forEach(function (name) { doc.addEventListener(name, activity, { passive: true, capture: true }); });

  /* ── Elements: which node a click means ──────────────────────── */
  var INTERACTIVE = 'a,button,input,select,textarea,label,summary,[role="button"],[data-nc-track],[data-nc-shop-add],[data-nc-consent-action]';
  function nodeOf(el) {
    var target = el && el.closest ? el.closest('[data-nc-n]') : null;
    return target ? target.getAttribute('data-nc-n') : null;
  }
  function componentOf(el) {
    var host = el && el.closest ? el.closest('[class*="nc-component--"]') : null;
    if (!host) return null;
    var m = /nc-component--([A-Za-z0-9_-]+)/.exec(host.className || '');
    return m ? m[1] : null;
  }
  function relative(el, ev) {
    var r = el.getBoundingClientRect();
    if (!r.width || !r.height) return { x: 0, y: 0 };
    return { x: Math.max(0, Math.min(100, Math.round((ev.clientX - r.left) / r.width * 100))), y: Math.max(0, Math.min(100, Math.round((ev.clientY - r.top) / r.height * 100))) };
  }
  function isDownload(href) { return /\.(pdf|zip|rar|7z|docx?|xlsx?|pptx?|csv|mp3|mp4|mov|avi|dmg|exe|apk|epub|gpx|ics|txt)(\?|#|$)/i.test(href); }

  /* ── Behaviour: clicks, rage, dead, outbound, downloads ──────── */
  var recentClicks = [], mutated = false, observer = null;
  function watchMutations() {
    if (observer || !win.MutationObserver) return;
    observer = new MutationObserver(function () { mutated = true; });
    observer.observe(doc.body || root, { childList: true, subtree: true, attributes: true, characterData: true });
  }
  doc.addEventListener('click', function (ev) {
    var el = ev.target && ev.target.nodeType === 1 ? ev.target : (ev.target && ev.target.parentElement);
    if (!el) return;
    var tracked = el.closest ? el.closest('[data-nc-track]') : null;
    if (tracked) {
      var props = {}; var raw = tracked.getAttribute('data-nc-track-props');
      if (raw) { try { props = JSON.parse(raw); } catch (e) { props = {}; } }
      push({ t: 'event', n: tracked.getAttribute('data-nc-track') || 'click', node: nodeOf(tracked), comp: componentOf(tracked), props: props }, 'analytics');
    }
    if (!allowed('behavior') || !sampled(sampling.behavior_percent)) return;
    var interactive = el.closest ? el.closest(INTERACTIVE) : null;
    var host = interactive || el;
    var pos = relative(host, ev);
    var node = nodeOf(host), comp = componentOf(host);
    var isCta = !!interactive && (interactive.matches('a,button,[role="button"]')) && !!(node || comp);
    var link = interactive && interactive.matches('a[href]') ? interactive : null;
    if (link) {
      var href = link.getAttribute('href') || '';
      var url; try { url = new URL(link.href, doc.baseURI); } catch (e) { url = null; }
      if (url && (url.protocol === 'http:' || url.protocol === 'https:')) {
        if (cfg.downloads !== false && isDownload(url.pathname)) push({ t: 'behavior', n: 'download', target: (url.hostname + url.pathname).slice(0, 512), node: node, comp: comp }, 'behavior');
        else if (cfg.outbound !== false && url.host !== location.host) push({ t: 'behavior', n: 'outbound', target: (url.hostname + url.pathname).slice(0, 512), node: node, comp: comp }, 'behavior');
      }
      void href;
    }
    push({ t: 'behavior', n: isCta ? 'cta_click' : 'click', node: node, comp: comp, x: pos.x, y: pos.y, target: (interactive ? (interactive.tagName.toLowerCase() + (interactive.id ? '#' + interactive.id : '')) : el.tagName.toLowerCase()).slice(0, 120) }, 'behavior');

    // Rage: three or more clicks within 600 ms inside a 30 px radius.
    var t = now();
    recentClicks = recentClicks.filter(function (c) { return t - c.t < 600 && Math.abs(c.x - ev.clientX) < 30 && Math.abs(c.y - ev.clientY) < 30; });
    recentClicks.push({ t: t, x: ev.clientX, y: ev.clientY });
    if (recentClicks.length === 3) push({ t: 'behavior', n: 'rage_click', node: node, comp: comp, x: pos.x, y: pos.y }, 'behavior');

    // Dead: a click on something that is not interactive and changes nothing within 400 ms.
    if (!interactive) {
      watchMutations();
      mutated = false;
      var startHref = location.href;
      setTimeout(function () {
        if (!mutated && location.href === startHref && doc.visibilityState !== 'hidden') push({ t: 'behavior', n: 'dead_click', node: node, comp: comp, x: pos.x, y: pos.y, target: el.tagName.toLowerCase() }, 'behavior');
      }, 400);
    }
  }, true);

  /* ── Forms ───────────────────────────────────────────────────── */
  if (cfg.forms !== false) {
    var started = [];
    function formKey(form) { return form.getAttribute('data-nc-form') || form.getAttribute('id') || form.getAttribute('name') || 'form'; }
    function formOf(el) { return el && el.closest ? el.closest('form') : null; }
    doc.addEventListener('focusin', function (ev) {
      var form = formOf(ev.target); if (!form || started.indexOf(form) !== -1) return;
      started.push(form);
      push({ t: 'form', n: 'form_start', target: formKey(form).slice(0, 191), node: nodeOf(form), comp: componentOf(form) }, 'behavior');
    });
    doc.addEventListener('change', function (ev) {
      var form = formOf(ev.target); if (!form) return;
      var fields = form.querySelectorAll('input,select,textarea'), filled = 0;
      for (var i = 0; i < fields.length; i++) { var f = fields[i]; if (f.type === 'hidden') continue; if ((f.type === 'checkbox' || f.type === 'radio') ? f.checked : f.value) filled++; }
      push({ t: 'form', n: 'form_progress', target: formKey(form).slice(0, 191), value: fields.length ? Math.round(filled / fields.length * 100) : 0 }, 'behavior');
    });
    doc.addEventListener('submit', function (ev) {
      var form = ev.target; if (!form || form.tagName !== 'FORM') return;
      push({ t: 'form', n: 'form_submit', target: formKey(form).slice(0, 191), node: nodeOf(form), comp: componentOf(form) }, 'behavior');
      flush(false);
    }, true);
    doc.addEventListener('invalid', function (ev) {
      var form = formOf(ev.target); if (!form) return;
      push({ t: 'form', n: 'form_error', target: formKey(form).slice(0, 191), props: { field: (ev.target.name || ev.target.id || '').slice(0, 80) } }, 'behavior');
    }, true);
    doc.addEventListener('nc:form:error', function (ev) {
      var d = ev.detail || {};
      push({ t: 'form', n: 'form_error', target: String(d.form || 'form').slice(0, 191), props: { field: String(d.field || '').slice(0, 80) } }, 'behavior');
    });
    doc.addEventListener('nc:form:submitted', function (ev) {
      var d = ev.detail || {};
      push({ t: 'form', n: 'form_submit', target: String(d.form || 'form').slice(0, 191) }, 'behavior');
    });
  }

  /* ── Replay: loaded only after consent, from the installation ── */
  var replayLoaded = false;
  function maybeLoadReplay() {
    if (replayLoaded || policy.replay !== 'consent' || !granted('replay') || !sampled(sampling.replay_percent)) return;
    var src = cfg.replay_src;
    if (!src) return;
    replayLoaded = true;
    win.__ncReplayConfig = { endpoint: cfg.endpoint.replace(/\/?$/, '') + '/replay', sid: sessionId(), vid: visitorId(), replay: cfg.replay || {}, consent: function () { return { analytics: granted('analytics'), behavior: granted('behavior'), replay: granted('replay') }; } };
    var s = doc.createElement('script'); s.src = src; s.async = true; s.setAttribute('data-ncanvas-replay', ''); doc.head.appendChild(s);
  }

  /* ── Public API ──────────────────────────────────────────────── */
  win.__ncAnalytics = {
    track: function (name, props, value) { push({ t: 'event', n: String(name || '').slice(0, 80), props: props || {}, value: typeof value === 'number' ? Math.round(value) : undefined }, 'analytics'); },
    commerce: function (name, data) { data = data || {}; push({ t: 'commerce', n: String(name || ''), product: data.product_id || undefined, variant: data.variant_id || undefined, value: typeof data.value === 'number' ? Math.round(data.value) : undefined, props: data.props || {} }, 'analytics'); },
    pageview: pageview,
    flush: function () { flush(false); },
    sessionId: sessionId,
    visitorId: visitorId,
    consent: function () { return { analytics: granted('analytics'), behavior: granted('behavior'), replay: granted('replay') }; },
    attribution: function () { var u = utm() || {}; return { sid: sessionId(), vid: visitorId() || '', landing_path: path, referrer: (doc.referrer || '').slice(0, 512), utm_source: u.source || '', utm_medium: u.medium || '', utm_campaign: u.campaign || '', utm_term: u.term || '', utm_content: u.content || '' }; }
  };
  win.ncAnalytics = win.__ncAnalytics;

  doc.addEventListener('nc:consent', function () { visitorId(); maybeLoadReplay(); if (allowed('analytics') && !queued) { queued = true; pageview(); } });
  var queued = false;
  if (allowed('analytics')) { queued = true; pageview(); }
  maybeLoadReplay();
})();
