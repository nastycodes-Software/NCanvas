import type { DocumentNode, PageDocument } from './types';
import { sha256 } from './componentResolver';

export type BindingContext = Record<string, unknown>;
export interface ResolvedBindingDocument { document: PageDocument; selectionOwners: Map<string, string> }
// Kept in sync with DocumentBindingResolver::PAGE_SOURCES — a source the two
// renderers disagree about silently changes what the Builder shows.
const PAGE_SOURCES = new Set(['page.title', 'page.slug', 'page.path', 'page.description', 'page.seo_title', 'page.seo_description', 'page.locale', 'page.locales', 'page.url']);

export function resolveDocumentBindings(document: PageDocument, context: BindingContext): PageDocument {
  return resolveDocumentBindingsWithScopes(document, context).document;
}

export function resolveDocumentBindingsWithScopes(document: PageDocument, context: BindingContext, existingOwners = new Map<string, string>()): ResolvedBindingDocument {
  const owners = new Map(existingOwners);
  let count = 0;
  const roots = resolveNode(document.root, [context], '', owners, existingOwners, () => {
    count += 1;
    if (count > 5000) throw new Error('Resolved document exceeds the maximum node count.'); // i18n-ignore: hard limit, the server refuses the same document with a translated message
  }, false);
  if (roots.length !== 1) throw new Error('The document root cannot be repeated.'); // i18n-ignore: hard limit, the server refuses the same document with a translated message
  return { document: { ...document, root: roots[0] }, selectionOwners: owners };
}

function resolveNode(node: DocumentNode, scopes: BindingContext[], scopeToken: string, owners: Map<string, string>, sourceOwners: Map<string, string>, increment: () => void, skipRepeat: boolean): DocumentNode[] {
  const componentContext = isRecord(node.metadata.component_context) ? node.metadata.component_context : null;
  const activeScopes = componentContext ? [...scopes, { component: componentContext }] : scopes;
  const repeat = !skipRepeat && isRecord(node.bindings.$repeat) ? node.bindings.$repeat : null;
  if (repeat && typeof repeat.source === 'string') {
    const lookup = lookupValue(repeat.source, activeScopes);
    if (!lookup.found || !Array.isArray(lookup.value)) return [];
    const items = filterItems(lookup.value, repeat.filter);
    if (items.length > 1000) throw new Error(`Repeat [${node.id}] exceeds the maximum of 1000 items.`); // i18n-ignore: hard limit, the server refuses the same document with a translated message
    const alias = typeof repeat.as === 'string' && /^[a-z][a-z0-9_]*$/i.test(repeat.as) ? repeat.as : 'item';
    const keyPath = typeof repeat.key === 'string' ? repeat.key.trim() : '';
    const duplicates = new Map<string, number>();
    return items.flatMap((item, index) => {
      const keyed = keyPath ? walkPath(item, keyPath.split('.')) : { found: false, value: undefined };
      const key = keyed.found && (keyed.value == null || ['string', 'number', 'boolean'].includes(typeof keyed.value)) ? `${typeof keyed.value}:${String(keyed.value)}` : `index:${index}`;
      const ordinal = duplicates.get(key) ?? 0; duplicates.set(key, ordinal + 1);
      const occurrence = sha256(`${scopeToken}\0${node.id}\0${key}\0${ordinal}`);
      const owner = sourceOwners.get(node.id) ?? (typeof node.metadata.repeat_template_id === 'string' ? node.metadata.repeat_template_id : node.id);
      const copy = reidentify(node, occurrence, owner, owners, sourceOwners);
      const bindings = { ...copy.bindings }; delete bindings.$repeat;
      const prepared = { ...copy, bindings, metadata: { ...copy.metadata, repeat_template_id: node.id, repeat_index: index } };
      return resolveNode(prepared, [...activeScopes, { [alias]: item, item, index }], occurrence, owners, sourceOwners, increment, true);
    });
  }

  let props = { ...node.props };
  for (const [target, raw] of Object.entries(node.bindings)) {
    // `$when` belongs to Component resolution, which has already applied it.
    if (target === '$repeat' || target === '$when' || !isRecord(raw) || typeof raw.source !== 'string') continue;
    const value = lookupValue(raw.source, activeScopes);
    if (value.found) props = setPropPath(props, target, decorate(value.value, raw));
  }
  const children = node.children.flatMap((child) => resolveNode(child, activeScopes, scopeToken, owners, sourceOwners, increment, false));
  increment();
  return [{ ...node, props, children }];
}

