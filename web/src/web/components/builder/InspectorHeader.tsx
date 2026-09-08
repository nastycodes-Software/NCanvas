import { Fragment, type ReactNode } from 'react';
import { ArrowDown, ArrowUp, Blocks, Box, ChevronRight, CornerLeftUp, Copy, FileText, LayoutTemplate, MoreHorizontal, PanelBottomOpen, Trash2 } from 'lucide-react';

import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
  DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuSeparator, DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';

import { ShellTooltip, ShortcutKeys } from '../shell/EditorShell';
import { useTranslation } from '@/i18n/I18nProvider';

/** What kind of thing the header stands for — decides the icon, nothing else. */
export type InspectorSubject = 'element' | 'component' | 'slot' | 'placeholder' | 'artifact' | 'template' | 'generic';

const SUBJECT_ICONS: Record<InspectorSubject, typeof Box> = {
  element: Box,
  component: Blocks,
  slot: PanelBottomOpen,
  placeholder: LayoutTemplate,
  template: LayoutTemplate,
  artifact: FileText,
  generic: Box,
};

/** One step of the way from the document to the selection. */
export interface InspectorPathStep {
  id: string | null;
  label: string;
}

export interface InspectorHeaderProps {
  subject: InspectorSubject;
  /** What it is, and where: "Text · part of Hero", "Component", "Field · Step 1". */
  eyebrow: string;
  /** Its name. With `onRename`, the name is an editable field. */
  name: string;
  onRename?: (name: string) => void;
  /** What the name field shows while empty — what the thing is called by default. */
  namePlaceholder?: string;
  /** One line under the name: provenance, an inherited state, a hint. */
  note?: ReactNode;
  /** Icon actions beside the name — move, duplicate, delete. */
  actions?: ReactNode;
  /** A labelled action the note leads to, e.g. "Edit Hero". */
  primaryAction?: ReactNode;
  tone?: 'default' | 'accent';
  /**
   * The ancestors, outermost first, each one click away — so going up never
   * means hunting for a parent on the canvas.
   */
  path?: InspectorPathStep[];
  onPathSelect?: (id: string) => void;
}

/**
 * The top of every inspector.
 *
 * Whatever is selected — a page element, a Component instance, a part inside
 * one, a form field, the artifact itself — the panel opens the same way:
 * where it sits, what it is called, what it is, where its values come from,
 * and what can be done with it. The sections below differ; this does not.
 */
export function InspectorHeader({ subject, eyebrow, name, onRename, namePlaceholder, note, actions, primaryAction, tone = 'default', path, onPathSelect }: InspectorHeaderProps) {
  const { t } = useTranslation();
  const Icon = SUBJECT_ICONS[subject];
  // A long path keeps its two ends: where it starts and what holds the selection.
  const steps = path && path.length > 3 ? [path[0], null, ...path.slice(-2)] : path ?? [];
  return (
    <>
      <div className="sticky top-0 z-10 flex h-12 items-center gap-2 border-b border-[var(--color-border)] bg-[var(--color-bg)] pl-4 pr-2">
        <span className={`flex size-7 shrink-0 items-center justify-center rounded-[var(--radius-md)] ${tone === 'accent' ? 'bg-[var(--color-accent-subtle)] text-[var(--color-accent-text)]' : 'bg-[var(--color-bg-muted)] text-[var(--color-fg)]'}`}>
          <Icon className="h-3.5 w-3.5" />
        </span>
        <div className="min-w-0 flex-1">
          {onRename ? (
            <Input
              aria-label={t('common.name')}
              value={name}
              placeholder={namePlaceholder}
              title={t('web.builder.rename_hint')}
              onChange={(event) => onRename(event.target.value)}
              className="-ml-1.5 h-7 w-[calc(100%+0.375rem)] rounded-[var(--radius-sm)] border-transparent bg-transparent px-1.5 text-[13px] font-medium shadow-none placeholder:text-[var(--color-fg)] hover:border-[var(--color-border-subtle)] focus-visible:border-[var(--color-border)] focus-visible:ring-0"
            />
          ) : (
            <h3 className="truncate text-[13px] font-medium text-[var(--color-fg)]" title={name || namePlaceholder}>{name || namePlaceholder}</h3>
          )}
        </div>
        {actions && <div className="flex shrink-0 items-center">{actions}</div>}
      </div>
      <div className="border-b border-[var(--color-border)] px-4 py-2.5">
      {steps.length > 0 && (
        <nav className="-ml-1 mb-1 flex min-w-0 items-center gap-0.5 text-[11px] text-[var(--color-fg-muted)]" aria-label={t('web.builder.selection_path')}>
          {steps.map((step, index) => (
            <Fragment key={step ? `${step.id ?? 'root'}:${index}` : `gap:${index}`}>
              {index > 0 && <ChevronRight className="h-3 w-3 shrink-0 opacity-60" aria-hidden="true" />}
              {step === null ? (
                <span className="shrink-0 px-0.5" aria-hidden="true">…</span>
              ) : (
                <button
                  type="button"
                  disabled={step.id === null || !onPathSelect}
                  onClick={() => step.id !== null && onPathSelect?.(step.id)}
                  className="min-w-0 max-w-[7.5rem] truncate rounded-[var(--radius-sm)] px-1 py-0.5 transition-colors enabled:hover:bg-[var(--color-bg-muted)] enabled:hover:text-[var(--color-fg)] disabled:cursor-default"
                  title={step.label}
                >
                  {step.label}
                </button>
              )}
            </Fragment>
          ))}
        </nav>
      )}
      <p className="truncate text-xs text-[var(--color-fg-muted)]" title={eyebrow}>{eyebrow}</p>
      {(note || primaryAction) && (
        <div className={`mt-1.5 text-xs leading-relaxed ${tone === 'accent' ? 'rounded-[var(--radius-md)] bg-[var(--color-accent-subtle)] px-2.5 py-2 text-[var(--color-fg)]' : 'text-[var(--color-fg-muted)]'}`}>
          {note && <p>{note}</p>}
          {primaryAction && <div className={note ? 'mt-1.5' : ''}>{primaryAction}</div>}
        </div>
      )}
      </div>
    </>
  );
}

