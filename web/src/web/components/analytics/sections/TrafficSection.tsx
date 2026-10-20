import { useEffect, useState } from 'react';
import { useTranslation } from '@/i18n/I18nProvider';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { analyticsApi, formatCount, formatRate, type DimensionRow, type TrafficReport } from '../../../lib/analyticsApi';
import { BarList, Distribution, DonutChart, TimeSeriesChart } from '../charts';
import { Card, SectionSkeleton, TwoColumns, countryName, useAnalytics, type AnalyticsQueryState, ReportError } from '../AnalyticsShared';

export default function TrafficSection() {
  const { t } = useTranslation();
  const { websiteId, rangeQuery, segmentBy, locale } = useAnalytics();
  const [report, setReport] = useState<TrafficReport | null>(null);
  const [error, setError] = useState<string | null>(null);

  useEffect(() => {
    let cancelled = false;
    setError(null);
    analyticsApi.traffic(websiteId, rangeQuery).then((data) => { if (!cancelled) setReport(data); }).catch((e: Error) => { if (!cancelled) setError(e.message); });
    return () => { cancelled = true; };
  }, [websiteId, rangeQuery]);

  if (error) return <ReportError message={error} />;
  if (!report) return <SectionSkeleton />;

  const count = (v: number) => formatCount(v, locale);
  const breakdown = (rows: DimensionRow[], dimension: keyof AnalyticsQueryState['segment'] | null, label: (row: DimensionRow) => string) => (
    <BarList
      rows={rows}
      value={(row) => row.sessions ?? 0}
      label={(row) => label(row)}
      secondary={(row) => row.sessions ? t('web.analytics.traffic.bounce_short', { rate: formatRate((row.bounces ?? 0) / (row.sessions ?? 1), 0, locale) }) : null}
      format={count}
      onSelect={dimension ? (row) => segmentBy(dimension, row.key) : undefined}
      emptyLabel={t('web.analytics.empty.no_sessions')}
      limit={25}
    />
  );
  const languageName = (code: string) => { try { return new Intl.DisplayNames([locale], { type: 'language' }).of(code) ?? code; } catch { return code; } };

  return (
    <div className="space-y-4">
      <Card title={t('web.analytics.traffic.sessions_over_time')}>
        <TimeSeriesChart rows={report.series} locale={locale} emptyLabel={t('web.analytics.empty.no_data_in_range')} metrics={[
          { key: 'sessions', label: t('web.analytics.metric.sessions') },
          { key: 'visitors', label: t('web.analytics.metric.visitors') },
        ]} />
      </Card>

      <TwoColumns>
        <Card title={t('web.analytics.traffic.channels')} description={t('web.analytics.traffic.channels_hint')}>
          {breakdown(report.channels, 'channel', (row) => t(`web.analytics.channel.${row.key}`))}
        </Card>
        <Card title={t('web.analytics.traffic.sources')}>
          <Tabs defaultValue="referrers">
            <TabsList>
              <TabsTrigger value="referrers">{t('web.analytics.traffic.referrers')}</TabsTrigger>
              <TabsTrigger value="campaigns">{t('web.analytics.traffic.campaigns')}</TabsTrigger>
              {report.sources.length > 0 && <TabsTrigger value="utm">{t('web.analytics.traffic.utm_sources')}</TabsTrigger>}
            </TabsList>
            <TabsContent value="referrers" className="pt-3">{breakdown(report.referrers, 'referrer', (row) => row.key === 'direct' ? t('web.analytics.channel.direct') : row.key)}</TabsContent>
            <TabsContent value="campaigns" className="pt-3">{breakdown(report.campaigns, 'campaign', (row) => row.key)}</TabsContent>
            <TabsContent value="utm" className="pt-3">{breakdown(report.sources, null, (row) => row.key)}</TabsContent>
          </Tabs>
        </Card>
      </TwoColumns>

      <TwoColumns>
        <Card title={t('web.analytics.traffic.countries')}>{breakdown(report.countries, 'country', (row) => countryName(row.key, locale))}</Card>
        <Card title={t('web.analytics.traffic.languages')}>{breakdown(report.languages, null, (row) => languageName(row.key))}</Card>
      </TwoColumns>

      <div className="grid gap-4 xl:grid-cols-3">
        <Card title={t('web.analytics.traffic.devices')}>
          <DonutChart slices={report.devices.map((row) => ({ label: t(`web.analytics.device.${row.key}`), value: row.sessions ?? 0 }))} emptyLabel={t('web.analytics.empty.no_sessions')} />
        </Card>
        <Card title={t('web.analytics.traffic.browsers')}>{breakdown(report.browsers, 'browser', (row) => row.key)}</Card>
        <Card title={t('web.analytics.traffic.os')}>{breakdown(report.os, null, (row) => row.key)}</Card>
      </div>

      {report.hours.length > 0 && (
        <Card title={t('web.analytics.traffic.by_hour')} description={t('web.analytics.traffic.by_hour_hint')}>
          <Distribution buckets={report.hours.map((h) => ({ label: h.hour % 3 === 0 ? `${h.hour}h` : '', value: h.pageviews, hint: t('web.analytics.traffic.hour_utc', { hour: h.hour }) }))} format={count} />
        </Card>
      )}
    </div>
  );
}
