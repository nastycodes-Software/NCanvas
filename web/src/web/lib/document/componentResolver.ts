import type { ComponentNodeOverride, ComponentInstanceProps, WebComponent } from '../webApi';
import { createEmptyNode, type DocumentNode, type PageDocument } from './types';
import { generateNodeId } from './operations';
import { mergeClassStrings } from './componentAuthoring';
import type { TailwindTheme } from '../tailwind/theme';

/**
 * Where a rendered node comes from, so a click on the canvas can be traced
 * back to the place its values are authored.
 *
 * Rendered ids are scoped per instance (`node_<sha(instance:master)>`), and a
 * nested Component is scoped again by every enclosing instance, so the id on
 * the canvas says nothing on its own. This record does: `ownerId` is the
 * rendered id of the instance the node hangs off, `via` says whether the node
 * is part of that instance's Component master or page-owned content placed
 * into one of its slots, and `authoredId` is the id the node has where it is
 * authored — the master node id, or the id inside the slot content.
 *
 * A node with no entry is authored directly in the document.
 */
export interface RenderedOrigin {
  authoredId: string;
  /** Rendered id of the enclosing Component instance. */
  ownerId: string;
  via: 'master' | 'slot';
  slotId?: string;
}

export interface EffectiveDocument {
  document: PageDocument;
  /** Rendered id → the top-level document node that owns it (kept for drag/drop). */
  selectionOwners: Map<string, string>;
  /** Rendered id → where the node is authored. */
  origins: Map<string, RenderedOrigin>;
}

/**
 * What the canvas says inside an instance that cannot be rendered. Passed in
 * by the screen, in the interface language, because the resolver is plain
 * data code with no access to translations.
 */
export interface UnresolvedWording {
  missing: string;
  cycle: string;
  noRoot: string;
  name: string;
}

/**
 * `theme` is the theme the document renders with. The classes a variant or a
 * local override sets are merged over the master's under it — see
 * `mergeClassStrings()` — so the canvas settles class conflicts exactly as the
 * published page does.
 */
export function resolveComponentInstances(document: PageDocument, components: WebComponent[], wording: UnresolvedWording, theme?: TailwindTheme): EffectiveDocument {
  const catalog: Catalog = { components: new Map(components.map((component) => [component.id, component])), wording, theme };
  const selectionOwners = new Map<string, string>();
  const origins = new Map<string, RenderedOrigin>();
  return {
    document: { ...document, root: resolveNode(document.root, catalog, [], selectionOwners, origins) },
    selectionOwners,
    origins,
  };
}

export function resolveComponentInstance(instance: DocumentNode, components: WebComponent[], wording: UnresolvedWording, theme?: TailwindTheme): DocumentNode {
  return resolveInstance(instance, { components: new Map(components.map((component) => [component.id, component])), wording, theme }, [], new Map(), new Map());
}

/** The component catalogue the recursion reads, with the wording it renders failures in. */
interface Catalog {
  components: Map<string, WebComponent>;
  wording: UnresolvedWording;
  /** The theme class overrides are merged under. */
  theme?: TailwindTheme;
}

/** The rendered id a master node gets inside one instance — the same rule the server applies. */
export function scopedNodeId(instanceId: string, masterId: string): string {
  return `node_${sha256(`${instanceId}:${masterId}`).slice(0, 24)}`;
}

/**
 * What this instance would look like with no local overrides — the values it
 * inherits.
 *
 * The Instance Inspector needs both this and the effective result to say which
 * values are inherited and which the instance changed. Node ids stay the
 * master's, because that is what an override is keyed by.
 */
export function instanceInheritedFragment(instance: DocumentNode, components: WebComponent[], wording: UnresolvedWording, theme?: TailwindTheme): DocumentNode | null {
  const catalog: Catalog = { components: new Map(components.map((component) => [component.id, component])), wording, theme };
  const values = instance.props as Partial<ComponentInstanceProps>;
  const componentId = typeof values.component_id === 'string' ? values.component_id : '';
  const component = catalog.components.get(componentId);
  if (!component || component.document.root.children.length !== 1) return null;

  const variantId = typeof values.variant_id === 'string' ? values.variant_id : 'default';
  const variant = component.variants.find((item) => item.id === variantId);
  const publicValues = isRecord(values.public_props) ? values.public_props : {};

  let fragment = structuredClone(component.document.root.children[0]);
  fragment = applyOverrides(fragment, variant?.node_overrides ?? {}, catalog.theme);
  const inherited = resolvePublicProps(fragment, component, publicValues);
  fragment = applyPublicProps(fragment, component, inherited.applied);
  fragment = applySlots(fragment, component, isRecord(values.slots) ? values.slots : {});
  fragment = applyConditions(fragment, inherited.context);
  return resolveNode(fragment, catalog, [componentId], new Map(), new Map());
}

