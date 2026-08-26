import { Badge, type BadgeProps } from '@/components/ui/badge';
import { useTranslation } from '@/i18n/I18nProvider';
import { hasTranslation } from '@/i18n/translations';

/**
 * The product's status system: one word → one tone, everywhere.
 *
 * A website that is `active`, a page that is `published`, a deployment that
 * `succeeded` and a provider that is `connected` are all "good", so they are
 * all green. `draft`, `pending` and `paused` are quiet; `running` and
 * `trialing` are in motion (accent); `failed`, `error` and `suspended` are
 * red; `warning`, `overdue` and `expiring` are amber. Unknown words are
 * neutral — a module never invents a fifth colour.
 */
export type StatusTone = 'success' | 'warning' | 'danger' | 'info' | 'accent' | 'neutral';

const TONES: Record<string, StatusTone> = {
  // good
  active: 'success', enabled: 'success', published: 'success', live: 'success', connected: 'success',
  healthy: 'success', succeeded: 'success', success: 'success', completed: 'success', done: 'success',
  paid: 'success', verified: 'success', passed: 'success', ok: 'success', online: 'success', ready: 'success',
  approved: 'success', accepted: 'success', installed: 'success', valid: 'success', open: 'success',
  // in motion
  running: 'accent', trialing: 'accent', trial: 'accent', in_progress: 'accent', deploying: 'accent',
  processing: 'accent', syncing: 'accent', scheduled: 'accent', new: 'accent', sent: 'accent', invited: 'accent',
  // quiet
  draft: 'neutral', pending: 'neutral', paused: 'neutral', inactive: 'neutral', disabled: 'neutral',
  archived: 'neutral', unpublished: 'neutral', disconnected: 'neutral', offline: 'neutral', closed: 'neutral',
  cancelled: 'neutral', canceled: 'neutral', skipped: 'neutral', none: 'neutral', unknown: 'neutral',
  not_started: 'neutral', todo: 'neutral', backlog: 'neutral',
  // attention
  warning: 'warning', overdue: 'warning', expiring: 'warning', expired: 'warning', degraded: 'warning',
  past_due: 'warning', unpaid: 'warning', partial: 'warning', stale: 'warning', review: 'warning',
  // broken
  failed: 'danger', error: 'danger', errored: 'danger', suspended: 'danger', blocked: 'danger', banned: 'danger',
  rejected: 'danger', revoked: 'danger', critical: 'danger', spam: 'danger', locked: 'danger', invalid: 'danger',
  // informational
  info: 'info', beta: 'info', preview: 'info', system: 'info',
};

export function statusTone(status: string | null | undefined): StatusTone {
  if (!status) return 'neutral';
  return TONES[String(status).toLowerCase().replace(/[\s-]+/g, '_')] ?? 'neutral';
}

const VARIANT: Record<StatusTone, NonNullable<BadgeProps['variant']>> = {
  success: 'success',
  warning: 'warning',
  danger: 'danger',
  info: 'info',
  accent: 'accent',
  neutral: 'neutral',
};

/**
 * The word for a status in the reader's language: `status.<word>` when the
 * dictionary knows it, else the machine word as it came.
 */
// i18n-uses: status.*
export function useStatusLabel(): (status: string | null | undefined) => string {
  const { t } = useTranslation();
  return (status) => {
    if (!status) return '—';
    const key = `status.${String(status).toLowerCase().replace(/[\s-]+/g, '_')}`;
    return hasTranslation(key) ? t(key) : String(status);
  };
}

/**
 * A status as a badge. `label` is the translated word to show; `status` is
 * the machine word that picks the tone. With only `status` given, its
 * translated word is shown (the machine word when there is none).
 */
export function StatusBadge({
  status,
  label,
  tone,
  dot = true,
  className,
}: {
  status?: string | null;
  label?: string;
  /** Overrides the word → tone lookup. */
  tone?: StatusTone;
  dot?: boolean;
  className?: string;
}) {
  const resolved = tone ?? statusTone(status);
  const statusLabel = useStatusLabel();
  return (
    <Badge variant={VARIANT[resolved]} dot={dot} className={className}>
      {label ?? statusLabel(status)}
    </Badge>
  );
}

/** A coloured dot with a label — the status system for tight rows. */
export function StatusDot({ status, tone, label, className }: { status?: string | null; tone?: StatusTone; label?: string; className?: string }) {
  const resolved = tone ?? statusTone(status);
  const statusLabel = useStatusLabel();
  const color =
    resolved === 'success' ? 'var(--color-success)'
      : resolved === 'warning' ? 'var(--color-warning)'
      : resolved === 'danger' ? 'var(--color-danger)'
      : resolved === 'info' ? 'var(--color-info)'
      : resolved === 'accent' ? 'var(--color-accent)'
      : 'var(--color-fg-subtle)';
  return (
    // A dot without a word still names its status, as a tooltip.
    <span className={className ? `inline-flex items-center gap-1.5 ${className}` : 'inline-flex items-center gap-1.5'} title={label ? undefined : statusLabel(status)}>
      <span className="h-1.5 w-1.5 shrink-0 rounded-full" style={{ background: color }} aria-hidden />
      {label && <span className="text-xs text-[var(--color-fg-muted)]">{label}</span>}
    </span>
  );
}
