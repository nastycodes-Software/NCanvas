import { useRef } from 'react';
import { Braces } from 'lucide-react';

import { Button } from '@/components/ui/button';
import {
  DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuLabel,
  DropdownMenuSeparator, DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';

import type { MailToken } from '../../lib/forms/types';
import { useTranslation } from '@/i18n/I18nProvider';

/**
 * A template input with the form's own tokens one click away.
 *
 * Nobody should have to remember that the company field is `{{field.company}}`,
 * and nobody should have to guess whether it is `{{ field.company }}` or
 * `{{fields.company}}`. The menu lists what this form actually has, and clicking
 * inserts it where the cursor is — replacing the selection if there is one, and
 * leaving the caret after what was inserted so typing continues naturally.
 */
export function TemplateField({
  label,
  hint,
  value,
  tokens,
  multiline = false,
  rows = 8,
  monospace = false,
  placeholder,
  onChange,
}: {
  label: string;
  hint?: string;
  value: string;
  tokens: MailToken[];
  multiline?: boolean;
  rows?: number;
  monospace?: boolean;
  placeholder?: string;
  onChange: (next: string) => void;
}) {
  const { t } = useTranslation();
  const ref = useRef<HTMLInputElement | HTMLTextAreaElement | null>(null);
  const caretAfterInsert = useRef<number | null>(null);

  const insert = (token: string) => {
    const element = ref.current;
    if (!element) {
      onChange(value + token);
      return;
    }
    const start = element.selectionStart ?? value.length;
    const end = element.selectionEnd ?? start;
    onChange(value.slice(0, start) + token + value.slice(end));
    caretAfterInsert.current = start + token.length;
  };

  /**
   * Put the author back where they were.
   *
   * The menu returns focus to its own trigger when it closes, which would
   * leave the caret in a field nobody is typing in. Taking over that step is
   * the only way to win it — a timer racing the menu's own focus call is a
   * race, and on a slow frame it loses.
   */
  const restoreCaret = (event: Event) => {
    const element = ref.current;
    const caret = caretAfterInsert.current;
    if (element === null || caret === null) {
      return;
    }
    event.preventDefault();
    caretAfterInsert.current = null;
    element.focus();
    element.setSelectionRange(caret, caret);
  };

  const fieldTokens = tokens.filter((token) => token.group === 'fields');
  const metaTokens = tokens.filter((token) => token.group !== 'fields');

  const shared = {
    value,
    placeholder,
    onChange: (event: React.ChangeEvent<HTMLInputElement | HTMLTextAreaElement>) => onChange(event.target.value),
    className: `w-full rounded-[var(--radius-md)] border border-[var(--color-border-subtle)] bg-[var(--color-surface)] px-2 py-1.5 text-xs text-[var(--color-fg)] outline-none placeholder:text-[var(--color-fg-subtle)] focus:border-[var(--color-border)] ${
      monospace ? 'font-mono text-2xs leading-relaxed' : ''
    }`,
  };

  return (
    <div className="space-y-1">
      <div className="flex items-center gap-2">
        <span className="text-2xs font-medium text-[var(--color-fg-muted)]">{label}</span>
        {hint && <span className="text-2xs text-[var(--color-fg-subtle)]">{hint}</span>}
        <div className="ml-auto">
          <DropdownMenu>
            <DropdownMenuTrigger asChild>
              <Button variant="ghost" size="xs" className="!border-transparent">
                <Braces className="h-3.5 w-3.5" />
                {t('web.forms.studio.insert_field')}
              </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end" className="max-h-80 w-64 overflow-y-auto" onCloseAutoFocus={restoreCaret}>
              {fieldTokens.length > 0 && (
                <>
                  <DropdownMenuLabel className="text-2xs">{t('web.forms.studio.form_fields')}</DropdownMenuLabel>
                  {fieldTokens.map((token) => (
                    <DropdownMenuItem key={token.token} className="text-xs" onSelect={() => insert(token.token)}>
                      <span className="truncate">{token.label}</span>
                      <span className="ml-auto pl-2 font-mono text-2xs text-[var(--color-fg-subtle)]">{token.token}</span>
                    </DropdownMenuItem>
                  ))}
                  <DropdownMenuSeparator />
                </>
              )}
              <DropdownMenuLabel className="text-2xs">{t('web.forms.studio.everything_else')}</DropdownMenuLabel>
              {metaTokens.map((token) => (
                <DropdownMenuItem key={token.token} className="text-xs" onSelect={() => insert(token.token)}>
                  <span className="truncate">{token.label}</span>
                  <span className="ml-auto pl-2 font-mono text-2xs text-[var(--color-fg-subtle)]">{token.token}</span>
                </DropdownMenuItem>
              ))}
            </DropdownMenuContent>
          </DropdownMenu>
        </div>
      </div>

      {multiline ? (
        <textarea {...shared} ref={ref as React.Ref<HTMLTextAreaElement>} rows={rows} spellCheck={false} />
      ) : (
        <input {...shared} ref={ref as React.Ref<HTMLInputElement>} type="text" />
      )}
    </div>
  );
}
