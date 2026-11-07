/**
 * What the studio adds to the page on its canvas, and what it accepts back.
 *
 * The page is the real one, drawn by the production renderer into a sandboxed
 * frame; it only carries marks for what can be edited: a section
 * (`data-sig="page/section"`), a text (`data-sig-text="prop"`) and a picture
 * (`data-sig-image="prop"`). This script turns the marks into direct
 * manipulation — click words and type, click a picture to replace it, move a
 * section with the bar at its edge — and reports each act as a message.
 * It changes nothing itself except the words being typed.
 *
 * No React, no `@/` imports: `web/tests` loads this file directly.
 */

export type CanvasMessage =
  | { type: 'select'; place: string | null }
  | { type: 'text'; place: string; text: string }
  | { type: 'picture'; place: string }
  | { type: 'move'; place: string; by: -1 | 1 }
  | { type: 'remove'; place: string }
  | { type: 'layout'; place: string; by: -1 | 1 }
  | { type: 'scroll'; y: number };

export interface CanvasWords { up: string; down: string; remove: string; previous: string; next: string; picture: string }

const PLACE = /^[a-z0-9_-]{1,40}\/[a-z0-9_-]{1,40}(\/[a-z0-9_]{1,60})?$/;

/** A message of the canvas, or null: the frame is a page and may post anything. */
export function canvasMessage(data: unknown): CanvasMessage | null {
  const outer = data as { __studio?: unknown } | null;
  const message = outer !== null && typeof outer === 'object' ? outer.__studio as Record<string, unknown> | undefined : undefined;
  if (message === undefined || message === null || typeof message !== 'object') return null;
  const place = typeof message.place === 'string' && PLACE.test(message.place) ? message.place : null;
  switch (message.type) {
    case 'scroll':
      return typeof message.y === 'number' && Number.isFinite(message.y) ? { type: 'scroll', y: Math.max(0, message.y) } : null;
    case 'select':
      return { type: 'select', place };
    case 'text':
      return place !== null && typeof message.text === 'string' ? { type: 'text', place, text: message.text.slice(0, 2000) } : null;
    case 'picture':
    case 'remove':
      return place !== null ? { type: message.type, place } : null;
    case 'move':
    case 'layout':
      return place !== null && (message.by === 1 || message.by === -1) ? { type: message.type, place, by: message.by } : null;
    default:
      return null;
  }
}

