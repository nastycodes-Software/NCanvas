/**
 * Where a builder or studio opened from a library list goes back to.
 *
 * The list passes `{ listUrl }` (its own path and query) in the navigation
 * state — the workspace library, or the website's Templates, Components or
 * Forms screen it was opened from. Only an address inside the Web module is
 * followed; anything else falls back to the workspace library. The older
 * `{ listSearch }` (only the query of the workspace list) is still read.
 */
export function listBackUrl(state: unknown, fallback: string): string {
  const value = (state ?? null) as { listUrl?: unknown; listSearch?: unknown } | null;
  if (typeof value?.listUrl === 'string' && value.listUrl.startsWith('/web/')) return value.listUrl;
  const search = value?.listSearch;
  return `${fallback}${typeof search === 'string' && search.startsWith('?') && search.length > 1 ? search : ''}`;
}
