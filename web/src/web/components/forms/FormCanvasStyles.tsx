/**
 * The form's real stylesheet, injected into the Form Studio canvas.
 *
 * Compiled from the shared Tailwind grammar by the same compiler the published
 * page uses, so the Studio shows the actual presentation rather than a
 * hand-maintained copy of it.
 *
 * The theme's custom properties are scoped to `.nc-form-canvas`. They carry the
 * same names the admin shell uses for its own design tokens (`--color-border`,
 * `--radius-md`, `--spacing`, …), so emitting them at `:root` would repaint the
 * whole admin page in the previewed website's theme for as long as the
 * Interactive tab is open. Scoped, they reach the form and stop there.
 *
 * The breakpoint is re-anchored the same way. A published form reads the
 * viewport, but the canvas is a box inside an admin layout, so a viewport
 * media query would answer for the window and the device buttons would move
 * nothing. Rewritten as a container query against the canvas, the same
 * compiled rule answers for the width the author actually picked.
 */
import { useMemo } from 'react';

import { formClassSurface } from '../../lib/forms/parts';
import type { ThemeDefinition } from '../../lib/theme';
import { TailwindCompiler } from '../../lib/tailwind/compiler';
import { themeToTailwind } from '../../lib/tailwind/themeBridge';

/**
 * The canvas root the form is rendered into: the theme's scope, and the
 * container the breakpoint measures. It must be the element that carries the
 * device width, with no padding of its own — a container query reads the
 * content box, so padding there would report a narrower device than the author
 * selected.
 */
export const FORM_CANVAS_CLASS = 'nc-form-canvas';

const CONTAINER_NAME = 'nc-canvas';

const FORM_CLASSES = formClassSurface();

/**
 * Re-anchor width media queries onto the canvas.
 *
 * Only width conditions are rewritten; anything else a media query can ask
 * about (reduced motion, contrast, colour scheme) is still a property of the
 * device and has no container equivalent.
 */
function anchorBreakpointsToCanvas(css: string): string {
  return css.replace(/@media\s*\((width\s*[<>=]+[^)]*)\)\s*\{/g, `@container ${CONTAINER_NAME} ($1){`);
}

export function FormCanvasStyles({ theme }: { theme?: ThemeDefinition | null }) {
  const css = useMemo(() => {
    const compiler = new TailwindCompiler(themeToTailwind(theme ?? null));
    const { variables, dark } = compiler.theme;

    const declarations = (values: Record<string, string>) =>
      Object.entries(values)
        .map(([name, value]) => `${name}:${value}`)
        .join(';');

    let scopedTheme = `.${FORM_CANVAS_CLASS}{container:${CONTAINER_NAME}/inline-size;${declarations(variables)}}`;
    if (Object.keys(dark).length > 0) {
      scopedTheme += `.${FORM_CANVAS_CLASS}.dark,.dark .${FORM_CANVAS_CLASS}{${declarations(dark)}}`;
    }

    // The base layer is deliberately left out: Preflight would reset the whole
    // admin page. The canvas only needs the theme variables and the form's own
    // utilities — and those are nested under the canvas class too. The form's
    // grammar shares class names with the admin shell (`flex`, `hidden`,
    // `px-3`, …); emitted flat, and later than the admin stylesheet, they won
    // everywhere in the document: a `flex` compiled here un-hid the header's
    // compact mode switch and a `px-3` pushed the panel search's placeholder
    // under its icon. Nested, they reach the form and stop there.
    // `@property` is only valid at the top level, so it moves out of the nesting.
    const slots: string[] = [];
    const utilities = compiler.compileUtilities(FORM_CLASSES).replace(/@property [^}]*\}/g, (rule) => {
      slots.push(rule);
      return '';
    });
    return scopedTheme + slots.join('') + `.${FORM_CANVAS_CLASS}{${anchorBreakpointsToCanvas(utilities)}}`;
  }, [theme]);

  return <style data-ncanvas-form-canvas>{css}</style>;
}
