import { useCallback, useEffect, useMemo, useState } from 'react';
import { Link, useLocation, useNavigate, useParams } from 'react-router-dom';
import { WebsiteAreaFrame } from '../components/library/WebsiteAreaFrame';
import { CreateFormDialog, DeleteFormDialog, RenameFormDialog } from '../components/forms/FormDialogs';
import {
  Copy, FileText, Inbox, ListChecks, MoreHorizontal, Pencil, Plus, Trash2,
} from 'lucide-react';

import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
  DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuSeparator, DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { StatusBadge } from '@/components/StatusBadge';
import { toast } from '@/components/ui/sonner';

import { webApi } from '../lib/webApi';

import { formsOfWebsite } from '../lib/forms/library';
import type { FormBlueprint, WebFormSummary } from '../lib/forms/types';
import {
  EmptyState as ResourceEmptyState, FilterTabs, ListSkeleton, NoResults, ResourceError, ResultCount, RowActions, SearchField, SortableTh, TableHeadRow, TableRow, TableShell, Td, Th, Toolbar,
} from '@/components/layout/ResourceLayout';
import { useTranslation, useFormat } from '@/i18n/I18nProvider';
import { useCreateIntent } from '../lib/useCreateIntent';
import { errorMessage } from '@/i18n/errors';

type SortField = 'name' | 'status' | 'submission_count' | 'updated_at';
type SortDirection = 'asc' | 'desc';
type StatusFilter = 'all' | 'published' | 'draft' | 'unread';

/**
 * A website's forms (its Forms tab): the ones that belong to it, and any
 * other a page, template or component of the website still places. A new one
 * is made here or taken from the form library as a copy of the website's own.
 */
