/** What every stage of the website studio shares: the brief, its plan, and the ways to change them. */
import { createContext, useContext } from 'react';
import type { Stage, StudioBrief } from '../../lib/studio/brief';
import type { StudioCatalog, StudioPlan } from '../../lib/studio/api';

export interface StudioContextValue {
  catalog: StudioCatalog;
  brief: StudioBrief;
  /** `quiet`: the canvas shows the change already and is not drawn again. */
  update: (change: (brief: StudioBrief) => StudioBrief, options?: { quiet?: boolean }) => void;
  plan: StudioPlan | null;
  stage: Stage;
  goTo: (stage: Stage) => void;
  creationId: string | null;
  create: () => void;
  creating: boolean;
}

export const StudioContext = createContext<StudioContextValue | null>(null);

export function useStudio(): StudioContextValue {
  const value = useContext(StudioContext);
  if (value === null) throw new Error('useStudio must be used within the website studio');

  return value;
}
