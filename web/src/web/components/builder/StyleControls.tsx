/**
 * Value controls for Theme Studio's global rules and text styles.
 *
 * These edit raw CSS declarations on a theme selector, which is a different
 * job from styling a node: node styling is Tailwind classes and lives in
 * `lib/tailwind/fields.ts` + `ClassControls.tsx`. Only the parts Theme Studio
 * still needs remain here — the node-oriented registry helpers were removed
 * with the style-JSON model they served.
 */
import { RotateCcw } from 'lucide-react';
import { useEffect, useState, type ReactNode } from 'react';

import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import type { Device } from '../../lib/document/types';
import type { ThemeTokenOption, ThemeTokenType } from '../../lib/theme';
import { NativeSelect } from '../layout/ImmersiveChrome';
import { ColorControl, INSPECTOR_INPUT_CLASS, LengthControl } from './ValueControls';
import { useTranslation } from '@/i18n/I18nProvider';
import { registryLabel } from '../../lib/i18n';

export type StyleGroup = 'layout' | 'flex' | 'grid' | 'position' | 'sizing' | 'spacing' | 'typography' | 'background' | 'border' | 'effects' | 'media';
export type StyleSemanticType = 'layout' | 'length' | 'color' | 'number' | 'opacity' | 'border' | 'radius' | 'shadow' | 'effect' | 'font' | 'text' | 'image';
export type StyleControlType = 'text' | 'length' | 'line-height' | 'color' | 'select' | 'number' | 'opacity' | 'border' | 'shadow';


export interface StyleFieldDefinition {
  key: string;
  cssProperty: string;
  label: string;
  description: string;
  group: StyleGroup;
  semanticType: StyleSemanticType;
  control: StyleControlType;
  tokenTypes: ThemeTokenType[];
  options?: ReadonlyArray<{ value: string; label: string }>;
  responsive: boolean;
  themeRule?: boolean;
}

const option = (value: string, label = value) => ({ value, label });

function field(definition: Omit<StyleFieldDefinition, 'cssProperty' | 'responsive'> & { cssProperty?: string; responsive?: boolean }): StyleFieldDefinition {
  return { ...definition, cssProperty: definition.cssProperty ?? definition.key.replaceAll('_', '-'), responsive: definition.responsive ?? true };
}

/**
 * CSS properties a theme rule or text style can set, with the control and
 * token types each one accepts. This is metadata about CSS, not about nodes —
 * node styling is Tailwind classes (`lib/tailwind/fields.ts`).
 */
