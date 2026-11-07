/**
 * The panel beside the page: how the website looks, what it says and what
 * comes with it. A chosen section takes the panel over with its background
 * and its layouts, drawn with its own words and pictures.
 */
import { useEffect, useLayoutEffect, useRef, useState } from 'react';
import { ArrowLeft, Check, Shuffle, Trash2 } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Switch } from '@/components/ui/switch';
import { useTranslation } from '@/i18n/I18nProvider';
import { cn } from '@/lib/utils';
import { NativeSelect } from '../layout/ImmersiveChrome';
import { ShellIconButton } from '../shell/EditorShell';
import {
  LIST_KEYS, withBrandColor, withLook, withSections, withSignature,
  type ListKey, type SectionChoice, type Signature, type Tone,
} from '../../lib/studio/brief';
import { BusinessFields, Group, ListFields, MediaFields } from './Fields';
import { fontStack, useFonts } from './fonts';
import { PaneHead, Segments } from '../layout/Chrome';
import { Outline } from './Outline';
import { Still } from './Still';
import { useStudio } from './StudioContext';

export type InspectorTab = 'structure' | 'style' | 'content' | 'website';

/** The groups of a tab: the same inset, a line between them across the whole panel. */
const GROUPS = 'divide-y divide-[var(--color-border)] [&>*]:px-4 [&>*]:py-5';
const CARD = 'rounded-[var(--radius-md)] shadow-[0_0_0_1px_var(--color-border)] transition-shadow hover:shadow-[0_0_0_1px_var(--color-fg)]';
const CARD_CHOSEN = 'shadow-[0_0_0_2px_var(--color-accent)] hover:shadow-[0_0_0_2px_var(--color-accent)]';
const SHOWN_LOOKS = 4;

/** A row of alternatives of which one holds; choosing it again hands the choice back to the look. */
function Choices<T extends string>({ label, value, chosen, options, onChange }: { label: string; value: T | null; chosen: T | null; options: { id: T; name: string }[]; onChange: (value: T | null) => void }) {
  return (
    <div className="grid gap-1.5">
      <span className="text-sm font-medium" aria-hidden>{label}</span>
      <Segments label={label} value={value} items={options.map(({ id, name }) => ({ key: id, label: name }))} onChange={(id) => onChange(chosen === id ? null : id)} />
    </div>
  );
}

