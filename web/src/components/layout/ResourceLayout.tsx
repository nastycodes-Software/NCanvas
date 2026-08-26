/**
 * The chrome a resource screen is built from, shared by every module.
 *
 * Websites, tasks, invoices and customers are different kinds of things and
 * keep different content layouts — a table here, a grid there. What they
 * share is the frame around that content: the toolbar row, the search field,
 * the segmented filter, the empty and error states, the table chrome, the
 * pagination row. Keeping those in one place is what makes two modules read
 * as one product instead of two screens that each invented their own
 * search box.
 *
 * Nothing here knows about a module's data; every piece takes its wording
 * from the caller.
 */
import { forwardRef, type ElementType, type ReactNode } from 'react';
import { ChevronDown, ChevronLeft, ChevronRight, ChevronUp, Search, ShieldX, X } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Skeleton } from '@/components/ui/skeleton';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { useTranslation } from '@/i18n/I18nProvider';
import { cn } from '@/lib/utils';
import { PageContainer } from './PageContainer';

/* ── Toolbar ────────────────────────────────────────────────── */

/**
 * One row: search on the left, filters beside it, counts and view switches
 * pushed right. Everything is 32px tall so the row reads as a single control.
 */
export function Toolbar({ children, right, className }: { children?: ReactNode; right?: ReactNode; className?: string }) {
  return (
    <div className={cn('flex flex-wrap items-center gap-2', className)}>
      {children}
      {right && <div className="ms-auto flex items-center gap-2">{right}</div>}
    </div>
  );
}

/** The 32px control height every toolbar piece shares. */
export const TOOLBAR_CONTROL = 'h-8';

export const SearchField = forwardRef<HTMLInputElement, {
  value: string;
  onChange: (value: string) => void;
  placeholder: string;
  /** The accessible name; falls back to the placeholder. */
  label?: string;
  className?: string;
  autoFocus?: boolean;
  /** `sm` is the 32px toolbar control (default); `md` the 36px page control. */
  size?: 'sm' | 'md';
}>(function SearchField({ value, onChange, placeholder, label, className, autoFocus, size = 'sm' }, ref) {
  const { t } = useTranslation();
  return (
    <div className={cn('relative min-w-0 basis-full sm:basis-auto sm:min-w-[12rem] sm:flex-1 sm:max-w-xs', className)}>
      <Search className="pointer-events-none absolute left-2.5 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-[var(--color-fg-subtle)]" />
      <input
        ref={ref}
        type="search"
        aria-label={label ?? placeholder}
        autoFocus={autoFocus}
        className={cn(
          'w-full rounded-md border border-[var(--color-border)] bg-[var(--color-bg)] pl-8 pr-8 text-sm text-[var(--color-fg)] transition-colors placeholder:text-[var(--color-fg-subtle)] hover:border-[var(--color-border-strong)] focus:border-[var(--color-accent)] focus:outline-none focus:ring-1 focus:ring-[var(--color-accent)] [&::-webkit-search-cancel-button]:hidden',
          size === 'sm' ? 'h-8' : 'h-9',
        )}
        placeholder={placeholder}
        value={value}
        onChange={(event) => onChange(event.target.value)}
      />
      {value && (
        <button
          type="button"
          aria-label={t('common.clear_search')}
          className="absolute right-1.5 top-1/2 -translate-y-1/2 rounded-sm p-1 text-[var(--color-fg-muted)] transition-colors hover:bg-[var(--color-bg-muted)] hover:text-[var(--color-fg)]"
          onClick={() => onChange('')}
        >
          <X className="h-3.5 w-3.5" />
        </button>
      )}
    </div>
  );
});

/**
 * A segmented filter: the same control as the `segment` tabs, for a filter
 * rather than a view. Counts live in the labels so no row is a surprise.
 */
