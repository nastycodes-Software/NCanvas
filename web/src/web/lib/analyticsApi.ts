import { api } from '@/lib/api';

/**
 * First-party analytics of one website. Every report takes the same range
 * query (`from`, `to`, `environment`, optional segment dimensions) and
 * answers with the current period plus, where it makes sense, the one
 * before it — so a screen can show a change without a second request.
 */

export type AnalyticsEnvironment = 'production' | 'staging' | 'preview';
export type ConsentPolicy = 'necessary' | 'consent' | 'off';

export interface AnalyticsSettings {
  policy: { analytics: ConsentPolicy; behavior: ConsentPolicy; replay: 'off' | 'consent' };
  retention: { events_days: number; sessions_days: number; daily_days: number; replays_days: number };
  sampling: { behavior_percent: number; replay_percent: number };
  environments: AnalyticsEnvironment[];
  exclusions: { paths: string[]; hostnames: string[] };
  replay: { mask_all_inputs: boolean; mask_text: boolean; block_selectors: string[]; max_minutes: number };
  respect_dnt: boolean;
  track_outbound: boolean;
  track_downloads: boolean;
  track_404: boolean;
  track_forms: boolean;
}

export interface AnalyticsRange {
  from: string;
  to: string;
  previous_from: string;
  previous_to: string;
  environment: AnalyticsEnvironment;
  segment: Record<string, string>;
  days: number;
}

export interface RangeQuery {
  from?: string;
  to?: string;
  environment?: AnalyticsEnvironment;
  device?: string;
  country?: string;
  channel?: string;
  campaign?: string;
  referrer?: string;
  page?: string;
  browser?: string;
}

export interface Totals {
  pageviews: number;
  visitors: number;
  sessions: number;
  bounces: number;
  engaged: number;
  duration_seconds: number;
  conversions: number;
  orders: number;
  revenue: number;
  events: number;
  bounce_rate: number;
  engagement_rate: number;
  avg_duration: number;
  pages_per_session: number;
  conversion_rate: number;
}

export interface SeriesPoint {
  day: string;
  sessions: number;
  visitors: number;
  pageviews: number;
  conversions: number;
  orders: number;
  revenue: number;
  [metric: string]: number | string;
}

/** One row of a breakdown: the dimension's value and the metrics summed for it. */
export interface DimensionRow {
  key: string;
  pageviews?: number;
  visitors?: number;
  sessions?: number;
  entrances?: number;
  exits?: number;
  bounces?: number;
  engaged?: number;
  events?: number;
  duration_seconds?: number;
  conversions?: number;
  orders?: number;
  revenue?: number;
  value?: number;
  title?: string | null;
  page_id?: string | null;
  name?: string;
  bounce_rate?: number;
  [extra: string]: unknown;
}

export interface OverviewReport {
  range: AnalyticsRange;
  totals: Totals;
  previous: Totals | null;
  series: SeriesPoint[];
  top_pages: DimensionRow[];
  top_referrers: DimensionRow[];
  channels: DimensionRow[];
  devices: DimensionRow[];
  countries: DimensionRow[];
  goals: DimensionRow[];
  has_commerce: boolean;
  segmented?: boolean;
}

export interface RealtimeReport {
  active_sessions: number;
  active_visitors: number;
  per_minute: Array<{ minute: string; pageviews: number }>;
  pages: Array<{ key: string; sessions: number }>;
  referrers: Array<{ key: string; sessions: number }>;
  recent: Array<{ at: string; type: string; name: string; path: string; device: string | null; country: string | null; product_id: string | null; value: number | null; revenue: number | null }>;
  /** How recently a visit must have been seen to count as active. */
  active_minutes?: number;
  as_of: string;
}

export interface TrafficReport {
  range: AnalyticsRange;
  series: SeriesPoint[];
  channels: DimensionRow[];
  referrers: DimensionRow[];
  campaigns: DimensionRow[];
  sources: DimensionRow[];
  countries: DimensionRow[];
  languages: DimensionRow[];
  devices: DimensionRow[];
  browsers: DimensionRow[];
  os: DimensionRow[];
  hours: Array<{ hour: number; pageviews: number; sessions: number }>;
}

export interface ContentReport {
  range: AnalyticsRange;
  pages: DimensionRow[];
  landing_pages: DimensionRow[];
  exit_pages: DimensionRow[];
  not_found: DimensionRow[];
  outbound: DimensionRow[];
  downloads: DimensionRow[];
  segmented: boolean;
}

