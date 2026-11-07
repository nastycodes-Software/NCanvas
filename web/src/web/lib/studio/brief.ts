/**
 * The website studio's document: a creation brief whose `signature` holds
 * every decision about look, structure and words.
 *
 * All changes are pure functions from brief to brief, so undo is a list of
 * briefs and the server stays the only place that knows how a website is
 * built. Whatever the owner leaves open is absent, and the planner decides it.
 *
 * No React, no `@/` imports: `web/tests` loads this file directly.
 */

export type Tone = 'paper' | 'soft' | 'slab' | 'brand';
export type Scheme = 'light' | 'dark' | 'both';
export type Action = 'offer' | 'appointment' | 'call' | 'visit';
export type PageType = 'home' | 'services' | 'prices' | 'projects' | 'gallery' | 'dates' | 'about' | 'team' | 'jobs' | 'faq' | 'contact';

export interface SectionChoice { id: string; kind: string; layout: string | null; tone: Tone | null }
export interface PageChoice { type: PageType; sections: SectionChoice[] | null }

/** The lists only the owner can fill; each entry is a row of texts. */
export type ListKey = 'services' | 'prices' | 'projects' | 'dates' | 'jobs' | 'area' | 'quotes' | 'team' | 'stats' | 'faq' | 'history';
export type ListItem = Record<string, string>;

export interface Signature {
  v: 1;
  taste: Record<string, string>;
  action: Action | null;
  look: string | null;
  seed: number;
  palette: string | null;
  scheme: Scheme | null;
  font: string | null;
  shape: 'sharp' | 'soft' | 'round' | null;
  motion: 'calm' | 'none' | null;
  header: string | null;
  footer: string | null;
  pages: PageChoice[] | null;
  /** `<page>/<section>/<prop>` → language → text. */
  texts: Record<string, Record<string, string>>;
  /** `<page>/<section>/<prop>` → an uploaded picture's path or `lib:<scene>`. */
  pictures: Record<string, string>;
  services: ListItem[];
  prices: ListItem[];
  /** Projects, rooms, vehicles, works …: whatever the trade shows. */
  projects: ListItem[];
  dates: ListItem[];
  jobs: ListItem[];
  /** The places the business works in. */
  area: ListItem[];
  quotes: ListItem[];
  team: ListItem[];
  history: ListItem[];
  stats: ListItem[];
  faq: ListItem[];
}

export interface StudioBrief {
  brief_version: 1;
  project: { name: string; brand: string; industry: string | null; subindustry: string | null; website_type: string | null; description: string; tagline: string };
  facts: { email: string; phone: string; street: string; postal_code: string; city: string; country: string; hours: string };
  branding: { logo: string | null; logo_dark: string | null; colors: string[]; images: string[] };
  languages: { default: string; additional: string[] };
  options: { contact_form: boolean; legal_pages: boolean; publish: boolean };
  signature: Signature;
}

/** The fields of one entry of each list, in the order they are asked. */
export const LIST_FIELDS: Record<ListKey, { fields: string[]; long: string[]; max: number }> = {
  services: { fields: ['title', 'text'], long: ['text'], max: 12 },
  prices: { fields: ['group', 'name', 'price', 'text'], long: ['text'], max: 60 },
  projects: { fields: ['title', 'place', 'text', 'image'], long: ['text'], max: 24 },
  dates: { fields: ['date', 'title', 'place', 'text'], long: ['text'], max: 24 },
  jobs: { fields: ['title', 'type', 'text'], long: ['text'], max: 12 },
  area: { fields: ['name'], long: [], max: 40 },
  quotes: { fields: ['quote', 'name', 'role'], long: ['quote'], max: 9 },
  history: { fields: ['year', 'title', 'text', 'image'], long: ['text'], max: 14 },
  team: { fields: ['name', 'role', 'image'], long: [], max: 16 },
  stats: { fields: ['value', 'label'], long: [], max: 4 },
  faq: { fields: ['question', 'answer'], long: ['answer'], max: 16 },
};

export const LIST_KEYS = Object.keys(LIST_FIELDS) as ListKey[];

