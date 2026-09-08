import { useEffect, useMemo, useRef, useState } from 'react';
import { Blocks, ChevronRight, LayoutTemplate, Lock, Plus } from 'lucide-react';
import type { WebComponent } from '../../lib/webApi';
import { UNCATEGORIZED, splitCategory } from '../../lib/componentFilters';
import type { DocumentNode, PageDocument } from '../../lib/document/types';
import { BUILDER_CHROME, BuilderEmptyState, LIBRARY_ENTRY, PanelSearch } from './BuilderChrome';
import { useTranslation } from '@/i18n/I18nProvider';

/**
 * A preview draws the Component at desktop width and scales it into the panel;
 * its height follows the rendered document within these bounds.
 */
const PREVIEW_VIEWPORT = 1280;
const PREVIEW_MIN_HEIGHT = 160;
const PREVIEW_MAX_HEIGHT = 960;
/** A grid tile's preview height, as a share of its width. */
const TILE_RATIO = 0.62;

interface LibraryGroup {
  name: string;
  /** Whether the document already places a Component of this group. */
  inUse: boolean;
  kinds: Array<{ name: string | null; items: WebComponent[] }>;
  count: number;
}

/** Every Component id a document places, at its top level and inside slots. */
export function placedComponentIds(document: PageDocument | null): Set<string> {
  const found = new Set<string>();
  const visit = (node: DocumentNode) => {
    if (node.type === 'component_instance' && typeof node.props.component_id === 'string') found.add(node.props.component_id);
    node.children.forEach(visit);
    const slots = node.props.slots;
    if (slots && typeof slots === 'object') {
      for (const list of Object.values(slots as Record<string, unknown>)) {
        if (Array.isArray(list)) (list as DocumentNode[]).forEach(visit);
      }
    }
  };
  if (document) visit(document.root);
  return found;
}

/** An explicit place in the library (`metadata.order`), when the author gave one. */
function libraryOrder(component: WebComponent): number {
  const order = component.metadata?.order;
  return typeof order === 'number' && Number.isFinite(order) ? order : Number.POSITIVE_INFINITY;
}

function byLibraryOrder(a: WebComponent, b: WebComponent): number {
  return libraryOrder(a) - libraryOrder(b) || a.name.localeCompare(b.name);
}

/**
 * The one Component library.
 *
 * Components are grouped by what they *are* — their `category` — and nothing
 * else. Grouping by where a Component came from would put the library that
 * happens to supply the built-ins in front of authors, who have no use for that
 * distinction: a Navbar is navigation whoever wrote it. Provenance is still
 * legible per row, as the lock that marks a protected master.
 *
 * A category reads `Family / Kind` (`Kleine Welt / Sections`): the family is
 * the group, the kind a sub-heading inside it. The groups the document already
 * builds with come first and open — those are the blocks this page is made of
 * — and every other group waits folded under its name, so a library of a
 * hundred Components still opens on the dozen that matter here. A search looks
 * through everything and opens what it finds.
 *
 * Every entry shows the Component as the production renderer draws it, in the
 * theme the artifact uses, so choosing a block is looking at it rather than
 * reading its name.
 */
