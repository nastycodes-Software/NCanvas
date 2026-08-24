import type en from './locales/en.json';
import {
  createTranslator,
  fillAppName,
  humanizeKey,
  type Dictionary,
  type LookupOutcome,
  type TranslationParams,
} from './engine';

export const SUPPORTED_LOCALES = ['de', 'en'] as const;
export type Locale = (typeof SUPPORTED_LOCALES)[number];

export const DEFAULT_LOCALE: Locale = 'de';
export const FALLBACK_LOCALE: Locale = 'en';

export type CoreTranslationKey = keyof typeof en;
export type TranslationKey = CoreTranslationKey | (string & {});

export type { TranslationParams, PluralForms, DictionaryValue } from './engine';

const dictionaries: Record<Locale, Dictionary> = { de: {}, en: {} };
const load: Record<Locale, () => Promise<{ default: Dictionary }>> = {
  de: () => import('./locales/de.json') as Promise<{ default: Dictionary }>,
  en: () => import('./locales/en.json') as Promise<{ default: Dictionary }>,
};

let currentLocale: Locale = DEFAULT_LOCALE;

/** The locale the interface is shown in; `activeLocale.ts` exposes it to plain code. */
export function shownLocale(): Locale {
  return currentLocale;
}

/** Show the interface in a language: its texts first, then the switch. */
export async function showLocale(locale: Locale): Promise<boolean> {
  if (Object.keys(dictionaries[locale]).length === 0) Object.assign(dictionaries[locale], (await load[locale]()).default);
  currentLocale = locale;
  return true;
}

/**
 * Missing keys never reach the user as `web.builder.add` — the engine shows
 * the fallback locale or the humanised last segment. But a gap must not go
 * unnoticed either, so during development every miss is logged once and kept
 * on `window.__ncanvasI18n.missing` for inspection.
 */
const reported = new Set<string>();

interface I18nDebugState {
  missing: Record<string, { locale: string; fallback: boolean }>;
}

function reportMissing(key: string, outcome: Exclude<LookupOutcome, { kind: 'hit' }>): void {
  if (!import.meta.env.DEV || typeof window === 'undefined') return;

  const debug = ((window as unknown as { __ncanvasI18n?: I18nDebugState }).__ncanvasI18n ??= { missing: {} });
  debug.missing[key] = { locale: outcome.locale, fallback: outcome.kind === 'fallback' };

  const stamp = `${outcome.locale}:${key}`;
  if (reported.has(stamp)) return;
  reported.add(stamp);

  if (outcome.kind === 'fallback') {
    console.warn(`[i18n] "${key}" has no ${outcome.locale} translation — showing ${outcome.fallbackLocale}.`); // i18n-ignore: developer console output
  } else {
    console.warn(`[i18n] "${key}" is translated in no locale — showing "${humanizeKey(key)}".`); // i18n-ignore: developer console output
  }
}

const engine = createTranslator(dictionaries, FALLBACK_LOCALE, { onMissing: reportMissing });

/**
 * Whether a key is translated — in the language on screen; `i18n:check`
 * keeps the languages complete, so any one answers for all. Lets a
 * caller prefer a dictionary entry over a string that arrived with the
 * data — a module's entitlement label, say — without showing a raw key.
 */
export function hasTranslation(key: string, locale: Locale = currentLocale): boolean {
  return engine.has(key, locale) || engine.has(key, currentLocale);
}

const appName = 'NCanvas';

export function translate(
  key: string,
  params: TranslationParams = {},
  locale: Locale = DEFAULT_LOCALE
): string {
  const text = engine.translate(key, params, locale);
  return params.app === undefined ? fillAppName(text, appName) : text;
}
