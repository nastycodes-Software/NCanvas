/**
 * A website's pages.
 *
 * Pages are a tree, so the table is a tree: children are indented under their
 * parent and always sort beneath it, whatever column you order by. Ordering a
 * flat list by title would scatter a section across the screen, which is why
 * sorting here reorders siblings rather than rows.
 */
import { useCallback, useEffect, useMemo, useState } from 'react';
import { Link, useNavigate, useParams } from 'react-router-dom';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Field, FieldRow } from '@/components/ui/field';
import { Textarea } from '@/components/ui/textarea';
import { toast } from '@/components/ui/sonner';
import { ConfirmDialog } from '@/components/ConfirmDialog';
import { Dialog, DialogBody, DialogContent, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { StatusBadge } from '@/components/StatusBadge';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import {
  DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuSeparator, DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
  ArrowUpDown, ChevronDown, ChevronRight, Copy, CornerDownRight, Eye, EyeOff, FileText, History,
  Home, Layout, MoreHorizontal, Pencil, Plus, Send, SquarePen, Trash2,
} from 'lucide-react';
import { webApi, type WebPage, type WebTemplate } from '../lib/webApi';

import { PageContainer } from '@/components/layout/PageContainer';
import { PageHeader } from '@/components/PageHeader';
import {
  EmptyState, FilterTabs, ListSkeleton, Mono, NoResults, ResourceError, ResultCount, RowActions, SearchField, TableHeadRow, TableRow, TableShell, Td, Th, Toolbar,
} from '@/components/layout/ResourceLayout';
import { useTranslation, useFormat } from '@/i18n/I18nProvider';
import { errorMessage } from '@/i18n/errors';
import { host } from '@/lib/host';
import { slugify } from '../lib/utils';

type StatusFilter = 'all' | 'draft' | 'published';

/** A page in tree order, with what the row needs to draw the hierarchy. */
interface TreeRow {
  page: WebPage;
  depth: number;
  hasChildren: boolean;
}

interface PageFormValues {
  title: string;
  slug: string;
  description: string;
  parent_id: string;
  template_id: string;
  wp_template: string;
  seo_title: string;
  seo_description: string;
}

const EMPTY_FORM: PageFormValues = {
  title: '', slug: '', description: '', parent_id: '', template_id: '', wp_template: '', seo_title: '', seo_description: '',
};

/** The posts, archive or special page this page is the design of, or null for a page of its own. */
function templateTarget(page: WebPage): string | null {
  return typeof page.routing_meta?.wp_template === 'string' ? page.routing_meta.wp_template : null;
}

export default function PagesPage() {
  const { t } = useTranslation();
  const format = useFormat();
  const navigate = useNavigate();
  const { id: websiteId } = useParams<{ id: string }>();

  const [pages, setPages] = useState<WebPage[]>([]);
  const [templates, setTemplates] = useState<WebTemplate[]>([]);
  const [loading, setLoading] = useState(true);
  const [loadError, setLoadError] = useState<string | null>(null);

  const [search, setSearch] = useState('');
  const [statusFilter, setStatusFilter] = useState<StatusFilter>('all');
  const [collapsed, setCollapsed] = useState<Set<string>>(new Set());

  const [formOpen, setFormOpen] = useState(false);
  const [formValues, setFormValues] = useState<PageFormValues>(EMPTY_FORM);
  const [editingPage, setEditingPage] = useState<WebPage | null>(null);
  const [saving, setSaving] = useState(false);

  const [deleteConfirm, setDeleteConfirm] = useState<WebPage | null>(null);
  const [deleting, setDeleting] = useState(false);
  const [publishConfirm, setPublishConfirm] = useState<WebPage | null>(null);
  const [unpublishConfirm, setUnpublishConfirm] = useState<WebPage | null>(null);
  const [publishing, setPublishing] = useState(false);
  const [duplicatingId, setDuplicatingId] = useState<string | null>(null);

  const [movingPage, setMovingPage] = useState<WebPage | null>(null);
  const [movePosition, setMovePosition] = useState('');
  const [moving, setMoving] = useState(false);

  const loadData = useCallback(async () => {
    if (!websiteId) return;
    setLoading(true);
    setLoadError(null);
    try {
      const [pagesResult, templatesResult] = await Promise.all([
        webApi.listPages(websiteId),
        webApi.listTemplates(),
      ]);
      setPages(pagesResult.pages ?? []);
      setTemplates(templatesResult.templates ?? []);
    } catch (error) {
      setLoadError(errorMessage(error, t, { fallback: 'web.pages.pages_not_loaded' }));
    } finally {
      setLoading(false);
    }
  }, [websiteId]);

  useEffect(() => { void loadData(); }, [loadData]);

  const counts = useMemo(() => ({
    all: pages.length,
    draft: pages.filter((page) => page.status === 'draft').length,
    published: pages.filter((page) => page.status === 'published').length,
  }), [pages]);

  /**
   * A page survives filtering if it matches, or if one of its descendants
   * does — otherwise a search would orphan the match under a hidden parent.
   */
  const matchedIds = useMemo(() => {
    const query = search.trim().toLowerCase();
    if (!query && statusFilter === 'all') return null;

    const matches = (page: WebPage) => {
      if (statusFilter !== 'all' && page.status !== statusFilter) return false;
      if (!query) return true;
      return [page.title, page.slug, page.path, page.description]
        .some((value) => value?.toLowerCase().includes(query));
    };

    const byId = new Map(pages.map((page) => [page.id, page]));
    const keep = new Set<string>();
    for (const page of pages) {
      if (!matches(page)) continue;
      let current: WebPage | undefined = page;
      while (current && !keep.has(current.id)) {
        keep.add(current.id);
        current = current.parent_id ? byId.get(current.parent_id) : undefined;
      }
    }
    return keep;
  }, [pages, search, statusFilter]);

  /** Depth-first, siblings by position then title — the order the site has. */
  const tree = useMemo(() => {
    const visible = matchedIds ? pages.filter((page) => matchedIds.has(page.id)) : pages;
    const childrenOf = new Map<string, WebPage[]>();
    for (const page of visible) {
      const key = page.parent_id ?? '';
      childrenOf.set(key, [...(childrenOf.get(key) ?? []), page]);
    }
    for (const siblings of childrenOf.values()) {
      siblings.sort((a, b) => (a.position - b.position) || a.title.localeCompare(b.title));
    }

    const rows: TreeRow[] = [];
    const walk = (parentKey: string, depth: number) => {
      for (const page of childrenOf.get(parentKey) ?? []) {
        const children = childrenOf.get(page.id) ?? [];
        rows.push({ page, depth, hasChildren: children.length > 0 });
        if (children.length > 0 && !collapsed.has(page.id)) walk(page.id, depth + 1);
      }
    };
    walk('', 0);
    return rows;
  }, [pages, matchedIds, collapsed]);

  const toggleCollapsed = (pageId: string) => {
    setCollapsed((current) => {
      const next = new Set(current);
      if (next.has(pageId)) next.delete(pageId); else next.add(pageId);
      return next;
    });
  };

  /** A page cannot be its own ancestor, so its subtree is off the parent list. */
  const unavailableParentIds = useMemo(() => {
    const unavailable = new Set<string>();
    if (!editingPage) return unavailable;
    unavailable.add(editingPage.id);
    const childrenByParent = new Map<string, string[]>();
    for (const page of pages) {
      if (!page.parent_id) continue;
      childrenByParent.set(page.parent_id, [...(childrenByParent.get(page.parent_id) ?? []), page.id]);
    }
    const pending = [editingPage.id];
    while (pending.length > 0) {
      const parentId = pending.pop()!;
      for (const childId of childrenByParent.get(parentId) ?? []) {
        if (unavailable.has(childId)) continue;
        unavailable.add(childId);
        pending.push(childId);
      }
    }
    return unavailable;
  }, [editingPage, pages]);

  const openCreate = (parentId = '') => {
    setEditingPage(null);
    setFormValues({ ...EMPTY_FORM, parent_id: parentId });
    setFormOpen(true);
  };

  const openEdit = (page: WebPage) => {
    setEditingPage(page);
    setFormValues({
      title: page.title,
      slug: page.slug,
      description: page.description ?? '',
      parent_id: page.parent_id ?? '',
      template_id: page.template_id ?? '',
      wp_template: templateTarget(page) ?? '',
      seo_title: page.seo_title ?? '',
      seo_description: page.seo_description ?? '',
    });
    setFormOpen(true);
  };

  const savePage = async () => {
    if (!websiteId || !formValues.title.trim() || !formValues.slug.trim()) return;
    setSaving(true);
    try {
      const { wp_template: _target, ...routing } = editingPage?.routing_meta ?? {};
      const payload: Partial<WebPage> = {
        routing_meta: formValues.wp_template ? { ...routing, wp_template: formValues.wp_template } : routing,
        title: formValues.title,
        slug: formValues.slug,
        description: formValues.description || null,
        parent_id: formValues.parent_id || null,
        template_id: formValues.template_id || null,
        seo_title: formValues.seo_title || null,
        seo_description: formValues.seo_description || null,
      };
      if (editingPage) {
        const result = await webApi.updatePage(websiteId, editingPage.id, payload);
        setPages((current) => current.map((page) => (page.id === result.page.id ? result.page : page)));
        toast.success(t('web.pages.page_updated'));
        setFormOpen(false);
      } else {
        const result = await webApi.createPage(websiteId, payload);
        setPages((current) => [...current, result.page]);
        setFormOpen(false);
        navigate(`/web/${websiteId}/builder/${result.page.id}`);
      }
    } catch (error) {
      toast.error(errorMessage(error, t, { fallback: 'web.pages.page_not_saved' }));
    } finally {
      setSaving(false);
    }
  };

  const deletePage = async (page: WebPage) => {
    if (!websiteId) return;
    setDeleting(true);
    try {
      await webApi.deletePage(websiteId, page.id);
      setPages((current) => current.filter((item) => item.id !== page.id));
      toast.success(`${page.title} deleted`);
    } catch (error) {
      toast.error(errorMessage(error, t, { fallback: 'web.pages.page_not_deleted' }));
    } finally {
      setDeleting(false);
      setDeleteConfirm(null);
    }
  };

  const publishPage = async (page: WebPage) => {
    if (!websiteId) return;
    setPublishing(true);
    try {
      await webApi.publishPage(websiteId, page.id);
      setPages((current) => current.map((item) => (
        item.id === page.id ? { ...item, status: 'published', published_at: new Date().toISOString() } : item
      )));
      toast.success(`${page.title} is live`);
    } catch (error) {
      toast.error(errorMessage(error, t, { fallback: 'web.pages.page_not_published' }));
    } finally {
      setPublishing(false);
      setPublishConfirm(null);
    }
  };

  const unpublishPage = async (page: WebPage) => {
    if (!websiteId) return;
    setPublishing(true);
    try {
      await webApi.unpublishPage(websiteId, page.id);
      setPages((current) => current.map((item) => (
        item.id === page.id ? { ...item, status: 'draft', published_at: null } : item
      )));
      toast.success(t('web.pages.page_unpublished_draft_unchanged'));
    } catch (error) {
      toast.error(errorMessage(error, t, { fallback: 'web.pages.page_not_unpublished' }));
    } finally {
      setPublishing(false);
      setUnpublishConfirm(null);
    }
  };

  const duplicatePage = async (page: WebPage) => {
    if (!websiteId) return;
    setDuplicatingId(page.id);
    try {
      const result = await webApi.duplicatePage(websiteId, page.id);
      setPages((current) => [...current, result.page]);
      toast.success(t('web.pages.created_title_draft', { title: result.page.title }));
    } catch (error) {
      toast.error(errorMessage(error, t, { fallback: 'web.pages.page_not_duplicated' }));
    } finally {
      setDuplicatingId(null);
    }
  };

  const movePage = async () => {
    if (!websiteId || !movingPage) return;
    setMoving(true);
    try {
      const result = await webApi.movePage(websiteId, movingPage.id, { position: parseInt(movePosition, 10) || 0 });
      setPages((current) => current.map((page) => (page.id === result.page.id ? result.page : page)));
      toast.success(t('web.pages.page_moved'));
      setMovingPage(null);
    } catch (error) {
      toast.error(errorMessage(error, t, { fallback: 'web.pages.page_not_moved' }));
    } finally {
      setMoving(false);
    }
  };

  const createButton = (
    <Button onClick={() => openCreate()}>
      <Plus />{t('web.pages.create_page')}
    </Button>
  );

  return (
    <>
      <PageContainer>
        <PageHeader
          title={t('common.pages')}
          actions={createButton}
        />

        {loading ? (
          <ListSkeleton bare />
        ) : loadError ? (
          <ResourceError icon={FileText} title={t('web.pages.pages_not_loaded_title')} message={loadError} onRetry={() => void loadData()} />
        ) : pages.length === 0 ? (
          <EmptyState
            icon={FileText}
            title={t('web.pages.no_pages')}
            description={t('web.pages.pages_hold_content_published')}
            action={createButton}
          />
        ) : (
          <>
            <Toolbar right={<ResultCount>{t('common.count_of', { count: tree.length, total: pages.length })}</ResultCount>}>
              <SearchField
                label={t('web.pages.search_pages')}
                placeholder={t('web.pages.search_title_path')}
                value={search}
                onChange={setSearch}
              />
              <FilterTabs<StatusFilter>
                label={t('web.pages.filter_status')}
                value={statusFilter}
                onChange={setStatusFilter}
                options={[
                  { value: 'all', label: t('web.pages.all'), count: counts.all },
                  { value: 'published', label: t('common.published'), count: counts.published },
                  { value: 'draft', label: t('common.drafts'), count: counts.draft },
                ]}
              />
            </Toolbar>

            {tree.length === 0 ? (
              <NoResults
                message={t('web.pages.no_pages_match_search')}
                onClear={() => { setSearch(''); setStatusFilter('all'); }}
              />
            ) : (
              <TableShell>
                <TableHeadRow>
                  <Th>{t('common.page')}</Th>
                  <Th>{t('common.path')}</Th>
                  <Th>{t('common.status')}</Th>
                  <Th className="hidden xl:table-cell">{t('common.template')}</Th>
                  <Th className="hidden md:table-cell">{t('common.updated_at')}</Th>
                  <Th align="right"><span className="sr-only">{t('common.actions')}</span></Th>
                </TableHeadRow>
                <tbody>
                  {tree.map(({ page, depth, hasChildren }) => {
                    const template = templates.find((item) => item.id === page.template_id);
                    const target = templateTarget(page);
                    const isHome = !target && page.path === '/';
                    return (
                      <TableRow key={page.id} onClick={() => navigate(`/web/${websiteId}/builder/${page.id}`)}>
                        <Td>
                          {/* The indent is the hierarchy: one step per level,
                              with a disclosure only where there is a subtree. */}
                          <div className="flex items-center gap-1.5" style={{ paddingLeft: `${depth * 18}px` }}>
                            {hasChildren ? (
                              <button
                                type="button"
                                aria-label={collapsed.has(page.id) ? t('web.pages.expand_title', { title: page.title }) : t('web.pages.collapse_title', { title: page.title })}
                                aria-expanded={!collapsed.has(page.id)}
                                className="rounded-sm p-0.5 text-[var(--color-fg-muted)] transition-colors hover:bg-[var(--color-bg-muted)] hover:text-[var(--color-fg)] focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-[var(--color-accent)]"
                                onClick={(event) => { event.stopPropagation(); toggleCollapsed(page.id); }}
                              >
                                {collapsed.has(page.id)
                                  ? <ChevronRight className="h-3.5 w-3.5" />
                                  : <ChevronDown className="h-3.5 w-3.5" />}
                              </button>
                            ) : (
                              <span className="w-[1.375rem]" aria-hidden />
                            )}
                            {isHome
                              ? <Home className="h-3.5 w-3.5 shrink-0 text-[var(--color-accent-text)]" />
                              : <FileText className="h-3.5 w-3.5 shrink-0 text-[var(--color-fg-muted)]" />}
                            <span className="truncate font-medium text-[var(--color-fg)]">{page.title}</span>
                            {isHome && <Badge className="shrink-0">{t('web.pages.homepage')}</Badge>}
                          </div>
                        </Td>
                        <Td>{target ? <Badge>{host.templates[target] ?? target}</Badge> : <Mono>{page.path ?? `/${page.slug}`}</Mono>}</Td>
                        <Td>
                          <StatusBadge status={page.status} label={page.status === 'published' ? t('common.published') : t('common.draft')} />
                        </Td>
                        <Td className="hidden text-xs text-[var(--color-fg-muted)] xl:table-cell">
                          {template?.name ?? '—'}
                        </Td>
                        <Td className="hidden whitespace-nowrap text-xs text-[var(--color-fg-muted)] md:table-cell">
                          {format.relative(page.updated_at ?? page.created_at)}
                        </Td>
                        <Td align="right">
                          <RowActions>
                            <Button variant="ghost" size="xs" onClick={() => navigate(`/web/${websiteId}/builder/${page.id}`)}>
                              <Layout />{t('web.pages.builder')}
                            </Button>
                            <DropdownMenu>
                              <DropdownMenuTrigger asChild>
                                <Button variant="ghost" size="icon-xs" aria-label={t('web.pages.more_actions_title', { title: page.title })}>
                                  <MoreHorizontal />
                                </Button>
                              </DropdownMenuTrigger>
                              <DropdownMenuContent align="end">
                                <DropdownMenuItem asChild>
                                  <Link to={`/web/${websiteId}/preview/${page.id}`}>
                                    <Eye />{t('common.preview')}
                                  </Link>
                                </DropdownMenuItem>
                                {page.status === 'draft' ? (
                                  <DropdownMenuItem onClick={() => setPublishConfirm(page)}>
                                    <Send />{t('common.publish')}
                                  </DropdownMenuItem>
                                ) : (
                                  <DropdownMenuItem onClick={() => setUnpublishConfirm(page)}>
                                    <EyeOff />{t('web.pages.unpublish')}
                                  </DropdownMenuItem>
                                )}
                                <DropdownMenuItem asChild>
                                  <Link to={`/web/${websiteId}/versions?page=${page.id}`}>
                                    <History />{t('web.pages.revisions')}
                                  </Link>
                                </DropdownMenuItem>
                                <DropdownMenuSeparator />
                                {page.post_id && (
                                  <DropdownMenuItem asChild>
                                    <a href={`${host.admin}post.php?post=${page.post_id}&action=edit`} target="_top"><SquarePen />{t('ncanvas.edit_in_wordpress')}</a>
                                  </DropdownMenuItem>
                                )}
                                <DropdownMenuItem onClick={() => openEdit(page)}>
                                  <Pencil />{t('web.pages.page_settings')}
                                </DropdownMenuItem>
                                <DropdownMenuItem onClick={() => openCreate(page.id)}>
                                  <CornerDownRight />{t('web.pages.add_child_page')}
                                </DropdownMenuItem>
                                <DropdownMenuItem
                                  disabled={duplicatingId !== null}
                                  onClick={() => void duplicatePage(page)}
                                >
                                  <Copy />
                                  {duplicatingId === page.id ? t('web.pages.duplicating') : t('common.duplicate')}
                                </DropdownMenuItem>
                                <DropdownMenuItem onClick={() => { setMovingPage(page); setMovePosition(String(page.position)); }}>
                                  <ArrowUpDown />{t('web.pages.reorder')}
                                </DropdownMenuItem>
                                <DropdownMenuSeparator />
                                <DropdownMenuItem destructive onClick={() => setDeleteConfirm(page)}>
                                  <Trash2 />{t('common.delete')}
                                </DropdownMenuItem>
                              </DropdownMenuContent>
                            </DropdownMenu>
                          </RowActions>
                        </Td>
                      </TableRow>
                    );
                  })}
                </tbody>
              </TableShell>
            )}
          </>
        )}
      </PageContainer>

      {/* Page settings */}
      <Dialog open={formOpen} onOpenChange={setFormOpen}>
        <DialogContent size="md">
          <DialogHeader>
            <DialogTitle>{editingPage ? t('web.pages.page_settings') : t('web.pages.create_page')}</DialogTitle>
          </DialogHeader>
          <DialogBody>
            <form
              id="web-page-form"
              className="space-y-4"
              onSubmit={(event) => { event.preventDefault(); void savePage(); }}
            >
              <FieldRow>
                <Field label={t('common.title')} htmlFor="page-title" required>
                  <Input
                    id="page-title"
                    autoFocus
                    value={formValues.title}
                    onChange={(event) => {
                      const title = event.target.value;
                      setFormValues((values) => editingPage
                        ? { ...values, title }
                        : { ...values, title, slug: slugify(title) });
                    }}
                    placeholder={t('web.pages.about_us')}
                  />
                </Field>
                <Field label={t('web.pages.slug')} htmlFor="page-slug" required>
                  <Input
                    id="page-slug"
                    className="font-mono text-xs"
                    value={formValues.slug}
                    onChange={(event) => setFormValues((values) => ({ ...values, slug: event.target.value }))}
                  />
                </Field>
              </FieldRow>

              <FieldRow>
                <Field label={t('web.pages.parent_page')} htmlFor="page-parent">
                  <Select
                    value={formValues.parent_id || '__none__'}
                    onValueChange={(value) => setFormValues((values) => ({ ...values, parent_id: value === '__none__' ? '' : value }))}
                  >
                    <SelectTrigger id="page-parent"><SelectValue placeholder={t('web.pages.top_level')} /></SelectTrigger>
                    <SelectContent>
                      <SelectItem value="__none__">{t('web.pages.top_level')}</SelectItem>
                      {pages.filter((page) => !unavailableParentIds.has(page.id)).map((page) => (
                        <SelectItem key={page.id} value={page.id}>{page.title}</SelectItem>
                      ))}
                    </SelectContent>
                  </Select>
                </Field>
                <Field label={t('common.template')} htmlFor="page-template" hint={editingPage ? t('web.pages.template_chosen_page_created') : undefined}>
                  <Select
                    value={formValues.template_id || '__none__'}
                    onValueChange={(value) => setFormValues((values) => ({ ...values, template_id: value === '__none__' ? '' : value }))}
                    disabled={!!editingPage}
                  >
                    <SelectTrigger id="page-template"><SelectValue placeholder={t('web.pages.blank')} /></SelectTrigger>
                    <SelectContent>
                      <SelectItem value="__none__">{t('web.pages.blank')}</SelectItem>
                      {templates.map((template) => (
                        <SelectItem key={template.id} value={template.id}>{template.name}</SelectItem>
                      ))}
                    </SelectContent>
                  </Select>
                </Field>
              </FieldRow>

              <Field label={t('ncanvas.design_for')} htmlFor="page-target" hint={t('ncanvas.design_for_hint')}>
                <Select
                  value={formValues.wp_template || '__none__'}
                  onValueChange={(value) => setFormValues((values) => ({ ...values, wp_template: value === '__none__' ? '' : value }))}
                >
                  <SelectTrigger id="page-target"><SelectValue /></SelectTrigger>
                  <SelectContent>
                    <SelectItem value="__none__">{t('ncanvas.design_for_page')}</SelectItem>
                    {Object.entries(host.templates).map(([target, label]) => (
                      <SelectItem key={target} value={target}>{label}</SelectItem>
                    ))}
                  </SelectContent>
                </Select>
              </Field>

              <Field label={t('common.description')} htmlFor="page-desc">
                <Textarea
                  id="page-desc"
                  rows={2}
                  value={formValues.description}
                  onChange={(event) => setFormValues((values) => ({ ...values, description: event.target.value }))}
                />
              </Field>

              {editingPage && (
                <div className="space-y-4 border-t border-[var(--color-border-subtle)] pt-4">
                  <h3 className="mono-label text-[var(--color-fg-subtle)]">{t('web.pages.search_engines')}</h3>
                  <Field label={t('web.pages.seo_title')} htmlFor="page-seo-title">
                    <Input
                      id="page-seo-title"
                      value={formValues.seo_title}
                      onChange={(event) => setFormValues((values) => ({ ...values, seo_title: event.target.value }))}
                      placeholder={formValues.title}
                    />
                  </Field>
                  <Field label={t('web.pages.seo_description')} htmlFor="page-seo-desc">
                    <Textarea
                      id="page-seo-desc"
                      rows={2}
                      value={formValues.seo_description}
                      onChange={(event) => setFormValues((values) => ({ ...values, seo_description: event.target.value }))}
                    />
                  </Field>
                </div>
              )}
            </form>
          </DialogBody>
          <DialogFooter>
            <Button variant="outline" onClick={() => setFormOpen(false)}>{t('common.cancel')}</Button>
            <Button
              type="submit"
              form="web-page-form"
              loading={saving}
              disabled={!formValues.title.trim() || !formValues.slug.trim()}
            >
              {saving ? t('common.saving') : editingPage ? t('common.save') : t('web.pages.create_open_builder')}
            </Button>
          </DialogFooter>
        </DialogContent>
      </Dialog>

      <ConfirmDialog
        open={!!publishConfirm}
        onOpenChange={() => setPublishConfirm(null)}
        title={publishConfirm ? t('web.pages.publish_title', { title: publishConfirm.title }) : t('web.pages.publish_page')}
        description={t('web.pages.current_draft_becomes_live')}
        variant="default"
        confirmLabel={t('common.publish')}
        onConfirm={() => publishConfirm && void publishPage(publishConfirm)}
        loading={publishing}
      />

      <ConfirmDialog
        open={!!unpublishConfirm}
        onOpenChange={() => setUnpublishConfirm(null)}
        title={unpublishConfirm ? t('web.pages.unpublish_title', { title: unpublishConfirm.title }) : t('web.pages.unpublish_page')}
        description={t('web.pages.page_comes_off_public')}
        confirmLabel={t('web.pages.unpublish')}
        onConfirm={() => unpublishConfirm && void unpublishPage(unpublishConfirm)}
        loading={publishing}
      />

      <ConfirmDialog
        open={!!deleteConfirm}
        onOpenChange={() => setDeleteConfirm(null)}
        title={deleteConfirm ? t('web.pages.delete_title', { title: deleteConfirm.title }) : t('web.pages.delete_page')}
        description={t('web.pages.page_content_revisions_removed')}
        onConfirm={() => deleteConfirm && void deletePage(deleteConfirm)}
        loading={deleting}
      />

      <Dialog open={!!movingPage} onOpenChange={(open) => { if (!open) setMovingPage(null); }}>
        <DialogContent size="sm">
          <DialogHeader>
            <DialogTitle>{t('web.pages.reorder_title', { title: movingPage?.title })}</DialogTitle>
          </DialogHeader>
          <DialogBody>
            <form id="web-page-move-form" onSubmit={(event) => { event.preventDefault(); void movePage(); }}>
              <Field label={t('web.pages.position_among_siblings')} htmlFor="move-position" hint={t('web.pages.lower_numbers_come_first')}>
                <Input
                  id="move-position"
                  type="number"
                  min={0}
                  value={movePosition}
                  onChange={(event) => setMovePosition(event.target.value)}
                />
              </Field>
            </form>
          </DialogBody>
          <DialogFooter>
            <Button variant="outline" onClick={() => setMovingPage(null)}>{t('common.cancel')}</Button>
            <Button type="submit" form="web-page-move-form" loading={moving}>
              {moving ? t('web.pages.moving') : t('web.pages.move')}
            </Button>
          </DialogFooter>
        </DialogContent>
      </Dialog>
    </>
  );
}