export function detachComponentInstance(instance: DocumentNode, components: WebComponent[], wording: UnresolvedWording, theme?: TailwindTheme): DocumentNode {
  return freshIds(resolveComponentInstance(instance, components, wording, theme));
}

function resolveNode(node: DocumentNode, catalog: Catalog, stack: string[], owners: Map<string, string>, origins: Map<string, RenderedOrigin>): DocumentNode {
  if (node.type === 'component_instance') return resolveInstance(node, catalog, stack, owners, origins);
  return { ...node, children: node.children.map((child) => resolveNode(child, catalog, stack, owners, origins)) };
}

/** Marker for "this instance" while its origins are still keyed by pre-scope ids. */
const SELF = '';

function resolveInstance(instance: DocumentNode, catalog: Catalog, stack: string[], owners: Map<string, string>, origins: Map<string, RenderedOrigin>): DocumentNode {
  const values = instance.props as Partial<ComponentInstanceProps>;
  const componentId = typeof values.component_id === 'string' ? values.component_id : '';
  const component = catalog.components.get(componentId);
  if (!component || stack.includes(componentId) || component.document.root.children.length !== 1) {
    return unresolvedInstance(instance, !component
      ? catalog.wording.missing
      : stack.includes(componentId)
        ? catalog.wording.cycle
        : catalog.wording.noRoot, catalog.wording.name);
  }

  const variantId = typeof values.variant_id === 'string' ? values.variant_id : 'default';
  const variant = component.variants.find((item) => item.id === variantId);
  const publicValues = isRecord(values.public_props) ? values.public_props : {};

  let fragment = structuredClone(component.document.root.children[0]);
  fragment = applyOverrides(fragment, variant?.node_overrides ?? {}, catalog.theme);
  const { context: componentContext, applied } = resolvePublicProps(fragment, component, publicValues);
  fragment = applyPublicProps(fragment, component, applied);
  // Origins are collected with the ids the nodes have inside this fragment and
  // re-keyed once the fragment is scoped, so nested instances can register
  // their own subtree without knowing how many instances enclose them.
  const local = new Map<string, RenderedOrigin>();
  forEachNode(fragment, (node) => local.set(node.id, { authoredId: node.id, ownerId: SELF, via: 'master' }));
  const slotValues = isRecord(values.slots) ? values.slots : {};
  for (const slot of component.slots) {
    if (!Array.isArray(slotValues[slot.id])) continue;
    for (const raw of slotValues[slot.id] as unknown[]) {
      if (isDocumentNode(raw)) forEachNode(raw, (node) => local.set(node.id, { authoredId: node.id, ownerId: SELF, via: 'slot', slotId: slot.id }));
    }
  }
  fragment = applySlots(fragment, component, slotValues);
  fragment = applyOverrides(fragment, isRecord(values.local_overrides) ? values.local_overrides as Record<string, ComponentNodeOverride> : {}, catalog.theme);
  fragment = applyConditions(fragment, componentContext);
  fragment = resolveNode(fragment, catalog, [...stack, componentId], owners, local);
  fragment = scopeIds(fragment, instance.id, instance.id, owners);
  owners.set(instance.id, instance.id);
  for (const [id, origin] of local) {
    origins.set(scopedNodeId(instance.id, id), {
      ...origin,
      ownerId: origin.ownerId === SELF ? instance.id : scopedNodeId(instance.id, origin.ownerId),
    });
  }

  return {
    ...fragment,
    id: instance.id,
    name: instance.name ?? fragment.name,
    styles: { ...fragment.styles, ...instance.styles },
    responsiveStyles: mergeResponsiveStyles(fragment.responsiveStyles, instance.responsiveStyles),
    visibility: instance.visibility,
    metadata: { ...fragment.metadata, ...instance.metadata, master_node_id: component.document.root.children[0].id, component_id: componentId, component_identifier: component.identifier, component_revision: component.revision, component_context: componentContext },
    // The instance's own classes are applied over the Component's, as on the
    // server, so an instance-level utility wins the conflict against the master.
    classes: mergeClassStrings(fragment.classes ?? '', instance.classes, catalog.theme),
  };
}

