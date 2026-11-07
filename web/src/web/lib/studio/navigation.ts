/**
 * The site runtime inside a preview asks its host to navigate with a
 * `nc:navigate` message; the path is normalised as page paths are written.
 *
 * No React, no `@/` imports: `web/tests` loads this file directly.
 */

/** The path a `nc:navigate` message asks for, or null for any other message. */
export function navigationPath(data: unknown): string | null {
  if (data === null || typeof data !== 'object') return null;
  const message = data as { __nc?: unknown; type?: unknown; detail?: { pathname?: unknown } | null };
  if (message.__nc !== true || message.type !== 'nc:navigate') return null;
  const pathname = typeof message.detail?.pathname === 'string' ? message.detail.pathname : '/';

  return pathname.replace(/\/+$/, '') || '/';
}
