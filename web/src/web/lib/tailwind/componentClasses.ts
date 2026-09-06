/**
 * Builder-side mirror of `src/Tailwind/ComponentClasses.php`, reading the same
 * resources/tailwind/components.json.
 *
 * Component presentation is resolved here, in the builder shell, so the canvas
 * runtime never has to know anything about styling — see `resolveDocumentClasses`.
 */
import componentsJson from '../../../../../plugin/resources/tailwind/components.json';
import { TailwindParser } from './parser';
import { TailwindTheme } from './theme';

interface PropRule {
  prop: string;
  map?: Record<string, string>;
  family?: string;
  kind?: 'length' | 'int' | 'count' | 'color';
  min?: number;
  max?: number;
  default?: string | number;
}

interface ComponentDefinition {
  base?: string;
  props?: PropRule[];
  parts?: Record<string, string>;
}

const COMPONENTS = (componentsJson as unknown as { components: Record<string, ComponentDefinition> }).components;

/** Largest spacing step still worth expressing on the scale. */
const MAX_IDIOMATIC_STEP = 96;

export interface ClassNode {
  type: string;
  props?: Record<string, unknown>;
  classes?: string;
  visibility?: Record<string, boolean>;
  metadata?: Record<string, unknown>;
  children?: ClassNode[];
}

/** Device visibility, matching WebDocumentRenderer::VISIBILITY_CLASSES. */
const VISIBILITY_CLASSES: Record<string, string> = {
  desktop: 'lg:hidden',
  tablet: 'md:max-lg:hidden',
  mobile: 'max-md:hidden',
};

export class ComponentClasses {
  private readonly parser: TailwindParser;

  constructor(parser: TailwindParser = new TailwindParser(TailwindTheme.default())) {
    this.parser = parser;
  }

  part(type: string, part: string): string {
    return COMPONENTS[type]?.parts?.[part] ?? '';
  }

  /** A component's own classes for this node, before the author's. */
  forNode(node: ClassNode): string {
    const definition = COMPONENTS[node.type];
    if (!definition) return '';

    const classes: string[] = [];
    if (definition.base) classes.push(definition.base);
    for (const rule of definition.props ?? []) {
      const resolved = this.classForRule(rule, node);
      if (resolved) classes.push(resolved);
    }
    return classes.join(' ');
  }

  private classForRule(rule: PropRule, node: ClassNode): string | null {
    const raw = node.props?.[rule.prop];

    if (rule.map) {
      const key = typeof raw === 'string' && raw !== '' ? raw : String(rule.default ?? '');
      return rule.map[key] ?? null;
    }
    if (!rule.family) return null;

    switch (rule.kind) {
      case 'length': {
        const value = raw !== undefined && raw !== null && String(raw) !== '' ? String(raw) : String(rule.default ?? '');
        return this.lengthClass(rule.family, value);
      }
      case 'int':
        return this.intClass(rule.family, typeof raw === 'number' || /^\d+$/.test(String(raw)) ? Number(raw) : Number(rule.default ?? 0), rule);
      case 'count':
        return this.intClass(rule.family, Array.isArray(raw) ? raw.length : Number(rule.default ?? 0), rule);
      case 'color':
        return this.colorClass(rule.family, typeof raw === 'string' && raw !== '' ? raw : String(rule.default ?? ''));
      default:
        return null;
    }
  }

  private lengthClass(family: string, value: string): string | null {
    const trimmed = value.trim();
    if (!trimmed) return null;
    if (this.parser.parse(`${family}-${trimmed}`).known) return `${family}-${trimmed}`;

    const match = /^(\d+(?:\.\d+)?)(px|rem)$/.exec(trimmed);
    if (match) {
      const steps = (Number(match[1]) * (match[2] === 'rem' ? 16 : 1)) / 4;
      const halves = steps * 2;
      if (steps <= MAX_IDIOMATIC_STEP && Math.abs(halves - Math.round(halves)) < 0.0001) {
        const scaled = `${family}-${String(steps).replace(/\.0+$/, '')}`;
        if (this.parser.parse(scaled).known) return scaled;
      }
    }
    const arbitrary = `${family}-[${trimmed.split(' ').join('_')}]`;
    return this.parser.parse(arbitrary).known ? arbitrary : null;
  }

  private intClass(family: string, value: number, rule: PropRule): string | null {
    const clamped = Math.max(rule.min ?? 1, Math.min(rule.max ?? 12, Number.isFinite(value) ? value : 0));
    const candidate = `${family}-${clamped}`;
    return this.parser.parse(candidate).known ? candidate : null;
  }

  private colorClass(family: string, value: string): string | null {
    const trimmed = value.trim();
    if (!trimmed || trimmed.toLowerCase() === 'currentcolor') return null;
    for (const candidate of [`${family}-${trimmed}`, `${family}-[${trimmed.split(' ').join('_')}]`]) {
      if (this.parser.parse(candidate).known) return candidate;
    }
    return null;
  }
}

/** The type/tag/component hooks a node carries for theme targeting. */
function hookClasses(node: ClassNode): string {
  let hooks = `nc nc-${String(node.type).replace(/[^a-z0-9-]/g, '')}`;
  if (node.type === 'element') {
    hooks += ` nc-html-${String(node.props?.tag ?? 'div').toLowerCase().replace(/[^a-z0-9-]/g, '')}`;
  }
  const identifier = node.metadata?.component_identifier;
  if (typeof identifier === 'string' && identifier !== '') {
    hooks += ` nc-component nc-component--${identifier.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '')}`;
  }
  return hooks;
}

/**
 * Resolve every node's final class string, exactly as WebDocumentRenderer does,
 * and collect the full class set for the compiler.
 *
 * The canvas runtime consumes `__classes` verbatim, which is what lets it hold
 * no styling logic at all — the property that removed the hand-maintained
 * renderer mirror.
 */
export function resolveDocumentClasses<T extends ClassNode>(
  root: T,
  resolver: ComponentClasses = new ComponentClasses(),
): { root: T; classes: string[] } {
  const collected = new Set<string>();

  const walk = (node: ClassNode): ClassNode => {
    const children = (node.children ?? []).map(walk);
    if (node.type === 'page') return { ...node, children };

    let visibility = '';
    for (const device of ['desktop', 'tablet', 'mobile']) {
      if (node.visibility?.[device] === false) visibility += ` ${VISIBILITY_CLASSES[device]}`;
    }

    // Component defaults first, the author's classes last, so a same-slot
    // conflict resolves in the author's favour.
    const classes = `${hookClasses(node)} ${resolver.forNode(node)}${visibility} ${node.classes ?? ''}`
      .replace(/\s+/g, ' ')
      .trim();

    for (const token of classes.split(' ')) {
      if (token) collected.add(token);
    }

    return { ...node, children, __classes: classes } as ClassNode;
  };

  return { root: walk(root) as T, classes: [...collected] };
}
