/**
 * Builder-side mirror of `src/Tailwind/TailwindParser.php`.
 *
 * Kept a line-for-line port on purpose: any divergence shows up as a parity
 * failure rather than as a builder that disagrees with the published page.
 */
import { FUNCTIONAL_VARIANTS, STATICS, VARIANTS, COMPOSE_GROUPS, hasFamily, specsFor, type UtilitySpec } from './registry';
import type { TailwindTheme } from './theme';

export interface Utility {
  raw: string;
  variants: string[];
  important: boolean;
  negative: boolean;
  arbitrary: boolean;
  modifier: string | null;
  family: string | null;
  value: string | null;
  order: number;
  declarations: Record<string, string>;
  selectorSuffix: string | null;
  known: boolean;
}

export const UNKNOWN_ORDER = Number.MAX_SAFE_INTEGER;

function unknownUtility(raw: string, variants: string[] = []): Utility {
  return {
    raw, variants, important: false, negative: false, arbitrary: false, modifier: null,
    family: null, value: null, order: UNKNOWN_ORDER, declarations: {}, selectorSuffix: null, known: false,
  };
}

/** Split on a delimiter outside `[]`/`()` so bracketed values stay intact. */
export function splitTopLevel(value: string, delimiter: string): string[] {
  const segments: string[] = [];
  let depth = 0;
  let current = '';
  for (const character of value) {
    if (character === '[' || character === '(') depth++;
    else if (character === ']' || character === ')') depth = Math.max(0, depth - 1);
    if (character === delimiter && depth === 0) {
      segments.push(current);
      current = '';
      continue;
    }
    current += character;
  }
  segments.push(current);
  return segments;
}

const NUMERIC = /^(?:\d+\.?\d*|\.\d+)$/;
const INTEGER = /^\d+$/;

function isNumeric(value: string): boolean {
  return NUMERIC.test(value);
}
function isInteger(value: string): boolean {
  return INTEGER.test(value);
}

