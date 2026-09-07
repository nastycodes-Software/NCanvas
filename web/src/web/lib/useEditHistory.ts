import { useCallback, useEffect, useMemo, useRef, useState } from 'react';

/** Edits closer together than this, on the same value, are one undo step. */
export const EDIT_HISTORY_BURST_MS = 800;

export interface EditHistory<T> {
  /**
   * Remember the state an edit is about to replace. `burstKey` names the value
   * being edited; consecutive edits with the same key within a short pause
   * fold into one step, so undoing a typed label takes back the label.
   */
  record: (previous: T, burstKey?: string) => void;
  /** Restore the previous state; `current` is what redo will bring back. */
  undo: (current: T) => void;
  redo: (current: T) => void;
  /** Forget everything — after a reload from the server. */
  reset: () => void;
  canUndo: boolean;
  canRedo: boolean;
}

/**
 * Undo and redo over whole snapshots.
 *
 * The Builder has its own history over document operations; the Studios edit
 * plain models — a form schema, a theme definition — where a snapshot per step
 * is the simplest correct history. The surface hands in the state to restore
 * through `apply`, and both directions run through it, so restoring marks the
 * artifact dirty exactly like an edit does.
 */
export function useEditHistory<T>(apply: (snapshot: T) => void, limit = 100): EditHistory<T> {
  const undoStack = useRef<T[]>([]);
  const redoStack = useRef<T[]>([]);
  const burst = useRef<{ key: string; at: number } | null>(null);
  const [depth, setDepth] = useState({ undo: 0, redo: 0 });
  const applyRef = useRef(apply);
  useEffect(() => { applyRef.current = apply; }, [apply]);

  const sync = useCallback(() => setDepth({ undo: undoStack.current.length, redo: redoStack.current.length }), []);

  const record = useCallback((previous: T, burstKey?: string) => {
    const now = Date.now();
    const continues = !!burstKey && burst.current?.key === burstKey && now - burst.current.at < EDIT_HISTORY_BURST_MS;
    burst.current = burstKey ? { key: burstKey, at: now } : null;
    if (continues) return;
    undoStack.current.push(previous);
    if (undoStack.current.length > limit) undoStack.current.shift();
    redoStack.current = [];
    sync();
  }, [limit, sync]);

  const undo = useCallback((current: T) => {
    const previous = undoStack.current.pop();
    if (previous === undefined) return;
    redoStack.current.push(current);
    burst.current = null;
    applyRef.current(previous);
    sync();
  }, [sync]);

  const redo = useCallback((current: T) => {
    const next = redoStack.current.pop();
    if (next === undefined) return;
    undoStack.current.push(current);
    burst.current = null;
    applyRef.current(next);
    sync();
  }, [sync]);

  const reset = useCallback(() => {
    undoStack.current = [];
    redoStack.current = [];
    burst.current = null;
    sync();
  }, [sync]);

  // The callbacks are stable; the object changes only when the depth does, so
  // a surface may depend on it without re-running its effects every render.
  return useMemo(
    () => ({ record, undo, redo, reset, canUndo: depth.undo > 0, canRedo: depth.redo > 0 }),
    [record, undo, redo, reset, depth.undo, depth.redo],
  );
}

/** Whether a keydown is the undo or redo chord, so every surface answers the same keys. */
export function historyChord(event: KeyboardEvent): 'undo' | 'redo' | null {
  if (!(event.ctrlKey || event.metaKey)) return null;
  const key = event.key.toLowerCase();
  if (key === 'z') return event.shiftKey ? 'redo' : 'undo';
  if (key === 'y') return 'redo';
  return null;
}

/** Keys typed into a field belong to the field, not to the surface. */
export function isTypingTarget(target: EventTarget | null): boolean {
  const element = target as HTMLElement | null;
  if (!element || !element.tagName) return false;
  return ['INPUT', 'TEXTAREA', 'SELECT'].includes(element.tagName) || element.isContentEditable;
}
