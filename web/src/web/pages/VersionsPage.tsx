import { useCallback, useEffect, useState } from 'react';
import { Link, useParams, useSearchParams } from 'react-router-dom';
import { GitBranch, RotateCcw, Undo2 } from 'lucide-react';
import { toast } from '@/components/ui/sonner';

import { Button } from '@/components/ui/button';
import { StatusBadge } from '@/components/StatusBadge';
import { PageContainer } from '@/components/layout/PageContainer';
import { PageHeader } from '@/components/PageHeader';

import {
  EmptyState, ListSkeleton, Mono, ResourceError, Toolbar, ToolbarSelect,
} from '@/components/layout/ResourceLayout';
import {
  webApi,
  type PublicationState,
  type WebPage,
  type WebPageDocumentRevision,
} from '../lib/webApi';
import { useTranslation, useFormat } from '@/i18n/I18nProvider';
import { errorMessage } from '@/i18n/errors';

export default function VersionsPage() {
  const { t } = useTranslation();
  const format = useFormat();
  const { id: websiteId = '' } = useParams<{ id: string }>();
  // Pages links here with the page it was showing, so the screen opens on that
  // page's history rather than on whichever page happens to sort first.
  const [searchParams] = useSearchParams();
  const requestedPageId = searchParams.get('page') ?? '';

  const [pages, setPages] = useState<WebPage[]>([]);
  const [pagesLoading, setPagesLoading] = useState(true);
  const [pageId, setPageId] = useState(requestedPageId);
  const [revisions, setRevisions] = useState<WebPageDocumentRevision[]>([]);
  const [publication, setPublication] = useState<PublicationState | null>(null);
  const [loading, setLoading] = useState(true);
  const [loadError, setLoadError] = useState<string | null>(null);
  const [actingId, setActingId] = useState<string | null>(null);

  const loadPages = useCallback(async () => {
    setPagesLoading(true);
    setLoadError(null);
    try {
      const result = await webApi.listPages(websiteId);
      const nextPages = result.pages ?? [];
      setPages(nextPages);
      // Without a requested page, open on what a visitor lands on.
      setPageId((current) => {
        if (current && nextPages.some((page) => page.id === current)) return current;
        const homepage = nextPages.find((page) => page.path === '/' || page.slug === 'index' || page.slug === 'home');
        return homepage?.id ?? nextPages[0]?.id ?? '';
      });
    } catch (error) {
      setLoadError(errorMessage(error, t, { fallback: 'web.versions.failed_load_pages' }));
      setLoading(false);
    } finally {
      setPagesLoading(false);
    }
  }, [websiteId]);

  useEffect(() => { void loadPages(); }, [loadPages]);

  const loadRevisions = useCallback(async () => {
    if (!pageId) {
      setLoading(false);
      return;
    }
    setLoading(true);
    setLoadError(null);
    try {
      const result = await webApi.listPageRevisions(websiteId, pageId);
      setRevisions(result.revisions);
      setPublication(result.publication);
    } catch (error) {
      setLoadError(errorMessage(error, t, { fallback: 'web.versions.failed_load_revisions' }));
    } finally {
      setLoading(false);
    }
  }, [pageId, websiteId]);

  useEffect(() => {
    void loadRevisions();
  }, [loadRevisions]);

  const restore = async (revision: WebPageDocumentRevision) => {
    if (!publication) return;
    setActingId(revision.id);
    try {
      const result = await webApi.restorePageRevision(websiteId, pageId, revision.id, publication.draft_revision);
      setPublication(result.publication);
      toast.success(t('web.versions.revision_source_revision_restored', { source_revision: revision.source_revision }));
    } catch (error) {
      toast.error(errorMessage(error, t, { fallback: 'web.versions.restore_failed' }));
    } finally {
      setActingId(null);
    }
  };

  const rollback = async (revision: WebPageDocumentRevision) => {
    if (!publication) return;
    setActingId(revision.id);
    try {
      const result = await webApi.rollbackPageRevision(websiteId, pageId, revision.id, publication.published_revision_id);
      setPublication(result.publication);
      toast.success(t('web.versions.production_rolled_back_revision', { source_revision: revision.source_revision }));
    } catch (error) {
      toast.error(errorMessage(error, t, { fallback: 'web.versions.rollback_failed' }));
    } finally {
      setActingId(null);
    }
  };

  const busy = pagesLoading || loading;

  return (
    <PageContainer>
      <PageHeader
        title={t('web.versions.revisions')}
        description={t('web.versions.immutable_page_documents_used')}
        actions={pageId ? (
          <Button asChild variant="outline">
            <Link to={`/web/${websiteId}/builder/${pageId}`}>{t('web.versions.open_builder')}</Link>
          </Button>
        ) : undefined}
      />

      {!pagesLoading && pages.length > 0 && (
        <Toolbar>
          <ToolbarSelect
            label={t('common.page')}
            value={pageId}
            onChange={setPageId}
            options={pages.map((page) => ({ value: page.id, label: page.title }))}
          />
          {publication && (
            <>
              <StatusBadge status={publication.is_published ? 'published' : 'unpublished'} label={publication.is_published ? t('common.published') : t('web.versions.not_published')} />
              <StatusBadge
                tone={publication.has_unpublished_changes ? 'warning' : 'neutral'}
                label={publication.has_unpublished_changes ? t('web.versions.draft_unpublished_changes') : t('web.versions.draft_matches_production')}
              />
              <Mono>v{publication.draft_revision}</Mono>
            </>
          )}
        </Toolbar>
      )}

      {busy ? (
        <ListSkeleton bare rows={4} />
      ) : loadError ? (
        <ResourceError
          icon={GitBranch}
          title={t('web.versions.revisions_not_loaded')}
          message={loadError}
          onRetry={() => { if (pages.length === 0) void loadPages(); else void loadRevisions(); }}
        />
      ) : pages.length === 0 ? (
        <EmptyState
          icon={GitBranch}
          title={t('web.versions.no_pages')}
          description={t('web.versions.revisions_kept_per_page')}
          action={<Button asChild variant="outline" size="sm"><Link to={`/web/${websiteId}/pages`}>{t('web.versions.open_pages')}</Link></Button>}
        />
      ) : revisions.length === 0 ? (
        <EmptyState
          icon={GitBranch}
          title={t('web.versions.page_never_published')}
          description={t('web.versions.every_publish_keeps_immutable')}
          action={<Button asChild variant="outline" size="sm"><Link to={`/web/${websiteId}/builder/${pageId}`}>{t('web.versions.open_builder')}</Link></Button>}
        />
      ) : (
        <div className="divide-y divide-[var(--color-border-subtle)] overflow-hidden rounded-lg border border-[var(--color-border)] bg-[var(--color-bg)]">
          {revisions.map((revision) => {
            const isLive = publication?.published_revision_id === revision.id;
            return (
              <div key={revision.id} className="flex flex-col gap-2 px-3 py-2.5 sm:flex-row sm:items-center">
                <div className="min-w-0 flex-1">
                  {/* What tells two revisions apart is when they went live: the
                      same draft can be published more than once when the
                      Components or data it uses changed in between. */}
                  <div className="flex items-center gap-2 text-sm font-medium text-[var(--color-fg)]">
                    <span title={format.dateTime(revision.created_at)}>{t('web.versions.published_value', { value: format.relative(revision.created_at) })}</span>
                    {isLive && <StatusBadge status="live" label={t('web.versions.live')} />}
                  </div>
                  <div className="mt-0.5 truncate text-xs text-[var(--color-fg-muted)]" title={revision.id}>{t('web.versions.value_draft_revision_source', { value: format.dateTime(revision.created_at), source_revision: revision.source_revision })}</div>
                </div>
                <div className="flex shrink-0 gap-2">
                  <Button size="xs" variant="outline" disabled={actingId !== null} loading={actingId === revision.id} onClick={() => void restore(revision)}>
                    {actingId !== revision.id && <RotateCcw />}{t('web.versions.restore_draft')}
                  </Button>
                  <Button size="xs" variant="outline" disabled={actingId !== null || isLive} onClick={() => void rollback(revision)}>
                    <Undo2 />{t('web.versions.roll_back_production')}
                  </Button>
                </div>
              </div>
            );
          })}
        </div>
      )}
    </PageContainer>
  );
}
