/**
 * The hierarchy the author works in — one tree for the canvas, Layers, the
 * breadcrumb and the inspector.
 *
 * The canvas renders the *effective* document: every Component instance is
 * expanded, slot content is placed into its slot, and nested instances are
 * expanded again. Layers used to show the *authored* document instead, where an
 * instance is a leaf and slot content hides in a prop — so a node selected on
 * the canvas often had no row, and a slot could not be filled from the tree,
 * the library or a drop. This module builds the tree the author sees, says
 * for every node who owns it, and turns structural gestures (insert, move,
 * remove, duplicate) aimed at rendered nodes into new documents, wherever the
 * node is actually stored.
 *
 * Ownership is the one fact everything here follows from:
 *
 * - `document`: the node is authored in this document — free to edit.
 * - `slot`: the node is this document's content placed into an instance's slot
 *   — free to edit and move within the slot, stored on the instance.
 * - `master`: the node belongs to a Component master and appears here through
 *   an instance — values may be overridden, structure never changes here.
 */

import type { ComponentSlot, WebComponent } from '../webApi';
import { isOverridden, type OverrideMap } from './componentAuthoring';
import { duplicateWithFreshIds, findNode, pathTo } from './operations';
import { authoredNode, slotNodes, type CanvasAnnotation, type SelectionIndex } from './selection';
import { DEVICES, TEMPLATE_CONTENT_TYPE, type Device, type DocumentNode, type PageDocument } from './types';
import type { RenderedOrigin } from './componentResolver';

export type Ownership = 'document' | 'slot' | 'master';

export type HierarchyKind = 'element' | 'component' | 'slot' | 'placeholder' | 'node';

export interface HierarchyNode {
  /** The id the canvas draws — what selection uses. */
  renderedId: string;
  /** The rendered node, as the author sees it. */
  node: DocumentNode;
  label: string;
  /** The words the node shows, when it is a text — how an editor recognises it. */
  text: string | null;
  badge: string | null;
  kind: HierarchyKind;
  ownership: Ownership;
  /** Rendered id of the instance this node belongs to, for slot and master ownership. */
  ownerId: string | null;
  /** For a slot region: which slot of the owning Component it is. */
  slot: { id: string; name: string } | null;
  /** Whether Content mode may select it. */
  editable: boolean;
  /** Whether it can be moved, duplicated or removed where it is. */
  structural: boolean;
  /** For a master part: whether the owning instance changed anything on it. */
  overridden: boolean;
  hiddenOn: Device[];
  /** For a page node: its relationship with the Page Template it came from. */
  origin: 'template' | 'detached' | null;
  /** An instance whose Component could not be resolved. */
  unavailable: boolean;
  children: HierarchyNode[];
}

export interface HierarchyOptions {
  /** Slot regions the document itself declares — a Component's own slots in its Studio. */
  documentSlots?: ComponentSlot[];
}

interface OwnerFacts {
  instance: DocumentNode;
  component: WebComponent | null;
  overrides: OverrideMap;
}

const ownerCache = new WeakMap<SelectionIndex, Map<string, OwnerFacts | null>>();

/** The authored instance behind a rendered instance id, with its Component and overrides. */
function ownerFacts(index: SelectionIndex, ownerRenderedId: string): OwnerFacts | null {
  let cache = ownerCache.get(index);
  if (!cache) { cache = new Map(); ownerCache.set(index, cache); }
  if (cache.has(ownerRenderedId)) return cache.get(ownerRenderedId) ?? null;
  const located = authoredNode(index, ownerRenderedId);
  const facts = located && located.node.type === 'component_instance'
    ? {
        instance: located.node,
        component: index.components.find((candidate) => candidate.id === located.node.props.component_id) ?? null,
        overrides: (isRecord(located.node.props.local_overrides) ? located.node.props.local_overrides : {}) as OverrideMap,
      }
    : null;
  cache.set(ownerRenderedId, facts);
  return facts;
}

/**
 * Whether an instance is this document's own: authored here, or placed into a
 * slot of an instance that is. Slot content of an instance that itself sits
 * inside a Component master was authored in that Component — on this page it
 * is structure to look at, not content to rearrange.
 */
