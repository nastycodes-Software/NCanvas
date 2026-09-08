import { useEffect, useRef, useState } from 'react';
import { Languages, Plus, RotateCcw, Trash2 } from 'lucide-react';

import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';

import type { DocumentOperation } from '../../lib/document/types';
import type { ContentField } from '../../lib/document/selection';
import type { ComponentPropSchema } from '../../lib/webApi';
import { AssetPickerButton } from '../editor/AssetPicker';
import { NativeSelect } from '../layout/ImmersiveChrome';
import { BuilderEmptyState, PanelNotice } from './BuilderChrome';
import { ComponentPropValueEditor } from './ComponentPropEditor';
import { InspectorHint, InspectorLabel } from './InspectorSection';
import { INSPECTOR_INPUT_CLASS } from './ValueControls';
import { useTranslation } from '@/i18n/I18nProvider';
import { registryLabel } from '../../lib/i18n';
import { useRichTranslation } from '@/i18n/rich';

interface ContentInspectorProps {
  fields: ContentField[];
  /** The field to scroll to and focus — the one the editor clicked on the canvas. */
  focusKey: string | null;
  locale: string;
  defaultLocale: string;
  /** Say "nothing to edit" when there are no fields — off where other sections follow. */
  showEmpty?: boolean;
  onOperation: (operation: DocumentOperation) => void;
}

/**
 * The Content inspector: the values an editor may change, and nothing else.
 *
 * No variants, no slots, no styles. A field says where its value comes from —
 * this page, the Component, the translation being edited — and offers a way
 * back, but the Component structure behind it stays out of sight; it is
 * mentioned once, small, at the bottom.
 */
export function ContentInspector({ fields, focusKey, locale, defaultLocale, showEmpty = true, onOperation }: ContentInspectorProps) {
  const { t } = useTranslation();

  return (
    <div className="flex flex-col">
      <TranslationNotice locale={locale} defaultLocale={defaultLocale} />

      {fields.length === 0 ? (showEmpty && (
        <div className="p-4">
          <BuilderEmptyState compact title={t('web.builder.nothing_edit')} description={t('web.builder.pick_text_link_image')} />
        </div>
      )) : (
        <div className="space-y-3 p-4">
          {fields.map((field) => (
            <ContentFieldRow key={field.key} field={field} focused={focusKey === field.key} onOperation={onOperation} />
          ))}
        </div>
      )}

    </div>
  );
}

/** "You are editing the DE translation", wherever values of another language are edited. */
export function TranslationNotice({ locale, defaultLocale }: { locale: string; defaultLocale: string }) {
  const rt = useRichTranslation();
  if (!locale || !defaultLocale || locale === defaultLocale) return null;
  return (
    <PanelNotice tone="accent" icon={Languages} className="mx-3 mt-3">
      {rt('web.builder.editing_translation', { locale, defaultLocale: defaultLocale.toUpperCase() }, { strong: 'font-semibold uppercase' })}
    </PanelNotice>
  );
}

function ContentFieldRow({ field, focused, onOperation }: { field: ContentField; focused: boolean; onOperation: (operation: DocumentOperation) => void }) {
  const { t } = useTranslation();
  const rt = useRichTranslation();
  const ref = useRef<HTMLDivElement>(null);
  const [flash, setFlash] = useState(false);

  // The canvas click lands here: the field scrolls into view and is briefly
  // highlighted, so "click the headline" ends on the headline. It does not
  // take the focus — the keyboard stays with the canvas, where 1–4, Delete
  // and the arrows act on the selection instead of typing into the field.
  useEffect(() => {
    if (!focused || !ref.current) return;
    const element = ref.current;
    element.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
    setFlash(true);
    const timer = window.setTimeout(() => setFlash(false), 1400);
    return () => window.clearTimeout(timer);
  }, [focused, field.key]);

  const write = (value: unknown) => {
    const operation = field.write(value);
    if (operation) onOperation(operation);
  };
  const reset = () => {
    const operation = field.reset();
    if (operation) onOperation(operation);
  };
  const unbind = () => {
    const operation = field.unbind?.();
    if (operation) onOperation(operation);
  };

  return (
    <div ref={ref} data-content-field={field.key} className={`rounded-md transition-shadow ${flash ? 'ring-2 ring-[var(--color-accent)] ring-offset-2 ring-offset-[var(--color-bg)]' : ''}`}>
      <div className="mb-1 flex items-center justify-between gap-2">
        {/* Where the value comes from is said once, in the header; a field
            only marks that this page changed it, next to the way back. */}
        <InspectorLabel className="flex min-w-0 items-center gap-1.5 font-medium text-[var(--color-fg)]">
          <span className="truncate">{registryLabel(t, field.label)}</span>
          {field.canReset && !field.translated && (
            <span className="inline-flex h-1.5 w-1.5 shrink-0 rounded-full bg-[var(--color-accent)]" title={t('web.builder.changed_on_page')} aria-label={t('web.builder.changed_on_page')} />
          )}
        </InspectorLabel>
        {field.canReset && (
          <Button
            variant="ghost"
            size="xs"
            className="!border-transparent text-[var(--color-fg-muted)]"
            title={field.translated ? t('web.builder.remove_translation') : t('web.builder.return_component_value')}
            onClick={reset}
          >
            <RotateCcw className="h-3 w-3" /> {t('common.reset')}
          </Button>
        )}
      </div>
      <ContentControl field={field} onChange={write} />
      {field.bound ? (
        <InspectorHint className="mt-0.5">
          {field.boundOverwrites
            // The binding sits on this very node, so it fills the prop after
            // whatever is typed here. Saying "your text is used" would be a lie.
            ? <>{rt('web.builder.filled_from_at_render', { source: field.bound })}{' '}
              {field.unbind && <button type="button" className="underline underline-offset-2 hover:text-[var(--color-fg)]" onClick={unbind}>{t('web.builder.remove_binding')}</button>}</>
            : field.canReset && !field.translated
              ? <>{rt('web.builder.replaces_bound_value', { source: field.bound })}</>
              : <>{rt('web.builder.filled_from_replaces_instance', { source: field.bound })}</>}
        </InspectorHint>
      ) : null}
      {field.baseValue !== undefined && typeof field.baseValue !== 'object' && (
        <InspectorHint className="mt-0.5 truncate">
          <span title={String(field.baseValue)}>{t('web.builder.default_language_value', { value: String(field.baseValue) || t('web.builder.empty_value') })}</span>
        </InspectorHint>
      )}
    </div>
  );
}

