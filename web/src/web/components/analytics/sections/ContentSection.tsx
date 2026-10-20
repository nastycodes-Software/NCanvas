import { useEffect, useMemo, useState } from 'react';
import { useNavigate } from 'react-router-dom';
import { useTranslation } from '@/i18n/I18nProvider';
import { NoResults, SearchField, SortableTh, TableHeadRow, TableRow, TableShell, Td, Th, Toolbar } from '@/components/layout/ResourceLayout';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { analyticsApi, formatCount, formatRate, type ContentReport, type DimensionRow } from '../../../lib/analyticsApi';
import { BarList } from '../charts';
import { Card, PagePath, SectionSkeleton, TwoColumns, useAnalytics, ReportError } from '../AnalyticsShared';

type PageSort = 'pageviews' | 'visitors' | 'entrances' | 'exits' | 'exit_rate' | 'conversions' | 'frustration';

export default function ContentSection() {
  const { t } = useTranslation();
  const navigate = useNavigate();
  const { websiteId, rangeQuery, segmentBy, locale } = useAnalytics();
  const [report, setReport] = useState<ContentReport | null>(null);
  const [error, setError] = useState<string | null>(null);
  const [search, setSearch] = useState('');
  const [sort, setSort] = useState<PageSort>('pageviews');
  const [dir, setDir] = useState<'asc' | 'desc'>('desc');

  useEffect(() => {
    let cancelled = false;
    setError(null);
    analyticsApi.content(websiteId, rangeQuery).then((data) => { if (!cancelled) setReport(data); }).catch((e: Error) => { if (!cancelled) setError(e.message); });
    return () => { cancelled = true; };
  }, [websiteId, rangeQuery]);

  const pages = useMemo(() => {
    if (!report) return [];
    const q = search.trim().toLowerCase();
    const rows = report.pages.filter((row) => !q || row.key.toLowerCase().includes(q) || String(row.title ?? '').toLowerCase().includes(q));
    const num = (row: DimensionRow): number => sort === 'frustration' ? Number(row.rage_clicks ?? 0) + Number(row.dead_clicks ?? 0) : Number(row[sort] ?? 0);
    return [...rows].sort((a, b) => (dir === 'asc' ? num(a) - num(b) : num(b) - num(a)));
  }, [report, search, sort, dir]);

  if (error) return <ReportError message={error} />;
  if (!report) return <SectionSkeleton />;

  const count = (v: number) => formatCount(v, locale);
  const onSort = (field: PageSort) => { if (field === sort) setDir((d) => (d === 'asc' ? 'desc' : 'asc')); else { setSort(field); setDir('desc'); } };
  const heat = (path: string) => navigate(`/web/${websiteId}/analytics/heatmaps?path=${encodeURIComponent(path)}`);

  return (
    <div className="space-y-4">
      <Card title={t('web.analytics.content.pages')} description={t('web.analytics.content.pages_hint')}>
        <Toolbar className="mb-3">
          <SearchField value={search} onChange={setSearch} placeholder={t('web.analytics.content.search_pages')} />
        </Toolbar>
        {pages.length === 0 ? (
          <NoResults message={t('web.analytics.empty.no_pageviews')} onClear={search ? () => setSearch('') : undefined} />
        ) : (
          <TableShell>
            <TableHeadRow>
              <Th>{t('web.analytics.content.page')}</Th>
              <SortableTh field="pageviews" label={t('web.analytics.metric.pageviews')} active={sort} direction={dir} onSort={onSort} align="right" />
              <SortableTh field="visitors" label={t('web.analytics.metric.visitors')} active={sort} direction={dir} onSort={onSort} align="right" />
              <SortableTh field="entrances" label={t('web.analytics.content.entrances')} active={sort} direction={dir} onSort={onSort} align="right" />
              <SortableTh field="exit_rate" label={t('web.analytics.content.exit_rate')} active={sort} direction={dir} onSort={onSort} align="right" />
              <SortableTh field="conversions" label={t('web.analytics.metric.conversions')} active={sort} direction={dir} onSort={onSort} align="right" />
              {!report.segmented && <SortableTh field="frustration" label={t('web.analytics.content.frustration')} active={sort} direction={dir} onSort={onSort} align="right" />}
              <Th />
            </TableHeadRow>
            <tbody>
              {pages.map((row) => (
                <TableRow key={row.key}>
                  <Td><PagePath path={row.key} title={row.title} pageId={row.page_id} websiteId={websiteId} /></Td>
                  <Td align="right" className="tabular-nums">{count(row.pageviews ?? 0)}</Td>
                  <Td align="right" className="tabular-nums">{count(row.visitors ?? 0)}</Td>
                  <Td align="right" className="tabular-nums">{count(Number(row.entrances ?? 0))}</Td>
                  <Td align="right" className="tabular-nums">{formatRate(Number(row.exit_rate ?? 0), 0, locale)}</Td>
                  <Td align="right" className="tabular-nums">{count(Number(row.conversions ?? 0))}</Td>
                  {!report.segmented && <Td align="right" className="tabular-nums">{Number(row.rage_clicks ?? 0) + Number(row.dead_clicks ?? 0) > 0 ? `${count(Number(row.rage_clicks ?? 0))} / ${count(Number(row.dead_clicks ?? 0))}` : '—'}</Td>}
                  <Td align="right">
                    <div className="flex justify-end gap-2 text-xs">
                      <button type="button" className="text-[var(--color-fg-muted)] hover:underline" onClick={() => segmentBy('page', row.key)}>{t('web.analytics.content.segment')}</button>
                      <button type="button" className="text-[var(--color-fg-muted)] hover:underline" onClick={() => heat(row.key)}>{t('web.analytics.content.heatmap')}</button>
                    </div>
                  </Td>
                </TableRow>
              ))}
            </tbody>
          </TableShell>
        )}
      </Card>

      <TwoColumns>
        <Card title={t('web.analytics.content.landing_pages')} description={t('web.analytics.content.landing_pages_hint')}>
          <BarList rows={report.landing_pages} value={(row) => row.sessions ?? 0} label={(row) => <PagePath path={row.key} title={row.title} pageId={row.page_id} websiteId={websiteId} />} secondary={(row) => row.bounce_rate !== undefined ? t('web.analytics.traffic.bounce_short', { rate: formatRate(row.bounce_rate, 0, locale) }) : row.sessions ? t('web.analytics.traffic.bounce_short', { rate: formatRate((row.bounces ?? 0) / row.sessions, 0, locale) }) : null} format={count} emptyLabel={t('web.analytics.empty.no_sessions')} limit={20} />
        </Card>
        <Card title={t('web.analytics.content.exit_pages')}>
          <BarList rows={report.exit_pages} value={(row) => row.sessions ?? 0} label={(row) => <PagePath path={row.key} title={row.title} pageId={row.page_id} websiteId={websiteId} />} format={count} emptyLabel={t('web.analytics.empty.no_sessions')} limit={20} />
        </Card>
      </TwoColumns>

      {!report.segmented && (
        <Card title={t('web.analytics.content.links_and_errors')}>
          <Tabs defaultValue="outbound">
            <TabsList>
              <TabsTrigger value="outbound">{t('web.analytics.content.outbound')}</TabsTrigger>
              <TabsTrigger value="downloads">{t('web.analytics.content.downloads')}</TabsTrigger>
              <TabsTrigger value="not_found">{t('web.analytics.content.not_found')}</TabsTrigger>
            </TabsList>
            <TabsContent value="outbound" className="pt-3"><BarList rows={report.outbound} value={(row) => row.events ?? 0} label={(row) => <span className="font-mono text-xs">{row.key}</span>} format={count} emptyLabel={t('web.analytics.empty.no_events')} limit={30} /></TabsContent>
            <TabsContent value="downloads" className="pt-3"><BarList rows={report.downloads} value={(row) => row.events ?? 0} label={(row) => <span className="font-mono text-xs">{row.key}</span>} format={count} emptyLabel={t('web.analytics.empty.no_events')} limit={30} /></TabsContent>
            <TabsContent value="not_found" className="pt-3"><BarList rows={report.not_found} value={(row) => row.events ?? 0} label={(row) => <span className="font-mono text-xs">{row.key}</span>} format={count} emptyLabel={t('web.analytics.empty.no_events')} limit={30} /></TabsContent>
          </Tabs>
        </Card>
      )}
    </div>
  );
}
