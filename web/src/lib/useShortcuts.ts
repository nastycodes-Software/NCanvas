/**
 * Keyboard shortcuts for every screen: one hook, one registry.
 *
 * `useShortcuts({ 'n': …, 'g i': …, 'mod+enter': … }, { scope })` binds
 * single keys, chords with modifiers and two-step sequences (`g i` — press
 * `g`, then `i` within a second). Presses inside text fields, textareas,
 * selects and contenteditable areas are ignored unless a binding asks for
 * them (chords with Ctrl/⌘ do by default, so `mod+s` still saves from inside
 * a field). A `page` binding is silent while a dialog or drawer is open; a
 * `dialog` binding only answers inside one; `global` always answers.
 *
 * Every binding with a description is listed in a module-level registry so
 * `<ShortcutHelp>` (components/ShortcutHelp.tsx), opened with `?`, shows
 * exactly the shortcuts the current screen offers. Born in the Office module
 * (which re-exports it from its `lib/useShortcuts`); the Web settings use it
 * too.
 *
 * The matching logic is pure and exported for `web/tests/officeShortcuts.test.mjs`;
 * this file imports nothing but React.
 */
import { useEffect, useMemo, useRef } from 'react';

/* ── Parsing ─────────────────────────────────────────────────── */

export interface ShortcutStep {
  /** Normalised `KeyboardEvent.key`: lower-case letters, named keys (`escape`, `arrowdown`, ` `). */
  key: string;
  ctrl: boolean;
  meta: boolean;
  alt: boolean;
  shift: boolean;
  /** Ctrl on Windows/Linux, ⌘ on macOS. */
  mod: boolean;
}

const KEY_ALIASES: Record<string, string> = {
  esc: 'escape',
  return: 'enter',
  del: 'delete',
  up: 'arrowup',
  down: 'arrowdown',
  left: 'arrowleft',
  right: 'arrowright',
  space: ' ',
  spacebar: ' ',
  plus: '+',
  slash: '/',
  question: '?',
};

/** A key as `KeyboardEvent.key` reports it, normalised for comparison. */
export function normalizeKey(key: string): string {
  if (key === ' ') return ' ';
  const lower = key.toLowerCase();
  return KEY_ALIASES[lower] ?? lower;
}

/**
 * `'mod+k'`, `'shift+n'`, `'g i'`, `'?'`, `'escape'` → the steps to press.
 * Steps are separated by spaces, modifiers joined with `+`.
 */
export function parseShortcut(combo: string): ShortcutStep[] {
  return combo.trim().split(/\s+/).filter(Boolean).map((step) => {
    const parts = step === '+' ? ['+'] : step.split('+').filter((part, index, all) => part !== '' || index === all.length - 1);
    const result: ShortcutStep = { key: '', ctrl: false, meta: false, alt: false, shift: false, mod: false };
    parts.forEach((raw, index) => {
      const part = raw === '' ? '+' : raw.toLowerCase();
      const isLast = index === parts.length - 1;
      if (!isLast && (part === 'ctrl' || part === 'control')) result.ctrl = true;
      else if (!isLast && (part === 'meta' || part === 'cmd' || part === 'command')) result.meta = true;
      else if (!isLast && (part === 'alt' || part === 'option')) result.alt = true;
      else if (!isLast && part === 'shift') result.shift = true;
      else if (!isLast && part === 'mod') result.mod = true;
      else result.key = normalizeKey(part);
    });
    return result;
  });
}

/** The part of a `KeyboardEvent` the matcher reads — a plain object in tests. */
export interface KeyPress {
  key: string;
  ctrlKey: boolean;
  metaKey: boolean;
  altKey: boolean;
  shiftKey: boolean;
}

const isLetter = (key: string) => /^[a-z]$/.test(key);

/** Whether one key press is the given step. */
export function stepMatches(step: ShortcutStep, press: KeyPress, isMac = false): boolean {
  const key = normalizeKey(press.key);
  if (key !== step.key) return false;
  const wantCtrl = step.ctrl || (step.mod && !isMac);
  const wantMeta = step.meta || (step.mod && isMac);
  // AltGr arrives as Ctrl+Alt on Windows; a symbol typed with it (`@` on a
  // German keyboard) is still just that symbol.
  const altGr = press.ctrlKey && press.altKey && !wantCtrl && !step.alt && !isLetter(key);
  if (!altGr) {
    if (press.ctrlKey !== wantCtrl) return false;
    if (press.altKey !== step.alt) return false;
  }
  if (press.metaKey !== wantMeta) return false;
  // Shift is part of a letter chord (`shift+n` ≠ `n`); for a symbol it is
  // whatever the keyboard layout needs to type it (`?` is Shift+ß in German).
  if (isLetter(key) || step.shift) return press.shiftKey === step.shift;
  return true;
}

export interface ShortcutBinding<T> {
  steps: ShortcutStep[];
  value: T;
}

/**
 * Feeds one key press into a sequence. Returns the binding that is now
 * complete (and an empty buffer), or the buffer to keep when the presses so
 * far start a longer sequence. A press that continues nothing starts over,
 * so `x g i` still ends in `g i`.
 */
