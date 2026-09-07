/**
 * The command palette: every action of a surface, one search away.
 *
 * Mod+K opens it on every Builder and Studio. It lists what the surface can
 * do right now — insert this Component, select that layer, switch the
 * inspector to Layout, look at the page on a phone, publish — each with the
 * shortcut that does the same, so the palette teaches the keyboard while it
 * is being used. Long lists (every layer, every Component) only appear once
 * something is typed; the empty palette shows the frequent actions.
 */
import { useEffect, useMemo, useRef, useState, type KeyboardEvent as ReactKeyboardEvent } from 'react';
import * as DialogPrimitive from '@radix-ui/react-dialog';
import { CornerDownLeft, Search, type LucideIcon } from 'lucide-react';

import { useTranslation } from '@/i18n/I18nProvider';

import { ShortcutKeys } from './EditorShell';
import type { Shortcut } from './keys';

export interface EditorCommand {
  id: string;
  label: string;
  /** The heading it is listed under, already worded. */
  group: string;
  icon?: LucideIcon;
  shortcut?: Shortcut;
  /** Further words it is found by. */
  keywords?: string;
  /** Muted text on the right — a tag, a component's category. */
  hint?: string;
  disabled?: boolean;
  /** Listed only while searching — one entry per layer or library item. */
  searchOnly?: boolean;
  run: () => void;
}

interface Ranked {
  command: EditorCommand;
  score: number;
}

/** How well a command answers a query: every word must be found; a label that starts with it ranks first. */
function rank(command: EditorCommand, words: string[]): number {
  const label = command.label.toLowerCase();
  const haystack = `${label} ${command.keywords ?? ''} ${command.group} ${command.hint ?? ''}`.toLowerCase();
  let score = 0;
  for (const word of words) {
    const at = haystack.indexOf(word);
    if (at < 0) return -1;
    if (label.startsWith(word)) score += 6;
    else if (label.includes(` ${word}`)) score += 4;
    else if (label.includes(word)) score += 2;
    else score += 1;
  }
  return score;
}

