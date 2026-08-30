/**
 * The sections of one website's settings, under `/web/:id/settings`.
 *
 * What is set up once and then rarely touched — the name and address, the
 * search-engine defaults, the theme, the templates and components the site
 * is built from (the workspace libraries, as this website uses them), the
 * menus, the structured content and the redirects — lives here, one section
 * each, rather than as areas of their own in the website's tab row. A
 * section shows only for the people whose keys reach it.
 */
export type WebsiteSettingsSection = 'general' | 'seo' | 'theme' | 'fonts' | 'navigation' | 'content' | 'routing';

export interface WebsiteSettingsSectionDef {
  key: WebsiteSettingsSection;
  /** Translation key of its name (or the name itself, for "SEO"). */
  label: string;
  /** The path segment under `/web/:id/settings`; empty for General. */
  segment: string;
  /** The key that opens it — what its endpoints ask for. */
  permission: string;
}

export const WEBSITE_SETTINGS_SECTIONS: WebsiteSettingsSectionDef[] = [
  { key: 'general', label: 'web.settings.module.section.general', segment: '', permission: 'web.websites.update' },
  { key: 'seo', label: 'SEO', segment: 'seo', permission: 'web.websites.update' },
  { key: 'theme', label: 'common.theme', segment: 'theme', permission: 'web.themes.view' },
  { key: 'fonts', label: 'web.settings.module.section.fonts', segment: 'fonts', permission: 'web.fonts.view' },
  { key: 'navigation', label: 'web.common.navigation', segment: 'navigation', permission: 'web.navigation.view' },
  { key: 'content', label: 'web.common.content', segment: 'content', permission: 'web.data.view' },
  { key: 'routing', label: 'web.common.routing', segment: 'routing', permission: 'web.redirects.view' },
];

/** The groups down the left edge: how the site presents itself, then how it is put together. */
export const WEBSITE_SETTINGS_GROUPS: ReadonlyArray<{ key: string; label: string; sections: WebsiteSettingsSection[] }> = [
  { key: 'site', label: 'web.site_settings.group.site', sections: ['general', 'seo', 'theme', 'fonts'] },
  { key: 'structure', label: 'web.site_settings.group.structure', sections: ['navigation', 'content', 'routing'] },
];

/** Where a section lives. */
export function websiteSettingsPath(websiteId: string, section: WebsiteSettingsSection): string {
  const def = WEBSITE_SETTINGS_SECTIONS.find((entry) => entry.key === section);
  return `/web/${websiteId}/settings${def?.segment ? `/${def.segment}` : ''}`;
}

