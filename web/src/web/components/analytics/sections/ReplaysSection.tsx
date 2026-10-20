import { useCallback, useEffect, useState } from 'react';
import { useNavigate, useParams } from 'react-router-dom';
import { ArrowLeft, Trash2, Video } from 'lucide-react';
import { useTranslation } from '@/i18n/I18nProvider';
import { Button } from '@/components/ui/button';
import { toast } from '@/components/ui/sonner';
import { EmptyState, KeyValueList, Pagination, TableHeadRow, TableRow, TableShell, Td, Th, Toolbar } from '@/components/layout/ResourceLayout';
import { StatusBadge } from '@/components/StatusBadge';
import { useConfirm } from '@/components/useConfirm';
import { analyticsApi, formatCount, formatDuration, type ReplayDetail, type ReplaySummary } from '../../../lib/analyticsApi';
import { formatMoney } from '../../../lib/money';
import { ReplayPlayer } from '../ReplayPlayer';
import { Card, SectionSkeleton, countryName, useAnalytics, ReportError } from '../AnalyticsShared';
import { errorMessage } from '@/i18n/errors';

const PAGE_SIZE = 25;

function ReplayDetailView({ id, onBack }: { id: string; onBack: () => void }) {
  const { t } = useTranslation();
  const { websiteId, locale, currency } = useAnalytics();
  const [replay, setReplay] = useState<ReplayDetail | null>(null);
  const [error, setError] = useState<string | null>(null);

  useEffect(() => {
    let cancelled = false;
    analyticsApi.replay(websiteId, id).then((data) => { if (!cancelled) setReplay(data.replay); }).catch((e: Error) => { if (!cancelled) setError(e.message); });
    return () => { cancelled = true; };
  }, [websiteId, id]);

  if (error) return <ReportError message={error} onRetry={onBack} />;
  if (!replay) return <SectionSkeleton />;
  const at = (iso: string) => new Intl.DateTimeFormat(locale, { dateStyle: 'medium', timeStyle: 'short' }).format(new Date(iso));

  return (
    <div className="space-y-4">
      <Button variant="ghost" size="sm" onClick={onBack}><ArrowLeft />{t('web.analytics.replays.back')}</Button>
      <div className="grid gap-4 xl:grid-cols-[1fr_18rem]">
        <ReplayPlayer replay={replay} />
        <div className="space-y-4">
          <Card title={t('web.analytics.replays.session')}>
            <KeyValueList items={[
              { label: t('web.analytics.replays.started'), value: at(replay.started_at) },
              { label: t('web.analytics.replays.duration'), value: formatDuration(replay.duration_seconds) },
              { label: t('web.analytics.replays.pages'), value: formatCount(replay.pages, locale) },
              { label: t('web.analytics.dimension.device'), value: replay.device ? t(`web.analytics.device.${replay.device}`) : '—' },
              { label: t('web.analytics.traffic.browsers'), value: replay.browser ?? '—' },
              { label: t('web.analytics.dimension.country'), value: replay.country ? countryName(replay.country, locale) : '—' },
              { label: t('web.analytics.dimension.channel'), value: replay.channel ? t(`web.analytics.channel.${replay.channel}`) : '—' },
              { label: t('web.analytics.replays.landing'), value: replay.landing_path, mono: true },
              { label: t('web.analytics.replays.converted'), value: replay.converted ? (replay.revenue ? formatMoney(replay.revenue, currency, locale) : t('common.yes')) : t('common.no') },
            ]} />
          </Card>
          <Card title={t('web.analytics.replays.events')}>
            <ol className="max-h-80 space-y-1 overflow-y-auto text-xs">
              {replay.events.map((event, index) => (
                <li key={index} className="flex items-center justify-between gap-2">
                  <span className="truncate"><StatusBadge status={event.type} label={t(`web.analytics.event_type.${event.type}`)} dot={false} className="mr-1.5" />{event.name}</span>
                  <span className="shrink-0 font-mono text-[var(--color-fg-subtle)]">{event.path}</span>
                </li>
              ))}
              {replay.events.length === 0 && <li className="text-[var(--color-fg-subtle)]">{t('web.analytics.empty.no_events')}</li>}
            </ol>
          </Card>
        </div>
      </div>
    </div>
  );
}

