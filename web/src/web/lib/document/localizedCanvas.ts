import type { WebComponent } from '../webApi';
import type { TailwindTheme } from '../tailwind/theme';
import { resolveComponentInstances, type EffectiveDocument, type UnresolvedWording } from './componentResolver';
import { localizeDocument } from './localize';
import type { PageDocument } from './types';

export interface LocalizedCanvas {
  /** Components resolved, with the origins the selection index needs. */
  effective: EffectiveDocument;
  /** What the canvas shows in the language — data bindings still unresolved. */
  document: PageDocument;
}

/**
 * The canvas in one language: the one pipeline the Builder renders with and
 * the inspector's fields are checked against (`contentFieldDrift`).
 *
 * `$i18n` applies before Component resolution — an instance's public props,
 * slot content, page nodes — and again after it, for a master's own
 * translations, exactly as `WebDocumentService` renders a page. Reading a value
 * anywhere but here is how the inspector once showed a Component's default
 * language while the canvas showed its translation.
 */
export function localizedCanvas(
  document: PageDocument,
  components: WebComponent[],
  locale: string,
  wording: UnresolvedWording,
  theme?: TailwindTheme,
): LocalizedCanvas {
  const effective = resolveComponentInstances(localizeDocument(document, locale), components, wording, theme);
  return { effective, document: localizeDocument(effective.document, locale) };
}
