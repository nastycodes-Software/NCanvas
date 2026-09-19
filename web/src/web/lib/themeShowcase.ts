/**
 * The page the theme studio shows when no page of a website is picked.
 *
 * It is made from the theme being edited: a page's opening and its cards in
 * the theme's own text styles, then every colour, text style, radius and
 * shadow it defines — so whatever is edited in the inspector is on the page.
 *
 * Everything is styled by classes. A node's `styles` are not drawn any more:
 * canvas and published page both compile classes only.
 */
import { createEmptyNode, type DocumentNode, type PageDocument } from './document/types';
import { flattenThemeTokens, tokenReference, type ThemeStudioModel } from './theme';

type Translate = (key: string) => string;

/** The theme's own style for a role, or plain classes where it has none. */
function textClasses(model: ThemeStudioModel, names: string[], fallback: string): string {
  const id = names.find((name) => model.text_styles.some((style) => style.id === name));
  return id ? styleClass(id) : fallback;
}

/** As `compileThemeCss` names it. */
function styleClass(id: string): string {
  return `nc-text-${id.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '')}`;
}

export function themeShowcase(model: ThemeStudioModel, t: Translate): PageDocument {
  let count = 0;
  const node = (type: string, classes: string, props: Record<string, unknown> = {}, children: DocumentNode[] = []): DocumentNode => ({
    ...createEmptyNode({ id: `theme-showcase-${++count}`, type, props }), classes, children,
  });
  const element = (tag: string, classes: string, text = '', children: DocumentNode[] = []) => node('element', classes, { tag, text, attributes: {} }, children);

  const tokens = flattenThemeTokens(model.tokens, undefined, model.token_types);
  const of = (type: string) => tokens.filter((token) => token.type === type);
  const label = textClasses(model, ['label', 'eyebrow', 'label-sm'], 'text-sm font-medium');
  const title = textClasses(model, ['display', 'display-xl', 'h1', 'heading-xl', 'heading'], 'text-5xl font-bold leading-tight tracking-tight');
  const lead = textClasses(model, ['lead', 'body-lg', 'body'], 'text-lg leading-relaxed');
  const heading = textClasses(model, ['h2', 'heading-lg', 'heading'], 'text-3xl font-bold leading-tight');
  const cardTitle = textClasses(model, ['h3', 'heading-sm', 'heading-md'], 'text-xl font-semibold');
  const body = textClasses(model, ['body'], 'text-base leading-relaxed');
  const name = 'mt-2 text-sm text-muted-foreground break-words';

  const card = (titleKey: string, textKey: string) => node('card', 'border border-border', {}, [
    element('h3', cardTitle, t(titleKey)),
    element('p', `mt-3 ${body} text-muted-foreground`, t(textKey)),
  ]);
  const group = (titleKey: string, content: DocumentNode) => node('section', 'border-t border-border bg-background text-foreground', {}, [
    node('container', '', {}, [element('h2', `mb-8 ${heading}`, t(titleKey)), content]),
  ]);
  const boxes = (items: DocumentNode[]) => element('div', 'grid grid-cols-2 gap-6 md:grid-cols-4 lg:grid-cols-6', '', items);
  const box = (path: string, classes: string) => element('div', '', '', [element('div', `h-20 w-full ${classes}`), element('p', name, path)]);

  const colors = of('color');
  const radii = of('radius');
  const shadows = of('shadow');

  return {
    version: 1,
    root: node('page', '', {}, [
      node('section', 'bg-background py-24 text-foreground', {}, [
        node('container', '', {}, [
          element('p', `${label} text-primary`, t('web.theme.studio.theme_foundation')),
          element('h1', `mt-5 max-w-4xl ${title}`, t('web.theme.studio.visual_system_point_view')),
          element('p', `mt-6 max-w-2xl ${lead} text-muted-foreground`, t('web.theme.studio.colors_typography_rhythm_component')),
          node('stack', 'mt-10 flex-wrap', { direction: 'row', gap: '12px', align: 'center' }, [
            node('button', '', { text: t('web.theme.studio.primary_action'), url: '#', variant: 'primary' }),
            node('button', '', { text: t('web.theme.studio.secondary'), url: '#', variant: 'secondary' }),
            node('button', '', { text: t('web.theme.studio.showcase_outline'), url: '#', variant: 'ghost' }),
          ]),
        ]),
      ]),
      node('section', 'bg-background pb-24 pt-0 text-foreground', {}, [
        node('container', '', {}, [
          element('div', 'grid grid-cols-1 gap-6 md:grid-cols-3', '', [
            card('web.theme.studio.foundation', 'web.theme.studio.shared_tokens_keep_visual'),
            card('web.theme.studio.structured_rules', 'web.theme.studio.target_components_safe_semantic'),
            card('web.theme.studio.runtime_proof', 'web.theme.studio.same_stable_document_canvas'),
          ]),
        ]),
      ]),
      ...(colors.length ? [group('web.theme.studio.colors', boxes(colors.map((token) => box(
        token.path.replace(/^color\./, ''),
        `rounded-lg border border-border bg-[${tokenReference(token.path)}]`,
      ))))] : []),
      ...(model.text_styles.length ? [group('web.theme.studio.text_styles', element('div', 'divide-y divide-border', '', model.text_styles.map((style) => element('div', 'py-6', '', [
        element('p', 'mb-2 text-sm text-muted-foreground', style.name || style.id),
        // One line each: a style for a giant wordmark is cut, not wrapped over a screen.
        element('p', `${styleClass(style.id)} overflow-hidden whitespace-nowrap pb-[0.2em]`, t('web.theme.studio.showcase_sample')),
      ]))))] : []),
      ...(radii.length ? [group('web.theme.studio.radii', boxes(radii.map((token) => box(token.path, `border border-border bg-surface rounded-[${tokenReference(token.path)}]`))))] : []),
      ...(shadows.length ? [group('web.theme.studio.showcase_shadows', boxes(shadows.map((token) => box(token.path, `rounded-lg bg-surface shadow-[${tokenReference(token.path)}]`))))] : []),
    ]),
  };
}