function looksLikeColor(value: string): boolean {
  return /^(#[0-9a-f]{3,8}$|(?:rgb|rgba|hsl|hsla|oklch|oklab|lab|lch|color|color-mix)\()/i.test(value)
    || ['transparent', 'currentcolor', 'inherit', 'black', 'white'].includes(value.toLowerCase());
}

/** Sentinel used while un-escaping `\_`, never present in a class name. */
const ESCAPED_UNDERSCORE = String.fromCharCode(0);

function normalizeArbitrary(value: string): string | null {
  if (!value || value.length > 300) return null;
  if (/[;{}<>"]|@import|javascript:|expression\s*\(/i.test(value)) return null;
  // Tailwind spells spaces as `_`; an escaped `\_` stays a literal underscore,
  // and inside `url(…)` every underscore is literal, because a file name is
  // not prose (`asset_1-photo.jpg` must stay itself).
  const normalized = value
    .split(/(url\([^)]*\))/i)
    .map((part, index) => (index % 2 === 1
      ? part
      : part.split('\\_').join(ESCAPED_UNDERSCORE).split('_').join(' ').split(ESCAPED_UNDERSCORE).join('_')))
    .join('');
  if ((normalized.match(/\(/g) ?? []).length !== (normalized.match(/\)/g) ?? []).length) return null;
  return spaceMath(normalized).trim();
}

/** The CSS math functions, inside which `+` and `-` are operators (see `spaceMath`). */
const MATH_FUNCTIONS = new Set([
  'calc', 'min', 'max', 'clamp', 'round', 'mod', 'rem', 'abs', 'sign',
  'sin', 'cos', 'tan', 'asin', 'acos', 'atan', 'atan2', 'pow', 'sqrt', 'hypot', 'log', 'exp',
]);

/**
 * Spaces around the `+` and `-` of a calculation, the way Tailwind reads an
 * arbitrary value: `calc(100dvh-4.5rem)` becomes `calc(100dvh - 4.5rem)`. A
 * browser takes `+` and `-` in `calc()`, `min()`, `max()`, `clamp()` … only
 * as operators with a space on each side and drops the whole declaration
 * otherwise, so the unspaced form never drew anything.
 *
 * Only an operator is spaced — a `+` or `-` inside a math function (or a bare
 * parenthesis within one) that follows a number, its unit or a closing
 * parenthesis. A sign stays a sign (`calc(-1*x)`, `min(-2px,…)`, `1e-3`), a
 * name stays whole (`min-content`), and the arguments of any other function
 * are left alone (`var(--rhythm-section)`, `env(safe-area-inset-bottom)`,
 * `minmax(0,1fr)`). Every other character is copied as it is — `*`, `/` and
 * commas need no space — so a value that was valid before comes out byte for
 * byte the same. Mirrors `TailwindParser::spaceMath()` in PHP.
 */
function spaceMath(value: string): string {
  if (!value.includes('(') || !/[+-]/.test(value)) return value;
  let out = '';
  const math: boolean[] = [];
  for (let index = 0; index < value.length; index++) {
    const character = value[index];
    if (character === '(') {
      // The function this parenthesis opens (a leading `-` is its sign); a
      // bare parenthesis groups within its parent.
      const name = (/[a-z0-9-]*$/i.exec(out)?.[0] ?? '').replace(/^-+/, '').toLowerCase();
      math.push(name === '' ? math[math.length - 1] === true : MATH_FUNCTIONS.has(name));
    } else if (character === ')') {
      math.pop();
    } else if ((character === '+' || character === '-') && math[math.length - 1] === true && followsOperand(out)) {
      out += (out.endsWith(' ') ? '' : ' ') + character + ((value[index + 1] ?? ' ') === ' ' ? '' : ' ');
      continue;
    }
    out += character;
  }
  return out;
}

/**
 * Whether a `+` or `-` after this text is an operator: the text ends in a
 * closing parenthesis or a number (with its unit or percent sign) — not in the
 * start of an argument, another operator, a name, or the `e` of a number's
 * exponent.
 */
function followsOperand(before: string): boolean {
  const trimmed = before.replace(/\s+$/, '');
  return trimmed.endsWith(')')
    || (/(?:^|[^a-z0-9_.-])[+-]?(?:\d+\.?\d*|\.\d+)(?:e[+-]?\d+)?(?:%|[a-z]+)?$/i.test(trimmed) && !/\d[e]$/i.test(trimmed));
}

/**
 * An arbitrary `bg-[…]` value. Tailwind's data-type hints decide the property:
 * `bg-[image:…]` and a bare gradient function are background images,
 * `bg-[size:…]` / `bg-[length:…]` is background-size and `bg-[position:…]` is
 * background-position. Anything else is a URL. A hinted declaration travels as
 * a paired declaration with an empty main value, which the caller leaves out.
 */
function backgroundArbitrary(literal: string): [string, Record<string, string>] {
  const hinted = /^(image|size|length|position):([\s\S]+)$/.exec(literal);
  if (hinted) {
    const value = hinted[2];
    if (hinted[1] === 'image') return [value, {}];
    if (hinted[1] === 'position') return ['', { 'background-position': value }];
    return ['', { 'background-size': value }];
  }
  if (/^(?:repeating-)?(?:linear|radial|conic)-gradient\(/.test(literal) || literal.startsWith('url(')) return [literal, {}];
  return [`url("${literal}")`, {}];
}

function negate(value: string): string {
  return value.startsWith('-') ? value.slice(1) : `calc(${value} * -1)`;
}

function trimNumber(value: number): string {
  return value.toFixed(6).replace(/0+$/, '').replace(/\.$/, '');
}

export class TailwindParser {
  private readonly theme: TailwindTheme;
  private readonly cache = new Map<string, Utility>();

  constructor(theme: TailwindTheme) {
    this.theme = theme;
  }

  parseList(classes: string): Utility[] {
    return classes.trim().split(/\s+/).filter(Boolean).map((token) => this.parse(token));
  }

  parse(token: string): Utility {
    const cached = this.cache.get(token);
    if (cached) return cached;
    const parsed = this.parseUncached(token);
    this.cache.set(token, parsed);
    return parsed;
  }

  private parseUncached(token: string): Utility {
    const raw = token;
    let important = false;
    if (token.endsWith('!')) {
      important = true;
      token = token.slice(0, -1);
    } else if (token.startsWith('!')) {
      important = true;
      token = token.slice(1);
    }

    const segments = splitTopLevel(token, ':');
    const base = segments.pop();
    const variants = segments;
    if (!base) return unknownUtility(raw, variants);
    for (const variant of variants) {
      if (!this.isKnownVariant(variant)) return unknownUtility(raw, variants);
    }

    // The whole base is tried first so fractions (`w-1/2`) keep winning over
    // the modifier reading (`bg-primary/50`).
    const direct = this.resolveBase(base, null, raw, variants, important);
    if (direct) return direct;

    const parts = splitTopLevel(base, '/');
    if (parts.length > 1) {
      const modifier = parts.pop() as string;
      const resolved = this.resolveBase(parts.join('/'), modifier, raw, variants, important);
      if (resolved) return resolved;
    }

    return unknownUtility(raw, variants);
  }

  private isKnownVariant(variant: string): boolean {
    if (Object.prototype.hasOwnProperty.call(VARIANTS, variant)) return true;
    for (const name of Object.keys(FUNCTIONAL_VARIANTS)) {
      if (variant.startsWith(`${name}-[`) && variant.endsWith(']')) return true;
    }
    return /^(aria|data)-[a-z0-9-]+$/.test(variant);
  }

  private resolveBase(base: string, modifier: string | null, raw: string, variants: string[], important: boolean): Utility | null {
    let negative = false;
    if (base.startsWith('-')) {
      negative = true;
      base = base.slice(1);
    }

    if (!negative && Object.prototype.hasOwnProperty.call(STATICS, base)) {
      const definition = STATICS[base];
      return {
        raw, variants, important, negative: false, arbitrary: false, modifier: null,
        family: base, value: null, order: definition.order,
        declarations: { ...definition.css }, selectorSuffix: null, known: true,
      };
    }

    const [family, value, arbitrary] = this.splitFamily(base);
    if (family === null) return null;

    for (const spec of specsFor(family)) {
      let declarations = this.declarationsFor(spec, value, negative, arbitrary, modifier);
      if (declarations === null) continue;
      if (important) {
        declarations = Object.fromEntries(Object.entries(declarations).map(([property, declaration]) => [property, `${declaration} !important`]));
      }
      return {
        raw, variants, important, negative, arbitrary, modifier,
        family, value, order: spec.order, declarations,
        selectorSuffix: this.selectorSuffixFor(spec), known: true,
      };
    }

    return null;
  }

  private splitFamily(base: string): [string | null, string | null, boolean] {
    for (const [open, close] of [['[', ']'], ['(', ')']] as const) {
      const position = base.indexOf(open);
      if (position !== -1 && base.endsWith(close)) {
        const family = base.slice(0, position).replace(/-+$/, '');
        let value = base.slice(position + 1, -1);
        if (open === '(') value = `var(${value})`;
        return hasFamily(family) ? [family, value, true] : [null, null, false];
      }
    }

    if (hasFamily(base)) return [base, '', false];

    // Longest family prefix wins: `border-t-2` is `border-t`, not `border`.
    for (let index = base.length - 1; index > 0; index--) {
      if (base[index] !== '-') continue;
      const family = base.slice(0, index);
      if (hasFamily(family)) return [family, base.slice(index + 1), false];
    }

    return [null, null, false];
  }

  private selectorSuffixFor(spec: UtilitySpec): string | null {
    if (spec.childSelector === true) return '& > * + *';
    return typeof spec.forceSelector === 'string' ? spec.forceSelector : null;
  }

  private declarationsFor(
    spec: UtilitySpec,
    value: string | null,
    negative: boolean,
    arbitrary: boolean,
    modifier: string | null,
  ): Record<string, string> | null {
    if (spec.special === 'container') return value === '' ? { width: '100%' } : null;
    if (negative && spec.negative !== true) return null;

    const resolved = this.resolveValue(spec, value ?? '', negative, arbitrary, modifier);
    if (resolved === null) return null;
    let [css, extra] = resolved;

    if (typeof spec.wrap === 'string' && css !== '') css = spec.wrap.replace('{value}', css);

    if (spec.gradientStop) return this.gradientStopDeclarations(spec.gradientStop, css);

    const declarations: Record<string, string> = {};
    if (spec.compose && COMPOSE_GROUPS[spec.compose]) {
      for (const variable of spec.composeVar ?? []) declarations[variable] = css;
      const group = COMPOSE_GROUPS[spec.compose];
      declarations[group.property] = group.template;
      return { ...declarations, ...extra };
    }

    // An empty main value means the resolved value chose its own property
    // (see backgroundArbitrary) and carries it in the paired declarations.
    if (css !== '') for (const property of spec.css ?? []) declarations[property] = css;
    return { ...declarations, ...extra };
  }

  private gradientStopDeclarations(stop: 'from' | 'via' | 'to', color: string): Record<string, string> {
    const from = 'var(--nc-gradient-from, transparent)';
    const via = 'var(--nc-gradient-via, transparent)';
    const to = 'var(--nc-gradient-to, transparent)';
    if (stop === 'from') return { '--nc-gradient-from': color, '--nc-gradient-stops': `${from}, ${to}` };
    if (stop === 'via') return { '--nc-gradient-via': color, '--nc-gradient-stops': `${from}, ${via}, ${to}` };
    return { '--nc-gradient-to': color };
  }

  private resolveValue(
    spec: UtilitySpec,
    value: string,
    negative: boolean,
    arbitrary: boolean,
    modifier: string | null,
  ): [string, Record<string, string>] | null {
    if (arbitrary) {
      const literal = normalizeArbitrary(value);
      if (literal === null || !this.arbitraryMatches(spec, literal)) return null;
      const kind = spec.kind ?? 'raw';
      if (kind === 'color') return [this.applyOpacity(literal, modifier), {}];
      if (kind === 'url') return backgroundArbitrary(literal);
      if (kind === 'content') return [literal.startsWith('"') ? literal : `"${literal}"`, {}];
      if (kind === 'ring') return [`0 0 0 ${literal} var(--nc-ring-color, currentColor)`, {}];
      return [negative ? negate(literal) : literal, {}];
    }

    const keywords = spec.keywords ?? {};
    if (value !== '' && Object.prototype.hasOwnProperty.call(keywords, value)) return [keywords[value], {}];

    if (value === '') {
      if (typeof spec.bare === 'string') return [spec.bare, {}];
      if (spec.bareTheme === true) {
        const variable = `--${spec.namespace ?? ''}`;
        return this.theme.has(variable) ? [`var(${variable})`, {}] : null;
      }
      return null;
    }

    switch (spec.kind ?? 'raw') {
      case 'spacing': return this.resolveSpacing(spec, value, negative);
      case 'color': return this.resolveColor(value, modifier);
      case 'theme': return this.resolveTheme(spec, value, modifier);
      case 'themeOrSpacing': return this.resolveTheme(spec, value, modifier) ?? this.resolveSpacing(spec, value, negative);
      case 'px': return isInteger(value) ? [`${negative ? '-' : ''}${value}px`, {}] : null;
      case 'percent': return isNumeric(value) ? [`${negative ? '-' : ''}${value}%`, {}] : null;
      case 'degree': return isNumeric(value) ? [`${negative ? '-' : ''}${value}deg`, {}] : null;
      case 'ms': return isInteger(value) ? [`${value}ms`, {}] : null;
      case 'number': return isNumeric(value) ? [`${negative ? '-' : ''}${value}`, {}] : null;
      case 'integer': return isInteger(value) ? [`${negative ? '-' : ''}${value}`, {}] : null;
      case 'span': return isInteger(value) ? [`span ${value} / span ${value}`, {}] : null;
      case 'gridTemplate': return isInteger(value) ? [`repeat(${value}, minmax(0, 1fr))`, {}] : null;
      case 'ratio': return this.resolveRatio(spec, value);
      case 'ring': return isInteger(value) ? [`0 0 0 ${value}px var(--nc-ring-color, currentColor)`, {}] : null;
      default: return null;
    }
  }

  private resolveSpacing(spec: UtilitySpec, value: string, negative: boolean): [string, Record<string, string>] | null {
    const fraction = /^(\d+)\/(\d+)$/.exec(value);
    if (spec.fractions === true && fraction && Number(fraction[2]) !== 0) {
      const percentage = (Number(fraction[1]) / Number(fraction[2])) * 100;
      return [`${negative ? '-' : ''}${trimNumber(percentage)}%`, {}];
    }
    if (spec.containers === true && this.theme.has(`--container-${value}`)) {
      return [`var(--container-${value})`, {}];
    }
    if (!isNumeric(value)) return null;
    if (Number(value) === 0) return ['0px', {}];
    return [`calc(var(--spacing) * ${negative ? '-' : ''}${value})`, {}];
  }

  private resolveColor(value: string, modifier: string | null): [string, Record<string, string>] | null {
    const literal = value === 'transparent' ? 'transparent'
      : value === 'current' ? 'currentColor'
      : value === 'inherit' ? 'inherit'
      : null;
    if (literal !== null) return [literal, {}];
    if (!this.theme.has(`--color-${value}`)) return null;
    return [this.applyOpacity(`var(--color-${value})`, modifier), {}];
  }

  private resolveTheme(spec: UtilitySpec, value: string, modifier: string | null): [string, Record<string, string>] | null {
    if (typeof spec.namespace !== 'string') return null;
    const variable = `--${spec.namespace}-${value}`;
    if (!this.theme.has(variable)) return null;

    const extra: Record<string, string> = {};
    if (spec.lineHeight === true) {
      if (modifier !== null) {
        const paired = this.resolveLineHeightModifier(modifier);
        if (paired !== null) extra['line-height'] = paired;
      } else if (this.theme.has(`${variable}--line-height`)) {
        extra['line-height'] = `var(${variable}--line-height)`;
      }
    }
    return [`var(${variable})`, extra];
  }

  private resolveLineHeightModifier(modifier: string): string | null {
    if (this.theme.has(`--leading-${modifier}`)) return `var(--leading-${modifier})`;
    if (isNumeric(modifier)) return `calc(var(--spacing) * ${modifier})`;
    return null;
  }

  private resolveRatio(spec: UtilitySpec, value: string): [string, Record<string, string>] | null {
    if (typeof spec.namespace === 'string' && this.theme.has(`--${spec.namespace}-${value}`)) {
      return [`var(--${spec.namespace}-${value})`, {}];
    }
    const match = /^(\d+)\/(\d+)$/.exec(value);
    return match ? [`${match[1]} / ${match[2]}`, {}] : null;
  }

  private applyOpacity(color: string, modifier: string | null): string {
    if (modifier === null || !isNumeric(modifier)) return color;
    return `color-mix(in oklab, ${color} ${modifier}%, transparent)`;
  }

  private arbitraryMatches(spec: UtilitySpec, value: string): boolean {
    const expected = spec.arbitrary;
    if (!expected) return false;
    if (expected === 'any' || value.startsWith('var(')) return true;
    const isColour = looksLikeColor(value);
    if (expected === 'color') return isColour;
    if (expected === 'length') return !isColour && /^-?(?:\d|\.|calc\(|min\(|max\(|clamp\(|auto$|100%$)/i.test(value);
    if (expected === 'number') return !isColour && /^-?(?:\d+\.?\d*|\.\d+)$/.test(value);
    return false;
  }
}
