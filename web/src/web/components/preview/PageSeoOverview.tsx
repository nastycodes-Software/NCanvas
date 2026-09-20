/**
 * What a search engine is handed for the page being previewed.
 *
 * Two readings of the same resolved data, in the order a person asks for them:
 * first "what would this look like in results", then "and which values is that
 * made of". Everything shown is the value the renderer actually put in the
 * document's head — resolved on the server, never re-derived here — so the
 * panel cannot drift from what is published.
 *
 * It is read-only on purpose. Editing SEO belongs to the page's settings; a
 * preview is where you find out whether it came out right.
 */
import type { ReactNode } from 'react';
import { AlertTriangle, Globe, ImageOff } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { StatusBadge } from '@/components/StatusBadge';
import { resolveAssetUrl, useAssetBase } from '../../lib/assets';
import type { ResolvedPageSeo } from '../../lib/webApi';
import { useTranslation } from '@/i18n/I18nProvider';

/**
 * Where the lengths stop being safe. Search engines lay out results in pixels,
 * not characters, so no count is exact — these are the widely used thresholds,
 * and they are shown as a hint rather than as a rule.
 */
const TITLE_LIMIT = 60;
const DESCRIPTION_LIMIT = 155;

export function PageSeoOverview({ seo }: { seo: ResolvedPageSeo }) {
  const { t } = useTranslation();
  const base = useAssetBase();
  const title = (seo.title ?? '').trim();
  const description = (seo.description ?? '').trim();

  return (
    <div className="flex flex-col gap-4">
      <SearchResultPreview seo={seo} />

      <section className="rounded-lg border border-[var(--color-border)] bg-[var(--color-bg)] shadow-xs">
        <header className="flex items-center justify-between gap-2 border-b border-[var(--color-border-subtle)] px-4 py-2.5">
          <h2 className="mono-label text-[var(--color-fg-subtle)]">
            SEO
          </h2>
          <IndexingBadge seo={seo} />
        </header>

        <dl className="divide-y divide-[var(--color-border-subtle)]">
          <DetailField
            label={t('common.title')}
            hint={seo.title_source === 'page_title' ? t('web.preview.page_title') : undefined}
            length={{ value: title.length, limit: TITLE_LIMIT }}
          >
            {title || <Missing>{t('web.preview.no_title')}</Missing>}
          </DetailField>

          <DetailField
            label={t('web.preview.meta_description')}
            hint={seo.description_source === 'page_description' ? t('web.preview.page_description') : undefined}
            length={description ? { value: description.length, limit: DESCRIPTION_LIMIT } : undefined}
          >
            {description || <Missing>{t('web.preview.no_meta_description_search')}</Missing>}
          </DetailField>

          <DetailField label={t('web.preview.address')}>
            <span className="break-all font-mono text-xs">{seo.url}</span>
          </DetailField>

          <DetailField
            label={t('web.preview.canonical')}
            hint={seo.canonical_url === seo.path ? t('web.preview.page_own_canonical') : undefined}
          >
            <span className="break-all font-mono text-xs">{seo.canonical_url || seo.path}</span>
          </DetailField>

          <DetailField label={t('web.preview.robots')}>
            <span className="font-mono text-xs">{seo.robots || 'index, follow' /* i18n-ignore */}</span>
          </DetailField>

          {seo.alternates.length > 1 && (
            <DetailField label={t('web.preview.languages')}>
              <span className="flex flex-wrap gap-1">
                {seo.alternates.map((alternate) => (
                  <Badge
                    key={alternate.locale}
                    variant={alternate.locale === seo.locale ? 'accent' : 'neutral'}
                    className="text-2xs uppercase"
                  >
                    {alternate.locale}
                  </Badge>
                ))}
              </span>
            </DetailField>
          )}

          <DetailField
            label={t('web.preview.share_image')}
            hint={seo.og_image_source === 'website' ? t('web.preview.website') : undefined}
          >
            {seo.og_image ? (
              <img
                src={resolveAssetUrl(seo.og_image, base)}
                alt=""
                className="aspect-[1.91/1] w-full rounded-md border border-[var(--color-border-subtle)] object-cover"
              />
            ) : (
              <Missing>
                <ImageOff className="mr-1 inline h-3.5 w-3.5 align-[-2px]" />
                {t('web.preview.no_opengraph_image_links')}
              </Missing>
            )}
          </DetailField>
        </dl>
      </section>
    </div>
  );
}

/* ── Search result ──────────────────────────────────────────── */

/**
 * The page as an organic search result.
 *
 * Deliberately a likeness rather than a copy: the shape a reader recognises —
 * site line, breadcrumb, blue heading, two lines of description — in this
 * application's own type and colours, so it reads as part of NCanvas and not
 * as a screenshot of somebody else's product. Overlong values are cut with an
 * ellipsis exactly where a result would cut them, which is the point of showing
 * it at all.
 */
