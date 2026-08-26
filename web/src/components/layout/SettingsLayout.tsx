/**
 * A module's settings page in sections: the sections down the left edge in
 * named groups (a select below lg), the current section beside them, and the
 * intro every section opens with — its title, what it is for, its badge and
 * its Save.
 *
 * The page owns which sections a person sees, which one is current and how
 * the URL names it; this owns how it looks, so the Office and the Web
 * settings read as one page shape.
 */
import type { ElementType, ReactNode } from 'react';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { cn } from '@/lib/utils';

export interface SettingsNavItem<K extends string = string> {
  key: K;
  label: string;
  icon: ElementType;
}

export interface SettingsNavGroup<K extends string = string> {
  key: string;
  label: string;
  items: SettingsNavItem<K>[];
}

export function SettingsLayout<K extends string>({
  label,
  groups,
  active,
  onSelect,
  children,
}: {
  /** The accessible name of the section navigation. */
  label: string;
  groups: SettingsNavGroup<K>[];
  active: K;
  onSelect: (key: K) => void;
  children: ReactNode;
}) {
  const items = groups.flatMap((group) => group.items);
  return (
    <div className="grid gap-6 lg:grid-cols-[13rem_minmax(0,1fr)]">
      <nav aria-label={label} className="min-w-0">
        <div className="lg:hidden">
          <Select value={active} onValueChange={(value) => onSelect(value as K)}>
            <SelectTrigger aria-label={label}>
              <SelectValue />
            </SelectTrigger>
            <SelectContent>
              {items.map((item) => <SelectItem key={item.key} value={item.key}>{item.label}</SelectItem>)}
            </SelectContent>
          </Select>
        </div>
        <div className="sticky top-4 hidden space-y-4 rounded-lg border border-[var(--color-border)] bg-[var(--color-bg)] p-2 pt-3 lg:block">
          {groups.map((group) => (
            <div key={group.key}>
              <div className="mono-label mb-1.5 px-2 text-[var(--color-fg-subtle)]">{group.label}</div>
              <ul className="space-y-0.5">
                {group.items.map((item) => {
                  const Icon = item.icon;
                  const current = item.key === active;
                  return (
                    <li key={item.key}>
                      <button
                        type="button"
                        onClick={() => onSelect(item.key)}
                        aria-current={current ? 'page' : undefined}
                        className={cn(
                          'flex h-8 w-full items-center gap-2.5 rounded-md px-2 text-sm transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-accent)]',
                          current
                            ? 'bg-[var(--color-bg-muted)] font-medium text-[var(--color-fg)]'
                            : 'text-[var(--color-fg-muted)] hover:bg-[var(--color-bg-muted)] hover:text-[var(--color-fg)]',
                        )}
                      >
                        <Icon className="h-4 w-4 shrink-0" aria-hidden />
                        <span className="truncate">{item.label}</span>
                      </button>
                    </li>
                  );
                })}
              </ul>
            </div>
          ))}
        </div>
      </nav>
      <div className="min-w-0">{children}</div>
    </div>
  );
}

/** The head of one settings section: its title, what it is for, a badge beside the title, its actions on the right. */
export function SectionIntro({ title, description, actions, meta }: { title: string; description?: ReactNode; actions?: ReactNode; meta?: ReactNode }) {
  return (
    <div className="flex flex-wrap items-start justify-between gap-3">
      <div className="min-w-0 space-y-1">
        <div className="flex flex-wrap items-center gap-2">
          <h2 className="text-lg font-semibold tracking-tight text-[var(--color-fg)]">{title}</h2>
          {meta}
        </div>
        {description && <p className="max-w-2xl text-sm text-[var(--color-fg-muted)]">{description}</p>}
      </div>
      {actions && <div className="flex flex-wrap items-center gap-2">{actions}</div>}
    </div>
  );
}
