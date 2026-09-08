import { Eye, EyeOff, Plus, Trash2 } from 'lucide-react';
import { useEffect, useState } from 'react';

import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from '@/components/ui/select';
import { DEVICES, type ComponentDefinition, type Device, type DocumentNode, type DocumentOperation, type HtmlElementDefinition } from '../../lib/document/types';
import { styleGroupsFor } from '../../lib/document/editingModes';
import type { ComponentPropSchema, ComponentPublicProp, RenderableMenu } from '../../lib/webApi';
import type { ThemeDefinition } from '../../lib/theme';
import { isOverridden, type OverrideMap } from '../../lib/document/componentAuthoring';
import { MANAGED_FORM_PROP, ManagedFormBinding } from '../forms/ManagedFormBinding';
import { SITE_MENU_DEPTH_PROP, SITE_MENU_PROP, SiteMenuBinding } from './SiteMenuBinding';
import { AssetPickerButton } from '../editor/AssetPicker';
import { DEVICE_META, NativeSelect } from '../layout/ImmersiveChrome';
import { SpacingBoxControl } from './SpacingBoxControl';
import { BuilderEmptyState } from './BuilderChrome';
import { InspectorSection, InspectorField, InspectorHint, InspectorLabel } from './InspectorSection';
import { ClassStringEditor, ClassValueControl } from './ClassControls';
import { INSPECTOR_INPUT_CLASS } from './ValueControls';
import { ClassList } from '../../lib/tailwind/classList';
import { TailwindParser } from '../../lib/tailwind/parser';
import type { TailwindTheme } from '../../lib/tailwind/theme';
import { themeToTailwind } from '../../lib/tailwind/themeBridge';
import {
  FIELD_GROUP_LABELS,
  applyField,
  groupForField,
  readField,
  visibleFields,
  type FieldContext,
  type FieldGroup,
} from '../../lib/tailwind/fields';
import { TAILWIND_DEVICES } from '../../lib/tailwind/registry';
import { registryLabel } from '../../lib/i18n';
import { useTranslation } from '@/i18n/I18nProvider';
import { useRichTranslation } from '@/i18n/rich';
import { errorMessage } from '@/i18n/errors';

/**
 * Which part of a node the inspector is about — the inspector tab it serves.
 * `content` is what the Content tab adds below the node's words (the form or
 * menu an element shows, the Component contract); the words themselves are
 * the ContentInspector's. Each view shows only its own sections, so no tab is
 * longer than the task it is open for.
 */
export type InspectorView = 'content' | 'layout' | 'style' | 'advanced';

interface NodeInspectorProps {
  view: InspectorView;
  node: DocumentNode | null;
  definition?: ComponentDefinition;
  onOperation: (op: DocumentOperation) => unknown;
  device: Device;
  onDeviceChange: (device: Device) => void;
  componentPublicProps?: ComponentPublicProp[];
  selectionPath?: DocumentNode[];
  themeDefinition?: ThemeDefinition;
  themeOverrides?: Record<string, unknown>;
  /** Domain-specific sections, e.g. the Component contract for this element. */
  extraSections?: React.ReactNode;
  /** Active override layer, so values can be shown as inherited or changed. */
  overrides?: OverrideMap;
  overrideLabel?: string;
  /** Menus a `nav` element can render; null outside a single-website context. */
  menus?: Record<string, RenderableMenu> | null;
  websiteId?: string | null;
  /**
   * The node is a part of a Component master seen through an instance: its
   * values may be overridden here, but what it *is* — its tag — may not.
   */
  structureLocked?: boolean;
  /** What the canvas draws for each CSS property, so unset fields name their real value. */
  computed?: Record<string, string>;
  /**
   * Text, attribute values and a built-in's own props as the canvas shows
   * them in the active language, written where the canvas reads them
   * (`localizedProp`). Without it they are read and written as authored.
   */
  localized?: LocalizedAccess;
}

export interface LocalizedAccess {
  read: (path: string) => unknown;
  write: (path: string, value: unknown) => void;
  /** Shown above the values while a translation is being edited. */
  notice?: React.ReactNode;
}

/**
 * Inspector for the selected document node, one view per inspector tab:
 *
 *   content   — the form or menu it shows, the Component contract (in a
 *               Component's Studio);
 *   layout    — visibility per device, arrangement, size, spacing as a box,
 *               position;
 *   style     — type, background, border, effects, media fit;
 *   advanced  — HTML element and text, attributes, classes, data.
 *
 * Layout and Style write per device, so both open with the device they write
 * for — the same switch as the canvas, since that is what they change.
 */
