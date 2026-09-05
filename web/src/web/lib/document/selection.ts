/**
 * Selection context — from a node on the canvas back to the place it is
 * authored, and from an edit back to a document operation.
 *
 * The canvas renders the *effective* document: every Component instance is
 * expanded, nested instances are expanded inside it, and every node gets a
 * scoped id. What the author clicks is therefore a rendered node, and what
 * they want to edit is one of three things:
 *
 * - a node authored in the document itself (`page`),
 * - a node authored inside an instance's slot — page content, just stored on
 *   the instance (`slot`),
 * - a node of a Component master, edited here as an *instance override* and
 *   never as a change to the Component (`master`).
 *
 * `resolveSelection` says which of the three a rendered id is and collects the
 * chain of instances around it; `deepOperation` turns a document operation
 * aimed at that rendered node into the page-level operation that stores it —
 * an override on the enclosing instance, slot content on the enclosing
 * instance, or the operation itself. Everything still flows through the one
 * document, the one undo history and the one save path.
 */

import type { ComponentPublicProp, WebComponent } from '../webApi';
import { instanceFragment, type RenderedOrigin } from './componentResolver';
import type { TailwindTheme } from '../tailwind/theme';
import {
  clearOverride, hasOverriddenValue, isOverridden, nodeLabel, publicPropTargetsOf, readPropPath, recordOverrideOperation, type OverrideMap,
} from './componentAuthoring';
import { contentPaths, primaryContentPath, publicPropKind, publicPropRole, type ContentPath } from './contentModel';
import { I18N_BINDING, localizeFragment } from './localize';
import { applyOperation, findNode } from './operations';
import { createEmptyNode, TEMPLATE_CONTENT_TYPE, type ComponentDefinition, type DocumentNode, type DocumentOperation, type HtmlElementDefinition, type PageDocument } from './types';

export interface InstanceHop {
  /** Rendered id of the instance node — what the canvas and the selection use. */
  renderedId: string;
  /** The instance node with its effective props (page node, slot node, or master node plus overrides). */
  node: DocumentNode;
  componentId: string;
  component: WebComponent | null;
  /** The slot of the enclosing instance this instance was placed in, when it is slot content. */
  slotId?: string;
}

export interface SelectionContext {
  renderedId: string;
  kind: 'page' | 'slot' | 'master';
  /** The authored node with everything applied that the author can see. */
  node: DocumentNode;
  /** For a master node: what it would be without this instance's override. */
  inherited: DocumentNode | null;
  authoredId: string;
  origin: RenderedOrigin | null;
  /** Enclosing instances, outermost first. Excludes the node itself. */
  instances: InstanceHop[];
  /** The instance this node belongs to — the last enclosing one. */
  owner: InstanceHop | null;
  /** When the node is itself an instance: its Component. */
  component: WebComponent | null;
  /** Whether the owning instance overrides anything on this master node. */
  overridden: boolean;
}

export interface SelectionIndex {
  /** The authored document — what operations apply to. */
  document: PageDocument;
  components: WebComponent[];
  origins: Map<string, RenderedOrigin>;
  /** Rendered id → rendered parent id, for walking up the canvas tree. */
  parents: Map<string, string>;
  rendered: DocumentNode | null;
  elementCatalog: HtmlElementDefinition[];
  definitions: Map<string, ComponentDefinition>;
  /** The theme the canvas renders with, so a master node's values are read as the canvas resolved them. */
  theme?: TailwindTheme;
}

export function buildSelectionIndex(
  document: PageDocument,
  components: WebComponent[],
  origins: Map<string, RenderedOrigin>,
  rendered: PageDocument | null,
  elementCatalog: HtmlElementDefinition[],
  definitions: Map<string, ComponentDefinition>,
  theme?: TailwindTheme,
): SelectionIndex {
  const parents = new Map<string, string>();
  const walk = (node: DocumentNode) => {
    for (const child of node.children) { parents.set(child.id, node.id); walk(child); }
  };
  if (rendered) walk(rendered.root);
  return { document, components, origins, parents, rendered: rendered?.root ?? null, elementCatalog, definitions, theme };
}

// ── Locating authored nodes ─────────────────────────────────

export interface Located {
  node: DocumentNode;
  inherited: DocumentNode | null;
  origin: RenderedOrigin | null;
}

const fragmentCache = new WeakMap<SelectionIndex, Map<string, { effective: DocumentNode | null; base: DocumentNode | null }>>();

