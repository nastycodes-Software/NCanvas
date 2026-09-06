/**
 * The Inspector's field registry, expressed against the Tailwind grammar.
 *
 * Each field declares the CSS property it owns and how a value becomes a
 * utility. That single declaration drives both directions:
 *
 *   write  →  `classFor(field, value)` produces one utility, and ClassList
 *             replaces only the utility that owns the same property set
 *   read   ←  `readField()` walks the mobile-first cascade for that property
 *             and turns the winning utility back into a control value
 *
 * There is no style JSON in between, so the Inspector cannot disagree with the
 * class string, and a class typed by hand shows up in the controls.
 */
import { ClassList, type EffectiveValue } from './classList';
import type { Utility } from './parser';
import { deviceScopeChain, deviceVariants, type TailwindDevice } from './registry';
import type { TailwindTheme } from './theme';

export type FieldGroup =
  | 'layout' | 'flex' | 'grid' | 'position' | 'sizing' | 'spacing'
  | 'typography' | 'background' | 'border' | 'effects' | 'media';

export type FieldControl = 'select' | 'scale' | 'color' | 'theme' | 'text' | 'number';

export interface FieldContext {
  nodeType: string;
  tag?: string;
  isContainer: boolean;
  isTypography: boolean;
  isMedia: boolean;
  /** Effective `display` value, so flex/grid controls only appear when relevant. */
  display: string;
  position: string;
}

export interface ClassFieldDefinition {
  key: string;
  label: string;
  description: string;
  group: FieldGroup;
  control: FieldControl;
  /** CSS property this field owns; used to read the cascade back. */
  property: string;
  /** Utility family for value-taking controls. */
  family?: string;
  /** Theme namespace suggested in the value picker (`radius`, `shadow`, …). */
  namespace?: string;
  /** For `select`: the utility class names this field can produce. */
  options?: ReadonlyArray<{ value: string; label: string }>;
  visible?: (context: FieldContext) => boolean;
  groupFor?: (context: FieldContext) => FieldGroup;
}

const any = () => true;
const container = (c: FieldContext) => c.isContainer;
const typography = (c: FieldContext) => c.isTypography;
const media = (c: FieldContext) => c.isMedia;
const flex = (c: FieldContext) => c.isContainer && ['flex', 'inline-flex'].includes(c.display);
const grid = (c: FieldContext) => c.isContainer && ['grid', 'inline-grid'].includes(c.display);
const flexOrGrid = (c: FieldContext) => flex(c) || grid(c);
const positioned = (c: FieldContext) => c.position !== '' && c.position !== 'static';

const opt = (value: string, label = value) => ({ value, label });

