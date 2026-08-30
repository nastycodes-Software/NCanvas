/**
 * The shell every Web resource screen is built from.
 *
 * Websites, Pages, Templates, Themes, Components, Forms, Assets and Navigation
 * are different kinds of things and deliberately keep different content
 * layouts — a table here, a grid there, a tree for Pages. What they do share is
 * the frame: the same header, the same toolbar row, the same empty state, the
 * same table chrome and the same spacing.
 *
 * That frame is the framework's own (`@/components/layout/ResourceLayout`), so
 * a Web screen and an Office screen are built from the same pieces; this file
 * re-exports all of it and adds only two aliases that older screens still
 * import — `PageShell` (the wide `PageContainer`) and `ResourceHeader` (the
 * core `PageHeader`). New code imports the core pieces directly.
 */
import { PageContainer } from '@/components/layout/PageContainer';
import { PageHeader, type Crumb } from '@/components/PageHeader';

export * from '@/components/layout/ResourceLayout';
export type { Crumb };

/** @deprecated Import `PageContainer` from `@/components/layout/PageContainer`. */
export const PageShell = PageContainer;

/** @deprecated Import `PageHeader` from `@/components/PageHeader`. */
export const ResourceHeader = PageHeader;
