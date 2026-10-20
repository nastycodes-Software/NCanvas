import { useCallback, useEffect, useState } from 'react';
import { Pencil, Plus, Target, Trash2 } from 'lucide-react';
import { useTranslation } from '@/i18n/I18nProvider';
import { Button } from '@/components/ui/button';
import { toast } from '@/components/ui/sonner';
import { EmptyState, TableHeadRow, TableRow, TableShell, Td, Th } from '@/components/layout/ResourceLayout';
import { StatusBadge } from '@/components/StatusBadge';
import { useConfirm } from '@/components/useConfirm';
import { analyticsApi, formatCount, formatRate, type ConversionsReport, type Goal } from '../../../lib/analyticsApi';
import { formatMoney } from '../../../lib/money';
import { BarList, Sparkline, TimeSeriesChart } from '../charts';
import { Card, Kpi, KpiGrid, PagePath, SectionSkeleton, TwoColumns, countryName, useAnalytics, ReportError } from '../AnalyticsShared';
import { GoalDialog } from '../GoalDialogs';
import { errorMessage } from '@/i18n/errors';

export default function ConversionsSection() {
  const { t } = useTranslation();
  const { websiteId, rangeQuery, segmentBy, locale, currency } = useAnalytics();
  const [report, setReport] = useState<ConversionsReport | null>(null);
  const [goals, setGoals] = useState<Goal[]>([]);
  const [error, setError] = useState<string | null>(null);
  const [editing, setEditing] = useState<Goal | null | 'new'>(null);
  const { confirm, dialog } = useConfirm();

  const load = useCallback(() => {
    setError(null);
    return Promise.all([analyticsApi.conversions(websiteId, rangeQuery), analyticsApi.goals(websiteId)])
      .then(([data, defined]) => { setReport(data); setGoals(defined.goals); })
      .catch((e: Error) => setError(e.message));
  }, [websiteId, rangeQuery]);

  useEffect(() => { void load(); }, [load]);

  if (error) return <ReportError message={error} />;
  if (!report) return <SectionSkeleton />;

  const count = (v: number) => formatCount(v, locale);
  const remove = async (goal: Goal) => {
    if (!(await confirm({ title: t('web.analytics.goals.delete_title'), description: t('web.analytics.goals.delete_description', { name: goal.name }), variant: 'destructive', confirmLabel: t('common.delete') }))) return;
    try {
      await analyticsApi.deleteGoal(websiteId, goal.id);
      toast.success(t('web.analytics.goals.deleted'));
      void load();
    } catch (e) {
      toast.error(errorMessage(e, t, { fallback: 'common.error' }));
    }
  };
  const byId = new Map(goals.map((goal) => [goal.id, goal]));

  return (
    <div className="space-y-4">
      <KpiGrid>
        <Kpi label={t('web.analytics.metric.conversions')} value={report.totals.conversions} previous={report.previous.conversions} />
        <Kpi label={t('web.analytics.metric.conversion_rate')} value={report.totals.conversion_rate} previous={report.previous.conversion_rate} kind="rate" />
        <Kpi label={t('web.analytics.metric.sessions')} value={report.totals.sessions} previous={report.previous.sessions} />
        <Kpi label={t('web.analytics.conversions.goal_value')} value={report.goals.reduce((sum, goal) => sum + goal.value, 0)} kind="money" />
      </KpiGrid>

      <Card title={t('web.analytics.conversions.over_time')}>
        <TimeSeriesChart rows={report.series} locale={locale} emptyLabel={t('web.analytics.empty.no_conversions')} metrics={[
          { key: 'conversions', label: t('web.analytics.metric.conversions') },
          { key: 'sessions', label: t('web.analytics.metric.sessions'), axis: 'right' },
        ]} />
      </Card>

      <Card
        title={t('web.analytics.conversions.goals')}
        description={t('web.analytics.conversions.goals_hint')}
        actions={<Button size="sm" onClick={() => setEditing('new')}><Plus />{t('web.analytics.goals.new')}</Button>}
      >
        {report.goals.length === 0 ? (
          <EmptyState icon={Target} title={t('web.analytics.goals.empty_title')} description={t('web.analytics.goals.empty_description')} compact action={<Button size="sm" variant="outline" onClick={() => setEditing('new')}><Plus />{t('web.analytics.goals.new')}</Button>} />
        ) : (
          <TableShell>
            <TableHeadRow>
              <Th>{t('common.name')}</Th>
              <Th>{t('web.analytics.goals.type')}</Th>
              <Th align="right">{t('web.analytics.metric.conversions')}</Th>
              <Th align="right">{t('web.analytics.metric.conversion_rate')}</Th>
              <Th align="right">{t('web.analytics.goals.value')}</Th>
              <Th>{t('web.analytics.conversions.trend')}</Th>
              <Th />
            </TableHeadRow>
            <tbody>
              {report.goals.map((goal) => (
                <TableRow key={goal.id}>
                  <Td><span className="flex items-center gap-2">{goal.name}{!goal.active && <StatusBadge status="inactive" label={t('common.inactive')} />}</span></Td>
                  <Td className="text-[var(--color-fg-muted)]">{t(`web.analytics.goal_type.${goal.type}`)}</Td>
                  <Td align="right" className="tabular-nums">{count(goal.conversions)}</Td>
                  <Td align="right" className="tabular-nums">{formatRate(goal.rate, 2, locale)}</Td>
                  <Td align="right" className="tabular-nums">{goal.value ? formatMoney(goal.value, currency, locale) : '—'}</Td>
                  <Td><Sparkline values={goal.series.map((point) => point.conversions)} /></Td>
                  <Td align="right">
                    <div className="flex justify-end gap-1">
                      <Button variant="ghost" size="icon-xs" onClick={() => setEditing(byId.get(goal.id) ?? null)} aria-label={t('common.edit')} disabled={!byId.has(goal.id)}><Pencil /></Button>
                      <Button variant="ghost" size="icon-xs" onClick={() => { const defined = byId.get(goal.id); if (defined) void remove(defined); }} aria-label={t('common.delete')} disabled={!byId.has(goal.id)}><Trash2 /></Button>
                    </div>
                  </Td>
                </TableRow>
              ))}
            </tbody>
          </TableShell>
        )}
      </Card>

      <TwoColumns>
        <Card title={t('web.analytics.conversions.by_channel')}>
          <BarList rows={report.by_channel} value={(row) => row.conversions ?? 0} label={(row) => t(`web.analytics.channel.${row.key}`)} secondary={(row) => row.sessions ? formatRate((row.conversions ?? 0) / (row.sessions ?? 1), 1, locale) : null} format={count} onSelect={(row) => segmentBy('channel', row.key)} emptyLabel={t('web.analytics.empty.no_conversions')} />
        </Card>
        <Card title={t('web.analytics.conversions.by_landing')}>
          <BarList rows={report.by_landing} value={(row) => row.conversions ?? 0} label={(row) => <PagePath path={row.key} title={row.title} pageId={row.page_id} websiteId={websiteId} />} format={count} emptyLabel={t('web.analytics.empty.no_conversions')} />
        </Card>
        <Card title={t('web.analytics.conversions.by_campaign')}>
          <BarList rows={report.by_campaign} value={(row) => row.conversions ?? 0} label={(row) => row.key} format={count} onSelect={(row) => segmentBy('campaign', row.key)} emptyLabel={t('web.analytics.empty.no_conversions')} />
        </Card>
        <Card title={t('web.analytics.conversions.by_device')}>
          <BarList rows={report.by_device} value={(row) => row.conversions ?? 0} label={(row) => t(`web.analytics.device.${row.key}`)} secondary={(row) => row.key.length === 2 ? countryName(row.key, locale) : null} format={count} onSelect={(row) => segmentBy('device', row.key)} emptyLabel={t('web.analytics.empty.no_conversions')} />
        </Card>
      </TwoColumns>

      <GoalDialog websiteId={websiteId} open={editing !== null} goal={editing === 'new' ? null : editing} onOpenChange={(open) => { if (!open) setEditing(null); }} onSaved={() => { setEditing(null); void load(); }} />
      {dialog}
    </div>
  );
}
