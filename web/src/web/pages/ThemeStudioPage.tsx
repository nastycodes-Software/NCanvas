import { useElementSize } from '../lib/useAvailableHeight';
import { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import { useParams } from 'react-router-dom';
import {
  Blend, Box, Braces, CircleDot, Eye, Frame, Gauge, Keyboard, Layers3, Monitor, RefreshCcw, Ruler, Save, Smartphone, Sparkles,
  Tablet, Type, WholeWord, type LucideIcon,
} from 'lucide-react';

import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { toast } from '@/components/ui/sonner';
import { useConfirm } from '@/components/useConfirm';
import { componentParts, renderForCanvas } from '../lib/tailwind/canvas';
import { themeToTailwind } from '../lib/tailwind/themeBridge';
import { resolveCssAssetUrls, resolveDocumentAssets, useAssetBase } from '../lib/assets';
import { InspectorField, InspectorHint, InspectorSection, closeInspectorSection, revealInspectorSection, useOpenInspectorSections } from '../components/builder/InspectorSection';
import { PaneHead, PaneTitle, Segments, type Segment } from '../components/layout/Chrome';
import { IMMERSIVE_VIEWPORT_WIDTHS, NativeSelect, SurfaceState } from '../components/layout/ImmersiveChrome';
import { historyChord, isTypingTarget, useEditHistory } from '../lib/useEditHistory';
import { StudioCanvas, StudioFrame } from '../components/layout/StudioCanvas';
import {
  CanvasTips, EditorFrame, EditorInspector, EditorTopBar, startsOnPhone, ShellTooltip, ViewControls,
  ZOOM_MAX, ZOOM_MIN, useEditorPanels, type ToolEntry, type ToolItem, type ShellZoom,
} from '../components/shell/EditorShell';
import { CommandPalette, ShortcutSheet, type EditorCommand, type ShortcutGroup } from '../components/shell/CommandPalette';
import type { Device } from '../lib/document/types';
import { FontLibraryPanel } from '../components/theme/FontLibraryPanel';
import { GlobalRulesEditor, ruleLabel } from '../components/theme/GlobalRulesEditor';
import { ThemeTokenEditor } from '../components/theme/ThemeTokenEditor';
import { TypographyEditor } from '../components/theme/TypographyEditor';
import { resolveDocumentBindingsWithScopes, type BindingContext } from '../lib/document/bindings';
import { resolveComponentInstances } from '../lib/document/componentResolver';
import { unresolvedComponentWording } from '../lib/i18n';
import { CANVAS_RUNTIME_JS } from '../lib/document/runtime';
import { type ComponentDefinition, type PageDocument } from '../lib/document/types';
import {
  ThemeModelError, assertThemeStudioModel, compileThemeCss, emptyThemeDefinition, flattenThemeTokens, themeDefinitionFromStorage,
  themeDefinitionFromStudio, themeDefinitionPayload, themeRuntimeTokens, tokenReference,
  type ThemeCssValue, type ThemeStudioModel, type ThemeTokenCategory, type ThemeTokenType,
} from '../lib/theme';
import { themeShowcase } from '../lib/themeShowcase';
import { webApi, type WebComponent, type WebFontFamily, type WebTheme } from '../lib/webApi';
import { useTranslation, type TranslateFn } from '@/i18n/I18nProvider';
import { errorMessage } from '@/i18n/errors';

type PreviewSource = { key: string; label: string; kind: 'showcase' | 'page' | 'template'; websiteId?: string; id?: string };
/** A page or template picked as the preview, as loaded: its Components are not resolved yet, and a page brings its binding context. */
type LoadedPreview = { document: PageDocument; bindings: BindingContext | null };
type StudioSection = 'colors' | 'typography' | 'spacing' | 'layout-sizing' | 'borders' | 'radii' | 'effects' | 'breakpoints' | 'custom' | 'rules' | 'fonts';

type Surfaces = { typography: 'styles' | 'tokens'; 'layout-sizing': 'layout' | 'sizing'; breakpoints: 'rules' | 'tokens' };

/**
 * The foundations, and what each one is for.
 *
 * Each is an entry of the rail — `rail` its short name under the icon,
 * `label` its full name — and the inspector edits the one chosen; `hint` is
 * the inspector's line under that name.
 */
const NAVIGATION: Array<{ id: StudioSection; label: string; rail: string; icon: LucideIcon; hint: string }> = [
  { id: 'colors', label: 'web.theme.studio.colors', rail: 'web.theme.studio.rail.colors', icon: Blend, hint: 'web.theme.studio.typed_reusable_values' },
  { id: 'typography', label: 'web.theme.studio.typography', rail: 'web.theme.studio.rail.typography', icon: Type, hint: 'web.theme.studio.named_text_styles_tokens' },
  { id: 'fonts', label: 'web.theme.studio.fonts', rail: 'web.theme.studio.rail.fonts', icon: WholeWord, hint: 'web.theme.studio.workspace_families_linked_theme' },
  { id: 'spacing', label: 'web.theme.studio.spacing', rail: 'web.theme.studio.rail.spacing', icon: Ruler, hint: 'web.theme.studio.typed_reusable_values' },
  { id: 'layout-sizing', label: 'web.theme.studio.layout_sizing', rail: 'web.theme.studio.rail.layout_sizing', icon: Frame, hint: 'web.theme.studio.typed_reusable_values' },
  { id: 'borders', label: 'web.theme.studio.borders', rail: 'web.theme.studio.rail.borders', icon: Box, hint: 'web.theme.studio.typed_reusable_values' },
  { id: 'radii', label: 'web.theme.studio.radii', rail: 'web.theme.studio.rail.radii', icon: CircleDot, hint: 'web.theme.studio.typed_reusable_values' },
  { id: 'effects', label: 'web.theme.studio.effects', rail: 'web.theme.studio.rail.effects', icon: Sparkles, hint: 'web.theme.studio.typed_reusable_values' },
  { id: 'breakpoints', label: 'web.theme.studio.breakpoints', rail: 'web.theme.studio.rail.breakpoints', icon: Gauge, hint: 'web.theme.studio.rule_canvas_widths' },
  { id: 'custom', label: 'web.theme.studio.custom_tokens', rail: 'web.theme.studio.rail.custom', icon: Braces, hint: 'web.theme.studio.typed_reusable_values' },
  { id: 'rules', label: 'web.theme.studio.global_rules', rail: 'web.theme.studio.rail.rules', icon: Layers3, hint: 'web.theme.studio.structured_selectors_typed_styles' },
];

export default function ThemeStudioPage() {
  const { t } = useTranslation();
  const { themeId = '' } = useParams<{ themeId: string }>();
  const [theme, setTheme] = useState<WebTheme | null>(null);
  const [definition, setDefinition] = useState<ThemeStudioModel>(emptyThemeDefinition);
  const [fontLibrary, setFontLibrary] = useState<WebFontFamily[]>([]);
  const [fontLoading, setFontLoading] = useState(true);
  const [fontError, setFontError] = useState<string | null>(null);
  const [loading, setLoading] = useState(true);
  const [loadError, setLoadError] = useState<string | null>(null);
  const [saving, setSaving] = useState(false);
  const [dirty, setDirty] = useState(false);
  const [section, setSection] = useState<StudioSection>('colors');
  // Which half of a foundation with two the inspector shows.
  const [surfaces, setSurfaces] = useState<Surfaces>({ typography: 'styles', 'layout-sizing': 'layout', breakpoints: 'rules' });
  const openSections = useOpenInspectorSections();
  // The rail chooses the foundation; the inspector edits it. There is no
  // panel beside the rail — the theme is shown, not listed.
  const panels = useEditorPanels<StudioSection>('colors');
  const [paletteOpen, setPaletteOpen] = useState(false);
  const [shortcutsOpen, setShortcutsOpen] = useState(false);
  const { confirm, dialog: confirmDialog } = useConfirm();
  const [catalog, setCatalog] = useState<ComponentDefinition[]>([]);
  const [reusableComponents, setReusableComponents] = useState<WebComponent[]>([]);
  const [sources, setSources] = useState<PreviewSource[]>([{ key: 'showcase', label: t('web.theme.studio.theme_showcase'), kind: 'showcase' }]);
  const [sourceKey, setSourceKey] = useState('showcase');
  const [loadedPreview, setLoadedPreview] = useState<LoadedPreview | null>(null);
  const [previewLoading, setPreviewLoading] = useState(false);
  const [device, setDevice] = useState<Device>(() => (startsOnPhone() ? 'mobile' : 'desktop'));
  // The preview opens fitted to the room beside the panels, like a Builder;
  // one manual zoom hands control to the author.
  const [zoom, setZoom] = useState(1);
  const [fitMode, setFitMode] = useState(true);
  const revision = useRef(0);
  const savingRef = useRef(false);
  const sourceRequest = useRef(0);
  // Undo and redo over the whole definition: restoring a snapshot is an edit
  // like any other, so it marks the theme dirty and bumps the revision.
  const history = useEditHistory<ThemeStudioModel>((restored) => { setDefinition(restored); revision.current += 1; setDirty(true); });
  const { record: recordHistory, reset: resetHistory } = history;

  const loadTheme = useCallback(async () => {
    setLoading(true); setFontLoading(true); setFontError(null); setLoadError(null);
    try {
      const [themeResult, fontsResult] = await Promise.all([
        webApi.getTheme(themeId),
        webApi.listFonts().catch((error) => { setFontError(errorMessage(error, t, { fallback: 'web.theme.studio.font_library_unavailable' })); return { fonts: [] }; }),
      ]);
      const next = themeDefinitionFromStorage(themeResult.theme, fontsResult.fonts);
      revision.current += 1; setTheme(themeResult.theme); setFontLibrary(fontsResult.fonts); setDefinition(next); setDirty(false); resetHistory();
    } catch (error) {
      const message = errorMessage(error, t, { fallback: 'web.theme.studio.failed_load_theme' });
      setLoadError(message); toast.error(message);
    }
    finally { setLoading(false); setFontLoading(false); }
  }, [resetHistory, themeId]);

  const refreshFonts = useCallback(async () => {
    setFontLoading(true); setFontError(null);
    try { const result = await webApi.listFonts(); setFontLibrary(result.fonts); return result.fonts; }
    catch (error) { const message = errorMessage(error, t, { fallback: 'web.theme.studio.font_library_unavailable' }); setFontError(message); throw error; }
    finally { setFontLoading(false); }
  }, []);

  useEffect(() => { void loadTheme(); }, [loadTheme]);
  const reload = async () => {
    if (!dirty || await confirm({ title: t('web.theme.studio.discard_unsaved_changes'), description: t('web.theme.studio.theme_reloaded_server_last'), confirmLabel: t('web.theme.studio.discard') })) void loadTheme();
  };
  useEffect(() => {
    void Promise.all([webApi.getDocumentCatalog(), webApi.listWebsites(), webApi.listTemplates(), webApi.listComponents().catch(() => ({ components: [] }))]).then(async ([catalogResult, websitesResult, templatesResult, reusableResult]) => {
      setCatalog(catalogResult.components ?? []);
      setReusableComponents(reusableResult.components ?? []);
      const pages = (await Promise.all((websitesResult.websites ?? []).map(async (website) => {
        try { return (await webApi.listPages(website.id)).pages.map((page) => ({ key: `page:${website.id}:${page.id}`, label: `${website.name} / ${page.title}`, kind: 'page' as const, websiteId: website.id, id: page.id })); }
        catch { return []; }
      }))).flat();
      const templates = (templatesResult.templates ?? []).map((template) => ({ key: `template:${template.id}`, label: t('web.theme.studio.template_name', { name: template.name }), kind: 'template' as const, id: template.id }));
      setSources([{ key: 'showcase', label: t('web.theme.studio.theme_showcase'), kind: 'showcase' }, ...pages, ...templates]);
    }).catch(() => toast.warning(t('web.theme.studio.page_template_sources_unavailable')));
  }, []);

  const definitionRef = useRef(definition);
  definitionRef.current = definition;
  const change = useCallback((updater: (current: ThemeStudioModel) => ThemeStudioModel, burstKey = 'theme') => {
    const current = definitionRef.current;
    const next = updater(current);
    if (next === current) return;
    // Every edit is remembered before it lands; typing into one value folds
    // into one step, the same way the Builder treats a typed field.
    recordHistory(current, burstKey);
    revision.current += 1;
    setDirty(true);
    setDefinition(next);
  }, [recordHistory]);
  const save = useCallback(async () => {
    if (!theme || savingRef.current) return false;
    const savedRevision = revision.current;
    const savedTokenNames = Object.keys(themeDefinitionFromStudio(definition).tokens);
    savingRef.current = true; setSaving(true);
    try {
      assertThemeStudioModel(definition);
      const result = await webApi.updateTheme(theme.id, themeDefinitionPayload(definition));
      setTheme(result.theme);
      setDefinition((current) => ({ ...current, persisted_tokens: [...new Set([...current.persisted_tokens, ...savedTokenNames])] }));
      if (revision.current === savedRevision) setDirty(false);
      toast.success(t('web.theme.studio.theme_saved')); return true;
    } catch (error) { toast.error(error instanceof ThemeModelError ? t(error.key, error.params) : errorMessage(error, t, { fallback: 'web.theme.studio.failed_save_theme' })); return false; }
    finally { savingRef.current = false; setSaving(false); }
  }, [definition, theme]);

  useEffect(() => {
    const unload = (event: BeforeUnloadEvent) => { if (dirty) { event.preventDefault(); event.returnValue = ''; } };
    const keys = (event: KeyboardEvent) => {
      if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 's') { event.preventDefault(); void save(); return; }
      if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') { event.preventDefault(); setPaletteOpen((open) => !open); return; }
      if (isTypingTarget(event.target)) return;
      if (event.key === '?' && !(event.target as HTMLElement).closest?.('[role="dialog"],[role="menu"]')) { event.preventDefault(); setShortcutsOpen(true); return; }
      const chord = historyChord(event);
      if (chord) { event.preventDefault(); if (chord === 'undo') history.undo(definitionRef.current); else history.redo(definitionRef.current); }
    };
    window.addEventListener('beforeunload', unload); window.addEventListener('keydown', keys);
    return () => { window.removeEventListener('beforeunload', unload); window.removeEventListener('keydown', keys); };
  }, [dirty, history, save]);

  const selectSource = useCallback(async (key: string) => {
    const request = ++sourceRequest.current;
    setSourceKey(key);
    const source = sources.find((item) => item.key === key);
    if (!source || source.kind === 'showcase') { setLoadedPreview(null); setPreviewLoading(false); return; }
    setPreviewLoading(true);
    try {
      const result = source.kind === 'page' ? await webApi.getDocument(source.websiteId!, source.id!) : await webApi.getTemplateDocument(source.id!);
      if (request !== sourceRequest.current) return;
      setLoadedPreview({ document: result.document, bindings: source.kind === 'page' && 'binding_context' in result ? result.binding_context as BindingContext : null });
      if ('components' in result && Array.isArray(result.components)) setCatalog(result.components);
    } catch (error) {
      if (request !== sourceRequest.current) return;
      toast.error(errorMessage(error, t, { fallback: 'web.theme.studio.not_load_preview_document' })); setSourceKey('showcase'); setLoadedPreview(null);
    } finally { if (request === sourceRequest.current) setPreviewLoading(false); }
  }, [sources]);

  // Components resolve under the theme being edited: which classes a variant
  // replaces depends on the tokens the theme defines (`bg-slab` is a colour
  // only where it defines `--color-slab`), exactly as on a page wearing it.
  const previewDocument = useMemo(() => {
    if (!loadedPreview) return themeShowcase(definition, t);
    const classTheme = themeToTailwind(themeDefinitionFromStudio(definition));
    const effective = resolveComponentInstances(loadedPreview.document, reusableComponents, unresolvedComponentWording(t), classTheme);
    return loadedPreview.bindings
      ? resolveDocumentBindingsWithScopes(effective.document, loadedPreview.bindings, effective.selectionOwners).document
      : effective.document;
  }, [definition, loadedPreview, reusableComponents, t]);

  // The palette: every foundation, every preview source, every device —
  // with the shortcut that does the same.
  const commands: EditorCommand[] = (() => {
    const group = { sections: t('web.theme.studio.foundations'), view: t('web.shell.group.view'), document: t('web.shell.group.document'), help: t('web.shell.group.help') };
    const list: EditorCommand[] = NAVIGATION.map((item) => ({ id: `section-${item.id}`, label: t(item.label), group: group.sections, icon: item.icon, hint: t(item.hint), run: () => { setSection(item.id); panels.setInspectorOpen(true); } }));
    const devices: Array<[Device, LucideIcon, string]> = [['desktop', Monitor, 'web.layout.desktop'], ['tablet', Tablet, 'web.layout.tablet'], ['mobile', Smartphone, 'web.layout.mobile']];
    for (const [candidate, icon, label] of devices) list.push({ id: `device-${candidate}`, label: t('web.shell.view_on', { device: t(label) }), group: group.view, icon, disabled: device === candidate, run: () => setDevice(candidate) });
    for (const source of sources) list.push({ id: `source-${source.key}`, label: t('web.theme.studio.preview_with', { name: source.label }), group: group.view, icon: Eye, searchOnly: source.kind !== 'showcase', disabled: source.key === sourceKey, run: () => void selectSource(source.key) });
    list.push({ id: 'save', label: t('common.save'), group: group.document, icon: Save, shortcut: 'mod+s', disabled: !dirty, run: () => void save() });
    list.push({ id: 'reload', label: t('web.layout.reload'), group: group.document, icon: RefreshCcw, run: () => void reload() });
    list.push({ id: 'shortcuts', label: t('web.shell.shortcuts'), group: group.help, icon: Keyboard, shortcut: '?', run: () => setShortcutsOpen(true) });
    return list;
  })();
  const shortcutGroups: ShortcutGroup[] = [{
    title: t('web.shell.group.general'),
    items: [
      { label: t('web.shell.command_palette'), shortcut: 'mod+k' },
      { label: t('web.shell.shortcuts'), shortcut: '?' },
      { label: t('common.save'), shortcut: 'mod+s' },
      { label: t('common.undo'), shortcut: 'mod+z' },
      { label: t('common.redo'), shortcut: ['mod+shift+z', 'mod+y'] },
    ],
  }];

  if (loading) return <SurfaceState loading />;
  if (!theme) return <SurfaceState title={t('web.theme.studio.theme_not_found')} message={loadError ?? t('web.theme.studio.theme_no_longer_available')} backUrl="/web/themes" backLabel={t('web.builder.back_to', { target: t('web.nav.themes') })} onRetry={() => void loadTheme()} />;

  const selectedNav = NAVIGATION.find((item) => item.id === section)!;
  const SectionIcon = selectedNav.icon;
  const tokenOptions = flattenThemeTokens(definition.tokens, undefined, definition.token_types);
  const fontChoices = [
    { value: 'system-ui, sans-serif', label: t('web.theme.studio.system_ui') }, { value: 'Georgia, Times New Roman, serif', label: t('web.theme.studio.editorial_serif') },
    ...fontLibrary.map((font) => ({ value: `${font.family}, ${font.fallback_stack}`, label: t('web.theme.studio.family_workspace', { family: font.family }) })),
  ];
  const tokenEditor = (category: ThemeTokenCategory) => <ThemeTokenEditor category={category} model={definition} fontChoices={fontChoices} onChange={(values, tokenTypes, rename) => change((current) => replaceTokenCategory(t, current, category, values, tokenTypes, rename))} />;
  const zoomControl: ShellZoom = { value: zoom, onChange: (next) => { setFitMode(false); setZoom(next); }, fit: fitMode, onFit: () => setFitMode(true) };
  // What a foundation holds, listed under it: a click opens that very section
  // in the inspector and brings it into view, a second one closes it.
  const entry = (id: StudioSection, key: string, name: string, more: Partial<ToolEntry> = {}, surface: Partial<Surfaces> = {}): ToolEntry => ({
    key, label: name, ...more,
    open: section === id && panels.inspectorOpen && openSections.has(key),
    onSelect: () => {
      if (panels.inspectorOpen && openSections.has(key)) { closeInspectorSection(key); return; }
      setSurfaces((current) => ({ ...current, ...surface }));
      revealInspectorSection(key);
      panels.handOff(true);
      panels.setInspectorOpen(true);
    },
  });
  const tokenEntries = (id: StudioSection, category: ThemeTokenCategory, group?: string, surface?: Partial<Surfaces>) => Object.keys(definition.tokens[category]).map((name) => entry(id, `theme-token-${category}-${name}`, category === 'colors' ? name.replace(/^color\./, '') : name, {
    group,
    leading: category === 'colors'
      ? <span className="size-3.5 shrink-0 rounded-[3px] border border-[var(--color-border)]" style={{ background: String(tokenOptions.find((token) => token.path === name)?.value ?? '') }} aria-hidden="true" />
      : undefined,
  }, surface));
  const entriesOf = (id: StudioSection): ToolEntry[] => {
    switch (id) {
      case 'typography': return [
        ...definition.text_styles.map((style) => entry(id, `theme-text-style-${style.id}`, style.name || style.id, { group: t('web.theme.studio.text_styles') }, { typography: 'styles' })),
        ...tokenEntries(id, 'typography', t('web.theme.studio.tokens'), { typography: 'tokens' }),
      ];
      case 'fonts': return [
        entry(id, 'theme-linked-fonts', t('web.theme.studio.linked_fonts')),
        entry(id, 'theme-font-library', t('web.theme.studio.font_library')),
      ];
      case 'layout-sizing': return [
        ...tokenEntries(id, 'layout', t('web.theme.studio.layout'), { 'layout-sizing': 'layout' }),
        ...tokenEntries(id, 'sizing', t('web.theme.studio.sizing'), { 'layout-sizing': 'sizing' }),
      ];
      case 'breakpoints': return [
        entry(id, 'theme-breakpoint-widths', t('web.theme.studio.configured_widths'), {}, { breakpoints: 'rules' }),
        ...tokenEntries(id, 'breakpoints', t('web.theme.studio.tokens'), { breakpoints: 'tokens' }),
      ];
      case 'rules': return definition.rules.map((rule) => entry(id, `theme-rule-${rule.id}`, ruleLabel(rule)));
      default: return tokenEntries(id, id);
    }
  };
  const sections: Array<ToolItem<StudioSection>> = NAVIGATION.map((item, index) => ({
    key: item.id, label: t(item.label), icon: item.icon, description: t(item.hint), separated: index === 3 || index === 9, entries: entriesOf(item.id),
  }));
  const counts = `${t('web.theme.studio.tokens_count', { count: Object.keys(definition.token_types).length })} · ${t('web.theme.studio.text_styles_count', { count: definition.text_styles.length })} · ${t('web.theme.studio.rules_count', { count: definition.rules.length })}`;

  return <EditorFrame
    onCanvasTouch={panels.dismiss}
    topBar={(
      <EditorTopBar
        back={{
          to: '/web/themes',
          label: t('web.nav.themes'),
          onBeforeNavigate: () => !dirty || confirm({ title: t('web.theme.studio.discard_unsaved_changes'), description: t('web.theme.studio.changes_theme_since_last'), confirmLabel: t('web.theme.studio.discard') }),
        }}
        document={{
          name: theme.name,
          menu: [{ key: 'reload', label: t('web.layout.reload'), icon: RefreshCcw, onSelect: () => { void reload(); } }],
        }}
        save={{ dirty, saving, onSave: () => void save() }}
        history={{ onUndo: () => history.undo(definitionRef.current), onRedo: () => history.redo(definitionRef.current), canUndo: history.canUndo, canRedo: history.canRedo }}
        onCommandPalette={() => setPaletteOpen(true)}
        onShortcuts={() => setShortcutsOpen(true)}
        primary={(
          <Button variant={dirty ? 'accent' : 'outline'} size="sm" onClick={() => void save()} loading={saving} disabled={!dirty}>
            {!saving && <Save className="h-3.5 w-3.5" />}
            <span className="hidden lg:inline">{saving ? t('common.saving') : t('common.save')}</span>
          </Button>
        )}
      />
    )}
    tools={{
      list: t('web.theme.studio.foundations'),
      items: sections,
      active: section,
      onSelect: (key) => { setSection(key); panels.handOff(true); panels.setInspectorOpen(true); },
      open: panels.panelOpen,
      onOpenChange: (open) => { if (open) panels.show(section); else panels.closePanel(); },
    }}
    view={(
      <ViewControls device={device} onDevice={setDevice} zoom={zoomControl}>
        <ShellTooltip label={t('web.theme.studio.preview_source')} description={t('web.theme.studio.preview_shows_theme_nothing')}>
          <span className="inline-flex">
            <NativeSelect aria-label={t('web.theme.studio.preview_source')} className="!h-8 w-44 shrink-0 xl:w-56" value={sourceKey} onChange={(event) => void selectSource(event.target.value)}>
              {sources.map((source) => <option key={source.key} value={source.key}>{source.label}</option>)}
            </NativeSelect>
          </span>
        </ShellTooltip>
      </ViewControls>
    )}
    inspectorFold={{ open: panels.inspectorOpen, onOpenChange: panels.setInspectorOpen }}
    canvas={(
      // The theme applied to a real document, at a real width.
      <StudioCanvas
        scroll={false}
        overlay={panels.compact ? undefined : (
          <CanvasTips
            storageKey="theme"
            title={t('web.shell.tips_title')}
            tips={[
              { shortcut: 'click', label: t('web.theme.studio.tip_rail') },
              { shortcut: 'mod+s', label: t('web.theme.studio.tip_save') },
              { shortcut: 'mod+k', label: t('web.shell.tip_palette') },
            ]}
            onShowAll={() => setShortcutsOpen(true)}
          />
        )}
      >
        {previewLoading
          // `SurfaceState` centres itself in the room it is given, and the
          // canvas body is not a flex container — so give it the room.
          ? <div className="flex h-full"><SurfaceState loading /></div>
          : <ThemePreview definition={definition} document={previewDocument} catalog={catalog} library={fontLibrary} device={device} zoom={{ value: zoom, fit: fitMode, onChange: setZoom }} />}
      </StudioCanvas>
    )}
    inspector={(
      <EditorInspector
        open={panels.inspectorOpen}
        onOpenChange={panels.setInspectorOpen}
        title={t(selectedNav.label)}
        peek={{ title: t(selectedNav.label), icon: SectionIcon }}
        header={(
          <>
            <PaneHead><PaneTitle>{t(selectedNav.label)}</PaneTitle></PaneHead>
            <div className="border-b border-[var(--color-border)] px-4 py-3 text-xs leading-relaxed text-[var(--color-fg-muted)]">
              <p>{t(selectedNav.hint)}</p>
              <p className="mt-1 text-[var(--color-fg-subtle)]">{counts}</p>
            </div>
          </>
        )}
      >
        {section === 'colors' && tokenEditor('colors')}
        {section === 'typography' && <TypographySurface surface={surfaces.typography} onSurface={(typography) => setSurfaces((current) => ({ ...current, typography }))} model={definition} library={fontLibrary} fontChoices={fontChoices} onChange={change} />}
        {section === 'spacing' && tokenEditor('spacing')}
        {section === 'layout-sizing' && <SplitTokenEditor category={surfaces['layout-sizing']} onCategory={(category) => setSurfaces((current) => ({ ...current, 'layout-sizing': category }))} model={definition} fontChoices={fontChoices} onChange={change} />}
        {section === 'borders' && tokenEditor('borders')}
        {section === 'radii' && tokenEditor('radii')}
        {section === 'effects' && tokenEditor('effects')}
        {section === 'breakpoints' && <BreakpointEditor surface={surfaces.breakpoints} onSurface={(breakpoints) => setSurfaces((current) => ({ ...current, breakpoints }))} model={definition} fontChoices={fontChoices} onChange={change} />}
        {section === 'custom' && tokenEditor('custom')}
        {section === 'rules' && <GlobalRulesEditor rules={definition.rules} components={reusableComponents.map((component) => component.identifier)} breakpoints={Object.keys(definition.breakpoints)} tokens={tokenOptions} onChange={(rules) => change((current) => ({ ...current, rules }))} />}
        {section === 'fonts' && <FontLibraryPanel library={fontLibrary} loading={fontLoading} error={fontError} fonts={definition.fonts} onFonts={(fonts) => change((current) => ({ ...current, fonts }))} onRefresh={refreshFonts} />}
      </EditorInspector>
    )}
    overlay={(
      <>
        <CommandPalette open={paletteOpen} onOpenChange={setPaletteOpen} commands={commands} />
        <ShortcutSheet open={shortcutsOpen} onOpenChange={setShortcutsOpen} groups={shortcutGroups} />
        {confirmDialog}
      </>
    )}
  />;
}

