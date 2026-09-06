/**
 * Builder-side mirror of `src/Tailwind/TailwindCompiler.php`.
 *
 * The builder needs instant feedback while the Inspector is being dragged, so
 * it compiles locally instead of round-tripping. PHP stays the authority:
 * tests/fixtures/tailwind-parity.json is generated from it and verified here,
 * so "builder preview" and "published page" cannot silently disagree.
 */
import preflight from '../../../../../plugin/resources/tailwind/preflight.css?raw';
import { BREAKPOINT_ORDER, COMPOSE_SLOTS, FUNCTIONAL_VARIANTS, VARIANTS, type VariantDefinition } from './registry';
import { TailwindParser, type Utility } from './parser';
import { TailwindTheme } from './theme';

interface Rule {
  order: number;
  variantWeight: number;
  sequence: number;
  condition: string | null;
  selector: string;
  declarations: string;
}

export class TailwindCompiler {
  readonly theme: TailwindTheme;
  readonly parser: TailwindParser;

  constructor(theme: TailwindTheme = TailwindTheme.default(), parser?: TailwindParser) {
    this.theme = theme;
    this.parser = parser ?? new TailwindParser(theme);
  }

  compileStylesheet(classNames: Iterable<string>, includeBase = true): string {
    return this.theme.toCss() + (includeBase ? baseLayer() : '') + this.compileUtilities(classNames);
  }

