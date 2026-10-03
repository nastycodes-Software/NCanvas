/**
 * Schema helpers for Form Studio.
 *
 * These functions build and edit the canonical schema in memory. Every rule they
 * enforce is also enforced by the server, so a schema that survives here is one
 * the server will accept — and the author is told about a problem while editing
 * rather than at save time.
 */

import {
  SUBMIT_TARGET,
  type ConditionGroup,
  type FieldTypeDefinition,
  type FieldTypeName,
  type FormActionModel,
  type EmailActionConfig,
  type FormActionType,
  type FormFieldModel,
  type FormSchemaModel,
  type FormStepModel,
} from './types';

export const CONDITION_OPERATOR_LABELS: Record<string, string> = {
  equals: 'web.forms.operator.equals',
  not_equals: 'web.forms.operator.not_equals',
  contains: 'web.forms.operator.contains',
  not_contains: 'web.forms.operator.not_contains',
  one_of: 'web.forms.operator.one_of',
  greater_than: 'web.forms.operator.greater_than',
  less_than: 'web.forms.operator.less_than',
  is_empty: 'web.forms.operator.is_empty',
  is_not_empty: 'web.forms.operator.is_not_empty',
  is_checked: 'web.forms.operator.is_checked',
  is_not_checked: 'web.forms.operator.is_not_checked',
};

export const FIELD_TYPE_GROUP_LABELS: Record<string, string> = {
  input: 'web.forms.field_group.input',
  datetime: 'web.forms.field_group.datetime',
  choice: 'web.forms.field_group.choice',
  upload: 'web.forms.field_group.upload',
  system: 'web.forms.field_group.system',
};

export function newId(prefix: string): string {
  const random = typeof crypto !== 'undefined' && 'randomUUID' in crypto
    ? crypto.randomUUID().replace(/-/g, '').slice(0, 16)
    : Math.random().toString(36).slice(2, 18);
  return `${prefix}_${random}`;
}

export function emptyConditionGroup(): ConditionGroup {
  return { operator: 'all', conditions: [] };
}

export function hasConditions(group: ConditionGroup | undefined): boolean {
  return !!group && Array.isArray(group.conditions) && group.conditions.length > 0;
}

// ── Keys ──────────────────────────────────────────────────────

const KEY_PATTERN = /^[a-z][a-z0-9_]{0,63}$/;

export function isValidFieldKey(key: string): boolean {
  return KEY_PATTERN.test(key);
}

/** A safe field name derived from a label, made unique across the whole form. */
export function deriveFieldKey(label: string, schema: FormSchemaModel, ignoreFieldId?: string): string {
  const base = label
    .toLowerCase()
    .normalize('NFKD')
    .replace(/[^a-z0-9]+/g, '_')
    .replace(/^_+|_+$/g, '')
    .replace(/^([0-9])/, 'f$1')
    .slice(0, 60);
  return uniqueFieldKey(base || 'field', schema, ignoreFieldId);
}

export function uniqueFieldKey(desired: string, schema: FormSchemaModel, ignoreFieldId?: string): string {
  const taken = new Set(
    allFields(schema).filter((field) => field.id !== ignoreFieldId).map((field) => field.key),
  );
  if (!taken.has(desired)) return desired;
  let index = 2;
  while (taken.has(`${desired}_${index}`) && index < 500) index += 1;
  return `${desired}_${index}`;
}

// ── Traversal ─────────────────────────────────────────────────

export function allFields(schema: FormSchemaModel): FormFieldModel[] {
  return schema.steps.flatMap((step) => step.fields);
}

export function findField(schema: FormSchemaModel, fieldId: string): FormFieldModel | null {
  return allFields(schema).find((field) => field.id === fieldId) ?? null;
}

export function findStep(schema: FormSchemaModel, stepId: string): FormStepModel | null {
  return schema.steps.find((step) => step.id === stepId) ?? null;
}

export function stepOfField(schema: FormSchemaModel, fieldId: string): FormStepModel | null {
  return schema.steps.find((step) => step.fields.some((field) => field.id === fieldId)) ?? null;
}

