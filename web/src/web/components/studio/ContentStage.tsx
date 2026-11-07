/**
 * "Inhalte": what the business offers and what else it can show. The trade
 * proposes its services; the lists that matter most to it come first, by the
 * name it uses for them. Everything can be left for later.
 */
import { useState } from 'react';
import { Plus, X } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { useTranslation } from '@/i18n/I18nProvider';
import { useMediaQuery } from '@/lib/useMediaQuery';
import { cn } from '@/lib/utils';
import { LIST_FIELDS, listPage, withList, type ListItem, type ListKey } from '../../lib/studio/brief';
import { ListFields } from './Fields';
import { SHEET } from '../layout/Chrome';
import { SplitStage, StageHead } from './Frame';
import { Still } from './Still';
import { useStudio } from './StudioContext';

const LINE = 'w-full border-0 bg-transparent p-0 outline-none placeholder:text-[var(--color-fg-subtle)]';

/** The services as they will stand on the website: a name, and a sentence below it. */
function Services() {
  const { t } = useTranslation();
  const { brief, update, plan } = useStudio();
  const own = brief.signature.services;
  const items = own.length > 0 ? own : plan?.defaults.services ?? [];
  const save = (next: ListItem[]) => update((b) => withList(b, 'services', next));
  const change = (index: number, patch: ListItem) => save(items.map((item, i) => (i === index ? { ...item, ...patch } : item)));

  return (
    <section aria-labelledby="studio-services">
      <h2 id="studio-services" className="font-sans text-sm font-semibold tracking-normal">{t('web.studio.list.title.services')}</h2>
      <p className="mt-0.5 text-sm text-[var(--color-fg-muted)]">{t('web.studio.content.services_hint')}</p>
      <ul className="mt-5 border-t border-[var(--color-border)]">
        {items.map((item, index) => (
          <li key={index} className="flex items-start gap-3 border-b border-[var(--color-border)] py-3 transition-colors focus-within:border-[var(--color-accent)]">
            <div className="min-w-0 flex-1">
              <input className={`${LINE} min-h-8 text-xl font-medium tracking-[-0.02em]`} value={item.title} maxLength={80} placeholder={t('web.studio.content.service_title')} aria-label={`${t('web.studio.content.service_title')} ${index + 1}`} onChange={(event) => change(index, { title: event.target.value })} />
              <input className={`${LINE} min-h-7 text-sm text-[var(--color-fg-muted)]`} value={item.text} maxLength={400} placeholder={t('web.studio.content.service_text')} aria-label={`${t('web.studio.content.service_text')} ${index + 1}`} onChange={(event) => change(index, { text: event.target.value })} />
            </div>
            {items.length > 1 && <Button type="button" variant="ghost" size="icon-sm" className="-mr-2" aria-label={t('web.studio.content.service_remove', { name: item.title || String(index + 1) })} onClick={() => save(items.filter((_, i) => i !== index))}><X /></Button>}
          </li>
        ))}
      </ul>
      {items.length < LIST_FIELDS.services.max && <Button type="button" variant="outline" size="sm" className="mt-4" onClick={() => save([...items, { title: '', text: '' }])}><Plus />{t('web.studio.content.service_add')}</Button>}
    </section>
  );
}

export function ContentStage() {
  const { t } = useTranslation();
  const { brief, plan } = useStudio();
  const wide = useMediaQuery('(min-width: 1024px)');
  const [shown, setShown] = useState<ListKey>('services');
  const lists = plan?.offer.lists ?? [];
  const first = plan?.offer.recommended ?? 0;
  const page = listPage(shown, plan?.pages ?? []);
  const fields = (entries: typeof lists) => (
    <div className="mt-4">
      {entries.map(({ kind, name }) => (
        <ListFields key={kind} list={kind} title={name ?? t(`web.studio.list.title.${kind}`)} hint={t(`web.studio.list.hint.${kind}`)} defaults={kind === 'faq' ? plan?.defaults.faq : undefined} onOpen={() => setShown(kind)} />
      ))}
    </div>
  );

  return (
    <SplitStage preview={wide ? <Still key={page} brief={brief} page={page} className={cn('absolute inset-4', SHEET)} /> : null}>
        <div className="max-w-[46rem]">
          <StageHead title={t('web.studio.content.title')} lead={t('web.studio.content.lead')} />
          <div className="mt-10" onFocus={() => setShown('services')}><Services /></div>
          <section className="mt-12" aria-labelledby="studio-first">
            <h2 id="studio-first" className="font-sans text-sm font-semibold tracking-normal">{t('web.studio.content.first')}</h2>
            <p className="mt-0.5 text-sm text-[var(--color-fg-muted)]">{t('web.studio.content.first_hint')}</p>
            {fields(lists.slice(0, first))}
          </section>
          <section className="mt-12" aria-labelledby="studio-more">
            <h2 id="studio-more" className="font-sans text-sm font-semibold tracking-normal">{t('web.studio.content.more')}</h2>
            {fields(lists.slice(first))}
          </section>
        </div>
    </SplitStage>
  );
}
