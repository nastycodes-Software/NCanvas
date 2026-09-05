/**
 * Pure document tree operations — the client mirror of
 * NCanvas\Engine\Document\DocumentOperations.
 *
 * All functions are pure (return new trees) and throw DocumentOpError on
 * invalid input, mirroring the backend contract so local edits and server
 * validation agree.
 */

import {
  createEmptyNode,
  type DocumentNode,
  type DocumentOperation,
  type PageDocument,
} from './types';

/**
 * An operation the document refuses. Carries a translation key and its
 * parameters rather than a sentence; the editor says it in the interface
 * language (`t(error.key, error.params)`).
 */
export class DocumentOpError extends Error {
  readonly key: string;
  readonly params: Record<string, string | number>;

  constructor(key: string, params: Record<string, string | number> = {}) {
    super(key);
    this.name = 'DocumentOpError';
    this.key = key;
    this.params = params;
  }
}

export interface ComponentContract {
  type: string;
  allowed_parents: string[] | null;
  allowed_children: string[] | null;
  default_props: Record<string, unknown>;
  default_styles: Record<string, string | number>;
}

export const MAX_DEPTH = 15;
export const MAX_NODES = 5000;

export function findNode(root: DocumentNode, id: string): DocumentNode | null {
  if (root.id === id) return root;
  for (const child of root.children) {
    const found = findNode(child, id);
    if (found) return found;
  }
  return null;
}

export function requireNode(root: DocumentNode, id: string): DocumentNode {
  const node = findNode(root, id);
  if (!node) throw new DocumentOpError('web.builder.op.node_not_found', { id });
  return node;
}

export function pathTo(
  root: DocumentNode,
  id: string,
): DocumentNode[] | null {
  if (root.id === id) return [root];
  for (const child of root.children) {
    const sub = pathTo(child, id);
    if (sub) return [root, ...sub];
  }
  return null;
}

export interface InsertionDestination {
  parentId: string;
  index: number;
}

/** Resolve click/paste insertion consistently across every builder library. */
export function resolveInsertionDestination(
  root: DocumentNode,
  selectedId: string | null,
  canContain: (parent: DocumentNode) => boolean,
): InsertionDestination {
  const path = selectedId ? pathTo(root, selectedId) : null;
  const selected = path?.[path.length - 1];

  if (selected && canContain(selected)) {
    return { parentId: selected.id, index: selected.children.length };
  }

  if (path && path.length > 1) {
    const parent = path[path.length - 2];
    if (canContain(parent)) {
      const selectedIndex = parent.children.findIndex((child) => child.id === selectedId);
      return { parentId: parent.id, index: selectedIndex + 1 };
    }
  }

  return { parentId: root.id, index: root.children.length };
}

function mapNode(
  node: DocumentNode,
  id: string,
  fn: (n: DocumentNode) => DocumentNode,
): DocumentNode {
  if (node.id === id) return fn(node);
  let changed = false;
  const children = node.children.map((child) => {
    const mapped = mapNode(child, id, fn);
    changed ||= mapped !== child;
    return mapped;
  });
  return changed ? { ...node, children } : node;
}

function insertChildAt(
  root: DocumentNode,
  parentId: string,
  index: number,
  child: DocumentNode,
): DocumentNode {
  return mapNode(root, parentId, (parent) => {
    const children = [...parent.children];
    const clamped = Math.max(0, Math.min(index, children.length));
    children.splice(clamped, 0, child);
    return { ...parent, children };
  });
}

function removeChildDeep(root: DocumentNode, nodeId: string): DocumentNode {
  const children: DocumentNode[] = [];
  for (const child of root.children) {
    if (child.id === nodeId) continue;
    children.push(removeChildDeep(child, nodeId));
  }
  return { ...root, children };
}

function depthOf(node: DocumentNode, depth = 1): number {
  let max = depth;
  for (const child of node.children) max = Math.max(max, depthOf(child, depth + 1));
  return max;
}

let counter = 0;
/** Client-side provisional id; server regenerates on persist via operations. */
export function generateNodeId(): string {
  counter += 1;
  const rand =
    typeof crypto !== 'undefined' && 'getRandomValues' in crypto
      ? Array.from(crypto.getRandomValues(new Uint8Array(8)))
          .map((b) => b.toString(16).padStart(2, '0'))
          .join('')
      : Math.random().toString(16).slice(2).padEnd(16, '0');
  return `node_${rand}${counter.toString(16).padStart(4, '0')}`;
}

export function duplicateWithFreshIds(node: DocumentNode): DocumentNode {
  return {
    ...node,
    id: generateNodeId(),
    children: node.children.map(duplicateWithFreshIds),
  };
}

/**
 * Paste a copied subtree under the given parent with fresh ids.
 * Local-only operation (persisted as part of the document).
 */
