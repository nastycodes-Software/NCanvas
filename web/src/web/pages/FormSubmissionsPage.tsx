import { useCallback, useEffect, useMemo, useState } from 'react';
import { Link, useParams } from 'react-router-dom';
import {
  AlertTriangle, CheckCircle2, Clock, Download, FileDown, Inbox, Paperclip,
  Trash2, XCircle,
} from 'lucide-react';

import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { toast } from '@/components/ui/sonner';
import { useConfirm } from '@/components/useConfirm';
import { StatusBadge } from '@/components/StatusBadge';
import { cn } from '@/lib/utils';

import { PageContainer } from '@/components/layout/PageContainer';
import { PageHeader } from '@/components/PageHeader';
import {
  EmptyState as ResourceEmptyState, FilterTabs, ListSkeleton, NoResults, Pagination, ResourceError, SearchField,
  SelectionBar, TableHeadRow, TableRow, TableShell, Td, Th, Toolbar,
} from '@/components/layout/ResourceLayout';
import { webApi } from '../lib/webApi';
import { formListUrl } from '../lib/forms/library';
import type { FormSubmission, SubmissionListing, WebForm } from '../lib/forms/types';
import { useTranslation, useFormat } from '@/i18n/I18nProvider';
import { errorMessage } from '@/i18n/errors';

type StatusFilter = 'all' | FormSubmission['status'];

const STATUS_LABELS: Record<FormSubmission['status'], string> = {
  new: 'web.forms.submissions.unread',
  read: 'web.forms.submissions.read',
  archived: 'web.forms.submissions.archived',
  spam: 'web.forms.submissions.spam',
};

const STATUS_FILTERS: Array<{ value: StatusFilter; label: string }> = [
  { value: 'all', label: 'web.forms.submissions.all' },
  { value: 'new', label: 'web.forms.submissions.unread' },
  { value: 'read', label: 'web.forms.submissions.read' },
  { value: 'archived', label: 'web.forms.submissions.archived' },
  { value: 'spam', label: 'web.forms.submissions.spam' },
];

const PAGE_SIZE = 25;

/** The word a submission status is shown as. */
function submissionStatusLabel(status: FormSubmission['status']): string {
  return `web.forms.submissions.${status === 'new' ? 'unread' : status}`;
}

/**
 * Received submissions for one form.
 *
 * Values are presented through the form's schema — labels, option texts and
 * file names — never as a raw value map. Attachments are downloaded through the
 * authenticated endpoint rather than linked publicly.
 */