/**
 * Fields whose answers a condition on the given anchor may reference: everything
 * answered earlier in the form. Mirrors the server's ordering rule, so the
 * condition builder can only offer choices that will validate.
 */
export function fieldsAvailableTo(
  schema: FormSchemaModel,
  anchor: { stepId: string; fieldId?: string },
): FormFieldModel[] {
  const available: FormFieldModel[] = [];
  for (const step of schema.steps) {
    if (step.id === anchor.stepId) {
      if (anchor.fieldId === undefined) {
        available.push(...step.fields);
      } else {
        for (const field of step.fields) {
          if (field.id === anchor.fieldId) break;
          available.push(field);
        }
      }
      break;
    }
    available.push(...step.fields);
  }
  return available;
}

// ── Construction ──────────────────────────────────────────────

/** A new step; the title is the caller's, in the interface language. */
export function createStep(schema: FormSchemaModel, title: string): FormStepModel {
  const index = schema.steps.length + 1;
  return {
    id: newId('step'),
    key: `step_${index}`,
    title,
    description: null,
    fields: [],
    next: { rules: [], default: null },
  };
}

/** A new field; `optionLabels` are the placeholder choices of a choice field, in the interface language. */
export function createField(type: FieldTypeName, definition: FieldTypeDefinition, schema: FormSchemaModel, optionLabels: [string, string]): FormFieldModel {
  const label = definition.label;
  const field: FormFieldModel = {
    id: newId('fld'),
    key: deriveFieldKey(label, schema),
    type,
    label,
    description: null,
    placeholder: null,
    default: definition.boolean ? false : definition.multi_value ? [] : null,
    required: false,
    required_when: emptyConditionGroup(),
    visible_when: emptyConditionGroup(),
    options: definition.requires_options
      ? [
          { value: 'option_1', label: optionLabels[0] },
          { value: 'option_2', label: optionLabels[1] },
        ]
      : [],
    validation: { messages: {} },
    accessibility: {},
    layout: { width: 'full' },
  };
  if (definition.capabilities.includes('rows')) field.layout.rows = 4;
  if (definition.capabilities.includes('files')) {
    field.validation.accept = [];
    field.validation.max_files = 1;
  }
  if (definition.capabilities.includes('hidden_source')) field.layout.source = 'static';
  if (type === 'radio' || type === 'checkbox_group') field.layout.direction = 'vertical';
  return field;
}

/**
 * @param emailDefaults the server's own starting template, from the catalog.
 *        Passed in rather than written here so that a new e-mail action begins
 *        as exactly what the server would save, and the default template lives
 *        in one place.
 */
export function createAction(
  type: FormActionType,
  label: string,
  emailDefaults?: EmailActionConfig,
): FormActionModel {
  const config: Record<string, unknown> = {};
  if (type === 'email') Object.assign(config, emailDefaults ?? {});
  if (type === 'notify') Object.assign(config, { channel: 'in_app', target: '', severity: 'info', include_values: true });
  if (type === 'webhook') Object.assign(config, { url: '', method: 'POST', headers: {}, timeout_ms: 10000 });
  if (type === 'action_flow') Object.assign(config, { flow_id: '' });
  return {
    id: newId('act'),
    type,
    label,
    enabled: true,
    // Storing must never be skipped, and e-mailing must never block: a mail
    // server that is down cannot be allowed to reject an enquiry that has
    // already been saved. The server enforces both regardless of what is sent.
    on_failure: type === 'store' ? 'fail' : 'continue',
    config,
  };
}

// ── Mutation ──────────────────────────────────────────────────

export function replaceField(schema: FormSchemaModel, fieldId: string, patch: Partial<FormFieldModel>): FormSchemaModel {
  return {
    ...schema,
    steps: schema.steps.map((step) => ({
      ...step,
      fields: step.fields.map((field) => (field.id === fieldId ? { ...field, ...patch } : field)),
    })),
  };
}

export function replaceStep(schema: FormSchemaModel, stepId: string, patch: Partial<FormStepModel>): FormSchemaModel {
  return { ...schema, steps: schema.steps.map((step) => (step.id === stepId ? { ...step, ...patch } : step)) };
}

