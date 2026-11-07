/**
 * The website studio: from two sentences about a business to its website.
 *
 * Five stages — tell, fill, taste, choose, edit — over one brief, the owner's
 * decisions. The page saves the brief as a draft a moment after every change
 * (so the studio can be left and resumed at /web/websites/new/<draft>), keeps
 * its plan fresh, remembers every step for undo, and finally asks the server
 * to create the website, which happens in one transaction there. The empty
 * website of the classic dialog stays one click away.
 *
 * A change is never lost quietly: leaving through the header waits for its
 * save, leaving any other way still sends it, closing the tab asks first, a
 * failed save is retried and shown as unsaved, and the website is only
 * created from a brief the server has actually stored.
 */
import { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import { useNavigate, useParams } from 'react-router-dom';
import { ArrowRight, Loader2 } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { toast } from '@/components/ui/sonner';
import { useTranslation } from '@/i18n/I18nProvider';
import { errorMessage } from '@/i18n/errors';
import { ApiError } from '@/lib/api';
import { useConfirm } from '@/components/useConfirm';
import { useMediaQuery } from '@/lib/useMediaQuery';
import { StudioContext, type StudioContextValue } from '../components/studio/StudioContext';
import { StoryStage } from '../components/studio/StoryStage';
import { ContentStage } from '../components/studio/ContentStage';
import { TasteStage } from '../components/studio/TasteStage';
import { LooksStage } from '../components/studio/LooksStage';
import { DraftStage } from '../components/studio/DraftStage';
import { Segments } from '../components/layout/Chrome';
import { StudioBar } from '../components/studio/Frame';
import { SurfaceState } from '../components/layout/ImmersiveChrome';
import { studioApi, type PlanWarning, type StudioCatalog, type StudioPlan } from '../lib/studio/api';
import { STAGES, canCreate, emptyBrief, hydrateBrief, resumeStage, type Stage, type StudioBrief } from '../lib/studio/brief';

const SAVE_DELAY = 800;
const PLAN_DELAY = 250;
const UNDO_STEPS = 60;
/** A failed save is tried again after 2 s, 4 s, 8 s … and at least once a minute. */
const RETRY_BASE = 2000;
const RETRY_MAX = 60_000;
/** One toast for the draft's save trouble: a repeated failure updates it instead of stacking up. */
const SAVE_TOAST = 'web-studio-save';

/** A request the server refused as such (not found, forbidden, invalid) does not heal by itself; a network or server error may. */
function retriable(error: unknown): boolean {
  return !(error instanceof ApiError) || error.status >= 500 || error.status === 408 || error.status === 429 || error.status === 0;
}

/** What only the creation can find out, one line each; the same sentence for several pages is said once. */
const CREATION_WARNINGS = ['publish_failed', 'form_limit_reached', 'font_storage_limit_reached', 'font_import_failed', 'font_unavailable', 'event_delivery_failed'];

function warningLines(warnings: PlanWarning[] | undefined, t: (key: string, params?: Record<string, string | number>) => string): string[] {
  const lines = (warnings ?? []).filter((warning) => CREATION_WARNINGS.includes(warning.code)).map((warning) => t(`web.studio.warnings.${warning.code}`, {
    family: String(warning.params?.family ?? ''), form: String(warning.params?.form ?? ''),
  }));

  return [...new Set(lines)];
}

/**
 * One studio per draft. `/new/X` → `/new/Y` (another draft from the gallery,
 * or Back/Forward between two drafts) stays on the same route, and React
 * Router would keep the instance — with the first draft's id, step and
 * pending save, so the next save would overwrite the wrong draft. The key
 * gives every draft a studio of its own. A new draft learns its id through
 * `history.replaceState`, which the router does not see: the key stays, and
 * the owner goes on typing undisturbed.
 */
export default function WebsiteWizardPage() {
  const { creationId } = useParams<{ creationId?: string }>();

  return <WebsiteStudio key={creationId ?? 'new'} />;
}

function WebsiteStudio() {
  const { t, locale } = useTranslation();
  const navigate = useNavigate();
  const { creationId: routeCreationId } = useParams<{ creationId?: string }>();

  const [catalog, setCatalog] = useState<StudioCatalog | null>(null);
  const [loadError, setLoadError] = useState<unknown>(null);
  const [brief, setBrief] = useState<StudioBrief>(() => emptyBrief(locale === 'en' ? 'en' : 'de'));
  const [stage, setStage] = useState<Stage>('story');
  const [creationId, setCreationId] = useState<string | null>(routeCreationId ?? null);
  const [saving, setSaving] = useState(false);
  const [unsaved, setUnsaved] = useState(false);
  const [saveFailed, setSaveFailed] = useState(false);
  const [retry, setRetry] = useState<{ round: number } | null>(null);
  const [plan, setPlan] = useState<StudioPlan | null>(null);
  const [revision, setRevision] = useState(0);
  const [history, setHistory] = useState<{ past: StudioBrief[]; future: StudioBrief[] }>({ past: [], future: [] });
  const [creating, setCreating] = useState(false);

  /** A change waits for its save. The ref is the truth; `unsaved` shows it. */
  const dirty = useRef(false);
  const saveSeq = useRef(0);
  const planSeq = useRef(0);
  const failures = useRef(0);
  const inFlight = useRef(0);
  /** The website exists: nothing is saved into the finished draft any more. */
  const finished = useRef(false);
  const creationRef = useRef(creationId);
  creationRef.current = creationId;
  const briefRef = useRef(brief);
  briefRef.current = brief;

  const markDirty = useCallback((value: boolean) => {
    dirty.current = value;
    setUnsaved(value);
  }, []);

  // Catalogue and (when resuming) the draft.
  useEffect(() => {
    let cancelled = false;
    Promise.all([
      studioApi.catalog(),
      routeCreationId ? studioApi.getDraft(routeCreationId) : Promise.resolve(null),
    ])
      .then(([loadedCatalog, draft]) => {
        if (cancelled) return;
        setCatalog(loadedCatalog);
        if (draft) {
          if (draft.creation.status === 'created' && draft.creation.website_id) {
            navigate(`/web/${draft.creation.website_id}`, { replace: true });
            return;
          }
          // A draft of the earlier wizard keeps its business and starts its design afresh.
          const hydrated = hydrateBrief(draft.creation.brief, locale === 'en' ? 'en' : 'de');
          briefRef.current = hydrated;
          setBrief(hydrated);
          setStage(resumeStage(hydrated));
        }
      })
      .catch((error: unknown) => { if (!cancelled) setLoadError(error); });

    return () => { cancelled = true; };
    // The route decides what is loaded (and keys this component); the locale is read once for defaults.
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [routeCreationId]);

  // Saves run one after another: the first one creates the draft, and a
  // second save must not start before it knows the draft's id. Each resolves
  // to whether the brief it took reached the server.
  const saveQueue = useRef<Promise<boolean>>(Promise.resolve(true));
  const save = useCallback((): Promise<boolean> => {
    const run = async (): Promise<boolean> => {
      if (!dirty.current) return true;
      markDirty(false);
      const seq = ++saveSeq.current;
      inFlight.current++;
      setSaving(true);
      try {
        const current = briefRef.current;
        if (creationRef.current === null) {
          const { creation } = await studioApi.createDraft(current);
          creationRef.current = creation.id;
          setCreationId(creation.id);
          // The address learns the draft (a reload resumes it) without a route
          // change, which would remount the studio while the owner types.
          window.history.replaceState(window.history.state, '', `#/web/websites/new/${creation.id}`);
        } else {
          await studioApi.saveDraft(creationRef.current, current);
        }
        if (failures.current > 0) toast.dismiss(SAVE_TOAST);
        failures.current = 0;
        setSaveFailed(false);
        setRetry(null);


        return true;
      } catch (error) {
        // The change waits for the next attempt; the owner hears about it once, not on every retry.
        markDirty(true);
        if (failures.current === 0) toast.error(errorMessage(error, t, { fallback: 'web.studio.save_failed' }), { id: SAVE_TOAST });
        failures.current++;
        setSaveFailed(true);
        setRetry(retriable(error) ? { round: failures.current } : null);

        return false;
      } finally {
        inFlight.current--;
        if (seq === saveSeq.current) setSaving(false);
      }
    };
    const result = saveQueue.current.then(run);
    saveQueue.current = result;

    return result;
  }, [markDirty, t]);
  const saveRef = useRef(save);
  saveRef.current = save;

  // Save a moment after the last change. A new studio the owner only looks at creates no draft.
  useEffect(() => {
    if (!dirty.current) return;
    const timer = window.setTimeout(() => { void save(); }, SAVE_DELAY);

    return () => window.clearTimeout(timer);
  }, [brief, stage, creationId, save]);

  // A failed save is tried again: later and later, and as soon as the
  // connection or the tab comes back.
  useEffect(() => {
    if (retry === null) return;
    const again = () => { if (dirty.current && !finished.current) void save(); };
    const timer = window.setTimeout(again, Math.min(RETRY_MAX, RETRY_BASE * 2 ** (retry.round - 1)));
    const onVisible = () => { if (document.visibilityState === 'visible') again(); };
    window.addEventListener('online', again);
    document.addEventListener('visibilitychange', onVisible);

    return () => {
      window.clearTimeout(timer);
      window.removeEventListener('online', again);
      document.removeEventListener('visibilitychange', onVisible);
    };
  }, [retry, save]);

  // Leaving the studio any other way than the header (browser Back, another
  // draft, the sidebar) still sends the last change: the request outlives the
  // page. Closing or reloading the tab asks first while a change is pending.
  useEffect(() => {
    const onBeforeUnload = (event: BeforeUnloadEvent) => {
      if (finished.current || (!dirty.current && inFlight.current === 0)) return;
      if (dirty.current) void saveRef.current();
      event.preventDefault();
      event.returnValue = '';
    };
    window.addEventListener('beforeunload', onBeforeUnload);

    return () => {
      window.removeEventListener('beforeunload', onBeforeUnload);
      if (dirty.current && !finished.current) void saveRef.current();
    };
  }, []);

  /** Save what is pending now and wait for it; false when it could not be saved. */
  const flush = useCallback(async (): Promise<boolean> => {
    if (finished.current) return true;
    if (dirty.current) return save();
    await saveQueue.current;

    return !dirty.current;
  }, [save]);

  // The plan follows the brief (the planner answers in a few milliseconds).
  useEffect(() => {
    if (catalog === null) return;
    const timer = window.setTimeout(() => {
      const seq = ++planSeq.current;
      studioApi.plan(briefRef.current)
        .then((response) => { if (seq === planSeq.current) setPlan(response.signature); })
        .catch(() => { /* the page itself shows what went wrong */ });
    }, PLAN_DELAY);

    return () => window.clearTimeout(timer);
  }, [brief, catalog]);

  // The ref moves with the change, not with the next render: whatever changes
  // the brief and moves on in one click must save the brief it just changed.
  const replace = useCallback((next: StudioBrief, quiet = false) => {
    markDirty(true);
    briefRef.current = next;
    setBrief(next);
    if (!quiet) setRevision((value) => value + 1);
  }, [markDirty]);

  // Letters typed one after another are one step back, not twenty.
  const lastStep = useRef(0);
  const update = useCallback<StudioContextValue['update']>((change, options) => {
    const before = briefRef.current;
    const now = Date.now();
    const together = now - lastStep.current < 700;
    lastStep.current = now;
    setHistory(({ past }) => ({ past: together && past.length > 0 ? past : [...past.slice(-UNDO_STEPS), before], future: [] }));
    replace(change(before), options?.quiet);
  }, [replace]);
  const undo = useCallback(() => {
    const { past, future } = history;
    if (past.length === 0) return;
    setHistory({ past: past.slice(0, -1), future: [briefRef.current, ...future] });
    replace(past[past.length - 1]);
  }, [history, replace]);
  const redo = useCallback(() => {
    const { past, future } = history;
    if (future.length === 0) return;
    setHistory({ past: [...past, briefRef.current], future: future.slice(1) });
    replace(future[0]);
  }, [history, replace]);
  useEffect(() => {
    const onKeyDown = (event: KeyboardEvent) => {
      const target = event.target as HTMLElement | null;
      if (!(event.ctrlKey || event.metaKey) || target?.closest('input, textarea, select, [contenteditable]')) return;
      const key = event.key.toLowerCase();
      if (key === 'z' || key === 'y') {
        event.preventDefault();
        if (key === 'y' || event.shiftKey) redo(); else undo();
      }
    };
    window.addEventListener('keydown', onKeyDown);

    return () => window.removeEventListener('keydown', onKeyDown);
  }, [undo, redo]);

  const goTo = useCallback((next: Stage) => {
    setStage(next);
    if (dirty.current) void save();
  }, [save]);

  const { confirm, dialog } = useConfirm();
  const create = useCallback(async (replace = false) => {
    setCreating(true);
    try {
      // The server builds from the stored draft, so the brief on screen has to get there first.
      dirty.current = true;
      if (!(await save())) {
        toast.error(t('web.studio.save_failed'), { id: SAVE_TOAST, description: t('web.studio.create_not_started') });
        return;
      }
      const id = creationRef.current;
      if (id === null) return;
      const { result } = await studioApi.create(id, replace);
      finished.current = true;
      const name = briefRef.current.project.name || briefRef.current.project.brand;
      // What only the creation can find out (a page that would not publish, a form over the
      // plan's limit, a font that could not be imported) is said with the result.
      const notes = warningLines(result.warnings, t);
      if (notes.length > 0) {
        toast.warning(t('web.studio.created_with_warnings', { name }), {
          description: (
            <ul className="mt-1 list-disc space-y-1 pl-4">
              {notes.map((line) => <li key={line}>{line}</li>)}
            </ul>
          ),
          duration: 20_000,
        });
      } else {
        toast.success(t('web.studio.created', { name }));
      }
      navigate(`/web/${result.website_id}/builder/${result.home_page_id}`);
    } catch (error) {
      if (error instanceof ApiError && error.code === 'NCANVAS_SITE_EXISTS') {
        const go = await confirm({ title: t('ncanvas.replace_title'), description: t('ncanvas.replace_description'), confirmLabel: t('ncanvas.replace_confirm') });
        if (go) await create(true);
        return;
      }
      toast.error(errorMessage(error, t, { fallback: 'web.studio.create_failed' }));
    } finally {
      setCreating(false);
    }
  }, [confirm, navigate, save, t]);

  const value = useMemo<StudioContextValue | null>(() => catalog === null ? null : {
    catalog, brief, update, plan, stage, goTo, creationId, create: () => { void create(); }, creating,
  }, [catalog, brief, update, plan, stage, goTo, creationId, create, creating]);
  const roomy = useMediaQuery('(min-width: 1100px)');
  const beforeLeave = async () => (await flush()) || confirm({
    title: t('web.studio.leave_title'),
    description: t('web.studio.leave_description'),
    confirmLabel: t('web.studio.leave_confirm'),
  });

  if (loadError) {
    return <SurfaceState title={t('web.studio.load_failed')} message={errorMessage(loadError, t)} backUrl="/web" backLabel={t('web.studio.back_to_websites')} onRetry={() => window.location.reload()} />;
  }
  if (value === null) {
    return (
      <div className="flex h-full items-center justify-center gap-2 text-sm text-[var(--color-fg-muted)]">
        <Loader2 className="h-4 w-4 animate-spin" />{t('web.studio.loading')}
      </div>
    );
  }

  const named = canCreate(brief);
  const stages = (
    <Segments
      tabs
      label={t('web.studio.stages')}
      className="w-max [&>button]:flex-none [&>button]:px-3.5"
      items={STAGES.map((key) => ({ key, label: t(`web.studio.stage.${key}`), disabled: key !== 'story' && !named }))}
      value={stage}
      onChange={goTo}
    />
  );

  return (
    <StudioContext.Provider value={value}>
      <div className="flex h-full min-h-0 flex-col bg-[var(--color-bg)] text-[var(--color-fg)]">
        <StudioBar
          back={{ to: '/web', label: 'NCanvas', onBeforeNavigate: beforeLeave }}
          name={brief.project.name.trim() || t('web.studio.new_website')}
          save={creationId !== null || unsaved ? { dirty: unsaved || saveFailed, saving, autosave: true } : undefined}
          stages={roomy ? stages : undefined}
          history={{ onUndo: undo, onRedo: redo, canUndo: history.past.length > 0, canRedo: history.future.length > 0 }}
          primary={stage === 'draft'
            ? <Button variant="accent" size="sm" loading={creating} disabled={!named} onClick={() => void create()}>{t('web.studio.create')}</Button>
            : <Button size="sm" disabled={!named} onClick={() => goTo(STAGES[STAGES.indexOf(stage) + 1])}>{t('common.next')}<ArrowRight /></Button>}
        />
        {!roomy && <div className="shrink-0 overflow-x-auto border-b border-[var(--color-border)] bg-[var(--color-surface)] px-3 py-2">{stages}</div>}
        <main className="min-h-0 flex-1">
          {stage === 'story' && <StoryStage />}
          {stage === 'content' && <ContentStage />}
          {stage === 'taste' && <TasteStage />}
          {stage === 'looks' && <LooksStage />}
          {stage === 'draft' && <DraftStage revision={revision} />}
        </main>
      </div>
      {dialog}
    </StudioContext.Provider>
  );
}
