import { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import { useSearchParams } from 'react-router-dom';
import { Flame } from 'lucide-react';
import { useTranslation } from '@/i18n/I18nProvider';
import { EmptyState, TOOLBAR_CONTROL, Toolbar } from '@/components/layout/ResourceLayout';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { cn } from '@/lib/utils';
import { webApi } from '../../../lib/webApi';
import { analyticsApi, formatCount, formatRate, type HeatmapReport } from '../../../lib/analyticsApi';
import { BarList, Distribution } from '../charts';
import { Card, SectionSkeleton, useAnalytics, ReportError } from '../AnalyticsShared';

type Kind = 'click' | 'rage_click' | 'dead_click';

/** The window the page is laid out in, per device filter; "all devices" shows the desktop layout. */
const VIEWPORTS: Record<string, { w: number; h: number }> = {
  desktop: { w: 1280, h: 800 },
  tablet: { w: 820, h: 1180 },
  mobile: { w: 390, h: 844 },
};

const VIEWPORT_HEIGHT_UNIT = /(-?\d*\.?\d+)[sld]?vh\b/g;

/**
 * Pins every viewport-height length in the page to the simulated window.
 *
 * The frame is as tall as the whole page so the heatmap scrolls with the
 * analytics page, which would make `100vh` mean "the whole page" — a hero
 * with `min-height: 100svh` then grows with the frame and the frame with the
 * hero. Rewriting vh/svh/lvh/dvh to pixels of the simulated window breaks
 * that loop and lays the page out as a visitor's browser does.
 */
function freezeViewportHeight(doc: Document, viewportHeight: number) {
  const rewrite = (value: string) => value.replace(VIEWPORT_HEIGHT_UNIT, (_, n: string) => `${Math.round(parseFloat(n) * viewportHeight) / 100}px`);
  const fix = (style: CSSStyleDeclaration) => {
    for (let i = 0; i < style.length; i++) {
      const name = style[i];
      const value = style.getPropertyValue(name);
      if (value.includes('vh')) style.setProperty(name, rewrite(value), style.getPropertyPriority(name));
    }
  };
  // Duck-typed: the frame's CSSOM classes belong to its own realm, so instanceof never matches.
  const walk = (rules: CSSRuleList) => {
    for (const rule of Array.from(rules)) {
      const candidate = rule as CSSRule & { style?: CSSStyleDeclaration; cssRules?: CSSRuleList };
      if (candidate.style) fix(candidate.style);
      if (candidate.cssRules) walk(candidate.cssRules);
    }
  };
  for (const sheet of Array.from(doc.styleSheets)) {
    try { walk(sheet.cssRules); } catch { /* a cross-origin sheet cannot be read */ }
  }
  doc.querySelectorAll<HTMLElement>('[style*="vh"]').forEach((element) => fix(element.style));
}

/**
 * A page with its clicks drawn over it.
 *
 * The page is the Builder's own preview render, in a sandboxed frame that
 * runs none of its scripts, laid out at a real device width and scaled down
 * to the column. Every click was recorded against a node and a position
 * inside that node, so it is placed relative to the node's box as it is laid
 * out right now — a heatmap survives a redesign as long as the nodes do.
 */
function HeatmapOverlay({ html, report, kinds, device }: { html: string; report: HeatmapReport; kinds: Kind[]; device: string }) {
  const viewport = VIEWPORTS[device] ?? VIEWPORTS.desktop;
  const frame = useRef<HTMLIFrameElement | null>(null);
  const container = useRef<HTMLDivElement | null>(null);
  const [available, setAvailable] = useState(0);
  const [points, setPoints] = useState<Array<{ x: number; y: number; count: number; kind: Kind }>>([]);
  const [height, setHeight] = useState(viewport.h);
  const max = Math.max(1, ...report.clicks.map((c) => c.count));
  const scale = available > 0 ? Math.min(1, available / viewport.w) : 0;

  useEffect(() => {
    const element = container.current;
    if (!element) return;
    const observer = new ResizeObserver(() => setAvailable(element.clientWidth));
    observer.observe(element);
    setAvailable(element.clientWidth);
    return () => observer.disconnect();
  }, []);

  const place = useCallback(() => {
    const doc = frame.current?.contentDocument;
    if (!doc || !doc.body) return;
    setHeight(Math.max(doc.documentElement.scrollHeight, doc.body.scrollHeight, viewport.h));
    const next: Array<{ x: number; y: number; count: number; kind: Kind }> = [];
    const boxes = new Map<string, DOMRect>();
    for (const click of report.clicks) {
      if (!kinds.includes(click.kind as Kind)) continue;
      let box = boxes.get(click.node_id);
      if (!box) {
        const element = doc.querySelector(`[data-nc-n="${click.node_id.replace(/"/g, '\\"')}"]`);
        if (!element) continue;
        const rect = element.getBoundingClientRect();
        box = new DOMRect(rect.left + doc.documentElement.scrollLeft, rect.top + doc.documentElement.scrollTop, rect.width, rect.height);
        boxes.set(click.node_id, box);
      }
      next.push({ x: box.left + (click.x + 2.5) / 100 * box.width, y: box.top + (click.y + 2.5) / 100 * box.height, count: click.count, kind: click.kind as Kind });
    }
    setPoints(next);
  }, [report, kinds, viewport.h]);

  // The caller keys this component by page and device, so each frame loads — and is frozen — once.
  useEffect(() => {
    const element = frame.current;
    if (!element) return;
    const timers: number[] = [];
    const onLoad = () => {
      const doc = element.contentDocument;
      if (doc) {
        freezeViewportHeight(doc, viewport.h);
        void doc.fonts?.ready.then(place);
      }
      place();
      // Images without fixed dimensions settle the layout a little later.
      timers.push(window.setTimeout(place, 300), window.setTimeout(place, 1500));
    };
    element.addEventListener('load', onLoad);
    return () => { element.removeEventListener('load', onLoad); timers.forEach((id) => window.clearTimeout(id)); };
  }, [place, html, viewport.h]);

  useEffect(() => { place(); }, [place]);

  const color = (kind: Kind) => kind === 'rage_click' ? 'var(--color-danger)' : kind === 'dead_click' ? 'var(--color-warning)' : 'var(--color-accent)';

  return (
    <div ref={container} className="w-full">
      <div
        className="relative mx-auto overflow-hidden rounded-lg border border-[var(--color-border)] bg-white"
        style={{ width: scale ? viewport.w * scale : '100%', height: scale ? height * scale : viewport.h, visibility: scale ? 'visible' : 'hidden' }}
      >
        <div className="absolute left-0 top-0 origin-top-left" style={{ width: viewport.w, height, transform: `scale(${scale || 1})` }}>
          <iframe ref={frame} title="heatmap" srcDoc={html} sandbox="allow-same-origin" className="block border-0" style={{ width: viewport.w, height, pointerEvents: 'none' }} />
          <svg className="pointer-events-none absolute inset-0" width={viewport.w} height={height} aria-hidden="true">
            {points.map((point, index) => {
              const weight = Math.sqrt(point.count / max);
              const radius = (6 + weight * 22) / Math.max(scale, 0.4);
              return <circle key={index} cx={point.x} cy={point.y} r={radius} fill={color(point.kind)} opacity={0.18 + weight * 0.45} style={{ mixBlendMode: 'multiply' }} />;
            })}
          </svg>
        </div>
      </div>
    </div>
  );
}

export default function HeatmapsSection() {
  const { t } = useTranslation();
  const { websiteId, rangeQuery, locale } = useAnalytics();
  const [params, setParams] = useSearchParams();
  const path = params.get('path') ?? '/';
  const [device, setDevice] = useState<string>('');
  const [kinds, setKinds] = useState<Kind[]>(['click', 'rage_click', 'dead_click']);
  const [report, setReport] = useState<HeatmapReport | null>(null);
  const [pages, setPages] = useState<Array<{ key: string; pageviews: number; title?: string | null; page_id?: string | null }>>([]);
  const [html, setHtml] = useState<string | null>(null);
  const [error, setError] = useState<string | null>(null);
  const [pageError, setPageError] = useState<string | null>(null);

  useEffect(() => {
    analyticsApi.content(websiteId, rangeQuery).then((content) => setPages(content.pages.map((row) => ({ key: row.key, pageviews: row.pageviews ?? 0, title: row.title, page_id: row.page_id })))).catch(() => setPages([]));
  }, [websiteId, rangeQuery]);

  useEffect(() => {
    let cancelled = false;
    setError(null);
    analyticsApi.heatmap(websiteId, { ...rangeQuery, path, device: device || undefined }).then((data) => { if (!cancelled) setReport(data); }).catch((e: Error) => { if (!cancelled) setError(e.message); });
    return () => { cancelled = true; };
  }, [websiteId, rangeQuery, path, device]);

  useEffect(() => {
    let cancelled = false;
    setHtml(null);
    setPageError(null);
    webApi.resolveRoute(websiteId, path).then(async (resolution) => {
      const pageId = resolution.resolution.page?.id;
      if (!pageId) { if (!cancelled) setPageError(t('web.analytics.heatmaps.page_not_found')); return; }
      // The address's language prefix picks the translation the visitors saw (/en → English).
      const rendered = await webApi.renderPageHtml(websiteId, pageId, resolution.resolution.locale ?? undefined);
      if (!cancelled) setHtml(rendered.html);
    }).catch((e: Error) => { if (!cancelled) setPageError(e.message); });
    return () => { cancelled = true; };
  }, [websiteId, path, t]);

  const pageOptions = useMemo(() => {
    const known = new Set(pages.map((p) => p.key));
    return known.has(path) ? pages : [{ key: path, pageviews: 0 }, ...pages];
  }, [pages, path]);

  if (error) return <ReportError message={error} />;
  if (!report) return <SectionSkeleton />;

  const toggleKind = (kind: Kind) => setKinds((current) => (current.includes(kind) ? current.filter((k) => k !== kind) : [...current, kind]));
  const reachedTop = Math.max(1, ...report.scroll.map((s) => s.reached));

  return (
    <div className="space-y-4">
      <Toolbar right={(
        <div className="flex items-center gap-1">
          {(['click', 'rage_click', 'dead_click'] as Kind[]).map((kind) => (
            <button key={kind} type="button" aria-pressed={kinds.includes(kind)} onClick={() => toggleKind(kind)} className={cn('h-8 rounded-md border px-2.5 text-xs font-medium transition-colors', kinds.includes(kind) ? 'border-[var(--color-border-strong)] bg-[var(--color-bg-subtle)] text-[var(--color-fg)]' : 'border-[var(--color-border)] text-[var(--color-fg-muted)]')}>
              {t(`web.analytics.heatmaps.kind.${kind}`)}
            </button>
          ))}
        </div>
      )}>
        <Select value={path} onValueChange={(value) => setParams((current) => { const next = new URLSearchParams(current); next.set('path', value); return next; })}>
          <SelectTrigger className={cn(TOOLBAR_CONTROL, 'w-[20rem] max-w-full')} aria-label={t('web.analytics.heatmaps.page')}><SelectValue /></SelectTrigger>
          <SelectContent>
            {pageOptions.map((page) => <SelectItem key={page.key} value={page.key}>{page.title ? `${page.title} · ` : ''}{page.key}{page.pageviews ? ` (${formatCount(page.pageviews, locale)})` : ''}</SelectItem>)}
          </SelectContent>
        </Select>
        <Select value={device || 'all'} onValueChange={(value) => setDevice(value === 'all' ? '' : value)}>
          <SelectTrigger className={cn(TOOLBAR_CONTROL, 'w-[9rem]')} aria-label={t('web.analytics.dimension.device')}><SelectValue /></SelectTrigger>
          <SelectContent>
            <SelectItem value="all">{t('web.analytics.heatmaps.all_devices')}</SelectItem>
            {['desktop', 'tablet', 'mobile'].map((option) => <SelectItem key={option} value={option}>{t(`web.analytics.device.${option}`)}</SelectItem>)}
          </SelectContent>
        </Select>
      </Toolbar>

      <div className="grid gap-4 xl:grid-cols-[1fr_20rem]">
        <div className="min-w-0 space-y-2">
          <div className="flex items-center justify-between text-xs text-[var(--color-fg-muted)]">
            <span>{t('web.analytics.heatmaps.summary', { clicks: formatCount(report.nodes.reduce((sum, n) => sum + n.count, 0), locale), pageviews: formatCount(report.pageviews, locale) })}</span>
          </div>
          {pageError ? (
            <EmptyState icon={Flame} title={t('web.analytics.heatmaps.no_page_title')} description={pageError} compact />
          ) : html === null ? (
            <div className="h-96 animate-pulse rounded-lg bg-[var(--color-bg-subtle)]" />
          ) : report.clicks.length === 0 ? (
            <div className="space-y-2">
              <EmptyState icon={Flame} title={t('web.analytics.heatmaps.no_clicks_title')} description={t('web.analytics.heatmaps.no_clicks_description')} compact />
              <HeatmapOverlay key={`${path}:${device}`} html={html} report={report} kinds={kinds} device={device} />
            </div>
          ) : (
            <HeatmapOverlay key={`${path}:${device}`} html={html} report={report} kinds={kinds} device={device} />
          )}
        </div>
        <div className="space-y-4">
          <Card title={t('web.analytics.heatmaps.scroll')} description={t('web.analytics.behavior.scroll_depth_hint')}>
            <Distribution buckets={report.scroll.map((s) => ({ label: `${s.depth}%`, value: s.reached, hint: t('web.analytics.behavior.reached_depth', { depth: s.depth, share: formatRate(s.reached / reachedTop, 0, locale) }) }))} format={(v) => formatCount(v, locale)} height={100} />
          </Card>
          <Card title={t('web.analytics.heatmaps.elements')} description={t('web.analytics.heatmaps.elements_hint')}>
            <BarList
              rows={report.nodes}
              value={(row) => row.count}
              label={(row) => <span>{row.component || t('web.analytics.heatmaps.node')}<span className="ml-1.5 font-mono text-[10px] text-[var(--color-fg-subtle)]">{row.node_id.slice(0, 12)}</span></span>}
              secondary={(row) => row.rage + row.dead > 0 ? `${t('web.analytics.behavior.rage_short', { count: row.rage })} · ${t('web.analytics.behavior.dead_short', { count: row.dead })}` : null}
              format={(v) => formatCount(v, locale)}
              emptyLabel={t('web.analytics.empty.no_events')}
              limit={25}
            />
          </Card>
        </div>
      </div>
    </div>
  );
}
