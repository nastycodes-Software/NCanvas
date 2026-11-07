/**
 * The studio's frame: the few measures and controls every stage shares.
 *
 * One top bar as high as the application's header; below it, columns whose
 * heads are all 48px, so one line runs through the whole window. Everything
 * in a column starts 16px from its edge. A choice between a few things is
 * always the same segmented control — the stages, the panel's tabs, a
 * section's background.
 */
import { useRef, type ReactNode } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { ChevronRight, PanelLeft, Redo2, Undo2 } from 'lucide-react';
import { useShellNavigation } from '@/components/layout/ShellFocus';
import { ThemeToggle } from '@/components/ThemeToggle';
import { useTranslation } from '@/i18n/I18nProvider';
import { cn } from '@/lib/utils';
import { GROUND } from '../layout/Chrome';
import { SplitHandle, usePane } from '../layout/SplitPane';
import { SaveIndicator, ShellIconButton, type ShellHistory, type ShellSaveState } from '../shell/EditorShell';

const STAGE_INSET = 'px-5 sm:px-8 lg:px-10';

// ── Top bar ────────────────────────────────────────────────────

/** Where one is and whether it is saved; the stages in the true centre; undo and the one next step. */
export function StudioBar({ back, name, save, stages, history, primary }: {
  back: { to: string; label: string; onBeforeNavigate: () => Promise<boolean> };
  name: string;
  save?: ShellSaveState;
  /** Left out on a narrow window, where they get a row of their own. */
  stages?: ReactNode;
  history: ShellHistory;
  primary: ReactNode;
}) {
  const { t } = useTranslation();
  const navigate = useNavigate();
  const navigation = useShellNavigation();

  return (
    <header className={cn('h-14 shrink-0 items-center gap-3 border-b border-[var(--color-border)] bg-[var(--color-surface)] px-3', stages ? 'grid grid-cols-[minmax(0,1fr)_auto_minmax(0,1fr)]' : 'flex justify-between')}>
      <div className="flex min-w-0 items-center gap-2">
        {navigation && <ShellIconButton icon={PanelLeft} label={t('nav.toggle_sidebar')} onClick={navigation.toggle} />}
        <nav aria-label={t('web.layout.location')} className="flex min-w-0 items-center gap-1 text-sm">
          <Link
            to={back.to}
            onClick={(event) => {
              if (event.metaKey || event.ctrlKey || event.shiftKey) return;
              event.preventDefault();
              void back.onBeforeNavigate().then((go) => { if (go) navigate(back.to); });
            }}
            className="shrink-0 rounded-sm text-[var(--color-fg-muted)] transition-colors hover:text-[var(--color-fg)] max-sm:sr-only"
          >
            {back.label}
          </Link>
          <ChevronRight className="size-3.5 shrink-0 text-[var(--color-fg-subtle)] max-sm:hidden" aria-hidden />
          <span className="truncate font-medium" title={name} aria-current="page">{name}</span>
        </nav>
        {save && <SaveIndicator {...save} />}
      </div>
      {stages && <div className="min-w-0">{stages}</div>}
      <div className="flex min-w-max items-center justify-end gap-2">
        <ThemeToggle />
        <div className="flex items-center" role="group" aria-label={t('web.layout.history')}>
          <ShellIconButton icon={Undo2} label={t('common.undo')} shortcut="mod+z" onClick={history.onUndo} disabled={!history.canUndo} />
          <ShellIconButton icon={Redo2} label={t('common.redo')} shortcut="mod+shift+z" onClick={history.onRedo} disabled={!history.canRedo} className="max-sm:hidden" />
        </div>
        {primary}
      </div>
    </header>
  );
}

// ── Stages ─────────────────────────────────────────────────────

/** The question a stage asks, in one size and at one place on every stage, with what else can be done beside it. */
export function StageHead({ id, title, lead, actions, live = false }: { id?: string; title: string; lead?: string; actions?: ReactNode; live?: boolean }) {
  return (
    <div className="flex flex-wrap items-end justify-between gap-x-10 gap-y-4">
      <div>
        <h1 id={id} aria-live={live ? 'polite' : undefined} className="text-[clamp(1.75rem,2.6vw,2.5rem)] font-medium leading-[1.1] tracking-[-0.03em] text-balance">{title}</h1>
        {lead && <p className="mt-2 max-w-[58ch] text-[var(--color-fg-muted)]">{lead}</p>}
      </div>
      {actions && <div className="flex flex-wrap items-center gap-2">{actions}</div>}
    </div>
  );
}

/** A stage of the full width. */
export function WideStage({ labelledBy, scroll = false, children }: { labelledBy: string; scroll?: boolean; children: ReactNode }) {
  return <section aria-labelledby={labelledBy} className={cn('h-full bg-[var(--color-bg)] pb-8 pt-8 lg:pt-10', STAGE_INSET, scroll ? 'overflow-y-auto' : 'flex flex-col')}>{children}</section>;
}

/** A stage that asks on the left and shows the page on the right; the line between them moves. */
export function SplitStage({ preview, children }: { preview: ReactNode | null; children: ReactNode }) {
  const { t } = useTranslation();
  const form = useRef<HTMLDivElement>(null);
  const pane = usePane('studio.form', { initial: 680, min: 440, max: 1100 });

  return (
    <div className="flex h-full min-h-0">
      <div
        ref={form}
        className={cn('min-h-0 overflow-y-auto bg-[var(--color-bg)] py-8 lg:py-10', STAGE_INSET, preview ? 'max-w-[calc(100%-22rem)] shrink-0' : 'flex-1')}
        style={preview ? { width: pane.width } : undefined}
      >
        {children}
      </div>
      {preview && (
        <>
          <SplitHandle pane={pane} target={form} side="left" label={t('web.studio.form')} />
          <div className={cn('relative min-w-0 flex-1', GROUND)}>{preview}</div>
        </>
      )}
    </div>
  );
}
