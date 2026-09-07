/**
 * The editor shell — the one frame every Builder and Studio is drawn in.
 *
 * Whatever is being made (a page, a Component, a page template, a theme, a
 * form), the screen answers the same questions in the same places:
 *
 *   top bar    where one is and whether it is saved, the command palette,
 *              undo, and the one action the work leads to;
 *   left       what the artifact consists of and what can be added to it: the
 *              surface's tools, as tabs in the column's head;
 *   middle     the artifact, large, and in the head above it how it is looked
 *              at — device, zoom, language, preview;
 *   right      the selection, in tabs, or the artifact's settings when
 *              nothing is selected.
 *
 * It stands in the application's own shell (`layout: 'focus'`): the rail stays
 * at the left. The top bar is 56px and every column's head 48px, so the lines
 * run through from the rail to the inspector; both side columns can be dragged
 * to another width and fold away.
 */
import { useCallback, useEffect, useRef, useState, type ReactNode } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import {
  Check, ChevronDown, ChevronRight, ChevronUp, CircleDot, Eye, Keyboard, Loader2, Maximize2, PanelLeft, PanelLeftClose, PanelLeftOpen,
  PanelRightClose, PanelRightOpen, PenLine, Redo2, Search, Undo2, X, ZoomIn, ZoomOut, type LucideIcon,
} from 'lucide-react';