export const STYLE_FIELD_REGISTRY: readonly StyleFieldDefinition[] = [
  field({ key: 'display', label: 'web.style.display', description: 'web.style.outer_child_layout_mode', group: 'layout', semanticType: 'layout', control: 'select', tokenTypes: ['layout'], options: ['block', 'inline', 'inline-block', 'flex', 'inline-flex', 'grid', 'inline-grid', 'none'].map((value) => option(value)) }),
  field({ key: 'overflow', label: 'web.style.overflow', description: 'web.style.how_content_outside_box', group: 'layout', semanticType: 'layout', control: 'select', tokenTypes: ['layout'], options: ['visible', 'hidden', 'clip', 'auto', 'scroll'].map((value) => option(value)) }),

  field({ key: 'flex_direction', label: 'web.style.direction', description: 'web.style.main_axis_direction_flex', group: 'flex', semanticType: 'layout', control: 'select', tokenTypes: ['layout'], options: ['row', 'row-reverse', 'column', 'column-reverse'].map((value) => option(value)) }),
  field({ key: 'justify_content', label: 'web.style.justify', description: 'web.style.distribution_along_flex_main', group: 'flex', semanticType: 'layout', control: 'select', tokenTypes: ['layout'], options: ['flex-start', 'center', 'flex-end', 'space-between', 'space-around', 'space-evenly'].map((value) => option(value)) }),
  field({ key: 'align_items', label: 'web.style.align_items', description: 'web.style.child_alignment_across_flex', group: 'flex', semanticType: 'layout', control: 'select', tokenTypes: ['layout'], options: ['stretch', 'flex-start', 'center', 'flex-end', 'baseline'].map((value) => option(value)) }),
  field({ key: 'align_content', label: 'web.style.align_content', description: 'web.style.wrapped_line_alignment_across', group: 'flex', semanticType: 'layout', control: 'select', tokenTypes: ['layout'], options: ['normal', 'stretch', 'flex-start', 'center', 'flex-end', 'space-between', 'space-around', 'space-evenly'].map((value) => option(value)) }),
  field({ key: 'flex_wrap', label: 'web.style.wrap', description: 'web.style.whether_flex_children_wrap_lines', group: 'flex', semanticType: 'layout', control: 'select', tokenTypes: ['layout'], options: ['nowrap', 'wrap', 'wrap-reverse'].map((value) => option(value)) }),
  field({ key: 'gap', label: 'web.style.gap', description: 'web.style.shared_gap_between_child', group: 'flex', semanticType: 'length', control: 'length', tokenTypes: ['spacing'] }),
  field({ key: 'row_gap', label: 'web.style.row_gap', description: 'web.style.vertical_gap_between_child', group: 'flex', semanticType: 'length', control: 'length', tokenTypes: ['spacing'] }),
  field({ key: 'column_gap', label: 'web.style.column_gap', description: 'web.style.horizontal_gap_between_child', group: 'flex', semanticType: 'length', control: 'length', tokenTypes: ['spacing'] }),

  field({ key: 'grid_template_columns', label: 'web.style.columns', description: 'web.style.grid_column_track_definition', group: 'grid', semanticType: 'layout', control: 'text', tokenTypes: ['layout', 'sizing'] }),
  field({ key: 'grid_template_rows', label: 'web.style.rows', description: 'web.style.grid_row_track_definition', group: 'grid', semanticType: 'layout', control: 'text', tokenTypes: ['layout', 'sizing'] }),

  field({ key: 'position', label: 'common.position', description: 'web.style.positioning_scheme_box', group: 'position', semanticType: 'layout', control: 'select', tokenTypes: ['layout'], options: ['static', 'relative', 'absolute', 'fixed', 'sticky'].map((value) => option(value)) }),
  field({ key: 'top', label: 'web.style.top', description: 'web.style.offset_positioned_top_edge', group: 'position', semanticType: 'length', control: 'length', tokenTypes: ['spacing', 'sizing'] }),
  field({ key: 'right', label: 'web.style.right', description: 'web.style.offset_positioned_right_edge', group: 'position', semanticType: 'length', control: 'length', tokenTypes: ['spacing', 'sizing'] }),
  field({ key: 'bottom', label: 'web.style.bottom', description: 'web.style.offset_positioned_bottom_edge', group: 'position', semanticType: 'length', control: 'length', tokenTypes: ['spacing', 'sizing'] }),
  field({ key: 'left', label: 'web.style.left', description: 'web.style.offset_positioned_left_edge', group: 'position', semanticType: 'length', control: 'length', tokenTypes: ['spacing', 'sizing'] }),
  field({ key: 'z_index', label: 'web.style.stack_order', description: 'web.style.stacking_order_within_current', group: 'position', semanticType: 'number', control: 'number', tokenTypes: ['layout', 'custom'] }),

  // i18n-uses: web.style.width web.style.min_width web.style.max_width web.style.height web.style.min_height web.style.max_height
  ...['width', 'min_width', 'max_width', 'height', 'min_height', 'max_height'].map((key) => field({ key, label: `web.style.${key}`, description: 'web.style.box_size_hint', group: 'sizing', semanticType: 'length', control: 'length', tokenTypes: ['sizing', 'spacing'] })),

  field({ key: 'padding', label: 'web.style.padding', description: 'web.style.padding_shorthand_all_inner', group: 'spacing', semanticType: 'length', control: 'text', tokenTypes: ['spacing'] }),
  field({ key: 'padding_top', label: 'web.style.padding_top', description: 'web.style.inner_spacing_top_edge', group: 'spacing', semanticType: 'length', control: 'length', tokenTypes: ['spacing'] }),
  field({ key: 'padding_right', label: 'web.style.padding_right', description: 'web.style.inner_spacing_right_edge', group: 'spacing', semanticType: 'length', control: 'length', tokenTypes: ['spacing'] }),
  field({ key: 'padding_bottom', label: 'web.style.padding_bottom', description: 'web.style.inner_spacing_bottom_edge', group: 'spacing', semanticType: 'length', control: 'length', tokenTypes: ['spacing'] }),
  field({ key: 'padding_left', label: 'web.style.padding_left', description: 'web.style.inner_spacing_left_edge', group: 'spacing', semanticType: 'length', control: 'length', tokenTypes: ['spacing'] }),
  field({ key: 'margin', label: 'web.style.margin', description: 'web.style.margin_shorthand_all_outer', group: 'spacing', semanticType: 'length', control: 'text', tokenTypes: ['spacing'] }),
  field({ key: 'margin_top', label: 'web.style.margin_top', description: 'web.style.outer_spacing_top_edge', group: 'spacing', semanticType: 'length', control: 'length', tokenTypes: ['spacing'] }),
  field({ key: 'margin_right', label: 'web.style.margin_right', description: 'web.style.outer_spacing_right_edge', group: 'spacing', semanticType: 'length', control: 'length', tokenTypes: ['spacing'] }),
  field({ key: 'margin_bottom', label: 'web.style.margin_bottom', description: 'web.style.outer_spacing_bottom_edge', group: 'spacing', semanticType: 'length', control: 'length', tokenTypes: ['spacing'] }),
  field({ key: 'margin_left', label: 'web.style.margin_left', description: 'web.style.outer_spacing_left_edge', group: 'spacing', semanticType: 'length', control: 'length', tokenTypes: ['spacing'] }),

  field({ key: 'color', label: 'common.color', description: 'web.style.foreground_text_color', group: 'typography', semanticType: 'color', control: 'color', tokenTypes: ['color'] }),
  field({ key: 'font_size', label: 'common.size', description: 'web.style.text_size', group: 'typography', semanticType: 'font', control: 'length', tokenTypes: ['font_size'] }),
  field({ key: 'font_weight', label: 'web.style.weight', description: 'web.style.text_stroke_weight', group: 'typography', semanticType: 'font', control: 'select', tokenTypes: ['font_weight'], options: ['100', '200', '300', '400', '500', '600', '700', '800', '900', 'normal', 'bold'].map((value) => option(value)) }),
  field({ key: 'font_family', label: 'web.style.family', description: 'web.style.font_family_stack', group: 'typography', semanticType: 'font', control: 'select', tokenTypes: ['font_family'], options: [option('system-ui, sans-serif', 'System UI'), option('Arial, Helvetica, sans-serif', 'Modern sans'), option('Georgia, Times New Roman, serif', 'Editorial serif'), option('ui-monospace, SFMono-Regular, Menlo, monospace', 'Monospace')] }),
  field({ key: 'font_style', label: 'web.style.title', description: 'web.style.normal_italic_oblique_text', group: 'typography', semanticType: 'font', control: 'select', tokenTypes: ['custom'], options: ['normal', 'italic', 'oblique'].map((value) => option(value)) }),
  field({ key: 'line_height', label: 'web.style.line_height', description: 'web.style.distance_between_text_baselines', group: 'typography', semanticType: 'font', control: 'line-height', tokenTypes: ['line_height'] }),
  field({ key: 'letter_spacing', label: 'web.style.tracking', description: 'web.style.space_added_between_characters', group: 'typography', semanticType: 'font', control: 'length', tokenTypes: ['letter_spacing'] }),
  field({ key: 'text_align', label: 'web.style.align', description: 'web.style.inline_content_alignment', group: 'typography', semanticType: 'text', control: 'select', tokenTypes: ['layout'], options: ['start', 'left', 'center', 'right', 'end', 'justify'].map((value) => option(value)) }),
  field({ key: 'text_transform', label: 'web.style.case', description: 'web.style.automatic_text_casing', group: 'typography', semanticType: 'text', control: 'select', tokenTypes: ['custom'], options: ['none', 'uppercase', 'lowercase', 'capitalize'].map((value) => option(value)) }),
  field({ key: 'text_decoration', label: 'web.style.decoration', description: 'web.style.text_decoration_line', group: 'typography', semanticType: 'text', control: 'select', tokenTypes: ['custom'], options: ['none', 'underline', 'overline', 'line-through'].map((value) => option(value)) }),
  field({ key: 'white_space', label: 'web.style.whitespace', description: 'web.style.whitespace_line_wrapping_behavior', group: 'typography', semanticType: 'text', control: 'select', tokenTypes: ['custom'], options: ['normal', 'nowrap', 'pre', 'pre-wrap', 'pre-line', 'break-spaces'].map((value) => option(value)) }),
  field({ key: 'list_style', label: 'web.style.list_style', description: 'web.style.marker_style_list_items', group: 'typography', semanticType: 'text', control: 'select', tokenTypes: ['custom'], options: ['none', 'disc', 'circle', 'square', 'decimal'].map((value) => option(value)) }),

  field({ key: 'background', label: 'web.style.background', description: 'web.style.combined_background_fill', group: 'background', semanticType: 'color', control: 'color', tokenTypes: ['color'] }),
  field({ key: 'background_color', label: 'common.color', description: 'web.style.background_fill_color', group: 'background', semanticType: 'color', control: 'color', tokenTypes: ['color'] }),
  field({ key: 'background_image', label: 'web.style.image_url', description: 'web.style.background_image_url_renderer', group: 'background', semanticType: 'image', control: 'text', tokenTypes: ['custom'], themeRule: false }),
  field({ key: 'background_size', label: 'common.size', description: 'web.style.background_image_sizing', group: 'background', semanticType: 'image', control: 'text', tokenTypes: ['sizing', 'layout'] }),
  field({ key: 'background_position', label: 'common.position', description: 'web.style.background_image_alignment', group: 'background', semanticType: 'image', control: 'text', tokenTypes: ['layout'] }),
  field({ key: 'background_repeat', label: 'web.style.repeat', description: 'web.style.background_image_repetition', group: 'background', semanticType: 'image', control: 'select', tokenTypes: ['layout'], options: ['repeat', 'repeat-x', 'repeat-y', 'no-repeat', 'space', 'round'].map((value) => option(value)) }),

  field({ key: 'border', label: 'web.style.border', description: 'web.style.combined_border_width_style', group: 'border', semanticType: 'border', control: 'border', tokenTypes: ['border'] }),
  field({ key: 'border_width', label: 'common.width', description: 'web.style.border_width_all_edges', group: 'border', semanticType: 'border', control: 'length', tokenTypes: ['border'] }),
  field({ key: 'border_style', label: 'web.style.title', description: 'web.style.border_line_style', group: 'border', semanticType: 'border', control: 'select', tokenTypes: ['border'], options: ['none', 'solid', 'dashed', 'dotted', 'double', 'groove', 'ridge', 'inset', 'outset'].map((value) => option(value)) }),
  field({ key: 'border_color', label: 'common.color', description: 'web.style.border_color_all_edges', group: 'border', semanticType: 'color', control: 'color', tokenTypes: ['color'] }),
  field({ key: 'border_radius', label: 'web.style.radius', description: 'web.style.corner_radius_all_corners', group: 'border', semanticType: 'radius', control: 'length', tokenTypes: ['radius'] }),

  field({ key: 'box_shadow', label: 'web.style.shadow', description: 'web.style.box_shadow_offset_blur', group: 'effects', semanticType: 'shadow', control: 'shadow', tokenTypes: ['shadow'] }),
  field({ key: 'opacity', label: 'web.style.opacity', description: 'web.style.overall_transparency_0_1', group: 'effects', semanticType: 'opacity', control: 'opacity', tokenTypes: ['effect'] }),
  field({ key: 'filter', label: 'common.filter', description: 'web.style.css_visual_filter_functions', group: 'effects', semanticType: 'effect', control: 'text', tokenTypes: ['effect'] }),
  field({ key: 'transform', label: 'web.style.transform', description: 'web.style.css_transform_functions', group: 'effects', semanticType: 'effect', control: 'text', tokenTypes: ['effect'] }),
  field({ key: 'transition', label: 'web.style.transition', description: 'web.style.property_transition_timing', group: 'effects', semanticType: 'effect', control: 'text', tokenTypes: ['effect'] }),

  field({ key: 'object_fit', label: 'web.style.fit', description: 'web.style.how_image_video_content', group: 'media', semanticType: 'image', control: 'select', tokenTypes: ['layout'], options: ['fill', 'contain', 'cover', 'none', 'scale-down'].map((value) => option(value)), themeRule: false }),
];

