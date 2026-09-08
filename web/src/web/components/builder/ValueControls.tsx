/**
 * The two value controls every inspector shares.
 *
 * A colour is a swatch and the value beside it; a length is a number and its
 * unit. Theme rules, text styles, node classes and tokens all ask for one or
 * the other, and they used to draw each one their own way. Now there is one
 * of each, at the inspector's 28px height, with the kit's input skin.
 */
import { useEffect, useState } from 'react';

import { Input, inputClassName } from '@/components/ui/input';

import { NativeSelect } from '../layout/ImmersiveChrome';
import { BUILDER_CHROME } from './BuilderChrome';

/** The inspector's control: the kit input at the dense height. */
export const INSPECTOR_INPUT_CLASS = `${BUILDER_CHROME.controlHeight} text-xs`;

/** A native colour input cannot show a token, so anything but a hex literal falls back to black. */
export function hexColor(value: string): string {
  const short = value.match(/^#([0-9a-f]{3})$/i)?.[1];
  if (short) return `#${short.split('').map((item) => item + item).join('')}`;
  return /^#[0-9a-f]{6}$/i.test(value) ? value : '#000000';
}

/**
 * Swatch and text. The swatch drives a native colour picker; the text takes
 * anything CSS takes — `rgba(…)`, a named colour, `currentColor` — and is
 * validated by `validate` when the caller has rules of its own.
 */
export function ColorControl({ value, onChange, validate, label = 'Choose colour', placeholder }: {
  value: string;
  onChange: (value: string) => void;
  /** Returns false to keep an invalid draft local instead of committing it. */
  validate?: (value: string) => boolean;
  label?: string;
  placeholder?: string;
}) {
  const [draft, setDraft] = useState(value);
  useEffect(() => setDraft(value), [value]);
  const valid = validate ? validate(draft) : true;
  return (
    <div className="flex gap-1">
      <input
        type="color"
        className={`${inputClassName} ${BUILDER_CHROME.controlHeight} w-8 shrink-0 cursor-pointer p-0.5`}
        value={hexColor(draft)}
        onChange={(event) => { setDraft(event.target.value); onChange(event.target.value); }}
        aria-label={label}
      />
      <Input
        className={`${INSPECTOR_INPUT_CLASS} min-w-0 flex-1 font-mono`}
        value={draft}
        placeholder={placeholder}
        aria-invalid={!valid}
        onChange={(event) => {
          const next = event.target.value;
          setDraft(next);
          if (!validate || validate(next)) onChange(next);
        }}
      />
    </div>
  );
}

export const LENGTH_UNITS = ['px', '%', 'rem', 'em', 'vw', 'vh', 'fr', 'auto'] as const;

/**
 * Number and unit. `auto` (or any keyword listed in `units`) stands alone;
 * a value the pattern does not understand — `calc(…)`, a variable — is shown
 * in a plain input rather than being mangled into a number.
 */
export function LengthControl({ value, onChange, units = LENGTH_UNITS, defaultUnit = 'px', keywords = ['auto', 'normal'], min, label = 'Value' }: {
  value: string;
  onChange: (value: string) => void;
  units?: readonly string[];
  defaultUnit?: string;
  /** Unit entries that are whole values in themselves. */
  keywords?: readonly string[];
  min?: number;
  label?: string;
}) {
  const trimmed = value.trim();
  const keyword = keywords.includes(trimmed) ? trimmed : null;
  const match = trimmed.match(/^(-?(?:\d+\.?\d*|\.\d+))([a-z%]*)$/i);
  if (!match && !keyword && trimmed) {
    return <Input className={INSPECTOR_INPUT_CLASS} value={value} aria-label={label} onChange={(event) => onChange(event.target.value)} />;
  }
  const number = keyword ? '' : match?.[1] ?? '';
  const unit = keyword ?? (match?.[2] || defaultUnit);
  return (
    <div className="flex">
      <Input
        className={`${INSPECTOR_INPUT_CLASS} min-w-0 rounded-r-none`}
        type="number"
        step="any"
        min={min}
        value={number}
        disabled={!!keyword}
        aria-label={label}
        onChange={(event) => onChange(event.target.value === '' ? '' : `${event.target.value}${unit}`)}
      />
      <NativeSelect
        className="w-16 rounded-l-none border-l-0"
        value={unit}
        aria-label={`${label} unit`}
        onChange={(event) => {
          const next = event.target.value;
          onChange(keywords.includes(next) ? next : `${number || 0}${next}`);
        }}
      >
        {units.map((item) => <option key={item} value={item}>{item === '' ? 'ratio' : item}</option>)}
      </NativeSelect>
    </div>
  );
}