export interface BehaviorReport {
  range: AnalyticsRange;
  totals: Record<string, DimensionRow>;
  scroll_depth: Array<{ depth: number; reached: number }>;
  ctas: Array<{ component: string; node_id: string; path: string; events: number; sessions: number }>;
  forms: Array<{ form_id: string; form_start: number; form_progress: number; form_submit: number; form_error: number; sessions: number; completion_rate: number; name?: string }>;
  frustration: Array<{ key: string; rage_clicks: number; dead_clicks: number; sessions: number; title?: string | null }>;
  paths: Array<{ from: string; to: string; sessions: number }>;
}

export interface GoalMatch { path?: string; page_id?: string; name?: string; form_id?: string; [key: string]: unknown }

export interface Goal {
  id: string;
  website_id: string;
  name: string;
  type: 'pageview' | 'event' | 'form_submit' | 'purchase';
  match: GoalMatch;
  value: number | null;
  active: boolean;
  position: number;
  created_at?: string;
  updated_at?: string | null;
}

export interface FunnelStep { name: string; type: Goal['type']; match: GoalMatch }

export interface Funnel {
  id: string;
  website_id: string;
  name: string;
  steps: FunnelStep[];
  window_hours: number;
  active: boolean;
  created_at?: string;
  updated_at?: string | null;
}

export interface FunnelReport {
  steps: Array<{ name: string; sessions: number; rate_from_previous: number; rate_from_start: number; drop_off: number }>;
  entered: number;
  completed: number;
}

export interface FunnelsReport {
  range: AnalyticsRange;
  funnels: Array<Funnel & { report: FunnelReport }>;
}

export interface ConversionsReport {
  range: AnalyticsRange;
  totals: Totals;
  previous: Totals;
  series: SeriesPoint[];
  goals: Array<{ id: string; name: string; type: Goal['type']; active: boolean; conversions: number; value: number; rate: number; series: Array<{ day: string; conversions: number }> }>;
  by_channel: DimensionRow[];
  by_landing: DimensionRow[];
  by_campaign: DimensionRow[];
  by_device: DimensionRow[];
}

export interface EventRow {
  id: number;
  occurred_at: string;
  type: string;
  name: string;
  path: string;
  page_id: string | null;
  device: string | null;
  country: string | null;
  browser: string | null;
  referrer_host: string | null;
  channel: string | null;
  node_id: string | null;
  component: string | null;
  target: string | null;
  value: number | null;
  revenue: number | null;
  product_id: string | null;
  variant_id: string | null;
  props: Record<string, unknown>;
}

export interface EventsReport {
  range: AnalyticsRange;
  custom: DimensionRow[];
  total: number;
  items: EventRow[];
}

export interface HeatmapReport {
  path: string;
  device: string | null;
  clicks: Array<{ node_id: string; component: string | null; kind: string; x: number; y: number; count: number }>;
  nodes: Array<{ node_id: string; component: string | null; count: number; rage: number; dead: number }>;
  scroll: Array<{ depth: number; reached: number }>;
  pageviews: number;
}

export interface ReplaySummary {
  id: string;
  session_id: string;
  environment: string;
  started_at: string;
  last_chunk_at: string;
  duration_seconds: number;
  chunks: number;
  bytes: number;
  pages: number;
  landing_path: string;
  exit_path: string | null;
  device: string | null;
  browser: string | null;
  country: string | null;
  viewport_w: number | null;
  viewport_h: number | null;
  session_pageviews: number;
  session_events: number;
  converted: boolean;
  revenue: number;
  channel: string | null;
  referrer_host: string | null;
  expires_at: string | null;
}

export interface ReplayDetail extends Omit<ReplaySummary, 'chunks'> {
  chunks: Array<{ seq: number; encoding: 'json' | 'gzip'; data: string }>;
  events: Array<{ at: string; type: string; name: string; path: string; target: string | null; value: number | null }>;
}

const base = (websiteId: string) => `/api/v1/web/websites/${encodeURIComponent(websiteId)}/analytics`;
const qs = (params: object) => {
  const search = new URLSearchParams();
  for (const [key, value] of Object.entries(params as Record<string, unknown>)) {
    if (value === undefined || value === null || value === '' || value === false) continue;
    search.set(key, String(value));
  }
  const s = search.toString();
  return s ? `?${s}` : '';
};

