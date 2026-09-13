import { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import { useLocation, useNavigate, useSearchParams } from 'react-router-dom';
import { PageContainer } from '@/components/layout/PageContainer';
import { PageHeader } from '@/components/PageHeader';
import { useCreateIntent } from '../lib/useCreateIntent';
import {
  AlertTriangle, Blocks, Copy, Lock, Pencil, Plus, SlidersHorizontal, Trash2,
} from 'lucide-react';

import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Field } from '@/components/ui/field';
import { Skeleton } from '@/components/ui/skeleton';
import { toast } from '@/components/ui/sonner';
import { Dialog, DialogBody, DialogContent, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import {
  DropdownMenuItem, DropdownMenuSeparator,
} from '@/components/ui/dropdown-menu';

import { webApi, webRenderUrls, type ComponentUsage, type WebComponent } from '../lib/webApi';
import {
  EMPTY_FILTERS, NO_CATEGORY, SORT_KEYS, activeFilterCount, filtersFromParams, isBuiltIn, matches, pick, sortComponents, splitCategory, writeFilters,
  type Filters,
} from '../lib/componentFilters';
import { ActiveFilters, FilterDialog, FilterPanel } from '../components/library/ComponentFilters';
import { ComponentUsagesDialog } from '../components/library/ComponentUsagesDialog';
import { LibraryGridSkeleton, LibrarySection, LibraryTile, ToolbarMenu, useSearchShortcut } from '../components/library/LibraryGrid';

import {
  EmptyState, NoResults, ResourceError, ResultCount, SearchField, Toolbar,
} from '@/components/layout/ResourceLayout';
import { useTranslation } from '@/i18n/I18nProvider';
import { errorMessage } from '@/i18n/errors';
import { cn } from '@/lib/utils';

/**
 * The two columns: the filters take 30 % and give way to the tiles as the page
 * widens. They follow the width the page really has (`@container`), as inside
 * a website the settings' own navigation stands beside them.
 */
const LIBRARY_COLUMNS = 'grid items-start gap-6 @2xl:grid-cols-[30%_minmax(0,1fr)] @5xl:grid-cols-[25%_minmax(0,1fr)] @7xl:grid-cols-[20%_minmax(0,1fr)]';
/** Tiles by the width of their own column. */
const TILE_GRID = 'grid grid-cols-2 gap-3 @xl:gap-4 @3xl:grid-cols-3 @6xl:grid-cols-4 @[100rem]:grid-cols-5';

/**
 * The Component library.
 *
 * Components are found by looking at them: the library is a grid of the
 * Components as the production renderer draws them, so the one wanted is
 * recognised rather than read off a name. The search is the fast path — it is
 * focused with `/`, and Enter opens the first hit — and everything narrower
 * (category, usage, origin, structure, age) stands in a column beside the
 * tiles and applies at once; where that column does not fit, the same panel
 * opens as a dialog. Active filters show as removable chips. Filters, search
 * and sort are kept in the address, so coming back from the Builder lands on
 * the same view.
 *
 * Creating one asks for a name and goes straight to the canvas — everything
 * else is authored there.
 */
export default function ComponentsPage() {
  const { t } = useTranslation();
  const navigate = useNavigate();
  const [searchParams, setSearchParams] = useSearchParams();
  const location = useLocation();
  const searchInput = useRef<HTMLInputElement>(null);
  // Inside a website (Settings → Components) the list is what that website uses.
  const [components, setComponents] = useState<WebComponent[]>([]);
  const [loading, setLoading] = useState(true);
  const [loadError, setLoadError] = useState<string | null>(null);

  const search = searchParams.get('q') ?? '';
  const sort = pick(searchParams.get('sort'), SORT_KEYS, 'name');
  const filters = useMemo(() => filtersFromParams(searchParams), [searchParams]);

  const updateParams = useCallback((change: (params: URLSearchParams) => void) => {
    setSearchParams((current) => {
      const next = new URLSearchParams(current);
      change(next);
      return next;
    }, { replace: true });
  }, [setSearchParams]);

  const setSearch = (value: string) => updateParams((params) => { if (value) params.set('q', value); else params.delete('q'); });
  const setSort = (value: string) => updateParams((params) => { if (value === 'name') params.delete('sort'); else params.set('sort', value); });
  const setFilters = useCallback((next: Filters) => updateParams((params) => writeFilters(params, next)), [updateParams]);
  const clearAll = () => updateParams((params) => { params.delete('q'); writeFilters(params, EMPTY_FILTERS); });

  const [filterOpen, setFilterOpen] = useState(false);
  const [createOpen, setCreateOpen] = useState(false);
  const [newName, setNewName] = useState('');
  const openCreate = useCallback(() => { setNewName(''); setCreateOpen(true); }, []);
  useCreateIntent(openCreate);
  const [creating, setCreating] = useState(false);
  const [busyId, setBusyId] = useState<string | null>(null);
  const [renaming, setRenaming] = useState<WebComponent | null>(null);
  const [renameValue, setRenameValue] = useState('');
  const [deleting, setDeleting] = useState<WebComponent | null>(null);
  const [usagesOf, setUsagesOf] = useState<WebComponent | null>(null);

  const loadComponents = useCallback(async () => {
    setLoading(true);
    setLoadError(null);
    try {
      const result = await webApi.listComponents();
      setComponents(result.components ?? []);
    } catch (error) {
      const message = errorMessage(error, t, { fallback: 'web.components.components_not_loaded' });
      setLoadError(message);
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => { void loadComponents(); }, [loadComponents]);

  useSearchShortcut(searchInput);

  // A component used by what stays is copied, one used only by itself moves.

  const filtered = useMemo(() => {
    const needle = search.trim().toLowerCase();
    const now = Date.now();
    return sortComponents(components.filter((component) => matches(component, filters, needle, now)), sort);
  }, [components, filters, search, sort]);

  /** Sorted by category, the grid reads as one section per category family. */
  const sections = useMemo(() => {
    if (sort !== 'category') return [{ key: 'all', title: null as string | null, items: filtered }];
    const byFamily = new Map<string, WebComponent[]>();
    for (const component of filtered) {
      const family = component.category?.trim() ? splitCategory(component.category).family : NO_CATEGORY;
      byFamily.set(family, [...(byFamily.get(family) ?? []), component]);
    }
    return [...byFamily.entries()].map(([family, items]) => ({
      key: family,
      title: family === NO_CATEGORY ? t('web.components.filters.no_category') : family,
      items,
    }));
  }, [filtered, sort, t]);

  /** Every category value per family with kinds, so a fully chosen family reads as one chip. */
  const families = useMemo(() => {
    const map = new Map<string, Set<string>>();
    for (const component of components) {
      if (!component.category?.trim()) continue;
      const { family, kind } = splitCategory(component.category);
      if (!kind) continue;
      map.set(family, (map.get(family) ?? new Set<string>()).add(component.category.trim()));
    }
    return new Map([...map.entries()].filter(([, values]) => values.size > 1).map(([family, values]) => [family, [...values]]));
  }, [components]);

  // A fully chosen family counts once, as it shows as one chip.
  const filterCount = activeFilterCount(filters)
    - [...families.values()].reduce((sum, values) => sum + (values.every((value) => filters.categories.includes(value)) ? values.length - 1 : 0), 0);

  const openComponent = (component: WebComponent) => navigate(`/web/components/${component.id}/builder`, { state: { listUrl: `${location.pathname}${location.search}` } });

  const create = async () => {
    const name = newName.trim();
    if (!name) return;
    setCreating(true);
    try {
      const result = await webApi.createComponent({ name });
      setCreateOpen(false);
      setNewName('');
      navigate(`/web/components/${result.component.id}/builder`, { state: { listUrl: `${location.pathname}${location.search}` } });
    } catch (error) {
      toast.error(errorMessage(error, t, { fallback: 'web.components.component_not_created' }));
    } finally {
      setCreating(false);
    }
  };

  const duplicate = async (component: WebComponent) => {
    setBusyId(component.id);
    try {
      const result = await webApi.duplicateComponent(component.id);
      setComponents((current) => [result.component, ...current]);
      toast.success(t('web.components.created_name', { name: result.component.name }));
    } catch (error) {
      toast.error(errorMessage(error, t, { fallback: 'web.components.component_not_duplicated' }));
    } finally {
      setBusyId(null);
    }
  };

  const rename = async () => {
    if (!renaming) return;
    const name = renameValue.trim();
    if (!name || name === renaming.name) { setRenaming(null); return; }
    setBusyId(renaming.id);
    try {
      const result = await webApi.updateComponent(renaming.id, { name });
      setComponents((current) => current.map((item) => item.id === result.component.id
        ? { ...result.component, usage_count: item.usage_count }
        : item));
      setRenaming(null);
      toast.success(t('web.components.component_renamed_every_usage'));
    } catch (error) {
      toast.error(errorMessage(error, t, { fallback: 'web.components.component_not_renamed' }));
    } finally {
      setBusyId(null);
    }
  };

  const createButton = (
    <Button onClick={openCreate}>
      <Plus />{t('web.components.create_component')}
    </Button>
  );

  return (
    <>
      <PageContainer>
      <PageHeader
        title={t('web.components.title')}
        description={t('web.components.reusable_building_blocks_build')}
        actions={createButton}
      />

        {loading ? (
          <div className="@container">
            <div className={LIBRARY_COLUMNS}>
              <Skeleton className="hidden h-[32rem] w-full rounded-[var(--radius-lg)] @2xl:block" />
              <div className="@container min-w-0"><LibraryGridSkeleton grid={TILE_GRID} /></div>
            </div>
          </div>
        ) : loadError ? (
          <ResourceError icon={Blocks} title={t('web.components.components_not_loaded_title')} message={loadError} onRetry={() => void loadComponents()} />
        ) : components.length === 0 ? (
          <EmptyState
            icon={Blocks}
            title={t('web.components.no_components_lower')}
            description={t('web.components.component_piece_site_build')}
            action={createButton}
          />
        ) : (
          <div className="@container/library">
            <div className={LIBRARY_COLUMNS}>
              {/* Stays in view beside the tiles; taller than the screen, its groups scroll under the heading. */}
              <aside
                aria-label={t('web.components.filters.title')}
                className="sticky top-4 hidden max-h-[calc(100dvh-6rem)] min-w-0 flex-col rounded-lg border border-[var(--color-border)] bg-[var(--color-bg)] p-2 @2xl:flex"
              >
                <div className="flex h-8 shrink-0 items-center justify-between gap-2 px-2">
                  <h2 className="text-sm font-semibold text-[var(--color-fg)]">{t('common.filter')}</h2>
                  {filterCount > 0 && (
                    <Button variant="ghost" size="xs" onClick={() => setFilters(EMPTY_FILTERS)}>{t('common.reset')}</Button>
                  )}
                </div>
                <div className="mt-2 min-h-0 flex-1 overflow-y-auto pe-2">
                  <FilterPanel components={components} search={search} filters={filters} onChange={setFilters} />
                </div>
              </aside>
              <div className="@container min-w-0 space-y-4">
                <div className="space-y-2">
                  <Toolbar right={<ResultCount>{t('common.count_of', { count: filtered.length, total: components.length })}</ResultCount>}>
                    {/* Enter opens the first hit: the search is the shortest way to a component. */}
                    <form
                      role="search"
                      className="contents"
                      onSubmit={(event) => { event.preventDefault(); if (filtered[0]) openComponent(filtered[0]); }}
                    >
                      <SearchField
                        ref={searchInput}
                        label={t('web.components.search_components')}
                        placeholder={t('web.components.filters.search_placeholder')}
                        value={search}
                        onChange={setSearch}
                        className="sm:max-w-sm"
                      />
                    </form>
                    <div className="flex items-center gap-1">
                      <Button
                        variant="ghost"
                        size="sm"
                        onClick={() => setFilterOpen(true)}
                        aria-label={filterCount > 0 ? `${t('common.filter')} (${filterCount})` : t('common.filter')}
                        className={cn('@2xl/library:hidden', filterCount > 0 && 'text-[var(--color-fg)]')}
                      >
                        <SlidersHorizontal />
                        <span className="hidden sm:inline">{t('common.filter')}</span>
                        {filterCount > 0 && <span className="font-mono text-2xs tabular-nums text-[var(--color-accent-text)]">{filterCount}</span>}
                      </Button>
                      <ToolbarMenu
                        label={t('web.components.filters.sort_label')}
                        value={sort}
                        onChange={setSort}
                        options={SORT_KEYS.map((key) => ({ value: key, label: t(`web.components.filters.sort.${key}`) }))}
                      />
                    </div>
                  </Toolbar>

                  {filterCount > 0 && (
                    <ActiveFilters filters={filters} families={families} onChange={setFilters} />
                  )}
                </div>

                {filtered.length === 0 ? (
                  <NoResults message={t('web.components.no_components_match_search')} onClear={clearAll} />
                ) : (
                  sections.map((section) => (
                    <LibrarySection key={section.key} title={section.title} count={section.items.length} grid={TILE_GRID}>
                        {section.items.map((component, index) => (
                          <li key={component.id}>
                            <ComponentTile
                              component={component}
                              first={!!search.trim() && section === sections[0] && index === 0}
                              busy={busyId === component.id}
                              onRename={() => { setRenaming(component); setRenameValue(component.name); }}
                              onDuplicate={() => void duplicate(component)}
                              onDelete={() => setDeleting(component)}
                              onShowUsages={() => setUsagesOf(component)}
                            />
                          </li>
                        ))}
                    </LibrarySection>
                  ))
                )}
              </div>
            </div>
          </div>
        )}
      </PageContainer>

      <FilterDialog
        open={filterOpen}
        onOpenChange={setFilterOpen}
        components={components}
        search={search}
        filters={filters}
        onApply={(next) => { setFilters(next); setFilterOpen(false); }}
      />

      <Dialog open={createOpen} onOpenChange={setCreateOpen}>
        <DialogContent size="sm">
          <DialogHeader><DialogTitle>{t('web.components.create_component')}</DialogTitle></DialogHeader>
          <DialogBody>
            <form id="web-component-form" onSubmit={(event) => { event.preventDefault(); if (newName.trim()) void create(); }}>
              <Field
                label={t('common.name')}
                htmlFor="component-name"
                required
                hint={t('web.components.land_straight_canvas_description')}
              >
                <Input
                  id="component-name"
                  autoFocus
                  value={newName}
                  placeholder={t('web.components.pricing_card')}
                  onChange={(event) => setNewName(event.target.value)}
                />
              </Field>
            </form>
          </DialogBody>
          <DialogFooter>
            <Button variant="outline" onClick={() => setCreateOpen(false)}>{t('common.cancel')}</Button>
            <Button type="submit" form="web-component-form" loading={creating} disabled={!newName.trim()}>
              {creating ? t('web.components.creating') : t('web.components.create_open')}
            </Button>
          </DialogFooter>
        </DialogContent>
      </Dialog>

      <Dialog open={!!renaming} onOpenChange={(open) => { if (!open) setRenaming(null); }}>
        <DialogContent size="sm">
          <DialogHeader><DialogTitle>{t('web.components.rename_component')}</DialogTitle></DialogHeader>
          <DialogBody>
            <form id="web-component-rename-form" onSubmit={(event) => { event.preventDefault(); void rename(); }}>
              <Field label={t('common.name')} htmlFor="component-rename" required hint={t('web.components.existing_usages_keep_working')}>
                <Input
                  id="component-rename"
                  autoFocus
                  value={renameValue}
                  onChange={(event) => setRenameValue(event.target.value)}
                />
              </Field>
            </form>
          </DialogBody>
          <DialogFooter>
            <Button variant="outline" onClick={() => setRenaming(null)}>{t('common.cancel')}</Button>
            <Button type="submit" form="web-component-rename-form" loading={busyId === renaming?.id} disabled={!renameValue.trim()}>{t('common.rename')}</Button>
          </DialogFooter>
        </DialogContent>
      </Dialog>

      <DeleteComponentDialog
        component={deleting}
        onClose={() => setDeleting(null)}
        onDeleted={(id) => {
          setComponents((current) => current.filter((item) => item.id !== id));
          setDeleting(null);
        }}
      />
      <ComponentUsagesDialog component={usagesOf} onClose={() => setUsagesOf(null)} />
    </>
  );
}

// ── Grid tile ───────────────────────────────────────────────

/**
 * One Component: its rendered preview, name and category, how widely it is
 * used and when it last changed. The tile is a link — a click opens the
 * Builder, a middle click a new tab — and the menu holds the rest.
 */
function ComponentTile({ component, first, busy, onRename, onDuplicate, onDelete, onShowUsages }: {
  component: WebComponent;
  /** The hit Enter in the search opens. */
  first: boolean;
  busy: boolean;
  onRename: () => void;
  onDuplicate: () => void;
  onDelete: () => void;
  onShowUsages: () => void;
}) {
  const { t } = useTranslation();
  const location = useLocation();
  const count = component.usage_count ?? 0;

  return (
    <LibraryTile
      to={`/web/components/${component.id}/builder`}
      // The Builder's back link returns to this view, filters and all.
      linkState={{ listUrl: `${location.pathname}${location.search}` }}
      previewUrl={webRenderUrls.componentStill(component.id)}
      name={component.name}
      title={component.description ?? component.name}
      marker={isBuiltIn(component) ? <Lock className="h-3 w-3 shrink-0 text-[var(--color-fg-muted)]" aria-label={t('web.components.protected_master')} /> : null}
      subtitle={component.category?.trim() || t('web.components.filters.no_category')}
      changedAt={component.updated_at ?? component.created_at}
      usage={{
        count,
        label: t('web.components.used_places', { count }),
        emptyLabel: t('web.components.not_used'),
        ariaLabel: t('web.components.usages_dialog.open', { name: component.name }),
        onShow: onShowUsages,
      }}
      highlighted={first}
      busy={busy}
      menuLabel={t('web.components.more_actions_name', { name: component.name })}
      menu={(
        <>
          <DropdownMenuItem onClick={onRename}>
            <Pencil />{t('common.rename')}
          </DropdownMenuItem>
          <DropdownMenuItem onClick={onDuplicate}>
            <Copy />{t('common.duplicate')}
          </DropdownMenuItem>
          <DropdownMenuSeparator />
          <DropdownMenuItem destructive onClick={onDelete}>
            <Trash2 />{t('common.delete')}
          </DropdownMenuItem>
        </>
      )}
    />
  );
}

// ── Delete with dependency resolution ───────────────────────

/**
 * Deleting a Component is refused while anything depends on it, so the dialog
 * leads with the dependants rather than a generic warning — the author needs to
 * know what to change, not that something went wrong.
 */
function DeleteComponentDialog({ component, onClose, onDeleted }: {
  component: WebComponent | null;
  onClose: () => void;
  onDeleted: (id: string) => void;
}) {
  const { t } = useTranslation();
  const [usages, setUsages] = useState<ComponentUsage[] | null>(null);
  const [loading, setLoading] = useState(false);
  const [deleting, setDeleting] = useState(false);

  useEffect(() => {
    if (!component) { setUsages(null); return; }
    let active = true;
    setLoading(true);
    webApi.getComponentUsages(component.id)
      .then((result) => { if (active) setUsages(result.usages ?? []); })
      .catch(() => { if (active) setUsages(null); })
      .finally(() => { if (active) setLoading(false); });
    return () => { active = false; };
  }, [component]);

  const remove = async () => {
    if (!component) return;
    setDeleting(true);
    try {
      await webApi.deleteComponent(component.id);
      toast.success(t('web.components.deleted_name', { name: component.name }));
      onDeleted(component.id);
    } catch (error) {
      toast.error(errorMessage(error, t, { fallback: 'web.components.component_not_deleted' }));
    } finally {
      setDeleting(false);
    }
  };

  const blocked = (usages?.length ?? 0) > 0;

  return (
    <Dialog open={!!component} onOpenChange={(open) => { if (!open) onClose(); }}>
      <DialogContent size="sm">
        <DialogHeader>
          <DialogTitle className="flex items-center gap-2">{!blocked && !loading && <AlertTriangle className="h-4 w-4 shrink-0 text-[var(--color-danger)]" />}{t('web.components.delete_name', { name: component?.name })}</DialogTitle>
        </DialogHeader>
        <DialogBody className="space-y-3">
          {loading ? (
            <div className="space-y-2" aria-busy="true">
              <Skeleton className="h-4 w-3/4" />
              <Skeleton className="h-4 w-1/2" />
            </div>
          ) : blocked ? (
            <>
              <p className="text-sm text-[var(--color-fg)]">
                {t('web.components.still_used_by', { count: usages!.length })}
              </p>
              <ul className="max-h-48 space-y-1 overflow-y-auto rounded-md border border-[var(--color-border-subtle)] p-2">
                {usages!.map((usage) => (
                  <li key={`${usage.type}:${usage.id}`} className="flex items-center gap-2 text-xs">
                    <Blocks className="h-3.5 w-3.5 shrink-0 text-[var(--color-fg-muted)]" />
                    <span className="min-w-0 flex-1 truncate text-[var(--color-fg)]">{usage.name}</span>
                    <span className="shrink-0 text-[var(--color-fg-muted)]">{usageLabel(usage.type)}</span>
                  </li>
                ))}
              </ul>
            </>
          ) : (
            <p className="text-sm text-[var(--color-fg-muted)]">
              {t('web.components.nothing_uses_component_deleting')}
            </p>
          )}
        </DialogBody>
        <DialogFooter>
          <Button variant="outline" onClick={onClose}>{blocked ? t('common.close') : t('common.cancel')}</Button>
          {!blocked && !loading && (
            <Button variant="danger" onClick={() => void remove()} loading={deleting}>
              {deleting ? t('common.deleting') : t('web.components.delete_component')}
            </Button>
          )}
        </DialogFooter>
      </DialogContent>
    </Dialog>
  );
}

// ── Presentation helpers ────────────────────────────────────

const USAGE_LABELS: Record<ComponentUsage['type'], string> = {
  component: 'web.components.usage.component',
  template: 'web.components.usage.template',
  page: 'web.components.usage.page',
  published_page: 'web.components.usage.published_page',
};

function usageLabel(type: ComponentUsage['type']): string {
  return USAGE_LABELS[type] ?? type;
}
