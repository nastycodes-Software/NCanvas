import { Plus, Trash2, Type } from 'lucide-react';

import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { BUILDER_CHROME, BuilderEmptyState } from '../builder/BuilderChrome';
import { InspectorField, InspectorSection } from '../builder/InspectorSection';
import { NativeSelect, PanelToolbar } from '../layout/ImmersiveChrome';
import { StyleValueControl, styleFieldForProperty, tokensForStyleField } from '../builder/StyleControls';
import { flattenThemeTokens, tokenReference, type ThemeFont, type ThemeStudioModel, type ThemeTextStyle, type ThemeTokenOption } from '../../lib/theme';
import type { WebFontFamily } from '../../lib/webApi';
import { workspaceFontCss } from './FontLibraryPanel';
import { useTranslation } from '@/i18n/I18nProvider';
import { registryLabel } from '../../lib/i18n';

const SYSTEM_FONTS = [
  { label: 'web.theme.studio.system_ui', value: 'system-ui, sans-serif', source: 'System' },
  { label: 'web.theme.studio.modern_sans', value: 'Arial, Helvetica, sans-serif', source: 'System' },
  { label: 'web.theme.studio.editorial_serif', value: 'Georgia, Times New Roman, serif', source: 'System' },
  { label: 'web.theme.studio.monospace', value: 'ui-monospace, SFMono-Regular, Menlo, monospace', source: 'System' },
];

const STYLE_FIELDS: Array<{ field: keyof ThemeTextStyle; property: string }> = [
  { field: 'color', property: 'color' }, { field: 'font_weight', property: 'font-weight' }, { field: 'font_size', property: 'font-size' },
  { field: 'font_style', property: 'font-style' }, { field: 'line_height', property: 'line-height' }, { field: 'letter_spacing', property: 'letter-spacing' },
  { field: 'text_align', property: 'text-align' }, { field: 'text_transform', property: 'text-transform' }, { field: 'text_decoration', property: 'text-decoration' },
];

export function TypographyEditor({ model, library, onFonts, onStyles }: { model: ThemeStudioModel; library: WebFontFamily[]; onFonts: (fonts: ThemeFont[]) => void; onStyles: (styles: ThemeTextStyle[]) => void }) {
  const { t } = useTranslation();
  const tokens = flattenThemeTokens(model.tokens, undefined, model.token_types);
  const fontTokens = tokens.filter((token) => token.type === 'font_family');
  const linkedFaces = new Set(model.fonts.filter((font) => font.source === 'managed').flatMap((font) => font.face_ids ?? []));
  const fontChoices = [
    ...SYSTEM_FONTS,
    ...library.map((family) => ({ label: family.family, value: `${family.family}, ${family.fallback_stack}`, source: family.faces.some((face) => linkedFaces.has(face.id)) ? t('web.theme.studio.workspace_linked') : t('web.theme.studio.workspace_link_on_use'), family })),
  ];
  const updateStyle = (index: number, field: keyof ThemeTextStyle, value: string | number) => onStyles(model.text_styles.map((style, itemIndex) => itemIndex === index ? { ...style, [field]: value, edited: [...new Set([...(style.edited ?? []), field])] } : style));
  const add = () => { let index = model.text_styles.length + 1; let id = `text-style-${index}`; while (model.text_styles.some((style) => style.id === id)) id = `text-style-${++index}`; onStyles([...model.text_styles, { id, name: 'New text style', color: 'currentColor', font: SYSTEM_FONTS[0].value, font_weight: 400, font_size: '1rem', font_style: 'normal', line_height: '1.5', letter_spacing: '0em', text_align: 'left', text_transform: 'none', text_decoration: 'none' }]); };

  return <div className="flex min-h-0 flex-1 flex-col"><style>{workspaceFontCss(library)}</style><PanelToolbar><Button size="xs" className="w-full" onClick={add}><Plus className="h-3.5 w-3.5" />{t('web.theme.studio.add_text_style')}</Button></PanelToolbar><div className="min-h-0 flex-1 overflow-y-auto">
    {model.text_styles.length === 0 ? <div className={BUILDER_CHROME.panelPadding}><BuilderEmptyState title={t('web.theme.studio.no_text_styles')} description={t('web.theme.studio.create_named_style_reusable')} action={<Button size="xs" onClick={add}><Plus className="h-3.5 w-3.5" />{t('web.theme.studio.add_style')}</Button>} /></div> : model.text_styles.map((style, index) => <InspectorSection key={`${style.id}-${index}`} title={style.name || style.id} defaultOpen={index === 0} persistKey={`theme-text-style-${style.id}`} action={<Button variant="ghost" size="icon-xs" className="!border-transparent text-[var(--color-fg-muted)] hover:text-[var(--color-danger)]" title={t('web.theme.studio.delete_text_style')} onClick={() => onStyles(model.text_styles.filter((_, itemIndex) => itemIndex !== index))}><Trash2 className="h-3.5 w-3.5" /></Button>}>
      <div className="space-y-3 pt-1"><div className="grid grid-cols-2 gap-2"><InspectorField label={t('common.name')}><Input className="h-7 text-xs" value={style.name} onChange={(event) => updateStyle(index, 'name', event.target.value)} /></InspectorField><InspectorField label={t('web.theme.studio.identifier')}><Input className="h-7 font-mono text-xs" value={style.id} onChange={(event) => updateStyle(index, 'id', event.target.value.toLowerCase().replace(/[^a-z0-9._-]/g, ''))} /></InspectorField></div>
        <div className="rounded-[var(--radius-md)] border border-[var(--color-border-subtle)] bg-[var(--color-bg-subtle)] p-3"><div className={`mb-1 flex items-center gap-2 ${BUILDER_CHROME.sectionLabel}`}><Type className="h-3.5 w-3.5" />{t('web.theme.studio.live_specimen')}</div><p className="break-words" style={specimenStyle(style)}>{t('web.theme.studio.sphinx_black_quartz_judge')}</p></div>
        <InspectorField label={t('web.theme.studio.family')}><FontFamilyControl value={style.font} tokens={fontTokens} choices={fontChoices} onChange={(value, family) => { if (family && !family.faces.every((face) => linkedFaces.has(face.id))) onFonts(linkFamily(model.fonts, family)); updateStyle(index, 'font', value); }} /></InspectorField>
        {STYLE_FIELDS.map(({ field, property }) => { const definition = styleFieldForProperty(property); if (!definition) return null; const availableTokens = tokensForStyleField(definition, tokens); return <InspectorField key={field} label={t(definition.label)}><StyleValueControl definition={definition} value={style[field] as string | number} inherited={undefined} device="desktop" source={`${t('web.theme.studio.text_style')} · ${style.id}`} tokens={availableTokens} onChange={(value) => updateStyle(index, field, value)} onReset={() => updateStyle(index, field, styleDefault(field))} /></InspectorField>; })}
      </div>
    </InspectorSection>)}
  </div></div>;
}

