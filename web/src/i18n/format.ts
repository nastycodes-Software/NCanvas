/**
 * Locale-aware formatting for everything a screen prints besides words:
 * dates, times, "3 hours ago", numbers, money, percentages, file sizes and
 * durations.
 *
 * Every formatter is bound to the interface language, never to whatever the
 * browser happens to be set to — a German screen with `Sep 15, 2026` and
 * `1,234.5` reads as unfinished. Components get a bound instance through
 * `useFormat()`; plain functions take the locale explicitly so the same
 * code runs in tests and in the check scripts.
 */

/** BCP 47 tags behind the two-letter interface locales. */
const REGIONAL: Record<string, string> = {
  de: 'de-DE',
  en: 'en-US',
};

export function regionalTag(locale: string): string {
  return REGIONAL[locale] ?? locale;
}

export type DateInput = string | number | Date | null | undefined;

/**
 * Parses what the API hands out. A bare calendar day (`2026-09-15`) is a
 * day, not midnight UTC: parsing it as local noon keeps it on the day the
 * user typed whatever their timezone.
 */
export function parseDate(input: DateInput): Date | null {
  if (input === null || input === undefined || input === '') return null;
  if (input instanceof Date) return Number.isNaN(input.getTime()) ? null : input;
  if (typeof input === 'string' && /^\d{4}-\d{2}-\d{2}$/.test(input)) {
    const date = new Date(`${input}T12:00:00`);
    return Number.isNaN(date.getTime()) ? null : date;
  }
  const date = new Date(input);
  return Number.isNaN(date.getTime()) ? null : date;
}

export interface Formatter {
  readonly locale: string;
  /** `15.09.2026` / `Sep 15, 2026` */
  date: (input: DateInput, options?: Intl.DateTimeFormatOptions) => string;
  /** `15. Sept.` / `Sep 15` — for dense lists where the year is implied. */
  shortDate: (input: DateInput) => string;
  /** `15.09.2026, 14:05` / `Sep 15, 2026, 2:05 PM` */
  dateTime: (input: DateInput, options?: Intl.DateTimeFormatOptions) => string;
  /** `14:05` / `2:05 PM` */
  time: (input: DateInput, options?: Intl.DateTimeFormatOptions) => string;
  /** `vor 3 Stunden` / `3 hours ago`; the date once it is older than `absoluteAfterDays`. */
  relative: (input: DateInput, options?: { now?: number; absoluteAfterDays?: number | null }) => string;
  /** `September 2026` */
  monthYear: (input: DateInput) => string;
  /** Localised weekday names, Monday first. */
  weekdays: (style?: 'short' | 'long' | 'narrow') => string[];
  /** `1.234,5` / `1,234.5` */
  number: (value: number | null | undefined, options?: Intl.NumberFormatOptions) => string;
  /** `12 %` / `12%` from a fraction (0.12) or, with `{ ofHundred: true }`, from 12. */
  percent: (value: number | null | undefined, options?: { ofHundred?: boolean; digits?: number }) => string;
  /** `12,50 €` / `€12.50` from an amount in major units. */
  currency: (amount: number | null | undefined, currency?: string, options?: Intl.NumberFormatOptions) => string;
  /** `12,50 €` from an integer amount in minor units (cents). */
  currencyMinor: (minorUnits: number | null | undefined, currency?: string) => string;
  /** `1,5 MB` / `1.5 MB` */
  bytes: (bytes: number | null | undefined) => string;
  /** `1 h 30 min` from minutes, `—` for nothing. */
  minutes: (minutes: number | null | undefined, empty?: string) => string;
  /** `1,2 s` / `340 ms` from milliseconds. */
  milliseconds: (ms: number | null | undefined) => string;
  /** `A, B und C` / `A, B, and C` */
  list: (items: string[], type?: 'conjunction' | 'disjunction' | 'unit') => string;
}

export const EMPTY = '—';

