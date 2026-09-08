import { AlignLeft, Box, Braces, FormInput, Heading2, Image as ImageIcon, LayoutGrid, Link2, List, MousePointerClick, Plus, Rows3, Table2 } from 'lucide-react';
import { useMemo, useState } from 'react';

import { Button } from '@/components/ui/button';

import type { ComponentDefinition, DocumentNode, HtmlElementDefinition, PaletteInsert } from '../../lib/document/types';
import { BUILDER_CHROME, BuilderEmptyState, LIBRARY_ENTRY, PanelSearch } from './BuilderChrome';
import { host } from '@/lib/host';
import { useTranslation } from '@/i18n/I18nProvider';
import { registryLabel } from '../../lib/i18n';

interface ComponentPaletteProps {
  components: ComponentDefinition[];
  onInsert: (entry: PaletteInsert) => void;
  onDragStart: (event: React.DragEvent, entry: PaletteInsert) => void;
  selectedNode: DocumentNode | null;
}

const CATEGORY_LABELS: Record<string, string> = {
  structure: 'web.builder.category.structure', typography: 'web.builder.category.typography', lists: 'web.builder.category.lists', media: 'web.builder.category.media',
  interactive: 'web.builder.category.interactive', forms: 'web.builder.category.forms', tables: 'web.builder.category.tables', embedded: 'web.builder.category.embedded', presets: 'web.builder.category.presets',
  wordpress: 'ncanvas.wordpress', relevant: 'web.builder.category.relevant',
};
const CATEGORY_ORDER = ['relevant', 'structure', 'typography', 'lists', 'media', 'graphics', 'interactive', 'forms', 'tables', 'embedded', 'wordpress', 'presets'];
const PRESETS: Array<PaletteInsert & { category: string; search: string }> = [
  { key: 'preset-stack', type: 'element', label: 'web.builder.stack', category: 'presets', search: 'flex column layout', props: { tag: 'div', text: '', attributes: {} }, styles: { display: 'flex', flex_direction: 'column', gap: '16px' } },
  { key: 'preset-grid', type: 'element', label: 'web.builder.grid', category: 'presets', search: 'grid columns layout', props: { tag: 'div', text: '', attributes: {} }, styles: { display: 'grid', grid_template_columns: 'repeat(3, 1fr)', gap: '24px' } },
  { key: 'preset-card', type: 'element', label: 'web.builder.card', category: 'presets', search: 'container panel', props: { tag: 'article', text: '', attributes: {} }, styles: { background_color: '#ffffff', border_radius: '12px', padding: '24px', box_shadow: '0 1px 3px rgba(0,0,0,0.1)' } },
  ...['html', 'post', 'comments', 'sidebar', ...(host.shop ? ['product-form'] : [])].map((kind) => ({ key: `wordpress-${kind}`, type: 'wordpress', label: `ncanvas.kind.${kind}`, category: 'wordpress', search: 'wordpress block shortcode plugin comments content sidebar widget html', props: { kind, code: '' } })),
];

function iconFor(entry: HtmlElementDefinition) {
  if (/^h[1-6]$/.test(entry.tag)) return Heading2;
  if (entry.tag === 'a') return Link2;
  if (entry.tag === 'button') return MousePointerClick;
  if (['img', 'picture', 'video', 'audio', 'figure'].includes(entry.tag)) return ImageIcon;
  if (entry.category === 'forms') return FormInput;
  if (entry.category === 'tables') return Table2;
  if (entry.category === 'lists') return List;
  if (entry.category === 'typography') return AlignLeft;
  return Braces;
}

/**
 * The Element library.
 *
 * The common tags by default, every tag on request — and a search respects
 * that choice, so "All HTML tags" is never a control that vanishes while it
 * is being searched. When a search would find more among the uncommon tags,
 * the toggle says how many.
 */
