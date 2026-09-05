/**
 * Authoring semantics of a reusable Component.
 *
 * The Component document holds the structure; this module holds everything the
 * Studio needs to talk about that structure in product terms — which values are
 * exposed as public props, which containers are slots, what a variant changes,
 * and which Components may safely be nested. Keeping it pure keeps the Studio,
 * the Page Builder and the tests honest about the same rules.
 */

import type { ComponentNodeOverride, ComponentPublicProp, ComponentSlot, ComponentVariant, WebComponent } from '../webApi';
import { ClassList } from '../tailwind/classList';
import { TailwindParser } from '../tailwind/parser';
import { TailwindTheme } from '../tailwind/theme';
import type { Device, DocumentNode, DocumentOperation, HtmlElementDefinition } from './types';

export const DEFAULT_VARIANT_ID = 'default';

// ── Node overrides ──────────────────────────────────────────
// Variants and instance overrides are the same shape: a sparse patch keyed by
// authored node id. One implementation keeps the two features consistent.

export type OverrideMap = Record<string, ComponentNodeOverride>;

/** The fields an override may carry, in the order the inspector reads them. */
export type OverrideKind = 'props' | 'styles' | 'responsiveStyles' | 'visibility' | 'bindings' | 'name';

/** `theme` is the theme the document renders with; see mergeClassStrings(). */
export function applyOverrides(node: DocumentNode, overrides: OverrideMap, theme?: TailwindTheme): DocumentNode {
  const mapped: DocumentNode = { ...node, children: node.children.map((child) => applyOverrides(child, overrides, theme)) };
  const override = overrides[node.id];
  if (!override) return mapped;
  return {
    ...mapped,
    name: typeof override.name === 'string' ? override.name : mapped.name,
    classes: mergeClassStrings(mapped.classes ?? '', override.classes, theme),
    props: { ...mapped.props, ...override.props },
    styles: { ...mapped.styles, ...override.styles },
    responsiveStyles: mergeResponsive(mapped.responsiveStyles, override.responsiveStyles),
    visibility: { ...mapped.visibility, ...override.visibility },
    bindings: { ...mapped.bindings, ...override.bindings },
    metadata: { ...mapped.metadata, ...override.metadata },
  };
}

/**
 * Layer one class string over another — the client twin of
 * `WebComponentResolver::mergeClasses`: an override that sets `p-8` replaces
 * the base `p-4` instead of leaving both to fight.
 *
 * Which classes compete is decided by `theme`, the theme the document renders
 * with: `bg-slab` is a background colour only where the theme defines
 * `--color-slab`, and a class the theme does not know evicts nothing. Without
 * one the NCanvas base theme decides, exactly as on the server.
 */
export function mergeClassStrings(base: string, override: string | undefined, theme?: TailwindTheme): string {
  if (!override || override.trim() === '') return base;
  if (base.trim() === '') return override.trim();
  let merged = ClassList.parse(base, classParser(theme));
  for (const className of override.split(/\s+/).filter(Boolean)) merged = merged.set(className);
  return merged.toString();
}

const themeParsers = new WeakMap<TailwindTheme, TailwindParser>();
let baseParser: TailwindParser | null = null;

/** One parser per theme, so its cache of resolved classes lasts across renders. */
function classParser(theme: TailwindTheme | undefined): TailwindParser {
  if (!theme) return baseParser ??= new TailwindParser(TailwindTheme.default());
  let parser = themeParsers.get(theme);
  if (!parser) {
    parser = new TailwindParser(theme);
    themeParsers.set(theme, parser);
  }
  return parser;
}

function mergeResponsive(
  base: DocumentNode['responsiveStyles'],
  patch: DocumentNode['responsiveStyles'] | undefined,
): DocumentNode['responsiveStyles'] {
  if (!patch) return base;
  const merged = { ...base };
  for (const device of Object.keys(patch) as Device[]) {
    const styles = patch[device];
    if (styles) merged[device] = { ...merged[device], ...styles };
  }
  return merged;
}

/** Merge a patch into one node's override, dropping entries that became empty. */
export function withOverride(overrides: OverrideMap, nodeId: string, patch: ComponentNodeOverride): OverrideMap {
  const current = overrides[nodeId] ?? {};
  const next: ComponentNodeOverride = {
    ...current,
    ...patch,
    props: patch.props ? prune({ ...current.props, ...patch.props }) : current.props,
    styles: patch.styles ? prune({ ...current.styles, ...patch.styles }) : current.styles,
    responsiveStyles: patch.responsiveStyles
      ? mergeResponsive(current.responsiveStyles ?? {}, patch.responsiveStyles)
      : current.responsiveStyles,
    visibility: patch.visibility ? { ...current.visibility, ...patch.visibility } : current.visibility,
    bindings: patch.bindings ? { ...current.bindings, ...patch.bindings } : current.bindings,
  };
  const cleaned = compact(next);
  const result = { ...overrides };
  if (Object.keys(cleaned).length === 0) delete result[nodeId];
  else result[nodeId] = cleaned;
  return result;
}

