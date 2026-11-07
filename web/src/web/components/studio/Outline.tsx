/**
 * What the website consists of: its pages, and the sections of the page
 * shown. Rows look and measure like the application's own navigation; what a
 * row can do beyond being chosen appears when it is pointed at or focused.
 */
import type { ReactNode } from 'react';
import { DndContext, KeyboardSensor, PointerSensor, closestCenter, useSensor, useSensors, type DragEndEvent } from '@dnd-kit/core';
import { SortableContext, sortableKeyboardCoordinates, useSortable, verticalListSortingStrategy } from '@dnd-kit/sortable';
import { CSS } from '@dnd-kit/utilities';
import { File, FileLock2, GripVertical, House, Plus, X } from 'lucide-react';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { useTranslation } from '@/i18n/I18nProvider';
import { cn } from '@/lib/utils';
import { LIST_KEYS, moveSection, sectionId, togglePage, withSections, type ListKey, type PageType, type SectionChoice } from '../../lib/studio/brief';
import { useStudio } from './StudioContext';

const ROW = 'group relative flex h-8 items-center rounded-md text-sm transition-colors hover:bg-[var(--color-bg-muted)]';
const CURRENT = 'bg-[var(--color-bg-muted)] font-medium text-[var(--color-fg)] before:absolute before:inset-y-2 before:left-0 before:w-[2px] before:rounded-full before:bg-[var(--color-accent)]';
const TEXT = 'flex h-full min-w-0 flex-1 items-center gap-2 rounded-md text-left focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-accent)]';
const TOOL = 'grid size-7 shrink-0 place-items-center rounded-md text-[var(--color-fg-muted)] hover:text-[var(--color-fg)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-accent)]';
/** Hidden until it is wanted, but always there for a finger. */
const ON_DEMAND = 'opacity-0 transition-opacity group-focus-within:opacity-100 group-hover:opacity-100 [@media(hover:none)]:opacity-100';

function AddMenu({ label, options }: { label: string; options: { key: string; name: string; hint?: string; onSelect: () => void }[] }) {
  return (
    <DropdownMenu>
      <DropdownMenuTrigger asChild>
        <button type="button" className={cn(TOOL, 'hover:bg-[var(--color-bg-muted)] disabled:opacity-40')} aria-label={label} title={label} disabled={options.length === 0}><Plus className="size-4" /></button>
      </DropdownMenuTrigger>
      <DropdownMenuContent side="right" align="start" collisionPadding={12} className="max-h-[min(28rem,70vh)] w-60 overflow-y-auto">
        {options.map((option) => (
          <DropdownMenuItem key={option.key} onSelect={option.onSelect}>
            <span className="min-w-0 flex-1 truncate">{option.name}</span>
            {option.hint && <span className="shrink-0 text-xs text-[var(--color-fg-muted)]">{option.hint}</span>}
          </DropdownMenuItem>
        ))}
      </DropdownMenuContent>
    </DropdownMenu>
  );
}

function Part({ title, add, children }: { title: string; add?: ReactNode; children: ReactNode }) {
  return (
    <section aria-label={title}>
      <div className="flex h-8 items-center justify-between pl-2 pr-0.5">
        <h3 className="font-sans text-xs font-medium tracking-normal text-[var(--color-fg-muted)]">{title}</h3>
        {add}
      </div>
      {children}
    </section>
  );
}

function SectionRow({ section, name, layout, current, onSelect, onRemove }: { section: SectionChoice; name: string; layout: string; current: boolean; onSelect: () => void; onRemove: () => void }) {
  const { t } = useTranslation();
  const { attributes, listeners, setNodeRef, transform, transition, isDragging } = useSortable({ id: section.id });

  return (
    <li ref={setNodeRef} style={{ transform: CSS.Translate.toString(transform), transition }} className={cn(ROW, current && CURRENT, isDragging && 'z-10 bg-[var(--color-bg)] shadow-lg')}>
      <button type="button" {...attributes} {...listeners} aria-label={t('web.studio.structure.drag', { name })} className={cn(TOOL, 'w-8 cursor-grab touch-none', !isDragging && 'text-[var(--color-fg-subtle)]')}><GripVertical className="size-4" /></button>
      <button type="button" onClick={onSelect} aria-current={current ? 'true' : undefined} className={TEXT}>
        <span className="max-w-full shrink-0 truncate">{name}</span>
        <span className="ml-auto min-w-0 truncate pr-2 text-xs font-normal text-[var(--color-fg-muted)] group-focus-within:pr-0 group-hover:pr-0">{layout}</span>
      </button>
      <button type="button" aria-label={t('web.studio.structure.remove', { name })} title={t('common.remove')} onClick={onRemove} className={cn(TOOL, ON_DEMAND, 'w-0 group-focus-within:w-7 group-hover:w-7 [@media(hover:none)]:w-7')}><X className="size-3.5" /></button>
    </li>
  );
}