export const analyticsApi = {
  overview: (websiteId: string, range: RangeQuery) => api.get<OverviewReport>(`${base(websiteId)}/overview${qs(range)}`),
  realtime: (websiteId: string, environment?: AnalyticsEnvironment) => api.get<RealtimeReport>(`${base(websiteId)}/realtime${qs({ environment })}`),
  traffic: (websiteId: string, range: RangeQuery) => api.get<TrafficReport>(`${base(websiteId)}/traffic${qs(range)}`),
  content: (websiteId: string, range: RangeQuery) => api.get<ContentReport>(`${base(websiteId)}/content${qs(range)}`),
  behavior: (websiteId: string, range: RangeQuery) => api.get<BehaviorReport>(`${base(websiteId)}/behavior${qs(range)}`),
  funnels: (websiteId: string, range: RangeQuery) => api.get<FunnelsReport>(`${base(websiteId)}/funnels${qs(range)}`),
  conversions: (websiteId: string, range: RangeQuery) => api.get<ConversionsReport>(`${base(websiteId)}/conversions${qs(range)}`),
  events: (websiteId: string, range: RangeQuery & { type?: string; name?: string; path?: string; limit?: number; offset?: number }) =>
    api.get<EventsReport>(`${base(websiteId)}/events${qs(range)}`),
  heatmap: (websiteId: string, range: RangeQuery & { path: string; device?: string }) => api.get<HeatmapReport>(`${base(websiteId)}/heatmap${qs(range)}`),

  settings: (websiteId: string) => api.get<{ enabled: boolean; settings: AnalyticsSettings; replay_usage: { count: number; bytes: number } }>(`${base(websiteId)}/settings`),
  updateSettings: (websiteId: string, payload: { enabled?: boolean; settings?: Partial<{ [K in keyof AnalyticsSettings]: Partial<AnalyticsSettings[K]> }> }) =>
    api.put<{ enabled: boolean; settings: AnalyticsSettings }>(`${base(websiteId)}/settings`, payload),
  purge: (websiteId: string) => api.post<{ purged: boolean }>(`${base(websiteId)}/purge`),

  goals: (websiteId: string) => api.get<{ goals: Goal[]; funnels: Funnel[] }>(`${base(websiteId)}/goals`),
  saveGoal: (websiteId: string, id: string | null, payload: Partial<Goal>) =>
    id ? api.put<{ goal: Goal }>(`${base(websiteId)}/goals/${id}`, payload) : api.post<{ goal: Goal }>(`${base(websiteId)}/goals`, payload),
  deleteGoal: (websiteId: string, id: string) => api.del<{ deleted: boolean }>(`${base(websiteId)}/goals/${id}`),
  saveFunnel: (websiteId: string, id: string | null, payload: Partial<Funnel>) =>
    id ? api.put<{ funnel: Funnel }>(`${base(websiteId)}/funnels/${id}`, payload) : api.post<{ funnel: Funnel }>(`${base(websiteId)}/funnels`, payload),
  deleteFunnel: (websiteId: string, id: string) => api.del<{ deleted: boolean }>(`${base(websiteId)}/funnels/${id}`),

  replays: (websiteId: string, params: { from?: string; to?: string; device?: string; path?: string; environment?: AnalyticsEnvironment; converted?: '1'; page?: number; limit?: number } = {}) =>
    api.get<{ items: ReplaySummary[]; total: number; page: number; limit: number }>(`${base(websiteId)}/replays${qs(params)}`),
  replay: (websiteId: string, id: string) => api.get<{ replay: ReplayDetail }>(`${base(websiteId)}/replays/${id}`),
  deleteReplay: (websiteId: string, id: string) => api.del<{ deleted: boolean }>(`${base(websiteId)}/replays/${id}`),
};

/** A ratio (0.234) as a percentage string. */
export function formatRate(rate: number | null | undefined, digits = 1, locale?: string): string {
  if (rate === null || rate === undefined || Number.isNaN(rate)) return '—';
  return `${new Intl.NumberFormat(locale ?? navigator.language, { maximumFractionDigits: digits }).format(rate * 100)} %`;
}

export function formatCount(value: number | null | undefined, locale?: string): string {
  if (value === null || value === undefined) return '—';
  return new Intl.NumberFormat(locale ?? navigator.language).format(value);
}

/** Seconds as `m:ss`. */
export function formatDuration(seconds: number | null | undefined): string {
  if (seconds === null || seconds === undefined) return '—';
  const total = Math.max(0, Math.round(seconds));
  const minutes = Math.floor(total / 60);
  const rest = total % 60;
  return `${minutes}:${rest.toString().padStart(2, '0')}`;
}

/** The relative change between two values, or null when the previous is zero. */
export function change(current: number, previous: number | null | undefined): number | null {
  if (previous === null || previous === undefined || previous === 0) return null;
  return (current - previous) / previous;
}