function fragments(index: SelectionIndex, ownerRenderedId: string, owner: DocumentNode) {
  let cache = fragmentCache.get(index);
  if (!cache) { cache = new Map(); fragmentCache.set(index, cache); }
  const hit = cache.get(ownerRenderedId);
  if (hit) return hit;
  const entry = {
    effective: instanceFragment(owner, index.components, { localOverrides: true, theme: index.theme }),
    base: instanceFragment(owner, index.components, { localOverrides: false, theme: index.theme }),
  };
  cache.set(ownerRenderedId, entry);
  return entry;
}

function locate(index: SelectionIndex, renderedId: string): Located | null {
  const origin = index.origins.get(renderedId);
  if (!origin) {
    const node = findNode(index.document.root, renderedId);
    return node ? { node, inherited: null, origin: null } : null;
  }
  const owner = locate(index, origin.ownerId);
  if (!owner || owner.node.type !== 'component_instance') return null;
  if (origin.via === 'slot') {
    const node = findInList(slotNodes(owner.node, origin.slotId), origin.authoredId);
    return node ? { node, inherited: null, origin } : null;
  }
  const { effective, base } = fragments(index, origin.ownerId, owner.node);
  const node = effective ? findNode(effective, origin.authoredId) : null;
  const inherited = base ? findNode(base, origin.authoredId) : null;
  return node ? { node, inherited, origin } : null;
}

/**
 * The authored node behind a rendered id, with where it is authored.
 *
 * `node` is the node as the author sees it (overrides applied); `origin` is
 * absent for a node the document holds directly. The hierarchy module builds
 * containers and moves on top of this, so slot content and page nodes are
 * addressed through one function.
 */
export function authoredNode(index: SelectionIndex, renderedId: string): Located | null {
  return locate(index, renderedId);
}

/** The nodes an instance holds in one of its slots — page content stored on the instance. */
export function slotNodes(instance: DocumentNode, slotId: string | undefined): DocumentNode[] {
  if (!slotId) return [];
  const slots = isRecord(instance.props.slots) ? instance.props.slots : {};
  const list = slots[slotId];
  return Array.isArray(list) ? (list as DocumentNode[]) : [];
}

function findInList(nodes: DocumentNode[], id: string): DocumentNode | null {
  for (const node of nodes) {
    const found = findNode(node, id);
    if (found) return found;
  }
  return null;
}

function componentOf(index: SelectionIndex, node: DocumentNode): WebComponent | null {
  const id = typeof node.props.component_id === 'string' ? node.props.component_id : '';
  return index.components.find((candidate) => candidate.id === id) ?? null;
}

export function resolveSelection(index: SelectionIndex, renderedId: string): SelectionContext | null {
  const located = locate(index, renderedId);
  if (!located) return null;
  const instances: InstanceHop[] = [];
  let cursor = located.origin;
  while (cursor) {
    const owner = locate(index, cursor.ownerId);
    if (!owner || owner.node.type !== 'component_instance') break;
    instances.unshift({
      renderedId: cursor.ownerId,
      node: owner.node,
      componentId: String(owner.node.props.component_id ?? ''),
      component: componentOf(index, owner.node),
      slotId: owner.origin?.via === 'slot' ? owner.origin.slotId : undefined,
    });
    cursor = owner.origin;
  }
  const owner = instances[instances.length - 1] ?? null;
  const kind = located.origin?.via ?? 'page';
  const overrides = owner ? ((owner.node.props.local_overrides ?? {}) as OverrideMap) : {};
  return {
    renderedId,
    kind,
    node: located.node,
    inherited: located.inherited,
    authoredId: located.origin?.authoredId ?? renderedId,
    origin: located.origin,
    instances,
    owner,
    component: located.node.type === 'component_instance' ? componentOf(index, located.node) : null,
    overridden: kind === 'master' && !!located.origin && isOverridden(overrides, located.origin.authoredId),
  };
}

// ── Operations ──────────────────────────────────────────────

/**
 * The page-level operation that stores an edit aimed at a rendered node.
 *
 * Returns `null` when the edit cannot be expressed where the node lives — a
 * structural change to a Component master, say, which belongs in Component
 * Studio and never in an instance.
 */