function pageOwned(index: SelectionIndex, renderedId: string): boolean {
  const origin = index.origins.get(renderedId);
  if (!origin) return true;
  return origin.via === 'slot' && pageOwned(index, origin.ownerId);
}

/** Who owns a rendered node, from where it is authored. */
export function ownershipOf(index: SelectionIndex, renderedId: string): Ownership {
  const origin = index.origins.get(renderedId);
  if (!origin) return 'document';
  return origin.via === 'slot' && pageOwned(index, origin.ownerId) ? 'slot' : 'master';
}

/** The slot a master node stands for on its owning Component, if it is one. */
function slotRegionOf(index: SelectionIndex, origin: RenderedOrigin | null, options: HierarchyOptions, authoredId: string): ComponentSlot | null {
  if (!origin) return options.documentSlots?.find((slot) => slot.target_node_id === authoredId) ?? null;
  if (origin.via !== 'master') return null;
  const owner = ownerFacts(index, origin.ownerId);
  return owner?.component?.slots.find((slot) => slot.target_node_id === origin.authoredId) ?? null;
}

export function buildHierarchy(index: SelectionIndex, annotations: Map<string, CanvasAnnotation>, options: HierarchyOptions = {}): HierarchyNode[] {
  if (!index.rendered) return [];
  const entry = (node: DocumentNode): HierarchyNode => {
    const origin = index.origins.get(node.id) ?? null;
    const annotation = annotations.get(node.id);
    const ownership = ownershipOf(index, node.id);
    const isInstance = typeof node.metadata.component_id === 'string' || node.metadata.unresolved === true;
    const region = isInstance ? null : slotRegionOf(index, origin, options, origin?.authoredId ?? node.id);
    const owner = origin ? ownerFacts(index, origin.ownerId) : null;
    // An instance's own facts live on the authored instance node, not on the
    // rendered root the canvas draws in its place.
    const self = isInstance ? ownerFacts(index, node.id) : null;
    const variant = self?.component?.variants.find((item) => item.id === (self.instance.props.variant_id ?? 'default'));
    const templateOrigin = ownership === 'document' ? templateOriginOf(node) : null;
    const kind: HierarchyKind = node.type === TEMPLATE_CONTENT_TYPE
      ? 'placeholder'
      : isInstance ? 'component' : region ? 'slot' : node.type === 'element' ? 'element' : 'node';
    const text = isInstance ? '' : visibleWords(node);
    return {
      renderedId: node.id,
      node,
      label: annotation?.label ?? (node.name || node.type),
      text: text ? (text.length > 60 ? `${text.slice(0, 57)}…` : text) : null,
      // A translation key (rendered through t()) or, for a variant, its own name.
      badge: node.metadata.unresolved === true
        ? 'web.builder.badge.unavailable'
        : kind === 'component'
          ? (variant && variant.id !== 'default' ? variant.name : 'web.builder.badge.component')
          : kind === 'slot' ? 'web.builder.badge.slot' : kind === 'placeholder' ? 'web.builder.badge.template' : null,
      kind,
      ownership,
      ownerId: origin?.ownerId ?? null,
      slot: region ? { id: region.id, name: region.name || region.id } : null,
      editable: annotation?.editable ?? false,
      structural: ownership !== 'master',
      overridden: ownership === 'master' && !!owner && isOverridden(owner.overrides, origin!.authoredId),
      hiddenOn: DEVICES.filter((device) => node.visibility?.[device] === false),
      origin: templateOrigin ? (templateOrigin.detached ? 'detached' : 'template') : null,
      unavailable: node.metadata.unresolved === true,
      children: node.children.map(entry),
    };
  };
  return index.rendered.children.map(entry);
}

/**
 * Content mode sees the page as an editor reads it: Components and slots as
 * the sections and groups, and inside them what can be edited. Wrappers that
 * only exist for layout are skipped, their content lifted up, so an editor
 * never has to open three anonymous boxes to reach a headline.
 */
export function editableHierarchy(nodes: HierarchyNode[]): HierarchyNode[] {
  const prune = (node: HierarchyNode): HierarchyNode[] => {
    const children = node.children.flatMap(prune);
    const grouping = node.kind === 'component' || node.kind === 'slot';
    if (node.editable || (grouping && children.length > 0)) return [{ ...node, children }];
    return children;
  };
  return nodes.flatMap(prune);
}

