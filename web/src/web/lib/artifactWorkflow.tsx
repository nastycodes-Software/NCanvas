import { useEffect, type MutableRefObject } from 'react';
import { useNavigate } from 'react-router-dom';
import { toast } from '@/components/ui/sonner';
import type { TranslateFn } from '@/i18n/I18nProvider';
import { getActiveLocale } from '@/i18n/activeLocale';
import { ApiError } from '@/lib/api';
import type { ComponentDefinition, DocumentNode, PageDocument } from './document/types';
import { webApi, type RenderableMenu, type WebComponent, type WebDataSet } from './webApi';

// The server says the catalogue in the request's language, so the cached
// request belongs to one locale and a language switch fetches it again.
let catalogRequest: { locale: string; promise: Promise<ComponentDefinition[]> } | null = null;

/** Loads the canonical server registry independently of website/page availability. */
export function loadPrimitiveCatalog(): Promise<ComponentDefinition[]> {
  const locale = getActiveLocale();
  if (catalogRequest?.locale !== locale) {
    const promise = webApi.getDocumentCatalog()
      .then(({ components }) => components)
      .catch((error: unknown) => {
        catalogRequest = null;
        throw error;
      });
    catalogRequest = { locale, promise };
  }
  return catalogRequest.promise;
}

/** Reusable components enhance these editors but are not required to edit their primary artifact. */
export async function loadOptionalReusableComponents(t: TranslateFn): Promise<WebComponent[]> {
  try {
    return (await webApi.listComponents()).components ?? [];
  } catch (error) {
    toast.warning(error instanceof ApiError && error.status === 403
      ? t('web.builder.reusable_components_not_available')
      : t('web.builder.reusable_components_not_loaded'));
    return [];
  }
}

/**
 * Open an artifact in the production renderer, but never behind its edits.
 *
 * The tab is opened synchronously so the browser attributes it to the click,
 * and closed again if saving fails — a preview that quietly showed the previous
 * revision would be worse than no preview at all. Every Builder previews this
 * way, so "Preview" means the same thing in all of them.
 */
export async function openArtifactPreview(
  flush: () => Promise<boolean>,
  url: string,
  t: TranslateFn,
  what?: string,
): Promise<void> {
  const previewWindow = window.open('', '_blank');
  if (!await flush()) {
    previewWindow?.close();
    toast.error(t('web.builder.preview_not_opened_unsaved', { what: what ?? t('web.builder.the_latest_changes') }));
    return;
  }
  if (previewWindow) previewWindow.location.href = url;
  else window.open(url, '_blank');
}

/**
 * The HTML a render endpoint answers with — the production renderer's output
 * with the site's runtimes — for a Builder's in-canvas preview. The same
 * address a new-tab preview opens, read instead of navigated to.
 */
export async function fetchRenderedHtml(url: string): Promise<string> {
  const response = await fetch(url, { credentials: 'same-origin', headers: { Accept: 'text/html' } });
  if (!response.ok) throw new Error(`HTTP ${response.status}`);
  return response.text();
}

/**
 * Stand-in page facts for an artifact that is not on a Page yet.
 *
 * A Component or a Page Template can bind to `page.*`, and those values only
 * exist once it is placed. Showing the placeholder rather than the unresolved
 * prop keeps the canvas honest about what will arrive later — and it is the
 * same set `WebArtifactPreviewRenderer::placeholderPageContext()` uses, so the
 * canvas and the preview never disagree.
 */
export function placeholderPageContext(title: string, locales: string[] = []): Record<string, unknown> {
  const codes = locales.length > 0 ? locales : ['en'];
  const [defaultLocale] = codes;
  return {
    'page.title': title,
    'page.slug': 'preview',
    'page.path': '/preview',
    'page.url': localePath('/preview', defaultLocale, defaultLocale),
    'page.description': 'Preview — page values arrive from the Page this is placed on.',
    'page.seo_title': title,
    'page.seo_description': '',
    // An artifact can repeat over the locale list — a language switcher does
    // exactly that. Without it the repeat resolves to nothing and the switcher
    // is missing from the canvas while it renders fine on the site.
    'page.locale': defaultLocale,
    'page.locales': codes.map((code) => ({
      code,
      label: code.toUpperCase(),
      name: localeName(code),
      url: localePath('/preview', code, defaultLocale),
      current: code === defaultLocale,
    })),
  };
}