export function deepOperation(index: SelectionIndex, renderedId: string, operation: DocumentOperation): DocumentOperation | null {
  const origin = index.origins.get(renderedId);
  if (!origin) return 'node_id' in operation ? { ...operation, node_id: renderedId } : operation;
  const owner = locate(index, origin.ownerId);
  if (!owner || owner.node.type !== 'component_instance') return null;

  if (origin.via === 'slot') {
    if (!origin.slotId) return null;
    const list = slotNodes(owner.node, origin.slotId);
    const synthetic: PageDocument = { version: index.document.version, root: { ...createEmptyNode({ id: SLOT_ROOT, type: 'page' }), children: list } };
    let applied: PageDocument;
    try {
      applied = applyOperation(synthetic, retarget(operation, origin.authoredId)).document;
    } catch {
      return null;
    }
    const slots = { ...(isRecord(owner.node.props.slots) ? owner.node.props.slots : {}), [origin.slotId]: applied.root.children };
    return deepOperation(index, origin.ownerId, { type: 'updateProps', node_id: origin.ownerId, props: { slots } });
  }

  const located = locate(index, renderedId);
  if (!located?.inherited) return null;
  const overrides = (owner.node.props.local_overrides ?? {}) as OverrideMap;
  const next = recordOverrideOperation(retarget(operation, origin.authoredId), overrides, located.inherited);
  if (next === null) return null;
  return deepOperation(index, origin.ownerId, { type: 'updateProps', node_id: origin.ownerId, props: { local_overrides: next } });
}

/** The parent an operation inside a slot refers to when it names the slot itself. */
export const SLOT_ROOT = '__slot__';

function retarget(operation: DocumentOperation, nodeId: string): DocumentOperation {
  return 'node_id' in operation ? { ...operation, node_id: nodeId } : operation;
}

/** Drop every override the owning instance holds for this master node. */
export function resetOverride(index: SelectionIndex, renderedId: string): DocumentOperation | null {
  const origin = index.origins.get(renderedId);
  if (!origin || origin.via !== 'master') return null;
  const owner = locate(index, origin.ownerId);
  if (!owner) return null;
  const overrides = (owner.node.props.local_overrides ?? {}) as OverrideMap;
  return deepOperation(index, origin.ownerId, { type: 'updateProps', node_id: origin.ownerId, props: { local_overrides: clearOverride(overrides, origin.authoredId) } });
}

// ── Content fields ──────────────────────────────────────────

export interface ContentField {
  /** Stable within one selection: `prop:<name>` or `<renderedId>:<path>`. */
  key: string;
  label: string;
  kind: string;
  value: unknown;
  /** The value in the default language, shown while a translation is edited. */
  baseValue?: unknown;
  /** Where the value comes from when nothing on this page changed it. */
  inherited: boolean;
  /**
   * The data source the Component binds this value to, if any. Bound values
   * are filled from data at render time; a value written here wins over the
   * binding on this page, so the editor is told what they are replacing.
   */
  bound?: string;
  /**
   * Whether that binding still wins over what is written here — true when the
   * binding sits on the very node this field writes to (the Component's own
   * canvas, a page-owned element), where the data source fills the prop after
   * the authored value. `unbind` is what makes the typed value show.
   */
  boundOverwrites?: boolean;
  /** Removes the binding on this field's prop, where the node's bindings are editable here. */
  unbind?: () => DocumentOperation | null;
  translated: boolean;
  canReset: boolean;
  /** Rendered id of the node the value is read from, so the canvas can point at it. */
  renderedId: string;
  options?: Array<string | number | boolean>;
  items?: ContentPath['items'];
  write: (value: unknown) => DocumentOperation | null;
  reset: () => DocumentOperation | null;
}

export interface ContentFieldOptions {
  locale: string;
  defaultLocale: string;
}

/**
 * The content an editor may change for a selection.
 *
 * A Component instance offers its content props. A node inside an instance
 * offers the instance's content props too — the editor clicked into "Section
 * Header", so they see everything Section Header lets a page say — plus the
 * node's own text and content attributes where no prop already covers them.
 * A page-owned node offers its own values.
 */
export function contentFields(index: SelectionIndex, selection: SelectionContext, options: ContentFieldOptions): ContentField[] {
  const translated = translating(options);
  const fields: ContentField[] = [];
  const instance = instanceView(index, selection, options.locale);

  const covered = new Set<string>();
  if (instance?.component) {
    for (const prop of instance.component.public_props) {
      if (publicPropRole(prop) !== 'content') continue;
      for (const target of publicPropTargetsOf(prop)) covered.add(`${target.node_id}:${target.prop}`);
      fields.push(propField(index, instance.renderedId, instance.node, prop, instance.base, instance.shown, translated, options.locale));
    }
  }

  if (selection.node.type !== 'component_instance') {
    const element = selection.node.type === 'element' ? index.elementCatalog.find((item) => item.tag === selection.node.props.tag) : undefined;
    const definition = index.definitions.get(selection.node.type);
    for (const path of contentPaths(selection.node, element, definition)) {
      if (selection.kind === 'master' && covered.has(`${selection.authoredId}:${path.path}`)) continue;
      fields.push(nodeField(index, selection, path, options));
    }
  }
  return fields;
}