export function NodeInspector({
  view,
  node,
  definition,
  onOperation,
  device,
  onDeviceChange,
  componentPublicProps = [],
  selectionPath = [],
  themeDefinition,
  themeOverrides = {},
  // Website-level token overrides reach the controls through the resolved
  // Tailwind theme rather than through a separate token list.

  extraSections,
  overrides,
  overrideLabel,
  menus = null,
  websiteId = null,
  structureLocked = false,
  computed,
  localized,
}: NodeInspectorProps) {
  const { t } = useTranslation();
  const rt = useRichTranslation();
  if (!node) return null;

  const setProp = (key: string, value: unknown) => {
    onOperation({ type: 'updateProps', node_id: node.id, props: { [key]: value } });
  };
  const setProps = (props: Record<string, unknown>) => {
    onOperation({ type: 'updateProps', node_id: node.id, props });
  };
  // A value someone reads or types here is the one on the canvas, in its language.
  const attributeMap = isRecord(node.props.attributes) ? node.props.attributes : {};
  const readValue = (path: string): unknown => localized
    ? localized.read(path)
    : path.startsWith('attributes.') ? attributeMap[path.slice('attributes.'.length)] : node.props[path];
  const writeValue = (path: string, value: unknown) => {
    if (localized) localized.write(path, value);
    else if (path.startsWith('attributes.')) setProp('attributes', { ...attributeMap, [path.slice('attributes.'.length)]: value });
    else setProp(path, value);
  };
  /** Stop a data source from filling one prop, so the authored value is what renders. */
  const unbindProp = (path: string) => {
    const next = { ...node.bindings };
    delete next[path];
    onOperation({ type: 'updateBindings', node_id: node.id, bindings: next, replace: true });
  };

  const hasContent = definition && Object.keys(definition.prop_schema).length > 0;
  const semanticDefinition = node.type === 'element' ? definition?.element_catalog?.find((item) => item.tag === node.props.tag) : undefined;
  const hasBindings = Object.keys(node.bindings).length > 0;
  const repeatBinding = isRecord(node.bindings.$repeat) ? node.bindings.$repeat : null;
  const ancestorItemSchema = repeatItemSchema(componentPublicProps, selectionPath.filter((candidate) => candidate.id !== node.id));
  const currentItemSchema = repeatItemSchema(componentPublicProps, selectionPath);
  const repeatOptions = [
    ...componentPublicProps.filter((prop) => prop.type === 'array').map((prop) => ({ source: `component.${prop.name}`, label: prop.label || prop.name })),
    ...(ancestorItemSchema ? schemaArraySources(ancestorItemSchema, 'item').map((source) => ({ source, label: source })) : []),
  ];
  const bindingSources = currentItemSchema ? schemaBindingSources(currentItemSchema, 'item') : [];

  // The class string is the single source of truth: controls read the cascade
  // out of it and write one utility back into it.
  const tailwindTheme = themeToTailwind(themeDefinition ?? null);
  void themeOverrides;
  // Parsed under the canvas theme, so a website's own tokens (`bg-slab`) are
  // known utilities that a new colour replaces instead of joining.
  const classList = ClassList.parse(node.classes ?? '', new TailwindParser(tailwindTheme));
  const tailwindDevice = TAILWIND_DEVICES.includes(device as never) ? (device as (typeof TAILWIND_DEVICES)[number]) : 'mobile';
  const styleContext = nodeClassContext(node, semanticDefinition, classList, tailwindDevice);
  const styleFields = visibleFields(styleContext);

  const writeClasses = (next: ClassList) => {
    onOperation({ type: 'updateClasses', node_id: node.id, classes: next.toString() });
  };

  const inheritedLabel = t(INHERITED_DEVICE_LABELS[tailwindDevice]);
  const fieldRows = (fields: typeof styleFields) => fields.map((field) => {
    const state = readField(classList, field, tailwindDevice);
    return <InspectorField key={`${node.id}:${device}:${field.key}`} label={t(field.label)}>
      <div title={t(field.description)}>
        <ClassValueControl
          field={field}
          state={state}
          theme={tailwindTheme}
          inheritedLabel={inheritedLabel}
          computed={computed?.[field.property]}
          onChange={(value) => writeClasses(applyField(classList, field, value, tailwindDevice))}
          onReset={() => writeClasses(applyField(classList, field, '', tailwindDevice))}
        />
      </div>
    </InspectorField>;
  });
  /**
   * A section's fields, the frequent ones first: the rest wait behind
   * "More options" unless they already hold a value, so nothing set is ever
   * hidden and nothing rarely needed is always in the way.
   */
  const fieldSection = (fields: typeof styleFields, key: string) => {
    const shown = fields.filter((field) => !SECONDARY_FIELDS.has(field.key) || readField(classList, field, tailwindDevice).className !== null);
    const more = fields.filter((field) => !shown.includes(field));
    return <>
      {fieldRows(shown)}
      {more.length > 0 && <MoreFields id={key} count={more.length}>{fieldRows(more)}</MoreFields>}
    </>;
  };
  const fieldsIn = (groups: readonly FieldGroup[]) => styleFields.filter((field) => groups.includes(groupForField(field, styleContext)));
  // Layout reads as four questions — how children are arranged, how big it
  // is, how much room around it, where it sits — not as eight CSS groups.
  const arrangement = fieldsIn(['layout', 'flex', 'grid']);
  const viewGroups = styleGroupsFor(view);

  const visibility = (
    <InspectorSection title={t('web.builder.visibility')} defaultOpen persistKey="visibility">
      <div className="flex gap-1">
        {DEVICES.map((d) => {
          const visible = node.visibility[d];
          return (
            <button
              key={d}
              type="button"
              aria-pressed={visible}
              className={`flex h-7 flex-1 items-center justify-center gap-1 rounded-[var(--radius-md)] border text-2xs transition-colors ${
                visible
                  ? 'border-[var(--color-border)] bg-[var(--color-bg-muted)] text-[var(--color-fg)]'
                  : 'border-[var(--color-border-subtle)] text-[var(--color-fg-muted)] opacity-50 line-through'
              }`}
              title={t(visible ? 'web.builder.hide_on_device' : 'web.builder.show_on_device', { device: t(DEVICE_META[d].label) })}
              onClick={() =>
                onOperation({
                  type: 'setVisibility',
                  node_id: node.id,
                  visibility: { [d]: !visible },
                })
              }
            >
              {visible ? <Eye className="h-3 w-3" /> : <EyeOff className="h-3 w-3" />}
              {t(DEVICE_META[d].label)}
            </button>
          );
        })}
      </div>
    </InspectorSection>
  );

  return (
    <div className="flex flex-col">
      {/* A variant layer records differences against the Component default;
          the inspector header already says so for an instance's part. */}
      {overrides && !structureLocked && view !== 'content' && (
        <div className="border-b border-[var(--color-border-subtle)] bg-[var(--color-accent)]/5 px-4 py-2 text-2xs leading-relaxed text-[var(--color-fg-muted)]">
          {isOverridden(overrides, node.id)
            ? <>{rt('web.builder.element_differs_component_default', { target: overrideLabel }, { strong: 'text-[var(--color-fg)]' })}</>
            : <>{rt('web.builder.values_shown_inherited_component', { target: overrideLabel }, { strong: 'text-[var(--color-fg)]' })}</>}
        </div>
      )}

      {(view === 'layout' || view === 'style') && <DeviceScopeBar device={device} onChange={onDeviceChange} />}

      {view === 'content' && extraSections}

      {/* Content: which form or menu the element shows. */}
      {view === 'content' && node.type === 'element' && semanticDefinition && (
        <ElementBindings node={node} current={semanticDefinition} menus={menus} websiteId={websiteId} theme={tailwindTheme} onSetProp={setProp} />
      )}
      {view === 'layout' && visibility}

      {view === 'layout' && <>
        {arrangement.length > 0 && (
          <InspectorSection title={t('web.style.group.arrangement')} defaultOpen persistKey="layout-arrangement">
            {fieldSection(arrangement, 'arrangement')}
          </InspectorSection>
        )}
        <InspectorSection title={styleContext.isMedia ? t('web.builder.media_size') : t('web.style.group.sizing')} defaultOpen persistKey="layout-sizing">
          {fieldSection(fieldsIn(['sizing']), 'sizing')}
        </InspectorSection>
        <InspectorSection title={t('web.style.group.spacing')} defaultOpen persistKey="layout-spacing">
          <SpacingBoxControl key={`${node.id}:${device}`} classList={classList} device={tailwindDevice} onChange={writeClasses} />
        </InspectorSection>
        <InspectorSection title={t('web.style.group.position')} defaultOpen={styleContext.position !== 'static'} persistKey="layout-position">
          {fieldSection(fieldsIn(['position']), 'position')}
        </InspectorSection>
      </>}

      {view === 'style' && viewGroups.map((group) => {
        const fields = fieldsIn([group]);
        if (!fields.length) return null;
        return <InspectorSection key={group} title={t(FIELD_GROUP_LABELS[group])} defaultOpen={group === 'typography' || group === 'background'} persistKey={`style-${group}`}>
          {fieldSection(fields, group)}
        </InspectorSection>;
      })}

      {view === 'advanced' && <>
        {localized?.notice}
        {node.type === 'element' && definition?.element_catalog && (
          <SemanticElementInspector
            node={node}
            catalog={definition.element_catalog}
            current={semanticDefinition}
            tagLocked={structureLocked}
            onSetProp={setProp}
            onSetProps={setProps}
            readValue={readValue}
            writeValue={writeValue}
            // An override layer means this node belongs to a Component master and
            // the value written here is the instance's, which wins over the
            // master's binding. Without one the node is authored here, so its own
            // binding still fills the prop — and may be removed here.
            boundWins={overrides !== undefined}
            onUnbind={overrides === undefined ? unbindProp : undefined}
          />
        )}
        {hasContent && (
          <InspectorSection title={t('web.builder.content')} defaultOpen>
            {Object.entries(definition!.prop_schema).map(([key, schema]) => (
              <InspectorField key={key} label={registryLabel(t, schema.label ?? key)}>
                {schema.type === 'select' ? (
                  <Select
                    value={String(readValue(key) ?? '')}
                    onValueChange={(v) => {
                      const boolOptions = schema.options?.filter((o) => String(o) === 'true' || String(o) === 'false');
                      if (boolOptions && boolOptions.length > 0) {
                        writeValue(key, v === 'true');
                      } else {
                        writeValue(key, v);
                      }
                    }}
                  >
                    <SelectTrigger className="h-7 text-xs">
                      <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                      {(schema.options ?? []).map((option) => (
                        <SelectItem key={String(option)} value={String(option)}>
                          {registryLabel(t, node.type === 'wordpress' ? `ncanvas.kind.${String(option)}` : String(option))}
                        </SelectItem>
                      ))}
                    </SelectContent>
                  </Select>
                ) : schema.type === 'textarea' ? (
                  <Textarea
                    rows={3}
                    className="text-xs"
                    value={Array.isArray(readValue(key))
                      ? (readValue(key) as unknown[]).map(String).join('\n')
                      : String(readValue(key) ?? '')}
                    onChange={(e) => writeValue(
                      key,
                      Array.isArray(readValue(key)) ? e.target.value.split('\n') : e.target.value,
                    )}
                  />
                ) : schema.type === 'array' && Array.isArray(readValue(key)) ? (
                  <ArrayPropEditor
                    items={readValue(key) as unknown[]}
                    schema={schema}
                    onChange={(updated) => writeValue(key, updated)}
                  />
                ) : (
                  <Input
                    className="h-7 text-xs"
                    value={String(readValue(key) ?? '')}
                    onChange={(e) => writeValue(key, e.target.value)}
                  />
                )}
              </InspectorField>
            ))}
          </InspectorSection>
        )}
        <InspectorSection title={t('web.builder.classes')} defaultOpen persistKey="style-classes">
          <ClassStringEditor
            value={node.classes ?? ''}
            unknown={classList.unknownClasses()}
            onChange={(value) => onOperation({ type: 'updateClasses', node_id: node.id, classes: value })}
          />
        </InspectorSection>
        {repeatOptions.length > 0 && (
          <InspectorSection title={t('web.builder.repeat')} defaultOpen={!!repeatBinding}>
            <InspectorField label={t('web.builder.repeat_from')}>
              <NativeSelect aria-label={t('web.builder.repeat_from')} value={typeof repeatBinding?.source === 'string' ? repeatBinding.source : ''} onChange={(event) => {
                const next = { ...node.bindings };
                if (!event.target.value) delete next.$repeat;
                else next.$repeat = { source: event.target.value, as: 'item', key: '' };
                onOperation({ type: 'updateBindings', node_id: node.id, bindings: next, replace: true });
              }}><option value="">{t('web.builder.not_repeated')}</option>{repeatOptions.map((option) => <option key={option.source} value={option.source}>{option.label}</option>)}</NativeSelect>
            </InspectorField>
            {repeatBinding && <InspectorField label={t('web.builder.stable_key_field')}><Input className="h-7 text-xs" value={String(repeatBinding.key ?? '')} placeholder="id (optional)" onChange={(event) => onOperation({ type: 'updateBindings', node_id: node.id, bindings: { ...node.bindings, $repeat: { ...repeatBinding, key: event.target.value } }, replace: true })} /></InspectorField>}
            <InspectorHint>{t('web.builder.authored_subtree_used_render')}</InspectorHint>
          </InspectorSection>
        )}
        <InspectorSection title={t('web.builder.bindings')} defaultOpen={hasBindings}>
          <BindingsEditor
            node={node}
            sourceSuggestions={bindingSources}
            onChange={(bindings) => onOperation({
              type: 'updateBindings',
              node_id: node.id,
              bindings,
              replace: true,
            })}
          />
        </InspectorSection>
      </>}
    </div>
  );
}

