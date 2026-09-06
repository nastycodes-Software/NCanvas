/**
 * Builder-side mirror of `src/Tailwind/ClassList.php`.
 *
 * This is the Inspector's model. Every control reads through `effective()` and
 * writes through `set()`, which is what makes the Inspector and the class
 * string the same thing rather than two representations that can disagree.
 */
import { TailwindParser, type Utility } from './parser';
import { TailwindTheme } from './theme';
import { deviceScopeChain, deviceVariants, type TailwindDevice } from './registry';

export interface EffectiveValue {
  utility: Utility;
  /** false when the value is inherited from a narrower breakpoint. */
  own: boolean;
}

export class ClassList {
  private readonly parser: TailwindParser;
  private readonly list: Utility[];

  private constructor(parser: TailwindParser, list: Utility[]) {
    this.parser = parser;
    this.list = list;
  }

  static parse(classes: string, parser?: TailwindParser): ClassList {
    const resolved = parser ?? new TailwindParser(TailwindTheme.default());
    return new ClassList(resolved, resolved.parseList(classes ?? ''));
  }

  utilities(): Utility[] {
    return this.list;
  }

  toString(): string {
    return this.list.map((utility) => utility.raw).join(' ');
  }

  contains(className: string): boolean {
    return this.list.some((utility) => utility.raw === className);
  }

  /**
   * Add or replace a class, evicting whatever else wrote the same properties in
   * the same scope. Unknown classes are appended verbatim and evict nothing.
   */
  set(className: string): ClassList {
    const trimmed = className.trim();
    if (!trimmed) return this;
    const utility = this.parser.parse(trimmed);
    const key = conflictKey(utility);

    const next: Utility[] = [];
    let replaced = false;
    for (const existing of this.list) {
      if (existing.raw === trimmed) {
        if (replaced) continue;
        next.push(utility);
        replaced = true;
        continue;
      }
      if (key !== null && conflictKey(existing) === key) {
        if (!replaced) {
          next.push(utility);
          replaced = true;
        }
        continue;
      }
      next.push(existing);
    }
    if (!replaced) next.push(utility);

    return new ClassList(this.parser, next);
  }

  remove(className: string): ClassList {
    return new ClassList(this.parser, this.list.filter((utility) => utility.raw !== className));
  }

  /** The Inspector's "reset": drop whatever writes `property` at exactly this scope. */
  removeProperty(property: string, variants: string[] = []): ClassList {
    return new ClassList(this.parser, this.list.filter((utility) => {
      if (!utility.known || !sameScope(utility.variants, variants)) return true;
      return !Object.prototype.hasOwnProperty.call(utility.declarations, property);
    }));
  }

  removeScope(variants: string[]): ClassList {
    return new ClassList(this.parser, this.list.filter(
      (utility) => !utility.known || !sameScope(utility.variants, variants),
    ));
  }

  /**
   * The utility that decides `property` at this scope, following the
   * mobile-first cascade over `scopeChain` (widest scope first).
   */
  effective(property: string, variants: string[], scopeChain: string[][]): EffectiveValue | null {
    let winner: EffectiveValue | null = null;
    let winnerRank: [number, number, number] | null = null;

    scopeChain.forEach((scope, depth) => {
      this.list.forEach((utility, index) => {
        if (!utility.known || !sameScope(utility.variants, scope)) return;
        if (!Object.prototype.hasOwnProperty.call(utility.declarations, property)) return;
        const rank: [number, number, number] = [depth, utility.order, index];
        if (winnerRank === null || compareRank(rank, winnerRank) > 0) {
          winnerRank = rank;
          winner = { utility, own: sameScope(scope, variants) };
        }
      });
    });

    return winner;
  }

  /** Convenience wrapper for the three NCanvas devices. */
  effectiveForDevice(property: string, device: TailwindDevice): EffectiveValue | null {
    return this.effective(property, deviceVariants(device), deviceScopeChain(device));
  }

  unknownClasses(): string[] {
    return this.list.filter((utility) => !utility.known).map((utility) => utility.raw);
  }
}

function sameScope(a: string[], b: string[]): boolean {
  return a.length === b.length && a.every((value, index) => value === b[index]);
}

function compareRank(a: [number, number, number], b: [number, number, number]): number {
  return a[0] - b[0] || a[1] - b[1] || a[2] - b[2];
}

/**
 * Scope + the exact set of properties written. Utilities sharing a key are
 * alternatives for the same slot; utilities that merely overlap (`p` vs `pl`)
 * are not, so both survive and emission order decides.
 */
export function conflictKey(utility: Utility): string | null {
  const properties = Object.keys(utility.declarations);
  if (!utility.known || properties.length === 0) return null;
  return `${utility.variants.join(':')}|${utility.selectorSuffix ?? ''}|${properties.sort().join(',')}`;
}