/**
 * Binding key a Component uses to make part of its structure conditional on one
 * of its public props — mirrors `WebComponentResolver::CONDITION_BINDING`.
 */
export const CONDITION_BINDING = '$when';

/**
 * Remove the branches this instance's prop values switch off.
 *
 * A prop-driven choice — text branding or a logo, say — removes the structure it
 * does not use instead of hiding it with a class, so the canvas shows exactly
 * the tree the published page will contain.
 */
function applyConditions(node: DocumentNode, values: Record<string, unknown>): DocumentNode {
  return {
    ...node,
    children: node.children
      .filter((child) => conditionHolds(child, values))
      .map((child) => applyConditions(child, values)),
  };
}

function conditionHolds(node: DocumentNode, values: Record<string, unknown>): boolean {
  const condition = node.bindings[CONDITION_BINDING];
  if (!isRecord(condition) || typeof condition.prop !== 'string') return true;
  const actual = values[condition.prop];
  if (Object.prototype.hasOwnProperty.call(condition, 'equals')) return actual === condition.equals;
  if (Object.prototype.hasOwnProperty.call(condition, 'not_equals')) return actual !== condition.not_equals;
  return true;
}

/**
 * One instance's fragment before nested Components are expanded and before
 * ids are scoped: master node ids are intact, nested instances are still
 * `component_instance` nodes with their effective props, and slot content sits
 * under its slot target with its own ids.
 *
 * This is the view an editor needs to address a value *where it is authored*.
 * With `localOverrides` off it is what the instance inherits; with it on, what
 * the instance shows.
 */
export function instanceFragment(instance: DocumentNode, components: WebComponent[], options: { localOverrides: boolean; theme?: TailwindTheme }): DocumentNode | null {
  const values = instance.props as Partial<ComponentInstanceProps>;
  const componentId = typeof values.component_id === 'string' ? values.component_id : '';
  const component = components.find((candidate) => candidate.id === componentId);
  if (!component || component.document.root.children.length !== 1) return null;

  const variantId = typeof values.variant_id === 'string' ? values.variant_id : 'default';
  const variant = component.variants.find((item) => item.id === variantId);
  const publicValues = isRecord(values.public_props) ? values.public_props : {};

  let fragment = structuredClone(component.document.root.children[0]);
  fragment = applyOverrides(fragment, variant?.node_overrides ?? {}, options.theme);
  const resolved = resolvePublicProps(fragment, component, publicValues);
  fragment = applyPublicProps(fragment, component, resolved.applied);
  fragment = applySlots(fragment, component, isRecord(values.slots) ? values.slots : {});
  if (options.localOverrides) {
    fragment = applyOverrides(fragment, isRecord(values.local_overrides) ? values.local_overrides as Record<string, ComponentNodeOverride> : {}, options.theme);
  }
  return applyConditions(fragment, resolved.context);
}

function applyOverrides(node: DocumentNode, overrides: Record<string, ComponentNodeOverride>, theme: TailwindTheme | undefined): DocumentNode {
  const current = overrides[node.id];
  const mapped = { ...node, children: node.children.map((child) => applyOverrides(child, overrides, theme)) };
  if (!current) return mapped;
  return {
    ...mapped,
    name: typeof current.name === 'string' ? current.name : mapped.name,
    classes: mergeClassStrings(mapped.classes ?? '', current.classes, theme),
    props: { ...mapped.props, ...current.props },
    styles: { ...mapped.styles, ...current.styles },
    responsiveStyles: mergeResponsiveStyles(mapped.responsiveStyles, current.responsiveStyles),
    visibility: { ...mapped.visibility, ...current.visibility },
    bindings: { ...unbind(mapped.bindings, propPathsOf(current.props ?? {})), ...current.bindings },
    metadata: { ...mapped.metadata, ...current.metadata },
  };
}

