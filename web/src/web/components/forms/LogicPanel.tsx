import { AlertTriangle, ArrowRight, Eye, GitBranch, Info, ShieldCheck } from 'lucide-react';

import { BUILDER_CHROME } from '../builder/BuilderChrome';
import { CONDITION_OPERATOR_LABELS, errorsOf, hasConditions, type SchemaIssue } from '../../lib/forms/schema';
import { SUBMIT_TARGET, type ConditionGroup, type FormSchemaModel } from '../../lib/forms/types';
import { useTranslation } from '@/i18n/I18nProvider';

/**
 * Every rule in the form, in one readable place.
 *
 * The inspectors are where rules are written; this panel is where they are
 * understood — which fields depend on which answers, and where each step can
 * lead. It doubles as the problem list, so a broken rule is never invisible.
 */
export function LogicPanel({
  schema,
  issues,
  onSelectField,
  onSelectStep,
}: {
  schema: FormSchemaModel;
  issues: SchemaIssue[];
  onSelectField: (fieldId: string) => void;
  onSelectStep: (stepId: string) => void;
}) {
  const { t } = useTranslation();
  const conditionalFields = schema.steps.flatMap((step) =>
    step.fields
      .filter((field) => hasConditions(field.visible_when) || hasConditions(field.required_when))
      .map((field) => ({ step, field })),
  );
  const branchingSteps = schema.steps.filter((step) => step.next.rules.length > 0 || step.next.default);
  const problems = errorsOf(issues);
  const warnings = issues.filter((issue) => issue.level === 'warning');

  const describe = (group: ConditionGroup): string => {
    const parts = group.conditions.map((condition) => {
      const field = schema.steps.flatMap((step) => step.fields).find((item) => item.key === condition.field);
      const operator = CONDITION_OPERATOR_LABELS[condition.operator] ? t(CONDITION_OPERATOR_LABELS[condition.operator]) : condition.operator;
      const value = Array.isArray(condition.value) ? condition.value.join(' / ') : String(condition.value ?? '');
      return `${field?.label ?? condition.field} ${operator}${value ? ` "${value}"` : ''}`;
    });
    return parts.join(group.operator === 'any' ? ` ${t('web.forms.studio.logic_or')} ` : ` ${t('web.forms.studio.logic_and')} `);
  };

  const stepTitle = (target: string) =>
    target === SUBMIT_TARGET ? t('web.forms.studio.logic_finish') : schema.steps.find((step) => step.id === target)?.title ?? t('web.forms.studio.logic_missing_step');

  return (
    <div className={`min-h-0 flex-1 overflow-y-auto text-xs ${BUILDER_CHROME.panelPadding}`}>
      {problems.length > 0 && (
        <Section icon={AlertTriangle} title={t('web.forms.studio.problems_count', { count: problems.length })} tone="error">
          {problems.map((issue, index) => (
            <button
              key={index}
              type="button"
              onClick={() => (issue.fieldId ? onSelectField(issue.fieldId) : issue.stepId && onSelectStep(issue.stepId))}
              className="block w-full rounded px-1.5 py-1 text-left leading-relaxed text-[var(--color-danger)] hover:bg-[var(--color-surface)]"
            >
              {t(issue.message, issue.params)}
            </button>
          ))}
        </Section>
      )}

      {warnings.length > 0 && (
        <Section icon={Info} title={t('web.forms.studio.suggestions_count', { count: warnings.length })} tone="warning">
          {warnings.map((issue, index) => (
            <p key={index} className="px-1.5 py-1 leading-relaxed text-[var(--color-fg-muted)]">{t(issue.message, issue.params)}</p>
          ))}
        </Section>
      )}

      <Section icon={Eye} title={t('web.forms.studio.conditional_fields_count', { count: conditionalFields.length })}>
        {conditionalFields.length === 0 ? (
          <p className="px-1.5 py-1 leading-relaxed text-[var(--color-fg-muted)]">
            {t('web.forms.studio.every_field_always_shown')}
          </p>
        ) : (
          conditionalFields.map(({ step, field }) => (
            <button
              key={field.id}
              type="button"
              onClick={() => onSelectField(field.id)}
              className="block w-full rounded px-1.5 py-1 text-left hover:bg-[var(--color-surface)]"
            >
              <span className="font-medium text-[var(--color-fg)]">{field.label || field.key}</span>
              <span className="ml-1 text-2xs text-[var(--color-fg-subtle)]">{step.title}</span>
              {hasConditions(field.visible_when) && (
                <span className="block leading-relaxed text-[var(--color-fg-muted)]">{t('web.forms.studio.shown_value', { value: describe(field.visible_when) })}</span>
              )}
              {hasConditions(field.required_when) && (
                <span className="block leading-relaxed text-[var(--color-fg-muted)]">{t('web.forms.studio.required_value', { value: describe(field.required_when) })}</span>
              )}
            </button>
          ))
        )}
      </Section>

      <Section icon={GitBranch} title={t('web.forms.studio.progression_steps', { count: schema.steps.length })}>
        {schema.steps.length === 1 ? (
          <p className="px-1.5 py-1 leading-relaxed text-[var(--color-fg-muted)]">
            {t('web.forms.studio.step_submitting_finishes_form')}
          </p>
        ) : (
          schema.steps.map((step, index) => {
            const sequential = schema.steps[index + 1];
            return (
              <button
                key={step.id}
                type="button"
                onClick={() => onSelectStep(step.id)}
                className="block w-full rounded px-1.5 py-1 text-left hover:bg-[var(--color-surface)]"
              >
                <span className="font-medium text-[var(--color-fg)]">{step.title}</span>
                {step.next.rules.map((rule) => (
                  <span key={rule.id} className="flex items-start gap-1 leading-relaxed text-[var(--color-fg-muted)]">
                    <ArrowRight className="mt-0.5 h-2.5 w-2.5 shrink-0" />
                    {t('web.forms.studio.rule_if_then', { condition: describe(rule.condition), target: stepTitle(rule.target) })}
                  </span>
                ))}
                <span className="flex items-start gap-1 leading-relaxed text-[var(--color-fg-muted)]">
                  <ArrowRight className="mt-0.5 h-2.5 w-2.5 shrink-0" />
                  {step.next.rules.length > 0 ? t('web.forms.studio.otherwise') : t('web.forms.studio.then')} →{' '}
                  {step.next.default ? stepTitle(step.next.default) : sequential ? sequential.title : t('web.forms.studio.logic_finish')}
                </span>
              </button>
            );
          })
        )}
        {!branchingSteps.length && schema.steps.length > 1 && (
          <p className="px-1.5 py-1 leading-relaxed text-[var(--color-fg-muted)]">
            {t('web.forms.studio.steps_run_order_select')}
          </p>
        )}
      </Section>

      <Section icon={ShieldCheck} title={t('web.forms.studio.guarantees')}>
        <ul className="space-y-1 px-1.5 py-1 leading-relaxed text-[var(--color-fg-muted)]">
          <li>{t('web.forms.studio.rules_may_use_answers')}</li>
          <li>{t('web.forms.studio.branch_cannot_point_deleted')}</li>
          <li>{t('web.forms.studio.everything_checked_checked_again')}</li>
        </ul>
      </Section>
    </div>
  );
}

function Section({
  icon: Icon, title, tone, children,
}: {
  icon: typeof Eye;
  title: string;
  tone?: 'error' | 'warning';
  children: React.ReactNode;
}) {
  // One section label everywhere; only its colour carries the tone.
  const color = tone === 'error' ? 'text-[var(--color-danger)]' : tone === 'warning' ? 'text-[var(--color-warning)]' : 'text-[var(--color-fg-muted)]';
  return (
    <section className="mb-3">
      <p className={`mb-1 flex items-center gap-1.5 px-1.5 ${BUILDER_CHROME.sectionLabelType} ${color}`}>
        <Icon className="h-3.5 w-3.5" />
        {title}
      </p>
      {children}
    </section>
  );
}
