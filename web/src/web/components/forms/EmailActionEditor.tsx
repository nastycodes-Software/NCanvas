import { Paperclip } from 'lucide-react';

import { Input } from '@/components/ui/input';
import { SwitchField } from '@/components/ui/field';
import { Switch } from '@/components/ui/switch';

import { InspectorField, InspectorHint, InspectorSection } from '../builder/InspectorSection';
import { INSPECTOR_INPUT_CLASS } from '../builder/ValueControls';
import { RecipientEditor, ReplyToEditor } from './RecipientEditor';
import { TemplateField } from './TemplateField';
import type { EmailActionConfig, EmailRecipient, FormActionModel, MailToken } from '../../lib/forms/types';
import { useTranslation } from '@/i18n/I18nProvider';

/** The inspector's section, opened by default: the editor is a document read top to bottom. */
function Section({ title, description, children }: { title: string; description?: string; children: React.ReactNode }) {
  return (
    <InspectorSection title={title} defaultOpen persistKey={`email-${title}`}>
      {description && <InspectorHint className="pt-1">{description}</InspectorHint>}
      {children}
    </InspectorSection>
  );
}

/**
 * One e-mail this form sends, in the inspector: whether it is sent, who gets
 * it, who it is from. What it says is written on the canvas (`EmailMessageEditor`).
 */
export function EmailSettings({
  action,
  tokens,
  addressFields,
  hasUploads,
  onChange,
}: {
  action: FormActionModel;
  tokens: MailToken[];
  addressFields: Array<{ key: string; label: string }>;
  hasUploads: boolean;
  onChange: (patch: Partial<FormActionModel>) => void;
}) {
  const { t } = useTranslation();
  const config = action.config as unknown as EmailActionConfig;

  const patch = (changes: Partial<EmailActionConfig>) =>
    onChange({ config: { ...action.config, ...changes } as Record<string, unknown> });

  const list = (key: 'to' | 'cc' | 'bcc'): EmailRecipient[] =>
    Array.isArray(config[key]) ? (config[key] as EmailRecipient[]) : [];

  return (
    <div className="flex flex-col">
      <Section title={t('web.forms.studio.delivery')}>
        <SwitchField label={t('web.forms.studio.send_mail_after_submission')} className="pt-1">
          <Switch checked={action.enabled} onCheckedChange={(enabled) => onChange({ enabled })} />
        </SwitchField>
      </Section>

      <Section
        title={t('web.forms.studio.recipients')}
        description={t('web.forms.studio.always_taken_never_request')}
      >
        <RecipientEditor label={t('web.forms.studio.to')} value={list('to')} addressFields={addressFields} onChange={(to) => patch({ to })} />
        <RecipientEditor label="CC" value={list('cc')} addressFields={addressFields} onChange={(cc) => patch({ cc })} />
        <RecipientEditor
          label="BCC"
          hint={t('ncanvas.bcc_hint')}
          value={list('bcc')}
          addressFields={addressFields}
          onChange={(bcc) => patch({ bcc })}
        />
      </Section>

      <Section title={t('web.forms.studio.sender')}>
        <InspectorField label={t('web.forms.studio.address')}>
          <Input
            value={config.from_address ?? ''}
            className={INSPECTOR_INPUT_CLASS}
            placeholder={t('web.forms.studio.website_example_com')}
            onChange={(event) => patch({ from_address: event.target.value || null })}
          />
        </InspectorField>
        <InspectorHint>
          {t('ncanvas.mail_sender_hint')}
        </InspectorHint>
        <TemplateField
          label={t('web.forms.studio.name')}
          value={config.from_name ?? ''}
          tokens={tokens}
          placeholder="{{form.name}}"
          onChange={(from_name) => patch({ from_name })}
        />
        <ReplyToEditor
          value={config.reply_to ?? null}
          addressFields={addressFields}
          onChange={(reply_to) => patch({ reply_to })}
        />
      </Section>

      {hasUploads && (
        <Section title={t('web.forms.studio.attachments')}>
          <SwitchField
            label={<><Paperclip className="mr-1 inline h-3 w-3" />{t('web.forms.studio.attach_uploaded_files')}</>}
            hint={t('web.forms.studio.files_too_large_attach')}
            className="pt-1"
          >
            <Switch
              checked={config.attach_uploads === true}
              onCheckedChange={(attach_uploads) => patch({ attach_uploads })}
            />
          </SwitchField>
        </Section>
      )}
    </div>
  );
}

/** What the e-mail says: its subject and its two bodies, on the canvas where there is room to write. */
export function EmailMessageEditor({ action, tokens, onChange }: {
  action: FormActionModel;
  tokens: MailToken[];
  onChange: (patch: Partial<FormActionModel>) => void;
}) {
  const { t } = useTranslation();
  const config = action.config as unknown as EmailActionConfig;
  const patch = (changes: Partial<EmailActionConfig>) =>
    onChange({ config: { ...action.config, ...changes } as Record<string, unknown> });

  return (
    <div className="grid gap-5 p-6">
      <TemplateField
        label={t('web.forms.studio.subject')}
        value={config.subject ?? ''}
        tokens={tokens}
        placeholder={t('ncanvas.subject_example')}
        onChange={(subject) => patch({ subject })}
      />
      <TemplateField
        label={t('web.forms.studio.html_body')}
        hint={t('ncanvas.answers_escaped')}
        value={config.html_template ?? ''}
        tokens={tokens}
        multiline
        monospace
        rows={18}
        onChange={(html_template) => patch({ html_template })}
      />
      <TemplateField
        label={t('web.forms.studio.plain_text_body')}
        hint={t('web.forms.studio.derived_html_if_left')}
        value={config.text_template ?? ''}
        tokens={tokens}
        multiline
        rows={8}
        onChange={(text_template) => patch({ text_template })}
      />
    </div>
  );
}
