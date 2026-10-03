import { Plus, Trash2 } from 'lucide-react';

import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';

import { CONDITION_OPERATOR_LABELS } from '../../lib/forms/schema';
import type {
  Condition, ConditionGroup, ConditionOperator, FieldTypeDefinition, FormFieldModel,
} from '../../lib/forms/types';
import { useTranslation } from '@/i18n/I18nProvider';

/**
 * The visual rule builder.
 *
 * Conditions are typed all the way down: the field list only offers answers that
 * exist earlier in the form, the operator list comes from the referenced field's
 * type, and the value control matches that type. There is no expression box —
 * a rule that cannot be expressed here is a rule the server would reject.
 */
export function ConditionEditor({
  group,
  availableFields,
  fieldTypes,
  emptyLabel,
  addLabel,
  onChange,
}: {
  group: ConditionGroup;
  availableFields: FormFieldModel[];
  fieldTypes: FieldTypeDefinition[];
  emptyLabel: string;
  addLabel?: string;
  onChange: (group: ConditionGroup) => void;
}) {
  const { t } = useTranslation();
  const definitionFor = (field: FormFieldModel | undefined) =>
    fieldTypes.find((type) => type.type === field?.type);

  const fieldFor = (key: string) => availableFields.find((field) => field.key === key);

  const update = (index: number, patch: Partial<Condition>) => {
    onChange({
      ...group,
      conditions: group.conditions.map((condition, position) => (position === index ? { ...condition, ...patch } : condition)),
    });
  };

  const add = () => {
    const first = availableFields[0];
    if (!first) return;
    const operators = definitionFor(first)?.condition_operators ?? ['equals'];
    onChange({ ...group, conditions: [...group.conditions, { field: first.key, operator: operators[0], value: '' }] });
  };

  if (availableFields.length === 0) {
    return (
      <p className="text-2xs leading-relaxed text-[var(--color-fg-muted)]">
        {t('web.forms.studio.rules_use_answers_given')}
      </p>
    );
  }

  return (
    <div className="space-y-2">
      {group.conditions.length === 0 ? (
        <p className="text-2xs leading-relaxed text-[var(--color-fg-muted)]">{emptyLabel}</p>
      ) : (
        <>
          {group.conditions.length > 1 && (
            <div className="flex items-center gap-2">
              <span className="text-2xs text-[var(--color-fg-muted)]">{t('web.forms.studio.match')}</span>
              <Select value={group.operator} onValueChange={(value) => onChange({ ...group, operator: value as 'all' | 'any' })}>
                <SelectTrigger className="h-7 w-28 text-xs"><SelectValue /></SelectTrigger>
                <SelectContent>
                  <SelectItem value="all">{t('ncanvas.rules_all')}</SelectItem>
                  <SelectItem value="any">{t('ncanvas.rules_any')}</SelectItem>
                </SelectContent>
              </Select>
            </div>
          )}

          {group.conditions.map((condition, index) => {
            const field = fieldFor(condition.field);
            const definition = definitionFor(field);
            const operators = definition?.condition_operators ?? (['equals', 'not_equals'] as ConditionOperator[]);
            const needsValue = !['is_empty', 'is_not_empty', 'is_checked', 'is_not_checked'].includes(condition.operator);

            return (
              <div key={index} className="space-y-1.5 rounded-[var(--radius-md)] border border-[var(--color-border-subtle)] p-2">
                <div className="flex items-center gap-1.5">
                  <span className="w-8 shrink-0 text-2xs uppercase tracking-wide text-[var(--color-fg-muted)]">
                    {index === 0 ? t('web.forms.studio.if') : group.operator === 'any' ? 'or' : 'and'}
                  </span>
                  <Select
                    value={condition.field}
                    onValueChange={(value) => {
                      const nextField = fieldFor(value);
                      const nextOperators = definitionFor(nextField)?.condition_operators ?? operators;
                      update(index, {
                        field: value,
                        operator: nextOperators.includes(condition.operator) ? condition.operator : nextOperators[0],
                        value: '',
                      });
                    }}
                  >
                    <SelectTrigger className="h-7 flex-1 text-xs"><SelectValue /></SelectTrigger>
                    <SelectContent>
                      {availableFields.map((item) => (
                        <SelectItem key={item.key} value={item.key}>{item.label || item.key}</SelectItem>
                      ))}
                    </SelectContent>
                  </Select>
                  <Button
                    variant="ghost"
                    size="icon-xs"
                    className="!border-transparent shrink-0"
                    onClick={() => onChange({ ...group, conditions: group.conditions.filter((_, position) => position !== index) })}
                    aria-label={t('web.forms.studio.remove_condition')}
                  >
                    <Trash2 className="h-3 w-3" />
                  </Button>
                </div>

                <div className="flex items-center gap-1.5 pl-9.5">
                  <Select value={condition.operator} onValueChange={(value) => update(index, { operator: value as ConditionOperator, value: '' })}>
                    <SelectTrigger className="h-7 w-36 text-xs"><SelectValue /></SelectTrigger>
                    <SelectContent>
                      {operators.map((operator) => (
                        <SelectItem key={operator} value={operator}>{CONDITION_OPERATOR_LABELS[operator] ? t(CONDITION_OPERATOR_LABELS[operator]) : operator}</SelectItem>
                      ))}
                    </SelectContent>
                  </Select>
                  {needsValue && (
                    <ValueControl
                      field={field}
                      operator={condition.operator}
                      value={condition.value}
                      onChange={(value) => update(index, { value })}
                    />
                  )}
                </div>
              </div>
            );
          })}
        </>
      )}

      <Button variant="outline" size="xs" className="w-full" onClick={add}>
        <Plus className="h-3.5 w-3.5" />
        {addLabel ?? t('ncanvas.add_condition')}
      </Button>
    </div>
  );
}

