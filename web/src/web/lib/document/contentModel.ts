/**
 * What counts as *content* — the client twin of `Document/ContentRole.php`.
 *
 * The Builder has two editing modes. Content mode lets an editor change what
 * a page says: copy, links, images, the values a Component exposes for exactly
 * that purpose. Design mode is the full Builder. The line between the two is
 * drawn here, once, from the metadata the document model already carries —
 * a public prop's declared role or the prop paths it targets, an element's tag
 * and attributes, a built-in node's prop schema — so neither the Page Builder
 * nor the server has to know a single prop by name.
 */

import type { ComponentDefinition, DocumentNode, HtmlElementDefinition } from './types';
import type { ComponentPropSchema, ComponentPublicProp, ContentRole } from '../webApi';
import { attributeLabel } from './componentAuthoring';

/** Attributes whose value is editorial: what a visitor reads, follows or sees. */
export const CONTENT_ATTRIBUTES = new Set([
  'href', 'src', 'srcset', 'alt', 'title', 'placeholder', 'poster', 'datetime', 'value', 'aria-label', 'label', 'download', 'cite',
]);

/** Attributes an element of this tag always offers in Content mode, set or not. */
const TAG_CONTENT_ATTRIBUTES: Record<string, string[]> = {
  a: ['href'], img: ['src', 'alt'], video: ['src', 'poster'], audio: ['src'], source: ['src'], iframe: ['src', 'title'],
  input: ['placeholder', 'value'], textarea: ['placeholder'], time: ['datetime'], track: ['src', 'label'], option: ['value'],
};

/** Built-in node types whose content lives in props the registry declares without a schema. */
const BUILT_IN_CONTENT_FALLBACK: Record<string, Array<{ key: string; label: string; type: string }>> = {
  image: [{ key: 'src', label: 'common.image', type: 'media' }, { key: 'alt', label: 'web.builder.alternative_text', type: 'text' }],
};

/** Prop types that describe editorial values when nothing more specific is known. */
const CONTENT_PROP_TYPES = new Set(['string', 'text', 'url', 'media', 'array', 'object', 'json']);

/**
 * The role of a Component's public prop.
 *
 * An explicit role always wins. Otherwise a prop is content when it writes
 * text or a content attribute somewhere in the Component, design when it only
 * writes anything else (a class, an SVG path, a `data-*` hook), and, with no
 * target to judge by, whatever its type suggests.
 */
export function publicPropRole(prop: ComponentPublicProp): ContentRole {
  if (prop.role === 'content' || prop.role === 'design') return prop.role;
  const targets = Array.isArray(prop.targets) ? prop.targets : [];
  if (targets.length > 0) {
    return targets.some((target) => isContentPath(target.prop)) ? 'content' : 'design';
  }
  return CONTENT_PROP_TYPES.has(prop.type) ? 'content' : 'design';
}

/** The role of one built-in node prop (heading text, button URL, grid columns …). */
export function builtInPropRole(schema: ComponentDefinition['prop_schema'][string]): ContentRole {
  if (schema.role === 'content' || schema.role === 'design') return schema.role;
  return schema.type === 'select' ? 'design' : 'content';
}

/** Whether a prop path on an element or built-in node addresses content. */
export function isContentPath(path: string): boolean {
  if (path === 'text') return true;
  if (path.startsWith('attributes.')) return CONTENT_ATTRIBUTES.has(path.slice('attributes.'.length));
  return false;
}

/** A value an editor may change in Content mode, addressed by prop path. */
export interface ContentPath {
  /** `text`, `attributes.href`, or a built-in prop key such as `src`. */
  path: string;
  label: string;
  /** Which control fits: `text`, `textarea`, `url`, `media`, `alt`, `boolean`, `number`, `enum`, `array`, `object`, `json`. */
  kind: string;
  options?: Array<string | number | boolean>;
  items?: ComponentPropSchema['items'] | Array<{ key: string; label: string; type: string }>;
}

/**
 * The content an authored element or built-in node carries.
 *
 * An element contributes its text (when it is not a container of other
 * elements) and its content attributes; a built-in node contributes the props
 * its schema marks — or, lacking a schema, what the registry knows about it.
 * A structural container contributes nothing and is not selectable in Content
 * mode; its editable descendants are.
 */