/**
 * A value the instance sets wins over a binding the Component authored for
 * the same prop — mirrors `WebComponentResolver::unbind()`. Otherwise the
 * canvas would write the data value back over a page's edit and the edit
 * would look ignored. Bindings for props the instance leaves alone stay live.
 */
function unbind(bindings: Record<string, unknown>, paths: string[]): Record<string, unknown> {
  if (paths.length === 0) return bindings;
  const next = { ...bindings };
  for (const path of paths) delete next[path];
  // The master's translation of the same prop would otherwise be laid over the
  // instance's value when the resolved tree is localized.
  const i18n = next['$i18n'];
  if (isRecord(i18n)) {
    const translated: Record<string, unknown> = {};
    for (const [locale, values] of Object.entries(i18n)) {
      if (!isRecord(values)) {
        translated[locale] = values;
        continue;
      }
      const copy = { ...values };
      for (const path of paths) delete copy[path];
      translated[locale] = copy;
    }
    next['$i18n'] = translated;
  }
  return next;
}

/** The prop paths a props patch sets, in binding notation — a replaced `attributes` map names each attribute it carries. */
function propPathsOf(props: Record<string, unknown>): string[] {
  const paths: string[] = [];
  for (const [key, value] of Object.entries(props)) {
    if (key === 'attributes' && isRecord(value)) {
      for (const attribute of Object.keys(value)) paths.push(`attributes.${attribute}`);
      continue;
    }
    paths.push(key);
  }
  return paths;
}

/**
 * Split public props into what the instance chose and what it inherits.
 *
 * A prop the instance has not set keeps whatever the Component authors, so a
 * later master edit still reaches every usage; only a chosen value — or a
 * declared default where the target has nothing to inherit — is written over
 * the authored content.
 */
function resolvePublicProps(
  fragment: DocumentNode,
  component: WebComponent,
  instanceValues: Record<string, unknown>,
): { context: Record<string, unknown>; applied: Record<string, unknown> } {
  const context: Record<string, unknown> = {};
  const applied: Record<string, unknown> = {};
  for (const definition of component.public_props) {
    if (Object.prototype.hasOwnProperty.call(instanceValues, definition.name)) {
      context[definition.name] = instanceValues[definition.name];
      applied[definition.name] = instanceValues[definition.name];
      continue;
    }
    const authored = authoredPropValue(fragment, definition);
    if (authored !== undefined && authored !== null) {
      context[definition.name] = authored;
    } else if (Object.prototype.hasOwnProperty.call(definition, 'default')) {
      context[definition.name] = definition.default;
      applied[definition.name] = definition.default;
    }
  }
  return { context, applied };
}

/**
 * The value a prop reads from the Component itself, or nothing.
 *
 * An empty target has nothing to inherit, so a declared default wins over it —
 * the same rule `WebComponentResolver::authoredPropValue()` applies on the
 * server, so the canvas and the published page agree about which one shows.
 */
function authoredPropValue(fragment: DocumentNode, definition: WebComponent['public_props'][number]): unknown {
  for (const target of publicPropTargets(definition)) {
    const node = findNodeById(fragment, target.node_id);
    if (!node) continue;
    const value = readPropPath(node.props, target.prop);
    if (value !== undefined && value !== null && value !== '') return value;
  }
  return undefined;
}

function findNodeById(node: DocumentNode, nodeId: string): DocumentNode | null {
  if (node.id === nodeId) return node;
  for (const child of node.children) {
    const found = findNodeById(child, nodeId);
    if (found) return found;
  }
  return null;
}

function readPropPath(props: Record<string, unknown>, path: string): unknown {
  const segments = path.split('.');
  if (segments.length === 1) return props[path];
  return segments.length === 2 && segments[0] === 'attributes' && isRecord(props.attributes)
    ? props.attributes[segments[1]]
    : undefined;
}

function applyPublicProps(fragment: DocumentNode, component: WebComponent, values: Record<string, unknown>): DocumentNode {
  let result = fragment;
  for (const definition of component.public_props) {
    if (!Object.prototype.hasOwnProperty.call(values, definition.name)) continue;
    for (const target of publicPropTargets(definition)) {
      result = mapNode(result, target.node_id, (node) => ({
        ...node,
        props: setPropPath(node.props, target.prop, values[definition.name]),
        bindings: unbind(node.bindings, [target.prop]),
      }));
    }
  }
  return result;
}

