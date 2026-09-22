import { useState, useEffect, useCallback } from 'react';
import { useParams } from 'react-router-dom';
import { Button } from '@/components/ui/button';
import { toast } from '@/components/ui/sonner';
import { ListSkeleton, ResourceError } from '@/components/layout/ResourceLayout';
import { SettingsSection } from '@/components/SettingsSection';
import { WebsiteSettingsFrame } from '../components/layout/WebsiteSettingsFrame';
import { webApi, type Website, type WebsiteFeatures } from '../lib/webApi';
import { analyticsApi } from '../lib/analyticsApi';
import { rememberWebsite, setWebsiteFeature } from '../lib/useWebsiteCrumb';
import { host } from '@/lib/host';
import { useAuth } from '@/auth/AuthContext';
import { hasPermission } from '@/lib/auth';
import { Switch } from '@/components/ui/switch';
import { Save, Settings as SettingsIcon } from 'lucide-react';
import { Input } from '@/components/ui/input';
import { Field, FieldRow, SwitchField } from '@/components/ui/field';
import { Textarea } from '@/components/ui/textarea';
import { ImageFieldWithPicker } from '../components/editor/AssetPicker';
import { useTranslation } from '@/i18n/I18nProvider';
import { errorMessage } from '@/i18n/errors';

/**
 * Website settings → General: name, address, status, the optional areas
 * (shop, analytics: switched on here, they get a tab of their own), images,
 * languages.
 * The other sections (theme, SEO, navigation, content, routing) are screens
 * of their own in the same frame (`WebsiteSettingsFrame`).
 *
 * A header and a footer are not settings: they are Components a Page Template
 * places in the page, so they are authored in the Template Builder like
 * everything else on the page. Naming them here as well would be a second,
 * competing definition of the same thing.
 */
interface GeneralForm {
  name: string;
  description: string;
  logo_url: string;
  favicon_url: string;
  default_language: string;
  supported_languages: string;
}

