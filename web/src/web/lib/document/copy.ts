/**
 * The words of a section, taken out for a writer and put back in.
 *
 * Everything goes through the content fields of the inspector, so a text is
 * found and stored exactly where an editor would change it by hand: in a public
 * prop, as an override, in a slot, or as a translation into the language shown.
 */

import type { WebComponent } from '../webApi';
import type { TailwindTheme } from '../tailwind/theme';
import type { UnresolvedWording } from './componentResolver';
import { publicPropTargetsOf } from './componentAuthoring';
import { localizedCanvas } from './localizedCanvas';
import { applyOperation } from './operations';
import { buildSelectionIndex, contentFields, resolveSelection, type ContentField, type SelectionIndex } from './selection';
import { createEmptyNode, type ComponentDefinition, type DocumentNode, type HtmlElementDefinition, type PageDocument } from './types';

export interface CopyContext {
  components: WebComponent[];
  elementCatalog: HtmlElementDefinition[];
  definitions: Map<string, ComponentDefinition>;
  theme?: TailwindTheme;
  wording: UnresolvedWording;
  locale: string;
  defaultLocale: string;
}
export interface CopyText { id: string; label: string; text: string }

const alone = (section: DocumentNode): PageDocument => ({ version: 1, root: { ...createEmptyNode({ id: 'copy_root', type: 'page' }), children: [section] } });

function indexOf(document: PageDocument, context: CopyContext): SelectionIndex {
  const { effective, document: shown } = localizedCanvas(document, context.components, context.locale, context.wording, context.theme);
  return buildSelectionIndex(document, context.components, effective.origins, shown, context.elementCatalog, context.definitions, context.theme);
}

/** Words for visitors: not numbers, icons, or contact details that only their owner knows. */
const isCopy = (text: string) => (text.match(/\p{L}/gu)?.length ?? 0) >= 3
  && !/^\S+@\S+\.\w+$|^(https?:\/\/|www\.)\S+$|^\S+\.(de|com|org|net|eu|at|ch)$/i.test(text.trim())
  && (text.match(/\d/g)?.length ?? 0) < text.length / 3;

function fieldsOf(document: PageDocument, context: CopyContext): Map<string, ContentField> {
  const index = indexOf(document, context);
  const found = new Map<string, ContentField>();
  const visit = (node: DocumentNode) => {
    const selection = resolveSelection(index, node.id);
    for (const field of selection ? contentFields(index, selection, context) : []) {
      const owner = selection!.component ?? selection!.owner?.component;
      const prop = field.key.startsWith('prop:') ? owner?.public_props.find(({ name }) => `prop:${name}` === field.key) : undefined;
      // Only what is read as text. Addresses, pictures and their attributes stay as they are.
      const words = prop ? publicPropTargetsOf(prop).some((target) => target.prop === 'text') : field.key.endsWith(':text');
      const id = prop ? `${field.renderedId} ${field.key}` : field.key;
      if (words && !field.bound && typeof field.value === 'string' && isCopy(field.value)) found.set(id, field);
    }
    node.children.forEach(visit);
  };
  index.rendered?.children.forEach(visit);
  return found;
}

export const copyOf = (section: DocumentNode, context: CopyContext): CopyText[] =>
  [...fieldsOf(alone(section), context)].map(([id, field]) => ({ id, label: field.label, text: String(field.value) }));

/** The section with other words, by the ids of `copyOf`. */
export function withCopy(section: DocumentNode, texts: Map<string, string>, context: CopyContext): DocumentNode {
  let document = alone(section);
  for (const [id, text] of texts) {
    // Each write is built on the section as it is then, or the second text of a component would undo the first.
    const operation = fieldsOf(document, context).get(id)?.write(text);
    if (operation) document = applyOperation(document, operation).document;
  }
  return document.root.children[0]!;
}
