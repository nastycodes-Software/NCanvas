import { Blocks, ChevronDown, ChevronRight, EyeOff, LayoutTemplate, Link2, PanelBottomOpen, Plus, Unlink } from 'lucide-react';
import { Fragment, useCallback, useEffect, useMemo, useRef, useState, type KeyboardEvent } from 'react';

import type { HierarchyNode } from '../../lib/document/hierarchy';
import { DROP_INDICATOR } from '../layout/ImmersiveChrome';
import { PANEL_ROW } from './BuilderChrome';
import { useTranslation } from '@/i18n/I18nProvider';
import { registryLabel } from '../../lib/i18n';

export type DropPosition = 'before' | 'inside' | 'after';

interface LayerTreeProps {
  /** The rendered hierarchy — what the canvas draws, with ownership on every row. */
  nodes: HierarchyNode[];
  selectedId: string | null;
  /** Rendered ids of the selection's ancestors, so the path to it reads as such. */
  selectedChain?: string[];
  mode: 'design' | 'content';
  onSelect: (renderedId: string) => void;
  /** Design mode: a structural row was dropped on another row. */
  onDrop?: (renderedId: string, targetId: string, position: DropPosition) => void;
  /** Whether that drop would be accepted — the tree only draws indicators for drops that will land. */
  canDrop?: (renderedId: string, targetId: string, position: DropPosition) => boolean;
  /** Design mode: add something into an empty slot region. */
  onAddToSlot?: (renderedId: string) => void;
  onContextMenu?: (renderedId: string, event: React.MouseEvent) => void;
  /** Structure is shared while a variant is authored: nothing moves, nothing is dropped. */
  locked?: boolean;
  emptyLabel?: string;
}

/**
 * The hierarchy panel.
 *
 * One tree for both modes. It is the rendered document, so every node the
 * canvas can select has a row here — a Component's parts, the content placed
 * into its slots, nested instances. What differs per row is who owns it, and
 * the row says so: a part of a Component reads muted with a link mark, a slot
 * reads as a slot, page content reads plain. Content mode shows the same tree
 * pruned to the rows that carry content.
 */
