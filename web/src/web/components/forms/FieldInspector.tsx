import { useState } from 'react';
import { AlertTriangle, GripVertical, Plus, Trash2 } from 'lucide-react';

import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Switch } from '@/components/ui/switch';
import { Textarea } from '@/components/ui/textarea';

import { BUILDER_CHROME } from '../builder/BuilderChrome';
import { InspectorField, InspectorSection } from '../builder/InspectorSection';
import { ConditionEditor } from './ConditionEditor';
import {
  fieldsAvailableTo, hasConditions, isValidFieldKey, issuesForField, type SchemaIssue,
} from '../../lib/forms/schema';
import type {
  FieldOption, FieldTypeDefinition, FormFieldModel, FormSchemaModel,
} from '../../lib/forms/types';
import { useTranslation } from '@/i18n/I18nProvider';

/**
 * The typed field inspector.
 *
 * It renders only what the selected field type actually understands — the
 * capability list comes from the server catalogue, so a textarea never offers a
 * numeric range and a checkbox never offers a placeholder. The whole schema is
 * never dumped here: each section answers one question about this one field.
 */
export function FieldInspector({
  field,
  schema,
  fieldTypes,
  issues,
  reservedKeys,
  limits,
  onChange,
}: {
  field: FormFieldModel;
  schema: FormSchemaModel;
  fieldTypes: FieldTypeDefinition[];
  issues: SchemaIssue[];
  reservedKeys: string[];
  limits: { max_file_bytes: number; default_file_bytes: number; max_files_per_field: number };
  onChange: (patch: Partial<FormFieldModel>) => void;
}) {
  const { t } = useTranslation();
  const definition = fieldTypes.find((type) => type.type === field.type);
  const can = (capability: string) => !!definition?.capabilities.includes(capability as never);
  const step = schema.steps.find((item) => item.fields.some((candidate) => candidate.id === field.id));
  const available = step ? fieldsAvailableTo(schema, { stepId: step.id, fieldId: field.id }) : [];
  const fieldIssues = issuesForField(issues, field.id);
  const keyValid = isValidFieldKey(field.key) && !reservedKeys.includes(field.key);

  const setValidation = (patch: Partial<FormFieldModel['validation']>) =>
    onChange({ validation: { ...field.validation, ...patch } });
  const setLayout = (patch: Partial<FormFieldModel['layout']>) =>
    onChange({ layout: { ...field.layout, ...patch } });

  return (
    <div className="min-h-0 flex-1 overflow-y-auto">
      {fieldIssues.length > 0 && (
        <div className="border-b border-[var(--color-border-subtle)] bg-[var(--color-danger)]/5 px-4 py-2">
          {fieldIssues.map((issue, index) => (
            <p key={index} className="flex items-start gap-1.5 text-2xs text-[var(--color-danger)]">
              <AlertTriangle className="mt-px h-3 w-3 shrink-0" />
              {t(issue.message, issue.params)}
            </p>
          ))}
        </div>
      )}

      <InspectorSection title={t('web.forms.studio.field')} defaultOpen persistKey="form-field-basics">
        <InspectorField label={t('common.type')}>
          <Select
            value={field.type}
            onValueChange={(value) => {
              const next = fieldTypes.find((type) => type.type === value);
              if (!next) return;
              // Switching type drops configuration the new type cannot express,
              // which is exactly what the server would do on save.
              onChange({
                type: next.type,
                options: next.requires_options && field.options.length === 0
                  ? [{ value: 'option_1', label: t('web.forms.studio.option') }]
                  : next.requires_options ? field.options : [],
                default: next.boolean ? false : next.multi_value ? [] : null,
                validation: { messages: field.validation.messages ?? {} },
                placeholder: next.capabilities.includes('placeholder') ? field.placeholder : null,
              });
            }}
          >
            <SelectTrigger className="h-7 text-xs"><SelectValue /></SelectTrigger>
            <SelectContent>
              {fieldTypes.map((type) => (
                <SelectItem key={type.type} value={type.type}>{type.label}</SelectItem>
              ))}
            </SelectContent>
          </Select>
        </InspectorField>

        {/* The label is the field's name in the inspector header; here is what
            identifies the answer once it is submitted. */}
        <InspectorField label={t('common.name')}>
          <Input
            className={`h-7 font-mono text-xs ${keyValid ? '' : 'border-[var(--color-danger)]'}`}
            value={field.key}
            onChange={(event) => onChange({ key: event.target.value })}
          />
        </InspectorField>
        <p className="text-2xs leading-relaxed text-[var(--color-fg-muted)]">
          {t('web.forms.studio.name_identifies_answer_submissions')}
        </p>

        <InspectorField label={t('web.forms.studio.help_text')}>
          <Textarea
            className="min-h-14 text-xs"
            rows={2}
            value={field.description ?? ''}
            placeholder={t('web.forms.studio.shown_under_label')}
            onChange={(event) => onChange({ description: event.target.value || null })}
          />
        </InspectorField>

        {can('placeholder') && (
          <InspectorField label={t('web.forms.studio.placeholder')}>
            <Input
              className="h-7 text-xs"
              value={field.placeholder ?? ''}
              onChange={(event) => onChange({ placeholder: event.target.value || null })}
            />
          </InspectorField>
        )}

        {can('default') && field.type !== 'checkbox' && !definition?.multi_value && (
          <InspectorField label={t('common.default')}>
            {field.options.length > 0 ? (
              <Select value={String(field.default ?? '')} onValueChange={(value) => onChange({ default: value || null })}>
                <SelectTrigger className="h-7 text-xs"><SelectValue placeholder={t('web.forms.studio.no_default')} /></SelectTrigger>
                <SelectContent>
                  {field.options.map((option) => (
                    <SelectItem key={option.value} value={option.value}>{option.label}</SelectItem>
                  ))}
                </SelectContent>
              </Select>
            ) : (
              <Input
                className="h-7 text-xs"
                value={String(field.default ?? '')}
                onChange={(event) => onChange({ default: event.target.value || null })}
              />
            )}
          </InspectorField>
        )}

        {field.type === 'checkbox' && (
          <InspectorField label={t('web.forms.studio.ticked_default')}>
            <Switch checked={field.default === true} onCheckedChange={(checked) => onChange({ default: checked })} />
          </InspectorField>
        )}
      </InspectorSection>

      {definition?.requires_options && (
        <InspectorSection title={t('web.forms.studio.options_count', { count: field.options.length })} defaultOpen persistKey="form-field-options">
          <OptionsEditor options={field.options} onChange={(options) => onChange({ options })} />
        </InspectorSection>
      )}

      <InspectorSection title={t('web.forms.studio.validation')} persistKey="form-field-validation">
        <InspectorField label={t('common.required')}>
          <Switch
            checked={field.required}
            disabled={hasConditions(field.required_when)}
            onCheckedChange={(checked) => onChange({ required: checked })}
          />
        </InspectorField>

        {can('length') && (
          <>
            <InspectorField label={t('web.forms.studio.min_length')}>
              <NumberInput value={field.validation.min_length} onChange={(value) => setValidation({ min_length: value })} />
            </InspectorField>
            <InspectorField label={t('web.forms.studio.max_length')}>
              <NumberInput value={field.validation.max_length} onChange={(value) => setValidation({ max_length: value })} />
            </InspectorField>
          </>
        )}

        {can('range') && (
          <>
            <InspectorField label={t('web.forms.studio.minimum')}>
              <NumberInput value={field.validation.min as number | null} onChange={(value) => setValidation({ min: value })} />
            </InspectorField>
            <InspectorField label={t('web.forms.studio.maximum')}>
              <NumberInput value={field.validation.max as number | null} onChange={(value) => setValidation({ max: value })} />
            </InspectorField>
          </>
        )}

        {can('step') && (
          <InspectorField label={t('web.forms.studio.step')}>
            <NumberInput value={field.validation.step ?? null} onChange={(value) => setValidation({ step: value })} />
          </InspectorField>
        )}

        {can('date_range') && (
          <>
            <InspectorField label={t('web.forms.studio.earliest')}>
              <Input
                className="h-7 text-xs"
                type={field.type === 'time' ? 'time' : field.type === 'datetime' ? 'datetime-local' : 'date'}
                value={String(field.validation.min ?? '')}
                onChange={(event) => setValidation({ min: event.target.value || null })}
              />
            </InspectorField>
            <InspectorField label={t('web.forms.studio.latest')}>
              <Input
                className="h-7 text-xs"
                type={field.type === 'time' ? 'time' : field.type === 'datetime' ? 'datetime-local' : 'date'}
                value={String(field.validation.max ?? '')}
                onChange={(event) => setValidation({ max: event.target.value || null })}
              />
            </InspectorField>
          </>
        )}

        {can('pattern') && (
          <>
            <InspectorField label={t('web.forms.studio.pattern')}>
              <Input
                className="h-7 font-mono text-xs"
                value={field.validation.pattern ?? ''}
                placeholder="[A-Z]{2}-\d{3}"
                onChange={(event) => setValidation({ pattern: event.target.value || null })}
              />
            </InspectorField>
            <p className="text-2xs leading-relaxed text-[var(--color-fg-muted)]">
              {t('web.forms.studio.regular_expression_whole_answer')}
            </p>
          </>
        )}

        {can('selection_count') && (
          <>
            <InspectorField label={t('web.forms.studio.min_choices')}>
              <NumberInput value={field.validation.min_selected ?? null} onChange={(value) => setValidation({ min_selected: value })} />
            </InspectorField>
            <InspectorField label={t('web.forms.studio.max_choices')}>
              <NumberInput value={field.validation.max_selected ?? null} onChange={(value) => setValidation({ max_selected: value })} />
            </InspectorField>
          </>
        )}

        {can('files') && (
          <>
            <InspectorField label={t('web.forms.studio.accepted')}>
              <Input
                className="h-7 text-xs"
                value={(field.validation.accept ?? []).join(', ')}
                placeholder=".pdf, image/png"
                onChange={(event) =>
                  setValidation({ accept: event.target.value.split(',').map((item) => item.trim().toLowerCase()).filter(Boolean) })
                }
              />
            </InspectorField>
            <InspectorField label={t('web.forms.studio.max_size')}>
              <div className="flex items-center gap-1">
                <NumberInput
                  value={Math.round((field.validation.max_file_size ?? limits.default_file_bytes) / 1048576)}
                  onChange={(value) => setValidation({ max_file_size: Math.max(1, value ?? 1) * 1048576 })}
                />
                <span className="text-2xs text-[var(--color-fg-muted)]">MB</span>
              </div>
            </InspectorField>
            <InspectorField label={t('web.forms.studio.max_files')}>
              <NumberInput
                value={field.validation.max_files ?? 1}
                onChange={(value) => setValidation({ max_files: Math.min(limits.max_files_per_field, Math.max(1, value ?? 1)) })}
              />
            </InspectorField>
            <p className="text-2xs leading-relaxed text-[var(--color-fg-muted)]">
              {t('web.forms.studio.uploads_stored_privately_downloadable')}
            </p>
          </>
        )}

        <MessageEditor field={field} onChange={(messages) => setValidation({ messages })} />
      </InspectorSection>

      <InspectorSection title={hasConditions(field.visible_when) ? t('web.forms.studio.visibility_conditional') : t('web.forms.studio.visibility')} persistKey="form-field-visibility">
        <ConditionEditor
          group={field.visible_when}
          availableFields={available}
          fieldTypes={fieldTypes}
          emptyLabel={t('web.forms.studio.always_shown_add_condition')}
          addLabel={t('ncanvas.show_when')}
          onChange={(visible_when) => onChange({ visible_when })}
        />
      </InspectorSection>

      <InspectorSection title={hasConditions(field.required_when) ? t('web.forms.studio.requirement_conditional') : t('web.forms.studio.requirement')} persistKey="form-field-requirement">
        <ConditionEditor
          group={field.required_when}
          availableFields={available}
          fieldTypes={fieldTypes}
          emptyLabel={field.required ? t('web.forms.studio.always_required') : t('web.forms.studio.optional_add_condition_require')}
          addLabel={t('ncanvas.require_when')}
          onChange={(required_when) => onChange({ required_when })}
        />
      </InspectorSection>

      <InspectorSection title={t('web.forms.studio.layout')} persistKey="form-field-layout">
        <InspectorField label={t('common.width')}>
          <Select value={field.layout.width} onValueChange={(value) => setLayout({ width: value as FormFieldModel['layout']['width'] })}>
            <SelectTrigger className="h-7 text-xs"><SelectValue /></SelectTrigger>
            <SelectContent>
              <SelectItem value="full">{t('web.forms.studio.full_width')}</SelectItem>
              <SelectItem value="two-thirds">{t('web.forms.studio.two_thirds')}</SelectItem>
              <SelectItem value="half">{t('web.forms.studio.half')}</SelectItem>
              <SelectItem value="third">{t('web.forms.studio.third')}</SelectItem>
            </SelectContent>
          </Select>
        </InspectorField>

        {can('rows') && (
          <InspectorField label={t('web.forms.studio.rows')}>
            <NumberInput value={field.layout.rows ?? 4} onChange={(value) => setLayout({ rows: Math.max(2, value ?? 4) })} />
          </InspectorField>
        )}

        {(field.type === 'radio' || field.type === 'checkbox_group') && (
          <InspectorField label={t('web.forms.studio.direction')}>
            <Select value={field.layout.direction ?? 'vertical'} onValueChange={(value) => setLayout({ direction: value as 'vertical' | 'horizontal' })}>
              <SelectTrigger className="h-7 text-xs"><SelectValue /></SelectTrigger>
              <SelectContent>
                <SelectItem value="vertical">{t('web.forms.studio.stacked')}</SelectItem>
                <SelectItem value="horizontal">{t('web.forms.studio.side_side')}</SelectItem>
              </SelectContent>
            </Select>
          </InspectorField>
        )}

        {can('multiple') && (
          <InspectorField label={t('web.forms.studio.allow_multiple')}>
            <Switch checked={!!field.layout.multiple} onCheckedChange={(checked) => setLayout({ multiple: checked })} />
          </InspectorField>
        )}
      </InspectorSection>

      {can('hidden_source') && (
        <InspectorSection title={t('web.forms.studio.value_source')} defaultOpen persistKey="form-field-source">
          <InspectorField label={t('web.forms.studio.source')}>
            <Select value={field.layout.source ?? 'static'} onValueChange={(value) => setLayout({ source: value as FormFieldModel['layout']['source'] })}>
              <SelectTrigger className="h-7 text-xs"><SelectValue /></SelectTrigger>
              <SelectContent>
                <SelectItem value="static">{t('web.forms.studio.fixed_value')}</SelectItem>
                <SelectItem value="query">{t('web.forms.studio.url_query_parameter')}</SelectItem>
                <SelectItem value="page_url">{t('web.forms.studio.page_url')}</SelectItem>
                <SelectItem value="page_title">{t('web.forms.studio.page_title')}</SelectItem>
                <SelectItem value="referrer">{t('web.forms.studio.referrer')}</SelectItem>
              </SelectContent>
            </Select>
          </InspectorField>
          {field.layout.source === 'query' && (
            <InspectorField label={t('web.forms.studio.parameter')}>
              <Input
                className="h-7 font-mono text-xs"
                value={field.layout.source_key ?? ''}
                placeholder="utm_source"
                onChange={(event) => setLayout({ source_key: event.target.value || null })}
              />
            </InspectorField>
          )}
        </InspectorSection>
      )}

      <InspectorSection title={t('web.forms.studio.accessibility')} persistKey="form-field-a11y">
        <InspectorField label={t('web.forms.studio.aria_label')}>
          <Input
            className="h-7 text-xs"
            value={field.accessibility.aria_label ?? ''}
            placeholder={t('web.forms.studio.visible_label_not_enough')}
            onChange={(event) => onChange({ accessibility: { ...field.accessibility, aria_label: event.target.value || null } })}
          />
        </InspectorField>
        {can('autocomplete') && (
          <InspectorField label={t('web.forms.studio.autofill')}>
            <Select
              value={field.accessibility.autocomplete ?? 'off'}
              onValueChange={(value) => onChange({ accessibility: { ...field.accessibility, autocomplete: value === 'off' ? null : value } })}
            >
              <SelectTrigger className="h-7 text-xs"><SelectValue /></SelectTrigger>
              <SelectContent>
                {['off', 'name', 'given-name', 'family-name', 'email', 'tel', 'organization', 'street-address', 'postal-code', 'country-name', 'url'].map((token) => (
                  <SelectItem key={token} value={token}>{token}</SelectItem>
                ))}
              </SelectContent>
            </Select>
          </InspectorField>
        )}
      </InspectorSection>
    </div>
  );
}