export function ReusableComponentPalette({ components, onInsert, onDragStart, contentPlaceholder, placedIds, previewUrl }: {
  components: WebComponent[];
  onInsert: (component: WebComponent) => void;
  /** Dropping places a Component exactly where the indicator shows, like an Element. */
  onDragStart: (event: React.DragEvent, component: WebComponent) => void;
  /**
   * The Page Template's Content placeholder, offered alongside the Components a
   * template is built from. Absent in every other Builder.
   */
  contentPlaceholder?: {
    /** False once the template already marks its one content position. */
    available: boolean;
    onInsert: () => void;
    onDragStart: (event: React.DragEvent) => void;
  };
  /** Components the document already places — their groups open first. */
  placedIds?: Set<string>;
  /** The rendered Component for an entry's preview, or null for none. */
  previewUrl?: (component: WebComponent) => string | null;
}) {
  const { t } = useTranslation();
  const [query, setQuery] = useState('');
  // Which groups the author opened or closed; groups in use start open.
  const [toggled, setToggled] = useState<Record<string, boolean>>({});

  const groups = useMemo<{ list: LibraryGroup[]; total: number }>(() => {
    const needle = query.trim().toLowerCase();
    const matches = needle
      ? components.filter((component) =>
          `${component.name} ${component.identifier} ${component.category ?? ''} ${component.description ?? ''} ${(component.metadata?.keywords as string[] | undefined)?.join(' ') ?? ''}`
            .toLowerCase()
            .includes(needle),
        )
      : components;

    const families = new Map<string, Map<string | null, WebComponent[]>>();
    for (const component of matches) {
      const { family, kind } = splitCategory(component.category);
      const kinds = families.get(family) ?? new Map<string | null, WebComponent[]>();
      kinds.set(kind, [...(kinds.get(kind) ?? []), component]);
      families.set(family, kinds);
    }

    const list: LibraryGroup[] = [...families.entries()].map(([name, kinds]) => {
      // Kinds follow the order the author gave their blocks (the kind holding
      // the first-ordered block comes first), then their names; blocks without
      // a kind lead.
      const ordered = [...kinds.entries()]
        .map(([kind, items]) => ({ name: kind, items: [...items].sort(byLibraryOrder) }))
        .sort((a, b) => {
          if (a.name === null || b.name === null) return a.name === null ? -1 : 1;
          return libraryOrder(a.items[0]) - libraryOrder(b.items[0]) || a.name.localeCompare(b.name);
        });
      const count = ordered.reduce((sum, kind) => sum + kind.items.length, 0);
      const inUse = ordered.some((kind) => kind.items.some((item) => placedIds?.has(item.id)));
      return { name, inUse, kinds: ordered, count };
    });

    // What this document is built from first, then the rest by name, and the
    // catch-all last so a named group is never buried under the components
    // that simply have no category yet.
    list.sort((a, b) =>
      Number(b.inUse) - Number(a.inUse)
      || (a.name === UNCATEGORIZED ? 1 : b.name === UNCATEGORIZED ? -1 : a.name.localeCompare(b.name)),
    );

    return { list, total: matches.length };
  }, [components, placedIds, query]);

  const searching = query.trim() !== '';
  const isOpen = (group: LibraryGroup) => searching || (toggled[group.name] ?? group.inUse);
  const toggle = (group: LibraryGroup) => setToggled((state) => ({ ...state, [group.name]: !isOpen(group) }));

  const showPlaceholder = !!contentPlaceholder && (!searching || 'content page content'.includes(query.trim().toLowerCase()));

  return (
    <div className="@container space-y-2">
      <PanelSearch value={query} onChange={setQuery} placeholder={t('web.components.find_component')} label={t('web.components.search_components')} />

      {showPlaceholder && (
        <div className="space-y-1">
          <div className="flex items-center justify-between pt-1">
            <h4 className={BUILDER_CHROME.sectionLabel}>{t('web.builder.artifact.page_template')}</h4>
            <span className="text-2xs tabular-nums text-[var(--color-fg-muted)]">1</span>
          </div>
          <button
            type="button"
            draggable={contentPlaceholder.available}
            disabled={!contentPlaceholder.available}
            onDragStart={contentPlaceholder.onDragStart}
            onClick={contentPlaceholder.onInsert}
            title={contentPlaceholder.available
              ? t('web.components.content_marks_where_pages')
              : t('web.components.page_template_already_marks')}
            className={`${LIBRARY_ENTRY} !border-dashed !border-[var(--color-border)] hover:!border-[var(--color-accent)]`}
          >
            <LayoutTemplate className="h-3.5 w-3.5 shrink-0 text-[var(--color-accent-text)]" />
            <span className="min-w-0 flex-1">
              <span className="block truncate font-medium">{t('web.components.content')}</span>
              <span className="block truncate text-2xs text-[var(--color-fg-muted)]">{t('web.components.where_pages_content_goes')}</span>
            </span>
            {contentPlaceholder.available && <Plus className="h-3 w-3 text-[var(--color-accent-text)] opacity-40 group-hover:opacity-100" />}
          </button>
        </div>
      )}

      {groups.list.map((group) => {
        const open = isOpen(group);
        return (
          <section key={group.name} className="space-y-1.5">
            <button
              type="button"
              onClick={() => toggle(group)}
              aria-expanded={open}
              title={group.inUse ? t('web.components.group_used_on_this', { name: group.name }) : undefined}
              className="flex h-7 w-full items-center gap-1.5 rounded-[var(--radius-sm)] px-1 text-left text-xs font-medium text-[var(--color-fg)] transition-colors hover:bg-[var(--color-bg-muted)]"
            >
              <ChevronRight className={`h-3 w-3 shrink-0 text-[var(--color-fg-muted)] transition-transform ${open ? 'rotate-90' : ''}`} />
              <span className="min-w-0 flex-1 truncate">{group.name}</span>
              {group.inUse && <span className="h-1.5 w-1.5 shrink-0 rounded-full bg-[var(--color-accent)]" aria-hidden="true" />}
              <span className="text-2xs tabular-nums text-[var(--color-fg-muted)]">{group.count}</span>
            </button>
            {open && group.kinds.map((kind) => (
              <div key={kind.name ?? ''} className="space-y-1.5">
                {kind.name && group.kinds.length > 1 && <h4 className={`${BUILDER_CHROME.sectionLabel} px-1 pt-0.5`}>{kind.name}</h4>}
                {/* More columns as the panel is dragged wider; every preview stays readable. */}
                <div className="grid items-start gap-2 @sm:grid-cols-2">
                  {kind.items.map((component) => (
                    <ComponentEntry
                      key={component.id}
                      component={component}
                      previewUrl={previewUrl?.(component) ?? null}
                      tile
                      onInsert={onInsert}
                      onDragStart={onDragStart}
                    />
                  ))}
                </div>
              </div>
            ))}
          </section>
        );
      })}

      {groups.total === 0 && !showPlaceholder && (
        components.length === 0
          ? <BuilderEmptyState compact title={t('web.components.no_components')} description={t('web.components.create_component_before_composing')} />
          : <BuilderEmptyState compact title={t('web.components.no_matching_component')} description={t('web.components.try_another_name_identifier')} />
      )}
    </div>
  );
}

