import { useState } from 'react';
import { ChevronDown, ChevronUp, Database, Globe, Mail, Plus, Send, Trash2, Workflow } from 'lucide-react';

import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Switch } from '@/components/ui/switch';

import { InspectorField } from '../builder/InspectorSection';
import { createAction, webhookAddressState, type WebhookAddressState } from '../../lib/forms/schema';
import type { FormActionModel, FormActionType } from '../../lib/forms/types';
import { useTranslation } from '@/i18n/I18nProvider';
import { useRichTranslation } from '@/i18n/rich';

const ACTION_ICONS: Record<FormActionType, typeof Database> = {
  store: Database,
  // Edited in the studio's own E-mail section, which has the recipients, the
  // template editor and the preview. It appears here so the order of what
  // happens after a submission is still one readable list.
  email: Mail,
  notify: Send,
  webhook: Globe,
  action_flow: Workflow,
};

/**
 * What a webhook's address field needs to say: nothing while it holds an
 * address; that a switched-off webhook waits for one (a form that moved
 * from another workspace arrives without it); that one switched on, or a
 * malformed address, cannot be saved.
 */
function WebhookAddressHint({ state }: { state: WebhookAddressState }) {
  const { t } = useTranslation();
  if (state === 'ok') return null;
  if (state === 'waiting') {
    return <p className="text-2xs leading-relaxed text-[var(--color-fg-muted)]">{t('web.forms.studio.webhook_address_waiting')}</p>;
  }
  return (
    <p role="alert" className="text-2xs leading-relaxed text-[var(--color-danger)]">
      {state === 'missing' ? t('web.forms.studio.webhook_address_missing') : t('web.forms.studio.webhook_address_invalid')}
    </p>
  );
}

/**
 * What happens after a successful submission, in order.
 *
 * Storing the submission is itself an action, so its position is visible and the
 * chain reads as one list. Each action states what happens if it fails, which is
 * what makes the outcome deterministic rather than best-effort.
 */
