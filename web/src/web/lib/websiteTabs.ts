import type { WebsiteFeatures } from './webApi';

/**
 * The main areas of one website, as the bar above every screen shows
 * them — only the areas, never every screen inside them.
 *
 * Shop and Analytics are areas only for a website that has them switched on.
 *
 * Screens that belong to an area are reached from inside it: a page's
 * revisions from the page list, the theme, navigation, content, SEO and
 * routing from the website's settings. Which tab an address belongs to
 * follows the path segment under `/web/:id`.
 */
export interface WebsiteTab {
  key: string;
  label: string;
  /** The path segment under `/web/:id`; empty for the overview. */
  segment: string;
  /** Other segments that belong to this area, e.g. a page's builder to Pages. */
  aliases?: string[];
  /** Lies beside the website, at `/web/<segment>`. */
  library?: boolean;
  /**
   * An optional area: the tab shows only while the website has it switched
   * on (Settings → General), or while its screen is the one open.
   */
  feature?: keyof WebsiteFeatures;
}

export const WEBSITE_TABS: WebsiteTab[] = [
  { key: 'overview', label: 'web.common.overview', segment: '' },
  { key: 'pages', label: 'common.pages', segment: 'pages', aliases: ['builder', 'preview', 'versions'] },
  { key: 'templates', label: 'web.nav.templates', segment: 'templates', library: true },
  { key: 'components', label: 'web.nav.components', segment: 'components', library: true },
  { key: 'themes', label: 'web.nav.themes', segment: 'themes', library: true },
  { key: 'forms', label: 'web.nav.forms', segment: 'forms' },
  { key: 'analytics', label: 'web.analytics.tab', segment: 'analytics', feature: 'analytics' },
  { key: 'settings', label: 'common.settings', segment: 'settings' },
];

/** The tabs a website shows: every area, the optional ones only when on (or open). */
export function visibleWebsiteTabs(features: WebsiteFeatures, active: string): WebsiteTab[] {
  return WEBSITE_TABS.filter((tab) => !tab.feature || features[tab.feature] || tab.key === active);
}

/** Where a tab leads. */
export function websiteTabPath(websiteId: string, tab: WebsiteTab): string {
  return tab.library ? `/web/${tab.segment}` : `/web/${websiteId}${tab.segment ? `/${tab.segment}` : ''}`;
}

/** Which tab an address belongs to; `/web/forms/<id>/submissions` is part of the forms. */
export function activeWebsiteTab(pathname: string, websiteId: string): string {
  const [, , first = '', second = ''] = pathname.split('/');
  const segment = first === websiteId ? second : first;
  return WEBSITE_TABS.find((tab) => tab.segment === segment || tab.aliases?.includes(segment))?.key ?? 'overview';
}