export function addField(schema: FormSchemaModel, stepId: string, field: FormFieldModel, index?: number): FormSchemaModel {
  return replaceStepFields(schema, stepId, (fields) => {
    const next = [...fields];
    next.splice(index ?? next.length, 0, field);
    return next;
  });
}

export function removeField(schema: FormSchemaModel, fieldId: string): FormSchemaModel {
  const field = findField(schema, fieldId);
  const withoutField: FormSchemaModel = {
    ...schema,
    steps: schema.steps.map((step) => ({ ...step, fields: step.fields.filter((item) => item.id !== fieldId) })),
  };
  // A rule that referenced the removed answer can never be satisfied, so it is
  // dropped with the field rather than left to fail validation on save.
  return field ? dropConditionsReferencing(withoutField, field.key) : withoutField;
}

export function moveField(
  schema: FormSchemaModel,
  fieldId: string,
  target: { stepId: string; index: number },
): FormSchemaModel {
  const field = findField(schema, fieldId);
  if (!field) return schema;
  const source = stepOfField(schema, fieldId);
  const sourceIndex = source?.fields.findIndex((item) => item.id === fieldId) ?? -1;
  const removed: FormSchemaModel = {
    ...schema,
    steps: schema.steps.map((step) => ({ ...step, fields: step.fields.filter((item) => item.id !== fieldId) })),
  };
  // The target position was counted with the field still in place; once it is
  // taken out, everything after it moves up by one.
  const index = source?.id === target.stepId && sourceIndex >= 0 && sourceIndex < target.index ? target.index - 1 : target.index;
  return addField(removed, target.stepId, field, index);
}

export function addStep(schema: FormSchemaModel, step: FormStepModel): FormSchemaModel {
  return { ...schema, steps: [...schema.steps, step] };
}

export function removeStep(schema: FormSchemaModel, stepId: string): FormSchemaModel {
  const step = findStep(schema, stepId);
  if (!step || schema.steps.length <= 1) return schema;
  let next: FormSchemaModel = { ...schema, steps: schema.steps.filter((item) => item.id !== stepId) };
  for (const key of step.fields.map((field) => field.key)) {
    next = dropConditionsReferencing(next, key);
  }
  // Branches that pointed at the removed step fall back to the natural order.
  return {
    ...next,
    steps: next.steps.map((item) => ({
      ...item,
      next: {
        rules: item.next.rules.filter((rule) => rule.target !== stepId),
        default: item.next.default === stepId ? null : item.next.default,
      },
    })),
  };
}

export function moveStep(schema: FormSchemaModel, stepId: string, direction: -1 | 1): FormSchemaModel {
  const index = schema.steps.findIndex((step) => step.id === stepId);
  const target = index + direction;
  if (index === -1 || target < 0 || target >= schema.steps.length) return schema;
  const steps = [...schema.steps];
  [steps[index], steps[target]] = [steps[target], steps[index]];
  return { ...schema, steps };
}

function replaceStepFields(
  schema: FormSchemaModel,
  stepId: string,
  update: (fields: FormFieldModel[]) => FormFieldModel[],
): FormSchemaModel {
  return {
    ...schema,
    steps: schema.steps.map((step) => (step.id === stepId ? { ...step, fields: update(step.fields) } : step)),
  };
}

function dropConditionsReferencing(schema: FormSchemaModel, fieldKey: string): FormSchemaModel {
  const clean = (group: ConditionGroup): ConditionGroup => ({
    ...group,
    conditions: group.conditions.filter((condition) => condition.field !== fieldKey),
  });
  return {
    ...schema,
    steps: schema.steps.map((step) => ({
      ...step,
      fields: step.fields.map((field) => ({
        ...field,
        visible_when: clean(field.visible_when),
        required_when: clean(field.required_when),
      })),
      next: {
        ...step.next,
        rules: step.next.rules
          .map((rule) => ({ ...rule, condition: clean(rule.condition) }))
          .filter((rule) => rule.condition.conditions.length > 0),
      },
    })),
  };
}

// ── Validation (mirrors the server so problems surface while editing) ──

