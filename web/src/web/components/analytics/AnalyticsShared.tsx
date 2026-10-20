/**
 * What every analytics section shares: the range it reports on, the
 * website's environment and segment, and the small pieces of chrome —
 * a KPI tile with its change, a card, a section heading.
 */
import { createContext, useContext, type ReactNode } from 'react';
import { Link } from 'react-router-dom';
import { cn } from '@/lib/utils';
import { useTranslation } from '@/i18n/I18nProvider';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Input } from '@/components/ui/input';
import { Button } from '@/components/ui/button';
import { AlertTriangle, X } from 'lucide-react';
import { ResourceError, TOOLBAR_CONTROL, Toolbar } from '@/components/layout/ResourceLayout';
import type { AnalyticsEnvironment, RangeQuery } from '../../lib/analyticsApi';
import { change, formatCount, formatDuration, formatRate } from '../../lib/analyticsApi';
import { formatMoney } from '../../lib/money';
import { Delta } from './charts';

export type Period = '7d' | '30d' | '90d' | '12m' | 'custom';

export interface AnalyticsQueryState {
  period: Period;
  from: string;
  to: string;
  environment: AnalyticsEnvironment;
  compare: boolean;
  segment: Partial<Record<'device' | 'country' | 'channel' | 'campaign' | 'referrer' | 'page' | 'browser', string>>;
}

export interface AnalyticsContextValue {
  websiteId: string;
  query: AnalyticsQueryState;
  setQuery: (patch: Partial<AnalyticsQueryState>) => void;
  /** Adds a segment dimension, so a click on a row narrows every report. */
  segmentBy: (dimension: keyof AnalyticsQueryState['segment'], value: string) => void;
  currency: string;
  locale: string;
  rangeQuery: RangeQuery;
}

export const AnalyticsContext = createContext<AnalyticsContextValue | null>(null);

export function useAnalytics(): AnalyticsContextValue {
  const value = useContext(AnalyticsContext);
  if (!value) throw new Error('useAnalytics must be used within AnalyticsPage');
  return value;
}

function isoDay(date: Date): string {
  return date.toISOString().slice(0, 10);
}

/** The from/to a period stands for, as of today. */
export function periodRange(period: Exclude<Period, 'custom'>): { from: string; to: string } {
  const today = new Date();
  today.setUTCHours(0, 0, 0, 0);
  const from = new Date(today);
  if (period === '7d') from.setUTCDate(from.getUTCDate() - 6);
  else if (period === '30d') from.setUTCDate(from.getUTCDate() - 29);
  else if (period === '90d') from.setUTCDate(from.getUTCDate() - 89);
  else from.setUTCMonth(from.getUTCMonth() - 12);
  return { from: isoDay(from), to: isoDay(today) };
}

export function rangeQueryOf(query: AnalyticsQueryState): RangeQuery {
  return { from: query.from, to: query.to, environment: query.environment, ...query.segment };
}

export function RangeToolbar() {
  const { t } = useTranslation();
  const { query, setQuery, segmentBy } = useAnalytics();
  const segments = Object.entries(query.segment).filter(([, value]) => value);
  return (
    <div className="flex flex-col gap-2">
      <Toolbar
        right={(
          <label className="flex items-center gap-2 text-xs text-[var(--color-fg-muted)]">
            <input type="checkbox" className="h-3.5 w-3.5 accent-[var(--color-accent)]" checked={query.compare} onChange={(event) => setQuery({ compare: event.target.checked })} />
            {t('web.analytics.range.compare')}
          </label>
        )}
      >
        <Select value={query.period} onValueChange={(value) => {
          const period = value as Period;
          if (period === 'custom') setQuery({ period });
          else setQuery({ period, ...periodRange(period) });
        }}>
          <SelectTrigger className={cn(TOOLBAR_CONTROL, 'w-[10rem]')} aria-label={t('web.analytics.range.period')}><SelectValue /></SelectTrigger>
          <SelectContent>
            <SelectItem value="7d">{t('web.analytics.range.last_7_days')}</SelectItem>
            <SelectItem value="30d">{t('web.analytics.range.last_30_days')}</SelectItem>
            <SelectItem value="90d">{t('web.analytics.range.last_90_days')}</SelectItem>
            <SelectItem value="12m">{t('web.analytics.range.last_12_months')}</SelectItem>
            <SelectItem value="custom">{t('web.analytics.range.custom')}</SelectItem>
          </SelectContent>
        </Select>
        {query.period === 'custom' && (
          <>
            <Input type="date" className={cn(TOOLBAR_CONTROL, 'w-[9.5rem]')} value={query.from} max={query.to} onChange={(event) => setQuery({ from: event.target.value })} aria-label={t('web.analytics.range.from')} />
            <Input type="date" className={cn(TOOLBAR_CONTROL, 'w-[9.5rem]')} value={query.to} min={query.from} onChange={(event) => setQuery({ to: event.target.value })} aria-label={t('web.analytics.range.to')} />
          </>
        )}
        <Select value={query.environment} onValueChange={(value) => setQuery({ environment: value as AnalyticsEnvironment })}>
          <SelectTrigger className={cn(TOOLBAR_CONTROL, 'w-[9rem]')} aria-label={t('web.analytics.range.environment')}><SelectValue /></SelectTrigger>
          <SelectContent>
            <SelectItem value="production">{t('web.analytics.environment.production')}</SelectItem>
            <SelectItem value="staging">{t('web.analytics.environment.staging')}</SelectItem>
            <SelectItem value="preview">{t('web.analytics.environment.preview')}</SelectItem>
          </SelectContent>
        </Select>
      </Toolbar>
      {segments.length > 0 && (
        <div className="flex flex-wrap items-center gap-1.5 text-xs">
          <span className="text-[var(--color-fg-subtle)]">{t('web.analytics.range.segment')}</span>
          {segments.map(([dimension, value]) => (
            <span key={dimension} className="inline-flex items-center gap-1 rounded-sm border border-[var(--color-border)] bg-[var(--color-bg-subtle)] px-1.5 py-0.5 text-[var(--color-fg)]">
              <span className="text-[var(--color-fg-subtle)]">{t(`web.analytics.dimension.${dimension}`)}:</span> {value}
              <button type="button" className="ml-0.5 text-[var(--color-fg-subtle)] hover:text-[var(--color-fg)]" onClick={() => segmentBy(dimension as keyof AnalyticsQueryState['segment'], '')} aria-label={t('common.remove')}><X className="h-3 w-3" /></button>
            </span>
          ))}
          <Button variant="ghost" size="xs" onClick={() => setQuery({ segment: {} })}>{t('web.analytics.range.clear_segment')}</Button>
        </div>
      )}
    </div>
  );
}

