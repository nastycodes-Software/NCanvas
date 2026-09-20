import { useSyncExternalStore } from 'react';

const KEY = 'ncanvas-shortcodes';
const listeners = new Set<() => void>();
let on = (() => { try { return window.localStorage.getItem(KEY) === '1'; } catch { return false; } })();

/** Whether previews run shortcodes or show their names. One choice for the builder and every preview, remembered. */
export const runsShortcodes = () => on;

export function toggleShortcodes(): void {
  on = !on;
  try { window.localStorage.setItem(KEY, on ? '1' : '0'); } catch { /* private mode */ }
  listeners.forEach((listener) => listener());
}

export function useShortcodes(): boolean {
  return useSyncExternalStore((listener) => { listeners.add(listener); return () => { listeners.delete(listener); }; }, runsShortcodes);
}

/** A REST path that renders something, with the choice. */
export const withShortcodes = (path: string) => (on ? `${path}${path.includes('?') ? '&' : '?'}shortcodes=1` : path);