export default function FormsPage() {
  const { t, locale } = useTranslation();
  const format = useFormat();
  const navigate = useNavigate();
  const location = useLocation();
  const { id: websiteId = '' } = useParams<{ id: string }>();
  const [allForms, setForms] = useState<WebFormSummary[]>([]);
  const [used, setUsed] = useState<string[]>([]);
  const forms = useMemo(() => formsOfWebsite(allForms, websiteId, used), [allForms, used, websiteId]);
  // The studio's back goes to the list it was opened from.
  const openStudio = (formId: string) => navigate(`/web/forms/${formId}/studio`, { state: { listUrl: `${location.pathname}${location.search}` } });
  const [blueprints, setBlueprints] = useState<FormBlueprint[]>([]);
  const [loading, setLoading] = useState(true);
  const [loadError, setLoadError] = useState<string | null>(null);
  const [search, setSearch] = useState('');
  const [status, setStatus] = useState<StatusFilter>('all');
  const [sortField, setSortField] = useState<SortField>('updated_at');
  const [sortDirection, setSortDirection] = useState<SortDirection>('desc');
  const [creating, setCreating] = useState(false);
  const openCreate = useCallback(() => setCreating(true), []);
  useCreateIntent(openCreate);
  const [renaming, setRenaming] = useState<WebFormSummary | null>(null);
  const [deleting, setDeleting] = useState<WebFormSummary | null>(null);

  const load = useCallback(async () => {
    setLoading(true);
    setLoadError(null);
    try {
      const [formsResult, library, catalog] = await Promise.all([
        webApi.listForms(),
        // Unknown usage hides nothing of the website's own.
        webApi.getWebsiteLibrary(websiteId).catch(() => null),
        webApi.getFormCatalog().catch(() => null),
      ]);
      setForms(formsResult.forms ?? []);
      setUsed(library?.form_ids ?? []);
      setBlueprints(catalog?.blueprints ?? []);
    } catch (error) {
      setLoadError(errorMessage(error, t, { fallback: 'web.forms.forms_not_loaded' }));
    } finally {
      setLoading(false);
    }
    // The blueprints are worded by the server in the request's language.
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [locale, websiteId]);

  useEffect(() => { void load(); }, [load]);


  const counts = useMemo(() => ({
    all: forms.length,
    published: forms.filter((form) => form.status === 'published').length,
    draft: forms.filter((form) => form.status === 'draft').length,
    unread: forms.filter((form) => form.unread_count > 0).length,
  }), [forms]);

  const visible = useMemo(() => {
    const needle = search.trim().toLowerCase();
    const filtered = forms.filter((form) => {
      if (status === 'published' && form.status !== 'published') return false;
      if (status === 'draft' && form.status !== 'draft') return false;
      if (status === 'unread' && form.unread_count === 0) return false;
      if (!needle) return true;
      return [form.name, form.identifier, form.description ?? ''].some((value) => value.toLowerCase().includes(needle));
    });

    const factor = sortDirection === 'asc' ? 1 : -1;
    return [...filtered].sort((a, b) => {
      switch (sortField) {
        case 'submission_count': return (a.submission_count - b.submission_count) * factor;
        case 'status': return a.status.localeCompare(b.status) * factor;
        case 'updated_at': return ((a.updated_at ?? a.created_at) < (b.updated_at ?? b.created_at) ? -1 : 1) * factor;
        default: return a.name.localeCompare(b.name) * factor;
      }
    });
  }, [forms, search, sortDirection, sortField, status]);

  const toggleSort = (field: SortField) => {
    if (sortField === field) setSortDirection((current) => (current === 'asc' ? 'desc' : 'asc'));
    else { setSortField(field); setSortDirection(field === 'name' ? 'asc' : 'desc'); }
  };

  const duplicate = async (form: WebFormSummary) => {
    try {
      const result = await webApi.duplicateForm(form.id);
      toast.success(t('web.forms.name_created', { name: result.form.name }));
      await load();
    } catch (error) {
      toast.error(errorMessage(error, t, { fallback: 'web.forms.form_not_duplicated' }));
    }
  };

  const createButtons = (
      <Button onClick={() => setCreating(true)}>
        <Plus />{t('web.forms.create_form')}
      </Button>
  );

  return (
    <WebsiteAreaFrame
      title={t('web.forms.title')}
      description={t('web.library.description.forms')}
      actions={createButtons}
    >

      {loading ? (
        <ListSkeleton bare />
      ) : loadError ? (
        <ResourceError icon={FileText} title={t('web.forms.forms_not_loaded')} message={loadError} onRetry={() => void load()} />
      ) : forms.length === 0 ? (
        <ResourceEmptyState
          icon={ListChecks}
          title={t('web.library.empty.forms')}
          description={t('web.forms.website_empty')}
          action={<div className="flex flex-wrap justify-center gap-2">{createButtons}</div>}
        />
      ) : (
        <>
          <Toolbar right={<ResultCount>{t('common.count_of', { count: visible.length, total: forms.length })}</ResultCount>}>
            <SearchField
              label={t('web.forms.search_forms')}
              placeholder={t('web.forms.search_name_key')}
              value={search}
              onChange={setSearch}
            />
            <FilterTabs<StatusFilter>
              label={t('web.forms.filter_forms')}
              value={status}
              onChange={setStatus}
              options={[
                { value: 'all', label: t('web.forms.all'), count: counts.all },
                { value: 'published', label: t('common.published'), count: counts.published },
                { value: 'draft', label: t('common.drafts'), count: counts.draft },
                { value: 'unread', label: t('web.forms.unread'), count: counts.unread },
              ]}
            />
          </Toolbar>

          {visible.length === 0 ? (
            <NoResults message={t('web.forms.no_forms_match_search')} onClear={() => { setSearch(''); setStatus('all'); }} />
          ) : (
            <TableShell>
              <TableHeadRow>
                <SortableTh label={t('common.form')} field="name" active={sortField} direction={sortDirection} onSort={toggleSort} />
                <SortableTh label={t('common.status')} field="status" active={sortField} direction={sortDirection} onSort={toggleSort} />
                <Th className="hidden lg:table-cell">{t('web.forms.structure')}</Th>
                <SortableTh label={t('web.forms.submissions')} field="submission_count" active={sortField} direction={sortDirection} onSort={toggleSort} />
                <Th className="hidden xl:table-cell">{t('web.forms.used')}</Th>
                <SortableTh label={t('common.updated_at')} field="updated_at" active={sortField} direction={sortDirection} onSort={toggleSort} className="hidden md:table-cell" />
                <Th align="right"><span className="sr-only">{t('common.actions')}</span></Th>
              </TableHeadRow>
              <tbody>
                {visible.map((form) => (
                  <TableRow key={form.id} onClick={() => openStudio(form.id)}>
                    <Td>
                      <span className="flex min-w-0 items-center gap-1.5">
                        <span className="truncate font-medium text-[var(--color-fg)]">{form.name}</span>
                      </span>
                      <span className="block font-mono text-2xs text-[var(--color-fg-muted)]">{form.identifier}</span>
                    </Td>
                    <Td>
                      <StatusBadge status={form.status} label={form.status === 'published' ? t('common.published') : t('common.draft')} />
                    </Td>
                    <Td className="hidden whitespace-nowrap text-xs text-[var(--color-fg-muted)] lg:table-cell">
                      {t('ncanvas.fields_count', { count: form.field_count })}
                      {form.step_count > 1 && ` · ${t('web.forms.steps_count', { count: form.step_count })}`}
                    </Td>
                    <Td>
                      <Link
                        to={`/web/forms/${form.id}/submissions`}
                        onClick={(event) => event.stopPropagation()}
                        className="inline-flex items-center gap-1.5 text-xs tabular-nums text-[var(--color-fg)] hover:text-[var(--color-accent-text)]"
                      >
                        {form.submission_count}
                        {form.unread_count > 0 && <Badge variant="accent">{t('ncanvas.new_count', { count: form.unread_count })}</Badge>}
                      </Link>
                    </Td>
                    <Td className="hidden whitespace-nowrap text-xs text-[var(--color-fg-muted)] xl:table-cell">
                      {form.usage_count > 0 ? t('web.forms.places_count', { count: form.usage_count }) : t('web.forms.not_used')}
                    </Td>
                    <Td className="hidden whitespace-nowrap text-xs text-[var(--color-fg-muted)] md:table-cell">
                      {format.relative(form.updated_at ?? form.created_at)}
                    </Td>
                    <Td align="right">
                      <RowActions>
                        <Button variant="ghost" size="xs" onClick={() => openStudio(form.id)}>
                          <Pencil />{t('web.forms.studio')}
                        </Button>
                        <DropdownMenu>
                          <DropdownMenuTrigger asChild>
                            <Button variant="ghost" size="icon-xs" aria-label={t('web.forms.actions_name', { name: form.name })}>
                              <MoreHorizontal />
                            </Button>
                          </DropdownMenuTrigger>
                          <DropdownMenuContent align="end" className="w-64">
                            <DropdownMenuItem onClick={() => openStudio(form.id)}>
                              <Pencil />{t('web.forms.open_form_studio')}
                            </DropdownMenuItem>
                            <DropdownMenuItem onClick={() => navigate(`/web/forms/${form.id}/submissions`)}>
                              <Inbox />{t('web.forms.view_submissions')}
                            </DropdownMenuItem>
                            <DropdownMenuSeparator />
                            <DropdownMenuItem onClick={() => setRenaming(form)}>
                              <Pencil />{t('common.rename')}
                            </DropdownMenuItem>
                            <DropdownMenuItem onClick={() => void duplicate(form)}>
                              <Copy />{t('common.duplicate')}
                            </DropdownMenuItem>
                            <DropdownMenuSeparator />
                            <DropdownMenuItem onClick={() => setDeleting(form)} destructive>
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

      <CreateFormDialog
        open={creating}
        websiteId={websiteId}
        blueprints={blueprints}
        onOpenChange={setCreating}
        onCreated={(form) => openStudio(form.id)}
      />
      <RenameFormDialog form={renaming} onOpenChange={() => setRenaming(null)} onRenamed={load} />
      <DeleteFormDialog form={deleting} onOpenChange={() => setDeleting(null)} onDeleted={load} />
    </WebsiteAreaFrame>
  );
}
