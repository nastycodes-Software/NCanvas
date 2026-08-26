import { useState, type ReactNode } from 'react';
import { ChevronDown } from 'lucide-react';
import { cn } from '@/lib/utils';

interface SettingsSectionProps {
  title: ReactNode;
  description?: ReactNode;
  /** `false` makes the section a fold that starts closed; otherwise it is always open. */
  defaultOpen?: boolean;
  /** A fold that starts open. */
  collapsible?: boolean;
  /** Rendered on the header's right edge — a switch, a small action. */
  actions?: ReactNode;
  children: ReactNode;
  className?: string;
  /** No body padding: for a section whose body is a table. */
  flush?: boolean;
}

/**
 * One group of settings: a titled card with the fields in its body.
 *
 * Sections are open by default — a settings page is read top to bottom and
 * a closed fold hides what the person came for. A section folds only when
 * it is secondary (`defaultOpen={false}`) or when the caller asks
 * (`collapsible`). The header's right edge takes an action or a switch that
 * governs the whole section.
 */
export function SettingsSection({
  title,
  description,
  defaultOpen = true,
  collapsible,
  actions,
  children,
  className,
  flush = false,
}: SettingsSectionProps) {
  const foldable = collapsible || defaultOpen === false;
  const [open, setOpen] = useState(defaultOpen);
  const shown = foldable ? open : true;

  const heading = (
    <div className="min-w-0 flex-1">
      <h3 className="text-sm font-semibold text-[var(--color-fg)]">{title}</h3>
      {description && <p className="mt-0.5 text-xs text-[var(--color-fg-muted)]">{description}</p>}
    </div>
  );

  return (
    <section className={cn('rounded-lg border border-[var(--color-border)] bg-[var(--color-bg)]', className)}>
      <div className={cn('flex items-start justify-between gap-3 px-4 py-3', shown && 'border-b border-[var(--color-border-subtle)]')}>
        {foldable ? (
          <button
            type="button"
            onClick={() => setOpen((v) => !v)}
            className="flex min-w-0 flex-1 items-start gap-2 text-left focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-accent)] rounded-sm"
            aria-expanded={open}
          >
            <ChevronDown className={cn('mt-0.5 h-4 w-4 shrink-0 text-[var(--color-fg-muted)] transition-transform duration-200', !open && '-rotate-90')} />
            {heading}
          </button>
        ) : (
          heading
        )}
        {actions && <div className="flex shrink-0 items-center gap-2">{actions}</div>}
      </div>
      {shown && <div className={cn(!flush && 'space-y-4 px-4 py-4')}>{children}</div>}
    </section>
  );
}
