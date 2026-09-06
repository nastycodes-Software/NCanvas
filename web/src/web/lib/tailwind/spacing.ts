/**
 * Padding and margin as four sides — the model behind the box-model control.
 *
 * Tailwind spreads one side over several utilities: `p-4` sets every side,
 * `py-4` two of them, `pt-4` one. The control shows each side's effective
 * value and writes the narrowest utility, so changing "top" never takes the
 * bottom with it. Everything still goes through the one class string: these
 * functions read a `ClassList` and return a new one.
 */
import type { ClassList } from './classList';
import { FIELD_BY_KEY, classFor } from './fields';
import type { Utility } from './parser';
import { deviceScopeChain, deviceVariants, type TailwindDevice } from './registry';

export type SpacingKind = 'padding' | 'margin';
export type SpacingSide = 'top' | 'right' | 'bottom' | 'left';
export const SPACING_SIDES: readonly SpacingSide[] = ['top', 'right', 'bottom', 'left'];

/** The field (and with it the utility family) that writes one side, or all of them. */
const FIELD_KEYS: Record<SpacingKind, Record<SpacingSide | 'all', string>> = {
  padding: { all: 'p', top: 'pt', right: 'pr', bottom: 'pb', left: 'pl' },
  margin: { all: 'm', top: 'mt', right: 'mr', bottom: 'mb', left: 'ml' },
};

export function spacingFieldKey(kind: SpacingKind, side: SpacingSide | 'all'): string {
  return FIELD_KEYS[kind][side];
}

export interface SideState {
  /** The value that decides this side here — a scale step, `auto`, or an exact length. */
  value: string;
  /** Whether this very side is set at this device: what a reset would clear. */
  own: boolean;
  /** The class it comes from. */
  className: string | null;
}

const EMPTY: SideState = { value: '', own: false, className: null };

function sameScope(a: string[], b: string[]): boolean {
  return a.length === b.length && a.every((value, index) => value === b[index]);
}

/** The control value a spacing utility stands for. */
function valueOf(utility: Utility): string {
  if (utility.value === null || utility.value === undefined) return utility.raw;
  return utility.arbitrary ? utility.value : `${utility.negative ? '-' : ''}${utility.value}`;
}

/** Utilities at one scope that write exactly these properties. */
function writesExactly(utility: Utility, properties: string[]): boolean {
  const keys = Object.keys(utility.declarations);
  return keys.length === properties.length && properties.every((property) => keys.includes(property));
}

/**
 * The value one side resolves to at a device, following the mobile-first
 * cascade over every utility that writes it — the side's own, an axis
 * (`py`), or the shorthand (`p`).
 */
export function readSide(list: ClassList, kind: SpacingKind, side: SpacingSide, device: TailwindDevice): SideState {
  const chain = deviceScopeChain(device);
  const property = `${kind}-${side}`;
  const utilities = list.utilities();
  let winner: Utility | null = null;
  let rank: [number, number, number] | null = null;
  for (let index = 0; index < utilities.length; index++) {
    const utility = utilities[index];
    if (!utility.known) continue;
    const writes = Object.prototype.hasOwnProperty.call(utility.declarations, property)
      || Object.prototype.hasOwnProperty.call(utility.declarations, kind);
    if (!writes) continue;
    const depth = chain.findIndex((scope) => sameScope(scope, utility.variants));
    if (depth < 0) continue;
    const candidate: [number, number, number] = [depth, utility.order, index];
    if (!rank || compare(candidate, rank) > 0) {
      rank = candidate;
      winner = utility;
    }
  }
  if (!winner) return EMPTY;
  return {
    value: valueOf(winner),
    own: sameScope(winner.variants, deviceVariants(device)) && writesExactly(winner, [property]),
    className: winner.raw,
  };
}

/** The shorthand (`p-*`, `m-*`) set at exactly this device, if any. */
export function readAll(list: ClassList, kind: SpacingKind, device: TailwindDevice): SideState {
  const variants = deviceVariants(device);
  const own = [...list.utilities()].reverse().find((utility) => utility.known && sameScope(utility.variants, variants) && writesExactly(utility, [kind]));
  return own ? { value: valueOf(own), own: true, className: own.raw } : EMPTY;
}

/** Set (or, with an empty value, clear) one side at a device, leaving every other side alone. */
export function writeSide(list: ClassList, kind: SpacingKind, side: SpacingSide, value: string, device: TailwindDevice): ClassList {
  const variants = deviceVariants(device);
  const property = `${kind}-${side}`;
  let next = list;
  for (const utility of list.utilities()) {
    if (utility.known && sameScope(utility.variants, variants) && writesExactly(utility, [property])) next = next.remove(utility.raw);
  }
  const className = value.trim() ? classFor(FIELD_BY_KEY[spacingFieldKey(kind, side)], value, device) : null;
  return className ? next.set(className) : next;
}

/**
 * Set every side at once at a device: the shorthand replaces whatever sides
 * and axes were set at this device, so the one value is what shows.
 */
export function writeAll(list: ClassList, kind: SpacingKind, value: string, device: TailwindDevice): ClassList {
  const variants = deviceVariants(device);
  const family = new Set([kind, ...SPACING_SIDES.map((side) => `${kind}-${side}`)]);
  let next = list;
  for (const utility of list.utilities()) {
    if (!utility.known || !sameScope(utility.variants, variants)) continue;
    const keys = Object.keys(utility.declarations);
    if (keys.length > 0 && keys.every((key) => family.has(key))) next = next.remove(utility.raw);
  }
  const className = value.trim() ? classFor(FIELD_BY_KEY[spacingFieldKey(kind, 'all')], value, device) : null;
  return className ? next.set(className) : next;
}

function compare(a: [number, number, number], b: [number, number, number]): number {
  return a[0] - b[0] || a[1] - b[1] || a[2] - b[2];
}
