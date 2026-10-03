/**
 * Presentation of the managed form renderer, for TypeScript surfaces.
 *
 * The TypeScript mirror of `NCanvas\Engine\Tailwind\FormClasses`: both
 * read `resources/tailwind/forms.json`, so the interactive preview and the
 * published page are styled from one definition rather than agreeing by hand.
 *
 * The `nc-form-*` class names carry no styling of their own — they are
 * behavioural and theming hooks that pair with `data-part`. Anything that
 * renders a form must therefore emit the part classes as well, or it renders
 * unstyled markup.
 */
import formsJson from '../../../../../plugin/resources/tailwind/forms.json';
import type { FieldLayout } from './types';

const PARTS: Record<string, string> = (formsJson as unknown as { parts: Record<string, string> }).parts;

/** Tailwind classes for a named form part, e.g. `control` or `stepTitle`. */
export function formPart(part: string): string {
  return PARTS[part] ?? '';
}

/** Several parts at once, joined — the common case at a call site. */
export function formParts(...names: string[]): string {
  return names.map(formPart).filter(Boolean).join(' ');
}

/** Column span for a field width, on the shared six-column field grid. */
export function fieldWidthClasses(width: FieldLayout['width'] | string): string {
  switch (width) {
    case 'half':
      return formPart('fieldHalf');
    case 'third':
      return formPart('fieldThird');
    case 'two-thirds':
    case 'two_thirds':
      return formPart('fieldTwoThirds');
    default:
      return '';
  }
}

/**
 * Every class a rendered form can contain, for the compiler.
 *
 * A form's class surface is finite and known up front, so a rendering surface
 * hands the whole set to the compiler in one step instead of threading a
 * collector through the renderer. Mirrors `FormClasses::allClasses()`.
 */
export function formClassSurface(): string[] {
  const seen = new Set<string>();
  for (const value of Object.values(PARTS)) {
    for (const token of value.trim().split(/\s+/)) {
      if (token) seen.add(token);
    }
  }

  return [...seen];
}

/**
 * The class-name form of an enum value, matching `FormRenderer::token()`.
 *
 * Keeps modifier hooks like `nc-form-field--checkbox-group` identical on both
 * renderers, so a theme rule written against the published page also matches in
 * the Studio.
 */
export function partToken(value: string): string {
  return value.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '') || 'x';
}

/** Joins class fragments, dropping the empty ones a conditional part leaves behind. */
export function cx(...values: Array<string | false | null | undefined>): string {
  return values.filter(Boolean).join(' ');
}