export const CLASS_FIELDS: readonly ClassFieldDefinition[] = [
  // ── Layout ───────────────────────────────────────────────
  { key: 'display', label: 'web.style.display', description: 'web.style.outer_child_layout_mode', group: 'layout', control: 'select', property: 'display', visible: any,
    options: ['block', 'inline-block', 'inline', 'flex', 'inline-flex', 'grid', 'inline-grid', 'contents', 'hidden'].map((v) => opt(v)) },
  { key: 'overflow', label: 'web.style.overflow', description: 'web.style.how_content_outside_box', group: 'layout', control: 'select', property: 'overflow', visible: container,
    options: [opt('overflow-visible', 'visible'), opt('overflow-hidden', 'hidden'), opt('overflow-clip', 'clip'), opt('overflow-auto', 'auto'), opt('overflow-scroll', 'scroll')] },

  // ── Flex ─────────────────────────────────────────────────
  { key: 'flex_direction', label: 'web.style.direction', description: 'web.style.main_axis_direction_flex', group: 'flex', control: 'select', property: 'flex-direction', visible: flex,
    options: [opt('flex-row', 'row'), opt('flex-row-reverse', 'row-reverse'), opt('flex-col', 'column'), opt('flex-col-reverse', 'column-reverse')] },
  { key: 'justify_content', label: 'web.style.justify', description: 'web.style.distribution_along_main_axis', group: 'flex', control: 'select', property: 'justify-content', visible: flexOrGrid,
    options: [opt('justify-start', 'start'), opt('justify-center', 'center'), opt('justify-end', 'end'), opt('justify-between', 'between'), opt('justify-around', 'around'), opt('justify-evenly', 'evenly')] },
  { key: 'align_items', label: 'web.style.align_items', description: 'web.style.child_alignment_across_axis', group: 'flex', control: 'select', property: 'align-items', visible: flexOrGrid,
    options: [opt('items-stretch', 'stretch'), opt('items-start', 'start'), opt('items-center', 'center'), opt('items-end', 'end'), opt('items-baseline', 'baseline')] },
  { key: 'align_content', label: 'web.style.align_content', description: 'web.style.wrapped_line_alignment', group: 'flex', control: 'select', property: 'align-content', visible: flex,
    options: [opt('content-normal', 'normal'), opt('content-start', 'start'), opt('content-center', 'center'), opt('content-end', 'end'), opt('content-between', 'between'), opt('content-around', 'around'), opt('content-evenly', 'evenly')] },
  { key: 'flex_wrap', label: 'web.style.wrap', description: 'web.style.whether_flex_children_wrap', group: 'flex', control: 'select', property: 'flex-wrap', visible: flex,
    options: [opt('flex-nowrap', 'nowrap'), opt('flex-wrap', 'wrap'), opt('flex-wrap-reverse', 'wrap-reverse')] },
  { key: 'gap', label: 'web.style.gap', description: 'web.style.gap_between_children', group: 'flex', groupFor: (c) => (grid(c) ? 'grid' : 'flex'), control: 'scale', property: 'gap', family: 'gap', visible: flexOrGrid },
  { key: 'gap_x', label: 'web.style.column_gap', description: 'web.style.horizontal_gap_between_columns', group: 'flex', groupFor: (c) => (grid(c) ? 'grid' : 'flex'), control: 'scale', property: 'column-gap', family: 'gap-x', visible: flexOrGrid },
  { key: 'gap_y', label: 'web.style.row_gap', description: 'web.style.vertical_gap_between_rows', group: 'flex', groupFor: (c) => (grid(c) ? 'grid' : 'flex'), control: 'scale', property: 'row-gap', family: 'gap-y', visible: flexOrGrid },

  // ── Grid ─────────────────────────────────────────────────
  { key: 'grid_cols', label: 'web.style.columns', description: 'web.style.number_equal_grid_columns', group: 'grid', control: 'number', property: 'grid-template-columns', family: 'grid-cols', visible: grid },
  { key: 'grid_rows', label: 'web.style.rows', description: 'web.style.number_equal_grid_rows', group: 'grid', control: 'number', property: 'grid-template-rows', family: 'grid-rows', visible: grid },
  { key: 'col_span', label: 'web.style.column_span', description: 'web.style.how_many_columns_item', group: 'grid', control: 'number', property: 'grid-column', family: 'col-span', visible: any },

  // ── Position ─────────────────────────────────────────────
  { key: 'position', label: 'common.position', description: 'web.style.positioning_scheme', group: 'position', control: 'select', property: 'position', visible: any,
    options: ['static', 'relative', 'absolute', 'fixed', 'sticky'].map((v) => opt(v)) },
  { key: 'top', label: 'web.style.top', description: 'web.style.offset_top_edge', group: 'position', control: 'scale', property: 'top', family: 'top', visible: positioned },
  { key: 'right', label: 'web.style.right', description: 'web.style.offset_right_edge', group: 'position', control: 'scale', property: 'right', family: 'right', visible: positioned },
  { key: 'bottom', label: 'web.style.bottom', description: 'web.style.offset_bottom_edge', group: 'position', control: 'scale', property: 'bottom', family: 'bottom', visible: positioned },
  { key: 'left', label: 'web.style.left', description: 'web.style.offset_left_edge', group: 'position', control: 'scale', property: 'left', family: 'left', visible: positioned },
  { key: 'z_index', label: 'web.style.stack_order', description: 'web.style.stacking_order', group: 'position', control: 'number', property: 'z-index', family: 'z', visible: positioned },

  // ── Sizing ───────────────────────────────────────────────
  { key: 'width', label: 'common.width', description: 'web.style.box_width', group: 'sizing', control: 'scale', property: 'width', family: 'w', visible: any },
  { key: 'min_width', label: 'web.style.min_width', description: 'web.style.minimum_width', group: 'sizing', control: 'scale', property: 'min-width', family: 'min-w', visible: any },
  { key: 'max_width', label: 'web.style.max_width', description: 'web.style.maximum_width', group: 'sizing', control: 'scale', property: 'max-width', family: 'max-w', namespace: 'container', visible: any },
  { key: 'height', label: 'common.height', description: 'web.style.box_height', group: 'sizing', control: 'scale', property: 'height', family: 'h', visible: any },
  { key: 'min_height', label: 'web.style.min_height', description: 'web.style.minimum_height', group: 'sizing', control: 'scale', property: 'min-height', family: 'min-h', visible: any },
  { key: 'max_height', label: 'web.style.max_height', description: 'web.style.maximum_height', group: 'sizing', control: 'scale', property: 'max-height', family: 'max-h', visible: any },
  { key: 'aspect', label: 'web.style.aspect_ratio', description: 'web.style.width_height_ratio', group: 'sizing', control: 'select', property: 'aspect-ratio', visible: any,
    options: [opt('aspect-auto', 'auto'), opt('aspect-square', 'square'), opt('aspect-video', 'video')] },

  // ── Spacing ──────────────────────────────────────────────
  { key: 'p', label: 'web.style.padding', description: 'web.style.padding_all_edges', group: 'spacing', control: 'scale', property: 'padding', family: 'p', visible: any },
  { key: 'px', label: 'web.style.padding_x', description: 'web.style.left_right_padding', group: 'spacing', control: 'scale', property: 'padding-left', family: 'px', visible: any },
  { key: 'py', label: 'web.style.padding_y', description: 'web.style.top_bottom_padding', group: 'spacing', control: 'scale', property: 'padding-top', family: 'py', visible: any },
  { key: 'pt', label: 'web.style.padding_top', description: 'web.style.top_padding', group: 'spacing', control: 'scale', property: 'padding-top', family: 'pt', visible: any },
  { key: 'pr', label: 'web.style.padding_right', description: 'web.style.right_padding', group: 'spacing', control: 'scale', property: 'padding-right', family: 'pr', visible: any },
  { key: 'pb', label: 'web.style.padding_bottom', description: 'web.style.bottom_padding', group: 'spacing', control: 'scale', property: 'padding-bottom', family: 'pb', visible: any },
  { key: 'pl', label: 'web.style.padding_left', description: 'web.style.left_padding', group: 'spacing', control: 'scale', property: 'padding-left', family: 'pl', visible: any },
  { key: 'm', label: 'web.style.margin', description: 'web.style.margin_all_edges', group: 'spacing', control: 'scale', property: 'margin', family: 'm', visible: any },
  { key: 'mx', label: 'web.style.margin_x', description: 'web.style.left_right_margin', group: 'spacing', control: 'scale', property: 'margin-left', family: 'mx', visible: any },
  { key: 'my', label: 'web.style.margin_y', description: 'web.style.top_bottom_margin', group: 'spacing', control: 'scale', property: 'margin-top', family: 'my', visible: any },
  { key: 'mt', label: 'web.style.margin_top', description: 'web.style.top_margin', group: 'spacing', control: 'scale', property: 'margin-top', family: 'mt', visible: any },
  { key: 'mr', label: 'web.style.margin_right', description: 'web.style.right_margin', group: 'spacing', control: 'scale', property: 'margin-right', family: 'mr', visible: any },
  { key: 'mb', label: 'web.style.margin_bottom', description: 'web.style.bottom_margin', group: 'spacing', control: 'scale', property: 'margin-bottom', family: 'mb', visible: any },
  { key: 'ml', label: 'web.style.margin_left', description: 'web.style.left_margin', group: 'spacing', control: 'scale', property: 'margin-left', family: 'ml', visible: any },

  // ── Typography ───────────────────────────────────────────
  { key: 'text_color', label: 'common.color', description: 'web.style.text_colour', group: 'typography', control: 'color', property: 'color', family: 'text', visible: typography },
  { key: 'font_size', label: 'common.size', description: 'web.style.text_size', group: 'typography', control: 'theme', property: 'font-size', family: 'text', namespace: 'text', visible: typography },
  { key: 'font_weight', label: 'web.style.weight', description: 'web.style.text_weight', group: 'typography', control: 'theme', property: 'font-weight', family: 'font', namespace: 'font-weight', visible: typography },
  { key: 'font_family', label: 'web.style.family', description: 'web.style.font_family', group: 'typography', control: 'theme', property: 'font-family', family: 'font', namespace: 'font', visible: typography },
  { key: 'leading', label: 'web.style.line_height', description: 'web.style.distance_between_baselines', group: 'typography', control: 'theme', property: 'line-height', family: 'leading', namespace: 'leading', visible: typography },
  { key: 'tracking', label: 'web.style.tracking', description: 'web.style.space_between_characters', group: 'typography', control: 'theme', property: 'letter-spacing', family: 'tracking', namespace: 'tracking', visible: typography },
  { key: 'text_align', label: 'web.style.align', description: 'web.style.inline_content_alignment', group: 'typography', control: 'select', property: 'text-align', visible: typography,
    options: [opt('text-left', 'left'), opt('text-center', 'center'), opt('text-right', 'right'), opt('text-justify', 'justify'), opt('text-start', 'start'), opt('text-end', 'end')] },
  { key: 'text_transform', label: 'web.style.case', description: 'web.style.automatic_text_casing', group: 'typography', control: 'select', property: 'text-transform', visible: typography,
    options: [opt('normal-case', 'none'), opt('uppercase', 'uppercase'), opt('lowercase', 'lowercase'), opt('capitalize', 'capitalize')] },
  { key: 'text_decoration', label: 'web.style.decoration', description: 'web.style.text_decoration_line', group: 'typography', control: 'select', property: 'text-decoration-line', visible: typography,
    options: [opt('no-underline', 'none'), opt('underline', 'underline'), opt('overline', 'overline'), opt('line-through', 'line-through')] },
  { key: 'font_style', label: 'web.style.title', description: 'web.style.italic_normal', group: 'typography', control: 'select', property: 'font-style', visible: typography,
    options: [opt('not-italic', 'normal'), opt('italic', 'italic')] },
  { key: 'whitespace', label: 'web.style.whitespace', description: 'web.style.whitespace_wrapping', group: 'typography', control: 'select', property: 'white-space', visible: typography,
    options: [opt('whitespace-normal', 'normal'), opt('whitespace-nowrap', 'nowrap'), opt('whitespace-pre', 'pre'), opt('whitespace-pre-wrap', 'pre-wrap'), opt('whitespace-pre-line', 'pre-line')] },
  { key: 'list_style', label: 'web.style.list_style', description: 'web.style.marker_style_list_items', group: 'typography', control: 'select', property: 'list-style-type', visible: typography,
    options: [opt('list-none', 'none'), opt('list-disc', 'disc'), opt('list-decimal', 'decimal')] },

  // ── Background ───────────────────────────────────────────
  { key: 'bg_color', label: 'common.color', description: 'web.style.background_fill_colour', group: 'background', control: 'color', property: 'background-color', family: 'bg', visible: any },
  { key: 'bg_size', label: 'common.size', description: 'web.style.background_image_sizing', group: 'background', control: 'select', property: 'background-size', visible: container,
    options: [opt('bg-auto', 'auto'), opt('bg-cover', 'cover'), opt('bg-contain', 'contain')] },
  { key: 'bg_position', label: 'common.position', description: 'web.style.background_image_alignment', group: 'background', control: 'select', property: 'background-position', visible: container,
    options: [opt('bg-center', 'center'), opt('bg-top', 'top'), opt('bg-bottom', 'bottom'), opt('bg-left', 'left'), opt('bg-right', 'right')] },
  { key: 'bg_repeat', label: 'web.style.repeat', description: 'web.style.background_image_repetition', group: 'background', control: 'select', property: 'background-repeat', visible: container,
    options: [opt('bg-repeat', 'repeat'), opt('bg-no-repeat', 'no-repeat'), opt('bg-repeat-x', 'repeat-x'), opt('bg-repeat-y', 'repeat-y')] },

  // ── Border ───────────────────────────────────────────────
  { key: 'border_width', label: 'common.width', description: 'web.style.border_width_all_edges', group: 'border', control: 'number', property: 'border-width', family: 'border', visible: any },
  { key: 'border_style', label: 'web.style.title', description: 'web.style.border_line_style', group: 'border', control: 'select', property: 'border-style', visible: any,
    options: [opt('border-solid', 'solid'), opt('border-dashed', 'dashed'), opt('border-dotted', 'dotted'), opt('border-double', 'double'), opt('border-none', 'none')] },
  { key: 'border_color', label: 'common.color', description: 'web.style.border_colour_description', group: 'border', control: 'color', property: 'border-color', family: 'border', visible: any },
  { key: 'rounded', label: 'web.style.radius', description: 'web.style.corner_radius', group: 'border', control: 'theme', property: 'border-radius', family: 'rounded', namespace: 'radius', visible: any },

  // ── Effects ──────────────────────────────────────────────
  { key: 'shadow', label: 'web.style.shadow', description: 'web.style.box_shadow', group: 'effects', control: 'theme', property: 'box-shadow', family: 'shadow', namespace: 'shadow', visible: any },
  { key: 'opacity', label: 'web.style.opacity', description: 'web.style.overall_transparency', group: 'effects', control: 'number', property: 'opacity', family: 'opacity', visible: any },
  { key: 'blur', label: 'web.style.blur', description: 'web.style.blur_filter', group: 'effects', control: 'theme', property: 'filter', family: 'blur', namespace: 'blur', visible: any },
  { key: 'transition', label: 'web.style.transition', description: 'web.style.property_transition', group: 'effects', control: 'select', property: 'transition-property', visible: any,
    options: [opt('transition-none', 'none'), opt('transition', 'default'), opt('transition-all', 'all'), opt('transition-colors', 'colors'), opt('transition-opacity', 'opacity'), opt('transition-transform', 'transform')] },
  { key: 'cursor', label: 'web.style.cursor', description: 'web.style.pointer_shape', group: 'effects', control: 'select', property: 'cursor', visible: any,
    options: [opt('cursor-auto', 'auto'), opt('cursor-pointer', 'pointer'), opt('cursor-default', 'default'), opt('cursor-not-allowed', 'not-allowed'), opt('cursor-wait', 'wait')] },

  // ── Media ────────────────────────────────────────────────
  { key: 'object_fit', label: 'web.style.fit', description: 'web.style.how_media_fits_box', group: 'media', control: 'select', property: 'object-fit', visible: media,
    options: [opt('object-cover', 'cover'), opt('object-contain', 'contain'), opt('object-fill', 'fill'), opt('object-none', 'none'), opt('object-scale-down', 'scale-down')] },
  { key: 'object_position', label: 'common.position', description: 'web.style.media_alignment_inside_box', group: 'media', control: 'select', property: 'object-position', visible: media,
    options: [opt('object-center', 'center'), opt('object-top', 'top'), opt('object-bottom', 'bottom'), opt('object-left', 'left'), opt('object-right', 'right')] },
];