function StyleTab({ onSurprise }: { onSurprise: () => void }) {
  const { t } = useTranslation();
  const { catalog, brief, update, plan } = useStudio();
  const { looks, palettes, fonts, kinds } = catalog.signature;
  const signature = brief.signature;
  const set = (patch: Partial<Signature>) => update((b) => withSignature(b, patch));
  const look = looks.find((l) => l.id === plan?.look);
  useFonts(fonts.map((font) => font.heading));
  const brand = brief.branding.colors[0] ?? null;
  const order = plan?.palettes ?? [];
  const sorted = [...palettes].sort((a, b) => ((order.indexOf(a.id) + 1) || 99) - ((order.indexOf(b.id) + 1) || 99));
  const [all, setAll] = useState(false);
  const ranking = plan?.ranking ?? looks.map((l) => l.id);
  const best = ranking.slice(0, SHOWN_LOOKS);
  // The look in use is always among those shown.
  const shown = all || !plan || best.includes(plan.look) ? (all ? ranking : best) : [...best.slice(0, -1), plan.look];
  const frame = (kind: 'header' | 'footer') => kinds.find((k) => k.id === kind)?.layouts ?? [];

  return (
    <div className={GROUPS}>
      <Group title={t('web.studio.style.look')} hint={look?.summary} action={<ShellIconButton icon={Shuffle} label={t('web.studio.draft.surprise')} onClick={onSurprise} className="-mr-2 -mt-1.5" />}>
        <ul className="grid grid-cols-[repeat(auto-fill,minmax(7.5rem,1fr))] gap-x-3 gap-y-4">
          {shown.map((id) => {
            const info = looks.find((l) => l.id === id);
            const active = plan?.look === id;

            return info && (
              <li key={id}>
                <button type="button" aria-pressed={active} onClick={() => { if (!active) update((b) => withLook(b, id, 0)); }} className="w-full text-left outline-none focus-visible:[&>div]:shadow-[0_0_0_3px_var(--color-accent)]">
                  <Still brief={withLook(brief, id, 0)} className={cn('aspect-[4/3]', CARD, active && CARD_CHOSEN)} />
                  <span className={cn('mt-1.5 block truncate text-xs', active && 'font-medium')}>{info.name}</span>
                </button>
              </li>
            );
          })}
        </ul>
        {ranking.length > SHOWN_LOOKS && <Button variant="outline" size="xs" className="justify-self-start" onClick={() => setAll(!all)}>{all ? t('web.studio.looks.best') : t('web.studio.looks.all', { count: ranking.length })}</Button>}
      </Group>

      <Group title={t('web.studio.style.colors')}>
        <div className="flex items-center gap-3">
          <label className={cn('relative size-8 shrink-0 cursor-pointer overflow-hidden rounded-full border border-[var(--color-border-strong)] focus-within:shadow-[0_0_0_3px_var(--color-accent)]', signature.palette === 'brand' && 'shadow-[0_0_0_2px_var(--color-bg),0_0_0_4px_var(--color-fg)]')} style={{ background: brand ?? 'conic-gradient(#e5484d,#f5a524,#30a46c,#0091ff,#8e4ec6,#e5484d)' }}>
            <input type="color" value={brand ?? '#c2370f'} aria-label={t('web.studio.style.brand')} onChange={(event) => { const color = event.target.value; update((b) => withBrandColor(b, color)); }} className="absolute inset-0 size-full cursor-pointer opacity-0" />
          </label>
          <span className="text-sm">{t('web.studio.style.brand')}</span>
          {brand && <Button variant="ghost" size="xs" className="ml-auto" onClick={() => update((b) => withBrandColor(b, null))}>{t('common.remove')}</Button>}
        </div>
        <ul className="grid grid-cols-[repeat(auto-fill,minmax(2rem,1fr))] gap-2.5">
          {sorted.map((palette) => (
            <li key={palette.id}>
              <button
                type="button"
                title={palette.name}
                aria-label={palette.name}
                aria-pressed={plan?.palette === palette.id}
                onClick={() => set({ palette: palette.id })}
                className={cn('aspect-square w-full overflow-hidden rounded-full border border-[var(--color-border)] outline-none transition-shadow focus-visible:shadow-[0_0_0_3px_var(--color-accent)]', plan?.palette === palette.id && 'shadow-[0_0_0_2px_var(--color-bg),0_0_0_4px_var(--color-fg)]')}
                style={{ background: `linear-gradient(135deg, ${palette.light} 33%, ${palette.primary} 33% 67%, ${palette.dark} 67%)` }}
              />
            </li>
          ))}
        </ul>
        <Choices label={t('web.studio.style.scheme')} value={plan?.scheme ?? null} chosen={signature.scheme} onChange={(scheme) => set({ scheme })} options={(['light', 'dark', 'both'] as const).map((id) => ({ id, name: t(`web.studio.style.scheme.${id}`) }))} />
      </Group>

      <Group title={t('web.studio.style.font')}>
        <ul className="max-h-72 overflow-y-auto rounded-[var(--radius-md)] border border-[var(--color-border)] p-1">
          {fonts.map((font) => (
            <li key={font.id}>
              <button type="button" aria-pressed={plan?.font === font.id} onClick={() => set({ font: font.id })} className={cn('flex min-h-12 w-full items-center justify-between gap-3 rounded-[6px] px-2.5 py-1.5 text-left hover:bg-[var(--color-bg-muted)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-[var(--color-accent)]', plan?.font === font.id && 'bg-[var(--color-bg-muted)]')}>
                <span className="min-w-0"><span className="block truncate text-lg leading-tight" style={{ fontFamily: fontStack(font.heading) }}>{font.heading}</span><span className="text-xs text-[var(--color-fg-muted)]">{font.name}</span></span>
                {plan?.font === font.id && <Check className="size-4 shrink-0" aria-hidden />}
              </button>
            </li>
          ))}
        </ul>
      </Group>

      <Group title={t('web.studio.style.details')}>
        <Choices label={t('web.studio.style.shape')} value={signature.shape} chosen={signature.shape} onChange={(shape) => set({ shape })} options={(['sharp', 'soft', 'round'] as const).map((id) => ({ id, name: t(`web.studio.style.shape.${id}`) }))} />
        <Toggle label={t('web.studio.style.motion')} hint={t('web.studio.style.motion_hint')} checked={signature.motion !== 'none'} onChange={(on) => set({ motion: on ? null : 'none' })} />
        {(['header', 'footer'] as const).map((kind) => (
          <label key={kind} className="grid gap-1.5 text-sm font-medium">
            {t(`web.studio.style.${kind}`)}
            <NativeSelect className="h-8 w-full text-sm" value={plan?.[kind] ?? ''} onChange={(event) => set({ [kind]: event.target.value })}>
              {frame(kind).map((layout) => <option key={layout.id} value={layout.id}>{layout.name}</option>)}
            </NativeSelect>
          </label>
        ))}
      </Group>
    </div>
  );
}

