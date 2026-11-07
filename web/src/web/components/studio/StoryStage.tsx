/**
 * "Erzählen": the business in two sentences with gaps to fill, and beside
 * them the website as it already is — it changes with every word.
 */
import { useEffect, useId, useMemo, useRef, useState, type KeyboardEvent, type ReactNode } from 'react';
import { ChevronDown, ChevronLeft, ChevronRight, Plus, Minus } from 'lucide-react';
import { useNavigate } from 'react-router-dom';
import { host } from '@/lib/host';
import { Button } from '@/components/ui/button';
import { useTranslation } from '@/i18n/I18nProvider';
import { useMediaQuery } from '@/lib/useMediaQuery';
import { cn } from '@/lib/utils';
import { canCreate, searchTrades, withFacts, withProject, withSignature, type Action, type TradeOption } from '../../lib/studio/brief';
import { BusinessFields, MediaFields } from './Fields';
import { DraftList } from './DraftList';
import { SHEET } from '../layout/Chrome';
import { SplitStage } from './Frame';
import { Still } from './Still';
import { useStudio } from './StudioContext';

const GAP = 'inline-grid max-w-[calc(100%-0.4em)] align-baseline border-b-2 border-[var(--color-border-strong)] transition-colors focus-within:border-[var(--color-accent)] hover:border-[var(--color-fg)]';
const TYPE = 'col-start-1 row-start-1 min-w-0 bg-transparent p-0 font-[inherit] text-[length:inherit] leading-[inherit] tracking-[inherit] outline-none';

/** An input as wide as what is written in it. */
function Gap({ value, placeholder, label, onChange, children, ...props }: {
  value: string;
  placeholder: string;
  label: string;
  onChange: (value: string) => void;
  children?: ReactNode;
} & Omit<React.InputHTMLAttributes<HTMLInputElement>, 'onChange' | 'value' | 'placeholder'>) {
  return (
    <span className={cn(GAP, 'relative')}>
      <span aria-hidden className="invisible col-start-1 row-start-1 overflow-hidden whitespace-pre pr-[0.12em]">{value || placeholder}</span>
      <input {...props} data-bare-field="" size={1} value={value} placeholder={placeholder} aria-label={label} onChange={(event) => onChange(event.target.value)} className={cn(TYPE, 'w-full text-[var(--color-accent-text)] placeholder:text-[var(--color-fg-subtle)]')} />
      {children}
    </span>
  );
}

type Row = { kind: 'back'; label: string } | { kind: 'group'; key: string; label: string; hint: string } | { kind: 'trade'; trade: TradeOption; hint: string };

