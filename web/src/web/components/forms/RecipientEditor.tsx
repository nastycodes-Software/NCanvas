import { useRef, useState } from 'react';
import { AtSign, ChevronDown, Plus, Tag, X } from 'lucide-react';

import { Button } from '@/components/ui/button';

import {
  DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuLabel,
  DropdownMenuSeparator, DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';

import type { EmailRecipient } from '../../lib/forms/types';
import { useTranslation } from '@/i18n/I18nProvider';

const EMAIL_PATTERN = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;

/**
 * The recipients of one mail header, as chips.
 *
 * A chip is one of two things and looks like it: an address somebody typed, or
 * a field of this form. The second is offered only for fields that hold an
 * e-mail address, because a recipient taken from a free-text answer would let a
 * visitor decide where their own submission is delivered. The server enforces
 * the same rule; this just means an author cannot reach the mistake.
 *
 * A comma, a semicolon, Enter or losing focus all commit the chip, because
 * every mail client in the world behaves that way and the muscle memory is
 * older than this application.
 */
export function RecipientEditor({
  label,
  hint,
  value,
  addressFields,
  single = false,
  onChange,
}: {
  label: string;
  hint?: string;
  value: EmailRecipient[];
  addressFields: Array<{ key: string; label: string }>;
  single?: boolean;
  onChange: (next: EmailRecipient[]) => void;
}) {
  const { t } = useTranslation();
  const [draft, setDraft] = useState('');
  const [error, setError] = useState<string | null>(null);
  const inputRef = useRef<HTMLInputElement>(null);

  const add = (recipient: EmailRecipient) => {
    const exists = value.some((entry) => entry.kind === recipient.kind && entry.value.toLowerCase() === recipient.value.toLowerCase());
    if (exists) return;
    onChange(single ? [recipient] : [...value, recipient]);
  };

  const commitDraft = (): boolean => {
    const text = draft.trim().replace(/[,;]$/, '');
    if (text === '') {
      setError(null);
      return true;
    }
    if (!EMAIL_PATTERN.test(text)) {
      setError(t('web.forms.studio.not_an_email_address', { value: text }));
      return false;
    }
    add({ kind: 'address', value: text });
    setDraft('');
    setError(null);
    return true;
  };

  const remove = (index: number) => onChange(value.filter((_, position) => position !== index));

  const fieldLabel = (key: string) => addressFields.find((field) => field.key === key)?.label ?? key;

  return (
    <div className="space-y-1">
      <div className="flex items-baseline gap-2">
        <span className="text-2xs font-medium text-[var(--color-fg-muted)]">{label}</span>
        {hint && <span className="text-2xs text-[var(--color-fg-subtle)]">{hint}</span>}
      </div>

      <div
        className="flex min-h-7 flex-wrap items-center gap-1 rounded-[var(--radius-md)] border border-[var(--color-border-subtle)] bg-[var(--color-surface)] px-1.5 py-1 focus-within:border-[var(--color-border)]"
        onClick={() => inputRef.current?.focus()}
      >
        {value.map((recipient, index) => (
          <span
            key={`${recipient.kind}:${recipient.value}:${index}`}
            className={`inline-flex max-w-full items-center gap-1 rounded px-1.5 py-0.5 text-2xs ${
              recipient.kind === 'field'
                ? 'bg-[var(--color-accent-subtle)] text-[var(--color-accent-text)]'
                : 'bg-[var(--color-bg-muted)] text-[var(--color-fg)]'
            }`}
          >
            {recipient.kind === 'field' ? <Tag className="h-2.5 w-2.5 shrink-0" /> : <AtSign className="h-2.5 w-2.5 shrink-0" />}
            <span className="truncate">
              {recipient.kind === 'field' ? `${fieldLabel(recipient.value)} (answer)` : recipient.value}
            </span>
            <button
              type="button"
              className="shrink-0 opacity-60 hover:opacity-100"
              aria-label={t('web.forms.studio.remove_value', { value: recipient.value })}
              onClick={(event) => { event.stopPropagation(); remove(index); }}
            >
              <X className="h-2.5 w-2.5" />
            </button>
          </span>
        ))}

        {(!single || value.length === 0) && (
          <input
            ref={inputRef}
            value={draft}
            placeholder={value.length === 0 ? t('web.forms.studio.name_example_com') : ''}
            className="min-w-32 flex-1 bg-transparent text-2xs text-[var(--color-fg)] outline-none placeholder:text-[var(--color-fg-subtle)]"
            onChange={(event) => {
              const next = event.target.value;
              setError(null);
              // Pasting a list from a mail client should just work.
              if (/[,;]/.test(next)) {
                const parts = next.split(/[,;]+/);
                const trailing = parts.pop() ?? '';
                for (const part of parts) {
                  const candidate = part.trim();
                  if (candidate !== '' && EMAIL_PATTERN.test(candidate)) add({ kind: 'address', value: candidate });
                }
                setDraft(trailing.trim());
                return;
              }
              setDraft(next);
            }}
            onKeyDown={(event) => {
              if (event.key === 'Enter' || event.key === 'Tab') {
                if (draft.trim() !== '') {
                  event.preventDefault();
                  commitDraft();
                }
                return;
              }
              if (event.key === 'Backspace' && draft === '' && value.length > 0) remove(value.length - 1);
            }}
            onBlur={() => commitDraft()}
          />
        )}

        {addressFields.length > 0 && (
          <DropdownMenu>
            <DropdownMenuTrigger asChild>
              <Button variant="ghost" size="icon-xs" className="!border-transparent shrink-0" title={t('web.forms.studio.use_answer_form')}>
                <Plus className="h-3.5 w-3.5" />
              </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end" className="w-56">
              <DropdownMenuLabel className="text-2xs">{t('web.forms.studio.use_answer')}</DropdownMenuLabel>
              <DropdownMenuSeparator />
              {addressFields.map((field) => (
                <DropdownMenuItem
                  key={field.key}
                  className="text-xs"
                  onSelect={() => add({ kind: 'field', value: field.key })}
                >
                  <Tag className="mr-1.5 h-3 w-3" />
                  {field.label}
                  <span className="ml-auto text-2xs text-[var(--color-fg-subtle)]">{`{{field.${field.key}}}`}</span>
                </DropdownMenuItem>
              ))}
            </DropdownMenuContent>
          </DropdownMenu>
        )}
      </div>

      {error && <p className="text-2xs text-[var(--color-danger)]">{error}</p>}
      {addressFields.length === 0 && (
        <p className="text-2xs text-[var(--color-fg-subtle)]">
          {t('web.forms.studio.add_mail_field_form')}
        </p>
      )}
    </div>
  );
}

/** Reply-To is one recipient, and reads better with its own affordance. */
export function ReplyToEditor({
  value,
  addressFields,
  onChange,
}: {
  value: EmailRecipient | null;
  addressFields: Array<{ key: string; label: string }>;
  onChange: (next: EmailRecipient | null) => void;
}) {
  const { t } = useTranslation();
  return (
    <div className="space-y-1">
      <RecipientEditor
        label={t('web.forms.studio.reply')}
        hint={t('ncanvas.reply_hint')}
        value={value ? [value] : []}
        addressFields={addressFields}
        single
        onChange={(next) => onChange(next[0] ?? null)}
      />
      {value?.kind === 'field' && (
        <p className="flex items-center gap-1 text-2xs text-[var(--color-fg-subtle)]">
          <ChevronDown className="h-2.5 w-2.5 rotate-[-90deg]" />
          {t('web.forms.studio.replying_goes_whatever_visitor')}
        </p>
      )}
    </div>
  );
}
