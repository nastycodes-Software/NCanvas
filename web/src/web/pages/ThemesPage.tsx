/**
 * The theme library.
 *
 * A theme is judged by how it looks, so this is the one Web overview that is a
 * grid: each card carries a swatch strip read out of the theme's own colour
 * tokens. The swatches are the theme's real values — there are no decorative
 * palettes here, because a palette that is not the theme's would be a lie about
 * what applying it does.
 */
import { useCallback, useEffect, useMemo, useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { StatusBadge } from '@/components/StatusBadge';
import { Button } from '@/components/ui/button';
import { ConfirmDialog } from '@/components/ConfirmDialog';
import { Dialog, DialogBody, DialogContent, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Field } from '@/components/ui/field';
import { Textarea } from '@/components/ui/textarea';
import { toast } from '@/components/ui/sonner';
import {
  DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuSeparator, DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Download, MoreHorizontal, Paintbrush, Palette, Plus, Star, ToggleLeft, ToggleRight, Trash2 } from 'lucide-react';
import { webApi, type WebTheme } from '../lib/webApi';
import { emptyThemeDefinition, themeDefinitionPayload } from '../lib/theme';
import { PageContainer } from '@/components/layout/PageContainer';
import { PageHeader } from '@/components/PageHeader';
import {
  EmptyState, FilterTabs, ListSkeleton, NoResults, ResourceError, ResultCount, SearchField, Toolbar,
} from '@/components/layout/ResourceLayout';
import { useTranslation } from '@/i18n/I18nProvider';
import { errorMessage } from '@/i18n/errors';

type StatusFilter = 'all' | 'enabled' | 'disabled';

const EMPTY_FORM = { name: '', identifier: '', description: '' };

/**
 * The first few colour tokens, in the order the theme declares them — a real
 * sample of the theme rather than a decorative gradient.
 */
function themeSwatches(theme: WebTheme): string[] {
  const tokens = theme.definition?.tokens ?? {};
  const colors: string[] = [];
  for (const token of Object.values(tokens)) {
    if (token?.type !== 'color') continue;
    const value = token.value;
    if (typeof value === 'string' && value.trim() !== '') colors.push(value);
    if (colors.length === 6) break;
  }
  return colors;
}

export default function ThemesPage() {
  const { t } = useTranslation();
  const navigate = useNavigate();
  const [themes, setThemes] = useState<WebTheme[]>([]);
  const [loading, setLoading] = useState(true);
  const [loadError, setLoadError] = useState<string | null>(null);
  const [search, setSearch] = useState('');
  const [statusFilter, setStatusFilter] = useState<StatusFilter>('all');
  const [createOpen, setCreateOpen] = useState(false);
  const [form, setForm] = useState(EMPTY_FORM);
  const [saving, setSaving] = useState(false);
  const [deleting, setDeleting] = useState<WebTheme | null>(null);
  const [busyId, setBusyId] = useState<string | null>(null);

  const load = useCallback(async () => {
    setLoading(true);
    setLoadError(null);
    try {
      setThemes((await webApi.listThemes()).themes ?? []);
    } catch (error) {
      setLoadError(errorMessage(error, t, { fallback: 'web.theme.themes_not_loaded_message' }));
    } finally {
      setLoading(false);
    }
  }, []);
  useEffect(() => { void load(); }, [load]);


  const counts = useMemo(() => ({
    all: themes.length,
    enabled: themes.filter((theme) => theme.enabled).length,
    disabled: themes.filter((theme) => !theme.enabled).length,
  }), [themes]);

  const filtered = useMemo(() => {
    const query = search.trim().toLowerCase();
    return themes.filter((theme) => {
      if (statusFilter === 'enabled' && !theme.enabled) return false;
      if (statusFilter === 'disabled' && theme.enabled) return false;
      if (!query) return true;
      return `${theme.name} ${theme.identifier} ${theme.description ?? ''}`.toLowerCase().includes(query);
    });
  }, [themes, search, statusFilter]);

  const create = async () => {
    if (!form.name.trim()) return;
    setSaving(true);
    try {
      const { theme } = await webApi.createTheme({
        name: form.name.trim(),
        identifier: form.identifier.trim(),
        description: form.description.trim() || null,
        ...themeDefinitionPayload(emptyThemeDefinition()),
      });
      setCreateOpen(false);
      setForm(EMPTY_FORM);
      navigate(`/web/themes/${theme.id}/studio`);
    } catch (error) {
      toast.error(errorMessage(error, t, { fallback: 'web.theme.theme_not_created' }));
    } finally {
      setSaving(false);
    }
  };

  const toggle = async (theme: WebTheme) => {
    setBusyId(theme.id);
    try {
      const result = await webApi.toggleThemeEnabled(theme.id);
      setThemes((current) => current.map((item) => (item.id === theme.id ? result.theme : item)));
    } catch (error) {
      toast.error(errorMessage(error, t, { fallback: 'web.theme.theme_not_updated' }));
    } finally {
      setBusyId(null);
    }
  };

  const setDefault = async (theme: WebTheme) => {
    setBusyId(theme.id);
    try {
      await webApi.setDefaultTheme(theme.id);
      setThemes((current) => current.map((item) => ({ ...item, is_default: item.id === theme.id })));
      toast.success(`${theme.name} is now the default theme`);
    } catch (error) {
      toast.error(errorMessage(error, t, { fallback: 'web.theme.default_theme_not_changed' }));
    } finally {
      setBusyId(null);
    }
  };

  const exportTheme = async (theme: WebTheme) => {
    try {
      const result = await webApi.exportTheme(theme.id);
      const url = URL.createObjectURL(new Blob([JSON.stringify(result.export, null, 2)], { type: 'application/json' }));
      const link = document.createElement('a');
      link.href = url;
      link.download = `${theme.identifier}-theme.json`;
      link.click();
      URL.revokeObjectURL(url);
    } catch (error) {
      toast.error(errorMessage(error, t, { fallback: 'web.theme.theme_not_exported' }));
    }
  };

  const [removing, setRemoving] = useState(false);
  const remove = async () => {
    if (!deleting) return;
    setRemoving(true);
    try {
      await webApi.deleteTheme(deleting.id);
      setThemes((current) => current.filter((item) => item.id !== deleting.id));
      toast.success(`${deleting.name} deleted`);
    } catch (error) {
      toast.error(errorMessage(error, t, { fallback: 'web.theme.theme_not_deleted' }));
    } finally {
      setRemoving(false);
      setDeleting(null);
    }
  };

  const createButton = (
    <Button onClick={() => { setForm(EMPTY_FORM); setCreateOpen(true); }}>
      <Plus />{t('web.theme.create_theme')}
    </Button>
  );

  return (
    <>
      <PageContainer>
        <PageHeader
          title={t('web.theme.themes')}
          actions={createButton}
        />

        {loading ? (
          <ListSkeleton bare />
        ) : loadError ? (
          <ResourceError icon={Palette} title={t('web.theme.themes_not_loaded')} message={loadError} onRetry={() => void load()} />
        ) : themes.length === 0 ? (
          <EmptyState
            icon={Palette}
            title={t('web.theme.no_themes')}
            description={t('web.theme.theme_token_set_colours')}
            action={createButton}
          />
        ) : (
          <>
            <Toolbar right={<ResultCount>{t('common.count_of', { count: filtered.length, total: themes.length })}</ResultCount>}>
              <SearchField
                label={t('web.theme.search_themes')}
                placeholder={t('web.theme.search_name_identifier')}
                value={search}
                onChange={setSearch}
              />
              <FilterTabs<StatusFilter>
                label={t('web.theme.filter_availability')}
                value={statusFilter}
                onChange={setStatusFilter}
                options={[
                  { value: 'all', label: t('web.theme.all'), count: counts.all },
                  { value: 'enabled', label: t('common.enabled'), count: counts.enabled },
                  { value: 'disabled', label: t('common.disabled'), count: counts.disabled },
                ]}
              />
            </Toolbar>

            {filtered.length === 0 ? (
              <NoResults message={t('web.theme.no_themes_match_search')} onClear={() => { setSearch(''); setStatusFilter('all'); }} />
            ) : (
              <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4">
                {filtered.map((theme) => {
                  const swatches = themeSwatches(theme);
                  const studioPath = `/web/themes/${theme.id}/studio`;
                  return (
                    <article
                      key={theme.id}
                      className="flex flex-col overflow-hidden rounded-lg border border-[var(--color-border)] bg-[var(--color-bg)] shadow-xs transition-colors hover:border-[var(--color-border-strong)]"
                    >
                      {/* The swatch strip is the theme's real colours; the link on it
                          is the card's primary action, the same one the button below offers. */}
                      <Link
                        to={studioPath}
                        className="flex h-12 w-full focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-[var(--color-accent)]"
                        aria-label={t('web.theme.open_name_theme_studio', { name: theme.name })}
                      >
                        {swatches.length > 0 ? swatches.map((color, index) => (
                          <span key={`${color}-${index}`} className="flex-1" style={{ backgroundColor: color }} />
                        )) : (
                          <span className="flex flex-1 items-center justify-center bg-[var(--color-bg-muted)] text-2xs text-[var(--color-fg-muted)]">
                            {t('web.theme.no_colour_tokens')}
                          </span>
                        )}
                      </Link>
                      <div className="flex flex-1 flex-col gap-2 p-3">
                        <div className="flex items-start justify-between gap-2">
                          <div className="min-w-0">
                            <span className="flex items-center gap-1.5">
                              <Link to={studioPath} className="truncate text-sm font-medium text-[var(--color-fg)] hover:underline">{theme.name}</Link>
                              {theme.is_default && <Star className="h-3 w-3 shrink-0 fill-[var(--color-accent)] text-[var(--color-accent-text)]" aria-label={t('web.theme.default_theme')} />}
                            </span>
                            <code className="block truncate font-mono text-2xs text-[var(--color-fg-muted)]">{theme.identifier}</code>
                          </div>
                          <div className="flex shrink-0 items-center gap-1">
                            <Button variant="outline" size="xs" asChild>
                              <Link to={studioPath}><Paintbrush />{t('web.theme.studio')}</Link>
                            </Button>
                            <DropdownMenu>
                              <DropdownMenuTrigger asChild>
                                <Button variant="ghost" size="icon-xs" loading={busyId === theme.id} aria-label={t('web.theme.more_actions_name', { name: theme.name })}>
                                  {busyId !== theme.id && <MoreHorizontal />}
                                </Button>
                              </DropdownMenuTrigger>
                              <DropdownMenuContent align="end">
                                <DropdownMenuItem onClick={() => navigate(studioPath)}>
                                  <Paintbrush />{t('web.theme.open_studio')}
                                </DropdownMenuItem>
                                <DropdownMenuItem disabled={busyId === theme.id} onClick={() => void toggle(theme)}>
                                  {theme.enabled ? <ToggleRight /> : <ToggleLeft />}
                                  {theme.enabled ? t('web.theme.disable') : t('web.theme.enable')}
                                </DropdownMenuItem>
                                {!theme.is_default && (
                                  <DropdownMenuItem disabled={busyId === theme.id} onClick={() => void setDefault(theme)}>
                                    <Star />{t('web.theme.set_default')}
                                  </DropdownMenuItem>
                                )}
                                <DropdownMenuItem onClick={() => void exportTheme(theme)}>
                                  <Download />{t('web.theme.export')}
                                </DropdownMenuItem>
                                <DropdownMenuSeparator />
                                <DropdownMenuItem destructive onClick={() => setDeleting(theme)}>
                                  <Trash2 />{t('common.delete')}
                                </DropdownMenuItem>
                              </DropdownMenuContent>
                            </DropdownMenu>
                          </div>
                        </div>
                        {theme.description && (
                          <p className="line-clamp-2 text-xs leading-relaxed text-[var(--color-fg-muted)]">{theme.description}</p>
                        )}
                        <div className="mt-auto flex items-center gap-2 pt-1">
                          <StatusBadge status={theme.enabled ? 'enabled' : 'disabled'} label={theme.enabled ? t('common.enabled') : t('common.disabled')} />
                          <span className="ms-auto font-mono text-2xs text-[var(--color-fg-subtle)]">v{theme.version}</span>
                        </div>
                      </div>
                    </article>
                  );
                })}
              </div>
            )}
          </>
        )}
      </PageContainer>

      <Dialog open={createOpen} onOpenChange={setCreateOpen}>
        <DialogContent size="md">
          <DialogHeader><DialogTitle>{t('web.theme.create_theme')}</DialogTitle></DialogHeader>
          <DialogBody>
            <form id="web-theme-form" className="space-y-4" onSubmit={(event) => { event.preventDefault(); void create(); }}>
              <Field label={t('common.name')} htmlFor="theme-name" required>
                <Input id="theme-name" autoFocus value={form.name} onChange={(event) => setForm({ ...form, name: event.target.value })} placeholder={t('web.theme.editorial')} />
              </Field>
              <Field label={t('web.theme.identifier')} htmlFor="theme-identifier" hint={t('web.theme.generated_name_if_left')}>
                <Input
                  id="theme-identifier"
                  className="font-mono text-xs"
                  value={form.identifier}
                  onChange={(event) => setForm({ ...form, identifier: event.target.value })}
                  placeholder="editorial"
                />
              </Field>
              <Field label={t('common.description')} htmlFor="theme-description">
                <Textarea
                  id="theme-description"
                  rows={2}
                  value={form.description}
                  onChange={(event) => setForm({ ...form, description: event.target.value })}
                  placeholder={t('web.theme.visual_system')}
                />
              </Field>
            </form>
          </DialogBody>
          <DialogFooter>
            <Button variant="outline" onClick={() => setCreateOpen(false)}>{t('common.cancel')}</Button>
            <Button type="submit" form="web-theme-form" loading={saving} disabled={!form.name.trim()}>
              {t('web.theme.create_open_studio')}
            </Button>
          </DialogFooter>
        </DialogContent>
      </Dialog>

      <ConfirmDialog
        open={!!deleting}
        onOpenChange={() => setDeleting(null)}
        title={deleting ? t('web.theme.delete_name', { name: deleting.name }) : t('web.theme.delete_theme')}
        description={t('web.theme.websites_using_theme_pointed')}
        onConfirm={() => void remove()}
        loading={removing}
      />
    </>
  );
}
