/**
 * The page being made, live and editable.
 *
 * Two frames take turns: a change is drawn in the hidden one and swapped in
 * once it is ready, so the page never flashes, and it keeps its place. Words
 * typed on the page itself are there already and draw nothing again.
 */
import { useEffect, useLayoutEffect, useRef, useState } from 'react';
import { Loader2 } from 'lucide-react';
import { useTranslation } from '@/i18n/I18nProvider';
import { errorMessage } from '@/i18n/errors';
import { cn } from '@/lib/utils';
import { studioApi } from '../../lib/studio/api';
import { canvasDocument, canvasMessage, type CanvasMessage } from '../../lib/studio/canvas';
import { navigationPath } from '../../lib/studio/navigation';
import type { StudioBrief } from '../../lib/studio/brief';
import { GROUND, SHEET } from '../layout/Chrome';

export const DEVICE_WIDTH = { desktop: 1360, tablet: 834, mobile: 390 } as const;
const DEVICE_HEIGHT = { desktop: 0, tablet: 1112, mobile: 844 } as const;
export type Device = keyof typeof DEVICE_WIDTH;

export function Canvas({ brief, revision, page, locale, appearance, device, editing, selected, onMessage, onNavigate }: {
  brief: StudioBrief;
  /** Moves when the page has to be drawn again. */
  revision: number;
  page: string;
  locale: string;
  appearance: 'light' | 'dark';
  device: Device;
  editing: boolean;
  /** The chosen section (`page/section`). */
  selected: string | null;
  onMessage: (message: CanvasMessage) => void;
  onNavigate: (path: string) => void;
}) {
  const { t } = useTranslation();
  const box = useRef<HTMLDivElement>(null);
  const frames = [useRef<HTMLIFrameElement>(null), useRef<HTMLIFrameElement>(null)];
  const [size, setSize] = useState({ width: 0, height: 0 });
  const [docs, setDocs] = useState<[string, string]>(['', '']);
  const [front, setFront] = useState(0);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<unknown>(null);
  const frontRef = useRef(front);
  frontRef.current = front;
  const scroll = useRef({ page, y: 0 });
  const selectedRef = useRef(selected);
  selectedRef.current = selected;
  const handlers = useRef({ onMessage, onNavigate });
  handlers.current = { onMessage, onNavigate };

  useLayoutEffect(() => {
    const element = box.current;
    if (!element) return;
    const observer = new ResizeObserver(([entry]) => setSize({ width: entry.contentRect.width, height: entry.contentRect.height }));
    observer.observe(element);

    return () => observer.disconnect();
  }, []);

  useEffect(() => {
    const abort = new AbortController();
    const timer = window.setTimeout(() => {
      setLoading(true);
      studioApi.preview({ brief, page, locale, appearance, editable: editing }, abort.signal)
        .then((html) => {
          if (scroll.current.page !== page) scroll.current = { page, y: 0 };
          const words = editing ? {
            up: t('web.studio.canvas.up'), down: t('web.studio.canvas.down'), remove: t('web.studio.canvas.remove'),
            previous: t('web.studio.canvas.previous'), next: t('web.studio.canvas.next'), picture: t('web.studio.canvas.picture'),
          } : null;
          const back = 1 - frontRef.current;
          const doc = canvasDocument(html, { y: scroll.current.y, selected: selectedRef.current, words });
          setError(null);
          setDocs((current) => {
            if (current[back] === doc) { setFront(back); setLoading(false); }

            return back === 0 ? [doc, current[1]] : [current[0], doc];
          });
        })
        .catch((reason: unknown) => {
          if (abort.signal.aborted) return;
          setError(reason);
          setLoading(false);
        });
    }, 120);

    return () => { abort.abort(); window.clearTimeout(timer); };
    // `revision` stands for the brief: a quiet change must not draw the page again.
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [revision, page, locale, appearance, editing]);

  // Only the frame in front speaks for the page.
  useEffect(() => {
    const onWindowMessage = (event: MessageEvent) => {
      const own = frames[frontRef.current].current?.contentWindow;
      if (!own || event.source !== own) return;
      const path = navigationPath(event.data);
      if (path !== null) { handlers.current.onNavigate(path); return; }
      const message = canvasMessage(event.data);
      if (message === null) return;
      if (message.type === 'scroll') scroll.current.y = message.y;
      else handlers.current.onMessage(message);
    };
    window.addEventListener('message', onWindowMessage);

    return () => window.removeEventListener('message', onWindowMessage);
    // The refs are stable.
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, []);

  const told = useRef<string | null>(null);
  useEffect(() => {
    if (told.current === selected) return;
    told.current = selected;
    frames[frontRef.current].current?.contentWindow?.postMessage({ __studio: { select: selected } }, '*');
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [selected]);

  const width = DEVICE_WIDTH[device];
  const inset = 16;
  const room = { width: Math.max(0, size.width - inset * 2), height: Math.max(0, size.height - inset * 2) };
  const scale = Math.min(1, room.width / width, device === 'desktop' ? 1 : room.height / DEVICE_HEIGHT[device]);
  const height = device === 'desktop' ? room.height / (scale || 1) : DEVICE_HEIGHT[device];

  return (
    <div ref={box} className={cn('relative h-full overflow-hidden', GROUND)}>
      {size.width > 0 && (
        <div
          className={cn('absolute bg-white', SHEET, device !== 'desktop' && 'rounded-[20px]')}
          style={{ width: width * scale, height: height * scale, left: (size.width - width * scale) / 2, top: inset }}
        >
          {frames.map((ref, index) => (
            <iframe
              key={index}
              ref={ref}
              title={index === front ? t('web.studio.canvas.title') : ''}
              srcDoc={docs[index]}
              sandbox="allow-scripts"
              aria-hidden={index !== front}
              tabIndex={index === front ? 0 : -1}
              onLoad={() => { if (index !== frontRef.current && docs[index] !== '') { setFront(index); setLoading(false); } }}
              className={cn('absolute left-0 top-0 origin-top-left border-0', index === front ? 'z-10' : 'pointer-events-none z-0')}
              style={{ width, height, transform: `scale(${scale})` }}
            />
          ))}
        </div>
      )}
      {loading && <Loader2 className="absolute right-6 top-6 z-20 size-4 animate-spin text-[var(--color-accent)]" aria-label={t('common.loading')} />}
      {error !== null && (
        <p role="alert" className="absolute inset-x-0 top-1/3 z-20 mx-auto max-w-md rounded-[var(--radius-lg)] bg-[var(--color-bg)] p-5 text-center text-sm shadow-lg">
          {errorMessage(error, t, { fallback: 'web.studio.canvas.failed' })}
        </p>
      )}
    </div>
  );
}
