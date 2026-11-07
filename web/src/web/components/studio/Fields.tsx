/** The owner's facts and pictures, asked the same way in the first stage and in the draft's panel. */
import { useId, useState, type ReactNode } from 'react';
import { ImagePlus, Loader2, Plus, Trash2, X } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { toast } from '@/components/ui/sonner';
import { useTranslation } from '@/i18n/I18nProvider';
import { errorMessage } from '@/i18n/errors';
import { cn } from '@/lib/utils';
import { resolveAssetUrl, useAssetBase } from '../../lib/assets';
import { LIST_FIELDS, placesFrom, withFacts, withList, withProject, type ListItem, type ListKey, type StudioBrief } from '../../lib/studio/brief';
import { webApi } from '../../lib/webApi';
import { useStudio } from './StudioContext';

export function Labelled({ label, hint, children, className }: { label: string; hint?: string; children: (id: string) => ReactNode; className?: string }) {
  const id = useId();

  return (
    <div className={cn('grid content-start gap-1.5', className)}>
      <label htmlFor={id} className="text-sm font-medium">{label}</label>
      {children(id)}
      {hint && <p className="text-xs text-[var(--color-fg-muted)]">{hint}</p>}
    </div>
  );
}

export function Group({ title, hint, children, action }: { title: string; hint?: string; children: ReactNode; action?: ReactNode }) {
  return (
    <section className="@container grid gap-4">
      <div className="flex items-start justify-between gap-3">
        <div>
          <h3 className="font-sans text-sm font-semibold tracking-normal">{title}</h3>
          {hint && <p className="mt-0.5 text-xs text-[var(--color-fg-muted)]">{hint}</p>}
        </div>
        {action}
      </div>
      {children}
    </section>
  );
}

const FACTS: { key: keyof StudioBrief['facts']; type?: string; auto?: string; wide?: boolean }[] = [
  { key: 'phone', type: 'tel', auto: 'tel' }, { key: 'email', type: 'email', auto: 'email' },
  { key: 'street', auto: 'street-address', wide: true }, { key: 'postal_code', auto: 'postal-code' }, { key: 'city', auto: 'address-level2' }, { key: 'hours', wide: true },
];

export function BusinessFields() {
  const { t } = useTranslation();
  const { brief, update } = useStudio();

  return (
    <Group title={t('web.studio.fields.business')} hint={t('web.studio.fields.business_hint')}>
      <Labelled label={t('web.studio.fields.tagline')}>
        {(id) => <Input id={id} value={brief.project.tagline} maxLength={160} onChange={(event) => update((b) => withProject(b, { tagline: event.target.value }))} />}
      </Labelled>
      <Labelled label={t('web.studio.fields.description')}>
        {(id) => <Textarea id={id} rows={3} value={brief.project.description} maxLength={600} onChange={(event) => update((b) => withProject(b, { description: event.target.value }))} />}
      </Labelled>
      <div className="grid gap-4 @md:grid-cols-2">
        {FACTS.map(({ key, type, auto, wide }) => (
          <Labelled key={key} label={t(`web.studio.fields.${key}`)} className={wide ? '@md:col-span-2' : undefined}>
            {(id) => <Input id={id} type={type ?? 'text'} autoComplete={auto} value={brief.facts[key]} maxLength={200} onChange={(event) => update((b) => withFacts(b, { [key]: event.target.value }))} />}
          </Labelled>
        ))}
      </div>
    </Group>
  );
}

/** Uploads pictures into the workspace and hands back their paths. */
export function UploadButton({ label, multiple = false, onUploaded, className }: { label: string; multiple?: boolean; onUploaded: (urls: string[]) => void; className?: string }) {
  const { t } = useTranslation();
  const [busy, setBusy] = useState(false);
  const upload = async (files: File[]) => {
    if (files.length === 0) return;
    setBusy(true);
    const urls: string[] = [];
    for (const file of files) {
      try {
        const { url } = await webApi.uploadAsset(null, file);
        urls.push(url);
      } catch (error) {
        toast.error(errorMessage(error, t, { fallback: 'web.studio.fields.upload_failed' }), { description: file.name });
      }
    }
    setBusy(false);
    if (urls.length > 0) onUploaded(urls);
  };

  return (
    <label className={cn('neo-btn neo-btn--outline neo-btn--sm cursor-pointer focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-[var(--color-accent)]', busy && 'pointer-events-none opacity-60', className)}>
      {busy ? <Loader2 className="animate-spin" /> : <ImagePlus />}{label}
      <input type="file" accept="image/*" multiple={multiple} className="sr-only" disabled={busy} onChange={(event) => { void upload([...(event.target.files ?? [])]); event.target.value = ''; }} />
    </label>
  );
}