export interface SchemaIssue {
  level: 'error' | 'warning';
  /** A translation key under `web.forms.issue.*`; the screen renders `t(message, params)`. */
  message: string;
  params?: Record<string, string | number>;
  stepId?: string;
  fieldId?: string;
  /** The action after a submission the problem is about. */
  actionId?: string;
}

/**
 * Where a webhook action stands with its address:
 *  - `ok` — an absolute http(s) address;
 *  - `waiting` — none, switched off: the server keeps it that way (a form
 *    that moved to another workspace arrives like this, its address removed
 *    with the credentials) until someone enters one;
 *  - `missing` — none, switched on: the server refuses to save it;
 *  - `invalid` — something that is no absolute http(s) address: refused too.
 * Deliberately lenient about the rest of the address — the server decides.
 */
export type WebhookAddressState = 'ok' | 'waiting' | 'missing' | 'invalid';

export function webhookAddressState(action: Pick<FormActionModel, 'enabled' | 'config'>): WebhookAddressState {
  const url = typeof action.config.url === 'string' ? action.config.url.trim() : '';
  if (url === '') return action.enabled ? 'missing' : 'waiting';
  return /^https?:\/\/(?:[^/?#@\s]*@)?[^/?#@:\s]+/i.test(url) ? 'ok' : 'invalid';
}

/** The problems of the actions after a submission that the server would refuse to save. */
export function validateActions(actions: FormActionModel[]): SchemaIssue[] {
  const issues: SchemaIssue[] = [];
  for (const action of actions) {
    if (action.type !== 'webhook') continue;
    const state = webhookAddressState(action);
    const params = { action: action.label.trim() || action.type };
    if (state === 'missing') issues.push({ level: 'error', message: 'web.forms.issue.webhook_needs_address', params, actionId: action.id });
    if (state === 'invalid') issues.push({ level: 'error', message: 'web.forms.issue.webhook_address_invalid', params, actionId: action.id });
  }
  return issues;
}

export function validateSchema(schema: FormSchemaModel, reservedKeys: string[] = []): SchemaIssue[] {
  const issues: SchemaIssue[] = [];
  const seenKeys = new Map<string, string>();

  for (const step of schema.steps) {
    for (const field of step.fields) {
      if (!field.label.trim() && field.type !== 'hidden') {
        issues.push({ level: 'error', message: 'web.forms.issue.field_needs_label', stepId: step.id, fieldId: field.id });
      }
      if (!isValidFieldKey(field.key) || reservedKeys.includes(field.key)) {
        issues.push({ level: 'error', message: 'web.forms.issue.unusable_field_name', params: { key: field.key || 'unnamed' }, stepId: step.id, fieldId: field.id });
      } else if (seenKeys.has(field.key)) {
        issues.push({ level: 'error', message: 'web.forms.issue.duplicate_field_name', params: { key: field.key }, stepId: step.id, fieldId: field.id });
      } else {
        seenKeys.set(field.key, field.id);
      }
      if (needsOptions(field) && field.options.length === 0) {
        issues.push({ level: 'error', message: 'web.forms.issue.add_at_least_one_option', stepId: step.id, fieldId: field.id });
      }
      if (field.options.some((option) => !option.value.trim())) {
        issues.push({ level: 'error', message: 'web.forms.issue.every_option_needs_value', stepId: step.id, fieldId: field.id });
      }
      for (const group of [field.visible_when, field.required_when]) {
        for (const condition of group.conditions) {
          if (!isReferenceAvailable(schema, condition.field, { stepId: step.id, fieldId: field.id })) {
            issues.push({
              level: 'error',
              message: 'web.forms.issue.rule_uses_unavailable_answer',
              params: { field: field.label || field.key },
              stepId: step.id,
              fieldId: field.id,
            });
          }
        }
      }
    }

    for (const rule of step.next.rules) {
      if (rule.condition.conditions.length === 0) {
        issues.push({ level: 'error', message: 'web.forms.issue.branch_without_conditions', params: { step: step.title }, stepId: step.id });
      }
      for (const condition of rule.condition.conditions) {
        if (!isReferenceAvailable(schema, condition.field, { stepId: step.id })) {
          issues.push({ level: 'error', message: 'web.forms.issue.branch_uses_later_answer', params: { step: step.title }, stepId: step.id });
        }
      }
      if (!isValidTarget(schema, rule.target, step.id)) {
        issues.push({ level: 'error', message: 'web.forms.issue.branch_target_missing', params: { step: step.title }, stepId: step.id });
      }
    }
    if (step.next.default && !isValidTarget(schema, step.next.default, step.id)) {
      issues.push({ level: 'error', message: 'web.forms.issue.default_destination_invalid', params: { step: step.title }, stepId: step.id });
    }
    if (step.fields.length === 0 && schema.steps.length > 1) {
      issues.push({ level: 'warning', message: 'web.forms.issue.step_has_no_fields', params: { step: step.title }, stepId: step.id });
    }
  }

  issues.push(...unreachableStepIssues(schema), ...loopIssues(schema));
  if (allFields(schema).length === 0) {
    issues.push({ level: 'warning', message: 'web.forms.issue.form_has_no_fields' });
  }
  return issues;
}

function needsOptions(field: FormFieldModel): boolean {
  return field.type === 'select' || field.type === 'radio' || field.type === 'checkbox_group';
}

function isValidTarget(schema: FormSchemaModel, target: string, fromStepId: string): boolean {
  if (target === SUBMIT_TARGET) return true;
  if (target === fromStepId) return false;
  return schema.steps.some((step) => step.id === target);
}

function isReferenceAvailable(schema: FormSchemaModel, fieldKey: string, anchor: { stepId: string; fieldId?: string }): boolean {
  return fieldsAvailableTo(schema, anchor).some((field) => field.key === fieldKey);
}

function unreachableStepIssues(schema: FormSchemaModel): SchemaIssue[] {
  if (schema.steps.length < 2) return [];
  const reachable = new Set<string>([schema.steps[0].id]);
  const queue = [schema.steps[0]];
  while (queue.length) {
    const step = queue.shift()!;
    const targets = step.next.rules.map((rule) => rule.target);
    if (step.next.default) targets.push(step.next.default);
    else {
      const index = schema.steps.findIndex((item) => item.id === step.id);
      const sequential = schema.steps[index + 1];
      if (sequential) targets.push(sequential.id);
    }
    for (const target of targets) {
      if (target === SUBMIT_TARGET || reachable.has(target)) continue;
      const next = schema.steps.find((item) => item.id === target);
      if (next) {
        reachable.add(target);
        queue.push(next);
      }
    }
  }
  return schema.steps
    .filter((step) => !reachable.has(step.id))
    .map((step) => ({ level: 'error' as const, message: 'web.forms.issue.step_unreachable', params: { step: step.title }, stepId: step.id }));
}

function loopIssues(schema: FormSchemaModel): SchemaIssue[] {
  const issues: SchemaIssue[] = [];
  for (const start of schema.steps) {
    const seen = new Set<string>();
    let current: FormStepModel | undefined = start;
    while (current) {
      if (seen.has(current.id)) {
        issues.push({ level: 'error', message: 'web.forms.issue.step_loops', params: { step: start.title }, stepId: start.id });
        break;
      }
      seen.add(current.id);
      const index = schema.steps.findIndex((item) => item.id === current!.id);
      const target: string = current.next.default ?? schema.steps[index + 1]?.id ?? SUBMIT_TARGET;
      current = target === SUBMIT_TARGET ? undefined : schema.steps.find((item) => item.id === target);
    }
  }
  return issues;
}

export function errorsOf(issues: SchemaIssue[]): SchemaIssue[] {
  return issues.filter((issue) => issue.level === 'error');
}

export function issuesForField(issues: SchemaIssue[], fieldId: string): SchemaIssue[] {
  return issues.filter((issue) => issue.fieldId === fieldId);
}

export function issuesForStep(issues: SchemaIssue[], stepId: string): SchemaIssue[] {
  return issues.filter((issue) => issue.stepId === stepId && !issue.fieldId);
}
