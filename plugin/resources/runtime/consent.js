/* NCanvas — consent runtime.
 *
 * Declarative opt-in, by category. Every text and every control is authored
 * in the document; this script only reads the `data-nc-consent*` hooks
 * (see Runtime/ConsentRuntime.php), keeps the visitor's decision per
 * category — analytics, behavior, replay, marketing — and loads Google
 * Analytics (gtag.js) only after, never before, an opt-in to analytics.
 * NCanvas's own analytics runtime reads the same record.
 */
(function () {
  'use strict';
  var doc = document, win = window, root = doc.documentElement;
  var host = doc.querySelector('[data-nc-consent]');
  if (!host || host.__ncConsent) return;

  var IS_PUBLIC = root.getAttribute('data-nc-runtime') === 'public';
  var KEY = host.getAttribute('data-nc-consent-key') || 'nc-consent';
  var VERSION = parseInt(host.getAttribute('data-nc-consent-version') || '1', 10) || 1;
  var GA_ID = (host.getAttribute('data-nc-consent-ga') || '').trim();
  var GA_PATTERN = /^(G|UA|GT|AW|DC)-[A-Z0-9-]+$/i;
  if (GA_ID && !GA_PATTERN.test(GA_ID)) GA_ID = '';

  var CATEGORIES = ['analytics', 'behavior', 'replay', 'marketing'];
  var banner = host.querySelector('[data-nc-consent-banner]');
  var dialog = host.querySelector('[data-nc-consent-dialog]');
  var opener = null;
  var gaLoadedHere = false;

  function all(selector, scope) { return Array.prototype.slice.call((scope || doc).querySelectorAll(selector)); }
  function toggles() { return all('[data-nc-consent-toggle]', host).filter(function (t) { return CATEGORIES.indexOf(t.getAttribute('data-nc-consent-toggle')) !== -1; }); }
  function categoriesOf(value) {
    // A boolean is the legacy "analytics yes/no"; an object names categories.
    var out = {};
    for (var i = 0; i < CATEGORIES.length; i++) out[CATEGORIES[i]] = false;
    if (value === true) { out.analytics = true; }
    else if (value && typeof value === 'object') { for (var c in out) if (value[c] === true) out[c] = true; }
    return out;
  }

  /* ── Persistence: one versioned record, only when a decision was made ── */
  function read() {
    if (!IS_PUBLIC) return null;
    try {
      var raw = win.localStorage.getItem(KEY);
      if (!raw) return null;
      var record = JSON.parse(raw);
      if (!record || typeof record !== 'object') return null;
      if (record.version !== VERSION || typeof record.analytics !== 'boolean') return null;
      // A record written before categories existed said yes or no to
      // analytics alone; it keeps meaning exactly that.
      if (!record.categories || typeof record.categories !== 'object') record.categories = categoriesOf(record.analytics);
      return record;
    } catch (e) { return null; }
  }
  function write(record) {
    if (!IS_PUBLIC) return;
    try { win.localStorage.setItem(KEY, JSON.stringify(record)); } catch (e) { /* storage unavailable: the choice lasts for this page */ }
  }

  /* ── Google Analytics: exists only after opt-in ── */
  function gtag() { win.dataLayer = win.dataLayer || []; win.dataLayer.push(arguments); }
  function analyticsEnable() {
    if (!GA_ID || !IS_PUBLIC) return;
    win['ga-disable-' + GA_ID] = false;
    if (win.__ncConsentGaLoaded) {
      // Re-granted on the same page after a withdrawal: the tag is still
      // loaded, so only the consent signal changes. No second config, no
      // second page view.
      gtag('consent', 'update', { analytics_storage: 'granted' });
      return;
    }
    win.__ncConsentGaLoaded = true;
    gaLoadedHere = true;
    win.dataLayer = win.dataLayer || [];
    if (typeof win.gtag !== 'function') win.gtag = gtag;
    // Consent Mode defaults first: everything denied, then analytics granted.
    win.gtag('consent', 'default', { ad_storage: 'denied', ad_user_data: 'denied', ad_personalization: 'denied', analytics_storage: 'denied' });
    win.gtag('consent', 'update', { analytics_storage: 'granted' });
    win.gtag('js', new Date());
    // The first page view is sent by this config, after consent.
    win.gtag('config', GA_ID, { anonymize_ip: true });
    var script = doc.createElement('script');
    script.async = true;
    script.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(GA_ID);
    script.setAttribute('data-nc-consent-ga-script', '');
    doc.head.appendChild(script);
  }
  function deleteAnalyticsCookies() {
    var names = doc.cookie.split(';').map(function (c) { return c.split('=')[0].trim(); }).filter(function (n) { return /^(_ga|_gid|_gat|_ga_[A-Za-z0-9_-]+|_gat_[A-Za-z0-9_-]+|_gac_[A-Za-z0-9_-]+)$/.test(n); });
    if (!names.length) return;
    var hostname = win.location.hostname, parts = hostname.split('.'), domains = [''];
    for (var i = 0; i < parts.length - 1; i++) { var d = parts.slice(i).join('.'); domains.push(d); domains.push('.' + d); }
    domains.push(hostname);
    var expires = 'expires=Thu, 01 Jan 1970 00:00:00 GMT';
    names.forEach(function (name) {
      domains.forEach(function (domain) {
        doc.cookie = name + '=; ' + expires + '; path=/' + (domain ? '; domain=' + domain : '');
      });
    });
  }
  function analyticsDisable() {
    if (GA_ID) {
      win['ga-disable-' + GA_ID] = true;
      if (typeof win.gtag === 'function') { try { win.gtag('consent', 'update', { analytics_storage: 'denied' }); } catch (e) { /* ignore */ } }
    }
    deleteAnalyticsCookies();
  }

  /* ── State ── */
  function current() { return read(); }
  function reflect(record) {
    host.setAttribute('data-nc-consent-state', record ? 'decided' : 'pending');
    for (var i = 0; i < CATEGORIES.length; i++) {
      if (record) host.setAttribute('data-nc-consent-' + CATEGORIES[i], record.categories[CATEGORIES[i]] ? 'granted' : 'denied');
      else host.removeAttribute('data-nc-consent-' + CATEGORIES[i]);
    }
    if (banner) {
      banner.hidden = !!record;
      if (!record) banner.removeAttribute('aria-hidden'); else banner.setAttribute('aria-hidden', 'true');
    }
    toggles().forEach(function (t) { t.checked = !!(record && record.categories[t.getAttribute('data-nc-consent-toggle')]); });
  }
  function decide(value) {
    var previous = current();
    var categories = categoriesOf(value);
    var record = { version: VERSION, necessary: true, categories: categories, analytics: categories.analytics, updatedAt: new Date().toISOString() };
    write(record);
    reflect(record);
    var withdrawn = !!(previous && previous.analytics) && !record.analytics;
    if (record.analytics) analyticsEnable();
    else analyticsDisable();
    try { doc.dispatchEvent(new CustomEvent('nc:consent', { detail: record })); } catch (e) { /* ignore */ }
    if (withdrawn && (gaLoadedHere || win.__ncConsentGaLoaded)) {
      // A loaded tag cannot be unloaded; a controlled reload guarantees a
      // page without it. The record is already persisted.
      closeDialog(true);
      win.setTimeout(function () { win.location.reload(); }, 60);
      return record;
    }
    return record;
  }

  /* ── Dialog ── */
  function openDialog(from) {
    if (!dialog) return;
    opener = from || null;
    var record = current();
    toggles().forEach(function (t) { t.checked = !!(record && record.categories[t.getAttribute('data-nc-consent-toggle')]); });
    if (typeof dialog.showModal === 'function') { if (!dialog.open) dialog.showModal(); }
    else dialog.setAttribute('open', '');
    var focus = dialog.querySelector('[data-nc-consent-toggle]') || dialog.querySelector('button, [href]');
    if (focus && focus.focus) { try { focus.focus({ preventScroll: true }); } catch (e) { focus.focus(); } }
  }
  function closeDialog(silent) {
    if (!dialog) return;
    if (dialog.open) { if (typeof dialog.close === 'function') dialog.close(); else dialog.removeAttribute('open'); }
    if (!silent && opener && opener.focus) { try { opener.focus({ preventScroll: true }); } catch (e) { /* ignore */ } }
    opener = null;
  }

  /* ── Wiring ── */
  function onClick(event) {
    var target = event.target && event.target.closest ? event.target.closest('[data-nc-consent-action], [data-nc-consent-open]') : null;
    if (!target) return;
    if (target.hasAttribute('data-nc-consent-open')) { event.preventDefault(); openDialog(target); return; }
    var action = target.getAttribute('data-nc-consent-action');
    if (action === 'accept-all') { event.preventDefault(); var everything = {}; CATEGORIES.forEach(function (c) { everything[c] = true; }); decide(everything); closeDialog(); }
    else if (action === 'necessary') { event.preventDefault(); decide({}); closeDialog(); }
    else if (action === 'settings') { event.preventDefault(); openDialog(target); }
    else if (action === 'save') { event.preventDefault(); var chosen = {}; toggles().forEach(function (t) { chosen[t.getAttribute('data-nc-consent-toggle')] = !!t.checked; }); decide(chosen); closeDialog(); }
    else if (action === 'close') { event.preventDefault(); closeDialog(); }
  }
  doc.addEventListener('click', onClick);
  if (dialog) {
    dialog.addEventListener('close', function () { if (opener && opener.focus) { try { opener.focus({ preventScroll: true }); } catch (e) { /* ignore */ } } opener = null; });
    // A click on the backdrop closes the settings like Escape does.
    dialog.addEventListener('click', function (event) { if (event.target === dialog) closeDialog(); });
  }

  var initial = current();
  reflect(initial);
  if (initial && initial.analytics) analyticsEnable();
  else if (initial && !initial.analytics) deleteAnalyticsCookies();
  if (!initial && banner) {
    // Entrance: a subtle rise once the page has settled; CSS carries the
    // reduced-motion and no-JS fallbacks.
    win.requestAnimationFrame(function () { host.setAttribute('data-nc-consent-shown', ''); });
  }

  host.__ncConsent = true;
  win.__ncConsent = {
    get: current,
    granted: function (category) { var r = current(); return !!(r && r.categories[category]); },
    categories: CATEGORIES.slice(),
    set: function (value) { return decide(value); },
    open: function () { openDialog(null); },
    close: function () { closeDialog(); },
    version: VERSION,
    measurementId: GA_ID
  };
})();
