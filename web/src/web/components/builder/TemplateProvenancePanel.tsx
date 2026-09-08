import { FileText, Globe } from 'lucide-react';

import type { TemplateUsage } from '../../lib/webApi';
import { InspectorSection } from './InspectorSection';
import { useTranslation } from '@/i18n/I18nProvider';
import { useRichTranslation } from '@/i18n/rich';

/**
 * What this Page Template started — and therefore what editing it reaches.
 *
 * Like the Component Studio's "Used by" list, this answers a live question:
 * every Page named here still inherits the template's nodes, so a change on
 * this canvas lands on each of them the next time it is opened, previewed or
 * published. Only what a Page changed itself, or detached, stays the Page's.
 * Naming the pages is what makes the reach of an edit concrete.
 */
export function TemplateProvenancePanel({ usages, error, dataWebsite = null }: { usages: TemplateUsage[]; error: string | null; dataWebsite?: { id: string; name: string } | null }) {
  const { t } = useTranslation();
  const rt = useRichTranslation();
  return (
    <InspectorSection title={t('web.templates.builder.inherited_count', { count: usages.length })} persistKey="template-provenance">
      <p className="text-2xs leading-relaxed text-[var(--color-fg-muted)]">
        {t('web.templates.builder.pages_created_template_keep')}
      </p>
      {dataWebsite && (
        <p className="text-2xs leading-relaxed text-[var(--color-fg-muted)]">
          {rt('web.templates.builder.canvas_previews_as', { website: dataWebsite.name }, { strong: 'text-[var(--color-fg)]', code: 'text-2xs' })}
        </p>
      )}
      {error ? (
        <p className="text-2xs text-[var(--color-fg-muted)]">{error}</p>
      ) : usages.length === 0 ? (
        <p className="rounded-[var(--radius-md)] border border-dashed border-[var(--color-border-subtle)] px-2 py-2.5 text-2xs leading-relaxed text-[var(--color-fg-muted)]">
          {t('web.templates.builder.nothing_created_template_choose')}
        </p>
      ) : (
        <div className="space-y-1">
          {usages.map((usage) => (
            <div key={`${usage.type}:${usage.id}`} className="flex items-center gap-1.5 rounded bg-[var(--color-surface)] px-2 py-1">
              {usage.type === 'website'
                ? <Globe className="h-3 w-3 shrink-0 text-[var(--color-fg-muted)]" />
                : <FileText className="h-3 w-3 shrink-0 text-[var(--color-fg-muted)]" />}
              <span className="min-w-0 flex-1 truncate text-2xs">{usage.name}</span>
              <span className="shrink-0 text-2xs text-[var(--color-fg-muted)]">{usage.type === 'website' ? t('common.website') : t('common.page')}</span>
            </div>
          ))}
        </div>
      )}
    </InspectorSection>
  );
}