/** The rows from the top of the tree down to a node, the node included. */
export function hierarchyPath(nodes: HierarchyNode[], renderedId: string): HierarchyNode[] | null {
  for (const node of nodes) {
    if (node.renderedId === renderedId) return [node];
    const below = hierarchyPath(node.children, renderedId);
    if (below) return [node, ...below];
  }
  return null;
}

export function findHierarchyNode(nodes: HierarchyNode[], renderedId: string): HierarchyNode | null {
  for (const node of nodes) {
    if (node.renderedId === renderedId) return node;
    const found = findHierarchyNode(node.children, renderedId);
    if (found) return found;
  }
  return null;
}

/**
 * The words a node is recognised by: its text, or failing that the label a
 * visitor hears or sees for it — an image's alt, a control's aria-label, an
 * input's placeholder.
 */
function visibleWords(node: DocumentNode): string {
  const attributes = isRecord(node.props.attributes) ? node.props.attributes : {};
  for (const candidate of [node.props.text, attributes.alt, attributes['aria-label'], attributes.placeholder, attributes.title]) {
    if (typeof candidate === 'string' && candidate.trim()) return candidate.replace(/\s+/g, ' ').trim();
  }
  return '';
}

/**
 * The relationship a node records with the Page Template it came from.
 *
 * `region` says on which side of the template's Content placeholder the node
 * stands — `before` (a header) or `after` (a footer). The server records it on
 * every read; a page saved before that was recorded says null.
 */
export function templateOriginOf(node: DocumentNode | null): { templateId: string; nodeId: string; detached: boolean; region: 'before' | 'after' | null } | null {
  const origin = node?.metadata?.template_origin;
  if (!origin || typeof origin !== 'object') return null;
  const record = origin as Record<string, unknown>;
  if (typeof record.template_id !== 'string' || typeof record.node_id !== 'string') return null;
  return {
    templateId: record.template_id,
    nodeId: record.node_id,
    detached: record.detached === true,
    region: record.region === 'before' || record.region === 'after' ? record.region : null,
  };
}

/**
 * Where the Page's own content ends at the top level: right before the first
 * node the Page Template places *after* its Content placeholder — the footer
 * — or at the end of the document when nothing comes after the content.
 *
 * A library click with nothing selected, or a drop on the page itself, lands
 * here rather than below the footer. A detached footer still marks the end:
 * it stopped following the template, not standing where it stands.
 */
export function contentEndIndex(document: PageDocument): number {
  const children = document.root.children;
  const trailing = children.findIndex((child) => templateOriginOf(child)?.region === 'after');
  return trailing >= 0 ? trailing : children.length;
}

// ── Containers ──────────────────────────────────────────────

/**
 * Somewhere authored children can go.
 *
 * A document container is a node the document holds; a slot container is one
 * list of slot content on an instance — the slot itself when `parentAuthoredId`
 * is null, or a node inside that content.
 */
export type Container =
  | { kind: 'document'; parentId: string }
  | { kind: 'slot'; ownerRenderedId: string; slotId: string; parentAuthoredId: string | null };

export interface Location {
  container: Container;
  index: number;
}

export function containerKey(container: Container): string {
  return container.kind === 'document'
    ? `document:${container.parentId}`
    : `slot:${container.ownerRenderedId}:${container.slotId}:${container.parentAuthoredId ?? ''}`;
}

export function sameContainer(left: Container, right: Container): boolean {
  return containerKey(left) === containerKey(right);
}