/** Remove a single overridden value, or the whole node override when no key is given. */
export function clearOverride(overrides: OverrideMap, nodeId: string, kind?: OverrideKind, key?: string, device?: Device): OverrideMap {
  const current = overrides[nodeId];
  if (!current) return overrides;
  const result = { ...overrides };
  if (!kind) {
    delete result[nodeId];
    return result;
  }
  const next: ComponentNodeOverride = { ...current };
  if (kind === 'name') delete next.name;
  else if (kind === 'responsiveStyles' && device && device !== 'desktop') {
    const responsive = { ...(next.responsiveStyles ?? {}) };
    const styles = { ...(responsive[device] ?? {}) };
    if (key) delete styles[key];
    if (Object.keys(styles).length === 0) delete responsive[device];
    else responsive[device] = styles;
    next.responsiveStyles = responsive;
  } else if (kind !== 'responsiveStyles') {
    const bag = { ...(next[kind] ?? {}) } as Record<string, unknown>;
    if (key) delete bag[key];
    (next as Record<string, unknown>)[kind] = bag;
  }
  const cleaned = compact(next);
  if (Object.keys(cleaned).length === 0) delete result[nodeId];
  else result[nodeId] = cleaned;
  return result;
}

/** True when this node carries any override in the given layer. */
export function isOverridden(overrides: OverrideMap, nodeId: string): boolean {
  return !!overrides[nodeId] && Object.keys(compact(overrides[nodeId])).length > 0;
}

export function overriddenNodeIds(overrides: OverrideMap): string[] {
  return Object.keys(overrides).filter((nodeId) => isOverridden(overrides, nodeId));
}

/** Does this layer override a specific value? Drives the inspector's inherited/overridden badge. */
export function hasOverriddenValue(
  overrides: OverrideMap,
  nodeId: string,
  kind: OverrideKind,
  key: string,
  device: Device = 'desktop',
): boolean {
  const override = overrides[nodeId];
  if (!override) return false;
  if (kind === 'name') return typeof override.name === 'string';
  if (kind === 'styles' && device !== 'desktop') {
    return Object.prototype.hasOwnProperty.call(override.responsiveStyles?.[device] ?? {}, key);
  }
  if (kind === 'responsiveStyles') {
    return Object.prototype.hasOwnProperty.call(override.responsiveStyles?.[device] ?? {}, key);
  }
  return Object.prototype.hasOwnProperty.call((override[kind] ?? {}) as Record<string, unknown>, key);
}

function prune<T extends Record<string, unknown>>(bag: T): T {
  const result: Record<string, unknown> = {};
  for (const [key, value] of Object.entries(bag)) {
    if (value !== undefined) result[key] = value;
  }
  return result as T;
}

function compact(override: ComponentNodeOverride): ComponentNodeOverride {
  const result: ComponentNodeOverride = {};
  if (typeof override.name === 'string') result.name = override.name;
  if (typeof override.classes === 'string' && override.classes.trim() !== '') result.classes = override.classes;
  if (override.props && Object.keys(override.props).length) result.props = override.props;
  if (override.styles && Object.keys(override.styles).length) result.styles = override.styles;
  if (override.visibility && Object.keys(override.visibility).length) result.visibility = override.visibility;
  if (override.bindings && Object.keys(override.bindings).length) result.bindings = override.bindings;
  if (override.metadata && Object.keys(override.metadata).length) result.metadata = override.metadata;
  const responsive: DocumentNode['responsiveStyles'] = {};
  for (const [device, styles] of Object.entries(override.responsiveStyles ?? {})) {
    if (styles && Object.keys(styles).length) responsive[device as Device] = styles;
  }
  if (Object.keys(responsive).length) result.responsiveStyles = responsive;
  return result;
}

/** Drop overrides whose target node no longer exists, so stale patches cannot accumulate. */
export function pruneOverrides(overrides: OverrideMap, root: DocumentNode): OverrideMap {
  const known = new Set<string>();
  const walk = (node: DocumentNode) => { known.add(node.id); node.children.forEach(walk); };
  walk(root);
  const result: OverrideMap = {};
  for (const [nodeId, override] of Object.entries(overrides)) {
    if (known.has(nodeId)) result[nodeId] = override;
  }
  return result;
}