export default function FormSubmissionsPage() {
  const { t } = useTranslation();
  const format = useFormat();
  const { formId = '' } = useParams<{ formId: string }>();
  const { confirm, dialog: confirmDialog } = useConfirm();
  const [form, setForm] = useState<WebForm | null>(null);
  const [listing, setListing] = useState<SubmissionListing | null>(null);
  const [selected, setSelected] = useState<FormSubmission | null>(null);
  const [checked, setChecked] = useState<Set<string>>(new Set());
  const [status, setStatus] = useState<StatusFilter>('all');
  const [search, setSearch] = useState('');
  const [debouncedSearch, setDebouncedSearch] = useState('');
  const [offset, setOffset] = useState(0);
  const [loading, setLoading] = useState(true);
  const [loadError, setLoadError] = useState<string | null>(null);
  const [busy, setBusy] = useState(false);

  useEffect(() => {
    const timer = window.setTimeout(() => { setDebouncedSearch(search); setOffset(0); }, 250);
    return () => window.clearTimeout(timer);
  }, [search]);

  const load = useCallback(async () => {
    setLoading(true);
    setLoadError(null);
    try {
      const [formResult, submissionResult] = await Promise.all([
        webApi.getForm(formId),
        webApi.listFormSubmissions(formId, { status: status === 'all' ? null : status, search: debouncedSearch || null, limit: PAGE_SIZE, offset }),
      ]);
      setForm(formResult.form);
      setListing(submissionResult);
      setChecked(new Set());
      setSelected((current) => submissionResult.submissions.find((item) => item.id === current?.id) ?? null);
    } catch (error) {
      setLoadError(errorMessage(error, t, { fallback: 'web.forms.submissions.submissions_not_loaded' }));
    } finally {
      setLoading(false);
    }
  }, [debouncedSearch, formId, offset, status]);

  useEffect(() => { void load(); }, [load]);

  const open = async (submission: FormSubmission) => {
    setSelected(submission);
    if (submission.status !== 'new') return;
    try {
      const result = await webApi.updateFormSubmission(formId, submission.id, { status: 'read' });
      setSelected(result.submission);
      setListing((current) =>
        current
          ? {
              ...current,
              submissions: current.submissions.map((item) => (item.id === result.submission.id ? result.submission : item)),
              counts: { ...current.counts, new: Math.max(0, (current.counts.new ?? 1) - 1), read: (current.counts.read ?? 0) + 1 },
            }
          : current,
      );
    } catch {
      // Marking as read is a convenience; failing to do so must not block reading.
    }
  };

  const setStatusOf = async (submission: FormSubmission, next: FormSubmission['status']) => {
    setBusy(true);
    try {
      await webApi.updateFormSubmission(formId, submission.id, { status: next });
      await load();
      toast.success(t('web.forms.submissions.marked_next', { next: t(STATUS_LABELS[next]) }));
    } catch (error) {
      toast.error(errorMessage(error, t, { fallback: 'web.forms.submissions.status_not_changed' }));
    } finally {
      setBusy(false);
    }
  };

  const removeChecked = async () => {
    if (checked.size === 0) return;
    if (!await confirm({ title: t('web.forms.submissions.delete_submissions', { count: checked.size }), description: t('web.forms.submissions.cannot_undone'), confirmLabel: t('common.delete') })) return;
    setBusy(true);
    try {
      const result = await webApi.deleteFormSubmissions(formId, [...checked]);
      toast.success(`${result.deleted} submission${result.deleted === 1 ? '' : 's'} deleted`);
      setSelected(null);
      await load();
    } catch (error) {
      toast.error(errorMessage(error, t, { fallback: 'web.forms.submissions.submissions_not_deleted' }));
    } finally {
      setBusy(false);
    }
  };

  const exportCsv = async () => {
    setBusy(true);
    try {
      const blob = await webApi.exportFormSubmissions(formId);
      const url = URL.createObjectURL(blob);
      const link = document.createElement('a');
      link.href = url;
      link.download = `${form?.identifier ?? 'form'}-submissions.csv`;
      link.click();
      URL.revokeObjectURL(url);
    } catch (error) {
      toast.error(errorMessage(error, t, { fallback: 'web.forms.submissions.export_not_created' }));
    } finally {
      setBusy(false);
    }
  };

  const total = listing?.total ?? 0;
  const page = Math.floor(offset / PAGE_SIZE) + 1;
  const allChecked = useMemo(
    () => !!listing && listing.submissions.length > 0 && listing.submissions.every((item) => checked.has(item.id)),
    [checked, listing],
  );
  const filtering = !!debouncedSearch || status !== 'all';
  const firstLoad = loading && !listing;

  return (
    <PageContainer>
      <PageHeader
        breadcrumb={[{ label: t('web.forms.submissions.forms'), to: formListUrl() }, { label: form?.name ?? t('web.forms.submissions.title') }]}
        title={form?.name ?? t('web.forms.submissions.title')}
        description={listing
          ? t('web.forms.submissions.count', { count: total })
            + (form && form.status !== 'published' ? ` · ${t('web.forms.submissions.draft_not_accepting')}` : '')
          : undefined}
        actions={
          <>
            <Button variant="outline" disabled={busy || total === 0} onClick={() => void exportCsv()}>
              <FileDown />{t('web.forms.submissions.export_csv')}
            </Button>
            {form && (
              <Button asChild>
                <Link to={`/web/forms/${form.id}/studio`}>{t('web.forms.submissions.open_form_studio')}</Link>
              </Button>
            )}
          </>
        }
      />

      {firstLoad ? (
        <ListSkeleton bare />
      ) : loadError && !listing ? (
        <ResourceError icon={Inbox} title={t('web.forms.submissions.submissions_not_loaded')} message={loadError} onRetry={() => void load()} />
      ) : total === 0 && !filtering ? (
        <EmptyState published={form?.status === 'published'} formId={formId} />
      ) : (
        <>
          <Toolbar>
            <SearchField
              label={t('web.forms.submissions.search_submissions')}
              placeholder={t('web.forms.submissions.search_answers')}
              value={search}
              onChange={setSearch}
            />
            <FilterTabs<StatusFilter>
              label={t('web.forms.submissions.filter_status')}
              value={status}
              onChange={(next) => { setStatus(next); setOffset(0); }}
              options={STATUS_FILTERS.map((option) => ({
                ...option,
                label: t(option.label),
                count: option.value !== 'all' && listing?.counts?.[option.value] ? listing.counts[option.value] : undefined,
              }))}
            />
          </Toolbar>

          <SelectionBar
            count={checked.size}
            label={`${checked.size} selected`}
            onClear={() => setChecked(new Set())}
          >
            <Button variant="danger" size="xs" loading={busy} onClick={() => void removeChecked()}>
              <Trash2 />{t('common.delete')}
            </Button>
          </SelectionBar>

          {loadError && (
            <ResourceError icon={Inbox} title={t('web.forms.submissions.submissions_not_refreshed')} message={loadError} onRetry={() => void load()} />
          )}

          <div className="grid gap-4 lg:grid-cols-[minmax(0,1fr)_24rem]">
            <div className="space-y-3">
              {loading ? (
                <ListSkeleton bare />
              ) : listing?.submissions.length === 0 ? (
                <NoResults message={t('web.forms.submissions.no_submissions_match_filter')} onClear={() => { setSearch(''); setStatus('all'); setOffset(0); }} />
              ) : (
                <TableShell>
                  <TableHeadRow>
                    <Th className="w-8">
                      <Checkbox
                        checked={allChecked}
                        aria-label={t('web.forms.submissions.select_all_page')}
                        onCheckedChange={(value) =>
                          setChecked(value === true ? new Set(listing?.submissions.map((item) => item.id) ?? []) : new Set())
                        }
                      />
                    </Th>
                    <Th>{t('web.forms.submissions.submission')}</Th>
                    <Th>{t('common.status')}</Th>
                    <Th>{t('web.forms.submissions.received')}</Th>
                  </TableHeadRow>
                  <tbody>
                    {listing?.submissions.map((submission) => (
                      <TableRow
                        key={submission.id}
                        onClick={() => void open(submission)}
                        selected={selected?.id === submission.id}
                      >
                        <Td onClick={(event) => event.stopPropagation()}>
                          <Checkbox
                            checked={checked.has(submission.id)}
                            aria-label={t('web.forms.submissions.select_submission_summary', { summary: submission.summary })}
                            onCheckedChange={(value) =>
                              setChecked((current) => {
                                const next = new Set(current);
                                if (value === true) next.add(submission.id);
                                else next.delete(submission.id);
                                return next;
                              })
                            }
                          />
                        </Td>
                        <Td>
                          <span className={cn('block truncate', submission.status === 'new' ? 'font-medium text-[var(--color-fg)]' : 'text-[var(--color-fg-muted)]')}>
                            {submission.summary}
                          </span>
                          <span className="flex items-center gap-2 text-2xs text-[var(--color-fg-subtle)]">
                            {submission.entries.filter((entry) => entry.display !== '—').length} {t('ncanvas.answers')}
                            {submission.files.length > 0 && (
                              <span className="inline-flex items-center gap-0.5"><Paperclip className="h-2.5 w-2.5" />{submission.files.length}</span>
                            )}
                            {submission.action_results.some((result) => result.status === 'failed') && (
                              <span className="inline-flex items-center gap-0.5 text-[var(--color-warning)]"><AlertTriangle className="h-2.5 w-2.5" />{t('ncanvas.action_failed')}</span>
                            )}
                          </span>
                        </Td>
                        <Td>
                          <StatusBadge status={submission.status} label={t(submissionStatusLabel(submission.status))} />
                        </Td>
                        <Td className="whitespace-nowrap text-xs text-[var(--color-fg-muted)]">{format.dateTime(submission.created_at)}</Td>
                      </TableRow>
                    ))}
                  </tbody>
                </TableShell>
              )}

              <Pagination
                page={page}
                pageSize={PAGE_SIZE}
                total={total}
                onPageChange={(next) => setOffset((next - 1) * PAGE_SIZE)}
              />
            </div>

            <SubmissionDetail
              submission={selected}
              formId={formId}
              busy={busy}
              onStatus={setStatusOf}
              onDeleted={async () => { setSelected(null); await load(); }}
            />
          </div>
        </>
      )}
      {confirmDialog}
    </PageContainer>
  );
}