/** A number of the report, its label and its change against the previous period. */
export function Kpi({
  label,
  value,
  previous,
  kind = 'count',
  invert = false,
  hint,
  className,
}: {
  label: string;
  value: number | null | undefined;
  previous?: number | null;
  kind?: 'count' | 'rate' | 'duration' | 'money' | 'decimal';
  /** A drop is good — bounce rate, abandonment. */
  invert?: boolean;
  hint?: ReactNode;
  className?: string;
}) {
  const { currency, locale, query } = useAnalytics();
  const formatted = value === null || value === undefined ? '—'
    : kind === 'rate' ? formatRate(value, 1, locale)
      : kind === 'duration' ? formatDuration(value)
        : kind === 'money' ? formatMoney(value, currency, locale)
          : kind === 'decimal' ? new Intl.NumberFormat(locale, { maximumFractionDigits: 2 }).format(value)
            : formatCount(value, locale);
  const delta = query.compare && value !== null && value !== undefined ? change(value, previous) : null;
  return (
    <div className={cn('rounded-lg border border-[var(--color-border)] bg-[var(--color-bg)] px-4 py-3', className)}>
      <div className="mono-label text-[var(--color-fg-subtle)]">{label}</div>
      <div className="mt-2 flex items-baseline justify-between gap-2">
        <span className="text-2xl font-semibold tabular-nums tracking-tight text-[var(--color-fg)]">{formatted}</span>
        {query.compare && <Delta value={delta} invert={invert} />}
      </div>
      {hint && <div className="mt-1 truncate text-xs text-[var(--color-fg-muted)]">{hint}</div>}
    </div>
  );
}

export function Card({ title, description, actions, children, className }: { title?: ReactNode; description?: ReactNode; actions?: ReactNode; children: ReactNode; className?: string }) {
  return (
    <section className={cn('rounded-lg border border-[var(--color-border)] bg-[var(--color-bg)]', className)}>
      {(title || actions) && (
        <header className="flex items-start justify-between gap-3 border-b border-[var(--color-border-subtle)] px-4 py-3">
          <div className="min-w-0">
            {title && <h3 className="text-sm font-medium text-[var(--color-fg)]">{title}</h3>}
            {description && <p className="mt-0.5 text-xs text-[var(--color-fg-muted)]">{description}</p>}
          </div>
          {actions && <div className="shrink-0">{actions}</div>}
        </header>
      )}
      <div className="p-4">{children}</div>
    </section>
  );
}

export function KpiGrid({ children, className }: { children: ReactNode; className?: string }) {
  return <div className={cn('grid gap-3 sm:grid-cols-2 xl:grid-cols-4', className)}>{children}</div>;
}

export function TwoColumns({ children, className }: { children: ReactNode; className?: string }) {
  return <div className={cn('grid gap-4 xl:grid-cols-2', className)}>{children}</div>;
}

/** The loading state of a section: the KPI row and a chart, blocked out. */
export function SectionSkeleton() {
  return (
    <div className="space-y-4 animate-pulse">
      <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        {[0, 1, 2, 3].map((i) => <div key={i} className="h-20 rounded-lg bg-[var(--color-bg-subtle)]" />)}
      </div>
      <div className="h-56 rounded-lg bg-[var(--color-bg-subtle)]" />
      <div className="grid gap-4 xl:grid-cols-2">
        <div className="h-48 rounded-lg bg-[var(--color-bg-subtle)]" />
        <div className="h-48 rounded-lg bg-[var(--color-bg-subtle)]" />
      </div>
    </div>
  );
}

/** A report that could not be read. */
export function ReportError({ message, onRetry }: { message: string; onRetry?: () => void }) {
  const { t } = useTranslation();
  return <ResourceError icon={AlertTriangle} title={t('web.analytics.errors.report_failed')} message={message} onRetry={onRetry} />;
}

/** A page path, linked to its Builder when the page is an NCanvas page. */
export function PagePath({ path, title, pageId, websiteId }: { path: string; title?: string | null; pageId?: string | null; websiteId: string }) {
  const text = title ? <><span>{title}</span><span className="ml-1.5 font-mono text-xs text-[var(--color-fg-subtle)]">{path}</span></> : <span className="font-mono text-xs">{path}</span>;
  return pageId ? <Link to={`/web/${websiteId}/builder/${pageId}`} className="hover:underline">{text}</Link> : <>{text}</>;
}

export function countryName(code: string, locale: string): string {
  if (!code || code.length !== 2) return code || '—';
  try {
    return new Intl.DisplayNames([locale], { type: 'region' }).of(code.toUpperCase()) ?? code;
  } catch {
    return code;
  }
}
