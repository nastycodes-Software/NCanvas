/**
 * The analytics of one website: overview, realtime, traffic, content,
 * behaviour, funnels, conversions, events, heatmaps, replays and
 * the settings — one page, its sections down the left edge
 * (`SettingsLayout`, a select below lg), with the range and environment
 * shared by every report.
 */
import { lazy, Suspense, useCallback, useEffect, useMemo, useState } from 'react';
import { useLocation, useNavigate, useParams } from 'react-router-dom';
import { Activity, BarChart3, FileText, Filter, Flame, LayoutDashboard, MousePointerClick, Settings, Target, TrendingUp, Video, Zap } from 'lucide-react';
import { useTranslation } from '@/i18n/I18nProvider';
import { PageContainer } from '@/components/layout/PageContainer';
import { PageHeader } from '@/components/PageHeader';
import { EmptyState, ListSkeleton } from '@/components/layout/ResourceLayout';
import { SettingsLayout } from '@/components/layout/SettingsLayout';
import { Button } from '@/components/ui/button';
import { toast } from '@/components/ui/sonner';
import { analyticsApi } from '../lib/analyticsApi';
import { AnalyticsContext, RangeToolbar, SectionSkeleton, periodRange, rangeQueryOf, type AnalyticsContextValue, type AnalyticsQueryState } from '../components/analytics/AnalyticsShared';
import { errorMessage } from '@/i18n/errors';
import { setWebsiteFeature } from '../lib/useWebsiteCrumb';

const SECTIONS = [
  { key: 'overview', icon: LayoutDashboard, component: lazy(() => import('../components/analytics/sections/OverviewSection')) },
  { key: 'realtime', icon: Activity, component: lazy(() => import('../components/analytics/sections/RealtimeSection')) },
  { key: 'traffic', icon: TrendingUp, component: lazy(() => import('../components/analytics/sections/TrafficSection')) },
  { key: 'content', icon: FileText, component: lazy(() => import('../components/analytics/sections/ContentSection')) },
  { key: 'behavior', icon: MousePointerClick, component: lazy(() => import('../components/analytics/sections/BehaviorSection')) },
  { key: 'funnels', icon: Filter, component: lazy(() => import('../components/analytics/sections/FunnelsSection')) },
  { key: 'conversions', icon: Target, component: lazy(() => import('../components/analytics/sections/ConversionsSection')) },
  { key: 'events', icon: Zap, component: lazy(() => import('../components/analytics/sections/EventsSection')) },
  { key: 'heatmaps', icon: Flame, component: lazy(() => import('../components/analytics/sections/HeatmapsSection')) },
  { key: 'replays', icon: Video, component: lazy(() => import('../components/analytics/sections/ReplaysSection')) },
  { key: 'settings', icon: Settings, component: null },
] as const;

const SettingsSection = lazy(() => import('../components/analytics/sections/AnalyticsSettingsSection'));

type SectionKey = (typeof SECTIONS)[number]['key'];

const STORAGE_KEY = 'nc-web-analytics-range';

function initialQuery(): AnalyticsQueryState {
  const base: AnalyticsQueryState = { period: '30d', ...periodRange('30d'), environment: 'production', compare: true, segment: {} };
  try {
    const stored = window.localStorage.getItem(STORAGE_KEY);
    if (stored) {
      const parsed = JSON.parse(stored) as Partial<AnalyticsQueryState>;
      const period = parsed.period ?? '30d';
      return { ...base, ...parsed, ...(period === 'custom' ? {} : periodRange(period)), segment: {} };
    }
  } catch { /* stay with the default */ }
  return base;
}

export default function AnalyticsPage() {
  const { t, locale } = useTranslation();
  const { id: websiteId = '', section: sectionParam } = useParams<{ id: string; section?: string; itemId?: string }>();
  const navigate = useNavigate();
  const location = useLocation();
  const section = (SECTIONS.some((s) => s.key === sectionParam) ? sectionParam : 'overview') as SectionKey;
  const [query, setQueryState] = useState<AnalyticsQueryState>(initialQuery);
  const [enabled, setEnabled] = useState<boolean | null>(null);
  const currency = 'EUR';
  const [enabling, setEnabling] = useState(false);

  useEffect(() => {
    let cancelled = false;
    analyticsApi.settings(websiteId).then((data) => { if (!cancelled) setEnabled(data.enabled); }).catch(() => { if (!cancelled) setEnabled(false); });
    return () => { cancelled = true; };
  }, [websiteId]);

  const setQuery = useCallback((patch: Partial<AnalyticsQueryState>) => {
    setQueryState((current) => {
      const next = { ...current, ...patch };
      try { window.localStorage.setItem(STORAGE_KEY, JSON.stringify({ period: next.period, from: next.from, to: next.to, environment: next.environment, compare: next.compare })); } catch { /* ignore */ }
      return next;
    });
  }, []);

  const segmentBy = useCallback((dimension: keyof AnalyticsQueryState['segment'], value: string) => {
    setQueryState((current) => {
      const segment = { ...current.segment };
      if (value === '') delete segment[dimension]; else segment[dimension] = value;
      return { ...current, segment };
    });
  }, []);

  const rangeQuery = useMemo(() => rangeQueryOf(query), [query]);
  const context = useMemo<AnalyticsContextValue>(() => ({ websiteId, query, setQuery, segmentBy, currency, locale, rangeQuery }), [websiteId, query, setQuery, segmentBy, currency, locale, rangeQuery]);

  const enable = async () => {
    setEnabling(true);
    try {
      await analyticsApi.updateSettings(websiteId, { enabled: true });
      setEnabled(true);
      setWebsiteFeature(websiteId, 'analytics', true);
      toast.success(t('web.analytics.enabled_toast'));
    } catch (e) {
      toast.error(errorMessage(e, t, { fallback: 'common.error' }));
    } finally {
      setEnabling(false);
    }
  };

  const Active = SECTIONS.find((s) => s.key === section)?.component ?? null;

  return (
    <PageContainer>
      <PageHeader title={t('web.analytics.title')} description={t('web.analytics.description')} />
      {enabled === null ? (
        <ListSkeleton bare />
      ) : !enabled && section !== 'settings' ? (
        <EmptyState
          icon={BarChart3}
          title={t('web.analytics.disabled_title')}
          description={t('web.analytics.disabled_description')}
          action={<Button onClick={() => void enable()} disabled={enabling}>{t('web.analytics.enable')}</Button>}
          secondaryAction={<Button variant="outline" onClick={() => navigate(`/web/${websiteId}/analytics/settings`)}>{t('web.analytics.open_settings')}</Button>}
        />
      ) : (
        <AnalyticsContext.Provider value={context}>
          <SettingsLayout
            label={t('web.analytics.sections')}
            groups={[{
              key: 'sections',
              label: t('web.analytics.title'),
              items: SECTIONS.map((entry) => ({ key: entry.key, label: t(`web.analytics.section.${entry.key}`), icon: entry.icon })),
            }]}
            active={section}
            onSelect={(key) => navigate(`/web/${websiteId}/analytics/${key}${key === 'heatmaps' && section === 'heatmaps' ? location.search : ''}`)}
          >
            <div className="space-y-4">
              {section !== 'settings' && section !== 'realtime' && <RangeToolbar />}
              <Suspense fallback={<SectionSkeleton />}>
                {section === 'settings' || Active === null ? <SettingsSection onEnabledChange={setEnabled} /> : <Active />}
              </Suspense>
            </div>
          </SettingsLayout>
        </AnalyticsContext.Provider>
      )}
    </PageContainer>
  );
}
