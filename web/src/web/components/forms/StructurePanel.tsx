import { useState } from 'react';
import {
  AlertTriangle, ChevronDown, ChevronRight, Copy, EyeOff, GripVertical, Plus, Trash2, Type,
} from 'lucide-react';

import { Button } from '@/components/ui/button';

import { BUILDER_CHROME, BuilderEmptyState, PANEL_ROW } from '../builder/BuilderChrome';
import { InspectorHint } from '../builder/InspectorSection';
import { DROP_INDICATOR } from '../layout/ImmersiveChrome';
import { hasConditions, issuesForField, issuesForStep, type SchemaIssue } from '../../lib/forms/schema';
import type { FormSchemaModel } from '../../lib/forms/types';
import { FIELD_ICONS } from './FieldPalette';
import { useTranslation } from '@/i18n/I18nProvider';

/**
 * Steps and their fields, with drag-to-reorder.
 *
 * It reads like the Builders' Layers: one row per step and per field in the
 * shared row style, the selected row carrying its actions, and a right-click
 * opening the same menu the inspector header offers. Dragging is the primary
 * way to reorder and to move a field between steps; every drag has a
 * keyboard-reachable equivalent so the structure is editable without a pointer.
 */
export function StructurePanel({
  schema,
  issues,
  selectedFieldId,
  selectedStepId,
  activeStepId,
  onSelectField,
  onSelectStep,
  onAddStep,
  onRemoveStep,
  onMoveStep,
  onMoveField,
  onDuplicateField,
  onRemoveField,
  onContextMenu,
}: {
  schema: FormSchemaModel;
  issues: SchemaIssue[];
  selectedFieldId: string | null;
  selectedStepId: string | null;
  activeStepId: string;
  onSelectField: (fieldId: string) => void;
  onSelectStep: (stepId: string) => void;
  onAddStep: () => void;
  onRemoveStep: (stepId: string) => void;
  onMoveStep: (stepId: string, direction: -1 | 1) => void;
  onMoveField: (fieldId: string, target: { stepId: string; index: number }) => void;
  onDuplicateField: (fieldId: string) => void;
  onRemoveField: (fieldId: string) => void;
  /** A right-click on a row: the surface opens its context menu for it. */
  onContextMenu?: (target: { kind: 'field' | 'step'; id: string }, event: React.MouseEvent) => void;
}) {
  const { t } = useTranslation();
  const [collapsed, setCollapsed] = useState<Record<string, boolean>>({});
  const [dragging, setDragging] = useState<string | null>(null);
  const [dropTarget, setDropTarget] = useState<{ stepId: string; index: number } | null>(null);

  const handleDrop = () => {
    if (dragging && dropTarget) onMoveField(dragging, dropTarget);
    setDragging(null);
    setDropTarget(null);
  };

  return (
    <div className="flex min-h-0 flex-1 flex-col">
      <div className="min-h-0 flex-1 overflow-y-auto p-2" role="tree" aria-label={t('web.forms.studio.steps_fields')}>
        {schema.steps.map((step, stepIndex) => {
          const open = !collapsed[step.id];
          const stepSelected = selectedStepId === step.id;
          const stepIssues = issuesForStep(issues, step.id);
          const within = !stepSelected && step.fields.some((field) => field.id === selectedFieldId);
          return (
            <div key={step.id} className="mb-1">
              <div
                role="treeitem"
                aria-level={1}
                aria-selected={stepSelected}
                aria-expanded={open}
                className={`${PANEL_ROW.base} ${stepSelected ? PANEL_ROW.selected : within ? PANEL_ROW.within : PANEL_ROW.idle}`}
                onContextMenu={onContextMenu ? (event) => onContextMenu({ kind: 'step', id: step.id }, event) : undefined}
              >
                <button
                  type="button"
                  tabIndex={-1}
                  className="flex h-4 w-4 shrink-0 items-center justify-center rounded-sm text-[var(--color-fg-muted)] hover:text-[var(--color-fg)]"
                  onClick={() => setCollapsed((current) => ({ ...current, [step.id]: open }))}
                  aria-label={open ? t('web.forms.studio.collapse_step') : t('web.forms.studio.expand_step')}
                >
                  {open ? <ChevronDown className="h-3 w-3" /> : <ChevronRight className="h-3 w-3" />}
                </button>
                <button
                  type="button"
                  onClick={() => onSelectStep(step.id)}
                  className="flex h-full min-w-0 flex-1 items-center gap-1.5 text-left"
                >
                  <span className="truncate font-medium">{step.title}</span>
                  {activeStepId === step.id && <span className="h-1.5 w-1.5 shrink-0 rounded-full bg-[var(--color-accent)]" title={t('web.forms.studio.shown_preview')} />}
                  {stepIssues.length > 0 && <AlertTriangle className="h-3 w-3 shrink-0 text-[var(--color-warning)]" aria-label={t('web.forms.studio.problems')} />}
                  <span className="mono-label ml-auto shrink-0 text-[var(--color-fg-muted)]">{step.fields.length}</span>
                </button>
                {/* The selected row shows its actions; the others reveal them on hover. */}
                {schema.steps.length > 1 && (
                  <span className={`flex shrink-0 items-center transition-opacity ${stepSelected ? 'opacity-100' : 'opacity-0 group-hover:opacity-100 focus-within:opacity-100'}`}>
                    <Button variant="ghost" size="icon-xs" className="!border-transparent" disabled={stepIndex === 0} onClick={() => onMoveStep(step.id, -1)} aria-label={t('web.forms.studio.move_step')} title={t('web.forms.studio.move_step')}>
                      <ChevronDown className="h-3.5 w-3.5 rotate-180" />
                    </Button>
                    <Button variant="ghost" size="icon-xs" className="!border-transparent" disabled={stepIndex === schema.steps.length - 1} onClick={() => onMoveStep(step.id, 1)} aria-label={t('web.forms.studio.move_step_down')} title={t('web.forms.studio.move_step_down')}>
                      <ChevronDown className="h-3.5 w-3.5" />
                    </Button>
                    <Button variant="ghost" size="icon-xs" className="!border-transparent hover:!text-[var(--color-danger)]" onClick={() => onRemoveStep(step.id)} aria-label={t('web.forms.studio.delete_step')} title={t('web.forms.studio.delete_step')}>
                      <Trash2 className="h-3.5 w-3.5" />
                    </Button>
                  </span>
                )}
              </div>

              {open && (
                <div className="ml-2 border-l border-[var(--color-border-subtle)] pl-1">
                  <DropZone
                    active={dropTarget?.stepId === step.id && dropTarget.index === 0}
                    onEnter={() => dragging && setDropTarget({ stepId: step.id, index: 0 })}
                    onDrop={handleDrop}
                  />
                  {step.fields.map((field, index) => {
                    const Icon = FIELD_ICONS[field.type] ?? Type;
                    const fieldIssues = issuesForField(issues, field.id);
                    const selected = selectedFieldId === field.id;
                    return (
                      <div key={field.id}>
                        <div
                          role="treeitem"
                          aria-level={2}
                          aria-selected={selected}
                          draggable
                          onDragStart={(event) => { event.dataTransfer.setData('text/plain', field.id); setDragging(field.id); }}
                          // A row is a target too: its upper half means before it, its lower half after it.
                          onDragOver={(event) => {
                            if (!dragging) return;
                            event.preventDefault();
                            const box = event.currentTarget.getBoundingClientRect();
                            setDropTarget({ stepId: step.id, index: event.clientY < box.top + box.height / 2 ? index : index + 1 });
                          }}
                          onDrop={(event) => { event.preventDefault(); handleDrop(); }}
                          onDragEnd={() => { setDragging(null); setDropTarget(null); }}
                          onClick={() => onSelectField(field.id)}
                          onContextMenu={onContextMenu ? (event) => onContextMenu({ kind: 'field', id: field.id }, event) : undefined}
                          className={`${PANEL_ROW.base} pl-1 ${selected ? PANEL_ROW.selected : PANEL_ROW.idle} ${dragging === field.id ? 'opacity-40' : ''}`}
                        >
                          <GripVertical className="h-3 w-3 shrink-0 cursor-grab opacity-40 group-hover:opacity-100" aria-hidden />
                          <Icon className="h-3 w-3 shrink-0 text-[var(--color-fg-muted)]" />
                          <span className="min-w-0 flex-1 truncate">{field.label || field.key}</span>
                          {field.required && <span className="shrink-0 text-[var(--color-danger)]" title={t('common.required')}>*</span>}
                          {hasConditions(field.visible_when) && <EyeOff className="h-3 w-3 shrink-0 opacity-60" aria-label={t('web.forms.studio.conditional')} />}
                          {fieldIssues.length > 0 && <AlertTriangle className="h-3 w-3 shrink-0 text-[var(--color-danger)]" aria-label={t('web.forms.studio.problems')} />}
                          <span className={`flex shrink-0 items-center transition-opacity ${selected ? 'opacity-100' : 'opacity-0 group-hover:opacity-100 focus-within:opacity-100'}`}>
                            <Button variant="ghost" size="icon-xs" className="!border-transparent" onClick={(event) => { event.stopPropagation(); onDuplicateField(field.id); }} aria-label={t('web.forms.studio.duplicate_field')} title={t('web.forms.studio.duplicate_ctrl_d')}>
                              <Copy className="h-3.5 w-3.5" />
                            </Button>
                            <Button variant="ghost" size="icon-xs" className="!border-transparent hover:!text-[var(--color-danger)]" onClick={(event) => { event.stopPropagation(); onRemoveField(field.id); }} aria-label={t('web.forms.studio.delete_field')} title={t('web.forms.studio.delete_del')}>
                              <Trash2 className="h-3.5 w-3.5" />
                            </Button>
                          </span>
                        </div>
                        <DropZone
                          active={dropTarget?.stepId === step.id && dropTarget.index === index + 1}
                          onEnter={() => dragging && setDropTarget({ stepId: step.id, index: index + 1 })}
                          onDrop={handleDrop}
                        />
                      </div>
                    );
                  })}
                  {step.fields.length === 0 && (
                    <BuilderEmptyState compact title={t('web.forms.studio.empty_step')} description={t('web.forms.studio.add_field_fields_tab')} className="my-1" />
                  )}
                </div>
              )}
            </div>
          );
        })}
      </div>

      <div className={`border-t border-[var(--color-border-subtle)] ${BUILDER_CHROME.panelPadding}`}>
        <Button variant="outline" size="xs" className="w-full" onClick={onAddStep}>
          <Plus className="h-3.5 w-3.5" />
          {t('web.forms.studio.add_step')}
        </Button>
        <InspectorHint className="mt-1.5">
          {schema.steps.length === 1
            ? t('web.forms.studio.single_step_form_simplest')
            : t('web.forms.studio.drag_field_another_step')}
        </InspectorHint>
      </div>
    </div>
  );
}

/** The same 2px accent line the Layer Tree drops onto. */
function DropZone({ active, onEnter, onDrop }: { active: boolean; onEnter: () => void; onDrop: () => void }) {
  return (
    <div
      onDragOver={(event) => { event.preventDefault(); onEnter(); }}
      onDrop={(event) => { event.preventDefault(); onDrop(); }}
      // The hit area stays 4px so a drop between two rows is easy to aim at;
      // the line drawn inside it is the shared indicator.
      className="flex h-1 items-center py-px"
    >
      <div className={`w-full transition-colors ${active ? DROP_INDICATOR.line : 'h-0.5 rounded-full bg-transparent'}`} />
    </div>
  );
}
