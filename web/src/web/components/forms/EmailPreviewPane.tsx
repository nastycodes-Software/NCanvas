import { Fragment, useCallback, useEffect, useMemo, useRef, useState } from 'react';
import { AlertTriangle, Loader2, Send } from 'lucide-react';

import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { toast } from '@/components/ui/sonner';

import { BuilderEmptyState } from '../builder/BuilderChrome';
import { Segments } from '../layout/Chrome';
import { StudioFrame } from '../layout/StudioCanvas';

import { webApi } from '../../lib/webApi';
import type { FormActionModel, MailPreview } from '../../lib/forms/types';
import { useTranslation } from '@/i18n/I18nProvider';
import { errorMessage } from '@/i18n/errors';

/** No submission stands behind the preview: the server fills in its own sample answers. */
const SAMPLE_VALUES: Record<string, unknown> = {};

/**
 * What this e-mail will look like, rendered by the code that will send it.
 *
 * The preview is produced server-side by the deployed runtime's own composer,
 * so it is not an impression of the message — it is the message, with sample
 * answers in place of a real submission. It lies on the canvas the way a mail
 * program shows it: subject, sender and recipients above the body. Nothing is
 * sent by looking at it.
 */
export function EmailPreview({ formId, action, width }: {
  formId: string;
  action: FormActionModel;
  width: number;
}) {
  const { t } = useTranslation();
  const [preview, setPreview] = useState<MailPreview | null>(null);
  const [format, setFormat] = useState<'html' | 'text'>('html');
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState<string | null>(null);

  // The action as JSON, so the effect re-runs when anything inside it changes
  // rather than on every render that produced an equal object.
  const signature = useMemo(
    () => JSON.stringify(action.config),
    [action.config],
  );
  const debounce = useRef<ReturnType<typeof setTimeout> | null>(null);

  const render = useCallback(async () => {
    setLoading(true);
    try {
      const result = await webApi.previewFormEmail(formId, action.config, SAMPLE_VALUES);
      setPreview(result);
      setError(null);
    } catch (cause) {
      setPreview(null);
      // A refused preview is the same refusal saving would give, which is the
      // useful thing to show: it names the mistake before it is committed.
      setError(errorMessage(cause, t, { fallback: 'web.forms.studio.mail_not_rendered' }));
    } finally {
      setLoading(false);
    }
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [formId, signature]);

  useEffect(() => {
    if (debounce.current) clearTimeout(debounce.current);
    debounce.current = setTimeout(() => void render(), 350);
    return () => { if (debounce.current) clearTimeout(debounce.current); };
  }, [render]);

  const people = preview ? [
    [t('web.forms.studio.sender'), [preview.from_name, preview.from && (preview.from_name ? `<${preview.from}>` : preview.from)].filter(Boolean).join(' ')],
    [t('web.forms.studio.to').replace(/:$/, ''), preview.to.join(', ')],
    ['CC', preview.cc.join(', ')],
    ['BCC', preview.bcc.join(', ')],
    [t('web.forms.studio.reply'), preview.reply_to ?? ''],
  ].filter(([, value], index) => index < 2 || value !== '') : [];

  // Why it would not be sent stands first; the message is shown all the same.
  const notices = preview ? [
    ...(preview.reason === 'no_sender' ? [t('web.forms.studio.mail_no_sender')] : preview.reason === 'no_recipient' ? [t('web.forms.studio.mail_no_recipient')] : []),
    ...preview.warnings,
  ] : [];

  return (
    <StudioFrame width={width} tone="surface" className="flex h-full min-h-0 flex-col">
      {error && (
        <div className="flex shrink-0 items-start gap-2 bg-[var(--color-error-subtle)] px-6 py-3 text-xs text-[var(--color-danger)]">
          <AlertTriangle className="mt-px size-3.5 shrink-0" />
          <span>{error}</span>
        </div>
      )}
      {notices.length > 0 && (
        <ul className="shrink-0 space-y-1 bg-[var(--color-warning-subtle)] px-6 py-3">
          {notices.map((warning) => (
            <li key={warning} className="flex items-start gap-2 text-xs text-[var(--color-warning)]">
              <AlertTriangle className="mt-px size-3.5 shrink-0" />
              <span>{warning}</span>
            </li>
          ))}
        </ul>
      )}

      {preview === null ? (
        <div className="p-6"><BuilderEmptyState compact title={t('web.forms.studio.nothing_show')} description={loading ? t('web.forms.studio.rendering') : t('web.forms.studio.preview_appears_once_template')} /></div>
      ) : (
        <>
          <header className="shrink-0 border-b border-[var(--color-border)] px-6 py-5">
            <h2 className="flex items-start gap-2 font-sans text-lg font-medium leading-snug tracking-normal">
              <span className="min-w-0 flex-1 break-words">{preview.subject || t('web.forms.studio.no_subject')}</span>
              {loading && <Loader2 className="mt-1 size-4 shrink-0 animate-spin text-[var(--color-fg-subtle)]" />}
              {preview.html && <Segments label={t('web.forms.studio.message')} className="shrink-0" value={format} onChange={setFormat} items={[{ key: 'html', label: 'HTML' }, { key: 'text', label: t('web.forms.studio.mail_as_text') }]} />}
            </h2>
            <dl className="mt-3 grid grid-cols-[auto_minmax(0,1fr)] gap-x-4 gap-y-1 text-[13px]">
              {people.map(([name, value]) => (
                <Fragment key={name}>
                  <dt className="text-[var(--color-fg-muted)]">{name}</dt>
                  <dd className="break-words">{value || '—'}</dd>
                </Fragment>
              ))}
            </dl>
            {preview.bcc.length > 0 && <p className="mt-2 text-xs text-[var(--color-fg-muted)]">{t('web.forms.studio.bcc_goes_envelope_recipients')}</p>}
            {!preview.html && <p className="mt-2 text-xs text-[var(--color-fg-muted)]">{t('web.forms.studio.mail_no_html_body')}</p>}
          </header>
          {format === 'text' || !preview.html ? (
            <pre className="min-h-0 flex-1 overflow-auto whitespace-pre-wrap p-6 font-mono text-xs leading-relaxed">{preview.text}</pre>
          ) : (
            // Rendered in a sandboxed frame with no scripts and no same-origin
            // access: the template is the author's own markup, but the values in
            // it came from strangers and this is the admin.
            <iframe
              title={t('web.forms.studio.mail_preview')}
              className="min-h-0 w-full flex-1 border-0 bg-white"
              sandbox=""
              srcDoc={`<!doctype html><meta charset="utf-8"><body style="margin:0;padding:24px;background:#fff;">${preview.html}</body>`}
            />
          )}
        </>
      )}
    </StudioFrame>
  );
}

/**
 * The bar under the preview that sends the message for real, once.
 *
 * The one control here that reaches outside the installation, and it goes only
 * to the address typed into it. The configured recipients are shown, never
 * mailed: trying out a template must not send a customer a fake enquiry.
 */
export function EmailTestBar({ formId, action }: { formId: string; action: FormActionModel }) {
  const { t } = useTranslation();
  const [recipient, setRecipient] = useState('');
  const [sending, setSending] = useState(false);

  const sendTest = async () => {
    if (recipient.trim() === '') return;
    setSending(true);
    try {
      const result = await webApi.sendTestFormEmail(formId, {
        action: action.config,
        recipient: recipient.trim(),
        sample_values: SAMPLE_VALUES,
      });
      result.ok
        ? toast.success(t('web.forms.studio.test_message_sent', { recipient: recipient.trim() }))
        : toast.error(`${result.message} (${result.stage})`);
    } catch (cause) {
      toast.error(errorMessage(cause, t, { fallback: 'web.forms.studio.test_message_not_sent' }));
    } finally {
      setSending(false);
    }
  };

  return (
    <form
      className="flex shrink-0 flex-wrap items-center gap-x-4 gap-y-2 border-t border-[var(--color-border)] bg-[var(--color-bg)] px-4 py-2"
      onSubmit={(event) => { event.preventDefault(); void sendTest(); }}
    >
      <p className="min-w-0 flex-1 basis-64 text-xs leading-relaxed text-[var(--color-fg-muted)]">
        {t('ncanvas.mail_test_hint')}
      </p>
      <div className="flex min-w-0 items-center gap-2">
        <Input
          type="email"
          aria-label={t('web.forms.studio.address')}
          value={recipient}
          placeholder={t('web.forms.studio.example_com')}
          className="h-8 w-48 min-w-0 text-xs"
          onChange={(event) => setRecipient(event.target.value)}
        />
        <Button type="submit" size="sm" variant="outline" loading={sending} disabled={recipient.trim() === ''}>
          {!sending && <Send className="h-3.5 w-3.5" />}
          {t('web.forms.studio.send_test')}
        </Button>
      </div>
    </form>
  );
}