export function emptyBrief(language = 'de'): StudioBrief {
  return {
    brief_version: 1,
    project: { name: '', brand: '', industry: null, subindustry: null, website_type: null, description: '', tagline: '' },
    facts: { email: '', phone: '', street: '', postal_code: '', city: '', country: '', hours: '' },
    branding: { logo: null, logo_dark: null, colors: [], images: [] },
    languages: { default: language, additional: [] },
    options: { contact_form: true, legal_pages: true, publish: false },
    signature: {
      v: 1, taste: {}, action: null, look: null, seed: 0, palette: null, scheme: null, font: null, shape: null, motion: null, header: null, footer: null,
      pages: null, texts: {}, pictures: {}, services: [], prices: [], projects: [], dates: [], jobs: [], area: [], quotes: [], team: [], stats: [], faq: [], history: [],
    },
  };
}

type Loose = Record<string, unknown>;
const record = (value: unknown): Loose => (value !== null && typeof value === 'object' && !Array.isArray(value) ? value as Loose : {});
const list = <T,>(value: unknown): T[] => (Array.isArray(value) ? value as T[] : []);

/**
 * A stored brief, complete again. PHP sends an empty map as `[]`, and a draft
 * of the earlier wizard has no `signature`: its business, contact details,
 * logo, colours and pictures come along, its design starts afresh.
 */
export function hydrateBrief(stored: unknown, language = 'de'): StudioBrief {
  const base = emptyBrief(language);
  const input = record(stored);
  const branding = record(input.branding);
  const colors = record(input.colors);
  const signature = record(input.signature);
  const facts = record(input.facts);

  return {
    ...input,
    brief_version: 1,
    project: { ...base.project, ...record(input.project) },
    facts: { ...base.facts, ...Object.fromEntries(Object.entries(facts).filter(([, value]) => typeof value === 'string')) },
    branding: {
      ...branding,
      logo: typeof branding.logo === 'string' ? branding.logo : null,
      logo_dark: typeof branding.logo_dark === 'string' ? branding.logo_dark : null,
      colors: list<string>(branding.colors).length > 0 ? list<string>(branding.colors) : list<string>(colors.brand),
      images: list<string>(branding.images),
    },
    languages: { ...base.languages, ...record(input.languages) },
    options: { ...base.options, ...record(input.options) },
    signature: {
      ...base.signature,
      ...signature,
      taste: record(signature.taste) as Record<string, string>,
      texts: record(signature.texts) as Signature['texts'],
      pictures: record(signature.pictures) as Signature['pictures'],
      pages: Array.isArray(signature.pages) ? signature.pages as PageChoice[] : null,
      ...Object.fromEntries(LIST_KEYS.map((key) => [key, list<ListItem>(signature[key])])),
    },
  } as StudioBrief;
}

export function withProject(brief: StudioBrief, patch: Partial<StudioBrief['project']>): StudioBrief {
  const project = { ...brief.project, ...patch };
  // The sender shown on the website follows its name.
  if (patch.name !== undefined) project.brand = patch.name;

  return { ...brief, project };
}

export function withFacts(brief: StudioBrief, patch: Partial<StudioBrief['facts']>): StudioBrief {
  return { ...brief, facts: { ...brief.facts, ...patch } };
}

export function withSignature(brief: StudioBrief, patch: Partial<Signature>): StudioBrief {
  return { ...brief, signature: { ...brief.signature, ...patch } };
}

/** An answer about taste; null leaves the question open. */
export function withTaste(brief: StudioBrief, question: string, answer: string | null): StudioBrief {
  const taste = { ...brief.signature.taste };
  if (answer === null) delete taste[question];
  else taste[question] = answer;

  return withSignature(brief, { taste });
}

/**
 * Another look. Words, pictures and the order of the sections are the owner's
 * and stay; layouts, tones and colours belonged to the look and are chosen anew.
 */
export function withLook(brief: StudioBrief, look: string, seed = brief.signature.seed): StudioBrief {
  const pages = brief.signature.pages?.map((page) => ({ ...page, sections: page.sections?.map((s) => ({ ...s, layout: null, tone: null })) ?? null })) ?? null;

  return withSignature(brief, { look, seed, pages, header: null, footer: null, font: null, shape: null, scheme: null, palette: brief.signature.palette === 'brand' ? 'brand' : null });
}

