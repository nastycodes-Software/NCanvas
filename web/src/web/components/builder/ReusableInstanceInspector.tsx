import { useMemo } from 'react';
import { Blocks, PanelBottomOpen, Plus, RotateCcw } from 'lucide-react';

import { Button } from '@/components/ui/button';

import type { ComponentInstanceProps, WebComponent } from '../../lib/webApi';
import type { DocumentNode, HtmlElementDefinition } from '../../lib/document/types';
import type { TailwindTheme } from '../../lib/tailwind/theme';
import { instanceInheritedFragment } from '../../lib/document/componentResolver';
import { clearOverride, nodeLabel, overriddenNodeIds, type OverrideMap } from '../../lib/document/componentAuthoring';
import { NativeSelect } from '../layout/ImmersiveChrome';
import { InspectorSection, InspectorField } from './InspectorSection';
import { ComponentPropValueEditor, defaultValue } from './ComponentPropEditor';
import { PANEL_ROW } from './BuilderChrome';
import { publicPropRole } from '../../lib/document/contentModel';
import { useTranslation } from '@/i18n/I18nProvider';
import { unresolvedComponentWording } from '../../lib/i18n';

interface ReusableInstanceInspectorProps {
  node: DocumentNode;
  component?: WebComponent;
  availableComponents: WebComponent[];
  elementCatalog?: HtmlElementDefinition[];
  onChange: (props: ComponentInstanceProps) => void;
  /** Select one of the Component's parts on the canvas, by its master node id. */
  onSelectPart: (authoredId: string) => void;
  /** Select a slot's region on the canvas so the libraries add into it. */
  onAddToSlot: (slotId: string) => void;
  canAddToSlots: boolean;
  /** The theme the canvas renders with, so the inherited parts read as the canvas resolved them. */
  classTheme?: TailwindTheme;
  /**
   * The instance's words and pictures are edited above this panel (the
   * Content tab's fields), so its content props are left out here.
   */
  contentAbove?: boolean;
}

/**
 * The instance side of the Component contract.
 *
 * An instance inherits everything from its master and may change only what the
 * Component deliberately allows: its variant, its public props, and the
 * content in its slots. Every one of those is stored as a difference, so a
 * later master change still reaches everything this instance did not touch.
 *
 * Its parts are not edited here. Each one is a node on the canvas and a row in
 * Layers; this panel only lists what was changed and points at it — one
 * selection, one inspector, wherever a part is reached from.
 */
