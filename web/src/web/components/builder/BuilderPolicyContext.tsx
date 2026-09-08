import { createContext, useContext, type ReactNode } from 'react';

export type BuilderContextType = 'page' | 'component' | 'page_template';
export type BuilderPanel = 'elements' | 'layers' | 'components';

export interface BuilderArtifactOption {
  id: string;
  label: string;
}

interface BuilderArtifactBase {
  contextType: BuilderContextType;
  metadata: Record<string, unknown>;
}

export interface ComponentBuilderArtifact extends BuilderArtifactBase {
  contextType: 'component';
  name: string;
  identifier: string;
  category: string | null;
  description: string | null;
  icon: string | null;
  revision: number;
}

export interface PageBuilderArtifact extends BuilderArtifactBase {
  contextType: 'page';
  title: string;
  slug: string;
  description: string | null;
  themeId: string | null;
  seoTitle: string | null;
  seoDescription: string | null;
  seoMeta: Record<string, unknown>;
  parentId: string | null;
  templateId: string | null;
  position: number;
  path: string | null;
  routingMeta: Record<string, unknown>;
  status: 'draft' | 'published';
}

export interface TemplateBuilderArtifact extends BuilderArtifactBase {
  contextType: 'page_template';
  name: string;
  identifier: string;
  description: string | null;
  thumbnailUrl: string | null;
  themeId: string | null;
  revision: number;
  isDefault: boolean;
}

export type BuilderArtifact = ComponentBuilderArtifact | PageBuilderArtifact | TemplateBuilderArtifact;

export interface BuilderArtifactOptions {
  pages?: BuilderArtifactOption[];
  templates?: BuilderArtifactOption[];
}

export interface BuilderContextPolicy {
  contextType: BuilderContextType;
  /** Translation keys: "Page" / "Pages" / "page" (mid-sentence). */
  artifactLabel: string;
  artifactLabelPlural: string;
  artifactLabelLower: string;
  panels: BuilderPanel[];
  insertionPanel: 'elements' | 'components';
  allowReusableInsertions: boolean;
  themeSelection: 'artifact' | 'preview';
  rootChildType: 'element' | 'component_instance';
  singleTopLevel: boolean;
  /**
   * Whether this artifact can mark where the Page's own content begins.
   *
   * Only a Page Template can: a Page *is* the content, and a Component knows
   * nothing about pages.
   */
  contentPlaceholder: boolean;
  emptyTitle: string;
  emptyDescription: string;
  /** Shown while the only node is an empty root Element (a Component's starting point). */
  /** Translation keys, like emptyTitle/emptyDescription. */
  bareRootTitle: string;
  bareRootDescription: string;
}

/**
 * What each authoring context is, in one place.
 *
 * The three Builders are one product: same canvas, same Layers, same Inspector,
 * same gestures. Everything that legitimately differs between them is a value
 * here — never a check for the artifact type scattered through the editor.
 *
 * Panel order is a shared rule rather than a per-context choice: the libraries
 * you insert from come first, and Layers is always last, so the hierarchy is in
 * the same place whichever Builder you are in.
 */
const POLICIES: Record<BuilderContextType, BuilderContextPolicy> = {
  component: {
    contextType: 'component',
    artifactLabel: 'web.builder.artifact.component',
    artifactLabelPlural: 'web.builder.artifact.components',
    artifactLabelLower: 'web.builder.artifact.component_lower',
    // A Component is built from Elements and may compose other Components, so
    // the Studio offers both libraries alongside the hierarchy.
    panels: ['elements', 'components', 'layers'],
    insertionPanel: 'elements',
    allowReusableInsertions: true,
    themeSelection: 'preview',
    rootChildType: 'element',
    singleTopLevel: true,
    contentPlaceholder: false,
    emptyTitle: 'web.builder.start_root_element',
    emptyDescription: 'web.builder.choose_element_components_root',
    bareRootTitle: 'web.builder.build_inside_root_element',
    bareRootDescription: 'web.builder.select_root_layers_add',
  },
  page: {
    contextType: 'page',
    artifactLabel: 'web.builder.artifact.page',
    artifactLabelPlural: 'web.builder.artifact.pages',
    artifactLabelLower: 'web.builder.artifact.page_lower',
    panels: ['components', 'layers'],
    insertionPanel: 'components',
    allowReusableInsertions: true,
    themeSelection: 'artifact',
    rootChildType: 'component_instance',
    singleTopLevel: false,
    contentPlaceholder: false,
    emptyTitle: 'web.builder.compose_page_components',
    emptyDescription: 'web.builder.click_component_add_drag',
    bareRootTitle: 'web.builder.compose_page_components',
    bareRootDescription: 'web.builder.click_component_add_drag',
  },
  page_template: {
    contextType: 'page_template',
    artifactLabel: 'web.builder.artifact.page_template',
    artifactLabelPlural: 'web.builder.artifact.page_templates',
    artifactLabelLower: 'web.builder.artifact.page_template_lower',
    panels: ['components', 'layers'],
    insertionPanel: 'components',
    allowReusableInsertions: true,
    themeSelection: 'artifact',
    rootChildType: 'component_instance',
    singleTopLevel: false,
    contentPlaceholder: true,
    emptyTitle: 'web.builder.define_new_page_starts',
    emptyDescription: 'web.builder.click_component_add_drag',
    bareRootTitle: 'Define what a new Page starts with',
    bareRootDescription: 'Click a Component to add it, or drag one onto the canvas.',
  },
};

const BuilderPolicyContext = createContext<BuilderContextPolicy | null>(null);

export function BuilderPolicyProvider({ contextType, children }: { contextType: BuilderContextType; children: ReactNode }) {
  // The policy carries keys; every consumer says them through t(). i18n-ignore
  return <BuilderPolicyContext.Provider value={POLICIES[contextType]}>{children}</BuilderPolicyContext.Provider>;
}

export function useBuilderPolicy(): BuilderContextPolicy {
  const policy = useContext(BuilderPolicyContext);
  if (!policy) throw new Error('Builder policy is only available inside BuilderPolicyProvider.'); // i18n-ignore: developer invariant
  return policy;
}
