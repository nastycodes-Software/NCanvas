import { useMemo, useState } from 'react';
import { AlertTriangle, Copy, ExternalLink, Layers, PenLine, Plus, RotateCcw, Trash2 } from 'lucide-react';

import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

import type { DocumentNode, HtmlElementDefinition, PageDocument } from '../../lib/document/types';
import {
  DEFAULT_VARIANT_ID, nodeLabel, overriddenNodeIds,
  readPropPath, suggestedVariantId, uniqueVariantName,
} from '../../lib/document/componentAuthoring';
import type { ComponentPublicProp, ComponentSlot, ComponentUsage, ComponentVariant } from '../../lib/webApi';
import { ComponentPropSchemaEditor, ComponentPropValueEditor, defaultValue } from './ComponentPropEditor';
import { publicPropRole } from '../../lib/document/contentModel';
import { NativeSelect } from '../layout/ImmersiveChrome';
import { BuilderEmptyState } from './BuilderChrome';
import { InspectorField, InspectorLabel, InspectorSection } from './InspectorSection';
import { INSPECTOR_INPUT_CLASS } from './ValueControls';
import { useTranslation } from '@/i18n/I18nProvider';

interface ComponentDefinitionPanelProps {
  document: PageDocument | null;
  catalog: HtmlElementDefinition[];
  props: ComponentPublicProp[];
  slots: ComponentSlot[];
  variants: ComponentVariant[];
  activeVariantId: string;
  usages: ComponentUsage[];
  usagesError: string | null;
  onProps: (props: ComponentPublicProp[]) => void;
  onSlots: (slots: ComponentSlot[]) => void;
  onVariants: (variants: ComponentVariant[]) => void;
  onActiveVariant: (variantId: string) => void;
  onSelectNode: (nodeId: string) => void;
}

/**
 * The Component's public contract: what instances can change, where they can
 * put content, and which controlled looks exist.
 *
 * Everything here is authored by pointing at the canvas — a prop is exposed
 * from the element that owns the value, a slot is declared on the container
 * that will hold the content, and a variant records the differences you make
 * while it is active. This panel names and arranges those decisions; it never
 * asks anyone to type a node identity.
 */
export function ComponentDefinitionPanel({
  document, catalog, props, slots, variants, activeVariantId, usages, usagesError,
  onProps, onSlots, onVariants, onActiveVariant, onSelectNode,
}: ComponentDefinitionPanelProps) {
  const { t } = useTranslation();
  const root = document?.root ?? null;
  const nodes = useMemo(() => {
    const map = new Map<string, DocumentNode>();
    const walk = (node: DocumentNode) => { map.set(node.id, node); node.children.forEach(walk); };
    if (root) walk(root);
    return map;
  }, [root]);

  const describe = (nodeId: string): string => {
    const node = nodes.get(nodeId);
    if (!node) return t('web.components.builder.removed_element');
    return nodeLabel(node, catalog.find((item) => item.tag === node.props.tag));
  };

  return (
    <div className="flex flex-col">
      <VariantsSection
        variants={variants}
        activeVariantId={activeVariantId}
        describe={describe}
        onVariants={onVariants}
        onActiveVariant={onActiveVariant}
        onSelectNode={onSelectNode}
      />
      <PropsSection props={props} nodes={nodes} describe={describe} usageCount={usages.length} onProps={onProps} onSelectNode={onSelectNode} />
      <SlotsSection slots={slots} nodes={nodes} describe={describe} onSlots={onSlots} onSelectNode={onSelectNode} />
      <UsageSection usages={usages} error={usagesError} />
    </div>
  );
}

// ── Variants ────────────────────────────────────────────────

