/**
 * Canvas runtime — self-contained script executed inside the builder iframe.
 *
 * Renders documents client-side using the exact same semantics as the PHP
 * production renderer (class names, declaration order, sanitization) and
 * provides editor interactions: selection, hover, inline editing, drag-drop
 * targets and keyboard forwarding. All communication with the builder shell
 * happens over postMessage using "nc:" prefixed event names.
 */

import type { CanvasManagedForm } from './managedFormCanvas';

export interface RuntimeInboundMessages {
  'nc:setDocument': {
    document: unknown;
    /** The used utilities, compiled by the shell with the shared Tailwind compiler; drawn after the theme CSS. */
    css?: string;
    /** Tailwind variables and base layer (`CanvasRender.baseCss`); drawn before the theme CSS. */
    baseCss?: string;
    /** Flattened `type.part` -> classes, from resources/tailwind/components.json. */
    componentParts?: Record<string, string>;
    themeTokens?: Record<string, unknown>;
    elementCatalog?: unknown[];
    editable?: boolean;
    breakpoints?: Record<string, number>;
    /** Managed forms referenced by `form` elements, keyed by form id — with their markup once loaded. */
    managedForms?: Record<string, CanvasManagedForm>;
    /** What WordPress renders, by `[kind, code]` — see `lib/document/wordpressCanvas`. */
    wordpress?: Record<string, string>;
    /** Website menus referenced by `nav` elements, keyed by menu identifier. */
    menus?: Record<string, { name: string; items: unknown[] }>;
    /**
     * Selection metadata per rendered node id (see `annotateCanvas`): the
     * label the overlays show, whether Content mode may select it, and the
     * instance / master / slot it belongs to. Builder chrome only — the
     * published page never carries any of it.
     */
    annotations?: Record<string, CanvasNodeAnnotation>;
    /** What a click picks — see `lib/document/editingModes`. */
    mode?: CanvasMode;
    /** The admin's accent colour, so selection chrome matches the panels around the canvas. */
    accent?: string;
    /** The words the canvas draws itself — placeholders and tool titles — in the admin's language. */
    wording?: Partial<CanvasWordingStrings>;
  };
  'nc:setThemeCss': { css: string };
  'nc:setBreakpoints': { breakpoints: Record<string, number> };
  'nc:setViewport': { width: number | null };
  'nc:setEditable': { enabled: boolean };
  'nc:setMode': { mode: CanvasMode };
  /** What the canvas draws over the selection for the inspector tab in use: the box model for Layout. */
  'nc:setInspect': { boxModel: boolean };
  /** The blocks a section may be inserted between: a "+" appears on the gap the pointer is near. */
  'nc:setGaps': { ids: string[] };
  /**
   * How much to enlarge the canvas's own chrome — toolbar, labels, "+" — so
   * it keeps its size on screen whatever the zoom (1 / zoom).
   */
  'nc:setChromeScale': { scale: number };
  /**
   * Bring the selection into the part of the canvas a sheet leaves visible:
   * `visible` is the share of the frame's height above the sheet (a phone's
   * inspector covers the rest).
   */
  'nc:reveal': { nodeId: string; visible: number };
  /** Which tools the selection offers; drawn on the canvas beside it. */
  'nc:setSelection': { nodeId: string | null; scrollIntoView?: boolean; tools?: Partial<Record<CanvasTool, boolean>> };
  /** Floating layers such as a cookie banner: shown, or kept out of the way while editing. */
  'nc:setOverlays': { visible: boolean };
  /** Start editing a text in place — after a switch into Content from a double-click. */
  'nc:startEdit': { nodeId: string };
  'nc:scrollTo': { nodeId: string };
}

/**
 * What a click picks (`lib/document/editingModes`): `design` takes content or
 * the nearest block, `content` — an editor without design rights — content only.
 */
export type CanvasMode = 'design' | 'content';

/** The tools the canvas draws beside a selection; the shell says which apply. */
export type CanvasTool = 'parent' | 'up' | 'down' | 'duplicate' | 'remove' | 'insertBefore' | 'insertAfter' | 'menu' | 'edges';

/** Everything the canvas writes on its own, worded by the shell. `:count`, `:name`, `:menu` are filled in here. */
export interface CanvasWordingStrings {
  form: string;
  formFallback: string;
  formMissing: string;
  formFields: string;
  formSteps: string;
  formDraft: string;
  formNote: string;
  formEdit: string;
  menuMissing: string;
  menuElsewhere: string;
  pageContent: string;
  item: string;
  parent: string;
  up: string;
  down: string;
  duplicate: string;
  remove: string;
  insertBefore: string;
  insertAfter: string;
  menu: string;
  insertHere: string;
  wpHtml: string;
  wpPost: string;
  wpComments: string;
  wpSidebar: string;
  wpProductForm: string;
}

/* i18n-ignore-start — English for callers without a screen (tests, the Theme Studio canvas) */
export const DEFAULT_CANVAS_STRINGS: CanvasWordingStrings = {
  form: 'Form',
  formFallback: 'Managed form',
  formMissing: 'This form is no longer available in this workspace.',
  formFields: ':count fields',
  formSteps: ':count steps',
  formDraft: 'draft',
  formNote: 'Fields, steps and rules are edited in Form Studio.',
  formEdit: 'edit in Form Studio',
  menuMissing: 'Menu ":menu" is not defined for this website.',
  menuElsewhere: 'Renders the ":menu" menu of whichever website uses this.',
  pageContent: 'Page Content',
  item: 'Item :number',
  parent: 'Select parent',
  up: 'Move up',
  down: 'Move down',
  duplicate: 'Duplicate',
  remove: 'Remove',
  insertBefore: 'Insert a section before',
  insertAfter: 'Insert a section after',
  menu: 'More actions',
  insertHere: 'Add section',
  wpHtml: 'WordPress content',
  wpPost: 'Post content',
  wpComments: 'Comments',
  wpSidebar: 'Widget area',
  wpProductForm: 'Add to cart',
};
/* i18n-ignore-end */

export interface CanvasNodeAnnotation {
  label: string;
  context: string | null;
  editable: boolean;
  field: string | null;
  instance: string | null;
  component: string | null;
  master: string | null;
  slot: string | null;
  /**
   * Who owns the node — see `lib/document/hierarchy`. A master part is never
   * a drop target of its own: a drop on it lands beside the instance.
   */
  ownership?: 'document' | 'slot' | 'master';
  /** The slot id when the node is a slot region that takes this document's content. */
  slotRegion?: string | null;
  /** Whether the node can hold children dropped into it. */
  container?: boolean;
  /** Whether the node is a block the document arranges — what a Structure click picks. */
  structural?: boolean;
}

