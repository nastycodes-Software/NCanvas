import { Fragment, useEffect, useState } from 'react';
import { useTranslation } from '@/i18n/I18nProvider';
import { Pagination, SearchField, TableHeadRow, TableRow, TableShell, Td, Th, Toolbar, TOOLBAR_CONTROL } from '@/components/layout/ResourceLayout';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { StatusBadge } from '@/components/StatusBadge';
import { cn } from '@/lib/utils';
import { analyticsApi, formatCount, type EventsReport } from '../../../lib/analyticsApi';
import { formatMoney } from '../../../lib/money';
import { BarList } from '../charts';
import { Card, SectionSkeleton, countryName, useAnalytics, ReportError } from '../AnalyticsShared';

const TYPES = ['', 'pageview', 'event', 'behavior', 'commerce', 'form', 'error', 'leave'] as const;
const PAGE_SIZE = 50;

export default function EventsSection() {
  const { t } = useTranslation();
  const { websiteId, rangeQuery, locale, currency } = useAnalytics();
  const [report, setReport] = useState<EventsReport | null>(null);
  const [error, setError] = useState<string | null>(null);
  const [type, setType] = useState<string>('');
  const [name, setName] = useState('');
  const [page, setPage] = useState(1);
  const [expanded, setExpanded] = useState<number | null>(null);

  useEffect(() => {
    let cancelled = false;
    setError(null);
    const timer = window.setTimeout(() => {
      analyticsApi.events(websiteId, { ...rangeQuery, type: type || undefined, name: name.trim() || undefined, limit: PAGE_SIZE, offset: (page - 1) * PAGE_SIZE })
        .then((data) => { if (!cancelled) setReport(data); })
        .catch((e: Error) => { if (!cancelled) setError(e.message); });
    }, name ? 250 : 0);
    return () => { cancelled = true; window.clearTimeout(timer); };
  }, [websiteId, rangeQuery, type, name, page]);

  useEffect(() => { setPage(1); }, [rangeQuery, type, name]);

  if (error) return <ReportError message={error} />;
  if (!report) return <SectionSkeleton />;

  const time = (iso: string) => new Intl.DateTimeFormat(locale, { dateStyle: 'short', timeStyle: 'medium' }).format(new Date(iso));

  return (
    <div className="space-y-4">
      <Card title={t('web.analytics.events.custom')} description={t('web.analytics.events.custom_hint')}>
        <BarList rows={report.custom} value={(row) => row.events ?? 0} label={(row) => <span className="font-mono text-xs">{row.key}</span>} secondary={(row) => t('web.analytics.behavior.sessions_short', { count: row.sessions ?? 0 })} format={(v) => formatCount(v, locale)} onSelect={(row) => { setType('event'); setName(row.key); }} emptyLabel={t('web.analytics.events.no_custom')} limit={20} />
      </Card>

      <Card title={t('web.analytics.events.stream')} description={t('web.analytics.events.stream_hint')}>
        <Toolbar className="mb-3" right={<span className="text-xs text-[var(--color-fg-subtle)]">{t('common.count_of', { count: report.items.length, total: formatCount(report.total, locale) })}</span>}>
          <Select value={type || 'all'} onValueChange={(value) => setType(value === 'all' ? '' : value)}>
            <SelectTrigger className={cn(TOOLBAR_CONTROL, 'w-[10rem]')} aria-label={t('web.analytics.events.type')}><SelectValue /></SelectTrigger>
            <SelectContent>
              {TYPES.map((option) => <SelectItem key={option || 'all'} value={option || 'all'}>{option ? t(`web.analytics.event_type.${option}`) : t('web.analytics.events.all_types')}</SelectItem>)}
            </SelectContent>
          </Select>
          <SearchField value={name} onChange={setName} placeholder={t('web.analytics.events.filter_name')} />
        </Toolbar>
        {report.items.length === 0 ? (
          <p className="py-6 text-center text-xs text-[var(--color-fg-subtle)]">{t('web.analytics.empty.no_events')}</p>
        ) : (
          <>
            <TableShell>
              <TableHeadRow>
                <Th>{t('web.analytics.events.time')}</Th>
                <Th>{t('web.analytics.events.type')}</Th>
                <Th>{t('web.analytics.events.name')}</Th>
                <Th>{t('web.analytics.events.path')}</Th>
                <Th>{t('web.analytics.events.target')}</Th>
                <Th>{t('web.analytics.dimension.device')}</Th>
                <Th>{t('web.analytics.dimension.country')}</Th>
                <Th align="right">{t('web.analytics.events.value')}</Th>
              </TableHeadRow>
              <tbody>
                {report.items.map((row) => (
                  <Fragment key={row.id}>
                    <TableRow onClick={() => setExpanded(expanded === row.id ? null : row.id)} selected={expanded === row.id}>
                      <Td className="whitespace-nowrap font-mono text-xs">{time(row.occurred_at)}</Td>
                      <Td><StatusBadge status={row.type} label={t(`web.analytics.event_type.${row.type}`)} /></Td>
                      <Td>{row.name}</Td>
                      <Td className="font-mono text-xs">{row.path}</Td>
                      <Td className="max-w-[16rem] truncate text-xs text-[var(--color-fg-muted)]">{row.component ?? row.target ?? row.node_id ?? '—'}</Td>
                      <Td>{row.device ? t(`web.analytics.device.${row.device}`) : '—'}</Td>
                      <Td>{row.country ? countryName(row.country, locale) : '—'}</Td>
                      <Td align="right" className="tabular-nums">{row.revenue !== null ? formatMoney(row.revenue, currency, locale) : row.value !== null ? formatCount(row.value, locale) : '—'}</Td>
                    </TableRow>
                    {expanded === row.id && (
                      <tr className="bg-[var(--color-bg-subtle)]">
                        <td colSpan={8} className="px-3 py-2">
                          <dl className="grid gap-x-6 gap-y-1 text-xs sm:grid-cols-3">
                            {[['browser', row.browser], ['channel', row.channel], ['referrer', row.referrer_host], ['node_id', row.node_id], ['component', row.component], ['target', row.target], ['product_id', row.product_id], ['variant_id', row.variant_id], ['page_id', row.page_id]].map(([key, value]) => value ? (
                              <div key={key} className="flex gap-2"><dt className="text-[var(--color-fg-subtle)]">{t(`web.analytics.events.field.${key}`)}</dt><dd className="truncate font-mono text-[var(--color-fg)]">{value}</dd></div>
                            ) : null)}
                            {Object.entries(row.props).map(([key, value]) => (
                              <div key={key} className="flex gap-2"><dt className="text-[var(--color-fg-subtle)]">{key}</dt><dd className="truncate font-mono text-[var(--color-fg)]">{typeof value === 'string' ? value : JSON.stringify(value)}</dd></div>
                            ))}
                          </dl>
                        </td>
                      </tr>
                    )}
                  </Fragment>
                ))}
              </tbody>
            </TableShell>
            <Pagination page={page} pageSize={PAGE_SIZE} total={report.total} onPageChange={setPage} className="mt-3" />
          </>
        )}
      </Card>
    </div>
  );
}
