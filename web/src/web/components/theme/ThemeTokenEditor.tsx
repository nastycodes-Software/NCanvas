import { useEffect, useState } from 'react';
import { Plus, Trash2 } from 'lucide-react';

import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { BUILDER_CHROME, BuilderEmptyState } from '../builder/BuilderChrome';
import { InspectorField, InspectorSection } from '../builder/InspectorSection';
import { NativeSelect, PanelToolbar } from '../layout/ImmersiveChrome';
import { StyleValueControl, type StyleFieldDefinition } from '../builder/StyleControls';
import {
  TOKEN_TYPES_BY_CATEGORY,
  flattenThemeTokens,
  tokenReference,
  type ThemeCssValue,
  type ThemeStudioModel,
  type ThemeTokenCategory,
  type ThemeTokenType,
} from '../../lib/theme';
import { useTranslation, type TranslateFn } from '@/i18n/I18nProvider';

interface ThemeTokenEditorProps {
  category: ThemeTokenCategory;
  model: ThemeStudioModel;
  fontChoices?: Array<{ value: string; label: string }>;
  onChange: (values: Record<string, ThemeCssValue>, tokenTypes: Record<string, ThemeTokenType>, rename?: { from: string; to: string }) => void;
}

export function ThemeTokenEditor({ category, model, fontChoices = [], onChange }: ThemeTokenEditorProps) {
  const { t } = useTranslation();
  const values = model.tokens[category];
  const allowedTypes = TOKEN_TYPES_BY_CATEGORY[category];
  const [newType, setNewType] = useState<ThemeTokenType>(allowedTypes[0]);
  useEffect(() => setNewType(allowedTypes[0]), [allowedTypes]);
  const allTokens = flattenThemeTokens(model.tokens, undefined, model.token_types);

  const add = () => {
    let index = 1;
    const prefix = category === 'custom' ? 'custom' : category.replace(/s$/, '');
    let key = `${prefix}.new-token`;
    while (key in values) key = `${prefix}.new-token-${++index}`;
    onChange({ ...values, [key]: defaultValue(newType, fontChoices) }, { ...model.token_types, [key]: newType });
  };

  // The panel's own header names the category; what is left is the one action
  // that belongs to this body — add a token, of a chosen type.
  return <div className="flex min-h-0 flex-1 flex-col">
    <PanelToolbar>
      {allowedTypes.length > 1 && <NativeSelect aria-label={t('web.theme.studio.type_token_add')} className="min-w-0 flex-1" value={newType} onChange={(event) => setNewType(event.target.value as ThemeTokenType)}>{allowedTypes.map((type) => <option key={type} value={type}>{typeLabel(type)}</option>)}</NativeSelect>}
      <Button size="xs" className={allowedTypes.length > 1 ? 'shrink-0' : 'w-full'} onClick={add}><Plus className="h-3.5 w-3.5" />{t('common.add')}</Button>
    </PanelToolbar>
    <div className="min-h-0 flex-1 overflow-y-auto">
      {Object.keys(values).length === 0 ? <div className={BUILDER_CHROME.panelPadding}><BuilderEmptyState title={t('web.theme.studio.no_tokens_in_category', { category: label(t, category) })} description={t('web.theme.studio.add_first_typed_token')} action={<Button size="xs" onClick={add}><Plus className="h-3.5 w-3.5" />{t('web.theme.studio.add_token')}</Button>} /></div> : Object.entries(values).map(([name, value], index) => {
        const type = model.token_types[name] ?? allowedTypes[0];
        const compatible = allTokens.filter((token) => token.path !== name && token.type === type);
        const definition = tokenField(type, fontChoices);
        const studioValue = typeof value === 'object' ? tokenReference(value.token) : value;
        // The row says what the token is worth before it is opened: its
        // resolved value, and for a colour the colour itself.
        const resolved = String(allTokens.find((token) => token.path === name)?.value ?? studioValue);
        const shown = typeof value === 'object' ? `→ ${value.token}` : resolved;
        return <InspectorSection
          key={name}
          title={name}
          code
          summary={shown}
          leading={type === 'color' ? <span className="h-4 w-4 shrink-0 rounded-[3px] border border-[var(--color-border)]" style={{ background: resolved }} aria-hidden="true" /> : undefined}
          defaultOpen={index === 0 && Object.keys(values).length < 4}
          persistKey={`theme-token-${category}-${name}`}
          action={<Button variant="ghost" size="icon-xs" className="!border-transparent text-[var(--color-fg-muted)] hover:text-[var(--color-danger)]" title={t('web.theme.studio.delete_token')} onClick={() => {
          const next = { ...values }; delete next[name];
          const types = { ...model.token_types }; delete types[name];
          onChange(next, types);
        }}><Trash2 className="h-3.5 w-3.5" /></Button>}>
          <div className="space-y-2 pt-1">
            <InspectorField label={t('web.theme.studio.identifier')}><EditableTokenName value={name} existing={Object.keys(values)} onCommit={(nextName) => {
              const next = { ...values }; delete next[name]; next[nextName] = value;
              const types = { ...model.token_types }; delete types[name]; types[nextName] = type;
              onChange(next, types, { from: name, to: nextName });
            }} /></InspectorField>
            {allowedTypes.length > 1 && <InspectorField label={t('common.type')}><NativeSelect aria-label={t('web.theme.studio.type_name', { name })} value={type} onChange={(event) => {
              const nextType = event.target.value as ThemeTokenType;
              onChange({ ...values, [name]: defaultValue(nextType, fontChoices) }, { ...model.token_types, [name]: nextType });
            }}>{allowedTypes.map((item) => <option key={item} value={item}>{typeLabel(item)}</option>)}</NativeSelect></InspectorField>}
            <StyleValueControl
              definition={definition}
              value={studioValue}
              inherited={undefined}
              device="desktop"
              source={`${t('web.theme.studio.theme_token')} · ${typeLabel(type)}`}
              tokens={compatible}
              onChange={(nextValue) => {
                const reference = compatible.find((token) => token.cssValue === nextValue);
                onChange({ ...values, [name]: reference ? { token: reference.path } : nextValue }, model.token_types);
              }}
              onReset={() => onChange({ ...values, [name]: defaultValue(type, fontChoices) }, model.token_types)}
            />
          </div>
        </InspectorSection>;
      })}
    </div>
  </div>;
}