function publicPropTargets(definition: WebComponent['public_props'][number]): Array<{ node_id: string; prop: string }> {
  if (Array.isArray(definition.targets)) return definition.targets;
  const legacy = definition as unknown as { target_node_id?: unknown; target_prop?: unknown };
  return typeof legacy.target_node_id === 'string' && typeof legacy.target_prop === 'string'
    ? [{ node_id: legacy.target_node_id, prop: legacy.target_prop }]
    : [];
}

function setPropPath(props: Record<string, unknown>, path: string, value: unknown): Record<string, unknown> {
  const segments = path.split('.');
  if (segments.length !== 2 || segments[0] !== 'attributes' || !segments[1]) return { ...props, [path]: value };
  const attributes = props.attributes && typeof props.attributes === 'object' && !Array.isArray(props.attributes) ? props.attributes as Record<string, unknown> : {};
  return { ...props, attributes: { ...attributes, [segments[1]]: value } };
}

function applySlots(fragment: DocumentNode, component: WebComponent, values: Record<string, unknown>): DocumentNode {
  let result = fragment;
  for (const slot of component.slots) {
    if (!Array.isArray(values[slot.id])) continue;
    const children = (values[slot.id] as unknown[]).filter(isDocumentNode).map((node) => structuredClone(node));
    result = mapNode(result, slot.target_node_id, (node) => ({ ...node, children }));
  }
  return result;
}

function forEachNode(node: DocumentNode, visit: (node: DocumentNode) => void): void {
  visit(node);
  for (const child of node.children) forEachNode(child, visit);
}

function scopeIds(node: DocumentNode, instanceId: string, ownerId: string, owners: Map<string, string>): DocumentNode {
  const masterId = node.id;
  const id = scopedNodeId(instanceId, masterId);
  owners.set(id, ownerId);
  return { ...node, id, metadata: { ...node.metadata, master_node_id: masterId }, children: node.children.map((child) => scopeIds(child, instanceId, ownerId, owners)) };
}

function freshIds(node: DocumentNode): DocumentNode {
  const metadata = { ...node.metadata };
  delete metadata.master_node_id;
  delete metadata.component_id;
  delete metadata.component_identifier;
  delete metadata.component_revision;
  return { ...node, id: generateNodeId(), metadata, children: node.children.map(freshIds) };
}

/**
 * A visible, inert stand-in for an instance that cannot be resolved.
 *
 * One broken reference must not take the editor down with it: the rest of the
 * document keeps rendering, and the affected spot says what is wrong so it can
 * be selected, replaced or removed.
 */
function unresolvedInstance(instance: DocumentNode, message: string, fallbackName: string): DocumentNode {
  return {
    ...createEmptyNode({
      id: instance.id,
      type: 'element',
      name: instance.name ?? fallbackName,
      props: { tag: 'div', text: '', attributes: { role: 'note' } },
      styles: {
        padding: '16px',
        border_width: '1px',
        border_style: 'dashed',
        border_color: '#dc2626',
        border_radius: '8px',
        color: '#b91c1c',
        background_color: 'rgba(220,38,38,.05)',
      },
      metadata: { ...instance.metadata, unresolved: true },
    }),
    children: [
      createEmptyNode({ id: `${instance.id}_error`, type: 'element', props: { tag: 'p', text: message, attributes: {} } }),
    ],
  };
}

function mapNode(node: DocumentNode, id: string, update: (node: DocumentNode) => DocumentNode): DocumentNode {
  if (node.id === id) return update(node);
  return { ...node, children: node.children.map((child) => mapNode(child, id, update)) };
}

function isRecord(value: unknown): value is Record<string, unknown> { return !!value && typeof value === 'object' && !Array.isArray(value); }
function isDocumentNode(value: unknown): value is DocumentNode { return isRecord(value) && typeof value.id === 'string' && typeof value.type === 'string' && Array.isArray(value.children); }
function mergeResponsiveStyles(
  base: DocumentNode['responsiveStyles'],
  overrides: DocumentNode['responsiveStyles'] | undefined,
): DocumentNode['responsiveStyles'] {
  if (!overrides) return { ...base };
  return {
    ...base,
    ...(overrides.desktop ? { desktop: { ...base.desktop, ...overrides.desktop } } : {}),
    ...(overrides.tablet ? { tablet: { ...base.tablet, ...overrides.tablet } } : {}),
    ...(overrides.mobile ? { mobile: { ...base.mobile, ...overrides.mobile } } : {}),
  };
}