export const STYLE_GROUP_LABELS: Record<StyleGroup, string> = {
  layout: 'web.style.group.layout', flex: 'web.style.group.flex', grid: 'web.style.group.grid', position: 'web.style.group.position', sizing: 'web.style.group.sizing', spacing: 'web.style.group.spacing', typography: 'web.style.group.typography', background: 'web.style.group.background', border: 'web.style.group.border', effects: 'web.style.group.effects', media: 'web.style.group.media',
};

export const STYLE_GROUP_ORDER: readonly StyleGroup[] = ['layout', 'flex', 'grid', 'position', 'sizing', 'media', 'spacing', 'typography', 'background', 'border', 'effects'];

const FIELD_BY_KEY: Readonly<Record<string, StyleFieldDefinition>> = Object.fromEntries(
  STYLE_FIELD_REGISTRY.map((definition) => [definition.key, definition]),
);

export function styleFieldForProperty(property: string): StyleFieldDefinition | undefined {
  return FIELD_BY_KEY[property] ?? FIELD_BY_KEY[property.replaceAll('-', '_')];
}

/** Token picker for a theme declaration's value. */
function TokenReferencePicker({ value, tokens, onChange }: { value?: string | number; tokens: ThemeTokenOption[]; onChange: (value: string) => void }) {
  const { t } = useTranslation();
  return <NativeSelect aria-label={t('web.style.token')} value={String(value ?? tokens[0]?.cssValue ?? '')} onChange={(event) => onChange(event.target.value)}>{tokens.map((token) => <option key={token.path} value={token.cssValue}>{token.path} · {token.value}</option>)}</NativeSelect>;
}



