import { useEffect, useState, type ReactNode } from 'react';
import { Monitor, Trash2 } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import type { WebTheme } from '../../lib/webApi';
import type {
  BuilderArtifact,
  BuilderArtifactOptions,
  ComponentBuilderArtifact,
  PageBuilderArtifact,
  TemplateBuilderArtifact,
} from './BuilderPolicyContext';
import { NativeSelect } from '../layout/ImmersiveChrome';
import { BuilderEmptyState, PanelNotice } from './BuilderChrome';
import { InspectorField, InspectorHint, InspectorLabel, InspectorRow, InspectorSection } from './InspectorSection';
import { InspectorHeader } from './InspectorHeader';
import { INSPECTOR_INPUT_CLASS } from './ValueControls';
import { useTranslation } from '@/i18n/I18nProvider';

interface ArtifactSidebarProps {
  artifact: BuilderArtifact;
  options: BuilderArtifactOptions;
  themes: WebTheme[];
  activeThemeId: string;
  changingTheme: boolean;
  definitionControls?: ReactNode;
  /**
   * Content mode: only what an editor writes — title, description, search
   * appearance. Theme, location and the advanced fields are design and
   * structure, so they are absent rather than disabled.
   */
  contentOnly?: boolean;
  onChange: (artifact: BuilderArtifact) => void;
  onThemeSelect: (themeId: string | null) => void;
}

const inputClass = INSPECTOR_INPUT_CLASS;

export function ArtifactSidebar(props: ArtifactSidebarProps) {
  if (props.artifact.contextType === 'component') {
    return <ComponentArtifactSidebar {...props} artifact={props.artifact} onChange={props.onChange} />;
  }
  if (props.artifact.contextType === 'page') {
    return <PageArtifactSidebar {...props} artifact={props.artifact} onChange={props.onChange} />;
  }
  return <TemplateArtifactSidebar {...props} artifact={props.artifact} onChange={props.onChange} />;
}

/**
 * The artifact's theme on its own — what Style mode offers with nothing
 * selected: the one choice that restyles everything at once.
 */
export function ArtifactThemeSection({ artifact, themes, activeThemeId, changingTheme, onThemeSelect }: Pick<ArtifactSidebarProps, 'artifact' | 'themes' | 'activeThemeId' | 'changingTheme' | 'onThemeSelect'>) {
  const { t } = useTranslation();
  if (artifact.contextType === 'component') {
    return (
      <InspectorSection title={t('common.theme')} defaultOpen persistKey="style-theme">
        <ThemeField label={t('common.theme')} themes={themes} value={activeThemeId} disabled={changingTheme} noneLabel="No preview theme" onChange={onThemeSelect} />
        <p className="text-2xs leading-relaxed text-[var(--color-fg-muted)]">{t('web.builder.try_component_under_different')}</p>
      </InspectorSection>
    );
  }
  const page = artifact.contextType === 'page';
  return (
    <InspectorSection title={t('common.theme')} defaultOpen persistKey="style-theme">
      <ThemeField
        label={page ? t('web.builder.page_theme') : t('web.builder.template_theme')}
        themes={themes}
        value={artifact.themeId ?? 'none'}
        disabled={changingTheme}
        noneLabel={page ? t('web.builder.use_website_theme') : 'No theme — inherit from the Website'}
        onChange={onThemeSelect}
      />
      <p className="text-2xs leading-relaxed text-[var(--color-fg-muted)]">{page ? t('web.builder.stored_page_clear_selection') : t('web.builder.copied_each_page_created')}</p>
    </InspectorSection>
  );
}

