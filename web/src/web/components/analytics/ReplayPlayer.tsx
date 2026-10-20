/**
 * Plays a recorded session back.
 *
 * The recorder shipped a serialised document and the changes to it; the
 * player rebuilds that document inside a frame that runs no script of the
 * page, and replays the changes, the pointer, the scrolling and the
 * masked input activity on a timeline. Nothing is fetched from the
 * recorded site except what the page's own markup references.
 */
import { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import { Pause, Play, SkipBack, SkipForward } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { useTranslation } from '@/i18n/I18nProvider';
import { cn } from '@/lib/utils';
import type { ReplayDetail } from '../../lib/analyticsApi';

type Entry = [string, number, unknown];

interface SerializedNode { i: number; t: number; n?: string; a?: Record<string, string>; c?: SerializedNode[]; v?: string }

async function decodeChunk(chunk: ReplayDetail['chunks'][number]): Promise<Entry[]> {
  let json = chunk.data;
  if (chunk.encoding === 'gzip') {
    const bytes = Uint8Array.from(atob(chunk.data), (c) => c.charCodeAt(0));
    if (typeof DecompressionStream === 'undefined') return [];
    const stream = new Blob([bytes]).stream().pipeThrough(new DecompressionStream('gzip'));
    json = await new Response(stream).text();
  }
  try {
    const parsed = JSON.parse(json);
    return Array.isArray(parsed) ? (parsed as Entry[]) : [];
  } catch {
    return [];
  }
}

const SPEEDS = [1, 2, 4, 8];

/** Attributes a rebuilt node may carry: structure, presentation, accessibility, SVG geometry — never a handler or a frame source. */
const REPLAY_ATTRIBUTES = new Set([
  'id', 'class', 'style', 'title', 'lang', 'dir', 'role', 'hidden', 'tabindex', 'name', 'type', 'value', 'placeholder', 'checked', 'selected', 'disabled', 'readonly', 'multiple', 'for',
  'href', 'rel', 'media', 'src', 'srcset', 'sizes', 'alt', 'width', 'height', 'loading', 'decoding', 'poster', 'colspan', 'rowspan', 'span', 'start', 'reversed', 'open', 'label', 'charset', 'content', 'crossorigin',
  'viewbox', 'xmlns', 'xmlns:xlink', 'preserveaspectratio', 'd', 'fill', 'fill-rule', 'fill-opacity', 'clip-rule', 'clip-path', 'mask', 'stroke', 'stroke-width', 'stroke-linecap', 'stroke-linejoin', 'stroke-dasharray', 'stroke-dashoffset', 'stroke-opacity', 'stroke-miterlimit', 'opacity',
  'transform', 'x', 'y', 'x1', 'y1', 'x2', 'y2', 'cx', 'cy', 'r', 'rx', 'ry', 'points', 'offset', 'stop-color', 'stop-opacity', 'gradientunits', 'gradienttransform', 'font-size', 'font-family', 'font-weight', 'text-anchor', 'dominant-baseline', 'vector-effect',
]);
const REPLAY_URL_ATTRIBUTES = new Set(['href', 'src', 'srcset', 'poster']);

/**
 * The value a recorded attribute is rebuilt with, or null to leave it off.
 * Replay data is whatever an anonymous visitor posted, so this is an
 * allow-list for the snapshot and the mutations alike: names compared in
 * lower case, links inert, no script URL, nothing that loads a frame.
 */
export function replayAttribute(tag: string, rawName: string, value: string, rel = ''): string | null {
  const name = rawName.toLowerCase();
  if (name.startsWith('on')) return null;
  if (!REPLAY_ATTRIBUTES.has(name) && !/^(data|aria)-[a-z0-9_.:-]+$/.test(name)) return null;
  if (tag === 'iframe' || tag === 'frame' || tag === 'object' || tag === 'embed') { if (name === 'src' || name === 'srcset') return null; }
  if (tag === 'meta' && name === 'content') return null;
  if (tag === 'a' && name === 'href') return '#';
  if (tag === 'link' && name === 'href' && !/stylesheet/i.test(rel)) return null;
  if (REPLAY_URL_ATTRIBUTES.has(name) && /(^|,)\s*(javascript|vbscript|data:text\/html|data:image\/svg)/i.test(value.replace(/[\u0000-\u0020]+/g, ''))) return null;
  return value;
}

export function ReplayPlayer({ replay, className }: { replay: ReplayDetail; className?: string }) {
  const { t } = useTranslation();
  const frame = useRef<HTMLIFrameElement | null>(null);
  const nodes = useRef(new Map<number, Node>());
  const [entries, setEntries] = useState<Entry[] | null>(null);
  const [position, setPosition] = useState(0);
  const [playing, setPlaying] = useState(false);
  const [speed, setSpeed] = useState(1);
  const [cursor, setCursor] = useState<{ x: number; y: number; click: boolean } | null>(null);
  const [viewport, setViewport] = useState<{ w: number; h: number }>({ w: replay.viewport_w ?? 1280, h: replay.viewport_h ?? 800 });
  const [ready, setReady] = useState(false);
  const applied = useRef(0);
  const lastTick = useRef<number | null>(null);

  useEffect(() => {
    let cancelled = false;
    Promise.all([...replay.chunks].sort((a, b) => a.seq - b.seq).map(decodeChunk)).then((lists) => {
      if (cancelled) return;
      // Each page of the session restarts the recorder's clock; the chunks
      // of a later page are offset so the timeline stays monotonic.
      const merged: Entry[] = [];
      let offset = 0;
      let lastAt = 0;
      for (const list of lists) {
        for (const entry of list) {
          if (entry[0] === 'snap' && merged.length > 0 && entry[1] < lastAt) offset += lastAt + 500;
          const at = entry[1] + offset;
          merged.push([entry[0], at, entry[2]]);
          lastAt = entry[1];
        }
      }
      setEntries(merged);
    });
    return () => { cancelled = true; };
  }, [replay]);

  const duration = useMemo(() => (entries && entries.length ? entries[entries.length - 1][1] : 0), [entries]);

  const build = useCallback((doc: Document, node: SerializedNode): Node | null => {
    if (node.t === 3) { const text = doc.createTextNode(node.v ?? ''); nodes.current.set(node.i, text); return text; }
    if (node.t === 8) { const comment = doc.createComment(''); nodes.current.set(node.i, comment); return comment; }
    const tag = (node.n ?? 'div').toLowerCase();
    if (tag === 'script' || tag === 'noscript') return null;
    let element: Element;
    try { element = doc.createElement(tag === 'html' || tag === 'head' || tag === 'body' ? 'div' : tag); } catch { element = doc.createElement('div'); }
    if (tag === 'html' || tag === 'head' || tag === 'body') element.setAttribute('data-replay-root', tag);
    for (const [name, value] of Object.entries(node.a ?? {})) {
      const safe = replayAttribute(tag, name, String(value), node.a?.rel ?? '');
      if (safe === null) continue;
      try { element.setAttribute(name.toLowerCase(), safe); } catch { /* invalid attribute name */ }
    }
    if (element instanceof HTMLInputElement || element instanceof HTMLTextAreaElement) {
      element.value = node.a?.value ?? '';
      if (node.a?.checked !== undefined && element instanceof HTMLInputElement) element.checked = true;
    }
    for (const child of node.c ?? []) { const built = build(doc, child); if (built) element.appendChild(built); }
    nodes.current.set(node.i, element);
    return element;
  }, []);

  const apply = useCallback((entry: Entry) => {
    const doc = frame.current?.contentDocument;
    if (!doc) return;
    const [type, , payload] = entry;
    const p = payload as Record<string, unknown>;
    if (type === 'snap') {
      nodes.current.clear();
      doc.open();
      doc.write('<!DOCTYPE html><html><head><meta charset="utf-8"><base target="_blank"></head><body></body></html>');
      doc.close();
      const root = p.node as SerializedNode;
      const built = build(doc, root);
      if (built) {
        // The recorded <html> becomes a div under the frame's own body; its
        // head children (styles) still apply because they are in the document.
        const styleNodes = Array.from((built as Element).querySelectorAll('[data-replay-root="head"] > *'));
        for (const node of styleNodes) doc.head.appendChild(node);
        doc.body.appendChild(built);
      }
      const style = doc.createElement('style');
      style.textContent = 'html,body{margin:0}[data-replay-root="html"],[data-replay-root="body"]{display:block}*{pointer-events:none!important}';
      doc.head.appendChild(style);
      setViewport({ w: Number(p.w ?? viewport.w), h: Number(p.h ?? viewport.h) });
      const scroll = p.scroll as number[] | undefined;
      if (scroll) doc.defaultView?.scrollTo(scroll[0], scroll[1]);
      setReady(true);
      return;
    }
    if (type === 'mut') {
      for (const id of (p.rem as number[] | undefined) ?? []) { const node = nodes.current.get(id); node?.parentNode?.removeChild(node); nodes.current.delete(id); }
      for (const add of (p.adds as Array<{ p: number; s: number | null; n: SerializedNode }> | undefined) ?? []) {
        const parent = nodes.current.get(add.p);
        if (!parent) continue;
        const built = build(doc, add.n);
        if (!built) continue;
        const before = add.s !== null ? nodes.current.get(add.s) ?? null : null;
        try { parent.insertBefore(built, before && before.parentNode === parent ? before : null); } catch { /* detached */ }
      }
      for (const attr of (p.attr as Array<{ id: number; a: string; v: string | null }> | undefined) ?? []) {
        const node = nodes.current.get(attr.id);
        if (!(node instanceof Element) || typeof attr.a !== 'string') continue;
        try {
          if (attr.v === null) { node.removeAttribute(attr.a); continue; }
          const safe = replayAttribute(node.tagName.toLowerCase(), attr.a, String(attr.v), node.getAttribute('rel') ?? '');
          if (safe === null) node.removeAttribute(attr.a); else node.setAttribute(attr.a.toLowerCase(), safe);
        } catch { /* invalid */ }
      }
      for (const text of (p.txt as Array<{ id: number; v: string }> | undefined) ?? []) {
        const node = nodes.current.get(text.id);
        if (node) node.nodeValue = text.v;
      }
      return;
    }
    if (type === 'mv') { const [x, y] = payload as number[]; setCursor({ x, y, click: false }); return; }
    if (type === 'clk') { const [x, y] = payload as number[]; setCursor({ x, y, click: true }); window.setTimeout(() => setCursor((c) => (c ? { ...c, click: false } : c)), 250); return; }
    if (type === 'scr') {
      const [id, left, top] = payload as number[];
      if (id === 0) doc.defaultView?.scrollTo(left, top);
      else { const node = nodes.current.get(id); if (node instanceof Element) { node.scrollLeft = left; node.scrollTop = top; } }
      return;
    }
    if (type === 'vp') { const [w, h] = payload as number[]; setViewport({ w, h }); return; }
    if (type === 'in') {
      const node = nodes.current.get(Number(p.id));
      if (node instanceof HTMLInputElement || node instanceof HTMLTextAreaElement || node instanceof HTMLSelectElement) {
        if (node instanceof HTMLInputElement && (node.type === 'checkbox' || node.type === 'radio')) node.checked = Boolean(p.c);
        else node.value = String(p.v ?? '');
      }
    }
  }, [build, viewport.h, viewport.w]);

  /** Applies every entry up to `time`, rebuilding from the last snapshot when seeking backwards. */
  const seek = useCallback((time: number) => {
    if (!entries) return;
    let from = applied.current;
    if (time < (entries[from - 1]?.[1] ?? 0)) {
      let snapshot = 0;
      for (let i = 0; i < entries.length && entries[i][1] <= time; i++) if (entries[i][0] === 'snap') snapshot = i;
      from = snapshot;
    }
    for (let i = from; i < entries.length && entries[i][1] <= time; i++) { apply(entries[i]); from = i + 1; }
    applied.current = from;
    setPosition(time);
  }, [entries, apply]);

  useEffect(() => {
    if (!entries || entries.length === 0) return;
    applied.current = 0;
    seek(0);
  }, [entries, seek]);

  useEffect(() => {
    if (!playing) { lastTick.current = null; return; }
    let raf = 0;
    const tick = (now: number) => {
      const elapsed = lastTick.current === null ? 0 : now - lastTick.current;
      lastTick.current = now;
      const next = Math.min(duration, position + elapsed * speed);
      seek(next);
      if (next >= duration) { setPlaying(false); return; }
      raf = window.requestAnimationFrame(tick);
    };
    raf = window.requestAnimationFrame(tick);
    return () => window.cancelAnimationFrame(raf);
  }, [playing, speed, duration, position, seek]);

  const pageMarks = useMemo(() => (entries ?? []).filter((e) => e[0] === 'snap').map((e) => e[1]), [entries]);
  const clickMarks = useMemo(() => (entries ?? []).filter((e) => e[0] === 'clk').map((e) => e[1]), [entries]);
  const format = (ms: number) => { const s = Math.floor(ms / 1000); return `${Math.floor(s / 60)}:${(s % 60).toString().padStart(2, '0')}`; };
  const scale = Math.min(1, 900 / Math.max(320, viewport.w));

  return (
    <div className={cn('space-y-3', className)}>
      <div className="relative mx-auto overflow-hidden rounded-lg border border-[var(--color-border)] bg-white" style={{ width: viewport.w * scale, height: viewport.h * scale, maxWidth: '100%' }}>
        <iframe ref={frame} title="replay" sandbox="allow-same-origin" className="origin-top-left border-0" style={{ width: viewport.w, height: viewport.h, transform: `scale(${scale})` }} />
        {cursor && (
          <div className="pointer-events-none absolute" style={{ left: cursor.x * scale - 6, top: cursor.y * scale - 6 }}>
            <div className={cn('h-3 w-3 rounded-full border-2 border-white bg-[var(--color-accent)] shadow transition-transform', cursor.click && 'scale-150 bg-[var(--color-danger)]')} />
          </div>
        )}
        {!ready && <div className="absolute inset-0 flex items-center justify-center bg-[var(--color-bg-subtle)] text-xs text-[var(--color-fg-subtle)]">{entries === null ? t('web.analytics.replays.decoding') : t('web.analytics.replays.no_snapshot')}</div>}
      </div>
      <div className="flex items-center gap-2">
        <Button variant="outline" size="icon-sm" onClick={() => seek(0)} aria-label={t('web.analytics.replays.restart')}><SkipBack /></Button>
        <Button variant="outline" size="icon-sm" onClick={() => setPlaying((p) => !p)} aria-label={playing ? t('web.analytics.replays.pause') : t('web.analytics.replays.play')} disabled={!entries || entries.length === 0}>{playing ? <Pause /> : <Play />}</Button>
        <Button variant="outline" size="icon-sm" onClick={() => seek(duration)} aria-label={t('web.analytics.replays.end')}><SkipForward /></Button>
        <span className="w-24 font-mono text-xs tabular-nums text-[var(--color-fg-muted)]">{format(position)} / {format(duration)}</span>
        <div className="relative flex-1">
          <input type="range" min={0} max={Math.max(1, duration)} value={position} onChange={(event) => { setPlaying(false); seek(Number(event.target.value)); }} className="w-full accent-[var(--color-accent)]" aria-label={t('web.analytics.replays.timeline')} />
          <div className="pointer-events-none absolute inset-x-0 top-full flex h-1.5">
            {pageMarks.map((at, index) => <span key={`p${index}`} className="absolute h-1.5 w-0.5 bg-[var(--color-fg-muted)]" style={{ left: `${(at / Math.max(1, duration)) * 100}%` }} />)}
            {clickMarks.map((at, index) => <span key={`c${index}`} className="absolute h-1.5 w-0.5 bg-[var(--color-accent)]" style={{ left: `${(at / Math.max(1, duration)) * 100}%` }} />)}
          </div>
        </div>
        <div className="flex items-center gap-0.5">
          {SPEEDS.map((option) => (
            <button key={option} type="button" onClick={() => setSpeed(option)} aria-pressed={speed === option} className={cn('h-7 rounded-md px-2 text-xs font-medium', speed === option ? 'bg-[var(--color-ink)] text-[var(--color-ink-foreground)]' : 'text-[var(--color-fg-muted)] hover:text-[var(--color-fg)]')}>{option}×</button>
          ))}
        </div>
      </div>
    </div>
  );
}
