import { useEffect, useState } from 'react';
import { useShortcodes } from '../shortcodes';
import { webApi } from '../webApi';

interface CanvasNode {
  type?: string;
  props?: Record<string, unknown>;
  children?: CanvasNode[];
}

/** How the runtime finds an element's HTML in `nc:setDocument.wordpress`. */
const keyOf = (node: CanvasNode) => JSON.stringify([node.props?.kind ?? 'html', node.props?.code ?? '']);

function wordpressKeys(node: CanvasNode | undefined, keys = new Set<string>()): Set<string> {
  if (node?.type === 'wordpress') keys.add(keyOf(node));
  node?.children?.forEach((child) => wordpressKeys(child, keys));
  return keys;
}

const loaded = new Map<string, string>();

/** The HTML WordPress renders for the document's `wordpress` elements, each loaded once. */
export function useWordPressHtml(root: unknown): Record<string, string> {
  const wanted = JSON.stringify([...wordpressKeys(root as CanvasNode | undefined)]);
  const shortcodes = useShortcodes();
  const [html, setHtml] = useState<Record<string, string>>({});
  useEffect(() => {
    let active = true;
    const keys = JSON.parse(wanted) as string[];
    const cached = (key: string) => `${shortcodes}${key}`;
    const show = () => { if (active) setHtml(Object.fromEntries(keys.map((key) => [key, loaded.get(cached(key)) ?? '']))); };
    // Waits for a pause in typing.
    const timer = window.setTimeout(() => {
      void Promise.all(keys.filter((key) => !loaded.has(cached(key))).map(async (key) => {
        const [kind, code] = JSON.parse(key) as [string, string];
        // Without an answer the canvas keeps its placeholder; the next change asks again.
        const result = await webApi.renderWordPress(kind, code).catch(() => null);
        if (result) loaded.set(cached(key), result.html);
      })).then(show);
    }, keys.every((key) => loaded.has(cached(key))) ? 0 : 400);
    return () => { active = false; window.clearTimeout(timer); };
  }, [wanted, shortcodes]);
  return html;
}
