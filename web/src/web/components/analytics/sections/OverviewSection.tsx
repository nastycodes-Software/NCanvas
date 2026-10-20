import { useEffect, useState } from 'react';
import { useNavigate } from 'react-router-dom';
import { useTranslation } from '@/i18n/I18nProvider';
import { analyticsApi, formatCount, type OverviewReport } from '../../../lib/analyticsApi';
import { formatMoney } from '../../../lib/money';
import { BarList, DonutChart, TimeSeriesChart } from '../charts';
import { Card, Kpi, KpiGrid, PagePath, SectionSkeleton, TwoColumns, countryName, useAnalytics, ReportError } from '../AnalyticsShared';

export default function OverviewSection() {
  const { t } = useTranslation();
  const navigate = useNavigate();
  const { websiteId, rangeQuery, query, segmentBy, locale, currency } = useAnalytics();
  const [report, setReport] = useState<OverviewReport | null>(null);
  const [error, setError] = useState<string | null>(null);
  const [previousSeries, setPreviousSeries] = useState<OverviewReport['series'] | null>(null);

  useEffect(() => {
    let cancelled = false;
    setError(null);
    analyticsApi.overview(websiteId, rangeQuery).then(async (data) => {
      if (cancelled) return;
      setReport(data);
      if (query.compare && !data.segmented) {
        try {
          const before = await analyticsApi.overview(websiteId, { ...rangeQuery, from: data.range.previous_from, to: data.range.previous_to });
          if (!cancelled) setPreviousSeries(before.series);
        } catch { if (!cancelled) setPreviousSeries(null); }
      } else {
        setPreviousSeries(null);
      }
    }).catch((e: Error) => { if (!cancelled) setError(e.message); });
    return () => { cancelled = true; };
  }, [websiteId, rangeQuery, query.compare]);

  if (error) return <ReportError message={error} />;
  if (!report) return <SectionSkeleton />;
  const { totals, previous } = report;

  return (
    <div className="space-y-4">
      <KpiGrid>
        <Kpi label={t('web.analytics.metric.visitors')} value={totals.visitors} previous={previous?.visitors} />
        <Kpi label={t('web.analytics.metric.sessions')} value={totals.sessions} previous={previous?.sessions} />
        <Kpi label={t('web.analytics.metric.pageviews')} value={totals.pageviews} previous={previous?.pageviews} />
        <Kpi label={t('web.analytics.metric.bounce_rate')} value={totals.bounce_rate} previous={previous?.bounce_rate} kind="rate" invert />
        <Kpi label={t('web.analytics.metric.avg_duration')} value={totals.avg_duration} previous={previous?.avg_duration} kind="duration" />
        <Kpi label={t('web.analytics.metric.pages_per_session')} value={totals.pages_per_session} previous={previous?.pages_per_session} kind="decimal" />
        <Kpi label={t('web.analytics.metric.conversions')} value={totals.conversions} previous={previous?.conversions} hint={t('web.analytics.metric.conversion_rate_hint', { rate: (totals.conversion_rate * 100).toFixed(1) })} />
        {report.has_commerce
          ? <Kpi label={t('web.analytics.metric.revenue')} value={totals.revenue} previous={previous?.revenue} kind="money" hint={t('web.analytics.metric.orders_hint', { count: totals.orders })} />
          : <Kpi label={t('web.analytics.metric.engagement_rate')} value={totals.engagement_rate} previous={previous?.engagement_rate} kind="rate" />}
      </KpiGrid>

      <Card title={t('web.analytics.overview.traffic_over_time')}>
        <TimeSeriesChart
          rows={report.series}
          previous={previousSeries}
          locale={locale}
          emptyLabel={t('web.analytics.empty.no_data_in_range')}
          metrics={[
            { key: 'visitors', label: t('web.analytics.metric.visitors') },
            { key: 'sessions', label: t('web.analytics.metric.sessions') },
            { key: 'pageviews', label: t('web.analytics.metric.pageviews') },
          ]}
        />
      </Card>

      <TwoColumns>
        <Card title={t('web.analytics.overview.top_pages')} actions={<button type="button" className="text-xs text-[var(--color-fg-muted)] hover:underline" onClick={() => navigate(`/web/${websiteId}/analytics/content`)}>{t('web.common.view_all')}</button>}>
          <BarList
            rows={report.top_pages}
            value={(row) => row.pageviews ?? 0}
            label={(row) => <PagePath path={row.key} title={row.title} pageId={row.page_id} websiteId={websiteId} />}
            format={(v) => formatCount(v, locale)}
            onSelect={(row) => segmentBy('page', row.key)}
            emptyLabel={t('web.analytics.empty.no_pageviews')}
          />
        </Card>
        <Card title={t('web.analytics.overview.top_referrers')} actions={<button type="button" className="text-xs text-[var(--color-fg-muted)] hover:underline" onClick={() => navigate(`/web/${websiteId}/analytics/traffic`)}>{t('web.common.view_all')}</button>}>
          <BarList
            rows={report.top_referrers}
            value={(row) => row.sessions ?? 0}
            label={(row) => row.key === 'direct' ? t('web.analytics.channel.direct') : row.key}
            format={(v) => formatCount(v, locale)}
            onSelect={(row) => segmentBy('referrer', row.key)}
            emptyLabel={t('web.analytics.empty.no_sessions')}
          />
        </Card>
      </TwoColumns>

      <div className="grid gap-4 xl:grid-cols-3">
        <Card title={t('web.analytics.overview.channels')}>
          <BarList rows={report.channels} value={(row) => row.sessions ?? 0} label={(row) => t(`web.analytics.channel.${row.key}`)} format={(v) => formatCount(v, locale)} onSelect={(row) => segmentBy('channel', row.key)} emptyLabel={t('web.analytics.empty.no_sessions')} />
        </Card>
        <Card title={t('web.analytics.overview.devices')}>
          <DonutChart slices={report.devices.map((row) => ({ label: t(`web.analytics.device.${row.key}`), value: row.sessions ?? 0 }))} emptyLabel={t('web.analytics.empty.no_sessions')} />
        </Card>
        <Card title={t('web.analytics.overview.countries')}>
          <BarList rows={report.countries} value={(row) => row.sessions ?? 0} label={(row) => countryName(row.key, locale)} format={(v) => formatCount(v, locale)} onSelect={(row) => segmentBy('country', row.key)} emptyLabel={t('web.analytics.empty.no_sessions')} />
        </Card>
      </div>

      {report.goals.length > 0 && (
        <Card title={t('web.analytics.overview.goals')}>
          <BarList rows={report.goals} value={(row) => row.conversions ?? 0} label={(row) => row.name ?? row.key} secondary={(row) => row.value ? formatMoney(row.value, currency, locale) : null} format={(v) => formatCount(v, locale)} emptyLabel={t('web.analytics.empty.no_conversions')} />
        </Card>
      )}
    </div>
  );
}