/** The trade: typed, or found by its industry — first all industries, then the trades of one. */
function TradeGap() {
  const { t } = useTranslation();
  const { catalog, brief, update } = useStudio();
  const id = useId();
  const { industry, subindustry } = brief.project;
  const trades = useMemo<TradeOption[]>(() => catalog.industries.flatMap((i) => [
    ...i.sub.map((s) => ({ industry: i.key, sub: s.key, label: s.name, group: i.name, find: s.find })),
    { industry: i.key, sub: null, label: i.name, group: i.name },
  ]), [catalog]);
  const chosen = trades.find((trade) => trade.industry === industry && trade.sub === subindustry) ?? null;
  const [query, setQuery] = useState<string | null>(null);
  const [group, setGroup] = useState<string | null>(null);
  const [active, setActive] = useState(0);
  const listRef = useRef<HTMLSpanElement>(null);
  const open = query !== null;
  const rows = useMemo<Row[]>(() => {
    if (query === null) return [];
    if (query.trim() !== '') return searchTrades(trades, query).map((trade) => ({ kind: 'trade', trade, hint: trade.label === trade.group ? '' : trade.group }));
    const of = catalog.industries.find((i) => i.key === group);
    if (!of) return catalog.industries.map((i) => (i.sub.length > 0 ? { kind: 'group', key: i.key, label: i.name, hint: i.sub.slice(0, 3).map((s) => s.name).join(', ') } : { kind: 'trade', trade: { industry: i.key, sub: null, label: i.name, group: i.name }, hint: '' }));

    return [
      { kind: 'back', label: of.name },
      ...trades.filter((trade) => trade.industry === of.key).map<Row>((trade) => ({ kind: 'trade', trade: trade, hint: trade.sub === null ? t('web.studio.story.trade_general') : '' })),
    ];
  }, [catalog, group, query, t, trades]);
  useEffect(() => { listRef.current?.querySelector('[aria-selected="true"]')?.scrollIntoView({ block: 'nearest' }); }, [active, rows]);
  const close = () => { setQuery(null); setGroup(null); };
  const enter = (row: Row) => {
    if (row.kind === 'trade') {
      // Words and pictures follow the trade; a look already chosen stays.
      update((current) => withProject(current, { industry: row.trade.industry, subindustry: row.trade.sub }));
      close();
      return true;
    }
    setActive(row.kind === 'group' ? 1 : Math.max(0, catalog.industries.findIndex((i) => i.key === group)));
    setGroup(row.kind === 'group' ? row.key : null);
    if (listRef.current) listRef.current.scrollTop = 0;

    return false;
  };
  const onKeyDown = (event: KeyboardEvent) => {
    if (!open) return;
    if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
      event.preventDefault();
      setActive((at) => (at + (event.key === 'ArrowDown' ? 1 : rows.length - 1)) % Math.max(1, rows.length));
    } else if (event.key === 'Enter') {
      event.preventDefault();
      if (rows[active]) enter(rows[active]);
    } else if (event.key === 'Backspace' && query === '' && group !== null) {
      event.preventDefault();
      enter({ kind: 'back', label: '' });
    } else if (event.key === 'Escape') {
      event.stopPropagation();
      close();
    }
  };

  return (
    <Gap
      value={query ?? chosen?.label ?? ''}
      placeholder={open ? t('web.studio.story.trade_search') : t('web.studio.story.trade_placeholder')}
      label={t('web.studio.story.trade')}
      role="combobox"
      aria-expanded={open}
      aria-controls={`${id}-list`}
      aria-activedescendant={open && rows[active] ? `${id}-${active}` : undefined}
      aria-autocomplete="list"
      autoComplete="off"
      onFocus={() => { setQuery(''); setActive(0); }}
      onClick={() => { if (!open) { setQuery(''); setActive(0); } }}
      onBlur={close}
      onKeyDown={onKeyDown}
      onChange={(value) => { setQuery(value); setActive(0); }}
    >
      {open && (
        <span
          ref={listRef}
          id={`${id}-list`}
          role="listbox"
          onPointerDown={(event) => event.preventDefault()}
          className="absolute left-0 top-full z-30 mt-3 block whitespace-normal max-h-[min(26rem,50vh)] w-[26rem] max-w-[calc(100vw-2.5rem)] overflow-y-auto overscroll-contain rounded-[var(--radius-lg)] border border-[var(--color-border)] bg-[var(--color-bg)] p-1.5 text-base font-normal leading-normal tracking-normal shadow-lg"
        >
          {rows.map((row, index) => (
            <span
              key={row.kind === 'trade' ? `${row.trade.industry}.${row.trade.sub}` : row.kind === 'group' ? row.key : 'back'}
              id={`${id}-${index}`}
              role="option"
              aria-selected={index === active}
              aria-label={row.kind === 'back' ? t('web.studio.story.trade_all') : undefined}
              onPointerDown={(event) => event.preventDefault()}
              onClick={() => { if (enter(row)) (document.activeElement as HTMLElement | null)?.blur(); }}
              onPointerEnter={() => setActive(index)}
              className={cn('flex min-h-11 cursor-pointer items-center gap-3 rounded-[var(--radius-md)] px-3 py-1.5', index === active && 'bg-[var(--color-bg-muted)]', row.kind === 'back' && 'font-medium')}
            >
              {row.kind === 'back' && <ChevronLeft aria-hidden className="size-4 shrink-0 text-[var(--color-fg-muted)]" />}
              <span className="min-w-0 flex-1">
                <span className="block text-[var(--color-fg)]">{row.kind === 'trade' ? row.trade.label : row.label}</span>
                {row.kind !== 'back' && row.hint !== '' && <span className="block truncate text-xs text-[var(--color-fg-muted)]">{row.hint}</span>}
              </span>
              {row.kind === 'group' && <ChevronRight aria-hidden className="size-4 shrink-0 text-[var(--color-fg-muted)]" />}
            </span>
          ))}
          {rows.length === 0 && <span className="block px-3 py-3 text-sm text-[var(--color-fg-muted)]">{t('web.studio.story.trade_none')}</span>}
        </span>
      )}
    </Gap>
  );
}