/**
 * Record an editing gesture as a difference from the node it started at.
 *
 * A value set back to what the base says stops being an override at all, so a
 * variant or an instance only ever carries what it genuinely changes. Returns
 * `null` for gestures that change structure, which no override layer can
 * express — a variant and an instance share their Component's structure.
 */
export function recordOverrideOperation(
  operation: DocumentOperation,
  overrides: OverrideMap,
  base: DocumentNode,
): OverrideMap | null {
  const nodeId = base.id;
  switch (operation.type) {
    case 'updateProps': {
      let next = overrides;
      const patch: Record<string, unknown> = {};
      for (const [key, value] of Object.entries(operation.props)) {
        if (sameValue(base.props[key], value)) next = clearOverride(next, nodeId, 'props', key);
        else patch[key] = value;
      }
      return Object.keys(patch).length ? withOverride(next, nodeId, { props: patch }) : next;
    }
    case 'setVisibility':
      return withOverride(overrides, nodeId, { visibility: operation.visibility });
    case 'updateBindings':
      return withOverride(overrides, nodeId, { bindings: operation.bindings });
    case 'renameNode':
      return operation.name === (base.name ?? '')
        ? clearOverride(overrides, nodeId, 'name')
        : withOverride(overrides, nodeId, { name: operation.name });
    case 'updateClasses': {
      // The inspector edits the merged class string, so the override carries
      // the whole result; the resolver's merge then makes it win over the base.
      if (operation.classes.trim() === (base.classes ?? '').trim()) {
        const next = { ...overrides };
        const current = { ...(next[nodeId] ?? {}) };
        delete current.classes;
        if (Object.keys(compact(current)).length === 0) delete next[nodeId];
        else next[nodeId] = compact(current);
        return next;
      }
      return withOverride(overrides, nodeId, { classes: operation.classes });
    }
    default:
      return null;
  }
}

function sameValue(left: unknown, right: unknown): boolean {
  return JSON.stringify(left ?? null) === JSON.stringify(right ?? null);
}

// ── Public props ────────────────────────────────────────────

export interface ExposableValue {
  /** Prop path on the node, e.g. `text` or `attributes.href`. */
  path: string;
  label: string;
  type: ComponentPublicProp['type'];
  value: unknown;
}

/**
 * The values of an element worth exposing on the Component's public API.
 *
 * Deliberately narrow: text and meaningful attributes, not the whole prop bag.
 * A Component's API should read like a product contract, not a schema dump.
 */
export function exposableValues(node: DocumentNode, element?: HtmlElementDefinition): ExposableValue[] {
  if (node.type !== 'element') return [];
  const values: ExposableValue[] = [];
  // A container that holds other elements and no text of its own has no text
  // worth exposing — offering it would only add a control that does nothing.
  const text = node.props.text;
  const hasText = typeof text === 'string' && text !== '';
  if (!element?.void && (hasText || node.children.length === 0)) {
    values.push({ path: 'text', label: 'common.text', type: 'string', value: text ?? '' });
  }
  const attributes = isRecord(node.props.attributes) ? node.props.attributes : {};
  for (const name of Object.keys(attributes)) {
    if (name === 'class' || name === 'style') continue;
    values.push({
      path: `attributes.${name}`,
      label: attributeLabel(name),
      type: attributeType(name, element),
      value: attributes[name],
    });
  }
  return values;
}

/**
 * The label of an attribute field — a translation key for the attributes the
 * inspector knows, the humanised attribute name for the rest. Render sites
 * say it through `registryLabel(t, …)`, which translates keys and passes
 * plain text through.
 */
export function attributeLabel(name: string): string {
  const known: Record<string, string> = {
    href: 'web.builder.attr.link_url', src: 'web.builder.attr.source', alt: 'web.builder.attr.alternative_text', title: 'common.title',
    placeholder: 'web.builder.placeholder', value: 'common.value', target: 'web.builder.attr.target', 'aria-label': 'web.builder.attr.accessible_label',
    poster: 'web.builder.attr.poster_image', name: 'common.name', type: 'common.type', for: 'web.builder.attr.for',
  };
  return known[name] ?? name.replace(/[-_]/g, ' ').replace(/^./, (letter) => letter.toUpperCase());
}

function attributeType(name: string, element?: HtmlElementDefinition): ComponentPublicProp['type'] {
  if (element?.boolean_attributes.includes(name)) return 'boolean';
  if (name === 'href' || name === 'action') return 'url';
  if (name === 'src' || name === 'poster') return 'media';
  return 'string';
}

