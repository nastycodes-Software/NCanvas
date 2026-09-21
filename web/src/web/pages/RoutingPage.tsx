import { useState, useEffect, useCallback, useMemo } from 'react';
import { useParams } from 'react-router-dom';
import { Button } from '@/components/ui/button';
import { toast } from '@/components/ui/sonner';

import { Badge } from '@/components/ui/badge';
import { ConfirmDialog } from '@/components/ConfirmDialog';
import { webApi, type WebRedirect } from '../lib/webApi';
import {
  ChevronRight, Plus, Trash2,
  MoreHorizontal, Pencil, ArrowRightLeft,
} from 'lucide-react';
import {
  EmptyState, ListSkeleton, Mono, NoResults, ResourceError, ResultCount, RowActions, SearchField, SortableTh, TableHeadRow, TableRow, TableShell, Td, Th, Toolbar,
} from '@/components/layout/ResourceLayout';
import { StatusBadge } from '@/components/StatusBadge';
import { WebsiteSettingsFrame } from '../components/layout/WebsiteSettingsFrame';
import {
  DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger,
  DropdownMenuSeparator,
} from '@/components/ui/dropdown-menu';
import { Dialog, DialogBody, DialogContent, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Field, SwitchField } from '@/components/ui/field';
import { Switch } from '@/components/ui/switch';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { useTranslation } from '@/i18n/I18nProvider';
import { errorMessage } from '@/i18n/errors';

type RedirectSortField = 'source_path' | 'target_path' | 'status_code' | 'hit_count';
type SortDir = 'asc' | 'desc';

interface RedirectFormValues {
  source_path: string;
  target_path: string;
  status_code: number;
  is_active: boolean;
}

const EMPTY_REDIRECT_FORM: RedirectFormValues = {
  source_path: '',
  target_path: '',
  status_code: 301,
  is_active: true,
};

