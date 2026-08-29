import type { TranslateFn } from '@/i18n/I18nProvider';
import { translateIfKey } from '@/i18n/registry';
import type { UnresolvedWording } from './document/componentResolver';

/**
 * The module's registries — inspector fields, website tabs, option lists,
 * spam-protection layers — are plain constants, so they carry translation
 * keys (`web.style.padding`) where they used to carry English, and the
 * screen translates at render time. Option lists mix such keys with values
 * that stay as they are (`flex-start`, a font stack); a value is a key only
 * when the dictionaries know it.
 */
export function registryLabel(t: TranslateFn, text: string | null | undefined): string {
  return translateIfKey(t, text);
}

/** What the canvas shows inside a Component instance that cannot be rendered. */
export function unresolvedComponentWording(t: TranslateFn): UnresolvedWording {
  return {
    missing: t('web.builder.unresolved.missing'),
    cycle: t('web.builder.unresolved.cycle'),
    noRoot: t('web.builder.unresolved.no_root'),
    name: t('web.builder.unresolved.name'),
  };
}