export default function ReplaysSection() {
  const { t } = useTranslation();
  const navigate = useNavigate();
  const { itemId } = useParams<{ itemId?: string }>();
  const { websiteId, query, locale, currency } = useAnalytics();
  const [items, setItems] = useState<ReplaySummary[] | null>(null);
  const [total, setTotal] = useState(0);
  const [page, setPage] = useState(1);
  const [converted, setConverted] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const { confirm, dialog } = useConfirm();

  const load = useCallback(() => {
    setError(null);
    return analyticsApi.replays(websiteId, { from: query.from, to: query.to, environment: query.environment, device: query.segment.device, page, limit: PAGE_SIZE, converted: converted ? '1' : undefined })
      .then((data) => { setItems(data.items); setTotal(data.total); })
      .catch((e: Error) => setError(e.message));
  }, [websiteId, query.from, query.to, query.environment, query.segment.device, page, converted]);

  useEffect(() => { void load(); }, [load]);

  if (itemId) return <ReplayDetailView id={itemId} onBack={() => navigate(`/web/${websiteId}/analytics/replays`)} />;
  if (error) return <ReportError message={error} onRetry={() => void load()} />;
  if (!items) return <SectionSkeleton />;

  const remove = async (replay: ReplaySummary) => {
    if (!(await confirm({ title: t('web.analytics.replays.delete_title'), description: t('web.analytics.replays.delete_description'), variant: 'destructive', confirmLabel: t('common.delete') }))) return;
    try {
      await analyticsApi.deleteReplay(websiteId, replay.id);
      toast.success(t('web.analytics.replays.deleted'));
      void load();
    } catch (e) {
      toast.error(errorMessage(e, t, { fallback: 'common.error' }));
    }
  };
  const at = (iso: string) => new Intl.DateTimeFormat(locale, { dateStyle: 'short', timeStyle: 'short' }).format(new Date(iso));

  return (
    <div className="space-y-4">
      <Toolbar right={<span className="text-xs text-[var(--color-fg-subtle)]">{t('web.analytics.replays.count', { count: formatCount(total, locale) })}</span>}>
        <label className="flex items-center gap-2 text-xs text-[var(--color-fg-muted)]">
          <input type="checkbox" className="h-3.5 w-3.5 accent-[var(--color-accent)]" checked={converted} onChange={(event) => { setConverted(event.target.checked); setPage(1); }} />
          {t('web.analytics.replays.only_converted')}
        </label>
      </Toolbar>
      {items.length === 0 ? (
        <EmptyState icon={Video} title={t('web.analytics.replays.empty_title')} description={t('web.analytics.replays.empty_description')} />
      ) : (
        <>
          <TableShell>
            <TableHeadRow>
              <Th>{t('web.analytics.replays.started')}</Th>
              <Th>{t('web.analytics.replays.landing')}</Th>
              <Th align="right">{t('web.analytics.replays.duration')}</Th>
              <Th align="right">{t('web.analytics.replays.pages')}</Th>
              <Th>{t('web.analytics.dimension.device')}</Th>
              <Th>{t('web.analytics.dimension.country')}</Th>
              <Th>{t('web.analytics.replays.converted')}</Th>
              <Th />
            </TableHeadRow>
            <tbody>
              {items.map((replay) => (
                <TableRow key={replay.id} onClick={() => navigate(`/web/${websiteId}/analytics/replays/${replay.id}`)}>
                  <Td className="whitespace-nowrap">{at(replay.started_at)}</Td>
                  <Td className="max-w-[18rem] truncate font-mono text-xs">{replay.landing_path}</Td>
                  <Td align="right" className="tabular-nums">{formatDuration(replay.duration_seconds)}</Td>
                  <Td align="right" className="tabular-nums">{formatCount(replay.pages, locale)}</Td>
                  <Td>{replay.device ? t(`web.analytics.device.${replay.device}`) : '—'}</Td>
                  <Td>{replay.country ? countryName(replay.country, locale) : '—'}</Td>
                  <Td>{replay.converted ? <StatusBadge status="success" label={replay.revenue ? formatMoney(replay.revenue, currency, locale) : t('common.yes')} /> : <span className="text-[var(--color-fg-subtle)]">—</span>}</Td>
                  <Td align="right"><Button variant="ghost" size="icon-xs" onClick={(event) => { event.stopPropagation(); void remove(replay); }} aria-label={t('common.delete')}><Trash2 /></Button></Td>
                </TableRow>
              ))}
            </tbody>
          </TableShell>
          <Pagination page={page} pageSize={PAGE_SIZE} total={total} onPageChange={setPage} />
        </>
      )}
      {dialog}
    </div>
  );
}