export const CANVAS_RUNTIME_JS = String.raw`
(function () {
  'use strict';

  var BREAKPOINT_TABLET = 1024;
  var BREAKPOINT_MOBILE = 640;
  var currentDocument = null;
  var currentThemeTokens = {};
  var currentElementCatalog = {};
  var currentManagedForms = {};
  var currentWordpress = {};
  var editable = true;
  // Selection metadata from the shell, keyed by rendered node id.
  var currentAnnotations = {};
  // What a click picks (lib/document/editingModes): in design the nearest
  // content or block, in content (an editor without design rights) the
  // nearest content only. Arranging belongs to design.
  var MODES = { design: 1, content: 1 };
  var currentMode = 'design';
  // The Layout tab's box model, drawn over the selection while it is open.
  var boxModel = false;
  function annotationOf(id) { return currentAnnotations[id] || null; }
  function structural() { return editable && currentMode === 'design'; }
  function setModeAttribute() { document.documentElement.setAttribute('data-nc-mode', currentMode); }

  // What the canvas writes itself, worded by the shell (see CanvasWordingStrings).
  var words = ${JSON.stringify(DEFAULT_CANVAS_STRINGS)};
  function word(key, params) {
    var text = String(words[key] || '');
    if (params) for (var name in params) text = text.split(':' + name).join(String(params[name]));
    return text;
  }

  // Floating layers (a cookie banner) are kept out of the way while editing,
  // unless the author asks for them or selects something inside one.
  var OVERLAY_SELECTOR = '[data-nc-consent-banner],[data-nc-overlay]';
  var overlaysVisible = false;
  // Hooks the site's own runtimes act on; the canvas does not run them.
  var EFFECT_SELECTOR = '[data-nc-live],[data-nc-motion]';

  function setBreakpoints(breakpoints) {
    if (!breakpoints || typeof breakpoints !== 'object') return;
    var tablet = Number(breakpoints.tablet), mobile = Number(breakpoints.mobile);
    if (mobile >= 240 && tablet > mobile && tablet <= 10000) {
      BREAKPOINT_MOBILE = mobile;
      BREAKPOINT_TABLET = tablet;
    }
  }

  function setThemeCss(css) {
    setStyleElement('theme-css', css);
  }

  // The document's stylesheet comes in two parts placed around the theme CSS,
  // in the published page's order (WebDocumentRenderer): variables and base
  // layer, then the theme's rules and text styles, then the utilities. The
  // theme's body font so beats the base layer's, and an authored utility
  // still beats a theme rule or text style of the same specificity.
  function setDocumentBaseCss(css) {
    setStyleElement('doc-base', css, 'theme-css');
  }

  function setDocumentCss(css) {
    setStyleElement('doc-css', css);
  }

  function setStyleElement(id, css, before) {
    var style = document.getElementById(id);
    if (!style) {
      style = document.createElement('style');
      style.id = id;
      document.head.insertBefore(style, (before && document.getElementById(before)) || null);
    }
    style.textContent = typeof css === 'string' ? css : '';
  }

  // Sub-element classes, sent by the shell from resources/tailwind/components.json.
  // The runtime looks them up but never defines them, so component presentation
  // has exactly one definition shared with the PHP renderer.
  var currentParts = {};
  function part(type, name) {
    return currentParts[type + '.' + name] || '';
  }

  // Website menus a nav-menu node may name, keyed by identifier. Supplied by the
  // shell so the canvas draws the same items the published page will, instead of
  // an anonymous placeholder box.
  var currentMenus = {};
  // False in a Component or Template builder, where there is no one website to
  // resolve a menu against. The node then names the menu it will show instead of
  // claiming the menu is missing.
  var menusKnown = false;
  // How the Component showing a menu presents it (menu_link_class,
  // menu_sublink_class, menu_submenu_class, menu_submenu). Mirrors
  // WebDocumentRenderer::menuPresentation(): none set is the original
  // presentation, byte for byte.
  var MENU_SUBMENU_STYLES = ['', 'dropdown', 'inline'];
  var MENU_CHEVRON = ' viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m4 6 4 4 4-4"/></svg>';
  var UNSAFE_CLASS = /["'<>{};\\]/;
  function menuClassList(value) {
    if (typeof value !== 'string') return '';
    var tokens = value.trim().split(/\s+/), kept = [];
    for (var ti = 0; ti < tokens.length && kept.length < 200; ti++) {
      if (tokens[ti] && tokens[ti].length <= 200 && !UNSAFE_CLASS.test(tokens[ti])) kept.push(tokens[ti]);
    }
    return kept.join(' ');
  }
  function menuItemClasses(value) {
    var raw = (typeof value === 'string' || typeof value === 'number') ? String(value).trim() : '';
    return UNSAFE_CLASS.test(raw) ? menuClassList(raw) : raw;
  }
  function menuPresentation(props) {
    var submenu = typeof props.menu_submenu === 'string' ? props.menu_submenu.trim().toLowerCase() : '';
    var link = menuClassList(props.menu_link_class);
    var sublink = menuClassList(props.menu_sublink_class);
    return {
      submenu: MENU_SUBMENU_STYLES.indexOf(submenu) !== -1 ? submenu : '',
      link: link,
      sublink: sublink || link,
      panel: menuClassList(props.menu_submenu_class)
    };
  }
  function classNames() {
    var lists = [];
    for (var ci = 0; ci < arguments.length; ci++) {
      var list = String(arguments[ci] || '').trim();
      if (list) lists.push(list);
    }
    return lists.join(' ');
  }
  function renderNavItems(items, maxDepth, depth, look) {
    var html = renderNavEntries(items, maxDepth, depth, look);
    return html ? '<ul class="' + part('nav-menu', 'list') + '">' + html + '</ul>' : '';
  }
  function renderNavEntries(items, maxDepth, depth, look) {
    if (!items.length || depth > maxDepth) return '';
    var componentLink = depth === 1 ? look.link : look.sublink;
    var html = '';
    for (var ni = 0; ni < items.length; ni++) {
      var item = items[ni];
      if (!item || typeof item !== 'object') continue;
      var childItems = Array.isArray(item.children) ? item.children : [];
      var opens = false;
      if (look.submenu === 'dropdown' && depth === 1 && depth < maxDepth) {
        for (var ci = 0; ci < childItems.length && !opens; ci++) opens = !!childItems[ci] && typeof childItems[ci] === 'object';
      }
      var linkCls = part('nav-menu', 'link');
      if (opens) linkCls += ' ' + part('nav-menu', 'link-dropdown');
      if (componentLink) linkCls += ' ' + componentLink;
      var authored = menuItemClasses(item.css_class);
      if (authored) linkCls += ' ' + authored;
      var link = '<a class="' + linkCls.trim() + '" href="' + escapeHtml(sanitizeUrl(String(item.url || '#'))) + '"'
        + (String(item.target || '_self') === '_blank' ? ' target="_blank" rel="noopener noreferrer"' : '') + '>'
        + escapeHtml(String(item.label || ''))
        + (opens ? '<svg class="' + part('nav-menu', 'chevron') + '"' + MENU_CHEVRON : '')
        + '</a>';
      if (!look.submenu) {
        var childHtml = renderNavItems(childItems, maxDepth, depth + 1, look);
        html += '<li class="' + part('nav-menu', 'item') + '">' + link
          + (childHtml ? '<ul class="' + part('nav-menu', 'submenu') + '">' + childHtml + '</ul>' : '')
          + '</li>';
        continue;
      }
      var entries = renderNavEntries(childItems, maxDepth, depth + 1, look);
      html += '<li class="' + classNames(part('nav-menu', 'item'), opens ? part('nav-menu', 'item-dropdown') : '') + '">' + link
        + (entries ? renderSubmenu(entries, opens, look) : '')
        + '</li>';
    }
    return html;
  }
  // See WebDocumentRenderer::renderSubmenu() for why the dropdown panel hangs
  // from a wrapper and is shrunk rather than removed while closed.
  function renderSubmenu(entries, opens, look) {
    if (opens) {
      return '<div class="' + part('nav-menu', 'dropdown') + '">'
        + '<ul class="' + classNames(part('nav-menu', 'submenu-dropdown'), look.panel || part('nav-menu', 'submenu-panel')) + '">'
        + entries + '</ul></div>';
    }
    var skin = look.submenu === 'inline' && look.panel ? look.panel : part('nav-menu', 'submenu-indent');
    return '<ul class="' + classNames(part('nav-menu', 'submenu-inline'), skin) + '">' + entries + '</ul>';
  }
  function renderNavMenu(node, classes, attrs) {
    var menuKey = String((node.props && node.props.menu) || '').trim();
    if (!menuKey) return null;
    var menuDepth = Math.max(1, Math.min(5, parseInt(node.props.menu_depth, 10) || 2));
    var menu = currentMenus[menuKey] || null;
    var menuBody = menu
      ? renderNavItems(Array.isArray(menu.items) ? menu.items : [], menuDepth, 1, menuPresentation(node.props))
      : '<span class="' + part('nav-menu', 'empty') + '">'
        + escapeHtml(word(menusKnown ? 'menuMissing' : 'menuElsewhere', { menu: menuKey })) + '</span>';
    return '<nav class="' + classes + '" aria-label="' + escapeHtml(String((menu && menu.name) || 'Navigation'))
      + '" data-menu="' + escapeHtml(menuKey) + '"' + attrs + '>' + menuBody + '</nav>';
  }

  // ── helpers ────────────────────────────────────────────────
  function escapeHtml(v) {
    return String(v).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
      .replace(/\"/g, '&quot;').replace(/'/g, '&#39;');
  }
  function sanitizeUrl(url) {
    var t = String(url).trim();
    if (!t) return '#';
    var lower = t.toLowerCase();
    var bad = ['javascript:', 'data:', 'vbscript:', 'file:', 'blob:', 'about:'];
    for (var i = 0; i < bad.length; i++) if (lower.indexOf(bad[i]) === 0) return '#';
    if (t.charAt(0) === '/' || t.charAt(0) === '#' || t.charAt(0) === '?') return t;
    if (/^https?:\/\//i.test(t) || /^(mailto|tel):/i.test(t)) return t;
    return '#';
  }
  function elementDefinition(tag) { return currentElementCatalog[String(tag || '').toLowerCase()] || null; }

  function managedFormId(node) {
    return node && node.type === 'element' && String((node.props && node.props.tag) || '').toLowerCase() === 'form'
      ? String((node.props && node.props.form_id) || '') : '';
  }

  /**
   * A form element bound to a managed form draws the form as visitors will see
   * it: the server's markup (lib/document/managedFormCanvas), with the node's
   * classes and editor attributes on the <form> where the PHP renderer puts
   * them. It is a picture — no form runtime, its controls made inert after
   * each render, so a click selects the element and nothing submits — with a
   * chip that says where the form is edited. The fields, rules and validation
   * belong to Form Studio; without markup the canvas draws a placeholder that
   * names the form instead.
   */
  function renderManagedForm(node, classes, attrs) {
    var formId = managedFormId(node);
    if (!formId) return null;
    var form = currentManagedForms[formId] || null;
    var markup = form && form.markup && typeof form.markup.body === 'string' ? form.markup : null;
    if (markup) {
      var chip = word('form') + (form.status === 'published' ? '' : ' · ' + word('formDraft')) + ' · ' + word('formEdit');
      return '<form class="' + String(markup.classes || '') + ' ' + classes + '"' + String(markup.attributes || '') + attrs
        + ' data-nc-form-static="' + escapeHtml(formId) + '">'
        + '<span class="nc-form-chip" aria-hidden="true">' + escapeHtml(chip) + '</span>'
        + markup.body + '</form>';
    }
    var name = escapeHtml(form ? String(form.name || word('formFallback')) : word('formFallback'));
    var detail = escapeHtml(form
      ? word('formFields', { count: String(form.field_count || 0) })
        + (Number(form.step_count) > 1 ? ' · ' + word('formSteps', { count: String(form.step_count) }) : '')
        + (form.status === 'published' ? '' : ' · ' + word('formDraft'))
      : word('formMissing'));
    return '<div class="' + classes + ' nc-managed-form"' + attrs + ' data-nc-managed-form="' + escapeHtml(formId) + '">'
      + '<span class="nc-managed-form__label">' + escapeHtml(word('form')) + '</span>'
      + '<span class="nc-managed-form__name">' + name + '</span>'
      + '<span class="nc-managed-form__detail">' + detail + '</span>'
      + '<span class="nc-managed-form__note">' + escapeHtml(word('formNote')) + '</span>'
      + '</div>';
  }

  function renderElement(node, classes, attrs, inner) {
    var tag = String((node.props && node.props.tag) || 'div').toLowerCase();
    var definition = elementDefinition(tag);
    if (!definition) { tag = 'div'; definition = elementDefinition('div'); }
    if (tag === 'form') {
      var managed = renderManagedForm(node, classes, attrs);
      if (managed) return managed;
    }
    if (tag === 'nav') {
      var navMenu = renderNavMenu(node, classes, attrs);
      if (navMenu) return navMenu;
    }
    var allowed = {};
    var attributeNames = definition && Array.isArray(definition.attributes) ? definition.attributes : [];
    for (var ai = 0; ai < attributeNames.length; ai++) allowed[attributeNames[ai]] = 1;
    var booleans = {};
    var booleanNames = definition && Array.isArray(definition.boolean_attributes) ? definition.boolean_attributes : [];
    for (var bi = 0; bi < booleanNames.length; bi++) booleans[booleanNames[bi]] = 1;
    var urlNames = { action: 1, cite: 1, formaction: 1, href: 1, poster: 1, src: 1 };
    var values = node.props && node.props.attributes && typeof node.props.attributes === 'object' ? node.props.attributes : {};
    var rendered = '', targetBlank = false, hasRel = false;
    for (var name in values) {
      if (!Object.prototype.hasOwnProperty.call(values, name)) continue;
      name = String(name).toLowerCase();
      if (!allowed[name] && !/^(aria|data)-[a-z0-9_.:-]+$/.test(name)) continue;
      if (name === 'class' || name === 'style' || name.indexOf('on') === 0) continue;
      var value = values[name];
      if (name === 'target' && String(value) === '_blank') targetBlank = true;
      if (name === 'rel') hasRel = true;
      if (booleans[name]) { if (value === true || value === 1 || value === '1' || value === name) rendered += ' ' + name; continue; }
      if (value == null || value === '') continue;
      if (urlNames[name]) value = sanitizeUrl(value);
      if (name === 'srcset') {
        var candidates = String(value).split(','), safeCandidates = [];
        for (var ci = 0; ci < candidates.length; ci++) {
          var pieces = candidates[ci].trim().split(/\s+/, 2), candidateUrl = sanitizeUrl(pieces[0] || '');
          if (candidateUrl === '#') continue;
          if (pieces[1] && !/^\d+(?:\.\d+)?[wx]$/.test(pieces[1])) continue;
          safeCandidates.push(candidateUrl + (pieces[1] ? ' ' + pieces[1] : ''));
        }
        value = safeCandidates.join(', '); if (!value) continue;
      }
      rendered += ' ' + name + '="' + escapeHtml(value) + '"';
    }
    if (tag === 'a' && targetBlank && !hasRel) rendered += ' rel="noopener noreferrer"';
    var classAttribute = ' class="' + classes + ' nc-html-' + tag.replace(/[^a-z0-9-]/g, '') + '"';
    if (definition && definition.void) return '<' + tag + classAttribute + rendered + attrs + '>';
    return '<' + tag + classAttribute + rendered + attrs + '>' + escapeHtml(String((node.props && node.props.text) || '')) + inner + '</' + tag + '>';
  }
  function enumOf(v, allowed, fallback) { return allowed.indexOf(v) !== -1 ? v : fallback; }
  // Selection metadata as data attributes, so a DOM element can be traced back
  // to its instance, its master node and its slot without any heuristics.
  function selectionAttributes(id) {
    var a = annotationOf(id);
    if (!a) return '';
    var out = '';
    if (a.instance) out += ' data-nc-instance="' + escapeHtml(a.instance) + '"';
    if (a.component) out += ' data-nc-component="' + escapeHtml(a.component) + '"';
    if (a.master) out += ' data-nc-master-node="' + escapeHtml(a.master) + '"';
    if (a.slot) out += ' data-nc-slot="' + escapeHtml(a.slot) + '"';
    if (a.slotRegion) out += ' data-nc-slot-region="' + escapeHtml(a.slotRegion) + '"';
    if (a.ownership) out += ' data-nc-ownership="' + escapeHtml(a.ownership) + '"';
    if (a.editable) out += ' data-nc-editable="1"';
    if (a.structural) out += ' data-nc-structural="1"';
    if (a.field) out += ' data-nc-field="' + escapeHtml(a.field) + '"';
    return out;
  }
  // ── renderer ───────────────────────────────────────────────
  var acc;
  function renderNode(node, editor) {
    if (node.type === 'page') {
      var childrenHtml = '';
      for (var i = 0; i < node.children.length; i++) childrenHtml += renderNode(node.children[i], editor);
      return childrenHtml;
    }
    // A Component's own part is not dragged around on a page: only what this
    // document owns moves.
    var ownership = (annotationOf(node.id) || {}).ownership;
    var movable = structural() && ownership !== 'master';
    var attrs = editor ? ' data-node-id="' + escapeHtml(node.id) + '"' + (movable ? ' draggable="true"' : '') + selectionAttributes(node.id) : '';
    var visibilityClasses = '';
    // Styling is resolved by the builder shell (lib/tailwind/componentClasses)
    // using the same rules the PHP renderer applies, so this runtime holds no
    // styling logic of its own and cannot drift from the published page.
    var classes = node.__classes || ('nc nc-' + String(node.type).replace(/[^a-z0-9-]/g, ''));
    var inner = '';
    for (var c = 0; c < node.children.length; c++) inner += renderNode(node.children[c], editor);

    switch (node.type) {
      case 'element': return renderElement(node, classes, attrs, inner);
      case 'section': return '<section class="' + classes + '"' + attrs + '>' + inner + '</section>';
      case 'container':
      case 'stack':
      case 'grid':
      case 'card':
      case 'carousel': return '<div class="' + classes + '"' + attrs + '>' + inner + '</div>';
      case 'heading':
        var level = Math.max(1, Math.min(6, parseInt(node.props.level, 10) || 2));
        return '<h' + level + ' class="' + classes + '"' + attrs + '>' + escapeHtml(node.props.text || '') + '</h' + level + '>';
      case 'text': return '<p class="' + classes + '"' + attrs + '>' + escapeHtml(node.props.text || '') + '</p>';
      case 'link': return '<a class="' + classes + '" href="' + escapeHtml(sanitizeUrl(node.props.url || '#')) + '"' + attrs + '>' + escapeHtml(node.props.text || '') + '</a>';
      case 'list':
        var items = Array.isArray(node.props.items) ? node.props.items : [];
        var listStyle = enumOf(String(node.props.style || 'checkmark'), ['checkmark', 'bullet', 'numbered'], 'checkmark');
        var listTag = listStyle === 'numbered' ? 'ol' : 'ul';
        var listItemCls = listStyle === 'checkmark' ? part('list', 'checkItem') : part('list', 'item');
        var listHtml = '';
        for (var li = 0; li < items.length; li++) {
          listHtml += '<li' + (listItemCls ? ' class="' + listItemCls + '"' : '') + '>' +
            (listStyle === 'checkmark' ? '<span class="' + part('list', 'checkMarker') + '" aria-hidden="true">\u2713</span>' : '') +
            '<span>' + escapeHtml(String(items[li])) + '</span></li>';
        }
        return '<' + listTag + ' class="' + classes + '"' + attrs + '>' + listHtml + '</' + listTag + '>';
      case 'image':
        var src = String(node.props.src || '').trim();
        if (!src) return '<span class="' + classes + ' ' + part('image', 'placeholder') + '" role="img" aria-label="' + escapeHtml(node.props.alt || '') + '"' + attrs + '></span>';
        return '<img class="' + classes + '" src="' + escapeHtml(sanitizeUrl(src)) + '" alt="' + escapeHtml(node.props.alt || '') + '" loading="lazy"' + attrs + '>';
      case 'video':
        var vsrc = String(node.props.src || '').trim();
        if (!vsrc) return '<div class="' + classes + ' ' + part('image', 'placeholder') + '" role="img" aria-label="Video placeholder"' + attrs + '></div>';
        var poster = String(node.props.poster || '').trim();
        var posterAttr = poster ? ' poster="' + escapeHtml(sanitizeUrl(poster)) + '"' : '';
        var autoplay = node.props.autoplay ? ' autoplay' : '';
        var loop = node.props.loop ? ' loop' : '';
        var muted = node.props.muted ? ' muted' : '';
        var controls = node.props.controls ? ' controls' : '';
        return '<video class="' + classes + '"' + attrs + posterAttr + autoplay + loop + muted + controls + '><source src="' + escapeHtml(sanitizeUrl(vsrc)) + '"></video>';
      case 'embed':
        var eurl = String(node.props.url || '').trim();
        if (!eurl) return '<div class="' + classes + ' ' + part('image', 'placeholder') + '" role="img" aria-label="Embed placeholder"' + attrs + '></div>';
        var etitle = escapeHtml(String(node.props.title || 'Embedded content'));
        return '<div class="' + classes + '"' + attrs + '><iframe class="' + part('embed', 'frame') + '" src="' + escapeHtml(sanitizeUrl(eurl)) + '" allowfullscreen title="' + etitle + '"></iframe></div>';
      case 'icon':
        var iconName = String(node.props.name || 'star').toLowerCase();
        var iconPaths = {
          star: 'M12 2.8l2.8 5.7 6.3.9-4.6 4.4 1.1 6.2-5.6-2.9L6.4 20l1.1-6.2-4.6-4.4 6.3-.9L12 2.8z',
          check: 'M4.5 12.5l4.5 4.5L19.5 6.5l1.5 1.5L9 20 3 14l1.5-1.5z',
          heart: 'M12 21s-8-4.8-8-11a4.5 4.5 0 018-2.8A4.5 4.5 0 0120 10c0 6.2-8 11-8 11z',
          'arrow-right': 'M13 5l7 7-7 7-1.4-1.4 4.6-4.6H4v-2h12.2l-4.6-4.6L13 5z'
        };
        var iconPath = iconPaths[iconName] || iconPaths.star;
        var iconLabel = escapeHtml(String(node.props.label || node.props.name || 'Icon'));
        return '<span class="' + classes + '" role="img" aria-label="' + iconLabel + '"' + attrs + '><svg viewBox="0 0 24 24" fill="currentColor" width="100%" height="100%" aria-hidden="true" focusable="false"><path d="' + iconPath + '"/></svg></span>';
      case 'button':
        return '<a class="' + classes + '" href="' + escapeHtml(sanitizeUrl(node.props.url || '#')) + '"' + attrs + '>' + escapeHtml(node.props.text || '') + '</a>';
      case 'divider': return '<hr class="' + classes + '"' + attrs + '>';
      case 'spacer': return '<div class="' + classes + '" aria-hidden="true"' + attrs + '></div>';
      case 'accordion':
      case 'faq':
        var aopen = node.props.open ? ' open' : '';
        var atitle = escapeHtml(String(node.props.title || node.props.question || 'Accordion item'));
        var atype = node.type === 'faq' ? 'faq' : 'accordion';
        return '<details class="' + classes + ' group"' + attrs + aopen + '><summary class="' + part(atype, 'summary') + '"><span>' + atitle + '</span><span class="' + part(atype, 'chevron') + '" aria-hidden="true">\u25B8</span></summary><div class="' + part(atype, 'panel') + '">' + inner + '</div></details>';
      case 'tabs': return '<div class="' + classes + '"' + attrs + '>' + inner + '</div>';
      case 'testimonial':
        var tquote = escapeHtml(String(node.props.quote || ''));
        var tauthor = escapeHtml(String(node.props.author || ''));
        var trole = escapeHtml(String(node.props.role || ''));
        var tavatar = String(node.props.avatar || '').trim();
        var tavatarHtml = tavatar
          ? '<img class="' + part('testimonial', 'avatar') + '" src="' + escapeHtml(sanitizeUrl(tavatar)) + '" alt="' + tauthor + '">'
          : '<div class="' + part('testimonial', 'avatarFallback') + '">' + (tauthor ? tauthor.charAt(0) : '?') + '</div>';
        return '<div class="' + classes + '"' + attrs + '><blockquote class="' + part('testimonial', 'quote') + '">&ldquo;' + tquote + '&rdquo;</blockquote><div class="' + part('testimonial', 'byline') + '">' + tavatarHtml + '<div><div class="' + part('testimonial', 'author') + '">' + tauthor + '</div>' + (trole ? '<div class="' + part('testimonial', 'role') + '">' + trole + '</div>' : '') + '</div></div></div>';
      case 'pricing':
        var pplan = escapeHtml(String(node.props.plan || 'Pro'));
        var pprice = escapeHtml(String(node.props.price || '$49'));
        var pperiod = escapeHtml(String(node.props.period || '/month'));
        var pfeatures = Array.isArray(node.props.features) ? node.props.features : [];
        var phighlighted = node.props.highlighted;
        var pbtnText = escapeHtml(String(node.props.button_text || 'Get started'));
        var pbtnUrl = escapeHtml(sanitizeUrl(String(node.props.button_url || '#')));
        var phighlight = phighlighted ? ' ' + part('pricing', 'highlighted') : '';
        var pfeaturesHtml = '';
        for (var pi = 0; pi < pfeatures.length; pi++) {
          pfeaturesHtml += '<li class="' + part('pricing', 'feature') + '"><span class="' + part('pricing', 'featureMarker') + '" aria-hidden="true">\u2713</span><span>' + escapeHtml(String(pfeatures[pi])) + '</span></li>';
        }
        return '<div class="' + classes + phighlight + '"' + attrs + '><div class="' + part('pricing', 'plan') + '">' + pplan + '</div><div class="' + part('pricing', 'price') + '">' + pprice + '<span class="' + part('pricing', 'period') + '">' + pperiod + '</span></div><ul class="' + part('pricing', 'features') + '">' + pfeaturesHtml + '</ul><a class="' + part('pricing', 'action') + '" href="' + pbtnUrl + '">' + pbtnText + '</a></div>';
      case 'cta':
        var cheading = escapeHtml(String(node.props.heading || 'Ready to get started?'));
        var csubheading = escapeHtml(String(node.props.subheading || ''));
        var cbtnText = escapeHtml(String(node.props.button_text || 'Start free trial'));
        var cbtnUrl = escapeHtml(sanitizeUrl(String(node.props.button_url || '#')));
        return '<div class="' + classes + '"' + attrs + '><h2 class="' + part('cta', 'heading') + '">' + cheading + '</h2>' + (csubheading ? '<p class="' + part('cta', 'subheading') + '">' + csubheading + '</p>' : '') + '<a class="' + part('cta', 'action') + '" href="' + cbtnUrl + '">' + cbtnText + '</a></div>';
      case 'stats':
        var sitems = Array.isArray(node.props.items) ? node.props.items : [];
        var sitemsHtml = '';
        for (var si = 0; si < sitems.length; si++) {
          var sitem = sitems[si];
          if (!sitem || typeof sitem !== 'object') continue;
          sitemsHtml += '<div><div class="' + part('stats', 'value') + '">' + escapeHtml(String(sitem.value || '')) + '</div><div class="' + part('stats', 'label') + '">' + escapeHtml(String(sitem.label || '')) + '</div></div>';
        }
        return '<div class="' + classes + '"' + attrs + '>' + sitemsHtml + '</div>';
      case 'logo-cloud':
        var lheading = escapeHtml(String(node.props.heading || ''));
        var llogos = Array.isArray(node.props.logos) ? node.props.logos : [];
        var lheadingHtml = lheading ? '<div class="' + part('logo-cloud', 'heading') + '">' + lheading + '</div>' : '';
        var llogosHtml = '';
        for (var lli = 0; lli < llogos.length; lli++) {
          var llogo = llogos[lli];
          if (!llogo || typeof llogo !== 'object') continue;
          var lsrc = String(llogo.src || '').trim();
          var lalt = escapeHtml(String(llogo.alt || ''));
          llogosHtml += lsrc
            ? '<img class="' + part('logo-cloud', 'logo') + '" src="' + escapeHtml(sanitizeUrl(lsrc)) + '" alt="' + lalt + '" loading="lazy">'
            : '<div class="' + part('logo-cloud', 'logoFallback') + '">' + lalt + '</div>';
        }
        return '<div class="' + classes + '"' + attrs + '>' + lheadingHtml + llogosHtml + '</div>';
      // The server's own HTML, filtered there; the sandboxed canvas runs none of its scripts.
      case 'wordpress':
        var wpKind = String(node.props.kind || 'html');
        var wpHtml = currentWordpress[JSON.stringify([node.props.kind == null ? 'html' : node.props.kind, node.props.code == null ? '' : node.props.code])];
        var wpWords = { html: 'wpHtml', post: 'wpPost', comments: 'wpComments', sidebar: 'wpSidebar', 'product-form': 'wpProductForm' };
        return '<div class="' + classes + '"' + attrs + '>' + (wpHtml || '<span class="' + part('template_content', 'label') + '">' + escapeHtml(word(wpWords[wpKind] || 'wpHtml')) + '</span>') + '</div>';
      // A Page Template's content position. It is Builder chrome: the PHP
      // renderer emits it only in editor mode too, so nothing like it ever
      // reaches a published page.
      case 'template_content':
        return '<div class="' + classes + '"' + attrs + ' data-part="template-content"><span class="'
          + part('template_content', 'label') + '">' + escapeHtml(word('pageContent')) + '</span></div>';
      default: return inner ? '<div class="' + classes + '"' + attrs + '>' + inner + '</div>' : '';
    }
  }

  var currentDocumentCss = '';

  // A document that arrived while a text was being edited inline. The DOM
  // keeps the editable element until the edit ends, then draws this.
  var pendingRender = null;

  function render(documentData, themeTokens, documentCss) {
    currentDocument = documentData;
    if (typeof documentCss === 'string') currentDocumentCss = documentCss;
    currentThemeTokens = themeTokens && typeof themeTokens === 'object' ? themeTokens : currentThemeTokens;
    if (editingEl) {
      // Replacing the tree now would end the edit under the author's cursor;
      // the shell already has the typed text, so the redraw simply waits.
      pendingRender = { document: documentData, themeTokens: currentThemeTokens, css: currentDocumentCss };
      return;
    }
    pendingRender = null;
    var html = renderNode(documentData.root, editable);

    // An empty document is left blank on purpose: the editor shell owns the
    // empty state, and it knows what kind of artifact this is.

    // Document CSS arrives compiled from the shell (nc:setDocument.css), built
    // by the shared Tailwind compiler from exactly the classes below. Only the
    // editor's own placeholder chrome is defined here, because it never ships
    // to a published page.
    setDocumentCss(currentDocumentCss);

    var scrollY = window.scrollY, scrollX = window.scrollX;
    var activeEl = document.activeElement && document.activeElement.getAttribute && document.activeElement.getAttribute('data-nc-editing')
      ? document.activeElement.getAttribute('data-node-id') : null;

    document.getElementById('root').innerHTML = html;
    if (window.__ncDebug) console.log('[canvas] rendered', html.length, 'chars, css', currentDocumentCss.length, 'chars, mode', currentMode);
    // A managed form is drawn as visitors see it but cannot be used here: its
    // contents are inert — no focus, no typing, no submit — and a click
    // passes through them to the form element, which selects as before.
    var staticForms = document.querySelectorAll('#root [data-nc-form-static]');
    for (var sfi = 0; sfi < staticForms.length; sfi++) {
      for (var sfc = staticForms[sfi].firstElementChild; sfc; sfc = sfc.nextElementSibling) sfc.setAttribute('inert', '');
    }
    // Flowbite binds to elements, and the canvas replaces them on every
    // render, so its behaviours are re-attached here.
    if (typeof window.__ncFlowbiteInit === 'function') window.__ncFlowbiteInit();
    // A theme switch shows the button for the mode not in use; the site's
    // runtime marks the active one, the canvas (always the light mode) here.
    var modeButtons = document.querySelectorAll('#root button[data-nc-theme-mode]');
    for (var mbi = 0; mbi < modeButtons.length; mbi++) {
      if (modeButtons[mbi].getAttribute('data-nc-theme-mode') === 'light') modeButtons[mbi].setAttribute('data-nc-theme-active', '');
    }

    if (scrollY || scrollX) window.scrollTo(scrollX, scrollY);
    if (activeEl) {
      var el = document.querySelector('[data-node-id="' + activeEl + '"]');
      if (el) el.focus();
    }
    updateOverlays();
    // What the shell offers around the canvas depends on what was drawn: a
    // switch for floating layers, a pointer to the effects the preview runs.
    send({
      type: 'nc:rendered',
      overlays: document.querySelectorAll('#root ' + OVERLAY_SELECTOR.split(',').join(',#root ')).length,
      effects: document.querySelectorAll('#root ' + EFFECT_SELECTOR.split(',').join(',#root ')).length
    });
  }


  // ── overlays ───────────────────────────────────────────────
  // Everything drawn here is editor chrome: marked data-nc-chrome so the
  // pointer handlers below never mistake it for page content.
  var selectOutline, hoverOutline, insertLine, selectLabel, hoverLabel, boxLayer, toolBar, insertBefore, insertAfter, gapInsert, gapLine;
  var ICONS = {
    up: '<path d="m5 12 7-7 7 7"/><path d="M12 19V5"/>',
    down: '<path d="M12 5v14"/><path d="m19 12-7 7-7-7"/>',
    duplicate: '<rect width="14" height="14" x="8" y="8" rx="2"/><path d="M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2"/>',
    remove: '<path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/>',
    plus: '<path d="M5 12h14"/><path d="M12 5v14"/>',
    parent: '<path d="M20 20h-7a4 4 0 0 1-4-4V4"/><path d="m4 9 5-5 5 5"/>',
    menu: '<circle cx="12" cy="12" r="1"/><circle cx="19" cy="12" r="1"/><circle cx="5" cy="12" r="1"/>'
  };
  function icon(name) {
    return '<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + ICONS[name] + '</svg>';
  }
  // All chrome is drawn in one layer as wide as the page that clips at its
  // sides, so an outline around a full-width section, a label or the
  // toolbar never widens the page into a horizontal scrollbar.
  var chromeLayer = null;
  function chrome(tag, id) {
    if (!chromeLayer) {
      chromeLayer = document.createElement('div');
      chromeLayer.id = 'nc-chrome';
      chromeLayer.setAttribute('data-nc-chrome', '');
      document.body.appendChild(chromeLayer);
    }
    var el = document.createElement(tag);
    if (id) el.id = id;
    el.setAttribute('data-nc-chrome', '');
    chromeLayer.appendChild(el);
    return el;
  }
  // The page's width, which the chrome layer has: the view without its scrollbar.
  function pageWidth() {
    return document.documentElement.clientWidth;
  }
  function isChrome(target) {
    return !!(target && target.closest && target.closest('[data-nc-chrome]'));
  }
  // Which structure tools the selection offers, as the shell decided.
  var currentTools = {};
  // The chrome keeps its on-screen size whatever the zoom: the shell scales
  // the frame, the chrome is scaled back by this.
  var chromeScale = 1;
  function ensureOverlays() {
    if (selectOutline) return;
    selectOutline = chrome('div', 'nc-select-outline');
    hoverOutline = chrome('div', 'nc-hover-outline');
    insertLine = chrome('div', 'nc-insert-line');
    selectLabel = chrome('div', 'nc-select-label');
    hoverLabel = chrome('div', 'nc-hover-label');
    boxLayer = chrome('div', 'nc-box-layer');
    toolBar = chrome('div', 'nc-tools');
    insertBefore = chrome('button', null); insertBefore.className = 'nc-insert'; insertBefore.type = 'button'; insertBefore.setAttribute('data-nc-tool', 'insertBefore');
    insertAfter = chrome('button', null); insertAfter.className = 'nc-insert'; insertAfter.type = 'button'; insertAfter.setAttribute('data-nc-tool', 'insertAfter');
    insertBefore.innerHTML = icon('plus'); insertAfter.innerHTML = icon('plus');
    var onTool = function (e) {
      var button = e.target && e.target.closest ? e.target.closest('[data-nc-tool]') : null;
      if (!button || button.disabled || !selectedId) return;
      e.preventDefault();
      e.stopPropagation();
      // Where the button is, so a menu it opens hangs from it.
      var at = button.getBoundingClientRect();
      send({ type: 'nc:tool', tool: button.getAttribute('data-nc-tool'), nodeId: selectedId, x: at.left, y: at.bottom + 4 });
    };
    toolBar.addEventListener('click', onTool);
    insertBefore.addEventListener('click', onTool);
    insertAfter.addEventListener('click', onTool);
    // The "+" on the gap between two sections, for whichever gap the pointer
    // is near — no selection needed first.
    gapLine = chrome('div', 'nc-gap-line');
    gapInsert = chrome('button', 'nc-gap'); gapInsert.type = 'button';
    gapInsert.addEventListener('click', function (e) {
      e.preventDefault();
      e.stopPropagation();
      var target = gapInsert.getAttribute('data-target');
      if (!target) return;
      send({ type: 'nc:tool', tool: gapInsert.getAttribute('data-position') === 'before' ? 'insertBefore' : 'insertAfter', nodeId: target, gap: true });
      hideGap();
    });
    // The one selection colour, handed in by the shell as the admin's accent
    // token — so the canvas, Layers and the inspector mark the same thing the
    // same way.
    var style = document.createElement('style');
    style.textContent =
      ':root{--nc-accent:#2563eb}' +
      '#nc-chrome{position:absolute;left:0;top:0;width:100%;height:0;overflow-x:clip;pointer-events:none;z-index:2147482998}' +
      '#nc-box-layer{position:absolute;left:0;top:0;width:0;height:0;pointer-events:none;z-index:2147482998}' +
      '#nc-box-layer>div{position:absolute;box-sizing:border-box;display:flex;align-items:center;justify-content:center;font:600 9px/1 system-ui,sans-serif;color:rgba(0,0,0,.6);overflow:hidden}' +
      '#nc-box-layer .nc-m{background:rgba(246,178,107,.38)}' +
      '#nc-box-layer .nc-p{background:rgba(147,196,125,.42)}' +
      '#nc-box-layer .nc-c{border:1px dashed color-mix(in srgb,var(--nc-accent) 60%,transparent)}' +
      '#nc-box-layer .nc-size{background:var(--nc-accent);color:#fff;border-radius:3px;padding:2px 5px;white-space:nowrap}' +
      '#nc-tools{position:absolute;display:none;align-items:center;gap:1px;padding:3px;border-radius:9px;background:#14130f;box-shadow:0 0 0 1px rgba(255,255,255,.08),0 8px 24px rgba(0,0,0,.28);z-index:2147483003;pointer-events:auto}' +
      '#nc-tools button,.nc-insert{all:unset;box-sizing:border-box;display:inline-flex;align-items:center;justify-content:center;cursor:pointer}' +
      '#nc-tools button{width:28px;height:26px;border-radius:6px;color:#f4f2ec}' +
      '#nc-tools button:hover{background:rgba(244,242,236,.14)}' +
      '#nc-tools button:focus-visible{box-shadow:0 0 0 2px var(--nc-accent)}' +
      '#nc-tools button[disabled]{opacity:.32;cursor:default;background:none}' +
      '#nc-tools button[data-nc-tool=remove]:hover{background:#c8321f}' +
      '#nc-tools .nc-sep{width:1px;height:16px;margin:0 3px;background:rgba(244,242,236,.18)}' +
      '#nc-gap{all:unset;box-sizing:border-box;position:absolute;display:none;align-items:center;gap:5px;height:26px;padding:0 11px 0 8px;border-radius:999px;background:var(--nc-accent);color:#fff;font:600 11px/1 system-ui,sans-serif;letter-spacing:.01em;white-space:nowrap;cursor:pointer;transform:translate(-50%,-50%);box-shadow:0 0 0 3px rgba(255,255,255,.9),0 8px 20px rgba(0,0,0,.28);z-index:2147483004;pointer-events:auto}' +
      '#nc-gap:hover{filter:brightness(1.06)}' +
      '#nc-gap-line{position:absolute;display:none;height:2px;background:var(--nc-accent);transform:translateY(-1px);z-index:2147483003;pointer-events:none}' +
      '.nc-insert{position:absolute;display:none;width:24px;height:24px;border-radius:999px;background:var(--nc-accent);color:#fff;box-shadow:0 0 0 3px #fff,0 4px 10px rgba(0,0,0,.25);z-index:2147483003;pointer-events:auto}' +
      '.nc-insert:hover{transform:scale(1.12)}' +
      'html[data-nc-overlays=hidden] [data-nc-consent-banner]:not([data-nc-overlay-keep]),html[data-nc-overlays=hidden] [data-nc-overlay]:not([data-nc-overlay-keep]){display:none!important}' +
      'html[data-nc-mode=content] [data-nc-field=text]{cursor:text}' +
      // The template's content position is editor chrome, drawn in the
      // editor's colours whatever the site's theme makes of "muted".
      '[data-part=template-content]{background:repeating-linear-gradient(45deg,color-mix(in srgb,var(--nc-accent) 7%,transparent) 0 10px,transparent 10px 20px)!important;border:2px dashed color-mix(in srgb,var(--nc-accent) 60%,transparent)!important;border-radius:10px!important}' +
      '[data-part=template-content]>span{color:var(--nc-accent)!important;font:600 13px/1.2 system-ui,sans-serif!important;letter-spacing:.02em!important;text-transform:none!important}' +
      // Pointing at the canvas selects, it does not follow links or press buttons.
      '#root a,#root button,#root [role=button]{cursor:default}' +
      // Without specificity, so a position the form's own classes set wins.
      ':where([data-nc-form-static]){position:relative}' +
      // Above the form's top edge, like the selection labels, so it never covers a field.
      '.nc-form-chip{position:absolute;bottom:100%;right:0;margin-bottom:4px;z-index:2;pointer-events:none;font:600 10px/1 system-ui,sans-serif;letter-spacing:0;text-transform:none;padding:4px 8px;border-radius:999px;background:#111827;color:#f9fafb;box-shadow:0 0 0 2px #fff;white-space:nowrap;max-width:calc(100% - 24px);overflow:hidden;text-overflow:ellipsis}' +
      '#nc-select-outline{position:absolute;box-sizing:border-box;pointer-events:none;border:2px solid var(--nc-accent);border-radius:2px;z-index:2147483000;display:none}' +
      '#nc-hover-outline{position:absolute;box-sizing:border-box;pointer-events:none;border:1px dashed color-mix(in srgb,var(--nc-accent) 55%,transparent);background:color-mix(in srgb,var(--nc-accent) 4%,transparent);border-radius:2px;z-index:2147482999;display:none}' +
      '#nc-insert-line{position:absolute;box-sizing:border-box;pointer-events:none;height:3px;background:var(--nc-accent);border-radius:2px;z-index:2147483001;display:none;box-shadow:0 0 0 1px rgba(255,255,255,.8)}' +
      '#nc-insert-line.nc-vertical{width:3px;height:auto}' +
      '#nc-insert-line.nc-inside{height:auto;background:color-mix(in srgb,var(--nc-accent) 8%,transparent);border:2px dashed var(--nc-accent);box-shadow:none}' +
      '#nc-select-label{position:absolute;pointer-events:none;background:var(--nc-accent);color:#fff;font:600 10px/1 system-ui,sans-serif;padding:3px 6px;border-radius:4px;z-index:2147483002;display:none;white-space:nowrap;max-width:320px;overflow:hidden;text-overflow:ellipsis}' +
      '#nc-hover-label{position:absolute;pointer-events:none;background:color-mix(in srgb,var(--nc-accent) 85%,transparent);color:#fff;font:500 10px/1 system-ui,sans-serif;padding:2px 5px;border-radius:3px;z-index:2147483002;display:none;white-space:nowrap;max-width:320px;overflow:hidden;text-overflow:ellipsis}' +
      '[data-nc-editing]{outline:2px solid var(--nc-accent) !important;cursor:text}' +
      '[contenteditable]:focus{outline:2px solid var(--nc-accent) !important}';
    document.head.appendChild(style);
  }

  function setAccent(color) {
    if (typeof color !== 'string' || !/^[#a-zA-Z0-9(),.%\s-]+$/.test(color)) return;
    document.documentElement.style.setProperty('--nc-accent', color);
  }

  function outlineFor(el) {
    ensureOverlays();
    var rect = el.getBoundingClientRect();
    return { left: rect.left + window.scrollX, top: rect.top + window.scrollY, width: rect.width, height: rect.height };
  }

  // What an overlay calls a node: the shell's product-language label, with the
  // Component it belongs to in front — "Section Header · Headline".
  function labelFor(id) {
    var a = annotationOf(id);
    var name = '';
    if (a) name = a.context ? a.context + ' · ' + a.label : a.label;
    else if (currentDocument) {
      var node = findNodeById(currentDocument.root, id);
      if (node) name = node.name || (node.type === 'element' ? '<' + String(node.props.tag || 'div') + '>' : node.type);
    }
    if (currentDocument) {
      var n = findNodeById(currentDocument.root, id);
      if (n && n.metadata.repeat_index !== undefined) name += ' · ' + word('item', { number: String(Number(n.metadata.repeat_index) + 1) });
    }
    return name;
  }

  function updateOverlays() {
    ensureOverlays();
    var el = selectedId ? document.querySelector('[data-node-id="' + selectedId + '"]') : null;
    keepOverlayOf(el);
    if (el && !editingEl) {
      var pos = outlineFor(el);
      // Two pixels outside the selection, so the frame never covers its
      // edge — and just inside where it meets the page's side or top, so a
      // full-width section keeps all four sides in view.
      var frameLeft = Math.max(0, pos.left - 2);
      var frameTop = Math.max(0, pos.top - 2);
      var frameRight = Math.min(pageWidth(), pos.left + pos.width + 2);
      selectOutline.style.left = frameLeft + 'px';
      selectOutline.style.top = frameTop + 'px';
      selectOutline.style.width = Math.max(0, frameRight - frameLeft) + 'px';
      selectOutline.style.height = pos.top + pos.height + 2 - frameTop + 'px';
      selectOutline.style.display = 'block';
      selectLabel.textContent = labelFor(selectedId);
      selectLabel.style.display = 'block';
      placeLabel(selectLabel, pos, 4);
      drawBoxModel(boxModel ? el : null);
      drawTools(editable && hasTools() ? pos : null);
    } else {
      hideSelect();
    }
    if (!hoverTargetId) hoverOutline.style.display = 'none';
  }

  // A name above its element's top-left corner, moved left where the
  // element ends near the page's right side, so it is never cut off there.
  function placeLabel(label, pos, gap) {
    label.style.transformOrigin = 'bottom left';
    label.style.transform = 'scale(' + chromeScale + ')';
    label.style.left = Math.max(0, Math.min(pos.left, pageWidth() - label.offsetWidth * chromeScale)) + 'px';
    label.style.top = Math.max(window.scrollY, pos.top - gap - label.offsetHeight * chromeScale) + 'px';
  }

  function hideSelect() {
    selectOutline.style.display = 'none';
    selectLabel.style.display = 'none';
    drawBoxModel(null);
    drawTools(null);
  }

  // A floating layer that holds the selection stays visible while overlays
  // are hidden — selecting the banner's text in Layers shows the banner.
  function keepOverlayOf(el) {
    var kept = document.querySelectorAll('[data-nc-overlay-keep]');
    var holder = el && el.closest ? el.closest(OVERLAY_SELECTOR) : null;
    for (var ki = 0; ki < kept.length; ki++) if (kept[ki] !== holder) kept[ki].removeAttribute('data-nc-overlay-keep');
    if (holder) holder.setAttribute('data-nc-overlay-keep', '');
  }

  // Layout mode shows where the space comes from: margin (orange) and
  // padding (green) as the browser's own developer tools draw them, the
  // children of a flex or grid container outlined, and the element's size.
  function drawBoxModel(el) {
    if (!boxLayer) return;
    if (!el) { boxLayer.innerHTML = ''; return; }
    var cs = getComputedStyle(el);
    var r = el.getBoundingClientRect();
    var sx = window.scrollX, sy = window.scrollY;
    var num = function (v) { return parseFloat(v) || 0; };
    var m = [num(cs.marginTop), num(cs.marginRight), num(cs.marginBottom), num(cs.marginLeft)];
    var b = [num(cs.borderTopWidth), num(cs.borderRightWidth), num(cs.borderBottomWidth), num(cs.borderLeftWidth)];
    var p = [num(cs.paddingTop), num(cs.paddingRight), num(cs.paddingBottom), num(cs.paddingLeft)];
    var left = r.left + sx, top = r.top + sy, w = r.width, h = r.height;
    var html = '';
    var box = function (cls, x, y, bw, bh, value) {
      if (bw <= 0 || bh <= 0) return;
      var text = value >= 1 && Math.min(bw, bh) >= 11 ? String(Math.round(value)) : '';
      html += '<div class="' + cls + '" style="left:' + x + 'px;top:' + y + 'px;width:' + bw + 'px;height:' + bh + 'px">' + text + '</div>';
    };
    // Margin: outside the border box.
    box('nc-m', left - m[3], top - m[0], w + m[1] + m[3], m[0], m[0]);
    box('nc-m', left - m[3], top + h, w + m[1] + m[3], m[2], m[2]);
    box('nc-m', left - m[3], top, m[3], h, m[3]);
    box('nc-m', left + w, top, m[1], h, m[1]);
    // Padding: inside the border.
    var il = left + b[3], it = top + b[0], iw = w - b[1] - b[3], ih = h - b[0] - b[2];
    box('nc-p', il, it, iw, p[0], p[0]);
    box('nc-p', il, it + ih - p[2], iw, p[2], p[2]);
    box('nc-p', il, it + p[0], p[3], ih - p[0] - p[2], p[3]);
    box('nc-p', il + iw - p[1], it + p[0], p[1], ih - p[0] - p[2], p[1]);
    if (/flex|grid/.test(cs.display)) {
      var kids = el.children;
      for (var ci = 0; ci < kids.length && ci < 60; ci++) {
        if (!kids[ci].getAttribute || !kids[ci].getAttribute('data-node-id')) continue;
        var kr = kids[ci].getBoundingClientRect();
        if (kr.width <= 0 || kr.height <= 0) continue;
        html += '<div class="nc-c" style="left:' + (kr.left + sx) + 'px;top:' + (kr.top + sy) + 'px;width:' + kr.width + 'px;height:' + kr.height + 'px"></div>';
      }
    }
    html += '<div class="nc-size" style="left:' + (left + w) + 'px;top:' + (top + h + m[2] + 4) + 'px;transform:translateX(-100%)">' + Math.round(w) + ' × ' + Math.round(h) + '</div>';
    boxLayer.innerHTML = html;
  }

  function hasTools() {
    for (var key in currentTools) if (currentTools[key] !== undefined) return true;
    return false;
  }

  // ── the gap between sections ───────────────────────────────
  // Near the edge between two of the blocks the shell names (a page's
  // sections), a "+" offers to insert one right there. The selected block's
  // own edges have their "+" already.
  var gapTargets = [];
  var gapPointer = null;
  var gapFrame = false;
  function hideGap() {
    if (gapInsert) gapInsert.style.display = 'none';
    if (gapLine) gapLine.style.display = 'none';
  }
  function updateGap() {
    ensureOverlays();
    if (!gapPointer || !gapTargets.length || !editable || currentMode !== 'design' || editingEl) { hideGap(); return; }
    var best = null;
    for (var gi = 0; gi < gapTargets.length; gi++) {
      var block = document.querySelector('[data-node-id="' + gapTargets[gi] + '"]');
      if (!block) continue;
      var r = block.getBoundingClientRect();
      if (r.height <= 0 || gapPointer.x < r.left || gapPointer.x > r.right) continue;
      var below = Math.abs(gapPointer.y - r.bottom);
      if (below <= 18 && gapTargets[gi] !== selectedId && (!best || below < best.d)) best = { d: below, id: gapTargets[gi], position: 'after', y: r.bottom, left: r.left, width: r.width };
      if (gi === 0) {
        var above = Math.abs(gapPointer.y - r.top);
        if (above <= 18 && gapTargets[gi] !== selectedId && (!best || above < best.d)) best = { d: above, id: gapTargets[gi], position: 'before', y: r.top, left: r.left, width: r.width };
      }
    }
    if (!best) { hideGap(); return; }
    gapInsert.innerHTML = icon('plus') + '<span>' + escapeHtml(word('insertHere')) + '</span>';
    gapInsert.style.transform = 'translate(-50%,-50%) scale(' + chromeScale + ')';
    gapInsert.setAttribute('data-target', best.id);
    gapInsert.setAttribute('data-position', best.position);
    var y = best.y + window.scrollY;
    gapInsert.style.left = (best.left + best.width / 2 + window.scrollX) + 'px';
    gapInsert.style.top = Math.max(window.scrollY + 14, y) + 'px';
    gapInsert.style.display = 'inline-flex';
    gapLine.style.left = (best.left + window.scrollX) + 'px';
    gapLine.style.width = best.width + 'px';
    gapLine.style.top = y + 'px';
    gapLine.style.display = 'block';
  }
  document.addEventListener('mousemove', function (e) {
    if (!gapTargets.length) return;
    gapPointer = { x: e.clientX, y: e.clientY };
    if (gapFrame) return;
    gapFrame = true;
    requestAnimationFrame(function () { gapFrame = false; updateGap(); });
  });

  // What the selection actually looks like, for the inspector: a field the
  // author never set still shows the value the theme and the cascade gave
  // it ("auto · 72px") instead of an empty "not set".
  var computedProperties = [];
  function hex(value) {
    var m = /^rgba?\(\s*(\d+)[,\s]+(\d+)[,\s]+(\d+)(?:[,\s/]+([\d.]+%?))?\s*\)$/.exec(value);
    if (!m) return value;
    var alpha = m[4] === undefined ? 1 : (m[4].indexOf('%') > 0 ? parseFloat(m[4]) / 100 : parseFloat(m[4]));
    if (alpha === 0) return 'transparent';
    var out = '#' + [m[1], m[2], m[3]].map(function (n) { var h = Number(n).toString(16); return h.length === 1 ? '0' + h : h; }).join('');
    return alpha < 1 ? out + ' · ' + Math.round(alpha * 100) + '%' : out;
  }
  function reportComputed() {
    if (!computedProperties.length) return;
    var el = selectedId ? document.querySelector('[data-node-id="' + selectedId + '"]') : null;
    if (!el) { send({ type: 'nc:computed', nodeId: selectedId, values: {} }); return; }
    var cs = getComputedStyle(el);
    var values = {};
    for (var ci = 0; ci < computedProperties.length; ci++) {
      var property = computedProperties[ci];
      var raw = String(cs.getPropertyValue(property) || '').trim();
      if (/color/.test(property)) raw = hex(raw);
      else if (property === 'font-family') raw = raw.split(',')[0].replace(/["']/g, '').trim();
      else if (/^-?\d*\.\d+px$/.test(raw)) raw = Math.round(parseFloat(raw)) + 'px';
      values[property] = raw;
    }
    // The rendered box too, which "auto" so often means.
    var box = el.getBoundingClientRect();
    values['--width'] = Math.round(box.width) + 'px';
    values['--height'] = Math.round(box.height) + 'px';
    send({ type: 'nc:computed', nodeId: selectedId, values: values });
  }

  // The selection's own toolbar, and a "+" on its top and bottom edge that
  // inserts a section right there. The shell says which tools the selection
  // offers — the same list its inspector and context menu offer — and the
  // canvas only draws them where the selection is.
  function drawTools(pos) {
    if (!toolBar) return;
    if (!pos) {
      toolBar.style.display = 'none';
      insertBefore.style.display = 'none';
      insertAfter.style.display = 'none';
      return;
    }
    var html = '';
    // "+" is here too: the one on the block's bottom edge is out of view
    // while the top of a tall section is being looked at.
    var order = ['parent', 'up', 'down', 'duplicate', 'insertAfter', 'remove', 'menu'];
    var drawn = 0;
    for (var ti = 0; ti < order.length; ti++) {
      var tool = order[ti];
      if (currentTools[tool] === undefined) continue;
      if ((tool === 'up' || tool === 'remove' || tool === 'menu') && drawn > 0) html += '<span class="nc-sep"></span>';
      html += '<button type="button" data-nc-tool="' + tool + '"' + (currentTools[tool] ? '' : ' disabled') + ' title="' + escapeHtml(word(tool)) + '" aria-label="' + escapeHtml(word(tool)) + '">' + icon(tool === 'insertAfter' ? 'plus' : tool) + '</button>';
      drawn++;
    }
    toolBar.innerHTML = html;
    toolBar.style.display = html ? 'flex' : 'none';
    // Above the selection's top-right corner, clear of what is selected; a
    // selection at the top of the page or taller than the view keeps it
    // inside, following the view down so it stays in reach while scrolling.
    toolBar.style.transformOrigin = 'top left';
    toolBar.style.transform = 'scale(' + chromeScale + ')';
    var barHeight = (toolBar.offsetHeight || 32) * chromeScale, barWidth = (toolBar.offsetWidth || 160) * chromeScale;
    var viewTop = window.scrollY + 6;
    var above = pos.top - barHeight - 6;
    // Inside the block the bar keeps clear of the "+" on its top edge.
    var inset = currentTools.edges && currentTools.insertBefore ? 18 * chromeScale : 6;
    var top = above >= viewTop
      ? above
      : Math.max(pos.top + inset, Math.min(viewTop + inset - 6, pos.top + pos.height - barHeight - 6));
    toolBar.style.top = top + 'px';
    toolBar.style.left = Math.max(window.scrollX + 4, Math.min(pos.left + pos.width - barWidth, window.scrollX + pageWidth() - barWidth - 6)) + 'px';
    var center = pos.left + pos.width / 2 - 12;
    insertBefore.style.transform = insertAfter.style.transform = 'scale(' + chromeScale + ')';
    insertBefore.title = word('insertBefore'); insertBefore.setAttribute('aria-label', word('insertBefore'));
    insertAfter.title = word('insertAfter'); insertAfter.setAttribute('aria-label', word('insertAfter'));
    // The edge "+" belongs to the blocks a page is a sequence of (edges).
    insertBefore.style.display = currentTools.insertBefore && currentTools.edges ? 'inline-flex' : 'none';
    insertAfter.style.display = currentTools.insertAfter && currentTools.edges ? 'inline-flex' : 'none';
    insertBefore.style.left = center + 'px';
    insertBefore.style.top = Math.max(0, pos.top - 12) + 'px';
    insertAfter.style.left = center + 'px';
    insertAfter.style.top = pos.top + pos.height - 12 + 'px';
  }

  function findNodeById(root, id) {
    if (root.id === id) return root;
    for (var i = 0; i < root.children.length; i++) {
      var f = findNodeById(root.children[i], id);
      if (f) return f;
    }
    return null;
  }

  function isDescendantOf(node, ancestorId) {
    // Check if node is a descendant of the node with ancestorId
    // by walking up the tree from node's children
    function contains(child, targetId) {
      if (child.id === targetId) return true;
      for (var i = 0; i < child.children.length; i++) {
        if (contains(child.children[i], targetId)) return true;
      }
      return false;
    }
    // node is the target; check if any of ancestorId's descendants include node
    var ancestor = findNodeById(currentDocument.root, ancestorId);
    if (!ancestor) return false;
    return contains(ancestor, node.id);
  }

  function findParentById(root, childId) {
    for (var i = 0; i < root.children.length; i++) {
      if (root.children[i].id === childId) return root;
      var found = findParentById(root.children[i], childId);
      if (found) return found;
    }
    return null;
  }

  // ── state & messaging ──────────────────────────────────────
  var selectedId = null;
  var hoverTargetId = null;
  var pendingHoverRaf = false;

  function send(msg) {
    try { window.parent.postMessage(Object.assign({ __nc: true }, msg), '*'); } catch (e) { /* noop */ }
  }

  function deepestNodeElement(el) {
    while (el && el !== document.body) {
      if (el.getAttribute && el.getAttribute('data-node-id')) return el;
      el = el.parentElement;
    }
    return null;
  }

  // The node a click or hover means: what was pointed at, as an author names
  // it. A text, an image or a link where there is one; otherwise the nearest
  // block the document arranges — a click on a section's background takes
  // the section, never an anonymous wrapper inside it. Alt (deep) takes the
  // innermost element whatever it is, for the wrapper that does need styling.
  // Without design rights only content is ever picked.
  function selectableElement(target, deep) {
    var el = deepestNodeElement(target);
    if (!el) return null;
    if (deep && currentMode === 'design') return el;
    for (var cursor = el; cursor && cursor !== document.body; cursor = cursor.parentElement) {
      if (!cursor.getAttribute || !cursor.getAttribute('data-node-id')) continue;
      if (cursor.getAttribute('data-nc-editable')) return cursor;
      if (currentMode === 'design' && cursor.getAttribute('data-nc-structural')) return cursor;
    }
    return null;
  }

  // Whether a node's own text can be typed into where it is drawn.
  function inlineEditable(el) {
    if (!el || !currentDocument) return null;
    var node = findNodeById(currentDocument.root, el.getAttribute('data-node-id'));
    if (!node || !EDITABLE_TYPES[node.type] || (node.type === 'element' && (node.children.length || (elementDefinition(node.props.tag) || {}).void))) return null;
    // A managed form's text is the form's own, edited in Form Studio.
    if (managedFormId(node)) return null;
    return node;
  }

  document.addEventListener('click', function (e) {
    if (isEditing(e.target) || isChrome(e.target)) return;
    var el = selectableElement(e.target, e.altKey);
    if (el && el.getAttribute('data-node-id')) {
      var id = el.getAttribute('data-node-id');
      // A second click on the selected text puts the cursor in it, the way a
      // text field behaves — no double-click to discover.
      var node = id === selectedId && !e.altKey && el.getAttribute('data-nc-field') === 'text' ? inlineEditable(el) : null;
      e.preventDefault();
      if (node) { startInlineEdit(el, node); return; }
      selectedId = id;
      send({ type: 'nc:select', nodeId: selectedId, deep: !!e.altKey });
    } else if (!deepestNodeElement(e.target)) {
      selectedId = null;
      send({ type: 'nc:select', nodeId: null });
    } else {
      e.preventDefault();
    }
    updateOverlays();
  }, true);

  // The canvas never submits a form, whatever reaches one.
  document.addEventListener('submit', function (e) { e.preventDefault(); }, true);

  // Right-click selects like a click and asks the shell for the node's menu;
  // the shell draws it, since a sandboxed frame has no menu of its own.
  document.addEventListener('contextmenu', function (e) {
    if (isEditing(e.target) || isChrome(e.target)) return;
    e.preventDefault();
    var el = selectableElement(e.target, e.altKey);
    if (!el) return;
    selectedId = el.getAttribute('data-node-id');
    send({ type: 'nc:select', nodeId: selectedId, deep: !!e.altKey });
    updateOverlays();
    send({ type: 'nc:contextMenu', nodeId: selectedId, x: e.clientX, y: e.clientY });
  }, true);

  document.addEventListener('mouseover', function (e) {
    if (isChrome(e.target)) return;
    var el = selectableElement(e.target, e.altKey);
    hoverTargetId = el ? el.getAttribute('data-node-id') : null;
    if (!pendingHoverRaf) {
      pendingHoverRaf = true;
      requestAnimationFrame(function () {
        pendingHoverRaf = false;
        ensureOverlays();
        if (hoverTargetId && hoverTargetId !== selectedId) {
          var hel = document.querySelector('[data-node-id="' + hoverTargetId + '"]');
          if (hel) {
            var pos = outlineFor(hel);
            hoverOutline.style.left = pos.left + 'px';
            hoverOutline.style.top = pos.top + 'px';
            hoverOutline.style.width = pos.width + 'px';
            hoverOutline.style.height = pos.height + 'px';
            hoverOutline.style.display = 'block';
            hoverLabel.textContent = labelFor(hoverTargetId);
            hoverLabel.style.display = hoverLabel.textContent ? 'block' : 'none';
            placeLabel(hoverLabel, pos, 3);
          }
        } else {
          hoverOutline.style.display = 'none';
          hoverLabel.style.display = 'none';
        }
        updateOverlays();
      });
    }
  });
  document.addEventListener('mouseleave', function () {
    hoverTargetId = null;
    gapPointer = null;
    hideGap();
    if (hoverOutline) { hoverOutline.style.display = 'none'; hoverLabel.style.display = 'none'; }
  });

  // ── inline editing ─────────────────────────────────────────
  var EDITABLE_TYPES = { heading: 1, text: 1, link: 1, button: 1, element: 1 };
  var originalText = null;
  var editingEl = null;

  function isEditing(el) {
    return !!(editingEl && (el === editingEl || (editingEl.contains && editingEl.contains(el))));
  }

  // A double-click on a text edits it where it stands — only what the shell
  // marked as a text field, so the edit always lands in the field the
  // inspector shows (a translation, an override) and never beside it.
  document.addEventListener('dblclick', function (e) {
    // The double-click's second click already started the edit on a selected text.
    if (!editable || isChrome(e.target) || isEditing(e.target)) return;
    var el = deepestNodeElement(e.target);
    var node = inlineEditable(el);
    if (!node || el.getAttribute('data-nc-field') !== 'text') return;
    e.preventDefault();
    selectedId = el.getAttribute('data-node-id');
    send({ type: 'nc:select', nodeId: selectedId });
    startInlineEdit(el, node);
  });

  // A draggable block around the text would turn selecting words into
  // dragging the section; dragging pauses while the text is typed into.
  var pausedDraggables = [];
  function pauseDragging(el) {
    for (var cursor = el; cursor && cursor !== document.body; cursor = cursor.parentElement) {
      if (cursor.getAttribute && cursor.getAttribute('draggable') === 'true') {
        cursor.setAttribute('draggable', 'false');
        pausedDraggables.push(cursor);
      }
    }
  }
  function resumeDragging() {
    for (var pi = 0; pi < pausedDraggables.length; pi++) pausedDraggables[pi].setAttribute('draggable', 'true');
    pausedDraggables = [];
  }

  function startInlineEdit(el, node) {
    commitInlineEdit();
    editingEl = el;
    originalText = String(node.props.text || '');
    liveSent = false;
    pauseDragging(el);
    el.setAttribute('contenteditable', 'plaintext-only');
    el.setAttribute('data-nc-editing', '1');
    // Typing is reported as it happens, so the inspector, the dirty state and
    // the undo history follow the canvas keystroke by keystroke; leaving the
    // element ends the edit like Enter does, so a click into the inspector
    // never loses what was typed.
    el.addEventListener('input', onInlineInput);
    el.addEventListener('blur', onInlineBlur);
    el.focus();
    try {
      var range = document.createRange(); range.selectNodeContents(el);
      var sel = window.getSelection(); sel.removeAllRanges(); sel.addRange(range);
    } catch (err) { /* noop */ }
    // The text's own outline replaces the selection chrome while typing.
    updateOverlays();
  }

  var liveSent = false;
  var liveTimer = null;

  function editedText() {
    return (editingEl.textContent || '').replace(/\u00a0/g, ' ').trim();
  }

  function onInlineInput() {
    if (!editingEl || liveTimer) return;
    liveTimer = setTimeout(function () {
      liveTimer = null;
      if (!editingEl) return;
      liveSent = true;
      send({ type: 'nc:inlineEdit', nodeId: editingEl.getAttribute('data-node-id'), text: editedText(), live: true });
    }, 60);
  }

  function onInlineBlur() {
    if (editingEl) commitInlineEdit();
  }

  function commitInlineEdit(cancel) {
    if (!editingEl) return;
    var el = editingEl;
    var nodeId = el.getAttribute('data-node-id');
    var newText = cancel ? originalText : editedText();
    var changed = newText !== originalText;
    if (liveTimer) { clearTimeout(liveTimer); liveTimer = null; }
    el.removeEventListener('input', onInlineInput);
    el.removeEventListener('blur', onInlineBlur);
    el.removeAttribute('contenteditable');
    el.removeAttribute('data-nc-editing');
    resumeDragging();
    editingEl = null;
    if (pendingRender) {
      var pending = pendingRender;
      pendingRender = null;
      render(pending.document, pending.themeTokens, pending.css);
    } else {
      // The local copy shows the final text until the shell's document
      // arrives, so the canvas never flashes the old value.
      var edited = currentDocument ? findNodeById(currentDocument.root, nodeId) : null;
      if (edited) edited.props.text = newText;
      render(currentDocument, currentThemeTokens);
    }
    if (cancel) {
      if (liveSent) send({ type: 'nc:inlineEdit', nodeId: nodeId, text: originalText, cancel: true });
    } else if (changed || liveSent) {
      send({ type: 'nc:inlineEdit', nodeId: nodeId, text: newText });
    }
    liveSent = false;
    originalText = null;
  }

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Enter' && editingEl && !e.shiftKey) { e.preventDefault(); commitInlineEdit(); return; }
    if (e.key === 'Escape' && editingEl) {
      commitInlineEdit(true);
      return;
    }
    // Forward keys to the builder shell (delete/undo/copy/paste …).
    if (isEditing(e.target)) return;
    send({ type: 'nc:key', key: e.key, ctrlKey: e.ctrlKey || e.metaKey, shiftKey: e.shiftKey, altKey: e.altKey });
    if (['Backspace', 'Delete'].indexOf(e.key) !== -1
      || ((e.ctrlKey || e.metaKey) && ['z', 'y', 'Z', 'Y', 's', 'S', 'd', 'D', 'c', 'C', 'v', 'V', 'k', 'K', '=', '+', '-', '0', '\\'].indexOf(e.key) !== -1)
      || (e.altKey && (e.key === 'ArrowUp' || e.key === 'ArrowDown'))) {
      e.preventDefault();
    }
  });

  // ── drag & drop ────────────────────────────────────────────
  var dragCounter = 0;
  var draggedNodeId = null;

  document.addEventListener('dragstart', function (e) {
    if (!structural()) { e.preventDefault(); return; }
    var target = e.target;
    while (target && target.getAttribute) {
      var nid = target.getAttribute('data-node-id');
      if (nid) break;
      target = target.parentNode;
    }
    if (!target || !target.getAttribute) return;
    var nid = target.getAttribute('data-node-id');
    if (!nid) return;
    draggedNodeId = nid;
    e.dataTransfer.effectAllowed = 'move';
    e.dataTransfer.setData('application/x-nc-component', JSON.stringify({ moveNodeId: nid }));
  });

  document.addEventListener('dragend', function () {
    draggedNodeId = null;
    if (insertLine) insertLine.style.display = 'none';
  });

  // Whether a drop may land beside this node, or inside it. A part of a
  // Component master takes nothing: its structure is the Component's. The
  // shell says so per node; without annotations everything is this document's.
  function dropRole(el) {
    var id = el.getAttribute('data-node-id');
    var a = annotationOf(id);
    var node = currentDocument ? findNodeById(currentDocument.root, id) : null;
    if (!a || a.ownership === undefined) {
      var legacyContainers = { section: 1, container: 1, stack: 1, grid: 1, card: 1, carousel: 1, tabs: 1, accordion: 1, faq: 1 };
      var isContainer = !!node && (!!legacyContainers[node.type] || (node.type === 'element' && !(elementDefinition(node.props.tag) || {}).void));
      return { beside: true, inside: isContainer, region: false };
    }
    var region = !!a.slotRegion;
    return { beside: a.ownership !== 'master', inside: region || (a.ownership !== 'master' && !!a.container), region: region };
  }

  function computeInsertion(clientX, clientY) {
    var elements = document.elementsFromPoint(clientX, clientY);
    var target = null;
    for (var i = 0; i < elements.length; i++) {
      var el = elements[i];
      if (el.getAttribute && el.getAttribute('data-node-id')) { target = el; break; }
    }
    if (!currentDocument) return null;
    if (!target) {
      var rootRect = document.getElementById('root').getBoundingClientRect();
      showIndicator(rootRect, false, false, true);
      return { parentId: currentDocument.root.id, index: currentDocument.root.children.length, targetId: currentDocument.root.id, position: 'inside' };
    }

    // A drop on a Component's own part means "beside the Component" (or into
    // its slot, when the part is one), so walk up until a node can take it.
    var role = dropRole(target);
    while (target && !role.beside && !role.inside) {
      target = target.parentElement ? deepestNodeElement(target.parentElement) : null;
      if (!target) break;
      role = dropRole(target);
    }
    if (!target) return null;

    var nodeId = target.getAttribute('data-node-id');
    var node = findNodeById(currentDocument.root, nodeId);
    if (!node) return null;

    // Skip the dragged node and its descendants as drop targets
    if (draggedNodeId && (nodeId === draggedNodeId || isDescendantOf(node, draggedNodeId))) {
      return null;
    }

    var rect = target.getBoundingClientRect();
    var horizontalParent = false;
    var axisValue = clientY;
    var axisStart = rect.top;
    var axisSize = rect.height;
    var parent = findParentById(currentDocument.root, nodeId);
    if (parent && parent.type === 'stack' && String((parent.props && parent.props.direction) || 'column') === 'row') {
      horizontalParent = true;
      axisValue = clientX; axisStart = rect.left; axisSize = rect.width;
    }
    var ratio = axisSize ? (axisValue - axisStart) / axisSize : 0.5;
    var position;
    if (role.region || !role.beside) {
      // A slot region is a place to put things, not a thing to put things beside.
      position = 'inside';
    } else {
      position = ratio < 0.25 ? 'before' : ratio > 0.75 ? 'after' : (role.inside ? 'inside' : (ratio < 0.5 ? 'before' : 'after'));
    }

    if (position === 'inside') {
      showIndicator(rect, false, false, true);
      return { parentId: nodeId, index: node.children.length, targetId: nodeId, position: position };
    }
    if (!parent) return null;
    var targetIndex = parent.children.findIndex(function (child) { return child.id === nodeId; });
    var after = position === 'after';
    showIndicator(rect, horizontalParent, after, false);
    return { parentId: parent.id, index: targetIndex + (after ? 1 : 0), targetId: nodeId, position: position };
  }

  function showIndicator(rect, horizontal, after, around) {
    ensureOverlays();
    insertLine.className = around ? 'nc-inside' : (horizontal ? 'nc-vertical' : '');
    insertLine.style.display = 'block';
    if (around) {
      insertLine.style.left = rect.left + window.scrollX + 'px';
      insertLine.style.top = rect.top + window.scrollY + 'px';
      insertLine.style.width = rect.width + 'px';
      insertLine.style.height = '3px';
    } else if (horizontal) {
      var x = after ? rect.right + window.scrollX : rect.left + window.scrollX;
      insertLine.style.left = (x - 1) + 'px';
      insertLine.style.top = rect.top + window.scrollY + 'px';
      insertLine.style.height = rect.height + 'px';
      insertLine.style.width = '3px';
    } else {
      var y = after ? rect.bottom + window.scrollY : rect.top + window.scrollY;
      insertLine.style.left = rect.left + window.scrollX + 'px';
      insertLine.style.top = (y - 1) + 'px';
      insertLine.style.width = rect.width + 'px';
      insertLine.style.height = '3px';
    }
  }

  document.addEventListener('dragover', function (e) {
    if (!structural()) return;
    e.preventDefault();
    e.dataTransfer.dropEffect = draggedNodeId ? 'move' : 'copy';
    computeInsertion(e.clientX, e.clientY);
  });
  document.addEventListener('dragleave', function () {
    dragCounter++;
    setTimeout(function () {
      dragCounter--;
      if (dragCounter <= 0) { dragCounter = 0; ensureOverlays(); insertLine.style.display = 'none'; }
    }, 50);
  });
  document.addEventListener('drop', function (e) {
    if (!structural()) return;
    e.preventDefault();
    ensureOverlays();
    insertLine.style.display = 'none';
    var spot = computeInsertion(e.clientX, e.clientY);
    var nodeType = null, moveNodeId = null, nodeProps = null, nodeStyles = null, nodeChildren = null, componentId = null;
    try {
      var data = JSON.parse(e.dataTransfer.getData('application/x-nc-component') || '{}');
      nodeType = data.nodeType || null;
      moveNodeId = data.moveNodeId || null;
      nodeProps = data.props || null;
      nodeStyles = data.styles || null;
      nodeChildren = data.children || null;
      // A reusable Component travels as its id: the editor knows its master, its
      // root element and its revision, so the drop stays a single fact.
      componentId = data.componentId || null;
    } catch (err) { /* noop */ }
    if (spot && (nodeType || moveNodeId || componentId)) {
       send({ type: 'nc:drop', parentId: spot.parentId, index: spot.index, targetId: spot.targetId, position: spot.position, nodeType: nodeType, moveNodeId: moveNodeId, componentId: componentId, props: nodeProps, styles: nodeStyles, children: nodeChildren });
    }
  });

  // ── authoring regions ──────────────────────────────────────
  // Named regions (today: a Component's slots) are drawn as editor chrome keyed
  // off data-node-id, which only exists while editing — the published markup and
  // the document itself stay untouched.
  var regionStyle = null;
  function setRegions(regions) {
    if (!regionStyle) {
      regionStyle = document.createElement('style');
      regionStyle.id = 'nc-region-css';
      document.head.appendChild(regionStyle);
    }
    var rules = [];
    if (regions && typeof regions === 'object') {
      for (var nodeId in regions) {
        if (!Object.prototype.hasOwnProperty.call(regions, nodeId)) continue;
        if (!/^[A-Za-z0-9_:.-]+$/.test(nodeId)) continue;
        var label = String(regions[nodeId]).replace(/["\\\n\r]/g, ' ');
        var selector = '[data-node-id="' + nodeId + '"]';
        rules.push(selector + '{outline:1px dashed color-mix(in srgb,var(--nc-accent) 50%,transparent);outline-offset:2px;position:relative}');
        // An empty region has no height of its own; it still needs to be a
        // visible, hittable target while authoring.
        rules.push(selector + ':empty{min-height:40px;background:repeating-linear-gradient('
          + '45deg,color-mix(in srgb,var(--nc-accent) 5%,transparent),color-mix(in srgb,var(--nc-accent) 5%,transparent) 6px,transparent 6px,transparent 12px)}');
        rules.push(selector + '::after{content:"' + label + '";position:absolute;top:0;right:0;transform:translateY(-100%);'
          + 'background:color-mix(in srgb,var(--nc-accent) 90%,transparent);color:#fff;font:600 9px/1 system-ui,sans-serif;padding:2px 4px;'
          + 'border-radius:3px 3px 0 0;pointer-events:none;z-index:2147482998}');
      }
    }
    regionStyle.textContent = rules.join('');
  }

  // ── resize reporting ───────────────────────────────────────
  function reportHeight() { send({ type: 'nc:height', height: document.documentElement.scrollHeight }); }
  window.addEventListener('resize', reportHeight);

  new MutationObserver(reportHeight).observe(document.getElementById('root'), { childList: true, subtree: true });

  // Chrome follows what it marks: a resize reflows the page, and a sticky
  // header or a tall section's toolbar moves while the canvas scrolls.
  var overlayFrame = false;
  function scheduleOverlays() {
    if (overlayFrame) return;
    overlayFrame = true;
    requestAnimationFrame(function () { overlayFrame = false; updateOverlays(); });
  }
  window.addEventListener('resize', scheduleOverlays);
  window.addEventListener('scroll', scheduleOverlays, { passive: true });

  function setOverlaysVisible(visible) {
    overlaysVisible = !!visible;
    if (overlaysVisible) document.documentElement.removeAttribute('data-nc-overlays');
    else document.documentElement.setAttribute('data-nc-overlays', 'hidden');
  }
  setOverlaysVisible(false);
  setModeAttribute();

  window.addEventListener('message', function (e) {
    var data = e.data;
    if (!data || typeof data !== 'object' || !data.__ncCmd) return;
    try {
      handleCommand(data);
    } catch (err) {
      // A failure inside the sandbox is invisible from the shell, so it is
      // reported there instead of leaving a silently blank canvas.
      send({ type: 'nc:error', command: String(data.type), message: String(err && err.stack ? err.stack : err) });
    }
  });

  function handleCommand(data) {
    if (data.debug) window.__ncDebug = true;
    if (window.__ncDebug) console.log('[canvas] command', data.type);
    switch (data.type) {
      case 'nc:setDocument':
        selectedId = null;
        if (typeof data.editable === 'boolean') editable = data.editable;
        setBreakpoints(data.breakpoints);
        currentElementCatalog = {};
        var catalog = Array.isArray(data.elementCatalog) ? data.elementCatalog : [];
        for (var eci = 0; eci < catalog.length; eci++) currentElementCatalog[catalog[eci].tag] = catalog[eci];
        currentManagedForms = data.managedForms && typeof data.managedForms === 'object' ? data.managedForms : {};
        currentWordpress = data.wordpress && typeof data.wordpress === 'object' ? data.wordpress : {};
        menusKnown = !!(data.menus && typeof data.menus === 'object');
        currentMenus = menusKnown ? data.menus : {};
        currentParts = data.componentParts && typeof data.componentParts === 'object' ? data.componentParts : currentParts;
        currentAnnotations = data.annotations && typeof data.annotations === 'object' ? data.annotations : {};
        if (MODES[data.mode]) { currentMode = data.mode; setModeAttribute(); }
        if (data.wording && typeof data.wording === 'object') {
          for (var wordKey in data.wording) if (typeof data.wording[wordKey] === 'string' && data.wording[wordKey]) words[wordKey] = data.wording[wordKey];
        }
        ensureOverlays();
        if (data.accent) setAccent(data.accent);
        if (typeof data.baseCss === 'string') setDocumentBaseCss(data.baseCss);
        render(data.document, data.themeTokens || null, data.css);
        reportHeight();
        break;
      case 'nc:setThemeCss':
        setThemeCss(data.css);
        break;
      case 'nc:setRegions':
        setRegions(data.regions);
        break;
      case 'nc:setBreakpoints':
        setBreakpoints(data.breakpoints);
        if (currentDocument) render(currentDocument, currentThemeTokens, currentDocumentCss);
        break;
      case 'nc:setSelection':
        selectedId = data.nodeId;
        if (data.tools && typeof data.tools === 'object') currentTools = data.tools;
        updateOverlays();
        reportComputed();
        if (selectedId) {
          var el = document.querySelector('[data-node-id="' + selectedId + '"]');
          // A block taller than the view is brought in by its top, where its
          // name and toolbar are; anything else just far enough to be seen.
          if (el && data.scrollIntoView) el.scrollIntoView({ block: el.getBoundingClientRect().height > window.innerHeight ? 'start' : 'nearest', behavior: 'smooth' });
        }
        break;
      case 'nc:setEditable':
        editable = !!data.enabled;
        if (currentDocument) render(currentDocument, currentThemeTokens, currentDocumentCss);
        break;
      case 'nc:debugPointer': {
        // Test hook, debug only: dispatches a real pointer event at canvas
        // coordinates so an automated browser that cannot reach into a scaled
        // frame still drives the exact same click and double-click handlers.
        if (!window.__ncDebug) break;
        var pointerTarget = document.elementFromPoint(Number(data.x) || 0, Number(data.y) || 0);
        if (!pointerTarget) { send({ type: 'nc:debugPointer', hit: null }); break; }
        if (data.kind === 'drop' || data.kind === 'dragover' || data.kind === 'contextmenu') {
          // A drag carries its payload the way a library drag does, so the
          // same drop handler runs with the same data.
          var transfer = typeof DataTransfer === 'function' ? new DataTransfer() : null;
          if (transfer && data.payload) transfer.setData('application/x-nc-component', String(data.payload));
          var dragEvent = data.kind === 'contextmenu'
            ? new MouseEvent('contextmenu', { bubbles: true, cancelable: true, clientX: Number(data.x) || 0, clientY: Number(data.y) || 0, view: window })
            : new DragEvent(data.kind, { bubbles: true, cancelable: true, clientX: Number(data.x) || 0, clientY: Number(data.y) || 0, dataTransfer: transfer });
          pointerTarget.dispatchEvent(dragEvent);
          send({ type: 'nc:debugPointer', hit: pointerTarget.tagName + '#' + (pointerTarget.getAttribute('data-node-id') || ''), indicator: insertLine ? insertLine.style.display + ' ' + insertLine.className : null });
          break;
        }
        var eventType = data.kind === 'dblclick' ? 'dblclick' : data.kind === 'mouseover' ? 'mouseover' : 'click';
        pointerTarget.dispatchEvent(new MouseEvent(eventType, { bubbles: true, cancelable: true, clientX: Number(data.x) || 0, clientY: Number(data.y) || 0, view: window }));
        send({ type: 'nc:debugPointer', hit: pointerTarget.tagName + '#' + (pointerTarget.getAttribute('data-node-id') || '') + ' ' + String(pointerTarget.textContent || '').trim().slice(0, 60) });
        break;
      }
      case 'nc:debugRect': {
        if (!window.__ncDebug) break;
        var rectEl = data.nodeId ? document.querySelector('[data-node-id="' + data.nodeId + '"]') : null;
        var rectText = data.text ? Array.prototype.find.call(document.querySelectorAll('[data-node-id]'), function (el) { return String(el.textContent || '').trim().indexOf(String(data.text)) === 0; }) : null;
        var rectSelector = data.selector ? document.querySelector(String(data.selector)) : null;
        var found = rectEl || rectSelector || rectText;
        var r = found ? found.getBoundingClientRect() : null;
        send({ type: 'nc:debugRect', nodeId: found ? found.getAttribute('data-node-id') : null, rect: r ? { x: r.left, y: r.top, w: r.width, h: r.height } : null, attrs: found ? { instance: found.getAttribute('data-nc-instance'), master: found.getAttribute('data-nc-master-node'), component: found.getAttribute('data-nc-component'), slot: found.getAttribute('data-nc-slot'), editable: found.getAttribute('data-nc-editable'), field: found.getAttribute('data-nc-field') } : null, text: found ? String(found.textContent || '').trim().slice(0, 80) : null, selected: selectedId, label: selectLabel ? selectLabel.textContent : null });
        break;
      }
      case 'nc:scrollTo': {
        var scrollTarget = data.nodeId ? document.querySelector('[data-node-id="' + data.nodeId + '"]') : null;
        if (scrollTarget) scrollTarget.scrollIntoView({ block: 'start', behavior: 'smooth' });
        break;
      }
      case 'nc:setMode':
        if (MODES[data.mode]) { currentMode = data.mode; setModeAttribute(); }
        commitInlineEdit();
        // Draggability is an attribute, so the tree is drawn again; the
        // document itself is untouched.
        if (currentDocument) render(currentDocument, currentThemeTokens, currentDocumentCss);
        break;
      case 'nc:reveal': {
        var revealed = data.nodeId ? document.querySelector('[data-node-id="' + data.nodeId + '"]') : null;
        if (!revealed) break;
        var share = Math.max(0.15, Math.min(1, Number(data.visible) || 1));
        var box = revealed.getBoundingClientRect();
        var room = window.innerHeight * share;
        // Already in the visible part (its top, at least): nothing moves.
        if (box.top >= 24 && box.top <= room - 40) break;
        window.scrollTo({ top: Math.max(0, window.scrollY + box.top - Math.min(48, room * 0.2)), behavior: 'smooth' });
        break;
      }
      case 'nc:setChromeScale':
        chromeScale = Math.max(0.5, Math.min(4, Number(data.scale) || 1));
        updateOverlays();
        break;
      case 'nc:setGaps':
        gapTargets = Array.isArray(data.ids) ? data.ids.filter(function (id) { return typeof id === 'string'; }) : [];
        updateGap();
        break;
      case 'nc:setInspect':
        boxModel = !!data.boxModel;
        if (Array.isArray(data.properties)) computedProperties = data.properties.filter(function (p) { return typeof p === 'string'; });
        updateOverlays();
        reportComputed();
        break;
      case 'nc:setOverlays':
        setOverlaysVisible(!!data.visible);
        updateOverlays();
        break;
      case 'nc:startEdit': {
        var editTarget = data.nodeId ? document.querySelector('[data-node-id="' + data.nodeId + '"]') : null;
        var editNode = inlineEditable(editTarget);
        if (editNode) {
          selectedId = data.nodeId;
          startInlineEdit(editTarget, editNode);
        }
        break;
      }
      case 'nc:commitEdit':
        commitInlineEdit();
        break;
    }
  }

  send({ type: 'nc:ready' });
})();
`;
