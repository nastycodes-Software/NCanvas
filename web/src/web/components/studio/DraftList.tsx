/** Websites begun earlier, to go on with or to throw away. Nothing is shown when there are none. */
import { useEffect, useState } from 'react';
import { useNavigate } from 'react-router-dom';
import { Trash2 } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { toast } from '@/components/ui/sonner';
import { useConfirm } from '@/components/useConfirm';
import { useFormat, useTranslation } from '@/i18n/I18nProvider';
import { errorMessage } from '@/i18n/errors';
import { studioApi, type WebsiteCreation } from '../../lib/studio/api';
import { useStudio } from './StudioContext';

export function DraftList() {
  const { t } = useTranslation();
  const format = useFormat();
  const navigate = useNavigate();
  const { creationId } = useStudio();
  const { confirm, dialog } = useConfirm();
  const [drafts, setDrafts] = useState<WebsiteCreation[]>([]);
  const [all, setAll] = useState(false);

  useEffect(() => {
    let cancelled = false;
    studioApi.drafts()
      .then(({ creations }) => { if (!cancelled) setDrafts(creations.filter((draft) => draft.id !== creationId && (draft.status === 'draft' || draft.status === 'failed'))); })
      .catch(() => { /* a convenience: without it the studio still works */ });

    return () => { cancelled = true; };
  }, [creationId]);

  const name = (draft: WebsiteCreation) => draft.name.trim() || t('web.studio.drafts.untitled');
  const remove = async (draft: WebsiteCreation) => {
    const ok = await confirm({ title: t('web.studio.drafts.delete_title'), description: t('web.studio.drafts.delete_description', { name: name(draft) }), confirmLabel: t('common.delete') });
    if (!ok) return;
    try {
      await studioApi.deleteDraft(draft.id);
      setDrafts((list) => list.filter((d) => d.id !== draft.id));
    } catch (error) {
      toast.error(errorMessage(error, t, { fallback: 'web.studio.drafts.delete_failed' }));
    }
  };
  if (drafts.length === 0) return <>{dialog}</>;

  return (
    <section aria-labelledby="studio-drafts" className="mb-6">
      <h2 id="studio-drafts" className="mb-3 font-sans text-sm font-semibold tracking-normal">{t('web.studio.drafts.title')}</h2>
      <ul className="divide-y divide-[var(--color-border-subtle)] border-y border-[var(--color-border)]">
        {(all ? drafts : drafts.slice(0, 3)).map((draft) => (
          <li key={draft.id} className="flex items-center gap-2">
            <button type="button" onClick={() => navigate(`/web/websites/new/${draft.id}`)} className="flex min-h-12 min-w-0 flex-1 items-baseline justify-between gap-4 py-3 text-left hover:text-[var(--color-accent-text)]">
              <span className="truncate font-medium">{name(draft)}</span>
              <span className="shrink-0 text-xs text-[var(--color-fg-muted)]">{draft.status === 'failed' ? t('web.studio.drafts.failed') : format.relative(draft.updated_at ?? draft.created_at)}</span>
            </button>
            <Button variant="ghost" size="icon-sm" className="-mr-2" aria-label={t('web.studio.drafts.delete_named', { name: name(draft) })} onClick={() => void remove(draft)}><Trash2 /></Button>
          </li>
        ))}
      </ul>
      {drafts.length > 3 && !all && <Button variant="outline" size="xs" className="mt-3" onClick={() => setAll(true)}>{t('web.studio.drafts.all', { count: drafts.length })}</Button>}
      {dialog}
    </section>
  );
}