/** A stable, readable prop name derived from the element and the value being exposed. */
export function suggestedPropName(existing: ComponentPublicProp[], node: DocumentNode, path: string): string {
  const suffix = path === 'text' ? 'text' : path.replace(/^attributes\./, '').replace(/-/g, '_');
  const base = slug(`${node.name ?? nodeTypeWord(node)}_${suffix}`);
  const taken = new Set(existing.map((prop) => prop.name));
  if (!taken.has(base)) return base;
  for (let index = 2; ; index++) {
    if (!taken.has(`${base}_${index}`)) return `${base}_${index}`;
  }
}

export function suggestedPropLabel(node: DocumentNode, path: string, element?: HtmlElementDefinition): string {
  const value = exposableValues(node, element).find((item) => item.path === path);
  return `${nodeLabel(node, element)} ${(value?.label ?? path).toLowerCase()}`;
}

/** A prop's targets, tolerating the single-target shape older definitions used. */
export function publicPropTargetsOf(prop: ComponentPublicProp): Array<{ node_id: string; prop: string }> {
  if (Array.isArray(prop.targets)) return prop.targets;
  const legacy = prop as unknown as { target_node_id?: unknown; target_prop?: unknown };
  return typeof legacy.target_node_id === 'string' && typeof legacy.target_prop === 'string'
    ? [{ node_id: legacy.target_node_id, prop: legacy.target_prop }]
    : [];
}

/** Props whose target is this node and prop path — what the inspector badges as "exposed". */
export function propForTarget(props: ComponentPublicProp[], nodeId: string, path: string): ComponentPublicProp | undefined {
  return props.find((prop) => prop.targets.some((target) => target.node_id === nodeId && target.prop === path));
}

export function propsTargeting(props: ComponentPublicProp[], nodeId: string): ComponentPublicProp[] {
  return props.filter((prop) => prop.targets.some((target) => target.node_id === nodeId));
}

/** Remove targets that no longer exist, so a deleted element cannot break a save. */
export function pruneProps(props: ComponentPublicProp[], root: DocumentNode): ComponentPublicProp[] {
  const known = new Map<string, DocumentNode>();
  const walk = (node: DocumentNode) => { known.set(node.id, node); node.children.forEach(walk); };
  walk(root);
  return props
    .map((prop) => ({
      ...prop,
      targets: prop.targets.filter((target) => {
        const node = known.get(target.node_id);
        return !!node && hasPropPath(node.props, target.prop);
      }),
    }))
    .filter((prop) => prop.targets.length > 0);
}

/**
 * The value each public prop currently reads from the Component itself.
 *
 * This is what an instance inherits, and what the Studio preview should bind,
 * so a `component.*` binding shows the real content rather than a stored copy.
 */
export function authoredPropValues(root: DocumentNode, props: ComponentPublicProp[]): Record<string, unknown> {
  const nodes = new Map<string, DocumentNode>();
  const walk = (node: DocumentNode) => { nodes.set(node.id, node); node.children.forEach(walk); };
  walk(root);

  const values: Record<string, unknown> = {};
  for (const prop of props) {
    let value: unknown;
    for (const target of prop.targets ?? []) {
      const node = nodes.get(target.node_id);
      const candidate = node ? readPropPath(node.props, target.prop) : undefined;
      // Empty means "nothing to inherit", matching the resolvers on both sides.
      if (candidate !== undefined && candidate !== null && candidate !== '') { value = candidate; break; }
    }
    values[prop.name] = value ?? prop.default;
  }
  return values;
}

export function hasPropPath(props: Record<string, unknown>, path: string): boolean {
  const segments = path.split('.');
  if (segments.length === 1) return Object.prototype.hasOwnProperty.call(props, path);
  return segments.length === 2
    && segments[0] === 'attributes'
    && isRecord(props.attributes)
    && Object.prototype.hasOwnProperty.call(props.attributes, segments[1]);
}

export function readPropPath(props: Record<string, unknown>, path: string): unknown {
  const segments = path.split('.');
  if (segments.length === 1) return props[path];
  return segments.length === 2 && segments[0] === 'attributes' && isRecord(props.attributes)
    ? props.attributes[segments[1]]
    : undefined;
}

// ── Slots ───────────────────────────────────────────────────

/** Slots may only target containers, and never a node inside another slot. */
export function canBecomeSlot(node: DocumentNode, root: DocumentNode, slots: ComponentSlot[], element?: HtmlElementDefinition): boolean {
  if (node.type !== 'element' || element?.void || node.id === root.id) return false;
  if (slots.some((slot) => slot.target_node_id === node.id)) return false;
  const path = pathToNode(root, node.id) ?? [];
  return !path.slice(0, -1).some((ancestor) => slots.some((slot) => slot.target_node_id === ancestor.id))
    && !node.children.some((child) => containsSlotTarget(child, slots));
}