export function ComponentPalette({ components, selectedNode, onInsert, onDragStart }: ComponentPaletteProps) {
  const { t } = useTranslation();
  const [query, setQuery] = useState('');
  const [showAll, setShowAll] = useState(false);
  const htmlElements = components.find((component) => component.type === 'element')?.element_catalog ?? [];
  const { groups, hiddenMatches } = useMemo(() => {
    const needle = query.trim().toLowerCase().replace(/[<>]/g, '');
    const selectedTag = selectedNode?.type === 'element' ? String(selectedNode.props.tag ?? '') : '';
    const suggested = new Set(htmlElements.find((item) => item.tag === selectedTag)?.suggested_child_tags ?? []);
    const requiredHere = new Set(htmlElements.filter((item) => selectedTag && item.required_parent_tags?.includes(selectedTag)).map((item) => item.tag));
    const contextual = (tag: string) => suggested.has(tag) || requiredHere.has(tag);
    const all = htmlElements.map((element) => ({ ...element, displayCategory: contextual(element.tag) ? 'relevant' : element.category, key: `html-${element.tag}`, type: 'element', props: element.default_props, children: element.default_children, search: `${element.tag} ${element.label} ${element.category}`.toLowerCase() }));
    const common = (entry: typeof all[number]) => entry.palette_rank !== null || contextual(entry.tag);
    const matching = all.filter((entry) => !needle || entry.search.includes(needle));
    const entries = matching
      .filter((entry) => showAll || common(entry))
      .sort((a, b) => Number(contextual(b.tag)) - Number(contextual(a.tag)) || (a.palette_rank ?? 999) - (b.palette_rank ?? 999));
    const presets = PRESETS.filter((entry) => !needle || `${entry.label} ${entry.search}`.toLowerCase().includes(needle));
    return {
      groups: CATEGORY_ORDER.map((category) => ({ category, entries: [...entries.filter((entry) => entry.displayCategory === category), ...presets.filter((entry) => entry.category === category)] })).filter((group) => group.entries.length > 0),
      hiddenMatches: showAll ? 0 : matching.filter((entry) => !common(entry)).length,
    };
  }, [htmlElements, query, selectedNode, showAll]);

  return <div className="space-y-3">
    <PanelSearch value={query} onChange={setQuery} placeholder={t('web.builder.find_element_tag')} label={t('web.builder.search_elements')} />
    {groups.map(({ category, entries }) => <section key={category}>
      <h4 className={`mb-1 ${BUILDER_CHROME.sectionLabel}`}>{t(CATEGORY_LABELS[category])}</h4>
      <div className="space-y-1">{entries.map((entry) => {
        const htmlEntry = htmlElements.find((element) => `html-${element.tag}` === entry.key);
        const Icon = htmlEntry ? iconFor(htmlEntry) : entry.key === 'preset-stack' ? Rows3 : entry.key === 'preset-grid' ? LayoutGrid : Box;
        return <button key={entry.key} type="button" draggable onDragStart={(event) => onDragStart(event, entry)} onClick={() => onInsert(entry)} className={LIBRARY_ENTRY} title={t('web.builder.insert_value_click_add', { value: String(entry.props?.tag ?? 'div') })}>
          <Icon className="h-3.5 w-3.5 shrink-0 text-[var(--color-fg-muted)]" /><span className="min-w-0 flex-1 truncate font-medium">{registryLabel(t, entry.label)}</span>{entry.props?.tag !== undefined && category !== 'presets' && <code className="mono-label normal-case rounded-sm bg-[var(--color-bg-muted)] px-1 py-0.5 text-[var(--color-fg-muted)]">{t('web.builder.lt_tag_gt', { tag: entry.props?.tag as string })}</code>}<Plus className="h-3 w-3 shrink-0 text-[var(--color-accent-text)] opacity-40 group-hover:opacity-100" />
        </button>;
      })}</div>
    </section>)}
    {groups.length === 0 && (
      <BuilderEmptyState
        compact
        title={t('web.builder.no_matching_element')}
        description={hiddenMatches > 0 ? t('web.builder.uncommon_tags_match', { count: hiddenMatches }) : t('web.builder.try_another_name_tag')}
        action={hiddenMatches > 0 ? <Button variant="outline" size="xs" onClick={() => setShowAll(true)}>{t('web.builder.all_html_tags')}</Button> : undefined}
      />
    )}
    <Button variant="outline" size="xs" className="w-full" onClick={() => setShowAll((value) => !value)} aria-pressed={showAll}>
      {showAll ? t('web.builder.show_common_elements') : hiddenMatches > 0 && query ? t('web.builder.all_html_tags_hiddenmatches', { hiddenMatches }) : t('web.builder.all_html_tags')}
    </Button>
  </div>;
}
