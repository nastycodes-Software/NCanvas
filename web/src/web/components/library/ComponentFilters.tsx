/**
 * The Component library's filters on screen: the panel with every choice,
 * the chips that name what is active, and the dialog that holds the panel
 * where there is no room for a column.
 */
import { useEffect, useId, useMemo, useState, type ReactNode } from 'react';
import { ChevronRight, X } from 'lucide-react';

import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { RadioGroup, RadioGroupItem } from '@/components/ui/radio-group';
import { Dialog, DialogBody, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { SearchField } from '@/components/layout/ResourceLayout';
import { useTranslation } from '@/i18n/I18nProvider';
import { cn } from '@/lib/utils';

import type { WebComponent } from '../../lib/webApi';
import {
  CHANGED_VALUES, EMPTY_FILTERS, NO_CATEGORY, ORIGIN_VALUES, STRUCTURE_VALUES, USAGE_VALUES,
  activeFilterCount, categoryGroups, matches, toggleIn, type Filters,
} from '../../lib/componentFilters';

/** From this many categories on, the list gets a search and scrolls by itself. */
const CATEGORY_SEARCH_FROM = 20;

const FOLDS_KEY = 'ncanvas.web.component_filters.open';

/** Which groups and category families stand open, remembered like the sidebar's groups. */
function useFolds() {
  const [folds, setFolds] = useState<Record<string, boolean>>(() => {
    try {
      const stored: unknown = JSON.parse(window.localStorage.getItem(FOLDS_KEY) ?? '{}');
      return stored && typeof stored === 'object' && !Array.isArray(stored) ? (stored as Record<string, boolean>) : {};
    } catch { return {}; }
  });
  const setOpen = (key: string, open: boolean) => {
    const next = { ...folds, [key]: open };
    setFolds(next);
    try { window.localStorage.setItem(FOLDS_KEY, JSON.stringify(next)); } catch { /* private mode */ }
  };
  return { isOpen: (key: string, fallback: boolean) => folds[key] ?? fallback, setOpen };
}

/** Every active filter as one removable chip, so the view is never narrowed invisibly. */
export function ActiveFilters({ filters, families, onChange }: {
  filters: Filters;
  families: Map<string, string[]>;
  onChange: (next: Filters) => void;
}) {
  const { t } = useTranslation();
  const wholeFamilies = [...families.entries()].filter(([, values]) => values.every((value) => filters.categories.includes(value)));
  const covered = new Set(wholeFamilies.flatMap(([, values]) => values));
  const chips: Array<{ key: string; label: string; remove: () => void }> = [
    ...wholeFamilies.map(([family, values]) => ({
      key: `family:${family}`,
      label: family,
      remove: () => onChange({ ...filters, categories: filters.categories.filter((item) => !values.includes(item)) }),
    })),
    ...filters.categories.filter((value) => !covered.has(value)).map((value) => ({
      key: `cat:${value}`,
      label: value === NO_CATEGORY ? t('web.components.filters.no_category') : value,
      remove: () => onChange({ ...filters, categories: filters.categories.filter((item) => item !== value) }),
    })),
    ...(filters.usage !== 'all' ? [{ key: 'usage', label: t(`web.components.filters.usage.${filters.usage}`), remove: () => onChange({ ...filters, usage: 'all' }) }] : []),
    ...(filters.origin !== 'all' ? [{ key: 'origin', label: t(`web.components.filters.origin.${filters.origin}`), remove: () => onChange({ ...filters, origin: 'all' }) }] : []),
    ...filters.structure.map((value) => ({
      key: `has:${value}`,
      label: t(`web.components.filters.structure.${value}`),
      remove: () => onChange({ ...filters, structure: filters.structure.filter((item) => item !== value) }),
    })),
    ...(filters.changed !== 'any' ? [{ key: 'changed', label: t(`web.components.filters.changed.${filters.changed}`), remove: () => onChange({ ...filters, changed: 'any' }) }] : []),
  ];

  return (
    <div className="flex flex-wrap items-center gap-1">
      <ul className="contents" aria-label={t('web.components.filters.active')}>
        {chips.map((chip) => (
          <li key={chip.key} className="max-w-full">
            <button
              type="button"
              onClick={chip.remove}
              aria-label={t('web.components.filters.remove_name', { name: chip.label })}
              className="inline-flex max-w-full items-center gap-1 rounded-md border border-[var(--color-accent)]/30 bg-[var(--color-accent-subtle)] px-2 py-0.5 text-xs text-[var(--color-accent-text)] transition-colors hover:border-[var(--color-accent)]"
            >
              <span className="truncate">{chip.label}</span>
              <X className="h-3 w-3 shrink-0" aria-hidden />
            </button>
          </li>
        ))}
      </ul>
      {/* Beside the filter column its own reset does this. */}
      <Button variant="ghost" size="xs" className="@2xl/library:hidden" onClick={() => onChange(EMPTY_FILTERS)}>{t('common.clear_filters')}</Button>
    </div>
  );
}

/**
 * Every filter, one group under the other. A choice reports at once; what
 * happens with it (the address, a draft) is the caller's.
 *
 * Each option counts what choosing it would show, given the search and the
 * other groups — so a dead end is seen before it is chosen.
 */
export function FilterPanel({ components, search, filters, onChange }: {
  components: WebComponent[];
  search: string;
  filters: Filters;
  onChange: (next: Filters) => void;
}) {
  const { t } = useTranslation();
  // The panel can be on the page twice (column and dialog); its ids must not be.
  const id = useId();
  const folds = useFolds();
  /** A group's fold; closed, it names what is chosen inside. */
  const fold = (key: string, summary: string | null, fallback = true) => ({
    open: folds.isOpen(key, fallback),
    onToggle: () => folds.setOpen(key, !folds.isOpen(key, fallback)),
    summary,
  });
  const groups = useMemo(() => categoryGroups(components), [components]);
  const familyLabel = (family: string) => (family === NO_CATEGORY ? t('web.components.filters.no_category') : family);

  const [categoryQuery, setCategoryQuery] = useState('');
  const categoryTotal = groups.reduce((sum, group) => sum + group.items.length, 0);
  const searchable = categoryTotal >= CATEGORY_SEARCH_FROM;
  const categoryNeedle = searchable ? categoryQuery.trim().toLowerCase() : '';
  const visibleGroups = groups
    .map((group) => (familyLabel(group.family).toLowerCase().includes(categoryNeedle)
      ? group
      : { ...group, items: group.items.filter((item) => item.kind?.toLowerCase().includes(categoryNeedle)) }))
    .filter((group) => group.items.length > 0);

  const count = useMemo(() => {
    const needle = search.trim().toLowerCase();
    const now = Date.now();
    return (change: Partial<Filters>) => {
      const next = { ...filters, ...change };
      return components.filter((component) => matches(component, next, needle, now)).length;
    };
  }, [components, filters, search]);

  /** A family row selects or clears every kind beneath it. */
  const toggleFamily = (values: string[]) => {
    const all = values.every((value) => filters.categories.includes(value));
    onChange({
      ...filters,
      categories: all
        ? filters.categories.filter((value) => !values.includes(value))
        : [...new Set([...filters.categories, ...values])],
    });
  };

  const categoryRow = (value: string, label: string) => (
    <CheckRow
      key={value}
      id={`${id}-cat-${value}`}
      label={label}
      count={count({ categories: [value] })}
      checked={filters.categories.includes(value)}
      onChange={() => onChange({ ...filters, categories: toggleIn(filters.categories, value) })}
    />
  );

  return (
    <div className="divide-y divide-[var(--color-border-subtle)]">
      <FilterSection title={t('common.category')} {...fold('category', filters.categories.length > 0 ? String(filters.categories.length) : null)}>
        {categoryTotal === 0 || (categoryTotal === 1 && groups[0].family === NO_CATEGORY) ? (
          <p className="text-xs text-[var(--color-fg-muted)]">{t('web.components.filters.no_categories')}</p>
        ) : (
          <>
            {searchable && (
              <SearchField
                label={t('web.components.filters.search_categories')}
                placeholder={t('web.components.filters.search_categories')}
                value={categoryQuery}
                onChange={setCategoryQuery}
                className="w-full sm:min-w-0 sm:max-w-none"
              />
            )}
            {/* A long list scrolls by itself, so the groups below stay near. */}
            <div className={searchable ? 'max-h-80 overflow-y-auto pe-1' : undefined}>
              {visibleGroups.length === 0 && (
                <p className="px-1 py-1 text-xs text-[var(--color-fg-muted)]">{t('web.components.filters.no_matching_category')}</p>
              )}
              {visibleGroups.map((group) => {
                if (group.items.length === 1 && group.items[0].kind === null) return categoryRow(group.items[0].value, familyLabel(group.family));
                const values = group.items.map((item) => item.value);
                const selected = values.filter((value) => filters.categories.includes(value)).length;
                const foldKey = `family:${group.family}`;
                // A search shows its hits; a family with only some kinds chosen shows which.
                const open = categoryNeedle !== '' || folds.isOpen(foldKey, selected > 0 && selected < values.length);
                return (
                  <div key={foldKey}>
                    <CheckRow
                      id={`${id}-family-${group.family}`}
                      label={group.family}
                      count={count({ categories: values })}
                      checked={selected === 0 ? false : selected === values.length ? true : 'indeterminate'}
                      onChange={() => toggleFamily(values)}
                      fold={{ open, onToggle: () => folds.setOpen(foldKey, !open) }}
                    />
                    {open && (
                      <div className="ms-[15px] border-s border-[var(--color-border-subtle)] ps-1.5">
                        {group.items.map((item) => categoryRow(item.value, item.kind ?? group.family))}
                      </div>
                    )}
                  </div>
                );
              })}
            </div>
          </>
        )}
      </FilterSection>

      <FilterSection
        title={t('web.components.filters.usage_title')}
        {...fold('usage', filters.usage !== 'all' ? t(`web.components.filters.usage.${filters.usage}`) : null)}
      >
        <ChoiceGroup
          name={`${id}-usage`}
          label={t('web.components.filters.usage_title')}
          value={filters.usage}
          options={USAGE_VALUES.map((value) => ({ value, label: t(`web.components.filters.usage.${value}`), count: count({ usage: value }) }))}
          onChange={(usage) => onChange({ ...filters, usage })}
        />
      </FilterSection>
      <FilterSection
        title={t('web.components.filters.origin_title')}
        {...fold('origin', filters.origin !== 'all' ? t(`web.components.filters.origin.${filters.origin}`) : null)}
      >
        <ChoiceGroup
          name={`${id}-origin`}
          label={t('web.components.filters.origin_title')}
          value={filters.origin}
          options={ORIGIN_VALUES.map((value) => ({ value, label: t(`web.components.filters.origin.${value}`), count: count({ origin: value }) }))}
          onChange={(origin) => onChange({ ...filters, origin })}
        />
      </FilterSection>
      <FilterSection
        title={t('web.components.filters.structure_title')}
        {...fold('structure', filters.structure.length > 0 ? String(filters.structure.length) : null, false)}
      >
        <div>
          {STRUCTURE_VALUES.map((value) => (
            <CheckRow
              key={value}
              id={`${id}-has-${value}`}
              label={t(`web.components.filters.structure.${value}`)}
              // Traits add up, so a further one counts on top of those chosen.
              count={count({ structure: [...new Set([...filters.structure, value])] })}
              checked={filters.structure.includes(value)}
              onChange={() => onChange({ ...filters, structure: toggleIn(filters.structure, value) })}
            />
          ))}
        </div>
      </FilterSection>
      <FilterSection
        title={t('web.components.filters.changed_title')}
        {...fold('changed', filters.changed !== 'any' ? t(`web.components.filters.changed.${filters.changed}`) : null, false)}
      >
        <ChoiceGroup
          name={`${id}-changed`}
          label={t('web.components.filters.changed_title')}
          value={filters.changed}
          options={CHANGED_VALUES.map((value) => ({ value, label: t(`web.components.filters.changed.${value}`), count: count({ changed: value }) }))}
          onChange={(changed) => onChange({ ...filters, changed })}
        />
      </FilterSection>
    </div>
  );
}

/**
 * The panel where a column does not fit. Here the results are covered, so
 * choices are a draft until applied and the apply button counts them.
 */
export function FilterDialog({ open, onOpenChange, components, search, filters, onApply }: {
  open: boolean;
  onOpenChange: (open: boolean) => void;
  components: WebComponent[];
  search: string;
  filters: Filters;
  onApply: (filters: Filters) => void;
}) {
  const { t } = useTranslation();
  const [draft, setDraft] = useState<Filters>(filters);
  useEffect(() => { if (open) setDraft(filters); }, [open, filters]);

  const resultCount = useMemo(() => {
    const needle = search.trim().toLowerCase();
    const now = Date.now();
    return components.filter((component) => matches(component, draft, needle, now)).length;
  }, [components, draft, search]);

  return (
    <Dialog open={open} onOpenChange={onOpenChange}>
      <DialogContent>
        <DialogHeader>
          <DialogTitle>{t('web.components.filters.title')}</DialogTitle>
          <DialogDescription>{t('web.components.filters.description')}</DialogDescription>
        </DialogHeader>
        <DialogBody>
          <FilterPanel components={components} search={search} filters={draft} onChange={setDraft} />
        </DialogBody>
        <DialogFooter>
          <Button variant="ghost" className="me-auto" onClick={() => setDraft(EMPTY_FILTERS)} disabled={activeFilterCount(draft) === 0}>
            {t('common.reset')}
          </Button>
          <Button variant="outline" onClick={() => onOpenChange(false)}>{t('common.cancel')}</Button>
          <Button onClick={() => onApply(draft)}>{t('web.components.filters.show_count', { count: resultCount })}</Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>
  );
}

/** One group of filters under a heading that folds it. */
function FilterSection({ title, open, onToggle, summary, children }: {
  title: string;
  open: boolean;
  onToggle: () => void;
  /** What is chosen inside, shown while the group is folded. */
  summary: string | null;
  children: ReactNode;
}) {
  const id = useId();
  return (
    <div role="group" aria-labelledby={id} className="min-w-0 py-2 first:pt-0">
      <button
        type="button"
        onClick={onToggle}
        aria-expanded={open}
        className="group flex h-8 w-full items-center gap-2 rounded-md px-2 text-left text-sm font-medium text-[var(--color-fg)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-[var(--color-accent)]"
      >
        <span id={id} className="shrink-0">{title}</span>
        <span className="min-w-0 flex-1 truncate text-right text-xs font-normal text-[var(--color-accent-text)]">{!open && summary}</span>
        <ChevronRight className={cn('h-3.5 w-3.5 shrink-0 text-[var(--color-fg-subtle)] transition-transform group-hover:text-[var(--color-fg)]', open && 'rotate-90')} aria-hidden />
      </button>
      {open && <div className="space-y-1.5 pt-0.5">{children}</div>}
    </div>
  );
}

const ROW = 'flex min-h-7 items-center gap-2.5 rounded-md px-2 text-sm text-[var(--color-fg-muted)] transition-colors hover:bg-[var(--color-bg-muted)] hover:text-[var(--color-fg)]';

/** The chosen option stands out by its words, one that would show nothing steps back. */
function rowTone(chosen: boolean, count: number): string {
  if (chosen) return 'text-[var(--color-fg)]';
  return count === 0 ? 'text-[var(--color-fg-subtle)]' : '';
}

function RowCount({ count }: { count: number }) {
  return <span className="ms-auto shrink-0 text-xs tabular-nums text-[var(--color-fg-subtle)]">{count}</span>;
}

function CheckRow({ id, label, count, checked, fold, onChange }: {
  id: string;
  label: string;
  count: number;
  checked: boolean | 'indeterminate';
  /** A family row: it stands for the kinds beneath it and folds them. */
  fold?: { open: boolean; onToggle: () => void };
  onChange: () => void;
}) {
  return (
    <div className={cn(ROW, rowTone(checked !== false, count))}>
      <label htmlFor={id} className={cn('flex min-w-0 cursor-pointer items-center gap-2.5 py-1', !fold && 'flex-1')}>
        <Checkbox id={id} checked={checked} onCheckedChange={onChange} />
        <span title={label} className="min-w-0 truncate">{label}</span>
      </label>
      {fold && (
        <button
          type="button"
          onClick={fold.onToggle}
          aria-expanded={fold.open}
          aria-label={label}
          className="-ms-1.5 flex h-7 flex-1 items-center rounded-md px-1 text-[var(--color-fg-subtle)] hover:text-[var(--color-fg)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-[var(--color-accent)]"
        >
          <ChevronRight className={cn('h-3 w-3 shrink-0 transition-transform', fold.open && 'rotate-90')} aria-hidden />
        </button>
      )}
      <RowCount count={count} />
    </div>
  );
}

function ChoiceGroup<T extends string>({ name, label, value, options, onChange }: {
  name: string;
  label: string;
  value: T;
  options: Array<{ value: T; label: string; count: number }>;
  onChange: (value: T) => void;
}) {
  return (
    <RadioGroup aria-label={label} value={value} onValueChange={(next) => onChange(next as T)} className="gap-0">
      {options.map((option) => (
        <label key={option.value} htmlFor={`${name}-${option.value}`} className={cn(ROW, 'cursor-pointer', rowTone(option.value === value, option.count))}>
          <RadioGroupItem id={`${name}-${option.value}`} name={name} value={option.value} />
          <span className="min-w-0 truncate">{option.label}</span>
          <RowCount count={option.count} />
        </label>
      ))}
    </RadioGroup>
  );
}
