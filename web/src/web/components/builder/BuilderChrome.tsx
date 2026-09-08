import type { ReactNode } from 'react';
import { Info, Search } from 'lucide-react';

import { Input } from '@/components/ui/input';

/**
 * The measurements every immersive surface shares. A panel is this wide, a
 * control this tall, a section label reads like this — in the Page Builder,
 * the Component Studio, the Form Studio and the Theme Studio alike.
 *
 * A section label is the product's mono label: the same 11px uppercase mono
 * that heads a table, a drawer section and a sidebar group in the rest of
 * the admin.
 */
export const BUILDER_CHROME = {
  leftWidth: 'w-64',
  rightWidth: 'w-80',
  collapsedWidth: 'w-10',
  headerHeight: 'h-10',
  panelPadding: 'p-4',
  controlHeight: 'h-7',
  label: 'text-2xs text-[var(--color-fg-muted)]',
  /** A section heading without a colour, for the rare toned heading. */
  sectionLabelType: 'mono-label',
  sectionLabel: 'mono-label text-[var(--color-fg-muted)]',
} as const;

/**
 * One row in a panel list — a layer, a form field, a theme foundation, an
 * outline entry. Same height as a control, same three states everywhere.
 */
export const PANEL_ROW = {
  base: 'group flex h-8 min-w-0 items-center gap-1 rounded-[var(--radius-md)] pr-1 text-[13px] transition-colors',
  idle: 'text-[var(--color-fg)] hover:bg-[var(--color-bg-muted)]',
  /** On the path to the selection, without being it. */
  within: 'bg-[var(--color-bg-muted)]/70 text-[var(--color-fg)]',
  selected: 'bg-[var(--color-accent)]/10 font-medium text-[var(--color-accent-text)]',
} as const;

/**
 * One entry in a library — an Element, a Component, a field type. Click adds
 * it at the selection, dragging places it exactly.
 */
export const LIBRARY_ENTRY = 'group flex w-full cursor-grab items-center gap-2 rounded-[var(--radius-md)] border border-transparent bg-[var(--color-bg)] px-2 py-1.5 text-left text-2xs transition-colors hover:border-[var(--color-border)] hover:bg-[var(--color-bg-muted)] active:cursor-grabbing disabled:cursor-not-allowed disabled:opacity-50';

/** The search field at the top of a library panel. */
export function PanelSearch({ value, onChange, placeholder, label }: {
  value: string;
  onChange: (value: string) => void;
  placeholder: string;
  label: string;
}) {
  return (
    <div className="relative">
      <Search className="pointer-events-none absolute left-2 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-[var(--color-fg-muted)]" />
      <Input
        value={value}
        onChange={(event) => onChange(event.target.value)}
        placeholder={placeholder}
        className={`${BUILDER_CHROME.controlHeight} pl-7 text-xs`}
        aria-label={label}
        type="search"
      />
    </div>
  );
}

/**
 * One line of context at the top of a panel or above a list: which mode the
 * panel is in, where an insertion will land, what a search covers.
 */
export function PanelNotice({ children, tone = 'neutral', icon: Icon = Info, action, className = '' }: {
  children: ReactNode;
  tone?: 'neutral' | 'accent';
  icon?: typeof Info;
  /** One small action on the right — "Switch to Design", "Open". */
  action?: ReactNode;
  className?: string;
}) {
  return (
    <p
      className={`flex items-start gap-1.5 rounded-[var(--radius-md)] border px-2 py-1.5 text-2xs leading-relaxed ${
        tone === 'accent'
          ? 'border-[var(--color-accent)]/15 bg-[var(--color-accent)]/5 text-[var(--color-accent-text)]'
          : 'border-[var(--color-border)] bg-[var(--color-bg-subtle)] text-[var(--color-fg-muted)]'
      } ${className}`}
    >
      <Icon className="mt-0.5 h-3 w-3 shrink-0" />
      <span className="min-w-0 flex-1">{children}</span>
      {action && <span className="shrink-0">{action}</span>}
    </p>
  );
}

/**
 * The one empty state of the immersive surfaces.
 *
 * On a canvas it stands alone with its mark; `compact` is the same message
 * inside a panel or a section, where a lined block at panel width says
 * "nothing here yet" without shouting.
 */
export function BuilderEmptyState({ title, description, action, compact = false, className = '' }: {
  title: string;
  description?: string;
  action?: ReactNode;
  compact?: boolean;
  className?: string;
}) {
  if (compact) {
    return (
      <div className={`rounded-[var(--radius-md)] border border-dashed border-[var(--color-border)] px-3 py-3 text-center ${className}`}>
        <p className="text-xs font-medium text-[var(--color-fg)]">{title}</p>
        {description && <p className="mt-1 text-2xs leading-relaxed text-[var(--color-fg-muted)]">{description}</p>}
        {action && <div className="mt-2 flex justify-center">{action}</div>}
      </div>
    );
  }
  return (
    <div className={`mx-auto flex max-w-sm flex-col items-center rounded-lg border border-dashed border-[var(--color-border-strong)] bg-[var(--color-bg)]/80 px-8 py-10 text-center shadow-xs ${className}`}>
      <div className="mb-3 flex h-9 w-9 items-center justify-center rounded-md bg-[var(--color-accent)]/10 text-[var(--color-accent-text)]">
        <span className="text-lg leading-none">+</span>
      </div>
      <h3 className="text-sm font-semibold text-[var(--color-fg)]">{title}</h3>
      {description && <p className="mt-1.5 text-xs leading-relaxed text-[var(--color-fg-muted)]">{description}</p>}
      {action && <div className="mt-4">{action}</div>}
    </div>
  );
}
