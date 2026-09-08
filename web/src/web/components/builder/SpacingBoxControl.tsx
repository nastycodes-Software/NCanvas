import { useEffect, useState } from 'react';

import { useTranslation } from '@/i18n/I18nProvider';

import type { ClassList } from '../../lib/tailwind/classList';
import { FIELD_BY_KEY } from '../../lib/tailwind/fields';
import type { TailwindDevice } from '../../lib/tailwind/registry';
import {
  readAll, readSide, spacingFieldKey, writeAll, writeSide,
  type SideState, type SpacingKind, type SpacingSide,
} from '../../lib/tailwind/spacing';

/**
 * Spacing as a picture of the box: margin outside, padding inside, one field
 * per side where that side is — the way browser developer tools draw it.
 *
 * Fourteen separate rows (p, px, py, pt, …) asked the author to know Tailwind's
 * shorthand; here they type next to the edge they mean. A side shows its own
 * value in full colour; a value it only inherits — from `p-4`, an axis, or a
 * narrower device — shows greyed as the placeholder, so typing over it is
 * obviously an override. An empty field clears the side.
 */
export function SpacingBoxControl({ classList, device, onChange }: {
  classList: ClassList;
  device: TailwindDevice;
  onChange: (next: ClassList) => void;
}) {
  const { t } = useTranslation();
  const side = (kind: SpacingKind, which: SpacingSide) => (
    <SpacingInput
      state={readSide(classList, kind, which, device)}
      label={t(FIELD_BY_KEY[spacingFieldKey(kind, which)].label)}
      allowAuto={kind === 'margin'}
      onCommit={(value) => onChange(writeSide(classList, kind, which, value, device))}
    />
  );
  const all = (kind: SpacingKind) => (
    <label className="flex items-center gap-1 normal-case tracking-normal">
      <span className="text-[var(--color-fg-muted)]">{t('web.style.box.all')}</span>
      <SpacingInput
        state={readAll(classList, kind, device)}
        label={t(FIELD_BY_KEY[spacingFieldKey(kind, 'all')].label)}
        allowAuto={kind === 'margin'}
        onCommit={(value) => onChange(writeAll(classList, kind, value, device))}
      />
    </label>
  );

  return (
    <div className="space-y-1.5">
      <div className="rounded-[var(--radius-md)] border border-dashed border-[rgba(214,140,60,0.55)] bg-[rgba(246,178,107,0.12)] p-1.5">
        <div className="mb-1 flex items-center justify-between gap-2 text-2xs font-medium text-[var(--color-fg)]">
          <span>{t('web.style.margin')}</span>
          {all('margin')}
        </div>
        <div className="grid grid-cols-[3rem_minmax(0,1fr)_3rem] items-center gap-1">
          <span />
          <div className="flex justify-center">{side('margin', 'top')}</div>
          <span />
          {side('margin', 'left')}
          <div className="rounded-[var(--radius-sm)] border border-dashed border-[rgba(100,160,80,0.6)] bg-[rgba(147,196,125,0.16)] p-1.5">
            <div className="mb-1 flex items-center justify-between gap-1 text-2xs font-medium text-[var(--color-fg)]">
              <span className="truncate">{t('web.style.padding')}</span>
              {all('padding')}
            </div>
            <div className="grid grid-cols-[3rem_minmax(0,1fr)_3rem] items-center gap-1">
              <span />
              <div className="flex justify-center">{side('padding', 'top')}</div>
              <span />
              {side('padding', 'left')}
              <div className="flex h-7 items-center justify-center rounded-[var(--radius-sm)] border border-[var(--color-border-subtle)] bg-[var(--color-bg)] text-2xs text-[var(--color-fg-muted)]">
                {t('web.style.box.content')}
              </div>
              {side('padding', 'right')}
              <span />
              <div className="flex justify-center">{side('padding', 'bottom')}</div>
              <span />
            </div>
          </div>
          {side('margin', 'right')}
          <span />
          <div className="flex justify-center">{side('margin', 'bottom')}</div>
          <span />
        </div>
      </div>
      <p className="text-2xs leading-relaxed text-[var(--color-fg-muted)]">{t('web.style.box.hint')}</p>
    </div>
  );
}

/** One side's value: a scale step (`4`), an exact length (`13px`), or `auto` for margins. */
function SpacingInput({ state, label, allowAuto, onCommit }: {
  state: SideState;
  label: string;
  allowAuto: boolean;
  onCommit: (value: string) => void;
}) {
  const shown = state.own ? state.value : '';
  const [draft, setDraft] = useState(shown);
  useEffect(() => setDraft(shown), [shown]);
  const commit = () => {
    const value = draft.trim();
    if (value === shown) return;
    if (value === 'auto' && !allowAuto) { setDraft(shown); return; }
    onCommit(value);
  };
  return (
    <input
      type="text"
      inputMode="decimal"
      aria-label={label}
      title={state.className ? `${label} · ${state.className}` : label}
      value={draft}
      placeholder={state.own ? '' : state.value || '–'}
      onChange={(event) => setDraft(event.target.value)}
      onBlur={commit}
      onKeyDown={(event) => {
        if (event.key === 'Enter') { event.preventDefault(); commit(); }
        if (event.key === 'Escape') setDraft(shown);
      }}
      className="h-6 w-12 rounded-[var(--radius-sm)] border border-[var(--color-border)] bg-[var(--color-bg)] px-1 text-center text-2xs tabular-nums text-[var(--color-fg)] placeholder:text-[var(--color-fg-subtle)] focus:border-[var(--color-accent)] focus:outline-none"
    />
  );
}