/** Where a rendered node holds children, or null when it cannot hold any here. */
export function containerOf(index: SelectionIndex, renderedId: string, options: HierarchyOptions = {}): Container | null {
  const located = authoredNode(index, renderedId);
  if (!located) return null;
  if (located.node.type === 'component_instance' || located.node.type === TEMPLATE_CONTENT_TYPE) return null;
  const origin = located.origin;
  if (!origin) return { kind: 'document', parentId: renderedId };
  // Only this document's own instances take content: a slot of an instance
  // nested in a Component master is filled by that Component.
  if (!pageOwned(index, origin.ownerId)) return null;
  if (origin.via === 'slot') {
    return origin.slotId ? { kind: 'slot', ownerRenderedId: origin.ownerId, slotId: origin.slotId, parentAuthoredId: origin.authoredId } : null;
  }
  const region = slotRegionOf(index, origin, options, origin.authoredId);
  return region ? { kind: 'slot', ownerRenderedId: origin.ownerId, slotId: region.id, parentAuthoredId: null } : null;
}

/** Where a rendered node sits, or null for a master part and the root. */
export function locationOf(index: SelectionIndex, renderedId: string): Location | null {
  const located = authoredNode(index, renderedId);
  if (!located) return null;
  const origin = located.origin;
  if (!origin) {
    const path = pathTo(index.document.root, renderedId);
    if (!path || path.length < 2) return null;
    const parent = path[path.length - 2];
    return { container: { kind: 'document', parentId: parent.id }, index: parent.children.findIndex((child) => child.id === renderedId) };
  }
  if (origin.via !== 'slot' || !origin.slotId || !pageOwned(index, origin.ownerId)) return null;
  const owner = ownerFacts(index, origin.ownerId);
  if (!owner) return null;
  const list = slotNodes(owner.instance, origin.slotId);
  const top = list.findIndex((node) => node.id === origin.authoredId);
  if (top >= 0) return { container: { kind: 'slot', ownerRenderedId: origin.ownerId, slotId: origin.slotId, parentAuthoredId: null }, index: top };
  for (const root of list) {
    const path = pathTo(root, origin.authoredId);
    if (path && path.length > 1) {
      const parent = path[path.length - 2];
      return {
        container: { kind: 'slot', ownerRenderedId: origin.ownerId, slotId: origin.slotId, parentAuthoredId: parent.id },
        index: parent.children.findIndex((child) => child.id === origin.authoredId),
      };
    }
  }
  return null;
}

/** The authored children a container currently holds. */
export function containerChildren(index: SelectionIndex, container: Container): DocumentNode[] {
  if (container.kind === 'document') return findNode(index.document.root, container.parentId)?.children ?? [];
  const owner = ownerFacts(index, container.ownerRenderedId);
  if (!owner) return [];
  const list = slotNodes(owner.instance, container.slotId);
  if (container.parentAuthoredId === null) return list;
  for (const root of list) {
    const parent = findNode(root, container.parentAuthoredId);
    if (parent) return parent.children;
  }
  return [];
}

/**
 * The authored node a container stands for: the parent node, or null for a
 * slot's own list — there the Component decides what may go in.
 */
export function containerParent(index: SelectionIndex, container: Container): DocumentNode | null {
  if (container.kind === 'document') return findNode(index.document.root, container.parentId);
  if (container.parentAuthoredId === null) return null;
  const owner = ownerFacts(index, container.ownerRenderedId);
  if (!owner) return null;
  for (const root of slotNodes(owner.instance, container.slotId)) {
    const parent = findNode(root, container.parentAuthoredId);
    if (parent) return parent;
  }
  return null;
}

const renderedIdCache = new WeakMap<SelectionIndex, Map<string, string>>();

/** The rendered id of a node authored inside an instance — a master part or slot content. */
export function renderedIdFor(index: SelectionIndex, ownerRenderedId: string, authoredId: string): string | null {
  let cache = renderedIdCache.get(index);
  if (!cache) {
    cache = new Map();
    for (const [renderedId, origin] of index.origins) cache.set(`${origin.ownerId}:${origin.authoredId}`, renderedId);
    renderedIdCache.set(index, cache);
  }
  return cache.get(`${ownerRenderedId}:${authoredId}`) ?? null;
}

/** The rendered node that stands for a container on the canvas and in Layers. */
export function containerRenderedId(index: SelectionIndex, container: Container): string | null {
  if (container.kind === 'document') return container.parentId;
  if (container.parentAuthoredId !== null) return renderedIdFor(index, container.ownerRenderedId, container.parentAuthoredId);
  const owner = ownerFacts(index, container.ownerRenderedId);
  const slot = owner?.component?.slots.find((item) => item.id === container.slotId);
  return slot ? renderedIdFor(index, container.ownerRenderedId, slot.target_node_id) : null;
}

