/**
 * The translation engine: dictionary lookup, `:param` interpolation, plural
 * selection and the behaviour for keys that are missing.
 *
 * Deliberately free of Vite and React so the same code runs in the
 * `node --test` suite and in the i18n check script.
 */

/**
 * A plural entry names one form per CLDR category; `other` is mandatory and
 * is what every category falls back to. The form is chosen with
 * `Intl.PluralRules` from the `count` parameter.
 */
export interface PluralForms {
  zero?: string;
  one?: string;
  two?: string;
  few?: string;
  many?: string;
  other: string;
}

export type DictionaryValue = string | PluralForms;
export type Dictionary = Record<string, DictionaryValue>;
export type TranslationParams = Record<string, string | number | boolean | null | undefined>;

export const PLURAL_CATEGORIES = ['zero', 'one', 'two', 'few', 'many', 'other'] as const;

export function isPluralForms(value: unknown): value is PluralForms {
  return typeof value === 'object' && value !== null && typeof (value as PluralForms).other === 'string';
}

/** What happened when a key was resolved — reported to the missing-key hook. */
export type LookupOutcome =
  | { kind: 'hit' }
  | { kind: 'fallback'; locale: string; fallbackLocale: string }
  | { kind: 'missing'; locale: string };

export interface EngineOptions {
  /** Called for keys that were not found in the requested locale. */
  onMissing?: (key: string, outcome: Exclude<LookupOutcome, { kind: 'hit' }>) => void;
}

const pluralRules = new Map<string, Intl.PluralRules>();

function rulesFor(locale: string): Intl.PluralRules {
  let rules = pluralRules.get(locale);
  if (!rules) {
    try {
      rules = new Intl.PluralRules(locale);
    } catch {
      rules = new Intl.PluralRules('en');
    }
    pluralRules.set(locale, rules);
  }
  return rules;
}

/** The plural form for a count; falls back category by category to `other`. */
export function selectPlural(forms: PluralForms, count: number, locale: string): string {
  if (count === 0 && forms.zero !== undefined) return forms.zero;
  const category = rulesFor(locale).select(count);
  return forms[category] ?? forms.other;
}

/**
 * `:name` placeholders. Longer names are replaced first so `:total` is never
 * mangled by `:to`. Empty parameter sets return the string untouched.
 */
export function interpolate(template: string, params: TranslationParams): string {
  const entries = Object.entries(params).filter(([, value]) => value !== undefined && value !== null);
  if (entries.length === 0) return template;
  entries.sort((a, b) => b[0].length - a[0].length);
  let result = template;
  for (const [name, value] of entries) {
    result = result.split(':' + name).join(String(value));
  }
  return result;
}

/** `:app` as a whole word — never the start of another placeholder such as `:approval`. */
const APP_PLACEHOLDER = /:app(?![A-Za-z0-9_])/g;

/**
 * The installation's name where a sentence says `:app` ("Search :app" →
 * "Search Nasty HQ"); a caller that passes `app` itself has already filled it.
 */
export function fillAppName(text: string, name: string): string {
  return text.includes(':app') ? text.replace(APP_PLACEHOLDER, name) : text;
}

/**
 * What the user sees for a key nobody translated — the last segment as words,
 * never the raw dotted key: `web.builder.add_element` → "Add element".
 */
export function humanizeKey(key: string): string {
  const segment = key.split('.').pop() ?? key;
  const words = segment.replace(/[_-]+/g, ' ').replace(/([a-z])([A-Z])/g, '$1 $2').trim();
  return words.charAt(0).toUpperCase() + words.slice(1);
}

export function createTranslator(
  dictionaries: Record<string, Dictionary>,
  fallbackLocale: string,
  options: EngineOptions = {},
) {
  const lookup = (key: string, locale: string): { value: DictionaryValue | null; outcome: LookupOutcome } => {
    const current = dictionaries[locale]?.[key];
    if (current !== undefined) return { value: current, outcome: { kind: 'hit' } };
    if (locale !== fallbackLocale) {
      const fallback = dictionaries[fallbackLocale]?.[key];
      if (fallback !== undefined) return { value: fallback, outcome: { kind: 'fallback', locale, fallbackLocale } };
    }
    return { value: null, outcome: { kind: 'missing', locale } };
  };

  const has = (key: string, locale: string): boolean =>
    dictionaries[locale]?.[key] !== undefined || dictionaries[fallbackLocale]?.[key] !== undefined;

  const translate = (key: string, params: TranslationParams, locale: string): string => {
    const { value, outcome } = lookup(key, locale);
    if (outcome.kind !== 'hit') options.onMissing?.(key, outcome);

    if (value === null) return interpolate(humanizeKey(key), params);

    const count = typeof params.count === 'number' ? params.count : undefined;
    const template = isPluralForms(value)
      ? selectPlural(value, count ?? 1, locale)
      : value;

    return interpolate(template, params);
  };

  return { translate, has };
}
