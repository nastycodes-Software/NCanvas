/**
 * Builder-side mirror of `WebThemeDefinition::toTailwindTheme()`.
 *
 * Projects a stored NCanvas theme onto the Tailwind `@theme` namespaces so
 * `bg-primary`, `rounded-lg` and `text-xl` resolve in the builder exactly as
 * they do on the published page. Tokens are emitted twice — once under their
 * Tailwind namespace, once under the legacy `--nc-*` name — so documents that
 * still reference the old variable keep rendering.
 */
import type { ThemeDefinition, ThemeCssValue } from '../theme';
import { TailwindTheme } from './theme';

const NAMESPACE_BY_TYPE: Record<string, string | null> = {
  color: 'color',
  spacing: null, // Tailwind's spacing namespace is a single value, not a scale of names.
  sizing: 'container',
  font_family: 'font',
  font_weight: 'font-weight',
  font_size: 'text',
  line_height: 'leading',
  letter_spacing: 'tracking',
  radius: 'radius',
  shadow: 'shadow',
};

function variableSuffix(name: string): string {
  return name.toLowerCase().replace(/[._]/g, '-');
}

/** Follow token references to a literal CSS value. */
function resolveValue(definition: ThemeDefinition, name: string, depth = 0): string | null {
  const token = definition.tokens?.[name];
  if (!token || depth > 10) return null;
  const value: ThemeCssValue = token.value;
  if (value && typeof value === 'object' && typeof (value as { token?: string }).token === 'string') {
    return resolveValue(definition, (value as { token: string }).token, depth + 1);
  }
  return typeof value === 'string' || typeof value === 'number' ? String(value) : null;
}

function tailwindVariable(type: string, name: string): string | null {
  // `effect` tokens are only namespaced when their name says which Tailwind
  // namespace they belong to, e.g. `ease.out` -> `--ease-out`.
  if (type === 'effect') {
    return name.startsWith('ease.') || name.startsWith('ease-')
      ? `--ease-${variableSuffix(name).slice(5)}`
      : null;
  }

  const namespace = NAMESPACE_BY_TYPE[type];
  if (!namespace) return null;

  let suffix = variableSuffix(name);
  for (const prefix of [`${namespace}-`, 'color-', 'font-', 'radii-', 'shadow-', 'spacing-', 'sizing-']) {
    if (suffix.startsWith(prefix)) {
      suffix = suffix.slice(prefix.length);
      break;
    }
  }
  return suffix ? `--${namespace}-${suffix}` : null;
}

export function themeToTailwind(definition: ThemeDefinition | null | undefined): TailwindTheme {
  if (!definition) return TailwindTheme.default();

  const overrides: Record<string, string> = {};
  for (const [name, token] of Object.entries(definition.tokens ?? {})) {
    const value = resolveValue(definition, name);
    if (value === null) continue;
    overrides[`--nc-${variableSuffix(name)}`] = value;
    const namespaced = tailwindVariable(token.type, name);
    if (namespaced) overrides[namespaced] = value;
  }

  // NCanvas's authoring devices are Tailwind breakpoints, so the theme's
  // breakpoints drive `md:` / `lg:` directly instead of a parallel model.
  const breakpoints = definition.breakpoints ?? {};
  if (typeof breakpoints.mobile === 'number') overrides['--breakpoint-md'] = `${breakpoints.mobile + 1}px`;
  if (typeof breakpoints.tablet === 'number') overrides['--breakpoint-lg'] = `${breakpoints.tablet + 1}px`;
  for (const [name, width] of Object.entries(breakpoints)) {
    if (name !== 'mobile' && name !== 'tablet' && typeof width === 'number') {
      overrides[`--breakpoint-${variableSuffix(name)}`] = `${width}px`;
    }
  }

  // Dark-mode values are the same variables re-pointed inside `.dark`, exactly
  // as WebThemeDefinition::toTailwindTheme() emits them.
  const dark: Record<string, string> = {};
  for (const [name, token] of Object.entries(definition.modes?.dark?.tokens ?? {})) {
    const base = definition.tokens?.[name];
    if (!base) continue;
    const value: ThemeCssValue = token.value;
    const literal = value && typeof value === 'object' && typeof (value as { token?: string }).token === 'string'
      ? resolveValue(definition, (value as { token: string }).token)
      : typeof value === 'string' || typeof value === 'number' ? String(value) : null;
    if (literal === null) continue;
    dark[`--nc-${variableSuffix(name)}`] = literal;
    const namespaced = tailwindVariable(base.type, name);
    if (namespaced) dark[namespaced] = literal;
  }

  return TailwindTheme.fromOverrides(overrides, dark);
}
