/**
 * Everything the builder canvas needs to render a document identically to the
 * published page.
 *
 * The shell resolves classes and compiles CSS here, with the same grammar,
 * theme and component map the PHP renderer uses; the iframe runtime only
 * injects the result. That is what removed the hand-maintained styling mirror:
 * there is no second implementation left to drift.
 */
import componentsJson from '../../../../../plugin/resources/tailwind/components.json';
import { host } from '@/lib/host';
import { formClassSurface } from '../forms/parts';
import type { ThemeDefinition } from '../theme';
import { ComponentClasses, resolveDocumentClasses, type ClassNode } from './componentClasses';
import { TailwindCompiler, baseLayer } from './compiler';
import { TailwindParser } from './parser';
import { TailwindTheme } from './theme';
import { themeToTailwind } from './themeBridge';

const COMPONENT_PARTS: Record<string, string> = (() => {
  const parts: Record<string, string> = {};
  const components = (componentsJson as unknown as { components: Record<string, { parts?: Record<string, string> }> }).components;
  for (const [type, definition] of Object.entries(components)) {
    for (const [name, classes] of Object.entries(definition.parts ?? {})) {
      parts[`${type}.${name}`] = classes;
    }
  }
  return parts;
})();

const FORM_CLASSES: string[] = formClassSurface();

/** Sub-element classes the runtime looks up, flattened as `type.part`. */
export function componentParts(): Record<string, string> {
  return COMPONENT_PARTS;
}

export interface CanvasRender {
  /** The document with every node's final class string attached as `__classes`. */
  document: unknown;
  /** Compiled stylesheet: theme variables, base layer and the used utilities. */
  css: string;
  /**
   * The same stylesheet in the two parts the canvas places around the theme
   * CSS, in the published page's order: variables and base layer, then the
   * theme's rules and text styles, then the utilities (WebDocumentRenderer).
   */
  baseCss: string;
  utilityCss: string;
  /** Every class the document uses, for diagnostics and the class inspector. */
  classes: string[];
  theme: TailwindTheme;
}

/** Nav element props whose classes the menu renders onto its links and submenus. */
const MENU_CLASS_PROPS = ['menu_link_class', 'menu_sublink_class', 'menu_submenu_class'] as const;

/** Website menus as the canvas receives them, keyed by identifier. */
export type CanvasMenus = Record<string, { items?: unknown } | null | undefined>;

/**
 * Classes a `nav` element's menu puts on elements the document itself does not
 * contain: the classes the Component gives the menu's links and submenus and,
 * when the shell passes the website's menus, each item's own CSS class. The
 * PHP renderer collects the same classes while it renders the menu, so an
 * authored menu style has CSS on the canvas exactly as on the published page.
 */
function menuClasses(root: ClassNode | undefined, menus: CanvasMenus | null | undefined): string[] {
  const classes: string[] = [];
  const add = (value: unknown) => {
    if (typeof value === 'string') classes.push(...value.split(/\s+/));
  };
  const walkNodes = (node: ClassNode) => {
    if (node.type === 'element') {
      for (const prop of MENU_CLASS_PROPS) add(node.props?.[prop]);
    }
    node.children?.forEach(walkNodes);
  };
  const walkItems = (items: unknown) => {
    if (!Array.isArray(items)) return;
    for (const item of items) {
      if (!item || typeof item !== 'object') continue;
      add((item as { css_class?: unknown }).css_class);
      walkItems((item as { children?: unknown }).children);
    }
  };
  if (root) walkNodes(root);
  for (const menu of Object.values(menus ?? {})) walkItems(menu?.items);
  return classes;
}

/**
 * Resolve and compile a document for the canvas.
 *
 * Component part classes and the form class surface are always included: they
 * are finite, and a component or form that appears after a partial re-render
 * must never find its CSS missing.
 */
export function renderForCanvas(document: unknown, themeDefinition: ThemeDefinition, menus?: CanvasMenus | null): CanvasRender {
  const theme = themeToTailwind(themeDefinition);
  const parser = new TailwindParser(theme);
  const compiler = new TailwindCompiler(theme, parser);

  const root = (document as { root?: ClassNode } | null)?.root;
  const resolved = root
    ? resolveDocumentClasses(root, new ComponentClasses(parser))
    : { root: undefined, classes: [] as string[] };

  const classes = [
    ...resolved.classes,
    ...menuClasses(root, menus),
    ...Object.values(COMPONENT_PARTS).flatMap((value) => value.split(/\s+/)),
    ...FORM_CLASSES,
    'group',
  ].filter(Boolean);

  const baseCss = theme.toCss() + baseLayer() + host.wordpressCss;
  const utilityCss = compiler.compileUtilities(classes);

  return {
    document: resolved.root ? { ...(document as object), root: resolved.root } : document,
    css: baseCss + utilityCss,
    baseCss,
    utilityCss,
    classes: [...new Set(classes)],
    theme,
  };
}