export function LayerTree({
  nodes, selectedId, selectedChain = [], mode, onSelect, onDrop, canDrop, onAddToSlot, onContextMenu, locked = false,
  emptyLabel = 'No layers yet.',
}: LayerTreeProps) {
  const { t } = useTranslation();
  const within = useMemo(() => new Set(selectedChain.filter((id) => id !== selectedId)), [selectedChain, selectedId]);
  const [dragOver, setDragOver] = useState<{ id: string; position: DropPosition } | null>(null);
  const dragSource = useRef<string | null>(null);
  const treeRef = useRef<HTMLDivElement>(null);

  const handleDragStart = useCallback((event: React.DragEvent, renderedId: string) => {
    dragSource.current = renderedId;
    event.dataTransfer.effectAllowed = 'move';
    event.dataTransfer.setData('text/plain', renderedId);
  }, []);

  const handleDragOver = useCallback((event: React.DragEvent, target: HierarchyNode) => {
    const source = dragSource.current;
    if (!source || source === target.renderedId || !canDrop) return;
    event.preventDefault();
    event.stopPropagation();
    const rect = event.currentTarget.getBoundingClientRect();
    const ratio = (event.clientY - rect.top) / Math.max(1, rect.height);
    // The middle of a row means "inside" when the row can take children;
    // otherwise the nearer edge decides.
    const preferred: DropPosition = ratio < 0.25 ? 'before' : ratio > 0.75 ? 'after' : canDrop(source, target.renderedId, 'inside') ? 'inside' : ratio < 0.5 ? 'before' : 'after';
    const accepted = canDrop(source, target.renderedId, preferred);
    if (!accepted) {
      setDragOver(null);
      event.dataTransfer.dropEffect = 'none';
      return;
    }
    setDragOver({ id: target.renderedId, position: preferred });
    event.dataTransfer.dropEffect = 'move';
  }, [canDrop]);

  const handleDrop = useCallback((event: React.DragEvent, target: HierarchyNode) => {
    event.preventDefault();
    event.stopPropagation();
    const source = dragSource.current;
    const over = dragOver;
    dragSource.current = null;
    setDragOver(null);
    if (!source || !over || over.id !== target.renderedId || source === target.renderedId) return;
    onDrop?.(source, target.renderedId, over.position);
  }, [dragOver, onDrop]);

  const handleDragEnd = useCallback(() => {
    dragSource.current = null;
    setDragOver(null);
  }, []);

  // Arrow keys walk the visible rows like every tree does: up and down move,
  // right expands or steps in, left collapses or steps out.
  const handleKeyDown = useCallback((event: KeyboardEvent<HTMLDivElement>) => {
    if (!['ArrowUp', 'ArrowDown', 'ArrowLeft', 'ArrowRight', 'Home', 'End'].includes(event.key)) return;
    const rows = Array.from(treeRef.current?.querySelectorAll<HTMLElement>('[role="treeitem"]') ?? []);
    if (rows.length === 0) return;
    const current = rows.findIndex((row) => row.dataset.renderedId === selectedId);
    event.preventDefault();
    if (event.key === 'ArrowLeft' || event.key === 'ArrowRight') {
      const row = rows[current];
      if (!row) return;
      const expanded = row.getAttribute('aria-expanded');
      if (event.key === 'ArrowRight' && expanded === 'false') { row.querySelector<HTMLElement>('[data-toggle]')?.click(); return; }
      if (event.key === 'ArrowLeft' && expanded === 'true') { row.querySelector<HTMLElement>('[data-toggle]')?.click(); return; }
      if (event.key === 'ArrowLeft') {
        const level = Number(row.getAttribute('aria-level') ?? 1);
        for (let i = current - 1; i >= 0; i--) {
          if (Number(rows[i].getAttribute('aria-level') ?? 1) < level) { onSelect(rows[i].dataset.renderedId!); return; }
        }
      }
      if (event.key === 'ArrowRight' && rows[current + 1] && Number(rows[current + 1].getAttribute('aria-level') ?? 1) > Number(row.getAttribute('aria-level') ?? 1)) {
        onSelect(rows[current + 1].dataset.renderedId!);
      }
      return;
    }
    const next = event.key === 'Home' ? 0 : event.key === 'End' ? rows.length - 1 : event.key === 'ArrowUp' ? Math.max(0, current - 1) : Math.min(rows.length - 1, current + 1);
    const id = rows[next]?.dataset.renderedId;
    if (id) onSelect(id);
  }, [onSelect, selectedId]);

  if (nodes.length === 0) {
    return <p className="px-1 py-2 text-xs text-[var(--color-fg-muted)]">{emptyLabel}</p>;
  }

  return (
    <div ref={treeRef} role="tree" aria-label={mode === 'content' ? t('web.builder.content') : t('web.builder.layers')} className="space-y-px outline-none" tabIndex={-1} onKeyDown={handleKeyDown}>
      {nodes.map((node) => (
        <LayerRow
          key={node.renderedId}
          node={node}
          depth={0}
          mode={mode}
          locked={locked}
          selectedId={selectedId}
          within={within}
          dragOver={dragOver}
          onSelect={onSelect}
          onDragStart={handleDragStart}
          onDragOver={handleDragOver}
          onDragLeave={() => setDragOver(null)}
          onDrop={handleDrop}
          onDragEnd={handleDragEnd}
          onAddToSlot={onAddToSlot}
          onContextMenu={onContextMenu}
        />
      ))}
    </div>
  );
}

interface LayerRowProps {
  node: HierarchyNode;
  depth: number;
  mode: 'design' | 'content';
  locked: boolean;
  selectedId: string | null;
  within: Set<string>;
  dragOver: { id: string; position: DropPosition } | null;
  onSelect: (renderedId: string) => void;
  onDragStart: (event: React.DragEvent, renderedId: string) => void;
  onDragOver: (event: React.DragEvent, node: HierarchyNode) => void;
  onDragLeave: () => void;
  onDrop: (event: React.DragEvent, node: HierarchyNode) => void;
  onDragEnd: () => void;
  onAddToSlot?: (renderedId: string) => void;
  onContextMenu?: (renderedId: string, event: React.MouseEvent) => void;
}

/** Whether a row holds this document's own content somewhere below it. */
function holdsOwnContent(node: HierarchyNode): boolean {
  return node.children.some((child) => child.ownership !== 'master' || holdsOwnContent(child));
}

