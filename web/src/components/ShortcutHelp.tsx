/**
 * The `?` overlay: every keyboard shortcut the current screen offers.
 *
 * Mount `<ShortcutHelp />` once on a screen that uses `useShortcuts`; it
 * binds `?` itself and lists what the registry of `@/lib/useShortcuts` holds
 * right now, grouped by the bindings' `group`, with the keys spelled the way
 * the keyboard in front of the person labels them (Strg/Ctrl, ⌘ on a Mac).
 * Several screens mounting it is harmless — only the first instance opens.
 * `<Kbd>` and `<ShortcutKeys>` are exported for hints elsewhere (a button's
 * title, an empty state).
 */
import { Fragment, useEffect, useState, useSyncExternalStore } from 'react';
import { Keyboard } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Dialog, DialogBody, DialogContent, DialogDescription, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { useTranslation } from '@/i18n/I18nProvider';
import { hasTranslation } from '@/i18n/translations';
import { cn } from '@/lib/utils';
import {
  IS_MAC, registeredShortcuts, shortcutTokens, subscribeShortcuts, useShortcuts, type RegisteredShortcut,
} from '@/lib/useShortcuts';

/** One key cap. */
export function Kbd({ children, className }: { children: string; className?: string }) {
  return (
    <kbd className={cn('mono-label inline-flex h-5 min-w-5 items-center justify-center rounded-sm border border-[var(--color-border)] bg-[var(--color-bg-muted)] px-1.5 text-[var(--color-fg-muted)] normal-case', className)}>
      {children}
    </kbd>
  );
}

/** A shortcut's keys: `Strg` `K`, or `G` then `I`. */
export function ShortcutKeys({ combo, className }: { combo: string; className?: string }) {
  const { t, locale } = useTranslation();
  const label = (token: string) => {
    // i18n-uses: shortcuts.keys.*
    const key = `shortcuts.keys.${token}`;
    if (token.length > 1 && hasTranslation(key, locale)) return t(key);
    return token.length === 1 ? token.toUpperCase() : token;
  };
  const steps = shortcutTokens(combo, IS_MAC);
  return (
    <span className={cn('inline-flex flex-wrap items-center gap-1', className)}>
      {steps.map((tokens, stepIndex) => (
        <Fragment key={stepIndex}>
          {stepIndex > 0 && <span className="px-0.5 text-2xs text-[var(--color-fg-subtle)]">{t('shortcuts.then')}</span>}
          {tokens.map((token, tokenIndex) => <Kbd key={`${stepIndex}-${tokenIndex}`}>{label(token)}</Kbd>)}
        </Fragment>
      ))}
    </span>
  );
}

// Every mounted overlay in mount order; the first one owns the `?` key.
const helpInstances: number[] = [];
const helpListeners = new Set<() => void>();
let nextHelpInstance = 1;

function useOwnsHelpKey(): boolean {
  const [id] = useState(() => nextHelpInstance++);
  const [owner, setOwner] = useState(false);
  useEffect(() => {
    const update = () => setOwner(helpInstances[0] === id);
    helpInstances.push(id);
    helpListeners.add(update);
    for (const listener of helpListeners) listener();
    return () => {
      const index = helpInstances.indexOf(id);
      if (index !== -1) helpInstances.splice(index, 1);
      helpListeners.delete(update);
      for (const listener of helpListeners) listener();
    };
  }, [id]);
  return owner;
}

export interface ShortcutHelpProps {
  /** Also render a small keyboard button that opens the overlay (e.g. in a toolbar). */
  showButton?: boolean;
}

export function ShortcutHelp({ showButton = false }: ShortcutHelpProps) {
  const { t } = useTranslation();
  const [open, setOpen] = useState(false);
  const shortcuts = useSyncExternalStore(subscribeShortcuts, registeredShortcuts, registeredShortcuts);

  // Only the first mounted instance answers `?`.
  const owner = useOwnsHelpKey();

  useShortcuts({
    '?': { handler: () => setOpen(true), description: t('shortcuts.show_help'), group: t('shortcuts.group_general') },
  }, { enabled: owner, scope: 'page' });

  const groups = new Map<string, RegisteredShortcut[]>();
  for (const entry of shortcuts) {
    const group = entry.group ?? t('shortcuts.group_general');
    const list = groups.get(group) ?? [];
    list.push(entry);
    groups.set(group, list);
  }

  return (
    <>
      {showButton && (
        <Button variant="ghost" size="icon-sm" className="hidden md:inline-flex" aria-label={t('shortcuts.show_help')} title={t('shortcuts.show_help')} onClick={() => setOpen(true)}>
          <Keyboard />
        </Button>
      )}
      <Dialog open={open} onOpenChange={setOpen}>
        <DialogContent size="md">
          <DialogHeader>
            <DialogTitle>{t('shortcuts.title')}</DialogTitle>
            <DialogDescription>{t('shortcuts.description')}</DialogDescription>
          </DialogHeader>
          <DialogBody className="space-y-5">
            {shortcuts.length === 0 && <p className="text-sm text-[var(--color-fg-muted)]">{t('shortcuts.none')}</p>}
            {[...groups.entries()].map(([group, entries]) => (
              <section key={group} className="space-y-1.5">
                <h3 className="mono-label text-[var(--color-fg-subtle)]">{group}</h3>
                <dl className="divide-y divide-[var(--color-border-subtle)]">
                  {entries.map((entry) => (
                    <div key={`${entry.combo}-${entry.description}`} className="flex items-center justify-between gap-4 py-1.5 text-sm">
                      <dt className="min-w-0 text-[var(--color-fg)]">{entry.description}</dt>
                      <dd className="shrink-0"><ShortcutKeys combo={entry.combo} /></dd>
                    </div>
                  ))}
                </dl>
              </section>
            ))}
          </DialogBody>
        </DialogContent>
      </Dialog>
    </>
  );
}
