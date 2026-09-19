import { withFrameFonts } from '@/lib/host';

export const THEME_SCHEMA_VERSION = 1;

export const THEME_TOKEN_CATEGORIES = ['colors', 'typography', 'spacing', 'sizing', 'layout', 'borders', 'radii', 'effects', 'breakpoints', 'custom'] as const;
export type ThemeTokenCategory = (typeof THEME_TOKEN_CATEGORIES)[number];
export type ThemeTokenType = 'color' | 'font_family' | 'font_weight' | 'font_size' | 'line_height' | 'letter_spacing' | 'spacing' | 'sizing' | 'layout' | 'border' | 'radius' | 'shadow' | 'effect' | 'breakpoint' | 'custom';
export type ThemeTokenValue = string | number;
export type ThemeCssValue = string | number | { token: string };
export type ThemeFontDisplay = 'auto' | 'block' | 'swap' | 'fallback' | 'optional';
export type ThemeFontStyle = 'normal' | 'italic' | 'oblique';

/** Exact wire contract validated by WebThemeDefinition. */
export interface ThemeDefinition {
  schema_version: 1;
  tokens: Record<string, { type: ThemeTokenType; value: ThemeCssValue }>;
  font_sources: ThemeFontSource[];
  text_styles: Record<string, Record<string, ThemeCssValue>>;
  global_rules: Array<{ selector: ThemeRuleSelector; declarations: Record<string, ThemeCssValue>; breakpoint?: string }>;
  breakpoints: Record<string, number>;
  /** Light/dark appearance: base tokens are light, `dark.tokens` re-point them inside `.dark`. */
  modes?: ThemeModes;
}

export type ThemeModeName = 'light' | 'dark' | 'system';
export interface ThemeModes {
  default: ThemeModeName;
  dark: { tokens: Record<string, { type: ThemeTokenType; value: ThemeCssValue }> };
}

export type ThemeFontSource =
  | { family: string; source: 'system'; weight: string; style: ThemeFontStyle; display: ThemeFontDisplay }
  | { family: string; source: 'url'; url: string; format: 'woff2' | 'woff' | 'opentype' | 'truetype'; weight: string; style: ThemeFontStyle; display: ThemeFontDisplay; unicode_range?: string }
  | { source: 'managed'; face_id: string; display: ThemeFontDisplay };

export type ThemeTokens = Record<ThemeTokenCategory, Record<string, ThemeCssValue>>;
export interface ThemeFont {
  id: string;
  family: string;
  source: 'system' | 'url' | 'managed';
  url?: string;
  format?: 'woff2' | 'woff' | 'opentype' | 'truetype';
  display?: ThemeFontDisplay;
  fallbacks: string[];
  weights: Array<string | number>;
  styles: ThemeFontStyle[];
  face_ids?: string[];
  unavailable_face_ids?: string[];
}
export interface ThemeTextStyle {
  id: string;
  name: string;
  color: string;
  font: string;
  font_weight: string | number;
  font_size: string;
  font_style: string;
  line_height: string;
  letter_spacing: string;
  text_align: string;
  text_transform: string;
  text_decoration: string;
  source?: Record<string, ThemeCssValue>;
  edited?: string[];
}
export type ThemeRuleTarget = { type: 'all_components' } | { type: 'component'; component: string } | { type: 'semantic_tag'; tag: string };
export interface ThemeRuleSelector { target: ThemeRuleTarget; relation: 'self' | 'direct' | 'descendant'; semantic_tag?: string; position?: 'none' | 'first' | 'last' | 'nth'; nth?: string; part?: string; role?: string; attribute?: { name: string; value?: string }; state?: 'none' | 'hover' | 'focus' | 'focus-visible' | 'active' | 'disabled' | 'checked'; breakpoint?: string; }
export type ThemeStyleValue = { type: 'literal'; value: string } | { type: 'token'; token: string };
export interface ThemeRule { id: string; selector: ThemeRuleSelector; declarations: Record<string, ThemeStyleValue>; }
export interface ThemeStudioModel { schema_version: 1; tokens: ThemeTokens; token_types: Record<string, ThemeTokenType>; persisted_tokens: string[]; fonts: ThemeFont[]; text_styles: ThemeTextStyle[]; rules: ThemeRule[]; breakpoints: Record<string, number>; modes?: ThemeModes; }
export interface ThemeTokenOption { path: string; value: ThemeTokenValue; cssValue: string; category: ThemeTokenCategory; type: ThemeTokenType; provenance: 'theme' | 'website override'; }
export interface ThemeStorageShape { definition?: ThemeDefinition; }

