/**
 * Inspector controls for the canonical Tailwind class string.
 *
 * Every control is a two-way view of one utility: it renders the value that
 * won the cascade for its CSS property, and writing replaces only that utility
 * at the current breakpoint. Nothing here holds style state of its own.
 */
import { RotateCcw } from 'lucide-react';
import { useEffect, useState } from 'react';

import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import type { ClassFieldDefinition } from '../../lib/tailwind/fields';
import { colorOptions, themeOptions, type FieldState } from '../../lib/tailwind/fields';
import type { TailwindTheme } from '../../lib/tailwind/theme';
import { SEMANTIC_ORDER } from '../../lib/tailwind/theme';
import { NativeSelect } from '../layout/ImmersiveChrome';
import { registryLabel } from '../../lib/i18n';
import { ColorControl, INSPECTOR_INPUT_CLASS } from './ValueControls';
import { useTranslation } from '@/i18n/I18nProvider';

/** The select entry that opens the free-form input. */
const CUSTOM = '__custom__';

/**
 * Whether a token control is showing its free-form input.
 *
 * An unset value reads as "Not set", not as an empty custom value; the input
 * appears when the value is not a token, or when the author asks for it.
 */
function useCustomMode(value: string, isToken: boolean): [boolean, (custom: boolean) => void] {
  const [custom, setCustom] = useState(value !== '' && !isToken);
  useEffect(() => { setCustom(value !== '' && !isToken); }, [value, isToken]);
  return [custom, setCustom];
}

/** Semantic token names, without the `--color-` prefix, in their declared order. */
const SEMANTIC_COLORS = SEMANTIC_ORDER.map((variable) => variable.replace(/^--color-/, ''));

export interface ClassControlProps {
  field: ClassFieldDefinition;
  state: FieldState;
  theme: TailwindTheme;
  /** Device label used in the "inherit" hint. */
  inheritedLabel: string;
  /**
   * What the canvas shows for this property right now. A field nothing sets
   * still has a value — the theme's, the browser's — and the control names it
   * instead of an empty "not set".
   */
  computed?: string;
  onChange: (value: string) => void;
  onReset: () => void;
}

export function ClassValueControl({ field, state, theme, inheritedLabel, computed, onChange, onReset }: ClassControlProps) {
  const { t } = useTranslation();
  const canReset = state.value !== '' && state.own;

  return (
    <div className="space-y-0.5">
      <div className="flex items-start gap-1">
        <div className="min-w-0 flex-1">
          <FieldInput field={field} state={state} theme={theme} computed={computed} onChange={onChange} />
        </div>
        {canReset && (
          <Button
            variant="ghost"
            size="icon-xs"
            className="!border-transparent shrink-0 text-[var(--color-fg-muted)]"
            title={t('web.style.remove_utility_breakpoint')}
            aria-label={t('common.reset')}
            onClick={onReset}
          >
            <RotateCcw className="h-3 w-3" />
          </Button>
        )}
      </div>
      {/* One line only where it says something the control cannot: that the
          value is inherited from a narrower device. What a field is for is
          its tooltip; the class a value writes lives in Advanced. */}
      {state.className && !state.own && (
        <p className="truncate text-2xs text-[var(--color-fg-muted)]" title={state.className}>
          {t('web.style.inherited_from', { className: state.className, source: inheritedLabel })}
        </p>
      )}
    </div>
  );
}

/** The "nothing set here" entry of a control, naming what shows instead. */
function useUnsetLabel(computed: string | undefined): string {
  const { t } = useTranslation();
  return computed ? t('web.style.auto_value', { value: computed }) : t('common.not_set');
}

function FieldInput({ field, state, theme, computed, onChange }: Omit<ClassControlProps, 'onReset' | 'inheritedLabel'>) {
  const { t } = useTranslation();
  const unset = useUnsetLabel(computed);
  switch (field.control) {
    case 'select':
      return (
        <NativeSelect aria-label={t(field.label)} value={state.value} onChange={(event) => onChange(event.target.value)} className={state.value === '' ? 'text-[var(--color-fg-muted)]' : ''}>
          <option value="">{unset}</option>
          {field.options?.map((option) => (
            <option key={option.value} value={option.value}>{registryLabel(t, option.label)}</option>
          ))}
        </NativeSelect>
      );
    case 'color':
      return <ColorField state={state} theme={theme} unset={unset} computed={computed} onChange={onChange} />;
    case 'theme':
      return <ThemeField field={field} state={state} theme={theme} unset={unset} onChange={onChange} />;
    case 'number':
      return <TextField state={state} onChange={onChange} type="number" placeholder={computed} />;
    default:
      return <ScaleField state={state} computed={computed} onChange={onChange} />;
  }
}

/**
 * Colour control: theme tokens first, then an exact value.
 *
 * Choosing a token emits `bg-primary`, so a later theme change restyles the
 * node; choosing a literal emits `bg-[#123456]`, which stays exact.
 */
