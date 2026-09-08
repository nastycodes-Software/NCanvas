import { ExternalLink, Loader2, Navigation } from 'lucide-react';
import { Link } from 'react-router-dom';

import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';

import { ClassStringEditor } from './ClassControls';
import { InspectorField, InspectorHint, InspectorSection } from './InspectorSection';
import { ClassList } from '../../lib/tailwind/classList';
import { TailwindParser } from '../../lib/tailwind/parser';
import type { TailwindTheme } from '../../lib/tailwind/theme';
import type { RenderableMenu } from '../../lib/webApi';
import { useTranslation } from '@/i18n/I18nProvider';

/** The prop a `nav` element uses to name the website menu it renders. */
export const SITE_MENU_PROP = 'menu';
export const SITE_MENU_DEPTH_PROP = 'menu_depth';
/** How submenus open: `''` (always open, the original), `dropdown` or `inline`. */
export const SITE_MENU_SUBMENU_PROP = 'menu_submenu';
/** Classes the Component gives every top-level link of the menu it shows. */
export const SITE_MENU_LINK_CLASS_PROP = 'menu_link_class';
/** Classes for the links inside submenus; empty means the link classes apply. */
export const SITE_MENU_SUBLINK_CLASS_PROP = 'menu_sublink_class';
/** Classes that replace the default look of a submenu: the dropdown panel or the indented list. */
export const SITE_MENU_SUBMENU_CLASS_PROP = 'menu_submenu_class';

export type SiteMenuSubmenuStyle = '' | 'dropdown' | 'inline';

const NO_MENU = '__none__';
/** Radix Select cannot hold an empty value, so the original presentation has a stand-in. */
const STANDARD_SUBMENU = '__standard__';

/** The submenu presentation a nav element's props ask for; anything unknown is the original. */
export function siteMenuSubmenuStyle(props: Record<string, unknown>): SiteMenuSubmenuStyle {
  const value = typeof props[SITE_MENU_SUBMENU_PROP] === 'string' ? String(props[SITE_MENU_SUBMENU_PROP]).trim().toLowerCase() : '';
  return value === 'dropdown' || value === 'inline' ? value : '';
}

/**
 * The native behavioural capability of a `nav` element.
 *
 * Pointing a nav element at a menu is the one way a document shows website
 * navigation. Nothing about the items is copied into the document: Navigation
 * keeps owning the labels, the order and the destinations, so a renamed page
 * updates every menu that links to it and one menu edit reaches every page.
 *
 * A menu is named by its website-scoped identifier rather than by id, which is
 * what lets a single header Component be the header of several websites and
 * still show each site's own "main" menu.
 *
 * How the menu looks is the Component's, not the menu's: given the element's
 * props and a way to write them, the binding also offers the classes of the
 * links and submenus and how submenus open, so one menu can read as a header
 * bar, a mobile list and a footer column.
 */
export function SiteMenuBinding({
  value,
  depth,
  menus,
  websiteId,
  onChange,
  onDepthChange,
  props,
  onSetProp,
  theme,
}: {
  value: string;
  depth: number;
  /** Null in a Component or Template builder, where there is no one website. */
  menus: Record<string, RenderableMenu> | null;
  websiteId: string | null;
  onChange: (identifier: string) => void;
  onDepthChange: (depth: number) => void;
  /** The nav element's props, for the presentation fields. */
  props?: Record<string, unknown>;
  /** Writes one of the element's props; the presentation fields show only when it is given. */
  onSetProp?: (key: string, value: unknown) => void;
  /** The canvas theme: which classes the class fields treat as known. */
  theme?: TailwindTheme;
}) {
  const { t } = useTranslation();
  const known = menus !== null;
  const options = Object.values(menus ?? {});
  const selected = value ? (menus?.[value] ?? null) : null;

  return (
    <>
      <InspectorSection title={t('web.builder.website_menu')} defaultOpen>
        <InspectorField label={t('web.builder.menu')}>
          {known ? (
            <Select value={value || NO_MENU} onValueChange={(next) => onChange(next === NO_MENU ? '' : next)}>
              <SelectTrigger className="h-7 text-xs"><SelectValue /></SelectTrigger>
              <SelectContent>
                <SelectItem value={NO_MENU}>{t('web.builder.plain_nav_element')}</SelectItem>
                {options.map((menu) => (
                  <SelectItem key={menu.identifier} value={menu.identifier}>
                    {menu.name} · {t('web.builder.menu_items_count', { count: menu.items.length })}
                  </SelectItem>
                ))}
              </SelectContent>
            </Select>
          ) : (
            // Workspace-scoped artifact: the identifier is typed, because which
            // menu it resolves to depends on the website that ends up using it.
            <Input
              className="h-7 text-xs"
              value={value}
              placeholder="main"
              onChange={(event) => onChange(event.target.value.trim())}
            />
          )}
        </InspectorField>

        {value !== '' && (
          <InspectorField label={t('web.builder.levels_shown')}>
            <Input
              type="number"
              min={1}
              max={5}
              className="h-7 text-xs"
              value={depth}
              onChange={(event) => onDepthChange(Math.max(1, Math.min(5, Number(event.target.value) || 1)))}
            />
          </InspectorField>
        )}

        {value === '' ? (
          <p className="text-2xs leading-relaxed text-[var(--color-fg-muted)]">
            {t('web.builder.name_menu_fill_element')}
          </p>
        ) : known && selected === null ? (
          <p className="text-2xs leading-relaxed text-[var(--color-danger)]">{t('web.builder.no_menu_identifier_value', { value })}</p>
        ) : (
          <p className="text-2xs leading-relaxed text-[var(--color-fg-muted)]">
            {t('web.builder.items_labels_destinations_edited')}
          </p>
        )}

        {websiteId && (
          <Link
            to={`/web/${websiteId}/settings/navigation`}
            className="mt-1 inline-flex items-center gap-1 text-2xs text-[var(--color-accent-text)] hover:underline"
          >
            <Navigation className="h-3 w-3" />{t('web.builder.open_navigation')}<ExternalLink className="h-2.5 w-2.5" />
          </Link>
        )}
        {known && options.length === 0 && (
          <span className="mt-1 flex items-center text-2xs text-[var(--color-fg-muted)]">
            <Loader2 className="mr-1 h-2.5 w-2.5 opacity-0" />{t('web.builder.website_no_menus')}
          </span>
        )}
      </InspectorSection>

      {value !== '' && props && onSetProp && (
        <SiteMenuPresentation props={props} depth={depth} onSetProp={onSetProp} theme={theme} />
      )}
    </>
  );
}

