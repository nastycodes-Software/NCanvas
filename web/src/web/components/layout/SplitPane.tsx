/**
 * Two areas side by side with a divider the person can move.
 *
 * The divider is the 1px line between them, so columns stay flush; only its
 * grip is wider. It answers to the pointer, to the arrow keys (Shift for
 * larger steps, Home and End for the limits), and a double click returns to
 * the width the surface was designed with. The width is remembered.
 */
import { useCallback, useEffect, useRef, useState, type KeyboardEvent, type PointerEvent, type ReactNode, type RefObject } from 'react';
import { useTranslation } from '@/i18n/I18nProvider';
import { cn } from '@/lib/utils';
import { clampWidth, draggedPane, storedPane, type PaneLimits, type PaneState } from '../../lib/paneSize';

const STEP = 16;

export interface Pane extends PaneState {
  limits: PaneLimits;
  set: (state: Partial<PaneState>) => void;
}

/** `open` is how the pane starts for someone who has not decided yet. */
export function usePane(name: string, limits: PaneLimits, open = true): Pane {
  const key = `ncanvas.web.pane.${name}`;
  const [state, setState] = useState<PaneState>(() => {
    try { return storedPane(window.localStorage.getItem(key), limits, open); } catch { return { width: limits.initial, open }; }
  });
  const touched = useRef(false);
  const set = useCallback((next: Partial<PaneState>) => { touched.current = true; setState((now) => ({ ...now, ...next })); }, []);
  useEffect(() => {
    if (!touched.current) return;
    try { window.localStorage.setItem(key, JSON.stringify(state)); } catch { /* private mode: the width lasts as long as the page */ }
  }, [key, state]);

  return { ...state, limits, set };
}

/** The line between a pane and its neighbour. `side` is where the pane sits. */
export function SplitHandle({ pane, target, side, label, onDragging }: { pane: Pane; target: RefObject<HTMLElement | null>; side: 'left' | 'right'; label: string; onDragging?: (dragging: boolean) => void }) {
  const { t } = useTranslation();
  const [from, setFrom] = useState<{ x: number; width: number } | null>(null);
  const toward = side === 'left' ? 1 : -1;
  const { limits, set } = pane;
  // What is on screen: a narrow window may hold the pane below its chosen width.
  const shown = () => target.current?.offsetWidth ?? pane.width;
  const start = (event: PointerEvent<HTMLDivElement>) => {
    if (event.button !== 0) return;
    event.preventDefault();
    event.currentTarget.focus({ preventScroll: true });
    event.currentTarget.setPointerCapture(event.pointerId);
    setFrom({ x: event.clientX, width: shown() });
    onDragging?.(true);
  };
  const end = () => { setFrom(null); onDragging?.(false); };
  const move = (event: PointerEvent<HTMLDivElement>) => {
    if (from === null) return;
    const next = draggedPane(from.width + (event.clientX - from.x) * toward, limits);
    // Folded away, a pane remembers the width it had: that is how it comes back.
    set(next.open ? next : { open: false, width: from.width });
  };
  const onKeyDown = (event: KeyboardEvent) => {
    const step = (event.shiftKey ? 4 : 1) * STEP * toward;
    const width = event.key === 'ArrowRight' ? shown() + step
      : event.key === 'ArrowLeft' ? shown() - step
        : event.key === 'Home' ? limits.min
          : event.key === 'End' ? limits.max
            : null;
    if (width === null) return;
    event.preventDefault();
    set({ width: clampWidth(width, limits) });
  };

  return (
    <div
      role="separator"
      aria-orientation="vertical"
      aria-label={t('web.layout.resize', { name: label })}
      aria-valuenow={pane.width}
      aria-valuemin={limits.min}
      aria-valuemax={limits.max}
      tabIndex={0}
      title={t('web.layout.resize_hint')}
      onPointerDown={start}
      onPointerMove={move}
      onPointerUp={end}
      onPointerCancel={end}
      onLostPointerCapture={end}
      onDoubleClick={() => set({ width: limits.initial, open: true })}
      onKeyDown={onKeyDown}
      className={cn(
        'relative z-20 w-px shrink-0 cursor-col-resize touch-none select-none bg-[var(--color-border)] focus-visible:outline-none focus-visible:ring-0',
        'before:absolute before:inset-y-0 before:-left-1 before:w-[9px]',
        'after:pointer-events-none after:absolute after:inset-y-0 after:-left-px after:w-[3px] after:bg-[var(--color-accent)] after:opacity-0 after:transition-opacity after:duration-150 hover:after:opacity-100 focus-visible:after:opacity-100',
        from !== null && 'after:opacity-100',
      )}
    >
      {/* While dragging, frames beside the line must not swallow the pointer or change its shape. */}
      {from !== null && <span className="fixed inset-0 z-50 cursor-col-resize" />}
    </div>
  );
}

/** A side column of a working surface, with its divider on the inner edge. */
export function SidePane({ pane, side, label, className, children }: { pane: Pane; side: 'left' | 'right'; label: string; className?: string; children: ReactNode }) {
  const ref = useRef<HTMLElement>(null);
  const [dragging, setDragging] = useState(false);
  // Folded in the middle of a drag, the divider stays until the pointer lets go: it can still pull the pane out again.
  const handle = (pane.open || dragging) && <SplitHandle pane={pane} target={ref} side={side} label={label} onDragging={setDragging} />;

  return (
    <>
      {side === 'right' && handle}
      {pane.open && <aside ref={ref} aria-label={label} className={cn('flex min-h-0 shrink-0 flex-col bg-[var(--color-bg)]', className)} style={{ width: pane.width }}>{children}</aside>}
      {side === 'left' && handle}
    </>
  );
}