export const FIELD_GROUP_LABELS: Record<FieldGroup, string> = {
  layout: 'web.style.group.layout', flex: 'web.style.group.flex', grid: 'web.style.group.grid', position: 'web.style.group.position', sizing: 'web.style.group.sizing',
  spacing: 'web.style.group.spacing', typography: 'web.style.group.typography', background: 'web.style.group.background', border: 'web.style.group.border',
  effects: 'web.style.group.effects', media: 'web.style.group.media',
};

export const FIELD_GROUP_ORDER: readonly FieldGroup[] = [
  'layout', 'flex', 'grid', 'position', 'sizing', 'media', 'spacing', 'typography', 'background', 'border', 'effects',
];

export const FIELD_BY_KEY: Readonly<Record<string, ClassFieldDefinition>> = Object.fromEntries(
  CLASS_FIELDS.map((field) => [field.key, field]),
);

export function visibleFields(context: FieldContext): ClassFieldDefinition[] {
  return CLASS_FIELDS.filter((field) => !field.visible || field.visible(context));
}

export function groupForField(field: ClassFieldDefinition, context: FieldContext): FieldGroup {
  return field.groupFor?.(context) ?? field.group;
}

/**
 * The utility a field produces for a value.
 *
 * `select` values are already class names. Everything else is a family plus a
 * value, with a bracketed arbitrary value when it is not a bare scale step —
 * so a designer can type `37px` and still get exact output.
 */