/** The colour of the owner's brand; none gives the choice back to the look. */
export function withBrandColor(brief: StudioBrief, color: string | null): StudioBrief {
  return withSignature({ ...brief, branding: { ...brief.branding, colors: color === null ? [] : [color] } }, { palette: color === null ? null : 'brand' });
}

export interface PlannedPage { key: string; title: string; path: string; legal: boolean; sections: SectionChoice[] }

/** The pages as the owner's own choice: what the planner drew becomes editable. */
function ownPages(brief: StudioBrief, planned: PlannedPage[]): PageChoice[] {
  return brief.signature.pages ?? planned.filter((page) => !page.legal).map((page) => ({ type: page.key as PageType, sections: null }));
}

/** One page's sections changed; the rest of the website stays as it is. */
export function withSections(brief: StudioBrief, planned: PlannedPage[], page: string, change: (sections: SectionChoice[]) => SectionChoice[]): StudioBrief {
  const drawn = planned.find((p) => p.key === page);
  if (!drawn || drawn.legal) return brief;
  const pages = ownPages(brief, planned).map((entry) => (entry.type === page ? { ...entry, sections: change(drawn.sections.map((s) => ({ ...s }))) } : entry));

  return withSignature(brief, { pages });
}

export function moveSection(brief: StudioBrief, planned: PlannedPage[], page: string, id: string, to: number): StudioBrief {
  return withSections(brief, planned, page, (sections) => {
    const from = sections.findIndex((s) => s.id === id);
    if (from < 0) return sections;
    const next = sections.slice();
    const [moved] = next.splice(from, 1);
    next.splice(Math.max(0, Math.min(next.length, to)), 0, moved);

    return next;
  });
}

/** A section's name on its page: its kind, numbered when there are several. */
export function sectionId(sections: SectionChoice[], kind: string): string {
  const taken = new Set(sections.map((s) => s.id));
  let id = kind;
  for (let n = 2; taken.has(id); n++) id = `${kind}-${n}`;

  return id;
}

/** A page switched on or off; the start page always exists. */
export function togglePage(brief: StudioBrief, planned: PlannedPage[], type: PageType, order: readonly PageType[]): StudioBrief {
  if (type === 'home') return brief;
  const pages = ownPages(brief, planned);
  const next = pages.some((p) => p.type === type) ? pages.filter((p) => p.type !== type) : [...pages, { type, sections: null }];

  return withSignature(brief, { pages: next.sort((a, b) => order.indexOf(a.type) - order.indexOf(b.type)) });
}

export function withText(brief: StudioBrief, place: string, locale: string, text: string): StudioBrief {
  const texts = { ...brief.signature.texts, [place]: { ...brief.signature.texts[place], [locale]: text } };

  return withSignature(brief, { texts });
}

export function withPicture(brief: StudioBrief, place: string, picture: string | null): StudioBrief {
  const pictures = { ...brief.signature.pictures };
  if (picture === null) delete pictures[place];
  else pictures[place] = picture;

  return withSignature(brief, { pictures });
}

/**
 * The owner's own list replaces what the page said before, so words typed
 * straight into those entries no longer stand over it.
 */
export function withList(brief: StudioBrief, key: ListKey, items: ListItem[]): StudioBrief {
  const texts = Object.fromEntries(Object.entries(brief.signature.texts).filter(([place]) => {
    const [, section, prop] = place.split('/');

    return section?.replace(/-\d+$/, '') !== key || !prop?.startsWith('item_');
  }));

  const next = items.slice(0, LIST_FIELDS[key].max);
  // Where the owner chose the pages, a list filled for the first time still brings its own along.
  const pages = brief.signature.pages;
  const type = OWN_PAGE[key];
  const fresh = pages !== null && type !== undefined && brief.signature[key].length === 0 && next.length > 0 && pages.length > 1 && !pages.some((page) => page.type === type);

  return withSignature(brief, { [key]: next, texts, ...(fresh ? { pages: [...pages, { type, sections: null }].sort((a, b) => PAGE_ORDER.indexOf(a.type) - PAGE_ORDER.indexOf(b.type)) } : {}) });
}

