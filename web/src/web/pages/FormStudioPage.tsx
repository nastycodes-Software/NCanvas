import { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import { useLocation, useNavigate, useParams } from 'react-router-dom';
import { listBackUrl } from '../lib/listBackUrl';
import {
  AlertTriangle, GitBranch, Inbox, Keyboard, Layers, Mail, Monitor, Plus, RefreshCcw, Rocket, Save, Settings2,
  ShieldCheck, Smartphone, Tablet, type LucideIcon,
} from 'lucide-react';

import { Button } from '@/components/ui/button';
import { toast } from '@/components/ui/sonner';
import { useConfirm } from '@/components/useConfirm';

import { BuilderEmptyState } from '../components/builder/BuilderChrome';
import { CanvasContextMenu, type ContextMenuState } from '../components/builder/CanvasContextMenu';
import { InspectorHeader, NodeActionButtons, type NodeAction } from '../components/builder/InspectorHeader';
import { PaneHead, PaneTitle, Segments } from '../components/layout/Chrome';
import { NativeSelect, SurfaceState } from '../components/layout/ImmersiveChrome';
import { StudioCanvas, StudioFrame } from '../components/layout/StudioCanvas';
import {
  CanvasTips, EditorFrame, EditorInspector, EditorPanel, startsOnPhone, EditorTopBar, ShellTooltip, ViewControls,
  useEditorPanels, type DocumentMenuEntry, type ToolItem,
} from '../components/shell/EditorShell';
import { CommandPalette, ShortcutSheet, type EditorCommand, type ShortcutGroup } from '../components/shell/CommandPalette';
import type { Device } from '../lib/document/types';
import { historyChord, isTypingTarget, useEditHistory } from '../lib/useEditHistory';
import { EmailMessageEditor, EmailSettings } from '../components/forms/EmailActionEditor';
import { EmailActionsList } from '../components/forms/EmailActionsList';
import { EmailPreview, EmailTestBar } from '../components/forms/EmailPreviewPane';
import { SpamLayersPanel, SpamProtectionPanel } from '../components/forms/SpamProtectionPanel';
import { FIELD_DRAG_TYPE, FieldPalette } from '../components/forms/FieldPalette';
import { FieldInspector } from '../components/forms/FieldInspector';
import { FormPreview } from '../components/forms/FormPreview';
import { FORM_CANVAS_CLASS, FormCanvasStyles } from '../components/forms/FormCanvasStyles';
import { FormSettingsPanel } from '../components/forms/FormSettingsPanel';
import { LogicPanel } from '../components/forms/LogicPanel';
import { StepInspector } from '../components/forms/StepInspector';
import { StructurePanel } from '../components/forms/StructurePanel';
import { ThemedFormPreview } from '../components/forms/ThemedFormPreview';
import {
  addField, addStep, createAction, createField, createStep, deriveFieldKey, errorsOf, findField, findStep,
  moveField, moveStep, newId, removeField, removeStep, replaceField, replaceStep, stepOfField,
  validateActions, validateSchema,
} from '../lib/forms/schema';
import type {
  FieldTypeName, FormActionModel, FormCatalog, FormFieldModel, FormSchemaModel, FormSettingsModel,
  FormStepModel, FormUsage, MailTokenCatalog, WebForm,
} from '../lib/forms/types';
import { webApi, type WebTheme } from '../lib/webApi';
import { formListUrl } from '../lib/forms/library';
import { useTranslation } from '@/i18n/I18nProvider';
import { errorMessage } from '@/i18n/errors';

/**
 * The rail: the three tools of the form itself (fields to add, its layers,
 * its logic) and the two things a form does besides (its e-mails, its spam
 * protection), which bring their own canvas.
 */
type FormRail = 'fields' | 'structure' | 'logic' | 'email' | 'spam';
type Selection = { kind: 'form' } | { kind: 'field'; id: string } | { kind: 'step'; id: string };
type PreviewMode = 'interactive' | 'themed';

/**
 * The three things a form is, kept apart.
 *
 * Fields, e-mail and spam protection are edited by different people at
 * different times and share nothing but the form they belong to. Stacking them
 * into one inspector would make the common case — laying out fields — scroll
 * past two sections nobody is looking at.
 */
type StudioMode = 'builder' | 'email' | 'spam';

/**
 * A form is narrower than a page, so its desktop and tablet steps are the
 * widths a form is authored at rather than the widths a page is. Mobile is the
 * shared 390px: that step is a phone, not an editorial choice.
 */
const DEVICE_WIDTHS: Record<Device, number> = { desktop: 720, tablet: 640, mobile: 390 };

/** Everything an edit can change, and therefore everything undo restores. */
interface FormSnapshot {
  schema: FormSchemaModel;
  settings: FormSettingsModel | null;
  actions: FormActionModel[];
  identity: { name: string; description: string | null } | null;
}

/**
 * Form Studio — the immersive authoring workspace for a managed form.
 *
 * It follows the Builder and Theme Studio grammar: no admin chrome, a left panel
 * for adding and arranging, a live canvas in the middle with the one canvas
 * toolbar, and a right panel that shows form settings until something is
 * selected and a contextual inspector — opened by the same header every
 * inspector has — once something is. The semantics differ from the Document
 * Builder: a form is fields, steps and rules rather than a node tree, so it uses
 * the shared primitives without being forced through the document model.
 */
export default function FormStudioPage() {
  const { t, locale } = useTranslation();
  const { formId = '' } = useParams<{ formId: string }>();

  const [form, setForm] = useState<WebForm | null>(null);
  const [catalog, setCatalog] = useState<FormCatalog | null>(null);
  // The server says the catalogue in the request's language; a language
  // switch fetches it again without touching the form being edited.
  const catalogLocale = useRef(locale);
  useEffect(() => {
    if (catalogLocale.current === locale) return;
    catalogLocale.current = locale;
    webApi.getFormCatalog().then(setCatalog).catch(() => undefined);
  }, [locale]);
  const [themes, setThemes] = useState<WebTheme[]>([]);
  const [schema, setSchema] = useState<FormSchemaModel>({ version: 1, steps: [] });
  const [settings, setSettings] = useState<FormSettingsModel | null>(null);
  const [actions, setActions] = useState<FormActionModel[]>([]);
  const [usages, setUsages] = useState<FormUsage[]>([]);

  const [loading, setLoading] = useState(true);
  const [loadError, setLoadError] = useState<string | null>(null);
  const [saving, setSaving] = useState(false);
  const [publishing, setPublishing] = useState(false);
  const [dirty, setDirty] = useState(false);
  const [selection, setSelection] = useState<Selection>({ kind: 'form' });
  const [contextMenu, setContextMenu] = useState<ContextMenuState | null>(null);
  const [selectedEmailId, setSelectedEmailId] = useState<string | null>(null);
  const [emailView, setEmailView] = useState<'preview' | 'edit'>('preview');
  const [tokens, setTokens] = useState<MailTokenCatalog>({ tokens: [], address_fields: [] });
  // The rail decides what is being worked on: the form's fields (with the
  // library, the layers or the logic beside the canvas), its e-mails, or its
  // spam protection — each with the canvas that belongs to it.
  const panels = useEditorPanels<FormRail>('fields');
  const showRail = panels.show;
  const mode: StudioMode = panels.active === 'email' ? 'email' : panels.active === 'spam' ? 'spam' : 'builder';
  const [paletteOpen, setPaletteOpen] = useState(false);
  const [shortcutsOpen, setShortcutsOpen] = useState(false);
  const navigate = useNavigate();
  // Opened from a forms list (the library or a website's): back returns to it.
  const backUrl = listBackUrl(useLocation().state, formListUrl());
  const { confirm, dialog: confirmDialog } = useConfirm();
  const [previewMode, setPreviewMode] = useState<PreviewMode>('interactive');
  const [device, setDevice] = useState<Device>(() => (startsOnPhone() ? 'mobile' : 'desktop'));
  const [previewThemeId, setPreviewThemeId] = useState<string | null>(null);
  const [activeStepId, setActiveStepId] = useState<string>('');

  const savingRef = useRef(false);
  const dirtyRef = useRef(false);
  const savedIdentity = useRef<{ name: string; description: string | null }>({ name: '', description: null });
  dirtyRef.current = dirty;

  // ── History ─────────────────────────────────────────────────
  // Every edit goes through `mutate`, which remembers what it replaces. Undo
  // and redo restore whole snapshots — the model is small enough for that to
  // be the simplest thing that is always right.
  const snapshot = useCallback((): FormSnapshot => ({
    schema, settings, actions, identity: form ? { name: form.name, description: form.description } : null,
  }), [actions, form, schema, settings]);
  const history = useEditHistory<FormSnapshot>((restored) => {
    setSchema(restored.schema);
    setSettings(restored.settings);
    setActions(restored.actions);
    if (restored.identity) setForm((current) => (current ? { ...current, ...restored.identity } : current));
    setDirty(true);
  });
  const { record: recordHistory, reset: resetHistory } = history;
  const mutate = useCallback((change: Partial<Omit<FormSnapshot, 'identity'>> & { identity?: Partial<NonNullable<FormSnapshot['identity']>> }, burstKey?: string) => {
    recordHistory(snapshot(), burstKey);
    if (change.schema) setSchema(change.schema);
    if (change.settings !== undefined) setSettings(change.settings);
    if (change.actions) setActions(change.actions);
    if (change.identity) setForm((current) => (current ? { ...current, ...change.identity } : current));
    setDirty(true);
  }, [recordHistory, snapshot]);
  const mutateSchema = useCallback((next: FormSchemaModel, burstKey?: string) => mutate({ schema: next }, burstKey), [mutate]);

  const load = useCallback(async () => {
    setLoading(true);
    setLoadError(null);
    try {
      const [formResult, catalogResult, themeResult] = await Promise.all([
        webApi.getForm(formId),
        webApi.getFormCatalog(),
        webApi.listEnabledThemes().catch(() => ({ themes: [] as WebTheme[] })),
      ]);
      setForm(formResult.form);
      setCatalog(catalogResult);
      setThemes(themeResult.themes ?? []);
      setSchema(formResult.form.schema);
      setSettings(formResult.form.settings);
      setActions(formResult.form.actions);
      setUsages(formResult.form.usages ?? []);
      savedIdentity.current = { name: formResult.form.name, description: formResult.form.description };
      setActiveStepId(formResult.form.schema.steps[0]?.id ?? '');
      setSelection({ kind: 'form' });
      setDirty(false);
      resetHistory();
    } catch (error) {
      const message = errorMessage(error, t, { fallback: 'web.forms.studio.form_not_loaded' });
      setLoadError(message);
      toast.error(message);
    } finally {
      setLoading(false);
    }
  }, [formId, resetHistory]);

  useEffect(() => { void load(); }, [load]);

  // The actions count too: a webhook switched on without an address would
  // be refused at save (one switched off may wait for its address).
  const issues = useMemo(
    () => (catalog ? [...validateSchema(schema, catalog.reserved_keys), ...validateActions(actions)] : []),
    [actions, catalog, schema],
  );
  const blockingIssues = useMemo(() => errorsOf(issues), [issues]);

  // ── E-mail ──────────────────────────────────────────────────

  const emailActions = useMemo(() => actions.filter((action) => action.type === 'email'), [actions]);
  const selectedEmail = useMemo(
    () => emailActions.find((action) => action.id === selectedEmailId) ?? emailActions[0] ?? null,
    [emailActions, selectedEmailId],
  );
  const hasUploads = useMemo(
    () => schema.steps.some((step) => step.fields.some((field) => field.type === 'file')),
    [schema],
  );

  /**
   * The tokens a template may use follow the fields, so they are re-read when
   * the saved schema changes. A field added but not yet saved is not offered:
   * the server would not resolve it either.
   */
  useEffect(() => {
    if (!formId) return;
    void webApi
      .getFormEmailTokens(formId)
      .then(setTokens)
      .catch(() => setTokens({ tokens: [], address_fields: [] }));
  }, [formId, form?.revision]);

  const updateEmailAction = useCallback((id: string, patch: Partial<FormActionModel>) => {
    mutate({ actions: actions.map((action) => (action.id === id ? { ...action, ...patch } : action)) }, `email:${id}:${Object.keys(patch).join(',')}`);
  }, [actions, mutate]);

  const addEmailAction = useCallback(() => {
    if (!catalog) return;
    const existing = actions.filter((action) => action.type === 'email').length;
    const action = createAction(
      'email',
      existing === 0 ? t('ncanvas.notification') : `${t('ncanvas.email')} ${existing + 1}`,
      catalog.email.defaults,
    );
    mutate({ actions: [...actions, action] });
    setSelectedEmailId(action.id);
  }, [actions, catalog, mutate, t]);

  const removeEmailAction = useCallback(async (id: string) => {
    const action = actions.find((entry) => entry.id === id);
    if (action && !await confirm({ title: t('web.forms.studio.delete_mail_label', { label: action.label }), description: t('web.forms.studio.mail_no_longer_sent'), confirmLabel: t('common.delete') })) return;
    mutate({ actions: actions.filter((entry) => entry.id !== id) });
    setSelectedEmailId(null);
  }, [actions, confirm, mutate]);

  const save = useCallback(async (): Promise<boolean> => {
    if (!form || !settings || savingRef.current) return false;
    if (blockingIssues.length > 0) {
      toast.error(t('web.forms.studio.fix_problems_before_saving', { count: blockingIssues.length }));
      showRail('logic');
      return false;
    }
    savingRef.current = true;
    setSaving(true);
    try {
      // Identity lives on a different endpoint than the definition, so it is
      // written first and only when it actually changed.
      const identity: { name?: string; description?: string | null } = {};
      if (form.name !== savedIdentity.current.name) identity.name = form.name;
      if (form.description !== savedIdentity.current.description) identity.description = form.description;
      if (Object.keys(identity).length > 0) {
        await webApi.updateForm(form.id, identity);
        savedIdentity.current = { name: form.name, description: form.description };
      }

      const result = await webApi.saveFormDefinition(form.id, {
        schema,
        settings,
        actions,
        expected_revision: form.revision,
      });
      setForm(result.form);
      savedIdentity.current = { name: result.form.name, description: result.form.description };
      setSchema(result.form.schema);
      setSettings(result.form.settings);
      setActions(result.form.actions);
      setDirty(false);
      toast.success(t('web.forms.studio.form_saved'));
      return true;
    } catch (error) {
      toast.error(errorMessage(error, t, { fallback: 'web.forms.studio.form_not_saved' }));
      return false;
    } finally {
      savingRef.current = false;
      setSaving(false);
    }
  }, [actions, blockingIssues.length, form, schema, settings, showRail]);

  const togglePublished = useCallback(async () => {
    if (!form) return;
    setPublishing(true);
    try {
      if (dirtyRef.current && !(await save())) return;
      const result = form.status === 'published' ? await webApi.unpublishForm(form.id) : await webApi.publishForm(form.id);
      setForm(result.form);
      toast.success(result.form.status === 'published' ? t('web.forms.studio.form_published_now_accepts') : t('web.forms.studio.form_unpublished_public_submissions'));
    } catch (error) {
      toast.error(errorMessage(error, t, { fallback: 'web.forms.studio.publication_state_not_changed' }));
    } finally {
      setPublishing(false);
    }
  }, [form, save]);

  // ── Editing operations ──────────────────────────────────────

  const targetStepId = useMemo(() => {
    if (selection.kind === 'field') return stepOfField(schema, selection.id)?.id ?? activeStepId;
    if (selection.kind === 'step') return selection.id;
    return activeStepId || schema.steps[0]?.id || '';
  }, [activeStepId, schema, selection]);

  /** Add a field of a type — at the selection, or exactly where a drop said. */
  const addFieldOfType = useCallback((type: FieldTypeName, at?: { stepId: string; index: number }) => {
    const definition = catalog?.field_types.find((item) => item.type === type);
    const stepId = at?.stepId ?? targetStepId ?? schema.steps[0]?.id;
    if (!definition || !stepId) return;
    const field = createField(type, definition, schema, [t('web.forms.studio.option_one'), t('web.forms.studio.option_two')]);
    const index = at
      ? at.index
      : selection.kind === 'field'
        ? (findStep(schema, stepId)?.fields.findIndex((item) => item.id === selection.id) ?? -1) + 1
        : undefined;
    mutateSchema(addField(schema, stepId, field, index));
    setSelection({ kind: 'field', id: field.id });
    setActiveStepId(stepId);
  }, [catalog, mutateSchema, schema, selection, targetStepId]);

  const duplicateField = useCallback((fieldId: string) => {
    const source = findField(schema, fieldId);
    const step = stepOfField(schema, fieldId);
    if (!source || !step) return;
    const copy: FormFieldModel = {
      ...structuredClone(source),
      id: newId('fld'),
      key: deriveFieldKey(`${source.label} copy`, schema),
      label: `${source.label} copy`,
    };
    const index = step.fields.findIndex((item) => item.id === fieldId) + 1;
    mutateSchema(addField(schema, step.id, copy, index));
    setSelection({ kind: 'field', id: copy.id });
  }, [mutateSchema, schema]);

  const deleteField = useCallback((fieldId: string) => {
    const step = stepOfField(schema, fieldId);
    mutateSchema(removeField(schema, fieldId));
    if (selection.kind === 'field' && selection.id === fieldId) setSelection(step ? { kind: 'step', id: step.id } : { kind: 'form' });
  }, [mutateSchema, schema, selection]);

  const moveFieldBy = useCallback((fieldId: string, direction: -1 | 1) => {
    const step = stepOfField(schema, fieldId);
    if (!step) return;
    const index = step.fields.findIndex((item) => item.id === fieldId);
    const target = index + (direction < 0 ? -1 : 2);
    if (index < 0 || target < 0 || target > step.fields.length) return;
    mutateSchema(moveField(schema, fieldId, { stepId: step.id, index: target }));
  }, [mutateSchema, schema]);

  const appendStep = useCallback(() => {
    const step = createStep(schema, t('web.forms.studio.step_n_title', { n: schema.steps.length + 1 }));
    mutateSchema(addStep(schema, step));
    setSelection({ kind: 'step', id: step.id });
    setActiveStepId(step.id);
    showRail('structure');
  }, [mutateSchema, schema, showRail]);

  const deleteStep = useCallback(async (stepId: string) => {
    const step = findStep(schema, stepId);
    if (!step) return;
    if (step.fields.length > 0 && !await confirm({
      title: t('web.forms.studio.delete_title', { title: step.title }),
      description: t('web.forms.studio.step_fields_go_with_it', { count: step.fields.length }),
      confirmLabel: t('common.delete'),
    })) return;
    mutateSchema(removeStep(schema, stepId));
    setSelection({ kind: 'form' });
    setActiveStepId(schema.steps[0]?.id ?? '');
  }, [confirm, mutateSchema, schema]);

  useEffect(() => {
    const beforeUnload = (event: BeforeUnloadEvent) => {
      if (dirtyRef.current) { event.preventDefault(); event.returnValue = ''; }
    };
    const keydown = (event: KeyboardEvent) => {
      if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 's') {
        event.preventDefault();
        void save();
        return;
      }
      if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
        event.preventDefault();
        setPaletteOpen((open) => !open);
        return;
      }
      // Inside a field the keys belong to the field: native undo, native delete.
      if (isTypingTarget(event.target)) return;
      if ((event.target as HTMLElement).closest?.('[role="dialog"],[role="menu"],[role="listbox"]')) return;
      if (event.key === '?') { event.preventDefault(); setShortcutsOpen(true); return; }
      const chord = historyChord(event);
      if (chord) {
        event.preventDefault();
        if (chord === 'undo') history.undo(snapshot()); else history.redo(snapshot());
        return;
      }
      // The form's fields are not in view beside an e-mail or the spam settings.
      if (mode !== 'builder') return;
      if (event.key === 'Escape') setSelection({ kind: 'form' });
      if ((event.key === 'Delete' || event.key === 'Backspace') && selection.kind === 'field') {
        event.preventDefault();
        deleteField(selection.id);
      }
      if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'd' && selection.kind === 'field') {
        event.preventDefault();
        duplicateField(selection.id);
      }
      if (event.key === 'Enter' && event.shiftKey && selection.kind === 'field') {
        const step = stepOfField(schema, selection.id);
        if (step) setSelection({ kind: 'step', id: step.id });
      } else if (event.key === 'Enter' && event.shiftKey && selection.kind === 'step') {
        setSelection({ kind: 'form' });
      }
    };
    window.addEventListener('beforeunload', beforeUnload);
    window.addEventListener('keydown', keydown);
    return () => {
      window.removeEventListener('beforeunload', beforeUnload);
      window.removeEventListener('keydown', keydown);
    };
  }, [deleteField, duplicateField, history, mode, save, schema, selection, snapshot]);

  // ── Render ──────────────────────────────────────────────────

  if (loading) return <SurfaceState loading />;

  if (!form || !catalog || !settings) {
    return (
      <SurfaceState
        title={t('web.forms.studio.form_not_found')}
        message={loadError ?? t('web.forms.studio.may_deleted_belongs_another')}
        backUrl={backUrl}
        backLabel={t('web.builder.back_to', { target: t('web.nav.forms') })}
        onRetry={() => void load()}
      />
    );
  }

  const selectedField = selection.kind === 'field' ? findField(schema, selection.id) : null;
  const selectedStep = selection.kind === 'step' ? findStep(schema, selection.id) : null;
  const fieldStep = selectedField ? stepOfField(schema, selectedField.id) : null;
  const fieldIndex = selectedField && fieldStep ? fieldStep.fields.findIndex((item) => item.id === selectedField.id) : -1;
  const stepIndex = selectedStep ? schema.steps.findIndex((item) => item.id === selectedStep.id) : -1;

  // The same action list the Builder's header offers, for a field and a step.
  const fieldActions: NodeAction[] = selectedField && fieldStep ? [
    { key: 'parent', label: t('web.forms.studio.select_step'), shortcut: 'shift+enter', run: () => setSelection({ kind: 'step', id: fieldStep.id }) },
    { key: 'duplicate', label: t('common.duplicate'), shortcut: 'mod+d', run: () => duplicateField(selectedField.id) },
    { key: 'up', label: t('common.move_up'), disabled: fieldIndex <= 0, run: () => moveFieldBy(selectedField.id, -1) },
    { key: 'down', label: t('common.move_down'), disabled: fieldIndex >= fieldStep.fields.length - 1, run: () => moveFieldBy(selectedField.id, 1) },
    { key: 'delete', label: t('common.delete'), shortcut: 'delete', destructive: true, run: () => deleteField(selectedField.id) },
  ] : [];
  const stepActions: NodeAction[] = selectedStep ? [
    { key: 'parent', label: t('web.forms.studio.select_form'), shortcut: 'shift+enter', run: () => setSelection({ kind: 'form' }) },
    { key: 'up', label: t('common.move_up'), disabled: stepIndex <= 0, run: () => mutateSchema(moveStep(schema, selectedStep.id, -1)) },
    { key: 'down', label: t('common.move_down'), disabled: stepIndex >= schema.steps.length - 1, run: () => mutateSchema(moveStep(schema, selectedStep.id, 1)) },
    { key: 'delete', label: t('common.delete'), destructive: true, disabled: schema.steps.length <= 1, reason: t('web.forms.studio.form_needs_least_step'), run: () => void deleteStep(selectedStep.id) },
  ] : [];

  // The structure panel's right-click opens the same menu the inspector
  // header's actions come from: select the row, then show its actions. The
  // menu adopts the actions once the selection has resolved (next render).
  const openStructureMenu = (target: { kind: 'field' | 'step'; id: string }, event: React.MouseEvent) => {
    event.preventDefault();
    if (target.kind === 'field') setSelection({ kind: 'field', id: target.id });
    else { setSelection({ kind: 'step', id: target.id }); setActiveStepId(target.id); }
    const name = target.kind === 'field' ? findField(schema, target.id)?.label : findStep(schema, target.id)?.title;
    setContextMenu({ x: event.clientX, y: event.clientY, title: name || (target.kind === 'field' ? t('web.forms.studio.field') : t('web.forms.studio.step')), actions: [] });
  };
  const menuActions = selectedField ? fieldActions : selectedStep ? stepActions : [];
  const openMenu = contextMenu ? { ...contextMenu, actions: menuActions } : null;

  const renameField = (label: string) => {
    if (!selectedField) return;
    // A key the author has not touched keeps tracking the label; once it
    // diverges it is left alone so live usages keep working.
    const tracks = selectedField.key === deriveFieldKey(selectedField.label, schema, selectedField.id);
    mutateSchema(replaceField(schema, selectedField.id, tracks ? { label, key: deriveFieldKey(label, schema, selectedField.id) } : { label }), `field:${selectedField.id}:label`);
  };

  const reload = async () => {
    if (!dirty || await confirm({ title: t('web.forms.studio.discard_unsaved_changes'), description: t('web.forms.studio.form_reloaded_server_last'), confirmLabel: t('web.forms.studio.discard') })) void load();
  };
  const published = form.status === 'published';
  const leaveGuard = () => !dirty || confirm({ title: t('web.forms.studio.discard_unsaved_changes'), description: t('web.forms.studio.changes_form_since_last'), confirmLabel: t('web.forms.studio.discard') });
  const submissionsUrl = `/web/forms/${form.id}/submissions`;

  const toolItems: Array<ToolItem<FormRail>> = [
    { key: 'fields', label: t('web.shell.add'), icon: Plus, description: t('web.forms.studio.rail.fields_hint') },
    { key: 'structure', label: t('web.builder.layers'), icon: Layers, description: t('web.forms.studio.rail.structure_hint') },
    {
      key: 'logic', label: t('web.forms.studio.logic'), icon: GitBranch, description: t('web.forms.studio.rail.logic_hint'),
      badge: blockingIssues.length > 0 ? { value: blockingIssues.length, tone: 'danger' } : undefined,
    },
    {
      key: 'email', label: t('web.forms.studio.rail.email'), icon: Mail, description: t('web.forms.studio.rail.email_hint'), separated: true,
      badge: emailActions.length > 0 ? { value: emailActions.length } : undefined,
    },
    { key: 'spam', label: t('web.forms.studio.rail.spam'), icon: ShieldCheck, description: t('web.forms.studio.rail.spam_hint') },
  ];

  // Everything the Studio can do, with the key that does the same.
  const group = { form: t('web.forms.studio.rail.form_group'), fields: t('web.shell.group.add'), view: t('web.shell.group.view'), document: t('web.shell.group.document'), help: t('web.shell.group.help') };
  const commands: EditorCommand[] = [
    ...toolItems.map((item) => ({ id: `rail-${item.key}`, label: item.label, group: group.form, icon: item.icon, hint: item.description, run: () => showRail(item.key) })),
    ...catalog.field_types.map((type) => ({
      id: `field-${type.type}`, label: t('web.shell.insert_name', { name: type.label }), group: group.fields, icon: Plus, hint: type.type, searchOnly: true,
      disabled: !targetStepId, run: () => addFieldOfType(type.type as FieldTypeName),
    })),
    ...(selectedField ? fieldActions : selectedStep ? stepActions : []).map((action) => ({ id: `action-${action.key}`, label: action.label, group: t('web.shell.group.selection'), shortcut: action.shortcut, disabled: action.disabled, run: action.run })),
    ...([['desktop', Monitor, 'web.layout.desktop'], ['tablet', Tablet, 'web.layout.tablet'], ['mobile', Smartphone, 'web.layout.mobile']] as Array<[Device, LucideIcon, string]>).map(([candidate, icon, label]) => ({
      id: `device-${candidate}`, label: t('web.shell.view_on', { device: t(label) }), group: group.view, icon, disabled: device === candidate, run: () => setDevice(candidate),
    })),
    { id: 'settings', label: t('web.forms.studio.form_settings'), group: group.document, icon: Settings2, run: () => { setSelection({ kind: 'form' }); panels.setInspectorOpen(true); } },
    { id: 'save', label: t('common.save'), group: group.document, icon: Save, shortcut: 'mod+s', disabled: !dirty, run: () => void save() },
    { id: 'publish', label: published ? t('web.forms.studio.unpublish_short') : t('common.publish'), group: group.document, icon: Rocket, disabled: !published && blockingIssues.length > 0, run: () => void togglePublished() },
    { id: 'submissions', label: t('web.forms.studio.submissions'), group: group.document, icon: Inbox, hint: form.submission_count > 0 ? String(form.submission_count) : undefined, run: async () => { if (await leaveGuard()) navigate(submissionsUrl); } },
    { id: 'reload', label: t('web.layout.reload'), group: group.document, icon: RefreshCcw, run: () => void reload() },
    { id: 'shortcuts', label: t('web.shell.shortcuts'), group: group.help, icon: Keyboard, shortcut: '?', run: () => setShortcutsOpen(true) },
  ];
  const shortcutGroups: ShortcutGroup[] = [
    {
      title: t('web.shell.group.general'),
      items: [
        { label: t('web.shell.command_palette'), shortcut: 'mod+k' },
        { label: t('web.shell.shortcuts'), shortcut: '?' },
        { label: t('common.save'), shortcut: 'mod+s' },
        { label: t('common.undo'), shortcut: 'mod+z' },
        { label: t('common.redo'), shortcut: ['mod+shift+z', 'mod+y'] },
      ],
    },
    {
      title: t('web.shell.group.selection'),
      items: [
        { label: t('common.duplicate'), shortcut: 'mod+d' },
        { label: t('common.delete'), shortcut: ['delete', 'backspace'] },
        { label: t('web.builder.select_parent'), shortcut: 'shift+enter' },
        { label: t('web.shell.deselect'), shortcut: 'escape' },
      ],
    },
  ];

  const documentMenu: DocumentMenuEntry[] = [
    { key: 'settings', label: t('web.forms.studio.form_settings'), icon: Settings2, onSelect: () => { setSelection({ kind: 'form' }); panels.setInspectorOpen(true); } },
    { key: 'submissions', label: t('web.forms.studio.submissions'), hint: form.submission_count > 0 ? String(form.submission_count) : undefined, icon: Inbox, onSelect: () => { void (async () => { if (await leaveGuard()) navigate(submissionsUrl); })(); } },
    { key: 'reload', label: t('web.layout.reload'), icon: RefreshCcw, onSelect: () => { void reload(); } },
  ];

  const setSecurity = (security: FormSettingsModel['security']) => { if (settings) mutate({ settings: { ...settings, security } }, 'settings:security'); };

  const emailSwitch = mode === 'email' && selectedEmail ? (
    <Segments
      label={t('web.forms.studio.rail.email')}
      value={emailView}
      onChange={setEmailView}
      items={[{ key: 'preview', label: t('common.preview') }, { key: 'edit', label: t('common.edit') }]}
    />
  ) : null;

  const previewSegment = mode === 'email' ? null : (
    <>
      <Segments
        label={t('web.forms.studio.preview_mode')}
        className="shrink-0"
        value={previewMode}
        onChange={setPreviewMode}
        items={[{ key: 'interactive', label: t('web.forms.studio.interactive') }, { key: 'themed', label: t('web.forms.studio.themed') }]}
      />
      {previewMode === 'themed' && (
        <NativeSelect
          aria-label={t('web.forms.studio.preview_theme')}
          className="!h-8 w-36 min-w-0 xl:w-44"
          value={previewThemeId ?? '__default__'}
          onChange={(event) => setPreviewThemeId(event.target.value === '__default__' ? null : event.target.value)}
        >
          <option value="__default__">{form.website_id ? t('web.forms.studio.website_theme') : t('web.forms.studio.workspace_default_theme')}</option>
          {themes.map((theme) => <option key={theme.id} value={theme.id}>{theme.name}</option>)}
        </NativeSelect>
      )}
    </>
  );

  const topBar = (
    <EditorTopBar
      back={{ to: backUrl, label: t('web.nav.forms'), onBeforeNavigate: leaveGuard }}
      document={{
        name: form.name,
        status: (
          <span className="inline-flex shrink-0 items-center gap-1">
            <span className={`h-1.5 w-1.5 rounded-full ${published ? 'bg-[var(--color-success)]' : 'bg-[var(--color-fg-subtle)]'}`} aria-hidden="true" />
            {published ? t('common.published') : t('common.draft')}
          </span>
        ),
        menu: documentMenu,
      }}
      save={{ dirty, saving, onSave: () => void save() }}
      history={{ onUndo: () => history.undo(snapshot()), onRedo: () => history.redo(snapshot()), canUndo: history.canUndo, canRedo: history.canRedo }}
      onCommandPalette={() => setPaletteOpen(true)}
      onShortcuts={() => setShortcutsOpen(true)}
      actions={(
        <>
          {blockingIssues.length > 0 && (
            <ShellTooltip label={t('web.forms.studio.show_problems_block_saving')}>
              <Button variant="ghost" size="sm" className="!rounded-[var(--radius-md)] !px-2 text-[var(--color-danger)]" onClick={() => showRail('logic')}>
                <AlertTriangle className="h-3.5 w-3.5" />
                <span className="font-sans normal-case tracking-normal">{blockingIssues.length}</span>
              </Button>
            </ShellTooltip>
          )}
        </>
      )}
      primary={(
        <>
          <Button variant={dirty ? 'primary' : 'outline'} size="sm" onClick={() => void save()} loading={saving} disabled={!dirty}>
            {!saving && <Save className="h-3.5 w-3.5" />}
            <span className="hidden lg:inline">{saving ? t('common.saving') : t('common.save')}</span>
          </Button>
          <ShellTooltip
            label={published ? t('web.forms.studio.unpublish_short') : t('common.publish')}
            description={published ? t('web.forms.studio.stop_accepting_submissions') : blockingIssues.length > 0 ? t('web.forms.studio.fix_problems_before_publishing') : t('web.forms.studio.publish_starts_accepting')}
          >
            <span className="inline-flex">
              <Button
                variant={published ? 'outline' : 'accent'}
                size="sm"
                onClick={() => void togglePublished()}
                loading={publishing}
                disabled={!published && blockingIssues.length > 0}
              >
                {!publishing && <Rocket className="h-3.5 w-3.5" />}
                <span className="hidden lg:inline">{published ? t('web.forms.studio.unpublish_short') : t('common.publish')}</span>
              </Button>
            </span>
          </ShellTooltip>
        </>
      )}
    />
  );

  let panel: React.ReactNode = null;
  if (panels.panelOpen && panels.active === 'fields') {
    panel = (
      <EditorPanel padded={false}>
        <FieldPalette fieldTypes={catalog.field_types} disabled={!targetStepId} onAdd={(type) => { addFieldOfType(type); panels.handOff(false); }} />
      </EditorPanel>
    );
  } else if (panels.panelOpen && panels.active === 'structure') {
    panel = (
      <EditorPanel padded={false}>
        <StructurePanel
          schema={schema}
          issues={issues}
          selectedFieldId={selection.kind === 'field' ? selection.id : null}
          selectedStepId={selection.kind === 'step' ? selection.id : null}
          activeStepId={activeStepId}
          // On a tablet or a phone, choosing a field or a step hands over to the inspector.
          onSelectField={(id) => { setSelection({ kind: 'field', id }); panels.handOff(true); }}
          onSelectStep={(id) => { setSelection({ kind: 'step', id }); setActiveStepId(id); panels.handOff(true); }}
          onAddStep={appendStep}
          onRemoveStep={deleteStep}
          onMoveStep={(id, direction) => mutateSchema(moveStep(schema, id, direction))}
          onMoveField={(id, target) => mutateSchema(moveField(schema, id, target))}
          onDuplicateField={duplicateField}
          onRemoveField={deleteField}
          onContextMenu={openStructureMenu}
        />
      </EditorPanel>
    );
  } else if (panels.panelOpen && panels.active === 'logic') {
    panel = (
      <EditorPanel padded={false}>
        <LogicPanel
          schema={schema}
          issues={issues}
          onSelectField={(id) => { setSelection({ kind: 'field', id }); panels.handOff(true); }}
          onSelectStep={(id) => { setSelection({ kind: 'step', id }); setActiveStepId(id); panels.handOff(true); }}
        />
      </EditorPanel>
    );
  } else if (mode === 'email') {
    panel = (
      <EditorPanel padded={false}>
        <EmailActionsList
          actions={emailActions}
          selectedId={selectedEmail?.id ?? null}
          onSelect={(id) => { setSelectedEmailId(id); panels.handOff(false); }}
          onAdd={addEmailAction}
          onRemove={removeEmailAction}
        />
      </EditorPanel>
    );
  } else {
    panel = <EditorPanel><SpamProtectionPanel security={settings.security} catalog={catalog} onChange={setSecurity} /></EditorPanel>;
  }

  const tips = panels.compact || mode !== 'builder' ? undefined : (
    <CanvasTips
      storageKey="form"
      title={t('web.shell.tips_title')}
      tips={[
        { shortcut: 'click', label: t('web.forms.studio.tip_select') },
        { shortcut: 'mod+d', label: t('web.forms.studio.tip_duplicate') },
        { shortcut: 'mod+s', label: t('web.forms.studio.tip_save') },
        { shortcut: 'mod+k', label: t('web.shell.tip_palette') },
      ]}
      onShowAll={() => setShortcutsOpen(true)}
    />
  );

  // Beside the spam settings the form is there to look at and try, not to edit.
  const authoring = mode === 'builder';
  let canvas: React.ReactNode;
  if (mode === 'email') {
    canvas = selectedEmail ? (
      <div className="flex min-h-0 min-w-0 flex-1 flex-col">
        <StudioCanvas scroll={emailView === 'edit'}>
          <div className={emailView === 'edit' ? 'p-4' : 'h-full p-4'}>
            {emailView === 'edit' ? (
              <StudioFrame width={DEVICE_WIDTHS[device]} tone="surface">
                <EmailMessageEditor key={selectedEmail.id} action={selectedEmail} tokens={tokens.tokens} onChange={(patch) => updateEmailAction(selectedEmail.id, patch)} />
              </StudioFrame>
            ) : (
              <EmailPreview key={selectedEmail.id} formId={form.id} action={selectedEmail} width={DEVICE_WIDTHS[device]} />
            )}
          </div>
        </StudioCanvas>
        {emailView === 'preview' && (
          // On a tablet or a phone the inspector's bar floats at the bottom edge.
          <div className={panels.compact ? 'shrink-0 bg-[var(--color-bg)] pb-14' : 'shrink-0'}><EmailTestBar formId={form.id} action={selectedEmail} /></div>
        )}
      </div>
    ) : (
      <StudioCanvas>
        <div className="flex min-h-full items-center justify-center p-6">
          <BuilderEmptyState
            title={t('web.forms.studio.form_does_not_send')}
            description={t('web.forms.studio.submissions_stored_either_way')}
            action={<Button size="sm" variant="accent" onClick={addEmailAction}><Mail className="h-3.5 w-3.5" />{t('web.forms.studio.add_an_email')}</Button>}
          />
        </div>
      </StudioCanvas>
    );
  } else {
    canvas = (
      <StudioCanvas overlay={tips}>
        <div className="flex min-h-full items-start justify-center p-6">
          {previewMode === 'interactive' ? (
            // The canvas element is the form's breakpoint container, so the
            // device width sits here and the surface padding one level in —
            // a container query measures the content box, and padding here
            // would report a narrower device than the one selected.
            <div
              // The form wears its website's theme, whatever the studio around it looks like.
              data-ncanvas-theme="light"
              className={`${FORM_CANVAS_CLASS} w-full text-[var(--color-fg)] transition-[max-width] duration-200`}
              style={{ maxWidth: DEVICE_WIDTHS[device] }}
              onClick={authoring ? () => setSelection({ kind: 'form' }) : undefined}
            >
              <FormCanvasStyles theme={themes.find((entry) => entry.id === previewThemeId)?.definition ?? null} />
              {/* With a website theme picked, the canvas paints its own
                  surface and the frame is that website's page. Without one,
                  the form falls back to the administration's own tokens —
                  and a white frame under the dark admin theme would put
                  light labels on white. */}
              <StudioFrame tone={previewThemeId ? 'page' : 'surface'}>
                <div className="p-6">
                  <FormPreview
                    schema={schema}
                    settings={settings}
                    selectedFieldId={authoring && selection.kind === 'field' ? selection.id : null}
                    selectedStepId={!authoring ? null : selection.kind === 'step' ? selection.id : activeStepId}
                    onSelectField={authoring ? (id) => setSelection({ kind: 'field', id }) : undefined}
                    onSelectStep={(id) => setActiveStepId(id)}
                    onAddFields={() => showRail('fields')}
                    onDropField={!authoring ? undefined : (drop) => {
                      if (drop.type === FIELD_DRAG_TYPE) {
                        if (drop.fieldId) mutateSchema(moveField(schema, drop.fieldId, { stepId: drop.stepId, index: drop.index }));
                        else if (drop.fieldType) addFieldOfType(drop.fieldType as FieldTypeName, { stepId: drop.stepId, index: drop.index });
                      }
                    }}
                    onRenameField={!authoring ? undefined : (fieldId, label) => {
                      const field = findField(schema, fieldId);
                      if (!field) return;
                      const tracks = field.key === deriveFieldKey(field.label, schema, field.id);
                      mutateSchema(replaceField(schema, fieldId, tracks ? { label, key: deriveFieldKey(label, schema, field.id) } : { label }), `field:${fieldId}:label`);
                    }}
                  />
                </div>
              </StudioFrame>
            </div>
          ) : dirty ? (
            <BuilderEmptyState
              title={t('web.forms.studio.save_see_themed_rendering')}
              description={t('web.forms.studio.themed_preview_shows_server')}
              action={<Button size="sm" variant="accent" onClick={() => void save()}><Save className="h-3.5 w-3.5" />{t('web.forms.studio.save_now')}</Button>}
            />
          ) : (
            <ThemedFormPreview formId={form.id} themeId={previewThemeId} revision={form.revision} width={DEVICE_WIDTHS[device]} />
          )}
        </div>
      </StudioCanvas>
    );
  }

  let inspectorBody: React.ReactNode;
  let inspectorHeader: React.ReactNode = null;
  if (mode === 'email') {
    inspectorHeader = selectedEmail
      ? (
        <InspectorHeader
          subject="generic"
          eyebrow={t('web.forms.studio.rail.email')}
          name={selectedEmail.label}
          namePlaceholder={t('web.forms.studio.notification_sales')}
          onRename={(label) => updateEmailAction(selectedEmail.id, { label })}
          note={t('web.forms.studio.names_mail_list_delivery')}
        />
      )
      : <PaneHead><PaneTitle>{t('web.forms.studio.rail.email')}</PaneTitle></PaneHead>;
    inspectorBody = selectedEmail ? (
      <EmailSettings
        key={selectedEmail.id}
        action={selectedEmail}
        addressFields={tokens.address_fields}
        tokens={tokens.tokens}
        hasUploads={hasUploads}
        onChange={(patch) => updateEmailAction(selectedEmail.id, patch)}
      />
    ) : <p className="p-4 text-xs leading-relaxed text-[var(--color-fg-muted)]">{t('web.forms.studio.rail.email_hint')}</p>;
  } else if (mode === 'spam') {
    inspectorHeader = <PaneHead><PaneTitle>{t('web.forms.studio.protection_layers')}</PaneTitle></PaneHead>;
    inspectorBody = <SpamLayersPanel security={settings.security} catalog={catalog} onChange={setSecurity} />;
  } else if (selectedField && fieldStep) {
    inspectorHeader = (
      <InspectorHeader
        subject="element"
        eyebrow={[t('web.forms.studio.field_eyebrow', { type: catalog.field_types.find((type) => type.type === selectedField.type)?.label ?? selectedField.type }), schema.steps.length > 1 ? fieldStep.title : null].filter(Boolean).join(' · ')}
        name={selectedField.label}
        namePlaceholder={selectedField.key}
        onRename={renameField}
        note={<><code>{selectedField.key}</code> {t('ncanvas.in_submissions')}{selectedField.required ? t('web.forms.studio.required') : ''}</>}
        actions={<NodeActionButtons actions={fieldActions} />}
        path={[{ id: 'form', label: form.name }, { id: fieldStep.id, label: fieldStep.title }]}
        onPathSelect={(id) => setSelection(id === 'form' ? { kind: 'form' } : { kind: 'step', id })}
      />
    );
    inspectorBody = (
      <FieldInspector
        field={selectedField}
        schema={schema}
        fieldTypes={catalog.field_types}
        issues={issues}
        reservedKeys={catalog.reserved_keys}
        limits={catalog.limits}
        onChange={(patch) => mutateSchema(replaceField(schema, selectedField.id, patch), `field:${selectedField.id}:${Object.keys(patch).join(',')}`)}
      />
    );
  } else if (selectedStep) {
    inspectorHeader = (
      <InspectorHeader
        subject="generic"
        eyebrow={`${t('web.forms.studio.step_of', { step: stepIndex + 1, total: schema.steps.length })} · ${t('web.forms.studio.fields_count', { count: selectedStep.fields.length })}`}
        name={selectedStep.title}
        namePlaceholder={t('ncanvas.untitled_step')}
        onRename={(title) => mutateSchema(replaceStep(schema, selectedStep.id, { title }), `step:${selectedStep.id}:title`)}
        actions={<NodeActionButtons actions={stepActions} />}
        path={[{ id: 'form', label: form.name }]}
        onPathSelect={() => setSelection({ kind: 'form' })}
      />
    );
    inspectorBody = (
      <StepInspector
        step={selectedStep}
        schema={schema}
        fieldTypes={catalog.field_types}
        issues={issues}
        onChange={(patch: Partial<FormStepModel>) => mutateSchema(replaceStep(schema, selectedStep.id, patch), `step:${selectedStep.id}:${Object.keys(patch).join(',')}`)}
      />
    );
  } else {
    inspectorHeader = (
      <InspectorHeader
        subject="artifact"
        eyebrow={t(published ? 'web.forms.studio.published_form' : 'web.forms.studio.draft_form')}
        name={form.name}
        namePlaceholder={t('ncanvas.untitled_form')}
        onRename={(name) => mutate({ identity: { name } }, 'form:name')}
        note={t('web.forms.studio.select_field_step_canvas')}
      />
    );
    inspectorBody = (
      <FormSettingsPanel
        form={form}
        settings={settings}
        actions={actions}
        usages={usages}
        actionTypes={catalog.action_types}
        isMultiStep={schema.steps.length > 1}
        onSettings={(patch) => mutate({ settings: { ...settings, ...patch } }, `settings:${Object.keys(patch).join(',')}`)}
        onActions={(next: FormActionModel[]) => mutate({ actions: next })}
        onIdentity={(patch) => mutate({ identity: patch }, `form:${Object.keys(patch).join(',')}`)}
      />
    );
  }

  return (
    <EditorFrame
      topBar={topBar}
      tools={{
        items: toolItems,
        active: panels.active,
        onSelect: showRail,
        open: panels.panelOpen,
        onOpenChange: (open) => { if (open) showRail(panels.active ?? 'fields'); else panels.closePanel(); },
      }}
      panel={panel}
      view={<ViewControls device={device} widths={DEVICE_WIDTHS} onDevice={setDevice}>{previewSegment}</ViewControls>}
      switcher={emailSwitch}
      inspectorFold={{ open: panels.inspectorOpen, onOpenChange: panels.setInspectorOpen }}
      canvas={canvas}
      onCanvasTouch={panels.dismiss}
      inspector={(
        <EditorInspector
          open={panels.inspectorOpen}
          onOpenChange={panels.setInspectorOpen}
          title={mode === 'email' ? (selectedEmail?.label ?? t('web.forms.studio.rail.email')) : mode === 'spam' ? t('web.forms.studio.protection_layers') : selectedField ? (selectedField.label || selectedField.key) : selectedStep ? selectedStep.title : t('web.forms.studio.form_settings')}
          peek={mode === 'email'
            ? { title: selectedEmail?.label ?? t('web.forms.studio.rail.email'), icon: Mail }
            : mode === 'spam' ? { title: t('web.forms.studio.protection_layers'), icon: ShieldCheck }
            : selectedField
              ? { title: selectedField.label || selectedField.key, subtitle: catalog.field_types.find((type) => type.type === selectedField.type)?.label, icon: Layers }
              : selectedStep
                ? { title: selectedStep.title, icon: Layers }
                : { title: t('web.forms.studio.form_settings'), icon: Settings2 }}
          header={inspectorHeader}
        >
          {inspectorBody}
        </EditorInspector>
      )}
      overlay={(
        <>
          <CanvasContextMenu state={openMenu} onClose={() => setContextMenu(null)} />
          <CommandPalette open={paletteOpen} onOpenChange={setPaletteOpen} commands={commands} />
          <ShortcutSheet open={shortcutsOpen} onOpenChange={setShortcutsOpen} groups={shortcutGroups} />
          {confirmDialog}
        </>
      )}
    />
  );

}