export function tokensForStyleField(definition: StyleFieldDefinition, tokens: ThemeTokenOption[]): ThemeTokenOption[] {
  return tokens.filter((token) => token.type === 'custom' || definition.tokenTypes.includes(token.type));
}

export interface StyleControlProps {
  value: string | number | undefined;
  inherited: string | number | undefined;
  device: Device;
  source: string;
  tokens: ThemeTokenOption[];
  options?: StyleFieldDefinition['options'];
  onChange: (value: string) => void;
  onReset: () => void;
}

export function StyleValueControl({ definition, ...props }: StyleControlProps & { definition: StyleFieldDefinition }) {
  switch (definition.control) {
    case 'length': return <LengthField {...props} />;
    case 'line-height': return <LineHeightField {...props} />;
    case 'color': return <ColorField {...props} />;
    case 'select': return <SelectField {...props} options={definition.options} />;
    case 'number': return <NumberField {...props} />;
    case 'opacity': return <OpacityField {...props} />;
    case 'border': return <BorderField {...props} />;
    case 'shadow': return <ShadowField {...props} />;
    default: return <TokenOrValueField {...props}>{(literal, commit) => <LiteralInput value={literal} onChange={commit} />}</TokenOrValueField>;
  }
}


export function TokenOrValueField({ value, inherited, device, source, tokens, onChange, onReset, children }: StyleControlProps & { children: (literal: string, onLiteralChange: (value: string) => void) => ReactNode }) {
  const { t } = useTranslation();
  const selectedToken = tokens.find((token) => token.cssValue === String(value ?? ''));
  const inferredMode: ValueMode = selectedToken ? 'token' : value === undefined || value === '' ? 'default' : 'literal';
  const [mode, setMode] = useState<ValueMode>(inferredMode);
  useEffect(() => setMode(inferredMode), [inferredMode]);

  const changeMode = (next: ValueMode) => {
    setMode(next);
    if (next === 'default') onReset();
    if (next === 'token' && tokens[0]) onChange(tokens[0].cssValue);
    if (next === 'literal' && selectedToken) onChange(String(selectedToken.value));
  };

  return <ResponsiveValue source={source} value={value} inherited={inherited} device={device} onReset={onReset}>
    <div className="flex items-center gap-1">
      <NativeSelect aria-label={t('web.style.value_source')} className="w-20 shrink-0" value={mode} onChange={(event) => changeMode(event.target.value as ValueMode)}>
        <option value="default">{device === 'desktop' ? t('common.default') : t('web.style.inherit')}</option>
        <option value="token" disabled={!tokens.length}>{t('web.style.token')}</option>
        <option value="literal">{t('web.style.custom_plain')}</option>
      </NativeSelect>
      <div className="min-w-0 flex-1">{mode === 'token'
        ? <TokenReferencePicker value={value} tokens={tokens} onChange={onChange} />
        : mode === 'literal'
          ? children(String(value ?? ''), onChange)
          : <div className="flex h-7 items-center truncate rounded-[var(--radius-md)] border border-dashed border-[var(--color-border)] px-1.5 text-2xs text-[var(--color-fg-muted)]">{inherited !== undefined ? String(inherited) : t('web.style.browser_theme_default')}</div>}
      </div>
    </div>
  </ResponsiveValue>;
}

