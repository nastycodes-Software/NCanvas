/**
 * The website studio's server contract: a catalogue of everything that can be
 * chosen, drafts, the plan of a brief, and previews drawn by the production
 * renderer. Names arrive in the administrator's language.
 */
import { withFrameFonts } from '@/lib/host';
import { api, ApiError, send } from '@/lib/api';
import { getActiveLocale } from '@/i18n/activeLocale';
import { briefForServer, type ListItem, type ListKey, type PlannedPage, type Scheme, type StudioBrief } from './brief';


export interface TasteQuestion { id: string; name: string; answers: { id: string; name: string; look: string }[] }
export interface LookInfo { id: string; name: string; summary: string; scheme: Scheme; palettes: string[]; font: string }
export interface PaletteInfo { id: string; name: string; primary: string; dark: string; light: string }
export interface FontInfo { id: string; heading: string; body: string; name: string }
export interface KindInfo { id: string; name: string; owner: boolean; layouts: { id: string; name: string }[] }

export interface StudioCatalog {
  industries: { key: string; name: string; icon: string; sub: { key: string; name: string; find?: string }[] }[];
  languages: { key: string; label: string }[];
  signature: {
    questions: TasteQuestion[];
    looks: LookInfo[];
    palettes: PaletteInfo[];
    fonts: FontInfo[];
    kinds: KindInfo[];
    pages: { type: string; name: string }[];
    scenes: { id: string; url: string; name: string }[];
  };
}

export interface PlanWarning { code: string; params: Record<string, unknown> }

/** What the planner decided where the owner did not. */
export interface StudioPlan {
  look: string;
  seed: number;
  palette: string;
  scheme: Scheme;
  font: string;
  shape: string | null;
  motion: string;
  header: string;
  footer: string;
  /** The palettes that suit trade and look, best first. */
  palettes: string[];
  ranking: string[];
  pages: PlannedPage[];
  /** What this trade can show besides its services, the most telling first, by the name it uses. */
  offer: { recommended: number; lists: { kind: ListKey; name: string | null }[] };
  defaults: { headline: string; lead: string; services: ListItem[]; faq: ListItem[] };
}

export interface CreationResult { website_id: string; home_page_id: string; warnings: PlanWarning[] }

export interface WebsiteCreation {
  id: string;
  status: 'draft' | 'creating' | 'created' | 'failed';
  name: string;
  brief: unknown;
  website_id: string | null;
  created_at: string;
  updated_at: string | null;
}

export interface PreviewRequest {
  brief: StudioBrief;
  page?: string;
  locale?: string | null;
  appearance?: 'light' | 'dark';
  /** A picture: no motion, no scripts. */
  still?: boolean;
  /** Only this section of the page. */
  section?: string;
  /** Marks what can be edited in place. */
  editable?: boolean;
}

/** A preview is a document for a sandboxed frame, so it is fetched raw. */
async function preview({ brief, section, ...request }: PreviewRequest, signal?: AbortSignal): Promise<string> {
  const res = await send('/api/v1/web/website-creations/preview', {
    method: 'POST',
    headers: { Accept: 'text/html', 'Content-Type': 'application/json', 'X-Locale': getActiveLocale() },
    body: JSON.stringify({ ...request, ...(section ? { focus: [section] } : {}), brief: briefForServer(brief) }),
    signal,
  });
  const text = await res.text();
  if (!res.ok) {
    let message = `Preview failed (${res.status})`; // i18n-ignore: translated by i18n/errors.ts
    let code: string | undefined;
    try {
      const parsed = JSON.parse(text) as { error?: string; error_code?: string };
      message = parsed.error ?? message;
      code = parsed.error_code;
    } catch {
      // Not JSON: keep the status message.
    }
    throw new ApiError(message, res.status, code);
  }

  return withFrameFonts(text);
}

const DRAFTS = '/api/v1/web/website-creations';
const draft = (id: string) => `${DRAFTS}/${encodeURIComponent(id)}`;

export interface FontFace { family: string; weight: number; style: string; url: string; format: string }

export const studioApi = {
  catalog: () => api.get<StudioCatalog>('/api/v1/web/site-blueprints'),
  fontFaces: (families: string[]) => api.get<{ faces: FontFace[] }>(`/api/v1/web/site-blueprints/fonts/faces?families=${encodeURIComponent(families.join(','))}`),
  drafts: () => api.get<{ creations: WebsiteCreation[] }>(DRAFTS),
  createDraft: (brief: StudioBrief) => api.post<{ creation: WebsiteCreation }>(DRAFTS, { brief: briefForServer(brief) }),
  getDraft: (id: string) => api.get<{ creation: WebsiteCreation }>(draft(id)),
  saveDraft: (id: string, brief: StudioBrief) => api.put<{ creation: WebsiteCreation }>(draft(id), { brief: briefForServer(brief) }),
  deleteDraft: (id: string) => api.del<{ deleted: boolean }>(draft(id)),
  plan: (brief: StudioBrief) => api.post<{ signature: StudioPlan; warnings: PlanWarning[] }>(`${DRAFTS}/plan`, { brief: briefForServer(brief) }),
  preview,
  create: (id: string, replace: boolean) => api.post<{ creation: WebsiteCreation; result: CreationResult }>(`${draft(id)}/create`, { replace }),
};
