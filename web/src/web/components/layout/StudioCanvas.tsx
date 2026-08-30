import type { CSSProperties, ReactNode } from 'react';
import { GROUND, SHEET } from './Chrome';

/*
 * The middle of an immersive surface: the muted ground the artifact sits on
 * and the white frame the artifact is shown in. A Builder renders its canvas
 * through an iframe and a Studio through a frame or the DOM, but the ground
 * and the frame are the same in each; how the canvas is looked at (device,
 * zoom) is in the head above it.
 */

/** The one frame: white page, one radius, one shadow. */
export const STUDIO_FRAME_CLASS = `${SHEET} bg-white`;

export function StudioCanvas({ toolbar, children, className = '', scroll = true, overlay }: {
  /** A bar above the canvas — the editor shell has none; kept for surfaces outside it. */
  toolbar?: ReactNode;
  children: ReactNode;
  className?: string;
  /** The body scrolls by default; off when the child manages its own scrolling. */
  scroll?: boolean;
  /** Floats over the canvas without scrolling with it — a notice, the first-visit tips. */
  overlay?: ReactNode;
}) {
  return (
    <main className={`relative flex min-h-0 min-w-0 flex-1 flex-col ${GROUND} ${className}`}>
      {toolbar}
      <div className={`relative min-h-0 flex-1 ${scroll ? 'overflow-auto' : ''}`}>{children}</div>
      {overlay}
    </main>
  );
}

/**
 * The page frame at a given width, centred on the ground.
 *
 * `page` — the default — is the white sheet a website's own content is shown
 * on. `surface` is the same sheet in the administration's own colours, for a
 * surface that is a document but not a preview: the spam-protection form reads
 * as a page rather than as a panel, yet it is admin interface and has to stay
 * legible when the administration is dark.
 */
export function StudioFrame({ width, tone = 'page', className = '', style, children, onClick }: {
  width?: number;
  tone?: 'page' | 'surface';
  className?: string;
  style?: CSSProperties;
  children: ReactNode;
  onClick?: () => void;
}) {
  return (
    <div
      className={`mx-auto w-full transition-[max-width,width] duration-200 ${STUDIO_FRAME_CLASS} ${className}`}
      // Inline, so it wins over the frame class's white regardless of the
      // order Tailwind happens to emit the two backgrounds in.
      style={tone === 'surface' ? { maxWidth: width, background: 'var(--color-bg)', ...style } : { maxWidth: width, ...style }}
      onClick={onClick}
    >
      {children}
    </div>
  );
}