/**
 * The Component's styling of the menu it shows: link classes (top level and
 * inside submenus), how submenus open and the classes that replace a
 * submenu's default look. The submenu fields appear only while the element
 * shows more than one level.
 */
function SiteMenuPresentation({
  props,
  depth,
  onSetProp,
  theme,
}: {
  props: Record<string, unknown>;
  depth: number;
  onSetProp: (key: string, value: unknown) => void;
  theme?: TailwindTheme;
}) {
  const { t } = useTranslation();
  const nested = depth > 1;
  const submenu = siteMenuSubmenuStyle(props);
  const read = (key: string) => (typeof props[key] === 'string' ? String(props[key]) : '');
  const hints: Record<SiteMenuSubmenuStyle, string> = {
    '': t('web.builder.menu_submenu_standard_hint'),
    dropdown: t('web.builder.menu_submenu_dropdown_hint'),
    inline: t('web.builder.menu_submenu_inline_hint'),
  };

  const classField = (key: string, label: string, hint: string) => {
    const current = read(key);
    return (
      <InspectorField label={label} stacked>
        <ClassStringEditor
          value={current}
          unknown={ClassList.parse(current, theme ? new TailwindParser(theme) : undefined).unknownClasses()}
          onChange={(next) => onSetProp(key, next.trim().replace(/\s+/g, ' '))}
        />
        <InspectorHint className="mt-1">{hint}</InspectorHint>
      </InspectorField>
    );
  };

  return (
    <InspectorSection title={t('web.builder.menu_presentation')} defaultOpen>
      {nested && (
        <>
          <InspectorField label={t('web.builder.menu_submenus')}>
            <Select
              value={submenu || STANDARD_SUBMENU}
              onValueChange={(next) => onSetProp(SITE_MENU_SUBMENU_PROP, next === STANDARD_SUBMENU ? '' : next)}
            >
              <SelectTrigger className="h-7 text-xs"><SelectValue /></SelectTrigger>
              <SelectContent>
                <SelectItem value={STANDARD_SUBMENU}>{t('web.builder.menu_submenu_standard')}</SelectItem>
                <SelectItem value="dropdown">{t('web.builder.menu_submenu_dropdown')}</SelectItem>
                <SelectItem value="inline">{t('web.builder.menu_submenu_inline')}</SelectItem>
              </SelectContent>
            </Select>
          </InspectorField>
          <InspectorHint>{hints[submenu]}</InspectorHint>
        </>
      )}
      {classField(SITE_MENU_LINK_CLASS_PROP, t('web.builder.menu_link_classes'), t('web.builder.menu_link_classes_hint'))}
      {nested && classField(SITE_MENU_SUBLINK_CLASS_PROP, t('web.builder.menu_sublink_classes'), t('web.builder.menu_sublink_classes_hint'))}
      {nested && submenu !== '' && classField(SITE_MENU_SUBMENU_CLASS_PROP, t('web.builder.menu_submenu_classes'), t('web.builder.menu_submenu_classes_hint'))}
    </InspectorSection>
  );
}
