import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { useTranslation } from '@/i18n/I18nProvider';
import { TableHeadRow, TableRow, TableShell, Td, Th } from '@/components/layout/ResourceLayout';
import { analyticsApi, formatCount, formatRate, type BehaviorReport } from '../../../lib/analyticsApi';
import { BarList, Distribution } from '../charts';
import { Card, Kpi, KpiGrid, PagePath, SectionSkeleton, TwoColumns, useAnalytics, ReportError } from '../AnalyticsShared';

export default function BehaviorSection() {
  const { t } = useTranslation();
  const { websiteId, rangeQuery, locale } = useAnalytics();
  const [report, setReport] = useState<BehaviorReport | null>(null);
  const [error, setError] = useState<string | null>(null);

  useEffect(() => {
    let cancelled = false;
    setError(null);
    analyticsApi.behavior(websiteId, rangeQuery).then((data) => { if (!cancelled) setReport(data); }).catch((e: Error) => { if (!cancelled) setError(e.message); });
    return () => { cancelled = true; };
  }, [websiteId, rangeQuery]);

  if (error) return <ReportError message={error} />;
  if (!report) return <SectionSkeleton />;

  const count = (v: number) => formatCount(v, locale);
  const total = (name: string) => report.totals[name]?.events ?? 0;
  const reachedTop = report.scroll_depth.length ? Math.max(1, ...report.scroll_depth.map((s) => s.reached)) : 1;

  return (
    <div className="space-y-4">
      <KpiGrid>
        <Kpi label={t('web.analytics.behavior.clicks')} value={total('click')} />
        <Kpi label={t('web.analytics.behavior.cta_clicks')} value={total('cta_click')} />
        <Kpi label={t('web.analytics.behavior.rage_clicks')} value={total('rage_click')} invert />
        <Kpi label={t('web.analytics.behavior.dead_clicks')} value={total('dead_click')} invert />
      </KpiGrid>

      <TwoColumns>
        <Card title={t('web.analytics.behavior.scroll_depth')} description={t('web.analytics.behavior.scroll_depth_hint')}>
          <Distribution buckets={report.scroll_depth.map((s) => ({ label: `${s.depth}%`, value: s.reached, hint: t('web.analytics.behavior.reached_depth', { depth: s.depth, share: formatRate(s.reached / reachedTop, 0, locale) }) }))} format={count} height={140} />
        </Card>
        <Card title={t('web.analytics.behavior.ctas')} description={t('web.analytics.behavior.ctas_hint')}>
          <BarList
            rows={report.ctas}
            value={(row) => row.events}
            label={(row) => <span>{row.component || t('web.analytics.behavior.unnamed_cta')}<span className="ml-1.5 font-mono text-xs text-[var(--color-fg-subtle)]">{row.path}</span></span>}
            secondary={(row) => t('web.analytics.behavior.sessions_short', { count: row.sessions })}
            format={count}
            emptyLabel={t('web.analytics.empty.no_events')}
            limit={20}
          />
        </Card>
      </TwoColumns>

      <Card title={t('web.analytics.behavior.forms')} description={t('web.analytics.behavior.forms_hint')}>
        {report.forms.length === 0 ? (
          <p className="py-4 text-center text-xs text-[var(--color-fg-subtle)]">{t('web.analytics.empty.no_events')}</p>
        ) : (
          <TableShell>
            <TableHeadRow>
              <Th>{t('web.analytics.behavior.form')}</Th>
              <Th align="right">{t('web.analytics.behavior.form_starts')}</Th>
              <Th align="right">{t('web.analytics.behavior.form_submits')}</Th>
              <Th align="right">{t('web.analytics.behavior.form_errors')}</Th>
              <Th align="right">{t('web.analytics.behavior.completion_rate')}</Th>
            </TableHeadRow>
            <tbody>
              {report.forms.map((form) => (
                <TableRow key={form.form_id}>
                  <Td><Link to={`/web/forms/${form.form_id}/studio`} className="hover:underline">{form.name ?? form.form_id}</Link></Td>
                  <Td align="right" className="tabular-nums">{count(form.form_start)}</Td>
                  <Td align="right" className="tabular-nums">{count(form.form_submit)}</Td>
                  <Td align="right" className="tabular-nums">{count(form.form_error)}</Td>
                  <Td align="right" className="tabular-nums">{formatRate(form.completion_rate, 0, locale)}</Td>
                </TableRow>
              ))}
            </tbody>
          </TableShell>
        )}
      </Card>

      <TwoColumns>
        <Card title={t('web.analytics.behavior.frustration')} description={t('web.analytics.behavior.frustration_hint')}>
          <BarList
            rows={report.frustration}
            value={(row) => row.rage_clicks + row.dead_clicks}
            label={(row) => <PagePath path={row.key} title={row.title} websiteId={websiteId} />}
            secondary={(row) => `${t('web.analytics.behavior.rage_short', { count: row.rage_clicks })} · ${t('web.analytics.behavior.dead_short', { count: row.dead_clicks })}`}
            format={count}
            emptyLabel={t('web.analytics.behavior.no_frustration')}
            limit={15}
          />
        </Card>
        <Card title={t('web.analytics.behavior.paths')} description={t('web.analytics.behavior.paths_hint')}>
          <BarList
            rows={report.paths}
            value={(row) => row.sessions}
            label={(row) => <span className="font-mono text-xs">{row.from} <span className="text-[var(--color-fg-subtle)]">→</span> {row.to}</span>}
            format={count}
            emptyLabel={t('web.analytics.empty.no_sessions')}
            limit={20}
          />
        </Card>
      </TwoColumns>
    </div>
  );
}
