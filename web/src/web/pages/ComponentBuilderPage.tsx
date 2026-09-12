import { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import { useLocation, useNavigate, useParams } from 'react-router-dom';

import { VisualDocumentEditor, type ArtifactPanelContext, type OverrideLayer } from '../components/builder/VisualDocumentEditor';
import type { BuilderArtifact, ComponentBuilderArtifact } from '../components/builder/BuilderPolicyContext';
import { ComponentDefinitionPanel } from '../components/builder/ComponentDefinitionPanel';
import { ComponentNodeContract } from '../components/builder/ComponentNodeContract';
import {
  DEFAULT_VARIANT_ID, findVariant, insertableComponents, pruneOverrides, pruneProps, pruneSlots,
} from '../lib/document/componentAuthoring';
import type { DocumentNode, PageDocument } from '../lib/document/types';
import { authoringLocales } from '../lib/document/localize';
import {
  webApi, type ComponentPublicProp, type ComponentSlot, type ComponentUsage, type ComponentVariant, type WebComponent,
} from '../lib/webApi';
import { webRenderUrls } from '../lib/webApi';
import {
  completeArtifactCatalog, fetchRenderedHtml, loadPrimitiveCatalog, openArtifactPreview, placeholderPageContext, websitePreviewContext, workspaceLocales, useFlushBeforeNavigation,
} from '../lib/artifactWorkflow';
import { useTranslation } from '@/i18n/I18nProvider';
import { listBackUrl } from '../lib/listBackUrl';

/**
 * Component Studio — where the reusable building blocks of a site are authored.
 *
 * The canvas holds the Component's own element tree and any Components it
 * composes. The right panel is the Component's contract when nothing is
 * selected and the selected element's inspector when something is. Public
 * props, slots and variants are all authored by pointing at the canvas, so the
 * Studio never asks anyone to name an internal node.
 */
export default function ComponentBuilderPage() {
  const { t } = useTranslation();
  const { componentId = '' } = useParams<{ componentId: string }>();
  const navigate = useNavigate();
  // Opened from a library list: back returns to it, as it was filtered.
  const backUrl = listBackUrl(useLocation().state, '/web/components');

  const [props, setProps] = useState<ComponentPublicProp[]>([]);
  const [slots, setSlots] = useState<ComponentSlot[]>([]);
  const [variants, setVariants] = useState<ComponentVariant[]>([]);
  const [activeVariantId, setActiveVariantId] = useState<string>(DEFAULT_VARIANT_ID);
  const [usages, setUsages] = useState<ComponentUsage[]>([]);
  const [usagesError, setUsagesError] = useState<string | null>(null);
  const [definitionDirty, setDefinitionDirty] = useState(false);
  const [definitionVersion, setDefinitionVersion] = useState(0);

  const propsRef = useRef<ComponentPublicProp[]>([]);
  const slotsRef = useRef<ComponentSlot[]>([]);
  const variantsRef = useRef<ComponentVariant[]>([]);
  const definitionVersionRef = useRef(0);
  const activeComponentId = useRef(componentId);
  const flush = useRef<(() => Promise<boolean>) | null>(null);
  useFlushBeforeNavigation(flush);
  activeComponentId.current = componentId;

  const touchDefinition = useCallback(() => {
    setDefinitionVersion(++definitionVersionRef.current);
    setDefinitionDirty(true);
  }, []);
  const updateProps = useCallback((value: ComponentPublicProp[]) => { propsRef.current = value; setProps(value); touchDefinition(); }, [touchDefinition]);
  const updateSlots = useCallback((value: ComponentSlot[]) => { slotsRef.current = value; setSlots(value); touchDefinition(); }, [touchDefinition]);
  const updateVariants = useCallback((value: ComponentVariant[]) => { variantsRef.current = value; setVariants(value); touchDefinition(); }, [touchDefinition]);

  const load = useCallback(async () => {
    const [definition, metadata, catalog, themes, library] = await Promise.all([
      webApi.getComponentDefinition(componentId),
      webApi.getComponent(componentId),
      loadPrimitiveCatalog(),
      webApi.listEnabledThemes().catch(() => ({ themes: [] })),
      webApi.listComponents().catch(() => ({ components: [] as WebComponent[] })),
    ]);
    if (activeComponentId.current !== componentId) throw new Error('Component changed while loading.'); // i18n-ignore: stale-load guard, swallowed by the loader

    const publicProps = definition.public_props.map(normalizePublicProp);
    propsRef.current = publicProps;
    slotsRef.current = definition.slots;
    variantsRef.current = definition.variants;
    definitionVersionRef.current = 0;
    setDefinitionVersion(0);
    setProps(publicProps);
    setSlots(definition.slots);
    setVariants(definition.variants);
    setActiveVariantId(DEFAULT_VARIANT_ID);
    setUsages(metadata.usages ?? []);
    setUsagesError(null);
    setDefinitionDirty(false);
    // Bound values and menus preview with the website this Component is used
    // by, so the Studio shows what the Pages show.
    const context = await websitePreviewContext(metadata.usages ?? []);

    // A Component is authored under a Theme like everything else. It opens
    // under the Theme of the website that uses it — the fonts and colours its
    // Pages actually show — and only a Component used nowhere falls back to
    // the workspace default. The preview selector then answers "how does this
    // look under X?".
    const usedUnder = context.website
      ? await webApi.getWebsiteTheme(context.website.id).then((result) => result.website_theme?.theme_id ?? null).catch(() => null)
      : null;
    const previewTheme = themes.themes.find((theme) => theme.id === usedUnder)
      ?? themes.themes.find((theme) => theme.is_default)
      ?? themes.themes[0];
    return {
      document: definition.document,
      revision: definition.revision,
      components: completeArtifactCatalog(catalog, definition.document),
      // A Component may compose any Component that does not depend on it, so a
      // cycle can never be drawn in the first place.
      reusableComponents: insertableComponents(library.components ?? [], componentId),
      title: metadata.component.name,
      themes: themes.themes,
      activeThemeId: previewTheme?.id ?? null,
      themeDefinition: previewTheme?.resolved_definition ?? previewTheme?.definition,
      // A Component is not on a Page, so `page.*` bindings preview against the
      // same stand-in values the rendered preview uses.
      bindingContext: { ...placeholderPageContext(metadata.component.name, authoringLocales(definition.document, context.locales, await workspaceLocales())), data: context.data },
      menus: context.menus,
      loadMenus: context.loadMenus,
      artifact: componentArtifact(metadata.component),
    };
  }, [componentId]);

  const save = useCallback(async (document: PageDocument, revision: number) => {
    let currentRevision = revision;
    while (true) {
      if (activeComponentId.current !== componentId) return { revision: currentRevision };
      const savingVersion = definitionVersionRef.current;
      // The contract is pruned against the document being saved, so removing an
      // element can never leave a prop, slot or variant pointing at nothing.
      const cleanProps = pruneProps(propsRef.current, document.root);
      const cleanSlots = pruneSlots(slotsRef.current, document.root);
      const cleanVariants = variantsRef.current.map((variant) => ({
        ...variant,
        node_overrides: pruneOverrides(variant.node_overrides, document.root),
      }));
      const result = await webApi.saveComponentDefinition(componentId, {
        document,
        public_props: structuredClone(cleanProps),
        slots: structuredClone(cleanSlots),
        variants: structuredClone(cleanVariants),
        expected_revision: currentRevision,
      });
      currentRevision = result.revision;
      if (activeComponentId.current !== componentId) return { revision: currentRevision };
      if (definitionVersionRef.current === savingVersion) {
        propsRef.current = cleanProps;
        slotsRef.current = cleanSlots;
        variantsRef.current = cleanVariants;
        setProps(cleanProps);
        setSlots(cleanSlots);
        setVariants(cleanVariants);
        setDefinitionDirty(false);
        return { revision: currentRevision };
      }
    }
  }, [componentId]);

  const registerFlush = useCallback((handler: () => Promise<boolean>) => { flush.current = handler; }, []);
  useEffect(() => () => { flush.current = null; }, []);

  const refreshUsages = useCallback(() => {
    webApi.getComponentUsages(componentId)
      .then((result) => { if (activeComponentId.current === componentId) { setUsages(result.usages ?? []); setUsagesError(null); } })
      .catch(() => setUsagesError(t('web.components.builder.usage_information_unavailable_right')));
  }, [componentId]);

  const saveArtifact = useCallback(async (artifact: BuilderArtifact, previous: BuilderArtifact) => {
    if (artifact.contextType !== 'component' || previous.contextType !== 'component') throw new Error('Invalid Component settings payload.'); // i18n-ignore: programming error, never shown
    const patch: Partial<WebComponent> = {};
    if (artifact.name !== previous.name) patch.name = artifact.name;
    if (artifact.identifier !== previous.identifier) patch.identifier = artifact.identifier;
    if (artifact.category !== previous.category) patch.category = artifact.category;
    if (artifact.description !== previous.description) patch.description = artifact.description;
    if (artifact.icon !== previous.icon) patch.icon = artifact.icon;
    if (JSON.stringify(artifact.metadata) !== JSON.stringify(previous.metadata)) patch.metadata = artifact.metadata;
    if (Object.keys(patch).length === 0) return artifact;
    return componentArtifact((await webApi.updateComponent(componentId, patch)).component);
  }, [componentId]);

  // Slot regions are outlined on the canvas so their boundaries are visible
  // while authoring without appearing in the rendered design.
  const canvasRegions = useMemo(
    () => Object.fromEntries(slots.map((slot) => [slot.target_node_id, `Slot: ${slot.name}`])),
    [slots],
  );

  const activeVariant = findVariant(variants, activeVariantId);
  const overrideLayer: OverrideLayer | undefined = activeVariant && activeVariant.id !== DEFAULT_VARIANT_ID
    ? {
        label: activeVariant.name || 'this variant',
        overrides: activeVariant.node_overrides,
        onChange: (node_overrides) => updateVariants(variantsRef.current.map((item) => item.id === activeVariant.id ? { ...item, node_overrides } : item)),
        onExit: () => setActiveVariantId(DEFAULT_VARIANT_ID),
      }
    : undefined;

  const artifactPanel = useCallback((context: ArtifactPanelContext) => (
    <ComponentDefinitionPanel
      document={context.document}
      catalog={context.elementCatalog}
      props={props}
      slots={slots}
      variants={variants}
      activeVariantId={activeVariantId}
      usages={usages}
      usagesError={usagesError}
      onProps={updateProps}
      onSlots={updateSlots}
      onVariants={updateVariants}
      onActiveVariant={setActiveVariantId}
      onSelectNode={context.selectNode}
    />
  ), [activeVariantId, props, slots, updateProps, updateSlots, updateVariants, usages, usagesError, variants]);

  const nodeSections = useCallback((node: DocumentNode, context: ArtifactPanelContext) => (
    <ComponentNodeContract
      node={node}
      root={context.document?.root.children[0] ?? null}
      element={context.elementCatalog.find((item) => item.tag === node.props.tag)}
      props={props}
      slots={slots}
      onProps={updateProps}
      onSlots={updateSlots}
      onRenameNode={context.renameNode}
    />
  ), [props, slots, updateProps, updateSlots]);

  // A Component is placed on any website, so its media fields browse the shared
  // library — the files that are valid wherever the Component ends up.
  return <><VisualDocumentEditor
    contextType="component"
    resourceKey={componentId}
    load={load}
    save={save}
    saveArtifact={saveArtifact}
    backUrl={backUrl}
    registerFlush={registerFlush}
    singleTopLevel
    externalDirty={definitionDirty}
    externalVersion={definitionVersion}
    componentPublicProps={props}
    onSaved={refreshUsages}
    overrideLayer={overrideLayer}
    artifactPanel={artifactPanel}
    nodeSections={nodeSections}
    documentSlots={slots}
    canvasRegions={canvasRegions}
    onOpenComponent={(id) => navigate(`/web/components/${id}/builder`)}
    // Previewing a Component uses whichever Theme the Studio is currently
    // trying, so what opens matches what the canvas is showing.
    onPreview={(flushChanges, themeId) => openArtifactPreview(
      flushChanges,
      webRenderUrls.component(componentId, themeId),
      t,
      t('web.builder.this_component'),
    )}
    livePreview={({ themeId }) => fetchRenderedHtml(webRenderUrls.component(componentId, themeId))}
  /></>;
}

function normalizePublicProp(prop: ComponentPublicProp): ComponentPublicProp {
  if (Array.isArray(prop.targets)) return prop;
  const legacy = prop as unknown as { target_node_id?: unknown; target_prop?: unknown };
  return {
    ...prop,
    targets: typeof legacy.target_node_id === 'string' && typeof legacy.target_prop === 'string'
      ? [{ node_id: legacy.target_node_id, prop: legacy.target_prop }]
      : [],
  };
}

function componentArtifact(component: WebComponent): ComponentBuilderArtifact {
  return {
    contextType: 'component',
    name: component.name,
    identifier: component.identifier,
    category: component.category,
    description: component.description,
    icon: component.icon,
    metadata: component.metadata,
    revision: component.revision,
  };
}
