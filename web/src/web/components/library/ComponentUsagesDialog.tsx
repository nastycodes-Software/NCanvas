import { useEffect, useMemo, useState } from 'react';
import { Link } from 'react-router-dom';
import { Blocks, ChevronRight, FileText, Globe, LayoutTemplate, type LucideIcon } from 'lucide-react';

import { Dialog, DialogBody, DialogContent, DialogDescription, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Skeleton } from '@/components/ui/skeleton';
import { StatusBadge } from '@/components/StatusBadge';
import { FilterTabs, ResourceError, SearchField } from '@/components/layout/ResourceLayout';
import { useTranslation } from '@/i18n/I18nProvider';
import { errorMessage } from '@/i18n/errors';

import { webApi, type ComponentUsage, type TemplateUsage, type WebComponent, type WebTemplate } from '../../lib/webApi';

// ── The shared dialog ───────────────────────────────────────

/** One place an artifact is used, in the shape the dialog lists. */
export interface UsageItem {
  key: string;
  kind: string;
  name: string;
  icon: LucideIcon;
  /** The editor this usage opens; null when it has none. */
  url: string | null;
  /** Pages carry their website, so they group under it. */
  websiteId?: string | null;
  websiteName?: string | null;
  slug?: string | null;
  status?: string | null;
  /** One short remark under the name. */
  notes?: string[];
  /** How often the usage places the artifact; omitted where that is not a thing. */
  instances?: number;
}

export interface UsageKind {
  value: string;
  /** The tab label. */
  label: string;
  /** Group pages under their website instead of one group for the kind. */
  byWebsite?: boolean;
  /** The heading of the kind's one group. */
  groupTitle?: string;
  groupIcon?: LucideIcon;
}

/**
 * Where a library artifact is used, and how.
 *
 * The library's usage count answers "how far does it reach"; this dialog
 * answers "where exactly". Pages are grouped by their website, everything
 * else by its kind; every row opens the artifact's editor.
 */
