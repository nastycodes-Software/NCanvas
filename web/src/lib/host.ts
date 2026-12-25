/** What `NCanvas\Admin::config()` hands to the interface. */
export interface HostConfig {
  rest: string;
  nonce: string;
  locale: 'de' | 'en';
  user: { id: number; name: string; email: string };
  permissions: string[];
  website: string;
  uploads: string;
  home: string;
  admin: string;
  /** What a page can be the template of: target → name. */
  templates: Record<string, string>;
  shop: boolean;
  seoPlugin: string | null;
  versolect: boolean;
  /** Whether WordPress can talk to a language model. */
  ai: boolean;
  wordpressCss: string;
  /** Version of the plugin. */
  version: string;
  /** Versions of what it runs on, for administrators only. */
  system?: { wordpress: string; php: string };
  /** For those who may update plugins. */
  update: { url: string; plugin: string; nonce: string } | null;
}

declare global {
  interface Window {
    ncanvas: HostConfig;
    /** On the WordPress screen around this document (`resources/admin.js`). */
    ncanvasFrame?: { route(hash: string): void; focus(on: boolean): void; toggleTheme(): void };
  }
}

export const host = window.ncanvas;

/** The REST address of a call the module knows as `/api/v1/web/…`. */
export function restUrl(path: string): string {
  const [route = '', query = ''] = path.replace(/^\/api\/v1\/web/, '').split('?');
  const url = new URL(host.rest);
  // Without readable permalinks the route itself is a query parameter.
  const plain = url.searchParams.get('rest_route');
  if (plain !== null) url.searchParams.set('rest_route', plain.replace(/\/$/, '') + route);
  else url.pathname = url.pathname.replace(/\/$/, '') + route;
  new URLSearchParams(query).forEach((value, key) => url.searchParams.append(key, value));
  return url.toString();
}

/**
 * A document or stylesheet for an isolated frame, with its fonts asked for at the REST API. Such a frame has no
 * origin, and most servers hand font files only to pages of the same one.
 */
export function withFrameFonts(text: string): string {
  const folder = `${host.uploads}ncanvas/fonts/`.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
  return text.replace(new RegExp(`(?:https?://[^/"'()\\s]+)?${folder}([\\w./-]+)`, 'g'), (_, file: string) => restUrl(`/public/font?file=${file}`));
}

interface WpMediaFrame {
  on(event: string, listener: () => void): void;
  open(): void;
  content: { mode(mode: 'browse'): void };
  state(): { get(key: 'selection'): { toJSON(): Array<{ url: string }> } };
}

/**
 * An image from the media library, chosen in the media window of the WordPress screen around this document.
 * Files of this site come back without the domain, so a page still works after a move.
 */
export function pickImage(title: string): Promise<string | null> {
  const wp = (window.parent as unknown as { wp?: { media?: (options: object) => WpMediaFrame } }).wp;
  if (!wp?.media) return Promise.resolve(null);
  const frame = wp.media({ title, multiple: false, library: { type: 'image' } });
  return new Promise((resolve) => {
    frame.on('select', () => {
      const url = frame.state().get('selection').toJSON()[0]?.url;
      const origin = new URL(host.home).origin;
      resolve(url ? (url.startsWith(`${origin}/`) ? url.slice(origin.length) : url) : null);
    });
    // `close` comes before `select`.
    frame.on('close', () => window.setTimeout(() => resolve(null), 0));
    frame.open();
    frame.content.mode('browse');
  });
}