const translating = (options: ContentFieldOptions): boolean => !!options.locale && !!options.defaultLocale && options.locale !== options.defaultLocale;

interface InstanceView {
  renderedId: string;
  node: DocumentNode;
  component: WebComponent | null;
  /** What the instance inherits, before this page's overrides and any translation. */
  base: DocumentNode | null;
  /** What the canvas shows, in the language. */
  shown: DocumentNode | null;
}

/**
 * The instance a selection speaks for — the instance itself, or the one a
 * Component part belongs to — with what the canvas shows where its props land.
 *
 * `shown` is the pipeline of `localizedCanvas` in small: the instance's own
 * translations, the Component resolved with this page's overrides, then the
 * Component's translations. Reading the authored text instead kept the default
 * language in a field whatever the canvas was switched to, and missed an
 * override laid over a prop's target.
 */
function instanceView(index: SelectionIndex, selection: SelectionContext, locale: string): InstanceView | null {
  const owner = selection.node.type === 'component_instance'
    ? { renderedId: selection.renderedId, node: selection.node, component: selection.component }
    : selection.owner && selection.kind === 'master'
      ? { renderedId: selection.owner.renderedId, node: selection.owner.node, component: selection.owner.component }
      : null;
  if (!owner) return null;
  const base = instanceFragment(owner.node, index.components, { localOverrides: false, theme: index.theme });
  const here = instanceFragment(localizeFragment(owner.node, locale), index.components, { localOverrides: true, theme: index.theme });
  return { ...owner, base, shown: here ? localizeFragment(here, locale) : null };
}

export interface LocalizedProp {
  /** What the canvas shows for this prop of the selection, in the language. */
  value: unknown;
  /** The default-language value under a translation being edited. */
  baseValue: unknown;
  /** A translation into the language holds the value. */
  translated: boolean;
  /** Stores a value where the canvas reads it; a page-level operation. */
  write: (value: unknown) => DocumentOperation | null;
}

/**
 * One prop of one node — `text`, `attributes.alt`, a built-in's own prop — as
 * the canvas shows it in a language, and the write that changes exactly that
 * node there. The Content fields and the Advanced inspector both go through
 * here, so no editor of a value can read or write past the language on screen.
 *
 * A Component part is read from the instance as the canvas resolves it — its
 * own value, not a prop's: one prop may drive several parts that say different
 * things — and written as this page's override of that part.
 */
export function localizedProp(index: SelectionIndex, selection: SelectionContext, path: string, options: ContentFieldOptions): LocalizedProp {
  const translated = translating(options);
  const node = selection.node;
  const authored = readPropPath(node.props, path);
  // The canvas lays `$i18n` over the value in whatever language it shows — the
  // default one too, where a Component authored in another language carries a
  // translation into it. A page's own node is written there too: a new authored
  // value under the translation would never show. (On a Component part the
  // override that is written drops the translation itself.)
  const translation = readTranslation(node, options.locale, path);
  const writesTranslation = translated || (translation !== undefined && selection.kind !== 'master');
  const part = selection.kind === 'master' ? instanceView(index, selection, options.locale)?.shown : null;
  const shownPart = part ? findNode(part, selection.authoredId) : null;
  return {
    value: shownPart ? readPropPath(shownPart.props, path) : translation !== undefined ? translation : authored,
    baseValue: translated ? authored : undefined,
    translated: translated && translation !== undefined,
    write: (value) => writesTranslation
      ? deepOperation(index, selection.renderedId, translationOperation(node, options.locale, path, value))
      : deepOperation(index, selection.renderedId, { type: 'updateProps', node_id: selection.renderedId, props: propsPatch(node, path, value) }),
  };
}

/** The field the canvas should open when a rendered node is clicked, if any. */
export function focusFieldFor(index: SelectionIndex, selection: SelectionContext): string | null {
  if (selection.node.type === 'component_instance') return null;
  const element = selection.node.type === 'element' ? index.elementCatalog.find((item) => item.tag === selection.node.props.tag) : undefined;
  const paths = contentPaths(selection.node, element, index.definitions.get(selection.node.type));
  const primary = primaryContentPath(paths);
  if (!primary) return null;
  if (selection.kind === 'master' && selection.owner?.component) {
    const prop = selection.owner.component.public_props.find((candidate) => publicPropRole(candidate) === 'content'
      && publicPropTargetsOf(candidate).some((target) => target.node_id === selection.authoredId && target.prop === primary));
    if (prop) return `prop:${prop.name}`;
  }
  return `${selection.renderedId}:${primary}`;
}

