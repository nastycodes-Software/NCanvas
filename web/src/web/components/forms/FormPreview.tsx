import { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import { AlertCircle, Check } from 'lucide-react';

import './form-canvas.css';
import { FIELD_DRAG_TYPE, readFieldDrag, writeFieldDrag } from './FieldPalette';

import {
  activeFields,
  defaultValueFor,
  initialValues,
  isFieldRequired,
  isFieldVisible,
  resolveNextStep,
  validateStep,
  type DefaultValidationMessages,
  type FormValues,
} from '../../lib/forms/conditions';
import { cx, formPart, partToken } from '../../lib/forms/parts';
import type { FormFieldModel, FormSchemaModel, FormSettingsModel } from '../../lib/forms/types';
import { FormFieldView } from './FormFieldView';
import { useTranslation } from '@/i18n/I18nProvider';

/**
 * The real, interactive form — the same thing a visitor gets, minus the network.
 *
 * Conditional visibility, conditional requirement, branching, validation and the
 * completion state all run here from the same declarative model the published
 * runtime consumes, so what the author tries in the Studio is what ships.
 *
 * Presentation is not decided here. Structure, `data-part` hooks and classes
 * come from the shared part map (resources/tailwind/forms.json) by way of
 * `FormFieldView`, exactly as `FormRenderer` does on the server — the canvas
 * compiles that same map into CSS. What this file adds is behaviour and the
 * authoring affordances (selection, "hidden by a rule"), nothing visual.
 */
export function FormPreview({
  schema,
  settings,
  selectedFieldId,
  selectedStepId,
  onSelectField,
  onSelectStep,
  onAddFields,
  onDropField,
  onRenameField,
  interactive = true,
}: {
  schema: FormSchemaModel;
  settings: FormSettingsModel;
  selectedFieldId?: string | null;
  selectedStepId?: string | null;
  onSelectField?: (fieldId: string) => void;
  onSelectStep?: (stepId: string) => void;
  /** Takes the author to the fields panel — it may be collapsed on a narrow window. */
  onAddFields?: () => void;
  /** A field type from the library or an existing field was dropped between fields. */
  onDropField?: (drop: { type: string; fieldType?: string; fieldId?: string; stepId: string; index: number }) => void;
  /** A label was edited in place, by double-clicking it. */
  onRenameField?: (fieldId: string, label: string) => void;
  interactive?: boolean;
}) {
  const { t } = useTranslation();
  const [dropAt, setDropAt] = useState<number | null>(null);
  const [values, setValues] = useState<FormValues>(() => initialValues(schema));
  const [errors, setErrors] = useState<Record<string, string>>({});
  const [history, setHistory] = useState<string[]>([]);
  const [currentStepId, setCurrentStepId] = useState<string>(schema.steps[0]?.id ?? '');
  const [completed, setCompleted] = useState(false);
  const schemaSignature = useMemo(() => schema.steps.map((step) => `${step.id}:${step.fields.map((f) => f.key).join(',')}`).join('|'), [schema]);
  const previousSignature = useRef(schemaSignature);

  // Keep answers while the author edits, but re-seed when the shape changes.
  useEffect(() => {
    if (previousSignature.current === schemaSignature) return;
    previousSignature.current = schemaSignature;
    setValues((current) => {
      const seeded = initialValues(schema);
      for (const key of Object.keys(seeded)) {
        if (key in current) seeded[key] = current[key];
      }
      return seeded;
    });
    setErrors({});
    setCompleted(false);
  }, [schema, schemaSignature]);

  // Following the selection keeps the canvas and the inspector in agreement.
  //
  // Only a *new* selection moves the preview. Re-asserting the standing one on
  // every render would pin the canvas to the selected field's step, and since
  // touching any control selects its field, the visitor could never get past
  // step one: the step the author is on and the field the author last touched
  // would take turns overruling each other.
  const previousSelectedFieldId = useRef(selectedFieldId);
  useEffect(() => {
    if (selectedFieldId === previousSelectedFieldId.current) return;
    previousSelectedFieldId.current = selectedFieldId;
    if (!selectedFieldId) return;
    const owner = schema.steps.find((step) => step.fields.some((field) => field.id === selectedFieldId));
    if (owner) {
      setCurrentStepId(owner.id);
      setCompleted(false);
    }
  }, [schema.steps, selectedFieldId]);

  const previousSelectedStepId = useRef(selectedStepId);
  useEffect(() => {
    if (selectedStepId === previousSelectedStepId.current) return;
    previousSelectedStepId.current = selectedStepId;
    if (selectedStepId && schema.steps.some((step) => step.id === selectedStepId)) {
      setCurrentStepId(selectedStepId);
      setCompleted(false);
    }
  }, [schema.steps, selectedStepId]);

  useEffect(() => {
    if (!schema.steps.some((step) => step.id === currentStepId)) {
      setCurrentStepId(schema.steps[0]?.id ?? '');
    }
  }, [currentStepId, schema.steps]);

  const step = schema.steps.find((item) => item.id === currentStepId) ?? schema.steps[0];
  const stepIndex = schema.steps.findIndex((item) => item.id === step?.id);
  const conversation = settings.steps.presentation === 'conversation' && schema.steps.length > 1;
  // A question asked alone needs no second label above its answer.
  const labelHidden = conversation && (step?.fields.filter((field) => field.type !== 'hidden').length ?? 0) === 1;
  const nextStep = step ? resolveNextStep(schema, step.id, values) : null;
  const isLast = nextStep === null;

  const validationDefaults = useMemo<DefaultValidationMessages>(() => ({
    required: (label) => t('web.forms.validation.required', { label }),
    email: (label) => t('web.forms.validation.email', { label }),
    url: (label) => t('web.forms.validation.url', { label }),
    tel: (label) => t('web.forms.validation.tel', { label }),
    number: (label) => t('web.forms.validation.number', { label }),
    min: (label, min) => t('web.forms.validation.min', { label, min }),
    max: (label, max) => t('web.forms.validation.max', { label, max }),
    min_length: (label, count) => t('web.forms.validation.min_length', { label, count }),
    max_length: (label, count) => t('web.forms.validation.max_length', { label, count }),
    pattern: (label) => t('web.forms.validation.pattern', { label }),
    min_selected: (label, count) => t('web.forms.validation.min_selected', { label, count }),
    max_selected: (label, count) => t('web.forms.validation.max_selected', { label, count }),
  }), [t]);

  const setValue = useCallback((key: string, value: unknown) => {
    setValues((current) => ({ ...current, [key]: value }));
    setErrors((current) => {
      if (!(key in current)) return current;
      const next = { ...current };
      delete next[key];
      return next;
    });
  }, []);

  const advance = () => {
    if (!step) return;
    const stepErrors = validateStep(step, values, validationDefaults);
    setErrors(stepErrors);
    if (Object.keys(stepErrors).length > 0) return;
    if (isLast) {
      setCompleted(true);
      return;
    }
    setHistory((current) => [...current, step.id]);
    setCurrentStepId(nextStep!.id);
    onSelectStep?.(nextStep!.id);
  };

  const goBack = () => {
    setHistory((current) => {
      const previous = current[current.length - 1];
      if (previous) {
        setCurrentStepId(previous);
        setErrors({});
        onSelectStep?.(previous);
      }
      return current.slice(0, -1);
    });
  };

  const restart = () => {
    setValues(initialValues(schema));
    setErrors({});
    setHistory([]);
    setCompleted(false);
    setCurrentStepId(schema.steps[0]?.id ?? '');
  };

  if (!step) {
    return <p className={cx('nc nc-form-help nc-html-p', formPart('help'))}>{t('web.forms.studio.form_no_steps')}</p>;
  }

  if (completed) {
    return (
      <div className={cx('nc nc-form nc-html-form', formPart('form'))}>
        <div className={cx('nc nc-form-success', formPart('success'))} data-part="success" role="status">
          <div className="flex h-8 w-8 items-center justify-center rounded-full bg-[var(--color-success)]/15 text-[var(--color-success)]">
            <Check className="h-4 w-4" />
          </div>
          {settings.success.heading && (
            <h2 className={cx('nc nc-form-success-heading nc-html-h2', formPart('successHeading'))} data-part="success-heading">
              {settings.success.heading}
            </h2>
          )}
          <p className="nc nc-html-p" data-part="success-message">{settings.success.message}</p>
          {settings.success.mode === 'redirect' && (
            <p className={cx('nc nc-form-help nc-html-p', formPart('help'))} data-part="help">
              {t('web.forms.studio.visitor_would_now_sent')} <code>{settings.success.redirect_url}</code>.
            </p>
          )}
          <button
            type="button"
            className={cx('nc nc-form-button nc-form-button--back nc-html-button self-start', formPart('buttonBack'))}
            data-part="back"
            onClick={restart}
          >
            {t('common.try_again')}
          </button>
        </div>
      </div>
    );
  }

  const answeredCount = activeFields(schema, values).filter((field) => !!values[field.key] && values[field.key] !== '').length;

  return (
    <form
      className={cx('nc nc-form nc-html-form', formPart('form'))}
      data-nc-preview="1"
      onSubmit={(event) => {
        // A Studio preview never submits: it runs the same rules and stops at
        // the success state the visitor would see.
        event.preventDefault();
        advance();
      }}
      noValidate
    >
      {schema.steps.length > 1 && settings.steps.indicator !== 'none' && (
        <StepIndicator schema={schema} settings={settings} currentIndex={stepIndex} position={history.length + 1} conversation={conversation} onSelect={(id) => { setCurrentStepId(id); onSelectStep?.(id); }} />
      )}

      <fieldset
        className={cx('nc nc-form-step nc-html-fieldset', formPart('step'), conversation && formPart('stepEnter'), selectedStepId === step.id && 'nc-preview-selected')}
        data-part="step"
        data-nc-step={step.id}
        data-nc-step-index={stepIndex}
        onClick={(event) => {
          if (event.target === event.currentTarget) onSelectStep?.(step.id);
        }}
      >
        {(schema.steps.length > 1 || step.description) && (
          <legend className={cx('nc nc-form-step-title nc-html-legend', formPart(conversation ? 'stepQuestion' : 'stepTitle'))} data-part="step-title">
            {fillTemplate(step.title, schema, values)}
          </legend>
        )}
        {step.description && (
          <p className={cx('nc nc-form-step-description nc-html-p', formPart('stepDescription'))} data-part="step-description">
            {fillTemplate(step.description, schema, values)}
          </p>
        )}
        {step.review && (
          <div className={cx('nc nc-form-review', formPart('review'))} data-part="review">
            {history.flatMap((stepId) => {
              const passed = schema.steps.find((item) => item.id === stepId);
              return (passed?.fields ?? [])
                .filter((field) => field.type !== 'hidden' && isFieldVisible(field, values) && answerText(field, values[field.key]) !== '')
                .map((field) => (
                  <button
                    type="button"
                    key={field.id}
                    className={cx('nc nc-form-review-item', formPart('reviewItem'))}
                    data-part="review-item"
                    onClick={() => {
                      setHistory((current) => current.slice(0, current.indexOf(stepId)));
                      setCurrentStepId(stepId);
                      onSelectStep?.(stepId);
                    }}
                  >
                    <span className={cx('nc', formPart('reviewTerm'))} data-part="review-term">{field.label}</span>
                    <span className={cx('nc', formPart('reviewValue'))} data-part="review-value">{answerText(field, values[field.key])}</span>
                    <span className={cx('nc', formPart('reviewEdit'))} data-part="review-edit" aria-hidden="true">{t('web.forms.studio.review_edit')}</span>
                  </button>
                ));
            })}
          </div>
        )}

        <div
          className={cx('nc nc-form-fields', formPart('fields'), dropAt === 0 && step.fields.length === 0 && 'nc-preview-drop-inside')}
          data-part="fields"
          // An empty step is one drop target; with fields in it, each field
          // decides whether the drop lands before or after it.
          onDragOver={onDropField && step.fields.length === 0 ? (event) => { if (event.dataTransfer.types.includes(FIELD_DRAG_TYPE)) { event.preventDefault(); setDropAt(0); } } : undefined}
          onDragLeave={onDropField && step.fields.length === 0 ? () => setDropAt(null) : undefined}
          onDrop={onDropField && step.fields.length === 0 ? (event) => {
            const payload = readFieldDrag(event);
            setDropAt(null);
            if (!payload) return;
            event.preventDefault();
            onDropField({ type: FIELD_DRAG_TYPE, ...payload, stepId: step.id, index: 0 });
          } : undefined}
        >
          {step.fields.map((field, index) => (
            <PreviewField
              key={field.id}
              field={field}
              values={values}
              error={errors[field.key]}
              selected={selectedFieldId === field.id}
              interactive={interactive}
              dropIndicator={dropAt === index ? 'before' : dropAt === index + 1 && index === step.fields.length - 1 ? 'after' : null}
              conversation={conversation}
              labelHidden={labelHidden}
              onSelect={() => onSelectField?.(field.id)}
              onChange={(value) => setValue(field.key, value)}
              onRename={onRenameField ? (label) => onRenameField(field.id, label) : undefined}
              onDragOverField={onDropField ? (side) => setDropAt(index + (side === 'after' ? 1 : 0)) : undefined}
              onDragLeaveField={onDropField ? () => setDropAt(null) : undefined}
              onDropOnField={onDropField ? (payload, side) => {
                setDropAt(null);
                onDropField({ type: FIELD_DRAG_TYPE, ...payload, stepId: step.id, index: index + (side === 'after' ? 1 : 0) });
              } : undefined}
            />
          ))}
          {step.fields.length === 0 && (
            <p className={cx('nc nc-form-help nc-html-p col-span-6', formPart('help'))} data-part="help">
              {t('web.forms.studio.step_has_no_fields')}{' '}
              {onAddFields ? (
                <button type="button" className="underline underline-offset-2" onClick={onAddFields}>{t('web.forms.studio.add_field')}</button>
              ) : (
                t('web.forms.studio.add_left_panel')
              )}
            </p>
          )}
        </div>
      </fieldset>

      <div className={cx('nc nc-form-actions', formPart('actions'))} data-part="actions">
        {history.length > 0 && settings.steps.allow_back && (
          <button
            type="button"
            className={cx('nc nc-form-button nc-form-button--back nc-html-button', formPart('buttonBack'))}
            data-part="back"
            onClick={goBack}
          >
            {settings.steps.back_label}
          </button>
        )}
        <button
          type="submit"
          className={cx('nc nc-form-button nc-html-button', isLast ? 'nc-form-button--submit' : 'nc-form-button--next', formPart('button'))}
          data-part={isLast ? 'submit' : 'next'}
        >
          {isLast ? settings.submit_label : settings.steps.next_label}
        </button>
        {conversation && (
          <span className={cx('nc nc-form-key-hint', formPart('keyHint'))} data-part="key-hint" aria-hidden="true">{t('web.forms.studio.key_hint_enter')}</span>
        )}
        {!isLast && nextStep && (
          <span className={cx('nc nc-form-help', formPart('help'))} data-part="help">{t('web.forms.studio.next_title', { title: nextStep.title })}</span>
        )}
      </div>

      {Object.keys(errors).length > 0 && (
        <p
          className={cx('nc nc-form-status nc-html-p flex items-center gap-1.5', formPart('status'))}
          data-part="status"
          data-nc-tone="error"
          role="status"
          aria-live="polite"
        >
          <AlertCircle className="h-3.5 w-3.5 shrink-0" />
          {t('web.forms.studio.correct_highlighted_fields', { count: Object.keys(errors).length })}
        </p>
      )}
      <p className={cx('nc nc-form-help nc-html-p', formPart('help'))} data-part="help">
        {t('web.forms.studio.interactive_preview_status', { step: stepIndex + 1, total: schema.steps.length, answered: answeredCount })}
      </p>
    </form>
  );
}

function StepIndicator({
  schema,
  settings,
  currentIndex,
  position,
  conversation,
  onSelect,
}: {
  schema: FormSchemaModel;
  settings: FormSettingsModel;
  currentIndex: number;
  /** How many questions the visitor has seen, this one included. */
  position: number;
  conversation: boolean;
  onSelect: (stepId: string) => void;
}) {
  const { t } = useTranslation();
  const mode = settings.steps.indicator;

  // A conversation counts questions along the route taken and shows a bar.
  if (conversation) {
    const total = Math.max(schema.steps.length, position);

    return (
      <div className="nc nc-form-progress nc-form-progress--conversation" data-part="indicator" data-nc-indicator={mode}>
        {mode !== 'progress' && (
          <p className={cx('nc nc-html-p', formPart('progressLabel'))} data-part="indicator-label">
            {t('web.forms.studio.question_of', { step: position, total })}
          </p>
        )}
        <div className={cx('nc', formPart('progressTrack'))} data-part="indicator-track" aria-hidden="true">
          <div className={cx('nc', formPart('progressFill'))} data-part="indicator-fill" style={{ scale: `${position / total} 1` }} />
        </div>
      </div>
    );
  }

  return (
    <div className={`nc nc-form-progress nc-form-progress--${partToken(mode)}`} data-part="indicator" data-nc-indicator={mode}>
      {mode === 'counter' && (
        <p className={cx('nc nc-form-help nc-html-p', formPart('help'))} data-part="indicator-label">
          {t('web.forms.studio.step_of', { step: currentIndex + 1, total: schema.steps.length })}
        </p>
      )}
      {mode === 'progress' && (
        <progress className="nc nc-html-progress w-full" data-part="indicator-bar" value={currentIndex + 1} max={schema.steps.length} />
      )}
      {mode === 'titles' && (
        <ol className={cx('nc nc-form-progress-list nc-html-ol', formPart('progressList'))} data-part="indicator-list">
          {schema.steps.map((step, index) => (
            <li
              key={step.id}
              className={cx('nc nc-html-li cursor-pointer', formPart('progressItem'))}
              data-part="indicator-item"
              aria-current={index === currentIndex ? 'step' : undefined}
              onClick={(event) => { event.stopPropagation(); onSelect(step.id); }}
            >
              {step.title}
            </li>
          ))}
        </ol>
      )}
    </div>
  );
}

/**
 * A field on the authoring canvas: the canonical rendering, plus the authoring
 * affordances that exist only here — selection, a grip to drag it, a drop
 * indicator, a label edited in place, and the "hidden by a rule" note.
 */
function PreviewField({
  field,
  values,
  error,
  selected,
  interactive,
  dropIndicator,
  onSelect,
  onChange,
  onRename,
  onDragOverField,
  onDragLeaveField,
  onDropOnField,
  conversation = false,
  labelHidden = false,
}: {
  conversation?: boolean;
  labelHidden?: boolean;
  field: FormFieldModel;
  values: FormValues;
  error?: string;
  selected: boolean;
  interactive: boolean;
  dropIndicator: 'before' | 'after' | null;
  onSelect: () => void;
  onChange: (value: unknown) => void;
  onRename?: (label: string) => void;
  onDragOverField?: (side: 'before' | 'after') => void;
  onDragLeaveField?: () => void;
  onDropOnField?: (payload: { fieldType?: string; fieldId?: string }, side: 'before' | 'after') => void;
}) {
  const { t } = useTranslation();
  const visible = isFieldVisible(field, values);
  const [editing, setEditing] = useState<{ top: number; left: number; width: number; height: number; value: string } | null>(null);

  // A hidden field stays on the canvas while it is selected, so the author can
  // see what the rule is doing; a visitor would simply not have it.
  if (!visible && !selected) {
    return null;
  }

  const side = (event: React.DragEvent): 'before' | 'after' => {
    const rect = event.currentTarget.getBoundingClientRect();
    return event.clientY - rect.top < rect.height / 2 ? 'before' : 'after';
  };

  // Double-clicking a label edits it where it is: an input laid exactly over
  // the label, so nothing about the canonical markup changes.
  const startEditing = (event: React.MouseEvent<HTMLDivElement>) => {
    if (!onRename || field.type === 'hidden') return;
    const wrapper = event.currentTarget;
    const label = wrapper.querySelector<HTMLElement>('[data-part="label"]');
    if (!label) return;
    const wrapperRect = wrapper.getBoundingClientRect();
    const rect = label.getBoundingClientRect();
    event.preventDefault();
    setEditing({ top: rect.top - wrapperRect.top, left: rect.left - wrapperRect.left, width: Math.max(rect.width, 120), height: rect.height, value: field.label });
  };

  const commitEditing = (cancel = false) => {
    if (!editing) return;
    if (!cancel && editing.value.trim() && editing.value !== field.label) onRename?.(editing.value.trim());
    setEditing(null);
  };

  return (
    <FormFieldView
      field={field}
      conversation={conversation}
      labelHidden={labelHidden}
      state={{
        value: values[field.key] ?? defaultValueFor(field),
        error,
        required: isFieldRequired(field, values),
        visible,
      }}
      disabled={!interactive}
      wrapperClassName={cx(
        'nc-preview-field',
        selected && 'nc-preview-selected',
        !visible && 'nc-preview-hidden',
        dropIndicator === 'before' && 'nc-preview-drop-before',
        dropIndicator === 'after' && 'nc-preview-drop-after',
      )}
      wrapperProps={{
        onClick: (event) => {
          event.stopPropagation();
          onSelect();
        },
        onDoubleClick: startEditing,
        draggable: !!onDropOnField && !editing,
        onDragStart: onDropOnField ? (event) => { event.stopPropagation(); writeFieldDrag(event, { fieldId: field.id }); } : undefined,
        onDragOver: onDragOverField ? (event) => {
          if (!event.dataTransfer.types.includes(FIELD_DRAG_TYPE)) return;
          event.preventDefault();
          event.stopPropagation();
          onDragOverField(side(event));
        } : undefined,
        onDragLeave: onDragLeaveField,
        onDrop: onDropOnField ? (event) => {
          const payload = readFieldDrag(event);
          if (!payload || payload.fieldId === field.id) { onDragLeaveField?.(); return; }
          event.preventDefault();
          event.stopPropagation();
          onDropOnField(payload, side(event));
        } : undefined,
        title: onRename ? t('web.forms.studio.click_select_double_click') : undefined,
      }}
      onChange={onChange}
    >
      {!visible && <span className="nc-preview-badge">{t('web.forms.studio.hidden_rule_these_answers')}</span>}
      {editing && (
        <input
          className="nc-preview-label-edit"
          style={{ top: editing.top, left: editing.left, width: editing.width, height: editing.height }}
          value={editing.value}
          autoFocus
          aria-label={t('web.forms.studio.field_label')}
          onFocus={(event) => event.currentTarget.select()}
          onChange={(event) => setEditing({ ...editing, value: event.target.value })}
          onBlur={() => commitEditing()}
          onKeyDown={(event) => {
            if (event.key === 'Enter') { event.preventDefault(); commitEditing(); }
            if (event.key === 'Escape') { event.preventDefault(); commitEditing(true); }
            event.stopPropagation();
          }}
          onClick={(event) => event.stopPropagation()}
        />
      )}
    </FormFieldView>
  );
}

/**
 * An answer as the visitor gave it: option labels rather than stored values.
 * The Studio's twin of the published runtime's `displayValue()`.
 */
function answerText(field: FormFieldModel, value: unknown): string {
  if (value === null || value === undefined || value === '' || value === false) return '';
  if (field.type === 'checkbox') return value === true ? '✓' : '';
  const labels = new Map(field.options.map((option) => [option.value, option.label]));
  const list = Array.isArray(value) ? value : [value];

  return list.map((item) => labels.get(String(item)) ?? String(item).trim()).filter(Boolean).join(', ');
}

/**
 * `{{key}}` in a step text, filled from the answers — the same tidy-up as
 * `FormRenderer::fillTemplate()`: an empty placeholder takes the comma or
 * space before the punctuation with it.
 */
function fillTemplate(text: string, schema: FormSchemaModel, values: FormValues): string {
  if (!text.includes('{{')) return text;
  const fields = new Map(schema.steps.flatMap((step) => step.fields).map((field) => [field.key, field]));

  return text
    .replace(/\{\{\s*([a-z][a-z0-9_]*)\s*\}\}/g, (_match, key: string) => {
      const field = fields.get(key);
      const answer = field ? answerText(field, values[key]) : '';
      return answer.length > 60 ? `${answer.slice(0, 59)}…` : answer;
    })
    .replace(/[ \t]*,[ \t]*([?!.:;])/g, '$1')
    .replace(/[ \t]+([?!.,:;])/g, '$1')
    .replace(/[ \t]{2,}/g, ' ')
    .trim();
}

