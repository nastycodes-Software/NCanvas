/**
 * Condition evaluation and progression, mirroring the PHP `FormCondition` and
 * `FormSchema` semantics so the Studio preview behaves exactly like a published
 * form does for a real visitor.
 */

import { SUBMIT_TARGET, type ConditionGroup, type ConditionOperator, type FormFieldModel, type FormSchemaModel, type FormStepModel } from './types';

export type FormValues = Record<string, unknown>;

export function isEmptyValue(value: unknown): boolean {
  if (value === null || value === undefined || value === false) return true;
  if (Array.isArray(value)) return value.length === 0;
  return String(value).trim() === '';
}

function asText(value: unknown): string {
  if (value === true) return '1';
  if (value === false || value === null || value === undefined) return '';
  return String(value);
}

function asNumber(value: unknown): number | null {
  if (typeof value === 'number') return value;
  const text = asText(value).trim();
  if (text === '') return null;
  if (!Number.isNaN(Number(text))) return Number(text);
  const parsed = Date.parse(text);
  return Number.isNaN(parsed) ? null : parsed;
}

function listAware(actual: unknown, predicate: (item: string) => boolean): boolean {
  if (Array.isArray(actual)) return actual.some((item) => predicate(asText(item)));
  return predicate(asText(actual));
}

function isTruthy(value: unknown): boolean {
  if (typeof value === 'boolean') return value;
  if (Array.isArray(value)) return value.length > 0;
  return ['1', 'true', 'on', 'yes'].includes(asText(value).toLowerCase());
}

export function evaluateCondition(actual: unknown, operator: ConditionOperator, expected: unknown): boolean {
  switch (operator) {
    case 'is_empty': return isEmptyValue(actual);
    case 'is_not_empty': return !isEmptyValue(actual);
    case 'is_checked': return isTruthy(actual);
    case 'is_not_checked': return !isTruthy(actual);
    case 'equals': return listAware(actual, (item) => item === asText(expected));
    case 'not_equals': return !listAware(actual, (item) => item === asText(expected));
    case 'contains': return asText(expected) !== '' && listAware(actual, (item) => item.toLowerCase().includes(asText(expected).toLowerCase()));
    case 'not_contains': return !(asText(expected) !== '' && listAware(actual, (item) => item.toLowerCase().includes(asText(expected).toLowerCase())));
    case 'one_of': return Array.isArray(expected) && listAware(actual, (item) => expected.map(asText).includes(item));
    case 'greater_than': {
      const [a, b] = [asNumber(actual), asNumber(expected)];
      return a !== null && b !== null && a > b;
    }
    case 'less_than': {
      const [a, b] = [asNumber(actual), asNumber(expected)];
      return a !== null && b !== null && a < b;
    }
    default: return false;
  }
}

/** An empty group always matches, so a field with no rules is always visible. */
export function matchesGroup(group: ConditionGroup | undefined, values: FormValues): boolean {
  if (!group || group.conditions.length === 0) return true;
  const mode = group.operator === 'any' ? 'any' : 'all';
  for (const condition of group.conditions) {
    const result = evaluateCondition(values[condition.field], condition.operator, condition.value);
    if (mode === 'any' && result) return true;
    if (mode === 'all' && !result) return false;
  }
  return mode === 'all';
}

export function isFieldVisible(field: FormFieldModel, values: FormValues): boolean {
  return matchesGroup(field.visible_when, values);
}

export function isFieldRequired(field: FormFieldModel, values: FormValues): boolean {
  if (field.required_when && field.required_when.conditions.length > 0) {
    return matchesGroup(field.required_when, values);
  }
  return field.required;
}

/** The next step for these answers, or null when the form is complete. */
export function resolveNextStep(schema: FormSchemaModel, stepId: string, values: FormValues): FormStepModel | null {
  const index = schema.steps.findIndex((step) => step.id === stepId);
  const step = schema.steps[index];
  if (!step) return null;

  let target: string | null = null;
  for (const rule of step.next.rules) {
    if (matchesGroup(rule.condition, values)) {
      target = rule.target;
      break;
    }
  }
  if (target === null) target = step.next.default;
  if (target === SUBMIT_TARGET) return null;
  if (target === null) return schema.steps[index + 1] ?? null;
  return schema.steps.find((item) => item.id === target) ?? null;
}

