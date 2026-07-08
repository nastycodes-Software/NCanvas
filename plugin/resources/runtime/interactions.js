/*
 * NCanvas — interaction runtime.
 *
 * Declarative behaviour for published pages, driven entirely by `data-nc-*`
 * hooks an author places on elements. Nothing here knows a website: a
 * Component opts into a behaviour by carrying the attribute, and the runtime
 * ships only when a page actually uses one of the hooks.
 *
 *   data-nc-reveal="fade-up|fade|blur|scale|clip|words"  reveal on scroll (once)
 *   data-nc-reveal-delay="150"                            transition delay in ms
 *   data-nc-reveal-onload                                 reveal above the fold too (words: once, on load)
 *   data-nc-reveal-stagger="90"                           on a parent: stagger children
 *   data-nc-underline                                     underline that draws when revealed
 *   data-nc-counter                                       count the leading number up
 *   data-nc-morph-words='["A","B"]'                        cycle through words
 *   data-nc-scroll-state [data-nc-scroll-threshold]       sets data-nc-scrolled past a scroll offset
 *   data-nc-smooth-scroll [="0.1"]                        inertia scrolling + eased anchor links
 *   data-nc-theme-mode="light|dark|system"                on a button: switch the theme mode
 *   data-nc-locale="en" (on links) / data-nc-locale-detect remember + detect the visitor's locale
 *   data-nc-filter="<container id>" (on an input)         client-side text filter over [data-nc-filter-item]; keeps the reader's place, fires nc:filter
 *   data-nc-search-toggle="<panel id>" (on a button)      shows a search panel in place of [data-nc-search-replaced]
 *   data-nc-scrollspy [data-nc-scrollspy-offset]          marks the link whose section is in view (none while a filter is active)
 *   data-nc-lightbox="<group>" (on links to images)      opens the image in an accessible overlay
 *   data-nc-scroll-step="previous|next" (on a hidden button, aria-controls="<list id>")
 *                                                         steps a sideways list one item; shown only while it overflows
 *
 * Reduced-motion preferences disable every animation; content is never hidden
 * without JavaScript, because the pending state is only ever set by this script.
 */
