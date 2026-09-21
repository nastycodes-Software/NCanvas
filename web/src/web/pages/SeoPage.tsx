import { useState, useEffect, useCallback } from 'react';
import { useParams } from 'react-router-dom';
import { Button } from '@/components/ui/button';
import { toast } from '@/components/ui/sonner';
import { ListSkeleton, ResourceError } from '@/components/layout/ResourceLayout';
import { SettingsSection } from '@/components/SettingsSection';
import { WebsiteSettingsFrame } from '../components/layout/WebsiteSettingsFrame';
import { webApi } from '../lib/webApi';
import { Save, Globe } from 'lucide-react';
import { Input } from '@/components/ui/input';
import { Field, FieldRow, SwitchField } from '@/components/ui/field';
import { Switch } from '@/components/ui/switch';
import { Textarea } from '@/components/ui/textarea';
import { useTranslation } from '@/i18n/I18nProvider';
import { errorMessage } from '@/i18n/errors';

interface SeoForm {
  seo_title: string;
  seo_description: string;
  seo_indexing: boolean;
  seo_meta: string;
}

/** One key out of the meta JSON, or '' while the JSON is being edited by hand and does not parse. */
function metaValue(json: string, key: string): string {
  try {
    const value = (JSON.parse(json) as Record<string, unknown>)[key];
    return typeof value === 'string' ? value : '';
  } catch {
    return '';
  }
}