function OptionsEditor({ options, onChange }: { options: FieldOption[]; onChange: (options: FieldOption[]) => void }) {
  const { t } = useTranslation();
  const [dragging, setDragging] = useState<number | null>(null);

  const update = (index: number, patch: Partial<FieldOption>) =>
    onChange(options.map((option, position) => (position === index ? { ...option, ...patch } : option)));

  return (
    <div className="space-y-1.5">
      {options.map((option, index) => (
        <div
          key={index}
          draggable
          onDragStart={() => setDragging(index)}
          onDragOver={(event) => event.preventDefault()}
          onDrop={() => {
            if (dragging === null || dragging === index) return;
            const next = [...options];
            const [moved] = next.splice(dragging, 1);
            next.splice(index, 0, moved);
            onChange(next);
            setDragging(null);
          }}
          className="flex items-center gap-1"
        >
          <GripVertical className="h-3 w-3 shrink-0 cursor-grab text-[var(--color-fg-muted)]" />
          <Input
            className="h-7 flex-1 text-xs"
            value={option.label}
            placeholder={t('common.label')}
            onChange={(event) => {
              const label = event.target.value;
              const trackedValue = slug(option.label) === option.value;
              update(index, trackedValue ? { label, value: slug(label) } : { label });
            }}
          />
          <Input
            className="h-7 w-24 font-mono text-xs"
            value={option.value}
            placeholder="value"
            onChange={(event) => update(index, { value: event.target.value })}
          />
          <Button
            variant="ghost" size="icon-xs" className="!border-transparent shrink-0"
            onClick={() => onChange(options.filter((_, position) => position !== index))}
            aria-label={t('web.forms.studio.remove_option')}
          >
            <Trash2 className="h-3 w-3" />
          </Button>
        </div>
      ))}
      <Button
        variant="outline" size="xs" className="w-full"
        onClick={() => onChange([...options, { value: `option_${options.length + 1}`, label: t('web.forms.studio.option_value', { value: options.length + 1 }) }])}
      >
        <Plus className="h-3.5 w-3.5" />
        {t('web.forms.studio.add_option')}
      </Button>
    </div>
  );
}