export function ActionsEditor({
  actions,
  actionTypes,
  onChange,
}: {
  actions: FormActionModel[];
  actionTypes: Array<{ type: FormActionType; label: string; description: string; unique: boolean }>;
  onChange: (actions: FormActionModel[]) => void;
}) {
  const { t } = useTranslation();
  const rt = useRichTranslation();
  const [expanded, setExpanded] = useState<string | null>(null);

  const update = (id: string, patch: Partial<FormActionModel>) =>
    onChange(actions.map((action) => (action.id === id ? { ...action, ...patch } : action)));

  const updateConfig = (id: string, patch: Record<string, unknown>) => {
    const action = actions.find((item) => item.id === id);
    if (!action) return;
    update(id, { config: { ...action.config, ...patch } });
  };

  const move = (index: number, direction: -1 | 1) => {
    const target = index + direction;
    if (target < 0 || target >= actions.length) return;
    const next = [...actions];
    [next[index], next[target]] = [next[target], next[index]];
    onChange(next);
  };

  // E-mail is deliberately not offered here. Adding one means writing
  // recipients and a template, and that belongs in the section built for it —
  // an "Add e-mail" button that produces an unconfigurable row would be a
  // worse door to the same room.
  const available = actionTypes.filter(
    (type) => type.type !== 'email' && (!type.unique || !actions.some((action) => action.type === type.type)),
  );

  return (
    <div className="space-y-1.5">
      {actions.length === 0 && (
        <p className="text-2xs leading-relaxed text-[var(--color-fg-muted)]">
          {t('web.forms.studio.nothing_happens_after_submission')}
        </p>
      )}

      {actions.map((action, index) => {
        const Icon = ACTION_ICONS[action.type] ?? Database;
        const open = expanded === action.id;
        const address = action.type === 'webhook' ? webhookAddressState(action) : null;
        return (
          <div key={action.id} className="rounded-[var(--radius-md)] border border-[var(--color-border-subtle)]">
            <div className="flex items-center gap-1.5 px-2 py-1.5">
              <span className="w-4 shrink-0 text-center text-2xs text-[var(--color-fg-subtle)]">{index + 1}</span>
              <Icon className={`h-3 w-3 shrink-0 ${action.enabled ? 'text-[var(--color-fg-muted)]' : 'text-[var(--color-fg-subtle)]'}`} />
              <button
                type="button"
                className="min-w-0 flex-1 truncate text-left text-2xs font-medium text-[var(--color-fg)]"
                onClick={() => setExpanded(open ? null : action.id)}
              >
                {action.label}
              </button>
              <Button variant="ghost" size="icon-xs" className="!border-transparent shrink-0" disabled={index === 0} onClick={() => move(index, -1)} aria-label={t('common.move_up')}>
                <ChevronUp className="h-3.5 w-3.5" />
              </Button>
              <Button variant="ghost" size="icon-xs" className="!border-transparent shrink-0" disabled={index === actions.length - 1} onClick={() => move(index, 1)} aria-label={t('common.move_down')}>
                <ChevronDown className="h-3.5 w-3.5" />
              </Button>
              <Button
                variant="ghost" size="icon-xs" className="!border-transparent shrink-0"
                onClick={() => onChange(actions.filter((item) => item.id !== action.id))}
                aria-label={t('web.forms.studio.remove_action')}
              >
                <Trash2 className="h-3 w-3" />
              </Button>
            </div>

            {open && (
              <div className="space-y-2 border-t border-[var(--color-border-subtle)] p-2">
                <InspectorField label={t('common.enabled')}>
                  <Switch checked={action.enabled} onCheckedChange={(checked) => update(action.id, { enabled: checked })} />
                </InspectorField>
                <InspectorField label={t('common.label')}>
                  <Input className="h-7 text-xs" value={action.label} onChange={(event) => update(action.id, { label: event.target.value })} />
                </InspectorField>

                {action.type === 'store' && (
                  <p className="text-2xs leading-relaxed text-[var(--color-fg-muted)]">
                    {t('web.forms.studio.keeps_submission_app_appears')}
                  </p>
                )}

                {action.type === 'email' && (
                  <p className="text-2xs leading-relaxed text-[var(--color-fg-muted)]">
                    {rt('web.forms.studio.mail_action_edited_in_section', { section: t('web.forms.studio.mail') })}
                  </p>
                )}

                {action.type === 'notify' && (
                  <>
                    <InspectorField label={t('web.forms.studio.channel')}>
                      <Select value={String(action.config.channel ?? 'in_app')} onValueChange={(value) => updateConfig(action.id, { channel: value })}>
                        <SelectTrigger className="h-7 text-xs"><SelectValue /></SelectTrigger>
                        <SelectContent>
                          <SelectItem value="in_app">{t('web.forms.studio.app_notification')}</SelectItem>
                          <SelectItem value="email">{t('common.email')}</SelectItem>
                          <SelectItem value="log">{t('web.forms.studio.application_log')}</SelectItem>
                        </SelectContent>
                      </Select>
                    </InspectorField>
                    <InspectorField label={t('web.forms.studio.recipient')}>
                      <Input
                        className="h-7 text-xs"
                        value={String(action.config.target ?? '')}
                        placeholder={t('ncanvas.notify_example')}
                        onChange={(event) => updateConfig(action.id, { target: event.target.value })}
                      />
                    </InspectorField>
                    <InspectorField label={t('web.forms.studio.subject')}>
                      <Input
                        className="h-7 text-xs"
                        value={String(action.config.subject ?? '')}
                        onChange={(event) => updateConfig(action.id, { subject: event.target.value })}
                      />
                    </InspectorField>
                    <InspectorField label={t('web.forms.studio.include_answers')}>
                      <Switch
                        checked={action.config.include_values !== false}
                        onCheckedChange={(checked) => updateConfig(action.id, { include_values: checked })}
                      />
                    </InspectorField>
                    <p className="text-2xs leading-relaxed text-[var(--color-fg-muted)]">
                      {t('web.forms.studio.delivered_through_app_notifications')}
                    </p>
                  </>
                )}

                {action.type === 'webhook' && (
                  <>
                    <InspectorField label="URL">
                      <Input
                        className="h-7 text-xs"
                        value={String(action.config.url ?? '')}
                        placeholder="https://example.com/hooks/forms"
                        aria-invalid={address === 'missing' || address === 'invalid' ? true : undefined}
                        onChange={(event) => updateConfig(action.id, { url: event.target.value })}
                      />
                    </InspectorField>
                    {address && <WebhookAddressHint state={address} />}
                    <InspectorField label={t('web.forms.studio.method')}>
                      <Select value={String(action.config.method ?? 'POST')} onValueChange={(value) => updateConfig(action.id, { method: value })}>
                        <SelectTrigger className="h-7 text-xs"><SelectValue /></SelectTrigger>
                        <SelectContent>
                          {['POST', 'PUT', 'PATCH'].map((method) => (
                            <SelectItem key={method} value={method}>{method}</SelectItem>
                          ))}
                        </SelectContent>
                      </Select>
                    </InspectorField>
                    <InspectorField label={t('web.forms.studio.signing_secret')}>
                      <Input
                        className="h-7 text-xs"
                        value={String(action.config.signing_secret ?? '')}
                        placeholder={t('common.optional')}
                        onChange={(event) => updateConfig(action.id, { signing_secret: event.target.value })}
                      />
                    </InspectorField>
                    <p className="text-2xs leading-relaxed text-[var(--color-fg-muted)]">
                      {t('web.forms.studio.secret_set_each_delivery')}
                    </p>
                  </>
                )}

                {action.type === 'action_flow' && (
                  <>
                    <InspectorField label={t('web.forms.studio.action')}>
                      <Input
                        className="h-7 font-mono text-xs"
                        value={String(action.config.flow_id ?? '')}
                        placeholder={t('web.forms.studio.action_flow_id')}
                        onChange={(event) => updateConfig(action.id, { flow_id: event.target.value })}
                      />
                    </InspectorField>
                    <p className="text-2xs leading-relaxed text-[var(--color-fg-muted)]">
                      {t('web.forms.studio.runs_existing_app_action')}
                    </p>
                  </>
                )}

                {action.type !== 'store' && (
                  <InspectorField label={t('web.forms.studio.if_fails')}>
                    <Select value={action.on_failure} onValueChange={(value) => update(action.id, { on_failure: value as 'continue' | 'fail' })}>
                      <SelectTrigger className="h-7 text-xs"><SelectValue /></SelectTrigger>
                      <SelectContent>
                        <SelectItem value="continue">{t('web.forms.studio.record_failure_continue')}</SelectItem>
                        <SelectItem value="fail">{t('web.forms.studio.stop_tell_visitor')}</SelectItem>
                      </SelectContent>
                    </Select>
                  </InspectorField>
                )}
              </div>
            )}
          </div>
        );
      })}

      {available.length > 0 && (
        <Select
          value=""
          onValueChange={(value) => {
            const type = actionTypes.find((item) => item.type === value);
            if (!type) return;
            const action = createAction(type.type, type.label);
            onChange([...actions, action]);
            setExpanded(action.id);
          }}
        >
          <SelectTrigger className="h-7 text-xs">
            {/* The trigger clamps its direct child span, which would also
                unset the flex here — so the icon row sits one level in. */}
            <span>
              <span className="inline-flex items-center gap-1.5 text-[var(--color-fg-muted)]">
                <Plus className="h-3.5 w-3.5" />
                {t('web.forms.studio.add_action')}
              </span>
            </span>
          </SelectTrigger>
          <SelectContent>
            {available.map((type) => (
              <SelectItem key={type.type} value={type.type}>{type.label}</SelectItem>
            ))}
          </SelectContent>
        </Select>
      )}
    </div>
  );
}