function ValueControl({
  field,
  operator,
  value,
  onChange,
}: {
  field: FormFieldModel | undefined;
  operator: ConditionOperator;
  value: unknown;
  onChange: (value: unknown) => void;
}) {
  const { t } = useTranslation();
  if (operator === 'one_of') {
    const selected = Array.isArray(value) ? (value as string[]) : [];
    if (field && field.options.length > 0) {
      return (
        <div className="flex flex-1 flex-wrap gap-1">
          {field.options.map((option) => (
            <button
              type="button"
              key={option.value}
              onClick={() => {
                const next = new Set(selected);
                if (next.has(option.value)) next.delete(option.value);
                else next.add(option.value);
                onChange([...next]);
              }}
              className={`rounded-[var(--radius-md)] border px-2 py-0.5 text-2xs transition-colors ${
                selected.includes(option.value)
                  ? 'border-[var(--color-accent)] bg-[var(--color-accent)]/10 text-[var(--color-accent-text)]'
                  : 'border-[var(--color-border-subtle)] text-[var(--color-fg-muted)]'
              }`}
            >
              {option.label}
            </button>
          ))}
        </div>
      );
    }
    return (
      <Input
        className="h-7 flex-1 text-xs"
        value={selected.join(', ')}
        placeholder={t('ncanvas.values_example')}
        onChange={(event) => onChange(event.target.value.split(',').map((item) => item.trim()).filter(Boolean))}
      />
    );
  }

  if (field && field.options.length > 0 && (operator === 'equals' || operator === 'not_equals')) {
    return (
      <Select value={String(value ?? '')} onValueChange={onChange}>
        <SelectTrigger className="h-7 flex-1 text-xs"><SelectValue placeholder={t('web.forms.studio.choose_value')} /></SelectTrigger>
        <SelectContent>
          {field.options.map((option) => (
            <SelectItem key={option.value} value={option.value}>{option.label}</SelectItem>
          ))}
        </SelectContent>
      </Select>
    );
  }

  const inputType = field?.type === 'number' ? 'number'
    : field?.type === 'date' ? 'date'
    : field?.type === 'time' ? 'time'
    : field?.type === 'datetime' ? 'datetime-local'
    : 'text';

  return (
    <Input
      className="h-7 flex-1 text-xs"
      type={inputType}
      value={String(value ?? '')}
      placeholder={t('common.value')}
      onChange={(event) => onChange(event.target.value)}
    />
  );
}