/** The steps a visitor with these answers would actually traverse. */
export function traversedSteps(schema: FormSchemaModel, values: FormValues): FormStepModel[] {
  const path: FormStepModel[] = [];
  const seen = new Set<string>();
  let current: FormStepModel | undefined = schema.steps[0];
  while (current && !seen.has(current.id)) {
    seen.add(current.id);
    path.push(current);
    current = resolveNextStep(schema, current.id, values) ?? undefined;
  }
  return path;
}

export function activeFields(schema: FormSchemaModel, values: FormValues): FormFieldModel[] {
  return traversedSteps(schema, values).flatMap((step) => step.fields.filter((field) => isFieldVisible(field, values)));
}

export function defaultValueFor(field: FormFieldModel): unknown {
  if (field.type === 'checkbox') return field.default === true;
  if (field.type === 'checkbox_group' || field.type === 'file' || (field.type === 'select' && field.layout.multiple)) {
    return Array.isArray(field.default) ? field.default : [];
  }
  return field.default ?? '';
}

export function initialValues(schema: FormSchemaModel): FormValues {
  const values: FormValues = {};
  for (const field of schema.steps.flatMap((step) => step.fields)) {
    values[field.key] = defaultValueFor(field);
  }
  return values;
}

/**
 * Client-side validation for the interactive preview. It mirrors the server
 * rules to show the author what a visitor would see; the server remains the
 * authority for real submissions.
 */
/**
 * The sentence for a validation failure when the form author wrote none.
 * The preview passes the interface language's wording; the published form
 * gets the same defaults from the runtime.
 */
export interface DefaultValidationMessages {
  required: (label: string) => string;
  email: (label: string) => string;
  url: (label: string) => string;
  tel: (label: string) => string;
  number: (label: string) => string;
  min: (label: string, min: string | number) => string;
  max: (label: string, max: string | number) => string;
  min_length: (label: string, min: number) => string;
  max_length: (label: string, max: number) => string;
  pattern: (label: string) => string;
  min_selected: (label: string, min: number) => string;
  max_selected: (label: string, max: number) => string;
}

export function validateField(field: FormFieldModel, value: unknown, values: FormValues, defaults: DefaultValidationMessages): string | null {
  const messages = field.validation.messages ?? {};
  if (isFieldRequired(field, values) && isEmptyValue(value)) {
    return messages.required ?? defaults.required(field.label);
  }
  if (isEmptyValue(value)) return null;

  const text = asText(value);
  switch (field.type) {
    case 'email':
      if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(text)) return messages.type ?? defaults.email(field.label);
      break;
    case 'url':
      if (!/^https?:\/\/\S+$/i.test(text)) return messages.type ?? defaults.url(field.label);
      break;
    case 'tel':
      if (!/^[+0-9 ()./-]{4,40}$/.test(text)) return messages.type ?? defaults.tel(field.label);
      break;
    case 'number': {
      const number = Number(text);
      if (Number.isNaN(number)) return messages.type ?? defaults.number(field.label);
      if (field.validation.min != null && number < Number(field.validation.min)) return messages.min ?? defaults.min(field.label, field.validation.min);
      if (field.validation.max != null && number > Number(field.validation.max)) return messages.max ?? defaults.max(field.label, field.validation.max);
      break;
    }
    default:
      break;
  }

  if (field.validation.min_length && text.length < field.validation.min_length) {
    return messages.min_length ?? defaults.min_length(field.label, field.validation.min_length);
  }
  if (field.validation.max_length && text.length > field.validation.max_length) {
    return messages.max_length ?? defaults.max_length(field.label, field.validation.max_length);
  }
  if (field.validation.pattern) {
    try {
      if (!new RegExp(`^(?:${field.validation.pattern})$`).test(text)) {
        return messages.pattern ?? defaults.pattern(field.label);
      }
    } catch {
      // An unparseable pattern is reported by the server on save.
    }
  }
  if (Array.isArray(value)) {
    if (field.validation.min_selected && value.length < field.validation.min_selected) {
      return messages.selection ?? defaults.min_selected(field.label, field.validation.min_selected);
    }
    if (field.validation.max_selected && value.length > field.validation.max_selected) {
      return messages.selection ?? defaults.max_selected(field.label, field.validation.max_selected);
    }
  }
  return null;
}

export function validateStep(step: FormStepModel, values: FormValues, defaults: DefaultValidationMessages): Record<string, string> {
  const errors: Record<string, string> = {};
  for (const field of step.fields) {
    if (!isFieldVisible(field, values)) continue;
    const message = validateField(field, values[field.key], values, defaults);
    if (message) errors[field.key] = message;
  }
  return errors;
}
