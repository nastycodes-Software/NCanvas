import { Link2, Link2Off, PanelBottomOpen, PanelBottomClose } from 'lucide-react';

import { Button } from '@/components/ui/button';

import type { DocumentNode, HtmlElementDefinition } from '../../lib/document/types';
import {
  canBecomeSlot, exposableValues, propForTarget, slotForNode, suggestedPropLabel,
  suggestedPropName, suggestedSlotId,
} from '../../lib/document/componentAuthoring';
import type { ComponentPublicProp, ComponentSlot } from '../../lib/webApi';
import { InspectorSection } from './InspectorSection';
import { useTranslation } from '@/i18n/I18nProvider';
import { registryLabel } from '../../lib/i18n';

interface ComponentNodeContractProps {
  node: DocumentNode;
  root: DocumentNode | null;
  element?: HtmlElementDefinition;
  props: ComponentPublicProp[];
  slots: ComponentSlot[];
  onProps: (props: ComponentPublicProp[]) => void;
  onSlots: (slots: ComponentSlot[]) => void;
  onRenameNode?: (nodeId: string, name: string) => void;
}

/**
 * What this element contributes to the Component's public API.
 *
 * Exposing a prop is a decision made where the value lives: you are looking at
 * the heading, so you say "instances may change this text". The Component
 * Settings panel then lists the resulting API. Nothing here asks for an
 * identifier — the element you selected is the target.
 */
export function ComponentNodeContract({ node, root, element, props, slots, onProps, onSlots, onRenameNode }: ComponentNodeContractProps) {
  const { t } = useTranslation();
  const values = exposableValues(node, element);
  const slot = slotForNode(slots, node.id);
  const slotAllowed = !!root && canBecomeSlot(node, root, slots, element);

  // No `default` is stored: the element's own value is the default, so editing
  // the Component later still reaches every instance that has not changed it.
  const expose = (path: string, type: ComponentPublicProp['type']) => {
    onProps([...props, {
      name: suggestedPropName(props, node, path),
      label: suggestedPropLabel(node, path, element),
      type,
      targets: [{ node_id: node.id, prop: path }],
    }]);
  };

  const unexpose = (prop: ComponentPublicProp, path: string) => {
    const targets = prop.targets.filter((target) => !(target.node_id === node.id && target.prop === path));
    onProps(targets.length === 0
      ? props.filter((item) => item.name !== prop.name)
      : props.map((item) => item.name === prop.name ? { ...item, targets } : item));
  };

  const makeSlot = () => {
    const name = uniqueSlotName(slots, node.name ?? 'Content');
    onSlots([...slots, { id: suggestedSlotId(slots, name), name, target_node_id: node.id }]);
    // The region now has a role, so it stops reading as an anonymous container
    // in the Layers panel and everywhere else that names it.
    if (!node.name) onRenameNode?.(node.id, name);
  };

  if (values.length === 0 && !slotAllowed && !slot) return null;

  return (
    <InspectorSection title={t('web.components.builder.component_api')} defaultOpen persistKey="component-node-contract">
      {values.length > 0 && (
        <div className="space-y-1">
          {values.map((value) => {
            const exposed = propForTarget(props, node.id, value.path);
            return (
              <div key={value.path} className="flex items-center gap-1.5 rounded-[var(--radius-md)] border border-[var(--color-border-subtle)] px-2 py-1">
                <span className="min-w-0 flex-1">
                  <span className="block truncate text-2xs text-[var(--color-fg)]">{registryLabel(t, value.label)}</span>
                  {exposed && <span className="block truncate font-mono text-2xs text-[var(--color-accent-text)]">{exposed.name}</span>}
                </span>
                <Button
                  type="button"
                  variant="ghost"
                  size="xs"
                  className="shrink-0"
                  title={exposed ? t('web.components.builder.stop_exposing_label', { label: registryLabel(t, value.label) }) : t('web.components.builder.let_instances_change_value', { value: registryLabel(t, value.label).toLowerCase() })}
                  onClick={() => exposed ? unexpose(exposed, value.path) : expose(value.path, value.type)}
                >
                  {exposed ? <><Link2Off className="h-3 w-3" /> {t('common.remove')}</> : <><Link2 className="h-3 w-3" /> {t('web.components.builder.expose')}</>}
                </Button>
              </div>
            );
          })}
        </div>
      )}

      {slot ? (
        <div className="flex items-center gap-1.5 rounded-[var(--radius-md)] border border-[var(--color-accent)]/40 bg-[var(--color-accent)]/5 px-2 py-1.5">
          <PanelBottomOpen className="h-3 w-3 shrink-0 text-[var(--color-accent-text)]" />
          <span className="min-w-0 flex-1 truncate text-2xs">{t('web.components.builder.slot_ldquo_name_rdquo', { name: slot.name })}</span>
          <Button
            type="button"
            variant="ghost"
            size="xs"
            className="shrink-0"
            onClick={() => onSlots(slots.filter((item) => item.id !== slot.id))}
          >
            <PanelBottomClose className="h-3 w-3" /> {t('common.remove')}
          </Button>
        </div>
      ) : slotAllowed && (
        <Button type="button" variant="outline" size="xs" className="w-full" onClick={makeSlot}>
          <PanelBottomOpen className="h-3.5 w-3.5" />{t('web.components.builder.use_slot')}
        </Button>
      )}

      <p className="text-2xs leading-relaxed text-[var(--color-fg-muted)]">
        {slot
          ? t('web.components.builder.whoever_uses_component_place')
          : t('web.components.builder.exposed_values_become_editable')}
      </p>
    </InspectorSection>
  );
}

function uniqueSlotName(slots: ComponentSlot[], name: string): string {
  const taken = new Set(slots.map((slot) => slot.name));
  if (!taken.has(name)) return name;
  for (let index = 2; ; index++) {
    if (!taken.has(`${name} ${index}`)) return `${name} ${index}`;
  }
}