export function SearchResultPreview({ seo }: { seo: ResolvedPageSeo }) {
  const { t } = useTranslation();
  const base = useAssetBase();
  const host = seo.site_host ?? 'example.com';
  const crumbs = seo.path.split('/').filter((segment) => segment !== '');
  const title = truncate((seo.title ?? '').trim() || 'Untitled page', TITLE_LIMIT);
  const description = truncate((seo.description ?? '').trim(), DESCRIPTION_LIMIT);

  return (
    <section className="rounded-lg border border-[var(--color-border)] bg-[var(--color-bg)] shadow-xs">
      <header className="flex items-center justify-between gap-2 border-b border-[var(--color-border-subtle)] px-4 py-2.5">
        <h2 className="mono-label text-[var(--color-fg-subtle)]">
          {t('web.preview.search_result')}
        </h2>
        {!seo.site_host && (
          <span className="text-2xs text-[var(--color-fg-subtle)]">{t('web.preview.example_domain')}</span>
        )}
      </header>

      <div className="px-4 py-3.5">
        <div className="flex items-center gap-2">
          <span className="flex h-6 w-6 shrink-0 items-center justify-center overflow-hidden rounded-md border border-[var(--color-border-subtle)] bg-[var(--color-bg-subtle)]">
            {seo.favicon_url ? (
              <img src={resolveAssetUrl(seo.favicon_url, base)} alt="" className="h-4 w-4 object-contain" />
            ) : (
              <Globe className="h-3 w-3 text-[var(--color-fg-subtle)]" />
            )}
          </span>
          <span className="min-w-0">
            <span className="block truncate text-xs leading-4 text-[var(--color-fg)]">
              {seo.site_name ?? host}
            </span>
            <span className="block truncate text-2xs leading-4 text-[var(--color-fg-muted)]">
              {[host, ...crumbs].join(' › ')}
            </span>
          </span>
        </div>

        <p className="mt-2 text-base leading-6 text-[var(--color-accent-text)]">
          <span className="underline-offset-2 hover:underline">{title.text}</span>
        </p>

        {description.text ? (
          <p className="mt-1 text-sm leading-5 text-[var(--color-fg-muted)]">{description.text}</p>
        ) : (
          <p className="mt-1 text-sm leading-5 italic text-[var(--color-fg-subtle)]">
            {t('web.preview.without_meta_description_engine')}
          </p>
        )}

        {(title.cut || description.cut) && (
          <p className="mt-2 flex items-start gap-1.5 text-2xs leading-4 text-[var(--color-warning)]">
            <AlertTriangle className="mt-px h-3 w-3 shrink-0" />
            <span>
              {title.cut && description.cut
                ? t('web.preview.title_description_longer_result')
                : title.cut
                  ? t('web.preview.title_longer_result_shows')
                  : t('web.preview.description_longer_result_shows')}
            </span>
          </p>
        )}
      </div>
    </section>
  );
}

/* ── Parts ──────────────────────────────────────────────────── */

function IndexingBadge({ seo }: { seo: ResolvedPageSeo }) {
  const { t } = useTranslation();
  if (seo.indexable) return <StatusBadge tone="success" label={t('web.preview.indexable')} />;
  const reason = !seo.is_published
    ? t('web.preview.not_published')
    : t('web.preview.indexing_off_website');
  return <StatusBadge tone="warning" label={reason} />;
}

function DetailField({
  label,
  hint,
  length,
  children,
}: {
  label: string;
  hint?: string;
  length?: { value: number; limit: number };
  children: ReactNode;
}) {
  return (
    <div className="px-4 py-3">
      <dt className="flex items-baseline justify-between gap-2">
        <span className="mono-label text-[var(--color-fg-subtle)]">{label}</span>
        {length && (
          <span
            className={
              length.value > length.limit
                ? 'text-2xs tabular-nums text-[var(--color-warning)]'
                : 'text-2xs tabular-nums text-[var(--color-fg-subtle)]'
            }
          >
            {length.value}/{length.limit}
          </span>
        )}
      </dt>
      <dd className="mt-1 text-sm leading-5 text-[var(--color-fg)]">{children}</dd>
      {hint && <p className="mt-1 text-2xs text-[var(--color-fg-subtle)]">{hint}</p>}
    </div>
  );
}

function Missing({ children }: { children: ReactNode }) {
  return <span className="text-sm text-[var(--color-fg-subtle)]">{children}</span>;
}

/** A value cut where a result would cut it, and whether it was. */
function truncate(value: string, limit: number): { text: string; cut: boolean } {
  if (value.length <= limit) return { text: value, cut: false };
  const cut = value.slice(0, limit);
  const lastSpace = cut.lastIndexOf(' ');
  return { text: `${(lastSpace > limit * 0.6 ? cut.slice(0, lastSpace) : cut).trimEnd()}…`, cut: true };
}
