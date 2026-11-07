/** Another picture for one place: the owner's own, a new upload, or one of the library. */
import { useState } from 'react';
import { Dialog, DialogBody, DialogContent, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Button } from '@/components/ui/button';
import { useTranslation } from '@/i18n/I18nProvider';
import { resolveAssetUrl, useAssetBase } from '../../lib/assets';
import { withPicture } from '../../lib/studio/brief';
import { UploadButton } from './Fields';
import { useStudio } from './StudioContext';

export function PicturePicker({ place, onClose }: { place: string | null; onClose: () => void }) {
  const { t } = useTranslation();
  const { catalog, brief, update } = useStudio();
  const base = useAssetBase();
  const [query, setQuery] = useState('');
  if (place === null) return null;
  const own = [...new Set([...brief.branding.images, ...Object.values(brief.signature.pictures).filter((picture) => !picture.startsWith('lib:'))])];
  const scenes = catalog.signature.scenes.filter((scene) => scene.name.toLowerCase().includes(query.trim().toLowerCase()));
  const pick = (picture: string | null) => { update((b) => withPicture(b, place, picture)); onClose(); };
  const tile = 'relative block aspect-[4/3] w-full overflow-hidden rounded-[var(--radius-md)] bg-[var(--color-bg-muted)] outline-none transition-shadow hover:shadow-[0_0_0_3px_var(--color-fg)] focus-visible:shadow-[0_0_0_3px_var(--color-accent)]';

  return (
    <Dialog open onOpenChange={(open) => { if (!open) onClose(); }}>
      <DialogContent className="max-w-4xl" aria-describedby={undefined}>
        <DialogHeader><DialogTitle>{t('web.studio.picture.title')}</DialogTitle></DialogHeader>
        <DialogBody className="grid gap-6">
          <div className="flex flex-wrap items-center gap-2">
            <UploadButton label={t('web.studio.fields.upload')} onUploaded={([url]) => pick(url)} />
            {brief.signature.pictures[place] !== undefined && <Button variant="ghost" size="sm" onClick={() => pick(null)}>{t('web.studio.picture.reset')}</Button>}
          </div>
          {own.length > 0 && (
            <ul className="grid grid-cols-2 gap-3 sm:grid-cols-4">
              {own.map((url) => <li key={url}><button type="button" className={tile} onClick={() => pick(url)} aria-label={t('web.studio.picture.own')}><img src={resolveAssetUrl(url, base)} alt="" className="absolute inset-0 size-full object-cover" /></button></li>)}
            </ul>
          )}
          <div className="grid gap-3">
            <input type="search" value={query} onChange={(event) => setQuery(event.target.value)} placeholder={t('web.studio.picture.search')} aria-label={t('web.studio.picture.search')} className="neo-input h-9 w-full rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-bg)] px-3 text-sm" />
            <ul className="grid max-h-[26rem] grid-cols-2 gap-3 overflow-y-auto p-1 sm:grid-cols-4">
              {scenes.map((scene) => <li key={scene.id}><button type="button" className={tile} title={scene.name} aria-label={scene.name} onClick={() => pick(`lib:${scene.id}`)}><img src={resolveAssetUrl(scene.url, base)} alt="" loading="lazy" className="absolute inset-0 size-full object-cover" /></button></li>)}
            </ul>
          </div>
        </DialogBody>
      </DialogContent>
    </Dialog>
  );
}
