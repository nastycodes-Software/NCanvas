import { AtSign, Mail, Plus, Tag, Trash2 } from 'lucide-react';

import { Button } from '@/components/ui/button';

import { BUILDER_CHROME, BuilderEmptyState, PANEL_ROW } from '../builder/BuilderChrome';
import type { EmailActionConfig, EmailRecipient, FormActionModel } from '../../lib/forms/types';
import { useTranslation } from '@/i18n/I18nProvider';

function describeRecipients(recipients: EmailRecipient[] | undefined, nobody: string): React.ReactNode {
  if (!recipients || recipients.length === 0) return <span className="text-[var(--color-fg-subtle)]">{nobody}</span>;
  const first = recipients[0];
  const rest = recipients.length - 1;
  return (
    <>
      {first.kind === 'field' ? <Tag className="mr-0.5 inline h-2.5 w-2.5" /> : <AtSign className="mr-0.5 inline h-2.5 w-2.5" />}
      {first.kind === 'field' ? `{{field.${first.value}}}` : first.value}
      {rest > 0 && <span className="text-[var(--color-fg-subtle)]"> +{rest}</span>}
    </>
  );
}

/**
 * The e-mails this form sends, as a list.
 *
 * A form usually sends more than one — a notification to the company and a
 * confirmation to whoever wrote in are different messages to different people
 * with different subjects — so this is a list from the start rather than a
 * single block that has to be taken apart later when somebody needs the second.
 * Each e-mail is one panel row, like a field or a layer.
 */
export function EmailActionsList({
  actions,
  selectedId,
  onSelect,
  onAdd,
  onRemove,
}: {
  actions: FormActionModel[];
  selectedId: string | null;
  onSelect: (id: string) => void;
  onAdd: () => void;
  onRemove: (id: string) => void;
}) {
  const { t } = useTranslation();
  return (
    <div className="flex h-full min-h-0 flex-col">
      <div className="min-h-0 flex-1 overflow-y-auto p-2">
        <p className={`mb-1 px-2 pt-1 ${BUILDER_CHROME.sectionLabel}`}>{t('web.forms.studio.mails_count', { count: actions.length })}</p>
        {actions.length === 0 && (
          <BuilderEmptyState
            compact
            title={t('web.forms.studio.no_mail_sent')}
            description={t('web.forms.studio.submissions_stored_add_mail')}
            action={<Button variant="outline" size="xs" onClick={onAdd}><Plus className="h-3.5 w-3.5" />{t('web.forms.studio.add_mail')}</Button>}
          />
        )}

        <ul className="space-y-px">
          {actions.map((action) => {
            const config = action.config as unknown as EmailActionConfig;
            const selected = action.id === selectedId;
            return (
              <li key={action.id}>
                <div className={`${PANEL_ROW.base} h-auto py-1 pl-1.5 ${selected ? PANEL_ROW.selected : PANEL_ROW.idle}`}>
                  <button type="button" className="flex min-w-0 flex-1 items-start gap-1.5 text-left" onClick={() => onSelect(action.id)} aria-current={selected ? 'true' : undefined}>
                    <Mail className={`mt-0.5 h-3 w-3 shrink-0 ${action.enabled ? '' : 'text-[var(--color-fg-subtle)]'}`} />
                    <span className="min-w-0 flex-1">
                      <span className="flex items-center gap-1.5">
                        <span className="truncate font-medium">{action.label}</span>
                        {!action.enabled && (
                          <span className="mono-label shrink-0 rounded-sm bg-[var(--color-bg-muted)] px-1 text-[var(--color-fg-subtle)]">off</span>
                        )}
                      </span>
                      <span className="block truncate text-2xs text-[var(--color-fg-muted)]">{t('web.forms.studio.to')} {describeRecipients(config?.to, t('ncanvas.nobody'))}</span>
                      <span className="block truncate text-2xs text-[var(--color-fg-subtle)]">{config?.subject || t('web.forms.studio.no_subject')}</span>
                    </span>
                  </button>
                  <Button
                    variant="ghost"
                    size="icon-xs"
                    className={`!border-transparent shrink-0 self-center hover:!text-[var(--color-danger)] ${selected ? '' : 'opacity-0 transition-opacity group-hover:opacity-100 focus-visible:opacity-100'}`}
                    aria-label={t('web.forms.studio.remove_label', { label: action.label })}
                    title={t('web.forms.studio.delete_mail')}
                    onClick={(event) => { event.stopPropagation(); onRemove(action.id); }}
                  >
                    <Trash2 className="h-3 w-3" />
                  </Button>
                </div>
              </li>
            );
          })}
        </ul>
      </div>

      <div className={`border-t border-[var(--color-border-subtle)] ${BUILDER_CHROME.panelPadding}`}>
        <Button variant="outline" size="xs" className="w-full" onClick={onAdd}>
          <Plus className="h-3.5 w-3.5" />
          {t('web.forms.studio.add_mail')}
        </Button>
      </div>
    </div>
  );
}