export function Outline({ page, onPage, selected, onSelect, onContent }: {
  page: string;
  onPage: (page: string) => void;
  /** The chosen section (`page/section`). */
  selected: string | null;
  onSelect: (place: string | null) => void;
  /** Opens the entries of a list: a page or section without any would stay empty. */
  onContent: (list: ListKey) => void;
}) {
  const { t } = useTranslation();
  const { catalog, brief, update, plan } = useStudio();
  const sensors = useSensors(useSensor(PointerSensor, { activationConstraint: { distance: 5 } }), useSensor(KeyboardSensor, { coordinateGetter: sortableKeyboardCoordinates }));
  const { kinds, pages: general } = catalog.signature;
  const planned = plan?.pages ?? [];
  const current = planned.find((p) => p.key === page);
  const order = general.map((p) => p.type as PageType);
  const kindOf = (id: string) => kinds.find((k) => k.id === id);
  const toggle = (type: string) => update((b) => togglePage(b, planned, type as PageType, order));

  const missingPages = general.filter(({ type }) => !planned.some((p) => p.key === type)).map(({ type, name }) => {
    // A page that shows a list needs its entries first.
    const list = LIST_KEYS.find((key) => key === type && key !== 'services' && key !== 'faq' && brief.signature[key].length === 0);

    return {
      key: type,
      name: plan?.offer.lists.find((entry) => entry.kind === type)?.name ?? name,
      hint: list ? t('web.studio.pages.fill') : undefined,
      onSelect: () => { if (list) onContent(list); else toggle(type); },
    };
  });

  const change = (edit: (sections: SectionChoice[]) => SectionChoice[]) => update((b) => withSections(b, planned, page, edit));
  const add = (kind: string) => {
    if (!current) return;
    const id = sectionId(current.sections, kind);
    // A closing call stays last.
    change((sections) => {
      const last = sections[sections.length - 1]?.kind === 'cta' && kind !== 'cta' ? sections.length - 1 : sections.length;

      return [...sections.slice(0, last), { id, kind, layout: null, tone: null }, ...sections.slice(last)];
    });
    const list = LIST_KEYS.find((key) => key === kind);
    if (list && brief.signature[list].length === 0 && kindOf(kind)?.owner) onContent(list);
    else onSelect(`${page}/${id}`);
  };
  const onDragEnd = ({ active, over }: DragEndEvent) => {
    const to = current?.sections.findIndex((s) => s.id === over?.id) ?? -1;
    if (over && active.id !== over.id && to >= 0) update((b) => moveSection(b, planned, page, String(active.id), to));
  };
  const addable = kinds.filter((kind) => !['header', 'footer', 'hero', 'pagehero', 'text'].includes(kind.id));

  return (
    <div className="grid grid-cols-[minmax(0,1fr)] content-start gap-5 px-2 py-2">
      <Part title={t('web.studio.pages.title')} add={<AddMenu label={t('web.studio.pages.add')} options={missingPages} />}>
        <ul>
          {planned.map((p) => {
            const Icon = p.key === 'home' ? House : p.legal ? FileLock2 : File;

            return (
              <li key={p.key} className={cn(ROW, p.key === page && CURRENT)}>
                <button type="button" onClick={() => onPage(p.key)} aria-current={p.key === page ? 'page' : undefined} className={cn(TEXT, 'pl-2')}>
                  <Icon className="size-4 shrink-0 text-[var(--color-fg-muted)]" aria-hidden /><span className="truncate">{p.title}</span>
                </button>
                {p.key !== 'home' && !p.legal && <button type="button" aria-label={t('web.studio.structure.remove', { name: p.title })} title={t('common.remove')} onClick={() => { if (p.key === page) onPage('home'); toggle(p.key); }} className={cn(TOOL, ON_DEMAND)}><X className="size-3.5" /></button>}
              </li>
            );
          })}
        </ul>
      </Part>
      {current?.legal ? <p className="px-2 text-xs text-[var(--color-fg-muted)]">{t('web.studio.structure.legal')}</p> : current && (
        <Part title={t('web.studio.structure.sections', { page: current.title })} add={<AddMenu label={t('web.studio.structure.add')} options={addable.map((kind) => ({ key: kind.id, name: kind.name, onSelect: () => add(kind.id) }))} />}>
          <DndContext sensors={sensors} collisionDetection={closestCenter} onDragEnd={onDragEnd}>
            <SortableContext items={current.sections.map((s) => s.id)} strategy={verticalListSortingStrategy}>
              <ol>
                {current.sections.map((s) => (
                  <SectionRow
                    key={s.id}
                    section={s}
                    name={kindOf(s.kind)?.name ?? s.kind}
                    layout={kindOf(s.kind)?.layouts.find((l) => l.id === s.layout)?.name ?? ''}
                    current={selected === `${page}/${s.id}`}
                    onSelect={() => onSelect(`${page}/${s.id}`)}
                    onRemove={() => { change((sections) => sections.filter((other) => other.id !== s.id)); if (selected === `${page}/${s.id}`) onSelect(null); }}
                  />
                ))}
              </ol>
            </SortableContext>
          </DndContext>
        </Part>
      )}
    </div>
  );
}