export function ResponsiveValue({ source, value, inherited, device, onReset, children }: { source: string; value: string | number | undefined; inherited: string | number | undefined; device: Device; onReset: () => void; children: ReactNode }) {
  const { t } = useTranslation();
  const canReset = value !== undefined && value !== '';
  return <div className="space-y-0.5">
    <div className="flex items-start gap-1"><div className="min-w-0 flex-1">{children}</div>{canReset && <Button variant="ghost" size="icon-xs" className="!border-transparent shrink-0 text-[var(--color-fg-muted)]" title={device === 'desktop' ? t('web.style.reset_default_global_rule') : t('web.style.reset_inherited_value')} aria-label={t('common.reset')} onClick={onReset}><RotateCcw className="h-3 w-3" /></Button>}</div>
    <p className="truncate text-2xs text-[var(--color-fg-muted)]" title={inherited === undefined ? source : `${source}; inherited value: ${String(inherited)}`}>{source}{value === undefined && inherited !== undefined ? ` · ${String(inherited)}` : ''}</p>
  </div>;
}

export function LengthField(props: StyleControlProps) {
  return <TokenOrValueField {...props}>{(literal, commit) => <LengthLiteral value={literal} onChange={commit} />}</TokenOrValueField>;
}

/** Line height: a ratio by default, or a length, or `normal`. */
const LINE_HEIGHT_UNITS = ['', 'px', '%', 'rem', 'em', 'normal'] as const;

