import { useParams } from 'react-router-dom';
import { useTranslation } from '@/i18n/I18nProvider';
import { WebsiteSettingsFrame } from '../components/layout/WebsiteSettingsFrame';
import { FontLibrarySettings } from '../components/settings/FontLibrarySettings';

/** Website settings → Fonts: the library the designs pick from. */
export default function FontsPage() {
  const { t } = useTranslation();
  const { id: websiteId = '' } = useParams<{ id: string }>();
  return (
    <WebsiteSettingsFrame websiteId={websiteId} section="fonts" title={t('web.settings.module.section.fonts')} description={t('web.settings.fonts.description')}>
      <FontLibrarySettings />
    </WebsiteSettingsFrame>
  );
}
