/**
 * Visual Builder — document-mode canvas.
 *
 * Editing model: the page is a hierarchical document. Every interaction
 * produces deterministic document operations applied client-side (instant)
 * and persisted via the document API (debounced). The canvas iframe runs a
 * runtime that renders the same tree with the same class names as the PHP
 * production renderer, so editing and output never diverge.
 *
 * Selection model: there is one selection, and it is a *rendered* node. The
 * canvas, Layers, the selection bar, the inspector and the context menu all
 * read it from the same index (`lib/document/selection`) and the same tree
 * (`lib/document/hierarchy`), so they cannot disagree about what is selected,
 * who owns it, or what may be done with it.
 */

import { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import { useNavigate } from 'react-router-dom';
import { toast } from '@/components/ui/sonner';
import { loadPrimitiveCatalog } from '../../lib/artifactWorkflow';
import { useConfirm } from '@/components/useConfirm';
import { host } from '@/lib/host';
import { Button } from '@/components/ui/button';
import {
  ArrowDown, ArrowUp, Blocks, Copy, CornerLeftUp, Eye, EyeOff, ExternalLink, FileText, Globe, Keyboard, Languages, Layers,
  Loader2, Maximize2, Monitor, MousePointerClick, PenLine, Plus, RefreshCw, Rocket, Save, Search, Settings2, Smartphone, Sparkles, Tablet, Trash2,
  Type, X, ClipboardPaste, RotateCcw, Unlink, type LucideIcon,
} from 'lucide-react';

import { Segments, type Segment } from '../layout/Chrome';
import { IMMERSIVE_VIEWPORT_WIDTHS, SurfaceState } from '../layout/ImmersiveChrome';
import { STUDIO_FRAME_CLASS, StudioCanvas } from '../layout/StudioCanvas';
import {
  CanvasNotice, CanvasNoticeButton, CanvasTips, EditorFrame, startsOnPhone, EditorInspector, EditorPanel, EditorTopBar, ShellTooltip,
  ViewControls, ZOOM_MAX, ZOOM_MIN, useEditorPanels, type DocumentMenuEntry, type ToolItem,
} from '../shell/EditorShell';
import { CommandPalette, ShortcutSheet, type EditorCommand, type ShortcutGroup } from '../shell/CommandPalette';
import { isTypingTarget } from '../shell/keys';
import { LayerTree, type DropPosition } from './LayerTree';
import { ComponentPalette } from './ComponentPalette';
import { NodeInspector, type InspectorView } from './NodeInspector';
import { ReusableComponentPalette, placedComponentIds } from './ReusableComponentPalette';
import { ReusableInstanceInspector } from './ReusableInstanceInspector';
import { AiDialog } from './AiDialog';
import { ArtifactSidebar } from './ArtifactSidebar';
import { BuilderEmptyState, PanelNotice } from './BuilderChrome';
import { ContentInspector, TranslationNotice } from './ContentInspector';
import { InspectorHeader, NodeActionButtons, type InspectorPathStep, type InspectorSubject, type NodeAction } from './InspectorHeader';
import { CanvasContextMenu, type ContextMenuState } from './CanvasContextMenu';
import { canvasPick, inspectorTabsFor, parseStoredTab, picks, selectionForMode, tabForShortcut, type InspectorTab } from '../../lib/document/editingModes';
import { CLASS_FIELDS } from '../../lib/tailwind/fields';
import {
  annotateCanvas, buildSelectionIndex, contentFieldDrift, contentFields, deepOperation, focusFieldFor, localizedProp,
  resetOverride, resolveSelection, type SelectionContext,
} from '../../lib/document/selection';
import {
  authoredSubtree, buildHierarchy, containerChildren, containerOf, containerParent, containerRenderedId, dropDestination,
  duplicateRendered, editableHierarchy, findHierarchyNode, hierarchyPath, insertInto, insertionTarget, locationOf, moveRendered,
  removeRendered, renderedAncestors, renderedIdFor, templateOriginOf,
  type Container, type HierarchyNode, type Location,
} from '../../lib/document/hierarchy';
import { componentParts, renderForCanvas } from '../../lib/tailwind/canvas';
import { themeToTailwind } from '../../lib/tailwind/themeBridge';
import { loadAssetBase, resolveCssAssetUrls, resolveDocumentAssets } from '../../lib/assets';
import { CANVAS_RUNTIME_JS, type CanvasTool, type CanvasWordingStrings } from '../../lib/document/runtime';
import { ShortcodesToggle } from '../preview/ShortcodesToggle';
import { useShortcodes } from '../../lib/shortcodes';
import { useWordPressHtml } from '../../lib/document/wordpressCanvas';
import { formMarkupLoader, referencedFormIds, type CanvasFormMarkup, type CanvasManagedForm } from '../../lib/document/managedFormCanvas';
import { FLOWBITE_CANVAS_BOOTSTRAP, FLOWBITE_RUNTIME_JS } from '../../lib/tailwind/flowbiteRuntime';
import { DocumentOpError, applyOperation, findNode } from '../../lib/document/operations';
import { createEmptyNode, TEMPLATE_CONTENT_TYPE } from '../../lib/document/types';
import { continueBurst, type EditBurst } from '../../lib/document/history';
import type {
  ComponentDefinition,
  Device,
  DocumentNode,
  DocumentOperation,
  HtmlElementDefinition,
  PaletteInsert,
  PageDocument,
} from '../../lib/document/types';
import { webApi, webRenderUrls, type ComponentInstanceProps, type ComponentPublicProp, type ComponentSlot, type RenderableMenu, type WebComponent, type WebTheme } from '../../lib/webApi';
import { detachComponentInstance } from '../../lib/document/componentResolver';
import { registryLabel, unresolvedComponentWording } from '../../lib/i18n';
import { applyOverrides, authoredPropValues, nodeLabel, recordOverrideOperation, type OverrideMap } from '../../lib/document/componentAuthoring';
import { resolveDocumentBindingsWithScopes, type BindingContext } from '../../lib/document/bindings';
import { localizedCanvas } from '../../lib/document/localizedCanvas';
import { compileThemeCss, emptyThemeDefinition, themeDefinitionFromStorage, themeDefinitionFromStudio, themeRuntimeTokens, type ThemeDefinition } from '../../lib/theme';
import {
  BuilderPolicyProvider,
  useBuilderPolicy,
  type BuilderArtifact,
  type BuilderArtifactOptions,
  type BuilderContextType,
} from './BuilderPolicyContext';
import { useTranslation, type TranslateFn } from '@/i18n/I18nProvider';
import { useRichTranslation } from '@/i18n/rich';
import { errorMessage } from '@/i18n/errors';

/** The one trio, shared with the Studios — see `IMMERSIVE_VIEWPORT_WIDTHS`. */
const VIEWPORT_WIDTHS = IMMERSIVE_VIEWPORT_WIDTHS;

/** The CSS properties the inspector's fields own — what the canvas reports for the selection. */
const COMPUTED_PROPERTIES = [...new Set(CLASS_FIELDS.map((field) => field.property))];

/** The rail's two panels: the library things are added from, and the hierarchy. */
type RailPanel = 'add' | 'layers';

/** The first step of a selection's path: the document itself. */
const ROOT_STEP = '__document__';

const TAB_LABELS: Record<InspectorTab, { label: string; description: string }> = {
  content: { label: 'web.builder.tab.content', description: 'web.builder.tab.content_hint' },
  layout: { label: 'web.builder.tab.layout', description: 'web.builder.tab.layout_hint' },
  style: { label: 'web.builder.tab.style', description: 'web.builder.tab.style_hint' },
  advanced: { label: 'web.builder.tab.advanced', description: 'web.builder.tab.advanced_hint' },
};

/**
 * The markup of the managed forms the canvas draws: Form Studio's own preview
 * render (the published form, without a token), once per form revision for
 * every Builder in this tab.
 */
const loadFormMarkup = formMarkupLoader((formId) => webApi.getFormPreview(formId).then((preview) => preview.html));

interface ClipboardPayload {
  node: DocumentNode;
}

interface SaveGenerationContext {
  generation: number;
  revision: number;
  queue: Promise<void>;
  queuedVersion: number;
  adapter: VisualDocumentEditorProps['save'];
  guard?: VisualDocumentEditorProps['beforeSave'];
}

type FlushRegistrar = {
  bivarianceHack(flush: (() => Promise<boolean>) | null): void;
}['bivarianceHack'];

export type { BuilderContextType } from './BuilderPolicyContext';

/** What the artifact settings panel needs to talk about the document in product terms. */
export interface ArtifactPanelContext {
  document: PageDocument | null;
  elementCatalog: HtmlElementDefinition[];
  selectNode: (nodeId: string) => void;
  /** Name a node from a domain panel, e.g. so a slot's region reads as itself. */
  renameNode: (nodeId: string, name: string) => void;
}

/**
 * An editing layer that records differences instead of changing the document.
 *
 * A Component variant is exactly this: same structure, different values. While
 * a layer is active the canvas shows the result, value edits are written into
 * the layer, and structural edits are refused — structure belongs to the
 * Component, not to one of its looks.
 */
export interface OverrideLayer {
  label: string;
  overrides: OverrideMap;
  onChange: (overrides: OverrideMap) => void;
  onExit: () => void;
}

export interface VisualDocumentResource {
  document: PageDocument;
  revision: number;
  components: ComponentDefinition[];
  title: string;
  context?: string;
  /** Where the context crumb leads, e.g. the Website a Page belongs to. */
  contextUrl?: string;
  migrated?: boolean;
  reusableComponents?: WebComponent[];
  themeDefinition?: ThemeDefinition;
  themeOverrides?: Record<string, unknown>;
  bindingContext?: BindingContext;
  themes?: WebTheme[];
  activeThemeId?: string | null;
  artifact: BuilderArtifact;
  artifactOptions?: BuilderArtifactOptions;
  /**
   * Website menus a `nav` element can render, keyed by identifier.
   *
   * Supplied only where there is one website to resolve against — a Page. A
   * Component or Template is workspace-scoped, so it deliberately passes none
   * and the canvas says the menu resolves per website instead of pretending it
   * is missing.
   */
  menus?: Record<string, RenderableMenu>;
  /**
   * Re-resolves the menus in one language.
   *
   * Menu labels and links are per locale just like page content, so when the
   * canvas changes language its navigation has to follow. Only a Page can
   * supply this — a Component or Template has no one website to resolve
   * against.
   */
  loadMenus?: (locale: string) => Promise<Record<string, RenderableMenu>>;
  /**
   * The documents next to this one — a website's other pages — so the title
   * menu switches between them without the way back through the list.
   */
  siblings?: Array<{ id: string; label: string; to: string; hint?: string; current?: boolean }>;
  /** The published address, when there is one to open. */
  liveUrl?: string | null;
}

interface VisualDocumentEditorProps {
  contextType: BuilderContextType;
  resourceKey: string;
  load: () => Promise<VisualDocumentResource>;
  save: (document: PageDocument, expectedRevision: number) => Promise<{ revision: number }>;
  backUrl: string;
  singleTopLevel?: true | string;
  /** The theme id is passed because a Component previews under whatever theme the Studio is trying. */
  onPreview?: (flush: () => Promise<boolean>, themeId: string | null) => void | Promise<void>;
  /**
   * The artifact as visitors get it — the production renderer's HTML with the
   * site's own runtimes (motion, live effects, consent, forms) — shown in the
   * canvas itself by Preview. The editing canvas draws the document without
   * those scripts; this is where the page is seen as it will run.
   */
  livePreview?: (context: { locale: string | null; themeId: string | null }) => Promise<string>;
  /** Returning the artifact lets publishing update what the panel says about it. */
  onPublish?: (flush: () => Promise<boolean>, revision: number) => void | Promise<BuilderArtifact | void>;
  artifactPanel?: (context: ArtifactPanelContext) => React.ReactNode;
  /** Extra inspector sections for the selected node, e.g. the Component contract. */
  nodeSections?: (node: DocumentNode, context: ArtifactPanelContext) => React.ReactNode;
  overrideLayer?: OverrideLayer;
  /** The slots this document itself declares — a Component's, in its Studio — so their regions read as slots. */
  documentSlots?: ComponentSlot[];
  /** Named authoring regions drawn on the canvas as editor chrome, keyed by node id. */
  canvasRegions?: Record<string, string>;
  /** Open a Component's own Studio — how master editing is reached from an instance. */
  onOpenComponent?: (componentId: string) => void;
  saveArtifact: (artifact: BuilderArtifact, previous: BuilderArtifact) => Promise<BuilderArtifact>;
  externalDirty?: boolean;
  externalVersion?: number;
  onSaved?: () => void;
  beforeSave?: () => boolean;
  registerFlush?: FlushRegistrar;
  componentPublicProps?: ComponentPublicProp[];
  onThemeChange?: (themeId: string | null) => Promise<{ activeThemeId?: string | null; themeDefinition?: ThemeDefinition } | undefined>;
  /**
   * What this user may do here. Design covers structure, styles and Component
   * usage; without it the Builder is a content editor and never offers a way
   * into either. Master editing is a separate right, since it changes every
   * page at once. Everything defaults to allowed so the other Builders keep
   * working unchanged.
   */
  capabilities?: BuilderCapabilities;
  /** Identifies whose mode preference to remember. */
  userId?: string | number | null;
}

export interface BuilderCapabilities {
  design: boolean;
  editMasters: boolean;
  publish: boolean;
}

const FULL_CAPABILITIES: BuilderCapabilities = { design: true, editMasters: true, publish: true };

export function VisualDocumentEditor({
  contextType,
  ...props
}: VisualDocumentEditorProps) {
  return <BuilderPolicyProvider contextType={contextType}><VisualDocumentEditorInner {...props} /></BuilderPolicyProvider>;
}

type VisualDocumentEditorInnerProps = Omit<VisualDocumentEditorProps, 'contextType'>;

function VisualDocumentEditorInner({
  resourceKey,
  load,
  save,
  backUrl,
  singleTopLevel,
  onPreview,
  livePreview,
  onPublish,
  artifactPanel,
  saveArtifact,
  externalDirty = false,
  externalVersion = 0,
  onSaved,
  beforeSave,
  registerFlush,
  componentPublicProps,
  onThemeChange,
  nodeSections,
  overrideLayer,
  documentSlots,
  canvasRegions,
  onOpenComponent,
  capabilities = FULL_CAPABILITIES,
  userId = null,
}: VisualDocumentEditorInnerProps) {
  const { t, locale } = useTranslation();
  const rt = useRichTranslation();
  const policy = useBuilderPolicy();
  const topLevelConstraint = singleTopLevel ?? (policy.singleTopLevel ? true : undefined);

  // ── Inspector tab ──────────────────────────────────────────
  // The canvas has no modes (lib/document/editingModes): a click takes what
  // was pointed at, arranging is always at hand for someone who may design.
  // What the old modes split — words, arrangement, looks, the technical
  // rest — is the inspector's tabs, and the tab chosen stays chosen from one
  // selection to the next and from one visit to the next. Someone who may
  // only edit content gets Content alone and never a way into structure.
  const canDesign = capabilities.design;
  const pick = canvasPick(canDesign);
  const [inspectorTab, setInspectorTabState] = useState<InspectorTab>(() => (canDesign ? readStoredTab(userId) ?? 'content' : 'content'));
  const setInspectorTab = useCallback((tab: InspectorTab) => {
    if (tab !== 'content' && !canDesign) return;
    setInspectorTabState(tab);
    storeTab(userId, tab);
  }, [canDesign, userId]);
  useEffect(() => {
    if (!canDesign) setInspectorTabState('content');
  }, [canDesign]);

  // ── Preview ────────────────────────────────────────────────
  // The canvas shows the artifact as visitors will get it, rendered by the
  // production renderer with the site's runtimes, in place of the editing
  // canvas — same frame, device and zoom.
  const shortcodes = useShortcodes();
  const [previewing, setPreviewing] = useState(false);
  const [previewHtml, setPreviewHtml] = useState<string | null>(null);
  const [previewLoading, setPreviewLoading] = useState(false);
  const previewFrameRef = useRef<HTMLIFrameElement>(null);
  // What the editing canvas drew: floating layers it can hide, effects only
  // the preview runs.
  const [canvasInfo, setCanvasInfo] = useState({ overlays: 0, effects: 0 });
  const [overlaysVisible, setOverlaysVisible] = useState(false);
  // Where the next library insert lands when a "+" on the canvas chose it:
  // before or after a block, instead of after the selection.
  const [insertAt, setInsertAt] = useState<{ targetId: string; position: 'before' | 'after' } | null>(null);
  // The palette and the shortcut sheet, both reachable from every key and button.
  const [paletteOpen, setPaletteOpen] = useState(false);
  const [shortcutsOpen, setShortcutsOpen] = useState(false);
  const [aiOpen, setAiOpen] = useState(false);
  // What the canvas draws for the selection, so a field nothing sets still
  // names its real value.
  const [computedStyles, setComputedStyles] = useState<{ nodeId: string | null; values: Record<string, string> }>({ nodeId: null, values: {} });

  // ── Core state ─────────────────────────────────────────────
  const [documentState, setDocumentState] = useState<PageDocument | null>(null);
  /** Where the installation serves managed assets from; empty means this origin. */
  const [assetBase, setAssetBase] = useState('');
  const [, setRevision] = useState(0);
  const [components, setComponents] = useState<ComponentDefinition[]>([]);
  // The element catalogue is worded by the server in the request's language:
  // a language switch fetches it again and swaps the server's entries in
  // place, leaving the document and anything derived from it untouched.
  const catalogLocale = useRef(locale);
  useEffect(() => {
    if (catalogLocale.current === locale) return;
    catalogLocale.current = locale;
    let active = true;
    void loadPrimitiveCatalog().then((fresh) => {
      if (!active) return;
      const byType = new Map(fresh.map((definition) => [definition.type, definition]));
      setComponents((current) => current.map((definition) => byType.get(definition.type) ?? definition));
    }).catch(() => undefined);
    return () => { active = false; };
  }, [locale]);
  const [reusableComponents, setReusableComponents] = useState<WebComponent[]>([]);
  // Managed forms a `form` element may reference, so the canvas can draw the
  // form it will render — or at least name it — instead of an anonymous box.
  const [managedForms, setManagedForms] = useState<Record<string, CanvasManagedForm>>({});
  const [formsListed, setFormsListed] = useState(false);
  const loadManagedForms = useCallback(() => webApi.listForms().then((result) => setManagedForms(Object.fromEntries(
    (result.forms ?? []).map((form) => [
      form.id,
      { name: form.name, field_count: form.field_count, step_count: form.step_count, status: form.status, revision: form.revision, updated_at: form.updated_at },
    ]),
  ))).finally(() => setFormsListed(true)), []);
  // The markup of each form the document references, by form id; null where
  // it could not be loaded, and the canvas keeps its placeholder there.
  const [formMarkup, setFormMarkup] = useState<Record<string, CanvasFormMarkup | null>>({});
  const [menus, setMenus] = useState<Record<string, RenderableMenu> | null>(null);
  const menuLoaderRef = useRef<((locale: string) => Promise<Record<string, RenderableMenu>>) | undefined>(undefined);
  // Page builders key on "<websiteId>:<pageId>"; other builders have no website.
  const websiteIdFromKey = resourceKey.includes(':') ? resourceKey.split(':')[0] : null;
  const [pageName, setPageName] = useState('');
  const [websiteName, setWebsiteName] = useState('');
  const [contextUrl, setContextUrl] = useState<string | undefined>(undefined);
  const [themeTokens, setThemeTokens] = useState<Record<string, unknown>>({});
  const [themeDefinition, setThemeDefinition] = useState<ThemeDefinition>(() => themeDefinitionFromStudio(emptyThemeDefinition()));
  const [themeOverrides, setThemeOverrides] = useState<Record<string, unknown>>({});
  const [themes, setThemes] = useState<WebTheme[]>([]);
  const [activeThemeId, setActiveThemeId] = useState<string>('none');
  const [changingTheme, setChangingTheme] = useState(false);
  const [artifact, setArtifact] = useState<BuilderArtifact | null>(null);
  const [artifactOptions, setArtifactOptions] = useState<BuilderArtifactOptions>({});
  const [artifactDirty, setArtifactDirty] = useState(false);
  const [artifactSaving, setArtifactSaving] = useState(false);
  const [bindingContext, setBindingContext] = useState<BindingContext>({});
  const [siblings, setSiblings] = useState<NonNullable<VisualDocumentResource['siblings']>>([]);
  const [liveUrl, setLiveUrl] = useState<string | null>(null);
  const [loading, setLoading] = useState(true);
  const [loadError, setLoadError] = useState<string | null>(null);
  const [loadAttempt, setLoadAttempt] = useState(0);
  const [saving, setSaving] = useState(false);
  const [isDirty, setIsDirty] = useState(false);

  // ── Editor state ───────────────────────────────────────────
  // The selection is a *rendered* id: for a node the document holds directly
  // it is the node's own id, for a node inside a Component instance it is the
  // scoped id the canvas draws. `resolveSelection` maps it back to where the
  // value is authored.
  const [selectedNodeId, setSelectedNodeId] = useState<string | null>(null);
  // Where the current selection was made. A click on the canvas is already in
  // view; a selection from a panel, the breadcrumb or an insert is scrolled to.
  const selectionOriginRef = useRef<'canvas' | 'panel'>('panel');
  // Which content field a canvas click asked for, so the inspector opens on it.
  const [focusField, setFocusField] = useState<string | null>(null);
  // Content inserted into a slot gets its rendered id only once the canvas
  // has drawn it; this remembers what to select as soon as that happens.
  const pendingSelectionRef = useRef<{ ownerRenderedId: string; authoredId: string } | null>(null);
  const [contextMenu, setContextMenu] = useState<ContextMenuState | null>(null);
  // A phone opens the canvas on the phone width: a desktop page scaled into
  // a phone's screen is too small to point at.
  const [viewport, setViewport] = useState<Device>(() => (startsOnPhone() ? 'mobile' : 'desktop'));
  // The language the canvas renders in. Locale is render state: switching it
  // re-renders the canvas in place, it never navigates or reloads the document.
  const [canvasLocale, setCanvasLocale] = useState<string | null>(null);
  const [zoom, setZoom] = useState(1);
  const [fitMode, setFitMode] = useState(false);
  const [canvasSize, setCanvasSize] = useState({ width: 0, height: 0 });
  // The add panel's library, where a Builder offers both Elements and Components.
  const [libraryTab, setLibraryTab] = useState<'elements' | 'components'>(policy.insertionPanel);
  // Layers in full, or pruned to what carries content — an editor's view.
  const [layersContentOnly, setLayersContentOnly] = useState(!canDesign);
  const { confirm, dialog: confirmDialog } = useConfirm();
  // The rail, its panel and the inspector, with the same window reflexes as
  // every other Builder and Studio.
  const panels = useEditorPanels<RailPanel>('layers');
  const showPanel = panels.show;
  const dismissPanels = panels.dismiss;
  const undoStack = useRef<PageDocument[]>([]);
  const redoStack = useRef<PageDocument[]>([]);
  // The stacks are refs so pushing does not re-render; their *depth* is state so
  // the toolbar always shows whether undo and redo are actually available.
  const [history, setHistory] = useState({ undo: 0, redo: 0 });
  const syncHistory = useCallback(
    () => setHistory({ undo: undoStack.current.length, redo: redoStack.current.length }),
    [],
  );
  /** Remember the state an edit is about to replace; a new edit ends any redo trail. */
  const recordHistory = useCallback((previous: PageDocument) => {
    undoStack.current.push(previous);
    if (undoStack.current.length > 100) undoStack.current.shift();
    redoStack.current = [];
    syncHistory();
  }, [syncHistory]);
  const clipboard = useRef<ClipboardPayload | null>(null);
  const [clipboardFilled, setClipboardFilled] = useState(false);
  const iframeRef = useRef<HTMLIFrameElement>(null);
  const canvasViewportRef = useRef<HTMLDivElement>(null);
  const artifactRef = useRef<BuilderArtifact | null>(null);
  const savedArtifactRef = useRef<BuilderArtifact | null>(null);
  const artifactDirtyRef = useRef(false);
  const artifactVersionRef = useRef(0);
  const runtimeReady = useRef(false);
  const saveTimer = useRef<number | null>(null);
  const documentRef = useRef<PageDocument | null>(null);
  const revisionRef = useRef(0);
  const editVersionRef = useRef(0);
  const dirtyRef = useRef(false);
  const saveQueueRef = useRef<Promise<void>>(Promise.resolve());
  const saveRequestRef = useRef(0);
  const queuedEditVersionRef = useRef(-1);
  const resourceGenerationRef = useRef(0);
  const saveContextRef = useRef<SaveGenerationContext>({
    generation: 0,
    revision: 0,
    queue: Promise.resolve(),
    queuedVersion: -1,
    adapter: save,
    guard: beforeSave,
  });

  const componentMap = useMemo(() => {
    const map = new Map<string, ComponentDefinition>();
    for (const c of components) map.set(c.type, c);
    map.set('page', {
      type: 'page',
      label: t('common.page'),
      category: 'root',
      allowed_parents: [],
      allowed_children: policy.contentPlaceholder ? [policy.rootChildType, TEMPLATE_CONTENT_TYPE] : [policy.rootChildType],
      default_props: {},
      default_styles: {},
      prop_schema: {},
    });
    map.set('component_instance', { type: 'component_instance', label: t('web.builder.reusable_component'), category: 'internal', allowed_parents: null, allowed_children: [], default_props: {}, default_styles: {}, prop_schema: {} });
    // Registered only where it is legal, so every placement rule the editor
    // already applies refuses it everywhere else without a special case.
    if (policy.contentPlaceholder) {
      map.set(TEMPLATE_CONTENT_TYPE, { type: TEMPLATE_CONTENT_TYPE, label: t('web.builder.content'), category: 'structure', allowed_parents: ['page'], allowed_children: [], default_props: {}, default_styles: {}, prop_schema: {} });
    }
    return map;
  }, [components, policy.contentPlaceholder, policy.rootChildType]);

  // ── Canvas locale ──────────────────────────────────────────
  // The languages come from the same binding context the server renderer uses,
  // so the Builder never has to know how a website declares its languages. The
  // default locale is the first entry.
  const localeOptions = useMemo(() => {
    const entries = bindingContext['page.locales'];
    if (!Array.isArray(entries)) return [] as string[];
    return entries
      .map((entry) => (entry && typeof entry === 'object' && typeof (entry as { code?: unknown }).code === 'string' ? (entry as { code: string }).code : null))
      .filter((code): code is string => Boolean(code));
  }, [bindingContext]);
  const defaultLocale = localeOptions[0] ?? '';
  const activeLocale = canvasLocale && localeOptions.includes(canvasLocale) ? canvasLocale : defaultLocale;

  // The context the canvas resolves against: the page's own facts, with the
  // locale the author is looking at. This is the one place the choice becomes
  // data — everything downstream just renders it.
  const localeContext = useMemo(() => {
    if (!activeLocale) return bindingContext;
    const entries = Array.isArray(bindingContext['page.locales']) ? (bindingContext['page.locales'] as Array<Record<string, unknown>>) : [];
    const current = entries.find((entry) => entry.code === activeLocale);
    return {
      ...bindingContext,
      'page.locale': activeLocale,
      'page.url': current?.url ?? bindingContext['page.url'],
      'page.locales': entries.map((entry) => ({ ...entry, current: entry.code === activeLocale })),
    };
  }, [bindingContext, activeLocale]);

  // Menu labels and links are per language on the server, so when the canvas
  // changes language it asks for that language's menus rather than translating
  // them a second time here.
  const menuLocaleRef = useRef<string | null>(null);
  useEffect(() => {
    const loader = menuLoaderRef.current;
    if (!loader || !activeLocale || menuLocaleRef.current === activeLocale) return;
    let cancelled = false;
    menuLocaleRef.current = activeLocale;
    loader(activeLocale).then((next) => { if (!cancelled) setMenus(next); }).catch(() => undefined);
    return () => { cancelled = true; };
  }, [activeLocale]);

  // The canvas always shows the result the author is working on: the document
  // with the active override layer applied, then Components resolved. Class
  // overrides are merged under the theme the canvas compiles with, which is
  // what tells `bg-slab` and `bg-background` apart as rival backgrounds.
  const classTheme = useMemo(() => themeToTailwind(themeDefinition), [themeDefinition]);
  const layered = useMemo(() => {
    if (!documentState) return null;
    if (!overrideLayer) return documentState;
    return { ...documentState, root: applyOverrides(documentState.root, overrideLayer.overrides, classTheme) };
  }, [documentState, overrideLayer, classTheme]);

  // `$i18n` is applied before and after Component resolution, exactly as
  // WebDocumentService does it, so an instance's public props, a slot element
  // and a Component master all translate under one rule. The inspector's
  // fields are held to the same canvas (`contentFieldDrift`).
  const unresolvedWording = useMemo(() => unresolvedComponentWording(t), [t]);
  const localizedView = useMemo(() => layered
    ? localizedCanvas(layered, reusableComponents, activeLocale, unresolvedWording, classTheme)
    : null, [layered, reusableComponents, activeLocale, unresolvedWording, classTheme]);
  const effective = localizedView?.effective ?? null;
  const rendered = useMemo(() => {
    const source = localizedView?.document ?? null;
    if (!source) return null;
    // Bindings on `component.*` preview the Component's own content, which is
    // exactly what an instance inherits.
    const component = componentPublicProps ? authoredPropValues(source.root, componentPublicProps) : undefined;
    return resolveDocumentBindingsWithScopes(source, component ? { ...localeContext, component } : localeContext, effective?.selectionOwners);
  }, [localeContext, componentPublicProps, localizedView, effective]);
  const renderDocument = rendered?.document ?? null;

  // ── Selection index and hierarchy ──────────────────────────
  // One index per render: the authored document, the rendered tree and the
  // origins that connect them. Everything that reasons about a canvas node —
  // the inspector, the selection bar, Layers, the canvas annotations — reads
  // from it, so they cannot disagree about what a node is.
  const elementCatalog = componentMap.get('element')?.element_catalog ?? [];
  const selectionIndex = useMemo(
    () => layered ? buildSelectionIndex(layered, reusableComponents, effective?.origins ?? new Map(), renderDocument, elementCatalog, componentMap, classTheme) : null,
    // eslint-disable-next-line react-hooks/exhaustive-deps
    [layered, reusableComponents, effective, renderDocument, componentMap, classTheme],
  );
  const canvasAnnotations = useMemo(() => selectionIndex ? annotateCanvas(selectionIndex, { pageContent: t('web.builder.page_content') }) : new Map(), [selectionIndex, t]);
  const hierarchyOptions = useMemo(() => ({ documentSlots }), [documentSlots]);
  const hierarchy = useMemo(
    () => selectionIndex ? buildHierarchy(selectionIndex, canvasAnnotations, hierarchyOptions) : [],
    [selectionIndex, canvasAnnotations, hierarchyOptions],
  );
  const contentHierarchy = useMemo(() => editableHierarchy(hierarchy), [hierarchy]);
  const selection = useMemo(
    () => selectionIndex && selectedNodeId ? resolveSelection(selectionIndex, selectedNodeId) : null,
    [selectionIndex, selectedNodeId],
  );
  const selectedEntry = useMemo(() => selectedNodeId ? findHierarchyNode(hierarchy, selectedNodeId) : null, [hierarchy, selectedNodeId]);

  // A selection the index can no longer place — its node was deleted, a
  // Component it lived in was replaced, a repeat lost its template — is no
  // selection. Clearing it keeps the canvas, Layers, the selection bar and the
  // inspector in agreement instead of one of them still showing a path.
  useEffect(() => {
    if (!selectedNodeId || !selectionIndex) return;
    if (!selection || !selectedEntry) setSelectedNodeId(null);
  }, [selectedNodeId, selectionIndex, selection, selectedEntry]);
  // A selection that reaches inside an instance: the document itself has no
  // node for it, so its values are written as overrides or slot content.
  const deepSelection = selection && selection.origin ? selection : null;
  const selectedFields = useMemo(
    () => selectionIndex && selection ? contentFields(selectionIndex, selection, { locale: activeLocale, defaultLocale }) : [],
    [selectionIndex, selection, activeLocale, defaultLocale],
  );
  // A field must show what the canvas shows, in every language. Development
  // builds say so the moment one does not; web/tests/webContentFieldLocales
  // holds the same rule for the shapes we know.
  useEffect(() => {
    if (!import.meta.env.DEV || !selectionIndex || !selection) return;
    const drift = contentFieldDrift(selectionIndex, selection, selectedFields);
    if (drift.length > 0) console.warn(`[builder] ${drift.length} field(s) differ from the canvas in "${activeLocale}"`, drift); // i18n-ignore: developer diagnostics
  }, [selectionIndex, selection, selectedFields, activeLocale]);
  const selectedChain = useMemo(
    () => selectionIndex && selectedNodeId ? renderedAncestors(selectionIndex, selectedNodeId).filter((id) => id !== selectionIndex.document.root.id) : [],
    [selectionIndex, selectedNodeId],
  );
  const selectedLocation = useMemo(() => selectionIndex && selectedNodeId ? locationOf(selectionIndex, selectedNodeId) : null, [selectionIndex, selectedNodeId]);

  // The blocks Structure arranges: every node the document itself holds,
  // wherever it sits — a page section, content placed in a slot.
  const structuralIds = useMemo(() => {
    const ids = new Set<string>();
    const visit = (entry: HierarchyNode) => { if (entry.structural) ids.add(entry.renderedId); entry.children.forEach(visit); };
    hierarchy.forEach(visit);
    return ids;
  }, [hierarchy]);

  /** Whether a canvas click takes this rendered node (see `picks`). */
  const pickable = useCallback((renderedId: string): boolean => {
    if (renderedId === selectionIndex?.document.root.id) return false;
    return picks({ editable: !!canvasAnnotations.get(renderedId)?.editable, structural: structuralIds.has(renderedId) }, pick);
  }, [canvasAnnotations, pick, selectionIndex, structuralIds]);
  const parentOf = useCallback((renderedId: string) => selectionIndex?.parents.get(renderedId), [selectionIndex]);

  /**
   * Select a rendered node — the one way everything selects.
   *
   * A canvas click takes what the canvas picked (content, or the nearest
   * block); a row in Layers, a step of the path or an Alt+click takes exactly
   * that node. Someone without design rights only ever holds content. The
   * inspector opens on the field the node is about.
   */
  const select = useCallback((renderedId: string | null, options: { fromCanvas?: boolean; deep?: boolean } = {}) => {
    if (!renderedId || !selectionIndex) { setSelectedNodeId(null); setFocusField(null); return; }
    // A rendered id the index cannot place (a repeated copy without its
    // template, say) falls back to the top-level node that owns it.
    const known = selectionIndex.origins.has(renderedId) || !!findNode(selectionIndex.document.root, renderedId);
    const candidate = known ? renderedId : rendered?.selectionOwners.get(renderedId) ?? renderedId;
    const exact = canDesign && (options.deep || !options.fromCanvas) && candidate !== selectionIndex.document.root.id;
    const target = exact ? candidate : selectionForMode(candidate, pickable, parentOf);
    if (!target) { setSelectedNodeId(null); setFocusField(null); return; }
    selectionOriginRef.current = options.fromCanvas ? 'canvas' : 'panel';
    setSelectedNodeId(target);
    // Wherever the selection was made, the inspector opens on the field the
    // node is about — "click the headline" ends on the headline.
    const resolved = resolveSelection(selectionIndex, target);
    setFocusField(resolved ? focusFieldFor(selectionIndex, resolved) : null);
  }, [selectionIndex, pickable, parentOf, rendered, canDesign]);

  // Content placed into a slot is selected once the canvas has an id for it.
  useEffect(() => {
    const pending = pendingSelectionRef.current;
    if (!pending || !selectionIndex) return;
    const renderedId = renderedIdFor(selectionIndex, pending.ownerRenderedId, pending.authoredId);
    if (!renderedId) return;
    pendingSelectionRef.current = null;
    selectionOriginRef.current = 'panel';
    setSelectedNodeId(renderedId);
  }, [selectionIndex]);

  // The inspector edits what the canvas shows: the authored node with every
  // layer applied that the author can see.
  const selectedNode = selection?.node ?? null;

  const finalizePendingGeneration = useCallback((generation: number) => {
    const context = saveContextRef.current;
    const doc = documentRef.current;
    const editVersion = editVersionRef.current;
    if (context.generation !== generation || !dirtyRef.current || !doc) return;
    if (saveTimer.current) window.clearTimeout(saveTimer.current);
    saveTimer.current = null;
    if (context.queuedVersion === editVersion) return;
    if (context.guard && !context.guard()) return;

    const adapter = context.adapter;
    context.queuedVersion = editVersion;
    context.queue = context.queue
      .catch(() => undefined)
      .then(async () => {
        try {
          const result = await adapter(doc, context.revision);
          context.revision = result.revision;
        } catch {
          if (context.queuedVersion === editVersion) context.queuedVersion = -1;
        }
      });
    saveQueueRef.current = context.queue;
  }, []);

  // ── Initial load ───────────────────────────────────────────
  useEffect(() => {
    const generation = ++resourceGenerationRef.current;
    if (saveTimer.current) window.clearTimeout(saveTimer.current);
    saveTimer.current = null;
    runtimeReady.current = false;
    undoStack.current = [];
    redoStack.current = [];
    setHistory({ undo: 0, redo: 0 });
    clipboard.current = null;
    setClipboardFilled(false);
    documentRef.current = null;
    revisionRef.current = 0;
    editVersionRef.current = 0;
    dirtyRef.current = false;
    saveQueueRef.current = Promise.resolve();
    saveRequestRef.current = 0;
    queuedEditVersionRef.current = -1;
    const saveContext: SaveGenerationContext = {
      generation,
      revision: 0,
      queue: Promise.resolve(),
      queuedVersion: -1,
      adapter: save,
      guard: beforeSave,
    };
    saveContextRef.current = saveContext;
    setDocumentState(null);
    setComponents([]);
    setReusableComponents([]);
    setPageName('');
    setWebsiteName('');
    setContextUrl(undefined);
    setThemeTokens({});
    setThemeDefinition(themeDefinitionFromStudio(emptyThemeDefinition()));
    setThemeOverrides({});
    setThemes([]);
    setActiveThemeId('none');
    setArtifact(null);
    setArtifactOptions({});
    setArtifactDirty(false);
    setArtifactSaving(false);
    artifactRef.current = null;
    savedArtifactRef.current = null;
    artifactDirtyRef.current = false;
    artifactVersionRef.current = 0;
    setBindingContext({});
    setSelectedNodeId(null);
    setContextMenu(null);
    pendingSelectionRef.current = null;
    setSaving(false);
    setIsDirty(false);
    setLoadError(null);
    setLibraryTab(policy.insertionPanel);
    setLoading(true);
    (async () => {
      try {
        // The canvas renders the document itself, so it needs the base URL
        // the installation serves managed assets from before the first paint.
        const [docRes, base] = await Promise.all([load(), loadAssetBase()]);
        if (resourceGenerationRef.current !== generation) return;
        setAssetBase(base);
        setDocumentState(docRes.document);
        documentRef.current = docRes.document;
        setRevision(docRes.revision);
        revisionRef.current = docRes.revision;
        saveContext.revision = docRes.revision;
        setComponents(docRes.components);
        setReusableComponents(docRes.reusableComponents ?? []);
        void loadManagedForms().catch(() => setManagedForms({}));
        setPageName(docRes.title);
        setWebsiteName(docRes.context ?? '');
        setContextUrl(docRes.contextUrl);
        const loadedTheme = docRes.themeDefinition ?? themeDefinitionFromStudio(emptyThemeDefinition());
        setThemeDefinition(loadedTheme);
        setThemeTokens(themeRuntimeTokens(loadedTheme));
        setThemeOverrides(docRes.themeOverrides ?? {});
        setThemes(docRes.themes ?? []);
        setActiveThemeId(docRes.activeThemeId ?? 'none');
        setArtifact(docRes.artifact);
        setMenus(docRes.menus ?? null);
        menuLoaderRef.current = docRes.loadMenus;
        menuLocaleRef.current = typeof docRes.bindingContext?.["page.locale"] === "string" ? (docRes.bindingContext["page.locale"] as string) : null;
        setArtifactOptions(docRes.artifactOptions ?? {});
        artifactRef.current = docRes.artifact;
        savedArtifactRef.current = structuredClone(docRes.artifact);
        setBindingContext(docRes.bindingContext ?? {});
        setSiblings(docRes.siblings ?? []);
        setLiveUrl(docRes.liveUrl ?? null);
        // An empty document starts where it is filled: the library.
        if (docRes.document.root.children.length === 0) showPanel('add');
        if (docRes.migrated) {
          toast.info(t('web.builder.page_content_migrated_new'));
        }
      } catch (error) {
        if (resourceGenerationRef.current !== generation) return;
        setLoadError(errorMessage(error, t, { fallback: 'web.builder.failed_load_page_document' }));
      } finally {
        if (resourceGenerationRef.current === generation) setLoading(false);
      }
    })();

    return () => {
      finalizePendingGeneration(generation);
      if (resourceGenerationRef.current === generation) resourceGenerationRef.current++;
    };
  }, [resourceKey, load, loadAttempt, finalizePendingGeneration, policy.insertionPanel, showPanel]);

  useEffect(() => {
    const context = saveContextRef.current;
    if (context.generation !== resourceGenerationRef.current) return;
    context.adapter = save;
    context.guard = beforeSave;
  }, [beforeSave, save]);

  // ── Persistence ────────────────────────────────────────────
  const persist = useCallback((doc: PageDocument, editVersion: number): Promise<boolean> => {
    const generation = resourceGenerationRef.current;
    const context = saveContextRef.current;
    if (context.generation !== generation) return Promise.resolve(false);
    if (context.guard && !context.guard()) {
      dirtyRef.current = true;
      setIsDirty(true);
      return Promise.resolve(false);
    }
    const requestId = ++saveRequestRef.current;
    queuedEditVersionRef.current = editVersion;
    context.queuedVersion = editVersion;
    setSaving(true);

    let resolveResult: (saved: boolean) => void = () => undefined;
    const result = new Promise<boolean>((resolve) => {
      resolveResult = resolve;
    });

    const adapter = context.adapter;
    context.queue = context.queue
      .catch(() => undefined)
      .then(async () => {
        try {
          const res = await adapter(doc, context.revision);
          context.revision = res.revision;
          if (resourceGenerationRef.current !== generation) {
            resolveResult(false);
            return;
          }
          revisionRef.current = res.revision;
          setRevision(res.revision);
          const currentArtifact = artifactRef.current;
          const savedArtifact = savedArtifactRef.current;
          if (currentArtifact?.contextType === 'component' || currentArtifact?.contextType === 'page_template') {
            const next = { ...currentArtifact, revision: res.revision };
            artifactRef.current = next;
            setArtifact(next);
          }
          if (savedArtifact?.contextType === 'component' || savedArtifact?.contextType === 'page_template') {
            savedArtifactRef.current = { ...savedArtifact, revision: res.revision };
          }
          if (editVersionRef.current === editVersion) {
            dirtyRef.current = false;
            setIsDirty(false);
            onSaved?.();
          }
          resolveResult(true);
        } catch (error) {
          if (resourceGenerationRef.current !== generation) {
            resolveResult(false);
            return;
          }
          if (context.queuedVersion === editVersion) context.queuedVersion = -1;
          if (queuedEditVersionRef.current === editVersion) queuedEditVersionRef.current = -1;
          dirtyRef.current = true;
          setIsDirty(true);
          toast.error(error instanceof Error ? t('web.builder.save_failed_message', { message: error.message }) : t('web.builder.save_failed'));
          resolveResult(false);
        } finally {
          if (resourceGenerationRef.current === generation && saveRequestRef.current === requestId) setSaving(false);
        }
      });
    saveQueueRef.current = context.queue;

    return result;
  }, [onSaved]);

  useEffect(() => {
    if (!externalDirty) return;
    dirtyRef.current = true;
    setIsDirty(true);
  }, [externalDirty, resourceKey]);

  const scheduleSave = useCallback((doc: PageDocument, editVersion: number) => {
    if (saveTimer.current) window.clearTimeout(saveTimer.current);
    saveTimer.current = window.setTimeout(() => {
      saveTimer.current = null;
      void persist(doc, editVersion);
    }, 1200);
  }, [persist]);

  // A change to the artifact's contract — a prop exposed, a slot declared, a
  // variant added — is saved like a change to the document: after the same
  // pause, without asking for a Save. It travels with the document anyway.
  useEffect(() => {
    if (externalVersion === 0) return;
    editVersionRef.current++;
    dirtyRef.current = true;
    setIsDirty(true);
    if (documentRef.current) scheduleSave(documentRef.current, editVersionRef.current);
  }, [externalVersion, resourceKey, scheduleSave]);

  const markChanged = useCallback((doc: PageDocument, save = true) => {
    const editVersion = ++editVersionRef.current;
    documentRef.current = doc;
    dirtyRef.current = true;
    setDocumentState(doc);
    setIsDirty(true);
    if (save) scheduleSave(doc, editVersion);
  }, [scheduleSave]);

  const changeArtifact = useCallback((next: BuilderArtifact) => {
    artifactVersionRef.current++;
    artifactRef.current = next;
    artifactDirtyRef.current = true;
    setArtifact(next);
    setArtifactDirty(true);
    setPageName(artifactTitle(next));
  }, []);

  const persistArtifact = useCallback(async (): Promise<boolean> => {
    const current = artifactRef.current;
    const previous = savedArtifactRef.current;
    if (!artifactDirtyRef.current || !current || !previous) return true;
    const savingVersion = artifactVersionRef.current;
    setArtifactSaving(true);
    try {
      const saved = await saveArtifact(structuredClone(current), structuredClone(previous));
      savedArtifactRef.current = structuredClone(saved);
      if (artifactVersionRef.current === savingVersion) {
        artifactRef.current = saved;
        artifactDirtyRef.current = false;
        setArtifact(saved);
        setArtifactDirty(false);
        setPageName(artifactTitle(saved));
      }
      return true;
    } catch (error) {
      toast.error(error instanceof Error ? t('web.builder.artifact_settings_failed_save_reason', { message: error.message }) : t('web.builder.artifact_settings_failed_save'));
      return false;
    } finally {
      setArtifactSaving(false);
    }
  }, [saveArtifact]);

  const flushChanges = useCallback(async (): Promise<boolean> => {
    if (saveTimer.current) {
      window.clearTimeout(saveTimer.current);
      saveTimer.current = null;
    }
    let documentSaved = true;
    if (dirtyRef.current && documentRef.current) {
      if (queuedEditVersionRef.current === editVersionRef.current) {
        await saveQueueRef.current;
        documentSaved = !dirtyRef.current;
      } else {
        documentSaved = await persist(documentRef.current, editVersionRef.current);
      }
    } else {
      await saveQueueRef.current;
      documentSaved = !dirtyRef.current;
    }
    if (!documentSaved) return false;
    return persistArtifact();
  }, [persist, persistArtifact]);

  useEffect(() => {
    if (!registerFlush) return;
    registerFlush(flushChanges);
    return () => registerFlush(null);
  }, [flushChanges, registerFlush]);

  useEffect(() => () => {
    if (saveTimer.current) window.clearTimeout(saveTimer.current);
  }, []);

  useEffect(() => {
    const warnAboutUnsavedChanges = (event: BeforeUnloadEvent) => {
      if (!dirtyRef.current && !artifactDirtyRef.current) return;
      event.preventDefault();
      event.returnValue = '';
    };
    window.addEventListener('beforeunload', warnAboutUnsavedChanges);
    return () => window.removeEventListener('beforeunload', warnAboutUnsavedChanges);
  }, []);

  // ── Operation application ──────────────────────────────────
  /** The last value-editing operation, to fold a typing burst into one undo step. */
  const lastEditRef = useRef<EditBurst | null>(null);
  const runOperation = useCallback(
    (op: DocumentOperation, options: { silent?: boolean; history?: boolean } = {}) => {
      if (!documentState) return null;
      if (overrideLayer) {
        const recorded = recordInLayer(op, overrideLayer, documentState);
        if (recorded === 'unsupported') {
          toast.error(t('web.builder.structure_shared_every_variant'));
          return null;
        }
        return recorded;
      }
      let result: { node_id?: string } = {};
      let next: PageDocument;
      try {
        const applied = applyOperation(documentState, op, {
          get: (type) => componentMap.get(type),
        });
        next = applied.document;
        if (!validArtifactDocument(next, policy.contextType, topLevelConstraint)) {
          throw new Error(artifactStructureError(policy.contextType));
        }
        result = applied.result as { node_id?: string };
      } catch (err) {
        toast.error(err instanceof DocumentOpError ? t(err.key, err.params) : errorMessage(err, t, { fallback: 'web.builder.invalid_operation' }));
        return null;
      }

      // Typing into an inspector field arrives as one operation per keystroke.
      // Consecutive edits to the same value are one undo step, so Undo takes
      // back the word that was typed rather than its last letter.
      const burst = continueBurst(lastEditRef.current, op, Date.now());
      lastEditRef.current = burst.next;
      if (options.history !== false && !burst.continues) recordHistory(documentState);
      markChanged(next, !options.silent);
      return result;
    },
    [documentState, componentMap, markChanged, overrideLayer, policy.contextType, recordHistory, topLevelConstraint],
  );

  /**
   * Adopt a whole new document — the result of a structural gesture computed
   * by the hierarchy module. One history step, one save, one validation.
   */
  const commitDocument = useCallback((next: PageDocument): boolean => {
    if (!documentState) return false;
    if (!validArtifactDocument(next, policy.contextType, topLevelConstraint)) {
      toast.error(artifactStructureError(policy.contextType));
      return false;
    }
    lastEditRef.current = null;
    recordHistory(documentState);
    markChanged(next);
    return true;
  }, [documentState, markChanged, policy.contextType, recordHistory, topLevelConstraint]);

  // An inline edit on the canvas arrives keystroke by keystroke. The state it
  // replaces is remembered once, when the first keystroke lands, so one undo
  // step returns the whole text — as it would for an inspector field.
  const inlineEditRef = useRef<{ nodeId: string; recorded: boolean } | null>(null);

  /**
   * Run a value operation aimed at a rendered node, wherever its value lives.
   *
   * A node the document holds is edited directly. A node inside a Component
   * instance becomes an override on that instance, slot content becomes the
   * instance's slot value — and either way the result is one ordinary
   * document operation, so undo, save and the variant layer all see it.
   */
  const runDeepOperation = useCallback((renderedId: string, op: DocumentOperation) => {
    if (!selectionIndex) return null;
    const resolved = deepOperation(selectionIndex, renderedId, op);
    if (!resolved) {
      toast.error(t('web.builder.part_belongs_component_use'));
      return null;
    }
    return runOperation(resolved);
  }, [selectionIndex, runOperation]);

  const resetSelectedOverride = useCallback(() => {
    if (!selectionIndex || !selectedNodeId) return;
    const resolved = resetOverride(selectionIndex, selectedNodeId);
    if (resolved) runOperation(resolved);
  }, [selectionIndex, selectedNodeId, runOperation]);

  const handleUndo = useCallback(() => {
    const previous = undoStack.current.pop();
    if (!previous || !documentState) return;
    redoStack.current.push(documentState);
    lastEditRef.current = null;
    syncHistory();
    markChanged(previous);
  }, [documentState, markChanged, syncHistory]);
  // For a toast's Undo, which outlives the render it was made in.
  const undoRef = useRef(handleUndo);
  undoRef.current = handleUndo;

  const handleRedo = useCallback(() => {
    const next = redoStack.current.pop();
    if (!next || !documentState) return;
    undoStack.current.push(documentState);
    lastEditRef.current = null;
    syncHistory();
    markChanged(next);
  }, [documentState, markChanged, syncHistory]);

  const handleManualSave = useCallback(() => {
    void flushChanges();
  }, [flushChanges]);

  // ── Canvas messaging ───────────────────────────────────────
  const postToRuntime = useCallback((message: Record<string, unknown>) => {
    // `?ncDebug=1` (or an `ncanvas.web.builder.debug` flag) makes the canvas
    // narrate what it receives and draws, for diagnosing a blank canvas.
    const debug = window.location.search.includes('ncDebug') || window.localStorage.getItem('ncanvas.web.builder.debug') === '1';
    if (debug) console.log('[builder] post', message.type, message.type === 'nc:setDocument' ? `css ${String((message.css as string | undefined)?.length ?? 0)} chars` : '');
    iframeRef.current?.contentWindow?.postMessage(
      { ...message, __ncCmd: true, ...(debug ? { debug: true } : {}) },
      '*',
    );
  }, []);

  // What the canvas needs per node: the naming and content facts from the
  // annotations, plus the ownership facts from the hierarchy — so a drop on a
  // Component part snaps beside the instance and a slot region takes content.
  const canvasAnnotationRecord = useMemo(() => {
    const record: Record<string, unknown> = Object.fromEntries(canvasAnnotations);
    if (!selectionIndex) return record;
    const visit = (node: HierarchyNode) => {
      const base = record[node.renderedId];
      if (base && typeof base === 'object') {
        record[node.renderedId] = {
          ...base,
          ownership: node.ownership,
          slotRegion: node.slot?.id ?? null,
          container: containerOf(selectionIndex, node.renderedId, hierarchyOptions) !== null,
          structural: node.structural,
        };
      }
      node.children.forEach(visit);
    };
    hierarchy.forEach(visit);
    return record;
  }, [canvasAnnotations, hierarchy, selectionIndex, hierarchyOptions]);

  // The canvas draws a referenced managed form as visitors see it, from the
  // form's own markup; each form the rendered document names is loaded once.
  const referencedForms = useMemo(() => referencedFormIds(renderDocument?.root).join('\n'), [renderDocument]);
  useEffect(() => {
    let active = true;
    for (const formId of referencedForms ? referencedForms.split('\n') : []) {
      const form = managedForms[formId];
      if (!form) continue;
      void loadFormMarkup({ id: formId, revision: form.revision, updated_at: form.updated_at }).then((markup) => {
        if (active) setFormMarkup((current) => (formId in current && current[formId] === markup ? current : { ...current, [formId]: markup }));
      });
    }
    return () => { active = false; };
  }, [referencedForms, managedForms]);
  // A form taken from the library while editing is newer than the list.
  const requestedForms = useRef(new Set<string>());
  useEffect(() => {
    if (!formsListed) return;
    const unknown = referencedForms.split('\n').filter((formId) => formId && !managedForms[formId] && !requestedForms.current.has(formId));
    if (unknown.length === 0) return;
    unknown.forEach((formId) => requestedForms.current.add(formId));
    void loadManagedForms().catch(() => undefined);
  }, [formsListed, loadManagedForms, managedForms, referencedForms]);
  const canvasForms = useMemo<Record<string, CanvasManagedForm>>(() => Object.fromEntries(
    Object.entries(managedForms).map(([formId, form]) => [formId, formMarkup[formId] ? { ...form, markup: formMarkup[formId] } : form]),
  ), [managedForms, formMarkup]);

  const wordpressHtml = useWordPressHtml(renderDocument?.root);
  const accentColor = useAccentColor();
  // What the canvas writes itself — placeholders, tool titles — in the
  // admin's language rather than the runtime's English defaults.
  const canvasWording = useMemo<CanvasWordingStrings>(() => ({
    form: t('web.builder.canvas.form'),
    wpHtml: t('ncanvas.canvas.html'),
    wpPost: t('ncanvas.canvas.post'),
    wpComments: t('ncanvas.canvas.comments'),
    wpSidebar: t('ncanvas.canvas.sidebar'),
    wpProductForm: t('ncanvas.canvas.product_form'),
    formFallback: t('web.builder.canvas.form_fallback'),
    formMissing: t('web.builder.canvas.form_missing'),
    formFields: t('web.builder.canvas.form_fields'),
    formSteps: t('web.builder.canvas.form_steps'),
    formDraft: t('web.builder.canvas.form_draft'),
    formNote: t('web.builder.canvas.form_note'),
    formEdit: t('web.builder.canvas.form_edit'),
    menuMissing: t('web.builder.canvas.menu_missing'),
    menuElsewhere: t('web.builder.canvas.menu_elsewhere'),
    pageContent: t('web.builder.page_content'),
    item: t('web.builder.canvas.item'),
    parent: t('web.builder.select_parent'),
    up: t('common.move_up'),
    down: t('common.move_down'),
    duplicate: t('common.duplicate'),
    remove: t('common.delete'),
    insertBefore: t('web.builder.canvas.insert_before'),
    insertAfter: t('web.builder.canvas.insert_after'),
    menu: t('web.builder.more_actions'),
    insertHere: t('web.shell.insert_section_here'),
  }), [t]);
  const canvasStateRef = useRef({ mode: pick, assetBase, wording: canvasWording, overlaysVisible, boxModel: false });
  canvasStateRef.current = { mode: pick, assetBase, wording: canvasWording, overlaysVisible, boxModel: canDesign && inspectorTab === 'layout' && !previewing };
  // The structure tools the selection offers on the canvas, kept current for
  // every message that re-sends the selection.
  const canvasToolsRef = useRef<Partial<Record<CanvasTool, boolean>>>({});
  // Set by a move: the next drawing of the document brings the moved block
  // back into view, so it does not slide away from under its own toolbar.
  const followSelectionRef = useRef(false);

  // The selection as of the latest render, for effects that must not re-run
  // when it changes but must send the current value when they do run: a
  // document push re-applies whatever is selected *now*, never a remembered id.
  const selectedNodeIdRef = useRef(selectedNodeId);
  selectedNodeIdRef.current = selectedNodeId;

  useEffect(() => {
    if (!documentState || !runtimeReady.current) return;
    // The canvas document carries resolved asset URLs; the document the
    // Builder saves keeps its stored, site-relative references. The menus
    // the runtime renders into nav elements bring their items' own classes,
    // which have CSS here as on the published page.
    const canvas = renderForCanvas(resolveDocumentAssets(renderDocument, assetBase), themeDefinition, menus);
    postToRuntime({ type: 'nc:setDocument', document: canvas.document, baseCss: resolveCssAssetUrls(canvas.baseCss, assetBase), css: resolveCssAssetUrls(canvas.utilityCss, assetBase), componentParts: componentParts(), themeTokens, elementCatalog: componentMap.get('element')?.element_catalog ?? [], managedForms: canvasForms, wordpress: wordpressHtml, menus, breakpoints: themeDefinition.breakpoints, annotations: canvasAnnotationRecord, mode: pick, accent: accentColor, wording: canvasWording });
    postToRuntime({ type: 'nc:setSelection', nodeId: selectedNodeIdRef.current, tools: canvasToolsRef.current, scrollIntoView: followSelectionRef.current });
    followSelectionRef.current = false;
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [documentState, renderDocument, menus, themeDefinition.breakpoints, themeTokens, runtimeReady.current, canvasAnnotationRecord, assetBase, accentColor, canvasWording, canvasForms, wordpressHtml]);

  useEffect(() => {
    if (!runtimeReady.current) return;
    postToRuntime({ type: 'nc:setMode', mode: pick });
    // The canvas keeps the selection through a change of rights.
    postToRuntime({ type: 'nc:setSelection', nodeId: selectedNodeIdRef.current, tools: canvasToolsRef.current });
  }, [pick, postToRuntime]);

  // Where a section may be added between two others: the blocks of a page or
  // template, for someone who may design. A Component has one root and no gaps.
  const gapIds = canDesign && !overrideLayer && !previewing && !topLevelConstraint && documentState
    ? documentState.root.children.map((child) => child.id).join('\n')
    : '';
  const gapIdsRef = useRef(gapIds);
  gapIdsRef.current = gapIds;
  // On a phone the inspector is a sheet over the lower part of the canvas:
  // when it opens, the selection is brought into the part above it.
  useEffect(() => {
    if (panels.layout !== 'phone' || !panels.inspectorOpen || !selectedNodeIdRef.current || !runtimeReady.current) return;
    const frame = iframeRef.current?.getBoundingClientRect();
    if (!frame || frame.height <= 0) return;
    const sheetTop = window.innerHeight - Math.min(window.innerHeight * 0.66, 640);
    postToRuntime({ type: 'nc:reveal', nodeId: selectedNodeIdRef.current, visible: (sheetTop - Math.max(frame.top, 0)) / frame.height });
  }, [panels.layout, panels.inspectorOpen, postToRuntime]);

  // The canvas chrome keeps its size on screen whatever the zoom.
  const zoomRef = useRef(zoom);
  zoomRef.current = zoom;
  useEffect(() => {
    if (!runtimeReady.current) return;
    postToRuntime({ type: 'nc:setChromeScale', scale: 1 / zoom });
  }, [zoom, postToRuntime]);
  useEffect(() => {
    if (!runtimeReady.current) return;
    postToRuntime({ type: 'nc:setGaps', ids: gapIds ? gapIds.split('\n') : [] });
  }, [gapIds, postToRuntime]);

  // The Layout tab draws margins and paddings over the selection; every tab
  // reads the selection's real values for the fields nothing sets.
  const boxModel = canDesign && inspectorTab === 'layout' && !previewing;
  useEffect(() => {
    if (!runtimeReady.current) return;
    postToRuntime({ type: 'nc:setInspect', boxModel, properties: COMPUTED_PROPERTIES });
  }, [boxModel, postToRuntime]);

  useEffect(() => {
    if (!runtimeReady.current) return;
    postToRuntime({ type: 'nc:setOverlays', visible: overlaysVisible });
  }, [overlaysVisible, postToRuntime]);

  useEffect(() => {
    if (!runtimeReady.current) return;
    postToRuntime({ type: 'nc:setRegions', regions: canvasRegions ?? {} });
  }, [canvasRegions, postToRuntime, renderDocument]);

  // Structure belongs to the Component; a variant only records value changes.
  const structureLocked = !!overrideLayer;
  const refuseStructuralEdit = useCallback(() => {
    toast.error(t('web.builder.value_shares_component_structure', { value: overrideLayer?.label ?? 'This layer' }));
  }, [overrideLayer]);
  const refuseMasterStructure = useCallback(() => {
    toast.error(t('web.builder.part_belongs_component_use'));
  }, []);

  // ── Placement ──────────────────────────────────────────────
  /**
   * Whether something of this type may go into a container.
   *
   * A document node applies the registry and HTML nesting rules. A slot takes
   * what the artifact composes with: Components on a Page or Template, and
   * Elements as well inside a Component. The document root of a Component
   * holds its one root element and nothing more.
   */
  const canPlaceIn = useCallback((container: Container, childType: string, childProps?: Record<string, unknown>, renderedTag?: string): boolean => {
    if (!selectionIndex) return false;
    if (container.kind === 'slot' && container.parentAuthoredId === null) {
      if (childType === TEMPLATE_CONTENT_TYPE) return false;
      return childType === 'component_instance' || (policy.contextType === 'component' && childType === 'element');
    }
    const parent = containerParent(selectionIndex, container);
    if (!parent) return false;
    if (container.kind === 'document' && parent.type === 'page' && topLevelConstraint && parent.children.length > 0) return false;
    return canContainChild(parent, childType, componentMap, childProps, renderedTag);
  }, [componentMap, policy.contextType, selectionIndex, topLevelConstraint]);

  /** The placement check for a Component: an instance to the registry, its root element to the HTML rules. */
  const instanceFits = useCallback((component: WebComponent) => {
    const root = component.document.root.children[0];
    const tag = root?.type === 'element' ? String(root.props.tag ?? 'div') : undefined;
    return (container: Container) => canPlaceIn(container, 'component_instance', undefined, tag);
  }, [canPlaceIn]);

  /** The placement check for an authored node that is moved or pasted. */
  const nodeFits = useCallback((node: DocumentNode) => {
    if (node.type === 'component_instance') {
      const component = reusableComponents.find((candidate) => candidate.id === node.props.component_id);
      if (component) return instanceFits(component);
    }
    return (container: Container) => canPlaceIn(container, node.type, node.props);
  }, [canPlaceIn, instanceFits, reusableComponents]);

  /** The rendered id of a node just placed into a container, or a promise to select it once drawn. */
  const selectPlaced = useCallback((container: Container, node: DocumentNode) => {
    if (container.kind === 'document') { selectionOriginRef.current = 'panel'; setSelectedNodeId(node.id); return; }
    pendingSelectionRef.current = { ownerRenderedId: container.ownerRenderedId, authoredId: node.id };
  }, []);

  /** Where a "+" on the canvas asked the next insert to land, when it fits there. */
  const pendingInsertLocation = useCallback((fits: (container: Container) => boolean): Location | null => {
    if (!insertAt || !selectionIndex) return null;
    return dropDestination(selectionIndex, insertAt.targetId, insertAt.position, fits, hierarchyOptions);
  }, [hierarchyOptions, insertAt, selectionIndex]);

  // An insertion point is for the block it was chosen on; selecting
  // something else ends it.
  useEffect(() => {
    if (insertAt && selectedNodeId !== insertAt.targetId) setInsertAt(null);
  }, [insertAt, selectedNodeId]);

  /** Where a library click lands, honouring what the artifact may hold at its top level. */
  const targetFor = useCallback((fits: (container: Container) => boolean): Location | null => {
    if (!selectionIndex || !documentState) return null;
    const pending = pendingInsertLocation(fits);
    if (pending) return pending;
    const target = insertionTarget(selectionIndex, selectedNodeId, fits, hierarchyOptions);
    // A Component has one root; anything added "at the top" goes into it.
    if (target.container.kind === 'document' && target.container.parentId === documentState.root.id && topLevelConstraint && documentState.root.children.length === 1) {
      const fragment: Container = { kind: 'document', parentId: documentState.root.children[0].id };
      return fits(fragment) ? { container: fragment, index: documentState.root.children[0].children.length } : null;
    }
    return fits(target.container) ? target : null;
  }, [documentState, hierarchyOptions, pendingInsertLocation, selectedNodeId, selectionIndex, topLevelConstraint]);

  /** Put a new node into a container and select it. */
  const placeNode = useCallback((node: DocumentNode, location: Location) => {
    if (!selectionIndex || !documentState) return;
    const { document: next, node: placed } = insertInto(documentState, selectionIndex, location.container, node, location.index, { freshIds: true });
    if (commitDocument(next)) {
      setInsertAt(null);
      selectPlaced(location.container, placed);
    }
  }, [commitDocument, documentState, selectPlaced, selectionIndex]);

  /**
   * Place a Component instance, either at the selection or at an explicit spot.
   *
   * Click-to-add and drag-and-drop differ only in where the instance lands, so
   * they share everything else: the same placement rules, the same instance
   * shape, the same selection afterwards.
   */
  const insertReusableComponent = useCallback((component: WebComponent, at?: Location) => {
    if (structureLocked) return refuseStructuralEdit();
    if (!documentState || !selectionIndex) return;
    const authoredRoot = component.document.root.children[0];
    if (!authoredRoot || !componentMap.has(authoredRoot.type)) {
      toast.error(t('web.builder.name_no_root_element', { name: component.name }));
      return;
    }
    const fits = instanceFits(component);
    let location: Location | null = at && fits(at.container) ? at : null;
    if (!location) location = pendingInsertLocation(fits);
    if (!location) {
      const target = insertionTarget(selectionIndex, selectedNodeId, fits, hierarchyOptions);
      if (target.container.kind === 'document' && target.container.parentId === documentState.root.id && topLevelConstraint && documentState.root.children.length === 1) {
        // A Component has one root; anything added "at the top" goes into it.
        const fragment: Container = { kind: 'document', parentId: documentState.root.children[0].id };
        location = fits(fragment) ? { container: fragment, index: documentState.root.children[0].children.length } : null;
      } else {
        location = fits(target.container) ? target : null;
      }
    }
    if (!location) {
      toast.error(`${component.name} cannot be placed here.`);
      return;
    }
    placeNode(instanceNode(component), location);
  }, [componentMap, documentState, hierarchyOptions, instanceFits, pendingInsertLocation, placeNode, refuseStructuralEdit, selectedNodeId, selectionIndex, structureLocked, topLevelConstraint]);

  const handleReusableDragStart = useCallback((event: React.DragEvent, component: WebComponent) => {
    event.dataTransfer.setData('application/x-nc-component', JSON.stringify({ componentId: component.id }));
    event.dataTransfer.effectAllowed = 'copy';
  }, []);

  // The Components this document already builds with — their library groups
  // open first — and how each library entry previews: the Component as the
  // production renderer draws it, in this artifact's theme.
  const placedIds = useMemo(() => placedComponentIds(documentState), [documentState]);
  const componentPreviewUrl = useCallback(
    (component: WebComponent) => webRenderUrls.componentStill(component.id, activeThemeId === 'none' ? null : activeThemeId, activeLocale),
    [activeLocale, activeThemeId],
  );

  /** The template already says where the Page's content goes. */
  const hasContentPlaceholder = !!documentState?.root.children.some((child) => child.type === TEMPLATE_CONTENT_TYPE);

  const insertContentPlaceholder = useCallback((index?: number) => {
    if (structureLocked) return refuseStructuralEdit();
    if (!documentState || documentState.root.children.some((child) => child.type === TEMPLATE_CONTENT_TYPE)) return;
    // It always goes at the document's top level: it is a position in the
    // template, and only the template's own sequence has positions. It lands
    // after whatever is selected there, or at the end.
    const selectedTopLevel = documentState.root.children.findIndex((child) => child.id === selectedNodeId);
    const created = runOperation({
      type: 'createNode',
      parent_id: documentState.root.id,
      index: index ?? (selectedTopLevel >= 0 ? selectedTopLevel + 1 : documentState.root.children.length),
      node_type: TEMPLATE_CONTENT_TYPE,
    });
    if (created?.node_id) setSelectedNodeId(created.node_id);
  }, [documentState, runOperation, selectedNodeId, structureLocked, refuseStructuralEdit]);

  const handleContentPlaceholderDragStart = useCallback((event: React.DragEvent) => {
    event.dataTransfer.setData('application/x-nc-component', JSON.stringify({ nodeType: TEMPLATE_CONTENT_TYPE }));
    event.dataTransfer.effectAllowed = 'copy';
  }, []);

  /** Insert an Element from the palette at the selection. */
  const insertComponent = useCallback((entry: PaletteInsert) => {
    if (structureLocked) return refuseStructuralEdit();
    if (!documentState) return;
    const location = targetFor((container) => canPlaceIn(container, entry.type, entry.props));
    if (!location) {
      toast.error(`${entry.label || 'This element'} cannot be placed here.`);
      return;
    }
    placeNode(paletteSubtree(entry, componentMap.get(entry.type)), location);
  }, [componentMap, documentState, placeNode, refuseStructuralEdit, structureLocked, targetFor]);

  /** Move a rendered node to where a drop said, in Layers or on the canvas. */
  const moveTo = useCallback((renderedId: string, targetId: string, position: DropPosition) => {
    if (structureLocked) return refuseStructuralEdit();
    if (!selectionIndex || !documentState) return;
    const moving = authoredSubtree(selectionIndex, renderedId);
    if (!moving) return refuseMasterStructure();
    const destination = dropDestination(selectionIndex, targetId, position, nodeFits(moving), hierarchyOptions);
    if (!destination) {
      toast.error(t('web.builder.cannot_moved'));
      return;
    }
    const next = moveRendered(documentState, selectionIndex, renderedId, destination.container, destination.index);
    if (!next) {
      toast.error(t('web.builder.cannot_moved'));
      return;
    }
    if (commitDocument(next) && destination.container.kind === 'slot') {
      pendingSelectionRef.current = { ownerRenderedId: destination.container.ownerRenderedId, authoredId: moving.id };
    } else if (next !== documentState) {
      setSelectedNodeId(moving.id);
    }
  }, [canPlaceIn, commitDocument, documentState, hierarchyOptions, refuseMasterStructure, refuseStructuralEdit, selectionIndex, structureLocked]);

  /** Whether a Layers drop would be accepted, so the tree only offers drops that land. */
  const canDropIn = useCallback((renderedId: string, targetId: string, position: DropPosition): boolean => {
    if (structureLocked || !selectionIndex) return false;
    const moving = authoredSubtree(selectionIndex, renderedId);
    if (!moving) return false;
    if (position === 'inside' && containerOf(selectionIndex, targetId, hierarchyOptions) === null) return false;
    const destination = dropDestination(selectionIndex, targetId, position, nodeFits(moving), hierarchyOptions);
    if (!destination) return false;
    // A drop that would only be redirected elsewhere is not offered on this row.
    if (position === 'inside' && destination.container.kind === 'document' && targetId !== destination.container.parentId) return false;
    return true;
  }, [canPlaceIn, hierarchyOptions, selectionIndex, structureLocked]);

  // The canvas's structure tools run the same gestures as the inspector and
  // the keyboard; they are defined further down, so the message handler
  // reaches them through this ref rather than a stale closure.
  const structureToolRef = useRef<((tool: CanvasTool) => void) | null>(null);

  /** A slot's "+" in Layers: select the region so the libraries insert into it. */
  const addToSlot = useCallback((renderedId: string) => {
    select(renderedId);
    setLibraryTab('components');
    showPanel('add');
  }, [select, showPanel]);

  /** Open the library, ready for the next insert. */
  const openLibrary = useCallback(() => {
    showPanel('add');
  }, [showPanel]);

  useEffect(() => {
    const handler = (event: MessageEvent) => {
      if (event.source !== iframeRef.current?.contentWindow) return;
      const data = event.data as {
        __nc?: boolean;
        type?: string;
        nodeId?: string | null;
        text?: string;
        /** An inline edit still in progress (`live`) or abandoned (`cancel`). */
        live?: boolean;
        cancel?: boolean;
        parentId?: string;
        index?: number;
        targetId?: string;
        position?: 'before' | 'inside' | 'after';
        nodeType?: string | null;
        componentId?: string | null;
        props?: Record<string, unknown>;
        styles?: Record<string, string | number>;
        children?: Array<{ tag: string; text: string; attributes: Record<string, unknown> }>;
        moveNodeId?: string | null;
        tool?: CanvasTool;
        deep?: boolean;
        altKey?: boolean;
        values?: Record<string, string>;
        overlays?: number;
        effects?: number;
        key?: string;
        ctrlKey?: boolean;
        shiftKey?: boolean;
        href?: string;
        command?: string;
        message?: string;
        x?: number;
        y?: number;
      };
      if (!data?.__nc) return;

      switch (data.type) {
        case 'nc:ready':
          runtimeReady.current = true;
          if (documentState) {
            const base = canvasStateRef.current.assetBase;
            const canvas = renderForCanvas(resolveDocumentAssets(renderDocument, base), themeDefinition, menus);
            postToRuntime({ type: 'nc:setDocument', document: canvas.document, baseCss: resolveCssAssetUrls(canvas.baseCss, base), css: resolveCssAssetUrls(canvas.utilityCss, base), componentParts: componentParts(), themeTokens, elementCatalog: componentMap.get('element')?.element_catalog ?? [], managedForms: canvasForms, wordpress: wordpressHtml, menus, breakpoints: themeDefinition.breakpoints, annotations: canvasAnnotationRecord, mode: canvasStateRef.current.mode, accent: accentColor, wording: canvasStateRef.current.wording });
            postToRuntime({ type: 'nc:setRegions', regions: canvasRegions ?? {} });
            postToRuntime({ type: 'nc:setOverlays', visible: canvasStateRef.current.overlaysVisible });
            postToRuntime({ type: 'nc:setInspect', boxModel: canvasStateRef.current.boxModel, properties: COMPUTED_PROPERTIES });
            postToRuntime({ type: 'nc:setGaps', ids: gapIdsRef.current ? gapIdsRef.current.split('\n') : [] });
            postToRuntime({ type: 'nc:setChromeScale', scale: 1 / zoomRef.current });
            postToRuntime({ type: 'nc:setSelection', nodeId: selectedNodeId, tools: canvasToolsRef.current });
          }
          break;
        case 'nc:select': {
          // A repeated node maps to its template; everything else is selected
          // as the node the canvas drew, wherever it is authored.
          const renderedId = data.nodeId ?? null;
          const templateId = renderedId && typeof findNode(renderDocument?.root ?? documentState!.root, renderedId)?.metadata.repeat_template_id === 'string'
            ? String(findNode(renderDocument!.root, renderedId)!.metadata.repeat_template_id)
            : renderedId;
          select(templateId, { fromCanvas: true, deep: !!data.deep });
          // A tap on the page puts floating panels away (tablet, phone).
          dismissPanels();
          break;
        }
        case 'nc:computed':
          setComputedStyles({ nodeId: data.nodeId ?? null, values: data.values ?? {} });
          break;
        case 'nc:contextMenu': {
          // The canvas reports frame coordinates; the menu lives in the shell.
          const frame = iframeRef.current?.getBoundingClientRect();
          if (!frame) break;
          setContextMenu({
            x: frame.left + (data.x ?? 0) * zoom,
            y: frame.top + (data.y ?? 0) * zoom,
            title: data.nodeId ? canvasAnnotations.get(data.nodeId)?.label ?? t('web.builder.element') : t('web.builder.element'),
            actions: [],
          });
          break;
        }
        case 'nc:inlineEdit': {
          if (!data.nodeId || typeof data.text !== 'string' || !selectionIndex) break;
          // Inline editing is the text field of the clicked node: it goes
          // through the same field the inspector would use, so a translation
          // is written as a translation and an instance part as an override.
          const edited = resolveSelection(selectionIndex, data.nodeId);
          if (!edited) break;
          const editedFields = contentFields(selectionIndex, edited, { locale: activeLocale, defaultLocale });
          const textField = editedFields
            .find((field) => field.key === `${edited.renderedId}:text` || (field.key.startsWith('prop:') && focusFieldFor(selectionIndex, edited) === field.key));
          if (!textField) {
            // Sending someone to the inspector only helps when the inspector
            // has the text. When it does not, the text belongs to a Component
            // and the honest answer names it — and opens it, where allowed.
            const owner = edited.component ?? edited.owner?.component ?? null;
            if (editedFields.length === 0 && owner) {
              const canOpen = !!onOpenComponent && capabilities.editMasters && !owner.metadata?.built_in;
              toast.info((canOpen ? t('web.builder.text_part_of_component', { name: owner.name }) : t('web.builder.text_part_of_component_locked', { name: owner.name })), canOpen
                ? { action: { label: t('web.builder.open_name', { name: owner.name }), onClick: () => onOpenComponent!(owner.id) } }
                : undefined);
            } else if (editedFields.length === 0) {
              toast.info(t('web.builder.element_no_text_own'));
            } else {
              toast.info(t('web.builder.text_cannot_edited_inline'));
              select(data.nodeId, { fromCanvas: true });
            }
            break;
          }
          const session = inlineEditRef.current?.nodeId === data.nodeId ? inlineEditRef.current : null;
          if (data.cancel) {
            // Escape: the text goes back to what it was, and the history
            // entry the first keystroke made is taken back with it.
            inlineEditRef.current = null;
            if (session?.recorded) {
              const previous = undoStack.current.pop();
              syncHistory();
              if (previous) markChanged(previous);
            }
            break;
          }
          if (String(textField.value ?? '') === data.text) {
            if (!data.live) inlineEditRef.current = null;
            break;
          }
          const operation = textField.write(data.text);
          if (operation) runOperation(operation, { history: !session?.recorded });
          inlineEditRef.current = data.live ? { nodeId: data.nodeId, recorded: true } : null;
          break;
        }
        case 'nc:tool': {
          // A tool drawn beside the selection, for what it was drawn beside —
          // or the "+" on a gap between two sections, for the one it follows.
          if (!data.nodeId) break;
          if (canDesign && (data.tool === 'insertBefore' || data.tool === 'insertAfter')) {
            if (data.nodeId !== selectedNodeId) select(data.nodeId, { deep: true });
            setInsertAt({ targetId: data.nodeId, position: data.tool === 'insertBefore' ? 'before' : 'after' });
            if (policy.panels.includes('components')) setLibraryTab('components');
            showPanel('add');
            break;
          }
          if (data.nodeId !== selectedNodeId) { select(data.nodeId, { fromCanvas: true }); break; }
          if (data.tool === 'menu') {
            // The canvas reports frame coordinates; the menu lives in the shell.
            const frame = iframeRef.current?.getBoundingClientRect();
            if (!frame) break;
            setContextMenu({ x: frame.left + (data.x ?? 0) * zoom, y: frame.top + (data.y ?? 0) * zoom, title: canvasAnnotations.get(data.nodeId)?.label ?? t('web.builder.element'), actions: [] });
            break;
          }
          if (data.tool !== 'parent' && !canDesign) break;
          if (data.tool) structureToolRef.current?.(data.tool);
          break;
        }
        case 'nc:rendered': {
          const overlays = Number(data.overlays) || 0;
          const effects = Number(data.effects) || 0;
          setCanvasInfo((current) => current.overlays === overlays && current.effects === effects ? current : { overlays, effects });
          break;
        }
        case 'nc:error':
          console.error(`[canvas] ${data.command ?? ''}: ${data.message ?? 'unknown error'}`);
          toast.error(t('web.builder.canvas_not_draw_page'));
          break;
        case 'nc:drop': {
          if (!documentState || !selectionIndex) break;
          if (!canDesign) break;
          if (overrideLayer) {
            toast.error(t('web.builder.label_shares_component_structure', { label: overrideLayer.label }));
            break;
          }
          const targetId = data.targetId ?? documentState.root.id;
          const position = data.position ?? 'inside';
          if (data.componentId) {
            const dropped = reusableComponents.find((candidate) => candidate.id === data.componentId);
            if (!dropped) break;
            const destination = dropDestination(selectionIndex, targetId, position, instanceFits(dropped), hierarchyOptions);
            if (destination) insertReusableComponent(dropped, destination);
            else toast.error(`${dropped.name} cannot be placed there.`);
            break;
          }
          if (data.nodeType === TEMPLATE_CONTENT_TYPE) {
            // One content position per Page Template, and it lives in the
            // template's own top-level sequence — so a drop only decides where
            // in that sequence it lands.
            if (documentState.root.children.some((child) => child.type === TEMPLATE_CONTENT_TYPE)) {
              toast.error(t('web.builder.page_template_already_marks'));
              break;
            }
            const destination = dropDestination(selectionIndex, targetId, position, (container) => container.kind === 'document' && container.parentId === documentState.root.id, hierarchyOptions);
            insertContentPlaceholder(destination?.index);
            break;
          }
          if (data.nodeType) {
            const definition = componentMap.get(data.nodeType);
            const destination = dropDestination(selectionIndex, targetId, position, (container) => canPlaceIn(container, data.nodeType!, data.props), hierarchyOptions);
            if (!destination) { toast.error(t('web.builder.cannot_placed')); break; }
            placeNode(paletteSubtree({ key: 'drop', label: '', type: data.nodeType, props: data.props, styles: data.styles, children: data.children }, definition), destination);
            break;
          }
          if (data.moveNodeId) moveTo(data.moveNodeId, targetId, position);
          break;
        }
        case 'nc:key':
          handleRuntimeKey(data.key ?? '', !!data.ctrlKey, !!data.shiftKey, !!data.altKey);
          break;
      }
    };

    window.addEventListener('message', handler);
    return () => window.removeEventListener('message', handler);
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [activeLocale, defaultLocale, documentState, selectedNodeId, runOperation, rendered, renderDocument, menus, themeTokens, overrideLayer, reusableComponents, insertReusableComponent, selectionIndex, select, canDesign, canvasAnnotationRecord, canvasAnnotations, zoom, moveTo, placeNode, canPlaceIn, hierarchyOptions, accentColor, canvasForms, wordpressHtml, onOpenComponent, capabilities.editMasters, showPanel, dismissPanels, policy.panels]);

  // ── Structural gestures ────────────────────────────────────
  // They need the design right. For an editor they do nothing at all, so a
  // stray Delete can never take a section off the page; for a designer they
  // are always at hand, and every one of them is a single undo step.
  const structureAllowed = useCallback((): boolean => canDesign, [canDesign]);

  const deleteSelected = useCallback(() => {
    if (!structureAllowed()) return;
    if (structureLocked) return refuseStructuralEdit();
    if (!selectedNodeId || !selectionIndex || !documentState) return;
    const location = locationOf(selectionIndex, selectedNodeId);
    if (!location) return refuseMasterStructure();
    const removed = removeRendered(documentState, selectionIndex, selectedNodeId);
    const removedLabel = selectedEntry?.label ?? t('web.builder.element');
    if (!removed || !commitDocument(removed.document)) return;
    // What held the node is selected next; the document root is nothing to
    // select, so removing a top-level section leaves nothing selected.
    const holder = containerRenderedId(selectionIndex, location.container);
    setSelectedNodeId(holder && holder !== documentState.root.id ? holder : null);
    // Removing is never a question asked first: it is said, with the way back.
    toast(t('web.builder.removed_name', { name: removedLabel }), {
      id: 'builder-removed',
      action: { label: t('common.undo'), onClick: () => undoRef.current?.() },
    });
  }, [commitDocument, documentState, refuseMasterStructure, refuseStructuralEdit, selectedEntry, selectedNodeId, selectionIndex, structureAllowed, structureLocked, t]);

  const duplicateSelected = useCallback(() => {
    if (!structureAllowed()) return;
    if (structureLocked) return refuseStructuralEdit();
    if (!selectedNodeId || !selectionIndex || !documentState) return;
    // A template has exactly one content position, so there is nothing to copy.
    if (selectedNode?.type === TEMPLATE_CONTENT_TYPE) return;
    const location = locationOf(selectionIndex, selectedNodeId);
    if (!location) return refuseMasterStructure();
    const duplicated = duplicateRendered(documentState, selectionIndex, selectedNodeId);
    if (!duplicated || !commitDocument(duplicated.document)) return;
    selectPlaced(location.container, duplicated.node);
  }, [commitDocument, documentState, refuseMasterStructure, refuseStructuralEdit, selectPlaced, selectedNode, selectedNodeId, selectionIndex, structureAllowed, structureLocked]);

  const copySelected = useCallback(() => {
    if (!selectionIndex || !selectedNodeId || !structureAllowed()) return;
    // The clipboard carries the authored subtree, never one variant's values
    // and never a Component's own part.
    const authored = authoredSubtree(selectionIndex, selectedNodeId);
    if (!authored || authored.type === TEMPLATE_CONTENT_TYPE) return;
    clipboard.current = { node: structuredClone(authored) };
    setClipboardFilled(true);
    toast.success(t('web.builder.copied_element'));
  }, [selectedNodeId, selectionIndex, structureAllowed]);

  const pasteIntoSelection = useCallback(() => {
    if (!structureAllowed()) return;
    if (structureLocked) return refuseStructuralEdit();
    if (!clipboard.current || !documentState || !selectionIndex) return;
    const node = clipboard.current.node;
    const location = targetFor(nodeFits(node));
    if (!location) {
      toast.error(t('web.builder.cannot_pasted'));
      return;
    }
    placeNode(node, location);
  }, [documentState, placeNode, refuseStructuralEdit, selectionIndex, structureAllowed, structureLocked, targetFor]);

  const moveSelected = useCallback((direction: -1 | 1) => {
    if (!structureAllowed()) return;
    if (structureLocked) return refuseStructuralEdit();
    if (!selectedNodeId || !selectionIndex || !documentState) return;
    const location = locationOf(selectionIndex, selectedNodeId);
    if (!location) return refuseMasterStructure();
    const count = containerChildren(selectionIndex, location.container).length;
    const at = direction < 0 ? location.index - 1 : location.index + 2;
    if (at < 0 || at > count) return;
    const next = moveRendered(documentState, selectionIndex, selectedNodeId, location.container, at);
    if (next && commitDocument(next)) followSelectionRef.current = true;
  }, [commitDocument, documentState, refuseMasterStructure, refuseStructuralEdit, selectedNodeId, selectionIndex, structureAllowed, structureLocked]);

  structureToolRef.current = (tool: CanvasTool) => {
    if (tool === 'parent') selectParent();
    else if (tool === 'up') moveSelected(-1);
    else if (tool === 'down') moveSelected(1);
    else if (tool === 'duplicate') duplicateSelected();
    else if (tool === 'remove') deleteSelected();
  };

  const selectParent = useCallback(() => {
    if (!selectionIndex || !selectedNodeId) return;
    const parent = selectionIndex.parents.get(selectedNodeId);
    if (!parent || parent === selectionIndex.document.root.id) { select(null); return; }
    select(parent);
  }, [select, selectedNodeId, selectionIndex]);

  const selectChild = useCallback(() => {
    if (!selectionIndex) return;
    // An editor walks what carries content; a designer every node.
    const tree = canDesign ? hierarchy : contentHierarchy;
    const entry = selectedNodeId ? findHierarchyNode(tree, selectedNodeId) : null;
    const first = entry ? entry.children[0] : tree[0];
    if (first) select(first.renderedId, { deep: true });
  }, [canDesign, contentHierarchy, hierarchy, select, selectedNodeId, selectionIndex]);

  /**
   * Turn a nested instance into local elements.
   *
   * Detaching is deliberate and one-way: the result looks identical, but the
   * link to the master ends and its overrides become ordinary authored values.
   * It only exists where element trees are authored — inside a Component — since
   * a Page composes Components and has nowhere to put loose elements.
   */
  const detachSelectedInstance = useCallback(async () => {
    if (!documentState || !selectionIndex || !selectedNodeId || !selectedNode || selectedNode.type !== 'component_instance') return;
    const component = reusableComponents.find((candidate) => candidate.id === selectedNode.props.component_id);
    if (!component) {
      toast.error(t('web.builder.component_unavailable_instance_cannot'));
      return;
    }
    const location = locationOf(selectionIndex, selectedNodeId);
    const authored = authoredSubtree(selectionIndex, selectedNodeId);
    if (!location || !authored) return refuseMasterStructure();
    if (!await confirm({
      title: t('web.builder.detach_name', { name: component.name }),
      description: t('web.builder.keeps_current_content_but'),
      confirmLabel: t('web.builder.detach'),
    })) return;
    const detached = detachComponentInstance(authored, reusableComponents, unresolvedWording, classTheme);
    const removed = removeRendered(documentState, selectionIndex, selectedNodeId);
    if (!removed) return;
    const { document: next, node } = insertInto(removed.document, selectionIndex, location.container, detached, location.index, { freshIds: false });
    if (!commitDocument(next)) return;
    selectPlaced(location.container, node);
    toast.success(t('web.builder.detached_name', { name: component.name }));
  }, [classTheme, commitDocument, confirm, documentState, refuseMasterStructure, reusableComponents, selectPlaced, selectedNode, selectedNodeId, selectionIndex]);

  /**
   * Stop a node from following the Page Template it came from.
   *
   * Just as deliberate and one-way as detaching a Component instance: the node
   * keeps everything it shows and simply stops receiving template changes. The
   * origin stays recorded so the inspector can still say where it came from.
   */
  const detachSelectedFromTemplate = useCallback(async () => {
    if (!documentState || !selectedNode || !selectedNodeId) return;
    const origin = templateOriginOf(selectedNode);
    if (!origin || origin.detached) return;
    if (!await confirm({
      title: t('web.builder.detach_from_page_template_confirm'),
      description: t('web.builder.node_keeps_current_content'),
      confirmLabel: t('web.builder.detach'),
    })) return;
    const detached: DocumentNode = {
      ...selectedNode,
      metadata: { ...selectedNode.metadata, template_origin: { ...(selectedNode.metadata.template_origin as Record<string, unknown>), detached: true } },
    };
    const next = { ...documentState, root: replaceNode(documentState.root, selectedNodeId, detached) };
    recordHistory(documentState);
    markChanged(next);
    toast.success(t('web.builder.detached_page_template'));
  }, [confirm, documentState, markChanged, recordHistory, selectedNode, selectedNodeId]);

  /** Fold both side panels away, or bring them back — the canvas alone, and back. */
  const panelsOpen = panels.panelOpen || panels.inspectorOpen;
  const togglePanels = useCallback(() => {
    if (panelsOpen) { panels.closePanel(); panels.setInspectorOpen(false); return; }
    showPanel(panels.active ?? 'layers');
    panels.setInspectorOpen(true);
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [panelsOpen, panels.active, panels.closePanel, panels.setInspectorOpen, showPanel]);

  const zoomTo = useCallback((next: number | 'fit') => {
    if (next === 'fit') { setFitMode(true); return; }
    setFitMode(false);
    setZoom(Math.min(ZOOM_MAX, Math.max(ZOOM_MIN, Math.round(next * 10) / 10)));
  }, []);

  /**
   * The keyboard, wherever the focus is — the canvas forwards its keys here.
   * Every shortcut is also a command in the palette and an entry on the
   * shortcut sheet; the three are written from the same list of chords.
   */
  const handleRuntimeKey = useCallback(
    (key: string, ctrl: boolean, shift: boolean, alt = false): boolean => {
      const lower = key.toLowerCase();
      if (ctrl && lower === 'k') { setPaletteOpen((open) => !open); return true; }
      if (ctrl && lower === 's') { void flushChanges(); return true; }
      if (ctrl && (key === '=' || key === '+')) { zoomTo(zoom + 0.1); return true; }
      if (ctrl && key === '-') { zoomTo(zoom - 0.1); return true; }
      if (ctrl && key === '\\') { togglePanels(); return true; }
      if (key === 'Escape') {
        setContextMenu(null);
        if (previewing) { setPreviewing(false); return true; }
        if (insertAt) { setInsertAt(null); return true; }
        setSelectedNodeId(null);
        return true;
      }
      if (!ctrl && !alt && lower === 'p' && livePreview) { setPreviewing((current) => !current); return true; }
      if (key === '?') { setShortcutsOpen(true); return true; }
      // The preview is a page to look at: nothing in it is edited.
      if (previewing) return false;
      if (ctrl && lower === 'z' && !shift) { handleUndo(); return true; }
      if ((ctrl && lower === 'y') || (ctrl && shift && lower === 'z')) { handleRedo(); return true; }
      if (ctrl && lower === 'd' && selectedNodeId) { duplicateSelected(); return true; }
      if (ctrl && lower === 'c' && selectedNodeId) { copySelected(); return true; }
      if (ctrl && lower === 'v' && clipboard.current) { pasteIntoSelection(); return true; }
      if (ctrl) return false;
      if (alt && (key === 'ArrowUp' || key === 'ArrowDown') && selectedNodeId) { moveSelected(key === 'ArrowUp' ? -1 : 1); return true; }
      if (alt) return false;
      if ((key === 'Delete' || key === 'Backspace') && selectedNodeId) { deleteSelected(); return true; }
      // Up and down the hierarchy from the keyboard, as in every layer-based tool.
      if (key === 'Enter' && shift && selectedNodeId) { selectParent(); return true; }
      if (key === 'Enter' && !shift) { selectChild(); return true; }
      // Shift+1 fits, Shift+0 is 100 % — read by the printed key, whatever the layout.
      if (shift && key === '!') { zoomTo('fit'); return true; }
      if (shift && (key === ')' || key === '=')) { zoomTo(1); return true; }
      if (shift) return false;
      if (lower === 'a' && canDesign) { panels.toggle('add'); return true; }
      if (lower === 'l') { panels.toggle('layers'); return true; }
      // 1–4 open the inspector's tabs, in the order it shows them.
      const tab = tabForShortcut(key);
      if (tab && (tab === 'content' || canDesign)) { setInspectorTab(tab); panels.setInspectorOpen(true); return true; }
      return false;
    },
    // eslint-disable-next-line react-hooks/exhaustive-deps
    [flushChanges, handleUndo, handleRedo, duplicateSelected, deleteSelected, copySelected, pasteIntoSelection, moveSelected, selectedNodeId, selectParent, selectChild, previewing, insertAt, canDesign, setInspectorTab, togglePanels, zoomTo, zoom, livePreview, panels.toggle, panels.setInspectorOpen],
  );

  useEffect(() => {
    const onKeyDown = (e: KeyboardEvent) => {
      const target = e.target as HTMLElement;
      if (isTypingTarget(target)) return;
      // A menu, a dialog or a list box owns its keys while it is open.
      if (target.closest?.('[role="menu"],[role="dialog"],[role="listbox"],[role="alertdialog"]')) return;
      // Enter walks the hierarchy only where the hierarchy has the focus — the
      // page itself or the Layers tree. Inside a panel it belongs to the
      // control it was pressed on (a menu item, an option, a button).
      if (e.key === 'Enter' && target !== document.body && !target.closest('[role="tree"]')) return;
      if (handleRuntimeKey(e.key, e.ctrlKey || e.metaKey, e.shiftKey, e.altKey)) e.preventDefault();
    };
    window.addEventListener('keydown', onKeyDown);
    return () => window.removeEventListener('keydown', onKeyDown);
  }, [handleRuntimeKey]);

  // ── Library drag start ─────────────────────────────────────
  const handlePaletteDragStart = useCallback(
    (event: React.DragEvent, entry: PaletteInsert) => {
      event.dataTransfer.setData(
        'application/x-nc-component',
        JSON.stringify({ nodeType: entry.type, props: entry.props, styles: entry.styles, children: entry.children }),
      );
      event.dataTransfer.effectAllowed = 'copy';
    },
    [],
  );

  /** What domain panels need to describe the document without re-deriving it. */
  const panelContext: ArtifactPanelContext = useMemo(() => ({
    document: documentState,
    elementCatalog: componentMap.get('element')?.element_catalog ?? [],
    selectNode: (nodeId) => select(nodeId),
    renameNode: (nodeId, name) => runOperation({ type: 'renameNode', node_id: nodeId, name }),
  }), [componentMap, documentState, runOperation, select]);

  const handlePreview = useCallback(
    () => onPreview?.(flushChanges, activeThemeId === 'none' ? null : activeThemeId),
    [activeThemeId, flushChanges, onPreview],
  );
  const handlePublish = useCallback(async () => {
    if (!await flushChanges()) return;
    const published = await onPublish?.(() => Promise.resolve(true), revisionRef.current);
    // Publishing changes what the artifact *is*, not what the author typed, so
    // the panel adopts the result instead of it going stale until a reload.
    if (published) {
      artifactRef.current = published;
      savedArtifactRef.current = structuredClone(published);
      artifactDirtyRef.current = false;
      setArtifact(published);
      setArtifactDirty(false);
    }
  }, [flushChanges, onPublish]);

  const selectTheme = useCallback(async (themeId: string | null) => {
    const selected = themeId ? themes.find((theme) => theme.id === themeId) : null;
    if (themeId && !selected) return;
    setChangingTheme(true);
    try {
      const result = policy.themeSelection === 'artifact' ? await onThemeChange?.(themeId) : undefined;
      const nextDefinition = result?.themeDefinition ?? selected?.resolved_definition ?? selected?.definition ?? themeDefinitionFromStudio(emptyThemeDefinition());
      if (policy.themeSelection === 'artifact') {
        const current = artifactRef.current;
        const saved = savedArtifactRef.current;
        if (current?.contextType === 'page' || current?.contextType === 'page_template') {
          const next = { ...current, themeId };
          artifactRef.current = next;
          setArtifact(next);
        }
        if (saved?.contextType === 'page' || saved?.contextType === 'page_template') {
          savedArtifactRef.current = { ...saved, themeId };
        }
      }
      setActiveThemeId(result?.activeThemeId ?? themeId ?? 'none');
      setThemeDefinition(nextDefinition);
      setThemeTokens(themeRuntimeTokens(nextDefinition));
      setThemeOverrides({});
      toast.success(policy.themeSelection === 'artifact' ? `${policy.contextType === 'page' ? 'Page' : 'Template'} theme updated` : t('web.builder.preview_theme_updated'));
    } catch (error) { toast.error(errorMessage(error, t, { fallback: 'web.builder.failed_change_theme' })); }
    finally { setChangingTheme(false); }
  }, [onThemeChange, policy.themeSelection, themes]);

  useEffect(() => {
    if (loading) return;
    const viewportElement = canvasViewportRef.current;
    if (!viewportElement) return;
    const observer = new ResizeObserver(([entry]) => {
      setCanvasSize({ width: entry.contentRect.width, height: entry.contentRect.height });
    });
    observer.observe(viewportElement);
    return () => observer.disconnect();
  }, [loading]);

  // Opening a Builder on a laptop should show the whole page, not its left
  // third. The authored viewport stays 1280px; only the zoom adapts, and one
  // manual zoom hands control back for the rest of the session.
  const autoFitted = useRef(false);
  useEffect(() => { autoFitted.current = false; }, [resourceKey]);
  useEffect(() => {
    if (autoFitted.current || loading || canvasSize.width === 0) return;
    autoFitted.current = true;
    if (canvasSize.width - 32 < VIEWPORT_WIDTHS[viewport]) setFitMode(true);
  }, [canvasSize.width, loading, viewport]);

  useEffect(() => {
    if (!fitMode || canvasSize.width === 0) return;
    const fitted = Math.max(0.25, Math.min(1, (canvasSize.width - 32) / VIEWPORT_WIDTHS[viewport]));
    setZoom(fitted);
  }, [canvasSize.width, fitMode, viewport]);

  // ── Node actions ───────────────────────────────────────────
  // One list, read by the inspector header, the canvas toolbar, the context
  // menu, the palette and the keyboard.
  const componentOfSelection = selection?.component ?? selection?.owner?.component ?? null;
  const nodeActions = useMemo<NodeAction[]>(() => {
    if (!selection || !selectionIndex || !selectedEntry) return [];
    const actions: NodeAction[] = [];
    const hasParent = !!selectionIndex.parents.get(selection.renderedId) && selectionIndex.parents.get(selection.renderedId) !== selectionIndex.document.root.id;
    actions.push({ key: 'parent', label: t('web.builder.select_parent'), shortcut: 'shift+enter', disabled: !hasParent, run: selectParent });
    if (!canDesign) return actions;
    // Moving, copying and removing act on what this document arranges; a
    // Component's own part offers what can be done with its values instead.
    const structural = selectedEntry.structural && !structureLocked;
    const lockedReason = structureLocked
      ? t('web.builder.shares_component_structure_short', { value: overrideLayer?.label ?? 'This variant' })
      : t('web.builder.part_value_structure_edited', { value: componentOfSelection?.name ?? 'a Component' });
    const count = selectedLocation ? containerChildren(selectionIndex, selectedLocation.container).length : 0;
    if (structural) {
      if (selection.node.type !== TEMPLATE_CONTENT_TYPE) {
        actions.push({ key: 'duplicate', label: t('common.duplicate'), shortcut: 'mod+d', run: duplicateSelected });
      }
      actions.push({ key: 'up', label: t('common.move_up'), shortcut: 'alt+arrowup', disabled: !selectedLocation || selectedLocation.index === 0, run: () => moveSelected(-1) });
      actions.push({ key: 'down', label: t('common.move_down'), shortcut: 'alt+arrowdown', disabled: !selectedLocation || selectedLocation.index >= count - 1, run: () => moveSelected(1) });
      actions.push({ key: 'insertAfter', label: t('web.builder.insert_below'), run: () => { setInsertAt({ targetId: selection.renderedId, position: 'after' }); showPanel('add'); } });
      if (selection.node.type !== TEMPLATE_CONTENT_TYPE) {
        actions.push({ key: 'copy', label: t('common.copy'), shortcut: 'mod+c', run: copySelected });
      }
    }
    actions.push({ key: 'paste', label: t('web.builder.paste'), shortcut: 'mod+v', disabled: !clipboardFilled || structureLocked, reason: clipboardFilled ? undefined : t('web.builder.nothing_copied'), run: pasteIntoSelection });
    if (selection.kind === 'master' && selection.overridden) {
      actions.push({ key: 'reset', label: t('web.builder.reset_value', { value: componentOfSelection?.name ?? 'the Component' }), run: resetSelectedOverride });
    }
    if (onOpenComponent && capabilities.editMasters && componentOfSelection && !componentOfSelection.metadata?.built_in) {
      actions.push({ key: 'editComponent', label: t('web.builder.edit_name', { name: componentOfSelection.name }), run: () => onOpenComponent(componentOfSelection.id) });
    }
    if (selection.node.type === 'component_instance' && policy.contextType === 'component' && structural) {
      actions.push({ key: 'detach', label: t('web.builder.detach_value', { value: componentOfSelection?.name ?? 'Component' }), run: () => void detachSelectedInstance() });
    }
    const templateOrigin = selection.kind === 'page' ? templateOriginOf(selection.node) : null;
    if (templateOrigin && !templateOrigin.detached && policy.contextType === 'page') {
      actions.push({ key: 'detachTemplate', label: t('web.builder.detach_from_page_template'), run: () => void detachSelectedFromTemplate() });
    }
    actions.push({ key: 'delete', label: t('common.delete'), shortcut: 'delete', destructive: true, disabled: !structural, reason: structural ? undefined : lockedReason, run: deleteSelected });
    return actions;
  }, [canDesign, capabilities.editMasters, clipboardFilled, componentOfSelection, copySelected, deleteSelected, detachSelectedFromTemplate, detachSelectedInstance, duplicateSelected, moveSelected, onOpenComponent, overrideLayer?.label, pasteIntoSelection, policy.contextType, resetSelectedOverride, selectParent, selectedEntry, selectedLocation, selection, selectionIndex, showPanel, structureLocked, t]);

  // The same actions, drawn on the canvas beside the selection: what is
  // offered there is exactly what the inspector offers. A block the document
  // arranges gets the whole bar and a "+" on its edges; a Component's own
  // part gets the way up and the menu with what can be done with its values.
  const canvasTools = useMemo<Partial<Record<CanvasTool, boolean>>>(() => {
    if (!selectedEntry || previewing) return {};
    const tools: Partial<Record<CanvasTool, boolean>> = {};
    const parent = nodeActions.find((candidate) => candidate.key === 'parent');
    if (parent) tools.parent = !parent.disabled;
    if (!canDesign) return tools;
    const structural = selectedEntry.structural && !structureLocked;
    if (structural) {
      const pairs: Array<[CanvasTool, NodeAction['key']]> = [['up', 'up'], ['down', 'down'], ['duplicate', 'duplicate'], ['remove', 'delete']];
      for (const [tool, key] of pairs) {
        const action = nodeActions.find((candidate) => candidate.key === key);
        if (action) tools[tool] = !action.disabled;
      }
      tools.insertBefore = true;
      tools.insertAfter = true;
      // The "+" on the edges is for the blocks a page is a sequence of; a
      // small element inside one has its "+" in the toolbar only.
      tools.edges = !!selectedLocation && selectedLocation.container.kind === 'document' && selectedLocation.container.parentId === selectionIndex?.document.root.id;
    }
    tools.menu = true;
    return tools;
  }, [canDesign, nodeActions, previewing, selectedEntry, selectedLocation, selectionIndex, structureLocked]);
  canvasToolsRef.current = canvasTools;
  const canvasToolsKey = JSON.stringify(canvasTools);
  const postedSelectionRef = useRef<string | null>(null);
  useEffect(() => {
    if (!runtimeReady.current) return;
    // A new selection made from a panel is scrolled to; new tools for the
    // same selection are only redrawn.
    const moved = postedSelectionRef.current !== selectedNodeId;
    postedSelectionRef.current = selectedNodeId;
    postToRuntime({ type: 'nc:setSelection', nodeId: selectedNodeId, tools: canvasToolsRef.current, scrollIntoView: moved && selectionOriginRef.current !== 'canvas' });
    if (moved) selectionOriginRef.current = 'panel';
  }, [selectedNodeId, canvasToolsKey, postToRuntime]);

  // ── Preview ────────────────────────────────────────────────
  const loadPreview = useCallback(async () => {
    if (!livePreview) return;
    setPreviewLoading(true);
    try {
      // The preview renders what is saved, so what was typed a moment ago
      // is saved first.
      if (!await flushChanges()) {
        toast.error(t('web.builder.preview_not_opened_unsaved', { what: t('web.builder.the_latest_changes') }));
        setPreviewing(false);
        return;
      }
      setPreviewHtml(await livePreview({ locale: activeLocale || null, themeId: activeThemeId === 'none' ? null : activeThemeId }));
    } catch (error) {
      toast.error(errorMessage(error, t, { fallback: 'web.builder.preview_failed' }));
      setPreviewing(false);
    } finally {
      setPreviewLoading(false);
    }
  }, [activeLocale, activeThemeId, flushChanges, livePreview, t]);

  // Entering the preview, or changing its language, renders it again.
  useEffect(() => {
    if (previewing) void loadPreview();
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [previewing, activeLocale, shortcodes]);

  // The previewed page reports what a visitor did that only this screen can
  // answer: a language chosen, a link followed.
  useEffect(() => {
    if (!previewing) return;
    const onMessage = (event: MessageEvent) => {
      if (event.source !== previewFrameRef.current?.contentWindow) return;
      const data = event.data as { __nc?: boolean; type?: string; detail?: { locale?: string; href?: string; hash?: string; pathname?: string } } | null;
      if (!data || data.__nc !== true) return;
      if (data.type === 'nc:locale' && data.detail?.locale && localeOptions.includes(data.detail.locale)) {
        setCanvasLocale(data.detail.locale);
        return;
      }
      if (data.type !== 'nc:navigate') return;
      const href = data.detail?.href ?? '';
      const hash = data.detail?.hash ?? '';
      const ownPath = artifact?.contextType === 'page' ? artifact.path ?? `/${artifact.slug}` : null;
      if (hash && (href.startsWith('#') || (ownPath !== null && data.detail?.pathname === ownPath))) {
        previewFrameRef.current?.contentWindow?.postMessage({ __ncCmd: true, type: 'nc:showAnchor', detail: { hash } }, '*');
        return;
      }
      toast.info(t('web.builder.preview_link_elsewhere', { value: href || hash }));
    };
    window.addEventListener('message', onMessage);
    return () => window.removeEventListener('message', onMessage);
  }, [artifact, localeOptions, previewing, t]);

  // The context menu opened before the selection resolved; it takes the
  // actions of whatever is selected now.
  useEffect(() => {
    if (!contextMenu || contextMenu.actions === nodeActions) return;
    setContextMenu((current) => current ? { ...current, actions: nodeActions, title: selectedEntry?.label ?? current.title } : current);
  }, [contextMenu, nodeActions, selectedEntry?.label]);

  const openLayerContextMenu = useCallback((renderedId: string, event: React.MouseEvent) => {
    select(renderedId);
    setContextMenu({ x: event.clientX, y: event.clientY, title: canvasAnnotations.get(renderedId)?.label ?? t('web.builder.element'), actions: [] });
  }, [canvasAnnotations, select]);

  // ── Command palette and shortcut sheet ─────────────────────
  // Everything the surface can do right now, each with the key that does the
  // same: the palette is also where the keyboard is learned. Long lists —
  // every Component, every layer — appear once something is typed.
  const navigate = useNavigate();
  const goTo = useCallback(async (to: string) => {
    if (await flushChanges()) navigate(to);
  }, [flushChanges, navigate]);
  const showDocumentSettings = useCallback(() => {
    select(null);
    panels.setInspectorOpen(true);
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [select, panels.setInspectorOpen]);

  // Pages are made of sections; a variant shows one part of a component only.
  const canAskAi = host.ai && policy.contextType === 'page' && !overrideLayer && !!documentState;
  const commands = useMemo<EditorCommand[]>(() => {
    const group = {
      add: t('web.shell.group.add'),
      selection: t('web.shell.group.selection'),
      layers: t('web.shell.group.layers'),
      inspector: t('web.shell.group.inspector'),
      view: t('web.shell.group.view'),
      document: t('web.shell.group.document'),
      help: t('web.shell.group.help'),
    };
    const list: EditorCommand[] = [];
    const actionIcons: Partial<Record<NodeAction['key'], LucideIcon>> = {
      parent: CornerLeftUp, up: ArrowUp, down: ArrowDown, duplicate: Copy, delete: Trash2, copy: Copy, paste: ClipboardPaste,
      reset: RotateCcw, detach: Unlink, detachTemplate: Unlink, editComponent: PenLine, insertAfter: Plus,
    };
    for (const action of nodeActions) {
      list.push({ id: `action-${action.key}`, label: action.label, group: group.selection, icon: actionIcons[action.key], shortcut: action.shortcut, disabled: action.disabled, hint: action.disabled ? action.reason : undefined, run: action.run });
    }
    if (selectedNodeId) list.push({ id: 'deselect', label: t('web.shell.deselect'), group: group.selection, icon: X, shortcut: 'escape', run: () => select(null) });
    if (canAskAi) list.push({ id: 'ai', label: t('web.builder.ai.title'), group: group.document, icon: Sparkles, run: () => setAiOpen(true) });
    if (canDesign) {
      list.push({ id: 'open-library', label: t('web.shell.open_library'), group: group.add, icon: Plus, shortcut: 'a', run: openLibrary });
      for (const component of reusableComponents) {
        list.push({
          id: `insert-component-${component.id}`, label: t('web.shell.insert_name', { name: component.name }), group: group.add, icon: Blocks,
          hint: component.category ?? undefined, keywords: `${component.identifier} ${component.description ?? ''}`, searchOnly: true,
          run: () => insertReusableComponent(component),
        });
      }
      if (policy.panels.includes('elements')) {
        for (const element of elementCatalog.filter((item) => item.palette_rank !== null)) {
          list.push({
            id: `insert-element-${element.tag}`, label: t('web.shell.insert_name', { name: registryLabel(t, element.label) }), group: group.add, icon: MousePointerClick,
            hint: `<${element.tag}>`, keywords: element.tag, searchOnly: true,
            run: () => insertComponent({ key: `html-${element.tag}`, type: 'element', label: element.label, props: element.default_props, children: element.default_children }),
          });
        }
      }
    }
    const visit = (entries: typeof hierarchy, depth: number) => {
      for (const entry of entries) {
        if (list.length > 900) return;
        list.push({
          id: `layer-${entry.renderedId}`, label: entry.text ? `${entry.label} · ${entry.text}` : entry.label, group: group.layers, icon: entry.kind === 'component' ? Blocks : Layers,
          hint: entry.ownership === 'master' ? t('web.builder.part_component') : undefined, searchOnly: true, run: () => select(entry.renderedId, { deep: true }),
        });
        if (depth < 12) visit(entry.children, depth + 1);
      }
    };
    visit(canDesign ? hierarchy : contentHierarchy, 0);
    inspectorTabsFor(canDesign).forEach((tab, index) => {
      list.push({ id: `tab-${tab}`, label: t('web.shell.show_tab', { tab: t(TAB_LABELS[tab].label) }), group: group.inspector, icon: Settings2, shortcut: String(index + 1), run: () => { setInspectorTab(tab); panels.setInspectorOpen(true); } });
    });
    if (canDesign) list.push({ id: 'panel-add', label: t('web.shell.add'), group: group.view, icon: Plus, shortcut: 'a', run: () => panels.toggle('add') });
    list.push({ id: 'panel-layers', label: t('web.builder.layers'), group: group.view, icon: Layers, shortcut: 'l', run: () => panels.toggle('layers') });
    list.push({ id: 'panels', label: t('web.shell.toggle_panels'), group: group.view, icon: Maximize2, shortcut: 'mod+\\', run: togglePanels });
    if (livePreview) list.push({ id: 'preview', label: previewing ? t('web.shell.end_preview') : t('common.preview'), group: group.view, icon: Eye, shortcut: 'p', run: () => setPreviewing((current) => !current) });
    const devices: Array<[Device, LucideIcon, string]> = [['desktop', Monitor, 'web.layout.desktop'], ['tablet', Tablet, 'web.layout.tablet'], ['mobile', Smartphone, 'web.layout.mobile']];
    for (const [device, icon, label] of devices) {
      list.push({ id: `device-${device}`, label: t('web.shell.view_on', { device: t(label) }), group: group.view, icon, hint: `${VIEWPORT_WIDTHS[device]} px`, disabled: viewport === device, run: () => setViewport(device) });
    }
    list.push({ id: 'zoom-fit', label: t('web.layout.fit_workspace'), group: group.view, icon: Maximize2, shortcut: 'shift+1', run: () => zoomTo('fit') });
    list.push({ id: 'zoom-100', label: t('web.shell.zoom_100'), group: group.view, icon: Search, shortcut: 'shift+0', run: () => zoomTo(1) });
    for (const code of localeOptions.length > 1 ? localeOptions : []) {
      list.push({ id: `locale-${code}`, label: t('web.builder.show_canvas_value', { value: code.toUpperCase() }), group: group.view, icon: Languages, disabled: code === activeLocale, run: () => setCanvasLocale(code) });
    }
    if (canvasInfo.overlays > 0) {
      list.push({ id: 'overlays', label: overlaysVisible ? t('web.builder.overlays_hide') : t('web.builder.overlays_show'), group: group.view, icon: overlaysVisible ? EyeOff : Eye, run: () => setOverlaysVisible((visible) => !visible) });
    }
    list.push({ id: 'save', label: t('web.shell.save_now'), group: group.document, icon: Save, shortcut: 'mod+s', run: () => void flushChanges() });
    if (onPublish && capabilities.publish) list.push({ id: 'publish', label: t('common.publish'), group: group.document, icon: Rocket, run: () => void handlePublish() });
    list.push({ id: 'settings', label: t('web.shell.document_settings', { kind: t(policy.artifactLabel) }), group: group.document, icon: Settings2, run: showDocumentSettings });
    if (onPreview) list.push({ id: 'preview-tab', label: t('web.layout.preview_new_tab'), group: group.document, icon: ExternalLink, run: () => void handlePreview() });
    if (liveUrl) list.push({ id: 'live', label: t('web.builder.view_live_page'), group: group.document, icon: ExternalLink, run: () => window.open(liveUrl, '_blank', 'noopener') });
    for (const sibling of siblings) {
      if (sibling.current) continue;
      list.push({ id: `open-${sibling.id}`, label: t('web.shell.open_name', { name: sibling.label }), group: group.document, icon: FileText, hint: sibling.hint, run: () => void goTo(sibling.to) });
    }
    list.push({ id: 'shortcuts', label: t('web.shell.shortcuts'), group: group.help, icon: Keyboard, shortcut: '?', run: () => setShortcutsOpen(true) });
    return list;
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [activeLocale, canAskAi, canDesign, canvasInfo.overlays, capabilities.publish, contentHierarchy, elementCatalog, flushChanges, goTo, handlePreview, handlePublish, hierarchy, insertComponent, insertReusableComponent, livePreview, liveUrl, localeOptions, nodeActions, onPreview, onPublish, openLibrary, overlaysVisible, panels.toggle, panels.setInspectorOpen, policy.artifactLabel, policy.panels, previewing, reusableComponents, select, selectedNodeId, setInspectorTab, showDocumentSettings, siblings, t, togglePanels, viewport, zoomTo]);

  const shortcutGroups = useMemo<ShortcutGroup[]>(() => [
    {
      title: t('web.shell.group.general'),
      items: [
        { label: t('web.shell.command_palette'), shortcut: 'mod+k' },
        { label: t('web.shell.shortcuts'), shortcut: '?' },
        { label: t('common.save'), shortcut: 'mod+s' },
        { label: t('common.undo'), shortcut: 'mod+z' },
        { label: t('common.redo'), shortcut: ['mod+shift+z', 'mod+y'] },
        { label: t('common.preview'), shortcut: 'p' },
        { label: t('web.shell.toggle_panels'), shortcut: 'mod+\\' },
      ],
    },
    {
      title: t('web.shell.group.selection'),
      items: [
        { label: t('web.shell.select_click'), shortcut: 'click' },
        { label: t('web.shell.select_deep'), shortcut: 'alt+click' },
        { label: t('web.shell.edit_text_inline'), shortcut: 'dblclick' },
        { label: t('web.builder.select_parent'), shortcut: 'shift+enter' },
        { label: t('web.shell.select_child'), shortcut: 'enter' },
        { label: t('web.shell.deselect'), shortcut: 'escape' },
      ],
    },
    ...(canDesign ? [{
      title: t('web.shell.group.arrange'),
      items: [
        { label: t('common.duplicate'), shortcut: 'mod+d' },
        { label: t('common.copy'), shortcut: 'mod+c' },
        { label: t('web.builder.paste'), shortcut: 'mod+v' },
        { label: t('common.move_up'), shortcut: 'alt+arrowup' },
        { label: t('common.move_down'), shortcut: 'alt+arrowdown' },
        { label: t('common.delete'), shortcut: ['delete', 'backspace'] },
      ],
    }] : []),
    {
      title: t('web.shell.group.panels'),
      items: [
        ...(canDesign ? [{ label: t('web.shell.add'), shortcut: 'a' }] : []),
        { label: t('web.builder.layers'), shortcut: 'l' },
        ...inspectorTabsFor(canDesign).map((tab, index) => ({ label: t('web.shell.show_tab', { tab: t(TAB_LABELS[tab].label) }), shortcut: String(index + 1) })),
      ],
    },
    {
      title: t('web.shell.group.view'),
      items: [
        { label: t('web.layout.zoom_in'), shortcut: 'mod+=' },
        { label: t('web.layout.zoom_out'), shortcut: 'mod+-' },
        { label: t('web.layout.fit_workspace'), shortcut: 'shift+1' },
        { label: t('web.shell.zoom_100'), shortcut: 'shift+0' },
      ],
    },
  ], [canDesign, t]);

  // ── Render ─────────────────────────────────────────────────
  if (loading) return <SurfaceState loading />;

  if (loadError) {
    return (
      <SurfaceState
        title={t('web.builder.not_load_builder')}
        message={loadError}
        backUrl={backUrl}
        backLabel={t('web.builder.back_to', { target: t(policy.artifactLabelPlural) })}
        onRetry={() => setLoadAttempt((attempt) => attempt + 1)}
      />
    );
  }

  const themeCss = resolveCssAssetUrls(compileThemeCss(themeDefinitionFromStorage({ definition: themeDefinition })), assetBase);
  // The published page's cascade: base layer, theme, utilities. With the theme
  // before the base layer the preflight's `body { font-family }` beats the
  // theme's body font; with it after the utilities a theme rule or text style
  // beats an authored class of the same specificity (runtime setDocumentBaseCss).
  const runtimeSrcDoc = `<!DOCTYPE html><html><head><style id="doc-base"></style><style id="theme-css">${themeCss.replace(/<\/style/gi, '<\\/style')}</style><style id="doc-css"></style></head><body><div id="root"></div><script>${CANVAS_RUNTIME_JS}</script><script>${FLOWBITE_RUNTIME_JS}</script><script>${FLOWBITE_CANVAS_BOOTSTRAP}</script></body></html>`;

  const width = VIEWPORT_WIDTHS[viewport];
  const frameHeight = Math.max(640, canvasSize.height > 0 ? (canvasSize.height - 32) / zoom : 720);
  const emptyDocument = (documentState?.root.children.length ?? 0) === 0;
  const bareRoot = !emptyDocument
    && policy.singleTopLevel
    && documentState?.root.children.length === 1
    && documentState.root.children[0].children.length === 0
    && !String(documentState.root.children[0].props.text ?? '').trim();

  const kind = t(policy.artifactLabel);
  const artifactStatus = artifact?.contextType === 'page' ? artifact.status : null;

  // The way from the document to the selection: every ancestor, each a click.
  const ancestors = selectedNodeId ? (hierarchyPath(hierarchy, selectedNodeId) ?? []).slice(0, -1) : [];
  const path: InspectorPathStep[] = [
    { id: ROOT_STEP, label: pageName || kind },
    ...ancestors.map((entry) => ({ id: entry.renderedId, label: entry.kind === 'slot' ? entry.slot?.name ?? entry.label : entry.label })),
  ];

  const editableMaster = componentOfSelection && onOpenComponent && capabilities.editMasters && !componentOfSelection.metadata?.built_in ? componentOfSelection : null;
  const inspectorHeader = selection && selectedEntry ? inspectorHeaderFor({
    selection, entry: selectedEntry, tab: inspectorTab, component: componentOfSelection, t, rt,
    // A part that fills a Component's field is called what it is on this
    // page — "Headline", the field — rather than its element ("Text").
    displayName: focusField?.startsWith('prop:') ? (() => {
      const field = selectedFields.find((candidate) => candidate.key === focusField);
      return field ? registryLabel(t, field.label) : undefined;
    })() : undefined,
    artifactLabel: t(policy.artifactLabelLower),
    elementCatalog: panelContext.elementCatalog,
    actions: <NodeActionButtons actions={nodeActions.filter((action) => action.key !== 'insertAfter')} />,
    primaryAction: editableMaster ? (
      <button type="button" className="inline-flex items-center gap-1 font-medium text-[var(--color-accent-text)] hover:underline" onClick={() => onOpenComponent!(editableMaster.id)}>
        <PenLine className="h-3 w-3" /> {t('web.builder.edit_name', { name: editableMaster.name })}
      </button>
    ) : undefined,
    path,
    onPathSelect: (id) => select(id === ROOT_STEP ? null : id, { deep: true }),
    // A name organises the tree. A variant shares the Component's names; the
    // Content placeholder is a position with no name of its own.
    onRename: !canDesign || selectedEntry.kind === 'placeholder' || (structureLocked && selection.kind !== 'page') ? undefined : (name) => {
      if (selection.origin) runDeepOperation(selection.renderedId, { type: 'renameNode', node_id: selection.renderedId, name });
      else runOperation({ type: 'renameNode', node_id: selection.renderedId, name });
    },
  }) : null;

  // The inspector for a node in one of its tabs.
  const nodeInspector = (view: InspectorView) => selection && selectionIndex && selectedNode ? (
    <NodeInspector
      view={view}
      node={selectedNode}
      definition={componentMap.get(selectedNode.type)}
      componentPublicProps={componentPublicProps}
      selectionPath={deepSelection ? [] : (selectionIndex.document.root ? pathToNode(selectionIndex.document.root, selectedNode.id) ?? [] : [])}
      onOperation={(operation) => deepSelection ? runDeepOperation(deepSelection.renderedId, operation) : runOperation(operation)}
      device={viewport}
      onDeviceChange={setViewport}
      themeDefinition={themeDefinition}
      themeOverrides={themeOverrides}
      extraSections={deepSelection ? undefined : nodeSections?.(selectedNode, panelContext)}
      overrides={deepSelection
        ? (deepSelection.kind === 'master' && deepSelection.owner ? ((deepSelection.owner.node.props.local_overrides ?? {}) as OverrideMap) : undefined)
        : overrideLayer?.overrides}
      overrideLabel={deepSelection ? t('web.builder.this_artifact', { artifact: t(policy.artifactLabelLower) }) : overrideLayer?.label}
      structureLocked={deepSelection?.kind === 'master'}
      menus={menus}
      websiteId={websiteIdFromKey}
      computed={computedStyles.nodeId === selectedNodeId ? computedStyles.values : undefined}
      // Text and attribute values in the language on the canvas, through the
      // same rule as the Content fields.
      localized={selection ? {
        read: (path) => localizedProp(selectionIndex, selection, path, { locale: activeLocale, defaultLocale }).value,
        write: (path, value) => {
          const operation = localizedProp(selectionIndex, selection, path, { locale: activeLocale, defaultLocale }).write(value);
          if (operation) runOperation(operation);
        },
        notice: <TranslationNotice locale={activeLocale} defaultLocale={defaultLocale} />,
      } : undefined}
    />
  ) : null;

  const placeholderNote = (
    // Nothing to configure: it is a position, not an element. The panel says
    // so rather than showing controls that would have nothing to act on.
    <div className="space-y-2 p-4 text-xs leading-relaxed text-[var(--color-fg-muted)]">
      <p>{t('web.builder.marks_where_page_created')}</p>
      <p>{t('web.builder.no_settings_never_appears')}</p>
    </div>
  );

  // What the inspector shows: the selection in its tab, or — with nothing
  // selected — the artifact's own settings.
  let inspectorBody: React.ReactNode = null;
  if (!selection || !selectionIndex || !selectedNode) {
    inspectorBody = artifact ? (
      <ArtifactSidebar
        artifact={artifact}
        options={artifactOptions}
        themes={themes}
        activeThemeId={activeThemeId}
        changingTheme={changingTheme}
        contentOnly={!canDesign}
        definitionControls={canDesign ? artifactPanel?.(panelContext) : undefined}
        onChange={changeArtifact}
        onThemeSelect={(themeId) => void selectTheme(themeId)}
      />
    ) : null;
  } else if (selectedNode.type === TEMPLATE_CONTENT_TYPE) {
    inspectorBody = placeholderNote;
  } else if (inspectorTab === 'content') {
    const instance = selectedNode.type === 'component_instance';
    inspectorBody = (
      <>
        <ContentInspector
          fields={selectedFields}
          focusKey={focusField}
          locale={activeLocale}
          defaultLocale={defaultLocale}
          // "Nothing to edit" only where nothing else follows below.
          showEmpty={!canDesign || !(instance || nodeSections)}
          onOperation={(operation) => runOperation(operation)}
        />
        {canDesign && instance && (
          <ReusableInstanceInspector
            node={selectedNode}
            component={componentOfSelection ?? undefined}
            availableComponents={reusableComponents}
            elementCatalog={panelContext.elementCatalog}
            onChange={(props: ComponentInstanceProps) => deepSelection
              ? runDeepOperation(deepSelection.renderedId, { type: 'updateProps', node_id: deepSelection.renderedId, props: { ...props }, replace: true })
              : runOperation({ type: 'updateProps', node_id: selectedNode.id, props: { ...props }, replace: true })}
            onSelectPart={(authoredId) => {
              const renderedId = renderedIdFor(selectionIndex, selection.renderedId, authoredId);
              if (renderedId) select(renderedId, { deep: true });
            }}
            onAddToSlot={(slotId) => {
              const slot = componentOfSelection?.slots.find((item) => item.id === slotId);
              const region = slot ? renderedIdFor(selectionIndex, selection.renderedId, slot.target_node_id) : null;
              if (region) addToSlot(region);
            }}
            canAddToSlots={!structureLocked}
            classTheme={classTheme}
            contentAbove
          />
        )}
        {canDesign && nodeInspector('content')}
      </>
    );
  } else {
    inspectorBody = nodeInspector(inspectorTab);
  }

  // The library notice: where a click in it will put something.
  const insertNotice = insertAt ? (
    <PanelNotice
      tone="accent"
      icon={Plus}
      className="mb-3"
      action={(
        <button type="button" className="inline-flex items-center text-[var(--color-accent-text)] hover:opacity-70" onClick={() => setInsertAt(null)} title={t('common.cancel')} aria-label={t('common.cancel')}>
          <X className="h-3 w-3" />
        </button>
      )}
    >
      {rt(insertAt.position === 'before' ? 'web.builder.insert_point_before' : 'web.builder.insert_point_after', { name: canvasAnnotations.get(insertAt.targetId)?.label ?? t('web.builder.element') }, { strong: 'font-semibold' })}
    </PanelNotice>
  ) : selectedEntry?.kind === 'slot' ? (
    <PanelNotice tone="accent" icon={Plus} className="mb-3">
      {rt('web.builder.adds_into_slot_of', { slot: selectedEntry.label, owner: selection?.owner?.node.name || componentOfSelection?.name || t('web.builder.component') }, { strong: 'font-semibold' })}
    </PanelNotice>
  ) : canDesign ? (() => {
    // Where a click in the library lands right now — said exactly, from the
    // same placement the click will use.
    const placing = libraryTab === 'elements' && policy.panels.includes('elements')
      ? (container: Container) => canPlaceIn(container, 'element', { tag: 'div' })
      : (container: Container) => canPlaceIn(container, 'component_instance');
    const location = targetFor(placing);
    if (!location || !selectionIndex) return null;
    const siblings = containerChildren(selectionIndex, location.container);
    const before = siblings[location.index - 1];
    const holder = containerRenderedId(selectionIndex, location.container);
    const label = (renderedId: string | null | undefined) => (renderedId ? findHierarchyNode(hierarchy, renderedId)?.label : undefined) ?? t('web.builder.element');
    const text = before && location.container.kind === 'document'
      ? rt('web.shell.insert_lands_after', { name: label(before.id) }, { strong: 'font-semibold text-[var(--color-fg)]' })
      : holder && holder !== selectionIndex.document.root.id
        ? rt('web.shell.insert_lands_in', { name: label(holder) }, { strong: 'font-semibold text-[var(--color-fg)]' })
        : t('web.shell.insert_lands_start');
    return <PanelNotice icon={Plus} className="mb-3">{text}</PanelNotice>;
  })() : null;

  const toolItems: Array<ToolItem<RailPanel>> = [
    ...(canDesign ? [{
      key: 'add' as const, label: t('web.shell.add'), icon: Plus, shortcut: 'a',
      description: t(policy.panels.includes('elements') ? 'web.shell.add_hint_component' : 'web.shell.add_hint'),
    }] : []),
    { key: 'layers', label: t('web.builder.layers'), icon: Layers, shortcut: 'l', description: t(canDesign ? 'web.shell.layers_hint' : 'web.shell.layers_hint_content') },
  ];

  const libraryTabs: Array<Segment<'elements' | 'components'>> = [
    { key: 'elements', label: t('web.builder.elements') },
    { key: 'components', label: t('web.builder.components') },
  ];
  const showLayersContent = !canDesign || layersContentOnly;
  const panel = previewing || !panels.panelOpen || !panels.active ? null : panels.active === 'add' && canDesign ? (
    <EditorPanel>
      {policy.panels.includes('elements') && (
        <Segments tabs className="mb-3" items={libraryTabs} value={libraryTab} onChange={setLibraryTab} label={t('web.shell.add')} />
      )}
      {insertNotice}
      {libraryTab === 'elements' && policy.panels.includes('elements') ? (
        <ComponentPalette
          components={components}
          selectedNode={selectedEntry?.kind === 'slot' || selectedEntry?.ownership === 'document' ? selectedNode : null}
          // On a tablet or a phone the library makes room for what was added.
          onInsert={(entry) => { insertComponent(entry); panels.handOff(false); }}
          onDragStart={handlePaletteDragStart}
        />
      ) : (
        <ReusableComponentPalette
          components={reusableComponents}
          onInsert={(component) => { insertReusableComponent(component); panels.handOff(false); }}
          onDragStart={handleReusableDragStart}
          placedIds={placedIds}
          previewUrl={componentPreviewUrl}
          contentPlaceholder={policy.contentPlaceholder ? {
            available: !hasContentPlaceholder,
            onInsert: () => { insertContentPlaceholder(); panels.handOff(false); },
            onDragStart: handleContentPlaceholderDragStart,
          } : undefined}
        />
      )}
    </EditorPanel>
  ) : (
    <EditorPanel padded={false}>
      <div className="min-h-0 flex-1 overflow-y-auto p-2">
      {!canDesign && (
        <PanelNotice icon={Type} className="mx-1.5 mb-2 mt-1">{t('web.builder.content_mode_design_unavailable')}</PanelNotice>
      )}
      <LayerTree
        key={showLayersContent ? 'content' : 'design'}
        nodes={showLayersContent ? contentHierarchy : hierarchy}
        mode={showLayersContent ? 'content' : 'design'}
        selectedId={selectedNodeId}
        selectedChain={selectedChain}
        // Choosing a layer on a tablet or a phone is choosing what to edit: the inspector takes over.
        onSelect={(target) => { select(target, { deep: true }); panels.handOff(true); }}
        onDrop={canDesign ? moveTo : undefined}
        canDrop={canDesign ? canDropIn : undefined}
        onAddToSlot={canDesign && !structureLocked ? addToSlot : undefined}
        onContextMenu={openLayerContextMenu}
        locked={!canDesign || structureLocked}
        emptyLabel={showLayersContent
          ? t('web.builder.nothing_artifactlabel_editable_content', { artifactLabel: t(policy.artifactLabelLower) })
          : t('web.builder.nothing_artifactlabel', { artifactLabel: t(policy.artifactLabelLower) })}
      />
      </div>
    </EditorPanel>
  );

  const layersFilter = canDesign && panels.active === 'layers' ? (
    <ShellTooltip label={layersContentOnly ? t('web.shell.layers_all') : t('web.shell.layers_content_only')}>
      <Button variant="ghost" size="icon-xs" className="!rounded-[var(--radius-sm)]" aria-pressed={layersContentOnly} data-active={layersContentOnly ? 'true' : undefined} aria-label={t('web.shell.layers_content_only')} onClick={() => setLayersContentOnly((value) => !value)}>
        <Type className="h-3.5 w-3.5" />
      </Button>
    </ShellTooltip>
  ) : undefined;

  const documentMenu: DocumentMenuEntry[] = [
    { key: 'settings', label: t('web.shell.document_settings', { kind }), icon: Settings2, onSelect: showDocumentSettings },
    ...(contextUrl && websiteName ? [{ key: 'context', label: t('web.shell.open_name', { name: websiteName }), icon: Globe, onSelect: () => { void goTo(contextUrl); } }] : []),
    ...(liveUrl ? [{ key: 'live', label: t('web.builder.view_live_page'), icon: ExternalLink, onSelect: () => { window.open(liveUrl, '_blank', 'noopener'); } }] : []),
    ...(onPreview ? [{ key: 'preview-tab', label: t('web.layout.preview_new_tab'), icon: Eye, onSelect: () => { void handlePreview(); } }] : []),
    ...siblings.map((sibling) => ({
      key: `doc-${sibling.id}`, label: sibling.label, icon: FileText, current: sibling.current, hint: sibling.hint,
      group: t('web.shell.switch_to', { kind: t(policy.artifactLabelPlural) }),
      onSelect: () => { if (!sibling.current) void goTo(sibling.to); },
    })),
  ];

  const languageSwitch = localeOptions.length > 1 ? (
    <Segments
      label={t('web.builder.canvas_language')}
      className="shrink-0"
      value={activeLocale}
      onChange={setCanvasLocale}
      items={localeOptions.map((code) => ({ key: code, label: code.toUpperCase() }))}
    />
  ) : null;
  const overlaysToggle = !previewing && canvasInfo.overlays > 0 ? (
    // Floating layers such as a cookie banner cover the page while editing;
    // they are out of the way until asked for.
    <ShellTooltip label={overlaysVisible ? t('web.builder.overlays_hide') : t('web.builder.overlays_show')} description={t('web.shell.overlays_hint')}>
      <Button variant="ghost" size="icon-sm" className="!rounded-[var(--radius-md)]" aria-pressed={overlaysVisible} data-active={overlaysVisible ? 'true' : undefined} aria-label={t('web.builder.overlays')} onClick={() => setOverlaysVisible((visible) => !visible)}>
        {overlaysVisible ? <Eye className="h-4 w-4" /> : <EyeOff className="h-4 w-4" />}
      </Button>
    </ShellTooltip>
  ) : null;

  const topBar = (
    <EditorTopBar
      back={{ to: backUrl, label: policy.contextType === 'page' && websiteName ? websiteName : t(policy.artifactLabelPlural), onBeforeNavigate: flushChanges }}
      document={{
        name: pageName || kind,
        status: artifactStatus ? <PageStatus status={artifactStatus} /> : undefined,
        menu: documentMenu,
      }}
      save={{ dirty: isDirty || artifactDirty, saving: saving || artifactSaving, autosave: true, onSave: handleManualSave }}
      history={{ onUndo: handleUndo, onRedo: handleRedo, canUndo: history.undo > 0, canRedo: history.redo > 0 }}
      onCommandPalette={() => setPaletteOpen(true)}
      onShortcuts={() => setShortcutsOpen(true)}
      primary={onPublish && capabilities.publish ? (
        <ShellTooltip label={t('common.publish')} description={t('web.builder.publish_latest_saved')}>
          <Button variant="accent" size="sm" onClick={() => void handlePublish()}>
            <Rocket className="h-3.5 w-3.5" />
            <span className="hidden lg:inline">{t('common.publish')}</span>
          </Button>
        </ShellTooltip>
      ) : undefined}
    />
  );

  const canvas = (
    // The same ground and page frame as every Studio; no bar above or below it.
    <StudioCanvas scroll={false}>
      <div className="relative h-full">
        {previewing && (
          <CanvasNotice
            icon={Eye}
            actions={(
              <>
                <CanvasNoticeButton icon={previewLoading ? Loader2 : RefreshCw} title={t('web.builder.preview_refresh')} onClick={() => void loadPreview()} />
                {onPreview && <CanvasNoticeButton icon={ExternalLink} title={t('web.builder.preview_open_tab')} onClick={() => void handlePreview()} />}
              </>
            )}
          >
            {t('web.builder.preview_mode_hint')}
          </CanvasNotice>
        )}
        {!previewing && overrideLayer && (
          <CanvasNotice tone="accent" icon={PenLine} actions={<CanvasNoticeButton onClick={overrideLayer.onExit}>{t('web.builder.back_default')}</CanvasNoticeButton>}>
            {t('web.builder.editing')} <strong className="font-semibold">{overrideLayer.label}</strong> · {t('web.shell.variant_hint')}
          </CanvasNotice>
        )}
        {!previewing && !panels.compact && (
          <CanvasTips
            storageKey="builder"
            title={t('web.shell.tips_title')}
            tips={[
              { shortcut: 'click', label: t('web.shell.tip_select') },
              { shortcut: 'dblclick', label: t('web.shell.tip_edit_text') },
              ...(canDesign ? [{ shortcut: 'a', label: t('web.shell.tip_add') }] : []),
              ...(canDesign ? [{ shortcut: '2', label: t('web.shell.tip_tabs') }] : []),
              { shortcut: 'mod+k', label: t('web.shell.tip_palette') },
            ]}
            onShowAll={() => setShortcutsOpen(true)}
          />
        )}
        {!previewing && (emptyDocument || bareRoot) && (
          <div className="pointer-events-none absolute inset-0 z-10 flex items-center justify-center">
            <BuilderEmptyState
              className="pointer-events-auto"
              title={t(bareRoot ? policy.bareRootTitle : policy.emptyTitle)}
              description={t(bareRoot ? policy.bareRootDescription : policy.emptyDescription)}
              action={canDesign ? (
                <div className="flex flex-wrap justify-center gap-2">
                  <Button size="sm" variant="accent" onClick={openLibrary}>
                    <Plus className="h-3.5 w-3.5" /> {t('web.shell.open_library')}
                  </Button>
                  {canAskAi && <Button size="sm" variant="outline" onClick={() => setAiOpen(true)}><Sparkles className="h-3.5 w-3.5" /> {t('web.builder.ai.open')}</Button>}
                </div>
              ) : undefined}
            />
          </div>
        )}
        <div
          ref={canvasViewportRef}
          className="h-full overflow-auto"
          onMouseDown={(event) => { if (!previewing && event.target === event.currentTarget) select(null); }}
        >
          {/* `margin: auto` centres the frame while keeping both edges
              reachable; `justify-content: center` would clip its left side
              as soon as the authored viewport is wider than the workspace.
              The iframe inside stays at the authored width and is scaled.
              The frame is one device viewport tall and the page scrolls
              inside it, so a section sized to the screen (100vh) is one
              screen tall here too. */}
          <div
            className={`relative ${STUDIO_FRAME_CLASS}`}
            style={{
              width: `${width * zoom}px`,
              minWidth: `${width * zoom}px`,
              height: `${frameHeight * zoom}px`,
              margin: '16px auto',
            }}
          >
            <iframe
              ref={iframeRef}
              title={t('web.builder.canvas')}
              srcDoc={runtimeSrcDoc}
              sandbox="allow-scripts"
              style={{
                width: `${width}px`,
                height: `${frameHeight}px`,
                transform: zoom === 1 ? undefined : `scale(${zoom})`,
                transformOrigin: 'top left',
                // The editing canvas stays alive under the preview, so
                // returning to it keeps its scroll and selection.
                visibility: previewing ? 'hidden' : undefined,
              }}
              className="block border-none bg-white"
            />
            {previewing && (
              previewHtml ? (
                <iframe
                  ref={previewFrameRef}
                  title={t('web.builder.preview_mode')}
                  srcDoc={previewHtml}
                  // The production page with its own runtimes: it needs its
                  // origin for a remembered theme or consent choice, and a
                  // link out of the website opens beside the Builder.
                  sandbox="allow-scripts allow-same-origin allow-popups allow-popups-to-escape-sandbox"
                  className="absolute left-0 top-0 block border-none bg-white"
                  style={{
                    width: `${width}px`,
                    height: `${frameHeight}px`,
                    transform: zoom === 1 ? undefined : `scale(${zoom})`,
                    transformOrigin: 'top left',
                  }}
                />
              ) : (
                <div className="absolute inset-0 flex items-center justify-center bg-white text-[var(--color-fg-muted)]">
                  <Loader2 className="h-5 w-5 animate-spin" aria-label={t('web.builder.preview_loading')} />
                </div>
              )
            )}
          </div>
        </div>
      </div>
    </StudioCanvas>
  );

  const inspectorTabs = inspectorTabsFor(canDesign).map((tab, index) => ({
    key: tab,
    label: t(TAB_LABELS[tab].label),
    description: t(TAB_LABELS[tab].description),
    shortcut: String(index + 1),
  }));
  const inspector = previewing ? null : (
    <EditorInspector
      open={panels.inspectorOpen}
      onOpenChange={panels.setInspectorOpen}
      title={selectedEntry ? selectedEntry.label : t('web.builder.artifact_settings', { artifact: kind })}
      peek={selectedEntry
        ? { title: selectedEntry.node.name || selectedEntry.label, subtitle: selectedEntry.ownership === 'master' ? t('web.builder.part_of', { owner: componentOfSelection?.name ?? t('web.builder.a_component') }) : undefined, icon: selectedEntry.kind === 'component' ? Blocks : Type }
        : { title: t('web.shell.document_settings', { kind }), icon: Settings2 }}
      header={inspectorHeader}
      tabs={selection ? inspectorTabs : undefined}
      tab={inspectorTab}
      onTab={setInspectorTab}
    >
      {inspectorBody}
    </EditorInspector>
  );

  return (
    <EditorFrame
      topBar={topBar}
      tools={previewing ? undefined : {
        items: toolItems,
        active: panels.active,
        onSelect: showPanel,
        open: panels.panelOpen,
        onOpenChange: (open) => { if (open) showPanel(panels.active ?? 'layers'); else panels.closePanel(); },
        actions: layersFilter,
      }}
      panel={panel}
      view={(
        <ViewControls
          device={viewport}
          onDevice={setViewport}
          zoom={{ value: zoom, onChange: (next) => zoomTo(next), fit: fitMode, onFit: () => zoomTo('fit') }}
        >
          {languageSwitch}
          {overlaysToggle}
          <ShortcodesToggle />
          {canAskAi && !previewing && <Button variant="ghost" size="sm" onClick={() => setAiOpen(true)}><Sparkles className="h-3.5 w-3.5" /><span className="max-xl:sr-only">{t('web.builder.ai.open')}</span></Button>}
        </ViewControls>
      )}
      preview={livePreview
        ? { active: previewing, onToggle: () => setPreviewing((current) => !current) }
        : onPreview ? { active: false, onToggle: () => void handlePreview() } : undefined}
      inspectorFold={previewing ? undefined : { open: panels.inspectorOpen, onOpenChange: panels.setInspectorOpen }}
      canvas={canvas}
      inspector={inspector}
      onCanvasTouch={panels.dismiss}
      overlay={(
        <>
          <CanvasContextMenu state={contextMenu} onClose={() => setContextMenu(null)} />
          <CommandPalette open={paletteOpen} onOpenChange={setPaletteOpen} commands={commands} placeholder={t('web.shell.command_placeholder_builder', { kind: t(policy.artifactLabelLower) })} />
          <ShortcutSheet open={shortcutsOpen} onOpenChange={setShortcutsOpen} groups={shortcutGroups} />
          {canAskAi && documentState && (
            <AiDialog
              open={aiOpen} onOpenChange={setAiOpen} document={documentState} title={pageName} canDesign={canDesign} instanceOf={instanceNode}
              selected={selectedChain.find((id) => documentState.root.children.some((child) => child.id === id)) ?? selectedNodeId}
              context={{ components: reusableComponents, elementCatalog, definitions: componentMap, theme: classTheme, wording: unresolvedWording, locale: activeLocale, defaultLocale }}
              onApply={(next, seo) => {
                if (!commitDocument(next)) return false;
                // Only what nobody has written yet.
                if (seo && artifact?.contextType === 'page' && !artifact.seoTitle && !artifact.seoDescription) changeArtifact({ ...artifact, seoTitle: seo.title, seoDescription: seo.description });
                return true;
              }}
            />
          )}
          {confirmDialog}
        </>
      )}
    />
  );
}

/** A page's publication state, beside its name in the top bar. */
function PageStatus({ status }: { status: 'draft' | 'published' }) {
  const { t } = useTranslation();
  return (
    <span className="inline-flex shrink-0 items-center gap-1">
      <span className={`h-1.5 w-1.5 rounded-full ${status === 'published' ? 'bg-[var(--color-success)]' : 'bg-[var(--color-fg-subtle)]'}`} aria-hidden="true" />
      {status === 'published' ? t('common.published') : t('common.draft')}
    </span>
  );
}

// ── Inspector header ────────────────────────────────────────

/** What the inspector header says about a selection, from its ownership. */
function inspectorHeaderFor({ selection, entry, tab, component, artifactLabel, elementCatalog, actions, primaryAction, onRename, displayName, path, onPathSelect, t, rt }: {
  selection: SelectionContext;
  entry: HierarchyNode;
  tab: InspectorTab;
  /** What to call the node when it has no name of its own. */
  displayName?: string;
  component: WebComponent | null;
  artifactLabel: string;
  elementCatalog: HtmlElementDefinition[];
  actions: React.ReactNode;
  primaryAction?: React.ReactNode;
  onRename?: (name: string) => void;
  path: InspectorPathStep[];
  onPathSelect: (id: string) => void;
  t: TranslateFn;
  rt: ReturnType<typeof useRichTranslation>;
}) {
  const node = selection.node;
  const element = node.type === 'element' ? elementCatalog.find((item) => item.tag === node.props.tag) : undefined;
  const ownerName = selection.owner?.node.name || selection.owner?.component?.name || t('web.builder.a_component');
  const subject: InspectorSubject = entry.kind === 'component' ? 'component' : entry.kind === 'slot' ? 'slot' : entry.kind === 'placeholder' ? 'placeholder' : 'element';
  const artifact = artifactLabel;
  // The HTML tag is Advanced's business; elsewhere an element is called
  // what the catalogue calls it — "Heading 1", not "<h1>".
  const technical = tab === 'advanced';
  const typeWord = entry.kind === 'component'
    ? t('web.builder.component_instance')
    : entry.kind === 'slot'
      ? (element && technical ? `${t('web.builder.slot')} · <${element.tag}>` : t('web.builder.slot'))
      : entry.kind === 'placeholder'
        ? t('web.builder.page_template')
        : element
          ? technical ? `${element.label} · <${element.tag}>` : element.label
          : node.type === 'element' ? t('web.builder.element') : node.type;
  const where = entry.ownership === 'master'
    ? ` · ${t('web.builder.part_of', { owner: ownerName })}`
    : entry.ownership === 'slot'
      ? ` · ${t('web.builder.in_owner', { owner: ownerName })}`
      : '';
  const defaultName = displayName ?? (entry.kind === 'component' ? (component?.name ?? t('common.component')) : entry.kind === 'placeholder' ? t('web.builder.page_content') : nodeLabel(node, element));
  let note: React.ReactNode = null;
  if (entry.unavailable) {
    note = t('web.builder.component_missing_replace_remove');
  } else if (entry.kind === 'slot') {
    const count = node.children.length;
    // In its own Studio the slot is the Component's element and what sits
    // inside is the fallback; on a page the slot is where page content goes.
    note = entry.ownership === 'document'
      ? count === 0
        ? t('web.builder.slot_filled_by_user_fallback')
        : t('web.builder.slot_fallback_items', { count })
      : count === 0
        ? t('web.builder.slot_empty_owner_content', { owner: ownerName })
        : t('web.builder.slot_items_belong_to', { count, artifact });
  } else if (entry.ownership === 'master') {
    note = entry.overridden
      ? rt('web.builder.differs_from_owner', { owner: ownerName, artifact }, { strong: 'text-[var(--color-fg)]' })
      : rt('web.builder.values_inherited_from_owner', { owner: ownerName, artifact }, { strong: 'text-[var(--color-fg)]' });
  } else if (entry.ownership === 'slot') {
    note = t('web.builder.placed_into_owner', { owner: ownerName, artifact });
  } else if (entry.origin === 'template') {
    note = t('web.builder.from_page_template_note');
  } else if (entry.origin === 'detached') {
    note = t('web.builder.detached_from_template_note');
  } else if (entry.kind === 'component' && tab !== 'content') {
    note = t('web.builder.changes_affect_instance_only');
  }
  return (
    <InspectorHeader
      subject={subject}
      eyebrow={`${typeWord}${where}`}
      name={node.name ?? ''}
      namePlaceholder={defaultName}
      onRename={onRename}
      note={note}
      actions={actions}
      primaryAction={primaryAction}
      tone={entry.ownership === 'master' ? 'accent' : 'default'}
      path={path}
      onPathSelect={onPathSelect}
    />
  );
}

// ── Remembered tab ──────────────────────────────────────────

/** The key once held the editing mode; `parseStoredTab` reads both. */
const TAB_STORAGE_KEY = 'ncanvas.web.builder.mode';

/** The tab a user last chose, so the Builder opens the way they left it. */
function readStoredTab(userId: string | number | null | undefined): InspectorTab | null {
  try {
    return parseStoredTab(window.localStorage.getItem(`${TAB_STORAGE_KEY}:${userId ?? 'anonymous'}`));
  } catch {
    return null;
  }
}

function storeTab(userId: string | number | null | undefined, tab: InspectorTab): void {
  try {
    window.localStorage.setItem(`${TAB_STORAGE_KEY}:${userId ?? 'anonymous'}`, tab);
  } catch {
    // A browser that refuses storage just forgets the choice.
  }
}

/** The admin's accent colour, read once per mount so the canvas can draw with it. */
function useAccentColor(): string {
  const [accent, setAccent] = useState('#2563eb');
  useEffect(() => {
    const value = getComputedStyle(document.documentElement).getPropertyValue('--color-accent').trim();
    if (value) setAccent(value);
  }, []);
  return accent;
}

/** Route an editing gesture into the active layer, or report that it cannot go there. */
function recordInLayer(
  op: DocumentOperation,
  layer: OverrideLayer,
  document: PageDocument,
): { node_id?: string } | 'unsupported' {
  const nodeId = 'node_id' in op ? op.node_id : null;
  const base = nodeId ? findNode(document.root, nodeId) : null;
  if (!base) return 'unsupported';
  const next = recordOverrideOperation(op, layer.overrides, base);
  if (next === null) return 'unsupported';
  layer.onChange(next);
  return {};
}

function validTopLevel(document: PageDocument, constraint?: true | string): boolean {
  if (!constraint) return true;
  return document.root.children.length === 1
    && (constraint === true || document.root.children[0].type === constraint);
}

function validArtifactDocument(document: PageDocument, context: BuilderContextType, constraint?: true | string): boolean {
  if (!validTopLevel(document, constraint)) return false;
  if (context === 'page_template') {
    // Mirrors ArtifactDocumentPolicy::assertTemplate: Components, and at most
    // one Content placeholder among them.
    return document.root.children.every((child) => child.type === 'component_instance' || child.type === TEMPLATE_CONTENT_TYPE)
      && document.root.children.filter((child) => child.type === TEMPLATE_CONTENT_TYPE).length <= 1;
  }
  if (context !== 'component') return document.root.children.every((child) => child.type === 'component_instance');
  if (document.root.children.length !== 1 || !['element', 'wordpress'].includes(document.root.children[0].type)) return false;
  // Mirrors ArtifactDocumentPolicy: elements build the body, nested Components
  // are leaves whose content comes from their master, props and slots.
  const componentBody = (node: DocumentNode): boolean => node.type === 'component_instance'
    ? node.children.length === 0
    : ['element', 'wordpress'].includes(node.type) && node.children.every(componentBody);
  return componentBody(document.root.children[0]);
}

function artifactStructureError(context: BuilderContextType): string {
  if (context === 'component') return 'web.builder.component_root_element_nested';
  if (context === 'page_template') return 'web.builder.page_template_holds_component';
  return 'web.builder.pages_page_templates_contain';
}

function artifactTitle(artifact: BuilderArtifact): string {
  return artifact.contextType === 'page' ? artifact.title : artifact.name;
}

// ── helpers ─────────────────────────────────────────────────

/**
 * Whether a parent may hold a child of this type.
 *
 * The registry decides by node type; the HTML catalog decides by tag. A
 * Component instance is a `component_instance` to the registry but renders as
 * its master's root element, so `renderedTag` lets a Component rooted in
 * `<li>` still be refused outside a list.
 */
function canContainChild(
  parent: DocumentNode,
  childType: string,
  components: Map<string, ComponentDefinition>,
  childProps?: Record<string, unknown>,
  renderedTag?: string,
): boolean {
  const child = components.get(childType);
  const parentDefinition = components.get(parent.type);
  const acceptsChild = parentDefinition?.allowed_children == null || parentDefinition.allowed_children.includes(childType);
  const acceptsParent = child?.allowed_parents == null || child.allowed_parents.includes(parent.type);
  // The HTML catalog lives on the `element` definition, so semantic nesting is
  // checked against it regardless of what kind of child is being placed.
  const catalog = components.get('element')?.element_catalog ?? [];
  const childTag = childType === 'element' ? String(childProps?.tag ?? 'div') : renderedTag ?? null;
  const requiredParents = childTag ? catalog.find((item) => item.tag === childTag)?.required_parent_tags : null;
  const parentTag = parent.type === 'element' ? String(parent.props.tag ?? 'div') : null;
  const acceptsSemanticParent = !requiredParents || (parentTag !== null && requiredParents.includes(parentTag));
  const parentElement = parentTag !== null ? catalog.find((item) => item.tag === parentTag) : undefined;
  const acceptsSemanticChild = !parentElement?.allowed_child_tags || (childTag !== null && parentElement.allowed_child_tags.includes(childTag));
  return !!parentDefinition && acceptsChild && acceptsParent && acceptsSemanticParent && acceptsSemanticChild && !parentElement?.void;
}

/** A new instance of a Component, as every insertion path creates it. */
function instanceNode(component: WebComponent): DocumentNode {
  return {
    id: crypto.randomUUID(), type: 'component_instance', name: component.name, children: [],
    props: { component_id: component.id, variant_id: 'default', public_props: {}, slots: {}, local_overrides: {} },
    classes: '', styles: {}, responsiveStyles: {}, visibility: { desktop: true, tablet: true, mobile: true }, bindings: {},
    metadata: { component_revision_at_creation: component.revision },
  };
}

/** A palette entry as a node, with the registry's defaults under the entry's own values. */
function paletteSubtree(entry: PaletteInsert, definition?: ComponentDefinition): DocumentNode {
  const node = createEmptyNode({
    id: crypto.randomUUID(),
    type: entry.type,
    props: { ...(definition?.default_props ?? {}), ...(entry.props ?? {}) },
    styles: { ...(definition?.default_styles ?? {}), ...(entry.styles ?? {}) },
  });
  return {
    ...node,
    children: (entry.children ?? []).map((child) => createEmptyNode({
      id: crypto.randomUUID(),
      type: 'element',
      props: { tag: child.tag, text: child.text, attributes: child.attributes },
    })),
  };
}

function pathToNode(root: DocumentNode, nodeId: string): DocumentNode[] | null {
  if (root.id === nodeId) return [root];
  for (const child of root.children) {
    const sub = pathToNode(child, nodeId);
    if (sub) return [root, ...sub];
  }
  return null;
}

function replaceNode(node: DocumentNode, nodeId: string, replacement: DocumentNode): DocumentNode {
  if (node.id === nodeId) return replacement;
  return { ...node, children: node.children.map((child) => replaceNode(child, nodeId, replacement)) };
}