export function LineHeightField(props: StyleControlProps) {
  const { t } = useTranslation();
  return <TokenOrValueField {...props}>{(literal, commit) => (
    <LengthControl value={literal} onChange={commit} units={LINE_HEIGHT_UNITS} defaultUnit="" keywords={['normal']} min={0} label={t('web.style.line_height')} />
  )}</TokenOrValueField>;
}

export function ColorField(props: StyleControlProps) {
  return <TokenOrValueField {...props}>{(literal, commit) => <ColorControl value={literal} onChange={commit} validate={isValidStyleValue} />}</TokenOrValueField>;
}

export function SelectField(props: StyleControlProps) {
  const { t } = useTranslation();
  return <TokenOrValueField {...props}>{(literal, commit) => <NativeSelect aria-label={t('common.value')} value={literal} onChange={(event) => commit(event.target.value)}><option value="">{t('web.style.choose')}</option>{props.options?.map((item) => <option key={item.value} value={item.value}>{registryLabel(t, item.label)}</option>)}</NativeSelect>}</TokenOrValueField>;
}

export function NumberField(props: StyleControlProps) {
  return <TokenOrValueField {...props}>{(literal, commit) => <Input className={INSPECTOR_INPUT_CLASS} type="number" value={literal} onChange={(event) => commit(event.target.value)} />}</TokenOrValueField>;
}

export function OpacityField(props: StyleControlProps) {
  const { t } = useTranslation();
  return <TokenOrValueField {...props}>{(literal, commit) => {
    const value = literal === '' ? 1 : Math.min(1, Math.max(0, Number(literal)));
    return <div className="flex items-center gap-1"><input className="min-w-0 flex-1 accent-[var(--color-accent)]" type="range" min="0" max="1" step="0.01" value={Number.isFinite(value) ? value : 1} onChange={(event) => commit(event.target.value)} aria-label={t('web.style.opacity')} /><Input className={`${INSPECTOR_INPUT_CLASS} w-16`} type="number" min="0" max="1" step="0.01" value={literal} onChange={(event) => commit(event.target.value)} /></div>;
  }}</TokenOrValueField>;
}

