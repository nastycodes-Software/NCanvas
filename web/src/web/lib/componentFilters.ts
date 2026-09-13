/**
 * The Component library's filters: what they are, how they read from and
 * write to the address, which Components they keep, and the category tree
 * they offer.
 *
 * Pure module: no React (loaded by the module's node tests).
 */
import type { WebComponent } from './webApi';

export type SortKey = 'name' | 'updated' | 'usage' | 'category';
export type UsageFilter = 'all' | 'used' | 'unused';
export type OriginFilter = 'all' | 'own' | 'built_in';
export type StructureFilter = 'slots' | 'variants' | 'props';
export type ChangedFilter = 'any' | '7' | '30' | '90';

export interface Filters {
  /** Full category values; `NO_CATEGORY` stands for components without one. */
  categories: string[];
  usage: UsageFilter;
  origin: OriginFilter;
  /** Every listed trait must be present. */
  structure: StructureFilter[];
  changed: ChangedFilter;
}

export const NO_CATEGORY = '__none__';
export const SORT_KEYS: SortKey[] = ['name', 'updated', 'usage', 'category'];
export const USAGE_VALUES: UsageFilter[] = ['all', 'used', 'unused'];
export const ORIGIN_VALUES: OriginFilter[] = ['all', 'own', 'built_in'];
export const STRUCTURE_VALUES: StructureFilter[] = ['slots', 'variants', 'props'];
export const CHANGED_VALUES: ChangedFilter[] = ['any', '7', '30', '90'];
const DAY = 86_400_000;

export const EMPTY_FILTERS: Filters = { categories: [], usage: 'all', origin: 'all', structure: [], changed: 'any' };

/** The family of a component whose category names none. */
export const UNCATEGORIZED = 'Other';
/** Between a category's family and its kind: "Buttons / Primary". */
const CATEGORY_SEPARATOR = ' / ';

export function pick<T extends string>(value: string | null, allowed: readonly T[], fallback: T): T {
  return allowed.includes(value as T) ? (value as T) : fallback;
}

/** The filters live in the address, so returning from the Builder lands on the same view. */
export function filtersFromParams(params: URLSearchParams): Filters {
  return {
    categories: params.getAll('cat'),
    usage: pick(params.get('usage'), USAGE_VALUES, 'all'),
    origin: pick(params.get('origin'), ORIGIN_VALUES, 'all'),
    structure: params.getAll('has').filter((value): value is StructureFilter => STRUCTURE_VALUES.includes(value as StructureFilter)),
    changed: pick(params.get('changed'), CHANGED_VALUES, 'any'),
  };
}

export function writeFilters(params: URLSearchParams, filters: Filters): void {
  params.delete('cat');
  params.delete('has');
  filters.categories.forEach((value) => params.append('cat', value));
  filters.structure.forEach((value) => params.append('has', value));
  const single: Array<[string, string, string]> = [
    ['usage', filters.usage, 'all'],
    ['origin', filters.origin, 'all'],
    ['changed', filters.changed, 'any'],
  ];
  for (const [key, value, fallback] of single) {
    if (value === fallback) params.delete(key);
    else params.set(key, value);
  }
}

export function activeFilterCount(filters: Filters): number {
  return filters.categories.length + filters.structure.length
    + Number(filters.usage !== 'all') + Number(filters.origin !== 'all') + Number(filters.changed !== 'any');
}

export function isBuiltIn(component: WebComponent): boolean {
  return !!component.metadata?.built_in;
}

export function categoryKey(component: WebComponent): string {
  return component.category?.trim() || NO_CATEGORY;
}

function searchText(component: WebComponent): string {
  const keywords = Array.isArray(component.metadata?.keywords) ? (component.metadata.keywords as unknown[]).join(' ') : '';
  return `${component.name} ${component.identifier} ${component.category ?? ''} ${component.description ?? ''} ${keywords}`.toLowerCase();
}

export function matches(component: WebComponent, filters: Filters, needle: string, now: number): boolean {
  if (filters.categories.length > 0 && !filters.categories.includes(categoryKey(component))) return false;
  const used = (component.usage_count ?? 0) > 0;
  if (filters.usage === 'used' && !used) return false;
  if (filters.usage === 'unused' && used) return false;
  if (filters.origin === 'built_in' && !isBuiltIn(component)) return false;
  if (filters.origin === 'own' && isBuiltIn(component)) return false;
  if (filters.structure.includes('slots') && !(component.slots?.length > 0)) return false;
  if (filters.structure.includes('variants') && !(component.variants?.length > 0)) return false;
  if (filters.structure.includes('props') && !(component.public_props?.length > 0)) return false;
  if (filters.changed !== 'any' && now - timestamp(component) > Number(filters.changed) * DAY) return false;
  return !needle || searchText(component).includes(needle);
}

export function sortComponents(list: WebComponent[], sort: SortKey): WebComponent[] {
  return [...list].sort((left, right) => {
    switch (sort) {
      case 'updated': return timestamp(right) - timestamp(left) || left.name.localeCompare(right.name);
      case 'usage': return (right.usage_count ?? 0) - (left.usage_count ?? 0) || left.name.localeCompare(right.name);
      case 'category': return categorySortKey(left).localeCompare(categorySortKey(right)) || left.name.localeCompare(right.name);
      default: return left.name.localeCompare(right.name);
    }
  });
}

/** Components without a category sort after every named one. */
function categorySortKey(component: WebComponent): string {
  return component.category?.trim() || '￿';
}

function timestamp(component: WebComponent): number {
  return Date.parse(component.updated_at ?? component.created_at) || 0;
}

export function splitCategory(category: string | null | undefined): { family: string; kind: string | null } {
  const trimmed = category?.trim() || UNCATEGORIZED;
  const at = trimmed.indexOf(CATEGORY_SEPARATOR);
  if (at < 0) return { family: trimmed, kind: null };
  return { family: trimmed.slice(0, at).trim() || UNCATEGORIZED, kind: trimmed.slice(at + CATEGORY_SEPARATOR.length).trim() || null };
}

export interface CategoryGroup {
  family: string;
  /** Every category value of the family; `kind` is null for the family itself. */
  items: Array<{ value: string; kind: string | null }>;
}

/** The categories in use as families with their kinds; components without one come last. */
export function categoryGroups(components: WebComponent[]): CategoryGroup[] {
  const families = new Map<string, CategoryGroup['items']>();
  const values = new Set(components.map(categoryKey));
  for (const value of values) {
    if (value === NO_CATEGORY) continue;
    const { family, kind } = splitCategory(value);
    families.set(family, [...(families.get(family) ?? []), { value, kind }]);
  }
  const groups = [...families.entries()]
    .sort(([left], [right]) => left.localeCompare(right))
    .map(([family, items]) => ({ family, items: items.sort((left, right) => (left.kind ?? '').localeCompare(right.kind ?? '')) }));
  if (values.has(NO_CATEGORY)) groups.push({ family: NO_CATEGORY, items: [{ value: NO_CATEGORY, kind: null }] });
  return groups;
}

/** Add the value, or take it out when it is there. */
export function toggleIn<T extends string>(list: T[], value: T): T[] {
  return list.includes(value) ? list.filter((item) => item !== value) : [...list, value];
}
