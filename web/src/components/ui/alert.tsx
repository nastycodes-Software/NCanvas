import * as React from 'react';
import { cva, type VariantProps } from 'class-variance-authority';
import { AlertTriangle, CheckCircle2, Info, XCircle } from 'lucide-react';
import { cn } from '@/lib/utils';

/**
 * An inline notice: a tinted panel with a left-aligned icon. It is the one
 * way a screen says something beside its content — a warning above a
 * form, the result of a test, the reason a section is disabled.
 */
const alertVariants = cva(
  'relative flex w-full gap-3 rounded-md border px-3.5 py-3 text-sm leading-snug',
  {
    variants: {
      variant: {
        default: 'border-[var(--color-border)] bg-[var(--color-bg)] text-[var(--color-fg)]',
        info: 'border-transparent bg-[var(--color-info-subtle)] text-[var(--color-fg)] [&>svg]:text-[var(--color-info)]',
        success: 'border-transparent bg-[var(--color-success-subtle)] text-[var(--color-fg)] [&>svg]:text-[var(--color-success)]',
        warning: 'border-transparent bg-[var(--color-warning-subtle)] text-[var(--color-fg)] [&>svg]:text-[var(--color-warning)]',
        destructive: 'border-transparent bg-[var(--color-error-subtle)] text-[var(--color-fg)] [&>svg]:text-[var(--color-danger)]',
      },
    },
    defaultVariants: {
      variant: 'default',
    },
  }
);

const ICONS = {
  default: Info,
  info: Info,
  success: CheckCircle2,
  warning: AlertTriangle,
  destructive: XCircle,
} as const;

const Alert = React.forwardRef<
  HTMLDivElement,
  React.HTMLAttributes<HTMLDivElement> & VariantProps<typeof alertVariants> & { icon?: React.ElementType | null }
>(({ className, variant, icon, children, ...props }, ref) => {
  const Icon = icon === undefined ? ICONS[variant ?? 'default'] : icon;
  return (
    <div ref={ref} role={variant === 'destructive' || variant === 'warning' ? 'alert' : 'status'} className={cn(alertVariants({ variant }), className)} {...props}>
      {Icon && <Icon className="mt-0.5 h-4 w-4 shrink-0 text-[var(--color-fg-muted)]" aria-hidden />}
      <div className="min-w-0 flex-1 space-y-1">{children}</div>
    </div>
  );
});
Alert.displayName = 'Alert';

const AlertTitle = React.forwardRef<HTMLParagraphElement, React.HTMLAttributes<HTMLHeadingElement>>(
  ({ className, ...props }, ref) => (
    <h5 ref={ref} className={cn('font-semibold leading-snug', className)} {...props} />
  )
);
AlertTitle.displayName = 'AlertTitle';

const AlertDescription = React.forwardRef<HTMLParagraphElement, React.HTMLAttributes<HTMLParagraphElement>>(
  ({ className, ...props }, ref) => (
    <div ref={ref} className={cn('text-sm text-[var(--color-fg-muted)] [&_p]:leading-relaxed', className)} {...props} />
  )
);
AlertDescription.displayName = 'AlertDescription';

export { Alert, AlertTitle, AlertDescription };