function SubmissionDetail({
  submission, formId, busy, onStatus, onDeleted,
}: {
  submission: FormSubmission | null;
  formId: string;
  busy: boolean;
  onStatus: (submission: FormSubmission, status: FormSubmission['status']) => Promise<void>;
  onDeleted: () => Promise<void>;
}) {
  const { t } = useTranslation();
  const format = useFormat();
  const [deleting, setDeleting] = useState(false);
  const { confirm, dialog: confirmDialog } = useConfirm();

  if (!submission) {
    return (
      <aside className="hidden lg:block">
        <ResourceEmptyState icon={Inbox} title={t('web.forms.submissions.nothing_selected')} description={t('web.forms.submissions.select_submission_read')} compact />
      </aside>
    );
  }

  const remove = async () => {
    if (!await confirm({ title: t('web.forms.submissions.delete_submission'), description: t('web.forms.submissions.cannot_undone'), confirmLabel: t('common.delete') })) return;
    setDeleting(true);
    try {
      await webApi.deleteFormSubmission(formId, submission.id);
      toast.success(t('web.forms.submissions.submission_deleted'));
      await onDeleted();
    } catch (error) {
      toast.error(errorMessage(error, t, { fallback: 'web.forms.submissions.submission_not_deleted' }));
    } finally {
      setDeleting(false);
    }
  };

  return (
    <aside className="space-y-3 rounded-lg border border-[var(--color-border)] bg-[var(--color-bg)] p-4 shadow-xs" aria-label={t('web.forms.submissions.submission')}>
      <div className="flex items-start justify-between gap-2">
        <div>
          <p className="text-sm font-medium text-[var(--color-fg)]">{t('web.forms.submissions.submission')}</p>
          <p className="text-2xs text-[var(--color-fg-muted)]">{format.dateTime(submission.created_at)}</p>
        </div>
        <StatusBadge status={submission.status} label={t(submissionStatusLabel(submission.status))} />
      </div>

      <dl className="space-y-2.5">
        {submission.entries.map((entry) => (
          <div key={entry.key}>
            <dt className="mono-label text-[var(--color-fg-subtle)]">
              {entry.label}
              {entry.removed && <span className="ml-1 normal-case tracking-normal opacity-70">{t('web.forms.submissions.field_no_longer_in_form')}</span>}
            </dt>
            <dd className="mt-0.5 whitespace-pre-wrap break-words text-sm text-[var(--color-fg)]">
              {entry.files.length > 0 ? (
                <ul className="space-y-1">
                  {entry.files.map((file) => (
                    <li key={file.stored_name}>
                      <a
                        href={webApi.formSubmissionFileUrl(formId, submission.id, file.stored_name)}
                        className="inline-flex items-center gap-1.5 text-[var(--color-accent-text)] hover:underline"
                      >
                        <Download className="h-3 w-3" />
                        {file.name}
                        <span className="text-2xs text-[var(--color-fg-muted)]">{formatBytes(file.size)}</span>
                      </a>
                    </li>
                  ))}
                </ul>
              ) : (
                entry.display
              )}
            </dd>
          </div>
        ))}
      </dl>

      {submission.action_results.length > 0 && (
        <div className="border-t border-[var(--color-border-subtle)] pt-3">
          <p className="mono-label mb-1.5 text-[var(--color-fg-subtle)]">{t('common.actions')}</p>
          <ul className="space-y-1">
            {submission.action_results.map((result, index) => (
              <li key={index} className="flex items-start gap-1.5 text-xs">
                {result.status === 'ok' ? (
                  <CheckCircle2 className="mt-px h-3 w-3 shrink-0 text-[var(--color-success)]" />
                ) : result.status === 'failed' ? (
                  <XCircle className="mt-px h-3 w-3 shrink-0 text-[var(--color-danger)]" />
                ) : (
                  <Clock className="mt-px h-3 w-3 shrink-0 text-[var(--color-fg-subtle)]" />
                )}
                <span className="min-w-0">
                  <span className="text-[var(--color-fg)]">{result.label}</span>
                  <span className="block break-words text-[var(--color-fg-muted)]">{result.detail}</span>
                </span>
              </li>
            ))}
          </ul>
        </div>
      )}

      <div className="space-y-1 border-t border-[var(--color-border-subtle)] pt-3 text-2xs text-[var(--color-fg-muted)]">
        {submission.origin && <p>{t('web.forms.submissions.origin', { origin: submission.origin })}</p>}
        {submission.referrer && <p className="truncate">{t('web.forms.submissions.referrer_referrer', { referrer: submission.referrer })}</p>}
        {submission.ip_address && <p>IP {submission.ip_address}</p>}
      </div>

      <div className="flex flex-wrap gap-1.5 border-t border-[var(--color-border-subtle)] pt-3">
        {(['new', 'archived', 'spam'] as const)
          .filter((status) => status !== submission.status)
          .map((status) => (
            <Button key={status} variant="outline" size="xs" disabled={busy} onClick={() => void onStatus(submission, status)}>
              {t('ncanvas.mark_as', { status: t(STATUS_LABELS[status]) })}
            </Button>
          ))}
        <Button variant="danger" size="xs" className="ms-auto" loading={deleting} onClick={() => void remove()}>
          {!deleting && <Trash2 />}
          {t('common.delete')}
        </Button>
      </div>
      {confirmDialog}
    </aside>
  );
}

function EmptyState({ published, formId }: { published: boolean; formId: string }) {
  const { t } = useTranslation();
  return (
    <ResourceEmptyState
      icon={Inbox}
      title={t('web.forms.submissions.no_submissions')}
      description={published
        ? t('web.forms.submissions.form_published_reference_component')
        : t('web.forms.submissions.form_draft_public_submissions')}
      action={<Button asChild size="sm"><Link to={`/web/forms/${formId}/studio`}>{t('web.forms.submissions.open_form_studio')}</Link></Button>}
    />
  );
}


function formatBytes(bytes: number): string {
  if (bytes >= 1048576) return `${(bytes / 1048576).toFixed(1)} MB`;
  return `${Math.round(bytes / 1024)} KB`;
}
