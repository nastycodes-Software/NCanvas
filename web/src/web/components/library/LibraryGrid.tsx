import { useEffect, type ReactNode, type RefObject } from 'react';
import { Link } from 'react-router-dom';
import { ArrowDownUp, MoreHorizontal } from 'lucide-react';

import { Button } from '@/components/ui/button';
import { Skeleton } from '@/components/ui/skeleton';
import {
  DropdownMenu, DropdownMenuCheckboxItem, DropdownMenuContent, DropdownMenuLabel, DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { useFormat } from '@/i18n/I18nProvider';

import { ComponentPreview } from '../builder/ReusableComponentPalette';

/**
 * The library grid shared by Components and Page Templates.
 *
 * Both libraries are found by looking: every tile shows the artifact as the
 * production renderer draws it, its name and kind, when it changed and how far
 * it reaches. The tile is a link to the artifact's Builder; the usage count
 * opens where it is used, and the menu holds the rest.
 */
export const LIBRARY_GRID = 'grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-3 2xl:grid-cols-4';

export function LibraryTile({
  to, linkState, previewUrl, name, title, marker, subtitle, changedAt, usage, highlighted = false, busy = false, menuLabel, menu,
}: {
  to: string;
  /** Router state for the link — the list view the Builder's back link returns to. */
  linkState?: unknown;
  previewUrl: string | null;
  name: string;
  /** Hover text for the tile; defaults to the name. */
  title?: string;
  /** A small icon after the name (protected master, default template). */
  marker?: ReactNode;
  subtitle: string;
  changedAt: string;
  usage: { count: number; label: string; emptyLabel: string; ariaLabel: string; onShow: () => void };
  /** The hit Enter in the search opens. */
  highlighted?: boolean;
  busy?: boolean;
  menuLabel: string;
  menu: ReactNode;
}) {
  const format = useFormat();

  return (
    <article
      className={`group relative flex h-full flex-col overflow-hidden rounded-[var(--radius-lg)] border bg-[var(--color-bg)] transition-colors hover:border-[var(--color-accent)] focus-within:border-[var(--color-accent)] ${highlighted ? 'border-[var(--color-accent)]' : 'border-[var(--color-border)]'}`}
    >
      <Link to={to} state={linkState} className="flex flex-1 flex-col focus-visible:outline-none" title={title ?? name}>
        <ComponentPreview url={previewUrl} tile />
        <span className="flex min-w-0 flex-1 flex-col gap-0.5 px-3 pb-2 pt-2.5">
          <span className="flex min-w-0 items-center gap-1.5">
            <span className="truncate text-sm font-medium text-[var(--color-fg)]">{name}</span>
            {marker}
          </span>
          <span className="flex min-w-0 items-center gap-2 text-xs text-[var(--color-fg-muted)]">
            <span className="min-w-0 flex-1 truncate">{subtitle}</span>
            <span className="hidden shrink-0 sm:inline">{format.relative(changedAt)}</span>
          </span>
        </span>
        {/* Focus ring for keyboard users, drawn over the whole tile. */}
        <span aria-hidden="true" className="pointer-events-none absolute inset-0 rounded-[inherit] group-has-[a:focus-visible]:ring-2 group-has-[a:focus-visible]:ring-[var(--color-accent)]" />
      </Link>
      <div className="flex items-center gap-2 border-t border-[var(--color-border-subtle)] px-3 py-1.5">
        {usage.count === 0 ? (
          <span className="min-w-0 flex-1 truncate text-xs text-[var(--color-fg-muted)]">{usage.emptyLabel}</span>
        ) : (
          <span className="min-w-0 flex-1">
            <button
              type="button"
              onClick={usage.onShow}
              aria-label={usage.ariaLabel}
              className="max-w-full truncate rounded-sm text-xs font-medium text-[var(--color-accent-text)] underline-offset-2 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-accent)]"
            >
              {usage.label}
            </button>
          </span>
        )}
        <DropdownMenu>
          <DropdownMenuTrigger asChild>
            <Button variant="ghost" size="icon-xs" loading={busy} aria-label={menuLabel}>
              {!busy && <MoreHorizontal />}
            </Button>
          </DropdownMenuTrigger>
          <DropdownMenuContent align="end">{menu}</DropdownMenuContent>
        </DropdownMenu>
      </div>
    </article>
  );
}

export function LibraryGridSkeleton({ grid = LIBRARY_GRID }: { grid?: string }) {
  return (
    <div className="space-y-4" aria-busy="true">
      <Skeleton className="h-8 w-full max-w-sm" />
      <div className={grid}>
        {Array.from({ length: 8 }, (_, index) => (
          <div key={index} className="overflow-hidden rounded-[var(--radius-lg)] border border-[var(--color-border)]">
            <Skeleton className="aspect-[100/62] w-full rounded-none" />
            <div className="space-y-2 p-3">
              <Skeleton className="h-4 w-2/3" />
              <Skeleton className="h-3 w-1/3" />
            </div>
          </div>
        ))}
      </div>
    </div>
  );
}

/** A quiet toolbar menu that picks one value — the sort order, a category. */
export function ToolbarMenu<T extends string>({ label, value, options, onChange, icon }: {
  label: string;
  value: T;
  options: Array<{ value: T; label: string }>;
  onChange: (value: T) => void;
  icon?: ReactNode;
}) {
  const current = options.find((option) => option.value === value);
  return (
    <DropdownMenu>
      <DropdownMenuTrigger asChild>
        <Button variant="ghost" size="sm" aria-label={label}>
          {icon ?? <ArrowDownUp />}
          <span className="hidden sm:inline">{current?.label ?? label}</span>
        </Button>
      </DropdownMenuTrigger>
      <DropdownMenuContent align="start">
        <DropdownMenuLabel>{label}</DropdownMenuLabel>
        {options.map((option) => (
          <DropdownMenuCheckboxItem key={option.value} checked={value === option.value} onCheckedChange={() => onChange(option.value)}>
            {option.label}
          </DropdownMenuCheckboxItem>
        ))}
      </DropdownMenuContent>
    </DropdownMenu>
  );
}

/** `/` jumps to the search from anywhere on the page that is not a field. */
export function useSearchShortcut(input: RefObject<HTMLInputElement | null>): void {
  useEffect(() => {
    const onKey = (event: KeyboardEvent) => {
      if (event.key !== '/' || event.ctrlKey || event.metaKey || event.altKey) return;
      const target = event.target as HTMLElement | null;
      if (target && (target.isContentEditable || ['INPUT', 'TEXTAREA', 'SELECT'].includes(target.tagName))) return;
      if (document.querySelector('[role="dialog"]')) return;
      event.preventDefault();
      input.current?.focus();
      input.current?.select();
    };
    window.addEventListener('keydown', onKey);
    return () => window.removeEventListener('keydown', onKey);
  }, [input]);
}

/** Library tiles in one section, optionally under a heading. */
export function LibrarySection({ title, count, grid = LIBRARY_GRID, children }: {
  title?: string | null;
  count: number;
  /** The tile grid, where the tiles do not have the page's full width. */
  grid?: string;
  children: ReactNode;
}) {
  return (
    <section className="space-y-2">
      {title && (
        <h2 className="flex items-baseline gap-2 text-sm font-medium text-[var(--color-fg)]">
          {title}
          <span className="text-xs tabular-nums text-[var(--color-fg-muted)]">{count}</span>
        </h2>
      )}
      <ul className={grid}>{children}</ul>
    </section>
  );
}