export function FilterTabs<T extends string>({
  value,
  onChange,
  options,
  label,
  className,
}: {
  value: T;
  onChange: (value: T) => void;
  options: Array<{ value: T; label: string; count?: number }>;
  label: string;
  className?: string;
}) {
  return (
    <div role="group" aria-label={label} className={cn('inline-flex h-8 max-w-full items-stretch gap-0.5 overflow-x-auto rounded-full border border-[var(--color-border)] bg-[var(--color-bg)] p-0.5 [scrollbar-width:none]', className)}>
      {options.map((option) => {
        const active = value === option.value;
        return (
          <button
            key={option.value}
            type="button"
            aria-pressed={active}
            onClick={() => onChange(option.value)}
            className={cn(
              'inline-flex shrink-0 items-center gap-1.5 rounded-full px-3 font-mono text-[0.625rem] font-medium uppercase tracking-[0.1em] transition-colors focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-[var(--color-accent)]',
              active
                ? 'bg-[var(--color-ink)] text-[var(--color-ink-foreground)]'
                : 'text-[var(--color-fg-muted)] hover:text-[var(--color-fg)]',
            )}
          >
            {option.label}
            {typeof option.count === 'number' && (
              <span className={cn('font-mono text-2xs tabular-nums', active ? 'opacity-70' : 'text-[var(--color-fg-subtle)]')}>{option.count}</span>
            )}
          </button>
        );
      })}
    </div>
  );
}

/**
 * A select in the toolbar rhythm — the same control whether it filters
 * websites by status or invoices by customer.
 */
export function ToolbarSelect({
  value,
  onChange,
  options,
  label,
  className,
}: {
  value: string;
  onChange: (value: string) => void;
  options: Array<{ value: string; label: string }>;
  label: string;
  className?: string;
}) {
  return (
    <Select value={value} onValueChange={onChange}>
      <SelectTrigger aria-label={label} className={cn('h-8 w-auto min-w-36 gap-2 text-xs', className)}>
        <SelectValue />
      </SelectTrigger>
      <SelectContent>
        {options.map((option) => (
          <SelectItem key={option.value} value={option.value}>{option.label}</SelectItem>
        ))}
      </SelectContent>
    </Select>
  );
}

export function ResultCount({ children }: { children: ReactNode }) {
  return <span className="font-mono text-2xs uppercase tracking-mono text-[var(--color-fg-subtle)]">{children}</span>;
}

/* ── Pagination ─────────────────────────────────────────────── */

/**
 * The one pagination row: the range on the left, previous/next on the right.
 * Pages that paginate on the server hand it `page`/`total`; pages that don't
 * simply don't render it.
 */
export function Pagination({
  page,
  pageSize,
  total,
  onPageChange,
  className,
}: {
  page: number;
  pageSize: number;
  total: number;
  onPageChange: (page: number) => void;
  className?: string;
}) {
  const { t } = useTranslation();
  const pages = Math.max(1, Math.ceil(total / pageSize));
  if (total <= pageSize && page <= 1) return null;
  const from = total === 0 ? 0 : (page - 1) * pageSize + 1;
  const to = Math.min(total, page * pageSize);
  return (
    <nav className={cn('flex items-center justify-between gap-3', className)} aria-label={t('pagination.label')}>
      <ResultCount>{t('common.count_of', { count: `${from}–${to}`, total })}</ResultCount>
      <div className="flex items-center gap-1">
        <Button variant="outline" size="icon-sm" disabled={page <= 1} onClick={() => onPageChange(page - 1)} aria-label={t('common.previous')}>
          <ChevronLeft />
        </Button>
        <span className="min-w-[4rem] text-center font-mono text-2xs tabular-nums text-[var(--color-fg-muted)]">{page} / {pages}</span>
        <Button variant="outline" size="icon-sm" disabled={page >= pages} onClick={() => onPageChange(page + 1)} aria-label={t('common.next')}>
          <ChevronRight />
        </Button>
      </div>
    </nav>
  );
}

/* ── States ─────────────────────────────────────────────────── */

/**
 * The first-run state. Deliberately small: it explains the resource in one
 * sentence and offers the one action that resolves it — a screen with nothing
 * in it should not take more room than a screen with something in it.
 */