/**
 * Style fields most elements never need, shown on request: the frequent
 * decisions — colour, size, weight, alignment, width, gap — stay in view.
 */
const SECONDARY_FIELDS = new Set([
  // Arrangement
  'overflow', 'align_content', 'flex_wrap', 'gap_x', 'gap_y', 'grid_rows', 'col_span',
  // Size
  'min_width', 'min_height', 'max_height', 'aspect',
  // Position
  'z_index',
  // Type
  'leading', 'tracking', 'text_transform', 'text_decoration', 'font_style', 'whitespace', 'list_style',
  // Background, border, effects
  'bg_size', 'bg_position', 'bg_repeat', 'border_style', 'blur', 'transition', 'cursor',
]);

/** Remembered per section, so "more" stays open while moving between elements. */
const moreOpen = new Map<string, boolean>();

function MoreFields({ id, count, children }: { id: string; count: number; children: React.ReactNode }) {
  const { t } = useTranslation();
  const [open, setOpen] = useState(() => moreOpen.get(id) ?? false);
  const toggle = () => setOpen((current) => { moreOpen.set(id, !current); return !current; });
  return <>
    {open && children}
    <button
      type="button"
      onClick={toggle}
      aria-expanded={open}
      className="mt-0.5 text-2xs font-medium text-[var(--color-fg-muted)] hover:text-[var(--color-fg)]"
    >
      {open ? t('web.style.fewer_options') : t('web.style.more_options', { count })}
    </button>
  </>;
}