function Toggle({ label, hint, checked, disabled, onChange }: { label: string; hint?: string; checked: boolean; disabled?: boolean; onChange: (checked: boolean) => void }) {
  return (
    <label className="flex items-center justify-between gap-4">
      <span><span className="block text-sm font-medium">{label}</span>{hint && <span className="block text-xs text-[var(--color-fg-muted)]">{hint}</span>}</span>
      <Switch checked={checked} disabled={disabled} onCheckedChange={onChange} aria-label={label} />
    </label>
  );
}

const TONES: Tone[] = ['paper', 'soft', 'slab', 'brand'];

/** One section: its ground, its entries and its layouts. */
function SectionPanel({ page, section, onContent }: { page: string; section: SectionChoice; onContent: (list: ListKey) => void }) {
  const { t } = useTranslation();
  const { catalog, brief, update, plan } = useStudio();
  const planned = plan?.pages ?? [];
  const layouts = catalog.signature.kinds.find((k) => k.id === section.kind)?.layouts ?? [];
  const list = LIST_KEYS.find((key) => key === section.kind);
  const set = (patch: Partial<SectionChoice>) => update((b) => withSections(b, planned, page, (sections) => sections.map((s) => (s.id === section.id ? { ...s, ...patch } : s))));

  return (
    <div className={GROUPS}>
      <Group title={t('web.studio.structure.tone')}>
        <Segments label={t('web.studio.structure.tone')} value={section.tone} items={TONES.map((tone) => ({ key: tone, label: t(`web.studio.tone.${tone}`) }))} onChange={(tone) => set({ tone })} />
        {list && <Button variant="outline" size="sm" className="justify-self-start" onClick={() => onContent(list)}>{t('web.studio.structure.edit_list')}</Button>}
      </Group>
      {layouts.length > 1 && (
        <Group title={t('web.studio.structure.layout')}>
          <ul className="grid grid-cols-[repeat(auto-fill,minmax(14rem,1fr))] gap-x-3 gap-y-4">
            {layouts.map((layout) => {
              const active = section.layout === layout.id;

              return (
                <li key={layout.id}>
                  <button type="button" aria-pressed={active} onClick={() => set({ layout: layout.id })} className="w-full text-left outline-none focus-visible:[&>div]:shadow-[0_0_0_3px_var(--color-accent)]">
                    <Still
                      brief={withSections(brief, planned, page, (sections) => sections.map((s) => (s.id === section.id ? { ...s, layout: layout.id } : s)))}
                      page={page}
                      section={section.id}
                      className={cn('aspect-[16/10]', CARD, active && CARD_CHOSEN)}
                    />
                    <span className={cn('mt-1.5 block text-xs', active && 'font-medium')}>{layout.name}</span>
                  </button>
                </li>
              );
            })}
          </ul>
        </Group>
      )}
    </div>
  );
}

function ContentTab({ list }: { list: ListKey | null }) {
  const { t } = useTranslation();
  const { plan } = useStudio();
  const root = useRef<HTMLDivElement>(null);
  // The trade's own order: what tells most about it comes first.
  const keys: ListKey[] = plan ? ['services', ...plan.offer.lists.map((entry) => entry.kind)] : LIST_KEYS;
  useEffect(() => {
    const element = list === null ? null : root.current?.querySelector<HTMLDetailsElement>(`#studio-list-${list}`);
    if (!element) return;
    element.open = true;
    // scrollIntoView would also push the clipped app shell on a phone; only the inspector scrolls.
    const box = element.closest('[data-studio-scroll]');
    if (box) box.scrollTop += element.getBoundingClientRect().top - box.getBoundingClientRect().top - 12;
  }, [list]);

  return (
    <div ref={root} className={GROUPS}>
      <Group title={t('web.studio.content.lists')} hint={t('web.studio.content.lists_hint')}>
        <div>
          {keys.map((key) => <ListFields key={key} list={key} title={plan?.offer.lists.find((entry) => entry.kind === key)?.name ?? t(`web.studio.list.title.${key}`)} hint={t(`web.studio.list.hint.${key}`)} defaults={key === 'services' || key === 'faq' ? plan?.defaults[key] : undefined} />)}
        </div>
      </Group>
      <BusinessFields />
      <MediaFields />
    </div>
  );
}