function VariantsSection({ variants, activeVariantId, describe, onVariants, onActiveVariant, onSelectNode }: {
  variants: ComponentVariant[];
  activeVariantId: string;
  describe: (nodeId: string) => string;
  onVariants: (variants: ComponentVariant[]) => void;
  onActiveVariant: (variantId: string) => void;
  onSelectNode: (nodeId: string) => void;
}) {
  const { t } = useTranslation();
  const [expandedId, setExpandedId] = useState<string | null>(null);

  const addVariant = () => {
    const name = uniqueVariantName(variants, 'New variant');
    const variant: ComponentVariant = { id: suggestedVariantId(variants, name), name, node_overrides: {} };
    onVariants([...variants, variant]);
    onActiveVariant(variant.id);
  };

  const duplicate = (variant: ComponentVariant) => {
    const name = uniqueVariantName(variants, `${variant.name} copy`);
    const copy: ComponentVariant = { id: suggestedVariantId(variants, name), name, node_overrides: structuredClone(variant.node_overrides) };
    onVariants([...variants, copy]);
    onActiveVariant(copy.id);
  };

  const remove = (variant: ComponentVariant) => {
    onVariants(variants.filter((item) => item.id !== variant.id));
    if (activeVariantId === variant.id) onActiveVariant(DEFAULT_VARIANT_ID);
  };

  return (
    <InspectorSection
      title={t('web.components.builder.variants_count', { count: variants.length })}
      defaultOpen
      persistKey="component-variants"
      action={<IconAction label={t('web.components.builder.add_variant')} onClick={addVariant} />}
    >
      <p className="text-2xs leading-relaxed text-[var(--color-fg-muted)]">
        {t('web.components.builder.variants_share_component_rsquo')}
      </p>
      <div className="space-y-1.5">
        {variants.map((variant) => {
          const active = variant.id === activeVariantId;
          const changed = overriddenNodeIds(variant.node_overrides);
          const isDefault = variant.id === DEFAULT_VARIANT_ID;
          return (
            <div key={variant.id} className={`rounded-[var(--radius-md)] border ${active ? 'border-[var(--color-accent)] bg-[var(--color-accent)]/5' : 'border-[var(--color-border-subtle)]'}`}>
              <div className="flex items-center gap-1.5 px-2 py-1.5">
                <Button
                  type="button"
                  variant={active ? 'secondary' : 'ghost'}
                  size="icon-xs"
                  className="shrink-0"
                  aria-pressed={active}
                  aria-label={t('web.components.builder.author_name', { name: variant.name })}
                  title={active ? t('web.components.builder.being_authored_canvas') : t('web.components.builder.author_name_canvas', { name: variant.name })}
                  onClick={() => onActiveVariant(variant.id)}
                >
                  <PenLine className="h-3 w-3" />
                </Button>
                <Input
                  aria-label={`${variant.name} name`}
                  className={`${INSPECTOR_INPUT_CLASS} min-w-0 flex-1`}
                  value={variant.name}
                  disabled={isDefault}
                  onChange={(event) => onVariants(variants.map((item) => item.id === variant.id ? { ...item, name: event.target.value } : item))}
                />
                <button
                  type="button"
                  className="mono-label shrink-0 whitespace-nowrap text-[var(--color-fg-muted)] hover:text-[var(--color-fg)]"
                  aria-expanded={expandedId === variant.id}
                  onClick={() => setExpandedId(expandedId === variant.id ? null : variant.id)}
                >
                  {changed.length === 0 ? t('web.components.builder.no_changes') : `${changed.length} change${changed.length === 1 ? '' : 's'}`}
                </button>
                <IconAction label={t('web.components.builder.duplicate_name', { name: variant.name })} icon={Copy} onClick={() => duplicate(variant)} />
                {!isDefault && <IconAction label={t('web.components.builder.delete_name', { name: variant.name })} icon={Trash2} destructive onClick={() => remove(variant)} />}
              </div>
              {expandedId === variant.id && (
                <div className="space-y-1 border-t border-[var(--color-border-subtle)] px-2 py-1.5">
                  {changed.length === 0 ? (
                    <p className="text-2xs text-[var(--color-fg-muted)]">
                      {isDefault ? t('web.components.builder.default_variant_component_authored') : t('web.components.builder.select_variant_change_values')}
                    </p>
                  ) : changed.map((nodeId) => (
                    <div key={nodeId} className="flex items-center gap-1">
                      <button type="button" className="min-w-0 flex-1 truncate text-left text-2xs text-[var(--color-fg)] hover:text-[var(--color-accent-text)]" onClick={() => onSelectNode(nodeId)}>
                        {describe(nodeId)}
                      </button>
                      <IconAction
                        label={t('web.components.builder.reset_value', { value: describe(nodeId) })}
                        icon={RotateCcw}
                        onClick={() => onVariants(variants.map((item) => {
                          if (item.id !== variant.id) return item;
                          const overrides = { ...item.node_overrides };
                          delete overrides[nodeId];
                          return { ...item, node_overrides: overrides };
                        }))}
                      />
                    </div>
                  ))}
                </div>
              )}
            </div>
          );
        })}
      </div>
    </InspectorSection>
  );
}

