/**
 * What to tell the user when a request failed.
 *
 * The API answers with a stable `error_code` next to its message. A code
 * with its own translation here (`errors.limit_reached`, `errors.login_locked`)
 * wins, because the interface can say it better than a sentence from the
 * server. Otherwise the server's message is what the person reads: it was
 * written in the request's language (see `X-Locale` in lib/api.ts and
 * `UserFacingException` on the server). Only the statuses that stand for a
 * session or permission problem — and a failed server — get the interface's
 * own wording regardless, since their server messages are technical.
 */
import { ApiError } from '@/lib/api';
import type { TranslateFn } from './I18nProvider';
import { FALLBACK_LOCALE, hasTranslation } from './translations';

const STATUS_KEYS: Record<number, string> = {
  401: 'errors.unauthenticated',
  403: 'errors.forbidden',
  404: 'errors.not_found',
  408: 'errors.timeout',
  429: 'errors.rate_limited',
};

/** Statuses whose server message is technical; the interface says these itself. */
const INTERFACE_WORDED = new Set([401, 403, 408, 429]);

/**
 * The codes a status carries when the server named nothing more specific.
 * Their translation is a generic sentence, so a server message beats it.
 */
const GENERIC_CODES = new Set([
  'NOT_FOUND', 'CONFLICT', 'BAD_REQUEST', 'REQUEST_FAILED', 'INTERNAL_ERROR', 'VALIDATION_FAILED', 'VALIDATION_ERROR',
  'WEB_REQUEST_FAILED', 'WEB_ERROR', 'OFFICE_REQUEST_FAILED', 'OFFICE_ERROR', 'OFFICE_CALENDAR_REQUEST_FAILED', 'OFFICE_CALENDAR_ERROR',
  'OFFICE_MAIL_REQUEST_FAILED', 'OFFICE_MAIL_ERROR', 'PLATFORM_ERROR',
]);

function detailParams(details: unknown): Record<string, string | number> {
  if (!details || typeof details !== 'object') return {};
  const params: Record<string, string | number> = {};
  for (const [key, value] of Object.entries(details as Record<string, unknown>)) {
    if (typeof value === 'string' || typeof value === 'number') params[key] = value;
  }
  return params;
}

/** Field errors as the validator sends them: `{ field: "message" | ["message"] }`. */
export function fieldErrors(error: unknown): Record<string, string> {
  if (!(error instanceof ApiError) || !error.details || typeof error.details !== 'object' || Array.isArray(error.details)) return {};
  const out: Record<string, string> = {};
  for (const [field, value] of Object.entries(error.details as Record<string, unknown>)) {
    if (typeof value === 'string') out[field] = value;
    else if (Array.isArray(value) && typeof value[0] === 'string') out[field] = value[0];
  }
  return out;
}

/** The first message of a validator-shaped detail (`{ field: ["message"] }`), if any. */
function firstListFieldError(details: unknown): string | undefined {
  if (!details || typeof details !== 'object' || Array.isArray(details)) return undefined;
  for (const value of Object.values(details as Record<string, unknown>)) {
    if (Array.isArray(value) && typeof value[0] === 'string' && value[0] !== '') return value[0];
  }
  return undefined;
}

export interface ErrorMessageOptions {
  /** The key shown when nothing better is known (default `common.error`). */
  fallback?: string;
  /** Prefer the server's message over the generic status text. */
  preferMessage?: boolean;
}

/**
 * The translated text for a failed request, an offline network, or any
 * thrown value.
 */
export function errorMessage(error: unknown, t: TranslateFn, options: ErrorMessageOptions = {}): string {
  const fallback = options.fallback ?? 'common.error';
  const isGenericMessage = (message: string) => /^(Request|Download) failed \(\d+\)$/.test(message);

  if (error instanceof ApiError) {
    const code = error.code?.toUpperCase() ?? '';
    const params = detailParams(error.details);
    const message = error.message && !isGenericMessage(error.message) ? error.message : '';

    // A validation refusal is about one field; the field's own text (written
    // by the server in the request's language) beats any generic sentence.
    // The validator sends every field as a list of messages. A refusal the
    // server words itself (UserFacingException::invalid) carries its
    // placeholder values as scalar details — `{field: "vat_id"}` — which are
    // not messages, so its already translated sentence wins over them.
    if (error.status === 422 || /VALIDATION/.test(code)) {
      const listField = firstListFieldError(error.details);
      if (listField) return listField;
      if (message) return message;
      const firstField = Object.values(fieldErrors(error))[0];
      return firstField ?? t('errors.validation_failed');
    }

    // Too many requests: say how long to wait when the server said it.
    if (error.status === 429 && error.retryAfter !== undefined && error.retryAfter > 0) {
      return t('errors.rate_limited_retry', { seconds: error.retryAfter });
    }

    if (code) {
      const codeKey = `errors.${code.toLowerCase()}`;
      // Parity between locales is enforced by i18n:check, so the fallback
      // locale answers whether a code has a translation at all.
      if (hasTranslation(codeKey, FALLBACK_LOCALE) && (!message || !GENERIC_CODES.has(code))) return t(codeKey, params);
    }

    if (error.status >= 500) return t('errors.server');

    const statusKey = STATUS_KEYS[error.status];
    if (statusKey && (INTERFACE_WORDED.has(error.status) || !message) && !options.preferMessage) return t(statusKey);

    return message || (statusKey ? t(statusKey) : t(fallback));
  }

  if (error instanceof TypeError && /fetch|network/i.test(error.message)) return t('errors.network');
  if (error instanceof Error && error.message) return error.message;
  return t(fallback);
}

// i18n-uses: errors.*
