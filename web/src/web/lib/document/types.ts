/**
 * Frontend mirror of the NCanvas Document Engine (PHP).
 *
 * These types are the wire format shared between editor, renderer and API.
 */

/**
 * The Page Template's content placeholder — mirrors
 * `ArtifactDocumentPolicy::TEMPLATE_CONTENT_TYPE`.
 *
 * It marks where the Page's own content begins. It carries no props, no styles
 * and no children, it exists only in a Page Template document, and it is
 * resolved away when a Page is created from the template.
 */
export const TEMPLATE_CONTENT_TYPE = 'template_content';

export const DEVICES = ['desktop', 'tablet', 'mobile'] as const;
export type Device = (typeof DEVICES)[number];

export interface DocumentNode {
  id: string;
  type: string;
  name: string | null;
  children: DocumentNode[];
  props: Record<string, unknown>;
  /** Canonical styling: a Tailwind class string covering breakpoints and states. */
  classes: string;
  /** @deprecated Superseded by `classes`; migrated on render and on next save. */
  styles: Record<string, string | number>;
  /** @deprecated Superseded by `classes` breakpoint variants. */
  responsiveStyles: Partial<Record<Device, Record<string, string | number>>>;
  visibility: Record<Device, boolean>;
  bindings: Record<string, unknown>;
  metadata: Record<string, unknown>;
}

export interface PageDocument {
  version: number;
  root: DocumentNode;
}

export interface ComponentDefinition {
  type: string;
  label: string;
  category: string;
  allowed_parents: string[] | null;
  allowed_children: string[] | null;
  default_props: Record<string, unknown>;
  default_styles: Record<string, string | number>;
  prop_schema: Record<
    string,
    {
      type: string;
      label?: string;
      /** `content` for editorial values, `design` for presentation; inferred from the type when absent. */
      role?: 'content' | 'design';
      options?: Array<string | number | boolean>;
      items?: Array<{ key: string; label: string; type: string }>;
    }
  >;
  element_catalog?: HtmlElementDefinition[];
}

export interface HtmlElementDefinition {
  tag: string;
  label: string;
  category: 'structure' | 'typography' | 'lists' | 'media' | 'interactive' | 'forms' | 'tables' | 'embedded' | 'graphics';
  void: boolean;
  default_props: { tag: string; text: string; attributes: Record<string, string | number | boolean> };
  attributes: string[];
  boolean_attributes: string[];
  required_parent_tags: string[] | null;
  default_children: Array<{ tag: string; text: string; attributes: Record<string, string | number | boolean> }>;
  palette_rank: number | null;
  suggested_child_tags: string[];
  allowed_child_tags: string[] | null;
  /**
   * A native behavioural capability of the element. `managed_form` means the
   * element can reference a managed NCanvas Form through its `form_id` prop;
   * `site_menu` means it can reference a website menu through its `menu` prop.
   */
  behavior: 'managed_form' | 'site_menu' | null;
}

export interface PaletteInsert {
  type: string;
  label: string;
  props?: Record<string, unknown>;
  styles?: Record<string, string | number>;
  children?: Array<{ tag: string; text: string; attributes: Record<string, unknown> }>;
  key: string;
}

/** Deterministic document operation (mirrors PHP DocumentOperations). */
export type DocumentOperation =
  | {
      type: 'createNode';
      parent_id: string;
      index: number;
      node_type: string;
      props?: Record<string, unknown>;
      styles?: Record<string, string | number>;
      name?: string;
      metadata?: Record<string, unknown>;
    }
  | {
      type: 'insertSubtree';
      parent_id: string;
      index: number;
      subtree: DocumentNode;
    }
  | { type: 'deleteNode'; node_id: string }
  | { type: 'moveNode'; node_id: string; parent_id: string; index: number }
  | {
      type: 'duplicateNode';
      node_id: string;
      new_parent_id?: string;
      index?: number;
    }
  | {
      type: 'updateProps';
      node_id: string;
      props: Record<string, unknown>;
      replace?: boolean;
    }
  | {
      type: 'updateClasses';
      node_id: string;
      /** The complete canonical class string for the node. */
      classes: string;
    }
  | { type: 'setVisibility'; node_id: string; visibility: Partial<Record<Device, boolean>> }
  | { type: 'renameNode'; node_id: string; name: string }
  | { type: 'updateBindings'; node_id: string; bindings: Record<string, unknown>; replace?: boolean };

export function createEmptyNode(
  partial: Pick<DocumentNode, 'id' | 'type'> &
    Partial<Pick<DocumentNode, 'props' | 'styles' | 'name' | 'metadata'>>,
): DocumentNode {
  return {
    name: null,
    children: [],
    props: {},
    classes: '',
    styles: {},
    responsiveStyles: {},
    visibility: { desktop: true, tablet: true, mobile: true },
    bindings: {},
    metadata: {},
    ...partial,
  };
}
