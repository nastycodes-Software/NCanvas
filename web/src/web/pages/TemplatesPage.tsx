/**
 * The page-template library.
 *
 * The same grid as the Component library: every tile shows the template as the
 * production renderer draws it, its name and category, when it changed and how
 * many pages were started from it — that count opens the list of them. The
 * search is focused with `/` and Enter opens the first hit; search, sort and
 * category stay in the address, so the Builder's back link returns here.
 */
import { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import { useLocation, useNavigate, useSearchParams } from 'react-router-dom';
import { PageContainer } from '@/components/layout/PageContainer';
import { PageHeader } from '@/components/PageHeader';
import { useCreateIntent } from '../lib/useCreateIntent';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Field } from '@/components/ui/field';
import { Textarea } from '@/components/ui/textarea';
import { toast } from '@/components/ui/sonner';
import { ConfirmDialog } from '@/components/ConfirmDialog';
import { Dialog, DialogBody, DialogContent, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { DropdownMenuItem, DropdownMenuSeparator } from '@/components/ui/dropdown-menu';
import { Copy, Download, Layers, ListFilter, Pencil, Plus, SquarePen, Star, Trash2 } from 'lucide-react';
import { webApi, webRenderUrls, type WebTemplate } from '../lib/webApi';
import { LibraryGridSkeleton, LibrarySection, LibraryTile, ToolbarMenu, useSearchShortcut } from '../components/library/LibraryGrid';
import { TemplateUsagesDialog } from '../components/library/ComponentUsagesDialog';

import {
  EmptyState, NoResults, ResourceError, ResultCount, SearchField, Toolbar,
} from '@/components/layout/ResourceLayout';
import { useTranslation } from '@/i18n/I18nProvider';
import { errorMessage } from '@/i18n/errors';

interface TemplateFormValues {
  name: string;
  identifier: string;
  description: string;
}

const EMPTY_FORM: TemplateFormValues = { name: '', identifier: '', description: '' };

/** Only a category the template actually stores — never one guessed from prose. */
function templateCategory(template: WebTemplate): string | null {
  const category = template.metadata?.category;
  return typeof category === 'string' && category.trim() !== '' ? category : null;
}

type SortKey = 'name' | 'updated' | 'usage';
const SORT_KEYS: SortKey[] = ['name', 'updated', 'usage'];

function changedAt(template: WebTemplate): number {
  return Date.parse(template.updated_at ?? template.created_at) || 0;
}

export default function TemplatesPage() {
  const { t } = useTranslation();
  const navigate = useNavigate();
  const [searchParams, setSearchParams] = useSearchParams();
  const location = useLocation();
  const searchInput = useRef<HTMLInputElement>(null);
  useSearchShortcut(searchInput);
  // Inside a website (Settings → Templates) the list is what that website uses.
  const [templates, setTemplates] = useState<WebTemplate[]>([]);
  const [loading, setLoading] = useState(true);
  const [loadError, setLoadError] = useState<string | null>(null);
  const [usagesOf, setUsagesOf] = useState<WebTemplate | null>(null);

  const search = searchParams.get('q') ?? '';
  const sort: SortKey = SORT_KEYS.includes(searchParams.get('sort') as SortKey) ? searchParams.get('sort') as SortKey : 'name';
  const category = searchParams.get('cat') ?? 'all';
  const setParam = (key: string, value: string, fallback: string) => setSearchParams((current) => {
    const next = new URLSearchParams(current);
    if (value === fallback) next.delete(key); else next.set(key, value);
    return next;
  }, { replace: true });
  const setSearch = (value: string) => setParam('q', value, '');
  const setCategory = (value: string) => setParam('cat', value, 'all');

  const [formOpen, setFormOpen] = useState(false);
  const [formValues, setFormValues] = useState<TemplateFormValues>(EMPTY_FORM);
  const [editingTemplate, setEditingTemplate] = useState<WebTemplate | null>(null);
  const [saving, setSaving] = useState(false);

  const [deleteConfirm, setDeleteConfirm] = useState<WebTemplate | null>(null);
  const [deleting, setDeleting] = useState(false);
  const [duplicating, setDuplicating] = useState<Set<string>>(new Set());

  const loadTemplates = useCallback(async () => {
    setLoading(true);
    setLoadError(null);
    try {
      const result = await webApi.listTemplates();
      setTemplates(result.templates ?? []);
    } catch (error) {
      setLoadError(errorMessage(error, t, { fallback: 'web.templates.templates_not_loaded' }));
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => { void loadTemplates(); }, [loadTemplates]);


  const categories = useMemo(() => {
    const found = new Set<string>();
    for (const template of templates) {
      const value = templateCategory(template);
      if (value) found.add(value);
    }
    return [...found].sort();
  }, [templates]);

  const filtered = useMemo(() => {
    const query = search.trim().toLowerCase();
    return templates
      .filter((template) => {
        if (category !== 'all' && templateCategory(template) !== category) return false;
        if (!query) return true;
        return [template.name, template.identifier, template.description, templateCategory(template)]
          .some((value) => value?.toLowerCase().includes(query));
      })
      .sort((a, b) => {
        if (sort === 'updated') return changedAt(b) - changedAt(a) || a.name.localeCompare(b.name);
        if (sort === 'usage') return (b.usage_count ?? 0) - (a.usage_count ?? 0) || a.name.localeCompare(b.name);
        // By name, the default template leads: it is what a new page starts from.
        return Number(b.is_default) - Number(a.is_default) || a.name.localeCompare(b.name);
      });
  }, [templates, search, category, sort]);

  const openCreate = useCallback(() => {
    setEditingTemplate(null);
    setFormValues(EMPTY_FORM);
    setFormOpen(true);
  }, []);
  useCreateIntent(openCreate);

  const openEdit = (template: WebTemplate) => {
    setEditingTemplate(template);
    setFormValues({
      name: template.name,
      identifier: template.identifier,
      description: template.description ?? '',
    });
    setFormOpen(true);
  };

  const saveTemplate = async () => {
    const identifier = formValues.identifier.trim()
      || formValues.name.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
    if (!formValues.name.trim() || !identifier) return;

    setSaving(true);
    try {
      const payload = {
        name: formValues.name.trim(),
        identifier,
        description: formValues.description.trim() || null,
      };
      if (editingTemplate) {
        const result = await webApi.updateTemplate(editingTemplate.id, payload);
        setTemplates((current) => current.map((item) => (item.id === result.template.id ? result.template : item)));
        toast.success(t('web.templates.template_updated'));
        setFormOpen(false);
      } else {
        const result = await webApi.createTemplate(payload);
        setFormOpen(false);
        navigate(`/web/templates/${result.template.id}/builder`, { state: { listUrl: `${location.pathname}${location.search}` } });
      }
    } catch (error) {
      toast.error(errorMessage(error, t, { fallback: 'web.templates.template_not_saved' }));
    } finally {
      setSaving(false);
    }
  };

  const deleteTemplate = async (template: WebTemplate) => {
    setDeleting(true);
    try {
      await webApi.deleteTemplate(template.id);
      setTemplates((current) => current.filter((item) => item.id !== template.id));
      toast.success(`${template.name} deleted`);
    } catch (error) {
      toast.error(errorMessage(error, t, { fallback: 'web.templates.template_not_deleted' }));
    } finally {
      setDeleting(false);
      setDeleteConfirm(null);
    }
  };

  const duplicateTemplate = async (template: WebTemplate) => {
    setDuplicating((current) => new Set(current).add(template.id));
    try {
      const result = await webApi.duplicateTemplate(template.id);
      setTemplates((current) => [result.template, ...current]);
      toast.success(`${result.template.name} created`);
    } catch (error) {
      toast.error(errorMessage(error, t, { fallback: 'web.templates.template_not_duplicated' }));
    } finally {
      setDuplicating((current) => {
        const next = new Set(current);
        next.delete(template.id);
        return next;
      });
    }
  };

  const exportTemplate = async (template: WebTemplate) => {
    try {
      const result = await webApi.exportTemplate(template.id);
      const url = URL.createObjectURL(new Blob([JSON.stringify(result, null, 2)], { type: 'application/json' }));
      const link = document.createElement('a');
      link.href = url;
      link.download = `${template.identifier}.json`;
      link.click();
      URL.revokeObjectURL(url);
    } catch (error) {
      toast.error(errorMessage(error, t, { fallback: 'web.templates.template_not_exported' }));
    }
  };

  const createButton = <Button onClick={openCreate}><Plus />{t('web.templates.create_template')}</Button>;

  return (
    <>
      <PageContainer>
      <PageHeader
        title={t('web.templates.title')}
                actions={createButton}
      />

        {loading ? (
          <LibraryGridSkeleton />
        ) : loadError ? (
          <ResourceError icon={Layers} title={t('web.templates.templates_not_loaded_title')} message={loadError} onRetry={() => void loadTemplates()} />
        ) : templates.length === 0 ? (
          <EmptyState
            icon={Layers}
            title={t('web.templates.no_templates')}
            description={t('web.templates.template_page_laid_once')}
            action={createButton}
          />
        ) : (
          <div className="space-y-4">
            <Toolbar right={<ResultCount>{t('common.count_of', { count: filtered.length, total: templates.length })}</ResultCount>}>
              {/* Enter opens the first hit. */}
              <form
                role="search"
                className="contents"
                onSubmit={(event) => { event.preventDefault(); if (filtered[0]) navigate(`/web/templates/${filtered[0].id}/builder`, { state: { listUrl: `${location.pathname}${location.search}` } }); }}
              >
                <SearchField
                  ref={searchInput}
                  label={t('web.templates.search_templates')}
                  placeholder={t('web.templates.search_placeholder')}
                  value={search}
                  onChange={setSearch}
                  className="sm:max-w-sm"
                />
              </form>
              <div className="flex items-center gap-1">
                {categories.length > 0 && (
                  <ToolbarMenu
                    label={t('web.templates.filter_category')}
                    value={category}
                    onChange={setCategory}
                    icon={<ListFilter />}
                    options={[
                      { value: 'all', label: t('web.templates.all_categories') },
                      ...categories.map((item) => ({ value: item, label: item })),
                    ]}
                  />
                )}
                <ToolbarMenu
                  label={t('web.components.filters.sort_label')}
                  value={sort}
                  onChange={(value) => setParam('sort', value, 'name')}
                  options={SORT_KEYS.map((key) => ({ value: key, label: t(`web.templates.sort.${key}`) }))}
                />
              </div>
            </Toolbar>

            {filtered.length === 0 ? (
              <NoResults message={t('web.templates.no_templates_match_search')} onClear={() => setSearchParams(new URLSearchParams(), { replace: true })} />
            ) : (
              <LibrarySection count={filtered.length}>
                {filtered.map((template, index) => (
                  <li key={template.id}>
                    <TemplateTile
                      template={template}
                      first={!!search.trim() && index === 0}
                      busy={duplicating.has(template.id)}
                      onEdit={() => openEdit(template)}
                      onDuplicate={() => void duplicateTemplate(template)}
                      onExport={() => void exportTemplate(template)}
                      onDelete={() => setDeleteConfirm(template)}
                      onShowUsages={() => setUsagesOf(template)}
                    />
                  </li>
                ))}
              </LibrarySection>
            )}
          </div>
        )}
      </PageContainer>

      <Dialog open={formOpen} onOpenChange={setFormOpen}>
        <DialogContent size="md">
          <DialogHeader>
            <DialogTitle>{editingTemplate ? t('web.templates.template_details') : t('web.templates.create_template')}</DialogTitle>
          </DialogHeader>
          <DialogBody>
            <form id="web-template-form" className="space-y-4" onSubmit={(event) => { event.preventDefault(); void saveTemplate(); }}>
              <Field label={t('common.name')} htmlFor="tpl-name" required>
                <Input
                  id="tpl-name"
                  autoFocus
                  value={formValues.name}
                  onChange={(event) => {
                    const name = event.target.value;
                    setFormValues((values) => editingTemplate
                      ? { ...values, name }
                      : { ...values, name, identifier: name.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '') });
                  }}
                  placeholder={t('web.templates.landing_page')}
                />
              </Field>
              <Field label={t('web.templates.identifier')} htmlFor="tpl-identifier" hint={t('web.templates.generated_name_if_left')}>
                <Input
                  id="tpl-identifier"
                  className="font-mono text-xs"
                  value={formValues.identifier}
                  onChange={(event) => setFormValues((values) => ({ ...values, identifier: event.target.value }))}
                  placeholder="landing-page"
                />
              </Field>
              <Field label={t('common.description')} htmlFor="tpl-desc">
                <Textarea
                  id="tpl-desc"
                  rows={2}
                  value={formValues.description}
                  onChange={(event) => setFormValues((values) => ({ ...values, description: event.target.value }))}
                  placeholder={t('web.templates.reach_template')}
                />
              </Field>
            </form>
          </DialogBody>
          <DialogFooter>
            <Button variant="outline" onClick={() => setFormOpen(false)}>{t('common.cancel')}</Button>
            <Button type="submit" form="web-template-form" loading={saving} disabled={!formValues.name.trim()}>
              {saving ? t('common.saving') : editingTemplate ? t('common.save') : t('web.templates.create_open_builder')}
            </Button>
          </DialogFooter>
        </DialogContent>
      </Dialog>

      <ConfirmDialog
        open={!!deleteConfirm}
        onOpenChange={() => setDeleteConfirm(null)}
        title={deleteConfirm ? t('web.templates.delete_name', { name: deleteConfirm.name }) : t('web.templates.delete_template')}
        description={deleteConfirm && (deleteConfirm.usage_count ?? 0) > 0
          ? t('web.templates.started_pages_keep_content', { count: deleteConfirm.usage_count })
          : t('web.templates.template_no_longer_chosen')}
        onConfirm={() => deleteConfirm && void deleteTemplate(deleteConfirm)}
        loading={deleting}
      />
      <TemplateUsagesDialog template={usagesOf} onClose={() => setUsagesOf(null)} />
    </>
  );
}

/**
 * One Page Template in the library grid — the same tile as a Component's. The
 * usage count is what was started from it: copies, so deleting the template
 * never takes them with it.
 */
function TemplateTile({ template, first, busy, onEdit, onDuplicate, onExport, onDelete, onShowUsages }: {
  template: WebTemplate;
  first: boolean;
  busy: boolean;
  onEdit: () => void;
  onDuplicate: () => void;
  onExport: () => void;
  onDelete: () => void;
  onShowUsages: () => void;
}) {
  const { t } = useTranslation();
  const navigate = useNavigate();
  const location = useLocation();
  const builderPath = `/web/templates/${template.id}/builder`;
  const count = template.usage_count ?? 0;

  return (
    <LibraryTile
      to={builderPath}
      linkState={{ listUrl: `${location.pathname}${location.search}` }}
      previewUrl={webRenderUrls.template(template.id)}
      name={template.name}
      title={template.description ?? template.name}
      marker={template.is_default ? <Star className="h-3 w-3 shrink-0 fill-[var(--color-accent)] text-[var(--color-accent-text)]" aria-label={t('web.templates.default_template')} /> : null}
      subtitle={templateCategory(template) ?? template.identifier}
      changedAt={template.updated_at ?? template.created_at}
      usage={{
        count,
        label: t('web.templates.started_pages', { count }),
        emptyLabel: t('web.templates.not_used'),
        ariaLabel: t('web.templates.usages_dialog.open', { name: template.name }),
        onShow: onShowUsages,
      }}
      highlighted={first}
      busy={busy}
      menuLabel={t('web.templates.more_actions_name', { name: template.name })}
      menu={(
        <>
          <DropdownMenuItem onClick={() => navigate(builderPath, { state: { listUrl: `${location.pathname}${location.search}` } })}>
            <SquarePen />{t('web.templates.open_builder')}
          </DropdownMenuItem>
          <DropdownMenuItem onClick={onEdit}>
            <Pencil />{t('web.templates.edit_details')}
          </DropdownMenuItem>
          <DropdownMenuItem onClick={onDuplicate}>
            <Copy />{t('common.duplicate')}
          </DropdownMenuItem>
          <DropdownMenuItem onClick={onExport}>
            <Download />{t('web.templates.export')}
          </DropdownMenuItem>
          <DropdownMenuSeparator />
          <DropdownMenuItem destructive disabled={template.is_default} onClick={onDelete}>
            <Trash2 />{t('common.delete')}
          </DropdownMenuItem>
        </>
      )}
    />
  );
}