const ACTIONS: (Action | '')[] = ['', 'offer', 'appointment', 'call', 'visit'];

export function StoryStage() {
  const { t } = useTranslation();
  const navigate = useNavigate();
  const { brief, update, goTo } = useStudio();
  const wide = useMediaQuery('(min-width: 1024px)');
  const [more, setMore] = useState(false);
  const ready = canCreate(brief);
  const action = brief.signature.action ?? '';

  return (
    <SplitStage preview={wide ? <Still brief={brief} className={cn('absolute inset-4', SHEET)} /> : null}>
      <div className="flex min-h-full max-w-[46rem] flex-col gap-12">
        <form className="w-full" onSubmit={(event) => { event.preventDefault(); if (ready) goTo('content'); }}>
          <h1 className="sr-only">{t('web.studio.story.title')}</h1>
          <p className="text-[clamp(1.75rem,3vw,2.75rem)] font-medium leading-[1.42] tracking-[-0.03em] text-[var(--color-fg)]">
            {t('web.studio.story.for')}{' '}
            <Gap value={brief.project.name} placeholder={t('web.studio.story.name_placeholder')} label={t('web.studio.story.name')} maxLength={120} autoFocus onChange={(name) => update((b) => withProject(b, { name }))} />{' '}
            {t('web.studio.story.in')}{' '}
            <span className="whitespace-nowrap"><Gap value={brief.facts.city} placeholder={t('web.studio.story.city_placeholder')} label={t('web.studio.story.city')} maxLength={120} autoComplete="address-level2" onChange={(city) => update((b) => withFacts(b, { city }))} />.</span>{' '}
            {t('web.studio.story.trade_is')}{' '}
            <span className="whitespace-nowrap"><TradeGap />.</span>{' '}
            {t('web.studio.story.should')}{' '}
            <span className="whitespace-nowrap"><span className={cn(GAP, 'relative grid-cols-[auto_auto] items-center')}>
              <span aria-hidden className="col-start-1 row-start-1 text-[var(--color-accent-text)]">{t(`web.studio.story.action.${action || 'write'}`)}</span>
              <ChevronDown aria-hidden className="col-start-2 row-start-1 ml-1 size-[0.6em] text-[var(--color-fg-muted)]" />
              <select
                aria-label={t('web.studio.story.should')}
                value={action}
                onChange={(event) => update((b) => withSignature(b, { action: (event.target.value || null) as Action | null }))}
                className="absolute inset-0 size-full cursor-pointer text-base opacity-0"
              >
                {ACTIONS.map((value) => <option key={value} value={value}>{t(`web.studio.story.action.${value || 'write'}`)}</option>)}
              </select>
            </span>.</span>
          </p>

          {/* Enter goes on, like the button in the top bar. */}
          <button type="submit" className="sr-only" tabIndex={-1} aria-hidden="true" disabled={!ready} />
          {!ready && <p className="mt-6 text-sm text-[var(--color-fg-muted)]">{t('web.studio.story.name_needed')}</p>}
          <Button type="button" variant="outline" className="mt-8" aria-expanded={more} onClick={() => setMore((value) => !value)}>
            {more ? <Minus /> : <Plus />}{t('web.studio.story.more')}
          </Button>

          {more && (
            <div className="mt-8 grid gap-10 border-t border-[var(--color-border)] pt-8">
              <BusinessFields />
              <MediaFields />
            </div>
          )}
        </form>
        <div className="mt-auto">
          <DraftList />
          <Button variant="link" onClick={() => navigate(`/web/${host.website}/pages?new=1`)}>{t('web.studio.story.blank')}</Button>
        </div>
      </div>
    </SplitStage>
  );
}