/** Which narrower layer an inherited value came from — Tailwind is mobile-first. */
const INHERITED_DEVICE_LABELS: Record<(typeof TAILWIND_DEVICES)[number], string> = {
  desktop: 'web.style.inherited_device.desktop',
  tablet: 'web.style.inherited_device.tablet',
  mobile: 'web.style.inherited_device.mobile',
};

/**
 * The device a Layout or Style value is written for, said where the values
 * are. It is the canvas's own device switch: what is being edited is what is
 * being looked at.
 */
function DeviceScopeBar({ device, onChange }: { device: Device; onChange: (device: Device) => void }) {
  const { t } = useTranslation();
  return (
    <div className="flex items-center gap-2 border-b border-[var(--color-border-subtle)] bg-[var(--color-bg-subtle)] px-4 py-1.5">
      <span className="shrink-0 text-2xs text-[var(--color-fg-muted)]">{t('web.style.device_scope')}</span>
      <div className="flex min-w-0 flex-1 items-center gap-0.5 rounded-md border border-[var(--color-border-subtle)] bg-[var(--color-bg)] p-0.5" role="group" aria-label={t('web.style.device_scope')}>
        {DEVICES.map((candidate) => {
          const { icon: Icon, label } = DEVICE_META[candidate];
          const active = candidate === device;
          return (
            <button
              key={candidate}
              type="button"
              aria-pressed={active}
              onClick={() => onChange(candidate)}
              className={`flex h-6 min-w-0 flex-1 items-center justify-center gap-1 rounded-[var(--radius-sm)] text-2xs transition-colors ${active ? 'bg-[var(--color-ink)] font-medium text-[var(--color-ink-foreground)]' : 'text-[var(--color-fg-muted)] hover:bg-[var(--color-bg-muted)] hover:text-[var(--color-fg)]'}`}
            >
              <Icon className="h-3 w-3 shrink-0" />
              <span className="truncate">{t(label)}</span>
            </button>
          );
        })}
      </div>
    </div>
  );
}

const PRIMARY_ATTRIBUTES: Record<string, string[]> = {
  a: ['href', 'target', 'rel'], img: ['src', 'alt', 'loading', 'width', 'height'], picture: [],
  video: ['src', 'poster', 'controls', 'autoplay', 'muted', 'loop'], audio: ['src', 'controls', 'autoplay', 'muted', 'loop'],
  button: ['type', 'name', 'value', 'disabled'], input: ['type', 'name', 'placeholder', 'value', 'required', 'disabled', 'readonly', 'checked', 'autocomplete', 'aria-label'],
  textarea: ['name', 'placeholder', 'rows', 'required', 'disabled', 'readonly', 'aria-label'], select: ['name', 'required', 'disabled', 'multiple', 'aria-label'],
  option: ['value', 'selected', 'disabled'], label: ['for'], form: ['action', 'method', 'autocomplete', 'novalidate'],
  ol: ['start', 'type', 'reversed'], details: ['open', 'name'], dialog: ['open'],
  iframe: ['src', 'title', 'loading', 'width', 'height', 'sandbox', 'referrerpolicy'],
  th: ['scope', 'colspan', 'rowspan'], td: ['colspan', 'rowspan'], time: ['datetime'],
  progress: ['value', 'max'], meter: ['value', 'min', 'max', 'low', 'high', 'optimum'],
};

/**
 * What a field cannot say by showing a value: that something else fills it.
 *
 * A bound prop is written by the data source at render time, so the authored
 * text in the field beside it is only a fallback — and typing there looks like
 * it does nothing. Where an instance is being edited the typed value wins over
 * the binding (WebComponentResolver::unbind), and the notice says so; on the
 * node that carries the binding itself the honest answer is to name the source
 * and offer to remove it.
 */
