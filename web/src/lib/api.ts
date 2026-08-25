import { getActiveLocale } from '@/i18n/activeLocale';
import { host, restUrl } from '@/lib/host';

/**
 * The language of the screen travels with every request, so messages the
 * server writes itself — validation, refusals — come back in that language
 * rather than in the account default.
 */
function hostHeaders(): Record<string, string> {
  return { 'X-Locale': getActiveLocale() };
}

export interface ApiEnvelope<T> {
  success: boolean;
  version?: string;
  data?: T;
  error?: string;
  error_code?: string;
  details?: unknown;
  message?: string;
}

export class ApiError extends Error {
  constructor(
    message: string,
    public status: number,
    public code?: string,
    public details?: unknown,
    /** Seconds a refused request (429) asks the client to wait, when the server said so. */
    public retryAfter?: number,
  ) {
    super(message);
    this.name = 'ApiError';
  }
}

/**
 * How long a 429 asks to wait, in seconds: the `Retry-After` header (seconds
 * or an HTTP date) or the envelope's `retry_after`. Undefined when neither
 * says it.
 */
export function retryAfterSeconds(header: string | null | undefined, body?: unknown, now: number = Date.now()): number | undefined {
  const fromBody = body && typeof body === 'object' ? (body as Record<string, unknown>).retry_after : undefined;
  const candidates: unknown[] = [header, fromBody];
  for (const value of candidates) {
    if (typeof value === 'number' && Number.isFinite(value) && value >= 0) return Math.ceil(value);
    if (typeof value !== 'string' || value.trim() === '') continue;
    const text = value.trim();
    if (/^\d+$/.test(text)) return Number(text);
    const date = Date.parse(text);
    if (Number.isFinite(date)) return Math.max(0, Math.ceil((date - now) / 1000));
  }
  return undefined;
}

/** Fetch from the plugin's REST routes; a nonce that ran out while the screen stayed open is renewed once. */
export async function send(path: string, options: RequestInit): Promise<Response> {
  // WordPress answers in the language of the site unless it is asked for the person's.
  const url = restUrl(`${path}${path.includes('?') ? '&' : '?'}_locale=user`);
  const go = () => fetch(url, { credentials: 'same-origin', ...options, headers: { ...(options.headers as Record<string, string>), 'X-WP-Nonce': host.nonce } });
  const res = await go();
  if (res.status !== 403 || !(await res.clone().text()).includes('rest_cookie_invalid_nonce')) return res;
  const nonce = await fetch(`${host.admin}admin-ajax.php?action=rest-nonce`, { credentials: 'same-origin' }).then((r) => (r.ok ? r.text() : ''));
  if (!/^[a-f0-9]{8,12}$/.test(nonce)) return res;
  host.nonce = nonce;
  return go();
}

async function request<T>(path: string, options: RequestInit = {}): Promise<T> {
  const res = await send(path, {
    ...options,
    headers: {
      Accept: 'application/json',
      'Content-Type': 'application/json',
      ...hostHeaders(),
      ...(options.headers ?? {}),
    },
  });

  const text = await res.text();
  const body = text ? (JSON.parse(text) as ApiEnvelope<T>) : ({} as ApiEnvelope<T>);

  if (!res.ok || body.success === false) {
    throw new ApiError(
      body.error ?? body.message ?? `Request failed (${res.status})`, // i18n-ignore: translated by i18n/errors.ts
      res.status,
      body.error_code,
      body.details,
      res.status === 429 ? retryAfterSeconds(res.headers.get('Retry-After'), body) : undefined,
    );
  }

  return body.data as T;
}

async function upload<T>(path: string, formData: FormData): Promise<T> {
  const res = await send(path, {
    headers: {
      Accept: 'application/json',
      ...hostHeaders(),
    },
    method: 'POST',
    body: formData,
  });

  const text = await res.text();
  const body = text ? (JSON.parse(text) as ApiEnvelope<T>) : ({} as ApiEnvelope<T>);

  if (!res.ok || body.success === false) {
    throw new ApiError(
      body.error ?? body.message ?? `Request failed (${res.status})` /* i18n-ignore: translated by i18n/errors.ts */,
      res.status,
      body.error_code,
      body.details,
      res.status === 429 ? retryAfterSeconds(res.headers.get('Retry-After'), body) : undefined,
    );
  }

  return body.data as T;
}

async function downloadFile(path: string): Promise<Blob> {
  const res = await send(path, {
    headers: hostHeaders(),
  });

  if (!res.ok) {
    throw new ApiError(
      `Download failed (${res.status})` /* i18n-ignore: translated by i18n/errors.ts */,
      res.status,
      res.status === 429 ? 'RATE_LIMIT_EXCEEDED' : undefined,
      undefined,
      res.status === 429 ? retryAfterSeconds(res.headers.get('Retry-After')) : undefined,
    );
  }

  return res.blob();
}

export const api = {
  get: <T>(path: string, init?: Pick<RequestInit, 'cache'>) => request<T>(path, init),
  post: <T>(path: string, data?: unknown) =>
    request<T>(path, { method: 'POST', body: data ? JSON.stringify(data) : undefined }),
  put: <T>(path: string, data?: unknown) =>
    request<T>(path, { method: 'PUT', body: data ? JSON.stringify(data) : undefined }),
  patch: <T>(path: string, data?: unknown) =>
    request<T>(path, { method: 'PATCH', body: data ? JSON.stringify(data) : undefined }),
  del: <T>(path: string) => request<T>(path, { method: 'DELETE' }),
  upload: <T>(path: string, formData: FormData) => upload<T>(path, formData),
  download: (path: string) => downloadFile(path),
};