function ContentControl({ field, onChange }: { field: ContentField; onChange: (value: unknown) => void }) {
  const { t } = useTranslation();
  const value = field.value;
  switch (field.kind) {
    case 'textarea':
    case 'text':
      return typeof value === 'string' && (field.kind === 'textarea' || value.length > 80)
        ? <Textarea rows={Math.min(8, Math.max(3, Math.ceil(value.length / 60)))} className="text-xs" value={value} onChange={(event) => onChange(event.target.value)} />
        : <Input className="h-7 text-xs" value={String(value ?? '')} onChange={(event) => onChange(event.target.value)} />;
    case 'url':
      return <Input type="url" className="h-7 text-xs" value={String(value ?? '')} placeholder="https://… or #section" onChange={(event) => onChange(event.target.value)} />;
    case 'media':
      return (
        <div className="flex gap-1">
          <Input className="h-7 min-w-0 flex-1 text-xs" value={String(value ?? '')} placeholder={t('web.builder.pick_asset_paste_url')} onChange={(event) => onChange(event.target.value)} />
          <AssetPickerButton onSelect={onChange} />
        </div>
      );
    case 'alt':
      return <Input className="h-7 text-xs" value={String(value ?? '')} placeholder={t('web.builder.describe_image_screen_readers')} onChange={(event) => onChange(event.target.value)} />;
    case 'boolean':
      return (
        <NativeSelect aria-label={registryLabel(t, field.label)} value={value === true ? 'true' : 'false'} onChange={(event) => onChange(event.target.value === 'true')}>
          <option value="false">{t('common.no')}</option>
          <option value="true">{t('common.yes')}</option>
        </NativeSelect>
      );
    case 'number':
      return <Input type="number" className="h-7 text-xs" value={typeof value === 'number' ? value : 0} onChange={(event) => onChange(Number(event.target.value))} />;
    case 'enum':
      return (
        <NativeSelect aria-label={registryLabel(t, field.label)} value={String(value ?? '')} onChange={(event) => onChange(event.target.value)}>
          {(field.options ?? []).map((option) => <option key={String(option)} value={String(option)}>{String(option)}</option>)}
        </NativeSelect>
      );
    case 'array':
      return Array.isArray(field.items) || field.items === undefined
        ? <BuiltInArrayControl items={Array.isArray(value) ? value : []} fields={Array.isArray(field.items) ? field.items : []} onChange={onChange} />
        : <ComponentPropValueEditor schema={{ type: 'array', items: field.items as ComponentPropSchema }} value={value} onChange={onChange} />;
    case 'object':
    case 'json':
      return <ComponentPropValueEditor schema={{ type: field.kind as ComponentPropSchema['type'] }} value={value} onChange={onChange} />;
    default:
      return <Input className="h-7 text-xs" value={String(value ?? '')} onChange={(event) => onChange(event.target.value)} />;
  }
}

/** A repeater whose rows the built-in schema describes as key/label/type triples. */
function BuiltInArrayControl({ items, fields, onChange }: {
  items: unknown[];
  fields: Array<{ key: string; label: string; type: string }>;
  onChange: (value: unknown) => void;
}) {
  const { t } = useTranslation();
  const update = (index: number, key: string | null, value: string) => onChange(items.map((item, i) => {
    if (i !== index) return item;
    if (key === null) return value;
    return { ...(isRecord(item) ? item : {}), [key]: value };
  }));
  const add = () => onChange([...items, fields.length ? Object.fromEntries(fields.map((field) => [field.key, ''])) : '']);
  return (
    <div className="space-y-1.5">
      {items.map((item, index) => (
        <div key={index} className="relative rounded-[var(--radius-md)] border border-[var(--color-border-subtle)] p-1.5 pr-8">
          <Button variant="ghost" size="icon-xs" onClick={() => onChange(items.filter((_, i) => i !== index))} className="!border-transparent absolute right-0.5 top-0.5 text-[var(--color-fg-muted)] hover:text-[var(--color-danger)]" aria-label={t('web.builder.remove_item')}><Trash2 className="h-3 w-3" /></Button>
          {fields.length === 0
            ? <Input className={INSPECTOR_INPUT_CLASS} value={String(item ?? '')} onChange={(event) => update(index, null, event.target.value)} />
            : fields.map((field) => (
              <div key={field.key}>
                <InspectorLabel>{field.label}</InspectorLabel>
                <Input className={INSPECTOR_INPUT_CLASS} value={String(isRecord(item) ? item[field.key] ?? '' : '')} onChange={(event) => update(index, field.key, event.target.value)} />
              </div>
            ))}
        </div>
      ))}
      <Button variant="outline" size="xs" className="w-full" onClick={add}>
        <Plus className="h-3 w-3" /> {t('common.add')}
      </Button>
    </div>
  );
}

function isRecord(value: unknown): value is Record<string, unknown> {
  return !!value && typeof value === 'object' && !Array.isArray(value);
}
