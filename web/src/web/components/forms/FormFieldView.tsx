/**
 * The canonical field rendering, in React.
 *
 * Structure and classes here follow `NCanvas\Engine\Forms\FormRenderer`
 * one-to-one — same wrappers, same `data-part` hooks, same part classes out of
 * resources/tailwind/forms.json. The published page and the interactive
 * preview therefore render the same field; only behaviour differs, and that is
 * passed in.
 *
 * Nothing in here styles a field directly. If a field looks wrong, the part map
 * is the place to fix it, not this file.
 */
import { cx, fieldWidthClasses, formPart, formParts, partToken } from '../../lib/forms/parts';
import type { FormFieldModel } from '../../lib/forms/types';
import { useTranslation } from '@/i18n/I18nProvider';
import { useRichTranslation } from '@/i18n/rich';

export interface FieldViewState {
  /** The current answer, already defaulted by the caller. */
  value: unknown;
  /** Validation message for this field, if the caller has one. */
  error?: string;
  /** Required *right now*, after conditional requirement has been resolved. */
  required: boolean;
  /** Visible right now, after conditional visibility has been resolved. */
  visible: boolean;
}

/**
 * One field, wrapper included.
 *
 * `children` is where an authoring surface adds its own affordances (a
 * selection badge, a drag handle); they sit inside the wrapper but outside the
 * canonical label/control/error structure, so they cannot disturb it.
 */
export function FormFieldView({
  field,
  state,
  disabled = false,
  wrapperClassName,
  wrapperProps,
  children,
  onChange,
  conversation = false,
  labelHidden = false,
}: {
  field: FormFieldModel;
  state: FieldViewState;
  /** Choices as cards — the form's `conversation` presentation. */
  conversation?: boolean;
  /** The step title already asks this field's question; the label is for screen readers. */
  labelHidden?: boolean;
  disabled?: boolean;
  wrapperClassName?: string;
  wrapperProps?: React.HTMLAttributes<HTMLDivElement>;
  children?: React.ReactNode;
  onChange: (value: unknown) => void;
}) {
  const { value, error, required } = state;
  const helpId = `${field.id}-help`;
  const errorId = `${field.id}-error`;
  const describedBy = cx(field.description ? helpId : '', error ? errorId : '') || undefined;

  const isGroup = field.type === 'radio' || field.type === 'checkbox_group';
  const isCheckbox = field.type === 'checkbox';

  const control = (
    <FormControl
      field={field}
      value={value}
      disabled={disabled}
      invalid={!!error}
      describedBy={describedBy}
      onChange={onChange}
      conversation={conversation}
    />
  );
  const labelClasses = cx(formPart('label'), labelHidden && formPart('labelHidden'));

  return (
    <div
      {...wrapperProps}
      className={cx(
        'nc nc-form-field',
        `nc-form-field--${partToken(field.type)}`,
        `nc-form-field--${partToken(field.layout.width)}`,
        formPart('field'),
        fieldWidthClasses(field.layout.width),
        wrapperClassName,
      )}
      data-part="field"
      data-nc-field-wrapper={field.key}
    >
      {children}

      {field.type === 'hidden' ? (
        <HiddenFieldNote field={field} />
      ) : isGroup ? (
        <fieldset
          className={cx('nc nc-form-group nc-html-fieldset', formPart('group'))}
          data-part="group"
          aria-describedby={describedBy}
        >
          <legend className={cx('nc nc-form-label nc-html-legend', labelClasses)} data-part="label">
            {field.label}
            <RequiredMark required={required} />
          </legend>
          <HelpText field={field} id={helpId} />
          {control}
        </fieldset>
      ) : isCheckbox ? (
        <>
          <div className={cx('nc nc-form-checkbox', formPart('checkbox'))} data-part="control">
            {control}
            <label
              className={cx('nc nc-form-label nc-html-label', formParts('label', 'checkboxLabel'))}
              data-part="label"
              htmlFor={field.id}
            >
              {field.label}
              <RequiredMark required={required} />
            </label>
          </div>
          <HelpText field={field} id={helpId} />
        </>
      ) : (
        <>
          <label className={cx('nc nc-form-label nc-html-label', labelClasses)} data-part="label" htmlFor={field.id}>
            {field.label}
            <RequiredMark required={required} />
          </label>
          {/* In a conversation the hint sits under its input, so inputs side by side stay level. */}
          {!conversation && <HelpText field={field} id={helpId} />}
          {control}
          {conversation && <HelpText field={field} id={helpId} />}
        </>
      )}

      {error && (
        <p
          className={cx('nc nc-form-error nc-html-p', formPart('error'))}
          data-part="error"
          id={errorId}
          data-nc-error-for={field.key}
          role="alert"
        >
          {error}
        </p>
      )}
    </div>
  );
}