function EditableTokenName({ value, existing, onCommit }: { value: string; existing: string[]; onCommit: (value: string) => void }) {
  const [draft, setDraft] = useState(value);
  useEffect(() => setDraft(value), [value]);
  return <Input className="h-7 font-mono text-xs" value={draft} onChange={(event) => setDraft(event.target.value.toLowerCase().replace(/[^a-z0-9._-]/g, ''))} onBlur={() => {
    if (/^[a-z][a-z0-9]*(?:[._-][a-z0-9]+)*$/.test(draft) && (!existing.includes(draft) || draft === value)) onCommit(draft);
    else setDraft(value);
  }} />;
}

function tokenField(type: ThemeTokenType, fontChoices: Array<{ value: string; label: string }>): StyleFieldDefinition {
  const base = { key: `theme_${type}`, cssProperty: '', label: typeLabel(type), description: '', group: 'effects' as const, semanticType: 'text' as const, tokenTypes: [type], responsive: false };
  if (type === 'color') return { ...base, semanticType: 'color', control: 'color' };
  if (['font_size', 'letter_spacing', 'spacing', 'sizing', 'radius', 'breakpoint'].includes(type)) return { ...base, semanticType: 'length', control: 'length' };
  if (type === 'font_weight') return { ...base, semanticType: 'font', control: 'select', options: ['100', '200', '300', '400', '500', '600', '700', '800', '900', 'normal', 'bold'].map((value) => ({ value, label: value })) };
  if (type === 'line_height') return { ...base, semanticType: 'font', control: 'line-height' };
  if (type === 'border') return { ...base, semanticType: 'border', control: 'border' };
  if (type === 'shadow') return { ...base, semanticType: 'shadow', control: 'shadow' };
  if (type === 'font_family' && fontChoices.length) return { ...base, semanticType: 'font', control: 'select', options: fontChoices };
  if (type === 'layout') return { ...base, semanticType: 'layout', control: 'select', options: ['block', 'flex', 'grid', 'inline', 'inline-block', 'none'].map((value) => ({ value, label: value })) };
  return { ...base, control: 'text' };
}

function defaultValue(type: ThemeTokenType, fontChoices: Array<{ value: string; label: string }>): string | number {
  switch (type) {
    case 'color': return '#64748b';
    case 'font_family': return fontChoices[0]?.value ?? 'system-ui, sans-serif';
    case 'font_weight': return 400;
    case 'font_size': return '1rem';
    case 'line_height': return '1.5';
    case 'letter_spacing': return '0em';
    case 'spacing': return '1rem';
    case 'sizing': return '10rem';
    case 'layout': return 'block';
    case 'border': return '1px solid #cbd5e1';
    case 'radius': return '0.5rem';
    case 'shadow': return '0px 4px 12px 0px rgba(0,0,0,0.15)';
    case 'effect': return '150ms ease';
    case 'breakpoint': return '640px';
    default: return 'value';
  }
}

function typeLabel(type: ThemeTokenType) { return type.replaceAll('_', ' ').replace(/\b\w/g, (letter) => letter.toUpperCase()); }
function label(t: TranslateFn, category: ThemeTokenCategory) { return t(`web.theme.studio.category.${category}`); }