// Kept in sync with DocumentBindingResolver::SCOPE_PREFIXES: `component.` is an
// instance's public props, `data.` what a plugin adds (`ncanvas_scope`), the
// others what WordPress and WooCommerce know (`NCanvas\\Scopes`).
const SCOPE_PREFIXES = ['component.', 'data.', 'site.', 'post.', 'posts', 'archive.', 'shop.', 'product.', 'category.'];

/**
 * A value binding's `prefix`/`suffix` wrap a scalar value (`#` + a section
 * key, `tel:` + a number). Empty and non-scalar values pass through untouched.
 */
function decorate(value: unknown, binding: Record<string, unknown>): unknown {
  const prefix = typeof binding.prefix === 'string' ? binding.prefix : '';
  const suffix = typeof binding.suffix === 'string' ? binding.suffix : '';
  if ((prefix === '' && suffix === '') || value === '' || value === false || value === null || value === undefined) return value;
  if (typeof value !== 'string' && typeof value !== 'number' && typeof value !== 'boolean') return value;
  return `${prefix}${value}${suffix}`;
}

/**
 * `$repeat.filter = {path, equals?}` keeps the items whose value at `path`
 * equals `equals`, or is truthy when no comparison value is given.
 */
function filterItems(items: unknown[], filter: unknown): unknown[] {
  if (!isRecord(filter) || typeof filter.path !== 'string' || filter.path.trim() === '') return items;
  const segments = filter.path.trim().split('.');
  const hasComparison = Object.prototype.hasOwnProperty.call(filter, 'equals');
  return items.filter((item) => {
    const value = walkPath(item, segments);
    if (!value.found) return false;
    return hasComparison ? value.value === filter.equals : !!value.value;
  });
}

function lookupValue(path: string, scopes: BindingContext[]): { found: boolean; value: unknown } {
  for (let i = scopes.length - 1; i >= 0; i--) {
    if (i === 0 && !PAGE_SOURCES.has(path) && !SCOPE_PREFIXES.some((prefix) => path.startsWith(prefix))) continue;
    if (Object.prototype.hasOwnProperty.call(scopes[i], path)) return { found: true, value: scopes[i][path] };
    const value = walkPath(scopes[i], path.split('.'));
    if (value.found) return value;
  }
  return { found: false, value: undefined };
}

function walkPath(value: unknown, segments: string[]): { found: boolean; value: unknown } {
  let current = value;
  for (const segment of segments) {
    if (!segment || !isRecord(current) || !Object.prototype.hasOwnProperty.call(current, segment)) return { found: false, value: undefined };
    current = current[segment];
  }
  return { found: true, value: current };
}

function reidentify(node: DocumentNode, occurrence: string, owner: string, owners: Map<string, string>, sourceOwners: Map<string, string>): DocumentNode {
  const sourceId = node.id;
  const id = `node_${sha256(`${occurrence}\0${sourceId}`).slice(0, 24)}`;
  owners.set(id, sourceOwners.get(sourceId) ?? owner);
  return { ...node, id, metadata: { ...node.metadata, repeat_template_id: typeof node.metadata.repeat_template_id === 'string' ? node.metadata.repeat_template_id : sourceId }, children: node.children.map((child) => reidentify(child, occurrence, owner, owners, sourceOwners)) };
}

function setPropPath(props: Record<string, unknown>, path: string, value: unknown): Record<string, unknown> {
  const segments = path.split('.');
  if (segments.length !== 2 || segments[0] !== 'attributes' || !segments[1]) return { ...props, [path]: value };
  const attributes = isRecord(props.attributes) ? props.attributes : {};
  return { ...props, attributes: { ...attributes, [segments[1]]: value } };
}

function isRecord(value: unknown): value is Record<string, unknown> { return !!value && typeof value === 'object' && !Array.isArray(value); }