export function CommandPalette({ open, onOpenChange, commands, placeholder }: {
  open: boolean;
  onOpenChange: (open: boolean) => void;
  commands: EditorCommand[];
  placeholder?: string;
}) {
  const { t } = useTranslation();
  const [query, setQuery] = useState('');
  const [active, setActive] = useState(0);
  const inputRef = useRef<HTMLInputElement>(null);
  const listRef = useRef<HTMLDivElement>(null);

  useEffect(() => { if (!open) { setQuery(''); setActive(0); } }, [open]);

  const groups = useMemo(() => {
    const words = query.trim().toLowerCase().split(/\s+/).filter(Boolean);
    const found: Ranked[] = [];
    for (const command of commands) {
      if (!words.length) { if (!command.searchOnly) found.push({ command, score: 0 }); continue; }
      const score = rank(command, words);
      if (score >= 0) found.push({ command, score });
    }
    // While searching the best matches lead, each under its own heading; the
    // empty palette keeps the order the surface gave.
    if (words.length) found.sort((a, b) => b.score - a.score);
    const byGroup = new Map<string, EditorCommand[]>();
    for (const { command } of found.slice(0, 80)) {
      byGroup.set(command.group, [...(byGroup.get(command.group) ?? []), command]);
    }
    return [...byGroup.entries()];
  }, [commands, query]);

  const rows = useMemo(() => groups.flatMap(([, list]) => list), [groups]);
  useEffect(() => { setActive(0); }, [query]);
  useEffect(() => {
    listRef.current?.querySelector<HTMLElement>(`[data-index="${active}"]`)?.scrollIntoView({ block: 'nearest' });
  }, [active]);

  const run = (command: EditorCommand) => {
    if (command.disabled) return;
    onOpenChange(false);
    // After the dialog has handed the focus back, so a command that focuses a
    // field or the canvas keeps it.
    window.setTimeout(command.run, 0);
  };

  const onKey = (event: ReactKeyboardEvent<HTMLInputElement>) => {
    if (event.key === 'ArrowDown') { event.preventDefault(); setActive((index) => (rows.length ? (index + 1) % rows.length : 0)); }
    else if (event.key === 'ArrowUp') { event.preventDefault(); setActive((index) => (rows.length ? (index - 1 + rows.length) % rows.length : 0)); }
    else if (event.key === 'Enter') { event.preventDefault(); const row = rows[active]; if (row) run(row); }
  };

  let index = -1;
  return (
    <DialogPrimitive.Root open={open} onOpenChange={onOpenChange}>
      <DialogPrimitive.Portal>
        <DialogPrimitive.Overlay className="fixed inset-0 z-[70] bg-[var(--color-scrim)] backdrop-blur-[2px] data-[state=open]:animate-in data-[state=open]:fade-in-0" />
        <DialogPrimitive.Content
          onOpenAutoFocus={(event) => { event.preventDefault(); inputRef.current?.focus(); }}
          className="fixed left-1/2 top-[12vh] z-[71] flex max-h-[72vh] w-[min(94vw,38rem)] -translate-x-1/2 flex-col overflow-hidden rounded-lg border border-[var(--color-border)] bg-[var(--color-bg)] text-[var(--color-fg)] shadow-2xl focus:outline-none data-[state=open]:animate-in data-[state=open]:fade-in-0 data-[state=open]:zoom-in-95"
          aria-describedby={undefined}
        >
          <DialogPrimitive.Title className="sr-only">{t('web.shell.command_palette')}</DialogPrimitive.Title>
          <div className="flex h-12 shrink-0 items-center gap-3 border-b border-[var(--color-border-subtle)] px-4">
            <Search className="h-4 w-4 shrink-0 text-[var(--color-fg-muted)]" />
            <input
              ref={inputRef}
              value={query}
              onChange={(event) => setQuery(event.target.value)}
              onKeyDown={onKey}
              placeholder={placeholder ?? t('web.shell.command_placeholder')}
              role="combobox"
              aria-expanded={rows.length > 0}
              aria-controls="editor-command-list"
              aria-activedescendant={rows[active] ? `editor-command-${rows[active].id}` : undefined}
              autoComplete="off"
              spellCheck={false}
              data-bare-field=""
              className="h-full min-w-0 flex-1 bg-transparent text-sm outline-none placeholder:text-[var(--color-fg-subtle)]"
            />
            <ShortcutKeys shortcut="escape" />
          </div>
          <div ref={listRef} id="editor-command-list" role="listbox" className="min-h-0 flex-1 overflow-y-auto overscroll-contain py-1.5">
            {rows.length === 0 && (
              <p className="px-4 py-8 text-center text-sm text-[var(--color-fg-muted)]">{t('web.shell.no_command')}</p>
            )}
            {groups.map(([group, list]) => (
              <div key={group} role="group" aria-label={group} className="px-1.5 pb-1">
                <p className="mono-label px-2.5 pb-1 pt-2 text-[var(--color-fg-subtle)]">{group}</p>
                {list.map((command) => {
                  index += 1;
                  const at = index;
                  const Icon = command.icon;
                  const selected = at === active;
                  return (
                    <button
                      key={command.id}
                      id={`editor-command-${command.id}`}
                      type="button"
                      role="option"
                      aria-selected={selected}
                      aria-disabled={command.disabled || undefined}
                      data-index={at}
                      onMouseMove={() => { if (!selected) setActive(at); }}
                      onClick={() => run(command)}
                      className={`flex w-full items-center gap-3 rounded-[var(--radius-md)] px-2.5 py-1.5 text-left text-[13px] transition-colors ${
                        selected ? 'bg-[var(--color-bg-muted)]' : ''
                      } ${command.disabled ? 'opacity-45' : ''}`}
                    >
                      <span className={`flex h-6 w-6 shrink-0 items-center justify-center rounded-[6px] border border-[var(--color-border)] ${selected ? 'bg-[var(--color-bg)] text-[var(--color-accent-text)]' : 'bg-[var(--color-bg-subtle)] text-[var(--color-fg-muted)]'}`}>
                        {Icon ? <Icon className="h-3.5 w-3.5" /> : <CornerDownLeft className="h-3 w-3" />}
                      </span>
                      <span className="min-w-0 flex-1 truncate">{command.label}</span>
                      {command.hint && <span className="max-w-[10rem] shrink-0 truncate text-2xs text-[var(--color-fg-muted)]">{command.hint}</span>}
                      {command.shortcut && <ShortcutKeys shortcut={command.shortcut} />}
                    </button>
                  );
                })}
              </div>
            ))}
          </div>
          <div className="flex h-9 shrink-0 items-center gap-4 border-t border-[var(--color-border-subtle)] px-4 text-2xs text-[var(--color-fg-muted)]">
            <span className="flex items-center gap-1.5"><ShortcutKeys shortcut="arrowup" /><ShortcutKeys shortcut="arrowdown" />{t('web.shell.palette_navigate')}</span>
            <span className="flex items-center gap-1.5"><ShortcutKeys shortcut="enter" />{t('web.shell.palette_run')}</span>
          </div>
        </DialogPrimitive.Content>
      </DialogPrimitive.Portal>
    </DialogPrimitive.Root>
  );
}