function propField(
  index: SelectionIndex, renderedId: string, instance: DocumentNode, prop: ComponentPublicProp,
  base: DocumentNode | null, shown: DocumentNode | null, translated: boolean, locale: string,
): ContentField {
  const publicProps = isRecord(instance.props.public_props) ? instance.props.public_props : {};
  const own = Object.prototype.hasOwnProperty.call(publicProps, prop.name);
  const authored = own ? publicProps[prop.name] : (base ? targetValue(base, prop) : undefined) ?? prop.default ?? '';
  const path = `public_props.${prop.name}`;
  // An override this page laid over the prop's target wins over the prop on
  // the canvas. The field shows and edits that value, or an edit would change
  // nothing anyone can see.
  const overrides = (instance.props.local_overrides ?? {}) as OverrideMap;
  const shadow = shadowingTarget(overrides, prop, locale);
  const translation = !translated ? undefined
    : shadow ? readTranslation({ ...instance, bindings: overrides[shadow.node_id]?.bindings ?? {} }, locale, shadow.prop)
      : readTranslation(instance, locale, path);
  const shownValue = shown ? targetValue(shown, prop) : undefined;
  const writeShadow = (value: unknown): DocumentOperation | null => {
    if (!shadow) return null;
    const current = overrides[shadow.node_id] ?? {};
    const translations = translationOperation({ ...instance, id: shadow.node_id, bindings: current.bindings ?? {} }, locale, shadow.prop, value);
    const bindings = translations.type === 'updateBindings' ? translations.bindings : {};
    const next: OverrideMap = { ...overrides, [shadow.node_id]: { ...current, bindings } };
    if (Object.keys(bindings).length === 0) delete next[shadow.node_id]!.bindings;
    return deepOperation(index, renderedId, { type: 'updateProps', node_id: renderedId, props: { local_overrides: next } });
  };
  return {
    key: `prop:${prop.name}`,
    label: prop.label || prop.name,
    kind: publicPropKind(prop),
    value: shownValue ?? (translation !== undefined ? translation : authored),
    baseValue: translated ? ((shadow ? readPropPath(overrides[shadow.node_id]?.props ?? {}, shadow.prop) : undefined) ?? authored) : undefined,
    inherited: !own && !shadow && translation === undefined,
    bound: targetBinding(base, prop),
    translated: translation !== undefined,
    canReset: translated ? translation !== undefined : own || !!shadow,
    renderedId,
    options: prop.options,
    items: prop.items,
    write: (value) => {
      // In another language the translation sits next to what the canvas shows:
      // on the override when one covers the target, else on the instance.
      if (translated) return shadow ? writeShadow(value) : deepOperation(index, renderedId, translationOperation(instance, locale, path, value));
      // In the default language the prop takes the value and lets go of the
      // override that hid it.
      return deepOperation(index, renderedId, {
        type: 'updateProps', node_id: renderedId,
        props: { public_props: { ...publicProps, [prop.name]: value }, ...(shadow ? { local_overrides: unshadow(overrides, prop, locale) } : {}) },
      });
    },
    reset: () => {
      if (translated) return shadow ? writeShadow(undefined) : deepOperation(index, renderedId, translationOperation(instance, locale, path, undefined));
      const next = { ...publicProps };
      delete next[prop.name];
      return deepOperation(index, renderedId, { type: 'updateProps', node_id: renderedId, props: { public_props: next, ...(shadow ? { local_overrides: unshadow(overrides, prop, locale) } : {}) } });
    },
  };
}

/**
 * The first target of a prop that an override of this instance covers in a
 * language, if any — with a value of its own, or with a translation into the
 * language (the Advanced inspector writes a part's translation there).
 */
function shadowingTarget(overrides: OverrideMap, prop: ComponentPublicProp, locale: string): { node_id: string; prop: string } | null {
  for (const target of publicPropTargetsOf(prop)) {
    const override = overrides[target.node_id];
    if (override?.props && readPropPath(override.props, target.prop) !== undefined) return target;
    const i18n = override?.bindings?.[I18N_BINDING];
    const values = isRecord(i18n) ? i18n[locale] : undefined;
    if (isRecord(values) && Object.prototype.hasOwnProperty.call(values, target.prop)) return target;
  }
  return null;
}