const PAGE_ORDER: readonly PageType[] = ['home', 'services', 'prices', 'projects', 'gallery', 'dates', 'about', 'team', 'jobs', 'faq', 'contact'];

/** Lists that become a page as soon as they are filled. */
const OWN_PAGE: Partial<Record<ListKey, PageType>> = { prices: 'prices', projects: 'projects', dates: 'dates', jobs: 'jobs' };

/** The page on which a list is seen best: its own, else the one that shows it, else the start page. */
export function listPage(key: ListKey, planned: PlannedPage[]): string {
  const pages = planned.filter((page) => !page.legal && page.key !== 'home');

  return (pages.find((page) => page.key === key) ?? pages.find((page) => page.sections.some((section) => section.kind === key)))?.key ?? 'home';
}

/** Places typed as a text, one per line or between commas, and back. */
export function placesFrom(text: string): ListItem[] {
  return [...new Set(text.split(/[\n,;]+/).map((name) => name.trim()).filter((name) => name !== ''))].slice(0, LIST_FIELDS.area.max).map((name) => ({ name }));
}

/** What reaches the server: entries of which nothing is filled in stay here. */
export function briefForServer(brief: StudioBrief): StudioBrief {
  const lists = Object.fromEntries(LIST_KEYS.map((key) => [key, brief.signature[key].filter((item) => Object.values(item).some((value) => (value ?? '').trim() !== ''))]));

  return { ...brief, signature: { ...brief.signature, ...lists } };
}

export function canCreate(brief: StudioBrief): boolean {
  return brief.project.name.trim() !== '';
}

export type Stage = 'story' | 'content' | 'taste' | 'looks' | 'draft';
export const STAGES: readonly Stage[] = ['story', 'content', 'taste', 'looks', 'draft'];

/** Where a draft opened again goes on. */
export function resumeStage(brief: StudioBrief): Stage {
  if (!canCreate(brief)) return 'story';
  if (brief.signature.look !== null) return 'draft';

  return Object.keys(brief.signature.taste).length > 0 ? 'looks' : 'story';
}

export interface Suggestion { look: string; seed: number }

/** What is laid out to choose from: the best looks, each in a version of its own. */
export function suggestions(ranking: string[], round: number, count = 4): Suggestion[] {
  if (ranking.length === 0) return [];

  // Later rounds go down the ranking and return to its top in another version.
  return Array.from({ length: Math.min(count, ranking.length) }, (_, i) => {
    const at = round * count + i;

    return { look: ranking[at % ranking.length], seed: Math.floor(at / ranking.length) * 5 + (at % 3) };
  });
}

export interface TradeOption { industry: string; sub: string | null; label: string; group: string; find?: string }

const plain = (value: string): string => value.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/ß/g, 'ss');

/** Trades by their name first, then by what else people call them, then by their industry. */
export function searchTrades(trades: TradeOption[], query: string, limit = 40): TradeOption[] {
  const q = plain(query.trim());
  if (q === '') return trades.filter((trade) => trade.sub !== null).slice(0, limit);
  const rank = (trade: TradeOption): number => {
    const label = plain(trade.label);
    if (label.startsWith(q)) return 0;
    if (label.split(/[^a-z0-9]+/).some((word) => word.startsWith(q))) return 1;
    const others = plain(trade.find ?? '');
    if (others.split(/[^a-z0-9]+/).some((word) => word.startsWith(q))) return 2;
    if (label.includes(q)) return 3;
    if (others.includes(q)) return 4;
    const group = plain(trade.group);
    if (group.includes(q)) return 5;
    const all = `${label} ${others} ${group}`;

    return q.split(/\s+/).every((word) => all.includes(word)) ? 6 : 9;
  };

  return trades.map((trade) => ({ trade, at: rank(trade) })).filter((entry) => entry.at < 9).sort((a, b) => a.at - b.at).slice(0, limit).map((entry) => entry.trade);
}
