import { useCallback, useEffect, useRef, useState } from 'react';
import { useLocation, useNavigate, useParams } from 'react-router-dom';
import { VisualDocumentEditor } from '../components/builder/VisualDocumentEditor';
import type { BuilderArtifact, TemplateBuilderArtifact } from '../components/builder/BuilderPolicyContext';
import { TemplateProvenancePanel } from '../components/builder/TemplateProvenancePanel';
import { authoringLocales } from '../lib/document/localize';
import { emptyThemeDefinition, themeDefinitionFromStudio } from '../lib/theme';
import { webApi, webRenderUrls, type TemplateUsage, type WebTemplate } from '../lib/webApi';
import {
  completeArtifactCatalog, fetchRenderedHtml, loadOptionalReusableComponents, loadPrimitiveCatalog, openArtifactPreview,
  placeholderPageContext, websitePreviewContext, workspaceLocales, useFlushBeforeNavigation,
} from '../lib/artifactWorkflow';
import { useTranslation } from '@/i18n/I18nProvider';
import { listBackUrl } from '../lib/listBackUrl';

/**
 * Page Template Builder — the starting point Pages are created from.
 *
 * A template composes Components exactly as a Page does, which is why it shares
 * the Page Builder's canvas, Layers, Inspector and preview. What differs is what
 * the artifact means: every Page created from this template keeps inheriting
 * it, so an edit here reaches each of them (except what a Page overrode or
 * detached). The settings panel names those Pages rather than leaving the reach
 * of an edit to be discovered.
 *
 * A template is not on a website, but its Components may bind to one's data
 * (`data.*`). So the canvas previews bound values with the data of the website
 * the template is used by — the same values its Pages show — instead of the
 * Components' placeholder text, which would make the template look different
 * from every Page made from it.
 */
export default function TemplateBuilderPage() {
  const { t } = useTranslation();
  const { templateId = '' } = useParams<{ templateId: string }>();
  const navigate = useNavigate();
  // Opened from a library list: back returns to it, as it was filtered.
  const backUrl = listBackUrl(useLocation().state, '/web/templates');
  const [usages, setUsages] = useState<TemplateUsage[]>([]);
  const [usagesError, setUsagesError] = useState<string | null>(null);
  const [dataWebsite, setDataWebsite] = useState<{ id: string; name: string } | null>(null);
  const activeTemplateId = useRef(templateId);
  activeTemplateId.current = templateId;
  const flush = useRef<(() => Promise<boolean>) | null>(null);
  useFlushBeforeNavigation(flush);
  const registerFlush = useCallback((handler: () => Promise<boolean>) => { flush.current = handler; }, []);
  useEffect(() => () => { flush.current = null; }, []);

  const load = useCallback(async () => {
    const [document, metadata, reusable, catalog, themes, provenance] = await Promise.all([
      webApi.getTemplateDocument(templateId),
      webApi.getTemplate(templateId),
      loadOptionalReusableComponents(t),
      loadPrimitiveCatalog(),
      webApi.listEnabledThemes().catch(() => ({ themes: [] })),
      webApi.getTemplateUsages(templateId).catch(() => null),
    ]);
    if (activeTemplateId.current !== templateId) throw new Error('Template changed while loading.'); // i18n-ignore: stale-load guard, swallowed by the loader
    setUsages(provenance?.usages ?? []);
    setUsagesError(provenance ? null : t('web.templates.builder.pages_created_template_not'));
    const theme = themes.themes.find((candidate) => candidate.id === metadata.template.theme_id);
    const context = await websitePreviewContext(provenance?.usages ?? []);
    setDataWebsite(context.website);
    return {
      document: document.document,
      revision: document.revision,
      components: completeArtifactCatalog(catalog, document.document),
      reusableComponents: reusable,
      title: metadata.template.name,
      themes: themes.themes,
      activeThemeId: metadata.template.theme_id,
      themeDefinition: theme?.resolved_definition ?? theme?.definition,
      // A template is not on a Page, so `page.*` bindings preview against the
      // same stand-in values the rendered preview uses; `data.*` bindings
      // preview with the data of the website the template is used by.
      bindingContext: { ...placeholderPageContext(metadata.template.name, authoringLocales(document.document, context.locales, await workspaceLocales())), data: context.data },
      menus: context.menus,
      loadMenus: context.loadMenus,
      artifact: templateArtifact(metadata.template),
    };
  }, [templateId]);

  const save = useCallback((document: Parameters<typeof webApi.saveTemplateDocument>[1], revision: number) =>
    webApi.saveTemplateDocument(templateId, document, revision), [templateId]);

  const saveArtifact = useCallback(async (artifact: BuilderArtifact, previous: BuilderArtifact) => {
    if (artifact.contextType !== 'page_template' || previous.contextType !== 'page_template') throw new Error('Invalid Template settings payload.'); // i18n-ignore: programming error, never shown
    const patch: Partial<WebTemplate> = {};
    const fields = [['name', 'name'], ['identifier', 'identifier'], ['description', 'description'], ['thumbnailUrl', 'thumbnail_url'], ['themeId', 'theme_id']] as const;
    for (const [local, remote] of fields) if (artifact[local] !== previous[local]) patch[remote] = artifact[local] as never;
    if (JSON.stringify(artifact.metadata) !== JSON.stringify(previous.metadata)) patch.metadata = artifact.metadata;
    if (Object.keys(patch).length === 0) return artifact;
    return templateArtifact((await webApi.updateTemplate(templateId, patch)).template);
  }, [templateId]);

  const artifactPanel = useCallback(() => (
    <TemplateProvenancePanel usages={usages} error={usagesError} dataWebsite={dataWebsite} />
  ), [usages, usagesError, dataWebsite]);

  // A template is not on one website, so every media field in it browses the
  // shared library — the only files that stay valid for each site created from
  // this template.
  return <><VisualDocumentEditor
    contextType="page_template"
    resourceKey={templateId}
    load={load}
    save={save}
    saveArtifact={saveArtifact}
    backUrl={backUrl}
    registerFlush={registerFlush}
    artifactPanel={artifactPanel}
    onOpenComponent={(componentId) => navigate(`/web/components/${componentId}/builder`)}
    onPreview={(flushChanges) => openArtifactPreview(flushChanges, webRenderUrls.template(templateId), t)}
    livePreview={() => fetchRenderedHtml(webRenderUrls.template(templateId))}
    onThemeChange={async (themeId) => {
      await webApi.updateTemplate(templateId, { theme_id: themeId });
      const themes = await webApi.listEnabledThemes().catch(() => ({ themes: [] }));
      const theme = themes.themes.find((candidate) => candidate.id === themeId);
      return {
        activeThemeId: themeId,
        themeDefinition: theme?.resolved_definition ?? theme?.definition ?? themeDefinitionFromStudio(emptyThemeDefinition()),
      };
    }}
  /></>;
}

function templateArtifact(template: WebTemplate): TemplateBuilderArtifact {
  return {
    contextType: 'page_template', name: template.name, identifier: template.identifier,
    description: template.description, thumbnailUrl: template.thumbnail_url,
    themeId: template.theme_id, metadata: template.metadata, revision: template.revision,
    isDefault: template.is_default,
  };
}