export default function SettingsPage() {
  const { t } = useTranslation();
  const { id: websiteId = '' } = useParams<{ id: string }>();

  const [loading, setLoading] = useState(true);
  const [loadError, setLoadError] = useState<string | null>(null);
  const [reloadKey, setReloadKey] = useState(0);

  const [savingGeneral, setSavingGeneral] = useState(false);
  const { user } = useAuth();
  const [features, setFeatures] = useState<WebsiteFeatures>({ shop: false, analytics: false });
  const [switching, setSwitching] = useState<keyof WebsiteFeatures | null>(null);
  const canSwitch: Record<keyof WebsiteFeatures, boolean> = {
    shop: false,
    analytics: hasPermission(user, 'web.analytics.manage'),
  };

  const [generalForm, setGeneralForm] = useState<GeneralForm>({
    name: '', description: '', logo_url: '', favicon_url: '',
    default_language: 'en', supported_languages: '',
  });

  const applyWebsite = useCallback((site: Website) => {
    rememberWebsite(site);
    if (site.features) setFeatures(site.features);
    setGeneralForm({
      name: site.name,
      description: site.description ?? '',
      logo_url: site.logo_url ?? '',
      favicon_url: site.favicon_url ?? '',
      default_language: site.default_language,
      supported_languages: (site.supported_languages ?? []).join(', '),
    });
  }, []);

  useEffect(() => {
    if (!websiteId) return;
    let cancelled = false;
    setLoading(true);
    setLoadError(null);
    void webApi.getWebsite(websiteId)
      .then((siteRes) => {
        if (cancelled) return;
        applyWebsite(siteRes.website);
      })
      .catch((e) => {
        if (!cancelled) setLoadError(errorMessage(e, t, { fallback: 'web.settings.failed_load_website_settings' }));
      })
      .finally(() => {
        if (!cancelled) setLoading(false);
      });
    return () => { cancelled = true; };
  }, [websiteId, reloadKey, applyWebsite]);

  const saveGeneral = async () => {
    if (!generalForm.name.trim()) {
      toast.error(t('ncanvas.name_required'));
      return;
    }
    setSavingGeneral(true);
    try {
      const res = await webApi.updateWebsite(websiteId, {
        name: generalForm.name,
        description: generalForm.description || null,
        logo_url: generalForm.logo_url || null,
        favicon_url: generalForm.favicon_url || null,
        default_language: generalForm.default_language,
        supported_languages: generalForm.supported_languages.split(',').map((l) => l.trim()).filter(Boolean),
      });
      applyWebsite(res.website);
      toast.success(t('web.settings.general_settings_saved'));
    } catch (e) {
      toast.error(errorMessage(e, t, { fallback: 'web.settings.failed_save' }));
    } finally {
      setSavingGeneral(false);
    }
  };

  // The shop and analytics have their own settings and endpoints; switching
  // one here takes effect at once, apart from this form's Save.
  const switchFeature = async (feature: keyof WebsiteFeatures, enabled: boolean) => {
    setSwitching(feature);
    try {
      const on = (await analyticsApi.updateSettings(websiteId, { enabled })).enabled;
      setFeatures((current) => ({ ...current, [feature]: on }));
      setWebsiteFeature(websiteId, feature, on);
      toast.success(on ? t('web.analytics.enabled_toast') : t('web.site_settings.features.analytics_off'));
    } catch (e) {
      toast.error(errorMessage(e, t, { fallback: 'common.error' }));
    } finally {
      setSwitching(null);
    }
  };

  const ready = !loading && !loadError;

  return (
    <>
      <WebsiteSettingsFrame
        websiteId={websiteId}
        section="general"
        title={t('web.settings.module.section.general')}
        description={t('web.settings.name_address_languages_images')}
        actions={
          <Button type="submit" form="web-site-settings" loading={savingGeneral} disabled={!ready}>
            {!savingGeneral && <Save />}
            {savingGeneral ? t('common.saving') : t('common.save')}
          </Button>
        }
      >

        {loading ? (
          <ListSkeleton bare rows={4} />
        ) : loadError ? (
          <ResourceError
            icon={SettingsIcon}
            title={t('web.settings.website_settings_not_loaded')}
            message={loadError}
            onRetry={() => setReloadKey((key) => key + 1)}
          />
        ) : (
          <form id="web-site-settings" className="space-y-6" onSubmit={(event) => { event.preventDefault(); void saveGeneral(); }}>
            <SettingsSection title={t('web.settings.identity')} description={t('ncanvas.identity_hint')}>
                <Field label={t('common.name')} htmlFor="site-name" required>
                  <Input id="site-name" value={generalForm.name} onChange={(e) => setGeneralForm((f) => ({ ...f, name: e.target.value }))} />
                </Field>
              <Field label={t('common.description')} htmlFor="site-description">
                <Textarea id="site-description" rows={3} value={generalForm.description} onChange={(e) => setGeneralForm((f) => ({ ...f, description: e.target.value }))} />
              </Field>
            </SettingsSection>

            <SettingsSection title={t('web.site_settings.features.title')} description={t('web.site_settings.features.description')}>
              <SwitchField
                label={t('web.analytics.tab')}
                htmlFor="site-feature-analytics"
                hint={canSwitch.analytics ? t('web.analytics.description') : t('web.site_settings.features.no_permission')}
              >
                <Switch
                  id="site-feature-analytics"
                  checked={features.analytics}
                  disabled={!canSwitch.analytics || switching !== null}
                  onCheckedChange={(checked) => void switchFeature('analytics', checked)}
                />
              </SwitchField>
            </SettingsSection>

            <SettingsSection title={t('web.settings.images')} description={t('web.settings.logo_favicon_browser_shows')}>
              <FieldRow>
                <ImageFieldWithPicker
                  fieldKey="logo_url"
                  label={t('web.settings.logo')}
                  value={generalForm.logo_url}
                  onChange={(_key, value) => setGeneralForm((f) => ({ ...f, logo_url: typeof value === 'string' ? value : '' }))}
                />
                <ImageFieldWithPicker
                  fieldKey="favicon_url"
                  label={t('web.settings.favicon')}
                  value={generalForm.favicon_url}
                  onChange={(_key, value) => setGeneralForm((f) => ({ ...f, favicon_url: typeof value === 'string' ? value : '' }))}
                />
              </FieldRow>
            </SettingsSection>

            {!host.versolect && (
            <SettingsSection title={t('web.settings.languages')} description={t('web.settings.language_site_written_ones')}>
              <FieldRow>
                <Field label={t('web.settings.default_language')} htmlFor="site-language">
                  <Input id="site-language" value={generalForm.default_language} onChange={(e) => setGeneralForm((f) => ({ ...f, default_language: e.target.value }))} />
                </Field>
                <Field label={t('web.settings.supported_languages')} htmlFor="site-languages" hint={t('web.settings.comma_separated_language_codes')}>
                  <Input id="site-languages" value={generalForm.supported_languages} placeholder={"en, de" /* i18n-ignore */} onChange={(e) => setGeneralForm((f) => ({ ...f, supported_languages: e.target.value }))} />
                </Field>
              </FieldRow>
            </SettingsSection>
            )}
          </form>
        )}
      </WebsiteSettingsFrame>
    </>
  );
}
