/**
 * Builder-side mirror of `src/Tailwind/TailwindRegistry.php`.
 *
 * Both sides load the SAME JSON grammar from resources/tailwind, so the only
 * thing that can drift is the compiler logic — which is exactly what the
 * parity fixture (tests/fixtures/tailwind-parity.json) pins down.
 */
import familiesJson from '../../../../../plugin/resources/tailwind/families.json';
import staticsJson from '../../../../../plugin/resources/tailwind/statics.json';
import variantsJson from '../../../../../plugin/resources/tailwind/variants.json';

export interface StaticDefinition {
  order: number;
  css: Record<string, string>;
}

export interface UtilitySpec {
  order: number;
  css?: string[];
  kind?: string;
  namespace?: string;
  keywords?: Record<string, string>;
  bare?: string;
  bareTheme?: boolean;
  negative?: boolean;
  fractions?: boolean;
  containers?: boolean;
  arbitrary?: 'length' | 'color' | 'number' | 'any';
  childSelector?: boolean;
  forceSelector?: string;
  lineHeight?: boolean;
  wrap?: string;
  compose?: string;
  composeVar?: string[];
  gradientStop?: 'from' | 'via' | 'to';
  special?: string;
}

export interface VariantDefinition {
  order: number;
  type: 'media' | 'selector' | 'supports';
  selector?: string;
  min?: string;
  max?: string;
  raw?: string;
}

export interface FunctionalVariantDefinition {
  order: number;
  type: 'media' | 'selector' | 'supports';
  template: string;
}

type FamilyEntry = UtilitySpec | { variants: UtilitySpec[] };

const rawStatics = staticsJson as unknown as Record<string, StaticDefinition | string>;
const rawFamilies = familiesJson as unknown as {
  families: Record<string, FamilyEntry>;
  composeGroups: Record<string, { property: string; template: string } | string>;
};
const rawVariants = variantsJson as unknown as {
  breakpointOrder: string[];
  deviceVariants: Record<string, string | null>;
  variants: Record<string, VariantDefinition>;
  functionalVariants: Record<string, FunctionalVariantDefinition>;
};

function withoutDoc<T>(source: Record<string, T | string>): Record<string, T> {
  const result: Record<string, T> = {};
  for (const [key, value] of Object.entries(source)) {
    if (key !== '_doc') result[key] = value as T;
  }
  return result;
}

export const STATICS = withoutDoc<StaticDefinition>(rawStatics);
export const FAMILIES = rawFamilies.families;
export const COMPOSE_GROUPS = withoutDoc<{ property: string; template: string }>(rawFamilies.composeGroups);
/** Every custom property a compose group's template reads. */
export const COMPOSE_SLOTS = new Set(Object.values(COMPOSE_GROUPS).flatMap(({ template }) => template.match(/--[a-z-]+/g) ?? []));
export const VARIANTS = rawVariants.variants;
export const FUNCTIONAL_VARIANTS = rawVariants.functionalVariants;
export const BREAKPOINT_ORDER = rawVariants.breakpointOrder;

/**
 * NCanvas's three authoring devices expressed as Tailwind breakpoints.
 * Mobile is the base layer, which is what makes the device switcher and
 * Tailwind's mobile-first cascade the same thing rather than two systems.
 */
export const DEVICE_VARIANTS = rawVariants.deviceVariants as Record<'mobile' | 'tablet' | 'desktop', string | null>;

export type TailwindDevice = keyof typeof DEVICE_VARIANTS;
export const TAILWIND_DEVICES: TailwindDevice[] = ['mobile', 'tablet', 'desktop'];

/** Variant prefix list for a device, e.g. `tablet` -> ['md']. */
export function deviceVariants(device: TailwindDevice): string[] {
  const variant = DEVICE_VARIANTS[device];
  return variant ? [variant] : [];
}

/** Mobile-first scope chain used to read an inherited value back, widest first. */
export function deviceScopeChain(device: TailwindDevice): string[][] {
  const chain: string[][] = [];
  for (const candidate of TAILWIND_DEVICES) {
    chain.push(deviceVariants(candidate));
    if (candidate === device) break;
  }
  return chain;
}

export function hasFamily(name: string): boolean {
  return Object.prototype.hasOwnProperty.call(FAMILIES, name);
}

export function specsFor(family: string): UtilitySpec[] {
  const entry = FAMILIES[family];
  if (!entry) return [];
  return 'variants' in entry ? entry.variants : [entry];
}