function SplitTokenEditor({ category, onCategory: setCategory, model, fontChoices, onChange }: { category: Surfaces['layout-sizing']; onCategory: (category: Surfaces['layout-sizing']) => void; model: ThemeStudioModel; fontChoices: Array<{ value: string; label: string }>; onChange: (updater: (current: ThemeStudioModel) => ThemeStudioModel) => void }) {
  const { t } = useTranslation();
  const tabs: Array<Segment<'layout' | 'sizing'>> = [{ key: 'layout', label: t('web.theme.studio.layout') }, { key: 'sizing', label: t('web.theme.studio.sizing') }];
  return <div className="flex min-h-0 flex-1 flex-col"><div className="shrink-0 border-b border-[var(--color-border)] px-4 py-2"><Segments tabs items={tabs} value={category} onChange={setCategory} label={t('web.theme.studio.token_group')} /></div><ThemeTokenEditor category={category} model={model} fontChoices={fontChoices} onChange={(values, tokenTypes, rename) => onChange((current) => replaceTokenCategory(t, current, category, values, tokenTypes, rename))} /></div>;
}

function TypographySurface({ surface, onSurface: setSurface, model, library, fontChoices, onChange }: { surface: Surfaces['typography']; onSurface: (surface: Surfaces['typography']) => void; model: ThemeStudioModel; library: WebFontFamily[]; fontChoices: Array<{ value: string; label: string }>; onChange: (updater: (current: ThemeStudioModel) => ThemeStudioModel) => void }) {
  const { t } = useTranslation();
  const tabs: Array<Segment<'styles' | 'tokens'>> = [{ key: 'styles', label: t('web.theme.studio.text_styles') }, { key: 'tokens', label: t('web.theme.studio.tokens') }];
  return <div className="flex min-h-0 flex-1 flex-col"><div className="shrink-0 border-b border-[var(--color-border)] px-4 py-2"><Segments tabs items={tabs} value={surface} onChange={setSurface} label={t('web.theme.studio.typography_surface')} /></div>{surface === 'styles' ? <TypographyEditor model={model} library={library} onFonts={(fonts) => onChange((current) => ({ ...current, fonts }))} onStyles={(text_styles) => onChange((current) => ({ ...current, text_styles }))} /> : <ThemeTokenEditor category="typography" model={model} fontChoices={fontChoices} onChange={(values, tokenTypes, rename) => onChange((current) => replaceTokenCategory(t, current, 'typography', values, tokenTypes, rename))} />}</div>;
}