function BoundPropNotice({ source, wins, onUnbind }: { source: string; wins: boolean; onUnbind?: () => void }) {
  const { t } = useTranslation();
  const rt = useRichTranslation();
  return (
    <InspectorHint className="-mt-1.5 mb-2">
      {wins
        ? <>{rt('web.builder.replaces_bound_value', { source })}</>
        : <>{rt('web.builder.filled_from_at_render', { source })}{' '}
          {onUnbind && <button type="button" className="underline underline-offset-2 hover:text-[var(--color-fg)]" onClick={onUnbind}>{t('web.builder.remove_binding')}</button>}</>}
    </InspectorHint>
  );
}

/** The data source a prop path is bound to, if any. */
function boundSourceOf(node: DocumentNode, path: string): string | undefined {
  const binding = node.bindings[path];
  return isRecord(binding) && typeof binding.source === 'string' && binding.source !== '' ? binding.source : undefined;
}

/**
 * What an element shows that is not its own words: the managed form a `form`
 * renders, the website menu a `nav` draws — content of the page, so they
 * live in the Content tab.
 */
function ElementBindings({ node, current, menus, websiteId, theme, onSetProp }: {
  node: DocumentNode;
  current: HtmlElementDefinition;
  menus: Record<string, RenderableMenu> | null;
  websiteId: string | null;
  theme: TailwindTheme;
  onSetProp: (key: string, value: unknown) => void;
}) {
  if (current.behavior === 'managed_form') {
    return (
      <ManagedFormBinding
        value={String(node.props[MANAGED_FORM_PROP] ?? '')}
        websiteId={websiteId}
        onChange={(formId) => onSetProp(MANAGED_FORM_PROP, formId)}
      />
    );
  }
  if (current.behavior === 'site_menu') {
    return (
      <SiteMenuBinding
        value={String(node.props[SITE_MENU_PROP] ?? '')}
        depth={Number(node.props[SITE_MENU_DEPTH_PROP]) || 2}
        menus={menus}
        websiteId={websiteId}
        onChange={(identifier) => onSetProp(SITE_MENU_PROP, identifier)}
        onDepthChange={(depth) => onSetProp(SITE_MENU_DEPTH_PROP, depth)}
        props={node.props}
        onSetProp={onSetProp}
        theme={theme}
      />
    );
  }
  return null;
}

function SemanticElementInspector({ node, catalog, current, tagLocked = false, onSetProp, onSetProps, readValue, writeValue, boundWins, onUnbind }: {
  node: DocumentNode;
  catalog: HtmlElementDefinition[];
  current?: HtmlElementDefinition;
  /** The tag is the Component's decision when the element is seen through an instance. */
  tagLocked?: boolean;
  onSetProp: (key: string, value: unknown) => void;
  onSetProps: (props: Record<string, unknown>) => void;
  /** Text and attribute values as the canvas shows them in its language, and where they are written. */
  readValue: (path: string) => unknown;
  writeValue: (path: string, value: unknown) => void;
  /** Whether a value written here wins over a binding on the same prop. */
  boundWins: boolean;
  /** Removes the binding on one prop path — only where this node's own bindings are editable. */
  onUnbind?: (path: string) => void;
}) {
  const { t } = useTranslation();
  const attributes = isRecord(node.props.attributes) ? node.props.attributes : {};
  // A value goes where the canvas reads it; adding or removing an attribute is structure, in the authored map.
  const setAttribute = (name: string, value: unknown) => writeValue(`attributes.${name}`, value);
  const addAttribute = (name: string) => onSetProp('attributes', { ...attributes, [name]: '' });
  const removeAttribute = (name: string) => { const next = { ...attributes }; delete next[name]; onSetProp('attributes', next); };
  const primary = (PRIMARY_ATTRIBUTES[current?.tag ?? ''] ?? []).filter((name) => current?.attributes.includes(name));
  const advanced = Object.keys(attributes).filter((name) => !primary.includes(name));

  return <>
    <InspectorSection title={t('web.builder.content')} defaultOpen>
      {!tagLocked && (
        <InspectorField label={t('web.builder.tag')}>
          <Select value={String(node.props.tag ?? 'div')} onValueChange={(tag) => {
            const definition = catalog.find((item) => item.tag === tag);
            onSetProps({ tag, text: definition?.default_props.text ?? '', attributes: definition?.default_props.attributes ?? {} });
          }}>
            <SelectTrigger className="h-7 font-mono text-xs"><SelectValue /></SelectTrigger>
            <SelectContent>{catalog.map((item) => <SelectItem key={item.tag} value={item.tag}>{`<${item.tag}> ${item.label}`}</SelectItem>)}</SelectContent>
          </Select>
        </InspectorField>
      )}
      {!current?.void && <>
        <InspectorField label={t('common.text')}><Textarea rows={3} className="text-xs" value={String(readValue('text') ?? '')} onChange={(event) => writeValue('text', event.target.value)} placeholder={node.children.length ? t('web.builder.text_before_child_elements') : t('web.builder.element_content')} /></InspectorField>
        {boundSourceOf(node, 'text') && <BoundPropNotice source={boundSourceOf(node, 'text') as string} wins={boundWins} onUnbind={onUnbind && (() => onUnbind('text'))} />}
      </>}
      {primary.map((name) => <div key={name}>
        <AttributeField name={name} value={readValue(`attributes.${name}`)} boolean={current?.boolean_attributes.includes(name) ?? false} tag={current?.tag ?? ''} onChange={(value) => setAttribute(name, value)} />
        {boundSourceOf(node, `attributes.${name}`) && <BoundPropNotice source={boundSourceOf(node, `attributes.${name}`) as string} wins={boundWins} onUnbind={onUnbind && (() => onUnbind(`attributes.${name}`))} />}
      </div>)}
    </InspectorSection>
    <InspectorSection title={t('web.builder.attributes')} defaultOpen={false}>
      <InspectorHint className="mb-2">{t('web.builder.validated_global_aria_data')}</InspectorHint>
      {advanced.map((name) => <div key={name}>
        <div className="mb-1.5 flex items-end gap-1"><div className="min-w-0 flex-1"><InspectorLabel>{name}</InspectorLabel><Input className={INSPECTOR_INPUT_CLASS} value={String(readValue(`attributes.${name}`) ?? '')} onChange={(event) => setAttribute(name, event.target.value)} /></div><Button variant="ghost" size="icon-xs" className="!border-transparent shrink-0 text-[var(--color-fg-muted)] hover:text-[var(--color-danger)]" onClick={() => removeAttribute(name)} aria-label={t('web.builder.remove_name', { name })}><Trash2 className="h-3 w-3" /></Button></div>
        {boundSourceOf(node, `attributes.${name}`) && <BoundPropNotice source={boundSourceOf(node, `attributes.${name}`) as string} wins={boundWins} onUnbind={onUnbind && (() => onUnbind(`attributes.${name}`))} />}
      </div>)}
      <AddAttribute allowed={current?.attributes ?? []} existing={Object.keys(attributes)} onAdd={addAttribute} />
    </InspectorSection>
  </>;
}