export interface ThemeFontFaceLookup {
  id: string;
  family_id: string;
  family: string;
  weight: number;
  style: string;
  format: string;
  public_url: string;
  unicode_range?: string | null;
}
export interface ThemeFontFamilyLookup {
  id: string;
  family: string;
  fallback_stack: string;
  faces: ThemeFontFaceLookup[];
}

export const TOKEN_TYPES_BY_CATEGORY: Record<ThemeTokenCategory, readonly ThemeTokenType[]> = {
  colors: ['color'],
  typography: ['font_family', 'font_weight', 'font_size', 'line_height', 'letter_spacing'],
  spacing: ['spacing'],
  sizing: ['sizing'],
  layout: ['layout'],
  borders: ['border'],
  radii: ['radius'],
  effects: ['shadow', 'effect'],
  breakpoints: ['breakpoint'],
  custom: ['custom', 'color', 'spacing', 'sizing', 'font_size', 'font_weight', 'line_height', 'letter_spacing', 'layout', 'border', 'radius', 'shadow', 'effect'],
};

const TYPE_CATEGORY: Record<ThemeTokenType, ThemeTokenCategory> = {
  color: 'colors', font_family: 'typography', font_weight: 'typography', font_size: 'typography', line_height: 'typography', letter_spacing: 'typography',
  spacing: 'spacing', sizing: 'sizing', layout: 'layout', border: 'borders', radius: 'radii', shadow: 'effects', effect: 'effects', breakpoint: 'breakpoints', custom: 'custom',
};

export function emptyThemeDefinition(): ThemeStudioModel {
  // Token names are chosen so they land on Tailwind's own `@theme` namespaces
  // (see WebThemeDefinition::toTailwindTheme): `color.primary` becomes
  // `--color-primary` and therefore `bg-primary`; `radius.lg` becomes
  // `--radius-lg` and therefore `rounded-lg`. The semantic colours come first
  // because they are the ones an author actually re-points.
  const tokens: ThemeTokens = {
    colors: {
      'color.primary': '#2563eb', 'color.primary-foreground': '#ffffff',
      'color.secondary': '#475569', 'color.secondary-foreground': '#ffffff',
      'color.accent': '#7c3aed', 'color.accent-foreground': '#ffffff',
      'color.background': '#ffffff', 'color.foreground': '#0f172a',
      'color.surface': '#ffffff', 'color.muted': '#f1f5f9', 'color.muted-foreground': '#64748b',
      'color.border': '#e2e8f0', 'color.ring': '#3b82f6',
      'color.success': '#16a34a', 'color.warning': '#f59e0b', 'color.danger': '#dc2626',
    },
    typography: {
      'font.sans': 'Inter, system-ui, sans-serif', 'font.serif': 'Georgia, serif', 'font.mono': 'ui-monospace, monospace',
      'font.weight.normal': 400, 'font.weight.medium': 500, 'font.weight.semibold': 600, 'font.weight.bold': 700,
      'text.sm': '0.875rem', 'text.base': '1rem', 'text.lg': '1.125rem', 'text.xl': '1.25rem', 'text.4xl': '2.25rem',
      'leading.tight': '1.25', 'leading.normal': '1.5', 'leading.relaxed': '1.625',
      'tracking.tight': '-0.025em', 'tracking.normal': '0em', 'tracking.wide': '0.025em',
    },
    spacing: { 'spacing.unit': '0.25rem' },
    sizing: { 'container.content': '72rem', 'container.reading': '42rem' },
    layout: { 'layout.flow': 'block' },
    borders: { 'border.subtle': '1px solid #e2e8f0' },
    radii: { 'radius.sm': '0.25rem', 'radius.md': '0.375rem', 'radius.lg': '0.5rem', 'radius.xl': '0.75rem' },
    effects: {
      'shadow.sm': '0 1px 3px rgba(15, 23, 42, 0.1)', 'shadow.md': '0 4px 6px rgba(15, 23, 42, 0.1)', 'shadow.lg': '0 10px 15px rgba(15, 23, 42, 0.1)',
      'ease.out': 'cubic-bezier(0, 0, 0.2, 1)', 'ease.in-out': 'cubic-bezier(0.4, 0, 0.2, 1)',
    },
    breakpoints: { 'breakpoint.mobile': '640px', 'breakpoint.tablet': '1024px' }, custom: {},
  };
  return {
    schema_version: 1,
    tokens,
    token_types: tokenTypesFor(tokens),
    persisted_tokens: [],
    fonts: [{ id: 'body', family: 'Inter', source: 'system', fallbacks: ['system-ui', 'sans-serif'], weights: [400, 500, 600, 700], styles: ['normal'] }],
    text_styles: [
      { id: 'body', name: 'Body', color: 'var(--nc-color-foreground)', font: 'var(--nc-font-sans)', font_weight: 400, font_size: 'var(--nc-text-base)', font_style: 'normal', line_height: 'var(--nc-leading-normal)', letter_spacing: 'var(--nc-tracking-normal)', text_align: 'left', text_transform: 'none', text_decoration: 'none' },
      { id: 'heading', name: 'Heading', color: 'var(--nc-color-foreground)', font: 'var(--nc-font-sans)', font_weight: 700, font_size: 'var(--nc-text-4xl)', font_style: 'normal', line_height: '1.1', letter_spacing: '-0.025em', text_align: 'left', text_transform: 'none', text_decoration: 'none' },
    ],
    rules: [{ id: crypto.randomUUID(), selector: { target: { type: 'semantic_tag', tag: 'body' }, relation: 'self' }, declarations: { 'background-color': { type: 'token', token: 'color.background' }, color: { type: 'token', token: 'color.foreground' }, 'font-family': { type: 'token', token: 'font.sans' } } }],
    breakpoints: { mobile: 640, tablet: 1024 },
  };
}