export function ReusableInstanceInspector({
  node, component, availableComponents, elementCatalog = [], onChange, onSelectPart, onAddToSlot, canAddToSlots, classTheme, contentAbove = false,
}: ReusableInstanceInspectorProps) {
  const { t } = useTranslation();
  const values = node.props as unknown as ComponentInstanceProps;
  const overrides = (values.local_overrides ?? {}) as OverrideMap;
  const update = (partial: Partial<ComponentInstanceProps>) => onChange({ ...values, ...partial });

  const inherited = useMemo(
    () => component ? instanceInheritedFragment(node, availableComponents, unresolvedComponentWording(t), classTheme) : null,
    [availableComponents, classTheme, component, node, t],
  );

  if (!component) {
    return (
      <div className="p-4">
        <div className="rounded-[var(--radius-md)] border border-[var(--color-danger)]/40 bg-[var(--color-error-subtle)] p-3 text-xs leading-relaxed">
          <p className="font-semibold text-[var(--color-danger)]">{t('web.components.component_unavailable')}</p>
          <p className="mt-1 text-[var(--color-fg-muted)]">
            {t('web.components.instance_points_component_missing')}
          </p>
        </div>
      </div>
    );
  }

  const shownProps = contentAbove ? component.public_props.filter((prop) => publicPropRole(prop) !== 'content') : component.public_props;

  const changedParts = overriddenNodeIds(overrides)
    .map((id) => ({ id, node: inherited ? findById(inherited, id) : null }))
    .filter((entry): entry is { id: string; node: DocumentNode } => entry.node !== null);

  return (
    <div className="flex flex-col">
      {component.variants.length > 1 && (
        <InspectorSection title={t('web.components.variant')} defaultOpen>
          <InspectorField label={t('common.active')}>
            <NativeSelect
              aria-label={t('web.components.active_variant')}
              value={values.variant_id ?? 'default'}
              onChange={(event) => update({ variant_id: event.target.value })}
            >
              {component.variants.map((variant) => (
                <option key={variant.id} value={variant.id}>{variant.name}</option>
              ))}
            </NativeSelect>
          </InspectorField>
        </InspectorSection>
      )}

      {shownProps.length > 0 && (
        <InspectorSection title={contentAbove ? t('web.components.options') : t('web.components.props')} defaultOpen>
          {shownProps.map((definition) => {
            const set = Object.prototype.hasOwnProperty.call(values.public_props ?? {}, definition.name);
            // Unset props show what the Component currently says, not a copy
            // made when the prop was exposed.
            const inheritedValue = inherited ? readTargetValue(inherited, definition) : undefined;
            return (
              <InspectorField key={definition.name} label={definition.label || definition.name}>
                <ComponentPropValueEditor
                  schema={definition}
                  value={set
                    ? values.public_props[definition.name]
                    : inheritedValue ?? definition.default ?? defaultValue(definition)}
                  onChange={(value) => update({ public_props: { ...(values.public_props ?? {}), [definition.name]: value } })}
                />
                <p className="mt-0.5 flex items-center gap-1 text-2xs text-[var(--color-fg-muted)]">
                  {set ? t('web.components.changed_instance') : t('web.components.component')}
                  {set && (
                    <button
                      type="button"
                      className="text-[var(--color-accent-text)] hover:underline"
                      onClick={() => {
                        const next = { ...(values.public_props ?? {}) };
                        delete next[definition.name];
                        update({ public_props: next });
                      }}
                    >
                      {t('common.reset')}
                    </button>
                  )}
                </p>
              </InspectorField>
            );
          })}
        </InspectorSection>
      )}

      {component.slots.length > 0 && (
        <InspectorSection title={t('web.components.slots')} defaultOpen>
          <p className="text-2xs leading-relaxed text-[var(--color-fg-muted)]">
            {t('web.components.content_placed_slot_belongs')}
          </p>
          <div className="space-y-2">
            {component.slots.map((slot) => {
              const items = Array.isArray(values.slots?.[slot.id]) ? values.slots[slot.id] : [];
              return (
                <div key={slot.id} className="rounded-[var(--radius-md)] border border-[var(--color-border-subtle)]">
                  <div className="flex items-center gap-1.5 px-2 py-1.5">
                    <PanelBottomOpen className="h-3 w-3 shrink-0 text-[var(--color-accent-text)]" />
                    <button type="button" className="min-w-0 flex-1 truncate text-left text-xs font-medium hover:text-[var(--color-accent-text)]" onClick={() => onSelectPart(slot.target_node_id)} title={t('web.components.select_slot_canvas')}>
                      {slot.name || slot.id}
                    </button>
                    <span className="shrink-0 text-2xs text-[var(--color-fg-muted)]">{t('web.components.slot_item_count', { count: items.length })}</span>
                    {canAddToSlots && (
                      <Button variant="ghost" size="icon-xs" className="!border-transparent shrink-0" title={t('web.components.add_value', { value: slot.name || slot.id })} aria-label={t('web.components.add_value', { value: slot.name || slot.id })} onClick={() => onAddToSlot(slot.id)}>
                        <Plus className="h-3.5 w-3.5" />
                      </Button>
                    )}
                  </div>
                  {items.length > 0 && (
                    <div className="border-t border-[var(--color-border-subtle)] p-1">
                      {items.map((item) => (
                        <SlotItemRow key={item.id} item={item} components={availableComponents} catalog={elementCatalog} onSelect={() => onSelectPart(item.id)} />
                      ))}
                    </div>
                  )}
                  {items.length === 0 && (
                    <p className="border-t border-[var(--color-border-subtle)] px-2 py-1.5 text-2xs text-[var(--color-fg-muted)]">{t('web.components.empty_component_rsquo_s')}</p>
                  )}
                </div>
              );
            })}
          </div>
        </InspectorSection>
      )}

      <InspectorSection title={t('web.components.changed_parts_count', { count: changedParts.length })} defaultOpen={changedParts.length > 0} persistKey="instance-changed-parts">
        {changedParts.length === 0 ? (
          <p className="text-2xs leading-relaxed text-[var(--color-fg-muted)]">
            {t('web.components.every_part_follows_component')}
          </p>
        ) : (
          <div className="space-y-0.5">
            {changedParts.map(({ id, node: part }) => (
              <div key={id} className={`${PANEL_ROW.base} ${PANEL_ROW.idle} pl-1`}>
                <button type="button" className="min-w-0 flex-1 truncate text-left" onClick={() => onSelectPart(id)} title={t('web.components.select_canvas')}>
                  {nodeLabel(part, elementCatalog.find((item) => item.tag === part.props.tag))}
                </button>
                <Button variant="ghost" size="icon-xs" className="!border-transparent shrink-0" title={t('web.components.return_part_components_values')} aria-label={t('web.components.reset_part')} onClick={() => update({ local_overrides: clearOverride(overrides, id) })}>
                  <RotateCcw className="h-3 w-3" />
                </Button>
              </div>
            ))}
          </div>
        )}
      </InspectorSection>
    </div>
  );
}

function SlotItemRow({ item, components, catalog, onSelect }: { item: DocumentNode; components: WebComponent[]; catalog: HtmlElementDefinition[]; onSelect: () => void }) {
  const { t } = useTranslation();
  const isInstance = item.type === 'component_instance';
  const name = item.name || (isInstance
    ? components.find((candidate) => candidate.id === item.props.component_id)?.name ?? 'Missing Component'
    : nodeLabel(item, catalog.find((entry) => entry.tag === item.props.tag)));
  return (
    <button type="button" className={`${PANEL_ROW.base} ${PANEL_ROW.idle} w-full pl-1.5`} onClick={onSelect} title={t('web.components.select_canvas')}>
      {isInstance && <Blocks className="h-3 w-3 shrink-0 text-[var(--color-accent-text)]" />}
      <span className="min-w-0 flex-1 truncate text-left text-2xs">{name}</span>
    </button>
  );
}

/** What a public prop currently reads from the Component this instance follows. */
function readTargetValue(fragment: DocumentNode, definition: WebComponent['public_props'][number]): unknown {
  for (const target of definition.targets ?? []) {
    const node = findById(fragment, target.node_id);
    if (!node) continue;
    const segments = target.prop.split('.');
    const value = segments.length === 1
      ? node.props[target.prop]
      : segments.length === 2 && segments[0] === 'attributes' && isRecord(node.props.attributes)
        ? node.props.attributes[segments[1]]
        : undefined;
    // Empty means "nothing to inherit" here too, so the inspector shows the
    // same fallback the resolver will actually render.
    if (value !== undefined && value !== null && value !== '') return value;
  }
  return undefined;
}

function isRecord(value: unknown): value is Record<string, unknown> {
  return !!value && typeof value === 'object' && !Array.isArray(value);
}

function findById(node: DocumentNode, nodeId: string): DocumentNode | null {
  if (node.id === nodeId) return node;
  for (const child of node.children) {
    const found = findById(child, nodeId);
    if (found) return found;
  }
  return null;
}
