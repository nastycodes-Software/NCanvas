import { useEffect, useState } from 'react';
import { webApi, type Website, type WebsiteFeatures } from './webApi';

/**
 * What every screen inside a website needs to know about it, cached for the
 * session: its name (for the breadcrumb) and which optional areas it has
 * switched on (for the Shop and Analytics tabs).
 *
 * Fetching a whole website record on each screen just for that would be a
 * request per navigation, so it is fetched once per website and shared; a
 * screen that changes either (the settings, the shop's or the analytics'
 * switch) tells the cache, and every screen showing it follows. Until it
 * arrives the crumb says "Website", and the optional tabs stay away.
 */
interface WebsiteSummary {
  name: string;
  features: WebsiteFeatures;
}

const NO_FEATURES: WebsiteFeatures = { shop: false, analytics: false };
const summaries = new Map<string, WebsiteSummary>();
const pending = new Map<string, Promise<void>>();
const listeners = new Set<() => void>();

function notify() {
  for (const listener of listeners) listener();
}

/** Take what a website response says about the website into the cache. */
export function rememberWebsite(website: Pick<Website, 'id' | 'name' | 'features'>): void {
  const previous = summaries.get(website.id);
  summaries.set(website.id, { name: website.name, features: website.features ?? previous?.features ?? NO_FEATURES });
  notify();
}

/** After the shop or the analytics of a website was switched on or off. */
export function setWebsiteFeature(websiteId: string, feature: keyof WebsiteFeatures, enabled: boolean): void {
  const previous = summaries.get(websiteId);
  if (!previous) {
    // Not loaded yet: the next load reads the new state from the server.
    return;
  }
  summaries.set(websiteId, { ...previous, features: { ...previous.features, [feature]: enabled } });
  notify();
}

function load(websiteId: string): void {
  if (summaries.has(websiteId) || pending.has(websiteId)) return;
  const request = webApi.getWebsite(websiteId)
    .then((result) => rememberWebsite(result.website))
    .catch(() => {
      // The screen's own data load reports failures; a breadcrumb or a tab row never should.
    })
    .finally(() => { pending.delete(websiteId); });
  pending.set(websiteId, request);
}

function useWebsiteSummary(websiteId: string | undefined): WebsiteSummary | null {
  const [summary, setSummary] = useState<WebsiteSummary | null>(() => (websiteId ? summaries.get(websiteId) ?? null : null));

  useEffect(() => {
    if (!websiteId) return;
    const update = () => setSummary(summaries.get(websiteId) ?? null);
    listeners.add(update);
    update();
    load(websiteId);
    return () => { listeners.delete(update); };
  }, [websiteId]);

  return summary;
}

export function useWebsiteName(websiteId: string | undefined): string | null {
  return useWebsiteSummary(websiteId)?.name ?? null;
}

/** Which optional areas the website has on; both off until known. */
export function useWebsiteFeatures(websiteId: string | undefined): WebsiteFeatures {
  return useWebsiteSummary(websiteId)?.features ?? NO_FEATURES;
}