// ── Public props ────────────────────────────────────────────

function PropsSection({ props, nodes, describe, usageCount, onProps, onSelectNode }: {
  props: ComponentPublicProp[];
  nodes: Map<string, DocumentNode>;
  describe: (nodeId: string) => string;
  usageCount: number;
  onProps: (props: ComponentPublicProp[]) => void;
  onSelectNode: (nodeId: string) => void;
}) {
  const { t } = useTranslation();
  const [expanded, setExpanded] = useState<string | null>(null);

  return (
    <InspectorSection title={t('web.components.builder.public_props_count', { count: props.length })} defaultOpen persistKey="component-props">
      {props.length === 0 ? (
        <EmptyHint title={t('web.components.builder.nothing_configurable')}>{t('web.components.builder.select_element_canvas_use')}</EmptyHint>
      ) : (
        <div className="space-y-1.5">
          {props.map((prop) => {
            const open = expanded === prop.name;
            return (
              <div key={prop.name} className="rounded-[var(--radius-md)] border border-[var(--color-border-subtle)]">
                <div className="flex items-center gap-1.5 px-2 py-1.5">
                  <button type="button" className="min-w-0 flex-1 text-left" onClick={() => setExpanded(open ? null : prop.name)}>
                    <span className="block truncate text-xs font-medium">{prop.label || prop.name}</span>
                    <span className="block truncate text-2xs text-[var(--color-fg-muted)]">
                      {prop.type} · {prop.targets.map((target) => describe(target.node_id)).join(', ') || t('web.components.builder.no_target')}
                    </span>
                  </button>
                  <IconAction
                    label={t('web.components.builder.remove_value', { value: prop.label || prop.name })}
                    icon={Trash2}
                    destructive
                    onClick={() => onProps(props.filter((item) => item.name !== prop.name))}
                  />
                </div>
                {open && (
                  <div className="space-y-2 border-t border-[var(--color-border-subtle)] px-2 py-2">
                    <InspectorField label={t('common.name')}>
                      <Input
                        className={`${INSPECTOR_INPUT_CLASS} font-mono`}
                        value={prop.name}
                        onChange={(event) => {
                          const name = event.target.value;
                          setExpanded(name);
                          onProps(props.map((item) => item.name === prop.name ? { ...item, name } : item));
                        }}
                      />
                    </InspectorField>
                    {usageCount > 0 && (
                      <p className="flex items-start gap-1 text-2xs leading-relaxed text-[var(--color-fg-muted)]">
                        <AlertTriangle className="mt-0.5 h-3 w-3 shrink-0" />
                        {t('web.components.builder.rename_prop_usages_fall_back', { count: usageCount })}
                      </p>
                    )}
                    <ComponentPropSchemaEditor
                      schema={prop}
                      showDefault={false}
                      onChange={(schema) => onProps(props.map((item) => item.name === prop.name ? { ...item, ...schema, name: item.name, targets: item.targets } : item))}
                    />
                    <InspectorField label={t('web.components.builder.editable')}>
                      <NativeSelect
                        aria-label={t('web.components.builder.editable')}
                        value={prop.role ?? ''}
                        title={t('web.components.builder.content_mode_shows_editors')}
                        onChange={(event) => {
                          const role = event.target.value === 'content' || event.target.value === 'design' ? event.target.value : undefined;
                          onProps(props.map((item) => {
                            if (item.name !== prop.name) return item;
                            const next = { ...item };
                            if (role) next.role = role; else delete next.role;
                            return next;
                          }));
                        }}
                      >
                        <option value="">{t('web.components.builder.automatic_mode', { mode: publicPropRole(prop) === 'content' ? t('web.components.builder.content_mode') : t('web.components.builder.design_mode') })}</option>
                        <option value="content">{t('web.components.builder.content_mode')}</option>
                        <option value="design">{t('web.components.builder.design_mode')}</option>
                      </NativeSelect>
                    </InspectorField>
                    <div>
                      <InspectorLabel>{t('web.components.builder.applies')}</InspectorLabel>
                      <div className="mt-1 space-y-1">
                        {prop.targets.map((target, index) => (
                          <div key={`${target.node_id}:${target.prop}`} className="flex items-center gap-1 rounded bg-[var(--color-surface)] px-1.5 py-1">
                            <button
                              type="button"
                              className="min-w-0 flex-1 truncate text-left text-2xs hover:text-[var(--color-accent-text)]"
                              onClick={() => onSelectNode(target.node_id)}
                              title={String(readPropPath(nodes.get(target.node_id)?.props ?? {}, target.prop) ?? '')}
                            >
                              {describe(target.node_id)} · {target.prop === 'text' ? 'text' : target.prop.replace('attributes.', '')}
                            </button>
                            <IconAction
                              label={t('web.components.builder.remove_target')}
                              icon={Trash2}
                              destructive
                              onClick={() => onProps(props.map((item) => item.name === prop.name
                                ? { ...item, targets: item.targets.filter((_, i) => i !== index) }
                                : item))}
                            />
                          </div>
                        ))}
                        {prop.targets.length === 0 && (
                          <p className="text-2xs text-[var(--color-danger)]">{t('web.components.builder.prop_no_target_dropped')}</p>
                        )}
                      </div>
                    </div>
                    <div>
                      <InspectorLabel>{t('web.components.builder.fallback_value')}</InspectorLabel>
                      <p className="mb-1 text-2xs leading-relaxed text-[var(--color-fg-muted)]">
                        {t('web.components.builder.instances_do_not_set')}
                      </p>
                      <ComponentPropValueEditor
                        schema={prop}
                        value={prop.default ?? defaultValue(prop)}
                        onChange={(value) => onProps(props.map((item) => item.name === prop.name ? { ...item, default: value } : item))}
                      />
                    </div>
                  </div>
                )}
              </div>
            );
          })}
        </div>
      )}
      {props.length > 0 && duplicateNames(props).length > 0 && (
        <p className="flex items-start gap-1 text-2xs text-[var(--color-danger)]">
          <AlertTriangle className="mt-0.5 h-3 w-3 shrink-0" /> {t('web.components.builder.duplicate_prop_name', { names: duplicateNames(props).join(', ') })}
        </p>
      )}
    </InspectorSection>
  );
}