function BreakpointEditor({ surface, onSurface: setSurface, model, fontChoices, onChange }: { surface: Surfaces['breakpoints']; onSurface: (surface: Surfaces['breakpoints']) => void; model: ThemeStudioModel; fontChoices: Array<{ value: string; label: string }>; onChange: (updater: (current: ThemeStudioModel) => ThemeStudioModel) => void }) {
  const { t } = useTranslation();
  const tabs: Array<Segment<'rules' | 'tokens'>> = [{ key: 'rules', label: t('web.theme.studio.rule_breakpoints') }, { key: 'tokens', label: t('web.theme.studio.tokens') }];
  return <div className="flex min-h-0 flex-1 flex-col"><div className="shrink-0 border-b border-[var(--color-border)] px-4 py-2"><Segments tabs items={tabs} value={surface} onChange={setSurface} label={t('web.theme.studio.breakpoint_surface')} /></div>{surface === 'tokens' ? <ThemeTokenEditor category="breakpoints" model={model} fontChoices={fontChoices} onChange={(values, tokenTypes, rename) => onChange((current) => replaceTokenCategory(t, current, 'breakpoints', values, tokenTypes, rename))} /> : <div className="min-h-0 flex-1 overflow-y-auto"><InspectorSection title={t('web.theme.studio.configured_widths')} defaultOpen persistKey="theme-breakpoint-widths"><InspectorHint className="pb-1 pt-1">{t('web.theme.studio.global_rule_media_queries')}</InspectorHint>{Object.entries(model.breakpoints).map(([name, width]) => <InspectorField key={name} label={name}><div className="flex items-center gap-1"><Input type="number" min={240} max={10000} className="h-7 text-xs" value={width} onChange={(event) => onChange((current) => ({ ...current, breakpoints: { ...current.breakpoints, [name]: Number(event.target.value) } }))} /><span className="text-2xs text-[var(--color-fg-muted)]">px</span></div></InspectorField>)}</InspectorSection></div>}</div>;
}

