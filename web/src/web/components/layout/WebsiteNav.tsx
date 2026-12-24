/**
 * The bar above every ordinary screen: the areas of the website, always the
 * same ones at the same place, and the appearance. Which tab is current
 * follows the address. Analytics shows only while it is switched on
 * (Settings → General). The row scrolls sideways on a narrow screen.
 */
import { useEffect, useRef } from 'react';
import { Link, useLocation } from 'react-router-dom';
import { host } from '@/lib/host';
import { Support } from '@/components/Credits';
import { ThemeToggle } from '@/components/ThemeToggle';
import { PAGE_INSET_X } from '@/components/layout/PageContainer';
import { cn } from '@/lib/utils';
import { activeWebsiteTab, visibleWebsiteTabs, websiteTabPath } from '../../lib/websiteTabs';
import { useWebsiteFeatures } from '../../lib/useWebsiteCrumb';
import { useTranslation } from '@/i18n/I18nProvider';

export function WebsiteNav() {
  const { t } = useTranslation();
  const { pathname } = useLocation();
  const active = activeWebsiteTab(pathname, host.website);
  const features = useWebsiteFeatures(host.website);
  const current = useRef<HTMLAnchorElement>(null);
  useEffect(() => { current.current?.scrollIntoView({ block: 'nearest', inline: 'nearest' }); }, [active]);
  return (
    <div className={cn('flex h-12 shrink-0 items-center justify-between gap-4 border-b border-[var(--color-border)] bg-[var(--color-bg)] print:hidden', PAGE_INSET_X)}>
      <nav aria-label={t('web.layout.website_sections')} className="flex h-full min-w-0 gap-5 overflow-x-auto overflow-y-hidden [scrollbar-width:none]">
        {visibleWebsiteTabs(features, active).map((tab) => (
          <Link
            key={tab.key}
            ref={tab.key === active ? current : undefined}
            to={websiteTabPath(host.website, tab)}
            aria-current={tab.key === active ? 'page' : undefined}
            className="inline-flex shrink-0 items-center whitespace-nowrap border-y-2 border-transparent text-sm font-medium text-[var(--color-fg-muted)] outline-none transition-colors hover:text-[var(--color-fg)] focus-visible:text-[var(--color-fg)] focus-visible:underline aria-[current=page]:border-b-[var(--color-accent)] aria-[current=page]:text-[var(--color-fg)]"
          >
            {t(tab.label)}
          </Link>
        ))}
      </nav>
      <div className="flex shrink-0 items-center gap-1">
        <Support />
        <ThemeToggle />
      </div>
    </div>
  );
}