export function themeDefinitionFromStorage(theme: ThemeStorageShape, library: ThemeFontFamilyLookup[] = []): ThemeStudioModel {
  const definition = theme.definition;
  if (!definition) return emptyThemeDefinition();
  const tokens = emptyTokenCategories();
  const tokenTypes: Record<string, ThemeTokenType> = {};
  for (const [name, token] of Object.entries(definition.tokens ?? {})) {
    const category = TYPE_CATEGORY[token.type] ?? 'custom';
    tokens[category][name] = token.value;
    tokenTypes[name] = token.type;
  }
  const faceLookup = new Map(library.flatMap((family) => family.faces.map((face) => [face.id, { family, face }] as const)));
  const fonts: ThemeFont[] = [];
  const managedGroups = new Map<string, ThemeFont>();
  for (const [index, source] of (definition.font_sources ?? []).entries()) {
    if (source.source !== 'managed') {
      fonts.push({
        id: `${safeName(source.family) || 'font'}-${index + 1}`, family: source.family, source: source.source,
        url: source.source === 'url' ? source.url : undefined, format: source.source === 'url' ? source.format : undefined,
        display: source.display, fallbacks: [], weights: [source.weight], styles: [source.style],
      });
      continue;
    }
    const resolved = faceLookup.get(source.face_id);
    const groupKey = `${resolved?.family.id ?? 'unavailable'}|${source.display}`;
    const group: ThemeFont = managedGroups.get(groupKey) ?? {
      id: resolved ? `managed-${resolved.family.id}` : `managed-unavailable-${managedGroups.size + 1}`,
      family: resolved?.family.family ?? 'Unavailable managed font', source: 'managed' as const,
      display: source.display, fallbacks: resolved ? resolved.family.fallback_stack.split(',').map((item) => item.trim()).filter(Boolean) : [],
      weights: [], styles: [], face_ids: [], unavailable_face_ids: [],
    };
    group.face_ids!.push(source.face_id);
    if (resolved) {
      if (!group.weights.includes(resolved.face.weight)) group.weights.push(resolved.face.weight);
      if (!group.styles.includes(resolved.face.style as ThemeFontStyle)) group.styles.push(resolved.face.style as ThemeFontStyle);
    } else group.unavailable_face_ids!.push(source.face_id);
    managedGroups.set(groupKey, group);
  }
  fonts.push(...managedGroups.values());
  const textStyles = Object.entries(definition.text_styles ?? {}).map(([id, declarations]) => ({
    id, name: labelFromName(id), color: displayValue(declarations.color ?? 'currentColor'), font: displayValue(declarations['font-family'] ?? ''), font_weight: displayValue(declarations['font-weight'] ?? 400),
    font_size: displayValue(declarations['font-size'] ?? '1rem'), font_style: displayValue(declarations['font-style'] ?? 'normal'),
    line_height: displayValue(declarations['line-height'] ?? '1.5'), letter_spacing: displayValue(declarations['letter-spacing'] ?? '0em'), text_align: displayValue(declarations['text-align'] ?? 'left'),
    text_transform: displayValue(declarations['text-transform'] ?? 'none'), text_decoration: displayValue(declarations['text-decoration'] ?? 'none'),
    source: { ...declarations }, edited: [],
  }));
  return {
    schema_version: 1, tokens, token_types: tokenTypes, persisted_tokens: Object.keys(definition.tokens ?? {}), fonts, text_styles: textStyles,
    rules: (definition.global_rules ?? []).map((rule) => ({ id: crypto.randomUUID(), selector: { ...rule.selector, breakpoint: rule.breakpoint }, declarations: Object.fromEntries(Object.entries(rule.declarations).map(([property, value]) => [property, canonicalDeclarationToStudio(value)])) })),
    breakpoints: { ...definition.breakpoints },
    // Theme modes round-trip untouched: the Studio edits the light appearance,
    // the dark overrides stay exactly as stored.
    ...(definition.modes ? { modes: definition.modes } : {}),
  };
}

