import * as React from 'react';
import * as TabsPrimitive from '@radix-ui/react-tabs';
import { cn } from '@/lib/utils';

/**
 * Two kinds of tabs, one component.
 *
 * `line` (default) is section navigation: an underline that reads as part
 * of the page — the screens inside a website, the tabs of a settings panel.
 * `segment` is a view switch: a lined pill of mono labels with an inverted
 * active item — list/grid, test/live, day/week. Both are keyboard-navigable
 * Radix tabs; only the skin differs.
 */
type TabsVariant = 'line' | 'segment';
const TabsVariantContext = React.createContext<TabsVariant>('line');

const Tabs = TabsPrimitive.Root;

const TabsList = React.forwardRef<
  React.ElementRef<typeof TabsPrimitive.List>,
  React.ComponentPropsWithoutRef<typeof TabsPrimitive.List> & { variant?: TabsVariant }
>(({ className, variant = 'line', ...props }, ref) => (
  <TabsVariantContext.Provider value={variant}>
    <TabsPrimitive.List
      ref={ref}
      className={cn(
        variant === 'line'
          ? 'flex max-w-full items-end gap-1 overflow-x-auto overflow-y-hidden border-b border-[var(--color-border)] text-[var(--color-fg-muted)]'
          : 'inline-flex h-8 items-stretch gap-0.5 rounded-full border border-[var(--color-border)] bg-[var(--color-bg)] p-0.5 text-[var(--color-fg-muted)]',
        className
      )}
      {...props}
    />
  </TabsVariantContext.Provider>
));
TabsList.displayName = TabsPrimitive.List.displayName;

const TabsTrigger = React.forwardRef<
  React.ElementRef<typeof TabsPrimitive.Trigger>,
  React.ComponentPropsWithoutRef<typeof TabsPrimitive.Trigger>
>(({ className, ...props }, ref) => {
  const variant = React.useContext(TabsVariantContext);
  return (
    <TabsPrimitive.Trigger
      ref={ref}
      className={cn(
        'inline-flex items-center justify-center gap-1.5 whitespace-nowrap outline-none transition-colors focus-visible:outline-none disabled:pointer-events-none disabled:opacity-50 [&>svg]:h-3.5 [&>svg]:w-3.5',
        variant === 'line'
          ? '-mb-px h-9 border-b-2 border-transparent px-1 text-sm font-medium hover:text-[var(--color-fg)] focus-visible:text-[var(--color-fg)] data-[state=active]:border-[var(--color-accent)] data-[state=active]:text-[var(--color-fg)] [&+&]:ml-3'
          : 'rounded-full px-3 font-mono text-[0.625rem] font-medium uppercase tracking-[0.1em] hover:text-[var(--color-fg)] focus-visible:ring-1 focus-visible:ring-[var(--color-accent)] data-[state=active]:bg-[var(--color-ink)] data-[state=active]:text-[var(--color-ink-foreground)]',
        className
      )}
      {...props}
    />
  );
});
TabsTrigger.displayName = TabsPrimitive.Trigger.displayName;

const TabsContent = React.forwardRef<
  React.ElementRef<typeof TabsPrimitive.Content>,
  React.ComponentPropsWithoutRef<typeof TabsPrimitive.Content>
>(({ className, ...props }, ref) => (
  <TabsPrimitive.Content
    ref={ref}
    className={cn('mt-4 focus-visible:outline-none', className)}
    {...props}
  />
));
TabsContent.displayName = TabsPrimitive.Content.displayName;

export { Tabs, TabsList, TabsTrigger, TabsContent };