function ComponentArtifactSidebar({ artifact, themes, activeThemeId, changingTheme, definitionControls, onChange, onThemeSelect }: ArtifactSidebarProps & {
  artifact: ComponentBuilderArtifact;
}) {
  const { t } = useTranslation();
  const update = (patch: Partial<ComponentBuilderArtifact>) => onChange({ ...artifact, ...patch });
  return (
    <div className="flex flex-col">
      <InspectorHeader subject="component" eyebrow={t('common.component')} name={artifact.name} namePlaceholder={t('web.builder.untitled_component')} onRename={(name) => update({ name })} note={t('web.builder.every_instance_component_styling')} />
      <InspectorSection title={t('web.builder.general')} defaultOpen>
        <InspectorField label={t('common.category')}><Input className={inputClass} value={artifact.category ?? ''} placeholder={t('web.builder.sections_cards')} onChange={(event) => update({ category: nullable(event.target.value) })} /></InspectorField>
        <InspectorRow><InspectorLabel>{t('common.description')}</InspectorLabel><Textarea rows={3} className="text-xs" placeholder={t('web.builder.component_should_someone_reach')} value={artifact.description ?? ''} onChange={(event) => update({ description: nullable(event.target.value) })} /></InspectorRow>
      </InspectorSection>
      <InspectorSection title={t('common.preview')} defaultOpen>
        <ThemeField label={t('common.theme')} themes={themes} value={activeThemeId} disabled={changingTheme} noneLabel="No preview theme" onChange={onThemeSelect} />
        <PanelNotice icon={Monitor}>
          {t('web.builder.try_component_under_different')}
        </PanelNotice>
      </InspectorSection>
      {definitionControls}
      <InspectorSection title={t('web.builder.advanced')} defaultOpen={false}>
        <InspectorField label={t('web.builder.identifier')}><Input className={`${inputClass} font-mono`} value={artifact.identifier} onChange={(event) => update({ identifier: event.target.value })} /></InspectorField>
        <p className="text-2xs leading-relaxed text-[var(--color-fg-muted)]">{t('web.builder.stable_handle_exports_integrations')}</p>
        <InspectorField label={t('common.icon')}><Input className={inputClass} value={artifact.icon ?? ''} onChange={(event) => update({ icon: nullable(event.target.value) })} /></InspectorField>
        <NamedValueField
          label={t('web.builder.custom_fields')}
          description={t('web.builder.metadata_hint_component')}
          value={artifact.metadata}
          onChange={(metadata) => update({ metadata })}
        />
        <ReadOnlyValue label={t('web.builder.revision')} value={String(artifact.revision)} />
      </InspectorSection>
    </div>
  );
}

