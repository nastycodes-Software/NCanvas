import { useEffect, useState } from 'react';
import { Download } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { useTranslation } from '@/i18n/I18nProvider';
import { host } from '@/lib/host';

type Config = NonNullable<typeof host.update>;
interface Release { version: string; url: string }

/** `ncanvas_update` looks for a release, `update-plugin` of WordPress installs it. */
async function ask<T>({ url, plugin, nonce }: Config, action: 'ncanvas_update' | 'update-plugin'): Promise<T | undefined> {
  const response = await fetch(url, { method: 'POST', body: new URLSearchParams({ action, plugin, slug: 'ncanvas', _ajax_nonce: nonce }) });
  const answer = await response.json() as { success?: boolean; data?: T & { errorMessage?: string } };
  if (!answer.success) throw new Error(answer.data?.errorMessage);
  return answer.data;
}

/** Whether there is a new version, and the button that installs it. */
export function Update({ config }: { config: Config }) {
  const { t } = useTranslation();
  /** Undefined while it is looking, null if there is none. */
  const [release, setRelease] = useState<Release | null>();
  const [error, setError] = useState('');
  const [installing, setInstalling] = useState(false);

  useEffect(() => {
    ask<Release>(config, 'ncanvas_update').then((found) => setRelease(found ?? null), () => setError(t('ncanvas.update_check_failed')));
  }, [config, t]);

  const install = async () => {
    setError('');
    setInstalling(true);
    try {
      await ask(config, 'update-plugin');
      // The WordPress screen around this document, for the new scripts.
      window.parent.location.reload();
    } catch (reason) {
      setError((reason instanceof Error && !(reason instanceof SyntaxError || reason instanceof TypeError) && reason.message) || t('ncanvas.update_failed'));
      setInstalling(false);
    }
  };

  return (
    <div className="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-[var(--color-border)] pt-4 text-sm">
      <div role="status" className="min-w-0 flex-1">
        {release && (
          <p>
            {t('ncanvas.update_available', { version: release.version })}{' '}
            <a href={release.url} target="_blank" rel="noreferrer" className="underline underline-offset-4">{t('ncanvas.update_news')}</a>
          </p>
        )}
        {release === null && t('ncanvas.update_none')}
        {release === undefined && !error && t('ncanvas.update_checking')}
        {error && <p className="text-[var(--color-danger)]">{error}</p>}
      </div>
      {release && (
        <Button size="sm" loading={installing} onClick={() => void install()}>
          {!installing && <Download />} {installing ? t('ncanvas.update_installing') : t('ncanvas.update_install')}
        </Button>
      )}
    </div>
  );
}
