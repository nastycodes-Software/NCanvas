/**
 * How wide a resizable pane is, and whether it is shown.
 *
 * Kept per browser and pane. A width is always read back within its limits,
 * so a value stored under older limits, or written by hand, cannot break the
 * layout. No React and no `@/` imports: `web/tests` loads this file directly.
 */

export interface PaneLimits {
  /** The width a double click on the divider goes back to. */
  initial: number;
  min: number;
  max: number;
  /** Dragged well below its least width, the pane folds away. */
  folds?: boolean;
}

export interface PaneState { width: number; open: boolean }

export function clampWidth(width: number, { min, max }: PaneLimits): number {
  return Math.round(Math.min(max, Math.max(min, width)));
}

/** The pane at a dragged width: it stops at its least width, and folds at half of it. */
export function draggedPane(width: number, limits: PaneLimits): PaneState {
  return { width: clampWidth(width, limits), open: !limits.folds || width > limits.min / 2 };
}

export function storedPane(stored: string | null, limits: PaneLimits, open = true): PaneState {
  try {
    const value = JSON.parse(stored ?? 'null') as Partial<PaneState> | null;
    if (value && typeof value.width === 'number' && Number.isFinite(value.width)) {
      return { width: clampWidth(value.width, limits), open: typeof value.open === 'boolean' && limits.folds ? value.open : open };
    }
  } catch { /* not ours to repair: the defaults apply */ }

  return { width: limits.initial, open };
}
