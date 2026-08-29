/**
 * The front-end twin of `Support\WebAssetUrlResolver`.
 *
 * A document stores a managed file site-root relative (`/uploads/web-assets/…`,
 * a theme its fonts as `/uploads/web-fonts/…`). The published page is served
 * from that root, so the stored reference is the right thing there. Every
 * authoring surface is a frame inside the administration app, and the app may
 * be served from a different origin than the installation (the Vite dev
 * server, a separately hosted front end, an installation below a path) — an
 * origin that does not serve `/uploads/…` at all.
 *
 * The server resolves the documents it renders (the Preview page, the
 * Template and Component previews). The Builder canvas and the Theme Studio
 * render documents in the browser, so they resolve here, against the base URL
 * the server reports for the installation. Which references are touched, and
 * what they become, is the same rule on both sides.
 */
import { useEffect, useState } from 'react';
import { host } from '@/lib/host';
import { webApi } from './webApi';

/** URL prefixes below which the Web module keeps the files it serves itself. */
export const MANAGED_ASSET_PREFIXES: readonly string[] = [host.uploads];

/** Whether a reference names a file the Web module serves itself. */
export function isManagedAssetReference(reference: unknown): reference is string {
  return typeof reference === 'string' && MANAGED_ASSET_PREFIXES.some((prefix) => reference.startsWith(prefix));
}

/**
 * The URL an authoring surface should load for one stored reference.
 *
 * Anything that is not a managed file — an absolute URL, a page link, a
 * `data:` URI — passes through untouched; an empty base leaves the reference
 * as it is, which is the same-origin behaviour of a page served by NCanvas.
 */
export function resolveAssetUrl(reference: string | null | undefined, base: string): string {
  const value = (reference ?? '').trim();
  if (value === '' || base === '' || !isManagedAssetReference(value)) return value;
  return base.replace(/\/+$/, '') + value;
}

/** Every candidate of a `srcset`, resolved. */
export function resolveSrcset(srcset: string, base: string): string {
  return srcset
    .split(',')
    .map((candidate) => candidate.trim())
    .filter((candidate) => candidate !== '')
    .map((candidate) => {
      const [url, ...descriptor] = candidate.split(/\s+/);
      return [resolveAssetUrl(url, base), ...descriptor].join(' ');
    })
    .join(', ');
}

/** Every `url(…)` in a stylesheet that names a managed file, resolved. */
export function resolveCssAssetUrls(css: string, base: string): string {
  if (base === '') return css;
  const prefixes = MANAGED_ASSET_PREFIXES.map((prefix) => prefix.slice(1).replace(/[.*+?^${}()|[\]\\/]/g, '\\$&')).join('|');
  const pattern = new RegExp(`url\\(\\s*(['"]?)(\\/(?:${prefixes})[^'")\\s]*)\\1\\s*\\)`, 'g');
  return css.replace(pattern, (_match, quote: string, reference: string) => `url(${quote}${resolveAssetUrl(reference, base)}${quote})`);
}

/** Node props whose string value is an asset reference. */
const REFERENCE_PROPS = ['src', 'poster', 'avatar', 'icon', 'image'] as const;
/** Element attributes the browser resolves as a URL, plus the `srcset` list. */
const REFERENCE_ATTRIBUTES = ['src', 'poster', 'href', 'action', 'cite', 'formaction'] as const;

interface NodeLike {
  props?: Record<string, unknown>;
  children?: unknown[];
}

function isRecord(value: unknown): value is Record<string, unknown> {
  return typeof value === 'object' && value !== null && !Array.isArray(value);
}

/**
 * A copy of a document tree with every managed asset reference resolved for
 * the canvas: media node props, element `src`/`srcset`/`poster`/`href`
 * attributes, logo lists and the public props of Component instances.
 *
 * Nothing is mutated and untouched subtrees are shared, so the canonical
 * document the Builder saves keeps its stored, site-relative references.
 */