export function themeDefinitionPayload(model: ThemeStudioModel) { return { definition: themeDefinitionFromStudio(model) }; }

/**
 * A model that cannot be saved. Carries a translation key rather than a
 * sentence, so the Studio can say it in the interface language.
 */
export class ThemeModelError extends Error {
  readonly key: string;
  readonly params: Record<string, string | number>;

  constructor(key: string, params: Record<string, string | number> = {}) {
    super(key);
    this.name = 'ThemeModelError';
    this.key = key;
    this.params = params;
  }
}

export function assertThemeStudioModel(model: ThemeStudioModel): void {
  if (new Set(model.text_styles.map((style) => style.id)).size !== model.text_styles.length) throw new ThemeModelError('web.theme.error.text_style_ids_unique');
  if (!model.breakpoints.mobile || !model.breakpoints.tablet || model.breakpoints.mobile >= model.breakpoints.tablet) throw new ThemeModelError('web.theme.error.breakpoints_order');
  const canonical = canonicalTokens(model.tokens, model.token_types);
  for (const name of Object.keys(canonical)) {
    const value = canonical[name].value;
    if (isRecord(value) && typeof value.token === 'string' && canonical[value.token] && canonical[value.token].type !== canonical[name].type && canonical[value.token].type !== 'custom') throw new ThemeModelError('web.theme.error.token_type_mismatch', { name, token: value.token });
    resolveCanonicalValue(value, canonical, [name]);
  }
}

export function themeDefinitionFromStudio(model: ThemeStudioModel): ThemeDefinition {
  const tokens = canonicalTokens(model.tokens, model.token_types);
  const font_sources: ThemeFontSource[] = model.fonts.flatMap((font): ThemeFontSource[] => {
    if (font.source === 'managed') return (font.face_ids ?? []).map((face_id) => ({ source: 'managed', face_id, display: font.display ?? 'swap' }));
    return font.weights.flatMap((weight) => font.styles.map((style): ThemeFontSource => font.source === 'url'
      ? { family: font.family, source: 'url', url: font.url ?? '', format: font.format ?? fontFormat(font.url), weight: String(weight), style, display: font.display ?? 'swap' }
      : { family: font.family, source: 'system', weight: String(weight), style, display: font.display ?? 'swap' }));
  });
  const text_styles = Object.fromEntries(model.text_styles.map((style) => [style.id, textStyleDeclarations(style, tokens)]));
  const global_rules = model.rules.filter((rule) => Object.keys(rule.declarations).length > 0).map((rule) => {
    const { breakpoint, ...selector } = rule.selector;
    return { selector, declarations: Object.fromEntries(Object.entries(rule.declarations).map(([property, declaration]) => [property, declaration.type === 'token' ? { token: declaration.token } : declaration.value])), ...(breakpoint ? { breakpoint } : {}) };
  });
  return { schema_version: 1, tokens, font_sources, text_styles, global_rules, breakpoints: model.breakpoints, ...(model.modes ? { modes: model.modes } : {}) };
}