export function EmptyState({
  icon: Icon,
  title,
  description,
  action,
  secondaryAction,
  className,
  compact = false,
}: {
  icon: ElementType;
  title: string;
  description?: string;
  action?: ReactNode;
  secondaryAction?: ReactNode;
  className?: string;
  /** For panels and drawers: less air. */
  compact?: boolean;
}) {
  return (
    <div className={cn('flex flex-col items-center gap-2 rounded-lg border border-dashed border-[var(--color-border-strong)] text-center', compact ? 'px-4 py-6' : 'px-6 py-12', className)}>
      <span className="flex h-10 w-10 items-center justify-center rounded-full border border-[var(--color-border)] bg-[var(--color-bg)] text-[var(--color-fg-muted)]">
        <Icon className="h-4 w-4" strokeWidth={1.75} />
      </span>
      <h2 className="mt-1 text-sm font-semibold text-[var(--color-fg)]">{title}</h2>
      {description && <p className="max-w-md text-xs leading-relaxed text-[var(--color-fg-muted)]">{description}</p>}
      {(action || secondaryAction) && (
        <div className="mt-2 flex flex-wrap items-center justify-center gap-2">
          {action}
          {secondaryAction}
        </div>
      )}
    </div>
  );
}

/** Filters matched nothing. Smaller again than the empty state — nothing is broken. */
export function NoResults({ message, onClear }: { message: string; onClear?: () => void }) {
  const { t } = useTranslation();
  return (
    <div className="flex flex-col items-center gap-2 rounded-lg border border-dashed border-[var(--color-border-strong)] px-6 py-8 text-center">
      <p className="text-sm text-[var(--color-fg-muted)]">{message}</p>
      {onClear && <Button variant="outline" size="sm" onClick={onClear}>{t('common.clear_filters')}</Button>}
    </div>
  );
}

export function ResourceError({
  icon: Icon,
  title,
  message,
  onRetry,
}: {
  icon: ElementType;
  title: string;
  message: string;
  onRetry?: () => void;
}) {
  const { t } = useTranslation();
  // A refusal (the sentence `errorMessage()` words a 403 with) is not a fault:
  // trying again changes nothing, so it reads as a quiet "no access".
  if (message === t('errors.forbidden')) {
    return (
      <div role="status" className="flex flex-col items-center gap-2 rounded-lg border border-dashed border-[var(--color-border-strong)] px-6 py-10 text-center">
        <ShieldX className="h-5 w-5 text-[var(--color-fg-subtle)]" aria-hidden />
        <h2 className="text-sm font-semibold text-[var(--color-fg)]">{t('common.access_denied')}</h2>
        <p className="max-w-md text-xs text-[var(--color-fg-muted)]">{t('errors.forbidden_hint')}</p>
      </div>
    );
  }
  return (
    <div role="alert" className="flex flex-col items-center gap-2 rounded-lg border border-[var(--color-danger)]/30 bg-[var(--color-error-subtle)] px-6 py-10 text-center">
      <Icon className="h-5 w-5 text-[var(--color-danger)]" />
      <h2 className="text-sm font-semibold text-[var(--color-fg)]">{title}</h2>
      <p className="max-w-md text-xs text-[var(--color-fg-muted)]">{message}</p>
      {onRetry && <Button variant="outline" size="sm" onClick={onRetry}>{t('common.try_again')}</Button>}
    </div>
  );
}

/**
 * The loading state of a list screen: a header, a toolbar and a few rows.
 * With `bare`, only the rows — for a screen that keeps its own header while
 * loading, which is what every screen should do.
 */
export function ListSkeleton({ rows = 5, bare = false }: { rows?: number; bare?: boolean }) {
  const body = (
    <div className="overflow-hidden rounded-lg border border-[var(--color-border)] bg-[var(--color-bg)]">
      <div className="h-9 border-b border-[var(--color-border)] bg-[var(--color-bg-subtle)]" />
      {Array.from({ length: rows }).map((_, index) => (
        <div key={index} className="flex items-center gap-4 border-b border-[var(--color-border-subtle)] px-3 py-3 last:border-b-0">
          <Skeleton className="h-3.5 w-1/4" />
          <Skeleton className="h-3.5 w-1/6" />
          <Skeleton className="ml-auto h-3.5 w-16" />
        </div>
      ))}
    </div>
  );
  if (bare) return <div aria-busy="true">{body}</div>;
  return (
    <PageContainer>
      <div className="space-y-2">
        <Skeleton className="h-3 w-24" />
        <Skeleton className="h-6 w-48" />
      </div>
      <Skeleton className="h-8 w-64" />
      {body}
    </PageContainer>
  );
}