/** The languages the workspace's websites offer, default-first, as the server derives them. */
export async function workspaceLocales(): Promise<string[]> {
  try {
    const { websites } = await webApi.listWebsites();
    const codes: string[] = [];
    for (const website of websites ?? []) {
      for (const code of [website.default_language, ...(website.supported_languages ?? [])]) {
        if (typeof code === 'string' && code && !codes.includes(code)) codes.push(code);
      }
    }
    return codes;
  } catch {
    return [];
  }
}

/** The default locale owns the plain paths; every other locale lives under its code. */
function localePath(path: string, locale: string, defaultLocale: string): string {
  return locale === defaultLocale ? path : `/${locale}${path}`;
}

function localeName(code: string): string {
  try {
    return new Intl.DisplayNames([code], { type: 'language' }).of(code) ?? code.toUpperCase();
  } catch {
    return code.toUpperCase();
  }
}

/** Keeps nodes created by newer/custom registries editable instead of silently omitting their definitions. */
export function completeArtifactCatalog(catalog: ComponentDefinition[], document: PageDocument): ComponentDefinition[] {
  const result = [...catalog];
  const known = new Set(result.map((component) => component.type));
  const visit = (node: DocumentNode) => {
    if (node.type !== 'page' && node.type !== 'component_instance' && !known.has(node.type)) {
      known.add(node.type);
      result.push({
        type: node.type,
        label: node.name?.trim() || node.type.replace(/(^|-)([a-z])/g, (_, gap: string, letter: string) => `${gap ? ' ' : ''}${letter.toUpperCase()}`),
        category: 'Existing document',
        allowed_parents: null,
        allowed_children: node.children.length ? null : [],
        default_props: { ...node.props },
        default_styles: { ...node.styles },
        prop_schema: {},
      });
    }
    node.children.forEach(visit);
  };
  visit(document.root);
  return result;
}