// Synchronous SHA-256 keeps scoped canvas IDs identical to the backend resolver.
export function sha256(value: string): string {
  const rightRotate = (n: number, amount: number) => (n >>> amount) | (n << (32 - amount));
  const words: number[] = [];
  const ascii = unescape(encodeURIComponent(value));
  const bitLength = ascii.length * 8;
  for (let i = 0; i < ascii.length; i++) words[i >> 2] = (words[i >> 2] ?? 0) | ascii.charCodeAt(i) << (24 - (i % 4) * 8);
  words[bitLength >> 5] = (words[bitLength >> 5] ?? 0) | 0x80 << (24 - bitLength % 32);
  words[((bitLength + 64 >> 9) << 4) + 15] = bitLength;
  const hash = [0x6a09e667, 0xbb67ae85, 0x3c6ef372, 0xa54ff53a, 0x510e527f, 0x9b05688c, 0x1f83d9ab, 0x5be0cd19];
  const constants = [
    0x428a2f98,0x71374491,0xb5c0fbcf,0xe9b5dba5,0x3956c25b,0x59f111f1,0x923f82a4,0xab1c5ed5,
    0xd807aa98,0x12835b01,0x243185be,0x550c7dc3,0x72be5d74,0x80deb1fe,0x9bdc06a7,0xc19bf174,
    0xe49b69c1,0xefbe4786,0x0fc19dc6,0x240ca1cc,0x2de92c6f,0x4a7484aa,0x5cb0a9dc,0x76f988da,
    0x983e5152,0xa831c66d,0xb00327c8,0xbf597fc7,0xc6e00bf3,0xd5a79147,0x06ca6351,0x14292967,
    0x27b70a85,0x2e1b2138,0x4d2c6dfc,0x53380d13,0x650a7354,0x766a0abb,0x81c2c92e,0x92722c85,
    0xa2bfe8a1,0xa81a664b,0xc24b8b70,0xc76c51a3,0xd192e819,0xd6990624,0xf40e3585,0x106aa070,
    0x19a4c116,0x1e376c08,0x2748774c,0x34b0bcb5,0x391c0cb3,0x4ed8aa4a,0x5b9cca4f,0x682e6ff3,
    0x748f82ee,0x78a5636f,0x84c87814,0x8cc70208,0x90befffa,0xa4506ceb,0xbef9a3f7,0xc67178f2,
  ];
  for (let offset = 0; offset < words.length; offset += 16) {
    const schedule = Array.from({ length: 16 }, (_, i) => words[offset + i] ?? 0);
    for (let i = 16; i < 64; i++) {
      const x = schedule[i - 15]; const y = schedule[i - 2];
      schedule[i] = (schedule[i - 16] + (rightRotate(x, 7) ^ rightRotate(x, 18) ^ (x >>> 3)) + schedule[i - 7] + (rightRotate(y, 17) ^ rightRotate(y, 19) ^ (y >>> 10))) | 0;
    }
    let [a, b, c, d, e, f, g, h] = hash;
    for (let i = 0; i < 64; i++) {
      const t1 = (h + (rightRotate(e, 6) ^ rightRotate(e, 11) ^ rightRotate(e, 25)) + ((e & f) ^ (~e & g)) + constants[i] + schedule[i]) | 0;
      const t2 = ((rightRotate(a, 2) ^ rightRotate(a, 13) ^ rightRotate(a, 22)) + ((a & b) ^ (a & c) ^ (b & c))) | 0;
      h = g; g = f; f = e; e = (d + t1) | 0; d = c; c = b; b = a; a = (t1 + t2) | 0;
    }
    [a, b, c, d, e, f, g, h].forEach((item, i) => { hash[i] = (hash[i] + item) | 0; });
  }
  return hash.map((item) => (item >>> 0).toString(16).padStart(8, '0')).join('');
}