export default function RoutingPage() {
  const { t } = useTranslation();
  const { id: websiteId } = useParams<{ id: string }>();

  const [redirects, setRedirects] = useState<WebRedirect[]>([]);
  const [loading, setLoading] = useState(true);
  const [loadError, setLoadError] = useState<string | null>(null);

  const [redirectSearch, setRedirectSearch] = useState('');
  const [sortField, setSortField] = useState<RedirectSortField>('source_path');
  const [sortDir, setSortDir] = useState<SortDir>('asc');

  const [redirectFormOpen, setRedirectFormOpen] = useState(false);
  const [redirectFormValues, setRedirectFormValues] = useState<RedirectFormValues>(EMPTY_REDIRECT_FORM);
  const [editingRedirect, setEditingRedirect] = useState<WebRedirect | null>(null);
  const [savingRedirect, setSavingRedirect] = useState(false);

  const [deleteRedirectConfirm, setDeleteRedirectConfirm] = useState<string | null>(null);
  const [deletingRedirect, setDeletingRedirect] = useState(false);

  const loadData = useCallback(async () => {
    if (!websiteId) return;
    setLoading(true);
    setLoadError(null);
    try {
      const redirectsRes = await webApi.listRedirects(websiteId);
      setRedirects(redirectsRes.redirects ?? []);
    } catch (e) {
      setLoadError(errorMessage(e, t, { fallback: 'web.routing.failed_load_routing_data' }));
    } finally {
      setLoading(false);
    }
  }, [websiteId]);

  useEffect(() => { loadData(); }, [loadData]);

  const filteredRedirects = useMemo(() => {
    let result = redirects;

    if (redirectSearch.trim()) {
      const q = redirectSearch.toLowerCase();
      result = result.filter((r) =>
        r.source_path.toLowerCase().includes(q) ||
        r.target_path.toLowerCase().includes(q)
      );
    }

    result = [...result].sort((a, b) => {
      let cmp = 0;
      switch (sortField) {
        case 'source_path':
          cmp = a.source_path.localeCompare(b.source_path);
          break;
        case 'target_path':
          cmp = a.target_path.localeCompare(b.target_path);
          break;
        case 'status_code':
          cmp = a.status_code - b.status_code;
          break;
        case 'hit_count':
          cmp = a.hit_count - b.hit_count;
          break;
      }
      return sortDir === 'asc' ? cmp : -cmp;
    });

    return result;
  }, [redirects, redirectSearch, sortField, sortDir]);

  const toggleSort = (field: RedirectSortField) => {
    if (sortField === field) {
      setSortDir((d) => (d === 'asc' ? 'desc' : 'asc'));
    } else {
      setSortField(field);
      setSortDir('asc');
    }
  };

  const openCreateRedirect = () => {
    setEditingRedirect(null);
    setRedirectFormValues(EMPTY_REDIRECT_FORM);
    setRedirectFormOpen(true);
  };

  const openEditRedirect = (redirect: WebRedirect) => {
    setEditingRedirect(redirect);
    setRedirectFormValues({
      source_path: redirect.source_path,
      target_path: redirect.target_path,
      status_code: redirect.status_code,
      is_active: redirect.is_active,
    });
    setRedirectFormOpen(true);
  };

  const saveRedirect = async () => {
    if (!websiteId || !redirectFormValues.source_path.trim() || !redirectFormValues.target_path.trim()) {
      toast.error(t('web.routing.source_target_paths_required'));
      return;
    }
    setSavingRedirect(true);
    try {
      const payload = {
        source_path: redirectFormValues.source_path,
        target_path: redirectFormValues.target_path,
        status_code: redirectFormValues.status_code,
        is_active: redirectFormValues.is_active,
      };
      if (editingRedirect) {
        const res = await webApi.updateRedirect(websiteId, editingRedirect.id, payload);
        setRedirects((prev) => prev.map((r) => (r.id === res.redirect.id ? res.redirect : r)));
        toast.success(t('web.routing.redirect_updated'));
      } else {
        const res = await webApi.createRedirect(websiteId, payload);
        setRedirects((prev) => [res.redirect, ...prev]);
        toast.success(t('web.routing.redirect_created'));
      }
      setRedirectFormOpen(false);
    } catch (e) {
      toast.error(errorMessage(e, t, { fallback: 'web.routing.failed_save_redirect' }));
    } finally {
      setSavingRedirect(false);
    }
  };

  const deleteRedirect = async (id: string) => {
    if (!websiteId) return;
    setDeletingRedirect(true);
    try {
      await webApi.deleteRedirect(websiteId, id);
      setRedirects((prev) => prev.filter((r) => r.id !== id));
      toast.success(t('web.routing.redirect_deleted'));
    } catch (e) {
      toast.error(errorMessage(e, t, { fallback: 'web.routing.failed_delete_redirect' }));
    } finally {
      setDeletingRedirect(false);
      setDeleteRedirectConfirm(null);
    }
  };

  const createButton = (
    <Button onClick={openCreateRedirect}>
      <Plus />{t('web.routing.create_redirect')}
    </Button>
  );

  return (
    <WebsiteSettingsFrame
      websiteId={websiteId ?? ''}
      section="routing"
      title={t('web.routing.title')}
      description={t('ncanvas.redirects_hint')}
    >

      {loading ? (
        <ListSkeleton bare />
      ) : loadError ? (
        <ResourceError icon={ArrowRightLeft} title={t('web.routing.routing_not_loaded')} message={loadError} onRetry={() => void loadData()} />
      ) : (
        <div className="space-y-4">
            {redirects.length === 0 ? (
              <EmptyState
                icon={ArrowRightLeft}
                title={t('web.routing.no_redirects')}
                description={t('web.routing.redirect_sends_path_another')}
                action={createButton}
              />
            ) : (
              <>
                <Toolbar right={createButton}>
                  <SearchField
                    label={t('web.routing.search_redirects')}
                    placeholder={t('web.routing.search_source_target_path')}
                    value={redirectSearch}
                    onChange={setRedirectSearch}
                  />
                  <ResultCount>{t('common.count_of', { count: filteredRedirects.length, total: redirects.length })}</ResultCount>
                </Toolbar>

                {filteredRedirects.length === 0 ? (
                  <NoResults message={t('web.routing.no_redirects_match_search')} onClear={() => setRedirectSearch('')} />
                ) : (
                  <TableShell>
                    <TableHeadRow>
                      <SortableTh field="source_path" label={t('web.routing.source')} active={sortField} direction={sortDir} onSort={toggleSort} />
                      <Th className="w-8" />
                      <SortableTh field="target_path" label={t('web.routing.target')} active={sortField} direction={sortDir} onSort={toggleSort} />
                      <SortableTh field="status_code" label={t('web.routing.code')} active={sortField} direction={sortDir} onSort={toggleSort} />
                      <Th>{t('common.status')}</Th>
                      <SortableTh field="hit_count" label={t('web.routing.hits')} active={sortField} direction={sortDir} onSort={toggleSort} align="right" />
                      <Th className="w-12"><span className="sr-only">{t('common.actions')}</span></Th>
                    </TableHeadRow>
                    <tbody>
                      {filteredRedirects.map((redirect) => (
                        <TableRow key={redirect.id}>
                          <Td className="max-w-[16rem]"><Mono>{redirect.source_path}</Mono></Td>
                          <Td className="text-center"><ChevronRight className="inline h-3.5 w-3.5 text-[var(--color-fg-subtle)]" /></Td>
                          <Td className="max-w-[16rem]"><Mono>{redirect.target_path}</Mono></Td>
                          <Td><Badge>{redirect.status_code}</Badge></Td>
                          <Td>
                            <StatusBadge status={redirect.is_active ? 'active' : 'inactive'} label={redirect.is_active ? t('common.active') : t('common.inactive')} />
                          </Td>
                          <Td align="right" className="tabular-nums text-[var(--color-fg-muted)]">{redirect.hit_count}</Td>
                          <Td>
                            <RowActions>
                              <DropdownMenu>
                                <DropdownMenuTrigger asChild>
                                  <Button variant="ghost" size="icon-xs" aria-label={t('web.routing.more_actions_source_path', { source_path: redirect.source_path })}>
                                    <MoreHorizontal />
                                  </Button>
                                </DropdownMenuTrigger>
                                <DropdownMenuContent align="end">
                                  <DropdownMenuItem onClick={() => openEditRedirect(redirect)}>
                                    <Pencil />{t('common.edit')}
                                  </DropdownMenuItem>
                                  <DropdownMenuSeparator />
                                  <DropdownMenuItem destructive onClick={() => setDeleteRedirectConfirm(redirect.id)}>
                                    <Trash2 />{t('common.delete')}
                                  </DropdownMenuItem>
                                </DropdownMenuContent>
                              </DropdownMenu>
                            </RowActions>
                          </Td>
                        </TableRow>
                      ))}
                    </tbody>
                  </TableShell>
                )}
              </>
            )}
        </div>
      )}

      <Dialog open={redirectFormOpen} onOpenChange={setRedirectFormOpen}>
        <DialogContent size="md">
          <DialogHeader>
            <DialogTitle>{editingRedirect ? t('web.routing.edit_redirect') : t('web.routing.create_redirect')}</DialogTitle>
          </DialogHeader>
          <DialogBody>
            <form id="web-redirect-form" className="space-y-4" onSubmit={(event) => { event.preventDefault(); if (!savingRedirect && redirectFormValues.source_path.trim() && redirectFormValues.target_path.trim()) void saveRedirect(); }}>
              <Field label={t('web.routing.source_path')} htmlFor="redirect-source" required>
                <Input
                  id="redirect-source"
                  className="font-mono text-xs"
                  value={redirectFormValues.source_path}
                  onChange={(e) => setRedirectFormValues((v) => ({ ...v, source_path: e.target.value }))}
                  placeholder="/old-page"
                />
              </Field>
              <Field label={t('web.routing.target_path')} htmlFor="redirect-target" required>
                <Input
                  id="redirect-target"
                  className="font-mono text-xs"
                  value={redirectFormValues.target_path}
                  onChange={(e) => setRedirectFormValues((v) => ({ ...v, target_path: e.target.value }))}
                  placeholder="/new-page"
                />
              </Field>
              <Field label={t('web.routing.status_code')} htmlFor="redirect-status">
                <Select
                  value={String(redirectFormValues.status_code)}
                  onValueChange={(v) => setRedirectFormValues((f) => ({ ...f, status_code: parseInt(v, 10) }))}
                >
                  <SelectTrigger id="redirect-status"><SelectValue /></SelectTrigger>
                  <SelectContent>
                    <SelectItem value="301">{t('web.routing.n301_permanent')}</SelectItem>
                    <SelectItem value="302">{t('web.routing.n302_found')}</SelectItem>
                    <SelectItem value="307">{t('web.routing.n307_temporary')}</SelectItem>
                    <SelectItem value="308">{t('web.routing.n308_permanent_preserve_method')}</SelectItem>
                  </SelectContent>
                </Select>
              </Field>
              <SwitchField label={t('common.active')} htmlFor="redirect-active" hint={t('web.routing.inactive_redirect_kept_but')}>
                <Switch
                  id="redirect-active"
                  checked={redirectFormValues.is_active}
                  onCheckedChange={(checked) => setRedirectFormValues((f) => ({ ...f, is_active: checked }))}
                />
              </SwitchField>
            </form>
          </DialogBody>
          <DialogFooter>
            <Button type="button" variant="outline" onClick={() => setRedirectFormOpen(false)}>{t('common.cancel')}</Button>
            <Button type="submit" form="web-redirect-form" loading={savingRedirect} disabled={!redirectFormValues.source_path.trim() || !redirectFormValues.target_path.trim()}>
              {savingRedirect ? t('common.saving') : editingRedirect ? t('common.save') : t('common.create')}
            </Button>
          </DialogFooter>
        </DialogContent>
      </Dialog>

      <ConfirmDialog
        open={!!deleteRedirectConfirm}
        onOpenChange={() => setDeleteRedirectConfirm(null)}
        title={t('web.routing.delete_redirect')}
        description={t('web.routing.links_source_path_answer')}
        onConfirm={() => deleteRedirectConfirm && deleteRedirect(deleteRedirectConfirm)}
        loading={deletingRedirect}
      />
    </WebsiteSettingsFrame>
  );
}