export function contentPaths(node: DocumentNode, element?: HtmlElementDefinition, definition?: ComponentDefinition): ContentPath[] {
  if (node.type === 'element') return elementContentPaths(node, element);
  if (node.type === 'component_instance') return [];
  const schema = definition?.prop_schema ?? {};
  const paths: ContentPath[] = [];
  for (const [key, entry] of Object.entries(schema)) {
    if (builtInPropRole(entry) !== 'content') continue;
    paths.push({ path: key, label: entry.label ?? key, kind: builtInKind(key, entry.type), options: entry.options, items: entry.items });
  }
  if (paths.length === 0) {
    for (const entry of BUILT_IN_CONTENT_FALLBACK[node.type] ?? []) {
      paths.push({ path: entry.key, label: entry.label, kind: entry.type });
    }
  }
  return paths;
}

function elementContentPaths(node: DocumentNode, element?: HtmlElementDefinition): ContentPath[] {
  const paths: ContentPath[] = [];
  const tag = String(node.props.tag ?? 'div').toLowerCase();
  const text = node.props.text;
  const hasText = typeof text === 'string' && text.trim() !== '';
  // An element that renders something else in its place — a website menu, a
  // managed form — has no words of its own to edit.
  const rendersBehavior = element?.behavior === 'site_menu' ? !!node.props.menu : element?.behavior === 'managed_form' ? !!node.props.form_id : false;
  // An empty structural box (a spacer, an overlay) is layout, not copy; an
  // empty paragraph or button is a place for words that are still to come.
  const emptyButTextual = node.children.length === 0 && element?.category !== 'structure';
  if (!element?.void && !rendersBehavior && (hasText || emptyButTextual) && !NON_TEXT_TAGS.has(tag)) {
    paths.push({ path: 'text', label: 'common.text', kind: hasText && String(text).length > 80 ? 'textarea' : 'text' });
  }
  const attributes = isRecord(node.props.attributes) ? node.props.attributes : {};
  const allowed = new Set(element?.attributes ?? []);
  const names = new Set<string>([...(TAG_CONTENT_ATTRIBUTES[tag] ?? []), ...Object.keys(attributes).filter((name) => CONTENT_ATTRIBUTES.has(name))]);
  for (const name of names) {
    if (allowed.size > 0 && !allowed.has(name) && !name.startsWith('aria-')) continue;
    paths.push({ path: `attributes.${name}`, label: attributeLabel(name), kind: attributeKind(name) });
  }
  return paths;
}

/** Tags whose text node is never editorial copy. */
const NON_TEXT_TAGS = new Set(['svg', 'g', 'defs', 'symbol', 'use', 'path', 'circle', 'ellipse', 'rect', 'line', 'polyline', 'polygon', 'lineargradient', 'radialgradient', 'stop', 'mask', 'clippath', 'pattern', 'marker', 'br', 'wbr', 'hr', 'script', 'style', 'source', 'track', 'col', 'colgroup', 'picture', 'map', 'area', 'canvas', 'select', 'datalist', 'ul', 'ol', 'dl', 'table', 'thead', 'tbody', 'tfoot', 'tr', 'form', 'fieldset']);

function attributeKind(name: string): string {
  if (name === 'href' || name === 'cite') return 'url';
  if (name === 'src' || name === 'poster' || name === 'srcset') return 'media';
  if (name === 'alt') return 'alt';
  return 'text';
}

function builtInKind(key: string, type: string): string {
  if (type === 'textarea') return 'textarea';
  if (type === 'array') return 'array';
  if (type === 'select') return 'enum';
  if (key === 'src' || key === 'poster' || key === 'avatar') return 'media';
  if (key === 'url' || key.endsWith('_url')) return 'url';
  if (key === 'alt') return 'alt';
  return 'text';
}

/** The control a public prop's type asks for. */
export function publicPropKind(prop: ComponentPropSchema): string {
  const type = !prop.type || prop.type === 'text' ? (prop.type === 'text' ? 'textarea' : 'text') : prop.type;
  return type;
}

/** The field the canvas should open when this node itself is clicked. */
export function primaryContentPath(paths: ContentPath[]): string | null {
  return paths.find((path) => path.path === 'text')?.path ?? paths[0]?.path ?? null;
}

function isRecord(value: unknown): value is Record<string, unknown> {
  return !!value && typeof value === 'object' && !Array.isArray(value);
}