export function pasteSubtree(
  doc: PageDocument,
  subtree: DocumentNode,
  parentId: string,
  index?: number,
  contracts?: Contracts,
): { document: PageDocument; node_id: string } {
  const parent = requireNode(doc.root, parentId);
  const applied = applyOperation(doc, {
    type: 'insertSubtree',
    parent_id: parentId,
    index: index ?? parent.children.length,
    subtree,
  }, contracts);
  return {
    document: applied.document,
    node_id: applied.result.node_id as string,
  };
}

// ── Operations ──────────────────────────────────────────────

interface Contracts {
  get(type: string): ComponentContract | undefined;
}

export function applyOperation(
  doc: PageDocument,
  op: DocumentOperation,
  contracts?: Contracts,
): { document: PageDocument; result: Record<string, unknown> } {  switch (op.type) {
    case 'createNode': {
      const def = contracts?.get(op.node_type);
      if (contracts && !def)
        throw new DocumentOpError('web.builder.op.unknown_type', { type: op.node_type });
      const parent = requireNode(doc.root, op.parent_id);
      const parentDef = contracts?.get(parent.type);
      if (parentDef?.allowed_children && !parentDef.allowed_children.includes(op.node_type)) {
        throw new DocumentOpError('web.builder.op.cannot_contain', { parent: parent.type, type: op.node_type });
      }
      if (def?.allowed_parents && !def.allowed_parents.includes(parent.type)) {
        throw new DocumentOpError('web.builder.op.cannot_place_inside', { type: op.node_type, parent: parent.type });
      }
      const node = createEmptyNode({
        id: generateNodeId(),
        type: op.node_type,
        props: { ...(def?.default_props ?? {}), ...(op.props ?? {}) },
        styles: { ...(def?.default_styles ?? {}), ...(op.styles ?? {}) },
        name: op.name ?? null,
        metadata: op.metadata ?? {},
      });
      const root = insertChildAt(doc.root, op.parent_id, op.index, node);
      if (countNodes(root) > MAX_NODES || depthOf(root) > MAX_DEPTH) {
        throw new DocumentOpError('Document size limit exceeded.');
      }
      return { document: { ...doc, root }, result: { node_id: node.id } };
    }
    case 'insertSubtree': {
      requireNode(doc.root, op.parent_id);
      if (op.subtree.type === 'page') {
        throw new DocumentOpError('A document root cannot be inserted as a subtree.');
      }
      const copy = duplicateWithFreshIds(structuredClone(op.subtree));
      const root = insertChildAt(doc.root, op.parent_id, op.index, copy);
      if (countNodes(root) > MAX_NODES) {
        throw new DocumentOpError('web.builder.issue.too_many_nodes', { max: MAX_NODES });
      }
      if (depthOf(root) > MAX_DEPTH) {
        throw new DocumentOpError('web.builder.issue.too_deep', { max: MAX_DEPTH });
      }
      if (contracts) assertValidTree(root, contracts);
      return { document: { ...doc, root }, result: { node_id: copy.id } };
    }
    case 'deleteNode': {
      if (doc.root.id === op.node_id)
        throw new DocumentOpError('The document root cannot be deleted.');
      requireNode(doc.root, op.node_id);
      return { document: { ...doc, root: removeChildDeep(doc.root, op.node_id) }, result: {} };
    }
    case 'moveNode': {
      const node = requireNode(doc.root, op.node_id);
      if (node.id === op.parent_id || findNode(node, op.parent_id))
        throw new DocumentOpError('A node cannot be moved into itself or its descendants.');
      const withoutNode = removeChildDeep(doc.root, op.node_id);
      const targetParent = requireNode(withoutNode, op.parent_id);
      const sourcePath = pathTo(doc.root, op.node_id);
      const sourceParent = sourcePath && sourcePath.length > 1
        ? sourcePath[sourcePath.length - 2]
        : null;
      const adjustedIndex = sourceParent?.id === op.parent_id
        && sourceParent.children.findIndex((child) => child.id === op.node_id) < op.index
        ? op.index - 1
        : op.index;
      const index = Math.max(
        0,
        Math.min(adjustedIndex, targetParent.children.length),
      );
      const root = insertChildAt(withoutNode, op.parent_id, index, node);
      if (depthOf(root) > MAX_DEPTH)
        throw new DocumentOpError('Document exceeds maximum depth.');
      if (contracts) assertValidTree(root, contracts);
      return { document: { ...doc, root }, result: { to_index: index } };
    }
    case 'duplicateNode': {
      const sourcePath = pathTo(doc.root, op.node_id);
      if (!sourcePath || sourcePath.length < 2)
        throw new DocumentOpError('The document root cannot be duplicated.');
      const parent = sourcePath[sourcePath.length - 2];
      const originalIndex = parent.children.findIndex((c) => c.id === op.node_id);
      const copy = duplicateWithFreshIds(requireNode(doc.root, op.node_id));
      const targetParentId = op.new_parent_id ?? parent.id;
      requireNode(doc.root, targetParentId);
      const index =
        op.new_parent_id != null
          ? (op.index ?? 0)
          : originalIndex + 1;
      const root = insertChildAt(doc.root, targetParentId, index, copy);
      if (countNodes(root) > MAX_NODES || depthOf(root) > MAX_DEPTH) {
        throw new DocumentOpError('Document size limit exceeded.');
      }
      if (contracts) assertValidTree(root, contracts);
      return {
        document: { ...doc, root },
        result: { node_id: copy.id, index },
      };
    }
    case 'updateProps': {
      const root = mapNode(doc.root, op.node_id, (n) => ({
        ...n,
        props:
          op.replace ? { ...op.props } : { ...n.props, ...op.props },
      }));
      return { document: { ...doc, root }, result: {} };
    }
    case 'updateClasses': {
      const root = mapNode(doc.root, op.node_id, (n) => ({ ...n, classes: op.classes }));
      return { document: { ...doc, root }, result: {} };
    }
    case 'setVisibility': {
      const root = mapNode(doc.root, op.node_id, (n) => ({
        ...n,
        visibility: {
          desktop: op.visibility.desktop ?? n.visibility.desktop,
          tablet: op.visibility.tablet ?? n.visibility.tablet,
          mobile: op.visibility.mobile ?? n.visibility.mobile,
        },
      }));
      return { document: { ...doc, root }, result: {} };
    }
    case 'renameNode': {
      const root = mapNode(doc.root, op.node_id, (n) => ({
        ...n,
        name: op.name || null,
      }));
      return { document: { ...doc, root }, result: {} };
    }
    case 'updateBindings': {
      const root = mapNode(doc.root, op.node_id, (n) => ({
        ...n,
        bindings: op.replace
          ? { ...op.bindings }
          : { ...n.bindings, ...op.bindings },
      }));
      return { document: { ...doc, root }, result: {} };
    }
    default: {
      const exhaustive: never = op;
      throw new DocumentOpError('web.builder.op.unknown_operation', { type: (exhaustive as { type: string }).type });
    }
  }
}