function MessageEditor({ field, onChange }: { field: FormFieldModel; onChange: (messages: Record<string, string>) => void }) {
  const { t } = useTranslation();
  const messages = field.validation.messages ?? {};
  const rules: Array<[string, string]> = [['required', t('ncanvas.when_empty')]];
  if (field.validation.pattern) rules.push(['pattern', t('ncanvas.when_format')]);
  if (field.validation.min_length || field.validation.max_length) rules.push(['min_length', t('ncanvas.when_short')], ['max_length', t('ncanvas.when_long')]);
  if (['email', 'url', 'tel', 'number', 'date', 'time', 'datetime'].includes(field.type)) rules.push(['type', t('ncanvas.when_invalid')]);

  return (
    <div className="space-y-1.5 border-t border-[var(--color-border-subtle)] pt-2">
      <p className={BUILDER_CHROME.sectionLabel}>{t('web.forms.studio.custom_messages')}</p>
      {rules.map(([rule, label]) => (
        <InspectorField key={rule} label={label}>
          <Input
            className="h-7 text-xs"
            value={messages[rule] ?? ''}
            placeholder={t('web.forms.studio.use_default_wording')}
            onChange={(event) => {
              const next = { ...messages };
              if (event.target.value.trim()) next[rule] = event.target.value;
              else delete next[rule];
              onChange(next);
            }}
          />
        </InspectorField>
      ))}
    </div>
  );
}

function NumberInput({ value, onChange }: { value: number | null | undefined; onChange: (value: number | null) => void }) {
  return (
    <Input
      className="h-7 text-xs"
      type="number"
      value={value ?? ''}
      onChange={(event) => onChange(event.target.value === '' ? null : Number(event.target.value))}
    />
  );
}

function slug(value: string): string {
  return value.toLowerCase().replace(/[^a-z0-9]+/g, '_').replace(/^_+|_+$/g, '') || 'option';
}