  compileUtilities(classNames: Iterable<string>): string {
    const seen = new Set<string>();
    const rules: Rule[] = [];
    let sequence = 0;
    let hasContainer = false;
    const keyframes = new Set<string>();
    const slots = new Set<string>();

    for (const classString of classNames) {
      for (const utility of this.parser.parseList(String(classString))) {
        if (!utility.known || seen.has(utility.raw)) continue;
        seen.add(utility.raw);
        if (utility.family === 'container' && utility.variants.length === 0) hasContainer = true;
        const rule = this.ruleFor(utility, sequence++);
        if (rule) {
          rules.push(rule);
          for (const name of this.keyframesUsedBy(utility)) keyframes.add(name);
          for (const name of COMPOSE_SLOTS) if (name in utility.declarations) slots.add(name);
        }
      }
    }

    rules.sort((a, b) => a.order - b.order || a.variantWeight - b.variantWeight || a.sequence - b.sequence);

    let css = '';
    let openCondition: string | null = null;
    for (const rule of rules) {
      if (rule.condition !== openCondition) {
        if (openCondition !== null) css += '}'.repeat((openCondition.match(/\{/g) ?? []).length);
        openCondition = rule.condition;
        css += openCondition ?? '';
      }
      css += `${rule.selector}{${rule.declarations}}`;
    }
    if (openCondition !== null) css += '}'.repeat((openCondition.match(/\{/g) ?? []).length);

    return css + (hasContainer ? this.containerRules() : '') + this.keyframeRules(keyframes) + slotRules(slots);
  }

  /** Theme keyframes an `animation` declaration names — see `TailwindCompiler::keyframesUsedBy()`. */
  private keyframesUsedBy(utility: Utility): string[] {
    const names: string[] = [];
    for (const [property, value] of Object.entries(utility.declarations)) {
      if (property === 'animation' || property === 'animation-name') names.push(...this.keyframeNames(value));
    }
    return names;
  }

  /**
   * The theme's keyframes, or none: a theme object that predates them (a dev
   * server still holding the old module) must cost its animations, not the
   * whole Builder canvas.
   */
  private get keyframes(): Record<string, string> {
    return this.theme.keyframes ?? {};
  }

  private keyframeNames(value: string, depth = 0): string[] {
    const names: string[] = [];
    for (const token of value.split(/[^A-Za-z0-9_-]+/)) {
      if (Object.prototype.hasOwnProperty.call(this.keyframes, token)) {
        names.push(token);
      } else if (depth < 3 && token.startsWith('--')) {
        names.push(...this.keyframeNames(this.theme.value(token) ?? '', depth + 1));
      }
    }
    return names;
  }

  private keyframeRules(used: Set<string>): string {
    let css = '';
    for (const [name, body] of Object.entries(this.keyframes)) {
      if (used.has(name)) css += `@keyframes ${name}{${body}}`;
    }
    return css;
  }

  private ruleFor(utility: Utility, sequence: number): Rule | null {
    if (Object.keys(utility.declarations).length === 0) return null;

    let selector = `.${escapeClassName(utility.raw)}`;
    const conditions: string[] = [];
    let weight = 0;

    for (const variant of utility.variants) {
      const definition = this.variantDefinition(variant);
      if (!definition) return null;
      weight = Math.max(weight, definition.order);
      if (definition.type === 'media') {
        const condition = this.mediaCondition(definition);
        if (condition === null) return null;
        conditions.push(`@media ${condition}{`);
      } else if (definition.type === 'supports') {
        conditions.push(`@supports ${definition.selector}{`);
      } else {
        selector = (definition.selector ?? '&').split('&').join(selector);
      }
    }

    if (utility.selectorSuffix !== null) {
      selector = utility.selectorSuffix.split('&').join(selector);
    }

    const declarations = Object.entries(utility.declarations).map(([property, value]) => `${property}:${value}`);

    return {
      order: utility.order,
      variantWeight: weight,
      sequence,
      condition: conditions.length === 0 ? null : conditions.join(''),
      selector,
      declarations: declarations.join(';'),
    };
  }

  private variantDefinition(variant: string): VariantDefinition | null {
    const known = VARIANTS[variant];
    if (known) return known;

    for (const [name, definition] of Object.entries(FUNCTIONAL_VARIANTS)) {
      if (!variant.startsWith(`${name}-[`) || !variant.endsWith(']')) continue;
      let value = variant.slice(name.length + 2, -1).split('_').join(' ');
      if (/[;{}<>"']/.test(value)) return null;
      if (definition.template.includes('-{value}]')) value = quoteAttributeValue(value);
      const rendered = definition.template.replace('{value}', value);
      return definition.type === 'media'
        ? { order: definition.order, type: 'media', raw: rendered }
        : { order: definition.order, type: definition.type, selector: rendered };
    }

    for (const [name, order] of [['aria', 850], ['data', 860]] as const) {
      const match = new RegExp(`^${name}-([a-z0-9-]+)$`).exec(variant);
      if (match) return { order, type: 'selector', selector: `&[${name}-${match[1]}]` };
    }

    return null;
  }

  private mediaCondition(definition: VariantDefinition): string | null {
    if (definition.raw) return definition.raw;
    for (const [key, operator] of [['min', '>='], ['max', '<']] as const) {
      const variable = definition[key];
      if (!variable) continue;
      const value = this.theme.value(variable);
      return value === null ? null : `(width ${operator} ${value})`;
    }
    return null;
  }

  private containerRules(): string {
    let css = '';
    for (const name of BREAKPOINT_ORDER) {
      const value = this.theme.value(`--breakpoint-${name}`);
      if (value !== null) css += `@media (width >= ${value}){.container{max-width:${value}}}`;
    }
    return css;
  }
}

/** Compose slots must not inherit — see `TailwindCompiler::slotRules()`. */
function slotRules(slots: Set<string>): string {
  return [...slots].map((slot) => `@property ${slot}{syntax:"*";inherits:false}`).join('');
}

let cachedBaseLayer: string | null = null;

/**
 * The page's own ground — see `TailwindCompiler::PAGE_GROUND`.
 *
 * Preflight leaves `body` transparent, which lets the browser canvas show
 * through; a published page paints its own surface from the theme instead.
 */
const PAGE_GROUND = 'body{background-color:var(--color-background);color:var(--color-foreground);font-family:var(--font-sans)}';

/** Tailwind's Preflight, minified with the same rules the PHP compiler uses. */
export function baseLayer(): string {
  if (cachedBaseLayer === null) {
    cachedBaseLayer =
      String(preflight)
        .replace(/\/\*[\s\S]*?\*\//g, '')
        .replace(/\s+/g, ' ')
        .replace(/\s*([{}:;,>])\s*/g, '$1')
        .replace(/;\}/g, '}')
        .trim() + PAGE_GROUND;
  }
  return cachedBaseLayer;
}

/** CSS.escape for the characters Tailwind class names actually contain. */
/**
 * `name=value` as a valid attribute selector body.
 *
 * An unquoted attribute value must be a CSS identifier. `data-[nc-motion-stage=2]`
 * is what an author writes (a class name cannot carry quotes), but
 * `[data-nc-motion-stage=2]` is invalid CSS and a browser drops the whole
 * selector — silently, inside `:is()`. Anything that is not an identifier is
 * therefore quoted on the way out; a `~=`/`^=`/`$=`/`*=`/`|=` operator is kept.
 * Twin of `TailwindCompiler::quoteAttributeValue()`.
 */
export function quoteAttributeValue(value: string): string {
  const match = /^([^=~^$*|]+)([~^$*|]?=)(.*)$/.exec(value);
  if (!match) return value;
  const operand = match[3];
  if (/^-?[A-Za-z_][A-Za-z0-9_-]*$/.test(operand)) return value;
  return `${match[1]}${match[2]}"${operand}"`;
}

export function escapeClassName(name: string): string {
  let escaped = '';
  for (let index = 0; index < name.length; index++) {
    const character = name[index];
    // A leading digit cannot be backslash-escaped; it needs the hex form.
    if (index === 0 && character >= '0' && character <= '9') {
      escaped += `\\3${character} `;
      continue;
    }
    if (character.charCodeAt(0) > 127 || /[a-zA-Z0-9_-]/.test(character)) {
      escaped += character;
      continue;
    }
    escaped += `\\${character}`;
  }
  return escaped;
}