export function createFormatter(locale: string): Formatter {
  const tag = regionalTag(locale);
  const cache = new Map<string, Intl.DateTimeFormat>();
  const dateFormat = (options: Intl.DateTimeFormatOptions): Intl.DateTimeFormat => {
    const key = JSON.stringify(options);
    let format = cache.get(key);
    if (!format) {
      format = new Intl.DateTimeFormat(tag, options);
      cache.set(key, format);
    }
    return format;
  };
  const relativeFormat = new Intl.RelativeTimeFormat(tag, { numeric: 'auto' });
  const numberFormat = (options?: Intl.NumberFormatOptions) => new Intl.NumberFormat(tag, options);

  const DATE: Intl.DateTimeFormatOptions = { dateStyle: 'medium' };
  const DATE_TIME: Intl.DateTimeFormatOptions = { dateStyle: 'medium', timeStyle: 'short' };
  const TIME: Intl.DateTimeFormatOptions = { timeStyle: 'short' };

  const date: Formatter['date'] = (input, options = DATE) => {
    const parsed = parseDate(input);
    return parsed ? dateFormat(options).format(parsed) : EMPTY;
  };

  const relative: Formatter['relative'] = (input, options = {}) => {
    const parsed = parseDate(input);
    if (!parsed) return EMPTY;
    const now = options.now ?? Date.now();
    const seconds = Math.round((parsed.getTime() - now) / 1000);
    const absolute = Math.abs(seconds);
    const limitDays = options.absoluteAfterDays === undefined ? 7 : options.absoluteAfterDays;
    if (limitDays !== null && absolute >= limitDays * 86400) return date(parsed);
    if (absolute < 45) return relativeFormat.format(0, 'second');
    if (absolute < 3600) return relativeFormat.format(Math.round(seconds / 60), 'minute');
    if (absolute < 86400) return relativeFormat.format(Math.round(seconds / 3600), 'hour');
    if (absolute < 86400 * 30) return relativeFormat.format(Math.round(seconds / 86400), 'day');
    if (absolute < 86400 * 365) return relativeFormat.format(Math.round(seconds / (86400 * 30)), 'month');
    return relativeFormat.format(Math.round(seconds / (86400 * 365)), 'year');
  };

  return {
    locale,
    date,
    shortDate: (input) => date(input, { month: 'short', day: 'numeric' }),
    dateTime: (input, options = DATE_TIME) => date(input, options),
    time: (input, options = TIME) => date(input, options),
    relative,
    monthYear: (input) => date(input, { month: 'long', year: 'numeric' }),
    weekdays: (style = 'short') => {
      const format = dateFormat({ weekday: style });
      // 2024-01-01 is a Monday.
      return Array.from({ length: 7 }, (_, index) => format.format(new Date(2024, 0, 1 + index)));
    },
    number: (value, options) => (value === null || value === undefined || Number.isNaN(value) ? EMPTY : numberFormat(options).format(value)),
    percent: (value, options = {}) => {
      if (value === null || value === undefined || Number.isNaN(value)) return EMPTY;
      const fraction = options.ofHundred ? value / 100 : value;
      return numberFormat({ style: 'percent', maximumFractionDigits: options.digits ?? 0 }).format(fraction);
    },
    currency: (amount, currency = 'EUR', options) =>
      amount === null || amount === undefined || Number.isNaN(amount)
        ? EMPTY
        : numberFormat({ style: 'currency', currency, ...options }).format(amount),
    currencyMinor: (minorUnits, currency = 'EUR') =>
      minorUnits === null || minorUnits === undefined || Number.isNaN(minorUnits)
        ? EMPTY
        : numberFormat({ style: 'currency', currency }).format(minorUnits / 100),
    bytes: (bytes) => {
      if (bytes === null || bytes === undefined || Number.isNaN(bytes)) return EMPTY;
      if (bytes < 1024) return numberFormat({ style: 'unit', unit: 'byte', unitDisplay: 'short', maximumFractionDigits: 0 }).format(bytes);
      const units = ['kilobyte', 'megabyte', 'gigabyte', 'terabyte'] as const;
      let value = bytes / 1024;
      let index = 0;
      while (value >= 1024 && index < units.length - 1) {
        value /= 1024;
        index += 1;
      }
      return numberFormat({ style: 'unit', unit: units[index], unitDisplay: 'short', maximumFractionDigits: value < 10 ? 1 : 0 }).format(value);
    },
    minutes: (minutes, empty = EMPTY) => {
      if (minutes === null || minutes === undefined || minutes === 0) return empty;
      const hours = Math.floor(minutes / 60);
      const rest = minutes % 60;
      const hourText = numberFormat({ style: 'unit', unit: 'hour', unitDisplay: 'short' }).format(hours);
      const minuteText = numberFormat({ style: 'unit', unit: 'minute', unitDisplay: 'short' }).format(rest);
      if (hours === 0) return minuteText;
      if (rest === 0) return hourText;
      return `${hourText} ${minuteText}`;
    },
    milliseconds: (ms) => {
      if (ms === null || ms === undefined || Number.isNaN(ms)) return EMPTY;
      if (ms < 1000) return numberFormat({ style: 'unit', unit: 'millisecond', unitDisplay: 'short', maximumFractionDigits: 0 }).format(ms);
      if (ms < 60_000) return numberFormat({ style: 'unit', unit: 'second', unitDisplay: 'short', maximumFractionDigits: 1 }).format(ms / 1000);
      const totalMinutes = Math.floor(ms / 60_000);
      const seconds = Math.round((ms % 60_000) / 1000);
      const minuteText = numberFormat({ style: 'unit', unit: 'minute', unitDisplay: 'short' }).format(totalMinutes);
      return seconds > 0
        ? `${minuteText} ${numberFormat({ style: 'unit', unit: 'second', unitDisplay: 'short' }).format(seconds)}`
        : minuteText;
    },
    list: (items, type = 'conjunction') => new Intl.ListFormat(tag, { style: 'long', type }).format(items),
  };
}

const formatters = new Map<string, Formatter>();

/** A shared formatter per locale — components go through `useFormat()`. */
export function formatterFor(locale: string): Formatter {
  let formatter = formatters.get(locale);
  if (!formatter) {
    formatter = createFormatter(locale);
    formatters.set(locale, formatter);
  }
  return formatter;
}