function ThemePreview({ definition, document, catalog, library, device, zoom }: { definition: ThemeStudioModel; document: PageDocument; catalog: ComponentDefinition[]; library: WebFontFamily[]; device: Device; zoom: Pick<ShellZoom, 'value' | 'fit' | 'onChange'> }) {
  const { t } = useTranslation();
  const width = IMMERSIVE_VIEWPORT_WIDTHS[device];
  const iframe = useRef<HTMLIFrameElement>(null);
  const ready = useRef(false);
  const [readyVersion, setReadyVersion] = useState(0);
  // The frame is opaque-origin and may not share this app's origin with the
  // installation, so fonts and pictures resolve against the reported base.
  const assetBase = useAssetBase();
  const css = useMemo(() => resolveCssAssetUrls(compileThemeCss(definition, library), assetBase), [definition, library, assetBase]);
  const canonical = useMemo(() => themeDefinitionFromStudio(definition), [definition]);
  const payload = useRef({ definition, document, catalog, css, canonical, assetBase });
  payload.current = { definition, document, catalog, css, canonical, assetBase };
  // Base layer, theme, utilities — the published page's cascade, as in the
  // Page Builder canvas: the theme's body font beats the preflight's, and an
  // authored utility still beats a theme rule.
  const srcDoc = useMemo(() => `<!doctype html><html><head><meta name="viewport" content="width=device-width"><style id="doc-base"></style><style id="theme-css"></style><style id="doc-css"></style></head><body><div id="root"></div><script>${CANVAS_RUNTIME_JS}</script></body></html>`, []);
  const sendCurrent = useCallback(() => {
    if (!ready.current) return;
    const current = payload.current;
    const target = iframe.current?.contentWindow;
    target?.postMessage({ __ncCmd: true, type: 'nc:setThemeCss', css: current.css }, '*');
    target?.postMessage({ __ncCmd: true, type: 'nc:setBreakpoints', breakpoints: current.definition.breakpoints }, '*');
    target?.postMessage({ __ncCmd: true, type: 'nc:setEditable', enabled: false }, '*');
    // The preview compiles through the same pipeline as the Builder and the
    // published page, so a token edit is visible in its real form immediately.
    const canvas = renderForCanvas(resolveDocumentAssets(current.document, current.assetBase), current.canonical);
    target?.postMessage({ __ncCmd: true, type: 'nc:setDocument', document: canvas.document, baseCss: resolveCssAssetUrls(canvas.baseCss, current.assetBase), css: resolveCssAssetUrls(canvas.utilityCss, current.assetBase), componentParts: componentParts(), themeTokens: themeRuntimeTokens(current.canonical), elementCatalog: current.catalog.find((item) => item.type === 'element')?.element_catalog ?? [], editable: false, breakpoints: current.definition.breakpoints }, '*');
  }, []);
  useEffect(() => {
    const listener = (event: MessageEvent) => { if (event.source === iframe.current?.contentWindow && event.data?.__nc && event.data.type === 'nc:ready') { ready.current = true; setReadyVersion((value) => value + 1); } };
    window.addEventListener('message', listener); return () => window.removeEventListener('message', listener);
  }, []);
  useEffect(() => { sendCurrent(); }, [catalog, canonical, css, definition.breakpoints, document, readyVersion, sendCurrent]);
  // The preview is a real 1280px (or 768px, or 390px) page. When the room
  // beside the editors is narrower than that, the page is scaled down rather
  // than clipped — the same rule the Builder canvas follows.
  //
  // Its height is whatever the canvas leaves, measured: the surface no longer
  // knows how tall the header and the toolbar above it are, so it can no
  // longer be wrong about them the way `calc(100dvh - 8rem)` was.
  //
  // "Fit" is the default: the scale follows the room. A manual zoom is the
  // author's until they fit again; a zoomed-in page scrolls, like a Builder.
  const [stage, setStage] = useState<HTMLDivElement | null>(null);
  const { width: stageWidth, height: stageHeight } = useElementSize(stage);
  const fitted = stageWidth > 0 ? Math.max(ZOOM_MIN, Math.min(1, (stageWidth - 32) / width)) : 1;
  const { onChange: setZoom, fit } = zoom;
  useEffect(() => { if (fit) setZoom(fitted); }, [fit, fitted, setZoom]);
  const scale = Math.min(ZOOM_MAX, Math.max(ZOOM_MIN, fit ? fitted : zoom.value));
  const height = Math.max(320, Math.round(stageHeight) - 32);
  return <div ref={setStage} className="h-full overflow-auto p-4">
    <StudioFrame width={Math.round(width * scale)} style={{ height, minWidth: Math.round(width * scale) }}>
      <iframe
        ref={iframe}
        title={t('web.theme.studio.live_theme_preview')}
        sandbox="allow-scripts"
        srcDoc={srcDoc}
        className="block border-0 bg-white"
        style={{ width, height: Math.round(height / scale), transform: scale !== 1 ? `scale(${scale})` : undefined, transformOrigin: 'top left' }}
      />
    </StudioFrame>
  </div>;
}