export function advanceSequence<T>(bindings: ShortcutBinding<T>[], buffer: KeyPress[], press: KeyPress, isMac = false): { buffer: KeyPress[]; match: T | null } {
  const candidate = [...buffer, press];
  const matchesPrefix = (binding: ShortcutBinding<T>, length: number) =>
    candidate.slice(0, length).every((p, index) => stepMatches(binding.steps[index], p, isMac));

  const exact = bindings.find((binding) => binding.steps.length === candidate.length && matchesPrefix(binding, candidate.length));
  if (exact) return { buffer: [], match: exact.value };
  if (bindings.some((binding) => binding.steps.length > candidate.length && matchesPrefix(binding, candidate.length))) {
    return { buffer: candidate, match: null };
  }
  if (buffer.length > 0) return advanceSequence(bindings, [], press, isMac);
  return { buffer: [], match: null };
}

/** How long the next step of a sequence may take. */
export const SEQUENCE_TIMEOUT_MS = 1000;

/* ── Where a key press happened ──────────────────────────────── */

const NON_TEXT_INPUTS = new Set(['checkbox', 'radio', 'button', 'submit', 'reset', 'range', 'color', 'file', 'image']);

interface ElementLike {
  tagName?: string;
  type?: string;
  isContentEditable?: boolean;
  getAttribute?: (name: string) => string | null;
  closest?: (selector: string) => unknown;
}

/** Whether a key press belongs to a text field rather than to the page. */
export function isEditableTarget(target: unknown): boolean {
  const el = target as ElementLike | null;
  if (!el || typeof el.tagName !== 'string') return false;
  const tag = el.tagName.toUpperCase();
  if (tag === 'TEXTAREA' || tag === 'SELECT') return true;
  if (tag === 'INPUT') return !NON_TEXT_INPUTS.has(String(el.type || 'text').toLowerCase());
  if (el.isContentEditable) return true;
  const role = el.getAttribute?.('role');
  return role === 'textbox' || role === 'combobox' || role === 'searchbox' || role === 'spinbutton';
}

/** Whether a key press happened inside an open menu or list that handles its own keys. */
export function isInsideKeyboardWidget(target: unknown): boolean {
  const el = target as ElementLike | null;
  return !!el?.closest?.('[role="menu"],[role="menubar"],[role="listbox"],[role="grid"],[role="tree"]');
}

export type ShortcutScope = 'page' | 'dialog' | 'global';

/**
 * Whether a binding of `scope` answers: `page` only while no dialog is
 * open, `dialog` only for presses inside one, `global` always.
 */
export function scopeAllows(scope: ShortcutScope, context: { dialogOpen: boolean; insideDialog: boolean }): boolean {
  if (scope === 'global') return true;
  if (scope === 'dialog') return context.insideDialog;
  return !context.dialogOpen;
}

/* ── Display ─────────────────────────────────────────────────── */

/**
 * The keys to show for a shortcut, one array per step: `'mod+k'` →
 * `[['ctrl', 'k']]` (or `[['meta', 'k']]` on a Mac), `'g i'` → `[['g'], ['i']]`.
 * Named tokens (`ctrl`, `meta`, `alt`, `shift`, `escape`, `enter`, `arrowup`,
 * `space` …) are translated by the help overlay; single characters are
 * printed as they are.
 */
export function shortcutTokens(combo: string, isMac = false): string[][] {
  return parseShortcut(combo).map((step) => {
    const tokens: string[] = [];
    if (step.ctrl || (step.mod && !isMac)) tokens.push('ctrl');
    if (step.meta || (step.mod && isMac)) tokens.push('meta');
    if (step.alt) tokens.push('alt');
    if (step.shift) tokens.push('shift');
    tokens.push(step.key === ' ' ? 'space' : step.key);
    return tokens;
  });
}

/* ── Registry (what `?` lists) ───────────────────────────────── */

export interface RegisteredShortcut {
  combo: string;
  description: string;
  /** A heading in the help overlay (translated by the caller). */
  group?: string;
  scope: ShortcutScope;
}

let nextRegistration = 1;
const registrations = new Map<number, RegisteredShortcut[]>();
const listeners = new Set<() => void>();
let snapshot: RegisteredShortcut[] = [];

function publish(): void {
  const seen = new Set<string>();
  const all: RegisteredShortcut[] = [];
  for (const entries of registrations.values()) {
    for (const entry of entries) {
      const id = `${entry.combo}\u0000${entry.description}`;
      if (seen.has(id)) continue;
      seen.add(id);
      all.push(entry);
    }
  }
  snapshot = all;
  for (const listener of listeners) listener();
}

/** Lists shortcuts for the help overlay; returns the function that removes them again. */
export function registerShortcuts(entries: RegisteredShortcut[]): () => void {
  const id = nextRegistration++;
  registrations.set(id, entries);
  publish();
  return () => {
    registrations.delete(id);
    publish();
  };
}

/** Every shortcut currently offered, first registration first (stable between changes). */
export function registeredShortcuts(): RegisteredShortcut[] {
  return snapshot;
}

