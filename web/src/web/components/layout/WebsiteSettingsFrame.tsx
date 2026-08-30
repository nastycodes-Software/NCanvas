/**
 * The frame every section of a website's settings renders in: the website's
 * header and tab row (Settings current), the sections down the left edge
 * (`SettingsLayout`, a select below lg), and the section's own intro with
 * its actions beside the content.
 *
 * Each section stays its own route and screen (`/web/:id/settings/theme`, …),
 * so it loads only what it needs and is a step in the browser history; the
 * frame only makes them read as one settings page.
 */
import type { ReactNode } from 'react';
import { useNavigate } from 'react-router-dom';
import { ArrowRightLeft, Database, Globe, Menu, Type, Palette, SlidersHorizontal } from 'lucide-react';
import { PageContainer } from '@/components/layout/PageContainer';
import { PageHeader } from '@/components/PageHeader';
import { SectionIntro, SettingsLayout, type SettingsNavGroup } from '@/components/layout/SettingsLayout';
import { useAuth } from '@/auth/AuthContext';
import { hasPermission } from '@/lib/auth';
import { useTranslation } from '@/i18n/I18nProvider';
import {
  WEBSITE_SETTINGS_GROUPS,
  WEBSITE_SETTINGS_SECTIONS,
  websiteSettingsPath,
  type WebsiteSettingsSection,
} from '../../lib/websiteSettings';

const SECTION_ICONS: Record<WebsiteSettingsSection, typeof Globe> = {
  general: SlidersHorizontal,
  theme: Palette,
  seo: Globe,
  fonts: Type,
  navigation: Menu,
  content: Database,
  routing: ArrowRightLeft,
};

export function WebsiteSettingsFrame({
  websiteId,
  section,
  title,
  description,
  actions,
  children,
}: {
  websiteId: string;
  section: WebsiteSettingsSection;
  /** The section's title; the page itself is titled "Settings". */
  title: string;
  description?: ReactNode;
  actions?: ReactNode;
  children: ReactNode;
}) {
  const { t } = useTranslation();
  const navigate = useNavigate();
  const { user } = useAuth();

  const label = (key: string) => (key.includes('.') ? t(key) : key);
  // i18n-uses: web.site_settings.group.*
  const groups: SettingsNavGroup<WebsiteSettingsSection>[] = WEBSITE_SETTINGS_GROUPS.map((group) => ({
    key: group.key,
    label: t(group.label),
    items: group.sections
      .map((key) => WEBSITE_SETTINGS_SECTIONS.find((entry) => entry.key === key)!)
      // The open section always shows, so the list never loses where the person is.
      .filter((entry) => entry.key === section || hasPermission(user, entry.permission))
      .map((entry) => ({ key: entry.key, label: label(entry.label), icon: SECTION_ICONS[entry.key] })),
  })).filter((group) => group.items.length > 0);

  return (
    <PageContainer>
      <PageHeader title={t('common.settings')} />
      <SettingsLayout
        label={t('web.site_settings.sections')}
        groups={groups}
        active={section}
        onSelect={(key) => { if (key !== section) navigate(websiteSettingsPath(websiteId, key)); }}
      >
        <div className="space-y-6">
          <SectionIntro title={title} description={description} actions={actions} />
          {children}
        </div>
      </SettingsLayout>
    </PageContainer>
  );
}