export function BorderField(props: StyleControlProps) {
  const { t } = useTranslation();
  return <TokenOrValueField {...props}>{(literal, commit) => {
    const parsed = parseBorder(literal);
    if (!parsed && literal) return <LiteralInput value={literal} onChange={commit} />;
    const border = parsed ?? { width: '1px', style: 'solid', color: '#000000' };
    const update = (next: Partial<typeof border>) => commit(`${next.width ?? border.width} ${next.style ?? border.style} ${next.color ?? border.color}`);
    return <div className="space-y-1"><div className="grid grid-cols-2 gap-1"><LengthLiteral value={border.width} onChange={(width) => { if (width) update({ width }); }} /><NativeSelect aria-label={t('web.style.border_style')} value={border.style} onChange={(event) => update({ style: event.target.value })}>{['none', 'solid', 'dashed', 'dotted', 'double'].map((style) => <option key={style}>{style}</option>)}</NativeSelect></div><ColorControl value={border.color} onChange={(color) => { if (color) update({ color }); }} validate={isValidStyleValue} label={t('web.style.border_colour')} /></div>;
  }}</TokenOrValueField>;
}

export function ShadowField(props: StyleControlProps) {
  const { t } = useTranslation();
  return <TokenOrValueField {...props}>{(literal, commit) => {
    const parsed = parseShadow(literal);
    if (!parsed && literal) return <LiteralInput value={literal} onChange={commit} />;
    const shadow = parsed ?? { inset: false, x: '0px', y: '4px', blur: '12px', spread: '0px', color: 'rgba(0,0,0,0.15)' };
    const update = (next: Partial<typeof shadow>) => {
      const merged = { ...shadow, ...next };
      commit(`${merged.inset ? 'inset ' : ''}${merged.x} ${merged.y} ${merged.blur} ${merged.spread} ${merged.color}`);
    };
    return <div className="space-y-1"><div className="grid grid-cols-4 gap-1">{(['x', 'y', 'blur', 'spread'] as const).map((key) => <Input key={key} className={`${INSPECTOR_INPUT_CLASS} px-1`} title={key} aria-label={key} value={shadow[key]} onChange={(event) => { if (event.target.value) update({ [key]: event.target.value }); }} />)}</div><div className="flex items-center gap-2"><label className="flex items-center gap-1.5 text-2xs text-[var(--color-fg-muted)]"><Checkbox checked={shadow.inset} onCheckedChange={(checked) => update({ inset: checked === true })} />{t('web.style.inset')}</label><div className="min-w-0 flex-1"><ColorControl value={shadow.color} onChange={(color) => { if (color) update({ color }); }} validate={isValidStyleValue} label={t('web.style.shadow_colour')} /></div></div></div>;
  }}</TokenOrValueField>;
}

function LiteralInput({ value, onChange }: { value: string; onChange: (value: string) => void }) {
  const [draft, setDraft] = useState(value);
  useEffect(() => setDraft(value), [value]);
  const valid = isValidStyleValue(draft);
  return <Input className={INSPECTOR_INPUT_CLASS} value={draft} aria-invalid={!valid} onChange={(event) => { const next = event.target.value; setDraft(next); if (isValidStyleValue(next)) onChange(next); }} />;
}

function LengthLiteral({ value, onChange }: { value: string; onChange: (value: string) => void }) {
  return <LengthControl value={value} onChange={onChange} />;
}

function parseBorder(value: string) {
  const match = value.trim().match(/^(\S+)\s+(none|hidden|dotted|dashed|solid|double|groove|ridge|inset|outset)\s+(.+)$/i);
  return match ? { width: match[1], style: match[2], color: match[3] } : null;
}

function parseShadow(value: string) {
  const trimmed = value.trim();
  const inset = trimmed.startsWith('inset ');
  const body = inset ? trimmed.slice(6).trim() : trimmed;
  const color = body.match(/((?:rgba?|hsla?)\(.+\)|var\(.+\)|#[0-9a-f]+|[a-z]+)$/i);
  if (!color) return null;
  const lengths = body.slice(0, color.index).trim().split(/\s+/).filter(Boolean);
  if (lengths.length < 2 || lengths.length > 4) return null;
  return { inset, x: lengths[0], y: lengths[1], blur: lengths[2] ?? '0px', spread: lengths[3] ?? '0px', color: color[1] };
}

function isValidStyleValue(value: string): boolean {
  return value.length <= 300 && !/[;{}<>\\"']|javascript:|expression\s*\(|@import|url\s*\(|var\s*\(/i.test(value);
}

type ValueMode = 'default' | 'token' | 'literal';