// ── Node actions ────────────────────────────────────────────

/** One structural action, as the header, the context menu, the canvas and the keyboard see it. */
export interface NodeAction {
  key: 'parent' | 'up' | 'down' | 'duplicate' | 'delete' | 'copy' | 'paste' | 'reset' | 'detach' | 'detachTemplate' | 'editComponent' | 'insertAfter';
  label: string;
  /** A chord as `components/shell/keys` writes it — `mod+d`, `delete`. */
  shortcut?: string;
  disabled?: boolean;
  /** Set when the action is offered but withheld, so the menu can say why. */
  reason?: string;
  destructive?: boolean;
  run: () => void;
}

const ICONS: Partial<Record<NodeAction['key'], typeof Box>> = {
  parent: CornerLeftUp, duplicate: Copy, delete: Trash2,
};

/** The header's icon row: the frequent actions inline, the rest — moving included — behind "more". */
export function NodeActionButtons({ actions }: { actions: NodeAction[] }) {
  const { t } = useTranslation();
  const inline = actions.filter((action) => ICONS[action.key]);
  const more = actions.filter((action) => !ICONS[action.key]);
  return (
    <>
      {inline.map((action) => {
        const Icon = ICONS[action.key]!;
        return (
          <ShellTooltip key={action.key} label={action.disabled && action.reason ? action.reason : action.label} shortcut={action.disabled ? undefined : action.shortcut}>
            <span className="inline-flex">
              <Button
                variant="ghost"
                size="icon-xs"
                className={`!rounded-[var(--radius-sm)] ${action.destructive ? 'hover:!bg-[var(--color-error-subtle)] hover:!text-[var(--color-danger)]' : ''}`}
                disabled={action.disabled}
                aria-label={action.label}
                onClick={action.run}
              >
                <Icon className="h-3.5 w-3.5" />
              </Button>
            </span>
          </ShellTooltip>
        );
      })}
      {more.length > 0 && (
        <DropdownMenu>
          <DropdownMenuTrigger asChild>
            <Button variant="ghost" size="icon-xs" className="!rounded-[var(--radius-sm)]" title={t('common.more')} aria-label={t('web.builder.more_actions')}>
              <MoreHorizontal className="h-3.5 w-3.5" />
            </Button>
          </DropdownMenuTrigger>
          <DropdownMenuContent align="end" className="min-w-56">
            {more.map((action, index) => {
              const ItemIcon = action.key === 'up' ? ArrowUp : action.key === 'down' ? ArrowDown : null;
              return (
                <div key={action.key}>
                  {index > 0 && action.destructive && !more[index - 1].destructive && <DropdownMenuSeparator />}
                  <DropdownMenuItem
                    disabled={action.disabled}
                    destructive={action.destructive}
                    className="text-xs"
                    onSelect={action.run}
                    title={action.disabled ? action.reason : undefined}
                  >
                    {ItemIcon ? <ItemIcon className="h-3.5 w-3.5" /> : <span className="w-3.5" />}
                    {action.label}
                    {action.shortcut && <span className="ml-auto pl-3"><ShortcutKeys shortcut={action.shortcut} /></span>}
                  </DropdownMenuItem>
                </div>
              );
            })}
          </DropdownMenuContent>
        </DropdownMenu>
      )}
    </>
  );
}