/** Intercepts same-tab links and holds browser POP navigation on a same-URL guard until saving succeeds. */
export function useFlushBeforeNavigation(flushRef: MutableRefObject<(() => Promise<boolean>) | null>) {
  const navigate = useNavigate();
  useEffect(() => {
    const markerKey = '__ncanvasEditorGuard';
    type GuardMarker = { id: string; role: 'base' | 'guard' };
    type GuardState = Record<string, unknown> & { [markerKey]: GuardMarker };
    const currentUrl = window.location.hash.slice(1) || '/';
    const existingMarker = (window.history.state?.usr as Partial<GuardState> | null)?.[markerKey];
    const id = existingMarker?.role === 'guard' ? existingMarker.id : crypto.randomUUID();
    const originalState = existingMarker?.role === 'guard' ? window.history.state.usr : window.history.state?.usr;
    const state = (role: GuardMarker['role']): GuardState => ({
      ...(originalState && typeof originalState === 'object' ? originalState : {}),
      [markerKey]: { id, role },
    });
    if (existingMarker?.role !== 'guard') {
      navigate(currentUrl, { replace: true, state: state('base') });
      navigate(currentUrl, { state: state('guard') });
    }

    let disposed = false;
    let processing = false;
    let restoring = false;
    let allowing = false;

    const flush = async () => {
      try {
        return !flushRef.current || await flushRef.current();
      } catch {
        return false;
      }
    };
    const flushAndContinuePop = async () => {
      const saved = await flush();
      if (disposed) return;
      if (!saved) {
        processing = false;
        return;
      }
      allowing = true;
      window.history.go(-2);
    };
    const handlePopState = (event: PopStateEvent) => {
      if (allowing) return;
      const marker = (event.state?.usr as Partial<GuardState> | null)?.[markerKey];
      if (restoring && marker?.id === id && marker.role === 'guard') {
        restoring = false;
        void flushAndContinuePop();
        return;
      }
      if (!processing && marker?.id === id && marker.role === 'base') {
        processing = true;
        restoring = true;
        window.history.forward();
      }
    };
    const handleClick = (event: MouseEvent) => {
      if (event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
      const anchor = (event.target as Element | null)?.closest('a[href]') as HTMLAnchorElement | null;
      if (!anchor || (anchor.target !== '' && anchor.target !== '_self') || anchor.hasAttribute('download')) return;
      const destination = new URL(anchor.href, window.location.href);
      if (destination.origin !== window.location.origin || !destination.hash.startsWith('#/')) return;
      event.preventDefault();
      if (processing) return;
      processing = true;
      void (async () => {
        if (!await flush()) {
          processing = false;
          return;
        }
        const destinationUrl = destination.hash.slice(1);
        if (destinationUrl.split(/[?#]/)[0] === window.location.hash.slice(1).split(/[?#]/)[0]) {
          navigate(destinationUrl, { replace: true, state: state('guard') });
          processing = false;
          return;
        }
        allowing = true;
        navigate(destinationUrl, { replace: true });
      })();
    };
    window.addEventListener('popstate', handlePopState);
    document.addEventListener('click', handleClick, true);
    return () => {
      disposed = true;
      window.removeEventListener('popstate', handlePopState);
      document.removeEventListener('click', handleClick, true);
    };
  }, [flushRef, navigate]);
}

/**
 * What an artifact previews *as*: the website it is used by.
 *
 * A Component or a Page Template belongs to the workspace, but what it shows
 * on a Page depends on that Page's website — its data sets fill the `data.*`
 * bindings, its menus fill the nav elements. Previewing with the first website
 * the usages name is what makes the canvas show what the Pages show; without
 * it every bound value falls back to its authored placeholder and every menu
 * to a notice, and the artifact looks unlike every Page made from it. An
 * artifact used by no website previews without either, as before.
 */
export async function websitePreviewContext(
  usages: Array<{ type: string; id: string; name?: string; website_id?: string | null }>,
): Promise<{ website: { id: string; name: string } | null; locales: string[]; data: Record<string, unknown>; menus?: Record<string, RenderableMenu>; loadMenus?: (locale: string) => Promise<Record<string, RenderableMenu>> }> {
  let websiteId: string | null = null;
  let websiteName = '';
  for (const usage of usages) {
    const candidate = usage.type === 'website' ? usage.id : usage.website_id ?? null;
    if (candidate) { websiteId = candidate; websiteName = usage.type === 'website' ? usage.name ?? '' : ''; break; }
  }
  if (!websiteId) return { website: null, locales: [], data: {} };
  const id = websiteId;
  try {
    const [{ data_sets }, { website }, { menus }] = await Promise.all([
      webApi.listDataSets(id).catch(() => ({ data_sets: [] as WebDataSet[] })),
      webApi.getWebsite(id).catch(() => ({ website: null })),
      webApi.getRenderableMenus(id).catch(() => ({ menus: {} as Record<string, RenderableMenu> })),
    ]);
    const data: Record<string, unknown> = {};
    for (const set of data_sets) data[set.identifier] = set.data;
    return {
      website: { id, name: website?.name ?? websiteName ?? id },
      // Default first, the order `authoringLocales()` reads.
      locales: website ? [website.default_language, ...(website.supported_languages ?? [])] : [],
      data,
      menus: menus ?? {},
      loadMenus: async (locale: string) => (await webApi.getRenderableMenus(id, locale)).menus ?? {},
    };
  } catch {
    return { website: null, locales: [], data: {} };
  }
}
