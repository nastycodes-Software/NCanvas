import { AlertTriangle, ArrowRight, Plus, Trash2 } from 'lucide-react';

import { Button } from '@/components/ui/button';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Switch } from '@/components/ui/switch';
import { Textarea } from '@/components/ui/textarea';

import { BUILDER_CHROME } from '../builder/BuilderChrome';
import { InspectorField, InspectorSection } from '../builder/InspectorSection';
import { ConditionEditor } from './ConditionEditor';
import { emptyConditionGroup, fieldsAvailableTo, issuesForStep, newId, type SchemaIssue } from '../../lib/forms/schema';
import { SUBMIT_TARGET, type BranchRule, type FieldTypeDefinition, type FormSchemaModel, type FormStepModel } from '../../lib/forms/types';
import { useTranslation } from '@/i18n/I18nProvider';

/**
 * The step inspector: what this step is, and where it goes next.
 *
 * Branching reads top to bottom — the first matching rule wins, and the default
 * destination covers everything else. Destinations are picked from the steps that
 * exist, so a branch can never point at a step that was deleted.
 */
export function StepInspector({
  step,
  schema,
  fieldTypes,
  issues,
  onChange,
}: {
  step: FormStepModel;
  schema: FormSchemaModel;
  fieldTypes: FieldTypeDefinition[];
  issues: SchemaIssue[];
  onChange: (patch: Partial<FormStepModel>) => void;
}) {
  const { t } = useTranslation();
  const index = schema.steps.findIndex((item) => item.id === step.id);
  const sequential = schema.steps[index + 1];
  const available = fieldsAvailableTo(schema, { stepId: step.id });
  const stepIssues = issuesForStep(issues, step.id);
  const destinations = schema.steps.filter((item) => item.id !== step.id);

  const setNext = (patch: Partial<FormStepModel['next']>) => onChange({ next: { ...step.next, ...patch } });

  const updateRule = (ruleIndex: number, patch: Partial<BranchRule>) =>
    setNext({ rules: step.next.rules.map((rule, position) => (position === ruleIndex ? { ...rule, ...patch } : rule)) });

  return (
    <div className="min-h-0 flex-1 overflow-y-auto">
      {stepIssues.length > 0 && (
        <div className="border-b border-[var(--color-border-subtle)] bg-[var(--color-danger)]/5 px-4 py-2">
          {stepIssues.map((issue, position) => (
            <p key={position} className="flex items-start gap-1.5 text-2xs text-[var(--color-danger)]">
              <AlertTriangle className="mt-px h-3 w-3 shrink-0" />
              {t(issue.message, issue.params)}
            </p>
          ))}
        </div>
      )}

      <InspectorSection title={t('web.forms.studio.step')} defaultOpen persistKey="form-step-basics">
        <InspectorField label={t('web.forms.studio.intro')}>
          <Textarea
            className="min-h-14 text-xs"
            rows={2}
            value={step.description ?? ''}
            placeholder={t('web.forms.studio.optional_text_shown_under')}
            onChange={(event) => onChange({ description: event.target.value || null })}
          />
        </InspectorField>
        {schema.steps.length > 1 && (
          <>
            <InspectorField label={t('web.forms.studio.review_step')}>
              <Switch checked={step.review === true} onCheckedChange={(checked) => onChange({ review: checked || undefined })} />
            </InspectorField>
            <p className="text-2xs leading-relaxed text-[var(--color-fg-muted)]">{t('web.forms.studio.review_step_hint')}</p>
          </>
        )}
        <p className="text-2xs leading-relaxed text-[var(--color-fg-muted)]">
          {schema.steps.length === 1 ? t('web.forms.studio.title_not_shown_while') : t('web.forms.studio.title_shown_above_steps')}
        </p>
      </InspectorSection>

      <InspectorSection title={t('web.forms.studio.branching_count', { count: step.next.rules.length })} defaultOpen={step.next.rules.length > 0} persistKey="form-step-branching">
        {step.next.rules.map((rule, ruleIndex) => (
          <div key={rule.id} className="space-y-2 rounded-[var(--radius-md)] border border-[var(--color-border-subtle)] p-2">
            <div className="flex items-center justify-between">
              <span className={BUILDER_CHROME.sectionLabel}>
                {t('web.forms.studio.rule_n', { n: ruleIndex + 1 })}
              </span>
              <Button
                variant="ghost" size="icon-xs" className="!border-transparent"
                onClick={() => setNext({ rules: step.next.rules.filter((_, position) => position !== ruleIndex) })}
                aria-label={t('web.forms.studio.remove_branch')}
              >
                <Trash2 className="h-3 w-3" />
              </Button>
            </div>
            <ConditionEditor
              group={rule.condition}
              availableFields={available}
              fieldTypes={fieldTypes}
              emptyLabel={t('web.forms.studio.add_least_condition_rule')}
              onChange={(condition) => updateRule(ruleIndex, { condition })}
            />
            <div className="flex items-center gap-1.5">
              <ArrowRight className="h-3 w-3 shrink-0 text-[var(--color-fg-muted)]" />
              <Select value={rule.target} onValueChange={(target) => updateRule(ruleIndex, { target })}>
                <SelectTrigger className="h-7 flex-1 text-xs"><SelectValue /></SelectTrigger>
                <SelectContent>
                  {destinations.map((item) => (
                    <SelectItem key={item.id} value={item.id}>{t('web.forms.studio.go_title', { title: item.title })}</SelectItem>
                  ))}
                  <SelectItem value={SUBMIT_TARGET}>{t('web.forms.studio.finish_submit')}</SelectItem>
                </SelectContent>
              </Select>
            </div>
          </div>
        ))}

        <Button
          variant="outline" size="xs" className="w-full"
          disabled={destinations.length === 0 && step.next.rules.length > 0}
          onClick={() =>
            setNext({
              rules: [
                ...step.next.rules,
                { id: newId('rule'), condition: emptyConditionGroup(), target: destinations[0]?.id ?? SUBMIT_TARGET },
              ],
            })
          }
        >
          <Plus className="h-3.5 w-3.5" />
          {t('web.forms.studio.add_branch')}
        </Button>

        <InspectorField label={t('web.forms.studio.otherwise')}>
          <Select
            value={step.next.default ?? '__sequential__'}
            onValueChange={(value) => setNext({ default: value === '__sequential__' ? null : value })}
          >
            <SelectTrigger className="h-7 text-xs"><SelectValue /></SelectTrigger>
            <SelectContent>
              <SelectItem value="__sequential__">
                {sequential ? t('web.forms.studio.continue_title', { title: sequential.title }) : t('web.forms.studio.finish_submit')}
              </SelectItem>
              {destinations.map((item) => (
                <SelectItem key={item.id} value={item.id}>{t('web.forms.studio.go_title', { title: item.title })}</SelectItem>
              ))}
              <SelectItem value={SUBMIT_TARGET}>{t('web.forms.studio.finish_submit')}</SelectItem>
            </SelectContent>
          </Select>
        </InspectorField>
        <p className="text-2xs leading-relaxed text-[var(--color-fg-muted)]">
          {t('web.forms.studio.rules_checked_order_first')}
        </p>
      </InspectorSection>
    </div>
  );
}
