import { useEffect, useState } from 'react';
import { useTranslation } from '@/i18n/I18nProvider';
import { TableHeadRow, TableRow, TableShell, Td, Th } from '@/components/layout/ResourceLayout';
import { StatusBadge } from '@/components/StatusBadge';
import { analyticsApi, formatCount, type RealtimeReport } from '../../../lib/analyticsApi';
import { formatMoney } from '../../../lib/money';
import { BarList, Distribution } from '../charts';
import { Card, KpiGrid, SectionSkeleton, TwoColumns, countryName, useAnalytics, ReportError } from '../AnalyticsShared';

const REFRESH_MS = 10_000;

export default function RealtimeSection() {
  const { t } = useTranslation();
  const { websiteId, query, locale, currency } = useAnalytics();
  const [report, setReport] = useState<RealtimeReport | null>(null);
  const [error, setError] = useState<string | null>(null);

  useEffect(() => {
    let cancelled = false;
    const load = () => analyticsApi.realtime(websiteId, query.environment)
      .then((data) => { if (!cancelled) { setReport(data); setError(null); } })
      .catch((e: Error) => { if (!cancelled) setError(e.message); });
    void load();
    const timer = window.setInterval(() => { if (document.visibilityState === 'visible') void load(); }, REFRESH_MS);
    return () => { cancelled = true; window.clearInterval(timer); };
  }, [websiteId, query.environment]);

  if (error) return <ReportError message={error} />;
  if (!report) return <SectionSkeleton />;

  const tile = (label: string, value: number, hint?: string) => (
    <div className="rounded-lg border border-[var(--color-border)] bg-[var(--color-bg)] px-4 py-3">
      <div className="mono-label text-[var(--color-fg-subtle)]">{label}</div>
      <div className="mt-2 text-2xl font-semibold tabular-nums tracking-tight text-[var(--color-fg)]">{formatCount(value, locale)}</div>
      {hint && <div className="mt-1 text-xs text-[var(--color-fg-muted)]">{hint}</div>}
    </div>
  );
  const activeHint = report.active_minutes ? t('web.analytics.realtime.active_hint', { minutes: report.active_minutes }) : undefined;
  // The minutes arrive in UTC without saying so.
  const minute = (utc: string) => new Intl.DateTimeFormat(locale, { hour: '2-digit', minute: '2-digit', hourCycle: 'h23' }).format(new Date(`${utc}:00Z`));
  const time = (iso: string) => new Intl.DateTimeFormat(locale, { hour: '2-digit', minute: '2-digit', second: '2-digit' }).format(new Date(iso));

  return (
    <div className="space-y-4">
      <KpiGrid>
        {tile(t('web.analytics.realtime.active_visitors'), report.active_visitors, activeHint)}
        {tile(t('web.analytics.realtime.active_sessions'), report.active_sessions, activeHint)}
        {tile(t('web.analytics.realtime.pageviews_30m'), report.per_minute.reduce((sum, m) => sum + m.pageviews, 0))}
        <div className="rounded-lg border border-[var(--color-border)] bg-[var(--color-bg)] px-4 py-3">
          <div className="mono-label text-[var(--color-fg-subtle)]">{t('web.analytics.realtime.as_of')}</div>
          <div className="mt-2 text-sm text-[var(--color-fg)]">{time(report.as_of)}</div>
          <div className="mt-1 text-xs text-[var(--color-fg-muted)]">{t('web.analytics.realtime.refreshes', { seconds: REFRESH_MS / 1000 })}</div>
        </div>
      </KpiGrid>

      <Card title={t('web.analytics.realtime.per_minute')}>
        <Distribution buckets={report.per_minute.map((m) => ({ label: minute(m.minute), value: m.pageviews, hint: minute(m.minute) }))} height={120} />
      </Card>

      <TwoColumns>
        <Card title={t('web.analytics.realtime.pages_now')}>
          <BarList rows={report.pages} value={(row) => row.sessions} label={(row) => <span className="font-mono text-xs">{row.key}</span>} format={(v) => formatCount(v, locale)} emptyLabel={t('web.analytics.realtime.nobody')} />
        </Card>
        <Card title={t('web.analytics.realtime.referrers_now')}>
          <BarList rows={report.referrers} value={(row) => row.sessions} label={(row) => row.key === 'direct' ? t('web.analytics.channel.direct') : row.key} format={(v) => formatCount(v, locale)} emptyLabel={t('web.analytics.realtime.nobody')} />
        </Card>
      </TwoColumns>

      <Card title={t('web.analytics.realtime.recent_events')}>
        {report.recent.length === 0 ? (
          <p className="py-4 text-center text-xs text-[var(--color-fg-subtle)]">{t('web.analytics.realtime.nobody')}</p>
        ) : (
          <TableShell>
            <TableHeadRow>
              <Th>{t('web.analytics.events.time')}</Th>
              <Th>{t('web.analytics.events.type')}</Th>
              <Th>{t('web.analytics.events.name')}</Th>
              <Th>{t('web.analytics.events.path')}</Th>
              <Th>{t('web.analytics.dimension.device')}</Th>
              <Th>{t('web.analytics.dimension.country')}</Th>
              <Th align="right">{t('web.analytics.events.value')}</Th>
            </TableHeadRow>
            <tbody>
              {report.recent.map((row, index) => (
                <TableRow key={index}>
                  <Td className="font-mono text-xs">{time(row.at)}</Td>
                  <Td><StatusBadge status={row.type} label={t(`web.analytics.event_type.${row.type}`)} /></Td>
                  <Td>{row.name}</Td>
                  <Td className="font-mono text-xs">{row.path}</Td>
                  <Td>{row.device ? t(`web.analytics.device.${row.device}`) : '—'}</Td>
                  <Td>{row.country ? countryName(row.country, locale) : '—'}</Td>
                  <Td align="right" className="tabular-nums">{row.revenue !== null ? formatMoney(row.revenue, currency, locale) : row.value !== null ? formatCount(row.value, locale) : '—'}</Td>
                </TableRow>
              ))}
            </tbody>
          </TableShell>
        )}
      </Card>
    </div>
  );
}
