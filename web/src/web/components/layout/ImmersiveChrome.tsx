import { forwardRef, type ReactNode, type SelectHTMLAttributes } from 'react';
import { Link } from 'react-router-dom';
import { Loader2, Monitor, Smartphone, Tablet } from 'lucide-react';

import { Button } from '@/components/ui/button';
import type { Device } from '../../lib/document/types';
import { useTranslation } from '@/i18n/I18nProvider';

/*
 * The small shared pieces of an immersive surface: the toolbar of a
 * panel, the devices, a select that matches the 28px controls, the
 * loading and error screens, and the drag-and-drop indicator. Builders and
 * Studios compose these; none of them defines its own.
 */

// ── PanelToolbar ──────────────────────────────────────────────

/** A slim row of 28px controls under a panel header — Add, a type picker. */
export function PanelToolbar({ children, className = '' }: { children: ReactNode; className?: string }) {
  return (
    <div className={`flex h-12 shrink-0 items-center gap-1 border-b border-[var(--color-border)] px-4 ${className}`}>
      {children}
    </div>
  );
}

// ── Devices ──────────────────────────────────────────────

export const DEVICE_META: Record<Device, { icon: typeof Monitor; label: string }> = {
  desktop: { icon: Monitor, label: 'web.layout.desktop' },
  tablet: { icon: Tablet, label: 'web.layout.tablet' },
  mobile: { icon: Smartphone, label: 'web.layout.mobile' },
};

/**
 * The widths the trio stands for.
 *
 * One definition for every immersive surface: a Builder canvas, a Theme Studio
 * preview and a Form Studio canvas all mean the same thing by "mobile", so a
 * layout that breaks at 390px breaks in all three and is fixed once. A surface
 * whose artifact is narrower than a page — a form is — narrows the desktop and
 * tablet steps but keeps the mobile one, because that is the width a phone is.
 */
export const IMMERSIVE_VIEWPORT_WIDTHS: Record<Device, number> = {
  desktop: 1280,
  tablet: 768,
  mobile: 390,
};

// ── NativeSelect ──────────────────────────────────────────────

/**
 * A native `<select>` at the dense surfaces' control height. Used where the
 * options are many, grouped, or plain strings and a popover would be more
 * ceremony than the choice deserves.
 */
export const NativeSelect = forwardRef<HTMLSelectElement, SelectHTMLAttributes<HTMLSelectElement>>(
  ({ className = '', ...props }, ref) => (
    <select
      ref={ref}
      className={`h-7 min-w-0 rounded-[var(--radius-md)] border border-[var(--color-border)] bg-[var(--color-bg)] px-1.5 text-xs text-[var(--color-fg)] transition-colors hover:border-[var(--color-border-strong)] focus:outline-none focus-visible:border-[var(--color-accent)] focus-visible:ring-1 focus-visible:ring-[var(--color-accent)] disabled:cursor-not-allowed disabled:opacity-50 ${className.includes('w-') ? '' : 'w-full'} ${className}`}
      {...props}
    />
  ),
);
NativeSelect.displayName = 'NativeSelect';

// ── SurfaceState ──────────────────────────────────────────────

type SurfaceStateProps =
  | { loading: true }
  | {
      loading?: false;
      title: string;
      message?: string | null;
      backUrl: string;
      backLabel?: string;
      onRetry?: () => void;
    };

/**
 * What an immersive surface shows before it has anything to show: a spinner
 * while loading, or why it could not load with a way back and a way to retry.
 */
export function SurfaceState(props: SurfaceStateProps) {
  const { t } = useTranslation();
  if (props.loading) {
    return (
      <div className="flex min-h-0 flex-1 items-center justify-center">
        <Loader2 className="h-6 w-6 animate-spin text-[var(--color-fg-muted)]" />
      </div>
    );
  }
  return (
    <div className="flex min-h-0 flex-1 flex-col items-center justify-center gap-4 p-6 text-center">
      <div>
        <h2 className="text-sm font-semibold text-[var(--color-fg)]">{props.title}</h2>
        {props.message && <p className="mt-1 max-w-md text-xs text-[var(--color-fg-muted)]">{props.message}</p>}
      </div>
      <div className="flex gap-2">
        <Button asChild variant="outline" size="sm">
          <Link to={props.backUrl}>{props.backLabel ?? t('common.back')}</Link>
        </Button>
        {props.onRetry && <Button size="sm" onClick={props.onRetry}>{t('common.retry')}</Button>}
      </div>
    </div>
  );
}

// ── Drag and drop ─────────────────────────────────────────────

/** The one drop indicator: a 2px accent line, wherever something can land. */
export const DROP_INDICATOR = {
  /** A standalone line between rows. */
  line: 'h-0.5 rounded-full bg-[var(--color-accent)]',
  /** Drawn on the row itself, above or below it. */
  before: 'border-t-2 border-t-[var(--color-accent)]',
  after: 'border-b-2 border-b-[var(--color-accent)]',
  /** Landing inside the row. */
  inside: 'bg-[var(--color-accent)]/5 ring-1 ring-[var(--color-accent)]/30',
} as const;