function AttributeField({ name, value, boolean, tag, onChange }: { name: string; value: unknown; boolean: boolean; tag: string; onChange: (value: unknown) => void }) {
  const { t } = useTranslation();
  if (boolean) return <InspectorField label={name}><Select value={value ? 'true' : 'false'} onValueChange={(next) => onChange(next === 'true')}><SelectTrigger className="h-7 text-xs"><SelectValue /></SelectTrigger><SelectContent><SelectItem value="false">{t('common.no')}</SelectItem><SelectItem value="true">{t('common.yes')}</SelectItem></SelectContent></Select></InspectorField>;
  if (tag === 'input' && name === 'type') {
    const types = ['text', 'email', 'password', 'number', 'tel', 'url', 'search', 'date', 'datetime-local', 'time', 'month', 'week', 'color', 'range', 'checkbox', 'radio', 'file', 'hidden', 'submit', 'reset', 'button'];
    return <InspectorField label={t('web.builder.input_type')}><Select value={String(value ?? 'text')} onValueChange={onChange}><SelectTrigger className="h-7 text-xs"><SelectValue /></SelectTrigger><SelectContent>{types.map((type) => <SelectItem key={type} value={type}>{type}</SelectItem>)}</SelectContent></Select></InspectorField>;
  }
  if (name === 'target') return <InspectorField label={t('web.builder.target')}><Select value={String(value ?? '_self')} onValueChange={onChange}><SelectTrigger className="h-7 text-xs"><SelectValue /></SelectTrigger><SelectContent><SelectItem value="_self">{t('web.builder.same_frame')}</SelectItem><SelectItem value="_blank">{t('web.builder.new_tab')}</SelectItem><SelectItem value="_parent">{t('web.builder.parent_frame')}</SelectItem><SelectItem value="_top">{t('web.builder.top_frame')}</SelectItem></SelectContent></Select></InspectorField>;
  // Attributes that hold a file reference reach the one asset library
  // instead of asking the author to paste a path they have to look up.
  if (MEDIA_ATTRIBUTES.has(name)) {
    return <InspectorField label={name}><div className="flex gap-1"><Input className="h-7 min-w-0 flex-1 text-xs" value={String(value ?? '')} placeholder={t('web.builder.pick_asset_paste_url')} onChange={(event) => onChange(event.target.value)} /><AssetPickerButton onSelect={onChange} /></div></InspectorField>;
  }
  return <InspectorField label={name}><Input className="h-7 text-xs" value={String(value ?? '')} onChange={(event) => onChange(event.target.value)} /></InspectorField>;
}

/** Element attributes that name a file, and so belong to the asset library. */
const MEDIA_ATTRIBUTES = new Set(['src', 'poster', 'data-src']);

function AddAttribute({ allowed, existing, onAdd }: { allowed: string[]; existing: string[]; onAdd: (name: string) => void }) {
  const { t } = useTranslation();
  const [name, setName] = useState('');
  const available = allowed.filter((item) => !existing.includes(item));
  const validCustom = /^(aria|data)-[a-z0-9_.:-]+$/.test(name);
  const valid = available.includes(name) || validCustom;
  return <div className="space-y-1"><div className="flex gap-1"><Select value={available.includes(name) ? name : ''} onValueChange={setName}><SelectTrigger className="h-7 min-w-0 flex-1 text-xs"><SelectValue placeholder={t('web.builder.choose_attribute')} /></SelectTrigger><SelectContent>{available.map((item) => <SelectItem key={item} value={item}>{item}</SelectItem>)}</SelectContent></Select><Button type="button" variant="outline" size="xs" disabled={!valid || existing.includes(name)} onClick={() => { onAdd(name); setName(''); }}><Plus className="h-3.5 w-3.5" />{t('common.add')}</Button></div><Input className={`${INSPECTOR_INPUT_CLASS} font-mono`} value={available.includes(name) ? '' : name} placeholder={t('web.builder.aria_label_data_name')} onChange={(event) => setName(event.target.value.toLowerCase())} aria-invalid={!!name && !valid} /></div>;
}

// ── Bindings editor ───────────────────────────────────────────