function PageArtifactSidebar({ artifact, options, themes, changingTheme, definitionControls, contentOnly = false, onChange, onThemeSelect }: ArtifactSidebarProps & {
  artifact: PageBuilderArtifact;
}) {
  const { t } = useTranslation();
  const update = (patch: Partial<PageBuilderArtifact>) => onChange({ ...artifact, ...patch });
  const template = options.templates?.find((option) => option.id === artifact.templateId);
  if (contentOnly) {
    return (
      <div className="flex flex-col">
        <InspectorHeader subject="artifact" eyebrow={t(artifact.status === 'published' ? 'web.builder.published_page' : 'web.builder.draft_page')} name={artifact.title} namePlaceholder={t('web.builder.untitled_page')} onRename={(title) => update({ title })} note={t('web.builder.click_text_image_button')} />
        <InspectorSection title={t('common.page')} defaultOpen>
          <InspectorRow><InspectorLabel>{t('common.description')}</InspectorLabel><Textarea rows={3} className="text-xs" value={artifact.description ?? ''} onChange={(event) => update({ description: nullable(event.target.value) })} /></InspectorRow>
        </InspectorSection>
        <InspectorSection title={t('web.builder.search_appearance')} defaultOpen>
          <InspectorField label={t('web.builder.seo_title')}><Input className={inputClass} value={artifact.seoTitle ?? ''} placeholder={artifact.title} onChange={(event) => update({ seoTitle: nullable(event.target.value) })} /></InspectorField>
          <InspectorRow><InspectorLabel>{t('web.builder.seo_description')}</InspectorLabel><Textarea rows={3} className="text-xs" value={artifact.seoDescription ?? ''} onChange={(event) => update({ seoDescription: nullable(event.target.value) })} /></InspectorRow>
        </InspectorSection>
      </div>
    );
  }
  return (
    <div className="flex flex-col">
      <InspectorHeader subject="artifact" eyebrow={t(artifact.status === 'published' ? 'web.builder.published_page' : 'web.builder.draft_page')} name={artifact.title} namePlaceholder={t('web.builder.untitled_page')} onRename={(title) => update({ title })} note={t('web.builder.page_details_where_sits')} />
      <InspectorSection title={t('web.builder.general')} defaultOpen>
        <InspectorField label={t('web.builder.slug')}><Input className={`${inputClass} font-mono`} value={artifact.slug} onChange={(event) => update({ slug: event.target.value })} /></InspectorField>
        <InspectorRow><InspectorLabel>{t('common.description')}</InspectorLabel><Textarea rows={3} className="text-xs" value={artifact.description ?? ''} onChange={(event) => update({ description: nullable(event.target.value) })} /></InspectorRow>
      </InspectorSection>
      <InspectorSection title={t('common.theme')} defaultOpen>
        <ThemeField label={t('web.builder.page_theme')} themes={themes} value={artifact.themeId ?? 'none'} disabled={changingTheme} noneLabel={t('web.builder.use_website_theme')} onChange={onThemeSelect} />
        <p className="text-2xs leading-relaxed text-[var(--color-fg-muted)]">{t('web.builder.stored_page_clear_selection')}</p>
      </InspectorSection>
      <InspectorSection title={t('web.builder.location')} defaultOpen={false}>
        <OptionField label={t('web.builder.parent_page')} value={artifact.parentId} options={options.pages ?? []} noneLabel="Top level" onChange={(parentId) => update({ parentId })} />
        <InspectorField label={t('web.builder.order_among_siblings')}>
          <Input className={inputClass} type="number" min={0} value={artifact.position} onChange={(event) => update({ position: Number(event.target.value) || 0 })} />
        </InspectorField>
        {/* The address is the hierarchy written out, so it is shown rather than
            asked for: changing the slug or the parent is what moves the page. */}
        <ReadOnlyValue label={t('web.builder.address')} value={artifact.path ?? `/${artifact.slug}`} />
        <p className="text-2xs leading-relaxed text-[var(--color-fg-muted)]">
          {t('web.builder.address_follows_parent_page')}
        </p>
      </InspectorSection>
      <InspectorSection title={t('web.builder.search_appearance')} defaultOpen={false}>
        <InspectorField label={t('web.builder.seo_title')}><Input className={inputClass} value={artifact.seoTitle ?? ''} placeholder={artifact.title} onChange={(event) => update({ seoTitle: nullable(event.target.value) })} /></InspectorField>
        <InspectorRow><InspectorLabel>{t('web.builder.seo_description')}</InspectorLabel><Textarea rows={3} className="text-xs" value={artifact.seoDescription ?? ''} onChange={(event) => update({ seoDescription: nullable(event.target.value) })} /></InspectorRow>
        <NamedValueField
          label={t('web.builder.extra_meta_tags')}
          description={t('web.builder.added_pages_head_og')}
          value={artifact.seoMeta}
          onChange={(seoMeta) => update({ seoMeta })}
        />
      </InspectorSection>
      {definitionControls}
      <InspectorSection title={t('web.builder.advanced')} defaultOpen={false}>
        <ReadOnlyValue label={t('web.builder.created')} value={template?.label ?? (artifact.templateId ? t('web.builder.template_no_longer_exists') : t('web.builder.page_started_empty'))} />
        <p className="text-2xs leading-relaxed text-[var(--color-fg-muted)]">
          {t('web.builder.page_template_copied_page')}
        </p>
        <NamedValueField
          label={t('web.builder.routing_options')}
          description={t('web.builder.extra_hints_redirects_custom')}
          value={artifact.routingMeta}
          onChange={(routingMeta) => update({ routingMeta })}
        />
        <NamedValueField
          label={t('web.builder.custom_fields')}
          description={t('web.builder.metadata_hint_page')}
          value={artifact.metadata}
          onChange={(metadata) => update({ metadata })}
        />
      </InspectorSection>
    </div>
  );
}

