import { host } from '@/lib/host';
/**
 * Whose a form is: a website's own, or — without a website — one of the form
 * library. A website takes a library form as a copy of its own, which
 * remembers the key of the form it came from (`library_form`).
 */
import type { WebFormSummary } from './types';

type Owned = Pick<WebFormSummary, 'id' | 'website_id'>;

/** The form library: what belongs to no website. */
export function libraryForms<T extends Owned>(forms: T[]): T[] {
  return forms.filter((form) => !form.website_id);
}

/** The website's own forms, and any other it still places (`usedIds`). */
export function formsOfWebsite<T extends Owned>(forms: T[], websiteId: string, usedIds: Iterable<string> = []): T[] {
  const used = new Set(usedIds);
  return forms.filter((form) => form.website_id === websiteId || used.has(form.id));
}

/** The copies websites have taken of a library form. */
export function copiesOf<T extends Pick<WebFormSummary, 'website_id' | 'library_form'>>(forms: T[], form: Pick<WebFormSummary, 'identifier'>): T[] {
  return forms.filter((candidate) => !!candidate.website_id && candidate.library_form === form.identifier);
}

/** The list a form's Studio and submissions return to. */
export function formListUrl(): string {
  return `/web/${host.website}/forms`;
}