/** The overrides without what they lay over a prop's targets in a language — the prop shows again. */
function unshadow(overrides: OverrideMap, prop: ComponentPublicProp, locale: string): OverrideMap {
  let next = overrides;
  for (const target of publicPropTargetsOf(prop)) {
    const props = next[target.node_id]?.props;
    if (props && readPropPath(props, target.prop) !== undefined) {
      if (target.prop.startsWith('attributes.')) {
        const attributes = { ...(isRecord(props.attributes) ? props.attributes : {}) };
        delete attributes[target.prop.slice('attributes.'.length)];
        next = Object.keys(attributes).length > 0
          ? { ...next, [target.node_id]: { ...next[target.node_id], props: { ...props, attributes } } }
          : clearOverride(next, target.node_id, 'props', 'attributes');
      } else {
        next = clearOverride(next, target.node_id, 'props', target.prop);
      }
    }
    // So does the override's translation into this language; the other
    // languages keep theirs.
    const bindings = next[target.node_id]?.bindings;
    const i18n = bindings?.[I18N_BINDING];
    if (bindings && isRecord(i18n) && isRecord(i18n[locale]) && Object.prototype.hasOwnProperty.call(i18n[locale], target.prop)) {
      const translations: Record<string, unknown> = {};
      for (const [code, values] of Object.entries(i18n)) {
        if (!isRecord(values)) continue;
        const copy = { ...values };
        if (code === locale) delete copy[target.prop];
        if (Object.keys(copy).length > 0) translations[code] = copy;
      }
      const nextBindings = { ...bindings };
      if (Object.keys(translations).length > 0) nextBindings[I18N_BINDING] = translations;
      else delete nextBindings[I18N_BINDING];
      next = { ...next, [target.node_id]: { ...next[target.node_id], bindings: nextBindings } };
      if (Object.keys(nextBindings).length === 0) delete next[target.node_id]!.bindings;
      if (Object.keys(next[target.node_id]!).length === 0) {
        next = { ...next };
        delete next[target.node_id];
      }
    }
  }
  return next;
}

function nodeField(index: SelectionIndex, selection: SelectionContext, path: ContentPath, options: ContentFieldOptions): ContentField {
  const translated = translating(options);
  const locale = options.locale;
  const node = selection.node;
  const shown = localizedProp(index, selection, path.path, options);
  const translation = translated ? readTranslation(node, locale, path.path) : undefined;
  const overrides = selection.owner ? ((selection.owner.node.props.local_overrides ?? {}) as OverrideMap) : {};
  const overrideKey = path.path.startsWith('attributes.') ? 'attributes' : path.path;
  const overridden = selection.kind === 'master' && hasOverriddenValue(overrides, selection.authoredId, 'props', overrideKey);
  return {
    key: `${selection.renderedId}:${path.path}`,
    label: path.label,
    kind: path.kind,
    value: shown.value ?? '',
    baseValue: translated ? readPropPath(node.props, path.path) : undefined,
    inherited: selection.kind === 'master' && !overridden && translation === undefined,
    // Read from the node as the Component authored it: once this page
    // overrides the value, the effective node no longer carries the binding.
    bound: bindingSourceOf(selection.inherited ?? node, path.path),
    // A master node's field writes an instance override, which wins over the
    // binding. Anywhere else the write lands on the node that carries the
    // binding, so the data source still fills the prop at render.
    boundOverwrites: bindingSourceOf(selection.inherited ?? node, path.path) !== undefined && selection.kind !== 'master',
    unbind: bindingSourceOf(node, path.path) !== undefined && selection.kind !== 'master'
      ? () => {
        const next = { ...node.bindings };
        delete next[path.path];
        return deepOperation(index, selection.renderedId, { type: 'updateBindings', node_id: selection.renderedId, bindings: next, replace: true });
      }
      : undefined,
    translated: translation !== undefined,
    canReset: translated ? translation !== undefined : overridden,
    renderedId: selection.renderedId,
    options: path.options,
    items: path.items,
    write: shown.write,
    reset: () => {
      if (translated) return deepOperation(index, selection.renderedId, translationOperation(node, locale, path.path, undefined));
      if (!selection.origin || selection.kind !== 'master' || !selection.owner) return null;
      const next = clearOverride(overrides, selection.authoredId, 'props', overrideKey);
      return deepOperation(index, selection.owner.renderedId, { type: 'updateProps', node_id: selection.owner.renderedId, props: { local_overrides: next } });
    },
  };
}

