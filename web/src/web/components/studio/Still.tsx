/**
 * A picture of the owner's own website: rendered by the production renderer
 * at a real viewport width and scaled to its box. No scripts, no pointer.
 *
 * Stills are asked for when they come into view, three at a time, and kept
 * for the session, so going back and forth between stages costs nothing.
 */
import { useEffect, useRef, useState } from 'react';
import { cn } from '@/lib/utils';
import { studioApi } from '../../lib/studio/api';
import { briefForServer, type StudioBrief } from '../../lib/studio/brief';

const cache = new Map<string, Promise<string>>();
const waiting: (() => void)[] = [];
let running = 0;

async function turn<T>(work: () => Promise<T>): Promise<T> {
  if (running >= 3) await new Promise<void>((resolve) => { waiting.push(resolve); });
  running++;
  try {
    return await work();
  } finally {
    running--;
    waiting.shift()?.();
  }
}

function still(brief: StudioBrief, page: string, section?: string): Promise<string> {
  const key = JSON.stringify([page, section ?? null, briefForServer(brief)]);
  const known = cache.get(key);
  if (known) return known;
  const html = turn(() => studioApi.preview({ brief, page, section, still: true }));
  cache.set(key, html);
  html.catch(() => cache.delete(key));
  if (cache.size > 80) cache.delete(cache.keys().next().value as string);

  return html;
}

export function Still({ brief, page = 'home', section, viewport = 1280, className }: {
  brief: StudioBrief;
  page?: string;
  section?: string;
  viewport?: number;
  /** Gives the box its size. */
  className?: string;
}) {
  const box = useRef<HTMLDivElement>(null);
  const [size, setSize] = useState({ width: 0, height: 0 });
  const [seen, setSeen] = useState(false);
  const [html, setHtml] = useState<string | null>(null);
  const [shown, setShown] = useState(false);
  const key = JSON.stringify(briefForServer(brief));

  useEffect(() => {
    const element = box.current;
    if (!element) return;
    const resize = new ResizeObserver(([entry]) => setSize({ width: entry.contentRect.width, height: entry.contentRect.height }));
    const view = new IntersectionObserver(([entry]) => { if (entry.isIntersecting) { setSeen(true); view.disconnect(); } }, { rootMargin: '300px' });
    resize.observe(element);
    view.observe(element);

    return () => { resize.disconnect(); view.disconnect(); };
  }, []);

  useEffect(() => {
    if (!seen) return;
    let cancelled = false;
    // Typing changes the brief with every letter; the picture follows the pause.
    const timer = window.setTimeout(() => {
      still(brief, page, section).then((next) => { if (!cancelled) setHtml(next); }).catch(() => { /* the empty box stays */ });
    }, html === null ? 0 : 450);

    return () => { cancelled = true; window.clearTimeout(timer); };
    // `key` stands for the brief.
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [seen, key, page, section]);

  const scale = size.width / viewport;

  return (
    <div ref={box} className={cn('relative overflow-hidden bg-[var(--color-bg-muted)]', className)} aria-hidden>
      {html !== null && scale > 0 && (
        <iframe
          title=""
          tabIndex={-1}
          sandbox=""
          srcDoc={html}
          onLoad={() => setShown(true)}
          className={cn('pointer-events-none absolute left-0 top-0 origin-top-left border-0 transition-opacity duration-500', shown ? 'opacity-100' : 'opacity-0')}
          style={{ width: viewport, height: size.height / scale, transform: `scale(${scale})` }}
        />
      )}
    </div>
  );
}