function duplicateNames(props: ComponentPublicProp[]): string[] {
  const seen = new Set<string>();
  const duplicates = new Set<string>();
  for (const prop of props) {
    if (seen.has(prop.name)) duplicates.add(prop.name);
    seen.add(prop.name);
  }
  return [...duplicates];
}

// ── Slots ───────────────────────────────────────────────────

function SlotsSection({ slots, nodes, describe, onSlots, onSelectNode }: {
  slots: ComponentSlot[];
  nodes: Map<string, DocumentNode>;
  describe: (nodeId: string) => string;
  onSlots: (slots: ComponentSlot[]) => void;
  onSelectNode: (nodeId: string) => void;
}) {
  const { t } = useTranslation();
  return (
    <InspectorSection title={t('web.components.builder.slots_count', { count: slots.length })} defaultOpen={slots.length > 0} persistKey="component-slots">
      {slots.length === 0 ? (
        <EmptyHint title={t('web.components.builder.no_slots')}>{t('web.components.builder.slots_let_whoever_uses')}</EmptyHint>
      ) : (
        <div className="space-y-1.5">
          {slots.map((slot) => (
            <div key={slot.id} className="rounded-[var(--radius-md)] border border-[var(--color-border-subtle)] px-2 py-1.5">
              <div className="flex items-center gap-1.5">
                <Input
                  aria-label={`${slot.name} name`}
                  className={`${INSPECTOR_INPUT_CLASS} min-w-0 flex-1`}
                  value={slot.name}
                  onChange={(event) => onSlots(slots.map((item) => item.id === slot.id ? { ...item, name: event.target.value } : item))}
                />
                <IconAction label={t('web.components.builder.remove_name', { name: slot.name })} icon={Trash2} destructive onClick={() => onSlots(slots.filter((item) => item.id !== slot.id))} />
              </div>
              <button
                type="button"
                className="mt-1 block max-w-full truncate text-left text-2xs text-[var(--color-fg-muted)] hover:text-[var(--color-accent-text)]"
                onClick={() => onSelectNode(slot.target_node_id)}
              >
                {t('web.components.builder.fills_target', { target: describe(slot.target_node_id) })}
                {(nodes.get(slot.target_node_id)?.children.length ?? 0) > 0 ? t('web.components.builder.fallback_content') : ''}
              </button>
            </div>
          ))}
        </div>
      )}
    </InspectorSection>
  );
}