/** The script itself, as text: it runs inside the frame, away from the app. */
function studio(words: CanvasWords, state: { y: number; selected: string | null }) {
  const post = (message: object) => window.parent.postMessage({ __studio: message }, '*');
  const css = document.createElement('style');
  css.textContent = `
    [data-sig-text]{cursor:text}
    [data-sig-text]:hover{outline:1px dashed currentColor;outline-offset:4px}
    [data-sig-text][contenteditable]{outline:2px solid #ff4a1c!important;outline-offset:4px;-webkit-user-select:text;user-select:text}
    img[data-sig-image]{cursor:pointer}
    #nc-studio{position:absolute;pointer-events:none;box-shadow:inset 0 0 0 2px #ff4a1c;z-index:2147483000;display:none}
    #nc-studio div{position:absolute;top:10px;right:10px;display:flex;pointer-events:auto;background:#14130f;border-radius:999px;padding:4px;box-shadow:0 8px 30px rgba(0,0,0,.35)}
    #nc-studio button,#nc-photo{all:unset;box-sizing:border-box;cursor:pointer;color:#f4f2ec;display:grid;place-items:center;border-radius:999px}
    #nc-studio button{width:36px;height:36px}
    #nc-studio button:hover{background:rgba(255,255,255,.16)} #nc-studio button:focus-visible{outline:2px solid #ff4a1c}
    #nc-studio button[hidden]{display:none}
    #nc-photo{position:absolute;z-index:2147483001;display:none;background:#14130f;font:500 13px/1 system-ui,sans-serif;padding:11px 16px;pointer-events:none}`;
  document.head.append(css);

  const box = document.createElement('div');
  box.id = 'nc-studio';
  const bar = document.createElement('div');
  box.append(bar);
  const photo = document.createElement('span');
  photo.id = 'nc-photo';
  photo.textContent = words.picture;
  const svg = (d: string) => `<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="${d}"/></svg>`;
  let selected: HTMLElement | null = null;
  const place = (el: Element | null) => el?.closest<HTMLElement>('[data-sig]')?.dataset.sig ?? null;
  const button = (label: string, path: string, act: () => void) => {
    const b = document.createElement('button');
    b.type = 'button';
    b.title = label;
    b.setAttribute('aria-label', label);
    b.innerHTML = svg(path);
    b.addEventListener('click', (event) => { event.stopPropagation(); act(); });
    bar.append(b);
    return b;
  };
  const send = (type: string, by?: number) => { const at = place(selected); if (at) post({ type, place: at, by }); };
  button(words.previous, 'M15 18l-6-6 6-6', () => send('layout', -1));
  button(words.next, 'M9 18l6-6-6-6', () => send('layout', 1));
  const own = [
    button(words.up, 'M12 19V5M5 12l7-7 7 7', () => send('move', -1)),
    button(words.down, 'M12 5v14M19 12l-7 7-7-7', () => send('move', 1)),
    button(words.remove, 'M18 6L6 18M6 6l12 12', () => send('remove')),
  ];
  document.body.append(box, photo);

  const draw = () => {
    if (selected === null || !selected.isConnected) { box.style.display = 'none'; return; }
    const r = selected.getBoundingClientRect();
    const fixed = getComputedStyle(selected).position === 'fixed';
    box.style.cssText = `display:block;position:${fixed ? 'fixed' : 'absolute'};left:${r.left + (fixed ? 0 : scrollX)}px;top:${r.top + (fixed ? 0 : scrollY)}px;width:${r.width}px;height:${r.height}px`;
    // The bar stays in view while a tall section scrolls by.
    bar.style.top = `${Math.max(10, Math.min(r.height - 54, 10 - r.top + (selected.dataset.sig?.startsWith('frame/') ? 0 : 76)))}px`;
  };
  const select = (el: HTMLElement | null, tell = true) => {
    selected = el;
    const frame = el?.dataset.sig?.startsWith('frame/') ?? false;
    own.forEach((b) => { b.hidden = frame; });
    draw();
    if (tell) post({ type: 'select', place: place(el) });
  };

  let editing: HTMLElement | null = null;
  let before = '';
  const finish = (keep: boolean) => {
    if (editing === null) return;
    const el = editing;
    editing = null;
    el.removeAttribute('contenteditable');
    const text = el.innerText.replace(/\u00a0/g, ' ').replace(/\s*\n\s*/g, ' ').trim();
    if (!keep || text === before) { el.textContent = before; return; }
    el.textContent = text;
    post({ type: 'text', place: `${place(el)}/${el.dataset.sigText}`, text });
    draw();
  };
  const edit = (el: HTMLElement) => {
    if (editing === el) return;
    finish(true);
    // Words split up for motion become one text again before they are edited.
    before = (el.getAttribute('aria-label') ?? el.textContent ?? '').replace(/\s+/g, ' ').trim();
    if (el.children.length > 0) { el.textContent = before; el.removeAttribute('aria-label'); }
    editing = el;
    el.setAttribute('contenteditable', 'plaintext-only');
    el.focus();
  };

  // Capturing: the page's own handlers (menus, links, accordions) come second.
  document.addEventListener('click', (event) => {
    const target = event.target as Element;
    if (target.closest('#nc-studio')) return;
    if (editing !== null && editing.contains(target)) { event.preventDefault(); event.stopPropagation(); return; }
    finish(true);
    const section = target.closest<HTMLElement>('[data-sig]');
    if (section !== selected) select(section);
    const text = target.closest<HTMLElement>('[data-sig-text]');
    const image = target.closest<HTMLElement>('[data-sig-image]') ?? under(event, section);
    if (text) {
      event.preventDefault();
      if (!text.closest('summary, button')) event.stopPropagation();
      edit(text);
    } else if (image && !target.closest('a, button')) {
      event.preventDefault();
      event.stopPropagation();
      post({ type: 'picture', place: `${place(image)}/${image.dataset.sigImage}` });
    }
  }, true);
  // A veil or a frame may lie over a picture; the click still means the picture.
  function under(event: MouseEvent, section: HTMLElement | null): HTMLElement | null {
    if (section === null) return null;
    return ([...section.querySelectorAll<HTMLElement>('[data-sig-image]')].find((img) => {
      const r = img.getBoundingClientRect();
      return event.clientX >= r.left && event.clientX <= r.right && event.clientY >= r.top && event.clientY <= r.bottom;
    })) ?? null;
  }
  document.addEventListener('pointermove', (event) => {
    const target = event.target as Element;
    const section = target.closest?.<HTMLElement>('[data-sig]') ?? null;
    const image = target.closest?.('[data-sig-text], a, button, #nc-studio') ? null : under(event, section);
    photo.style.display = image ? 'block' : 'none';
    if (image) { photo.style.left = `${event.pageX + 14}px`; photo.style.top = `${event.pageY + 14}px`; }
  }, { passive: true });
  document.addEventListener('keydown', (event) => {
    if (editing === null) { if (event.key === 'Escape') select(null); return; }
    event.stopPropagation();
    if (event.key === 'Escape') { event.preventDefault(); finish(false); }
    if (event.key === 'Enter') { event.preventDefault(); finish(true); }
  }, true);
  document.addEventListener('focusout', (event) => { if (event.target === editing) finish(true); });
  document.addEventListener('submit', (event) => { event.preventDefault(); event.stopPropagation(); }, true);
  addEventListener('scroll', draw, { passive: true });
  addEventListener('resize', draw);
  new ResizeObserver(draw).observe(document.body);
  addEventListener('message', (event) => {
    const command = (event.data as { __studio?: { select?: string | null } } | null)?.__studio;
    if (command === undefined || event.source !== window.parent) return;
    const el = command.select ? document.querySelector<HTMLElement>(`[data-sig="${CSS.escape(command.select)}"]`) : null;
    select(el, false);
    if (el && !command.select?.startsWith('frame/')) el.scrollIntoView({ block: 'start', behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
  });
  if (state.selected) select(document.querySelector<HTMLElement>(`[data-sig="${CSS.escape(state.selected)}"]`), false);
}

/** Keeps the page where it was when it is drawn again. */
function keepPlace(y: number) {
  const go = () => window.scrollTo({ top: y, behavior: 'instant' });
  if (y > 0) { go(); addEventListener('load', go); }
  addEventListener('scroll', () => window.parent.postMessage({ __studio: { type: 'scroll', y: window.scrollY } }, '*'), { passive: true });
}

/** `source` as a call inside a script element; no `<` may close it. */
function inline(source: string, ...args: unknown[]): string {
  return `<script>(${source})(${args.map((arg) => JSON.stringify(arg)).join(',').replace(/</g, '\\u003c')})</script>`;
}

/** The page as the canvas shows it: kept in place and, unless only looked at, editable. */
export function canvasDocument(html: string, options: { y: number; selected: string | null; words: CanvasWords | null }): string {
  const scripts = inline(keepPlace.toString(), options.y) + (options.words ? inline(studio.toString(), options.words, { y: options.y, selected: options.selected }) : '');

  return html.replace(/<\/body>/i, () => `${scripts}</body>`);
}