function TemplateArtifactSidebar({ artifact, themes, changingTheme, definitionControls, onChange, onThemeSelect }: ArtifactSidebarProps & {
  artifact: TemplateBuilderArtifact;
}) {
  const { t } = useTranslation();
  const update = (patch: Partial<TemplateBuilderArtifact>) => onChange({ ...artifact, ...patch });
  return (
    <div className="flex flex-col">
      <InspectorHeader subject="template" eyebrow={t('web.builder.page_template')} name={artifact.name} namePlaceholder={t('web.builder.untitled_template')} onRename={(name) => update({ name })} note={t('web.builder.new_page_starts_compose')} />
      <InspectorSection title={t('web.builder.general')} defaultOpen>
        <InspectorField label={t('web.builder.thumbnail')}><Input className={inputClass} value={artifact.thumbnailUrl ?? ''} placeholder="https://…" onChange={(event) => update({ thumbnailUrl: nullable(event.target.value) })} /></InspectorField>
        <InspectorRow><InspectorLabel>{t('common.description')}</InspectorLabel><Textarea rows={3} className="text-xs" placeholder={t('web.builder.should_someone_start_page')} value={artifact.description ?? ''} onChange={(event) => update({ description: nullable(event.target.value) })} /></InspectorRow>
      </InspectorSection>
      <InspectorSection title={t('common.theme')} defaultOpen>
        <ThemeField label={t('web.builder.template_theme')} themes={themes} value={artifact.themeId ?? 'none'} disabled={changingTheme} noneLabel="No theme — inherit from the Website" onChange={onThemeSelect} />
        <p className="text-2xs leading-relaxed text-[var(--color-fg-muted)]">{t('web.builder.copied_each_page_created')}</p>
      </InspectorSection>
      {definitionControls}
      <InspectorSection title={t('web.builder.advanced')} defaultOpen={false}>
        <InspectorField label={t('web.builder.identifier')}><Input className={`${inputClass} font-mono`} value={artifact.identifier} onChange={(event) => update({ identifier: event.target.value })} /></InspectorField>
        <p className="text-2xs leading-relaxed text-[var(--color-fg-muted)]">{t('web.builder.stable_handle_short')}</p>
        <ReadOnlyValue label={t('web.builder.starter_template')} value={artifact.isDefault ? 'Yes — cannot be deleted' : 'No'} />
        <NamedValueField
          label={t('web.builder.custom_fields')}
          description={t('web.builder.metadata_hint_template')}
          value={artifact.metadata}
          onChange={(metadata) => update({ metadata })}
        />
        <ReadOnlyValue label={t('web.builder.revision')} value={String(artifact.revision)} />
      </InspectorSection>
    </div>
  );
}

function ThemeField({ label, themes, value, disabled, noneLabel, onChange }: {
  label: string;
  themes: WebTheme[];
  value: string;
  disabled: boolean;
  noneLabel: string;
  onChange: (themeId: string | null) => void;
}) {
  return (
    <InspectorField label={label}>
      <NativeSelect aria-label={label} value={value || 'none'} disabled={disabled} onChange={(event) => onChange(event.target.value === 'none' ? null : event.target.value)}>
        <option value="none">{noneLabel}</option>
        {themes.map((theme) => <option key={theme.id} value={theme.id}>{theme.name}</option>)}
      </NativeSelect>
    </InspectorField>
  );
}

function OptionField({ label, value, options, noneLabel, onChange }: {
  label: string;
  value: string | null;
  options: Array<{ id: string; label: string }>;
  noneLabel: string;
  onChange: (value: string | null) => void;
}) {
  return (
    <InspectorField label={label}>
      <NativeSelect aria-label={label} value={value ?? 'none'} onChange={(event) => onChange(event.target.value === 'none' ? null : event.target.value)}>
        <option value="none">{noneLabel}</option>
        {options.map((option) => <option key={option.id} value={option.id}>{option.label}</option>)}
      </NativeSelect>
    </InspectorField>
  );
}

function ReadOnlyValue({ label, value }: { label: string; value: string }) {
  return <InspectorField label={label}><span className="flex h-7 items-center truncate rounded-[var(--radius-md)] border border-[var(--color-border-subtle)] bg-[var(--color-bg-subtle)] px-2 text-xs text-[var(--color-fg-muted)]" title={value}>{value}</span></InspectorField>;
}

