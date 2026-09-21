/**
 * Per-locale labels on a navigation item.
 *
 * A website serves every language from one menu: the item's own `label` is the
 * default language, and each further language is stored beside it as
 * `metadata.i18n.<locale>.label`. The renderer falls back to `label` whenever a
 * locale has none, so an untranslated item still appears — in the default
 * language — rather than vanishing from the menu.
 *
 * Saving an item replaces its `metadata` wholesale, which is why writing goes
 * through {@link writeMenuItemTranslations} instead of rebuilding the map from
 * the form: keys the editor never showed (and locales it did not offer) have to
 * survive the round trip untouched.
 */

/** The metadata key the renderer reads translations from. */
export const I18N_KEY = 'i18n';

function localeEntries(metadata: Record<string, unknown>): Record<string, unknown> {
  const i18n = metadata[I18N_KEY];
  return typeof i18n === 'object' && i18n !== null && !Array.isArray(i18n)
    ? (i18n as Record<string, unknown>)
    : {};
}

/**
 * The translated labels an item carries, keyed by locale.
 *
 * Authored data is read defensively: a locale whose entry is missing, is not an
 * object, or holds a non-string label is simply reported as untranslated.
 */
export function readMenuItemTranslations(
  metadata: Record<string, unknown> | null | undefined,
): Record<string, string> {
  const out: Record<string, string> = {};
  if (!metadata) return out;

  for (const [locale, values] of Object.entries(localeEntries(metadata))) {
    if (typeof values !== 'object' || values === null || Array.isArray(values)) continue;
    const label = (values as Record<string, unknown>)[ 'label' ];
    if (typeof label === 'string') out[locale] = label;
  }
  return out;
}

/**
 * Fold edited labels back into an item's metadata.
 *
 * Only `locales` are touched, so a language the editor did not offer keeps
 * whatever it had. A blank label clears that locale's label rather than storing
 * an empty string — an empty label would render as an empty menu entry, while
 * an absent one falls back to the item's default-language label. Sibling keys
 * next to a label (a per-locale `url`, say) are preserved, and a locale left
 * with nothing at all is dropped rather than kept as an empty object.
 */
export function writeMenuItemTranslations(
  metadata: Record<string, unknown> | null | undefined,
  locales: readonly string[],
  edited: Record<string, string>,
): Record<string, unknown> {
  const base = metadata ?? {};
  const i18n: Record<string, unknown> = { ...localeEntries(base) };

  for (const locale of locales) {
    const label = (edited[locale] ?? '').trim();
    const existing = i18n[locale];
    const rest =
      typeof existing === 'object' && existing !== null && !Array.isArray(existing)
        ? { ...(existing as Record<string, unknown>) }
        : {};
    delete rest['label'];

    if (label === '') {
      if (Object.keys(rest).length > 0) i18n[locale] = rest;
      else delete i18n[locale];
      continue;
    }
    i18n[locale] = { ...rest, label };
  }

  const next = { ...base };
  if (Object.keys(i18n).length > 0) next[I18N_KEY] = i18n;
  else delete next[I18N_KEY];
  return next;
}