export function classFor(field: ClassFieldDefinition, value: string, device: TailwindDevice): string | null {
  const trimmed = value.trim();
  if (trimmed === '') return null;

  const prefix = deviceVariants(device).map((variant) => `${variant}:`).join('');
  if (field.control === 'select') return prefix + trimmed;
  if (!field.family) return null;

  const negative = trimmed.startsWith('-');
  const bare = negative ? trimmed.slice(1) : trimmed;
  // A length with a unit (`13px`, `1.5rem`, `50vh`) is exact, never a scale
  // step: `p-13px` is no utility at all, `p-[13px]` is.
  const length = /^\d*\.?\d+(px|r?em|%|s?vh|dvh|lvh|vw|ch|ex|vmin|vmax|pt|fr)$/i.test(bare);
  const body = !length && /^[a-z0-9][a-z0-9./-]*$/i.test(bare) ? `${field.family}-${bare}` : `${field.family}-[${bare.replace(/\s+/g, '_')}]`;

  return `${negative ? '-' : ''}${prefix}${body}`;
}

/** Turn the utility that won the cascade back into a control value. */
export function valueFor(field: ClassFieldDefinition, utility: Utility): string {
  if (field.control === 'select') {
    // Strip variants so the option matches regardless of the device layer.
    const base = utility.raw.split(':').pop() ?? utility.raw;
    return base.replace(/!$/, '');
  }
  if (utility.value === null || utility.value === undefined) return utility.raw;
  return utility.arbitrary ? utility.value : `${utility.negative ? '-' : ''}${utility.value}`;
}