/**
 * A named-value bag, edited as named values.
 *
 * These fields carry things like extra meta tags and integration hints, which
 * are genuinely open-ended — but "open-ended" is not a reason to hand an author
 * a JSON blob. Entries are edited as name/value pairs; anything already stored
 * that is not a plain value is shown, kept, and left alone rather than being
 * flattened into text an author could destroy by mistake.
 */
function NamedValueField({ label, description, value, onChange }: {
  label: string;
  description: string;
  value: Record<string, unknown>;
  onChange: (value: Record<string, unknown>) => void;
}) {
  const { t } = useTranslation();
  const entries = Object.entries(value);
  const editable = entries.filter(([, item]) => isSimple(item));
  const structured = entries.filter(([, item]) => !isSimple(item));

  const rename = (from: string, to: string) => {
    const name = to.trim();
    if (!name || (name !== from && Object.prototype.hasOwnProperty.call(value, name))) return;
    const next: Record<string, unknown> = {};
    for (const [key, item] of entries) next[key === from ? name : key] = item;
    onChange(next);
  };

  return (
    <InspectorRow>
      <div className="flex items-center justify-between">
        <InspectorLabel>{label}</InspectorLabel>
        <button
          type="button"
          className="text-2xs font-medium text-[var(--color-accent-text)] hover:underline"
          onClick={() => {
            let name = 'name';
            for (let index = 2; Object.prototype.hasOwnProperty.call(value, name); index++) name = `name_${index}`;
            onChange({ ...value, [name]: '' });
          }}
        >
          {t('common.add')}
        </button>
      </div>
      <InspectorHint>{description}</InspectorHint>
      {editable.map(([name, item]) => (
        <NamedValueRow
          key={name}
          name={name}
          value={item === null || item === undefined ? '' : String(item)}
          onRename={(next) => rename(name, next)}
          onValue={(next) => onChange({ ...value, [name]: next })}
          onRemove={() => {
            const next = { ...value };
            delete next[name];
            onChange(next);
          }}
        />
      ))}
      {structured.map(([name]) => (
        <div key={name} className="flex h-7 items-center gap-1.5 rounded-[var(--radius-md)] border border-dashed border-[var(--color-border)] px-2">
          <span className="min-w-0 flex-1 truncate font-mono text-2xs">{name}</span>
          <span className="mono-label shrink-0 text-[var(--color-fg-muted)]">set elsewhere</span>
        </div>
      ))}
      {entries.length === 0 && (
        <BuilderEmptyState compact title={t('web.builder.nothing_set')} />
      )}
    </InspectorRow>
  );
}

function NamedValueRow({ name, value, onRename, onValue, onRemove }: {
  name: string;
  value: string;
  onRename: (name: string) => void;
  onValue: (value: string) => void;
  onRemove: () => void;
}) {
  const { t } = useTranslation();
  const [draft, setDraft] = useState(name);
  useEffect(() => setDraft(name), [name]);
  return (
    <div className="flex items-end gap-1">
      <div className="min-w-0 flex-1">
        <Input
          aria-label={t('web.builder.name_name', { name })}
          className={`${inputClass} font-mono`}
          value={draft}
          onChange={(event) => setDraft(event.target.value)}
          onBlur={() => (draft.trim() ? onRename(draft) : setDraft(name))}
        />
      </div>
      <div className="min-w-0 flex-[2]">
        <Input aria-label={t('web.builder.value_name', { name })} className={inputClass} value={value} onChange={(event) => onValue(event.target.value)} />
      </div>
      <Button
        type="button"
        variant="ghost"
        size="icon-xs"
        aria-label={t('web.builder.remove_name', { name })}
        className="!border-transparent shrink-0 text-[var(--color-fg-muted)] hover:text-[var(--color-danger)]"
        onClick={onRemove}
      >
        <Trash2 className="h-3 w-3" />
      </Button>
    </div>
  );
}

function isSimple(value: unknown): boolean {
  return value === null || ['string', 'number', 'boolean'].includes(typeof value);
}

function nullable(value: string): string | null {
  return value === '' ? null : value;
}
