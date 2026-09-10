import { useCallback, useEffect, useMemo, useRef } from 'react';
import { useNavigate, useParams } from 'react-router-dom';
import { toast } from '@/components/ui/sonner';
import { useAuth } from '@/auth/AuthContext';
import { hasPermission } from '@/lib/auth';
import { VisualDocumentEditor, type BuilderCapabilities } from '../components/builder/VisualDocumentEditor';
import type { BuilderArtifact, PageBuilderArtifact } from '../components/builder/BuilderPolicyContext';
import { webApi, webRenderUrls, type WebPage } from '../lib/webApi';
import { completeArtifactCatalog, loadOptionalReusableComponents, openArtifactPreview, useFlushBeforeNavigation } from '../lib/artifactWorkflow';
import { useTranslation } from '@/i18n/I18nProvider';

export default function VisualBuilderPage() {
  const { t } = useTranslation();
  const { id: websiteId = '', pageId = '' } = useParams<{ id: string; pageId: string }>();
  const navigate = useNavigate();
  const { user } = useAuth();
  // The Builder is one product with two faces. `web.pages.update` opens it as
  // a content editor; `web.pages.design` adds structure, styles and
  // Components; `web.components.update` is the way into a Component master.
  const capabilities = useMemo<BuilderCapabilities>(() => ({
    design: hasPermission(user, 'web.pages.design'),
    editMasters: hasPermission(user, 'web.components.update'),
    publish: hasPermission(user, 'web.pages.publish'),
  }), [user]);
  const flush = useRef<(() => Promise<boolean>) | null>(null);
  useFlushBeforeNavigation(flush);
  const registerFlush = useCallback((handler: () => Promise<boolean>) => { flush.current = handler; }, []);
  useEffect(() => () => { flush.current = null; }, []);

  const load = useCallback(async () => {
    const [doc, pages, website, reusable, themes, websiteTheme, templates, menus] = await Promise.all([
      webApi.getDocument(websiteId, pageId),
      webApi.listPages(websiteId),
      webApi.getWebsite(websiteId),
      loadOptionalReusableComponents(t),
      webApi.listEnabledThemes().catch(() => ({ themes: [] })),
      webApi.getWebsiteTheme(websiteId).catch(() => ({ website_theme: null, effective_styles: {} })),
      webApi.listTemplates().catch(() => ({ templates: [] })),
      // The canvas draws a nav element's real items, so a header looks on the
      // canvas exactly like it will once published.
      webApi.getRenderableMenus(websiteId).catch(() => ({ menus: {} })),
    ]);
    const page = pages.pages.find((candidate) => candidate.id === pageId);
    if (!page) throw new Error(t('web.builder.page_metadata_not_found'));
    return {
      document: doc.document,
      revision: doc.revision,
      components: completeArtifactCatalog(doc.components, doc.document),
      title: page.title,
      context: website.website.name,
      contextUrl: `/web/${websiteId}`,
      migrated: doc.migrated_from_legacy,
      reusableComponents: reusable,
      themeDefinition: doc.theme_definition,
      themeOverrides: websiteTheme.website_theme?.theme_id === doc.theme_id ? websiteTheme.website_theme.overrides : {},
      bindingContext: doc.binding_context,
      themes: themes.themes,
      activeThemeId: doc.theme_id,
      menus: menus.menus ?? {},
      // The canvas re-asks for menus whenever the author switches its language.
      loadMenus: async (locale: string) => (await webApi.getRenderableMenus(websiteId, locale)).menus ?? {},
      artifact: pageArtifact(page),
      // The website's other pages, one click away in the title menu.
      siblings: pages.pages.map((candidate) => ({
        id: candidate.id,
        label: candidate.title,
        to: `/web/${websiteId}/builder/${candidate.id}`,
        hint: candidate.path ?? `/${candidate.slug}`,
        current: candidate.id === pageId,
      })),
      liveUrl: page.status === 'published' && !page.routing_meta?.wp_template ? webRenderUrls.publishedPage(page) : null,
      artifactOptions: {
        // A page cannot sit under itself or under one of its own children; the
        // server refuses either, and offering them would only produce an error.
        pages: eligibleParents(pages.pages, pageId).map((candidate) => ({ id: candidate.id, label: candidate.path ?? candidate.title })),
        templates: templates.templates.map((template) => ({ id: template.id, label: template.name })),
      },
    };
  }, [pageId, websiteId]);
  const save = useCallback((document: Parameters<typeof webApi.saveDocument>[2], revision: number) =>
    webApi.saveDocument(websiteId, pageId, document, revision), [pageId, websiteId]);
  const saveArtifact = useCallback(async (artifact: BuilderArtifact, previous: BuilderArtifact) => {
    if (artifact.contextType !== 'page' || previous.contextType !== 'page') throw new Error('Invalid Page settings payload.'); // i18n-ignore: programming error, never shown
    const patch: Partial<WebPage> = {};
    // `templateId` and `path` are not in this list on purpose: provenance is
    // recorded once at creation, and the address follows the hierarchy. Both are
    // shown read-only, and the server refuses them outright.
    const fields = [
      ['title', 'title'], ['slug', 'slug'], ['description', 'description'], ['themeId', 'theme_id'],
      ['seoTitle', 'seo_title'], ['seoDescription', 'seo_description'], ['parentId', 'parent_id'],
      ['position', 'position'],
    ] as const;
    for (const [local, remote] of fields) if (artifact[local] !== previous[local]) patch[remote] = artifact[local] as never;
    if (JSON.stringify(artifact.seoMeta) !== JSON.stringify(previous.seoMeta)) patch.seo_meta = artifact.seoMeta;
    if (JSON.stringify(artifact.routingMeta) !== JSON.stringify(previous.routingMeta)) patch.routing_meta = artifact.routingMeta;
    if (JSON.stringify(artifact.metadata) !== JSON.stringify(previous.metadata)) patch.metadata = artifact.metadata;
    if (Object.keys(patch).length === 0) return artifact;
    return pageArtifact((await webApi.updatePage(websiteId, pageId, patch)).page);
  }, [pageId, websiteId]);

  // A Page belongs to one website, so its Builder can reach that website's
  // asset library from every field that takes an image.
  return <><VisualDocumentEditor
    contextType="page"
    resourceKey={`${websiteId}:${pageId}`}
    load={load}
    save={save}
    saveArtifact={saveArtifact}
    backUrl={`/web/${websiteId}/pages`}
    registerFlush={registerFlush}
    capabilities={capabilities}
    userId={user?.id ?? null}
    onOpenComponent={capabilities.editMasters ? (componentId) => navigate(`/web/components/${componentId}/builder`) : undefined}
    onThemeChange={async (themeId) => {
      await webApi.updatePage(websiteId, pageId, { theme_id: themeId });
      const effective = await webApi.getDocument(websiteId, pageId);
      return { activeThemeId: effective.theme_id, themeDefinition: effective.theme_definition };
    }}
    onPreview={(flush) => openArtifactPreview(flush, webRenderUrls.page(websiteId, pageId), t)}
    // The draft as visitors will get it, in the authoring-preview context:
    // links report back instead of leaving the frame.
    livePreview={({ locale }) => webApi.renderPageHtml(websiteId, pageId, locale ?? undefined).then((result) => result.html)}
    onPublish={async (flush, revision) => {
      if (!await flush()) return;
      try {
        await webApi.publishPage(websiteId, pageId, revision);
        // Publishing is only finished once someone can see it, so the live URL
        // is offered right where the result is announced.
        const { page } = await webApi.getPage(websiteId, pageId);
        toast.success(t('web.builder.page_published_latest_saved'), {
          action: {
            label: t('web.builder.view_live_page'),
            onClick: () => window.open(webRenderUrls.publishedPage(page), '_blank'),
          },
        });
        return pageArtifact(page);
      } catch (error) {
        toast.error(error instanceof Error ? t('web.builder.publish_failed_message', { message: error.message }) : t('web.builder.publish_failed'));
      }
    }}
  /></>;
}

/** Every page except this one and its own descendants. */
function eligibleParents(pages: WebPage[], pageId: string): WebPage[] {
  const childrenOf = new Map<string, WebPage[]>();
  for (const page of pages) {
    const siblings = childrenOf.get(page.parent_id ?? '') ?? [];
    siblings.push(page);
    childrenOf.set(page.parent_id ?? '', siblings);
  }
  const excluded = new Set<string>([pageId]);
  const walk = (id: string) => {
    for (const child of childrenOf.get(id) ?? []) {
      if (excluded.has(child.id)) continue;
      excluded.add(child.id);
      walk(child.id);
    }
  };
  walk(pageId);
  return pages.filter((page) => !excluded.has(page.id));
}

function pageArtifact(page: WebPage): PageBuilderArtifact {
  return {
    contextType: 'page', title: page.title, slug: page.slug, description: page.description,
    themeId: page.theme_id, seoTitle: page.seo_title, seoDescription: page.seo_description,
    seoMeta: page.seo_meta, parentId: page.parent_id, templateId: page.template_id,
    position: page.position, path: page.path, routingMeta: page.routing_meta,
    metadata: page.metadata, status: page.status,
  };
}