function BindingsEditor({ node, sourceSuggestions, onChange }: {
  node: DocumentNode;
  sourceSuggestions: string[];
  onChange: (bindings: Record<string, unknown>) => void;
}) {
  const { t } = useTranslation();
  const bindings = node.bindings;
  const rows = Object.entries(bindings).filter((entry): entry is [string, Record<string, unknown> & { source: string }] => (
    entry[0] !== '$repeat' && isRecord(entry[1]) && typeof entry[1].source === 'string'
  ));

  const updateRow = (target: string, nextTarget: string, source: string) => {
    if (!nextTarget.trim()) return;
    if (target !== nextTarget && Object.prototype.hasOwnProperty.call(bindings, nextTarget)) return;
    const next = { ...bindings };
    const current = isRecord(next[target]) ? next[target] : {};
    if (target !== nextTarget) delete next[target];
    next[nextTarget] = { ...current, source };
    onChange(next);
  };

  const addRow = () => {
    let index = 1;
    let target = node.type === 'element' ? 'text' : 'property';
    while (Object.prototype.hasOwnProperty.call(bindings, target)) target = `property_${++index}`;
    onChange({ ...bindings, [target]: { source: '' } });
  };

  return (
    <div className="space-y-2">
      <div className="flex items-center justify-between">
        <InspectorHint>{t('web.builder.runtime_data_sources_bound')}</InspectorHint>
        <Button variant="ghost" size="xs" onClick={addRow}>
          <Plus className="h-3.5 w-3.5" />{t('common.add')}
        </Button>
      </div>
      {rows.map(([target, config]) => (
        <BindingRow key={target} target={target} source={config.source} suggestions={sourceSuggestions} currentValue={node.props[target]} onUpdate={updateRow} onRemove={() => { const next = { ...bindings }; delete next[target]; onChange(next); }} />
      ))}
      {rows.length === 0 && <BuilderEmptyState compact title={t('web.builder.no_bindings')} description={t('web.builder.add_fill_property_page')} />}
      <BindingJsonEditor bindings={bindings} onChange={onChange} />
    </div>
  );
}

function BindingRow({ target, source, suggestions, currentValue, onUpdate, onRemove }: {
  target: string; source: string; currentValue: unknown;
  suggestions: string[];
  onUpdate: (target: string, nextTarget: string, source: string) => void; onRemove: () => void;
}) {
  const { t } = useTranslation();
  const [targetDraft, setTargetDraft] = useState(target);
  useEffect(() => setTargetDraft(target), [target]);
  return (
    <div className="space-y-1 rounded-[var(--radius-md)] border border-[var(--color-border-subtle)] p-2">
      <div className="flex items-end gap-1">
        <div className="min-w-0 flex-1">
          <InspectorLabel>{t('web.builder.property')}</InspectorLabel>
          <Input className={`${INSPECTOR_INPUT_CLASS} font-mono`} value={targetDraft} onChange={(event) => setTargetDraft(event.target.value)} onBlur={() => { if (targetDraft.trim()) onUpdate(target, targetDraft.trim(), source); else setTargetDraft(target); }} />
        </div>
        <Button variant="ghost" size="icon-xs" aria-label={t('web.builder.remove_target_binding', { target })} className="!border-transparent shrink-0 text-[var(--color-fg-muted)] hover:text-[var(--color-danger)]" onClick={onRemove}><Trash2 className="h-3 w-3" /></Button>
      </div>
      <div>
        <InspectorLabel>{t('web.builder.source_path')}</InspectorLabel>
        {suggestions.length ? <NativeSelect aria-label={t('web.builder.source_path')} value={source} onChange={(event) => onUpdate(target, target, event.target.value)}><option value="">{t('web.builder.select_field')}</option>{suggestions.map((item) => <option key={item} value={item}>{item}</option>)}</NativeSelect> : <Input className={`${INSPECTOR_INPUT_CLASS} font-mono`} placeholder="page.title" value={source} onChange={(event) => onUpdate(target, target, event.target.value)} />}
      </div>
      <p className="truncate text-2xs text-[var(--color-fg-muted)]" title={displayBindingValue(currentValue)}>{t('web.builder.current_value', { value: displayBindingValue(currentValue) })}</p>
    </div>
  );
}

function BindingJsonEditor({ bindings, onChange }: { bindings: Record<string, unknown>; onChange: (bindings: Record<string, unknown>) => void }) {
  const { t } = useTranslation();
  const [draft, setDraft] = useState(() => JSON.stringify(bindings, null, 2));
  const [error, setError] = useState<string | null>(null);
  useEffect(() => { setDraft(JSON.stringify(bindings, null, 2)); setError(null); }, [bindings]);

  const parse = (value: string): Record<string, unknown> | null => {
    try {
      const parsed: unknown = JSON.parse(value);
      if (!isRecord(parsed)) { setError(t('web.builder.must_be_json_object')); return null; }
      setError(null);
      return parsed;
    } catch (reason) {
      setError(errorMessage(reason, t, { fallback: 'web.builder.invalid_json' }));
      return null;
    }
  };

  return (
    <InspectorSection nested title={t('web.builder.advanced_json')} persistKey="bindings-json">
      <Textarea className="min-h-24 font-mono text-xs" aria-invalid={!!error} value={draft} onChange={(event) => { setDraft(event.target.value); parse(event.target.value); }} />
      {error && <InspectorHint tone="error">{error}</InspectorHint>}
      <Button variant="outline" size="xs" disabled={!!error} onClick={() => { const parsed = parse(draft); if (parsed) onChange(parsed); }}>{t('common.apply')}</Button>
    </InspectorSection>
  );
}

function displayBindingValue(value: unknown): string {
  if (value === undefined) return 'not set';
  if (typeof value === 'string') return value || '(empty)';
  try { return JSON.stringify(value); } catch { return String(value); }
}

// ── Array prop editor ─────────────────────────────────────────

interface ArrayPropEditorProps {
  items: unknown[];
  schema: { label?: string; items?: Array<{ key: string; label: string; type: string }> };
  onChange: (items: unknown[]) => void;
}

