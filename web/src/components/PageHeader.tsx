import { type ReactNode, type ElementType } from 'react';
import { Link } from 'react-router-dom';
import { ChevronRight, Inbox } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { EmptyState as ResourceEmptyState } from '@/components/layout/ResourceLayout';
import { PAGE_HEAD } from '@/components/layout/PageContainer';
import { cn } from '@/lib/utils';
import { useTranslation } from '@/i18n/I18nProvider';

export interface Crumb {
  label: string;
  to?: string;
}

interface PageHeaderProps {
  title: string;
  description?: ReactNode;
  actions?: ReactNode;
  breadcrumb?: Crumb[];
  /** Rendered next to the title — a status badge, a count. */
  meta?: ReactNode;
  /** A mono line above the title: the kind of thing this screen is. */
  eyebrow?: ReactNode;
  /** `page` (default) is the app's h1; `panel` the title of a System panel or a nested surface. */
  level?: 'page' | 'panel';
  /** A back link shown where the breadcrumb would be, for nested views. */
  back?: { label: string; to?: string; onClick?: () => void };
  className?: string;
}

/**
 * The one page header of the admin SPA.
 *
 * Breadcrumb, title and the primary actions share one block; the actions sit
 * on the title row so the eye travels title → action → content. The wrapper
 * carries no outer margin — `PageContainer`'s vertical rhythm spaces it from
 * whatever follows, the same way it spaces every other block on the page.
 *
 * Every module's screens use this one component, so a task list and a page
 * list carry the same title, the same crumb and the same action row. The
 * System panels use it at `level="panel"`, one step smaller.
 */
export function PageHeader({ title, description, actions, breadcrumb, meta, eyebrow, level = 'page', back, className }: PageHeaderProps) {
  const Heading: ElementType = level === 'page' ? 'h1' : 'h2';
  return (
    <div className={cn('space-y-1', level === 'page' && PAGE_HEAD, className)}>
      {breadcrumb && breadcrumb.length > 0 && <Breadcrumb items={breadcrumb} />}
      {!breadcrumb?.length && back && (
        <div>
          {back.to ? (
            <Link to={back.to} className="inline-flex items-center gap-1 text-xs text-[var(--color-fg-muted)] transition-colors hover:text-[var(--color-fg)]">
              <ChevronRight className="h-3 w-3 rotate-180" />
              {back.label}
            </Link>
          ) : (
            <button type="button" onClick={back.onClick} className="inline-flex items-center gap-1 text-xs text-[var(--color-fg-muted)] transition-colors hover:text-[var(--color-fg)]">
              <ChevronRight className="h-3 w-3 rotate-180" />
              {back.label}
            </button>
          )}
        </div>
      )}
      {/* The crumb's line box (16px), so a title under an eyebrow sits where a title under a breadcrumb does. */}
      {eyebrow && <div className="mono-label leading-4 text-[var(--color-fg-subtle)]">{eyebrow}</div>}

      <div className="flex flex-wrap items-start justify-between gap-x-6 gap-y-3">
        <div className="min-w-0 flex-1 basis-64 space-y-1">
          <div className="flex min-h-9 min-w-0 flex-wrap items-center gap-x-2.5 gap-y-1">
            <Heading
              className={cn(
                'min-w-0 truncate font-medium tracking-[-0.025em] text-[var(--color-fg)]',
                level === 'page' ? 'text-[1.5rem] leading-tight' : 'text-lg',
              )}
            >
              {title}
            </Heading>
            {meta}
          </div>
          {description && <p className="max-w-3xl text-sm text-[var(--color-fg-muted)]">{description}</p>}
        </div>
        {actions && (
          <div className="flex min-w-0 flex-wrap items-center gap-2">{actions}</div>
        )}
      </div>
    </div>
  );
}

export function Breadcrumb({ items }: { items: Crumb[] }) {
  const { t } = useTranslation();
  return (
    <nav className="flex items-center text-xs" aria-label={t('common.breadcrumb')}>
      <ol className="flex flex-wrap items-center gap-1">
        {items.map((c, i) => (
          <li key={`${c.label}-${i}`} className="flex items-center gap-1">
            {c.to ? (
              <Link to={c.to} className="text-[var(--color-fg-muted)] transition-colors hover:text-[var(--color-fg)]">
                {c.label}
              </Link>
            ) : i === items.length - 1 ? (
              <span className="text-[var(--color-fg)]" aria-current="page">
                {c.label}
              </span>
            ) : (
              // A step without a page of its own (a module's area): context, not the current page.
              <span className="text-[var(--color-fg-muted)]">{c.label}</span>
            )}
            {i < items.length - 1 && <ChevronRight className="h-3 w-3 text-[var(--color-fg-subtle)]" />}
          </li>
        ))}
      </ol>
    </nav>
  );
}

/**
 * The heading of a section inside a page: a title one step below the page
 * title, an optional line under it, and actions on the right.
 */
export function SectionHeading({ title, description, actions, className }: { title: ReactNode; description?: ReactNode; actions?: ReactNode; className?: string }) {
  return (
    <div className={cn('flex flex-wrap items-end justify-between gap-x-4 gap-y-1', className)}>
      <div className="min-w-0 space-y-0.5">
        <h2 className="text-[0.9375rem] font-medium tracking-[-0.01em] text-[var(--color-fg)]">{title}</h2>
        {description && <p className="text-xs text-[var(--color-fg-muted)]">{description}</p>}
      </div>
      {actions && <div className="flex items-center gap-2">{actions}</div>}
    </div>
  );
}

/**
 * The compact empty state of the System panels: one line and, optionally, one
 * button. The resource screens use the richer `EmptyState` of
 * `layout/ResourceLayout`; this one draws the same frame around less.
 */
export function EmptyState({
  message,
  description,
  icon,
  action,
}: {
  message: string;
  description?: string;
  icon?: ElementType;
  action?: { label: string; onClick: () => void };
}) {
  return (
    <ResourceEmptyState
      icon={icon ?? Inbox}
      title={message}
      description={description}
      action={action ? (
        <Button variant="outline" size="sm" onClick={action.onClick}>
          {action.label}
        </Button>
      ) : undefined}
    />
  );
}

export function ErrorState({ message }: { message: string }) {
  return (
    <Alert variant="destructive">
      <AlertDescription className="text-[var(--color-fg)]">{message}</AlertDescription>
    </Alert>
  );
}