/** One Component in the library: its preview, its name, and the add affordance. */
function ComponentEntry({ component, previewUrl, tile = false, onInsert, onDragStart }: {
  component: WebComponent;
  previewUrl: string | null;
  /** One tile of a grid: every preview the same height, so the grid reads as rows. */
  tile?: boolean;
  onInsert: (component: WebComponent) => void;
  onDragStart: (event: React.DragEvent, component: WebComponent) => void;
}) {
  const { t } = useTranslation();
  return (
    <button
      type="button"
      draggable
      onDragStart={(event) => onDragStart(event, component)}
      onClick={() => onInsert(component)}
      title={
        component.metadata?.built_in
          ? t('web.components.name_protected_master_click', { name: component.name })
          : t('web.components.name_click_add_drag', { name: component.name })
      }
      className="group flex w-full cursor-grab flex-col overflow-hidden rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-bg)] text-left text-2xs transition-colors hover:border-[var(--color-accent)] hover:bg-[var(--color-bg-muted)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-accent)] active:cursor-grabbing"
    >
      <ComponentPreview url={previewUrl} tile={tile} />
      <span className="flex w-full items-center gap-2 px-2 py-1.5">
        <span className="min-w-0 flex-1 truncate font-medium text-[var(--color-fg)]">{component.name}</span>
        {component.metadata?.built_in ? (
          <Lock className="h-2.5 w-2.5 shrink-0 text-[var(--color-fg-muted)]" aria-label={t('web.components.protected_master')} />
        ) : null}
        <Plus className="h-3 w-3 shrink-0 text-[var(--color-accent-text)] opacity-40 group-hover:opacity-100" />
      </span>
    </button>
  );
}

