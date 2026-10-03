import { useEffect, useMemo, useState } from 'react';
import { ExternalLink, ListChecks, Loader2 } from 'lucide-react';
import { Link } from 'react-router-dom';

import {
  Select, SelectContent, SelectGroup, SelectItem, SelectLabel, SelectTrigger, SelectValue,
} from '@/components/ui/select';
import { toast } from '@/components/ui/sonner';

import { InspectorField, InspectorSection } from '../builder/InspectorSection';
import { webApi } from '../../lib/webApi';
import type { WebFormSummary } from '../../lib/forms/types';
import { formsOfWebsite, libraryForms } from '../../lib/forms/library';
import { errorMessage } from '@/i18n/errors';
import { useTranslation } from '@/i18n/I18nProvider';

/** The prop a `form` element uses to reference a managed form. */
export const MANAGED_FORM_PROP = 'form_id';

/**
 * The native behavioural capability of a `form` element.
 *
 * A Component renders a managed NCanvas Form by pointing its form element at
 * one. The element stays an ordinary authored element — the Form keeps owning
 * its fields, steps, validation, logic and submissions — so nothing is copied
 * into the document and schema changes reach every usage automatically.
 *
 * On a website's page the choice is that website's forms; choosing one of the
 * library takes a copy for the website and binds the copy. A template or
 * component of the workspace belongs to no website, so there every form is
 * offered, by whose it is.
 */
export function ManagedFormBinding({
  value,
  websiteId = null,
  onChange,
}: {
  value: string;
  /** The website whose page is edited; null in the template and component builders. */
  websiteId?: string | null;
  onChange: (formId: string) => void;
}) {
  const { t } = useTranslation();
  const [forms, setForms] = useState<WebFormSummary[] | null>(null);
  const [websiteNames, setWebsiteNames] = useState<Map<string, string>>(new Map());
  const [adopting, setAdopting] = useState(false);

  useEffect(() => {
    let cancelled = false;
    webApi
      .listForms()
      .then((result) => { if (!cancelled) setForms(result.forms ?? []); })
      .catch(() => { if (!cancelled) setForms([]); });
    return () => { cancelled = true; };
  }, []);

  // Only the builders without a website name the websites the forms belong to.
  useEffect(() => {
    if (websiteId) return;
    let cancelled = false;
    webApi
      .listWebsites()
      .then((result) => { if (!cancelled) setWebsiteNames(new Map((result.websites ?? []).map((website) => [website.id, website.name]))); })
      .catch(() => undefined);
    return () => { cancelled = true; };
  }, [websiteId]);

  const groups = useMemo(() => {
    const all = forms ?? [];
    if (websiteId) {
      const own = formsOfWebsite(all, websiteId, value ? [value] : []);
      return [
        { key: 'website', label: t('web.library.scope.website'), forms: own },
        { key: 'library', label: t('web.forms.library.adopt'), forms: libraryForms(all).filter((form) => form.id !== value) },
      ];
    }
    const byWebsite = new Map<string, WebFormSummary[]>();
    for (const form of all) {
      if (form.website_id) byWebsite.set(form.website_id, [...(byWebsite.get(form.website_id) ?? []), form]);
    }
    return [
      { key: 'library', label: t('web.forms.library.title'), forms: libraryForms(all) },
      ...[...byWebsite.entries()].map(([id, list]) => ({ key: id, label: websiteNames.get(id) ?? t('common.website'), forms: list })),
    ];
  }, [forms, t, value, websiteId, websiteNames]);

  const choose = async (formId: string) => {
    const form = forms?.find((candidate) => candidate.id === formId);
    if (!websiteId || !form || form.website_id || form.id === value) {
      onChange(formId);
      return;
    }
    setAdopting(true);
    try {
      const { form: copy } = await webApi.copyForm(form.id, websiteId);
      setForms((current) => [...(current ?? []), { ...copy, unread_count: 0, usage_count: 0 }]);
      onChange(copy.id);
      toast.success(t('web.forms.library.adopted', { name: copy.name }));
    } catch (error) {
      toast.error(errorMessage(error, t, { fallback: 'web.forms.library.not_adopted' }));
    } finally {
      setAdopting(false);
    }
  };

  const selected = forms?.find((form) => form.id === value) ?? null;

  return (
    <InspectorSection title={t('web.forms.studio.managed_form')} defaultOpen>
      <InspectorField label={t('common.form')}>
        {forms === null ? (
          <span className="flex h-7 items-center text-2xs text-[var(--color-fg-muted)]">
            <Loader2 className="mr-1.5 h-3 w-3 animate-spin" />
            {t('web.forms.studio.loading')}
          </span>
        ) : (
          <Select value={value || '__none__'} disabled={adopting} onValueChange={(next) => void choose(next === '__none__' ? '' : next)}>
            <SelectTrigger className="h-7 text-xs"><SelectValue /></SelectTrigger>
            <SelectContent>
              <SelectItem value="__none__">{t('web.forms.studio.plain_form_element')}</SelectItem>
              {groups.filter((group) => group.forms.length > 0).map((group) => (
                <SelectGroup key={group.key}>
                  <SelectLabel>{group.label}</SelectLabel>
                  {group.forms.map((form) => (
                    <SelectItem key={form.id} value={form.id}>
                      {form.name}{form.status === 'draft' ? t('web.forms.studio.draft') : ''}
                    </SelectItem>
                  ))}
                </SelectGroup>
              ))}
            </SelectContent>
          </Select>
        )}
      </InspectorField>

      {selected ? (
        <div className="space-y-1.5">
          <p className="text-2xs leading-relaxed text-[var(--color-fg-muted)]">
            {selected.field_count} field{selected.field_count === 1 ? '' : 's'}
            {selected.step_count > 1 && ` across ${selected.step_count} steps`}. The form owns its fields, rules and
            validation; this component and its theme decide how it looks.
          </p>
          {selected.status !== 'published' && (
            <p className="rounded-[var(--radius-sm)] bg-[var(--color-warning)]/10 px-2 py-1 text-2xs leading-relaxed text-[var(--color-warning)]">
              {t('web.forms.studio.form_draft_published_page')}
            </p>
          )}
          <Link
            to={`/web/forms/${selected.id}/studio`}
            className="inline-flex items-center gap-1 text-2xs text-[var(--color-accent-text)] hover:underline"
          >
            {t('web.forms.studio.edit_form_studio')}
            <ExternalLink className="h-2.5 w-2.5" />
          </Link>
        </div>
      ) : forms !== null && forms.length === 0 ? (
        <p className="flex items-start gap-1.5 text-2xs leading-relaxed text-[var(--color-fg-muted)]">
          <ListChecks className="mt-px h-3 w-3 shrink-0" />
          {t('web.forms.studio.no_forms_workspace_create')}
        </p>
      ) : (
        <p className="text-2xs leading-relaxed text-[var(--color-fg-muted)]">
          {t('web.forms.studio.unbound_renders_empty_form')}
        </p>
      )}
    </InspectorSection>
  );
}