function containsSlotTarget(node: DocumentNode, slots: ComponentSlot[]): boolean {
  return slots.some((slot) => slot.target_node_id === node.id) || node.children.some((child) => containsSlotTarget(child, slots));
}

export function slotForNode(slots: ComponentSlot[], nodeId: string): ComponentSlot | undefined {
  return slots.find((slot) => slot.target_node_id === nodeId);
}

export function pruneSlots(slots: ComponentSlot[], root: DocumentNode): ComponentSlot[] {
  const known = new Set<string>();
  const walk = (node: DocumentNode) => { known.add(node.id); node.children.forEach(walk); };
  walk(root);
  return slots.filter((slot) => known.has(slot.target_node_id));
}

export function suggestedSlotId(existing: ComponentSlot[], name: string): string {
  const base = slug(name) || 'slot';
  const taken = new Set(existing.map((slot) => slot.id));
  if (!taken.has(base)) return base;
  for (let index = 2; ; index++) {
    if (!taken.has(`${base}_${index}`)) return `${base}_${index}`;
  }
}

// ── Variants ────────────────────────────────────────────────

export function findVariant(variants: ComponentVariant[], variantId: string): ComponentVariant | undefined {
  return variants.find((variant) => variant.id === variantId);
}

export function suggestedVariantId(existing: ComponentVariant[], name: string): string {
  const base = slug(name) || 'variant';
  const taken = new Set(existing.map((variant) => variant.id));
  if (!taken.has(base)) return base;
  for (let index = 2; ; index++) {
    if (!taken.has(`${base}_${index}`)) return `${base}_${index}`;
  }
}

export function uniqueVariantName(existing: ComponentVariant[], name: string): string {
  const taken = new Set(existing.map((variant) => variant.name));
  if (!taken.has(name)) return name;
  for (let index = 2; ; index++) {
    if (!taken.has(`${name} ${index}`)) return `${name} ${index}`;
  }
}

// ── Nesting safety ──────────────────────────────────────────

/** Component ids referenced anywhere in a document. */
export function referencedComponentIds(root: DocumentNode, found = new Set<string>()): Set<string> {
  if (root.type === 'component_instance' && typeof root.props.component_id === 'string') {
    found.add(root.props.component_id);
  }
  for (const child of root.children) referencedComponentIds(child, found);
  return found;
}

/**
 * Components that may be inserted into `componentId` without creating a cycle.
 *
 * The domain refuses a cycle on save; the palette refuses to offer one at all,
 * so the author never builds something that cannot be kept.
 */
export function insertableComponents(all: WebComponent[], componentId: string | null): WebComponent[] {
  const byId = new Map(all.map((component) => [component.id, component]));
  const dependsOnTarget = (candidateId: string, seen = new Set<string>()): boolean => {
    if (candidateId === componentId) return true;
    if (seen.has(candidateId)) return false;
    seen.add(candidateId);
    const candidate = byId.get(candidateId);
    if (!candidate) return false;
    for (const referenced of referencedComponentIds(candidate.document.root)) {
      if (dependsOnTarget(referenced, seen)) return true;
    }
    return false;
  };
  return all.filter((candidate) => {
    if (candidate.document.root.children.length !== 1) return false;
    return componentId === null || !dependsOnTarget(candidate.id);
  });
}

// ── Naming ──────────────────────────────────────────────────

/** How an element is named in product language: authored name first, then its role. */
export function nodeLabel(node: DocumentNode, element?: HtmlElementDefinition, componentName?: string): string {
  if (node.name) return node.name;
  if (node.type === 'component_instance') return componentName ?? 'Component';
  if (node.type === 'element') return element?.label ?? `<${String(node.props.tag ?? 'div')}>`;
  return node.type;
}

function nodeTypeWord(node: DocumentNode): string {
  return node.type === 'element' ? String(node.props.tag ?? 'div') : node.type;
}

export function pathToNode(root: DocumentNode, nodeId: string): DocumentNode[] | null {
  if (root.id === nodeId) return [root];
  for (const child of root.children) {
    const sub = pathToNode(child, nodeId);
    if (sub) return [root, ...sub];
  }
  return null;
}

function slug(value: string): string {
  return value.toLowerCase().replace(/[^a-z0-9]+/g, '_').replace(/^_+|_+$/g, '');
}

function isRecord(value: unknown): value is Record<string, unknown> {
  return !!value && typeof value === 'object' && !Array.isArray(value);
}
