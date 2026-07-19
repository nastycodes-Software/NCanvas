<?php

declare(strict_types=1);

namespace NCanvas\Engine\Forms;

/**
 * The public browser runtime for managed forms.
 *
 * It is declarative-model driven: it reads the JSON model the renderer emitted,
 * evaluates the same condition primitives the server evaluates, and never
 * executes author-supplied code. Its client-side validation exists to give fast
 * feedback — the server re-validates everything and its response is what decides
 * whether a submission succeeded.
 *
 * The script is idempotent and self-guarding, so emitting it once per rendered
 * document (or accidentally twice) is safe.
 */
final class FormRuntime
{
    public static function script(): string
    {
        return '<script data-nc-form-runtime>' . self::JS . '</script>';
    }

    private const JS = <<<'JS'
(function () {
  'use strict';
  if (window.__ncFormsRuntime) { window.__ncFormsRuntime.scan(); return; }

  function isEmpty(value) {
    if (value === null || value === undefined || value === false) return true;
    if (Array.isArray(value)) return value.length === 0;
    return String(value).trim() === '';
  }
  function asString(value) {
    if (value === true) return '1';
    if (value === false || value === null || value === undefined) return '';
    return String(value);
  }
  function toNumber(value) {
    if (typeof value === 'number') return value;
    var text = asString(value).trim();
    if (text === '') return null;
    if (!isNaN(Number(text))) return Number(text);
    var parsed = Date.parse(text);
    return isNaN(parsed) ? null : parsed;
  }
  function listAware(actual, predicate) {
    if (Array.isArray(actual)) return actual.some(function (item) { return predicate(asString(item)); });
    return predicate(asString(actual));
  }
  function evaluateCondition(actual, operator, expected) {
    switch (operator) {
      case 'is_empty': return isEmpty(actual);
      case 'is_not_empty': return !isEmpty(actual);
      case 'is_checked': return actual === true || Array.isArray(actual) ? (Array.isArray(actual) ? actual.length > 0 : true) : ['1', 'true', 'on', 'yes'].indexOf(asString(actual).toLowerCase()) !== -1;
      case 'is_not_checked': return !evaluateCondition(actual, 'is_checked', null);
      case 'equals': return listAware(actual, function (item) { return item === asString(expected); });
      case 'not_equals': return !listAware(actual, function (item) { return item === asString(expected); });
      case 'contains': return asString(expected) !== '' && listAware(actual, function (item) { return item.toLowerCase().indexOf(asString(expected).toLowerCase()) !== -1; });
      case 'not_contains': return !(asString(expected) !== '' && listAware(actual, function (item) { return item.toLowerCase().indexOf(asString(expected).toLowerCase()) !== -1; }));
      case 'one_of': return Array.isArray(expected) && listAware(actual, function (item) { return expected.map(asString).indexOf(item) !== -1; });
      case 'greater_than': { var a = toNumber(actual), b = toNumber(expected); return a !== null && b !== null && a > b; }
      case 'less_than': { var c = toNumber(actual), d = toNumber(expected); return c !== null && d !== null && c < d; }
      default: return false;
    }
  }
  function matchesGroup(group, values) {
    if (!group || !Array.isArray(group.conditions) || group.conditions.length === 0) return true;
    var mode = group.operator === 'any' ? 'any' : 'all';
    for (var i = 0; i < group.conditions.length; i++) {
      var condition = group.conditions[i];
      var result = evaluateCondition(values[condition.field], condition.operator, condition.value);
      if (mode === 'any' && result) return true;
      if (mode === 'all' && !result) return false;
    }
    return mode === 'all';
  }

  // ── Proof of work ────────────────────────────────────────────
  // A deployed form asks its own server for a signed ticket before it is
  // allowed to submit, and the ticket may carry a small puzzle: find a number
  // whose SHA-256, prefixed by the ticket's nonce, starts with N zero bits.
  //
  // It is a cost multiplier, not a security boundary, and it is described as
  // one. A browser does it once, in the background, while somebody is typing —
  // tens of milliseconds. A script posting to a hundred thousand forms pays it
  // every single time, in parallel, which is the part that hurts.
  //
  // SHA-256 is implemented here rather than taken from crypto.subtle because
  // subtle.digest is asynchronous per call: awaiting a quarter of a million
  // promises is far slower than hashing synchronously, and it would also
  // restrict the whole mechanism to secure contexts.
  var K256 = [
    0x428a2f98, 0x71374491, 0xb5c0fbcf, 0xe9b5dba5, 0x3956c25b, 0x59f111f1, 0x923f82a4, 0xab1c5ed5,
    0xd807aa98, 0x12835b01, 0x243185be, 0x550c7dc3, 0x72be5d74, 0x80deb1fe, 0x9bdc06a7, 0xc19bf174,
    0xe49b69c1, 0xefbe4786, 0x0fc19dc6, 0x240ca1cc, 0x2de92c6f, 0x4a7484aa, 0x5cb0a9dc, 0x76f988da,
    0x983e5152, 0xa831c66d, 0xb00327c8, 0xbf597fc7, 0xc6e00bf3, 0xd5a79147, 0x06ca6351, 0x14292967,
    0x27b70a85, 0x2e1b2138, 0x4d2c6dfc, 0x53380d13, 0x650a7354, 0x766a0abb, 0x81c2c92e, 0x92722c85,
    0xa2bfe8a1, 0xa81a664b, 0xc24b8b70, 0xc76c51a3, 0xd192e819, 0xd6990624, 0xf40e3585, 0x106aa070,
    0x19a4c116, 0x1e376c08, 0x2748774c, 0x34b0bcb5, 0x391c0cb3, 0x4ed8aa4a, 0x5b9cca4f, 0x682e6ff3,
    0x748f82ee, 0x78a5636f, 0x84c87814, 0x8cc70208, 0x90befffa, 0xa4506ceb, 0xbef9a3f7, 0xc67178f2
  ];

  /** The first 32 bits of SHA-256 over an ASCII string — all the puzzle inspects. */
  function sha256Head(text) {
    var length = text.length;
    var blocks = (((length + 8) >> 6) + 1) << 4;
    var words = new Int32Array(blocks);
    var i;
    for (i = 0; i < length; i++) words[i >> 2] |= (text.charCodeAt(i) & 0xff) << (24 - (i % 4) * 8);
    words[length >> 2] |= 0x80 << (24 - (length % 4) * 8);
    words[blocks - 1] = length * 8;

    var h0 = 0x6a09e667, h1 = 0xbb67ae85, h2 = 0x3c6ef372, h3 = 0xa54ff53a;
    var h4 = 0x510e527f, h5 = 0x9b05688c, h6 = 0x1f83d9ab, h7 = 0x5be0cd19;
    var w = new Int32Array(64);

    for (var offset = 0; offset < blocks; offset += 16) {
      var a = h0, b = h1, c = h2, d = h3, e = h4, f = h5, g = h6, h = h7, t;
      for (i = 0; i < 64; i++) {
        if (i < 16) {
          w[i] = words[offset + i];
        } else {
          var w15 = w[i - 15], w2 = w[i - 2];
          var s0 = ((w15 >>> 7) | (w15 << 25)) ^ ((w15 >>> 18) | (w15 << 14)) ^ (w15 >>> 3);
          var s1 = ((w2 >>> 17) | (w2 << 15)) ^ ((w2 >>> 19) | (w2 << 13)) ^ (w2 >>> 10);
          w[i] = (w[i - 16] + s0 + w[i - 7] + s1) | 0;
        }
        var S1 = ((e >>> 6) | (e << 26)) ^ ((e >>> 11) | (e << 21)) ^ ((e >>> 25) | (e << 7));
        var ch = (e & f) ^ (~e & g);
        var t1 = (h + S1 + ch + K256[i] + w[i]) | 0;
        var S0 = ((a >>> 2) | (a << 30)) ^ ((a >>> 13) | (a << 19)) ^ ((a >>> 22) | (a << 10));
        var maj = (a & b) ^ (a & c) ^ (b & c);
        var t2 = (S0 + maj) | 0;
        h = g; g = f; f = e; e = (d + t1) | 0; d = c; c = b; b = a; a = (t1 + t2) | 0;
      }
      h0 = (h0 + a) | 0; h1 = (h1 + b) | 0; h2 = (h2 + c) | 0; h3 = (h3 + d) | 0;
      h4 = (h4 + e) | 0; h5 = (h5 + f) | 0; h6 = (h6 + g) | 0; h7 = (h7 + h) | 0;
      t = h1; // keep the remaining state referenced; the puzzle only reads h0
    }
    return h0 >>> 0;
  }

  /**
   * Solve in slices, so the page never stops responding.
   *
   * A hard loop would freeze the tab on a slow phone for as long as it took.
   * Yielding every few thousand attempts costs nothing and keeps typing,
   * scrolling and screen readers working while it runs.
   */
  function solveProofOfWork(nonce, bits, deadlineMs) {
    return new Promise(function (resolve) {
      if (!bits || bits <= 0) { resolve(''); return; }
      var counter = 0;
      var started = Date.now();
      var prefix = nonce + ':';
      var shift = 32 - bits;
      function slice() {
        for (var i = 0; i < 4096; i++) {
          if ((sha256Head(prefix + counter) >>> shift) === 0) { resolve(String(counter)); return; }
          counter++;
        }
        // Giving up is reported as "no answer" rather than as a wrong one, so
        // the caller can say something true to the visitor instead of sending
        // a submission that will be silently discarded.
        if (Date.now() - started > deadlineMs) { resolve(null); return; }
        setTimeout(slice, 0);
      }
      slice();
    });
  }

  // ── Words the runtime says itself ─────────────────────────────
  // Authored text (labels, questions, field messages, button labels) comes
  // from the form. These are the few sentences the runtime has to say on its
  // own; they follow the language of the page the form sits on.
  var TEXTS = {
    en: {
      step: 'Step {current} of {total}',
      question: 'Question {current} of {total}',
      fix_one: 'Please correct the highlighted field.',
      fix_many: 'Please correct the {count} highlighted fields.',
      preview: 'This is a preview. Submissions are disabled here.',
      unverified: 'This form could not be verified. Please reload the page and try again.',
      failed: 'Your submission could not be sent. Please try again.',
      offline: 'Your submission could not be sent. Check your connection and try again.',
      too_many: 'Too many submissions. Please wait a moment and try again.',
      required: '{label} is required.',
      email: '{label} must be a valid email address.',
      url: '{label} must be a valid http(s) URL.',
      tel: '{label} must be a valid telephone number.',
      number: '{label} must be a number.',
      min: '{label} must be {value} or more.',
      max: '{label} must be {value} or less.',
      date_min: 'Please choose {value} or later.',
      date_max: 'Please choose {value} or earlier.',
      min_length: '{label} must be at least {value} characters.',
      max_length: '{label} must be at most {value} characters.',
      pattern: '{label} is not in the expected format.',
      min_selected: 'Select at least {value} option(s) for {label}.',
      max_selected: 'Select at most {value} option(s) for {label}.',
      max_files: '{label} accepts at most {value} file(s).',
      file_type: '{label} only accepts {value}.',
      file_size: '{label} must be smaller than {value} MB.',
      enter: 'or press Enter ↵',
      mod_enter: 'or press {key} + Enter ↵',
      ctrl: 'Ctrl',
      edit: 'Change'
    },
    de: {
      step: 'Schritt {current} von {total}',
      question: 'Frage {current} von {total}',
      fix_one: 'Bitte korrigieren Sie das markierte Feld.',
      fix_many: 'Bitte korrigieren Sie die {count} markierten Felder.',
      preview: 'Dies ist eine Vorschau. Hier wird nichts gesendet.',
      unverified: 'Das Formular konnte nicht bestätigt werden. Bitte laden Sie die Seite neu und versuchen Sie es noch einmal.',
      failed: 'Ihre Nachricht konnte nicht gesendet werden. Bitte versuchen Sie es noch einmal.',
      offline: 'Ihre Nachricht konnte nicht gesendet werden. Bitte prüfen Sie Ihre Verbindung und versuchen Sie es noch einmal.',
      too_many: 'Zu viele Nachrichten in kurzer Zeit. Bitte warten Sie einen Moment.',
      required: 'Bitte füllen Sie „{label}“ aus.',
      email: 'Bitte geben Sie eine gültige E-Mail-Adresse an.',
      url: 'Bitte geben Sie eine vollständige Adresse an (https://…).',
      tel: 'Bitte geben Sie eine gültige Telefonnummer an.',
      number: '„{label}“ muss eine Zahl sein.',
      min: '„{label}“ muss mindestens {value} sein.',
      max: '„{label}“ darf höchstens {value} sein.',
      date_min: 'Bitte wählen Sie frühestens den {value}.',
      date_max: 'Bitte wählen Sie spätestens den {value}.',
      min_length: '„{label}“ braucht mindestens {value} Zeichen.',
      max_length: '„{label}“ darf höchstens {value} Zeichen haben.',
      pattern: '„{label}“ hat nicht das erwartete Format.',
      min_selected: 'Bitte wählen Sie mindestens {value} Möglichkeit(en) bei „{label}“.',
      max_selected: 'Bitte wählen Sie höchstens {value} Möglichkeit(en) bei „{label}“.',
      max_files: '„{label}“ nimmt höchstens {value} Datei(en) an.',
      file_type: 'Bei „{label}“ sind nur diese Dateien möglich: {value}.',
      file_size: '„{label}“ muss kleiner als {value} MB sein.',
      enter: 'oder Enter ↵',
      mod_enter: 'oder {key} + Enter ↵',
      ctrl: 'Strg',
      edit: 'Ändern'
    }
  };
  function languageOf(element) {
    var holder = element.closest('[lang]') || document.documentElement;
    return String((holder && holder.getAttribute('lang')) || 'en').toLowerCase().slice(0, 2);
  }
  function textsFor(element) {
    return TEXTS[languageOf(element)] || TEXTS.en;
  }
  function format(text, params) {
    return String(text).replace(/\{(\w+)\}/g, function (match, name) {
      return params && params[name] !== undefined && params[name] !== null ? String(params[name]) : match;
    });
  }

  // `{{key}}` in a step or success text names an earlier answer. The same
  // tidy-up as FormRenderer::fillTemplate(): a placeholder with nothing to say
  // takes the comma or space before the punctuation with it.
  var TEMPLATE = /\{\{\s*([a-z][a-z0-9_]*)\s*\}\}/g;
  function tidy(text) {
    return text
      .replace(/[ \t]*,[ \t]*([?!.:;])/g, '$1')
      .replace(/[ \t]+([?!.,:;])/g, '$1')
      .replace(/[ \t]{2,}/g, ' ')
      .trim();
  }

  // The same rule as FormValidator::acceptsFile().
  function acceptsFile(accept, file) {
    var name = file.name.toLowerCase();
    var mime = (file.type || '').toLowerCase();
    return accept.some(function (token) {
      if (token.charAt(0) === '.') return name.slice(-token.length) === token;
      return token.slice(-2) === '/*' ? mime.indexOf(token.slice(0, -1)) === 0 : token === mime;
    });
  }

  function reducedMotion() {
    return !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
  }

  // A date bound as the author wrote it — a date, or "today", "tomorrow",
  // "+3 days" — as the visitor's own calendar date (YYYY-MM-DD), or null.
  // Resolved here, at visit time, because the page may be weeks old.
  function pad2(n) { return (n < 10 ? '0' : '') + n; }
  function resolveDateBound(bound) {
    if (bound === null || bound === undefined) return null;
    var text = String(bound).trim().toLowerCase();
    if (/^\d{4}-\d{2}-\d{2}$/.test(text)) return text;
    var offset = null;
    if (text === 'today' || text === 'now') offset = 0;
    else if (text === 'tomorrow') offset = 1;
    else if (text === 'yesterday') offset = -1;
    else {
      var match = /^([+-]?\d{1,4})\s*days?$/.exec(text);
      if (match) offset = parseInt(match[1], 10);
    }
    if (offset === null) return null;
    var day = new Date();
    day.setHours(12, 0, 0, 0);
    day.setDate(day.getDate() + offset);
    return day.getFullYear() + '-' + pad2(day.getMonth() + 1) + '-' + pad2(day.getDate());
  }
  function formatDate(iso, lang) {
    var parts = String(iso).split('-');
    if (parts.length !== 3) return iso;
    return lang === 'de' ? parts[2] + '.' + parts[1] + '.' + parts[0] : iso;
  }

  function FormController(element) {
    this.element = element;
    this.model = null;
    this.currentStepIndex = 0;
    this.history = [];
    this.submitting = false;
    this.challenge = null;
    this.challengePromise = null;
    this.returnTo = null;
    this.lastPointer = 0;
    this.advanceTimer = null;
    var script = element.querySelector('script[data-nc-form-model]');
    if (!script) return;
    try { this.model = JSON.parse(script.textContent || '{}'); } catch (error) { return; }
    this.texts = textsFor(element);
    this.conversation = this.model.presentation === 'conversation' && !!this.model.multi_step;
    this.fields = {};
    this.errors = {};
    var self = this;
    (this.model.steps || []).forEach(function (step) {
      (step.fields || []).forEach(function (field) { self.fields[field.key] = field; });
    });
    this.bind();
    this.fillSystemFields();
    this.resolveRelativeBounds();
    var prefilled = this.prefillFromQuery();
    this.refresh();
    if (prefilled) this.skipAnsweredSteps();
    this.updateNavigation();
  }

  /** Relative date bounds ("tomorrow") become the input's real min/max today. */
  FormController.prototype.resolveRelativeBounds = function () {
    ['min', 'max'].forEach(function (side) {
      var inputs = this.element.querySelectorAll('input[type="date"][data-nc-' + side + '-relative]');
      for (var i = 0; i < inputs.length; i++) {
        var date = resolveDateBound(inputs[i].getAttribute('data-nc-' + side + '-relative'));
        if (date) inputs[i].setAttribute(side, date);
      }
    }, this);
  };

  /**
   * Answers carried in by the link (`?fahrtart=flughafen`), when the form
   * allows it. A choice is only taken when it is one of the options; nothing
   * is submitted on the visitor's behalf, and every answer stays editable.
   */
  FormController.prototype.prefillFromQuery = function () {
    if (!this.model.prefill_from_query) return false;
    var params;
    try { params = new URLSearchParams(window.location.search); } catch (error) { return false; }
    var filled = false;
    var self = this;
    Object.keys(this.fields).forEach(function (key) {
      var field = self.fields[key];
      if (!params.has(key) || field.type === 'hidden' || field.type === 'file') return;
      var wanted = params.getAll(key).map(function (value) { return String(value).slice(0, 500); });
      var nodes = self.element.querySelectorAll('[data-nc-field="' + CSS.escape(key) + '"]');
      if (!nodes.length) return;
      if (field.type === 'radio' || field.type === 'checkbox_group') {
        for (var i = 0; i < nodes.length; i++) {
          if (wanted.indexOf(nodes[i].value) === -1) continue;
          nodes[i].checked = true;
          filled = true;
          if (field.type === 'radio') break;
        }
      } else if (field.type === 'checkbox') {
        nodes[0].checked = /^(1|true|yes|on|ja)$/i.test(wanted[0]);
        filled = filled || nodes[0].checked;
      } else if (nodes[0].tagName === 'SELECT') {
        for (var o = 0; o < nodes[0].options.length; o++) {
          if (nodes[0].options[o].value === wanted[0] && wanted[0] !== '') { nodes[0].value = wanted[0]; filled = true; }
        }
      } else if (wanted[0].trim() !== '') {
        nodes[0].value = wanted[0];
        filled = true;
      }
    });
    return filled;
  };

  /**
   * In a conversation, the questions the link already answered are walked
   * past — on the route, in order, and only while every field of the step
   * has an answer — so the visitor starts at the first open question and can
   * still go back to the ones that were answered for them.
   */
  FormController.prototype.skipAnsweredSteps = function () {
    if (!this.conversation) return;
    var steps = this.model.steps || [];
    var values = this.values();
    var index = this.currentStepIndex;
    var self = this;
    var answered = function (i) {
      var step = steps[i];
      if (!step || step.review) return false;
      var visible = (step.fields || []).filter(function (field) {
        return field.type !== 'hidden' && matchesGroup(field.visible_when, values);
      });
      return visible.length > 0
        && visible.every(function (field) { return !isEmpty(values[field.key]); })
        && self.validateStep(i, true);
    };
    var start = index;
    while (answered(index)) {
      var next = this.nextIndexFrom(index, values);
      if (next === -1) break;
      this.history.push(index);
      index = next;
    }
    if (index !== start) this.showStep(index, true);
  };

  FormController.prototype.say = function (key, params) {
    return format(this.texts[key] || TEXTS.en[key] || key, params);
  };

  FormController.prototype.bind = function () {
    var self = this;
    this.element.addEventListener('input', function () { self.refresh(); });
    this.element.addEventListener('change', function (event) {
      self.refresh();
      self.updateNavigation();
      self.maybeAdvance(event.target);
    });
    // The ticket is fetched, and its puzzle solved, the moment somebody starts
    // filling the form in — so that by the time they press the button the work
    // is long finished and nothing waits on it. Nothing is fetched for a
    // visitor who only reads the page.
    ['focusin', 'input', 'pointerdown'].forEach(function (name) {
      self.element.addEventListener(name, function () { self.prepareChallenge(); }, { once: true });
    });
    this.element.addEventListener('pointerdown', function () { self.lastPointer = Date.now(); });
    this.element.addEventListener('keydown', function (event) { self.onKey(event); });
    this.element.addEventListener('submit', function (event) {
      event.preventDefault();
      // Enter in a field of an earlier step is a request to move on, not to
      // send half a form.
      if (self.model.multi_step && !self.isTerminalStep()) { self.goNext(); return; }
      self.submit();
    });
    var next = this.element.querySelector('[data-nc-next]');
    if (next) next.addEventListener('click', function () { self.goNext(); });
    var back = this.element.querySelector('[data-nc-back]');
    if (back) back.addEventListener('click', function () { self.goBack(); });
  };

  /**
   * Enter answers the question. In a text field it moves on (the browser would
   * do so too, by submitting); on a choice it moves on instead of doing
   * nothing; in a text area it is a new line, and Ctrl or ⌘ + Enter moves on.
   */
  FormController.prototype.onKey = function (event) {
    if (!this.conversation || event.key !== 'Enter' || event.isComposing || this.submitting) return;
    var target = event.target;
    if (!target || !target.matches || !target.matches('input, textarea, select')) return;
    if (target.tagName === 'TEXTAREA' && !(event.ctrlKey || event.metaKey)) return;
    if (target.tagName === 'SELECT') return;
    event.preventDefault();
    if (this.isTerminalStep()) this.submit();
    else this.goNext();
  };

  /**
   * A question with one single-choice answer moves on once it is answered with
   * the pointer — the visitor has just said what they wanted to say. A choice
   * made with the arrow keys does not: those move through the options, and
   * Enter is how a keyboard says "this one".
   */
  FormController.prototype.maybeAdvance = function (target) {
    if (!this.conversation || !target || target.type !== 'radio') return;
    if (Date.now() - this.lastPointer > 1500) return;
    var step = (this.model.steps || [])[this.currentStepIndex];
    if (!step) return;
    var values = this.values();
    var visible = (step.fields || []).filter(function (field) { return field.type !== 'hidden' && matchesGroup(field.visible_when, values); });
    if (visible.length !== 1 || visible[0].type !== 'radio' || visible[0].key !== target.getAttribute('data-nc-field')) return;
    if (this.isTerminalStep()) return;
    var self = this, index = this.currentStepIndex;
    if (this.advanceTimer) clearTimeout(this.advanceTimer);
    // Long enough to see the card take the choice, short enough not to wait.
    this.advanceTimer = setTimeout(function () {
      self.advanceTimer = null;
      if (self.currentStepIndex === index && !self.submitting) self.goNext();
    }, reducedMotion() ? 120 : 320);
  };

  /** Hidden fields whose value comes from the page rather than the author. */
  FormController.prototype.fillSystemFields = function () {
    // When the visitor arrived, not when the page was rendered. On a deployed
    // site the HTML is a file that may be a week old and served from a cache,
    // so a render-time value would make the "filled in impossibly fast" check
    // meaningless — and would make two exports of the same page differ.
    var started = this.element.querySelector('input[data-nc-started]');
    if (started) started.value = String(Math.floor(Date.now() / 1000));

    var inputs = this.element.querySelectorAll('input[type="hidden"][data-nc-hidden-source]');
    for (var i = 0; i < inputs.length; i++) {
      var input = inputs[i];
      var source = input.getAttribute('data-nc-hidden-source');
      var key = input.getAttribute('data-nc-hidden-key') || '';
      if (source === 'query') {
        try {
          var params = new URLSearchParams(window.location.search);
          if (key && params.has(key)) input.value = params.get(key);
        } catch (error) { /* leave the authored default in place */ }
      } else if (source === 'page_url') {
        input.value = window.location.href;
      } else if (source === 'page_title') {
        input.value = document.title;
      } else if (source === 'referrer') {
        input.value = document.referrer || '';
      }
    }
  };

  FormController.prototype.values = function () {
    var values = {};
    var self = this;
    Object.keys(this.fields).forEach(function (key) {
      var field = self.fields[key];
      var nodes = self.element.querySelectorAll('[data-nc-field="' + CSS.escape(key) + '"]');
      if (!nodes.length) { values[key] = field.multiple || field.type === 'checkbox_group' || field.type === 'file' ? [] : null; return; }
      if (field.type === 'checkbox') { values[key] = !!nodes[0].checked; return; }
      if (field.type === 'radio') {
        values[key] = null;
        for (var r = 0; r < nodes.length; r++) if (nodes[r].checked) values[key] = nodes[r].value;
        return;
      }
      if (field.type === 'checkbox_group') {
        var checked = [];
        for (var c = 0; c < nodes.length; c++) if (nodes[c].checked) checked.push(nodes[c].value);
        values[key] = checked;
        return;
      }
      if (field.type === 'file') {
        values[key] = nodes[0].files ? Array.prototype.slice.call(nodes[0].files) : [];
        return;
      }
      if (field.multiple && nodes[0].multiple) {
        values[key] = Array.prototype.slice.call(nodes[0].selectedOptions || []).map(function (option) { return option.value; });
        return;
      }
      values[key] = nodes[0].value;
    });
    return values;
  };

  /** An answer as the visitor would say it: option labels, not stored values. */
  FormController.prototype.displayValue = function (key, values) {
    var field = this.fields[key];
    var value = values[key];
    if (!field || isEmpty(value)) return '';
    if (field.type === 'checkbox') return value ? '✓' : '';
    if (field.type === 'file') return (value || []).map(function (file) { return file.name; }).join(', ');
    if (field.type === 'date') return formatDate(asString(value), this.texts === TEXTS.de ? 'de' : 'en');
    var labels = {};
    (field.options || []).forEach(function (option) { labels[option.value] = option.label; });
    var list = Array.isArray(value) ? value : [value];
    return list.map(function (item) { var text = asString(item); return labels[text] !== undefined ? labels[text] : text.trim(); }).join(', ');
  };

  FormController.prototype.fillTemplate = function (template, values) {
    var self = this;
    return tidy(String(template).replace(TEMPLATE, function (match, key) {
      var text = self.displayValue(key, values);
      return text.length > 60 ? text.slice(0, 59) + '…' : text;
    }));
  };

  FormController.prototype.applyTemplates = function (values) {
    var nodes = this.element.querySelectorAll('[data-nc-template]');
    for (var i = 0; i < nodes.length; i++) {
      var text = this.fillTemplate(nodes[i].getAttribute('data-nc-template') || '', values);
      if (nodes[i].textContent !== text) nodes[i].textContent = text;
    }
  };

  /** Apply conditional visibility and required state without changing the step. */
  FormController.prototype.refresh = function () {
    var values = this.values();
    var self = this;
    Object.keys(this.fields).forEach(function (key) {
      var field = self.fields[key];
      var wrapper = self.element.querySelector('[data-nc-field-wrapper="' + CSS.escape(key) + '"]');
      if (!wrapper) return;
      var visible = matchesGroup(field.visible_when, values);
      wrapper.hidden = !visible;
      var required = field.required_when && field.required_when.conditions && field.required_when.conditions.length
        ? matchesGroup(field.required_when, values)
        : !!field.required;
      var controls = wrapper.querySelectorAll('[data-nc-field]');
      for (var i = 0; i < controls.length; i++) {
        controls[i].disabled = !visible;
        if (field.type !== 'checkbox_group' && field.type !== 'radio') {
          controls[i].required = visible && required;
        }
        if (visible && required) controls[i].setAttribute('aria-required', 'true');
        else controls[i].removeAttribute('aria-required');
      }
      var mark = wrapper.querySelector('[data-part="required"]');
      if (mark) mark.hidden = !required;
    });
    this.applyTemplates(values);
    this.clearCorrectedErrors(values);
    return values;
  };

  /**
   * Retract a message as soon as the visitor fixes what it complained about.
   * Leaving a red error under a field the visitor has just corrected reads as
   * "still wrong" and is the most common cause of an abandoned form.
   */
  FormController.prototype.clearCorrectedErrors = function (values) {
    var keys = Object.keys(this.errors || {});
    if (keys.length === 0) return;
    var remaining = {};
    var cleared = false;
    for (var i = 0; i < keys.length; i++) {
      var key = keys[i];
      var field = this.fields[key];
      if (field && !this.validateField(field, values[key], values)) {
        this.clearFieldError(key);
        cleared = true;
        continue;
      }
      remaining[key] = this.errors[key];
    }
    this.errors = remaining;
    if (!cleared) return;
    var outstanding = Object.keys(remaining).length;
    this.setStatus(
      outstanding === 0 ? '' : outstanding === 1 ? this.say('fix_one') : this.say('fix_many', { count: outstanding }),
      outstanding === 0 ? null : 'error'
    );
  };

  FormController.prototype.clearFieldError = function (key) {
    var slot = this.element.querySelector('[data-nc-error-for="' + CSS.escape(key) + '"]');
    if (slot) { slot.textContent = ''; slot.hidden = true; }
    var controls = this.element.querySelectorAll('[data-nc-field="' + CSS.escape(key) + '"]');
    for (var c = 0; c < controls.length; c++) controls[c].removeAttribute('aria-invalid');
  };

  FormController.prototype.stepElements = function () {
    return Array.prototype.slice.call(this.element.querySelectorAll('[data-nc-step]'));
  };

  FormController.prototype.showStep = function (index, quiet) {
    var steps = this.stepElements();
    if (index < 0 || index >= steps.length) return;
    var changed = index !== this.currentStepIndex;
    this.currentStepIndex = index;
    if (this.advanceTimer) { clearTimeout(this.advanceTimer); this.advanceTimer = null; }
    for (var i = 0; i < steps.length; i++) steps[i].hidden = i !== index;
    var step = steps[index];
    this.refresh();
    if ((this.model.steps || [])[index] && this.model.steps[index].review) this.renderReview(index);
    this.updateNavigation();

    if (!this.conversation) {
      var heading = step.querySelector('[data-part="step-title"]');
      if (heading && typeof heading.scrollIntoView === 'function') heading.scrollIntoView({ block: 'nearest' });
      return;
    }
    // On arrival (answers from the link) the page is not scrolled and focus
    // is not taken: the visitor has not acted yet.
    if (!changed || quiet) return;
    // The next question arrives rather than appears: one frame in its start
    // state, then the step's own transition (none with reduced motion).
    step.setAttribute('data-nc-entering', '');
    window.requestAnimationFrame(function () {
      window.requestAnimationFrame(function () { step.removeAttribute('data-nc-entering'); });
    });
    // Keep the question in view below a fixed header, then hand the visitor
    // the answer: the chosen card, the first card, or the first text field.
    var top = step.getBoundingClientRect().top;
    var offset = parseFloat(getComputedStyle(document.documentElement).scrollPaddingTop) || 96;
    if (top < offset || top > window.innerHeight * 0.6) {
      window.scrollTo({ top: window.pageYOffset + top - offset, behavior: reducedMotion() ? 'auto' : 'smooth' });
    }
    var target = step.querySelector('[data-nc-field]:checked:not(:disabled)')
      || step.querySelector('[data-nc-field]:not(:disabled):not([type="hidden"])');
    if (target && typeof target.focus === 'function') {
      try { target.focus({ preventScroll: true }); } catch (error) { target.focus(); }
    }
  };

  /** The steps a visitor walks with these answers, as the server walks them. */
  FormController.prototype.pathIndices = function (values) {
    var steps = this.model.steps || [];
    var path = [];
    var seen = {};
    var index = steps.length ? 0 : -1;
    while (index !== -1 && !seen[index]) {
      seen[index] = true;
      path.push(index);
      index = this.nextIndexFrom(index, values);
    }
    return path;
  };

  FormController.prototype.updateNavigation = function () {
    var isLast = this.isTerminalStep();
    var next = this.element.querySelector('[data-nc-next]');
    var back = this.element.querySelector('[data-nc-back]');
    var submit = this.element.querySelector('[data-nc-submit]');
    if (next) next.hidden = isLast;
    if (submit) submit.hidden = !isLast;
    if (back) back.hidden = this.history.length === 0;

    var current = this.currentStepIndex + 1;
    var total = (this.model.steps || []).length;
    if (this.conversation) {
      // The question count along the visitor's own route, which grows or
      // shrinks as answers choose a branch.
      var path = this.pathIndices(this.values());
      var position = path.indexOf(this.currentStepIndex);
      current = position === -1 ? this.history.length + 1 : position + 1;
      total = Math.max(path.length, current);
    }
    var label = this.element.querySelector('[data-nc-indicator-label]');
    if (label && this.model.multi_step) label.textContent = this.say(this.conversation ? 'question' : 'step', { current: current, total: total });
    var bar = this.element.querySelector('[data-nc-indicator-bar]');
    if (bar) bar.value = this.currentStepIndex + 1;
    var fill = this.element.querySelector('[data-nc-indicator-fill]');
    if (fill) fill.style.scale = (total ? current / total : 0) + ' 1';
    var items = this.element.querySelectorAll('[data-nc-indicator-step]');
    for (var i = 0; i < items.length; i++) {
      if (i === this.currentStepIndex) items[i].setAttribute('aria-current', 'step');
      else items[i].removeAttribute('aria-current');
    }

    var hint = this.element.querySelector('[data-nc-key-hint]');
    if (hint) {
      var stepElement = this.stepElements()[this.currentStepIndex];
      var area = stepElement && stepElement.querySelector('textarea[data-nc-field]:not(:disabled)');
      var mac = /Mac|iPhone|iPad/.test(navigator.platform || navigator.userAgent || '');
      hint.textContent = area ? this.say('mod_enter', { key: mac ? '⌘' : this.say('ctrl') }) : this.say('enter');
      hint.hidden = !this.conversation;
    }
  };

  FormController.prototype.nextIndexFrom = function (index, values) {
    var steps = this.model.steps || [];
    var step = steps[index];
    if (!step) return -1;
    var target = null;
    var rules = (step.next && step.next.rules) || [];
    for (var i = 0; i < rules.length; i++) {
      if (matchesGroup(rules[i].condition, values)) { target = rules[i].target; break; }
    }
    if (target === null) target = (step.next && step.next.default) || null;
    if (target === '@submit') return -1;
    if (target === null) return index + 1 < steps.length ? index + 1 : -1;
    for (var s = 0; s < steps.length; s++) if (steps[s].id === target) return s;
    return -1;
  };

  FormController.prototype.resolveNextIndex = function () {
    return this.nextIndexFrom(this.currentStepIndex, this.values());
  };

  FormController.prototype.isTerminalStep = function () {
    if (!this.model.multi_step) return true;
    return this.resolveNextIndex() === -1;
  };

  FormController.prototype.goNext = function () {
    if (!this.validateStep(this.currentStepIndex)) return;
    var values = this.values();
    var next = this.nextIndexFrom(this.currentStepIndex, values);
    if (next === -1) { this.updateNavigation(); return; }
    this.history.push(this.currentStepIndex);
    // Back from changing one answer on the review: questions that are still
    // answered are walked through on the visitor's behalf, so they land on the
    // review again — or on the first question a new branch really asks.
    if (this.returnTo !== null) {
      var steps = this.model.steps || [];
      while (next !== -1 && !(steps[next] && steps[next].review) && this.validateStep(next, true)) {
        var after = this.nextIndexFrom(next, values);
        if (after === -1) break;
        this.history.push(next);
        next = after;
      }
      if (steps[next] && steps[next].review) this.returnTo = null;
    }
    this.showStep(next);
  };

  FormController.prototype.goBack = function () {
    if (this.history.length === 0) return;
    this.returnTo = null;
    this.clearErrors();
    this.showStep(this.history.pop());
  };

  // ── Review ─────────────────────────────────────────────────

  /** The answers given on the way to a review step, each one a way back. */
  FormController.prototype.renderReview = function (reviewIndex) {
    var stepElement = this.stepElements()[reviewIndex];
    var region = stepElement && stepElement.querySelector('[data-nc-review]');
    var template = this.element.querySelector('template[data-nc-review-row]');
    if (!region || !template) return;
    var values = this.values();
    var steps = this.model.steps || [];
    var self = this;
    var path = this.pathIndices(values);
    region.textContent = '';
    path.forEach(function (index) {
      if (index === reviewIndex || path.indexOf(index) > path.indexOf(reviewIndex)) return;
      (steps[index].fields || []).forEach(function (field) {
        if (field.type === 'hidden' || !matchesGroup(field.visible_when, values)) return;
        var text = self.displayValue(field.key, values);
        if (text === '') return;
        var row = template.content.firstElementChild.cloneNode(true);
        row.querySelector('[data-nc-review-term]').textContent = field.label;
        row.querySelector('[data-nc-review-value]').textContent = text;
        row.querySelector('[data-nc-review-edit]').textContent = self.say('edit');
        row.setAttribute('aria-label', self.say('edit') + ': ' + field.label + ' – ' + text);
        row.addEventListener('click', function () { self.editStep(index, reviewIndex); });
        region.appendChild(row);
      });
    });
    region.hidden = region.childNodes.length === 0;
  };

  FormController.prototype.editStep = function (index, reviewIndex) {
    var path = this.pathIndices(this.values());
    var position = path.indexOf(index);
    this.history = position === -1 ? this.history.slice() : path.slice(0, position);
    this.returnTo = reviewIndex;
    this.clearErrors();
    this.showStep(index);
  };

  // ── Validation (mirrors the server; the server still decides) ──

  FormController.prototype.validateStep = function (index, silent) {
    var step = (this.model.steps || [])[index];
    if (!step) return true;
    var values = this.values();
    var errors = {};
    var self = this;
    (step.fields || []).forEach(function (field) {
      if (!matchesGroup(field.visible_when, values)) return;
      var message = self.validateField(field, values[field.key], values);
      if (message) errors[field.key] = [message];
    });
    if (!silent) this.showErrors(errors);
    return Object.keys(errors).length === 0;
  };

  FormController.prototype.validateField = function (field, value, values) {
    var validation = field.validation || {};
    var messages = validation.messages || {};
    var label = field.label;
    var self = this;
    function say(key, extra) { return self.say(key, { label: label, value: extra }); }
    var required = field.required_when && field.required_when.conditions && field.required_when.conditions.length
      ? matchesGroup(field.required_when, values)
      : !!field.required;
    if (required && isEmpty(value)) return messages.required || say('required');
    if (isEmpty(value)) return null;

    if (field.type === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(asString(value))) {
      return messages.type || say('email');
    }
    if (field.type === 'url' && !/^https?:\/\/[^\s]+$/i.test(asString(value))) {
      return messages.type || say('url');
    }
    if (field.type === 'tel' && !/^[+0-9 ().\/-]{4,40}$/.test(asString(value))) {
      return messages.type || say('tel');
    }
    if (field.type === 'number') {
      var number = Number(asString(value));
      if (isNaN(number)) return messages.type || say('number');
      if (validation.min !== null && validation.min !== undefined && number < Number(validation.min)) return messages.min || say('min', validation.min);
      if (validation.max !== null && validation.max !== undefined && number > Number(validation.max)) return messages.max || say('max', validation.max);
    }
    if (field.type === 'date' && /^\d{4}-\d{2}-\d{2}$/.test(asString(value))) {
      var lang = (this.texts === TEXTS.de) ? 'de' : 'en';
      var earliest = resolveDateBound(validation.min);
      var latest = resolveDateBound(validation.max);
      // ISO dates compare as text.
      if (earliest && asString(value) < earliest) return messages.min || say('date_min', formatDate(earliest, lang));
      if (latest && asString(value) > latest) return messages.max || say('date_max', formatDate(latest, lang));
    }
    if (field.type === 'file') {
      var files = Array.isArray(value) ? value : [];
      var maxFiles = validation.max_files || 1;
      if (files.length > maxFiles) return messages.file || say('max_files', maxFiles);
      var maxSize = validation.max_file_size || 0;
      for (var f = 0; f < files.length; f++) {
        if (maxSize && files[f].size > maxSize) return messages.file || say('file_size', Math.round(maxSize / 1048576 * 10) / 10);
        if (validation.accept && validation.accept.length && !acceptsFile(validation.accept, files[f])) return messages.file || say('file_type', validation.accept.join(', '));
      }
    }
    if (validation.min_length && asString(value).length < validation.min_length) {
      return messages.min_length || say('min_length', validation.min_length);
    }
    if (validation.max_length && asString(value).length > validation.max_length) {
      return messages.max_length || say('max_length', validation.max_length);
    }
    if (validation.pattern) {
      try {
        if (!new RegExp('^(?:' + validation.pattern + ')$').test(asString(value))) {
          return messages.pattern || say('pattern');
        }
      } catch (error) { /* the server enforces the authoritative pattern */ }
    }
    if (Array.isArray(value)) {
      if (validation.min_selected && value.length < validation.min_selected) return messages.selection || say('min_selected', validation.min_selected);
      if (validation.max_selected && value.length > validation.max_selected) return messages.selection || say('max_selected', validation.max_selected);
    }
    return null;
  };

  // ── Feedback ───────────────────────────────────────────────

  FormController.prototype.clearErrors = function () {
    var slots = this.element.querySelectorAll('[data-nc-error-for]');
    for (var i = 0; i < slots.length; i++) { slots[i].textContent = ''; slots[i].hidden = true; }
    var controls = this.element.querySelectorAll('[data-nc-field]');
    for (var c = 0; c < controls.length; c++) controls[c].removeAttribute('aria-invalid');
    this.errors = {};
    this.setStatus('', null);
  };

  FormController.prototype.showErrors = function (errors) {
    this.clearErrors();
    var keys = Object.keys(errors || {});
    if (keys.length === 0) return;
    // The step comes into view first: showing it clears what the browser itself finds correct,
    // and that would take the server's own findings with it.
    this.revealFieldStep(keys[0]);
    this.errors = errors;
    var firstControl = null;
    for (var i = 0; i < keys.length; i++) {
      var key = keys[i];
      var slot = this.element.querySelector('[data-nc-error-for="' + CSS.escape(key) + '"]');
      if (slot) { slot.textContent = errors[key].join(' '); slot.hidden = false; }
      var controls = this.element.querySelectorAll('[data-nc-field="' + CSS.escape(key) + '"]');
      for (var c = 0; c < controls.length; c++) controls[c].setAttribute('aria-invalid', 'true');
      if (!firstControl && controls.length) firstControl = controls[0];
    }
    if (!firstControl) { this.setStatus(errors[keys[0]].join(' '), 'error'); return; }
    this.setStatus(keys.length === 1 ? this.say('fix_one') : this.say('fix_many', { count: keys.length }), 'error');
    if (typeof firstControl.focus === 'function') firstControl.focus();
  };

  /** Server errors may belong to an earlier step; bring the visitor back to it. */
  FormController.prototype.revealFieldStep = function (key) {
    var steps = this.model.steps || [];
    for (var i = 0; i < steps.length; i++) {
      var fields = steps[i].fields || [];
      for (var f = 0; f < fields.length; f++) {
        if (fields[f].key === key && i !== this.currentStepIndex) {
          if (this.history.indexOf(this.currentStepIndex) === -1) this.history.push(this.currentStepIndex);
          this.showStep(i);
          return;
        }
      }
    }
  };

  FormController.prototype.setStatus = function (message, tone) {
    var status = this.element.querySelector('[data-nc-status]');
    if (!status) return;
    status.textContent = message || '';
    status.hidden = !message;
    status.setAttribute('data-nc-tone', tone || '');
  };

  FormController.prototype.setBusy = function (busy) {
    this.submitting = busy;
    var submit = this.element.querySelector('[data-nc-submit]');
    if (!submit) return;
    submit.disabled = busy;
    submit.textContent = busy
      ? (submit.getAttribute('data-nc-processing-label') || 'Submitting…')
      : (submit.getAttribute('data-nc-submit-label') || 'Submit');
  };

  // ── Submission ─────────────────────────────────────────────

  FormController.prototype.hasFiles = function () {
    var inputs = this.element.querySelectorAll('input[type="file"][data-nc-field]');
    for (var i = 0; i < inputs.length; i++) if (inputs[i].files && inputs[i].files.length) return true;
    return false;
  };

  /**
   * The fields that belong to this submission: those on the steps the answers
   * lead through, and visible there. An answer given on a branch the visitor
   * later left is not sent — the server would drop it, but a deployed site's
   * runtime does not walk branches and would otherwise mail it along.
   */
  FormController.prototype.activeKeys = function (values) {
    var steps = this.model.steps || [];
    var keys = {};
    this.pathIndices(values).forEach(function (index) {
      (steps[index].fields || []).forEach(function (field) {
        if (matchesGroup(field.visible_when, values)) keys[field.key] = true;
      });
    });
    return keys;
  };

  /**
   * Ask this site's own endpoint for a submission ticket, and solve its puzzle.
   *
   * Only a published form has one: a preview or a form with its ticket switched off has no
   * such attribute and none of this runs. That is also why authoring previews and the
   * Builder are unaffected — there is no "if preview, disable protection"
   * branch anywhere, only a form that was told where its ticket comes from and
   * one that was not.
   */
  FormController.prototype.prepareChallenge = function (force) {
    var endpoint = this.element.getAttribute('data-nc-challenge');
    if (!endpoint) return null;
    if (this.challengePromise && !force) return this.challengePromise;

    var self = this;
    this.challenge = null;
    this.challengePromise = fetch(endpoint, {
      // POST, so that no page cache keeps a ticket.
      method: 'POST',
      credentials: 'omit',
      cache: 'no-store',
      headers: { 'Accept': 'application/json' }
    })
      .then(function (response) { return response.json(); })
      .then(function (envelope) {
        var data = (envelope && envelope.data) || {};
        if (!data.token) return null;
        var bits = (data.pow && data.pow.bits) || 0;
        return solveProofOfWork(data.nonce, bits, 30000).then(function (solution) {
          if (solution === null) return null;
          self.challenge = { token: data.token, solution: solution, expiresAt: data.expires_at || 0 };
          return self.challenge;
        });
      })
      .catch(function () { return null; });

    return this.challengePromise;
  };

  /** A ticket that exists and has not expired while the visitor was typing. */
  FormController.prototype.currentChallenge = function () {
    var self = this;
    var endpoint = this.element.getAttribute('data-nc-challenge');
    if (!endpoint) return Promise.resolve(undefined);

    var pending = this.prepareChallenge();
    return Promise.resolve(pending).then(function (challenge) {
      var now = Math.floor(Date.now() / 1000);
      if (challenge && challenge.expiresAt && challenge.expiresAt - now > 30) return challenge;
      // Expired, or never arrived. Fetching a fresh one here is what keeps a
      // form that was left open over lunch working without the visitor having
      // to reload and retype.
      return self.prepareChallenge(true);
    });
  };

  FormController.prototype.honeypotInput = function () {
    return this.element.querySelector('[data-nc-hp]');
  };

  FormController.prototype.submit = function (retried) {
    if (this.submitting) return;
    if (this.element.getAttribute('data-nc-preview') === '1') {
      this.setStatus(this.say('preview'), 'info');
      return;
    }
    if (!this.validateStep(this.currentStepIndex)) return;

    var self = this;
    this.setBusy(true);
    this.setStatus('', null);

    this.currentChallenge().then(function (challenge) {
      if (challenge === null) {
        self.setBusy(false);
        self.setStatus(self.say('unverified'), 'error');
        return;
      }

      var body;
      var values = self.values();
      var active = self.activeKeys(values);
      var options = { method: 'POST', credentials: 'omit', headers: { 'Accept': 'application/json', 'Accept-Language': languageOf(self.element) } };
      if (self.hasFiles()) {
        body = new FormData(self.element);
        Object.keys(self.fields).forEach(function (key) {
          if (active[key]) return;
          body.delete(key);
          body.delete(key + '[]');
        });
        if (challenge) {
          body.append('_challenge', challenge.token);
          body.append('_pow', challenge.solution);
        }
      } else {
        var payload = { };
        Object.keys(values).forEach(function (key) { if (active[key]) payload[key] = values[key]; });
        var hidden = self.element.querySelectorAll('input[type="hidden"][name]');
        for (var h = 0; h < hidden.length; h++) payload[hidden[h].name] = hidden[h].value;
        // Read by marker, not by name: the export renames the trap so that it
        // is not the same field on every site in the world.
        var honeypot = self.honeypotInput();
        if (honeypot && honeypot.name) payload[honeypot.name] = honeypot.value;
        if (challenge) {
          payload._challenge = challenge.token;
          payload._pow = challenge.solution;
        }
        body = JSON.stringify(payload);
        options.headers['Content-Type'] = 'application/json';
      }
      options.body = body;

      return fetch(self.element.getAttribute('data-nc-endpoint'), options)
        .then(function (response) {
          return response.json().catch(function () { return {}; }).then(function (data) { return { ok: response.ok, status: response.status, data: data }; });
        })
        .then(function (result) {
          self.setBusy(false);
          if (result.ok && result.data && result.data.success) {
            self.complete(result.data.data || {});
            return;
          }
          var payload = (result.data && result.data.data) || result.data || {};
          // A stale ticket is retried once, silently: the visitor did nothing
          // wrong and should not be asked to reload for a clock.
          if (result.status === 419 && !retried) {
            self.challengePromise = null;
            self.submit(true);
            return;
          }
          if (payload.errors && Object.keys(payload.errors).length) {
            self.showErrors(payload.errors);
            return;
          }
          var message = payload.message || (result.data && result.data.error) || self.say('failed');
          if (result.status === 429) message = payload.message || self.say('too_many');
          self.setStatus(message, 'error');
        });
    }).catch(function () {
      self.setBusy(false);
      self.setStatus(self.say('offline'), 'error');
    });
  };

  FormController.prototype.complete = function (data) {
    var success = this.model.success || {};
    if (data.redirect_url || (success.mode === 'redirect' && success.redirect_url)) {
      window.location.assign(data.redirect_url || success.redirect_url);
      return;
    }
    var region = this.element.querySelector('[data-nc-success]');
    var message = this.element.querySelector('[data-nc-success-message]');
    if (message && data.message) message.setAttribute('data-nc-template', data.message);
    this.applyTemplates(this.values());
    var steps = this.stepElements();
    for (var i = 0; i < steps.length; i++) steps[i].hidden = true;
    var actions = this.element.querySelector('[data-part="actions"]');
    if (actions) actions.hidden = true;
    var indicator = this.element.querySelector('[data-part="indicator"]');
    if (indicator) indicator.hidden = true;
    this.setStatus('', null);
    if (region) {
      region.hidden = false;
      region.setAttribute('tabindex', '-1');
      if (typeof region.focus === 'function') region.focus();
      if (typeof region.scrollIntoView === 'function') region.scrollIntoView({ block: 'nearest' });
    }
    this.element.setAttribute('data-nc-complete', '1');
  };

  var registry = {
    scan: function () {
      var forms = document.querySelectorAll('form[data-nc-form]');
      for (var i = 0; i < forms.length; i++) {
        if (forms[i].__ncController) continue;
        forms[i].__ncController = new FormController(forms[i]);
      }
    }
  };
  window.__ncFormsRuntime = registry;
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', registry.scan);
  else registry.scan();
})();
JS;
}