export function flattenThemeTokens(tokens: ThemeTokens, overrides?: Record<string, unknown>, tokenTypes?: Record<string, ThemeTokenType>): ThemeTokenOption[] {
  const overrideTokens = isRecord(overrides?.tokens) ? overrides.tokens : isRecord(overrides) ? overrides : {};
  const canonical = canonicalTokens(tokens, tokenTypes);
  const effective = { ...canonical };
  for (const [name, token] of Object.entries(overrideTokens)) if (isRecord(token) && typeof token.type === 'string' && 'value' in token) effective[name] = token as ThemeDefinition['tokens'][string];
  return THEME_TOKEN_CATEGORIES.flatMap((category) => Object.entries(tokens[category]).map(([path, original]) => {
    const rawOverride = overrideTokens[path];
    const hasOverride = isRecord(rawOverride) && 'value' in rawOverride;
    const value = hasOverride ? resolveCanonicalValue(rawOverride.value as ThemeCssValue, effective) : resolveCanonicalValue(original, canonical);
    return { path, value, cssValue: tokenReference(path), category, type: effective[path].type, provenance: hasOverride ? 'website override' as const : 'theme' as const };
  }));
}

export function tokenReference(path: string): string { return `var(--nc-${path.toLowerCase().replace(/[._]/g, '-').replace(/[^a-z0-9-]/g, '')})`; }
/** Legacy/default inference only. New Studio tokens always provide an explicit type. */
export function themeTokenType(category: ThemeTokenCategory, name: string): ThemeTokenType { return inferTokenType(category, name); }

export function themeRuntimeTokens(definition: ThemeDefinition): Record<string, unknown> {
  const root: Record<string, unknown> = {};
  for (const [name, token] of Object.entries(definition.tokens)) {
    const segments = name.split('.'); let bucket = root;
    segments.forEach((segment, index) => { if (index === segments.length - 1) bucket[segment] = resolveCanonicalValue(token.value, definition.tokens); else { if (!isRecord(bucket[segment])) bucket[segment] = {}; bucket = bucket[segment] as Record<string, unknown>; } });
  }
  return root;
}

export function compileThemeCss(model: ThemeStudioModel, library: ThemeFontFamilyLookup[] = []): string {
  const definition = themeDefinitionFromStudio(model);
  const value = (item: ThemeCssValue) => isRecord(item) && typeof item.token === 'string' ? tokenReference(item.token) : String(item);
  const variables = Object.keys(definition.tokens).length ? `:root{${Object.entries(definition.tokens).map(([name, token]) => `${tokenReference(name).slice(4, -1)}:${value(token.value)}`).join(';')}}` : '';
  const faces = new Map(library.flatMap((family) => family.faces.map((face) => [face.id, face] as const)));
  const resolvedFonts: Array<{ family: string; url: string; format: 'woff2' | 'woff' | 'opentype' | 'truetype'; weight: string; style: string; display: ThemeFontDisplay; unicode_range?: string }> = [];
  for (const font of definition.font_sources) {
    if (font.source === 'system') continue;
    if (font.source === 'managed') {
      const face = faces.get(font.face_id);
      if (face?.public_url) resolvedFonts.push({ family: face.family, url: face.public_url, format: normalizeFontFormat(face.format), weight: String(face.weight), style: face.style, display: font.display, unicode_range: face.unicode_range ?? undefined });
      continue;
    }
    if (font.url.startsWith('/') && !/fonts\.(?:googleapis|gstatic)\.com/i.test(font.url)) resolvedFonts.push(font);
  }
  const seen = new Set<string>();
  const fonts = resolvedFonts.filter((font) => {
    const key = `${font.family}|${font.url}|${font.weight}|${font.style}|${font.unicode_range ?? ''}`;
    if (seen.has(key)) return false;
    seen.add(key); return true;
  }).map((font) => `@font-face{font-family:${cssString(font.family)};src:url(${cssString(font.url)}) format(${cssString(font.format)});font-weight:${font.weight};font-style:${font.style};font-display:${font.display}${font.unicode_range ? `;unicode-range:${font.unicode_range}` : ''}}`).join('');
  const text = Object.entries(definition.text_styles).map(([name, declarations]) => `.nc-text-${safeName(name)},[data-text-style=${cssString(name)}]{${compileDeclarations(declarations, value)}}`).join('');
  const rules = definition.global_rules.map((rule) => { const css = `${compileSelector(rule.selector)}{${compileDeclarations(rule.declarations, value)}}`; return rule.breakpoint ? `@media(max-width:${definition.breakpoints[rule.breakpoint]}px){${css}}` : css; }).join('');
  // Global rules before text styles: same specificity, so the explicitly chosen text style wins.
  return withFrameFonts(fonts) + variables + rules + text;
}