// ── Usage ───────────────────────────────────────────────────

const USAGE_LABELS: Record<string, string> = {
  component: 'web.components.usage.component',
  template: 'web.components.usage.template',
  page: 'web.components.usage.page',
  published_page: 'web.components.usage.published_page',
  content: 'web.components.usage.content',
};

function UsageSection({ usages, error }: { usages: ComponentUsage[]; error: string | null }) {
  const { t } = useTranslation();
  return (
    <InspectorSection title={t('web.components.builder.used_count', { count: usages.length })} persistKey="component-usage">
      {error ? (
        <p className="text-2xs text-[var(--color-fg-muted)]">{error}</p>
      ) : usages.length === 0 ? (
        <EmptyHint title={t('web.components.builder.not_used_anywhere')}>{t('web.components.builder.add_page_another_component')}</EmptyHint>
      ) : (
        <div className="space-y-1">
          {usages.map((usage) => (
            <div key={`${usage.type}:${usage.id}`} className="flex items-center gap-1.5 rounded bg-[var(--color-surface)] px-2 py-1">
              {usage.type === 'component' ? <Layers className="h-3 w-3 shrink-0 text-[var(--color-accent-text)]" /> : <ExternalLink className="h-3 w-3 shrink-0 text-[var(--color-fg-muted)]" />}
              <span className="min-w-0 flex-1 truncate text-2xs">{usage.name}</span>
              <span className="shrink-0 text-2xs text-[var(--color-fg-muted)]">{USAGE_LABELS[usage.type] ? t(USAGE_LABELS[usage.type]) : usage.type}</span>
            </div>
          ))}
          <p className="pt-1 text-2xs leading-relaxed text-[var(--color-fg-muted)]">
            {t('web.components.builder.saved_changes_reach_drafts')}
          </p>
        </div>
      )}
    </InspectorSection>
  );
}

// ── Shared bits ─────────────────────────────────────────────

function EmptyHint({ title, children }: { title: string; children: string }) {
  return <BuilderEmptyState compact title={title} description={children} />;
}

function IconAction({ label, icon: Icon = Plus, destructive, onClick }: {
  label: string;
  icon?: typeof Plus;
  destructive?: boolean;
  onClick: () => void;
}) {
  return (
    <Button
      type="button"
      variant="ghost"
      size="icon-xs"
      aria-label={label}
      title={label}
      className={`shrink-0 ${destructive ? 'text-[var(--color-fg-muted)] hover:text-[var(--color-danger)]' : ''}`}
      onClick={onClick}
    >
      <Icon className="h-3 w-3" />
    </Button>
  );
}

