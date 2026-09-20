/**
 * A website page, previewed inside the administration.
 *
 * Two things make this screen rather than a link to the live site. The frame
 * is the *draft*, so a page can be looked at before anyone else sees it; and
 * the preview is navigable — following a link inside the site opens that page's
 * preview here, rather than sending the frame off to the published website. The
 * frame itself never leaves the page it was given: the runtime inside it reports
 * a link, this screen decides, and it decides by asking the routing rules which
 * page an address names instead of taking the path apart itself.
 *
 * The layout says which of the two panes is the work: the rendered page takes
 * the room, and the SEO overview beside it answers "and how will this be found",
 * which is the other question a preview is opened for.
 */
import { ShortcodesToggle } from '../components/preview/ShortcodesToggle';
import { useShortcodes } from '../lib/shortcodes';
import { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import { Link, useNavigate, useParams, useLocation, useSearchParams } from 'react-router-dom';
import { Button } from '@/components/ui/button';
import { toast } from '@/components/ui/sonner';
import { Skeleton } from '@/components/ui/skeleton';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Tabs, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { StatusBadge } from '@/components/StatusBadge';
import { ListSkeleton, ResourceError, ResultCount, Toolbar } from '@/components/layout/ResourceLayout';
import {
  ExternalLink, Loader2, Monitor, PanelRightClose, PanelRightOpen, PenLine,
  Smartphone, Tablet,
} from 'lucide-react';
import { PageContainer } from '@/components/layout/PageContainer';
import { PageHeader } from '@/components/PageHeader';
import { PageSeoOverview } from '../components/preview/PageSeoOverview';
import { useAvailableHeight, useElementWidth } from '../lib/useAvailableHeight';
import { IMMERSIVE_VIEWPORT_WIDTHS } from '../components/layout/ImmersiveChrome';
import { webApi, type RenderedPageHtml, type ResolvedPageSeo, type WebPage } from '../lib/webApi';
import { useTranslation } from '@/i18n/I18nProvider';
import { errorMessage } from '@/i18n/errors';

type ViewportSize = 'desktop' | 'tablet' | 'mobile';

/**
 * The widths the preview renders at. These are the document's widths, not the
 * screen's: the frame is scaled to fit whatever room the administration has, so
 * a desktop preview is a real 1280px page even in half a laptop screen rather
 * than a 700px page pretending to be one.
 */
// The same three widths the Builders and Studios use, so a page previewed at
// "mobile" here is the page they showed.
const VIEWPORT_WIDTHS: Record<ViewportSize, number> = IMMERSIVE_VIEWPORT_WIDTHS;

const VIEWPORTS: Array<{ key: ViewportSize; icon: typeof Monitor; label: string }> = [
  { key: 'desktop', icon: Monitor, label: 'web.preview.desktop' },
  { key: 'tablet', icon: Tablet, label: 'web.preview.tablet' },
  { key: 'mobile', icon: Smartphone, label: 'web.preview.mobile' },
];

/** What the frame reports to this screen. */
interface RuntimeMessage {
  __nc?: boolean;
  type?: string;
  detail?: { locale?: string; href?: string; pathname?: string; hash?: string };
}

export default function PreviewPage() {
  const { t } = useTranslation();
  const { id: websiteId, pageId } = useParams<{ id: string; pageId: string }>();
  const navigate = useNavigate();
  const location = useLocation();
  // The previewed language lives in the address, not in a state variable, so
  // that switching it is a step the browser's back button can undo — and so a
  // link followed into another page keeps the language it was read in.
  const [searchParams, setSearchParams] = useSearchParams();
  const locale = searchParams.get('locale') ?? undefined;

  const [rendered, setRendered] = useState<RenderedPageHtml | null>(null);
  const [page, setPage] = useState<WebPage | null>(null);
  const [seo, setSeo] = useState<ResolvedPageSeo | null>(null);
  const [loading, setLoading] = useState(true);
  const [loadError, setLoadError] = useState<string | null>(null);
  const [refreshing, setRefreshing] = useState(false);
  const [viewport, setViewport] = useState<ViewportSize>('desktop');
  // Whether the SEO pane is open is remembered: someone who closed it to see
  // the page at full width does not want it back on the next preview.
  const [panelOpen, setPanelOpenState] = useState(() => {
    try { return window.localStorage.getItem(SEO_PANEL_KEY) !== '0'; } catch { return true; }
  });
  const setPanelOpen = (update: (open: boolean) => boolean) => setPanelOpenState((open) => {
    const next = update(open);
    try { window.localStorage.setItem(SEO_PANEL_KEY, next ? '1' : '0'); } catch { /* private mode */ }
    return next;
  });

  const frameRef = useRef<HTMLIFrameElement>(null);
  // Held as state rather than in a ref: the measurement has to start when the
  // element appears, and a ref's identity does not change when it does.
  const [workspace, setWorkspace] = useState<HTMLDivElement | null>(null);
  const [stage, setStage] = useState<HTMLDivElement | null>(null);

  // The motion runtime honours the operating system's reduced-motion
  // preference, in this preview exactly as on the live site. On a machine that
  // asks for reduced motion every animated page therefore looks static — which
  // is correct, and easy to mistake for a broken site. So the preview says so.
  const shortcodes = useShortcodes();
  const reducedMotion = usePrefersReducedMotion();
  const pageUsesMotion = rendered?.html.includes('data-ncanvas-motion') ?? false;
  const showsMotionNotice = reducedMotion && pageUsesMotion;

  /* ── Loading ──────────────────────────────────────────────── */

  const loadPreview = useCallback(async () => {
    if (!websiteId || !pageId) return;
    setRefreshing(true);
    setLoadError(null);
    try {
      const [htmlRes, pageRes, seoRes] = await Promise.all([
        webApi.renderPageHtml(websiteId, pageId, locale),
        webApi.getPage(websiteId, pageId),
        webApi.getPageSeo(websiteId, pageId, locale),
      ]);
      setRendered(htmlRes);
      setPage(pageRes.page);
      setSeo(seoRes.seo);
    } catch (e) {
      setLoadError(errorMessage(e, t, { fallback: 'web.preview.failed_load_preview' }));
    } finally {
      setLoading(false);
      setRefreshing(false);
    }
  }, [websiteId, pageId, locale, shortcodes]);

  useEffect(() => { void loadPreview(); }, [loadPreview]);

  /* ── Following a link inside the website ──────────────────── */

  /**
   * Open the preview of whatever page an address names.
   *
   * Which page that is, is a routing question — redirects, language prefixes,
   * a path that falls back to a slug — so it is asked of the routing rules
   * rather than answered from the path here. An address that resolves to the
   * page already on screen is an anchor, not a navigation.
   */
  const followLink = useCallback(async (href: string, hash: string) => {
    if (!websiteId || !pageId) return;
    try {
      const { resolution } = await webApi.resolveRoute(websiteId, href);
      const target = resolution.page;
      if (!target) {
        toast.error(t('web.preview.no_page_website_answers', { path: resolution.path }));
        return;
      }
      const fragment = hash || resolution.hash || '';
      if (target.id === pageId) {
        // Same page: the link is a jump within what is already rendered.
        navigate({ pathname: location.pathname, search: location.search, hash: fragment });
        return;
      }
      const search = new URLSearchParams();
      // A translated address is read in its own language; otherwise the
      // language being previewed is carried across, so following a link does
      // not silently drop back to the default one.
      const nextLocale = resolution.locale ?? locale;
      if (nextLocale) search.set('locale', nextLocale);
      navigate({
        pathname: `/web/${websiteId}/preview/${target.id}`,
        search: search.toString() ? `?${search}` : '',
        hash: fragment,
      });
    } catch (e) {
      toast.error(errorMessage(e, t, { fallback: 'web.preview.link_not_resolved' }));
    }
  }, [websiteId, pageId, locale, navigate, location.pathname, location.search]);

  // The previewed document reports what a visitor did that the preview owns:
  // choosing a language, or following a link that leads out of this page.
  useEffect(() => {
    const onMessage = (event: MessageEvent) => {
      // Only the previewed document speaks for it: not an opener, a popup or another frame.
      if (event.source !== frameRef.current?.contentWindow) return;
      const data = event.data as RuntimeMessage | null;
      if (!data || data.__nc !== true) return;
      if (data.type === 'nc:locale' && typeof data.detail?.locale === 'string') {
        setSearchParams((current) => {
          const next = new URLSearchParams(current);
          next.set('locale', data.detail!.locale!);
          return next;
        });
      }
      if (data.type === 'nc:navigate' && typeof data.detail?.href === 'string') {
        void followLink(data.detail.href, data.detail.hash ?? '');
      }
    };
    window.addEventListener('message', onMessage);
    return () => window.removeEventListener('message', onMessage);
  }, [followLink, setSearchParams]);

  /**
   * Show the part of the page the address names.
   *
   * The frame's own URL is `about:srcdoc`, so the fragment of the address this
   * preview is open at is something only this screen knows. It is handed to the
   * document, which performs the jump with its own scroll owner — reaching into
   * the frame and scrolling it from here would fight whatever smooth-scrolling
   * the page ships.
   */
  const showAnchorInFrame = useCallback(() => {
    frameRef.current?.contentWindow?.postMessage(
      { __ncCmd: true, type: 'nc:showAnchor', detail: { hash: location.hash } },
      '*',
    );
  }, [location.hash]);

  useEffect(() => {
    if (!rendered) return;
    showAnchorInFrame();
  }, [rendered, showAnchorInFrame]);

  /* ── Room ─────────────────────────────────────────────────── */

  // Everything the shell and this screen's own header have not taken. The
  // preview is the point of the screen, so it gets the remainder rather than a
  // fixed slice of the viewport.
  const workspaceHeight = useAvailableHeight(workspace, {
    gap: 24,
    min: 420,
    deps: [showsMotionNotice],
  });
  const stageWidth = useElementWidth(stage);

  const width = VIEWPORT_WIDTHS[viewport];
  const stageHeight = Math.max(240, (workspaceHeight ?? 640) - CHROME_HEIGHT);
  // A device is never blown up beyond its own width — a 375px phone stays a
  // phone — but a page wider than the room available is scaled down so that it
  // is still rendered at its real width and simply shown smaller.
  const scale = stageWidth > 0 ? Math.min(1, stageWidth / width) : 1;
  const scaled = scale < 0.995;

  /* ── Render ───────────────────────────────────────────────── */

  const header = (
    <PageHeader
      breadcrumb={[
        { label: t('common.pages'), to: `/web/${websiteId}/pages` },
        { label: page?.title ?? t('common.preview') },
      ]}
      title={page?.title ?? t('common.preview')}
      meta={page && <StatusBadge status={page.status} label={page.status === 'published' ? t('common.published') : t('common.draft')} />}
      actions={
        <>
          {seo?.site_origin && page?.status === 'published' && (
            <Button variant="ghost" asChild>
              <a href={seo.url} target="_blank" rel="noopener noreferrer">
                <ExternalLink />{t('web.preview.live')}
              </a>
            </Button>
          )}
          <Button variant="outline" asChild>
            <Link to={`/web/${websiteId}/builder/${pageId}`}>
              <PenLine />{t('web.preview.edit_builder')}
            </Link>
          </Button>
        </>
      }
    />
  );

  if (loading || loadError) {
    return (
      <PageContainer>
        {header}
        {loading ? (
          <ListSkeleton bare rows={6} />
        ) : (
          <ResourceError icon={Monitor} title={t('web.preview.preview_not_rendered')} message={loadError ?? ''} onRetry={() => void loadPreview()} />
        )}
      </PageContainer>
    );
  }

  return (
    <PageContainer>
      {header}

      {showsMotionNotice && (
        <Alert variant="info">
          <AlertDescription>
            <span className="font-medium text-[var(--color-fg)]">{t('web.preview.motion_reduced_preview')}</span>{' '}
            {t('web.preview.page_ships_scroll_reveal')}
          </AlertDescription>
        </Alert>
      )}

      {/* Viewport controls, above the preview they change. */}
      <Toolbar
        right={<>
          <ShortcodesToggle />
          <Button
            variant="ghost"
            size="sm"
            onClick={() => setPanelOpen((open) => !open)}
            aria-pressed={panelOpen}
          >
            {panelOpen ? <PanelRightClose /> : <PanelRightOpen />}
            <span className="hidden sm:inline">SEO</span>
          </Button>
        </>}
      >
        <Tabs value={viewport} onValueChange={(value) => setViewport(value as ViewportSize)}>
          <TabsList variant="segment" aria-label={t('web.preview.preview_width')}>
            {VIEWPORTS.map(({ key, icon: Icon, label }) => (
              <TabsTrigger key={key} value={key}>
                <Icon />
                <span className="hidden sm:inline">{t(label)}</span>
              </TabsTrigger>
            ))}
          </TabsList>
        </Tabs>
        <ResultCount>
          {width}px{scaled && ` · ${Math.round(scale * 100)}%`}
        </ResultCount>
      </Toolbar>

      <div
        ref={setWorkspace}
        className={
          panelOpen
            ? 'grid gap-4 lg:grid-cols-[minmax(0,1fr)_320px] xl:grid-cols-[minmax(0,1fr)_380px]'
            : 'grid gap-4'
        }
        style={{ ['--nc-preview-height' as string]: `${workspaceHeight ?? 640}px` }}
      >
        {/* The preview itself. */}
        <div
          ref={setStage}
          className="relative flex min-w-0 flex-col items-center overflow-hidden rounded-lg border border-[var(--color-border)] bg-[var(--color-bg-subtle)]"
          style={{ height: workspaceHeight ?? undefined }}
        >
          <div
            className="flex flex-col overflow-hidden bg-[var(--color-bg)] shadow-lg"
            style={{ width: Math.max(1, Math.round(width * scale)) }}
          >
            <div
              className="flex shrink-0 items-center gap-2 border-b border-[var(--color-border-subtle)] bg-[var(--color-bg)] px-3"
              style={{ height: CHROME_HEIGHT }}
            >
              <span className="flex gap-1.5" aria-hidden="true">
                <span className="h-2.5 w-2.5 rounded-full bg-[var(--color-border-strong)]" />
                <span className="h-2.5 w-2.5 rounded-full bg-[var(--color-border-strong)]" />
                <span className="h-2.5 w-2.5 rounded-full bg-[var(--color-border-strong)]" />
              </span>
              <span className="min-w-0 flex-1 truncate text-center font-mono text-2xs text-[var(--color-fg-muted)]">
                {(seo?.site_host ?? '') + (seo?.path ?? page?.path ?? '/')}
              </span>
              {refreshing && <Loader2 className="h-3 w-3 shrink-0 animate-spin text-[var(--color-fg-subtle)]" aria-label={t('web.preview.refreshing')} />}
            </div>

            <div className="relative overflow-hidden bg-[var(--color-bg)]" style={{ height: stageHeight }}>
              {rendered?.html ? (
                <iframe
                  ref={frameRef}
                  title={t('web.preview.page_preview')}
                  srcDoc={rendered.html}
                  onLoad={showAnchorInFrame}
                  className="block border-0"
                  style={{
                    width,
                    height: stageHeight / scale,
                    transform: `scale(${scale})`,
                    transformOrigin: 'top left',
                  }}
                  // The document is our own render, and it needs its own origin
                  // to store a theme choice and to be read for anchors from
                  // here. `allow-popups` is what lets a link out of the website
                  // open beside the preview instead of failing silently.
                  sandbox="allow-scripts allow-same-origin allow-popups allow-popups-to-escape-sandbox"
                />
              ) : (
                <div className="space-y-3 p-4" aria-busy="true">
                  <Skeleton className="h-8 w-1/3" />
                  <Skeleton className="h-4 w-2/3" />
                  <Skeleton className="h-40 w-full" />
                </div>
              )}
            </div>
          </div>
        </div>

        {/* What a search engine makes of it. */}
        {panelOpen && (
          <aside
            aria-label={t('web.preview.seo_overview')}
            className="min-w-0 lg:max-h-[var(--nc-preview-height)] lg:overflow-y-auto lg:pe-0.5"
          >
            {seo ? (
              <PageSeoOverview seo={seo} />
            ) : (
              <div className="space-y-3" aria-busy="true">
                <Skeleton className="h-32 w-full" />
                <Skeleton className="h-64 w-full" />
              </div>
            )}
          </aside>
        )}
      </div>
    </PageContainer>
  );
}

/** The height of the simulated browser chrome above the frame. */
const CHROME_HEIGHT = 32;
const SEO_PANEL_KEY = 'ncanvas.web.preview.seoPanel';

function usePrefersReducedMotion(): boolean {
  const query = useMemo(
    () => (typeof window !== 'undefined' && typeof window.matchMedia === 'function'
      ? window.matchMedia('(prefers-reduced-motion: reduce)')
      : null),
    [],
  );
  const [reduced, setReduced] = useState(() => query?.matches ?? false);
  useEffect(() => {
    if (!query) return;
    const onChange = () => setReduced(query.matches);
    query.addEventListener('change', onChange);
    return () => query.removeEventListener('change', onChange);
  }, [query]);
  return reduced;
}