function ArrayPropEditor({ items, schema, onChange }: ArrayPropEditorProps) {
  const { t } = useTranslation();
  const fields = schema.items ?? [];

  const addItem = () => {
    if (fields.length === 0) { onChange([...items, '']); return; }
    const newItem: Record<string, unknown> = {};
    for (const field of fields) newItem[field.key] = '';
    onChange([...items, newItem]);
  };

  const removeItem = (index: number) => { onChange(items.filter((_, i) => i !== index)); };

  const updateItem = (index: number, key: string, value: string) => {
    onChange(items.map((item, i) => i === index ? { ...(isRecord(item) ? item : {}), [key]: value } : item));
  };

  const updatePrimitive = (index: number, value: string) => {
    onChange(items.map((item, i) => i === index ? value : item));
  };

  return (
    <div className="space-y-1.5">
      {items.map((item, index) => (
        <div key={index} className="relative rounded-[var(--radius-md)] border border-[var(--color-border-subtle)] p-1.5 pr-8">
          <Button variant="ghost" size="icon-xs" onClick={() => removeItem(index)} className="!border-transparent absolute right-0.5 top-0.5 text-[var(--color-fg-muted)] hover:text-[var(--color-danger)]" aria-label={t('web.builder.remove_item')}><Trash2 className="h-3 w-3" /></Button>
          {fields.length === 0 ? (
            <Input className={INSPECTOR_INPUT_CLASS} value={String(item ?? '')} onChange={(e) => updatePrimitive(index, e.target.value)} />
          ) : fields.map((field) => (
            <div key={field.key}>
              <InspectorLabel>{field.label}</InspectorLabel>
              <Input className={INSPECTOR_INPUT_CLASS} value={String(isRecord(item) ? item[field.key] ?? '' : '')} onChange={(e) => updateItem(index, field.key, e.target.value)} />
            </div>
          ))}
        </div>
      ))}
      <Button variant="outline" size="xs" className="w-full" onClick={addItem}>
        <Plus className="h-3.5 w-3.5" />{t('common.add')}
      </Button>
    </div>
  );
}

// ── Utilities ─────────────────────────────────────────────────

function isRecord(value: unknown): value is Record<string, unknown> {
  return !!value && typeof value === 'object' && !Array.isArray(value);
}


const CONTAINER_NODE_TYPES = new Set(['page', 'section', 'container', 'stack', 'grid', 'card', 'carousel', 'testimonial', 'pricing', 'cta', 'stats', 'logo-cloud', 'form']);
const CONTAINER_TAGS = new Set(['body', 'main', 'section', 'article', 'aside', 'header', 'footer', 'nav', 'div', 'form', 'fieldset', 'figure', 'picture', 'ul', 'ol', 'dl', 'table', 'thead', 'tbody', 'tfoot', 'tr', 'details', 'dialog']);
const TYPOGRAPHY_NODE_TYPES = new Set(['heading', 'text', 'link', 'list', 'button', 'testimonial', 'pricing', 'cta', 'stats', 'form']);
const TYPOGRAPHY_TAGS = new Set(['h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'p', 'span', 'a', 'li', 'dt', 'dd', 'button', 'label', 'input', 'textarea', 'select', 'option', 'blockquote', 'figcaption', 'caption', 'th', 'td', 'code', 'pre', 'time', 'summary', 'legend']);
const DEFAULT_DISPLAY: Record<string, string> = { stack: 'flex', grid: 'grid', carousel: 'flex', 'logo-cloud': 'flex', stats: 'grid', icon: 'inline-flex' };

/**
 * The Inspector only shows flex or grid controls when the node actually lays
 * out that way, so `display` and `position` are read back out of the classes
 * rather than from a parallel style map.
 */
function nodeClassContext(node: DocumentNode, semanticDefinition: HtmlElementDefinition | undefined, classList: ClassList, device: (typeof TAILWIND_DEVICES)[number]): FieldContext {
  const tag = node.type === 'element' ? String(node.props.tag ?? '').toLowerCase() : undefined;
  const displayUtility = classList.effectiveForDevice('display', device);
  const positionUtility = classList.effectiveForDevice('position', device);
  const display = displayUtility?.utility.declarations.display ?? DEFAULT_DISPLAY[node.type] ?? '';
  const position = positionUtility?.utility.declarations.position ?? 'static';
  return {
    nodeType: node.type,
    tag,
    // An instance's classes style its master's root — a section, a card.
    isContainer: node.type === 'component_instance' || node.children.length > 0 || CONTAINER_NODE_TYPES.has(node.type) || !!tag && CONTAINER_TAGS.has(tag) || semanticDefinition?.category === 'structure',
    isTypography: TYPOGRAPHY_NODE_TYPES.has(node.type) || !!tag && TYPOGRAPHY_TAGS.has(tag) || semanticDefinition?.category === 'typography',
    isMedia: node.type === 'image' || node.type === 'video' || tag === 'img' || tag === 'video',
    display,
    position,
  };
}




function schemaBindingSources(schema: ComponentPropSchema, prefix: string): string[] {
  if (schema.type === 'object') return (schema.properties ?? []).flatMap((property) => schemaBindingSources(property, `${prefix}.${property.name}`));
  return [prefix];
}

function schemaArraySources(schema: ComponentPropSchema, prefix: string): string[] {
  if (schema.type !== 'object') return [];
  return (schema.properties ?? []).flatMap((property) => property.type === 'array'
    ? [`${prefix}.${property.name}`]
    : schemaArraySources(property, `${prefix}.${property.name}`));
}

function repeatItemSchema(props: ComponentPublicProp[], path: DocumentNode[]): ComponentPropSchema | null {
  let current: ComponentPropSchema | null = null;
  for (const node of path) {
    const repeat = isRecord(node.bindings.$repeat) ? node.bindings.$repeat : null;
    if (!repeat || typeof repeat.source !== 'string') continue;
    if (repeat.source.startsWith('component.')) {
      const definition = props.find((prop) => `component.${prop.name}` === repeat.source);
      current = definition?.type === 'array' ? definition.items ?? { type: 'string' } : null;
      continue;
    }
    if (repeat.source.startsWith('item.') && current) {
      const field = schemaAtPath(current, repeat.source.slice(5).split('.'));
      current = field?.type === 'array' ? field.items ?? { type: 'string' } : null;
    }
  }
  return current;
}

function schemaAtPath(schema: ComponentPropSchema, segments: string[]): ComponentPropSchema | null {
  let current = schema;
  for (const segment of segments) {
    if (current.type !== 'object') return null;
    const next = (current.properties ?? []).find((property) => property.name === segment);
    if (!next) return null;
    current = next;
  }
  return current;
}

