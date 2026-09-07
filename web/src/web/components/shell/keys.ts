/**
 * Keyboard shortcuts, written once and read everywhere.
 *
 * A shortcut is a lower-case chord like `mod+k`, `shift+enter`, `alt+arrowup`
 * or a single key (`a`, `?`, `1`). `mod` is ⌘ on a Mac and Ctrl elsewhere, so
 * the same string is matched against a key event and drawn as keycaps in the
 * command palette, the tooltips and the shortcut sheet — none of them can
 * show a different key than the one that works.
 */

export type Shortcut = string;

export const IS_MAC = typeof navigator !== 'undefined' && /Mac|iPhone|iPad/.test(navigator.platform);

interface ChordEvent {
  key: string;
  ctrlKey: boolean;
  metaKey: boolean;
  shiftKey: boolean;
  altKey: boolean;
}

/** Whether a key event is this shortcut. Shift is implied by the key itself for `?`. */
export function matchesShortcut(event: ChordEvent, shortcut: Shortcut): boolean {
  const parts = shortcut.toLowerCase().split('+');
  const key = parts.pop() ?? '';
  const wantsMod = parts.includes('mod');
  const wantsShift = parts.includes('shift');
  const wantsAlt = parts.includes('alt');
  const mod = IS_MAC ? event.metaKey : event.ctrlKey;
  if (mod !== wantsMod || event.altKey !== wantsAlt) return false;
  // A printed symbol already carries its shift: `?` is Shift+ß on a German
  // keyboard and Shift+/ on an English one, so the chord names the symbol.
  const symbol = key.length === 1 && !/[a-z0-9]/.test(key);
  if (!symbol && event.shiftKey !== wantsShift) return false;
  return normalizeKey(event.key) === key;
}

function normalizeKey(key: string): string {
  const lower = key.toLowerCase();
  if (lower === 'del') return 'delete';
  if (lower === 'esc') return 'escape';
  if (lower === ' ') return 'space';
  return lower;
}

/** The words a keycap needs in the reader's language. */
export interface KeyLabels {
  ctrl: string;
  click: string;
  dblclick: string;
}

/** The keycaps a shortcut is drawn with, in the order they are pressed. `click` stands for the pointer. */
export function shortcutKeys(shortcut: Shortcut, labels: KeyLabels): string[] {
  return shortcut.split('+').map((part) => {
    const key = part.toLowerCase();
    switch (key) {
      case 'mod': return IS_MAC ? '⌘' : labels.ctrl;
      case 'click': return labels.click;
      case 'dblclick': return labels.dblclick;
      case 'shift': return '⇧';
      case 'alt': return IS_MAC ? '⌥' : 'Alt'; // i18n-ignore: key name
      case 'enter': return '↵';
      case 'escape': return 'Esc'; // i18n-ignore: key name
      case 'delete': return IS_MAC ? '⌫' : 'Del'; // i18n-ignore: key name
      case 'backspace': return '⌫';
      case 'arrowup': return '↑';
      case 'arrowdown': return '↓';
      case 'arrowleft': return '←';
      case 'arrowright': return '→';
      case 'space': return 'Space'; // i18n-ignore: key name
      default: return key.length === 1 ? key.toUpperCase() : key;
    }
  });
}

/** Whether a keystroke belongs to a field rather than to the surface. */
export function isTypingTarget(target: EventTarget | null): boolean {
  if (!(target instanceof HTMLElement)) return false;
  return target.isContentEditable || ['INPUT', 'TEXTAREA', 'SELECT'].includes(target.tagName);
}