export function MediaFields() {
  const { t } = useTranslation();
  const { brief, update } = useStudio();
  const base = useAssetBase();
  const { logo, logo_dark: logoDark, images } = brief.branding;
  const setBranding = (patch: Partial<StudioBrief['branding']>) => update((b) => ({ ...b, branding: { ...b.branding, ...patch } }));

  return (
    <Group title={t('web.studio.fields.media')} hint={t('web.studio.fields.media_hint')}>
      <div className="grid gap-3 @md:grid-cols-2">
        {([['logo', logo, 'bg-white'], ['logo_dark', logoDark, 'bg-[#14130f]']] as const).map(([key, value, ground]) => (
          <div key={key} className="grid gap-2">
            <span className="text-sm font-medium">{t(`web.studio.fields.${key}`)}</span>
            {value ? (
              <span className={cn('relative flex h-20 items-center justify-center rounded-[var(--radius-md)] border border-[var(--color-border)] p-4', ground)}>
                <img src={resolveAssetUrl(value, base)} alt="" className="max-h-full max-w-full object-contain" />
                <Button variant="outline" size="icon-xs" className="absolute right-1.5 top-1.5 bg-[var(--color-bg)]" aria-label={t('common.remove')} onClick={() => setBranding({ [key]: null })}><X /></Button>
              </span>
            ) : <UploadButton label={t('web.studio.fields.upload')} className="justify-self-start" onUploaded={([url]) => setBranding({ [key]: url })} />}
          </div>
        ))}
      </div>
      <div className="grid gap-2">
        <span className="text-sm font-medium">{t('web.studio.fields.photos')}</span>
        {images.length > 0 && (
          <ul className="grid grid-cols-4 gap-2">
            {images.map((url) => (
              <li key={url} className="relative">
                <img src={resolveAssetUrl(url, base)} alt="" className="aspect-square w-full rounded-[var(--radius-md)] object-cover" />
                <Button variant="outline" size="icon-xs" className="absolute right-1 top-1 bg-[var(--color-bg)]" aria-label={t('common.remove')} onClick={() => setBranding({ images: images.filter((image) => image !== url) })}><X /></Button>
              </li>
            ))}
          </ul>
        )}
        <UploadButton label={t('web.studio.fields.upload_photos')} multiple className="justify-self-start" onUploaded={(urls) => update((b) => ({ ...b, branding: { ...b.branding, images: [...new Set([...b.branding.images, ...urls])].slice(0, 40) } }))} />
      </div>
    </Group>
  );
}

/** The places the business works in, typed as people write them: one after another. */
function Places() {
  const { t } = useTranslation();
  const { brief, update } = useStudio();
  const own = brief.signature.area.map((item) => item.name).join('\n');
  const [text, setText] = useState(own);
  // A step back changes the list from outside; the text follows unless it says the same already.
  const shown = placesFrom(text).map((item) => item.name).join('\n') === own ? text : own;

  return <Textarea rows={5} aria-label={t('web.studio.list.places')} placeholder={t('web.studio.list.places')} value={shown} onChange={(event) => { const next = event.target.value; setText(next); update((b) => withList(b, 'area', placesFrom(next))); }} />;
}

/** One of the owner's lists: services, prices, voices … The first change takes over what the website proposed. */
export function ListFields({ list, title, hint, defaults = [], onOpen }: { list: ListKey; title: string; hint?: string; defaults?: ListItem[]; onOpen?: () => void }) {
  const { t } = useTranslation();
  const { brief, update } = useStudio();
  const base = useAssetBase();
  const { fields, long, max } = LIST_FIELDS[list];
  const own = brief.signature[list];
  const items = own.length > 0 ? own : defaults;
  const save = (next: ListItem[]) => update((b) => withList(b, list, next));
  const change = (index: number, field: string, value: string) => save(items.map((item, i) => (i === index ? { ...item, [field]: value } : item)));

  return (
    <details className="group border-t border-[var(--color-border)] py-1 last:border-b" id={`studio-list-${list}`} onToggle={(event) => { if (event.currentTarget.open) onOpen?.(); }}>
      <summary className="flex min-h-11 cursor-pointer items-center justify-between gap-3 text-sm font-medium">
        {title}
        <span className="flex items-center gap-2 text-xs font-normal text-[var(--color-fg-muted)]">{own.length > 0 ? own.length : null}<Plus className="size-4 transition-transform group-open:rotate-45" aria-hidden /></span>
      </summary>
      {hint && <p className="max-w-[60ch] text-sm text-[var(--color-fg-muted)]">{hint}</p>}
      {list === 'area' ? <div className="pb-5 pt-3"><Places /></div> : <div className="grid gap-5 pb-5 pt-3">
        {items.map((item, index) => (
          <div key={index} className="grid gap-2 border-l-2 border-[var(--color-border)] pl-3">
            {fields.map((field) => {
              const label = t(`web.studio.list.${field}`);
              if (field === 'image') {
                return item.image ? (
                  <span key={field} className="flex items-center gap-2">
                    <img src={resolveAssetUrl(item.image, base)} alt="" className="size-12 rounded-[var(--radius-md)] object-cover" />
                    <Button variant="ghost" size="xs" onClick={() => change(index, 'image', '')}>{t('common.remove')}</Button>
                  </span>
                ) : <UploadButton key={field} label={label} className="justify-self-start" onUploaded={([url]) => change(index, 'image', url)} />;
              }
              const props = { 'aria-label': `${label} ${index + 1}`, placeholder: label, value: item[field] ?? '', onChange: (event: { target: { value: string } }) => change(index, field, event.target.value) };

              return long.includes(field) ? <Textarea key={field} rows={2} {...props} /> : <Input key={field} {...props} />;
            })}
            <Button variant="ghost" size="xs" className="justify-self-start" onClick={() => save(items.filter((_, i) => i !== index))}><Trash2 />{t('common.remove')}</Button>
          </div>
        ))}
        {items.length < max && (
          <Button variant="outline" size="sm" className="justify-self-start" onClick={() => save([...items, Object.fromEntries(fields.map((field) => [field, field === 'group' ? items[items.length - 1]?.group ?? '' : '']))])}><Plus />{t('common.add')}</Button>
        )}
      </div>}
    </details>
  );
}
