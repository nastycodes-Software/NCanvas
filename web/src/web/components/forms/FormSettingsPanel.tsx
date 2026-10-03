import { ExternalLink, Layers, Link2 } from 'lucide-react';
import { Link } from 'react-router-dom';

import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Switch } from '@/components/ui/switch';
import { Textarea } from '@/components/ui/textarea';

import { InspectorField, InspectorSection } from '../builder/InspectorSection';
import { ActionsEditor } from './ActionsEditor';
import type { FormActionModel, FormSettingsModel, FormUsage, WebForm } from '../../lib/forms/types';
import { useTranslation } from '@/i18n/I18nProvider';
import { useRichTranslation } from '@/i18n/rich';

/**
 * Form settings: what the right panel shows when nothing is selected.
 *
 * This is the "artifact settings" half of the shared Builder grammar — decisions
 * about the form as a whole, rather than about one field.
 */
export function FormSettingsPanel({
  form,
  settings,
  actions,
  usages,
  actionTypes,
  isMultiStep,
  onSettings,
  onActions,
  onIdentity,
}: {
  form: WebForm;
  settings: FormSettingsModel;
  actions: FormActionModel[];
  usages: FormUsage[];
  actionTypes: Array<{ type: FormActionModel['type']; label: string; description: string; unique: boolean }>;
  isMultiStep: boolean;
  onSettings: (patch: Partial<FormSettingsModel>) => void;
  onActions: (actions: FormActionModel[]) => void;
  onIdentity: (patch: { name?: string; description?: string | null }) => void;
}) {
  const { t } = useTranslation();
  const rt = useRichTranslation();
  const setSuccess = (patch: Partial<FormSettingsModel['success']>) =>
    onSettings({ success: { ...settings.success, ...patch } });
  const setSteps = (patch: Partial<FormSettingsModel['steps']>) =>
    onSettings({ steps: { ...settings.steps, ...patch } });
  const setSecurity = (patch: Partial<FormSettingsModel['security']>) =>
    onSettings({ security: { ...settings.security, ...patch } });

  return (
    <div className="min-h-0 flex-1 overflow-y-auto">
      <InspectorSection title={t('common.form')} defaultOpen persistKey="form-settings-identity">
        <InspectorField label={t('common.description')}>
          <Textarea
            className="min-h-14 text-xs"
            rows={2}
            value={form.description ?? ''}
            placeholder={t('web.forms.studio.form_visible_app')}
            onChange={(event) => onIdentity({ description: event.target.value || null })}
          />
        </InspectorField>
        <InspectorField label={t('common.key')}>
          <span className="block truncate font-mono text-2xs text-[var(--color-fg-muted)]">{form.identifier}</span>
        </InspectorField>
      </InspectorSection>

      <InspectorSection title={t('web.forms.studio.buttons')} persistKey="form-settings-buttons">
        <InspectorField label={t('web.forms.studio.submit')}>
          <Input className="h-7 text-xs" value={settings.submit_label} onChange={(event) => onSettings({ submit_label: event.target.value })} />
        </InspectorField>
        <InspectorField label={t('web.forms.studio.while_sending')}>
          <Input className="h-7 text-xs" value={settings.processing_label} onChange={(event) => onSettings({ processing_label: event.target.value })} />
        </InspectorField>
      </InspectorSection>

      <InspectorSection title={t('web.forms.studio.after_submission')} defaultOpen persistKey="form-settings-success">
        <InspectorField label={t('web.forms.studio.then')}>
          <Select value={settings.success.mode} onValueChange={(value) => setSuccess({ mode: value as 'message' | 'redirect' })}>
            <SelectTrigger className="h-7 text-xs"><SelectValue /></SelectTrigger>
            <SelectContent>
              <SelectItem value="message">{t('web.forms.studio.show_success_message')}</SelectItem>
              <SelectItem value="redirect">{t('web.forms.studio.redirect_url')}</SelectItem>
            </SelectContent>
          </Select>
        </InspectorField>

        {settings.success.mode === 'message' ? (
          <>
            <InspectorField label={t('web.forms.studio.heading')}>
              <Input
                className="h-7 text-xs"
                value={settings.success.heading ?? ''}
                placeholder={t('common.optional')}
                onChange={(event) => setSuccess({ heading: event.target.value || null })}
              />
            </InspectorField>
            <InspectorField label={t('web.forms.studio.message')}>
              <Textarea
                className="min-h-16 text-xs"
                rows={3}
                value={settings.success.message}
                onChange={(event) => setSuccess({ message: event.target.value })}
              />
            </InspectorField>
          </>
        ) : (
          <>
            <InspectorField label={t('web.forms.studio.destination')}>
              <Input
                className="h-7 text-xs"
                value={settings.success.redirect_url ?? ''}
                placeholder="/thank-you or https://…"
                onChange={(event) => setSuccess({ redirect_url: event.target.value || null })}
              />
            </InspectorField>
            <p className="text-2xs leading-relaxed text-[var(--color-fg-muted)]">
              {t('web.forms.studio.site_relative_paths_http')}
            </p>
          </>
        )}
      </InspectorSection>

      {isMultiStep && (
        <InspectorSection title={t('web.forms.studio.steps')} defaultOpen persistKey="form-settings-steps">
          <InspectorField label={t('web.forms.studio.presentation')}>
            <Select value={settings.steps.presentation ?? 'classic'} onValueChange={(value) => setSteps({ presentation: value as 'classic' | 'conversation' })}>
              <SelectTrigger className="h-7 text-xs"><SelectValue /></SelectTrigger>
              <SelectContent>
                <SelectItem value="classic">{t('web.forms.studio.presentation_classic')}</SelectItem>
                <SelectItem value="conversation">{t('web.forms.studio.presentation_conversation')}</SelectItem>
              </SelectContent>
            </Select>
          </InspectorField>
          {settings.steps.presentation === 'conversation' && (
            <p className="text-2xs leading-relaxed text-[var(--color-fg-muted)]">{t('web.forms.studio.presentation_hint')}</p>
          )}
          <InspectorField label={t('web.forms.studio.prefill_from_query')}>
            <Switch checked={settings.prefill_from_query ?? false} onCheckedChange={(checked) => onSettings({ prefill_from_query: checked })} />
          </InspectorField>
          {settings.prefill_from_query && (
            <p className="text-2xs leading-relaxed text-[var(--color-fg-muted)]">{t('web.forms.studio.prefill_from_query_hint')}</p>
          )}
          <InspectorField label={t('web.forms.studio.progress')}>
            <Select value={settings.steps.indicator} onValueChange={(value) => setSteps({ indicator: value as FormSettingsModel['steps']['indicator'] })}>
              <SelectTrigger className="h-7 text-xs"><SelectValue /></SelectTrigger>
              <SelectContent>
                <SelectItem value="none">{t('web.forms.studio.no_indicator')}</SelectItem>
                <SelectItem value="counter">{t('web.forms.studio.step_x_y')}</SelectItem>
                <SelectItem value="progress">{t('web.forms.studio.progress_bar')}</SelectItem>
                <SelectItem value="titles">{t('web.forms.studio.step_titles')}</SelectItem>
              </SelectContent>
            </Select>
          </InspectorField>
          <InspectorField label={t('web.forms.studio.next_button')}>
            <Input className="h-7 text-xs" value={settings.steps.next_label} onChange={(event) => setSteps({ next_label: event.target.value })} />
          </InspectorField>
          <InspectorField label={t('web.forms.studio.back_button')}>
            <Input className="h-7 text-xs" value={settings.steps.back_label} onChange={(event) => setSteps({ back_label: event.target.value })} />
          </InspectorField>
          <InspectorField label={t('web.forms.studio.allow_going_back')}>
            <Switch checked={settings.steps.allow_back} onCheckedChange={(checked) => setSteps({ allow_back: checked })} />
          </InspectorField>
        </InspectorSection>
      )}

      <InspectorSection title={t('web.forms.studio.actions_count', { count: actions.filter((action) => action.enabled).length })} defaultOpen persistKey="form-settings-actions">
        <ActionsEditor actions={actions} actionTypes={actionTypes} onChange={onActions} />
      </InspectorSection>

      <InspectorSection title={t('web.forms.studio.protection')} persistKey="form-settings-security">
        {/*
          The individual layers are edited in the studio's Spam protection
          section, which shows what a level resolves to. Two places to change
          the same numbers is how a form ends up with a protection level that
          does not describe it.
        */}
        <InspectorField label={t('web.forms.studio.level')}>
          <span className="text-2xs capitalize text-[var(--color-fg)]">{settings.security.level}</span>
        </InspectorField>
        <p className="text-2xs leading-relaxed text-[var(--color-fg-muted)]">
          {settings.security.challenge
            ? t('web.forms.studio.signed_single_use_ticket')
            : t('web.forms.studio.submission_ticket_off_script')}
          {' '}{rt('web.forms.studio.edit_under_section', { section: t('web.forms.studio.spam_protection') })}
        </p>

        <InspectorField label={t('web.forms.studio.allowed_sites')}>
          <Input
            className="h-7 text-xs"
            value={settings.security.allowed_origins.join(', ')}
            placeholder={t('web.forms.studio.site')}
            onChange={(event) =>
              setSecurity({ allowed_origins: event.target.value.split(',').map((item) => item.trim()).filter(Boolean) })
            }
          />
        </InspectorField>
        <p className="text-2xs leading-relaxed text-[var(--color-fg-muted)]">
          {t('web.forms.studio.leave_empty_accept_submissions')}
        </p>

        <InspectorField label={t('web.forms.studio.store_ip_address')}>
          <Switch checked={settings.store_ip_address} onCheckedChange={(checked) => onSettings({ store_ip_address: checked })} />
        </InspectorField>
      </InspectorSection>

      <InspectorSection title={t('web.forms.studio.used_count', { count: usages.length })} persistKey="form-settings-usage">
        {usages.length === 0 ? (
          <p className="text-2xs leading-relaxed text-[var(--color-fg-muted)]">
            {rt('web.forms.studio.not_referenced_yet_hint')}
          </p>
        ) : (
          <ul className="space-y-1">
            {usages.map((usage) => (
              <li key={`${usage.type}-${usage.id}`} className="flex items-center gap-1.5 text-2xs">
                {usage.type === 'component' ? <Layers className="h-3 w-3 shrink-0 text-[var(--color-fg-muted)]" /> : <Link2 className="h-3 w-3 shrink-0 text-[var(--color-fg-muted)]" />}
                {usage.type === 'component' ? (
                  <Link to={`/web/components/${usage.id}/builder`} className="truncate hover:text-[var(--color-accent-text)]">{usage.name}</Link>
                ) : usage.website_id ? (
                  <Link to={`/web/${usage.website_id}/builder/${usage.id}`} className="truncate hover:text-[var(--color-accent-text)]">{usage.name}</Link>
                ) : (
                  <span className="truncate">{usage.name}</span>
                )}
                <span className="shrink-0 text-[var(--color-fg-subtle)]">{usage.type.replace('_', ' ')}</span>
                <ExternalLink className="h-2.5 w-2.5 shrink-0 opacity-50" />
              </li>
            ))}
          </ul>
        )}
      </InspectorSection>
    </div>
  );
}