import { Button } from '@/components/ui/button';
import { ThemeToggle } from '@/components/ThemeToggle';
import { Tooltip, TooltipContent, TooltipProvider, TooltipTrigger } from '@/components/ui/tooltip';
import {
  DropdownMenu, DropdownMenuCheckboxItem, DropdownMenuContent, DropdownMenuItem, DropdownMenuLabel, DropdownMenuSeparator, DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { useFocusPage, useShellNavigation } from '@/components/layout/ShellFocus';
import { useTranslation } from '@/i18n/I18nProvider';
import { cn } from '@/lib/utils';

import type { Device } from '../../lib/document/types';
import { PaneHead, PaneTitle, Segments } from '../layout/Chrome';
import { DEVICE_META, IMMERSIVE_VIEWPORT_WIDTHS } from '../layout/ImmersiveChrome';
import { SidePane, usePane, type Pane } from '../layout/SplitPane';
import type { PaneLimits } from '../../lib/paneSize';
import { shortcutKeys, type Shortcut } from './keys';

// ── Measurements ───────────────────────────────────────────────

/** The side columns: where they start, and how far they go. */
const TOOLS: PaneLimits = { initial: 288, min: 232, max: 640, folds: true };
const INSPECTOR: PaneLimits = { initial: 320, min: 280, max: 600, folds: true };

export const ZOOM_MIN = 0.25;
export const ZOOM_MAX = 2;

/**
 * What kind of window the surface is in.
 *
 * On a desktop the panels sit beside the canvas. On a tablet or a phone there
 * is no room for that — a docked inspector squeezes the page to a strip — so
 * the panels float over the canvas instead (the inspector as a bottom sheet on
 * a phone, a drawer on a tablet) and a tap on the canvas puts them away.
 */
export type ShellLayout = 'phone' | 'tablet' | 'desktop';

const PHONE_BELOW = 768;
const TABLET_BELOW = 1024;

function readLayout(): ShellLayout {
  if (typeof window === 'undefined') return 'desktop';
  return window.innerWidth < PHONE_BELOW ? 'phone' : window.innerWidth < TABLET_BELOW ? 'tablet' : 'desktop';
}

export function useShellLayout(): ShellLayout {
  const [layout, setLayout] = useState<ShellLayout>(readLayout);
  useEffect(() => {
    const answer = () => setLayout(readLayout());
    window.addEventListener('resize', answer);
    return () => window.removeEventListener('resize', answer);
  }, []);
  return layout;
}

/** Whether a window this wide starts on the phone layout — a canvas then opens on its phone width. */
export function startsOnPhone(): boolean {
  return readLayout() === 'phone';
}

// ── Keycaps and tooltips ───────────────────────────────────────

/** A shortcut drawn as keycaps. */
export function ShortcutKeys({ shortcut, tone = 'default' }: { shortcut: Shortcut; tone?: 'default' | 'inverse' }) {
  const { t } = useTranslation();
  return (
    <span className="inline-flex items-center gap-0.5">
      {shortcutKeys(shortcut, { ctrl: t('web.shell.key_ctrl'), click: t('web.shell.key_click'), dblclick: t('web.shell.key_dblclick') }).map((key, index) => (
        <kbd
          key={`${index}:${key}`}
          className={`inline-flex h-[18px] min-w-[18px] items-center justify-center rounded-[3px] px-1 font-mono text-[10px] font-medium leading-none ${
            tone === 'inverse'
              ? 'bg-[color-mix(in_srgb,var(--color-ink-foreground)_16%,transparent)] text-[var(--color-ink-foreground)]'
              : 'border border-[var(--color-border)] bg-[var(--color-bg-muted)] text-[var(--color-fg-muted)]'
          }`}
        >
          {key}
        </kbd>
      ))}
    </span>
  );
}

/** A label, the shortcut that does the same, and a line on what it does — on hover. */
export function ShellTooltip({ label, shortcut, description, side = 'bottom', children }: {
  label: string;
  shortcut?: Shortcut;
  description?: string;
  side?: 'top' | 'bottom' | 'left' | 'right';
  children: ReactNode;
}) {
  return (
    <Tooltip>
      <TooltipTrigger asChild>{children}</TooltipTrigger>
      <TooltipContent side={side} className="max-w-[16rem]">
        <span className="flex items-center gap-2">
          <span className="font-medium">{label}</span>
          {shortcut && <ShortcutKeys shortcut={shortcut} tone="inverse" />}
        </span>
        {description && <span className="mt-0.5 block text-[11px] leading-snug opacity-75">{description}</span>}
      </TooltipContent>
    </Tooltip>
  );
}

/** The shell's icon button: square, quiet, with its name and shortcut on hover. */
export function ShellIconButton({ icon: Icon, label, shortcut, description, onClick, disabled, active, side, className = '' }: {
  icon: LucideIcon;
  label: string;
  shortcut?: Shortcut;
  description?: string;
  onClick?: () => void;
  disabled?: boolean;
  active?: boolean;
  side?: 'top' | 'bottom' | 'left' | 'right';
  className?: string;
}) {
  return (
    <ShellTooltip label={label} shortcut={shortcut} description={description} side={side}>
      {/* A span keeps the tooltip on a disabled button, which fires no pointer events. */}
      <span className="inline-flex">
        <Button
          variant="ghost"
          size="icon-sm"
          className={`!rounded-[var(--radius-md)] ${className}`}
          onClick={onClick}
          disabled={disabled}
          aria-label={label}
          aria-pressed={active}
          data-active={active ? 'true' : undefined}
        >
          <Icon className="h-4 w-4" />
        </Button>
      </span>
    </ShellTooltip>
  );
}

// ── Frame ──────────────────────────────────────────────────────

export interface ToolItem<K extends string> {
  key: K;
  label: string;
  icon: LucideIcon;
  shortcut?: Shortcut;
  /** What the panel behind it is for, in one line. */
  description?: string;
  /** A count or warning on the icon. */
  badge?: { value: ReactNode; tone?: 'neutral' | 'danger' | 'accent' };
  /** In a list: starts a new group below a hairline. */
  separated?: boolean;
  /** In a list: what the tool holds, shown under it while it is the chosen one. */
  entries?: ToolEntry[];
}

/** One thing a tool of a list holds, a click away: its section in the inspector. */
export interface ToolEntry {
  key: string;
  label: string;
  /** Before the label: a colour's swatch. */
  leading?: ReactNode;
  /** Entries of one group stand under its name. */
  group?: string;
  /** Its section is open. */
  open: boolean;
  onSelect: () => void;
}

/** The left column: the surface's tools and the panel of the chosen one. */
export interface EditorTools<K extends string> {
  items: Array<ToolItem<K>>;
  active: K | null;
  onSelect: (key: K) => void;
  open: boolean;
  onOpenChange: (open: boolean) => void;
  /** More tools than fit into tabs are the column itself, a list under this title. */
  list?: string;
  /** What the chosen tool's panel offers beside its content. */
  actions?: ReactNode;
}

/** A remembered width whose pane is opened and closed by the surface. */
function useControlledPane(name: string, limits: PaneLimits, open: boolean, onOpenChange: (open: boolean) => void): Pane {
  const pane = usePane(name, limits);
  return {
    ...pane,
    open,
    set: (next) => {
      pane.set({ ...next, open: true });
      if (next.open !== undefined && next.open !== open) onOpenChange(next.open);
    },
  };
}

function ToolsPane<K extends string>({ tools, floating, children }: { tools: EditorTools<K>; floating: boolean; children: ReactNode }) {
  const { t } = useTranslation();
  const label = tools.list ?? t('web.shell.tools');
  const [entriesFolded, setEntriesFolded] = useState(false);
  const pane = useControlledPane(tools.list ? 'editor.list' : 'editor.tools', tools.list ? { ...TOOLS, initial: 232, min: 200, max: 360 } : TOOLS, tools.open, tools.onOpenChange);
  const body = (
    <>
      <PaneHead className={tools.list ? undefined : 'pl-2'}>
        {tools.list ? <PaneTitle>{tools.list}</PaneTitle> : (
          <Segments
            tabs
            naming={tools.items.length > 2}
            className="flex-1"
            label={label}
            value={tools.active}
            items={tools.items.map((item) => ({ key: item.key, label: item.label, icon: tools.items.length > 2 ? item.icon : undefined, badge: item.badge }))}
            onChange={tools.onSelect}
          />
        )}
        {tools.actions}
        <ShellIconButton icon={floating ? X : PanelLeftClose} label={t('web.shell.close_panel')} onClick={() => tools.onOpenChange(false)} />
      </PaneHead>
      {tools.list ? (
        <nav aria-label={label} className="min-h-0 flex-1 overflow-y-auto p-2">
          {tools.items.map((item) => {
            const active = item.key === tools.active;
            const entries = item.entries ?? [];
            const expanded = active && !entriesFolded && entries.length > 0;
            return (
              <div key={item.key} className={item.separated ? 'mt-2 border-t border-[var(--color-border)] pt-2' : undefined}>
                <button
                  type="button"
                  // The chosen tool's own row folds what it holds.
                  onClick={() => {
                    if (active && entries.length > 0) setEntriesFolded((folded) => !folded);
                    else { setEntriesFolded(false); tools.onSelect(item.key); }
                  }}
                  aria-current={active ? 'true' : undefined}
                  aria-expanded={entries.length > 0 ? expanded : undefined}
                  title={item.description}
                  className={cn(
                    'relative flex h-8 w-full items-center gap-2 rounded-[var(--radius-md)] px-2 text-left text-sm transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-accent)]',
                    active ? 'bg-[var(--color-bg-muted)] font-medium before:absolute before:inset-y-1.5 before:left-0 before:w-0.5 before:bg-[var(--color-accent)]' : 'hover:bg-[var(--color-bg-muted)]',
                  )}
                >
                  <item.icon className="size-4 shrink-0 text-[var(--color-fg-muted)]" aria-hidden /><span className="min-w-0 flex-1 truncate">{item.label}</span>
                  {entries.length > 0 && (
                    <>
                      <span className="text-xs font-normal tabular-nums text-[var(--color-fg-muted)]">{entries.length}</span>
                      <ChevronRight className={cn('size-3.5 shrink-0 text-[var(--color-fg-muted)] transition-transform', expanded && 'rotate-90')} aria-hidden />
                    </>
                  )}
                </button>
                {expanded && (
                  <ul className="mb-2 ml-4 mt-1 border-l border-[var(--color-border)] pl-2">
                    {entries.map((entry, index) => (
                      <li key={entry.key}>
                        {entry.group && entry.group !== entries[index - 1]?.group && <p className="px-2 pb-1 pt-2 text-xs text-[var(--color-fg-muted)]">{entry.group}</p>}
                        <button
                          type="button"
                          onClick={entry.onSelect}
                          aria-pressed={entry.open}
                          title={entry.label}
                          className={cn(
                            'flex h-7 w-full items-center gap-2 rounded-[var(--radius-md)] px-2 text-left text-[13px] transition-colors hover:bg-[var(--color-bg-muted)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-accent)]',
                            entry.open ? 'bg-[var(--color-bg-muted)] font-medium text-[var(--color-fg)]' : 'text-[var(--color-fg-muted)] hover:text-[var(--color-fg)]',
                          )}
                        >
                          {entry.leading}<span className="min-w-0 truncate">{entry.label}</span>
                        </button>
                      </li>
                    ))}
                  </ul>
                )}
              </div>
            );
          })}
        </nav>
      ) : children}
    </>
  );
  if (!floating) return <SidePane pane={pane} side="left" label={label} className="max-w-[34%]">{body}</SidePane>;
  if (!tools.open) return null;
  return (
    <>
      <div className="absolute inset-0 z-30 bg-[var(--color-scrim)] animate-in fade-in-0" onClick={() => tools.onOpenChange(false)} aria-hidden="true" />
      <aside aria-label={label} className="absolute inset-y-0 left-0 z-40 flex w-[min(calc(100vw-48px),360px)] flex-col bg-[var(--color-bg)] shadow-[12px_0_40px_rgba(0,0,0,0.3)] animate-in slide-in-from-left-4">{body}</aside>
    </>
  );
}

/** The whole surface: the top bar over the tools, the canvas and the inspector. */
export function EditorFrame<K extends string>({ topBar, tools, panel, view, switcher, preview, inspectorFold, canvas, inspector, overlay, onCanvasTouch }: {
  topBar: ReactNode;
  /** Left out while previewing: the page has the room to itself. */
  tools?: EditorTools<K>;
  /** The chosen tool's panel (`EditorPanel`). */
  panel?: ReactNode;
  /** How the canvas is looked at: device, zoom, language. */
  view?: ReactNode;
  /** What the canvas shows, where that is a choice: the one view control a phone keeps. */
  switcher?: ReactNode;
  /** Preview in the canvas; opening it in a tab of its own is the document menu's. */
  preview?: { active: boolean; onToggle: () => void };
  /** Folds the inspector from the canvas' head. */
  inspectorFold?: { open: boolean; onOpenChange: (open: boolean) => void };
  canvas: ReactNode;
  inspector?: ReactNode;
  /** Dialogs, menus and the command palette. */
  overlay?: ReactNode;
  /**
   * A tap or click anywhere on the canvas — where floating panels are put
   * away (`useEditorPanels().dismiss`). A canvas drawn in a frame is noticed
   * by the frame taking the focus.
   */
  onCanvasTouch?: () => void;
}) {
  const { t } = useTranslation();
  const compact = useShellLayout() !== 'desktop';
  const canvasRef = useRef<HTMLDivElement>(null);
  const touch = useRef(onCanvasTouch);
  touch.current = onCanvasTouch;
  useEffect(() => {
    // A click into an iframe never reaches this document; the window losing
    // the focus to a frame inside the canvas is how it shows.
    const onBlur = () => window.setTimeout(() => {
      const focused = document.activeElement;
      if (focused?.tagName === 'IFRAME' && canvasRef.current?.contains(focused)) touch.current?.();
    }, 0);
    window.addEventListener('blur', onBlur);
    return () => window.removeEventListener('blur', onBlur);
  }, []);
  return (
    <TooltipProvider delayDuration={350} skipDelayDuration={120}>
      <div className="flex min-h-0 flex-1 flex-col overflow-hidden bg-[var(--color-bg)] text-[var(--color-fg)]">
        {topBar}
        {/* Relative: on a tablet or a phone the panels float over this area. */}
        <div className="relative flex min-h-0 flex-1">
          {tools && <ToolsPane tools={tools} floating={compact}>{panel}</ToolsPane>}
          <div className="flex min-h-0 min-w-0 flex-1 flex-col">
            <div className="@container shrink-0 border-b border-[var(--color-border)] bg-[var(--color-bg)]">
              <div className="flex h-12 items-center gap-2 px-2">
                <div className={`flex items-center gap-0.5 ${compact && switcher ? 'flex-1' : 'min-w-0 flex-1 basis-0'}`}>
                  {/* Folded away, the tools are one click from here. */}
                  {tools && (compact || !tools.open) && (tools.list
                    ? <ShellIconButton icon={PanelLeftOpen} label={tools.list} onClick={() => tools.onOpenChange(true)} />
                    : tools.items.map((item) => <ShellIconButton key={item.key} icon={item.icon} label={item.label} shortcut={item.shortcut} description={item.description} onClick={() => tools.onSelect(item.key)} />))}
                </div>
                {view && <div className="hidden min-w-0 items-center gap-2 md:flex">{view}</div>}
                {switcher}
                <div className="flex min-w-max flex-1 basis-0 items-center justify-end gap-1">
                  {preview && (
                    // While previewing, the same button is the way back to editing.
                    <ShellTooltip label={preview.active ? t('web.shell.end_preview') : t('common.preview')} shortcut={preview.active ? 'escape' : 'p'} description={preview.active ? undefined : t('web.shell.preview_hint')}>
                      <Button variant={preview.active ? 'primary' : 'ghost'} size="sm" onClick={preview.onToggle} aria-pressed={preview.active} aria-label={preview.active ? t('web.shell.back_to_editing') : t('common.preview')}>
                        {preview.active ? <PenLine /> : <Eye />}
                        <span className="hidden @2xl:inline">{preview.active ? t('web.shell.edit') : t('common.preview')}</span>
                      </Button>
                    </ShellTooltip>
                  )}
                  {inspectorFold && !compact && (
                    <ShellIconButton
                      icon={inspectorFold.open ? PanelRightClose : PanelRightOpen}
                      label={inspectorFold.open ? t('web.shell.close_inspector') : t('web.shell.open_inspector')}
                      onClick={() => inspectorFold.onOpenChange(!inspectorFold.open)}
                    />
                  )}
                </div>
              </div>
            </div>
            <div ref={canvasRef} className="flex min-h-0 flex-1" onPointerDownCapture={() => touch.current?.()}>
              {canvas}
            </div>
          </div>
          {inspector}
        </div>
        {overlay}
      </div>
    </TooltipProvider>
  );
}

// ── Top bar ────────────────────────────────────────────────────

/** Undo and redo, as every surface offers them. */
export interface ShellHistory {
  onUndo: () => void;
  onRedo: () => void;
  canUndo: boolean;
  canRedo: boolean;
}

/**
 * Whether the work is safe.
 *
 * A Builder saves by itself, so "changed" there is the moment between a
 * keystroke and the save; a Studio saves on request, so "changed" there is a
 * state to act on. The indicator says which, and clicking it saves now.
 */
export interface ShellSaveState {
  dirty: boolean;
  saving: boolean;
  autosave?: boolean;
  onSave?: () => void;
}

/** One entry of the document menu behind the title. */
export interface DocumentMenuEntry {
  key: string;
  label: string;
  icon?: LucideIcon;
  /** Marks the open document in a list of its siblings. */
  current?: boolean;
  /** Entries with the same group are listed together under its heading. */
  group?: string;
  hint?: string;
  onSelect: () => void;
}

export interface EditorTopBarProps {
  /** The list the document belongs to. Leaving, also by the application's rail, asks `onBeforeNavigate` first. */
  back: { to: string; label: string; onBeforeNavigate?: () => boolean | Promise<boolean> };
  /** What is open: its name, and its state. */
  document: {
    name: string;
    status?: ReactNode;
    menu?: DocumentMenuEntry[];
  };
  save: ShellSaveState;
  history?: ShellHistory;
  onCommandPalette?: () => void;
  onShortcuts?: () => void;
  /** Surface-specific actions before the primary one. */
  actions?: ReactNode;
  /** The one action the surface leads to — Publish, or Save where saving is a request. */
  primary?: ReactNode;
}

export function EditorTopBar({ back, document, save, history, onCommandPalette, onShortcuts, actions, primary }: EditorTopBarProps) {
  const { t } = useTranslation();
  const navigate = useNavigate();
  const navigation = useShellNavigation();
  useFocusPage({ beforeLeave: back.onBeforeNavigate, ownsCommandKey: !!onCommandPalette });
  const guarded = async (event: React.MouseEvent) => {
    if (!back.onBeforeNavigate || event.metaKey || event.ctrlKey || event.shiftKey) return;
    event.preventDefault();
    if (await back.onBeforeNavigate()) navigate(back.to);
  };

  return (
    <header className="flex h-14 shrink-0 items-center gap-3 border-b border-[var(--color-border)] bg-[var(--color-surface)] px-3">
      {/* Left and right share the room equally, so the search sits in the true centre. */}
      <div className="flex min-w-0 flex-1 basis-0 items-center gap-2">
        {navigation && <ShellIconButton icon={PanelLeft} label={t('nav.toggle_sidebar')} onClick={navigation.toggle} />}
        <nav aria-label={t('web.layout.location')} className="flex min-w-0 items-center gap-1 text-sm">
          <Link to={back.to} onClick={(event) => void guarded(event)} className="min-w-0 truncate rounded-sm text-[var(--color-fg-muted)] transition-colors hover:text-[var(--color-fg)] max-sm:sr-only">{back.label}</Link>
          <ChevronRight className="size-3.5 shrink-0 text-[var(--color-fg-subtle)] max-sm:hidden" aria-hidden />
          <DocumentTitle {...document} />
        </nav>
        {document.status && <span className="shrink-0 text-xs text-[var(--color-fg-muted)] max-xl:hidden">{document.status}</span>}
        <SaveIndicator {...save} />
      </div>

      {onCommandPalette && (
        <button
          type="button"
          onClick={onCommandPalette}
          className="hidden h-8 w-44 shrink-0 items-center gap-2 rounded-[var(--radius-md)] bg-[var(--color-bg-muted)] pl-2.5 pr-1.5 text-[13px] text-[var(--color-fg-muted)] transition-colors hover:text-[var(--color-fg)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-accent)] lg:flex xl:w-64"
          aria-label={t('web.shell.command_palette')}
        >
          <Search className="size-4" aria-hidden />
          <span className="flex-1 text-left">{t('web.shell.search_actions')}</span>
          <ShortcutKeys shortcut="mod+k" />
        </button>
      )}

      {/* At its natural width: when room runs out, the title on the left gives way, never the actions. */}
      <div className="flex min-w-max flex-1 basis-0 items-center justify-end gap-2">
        <div className="flex items-center">
          {onCommandPalette && <ShellIconButton icon={Search} label={t('web.shell.command_palette')} shortcut="mod+k" onClick={onCommandPalette} className="lg:hidden" />}
          {onShortcuts && <ShellIconButton icon={Keyboard} label={t('web.shell.shortcuts')} shortcut="?" onClick={onShortcuts} className="max-lg:hidden" />}
          <ThemeToggle />
          {history && (
            // Undo stays on a phone too, where there is no keyboard to undo with.
            <div className="flex items-center" role="group" aria-label={t('web.layout.history')}>
              <ShellIconButton icon={Undo2} label={t('common.undo')} shortcut="mod+z" onClick={history.onUndo} disabled={!history.canUndo} />
              <ShellIconButton icon={Redo2} label={t('common.redo')} shortcut="mod+shift+z" onClick={history.onRedo} disabled={!history.canRedo} className="max-sm:hidden" />
            </div>
          )}
        </div>
        {actions}
        {primary}
      </div>
    </header>
  );
}

/** The open document's name, and behind it its siblings and settings. */
function DocumentTitle({ name, menu }: EditorTopBarProps['document']) {
  const { t } = useTranslation();
  if (!menu || menu.length === 0) return <span className="truncate font-medium" title={name} aria-current="page">{name}</span>;
  const groups = [...new Set(menu.map((entry) => entry.group ?? ''))];
  return (
    <DropdownMenu>
      <DropdownMenuTrigger asChild>
        <button
          type="button"
          className="group -ml-0.5 flex h-8 min-w-0 items-center gap-1 rounded-[var(--radius-md)] px-1.5 font-medium transition-colors hover:bg-[var(--color-bg-muted)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-accent)] data-[state=open]:bg-[var(--color-bg-muted)]"
          aria-label={t('web.shell.document_menu', { name })}
        >
          <span className="truncate" title={name}>{name}</span>
          <ChevronDown className="size-3.5 shrink-0 text-[var(--color-fg-muted)] transition-transform group-data-[state=open]:rotate-180" aria-hidden />
        </button>
      </DropdownMenuTrigger>
      <DropdownMenuContent align="start" className="max-h-[70vh] w-72 overflow-y-auto">
        {groups.map((group, index) => (
          <div key={group || `group-${index}`}>
            {index > 0 && <DropdownMenuSeparator />}
            {group && <DropdownMenuLabel>{group}</DropdownMenuLabel>}
            {menu.filter((entry) => (entry.group ?? '') === group).map((entry) => {
              const EntryIcon = entry.icon;
              return (
                <DropdownMenuItem key={entry.key} onSelect={entry.onSelect} className="text-xs">
                  {EntryIcon ? <EntryIcon className="h-3.5 w-3.5" /> : <span className="w-3.5" />}
                  <span className="min-w-0 flex-1 truncate">{entry.label}</span>
                  {entry.current && <Check className="h-3.5 w-3.5 text-[var(--color-accent-text)]" />}
                  {entry.hint && <span className="ml-2 shrink-0 text-2xs text-[var(--color-fg-muted)]">{entry.hint}</span>}
                </DropdownMenuItem>
              );
            })}
          </div>
        ))}
      </DropdownMenuContent>
    </DropdownMenu>
  );
}

/** Saved, saving, or changed — in words, with the way to save now. */
export function SaveIndicator({ dirty, saving, autosave = false, onSave }: ShellSaveState) {
  const { t } = useTranslation();
  const label = saving
    ? t('common.saving')
    : dirty
      ? autosave ? t('web.shell.changes_pending') : t('web.layout.unsaved_changes')
      : t('web.layout.saved');
  const icon = saving
    ? <Loader2 className="h-3 w-3 animate-spin" />
    : dirty
      ? <CircleDot className={`h-3 w-3 ${autosave ? '' : 'text-[var(--color-warning)]'}`} />
      : <Check className="h-3 w-3 text-[var(--color-success)]" />;
  const canSave = dirty && !saving && !!onSave;
  return (
    <ShellTooltip
      label={autosave ? t('web.shell.autosave') : t('web.shell.manual_save')}
      shortcut="mod+s"
      description={autosave ? t('web.layout.changes_saved_themselves_after') : t('web.shell.manual_save_hint')}
    >
      <button
        type="button"
        onClick={canSave ? onSave : undefined}
        role="status"
        aria-live="polite"
        className={`hidden h-7 shrink-0 items-center gap-1.5 rounded-[var(--radius-md)] px-2 text-[11px] transition-colors sm:inline-flex ${
          canSave ? 'text-[var(--color-fg)] hover:bg-[var(--color-bg-muted)]' : 'cursor-default text-[var(--color-fg-muted)]'
        } ${dirty && !autosave && !saving ? 'font-medium' : ''}`}
      >
        {icon}
        <span className="hidden lg:inline">{label}</span>
      </button>
    </ShellTooltip>
  );
}

// ── View controls ──────────────────────────────────────────────

const DEVICES: Device[] = ['desktop', 'tablet', 'mobile'];
const ZOOM_PRESETS = [0.5, 0.75, 1, 1.5, 2];

export interface ShellZoom {
  value: number;
  onChange: (zoom: number) => void;
  /** Fit the authored width to the room the canvas has. */
  fit: boolean;
  onFit: () => void;
}

/** Desktop · tablet · mobile, then the zoom — how the canvas is looked at. */
export function ViewControls({ device, widths = IMMERSIVE_VIEWPORT_WIDTHS, onDevice, zoom, children }: {
  device: Device;
  widths?: Record<Device, number>;
  onDevice: (device: Device) => void;
  zoom?: ShellZoom;
  /** Further view controls of the surface: canvas language, preview source. */
  children?: ReactNode;
}) {
  const { t } = useTranslation();
  return (
    <>
      <Segments
        label={t('web.layout.viewport')}
        className="w-32 shrink-0"
        value={device}
        items={DEVICES.map((key) => ({ key, icon: DEVICE_META[key].icon, label: `${t(DEVICE_META[key].label)}, ${widths[key]} px` }))}
        onChange={onDevice}
      />
      {zoom && <ZoomMenu zoom={zoom} />}
      {children}
    </>
  );
}

function ZoomMenu({ zoom }: { zoom: ShellZoom }) {
  const { t } = useTranslation();
  const step = (delta: number) => zoom.onChange(Math.min(ZOOM_MAX, Math.max(ZOOM_MIN, Math.round((zoom.value + delta) * 10) / 10)));
  return (
    <DropdownMenu>
      <ShellTooltip label={t('web.layout.zoom')} description={t('web.shell.zoom_hint')}>
        <DropdownMenuTrigger asChild>
          <button
            type="button"
            className="flex h-8 shrink-0 items-center gap-1 rounded-[var(--radius-md)] px-2 text-[13px] tabular-nums text-[var(--color-fg)] transition-colors hover:bg-[var(--color-bg-muted)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-accent)] data-[state=open]:bg-[var(--color-bg-muted)]"
            aria-label={t('web.layout.zoom')}
          >
            {Math.round(zoom.value * 100)}%
            <ChevronDown className="h-3 w-3 text-[var(--color-fg-muted)]" />
          </button>
        </DropdownMenuTrigger>
      </ShellTooltip>
      <DropdownMenuContent align="center" className="w-56">
        <DropdownMenuItem className="text-xs" onSelect={(event) => { event.preventDefault(); step(0.1); }} disabled={zoom.value >= ZOOM_MAX}>
          <ZoomIn className="h-3.5 w-3.5" />{t('web.layout.zoom_in')}<span className="ml-auto"><ShortcutKeys shortcut="mod+=" /></span>
        </DropdownMenuItem>
        <DropdownMenuItem className="text-xs" onSelect={(event) => { event.preventDefault(); step(-0.1); }} disabled={zoom.value <= ZOOM_MIN}>
          <ZoomOut className="h-3.5 w-3.5" />{t('web.layout.zoom_out')}<span className="ml-auto"><ShortcutKeys shortcut="mod+-" /></span>
        </DropdownMenuItem>
        <DropdownMenuSeparator />
        <DropdownMenuCheckboxItem className="text-xs" checked={zoom.fit} onSelect={() => { if (!zoom.fit) zoom.onFit(); }}>
          <Maximize2 className="mr-2 h-3.5 w-3.5" />{t('web.layout.fit_workspace')}<span className="ml-auto"><ShortcutKeys shortcut="shift+1" /></span>
        </DropdownMenuCheckboxItem>
        {ZOOM_PRESETS.map((preset) => (
          <DropdownMenuCheckboxItem key={preset} className="text-xs tabular-nums" checked={!zoom.fit && Math.abs(zoom.value - preset) < 0.001} onSelect={() => zoom.onChange(preset)}>
            {Math.round(preset * 100)}%
            {preset === 1 && <span className="ml-auto"><ShortcutKeys shortcut="shift+0" /></span>}
          </DropdownMenuCheckboxItem>
        ))}
      </DropdownMenuContent>
    </DropdownMenu>
  );
}

// ── Panels ─────────────────────────────────────────────────────

/** What a tool opens in the left column, under its tabs. */
export function EditorPanel({ children, padded = true }: {
  children: ReactNode;
  /** Off for a panel that insets and scrolls itself. */
  padded?: boolean;
}) {
  return <div className={cn('flex min-h-0 flex-1 flex-col', padded && 'block overflow-y-auto p-4')}>{children}</div>;
}

export interface InspectorTab<K extends string> {
  key: K;
  label: string;
  shortcut?: Shortcut;
  description?: string;
}

/**
 * The inspector at the right edge.
 *
 * With a selection it shows it, in tabs — what it says, how it is arranged,
 * how it looks, everything else — and the tab the author chose stays chosen
 * from one selection to the next. Without one it shows the artifact's own
 * settings. It folds away (with the window, with mod+\, or by dragging it
 * small); the button in the canvas' head brings it back.
 */
export function EditorInspector<K extends string>({ open, onOpenChange, title, peek, header, tabs, tab, onTab, children }: {
  open: boolean;
  onOpenChange: (open: boolean) => void;
  /** What the inspector is about — read by screen readers. */
  title: string;
  /**
   * What the bar at the bottom of the canvas says while the inspector is put
   * away on a tablet or a phone — the selection — and opens it again.
   */
  peek?: { title: string; subtitle?: string; icon?: LucideIcon };
  /** What is selected — drawn above the tabs. */
  header?: ReactNode;
  tabs?: Array<InspectorTab<K>>;
  tab?: K;
  onTab?: (tab: K) => void;
  children: ReactNode;
}) {
  const { t } = useTranslation();
  const layout = useShellLayout();
  const dragFrom = useRef<number | null>(null);
  const pane = useControlledPane('editor.inspector', INSPECTOR, open, onOpenChange);
  if (!open && layout !== 'desktop') {
    // Put away: one bar over the canvas that names the selection and brings
    // the inspector back — the canvas keeps the whole width.
    const PeekIcon = peek?.icon;
    return (
      <button
        type="button"
        onClick={() => onOpenChange(true)}
        className="absolute bottom-3 left-1/2 z-30 flex max-w-[calc(100%-24px)] -translate-x-1/2 items-center gap-2 rounded-full bg-[var(--color-ink)] py-2 pl-3 pr-3.5 text-left text-[var(--color-ink-foreground)] shadow-[0_10px_30px_rgba(0,0,0,0.35)] animate-in fade-in-0 slide-in-from-bottom-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-accent)]"
        aria-label={t('web.shell.open_inspector')}
      >
        {PeekIcon && <PeekIcon className="h-4 w-4 shrink-0 opacity-80" />}
        <span className="min-w-0 truncate text-[13px] font-medium">{peek?.title ?? title}</span>
        {peek?.subtitle && <span className="min-w-0 truncate text-[11px] opacity-60 max-[420px]:hidden">{peek.subtitle}</span>}
        <span className="ml-1 flex shrink-0 items-center gap-1 rounded-full bg-[color-mix(in_srgb,var(--color-ink-foreground)_14%,transparent)] py-0.5 pl-2 pr-1.5 text-[11px] font-medium">
          {t('web.shell.edit')}<ChevronUp className="h-3.5 w-3.5" />
        </span>
      </button>
    );
  }
  // A phone gets a bottom sheet (the selection stays in view above it, and a
  // drag down on its handle puts it away), a tablet a drawer at the right.
  const placement = layout === 'phone'
    ? 'absolute inset-x-0 bottom-0 z-40 h-[min(66dvh,640px)] rounded-t-[18px] border-t shadow-[0_-12px_40px_rgba(0,0,0,0.35)] animate-in slide-in-from-bottom-8'
    : 'absolute inset-y-0 right-0 z-40 w-[min(calc(100vw-64px),340px)] border-l shadow-[-12px_0_40px_rgba(0,0,0,0.3)] animate-in slide-in-from-right-4';
  const body = (
    <>
      {header && <div className="shrink-0">{header}</div>}
      {tabs && tabs.length > 1 && tab && onTab && (
        <div className="shrink-0 border-b border-[var(--color-border)] px-4 py-2">
          <Segments tabs label={title} value={tab} items={tabs.map((entry) => ({ key: entry.key, label: entry.label }))} onChange={onTab} />
        </div>
      )}
      <div className="flex min-h-0 flex-1 flex-col overflow-y-auto">{children}</div>
    </>
  );
  if (layout === 'desktop') return <SidePane pane={pane} side="right" label={title} className="max-w-[42%]">{body}</SidePane>;
  return (
    <aside className={`flex flex-col border-[var(--color-border)] bg-[var(--color-bg)] ${placement}`} aria-label={title}>
      <div
        className="relative flex h-8 shrink-0 touch-none items-center justify-center"
        onPointerDown={(event) => { dragFrom.current = event.clientY; }}
        onPointerUp={(event) => {
          const from = dragFrom.current;
          dragFrom.current = null;
          if (layout === 'phone' && from !== null && event.clientY - from > 40) onOpenChange(false);
        }}
      >
        {layout === 'phone' && <span className="h-1 w-10 rounded-full bg-[var(--color-border-strong)]" aria-hidden="true" />}
        <ShellIconButton icon={layout === 'phone' ? ChevronDown : X} label={t('web.shell.close_inspector')} onClick={() => onOpenChange(false)} side="left" className="!absolute !right-1.5 !top-0.5 !h-7 !w-7" />
      </div>
      {body}
    </aside>
  );
}

// ── Canvas chrome ──────────────────────────────────────────────

/**
 * A pill floating at the top of the canvas: the one place the canvas says
 * something about itself — the preview is on, a variant is being edited, the
 * next insert lands at a chosen spot.
 */
export function CanvasNotice({ icon: Icon, tone = 'ink', children, actions }: {
  icon?: LucideIcon;
  tone?: 'ink' | 'accent';
  children: ReactNode;
  actions?: ReactNode;
}) {
  return (
    <div className="pointer-events-none absolute inset-x-0 top-3 z-20 flex justify-center px-4">
      <div
        role="status"
        className={`pointer-events-auto flex min-w-0 max-w-full items-center gap-2 rounded-full py-1 pl-3 pr-1 text-xs shadow-[0_6px_24px_rgba(0,0,0,0.22)] ${
          tone === 'accent' ? 'bg-[var(--color-accent)] text-[var(--color-accent-foreground)]' : 'bg-[var(--color-ink)] text-[var(--color-ink-foreground)]'
        }`}
      >
        {Icon && <Icon className="h-3.5 w-3.5 shrink-0" />}
        <span className="min-w-0 truncate">{children}</span>
        {actions && <span className="flex shrink-0 items-center gap-0.5">{actions}</span>}
      </div>
    </div>
  );
}

/** A small action inside a `CanvasNotice`. */
export function CanvasNoticeButton({ onClick, children, title, icon: Icon }: { onClick: () => void; children?: ReactNode; title?: string; icon?: LucideIcon }) {
  return (
    <button
      type="button"
      onClick={onClick}
      title={title}
      aria-label={title}
      className="inline-flex h-7 items-center gap-1.5 rounded-full px-2.5 text-[11px] font-medium transition-colors hover:bg-[color-mix(in_srgb,currentColor_14%,transparent)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-current"
    >
      {Icon && <Icon className="h-3.5 w-3.5" />}
      {children}
    </button>
  );
}

// ── First-visit tips ───────────────────────────────────────────

/**
 * The handful of gestures that make a surface click, once.
 *
 * Shown in the canvas corner on the first visit to a kind of surface (per
 * browser); "Got it" puts it away for good, and the full shortcut sheet is
 * one click from it. Nothing here is needed to work — it only shortens the
 * way to working fast.
 */
export function CanvasTips({ storageKey, title, tips, onShowAll }: {
  storageKey: string;
  title: string;
  tips: Array<{ shortcut: Shortcut; label: string }>;
  onShowAll: () => void;
}) {
  const { t } = useTranslation();
  const key = `ncanvas.web.tips.${storageKey}`;
  const [visible, setVisible] = useState(() => {
    try { return window.localStorage.getItem(key) !== 'seen'; } catch { return false; }
  });
  if (!visible) return null;
  const dismiss = () => {
    try { window.localStorage.setItem(key, 'seen'); } catch { /* a browser without storage shows the tips again next time */ }
    setVisible(false);
  };
  return (
    <section
      aria-label={title}
      className="absolute bottom-4 left-4 z-20 w-[19rem] rounded-lg border border-[var(--color-border)] bg-[var(--color-bg)] p-4 text-[var(--color-fg)] shadow-[0_12px_40px_rgba(0,0,0,0.28)] animate-in fade-in-0 slide-in-from-bottom-2"
    >
      <div className="flex items-start justify-between gap-2">
        <p className="text-[13px] font-semibold">{title}</p>
        <button type="button" onClick={dismiss} className="-mr-1 -mt-1 rounded-[var(--radius-sm)] p-1 text-[var(--color-fg-muted)] hover:bg-[var(--color-bg-muted)] hover:text-[var(--color-fg)]" aria-label={t('common.close')}>
          <X className="h-3.5 w-3.5" />
        </button>
      </div>
      <ul className="mt-3 space-y-2">
        {tips.map((tip) => (
          <li key={tip.label} className="flex items-center justify-between gap-3 text-xs">
            <span className="min-w-0 text-[var(--color-fg-muted)]">{tip.label}</span>
            <ShortcutKeys shortcut={tip.shortcut} />
          </li>
        ))}
      </ul>
      <div className="mt-4 flex items-center justify-between">
        <button type="button" onClick={onShowAll} className="text-xs font-medium text-[var(--color-accent-text)] hover:underline">{t('web.shell.all_shortcuts')}</button>
        <Button size="xs" variant="primary" onClick={dismiss}>{t('web.shell.got_it')}</Button>
      </div>
    </section>
  );
}

// ── Panel state ────────────────────────────────────────────────

/**
 * Which tool's panel is open and whether the inspector is, answering to the
 * window the way every surface does.
 *
 * On a desktop both sit beside the canvas and stay where the author left
 * them. On a tablet or a phone they float over the canvas, one at a time,
 * start put away, and `dismiss` — a tap on the canvas — puts them away
 * again. Panels the window folded when it turned narrow come back when it is
 * wide again; a panel the author closed stays closed.
 */
export function useEditorPanels<K extends string>(initial: K | null) {
  const layout = useShellLayout();
  const compact = layout !== 'desktop';
  const [active, setActive] = useState<K | null>(initial);
  const [panelOpen, setPanelOpen] = useState(!compact && initial !== null);
  const [inspectorOpen, setInspector] = useState(!compact);
  const folded = useRef({ panel: compact && initial !== null, inspector: compact });
  // Read by the click handlers, which must not nest one state update in another's updater.
  const current = useRef({ active, panelOpen, inspectorOpen, compact });
  current.current = { active, panelOpen, inspectorOpen, compact };

  const wasCompact = useRef(compact);
  useEffect(() => {
    if (wasCompact.current === compact) return;
    wasCompact.current = compact;
    if (compact) {
      if (current.current.panelOpen) folded.current.panel = true;
      if (current.current.inspectorOpen) folded.current.inspector = true;
      setPanelOpen(false);
      setInspector(false);
      return;
    }
    if (folded.current.panel) { folded.current.panel = false; setPanelOpen(true); }
    if (folded.current.inspector) { folded.current.inspector = false; setInspector(true); }
  }, [compact]);

  /** A tool's key: open its panel, or fold it when it is the open one. */
  const toggle = useCallback((key: K) => {
    folded.current.panel = false;
    const next = current.current.active === key ? !current.current.panelOpen : true;
    setActive(key);
    setPanelOpen(next);
    if (next && current.current.compact) setInspector(false);
  }, []);

  /** Open a panel whatever its state — a "+" on the canvas opens the library. */
  const show = useCallback((key: K) => {
    folded.current.panel = false;
    setActive(key);
    setPanelOpen(true);
    if (current.current.compact) setInspector(false);
  }, []);

  const closePanel = useCallback(() => { folded.current.panel = false; setPanelOpen(false); }, []);

  const setInspectorOpen = useCallback((open: boolean) => {
    folded.current.inspector = false;
    setInspector(open);
    if (open && current.current.compact) setPanelOpen(false);
  }, []);

  /** A tap on the canvas: floating panels make room. Docked ones stay. */
  const dismiss = useCallback(() => {
    if (!current.current.compact) return;
    if (current.current.panelOpen) setPanelOpen(false);
    if (current.current.inspectorOpen) setInspector(false);
  }, []);

  /** After a choice in a floating panel (a layer, a field) the inspector takes over. */
  const handOff = useCallback((openInspector: boolean) => {
    if (!current.current.compact) return;
    setPanelOpen(false);
    if (openInspector) setInspector(true);
  }, []);

  return { active, panelOpen, toggle, show, closePanel, inspectorOpen, setInspectorOpen, setActive, compact, layout, dismiss, handOff };
}