/* ── Table chrome ───────────────────────────────────────────── */

export function TableShell({ children, className }: { children: ReactNode; className?: string }) {
  return (
    <div className={cn('overflow-hidden rounded-lg border border-[var(--color-border)] bg-[var(--color-bg)]', className)}>
      {/* `relative` so the visually-hidden header labels — which are absolutely
          positioned — are contained here instead of escaping to the document
          and giving the whole page a horizontal scrollbar. */}
      <div className="relative overflow-x-auto">
        <table className="w-full text-sm">{children}</table>
      </div>
    </div>
  );
}

export function TableHeadRow({ children }: { children: ReactNode }) {
  return (
    <thead>
      <tr className="border-b border-[var(--color-border)] bg-[var(--color-bg-subtle)] text-left">{children}</tr>
    </thead>
  );
}

const TH = 'mono-label whitespace-nowrap px-3 py-2.5 text-[var(--color-fg-muted)]';

export function Th({ children, className, align = 'left' }: { children?: ReactNode; className?: string; align?: 'left' | 'right' }) {
  return (
    <th className={cn(TH, align === 'right' && 'text-right', className)}>
      {children}
    </th>
  );
}

export function SortableTh<F extends string>({
  field,
  label,
  active,
  direction,
  onSort,
  className,
  align = 'left',
}: {
  field: F;
  label: string;
  active: F;
  direction: 'asc' | 'desc';
  onSort: (field: F) => void;
  className?: string;
  align?: 'left' | 'right';
}) {
  const isActive = active === field;
  return (
    <th
      className={cn(TH, align === 'right' && 'text-right', className)}
      aria-sort={isActive ? (direction === 'asc' ? 'ascending' : 'descending') : 'none'}
    >
      <button
        type="button"
        className={cn('mono-label inline-flex items-center gap-1 rounded-sm transition-colors hover:text-[var(--color-fg)] focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-[var(--color-accent)]', isActive && 'text-[var(--color-fg)]')}
        onClick={() => onSort(field)}
      >
        {label}
        {isActive && (direction === 'asc' ? <ChevronUp className="h-3 w-3" /> : <ChevronDown className="h-3 w-3" />)}
      </button>
    </th>
  );
}

export function Td({ children, className, align = 'left', onClick }: { children?: ReactNode; className?: string; align?: 'left' | 'right'; onClick?: (event: React.MouseEvent<HTMLTableCellElement>) => void }) {
  return <td className={cn('px-3 py-2.5 align-middle', align === 'right' && 'text-right', className)} onClick={onClick}>{children}</td>;
}

export function TableRow({
  children,
  className,
  onClick,
  selected,
}: {
  children: ReactNode;
  className?: string;
  onClick?: () => void;
  selected?: boolean;
}) {
  return (
    <tr
      className={cn(
        'border-b border-[var(--color-border-subtle)] transition-colors last:border-b-0 hover:bg-[var(--color-bg-subtle)]',
        onClick && 'cursor-pointer',
        selected && 'bg-[var(--color-accent-subtle)] hover:bg-[var(--color-accent-subtle)]',
        className,
      )}
      onClick={onClick}
      aria-selected={selected}
    >
      {children}
    </tr>
  );
}

/** Keeps a row's action cell from triggering the row's own navigation. */
export function RowActions({ children }: { children: ReactNode }) {
  return (
    <div className="flex items-center justify-end gap-0.5" onClick={(event) => event.stopPropagation()}>
      {children}
    </div>
  );
}

/**
 * A path, identifier or slug — always monospace, always the same weight.
 *
 * Never wrapped: a path broken across three lines makes its row twice as tall
 * as its neighbours and stops the column being scannable. Long values are
 * truncated by the cell that holds them instead.
 */
