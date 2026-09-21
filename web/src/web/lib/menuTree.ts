import type { MenuItemPageRef, MenuItemTree, WebMenuItem } from './webApi';

/**
 * Reading a menu tree without trusting it.
 *
 * The Navigation screen is the only place a broken menu can be repaired, so it
 * has to survive data that is wrong: a node missing its item, a link to a page
 * that was deleted, a row written by an older version of the API. Every value
 * the screen renders is resolved here, once, into a shape the components can
 * read without guarding — a node that cannot be made sense of is dropped, not
 * rendered as `undefined`.
 */

/** Matches the server's nesting limit; also bounds recursion over bad data. */
const MAX_DEPTH = 10;

/**
 * The words the normaliser puts where data is missing. The screen passes
 * them translated (`menuTreeWording(t)`); a caller without a screen — the
 * verification script, a test — gets English.
 */
export interface MenuTreeWording {
  /** An item that arrived without a label. */
  untitledItem: string;
  /** A page link whose page was deleted. */
  linkedPageMissing: string;
  /** An item with neither a page nor a URL. */
  noLink: string;
}

/* i18n-ignore-start — the English defaults for callers without a screen */
export const DEFAULT_MENU_TREE_WORDING: MenuTreeWording = {
  untitledItem: 'Untitled item',
  linkedPageMissing: 'Linked page no longer exists',
  noLink: 'No link set',
};
/* i18n-ignore-end */

/** The wording in the interface language. */
export function menuTreeWording(t: (key: string) => string): MenuTreeWording {
  return {
    untitledItem: t('web.navigation.untitled_item'),
    linkedPageMissing: t('web.navigation.linked_page_no_longer'),
    noLink: t('web.navigation.no_link_set'),
  };
}

export interface FlatMenuNode {
  node: MenuItemTree;
  depth: number;
}

const isRecord = (value: unknown): value is Record<string, unknown> =>
  typeof value === 'object' && value !== null && !Array.isArray(value);

const asString = (value: unknown): string | null =>
  typeof value === 'string' && value.trim() !== '' ? value : null;

function toPageRef(value: unknown): MenuItemPageRef | null {
  if (!isRecord(value)) return null;
  const id = asString(value.id);
  if (id === null) return null;
  const slug = asString(value.slug) ?? '';
  return {
    id,
    title: asString(value.title) ?? (slug !== '' ? slug : id),
    slug,
    path: asString(value.path) ?? `/${slug.replace(/^\/+/, '')}`,
    status: asString(value.status) ?? 'draft',
  };
}

function toItem(value: unknown, wording: MenuTreeWording): WebMenuItem | null {
  if (!isRecord(value)) return null;
  const id = asString(value.id);
  if (id === null) return null;

  return {
    id,
    menu_id: asString(value.menu_id) ?? '',
    website_id: asString(value.website_id) ?? '',
    workspace_id: asString(value.workspace_id) ?? '',
    parent_id: asString(value.parent_id),
    label: asString(value.label) ?? wording.untitledItem,
    url: asString(value.url),
    page_id: asString(value.page_id),
    position: typeof value.position === 'number' ? value.position : 0,
    target: value.target === '_blank' ? '_blank' : '_self',
    css_class: asString(value.css_class),
    is_active: value.is_active !== false,
    metadata: isRecord(value.metadata) ? value.metadata : {},
    created_at: asString(value.created_at) ?? '',
    updated_at: asString(value.updated_at),
    deleted_at: asString(value.deleted_at),
  };
}

function toNode(value: unknown, depth: number, seen: Set<string>, wording: MenuTreeWording): MenuItemTree | null {
  if (!isRecord(value) || depth > MAX_DEPTH) return null;

  // `{item, page, children}` is the current shape. A node that carries its
  // fields flat is a menu item written by an older API; read it as the item.
  const item = toItem(isRecord(value.item) ? value.item : value, wording);
  if (item === null || seen.has(item.id)) return null;
  seen.add(item.id);

  const rawChildren = Array.isArray(value.children) ? value.children : [];
  const children: MenuItemTree[] = [];
  for (const child of rawChildren) {
    const node = toNode(child, depth + 1, seen, wording);
    if (node !== null) children.push(node);
  }

  return { item, page: toPageRef(value.page), children };
}

/** Every node of a tree response that can be rendered, in order. */
export function normalizeMenuTree(raw: unknown, wording: MenuTreeWording = DEFAULT_MENU_TREE_WORDING): MenuItemTree[] {
  if (!Array.isArray(raw)) return [];

  const seen = new Set<string>();
  const tree: MenuItemTree[] = [];
  for (const entry of raw) {
    const node = toNode(entry, 0, seen, wording);
    if (node !== null) tree.push(node);
  }

  return tree;
}

/** The tree read top to bottom, each node with the depth it renders at. */
export function flattenMenuTree(tree: MenuItemTree[], depth = 0): FlatMenuNode[] {
  return tree.flatMap((node) => [{ node, depth }, ...flattenMenuTree(node.children, depth + 1)]);
}

/** The ids of a node and everything under it — what a delete takes with it. */
export function subtreeIds(node: MenuItemTree): string[] {
  return [node.item.id, ...node.children.flatMap(subtreeIds)];
}

/**
 * The siblings an item can move among, in render order.
 *
 * Taken from the tree rather than from the flat item list because the tree is
 * where an item with a missing parent has already been resolved to the root.
 */
export function siblingsOf(tree: MenuItemTree[], itemId: string): MenuItemTree[] {
  if (tree.some((node) => node.item.id === itemId)) return tree;

  for (const node of tree) {
    const found = siblingsOf(node.children, itemId);
    if (found.length > 0) return found;
  }

  return [];
}

/**
 * What an item links to, said in one line.
 *
 * A page link whose page is gone reads as broken rather than as a raw id: the
 * id is what the user needs to clear, not what they need to read.
 */
export function linkSummary(node: MenuItemTree, wording: MenuTreeWording = DEFAULT_MENU_TREE_WORDING): { text: string; broken: boolean } {
  if (node.item.page_id !== null) {
    return node.page !== null
      ? { text: `${node.page.title} · ${node.page.path}`, broken: false }
      : { text: wording.linkedPageMissing, broken: true };
  }

  return node.item.url !== null
    ? { text: node.item.url, broken: false }
    : { text: wording.noLink, broken: true };
}