function RequiredMark({ required }: { required: boolean }) {
  if (!required) return null;

  return (
    <span className={cx('nc nc-form-required', formPart('required'))} data-part="required" aria-hidden="true">
      *
    </span>
  );
}

/**
 * A checkbox or radio drawn by the theme: the input keeps its behaviour with
 * the native appearance removed, and a mark in the same grid cell shows the
 * checked state — the published renderer's `toggle()`.
 */
function Toggle({ radio, children }: { radio: boolean; children: React.ReactNode }) {
  return (
    <span className={cx('nc nc-form-toggle nc-html-span', formPart('toggle'))} data-part="toggle">
      {children}
      <svg className={cx('nc nc-form-toggle-mark nc-html-svg', formPart('toggleMark'))} data-part="toggle-mark" viewBox="0 0 16 16" fill="none" aria-hidden="true" focusable="false">
        {radio ? (
          <circle cx="8" cy="8" r="3.25" fill="currentColor" />
        ) : (
          <path d="M3.75 8.25 6.75 11.25 12.25 5" stroke="currentColor" strokeWidth="1.75" strokeLinecap="round" strokeLinejoin="round" />
        )}
      </svg>
    </span>
  );
}

function HelpText({ field, id }: { field: FormFieldModel; id: string }) {
  if (!field.description) return null;

  return (
    <p className={cx('nc nc-form-help nc-html-p', formPart('help'))} data-part="help" id={id}>
      {field.description}
    </p>
  );
}

/**
 * A hidden field has no visitor-facing rendering; the authoring surfaces need
 * to see that it is there, so it is shown as help text rather than as nothing.
 */
function HiddenFieldNote({ field }: { field: FormFieldModel }) {
  const { t } = useTranslation();
  const rt = useRichTranslation();
  const source = field.layout.source && field.layout.source !== 'static' ? field.layout.source.replace('_', ' ') : null;

  return (
    <p className={cx('nc nc-form-help nc-html-p', formPart('help'))} data-part="help">
      {rt('web.forms.studio.hidden_value_key', { key: field.key })}
      {source ? t('web.forms.studio.from_source', { source }) : ''}
    </p>
  );
}

