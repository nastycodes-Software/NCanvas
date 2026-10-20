import { useCallback, useEffect, useState } from 'react';
import { Filter, Plus, Pencil, Trash2 } from 'lucide-react';
import { useTranslation } from '@/i18n/I18nProvider';
import { Button } from '@/components/ui/button';
import { toast } from '@/components/ui/sonner';
import { EmptyState } from '@/components/layout/ResourceLayout';
import { useConfirm } from '@/components/useConfirm';
import { analyticsApi, formatCount, formatRate, type Funnel, type FunnelsReport } from '../../../lib/analyticsApi';
import { FunnelSteps } from '../charts';
import { Card, SectionSkeleton, useAnalytics, ReportError } from '../AnalyticsShared';
import { FunnelDialog } from '../GoalDialogs';
import { errorMessage } from '@/i18n/errors';

export default function FunnelsSection() {
  const { t } = useTranslation();
  const { websiteId, rangeQuery, locale } = useAnalytics();
  const [report, setReport] = useState<FunnelsReport | null>(null);
  const [error, setError] = useState<string | null>(null);
  const [editing, setEditing] = useState<Funnel | null | 'new'>(null);
  const { confirm, dialog } = useConfirm();

  const load = useCallback(() => {
    setError(null);
    return analyticsApi.funnels(websiteId, rangeQuery).then(setReport).catch((e: Error) => setError(e.message));
  }, [websiteId, rangeQuery]);

  useEffect(() => { void load(); }, [load]);

  if (error) return <ReportError message={error} />;
  if (!report) return <SectionSkeleton />;

  const remove = async (funnel: Funnel) => {
    if (!(await confirm({ title: t('web.analytics.funnels.delete_title'), description: t('web.analytics.funnels.delete_description', { name: funnel.name }), variant: 'destructive', confirmLabel: t('common.delete') }))) return;
    try {
      await analyticsApi.deleteFunnel(websiteId, funnel.id);
      toast.success(t('web.analytics.funnels.deleted'));
      void load();
    } catch (e) {
      toast.error(errorMessage(e, t, { fallback: 'common.error' }));
    }
  };

  return (
    <div className="space-y-4">
      <div className="flex items-center justify-between gap-3">
        <p className="text-sm text-[var(--color-fg-muted)]">{t('web.analytics.funnels.intro')}</p>
        <Button size="sm" onClick={() => setEditing('new')}><Plus />{t('web.analytics.funnels.new')}</Button>
      </div>

      {report.funnels.length === 0 ? (
        <EmptyState icon={Filter} title={t('web.analytics.funnels.empty_title')} description={t('web.analytics.funnels.empty_description')} action={<Button size="sm" onClick={() => setEditing('new')}><Plus />{t('web.analytics.funnels.new')}</Button>} />
      ) : report.funnels.map((funnel) => (
        <Card
          key={funnel.id}
          title={funnel.name}
          description={t('web.analytics.funnels.summary', { entered: formatCount(funnel.report.entered, locale), completed: formatCount(funnel.report.completed, locale), rate: formatRate(funnel.report.entered > 0 ? funnel.report.completed / funnel.report.entered : 0, 1, locale), hours: funnel.window_hours })}
          actions={(
            <div className="flex gap-1">
              <Button variant="ghost" size="icon-sm" onClick={() => setEditing(funnel)} aria-label={t('common.edit')}><Pencil /></Button>
              <Button variant="ghost" size="icon-sm" onClick={() => void remove(funnel)} aria-label={t('common.delete')}><Trash2 /></Button>
            </div>
          )}
        >
          <FunnelSteps
            steps={funnel.report.steps}
            format={(v) => formatCount(v, locale)}
            rateLabel={(rate) => formatRate(rate, 0, locale)}
            dropLabel={(count) => t('web.analytics.funnels.drop_off', { count: formatCount(count, locale) })}
          />
        </Card>
      ))}

      <FunnelDialog
        websiteId={websiteId}
        open={editing !== null}
        funnel={editing === 'new' ? null : editing}
        onOpenChange={(open) => { if (!open) setEditing(null); }}
        onSaved={() => { setEditing(null); void load(); }}
      />
      {dialog}
    </div>
  );
}