export function UsagesDialog({ open, title, summary, emptyText, load, kinds, onClose }: {
  open: boolean;
  title: string;
  /** The line under the title once the usages are known. */
  summary: (items: UsageItem[]) => string;
  emptyText: string;
  /** Called each time the dialog opens; its result fills the list. */
  load: () => Promise<UsageItem[]>;
  kinds: UsageKind[];
  onClose: () => void;
}) {
  const { t } = useTranslation();
  const [items, setItems] = useState<UsageItem[] | null>(null);
  const [error, setError] = useState<string | null>(null);
  const [attempt, setAttempt] = useState(0);
  const [query, setQuery] = useState('');
  const [kind, setKind] = useState('all');

  useEffect(() => {
    if (!open) return;
    let active = true;
    setItems(null);
    setError(null);
    load()
      .then((result) => { if (active) setItems(result); })
      .catch((reason) => { if (active) setError(errorMessage(reason, t, { fallback: 'web.components.usages_dialog.not_loaded' })); });
    return () => { active = false; };
    // `load` is a fresh closure per render; the dialog reloads on open and retry.
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [open, attempt]);

  useEffect(() => { if (open) { setQuery(''); setKind('all'); } }, [open]);

  const counts = useMemo(() => {
    const result = new Map<string, number>();
    for (const item of items ?? []) result.set(item.kind, (result.get(item.kind) ?? 0) + 1);
    return result;
  }, [items]);

  const groups = useMemo(() => {
    const needle = query.trim().toLowerCase();
    const visible = (items ?? []).filter((item) => (kind === 'all' || item.kind === kind)
      && (!needle || `${item.name} ${item.slug ?? ''} ${item.websiteName ?? ''}`.toLowerCase().includes(needle)));
    const byName = (left: UsageItem, right: UsageItem) => left.name.localeCompare(right.name);

    const result: Array<{ key: string; title: string; icon: LucideIcon; to?: string; items: UsageItem[] }> = [];
    const websites = new Map<string, UsageItem[]>();
    for (const usageKind of kinds) {
      const inKind = visible.filter((item) => item.kind === usageKind.value);
      if (inKind.length === 0) continue;
      if (usageKind.byWebsite) {
        for (const item of inKind) websites.set(item.websiteId ?? '', [...(websites.get(item.websiteId ?? '') ?? []), item]);
      } else {
        result.push({ key: usageKind.value, title: usageKind.groupTitle ?? usageKind.label, icon: usageKind.groupIcon ?? Blocks, items: inKind.sort(byName) });
      }
    }
    const websiteGroups = [...websites.entries()]
      .map(([websiteId, list]) => ({
        key: `website:${websiteId}`,
        title: list[0]?.websiteName ?? t('web.components.usages_dialog.website_unknown'),
        icon: Globe,
        to: websiteId ? `/web/${websiteId}/pages` : undefined,
        items: list.sort((left, right) => (left.slug ?? '').localeCompare(right.slug ?? '') || byName(left, right)),
      }))
      .sort((left, right) => left.title.localeCompare(right.title));
    return [...websiteGroups, ...result];
  }, [items, kind, kinds, query, t]);

  const kindOptions = [
    { value: 'all', label: t('web.components.usages_dialog.kind.all'), count: items?.length ?? 0 },
    ...kinds.filter((usageKind) => (counts.get(usageKind.value) ?? 0) > 0)
      .map((usageKind) => ({ value: usageKind.value, label: usageKind.label, count: counts.get(usageKind.value) ?? 0 })),
  ];
  const showInstances = (items ?? []).some((item) => item.instances !== undefined);

  return (
    <Dialog open={open} onOpenChange={(next) => { if (!next) onClose(); }}>
      <DialogContent size="lg" className="h-[min(44rem,calc(100dvh-2rem))]">
        <DialogHeader>
          <DialogTitle>{title}</DialogTitle>
          <DialogDescription>
            {items ? (items.length === 0 ? emptyText : summary(items)) : t('web.components.usages_dialog.loading')}
          </DialogDescription>
        </DialogHeader>

        {items && items.length > 0 && (
          <div className="flex shrink-0 flex-wrap items-center gap-2 border-b border-[var(--color-border-subtle)] px-5 py-3">
            <SearchField value={query} onChange={setQuery} placeholder={t('web.components.usages_dialog.search')} className="sm:max-w-none" />
            {kindOptions.length > 2 && (
              <FilterTabs value={kind} onChange={setKind} options={kindOptions} label={t('web.components.usages_dialog.kind_label')} />
            )}
          </div>
        )}

        <DialogBody className="space-y-5">
          {error ? (
            <ResourceError icon={Blocks} title={t('web.components.usages_dialog.not_loaded')} message={error} onRetry={() => setAttempt((value) => value + 1)} />
          ) : !items ? (
            <div className="space-y-2" aria-busy="true">
              {Array.from({ length: 5 }, (_, index) => <Skeleton key={index} className="h-12 w-full" />)}
            </div>
          ) : items.length === 0 ? (
            <p className="text-sm text-[var(--color-fg-muted)]">{emptyText}</p>
          ) : groups.length === 0 ? (
            <p className="text-sm text-[var(--color-fg-muted)]">{t('web.components.usages_dialog.no_match')}</p>
          ) : groups.map((group) => (
            <section key={group.key} className="space-y-1.5">
              <h3 className="flex items-center gap-2 text-xs font-medium text-[var(--color-fg)]">
                <group.icon className="h-3.5 w-3.5 shrink-0 text-[var(--color-fg-muted)]" />
                {group.to
                  ? <Link to={group.to} onClick={onClose} className="truncate hover:text-[var(--color-accent-text)]">{group.title}</Link>
                  : <span className="truncate">{group.title}</span>}
                <span className="font-mono text-2xs tabular-nums text-[var(--color-fg-subtle)]">{group.items.length}</span>
              </h3>
              <ul className="divide-y divide-[var(--color-border-subtle)] overflow-hidden rounded-md border border-[var(--color-border)]">
                {group.items.map((item) => (
                  <li key={item.key}>
                    <UsageRow item={item} showInstances={showInstances} onNavigate={onClose} />
                  </li>
                ))}
              </ul>
            </section>
          ))}
        </DialogBody>
      </DialogContent>
    </Dialog>
  );
}

function UsageRow({ item, showInstances, onNavigate }: { item: UsageItem; showInstances: boolean; onNavigate: () => void }) {
  const { t } = useTranslation();
  const Icon = item.icon;
  const body = (
    <>
      <Icon className="h-4 w-4 shrink-0 text-[var(--color-fg-muted)]" />
      <span className="min-w-0 flex-1">
        <span className="block truncate text-sm font-medium text-[var(--color-fg)]">{item.name}</span>
        {(item.slug || (item.notes?.length ?? 0) > 0) && (
          <span className="flex min-w-0 flex-wrap items-center gap-x-2 gap-y-0.5 text-xs text-[var(--color-fg-muted)]">
            {item.slug && <span className="truncate font-mono">/{item.slug.replace(/^\/+/, '')}</span>}
            {item.notes?.map((note) => <span key={note} className="truncate">{note}</span>)}
          </span>
        )}
      </span>
      {item.status && (
        <StatusBadge status={item.status} label={item.status === 'published' ? t('common.published') : t('common.draft')} />
      )}
      {showInstances && (
        <span
          className="w-10 shrink-0 text-right font-mono text-xs tabular-nums text-[var(--color-fg-muted)]"
          title={item.instances !== undefined ? t('web.components.usages_dialog.instances', { count: item.instances }) : undefined}
        >
          {item.instances !== undefined ? `${item.instances}×` : ''}
        </span>
      )}
      {item.url && <ChevronRight className="h-4 w-4 shrink-0 text-[var(--color-fg-subtle)] transition-colors group-hover:text-[var(--color-fg)]" />}
    </>
  );

  const rowClass = 'group flex items-center gap-3 px-3 py-2';
  return item.url ? (
    <Link to={item.url} onClick={onNavigate} className={`${rowClass} transition-colors hover:bg-[var(--color-bg-muted)] focus-visible:bg-[var(--color-bg-muted)] focus-visible:outline-none`}>
      {body}
    </Link>
  ) : (
    <div className={rowClass}>{body}</div>
  );
}

// ── Components ──────────────────────────────────────────────

/**
 * Where a Component is used: pages by website, then the Page Templates and the
 * Components that nest it — with how often and in which variants. A page that
 * only still carries it in its published version says so; the next publish
 * removes it there.
 */
export function ComponentUsagesDialog({ component, onClose }: { component: WebComponent | null; onClose: () => void }) {
  const { t } = useTranslation();
  const variantNames = new Map((component?.variants ?? []).map((variant) => [variant.id, variant.name]));

  const toItem = (usage: ComponentUsage): UsageItem => {
    const isPage = usage.type === 'page' || usage.type === 'published_page';
    const variants = (usage.variant_ids ?? [])
      .filter((id) => id !== 'default' || (usage.variant_ids?.length ?? 0) > 1)
      .map((id) => (id === 'default' ? t('web.components.usages_dialog.default_variant') : variantNames.get(id) ?? id));
    return {
      key: `${usage.type}:${usage.id}`,
      kind: isPage ? 'pages' : usage.type === 'template' ? 'templates' : 'components',
      name: usage.name,
      icon: usage.type === 'template' ? LayoutTemplate : usage.type === 'component' ? Blocks : FileText,
      url: usage.type === 'component' ? `/web/components/${usage.id}/builder`
        : usage.type === 'template' ? `/web/templates/${usage.id}/builder`
        : usage.website_id ? `/web/${usage.website_id}/builder/${usage.id}` : null,
      websiteId: usage.website_id,
      websiteName: usage.website_name,
      slug: isPage ? usage.slug : null,
      status: isPage ? usage.status : null,
      notes: [
        ...(usage.type === 'published_page' ? [t('web.components.usages_dialog.only_published')] : []),
        ...(variants.length > 0 ? [t('web.components.usages_dialog.variants', { names: variants.join(', ') })] : []),
      ],
      instances: usage.instances ?? 1,
    };
  };

  return (
    <UsagesDialog
      open={!!component}
      title={t('web.components.usages_dialog.title', { name: component?.name ?? '' })}
      summary={(items) => t('web.components.usages_dialog.summary', {
        places: t('web.components.used_places', { count: items.length }),
        instances: t('web.components.usages_dialog.instances', { count: items.reduce((sum, item) => sum + (item.instances ?? 1), 0) }),
      })}
      emptyText={t('web.components.usages_dialog.unused')}
      load={async () => (component ? (await webApi.getComponentUsages(component.id)).usages ?? [] : []).map(toItem)}
      kinds={[
        { value: 'pages', label: t('web.components.usages_dialog.kind.pages'), byWebsite: true },
        { value: 'templates', label: t('web.components.usages_dialog.kind.templates'), groupTitle: t('web.components.usages_dialog.templates'), groupIcon: LayoutTemplate },
        { value: 'components', label: t('web.components.usages_dialog.kind.components'), groupTitle: t('web.components.usages_dialog.components'), groupIcon: Blocks },
      ]}
      onClose={onClose}
    />
  );
}

// ── Page Templates ──────────────────────────────────────────

/**
 * What was started from a Page Template. A template is copied, not linked, so
 * these pages own their content: the list says where the template was used as
 * a starting point, and deleting it changes none of them.
 */
export function TemplateUsagesDialog({ template, onClose }: { template: WebTemplate | null; onClose: () => void }) {
  const { t } = useTranslation();

  const toItem = (usage: TemplateUsage): UsageItem => ({
    key: `${usage.type}:${usage.id}`,
    kind: usage.type === 'website' ? 'websites' : 'pages',
    name: usage.name,
    icon: usage.type === 'website' ? Globe : FileText,
    url: usage.type === 'website' ? `/web/${usage.id}` : usage.website_id ? `/web/${usage.website_id}/builder/${usage.id}` : null,
    websiteId: usage.website_id,
    websiteName: usage.website_name,
    slug: usage.type === 'page' ? usage.slug : null,
    status: usage.type === 'page' ? usage.status : null,
  });

  return (
    <UsagesDialog
      open={!!template}
      title={t('web.templates.usages_dialog.title', { name: template?.name ?? '' })}
      summary={(items) => t('web.templates.usages_dialog.summary', { count: items.length })}
      emptyText={t('web.templates.usages_dialog.unused')}
      load={async () => (template ? (await webApi.getTemplateUsages(template.id)).usages ?? [] : []).map(toItem)}
      kinds={[
        { value: 'pages', label: t('web.components.usages_dialog.kind.pages'), byWebsite: true },
        { value: 'websites', label: t('web.templates.usages_dialog.websites'), groupTitle: t('web.templates.usages_dialog.websites'), groupIcon: Globe },
      ]}
      onClose={onClose}
    />
  );
}
