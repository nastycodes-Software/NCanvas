import * as React from 'react';
import { cn } from '@/lib/utils';

const Skeleton = React.forwardRef<HTMLDivElement, React.HTMLAttributes<HTMLDivElement>>(
  ({ className, ...props }, ref) => (
    <div ref={ref} aria-hidden className={cn('animate-pulse rounded-sm bg-[var(--color-bg-muted)]', className)} {...props} />
  )
);
Skeleton.displayName = 'Skeleton';

export { Skeleton };
