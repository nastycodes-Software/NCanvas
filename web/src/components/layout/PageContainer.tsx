import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';

/**
 * The one inset every screen inside the app shell shares.
 *
 * The shell hands a page a flush region; this is where the outer padding and
 * the vertical rhythm live, once. Every page starts at the same left edge —
 * a page is never centred in the region, or its title would jump sideways
 * whenever the next screen picked a different width. Three widths cover the
 * page types; they only decide where the page ends on the right:
 *
 *  - `content` — reading and single-column form screens (account, profile);
 *    capped so a paragraph never runs across a 4K display.
 *  - `wide` — dashboards, lists, management tables and sectioned settings;
 *    the whole region, so they share both edges with `full` screens.
 *  - `full` — screens that own their own inner layout (mail, calendar).
 *
 * A `flush` page fills the region edge to edge with its own columns and
 * its own scrolling (the knowledge area): no inset, and the shell drops the
 * scrollbar gutter it keeps for scrolling pages — on a page that never
 * scrolls the shell, that gutter is an empty strip along the right edge.
 *
 * Immersive surfaces (builders, studios) do not use it: they own the whole
 * viewport and carry their own chrome.
 */
export type PageWidth = 'content' | 'wide' | 'full';

const WIDTHS: Record<PageWidth, string> = {
  content: 'max-w-4xl',
  wide: 'max-w-none',
  full: 'max-w-none',
};

/** The horizontal inset of a page, for surfaces that must align with it. */
export const PAGE_INSET_X = 'px-4 sm:px-6 lg:px-8';

/** A page's head as a band across the whole region: takes back the inset `PageContainer` gives it. */
export const PAGE_HEAD = '-mx-4 -mt-5 border-b border-[var(--color-border)] bg-[var(--color-bg)] px-4 py-4 sm:-mx-6 sm:-mt-6 sm:px-6 lg:-mx-8 lg:-mt-7 lg:px-8 lg:py-5';

export function PageContainer({
  children,
  width = 'full',
  flush = false,
  className,
}: {
  children: ReactNode;
  width?: PageWidth;
  flush?: boolean;
  className?: string;
}) {
  return (
    <div
      data-shell-flush={flush || undefined}
      className={cn('w-full', !flush && cn('space-y-6 py-5 sm:py-6 lg:py-7', PAGE_INSET_X), WIDTHS[width], className)}
    >
      {children}
    </div>
  );
}