/**
 * The Component as the production renderer draws it, scaled into the entry.
 *
 * The frame is only requested once the entry scrolls near the panel's view,
 * so a long library costs nothing until it is looked at; once drawn it stays.
 * Scripts do not run in the frame — a preview is a still, not a page — and
 * the frame takes no pointer input, so the entry stays one click to add and
 * one drag to place.
 */
export function ComponentPreview({ url, tile = false }: { url: string | null; tile?: boolean }) {
  const box = useRef<HTMLSpanElement>(null);
  const [near, setNear] = useState(false);
  const [state, setState] = useState<'loading' | 'ready' | 'failed'>('loading');
  const [innerHeight, setInnerHeight] = useState(PREVIEW_MIN_HEIGHT);
  const [width, setWidth] = useState(0);

  useEffect(() => {
    const element = box.current;
    if (!element) return;
    setWidth(element.clientWidth);
    const resize = typeof ResizeObserver === 'undefined' ? null : new ResizeObserver(() => setWidth(element.clientWidth));
    resize?.observe(element);
    if (typeof IntersectionObserver === 'undefined') {
      setNear(true);
      return () => resize?.disconnect();
    }
    const observer = new IntersectionObserver((entries) => {
      if (entries.some((entry) => entry.isIntersecting)) {
        setNear(true);
        observer.disconnect();
      }
    }, { rootMargin: '320px 0px' });
    observer.observe(element);
    return () => { observer.disconnect(); resize?.disconnect(); };
  }, []);

  const scale = width > 0 ? width / PREVIEW_VIEWPORT : 0;
  const onLoad = (event: React.SyntheticEvent<HTMLIFrameElement>) => {
    try {
      const frameDocument = event.currentTarget.contentDocument;
      if (!frameDocument || !frameDocument.body || frameDocument.contentType !== 'text/html') throw new Error('not a page');
      const height = Math.max(frameDocument.documentElement.scrollHeight, frameDocument.body.scrollHeight);
      setInnerHeight(Math.min(PREVIEW_MAX_HEIGHT, Math.max(PREVIEW_MIN_HEIGHT, height)));
      setState('ready');
    } catch {
      setState('failed');
    }
  };

  return (
    <span
      ref={box}
      aria-hidden="true"
      className="relative block w-full overflow-hidden border-b border-[var(--color-border)] bg-[var(--color-bg-subtle)]"
      /* Before the box is measured: the height a 256px panel gives the minimum. */
      // A tile shows the top of the block at one height for all; a list entry the whole block.
      style={{ height: tile ? (width > 0 ? Math.round(width * TILE_RATIO) : 120) : scale > 0 ? Math.round(innerHeight * scale) : Math.round(PREVIEW_MIN_HEIGHT * 0.18) }}
    >
      {url && near && state !== 'failed' && scale > 0 && (
        <iframe
          src={url}
          title=""
          tabIndex={-1}
          sandbox="allow-same-origin"
          loading="lazy"
          onLoad={onLoad}
          onError={() => setState('failed')}
          className="pointer-events-none absolute left-0 top-0 origin-top-left border-0 bg-white transition-opacity duration-300"
          style={{ width: PREVIEW_VIEWPORT, height: innerHeight, transform: `scale(${scale})`, opacity: state === 'ready' ? 1 : 0 }}
        />
      )}
      {state !== 'ready' && (
        <span className="absolute inset-0 flex items-center justify-center">
          <Blocks className={`h-4 w-4 text-[var(--color-fg-muted)] ${state === 'loading' && url && near ? 'animate-pulse' : 'opacity-50'}`} />
        </span>
      )}
    </span>
  );
}