function replaceTokenCategory(t: TranslateFn, current: ThemeStudioModel, category: ThemeTokenCategory, values: Record<string, ThemeCssValue>, requestedTypes: Record<string, ThemeTokenType>, rename?: { from: string; to: string }): ThemeStudioModel {
  const removed = Object.keys(current.tokens[category]).filter((name) => !(name in values));
  const persisted = removed.find((name) => current.persisted_tokens.includes(name));
  if (persisted) { toast.error(t('web.theme.error.persisted_token_locked', { name: persisted })); return current; }
  const references = referencedTokens(current);
  const blocked = removed.find((name) => references.has(name));
  if (blocked) { toast.error(t('web.theme.error.token_referenced', { name: blocked })); return current; }
  const changedType = Object.keys(values).find((name) => current.token_types[name] && current.token_types[name] !== requestedTypes[name] && references.has(name));
  if (changedType) { toast.error(t('web.theme.error.token_type_referenced', { name: changedType })); return current; }
  const tokenTypes = { ...current.token_types };
  for (const name of Object.keys(current.tokens[category])) if (!(name in values)) delete tokenTypes[name];
  for (const name of Object.keys(values)) tokenTypes[name] = requestedTypes[name];
  if (rename && tokenTypes[rename.to] === undefined) tokenTypes[rename.to] = current.token_types[rename.from];
  return { ...current, tokens: { ...current.tokens, [category]: values }, token_types: tokenTypes };
}

function referencedTokens(model: ThemeStudioModel): Set<string> {
  const references = new Set<string>();
  const variables = new Map(Object.keys(model.token_types).map((name) => [tokenReference(name), name]));
  const visit = (value: unknown): void => {
    if (typeof value === 'string' && variables.has(value)) references.add(variables.get(value)!);
    if (!value || typeof value !== 'object') return;
    if (!Array.isArray(value) && 'token' in value && typeof value.token === 'string') references.add(value.token);
    for (const item of Object.values(value)) visit(item);
  };
  visit(model.tokens); visit(model.text_styles); visit(model.rules);
  return references;
}