function ColorField({ state, theme, unset, computed, onChange }: Omit<ClassControlProps, 'onReset' | 'inheritedLabel' | 'field'> & { unset: string }) {
  const { t } = useTranslation();
  const names = colorOptions(theme, SEMANTIC_COLORS);
  const isToken = names.includes(state.value);
  const literal = isToken ? (theme.value(`--color-${state.value}`) ?? '') : state.value;
  const [custom, setCustom] = useCustomMode(state.value, isToken);
  // The swatch shows the colour the canvas draws — the token's, the literal's,
  // or the inherited one when nothing is set here.
  const swatch = literal || (computed && /^#|^rgb|^hsl|^oklch/.test(computed) ? computed.split(' ')[0] : '');

  return (
    <div className="space-y-1">
      <div className="flex items-center gap-1">
      <span className="h-7 w-7 shrink-0 rounded-[var(--radius-md)] border border-[var(--color-border)]" style={{ background: swatch || 'repeating-conic-gradient(var(--color-bg-muted) 0 25%, transparent 0 50%) 50% / 8px 8px' }} aria-hidden="true" />
      <NativeSelect
        aria-label={t('web.style.colour_token')}
        value={custom ? CUSTOM : isToken ? state.value : ''}
        className={!custom && !isToken ? 'text-[var(--color-fg-muted)]' : ''}
        onChange={(event) => {
          if (event.target.value === CUSTOM) { setCustom(true); return; }
          setCustom(false);
          onChange(event.target.value);
        }}
      >
        <option value="">{unset}</option>
        {names.map((name) => (
          <option key={name} value={name}>{name}</option>
        ))}
        <option value={CUSTOM}>{t('web.style.custom')}</option>
      </NativeSelect>
      </div>
      {custom && <ColorControl value={isToken ? literal : state.value} onChange={onChange} />}
    </div>
  );
}

/** Theme-scale control (radius, shadow, font size, …) with an exact fallback. */
function ThemeField({ field, state, theme, unset, onChange }: Omit<ClassControlProps, 'onReset' | 'inheritedLabel'> & { unset: string }) {
  const { t } = useTranslation();
  const names = themeOptions(field, theme);
  const isScale = names.includes(state.value);
  const [custom, setCustom] = useCustomMode(state.value, isScale);

  return (
    <div className="space-y-1">
      <NativeSelect
        aria-label={t(field.label)}
        value={custom ? CUSTOM : isScale ? state.value : ''}
        className={!custom && !isScale ? 'text-[var(--color-fg-muted)]' : ''}
        onChange={(event) => {
          if (event.target.value === CUSTOM) { setCustom(true); return; }
          setCustom(false);
          onChange(event.target.value);
        }}
      >
        <option value="">{unset}</option>
        {names.map((name) => (
          <option key={name} value={name}>{name}</option>
        ))}
        <option value={CUSTOM}>{t('web.style.custom')}</option>
      </NativeSelect>
      {custom && <TextField state={state} onChange={onChange} placeholder="e.g. 1.25rem or 18px" />}
    </div>
  );
}

/**
 * Spacing control. A bare number is a scale step (`p-4`); anything with a unit
 * becomes an exact arbitrary value (`p-[13px]`), so neither is lossy.
 */
function ScaleField({ state, computed, onChange }: { state: FieldState; computed?: string; onChange: (value: string) => void }) {
  const { t } = useTranslation();
  return <TextField state={state} onChange={onChange} placeholder={computed ? t('web.style.auto_value', { value: computed }) : '4, 1/2, 13px, auto'} />;
}

function TextField({
  state,
  onChange,
  type = 'text',
  placeholder,
}: {
  state: FieldState;
  onChange: (value: string) => void;
  type?: string;
  placeholder?: string;
}) {
  const [draft, setDraft] = useState(state.value);
  useEffect(() => setDraft(state.value), [state.value]);

  return (
    <Input
      className={`${INSPECTOR_INPUT_CLASS} ${state.own ? '' : 'text-[var(--color-fg-muted)]'}`}
      type={type}
      value={draft}
      placeholder={placeholder}
      onChange={(event) => setDraft(event.target.value)}
      onBlur={() => onChange(draft)}
      onKeyDown={(event) => {
        if (event.key === 'Enter') onChange(draft);
      }}
    />
  );
}

/**
 * The raw class string, for utilities the controls do not model.
 *
 * Editing here is the same operation as editing through a control — both write
 * the one authoritative string — and classes the grammar does not recognise
 * survive untouched.
 */
export function ClassStringEditor({
  value,
  unknown,
  onChange,
}: {
  value: string;
  unknown: string[];
  onChange: (value: string) => void;
}) {
  const { t } = useTranslation();
  const [draft, setDraft] = useState(value);
  useEffect(() => setDraft(value), [value]);

  return (
    <div className="space-y-1">
      <Textarea
        className="min-h-16 px-1.5 py-1 font-mono text-xs leading-relaxed"
        value={draft}
        spellCheck={false}
        onChange={(event) => setDraft(event.target.value)}
        onBlur={() => onChange(draft)}
        aria-label={t('web.style.tailwind_classes')}
      />
      {unknown.length > 0 && (
        <p className="text-2xs leading-relaxed text-[var(--color-fg-muted)]">
          {t('web.style.kept_written_no_generated')} <span className="font-mono">{unknown.join(' ')}</span>
        </p>
      )}
    </div>
  );
}