/** Write one prop path as an `updateProps` patch — attributes are replaced as a map, like the resolvers merge them. */
function propsPatch(node: DocumentNode, path: string, value: unknown): Record<string, unknown> {
  if (path.startsWith('attributes.')) {
    const attributes = isRecord(node.props.attributes) ? node.props.attributes : {};
    return { attributes: { ...attributes, [path.slice('attributes.'.length)]: value } };
  }
  return { [path]: value };
}

function readTranslation(node: DocumentNode, locale: string, path: string): unknown {
  const translations = node.bindings[I18N_BINDING];
  if (!isRecord(translations)) return undefined;
  const values = translations[locale];
  return isRecord(values) && Object.prototype.hasOwnProperty.call(values, path) ? values[path] : undefined;
}

/**
 * A translation is data next to the content it translates: `$i18n[locale][path]`.
 * Writing it merges into the node's existing translations; `undefined` removes
 * the one entry so the default language shows through again.
 */
function translationOperation(node: DocumentNode, locale: string, path: string, value: unknown): DocumentOperation {
  const translations = isRecord(node.bindings[I18N_BINDING]) ? { ...(node.bindings[I18N_BINDING] as Record<string, unknown>) } : {};
  const current = isRecord(translations[locale]) ? { ...(translations[locale] as Record<string, unknown>) } : {};
  if (value === undefined) delete current[path];
  else current[path] = value;
  if (Object.keys(current).length === 0) delete translations[locale];
  else translations[locale] = current;
  const bindings = { ...node.bindings };
  if (Object.keys(translations).length === 0) delete bindings[I18N_BINDING];
  else bindings[I18N_BINDING] = translations;
  return { type: 'updateBindings', node_id: node.id, bindings, replace: true };
}

/** The data source a node's prop is bound to, if any. */
function bindingSourceOf(node: DocumentNode | null | undefined, path: string): string | undefined {
  const binding = node?.bindings[path];
  return isRecord(binding) && typeof binding.source === 'string' && binding.source !== '' ? binding.source : undefined;
}

/** The data source the Component binds a public prop's target to, if any. */
function targetBinding(fragment: DocumentNode | null, prop: ComponentPublicProp): string | undefined {
  if (!fragment) return undefined;
  for (const target of publicPropTargetsOf(prop)) {
    const source = bindingSourceOf(findNode(fragment, target.node_id), target.prop);
    if (source) return source;
  }
  return undefined;
}

function targetValue(fragment: DocumentNode, prop: ComponentPublicProp): unknown {
  for (const target of publicPropTargetsOf(prop)) {
    const node = findNode(fragment, target.node_id);
    if (!node) continue;
    const value = readPropPath(node.props, target.prop);
    if (value !== undefined && value !== null && value !== '') return value;
  }
  return undefined;
}

export interface FieldDrift {
  key: string;
  field: unknown;
  canvas: unknown;
}

/**
 * The fields of a selection that do not show what the canvas shows where they
 * write. Empty when the inspector and the canvas agree — which they must in
 * every language: a field that kept the default language while the canvas was
 * switched over is how authors overwrote the wrong text. `index.rendered` is
 * the canvas the fields are compared with (`localizedCanvas`). A bound value is
 * left out: data fills it after the authored value, on purpose.
 */
export function contentFieldDrift(index: SelectionIndex, selection: SelectionContext, fields: ContentField[]): FieldDrift[] {
  if (!index.rendered) return [];
  const rendered = index.rendered;
  const instance = selection.node.type === 'component_instance'
    ? { renderedId: selection.renderedId, component: selection.component }
    : selection.owner && selection.kind === 'master'
      ? { renderedId: selection.owner.renderedId, component: selection.owner.component }
      : null;
  const renderedIdOf = (ownerId: string, authoredId: string): string | null => {
    for (const [renderedId, origin] of index.origins) {
      if (origin.via === 'master' && origin.ownerId === ownerId && origin.authoredId === authoredId) return renderedId;
    }
    return null;
  };
  const drift: FieldDrift[] = [];
  for (const field of fields) {
    if (field.bound) continue;
    let target: { renderedId: string; path: string } | null = null;
    if (field.key.startsWith('prop:')) {
      const prop = instance?.component?.public_props.find((candidate) => `prop:${candidate.name}` === field.key);
      for (const candidate of prop ? publicPropTargetsOf(prop) : []) {
        const renderedId = renderedIdOf(instance!.renderedId, candidate.node_id);
        if (renderedId && findNode(rendered, renderedId)) { target = { renderedId, path: candidate.prop }; break; }
      }
    } else if (field.key.startsWith(`${field.renderedId}:`)) {
      target = { renderedId: field.renderedId, path: field.key.slice(field.renderedId.length + 1) };
    }
    const node = target ? findNode(rendered, target.renderedId) : null;
    if (!node || !target) continue;
    const canvas = readPropPath(node.props, target.path);
    if (comparable(canvas) !== comparable(field.value)) drift.push({ key: field.key, field: field.value, canvas });
  }
  return drift;
}

