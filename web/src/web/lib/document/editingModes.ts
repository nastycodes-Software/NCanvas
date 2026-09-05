/**
 * How the Builder is operated: one canvas without modes, one inspector in tabs.
 *
 * Until 2026-10-24 the Builder had five global modes (Content, Structure,
 * Layout, Style, Advanced), each changing what a click picked, what the left
 * panel held, which tools the canvas drew and what the inspector showed — four
 * things moving at once, which is what made it hard to tell where anything
 * happens. Now the canvas behaves one way, and the split of the work the modes
 * stood for lives where it belongs: in the inspector's tabs.
 *
 *   content   — words, pictures, links; what a Component instance offers
 *   layout    — arrangement, size, spacing, position, visibility per device
 *   style     — typography, colours, borders, effects
 *   advanced  — HTML element, attributes, classes, data bindings
 *
 * The canvas picks what was clicked: a text, an image or a link where there is
 * one; otherwise the nearest block the document arranges (a section). Alt+click
 * takes the innermost element whatever it is. Arranging — insert, move,
 * duplicate, remove, drag — is always at hand for someone who may design, and
 * never offered to someone who may only edit content.
 */
import type { FieldGroup } from '../tailwind/fields';

export type InspectorTab = 'content' | 'layout' | 'style' | 'advanced';

/** In the order the tabs show them — and the digit that selects each. */
export const INSPECTOR_TABS: readonly InspectorTab[] = ['content', 'layout', 'style', 'advanced'];

/** The tabs someone sees: a content editor gets Content alone. */
export function inspectorTabsFor(canDesign: boolean): readonly InspectorTab[] {
  return canDesign ? INSPECTOR_TABS : ['content'];
}

/**
 * What a canvas click resolves to: `design` picks content or blocks, `content`
 * (an editor without design rights) picks content only.
 */
export type CanvasPick = 'design' | 'content';

export function canvasPick(canDesign: boolean): CanvasPick {
  return canDesign ? 'design' : 'content';
}

/** What the canvas knows about a rendered node when deciding whether a click takes it. */
export interface PickFacts {
  /** It carries content the inspector's Content tab edits (text, image, link). */
  editable: boolean;
  /** It is a block the document arranges (a section, content placed in a slot). */
  structural: boolean;
}

/**
 * Whether a click on (or inside) a node selects it. The canvas walks up from
 * the innermost node under the pointer and takes the first that answers yes;
 * the same rule decides what a selection falls back to when it changes.
 */
export function picks(facts: PickFacts, pick: CanvasPick): boolean {
  return facts.editable || (pick === 'design' && facts.structural);
}

/** The style groups the Layout tab shows — where things sit and how big they are. */
export const LAYOUT_GROUPS: readonly FieldGroup[] = ['layout', 'flex', 'grid', 'sizing', 'spacing', 'position'];

/** The style groups the Style tab shows — how things look. */
export const STYLE_GROUPS: readonly FieldGroup[] = ['typography', 'background', 'border', 'effects', 'media'];

/** The style groups a tab shows; none outside Layout and Style. */
export function styleGroupsFor(tab: InspectorTab): readonly FieldGroup[] {
  if (tab === 'layout') return LAYOUT_GROUPS;
  if (tab === 'style') return STYLE_GROUPS;
  return [];
}

/**
 * A remembered tab, read back.
 *
 * The key once held a mode. Whoever left the Builder in Structure (or the
 * older Design) was arranging sections, which is no tab any more: they open
 * on Content, the tab every selection starts useful in.
 */
export function parseStoredTab(value: string | null | undefined): InspectorTab | null {
  if (value === 'structure' || value === 'design') return 'content';
  return INSPECTOR_TABS.includes(value as InspectorTab) ? value as InspectorTab : null;
}

/** The tab a digit key selects (1–4), if any. */
export function tabForShortcut(key: string): InspectorTab | null {
  const index = Number(key) - 1;
  return Number.isInteger(index) && index >= 0 && index < INSPECTOR_TABS.length ? INSPECTOR_TABS[index] : null;
}

/**
 * The nearest node, from the given one upwards, that `pickable` accepts.
 *
 * A selection whose node is no longer pickable (an editor without design
 * rights cannot hold a section) falls back to the nearest one that is.
 */
export function selectionForMode(
  selected: string | null,
  pickable: (renderedId: string) => boolean,
  parentOf: (renderedId: string) => string | undefined,
): string | null {
  let cursor: string | undefined = selected ?? undefined;
  while (cursor) {
    if (pickable(cursor)) return cursor;
    cursor = parentOf(cursor);
  }
  return null;
}