// ── Shortcut sheet ─────────────────────────────────────────────

export interface ShortcutGroup {
  title: string;
  items: Array<{ label: string; shortcut: Shortcut | Shortcut[] }>;
}

/** Every shortcut of a surface on one sheet, opened with `?`. */
export function ShortcutSheet({ open, onOpenChange, groups }: {
  open: boolean;
  onOpenChange: (open: boolean) => void;
  groups: ShortcutGroup[];
}) {
  const { t } = useTranslation();
  return (
    <DialogPrimitive.Root open={open} onOpenChange={onOpenChange}>
      <DialogPrimitive.Portal>
        <DialogPrimitive.Overlay className="fixed inset-0 z-[70] bg-[var(--color-scrim)] backdrop-blur-[2px] data-[state=open]:animate-in data-[state=open]:fade-in-0" />
        <DialogPrimitive.Content
          className="fixed left-1/2 top-1/2 z-[71] flex max-h-[84vh] w-[min(94vw,52rem)] -translate-x-1/2 -translate-y-1/2 flex-col overflow-hidden rounded-lg border border-[var(--color-border)] bg-[var(--color-bg)] text-[var(--color-fg)] shadow-2xl focus:outline-none data-[state=open]:animate-in data-[state=open]:fade-in-0 data-[state=open]:zoom-in-95"
          aria-describedby={undefined}
        >
          <div className="flex h-12 shrink-0 items-center justify-between border-b border-[var(--color-border-subtle)] px-5">
            <DialogPrimitive.Title className="text-sm font-semibold">{t('web.shell.shortcuts')}</DialogPrimitive.Title>
            <span className="flex items-center gap-2 text-2xs text-[var(--color-fg-muted)]">{t('web.shell.shortcuts_palette_hint')}<ShortcutKeys shortcut="mod+k" /></span>
          </div>
          <div className="grid min-h-0 flex-1 gap-x-8 gap-y-5 overflow-y-auto p-5 sm:grid-cols-2">
            {groups.map((group) => (
              <section key={group.title}>
                <h3 className="mono-label mb-2 text-[var(--color-fg-subtle)]">{group.title}</h3>
                <dl className="space-y-1">
                  {group.items.map((item) => (
                    <div key={item.label} className="flex items-center justify-between gap-3 rounded-[var(--radius-sm)] py-0.5 text-[13px]">
                      <dt className="min-w-0 truncate text-[var(--color-fg)]">{item.label}</dt>
                      <dd className="flex shrink-0 items-center gap-1.5">
                        {(Array.isArray(item.shortcut) ? item.shortcut : [item.shortcut]).map((shortcut, at) => (
                          <span key={shortcut} className="flex items-center gap-1.5">
                            {at > 0 && <span className="text-2xs text-[var(--color-fg-subtle)]">/</span>}
                            <ShortcutKeys shortcut={shortcut} />
                          </span>
                        ))}
                      </dd>
                    </div>
                  ))}
                </dl>
              </section>
            ))}
          </div>
        </DialogPrimitive.Content>
      </DialogPrimitive.Portal>
    </DialogPrimitive.Root>
  );
}