/** What comes with the website besides its pages: legal texts, the form, languages, going live. */
function WebsiteTab() {
  const { t } = useTranslation();
  const { catalog, brief, update } = useStudio();
  const options = brief.options;
  const setOptions = (patch: Partial<typeof options>) => update((b) => ({ ...b, options: { ...b.options, ...patch } }));
  const { default: main, additional } = brief.languages;
  const spoken = catalog.languages.filter((language) => ['de', 'en'].includes(language.key));

  return (
    <div className={GROUPS}>
      <Group title={t('web.studio.pages.included')}>
        <Toggle label={t('web.studio.pages.legal')} hint={t('web.studio.pages.legal_hint')} checked={options.legal_pages} onChange={(on) => setOptions({ legal_pages: on })} />
        <Toggle label={t('web.studio.pages.form')} checked={options.contact_form} onChange={(on) => setOptions({ contact_form: on })} />
      </Group>
      <Group title={t('web.studio.pages.languages')}>
        <label className="grid gap-1.5 text-sm font-medium">
          {t('web.studio.pages.main_language')}
          <NativeSelect className="h-8 w-full text-sm" value={main} onChange={(event) => { const language = event.target.value; update((b) => ({ ...b, languages: { default: language, additional: b.languages.additional.filter((l) => l !== language) } })); }}>
            {spoken.map((language) => <option key={language.key} value={language.key}>{language.label}</option>)}
          </NativeSelect>
        </label>
        {spoken.filter((language) => language.key !== main).map((language) => (
          <Toggle key={language.key} label={t('web.studio.pages.also', { language: language.label })} checked={additional.includes(language.key)} onChange={(on) => update((b) => ({ ...b, languages: { ...b.languages, additional: on ? [...b.languages.additional, language.key] : b.languages.additional.filter((l) => l !== language.key) } }))} />
        ))}
      </Group>
      <Group title={t('web.studio.pages.after')}>
        <Toggle label={t('web.studio.pages.publish')} hint={t('web.studio.pages.publish_hint')} checked={options.publish} onChange={(on) => setOptions({ publish: on })} />
      </Group>
    </div>
  );
}

export function Inspector({ tab, onTab, page, onPage, selected, onSelect, list, onContent, onSurprise, withStructure = false }: {
  tab: InspectorTab;
  onTab: (tab: InspectorTab) => void;
  page: string;
  onPage: (page: string) => void;
  selected: string | null;
  onSelect: (place: string | null) => void;
  /** The list the content tab opens on. */
  list: ListKey | null;
  onContent: (list: ListKey) => void;
  /** Another look, by chance. */
  onSurprise: () => void;
  /** On a small window the structure has no column of its own and becomes the first tab. */
  withStructure?: boolean;
}) {
  const { t } = useTranslation();
  const { catalog, update, plan } = useStudio();
  const scroller = useRef<HTMLDivElement>(null);
  const planned = plan?.pages ?? [];
  const current = planned.find((p) => p.key === page);
  const section = current && !current.legal ? current.sections.find((s) => `${page}/${s.id}` === selected) : undefined;
  const tabs: InspectorTab[] = withStructure ? ['structure', 'style', 'content', 'website'] : ['style', 'content', 'website'];
  const shown = tabs.includes(tab) ? tab : 'style';
  // Before the content tab scrolls to the list it was opened for.
  useLayoutEffect(() => { scroller.current?.scrollTo({ top: 0 }); }, [shown, selected]);
  const name = section && (catalog.signature.kinds.find((k) => k.id === section.kind)?.name ?? section.kind);

  return (
    <div className="flex h-full min-h-0 flex-col bg-[var(--color-bg)]">
      {section ? (
        <PaneHead className="pl-2">
          <ShellIconButton icon={ArrowLeft} label={t('web.studio.structure.back')} onClick={() => onSelect(null)} />
          <h2 className="min-w-0 flex-1 truncate font-sans text-[13px] font-medium tracking-normal">{name}</h2>
          <ShellIconButton icon={Trash2} label={t('web.studio.structure.remove', { name: name ?? '' })} onClick={() => { update((b) => withSections(b, planned, page, (all) => all.filter((s) => s.id !== section.id))); onSelect(null); }} />
        </PaneHead>
      ) : (
        <PaneHead className="px-2">
          <Segments tabs label={t('web.studio.inspector')} className="flex-1" value={shown} items={tabs.map((key) => ({ key, label: t(`web.studio.tab.${key}`) }))} onChange={onTab} />
        </PaneHead>
      )}
      <div ref={scroller} data-studio-scroll="" className="min-h-0 flex-1 overflow-y-auto">
        {section ? <SectionPanel key={section.id} page={page} section={section} onContent={onContent} /> : (
          <>
            {shown === 'structure' && <Outline page={page} onPage={onPage} selected={selected} onSelect={onSelect} onContent={onContent} />}
            {shown === 'style' && <StyleTab onSurprise={onSurprise} />}
            {shown === 'content' && <ContentTab list={list} />}
            {shown === 'website' && <WebsiteTab />}
          </>
        )}
      </div>
    </div>
  );
}