/** Whether a container lies inside the subtree a rendered node draws — moving into itself. */
function containerWithin(index: SelectionIndex, container: Container, renderedId: string): boolean {
  const anchor = containerRenderedId(index, container);
  let cursor: string | undefined = anchor ?? undefined;
  while (cursor) {
    if (cursor === renderedId) return true;
    cursor = index.parents.get(cursor);
  }
  return false;
}

// ── Insertion targets ───────────────────────────────────────

export type PlacementCheck = (container: Container) => boolean;

/**
 * Where a click in a library puts something: inside the selection when it can
 * hold it, otherwise right after the selection in whatever list holds that —
 * a page section, a slot — and failing everything, at the end of the Page's
 * own content (above a template's footer, never below it).
 */
export function insertionTarget(index: SelectionIndex, selectedRenderedId: string | null, canPlace: PlacementCheck, options: HierarchyOptions = {}): Location {
  let cursor: string | null | undefined = selectedRenderedId;
  while (cursor) {
    const container = containerOf(index, cursor, options);
    if (container && canPlace(container)) return { container, index: containerChildren(index, container).length };
    const location = locationOf(index, cursor);
    if (location && canPlace(location.container)) return { container: location.container, index: location.index + 1 };
    cursor = index.parents.get(cursor);
  }
  const root = index.document.root;
  return { container: { kind: 'document', parentId: root.id }, index: contentEndIndex(index.document) };
}

/**
 * Where a drop lands, given the node under the pointer and the side it was
 * dropped on. A drop on a part that cannot take it walks up to the nearest
 * node that can — an instance's part becomes "beside the instance".
 */
export function dropDestination(
  index: SelectionIndex,
  targetRenderedId: string,
  position: 'before' | 'inside' | 'after',
  canPlace: PlacementCheck,
  options: HierarchyOptions = {},
): Location | null {
  if (targetRenderedId === index.document.root.id) {
    const container: Container = { kind: 'document', parentId: index.document.root.id };
    return canPlace(container) ? { container, index: contentEndIndex(index.document) } : null;
  }
  if (position === 'inside') {
    const container = containerOf(index, targetRenderedId, options);
    if (container && canPlace(container)) return { container, index: containerChildren(index, container).length };
  }
  let cursor: string | undefined = targetRenderedId;
  while (cursor) {
    const location = locationOf(index, cursor);
    if (location) {
      if (!canPlace(location.container)) return null;
      return { container: location.container, index: location.index + (position === 'before' ? 0 : 1) };
    }
    cursor = index.parents.get(cursor);
  }
  return null;
}

// ── Pure document changes ───────────────────────────────────

/** Replace the authored node behind a rendered id, wherever it is stored. */
function mapAuthored(document: PageDocument, index: SelectionIndex, renderedId: string, update: (node: DocumentNode) => DocumentNode): PageDocument {
  const origin = index.origins.get(renderedId);
  if (!origin) return { ...document, root: mapNode(document.root, renderedId, update) };
  if (origin.via !== 'slot' || !origin.slotId) return document;
  const slotId = origin.slotId;
  return mapAuthored(document, index, origin.ownerId, (owner) => {
    const slots = isRecord(owner.props.slots) ? owner.props.slots : {};
    const list = Array.isArray(slots[slotId]) ? (slots[slotId] as DocumentNode[]) : [];
    return { ...owner, props: { ...owner.props, slots: { ...slots, [slotId]: list.map((root) => mapNode(root, origin.authoredId, update)) } } };
  });
}

function mapContainer(document: PageDocument, index: SelectionIndex, container: Container, update: (children: DocumentNode[]) => DocumentNode[]): PageDocument {
  if (container.kind === 'document') {
    return { ...document, root: mapNode(document.root, container.parentId, (parent) => ({ ...parent, children: update(parent.children) })) };
  }
  const { slotId, parentAuthoredId } = container;
  return mapAuthored(document, index, container.ownerRenderedId, (owner) => {
    const slots = isRecord(owner.props.slots) ? owner.props.slots : {};
    const list = Array.isArray(slots[slotId]) ? (slots[slotId] as DocumentNode[]) : [];
    const next = parentAuthoredId === null
      ? update(list)
      : list.map((root) => mapNode(root, parentAuthoredId, (parent) => ({ ...parent, children: update(parent.children) })));
    return { ...owner, props: { ...owner.props, slots: { ...slots, [slotId]: next } } };
  });
}