export function resolveDocumentAssets<T>(document: T, base: string): T {
  if (base === '' || !isRecord(document)) return document;
  const root = document.root;
  const resolvedRoot = resolveNode(root, base);
  return resolvedRoot === root ? document : ({ ...document, root: resolvedRoot } as T);
}

function resolveNode(node: unknown, base: string): unknown {
  if (!isRecord(node)) return node;
  const typed = node as NodeLike;
  let changed = false;

  let props = typed.props;
  if (isRecord(props)) {
    const next = resolveProps(props, base);
    if (next !== props) { props = next; changed = true; }
  }

  let children = typed.children;
  if (Array.isArray(children)) {
    let childrenChanged = false;
    const next = children.map((child) => {
      const resolved = resolveNode(child, base);
      if (resolved !== child) childrenChanged = true;
      return resolved;
    });
    if (childrenChanged) { children = next; changed = true; }
  }

  return changed ? { ...node, props, children } : node;
}

function resolveProps(props: Record<string, unknown>, base: string): Record<string, unknown> {
  let next: Record<string, unknown> | null = null;
  const set = (key: string, value: unknown) => { next = next ?? { ...props }; next[key] = value; };

  for (const key of REFERENCE_PROPS) {
    const value = props[key];
    if (isManagedAssetReference(value)) set(key, resolveAssetUrl(value, base));
  }
  if (Array.isArray(props.logos)) {
    const original: unknown[] = props.logos;
    const logos = original.map((logo) => isRecord(logo) && isManagedAssetReference(logo.src) ? { ...logo, src: resolveAssetUrl(logo.src, base) } : logo);
    if (logos.some((logo, index) => logo !== original[index])) set('logos', logos);
  }
  if (isRecord(props.attributes)) {
    const attributes = props.attributes;
    let resolved: Record<string, unknown> | null = null;
    for (const [name, value] of Object.entries(attributes)) {
      const lower = name.toLowerCase();
      if (typeof value !== 'string') continue;
      if ((REFERENCE_ATTRIBUTES as readonly string[]).includes(lower) && isManagedAssetReference(value)) {
        resolved = resolved ?? { ...attributes }; resolved[name] = resolveAssetUrl(value, base);
      } else if (lower === 'srcset' && MANAGED_ASSET_PREFIXES.some((prefix) => value.includes(prefix))) {
        resolved = resolved ?? { ...attributes }; resolved[name] = resolveSrcset(value, base);
      }
    }
    if (resolved) set('attributes', resolved);
  }
  if (isRecord(props.public_props)) {
    const publicProps = props.public_props;
    let resolved: Record<string, unknown> | null = null;
    for (const [name, value] of Object.entries(publicProps)) {
      if (isManagedAssetReference(value)) { resolved = resolved ?? { ...publicProps }; resolved[name] = resolveAssetUrl(value, base); }
    }
    if (resolved) set('public_props', resolved);
  }
  return next ?? props;
}

let assetBasePromise: Promise<string> | null = null;
let knownAssetBase: string | null = null;

/**
 * The installation's public base URL, as the server reports it — fetched once
 * per session and shared by every surface that resolves assets in the browser.
 * When the server reports none (or cannot be reached) the base is empty and
 * references stay site-relative.
 */
export function loadAssetBase(): Promise<string> {
  if (knownAssetBase !== null) return Promise.resolve(knownAssetBase);
  assetBasePromise ??= webApi
    .getEnvironment()
    .then((environment) => {
      const base = typeof environment.asset_base_url === 'string' ? environment.asset_base_url.replace(/\/+$/, '') : '';
      knownAssetBase = base;
      return base;
    })
    .catch(() => {
      assetBasePromise = null;
      return '';
    });
  return assetBasePromise;
}

/** The base URL once known; empty until the server has answered. */
export function useAssetBase(): string {
  const [base, setBase] = useState<string>(() => knownAssetBase ?? '');
  useEffect(() => {
    let cancelled = false;
    if (knownAssetBase === null) {
      void loadAssetBase().then((value) => { if (!cancelled) setBase(value); });
    }
    return () => { cancelled = true; };
  }, []);
  return base;
}