function comparable(value: unknown): string {
  if (value === undefined || value === null) return '';
  return typeof value === 'string' ? value : JSON.stringify(value);
}

// ── Canvas annotations ──────────────────────────────────────

export interface CanvasAnnotation {
  /** What the node is called, in product language. */
  label: string;
  /** The Component the node belongs to, when it is inside an instance. */
  context: string | null;
  /** Whether Content mode may select it. */
  editable: boolean;
  /** Prop path the canvas opens on a direct click, when the node carries content. */
  field: string | null;
  /** Rendered id of the enclosing instance. */
  instance: string | null;
  component: string | null;
  master: string | null;
  slot: string | null;
}

/**
 * What the canvas needs to know about every rendered node: its name, whether
 * Content mode may select it, and the selection metadata it carries as
 * `data-nc-*` attributes. Computed in the shell from the same classification
 * the inspector uses, so the two can never disagree about what is editable.
 */
/** The words a canvas annotation uses where a node has no name of its own. */
export interface CanvasWording {
  /** The template's content placeholder. */
  pageContent: string;
}

/* i18n-ignore-start — English for callers without a screen (tests) */
export const DEFAULT_CANVAS_WORDING: CanvasWording = { pageContent: 'Page content' };
/* i18n-ignore-end */

export function annotateCanvas(index: SelectionIndex, wording: CanvasWording = DEFAULT_CANVAS_WORDING): Map<string, CanvasAnnotation> {
  const annotations = new Map<string, CanvasAnnotation>();
  if (!index.rendered) return annotations;
  const componentNames = new Map(index.components.map((component) => [component.id, component]));
  const walk = (node: DocumentNode) => {
    const origin = index.origins.get(node.id) ?? null;
    const componentId = typeof node.metadata.component_id === 'string' ? node.metadata.component_id : null;
    const component = componentId ? componentNames.get(componentId) ?? null : null;
    const ownerNode = origin ? findNode(index.rendered!, origin.ownerId) : null;
    const ownerComponentId = ownerNode && typeof ownerNode.metadata.component_id === 'string' ? ownerNode.metadata.component_id : null;
    const ownerComponent = ownerComponentId ? componentNames.get(ownerComponentId) ?? null : null;
    let editable = false;
    let field: string | null = null;
    if (component) {
      editable = component.public_props.some((prop) => publicPropRole(prop) === 'content');
    } else if (node.type !== 'page') {
      const element = node.type === 'element' ? index.elementCatalog.find((item) => item.tag === node.props.tag) : undefined;
      const paths = contentPaths(node, element, index.definitions.get(node.type));
      editable = paths.length > 0;
      field = primaryContentPath(paths);
    }
    const element = node.type === 'element' ? index.elementCatalog.find((item) => item.tag === node.props.tag) : undefined;
    annotations.set(node.id, {
      label: component ? (node.name || component.name) : node.type === TEMPLATE_CONTENT_TYPE ? wording.pageContent : nodeLabel(node, element),
      context: ownerComponent?.name ?? null,
      editable,
      field,
      instance: origin?.ownerId ?? null,
      component: component?.identifier ?? ownerComponent?.identifier ?? null,
      master: origin?.via === 'master' ? origin.authoredId : null,
      slot: origin?.via === 'slot' ? origin.slotId ?? null : null,
    });
    for (const child of node.children) walk(child);
  };
  walk(index.rendered);
  return annotations;
}

/** The nearest rendered ancestor (or the node itself) that Content mode may select. */
export function nearestEditable(index: SelectionIndex, annotations: Map<string, CanvasAnnotation>, renderedId: string): string | null {
  let cursor: string | undefined = renderedId;
  while (cursor) {
    if (annotations.get(cursor)?.editable) return cursor;
    cursor = index.parents.get(cursor);
  }
  return null;
}

// ── Breadcrumb ──────────────────────────────────────────────

/** One step of the path to a selection — built from the hierarchy, drawn by the selection bar. */
export interface SelectionCrumb {
  renderedId: string | null;
  label: string;
  kind: 'root' | 'component' | 'slot' | 'element';
}

function isRecord(value: unknown): value is Record<string, unknown> {
  return !!value && typeof value === 'object' && !Array.isArray(value);
}