(function () {
  'use strict';
  if (window.__ncInteractions) return;
  window.__ncInteractions = true;

  var doc = document;
  var root = doc.documentElement;
  var reduceMotion = matches('(prefers-reduced-motion: reduce)');
  var THEME_KEY = 'nc-theme-mode';
  var LOCALE_KEY = 'nc-locale';

  /*
   * The environment this document was rendered into, declared by the renderer.
   * A page looks and behaves the same everywhere; what differs is whether it
   * may navigate itself. Only a real visit to the live site may — every
   * authoring surface is a controlled rendering environment that has to stay
   * where it is, so an unknown value is treated as an authoring surface.
   */
  var CONTEXT = root.getAttribute('data-nc-runtime') || 'public';
  var IS_PUBLIC = CONTEXT === 'public';
  /*
   * The origin this website is published under, when it names a domain. A
   * preview is not served from it, so a link written as a full address to this
   * very site would look external without it.
   */
  var SITE_ORIGIN = root.getAttribute('data-nc-site-origin') || '';

  /*
   * The address this document behaves as. A preview is delivered as an iframe
   * whose own location is `about:srcdoc`, so comparing links against
   * `location.href` would classify every same-page anchor as external. The
   * document's base URL is what links actually resolve against in both cases.
   */
  function pageUrl() {
    try { return new URL(doc.baseURI); } catch (e) { return new URL(window.location.href); }
  }

  /** Whether a URL addresses the document that is currently rendered. */
  function isSamePage(url) {
    var base = pageUrl();
    return url.origin === base.origin && url.pathname === base.pathname && url.search === base.search;
  }

  /*
   * Whether a URL stays inside this website. Two spellings mean the same site:
   * a relative link, which resolves against wherever the document is rendered,
   * and a full address to the site's own origin, which an author writes when
   * they paste their live URL. Everything else leads away.
   */
  function isInternal(url) {
    return url.origin === pageUrl().origin || (SITE_ORIGIN !== '' && url.origin === SITE_ORIGIN);
  }

  /** Tell the surrounding authoring surface about something it must act on. */
  function notifyHost(type, detail) {
    if (IS_PUBLIC || window.parent === window) return false;
    try {
      window.parent.postMessage({ __nc: true, type: type, detail: detail }, '*');
      return true;
    } catch (e) {
      return false;
    }
  }

  /*
   * How this document jumps to an anchor.
   *
   * A page has exactly one scroll owner: the motion runtime's inertia instance
   * where that is present, the eased tween of the smooth-scroll behaviour where
   * that is on, the browser otherwise. The jump goes through whichever it is,
   * so that a jump asked for from outside the document arrives the same way a
   * click on an anchor does and the two never fight over the scroll position.
   */
  var jumpToElement = function (target) {
    var motion = window.__ncMotion;
    if (motion && typeof motion.handlesScroll === 'function' && motion.handlesScroll()) {
      motion.scrollTo(target, { immediate: true });
      return;
    }
    // scrollIntoView would also scroll the page this one is framed in.
    if (target === root) window.scrollTo(0, 0);
    else target.scrollIntoView();
  };

  /**
   * Show the part of this page an address's fragment names.
   *
   * Repeated once after a moment: images, fonts and the motion runtime's own
   * scroll owner all arrive after the document has loaded, and each of them can
   * move the target that was just jumped to.
   */
  function showAnchor(hash) {
    var id = String(hash || '').replace(/^#/, '');
    var decoded = id;
    try { decoded = decodeURIComponent(id); } catch (e) { /* left as written */ }
    var jump = function () {
      var target = decoded === '' ? root : doc.getElementById(decoded);
      if (target) jumpToElement(target);
    };
    jump();
    window.setTimeout(jump, 150);
  }

  function matches(query) { return !!(window.matchMedia && window.matchMedia(query).matches); }
  function read(key) { try { return window.localStorage.getItem(key); } catch (e) { return null; } }
  function store(key, value) { try { window.localStorage.setItem(key, value); } catch (e) { /* storage unavailable */ } }
  function all(selector, scope) { return Array.prototype.slice.call((scope || doc).querySelectorAll(selector)); }

  /* ── Theme mode ─────────────────────────────────────────────── */
  function paintThemeMode(setting, effective) {
    root.classList.toggle('dark', effective === 'dark');
    root.style.colorScheme = effective;
    root.setAttribute('data-nc-theme-mode', setting);
    root.setAttribute('data-nc-theme', effective);
    all('[data-nc-theme-mode]').forEach(function (button) {
      if (button === root) return;
      var active = button.getAttribute('data-nc-theme-mode') === setting;
      if (active) button.setAttribute('data-nc-theme-active', ''); else button.removeAttribute('data-nc-theme-active');
      button.setAttribute('aria-pressed', active ? 'true' : 'false');
    });
  }
  /**
   * Apply a theme mode.
   *
   * `origin` is the element the change came from. Where the browser supports
   * view transitions, the new appearance is revealed as a circle growing out of
   * that element — the page is not repainted, it is uncovered from where the
   * reader touched it — and the crossfade of every colour property stands
   * down for that switch. Without support, or with reduced motion, the colours
   * crossfade as before, or simply change.
   */
  function applyThemeMode(setting, animate, origin) {
    var effective = setting === 'system' ? (matches('(prefers-color-scheme: dark)') ? 'dark' : 'light') : setting;
    var current = root.getAttribute('data-nc-theme');
    var reveal = animate && !reduceMotion && origin && current !== effective && typeof doc.startViewTransition === 'function';
    if (reveal) {
      var rect = origin.getBoundingClientRect();
      var x = rect.left + rect.width / 2, y = rect.top + rect.height / 2;
      var radius = Math.hypot(Math.max(x, window.innerWidth - x), Math.max(y, window.innerHeight - y));
      root.setAttribute('data-nc-theme-reveal', '');
      var transition = doc.startViewTransition(function () { paintThemeMode(setting, effective); });
      transition.ready.then(function () {
        root.animate(
          { clipPath: ['circle(0px at ' + x + 'px ' + y + 'px)', 'circle(' + Math.ceil(radius) + 'px at ' + x + 'px ' + y + 'px)'] },
          { duration: 640, easing: 'cubic-bezier(.16,1,.3,1)', pseudoElement: '::view-transition-new(root)' }
        );
      }).catch(function () { /* the plain switch already happened */ });
      transition.finished.then(function () { root.removeAttribute('data-nc-theme-reveal'); }, function () { root.removeAttribute('data-nc-theme-reveal'); });
      return;
    }
    if (animate && !reduceMotion) {
      root.setAttribute('data-nc-theme-transition', '');
      window.setTimeout(function () { root.removeAttribute('data-nc-theme-transition'); }, 350);
    }
    paintThemeMode(setting, effective);
  }
  (function initThemeMode() {
    var buttons = all('button[data-nc-theme-mode]');
    var current = root.getAttribute('data-nc-theme-mode');
    if (!buttons.length && !current) return;
    if (current) applyThemeMode(current, false);
    buttons.forEach(function (button) {
      button.addEventListener('click', function () {
        var mode = button.getAttribute('data-nc-theme-mode');
        if (mode !== 'light' && mode !== 'dark' && mode !== 'system') return;
        store(THEME_KEY, mode);
        applyThemeMode(mode, true, button);
      });
    });
    if (window.matchMedia) {
      var media = window.matchMedia('(prefers-color-scheme: dark)');
      var onChange = function () { if (root.getAttribute('data-nc-theme-mode') === 'system') applyThemeMode('system', true); };
      if (media.addEventListener) media.addEventListener('change', onChange); else if (media.addListener) media.addListener(onChange);
    }
  })();

  /* ── Locale ─────────────────────────────────────────────────────
   * Four separate steps, so that only the last one is context dependent:
   *   detect   — which locale this visitor would prefer
   *   resolve  — which locale is actually rendered (the server decided)
   *   mark     — show that in the switcher
   *   navigate — go to the preferred one, on the live site only
   */
  (function initLocale() {
    var rendered = (root.getAttribute('data-nc-locale') || root.lang || '').toLowerCase();

    function detectPreferred() {
      var stored = read(LOCALE_KEY);
      if (stored) return stored.toLowerCase();
      if (!doc.querySelector('[data-nc-locale-detect]')) return null;
      var browser = (navigator.language || '').slice(0, 2).toLowerCase();
      return browser || null;
    }

    function alternateFor(locale) {
      var link = doc.querySelector('link[rel="alternate"][hreflang="' + locale + '"]');
      return link && link.getAttribute('href') ? link : null;
    }

    // Mark the switcher and make choosing a locale work in every context.
    all('a[data-nc-locale]').forEach(function (link) {
      var code = (link.getAttribute('data-nc-locale') || '').toLowerCase();
      if (code === rendered) {
        link.setAttribute('data-nc-locale-active', '');
        link.setAttribute('aria-current', 'true');
      }
      link.addEventListener('click', function (event) {
        store(LOCALE_KEY, code);
        if (IS_PUBLIC) return;
        // In an authoring surface the switcher changes what is being previewed,
        // it does not walk out of the preview into the public site.
        event.preventDefault();
        if (notifyHost('nc:locale', { locale: code })) return;
        // No host to tell: this authoring document was opened as a page of its
        // own, so its URL is where the locale can live. Re-request the same
        // endpoint in that language — the same route, not the public site.
        var here = new URL(window.location.href);
        here.searchParams.set('locale', code);
        window.location.assign(here.href);
      });
    });

    // Navigation is the only step a preview skips.
    if (!IS_PUBLIC) return;
    // Only the default-locale page redirects: a page that already is a locale
    // stays put, which is what rules out a redirect loop between the two.
    if (!root.hasAttribute('data-nc-locale-default') || !rendered) return;
    var preferred = detectPreferred();
    if (!preferred || preferred === rendered) return;
    var alternate = alternateFor(preferred);
    if (!alternate) return;
    // Same destination as the current page means there is nothing to do.
    if (alternate.href === window.location.href.split('#')[0]) return;
    window.location.replace(alternate.href + window.location.hash);
  })();

  /* ── Navigation policy ──────────────────────────────────────────
   * A preview renders one page, and the frame itself may never leave it:
   * following a link in place would replace the document with whatever the
   * host app serves at that path, which is how an authoring surface loses its
   * content. So a link that stays inside the website is reported to the host,
   * which owns what happens next — opening the neighbouring page's preview, or
   * saying that an address leads nowhere — and an external link opens beside
   * the preview instead of replacing it. Same-page anchors are not touched:
   * they scroll, here, as they do everywhere. `mailto:` and `tel:` are the
   * browser's business and are left alone.
   */
  (function initNavigationPolicy() {
    if (IS_PUBLIC) return;
    doc.addEventListener('click', function (event) {
      if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
      var link = event.target.closest ? event.target.closest('a[href]') : null;
      if (!link || link.hasAttribute('data-nc-locale')) return;
      var href = link.getAttribute('href') || '';
      if (href === '' || href.charAt(0) === '#') return;
      var url;
      try { url = new URL(href, doc.baseURI); } catch (e) { return; }
      if (url.protocol === 'mailto:' || url.protocol === 'tel:') return;
      if (isSamePage(url) && url.hash) return;
      event.preventDefault();
      if (!isInternal(url)) {
        window.open(url.href, '_blank', 'noopener');
        return;
      }
      notifyHost('nc:navigate', {
        href: url.href,
        pathname: url.pathname,
        search: url.search,
        hash: url.hash,
      });
    });
  })();

  /* ── What the host asks for ─────────────────────────────────
   * An authoring surface owns the address this document is shown at, so the
   * fragment of that address is something only the host knows — a preview
   * opened at `…/preview/<page>#events` has to land on `#events` although the
   * frame's own URL says `about:srcdoc`. It asks here, and the request is
   * served by the page's own scroll owner rather than by the host reaching
   * into the document.
   */
  (function initHostRequests() {
    if (IS_PUBLIC || window.parent === window) return;
    window.addEventListener('message', function (event) {
      var data = event.data;
      if (!data || data.__ncCmd !== true || data.type !== 'nc:showAnchor') return;
      showAnchor(data.detail && data.detail.hash);
    });
  })();

  /* ── Reveal on scroll ───────────────────────────────────────── */
  (function initReveal() {
    var targets = all('[data-nc-reveal], [data-nc-underline]').filter(function (el) {
      return el.getAttribute('data-nc-reveal') !== 'words';
    });
    if (!targets.length || reduceMotion || !('IntersectionObserver' in window)) return;

    all('[data-nc-reveal-stagger]').forEach(function (parent) {
      var step = parseInt(parent.getAttribute('data-nc-reveal-stagger'), 10) || 100;
      var index = 0;
      Array.prototype.forEach.call(parent.children, function (child) {
        var target = child.hasAttribute('data-nc-reveal') ? child : child.querySelector('[data-nc-reveal]');
        if (target && !target.hasAttribute('data-nc-reveal-delay')) target.style.transitionDelay = Math.min(index * step, 900) + 'ms';
        index++;
      });
    });

    var viewport = window.innerHeight || root.clientHeight;
    var pending = targets.filter(function (el) {
      var rect = el.getBoundingClientRect();
      var eager = el.hasAttribute('data-nc-reveal-onload');
      if (!eager && rect.top <= viewport * 0.88) return false;
      el.setAttribute('data-nc-reveal-state', 'pending');
      var delay = el.getAttribute('data-nc-reveal-delay');
      if (delay) el.style.transitionDelay = delay + 'ms';
      return true;
    });
    if (!pending.length) return;
    // Commit the pending styles before observing, so the first reveal animates.
    void root.offsetHeight;

    var observer = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (!entry.isIntersecting) return;
        entry.target.setAttribute('data-nc-reveal-state', 'revealed');
        observer.unobserve(entry.target);
      });
    }, { rootMargin: '0px 0px -12% 0px', threshold: 0.01 });
    pending.forEach(function (el) { observer.observe(el); });
  })();

  /* ── Word-by-word reveal, scrubbed by scroll ────────────────── */
  (function initWordReveal() {
    var blocks = all('[data-nc-reveal="words"]');
    if (!blocks.length) return;
    blocks.forEach(function (block) {
      if (block.querySelector('[data-nc-word]')) return;
      var text = block.textContent.replace(/\s+/g, ' ').trim();
      if (!text) return;
      block.textContent = '';
      text.split(' ').forEach(function (word, index) {
        if (index > 0) block.appendChild(doc.createTextNode(' '));
        var span = doc.createElement('span');
        span.setAttribute('data-nc-word', '');
        span.textContent = word;
        block.appendChild(span);
      });
    });
    if (reduceMotion) {
      all('[data-nc-word]').forEach(function (word) { word.setAttribute('data-nc-word-revealed', ''); });
      return;
    }
    // An opening headline (data-nc-reveal-onload) is read before anyone
    // scrolls: its words write themselves in once, on load, instead of
    // waiting for a scroll position that may never come.
    var scrubbed = blocks.filter(function (block) {
      if (!block.hasAttribute('data-nc-reveal-onload')) return true;
      all('[data-nc-word]', block).forEach(function (word, index) {
        window.setTimeout(function () { word.setAttribute('data-nc-word-revealed', ''); }, 120 + Math.min(index * 70, 1400));
      });
      return false;
    });
    if (!scrubbed.length) return;
    function update() {
      var viewport = window.innerHeight || root.clientHeight;
      scrubbed.forEach(function (block) {
        var rect = block.getBoundingClientRect();
        var start = viewport * 0.8;
        var end = viewport * 0.4;
        var progress = (start - rect.top) / Math.max(1, (start - end) + rect.height);
        progress = Math.max(0, Math.min(1, progress));
        var words = all('[data-nc-word]', block);
        words.forEach(function (word, index) {
          if (progress > index / words.length) word.setAttribute('data-nc-word-revealed', '');
          else word.removeAttribute('data-nc-word-revealed');
        });
      });
    }
    window.addEventListener('scroll', update, { passive: true });
    window.addEventListener('resize', update);
    update();
  })();

  /* ── Counters ───────────────────────────────────────────────── */
  (function initCounters() {
    var counters = all('[data-nc-counter]');
    if (!counters.length) return;
    function run(el) {
      var match = /^(\D*)(\d[\d.,]*)(.*)$/.exec(el.textContent.trim());
      if (!match || reduceMotion) return;
      var prefix = match[1], suffix = match[3], final = prefix + match[2] + suffix;
      var target = parseFloat(match[2].replace(/\./g, '').replace(',', '.'));
      var decimals = (match[2].split(/[.,]/)[1] || '').length;
      var start = null, duration = 2000, done = false;
      function settle() { if (!done) { done = true; el.textContent = final; } }
      function frame(now) {
        if (done) return;
        if (start === null) start = now;
        var t = Math.min(1, (now - start) / duration);
        var eased = t === 1 ? 1 : 1 - Math.pow(2, -10 * t);
        el.textContent = prefix + (target * eased).toFixed(decimals) + suffix;
        if (t < 1) window.requestAnimationFrame(frame); else settle();
      }
      window.requestAnimationFrame(frame);
      // A backgrounded tab throttles animation frames; the number must never be
      // left mid-count, so the final value is written regardless.
      window.setTimeout(settle, duration + 500);
    }
    if (!('IntersectionObserver' in window) || reduceMotion) return;
    var observer = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (!entry.isIntersecting) return;
        run(entry.target);
        observer.unobserve(entry.target);
      });
    }, { rootMargin: '0px 0px -10% 0px' });
    counters.forEach(function (el) { observer.observe(el); });
  })();

  /* ── Morphing words ─────────────────────────────────────────── */
  (function initMorph() {
    all('[data-nc-morph-words]').forEach(function (el) {
      var words;
      try { words = JSON.parse(el.getAttribute('data-nc-morph-words') || '[]'); } catch (e) { words = []; }
      if (!Array.isArray(words) || words.length < 2) return;
      var index = Math.max(0, words.indexOf(el.textContent.trim()));
      el.style.display = 'inline-block';
      if (!reduceMotion) el.style.transition = 'opacity .4s ease, transform .4s ease';
      window.setInterval(function () {
        if (reduceMotion) {
          index = (index + 1) % words.length;
          el.textContent = words[index];
          return;
        }
        el.style.opacity = '0';
        el.style.transform = 'translateY(-20px)';
        var swap = function () {
          index = (index + 1) % words.length;
          el.textContent = words[index];
          el.style.transition = 'none';
          el.style.transform = 'translateY(20px)';
          void el.offsetHeight;
          el.style.transition = 'opacity .4s ease, transform .4s ease';
          el.style.opacity = '1';
          el.style.transform = 'translateY(0)';
        };
        // The word is never left invisible: whichever timer runs first swaps it
        // back in, and the second call is a no-op on an already visible word.
        window.setTimeout(swap, 400);
      }, 3000);
    });
  })();

  /* ── Scroll state (e.g. a header that changes once the page moved) ── */
  (function initScrollState() {
    var elements = all('[data-nc-scroll-state]');
    if (!elements.length) return;
    function update() {
      var y = window.pageYOffset || root.scrollTop;
      elements.forEach(function (el) {
        var threshold = parseInt(el.getAttribute('data-nc-scroll-threshold'), 10) || 80;
        if (y > threshold) el.setAttribute('data-nc-scrolled', ''); else el.removeAttribute('data-nc-scrolled');
      });
    }
    window.addEventListener('scroll', update, { passive: true });
    update();
  })();

  /* ── Smooth (inertia) scrolling and eased anchor navigation ── */
  (function initSmoothScroll() {
    var host = doc.querySelector('[data-nc-smooth-scroll]');
    if (!host) return;
    // A page that also ships the motion runtime has one scroll owner: its
    // Lenis instance drives wheel inertia and anchor navigation, so this
    // runtime's own versions of both stand down.
    var motion = window.__ncMotion;
    if (motion && typeof motion.handlesScroll === 'function' && motion.handlesScroll()) return;
    var finePointer = matches('(pointer: fine)');
    var easeOutExpo = function (t) { return t === 1 ? 1 : 1 - Math.pow(2, -10 * t); };

    function maxScroll() { return Math.max(0, root.scrollHeight - window.innerHeight); }
    function offsetFor(target) {
      var margin = parseFloat(window.getComputedStyle(target).scrollMarginTop) || 0;
      return Math.max(0, Math.min(maxScroll(), target.getBoundingClientRect().top + window.pageYOffset - margin));
    }

    // Eased anchor navigation keeps the URL and the history in sync.
    var tween = null;
    function scrollToPosition(to, duration) {
      var from = window.pageYOffset;
      var start = null, done = false;
      if (tween) window.cancelAnimationFrame(tween);
      inertia.sync(to);
      function settle() {
        if (done) return;
        done = true;
        if (tween) { window.cancelAnimationFrame(tween); tween = null; }
        window.scrollTo(0, to);
        inertia.sync(to);
      }
      function frame(now) {
        if (done) return;
        if (start === null) start = now;
        var t = Math.min(1, (now - start) / duration);
        var y = from + (to - from) * easeOutExpo(t);
        window.scrollTo(0, y);
        inertia.sync(y);
        if (t < 1) tween = window.requestAnimationFrame(frame); else { tween = null; done = true; }
      }
      tween = window.requestAnimationFrame(frame);
      // Animation frames do not run in a hidden or throttled tab. A link must
      // still arrive at its target, so the destination is set either way.
      window.setTimeout(settle, duration + 200);
    }
    // From here on this behaviour owns the scroll position, so a jump asked for
    // from outside the document uses the same offsets an anchor click does.
    jumpToElement = function (target) {
      var to = offsetFor(target);
      window.scrollTo(0, to);
      inertia.sync(to);
    };

    doc.addEventListener('click', function (event) {
      if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
      var link = event.target.closest ? event.target.closest('a[href]') : null;
      if (!link) return;
      var url;
      try { url = new URL(link.getAttribute('href'), doc.baseURI); } catch (e) { return; }
      if (!url.hash || !isSamePage(url)) return;
      var target = doc.getElementById(decodeURIComponent(url.hash.slice(1)));
      if (!target) return;
      event.preventDefault();
      // A preview document may have an opaque or `about:srcdoc` URL, where
      // writing history throws. Scrolling is the part that matters; the address
      // is only worth updating where there is one.
      if (IS_PUBLIC && window.history && window.history.pushState) {
        try { window.history.pushState(null, '', url.hash); } catch (e) { /* not addressable here */ }
      }
      if (reduceMotion) { window.scrollTo(0, offsetFor(target)); inertia.sync(offsetFor(target)); return; }
      scrollToPosition(offsetFor(target), 1200);
    });
    window.addEventListener('hashchange', function () {
      var target = window.location.hash ? doc.getElementById(decodeURIComponent(window.location.hash.slice(1))) : null;
      if (target) { window.scrollTo(0, offsetFor(target)); inertia.sync(offsetFor(target)); }
    });

    // Inertia for wheel input only: touch, keyboard and the scrollbar stay native.
    var inertia = { sync: function () {} };
    if (reduceMotion || !finePointer) return;
    var lerp = parseFloat(host.getAttribute('data-nc-smooth-scroll')) || 0.1;
    var target = window.pageYOffset, current = target, running = false, ownScroll = false;
    inertia.sync = function (y) { target = current = y; };

    function scrollableAncestor(node) {
      while (node && node !== doc.body && node !== root) {
        if (node.nodeType === 1) {
          var style = window.getComputedStyle(node);
          if (/(auto|scroll)/.test(style.overflowY) && node.scrollHeight > node.clientHeight + 1) return node;
        }
        node = node.parentNode;
      }
      return null;
    }
    function frame() {
      current += (target - current) * lerp;
      if (Math.abs(target - current) < 0.5) { current = target; running = false; }
      ownScroll = true;
      window.scrollTo(0, current);
      ownScroll = false;
      if (running) window.requestAnimationFrame(frame);
    }
    window.addEventListener('wheel', function (event) {
      if (event.ctrlKey || event.defaultPrevented) return;
      var inner = scrollableAncestor(event.target);
      if (inner) {
        var down = event.deltaY > 0;
        var canScroll = down ? inner.scrollTop + inner.clientHeight < inner.scrollHeight - 1 : inner.scrollTop > 0;
        if (canScroll) return;
      }
      event.preventDefault();
      if (tween) { window.cancelAnimationFrame(tween); tween = null; }
      var delta = event.deltaY * (event.deltaMode === 1 ? 16 : event.deltaMode === 2 ? window.innerHeight : 1);
      if (!running) { target = current = window.pageYOffset; }
      target = Math.max(0, Math.min(maxScroll(), target + delta));
      if (!running) { running = true; window.requestAnimationFrame(frame); }
    }, { passive: false });
    window.addEventListener('scroll', function () {
      if (!ownScroll && !running && !tween) target = current = window.pageYOffset;
    }, { passive: true });
    window.addEventListener('popstate', function () { running = false; target = current = window.pageYOffset; });
  })();

  /* ── Text filter (e.g. searching a long menu) ───────────────────
   * The input names a container by id. Every [data-nc-filter-item] inside it
   * is matched against the query (its text, or data-nc-filter-text); items
   * that do not match are hidden with the `hidden` attribute, a
   * [data-nc-filter-group] with no visible item hides with them, and a
   * [data-nc-filter-empty] element shows when nothing matched. Nothing is
   * hidden until the visitor types, so the page reads in full without it.
   *
   * Keeping the reader's place. Filtering takes most of a long container away
   * in one keystroke; left alone, the page shortens under the reader and the
   * hits end up above the viewport — or, where the browser anchors scrolling
   * (and Safari does not), somewhere else entirely. So once the reader has
   * scrolled into the container, every change puts its top back on the reading
   * line: its own `scroll-margin-top` (what a jump to it would use), else just
   * under the field. Clearing the query returns to where the reader was before
   * the first keystroke. A container whose top is still below the line is left
   * where it is: nothing moves for a reader who has not scrolled into it.
   * Each change is announced as `nc:filter` on the container, so a scrollspy
   * over its sections can follow. */
  (function initFilter() {
    var inputs = all('input[data-nc-filter]');
    if (!inputs.length) return;
    function normalize(text) {
      var s = String(text || '').toLowerCase();
      try { s = s.normalize('NFD').replace(/[̀-ͯ]/g, ''); } catch (e) { /* older engines */ }
      return s.replace(/\s+/g, ' ').trim();
    }
    inputs.forEach(function (input) {
      var container = doc.getElementById(input.getAttribute('data-nc-filter'));
      if (!container) return;
      var items = all('[data-nc-filter-item]', container);
      var groups = all('[data-nc-filter-group]', container);
      var empty = all('[data-nc-filter-empty]', container);
      var counts = all('[data-nc-filter-count]');
      var cache = items.map(function (item) { return normalize(item.getAttribute('data-nc-filter-text') || item.textContent); });
      var timer = null;
      // The position before the first keystroke, to return to when the query is cleared.
      var before = null;
      // This runtime puts the reader back itself; the browser's own anchoring would move the page a second time.
      container.style.overflowAnchor = 'none';

      function scrollY() { return window.pageYOffset || root.scrollTop || 0; }
      function scrollToY(y) {
        y = Math.max(0, Math.round(y));
        var motion = window.__ncMotion;
        if (motion && typeof motion.handlesScroll === 'function' && motion.handlesScroll()) {
          // The inertia instance measures the page again first: it just changed height.
          if (motion.lenis && typeof motion.lenis.resize === 'function') motion.lenis.resize();
          motion.scrollTo(y, { immediate: true });
          return;
        }
        window.scrollTo(0, y);
      }
      function readingLine() {
        var margin = parseFloat(window.getComputedStyle(container).scrollMarginTop) || 0;
        if (margin > 0) return margin;
        var field = input.getBoundingClientRect();
        return field.bottom > 0 ? field.bottom + 16 : 16;
      }
      function apply() {
        var terms = normalize(input.value).split(' ').filter(Boolean);
        var active = terms.length > 0;
        var wasActive = container.hasAttribute('data-nc-filter-active');
        if (active && !wasActive) before = scrollY();
        var matched = 0;
        items.forEach(function (item, i) {
          var hit = !active || terms.every(function (term) { return cache[i].indexOf(term) !== -1; });
          item.hidden = !hit;
          if (hit) matched++;
        });
        groups.forEach(function (group) {
          var visible = all('[data-nc-filter-item]', group).some(function (item) { return !item.hidden; });
          group.hidden = active && !visible;
          if (active && visible) group.setAttribute('data-nc-filter-matched', ''); else group.removeAttribute('data-nc-filter-matched');
        });
        empty.forEach(function (el) { el.hidden = !(active && matched === 0); });
        counts.forEach(function (el) { el.textContent = String(matched); });
        if (active) container.setAttribute('data-nc-filter-active', ''); else container.removeAttribute('data-nc-filter-active');
        input.setAttribute('aria-describedby', input.getAttribute('aria-describedby') || '');

        if (!active && wasActive && before !== null) {
          scrollToY(before);
          before = null;
        } else if (active) {
          var line = readingLine();
          var top = container.getBoundingClientRect().top;
          if (top < line - 1) scrollToY(scrollY() + top - line);
        }
        var event;
        try { event = new CustomEvent('nc:filter', { bubbles: true, detail: { active: active, matched: matched } }); } catch (e) { event = null; }
        if (event) container.dispatchEvent(event);
      }
      input.addEventListener('input', function () {
        if (timer) window.clearTimeout(timer);
        timer = window.setTimeout(apply, 60);
      });
      input.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && input.value) { input.value = ''; apply(); }
      });
      input.addEventListener('search', apply);
      if (input.value) apply();
    });
  })();

  /* ── Search toggle (a search field that takes a control's place) ──
   * A narrow viewport has one row for a navigation and no second row to spare,
   * so the search field takes the row over instead of appearing under it: the
   * button reveals the panel it names, hides whatever the panel replaces, and
   * turns into the control that closes it again.
   *
   * The panel is authored over what it replaces, and what it replaces keeps its
   * space — it goes invisible rather than away — so the row is exactly as tall
   * with the search open as without it and nothing under the sticky area moves.
   *
   * Each state is expressed the way the rest of the module expresses collapsed
   * content: the `hidden` class on the panel, so a breakpoint may still show it
   * (a wide viewport shows search and navigation at once and never needs the
   * button), the `hidden` attribute on what is replaced and on the two icons.
   *
   * Closing empties the field and lets the filter re-run, because a query that
   * is still narrowing the page while its input is out of sight is a trap. */
  (function initSearchToggle() {
    var buttons = all('[data-nc-search-toggle]');
    if (!buttons.length) return;
    buttons.forEach(function (button) {
      var panel = doc.getElementById(button.getAttribute('data-nc-search-toggle'));
      if (!panel) return;
      var scope = panel.parentNode && panel.parentNode.nodeType === 1 ? panel.parentNode : doc;
      var replaced = all('[data-nc-search-replaced]', scope);
      var icons = all('[data-nc-search-icon]', button);
      var input = panel.querySelector('input');
      var open = false;

      function paint() {
        panel.classList.toggle('hidden', !open);
        // Covered, not removed: `hidden` would take the element out of the
        // layout and the row would change height under the sticky area. The
        // runtime stylesheet turns this into `visibility: hidden`, which keeps
        // the box while taking it out of reach of the eye, the cursor, the tab
        // order and the accessibility tree alike.
        replaced.forEach(function (el) {
          if (open) el.setAttribute('data-nc-search-covered', ''); else el.removeAttribute('data-nc-search-covered');
        });
        icons.forEach(function (icon) {
          // The content attribute, not the `hidden` property: an icon is an
          // <svg>, and SVGElement has no such property to set.
          var away = (icon.getAttribute('data-nc-search-icon') === 'close') !== open;
          if (away) icon.setAttribute('hidden', 'hidden'); else icon.removeAttribute('hidden');
        });
        button.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (open) button.setAttribute('data-nc-search-open', ''); else button.removeAttribute('data-nc-search-open');
      }

      /** Empty the field and let whatever listens to it (the filter) react. */
      function clear() {
        if (!input || input.value === '') return;
        input.value = '';
        input.dispatchEvent(new Event('input', { bubbles: true }));
      }

      function show() {
        open = true;
        paint();
        // The panel sits in a sticky row: focusing it must not move the page.
        if (input) { try { input.focus({ preventScroll: true }); } catch (e) { input.focus(); } }
      }

      function hide(restoreFocus) {
        open = false;
        clear();
        paint();
        if (restoreFocus) { try { button.focus({ preventScroll: true }); } catch (e) { button.focus(); } }
      }

      button.setAttribute('aria-controls', panel.id);
      paint();

      /** Whether the control is on screen at all; a breakpoint may take it away. */
      function offered() { return button.getClientRects().length > 0; }

      button.addEventListener('click', function (event) {
        event.preventDefault();
        if (!offered()) return;
        if (open) hide(true); else show();
      });

      /*
       * Escape, read before anything else has handled it: a query is what the
       * reader most likely wants gone, so the first press clears the field and
       * only the next one gives the row back to the navigation.
       */
      panel.addEventListener('keydown', function (event) {
        if (event.key !== 'Escape' && event.key !== 'Esc') return;
        if (input && input.value !== '') clear(); else if (open) hide(true);
      }, true);

      /*
       * A viewport wide enough to hide the button shows the panel by its own
       * stylesheet; the behaviour steps aside there rather than leaving what
       * it replaced hidden behind a control nobody can reach.
       */
      window.addEventListener('resize', function () {
        if (!open || offered()) return;
        open = false;
        paint();
      });
    });
  })();

  /* ── Scrollspy (a category navigation that follows the reader) ──
   * Links inside the host point at sections by hash. The link whose section
   * is closest above the reading line carries data-nc-scrollspy-active and
   * aria-current="location", and is kept in view inside a scrolling host. */
  (function initScrollspy() {
    var hosts = all('[data-nc-scrollspy]');
    if (!hosts.length) return;

    /*
     * The box the links actually scroll in.
     *
     * The host is where the author declared the behaviour — a <nav> — while
     * the overflowing track is usually an inner element, because the nav also
     * carries the layout that sits next to a search field. Looking for the
     * innermost scrollable box between a link and the host finds either
     * spelling, so an author never has to put the hook on the scroller itself.
     */
    function trackFor(host, link) {
      var node = link;
      while (node && node !== host.parentNode) {
        if (node.nodeType === 1 && /(auto|scroll)/.test(window.getComputedStyle(node).overflowX)) return node;
        node = node.parentNode;
      }
      return null;
    }

    hosts.forEach(function (host) {
      var links = all('a[href*="#"]', host).map(function (link) {
        var hash = link.getAttribute('href').split('#')[1];
        var target = hash ? doc.getElementById(decodeURIComponent(hash)) : null;
        return target ? { link: link, target: target } : null;
      }).filter(Boolean);
      if (!links.length) return;
      var offset = parseInt(host.getAttribute('data-nc-scrollspy-offset'), 10);
      if (isNaN(offset)) offset = Math.round(window.innerHeight * 0.3);
      var current = null;

      /*
       * Following the reader inside the navigation itself.
       *
       * Where the links are laid out in a scrolling track — the horizontal
       * strip a narrow viewport gets — the active link is brought to the
       * middle of that track, so the reader can always see where they are and
       * what comes next. Only the track moves: the page's own scroll position
       * is what put the link into this state in the first place, and moving it
       * again would fight the reader.
       *
       * Panning the strip by hand is a deliberate act of looking ahead, so it
       * wins for a moment; choosing a category from it is not, and hands the
       * strip straight back.
       */
      var HAND_OVER_MS = 1500;
      var handedOverUntil = 0;
      function releaseTrack() { handedOverUntil = Date.now() + HAND_OVER_MS; }
      links.forEach(function (entry) {
        entry.link.addEventListener('click', function () { handedOverUntil = 0; });
      });
      var trackBound = null;
      function bindTrack(track) {
        if (!track || track === trackBound) return;
        trackBound = track;
        ['wheel', 'touchstart', 'pointerdown'].forEach(function (type) {
          track.addEventListener(type, releaseTrack, { passive: true });
        });
      }

      function follow(link) {
        var track = trackFor(host, link);
        bindTrack(track);
        if (!track || !track.scrollTo) return;
        // A track that does not overflow has nothing to reveal (the upright
        // list a wide viewport gets is exactly that case).
        var slack = track.scrollWidth - track.clientWidth;
        if (slack <= 1) return;
        if (Date.now() < handedOverUntil) return;
        var rect = link.getBoundingClientRect();
        var box = track.getBoundingClientRect();
        var left = track.scrollLeft + (rect.left - box.left - track.clientLeft) - (track.clientWidth - rect.width) / 2;
        left = Math.max(0, Math.min(slack, left));
        // Already where it belongs: scrolling again would only jitter.
        if (Math.abs(left - track.scrollLeft) < 2) return;
        track.scrollTo({ left: left, behavior: reduceMotion ? 'auto' : 'smooth' });
      }

      /*
       * Sections a filter took away have no box: their top reads 0, which
       * would make the first of them "the one in view". They never count, and
       * their links say so (data-nc-scrollspy-hidden) for a navigation that
       * wants to list only what is left. While a filter is narrowing the
       * sections down there is no reading position to report at all — the
       * reader is looking at hits, not at a place in the list — so no link is
       * marked until the query is cleared.
       */
      function rendered(el) { return el.getClientRects().length > 0; }
      function clearCurrent() {
        if (!current) return;
        current = null;
        links.forEach(function (entry) { entry.link.removeAttribute('data-nc-scrollspy-active'); entry.link.removeAttribute('aria-current'); });
      }
      function update() {
        var best = null;
        var bottom = window.innerHeight + (window.pageYOffset || root.scrollTop);
        var docHeight = Math.max(doc.body.scrollHeight, root.scrollHeight);
        var filtering = false;
        links.forEach(function (entry) {
          if (rendered(entry.target)) entry.link.removeAttribute('data-nc-scrollspy-hidden');
          else entry.link.setAttribute('data-nc-scrollspy-hidden', '');
          if (entry.target.closest && entry.target.closest('[data-nc-filter-active]')) filtering = true;
        });
        if (filtering) { clearCurrent(); return; }
        links.forEach(function (entry) {
          if (!rendered(entry.target)) return;
          var top = entry.target.getBoundingClientRect().top;
          if (top - offset <= 0 && (!best || top > best.top)) best = { entry: entry, top: top };
        });
        if (!best) best = { entry: links[0], top: 0 };
        // At the very end of the page the last section wins even when short.
        if (bottom >= docHeight - 2) best = { entry: links[links.length - 1], top: 0 };
        if (best.entry === current) return;
        current = best.entry;
        links.forEach(function (entry) {
          var active = entry === current;
          if (active) { entry.link.setAttribute('data-nc-scrollspy-active', ''); entry.link.setAttribute('aria-current', 'location'); }
          else { entry.link.removeAttribute('data-nc-scrollspy-active'); entry.link.removeAttribute('aria-current'); }
        });
        follow(current.link);
      }
      var ticking = false;
      function schedule() {
        if (ticking) return;
        ticking = true;
        window.requestAnimationFrame(function () { ticking = false; update(); });
      }
      window.addEventListener('scroll', schedule, { passive: true });
      window.addEventListener('resize', schedule);
      // A filter over the sections changes what is there without any scrolling.
      doc.addEventListener('nc:filter', schedule);
      update();
    });
  })();

  /* ── Lightbox (a gallery link opens its image in an overlay) ────
   * Links sharing a data-nc-lightbox value form one sequence. The overlay is
   * a <dialog> the runtime creates once: Escape and the backdrop close it,
   * arrow keys move through the sequence, focus returns to the opener. The
   * caption is data-nc-lightbox-caption or the linked image's alt text. */
  (function initLightbox() {
    var links = all('a[data-nc-lightbox][href]');
    if (!links.length || typeof HTMLDialogElement === 'undefined') return;
    var dialog = null, image = null, caption = null, counter = null, prev = null, next = null;
    var group = [], index = 0, opener = null;
    function build() {
      dialog = doc.createElement('dialog');
      dialog.setAttribute('data-nc-lightbox-dialog', '');
      dialog.setAttribute('aria-label', 'Bildansicht');
      dialog.innerHTML =
        '<figure data-nc-lightbox-figure><img data-nc-lightbox-image alt=""><figcaption data-nc-lightbox-caption></figcaption></figure>' +
        '<button type="button" data-nc-lightbox-close aria-label="Schließen">&#215;</button>' +
        '<button type="button" data-nc-lightbox-prev aria-label="Vorheriges Bild">&#8249;</button>' +
        '<button type="button" data-nc-lightbox-next aria-label="Nächstes Bild">&#8250;</button>' +
        '<span data-nc-lightbox-counter aria-live="polite"></span>';
      doc.body.appendChild(dialog);
      image = dialog.querySelector('[data-nc-lightbox-image]');
      caption = dialog.querySelector('[data-nc-lightbox-caption]');
      counter = dialog.querySelector('[data-nc-lightbox-counter]');
      prev = dialog.querySelector('[data-nc-lightbox-prev]');
      next = dialog.querySelector('[data-nc-lightbox-next]');
      dialog.querySelector('[data-nc-lightbox-close]').addEventListener('click', function () { dialog.close(); });
      prev.addEventListener('click', function () { show(index - 1); });
      next.addEventListener('click', function () { show(index + 1); });
      dialog.addEventListener('click', function (event) { if (event.target === dialog) dialog.close(); });
      dialog.addEventListener('keydown', function (event) {
        if (event.key === 'ArrowLeft') { event.preventDefault(); show(index - 1); }
        if (event.key === 'ArrowRight') { event.preventDefault(); show(index + 1); }
      });
      dialog.addEventListener('close', function () {
        root.removeAttribute('data-nc-lightbox-open');
        if (opener && opener.focus) opener.focus();
      });
    }
    function show(i) {
      if (!group.length) return;
      index = (i + group.length) % group.length;
      var link = group[index];
      var img = link.querySelector('img');
      image.src = link.getAttribute('href');
      image.alt = (img && img.getAttribute('alt')) || '';
      var text = link.getAttribute('data-nc-lightbox-caption') || (img && img.getAttribute('alt')) || '';
      caption.textContent = text;
      caption.hidden = !text;
      counter.textContent = group.length > 1 ? (index + 1) + ' / ' + group.length : '';
      prev.hidden = next.hidden = group.length < 2;
    }
    links.forEach(function (link) {
      link.addEventListener('click', function (event) {
        if (event.defaultPrevented || event.metaKey || event.ctrlKey || event.shiftKey) return;
        event.preventDefault();
        if (!dialog) build();
        var key = link.getAttribute('data-nc-lightbox');
        group = links.filter(function (other) { return other.getAttribute('data-nc-lightbox') === key; });
        opener = link;
        show(group.indexOf(link));
        root.setAttribute('data-nc-lightbox-open', '');
        dialog.showModal();
      });
    });
  })();

  /* ── Scroll steps (previous / next beside a sideways list) ──────
   * A sideways list — a reel of projects or pictures — scrolls by itself:
   * touch, wheel, keyboard and its own scrollbar move it, and its snap
   * points settle it on an item. The two buttons that step through it are
   * an enhancement on top: they are authored hidden, name the list they
   * move (`aria-controls`) and carry their words in the page's language, so
   * without this behaviour nothing shows and nothing is missing. Here they
   * are shown while the list actually overflows (a list that became a grid
   * on a wide screen has nothing to step through), move it by one item,
   * and say at either end that there is no further to go — with
   * `aria-disabled` rather than `disabled`, so the button that was just
   * pressed keeps the keyboard focus. */
  (function initScrollSteps() {
    var buttons = all('button[data-nc-scroll-step][aria-controls]');
    if (!buttons.length) return;
    var lists = [];
    function entryFor(track) {
      for (var i = 0; i < lists.length; i++) if (lists[i].track === track) return lists[i];
      var entry = { track: track, buttons: [] };
      lists.push(entry);
      return entry;
    }
    function backwards(button) { return button.getAttribute('data-nc-scroll-step') === 'previous'; }
    /** One item's width with its gap: the distance from one item to the next. */
    function stepOf(track) {
      var items = track.children;
      if (items.length > 1) {
        var distance = Math.abs(items[1].offsetLeft - items[0].offsetLeft);
        if (distance > 0) return distance;
      }
      return Math.max(1, track.clientWidth * 0.8);
    }
    function paint(entry) {
      var track = entry.track;
      var slack = track.scrollWidth - track.clientWidth;
      var position = Math.abs(track.scrollLeft);
      entry.buttons.forEach(function (button) {
        button.hidden = slack <= 1;
        var end = backwards(button) ? position <= 1 : position >= slack - 1;
        button.setAttribute('aria-disabled', end ? 'true' : 'false');
      });
    }
    buttons.forEach(function (button) {
      var track = doc.getElementById(button.getAttribute('aria-controls') || '');
      if (!track) return;
      entryFor(track).buttons.push(button);
      button.addEventListener('click', function (event) {
        event.preventDefault();
        if (button.getAttribute('aria-disabled') === 'true') return;
        track.scrollBy({ left: (backwards(button) ? -1 : 1) * stepOf(track), behavior: reduceMotion ? 'auto' : 'smooth' });
      });
    });
    var ticking = false;
    function schedule() {
      if (ticking) return;
      ticking = true;
      window.requestAnimationFrame(function () { ticking = false; lists.forEach(paint); });
    }
    lists.forEach(function (entry) {
      entry.track.addEventListener('scroll', schedule, { passive: true });
      paint(entry);
    });
    // Pictures arriving late change how far a list reaches.
    window.addEventListener('resize', schedule);
    window.addEventListener('load', schedule);
  })();
})();