/** The control alone — the `data-part="control"` element for every field type. */
export function FormControl({
  field,
  value,
  disabled,
  invalid,
  describedBy,
  onChange,
  conversation = false,
}: {
  field: FormFieldModel;
  value: unknown;
  disabled: boolean;
  invalid: boolean;
  describedBy?: string;
  onChange: (value: unknown) => void;
  conversation?: boolean;
}) {
  const { t } = useTranslation();
  const common = {
    id: field.id,
    'data-part': 'control',
    'data-nc-field': field.key,
    disabled,
    'aria-describedby': describedBy,
    'aria-invalid': invalid ? true : undefined,
    'aria-required': field.required ? true : undefined,
    placeholder: field.placeholder ?? undefined,
  } as const;

  if (field.type === 'textarea') {
    return (
      <textarea
        {...common}
        className={cx('nc nc-form-control nc-html-textarea', formParts('control', 'textarea'))}
        rows={field.layout.rows ?? 4}
        minLength={field.validation.min_length ?? undefined}
        maxLength={field.validation.max_length ?? undefined}
        value={String(value ?? '')}
        onChange={(event) => onChange(event.target.value)}
      />
    );
  }

  if (field.type === 'select') {
    const multiple = !!field.layout.multiple;
    const select = (
      <select
        {...common}
        className={cx('nc nc-form-control nc-html-select', formPart('control'), !multiple && formPart('select'))}
        multiple={multiple}
        value={multiple ? (Array.isArray(value) ? (value as string[]) : []) : String(value ?? '')}
        onChange={(event) =>
          onChange(multiple ? Array.from(event.target.selectedOptions).map((option) => option.value) : event.target.value)
        }
      >
        {!multiple && <option className="nc-html-option" value="">{field.placeholder ?? t('web.forms.studio.select_option')}</option>}
        {field.options.map((option) => (
          <option className="nc-html-option" key={option.value} value={option.value}>{option.label}</option>
        ))}
      </select>
    );
    if (multiple) return select;

    // A single select draws its own chevron, as the published renderer does.
    return (
      <div className={cx('nc nc-form-select', formPart('selectWrap'))} data-part="select">
        {select}
        <svg className={cx('nc nc-form-select-icon nc-html-svg', formPart('selectIcon'))} data-part="select-icon" viewBox="0 0 16 16" fill="none" aria-hidden="true" focusable="false">
          <path d="M4 6.25 8 10.25 12 6.25" stroke="currentColor" strokeWidth="1.5" strokeLinecap="round" strokeLinejoin="round" />
        </svg>
      </div>
    );
  }

  if (field.type === 'radio' || field.type === 'checkbox_group') {
    const isGroup = field.type === 'checkbox_group';
    const selected = isGroup ? (Array.isArray(value) ? (value as string[]) : []) : [String(value ?? '')];
    const direction = field.layout.direction === 'horizontal' ? 'horizontal' : 'vertical';
    const toggle = (option: { value: string }, optionId: string) => (
      <Toggle radio={!isGroup}>
        <input
          className={cx('nc nc-form-control nc-html-input', formPart('toggleControl'), !isGroup && formPart('toggleControlRadio'))}
          data-part="toggle-control"
          data-nc-field={field.key}
          type={isGroup ? 'checkbox' : 'radio'}
          id={optionId}
          name={field.id}
          value={option.value}
          disabled={disabled}
          checked={selected.includes(option.value)}
          onChange={(event) => {
            if (!isGroup) return onChange(option.value);
            const next = new Set(selected.filter(Boolean));
            if (event.target.checked) next.add(option.value);
            else next.delete(option.value);
            onChange([...next]);
          }}
        />
      </Toggle>
    );

    // In a conversation every option is a card, and the card is the label —
    // the published renderer's `renderChoices()`.
    if (conversation) {
      return (
        <div className={cx('nc nc-form-choices', formPart('choices'))} data-part="choices">
          {field.options.map((option, index) => {
            const optionId = `${field.id}-${index}`;

            return (
              <label className={cx('nc nc-form-choice nc-html-label', formPart('choice'))} data-part="choice" htmlFor={optionId} key={option.value}>
                {toggle(option, optionId)}
                <span className={cx('nc nc-form-choice-text', formPart('choiceText'))} data-part="choice-text">
                  <span className={cx('nc nc-form-choice-label', formPart('choiceLabel'))} data-part="choice-label">{option.label}</span>
                  {option.description && (
                    <span className={cx('nc nc-form-choice-hint', formPart('choiceHint'))} data-part="choice-hint">{option.description}</span>
                  )}
                </span>
              </label>
            );
          })}
        </div>
      );
    }

    return (
      <div
        className={cx(
          'nc nc-form-options',
          `nc-form-options--${direction}`,
          formPart('options'),
          direction === 'horizontal' && formPart('optionsHorizontal'),
        )}
        data-part="options"
      >
        {field.options.map((option, index) => {
          const optionId = `${field.id}-${index}`;

          return (
            <div className={cx('nc nc-form-option', formPart('option'))} data-part="option" key={option.value}>
              {toggle(option, optionId)}
              <label
                className={cx('nc nc-form-option-label nc-html-label', formPart('optionLabel'))}
                data-part="option-label"
                htmlFor={optionId}
              >
                {option.label}
              </label>
            </div>
          );
        })}
      </div>
    );
  }

  if (field.type === 'checkbox') {
    return (
      <Toggle radio={false}>
        <input
          {...common}
          data-part="toggle-control"
          className={cx('nc nc-form-control nc-html-input', formPart('toggleControl'))}
          type="checkbox"
          checked={value === true}
          onChange={(event) => onChange(event.target.checked)}
        />
      </Toggle>
    );
  }

  if (field.type === 'file') {
    return (
      <input
        {...common}
        className={cx('nc nc-form-control nc-html-input', formPart('control'))}
        type="file"
        multiple={(field.validation.max_files ?? 1) > 1}
        accept={(field.validation.accept ?? []).join(',') || undefined}
        onChange={(event) => onChange(Array.from(event.target.files ?? []).map((file) => file.name))}
      />
    );
  }

  const inputType = field.type === 'datetime' ? 'datetime-local' : field.type;

  return (
    <input
      {...common}
      className={cx('nc nc-form-control nc-html-input', formPart('control'))}
      type={inputType}
      value={String(value ?? '')}
      min={field.validation.min != null ? String(field.validation.min) : undefined}
      max={field.validation.max != null ? String(field.validation.max) : undefined}
      step={field.validation.step ?? undefined}
      minLength={field.validation.min_length ?? undefined}
      maxLength={field.validation.max_length ?? undefined}
      pattern={field.validation.pattern ?? undefined}
      autoComplete={field.accessibility.autocomplete ?? undefined}
      onChange={(event) => onChange(event.target.value)}
    />
  );
}
