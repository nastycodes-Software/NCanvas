import { useState } from 'react';
import { useAsync } from '@/lib/useAsync';
import { api } from '@/lib/api';
import { Input } from '@/components/ui/input';
import { toast } from '@/components/ui/sonner';
import { useTranslation } from '@/i18n/I18nProvider';
import { SettingsSection } from '@/components/SettingsSection';
import { errorMessage } from '@/i18n/errors';

interface PageSeo {
  path: string;
  title?: string;
  description?: string;
  [key: string]: unknown;
}

interface PageSeoListResponse {
  pages: PageSeo[];
}

const pageSeoApi = {
  list: () => api.get<PageSeoListResponse>('/api/v1/page-seo'),
  update: (data: PageSeo) => api.put<PageSeo>('/api/v1/page-seo', data),
};

function PageSeoCard({ page }: { page: { path: string; title?: string; description?: string } }) {
  const { t } = useTranslation();
  const [title, setTitle] = useState(page.title ?? '');
  const [description, setDescription] = useState(page.description ?? '');

  const savePage = async (field: 'title' | 'description', value: string) => {
    try {
      await pageSeoApi.update({ path: page.path, title: field === 'title' ? value : title, description: field === 'description' ? value : description });
      toast.success(t('settings.saved'));
    } catch (e) {
      toast.error(errorMessage(e, t, { fallback: 'settings.save_failed' }));
    }
  };

  return (
    <div className="rounded-md border border-[var(--color-border-subtle)] p-3">
      <div className="flex items-center justify-between mb-2">
        <span className="font-mono text-xs text-[var(--color-fg-muted)]">{page.path}</span>
      </div>
      <div className="grid gap-2 sm:grid-cols-2">
        <Input
          placeholder={t('web.seo_manager.meta_title')}
          value={title}
          onChange={(e) => setTitle(e.target.value)}
          onBlur={(e) => savePage('title', e.target.value)}
        />
        <Input
          placeholder={t('web.seo_manager.meta_description')}
          value={description}
          onChange={(e) => setDescription(e.target.value)}
          onBlur={(e) => savePage('description', e.target.value)}
        />
      </div>
    </div>
  );
}

export default function WebPageSeoSettings() {
  const { t } = useTranslation();
  const { data: seoData } = useAsync(() => pageSeoApi.list(), []);
  const pages = seoData?.pages ?? [];

  if (pages.length === 0) return null;

  return (
    <SettingsSection title={t('web.seo_manager.views_title')} description={t('web.seo.per_page_seo_overrides')} defaultOpen={false}>
      <div className="space-y-3">
        {pages.map((page) => (
          <PageSeoCard key={page.path} page={page} />
        ))}
      </div>
    </SettingsSection>
  );
}
