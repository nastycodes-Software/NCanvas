import { useState, useEffect, useCallback, useMemo } from 'react';
import { useParams, useNavigate, Link } from 'react-router-dom';
import { Button } from '@/components/ui/button';
import { toast } from '@/components/ui/sonner';
import { StatusBadge, StatusDot } from '@/components/StatusBadge';
import { PageContainer } from '@/components/layout/PageContainer';
import { PageHeader } from '@/components/PageHeader';
import { EmptyState, ListSkeleton, ResourceError } from '@/components/layout/ResourceLayout';
import {
  webApi,
  type Website, type WebPage, type WebTheme, type WebMenu,
} from '../lib/webApi';
import {
  FileText, GitBranch, Plus, ArrowRight, Palette, Navigation,
  Layout, LayoutTemplate, Eye, CheckCircle2, AlertTriangle, Rocket, Sparkles,
} from 'lucide-react';
import { useWebsiteName } from '../lib/useWebsiteCrumb';
import { host } from '@/lib/host';
import { useFormat, useTranslation } from '@/i18n/I18nProvider';
import { errorMessage } from '@/i18n/errors';

/** One derived readiness signal. Every value comes from live state, never a guess. */
interface HealthSignal {
  label: string;
  value: string;
  status: 'good' | 'warn';
  hint?: string;
  link: string;
}

interface QuickStartStep {
  label: string;
  icon: typeof Plus;
  link: string | null;
  done: boolean;
}

const PANEL = 'overflow-hidden rounded-lg border border-[var(--color-border)] bg-[var(--color-bg)]';
const PANEL_HEAD = 'flex items-center justify-between gap-3 border-b border-[var(--color-border)] bg-[var(--color-bg-subtle)] px-4 py-2.5';
const PANEL_ROW = 'flex items-center gap-3 px-4 py-2.5 transition-colors hover:bg-[var(--color-bg-subtle)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-[var(--color-accent)]';

