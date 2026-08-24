import type { TranslateFn } from './I18nProvider';
import { FALLBACK_LOCALE, hasTranslation, type TranslationParams } from './translations';

/**
 * Registries — navigation tables, option lists, field catalogues — are plain
 * constants built once, so they cannot call `t()`. They carry translation
 * keys where they used to carry English, and the screen translates at render
 * time. Some of them mix keys with values that must stay as they are (a CSS
 * value, a document title read from a file); a value counts as a key only
 * when the dictionaries actually know it, so nothing is guessed.
 */
export function translateIfKey(t: TranslateFn, text: string | null | undefined, params?: TranslationParams): string {
  if (!text) return '';
  return hasTranslation(text, FALLBACK_LOCALE) ? t(text, params) : text;
}
