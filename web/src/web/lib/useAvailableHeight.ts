/**
 * How much room is left below an element, inside the surface it scrolls in.
 *
 * A preview wants the rest of the screen: whatever the administration's header,
 * the page header and its own toolbar have not already taken. That remainder is
 * a measurement, not a constant — the shell's chrome is free to change height,
 * and a page that subtracted a hard-coded `100vh - 3.5rem` would be wrong the
 * day it does.
 *
 * The distance is measured from the top of the scroll container's *content*, so
 * the answer does not change while the page is scrolled: an element 200px down
 * a scrolled region is still 200px down when it is scrolled back.
 *
 * The element is passed as a node rather than as a ref, because a ref does not
 * change identity when its element appears — an effect keyed on one would run
 * while the element is still missing and never again.
 */
import { useCallback, useEffect, useState } from 'react';

/** The nearest ancestor that scrolls, or the document element. */
function scrollParentOf(element: HTMLElement): HTMLElement {
  let node = element.parentElement;
  while (node) {
    const overflowY = getComputedStyle(node).overflowY;
    if (overflowY === 'auto' || overflowY === 'scroll') return node;
    node = node.parentElement;
  }
  return document.documentElement;
}

export interface AvailableHeightOptions {
  /** Space to leave below the element, so it does not touch the edge. */
  gap?: number;
  /** Never report less than this, so a short window still shows something usable. */
  min?: number;
  /**
   * Values that change what sits above the element — a notice that appears, a
   * toolbar that wraps. The measurement is taken again whenever one of them
   * changes. The element's own height is deliberately not watched: it is the
   * result of this measurement, and observing it would feed back into itself.
   */
  deps?: readonly unknown[];
}

/**
 * The pixel height an element can grow to without pushing its scroll container
 * past the bottom of the screen. `null` until the first measurement, so a
 * caller can render its own fallback rather than a flash of the wrong size.
 */
export function useAvailableHeight(
  element: HTMLElement | null,
  { gap = 0, min = 320, deps = [] }: AvailableHeightOptions = {},
): number | null {
  const [height, setHeight] = useState<number | null>(null);

  const measure = useCallback(() => {
    if (!element) return;
    const scroller = scrollParentOf(element);
    const offset = element.getBoundingClientRect().top
      - scroller.getBoundingClientRect().top
      + scroller.scrollTop;
    setHeight(Math.max(min, Math.round(scroller.clientHeight - offset - gap)));
  }, [element, gap, min]);

  useEffect(() => {
    if (!element) return;
    measure();

    // The remainder changes when the scroll container changes size — the
    // window resizes, the shell's chrome grows — and when something above the
    // element appears, which the caller declares through `deps`.
    const observer = new ResizeObserver(() => measure());
    observer.observe(scrollParentOf(element));
    window.addEventListener('resize', measure);
    return () => {
      observer.disconnect();
      window.removeEventListener('resize', measure);
    };
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [element, measure, ...deps]);

  return height;
}

/**
 * The content box of an element, kept current while it is resized.
 *
 * The *content* box, deliberately: a canvas stage carries the padding that
 * keeps the artifact off the edge, and a preview that scaled itself against
 * the padded width would overflow by exactly that padding.
 */
export function useElementSize(element: HTMLElement | null): { width: number; height: number } {
  const [size, setSize] = useState({ width: 0, height: 0 });

  useEffect(() => {
    if (!element) return;
    const observer = new ResizeObserver(([entry]) => {
      const box = entry.contentRect;
      setSize((current) => (current.width === box.width && current.height === box.height
        ? current
        : { width: box.width, height: box.height }));
    });
    observer.observe(element);
    return () => observer.disconnect();
  }, [element]);

  return size;
}

/** The inner width of an element, kept current while it is resized. */
export function useElementWidth(element: HTMLElement | null): number {
  const [width, setWidth] = useState(0);

  useEffect(() => {
    if (!element) return;
    const measure = () => setWidth(element.clientWidth);
    measure();
    const observer = new ResizeObserver(measure);
    observer.observe(element);
    return () => observer.disconnect();
  }, [element]);

  return width;
}