export interface FieldState {
  /** The control's current value, or '' when nothing decides this property. */
  value: string;
  /** false when the value comes from a narrower breakpoint. */
  own: boolean;
  /** The class that produced the value, for the "source" hint. */
  className: string | null;
}

export function readField(list: ClassList, field: ClassFieldDefinition, device: TailwindDevice): FieldState {
  const effective: EffectiveValue | null = list.effective(field.property, deviceVariants(device), deviceScopeChain(device));
  if (!effective) return { value: '', own: true, className: null };

  return {
    value: valueFor(field, effective.utility),
    own: effective.own,
    className: effective.utility.raw,
  };
}

export function applyField(
  list: ClassList,
  field: ClassFieldDefinition,
  value: string,
  device: TailwindDevice,
): ClassList {
  if (value.trim() === '') {
    return list.removeProperty(field.property, deviceVariants(device));
  }
  const className = classFor(field, value, device);
  return className ? list.set(className) : list;
}

/** Theme values a `theme` control offers, e.g. every `--radius-*` name. */
export function themeOptions(field: ClassFieldDefinition, theme: TailwindTheme): string[] {
  return field.namespace ? theme.namesIn(field.namespace) : [];
}

/** Colour names for a `color` control, semantic tokens first. */
export function colorOptions(theme: TailwindTheme, semanticFirst: readonly string[] = []): string[] {
  const names = theme.namesIn('color');
  const semantic = semanticFirst.filter((name) => names.includes(name));
  return [...semantic, ...names.filter((name) => !semantic.includes(name))];
}
