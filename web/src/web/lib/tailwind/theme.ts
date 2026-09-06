/** Builder-side mirror of `src/Tailwind/TailwindTheme.php`. */
import themeJson from '../../../../../plugin/resources/tailwind/theme.json';

const base = themeJson as unknown as {
  version: number;
  tailwindVersion: string;
  namespaces: Record<string, { label: string; category: string; valueType: string; singleton?: boolean }>;
  semanticOrder: string[];
  defaults: Record<string, string>;
  semantic: Record<string, string>;
  semanticDark: Record<string, string>;
  keyframes: Record<string, string>;
};

export const THEME_NAMESPACES = base.namespaces;
export const SEMANTIC_ORDER = base.semanticOrder;
export const TAILWIND_VERSION = base.tailwindVersion;

const UNSAFE_VALUE = /[;{}<>\\]|@import|javascript:|expression\s*\(|url\s*\(/i;
const SAFE_NAME = /^--[a-z0-9]+(?:-[a-z0-9]+)*$/i;

function sanitize(values: Record<string, string | number>): Record<string, string> {
  const safe: Record<string, string> = {};
  for (const [name, value] of Object.entries(values ?? {})) {
    if (!SAFE_NAME.test(name)) continue;
    if (typeof value !== 'string' && typeof value !== 'number') continue;
    const text = String(value).trim();
    if (!text || text.length > 500 || UNSAFE_VALUE.test(text)) continue;
    safe[name] = text;
  }
  return safe;
}

export class TailwindTheme {
  readonly variables: Record<string, string>;
  readonly dark: Record<string, string>;
  /** Tailwind's own `@keyframes` (name -> minified body), in its order; not authorable. */
  readonly keyframes: Record<string, string> = base.keyframes ?? {};

  private constructor(variables: Record<string, string>, dark: Record<string, string>) {
    this.variables = variables;
    this.dark = dark;
  }

  static default(): TailwindTheme {
    return TailwindTheme.fromOverrides({}, {});
  }

  static fromOverrides(
    overrides: Record<string, string | number> = {},
    darkOverrides: Record<string, string | number> = {},
  ): TailwindTheme {
    return new TailwindTheme(
      { ...base.defaults, ...base.semantic, ...sanitize(overrides) },
      { ...base.semanticDark, ...sanitize(darkOverrides) },
    );
  }

  has(variable: string): boolean {
    return Object.prototype.hasOwnProperty.call(this.variables, variable);
  }

  value(variable: string): string | null {
    return this.variables[variable] ?? null;
  }

  /** Names inside a namespace, e.g. `color` -> ['primary', 'red-500', …]. */
  namesIn(namespace: string): string[] {
    const prefix = `--${namespace}-`;
    const names: string[] = [];
    for (const variable of Object.keys(this.variables)) {
      if (!variable.startsWith(prefix)) continue;
      const name = variable.slice(prefix.length);
      if (name.includes('--')) continue;
      names.push(name);
    }
    return names.sort((a, b) => a.localeCompare(b, undefined, { numeric: true }));
  }

  breakpointPx(name: string): number | null {
    const raw = this.variables[`--breakpoint-${name}`];
    if (!raw) return null;
    const match = /^(-?\d+(?:\.\d+)?)(rem|px|em)?$/.exec(raw.trim());
    if (!match) return null;
    const value = Number(match[1]);
    return (match[2] ?? 'px') === 'px' ? value : value * 16;
  }

  toCss(): string {
    const root = Object.entries(this.variables).map(([name, value]) => `${name}:${value}`);
    let css = `:root,:host{${root.join(';')}}`;
    if (Object.keys(this.dark).length > 0) {
      const dark = Object.entries(this.dark).map(([name, value]) => `${name}:${value}`);
      css += `.dark{${dark.join(';')}}`;
    }
    return css;
  }
}
