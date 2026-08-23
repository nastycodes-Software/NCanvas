import * as React from 'react';
import { cva, type VariantProps } from 'class-variance-authority';
import { cn } from '@/lib/utils';

/**
 * A badge classifies: it is set in the mono label face and carries one of
 * the product's tones. `neutral` is the lined default; the coloured tones
 * are the status system (see `StatusBadge` for the word → tone mapping).
 */
const badgeVariants = cva('neo-badge', {
  variants: {
    variant: {
      primary: 'neo-badge--accent',
      accent: 'neo-badge--accent',
      secondary: '',
      success: 'neo-badge--success',
      warning: 'neo-badge--warning',
      danger: 'neo-badge--error',
      destructive: 'neo-badge--error',
      info: 'neo-badge--info',
      neutral: '',
      outline: '',
      ink: 'neo-badge--ink',
    },
  },
  defaultVariants: { variant: 'neutral' },
});

export interface BadgeProps
  extends React.HTMLAttributes<HTMLSpanElement>,
    VariantProps<typeof badgeVariants> {
  dot?: boolean;
}

function Badge({ className, variant, dot, ...props }: BadgeProps) {
  return (
    <span className={cn(badgeVariants({ variant }), dot && 'neo-badge--dot', className)} {...props} />
  );
}

export { Badge, badgeVariants };