export function subscribeShortcuts(listener: () => void): () => void {
  listeners.add(listener);
  return () => {
    listeners.delete(listener);
  };
}

/* ── The hook ────────────────────────────────────────────────── */

export type ShortcutHandler = (event: KeyboardEvent) => void;

export interface ShortcutDefinition {
  handler: ShortcutHandler;
  /** Translated text for the `?` overlay; bindings without one are not listed. */
  description?: string;
  /** Translated heading the overlay groups this binding under. */
  group?: string;
  /** Also fire while a text field has focus (default: only chords with Ctrl/⌘/mod). */
  allowInInputs?: boolean;
  /** Call `preventDefault()` on a match (default true). */
  preventDefault?: boolean;
}

export type ShortcutMap = Record<string, ShortcutHandler | ShortcutDefinition>;

export interface UseShortcutsOptions {
  /** Switch every binding of this call off, e.g. while a form is dirty (default true). */
  enabled?: boolean;
  /** `page` (default), `dialog` or `global` — see `scopeAllows`. */
  scope?: ShortcutScope;
}

function detectMac(): boolean {
  if (typeof navigator === 'undefined') return false;
  const platform = (navigator as Navigator & { userAgentData?: { platform?: string } }).userAgentData?.platform ?? navigator.platform ?? '';
  return /mac|iphone|ipad/i.test(platform);
}

/** Whether the shortcut labels should show ⌘ instead of Ctrl. */
export const IS_MAC = detectMac();

function definitionOf(entry: ShortcutHandler | ShortcutDefinition): ShortcutDefinition {
  return typeof entry === 'function' ? { handler: entry } : entry;
}

/**
 * Binds the shortcuts of `map` while the component is mounted (and
 * `enabled`). Handlers may change on every render; the listener always
 * calls the latest ones.
 */
export function useShortcuts(map: ShortcutMap, options: UseShortcutsOptions = {}): void {
  const { enabled = true, scope = 'page' } = options;
  const mapRef = useRef(map);
  mapRef.current = map;

  const combos = Object.keys(map).join('\u0001');
  const bindings = useMemo<ShortcutBinding<string>[]>(
    () => (combos ? combos.split('\u0001') : []).map((combo) => ({ steps: parseShortcut(combo), value: combo })),
    [combos],
  );

  // What the help overlay lists — re-registered only when the words change.
  const listing = Object.entries(map)
    .map(([combo, entry]): RegisteredShortcut | null => {
      const definition = definitionOf(entry);
      return definition.description ? { combo, description: definition.description, group: definition.group, scope } : null;
    })
    .filter((entry): entry is RegisteredShortcut => entry !== null);
  const listingKey = JSON.stringify(listing);

  useEffect(() => {
    if (!enabled || listing.length === 0) return undefined;
    return registerShortcuts(listing);
    // `listing` is rebuilt every render; its serialisation is the dependency.
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [enabled, listingKey]);

  useEffect(() => {
    if (!enabled || bindings.length === 0 || typeof window === 'undefined') return undefined;
    let buffer: KeyPress[] = [];
    let lastPress = 0;

    const onKeyDown = (event: KeyboardEvent) => {
      if (event.defaultPrevented || event.isComposing || event.key === 'Dead' || event.key === 'Unidentified') return;
      if (['Shift', 'Control', 'Alt', 'Meta', 'AltGraph', 'CapsLock'].includes(event.key)) return;
      const target = event.target;
      const doc = typeof document !== 'undefined' ? document : null;
      const dialogOpen = !!doc?.querySelector('[role="dialog"][data-state="open"],[role="alertdialog"][data-state="open"]');
      const insideDialog = !!(target as ElementLike | null)?.closest?.('[role="dialog"],[role="alertdialog"]');
      if (!scopeAllows(scope, { dialogOpen, insideDialog })) return;
      if (isInsideKeyboardWidget(target)) return;

      const now = Date.now();
      if (now - lastPress > SEQUENCE_TIMEOUT_MS) buffer = [];
      lastPress = now;

      const editable = isEditableTarget(target);
      // Typing in a field never builds up a sequence — unless a binding asks for fields.
      if (editable && !event.ctrlKey && !event.metaKey
        && !Object.values(mapRef.current).some((entry) => typeof entry !== 'function' && entry.allowInInputs)) {
        buffer = [];
        return;
      }
      const result = advanceSequence(bindings, buffer, event, IS_MAC);
      buffer = result.buffer;
      if (result.match === null) return;

      const entry = mapRef.current[result.match];
      if (!entry) return;
      const definition = definitionOf(entry);
      const first = parseShortcut(result.match)[0];
      const chord = !!first && (first.ctrl || first.meta || first.mod);
      if (editable && !(definition.allowInInputs ?? chord)) return;
      if (definition.preventDefault !== false) event.preventDefault();
      definition.handler(event);
    };

    window.addEventListener('keydown', onKeyDown);
    return () => window.removeEventListener('keydown', onKeyDown);
  }, [enabled, bindings, scope]);
}