/** Put a node into a container. New content gets fresh ids; a moved node keeps its own. */
export function insertInto(
  document: PageDocument,
  index: SelectionIndex,
  container: Container,
  node: DocumentNode,
  at: number,
  options: { freshIds: boolean },
): { document: PageDocument; node: DocumentNode } {
  const inserted = options.freshIds ? duplicateWithFreshIds(structuredClone(node)) : node;
  const next = mapContainer(document, index, container, (children) => {
    const copy = [...children];
    copy.splice(Math.max(0, Math.min(at, copy.length)), 0, inserted);
    return copy;
  });
  return { document: next, node: inserted };
}

/** Take a rendered node out of the document, returning what was removed. */
export function removeRendered(document: PageDocument, index: SelectionIndex, renderedId: string): { document: PageDocument; removed: DocumentNode } | null {
  const location = locationOf(index, renderedId);
  const located = authoredNode(index, renderedId);
  if (!location || !located) return null;
  const authoredId = located.origin?.authoredId ?? renderedId;
  let removed: DocumentNode | null = null;
  const next = mapContainer(document, index, location.container, (children) => children.filter((child) => {
    if (child.id !== authoredId) return true;
    removed = child;
    return false;
  }));
  return removed ? { document: next, removed } : null;
}

/** Move a rendered node to a container, within or across slots and the page. */
export function moveRendered(document: PageDocument, index: SelectionIndex, renderedId: string, target: Container, at: number): PageDocument | null {
  const source = locationOf(index, renderedId);
  if (!source || containerWithin(index, target, renderedId)) return null;
  const taken = removeRendered(document, index, renderedId);
  if (!taken) return null;
  const adjusted = sameContainer(source.container, target) && source.index < at ? at - 1 : at;
  return insertInto(taken.document, index, target, taken.removed, adjusted, { freshIds: false }).document;
}

/** Copy a rendered node right after itself, with fresh ids. */
export function duplicateRendered(document: PageDocument, index: SelectionIndex, renderedId: string): { document: PageDocument; node: DocumentNode } | null {
  const location = locationOf(index, renderedId);
  const located = authoredNode(index, renderedId);
  if (!location || !located) return null;
  const authoredId = located.origin?.authoredId ?? renderedId;
  const authored = containerChildren(index, location.container).find((child) => child.id === authoredId);
  if (!authored) return null;
  return insertInto(document, index, location.container, authored, location.index + 1, { freshIds: true });
}

/** The authored subtree behind a rendered node, for the clipboard. */
export function authoredSubtree(index: SelectionIndex, renderedId: string): DocumentNode | null {
  const location = locationOf(index, renderedId);
  const located = authoredNode(index, renderedId);
  if (!located) return null;
  if (!location) return located.origin ? null : located.node;
  const authoredId = located.origin?.authoredId ?? renderedId;
  return containerChildren(index, location.container).find((child) => child.id === authoredId) ?? null;
}

/** Rendered ancestors of a node, nearest first. */
export function renderedAncestors(index: SelectionIndex, renderedId: string): string[] {
  const chain: string[] = [];
  let cursor = index.parents.get(renderedId);
  while (cursor) {
    chain.push(cursor);
    cursor = index.parents.get(cursor);
  }
  return chain;
}

function mapNode(node: DocumentNode, id: string, update: (node: DocumentNode) => DocumentNode): DocumentNode {
  if (node.id === id) return update(node);
  let changed = false;
  const children = node.children.map((child) => {
    const mapped = mapNode(child, id, update);
    changed ||= mapped !== child;
    return mapped;
  });
  return changed ? { ...node, children } : node;
}

function isRecord(value: unknown): value is Record<string, unknown> {
  return !!value && typeof value === 'object' && !Array.isArray(value);
}