function countNodes(node: DocumentNode): number {
  return 1 + node.children.reduce((sum, child) => sum + countNodes(child), 0);
}

function assertValidTree(node: DocumentNode, contracts: Contracts): void {
  const contract = contracts.get(node.type);
  if (!contract) {
    throw new DocumentOpError('web.builder.op.unknown_type', { type: node.type });
  }
  for (const child of node.children) {
    const childContract = contracts.get(child.type);
    if (!childContract) {
      throw new DocumentOpError('web.builder.op.unknown_type', { type: child.type });
    }
    if (contract.allowed_children && !contract.allowed_children.includes(child.type)) {
      throw new DocumentOpError('web.builder.op.cannot_contain', { parent: node.type, type: child.type });
    }
    if (childContract.allowed_parents && !childContract.allowed_parents.includes(node.type)) {
      throw new DocumentOpError('web.builder.op.cannot_place_inside', { type: child.type, parent: node.type });
    }
    assertValidTree(child, contracts);
  }
}

export interface ValidationError {
  path: string;
  /** A translation key under `web.builder.issue.*`, rendered with `params`. */
  message: string;
  params?: Record<string, string | number>;
}

export function validateDocument(
  doc: PageDocument,
  registry: Map<string, ComponentContract>,
): ValidationError[] {
  const errors: ValidationError[] = [];

  if (countNodes(doc.root) > MAX_NODES) {
    errors.push({ path: '', message: 'web.builder.issue.too_many_nodes', params: { max: MAX_NODES } });
  }
  if (depthOf(doc.root) > MAX_DEPTH) {
    errors.push({ path: '', message: 'web.builder.issue.too_deep', params: { max: MAX_DEPTH } });
  }

  function walk(node: DocumentNode, path: string) {
    const contract = registry.get(node.type);
    if (!contract) {
      errors.push({ path, message: 'web.builder.issue.unknown_component_type', params: { type: node.type } });
      return;
    }
    if (contract.allowed_parents) {
      // Root check is handled by parent
    }
    for (let i = 0; i < node.children.length; i++) {
      const child = node.children[i];
      const childContract = registry.get(child.type);
      if (childContract && contract.allowed_children && !contract.allowed_children.includes(child.type)) {
        errors.push({
          path: `${path}/${node.type}[${i}]`,
          message: 'web.builder.issue.type_not_allowed_inside',
          params: { type: child.type, parent: node.type },
        });
      }
      if (childContract && childContract.allowed_parents && !childContract.allowed_parents.includes(node.type)) {
        errors.push({
          path: `${path}/${child.type}[${i}]`,
          message: 'web.builder.issue.type_not_allowed_inside',
          params: { type: child.type, parent: node.type },
        });
      }
      walk(child, `${path}/${node.type}[${i}]`);
    }
  }

  walk(doc.root, '');
  return errors;
}