export default function SeoPage() {
  const { t } = useTranslation();
  const { id: websiteId = '' } = useParams<{ id: string }>();

  const [loading, setLoading] = useState(true);
  const [loadError, setLoadError] = useState<string | null>(null);
  const [saving, setSaving] = useState(false);

  const [seoForm, setSeoForm] = useState<SeoForm>({
    seo_title: '',
    seo_description: '',
    seo_indexing: true,
    seo_meta: '{}',
  });

  const loadWebsite = useCallback(async () => {
    if (!websiteId) return;
    setLoading(true);
    setLoadError(null);
    try {
      const res = await webApi.getWebsite(websiteId);
      const w = res.website;
      setSeoForm({
        seo_title: w.seo_title ?? '',
        seo_description: w.seo_description ?? '',
        seo_indexing: w.seo_indexing,
        seo_meta: JSON.stringify(w.seo_meta ?? {}, null, 2),
      });
    } catch (e) {
      setLoadError(errorMessage(e, t, { fallback: 'web.seo.failed_load_website' }));
    } finally {
      setLoading(false);
    }
  }, [websiteId]);

  useEffect(() => { void loadWebsite(); }, [loadWebsite]);

  /** Writes one key into the meta JSON; a JSON that does not parse is left for the hand editor. */
  const setMeta = (key: string, value: string) => {
    setSeoForm((f) => {
      try {
        const meta = JSON.parse(f.seo_meta) as Record<string, unknown>;
        return { ...f, seo_meta: JSON.stringify({ ...meta, [key]: value }, null, 2) };
      } catch {
        return f;
      }
    });
  };

  const saveSeo = async () => {
    if (!websiteId) return;
    let seoMeta: Record<string, unknown> = {};
    try {
      seoMeta = JSON.parse(seoForm.seo_meta);
    } catch {
      toast.error(t('web.seo.invalid_json_seo_meta'));
      return;
    }
    setSaving(true);
    try {
      await webApi.updateWebsite(websiteId, {
        seo_title: seoForm.seo_title || null,
        seo_description: seoForm.seo_description || null,
        seo_indexing: seoForm.seo_indexing,
        seo_meta: seoMeta,
      });
      toast.success(t('web.seo.seo_settings_saved'));
    } catch (e) {
      toast.error(errorMessage(e, t, { fallback: 'web.seo.failed_save_seo_settings' }));
    } finally {
      setSaving(false);
    }
  };

  const metaParses = (() => { try { JSON.parse(seoForm.seo_meta); return true; } catch { return false; } })();
  const ready = !loading && !loadError;

  return (
    <WebsiteSettingsFrame
      websiteId={websiteId ?? ''}
      section="seo"
      title="SEO"
      description={t('web.seo.defaults_every_page_website')}
      actions={
        <Button type="submit" form="web-seo-form" loading={saving} disabled={!ready}>
          {!saving && <Save />}
          {saving ? t('common.saving') : t('common.save')}
        </Button>
      }
    >

      {loading ? (
        <ListSkeleton bare rows={4} />
      ) : loadError ? (
        <ResourceError icon={Globe} title={t('web.seo.seo_settings_not_loaded')} message={loadError} onRetry={() => void loadWebsite()} />
      ) : (
        <form id="web-seo-form" className="space-y-6" onSubmit={(event) => { event.preventDefault(); void saveSeo(); }}>
          <SettingsSection title={t('web.seo.global_seo')} description={t('web.seo.title_pattern_description_search')}>
            <Field label={t('web.seo.title_template')} htmlFor="seo-title" hint={t('web.seo.use_page_title_site')}>
              <Input
                id="seo-title"
                value={seoForm.seo_title}
                onChange={(e) => setSeoForm((f) => ({ ...f, seo_title: e.target.value }))}
                placeholder="%page_title% | %site_name%" // i18n-ignore
              />
            </Field>
            <Field label={t('web.seo.default_description')} htmlFor="seo-description">
              <Textarea
                id="seo-description"
                value={seoForm.seo_description}
                onChange={(e) => setSeoForm((f) => ({ ...f, seo_description: e.target.value }))}
                rows={3}
                placeholder={t('web.seo.brief_description_website_search')}
              />
            </Field>
            <SwitchField label={t('web.seo.allow_search_engine_indexing')} htmlFor="seo-indexing" hint={t('web.seo.off_writes_noindex_every')}>
              <Switch
                id="seo-indexing"
                checked={seoForm.seo_indexing}
                onCheckedChange={(checked) => setSeoForm((f) => ({ ...f, seo_indexing: checked }))}
              />
            </SwitchField>
          </SettingsSection>

          <SettingsSection title={t('web.seo.opengraph_defaults')} description={t('web.seo.link_website_shows_shared')}>
            <FieldRow>
              <Field label={t('web.seo.og_title')} htmlFor="og-title">
                <Input id="og-title" value={metaValue(seoForm.seo_meta, 'og_title')} onChange={(e) => setMeta('og_title', e.target.value)} placeholder={t('web.seo.opengraph_title')} />
              </Field>
              <Field label={t('web.seo.og_image_url')} htmlFor="og-image">
                <Input id="og-image" value={metaValue(seoForm.seo_meta, 'og_image')} onChange={(e) => setMeta('og_image', e.target.value)} placeholder="https://example.com/og-image.jpg" />
              </Field>
            </FieldRow>
            <Field label={t('web.seo.og_description')} htmlFor="og-description">
              <Textarea id="og-description" value={metaValue(seoForm.seo_meta, 'og_description')} onChange={(e) => setMeta('og_description', e.target.value)} rows={2} placeholder={t('web.seo.opengraph_description')} />
            </Field>
          </SettingsSection>

          <SettingsSection title={t('web.seo.advanced')} description={t('web.seo.robots_canonical_defaults_raw')} collapsible>
            <FieldRow>
              <Field label={t('web.seo.robots_meta_default')} htmlFor="robots-meta" hint={t('web.seo.robots_hint')}>
                <Input id="robots-meta" value={metaValue(seoForm.seo_meta, 'robots')} onChange={(e) => setMeta('robots', e.target.value)} placeholder={"index, follow" /* i18n-ignore */} />
              </Field>
              <Field label={t('web.seo.canonical_url_pattern')} htmlFor="canonical-pattern">
                <Input id="canonical-pattern" value={metaValue(seoForm.seo_meta, 'canonical_pattern')} onChange={(e) => setMeta('canonical_pattern', e.target.value)} placeholder="https://example.com/%path%" />
              </Field>
            </FieldRow>
            <Field
              label={t('web.seo.seo_meta_json')}
              htmlFor="seo-meta-json"
              hint={t('web.seo.edit_full_seo_meta')}
              error={metaParses ? undefined : 'This is not valid JSON; the fields above are paused until it is.'}
            >
              <Textarea
                id="seo-meta-json"
                value={seoForm.seo_meta}
                onChange={(e) => setSeoForm((f) => ({ ...f, seo_meta: e.target.value }))}
                rows={8}
                className="font-mono text-xs"
                aria-invalid={!metaParses}
              />
            </Field>
          </SettingsSection>
        </form>
      )}
    </WebsiteSettingsFrame>
  );
}