export default function WebsiteDetailPage() {
  const { t } = useTranslation();
  const format = useFormat();
  const { id = '' } = useParams<{ id: string }>();
  const navigate = useNavigate();
  const cachedName = useWebsiteName(id);
  const [website, setWebsite] = useState<Website | null>(null);
  const [pages, setPages] = useState<WebPage[]>([]);
  const [menus, setMenus] = useState<WebMenu[]>([]);
  const [menuItemCount, setMenuItemCount] = useState(0);
  const [websiteTheme, setWebsiteTheme] = useState<WebTheme | null>(null);
  const [loading, setLoading] = useState(true);
  const [loadError, setLoadError] = useState<string | null>(null);
  const [reloadKey, setReloadKey] = useState(0);

  const [publishing, setPublishing] = useState(false);

  const loadData = useCallback(async (websiteId: string) => {
    setLoading(true);
    setLoadError(null);
    try {
      const [siteRes, pagesRes, menusRes, themeRes] = await Promise.all([
        webApi.getWebsite(websiteId),
        webApi.listPages(websiteId),
        webApi.listMenus(websiteId),
        webApi.getWebsiteTheme(websiteId).catch(() => ({ website_theme: null, effective_styles: {} })),
      ]);
      setWebsite(siteRes.website);
      setPages(pagesRes.pages ?? []);
      const loadedMenus = menusRes.menus ?? [];
      setMenus(loadedMenus);

      // "Navigation configured" means a menu that actually has items in it, so
      // an empty menu never reads as done.
      const trees = await Promise.all(
        loadedMenus.map((menu) => webApi.getMenuTree(websiteId, menu.id).then((res) => res.tree?.length ?? 0).catch(() => 0)),
      );
      setMenuItemCount(trees.reduce((total, count) => total + count, 0));

      if (themeRes.website_theme?.theme_id) {
        try {
          const themeDetail = await webApi.getTheme(themeRes.website_theme.theme_id);
          setWebsiteTheme(themeDetail.theme);
        } catch {
          setWebsiteTheme(null);
        }
      } else {
        setWebsiteTheme(null);
      }
    } catch (e) {
      setLoadError(errorMessage(e, t, { fallback: 'web.websites.failed_load_website' }));
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => {
    if (id) void loadData(id);
  }, [id, reloadKey, loadData]);

  const publishSite = async () => {
    if (!website) return;
    setPublishing(true);
    try {
      const res = await webApi.publishWebsite(website.id);
      const count = res.pages?.length ?? 0;
      toast.success(t('web.websites.published_pages', { count }));
      setReloadKey((key) => key + 1);
    } catch (e) {
      toast.error(errorMessage(e, t, { fallback: 'web.websites.failed_publish_website' }));
    } finally {
      setPublishing(false);
    }
  };

  const publishedPages = useMemo(() => pages.filter((p) => p.status === 'published'), [pages]);
  const homepage = useMemo(
    () => pages.find((page) => page.path === '/' || page.slug === 'index' || page.slug === 'home') ?? null,
    [pages],
  );
  const firstPage = pages[0] ?? null;
  const recentPages = useMemo(
    () => [...pages].sort((a, b) => (b.updated_at ?? b.created_at).localeCompare(a.updated_at ?? a.created_at)).slice(0, 8),
    [pages],
  );

  const health: HealthSignal[] = useMemo(() => {
    if (!website) return [];
    return [
      {
        label: t('common.pages'),
        value: t('web.websites.pages_published_of', { published: publishedPages.length, total: pages.length }),
        status: publishedPages.length > 0 ? 'good' : 'warn',
        hint: pages.length === 0 ? t('web.websites.create_page_started') : t('web.websites.publish_page_put_online'),
        link: `/web/${id}/pages`,
      },
      {
        label: t('web.websites.homepage'),
        value: homepage ? homepage.title : t('common.not_set'),
        status: homepage ? 'good' : 'warn',
        hint: t('web.websites.page_visitor_lands'),
        link: homepage ? `/web/${id}/builder/${homepage.id}` : `/web/${id}/pages`,
      },
      {
        label: t('common.theme'),
        value: websiteTheme ? websiteTheme.name : t('web.websites.not_applied'),
        status: websiteTheme ? 'good' : 'warn',
        hint: t('web.websites.without_theme_site_falls'),
        link: `/web/${id}/settings/theme`,
      },
      {
        label: t('web.websites.navigation'),
        value: menus.length === 0
          ? t('web.websites.no_menu')
          : `${t('web.websites.menus_count', { count: menus.length })}, ${t('web.websites.items_count', { count: menuItemCount })}`,
        status: menuItemCount > 0 ? 'good' : 'warn',
        hint: t('web.websites.nav_element_header_renders'),
        link: `/web/${id}/settings/navigation`,
      },
    ];
  }, [website, id, pages.length, publishedPages.length, homepage, websiteTheme, menus.length, menuItemCount]);

  const quickStart: QuickStartStep[] = useMemo(() => {
    if (!website) return [];
    return [
      { label: t('web.websites.add_first_page'), icon: Plus, link: `/web/${id}/pages`, done: pages.length > 0 },
      { label: t('web.websites.choose_theme'), icon: Palette, link: `/web/${id}/settings/theme`, done: !!websiteTheme },
      { label: t('web.websites.design_page_builder'), icon: Layout, link: firstPage ? `/web/${id}/builder/${firstPage.id}` : `/web/${id}/pages`, done: publishedPages.length > 0 },
      // A header and a footer are Components a Page Template places, so the step
      // that leads to them is the Template Builder, not a settings screen.
      { label: t('web.websites.put_header_footer_page'), icon: LayoutTemplate, link: '/web/templates', done: publishedPages.length > 0 },
      { label: t('web.websites.build_navigation_menu'), icon: Navigation, link: `/web/${id}/settings/navigation`, done: menuItemCount > 0 },
      { label: t('web.websites.preview_site'), icon: Eye, link: firstPage ? `/web/${id}/preview/${firstPage.id}` : null, done: publishedPages.length > 0 },
      { label: t('web.websites.publish_page'), icon: GitBranch, link: firstPage ? `/web/${id}/builder/${firstPage.id}` : `/web/${id}/pages`, done: publishedPages.length > 0 },
    ];
  }, [website, id, pages.length, publishedPages.length, websiteTheme, firstPage, menuItemCount]);

  const title = website?.name ?? cachedName ?? 'Website';

  if (website && pages.length === 0 && !loading) {
    return (
      <PageContainer>
        <PageHeader title={website.name} />
        <EmptyState
          icon={Sparkles}
          title={t('ncanvas.start_title')}
          description={t('ncanvas.start_description')}
          action={(
            <div className="flex flex-wrap justify-center gap-2">
              <Button asChild><Link to="/web/websites/new"><Sparkles />{t('ncanvas.start_studio')}</Link></Button>
              <Button asChild variant="outline"><Link to={`/web/${id}/pages?new=1`}><Plus />{t('ncanvas.start_page')}</Link></Button>
              <Button asChild variant="outline"><a href={`${host.admin}edit.php?post_type=page`} target="_top"><FileText />{t('ncanvas.start_existing')}</a></Button>
            </div>
          )}
        />
      </PageContainer>
    );
  }

  if (loading || loadError || !website) {
    return (
      <PageContainer>
        <PageHeader
        title={title}
        />
        {loading ? (
          <ListSkeleton bare rows={4} />
        ) : (
          <ResourceError
            icon={AlertTriangle}
            title={t('web.websites.website_not_loaded')}
            message={loadError ?? t('web.websites.website_no_longer_available')}
            onRetry={() => setReloadKey((key) => key + 1)}
          />
        )}
      </PageContainer>
    );
  }

  // The preview opens on what a visitor lands on; before there is a homepage,
  // on whatever page exists.
  const previewPage = homepage ?? firstPage;
  const allStepsDone = quickStart.every((step) => step.done);

  return (
    <PageContainer>
      <PageHeader
        title={website.name}
        description={website.description ?? undefined}
        actions={
          <>
            {previewPage && (
              <Button variant="outline" asChild>
                <Link to={`/web/${id}/preview/${previewPage.id}`}>
                  <Eye />{t('common.preview')}
                </Link>
              </Button>
            )}
            <Button onClick={publishSite} loading={publishing} disabled={pages.length === 0}>
              {!publishing && <Rocket />}
              {publishing ? t('web.websites.publishing') : t('web.websites.publish_site')}
            </Button>
          </>
        }
      />

      <div className="grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_22rem]">
        <section className={PANEL}>
          <div className={PANEL_HEAD}>
            <h2 className="text-sm font-semibold text-[var(--color-fg)]">{t('ncanvas.recent_pages')}</h2>
            <Link to={`/web/${id}/pages`} className="text-xs font-medium text-[var(--color-accent-text)] hover:underline">{t('web.common.view_all')}</Link>
          </div>
          <ul className="divide-y divide-[var(--color-border-subtle)]">
            {recentPages.map((page) => (
              <li key={page.id}>
                <Link to={`/web/${id}/builder/${page.id}`} className={PANEL_ROW}>
                  <FileText className="h-4 w-4 shrink-0 text-[var(--color-fg-subtle)]" />
                  <span className="min-w-0 flex-1">
                    <span className="block truncate text-sm font-medium text-[var(--color-fg)]">{page.title}</span>
                    <span className="block truncate font-mono text-2xs leading-4 text-[var(--color-fg-muted)]">{page.path}</span>
                  </span>
                  <span className="hidden text-xs text-[var(--color-fg-muted)] sm:block">{format.relative(page.updated_at ?? page.created_at)}</span>
                  <StatusBadge status={page.status} label={page.status === 'published' ? t('common.published') : t('common.draft')} />
                </Link>
              </li>
            ))}
          </ul>
        </section>

        <div className="space-y-5">
          <section className={PANEL}>
            <div className={PANEL_HEAD}>
              <h2 className="text-sm font-semibold text-[var(--color-fg)]">{t('web.websites.readiness')}</h2>
            </div>
            <ul className="divide-y divide-[var(--color-border-subtle)]">
              {health.map((item) => (
                <li key={item.label}>
                  <Link to={item.link} className={PANEL_ROW}>
                    <StatusDot tone={item.status === 'good' ? 'success' : 'warning'} />
                    <span className="min-w-0 flex-1">
                      <span className="block text-xs text-[var(--color-fg-muted)]">{item.label}</span>
                      <span className="block truncate text-sm font-medium text-[var(--color-fg)]">{item.value}</span>
                      {item.status === 'warn' && item.hint && <span className="block text-xs text-[var(--color-fg-muted)]">{item.hint}</span>}
                    </span>
                    <ArrowRight className="h-3.5 w-3.5 shrink-0 text-[var(--color-fg-subtle)]" />
                  </Link>
                </li>
              ))}
            </ul>
          </section>

          {/* The checklist is for a site being set up; once every step is done
              it has nothing left to say and makes room for the readiness view. */}
          {!allStepsDone && <section className={PANEL}>
            <div className={PANEL_HEAD}>
              <h2 className="text-sm font-semibold text-[var(--color-fg)]">{t('web.websites.getting_started')}</h2>
            </div>
            <div className="space-y-0.5 p-2">
              {quickStart.map((step) => (
                <button
                  key={step.label}
                  type="button"
                  disabled={!step.link}
                  className="flex w-full items-center gap-2.5 rounded-md px-2 py-1.5 text-left transition-colors hover:bg-[var(--color-bg-subtle)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-accent)] disabled:cursor-default disabled:hover:bg-transparent"
                  onClick={() => step.link && navigate(step.link)}
                >
                  <span className={`flex h-5 w-5 shrink-0 items-center justify-center rounded-md border ${
                    step.done
                      ? 'border-transparent bg-[var(--color-success-subtle)] text-[var(--color-success)]'
                      : 'border-[var(--color-border)] bg-[var(--color-bg-subtle)] text-[var(--color-fg-muted)]'
                  }`}>
                    {step.done ? <CheckCircle2 className="h-3 w-3" /> : <step.icon className="h-3 w-3" />}
                  </span>
                  <span className={`text-xs ${step.done ? 'text-[var(--color-fg-muted)] line-through' : 'font-medium text-[var(--color-fg)]'}`}>
                    {step.label}
                  </span>
                  {step.link && !step.done && <ArrowRight className="ms-auto h-3 w-3 text-[var(--color-fg-subtle)]" />}
                </button>
              ))}
            </div>
          </section>}
        </div>
      </div>
    </PageContainer>
  );
}
