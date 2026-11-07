/**
 * Real type for the font choice, without touching the admin's fonts.
 *
 * The server keeps preview files of catalogue families (latin woff2, cached
 * once per installation) and describes them at /site-blueprints/fonts/faces.
 * Each family is registered with the FontFace API under an alias of its own
 * (`fbw-<slug>`), so "Inter" of a sample can never replace or be replaced by
 * a face the admin interface itself uses. Families asked for in the same
 * moment are fetched in one request (the endpoint takes twelve), each family
 * only once per session.
 */
import { useEffect, useMemo, useSyncExternalStore } from 'react';
import { loadAssetBase, resolveAssetUrl } from '../../lib/assets';
import { studioApi, type FontFace as FaceInfo } from '../../lib/studio/api';

type FontState = 'loading' | 'ready' | 'missing';

const states = new Map<string, FontState>();
const registered = new Set<string>();
const listeners = new Set<() => void>();
let queue: string[] = [];
let timer: number | null = null;
let version = 0;

function notify(): void {
  version++;
  listeners.forEach((listener) => listener());
}

function slug(family: string): string {
  return family.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
}

/** The alias a family is registered under. */
export function fontAlias(family: string): string {
  return `fbw-${slug(family)}`;
}

/** A CSS font-family value for a sample: the alias, then a neutral fallback. */
export function fontStack(family: string | null | undefined, category = 'sans-serif'): string {
  // i18n-ignore: CSS font stacks
  const fallback = category === 'serif' ? 'Georgia, serif' : category === 'monospace' ? 'ui-monospace, monospace' : 'system-ui, sans-serif';

  return family ? `'${fontAlias(family)}', ${fallback}` : fallback;
}

async function register(faces: FaceInfo[]): Promise<void> {
  const base = await loadAssetBase();
  // Faces that share one file (a variable family) become one FontFace with a weight range.
  const byFile = new Map<string, { family: string; style: string; url: string; weights: number[] }>();
  for (const face of faces) {
    const key = `${face.family}|${face.style}|${face.url}`;
    const entry = byFile.get(key) ?? { family: face.family, style: face.style, url: face.url, weights: [] };
    entry.weights.push(face.weight);
    byFile.set(key, entry);
  }
  await Promise.all([...byFile.entries()].map(async ([key, entry]) => {
    if (registered.has(key) || typeof window === 'undefined' || !('FontFace' in window)) return;
    registered.add(key);
    const min = Math.min(...entry.weights);
    const max = Math.max(...entry.weights);
    try {
      const face = new window.FontFace(fontAlias(entry.family), `url("${resolveAssetUrl(entry.url, base)}") format("woff2")`, {
        weight: min === max ? String(min) : `${min} ${max}`,
        style: entry.style === 'italic' ? 'italic' : 'normal',
        display: 'swap',
      });
      await face.load();
      document.fonts.add(face);
    } catch {
      registered.delete(key);
    }
  }));
}

async function flush(): Promise<void> {
  timer = null;
  const batch = queue.splice(0, 12);
  if (batch.length === 0) return;
  try {
    const { faces } = await studioApi.fontFaces(batch);
    await register(faces);
    for (const family of batch) {
      states.set(family, faces.some((face) => face.family.toLowerCase() === family.toLowerCase()) ? 'ready' : 'missing');
    }
  } catch {
    // No preview files (offline, unknown family): the sample falls back to system type.
    for (const family of batch) states.set(family, 'missing');
  }
  notify();
  if (queue.length > 0) void flush();
}

/** Ask for families; already known ones cost nothing. */
export function requestFonts(families: (string | null | undefined)[]): void {
  let added = false;
  for (const family of families) {
    if (!family || states.has(family)) continue;
    states.set(family, 'loading');
    queue.push(family);
    added = true;
  }
  if (added && timer === null) {
    timer = window.setTimeout(() => { void flush(); }, 40);
  }
}

function subscribe(listener: () => void): () => void {
  listeners.add(listener);

  return () => listeners.delete(listener);
}

/**
 * Loads the families (when `enabled`) and reports whether they are ready.
 * `missing` lists families that have no preview files — they show in the
 * fallback face.
 */
export function useFonts(families: (string | null | undefined)[], enabled = true): { ready: boolean; loading: boolean; missing: string[] } {
  const key = families.filter(Boolean).join('|');
  useEffect(() => {
    if (enabled && key !== '') requestFonts(key.split('|'));
  }, [key, enabled]);
  const current = useSyncExternalStore(subscribe, () => version);

  return useMemo(() => {
    const list = key === '' ? [] : key.split('|');
    const known = list.map((family) => states.get(family));

    return {
      ready: list.length > 0 && known.every((state) => state === 'ready' || state === 'missing'),
      loading: known.some((state) => state === 'loading'),
      missing: list.filter((family) => states.get(family) === 'missing'),
    };
    // `current` changes whenever a family finished loading.
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [key, current]);
}
