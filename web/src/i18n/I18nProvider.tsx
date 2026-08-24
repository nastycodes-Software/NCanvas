import {
  createContext,
  useCallback,
  useContext,
  useMemo,
  type ReactNode,
} from 'react';
import {
  DEFAULT_LOCALE,
  FALLBACK_LOCALE,
  SUPPORTED_LOCALES,
  shownLocale,
  translate,
  type Locale,
  type TranslationKey,
  type TranslationParams,
} from './translations';
import { formatterFor, type Formatter } from './format';
import { errorMessage, type ErrorMessageOptions } from './errors';

/**
 * Translate a key, optionally with `:param` replacements. A `count`
 * parameter selects the plural form of a plural entry.
 */
export type TranslateFn = (key: TranslationKey, params?: TranslationParams) => string;

interface I18nContextValue {
  locale: Locale;
  t: TranslateFn;
}

const I18nContext = createContext<I18nContextValue | undefined>(undefined);

export function I18nProvider({ children }: { children: ReactNode }) {
  // The language of the WordPress account, loaded in main.tsx before anything renders.
  const locale = shownLocale();
  const t = useCallback<TranslateFn>((key, params) => translate(key, params ?? {}, locale), [locale]);
  const value = useMemo(() => ({ locale, t }), [locale, t]);

  return (
    <I18nContext.Provider value={value}>
      {children}
    </I18nContext.Provider>
  );
}

export function useTranslation() {
  const ctx = useContext(I18nContext);
  if (!ctx) throw new Error('useTranslation must be used within I18nProvider');
  return ctx;
}

/**
 * The sentence for a failed request, translated by its error code or status
 * — for a toast, a form banner or an error state.
 */
export function useErrorMessage(): (error: unknown, options?: ErrorMessageOptions) => string {
  const { t } = useTranslation();
  return useCallback((error: unknown, options?: ErrorMessageOptions) => errorMessage(error, t, options), [t]);
}

/** Dates, numbers, money and sizes in the interface language. */
export function useFormat(): Formatter {
  const { locale } = useTranslation();
  return useMemo(() => formatterFor(locale), [locale]);
}

export { DEFAULT_LOCALE, FALLBACK_LOCALE, SUPPORTED_LOCALES };
export type { Locale, TranslationKey, TranslationParams };