function compileDeclarations(declarations: Record<string, ThemeCssValue>, value: (item: ThemeCssValue) => string) { return Object.entries(declarations).map(([property, item]) => `${property}:${value(item)}`).join(';'); }
function emptyTokenCategories(): ThemeTokens { return { colors: {}, typography: {}, spacing: {}, sizing: {}, layout: {}, borders: {}, radii: {}, effects: {}, breakpoints: {}, custom: {} }; }
function canonicalTokens(tokens: ThemeTokens, tokenTypes: Record<string, ThemeTokenType> = {}): ThemeDefinition['tokens'] { const canonical: ThemeDefinition['tokens'] = {}; for (const category of THEME_TOKEN_CATEGORIES) for (const [name, value] of Object.entries(tokens[category])) canonical[name] = { type: tokenTypes[name] ?? inferTokenType(category, name), value }; return canonical; }
function tokenTypesFor(tokens: ThemeTokens): Record<string, ThemeTokenType> { return Object.fromEntries(THEME_TOKEN_CATEGORIES.flatMap((category) => Object.keys(tokens[category]).map((name) => [name, inferTokenType(category, name)]))); }
function textStyleDeclarations(style: ThemeTextStyle, tokens: ThemeDefinition['tokens']): Record<string, ThemeCssValue> {
  const values = compact({ color: cssValueToCanonical(style.color, tokens), 'font-family': cssValueToCanonical(style.font, tokens), 'font-weight': cssValueToCanonical(style.font_weight, tokens), 'font-size': cssValueToCanonical(style.font_size, tokens), 'font-style': cssValueToCanonical(style.font_style, tokens), 'line-height': cssValueToCanonical(style.line_height, tokens), 'letter-spacing': cssValueToCanonical(style.letter_spacing, tokens), 'text-align': cssValueToCanonical(style.text_align, tokens), 'text-transform': cssValueToCanonical(style.text_transform, tokens), 'text-decoration': cssValueToCanonical(style.text_decoration, tokens) });
  if (!style.source) return values;
  const declarations = { ...style.source };
  const fields: Array<[keyof ThemeTextStyle, string]> = [['color', 'color'], ['font', 'font-family'], ['font_weight', 'font-weight'], ['font_size', 'font-size'], ['font_style', 'font-style'], ['line_height', 'line-height'], ['letter_spacing', 'letter-spacing'], ['text_align', 'text-align'], ['text_transform', 'text-transform'], ['text_decoration', 'text-decoration']];
  for (const [field, property] of fields) if (style.edited?.includes(field)) declarations[property] = values[property];
  return declarations;
}
function inferTokenType(category: ThemeTokenCategory, name: string): ThemeTokenType { if (category === 'typography') return name.includes('weight') ? 'font_weight' : name.startsWith('text.') || name.includes('size') ? 'font_size' : name.startsWith('leading.') || name.includes('line') ? 'line_height' : name.startsWith('tracking.') || name.includes('letter') ? 'letter_spacing' : 'font_family'; return category === 'effects' ? (name.startsWith('shadow') ? 'shadow' : 'effect') : ({ colors: 'color', spacing: 'spacing', sizing: 'sizing', layout: 'layout', borders: 'border', radii: 'radius', breakpoints: 'breakpoint', custom: 'custom' } as const)[category]; }
function resolveCanonicalValue(value: ThemeCssValue, tokens: ThemeDefinition['tokens'], seen: string[] = []): ThemeTokenValue { if (!isRecord(value) || typeof value.token !== 'string') return value as ThemeTokenValue; if (seen.includes(value.token)) throw new ThemeModelError('web.theme.error.token_cycle', { chain: [...seen, value.token].join(' → ') }); if (!tokens[value.token]) throw new ThemeModelError('web.theme.error.token_missing', { token: value.token }); return resolveCanonicalValue(tokens[value.token].value, tokens, [...seen, value.token]); }
function displayValue(value: ThemeCssValue): string { return isRecord(value) && typeof value.token === 'string' ? tokenReference(value.token) : String(value); }
function cssValueToCanonical(value: string | number, tokens: ThemeDefinition['tokens']): ThemeCssValue { if (typeof value === 'number') return value; const token = Object.keys(tokens).find((name) => tokenReference(name) === value); return token ? { token } : value; }
function canonicalDeclarationToStudio(value: ThemeCssValue): ThemeStyleValue { return isRecord(value) && typeof value.token === 'string' ? { type: 'token', token: value.token } : { type: 'literal', value: String(value) }; }
function compileSelector(selector: ThemeRuleSelector): string { let base = selector.target.type === 'all_components' ? '.nc-component' : selector.target.type === 'component' ? `.nc-component--${safeName(selector.target.component)}` : selector.target.tag === 'body' ? 'body' : `.nc-html-${safeName(selector.target.tag)}`; if (selector.semantic_tag && selector.target.type !== 'semantic_tag') base += `${selector.relation === 'direct' ? ' > ' : ' '}.nc-html-${safeName(selector.semantic_tag)}`; else if (selector.target.type !== 'semantic_tag' && selector.relation !== 'self') base += selector.relation === 'direct' ? ' > .nc' : ' .nc'; if (selector.part) base += `[data-part=${cssString(selector.part)}]`; if (selector.role) base += `[role=${cssString(selector.role)}]`; if (selector.attribute && /^(aria|data)-[a-z0-9_.:-]+$/.test(selector.attribute.name)) base += selector.attribute.value ? `[${selector.attribute.name}=${cssString(selector.attribute.value)}]` : `[${selector.attribute.name}]`; if (selector.position === 'first') base += ':first-child'; if (selector.position === 'last') base += ':last-child'; if (selector.position === 'nth' && /^[0-9n+\- ]+$/.test(selector.nth ?? '')) base += `:nth-child(${selector.nth})`; if (selector.state && selector.state !== 'none') base += `:${selector.state}`; return base; }
function compact(value: Record<string, ThemeCssValue | undefined>): Record<string, ThemeCssValue> { return Object.fromEntries(Object.entries(value).filter((entry): entry is [string, ThemeCssValue] => entry[1] !== undefined)); }
function fontFormat(url?: string): 'woff2' | 'woff' | 'opentype' | 'truetype' { const extension = url?.split('?')[0].split('.').pop()?.toLowerCase(); return extension === 'woff' ? 'woff' : extension === 'otf' || extension === 'opentype' ? 'opentype' : extension === 'ttf' || extension === 'truetype' ? 'truetype' : 'woff2'; }
function normalizeFontFormat(format: string): 'woff2' | 'woff' | 'opentype' | 'truetype' { return format === 'otf' ? 'opentype' : format === 'ttf' ? 'truetype' : format === 'woff' || format === 'opentype' || format === 'truetype' ? format : 'woff2'; }
function labelFromName(name: string) { return name.replace(/[._-]+/g, ' ').replace(/(^|\s)\w/g, (letter) => letter.toUpperCase()); }
function safeName(value: string) { return value.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, ''); }
function cssString(value: string) { return JSON.stringify(value.replace(/[\n\r]/g, '')); }
function isRecord(value: unknown): value is Record<string, unknown> { return !!value && typeof value === 'object' && !Array.isArray(value); }