export function Mono({ children, className }: { children: ReactNode; className?: string }) {
  return (
    <code className={cn('inline-block max-w-full truncate whitespace-nowrap rounded-sm bg-[var(--color-bg-muted)] px-1.5 py-0.5 align-middle font-mono text-2xs text-[var(--color-fg-muted)]', className)}>
      {children}
    </code>
  );
}

/**
 * The bar that appears above a table once rows are selected: the count, the
 * bulk actions, and a way out.
 */
export function SelectionBar({ count, label, children, onClear }: { count: number; label: string; children?: ReactNode; onClear: () => void }) {
  const { t } = useTranslation();
  if (count === 0) return null;
  return (
    <div className="flex flex-wrap items-center gap-2 rounded-md border border-[var(--color-accent)]/30 bg-[var(--color-accent-subtle)] py-1.5 pl-3 pr-1.5">
      <span className="text-sm font-medium text-[var(--color-accent-text)]">{label}</span>
      <span aria-hidden className="h-4 w-px bg-[var(--color-border)]" />
      {children}
      <Button variant="ghost" size="xs" className="ms-auto" onClick={onClear}>
        <X />
        {t('common.clear_selection')}
      </Button>
    </div>
  );
}

/* ── Facts ──────────────────────────────────────────────────── */

/**
 * A number with a label: the one stat tile of the product. Clickable when
 * it leads somewhere. Tone colours the number for a state (a failing count
 * in red), never the tile.
 */
export function Stat({
  label,
  value,
  hint,
  icon: Icon,
  tone,
  onClick,
  className,
}: {
  label: ReactNode;
  value: ReactNode;
  hint?: ReactNode;
  icon?: ElementType;
  tone?: 'success' | 'warning' | 'danger' | 'accent';
  onClick?: () => void;
  className?: string;
}) {
  const color =
    tone === 'success' ? 'text-[var(--color-success)]'
      : tone === 'warning' ? 'text-[var(--color-warning)]'
      : tone === 'danger' ? 'text-[var(--color-danger)]'
      : tone === 'accent' ? 'text-[var(--color-accent-text)]'
      : 'text-[var(--color-fg)]';
  const body = (
    <>
      <div className="flex items-center justify-between gap-2">
        <span className="mono-label text-[var(--color-fg-subtle)]">{label}</span>
        {Icon && <Icon className="h-3.5 w-3.5 text-[var(--color-fg-subtle)]" />}
      </div>
      <div className={cn('mt-2.5 font-display text-[1.75rem] font-medium leading-none tabular-nums tracking-[-0.03em]', color)}>{value}</div>
      {hint && <div className="mt-1 truncate text-xs text-[var(--color-fg-muted)]">{hint}</div>}
    </>
  );
  const frame = 'rounded-lg border border-[var(--color-border)] bg-[var(--color-bg)] px-4 py-3 text-left';
  if (onClick) {
    return (
      <button type="button" onClick={onClick} className={cn(frame, 'w-full transition-colors hover:border-[var(--color-border-strong)] hover:bg-[var(--color-bg-subtle)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-accent)]', className)}>
        {body}
      </button>
    );
  }
  return <div className={cn(frame, className)}>{body}</div>;
}

/**
 * Label/value pairs, one per row: the facts of a record. In a drawer, a
 * detail card or a dialog — same rows.
 */
export function KeyValueList({ items, className }: { items: Array<{ label: ReactNode; value: ReactNode; mono?: boolean }>; className?: string }) {
  return (
    <dl className={cn('divide-y divide-[var(--color-border-subtle)]', className)}>
      {items.map((item, index) => (
        <div key={index} className="flex items-start justify-between gap-4 py-2 text-sm">
          <dt className="shrink-0 text-[var(--color-fg-muted)]">{item.label}</dt>
          <dd className={cn('min-w-0 text-right text-[var(--color-fg)]', item.mono && 'font-mono text-xs [overflow-wrap:anywhere]')}>{item.value}</dd>
        </div>
      ))}
    </dl>
  );
}
