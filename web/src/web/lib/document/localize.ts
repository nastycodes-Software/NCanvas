import type { DocumentNode, PageDocument } from './types';

/**
 * Applies a document's translations for one locale — the TypeScript twin of
 * `Document/DocumentLocalizer`.
 *
 * A translation lives next to the content it translates: a node carries a
 * `$i18n` binding of the shape `{ "<locale>": { "<prop path>": value } }`. The
 * Builder canvas has to apply the same overlay as the server renderer, or an
 * author switching the canvas language would see the document in its authored
 * language and conclude the translation is missing.
 */
export const I18N_BINDING = '$i18n';

const CODE = /^[a-z]{2,3}(?:-[a-z0-9]{2,8})*$/i;

export function isValidLocale(locale: string): boolean {
  return CODE.test(locale);
}

export function normalizeLocale(locale: string): string {
  const value = locale.trim().toLowerCase();
  return isValidLocale(value) ? value : '';
}

export function localizeDocument(document: PageDocument, locale: string): PageDocument {
  const code = normalizeLocale(locale);
  if (!code) return document;
  return { ...document, root: localizeNode(document.root, code) };
}

/** One node and everything under it in one locale — a resolved Component fragment, say. */
export function localizeFragment(node: DocumentNode, locale: string): DocumentNode {
  const code = normalizeLocale(locale);
  return code ? localizeNode(node, code) : node;
}

/** Locales a document carries translations for, in the order they appear. */
export function documentLocales(document: PageDocument): string[] {
  const found: string[] = [];
  collect(document.root, found);
  return found;
}

/**
 * The languages an artifact is edited in, the language its own text is
 * written in first.
 *
 * The canvas treats the first locale as the authored one and every other as a
 * `$i18n` overlay. Getting the order wrong is not cosmetic: an edit in the
 * supposed default language overwrites the authored text while the old
 * translation keeps showing, so the author sees nothing change and the other
 * language is lost. The website the artifact is used on decides first — its
 * Pages render the authored text in their default language — and the workspace
 * only for an artifact used nowhere, where the order of its websites says
 * nothing. Either way a language the document carries translations for is
 * never the authored one.
 */
export function authoringLocales(document: PageDocument, usedOn: string[], workspace: string[]): string[] {
  const translated = documentLocales(document);
  const pool: string[] = [];
  for (const code of [...usedOn, ...workspace, ...translated]) {
    const normalized = normalizeLocale(code);
    if (normalized && !pool.includes(normalized)) pool.push(normalized);
  }
  const authored = pool.find((code) => !translated.includes(code)) ?? pool[0];
  return authored ? [authored, ...pool.filter((code) => code !== authored)] : [];
}

function localizeNode(node: DocumentNode, locale: string): DocumentNode {
  const children = node.children.map((child) => localizeNode(child, locale));
  const translations = node.bindings[I18N_BINDING];
  const values = isRecord(translations) && isRecord(translations[locale]) ? (translations[locale] as Record<string, unknown>) : null;
  // Slot content of a Component instance translates too — elements and nested instances alike.
  const slotted = localizeSlots(node.props, locale);
  if (!values || Object.keys(values).length === 0) return { ...node, props: slotted, children };

  let props = { ...slotted };
  for (const [path, value] of Object.entries(values)) {
    if (!path || (value !== null && typeof value === 'object')) continue;
    props = setPropPath(props, path, value);
  }
  return { ...node, props, children };
}

function localizeSlots(props: Record<string, unknown>, locale: string): Record<string, unknown> {
  const slots = props.slots;
  if (!isRecord(slots)) return props;
  const next: Record<string, unknown> = {};
  for (const [slotId, nodes] of Object.entries(slots)) {
    next[slotId] = Array.isArray(nodes)
      ? nodes.map((raw) => (isRecord(raw) && typeof raw.id === 'string' && typeof raw.type === 'string' ? localizeNode(raw as unknown as DocumentNode, locale) : raw))
      : nodes;
  }
  return { ...props, slots: next };
}

function collect(node: DocumentNode, found: string[]): void {
  const translations = node.bindings[I18N_BINDING];
  if (isRecord(translations)) {
    for (const locale of Object.keys(translations)) {
      const code = normalizeLocale(locale);
      if (code && !found.includes(code)) found.push(code);
    }
  }
  for (const child of node.children) collect(child, found);
  const slots = node.props.slots;
  if (isRecord(slots)) {
    for (const nodes of Object.values(slots)) {
      if (!Array.isArray(nodes)) continue;
      for (const raw of nodes) {
        if (isRecord(raw) && typeof raw.id === 'string' && typeof raw.type === 'string') collect(raw as unknown as DocumentNode, found);
      }
    }
  }
}

/** Prop addressing as the resolvers use it: `text`, `attributes.href`, `public_props.title`. */
function setPropPath(props: Record<string, unknown>, path: string, value: unknown): Record<string, unknown> {
  const head = path.slice(0, path.indexOf('.'));
  const tail = path.slice(path.indexOf('.') + 1);
  if (path.includes('.') && (head === 'attributes' || head === 'public_props') && tail) {
    const map = isRecord(props[head]) ? (props[head] as Record<string, unknown>) : {};
    return { ...props, [head]: { ...map, [tail]: value } };
  }
  return { ...props, [path]: value };
}

function isRecord(value: unknown): value is Record<string, unknown> {
  return typeof value === 'object' && value !== null && !Array.isArray(value);
}