function FontFamilyControl({ value, tokens, choices, onChange }: { value: string; tokens: ThemeTokenOption[]; choices: Array<{ label: string; value: string; source: string; family?: WebFontFamily }>; onChange: (value: string, family?: WebFontFamily) => void }) {
  const { t } = useTranslation();
  const token = tokens.find((item) => tokenReference(item.path) === value);
  const choice = choices.find((item) => item.value === value);
  const legacy = !token && !choice && value;
  const mode = token ? 'token' : 'family';
  return <div className="space-y-0.5"><div className="flex gap-1"><NativeSelect aria-label={t('web.theme.studio.family_token')} className="w-20 shrink-0" value={mode} onChange={(event) => event.target.value === 'token' ? onChange(tokens[0]?.cssValue ?? SYSTEM_FONTS[0].value) : onChange(choices[0].value, choices[0].family)}><option value="family">{t('web.theme.studio.family')}</option><option value="token" disabled={!tokens.length}>{t('web.theme.studio.token')}</option></NativeSelect>{mode === 'token' ? <NativeSelect aria-label={t('web.theme.studio.font_token')} className="min-w-0 flex-1" value={value} onChange={(event) => onChange(event.target.value)}>{tokens.map((item) => <option key={item.path} value={item.cssValue}>{item.path} · {item.value}</option>)}</NativeSelect> : <NativeSelect aria-label={t('web.theme.studio.font_family')} className="min-w-0 flex-1" value={legacy ? '__legacy__' : value} onChange={(event) => { const next = choices.find((item) => item.value === event.target.value); if (next) onChange(next.value, next.family); }}><optgroup label={t('web.theme.studio.system')}>{choices.filter((item) => !item.family).map((item) => <option key={item.value} value={item.value}>{registryLabel(t, item.label)}</option>)}</optgroup><optgroup label={t('web.theme.studio.workspace')}>{choices.filter((item) => item.family).map((item) => <option key={item.family!.id} value={item.value}>{item.label} · {item.source.replace('Workspace · ', '')}</option>)}</optgroup>{legacy && <option value="__legacy__">{t('web.theme.studio.legacy_family_preserved')}</option>}</NativeSelect>}</div><p className="truncate text-2xs text-[var(--color-fg-muted)]">{token ? t('web.theme.studio.theme_token_path', { path: token.path }) : choice?.source ?? t('web.theme.studio.legacy_source_preserved_until')}</p></div>;
}

function linkFamily(fonts: ThemeFont[], family: WebFontFamily): ThemeFont[] {
  const id = `managed-${family.id}`;
  const linked: ThemeFont = { id, family: family.family, source: 'managed', fallbacks: family.fallback_stack.split(',').map((item) => item.trim()).filter(Boolean), weights: [...new Set(family.faces.map((face) => face.weight))], styles: [...new Set(family.faces.map((face) => face.style))], face_ids: family.faces.map((face) => face.id), display: 'swap' };
  return fonts.some((font) => font.id === id) ? fonts.map((font) => font.id === id ? linked : font) : [...fonts, linked];
}
function specimenStyle(style: ThemeTextStyle): React.CSSProperties { return { color: style.color, fontFamily: style.font, fontWeight: style.font_weight, fontSize: style.font_size, fontStyle: style.font_style, lineHeight: style.line_height, letterSpacing: style.letter_spacing, textAlign: style.text_align as React.CSSProperties['textAlign'], textTransform: style.text_transform as React.CSSProperties['textTransform'], textDecoration: style.text_decoration }; }
function styleDefault(field: keyof ThemeTextStyle): string | number { const defaults: Partial<Record<keyof ThemeTextStyle, string | number>> = { color: 'currentColor', font_weight: 400, font_size: '1rem', font_style: 'normal', line_height: '1.5', letter_spacing: '0em', text_align: 'left', text_transform: 'none', text_decoration: 'none' }; return defaults[field] ?? ''; }
