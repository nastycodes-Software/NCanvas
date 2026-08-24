import { createElement, Fragment, useCallback, type ReactNode } from 'react';
import { useTranslation } from './I18nProvider';
import type { TranslationKey, TranslationParams } from './translations';

/**
 * Translations with a little markup inside — `Filled from <code>:source</code>
 * at render` — so a sentence stays one sentence in the dictionary instead of
 * three fragments a translator cannot reorder. Only `code`, `strong`, `em`,
 * `b`, `i`, `u` and `kbd` are rendered; anything else stays text.
 */
const TAGS = new Set(['code', 'strong', 'em', 'b', 'i', 'u', 'kbd']);
const TAG = /<(\/?)(code|strong|em|b|i|u|kbd)>/g;

export function richText(text: string, className?: Partial<Record<string, string>>): ReactNode {
  const nodes: ReactNode[] = [];
  const stack: Array<{ tag: string; children: ReactNode[] }> = [];
  let cursor = 0;
  let index = 0;

  const push = (node: ReactNode) => (stack.length ? stack[stack.length - 1].children : nodes).push(node);

  for (const match of text.matchAll(TAG)) {
    const [whole, closing, tag] = match;
    const before = text.slice(cursor, match.index);
    if (before) push(before);
    cursor = (match.index ?? 0) + whole.length;
    if (!TAGS.has(tag)) { push(whole); continue; }
    if (closing === '') {
      stack.push({ tag, children: [] });
    } else {
      const open = stack.pop();
      if (!open) { push(whole); continue; }
      push(createElement(open.tag, { key: index++, className: className?.[open.tag] }, ...open.children));
    }
  }
  const rest = text.slice(cursor);
  if (rest) push(rest);
  while (stack.length) {
    const open = stack.pop()!;
    push(createElement(open.tag, { key: index++, className: className?.[open.tag] }, ...open.children));
  }
  return createElement(Fragment, null, ...nodes);
}

/** `rt(key, params)` — like `t`, but the result carries the markup as elements. */
export function useRichTranslation() {
  const { t } = useTranslation();
  return useCallback(
    (key: TranslationKey, params?: TranslationParams, className?: Partial<Record<string, string>>) => richText(t(key, params), className),
    [t],
  );
}