function containsId(node: HierarchyNode, id: string): boolean {
  return node.renderedId === id || node.children.some((child) => containsId(child, id));
}

function LayerRow({
  node, depth, mode, locked, selectedId, within, dragOver,
  onSelect, onDragStart, onDragOver, onDragLeave, onDrop, onDragEnd, onAddToSlot, onContextMenu,
}: LayerRowProps) {
  // A Component instance opens only when something of this document lives in
  // it — its parts alone are structure to look at, not to work in. A vector's
  // paths are drawing, not structure, so an SVG stays folded too.
  const { t } = useTranslation();
  const [expanded, setExpanded] = useState(() => mode === 'content'
    || (node.kind === 'component' ? holdsOwnContent(node) : String(node.node.props.tag ?? '') !== 'svg'));
  const hasChildren = node.children.length > 0;
  const isSelected = selectedId === node.renderedId;
  const isWithin = within.has(node.renderedId);
  const rowRef = useRef<HTMLDivElement>(null);
  const master = node.ownership === 'master';
  const draggable = mode === 'design' && node.structural && !locked;
  const hiddenEverywhere = node.hiddenOn.length === 3;

  useEffect(() => {
    if (selectedId && !isSelected && containsId(node, selectedId)) setExpanded(true);
  }, [node, selectedId, isSelected]);

  // A selection made on the canvas or in the breadcrumb is brought into view
  // here, so the tree never has to be searched for what was just clicked.
  useEffect(() => {
    if (isSelected) rowRef.current?.scrollIntoView({ block: 'nearest' });
  }, [isSelected]);

  const over = dragOver?.id === node.renderedId ? dragOver.position : null;
  const title = master
    ? t('web.builder.label_part_component_values', { label: node.label, value: node.overridden ? 'instance (changed)' : 'instance' })
    : node.kind === 'slot'
      ? t('web.builder.label_slot_content_placed', { label: node.label })
      : node.badge ? `${node.label} · ${registryLabel(t, node.badge)}` : node.label;

  return (
    <Fragment>
      <div
        ref={rowRef}
        role="treeitem"
        aria-level={depth + 1}
        aria-selected={isSelected}
        aria-expanded={hasChildren ? expanded : undefined}
        data-rendered-id={node.renderedId}
        className={`${PANEL_ROW.base} ${
          isSelected ? PANEL_ROW.selected : isWithin ? PANEL_ROW.within : PANEL_ROW.idle
        } ${over === 'inside' ? DROP_INDICATOR.inside : ''} ${over === 'before' ? DROP_INDICATOR.before : ''} ${over === 'after' ? DROP_INDICATOR.after : ''}`}
        style={{ paddingLeft: `${depth * 12 + 4}px` }}
        draggable={draggable}
        onDragStart={draggable ? (event) => onDragStart(event, node.renderedId) : undefined}
        onDragOver={(event) => onDragOver(event, node)}
        onDragLeave={onDragLeave}
        onDrop={(event) => onDrop(event, node)}
        onDragEnd={onDragEnd}
        onContextMenu={onContextMenu ? (event) => { event.preventDefault(); onContextMenu(node.renderedId, event); } : undefined}
        title={title}
      >
        <button
          type="button"
          data-toggle
          tabIndex={-1}
          className="flex h-4 w-4 shrink-0 items-center justify-center rounded text-[var(--color-fg-muted)] hover:text-[var(--color-fg)]"
          onClick={(event) => { event.stopPropagation(); if (hasChildren) setExpanded((value) => !value); }}
          aria-label={expanded ? t('common.collapse') : t('common.expand')}
          aria-hidden={!hasChildren}
        >
          {hasChildren && (expanded ? <ChevronDown className="h-3 w-3" /> : <ChevronRight className="h-3 w-3" />)}
        </button>
        <button
          type="button"
          tabIndex={-1}
          onClick={() => onSelect(node.renderedId)}
          // Enter and Shift+Enter walk the hierarchy (handled by the surface);
          // the button must not re-select its own row on top of that.
          onKeyDown={(event) => { if (event.key === 'Enter') event.preventDefault(); }}
          className={`flex h-full min-w-0 flex-1 items-center gap-1.5 text-left ${master && !isSelected ? 'text-[var(--color-fg-muted)]' : ''}`}
        >
          <RowIcon node={node} />
          {/* An editor recognises a text by its words, a designer by its role;
              the row leads with what the mode's reader looks for. */}
          {mode === 'content' && node.text && !node.node.name ? (
            <span className={`min-w-0 truncate ${hiddenEverywhere ? 'line-through opacity-60' : ''}`}>
              {node.text}
              <span className="ml-1.5 text-2xs text-[var(--color-fg-muted)]">{node.label}</span>
            </span>
          ) : (
            <span className={`min-w-0 truncate ${hiddenEverywhere ? 'line-through opacity-60' : ''}`}>
              {node.label}
              {node.text && mode === 'design' && <span className="ml-1.5 text-2xs text-[var(--color-fg-muted)]">{node.text}</span>}
            </span>
          )}
          {/* A Component's icon says what it is; the word is for what is not ordinary. */}
          {node.badge && node.kind !== 'element' && (node.kind !== 'component' || node.unavailable) && (
            <span className={`shrink-0 mono-label rounded-sm px-1 py-px ${node.unavailable ? 'bg-[var(--color-danger)]/10 text-[var(--color-danger)]' : 'bg-[var(--color-bg-muted)] text-[var(--color-fg-muted)]'}`}>
              {registryLabel(t, node.badge)}
            </span>
          )}
          {node.kind === 'slot' && !hasChildren && mode === 'design' && (
            <span className="shrink-0 text-2xs italic text-[var(--color-fg-muted)]">empty</span>
          )}
        </button>
        <span className="flex shrink-0 items-center gap-1 pr-1 text-[var(--color-fg-muted)]">
          {node.overridden && <span className="h-1.5 w-1.5 rounded-full bg-[var(--color-accent)]" title={t('web.builder.changed_instance')} />}
          {/* Ownership matters to a designer moving structure; an editor sees content, not parts. */}
          {master && mode === 'design' && <Link2 className="h-3 w-3 opacity-60" aria-label={t('web.builder.part_component')} />}
          {node.origin === 'template' && <LayoutTemplate className="h-3 w-3 opacity-60" aria-label={t('web.builder.from_page_template')} />}
          {node.origin === 'detached' && <Unlink className="h-3 w-3 opacity-60" aria-label={t('web.builder.detached_page_template')} />}
          {hiddenEverywhere ? <EyeOff className="h-3 w-3" aria-label={t('web.builder.hidden_every_device')} /> : node.hiddenOn.length > 0 && (
            <EyeOff className="h-3 w-3 opacity-50" aria-label={t('web.builder.hidden_join', { join: node.hiddenOn.join(', ') })} />
          )}
          {node.kind === 'slot' && !hasChildren && mode === 'design' && onAddToSlot && (
            <button
              type="button"
              tabIndex={-1}
              className="flex h-4 w-4 items-center justify-center rounded text-[var(--color-accent-text)] hover:bg-[var(--color-accent)]/10"
              title={t('web.builder.add_label', { label: node.label })}
              aria-label={t('web.builder.add_label', { label: node.label })}
              onClick={(event) => { event.stopPropagation(); onAddToSlot(node.renderedId); }}
            >
              <Plus className="h-3 w-3" />
            </button>
          )}
        </span>
      </div>
      {expanded && node.children.map((child) => (
        <LayerRow
          key={child.renderedId}
          node={child}
          depth={depth + 1}
          mode={mode}
          locked={locked}
          selectedId={selectedId}
          within={within}
          dragOver={dragOver}
          onSelect={onSelect}
          onDragStart={onDragStart}
          onDragOver={onDragOver}
          onDragLeave={onDragLeave}
          onDrop={onDrop}
          onDragEnd={onDragEnd}
          onAddToSlot={onAddToSlot}
          onContextMenu={onContextMenu}
        />
      ))}
    </Fragment>
  );
}

function RowIcon({ node }: { node: HierarchyNode }) {
  if (node.kind === 'component') return <Blocks className={`h-3 w-3 shrink-0 ${node.unavailable ? 'text-[var(--color-danger)]' : 'text-[var(--color-accent-text)]'}`} />;
  if (node.kind === 'slot') return <PanelBottomOpen className="h-3 w-3 shrink-0 text-[var(--color-accent-text)]" />;
  if (node.kind === 'placeholder') return <LayoutTemplate className="h-3 w-3 shrink-0 text-[var(--color-accent-text)]" />;
  return null;
}
